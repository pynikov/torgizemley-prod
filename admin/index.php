<?php
require_once '../config/config.php';
require_once INCLUDES_PATH . 'db.php';
require_once INCLUDES_PATH . 'functions.php';
require_once INCLUDES_PATH . 'auth.php';

requireAuth();

$db = Database::getInstance();
$currentUser = getCurrentUser();

// Получаем расширенную статистику
$stats = [
    // Объекты: всего, активные, архивные (как на странице objects.php)
    'objects_total' => (int)($db->fetchOne("SELECT COUNT(*) as count FROM lots")['count'] ?? 0),
    'objects_active' => (int)($db->fetchOne("SELECT COUNT(*) as count FROM lots l JOIN notices n ON l.notice_id = n.id WHERE n.applications_end_at >= NOW()")['count'] ?? 0),
    'objects_archive' => (int)($db->fetchOne("SELECT COUNT(*) as count FROM lots l JOIN notices n ON l.notice_id = n.id WHERE n.applications_end_at < NOW()")['count'] ?? 0),
    
    // Новости: всего и черновики
    'news_total' => (int)($db->fetchOne("SELECT COUNT(*) as count FROM news")['count'] ?? 0),
    'news_drafts' => (int)($db->fetchOne("SELECT COUNT(*) as count FROM news WHERE status = 'draft'")['count'] ?? 0),
    
    // Отзывы: всего и на модерации
    'reviews_total' => (int)($db->fetchOne("SELECT COUNT(*) as count FROM reviews")['count'] ?? 0),
    'reviews_pending' => (int)($db->fetchOne("SELECT COUNT(*) as count FROM reviews WHERE status = 'pending'")['count'] ?? 0),
    
    // Сообщения: всего и новые (непрочитанные)
    'messages_total' => (int)($db->fetchOne("SELECT COUNT(*) as count FROM contact_requests WHERE (request_type = 'contact' OR request_type IS NULL)")['count'] ?? 0),
    'messages_new' => (int)($db->fetchOne("SELECT COUNT(*) as count FROM contact_requests WHERE is_read = 0 AND (request_type = 'contact' OR request_type IS NULL)")['count'] ?? 0),
    
    // Пользователи
    'users' => (int)($db->fetchOne("SELECT COUNT(*) as count FROM users")['count'] ?? 0),
    
    // Уникальные посетители сегодня (как на странице statistics.php)
    'unique_visitors_today' => (int)($db->fetchOne("SELECT COUNT(DISTINCT visitor_id) as count FROM analytics_visits WHERE DATE(created_at) = CURDATE()")['count'] ?? 0),
    
    // Заявки на объекты: новые + открытые
    'requests_new' => (int)($db->fetchOne("SELECT COUNT(*) as count FROM contact_requests WHERE is_read = 0 AND request_type = 'participation'")['count'] ?? 0),
    'requests_open' => (int)($db->fetchOne("SELECT COUNT(*) as count FROM contact_requests WHERE status = 'open' AND request_type = 'participation'")['count'] ?? 0),
];

$stats['sitemap_pages']=5+(int)$db->fetchOne("SELECT COUNT(*) AS c FROM pages WHERE status='published' AND noindex=0")['c']+(int)$db->fetchOne("SELECT COUNT(*) AS c FROM articles WHERE status='published' AND no_index=0")['c']+(int)$db->fetchOne("SELECT COUNT(*) AS c FROM lots WHERE slug IS NOT NULL AND slug!=''")['c'];

// Системная информация
$system_info = [
    'php_version' => PHP_VERSION,
    'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
    'os' => php_uname('s') . ' ' . php_uname('r'),
    'db_version' => $db->fetchOne("SELECT VERSION() as version")['version'] ?? 'Unknown',
    'memory_limit' => ini_get('memory_limit'),
    'max_execution_time' => ini_get('max_execution_time') . 's',
    'upload_max_filesize' => ini_get('upload_max_filesize'),
    'post_max_size' => ini_get('post_max_size'),
    'output_buffering' => ini_get('output_buffering') ? (ini_get('output_buffering') === '1' ? 'On' : ini_get('output_buffering')) : 'Off',
    'mbstring_enabled' => extension_loaded('mbstring') ? 'Enabled' : 'Disabled',
    'mbstring_encoding' => extension_loaded('mbstring') ? mb_internal_encoding() : 'N/A',
];

