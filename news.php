<?php require_once 'engine/init.php';
include 'layout/overall/header.php';

// Pagination settings
$perPage = 10;
$page = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$offset = ($page - 1) * $perPage;

// Count total published posts
$totalCount = mysql_select_single("SELECT COUNT(*) as count FROM `znote_posts` WHERE `status` = 'published'");
$totalRows = $totalCount['count'];
$totalPages = ceil($totalRows / $perPage);

// Fetch posts
$posts = mysql_select_multi("SELECT * FROM `znote_posts` WHERE `status` = 'published' ORDER BY `published_at` DESC LIMIT $perPage OFFSET $offset");

?>

<style>
    .news-container {
        padding: 1rem;
    }

    .news-item {
        margin-bottom: 3rem;
        border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        padding-bottom: 2.5rem;
    }

    .news-title {
        font-size: 2rem;
        margin-bottom: 0.8rem;
    }

    .news-title a {
        text-decoration: none;
        color: var(--accent-light, #3b4cca);
        transition: color 0.3s;
        font-weight: 700;
    }

    .news-title a:hover {
        color: #fff;
    }

    .news-meta {
        font-size: 0.85rem;
        color: #888;
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .news-meta::before {
        content: "📅";
    }

    .news-preview {
        line-height: 1.8;
        color: var(--text-main);
        font-size: 1.05rem;
        display: -webkit-box;
        -webkit-line-clamp: 5;
        -webkit-box-orient: vertical;
        overflow: hidden;
        max-height: 250px;
    }

    .news-pagination {
        display: flex;
        gap: 10px;
        margin-top: 3rem;
        justify-content: center;
    }

    .page-link {
        padding: 10px 18px;
        background: rgba(255, 255, 255, 0.05);
        border-radius: 6px;
        text-decoration: none;
        color: #fff;
        font-weight: 600;
        border: 1px solid rgba(255, 255, 255, 0.1);
    }

    .page-link.active {
        background: var(--accent-primary, #3b4cca);
        border-color: var(--accent-light, #3b4cca);
    }

    .page-link:hover:not(.active) {
        background: rgba(255, 255, 255, 0.1);
    }
</style>

<div class="news-container">
    <h1
        style="margin-bottom: 2rem; border-bottom: 2px solid var(--accent-primary, #3b4cca); display: inline-block; padding-bottom: 5px;">
        Notícias e Novidades</h1>

    <?php if ($posts): ?>
        <?php foreach ($posts as $post): ?>
            <div class="news-item">
                <h2 class="news-title">
                    <a href="viewpost.php?id=<?php echo $post['id']; ?>">
                        <?php echo htmlspecialchars($post['title']); ?>
                    </a>
                </h2>
                <div class="news-meta">
                    Publicado em: <?php echo date('d/m/Y H:i', strtotime($post['published_at'])); ?>
                </div>
                <div class="news-preview">
                    <?php echo $post['content_html']; ?>
                </div>
                <div style="margin-top: 1.5rem;">
                    <a href="viewpost.php?id=<?php echo $post['id']; ?>" class="art-button"
                        style="padding: 10px 25px; font-size: 0.9rem;">Ver notícia completa</a>
                </div>
            </div>
        <?php endforeach; ?>

        <?php if ($totalPages > 1): ?>
            <div class="news-pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?>" class="page-link">« Anterior</a>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <a href="?page=<?php echo $i; ?>" class="page-link <?php echo ($i == $page) ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>

                <?php if ($page < $totalPages): ?>
                    <a href="?page=<?php echo $page + 1; ?>" class="page-link">Próxima »</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

    <?php else: ?>
        <div
            style="background: rgba(255,255,255,0.03); padding: 2rem; border-radius: 12px; text-align: center; border: 1px solid rgba(255,255,255,0.05);">
            <p style="font-size: 1.2rem; margin-bottom: 1.5rem;">Nenhuma notícia publicada no momento.</p>
            <a href="index.php" class="art-button">Voltar ao Início</a>
        </div>
    <?php endif; ?>
</div>

<?php include 'layout/overall/footer.php'; ?>