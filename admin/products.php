<?php
/**
 * ============================================================================
 * Gerenciamento de Produtos e Estoque (Admin)
 * Arquivo: admin/products.php
 * Descrição: Lista produtos, permite ajuste rápido de estoque, ativação/
 *            desativação e exclusão segura (respeitando integridade de pedidos).
 * ============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

exigir_admin();

$pdo = getConnection();

// Ações administrativas via POST com proteção CSRF
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verificar_csrf($_POST['csrf_token'] ?? null)) {
        definir_flash('danger', 'Token de segurança inválido. Tente novamente.');
        redirecionar('products.php');
    }

    $action = (string) ($_POST['action'] ?? '');
    $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);

    if (!$productId || $productId <= 0) {
        definir_flash('warning', 'Produto inválido.');
        redirecionar('products.php');
    }

    if ($action === 'update_stock') {
        $novoEstoque = filter_input(INPUT_POST, 'stock', FILTER_VALIDATE_INT);
        if ($novoEstoque === false || $novoEstoque === null || $novoEstoque < 0) {
            definir_flash('danger', 'Informe uma quantidade de estoque válida (0 ou maior).');
            redirecionar('products.php');
        }

        $stmt = $pdo->prepare('UPDATE products SET stock = :stock WHERE id = :id');
        $stmt->execute([
            ':stock' => $novoEstoque,
            ':id'    => $productId,
        ]);
        definir_flash('success', 'Estoque atualizado com sucesso.');
        redirecionar('products.php');
    }

    if ($action === 'toggle_status') {
        $stmtGet = $pdo->prepare('SELECT status FROM products WHERE id = :id LIMIT 1');
        $stmtGet->execute([':id' => $productId]);
        $atual = $stmtGet->fetchColumn();

        if ($atual !== false) {
            $novoStatus = ($atual === 'ativo') ? 'inativo' : 'ativo';
            $stmtUpd = $pdo->prepare('UPDATE products SET status = :status WHERE id = :id');
            $stmtUpd->execute([
                ':status' => $novoStatus,
                ':id'     => $productId,
            ]);
            definir_flash(
                'success',
                $novoStatus === 'ativo' ? 'Produto ativado no catálogo.' : 'Produto desativado do catálogo.'
            );
        }
        redirecionar('products.php');
    }

    if ($action === 'delete') {
        // Verifica se o produto já possui pedidos associados (integridade referencial)
        $stmtCheck = $pdo->prepare('SELECT COUNT(*) FROM order_items WHERE product_id = :id');
        $stmtCheck->execute([':id' => $productId]);
        $vinculado = (int) $stmtCheck->fetchColumn() > 0;

        if ($vinculado) {
            $stmtSoft = $pdo->prepare("UPDATE products SET status = 'inativo', stock = 0 WHERE id = :id");
            $stmtSoft->execute([':id' => $productId]);
            definir_flash(
                'warning',
                'Este produto possui histórico em pedidos e não pode ser removido definitivamente. Ele foi desativado e zerado no estoque.'
            );
        } else {
            $stmtDel = $pdo->prepare('DELETE FROM products WHERE id = :id');
            $stmtDel->execute([':id' => $productId]);
            definir_flash('success', 'Produto excluído com sucesso.');
        }
        redirecionar('products.php');
    }
}

$produtos = $pdo->query(
    'SELECT id, name, description, price, stock, image, status, updated_at
     FROM products
     ORDER BY id ASC'
)->fetchAll();

$adminTitle = 'Produtos — Admin NovaStore';
$adminActive = 'products';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<section class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Gerenciar Produtos</h1>
            <p class="text-muted small mb-0">Cadastre, edite, controle estoque e gerencie a disponibilidade do catálogo.</p>
        </div>
        <a href="product_form.php" class="btn btn-nova">
            <i class="bi bi-plus-circle me-1"></i>Novo Produto
        </a>
    </div>

    <div class="nova-card p-3 p-md-4">
        <?php if (empty($produtos)): ?>
            <p class="text-muted text-center py-4 mb-0">Nenhum produto cadastrado no sistema.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr class="small text-uppercase text-muted">
                            <th>Produto</th>
                            <th class="text-end">Preço (R$)</th>
                            <th style="width: 190px;">Estoque</th>
                            <th class="text-center">Status</th>
                            <th class="text-end">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($produtos as $produto): ?>
                            <?php $id = (int) $produto['id']; ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <img
                                            src="<?= e(caminho_imagem_produto((string) $produto['image'], '../')) ?>"
                                            alt="<?= e($produto['name']) ?>"
                                            class="admin-thumb"
                                        >
                                        <div>
                                            <div class="fw-semibold"><?= e($produto['name']) ?></div>
                                            <div class="small text-muted">ID #<?= $id ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-end fw-bold text-nowrap">
                                    <?= formatar_moeda($produto['price']) ?>
                                </td>
                                <td>
                                    <form action="products.php" method="POST" class="d-flex align-items-center gap-1">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="update_stock">
                                        <input type="hidden" name="product_id" value="<?= $id ?>">
                                        <input
                                            type="number"
                                            name="stock"
                                            value="<?= (int) $produto['stock'] ?>"
                                            min="0"
                                            class="form-control form-control-sm"
                                            style="width: 78px;"
                                            aria-label="Estoque de <?= e($produto['name']) ?>"
                                            required
                                        >
                                        <button type="submit" class="btn btn-outline-success btn-sm" title="Salvar estoque">
                                            <i class="bi bi-check-lg"></i>
                                        </button>
                                    </form>
                                </td>
                                <td class="text-center">
                                    <?php if ($produto['status'] === 'ativo'): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill">Ativo</span>
                                    <?php else: ?>
                                        <span class="badge bg-dark text-white px-3 py-2 rounded-pill">Inativo</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <div class="d-inline-flex gap-1">
                                        <a href="product_form.php?id=<?= $id ?>" class="btn btn-outline-dark btn-sm" title="Editar produto">
                                            <i class="bi bi-pencil"></i>
                                        </a>

                                        <form action="products.php" method="POST" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="product_id" value="<?= $id ?>">
                                            <button
                                                type="submit"
                                                class="btn btn-outline-secondary btn-sm"
                                                title="<?= $produto['status'] === 'ativo' ? 'Desativar produto' : 'Ativar produto' ?>"
                                            >
                                                <i class="bi <?= $produto['status'] === 'ativo' ? 'bi-eye-slash' : 'bi-eye' ?>"></i>
                                            </button>
                                        </form>

                                        <form
                                            action="products.php"
                                            method="POST"
                                            class="d-inline"
                                            data-confirm="Tem certeza que deseja excluir o produto '<?= e($produto['name']) ?>'?"
                                        >
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="product_id" value="<?= $id ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm" title="Excluir produto">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
