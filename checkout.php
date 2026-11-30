<?php
/**
 * ============================================================================
 * Finalização de Pedido (Checkout Simulado com Transação PDO)
 * Arquivo: checkout.php
 * Descrição: Valida dados de entrega, bloqueia linhas de estoque com
 *            SELECT ... FOR UPDATE, registra orders e order_items e atualiza
 *            o estoque de forma atômica via transação MySQL/PDO.
 * ============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

exigir_login('login.php?next=checkout.php');

$pdo = getConnection();
$usuario = usuario_logado();
$carrinho = carregar_carrinho($pdo);

if (empty($carrinho['items'])) {
    definir_flash('warning', 'Seu carrinho está vazio. Adicione produtos antes de finalizar o pedido.');
    redirecionar('cart.php');
}

$metodosPermitidos = [
    'Pix (Simulado)',
    'Cartão de Crédito (Simulado)',
    'Boleto Bancário (Simulado)',
];

$erros = [];
$cep = '';
$endereco = '';
$metodoPagamento = $metodosPermitidos[0];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verificar_csrf($_POST['csrf_token'] ?? null)) {
        $erros[] = 'Token de segurança inválido. Recarregue a página e tente novamente.';
    } else {
        $cep = trim((string) ($_POST['shipping_cep'] ?? ''));
        $endereco = trim((string) ($_POST['shipping_address'] ?? ''));
        $metodoPagamento = trim((string) ($_POST['payment_method'] ?? ''));

        if ($cep === '' || !preg_match('/^\d{5}-\d{3}$/', $cep)) {
            $erros[] = 'Informe um CEP válido no formato 00000-000.';
        }

        if ($endereco === '' || mb_strlen($endereco, 'UTF-8') < 10) {
            $erros[] = 'Informe um endereço de entrega completo (mínimo de 10 caracteres).';
        } elseif (mb_strlen($endereco, 'UTF-8') > 230) {
            $erros[] = 'O endereço deve ter no máximo 230 caracteres.';
        }

        if (!in_array($metodoPagamento, $metodosPermitidos, true)) {
            $erros[] = 'Selecione uma forma de pagamento simulada válida.';
        }

        if (empty($erros)) {
            $enderecoCompleto = 'CEP ' . $cep . ' — ' . $endereco;
            $cartSession = $_SESSION['cart'] ?? [];

            try {
                // Inicia transação para garantir consistência entre pedido, itens e estoque
                $pdo->beginTransaction();

                $itensConfirmados = [];
                $totalPedido = 0.0;

                $stmtLock = $pdo->prepare(
                    'SELECT id, name, price, stock, status
                     FROM products
                     WHERE id = :id
                     FOR UPDATE'
                );

                foreach ($cartSession as $pid => $qtdSolicitada) {
                    $productId = (int) $pid;
                    $quantidade = (int) $qtdSolicitada;

                    if ($productId <= 0 || $quantidade <= 0) {
                        continue;
                    }

                    $stmtLock->execute([':id' => $productId]);
                    $produto = $stmtLock->fetch();

                    if (!$produto || $produto['status'] !== 'ativo') {
                        throw new RuntimeException('Um dos produtos do carrinho não está mais disponível.');
                    }

                    $estoqueAtual = (int) $produto['stock'];
                    if ($estoqueAtual < $quantidade) {
                        throw new RuntimeException(
                            'Estoque insuficiente para "' . $produto['name'] . '" (disponível: ' . $estoqueAtual . ' un.).'
                        );
                    }

                    $precoUnitario = (float) $produto['price'];
                    $subtotalItem = round($precoUnitario * $quantidade, 2);
                    $totalPedido = round($totalPedido + $subtotalItem, 2);

                    $itensConfirmados[] = [
                        'product_id' => $productId,
                        'quantity'   => $quantidade,
                        'unit_price' => $precoUnitario,
                        'subtotal'   => $subtotalItem,
                    ];
                }

                if (empty($itensConfirmados)) {
                    throw new RuntimeException('Não há itens válidos no carrinho para concluir o pedido.');
                }

                // 1. Insere o cabeçalho do pedido
                $stmtOrder = $pdo->prepare(
                    "INSERT INTO orders (user_id, total, status, shipping_address, payment_method)
                     VALUES (:user_id, :total, 'pendente', :shipping_address, :payment_method)"
                );
                $stmtOrder->execute([
                    ':user_id'          => (int) $usuario['id'],
                    ':total'            => $totalPedido,
                    ':shipping_address' => $enderecoCompleto,
                    ':payment_method'   => $metodoPagamento,
                ]);

                $orderId = (int) $pdo->lastInsertId();

                // 2. Insere os itens e debita o estoque de cada produto
                $stmtItem = $pdo->prepare(
                    'INSERT INTO order_items (order_id, product_id, quantity, unit_price, subtotal)
                     VALUES (:order_id, :product_id, :quantity, :unit_price, :subtotal)'
                );
                $stmtStock = $pdo->prepare(
                    'UPDATE products
                     SET stock = stock - :qty_sub
                     WHERE id = :id AND stock >= :qty_check'
                );

                foreach ($itensConfirmados as $item) {
                    $stmtItem->execute([
                        ':order_id'   => $orderId,
                        ':product_id' => $item['product_id'],
                        ':quantity'   => $item['quantity'],
                        ':unit_price' => $item['unit_price'],
                        ':subtotal'   => $item['subtotal'],
                    ]);

                    $stmtStock->execute([
                        ':qty_sub'   => $item['quantity'],
                        ':id'        => $item['product_id'],
                        ':qty_check' => $item['quantity'],
                    ]);

                    if ($stmtStock->rowCount() !== 1) {
                        throw new RuntimeException('Falha ao atualizar o estoque do produto.');
                    }
                }

                $pdo->commit();

                // Limpa o carrinho após a confirmação da transação
                $_SESSION['cart'] = [];

                definir_flash(
                    'success',
                    'Pedido #' . $orderId . ' realizado com sucesso no valor de ' . formatar_moeda($totalPedido) . '!'
                );
                redirecionar('orders.php');
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $erros[] = $e instanceof RuntimeException
                    ? $e->getMessage()
                    : 'Ocorreu um erro ao registrar o pedido. Tente novamente.';
                // Recarrega o carrinho atualizado após possível ajuste
                $carrinho = carregar_carrinho($pdo);
                if (empty($carrinho['items'])) {
                    definir_flash('danger', $erros[count($erros) - 1]);
                    redirecionar('cart.php');
                }
            }
        }
    }
}

$pageTitle = 'Finalizar Pedido — NovaStore';
$activePage = 'cart';
require_once __DIR__ . '/includes/header.php';
?>

<section class="container mt-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="section-heading mb-1">Finalizar Pedido</h1>
            <p class="section-subtitle mb-0">Ambiente acadêmico de compra simulada — nenhuma cobrança real será efetuada.</p>
        </div>
        <a href="cart.php" class="btn btn-nova-outline btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Voltar ao Carrinho
        </a>
    </div>

    <?php if (!empty($erros)): ?>
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0 ps-3 small">
                <?php foreach ($erros as $erro): ?>
                    <li><?= e($erro) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Formulário de entrega e pagamento simulado -->
        <div class="col-lg-7">
            <div class="nova-card p-4">
                <h2 class="h5 fw-bold mb-3">
                    <i class="bi bi-geo-alt text-success me-2"></i>Dados do Cliente e Entrega
                </h2>

                <div class="bg-light rounded-3 p-3 mb-4 border small">
                    <div><strong>Cliente:</strong> <?= e($usuario['name']) ?></div>
                    <div><strong>E-mail:</strong> <?= e($usuario['email']) ?></div>
                </div>

                <form action="checkout.php" method="POST" data-validate="true" novalidate>
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="shipping_cep" class="form-label fw-semibold">CEP de entrega</label>
                        <input
                            type="text"
                            id="shipping_cep"
                            name="shipping_cep"
                            class="form-control"
                            style="max-width: 220px;"
                            value="<?= e($cep) ?>"
                            data-mask="cep"
                            maxlength="9"
                            pattern="\d{5}-\d{3}"
                            placeholder="00000-000"
                            required
                        >
                        <div class="invalid-feedback">Informe um CEP válido no formato 00000-000.</div>
                    </div>

                    <div class="mb-3">
                        <label for="shipping_address" class="form-label fw-semibold">Endereço completo de entrega</label>
                        <textarea
                            id="shipping_address"
                            name="shipping_address"
                            class="form-control"
                            rows="3"
                            minlength="10"
                            maxlength="230"
                            placeholder="Rua, número, complemento, bairro e cidade - UF"
                            required
                        ><?= e($endereco) ?></textarea>
                        <div class="invalid-feedback">Informe um endereço de entrega completo (mínimo de 10 caracteres).</div>
                    </div>

                    <div class="mb-4">
                        <label for="payment_method" class="form-label fw-semibold">Forma de pagamento (Simulação)</label>
                        <select id="payment_method" name="payment_method" class="form-select" required>
                            <?php foreach ($metodosPermitidos as $metodo): ?>
                                <option value="<?= e($metodo) ?>" <?= $metodoPagamento === $metodo ? 'selected' : '' ?>>
                                    <?= e($metodo) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Este é um checkout simulado para fins acadêmicos, sem integração bancária.</div>
                    </div>

                    <button type="submit" class="btn btn-nova btn-lg w-100">
                        <i class="bi bi-check2-circle me-2"></i>Confirmar Pedido (<?= formatar_moeda($carrinho['total']) ?>)
                    </button>
                </form>
            </div>
        </div>

        <!-- Resumo dos itens -->
        <div class="col-lg-5">
            <aside class="nova-card p-4">
                <h2 class="h5 fw-bold mb-3">Resumo dos Itens</h2>

                <ul class="list-group list-group-flush mb-3">
                    <?php foreach ($carrinho['items'] as $item): ?>
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center gap-2">
                            <div class="d-flex align-items-center gap-2">
                                <img
                                    src="<?= e(caminho_imagem_produto($item['image'])) ?>"
                                    alt="<?= e($item['name']) ?>"
                                    class="rounded border"
                                    style="width:46px;height:46px;object-fit:cover;"
                                >
                                <div>
                                    <div class="fw-semibold small"><?= e($item['name']) ?></div>
                                    <div class="text-muted small">
                                        <?= (int) $item['quantity'] ?>x <?= formatar_moeda($item['price']) ?>
                                    </div>
                                </div>
                            </div>
                            <span class="fw-bold small text-nowrap"><?= formatar_moeda($item['subtotal']) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <div class="d-flex justify-content-between small text-muted mb-2">
                    <span>Subtotal</span>
                    <span><?= formatar_moeda($carrinho['subtotal']) ?></span>
                </div>
                <div class="d-flex justify-content-between small text-muted mb-2">
                    <span>Frete simulado</span>
                    <span class="text-success fw-semibold">Grátis</span>
                </div>

                <hr>

                <div class="d-flex justify-content-between align-items-baseline">
                    <span class="fw-bold">Total do Pedido</span>
                    <span class="fs-4 fw-bold product-price-accent"><?= formatar_moeda($carrinho['total']) ?></span>
                </div>
            </aside>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
