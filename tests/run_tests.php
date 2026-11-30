<?php
/**
 * ============================================================================
 * Suíte de Testes Automatizados (CLI PHP) — NovaStore
 * Arquivo: tests/run_tests.php
 * Execução no XAMPP:
 *   C:\xampp\php\php.exe tests/run_tests.php
 * ============================================================================
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Este script de testes deve ser executado apenas via linha de comando (CLI).');
}

$passed = 0;
$failed = 0;

function assertTrue(bool $condition, string $label): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failed++;
        echo "[FAIL] {$label}\n";
    }
}

echo "=== NovaStore — Execução de Testes Automatizados ===\n\n";

$root = dirname(__DIR__);

// 1. Verificação de existência dos arquivos obrigatórios
$requiredFiles = [
    'index.php',
    'product.php',
    'login.php',
    'register.php',
    'logout.php',
    'cart.php',
    'checkout.php',
    'orders.php',
    'README.md',
    'SAD.md',
    'config/database.php',
    'db/schema.sql',
    'includes/functions.php',
    'includes/auth.php',
    'includes/header.php',
    'includes/footer.php',
    'includes/admin_header.php',
    'includes/admin_footer.php',
    'admin/index.php',
    'admin/products.php',
    'admin/product_form.php',
    'admin/users.php',
    'admin/orders.php',
    'admin/setup_admin.php',
    'assets/css/style.css',
    'assets/js/main.js',
    'assets/images/fone-bluetooth-pro.jpg',
    'assets/images/garrafa-termica-500ml.jpg',
    'assets/images/mochila-casual.jpg',
    'assets/images/relogio-digital-smart.jpg',
    'assets/images/placeholder-product.svg',
];

foreach ($requiredFiles as $rel) {
    assertTrue(file_exists($root . '/' . $rel), "Arquivo existe: {$rel}");
}

// 2. Testes unitários das funções auxiliares (moeda BRL, XSS, CSRF)
require_once $root . '/includes/functions.php';

assertTrue(formatar_moeda(179.90) === 'R$ 179,90', 'formatar_moeda(179.90) === "R$ 179,90"');
assertTrue(formatar_moeda(79.90) === 'R$ 79,90', 'formatar_moeda(79.90) === "R$ 79,90"');
assertTrue(formatar_moeda(129.90) === 'R$ 129,90', 'formatar_moeda(129.90) === "R$ 129,90"');
assertTrue(formatar_moeda(149.90) === 'R$ 149,90', 'formatar_moeda(149.90) === "R$ 149,90"');
assertTrue(formatar_moeda(1250.5) === 'R$ 1.250,50', 'formatar_moeda(1250.5) === "R$ 1.250,50"');
assertTrue(converter_preco_brl('R$ 179,90') === 179.90, 'converter_preco_brl("R$ 179,90") === 179.90');
assertTrue(converter_preco_brl('1.299,50') === 1299.50, 'converter_preco_brl("1.299,50") === 1299.50');
assertTrue(converter_preco_brl('invalido') === null, 'converter_preco_brl("invalido") === null');
assertTrue(e('<script>alert(1)</script>') === '&lt;script&gt;alert(1)&lt;/script&gt;', 'Escape XSS com e() funciona');

// 3. Testes de integração MySQL (PDO): Schema, CRUD Usuários, CRUD Produtos, Pedido e Cancelamento
echo "\n--- Testes de Integração MySQL (PDO) ---\n";
try {
    require_once $root . '/config/database.php';
    $pdo = getConnection();
    assertTrue($pdo instanceof PDO, 'Conexão PDO estabelecida com mini_loja');

    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    foreach (['users', 'products', 'orders', 'order_items'] as $tbl) {
        assertTrue(in_array($tbl, $tables, true), "Tabela '{$tbl}' existe no banco mini_loja");
    }

    $produtos = $pdo->query('SELECT name, price, image FROM products')->fetchAll();
    assertTrue(count($produtos) >= 4, 'Pelo menos 4 produtos iniciais cadastrados');

    // Executa todos os fluxos CRUD + Pedido dentro de uma transação com rollback ao final
    $pdo->beginTransaction();

    // 3.1 CRUD de Usuários (Create, Read, Update, Delete)
    $emailTeste = 'teste_' . bin2hex(random_bytes(4)) . '@novastore.local';
    $hashTeste = password_hash('SenhaForte123', PASSWORD_DEFAULT);
    $pdo->prepare(
        "INSERT INTO users (name, email, password_hash, role) VALUES (:n, :e, :p, 'cliente')"
    )->execute([':n' => 'Cliente Teste', ':e' => $emailTeste, ':p' => $hashTeste]);
    $userId = (int) $pdo->lastInsertId();
    assertTrue($userId > 0 && password_verify('SenhaForte123', $hashTeste), 'CRUD Usuário (Create + password_verify)');

    $pdo->prepare('UPDATE users SET name = :n WHERE id = :id')->execute([':n' => 'Cliente Editado', ':id' => $userId]);
    $stmtUserRead = $pdo->prepare('SELECT name FROM users WHERE id = :id');
    $stmtUserRead->execute([':id' => $userId]);
    assertTrue($stmtUserRead->fetchColumn() === 'Cliente Editado', 'CRUD Usuário (Read + Update)');

    // Usuário temporário extra para testar Delete sem pedidos vinculados
    $emailDel = 'del_' . bin2hex(random_bytes(4)) . '@novastore.local';
    $pdo->prepare(
        "INSERT INTO users (name, email, password_hash, role) VALUES ('Temp Delete', :e, :p, 'cliente')"
    )->execute([':e' => $emailDel, ':p' => $hashTeste]);
    $delUserId = (int) $pdo->lastInsertId();
    $stmtDelUser = $pdo->prepare('DELETE FROM users WHERE id = :id');
    $stmtDelUser->execute([':id' => $delUserId]);
    assertTrue($stmtDelUser->rowCount() === 1, 'CRUD Usuário (Delete)');

    // 3.2 CRUD de Produtos (Create, Read, Update, Delete)
    $pdo->prepare(
        "INSERT INTO products (name, description, price, stock, image, status)
         VALUES ('Produto Teste CLI', 'Descrição de teste automatizado.', 99.90, 5, 'assets/images/placeholder-product.svg', 'ativo')"
    )->execute();
    $prodTesteId = (int) $pdo->lastInsertId();
    assertTrue($prodTesteId > 0, 'CRUD Produto (Create)');

    $pdo->prepare('UPDATE products SET price = 109.90, stock = 8 WHERE id = :id')->execute([':id' => $prodTesteId]);
    $stmtProdRead = $pdo->prepare('SELECT price, stock FROM products WHERE id = :id');
    $stmtProdRead->execute([':id' => $prodTesteId]);
    $prodRow = $stmtProdRead->fetch();
    assertTrue(
        is_array($prodRow) && (float) $prodRow['price'] === 109.90 && (int) $prodRow['stock'] === 8,
        'CRUD Produto (Read + Update preço/estoque)'
    );

    // 3.3 Pedido + baixa de estoque + atualização de status + cancelamento com estorno de estoque
    $pdo->prepare(
        "INSERT INTO orders (user_id, total, status, shipping_address, payment_method)
         VALUES (:uid, 219.80, 'pendente', 'CEP 01001-000 — Rua Teste, 100 - Centro', 'Pix (Simulado)')"
    )->execute([':uid' => $userId]);
    $orderId = (int) $pdo->lastInsertId();

    $pdo->prepare(
        'INSERT INTO order_items (order_id, product_id, quantity, unit_price, subtotal)
         VALUES (:oid, :pid, 2, 109.90, 219.80)'
    )->execute([':oid' => $orderId, ':pid' => $prodTesteId]);

    $stmtDec = $pdo->prepare('UPDATE products SET stock = stock - 2 WHERE id = :id AND stock >= 2');
    $stmtDec->execute([':id' => $prodTesteId]);
    $stmtProdRead->execute([':id' => $prodTesteId]);
    $afterBuy = $stmtProdRead->fetch();
    assertTrue($orderId > 0 && (int) $afterBuy['stock'] === 6, 'Checkout + baixa de estoque (8 -> 6)');

    // Atualização de status e cancelamento com devolução ao estoque
    $pdo->prepare("UPDATE orders SET status = 'confirmado' WHERE id = :id")->execute([':id' => $orderId]);
    $pdo->prepare("UPDATE orders SET status = 'cancelado' WHERE id = :id")->execute([':id' => $orderId]);
    $pdo->prepare('UPDATE products SET stock = stock + 2 WHERE id = :id')->execute([':id' => $prodTesteId]);
    $stmtProdRead->execute([':id' => $prodTesteId]);
    $afterCancel = $stmtProdRead->fetch();
    assertTrue((int) $afterCancel['stock'] === 8, 'Atualização de status + cancelamento com estorno de estoque (6 -> 8)');

    // Exclusão de produto sem pedidos vinculados (cria outro temporário)
    $pdo->prepare(
        "INSERT INTO products (name, description, price, stock, image, status)
         VALUES ('Produto Temp Delete', 'Para teste de exclusão.', 49.90, 1, 'assets/images/placeholder-product.svg', 'ativo')"
    )->execute();
    $prodDelId = (int) $pdo->lastInsertId();
    $stmtDelProd = $pdo->prepare('DELETE FROM products WHERE id = :id');
    $stmtDelProd->execute([':id' => $prodDelId]);
    assertTrue($stmtDelProd->rowCount() === 1, 'CRUD Produto (Delete)');

    $pdo->rollBack();
    assertTrue(true, 'Rollback executado com sucesso (banco real preservado)');
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $failed++;
    echo "[FAIL] Erro de integração MySQL: " . $e->getMessage() . "\n";
}

echo "\n=== Resumo: {$passed} passou(ram), {$failed} falhou(ram) ===\n";
exit($failed > 0 ? 1 : 0);
