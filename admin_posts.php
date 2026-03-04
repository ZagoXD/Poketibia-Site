<?php require_once 'engine/init.php';
protect_page();
if (!is_admin($user_data)) {
    header('Location: index.php');
    exit();
}

include 'layout/overall/header.php';

// Handle Delete Action
if (isset($_GET['delete'])) {
    if (!Token::isValid($_GET['token'])) {
        exit();
    }
    $id = (int) $_GET['delete'];

    // Fetch images to delete physical files
    $images = mysql_select_multi("SELECT `file_path` FROM `znote_post_images` WHERE `post_id` = $id");
    if ($images) {
        foreach ($images as $img) {
            if (file_exists($img['file_path'])) {
                unlink($img['file_path']);
            }
        }
    }

    mysql_delete("DELETE FROM `znote_posts` WHERE `id` = $id");
    echo '<div class="alert success">Notícia e imagens removidas com sucesso.</div>';
}

// Handle Status Toggle
if (isset($_GET['toggle_status'])) {
    if (!Token::isValid($_GET['token'])) {
        exit();
    }
    $id = (int) $_GET['toggle_status'];
    $post = mysql_select_single("SELECT `status` FROM `znote_posts` WHERE `id` = $id");
    if ($post) {
        $newStatus = ($post['status'] === 'published') ? 'draft' : 'published';
        $published_at = ($newStatus === 'published') ? 'NOW()' : 'NULL';
        mysql_update("UPDATE `znote_posts` SET `status` = '$newStatus', `published_at` = $published_at WHERE `id` = $id");
        echo '<div class="alert success">Status atualizado para ' . ($newStatus === 'published' ? 'Publicado' : 'Rascunho') . '.</div>';
    }
}

// Fetch posts
$posts = mysql_select_multi("SELECT p.*, (SELECT COUNT(*) FROM `znote_post_images` WHERE `post_id` = p.id) as image_count FROM `znote_posts` p ORDER BY `created_at` DESC");

?>

<style>
    .admin-posts-container {
        padding: 1rem;
    }

    .admin-posts-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
    }

    .post-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 1rem;
        background: rgba(255, 255, 255, 0.02);
        border-radius: 8px;
        overflow: hidden;
    }

    .post-table th,
    .post-table td {
        padding: 15px;
        text-align: left;
        border-bottom: 1px solid rgba(255, 255, 255, 0.05);
    }

    .post-table th {
        background: rgba(255, 255, 255, 0.05);
        text-transform: uppercase;
        font-size: 0.8rem;
        color: #999;
    }

    .status-badge {
        padding: 4px 8px;
        border-radius: 4px;
        font-size: 0.75rem;
        font-weight: bold;
        text-transform: uppercase;
    }

    .status-published {
        background: rgba(76, 175, 80, 0.2);
        color: #81c784;
    }

    .status-draft {
        background: rgba(158, 158, 158, 0.2);
        color: #bdbdbd;
    }

    .action-links a {
        margin-right: 15px;
        text-decoration: none;
        font-size: 0.9rem;
        font-weight: 600;
    }

    .btn-delete {
        color: #e57373;
    }

    .btn-edit {
        color: #64b5f6;
    }

    .btn-toggle {
        color: #ffd54f;
    }

    .alert {
        padding: 12px;
        margin-bottom: 1.5rem;
        border-radius: 6px;
        font-weight: 600;
    }

    .alert.success {
        background: rgba(76, 175, 80, 0.2);
        color: #81c784;
        border: 1px solid rgba(76, 175, 80, 0.3);
    }
</style>

<div class="admin-posts-container">
    <div class="admin-posts-header">
        <h1>Gerenciar Notícias</h1>
        <a href="admin_post_edit.php" class="art-button">Nova Notícia</a>
    </div>

    <?php if ($posts): ?>
        <div class="table-responsive">
            <table class="post-table">
                <thead>
                    <tr>
                        <th>Título</th>
                        <th>Status</th>
                        <th>Imagens</th>
                        <th>Criado em</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($posts as $post): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($post['title']); ?></strong></td>
                            <td>
                                <span class="status-badge status-<?php echo $post['status']; ?>">
                                    <?php echo ($post['status'] === 'published' ? 'Publicado' : 'Rascunho'); ?>
                                </span>
                            </td>
                            <td><?php echo $post['image_count']; ?> / 3</td>
                            <td><?php echo date('d/m/Y H:i', strtotime($post['created_at'])); ?></td>
                            <td class="action-links">
                                <?php Token::create(); ?>
                                <a href="admin_post_edit.php?id=<?php echo $post['id']; ?>" class="btn-edit">Editar</a>
                                <a href="?toggle_status=<?php echo $post['id']; ?>&token=<?php echo $_SESSION['token']; ?>"
                                    class="btn-toggle">Alternar Status</a>
                                <a href="?delete=<?php echo $post['id']; ?>&token=<?php echo $_SESSION['token']; ?>"
                                    class="btn-delete" onclick="return confirm('Tem certeza que deseja excluir?')">Excluir</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p>Nenhuma notícia encontrada.</p>
    <?php endif; ?>

    <div style="margin-top: 2rem;">
        <a href="myaccount.php" class="art-button">Voltar</a>
    </div>
</div>

<?php include 'layout/overall/footer.php'; ?>