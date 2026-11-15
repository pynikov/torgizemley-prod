<?php
require_once '../config/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireAuth();

$db = Database::getInstance();
validateTaskInput();
$currentUser = getCurrentUser();

// Получаем статистику для бейджей
$stats = [
    'participate_requests' => $db->fetchOne("SELECT COUNT(*) as count FROM contact_requests WHERE is_read = 0 AND request_type = 'participation'")['count'] ?? 0,
    'requests' => $db->fetchOne("SELECT COUNT(*) as count FROM contact_requests WHERE is_read = 0 AND request_type = 'contact'")['count'] ?? 0,
    'reviews' => $db->fetchOne("SELECT COUNT(*) as count FROM reviews WHERE status = 'pending'")['count'] ?? 0,
];

$success = '';
$error = '';

// Проверяем права доступа для AJAX
$isAdmin = ($currentUser['role'] === 'admin');
$visibilityFilterAjax = '';
if (!$isAdmin) {
    $visibilityFilterAjax = " AND (t.created_by = {$currentUser['id']} OR (t.assigned_to = {$currentUser['id']} AND t.is_private = 0))";
}

// AJAX обработчик для получения задач на день
if (isset($_GET['action']) && $_GET['action'] === 'get_day_tasks' && isset($_GET['date'])) {
    $date = $_GET['date'];
    $tasks = $db->fetchAll("
        SELECT t.*, u.username as assigned_name, c.username as creator_name
        FROM crm_tasks t
        LEFT JOIN users u ON t.assigned_to = u.id
        LEFT JOIN users c ON t.created_by = c.id
        WHERE t.due_date = ?
        {$visibilityFilterAjax}
        ORDER BY 
            FIELD(t.priority, 'urgent', 'high', 'medium', 'low'),
            t.status
    ", [$date]);
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'tasks' => $tasks]);
    exit;
}

// AJAX обработчик для получения задачи
if (isset($_GET['action']) && $_GET['action'] === 'get_task' && isset($_GET['id'])) {
    $taskId = intval($_GET['id']);
    $task = $db->fetchOne("
        SELECT t.*, u.username as assigned_name, c.username as creator_name
        FROM crm_tasks t
        LEFT JOIN users u ON t.assigned_to = u.id
        LEFT JOIN users c ON t.created_by = c.id
        WHERE t.id = ? {$visibilityFilterAjax}
    ", [$taskId]);
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'task' => $task]);
    exit;
}

// Обработчик редактирования задачи
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_task') {
    $taskId = intval($_POST['task_id']);
    $allowedTask=$db->fetchOne("SELECT t.id FROM crm_tasks t WHERE t.id=? {$visibilityFilterAjax}",[$taskId]);
    if(!$allowedTask)appAbort(404,'Задача не найдена.');
    $title = trim($_POST['title']);
    $description = trim($_POST['description'] ?? '');
    $assignedTo = !empty($_POST['assigned_to']) ? intval($_POST['assigned_to']) : null;
    $status = $_POST['status'];
    $priority = $_POST['priority'];
    $paymentStatus = $_POST['payment_status'];
    $dueDate = !empty($_POST['due_date']) ? $_POST['due_date'] : null;
    $notes = trim($_POST['notes'] ?? '');
    $isPrivate = isset($_POST['is_private']) ? 1 : 0;
    
    try {
        $db->execute("
            UPDATE crm_tasks 
            SET title = ?, description = ?, assigned_to = ?, status = ?, priority = ?, 
                payment_status = ?, due_date = ?, notes = ?, is_private = ?, completed_at = IF(?='completed',COALESCE(completed_at,NOW()),NULL)
            WHERE id = ?
        ", [$title, $description, $assignedTo, $status, $priority, $paymentStatus, $dueDate, $notes, $isPrivate, $status, $taskId]);
        
        $success = 'Задача успешно обновлена';
    } catch (Exception $e) {
        $error = 'Ошибка при обновлении задачи: ' . 'Повторите действие или обратитесь к администратору.';
    }
}

// Обработчик удаления задачи
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_task') {
    $taskId = intval($_POST['task_id']);
    $allowedTask=$db->fetchOne("SELECT t.id FROM crm_tasks t WHERE t.id=? {$visibilityFilterAjax}",[$taskId]);
    if(!$allowedTask)appAbort(404,'Задача не найдена.');
    
    try {
        $db->execute("DELETE FROM crm_tasks WHERE id = ?", [$taskId]);
        $success = 'Задача успешно удалена';
    } catch (Exception $e) {
        $error = 'Ошибка при удалении задачи: ' . 'Повторите действие или обратитесь к администратору.';
    }
}

// Проверяем права доступа
$isAdmin = ($currentUser['role'] === 'admin');

// Фильтр для видимости задач
$visibilityFilter = '';
if (!$isAdmin) {
    // Обычные пользователи видят только:
    // 1. Свои созданные задачи
    // 2. Задачи, назначенные им
    // 3. Не видят чужие приватные задачи
    $visibilityFilter = " AND (t.created_by = {$currentUser['id']} OR (t.assigned_to = {$currentUser['id']} AND t.is_private = 0))";
} else {
    // Администратор видит все задачи (включая приватные)
    $visibilityFilter = "";
}

