<?php
/**
 * ============================================================================
 * Histórico de Pedidos do Cliente
 * Arquivo: orders.php
 * Descrição: Exibe todos os pedidos realizados pelo cliente logado, seus itens,
 *            status atual e valores em Real Brasileiro (R$).
 * ============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

exigir_login('login.php?next=orders.php');

$pdo = getConnection();
$usuario = usuario_logado();

// Busca todos os pedidos do cliente logado
$stmtOrders = $pdo->prepare(
    'SELECT id, total, status, shipping_address, payment_method, created_at
     FROM orders
     WHERE user_id = :user_id
     ORDER BY created_at DESC, id DESC'
);
$stmtOrders->execute([':user_id' => (int) $usuario['id']]);
$pedidos = $stmtOrders->fetchAll();

// Busca os itens de todos os pedidos encontrados em uma única consulta
$itensPorPedido = [];
if (!empty($pedidos)) {
    $idsPedidos = array_map(static fn(array $p): int => (int) $p['id'], $pedidos);
    $placeholders = implode(',', array_fill(0, count($idsPedidos), '?'));

    $stmtItems = $pdo->prepare(
        "SELECT oi.order_id, oi.product_id, oi.quantity, oi.unit_price, oi.subtotal,
                p.name AS product_name, p.image AS product_image
         FROM order_items oi
         INNER JOIN products p ON p.id = oi.product_id
         WHERE oi.order_id IN ($placeholders)
         ORDER BY oi.id ASC"
    );
    $stmtItems->execute($idsPedidos);

    foreach ($stmtItems->fetchAll() as $item) {
        $itensPorPedido[(int) $item['order_id']][] = $item;
    }
}

$pageTitle = 'Meus Pedidos — NovaStore';
$activePage = 'orders';
require_once __DIR__ . '/includes/header.php';
?>

<section class="container mt-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="section-heading mb-1">Meus Pedidos</h1>
            <p class="section-subtitle mb-0">Acompanhe o histórico completo das suas compras na NovaStore.</p>
        </div>
        <a href="index.php#produtos" class="btn btn-nova btn-sm">
            <i class="bi bi-bag-plus me-1"></i>Fazer Nova Compra
        </a>
    </div>

    <?php if (empty($pedidos)): ?>
        <div class="nova-card p-5 text-center">
            <i class="bi bi-box-seam fs-1 text-muted d-block mb-3"></i>
            <h2 class="h4 fw-bold mb-2">Você ainda não realizou nenhum pedido</h2>
            <p class="text-muted mb-4">Escolha seus produtos favoritos no catálogo e finalize seu primeiro pedido simulado.</p>
            <a href="index.php#produtos" class="btn btn-nova px-4">Ver Catálogo</a>
        </div>
    <?php else: ?>
        <div class="d-grid gap-4">
            <?php foreach ($pedidos as $pedido): ?>
                <?php
                    $orderId = (int) $pedido['id'];
                    $statusInfo = info_status_pedido((string) $pedido['status']);
                    $itensPedido = $itensPorPedido[$orderId] ?? [];
                ?>
                <article class="nova-card overflow-hidden">
                    <div class="p-3 p-md-4 bg-light border-bottom d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div class="d-flex flex-wrap gap-4 small">
                            <div>
                                <div class="text-muted text-uppercase" style="font-size:0.72rem;">Pedido</div>
                                <div class="fw-bold text-dark">#<?= $orderId ?></div>
                            </div>
                            <div>
                                <div class="text-muted text-uppercase" style="font-size:0.72rem;">Data</div>
                                <div class="fw-semibold"><?= e(formatar_data_br((string) $pedido['created_at'])) ?></div>
                            </div>
                            <div>
                                <div class="text-muted text-uppercase" style="font-size:0.72rem;">Pagamento</div>
                                <div class="fw-semibold"><?= e($pedido['payment_method']) ?></div>
                            </div>
                            <div>
                                <div class="text-muted text-uppercase" style="font-size:0.72rem;">Total</div>
                                <div class="fw-bold text-success"><?= formatar_moeda($pedido['total']) ?></div>
                            </div>
                        </div>

                        <span class="badge-status <?= e($statusInfo['class']) ?>">
                            <?= e($statusInfo['label']) ?>
                        </span>
                    </div>

                    <div class="p-3 p-md-4">
                        <div class="small text-muted mb-3">
                            <i class="bi bi-geo-alt text-success me-1"></i>
                            <strong>Endereço de entrega:</strong> <?= e($pedido['shipping_address']) ?>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead class="table-light">
                                    <tr class="small text-muted">
                                        <th>Produto</th>
                                        <th class="text-center">Qtd.</th>
                                        <th class="text-end">Preço Unitário</th>
                                        <th class="text-end">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($itensPedido as $item): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <img
                                                        src="<?= e(caminho_imagem_produto((string) $item['product_image'])) ?>"
                                                        alt="<?= e($item['product_name']) ?>"
                                                        class="rounded border"
                                                        style="width:42px;height:42px;object-fit:cover;"
                                                    >
                                                    <span class="fw-medium"><?= e($item['product_name']) ?></span>
                                                </div>
                                            </td>
                                            <td class="text-center"><?= (int) $item['quantity'] ?></td>
                                            <td class="text-end text-nowrap"><?= formatar_moeda($item['unit_price']) ?></td>
                                            <td class="text-end fw-semibold text-nowrap"><?= formatar_moeda($item['subtotal']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
