<?php
require_once 'config/config.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/reviews_helper.php';

// Получаем SEO мета-теги из базы данных
$seoMeta = getSeoMeta('reviews');
$pageTitle = $seoMeta['title'] ?: ('Все отзывы - ' . SITE_NAME);
$pageDescription = $seoMeta['description'] ?: 'Отзывы клиентов о нашей работе';
$pageKeywords = $seoMeta['keywords'] ?: 'отзывы клиентов, отзывы о земельных участках';

// Получение PDO соединения
$db = Database::getInstance();
$pdo = $db->getConnection();

// Параметры пагинации
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$perPage = isset($_GET['per_page']) ? intval($_GET['per_page']) : 12;
$perPage = in_array($perPage, [12, 24, 48]) ? $perPage : 12;

// Сортировка
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'new';
$orderBy = ($sort === 'old') ? 'created_at ASC' : 'created_at DESC';

// Получение общего количества отзывов
$totalReviews = $pdo->query("SELECT COUNT(*) FROM reviews WHERE status = 'approved'")->fetchColumn();
$totalPages = max(1,(int)ceil($totalReviews / $perPage));
$page=min(max(1,(int)$page),$totalPages);
$offset=($page-1)*$perPage;
$offset = ($page - 1) * $perPage;

// Получение отзывов с пагинацией
$stmt = $pdo->prepare("SELECT * FROM reviews WHERE status = 'approved' ORDER BY $orderBy LIMIT :limit OFFSET :offset");
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

include 'templates/default/header.php';
?>

<section class="reviews-page-new">
    <div class="container-reviews">
        <div class="reviews-page-header">
            <h1><i class="fas fa-comments"></i> Отзывы наших клиентов</h1>
            <p class="reviews-subtitle">Мы ценим мнение каждого клиента и стремимся к совершенству</p>
        </div>
        
        <!-- Панель управления -->
        <div class="reviews-controls">
            <div class="reviews-stats">
                <i class="fas fa-star"></i> Всего отзывов: <strong><?php echo $totalReviews; ?></strong>
            </div>
            
            <div class="reviews-filters">
                <div class="filter-group">
                    <label><i class="fas fa-sort"></i> Сортировка:</label>
                    <select onchange="location.href='?sort=' + this.value + '&per_page=<?php echo $perPage; ?>'">
                        <option value="new" <?php echo $sort === 'new' ? 'selected' : ''; ?>>От новых к старым</option>
                        <option value="old" <?php echo $sort === 'old' ? 'selected' : ''; ?>>От старых к новым</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label><i class="fas fa-list"></i> Показать:</label>
                    <select onchange="location.href='?per_page=' + this.value + '&sort=<?php echo $sort; ?>'">
                        <option value="12" <?php echo $perPage === 12 ? 'selected' : ''; ?>>12</option>
                        <option value="24" <?php echo $perPage === 24 ? 'selected' : ''; ?>>24</option>
                        <option value="48" <?php echo $perPage === 48 ? 'selected' : ''; ?>>48</option>
                    </select>
                </div>
            </div>
        </div>
        
        <div class="reviews-grid-new">
            <?php if (empty($reviews)): ?>
                <div class="alert alert-info">
                    Пока нет отзывов. Будьте первым!
                </div>
            <?php else: ?>
                <?php foreach ($reviews as $review): ?>
                    <article class="review-item animate-on-scroll">
                        <div class="review-item-header">
                            <div class="review-avatar-block">
                                <img src="<?php echo getAvatarByGender($review['name']); ?>" alt="<?php echo sanitize($review['name']); ?>">
                            </div>
                            <div class="review-title-and-content">
                                <div class="review-title-block">
                                    <h3><?php echo sanitize($review['name']); ?></h3>
                                    <div class="review-meta-line">
                                        <?php if (!empty($review['position'])): ?>
                                            <span class="review-city">
                                                <i class="fas fa-map-marker-alt"></i>
                                                <?php echo sanitize($review['position']); ?>
                                            </span>
                                        <?php endif; ?>
                                        <span class="review-date">
                                            <i class="far fa-calendar-alt"></i>
                                            <?php echo date('d.m.Y', strtotime($review['created_at'])); ?>
                                        </span>
                                        <span class="review-rating">
                                            <?php echo renderStars($review['rating']); ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="review-item-content">
                                    <?php echo nl2br(sanitize($review['review_text'])); ?>
                                </div>
                                <?php if (!empty($review['admin_reply'])): ?>
                                    <div class="admin-reply">
                                        <div class="admin-reply-header">
                                            <i class="fas fa-reply"></i>
                                            <strong>Ответ администратора</strong>
                                            <?php if ($review['admin_reply_date']): ?>
                                                <span class="admin-reply-date"><?php echo date('d.m.Y', strtotime($review['admin_reply_date'])); ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="admin-reply-text">
                                            <?php echo nl2br(sanitize($review['admin_reply'])); ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <!-- Пагинация -->
        <?php if ($totalPages > 1): ?>
        <div class="reviews-pagination">
            <nav>
                <ul class="pagination justify-content-center">
                    <?php if ($page > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?php echo $page - 1; ?>&per_page=<?php echo $perPage; ?>&sort=<?php echo $sort; ?>">
                            <i class="fas fa-chevron-left"></i> Назад
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <?php if ($i == 1 || $i == $totalPages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?>&per_page=<?php echo $perPage; ?>&sort=<?php echo $sort; ?>">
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
                        <a class="page-link" href="?page=<?php echo $page + 1; ?>&per_page=<?php echo $perPage; ?>&sort=<?php echo $sort; ?>">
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

<?php include 'templates/default/footer.php'; ?>
