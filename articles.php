<?php
require_once 'config/config.php';
require_once INCLUDES_PATH . 'db.php';
require_once INCLUDES_PATH . 'functions.php';

$db = Database::getInstance();

// Получаем SEO мета-теги из базы данных
$seoMeta = getSeoMeta('articles');
$pageTitle = $seoMeta['title'] ?: ('Статьи - ' . SITE_NAME);
$pageDescription = $seoMeta['description'] ?: 'Полезные статьи о земельных участках';
$pageKeywords = $seoMeta['keywords'] ?: 'статьи о земельных участках, советы';

// Параметры пагинации и поиска
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$perPage = isset($_GET['per_page']) ? intval($_GET['per_page']) : 12;
$perPage = in_array($perPage, [12, 24, 48]) ? $perPage : 12;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Формируем WHERE условие
$whereConditions = ["status = 'published'"];
$params = [];

if (!empty($search)) {
    $whereConditions[] = "(title LIKE ? OR short_content LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
}

$whereClause = implode(' AND ', $whereConditions);

// Получение общего количества статей
$countQuery = "SELECT COUNT(*) as count FROM articles WHERE $whereClause";
$totalArticles = $db->fetchOne($countQuery, $params)['count'];
$totalPages = max(1,(int)ceil($totalArticles / $perPage));
$page=min(max(1,(int)$page),$totalPages);
$offset=($page-1)*$perPage;
$offset = ($page - 1) * $perPage;

// Получаем статьи с пагинацией
$params[] = $perPage;
$params[] = $offset;
$articles = $db->fetchAll("
    SELECT * FROM articles 
    WHERE $whereClause 
    ORDER BY created_at DESC
    LIMIT ? OFFSET ?
", $params);

include TEMPLATES_PATH . DEFAULT_TEMPLATE . '/header.php';
?>

<section class="articles-page-section">
    <div class="articles-page-container">
        <!-- Заголовок страницы -->
        <div class="articles-page-header">
            <h1><i class="fas fa-book-open"></i> База знаний</h1>
            <p class="articles-page-subtitle">Полезные статьи о земельных торгах и инвестициях в недвижимость</p>
        </div>
        
        <!-- Панель управления -->
        <div class="articles-controls">
            <div class="articles-stats">
                <i class="fas fa-file-alt"></i> Всего статей: <strong><?php echo $totalArticles; ?></strong>
            </div>
            
            <div class="articles-search">
                <form method="GET" class="search-form">
                    <input type="hidden" name="per_page" value="<?php echo $perPage; ?>">
                    <div class="search-input-group">
                        <input type="text" name="search" class="search-input" 
                               placeholder="Поиск по статьям..." 
                               value="<?php echo sanitize($search); ?>">
                        <button type="submit" class="search-btn">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                    <?php if (!empty($search)): ?>
                        <a href="?" class="clear-search">
                            <i class="fas fa-times"></i> Очистить
                        </a>
                    <?php endif; ?>
                </form>
            </div>
            
            <div class="articles-filter">
                <label><i class="fas fa-list"></i> Показать:</label>
                <select onchange="location.href='?per_page=' + this.value<?php echo !empty($search) ? " + '&search=' + encodeURIComponent('$search')" : ''; ?>">
                    <option value="12" <?php echo $perPage === 12 ? 'selected' : ''; ?>>12</option>
                    <option value="24" <?php echo $perPage === 24 ? 'selected' : ''; ?>>24</option>
                    <option value="48" <?php echo $perPage === 48 ? 'selected' : ''; ?>>48</option>
                </select>
            </div>
        </div>
        
        <!-- Список статей -->
        <div class="articles-list">
            <?php if (empty($articles)): ?>
                <div class="no-articles">
                    <i class="fas fa-inbox"></i>
                    <p>По вашему запросу статьи не найдены</p>
                </div>
            <?php else: ?>
                <?php 
                $months_ru = [
                    1 => 'ЯНВ', 2 => 'ФЕВ', 3 => 'МАР', 4 => 'АПР', 
                    5 => 'МАЙ', 6 => 'ИЮН', 7 => 'ИЮЛ', 8 => 'АВГ',
                    9 => 'СЕН', 10 => 'ОКТ', 11 => 'НОЯ', 12 => 'ДЕК'
                ];
                ?>
                <?php foreach ($articles as $article): ?>
                    <article class="news-item animate-on-scroll">
                        <div class="news-item-header">
                            <div class="news-date-block">
                                <div class="news-day"><?php echo date('d', strtotime($article['created_at'])); ?></div>
                                <div class="news-month"><?php echo $months_ru[(int)date('n', strtotime($article['created_at']))]; ?></div>
                                <div class="news-year"><?php echo date('Y', strtotime($article['created_at'])); ?></div>
                            </div>
                            <div class="news-title-and-content">
                                <div class="news-title-block">
                                    <h2>
                                        <a href="<?php echo seoUrl('article', ['slug' => $article['slug']]); ?>" style="color: inherit; text-decoration: none;">
                                            <?php echo sanitize($article['title']); ?>
                                        </a>
                                    </h2>
                                    <div class="news-meta">
                                        <span class="news-time">
                                            <i class="far fa-clock"></i> 
                                            <?php echo date('H:i', strtotime($article['created_at'])); ?>
                                        </span>
                                        <?php if ($article['author']): ?>
                                            <span class="news-category">
                                                <i class="fas fa-user"></i> 
                                                <?php echo sanitize($article['author']); ?>
                                            </span>
                                        <?php endif; ?>
                                        <span class="news-category">
                                            <i class="fas fa-eye"></i> 
                                            <?php echo $article['views']; ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="news-item-content">
                                    <?php echo nl2br(sanitize($article['short_content'])); ?>
                                </div>
                                <a href="<?php echo seoUrl('article', ['slug' => $article['slug']]); ?>" class="btn-read-more">
                                    Читать далее <i class="fas fa-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <!-- Пагинация -->
        <?php if ($totalPages > 1): ?>
        <div class="articles-pagination">
            <nav>
                <ul class="pagination justify-content-center">
                    <?php if ($page > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?php echo $page - 1; ?>&per_page=<?php echo $perPage; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">
                            <i class="fas fa-chevron-left"></i> Назад
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <?php if ($i == 1 || $i == $totalPages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?>&per_page=<?php echo $perPage; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">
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
                        <a class="page-link" href="?page=<?php echo $page + 1; ?>&per_page=<?php echo $perPage; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">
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
