<?php require_once 'engine/init.php';
include 'layout/overall/header.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$post = ($id > 0) ? mysql_select_single("SELECT * FROM `znote_posts` WHERE `id` = $id AND `status` = 'published'") : false;

?>

<style>
    .post-view-container {
        padding: 1rem;
        max-width: 900px;
        margin: 0 auto;
    }

    .post-header {
        margin-bottom: 2.5rem;
        border-bottom: 2px solid rgba(254, 202, 64, 0.2);
        padding-bottom: 1.5rem;
    }

    .post-title {
        font-size: 2.8rem;
        margin-bottom: 0.8rem;
        line-height: 1.2;
        font-weight: 800;
        color: var(--text-main);
    }

    .post-meta {
        font-size: 0.95rem;
        color: #aaa;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .post-meta::before {
        content: "📅";
    }

    .post-content {
        line-height: 1.9;
        color: var(--text-main);
        font-size: 1.15rem;
        margin-bottom: 3rem;
    }

    .post-content img {
        max-width: 100%;
        height: auto;
        border-radius: 12px;
        margin: 1.5rem 0;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.4);
    }

    .post-gallery-title {
        font-size: 1.5rem;
        margin-bottom: 1.5rem;
        border-left: 4px solid var(--accent-primary, #3b4cca);
        padding-left: 15px;
    }

    .post-gallery {
        margin-top: 4rem;
        display: flex;
        flex-wrap: wrap;
        gap: 20px;
    }

    .gallery-item {
        flex: 1;
        min-width: 250px;
        max-width: 100%;
    }

    .gallery-item img {
        width: 100%;
        border-radius: 12px;
        border: 2px solid rgba(255, 255, 255, 0.05);
        transition: transform 0.3s, border-color 0.3s;
        cursor: pointer;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
    }

    .gallery-item img:hover {
        transform: translateY(-5px);
        border-color: var(--accent-light, #3b4cca);
    }
</style>

<div class="post-view-container">
    <?php if ($post): ?>
        <div class="post-header">
            <h1 class="post-title"><?php echo htmlspecialchars($post['title']); ?></h1>
            <div class="post-meta">
                Publicado em: <?php echo date('d/m/Y H:i', strtotime($post['published_at'])); ?>
            </div>
        </div>

        <div class="post-content">
            <?php echo $post['content_html']; ?>
        </div>

        <?php
        $images = mysql_select_multi("SELECT * FROM `znote_post_images` WHERE `post_id` = $id ORDER BY `sort_order` ASC");
        if ($images):
            ?>
            <h3 class="post-gallery-title">Galeria de Imagens</h3>
            <div class="post-gallery">
                <?php foreach ($images as $img): ?>
                    <div class="gallery-item">
                        <a href="<?php echo $img['file_path']; ?>" target="_blank">
                            <img src="<?php echo $img['file_path']; ?>" alt="Imagem da Notícia">
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div
            style="margin-top: 4rem; border-top: 1px solid rgba(255,255,255,0.05); padding-top: 2rem; display: flex; justify-content: space-between;">
            <a href="news.php" class="art-button" style="padding: 10px 30px;">« Todas as Notícias</a>
            <a href="index.php" class="art-button"
                style="background: var(--border-glass); color: var(--text-main) !important;">Início</a>
        </div>

    <?php else: ?>
        <div style="text-align: center; padding: 5rem 1rem;">
            <h1 style="font-size: 3rem; margin-bottom: 1rem;">Ops!</h1>
            <p style="font-size: 1.2rem; color: #888; margin-bottom: 2.5rem;">A notícia que você está procurando não foi
                encontrada ou não está mais disponível.</p>
            <a href="index.php" class="art-button">Voltar ao Início</a>
        </div>
    <?php endif; ?>
</div>

<?php include 'layout/overall/footer.php'; ?>