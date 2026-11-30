<?php
/**
 * ============================================================================
 * Configuração Inicial Segura da Primeira Conta Administradora
 * Arquivo: admin/setup_admin.php
 * Segurança:
 *   - Só permite criar um administrador se NÃO houver nenhum usuário com
 *     role = 'admin' no banco de dados.
 *   - Após o cadastro do primeiro administrador, a rota bloqueia novas
 *     criações automaticamente (HTTP 403), evitando senhas fixas no código.
 * ============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

iniciar_sessao();
$pdo = getConnection();

$qtdAdmins = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
$bloqueado = $qtdAdmins > 0;

$erros = [];
$nome = '';
$email = '';

if ($bloqueado) {
    http_response_code(403);
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verificar_csrf($_POST['csrf_token'] ?? null)) {
        $erros[] = 'Token de segurança inválido. Recarregue a página e tente novamente.';
    } else {
        $nome = trim((string) ($_POST['name'] ?? ''));
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')), 'UTF-8');
        $senha = (string) ($_POST['password'] ?? '');
        $confirmacao = (string) ($_POST['password_confirm'] ?? '');

        if ($nome === '' || mb_strlen($nome, 'UTF-8') < 3) {
            $erros[] = 'Informe o nome do administrador (mínimo de 3 caracteres).';
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erros[] = 'Informe um endereço de e-mail válido.';
        }

        if (strlen($senha) < 8) {
            $erros[] = 'A senha do administrador deve conter pelo menos 8 caracteres.';
        }

        if ($senha !== $confirmacao) {
            $erros[] = 'A confirmação de senha não confere.';
        }

        if (empty($erros)) {
            // Revalida dentro de transação para evitar condição de corrida
            try {
                $pdo->beginTransaction();

                $jaExisteAdmin = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin' FOR UPDATE")->fetchColumn();
                if ($jaExisteAdmin > 0) {
                    $pdo->rollBack();
                    $bloqueado = true;
                    http_response_code(403);
                } else {
                    $stmtEmail = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
                    $stmtEmail->execute([':email' => $email]);
                    if ($stmtEmail->fetch()) {
                        $pdo->rollBack();
                        $erros[] = 'Já existe um usuário cadastrado com este e-mail.';
                    } else {
                        $stmtIns = $pdo->prepare(
                            "INSERT INTO users (name, email, password_hash, role)
                             VALUES (:name, :email, :password_hash, 'admin')"
                        );
                        $stmtIns->execute([
                            ':name'          => $nome,
                            ':email'         => $email,
                            ':password_hash' => password_hash($senha, PASSWORD_DEFAULT),
                        ]);

                        $novoAdminId = (int) $pdo->lastInsertId();
                        $pdo->commit();

                        autenticar_usuario([
                            'id'    => $novoAdminId,
                            'name'  => $nome,
                            'email' => $email,
                            'role'  => 'admin',
                        ]);

                        definir_flash('success', 'Conta administradora criada com sucesso! A página de setup foi bloqueada automaticamente.');
                        redirecionar('index.php');
                    }
                }
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $erros[] = 'Erro ao cadastrar o administrador. Tente novamente.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuração do Administrador — NovaStore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="bg-light">
    <main class="container py-5">
        <div class="auth-card">
            <div class="text-center mb-4">
                <span class="badge bg-dark text-white px-3 py-2 rounded-pill mb-2">
                    <i class="bi bi-shield-lock-fill text-success me-1"></i>Instalação Segura
                </span>
                <h1 class="h4 fw-bold mb-1">Nova<span class="text-success">Store</span> — Primeiro Administrador</h1>
            </div>

            <?php if ($bloqueado): ?>
                <div class="alert alert-warning" role="alert">
                    <strong>Configuração já concluída.</strong><br>
                    Já existe uma conta administradora cadastrada no banco de dados. Por segurança, esta tela foi bloqueada automaticamente.
                </div>
                <div class="d-grid gap-2">
                    <a href="../login.php" class="btn btn-nova">Ir para o Login</a>
                    <a href="../index.php" class="btn btn-outline-dark">Voltar para a Loja</a>
                </div>
            <?php else: ?>
                <p class="small text-muted text-center mb-4">
                    Nenhuma conta administradora foi encontrada. Preencha o formulário abaixo para criar o primeiro administrador com senha criptografada.
                </p>

                <?php if (!empty($erros)): ?>
                    <div class="alert alert-danger" role="alert">
                        <ul class="mb-0 ps-3 small">
                            <?php foreach ($erros as $erro): ?>
                                <li><?= e($erro) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form action="setup_admin.php" method="POST" data-validate="true" novalidate>
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="name" class="form-label fw-semibold">Nome do administrador</label>
                        <input type="text" id="name" name="name" class="form-control" value="<?= e($nome) ?>" minlength="3" required>
                        <div class="invalid-feedback">Informe o nome completo.</div>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label fw-semibold">E-mail administrativo</label>
                        <input type="email" id="email" name="email" class="form-control" value="<?= e($email) ?>" placeholder="admin@novastore.local" required>
                        <div class="invalid-feedback">Informe um e-mail válido.</div>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label fw-semibold">Senha (mínimo 8 caracteres)</label>
                        <input type="password" id="password" name="password" class="form-control" minlength="8" data-password-main="true" required>
                        <div class="invalid-feedback">A senha deve ter no mínimo 8 caracteres.</div>
                    </div>

                    <div class="mb-4">
                        <label for="password_confirm" class="form-label fw-semibold">Confirmar senha</label>
                        <input type="password" id="password_confirm" name="password_confirm" class="form-control" minlength="8" data-password-confirm="true" required>
                        <div class="invalid-feedback">As senhas devem ser iguais.</div>
                    </div>

                    <button type="submit" class="btn btn-nova w-100 py-2">
                        <i class="bi bi-shield-check me-1"></i>Criar Conta Administradora
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </main>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <script src="../assets/js/main.js"></script>
</body>
</html>
