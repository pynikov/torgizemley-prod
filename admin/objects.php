<?php
require_once '../config/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireAuth();

$db = Database::getInstance();
$success = '';
$error = '';

// Обработка удаления объекта
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'delete' && isset($_POST['id'])) {
        $id = intval($_POST['id']);
        $table = $_POST['table'] ?? 'lots';
        
        if ($table === 'lots') {
            $connection=$db->getConnection();$connection->beginTransaction();
            try{$lot=$db->fetchOne('SELECT notice_id FROM lots WHERE id=? FOR UPDATE',[$id]);$db->execute('DELETE FROM lot_views WHERE lot_id=?',[$id]);$db->execute('DELETE FROM lots WHERE id=?',[$id]);
            if($lot&&!$db->fetchOne('SELECT id FROM lots WHERE notice_id=? LIMIT 1',[$lot['notice_id']]))$db->execute('DELETE FROM notices WHERE id=?',[$lot['notice_id']]);$connection->commit();}catch(Throwable $error){if($connection->inTransaction())$connection->rollBack();throw $error;}
            $success = 'Объект успешно удален';
        } elseif ($table === 'objects') {
            $db->execute("DELETE FROM objects WHERE id = ?", [$id]);
            $success = 'Объект успешно удален';
        }
    }
}

