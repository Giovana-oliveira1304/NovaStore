<?php
/**
 * ============================================================================
 * Camada: PHP (Funções Auxiliares, Moeda BRL, Segurança CSRF e Carrinho)
 * Arquivo: includes/functions.php
 * Descrição: Reúne funções reutilizáveis em todo o sistema para evitar
 *            duplicação de código e garantir padronização e segurança.
 * ============================================================================
 */

declare(strict_types=1);

/**
 * Inicia a sessão PHP com parâmetros seguros de cookie.
 */
function iniciar_sessao(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

/**
 * Escapa texto para exibição segura no HTML (proteção contra XSS).
 *
 * @param mixed $valor
 * @return string
 */
function e(mixed $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Formata valores numéricos exclusivamente no padrão de Real Brasileiro (BRL).
 * Exemplo: 179.90 -> "R$ 179,90"
 *
 * @param float|int|string $valor
 * @return string
 */
function formatar_moeda(float|int|string $valor): string
{
    return 'R$ ' . number_format((float) $valor, 2, ',', '.');
}

/**
 * Converte uma entrada de preço no formato brasileiro ("179,90" ou "1.250,50")
 * ou padrão decimal ("179.90") para float válido.
 *
 * @param string $entrada
 * @return float|null
 */
function converter_preco_brl(string $entrada): ?float
{
    $limpo = trim(str_replace(['R$', 'r$', ' '], '', $entrada));
    if ($limpo === '') {
        return null;
    }

    // Se contém vírgula, assume padrão brasileiro: ponto = milhar, vírgula = decimal
    if (str_contains($limpo, ',')) {
        $limpo = str_replace('.', '', $limpo);
        $limpo = str_replace(',', '.', $limpo);
    }

    if (!is_numeric($limpo)) {
        return null;
    }

    $valor = round((float) $limpo, 2);
    return $valor >= 0 ? $valor : null;
}

/**
 * Gera (ou recupera) o token CSRF armazenado na sessão atual.
 *
 * @return string
 */
function csrf_token(): string
{
    iniciar_sessao();
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Retorna o campo HTML oculto com o token CSRF para formulários POST.
 *
 * @return string
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Valida o token CSRF recebido via POST usando comparação segura.
 *
 * @param string|null $token
 * @return bool
 */
function verificar_csrf(?string $token): bool
{
    iniciar_sessao();
    if (empty($_SESSION['csrf_token']) || !is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Registra uma mensagem flash temporária na sessão (success, danger, warning, info).
 *
 * @param string $tipo
 * @param string $mensagem
 */
function definir_flash(string $tipo, string $mensagem): void
{
    iniciar_sessao();
    $_SESSION['flash_messages'][] = [
        'type'    => $tipo,
        'message' => $mensagem,
    ];
}

/**
 * Recupera e limpa todas as mensagens flash da sessão.
 *
 * @return array<int, array{type: string, message: string}>
 */
function obter_flashes(): array
{
    iniciar_sessao();
    $mensagens = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return is_array($mensagens) ? $mensagens : [];
}

/**
 * Redireciona o navegador para outra página e encerra a execução do script.
 *
 * @param string $url
 */
function redirecionar(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/**
 * Retorna a quantidade total de itens atualmente no carrinho da sessão.
 *
 * @return int
 */
function contar_itens_carrinho(): int
{
    iniciar_sessao();
    if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        return 0;
    }

    $total = 0;
    foreach ($_SESSION['cart'] as $qtd) {
        $total += max(0, (int) $qtd);
    }
    return $total;
}

/**
 * Carrega os dados completos dos produtos presentes no carrinho da sessão,
 * consultando preços e estoque reais diretamente do MySQL.
 *
 * @param PDO $pdo
 * @return array{items: array<int, array<string, mixed>>, subtotal: float, total: float, adjusted: bool}
 */
function carregar_carrinho(PDO $pdo): array
{
    iniciar_sessao();
    $cart = $_SESSION['cart'] ?? [];

    if (!is_array($cart) || empty($cart)) {
        return [
            'items'    => [],
            'subtotal' => 0.0,
            'total'    => 0.0,
            'adjusted' => false,
        ];
    }

    $ids = array_values(array_filter(array_map('intval', array_keys($cart)), static fn(int $id): bool => $id > 0));
    if (empty($ids)) {
        $_SESSION['cart'] = [];
        return [
            'items'    => [],
            'subtotal' => 0.0,
            'total'    => 0.0,
            'adjusted' => false,
        ];
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare(
        "SELECT id, name, description, price, stock, image, status
         FROM products
         WHERE id IN ($placeholders)"
    );
    $stmt->execute($ids);
    $produtos = $stmt->fetchAll();

    $mapaProdutos = [];
    foreach ($produtos as $produto) {
        $mapaProdutos[(int) $produto['id']] = $produto;
    }

    $itens = [];
    $subtotalGeral = 0.0;
    $ajustado = false;

    foreach ($ids as $productId) {
        if (!isset($mapaProdutos[$productId])) {
            unset($_SESSION['cart'][$productId]);
            $ajustado = true;
            continue;
        }

        $produto = $mapaProdutos[$productId];
        $estoque = (int) $produto['stock'];

        if ($produto['status'] !== 'ativo' || $estoque <= 0) {
            unset($_SESSION['cart'][$productId]);
            $ajustado = true;
            continue;
        }

        $quantidadeSolicitada = max(1, (int) ($cart[$productId] ?? 1));
        if ($quantidadeSolicitada > $estoque) {
            $quantidadeSolicitada = $estoque;
            $_SESSION['cart'][$productId] = $quantidadeSolicitada;
            $ajustado = true;
        }

        $precoUnitario = (float) $produto['price'];
        $subtotalItem = round($precoUnitario * $quantidadeSolicitada, 2);
        $subtotalGeral = round($subtotalGeral + $subtotalItem, 2);

        $itens[] = [
            'id'         => (int) $produto['id'],
            'name'       => (string) $produto['name'],
            'image'      => (string) $produto['image'],
            'price'      => $precoUnitario,
            'stock'      => $estoque,
            'quantity'   => $quantidadeSolicitada,
            'subtotal'   => $subtotalItem,
        ];
    }

    return [
        'items'    => $itens,
        'subtotal' => $subtotalGeral,
        'total'    => $subtotalGeral,
        'adjusted' => $ajustado,
    ];
}

/**
 * Retorna a classe CSS de badge e o rótulo legível em português para o status do pedido.
 *
 * @param string $status
 * @return array{label: string, class: string}
 */
function info_status_pedido(string $status): array
{
    return match ($status) {
        'pendente'   => ['label' => 'Pendente',   'class' => 'badge-status-pendente'],
        'confirmado' => ['label' => 'Confirmado', 'class' => 'badge-status-confirmado'],
        'enviado'    => ['label' => 'Enviado',    'class' => 'badge-status-enviado'],
        'entregue'   => ['label' => 'Entregue',   'class' => 'badge-status-entregue'],
        'cancelado'  => ['label' => 'Cancelado',  'class' => 'badge-status-cancelado'],
        default      => ['label' => ucfirst($status), 'class' => 'bg-secondary text-white'],
    };
}

/**
 * Formata data/hora do MySQL para o padrão brasileiro (dd/mm/aaaa HH:ii).
 *
 * @param string $dataHora
 * @return string
 */
function formatar_data_br(string $dataHora): string
{
    $timestamp = strtotime($dataHora);
    if ($timestamp === false) {
        return $dataHora;
    }
    return date('d/m/Y \à\s H:i', $timestamp);
}

/**
 * Resolve o caminho relativo de imagem local para uso na raiz ou em /admin/.
 *
 * @param string $imagePath
 * @param string $prefixo
 * @return string
 */
function caminho_imagem_produto(string $imagePath, string $prefixo = ''): string
{
    $limpo = ltrim(trim($imagePath), '/');
    if ($limpo === '' || str_starts_with($limpo, 'http://') || str_starts_with($limpo, 'https://')) {
        $limpo = 'assets/images/placeholder-product.svg';
    }
    return $prefixo . $limpo;
}
