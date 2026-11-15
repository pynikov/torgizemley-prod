<?php
require_once '../config/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireAuth();

$db = Database::getInstance();
$success = '';
$error = '';

// Обработка действий
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $position = trim($_POST['position'] ?? '');
        $rating = intval($_POST['rating'] ?? 5);
        $review_text = trim($_POST['review_text'] ?? '');
        $status = $_POST['status'] ?? 'approved';
        
        if (empty($name) || empty($review_text)) {
            $error = 'Имя и текст отзыва обязательны';
        } else {
            $db->execute(
                "INSERT INTO reviews (name, position, rating, review_text, status, ip_address) 
                 VALUES (?, ?, ?, ?, ?, ?)",
                [$name, $position, $rating, $review_text, $status, $_SERVER['REMOTE_ADDR']]
            );
            $success = 'Отзыв успешно добавлен';
        }
    }
    
    if ($action === 'edit') {
        $id = intval($_POST['id']);
        $name = trim($_POST['name'] ?? '');
        $position = trim($_POST['position'] ?? '');
        $rating = intval($_POST['rating'] ?? 5);
        $review_text = trim($_POST['review_text'] ?? '');
        $status = $_POST['status'] ?? 'pending';
        $admin_reply = trim($_POST['admin_reply'] ?? '');
        
        if (empty($name) || empty($review_text)) {
            $error = 'Имя и текст отзыва обязательны';
        } else {
            if (!empty($admin_reply)) {
                $db->execute(
                    "UPDATE reviews SET name = ?, position = ?, rating = ?, review_text = ?, status = ?, admin_reply = ?, admin_reply_date = NOW() WHERE id = ?",
                    [$name, $position, $rating, $review_text, $status, $admin_reply, $id]
                );
            } else {
                $db->execute(
                    "UPDATE reviews SET name = ?, position = ?, rating = ?, review_text = ?, status = ?, admin_reply = NULL, admin_reply_date = NULL WHERE id = ?",
                    [$name, $position, $rating, $review_text, $status, $id]
                );
            }
            $success = 'Отзыв успешно обновлен';
        }
    }
    
    if ($action === 'delete') {
        $id = intval($_POST['id']);
        $db->execute("DELETE FROM reviews WHERE id = ?", [$id]);
        $success = 'Отзыв успешно удален';
    }
    
    if ($action === 'approve') {
        $id = intval($_POST['id']);
        $db->execute("UPDATE reviews SET status = 'approved' WHERE id = ?", [$id]);
        $success = 'Отзыв одобрен';
    }
    
    if ($action === 'reject') {
        $id = intval($_POST['id']);
        $db->execute("UPDATE reviews SET status = 'rejected' WHERE id = ?", [$id]);
        $success = 'Отзыв отклонен';
    }
    
    if ($action === 'add_reply') {
        $id = intval($_POST['id']);
        $reply = trim($_POST['admin_reply']);
        if (!empty($reply)) {
            $db->execute(
                "UPDATE reviews SET admin_reply = ?, admin_reply_date = NOW() WHERE id = ?",
                [$reply, $id]
            );
            $success = 'Ответ администратора добавлен';
        } else {
            $error = 'Текст ответа не может быть пустым';
        }
    }
    
    if ($action === 'delete_reply') {
        $id = intval($_POST['id']);
        $db->execute(
            "UPDATE reviews SET admin_reply = NULL, admin_reply_date = NULL WHERE id = ?",
            [$id]
        );
        $success = 'Ответ администратора удален';
    }
}

// Пагинация
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;

// Количество на странице с сохранением в сессию
if (isset($_GET['per_page'])) {
    $_SESSION['reviews_per_page'] = intval($_GET['per_page']);
}
$perPage = $_SESSION['reviews_per_page'] ?? 20;
$perPage = in_array($perPage, [10, 20, 50, 100]) ? $perPage : 20;

// Фильтр
$filter = $_GET['filter'] ?? 'pending';
$where = "status = 'pending'";
if ($filter === 'all') {
    $where = "1=1";
} elseif ($filter === 'approved') {
    $where = "status = 'approved'";
} elseif ($filter === 'rejected') {
    $where = "status = 'rejected'";
}

// Подсчет общего количества
$totalCount = $db->fetchOne("SELECT COUNT(*) as count FROM reviews WHERE $where")['count'] ?? 0;
$totalPages = max(1,(int)ceil($totalCount / $perPage));
$page=min(max(1,(int)$page),$totalPages);
$offset=($page-1)*$perPage;
$offset = ($page - 1) * $perPage;

