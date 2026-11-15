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
$tab = $_GET['tab'] ?? 'snapshot';

// Путь к снимку файлов
$snapshotFile = PRIVATE_PATH . 'security/file_snapshot.json';
$snapshotDir = dirname($snapshotFile);

// Создаем директорию если не существует
if (!PUBLIC_DEMO && !file_exists($snapshotDir)) {
    mkdir($snapshotDir, 0700, true);
}

// Функция создания снимка файлов
function createFileSnapshot($path, $excludeDirs = []) {
    $snapshot = [];
    $excludeDirs = array_merge($excludeDirs, ['.git', 'node_modules', 'vendor', '.idea', 'var', 'uploads']);
    
    // Список файлов для исключения (не директорий!)
    $excludeFiles = [
        'admin/data/file_snapshot.json',
        'admin/fix_permissions.php',
        'admin/fix_permissions_web.php'
    ];
    
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );
    
    foreach ($iterator as $file) {
        if ($file->isDir()) continue;
        
        if($file->isLink())continue;
        $filePath = $file->getPathname();
        $relativePath = str_replace($path, '', $filePath);
        $relativePath = ltrim($relativePath, '/');
        
        // Пропускаем исключенные директории
        $skip = false;
        foreach ($excludeDirs as $excludeDir) {
            if (strpos($relativePath, $excludeDir . '/') === 0 || strpos($relativePath, $excludeDir) === 0) {
                $skip = true;
                break;
            }
        }
        
        if ($skip) continue;
        
        // Пропускаем исключенные файлы
        foreach ($excludeFiles as $excludeFile) {
            if ($relativePath === $excludeFile) {
                $skip = true;
                break;
            }
        }
        
        if ($skip) continue;
        
        $snapshot[$relativePath] = [
            'hash' => hash_file('sha256',$filePath),
            'size' => $file->getSize(),
            'modified' => $file->getMTime(),
            'permissions' => substr(sprintf('%o', $file->getPerms()), -4)
        ];
    }
    
    return $snapshot;
}

// Функция проверки прав доступа
function checkPermissions($path) {
    $results = [];
    $recommendedPerms = [
        'config/' => '0755',
        'uploads/' => '0755',
        'admin/data/' => '0755',
        '.htaccess' => '0644',
        'config/config.php' => '0644',
    ];
    
    // Убираем все исключения - показываем все файлы проекта
    $excludePaths = [];
    
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );
    
    foreach ($iterator as $file) {
        if($file->isLink())continue;
        $filePath = $file->getPathname();
        $relativePath = str_replace($path, '', $filePath);
        $relativePath = ltrim($relativePath, '/');
        
        // Пропускаем исключенные пути
        $skip = false;
        foreach ($excludePaths as $excludePath) {
            if (strpos($relativePath, $excludePath) === 0) {
                $skip = true;
                break;
            }
        }
        if ($skip) continue;
        
        $currentPerms = substr(sprintf('%o', $file->getPerms()), -4);
        
        // Определяем рекомендуемые права
        $recommended = $file->isDir() ? '0755' : '0644';
        foreach ($recommendedPerms as $pattern => $perm) {
            if (strpos($relativePath . '/', $pattern) === 0 || $relativePath === rtrim($pattern, '/')) {
                $recommended = $perm;
                break;
            }
        }
        
        $isCorrect = $file->isDir() ? in_array($currentPerms,['0700','0750','0755'],true) : in_array($currentPerms,['0600','0640','0644'],true);
        if(in_array($relativePath,['resources/installed.json','resources/install.lock','resources/runtime.php'],true)){$recommended='0600';$isCorrect=$currentPerms==='0600';}
        if(str_starts_with($relativePath,'var/private')){$recommended=$file->isDir()?'0700':'0600';$isCorrect=$currentPerms===$recommended;}
        
        // Показываем ВСЕ файлы и папки (правильные и неправильные)
        $results[] = [
            'path' => $relativePath,
            'current' => $currentPerms,
            'recommended' => $recommended,
            'correct' => $isCorrect,
            'type' => $file->isDir() ? 'dir' : 'file'
        ];
    }
    
    return $results;
}

