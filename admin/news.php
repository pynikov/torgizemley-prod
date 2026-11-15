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
        $title = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $status = $_POST['status'] ?? 'draft';
        
        if (empty($title)) {
            $error = 'Заголовок новости обязателен';
        } else {
            $db->execute(
                "INSERT INTO news (title, content, status) VALUES (?, ?, ?)",
                [$title, $content, $status]
            );
            $success = 'Новость успешно добавлена';
        }
    }
    
    if ($action === 'edit') {
        $id = intval($_POST['id']);
        $title = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $status = $_POST['status'] ?? 'draft';
        
        if (empty($title)) {
            $error = 'Заголовок новости обязателен';
        } else {
            $db->execute(
                "UPDATE news SET title = ?, content = ?, status = ? WHERE id = ?",
                [$title, $content, $status, $id]
            );
            $success = 'Новость успешно обновлена';
        }
    }
    
    if ($action === 'delete') {
        $id = intval($_POST['id']);
        $db->execute("DELETE FROM news WHERE id = ?", [$id]);
        $success = 'Новость успешно удалена';
    }
    
    if ($action === 'publish') {
        $id = intval($_POST['id']);
        $db->execute("UPDATE news SET status = 'published' WHERE id = ?", [$id]);
        $success = 'Новость опубликована';
    }
    
    if ($action === 'unpublish') {
        $id = intval($_POST['id']);
        $db->execute("UPDATE news SET status = 'draft' WHERE id = ?", [$id]);
        $success = 'Новость снята с публикации';
    }
}

// Пагинация
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;

// Количество на странице с сохранением в сессию
if (isset($_GET['per_page'])) {
    $_SESSION['news_per_page'] = intval($_GET['per_page']);
}
$perPage = $_SESSION['news_per_page'] ?? 20;
$perPage = in_array($perPage, [10, 20, 50, 100]) ? $perPage : 20;

// Фильтр
$filter = $_GET['filter'] ?? 'published';
$where = "status = 'published'";
if ($filter === 'all') {
    $where = "1=1";
} elseif ($filter === 'draft') {
    $where = "status = 'draft'";
}

// Подсчет общего количества
$totalCount = $db->fetchOne("SELECT COUNT(*) as count FROM news WHERE $where")['count'] ?? 0;
$totalPages = max(1,(int)ceil($totalCount / $perPage));
$page=min(max(1,(int)$page),$totalPages);
$offset=($page-1)*$perPage;
$offset = ($page - 1) * $perPage;

// Получаем новости с пагинацией
$news = $db->fetchAll("SELECT * FROM news WHERE $where ORDER BY created_at DESC LIMIT ? OFFSET ?", [$perPage, $offset]);

