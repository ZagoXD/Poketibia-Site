<?php require_once 'engine/init.php';
protect_page();
if (!is_admin($user_data)) {
    header('Location: index.php');
    exit();
}

include 'layout/overall/header.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$post = ($id > 0) ? mysql_select_single("SELECT * FROM `znote_posts` WHERE `id` = $id") : false;
$existingImages = ($id > 0) ? mysql_select_multi("SELECT * FROM `znote_post_images` WHERE `post_id` = $id ORDER BY `sort_order` ASC") : [];

$errors = [];
$success = "";

// Handle Individual Image Removal (AJAX/GET)
if (isset($_GET['remove_img']) && $id > 0) {
    if (!Token::isValid($_GET['token']))
        exit();
    $imgId = (int) $_GET['remove_img'];
    $img = mysql_select_single("SELECT `file_path` FROM `znote_post_images` WHERE `id` = $imgId AND `post_id` = $id");
    if ($img) {
        if (file_exists($img['file_path']))
            unlink($img['file_path']);
        mysql_delete("DELETE FROM `znote_post_images` WHERE `id` = $imgId");
        header("Location: admin_post_edit.php?id=$id&success=Imagem removida");
        exit();
    }
}

if (!empty($_POST)) {
    if (!Token::isValid($_POST['token'])) {
        $errors[] = "Token CSRF inválido.";
    } else {
        $title = mysql_znote_escape_string(strip_tags($_POST['title']));
        $content_html = $_POST['content_html'];
        $status = mysql_znote_escape_string(strip_tags($_POST['status']));

        // Basic HTML Sanitization
        $content_html = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', "", $content_html);
        $content_html = preg_replace('/on\w+="[^"]*"/i', "", $content_html);
        $content_html = preg_replace('/javascript:/i', "java-script:", $content_html);

        if (empty($title))
            $errors[] = "O título é obrigatório.";
        if (empty($content_html))
            $errors[] = "O conteúdo é obrigatório.";

        if (empty($errors)) {
            if ($id > 0) {
                // FIX: Update published_at if status changes from draft to published
                $published_at_query = "";
                if ($post['status'] === 'draft' && $status === 'published') {
                    $published_at_query = ", `published_at` = NOW()";
                }

                mysql_update("UPDATE `znote_posts` SET `title` = '$title', `content_html` = '" . mysql_znote_escape_string($content_html) . "', `status` = '$status', `updated_at` = NOW() $published_at_query WHERE `id` = $id");
                $postId = $id;
                $success = "Notícia atualizada com sucesso.";
            } else {
                $published_at = ($status === 'published') ? 'NOW()' : 'NULL';
                mysql_insert("INSERT INTO `znote_posts` (`title`, `content_html`, `status`, `author_account_id`, `created_at`, `published_at`) VALUES ('$title', '" . mysql_znote_escape_string($content_html) . "', '$status', $session_user_id, NOW(), $published_at)");

                $res = mysql_select_single("SELECT LAST_INSERT_ID() as id");
                $postId = $res['id'];
                $success = "Notícia criada com sucesso.";
            }

            // Handle Image Uploads
            if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
                $totalFiles = count($_FILES['images']['name']);
                $currentImgCount = ($id > 0) ? count($existingImages) : 0;
                $allowedUploads = 3 - $currentImgCount;

                if ($totalFiles > $allowedUploads) {
                    $errors[] = "Você só pode ter no máximo 3 imagens por notícia. Já existem $currentImgCount.";
                } else {
                    $uploadDir = "public/uploads/news/" . date('Y/m') . "/";
                    if (!is_dir($uploadDir))
                        mkdir($uploadDir, 0777, true);

                    for ($i = 0; $i < $totalFiles; $i++) {
                        $fileTmpPath = $_FILES['images']['tmp_name'][$i];
                        $fileName = $_FILES['images']['name'][$i];
                        $fileSize = $_FILES['images']['size'][$i];
                        $fileType = $_FILES['images']['type'][$i];
                        $fileNameCmps = explode(".", $fileName);
                        $fileExtension = strtolower(end($fileNameCmps));

                        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
                        if (in_array($fileExtension, $allowedExtensions)) {
                            if ($fileSize <= 2 * 1024 * 1024) { // 2MB
                                $newFileName = "post_" . $postId . "_" . uniqid() . "." . $fileExtension;
                                $destPath = $uploadDir . $newFileName;

                                if (move_uploaded_file($fileTmpPath, $destPath)) {
                                    $sortOrder = $currentImgCount + $i + 1;
                                    mysql_insert("INSERT INTO `znote_post_images` (`post_id`, `file_path`, `sort_order`) VALUES ($postId, '$destPath', $sortOrder)");
                                } else {
                                    $errors[] = "Erro ao mover o arquivo $fileName.";
                                }
                            } else {
                                $errors[] = "O arquivo $fileName excede o limite de 2MB.";
                            }
                        } else {
                            $errors[] = "Extensão inválida para o arquivo $fileName.";
                        }
                    }
                }
            }

            if (empty($errors)) {
                header("Location: admin_posts.php?success=$success");
                exit();
            }
        }
    }
}

if (isset($_GET['success']))
    $success = $_GET['success'];
?>

<script src="https://cdn.tiny.cloud/1/yq0qxgeq03yu9jrdhtd0xsd697hdk5tkiwadqcya0c47f0s4/tinymce/6/tinymce.min.js"
    referrerpolicy="origin"></script>
