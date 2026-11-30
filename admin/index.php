<?php
/**
 * ============================================================================
 * Painel Administrativo (Dashboard)
 * Arquivo: admin/index.php
 * Acesso: Restrito a administradores (exigir_admin)
 * ============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

exigir_admin();

$pdo = getConnection();

// Indicadores principais (KPIs)
$totalProdutos = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$produtosAtivos = (int) $pdo->query("SELECT COUNT(*) FROM products WHERE status = 'ativo'")->fetchColumn();
$totalUsuarios = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$totalPedidos = (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$faturamento = (float) $pdo->query("SELECT COALESCE(SUM(total), 0) FROM orders WHERE status <> 'cancelado'")->fetchColumn();

// Produtos com estoque baixo (<= 5 unidades)
$stmtEstoqueBaixo = $pdo->query(
    'SELECT id, name, stock, price, status
     FROM products
     WHERE stock <= 5
     ORDER BY stock ASC, id ASC'
);
$estoqueBaixo = $stmtEstoqueBaixo->fetchAll();

// Últimos 5 pedidos registrados
$stmtRecentes = $pdo->query(
    'SELECT o.id, o.total, o.status, o.created_at, u.name AS customer_name
     FROM orders o
     INNER JOIN users u ON u.id = o.user_id
     ORDER BY o.created_at DESC, o.id DESC
     LIMIT 5'
);
$pedidosRecentes = $stmtRecentes->fetchAll();

$adminTitle = 'Dashboard — Admin NovaStore';
$adminActive = 'dashboard';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<section class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Painel Administrativo</h1>
            <p class="text-muted small mb-0">Visão geral dos produtos, clientes e pedidos da NovaStore.</p>
        </div>
        <a href="product_form.php" class="btn btn-nova">
            <i class="bi bi-plus-circle me-1"></i>Cadastrar Produto
        </a>
    </div>

    <!-- Cards de indicadores -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="admin-kpi-card">
                <div class="admin-kpi-label mb-1">Faturamento Simulado</div>
                <div class="admin-kpi-value text-success"><?= formatar_moeda($faturamento) ?></div>
                <div class="small text-muted mt-1">Pedidos não cancelados</div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="admin-kpi-card dark-accent">
                <div class="admin-kpi-label mb-1">Pedidos</div>
                <div class="admin-kpi-value"><?= $totalPedidos ?></div>
                <div class="small text-muted mt-1"><a href="orders.php">Gerenciar pedidos</a></div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="admin-kpi-card">
                <div class="admin-kpi-label mb-1">Produtos</div>
                <div class="admin-kpi-value"><?= $produtosAtivos ?> <span class="fs-6 text-muted fw-normal">/ <?= $totalProdutos ?></span></div>
                <div class="small text-muted mt-1">Ativos no catálogo</div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="admin-kpi-card dark-accent">
                <div class="admin-kpi-label mb-1">Usuários</div>
                <div class="admin-kpi-value"><?= $totalUsuarios ?></div>
                <div class="small text-muted mt-1"><a href="users.php">Ver cadastrados</a></div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Pedidos recentes -->
        <div class="col-lg-7">
            <div class="nova-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 fw-bold mb-0">Últimos Pedidos</h2>
                    <a href="orders.php" class="small fw-semibold">Ver todos</a>
                </div>

                <?php if (empty($pedidosRecentes)): ?>
                    <p class="text-muted small mb-0">Nenhum pedido registrado até o momento.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr class="small text-muted">
                                    <th>#</th>
                                    <th>Cliente</th>
                                    <th>Data</th>
                                    <th class="text-end">Total</th>
                                    <th class="text-end">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pedidosRecentes as $pedido): ?>
                                    <?php $st = info_status_pedido((string) $pedido['status']); ?>
                                    <tr>
                                        <td class="fw-bold">#<?= (int) $pedido['id'] ?></td>
                                        <td><?= e($pedido['customer_name']) ?></td>
                                        <td class="small text-muted"><?= e(formatar_data_br((string) $pedido['created_at'])) ?></td>
                                        <td class="text-end fw-semibold text-nowrap"><?= formatar_moeda($pedido['total']) ?></td>
                                        <td class="text-end">
                                            <span class="badge-status <?= e($st['class']) ?>"><?= e($st['label']) ?></span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Alerta de estoque baixo -->
        <div class="col-lg-5">
            <div class="nova-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 fw-bold mb-0">Alerta de Estoque Baixo</h2>
                    <a href="products.php" class="small fw-semibold">Gerenciar estoque</a>
                </div>

                <?php if (empty($estoqueBaixo)): ?>
                    <div class="alert alert-success small mb-0">
                        <i class="bi bi-check-circle me-1"></i>
                        Todos os produtos possuem mais de 5 unidades em estoque.
                    </div>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($estoqueBaixo as $prod): ?>
                            <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-semibold small"><?= e($prod['name']) ?></div>
                                    <div class="small text-muted"><?= formatar_moeda($prod['price']) ?> • <?= e(ucfirst((string) $prod['status'])) ?></div>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge <?= (int) $prod['stock'] === 0 ? 'bg-dark' : 'bg-warning text-dark' ?>">
                                        <?= (int) $prod['stock'] ?> un.
                                    </span>
                                    <a href="product_form.php?id=<?= (int) $prod['id'] ?>" class="btn btn-outline-dark btn-sm">Editar</a>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