// Обработка действий
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create_snapshot') {
        try {
            $snapshot = createFileSnapshot(ROOT_PATH);
            $temporary=tempnam($snapshotDir,'snapshot-');chmod($temporary,0600);file_put_contents($temporary,json_encode($snapshot,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));if(!rename($temporary,$snapshotFile))throw new RuntimeException('Не удалось сохранить снимок.');
            $success = 'Снимок файловой системы успешно создан. Всего файлов: ' . count($snapshot);
        } catch (Exception $e) {
            $error = 'Ошибка создания снимка: ' . $e->getMessage();
        }
    }
    
    if ($action === 'fix_permissions') {
        try {
            $fixedCount = 0;
            $errorCount = 0;
            $errors = [];
            $permissionsToFix = checkPermissions(ROOT_PATH);
            
            foreach ($permissionsToFix as $perm) {
                if (!$perm['correct']) {
                    // Убираем дублирование слеша
                    $cleanPath = ltrim($perm['path'], '/');
                    $fullPath = rtrim(ROOT_PATH, '/') . '/' . $cleanPath;
                    
                    // Проверяем, существует ли файл
                    if (!file_exists($fullPath)) {
                        $errors[] = "Файл не найден: {$cleanPath}";
                        $errorCount++;
                        continue;
                    }
                    
                    // Преобразуем строку прав в восьмеричное число
                    $recommendedOctal = octdec($perm['recommended']);
                    
                    // Пытаемся изменить права
                    if (@chmod($fullPath, $recommendedOctal)) {
                        $fixedCount++;
                    } else {
                        $errorCount++;
                        $fileOwner = function_exists('posix_getpwuid') ? (posix_getpwuid(@fileowner($fullPath))['name'] ?? 'unknown') : 'unknown';
                        $errors[] = "{$cleanPath} (владелец: {$fileOwner})";
                    }
                }
            }
            
            if ($errorCount > 0) {
                $errorList = '<ul style="margin: 10px 0; padding-left: 20px;">';
                foreach (array_slice($errors, 0, 10) as $error) {
                    $errorList .= '<li style="color: #666;">' . htmlspecialchars($error) . '</li>';
                }
                $errorList .= '</ul>';
                
                if (count($errors) > 10) {
                    $errorList .= '<p style="margin: 5px 0; color: #999;">... и еще ' . (count($errors) - 10) . ' файлов</p>';
                }
                
                $success = "<strong>Результат:</strong> исправлено {$fixedCount}, ошибок {$errorCount}." . $errorList;
                
                if ($errorCount > 0 && $fixedCount == 0) {
                    $success .= '<p style="margin-top: 10px;"><strong>💡 Совет:</strong> Проверьте, что веб-сервер работает от имени владельца файлов или запустите CLI скрипт из терминала.</p>';
                }
            } else {
                $success = "✅ Успешно исправлено прав доступа: {$fixedCount}";
            }
        } catch (Exception $e) {
            $error = 'Ошибка исправления прав: ' . $e->getMessage();
        }
    }
}

// Загрузка текущего снимка
$currentSnapshot = [];
if (file_exists($snapshotFile)) {
    $currentSnapshot = json_decode(file_get_contents($snapshotFile), true);
}

// Сравнение с текущим состоянием
$changes = [];
if (!empty($currentSnapshot)) {
    $current = createFileSnapshot(ROOT_PATH);
    
    // Файлы, которые нужно игнорировать при сравнении
    $ignoreFiles = [
        'admin/data/file_snapshot.json',
        'admin/fix_permissions.php',
        'admin/fix_permissions_web.php'
    ];
    
    // Найти измененные и новые файлы
    foreach ($current as $path => $data) {
        // Пропускаем игнорируемые файлы
        if (in_array($path, $ignoreFiles)) {
            continue;
        }
        
        if (!isset($currentSnapshot[$path])) {
            $changes[] = [
                'path' => $path,
                'type' => 'new',
                'message' => 'Новый файл'
            ];
        } elseif ($currentSnapshot[$path]['hash'] !== $data['hash']) {
            $changes[] = [
                'path' => $path,
                'type' => 'modified',
                'message' => 'Файл изменен',
                'old_modified' => date('Y-m-d H:i:s', $currentSnapshot[$path]['modified']),
                'new_modified' => date('Y-m-d H:i:s', $data['modified'])
            ];
        }
    }
    
    // Найти удаленные файлы
    foreach ($currentSnapshot as $path => $data) {
        // Пропускаем игнорируемые файлы
        if (in_array($path, $ignoreFiles)) {
            continue;
        }
        
        if (!isset($current[$path])) {
            $changes[] = [
                'path' => $path,
                'type' => 'deleted',
                'message' => 'Файл удален'
            ];
        }
    }
}