// Информация о месте на диске
$disk_total = disk_total_space(__DIR__);
$disk_free = disk_free_space(__DIR__);
$disk_used = $disk_total - $disk_free;
$disk_used_percent = $disk_total > 0 ? round(($disk_used / $disk_total) * 100, 1) : 0;

$system_info['disk_total'] = formatBytes($disk_total);
$system_info['disk_used'] = formatBytes($disk_used);
$system_info['disk_free'] = formatBytes($disk_free);
$system_info['disk_used_percent'] = $disk_used_percent;

// Загруженные расширения PHP
$php_extensions = [
    'mbstring' => extension_loaded('mbstring'),
    'mysqli' => extension_loaded('mysqli'),
    'pdo_mysql' => extension_loaded('pdo_mysql'),
    'gd' => extension_loaded('gd'),
    'curl' => extension_loaded('curl'),
    'xml' => extension_loaded('xml'),
    'json' => extension_loaded('json'),
    'zip' => extension_loaded('zip'),
];

// Функция форматирования байтов
function formatBytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= pow(1024, $pow);
    return round($bytes, $precision) . ' ' . $units[$pow];
}

// Статистика по дням за последние 7 дней (уникальные посетители)
// Заглушка пока нет таблицы analytics_visits
$visits_chart = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $visits_chart[] = [
        'date' => $date,
        'count' => (int)($db->fetchOne('SELECT COUNT(DISTINCT visitor_id) AS count FROM analytics_visits WHERE visit_date=?',[$date])['count']??0)
    ];
}

// Параметр количества отображаемых элементов (сохраняется в сессии)
if (isset($_GET['activity_limit'])) {
    $activity_limit = (int)$_GET['activity_limit'];
    $activity_limit = in_array($activity_limit, [9, 18, 27, 'all']) ? $activity_limit : 9;
    $_SESSION['activity_limit'] = $activity_limit;
} else {
    $activity_limit = $_SESSION['activity_limit'] ?? 9;
}

// Рассчитываем лимит для каждого типа (делим на 3 типа)
if ($activity_limit === 'all') {
    $per_type_limit = 1000;
} else {
    $per_type_limit = (int)($activity_limit / 3);
}

// Получаем все элементы активности вместе
$all_activity = [];

