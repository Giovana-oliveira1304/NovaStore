<?php
/**
 * ============================================================================
 * Camada: HTML5 + Bootstrap 5 + PHP (Cabeçalho Compartilhado da Loja)
 * Arquivo: includes/header.php
 * ============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

iniciar_sessao();

$pageTitle   = $pageTitle ?? 'NovaStore — Mini-Loja Virtual';
$activePage  = $activePage ?? '';
$searchQuery = isset($_GET['busca']) ? trim((string) $_GET['busca']) : '';
$usuario     = usuario_logado();
$qtdCarrinho = contar_itens_carrinho();
$flashes     = obter_flashes();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="NovaStore — Mini-Loja Virtual com produtos modernos, preços em Real Brasileiro e compra simples e segura.">
    <!-- Tipografia moderna -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 CSS e Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- CSS3 Personalizado da NovaStore -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <!-- Barra informativa superior -->
    <div class="topbar-nova">
        <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span><i class="bi bi-shield-check me-1 text-success"></i> Compra simulada segura • Preços em <strong>Real Brasileiro (R$)</strong></span>
            <span class="d-none d-sm-inline">Frete grátis para todo o Brasil em pedidos selecionados</span>
        </div>
    </div>

    <!-- Cabeçalho semântico com navegação responsiva Bootstrap 5 -->
    <header class="sticky-top">
        <nav class="navbar navbar-expand-lg navbar-nova" aria-label="Navegação principal">
            <div class="container gap-2">
                <!-- Logotipo NovaStore -->
                <a class="navbar-brand brand-logo me-2" href="index.php">
                    <span class="brand-mark" aria-hidden="true">
                        <i class="bi bi-bag-check-fill"></i>
                    </span>
                    <span>Nova<span class="accent">Store</span></span>
                </a>

                <!-- Atalho rápido do carrinho no mobile -->
                <div class="d-flex align-items-center gap-2 d-lg-none ms-auto">
                    <a href="cart.php" class="btn-cart-nav" aria-label="Ir para o carrinho de compras">
                        <i class="bi bi-cart3"></i>
                        <span class="cart-badge-count"><?= $qtdCarrinho ?></span>
                    </a>
                    <button class="navbar-toggler border-1" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNovaMenu" aria-controls="navbarNovaMenu" aria-expanded="false" aria-label="Abrir menu de navegação">
                        <span class="navbar-toggler-icon"></span>
                    </button>
                </div>

                <!-- Menu colapsável -->
                <div class="collapse navbar-collapse" id="navbarNovaMenu">
                    <!-- Campo de pesquisa -->
                    <form class="d-flex search-form-nova mx-lg-auto my-2 my-lg-0 flex-grow-1" style="max-width: 440px;" action="index.php" method="GET" role="search">
                        <label for="busca-produtos" class="visually-hidden">Pesquisar produtos</label>
                        <input
                            id="busca-produtos"
                            class="form-control"
                            type="search"
                            name="busca"
                            value="<?= e($searchQuery) ?>"
                            placeholder="Buscar fone, garrafa, mochila, relógio..."
                        >
                        <button class="btn btn-search-nova" type="submit" aria-label="Pesquisar">
                            <i class="bi bi-search"></i>
                        </button>
                    </form>

                    <!-- Links de navegação -->
                    <ul class="navbar-nav align-items-lg-center gap-1 ms-lg-3">
                        <li class="nav-item">
                            <a class="nav-link <?= $activePage === 'home' ? 'active' : '' ?>" href="index.php">Início</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="index.php#produtos">Produtos</a>
                        </li>

                        <?php if ($usuario !== null): ?>
                            <li class="nav-item">
                                <a class="nav-link <?= $activePage === 'orders' ? 'active' : '' ?>" href="orders.php">
                                    <i class="bi bi-box-seam me-1"></i>Meus Pedidos
                                </a>
                            </li>
                            <?php if (eh_admin()): ?>
                                <li class="nav-item">
                                    <a class="nav-link fw-semibold text-success" href="admin/index.php">
                                        <i class="bi bi-speedometer2 me-1"></i>Admin
                                    </a>
                                </li>
                            <?php endif; ?>
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle fw-semibold" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="bi bi-person-circle me-1"></i><?= e(explode(' ', $usuario['name'])[0]) ?>
                                </a>
                                <ul class="dropdown-menu dropdown-menu-end shadow-sm border">
                                    <li class="px-3 py-2 small text-muted border-bottom">
                                        <div class="fw-semibold text-dark"><?= e($usuario['name']) ?></div>
                                        <div><?= e($usuario['email']) ?></div>
                                    </li>
                                    <li><a class="dropdown-item py-2" href="orders.php"><i class="bi bi-receipt me-2"></i>Histórico de Pedidos</a></li>
                                    <?php if (eh_admin()): ?>
                                        <li><a class="dropdown-item py-2" href="admin/index.php"><i class="bi bi-gear me-2"></i>Painel Administrativo</a></li>
                                    <?php endif; ?>
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <form action="logout.php" method="POST" class="px-2">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="dropdown-item text-danger rounded py-2">
                                                <i class="bi bi-box-arrow-right me-2"></i>Sair da conta
                                            </button>
                                        </form>
                                    </li>
                                </ul>
                            </li>
                        <?php else: ?>
                            <li class="nav-item">
                                <a class="nav-link <?= $activePage === 'login' ? 'active' : '' ?>" href="login.php">Entrar</a>
                            </li>
                            <li class="nav-item">
                                <a class="btn btn-nova btn-sm px-3 ms-lg-1" href="register.php">Criar Conta</a>
                            </li>
                        <?php endif; ?>

                        <!-- Botão do carrinho no desktop -->
                        <li class="nav-item d-none d-lg-block ms-lg-2">
                            <a href="cart.php" class="btn-cart-nav <?= $activePage === 'cart' ? 'border-success' : '' ?>">
                                <i class="bi bi-cart3"></i>
                                <span>Carrinho</span>
                                <span class="cart-badge-count"><?= $qtdCarrinho ?></span>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>
    </header>

    <!-- Conteúdo Principal -->
    <main>
        <?php if (!empty($flashes)): ?>
            <div class="container mt-3">
                <?php foreach ($flashes as $flash): ?>
                    <?php
                        $tipoBootstrap = in_array($flash['type'], ['success', 'danger', 'warning', 'info'], true)
                            ? $flash['type']
                            : 'info';
                        $autoDismiss = in_array($tipoBootstrap, ['success', 'info'], true) ? 'true' : 'false';
                    ?>
                    <div class="alert alert-<?= e($tipoBootstrap) ?> alert-dismissible fade show shadow-sm" role="alert" data-auto-dismiss="<?= $autoDismiss ?>">
                        <?= e($flash['message']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
