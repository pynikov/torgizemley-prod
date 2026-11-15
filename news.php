<?php
require_once 'config/config.php';
require_once INCLUDES_PATH . 'db.php';
require_once INCLUDES_PATH . 'functions.php';

$db = Database::getInstance();

// Получаем SEO мета-теги из базы данных
$seoMeta = getSeoMeta('news');
$pageTitle = $seoMeta['title'] ?: 'Новости - ' . SITE_NAME;
$pageDescription = $seoMeta['description'] ?: 'Актуальные новости и события компании';
$pageKeywords = $seoMeta['keywords'] ?: 'новости, события, компания';

// Параметры пагинации
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$perPage = isset($_GET['per_page']) ? intval($_GET['per_page']) : 10;
$perPage = in_array($perPage, [10, 20, 50]) ? $perPage : 10;

// Получение общего количества новостей
$totalNews = $db->fetchOne("SELECT COUNT(*) as count FROM news WHERE status = 'published'")['count'];
$totalPages = max(1,(int)ceil($totalNews / $perPage));
$page=min(max(1,(int)$page),$totalPages);
$offset=($page-1)*$perPage;
$offset = ($page - 1) * $perPage;

// Получаем новости с пагинацией, сортировка от новых к старым
$news = $db->fetchAll("
    SELECT * FROM news 
    WHERE status = 'published' 
    ORDER BY created_at DESC
    LIMIT ? OFFSET ?
", [$perPage, $offset]);

include TEMPLATES_PATH . DEFAULT_TEMPLATE . '/header.php';
?>

<section class="news-page-section">
    <div class="news-page-container">
        <!-- Заголовок страницы -->
        <div class="news-page-header">
            <h1><i class="fas fa-newspaper"></i> Новости компании</h1>
            <p class="news-page-subtitle">Актуальные новости и события нашей компании</p>
        </div>
        
        <!-- Панель управления -->
        <div class="news-controls">
            <div class="news-stats">
                <i class="fas fa-newspaper"></i> Всего новостей: <strong><?php echo $totalNews; ?></strong>
            </div>
            
            <div class="news-filter">
                <label><i class="fas fa-list"></i> Показать на странице:</label>
                <select onchange="location.href='?per_page=' + this.value">
                    <option value="10" <?php echo $perPage === 10 ? 'selected' : ''; ?>>10</option>
                    <option value="20" <?php echo $perPage === 20 ? 'selected' : ''; ?>>20</option>
                    <option value="50" <?php echo $perPage === 50 ? 'selected' : ''; ?>>50</option>
                </select>
            </div>
        </div>
        
        <!-- Список новостей -->
        <div class="news-list">
            <?php if (empty($news)): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> Новостей пока нет
                </div>
            <?php else: ?>
                <?php 
                $months_ru = [
                    1 => 'ЯНВ', 2 => 'ФЕВ', 3 => 'МАР', 4 => 'АПР', 
                    5 => 'МАЙ', 6 => 'ИЮН', 7 => 'ИЮЛ', 8 => 'АВГ',
                    9 => 'СЕН', 10 => 'ОКТ', 11 => 'НОЯ', 12 => 'ДЕК'
                ];
                ?>
                <?php foreach ($news as $item): ?>
                    <article class="news-item animate-on-scroll">
                        <div class="news-item-header">
                            <div class="news-date-block">
                                <div class="news-day"><?php echo date('d', strtotime($item['created_at'])); ?></div>
                                <div class="news-month"><?php echo $months_ru[(int)date('n', strtotime($item['created_at']))]; ?></div>
                                <div class="news-year"><?php echo date('Y', strtotime($item['created_at'])); ?></div>
                            </div>
                            <div class="news-title-and-content">
                                <div class="news-title-block">
                                    <h2><?php echo sanitize($item['title']); ?></h2>
                                    <div class="news-meta">
                                        <span class="news-time">
                                            <i class="far fa-clock"></i> 
                                            <?php echo date('H:i', strtotime($item['created_at'])); ?>
                                        </span>
                                        <span class="news-category">
                                            <i class="fas fa-tag"></i> 
                                            Новости
                                        </span>
                                    </div>
                                </div>
                                <div class="news-item-content">
                                    <?php echo nl2br(sanitize($item['content'])); ?>
                                </div>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <!-- Пагинация -->
        <?php if ($totalPages > 1): ?>
        <div class="news-pagination">
            <nav>
                <ul class="pagination justify-content-center">
                    <?php if ($page > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?php echo $page - 1; ?>&per_page=<?php echo $perPage; ?>">
                            <i class="fas fa-chevron-left"></i> Назад
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <?php if ($i == 1 || $i == $totalPages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?>&per_page=<?php echo $perPage; ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                        <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                        <li class="page-item disabled">
                            <span class="page-link">...</span>
                        </li>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?php echo $page + 1; ?>&per_page=<?php echo $perPage; ?>">
                            Вперёд <i class="fas fa-chevron-right"></i>
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php include TEMPLATES_PATH . DEFAULT_TEMPLATE . '/footer.php'; ?>
