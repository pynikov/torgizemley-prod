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

// Обработка действий
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = 'Ошибка безопасности';
    } else {
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
            case 'update_status':
                $id = intval($_POST['id'] ?? 0);
                $status = $_POST['status'] ?? 'new';
                $admin_notes = trim($_POST['admin_notes'] ?? '');
                
                if ($id > 0) {
                    $db->execute(
                        "UPDATE contact_requests SET status = ?, admin_notes = ? WHERE id = ?",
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
                
            case 'mark_read':
                $id = intval($_POST['id'] ?? 0);
                if ($id > 0) {
                    $db->execute("UPDATE contact_requests SET is_read = 1 WHERE id = ?", [$id]);
                    echo json_encode(['success' => true]);
                    exit;
                }
                break;
        }
    }
}

// Генерация CSRF токена
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Фильтры - по умолчанию показываем только открытые
$status_filter = $_GET['status'] ?? 'open';
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;

// Количество на странице с сохранением в сессию
if (isset($_GET['per_page'])) {
    $_SESSION['messages_per_page'] = intval($_GET['per_page']);
}
$per_page = $_SESSION['messages_per_page'] ?? 20;
$per_page = in_array($per_page, [10, 20, 50, 100]) ? $per_page : 20;
$offset = ($page - 1) * $per_page;

// Формируем WHERE условие
$where_conditions = [];
$params = [];

// Фильтр по типу запроса - только сообщения из формы обратной связи
$where_conditions[] = "request_type = ?";
$params[] = 'contact';

