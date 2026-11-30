<?php
/**
 * ============================================================================
 * Cadastro de Clientes
 * Arquivo: register.php
 * Descrição: Valida dados, verifica e-mail único, aplica password_hash() e
 *            registra o novo cliente no banco de dados MySQL.
 * ============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

if (esta_logado()) {
    redirecionar('index.php');
}

$erros = [];
$nome = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verificar_csrf($_POST['csrf_token'] ?? null)) {
        $erros[] = 'Sessão de segurança expirada. Recarregue a página e tente novamente.';
    } else {
        $nome = trim((string) ($_POST['name'] ?? ''));
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')), 'UTF-8');
        $senha = (string) ($_POST['password'] ?? '');
        $confirmacao = (string) ($_POST['password_confirm'] ?? '');

        if ($nome === '' || mb_strlen($nome, 'UTF-8') < 3) {
            $erros[] = 'Informe seu nome completo (mínimo de 3 caracteres).';
        } elseif (mb_strlen($nome, 'UTF-8') > 100) {
            $erros[] = 'O nome deve ter no máximo 100 caracteres.';
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erros[] = 'Informe um endereço de e-mail válido.';
        } elseif (mb_strlen($email, 'UTF-8') > 150) {
            $erros[] = 'O e-mail deve ter no máximo 150 caracteres.';
        }

        if (strlen($senha) < 6) {
            $erros[] = 'A senha deve ter no mínimo 6 caracteres.';
        }

        if ($senha !== $confirmacao) {
            $erros[] = 'A confirmação de senha não confere com a senha informada.';
        }

        if (empty($erros)) {
            $pdo = getConnection();

            // Verifica se já existe conta com o mesmo e-mail
            $stmtCheck = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
            $stmtCheck->execute([':email' => $email]);

            if ($stmtCheck->fetch()) {
                $erros[] = 'Já existe uma conta cadastrada com este e-mail.';
            } else {
                $hash = password_hash($senha, PASSWORD_DEFAULT);

                $stmtInsert = $pdo->prepare(
                    "INSERT INTO users (name, email, password_hash, role)
                     VALUES (:name, :email, :password_hash, 'cliente')"
                );
                $stmtInsert->execute([
                    ':name'          => $nome,
                    ':email'         => $email,
                    ':password_hash' => $hash,
                ]);

                $novoId = (int) $pdo->lastInsertId();
                autenticar_usuario([
                    'id'    => $novoId,
                    'name'  => $nome,
                    'email' => $email,
                    'role'  => 'cliente',
                ]);

                definir_flash('success', 'Conta criada com sucesso! Bem-vindo(a) à NovaStore, ' . $nome . '.');
                redirecionar('index.php');
            }
        }
    }
}

$pageTitle = 'Criar Conta — NovaStore';
$activePage = 'register';
require_once __DIR__ . '/includes/header.php';
?>

<section class="container py-4">
    <div class="auth-card">
        <div class="text-center mb-4">
            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill mb-2">
                <i class="bi bi-person-plus-fill me-1"></i>Área do Cliente
            </span>
            <h1 class="h3 fw-bold mb-1">Criar sua conta</h1>
            <p class="text-muted small mb-0">Cadastre-se para finalizar pedidos e acompanhar seu histórico.</p>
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

        <form action="register.php" method="POST" data-validate="true" novalidate>
            <?= csrf_field() ?>

            <div class="mb-3">
                <label for="name" class="form-label fw-semibold">Nome completo</label>
                <input
                    type="text"
                    class="form-control"
                    id="name"
                    name="name"
                    value="<?= e($nome) ?>"
                    minlength="3"
                    maxlength="100"
                    placeholder="Ex.: Maria Oliveira"
                    required
                >
                <div class="invalid-feedback">Informe seu nome completo (mínimo de 3 caracteres).</div>
            </div>

            <div class="mb-3">
                <label for="email" class="form-label fw-semibold">E-mail</label>
                <input
                    type="email"
                    class="form-control"
                    id="email"
                    name="email"
                    value="<?= e($email) ?>"
                    maxlength="150"
                    placeholder="seuemail@exemplo.com"
                    required
                >
                <div class="invalid-feedback">Informe um endereço de e-mail válido.</div>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label fw-semibold">Senha</label>
                <input
                    type="password"
                    class="form-control"
                    id="password"
                    name="password"
                    minlength="6"
                    data-password-main="true"
                    placeholder="Mínimo de 6 caracteres"
                    required
                >
                <div class="invalid-feedback">A senha deve conter pelo menos 6 caracteres.</div>
            </div>

            <div class="mb-4">
                <label for="password_confirm" class="form-label fw-semibold">Confirmar senha</label>
                <input
                    type="password"
                    class="form-control"
                    id="password_confirm"
                    name="password_confirm"
                    minlength="6"
                    data-password-confirm="true"
                    placeholder="Repita a senha digitada"
                    required
                >
                <div class="invalid-feedback">Confirme sua senha corretamente.</div>
            </div>

            <button type="submit" class="btn btn-nova w-100 py-2">
                <i class="bi bi-check-circle me-1"></i>Criar Conta na NovaStore
            </button>
        </form>

        <hr class="my-4">

        <p class="text-center small text-muted mb-0">
            Já possui cadastro?
            <a href="login.php" class="fw-semibold">Entrar na minha conta</a>
        </p>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
