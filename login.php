<?php
/**
 * ============================================================================
 * Login de Usuários (Clientes e Administradores)
 * Arquivo: login.php
 * Descrição: Autentica usuários via password_verify() e inicia sessão segura.
 * ============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

// Lista fechada de destinos permitidos após login (previne Open Redirect)
$destinosPermitidos = ['index.php', 'cart.php', 'checkout.php', 'orders.php', 'admin/index.php'];
$nextParam = trim((string) ($_GET['next'] ?? $_POST['next'] ?? ''));
$next = in_array($nextParam, $destinosPermitidos, true) ? $nextParam : '';

if (esta_logado()) {
    redirecionar($next !== '' ? $next : (eh_admin() ? 'admin/index.php' : 'index.php'));
}

$erros = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verificar_csrf($_POST['csrf_token'] ?? null)) {
        $erros[] = 'Token de segurança inválido. Recarregue a página e tente novamente.';
    } else {
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')), 'UTF-8');
        $senha = (string) ($_POST['password'] ?? '');

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erros[] = 'Informe um e-mail válido.';
        }
        if ($senha === '') {
            $erros[] = 'Informe sua senha.';
        }

        if (empty($erros)) {
            $pdo = getConnection();
            $stmt = $pdo->prepare(
                'SELECT id, name, email, password_hash, role
                 FROM users
                 WHERE email = :email
                 LIMIT 1'
            );
            $stmt->execute([':email' => $email]);
            $usuario = $stmt->fetch();

            if ($usuario && password_verify($senha, (string) $usuario['password_hash'])) {
                autenticar_usuario($usuario);
                definir_flash('success', 'Login realizado com sucesso. Olá, ' . $usuario['name'] . '!');

                if ($next !== '') {
                    redirecionar($next);
                }
                redirecionar($usuario['role'] === 'admin' ? 'admin/index.php' : 'index.php');
            } else {
                $erros[] = 'E-mail ou senha incorretos.';
            }
        }
    }
}

$pageTitle = 'Entrar — NovaStore';
$activePage = 'login';
require_once __DIR__ . '/includes/header.php';
?>

<section class="container py-4">
    <div class="auth-card">
        <div class="text-center mb-4">
            <span class="badge bg-dark text-white px-3 py-2 rounded-pill mb-2">
                <i class="bi bi-lock-fill me-1 text-success"></i>Acesso Seguro
            </span>
            <h1 class="h3 fw-bold mb-1">Entrar na NovaStore</h1>
            <p class="text-muted small mb-0">Acesse sua conta para comprar ou gerenciar pedidos.</p>
        </div>

        <?php if (!empty($erros)): ?>
            <div class="alert alert-danger" role="alert">
                <ul class="mb-0 ps-3 small">
                    <?php foreach ($erros as $erro): ?>
                        <li><?= e($erro) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form action="login.php" method="POST" data-validate="true" novalidate>
            <?= csrf_field() ?>
            <?php if ($next !== ''): ?>
                <input type="hidden" name="next" value="<?= e($next) ?>">
            <?php endif; ?>

            <div class="mb-3">
                <label for="email" class="form-label fw-semibold">E-mail</label>
                <input
                    type="email"
                    class="form-control"
                    id="email"
                    name="email"
                    value="<?= e($email) ?>"
                    placeholder="seuemail@exemplo.com"
                    required
                >
                <div class="invalid-feedback">Informe um e-mail válido.</div>
            </div>

            <div class="mb-4">
                <label for="password" class="form-label fw-semibold">Senha</label>
                <input
                    type="password"
                    class="form-control"
                    id="password"
                    name="password"
                    placeholder="Digite sua senha"
                    required
                >
                <div class="invalid-feedback">Informe sua senha.</div>
            </div>

            <button type="submit" class="btn btn-nova w-100 py-2">
                <i class="bi bi-box-arrow-in-right me-1"></i>Entrar
            </button>
        </form>

        <hr class="my-4">

        <p class="text-center small text-muted mb-0">
            Ainda não tem uma conta?
            <a href="register.php" class="fw-semibold">Cadastre-se gratuitamente</a>
        </p>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