if ($status_filter !== 'all') {
    $where_conditions[] = "status = ?";
    $params[] = $status_filter;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Получаем общее количество
$count_query = "SELECT COUNT(*) as count FROM contact_requests $where_clause";
$total = $db->fetchOne($count_query, $params)['count'];
$total_pages = max(1,(int)ceil($total / $per_page));
$page=min(max(1,(int)$page),$total_pages);
$offset=($page-1)*$per_page;

// Получаем сообщения
$params[] = $per_page;
$params[] = $offset;
$messages = $db->fetchAll(
    "SELECT * FROM contact_requests $where_clause ORDER BY created_at DESC LIMIT ? OFFSET ?",
    $params
);

// Подсчет по статусам (только для сообщений из формы обратной связи)
$stats = [
    'open' => $db->fetchOne("SELECT COUNT(*) as count FROM contact_requests WHERE status = 'open' AND request_type = 'contact'")['count'],
    'completed' => $db->fetchOne("SELECT COUNT(*) as count FROM contact_requests WHERE status = 'completed' AND request_type = 'contact'")['count'],
    'archived' => $db->fetchOne("SELECT COUNT(*) as count FROM contact_requests WHERE status = 'archived' AND request_type = 'contact'")['count'],
    'cancelled' => $db->fetchOne("SELECT COUNT(*) as count FROM contact_requests WHERE status = 'cancelled' AND request_type = 'contact'")['count'],
    'all' => $db->fetchOne("SELECT COUNT(*) as count FROM contact_requests WHERE request_type = 'contact'")['count'],
];

$pageTitle = 'Управление сообщениями';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - Админ-панель</title>
    
    <link href="/assets/vendor/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="<?php echo asset('css/admin.css'); ?>">
    <link rel="icon" type="image/png" href="<?php echo url('favicon.php'); ?>">
    <link rel="icon" type="image/x-icon" href="<?php echo asset('images/favicon.ico'); ?>">
    
    <style>
        .messages-page {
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
        
        .filter-tab::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, #0d5268 0%, #267a9b 100%);
            opacity: 0;
            transition: opacity 0.3s;
            z-index: 0;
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
        
        .filter-tab span {
            position: relative;
            z-index: 1;
        }
        
        .filter-tab i {
            font-size: 13px;
            margin-right: 6px;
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
        
        .messages-container {
            background: white;
            margin: 0;
            border-radius: 0;
            box-shadow: none;
            overflow: hidden;
            border: none;
        }
        
        .message-row {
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
        
        .message-row:nth-child(even) {
            background: #fafbfc;
        }
        
        .message-row:last-child {
            border-bottom: none;
        }
        
        .message-row::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            width: 5px;
            height: 100%;
            background: transparent;
            transition: all 0.3s;
        }
        
        .message-row:hover {
            background: linear-gradient(90deg, #f0f7ff 0%, #ffffff 100%);
            transform: translateX(3px);
            box-shadow: 0 3px 15px rgba(13, 82, 104, 0.1);
            border-left: 5px solid #0d5268;
        }
        
        .message-row:hover::before {
            background: linear-gradient(180deg, #0d5268 0%, #267a9b 100%);
            width: 5px;
        }
        
        /* Открытые заявки - синий */
        .message-row.status-open {
            background: linear-gradient(90deg, #e3f2fd 0%, #f0f9ff 100%);
            border-left: 5px solid #1976d2;
            box-shadow: inset 0 0 0 1px rgba(25, 118, 210, 0.15);
        }
        
        .message-row.status-open::before {
            background: #1976d2;
            width: 5px;
        }
        
        .message-row.status-open:hover {
            background: linear-gradient(90deg, #bbdefb 0%, #e3f2fd 100%);
            border-left: 5px solid #0d47a1;
            box-shadow: 0 4px 20px rgba(25, 118, 210, 0.25), inset 0 0 0 1px rgba(25, 118, 210, 0.2);
        }
        
        /* Отмененные - красный */
        .message-row.status-cancelled {
            background: linear-gradient(90deg, #ffebee 0%, #ffcdd2 100%);
            border-left: 5px solid #d32f2f;
            box-shadow: inset 0 0 0 1px rgba(211, 47, 47, 0.15);
        }
        
        .message-row.status-cancelled::before {
            background: #d32f2f;
            width: 5px;
        }
        
        .message-row.status-cancelled:hover {
            background: linear-gradient(90deg, #ef9a9a 0%, #ffcdd2 100%);
            border-left: 5px solid #c62828;
            box-shadow: 0 4px 20px rgba(211, 47, 47, 0.25), inset 0 0 0 1px rgba(211, 47, 47, 0.2);
        }
        
        /* Завершенные - зеленый */
        .message-row.status-completed {
            background: linear-gradient(90deg, #e8f5e9 0%, #f1f8f4 100%);
            border-left: 5px solid #388e3c;
            box-shadow: inset 0 0 0 1px rgba(56, 142, 60, 0.15);
        }
        
        .message-row.status-completed::before {
            background: #388e3c;
            width: 5px;
        }
        
        .message-row.status-completed:hover {
            background: linear-gradient(90deg, #c8e6c9 0%, #e8f5e9 100%);
            border-left: 5px solid #2e7d32;
            box-shadow: 0 4px 20px rgba(56, 142, 60, 0.25), inset 0 0 0 1px rgba(56, 142, 60, 0.2);
        }
        
        /* Архив - серый */
        .message-row.status-archived {
            background: linear-gradient(90deg, #f5f5f5 0%, #fafafa 100%);
            border-left: 5px solid #757575;
            box-shadow: inset 0 0 0 1px rgba(117, 117, 117, 0.15);
            opacity: 0.85;
        }
        
        .message-row.status-archived::before {
            background: #757575;
            width: 5px;
        }
        
        .message-row.status-archived:hover {
            background: linear-gradient(90deg, #eeeeee 0%, #f5f5f5 100%);
            border-left: 5px solid #616161;
            box-shadow: 0 4px 20px rgba(117, 117, 117, 0.2), inset 0 0 0 1px rgba(117, 117, 117, 0.2);
            opacity: 1;
        }
        
        .message-checkbox {
            margin-top: 2px;
        }
        
        .message-status-icon {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            margin-top: 6px;
            flex-shrink: 0;
            border: 2px solid white;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        }
        
        .message-status-icon.open { 
            background: #1976d2;
            box-shadow: 0 2px 8px rgba(25, 118, 210, 0.4);
        }
        .message-status-icon.completed { 
            background: #388e3c;
            box-shadow: 0 2px 8px rgba(56, 142, 60, 0.4);
        }
        .message-status-icon.archived { 
            background: #757575;
            box-shadow: 0 2px 8px rgba(117, 117, 117, 0.3);
        }
        .message-status-icon.cancelled { 
            background: #d32f2f;
            box-shadow: 0 2px 8px rgba(211, 47, 47, 0.4);
        }
        
        .message-content {
            min-width: 0;
        }
        
        .message-header-line {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 6px;
        }
        
        .message-from {
            font-weight: 700;
            color: #1a1a1a;
            font-size: 14px;
        }
        
        .message-email {
            color: #666;
            font-size: 12px;
            background: #f0f2f5;
            padding: 2px 6px;
            border-radius: 4px;
        }
        
        .message-subject {
            color: #0d5268;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 4px;
            line-height: 1.3;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        
        .message-preview {
            color: #666;
            font-size: 12px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            line-height: 1.4;
        }
        
        .message-meta {
            display: flex;
            flex-direction: column;
            gap: 4px;
            font-size: 11px;
            color: #666;
            justify-content: center;
        }
        
        .message-meta-item {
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
        
        .message-meta-item i {
            color: #0d5268;
            font-size: 10px;
            width: 12px;
        }
        
        .message-meta-item strong {
            font-size: 10px;
            font-weight: 600;
        }
        
        .message-actions {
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
        
        .btn-icon::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(13, 82, 104, 0.1);
            transform: translate(-50%, -50%);
            transition: width 0.3s, height 0.3s;
        }
        
        .btn-icon:hover::before {
            width: 100%;
            height: 100%;
        }
        
        .btn-icon i {
            position: relative;
            z-index: 1;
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
        

        
        .pagination-bar {
            background: white;
            padding: 20px 30px;
            margin: 0 30px 30px 30px;
            border-radius: 12px;
            box-shadow: 0 3px 20px rgba(0,0,0,0.08);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .pagination-info {
            font-size: 14px;
            color: #536471;
            font-weight: 500;
        }
        
        .pagination-controls {
            display: flex;
            gap: 8px;
        }
        
        .page-btn {
            padding: 10px 16px;
            border: 2px solid #e1e8ed;
            border-radius: 10px;
            background: white;
            color: #536471;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
            min-width: 42px;
            text-align: center;
        }
        
        .page-btn:hover {
            background: #f8f9fa;
            border-color: #0d5268;
            color: #0d5268;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(13, 82, 104, 0.15);
        }
        
        .page-btn.active {
            background: linear-gradient(135deg, #0d5268 0%, #267a9b 100%);
            color: white;
            border-color: #0d5268;
            box-shadow: 0 4px 15px rgba(13, 82, 104, 0.3);
        }
        
        .page-btn:disabled {
            opacity: 0.4;
            cursor: not-allowed;
            transform: none !important;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #8899a6;
        }
        
        .empty-state i {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.5;
        }
        
        .unread-badge i {
            font-size: 6px;
            margin-right: 4px;
        }
        
        @keyframes blink {
            0%, 49% { opacity: 1; }
            50%, 100% { opacity: 0.3; }
        }
        
        .callback-indicator {
            background: #fff3cd;
            color: #856404;
            padding: 3px 8px;
            border-radius: 6px;
            font-size: 10px;
            margin-left: 8px;
            font-weight: 600;
            border: 1px solid #ffd54f;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            white-space: nowrap;
        }
        
        .callback-indicator i {
            color: #f57c00;
        }
        
        .countdown-timer {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 8px;
            border-radius: 6px;
            font-size: 10px;
            font-weight: 600;
            white-space: nowrap;
            border: 1px solid;
            min-height: 20px;
            line-height: normal;
        }
        
        .countdown-timer.urgent {
            background: #ffebee;
            color: #c62828;
            border-color: #ef5350;
        }
        
        .countdown-timer.soon {
            background: #fff3e0;
            color: #e65100;
            border-color: #ff9800;
        }
        
        .countdown-timer.normal {
            background: #e8f5e9;
            color: #2e7d32;
            border-color: #66bb6a;
        }
        
        .countdown-timer.overdue {
            background: #ffebee;
            color: #c62828;
            border-color: #ef5350;
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.8; transform: scale(1.05); }
        }
        
        @keyframes blink {
            0%, 50%, 100% { opacity: 1; }
            25%, 75% { opacity: 0.7; }
        }
        
        /* Единые стили для бейджей статусов */
        .status-badge {
            padding: 3px 8px !important;
            border-radius: 6px !important;
            font-size: 10px !important;
            font-weight: 600 !important;
            border: 1px solid !important;
            display: inline-flex !important;
            align-items: center !important;
            line-height: normal !important;
            margin-left: 0 !important;
            white-space: nowrap !important;
            min-height: 20px !important;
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
        
        .countdown-timer i {
            font-size: 12px;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.4);
        }
        
        .modal-dialog {
            max-width: 600px;
            margin: 50px auto;
        }
        
        .modal-content {
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }
        
        .modal-header {
            padding: 20px;
            border-bottom: 1px solid #e1e8ed;
        }
        
        .modal-header h3 {
            margin: 0;
            font-size: 18px;
            font-weight: 600;
        }
        
        .modal-body {
            padding: 20px;
            max-height: 70vh;
            overflow-y: auto;
        }
        
        .modal-footer {
            padding: 15px 20px;
            border-top: 1px solid #e1e8ed;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 6px;
            font-weight: 500;
            font-size: 13px;
            color: #0f1419;
        }
        
        .form-control {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #cfd9de;
            border-radius: 6px;
            font-size: 14px;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #0d5268;
        }
        
        .info-row {
            display: flex;
            gap: 10px;
            padding: 10px;
            background: #f7f9f9;
            border-radius: 6px;
            margin-bottom: 15px;
            font-size: 13px;
        }
        
        .info-row strong {
            min-width: 100px;
        }
        
        .btn-primary {
            background: #0d5268;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
        }
        
        .btn-primary:hover {
            background: #0a3f51;
        }
        
        .btn-secondary {
            background: white;
            color: #536471;
            border: 1px solid #cfd9de;
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
        }
        
        .btn-secondary:hover {
            background: #f7f9f9;
        }
    </style>
</head>
<body class="admin-page">
    <div class="admin-wrapper">
        <?php include 'includes/sidebar.php'; ?>
        
        <div class="admin-content">
            <div class="messages-page">
                <?php if ($success): ?>
                    <div class="alert alert-success m-3">
                        <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger m-3">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <!-- Page Header -->
                <div class="page-header">
                    <h1><i class="fas fa-inbox"></i> Входящие сообщения</h1>
                    <p>Управление заявками с формы обратной связи</p>
                </div>
                
                <!-- Toolbar with filters -->
                <div class="toolbar">
                    <div class="filter-tabs">
                        <a href="?status=all&per_page=<?php echo $per_page; ?>" 
                           class="filter-tab <?php echo $status_filter === 'all' ? 'active' : ''; ?>">
                            <span><i class="fas fa-list"></i> Все</span> <span class="count"><?php echo $stats['all']; ?></span>
                        </a>
                        <a href="?status=open&per_page=<?php echo $per_page; ?>" 
                           class="filter-tab <?php echo $status_filter === 'open' ? 'active' : ''; ?>">
                            <span><i class="fas fa-folder-open"></i> Открытые</span> <span class="count"><?php echo $stats['open']; ?></span>
                        </a>
                        <a href="?status=completed&per_page=<?php echo $per_page; ?>" 
                           class="filter-tab <?php echo $status_filter === 'completed' ? 'active' : ''; ?>">
                            <span><i class="fas fa-check-circle"></i> Завершенные</span> <span class="count"><?php echo $stats['completed']; ?></span>
                        </a>
                        <a href="?status=archived&per_page=<?php echo $per_page; ?>" 
                           class="filter-tab <?php echo $status_filter === 'archived' ? 'active' : ''; ?>">
                            <span><i class="fas fa-archive"></i> Архив</span> <span class="count"><?php echo $stats['archived']; ?></span>
                        </a>
                        <a href="?status=cancelled&per_page=<?php echo $per_page; ?>" 
                           class="filter-tab <?php echo $status_filter === 'cancelled' ? 'active' : ''; ?>">
                            <span><i class="fas fa-times-circle"></i> Отменена</span> <span class="count"><?php echo $stats['cancelled']; ?></span>
                        </a>
                    </div>
                    
                    <div class="toolbar-right">
                        <select class="per-page-select" onchange="window.location.href='?status=<?php echo $status_filter; ?>&per_page=' + this.value">
                            <option value="10" <?php echo $per_page == 10 ? 'selected' : ''; ?>>10</option>
                            <option value="20" <?php echo $per_page == 20 ? 'selected' : ''; ?>>20</option>
                            <option value="50" <?php echo $per_page == 50 ? 'selected' : ''; ?>>50</option>
                            <option value="100" <?php echo $per_page == 100 ? 'selected' : ''; ?>>100</option>
                        </select>
                    </div>
                </div>
                
                <!-- Messages List -->
                <div class="card dashboard-card">
                    <div class="card-body p-0">
                        <div class="messages-container">
                    <?php if (empty($messages)): ?>
                        <div class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <h4>Нет сообщений</h4>
                            <p>В этой категории пока нет заявок</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($messages as $msg): ?>
                            <div class="message-row status-<?php echo $msg['status']; ?>" onclick="viewMessage(<?php echo $msg['id']; ?>)">
                                <!-- Колонка 1: Индикатор статуса -->
                                <div class="message-status-icon <?php echo $msg['status']; ?>"></div>
                                
                                <!-- Колонка 2: Основной контент -->
                                <div class="message-content">
                                    <div class="message-header-line">
                                        <span class="message-from"><?php echo sanitize($msg['name']); ?></span>
                                        <span class="message-email">&lt;<?php echo sanitize($msg['email']); ?>&gt;</span>
                                        <span class="status-badge <?php echo $msg['status']; ?>">
                                            <?php 
                                            $labels = [
                                                'open' => 'Открытая', 
                                                'completed' => 'Завершена', 
                                                'archived' => 'Архив',
                                                'cancelled' => 'Отменена'
                                            ];
                                            echo $labels[$msg['status']] ?? 'Неизвестно';
                                            ?>
                                        </span>
                                        <?php if (!$msg['is_read']): ?>
                                            <span class="status-badge new unread-badge">
                                                <i class="fas fa-circle"></i> НОВОЕ
                                            </span>
                                        <?php endif; ?>
                                        <?php if ($msg['callback_datetime']): ?>
                                            <span class="callback-indicator">
                                                <i class="fas fa-phone"></i> Звонок
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="message-subject">
                                        <?php echo sanitize($msg['subject']); ?>
                                    </div>
                                    
                                    <div class="message-preview">
                                        <?php echo mb_substr(sanitize($msg['message']), 0, 100); ?>...
                                    </div>
                                </div>
                                
                                <!-- Колонка 3: Мета-информация -->
                                <div class="message-meta">
                                    <div class="message-meta-item" title="Когда создана заявка">
                                        <i class="fas fa-calendar-plus"></i> 
                                        <strong style="color: #666;">Создана:</strong>
                                        <?php echo date('d.m.Y H:i', strtotime($msg['created_at'])); ?>
                                    </div>
                                    <?php if ($msg['callback_datetime']): ?>
                                        <div class="message-meta-item" title="Когда нужно позвонить клиенту" style="background: #fff8e1; border-color: #ffc107;">
                                            <i class="fas fa-phone-volume" style="color: #f57c00;"></i> 
                                            <strong style="color: #e65100;">Позвонить:</strong>
                                            <span style="color: #f57c00; font-weight: 600;">
                                                <?php echo date('d.m.Y H:i', strtotime($msg['callback_datetime'])); ?>
                                            </span>
                                        </div>
                                        <div class="countdown-timer" 
                                             data-callback="<?php echo date('Y-m-d H:i:s', strtotime($msg['callback_datetime'])); ?>"
                                             data-id="<?php echo $msg['id']; ?>">
                                            <i class="fas fa-hourglass-half"></i>
                                            <span class="countdown-text">Подсчет...</span>
                                        </div>
                                    <?php else: ?>
                                        <div class="message-meta-item">
                                            <i class="fas fa-mobile-alt"></i> 
                                            <strong>Телефон:</strong>
                                            <?php echo sanitize($msg['phone']); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="message-actions" onclick="event.stopPropagation()">
                                    <button class="btn-icon btn-edit" onclick="openModal(<?php echo $msg['id']; ?>)" title="Редактировать">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    
                                    <?php if ($msg['status'] !== 'archived'): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                            <input type="hidden" name="action" value="archive">
                                            <input type="hidden" name="id" value="<?php echo $msg['id']; ?>">
                                            <button type="submit" class="btn-icon btn-archive" title="В архив">
                                                <i class="fas fa-archive"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Удалить заявку?');">
                                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $msg['id']; ?>">
                                        <button type="submit" class="btn-icon btn-delete" title="Удалить">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div style="background: white; margin: 0 30px 30px 30px; padding: 20px; border-radius: 12px; box-shadow: 0 5px 25px rgba(0,0,0,0.12);">
                        <nav>
                            <ul class="pagination justify-content-center mb-0">
                                <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?status=<?php echo $status_filter; ?>&page=<?php echo $page - 1; ?>&per_page=<?php echo $per_page; ?>">
                                        Назад
                                    </a>
                                </li>
                                <?php endif; ?>
                                
                                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?status=<?php echo $status_filter; ?>&page=<?php echo $i; ?>&per_page=<?php echo $per_page; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                                <?php endfor; ?>
                                
                                <?php if ($page < $total_pages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?status=<?php echo $status_filter; ?>&page=<?php echo $page + 1; ?>&per_page=<?php echo $per_page; ?>">
                                        Вперед
                                    </a>
                                </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- View Modal -->
    <div id="viewModal" class="modal">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h3><i class="fas fa-envelope-open"></i> Просмотр заявки</h3>
                    <button type="button" class="btn-secondary" onclick="closeViewModal()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="modal-body" id="viewModalContent">
                    <!-- Content loaded via JS -->
                </div>
            </div>
        </div>
    </div>
    
    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h3><i class="fas fa-edit"></i> Редактирование заявки</h3>
                    <button type="button" class="btn-secondary" onclick="closeModal()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        <input type="hidden" name="action" value="update_status">
                        <input type="hidden" name="id" id="edit_message_id">
                        
                        <div class="form-group">
                            <label>Статус заявки</label>
                            <select name="status" id="edit_status" class="form-control">
                                <option value="open">Открытая</option>
                                <option value="completed">Завершена</option>
                                <option value="archived">Архив</option>
                                <option value="cancelled">Отменена</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Заметки администратора</label>
                            <textarea name="admin_notes" id="edit_admin_notes" class="form-control" rows="4" 
                                      placeholder="Внутренние заметки по заявке..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-secondary" onclick="closeModal()">Отмена</button>
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-save"></i> Сохранить
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
    function escapeText(value){return String(value??'').replace(/[&<>"']/g,char=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));}

        const messages = <?php echo json_encode($messages,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?>;
        
        // Функция обратного отсчета
        function updateCountdowns() {
            const timers = document.querySelectorAll('.countdown-timer');
            const now = new Date();
            
            timers.forEach(timer => {
                const callbackDate = new Date(timer.dataset.callback);
                const diff = callbackDate - now;
                
                // Удаляем старые классы
                timer.classList.remove('urgent', 'soon', 'normal', 'overdue');
                
                if (diff < 0) {
                    // Просрочено
                    timer.classList.add('overdue');
                    const overdue = Math.abs(diff);
                    const days = Math.floor(overdue / (1000 * 60 * 60 * 24));
                    const hours = Math.floor((overdue % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                    
                    if (days > 0) {
                        timer.querySelector('.countdown-text').textContent = `ПРОСРОЧЕНО ${days}д ${hours}ч`;
                    } else {
                        timer.querySelector('.countdown-text').textContent = `ПРОСРОЧЕНО ${hours}ч`;
                    }
                    timer.querySelector('i').className = 'fas fa-exclamation-triangle';
                } else {
                    const days = Math.floor(diff / (1000 * 60 * 60 * 24));
                    const hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                    const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
                    
                    // Определяем срочность
                    if (diff < 60 * 60 * 1000) {
                        // Меньше часа - срочно!
                        timer.classList.add('urgent');
                        timer.querySelector('.countdown-text').textContent = `${minutes} мин`;
                        timer.querySelector('i').className = 'fas fa-bell';
                    } else if (diff < 3 * 60 * 60 * 1000) {
                        // Меньше 3 часов - скоро
                        timer.classList.add('soon');
                        timer.querySelector('.countdown-text').textContent = `${hours}ч ${minutes}м`;
                        timer.querySelector('i').className = 'fas fa-clock';
                    } else if (days > 0) {
                        // Более суток
                        timer.classList.add('normal');
                        timer.querySelector('.countdown-text').textContent = `${days}д ${hours}ч`;
                        timer.querySelector('i').className = 'fas fa-calendar-check';
                    } else {
                        // От 3 часов до суток
                        timer.classList.add('normal');
                        timer.querySelector('.countdown-text').textContent = `${hours}ч ${minutes}м`;
                        timer.querySelector('i').className = 'fas fa-hourglass-half';
                    }
                }
            });
        }
        
        // Запускаем обратный отсчет
        updateCountdowns();
        setInterval(updateCountdowns, 60000); // Обновляем каждую минуту
        
        function viewMessage(id) {
            const msg = messages.find(m => m.id == id);
            if (!msg) return;
            
            const modal = document.getElementById('viewModal');
            const content = document.getElementById('viewModalContent');
            
            const statusLabels = {
                'open': 'Открытая',
                'completed': 'Завершена',
                'archived': 'Архив',
                'cancelled': 'Отменена'
            };
            
            content.innerHTML = `
                <div class="info-row">
                    <strong>От кого:</strong>
                    <span>${escapeText(msg.name)} &lt;${escapeText(msg.email)}&gt;</span>
                </div>
                <div class="info-row">
                    <strong>Телефон:</strong>
                    <span><a href="tel:${escapeText(msg.phone)}">${escapeText(msg.phone)}</a></span>
                </div>
                <div class="info-row">
                    <strong>Тема:</strong>
                    <span>${escapeText(msg.subject)}</span>
                </div>
                <div class="info-row">
                    <strong>Дата:</strong>
                    <span>${new Date(msg.created_at).toLocaleString('ru-RU')}</span>
                </div>
                ${msg.callback_datetime ? `
                <div class="info-row">
                    <strong>Обратный звонок:</strong>
                    <span>${new Date(msg.callback_datetime).toLocaleString('ru-RU')}</span>
                </div>
                ` : ''}
                <div class="info-row">
                    <strong>Статус:</strong>
                    <span class="status-badge ${msg.status}">${statusLabels[msg.status]}</span>
                </div>
                ${msg.ip_address ? `
                <div class="info-row">
                    <strong>IP адрес:</strong>
                    <span><code>${escapeText(msg.ip_address)}</code></span>
                </div>
                ` : ''}
                ${msg.user_agent ? `
                <div class="info-row">
                    <strong>Браузер:</strong>
                    <span style="font-size: 12px; color: #666;">${escapeText(msg.user_agent)}</span>
                </div>
                ` : ''}
                ${msg.referrer ? `
                <div class="info-row">
                    <strong>Источник:</strong>
                    <span style="font-size: 12px;"><a href="${escapeText(/^https?:\/\//i.test(msg.referrer)?msg.referrer:'#')}" target="_blank">${escapeText(msg.referrer)}</a></span>
                </div>
                ` : ''}
                <div class="form-group">
                    <label>Сообщение:</label>
                    <div style="padding: 12px; background: #f7f9f9; border-radius: 6px; line-height: 1.6;">
                        ${escapeText(msg.message).replace(/\n/g, '<br>')}
                    </div>
                </div>
                ${msg.admin_notes ? `
                <div class="form-group">
                    <label>Заметки администратора:</label>
                    <div style="padding: 12px; background: #fff3cd; border-radius: 6px; line-height: 1.6;">
                        ${escapeText(msg.admin_notes).replace(/\n/g, '<br>')}
                    </div>
                </div>
                ` : ''}
            `;
            
            modal.style.display = 'block';
            
            // Помечаем сообщение как прочитанное
            if (msg.is_read == 0 && !<?php echo PUBLIC_DEMO?'true':'false'; ?>) {
                fetch(window.location.href, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `action=mark_read&id=${id}&csrf_token=<?php echo $_SESSION['csrf_token']; ?>`
                }).then(() => {
                    msg.is_read = 1;
                    // Перезагружаем страницу для обновления бейджа
                    setTimeout(() => window.location.reload(), 500);
                });
            }
        }
        
        function closeViewModal() {
            document.getElementById('viewModal').style.display = 'none';
        }
        
        function openModal(id) {
            const msg = messages.find(m => m.id == id);
            if (!msg) return;
            
            document.getElementById('edit_message_id').value = id;
            document.getElementById('edit_status').value = msg.status;
            document.getElementById('edit_admin_notes').value = msg.admin_notes || '';
            
            document.getElementById('editModal').style.display = 'block';
        }
        
        function closeModal() {
            document.getElementById('editModal').style.display = 'none';
        }
        
        window.onclick = function(event) {
            const viewModal = document.getElementById('viewModal');
            const editModal = document.getElementById('editModal');
            
            if (event.target == viewModal) {
                closeViewModal();
            }
            if (event.target == editModal) {
                closeModal();
            }
        }
    </script>
</body>
</html>
