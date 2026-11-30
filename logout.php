<?php
/**
 * ============================================================================
 * Encerramento de Sessão (Logout)
 * Arquivo: logout.php
 * Descrição: Encerra a sessão autenticada com proteção CSRF.
 * ============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (!esta_logado()) {
    redirecionar('index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verificar_csrf($_POST['csrf_token'] ?? null)) {
        definir_flash('danger', 'Não foi possível validar a solicitação de saída. Tente novamente.');
        redirecionar('index.php');
    }

    encerrar_sessao();
    iniciar_sessao();
    definir_flash('info', 'Você saiu da sua conta com segurança.');
    redirecionar('index.php');
}

// Caso acessado diretamente via GET, exibe confirmação segura com token CSRF
$pageTitle = 'Sair da Conta — NovaStore';
require_once __DIR__ . '/includes/header.php';
?>

<section class="container py-5">
    <div class="auth-card text-center">
        <i class="bi bi-box-arrow-right fs-1 text-dark mb-3 d-block"></i>
        <h1 class="h4 fw-bold mb-2">Deseja sair da sua conta?</h1>
        <p class="text-muted small mb-4">Sua sessão atual na NovaStore será encerrada com segurança.</p>
        <form action="logout.php" method="POST" class="d-grid gap-2">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-nova-dark">Confirmar Saída</button>
            <a href="index.php" class="btn btn-outline-secondary">Voltar para a Loja</a>
        </form>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
