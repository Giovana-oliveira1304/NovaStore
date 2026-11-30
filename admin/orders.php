<?php
/**
 * ============================================================================
 * Consulta e Gestão de Pedidos (Admin)
 * Arquivo: admin/orders.php
 * Descrição: Lista todos os pedidos da loja, exibe itens e dados do cliente,
 *            e permite atualizar o status com consistência transacional de estoque.
 * ============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

exigir_admin();

$pdo = getConnection();
$statusPermitidos = ['pendente', 'confirmado', 'enviado', 'entregue', 'cancelado'];

// Atualização do status de um pedido (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verificar_csrf($_POST['csrf_token'] ?? null)) {
        definir_flash('danger', 'Token de segurança inválido. Tente novamente.');
        redirecionar('orders.php');
    }

    $orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
    $novoStatus = (string) ($_POST['status'] ?? '');

    if (!$orderId || $orderId <= 0 || !in_array($novoStatus, $statusPermitidos, true)) {
        definir_flash('warning', 'Dados inválidos para atualização do pedido.');
        redirecionar('orders.php');
    }

    try {
        $pdo->beginTransaction();

        $stmtAtual = $pdo->prepare('SELECT id, status FROM orders WHERE id = :id FOR UPDATE');
        $stmtAtual->execute([':id' => $orderId]);
        $pedidoAtual = $stmtAtual->fetch();

        if (!$pedidoAtual) {
            throw new RuntimeException('Pedido não encontrado.');
        }

        $statusAnterior = (string) $pedidoAtual['status'];

        if ($statusAnterior === 'cancelado' && $novoStatus !== 'cancelado') {
            throw new RuntimeException('Pedidos já cancelados não podem ser reabertos para preservar o controle de estoque.');
        }

        // Ao cancelar um pedido ativo, devolve automaticamente os itens ao estoque
        if ($statusAnterior !== 'cancelado' && $novoStatus === 'cancelado') {
            $stmtItens = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = :order_id');
            $stmtItens->execute([':order_id' => $orderId]);
            $itensDevolver = $stmtItens->fetchAll();

            $stmtRestore = $pdo->prepare('UPDATE products SET stock = stock + :qty WHERE id = :id');
            foreach ($itensDevolver as $it) {
                $stmtRestore->execute([
                    ':qty' => (int) $it['quantity'],
                    ':id'  => (int) $it['product_id'],
                ]);
            }
        }

        $stmtUpdate = $pdo->prepare('UPDATE orders SET status = :status WHERE id = :id');
        $stmtUpdate->execute([
            ':status' => $novoStatus,
            ':id'     => $orderId,
        ]);

        $pdo->commit();

        $mensagem = 'Status do pedido #' . $orderId . ' atualizado para "' . ucfirst($novoStatus) . '".';
        if ($statusAnterior !== 'cancelado' && $novoStatus === 'cancelado') {
            $mensagem .= ' Os itens foram devolvidos ao estoque.';
        }
        definir_flash('success', $mensagem);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        definir_flash(
            'danger',
            $e instanceof RuntimeException ? $e->getMessage() : 'Erro ao atualizar status do pedido.'
        );
    }

    redirecionar('orders.php');
}

// Filtro opcional por status via GET
$filtroStatus = trim((string) ($_GET['status'] ?? ''));
if ($filtroStatus !== '' && in_array($filtroStatus, $statusPermitidos, true)) {
    $stmtOrders = $pdo->prepare(
        'SELECT o.id, o.total, o.status, o.shipping_address, o.payment_method, o.created_at,
                u.name AS customer_name, u.email AS customer_email
         FROM orders o
         INNER JOIN users u ON u.id = o.user_id
         WHERE o.status = :status
         ORDER BY o.created_at DESC, o.id DESC'
    );
    $stmtOrders->execute([':status' => $filtroStatus]);
} else {
    $filtroStatus = '';
    $stmtOrders = $pdo->query(
        'SELECT o.id, o.total, o.status, o.shipping_address, o.payment_method, o.created_at,
                u.name AS customer_name, u.email AS customer_email
         FROM orders o
         INNER JOIN users u ON u.id = o.user_id
         ORDER BY o.created_at DESC, o.id DESC'
    );
}
$pedidos = $stmtOrders->fetchAll();

// Carrega itens de todos os pedidos listados
$itensPorPedido = [];
if (!empty($pedidos)) {
    $ids = array_map(static fn(array $p): int => (int) $p['id'], $pedidos);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmtItens = $pdo->prepare(
        "SELECT oi.order_id, oi.quantity, oi.unit_price, oi.subtotal, p.name AS product_name
         FROM order_items oi
         INNER JOIN products p ON p.id = oi.product_id
         WHERE oi.order_id IN ($placeholders)
         ORDER BY oi.id ASC"
    );
    $stmtItens->execute($ids);
    foreach ($stmtItens->fetchAll() as $item) {
        $itensPorPedido[(int) $item['order_id']][] = $item;
    }
}

$adminTitle = 'Pedidos — Admin NovaStore';
$adminActive = 'orders';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<section class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Gerenciar Pedidos</h1>
            <p class="text-muted small mb-0">Consulte os pedidos realizados e atualize o andamento de cada entrega.</p>
        </div>

        <!-- Filtro por status -->
        <div class="d-flex flex-wrap gap-1">
            <a href="orders.php" class="btn btn-sm <?= $filtroStatus === '' ? 'btn-nova' : 'btn-outline-dark' ?>">Todos</a>
            <?php foreach ($statusPermitidos as $st): ?>
                <a href="orders.php?status=<?= e($st) ?>" class="btn btn-sm <?= $filtroStatus === $st ? 'btn-nova' : 'btn-outline-dark' ?>">
                    <?= e(ucfirst($st)) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if (empty($pedidos)): ?>
        <div class="nova-card p-5 text-center">
            <i class="bi bi-receipt fs-1 text-muted d-block mb-2"></i>
            <p class="text-muted mb-0">Nenhum pedido encontrado para o filtro selecionado.</p>
        </div>
    <?php else: ?>
        <div class="d-grid gap-4">
            <?php foreach ($pedidos as $pedido): ?>
                <?php
                    $orderId = (int) $pedido['id'];
                    $stInfo = info_status_pedido((string) $pedido['status']);
                    $itens = $itensPorPedido[$orderId] ?? [];
                    $cancelado = $pedido['status'] === 'cancelado';
                ?>
                <article class="nova-card overflow-hidden">
                    <div class="p-3 p-md-4 bg-white border-bottom d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div class="d-flex flex-wrap gap-4 small">
                            <div>
                                <div class="text-muted text-uppercase" style="font-size:0.72rem;">Pedido</div>
                                <div class="fw-bold">#<?= $orderId ?></div>
                            </div>
                            <div>
                                <div class="text-muted text-uppercase" style="font-size:0.72rem;">Cliente</div>
                                <div class="fw-semibold"><?= e($pedido['customer_name']) ?></div>
                                <div class="text-muted"><?= e($pedido['customer_email']) ?></div>
                            </div>
                            <div>
                                <div class="text-muted text-uppercase" style="font-size:0.72rem;">Data</div>
                                <div><?= e(formatar_data_br((string) $pedido['created_at'])) ?></div>
                            </div>
                            <div>
                                <div class="text-muted text-uppercase" style="font-size:0.72rem;">Total</div>
                                <div class="fw-bold text-success fs-6"><?= formatar_moeda($pedido['total']) ?></div>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="badge-status <?= e($stInfo['class']) ?>"><?= e($stInfo['label']) ?></span>

                            <?php if (!$cancelado): ?>
                                <form action="orders.php" method="POST" class="d-flex align-items-center gap-1" data-order-status-form="true">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="order_id" value="<?= $orderId ?>">
                                    <select name="status" class="form-select form-select-sm" aria-label="Alterar status do pedido #<?= $orderId ?>">
                                        <?php foreach ($statusPermitidos as $op): ?>
                                            <option value="<?= e($op) ?>" <?= $pedido['status'] === $op ? 'selected' : '' ?>>
                                                <?= e(ucfirst($op)) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-nova btn-sm">Atualizar</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="p-3 p-md-4 bg-light bg-opacity-50">
                        <div class="row g-2 small text-muted mb-3">
                            <div class="col-md-8">
                                <strong>Endereço:</strong> <?= e($pedido['shipping_address']) ?>
                            </div>
                            <div class="col-md-4 text-md-end">
                                <strong>Pagamento:</strong> <?= e($pedido['payment_method']) ?>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-sm bg-white border rounded mb-0">
                                <thead class="table-light">
                                    <tr class="small text-muted">
                                        <th>Produto</th>
                                        <th class="text-center">Qtd.</th>
                                        <th class="text-end">Unitário</th>
                                        <th class="text-end">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($itens as $item): ?>
                                        <tr>
                                            <td class="fw-medium"><?= e($item['product_name']) ?></td>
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

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