// Получаем статистику CRM с учетом прав
$totalTasks = $db->fetchOne("SELECT COUNT(*) as count FROM crm_tasks t WHERE 1=1 {$visibilityFilter}")['count'] ?? 0;
$newTasks = $db->fetchOne("SELECT COUNT(*) as count FROM crm_tasks t WHERE status = 'new' {$visibilityFilter}")['count'] ?? 0;
$inProgressTasks = $db->fetchOne("SELECT COUNT(*) as count FROM crm_tasks t WHERE status = 'in_progress' {$visibilityFilter}")['count'] ?? 0;
$completedTasks = $db->fetchOne("SELECT COUNT(*) as count FROM crm_tasks t WHERE status = 'completed' {$visibilityFilter}")['count'] ?? 0;
$cancelledTasks = $db->fetchOne("SELECT COUNT(*) as count FROM crm_tasks t WHERE status = 'cancelled' {$visibilityFilter}")['count'] ?? 0;
$overdueТasks = $db->fetchOne("SELECT COUNT(*) as count FROM crm_tasks t WHERE due_date < CURDATE() AND status NOT IN ('completed', 'cancelled') {$visibilityFilter}")['count'] ?? 0;
$archivedTasks = $completedTasks + $cancelledTasks;
$currentTasks=(int)($db->fetchOne("SELECT COUNT(*) AS count FROM crm_tasks t WHERE t.status NOT IN ('completed','cancelled') AND t.due_date >= CURDATE() {$visibilityFilter}")['count']??0);

