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
    
    if ($action === 'create' || $action === 'update') {
        $id = $_POST['id'] ?? null;
        $title = trim($_POST['title'] ?? '');
        $short_content = trim($_POST['short_content'] ?? '');
        $slug = trim($_POST['slug'] ?? '');
        $full_content = $_POST['full_content'] ?? '';
        $author = trim($_POST['author'] ?? '');
        $meta_title = trim($_POST['meta_title'] ?? '');
        $meta_description = trim($_POST['meta_description'] ?? '');
        $meta_keywords = trim($_POST['meta_keywords'] ?? '');
        $status = $_POST['status'] ?? 'draft';
        $no_index = isset($_POST['no_index']) ? 1 : 0;
        
        // Валидация
        if (empty($title)) {
            $error = 'Заголовок обязателен для заполнения';
        } elseif (empty($slug)) {
            $error = 'ЧПУ ссылка обязательна для заполнения';
        } else {
            // Проверка уникальности slug
            if ($action === 'create') {
                $check = $db->fetchOne("SELECT id FROM articles WHERE slug = ?", [$slug]);
                if ($check) {
                    $error = 'Статья с таким ЧПУ уже существует';
                }
            } else {
                $check = $db->fetchOne("SELECT id FROM articles WHERE slug = ? AND id != ?", [$slug, $id]);
                if ($check) {
                    $error = 'Статья с таким ЧПУ уже существует';
                }
            }
            
            if (empty($error)) {
                if ($action === 'create') {
                    $db->execute(
                        "INSERT INTO articles (title, short_content, slug, full_content, author, meta_title, meta_description, meta_keywords, status, no_index, created_at) 
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())",
                        [$title, $short_content, $slug, $full_content, $author, $meta_title, $meta_description, $meta_keywords, $status, $no_index]
                    );
                    $success = 'Статья успешно создана';
                } else {
                    $db->execute(
                        "UPDATE articles SET title = ?, short_content = ?, slug = ?, full_content = ?, author = ?, meta_title = ?,
                         meta_description = ?, meta_keywords = ?, status = ?, no_index = ? WHERE id = ?",
                        [$title, $short_content, $slug, $full_content, $author, $meta_title, $meta_description, $meta_keywords, $status, $no_index, $id]
                    );
                    $success = 'Статья успешно обновлена';
                }
            }
        }
    } elseif ($action === 'delete') {
        $id = $_POST['id'] ?? null;
        if ($id) {
            $db->execute("DELETE FROM articles WHERE id = ?", [$id]);
            $success = 'Статья успешно удалена';
        }
    } elseif ($action === 'toggle_status') {
        $id = $_POST['id'] ?? null;
        if ($id) {
            $page = $db->fetchOne("SELECT status FROM articles WHERE id = ?", [$id]);
            $new_status = $page['status'] === 'published' ? 'draft' : 'published';
            $db->execute("UPDATE articles SET status = ? WHERE id = ?", [$new_status, $id]);
            $success = 'Статус статьи изменен';
        }
    }
}

// Получение данных для редактирования
$edit_article = null;
if (isset($_GET['edit'])) {
    $edit_article = $db->fetchOne("SELECT * FROM articles WHERE id = ?", [$_GET['edit']]);
}

// Получение списка статей
// Пагинация
$currentPage = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;

// Количество на странице с сохранением в сессию
if (isset($_GET['per_page'])) {
    $_SESSION['articles_per_page'] = intval($_GET['per_page']);
}
$perPage = $_SESSION['articles_per_page'] ?? 20;
$perPage = in_array($perPage, [10, 20, 50, 100]) ? $perPage : 20;

// Фильтр по статусу
$filter = $_GET['filter'] ?? null;
$whereClause = '';
$params = [];

if ($filter === 'published') {
    $whereClause = " WHERE status = 'published'";
} elseif ($filter === 'draft') {
    $whereClause = " WHERE status = 'draft'";
}

// Подсчет общего количества с учетом фильтра
$totalCount = $db->fetchOne("SELECT COUNT(*) as count FROM articles" . $whereClause, $params)['count'] ?? 0;
$totalArticles = max(1,(int)ceil($totalCount / $perPage));
$currentPage=min(max(1,(int)$currentPage),$totalArticles);
$offset=($currentPage-1)*$perPage;
$offset = ($currentPage - 1) * $perPage;

