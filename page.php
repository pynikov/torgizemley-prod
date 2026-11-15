<?php
require_once 'config/config.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

$db = Database::getInstance();

// Получаем slug из URL
$slug = $_GET['slug'] ?? '';

if (empty($slug)) {
    appAbort(404,'Страница не найдена.');
}

// Получаем страницу из базы данных
$page = $db->fetchOne(
    "SELECT * FROM pages WHERE slug = ? AND status = 'published'",
    [$slug]
);

if (!$page) {
    appAbort(404,'Страница не найдена.');
}

// Мета-теги для SEO
$meta_title = $page['title'] . ' - ' . SITE_NAME;
$meta_description = $page['meta_description'] ?: mb_substr(strip_tags($page['content']), 0, 160);
$meta_keywords = $page['meta_keywords'] ?: '';
$pageTitle=$page['meta_title']?:$meta_title;
$pageDescription=strip_tags($meta_description);$pageKeywords=$meta_keywords;$noIndex=(bool)$page['noindex'];
include TEMPLATES_PATH.DEFAULT_TEMPLATE.'/header.php';
?>
        <!-- Контент страницы -->
        <section class="static-page-section">
            <div class="static-page-container">
                <!-- Заголовок страницы НА ФОНЕ (как у articles) -->
                <div class="static-page-header">
                    <h1><i class="fas fa-file-alt"></i> <?php echo htmlspecialchars($page['title']); ?></h1>
                    <?php if ($page['subtitle']): ?>
                        <p class="static-page-subtitle"><?php echo htmlspecialchars($page['subtitle']); ?></p>
                    <?php endif; ?>
                </div>
                
                <!-- Контент в белой карточке -->
                <article class="static-page-article">
                    <div class="static-page-content">
                        <?php echo $page['content']; ?>
                    </div>

                    <!-- Футер страницы -->
                    <footer class="static-page-footer">
                        <a href="<?php echo url(); ?>" class="btn-back-home">
                            <i class="fas fa-arrow-left"></i> Вернуться на главную
                        </a>
                        
                        <!-- Дата обновления -->
                        <?php if ($page['updated_at'] && $page['updated_at'] !== $page['created_at']): ?>
                            <small class="text-muted mt-3 d-block">
                                <i class="far fa-calendar"></i> 
                                Обновлено: <?php echo date('d.m.Y в H:i', strtotime($page['updated_at'])); ?>
                            </small>
                        <?php endif; ?>
                    </footer>
                </article>
            </div>
        </section>

    <?php include TEMPLATES_PATH . DEFAULT_TEMPLATE . '/footer.php'; ?>
