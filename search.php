<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Поиск участков - ' . SITE_NAME;
$pageDescription = 'Результаты поиска земельных участков';

// Получаем параметры поиска
$notice_number = isset($_GET['notice_number']) ? trim($_GET['notice_number']) : '';
$cadastral_number = isset($_GET['cadastral_number']) ? trim($_GET['cadastral_number']) : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$price_from = isset($_GET['price_from']) && $_GET['price_from'] !== '' ? (int)$_GET['price_from'] : null;
$price_to = isset($_GET['price_to']) && $_GET['price_to'] !== '' ? (int)$_GET['price_to'] : null;
$city = isset($_GET['city']) ? trim($_GET['city']) : '';

// Подключаем БД
$db = Database::getInstance();

// Строим SQL запрос для таблицы lots
$sql = "SELECT l.*, n.notice_number, n.auction_start_at 
        FROM lots l 
        LEFT JOIN notices n ON l.notice_id = n.id 
        WHERE 1=1";
$params = [];

// Фильтр по номеру извещения
if (!empty($notice_number)) {
    $sql .= " AND (n.notice_number LIKE ? OR l.subject LIKE ?)";
    $params[] = "%{$notice_number}%";
    $params[] = "%{$notice_number}%";
}

// Фильтр по кадастровому номеру
if (!empty($cadastral_number)) {
    $sql .= " AND (l.characteristics LIKE ? OR l.subject LIKE ?)";
    $params[] = "%{$cadastral_number}%";
    $params[] = "%{$cadastral_number}%";
}

// Поиск по предмету (ищем в разных полях)
if (!empty($search)) {
    $sql .= " AND (l.subject LIKE ? OR l.description LIKE ? OR l.location LIKE ? OR l.characteristics LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}

// Фильтр по цене от
if ($price_from !== null) {
    $sql .= " AND l.starting_price >= ?";
    $params[] = $price_from;
}

// Фильтр по цене до
if ($price_to !== null) {
    $sql .= " AND l.starting_price <= ?";
    $params[] = $price_to;
}

// Фильтр по городу
if (!empty($city)) {
    $sql .= " AND (l.location LIKE ? OR l.region LIKE ? OR l.subject LIKE ?)";
    $params[] = "%{$city}%";
    $params[] = "%{$city}%";
    $params[] = "%{$city}%";
}

// Показываем только активные
$sql .= " AND (n.applications_end_at IS NULL OR n.applications_end_at >= NOW())";

// Сортировка
$sql .= " ORDER BY n.auction_start_at ASC, l.id DESC LIMIT 100";

// Выполняем запрос
$objects = $db->fetchAll($sql, $params);

include TEMPLATES_PATH . '/default/header.php';
?>

<div class="container mt-5 mb-5">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?php echo url(); ?>">Главная</a></li>
            <li class="breadcrumb-item active">Результаты поиска</li>
        </ol>
    </nav>

    <h1 class="mb-4">
        <i class="fas fa-search"></i> Результаты поиска
    </h1>

    <!-- Показываем параметры поиска -->
    <div class="alert alert-info mb-4">
        <h5 class="mb-3"><i class="fas fa-filter"></i> Параметры поиска:</h5>
        <ul class="list-unstyled mb-0">
            <?php if (!empty($notice_number)): ?>
                <li>📄 Номер извещения: <strong><?php echo sanitize($notice_number); ?></strong></li>
            <?php endif; ?>
            <?php if (!empty($cadastral_number)): ?>
                <li>🗺️ Кадастровый номер: <strong><?php echo sanitize($cadastral_number); ?></strong></li>
            <?php endif; ?>
            <?php if (!empty($search)): ?>
                <li>🔍 Поиск по тексту: <strong><?php echo sanitize($search); ?></strong></li>
            <?php endif; ?>
            <?php if ($price_from !== null): ?>
                <li>💰 Цена от: <strong><?php echo number_format($price_from, 0, ',', ' '); ?> ₽</strong></li>
            <?php endif; ?>
            <?php if ($price_to !== null): ?>
                <li>💰 Цена до: <strong><?php echo number_format($price_to, 0, ',', ' '); ?> ₽</strong></li>
            <?php endif; ?>
            <?php if (!empty($city)): ?>
                <li>🏙️ Город: <strong><?php echo sanitize($city); ?></strong></li>
            <?php endif; ?>
        </ul>
    </div>

    <?php if (count($objects) > 0): ?>
        <p class="lead mb-4">Найдено объектов: <strong><?php echo count($objects); ?></strong></p>

        <div class="row">
            <?php foreach ($objects as $object): ?>
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="card object-card h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <span class="badge bg-primary">Лот №<?php echo sanitize($object['lot_number']); ?></span>
                                <?php if (!empty($object['lot_status'])): ?>
                                    <small class="text-muted"><?php echo sanitize($object['lot_status']); ?></small>
                                <?php endif; ?>
                            </div>

                            <h5 class="card-title">
                                <?php 
                                $title = !empty($object['subject']) ? $object['subject'] : 'Объект недвижимости';
                                echo sanitize(mb_substr($title, 0, 100)) . (mb_strlen($title) > 100 ? '...' : ''); 
                                ?>
                            </h5>

                            <ul class="list-unstyled small mb-3">
                                <?php if (!empty($object['location'])): ?>
                                    <li><i class="fas fa-map-marker-alt text-primary"></i> <?php echo sanitize(mb_substr($object['location'], 0, 60)); ?></li>
                                <?php endif; ?>
                                <?php if (!empty($object['region'])): ?>
                                    <li><i class="fas fa-globe text-primary"></i> <?php echo sanitize($object['region']); ?></li>
                                <?php endif; ?>
                                <?php if (!empty($object['auction_start_at'])): ?>
                                    <li><i class="fas fa-calendar text-primary"></i> <?php echo date('d.m.Y', strtotime($object['auction_start_at'])); ?></li>
                                <?php endif; ?>
                            </ul>

                            <?php if (!empty($object['starting_price'])): ?>
                            <div class="price-tag mb-3">
                                <small>Начальная цена</small>
                                <div class="fs-5">
                                    <?php echo number_format($object['starting_price'], 0, ',', ' '); ?> ₽
                                </div>
                            </div>
                            <?php endif; ?>

                            <a href="<?php echo url('object.php?id=' . $object['id']); ?>" class="btn btn-primary w-100">
                                Подробнее <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

    <?php else: ?>
        <div class="alert alert-warning text-center py-5">
            <i class="fas fa-search fa-3x mb-3"></i>
            <h4>Ничего не найдено</h4>
            <p class="mb-0">Попробуйте изменить параметры поиска</p>
            <a href="<?php echo url(); ?>" class="btn btn-primary mt-3">
                <i class="fas fa-home"></i> На главную
            </a>
        </div>
    <?php endif; ?>
</div>

<?php include TEMPLATES_PATH . '/default/footer.php'; ?>
