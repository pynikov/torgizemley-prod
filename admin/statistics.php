<?php
require_once '../config/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireAuth();

$db = Database::getInstance();
$success = '';
$error = '';

// Обработка сохранения настроек счетчиков
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'save_counters') {
        $google_analytics = trim($_POST['google_analytics'] ?? '');
        $yandex_metrika = trim($_POST['yandex_metrika'] ?? '');
        if(($google_analytics!==''&&!preg_match('/^G-[A-Z0-9]{4,32}$/D',$google_analytics))||($yandex_metrika!==''&&!preg_match('/^[0-9]{3,16}$/D',$yandex_metrika)))appAbort(422,'Проверьте идентификаторы счётчиков.');
        
        $db->execute("INSERT INTO analytics_settings (setting_key, setting_value) VALUES ('google_analytics', ?) 
                      ON DUPLICATE KEY UPDATE setting_value = ?", [$google_analytics, $google_analytics]);
        $db->execute("INSERT INTO analytics_settings (setting_key, setting_value) VALUES ('yandex_metrika', ?) 
                      ON DUPLICATE KEY UPDATE setting_value = ?", [$yandex_metrika, $yandex_metrika]);
        
        $success = 'Коды счетчиков успешно сохранены';
    } elseif ($_POST['action'] === 'clear_statistics') {
        // Очистка всей статистики
        $db->execute("TRUNCATE TABLE analytics_visits");
        $success = 'Вся статистика успешно очищена';
    }
}

// Получаем текущие коды счетчиков
$ga_code = $db->fetchOne("SELECT setting_value FROM analytics_settings WHERE setting_key = 'google_analytics'")['setting_value'] ?? '';
$ym_code = $db->fetchOne("SELECT setting_value FROM analytics_settings WHERE setting_key = 'yandex_metrika'")['setting_value'] ?? '';

// Период статистики
$period = $_GET['period'] ?? 'today';
$dateCondition = "DATE(created_at) = CURDATE()";
$periodTitle = "Сегодня";

switch ($period) {
    case 'yesterday':
        $dateCondition = "DATE(created_at) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)";
        $periodTitle = "Вчера";
        break;
    case 'week':
        $dateCondition = "created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
        $periodTitle = "Последние 7 дней";
        break;
    case 'month':
        $dateCondition = "created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
        $periodTitle = "Последние 30 дней";
        break;
    case 'all':
        $dateCondition = "1=1";
        $periodTitle = "Все время";
        break;
}

// Общая статистика
$totalVisits = $db->fetchOne("SELECT COUNT(*) as count FROM analytics_visits WHERE $dateCondition")['count'] ?? 0;
$uniqueVisitors = $db->fetchOne("SELECT COUNT(DISTINCT visitor_id) as count FROM analytics_visits WHERE $dateCondition")['count'] ?? 0;
$uniqueSessions = $db->fetchOne("SELECT COUNT(DISTINCT session_id) as count FROM analytics_visits WHERE $dateCondition")['count'] ?? 0;

// Популярные страницы
$topPages = $db->fetchAll("SELECT page_url, COUNT(*) as visits FROM analytics_visits 
                          WHERE $dateCondition GROUP BY page_url ORDER BY visits DESC LIMIT 10");

// По устройствам
$byDevice = $db->fetchAll("SELECT device_type, COUNT(*) as count FROM analytics_visits 
                          WHERE $dateCondition GROUP BY device_type ORDER BY count DESC");

// По браузерам
$byBrowser = $db->fetchAll("SELECT browser, COUNT(*) as count FROM analytics_visits 
                           WHERE $dateCondition GROUP BY browser ORDER BY count DESC LIMIT 10");

// По ОС
$byOS = $db->fetchAll("SELECT os, COUNT(*) as count FROM analytics_visits 
                      WHERE $dateCondition GROUP BY os ORDER BY count DESC");

// По странам
$byCountry = $db->fetchAll("SELECT country, COUNT(*) as count FROM analytics_visits 
                           WHERE $dateCondition AND country IS NOT NULL GROUP BY country ORDER BY count DESC LIMIT 10");

// По городам
$byCity = $db->fetchAll("SELECT city, COUNT(*) as count FROM analytics_visits 
                        WHERE $dateCondition AND city IS NOT NULL GROUP BY city ORDER BY count DESC LIMIT 10");

// Статистика по дням (для графика)
$dailyStats = $db->fetchAll("SELECT visit_date, COUNT(*) as visits, COUNT(DISTINCT visitor_id) as unique_visitors 
                             FROM analytics_visits 
                             WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) 
                             GROUP BY visit_date ORDER BY visit_date ASC");

// Топ рефереры
$topReferrers = $db->fetchAll("SELECT referrer, COUNT(*) as count FROM analytics_visits 
                               WHERE $dateCondition AND referrer != '' GROUP BY referrer ORDER BY count DESC LIMIT 10");
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Статистика - Админ панель</title>
    <link href="/assets/vendor/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="<?php echo url('assets/css/admin.css'); ?>">
    <link rel="icon" type="image/png" href="<?php echo url('favicon.php'); ?>">
    <link rel="icon" type="image/x-icon" href="<?php echo url('assets/images/favicon.ico'); ?>">
    <script src="/assets/vendor/chartjs/dist/chart.umd.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
        .stats-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
            border: 1px solid #e0f7fa;
            margin-bottom: 30px;
            overflow: hidden;
        }
        
        .stats-card-header {
            background: linear-gradient(135deg, #00bcd4 0%, #0097a7 100%);
            color: white;
            padding: 20px 30px;
            border-bottom: none;
        }
        
        .stats-card-header h5 {
            margin: 0;
            font-size: 18px;
            font-weight: 700;
        }
        
        .stats-card-body {
            padding: 30px;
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
        
        .btn-save {
            background: linear-gradient(135deg, #00bcd4 0%, #0097a7 100%);
            color: white;
            border: none;
            padding: 12px 30px;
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
        
        .period-btn {
            background: white;
            color: #0d5268;
            border: 2px solid #e0f7fa;
            padding: 8px 20px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 13px;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        
        .period-btn:hover, .period-btn.active {
            background: #00bcd4;
            color: white;
            border-color: #00bcd4;
            transform: translateY(-2px);
        }
        
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
            border-left: 4px solid #00bcd4;
            transition: all 0.3s;
        }
        
        .stat-card:hover {
            box-shadow: 0 8px 30px rgba(0,0,0,0.12);
            transform: translateY(-3px);
        }
        
        .stat-card h3 {
            font-size: 36px;
            font-weight: 700;
            margin: 10px 0;
            color: #0d5268;
        }
        
        .stat-card p {
            font-size: 14px;
            color: #666;
            margin: 0;
            font-weight: 600;
        }
        
        .stat-card i {
            font-size: 32px;
            color: #00bcd4;
            opacity: 0.8;
        }
        
        .chart-container {
            position: relative;
            height: 350px;
            margin-bottom: 30px;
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
                        <i class="fas fa-chart-line"></i> Статистика и аналитика
                    </h1>
                    <p style="margin: 0; opacity: 0.9; font-size: 14px;">
                        Аналитика посещений и управление счетчиками
                    </p>
                </div>
                <div class="page-header-right">
                    <form method="POST" style="margin: 0;" onsubmit="return confirm('Вы уверены? Это удалит ВСЮ статистику посещений!');">
                        <input type="hidden" name="action" value="clear_statistics">
                        <button type="submit" class="btn btn-danger" style="background: #dc3545; border: none; padding: 10px 20px; border-radius: 8px; font-weight: 600; transition: all 0.3s;">
                            <i class="fas fa-trash"></i> Очистить всю статистику
                        </button>
                    </form>
                </div>
            </div>
            
            <div class="container-fluid py-4">

                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <?php echo htmlspecialchars($success); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Коды счетчиков -->
                <div class="stats-card">
                    <div class="stats-card-header">
                        <h5><i class="fas fa-code"></i> Коды счетчиков Google Analytics и Яндекс.Метрика</h5>
                    </div>
                    <div class="stats-card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="save_counters">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">
                                        <i class="fab fa-google"></i> Google Analytics (Measurement ID)
                                    </label>
                                    <input type="text" class="form-control" name="google_analytics" 
                                           value="<?php echo htmlspecialchars($ga_code); ?>" 
                                           placeholder="G-XXXXXXXXXX">
                                    <small class="form-text" style="color: #666; font-size: 12px;">Формат: G-XXXXXXXXXX (Google Analytics 4)</small>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">
                                        <i class="fab fa-yandex"></i> Яндекс.Метрика (ID счетчика)
                                    </label>
                                    <input type="text" class="form-control" name="yandex_metrika" 
                                           value="<?php echo htmlspecialchars($ym_code); ?>" 
                                           placeholder="12345678">
                                    <small class="form-text" style="color: #666; font-size: 12px;">Формат: 12345678 (только цифры)</small>
                                </div>
                            </div>
                            <button type="submit" class="btn-save">
                                <i class="fas fa-save"></i> Сохранить коды счетчиков
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Фильтр периода -->
                <div class="card dashboard-card mb-4">
                    <div class="card-body">
                        <div class="d-flex align-items-center gap-3">
                            <a href="?period=today" class="period-btn <?php echo $period === 'today' ? 'active' : ''; ?>">Сегодня</a>
                            <a href="?period=yesterday" class="period-btn <?php echo $period === 'yesterday' ? 'active' : ''; ?>">Вчера</a>
                            <a href="?period=week" class="period-btn <?php echo $period === 'week' ? 'active' : ''; ?>">7 дней</a>
                            <a href="?period=month" class="period-btn <?php echo $period === 'month' ? 'active' : ''; ?>">30 дней</a>
                            <a href="?period=all" class="period-btn <?php echo $period === 'all' ? 'active' : ''; ?>">Все время</a>
                            <span style="color: #666; font-size: 14px; margin-left: 20px;">Период: <strong style="color: #0d5268;"><?php echo $periodTitle; ?></strong></span>
                        </div>
                    </div>
                </div>

                <!-- Основная статистика -->
                <div class="row g-4 mb-4">
                    <div class="col-md-4">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p>Всего просмотров</p>
                                    <h3><?php echo number_format($totalVisits, 0, ',', ' '); ?></h3>
                                </div>
                                <i class="fas fa-eye"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card" style="border-left-color: #4caf50;">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p>Уникальных посетителей</p>
                                    <h3><?php echo number_format($uniqueVisitors, 0, ',', ' '); ?></h3>
                                </div>
                                <i class="fas fa-users" style="color: #4caf50;"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card" style="border-left-color: #ff9800;">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p>Сессий</p>
                                    <h3><?php echo number_format($uniqueSessions, 0, ',', ' '); ?></h3>
                                </div>
                                <i class="fas fa-laptop" style="color: #ff9800;"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- График посещений -->
                <div class="stats-card">
                    <div class="stats-card-header">
                        <h5><i class="fas fa-chart-area"></i> График посещений (последние 30 дней)</h5>
                    </div>
                    <div class="stats-card-body">
                        <div class="chart-container">
                            <canvas id="visitsChart"></canvas>
                        </div>
                    </div>
                </div>

                <div class="row g-4">
                    <!-- Популярные страницы -->
                    <div class="col-md-6">
                        <div class="stats-card">
                            <div class="stats-card-header">
                                <h5><i class="fas fa-file-alt"></i> Популярные страницы</h5>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-sm mb-0">
                                        <thead>
                                            <tr>
                                                <th>Страница</th>
                                                <th class="text-end">Просмотры</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($topPages as $page): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars(substr($page['page_url'], 0, 50)); ?></td>
                                                    <td class="text-end"><strong><?php echo $page['visits']; ?></strong></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Источники трафика -->
                    <div class="col-md-6">
                        <div class="stats-card">
                            <div class="stats-card-header">
                                <h5><i class="fas fa-link"></i> Источники трафика</h5>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-sm mb-0">
                                        <thead>
                                            <tr>
                                                <th>Источник</th>
                                                <th class="text-end">Переходы</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($topReferrers as $ref): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars(substr($ref['referrer'], 0, 50)); ?></td>
                                                    <td class="text-end"><strong><?php echo $ref['count']; ?></strong></td>
                                                </tr>
                                            <?php endforeach; ?>
                                            <?php if (empty($topReferrers)): ?>
                                                <tr>
                                                    <td colspan="2" class="text-center text-muted">Нет данных</td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Устройства -->
                    <div class="col-md-4">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-mobile-alt"></i> Устройства</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="deviceChart"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- Браузеры -->
                    <div class="col-md-4">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-browser"></i> Браузеры</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="browserChart"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- ОС -->
                    <div class="col-md-4">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-desktop"></i> Операционные системы</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="osChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Страны -->
                    <div class="col-md-6">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-globe"></i> География (Страны)</h5>
                            </div>
                            <div class="card-body p-0">
                                <table class="table table-sm mb-0">
                                    <thead>
                                        <tr>
                                            <th>Страна</th>
                                            <th class="text-end">Посетители</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($byCountry as $country): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($country['country']); ?></td>
                                                <td class="text-end"><strong><?php echo $country['count']; ?></strong></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Города -->
                    <div class="col-md-6">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-map-marker-alt"></i> География (Города)</h5>
                            </div>
                            <div class="card-body p-0">
                                <table class="table table-sm mb-0">
                                    <thead>
                                        <tr>
                                            <th>Город</th>
                                            <th class="text-end">Посетители</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($byCity as $city): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($city['city']); ?></td>
                                                <td class="text-end"><strong><?php echo $city['count']; ?></strong></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="/assets/vendor/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // График посещений
    const dailyData = <?php echo json_encode($dailyStats,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?>;
    const dates = dailyData.map(d => d.visit_date);
    const visits = dailyData.map(d => parseInt(d.visits));
    const unique = dailyData.map(d => parseInt(d.unique_visitors));

    new Chart(document.getElementById('visitsChart'), {
        type: 'line',
        data: {
            labels: dates,
            datasets: [{
                label: 'Просмотры',
                data: visits,
                borderColor: 'rgb(75, 192, 192)',
                backgroundColor: 'rgba(75, 192, 192, 0.1)',
                tension: 0.4
            }, {
                label: 'Уникальные посетители',
                data: unique,
                borderColor: 'rgb(255, 99, 132)',
                backgroundColor: 'rgba(255, 99, 132, 0.1)',
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'top' }
            }
        }
    });

    // Устройства
    const deviceData = <?php echo json_encode($byDevice,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?>;
    new Chart(document.getElementById('deviceChart'), {
        type: 'doughnut',
        data: {
            labels: deviceData.map(d => ({desktop:'Компьютер',mobile:'Телефон',tablet:'Планшет'}[d.device_type]||'Другое')),
            datasets: [{
                data: deviceData.map(d => parseInt(d.count)),
                backgroundColor: ['#36A2EB', '#FF6384', '#FFCE56']
            }]
        }
    });

    // Браузеры
    const browserData = <?php echo json_encode($byBrowser,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?>;
    new Chart(document.getElementById('browserChart'), {
        type: 'doughnut',
        data: {
            labels: browserData.map(d => d.browser),
            datasets: [{
                data: browserData.map(d => parseInt(d.count)),
                backgroundColor: ['#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40']
            }]
        }
    });

    // ОС
    const osData = <?php echo json_encode($byOS,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?>;
    new Chart(document.getElementById('osChart'), {
        type: 'doughnut',
        data: {
            labels: osData.map(d => d.os),
            datasets: [{
                data: osData.map(d => parseInt(d.count)),
                backgroundColor: ['#36A2EB', '#FF6384', '#FFCE56', '#4BC0C0', '#9966FF']
            }]
        }
    });
    </script>
</body>
</html>