// Последние сообщения (только контактные формы)
$messages = $db->fetchAll("
    SELECT *, 'message' as activity_type, created_at as activity_date FROM contact_requests 
    WHERE request_type = 'contact' OR request_type IS NULL
    ORDER BY created_at DESC
    LIMIT ?
", [$per_type_limit]);
foreach ($messages as $item) {
    $all_activity[] = $item;
}

// Последние заявки на участие
$requests = $db->fetchAll("
    SELECT *, 'request' as activity_type, created_at as activity_date FROM contact_requests 
    WHERE request_type = 'participation'
    ORDER BY created_at DESC
    LIMIT ?
", [$per_type_limit]);
foreach ($requests as $item) {
    $all_activity[] = $item;
}

// Последние отзывы на модерации
$reviews = $db->fetchAll("
    SELECT *, 'review' as activity_type, created_at as activity_date 
    FROM reviews
    WHERE status = 'pending'
    ORDER BY created_at DESC
    LIMIT ?
", [$per_type_limit]);
foreach ($reviews as $item) {
    $all_activity[] = $item;
}

// Сортируем все элементы по дате
usort($all_activity, function($a, $b) {
    return strtotime($b['activity_date']) - strtotime($a['activity_date']);
});

// Разделяем обратно по типам для удобства отображения
$recent_messages = [];
$recent_requests = [];
$recent_reviews = [];

foreach ($all_activity as $item) {
    if ($item['activity_type'] === 'message') {
        $recent_messages[] = $item;
    } elseif ($item['activity_type'] === 'request') {
        $recent_requests[] = $item;
    } elseif ($item['activity_type'] === 'review') {
        $recent_reviews[] = $item;
    }
}

$pageTitle = 'Админ-панель';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - <?php echo SITE_NAME; ?></title>
    <link href="/assets/vendor/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="<?php echo asset('css/admin.css'); ?>">
    <link rel="icon" type="image/png" href="<?php echo url('favicon.php'); ?>">
    <link rel="icon" type="image/x-icon" href="<?php echo asset('images/favicon.ico'); ?>">
</head>
<body class="admin-page">
    <div class="admin-wrapper">
        <?php include 'includes/sidebar.php'; ?>
        
        <!-- Main Content -->
        <div class="admin-content">
            <!-- Header -->
            <div class="page-header" style="background: linear-gradient(135deg, #0d5268 0%, #267a9b 100%); padding: 25px 30px; color: white; box-shadow: 0 4px 15px rgba(13, 82, 104, 0.3); display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <div class="page-header-left">
                    <h1 style="margin: 0 0 5px 0; font-size: 24px; font-weight: 700; display: flex; align-items: center; gap: 12px;">
                        <i class="fas fa-chart-line"></i> Панель управления
                    </h1>
                    <p style="margin: 0; opacity: 0.9; font-size: 14px;">
                        Добро пожаловать, <strong><?php echo sanitize($currentUser['username']); ?></strong>! Система управления сайтом <?php echo SITE_NAME; ?>
                    </p>
                </div>
                <div class="page-header-right">
                    <span class="text-white" style="font-size: 14px;">
                        <i class="fas fa-user"></i> <?php echo sanitize($currentUser['username']); ?>
                    </span>
                </div>
            </div>
            
            <!-- Content -->
            <div class="container-fluid py-4">
                <?php displayMessage(); ?>
                
                <!-- Main Stats Grid - 8 карточек -->
                <div class="row g-4 mb-4">
                    <!-- Objects Card -->
                    <div class="col-lg-3 col-md-6">
                        <div class="card dashboard-card stats-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="flex-grow-1">
                                        <p class="text-muted mb-1 small">Объекты</p>
                                        <h2 class="mb-0"><?php echo $stats['objects_total']; ?></h2>
                                        <small class="text-muted">
                                            <i class="fas fa-check-circle" style="color: #00c853;"></i> Активные: <strong><?php echo $stats['objects_active']; ?></strong> 
                                            <br><i class="fas fa-archive" style="color: #9e9e9e;"></i> Архив: <?php echo $stats['objects_archive']; ?>
                                        </small>
                                    </div>
                                    <div class="stats-icon bg-primary">
                                        <i class="fas fa-map-marked-alt"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- News Card -->
                    <div class="col-lg-3 col-md-6">
                        <div class="card dashboard-card stats-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="flex-grow-1">
                                        <p class="text-muted mb-1 small">Новости</p>
                                        <h2 class="mb-0"><?php echo $stats['news_total']; ?></h2>
                                        <small class="text-muted">
                                            <i class="fas fa-newspaper" style="color: #14b8a6;"></i> Всего публикаций
                                            <?php if ($stats['news_drafts'] > 0): ?>
                                                <br><i class="fas fa-file-alt" style="color: #ff9800;"></i> Черновиков: <strong><?php echo $stats['news_drafts']; ?></strong>
                                            <?php endif; ?>
                                        </small>
                                    </div>
                                    <div class="stats-icon bg-info">
                                        <i class="fas fa-newspaper"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Reviews Card -->
                    <div class="col-lg-3 col-md-6">
                        <div class="card dashboard-card stats-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="flex-grow-1">
                                        <p class="text-muted mb-1 small">Отзывы</p>
                                        <h2 class="mb-0"><?php echo $stats['reviews_total']; ?></h2>
                                        <small class="text-muted">
                                            <i class="fas fa-star" style="color: #fbbf24;"></i> Всего отзывов: <?php echo $stats['reviews_total']; ?>
                                            <?php if ($stats['reviews_pending'] > 0): ?>
                                                <br><i class="fas fa-clock" style="color: #ff9800;"></i> На модерации: <strong><?php echo $stats['reviews_pending']; ?></strong>
                                            <?php endif; ?>
                                        </small>
                                    </div>
                                    <div class="stats-icon bg-warning">
                                        <i class="fas fa-star"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Messages Card -->
                    <div class="col-lg-3 col-md-6">
                        <div class="card dashboard-card stats-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div class="flex-grow-1">
                                        <p class="text-muted mb-1 small">Сообщения</p>
                                        <h2 class="mb-0"><?php echo $stats['messages_total']; ?></h2>
                                        <small class="text-muted">
                                            <i class="fas fa-envelope-open-text" style="color: #00bcd4;"></i> Всего: <?php echo $stats['messages_total']; ?>
                                            <?php if ($stats['messages_new'] > 0): ?>
                                                <br><i class="fas fa-exclamation-circle" style="color: #ef4444;"></i> Непрочитанных: <strong><?php echo $stats['messages_new']; ?></strong>
                                            <?php endif; ?>
                                        </small>
                                    </div>
                                    <div class="stats-icon bg-danger">
                                        <i class="fas fa-envelope"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Requests Card -->
                    <div class="col-lg-3 col-md-6">
                        <div class="card dashboard-card stats-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="flex-grow-1">
                                        <p class="text-muted mb-1 small">Заявки на объекты</p>
                                        <h2 class="mb-0"><?php echo $stats['requests_open']; ?></h2>
                                        <small class="text-muted">
                                            <i class="fas fa-folder-open" style="color: #00c853;"></i> Открытых: <strong><?php echo $stats['requests_open']; ?></strong>
                                            <?php if ($stats['requests_new'] > 0): ?>
                                                <br><i class="fas fa-bell" style="color: #ef4444;"></i> Новых: <strong><?php echo $stats['requests_new']; ?></strong>
                                            <?php endif; ?>
                                        </small>
                                    </div>
                                    <div class="stats-icon bg-success">
                                        <i class="fas fa-file-signature"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Users Card -->
                    <div class="col-lg-3 col-md-6">
                        <div class="card dashboard-card stats-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="flex-grow-1">
                                        <p class="text-muted mb-1 small">Пользователи</p>
                                        <h2 class="mb-0"><?php echo $stats['users']; ?></h2>
                                        <small class="text-muted">
                                            <i class="fas fa-user-shield" style="color: #607d8b;"></i> Администраторов системы
                                        </small>
                                    </div>
                                    <div class="stats-icon bg-secondary">
                                        <i class="fas fa-users"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Unique Visitors Card -->
                    <div class="col-lg-3 col-md-6">
                        <div class="card dashboard-card stats-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="flex-grow-1">
                                        <p class="text-muted mb-1 small">Уникальные посетители</p>
                                        <h2 class="mb-0"><?php echo $stats['unique_visitors_today']; ?></h2>
                                        <small class="text-muted">
                                            <i class="fas fa-calendar-day" style="color: #f093fb;"></i> За сегодня
                                        </small>
                                    </div>
                                    <div class="stats-icon bg-purple" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); box-shadow: 0 8px 25px rgba(240, 147, 251, 0.4) !important;">
                                        <i class="fas fa-user-friends"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Sitemap Pages Card -->
                    <div class="col-lg-3 col-md-6">
                        <div class="card dashboard-card stats-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="flex-grow-1">
                                        <p class="text-muted mb-1 small">Страницы в карте сайта</p>
                                        <h2 class="mb-0"><?php echo $stats['sitemap_pages']; ?></h2>
                                        <small class="text-muted">
                                            <i class="fas fa-link" style="color: #667eea;"></i> URL в sitemap
                                        </small>
                                        <a href="<?php echo url(); ?>sitemap.xml" target="_blank" class="d-block mt-1 text-decoration-none">
                                            <small style="color: #00bcd4; font-weight: 600;">
                                                <i class="fas fa-external-link-alt"></i> Открыть sitemap.xml
                                            </small>
                                        </a>
                                    </div>
                                    <div class="stats-icon bg-purple" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4) !important;">
                                        <i class="fas fa-sitemap"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Visits Chart -->
                <div class="row g-4 mb-4">
                    <div class="col-12">
                        <div class="card dashboard-card">
                            <div class="card-header bg-white">
                                <h5 class="mb-0"><i class="fas fa-chart-line"></i> Уникальные посетители (7 дней)</h5>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="visitsChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Activity -->
                <div class="row g-4 mb-4">
                    <div class="col-12">
                        <div class="card dashboard-card">
                            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><i class="fas fa-bell"></i> Последняя активность</h5>
                                <div class="btn-group btn-group-sm" role="group">
                                    <a href="?activity_limit=9" class="btn btn-<?php echo $activity_limit == 9 ? 'primary' : 'outline-primary'; ?>">9</a>
                                    <a href="?activity_limit=18" class="btn btn-<?php echo $activity_limit == 18 ? 'primary' : 'outline-primary'; ?>">18</a>
                                    <a href="?activity_limit=27" class="btn btn-<?php echo $activity_limit == 27 ? 'primary' : 'outline-primary'; ?>">27</a>
                                    <a href="?activity_limit=all" class="btn btn-<?php echo $activity_limit == 'all' ? 'primary' : 'outline-primary'; ?>">Все</a>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <?php if (!empty($recent_messages)): ?>
                                        <?php foreach ($recent_messages as $message): ?>
                                        <div class="col-md-4">
                                            <a href="messages.php?id=<?php echo $message['id']; ?>" class="text-decoration-none text-dark">
                                                <div class="activity-item" style="cursor: pointer; transition: transform 0.2s;" onmouseover="this.style.transform='translateY(-3px)'" onmouseout="this.style.transform='translateY(0)'">
                                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                                        <strong><i class="fas fa-envelope text-info"></i> Сообщение</strong>
                                                        <?php if ($message['is_read'] == 0): ?>
                                                        <span class="badge badge-new">Новое</span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="text-muted small">
                                                        <div class="mb-1"><strong><?php echo sanitize($message['name']); ?></strong></div>
                                                        <div class="mb-1"><?php echo sanitize($message['email']); ?></div>
                                                        <?php if (!empty($message['subject'])): ?>
                                                        <div class="mb-2 text-truncate"><em><?php echo sanitize($message['subject']); ?></em></div>
                                                        <?php endif; ?>
                                                        <?php if (!empty($message['message'])): ?>
                                                        <div class="mb-2" style="max-height: 60px; overflow: hidden;">
                                                            <?php echo sanitize(mb_substr($message['message'], 0, 100)) . (mb_strlen($message['message']) > 100 ? '...' : ''); ?>
                                                        </div>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="time mt-2">
                                                        <i class="far fa-clock"></i> <?php echo date('d.m.Y H:i', strtotime($message['created_at'])); ?>
                                                    </div>
                                                </div>
                                            </a>
                                        </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($recent_requests)): ?>
                                        <?php foreach ($recent_requests as $request): ?>
                                        <div class="col-md-4">
                                            <a href="messages.php?id=<?php echo $request['id']; ?>" class="text-decoration-none text-dark">
                                                <div class="activity-item" style="cursor: pointer; transition: transform 0.2s;" onmouseover="this.style.transform='translateY(-3px)'" onmouseout="this.style.transform='translateY(0)'">
                                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                                        <strong><i class="fas fa-file-signature text-success"></i> Заявка на участие</strong>
                                                        <?php if ($request['status'] == 'open'): ?>
                                                        <span class="badge bg-success">Открыта</span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="text-muted small">
                                                        <div class="mb-1"><strong><?php echo sanitize($request['name']); ?></strong></div>
                                                        <div class="mb-1"><?php echo sanitize($request['phone']); ?></div>
                                                        <?php if (!empty($request['email'])): ?>
                                                        <div class="mb-1"><?php echo sanitize($request['email']); ?></div>
                                                        <?php endif; ?>
                                                        <?php if (!empty($request['object_title'])): ?>
                                                        <div class="mb-2"><strong>Объект:</strong> <?php echo sanitize($request['object_title']); ?></div>
                                                        <?php endif; ?>
                                                        <?php if (!empty($request['message'])): ?>
                                                        <div class="mb-2" style="max-height: 60px; overflow: hidden;">
                                                            <?php echo sanitize(mb_substr($request['message'], 0, 100)) . (mb_strlen($request['message']) > 100 ? '...' : ''); ?>
                                                        </div>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="time mt-2">
                                                        <i class="far fa-clock"></i> <?php echo date('d.m.Y H:i', strtotime($request['created_at'])); ?>
                                                    </div>
                                                </div>
                                            </a>
                                        </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($recent_reviews)): ?>
                                        <?php foreach ($recent_reviews as $review): ?>
                                        <div class="col-md-4">
                                            <a href="reviews.php?id=<?php echo $review['id']; ?>" class="text-decoration-none text-dark">
                                                <div class="activity-item" style="cursor: pointer; transition: transform 0.2s;" onmouseover="this.style.transform='translateY(-3px)'" onmouseout="this.style.transform='translateY(0)'">
                                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                                        <strong><i class="fas fa-star text-warning"></i> Новый отзыв</strong>
                                                        <span class="badge bg-warning">Ожидает</span>
                                                    </div>
                                                    <div class="text-muted small">
                                                        <div class="mb-1"><strong><?php echo sanitize($review['name']); ?></strong></div>
                                                        <?php if (!empty($review['position'])): ?>
                                                        <div class="mb-1"><?php echo sanitize($review['position']); ?></div>
                                                        <?php endif; ?>
                                                        <?php if (!empty($review['rating'])): ?>
                                                        <div class="mb-2">
                                                            <?php for ($i = 0; $i < 5; $i++): ?>
                                                                <i class="fas fa-star <?php echo $i < $review['rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                                                            <?php endfor; ?>
                                                        </div>
                                                        <?php endif; ?>
                                                        <?php if (!empty($review['review_text'])): ?>
                                                        <div class="mb-2" style="max-height: 60px; overflow: hidden;">
                                                            <?php echo sanitize(mb_substr($review['review_text'], 0, 100)) . (mb_strlen($review['review_text']) > 100 ? '...' : ''); ?>
                                                        </div>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="time mt-2">
                                                        <i class="far fa-clock"></i> <?php echo date('d.m.Y H:i', strtotime($review['created_at'])); ?>
                                                    </div>
                                                </div>
                                            </a>
                                        </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                    
                                    <?php if (empty($recent_reviews) && empty($recent_messages) && empty($recent_requests)): ?>
                                        <div class="col-12">
                                            <div class="text-center text-muted py-4">
                                                <i class="fas fa-inbox fa-3x mb-3 opacity-25"></i>
                                                <p>Нет новой активности</p>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="row g-4 mb-4">
                    <div class="col-12">
                        <div class="card dashboard-card">
                            <div class="card-header bg-white">
                                <h5 class="mb-0"><i class="fas fa-bolt"></i> Быстрые действия</h5>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-3">
                                        <a href="objects.php" class="btn btn-outline-primary w-100 py-3">
                                            <i class="fas fa-map-marked-alt fa-2x mb-2"></i><br>
                                            <strong>Объекты</strong>
                                        </a>
                                    </div>
                                    <div class="col-md-3">
                                        <a href="news.php" class="btn btn-outline-success w-100 py-3">
                                            <i class="fas fa-newspaper fa-2x mb-2"></i><br>
                                            <strong>Новости</strong>
                                        </a>
                                    </div>
                                    <div class="col-md-3">
                                        <a href="reviews.php" class="btn btn-outline-warning w-100 py-3 position-relative">
                                            <i class="fas fa-star fa-2x mb-2"></i><br>
                                            <strong>Отзывы</strong>
                                            <?php if ($stats['reviews_pending'] > 0): ?>
                                            <span class="badge badge-new position-absolute top-0 end-0 m-2"><?php echo $stats['reviews_pending']; ?></span>
                                            <?php endif; ?>
                                        </a>
                                    </div>
                                    <div class="col-md-3">
                                        <a href="messages.php" class="btn btn-outline-info w-100 py-3 position-relative">
                                            <i class="fas fa-envelope fa-2x mb-2"></i><br>
                                            <strong>Сообщения</strong>
                                            <?php if ($stats['messages_new'] > 0): ?>
                                            <span class="badge badge-new position-absolute top-0 end-0 m-2"><?php echo $stats['messages_new']; ?></span>
                                            <?php endif; ?>
                                        </a>
                                    </div>
                                    <div class="col-md-3">
                                        <a href="users.php" class="btn btn-outline-info w-100 py-3">
                                            <i class="fas fa-users fa-2x mb-2"></i><br>
                                            <strong>Пользователи</strong>
                                        </a>
                                    </div>
                                    <div class="col-md-3">
                                        <a href="statistics.php" class="btn btn-outline-secondary w-100 py-3">
                                            <i class="fas fa-chart-bar fa-2x mb-2"></i><br>
                                            <strong>Статистика</strong>
                                        </a>
                                    </div>
                                    <div class="col-md-3">
                                        <a href="settings.php" class="btn btn-outline-dark w-100 py-3">
                                            <i class="fas fa-cog fa-2x mb-2"></i><br>
                                            <strong>Настройки</strong>
                                        </a>
                                    </div>
                                    <div class="col-md-3">
                                        <a href="pages.php" class="btn btn-outline-primary w-100 py-3">
                                            <i class="fas fa-file fa-2x mb-2"></i><br>
                                            <strong>Страницы</strong>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <?php if(!PUBLIC_DEMO && isAdmin()): ?>
                <!-- Сведения о сервере -->
                <div class="row g-4 mb-4">
                    <!-- Server Info -->
                    <div class="col-12">
                        <div class="card dashboard-card">
                            <div class="card-header bg-white">
                                <h5 class="mb-0"><i class="fas fa-server"></i> Информация о сервере</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-sm table-borderless">
                                        <tbody>
                                            <tr>
                                                <td width="40%" class="text-muted"><i class="fas fa-code"></i> PHP версия:</td>
                                                <td><strong><?php echo $system_info['php_version']; ?></strong></td>
                                            </tr>
                                            <tr>
                                                <td class="text-muted"><i class="fas fa-database"></i> База данных:</td>
                                                <td><strong><?php echo $system_info['db_version']; ?></strong></td>
                                            </tr>
                                            <tr>
                                                <td class="text-muted"><i class="fas fa-server"></i> Веб-сервер:</td>
                                                <td><strong><?php echo $system_info['server_software']; ?></strong></td>
                                            </tr>
                                            <tr>
                                                <td class="text-muted"><i class="fas fa-desktop"></i> Операционная система:</td>
                                                <td><strong><?php echo $system_info['os']; ?></strong></td>
                                            </tr>
                                            <tr>
                                                <td class="text-muted"><i class="fas fa-memory"></i> Memory Limit:</td>
                                                <td><strong><?php echo $system_info['memory_limit']; ?></strong></td>
                                            </tr>
                                            <tr>
                                                <td class="text-muted"><i class="fas fa-clock"></i> Max Execution Time:</td>
                                                <td><strong><?php echo $system_info['max_execution_time']; ?></strong></td>
                                            </tr>
                                            <tr>
                                                <td class="text-muted"><i class="fas fa-upload"></i> Upload Max Size:</td>
                                                <td><strong><?php echo $system_info['upload_max_filesize']; ?></strong></td>
                                            </tr>
                                            <tr>
                                                <td class="text-muted"><i class="fas fa-file-upload"></i> Post Max Size:</td>
                                                <td><strong><?php echo $system_info['post_max_size']; ?></strong></td>
                                            </tr>
                                            <tr>
                                                <td class="text-muted"><i class="fas fa-buffer"></i> Output Buffering:</td>
                                                <td>
                                                    <span class="badge <?php echo $system_info['output_buffering'] !== 'Off' ? 'bg-success' : 'bg-secondary'; ?>">
                                                        <?php echo $system_info['output_buffering']; ?>
                                                    </span>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td class="text-muted"><i class="fas fa-language"></i> MBString:</td>
                                                <td>
                                                    <span class="badge <?php echo $system_info['mbstring_enabled'] === 'Enabled' ? 'bg-success' : 'bg-danger'; ?>">
                                                        <?php echo $system_info['mbstring_enabled']; ?>
                                                    </span>
                                                    <?php if ($system_info['mbstring_enabled'] === 'Enabled'): ?>
                                                    <small class="text-muted">(<?php echo $system_info['mbstring_encoding']; ?>)</small>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row g-4">
                    <!-- PHP Extensions & Disk Space -->
                    <div class="col-12">
                        <div class="card dashboard-card">
                            <div class="card-header bg-white">
                                <h5 class="mb-0"><i class="fas fa-puzzle-piece"></i> PHP модули и дисковое пространство</h5>
                            </div>
                            <div class="card-body">
                                <!-- Disk Space -->
                                <div class="mb-4">
                                    <h6 class="text-muted mb-3"><i class="fas fa-hdd"></i> Дисковое пространство</h6>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Использовано: <strong><?php echo $system_info['disk_used']; ?></strong></span>
                                        <span>Свободно: <strong><?php echo $system_info['disk_free']; ?></strong></span>
                                    </div>
                                    <div class="progress" style="height: 20px;">
                                        <div class="progress-bar <?php echo $system_info['disk_used_percent'] > 80 ? 'bg-danger' : ($system_info['disk_used_percent'] > 60 ? 'bg-warning' : 'bg-success'); ?>" 
                                             role="progressbar" 
                                             style="width: <?php echo $system_info['disk_used_percent']; ?>%"
                                             aria-valuenow="<?php echo $system_info['disk_used_percent']; ?>" 
                                             aria-valuemin="0" 
                                             aria-valuemax="100">
                                            <?php echo $system_info['disk_used_percent']; ?>%
                                        </div>
                                    </div>
                                    <div class="text-center mt-2 text-muted small">
                                        Всего: <strong><?php echo $system_info['disk_total']; ?></strong>
                                    </div>
                                </div>
                                
                                <!-- PHP Extensions -->
                                <div>
                                    <h6 class="text-muted mb-3"><i class="fas fa-puzzle-piece"></i> Установленные модули PHP</h6>
                                    <div class="row g-2">
                                        <?php foreach ($php_extensions as $ext => $loaded): ?>
                                        <div class="col-6">
                                            <span class="badge <?php echo $loaded ? 'bg-success' : 'bg-danger'; ?> w-100">
                                                <i class="fas fa-<?php echo $loaded ? 'check' : 'times'; ?>"></i> <?php echo strtoupper($ext); ?>
                                            </span>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif;?>
            </div>
        </div>
    </div>

    <script src="/assets/vendor/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/assets/vendor/chartjs/dist/chart.umd.js"></script>
    <script src="<?php echo asset('js/admin.js'); ?>"></script>
    
    <script>
    // График посещаемости
    const visitsData = <?php echo json_encode($visits_chart,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?>;
    const labels = visitsData.map(item => {
        const date = new Date(item.date);
        return date.toLocaleDateString('ru-RU', { day: 'numeric', month: 'short' });
    });
    const data = visitsData.map(item => item.count);
    
    const ctx = document.getElementById('visitsChart');
    if (ctx) {
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Уникальные посетители',
                    data: data,
                    borderColor: 'rgb(20, 184, 166)',
                    backgroundColor: 'rgba(20, 184, 166, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });
    }
    </script>
</body>
</html>