<script>
    tinymce.init({
        selector: '#content_html',
        language: 'pt_BR',
        plugins: 'anchor autolink charmap codesample emoticons image link lists media searchreplace table visualblocks wordcount',
        toolbar: 'undo redo | blocks fontfamily fontsize | bold italic underline strikethrough | link image media table | align lineheight | numlist bullist indent outdent | emoticons charmap | removeformat',
        skin: 'oxide-dark',
        content_css: 'dark'
    });
</script>

<style>
    .post-edit-container {
        padding: 1rem;
    }

    .form-group {
        margin-bottom: 2rem;
    }

    .form-group label {
        display: block;
        margin-bottom: 0.8rem;
        font-weight: bold;
        font-size: 1.1rem;
    }

    .form-control {
        width: 100%;
        padding: 1rem;
        border-radius: 8px;
        border: 1px solid rgba(255, 255, 255, 0.1);
        background: rgba(0, 0, 0, 0.3);
        color: #fff;
        box-sizing: border-box;
    }

    .upload-box {
        border: 2px dashed rgba(255, 255, 255, 0.1);
        padding: 2rem;
        border-radius: 12px;
        text-align: center;
        background: rgba(255, 255, 255, 0.02);
    }

    .image-preview {
        display: flex;
        gap: 15px;
        margin-top: 1.5rem;
        flex-wrap: wrap;
    }

    .image-item {
        position: relative;
        width: 180px;
    }

    .image-item img {
        width: 100%;
        border-radius: 8px;
        border: 2px solid rgba(255, 255, 255, 0.1);
    }

    .remove-btn {
        position: absolute;
        top: -10px;
        right: -10px;
        background: #f44336;
        color: white;
        border: none;
        border-radius: 50%;
        width: 28px;
        height: 28px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.3);
    }

    .alert {
        padding: 15px;
        margin-bottom: 1.5rem;
        border-radius: 8px;
        font-weight: 600;
    }

    .alert.danger {
        background: rgba(244, 67, 54, 0.2);
        color: #e57373;
        border: 1px solid rgba(244, 67, 54, 0.3);
    }

    .alert.success {
        background: rgba(76, 175, 80, 0.2);
        color: #81c784;
        border: 1px solid rgba(76, 175, 80, 0.3);
    }
</style>

<div class="post-edit-container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
        <h1><?php echo ($id > 0) ? 'Editar Notícia' : 'Criar Nova Notícia'; ?></h1>
        <a href="admin_posts.php" class="art-button"
            style="background: var(--border-glass); color: var(--text-main) !important;">Voltar à Lista</a>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert danger"><?php echo implode('<br>', $errors); ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert success"><?php echo $success; ?></div>
    <?php endif; ?>

    <form action="" method="post" enctype="multipart/form-data">
        <?php Token::create(); ?>

        <div class="form-group">
            <label for="title">Título da Notícia</label>
            <input type="text" name="title" id="title" class="form-control"
                value="<?php echo $post ? htmlspecialchars($post['title']) : ''; ?>"
                placeholder="Ex: Grande atualização chegando!" required>
        </div>

        <div class="form-group" style="max-width: 300px;">
            <label for="status">Status de Publicação</label>
            <select name="status" id="status" class="form-control">
                <option value="draft" <?php echo ($post && $post['status'] === 'draft') ? 'selected' : ''; ?>>Rascunho
                    (Privado)</option>
                <option value="published" <?php echo ($post && $post['status'] === 'published') ? 'selected' : ''; ?>>
                    Publicado (Visível)</option>
            </select>
        </div>

        <div class="form-group">
            <label for="content_html">Conteúdo Completo</label>
            <textarea name="content_html" id="content_html"
                rows="25"><?php echo $post ? $post['content_html'] : ''; ?></textarea>
        </div>

        <div class="form-group">
            <label>Imagens da Notícia (Máximo 3)</label>
            <div class="upload-box">
                <input type="file" name="images[]" id="images" multiple accept="image/*" style="cursor: pointer;">
                <p style="color: #888; margin-top: 1rem; font-size: 0.9rem;">Formatos aceitos: JPG, PNG, WEBP (Máx 2MB
                    por arquivo)</p>
            </div>

            <?php if ($existingImages): ?>
                <div class="image-preview">
                    <?php foreach ($existingImages as $img): ?>
                        <div class="image-item">
                            <img src="<?php echo $img['file_path']; ?>" alt="Preview">
                            <a href="?id=<?php echo $id; ?>&remove_img=<?php echo $img['id']; ?>&token=<?php echo $_SESSION['token']; ?>"
                                class="remove-btn" title="Remover Imagem"
                                onclick="return confirm('Tem certeza que deseja remover esta imagem?')">×</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="button-group"
            style="margin-top: 3rem; border-top: 1px solid rgba(255,255,255,0.05); padding-top: 2rem;">
            <input type="submit" value="Salvar Notícia" class="art-button"
                style="padding: 1.2rem 4rem; font-size: 1.1rem;">
            <a href="admin_posts.php" class="art-button"
                style="background: var(--border-glass); padding: 1.2rem 2rem; color: var(--text-main) !important;">Cancelar</a>
        </div>
    </form>
</div>

<?php include 'layout/overall/footer.php'; ?>