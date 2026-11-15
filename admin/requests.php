<?php
require_once '../config/config.php';
require_once INCLUDES_PATH . 'db.php';
require_once INCLUDES_PATH . 'functions.php';
require_once INCLUDES_PATH . 'auth.php';

requireAuth();

$db = Database::getInstance();
$currentUser = getCurrentUser();

$success = '';
$error = '';

// Генерация CSRF токена
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Обработка действий
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = 'Ошибка безопасности';
    } else {
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
            case 'mark_read':
                $id = intval($_POST['id'] ?? 0);
                if ($id > 0) {
                    $db->execute(
                        "UPDATE contact_requests SET is_read = 1 WHERE id = ?",
                        [$id]
                    );
                    echo json_encode(['success' => true]);
                    exit;
                }
                break;
                
            case 'update_status':
                $id = intval($_POST['id'] ?? 0);
                $status = $_POST['status'] ?? 'open';
                $admin_notes = trim($_POST['admin_notes'] ?? '');
                
                if ($id > 0) {
                    $db->execute(
                        "UPDATE contact_requests SET status = ?, admin_notes = ?, is_read = 1 WHERE id = ?",
                        [$status, $admin_notes, $id]
                    );
                    $success = 'Статус заявки обновлен';
                }
                break;
                
            case 'archive':
                $id = intval($_POST['id'] ?? 0);
                if ($id > 0) {
                    $db->execute("UPDATE contact_requests SET status = 'archived' WHERE id = ?", [$id]);
                    $success = 'Заявка перемещена в архив';
                }
                break;
                
            case 'delete':
                $id = intval($_POST['id'] ?? 0);
                if ($id > 0) {
                    $db->execute("DELETE FROM contact_requests WHERE id = ?", [$id]);
                    $success = 'Заявка удалена';
                }
                break;
        }
    }
}

// Пагинация
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;

// Количество на странице с сохранением в сессию
if (isset($_GET['per_page'])) {
    $_SESSION['requests_per_page'] = intval($_GET['per_page']);
}
$perPage = $_SESSION['requests_per_page'] ?? 10;
$perPage = in_array($perPage, [10, 20, 50, 100]) ? $perPage : 10;

// Фильтрация
$status_filter = $_GET['status'] ?? 'open';
$search = trim($_GET['search'] ?? '');

$where = [];
$params = [];

// Фильтр по типу запроса - только заявки на участие
$where[] = "request_type = ?";
$params[] = 'participation';

if ($status_filter !== 'all') {
    $where[] = "status = ?";
    $params[] = $status_filter;
}

if ($search) {
    $where[] = "(name LIKE ? OR email LIKE ? OR phone LIKE ? OR subject LIKE ?)";
    $searchTerm = "%{$search}%";
    $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
}

$whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Подсчет общего количества
$totalCount = $db->fetchOne("SELECT COUNT(*) as count FROM contact_requests {$whereClause}", $params)['count'] ?? 0;
$totalPages = max(1,(int)ceil($totalCount / $perPage));
$page=min(max(1,(int)$page),$totalPages);
$offset=($page-1)*$perPage;
$offset = ($page - 1) * $perPage;

