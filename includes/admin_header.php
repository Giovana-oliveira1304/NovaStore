<?php
/**
 * ============================================================================
 * Cabeçalho Compartilhado da Área Administrativa
 * Arquivo: includes/admin_header.php
 * ============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

iniciar_sessao();

$adminTitle = $adminTitle ?? 'Painel Administrativo — NovaStore';
$adminActive = $adminActive ?? 'dashboard';
$usuarioAdmin = usuario_logado();
$flashes = obter_flashes();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($adminTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="bg-light">
    <header>
        <nav class="navbar navbar-expand-lg navbar-dark admin-navbar" aria-label="Navegação administrativa">
            <div class="container">
                <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="index.php">
                    <span class="badge bg-success px-2 py-1">ADMIN</span>
                    <span>Nova<span style="color:#4ade80;">Store</span></span>
                </a>

                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNavMenu" aria-controls="adminNavMenu" aria-expanded="false" aria-label="Abrir menu administrativo">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="adminNavMenu">
                    <ul class="navbar-nav me-auto gap-1 mt-2 mt-lg-0">
                        <li class="nav-item">
                            <a class="nav-link <?= $adminActive === 'dashboard' ? 'active' : '' ?>" href="index.php">
                                <i class="bi bi-speedometer2 me-1"></i>Painel
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $adminActive === 'products' ? 'active' : '' ?>" href="products.php">
                                <i class="bi bi-box-seam me-1"></i>Produtos
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $adminActive === 'orders' ? 'active' : '' ?>" href="orders.php">
                                <i class="bi bi-receipt me-1"></i>Pedidos
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $adminActive === 'users' ? 'active' : '' ?>" href="users.php">
                                <i class="bi bi-people me-1"></i>Usuários
                            </a>
                        </li>
                    </ul>

                    <div class="d-flex flex-wrap align-items-center gap-2 mt-2 mt-lg-0">
                        <a href="../index.php" class="btn btn-outline-light btn-sm">
                            <i class="bi bi-shop me-1"></i>Ver Loja
                        </a>
                        <?php if ($usuarioAdmin !== null): ?>
                            <span class="small text-secondary d-none d-xl-inline">
                                <?= e($usuarioAdmin['name']) ?>
                            </span>
                            <form action="../logout.php" method="POST" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-nova btn-sm">
                                    <i class="bi bi-box-arrow-right me-1"></i>Sair
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </nav>
    </header>

    <main class="py-4">
        <?php if (!empty($flashes)): ?>
            <div class="container mb-3">
                <?php foreach ($flashes as $flash): ?>
                    <?php
                        $tipoBootstrap = in_array($flash['type'], ['success', 'danger', 'warning', 'info'], true)
                            ? $flash['type']
                            : 'info';
                    ?>
                    <div class="alert alert-<?= e($tipoBootstrap) ?> alert-dismissible fade show shadow-sm" role="alert">
                        <?= e($flash['message']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
