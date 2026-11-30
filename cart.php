<?php
/**
 * ============================================================================
 * Carrinho de Compras
 * Arquivo: cart.php
 * Descrição: Gerencia adição, remoção, limpeza e alteração de quantidades do
 *            carrinho em sessão, com verificação de estoque real no MySQL e
 *            cálculo de subtotal e total em Real Brasileiro (R$).
 * ============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

$pdo = getConnection();
iniciar_sessao();

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Processa ações POST do carrinho com proteção CSRF e padrão Post/Redirect/Get
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verificar_csrf($_POST['csrf_token'] ?? null)) {
        definir_flash('danger', 'Token de segurança inválido. Tente novamente.');
        redirecionar('cart.php');
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'add') {
        $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
        $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);
        $quantity = ($quantity && $quantity > 0) ? $quantity : 1;

        if (!$productId || $productId <= 0) {
            definir_flash('warning', 'Produto inválido.');
            redirecionar('index.php');
        }

        $stmt = $pdo->prepare(
            "SELECT id, name, stock, status FROM products WHERE id = :id LIMIT 1"
        );
        $stmt->execute([':id' => $productId]);
        $produto = $stmt->fetch();

        if (!$produto || $produto['status'] !== 'ativo' || (int) $produto['stock'] <= 0) {
            definir_flash('warning', 'Este produto não está disponível no momento.');
            redirecionar('index.php');
        }

        $estoque = (int) $produto['stock'];
        $atualNoCarrinho = (int) ($_SESSION['cart'][$productId] ?? 0);
        $novaQtd = $atualNoCarrinho + $quantity;

        if ($novaQtd > $estoque) {
            $_SESSION['cart'][$productId] = $estoque;
            definir_flash(
                'warning',
                'Quantidade ajustada para o limite disponível em estoque (' . $estoque . ' un.) de "' . $produto['name'] . '".'
            );
        } else {
            $_SESSION['cart'][$productId] = $novaQtd;
            definir_flash('success', '"' . $produto['name'] . '" foi adicionado ao carrinho!');
        }

        redirecionar('cart.php');
    }

    if ($action === 'update') {
        $quantidades = $_POST['quantities'] ?? [];
        if (is_array($quantidades)) {
            $ajustouEstoque = false;

            foreach ($quantidades as $pid => $qtdBruta) {
                $productId = (int) $pid;
                $qtd = (int) $qtdBruta;

                if ($productId <= 0) {
                    continue;
                }

                if ($qtd <= 0) {
                    unset($_SESSION['cart'][$productId]);
                    continue;
                }

                $stmt = $pdo->prepare(
                    "SELECT stock, status FROM products WHERE id = :id LIMIT 1"
                );
                $stmt->execute([':id' => $productId]);
                $prod = $stmt->fetch();

                if (!$prod || $prod['status'] !== 'ativo' || (int) $prod['stock'] <= 0) {
                    unset($_SESSION['cart'][$productId]);
                    $ajustouEstoque = true;
                    continue;
                }

                $estoque = (int) $prod['stock'];
                if ($qtd > $estoque) {
                    $_SESSION['cart'][$productId] = $estoque;
                    $ajustouEstoque = true;
                } else {
                    $_SESSION['cart'][$productId] = $qtd;
                }
            }

            if ($ajustouEstoque) {
                definir_flash('warning', 'Carrinho atualizado. Alguns itens foram ajustados conforme o estoque disponível.');
            } else {
                definir_flash('success', 'Quantidades do carrinho atualizadas com sucesso.');
            }
        }
        redirecionar('cart.php');
    }

    if ($action === 'remove') {
        $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
        if ($productId && isset($_SESSION['cart'][$productId])) {
            unset($_SESSION['cart'][$productId]);
            definir_flash('info', 'Item removido do carrinho.');
        }
        redirecionar('cart.php');
    }

    if ($action === 'clear') {
        $_SESSION['cart'] = [];
        definir_flash('info', 'Seu carrinho foi esvaziado.');
        redirecionar('cart.php');
    }
}

$carrinho = carregar_carrinho($pdo);
if ($carrinho['adjusted']) {
    definir_flash('warning', 'Alguns itens do carrinho foram ajustados de acordo com a disponibilidade atual do estoque.');
}

$itens = $carrinho['items'];
$subtotal = $carrinho['subtotal'];
$total = $carrinho['total'];
$totalUnidades = contar_itens_carrinho();

$pageTitle = 'Carrinho de Compras — NovaStore';
$activePage = 'cart';
require_once __DIR__ . '/includes/header.php';
?>

<section class="container mt-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="section-heading mb-1">Carrinho de Compras</h1>
            <p class="section-subtitle mb-0">Revise seus itens antes de concluir o pedido.</p>
        </div>
        <a href="index.php#produtos" class="btn btn-nova-outline btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Continuar Comprando
        </a>
    </div>

    <?php if (empty($itens)): ?>
        <div class="nova-card p-5 text-center">
            <i class="bi bi-cart-x fs-1 text-muted d-block mb-3"></i>
            <h2 class="h4 fw-bold mb-2">Seu carrinho está vazio</h2>
            <p class="text-muted mb-4">Explore os produtos da NovaStore e adicione seus favoritos ao carrinho.</p>
            <a href="index.php#produtos" class="btn btn-nova px-4">Explorar Catálogo</a>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <!-- Lista de itens -->
            <div class="col-lg-8">
                <div class="nova-card p-3 p-md-4">
                    <div id="cart-unsaved-notice" class="alert alert-warning py-2 small d-none" role="status">
                        <i class="bi bi-info-circle me-1"></i>
                        Você alterou quantidades. Clique em <strong>Salvar Quantidades</strong> para confirmar no servidor antes de finalizar.
                    </div>

                    <form id="cart-update-form" action="cart.php" method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="update">

                        <div class="table-responsive">
                            <table class="table align-middle mb-0" id="cart-table">
                                <thead class="table-light">
                                    <tr class="small text-uppercase text-muted">
                                        <th>Produto</th>
                                        <th class="text-end">Preço</th>
                                        <th class="text-center">Quantidade</th>
                                        <th class="text-end">Subtotal</th>
                                        <th class="text-end">Ação</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($itens as $item): ?>
                                        <tr
                                            data-cart-item="true"
                                            data-unit-price="<?= e(number_format($item['price'], 2, '.', '')) ?>"
                                            data-max-stock="<?= (int) $item['stock'] ?>"
                                        >
                                            <td>
                                                <div class="d-flex align-items-center gap-3">
                                                    <img
                                                        src="<?= e(caminho_imagem_produto($item['image'])) ?>"
                                                        alt="<?= e($item['name']) ?>"
                                                        class="cart-thumb"
                                                    >
                                                    <div>
                                                        <a href="product.php?id=<?= (int) $item['id'] ?>" class="fw-semibold text-dark d-block">
                                                            <?= e($item['name']) ?>
                                                        </a>
                                                        <span class="small text-muted">Estoque: <?= (int) $item['stock'] ?> un.</span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="text-end fw-medium text-nowrap">
                                                <?= formatar_moeda($item['price']) ?>
                                            </td>
                                            <td class="text-center">
                                                <div class="qty-control">
                                                    <button type="button" class="btn-qty-minus" aria-label="Diminuir quantidade">−</button>
                                                    <input
                                                        type="number"
                                                        class="cart-qty-input"
                                                        name="quantities[<?= (int) $item['id'] ?>]"
                                                        value="<?= (int) $item['quantity'] ?>"
                                                        min="1"
                                                        max="<?= (int) $item['stock'] ?>"
                                                        aria-label="Quantidade de <?= e($item['name']) ?>"
                                                    >
                                                    <button type="button" class="btn-qty-plus" aria-label="Aumentar quantidade">+</button>
                                                </div>
                                            </td>
                                            <td class="text-end fw-bold text-nowrap cart-item-subtotal">
                                                <?= formatar_moeda($item['subtotal']) ?>
                                            </td>
                                            <td class="text-end">
                                                <button
                                                    type="submit"
                                                    form="remove-item-<?= (int) $item['id'] ?>"
                                                    class="btn btn-outline-danger btn-sm"
                                                    title="Remover item"
                                                    aria-label="Remover <?= e($item['name']) ?> do carrinho"
                                                >
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4 pt-3 border-top">
                            <button type="submit" form="clear-cart-form" class="btn btn-outline-dark btn-sm">
                                <i class="bi bi-x-circle me-1"></i>Limpar Carrinho
                            </button>
                            <button type="submit" class="btn btn-nova-outline">
                                <i class="bi bi-arrow-clockwise me-1"></i>Salvar Quantidades
                            </button>
                        </div>
                    </form>

                    <!-- Formulários auxiliares fora do form principal (HTML5 válido, sem aninhamento) -->
                    <?php foreach ($itens as $item): ?>
                        <form id="remove-item-<?= (int) $item['id'] ?>" action="cart.php" method="POST" class="d-none">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="remove">
                            <input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>">
                        </form>
                    <?php endforeach; ?>

                    <form id="clear-cart-form" action="cart.php" method="POST" class="d-none" data-confirm="Deseja remover todos os produtos do carrinho?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="clear">
                    </form>
                </div>
            </div>

            <!-- Resumo do Pedido -->
            <div class="col-lg-4">
                <aside class="nova-card p-4">
                    <h2 class="h5 fw-bold mb-3">Resumo do Pedido</h2>

                    <div class="d-flex justify-content-between small text-muted mb-2">
                        <span>Itens selecionados</span>
                        <span id="cart-summary-units" class="fw-semibold text-dark"><?= $totalUnidades ?></span>
                    </div>

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Subtotal</span>
                        <span id="cart-summary-subtotal" class="fw-semibold"><?= formatar_moeda($subtotal) ?></span>
                    </div>

                    <div class="d-flex justify-content-between mb-3">
                        <span class="text-muted">Frete simulado</span>
                        <span class="fw-semibold text-success">Grátis</span>
                    </div>

                    <hr>

                    <div class="d-flex justify-content-between align-items-baseline mb-4">
                        <span class="fs-6 fw-bold">Total</span>
                        <span id="cart-summary-total" class="fs-4 fw-bold product-price-accent"><?= formatar_moeda($total) ?></span>
                    </div>

                    <?php if (esta_logado()): ?>
                        <a href="checkout.php" class="btn btn-nova btn-lg w-100">
                            <i class="bi bi-bag-check me-2"></i>Finalizar Pedido
                        </a>
                    <?php else: ?>
                        <a href="login.php?next=checkout.php" class="btn btn-nova btn-lg w-100">
                            <i class="bi bi-box-arrow-in-right me-2"></i>Entrar para Finalizar
                        </a>
                        <p class="small text-muted text-center mt-2 mb-0">
                            Novo por aqui? <a href="register.php" class="fw-semibold">Crie sua conta</a>
                        </p>
                    <?php endif; ?>

                    <div class="mt-3 pt-3 border-top small text-muted">
                        <i class="bi bi-shield-check text-success me-1"></i>
                        Pedido simulado sem cobrança real. Estoque verificado no momento da confirmação.
                    </div>
                </aside>
            </div>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
