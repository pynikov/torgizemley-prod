<?php
require_once 'config/config.php';
require_once INCLUDES_PATH . 'db.php';
require_once INCLUDES_PATH . 'functions.php';

$db = Database::getInstance();

$slug = isset($_GET['slug']) ? trim($_GET['slug']) : '';

if (empty($slug)) {
    appAbort(404,'Статья не найдена.');
}

// Получаем статью
$article = $db->fetchOne("SELECT * FROM articles WHERE slug = ? AND status = 'published'", [$slug]);

if (!$article) {
    appAbort(404,'Статья не найдена.');
}

// Увеличиваем счетчик просмотров
if(!PUBLIC_DEMO)$db->execute("UPDATE articles SET views = views + 1 WHERE id = ?", [$article['id']]);

$pageTitle = !empty($article['meta_title']) ? strip_tags($article['meta_title']) : (strip_tags($article['title']) . ' - ' . SITE_NAME);
$pageDescription = !empty($article['meta_description']) ? strip_tags($article['meta_description']) : strip_tags($article['short_content']);
$pageKeywords = !empty($article['meta_keywords']) ? strip_tags($article['meta_keywords']) : '';
$noIndex = !empty($article['no_index']);

include TEMPLATES_PATH . DEFAULT_TEMPLATE . '/header.php';
?>

<section class="article-page-section">
    <div class="article-page-container">
        <!-- Хлебные крошки -->
        <nav class="article-breadcrumb">
            <a href="<?php echo url(); ?>"><i class="fas fa-home"></i> Главная</a>
            <i class="fas fa-chevron-right"></i>
            <a href="<?php echo url('articles.php'); ?>">Статьи</a>
            <i class="fas fa-chevron-right"></i>
            <span><?php echo strip_tags($article['title']); ?></span>
        </nav>
        
        <!-- Статья -->
        <article class="article-full">
            <header class="article-header">
                <h1 class="article-title-full"><?php echo strip_tags($article['title']); ?></h1>
                
                <div class="article-meta-full">
                    <div class="meta-item">
                        <i class="fas fa-calendar-alt"></i>
                        <?php echo date('d.m.Y', strtotime($article['created_at'])); ?>
                    </div>
                    <?php if ($article['author']): ?>
                    <div class="meta-item">
                        <i class="fas fa-user"></i>
                        <?php echo sanitize($article['author']); ?>
                    </div>
                    <?php endif; ?>
                    <div class="meta-item">
                        <i class="fas fa-eye"></i>
                        <?php echo $article['views'] + 1; ?> просмотров
                    </div>
                </div>
            </header>
            
            <div class="article-body">
                <?php echo $article['full_content']; ?>
            </div>
            
            <footer class="article-footer">
                <a href="<?php echo url('articles.php'); ?>" class="btn-back-articles">
                    <i class="fas fa-arrow-left"></i> Вернуться к статьям
                </a>
                
            </footer>
        </article>
        
        <!-- Похожие статьи -->
        <?php
        $relatedArticles = $db->fetchAll("
            SELECT * FROM articles 
            WHERE status = 'published' AND id != ? 
            ORDER BY created_at DESC 
            LIMIT 3
        ", [$article['id']]);
        ?>
        
        <?php if (!empty($relatedArticles)): ?>
        <section class="related-articles">
            <h2><i class="fas fa-book"></i> Читайте также</h2>
            <div class="related-articles-grid">
                <?php foreach ($relatedArticles as $related): ?>
                    <article class="related-article-card">
                        <div class="related-article-image">
                            <div class="article-placeholder-small">
                                <i class="fas fa-file-alt"></i>
                            </div>
                        </div>
                        <div class="related-article-content">
                            <h3>
                                <a href="<?php echo seoUrl('article', ['slug' => $related['slug']]); ?>">
                                    <?php echo sanitize($related['title']); ?>
                                </a>
                            </h3>
                            <p><?php echo mb_substr(sanitize($related['short_content']), 0, 100); ?>...</p>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>
    </div>
</section>

<?php include TEMPLATES_PATH . DEFAULT_TEMPLATE . '/footer.php'; ?>