// Получаем отзывы с пагинацией
$reviews = $db->fetchAll("SELECT * FROM reviews WHERE $where ORDER BY created_at DESC LIMIT ? OFFSET ?", [$perPage, $offset]);

// Статистика
$stats = [
    'total' => $db->fetchOne("SELECT COUNT(*) as count FROM reviews")['count'] ?? 0,
    'pending' => $db->fetchOne("SELECT COUNT(*) as count FROM reviews WHERE status = 'pending'")['count'] ?? 0,
    'approved' => $db->fetchOne("SELECT COUNT(*) as count FROM reviews WHERE status = 'approved'")['count'] ?? 0,
    'rejected' => $db->fetchOne("SELECT COUNT(*) as count FROM reviews WHERE status = 'rejected'")['count'] ?? 0,
];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Отзывы - Админ панель</title>
    <link href="/assets/vendor/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="<?php echo url('assets/css/admin.css'); ?>">
    <link rel="icon" type="image/png" href="<?php echo url('favicon.php'); ?>">
    <link rel="icon" type="image/x-icon" href="<?php echo url('assets/images/favicon.ico'); ?>">
    
    <style>
        .reviews-page {
            padding: 0;
            background: linear-gradient(135deg, #f5f7fa 0%, #e8f0f7 100%);
            min-height: calc(100vh - 60px);
        }
        
        .page-header {
            background: linear-gradient(135deg, #0d5268 0%, #267a9b 100%);
            padding: 25px 30px;
            color: white;
            box-shadow: 0 4px 15px rgba(13, 82, 104, 0.3);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .page-header-left h1 {
            margin: 0 0 5px 0;
            font-size: 24px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .page-header-left p {
            margin: 0;
            opacity: 0.9;
            font-size: 14px;
        }
        
        .btn-add-review {
            background: white;
            color: #0d5268;
            border: 2px solid white;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-add-review:hover {
            background: #0d5268;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(255,255,255,0.3);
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
        
        .reviews-container {
            background: white;
            margin: 0;
            border-radius: 0;
            box-shadow: none;
            overflow: hidden;
            border: none;
        }
        
        .review-row {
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
            min-height: 60px;
        }
        
        .review-row:nth-child(even) {
            background: #fafbfc;
        }
        
        .review-row:last-child {
            border-bottom: none;
        }
        
        .review-row:hover {
            background: linear-gradient(90deg, #f0f7ff 0%, #ffffff 100%);
            transform: translateX(3px);
            box-shadow: 0 3px 15px rgba(13, 82, 104, 0.1);
            border-left: 5px solid #0d5268;
        }
        
        .review-row.status-pending {
            background: linear-gradient(90deg, #fff9e6 0%, #fffbf0 100%);
            border-left: 5px solid #ffc107;
            box-shadow: inset 0 0 0 1px rgba(255, 193, 7, 0.15);
        }
        
        .review-row.status-pending:hover {
            background: linear-gradient(90deg, #fff3cd 0%, #fff9e6 100%);
            border-left: 5px solid #ff9800;
            box-shadow: 0 4px 20px rgba(255, 193, 7, 0.25);
        }
        
        .review-row.status-approved {
            background: linear-gradient(90deg, #e8f5e9 0%, #f1f8f4 100%);
            border-left: 5px solid #388e3c;
            box-shadow: inset 0 0 0 1px rgba(56, 142, 60, 0.15);
        }
        
        .review-row.status-approved:hover {
            background: linear-gradient(90deg, #c8e6c9 0%, #e8f5e9 100%);
            border-left: 5px solid #2e7d32;
            box-shadow: 0 4px 20px rgba(56, 142, 60, 0.25);
        }
        
        .review-row.status-rejected {
            background: linear-gradient(90deg, #ffebee 0%, #ffcdd2 100%);
            border-left: 5px solid #d32f2f;
            box-shadow: inset 0 0 0 1px rgba(211, 47, 47, 0.15);
        }
        
        .review-row.status-rejected:hover {
            background: linear-gradient(90deg, #ef9a9a 0%, #ffcdd2 100%);
            border-left: 5px solid #c62828;
            box-shadow: 0 4px 20px rgba(211, 47, 47, 0.25);
        }
        
        .review-status-icon {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            margin-top: 6px;
            flex-shrink: 0;
            border: 2px solid white;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        }
        
        .review-status-icon.pending { 
            background: #ffc107;
            box-shadow: 0 2px 8px rgba(255, 193, 7, 0.4);
        }
        .review-status-icon.approved { 
            background: #388e3c;
            box-shadow: 0 2px 8px rgba(56, 142, 60, 0.4);
        }
        .review-status-icon.rejected { 
            background: #d32f2f;
            box-shadow: 0 2px 8px rgba(211, 47, 47, 0.4);
        }
        
        .review-content {
            min-width: 0;
        }
        
        .review-header-line {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 6px;
        }
        
        .review-from {
            font-weight: 700;
            color: #1a1a1a;
            font-size: 14px;
        }
        
        .review-position {
            color: #666;
            font-size: 12px;
            background: #f0f2f5;
            padding: 2px 6px;
            border-radius: 4px;
        }
        
        .review-rating {
            color: #ffc107;
            font-size: 12px;
        }
        
        .review-text {
            color: #666;
            font-size: 12px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            line-height: 1.4;
        }
        
        .review-meta {
            display: flex;
            flex-direction: column;
            gap: 4px;
            font-size: 11px;
            color: #666;
            justify-content: center;
        }
        
        .review-meta-item {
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
        
        .review-meta-item i {
            color: #0d5268;
            font-size: 10px;
            width: 12px;
        }
        
        .review-meta-item strong {
            font-size: 10px;
            font-weight: 600;
        }
        
        .review-actions {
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
            font-size: 13px;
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
        
        .btn-icon.btn-approve:hover {
            border-color: #4caf50;
            color: #4caf50;
            background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c9 100%);
        }
        
        .btn-icon.btn-reject:hover {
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
        
        /* Стили модальных окон */
        .modal-content {
            border-radius: 12px;
            border: none;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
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
        
        .modal-body .form-label {
            font-size: 13px;
            font-weight: 600;
            color: #0d5268;
            margin-bottom: 8px;
        }
        
        .modal-body .form-control, 
        .modal-body .form-select, 
        .modal-body textarea.form-control {
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            padding: 10px 15px;
            transition: all 0.3s;
        }
        
        .modal-body .form-control:focus, 
        .modal-body .form-select:focus, 
        .modal-body textarea.form-control:focus {
            border-color: #00bcd4;
            box-shadow: 0 0 0 0.2rem rgba(0, 188, 212, 0.15);
        }
        
        .modal-body .text-muted {
            font-size: 12px;
            color: #666 !important;
        }
        
        .modal-footer {
            padding: 20px 30px;
            border-top: 1px solid #e0f7fa;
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
        
        .modal-footer .btn-secondary:hover {
            background: #f5f5f5;
            border-color: #bbb;
            color: #0d5268;
        }
        
        .modal-footer .btn-success,
        .modal-footer .btn-primary {
            background: linear-gradient(135deg, #00bcd4 0%, #0097a7 100%);
            color: white;
            border: none;
            padding: 10px 25px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
        }
        
        .modal-footer .btn-success:hover,
        .modal-footer .btn-primary:hover {
            background: linear-gradient(135deg, #0097a7 0%, #00838f 100%);
            box-shadow: 0 4px 12px rgba(0, 188, 212, 0.4);
            transform: translateY(-2px);
        }
    </style>
</head>
<body class="admin-body">
    <div class="admin-wrapper">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="admin-content reviews-page">
            <div class="page-header">
                <div class="page-header-left">
                    <h1><i class="fas fa-star"></i> Управление отзывами</h1>
                    <p>Модерация и управление отзывами пользователей</p>
                </div>
                <button class="btn-add-review" data-bs-toggle="modal" data-bs-target="#addReviewModal">
                    <i class="fas fa-plus"></i> Добавить отзыв
                </button>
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
                    <a href="?filter=all&per_page=<?php echo $perPage; ?>" class="filter-tab <?php echo $filter === 'all' ? 'active' : ''; ?>">
                        <span>Все</span>
                        <span class="count"><?php echo $stats['total']; ?></span>
                    </a>
                    <a href="?filter=pending&per_page=<?php echo $perPage; ?>" class="filter-tab <?php echo $filter === 'pending' ? 'active' : ''; ?>">
                        <span>На модерации</span>
                        <span class="count"><?php echo $stats['pending']; ?></span>
                    </a>
                    <a href="?filter=approved&per_page=<?php echo $perPage; ?>" class="filter-tab <?php echo $filter === 'approved' ? 'active' : ''; ?>">
                        <span>Одобрено</span>
                        <span class="count"><?php echo $stats['approved']; ?></span>
                    </a>
                    <a href="?filter=rejected&per_page=<?php echo $perPage; ?>" class="filter-tab <?php echo $filter === 'rejected' ? 'active' : ''; ?>">
                        <span>Отклонено</span>
                        <span class="count"><?php echo $stats['rejected']; ?></span>
                    </a>
                </div>
                <div class="toolbar-right">
                    <label style="font-size: 13px; color: #666; white-space: nowrap;"><i class="fas fa-list"></i> Показать:</label>
                    <select class="per-page-select" onchange="location.href='?filter=<?php echo $filter; ?>&per_page=' + this.value">
                        <option value="10" <?php echo $perPage === 10 ? 'selected' : ''; ?>>10</option>
                        <option value="20" <?php echo $perPage === 20 ? 'selected' : ''; ?>>20</option>
                        <option value="50" <?php echo $perPage === 50 ? 'selected' : ''; ?>>50</option>
                        <option value="100" <?php echo $perPage === 100 ? 'selected' : ''; ?>>100</option>
                    </select>
                </div>
            </div>

            <!-- Список отзывов -->
            <div class="card dashboard-card">
                <div class="card-body p-0">
                    <div class="reviews-container">
                <?php if (empty($reviews)): ?>
                    <div class="empty-state">
                        <i class="fas fa-star"></i>
                        <h4>Нет отзывов</h4>
                        <p>В этой категории пока нет отзывов</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($reviews as $review): ?>
                        <div class="review-row status-<?php echo $review['status']; ?>" onclick="viewReview(<?php echo $review['id']; ?>)">
                            <!-- Колонка 1: Индикатор статуса -->
                            <div class="review-status-icon <?php echo $review['status']; ?>"></div>
                            
                            <!-- Колонка 2: Основной контент -->
                            <div class="review-content">
                                <div class="review-header-line">
                                    <span class="review-from"><?php echo sanitize($review['name']); ?></span>
                                    <?php if ($review['position']): ?>
                                        <span class="review-position"><?php echo sanitize($review['position']); ?></span>
                                    <?php endif; ?>
                                    <span class="review-rating">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="fas fa-star<?php echo $i <= $review['rating'] ? '' : '-o'; ?>"></i>
                                        <?php endfor; ?>
                                    </span>
                                    <?php if ($review['status'] === 'pending'): ?>
                                        <span class="status-badge pending">На модерации</span>
                                    <?php elseif ($review['status'] === 'approved'): ?>
                                        <span class="status-badge approved">Одобрено</span>
                                    <?php elseif ($review['status'] === 'rejected'): ?>
                                        <span class="status-badge rejected">Отклонено</span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="review-text">
                                    <?php echo mb_substr(sanitize($review['review_text']), 0, 150); ?>...
                                </div>
                            </div>
                            
                            <!-- Колонка 3: Мета-информация -->
                            <div class="review-meta">
                                <div class="review-meta-item">
                                    <i class="fas fa-calendar-plus"></i> 
                                    <strong>Создан:</strong>
                                    <?php echo date('d.m.Y H:i', strtotime($review['created_at'])); ?>
                                </div>
                                <?php if ($review['ip_address']): ?>
                                <div class="review-meta-item">
                                    <i class="fas fa-network-wired"></i>
                                    <strong>IP:</strong>
                                    <?php echo sanitize($review['ip_address']); ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Колонка 4: Действия -->
                            <div class="review-actions">
                                <?php if ($review['status'] !== 'approved'): ?>
                                    <form method="POST" style="display: inline;" onclick="event.stopPropagation();">
                                        <input type="hidden" name="action" value="approve">
                                        <input type="hidden" name="id" value="<?php echo $review['id']; ?>">
                                        <button type="submit" class="btn-icon btn-approve" title="Одобрить">
                                            <i class="fas fa-check"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($review['status'] !== 'rejected'): ?>
                                    <form method="POST" style="display: inline;" onclick="event.stopPropagation();">
                                        <input type="hidden" name="action" value="reject">
                                        <input type="hidden" name="id" value="<?php echo $review['id']; ?>">
                                        <button type="submit" class="btn-icon btn-reject" title="Отклонить">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                                <button class="btn-icon btn-edit" onclick="event.stopPropagation(); editReview(<?php echo $review['id']; ?>)" title="Редактировать">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn-icon btn-delete" onclick="event.stopPropagation(); deleteReview(<?php echo $review['id']; ?>)" title="Удалить">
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
                <?php 
                $queryParams = ['filter' => $filter];
                include 'includes/pagination.php'; 
                ?>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <!-- Модальное окно добавления -->
    <div class="modal fade" id="addReviewModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="action" value="add">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-plus"></i> Добавить отзыв</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label class="form-label">Имя *</label>
                                <input type="text" class="form-control" name="name" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Рейтинг *</label>
                                <select class="form-select" name="rating">
                                    <option value="5">5 звезд</option>
                                    <option value="4">4 звезды</option>
                                    <option value="3">3 звезды</option>
                                    <option value="2">2 звезды</option>
                                    <option value="1">1 звезда</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label class="form-label">Город</label>
                                <input type="text" class="form-control" name="position">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Статус</label>
                                <select class="form-select" name="status">
                                    <option value="approved">Одобрено</option>
                                    <option value="pending">На модерации</option>
                                    <option value="rejected">Отклонено</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Текст отзыва *</label>
                            <textarea class="form-control" name="review_text" rows="5" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                        <button type="submit" class="btn btn-success">Добавить</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Модальное окно редактирования -->
    <div class="modal fade" id="editReviewModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" id="edit_id">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-edit"></i> Редактировать отзыв</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label class="form-label">Имя *</label>
                                <input type="text" class="form-control" name="name" id="edit_name" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Рейтинг *</label>
                                <select class="form-select" name="rating" id="edit_rating">
                                    <option value="5">5 звезд</option>
                                    <option value="4">4 звезды</option>
                                    <option value="3">3 звезды</option>
                                    <option value="2">2 звезды</option>
                                    <option value="1">1 звезда</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label class="form-label">Город</label>
                                <input type="text" class="form-control" name="position" id="edit_position">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Статус</label>
                                <select class="form-select" name="status" id="edit_status">
                                    <option value="approved">Одобрено</option>
                                    <option value="pending">На модерации</option>
                                    <option value="rejected">Отклонено</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Текст отзыва *</label>
                            <textarea class="form-control" name="review_text" id="edit_review_text" rows="5" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Ответ администратора</label>
                            <textarea class="form-control" name="admin_reply" id="edit_admin_reply" rows="3" placeholder="Введите ответ на отзыв (необязательно)"></textarea>
                            <small class="text-muted">Ответ будет отображаться под отзывом на сайте</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                        <button type="submit" class="btn btn-primary">Сохранить</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Модальное окно добавления ответа -->
    <div class="modal fade" id="addReplyModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="action" value="add_reply">
                    <input type="hidden" name="id" id="reply_id">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-reply"></i> Добавить ответ администратора</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Отзыв от: <strong id="reply_review_name"></strong></label>
                            <div class="p-3 bg-light rounded" id="reply_review_text"></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Ваш ответ *</label>
                            <textarea class="form-control" name="admin_reply" rows="4" required placeholder="Введите ответ на отзыв"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                        <button type="submit" class="btn btn-success">Отправить ответ</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Форма для удаления -->
    <form id="deleteForm" method="POST" style="display: none;">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" id="delete_id">
    </form>

    <script src="/assets/vendor/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    const reviews = <?php echo json_encode($reviews,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?>;
    
    function viewReview(id) {
        const review = reviews.find(r => r.id == id);
        if (review) {
            editReview(id);
        }
    }
    
    function editReview(id) {
        const review = reviews.find(r => r.id == id);
        if (!review) return;
        
        document.getElementById('edit_id').value = review.id;
        document.getElementById('edit_name').value = review.name;
        document.getElementById('edit_position').value = review.position || '';
        document.getElementById('edit_rating').value = review.rating;
        document.getElementById('edit_review_text').value = review.review_text;
        document.getElementById('edit_status').value = review.status;
        document.getElementById('edit_admin_reply').value = review.admin_reply || '';
        new bootstrap.Modal(document.getElementById('editReviewModal')).show();
    }
    
    function addReply(id) {
        const review = reviews.find(r => r.id == id);
        if (!review) return;
        
        document.getElementById('reply_id').value = review.id;
        document.getElementById('reply_review_name').textContent = review.name;
        document.getElementById('reply_review_text').textContent = review.review_text;
        new bootstrap.Modal(document.getElementById('addReplyModal')).show();
    }
    
    function deleteReview(id) {
        const review = reviews.find(r => r.id == id);
        if (!review) return;
        
        if (confirm('Вы уверены, что хотите удалить отзыв от "' + review.name + '"?')) {
            document.getElementById('delete_id').value = id;
            document.getElementById('deleteForm').submit();
        }
    }
    </script>
</body>
</html>
