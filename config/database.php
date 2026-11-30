<?php
/**
 * ============================================================================
 * Camada: PHP e MySQL (Conexão PDO)
 * Arquivo: config/database.php
 * Descrição: Centraliza a conexão segura com o banco de dados MySQL via PDO.
 *            Compatível com a configuração padrão do XAMPP (root sem senha).
 * ============================================================================
 */

declare(strict_types=1);

// Configurações padrão para ambiente local XAMPP (podem ser sobrescritas via variáveis de ambiente)
define('DB_HOST', getenv('NOVASTORE_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('NOVASTORE_DB_PORT') ?: '3306');
define('DB_NAME', getenv('NOVASTORE_DB_NAME') ?: 'mini_loja');
define('DB_USER', getenv('NOVASTORE_DB_USER') ?: 'root');
define('DB_PASS', getenv('NOVASTORE_DB_PASS') !== false ? (string) getenv('NOVASTORE_DB_PASS') : '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Retorna uma instância única (Singleton) de conexão PDO com o MySQL.
 * Utiliza prepared statements nativos e lança exceções em caso de erro.
 *
 * @return PDO
 */
function getConnection(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $pdo;
    } catch (PDOException $e) {
        // Mensagem amigável sem expor credenciais sensíveis na interface
        error_log('[NovaStore DB Error] ' . $e->getMessage());
        http_response_code(500);
        exit(
            '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8">'
            . '<title>Erro de Conexão — NovaStore</title>'
            . '<style>body{font-family:system-ui,sans-serif;background:#f8f9fa;color:#111;padding:2rem;}'
            . '.box{max-width:600px;margin:3rem auto;background:#fff;border:1px solid #e5e7eb;'
            . 'border-left:5px solid #16a34a;border-radius:10px;padding:1.5rem 2rem;box-shadow:0 4px 12px rgba(0,0,0,.06);}'
            . 'h1{margin-top:0;font-size:1.35rem;}code{background:#f3f4f6;padding:2px 6px;border-radius:4px;}</style></head>'
            . '<body><div class="box"><h1>Não foi possível conectar ao banco de dados</h1>'
            . '<p>Verifique se o serviço <strong>MySQL</strong> está iniciado no painel do XAMPP '
            . 'e se o arquivo <code>db/schema.sql</code> já foi importado no phpMyAdmin.</p>'
            . '<p>Confira também as credenciais em <code>config/database.php</code>.</p></div></body></html>'
        );
    }
}
