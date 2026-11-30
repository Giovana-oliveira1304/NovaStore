<?php
/**
 * ============================================================================
 * Página Individual do Produto
 * Arquivo: product.php
 * Descrição: Exibe fotografia, descrição completa, disponibilidade em estoque,
 *            preço em Real Brasileiro e formulário para adicionar ao carrinho.
 * ============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

$pdo = getConnection();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    definir_flash('warning', 'Produto inválido ou não especificado.');
    redirecionar('index.php');
}

$stmt = $pdo->prepare(
    "SELECT id, name, description, price, stock, image, status
     FROM products
     WHERE id = :id AND status = 'ativo'
     LIMIT 1"
);
$stmt->execute([':id' => $id]);
$produto = $stmt->fetch();

if (!$produto) {
    definir_flash('warning', 'Produto não encontrado ou indisponível no momento.');
    redirecionar('index.php');
}

// Busca outros produtos ativos para recomendação
$stmtRel = $pdo->prepare(
    "SELECT id, name, price, stock, image
     FROM products
     WHERE status = 'ativo' AND id <> :id
     ORDER BY id ASC
     LIMIT 3"
);
$stmtRel->execute([':id' => $id]);
$relacionados = $stmtRel->fetchAll();

$estoque = (int) $produto['stock'];
$disponivel = $estoque > 0;
$pageTitle = $produto['name'] . ' — NovaStore';
$activePage = 'home';

require_once __DIR__ . '/includes/header.php';
?>

<section class="container mt-4">
    <!-- Trilha de navegação (Breadcrumb) -->
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small mb-0">
            <li class="breadcrumb-item"><a href="index.php">Início</a></li>
            <li class="breadcrumb-item"><a href="index.php#produtos">Produtos</a></li>
            <li class="breadcrumb-item active text-dark" aria-current="page"><?= e($produto['name']) ?></li>
        </ol>
    </nav>

    <div class="product-detail-card">
        <div class="row g-4 align-items-center">
            <!-- Fotografia do produto -->
            <div class="col-md-5">
                <div class="product-detail-img-box">
                    <img
                        src="<?= e(caminho_imagem_produto((string) $produto['image'])) ?>"
                        alt="<?= e($produto['name']) ?>"
                    >
                </div>
            </div>

            <!-- Informações e compra -->
            <div class="col-md-7">
                <div class="mb-2">
                    <?php if ($disponivel): ?>
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill">
                            <i class="bi bi-check-circle-fill me-1"></i>Disponível — <?= $estoque ?> unidade(s) em estoque
                        </span>
                    <?php else: ?>
                        <span class="badge bg-dark text-white px-3 py-2 rounded-pill">
                            <i class="bi bi-x-circle me-1"></i>Produto Esgotado
                        </span>
                    <?php endif; ?>
                </div>

                <h1 class="h2 fw-bold mt-2 mb-3"><?= e($produto['name']) ?></h1>

                <div class="mb-3">
                    <span class="display-6 fw-bold product-price-accent"><?= formatar_moeda($produto['price']) ?></span>
                    <div class="small text-muted mt-1">Preço à vista em Real Brasileiro (R$) • Pedido simulado sem cobrança real</div>
                </div>

                <hr class="my-4">

                <h2 class="h6 fw-bold text-uppercase text-muted mb-2">Descrição do Produto</h2>
                <p class="text-secondary mb-4"><?= nl2br(e($produto['description'])) ?></p>

                <?php if ($disponivel): ?>
                    <form action="cart.php" method="POST" class="d-flex flex-wrap align-items-center gap-3">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="product_id" value="<?= (int) $produto['id'] ?>">

                        <div>
                            <label for="quantidade-produto" class="form-label small fw-semibold mb-1 d-block">Quantidade</label>
                            <div class="qty-control" id="product-qty-selector">
                                <button type="button" class="btn-prod-minus" aria-label="Diminuir quantidade">−</button>
                                <input
                                    id="quantidade-produto"
                                    type="number"
                                    name="quantity"
                                    value="1"
                                    min="1"
                                    max="<?= $estoque ?>"
                                    required
                                >
                                <button type="button" class="btn-prod-plus" aria-label="Aumentar quantidade">+</button>
                            </div>
                        </div>

                        <div class="flex-grow-1 pt-sm-4">
                            <button type="submit" class="btn btn-nova btn-lg w-100">
                                <i class="bi bi-cart-plus me-2"></i>Adicionar ao Carrinho
                            </button>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="alert alert-secondary mb-0">
                        Este produto está temporariamente sem estoque. Confira outros itens disponíveis na loja.
                    </div>
                <?php endif; ?>

                <div class="mt-4 pt-3 border-top d-flex flex-wrap gap-4 small text-muted">
                    <span><i class="bi bi-shield-check text-success me-1"></i>Verificação automática de estoque</span>
                    <span><i class="bi bi-arrow-left-right text-success me-1"></i>Código do produto: #<?= (int) $produto['id'] ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Outros produtos da loja -->
    <?php if (!empty($relacionados)): ?>
        <div class="mt-5">
            <h2 class="section-heading h4 mb-3">Você também pode gostar</h2>
            <div class="row g-4">
                <?php foreach ($relacionados as $item): ?>
                    <div class="col-12 col-sm-6 col-md-4">
                        <article class="card product-card h-100">
                            <a href="product.php?id=<?= (int) $item['id'] ?>" class="product-image-wrap">
                                <img
                                    src="<?= e(caminho_imagem_produto((string) $item['image'])) ?>"
                                    alt="<?= e($item['name']) ?>"
                                    class="card-img-top"
                                    loading="lazy"
                                >
                            </a>
                            <div class="card-body product-card-body d-flex flex-column">
                                <h3 class="card-title product-title">
                                    <a href="product.php?id=<?= (int) $item['id'] ?>"><?= e($item['name']) ?></a>
                                </h3>
                                <div class="d-flex justify-content-between align-items-center mt-auto pt-2">
                                    <span class="product-price fs-5"><?= formatar_moeda($item['price']) ?></span>
                                    <a href="product.php?id=<?= (int) $item['id'] ?>" class="btn btn-nova-outline btn-sm">Ver Produto</a>
                                </div>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
