<?php
/**
 * ============================================================================
 * Página Inicial — Catálogo da NovaStore
 * Arquivo: index.php
 * Camadas integradas: HTML5, CSS3, Bootstrap 5, JavaScript, PHP e MySQL (PDO)
 * ============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

$pdo = getConnection();

// Leitura segura do termo de pesquisa informado pelo usuário (GET)
$busca = isset($_GET['busca']) ? trim((string) $_GET['busca']) : '';

if ($busca !== '') {
    $stmt = $pdo->prepare(
        "SELECT id, name, description, price, stock, image, status
         FROM products
         WHERE status = 'ativo'
           AND (name LIKE :termo_nome OR description LIKE :termo_desc)
         ORDER BY id ASC"
    );
    $termo = '%' . $busca . '%';
    $stmt->execute([
        ':termo_nome' => $termo,
        ':termo_desc' => $termo,
    ]);
} else {
    $stmt = $pdo->prepare(
        "SELECT id, name, description, price, stock, image, status
         FROM products
         WHERE status = 'ativo'
         ORDER BY id ASC"
    );
    $stmt->execute();
}

$produtos = $stmt->fetchAll();

$pageTitle  = $busca !== '' ? 'Busca: ' . $busca . ' — NovaStore' : 'NovaStore — Tecnologia e Estilo para o Dia a Dia';
$activePage = 'home';

require_once __DIR__ . '/includes/header.php';
?>

<!-- Seção 1: Banner Principal (Hero Comercial) -->
<section class="container mt-4">
    <div class="hero-banner">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <span class="hero-tag">
                    <i class="bi bi-lightning-charge-fill"></i>
                    Coleção NovaStore • Pronta Entrega
                </span>
                <h1>Tecnologia, praticidade e estilo em um só lugar.</h1>
                <p class="lead mb-4">
                    Descubra acessórios essenciais selecionados para acompanhar sua rotina de estudos, trabalho e lazer com qualidade e preços justos em Real Brasileiro.
                </p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="#produtos" class="btn btn-nova btn-lg px-4">
                        <i class="bi bi-grid me-2"></i>Ver Produtos
                    </a>
                    <a href="cart.php" class="btn btn-outline-light btn-lg px-4">
                        <i class="bi bi-cart3 me-2"></i>Abrir Carrinho
                    </a>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="hero-highlight-card">
                    <div class="row g-3 text-center text-sm-start">
                        <div class="col-6">
                            <div class="hero-stat-value">100% R$</div>
                            <div class="hero-stat-label">Preços transparentes em Real Brasileiro</div>
                        </div>
                        <div class="col-6">
                            <div class="hero-stat-value">Estoque Real</div>
                            <div class="hero-stat-label">Atualização imediata a cada pedido</div>
                        </div>
                        <div class="col-12">
                            <hr class="border-secondary opacity-25 my-1">
                        </div>
                        <div class="col-12 d-flex align-items-center gap-3">
                            <div class="rounded-3 bg-success bg-opacity-25 p-2 text-success fs-4">
                                <i class="bi bi-patch-check-fill"></i>
                            </div>
                            <div class="small text-light">
                                <strong>Destaques a partir de <?= formatar_moeda(79.90) ?></strong><br>
                                <span class="text-secondary">Cadastre-se em segundos e acompanhe seus pedidos.</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Seção 2: Diferenciais da Loja -->
<section class="container mt-4" aria-label="Diferenciais da NovaStore">
    <div class="row g-3">
        <div class="col-md-4">
            <div class="benefit-card">
                <div class="benefit-icon"><i class="bi bi-truck"></i></div>
                <div>
                    <h2 class="h6 fw-bold mb-1">Entrega Simulada Rápida</h2>
                    <p class="small text-muted mb-0">Acompanhe o status do pedido em tempo real na sua conta.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="benefit-card">
                <div class="benefit-icon"><i class="bi bi-shield-lock"></i></div>
                <div>
                    <h2 class="h6 fw-bold mb-1">Conta Segura</h2>
                    <p class="small text-muted mb-0">Senhas criptografadas e sessões protegidas com PHP.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="benefit-card">
                <div class="benefit-icon"><i class="bi bi-cash-stack"></i></div>
                <div>
                    <h2 class="h6 fw-bold mb-1">Valores em Reais (R$)</h2>
                    <p class="small text-muted mb-0">Cálculo automático de subtotal e total no carrinho.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Seção 3: Produtos em Destaque -->
<section id="produtos" class="container mt-5">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-2 mb-4">
        <div>
            <?php if ($busca !== ''): ?>
                <h2 class="section-heading mb-1">Resultados para "<?= e($busca) ?>"</h2>
                <p class="section-subtitle mb-0">
                    <?= count($produtos) ?> produto(s) encontrado(s).
                    <a href="index.php#produtos" class="ms-2 fw-semibold">Limpar pesquisa</a>
                </p>
            <?php else: ?>
                <h2 class="section-heading mb-1">Produtos em Destaque</h2>
                <p class="section-subtitle mb-0">Confira nosso catálogo selecionado com estoque atualizado.</p>
            <?php endif; ?>
        </div>
        <span class="badge bg-light text-dark border px-3 py-2 fw-semibold">
            <?= count($produtos) ?> item(ns) disponível(is)
        </span>
    </div>

    <?php if (empty($produtos)): ?>
        <div class="nova-card p-5 text-center">
            <i class="bi bi-search fs-1 text-muted d-block mb-3"></i>
            <h3 class="h5 fw-bold">Nenhum produto encontrado</h3>
            <p class="text-muted mb-4">
                Não encontramos itens correspondentes à sua pesquisa. Tente buscar por outro termo ou visualize todo o catálogo.
            </p>
            <a href="index.php" class="btn btn-nova">Ver Todos os Produtos</a>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($produtos as $produto): ?>
                <?php
                    $estoque = (int) $produto['stock'];
                    $disponivel = $estoque > 0;
                    $imgSrc = caminho_imagem_produto((string) $produto['image']);
                ?>
                <div class="col-12 col-sm-6 col-lg-3">
                    <article class="card product-card h-100">
                        <div class="product-image-wrap position-relative">
                            <a href="product.php?id=<?= (int) $produto['id'] ?>" class="d-block w-100 h-100">
                                <img
                                    src="<?= e($imgSrc) ?>"
                                    alt="<?= e($produto['name']) ?>"
                                    class="card-img-top"
                                    loading="lazy"
                                >
                            </a>
                            <?php if (!$disponivel): ?>
                                <span class="stock-pill out-stock">Esgotado</span>
                            <?php elseif ($estoque <= 5): ?>
                                <span class="stock-pill low-stock">Últimas <?= $estoque ?> un.</span>
                            <?php else: ?>
                                <span class="stock-pill in-stock">Em estoque (<?= $estoque ?>)</span>
                            <?php endif; ?>

                            <button
                                type="button"
                                class="btn-quick-view"
                                title="Visualização rápida"
                                aria-label="Visualização rápida de <?= e($produto['name']) ?>"
                                data-bs-toggle="modal"
                                data-bs-target="#modalProdutoRapido"
                                data-product-id="<?= (int) $produto['id'] ?>"
                                data-product-name="<?= e($produto['name']) ?>"
                                data-product-description="<?= e($produto['description']) ?>"
                                data-product-price="<?= e(formatar_moeda($produto['price'])) ?>"
                                data-product-stock="<?= $estoque ?>"
                                data-product-image="<?= e($imgSrc) ?>"
                            >
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>

                        <div class="card-body product-card-body d-flex flex-column">
                            <h3 class="card-title product-title">
                                <a href="product.php?id=<?= (int) $produto['id'] ?>">
                                    <?= e($produto['name']) ?>
                                </a>
                            </h3>

                            <p class="card-text product-description">
                                <?= e($produto['description']) ?>
                            </p>

                            <div class="mt-auto">
                                <div class="d-flex justify-content-between align-items-baseline mb-3">
                                    <span class="product-price"><?= formatar_moeda($produto['price']) ?></span>
                                    <a href="product.php?id=<?= (int) $produto['id'] ?>" class="small fw-semibold">
                                        Detalhes <i class="bi bi-arrow-right-short"></i>
                                    </a>
                                </div>

                                <form action="cart.php" method="POST">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="add">
                                    <input type="hidden" name="product_id" value="<?= (int) $produto['id'] ?>">
                                    <input type="hidden" name="quantity" value="1">
                                    <button
                                        type="submit"
                                        class="btn btn-nova w-100"
                                        <?= !$disponivel ? 'disabled' : '' ?>
                                    >
                                        <i class="bi bi-cart-plus me-1"></i>
                                        <?= $disponivel ? 'Adicionar ao Carrinho' : 'Indisponível' ?>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<!-- Modal Bootstrap 5: Visualização Rápida do Produto -->
<div class="modal fade modal-nova" id="modalProdutoRapido" tabindex="-1" aria-labelledby="modalProdutoRapidoTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5 fw-bold mb-0" id="modalProdutoRapidoTitulo">Detalhes do Produto</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-4 align-items-center">
                    <div class="col-md-5">
                        <div class="bg-light border rounded-3 overflow-hidden" style="aspect-ratio: 1 / 1;">
                            <img id="qv-product-image" src="assets/images/placeholder-product.svg" alt="" class="w-100 h-100 object-fit-cover">
                        </div>
                    </div>
                    <div class="col-md-7">
                        <span id="qv-product-stock-badge" class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill mb-2"></span>
                        <h3 id="qv-product-name" class="h4 fw-bold mb-2"></h3>
                        <div id="qv-product-price" class="fs-3 fw-bold product-price-accent mb-3"></div>
                        <p id="qv-product-description" class="text-secondary small mb-4"></p>

                        <form action="cart.php" method="POST" id="qv-cart-form" class="d-flex flex-wrap align-items-center gap-2">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="add">
                            <input type="hidden" name="product_id" id="qv-product-id" value="">
                            <div class="input-group" style="max-width: 130px;">
                                <span class="input-group-text small">Qtd</span>
                                <input type="number" name="quantity" id="qv-product-qty" class="form-control text-center" value="1" min="1" max="1" data-mask="integer" required>
                            </div>
                            <button type="submit" id="qv-submit-btn" class="btn btn-nova flex-grow-1">
                                <i class="bi bi-cart-plus me-1"></i>Adicionar ao Carrinho
                            </button>
                        </form>

                        <div class="mt-3">
                            <a id="qv-product-link" href="index.php" class="small fw-semibold">
                                Abrir página completa do produto <i class="bi bi-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
