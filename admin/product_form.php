<?php
/**
 * ============================================================================
 * Cadastro e Edição de Produtos (Admin)
 * Arquivo: admin/product_form.php
 * Descrição: Permite criar ou editar produtos com preço em Real Brasileiro,
 *            controle de estoque, status e imagem local em assets/images/.
 * ============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

exigir_admin();

$pdo = getConnection();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$editando = ($id !== false && $id !== null && $id > 0);

// Lista imagens locais disponíveis em assets/images/
$dirImagens = dirname(__DIR__) . '/assets/images';
$imagensLocais = [];
if (is_dir($dirImagens)) {
    $arquivos = scandir($dirImagens) ?: [];
    foreach ($arquivos as $arq) {
        if ($arq === '.' || $arq === '..') {
            continue;
        }
        $ext = strtolower(pathinfo($arq, PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'svg'], true)) {
            $imagensLocais[] = 'assets/images/' . $arq;
        }
    }
    sort($imagensLocais);
}

$produto = [
    'name'        => '',
    'description' => '',
    'price'       => '',
    'stock'       => 10,
    'status'      => 'ativo',
    'image'       => 'assets/images/placeholder-product.svg',
];

if ($editando) {
    $stmt = $pdo->prepare('SELECT id, name, description, price, stock, image, status FROM products WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $registro = $stmt->fetch();

    if (!$registro) {
        definir_flash('warning', 'Produto não encontrado.');
        redirecionar('products.php');
    }

    $produto = [
        'name'        => (string) $registro['name'],
        'description' => (string) $registro['description'],
        'price'       => number_format((float) $registro['price'], 2, ',', '.'),
        'stock'       => (int) $registro['stock'],
        'status'      => (string) $registro['status'],
        'image'       => (string) $registro['image'],
    ];
}

$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verificar_csrf($_POST['csrf_token'] ?? null)) {
        $erros[] = 'Token de segurança inválido. Recarregue a página e tente novamente.';
    } else {
        $nome = trim((string) ($_POST['name'] ?? ''));
        $descricao = trim((string) ($_POST['description'] ?? ''));
        $precoTexto = trim((string) ($_POST['price'] ?? ''));
        $estoqueRaw = trim((string) ($_POST['stock'] ?? ''));
        $status = (string) ($_POST['status'] ?? 'ativo');
        $imagemSelecionada = trim((string) ($_POST['existing_image'] ?? 'assets/images/placeholder-product.svg'));

        $produto['name'] = $nome;
        $produto['description'] = $descricao;
        $produto['price'] = $precoTexto;
        $produto['stock'] = is_numeric($estoqueRaw) ? (int) $estoqueRaw : 0;
        $produto['status'] = in_array($status, ['ativo', 'inativo'], true) ? $status : 'ativo';

        if ($nome === '' || mb_strlen($nome, 'UTF-8') < 2) {
            $erros[] = 'Informe o nome do produto (mínimo de 2 caracteres).';
        } elseif (mb_strlen($nome, 'UTF-8') > 120) {
            $erros[] = 'O nome do produto deve ter no máximo 120 caracteres.';
        }

        if ($descricao === '' || mb_strlen($descricao, 'UTF-8') < 10) {
            $erros[] = 'Informe uma descrição detalhada do produto (mínimo de 10 caracteres).';
        }

        $precoFloat = converter_preco_brl($precoTexto);
        if ($precoFloat === null || $precoFloat <= 0) {
            $erros[] = 'Informe um preço válido em Real Brasileiro maior que R$ 0,00 (ex.: 149,90).';
        }

        if ($estoqueRaw === '' || !ctype_digit($estoqueRaw)) {
            $erros[] = 'Informe uma quantidade de estoque válida (número inteiro igual ou maior que zero).';
        }

        if (!in_array($status, ['ativo', 'inativo'], true)) {
            $erros[] = 'Selecione um status válido (Ativo ou Inativo).';
        }

        // Define a imagem local: valida seleção existente
        $caminhoImagemFinal = in_array($imagemSelecionada, $imagensLocais, true)
            ? $imagemSelecionada
            : 'assets/images/placeholder-product.svg';

        // Processa upload opcional de nova imagem local para assets/images/
        if (isset($_FILES['image_file']) && (int) $_FILES['image_file']['error'] !== UPLOAD_ERR_NO_FILE) {
            $arquivo = $_FILES['image_file'];

            if ((int) $arquivo['error'] !== UPLOAD_ERR_OK) {
                $erros[] = 'Falha ao enviar o arquivo de imagem.';
            } elseif ((int) $arquivo['size'] > 3 * 1024 * 1024) {
                $erros[] = 'A imagem deve ter no máximo 3 MB.';
            } else {
                $ext = strtolower(pathinfo((string) $arquivo['name'], PATHINFO_EXTENSION));
                $extPermitidas = ['jpg', 'jpeg', 'png', 'webp'];
                $mimeValido = true;

                if (function_exists('finfo_open')) {
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    $mime = $finfo ? finfo_file($finfo, (string) $arquivo['tmp_name']) : '';
                    if ($finfo) {
                        finfo_close($finfo);
                    }
                    $mimesPermitidos = ['image/jpeg', 'image/png', 'image/webp'];
                    $mimeValido = in_array($mime, $mimesPermitidos, true);
                }

                if (!in_array($ext, $extPermitidas, true) || !$mimeValido) {
                    $erros[] = 'Envie apenas imagens válidas nos formatos JPG, PNG ou WEBP.';
                } elseif (empty($erros)) {
                    $nomeArquivo = 'prod-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
                    $destino = $dirImagens . '/' . $nomeArquivo;

                    if (move_uploaded_file((string) $arquivo['tmp_name'], $destino)) {
                        $caminhoImagemFinal = 'assets/images/' . $nomeArquivo;
                    } else {
                        $erros[] = 'Não foi possível salvar a imagem enviada em assets/images/.';
                    }
                }
            }
        }

        $produto['image'] = $caminhoImagemFinal;

        if (empty($erros) && $precoFloat !== null) {
            $estoqueInt = (int) $estoqueRaw;

            if ($editando) {
                $stmtUpd = $pdo->prepare(
                    'UPDATE products
                     SET name = :name,
                         description = :description,
                         price = :price,
                         stock = :stock,
                         image = :image,
                         status = :status
                     WHERE id = :id'
                );
                $stmtUpd->execute([
                    ':name'        => $nome,
                    ':description' => $descricao,
                    ':price'       => $precoFloat,
                    ':stock'       => $estoqueInt,
                    ':image'       => $caminhoImagemFinal,
                    ':status'      => $status,
                    ':id'          => $id,
                ]);
                definir_flash('success', 'Produto "' . $nome . '" atualizado com sucesso!');
            } else {
                $stmtIns = $pdo->prepare(
                    'INSERT INTO products (name, description, price, stock, image, status)
                     VALUES (:name, :description, :price, :stock, :image, :status)'
                );
                $stmtIns->execute([
                    ':name'        => $nome,
                    ':description' => $descricao,
                    ':price'       => $precoFloat,
                    ':stock'       => $estoqueInt,
                    ':image'       => $caminhoImagemFinal,
                    ':status'      => $status,
                ]);
                definir_flash('success', 'Produto "' . $nome . '" cadastrado com sucesso!');
            }

            redirecionar('products.php');
        }
    }
}

$adminTitle = ($editando ? 'Editar Produto' : 'Novo Produto') . ' — Admin NovaStore';
$adminActive = 'products';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<section class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1"><?= $editando ? 'Editar Produto #' . $id : 'Cadastrar Novo Produto' ?></h1>
            <p class="text-muted small mb-0">Preencha os dados do item. Valores sempre em Real Brasileiro (R$).</p>
        </div>
        <a href="products.php" class="btn btn-outline-dark btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Voltar para Produtos
        </a>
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

    <div class="nova-card p-4">
        <form
            action="product_form.php<?= $editando ? '?id=' . $id : '' ?>"
            method="POST"
            enctype="multipart/form-data"
            data-validate="true"
            novalidate
        >
            <?= csrf_field() ?>

            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="mb-3">
                        <label for="name" class="form-label fw-semibold">Nome do produto</label>
                        <input
                            type="text"
                            id="name"
                            name="name"
                            class="form-control"
                            value="<?= e($produto['name']) ?>"
                            minlength="2"
                            maxlength="120"
                            placeholder="Ex.: Fone Bluetooth Pro"
                            required
                        >
                        <div class="invalid-feedback">Informe o nome do produto.</div>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label fw-semibold">Descrição</label>
                        <textarea
                            id="description"
                            name="description"
                            class="form-control"
                            rows="4"
                            minlength="10"
                            placeholder="Descreva as características, materiais e diferenciais do produto..."
                            required
                        ><?= e($produto['description']) ?></textarea>
                        <div class="invalid-feedback">Informe uma descrição com pelo menos 10 caracteres.</div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="price" class="form-label fw-semibold">Preço (R$)</label>
                            <div class="input-group">
                                <span class="input-group-text fw-bold">R$</span>
                                <input
                                    type="text"
                                    id="price"
                                    name="price"
                                    class="form-control"
                                    data-brl-price="true"
                                    data-mask="brl"
                                    value="<?= e($produto['price']) ?>"
                                    placeholder="179,90"
                                    required
                                >
                                <div class="invalid-feedback">Informe um preço válido em R$ (ex.: 179,90).</div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <label for="stock" class="form-label fw-semibold">Quantidade em estoque</label>
                            <input
                                type="number"
                                id="stock"
                                name="stock"
                                class="form-control"
                                min="0"
                                step="1"
                                data-mask="integer"
                                value="<?= (int) $produto['stock'] ?>"
                                required
                            >
                            <div class="invalid-feedback">Informe o estoque (0 ou maior).</div>
                        </div>

                        <div class="col-md-4">
                            <label for="status" class="form-label fw-semibold">Situação</label>
                            <select id="status" name="status" class="form-select" required>
                                <option value="ativo" <?= $produto['status'] === 'ativo' ? 'selected' : '' ?>>Ativo (visível na loja)</option>
                                <option value="inativo" <?= $produto['status'] === 'inativo' ? 'selected' : '' ?>>Inativo (oculto)</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Coluna de imagem local -->
                <div class="col-lg-4">
                    <div class="border rounded-3 p-3 bg-light h-100">
                        <label class="form-label fw-semibold d-block">Imagem do produto</label>

                        <div class="text-center mb-3 bg-white border rounded-3 p-2">
                            <img
                                id="product-image-preview"
                                src="<?= e(caminho_imagem_produto((string) $produto['image'], '../')) ?>"
                                alt="Pré-visualização do produto"
                                class="img-fluid rounded"
                                style="max-height: 200px; object-fit: contain;"
                            >
                        </div>

                        <div class="mb-3">
                            <label for="existing_image" class="form-label small fw-semibold">Selecionar imagem local (assets/images/)</label>
                            <select id="existing_image" name="existing_image" class="form-select form-select-sm">
                                <?php foreach ($imagensLocais as $imgPath): ?>
                                    <option value="<?= e($imgPath) ?>" <?= $produto['image'] === $imgPath ? 'selected' : '' ?>>
                                        <?= e(basename($imgPath)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label for="image_file" class="form-label small fw-semibold">Ou enviar nova fotografia (JPG, PNG, WEBP)</label>
                            <input
                                type="file"
                                id="image_file"
                                name="image_file"
                                class="form-control form-control-sm"
                                accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                            >
                            <div class="form-text">Tamanho máximo: 3 MB. Salva localmente em <code>assets/images/</code>.</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                <a href="products.php" class="btn btn-outline-secondary">Cancelar</a>
                <button type="submit" class="btn btn-nova px-4">
                    <i class="bi bi-check-lg me-1"></i><?= $editando ? 'Salvar Alterações' : 'Cadastrar Produto' ?>
                </button>
            </div>
        </form>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