// Статистика
$stats = [
    'total' => $db->fetchOne("SELECT COUNT(*) as count FROM news")['count'] ?? 0,
    'published' => $db->fetchOne("SELECT COUNT(*) as count FROM news WHERE status = 'published'")['count'] ?? 0,
    'draft' => $db->fetchOne("SELECT COUNT(*) as count FROM news WHERE status = 'draft'")['count'] ?? 0,
];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Новости - Админ панель</title>
    <link href="/assets/vendor/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="<?php echo url('assets/css/admin.css'); ?>">
    <link rel="icon" type="image/png" href="<?php echo url('favicon.php'); ?>">
    <link rel="icon" type="image/x-icon" href="<?php echo url('assets/images/favicon.ico'); ?>">
    <style>
        .news-page {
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
        .page-header-left {
            color: white !important;
        }
        .page-header-left h1 {
            margin: 0 0 5px 0;
            font-size: 24px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 12px;
            color: white !important;
        }
        .page-header-left h1 i {
            color: white !important;
        }
        .page-header-left p {
            margin: 0;
            opacity: 1;
            font-size: 14px;
            color: white !important;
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
        .news-container {
            background: white;
            margin: 0;
            border-radius: 0;
            box-shadow: none;
            overflow: hidden;
            border: none;
        }
        .news-row {
            border-bottom: 2px solid #e8ecef;
            padding: 12px 25px;
            display: grid;
            grid-template-columns: 12px 1fr 200px 130px;
            gap: 20px;
            align-items: center;
            transition: all 0.3s;
            cursor: pointer;
            background: white;
            min-height: 60px;
        }
        .news-row:nth-child(even) {
            background: #fafbfc;
        }
        .news-row:last-child {
            border-bottom: none;
        }
        .news-row:hover {
            background: linear-gradient(90deg, #f0f7ff 0%, #ffffff 100%);
            transform: translateX(3px);
            box-shadow: 0 3px 15px rgba(13, 82, 104, 0.1);
            border-left: 5px solid #0d5268;
        }
        .news-row.status-published {
            background: linear-gradient(90deg, #e8f5e9 0%, #f1f8f4 100%);
            border-left: 5px solid #388e3c;
        }
        .news-row.status-draft {
            background: linear-gradient(90deg, #fff9e6 0%, #fffbf0 100%);
            border-left: 5px solid #ffc107;
        }
        .news-status-icon {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            margin-top: 6px;
            flex-shrink: 0;
            border: 2px solid white;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        }
        .news-status-icon.published { 
            background: #388e3c;
            box-shadow: 0 2px 8px rgba(56, 142, 60, 0.4);
        }
        .news-status-icon.draft { 
            background: #ffc107;
            box-shadow: 0 2px 8px rgba(255, 193, 7, 0.4);
        }
        .news-content {
            min-width: 0;
        }
        .news-title {
            font-weight: 700;
            color: #0d5268;
            font-size: 14px;
            margin-bottom: 4px;
        }
        .news-preview {
            color: #666;
            font-size: 12px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .news-meta {
            display: flex;
            flex-direction: column;
            gap: 4px;
            font-size: 11px;
            color: #666;
        }
        .news-meta-item {
            display: flex;
            align-items: center;
            gap: 5px;
            white-space: nowrap;
        }
        .news-actions {
            display: flex;
            gap: 6px;
            justify-content: center;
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
        .per-page-select {
            padding: 5px 10px;
            border: 1px solid #cfd9de;
            border-radius: 6px;
            font-size: 13px;
            background: white;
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
        
        <main class="admin-content news-page">
            <div class="page-header">
                <div class="page-header-left">
                    <h1><i class="fas fa-newspaper"></i> Управление новостями</h1>
                    <p>Создание и публикация новостей на сайте</p>
                </div>
                <button class="btn-add-review" data-bs-toggle="modal" data-bs-target="#addNewsModal">
                    <i class="fas fa-plus"></i> Добавить новость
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

            <!-- Toolbar -->
            <div class="toolbar">
                <div class="filter-tabs">
                    <a href="?filter=all&per_page=<?php echo $perPage; ?>" class="filter-tab <?php echo $filter === 'all' ? 'active' : ''; ?>">
                        <span>Все</span>
                        <span class="count"><?php echo $stats['total']; ?></span>
                    </a>
                    <a href="?filter=published&per_page=<?php echo $perPage; ?>" class="filter-tab <?php echo $filter === 'published' ? 'active' : ''; ?>">
                        <span>Опубликованные</span>
                        <span class="count"><?php echo $stats['published']; ?></span>
                    </a>
                    <a href="?filter=draft&per_page=<?php echo $perPage; ?>" class="filter-tab <?php echo $filter === 'draft' ? 'active' : ''; ?>">
                        <span>Черновики</span>
                        <span class="count"><?php echo $stats['draft']; ?></span>
                    </a>
                </div>
                <div class="toolbar-right">
                    <select class="per-page-select" onchange="location.href='?filter=<?php echo $filter; ?>&per_page=' + this.value">
                        <option value="10" <?php echo $perPage === 10 ? 'selected' : ''; ?>>10</option>
                        <option value="20" <?php echo $perPage === 20 ? 'selected' : ''; ?>>20</option>
                        <option value="50" <?php echo $perPage === 50 ? 'selected' : ''; ?>>50</option>
                        <option value="100" <?php echo $perPage === 100 ? 'selected' : ''; ?>>100</option>
                    </select>
                </div>
            </div>

            <!-- Список новостей -->
            <div class="card dashboard-card">
                <div class="card-body p-0">
                    <div class="news-container">
                <?php if (empty($news)): ?>
                    <div class="empty-state">
                        <i class="fas fa-newspaper"></i>
                        <h4>Нет новостей</h4>
                        <p>Создайте первую новость</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($news as $item): ?>
                        <div class="news-row status-<?php echo $item['status']; ?>" onclick="editNews(<?php echo htmlspecialchars(json_encode($item)); ?>)">
                            <div class="news-status-icon <?php echo $item['status']; ?>"></div>
                            <div class="news-content">
                                <div class="news-title">
                                    <?php echo htmlspecialchars($item['title']); ?>
                                    <?php if ($item['status'] === 'published'): ?>
                                        <span style="background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c9 100%); color: #2e7d32; padding: 3px 8px; border-radius: 6px; font-size: 10px; margin-left: 8px; font-weight: 600; border: 1px solid #81c784;">Опубликовано</span>
                                    <?php else: ?>
                                        <span style="background: linear-gradient(135deg, #fff9e6 0%, #ffe0b2 100%); color: #f57c00; padding: 3px 8px; border-radius: 6px; font-size: 10px; margin-left: 8px; font-weight: 600; border: 1px solid #ffb74d;">Черновик</span>
                                    <?php endif; ?>
                                </div>
                                <div class="news-preview">
                                    <?php echo htmlspecialchars(mb_substr(strip_tags($item['content']), 0, 100)); ?>...
                                </div>
                            </div>
                            <div class="news-meta">
                                <div class="news-meta-item">
                                    <i class="fas fa-calendar"></i>
                                    <strong>Создана:</strong>
                                    <?php echo date('d.m.Y H:i', strtotime($item['created_at'])); ?>
                                </div>
                            </div>
                            <div class="news-actions">
                                <button class="btn-icon btn-edit" onclick="event.stopPropagation(); editNews(<?php echo htmlspecialchars(json_encode($item)); ?>)" title="Редактировать">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <?php if ($item['status'] !== 'published'): ?>
                                    <form method="POST" style="display:inline;" onsubmit="event.stopPropagation(); return confirm('Опубликовать новость?');">
                                        <input type="hidden" name="action" value="publish">
                                        <input type="hidden" name="id" value="<?php echo $item['id']; ?>">
                                        <button type="submit" class="btn-icon btn-approve" title="Опубликовать">
                                            <i class="fas fa-check"></i>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <form method="POST" style="display:inline;" onsubmit="event.stopPropagation(); return confirm('Снять с публикации?');">
                                        <input type="hidden" name="action" value="unpublish">
                                        <input type="hidden" name="id" value="<?php echo $item['id']; ?>">
                                        <button type="submit" class="btn-icon btn-approve" title="Снять с публикации">
                                            <i class="fas fa-eye-slash"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                                <form method="POST" style="display:inline;" onsubmit="event.stopPropagation(); return confirm('Удалить новость?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $item['id']; ?>">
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
            
            <!-- Пагинация -->
            <?php if ($totalPages > 1): ?>
            <div style="background: white; margin: 0 30px 30px 30px; padding: 20px; border-radius: 12px; box-shadow: 0 5px 25px rgba(0,0,0,0.12);">
                <nav>
                    <ul class="pagination justify-content-center mb-0">
                        <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?filter=<?php echo $filter; ?>&page=<?php echo $page - 1; ?>&per_page=<?php echo $perPage; ?>">
                                Назад
                            </a>
                        </li>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?filter=<?php echo $filter; ?>&page=<?php echo $i; ?>&per_page=<?php echo $perPage; ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                        <li class="page-item">
                            <a class="page-link" href="?filter=<?php echo $filter; ?>&page=<?php echo $page + 1; ?>&per_page=<?php echo $perPage; ?>">
                                Вперед
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <!-- Модальное окно добавления -->
    <div class="modal fade" id="addNewsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="action" value="add">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-plus"></i> Добавить новость</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Заголовок *</label>
                            <input type="text" class="form-control" name="title" required maxlength="255">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Содержание</label>
                            <textarea class="form-control" name="content" rows="5"></textarea>
                            <small class="text-muted">Краткое содержание новости (опционально)</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Статус</label>
                            <select class="form-select" name="status">
                                <option value="published">Опубликовано</option>
                                <option value="draft">Черновик</option>
                            </select>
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
    <div class="modal fade" id="editNewsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" id="edit_id">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-edit"></i> Редактировать новость</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Заголовок *</label>
                            <input type="text" class="form-control" name="title" id="edit_title" required maxlength="255">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Содержание</label>
                            <textarea class="form-control" name="content" id="edit_content" rows="5"></textarea>
                            <small class="text-muted">Краткое содержание новости (опционально)</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Статус</label>
                            <select class="form-select" name="status" id="edit_status">
                                <option value="published">Опубликовано</option>
                                <option value="draft">Черновик</option>
                            </select>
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

    <!-- Форма для удаления -->
    <form id="deleteForm" method="POST" style="display: none;">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" id="delete_id">
    </form>

    <script src="/assets/vendor/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function editNews(item) {
        document.getElementById('edit_id').value = item.id;
        document.getElementById('edit_title').value = item.title;
        document.getElementById('edit_content').value = item.content || '';
        document.getElementById('edit_status').value = item.status;
        new bootstrap.Modal(document.getElementById('editNewsModal')).show();
    }
    
    function deleteNews(id, title) {
        if (confirm('Вы уверены, что хотите удалить новость "' + title + '"?')) {
            document.getElementById('delete_id').value = id;
            document.getElementById('deleteForm').submit();
        }
    }
    </script>
</body>
</html>
