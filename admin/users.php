<?php
/**
 * ============================================================================
 * Gerenciamento Completo de Usuários (CRUD Admin)
 * Arquivo: admin/users.php
 * Acesso: Restrito a administradores (exigir_admin)
 * Operações: Listar/Pesquisar (GET), Cadastrar, Editar e Excluir (POST + CSRF)
 * ============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

exigir_admin();

$pdo = getConnection();
$adminLogado = usuario_logado();
$perfisPermitidos = ['cliente', 'admin'];

// Processamento de ações POST (Create, Update, Delete) com CSRF e Prepared Statements
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verificar_csrf($_POST['csrf_token'] ?? null)) {
        definir_flash('danger', 'Token de segurança inválido. Recarregue a página e tente novamente.');
        redirecionar('users.php');
    }

    $action = (string) ($_POST['action'] ?? '');

    // ------------------------------------------------------------------------
    // CREATE: Cadastrar novo usuário (cliente ou administrador)
    // ------------------------------------------------------------------------
    if ($action === 'create') {
        $nome = trim((string) ($_POST['name'] ?? ''));
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')), 'UTF-8');
        $role = (string) ($_POST['role'] ?? 'cliente');
        $senha = (string) ($_POST['password'] ?? '');
        $confirmacao = (string) ($_POST['password_confirm'] ?? '');

        $erros = [];
        if ($nome === '' || mb_strlen($nome, 'UTF-8') < 3 || mb_strlen($nome, 'UTF-8') > 100) {
            $erros[] = 'Informe um nome válido (entre 3 e 100 caracteres).';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email, 'UTF-8') > 150) {
            $erros[] = 'Informe um endereço de e-mail válido.';
        }
        if (!in_array($role, $perfisPermitidos, true)) {
            $erros[] = 'Selecione um perfil válido (Cliente ou Administrador).';
        }
        if (strlen($senha) < 6) {
            $erros[] = 'A senha deve ter no mínimo 6 caracteres.';
        }
        if ($senha !== $confirmacao) {
            $erros[] = 'A confirmação de senha não confere.';
        }

        if (empty($erros)) {
            $stmtCheck = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
            $stmtCheck->execute([':email' => $email]);
            if ($stmtCheck->fetch()) {
                $erros[] = 'Já existe um usuário cadastrado com este e-mail.';
            }
        }

        if (!empty($erros)) {
            definir_flash('danger', implode(' ', $erros));
            redirecionar('users.php');
        }

        $stmtInsert = $pdo->prepare(
            'INSERT INTO users (name, email, password_hash, role)
             VALUES (:name, :email, :password_hash, :role)'
        );
        $stmtInsert->execute([
            ':name'          => $nome,
            ':email'         => $email,
            ':password_hash' => password_hash($senha, PASSWORD_DEFAULT),
            ':role'          => $role,
        ]);

        definir_flash('success', 'Usuário "' . $nome . '" cadastrado com sucesso.');
        redirecionar('users.php');
    }

    // ------------------------------------------------------------------------
    // UPDATE: Editar nome, e-mail, perfil e (opcionalmente) senha do usuário
    // ------------------------------------------------------------------------
    if ($action === 'update') {
        $userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
        $nome = trim((string) ($_POST['name'] ?? ''));
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')), 'UTF-8');
        $role = (string) ($_POST['role'] ?? 'cliente');
        $senha = (string) ($_POST['password'] ?? '');
        $confirmacao = (string) ($_POST['password_confirm'] ?? '');

        if (!$userId || $userId <= 0) {
            definir_flash('warning', 'Usuário inválido.');
            redirecionar('users.php');
        }

        $stmtAtual = $pdo->prepare('SELECT id, role FROM users WHERE id = :id LIMIT 1');
        $stmtAtual->execute([':id' => $userId]);
        $usuarioAtual = $stmtAtual->fetch();

        if (!$usuarioAtual) {
            definir_flash('warning', 'Usuário não encontrado.');
            redirecionar('users.php');
        }

        $erros = [];
        if ($nome === '' || mb_strlen($nome, 'UTF-8') < 3 || mb_strlen($nome, 'UTF-8') > 100) {
            $erros[] = 'Informe um nome válido (entre 3 e 100 caracteres).';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email, 'UTF-8') > 150) {
            $erros[] = 'Informe um endereço de e-mail válido.';
        }
        if (!in_array($role, $perfisPermitidos, true)) {
            $erros[] = 'Perfil selecionado inválido.';
        }

        // Impede que o administrador atual remova o próprio acesso administrativo
        if ($userId === (int) $adminLogado['id'] && $role !== 'admin') {
            $erros[] = 'Você não pode alterar o seu próprio perfil de Administrador para Cliente.';
        }

        // Impede deixar o sistema sem nenhum administrador
        if ($usuarioAtual['role'] === 'admin' && $role !== 'admin') {
            $totalAdmins = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
            if ($totalAdmins <= 1) {
                $erros[] = 'Não é possível rebaixar o único administrador do sistema.';
            }
        }

        // Verifica duplicidade de e-mail em outro registro
        if (empty($erros)) {
            $stmtEmail = $pdo->prepare('SELECT id FROM users WHERE email = :email AND id <> :id LIMIT 1');
            $stmtEmail->execute([':email' => $email, ':id' => $userId]);
            if ($stmtEmail->fetch()) {
                $erros[] = 'Este e-mail já está em uso por outro usuário.';
            }
        }

        // Valida nova senha apenas se o administrador desejar alterá-la
        $atualizarSenha = ($senha !== '' || $confirmacao !== '');
        if ($atualizarSenha) {
            if (strlen($senha) < 6) {
                $erros[] = 'A nova senha deve ter no mínimo 6 caracteres.';
            } elseif ($senha !== $confirmacao) {
                $erros[] = 'A confirmação da nova senha não confere.';
            }
        }

        if (!empty($erros)) {
            definir_flash('danger', implode(' ', $erros));
            redirecionar('users.php');
        }

        if ($atualizarSenha) {
            $stmtUpd = $pdo->prepare(
                'UPDATE users
                 SET name = :name, email = :email, role = :role, password_hash = :password_hash
                 WHERE id = :id'
            );
            $stmtUpd->execute([
                ':name'          => $nome,
                ':email'         => $email,
                ':role'          => $role,
                ':password_hash' => password_hash($senha, PASSWORD_DEFAULT),
                ':id'            => $userId,
            ]);
        } else {
            $stmtUpd = $pdo->prepare(
                'UPDATE users
                 SET name = :name, email = :email, role = :role
                 WHERE id = :id'
            );
            $stmtUpd->execute([
                ':name'  => $nome,
                ':email' => $email,
                ':role'  => $role,
                ':id'    => $userId,
            ]);
        }

        // Atualiza os dados da sessão caso o administrador tenha editado a própria conta
        if ($userId === (int) $adminLogado['id']) {
            $_SESSION['user']['name'] = $nome;
            $_SESSION['user']['email'] = $email;
        }

        definir_flash('success', 'Dados do usuário "' . $nome . '" atualizados com sucesso.');
        redirecionar('users.php');
    }

    // ------------------------------------------------------------------------
    // DELETE: Exclusão segura de usuário (respeitando integridade de pedidos)
    // ------------------------------------------------------------------------
    if ($action === 'delete') {
        $userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
        if (!$userId || $userId <= 0) {
            definir_flash('warning', 'Usuário inválido.');
            redirecionar('users.php');
        }

        if ($userId === (int) $adminLogado['id']) {
            definir_flash('danger', 'Você não pode excluir a própria conta enquanto estiver logado.');
            redirecionar('users.php');
        }

        $stmtAlvo = $pdo->prepare('SELECT id, name, role FROM users WHERE id = :id LIMIT 1');
        $stmtAlvo->execute([':id' => $userId]);
        $usuarioAlvo = $stmtAlvo->fetch();

        if (!$usuarioAlvo) {
            definir_flash('warning', 'Usuário não encontrado.');
            redirecionar('users.php');
        }

        if ($usuarioAlvo['role'] === 'admin') {
            $totalAdmins = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
            if ($totalAdmins <= 1) {
                definir_flash('danger', 'Não é possível excluir o único administrador cadastrado.');
                redirecionar('users.php');
            }
        }

        // Verifica se há pedidos vinculados antes de excluir (FK ON DELETE RESTRICT)
        $stmtPedidos = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE user_id = :id');
        $stmtPedidos->execute([':id' => $userId]);
        if ((int) $stmtPedidos->fetchColumn() > 0) {
            definir_flash(
                'warning',
                'O usuário "' . $usuarioAlvo['name'] . '" possui pedidos registrados e não pode ser excluído para preservar o histórico de compras.'
            );
            redirecionar('users.php');
        }

        $stmtDel = $pdo->prepare('DELETE FROM users WHERE id = :id');
        $stmtDel->execute([':id' => $userId]);

        definir_flash('success', 'Usuário "' . $usuarioAlvo['name'] . '" excluído com sucesso.');
        redirecionar('users.php');
    }
}

// Filtro de pesquisa por nome ou e-mail (GET)
$busca = isset($_GET['busca']) ? trim((string) $_GET['busca']) : '';
if ($busca !== '') {
    $stmtList = $pdo->prepare(
        "SELECT u.id, u.name, u.email, u.role, u.created_at,
                COUNT(o.id) AS total_orders,
                COALESCE(SUM(CASE WHEN o.status <> 'cancelado' THEN o.total ELSE 0 END), 0) AS total_spent
         FROM users u
         LEFT JOIN orders o ON o.user_id = u.id
         WHERE u.name LIKE :termo_nome OR u.email LIKE :termo_email
         GROUP BY u.id, u.name, u.email, u.role, u.created_at
         ORDER BY u.created_at DESC, u.id DESC"
    );
    $termo = '%' . $busca . '%';
    $stmtList->execute([
        ':termo_nome'  => $termo,
        ':termo_email' => $termo,
    ]);
    $usuarios = $stmtList->fetchAll();
} else {
    $usuarios = $pdo->query(
        "SELECT u.id, u.name, u.email, u.role, u.created_at,
                COUNT(o.id) AS total_orders,
                COALESCE(SUM(CASE WHEN o.status <> 'cancelado' THEN o.total ELSE 0 END), 0) AS total_spent
         FROM users u
         LEFT JOIN orders o ON o.user_id = u.id
         GROUP BY u.id, u.name, u.email, u.role, u.created_at
         ORDER BY u.created_at DESC, u.id DESC"
    )->fetchAll();
}

$adminTitle = 'Usuários — Admin NovaStore';
$adminActive = 'users';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<section class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Gerenciar Usuários</h1>
            <p class="text-muted small mb-0">Cadastre, consulte, edite ou remova clientes e administradores da NovaStore.</p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="badge bg-dark px-3 py-2"><?= count($usuarios) ?> usuário(s)</span>
            <button
                type="button"
                class="btn btn-nova"
                data-bs-toggle="modal"
                data-bs-target="#modalUsuario"
                data-mode="create"
            >
                <i class="bi bi-person-plus me-1"></i>Novo Usuário
            </button>
        </div>
    </div>

    <!-- Barra de pesquisa de usuários -->
    <div class="nova-card p-3 mb-3">
        <form action="users.php" method="GET" class="row g-2 align-items-center">
            <div class="col-sm-8 col-md-6">
                <label for="busca-usuarios" class="visually-hidden">Pesquisar usuários</label>
                <input
                    id="busca-usuarios"
                    type="search"
                    name="busca"
                    class="form-control form-control-sm"
                    value="<?= e($busca) ?>"
                    placeholder="Filtrar por nome ou e-mail..."
                >
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-nova btn-sm">
                    <i class="bi bi-search me-1"></i>Buscar
                </button>
                <?php if ($busca !== ''): ?>
                    <a href="users.php" class="btn btn-outline-dark btn-sm ms-1">Limpar</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="nova-card p-3 p-md-4">
        <?php if (empty($usuarios)): ?>
            <p class="text-muted text-center py-4 mb-0">Nenhum usuário encontrado.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr class="small text-uppercase text-muted">
                            <th>ID</th>
                            <th>Nome</th>
                            <th>E-mail</th>
                            <th class="text-center">Perfil</th>
                            <th class="text-center">Pedidos</th>
                            <th class="text-end">Total Comprado</th>
                            <th class="text-end">Cadastro</th>
                            <th class="text-end">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($usuarios as $u): ?>
                            <?php
                                $uid = (int) $u['id'];
                                $ehProprio = $uid === (int) $adminLogado['id'];
                            ?>
                            <tr>
                                <td class="fw-bold">#<?= $uid ?></td>
                                <td class="fw-semibold">
                                    <?= e($u['name']) ?>
                                    <?php if ($ehProprio): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle ms-1 small">Você</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= e($u['email']) ?></td>
                                <td class="text-center">
                                    <?php if ($u['role'] === 'admin'): ?>
                                        <span class="badge bg-success px-3 py-2 rounded-pill">Administrador</span>
                                    <?php else: ?>
                                        <span class="badge bg-light text-dark border px-3 py-2 rounded-pill">Cliente</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center"><?= (int) $u['total_orders'] ?></td>
                                <td class="text-end fw-semibold text-nowrap"><?= formatar_moeda($u['total_spent']) ?></td>
                                <td class="text-end small text-muted text-nowrap">
                                    <?= e(formatar_data_br((string) $u['created_at'])) ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <div class="d-inline-flex gap-1">
                                        <button
                                            type="button"
                                            class="btn btn-outline-dark btn-sm"
                                            title="Editar usuário"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalUsuario"
                                            data-mode="edit"
                                            data-user-id="<?= $uid ?>"
                                            data-user-name="<?= e($u['name']) ?>"
                                            data-user-email="<?= e($u['email']) ?>"
                                            data-user-role="<?= e($u['role']) ?>"
                                            data-is-self="<?= $ehProprio ? '1' : '0' ?>"
                                        >
                                            <i class="bi bi-pencil"></i>
                                        </button>

                                        <?php if (!$ehProprio): ?>
                                            <form
                                                action="users.php"
                                                method="POST"
                                                class="d-inline"
                                                data-confirm="Tem certeza que deseja excluir o usuário '<?= e($u['name']) ?>'?"
                                            >
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="user_id" value="<?= $uid ?>">
                                                <button type="submit" class="btn btn-outline-danger btn-sm" title="Excluir usuário">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <button type="button" class="btn btn-outline-secondary btn-sm" disabled title="Você não pode excluir sua própria conta">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        <?php endif; ?>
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

<!-- Modal Bootstrap 5: Cadastrar / Editar Usuário -->
<div class="modal fade modal-nova" id="modalUsuario" tabindex="-1" aria-labelledby="modalUsuarioTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5 fw-bold mb-0" id="modalUsuarioTitulo">Novo Usuário</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <form id="form-usuario-admin" action="users.php" method="POST" data-validate="true" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" id="user-form-action" value="create">
                <input type="hidden" name="user_id" id="user-form-id" value="">

                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="user-form-name" class="form-label fw-semibold">Nome completo</label>
                        <input
                            type="text"
                            class="form-control"
                            id="user-form-name"
                            name="name"
                            minlength="3"
                            maxlength="100"
                            placeholder="Ex.: Ana Souza"
                            required
                        >
                        <div class="invalid-feedback">Informe o nome completo (mínimo de 3 caracteres).</div>
                    </div>

                    <div class="mb-3">
                        <label for="user-form-email" class="form-label fw-semibold">E-mail</label>
                        <input
                            type="email"
                            class="form-control"
                            id="user-form-email"
                            name="email"
                            maxlength="150"
                            placeholder="usuario@exemplo.com"
                            required
                        >
                        <div class="invalid-feedback">Informe um endereço de e-mail válido.</div>
                    </div>

                    <div class="mb-3">
                        <label for="user-form-role" class="form-label fw-semibold">Perfil de acesso</label>
                        <select class="form-select" id="user-form-role" name="role" required>
                            <option value="cliente">Cliente</option>
                            <option value="admin">Administrador</option>
                        </select>
                        <div id="user-form-role-note" class="form-text d-none">
                            Seu próprio perfil administrativo não pode ser rebaixado.
                        </div>
                    </div>

                    <hr class="my-3">

                    <div class="mb-3">
                        <label for="user-form-password" class="form-label fw-semibold">
                            Senha <span id="user-form-password-optional" class="text-muted fw-normal small d-none">(opcional — deixe em branco para manter a atual)</span>
                        </label>
                        <input
                            type="password"
                            class="form-control"
                            id="user-form-password"
                            name="password"
                            minlength="6"
                            data-password-main="true"
                            placeholder="Mínimo de 6 caracteres"
                            required
                        >
                        <div class="invalid-feedback">A senha deve conter no mínimo 6 caracteres.</div>
                    </div>

                    <div class="mb-1">
                        <label for="user-form-password-confirm" class="form-label fw-semibold">Confirmar senha</label>
                        <input
                            type="password"
                            class="form-control"
                            id="user-form-password-confirm"
                            name="password_confirm"
                            minlength="6"
                            data-password-confirm="true"
                            placeholder="Repita a senha"
                            required
                        >
                        <div class="invalid-feedback">As senhas informadas não conferem.</div>
                    </div>
                </div>

                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-dark btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-nova btn-sm px-3" id="user-form-submit">
                        <i class="bi bi-check-lg me-1"></i>Salvar Usuário
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