$articles = $db->fetchAll("SELECT * FROM articles" . $whereClause . " ORDER BY created_at DESC LIMIT ? OFFSET ?", array_merge($params, [$perPage, $offset]));
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление статьями - Админ панель</title>
    <link href="/assets/vendor/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="<?php echo url('assets/css/admin.css'); ?>">
    <link rel="icon" type="image/png" href="<?php echo url('favicon.php'); ?>">
    <link rel="icon" type="image/x-icon" href="<?php echo url('assets/images/favicon.ico'); ?>">
    <!-- Quill CSS -->
    <link href="/assets/vendor/quill/dist/quill.snow.css" rel="stylesheet">
    <style>
        .page-form-container {
            background: #f8f9fa;
            min-height: 100vh;
            padding: 20px 0;
        }
        
        .form-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
            overflow: hidden;
            margin-bottom: 20px;
        }
        
        .form-card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 25px;
            font-weight: 600;
            font-size: 18px;
        }
        
        .form-card-body {
            padding: 30px;
        }
        
        .form-section {
            margin-bottom: 25px;
        }
        
        .form-label {
            font-weight: 600;
            color: #2d3748;
            margin-bottom: 8px;
            font-size: 14px;
        }
        
        .form-label .required {
            color: #e53e3e;
            margin-left: 3px;
        }
        
        .form-control, .form-select {
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            padding: 12px 16px;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .form-text {
            color: #718096;
            font-size: 13px;
            margin-top: 6px;
        }
        
        .editor-wrapper {
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            overflow: hidden;
            background: white;
        }
        
        .editor-wrapper:focus-within {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        #editor {
            min-height: 400px;
        }
        
        .ql-container {
            font-size: 15px;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
        
        .sidebar-section {
            background: #f7fafc;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            border: 1px solid #e2e8f0;
        }
        
        .sidebar-section-title {
            font-weight: 700;
            color: #2d3748;
            font-size: 15px;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e2e8f0;
        }
        
        .btn-save {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 12px 30px;
            font-weight: 600;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
            transition: all 0.3s ease;
        }
        
        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(102, 126, 234, 0.5);
        }
        
        .btn-cancel {
            background: #e2e8f0;
            color: #4a5568;
            border: none;
            padding: 12px 30px;
            font-weight: 600;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .btn-cancel:hover {
            background: #cbd5e0;
            color: #2d3748;
        }
        
        .table-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
            overflow: hidden;
        }
        
        .table {
            margin-bottom: 0;
        }
        
        .table thead {
            background: #f7fafc;
        }
        
        .table thead th {
            font-weight: 700;
            color: #4a5568;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid #e2e8f0;
            padding: 15px;
        }
        
        .table tbody td {
            padding: 15px;
            vertical-align: middle;
        }
        
        .table tbody tr:hover {
            background: #f7fafc;
        }
        
        .articles-page {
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
            background: white !important;
            color: #0d5268 !important;
            border: 2px solid white !important;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
        }
        
        .btn-add-review:hover {
            background: #0d5268 !important;
            color: white !important;
            border-color: white !important;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(255, 255, 255, 0.3);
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
        
        .articles-container {
            background: white;
            margin: 0;
            border-radius: 0;
            box-shadow: none;
            overflow: hidden;
            border: none;
        }
        
        .page-row {
            border-bottom: 2px solid #e8ecef;
            padding: 12px 25px;
            display: grid;
            grid-template-columns: 12px 2fr 1.5fr 1fr 200px 130px;
            gap: 20px;
            align-items: center;
            transition: all 0.3s;
            cursor: pointer;
            position: relative;
            background: white;
            min-height: 60px;
        }
        
        .page-row:nth-child(even) {
            background: #fafbfc;
        }
        
        .page-row:last-child {
            border-bottom: none;
        }
        
        .page-row:hover {
            background: linear-gradient(90deg, #f0f7ff 0%, #ffffff 100%);
            transform: translateX(3px);
            box-shadow: 0 3px 15px rgba(13, 82, 104, 0.1);
            border-left: 5px solid #0d5268;
        }
        
        .page-row.status-published {
            background: linear-gradient(90deg, #e8f5e9 0%, #f1f8f4 100%);
            border-left: 5px solid #388e3c;
        }
        
        .page-row.status-draft {
            background: linear-gradient(90deg, #fff9e6 0%, #fffbf0 100%);
            border-left: 5px solid #ffc107;
        }
        
        .page-status-icon {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            margin-top: 6px;
            flex-shrink: 0;
            border: 2px solid white;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        }
        
        .page-status-icon.published { 
            background: #388e3c;
            box-shadow: 0 2px 8px rgba(56, 142, 60, 0.4);
        }
        .page-status-icon.draft { 
            background: #ffc107;
            box-shadow: 0 2px 8px rgba(255, 193, 7, 0.4);
        }
        
        .page-content {
            min-width: 0;
        }
        
        .page-meta-col {
            min-width: 0;
            font-size: 12px;
            color: #666;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        
        .page-title {
            font-weight: 700;
            color: #0d5268;
            font-size: 14px;
            margin-bottom: 4px;
        }
        
        .page-short_content {
            color: #666;
            font-size: 12px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        
        .meta-info {
            font-size: 12px;
            line-height: 1.6;
            display: flex;
            align-items: flex-start;
            gap: 6px;
        }
        
        .meta-info i {
            margin-top: 2px;
        }
        
        .page-meta {
            display: flex;
            flex-direction: column;
            gap: 4px;
            font-size: 11px;
            color: #666;
        }
        
        .page-meta-item {
            display: flex;
            align-items: center;
            gap: 5px;
            white-space: nowrap;
        }
        
        .page-actions {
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
        
        /* Стили для формы создания/редактирования */
        .form-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
            border: 1px solid #e0f7fa;
            margin: 30px;
            overflow: hidden;
        }
        
        .form-card-header {
            background: linear-gradient(135deg, #00bcd4 0%, #0097a7 100%);
            color: white;
            padding: 20px 30px;
            font-size: 18px;
            font-weight: 700;
        }
        
        .form-card-body {
            padding: 30px;
        }
        
        .form-card .form-label {
            font-size: 13px;
            font-weight: 600;
            color: #0d5268;
            margin-bottom: 8px;
        }
        
        .form-card .form-control, 
        .form-card .form-select, 
        .form-card textarea.form-control {
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            padding: 10px 15px;
            transition: all 0.3s;
        }
        
        .form-card .form-control:focus, 
        .form-card .form-select:focus, 
        .form-card textarea.form-control:focus {
            border-color: #00bcd4;
            box-shadow: 0 0 0 0.2rem rgba(0, 188, 212, 0.15);
        }
        
        .btn-save {
            background: linear-gradient(135deg, #00bcd4 0%, #0097a7 100%);
            color: white;
            border: none;
            padding: 12px 40px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .btn-save:hover {
            background: linear-gradient(135deg, #0097a7 0%, #00838f 100%);
            box-shadow: 0 6px 16px rgba(0, 188, 212, 0.4);
            transform: translateY(-2px);
            color: white;
        }
        
        .btn-cancel {
            background: white;
            color: #0d5268;
            border: 2px solid #ddd;
            padding: 12px 40px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-cancel:hover {
            background: #f5f5f5;
            border-color: #bbb;
            transform: translateY(-2px);
            color: #0d5268;
        }
        
        .btn-group-sm .btn {
            padding: 6px 12px;
            font-size: 13px;
            border-radius: 6px;
        }
        
        .page-header {
            margin-bottom: 30px;
        }
        
        .page-header h1 {
            font-weight: 700;
            color: #2d3748;
            font-size: 28px;
        }
        
        code {
            background: #edf2f7;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 13px;
            color: #667eea;
        }
    </style>
</head>
<body class="admin-body">
    <div class="admin-wrapper">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="admin-content <?php echo (!isset($_GET['add']) && !$edit_article) ? 'articles-page' : ''; ?>">
            <?php if (!isset($_GET['add']) && !$edit_article): ?>
                <div class="page-header">
                    <div class="page-header-left">
                        <h1><i class="fas fa-file-alt"></i> Управление статьями</h1>
                        <p>Создание и редактирование статических статей сайта</p>
                    </div>
                    <a href="?add=1" class="btn btn-add-review">
                        <i class="fas fa-plus"></i> Добавить статью
                    </a>
                </div>
            <?php else: ?>
                <!-- Header для редактирования -->
                <div class="page-header" style="background: linear-gradient(135deg, #0d5268 0%, #267a9b 100%); padding: 25px 30px; color: white; box-shadow: 0 4px 15px rgba(13, 82, 104, 0.3); display: flex; justify-content: space-between; align-items: center; margin-bottom: 0;">
                    <div class="page-header-left">
                        <h1 style="margin: 0 0 5px 0; font-size: 24px; font-weight: 700; display: flex; align-items: center; gap: 12px;">
                            <i class="fas fa-file-alt"></i> <?php echo $edit_article ? 'Редактирование статьи' : 'Создание новой статьи'; ?>
                        </h1>
                        <p style="margin: 0; opacity: 0.9; font-size: 14px;">
                            Управление контентом статических статей
                        </p>
                    </div>
                    <a href="articles.php" class="btn-add-review">
                        <i class="fas fa-arrow-left"></i> Назад к списку
                    </a>
                </div>
            <?php endif; ?>

            <?php if (!isset($_GET['add']) && !$edit_article): ?>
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
            <?php else: ?>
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
            <?php endif; ?>

            <?php if (isset($_GET['add']) || $edit_article): ?>
                    <!-- Форма добавления/редактирования -->
                    <div class="form-card">
                        <div class="form-card-header">
                            <i class="fas fa-edit"></i>
                            <?php echo $edit_article ? 'Редактирование статьи' : 'Создание новой статьи'; ?>
                        </div>
                        <div class="form-card-body">
                            <form method="POST" id="articleForm">
                                <input type="hidden" name="action" value="<?php echo $edit_article ? 'update' : 'create'; ?>">
                                <?php if ($edit_article): ?>
                                    <input type="hidden" name="id" value="<?php echo $edit_article['id']; ?>">
                                <?php endif; ?>
                                <input type="hidden" name="full_content" id="contentInput">

                                <div class="row">
                                    <div class="col-lg-8">
                                        <div class="form-section">
                                            <label for="title" class="form-label">
                                                Заголовок<span class="required">*</span>
                                            </label>
                                            <input type="text" class="form-control" id="title" name="title" 
                                                   value="<?php echo htmlspecialchars($edit_article['title'] ?? ''); ?>" 
                                                   placeholder="Введите заголовок статьи" required>
                                        </div>

                                        <div class="form-section">
                                            <label for="short_content" class="form-label">
                                                Краткое содержание<span class="required">*</span>
                                            </label>
                                            <textarea class="form-control" id="short_content" name="short_content" rows="3" 
                                                      placeholder="Краткое описание статьи для списка" required><?php echo htmlspecialchars($edit_article['short_content'] ?? ''); ?></textarea>
                                        </div>

                                        <div class="form-section">
                                            <label for="slug" class="form-label">
                                                ЧПУ ссылка (URL)<span class="required">*</span>
                                            </label>
                                            <input type="text" class="form-control" id="slug" name="slug" 
                                                   value="<?php echo htmlspecialchars($edit_article['slug'] ?? ''); ?>" 
                                                   placeholder="primer-stati" required>
                                            <div class="form-text">
                                                <i class="fas fa-info-circle"></i> Только латинские буквы, цифры и дефисы. Например: kak-kupit-zemlyu, poleznye-sovety
                                            </div>
                                        </div>

                                        <div class="form-section">
                                            <label for="author" class="form-label">Автор</label>
                                            <input type="text" class="form-control" id="author" name="author" 
                                                   value="<?php echo htmlspecialchars($edit_article['author'] ?? ''); ?>" 
                                                   placeholder="Имя автора (необязательно)">
                                        </div>

                                        <div class="form-section">
                                            <label class="form-label">Полное содержание статьи</label>
                                            <div class="editor-wrapper">
                                                <div id="editor"><?php echo $edit_article['full_content'] ?? ''; ?></div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-lg-4">
                                        <div class="sidebar-section">
                                            <div class="sidebar-section-title">
                                                <i class="fas fa-cog"></i> Настройки публикации
                                            </div>
                                            <div class="mb-3">
                                                <label for="status" class="form-label">Статус</label>
                                                <select class="form-select" id="status" name="status">
                                                    <option value="draft" <?php echo (!$edit_article || $edit_article['status'] === 'draft') ? 'selected' : ''; ?>>
                                                        <i class="fas fa-file"></i> Черновик
                                                    </option>
                                                    <option value="published" <?php echo ($edit_article && $edit_article['status'] === 'published') ? 'selected' : ''; ?>>
                                                        <i class="fas fa-check-circle"></i> Опубликовано
                                                    </option>
                                                </select>
                                            </div>
                                        </div>

                                        <div class="sidebar-section">
                                            <div class="sidebar-section-title">
                                                <i class="fas fa-search"></i> SEO оптимизация
                                            </div>

                                            <div class="mb-3">
                                                <label for="meta_title" class="form-label">Meta Title (SEO заголовок)</label>
                                                <input type="text" class="form-control" id="meta_title" name="meta_title" 
                                                       value="<?php echo htmlspecialchars($edit_article['meta_title'] ?? ''); ?>"
                                                       placeholder="SEO заголовок для поисковых систем">
                                                <div class="form-text">
                                                    <i class="fas fa-lightbulb"></i> Рекомендуется 50-60 символов. Если не указано, используется основной заголовок
                                                </div>
                                            </div>

                                            <div class="mb-3">
                                                <label for="meta_description" class="form-label">Meta Description</label>
                                                <textarea class="form-control" id="meta_description" name="meta_description" 
                                                          rows="4" placeholder="Описание для поисковых систем..."><?php echo htmlspecialchars($edit_article['meta_description'] ?? ''); ?></textarea>
                                                <div class="form-text">
                                                    <i class="fas fa-lightbulb"></i> Рекомендуется 150-160 символов
                                                </div>
                                            </div>

                                            <div class="mb-3">
                                                <label for="meta_keywords" class="form-label">Meta Keywords</label>
                                                <input type="text" class="form-control" id="meta_keywords" name="meta_keywords" 
                                                       value="<?php echo htmlspecialchars($edit_article['meta_keywords'] ?? ''); ?>"
                                                       placeholder="ключевое слово, еще одно">
                                                <div class="form-text">
                                                    <i class="fas fa-tags"></i> Через запятую
                                                </div>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" id="no_index" name="no_index" 
                                                           value="1" <?php echo ($edit_article && $edit_article['no_index']) ? 'checked' : ''; ?>>
                                                    <label class="form-check-label" for="no_index">
                                                        <i class="fas fa-eye-slash"></i> Запретить индексацию (no_index, nofollow)
                                                    </label>
                                                </div>
                                                <div class="form-text">
                                                    <i class="fas fa-info-circle"></i> Статья не будет добавлена в sitemap.xml и будет иметь мета-теги no_index, nofollow
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="mt-4 d-flex gap-2">
                                    <button type="submit" class="btn btn-save">
                                        <i class="fas fa-save"></i> Сохранить статью
                                    </button>
                                    <a href="articles.php" class="btn btn-cancel">
                                        <i class="fas fa-times"></i> Отмена
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Toolbar -->
                    <div class="toolbar">
                        <div class="filter-tabs">
                            <a href="?" class="filter-tab <?php echo (!isset($_GET['filter'])) ? 'active' : ''; ?>">
                                <span>Все</span>
                                <span class="count"><?php echo $totalCount; ?></span>
                            </a>
                            <a href="?filter=published" class="filter-tab <?php echo (isset($_GET['filter']) && $_GET['filter'] === 'published') ? 'active' : ''; ?>">
                                <span>Опубликованные</span>
                                <span class="count"><?php echo $db->fetchOne("SELECT COUNT(*) as count FROM articles WHERE status = 'published'")['count'] ?? 0; ?></span>
                            </a>
                            <a href="?filter=draft" class="filter-tab <?php echo (isset($_GET['filter']) && $_GET['filter'] === 'draft') ? 'active' : ''; ?>">
                                <span>Черновики</span>
                                <span class="count"><?php echo $db->fetchOne("SELECT COUNT(*) as count FROM articles WHERE status = 'draft'")['count'] ?? 0; ?></span>
                            </a>
                        </div>
                        <div class="toolbar-right">
                            <select class="per-page-select" onchange="location.href='?per_page=' + this.value">
                                <option value="10" <?php echo $perPage === 10 ? 'selected' : ''; ?>>10</option>
                                <option value="20" <?php echo $perPage === 20 ? 'selected' : ''; ?>>20</option>
                                <option value="50" <?php echo $perPage === 50 ? 'selected' : ''; ?>>50</option>
                                <option value="100" <?php echo $perPage === 100 ? 'selected' : ''; ?>>100</option>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Список статей -->
                    <div class="card dashboard-card">
                        <div class="card-body p-0">
                            <div class="articles-container">
                        <?php if (empty($articles)): ?>
                            <div class="empty-state">
                                <i class="fas fa-file-alt"></i>
                                <h4>Нет статей</h4>
                                <p>Создайте первую статью</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($articles as $page): ?>
                                <div class="page-row status-<?php echo $page['status']; ?>" onclick="window.location.href='?edit=<?php echo $page['id']; ?>'">
                                    <!-- Индикатор статуса -->
                                    <div class="page-status-icon <?php echo $page['status']; ?>"></div>
                                    
                                    <!-- Контент -->
                                    <div class="page-content">
                                        <div class="page-title">
                                            <?php echo htmlspecialchars($page['title']); ?>
                                        </div>
                                        <?php if ($page['short_content']): ?>
                                            <div class="page-short_content">
                                                <?php echo htmlspecialchars($page['short_content']); ?>
                                            </div>
                                        <?php endif; ?>
                                        <div class="page-short_content" style="margin-top: 4px;">
                                            <code style="background: #f0f2f5; padding: 2px 6px; border-radius: 4px; font-size: 11px;">
                                                <?php echo htmlspecialchars($page['slug']); ?>
                                            </code>
                                            <a href="<?php echo url('article.php?slug=' . $page['slug']); ?>" target="_blank" onclick="event.stopPropagation();" style="margin-left: 5px;">
                                                <i class="fas fa-external-link-alt"></i>
                                            </a>
                                        </div>
                                    </div>
                                    
                                    <!-- Meta Description -->
                                    <div class="page-meta-col">
                                        <?php if ($page['meta_description']): ?>
                                            <div style="font-size: 12px; color: #666; line-height: 1.4;">
                                                <?php echo htmlspecialchars(mb_substr($page['meta_description'], 0, 80)) . (mb_strlen($page['meta_description']) > 80 ? '...' : ''); ?>
                                            </div>
                                        <?php else: ?>
                                            <span style="color: #ccc; font-size: 12px; font-style: italic;">Не указано</span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <!-- Meta Keywords -->
                                    <div class="page-meta-col">
                                        <?php if ($page['meta_keywords']): ?>
                                            <div style="font-size: 12px; color: #666; line-height: 1.4;">
                                                <?php echo htmlspecialchars(mb_substr($page['meta_keywords'], 0, 60)) . (mb_strlen($page['meta_keywords']) > 60 ? '...' : ''); ?>
                                            </div>
                                        <?php else: ?>
                                            <span style="color: #ccc; font-size: 12px; font-style: italic;">Не указано</span>
                                        <?php endif; ?>
                                        <?php if ($page['no_index']): ?>
                                            <div style="margin-top: 4px;">
                                                <span style="background: #ffebee; color: #ef4444; padding: 2px 6px; border-radius: 4px; font-size: 10px; font-weight: 600;">
                                                    <i class="fas fa-eye-slash"></i> NoIndex
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <!-- Мета -->
                                    <div class="page-meta">
                                        <div class="page-meta-item">
                                            <i class="fas fa-calendar"></i>
                                            <strong>Создана:</strong>
                                            <?php echo date('d.m.Y H:i', strtotime($page['created_at'])); ?>
                                        </div>
                                        <?php if ($page['updated_at']): ?>
                                        <div class="page-meta-item">
                                            <i class="fas fa-clock"></i>
                                            <strong>Обновлена:</strong>
                                            <?php echo date('d.m.Y H:i', strtotime($page['updated_at'])); ?>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <!-- Действия -->
                                    <div class="page-actions">
                                        <a href="?edit=<?php echo $page['id']; ?>" class="btn-icon btn-edit" onclick="event.stopPropagation();" title="Редактировать">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form method="POST" style="display:inline;" onsubmit="event.stopPropagation(); return confirm('Удалить статью?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $page['id']; ?>">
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
                </div>
                    
                    <!-- Пагинация -->
                    <?php if ($totalArticles > 1): ?>
                    <div style="background: white; margin: 0 30px 30px 30px; padding: 20px; border-radius: 12px; box-shadow: 0 5px 25px rgba(0,0,0,0.12);">
                        <nav>
                            <ul class="pagination justify-content-center mb-0">
                                <?php if ($currentPage > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $currentPage - 1; ?>&per_page=<?php echo $perPage; ?>">
                                        Назад
                                    </a>
                                </li>
                                <?php endif; ?>
                                
                                <?php for ($i = 1; $i <= $totalArticles; $i++): ?>
                                <li class="page-item <?php echo $i === $currentPage ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>&per_page=<?php echo $perPage; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                                <?php endfor; ?>
                                
                                <?php if ($currentPage < $totalArticles): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $currentPage + 1; ?>&per_page=<?php echo $perPage; ?>">
                                        Вперед
                                    </a>
                                </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                    </div>
                    <?php endif; ?>
            <?php endif; ?>
            </div>
        </main>
    </div>

    <script src="/assets/vendor/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Quill JS -->
    <script src="/assets/vendor/quill/dist/quill.js"></script>
    <script>
        if(document.getElementById('editor')) {
        // Инициализация Quill редактора
        var quill = new Quill('#editor', {
            theme: 'snow',
            modules: {
                toolbar: [
                    [{ 'header': [1, 2, 3, 4, 5, 6, false] }],
                    ['bold', 'italic', 'underline', 'strike'],
                    [{ 'color': [] }, { 'background': [] }],
                    [{ 'list': 'ordered'}, { 'list': 'bullet' }],
                    [{ 'align': [] }],
                    ['link', 'image'],
                    ['blockquote', 'code-block'],
                    ['clean']
                ]
            },
            placeholder: 'Начните писать контент вашей статьи...'
        });

        // Сохранение контента перед отправкой формы
        document.getElementById('articleForm').addEventListener('submit', function(e) {
            document.getElementById('contentInput').value = quill.root.innerHTML;
        });

        // Автоматическая генерация slug из заголовка
        const titleInput = document.getElementById('title');
        const slugInput = document.getElementById('slug');
        
        if (titleInput && slugInput) {
            titleInput.addEventListener('input', function() {
                if (!slugInput.value || slugInput.dataset.auto !== 'false') {
                    slugInput.value = transliterate(this.value);
                    slugInput.dataset.auto = 'true';
                }
            });

            slugInput.addEventListener('input', function() {
                this.dataset.auto = 'false';
            });
        }

        function transliterate(text) {
            const ru = {
                'а': 'a', 'б': 'b', 'в': 'v', 'г': 'g', 'д': 'd', 'е': 'e', 'ё': 'e', 'ж': 'zh',
                'з': 'z', 'и': 'i', 'й': 'y', 'к': 'k', 'л': 'l', 'м': 'm', 'н': 'n', 'о': 'o',
                'п': 'p', 'р': 'r', 'с': 's', 'т': 't', 'у': 'u', 'ф': 'f', 'х': 'h', 'ц': 'ts',
                'ч': 'ch', 'ш': 'sh', 'щ': 'sch', 'ъ': '', 'ы': 'y', 'ь': '', 'э': 'e', 'ю': 'yu',
                'я': 'ya'
            };
            
            return text.toLowerCase()
                .split('')
                .map(char => ru[char] || char)
                .join('')
                .replace(/[^a-z0-9]+/g, '-')
                .replace(/^-+|-+$/g, '');
        }
    
        }
    </script>
</body>
</html>