// Получаем задачи для календаря (текущий месяц ± 1 месяц)
$calendarTasks = $db->fetchAll("
    SELECT t.*, u.username as assigned_name, c.full_name as creator_name
    FROM crm_tasks t
    LEFT JOIN users u ON t.assigned_to = u.id
    LEFT JOIN users c ON t.created_by = c.id
    WHERE t.due_date BETWEEN DATE_SUB(CURDATE(), INTERVAL 30 DAY) AND DATE_ADD(CURDATE(), INTERVAL 60 DAY)
    {$visibilityFilter}
    ORDER BY t.due_date
");

// Получаем список пользователей для назначения
$users = $db->fetchAll("SELECT id, username, full_name FROM users WHERE status = 'active' ORDER BY username");

// Обработка создания задачи
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_task') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $assigned_to = !empty($_POST['assigned_to']) ? (int)$_POST['assigned_to'] : null;
    $status = $_POST['status'] ?? 'new';
    $payment_status = $_POST['payment_status'] ?? 'not_required';
    $priority = $_POST['priority'] ?? 'medium';
    $due_date = !empty($_POST['due_date']) ? $_POST['due_date'] : null;
    $is_private = isset($_POST['is_private']) ? 1 : 0;
    
    if (empty($title)) {
        $error = 'Название задачи обязательно';
    } else {
        try {
            $db->execute("
                INSERT INTO crm_tasks (title, description, assigned_to, created_by, status, payment_status, priority, due_date, is_private)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ", [$title, $description, $assigned_to, $currentUser['id'], $status, $payment_status, $priority, $due_date, $is_private]);
            
            $success = 'Задача успешно создана';
            header('Location: crm.php');
            exit;
        } catch (Exception $e) {
            $error = 'Ошибка создания задачи: ' . 'Повторите действие или обратитесь к администратору.';
        }
    }
}

// Обработка обновления статуса
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $task_id = (int)$_POST['task_id'];
    if(!$db->fetchOne("SELECT t.id FROM crm_tasks t WHERE t.id=? {$visibilityFilterAjax}",[$task_id]))appAbort(404,'Задача не найдена.');
    $new_status = $_POST['status'];
    
    $completed_at = ($new_status === 'completed') ? date('Y-m-d H:i:s') : null;
    
    $db->execute("UPDATE crm_tasks SET status = ?, completed_at = ? WHERE id = ?", [$new_status, $completed_at, $task_id]);
    
    header('Location: crm.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CRM система - Админ панель</title>
    <link href="/assets/vendor/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="<?php echo url('assets/css/admin.css'); ?>">
    <link rel="icon" type="image/png" href="<?php echo url('favicon.php'); ?>">
    <link rel="icon" type="image/x-icon" href="<?php echo url('assets/images/favicon.ico'); ?>">
    <style>
        .crm-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
            border: 1px solid #e0f7fa;
            margin-bottom: 30px;
            overflow: hidden;
        }
        
        .crm-card-header {
            background: linear-gradient(135deg, #00bcd4 0%, #0097a7 100%);
            color: white;
            padding: 20px 30px;
            border-bottom: none;
        }
        
        .crm-card-header h5 {
            margin: 0;
            font-size: 18px;
            font-weight: 700;
        }
        
        .crm-card-body {
            padding: 30px;
        }
        
        .stat-box {
            background: linear-gradient(135deg, #00bcd4 0%, #0097a7 100%);
            border-radius: 15px;
            padding: 25px 20px;
            box-shadow: 0 8px 25px rgba(0, 188, 212, 0.25);
            transition: all 0.3s;
            height: 140px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
        }
        
        .stat-box::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            transition: all 0.5s;
        }
        
        .stat-box:hover {
            box-shadow: 0 12px 35px rgba(0, 188, 212, 0.4);
            transform: translateY(-5px);
        }
        
        .stat-box:hover::before {
            top: -30%;
            right: -30%;
        }
        
        .stat-box-content {
            position: relative;
            z-index: 1;
        }
        
        .stat-box h3 {
            font-size: 42px;
            font-weight: 800;
            margin: 0;
            color: white;
            text-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }
        
        .stat-box p {
            font-size: 13px;
            color: rgba(255,255,255,0.95);
            margin: 0;
            font-weight: 600;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
        
        .stat-box i {
            font-size: 40px;
            color: rgba(255,255,255,0.3);
            position: absolute;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
            z-index: 0;
        }
        
        .stat-box.stat-new {
            background: linear-gradient(135deg, #00bcd4 0%, #00acc1 100%);
        }
        
        .stat-box.stat-progress {
            background: linear-gradient(135deg, #0097a7 0%, #00838f 100%);
        }
        
        .stat-box.stat-completed {
            background: linear-gradient(135deg, #00897b 0%, #00796b 100%);
        }
        
        .stat-box.stat-overdue {
            background: linear-gradient(135deg, #0d5268 0%, #084554 100%);
        }
        
        .btn-add-task {
            background: white;
            color: #0d5268;
            border: 2px solid white;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-add-task:hover {
            background: #0d5268;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(255,255,255,0.3);
        }
        
        .form-label {
            font-size: 13px;
            font-weight: 600;
            color: #0d5268;
            margin-bottom: 8px;
        }
        
        .form-control, .form-select, textarea.form-control {
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            padding: 10px 15px;
            transition: all 0.3s;
        }
        
        .form-control:focus, .form-select:focus, textarea.form-control:focus {
            border-color: #00bcd4;
            box-shadow: 0 0 0 0.2rem rgba(0, 188, 212, 0.15);
        }
        
        .modal-header {
            background: linear-gradient(135deg, #00bcd4 0%, #0097a7 100%);
            color: white;
            border-radius: 12px 12px 0 0;
            padding: 20px 30px;
            border-bottom: none;
        }
        
        .modal-header .modal-title {
            font-size: 18px;
            font-weight: 700;
        }
        
        .modal-header .btn-close {
            filter: brightness(0) invert(1);
        }
        
        .modal-body {
            padding: 30px;
        }
        
        .modal-footer .btn-secondary {
            background: white;
            color: #0d5268;
            border: 2px solid #ddd;
            padding: 10px 25px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
        }
        
        .modal-footer .btn-primary {
            background: linear-gradient(135deg, #00bcd4 0%, #0097a7 100%);
            color: white;
            border: none;
            padding: 10px 25px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
        }
        
        #calendar {
            max-width: 100%;
            margin: 0 auto;
        }
        
        .fc-event {
            cursor: pointer;
        }
        
        /* Компактный календарь */
        #calendar .fc-toolbar-title {
            font-size: 18px;
        }
        
        #calendar .fc-button {
            padding: 4px 10px;
            font-size: 13px;
        }
        
        #calendar .fc-daygrid-day-number {
            font-size: 13px;
        }
        
        #calendar .fc-col-header-cell-cushion {
            font-size: 12px;
            padding: 4px;
        }
        
        #calendar .fc-daygrid-day-frame {
            min-height: 40px;
        }
        
        #calendar .fc-daygrid-event {
            font-size: 11px;
            padding: 2px 4px;
        }
        
        .task-item {
            background: white;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            border-left: 4px solid #00bcd4;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            transition: all 0.3s;
        }
        
        .task-item:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            transform: translateX(5px);
        }
        
        .task-title {
            font-size: 16px;
            font-weight: 600;
            color: #0d5268;
            margin-bottom: 5px;
        }
        
        .task-meta {
            font-size: 12px;
            color: #666;
        }
        
        .badge-status {
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
        }
        
        .badge-new { background: #00bcd4; color: white; }
        .badge-in_progress { background: #0097a7; color: white; }
        .badge-completed { background: #00897b; color: white; }
        .badge-on_hold { background: #607d8b; color: white; }
        .badge-cancelled { background: #0d5268; color: white; }
        
        .badge-priority {
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
        }
        
        .badge-low { background: #e0f7fa; color: #00838f; }
        .badge-medium { background: #b2ebf2; color: #006064; }
        .badge-high { background: #00acc1; color: white; }
        .badge-urgent { background: #0d5268; color: white; }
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
                        <i class="fas fa-tasks"></i> CRM система
                    </h1>
                    <p style="margin: 0; opacity: 0.9; font-size: 14px;">
                        Управление задачами и планирование работы
                    </p>
                </div>
                <button class="btn-add-task" data-bs-toggle="modal" data-bs-target="#addTaskModal">
                    <i class="fas fa-plus"></i> Создать задачу
                </button>
            </div>
            
            <div class="container-fluid py-4">
                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <?php echo htmlspecialchars($success); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <?php echo htmlspecialchars($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if (!$isAdmin): ?>
                    <div class="alert alert-info mb-4">
                        <i class="fas fa-info-circle"></i> <strong>Режим просмотра:</strong> Вы видите только свои задачи и задачи, назначенные вам. 
                        Чтобы скрыть задачу от других пользователей, отметьте её как "Приватная".
                    </div>
                <?php else: ?>
                    <div class="alert alert-success mb-4">
                        <i class="fas fa-user-shield"></i> <strong>Режим администратора:</strong> Вы видите все задачи всех пользователей, включая приватные.
                    </div>
                <?php endif; ?>

                <!-- Статистика -->
                <div class="row g-4 mb-4">
                    <div class="col-md">
                        <div class="stat-box">
                            <i class="fas fa-list"></i>
                            <div class="stat-box-content">
                                <p>Всего задач</p>
                                <h3><?php echo $totalTasks; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md">
                        <div class="stat-box stat-new">
                            <i class="fas fa-file-alt"></i>
                            <div class="stat-box-content">
                                <p>Новые</p>
                                <h3><?php echo $newTasks; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md">
                        <div class="stat-box stat-progress">
                            <i class="fas fa-spinner"></i>
                            <div class="stat-box-content">
                                <p>В работе</p>
                                <h3><?php echo $inProgressTasks; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md">
                        <div class="stat-box stat-completed">
                            <i class="fas fa-check-circle"></i>
                            <div class="stat-box-content">
                                <p>Выполнено</p>
                                <h3><?php echo $completedTasks; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md">
                        <div class="stat-box stat-overdue">
                            <i class="fas fa-exclamation-triangle"></i>
                            <div class="stat-box-content">
                                <p>Просрочено</p>
                                <h3><?php echo $overdueТasks; ?></h3>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Фильтр задач -->
                <div class="mb-4">
                    <div class="btn-group" role="group">
                        <a href="?view=dashboard" class="btn btn-<?php echo (!isset($_GET['view']) || $_GET['view'] === 'dashboard') ? 'primary' : 'outline-primary'; ?>">
                            <i class="fas fa-th-large"></i> Дашборд
                        </a>
                        <a href="?view=tasks&filter=upcoming" class="btn btn-<?php echo (isset($_GET['view']) && $_GET['view'] === 'tasks' && (!isset($_GET['filter']) || $_GET['filter'] === 'upcoming')) ? 'primary' : 'outline-primary'; ?>">
                            <i class="fas fa-tasks"></i> Текущие (<?php echo $currentTasks; ?>)
                        </a>
                        <a href="?view=tasks&filter=completed" class="btn btn-<?php echo (isset($_GET['view']) && $_GET['view'] === 'tasks' && isset($_GET['filter']) && $_GET['filter'] === 'completed') ? 'success' : 'outline-success'; ?>">
                            <i class="fas fa-check-circle"></i> Выполненные (<?php echo $completedTasks; ?>)
                        </a>
                        <a href="?view=tasks&filter=cancelled" class="btn btn-<?php echo (isset($_GET['view']) && $_GET['view'] === 'tasks' && isset($_GET['filter']) && $_GET['filter'] === 'cancelled') ? 'secondary' : 'outline-secondary'; ?>">
                            <i class="fas fa-ban"></i> Отмененные (<?php echo $cancelledTasks; ?>)
                        </a>
                        <a href="?view=tasks&filter=overdue" class="btn btn-<?php echo (isset($_GET['view']) && $_GET['view'] === 'tasks' && isset($_GET['filter']) && $_GET['filter'] === 'overdue') ? 'danger' : 'outline-danger'; ?>">
                            <i class="fas fa-exclamation-triangle"></i> Просроченные (<?php echo $overdueТasks; ?>)
                        </a>
                        <a href="?view=tasks&filter=archived" class="btn btn-<?php echo (isset($_GET['view']) && $_GET['view'] === 'tasks' && isset($_GET['filter']) && $_GET['filter'] === 'archived') ? 'info' : 'outline-info'; ?>">
                            <i class="fas fa-archive"></i> Архив (<?php echo $archivedTasks; ?>)
                        </a>
                    </div>
                </div>

                <?php
                $view = $_GET['view'] ?? 'dashboard';
                
                if ($view === 'tasks'):
                    // Показываем список задач с пагинацией
                    $filter = $_GET['filter'] ?? 'upcoming';
                    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
                    $perPage = 20;
                    $offset = ($page - 1) * $perPage;
                    
                    // Формируем WHERE условие
                    $whereCondition = '';
                    switch ($filter) {
                        case 'completed':
                            $whereCondition = "AND t.status = 'completed'";
                            break;
                        case 'cancelled':
                            $whereCondition = "AND t.status = 'cancelled'";
                            break;
                        case 'overdue':
                            $whereCondition = "AND t.due_date < CURDATE() AND t.status NOT IN ('completed', 'cancelled')";
                            break;
                        case 'archived':
                            $whereCondition = "AND t.status IN ('completed', 'cancelled')";
                            break;
                        case 'all':
                            $whereCondition = "";
                            break;
                        case 'upcoming':
                        default:
                            $whereCondition = "AND t.status NOT IN ('completed', 'cancelled') AND t.due_date >= CURDATE()";
                            break;
                    }
                    
                    // Получаем общее количество
                    $totalTasks = $db->fetchOne("
                        SELECT COUNT(*) as count 
                        FROM crm_tasks t 
                        WHERE 1=1 {$whereCondition} {$visibilityFilter}
                    ")['count'] ?? 0;
                    
                    $totalPages = max(1,(int)ceil($totalTasks / $perPage));
$page=min(max(1,(int)$page),$totalPages);
$offset=($page-1)*$perPage;
                    
                    // Получаем задачи для текущей страницы
                    $tasks = $db->fetchAll("
                        SELECT t.*, u.username as assigned_name, c.username as creator_name
                        FROM crm_tasks t
                        LEFT JOIN users u ON t.assigned_to = u.id
                        LEFT JOIN users c ON t.created_by = c.id
                        WHERE 1=1 {$whereCondition} {$visibilityFilter}
                        ORDER BY 
                            CASE 
                                WHEN t.status = 'completed' THEN t.completed_at
                                ELSE t.due_date 
                            END ASC,
                            FIELD(t.priority, 'urgent', 'high', 'medium', 'low')
                        LIMIT {$perPage} OFFSET {$offset}
                    ");
                    
                    $filterTitles = [
                        'upcoming' => '<i class="fas fa-tasks"></i> Текущие задачи',
                        'completed' => '<i class="fas fa-check-circle"></i> Выполненные задачи',
                        'cancelled' => '<i class="fas fa-ban"></i> Отмененные задачи',
                        'overdue' => '<i class="fas fa-exclamation-triangle"></i> Просроченные задачи',
                        'archived' => '<i class="fas fa-archive"></i> Архив (выполненные и отмененные)',
                        'all' => '<i class="fas fa-list"></i> Все задачи'
                    ];
                ?>
                
                <!-- Список задач с пагинацией -->
                <div class="crm-card">
                    <div class="crm-card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><?php echo $filterTitles[$filter] ?? 'Задачи'; ?></h5>
                        <span class="badge bg-white text-primary" style="font-size: 14px;">Всего: <?php echo $totalTasks; ?></span>
                    </div>
                    <div class="crm-card-body">
                        <?php if (empty($tasks)): ?>
                            <p class="text-muted text-center py-5">
                                <i class="fas fa-inbox fa-3x mb-3 d-block" style="opacity: 0.3;"></i>
                                <?php
                                $emptyMessages = [
                                    'upcoming' => 'Нет запланированных задач',
                                    'completed' => 'Нет выполненных задач',
                                    'cancelled' => 'Нет отмененных задач',
                                    'overdue' => 'Нет просроченных задач',
                                    'all' => 'Задач пока нет'
                                ];
                                echo $emptyMessages[$filter] ?? 'Задач не найдено';
                                ?>
                            </p>
                        <?php else: ?>
                            <?php foreach ($tasks as $task): 
                                // Определяем цвет фона в зависимости от статуса
                                $bgColors = [
                                    'new' => '#e3f2fd',           // светло-синий
                                    'in_progress' => '#fff9c4',    // светло-желтый
                                    'completed' => '#e8f5e9',      // светло-зеленый
                                    'on_hold' => '#ffe0b2',        // светло-оранжевый
                                    'cancelled' => '#ffebee'       // светло-красный
                                ];
                                $bgColor = $bgColors[$task['status']] ?? '#ffffff';
                            ?>
                                <div class="task-item" style="background-color: <?php echo $bgColor; ?>; border-left: 4px solid <?php 
                                    $borderColors = [
                                        'new' => '#2196f3',
                                        'in_progress' => '#fbc02d',
                                        'completed' => '#4caf50',
                                        'on_hold' => '#ff9800',
                                        'cancelled' => '#f44336'
                                    ];
                                    echo $borderColors[$task['status']] ?? '#ccc';
                                ?>;">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="flex-grow-1">
                                            <div class="task-title">
                                                <?php if ($task['is_private']): ?>
                                                    <i class="fas fa-lock" style="color: #0d5268; font-size: 14px;" title="Приватная задача"></i>
                                                <?php endif; ?>
                                                <a href="#" onclick="viewTask(<?php echo $task['id']; ?>); return false;" style="color: inherit; text-decoration: none;">
                                                    <?php echo htmlspecialchars($task['title']); ?>
                                                </a>
                                            </div>
                                            <?php if ($task['description']): ?>
                                                <p class="text-muted small mb-2"><?php echo htmlspecialchars(mb_substr($task['description'], 0, 100)); ?><?php echo mb_strlen($task['description']) > 100 ? '...' : ''; ?></p>
                                            <?php endif; ?>
                                            <div class="task-meta">
                                                <span class="badge-status badge-<?php echo $task['status']; ?>">
                                                    <?php
                                                    $statuses = ['new' => 'Новая', 'in_progress' => 'В работе', 'completed' => 'Выполнена', 'on_hold' => 'Приостановлена', 'cancelled' => 'Отменена'];
                                                    echo $statuses[$task['status']];
                                                    ?>
                                                </span>
                                                <span class="badge-priority badge-<?php echo $task['priority']; ?>">
                                                    <?php
                                                    $priorities = ['low' => 'Низкий', 'medium' => 'Средний', 'high' => 'Высокий', 'urgent' => 'Срочно'];
                                                    echo $priorities[$task['priority']];
                                                    ?>
                                                </span>
                                                <?php if ($task['assigned_name']): ?>
                                                    <i class="fas fa-user"></i> <?php echo htmlspecialchars($task['assigned_name']); ?>
                                                <?php endif; ?>
                                                <?php if ($task['due_date']): ?>
                                                    <i class="fas fa-calendar"></i> <?php echo date('d.m.Y', strtotime($task['due_date'])); ?>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="d-flex gap-2">
                                            <button class="btn btn-sm btn-outline-primary" onclick="viewTask(<?php echo $task['id']; ?>)">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            
                            <!-- Пагинация -->
                            <?php if ($totalPages > 1): ?>
                                <nav class="mt-4">
                                    <ul class="pagination justify-content-center">
                                        <?php if ($page > 1): ?>
                                            <li class="page-item">
                                                <a class="page-link" href="?view=tasks&filter=<?php echo $filter; ?>&page=<?php echo $page - 1; ?>">
                                                    <i class="fas fa-chevron-left"></i>
                                                </a>
                                            </li>
                                        <?php endif; ?>
                                        
                                        <?php
                                        $startPage = max(1, $page - 2);
                                        $endPage = min($totalPages, $page + 2);
                                        
                                        if ($startPage > 1): ?>
                                            <li class="page-item">
                                                <a class="page-link" href="?view=tasks&filter=<?php echo $filter; ?>&page=1">1</a>
                                            </li>
                                            <?php if ($startPage > 2): ?>
                                                <li class="page-item disabled"><span class="page-link">...</span></li>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                        
                                        <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                                            <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                                <a class="page-link" href="?view=tasks&filter=<?php echo $filter; ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
                                            </li>
                                        <?php endfor; ?>
                                        
                                        <?php if ($endPage < $totalPages): ?>
                                            <?php if ($endPage < $totalPages - 1): ?>
                                                <li class="page-item disabled"><span class="page-link">...</span></li>
                                            <?php endif; ?>
                                            <li class="page-item">
                                                <a class="page-link" href="?view=tasks&filter=<?php echo $filter; ?>&page=<?php echo $totalPages; ?>"><?php echo $totalPages; ?></a>
                                            </li>
                                        <?php endif; ?>
                                        
                                        <?php if ($page < $totalPages): ?>
                                            <li class="page-item">
                                                <a class="page-link" href="?view=tasks&filter=<?php echo $filter; ?>&page=<?php echo $page + 1; ?>">
                                                    <i class="fas fa-chevron-right"></i>
                                                </a>
                                            </li>
                                        <?php endif; ?>
                                    </ul>
                                </nav>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
                
                <?php else: ?>
                
                <!-- Календарь и ближайшие задачи (Дашборд) -->
                <div class="row g-4">
                    <!-- Календарь -->
                    <div class="col-lg-5">
                        <div class="crm-card">
                            <div class="crm-card-header">
                                <h5><i class="fas fa-calendar-alt"></i> Календарь задач</h5>
                            </div>
                            <div class="crm-card-body">
                                <div id="calendar"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Ближайшие задачи на дашборде -->
                    <div class="col-lg-7">
                        <div class="crm-card">
                            <div class="crm-card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><i class="fas fa-clock"></i> Ближайшие задачи</h5>
                                <a href="?view=tasks&filter=upcoming" class="btn btn-sm btn-primary">Показать все</a>
                            </div>
                            <div class="crm-card-body">
                        <?php
                        $filter = $_GET['filter'] ?? 'upcoming';
                        
                        // Формируем WHERE условие в зависимости от фильтра
                        $whereCondition = '';
                        switch ($filter) {
                            case 'completed':
                                $whereCondition = "AND t.status = 'completed'";
                                break;
                            case 'cancelled':
                                $whereCondition = "AND t.status = 'cancelled'";
                                break;
                            case 'overdue':
                                $whereCondition = "AND t.due_date < CURDATE() AND t.status NOT IN ('completed', 'cancelled')";
                                break;
                            case 'all':
                                $whereCondition = "";
                                break;
                            case 'upcoming':
                            default:
                                $whereCondition = "AND t.status NOT IN ('completed', 'cancelled') AND t.due_date >= CURDATE()";
                                break;
                        }
                        
                        $upcomingTasks = $db->fetchAll("
                            SELECT t.*, u.username as assigned_name, c.username as creator_name
                            FROM crm_tasks t
                            LEFT JOIN users u ON t.assigned_to = u.id
                            LEFT JOIN users c ON t.created_by = c.id
                            WHERE 1=1 
                            {$whereCondition}
                            {$visibilityFilter}
                            ORDER BY 
                                CASE 
                                    WHEN t.status = 'completed' THEN t.completed_at
                                    ELSE t.due_date 
                                END ASC,
                                FIELD(t.priority, 'urgent', 'high', 'medium', 'low')
                            LIMIT 50
                        ");
                        
                        if (empty($upcomingTasks)): ?>
                            <p class="text-muted text-center py-4">
                                <?php
                                $emptyMessages = [
                                    'upcoming' => 'Нет запланированных задач',
                                    'completed' => 'Нет выполненных задач',
                                    'cancelled' => 'Нет отмененных задач',
                                    'overdue' => 'Нет просроченных задач',
                                    'all' => 'Задач пока нет'
                                ];
                                echo $emptyMessages[$filter] ?? 'Задач не найдено';
                                ?>
                            </p>
                        <?php else: ?>
                            <?php foreach ($upcomingTasks as $task): 
                                // Определяем цвет фона в зависимости от статуса
                                $bgColors = [
                                    'new' => '#e3f2fd',           // светло-синий
                                    'in_progress' => '#fff9c4',    // светло-желтый
                                    'completed' => '#e8f5e9',      // светло-зеленый
                                    'on_hold' => '#ffe0b2',        // светло-оранжевый
                                    'cancelled' => '#ffebee'       // светло-красный
                                ];
                                $bgColor = $bgColors[$task['status']] ?? '#ffffff';
                                $borderColors = [
                                    'new' => '#2196f3',
                                    'in_progress' => '#fbc02d',
                                    'completed' => '#4caf50',
                                    'on_hold' => '#ff9800',
                                    'cancelled' => '#f44336'
                                ];
                                $borderColor = $borderColors[$task['status']] ?? '#ccc';
                            ?>
                                <div class="task-item" style="background-color: <?php echo $bgColor; ?>; border-left: 4px solid <?php echo $borderColor; ?>;">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="flex-grow-1">
                                            <div class="task-title">
                                                <?php if ($task['is_private']): ?>
                                                    <i class="fas fa-lock" style="color: #0d5268; font-size: 14px;" title="Приватная задача"></i>
                                                <?php endif; ?>
                                                <a href="#" onclick="viewTask(<?php echo $task['id']; ?>); return false;" style="color: inherit; text-decoration: none;">
                                                    <?php echo htmlspecialchars($task['title']); ?>
                                                </a>
                                            </div>
                                            <div class="task-meta">
                                                <span class="badge-status badge-<?php echo $task['status']; ?>">
                                                    <?php
                                                    $statuses = ['new' => 'Новая', 'in_progress' => 'В работе', 'completed' => 'Выполнена', 'on_hold' => 'Приостановлена', 'cancelled' => 'Отменена'];
                                                    echo $statuses[$task['status']];
                                                    ?>
                                                </span>
                                                <span class="badge-priority badge-<?php echo $task['priority']; ?>">
                                                    <?php
                                                    $priorities = ['low' => 'Низкий', 'medium' => 'Средний', 'high' => 'Высокий', 'urgent' => 'Срочно'];
                                                    echo $priorities[$task['priority']];
                                                    ?>
                                                </span>
                                                <?php if ($isAdmin && $task['creator_name']): ?>
                                                    <i class="fas fa-user-circle"></i> Автор: <?php echo htmlspecialchars($task['creator_name']); ?>
                                                <?php endif; ?>
                                                <?php if ($task['assigned_name']): ?>
                                                    <i class="fas fa-user"></i> <?php echo htmlspecialchars($task['assigned_name']); ?>
                                                <?php endif; ?>
                                                <i class="fas fa-calendar"></i> <?php echo date('d.m.Y', strtotime($task['due_date'])); ?>
                                            </div>
                                        </div>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="action" value="update_status">
                                            <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                                            <select name="status" class="form-select form-select-sm" onchange="this.form.submit()" style="width: 150px;">
                                                <?php foreach ($statuses as $key => $label): ?>
                                                    <option value="<?php echo $key; ?>" <?php echo $task['status'] === $key ? 'selected' : ''; ?>>
                                                        <?php echo $label; ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; // end view ?>
                
            </div>
        </main>
    </div>

    <!-- Модальное окно редактирования задачи -->
    <div class="modal fade" id="editTaskModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="action" value="edit_task">
                    <input type="hidden" name="task_id" id="edit_task_id">
                    <div class="modal-header" style="background: linear-gradient(135deg, #00bcd4 0%, #0097a7 100%); color: white;">
                        <h5 class="modal-title"><i class="fas fa-edit"></i> Редактировать задачу</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Название задачи *</label>
                            <input type="text" class="form-control" name="title" id="edit_title" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Описание</label>
                            <textarea class="form-control" name="description" id="edit_description" rows="4"></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Ответственный</label>
                                <select class="form-select" name="assigned_to" id="edit_assigned_to">
                                    <option value="">Не назначено</option>
                                    <?php foreach ($users as $user): ?>
                                        <option value="<?php echo $user['id']; ?>">
                                            <?php echo htmlspecialchars($user['full_name'] ?: $user['username']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Срок выполнения</label>
                                <input type="date" class="form-control" name="due_date" id="edit_due_date">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Статус</label>
                                <select class="form-select" name="status" id="edit_status">
                                    <option value="new">Новая</option>
                                    <option value="in_progress">В работе</option>
                                    <option value="on_hold">Приостановлена</option>
                                    <option value="completed">Выполнена</option>
                                    <option value="cancelled">Отменена</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Приоритет</label>
                                <select class="form-select" name="priority" id="edit_priority">
                                    <option value="low">Низкий</option>
                                    <option value="medium">Средний</option>
                                    <option value="high">Высокий</option>
                                    <option value="urgent">Срочно!</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Статус оплаты</label>
                                <select class="form-select" name="payment_status" id="edit_payment_status">
                                    <option value="not_required">Не требуется</option>
                                    <option value="not_paid">Не оплачено</option>
                                    <option value="partially_paid">Частично оплачено</option>
                                    <option value="paid">Оплачено</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Заметки</label>
                            <textarea class="form-control" name="notes" id="edit_notes" rows="3"></textarea>
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_private" id="edit_is_private" value="1">
                                <label class="form-check-label" for="edit_is_private" style="font-weight: normal; font-size: 14px;">
                                    <i class="fas fa-lock"></i> Приватная задача
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer d-flex justify-content-between">
                        <button type="button" class="btn btn-danger" onclick="if(confirm('Удалить эту задачу?')) { const form = document.createElement('form'); form.method='POST'; form.innerHTML='<input type=hidden name=action value=delete_task><input type=hidden name=task_id value='+document.getElementById('edit_task_id').value+'>'; const csrf=document.createElement('input');csrf.type='hidden';csrf.name='csrf_token';csrf.value=document.querySelector('meta[name=csrf-token]').content;form.appendChild(csrf);document.body.appendChild(form);form.submit(); }">
                            <i class="fas fa-trash"></i> Удалить
                        </button>
                        <div>
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Сохранить</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Модальное окно создания задачи -->
    <div class="modal fade" id="addTaskModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="action" value="create_task">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-plus"></i> Создать задачу</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Название задачи *</label>
                            <input type="text" class="form-control" name="title" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Описание</label>
                            <textarea class="form-control" name="description" rows="4"></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Ответственный</label>
                                <select class="form-select" name="assigned_to">
                                    <option value="">Не назначено</option>
                                    <?php foreach ($users as $user): ?>
                                        <option value="<?php echo $user['id']; ?>">
                                            <?php echo htmlspecialchars($user['full_name'] ?: $user['username']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Срок выполнения</label>
                                <input type="date" class="form-control" name="due_date">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Статус</label>
                                <select class="form-select" name="status">
                                    <option value="new">Новая</option>
                                    <option value="in_progress">В работе</option>
                                    <option value="on_hold">Приостановлена</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Приоритет</label>
                                <select class="form-select" name="priority">
                                    <option value="low">Низкий</option>
                                    <option value="medium" selected>Средний</option>
                                    <option value="high">Высокий</option>
                                    <option value="urgent">Срочно!</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Статус оплаты</label>
                                <select class="form-select" name="payment_status">
                                    <option value="not_required">Не требуется</option>
                                    <option value="not_paid">Не оплачено</option>
                                    <option value="partially_paid">Частично оплачено</option>
                                    <option value="paid">Оплачено</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_private" id="is_private" value="1">
                                <label class="form-check-label" for="is_private" style="font-weight: normal; text-transform: none; font-size: 14px;">
                                    <i class="fas fa-lock"></i> Приватная задача (видна только мне и администратору)
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                        <button type="submit" class="btn btn-primary">Создать задачу</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="/assets/vendor/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src='/assets/vendor/fullcalendar/index.global.min.js'></script>
    <script src='/assets/vendor/calendar-core/locales/ru.global.min.js'></script>
    <script>
    function escapeText(value){return String(value??'').replace(/[&<>"']/g,char=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));}

        document.addEventListener('DOMContentLoaded', function() {
            var calendarEl = document.getElementById('calendar');
            
            var calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                locale: 'ru',
                height: 'auto',
                contentHeight: 600,
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth'
                },
                events: [
                    <?php foreach ($calendarTasks as $task): ?>
                    {
                        title: <?php echo json_encode($task['title'],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?>,
                        start: <?php echo json_encode($task['due_date'],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?>,
                        backgroundColor: <?php 
                            $colors = [
                                'new' => '#00bcd4',
                                'in_progress' => '#0097a7',
                                'completed' => '#00897b',
                                'on_hold' => '#607d8b',
                                'cancelled' => '#0d5268'
                            ];
                            echo json_encode($colors[$task['status']] ?? '#00bcd4');
                        ?>,
                        borderColor: <?php echo json_encode($colors[$task['status']] ?? '#00bcd4'); ?>
                    },
                    <?php endforeach; ?>
                ],
                eventClick: function(info) {
                    // Показываем модальное окно с задачами на выбранный день
                    showDayTasks(info.event.start);
                },
                dateClick: function(info) {
                    // Клик по дню - показываем все задачи на этот день
                    showDayTasks(info.date);
                }
            });
            
            calendar.render();
        });
        
        // Функция просмотра/редактирования задачи
        function viewTask(taskId) {
            fetch('?action=get_task&id=' + taskId)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.task) {
                        showEditTaskModal(data.task);
                    }
                });
        }
        
        function showEditTaskModal(task) {
            const modal = document.getElementById('editTaskModal');
            if (!modal) return;
            
            // Заполняем форму данными задачи
            document.getElementById('edit_task_id').value = task.id;
            document.getElementById('edit_title').value = task.title || '';
            document.getElementById('edit_description').value = task.description || '';
            document.getElementById('edit_assigned_to').value = task.assigned_to || '';
            document.getElementById('edit_status').value = task.status || 'new';
            document.getElementById('edit_priority').value = task.priority || 'medium';
            document.getElementById('edit_payment_status').value = task.payment_status || 'not_required';
            document.getElementById('edit_due_date').value = task.due_date || '';
            document.getElementById('edit_notes').value = task.notes || '';
            document.getElementById('edit_is_private').checked = task.is_private == 1;
            
            // Показываем модальное окно
            const bsModal = new bootstrap.Modal(modal);
            bsModal.show();
        }
        
        // Функция показа всех задач на день
        function showDayTasks(date) {
            // Исправляем проблему с часовым поясом - используем локальную дату
            const year = date.getFullYear();
            const month = String(date.getMonth() + 1).padStart(2, '0');
            const day = String(date.getDate()).padStart(2, '0');
            const dateStr = `${year}-${month}-${day}`;

            // AJAX запрос для получения задач на день
            fetch('?action=get_day_tasks&date=' + dateStr)
                .then(response => response.json())
                .then(data => {

                    if (data.success) {
                        showDayTasksModal(data.tasks, dateStr);
                    }
                });
        }
        
        function showDayTasksModal(tasks, date) {
            const dateObj = new Date(date + 'T00:00:00');
            const dateFormatted = dateObj.toLocaleDateString('ru-RU', { day: 'numeric', month: 'long', year: 'numeric' });
            
            let html = `
                <div class="modal fade" id="dayTasksModal" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header" style="background: linear-gradient(135deg, #00bcd4 0%, #0097a7 100%); color: white;">
                                <h5 class="modal-title"><i class="fas fa-calendar-day"></i> Задачи на ${dateFormatted}</h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">`;
            
            if (tasks.length === 0) {
                html += '<p class="text-muted text-center py-4">На этот день задач нет</p>';
            } else {
                html += '<div class="list-group">';
                tasks.forEach(task => {
                    const priorityColors = {
                        'urgent': '#d32f2f',
                        'high': '#f57c00',
                        'medium': '#fbc02d',
                        'low': '#388e3c'
                    };
                    const statusLabels = {
                        'new': 'Новая',
                        'in_progress': 'В работе',
                        'completed': 'Выполнена',
                        'on_hold': 'Приостановлена',
                        'cancelled': 'Отменена'
                    };
                    const priorityLabels = {
                        'urgent': 'Срочно!',
                        'high': 'Высокий',
                        'medium': 'Средний',
                        'low': 'Низкий'
                    };
                    
                    html += `
                        <div class="list-group-item" style="border-left: 4px solid ${priorityColors[task.priority]};">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h6 class="mb-0">
                                    ${task.is_private ? '<i class="fas fa-lock text-muted" title="Приватная"></i> ' : ''}
                                    ${escapeText(task.title)}
                                </h6>
                                <span class="badge bg-${task.priority === 'urgent' ? 'danger' : task.priority === 'high' ? 'warning' : 'info'}">${priorityLabels[task.priority]}</span>
                            </div>
                            ${task.description ? '<p class="mb-2 text-muted small">' + escapeText(task.description) + '</p>' : ''}
                            <div class="d-flex gap-2 flex-wrap">
                                <span class="badge bg-secondary">${statusLabels[task.status]}</span>
                                ${task.assigned_name ? '<span class="badge bg-light text-dark"><i class="fas fa-user"></i> ' + task.assigned_name + '</span>' : ''}
                                ${task.related_request_id ? '<a href="requests.php?id=' + task.related_request_id + '" class="badge bg-primary text-decoration-none" target="_blank"><i class="fas fa-link"></i> Заявка #' + task.related_request_id + '</a>' : ''}
                            </div>
                            ${task.notes ? '<div class="mt-2 p-2 bg-light rounded small"><i class="fas fa-sticky-note"></i> ' + task.notes + '</div>' : ''}
                        </div>
                    `;
                });
                html += '</div>';
            }
            
            html += `
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Закрыть</button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            // Удаляем старое модальное окно если есть
            const oldModal = document.getElementById('dayTasksModal');
            if (oldModal) {
                oldModal.remove();
            }
            
            // Добавляем новое модальное окно
            document.body.insertAdjacentHTML('beforeend', html);
            
            // Показываем модальное окно
            const modal = new bootstrap.Modal(document.getElementById('dayTasksModal'));
            modal.show();
            
            // Удаляем модальное окно после закрытия
            document.getElementById('dayTasksModal').addEventListener('hidden.bs.modal', function() {
                this.remove();
            });
        }
    </script>
</body>
</html>