// Проверка прав доступа
$permissionsCheck = checkPermissions(ROOT_PATH);

// Получение логов доступа
$accessLogs = $db->fetchAll("SELECT * FROM admin_access_log ORDER BY created_at DESC LIMIT 100");

?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Безопасность - Админ панель</title>
    <link href="/assets/vendor/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="<?php echo url('assets/css/admin.css'); ?>">
    <link rel="icon" type="image/png" href="<?php echo url('favicon.php'); ?>">
    <link rel="icon" type="image/x-icon" href="<?php echo url('assets/images/favicon.ico'); ?>">
    <style>
        .security-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
            border: 1px solid #e0f7fa;
            margin-bottom: 30px;
            overflow: hidden;
        }
        
        .security-card-header {
            background: linear-gradient(135deg, #00bcd4 0%, #0097a7 100%);
            color: white;
            padding: 20px 30px;
            border-bottom: none;
        }
        
        .security-card-header h5 {
            margin: 0;
            font-size: 18px;
            font-weight: 700;
        }
        
        .security-card-body {
            padding: 30px;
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
            font-size: 13px;
            vertical-align: middle;
        }
        
        .btn-create-snapshot {
            background: linear-gradient(135deg, #00bcd4 0%, #0097a7 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .btn-create-snapshot:hover {
            background: linear-gradient(135deg, #0097a7 0%, #00838f 100%);
            box-shadow: 0 6px 16px rgba(0, 188, 212, 0.4);
            transform: translateY(-2px);
            color: white;
        }
        
        .nav-tabs .nav-link {
            color: #0d5268;
            font-weight: 600;
            border: none;
            border-bottom: 3px solid transparent;
        }
        
        .nav-tabs .nav-link:hover {
            border-color: transparent;
            color: #00bcd4;
        }
        
        .nav-tabs .nav-link.active {
            color: #00bcd4;
            border-color: #00bcd4;
            background: transparent;
        }
        
        .badge-new {
            background: #4caf50;
            color: white;
        }
        
        .badge-modified {
            background: #ff9800;
            color: white;
        }
        
        .badge-deleted {
            background: #f44336;
            color: white;
        }
        
        .badge-correct {
            background: #4caf50;
            color: white;
        }
        
        .badge-incorrect {
            background: #f44336;
            color: white;
        }
        
        .badge-success-log {
            background: #4caf50;
            color: white;
        }
        
        .badge-failed-log {
            background: #f44336;
            color: white;
        }
        
        .stat-box {
            background: #f8feff;
            padding: 20px;
            border-radius: 8px;
            border-left: 4px solid #00bcd4;
            margin-bottom: 20px;
        }
        
        .stat-box h3 {
            font-size: 32px;
            font-weight: 700;
            color: #0d5268;
            margin: 0;
        }
        
        .stat-box p {
            margin: 0;
            color: #666;
            font-size: 14px;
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
                        <i class="fas fa-shield-alt"></i> Безопасность
                    </h1>
                    <p style="margin: 0; opacity: 0.9; font-size: 14px;">
                        Мониторинг файлов, проверка прав доступа и логи входа
                    </p>
                </div>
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

                <!-- Табы -->
                <ul class="nav nav-tabs mb-4">
                    <li class="nav-item">
                        <a class="nav-link <?php echo $tab === 'snapshot' ? 'active' : ''; ?>" href="?tab=snapshot">
                            <i class="fas fa-camera"></i> Снимок файлов
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $tab === 'permissions' ? 'active' : ''; ?>" href="?tab=permissions">
                            <i class="fas fa-lock"></i> Права доступа
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $tab === 'errors' ? 'active' : ''; ?>" href="?tab=errors">
                            <i class="fas fa-exclamation-triangle"></i> Журнал ошибок
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $tab === 'logs' ? 'active' : ''; ?>" href="?tab=logs">
                            <i class="fas fa-history"></i> Логи доступа
                        </a>
                    </li>
                </ul>

                <?php if ($tab === 'snapshot'): ?>
                    <!-- Снимок файлов -->
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <div class="stat-box">
                                <h3><?php echo count($currentSnapshot); ?></h3>
                                <p>Файлов в снимке</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="stat-box" style="border-left-color: <?php echo count($changes) > 0 ? '#f44336' : '#4caf50'; ?>;">
                                <h3><?php echo count($changes); ?></h3>
                                <p>Изменений обнаружено</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="stat-box" style="border-left-color: #ff9800;">
                                <h3><?php echo file_exists($snapshotFile) ? date('d.m.Y H:i', filemtime($snapshotFile)) : 'Нет'; ?></h3>
                                <p>Последний снимок</p>
                            </div>
                        </div>
                    </div>

                    <div class="security-card">
                        <div class="security-card-header">
                            <div class="d-flex justify-content-between align-items-center">
                                <h5><i class="fas fa-camera"></i> Мониторинг файловой системы</h5>
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="action" value="create_snapshot">
                                    <button type="submit" class="btn-create-snapshot">
                                        <i class="fas fa-sync"></i> Создать новый снимок
                                    </button>
                                </form>
                            </div>
                        </div>
                        <div class="security-card-body">
                            <?php if (empty($currentSnapshot)): ?>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle"></i> Снимок файловой системы еще не создан. Нажмите кнопку выше для создания первого снимка.
                                </div>
                            <?php elseif (empty($changes)): ?>
                                <div class="alert alert-success">
                                    <i class="fas fa-check-circle"></i> Изменений не обнаружено. Все файлы соответствуют снимку.
                                </div>
                            <?php else: ?>
                                <div class="alert alert-warning">
                                    <i class="fas fa-exclamation-triangle"></i> Обнаружено <?php echo count($changes); ?> изменений в файловой системе!
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Файл</th>
                                                <th>Тип изменения</th>
                                                <th>Детали</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($changes as $change): ?>
                                                <tr>
                                                    <td><code><?php echo htmlspecialchars($change['path']); ?></code></td>
                                                    <td>
                                                        <span class="badge badge-<?php echo $change['type']; ?>">
                                                            <?php 
                                                            $labels = ['new' => 'Новый', 'modified' => 'Изменен', 'deleted' => 'Удален'];
                                                            echo $labels[$change['type']]; 
                                                            ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <?php if (isset($change['old_modified'])): ?>
                                                            <?php echo $change['old_modified']; ?> → <?php echo $change['new_modified']; ?>
                                                        <?php else: ?>
                                                            <?php echo $change['message']; ?>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($tab === 'permissions'): ?>
                    <!-- Права доступа -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="stat-box">
                                <h3><?php echo count($permissionsCheck); ?></h3>
                                <p>Проверено файлов и папок</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="stat-box" style="border-left-color: #f44336;">
                                <h3><?php echo count(array_filter($permissionsCheck, fn($p) => !$p['correct'])); ?></h3>
                                <p>Некорректных прав</p>
                            </div>
                        </div>
                    </div>

                    <div class="security-card">
                        <div class="security-card-header">
                            <div class="d-flex justify-content-between align-items-center">
                                <h5><i class="fas fa-lock"></i> Проверка прав доступа</h5>
                                <?php if (count(array_filter($permissionsCheck, fn($p) => !$p['correct'])) > 0): ?>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Вы уверены, что хотите автоматически исправить права доступа на всех файлах?');">
                                        <input type="hidden" name="action" value="fix_permissions">
                                        <button type="submit" class="btn-create-snapshot">
                                            <i class="fas fa-wrench"></i> Исправить все права
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="security-card-body">
                            <div class="alert alert-info mb-4">
                                <strong>Рекомендации:</strong>
                                <ul class="mb-0 mt-2">
                                    <li>Файлы: <code>0644</code> (владелец: чтение+запись, остальные: только чтение)</li>
                                    <li>Папки: <code>0755</code> (владелец: полный доступ, остальные: чтение+выполнение)</li>
                                    <li>Конфиги: <code>0644</code> или <code>0640</code> для максимальной безопасности</li>
                                </ul>
                            </div>
                            
                            <?php if (count(array_filter($permissionsCheck, fn($p) => !$p['correct'])) > 0): ?>
                                <div class="alert alert-warning mb-4">
                                    <strong><i class="fas fa-exclamation-triangle"></i> Если веб-интерфейс не может исправить права:</strong>
                                    
                                    <p class="mt-3 mb-2"><strong>Вариант 1: Веб-интерфейс</strong></p>
                                    <p>
                                        <a href="fix_permissions_web.php" target="_blank" class="btn btn-warning">
                                            <i class="fas fa-external-link-alt"></i> Открыть веб-скрипт исправления
                                        </a>
                                    </p>
                                    <small class="text-muted">После использования удалите файл fix_permissions_web.php!</small>
                                    
                                    <hr style="margin: 20px 0;">
                                    
                                    <p class="mb-2"><strong>Вариант 2: Командная строка</strong></p>
                                    <div style="background: #2d2d2d; color: #f8f8f2; padding: 15px; border-radius: 8px; font-family: 'Courier New', monospace; margin-bottom: 10px;">
                                        <code style="color: #50fa7b;">php <?php echo ROOT_PATH; ?>admin/fix_permissions.php</code>
                                    </div>
                                    <p class="mb-0">Или с правами администратора:</p>
                                    <div style="background: #2d2d2d; color: #f8f8f2; padding: 15px; border-radius: 8px; font-family: 'Courier New', monospace;">
                                        <code style="color: #ff5555;">sudo</code> <code style="color: #50fa7b;">php <?php echo ROOT_PATH; ?>admin/fix_permissions.php</code>
                                    </div>
                                    <p class="mt-2 mb-0"><small class="text-muted">💡 Команды уже содержат полный путь - можно запускать из любой директории</small></p>
                                </div>
                            <?php endif; ?>
                            
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Путь</th>
                                            <th>Тип</th>
                                            <th>Текущие права</th>
                                            <th>Рекомендуемые</th>
                                            <th>Статус</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($permissionsCheck as $perm): ?>
                                            <tr>
                                                <td><code><?php echo htmlspecialchars($perm['path']); ?></code></td>
                                                <td>
                                                    <i class="fas fa-<?php echo $perm['type'] === 'dir' ? 'folder' : 'file'; ?>"></i>
                                                    <?php echo $perm['type'] === 'dir' ? 'Папка' : 'Файл'; ?>
                                                </td>
                                                <td><code><?php echo $perm['current']; ?></code></td>
                                                <td><code><?php echo $perm['recommended']; ?></code></td>
                                                <td>
                                                    <span class="badge badge-<?php echo $perm['correct'] ? 'correct' : 'incorrect'; ?>">
                                                        <?php echo $perm['correct'] ? 'ОК' : 'Требует изменения'; ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($tab === 'errors'): ?>
                    <!-- Журнал ошибок -->
                    <?php
                    // Получаем фильтры
                    $filterType = $_GET['filter_type'] ?? '';
                    $filterPeriod = $_GET['filter_period'] ?? '24h';
                    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
                    $perPage = 50;
                    $offset = ($page - 1) * $perPage;
                    
                    // Формируем WHERE для фильтров
                    $whereConditions = [];
                    $params = [];
                    
                    if ($filterType) {
                        $whereConditions[] = "error_type = :type";
                        $params[':type'] = $filterType;
                    }
                    
                    // Фильтр по периоду
                    switch ($filterPeriod) {
                        case '1h':
                            $whereConditions[] = "timestamp >= DATE_SUB(NOW(), INTERVAL 1 HOUR)";
                            break;
                        case '24h':
                            $whereConditions[] = "timestamp >= DATE_SUB(NOW(), INTERVAL 24 HOUR)";
                            break;
                        case '7d':
                            $whereConditions[] = "timestamp >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
                            break;
                        case '30d':
                            $whereConditions[] = "timestamp >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
                            break;
                    }
                    
                    $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
                    
                    $countSql = "SELECT COUNT(*) as total FROM error_logs $whereClause";
                    $totalErrors = $db->fetchOne($countSql, $params)['total'] ?? 0;
                    $totalPages = max(1,(int)ceil($totalErrors / $perPage));
                    $page=min(max(1,(int)$page),$totalPages);$offset=($page-1)*$perPage;
                    $errorsSql = "SELECT * FROM error_logs $whereClause ORDER BY timestamp DESC LIMIT $perPage OFFSET $offset";
                    $errors = $db->fetchAll($errorsSql, $params);

                    // Статистика по типам
                    $typeStatsSql = "SELECT error_type, COUNT(*) as count FROM error_logs ";
                    if ($filterPeriod !== 'all') {
                        $interval = match($filterPeriod) {
                            '1h' => '1 HOUR',
                            '24h' => '24 HOUR',
                            '7d' => '7 DAY',
                            '30d' => '30 DAY',
                            default => '24 HOUR'
                        };
                        $typeStatsSql .= "WHERE timestamp >= DATE_SUB(NOW(), INTERVAL $interval) ";
                    }
                    $typeStatsSql .= "GROUP BY error_type ORDER BY count DESC";
                    $typeStats = $db->fetchAll($typeStatsSql);
                    ?>
                    
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="stat-box" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                                <h3><?php echo number_format($totalErrors); ?></h3>
                                <p>Всего ошибок</p>
                            </div>
                        </div>
                        <div class="col-md-9">
                            <div class="security-card">
                                <div class="security-card-body">
                                    <h5>Статистика по типам:</h5>
                                    <div class="row">
                                        <?php foreach ($typeStats as $stat): ?>
                                            <div class="col-md-3">
                                                <span class="badge badge-<?php 
                                                    $badgeClass = 'secondary';
                                                    if (in_array($stat['error_type'], ['FATAL_ERROR', 'FATAL', 'ERROR', 'CORE_ERROR', 'EXCEPTION', 'PARSE_ERROR'])) {
                                                        $badgeClass = 'danger';
                                                    } elseif (in_array($stat['error_type'], ['WARNING', 'USER_WARNING'])) {
                                                        $badgeClass = 'warning';
                                                    } elseif (in_array($stat['error_type'], ['NOTICE', 'USER_NOTICE'])) {
                                                        $badgeClass = 'info';
                                                    }
                                                    echo $badgeClass;
                                                ?>-log" style="font-size: 14px;">
                                                    <?php echo htmlspecialchars($stat['error_type']); ?>: <?php echo $stat['count']; ?>
                                                </span>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Фильтры -->
                    <div class="security-card mb-4">
                        <div class="security-card-body">
                            <form method="GET" class="row g-3">
                                <input type="hidden" name="tab" value="errors">
                                
                                <div class="col-md-3">
                                    <label class="form-label">Тип ошибки:</label>
                                    <select name="filter_type" class="form-select">
                                        <option value="">Все типы</option>
                                        <?php foreach ($typeStats as $stat): ?>
                                            <option value="<?php echo htmlspecialchars($stat['error_type']); ?>" 
                                                <?php echo $filterType === $stat['error_type'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($stat['error_type']); ?> (<?php echo $stat['count']; ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="col-md-3">
                                    <label class="form-label">Период:</label>
                                    <select name="filter_period" class="form-select">
                                        <option value="1h" <?php echo $filterPeriod === '1h' ? 'selected' : ''; ?>>Последний час</option>
                                        <option value="24h" <?php echo $filterPeriod === '24h' ? 'selected' : ''; ?>>Последние 24 часа</option>
                                        <option value="7d" <?php echo $filterPeriod === '7d' ? 'selected' : ''; ?>>Последние 7 дней</option>
                                        <option value="30d" <?php echo $filterPeriod === '30d' ? 'selected' : ''; ?>>Последние 30 дней</option>
                                        <option value="all" <?php echo $filterPeriod === 'all' ? 'selected' : ''; ?>>Все время</option>
                                    </select>
                                </div>
                                
                                <div class="col-md-3 d-flex align-items-end">
                                    <button type="submit" class="btn btn-primary me-2">
                                        <i class="fas fa-filter"></i> Применить
                                    </button>
                                    <a href="?tab=errors" class="btn btn-secondary">
                                        <i class="fas fa-times"></i> Сбросить
                                    </a>
                                </div>
                                
                                <div class="col-md-3 d-flex align-items-end justify-content-end">
                                    <form method="POST" action="?tab=errors" onsubmit="return confirm('Удалить все записи журнала ошибок?');">
                                        <button type="submit" name="clear_errors" class="btn btn-danger">
                                            <i class="fas fa-trash"></i> Очистить журнал
                                        </button>
                                    </form>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                    <?php
                    // Обработка очистки журнала
                    if (isset($_POST['clear_errors'])) {
                        $db->execute("TRUNCATE TABLE error_logs");
                        echo '<div class="alert alert-success"><i class="fas fa-check"></i> Журнал ошибок очищен.</div>';
                        echo '<script>setTimeout(() => window.location.href = "?tab=errors", 1500);</script>';
                    }
                    ?>
                    
                    <!-- Таблица ошибок -->
                    <div class="security-card">
                        <div class="security-card-header">
                            <h3><i class="fas fa-exclamation-triangle"></i> Журнал ошибок PHP и Apache</h3>
                        </div>
                        <div class="security-card-body">
                            <?php if (empty($errors)): ?>
                                <div class="alert alert-success">
                                    <i class="fas fa-check-circle"></i> Ошибок не обнаружено!
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th style="width: 140px;">Дата/Время</th>
                                                <th style="width: 120px;">Тип</th>
                                                <th>Сообщение</th>
                                                <th style="width: 250px;">Файл</th>
                                                <th style="width: 60px;">Строка</th>
                                                <th style="width: 120px;">IP</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($errors as $error): ?>
                                                <tr style="cursor: pointer;" data-bs-toggle="collapse" data-bs-target="#error-<?php echo $error['id']; ?>">
                                                    <td><?php echo date('d.m.Y H:i:s', strtotime($error['timestamp'])); ?></td>
                                                    <td>
                                                        <span class="badge badge-<?php 
                                                            $badgeClass = 'secondary';
                                                            if (in_array($error['error_type'], ['FATAL_ERROR', 'FATAL', 'ERROR', 'CORE_ERROR', 'EXCEPTION', 'PARSE_ERROR'])) {
                                                                $badgeClass = 'danger';
                                                            } elseif (in_array($error['error_type'], ['WARNING', 'USER_WARNING'])) {
                                                                $badgeClass = 'warning';
                                                            } elseif (in_array($error['error_type'], ['NOTICE', 'USER_NOTICE'])) {
                                                                $badgeClass = 'info';
                                                            }
                                                            echo $badgeClass;
                                                        ?>-log">
                                                            <?php echo htmlspecialchars($error['error_type']); ?>
                                                        </span>
                                                    </td>
                                                    <td style="max-width: 400px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                                        <strong><?php echo htmlspecialchars($error['error_message']); ?></strong>
                                                    </td>
                                                    <td style="font-size: 11px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?php echo htmlspecialchars($error['error_file']); ?>">
                                                        <?php echo htmlspecialchars(basename($error['error_file'])); ?>
                                                    </td>
                                                    <td><code><?php echo $error['error_line']; ?></code></td>
                                                    <td><code><?php echo htmlspecialchars($error['user_ip']); ?></code></td>
                                                </tr>
                                                <tr class="collapse" id="error-<?php echo $error['id']; ?>">
                                                    <td colspan="6" style="background: #f8f9fa; padding: 20px;">
                                                        <div class="row">
                                                            <div class="col-md-6">
                                                                <p><strong>Полный путь к файлу:</strong><br>
                                                                <code><?php echo htmlspecialchars($error['error_file']); ?></code></p>
                                                                
                                                                <p><strong>Request URI:</strong><br>
                                                                <code><?php echo htmlspecialchars($error['request_uri']); ?></code></p>
                                                                
                                                                <p><strong>User Agent:</strong><br>
                                                                <code style="font-size: 11px;"><?php echo htmlspecialchars($error['user_agent']); ?></code></p>
                                                            </div>
                                                            <div class="col-md-6">
                                                                <?php if ($error['stack_trace']): ?>
                                                                    <p><strong>Stack Trace:</strong></p>
                                                                    <pre style="background: #fff; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 11px; max-height: 300px; overflow-y: auto;"><?php echo htmlspecialchars($error['stack_trace']); ?></pre>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                
                                <!-- Пагинация -->
                                <?php if ($totalPages > 1): ?>
                                    <nav class="mt-4">
                                        <ul class="pagination justify-content-center">
                                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                                    <a class="page-link" href="?tab=errors&page=<?php echo $i; ?>&filter_type=<?php echo urlencode($filterType); ?>&filter_period=<?php echo urlencode($filterPeriod); ?>">
                                                        <?php echo $i; ?>
                                                    </a>
                                                </li>
                                            <?php endfor; ?>
                                        </ul>
                                    </nav>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($tab === 'logs'): ?>
                    <!-- Логи доступа -->
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <div class="stat-box">
                                <h3><?php echo count($accessLogs); ?></h3>
                                <p>Записей в логе</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="stat-box" style="border-left-color: #4caf50;">
                                <h3><?php echo count(array_filter($accessLogs, fn($l) => $l['status'] === 'success')); ?></h3>
                                <p>Успешных входов</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="stat-box" style="border-left-color: #f44336;">
                                <h3><?php echo count(array_filter($accessLogs, fn($l) => $l['status'] === 'failed')); ?></h3>
                                <p>Неудачных попыток</p>
                            </div>
                        </div>
                    </div>

                    <div class="security-card">
                        <div class="security-card-header">
                            <h5><i class="fas fa-history"></i> Логи доступа в админ-панель</h5>
                        </div>
                        <div class="security-card-body">
                            <?php if (empty($accessLogs)): ?>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle"></i> Логов доступа пока нет.
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Дата/Время</th>
                                                <th>Логин</th>
                                                <th>IP адрес</th>
                                                <th>Реферер</th>
                                                <th>User Agent</th>
                                                <th>Статус</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($accessLogs as $log): ?>
                                                <tr class="<?php echo $log['status'] === 'failed' ? 'table-danger' : ''; ?>">
                                                    <td><?php echo date('d.m.Y H:i:s', strtotime($log['created_at'])); ?></td>
                                                    <td><strong><?php echo htmlspecialchars($log['username']); ?></strong></td>
                                                    <td><code><?php echo htmlspecialchars($log['ip_address']); ?></code></td>
                                                    <td style="max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?php echo htmlspecialchars($log['referer'] ?? ''); ?>">
                                                        <?php 
                                                        if (!empty($log['referer'])) {
                                                            $refererHost = parse_url($log['referer'], PHP_URL_HOST);
                                                            echo htmlspecialchars($refererHost ? $refererHost : $log['referer']);
                                                        } else {
                                                            echo '<span style="color: #999;">Прямой вход</span>';
                                                        }
                                                        ?>
                                                    </td>
                                                    <td style="max-width: 250px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?php echo htmlspecialchars($log['user_agent']); ?>">
                                                        <?php echo htmlspecialchars($log['user_agent']); ?>
                                                    </td>
                                                    <td>
                                                        <span class="badge badge-<?php echo $log['status']; ?>-log">
                                                            <?php echo $log['status'] === 'success' ? '✓ Успешно' : '✗ Неудача'; ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script src="/assets/vendor/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