// Получение заявок с пагинацией и данными лота
$requests = $db->fetchAll("
    SELECT cr.*, 
           l.subject as lot_subject,
           l.description as lot_description,
           l.location as lot_location
    FROM contact_requests cr
    LEFT JOIN lots l ON cr.object_id = l.id
    {$whereClause}
    ORDER BY cr.created_at DESC
    LIMIT ? OFFSET ?
", array_merge($params, [$perPage, $offset]));

// Статистика (только для заявок на участие)
$stats = [
    'all' => $db->fetchOne("SELECT COUNT(*) as count FROM contact_requests WHERE request_type = 'participation'")['count'] ?? 0,
    'open' => $db->fetchOne("SELECT COUNT(*) as count FROM contact_requests WHERE status = 'open' AND request_type = 'participation'")['count'] ?? 0,
    'completed' => $db->fetchOne("SELECT COUNT(*) as count FROM contact_requests WHERE status = 'completed' AND request_type = 'participation'")['count'] ?? 0,
    'archived' => $db->fetchOne("SELECT COUNT(*) as count FROM contact_requests WHERE status = 'archived' AND request_type = 'participation'")['count'] ?? 0,
];

// Определение цвета статуса
function getStatusBadge($status) {
    $badges = [
        'open' => 'bg-warning text-dark',
        'completed' => 'bg-success',
        'archived' => 'bg-secondary',
        'cancelled' => 'bg-danger'
    ];
    return $badges[$status] ?? 'bg-info';
}

function getStatusText($status) {
    $texts = [
        'open' => 'Новая',
        'completed' => 'Обработана',
        'archived' => 'Архив',
        'cancelled' => 'Отменена'
    ];
    return $texts[$status] ?? $status;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Заявки - Админ панель</title>
    <link href="/assets/vendor/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="<?php echo url('assets/css/admin.css'); ?>">
    <link rel="icon" type="image/png" href="<?php echo url('favicon.php'); ?>">
    <link rel="icon" type="image/x-icon" href="<?php echo url('assets/images/favicon.ico'); ?>">
    
    <style>
        .requests-page {
            padding: 0;
            background: linear-gradient(135deg, #f5f7fa 0%, #e8f0f7 100%);
            min-height: calc(100vh - 60px);
        }
        
        .page-header {
            background: linear-gradient(135deg, #0d5268 0%, #267a9b 100%);
            padding: 25px 30px;
            color: white;
            box-shadow: 0 4px 15px rgba(13, 82, 104, 0.3);
        }
        
        .page-header h1 {
            margin: 0 0 5px 0;
            font-size: 24px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .page-header p {
            margin: 0;
            opacity: 0.9;
            font-size: 14px;
        }
        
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
        
        .filter-tabs {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        
        .filter-tab {
            padding: 10px 18px;
            border: 2px solid transparent;
            background: #f8f9fa;
            color: #495057;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            border-radius: 10px;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
            position: relative;
            overflow: hidden;
        }
        
        .filter-tab:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(13, 82, 104, 0.2);
            border-color: #0d5268;
        }
        
        .filter-tab.active {
            background: linear-gradient(135deg, #0d5268 0%, #267a9b 100%);
            color: white;
            border-color: #0d5268;
            box-shadow: 0 4px 15px rgba(13, 82, 104, 0.3);
        }
        
        .filter-tab .count {
            background: rgba(255,255,255,0.25);
            padding: 3px 9px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 700;
        }
        
        .filter-tab.active .count {
            background: rgba(255,255,255,0.3);
        }
        
        .toolbar-right {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .per-page-select {
            padding: 5px 10px;
            border: 1px solid #cfd9de;
            border-radius: 6px;
            font-size: 13px;
            background: white;
        }
        
        .requests-container {
            background: white;
            margin: 0;
            border-radius: 0;
            box-shadow: none;
            overflow: hidden;
            border: none;
        }
        
        .request-row {
            border-bottom: 2px solid #e8ecef;
            padding: 12px 25px;
            display: grid;
            grid-template-columns: 12px 1fr 200px 130px;
            gap: 20px;
            align-items: center;
            transition: all 0.3s;
            cursor: pointer;
            position: relative;
            background: white;
            margin: 0;
            min-height: 60px;
        }
        
        .request-row:nth-child(even) {
            background: #fafbfc;
        }
        
        .request-row:last-child {
            border-bottom: none;
        }
        
        .request-row:hover {
            background: linear-gradient(90deg, #f0f7ff 0%, #ffffff 100%);
            transform: translateX(3px);
            box-shadow: 0 3px 15px rgba(13, 82, 104, 0.1);
            border-left: 5px solid #0d5268;
        }
        
        .request-row.status-open {
            background: linear-gradient(90deg, #e3f2fd 0%, #f0f9ff 100%);
            border-left: 5px solid #1976d2;
            box-shadow: inset 0 0 0 1px rgba(25, 118, 210, 0.15);
        }
        
        .request-row.status-open:hover {
            background: linear-gradient(90deg, #bbdefb 0%, #e3f2fd 100%);
            border-left: 5px solid #0d47a1;
            box-shadow: 0 4px 20px rgba(25, 118, 210, 0.25);
        }
        
        .request-row.status-completed {
            background: linear-gradient(90deg, #e8f5e9 0%, #f1f8f4 100%);
            border-left: 5px solid #388e3c;
            box-shadow: inset 0 0 0 1px rgba(56, 142, 60, 0.15);
        }
        
        .request-row.status-completed:hover {
            background: linear-gradient(90deg, #c8e6c9 0%, #e8f5e9 100%);
            border-left: 5px solid #2e7d32;
            box-shadow: 0 4px 20px rgba(56, 142, 60, 0.25);
        }
        
        .request-row.status-cancelled {
            background: linear-gradient(90deg, #ffebee 0%, #ffcdd2 100%);
            border-left: 5px solid #d32f2f;
            box-shadow: inset 0 0 0 1px rgba(211, 47, 47, 0.15);
        }
        
        .request-row.status-cancelled:hover {
            background: linear-gradient(90deg, #ef9a9a 0%, #ffcdd2 100%);
            border-left: 5px solid #c62828;
            box-shadow: 0 4px 20px rgba(211, 47, 47, 0.25);
        }
        
        .request-row.status-archived {
            background: linear-gradient(90deg, #f5f5f5 0%, #fafafa 100%);
            border-left: 5px solid #757575;
            box-shadow: inset 0 0 0 1px rgba(117, 117, 117, 0.15);
            opacity: 0.85;
        }
        
        .request-row.status-archived:hover {
            background: linear-gradient(90deg, #eeeeee 0%, #f5f5f5 100%);
            border-left: 5px solid #616161;
            box-shadow: 0 4px 20px rgba(117, 117, 117, 0.2);
            opacity: 1;
        }
        
        .request-status-icon {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            margin-top: 6px;
            flex-shrink: 0;
            border: 2px solid white;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        }
        
        .request-status-icon.open { 
            background: #1976d2;
            box-shadow: 0 2px 8px rgba(25, 118, 210, 0.4);
        }
        .request-status-icon.completed { 
            background: #388e3c;
            box-shadow: 0 2px 8px rgba(56, 142, 60, 0.4);
        }
        .request-status-icon.archived { 
            background: #757575;
            box-shadow: 0 2px 8px rgba(117, 117, 117, 0.3);
        }
        .request-status-icon.cancelled { 
            background: #d32f2f;
            box-shadow: 0 2px 8px rgba(211, 47, 47, 0.4);
        }
        
        .request-content {
            min-width: 0;
        }
        
        .request-header-line {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 6px;
        }
        
        .request-from {
            font-weight: 700;
            color: #1a1a1a;
            font-size: 14px;
        }
        
        .request-email {
            color: #666;
            font-size: 12px;
            background: #f0f2f5;
            padding: 2px 6px;
            border-radius: 4px;
        }
        
        .request-subject {
            color: #0d5268;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 4px;
            line-height: 1.3;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        
        .request-preview {
            color: #666;
            font-size: 12px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            line-height: 1.4;
        }
        
        .request-meta {
            display: flex;
            flex-direction: column;
            gap: 4px;
            font-size: 11px;
            color: #666;
            justify-content: center;
        }
        
        .request-meta-item {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            white-space: nowrap;
            font-size: 10px;
            padding: 3px 8px;
            border-radius: 6px;
            border: 1px solid #e0e0e0;
            background: white;
            min-height: 20px;
            line-height: normal;
        }
        
        .request-meta-item i {
            color: #0d5268;
            font-size: 10px;
            width: 12px;
        }
        
        .request-meta-item strong {
            font-size: 10px;
            font-weight: 600;
        }
        
        .request-actions {
            display: flex;
            flex-direction: row;
            gap: 6px;
            opacity: 1;
            transition: all 0.3s;
            justify-content: center;
            align-items: center;
        }
        
        .btn-icon {
            width: 36px;
            height: 36px;
            border: 2px solid #e1e8ed;
            border-radius: 8px;
            background: white;
            color: #536471;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
            font-size: 13px;
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.8; transform: scale(1.05); }
        }
        
        /* Единые стили для бейджей статусов */
        .status-badge {
            padding: 3px 8px !important;
            border-radius: 6px !important;
            font-size: 10px !important;
            font-weight: 600 !important;
            border: 1px solid !important;
            display: inline-block !important;
            line-height: 1.2 !important;
            margin-left: 8px !important;
            white-space: nowrap !important;
        }
        
        /* Статусы заявок */
        .status-badge.open {
            background: #fff3e0;
            color: #e65100;
            border-color: #ffb74d;
        }
        
        .status-badge.completed {
            background: #e8f5e9;
            color: #2e7d32;
            border-color: #81c784;
        }
        
        .status-badge.archived {
            background: #f5f5f5;
            color: #616161;
            border-color: #bdbdbd;
        }
        
        .status-badge.cancelled {
            background: #ffebee;
            color: #c62828;
            border-color: #ef9a9a;
        }
        
        /* Статусы отзывов */
        .status-badge.pending {
            background: #fff3e0;
            color: #e65100;
            border-color: #ffb74d;
        }
        
        .status-badge.approved {
            background: #e8f5e9;
            color: #2e7d32;
            border-color: #81c784;
        }
        
        .status-badge.rejected {
            background: #ffebee;
            color: #c62828;
            border-color: #ef9a9a;
        }
        
        /* Бейдж "НОВОЕ" */
        .status-badge.new {
            background: #f44336;
            color: white;
            border-color: #d32f2f;
        }
        
        .btn-icon:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(13, 82, 104, 0.2);
            border-color: #0d5268;
            color: #0d5268;
        }
        
        .btn-icon.btn-edit:hover {
            border-color: #2196f3;
            color: #2196f3;
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
        }
        
        .btn-icon.btn-archive:hover {
            border-color: #ff9800;
            color: #ff9800;
            background: linear-gradient(135deg, #fff3e0 0%, #ffe0b2 100%);
        }
        
        .btn-icon.btn-delete:hover {
            border-color: #f44336;
            color: #f44336;
            background: linear-gradient(135deg, #ffebee 0%, #ffcdd2 100%);
        }
        
        .empty-state {
            text-align: center;
            padding: 80px 20px;
            color: #8899a6;
        }
        
        .empty-state i {
            font-size: 80px;
            margin-bottom: 20px;
            opacity: 0.3;
        }
        
        .empty-state h4 {
            margin-bottom: 10px;
            color: #536471;
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.6);
            z-index: 10000;
            align-items: center;
            justify-content: center;
        }
        
        .modal-dialog {
            max-width: 700px;
            width: 90%;
        }
        
        .modal-content {
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
        }
        
        .modal-header {
            padding: 20px 25px;
            border-bottom: 2px solid #e8ecef;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-header h3 {
            margin: 0;
            font-size: 20px;
            color: #0d5268;
        }
        
        .modal-body {
            padding: 25px;
            max-height: 70vh;
            overflow-y: auto;
        }
        
        .modal-footer {
            padding: 15px 25px;
            border-top: 2px solid #e8ecef;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }
        
        .close-modal {
            background: none;
            border: none;
            font-size: 24px;
            color: #8899a6;
            cursor: pointer;
            padding: 0;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: all 0.3s;
        }
        
        .close-modal:hover {
            background: #f7f9f9;
            color: #536471;
        }
        
        .info-row {
            display: flex;
            padding: 12px 0;
            border-bottom: 1px solid #e8ecef;
        }
        
        .info-row:last-child {
            border-bottom: none;
        }
        
        .info-row strong {
            min-width: 180px;
            color: #536471;
        }
        
        .object-badge {
            background: #e3f2fd;
            color: #1976d2;
            padding: 3px 8px;
            border-radius: 6px;
            font-size: 10px;
            margin-left: 8px;
            font-weight: 600;
            border: 1px solid #90caf9;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            white-space: nowrap;
        }
        
        .object-badge i {
            font-size: 9px;
        }
    </style>
</head>
<body class="admin-body">
    <div class="admin-wrapper">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="admin-content requests-page">
            <div class="page-header">
                <h1><i class="fas fa-clipboard-list"></i> Заявки на участие в торгах</h1>
                <p>Управление заявками от пользователей на участие в торгах земельных участков</p>
            </div>

            
            <?php if ($success): ?>
                <div style="margin: 20px 30px;">
                    <div class="alert alert-success alert-dismissible fade show">
                        <?php echo htmlspecialchars($success); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div style="margin: 20px 30px;">
                    <div class="alert alert-danger alert-dismissible fade show">
                        <?php echo htmlspecialchars($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Toolbar с фильтрами -->
            <div class="toolbar">
                <div class="filter-tabs">
                    <a href="?status=all&per_page=<?php echo $perPage; ?>" class="filter-tab <?php echo $status_filter === 'all' ? 'active' : ''; ?>">
                        <span>Все</span>
                        <span class="count"><?php echo $stats['all']; ?></span>
                    </a>
                    <a href="?status=open&per_page=<?php echo $perPage; ?>" class="filter-tab <?php echo $status_filter === 'open' ? 'active' : ''; ?>">
                        <span>Открытые</span>
                        <span class="count"><?php echo $stats['open']; ?></span>
                    </a>
                    <a href="?status=completed&per_page=<?php echo $perPage; ?>" class="filter-tab <?php echo $status_filter === 'completed' ? 'active' : ''; ?>">
                        <span>Завершенные</span>
                        <span class="count"><?php echo $stats['completed']; ?></span>
                    </a>
                    <a href="?status=archived&per_page=<?php echo $perPage; ?>" class="filter-tab <?php echo $status_filter === 'archived' ? 'active' : ''; ?>">
                        <span>Архив</span>
                        <span class="count"><?php echo $stats['archived']; ?></span>
                    </a>
                </div>
                <div class="toolbar-right">
                    <label style="font-size: 13px; color: #666; white-space: nowrap;"><i class="fas fa-list"></i> Показать:</label>
                    <select class="per-page-select" onchange="location.href='?status=<?php echo $status_filter; ?>&per_page=' + this.value + '<?php echo $search ? '&search=' . urlencode($search) : ''; ?>'">
                        <option value="10" <?php echo $perPage === 10 ? 'selected' : ''; ?>>10</option>
                        <option value="20" <?php echo $perPage === 20 ? 'selected' : ''; ?>>20</option>
                        <option value="50" <?php echo $perPage === 50 ? 'selected' : ''; ?>>50</option>
                        <option value="100" <?php echo $perPage === 100 ? 'selected' : ''; ?>>100</option>
                    </select>
                </div>
            </div>

            <!-- Список заявок -->
            <div class="card dashboard-card">
                <div class="card-body p-0">
                    <div class="requests-container">
                <?php if (empty($requests)): ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <h4>Нет заявок</h4>
                        <p>В этой категории пока нет заявок</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($requests as $req): ?>
                        <div class="request-row status-<?php echo $req['status']; ?>" onclick="viewRequest(<?php echo $req['id']; ?>)">
                            <!-- Колонка 1: Индикатор статуса -->
                            <div class="request-status-icon <?php echo $req['status']; ?>"></div>
                            
                            <!-- Колонка 2: Основной контент -->
                            <div class="request-content">
                                <div class="request-header-line">
                                    <span class="request-from"><?php echo sanitize($req['name']); ?></span>
                                    <span class="request-email">&lt;<?php echo sanitize($req['email']); ?>&gt;</span>
                                    <?php if ($req['object_id']): ?>
                                        <span class="object-badge">
                                            <i class="fas fa-gavel"></i> Лот #<?php echo $req['object_id']; ?>
                                        </span>
                                    <?php endif; ?>
                                    <?php if ($req['status'] === 'open'): ?>
                                        <span class="status-badge open">Открытые</span>
                                    <?php elseif ($req['status'] === 'completed'): ?>
                                        <span class="status-badge completed">Завершенные</span>
                                    <?php elseif ($req['status'] === 'archived'): ?>
                                        <span class="status-badge archived">Архив</span>
                                    <?php endif; ?>
                                    <?php if (!$req['is_read']): ?>
                                        <span class="status-badge new new-badge">НОВОЕ</span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="request-subject">
                                    <?php 
                                    if (!empty($req['lot_subject'])) {
                                        echo sanitize($req['lot_subject']);
                                    } else if (!empty($req['object_title'])) {
                                        echo sanitize($req['object_title']);
                                    } else {
                                        echo sanitize($req['subject']);
                                    }
                                    ?>
                                </div>
                                
                                <div class="request-preview">
                                    <?php echo mb_substr(sanitize($req['message']), 0, 100); ?>...
                                </div>
                            </div>
                            
                            <!-- Колонка 3: Мета-информация -->
                            <div class="request-meta">
                                <div class="request-meta-item">
                                    <i class="fas fa-calendar-plus"></i> 
                                    <strong>Создана:</strong>
                                    <?php echo date('d.m.Y H:i', strtotime($req['created_at'])); ?>
                                </div>
                                <div class="request-meta-item">
                                    <i class="fas fa-phone"></i>
                                    <strong>Телефон:</strong>
                                    <?php echo sanitize($req['phone']); ?>
                                </div>
                            </div>
                            
                            <!-- Колонка 4: Действия -->
                            <div class="request-actions">
                                <button class="btn-icon btn-edit" onclick="event.stopPropagation(); openModal(<?php echo $req['id']; ?>)" title="Редактировать">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn-icon btn-delete" onclick="event.stopPropagation(); deleteRequest(<?php echo $req['id']; ?>)" title="Удалить">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Пагинация -->
            <?php if ($totalPages > 1): ?>
            <div style="background: white; margin: 0 30px 30px 30px; padding: 20px; border-radius: 12px; box-shadow: 0 5px 25px rgba(0,0,0,0.12);">
                <nav>
                    <ul class="pagination justify-content-center mb-0">
                                <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>&status=<?php echo $status_filter; ?>&per_page=<?php echo $perPage; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>">
                                        <i class="fas fa-chevron-left"></i> Назад
                                    </a>
                                </li>
                                <?php endif; ?>
                                
                                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                    <?php if ($i == 1 || $i == $totalPages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?>&status=<?php echo $status_filter; ?>&per_page=<?php echo $perPage; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>">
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
                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>&status=<?php echo $status_filter; ?>&per_page=<?php echo $perPage; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>">
                                        Вперед <i class="fas fa-chevron-right"></i>
                                    </a>
                                </li>
                                <?php endif; ?>
                    </ul>
                </nav>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <!-- Модальное окно просмотра заявки -->
    <div class="modal fade" id="viewRequestModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="id" id="view_id">
                    
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-file-alt"></i> Заявка #<span id="view_request_id"></span></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">ФИО</label>
                                <p id="view_name"></p>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Дата заявки</label>
                                <p id="view_date"></p>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Email</label>
                                <p id="view_email"></p>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Телефон</label>
                                <p id="view_phone"></p>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">Объект</label>
                            <div id="view_object_block" class="border p-3 bg-light rounded">
                                <p id="view_object" class="mb-2" style="white-space: pre-wrap; word-wrap: break-word;"></p>
                                <a id="view_object_link" href="#" target="_blank" class="btn btn-sm btn-primary" style="display:none;">
                                    <i class="fas fa-external-link-alt"></i> Открыть объект в новой вкладке
                                </a>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">Сообщение</label>
                            <p id="view_message" class="border p-2 bg-light"></p>
                        </div>
                        
                        <hr>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">IP адрес</label>
                                <p id="view_ip"></p>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Реферер</label>
                                <p id="view_referrer" class="small"></p>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Статус</label>
                            <select class="form-select" name="status" id="view_status">
                                <option value="open">Новая</option>
                                <option value="completed">Обработана</option>
                                <option value="archived">Архив</option>
                                <option value="cancelled">Отменена</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Заметки администратора</label>
                            <textarea class="form-control" name="admin_notes" id="view_admin_notes" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Закрыть</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Сохранить
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Форма удаления -->
    <form id="deleteForm" method="POST" style="display: none;">
        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" id="delete_id">
    </form>

    <script src="/assets/vendor/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function escapeText(value){return String(value??'').replace(/[&<>"']/g,char=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));}

    const requests = <?php echo json_encode($requests,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?>;
    
    function viewRequest(id) {
        const req = requests.find(r => r.id == id);
        if (!req) return;
        document.getElementById('view_id').value = req.id;
        document.getElementById('view_request_id').textContent = req.id;
        document.getElementById('view_name').textContent = req.name;
        document.getElementById('view_email').textContent = req.email;
        document.getElementById('view_phone').textContent = req.phone;
        
        // Отображение объекта с ссылкой (полный текст)
        const objectLink = document.getElementById('view_object_link');
        if (req.lot_subject || req.object_title) {
            let objectText = '<strong class="text-primary">Лот #' + req.object_id + '</strong><br>';
            if (req.lot_subject) {
                objectText += escapeText(req.lot_subject);
                if (req.lot_location) {
                    objectText += '<br><span class="text-muted">' + escapeText(req.lot_location) + '</span>';
                }
            } else {
                objectText += escapeText(req.object_title);
            }
            document.getElementById('view_object').innerHTML = objectText;
            if (req.object_id) {
                objectLink.href = '<?php echo url("object.php?id="); ?>' + req.object_id;
                objectLink.style.display = 'inline-block';
            } else {
                objectLink.style.display = 'none';
            }
        } else {
            document.getElementById('view_object').textContent = '—';
            objectLink.style.display = 'none';
        }
        
        document.getElementById('view_message').textContent = req.message || 'Нет сообщения';
        document.getElementById('view_date').textContent = req.created_at;
        document.getElementById('view_ip').textContent = req.ip_address || 'Не определен';
        document.getElementById('view_referrer').textContent = req.referrer || 'Прямой переход';
        document.getElementById('view_status').value = req.status;
        document.getElementById('view_admin_notes').value = req.admin_notes || '';
        
        // Помечаем как прочитанное
        if (req.is_read == 0) {
            markAsRead(id);
        }
        
        new bootstrap.Modal(document.getElementById('viewRequestModal')).show();
    }
    
    function markAsRead(id) {
        fetch('', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=mark_read&id=' + id + '&csrf_token=<?php echo $_SESSION['csrf_token']; ?>'
        }).then(response => response.json())
          .then(data => {
              if (data.success) {
                  // Удаляем бейдж "НОВОЕ" из DOM
                  const row = document.querySelector(`.request-row[onclick*="${id}"]`);
                  if (row) {
                      const badge = row.querySelector('.new-badge');
                      if (badge) badge.remove();
                  }
                  // Обновляем счетчик в сайдбаре
                  const requestsLink = document.querySelector('a[href*="requests.php"]');
                  if (requestsLink) {
                      const sidebarBadge = requestsLink.querySelector('.badge');
                      if (sidebarBadge) {
                          let count = parseInt(sidebarBadge.textContent) - 1;
                          if (count > 0) {
                              sidebarBadge.textContent = count;
                          } else {
                              sidebarBadge.remove();
                          }
                      }
                  }
              }
          });
    }
    
    function openModal(id) {
        viewRequest(id);
    }
    
    function deleteRequest(id) {
        if (confirm('Вы уверены, что хотите удалить эту заявку?')) {
            document.getElementById('delete_id').value = id;
            document.getElementById('deleteForm').submit();
        }
    }
    </script>
</body>
</html>
