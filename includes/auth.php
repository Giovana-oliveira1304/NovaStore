<?php
/**
 * ============================================================================
 * Camada: PHP (Autenticação e Controle de Acesso por Perfil)
 * Arquivo: includes/auth.php
 * Descrição: Controla login, sessões e proteção das áreas do cliente e admin.
 * ============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

/**
 * Verifica se existe um usuário autenticado na sessão atual.
 *
 * @return bool
 */
function esta_logado(): bool
{
    iniciar_sessao();
    return !empty($_SESSION['user']['id']);
}

/**
 * Retorna os dados do usuário logado na sessão ou null.
 *
 * @return array{id: int, name: string, email: string, role: string}|null
 */
function usuario_logado(): ?array
{
    iniciar_sessao();
    if (!esta_logado()) {
        return null;
    }
    return $_SESSION['user'];
}

/**
 * Verifica se o usuário autenticado possui perfil de administrador.
 *
 * @return bool
 */
function eh_admin(): bool
{
    $usuario = usuario_logado();
    return $usuario !== null && ($usuario['role'] ?? '') === 'admin';
}

/**
 * Realiza o login do usuário na sessão, regenerando o ID da sessão
 * para prevenir ataques de fixação de sessão (Session Fixation).
 *
 * @param array<string, mixed> $user
 */
function autenticar_usuario(array $user): void
{
    iniciar_sessao();
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'    => (int) $user['id'],
        'name'  => (string) $user['name'],
        'email' => (string) $user['email'],
        'role'  => (string) $user['role'],
    ];
}

/**
 * Encerra a sessão do usuário com segurança, mantendo limpeza dos cookies.
 */
function encerrar_sessao(): void
{
    iniciar_sessao();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool) $params['secure'],
            (bool) $params['httponly']
        );
    }

    session_destroy();
}

/**
 * Bloqueia acesso de visitantes não autenticados, redirecionando para login.php.
 *
 * @param string $redirectTo
 */
function exigir_login(string $redirectTo = 'login.php'): void
{
    if (!esta_logado()) {
        definir_flash('warning', 'Faça login para acessar esta página.');
        redirecionar($redirectTo);
    }
}

/**
 * Bloqueia acesso à área administrativa para visitantes ou clientes comuns.
 */
function exigir_admin(): void
{
    if (!esta_logado()) {
        definir_flash('warning', 'Faça login com uma conta administradora para acessar o painel.');
        redirecionar('../login.php');
    }

    if (!eh_admin()) {
        definir_flash('danger', 'Acesso negado: esta área é restrita a administradores.');
        redirecionar('../index.php');
    }
}
