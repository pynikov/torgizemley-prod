<?php
require_once '../config/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireAuth();

$db = Database::getInstance();

// Получаем статистику для бейджей
$stats = [
    'participate_requests' => $db->fetchOne("SELECT COUNT(*) as count FROM contact_requests WHERE is_read = 0 AND request_type = 'participation'")['count'] ?? 0,
    'requests' => $db->fetchOne("SELECT COUNT(*) as count FROM contact_requests WHERE is_read = 0 AND request_type = 'contact'")['count'] ?? 0,
    'reviews' => $db->fetchOne("SELECT COUNT(*) as count FROM reviews WHERE status = 'pending'")['count'] ?? 0,
];

$success = '';
$error = '';

// Обработка действий
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update') {
        $id = $_POST['id'] ?? null;
        $url = trim($_POST['url'] ?? '');
        if($url!==''&&(!filter_var($url,FILTER_VALIDATE_URL)||!preg_match('~^https://~i',$url)))appAbort(422,'Укажите корректную HTTPS-ссылку.');
        
        if ($id && !empty($url)) {
            $db->execute("UPDATE social_links SET url = ? WHERE id = ?", [$url, $id]);
            $success = 'Ссылка успешно обновлена';
        }
    } elseif ($action === 'toggle') {
        $id = $_POST['id'] ?? null;
        if ($id) {
            $social = $db->fetchOne("SELECT is_active FROM social_links WHERE id = ?", [$id]);
            $new_status = $social['is_active'] ? 0 : 1;
            $db->execute("UPDATE social_links SET is_active = ? WHERE id = ?", [$new_status, $id]);
            $success = 'Статус изменен';
        }
    }
}

// Получение списка социальных сетей
$socialLinks = $db->fetchAll("SELECT * FROM social_links ORDER BY sort_order");
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Социальные сети - Админ панель</title>
    <link href="/assets/vendor/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="<?php echo url('assets/css/admin.css'); ?>">
    <link rel="icon" type="image/png" href="<?php echo url('favicon.php'); ?>">
    <link rel="icon" type="image/x-icon" href="<?php echo url('assets/images/favicon.ico'); ?>">
    <style>
        .social-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
            border: 1px solid #e0f7fa;
            margin-bottom: 30px;
            overflow: hidden;
        }
        
        .social-card-header {
            background: linear-gradient(135deg, #00bcd4 0%, #0097a7 100%);
            color: white;
            padding: 20px 30px;
            border-bottom: none;
        }
        
        .social-card-header h5 {
            margin: 0;
            font-size: 18px;
            font-weight: 700;
        }
        
        .social-card-body {
            padding: 30px;
        }
        
        .form-label {
            font-size: 13px;
            font-weight: 600;
            color: #0d5268;
            margin-bottom: 8px;
        }
        
        .form-control {
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            padding: 10px 15px;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            border-color: #00bcd4;
            box-shadow: 0 0 0 0.2rem rgba(0, 188, 212, 0.15);
        }
        
        .btn-save {
            background: linear-gradient(135deg, #00bcd4 0%, #0097a7 100%);
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 13px;
            transition: all 0.3s;
        }
        
        .btn-save:hover {
            background: linear-gradient(135deg, #0097a7 0%, #00838f 100%);
            box-shadow: 0 4px 12px rgba(0, 188, 212, 0.4);
            transform: translateY(-2px);
            color: white;
        }
        
        .table {
            font-size: 14px;
        }
        
        .table thead th {
            background: #f8feff;
            color: #0d5268;
            font-weight: 600;
            font-size: 13px;
            border-bottom: 2px solid #e0f7fa;
        }
        
        .table tbody td {
            color: #666;
            font-size: 14px;
            vertical-align: middle;
        }
        
        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 24px;
        }
        
        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        
        .toggle-slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: 0.4s;
            border-radius: 24px;
        }
        
        .toggle-slider:before {
            position: absolute;
            content: "";
            height: 18px;
            width: 18px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            transition: 0.4s;
            border-radius: 50%;
        }
        
        .toggle-switch input:checked + .toggle-slider {
            background-color: #00bcd4;
        }
        
        .toggle-switch input:checked + .toggle-slider:before {
            transform: translateX(26px);
        }
        
        .btn-toggle {
            background: white;
            color: #0d5268;
            border: 2px solid #e0f7fa;
            padding: 7px 20px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 13px;
            transition: all 0.3s;
            width: 110px;
            display: inline-block;
            text-align: center;
            line-height: 1.5;
        }
        
        .btn-toggle:hover {
            background: #ff9800;
            color: white;
            border-color: #ff9800;
            transform: translateY(-2px);
        }
        
        .table .badge {
            padding: 7px 20px;
            font-size: 13px;
            font-weight: 600;
            width: 110px;
            display: inline-block;
            text-align: center;
            border-radius: 6px;
            line-height: 1.5;
        }
        
        .table .badge.bg-success {
            background: #4caf50 !important;
        }
        
        .table .badge.bg-secondary {
            background: #9e9e9e !important;
        }
        
        .input-group {
            gap: 10px;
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
                        <i class="fas fa-share-alt"></i> Социальные сети
                    </h1>
                    <p style="margin: 0; opacity: 0.9; font-size: 14px;">
                        Управление ссылками на социальные сети
                    </p>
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

                <div class="social-card">
                    <div class="social-card-header">
                        <h5><i class="fas fa-link"></i> Управление ссылками на социальные сети</h5>
                    </div>
                    <div class="social-card-body">
                        <p style="color: #666; font-size: 14px; margin-bottom: 20px;">Здесь вы можете настроить ссылки на ваши страницы в социальных сетях. Они будут отображаться в шапке и подвале сайта.</p>
                        
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th width="60">Иконка</th>
                                        <th width="150">Название</th>
                                        <th>Ссылка</th>
                                        <th width="140">Статус</th>
                                        <th width="140">Действия</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($socialLinks as $social): ?>
                                        <tr>
                                            <td class="text-center">
                                                <i class="<?php echo htmlspecialchars($social['icon']); ?> fa-2x" style="color: #0d5268;"></i>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($social['name']); ?></strong>
                                            </td>
                                            <td>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="action" value="update">
                                                    <input type="hidden" name="id" value="<?php echo $social['id']; ?>">
                                                    <div class="input-group">
                                                        <input type="url" name="url" class="form-control" 
                                                               value="<?php echo htmlspecialchars($social['url']); ?>" 
                                                               placeholder="https://..." required>
                                                        <button type="submit" class="btn-save">
                                                            <i class="fas fa-save"></i> Сохранить
                                                        </button>
                                                    </div>
                                                </form>
                                            </td>
                                            <td>
                                                <?php if ($social['is_active']): ?>
                                                    <span class="badge bg-success">Активна</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Отключена</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="action" value="toggle">
                                                    <input type="hidden" name="id" value="<?php echo $social['id']; ?>">
                                                    <button type="submit" class="btn-toggle" title="Изменить статус">
                                                        <i class="fas fa-<?php echo $social['is_active'] ? 'eye-slash' : 'eye'; ?>"></i>
                                                        <?php echo $social['is_active'] ? 'Скрыть' : 'Показать'; ?>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="alert alert-info mt-4">
                            <i class="fas fa-info-circle"></i>
                            <strong>Подсказка:</strong> Введите полные URL-адреса ваших страниц в социальных сетях. 
                            Например: <code>https://vk.com/your_group</code> или <code>https://t.me/your_channel</code>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="/assets/vendor/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