// Параметры фильтрации и пагинации
$filter = $_GET['filter'] ?? 'all';
$search = $_GET['search'] ?? '';
$priceFrom = $_GET['price_from'] ?? '';
$priceTo = $_GET['price_to'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
$city = $_GET['city'] ?? '';
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;

// Количество на странице с сохранением в сессию
if (isset($_GET['per_page'])) {
    $_SESSION['objects_per_page'] = intval($_GET['per_page']);
}
$perPage = $_SESSION['objects_per_page'] ?? 20;
$perPage = in_array($perPage, [10, 20, 50, 100]) ? $perPage : 20;
$offset = ($page - 1) * $perPage;

// Получаем статистику
$totalCount = $db->fetchOne("SELECT COUNT(*) as count FROM lots");
$activeCount = $db->fetchOne("SELECT COUNT(*) as count FROM lots l JOIN notices n ON l.notice_id = n.id WHERE n.applications_end_at >= NOW()");
$archivedCount = $db->fetchOne("SELECT COUNT(*) as count FROM lots l JOIN notices n ON l.notice_id = n.id WHERE n.applications_end_at < NOW()");

// Формируем запрос в зависимости от фильтра
$whereConditions = [];
$params = [];

if ($filter === 'active') {
    $query = "SELECT l.id, l.slug, l.lot_number as number, l.subject as title, l.region, l.location, 
              l.starting_price as price, n.applications_end_at as end_date, l.lot_status as status, 'lots' as source_table
              FROM lots l 
              JOIN notices n ON l.notice_id = n.id 
              WHERE n.applications_end_at >= NOW()";
} elseif ($filter === 'archived') {
    $query = "SELECT l.id, l.slug, l.lot_number as number, l.subject as title, l.region, l.location, 
              l.starting_price as price, n.applications_end_at as end_date, l.lot_status as status, 'lots' as source_table
              FROM lots l 
              JOIN notices n ON l.notice_id = n.id 
              WHERE n.applications_end_at < NOW()";
} else {
    // Все объекты из обеих таблиц
    $query = "SELECT l.id, l.slug, l.lot_number as number, l.subject as title, l.region, l.location, 
              l.starting_price as price, n.applications_end_at as end_date, l.lot_status as status, 'lots' as source_table
              FROM lots l 
              JOIN notices n ON l.notice_id = n.id";
}

// Добавляем фильтры
$conditions = [];

// Поиск по предмету
if (!empty($search)) {
    $conditions[] = "l.subject LIKE ?";
    $params[] = "%$search%";
}

// Фильтр по цене
if ($priceFrom !== '') {
    $conditions[] = "l.starting_price >= ?";
    $params[] = floatval($priceFrom);
}
if ($priceTo !== '') {
    $conditions[] = "l.starting_price <= ?";
    $params[] = floatval($priceTo);
}

// Фильтр по датам
if ($dateFrom !== '') {
    $conditions[] = "n.applications_end_at >= ?";
    $params[] = $dateFrom . ' 00:00:00';
}
if ($dateTo !== '') {
    $conditions[] = "n.applications_end_at <= ?";
    $params[] = $dateTo . ' 23:59:59';
}

// Фильтр по городу/региону
if (!empty($city)) {
    $conditions[] = "(l.region LIKE ? OR l.location LIKE ?)";
    $cityParam = "%$city%";
    $params[] = $cityParam;
    $params[] = $cityParam;
}

// Применяем условия
if (!empty($conditions)) {
    $query .= (strpos($query, 'WHERE') !== false ? ' AND ' : ' WHERE ');
    $query .= '(' . implode(' AND ', $conditions) . ')';
}

// Подсчет общего количества для пагинации
$countQuery = preg_replace('/SELECT.*?FROM/s', 'SELECT COUNT(*) as count FROM', $query);
$totalFiltered = $db->fetchOne($countQuery, $params)['count'] ?? 0;
$totalPages = max(1,(int)ceil($totalFiltered / $perPage));
$page=min(max(1,(int)$page),$totalPages);
$offset=($page-1)*$perPage;

// Добавляем сортировку и пагинацию
$query .= " ORDER BY n.applications_end_at DESC LIMIT ? OFFSET ?";
$params[] = $perPage;
$params[] = $offset;

$objects = $db->fetchAll($query, $params);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Модерация объектов - Админ панель</title>
    <link href="/assets/vendor/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="<?php echo url('assets/css/admin.css'); ?>">
    <link rel="icon" type="image/png" href="<?php echo url('favicon.php'); ?>">
    <link rel="icon" type="image/x-icon" href="<?php echo url('assets/images/favicon.ico'); ?>">
    <style>
        .objects-list {
            background: white;
            margin: 0;
            border-radius: 0;
            box-shadow: none;
            overflow: hidden;
            border: none;
        }
        
        .object-row {
            border-bottom: 2px solid #e8ecef;
            padding: 12px 25px;
            display: grid;
            grid-template-columns: 50px 2fr 1fr 130px 130px 90px 130px;
            gap: 20px;
            align-items: center;
            transition: all 0.3s;
            cursor: pointer;
            position: relative;
            background: white;
            min-height: 60px;
        }
        
        .object-row:nth-child(even) {
            background: #fafbfc;
        }
        
        .object-row:last-child {
            border-bottom: none;
        }
        
        .object-row:hover {
            background: linear-gradient(90deg, #e0f7fa 0%, #ffffff 100%);
            transform: translateX(3px);
            box-shadow: 0 3px 15px rgba(0, 188, 212, 0.1);
            border-left: 5px solid #00bcd4;
        }
        
        .object-row.archived {
            background: linear-gradient(90deg, #f5f5f5 0%, #fafafa 100%);
            opacity: 0.85;
        }
        
        .object-row.archived:hover {
            background: linear-gradient(90deg, #eeeeee 0%, #f5f5f5 100%);
            border-left: 5px solid #9e9e9e;
        }
        
        .object-number {
            font-size: 14px;
            font-weight: 700;
            color: #0d5268;
        }
        
        .object-title {
            font-weight: 700;
            font-size: 14px;
            color: #0d5268;
            margin-bottom: 0;
            line-height: 1.4;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        
        .object-title a {
            color: #0d5268;
            text-decoration: none;
            transition: color 0.2s;
        }
        
        .object-title a:hover {
            color: #0d5268;
            text-decoration: underline;
        }
        
        .object-location {
            font-size: 12px;
            color: #666;
            display: flex;
            flex-direction: column;
            gap: 4px;
            line-height: 1.4;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        
        .object-price {
            font-size: 14px;
            font-weight: 700;
            color: #0d5268;
        }
        
        .object-date {
            font-size: 11px;
            color: #536471;
            line-height: 1.4;
        }
        
        .status-badge {
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 10px;
            font-weight: 600;
            text-align: center;
            white-space: nowrap;
        }
        
        .status-badge.active {
            background: #e8f5e9;
            color: #2e7d32;
            border: 1px solid #4caf50;
        }
        
        .status-badge.archived {
            background: #f5f5f5;
            color: #616161;
            border: 1px solid #9e9e9e;
        }
        
        .object-actions {
            display: flex;
            gap: 6px;
        }
        
        .btn-icon {
            width: 32px;
            height: 32px;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 6px;
            border: 1px solid;
            transition: all 0.2s;
            background: white;
            font-size: 13px;
        }
        
        .btn-icon.btn-view {
            color: #00bcd4;
            border-color: #00bcd4;
        }
        
        .btn-icon.btn-view:hover {
            background: #00bcd4;
            color: white;
        }
        
        .btn-icon.btn-edit {
            color: #2196f3;
            border-color: #2196f3;
        }
        
        .btn-icon.btn-edit:hover {
            background: #2196f3;
            color: white;
        }
        
        .btn-icon.btn-delete {
            color: #ef4444;
            border-color: #ef4444;
        }
        
        .btn-icon.btn-delete:hover {
            background: #ef4444;
            color: white;
        }
        
        /* Фильтры */
        .filter-section {
            background: #f8feff;
            padding: 20px;
            border-radius: 10px;
            border: 1px solid #e0f7fa;
        }
        
        .filter-section .form-label {
            font-size: 12px;
            font-weight: 600;
            color: #000;
            margin-bottom: 6px;
        }
        
        .filter-section .form-control,
        .filter-section .form-select {
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 13px;
            color: #000;
            transition: all 0.3s;
        }
        
        .filter-section .form-control:focus,
        .filter-section .form-select:focus {
            border-color: #00bcd4;
            box-shadow: 0 0 0 0.2rem rgba(0, 188, 212, 0.15);
        }
        
        .filter-section .form-control::placeholder {
            color: #666;
        }
        
        .filter-buttons {
            display: flex;
            gap: 8px;
        }
        
        .filter-buttons .btn {
            padding: 8px 16px;
            font-size: 13px;
            font-weight: 600;
            border-radius: 8px;
            border: 2px solid;
            transition: all 0.3s;
        }
        
        .filter-buttons .btn-outline-primary {
            border-color: #00bcd4;
            color: #00bcd4;
            background: white;
        }
        
        .filter-buttons .btn-outline-primary:hover,
        .filter-buttons .btn-outline-primary.active {
            background: #00bcd4;
            color: white;
            border-color: #00bcd4;
            box-shadow: 0 4px 12px rgba(0, 188, 212, 0.3);
        }
        
        .filter-buttons .btn-outline-success {
            border-color: #00c853;
            color: #00c853;
            background: white;
        }
        
        .filter-buttons .btn-outline-success:hover,
        .filter-buttons .btn-outline-success.active {
            background: #00c853;
            color: white;
            border-color: #00c853;
            box-shadow: 0 4px 12px rgba(0, 200, 83, 0.3);
        }
        
        .filter-buttons .btn-outline-secondary {
            border-color: #9e9e9e;
            color: #666;
            background: white;
        }
        
        .filter-buttons .btn-outline-secondary:hover,
        .filter-buttons .btn-outline-secondary.active {
            background: #9e9e9e;
            color: white;
            border-color: #9e9e9e;
            box-shadow: 0 4px 12px rgba(158, 158, 158, 0.3);
        }
        
        .btn-apply-filter {
            background: linear-gradient(135deg, #00bcd4 0%, #0097a7 100%);
            color: white;
            border: none;
            padding: 10px 30px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .btn-apply-filter:hover {
            background: linear-gradient(135deg, #0097a7 0%, #00838f 100%);
            box-shadow: 0 6px 16px rgba(0, 188, 212, 0.4);
            transform: translateY(-2px);
        }
        
        .btn-reset-filter {
            background: white;
            color: #666;
            border: 2px solid #e0e0e0;
            padding: 10px 30px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .btn-reset-filter:hover {
            background: #f5f5f5;
            border-color: #bdbdbd;
            transform: translateY(-2px);
        }
        
        /* Кнопка создать объект */
        .btn-add-object {
            background: white;
            color: #0d5268;
            border: 2px solid white;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-add-object:hover {
            background: #0d5268;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(255,255,255,0.3);
        }
        
        /* Toolbar */
        .toolbar {
            background: white;
            padding: 15px 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .per-page-select {
            padding: 8px 12px;
            border: 2px solid #e0f7fa;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            color: #0d5268;
            background: white;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .per-page-select:focus {
            outline: none;
            border-color: #00bcd4;
            box-shadow: 0 0 0 0.2rem rgba(0, 188, 212, 0.15);
        }
    </style>
</head>
<body class="admin-body">
    <div class="admin-wrapper">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="admin-content">
            <!-- Header -->
            <div class="page-header" style="background: linear-gradient(135deg, #0d5268 0%, #267a9b 100%); padding: 25px 30px; color: white; box-shadow: 0 4px 15px rgba(13, 82, 104, 0.3); display: flex; justify-content: space-between; align-items: center; margin-bottom: 0;">
                <div class="page-header-left">
                    <h1 style="margin: 0 0 5px 0; font-size: 24px; font-weight: 700; display: flex; align-items: center; gap: 12px;">
                        <i class="fas fa-map-marked-alt"></i> Модерация объектов
                    </h1>
                    <p style="margin: 0; opacity: 0.9; font-size: 14px;">
                        Управление объектами и лотами системы
                    </p>
                </div>
                <div class="page-header-right">
                    <a href="create_object.php" class="btn-add-object">
                        <i class="fas fa-plus"></i> Создать объект
                    </a>
                </div>
            </div>
            
            <div class="container-fluid py-4">

                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars($success); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Статистика -->
                <div class="row g-4 mb-4">
                    <div class="col-md-4">
                        <div class="card dashboard-card stats-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <p class="text-muted mb-1 small">ВСЕГО ОБЪЕКТОВ</p>
                                        <h2 class="mb-0"><?php echo $totalCount['count'] ?? 0; ?></h2>
                                    </div>
                                    <div class="stats-icon bg-primary">
                                        <i class="fas fa-database"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card dashboard-card stats-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <p class="text-muted mb-1 small">АКТИВНЫХ</p>
                                        <h2 class="mb-0"><?php echo $activeCount['count'] ?? 0; ?></h2>
                                    </div>
                                    <div class="stats-icon bg-success">
                                        <i class="fas fa-check-circle"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card dashboard-card stats-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <p class="text-muted mb-1 small">АРХИВНЫХ</p>
                                        <h2 class="mb-0"><?php echo $archivedCount['count'] ?? 0; ?></h2>
                                    </div>
                                    <div class="stats-icon bg-secondary">
                                        <i class="fas fa-archive"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Фильтры и поиск -->
                <div class="card dashboard-card mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="fas fa-filter"></i> Фильтры и поиск</h5>
                    </div>
                    <div class="card-body">
                        <form method="GET">
                            <input type="hidden" name="filter" value="<?php echo htmlspecialchars($filter); ?>">
                            <input type="hidden" name="per_page" value="<?php echo $perPage; ?>">
                            
                            <div class="filter-section">
                                <div class="row g-3 mb-3">
                                    <div class="col-md-12">
                                        <label class="form-label">Поиск по предмету:</label>
                                        <input type="text" name="search" class="form-control form-control-sm" 
                                               placeholder="Введите предмет торгов..." 
                                               value="<?php echo htmlspecialchars($search); ?>">
                                    </div>
                                </div>
                            
                            <div class="row g-3">
                                <div class="col-md-2">
                                    <label class="form-label">Цена от:</label>
                                    <input type="number" name="price_from" class="form-control form-control-sm" 
                                           placeholder="0" value="<?php echo htmlspecialchars($priceFrom); ?>" step="0.01">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Цена до:</label>
                                    <input type="number" name="price_to" class="form-control form-control-sm" 
                                           placeholder="∞" value="<?php echo htmlspecialchars($priceTo); ?>" step="0.01">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Дата от:</label>
                                    <input type="date" name="date_from" class="form-control form-control-sm" 
                                           value="<?php echo htmlspecialchars($dateFrom); ?>">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Дата до:</label>
                                    <input type="date" name="date_to" class="form-control form-control-sm" 
                                           value="<?php echo htmlspecialchars($dateTo); ?>">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Город/регион:</label>
                                    <input type="text" name="city" class="form-control form-control-sm" 
                                           placeholder="Город" value="<?php echo htmlspecialchars($city); ?>">
                                </div>
                                <div class="col-md-2 d-flex align-items-end gap-2">
                                    <button type="submit" class="btn-apply-filter">
                                        <i class="fas fa-search"></i> Найти
                                    </button>
                                    <?php if ($search || $priceFrom || $priceTo || $dateFrom || $dateTo || $city): ?>
                                        <a href="?filter=<?php echo $filter; ?>&per_page=<?php echo $perPage; ?>" class="btn-reset-filter" title="Сбросить">
                                            <i class="fas fa-times"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Toolbar с фильтрами -->
                <div class="toolbar">
                    <div class="filter-buttons">
                        <a href="?filter=all&per_page=<?php echo $perPage; ?>" class="btn btn-outline-primary <?php echo $filter === 'all' ? 'active' : ''; ?>">
                            Все (<?php echo $totalCount['count'] ?? 0; ?>)
                        </a>
                        <a href="?filter=active&per_page=<?php echo $perPage; ?>" class="btn btn-outline-success <?php echo $filter === 'active' ? 'active' : ''; ?>">
                            Активные (<?php echo $activeCount['count'] ?? 0; ?>)
                        </a>
                        <a href="?filter=archived&per_page=<?php echo $perPage; ?>" class="btn btn-outline-secondary <?php echo $filter === 'archived' ? 'active' : ''; ?>">
                            Архивные (<?php echo $archivedCount['count'] ?? 0; ?>)
                        </a>
                    </div>
                    <div>
                        <select class="per-page-select" onchange="location.href='?filter=<?php echo $filter; ?>&per_page=' + this.value">
                            <option value="10" <?php echo $perPage === 10 ? 'selected' : ''; ?>>10</option>
                            <option value="20" <?php echo $perPage === 20 ? 'selected' : ''; ?>>20</option>
                            <option value="50" <?php echo $perPage === 50 ? 'selected' : ''; ?>>50</option>
                            <option value="100" <?php echo $perPage === 100 ? 'selected' : ''; ?>>100</option>
                        </select>
                    </div>
                </div>

                <!-- Таблица объектов -->
                <div class="card dashboard-card">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="fas fa-list"></i> Список объектов (<?php echo $totalFiltered; ?>)</h5>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($objects)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                <p class="text-muted">Объекты не найдены</p>
                            </div>
                        <?php else: ?>
                            <div class="objects-list">
                                <?php 
                                $rowNum = $offset + 1;
                                foreach ($objects as $obj): 
                                    $isArchived = strtotime($obj['end_date']) < time();
                                ?>
                                    <div class="object-row <?php echo $isArchived ? 'archived' : ''; ?>">
                                        <!-- Номер -->
                                        <div class="object-number"><?php echo $rowNum++; ?></div>
                                        
                                        <!-- Название -->
                                        <div class="object-title">
                                            <a href="<?php echo url('object/' . $obj['slug']); ?>" target="_blank">
                                                <?php echo htmlspecialchars($obj['title']); ?>
                                            </a>
                                        </div>
                                        
                                        <!-- Регион/Локация -->
                                        <div class="object-location">
                                            <span><i class="fas fa-map-marker-alt" style="color: #00bcd4;"></i> <?php echo htmlspecialchars($obj['region']); ?></span>
                                            <span style="color: #999;"><?php echo htmlspecialchars($obj['location']); ?></span>
                                        </div>
                                        
                                        <!-- Цена -->
                                        <div class="object-price">
                                            <?php echo $obj['price'] ? number_format($obj['price'], 0, ',', ' ') . ' ₽' : 'Не указана'; ?>
                                        </div>
                                        
                                        <!-- Дата -->
                                        <div class="object-date">
                                            <i class="fas fa-calendar"></i>
                                            <?php echo $obj['end_date'] ? date('d.m.Y H:i', strtotime($obj['end_date'])) : 'Не указана'; ?>
                                        </div>
                                        
                                        <!-- Статус -->
                                        <div>
                                            <?php if ($isArchived): ?>
                                                <span class="status-badge archived">Архивный</span>
                                            <?php else: ?>
                                                <span class="status-badge active">Активный</span>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <!-- Действия -->
                                        <div class="object-actions">
                                            <a href="<?php echo url('object/' . $obj['slug']); ?>" 
                                               target="_blank" class="btn-icon btn-view" title="Просмотр на сайте">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="edit_object.php?id=<?php echo $obj['id']; ?>&table=<?php echo $obj['source_table']; ?>" 
                                               class="btn-icon btn-edit" title="Редактировать">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <button type="button" class="btn-icon btn-delete" 
                                                    onclick="deleteObject(<?php echo $obj['id']; ?>, '<?php echo $obj['source_table']; ?>')" 
                                                    title="Удалить">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Пагинация -->
                <?php if ($totalPages > 1): 
                    $queryParams = http_build_query([
                        'filter' => $filter,
                        'search' => $search,
                        'price_from' => $priceFrom,
                        'price_to' => $priceTo,
                        'date_from' => $dateFrom,
                        'date_to' => $dateTo,
                        'city' => $city,
                        'per_page' => $perPage
                    ]);
                ?>
                <div style="background: white; margin: 0 30px 30px 30px; padding: 20px; border-radius: 12px; box-shadow: 0 5px 25px rgba(0,0,0,0.12);">
                    <nav>
                        <ul class="pagination justify-content-center mb-0">
                            <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?<?php echo $queryParams; ?>&page=<?php echo $page - 1; ?>">
                                    Назад
                                </a>
                            </li>
                            <?php endif; ?>
                            
                            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                            <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?<?php echo $queryParams; ?>&page=<?php echo $i; ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                            <?php endfor; ?>
                            
                            <?php if ($page < $totalPages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?<?php echo $queryParams; ?>&page=<?php echo $page + 1; ?>">
                                    Вперед
                                </a>
                            </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Форма для удаления -->
    <form id="deleteForm" method="POST" style="display: none;">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" id="deleteId">
        <input type="hidden" name="table" id="deleteTable">
    </form>

    <script src="/assets/vendor/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function deleteObject(id, table) {
        if (confirm('Вы уверены, что хотите удалить этот объект? Это действие необратимо!')) {
            document.getElementById('deleteId').value = id;
            document.getElementById('deleteTable').value = table;
            document.getElementById('deleteForm').submit();
        }
    }
    </script>
</body>
</html>
