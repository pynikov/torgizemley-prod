<?php
require_once '../config/config.php';
require_once INCLUDES_PATH . 'db.php';
require_once INCLUDES_PATH . 'functions.php';
require_once INCLUDES_PATH . 'auth.php';

requireAuth();

$db = Database::getInstance();
$currentUser = getCurrentUser();

// Получаем статистику для бейджей
$stats = [
    'participate_requests' => $db->fetchOne("SELECT COUNT(*) as count FROM contact_requests WHERE is_read = 0 AND request_type = 'participation'")['count'] ?? 0,
    'requests' => $db->fetchOne("SELECT COUNT(*) as count FROM contact_requests WHERE is_read = 0 AND request_type = 'contact'")['count'] ?? 0,
    'reviews' => $db->fetchOne("SELECT COUNT(*) as count FROM reviews WHERE status = 'pending'")['count'] ?? 0,
];

$success = '';
$error = '';

// Обработка сохранения настроек
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = 'Ошибка безопасности';
    } else {
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
            case 'save_meta':
                $page = $_POST['page'] ?? '';
                $meta_title = trim($_POST['meta_title'] ?? '');
                $meta_description = trim($_POST['meta_description'] ?? '');
                $meta_keywords = trim($_POST['meta_keywords'] ?? '');
                
                if (empty($page)) {
                    $error = 'Не указана страница';
                } else {
                    // Проверяем, есть ли уже настройка для этой страницы
                    $existing = $db->fetchOne("SELECT id FROM settings WHERE setting_key = ?", ["seo_meta_{$page}"]);
                    
                    $meta_data = json_encode([
                        'title' => $meta_title,
                        'description' => $meta_description,
                        'keywords' => $meta_keywords
                    ]);
                    
                    if ($existing) {
                        $db->query("UPDATE settings SET setting_value = ? WHERE setting_key = ?", 
                            [$meta_data, "seo_meta_{$page}"]);
                    } else {
                        $db->query("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)", 
                            ["seo_meta_{$page}", $meta_data]);
                    }
                    
                    $success = 'Мета-теги успешно сохранены';
                }
                break;
                
            case 'toggle_seo_urls':
                $enabled = isset($_POST['seo_urls_enabled']) ? 1 : 0;
                $existing = $db->fetchOne("SELECT id FROM settings WHERE setting_key = 'seo_urls_enabled'");
                
                if ($existing) {
                    $db->query("UPDATE settings SET setting_value = ? WHERE setting_key = 'seo_urls_enabled'", [$enabled]);
                } else {
                    $db->query("INSERT INTO settings (setting_key, setting_value) VALUES ('seo_urls_enabled', ?)", [$enabled]);
                }
                
                $success = 'Настройки ЧПУ сохранены';
                break;
                
            case 'save_robots':
                $robots_content = $_POST['robots_content'] ?? '';
                file_put_contents(ROOT_PATH . 'robots.txt', $robots_content);
                $success = 'Файл robots.txt успешно сохранен';
                break;
                
            case 'save_verification':
                $verification_google = trim($_POST['verification_google'] ?? '');
                $verification_yandex = trim($_POST['verification_yandex'] ?? '');
                $verification_bing = trim($_POST['verification_bing'] ?? '');
                
                updateSetting('verification_google', $verification_google);
                updateSetting('verification_yandex', $verification_yandex);
                updateSetting('verification_bing', $verification_bing);
                
                $success = 'Мета-теги верификации сохранены';
                break;
                
            case 'save_htaccess':
                $htaccess_content = $_POST['htaccess_content'] ?? '';
                file_put_contents(ROOT_PATH . '.htaccess', $htaccess_content);
                $success = 'Файл .htaccess успешно сохранен';
                break;
                
            case 'generate_sitemap':
                $sitemap=generateSitemap($db);$success='Карта сайта формируется автоматически из опубликованных страниц. Доступна по адресу /sitemap.xml.';
                break;

            case 'upload_favicon':
                $file=$_FILES['favicon']??null;
                if(!$file||$file['error']!==UPLOAD_ERR_OK||$file['size']>1024*1024||!is_uploaded_file($file['tmp_name'])){$error='Выберите PNG до 1 МБ.';break;}
                $info=getimagesize($file['tmp_name']);
                if(!$info||$info[2]!==IMAGETYPE_PNG||$info[0]>512||$info[1]>512||!extension_loaded('gd')){$error='Нужен PNG до 512×512 пикселей и расширение GD.';break;}
                $image=imagecreatefrompng($file['tmp_name']);if(!$image){$error='Изображение повреждено.';break;}
                $directory=PRIVATE_PATH.'branding';if(!is_dir($directory))mkdir($directory,0700,true);$temp=tempnam($directory,'icon-');chmod($temp,0600);
                try{if(!imagepng($image,$temp)||!rename($temp,$directory.'/favicon.png'))throw new RuntimeException('Не удалось сохранить значок.');$success='Значок сайта обновлён.';}finally{imagedestroy($image);if(is_file($temp))unlink($temp);}
                break;
        }
    }
}

// Генерация CSRF токена
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Загружаем настройки мета-тегов
$pages = [
    'home' => 'Главная страница',
    'catalog' => 'Каталог объектов',
    'news' => 'Новости',
    'reviews' => 'Отзывы',
    'articles' => 'Статьи',
    'contacts' => 'Контакты'
];

$meta_settings = [];
foreach ($pages as $key => $label) {
    $setting = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = ?", ["seo_meta_{$key}"]);
    if ($setting) {
        $meta_settings[$key] = json_decode($setting['setting_value'], true);
    } else {
        $meta_settings[$key] = ['title' => '', 'description' => '', 'keywords' => ''];
    }
}

// Загружаем настройку ЧПУ
$seo_urls_setting = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'seo_urls_enabled'");
$seo_urls_enabled = $seo_urls_setting ? (bool)$seo_urls_setting['setting_value'] : false;

// Загружаем содержимое файлов
$robots_content = file_exists(ROOT_PATH . 'robots.txt') ? file_get_contents(ROOT_PATH . 'robots.txt') : '';
$htaccess_content = file_exists(ROOT_PATH . '.htaccess') ? file_get_contents(ROOT_PATH . '.htaccess') : '';

function generateSitemap($db) {
    $base_url = rtrim(BASE_URL, '/');
    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    
    // Главная страница
    $xml .= "  <url>\n";
    $xml .= "    <loc>{$base_url}/</loc>\n";
    $xml .= "    <changefreq>daily</changefreq>\n";
    $xml .= "    <priority>1.0</priority>\n";
    $xml .= "  </url>\n";
    
    // Основные разделы
    $sections = [
        ['url' => '/catalog.php', 'changefreq' => 'daily', 'priority' => '0.9'],
        ['url' => '/reviews.php', 'changefreq' => 'weekly', 'priority' => '0.7'],
        ['url' => '/articles.php', 'changefreq' => 'weekly', 'priority' => '0.8'],
        ['url' => '/contacts.php', 'changefreq' => 'monthly', 'priority' => '0.7'],
    ];
    
    foreach ($sections as $section) {
        $xml .= "  <url>\n";
        $xml .= "    <loc>{$base_url}{$section['url']}</loc>\n";
        $xml .= "    <changefreq>{$section['changefreq']}</changefreq>\n";
        $xml .= "    <priority>{$section['priority']}</priority>\n";
        $xml .= "  </url>\n";
    }
    
    // Статические страницы из таблицы pages (только те где noindex = 0 или NULL)
    $pages = $db->fetchAll("SELECT slug, updated_at FROM pages WHERE status = 'published' AND (noindex = 0 OR noindex IS NULL) ORDER BY slug");
    foreach ($pages as $page) {
        $xml .= "  <url>\n";
        $xml .= "    <loc>{$base_url}/page/{$page['slug']}</loc>\n";
        if ($page['updated_at']) {
            $xml .= "    <lastmod>" . date('Y-m-d', strtotime($page['updated_at'])) . "</lastmod>\n";
        }
        $xml .= "    <changefreq>monthly</changefreq>\n";
        $xml .= "    <priority>0.7</priority>\n";
        $xml .= "  </url>\n";
    }
    
    // Объекты из таблицы lots (все - и активные, и архивные)
    $lots = $db->fetchAll("SELECT l.slug, n.applications_end_at FROM lots l JOIN notices n ON l.notice_id = n.id ORDER BY l.id DESC");
    foreach ($lots as $lot) {
        $isActive = strtotime($lot['applications_end_at']) >= time();
        $xml .= "  <url>\n";
        $xml .= "    <loc>{$base_url}/object/{$lot['slug']}</loc>\n";
        $xml .= "    <changefreq>" . ($isActive ? 'daily' : 'monthly') . "</changefreq>\n";
        $xml .= "    <priority>" . ($isActive ? '0.8' : '0.5') . "</priority>\n";
        $xml .= "  </url>\n";
    }
    
    // Статьи (имеют отдельные страницы /article/{slug})
    $articles = $db->fetchAll("SELECT slug, updated_at FROM articles WHERE status = 'published' ORDER BY id DESC");
    foreach ($articles as $article) {
        $xml .= "  <url>\n";
        $xml .= "    <loc>{$base_url}/article/{$article['slug']}</loc>\n";
        if ($article['updated_at']) {
            $xml .= "    <lastmod>" . date('Y-m-d', strtotime($article['updated_at'])) . "</lastmod>\n";
        }
        $xml .= "    <changefreq>monthly</changefreq>\n";
        $xml .= "    <priority>0.6</priority>\n";
        $xml .= "  </url>\n";
    }
    
    $xml .= '</urlset>';
    
    return $xml;
}

$pageTitle = 'SEO настройки';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - <?php echo SITE_NAME; ?></title>
    <link href="/assets/vendor/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="<?php echo asset('css/admin.css'); ?>">
    <style>
        .seo-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
            border: 1px solid #e0f7fa;
            margin-bottom: 30px;
            overflow: hidden;
        }
        
        .seo-card-header {
            background: linear-gradient(135deg, #00bcd4 0%, #0097a7 100%);
            color: white;
            padding: 20px 30px;
            border-bottom: none;
        }
        
        .seo-card-header h5 {
            margin: 0;
            font-size: 18px;
            font-weight: 700;
        }
        
        .seo-card-header i {
            margin-right: 10px;
            font-size: 20px;
        }
        
        .seo-card-body {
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
        
        .btn-generate {
            background: linear-gradient(135deg, #4caf50 0%, #45a049 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .btn-generate:hover {
            background: linear-gradient(135deg, #45a049 0%, #3d8b40 100%);
            box-shadow: 0 6px 16px rgba(76, 175, 80, 0.4);
            transform: translateY(-2px);
            color: white;
        }
        
        .meta-section {
            background: #f8feff;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            border-left: 4px solid #00bcd4;
        }
        
        .meta-section h6 {
            color: #0d5268;
            font-weight: 700;
            margin-bottom: 15px;
            font-size: 15px;
        }
        
        .form-label {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 8px;
            font-size: 14px;
        }
        
        .form-control, .form-select {
            border: 2px solid #e0e7ef;
            border-radius: 8px;
            padding: 10px 15px;
            transition: all 0.3s;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: #0d5268;
            box-shadow: 0 0 0 3px rgba(13, 82, 104, 0.1);
        }
        
        textarea.form-control {
            font-family: 'Courier New', monospace;
            font-size: 13px;
            min-height: 200px;
        }
        
        .btn-save {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            border: none;
            border-radius: 10px;
            padding: 12px 30px;
            font-weight: 700;
            color: white;
            transition: all 0.3s;
            box-shadow: 0 5px 15px rgba(231, 76, 60, 0.3);
        }
        
        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(231, 76, 60, 0.4);
            color: white;
        }
        
        .btn-generate {
            background: linear-gradient(135deg, #27ae60 0%, #229954 100%);
            border: none;
            border-radius: 10px;
            padding: 12px 30px;
            font-weight: 700;
            color: white;
            transition: all 0.3s;
            box-shadow: 0 5px 15px rgba(39, 174, 96, 0.3);
        }
        
        .btn-generate:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(39, 174, 96, 0.4);
            color: white;
        }
        
        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 60px;
            height: 34px;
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
            transition: .4s;
            border-radius: 34px;
        }
        
        .toggle-slider:before {
            position: absolute;
            content: "";
            height: 26px;
            width: 26px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }
        
        input:checked + .toggle-slider {
            background: linear-gradient(135deg, #27ae60 0%, #229954 100%);
        }
        
        input:checked + .toggle-slider:before {
            transform: translateX(26px);
        }
        
        .info-box {
            background: linear-gradient(135deg, #e8f8f5 0%, #d1f2eb 100%);
            border-left: 4px solid #27ae60;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
            font-size: 14px;
            color: #0e6655;
        }
        
        .info-box i {
            color: #27ae60;
            margin-right: 8px;
        }
        
        .char-counter {
            font-size: 12px;
            color: #7f8c8d;
            margin-top: 5px;
        }
        
        .char-counter.warning {
            color: #f39c12;
        }
        
        .char-counter.danger {
            color: #e74c3c;
        }
        
        .current-image-preview {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            border: 2px dashed #dee2e6;
            text-align: center;
        }
        
        .current-image-preview img {
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body class="admin-page">
    <div class="admin-wrapper">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="admin-content">
            <!-- Header -->
            <div class="page-header" style="background: linear-gradient(135deg, #0d5268 0%, #267a9b 100%); padding: 25px 30px; color: white; box-shadow: 0 4px 15px rgba(13, 82, 104, 0.3); display: flex; justify-content: space-between; align-items: center; margin-bottom: 0;">
                <div class="page-header-left">
                    <h1 style="margin: 0 0 5px 0; font-size: 24px; font-weight: 700; display: flex; align-items: center; gap: 12px;">
                        <i class="fas fa-search"></i> SEO настройки
                    </h1>
                    <p style="margin: 0; opacity: 0.9; font-size: 14px;">
                        Управление метатегами и поисковой оптимизацией
                    </p>
                </div>
            </div>
            
            <!-- Content -->
            <div class="container-fluid py-4">
                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle"></i> <?php echo sanitize($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <!-- ЧПУ -->
                <div class="seo-card">
                    <div class="seo-card-header">
                        <h5><i class="fas fa-link"></i> Человекопонятные URL (ЧПУ)</h5>
                    </div>
                    <div class="seo-card-body">
                        <form method="POST" action="">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                            <input type="hidden" name="action" value="toggle_seo_urls">
                            
                            <div class="info-box">
                                <i class="fas fa-info-circle"></i>
                                <strong>Внимание:</strong> При включении ЧПУ убедитесь, что mod_rewrite включен на сервере и файл .htaccess настроен правильно.
                            </div>
                            
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <h6 class="mb-1">Включить ЧПУ</h6>
                                    <p class="text-muted small mb-0">Преобразование URL в человекопонятный вид (например: /catalog/land-plot-123/)</p>
                                </div>
                                <label class="toggle-switch">
                                    <input type="checkbox" name="seo_urls_enabled" <?php echo $seo_urls_enabled ? 'checked' : ''; ?> onchange="this.form.submit()">
                                    <span class="toggle-slider"></span>
                                </label>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Мета-теги -->
                <div class="seo-card">
                    <div class="seo-card-header">
                        <h5><i class="fas fa-tags"></i> Мета-теги страниц</h5>
                    </div>
                    <div class="seo-card-body">
                        <div class="info-box">
                            <i class="fas fa-lightbulb"></i>
                            <strong>Рекомендации:</strong> Title (40-60 символов), Description (140-160 символов), Keywords (10-20 ключевых слов через запятую)
                        </div>
                        
                        <?php foreach ($pages as $page_key => $page_label): ?>
                            <div class="meta-section">
                                <h6><i class="fas fa-file"></i> <?php echo $page_label; ?></h6>
                                <form method="POST" action="">
                                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                    <input type="hidden" name="action" value="save_meta">
                                    <input type="hidden" name="page" value="<?php echo $page_key; ?>">
                                    
                                    <div class="mb-3">
                                        <label class="form-label"><i class="fas fa-heading"></i> Meta Title</label>
                                        <input type="text" class="form-control" name="meta_title" 
                                               value="<?php echo sanitize($meta_settings[$page_key]['title']); ?>" 
                                               maxlength="100" 
                                               oninput="updateCharCounter(this, 'title-counter-<?php echo $page_key; ?>', 60)">
                                        <div id="title-counter-<?php echo $page_key; ?>" class="char-counter"></div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label"><i class="fas fa-align-left"></i> Meta Description</label>
                                        <textarea class="form-control" name="meta_description" rows="2" 
                                                  maxlength="200" 
                                                  oninput="updateCharCounter(this, 'desc-counter-<?php echo $page_key; ?>', 160)"><?php echo sanitize($meta_settings[$page_key]['description']); ?></textarea>
                                        <div id="desc-counter-<?php echo $page_key; ?>" class="char-counter"></div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label"><i class="fas fa-key"></i> Meta Keywords</label>
                                        <input type="text" class="form-control" name="meta_keywords" 
                                               value="<?php echo sanitize($meta_settings[$page_key]['keywords']); ?>" 
                                               placeholder="ключевое слово 1, ключевое слово 2, ...">
                                        <small class="text-muted">Введите ключевые слова через запятую</small>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-save">
                                        <i class="fas fa-save"></i> Сохранить
                                    </button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <!-- Загрузка Favicon и OG-изображения -->
                <div class="seo-card">
                    <div class="seo-card-header">
                        <h5><i class="fas fa-images"></i> Изображения для SEO</h5>
                    </div>
                    <div class="seo-card-body">
                        <div class="row">
                            <!-- Favicon -->
                            <div class="col-md-6 mb-4 mb-md-0">
                                <h6 class="mb-3"><i class="fas fa-star"></i> Favicon (иконка сайта)</h6>
                                <div class="info-box mb-3">
                                    <i class="fas fa-info-circle"></i>
                                    Favicon отображается во вкладках браузера. Рекомендуемый размер: 32x32px или 64x64px. Форматы: ICO, PNG
                                </div>
                                
                                <?php if (file_exists(ROOT_PATH . 'assets/images/favicon.ico')): ?>
                                    <div class="current-image-preview mb-3">
                                        <img src="<?php echo url('assets/images/favicon.ico?v=' . time()); ?>" alt="Current Favicon" style="width: 32px; height: 32px; border: 1px solid #ddd; padding: 5px; background: white;">
                                        <span class="ms-2 text-muted small">Текущий favicon</span>
                                    </div>
                                <?php endif; ?>
                                
                                <form method="POST" action="" enctype="multipart/form-data">
                                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                    <input type="hidden" name="action" value="upload_favicon">
                                    
                                    <div class="mb-3">
                                        <input type="file" class="form-control" name="favicon" accept="image/png" required>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-save">
                                        <i class="fas fa-upload"></i> Загрузить Favicon
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Sitemap -->
                <div class="seo-card">
                    <div class="seo-card-header">
                        <h5><i class="fas fa-sitemap"></i> Карта сайта (sitemap.xml)</h5>
                    </div>
                    <div class="seo-card-body">
                        <div class="info-box">
                            <i class="fas fa-info-circle"></i>
                            Карта сайта помогает поисковым системам индексировать все страницы вашего сайта.
                        </div>
                        
                        <div class="alert alert-light border">
                            <h6 class="mb-3"><i class="fas fa-list-check"></i> В генератор включены следующие страницы:</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <ul class="mb-2">
                                        <li><i class="fas fa-home text-primary"></i> <strong>Главная страница</strong> (приоритет: 1.0, обновление: ежедневно)</li>
                                        <li><i class="fas fa-th-list text-primary"></i> <strong>Каталог объектов</strong> (приоритет: 0.8, обновление: еженедельно)</li>
                                        <li><i class="fas fa-star text-primary"></i> <strong>Отзывы</strong> (приоритет: 0.8, обновление: еженедельно)</li>
                                    </ul>
                                </div>
                                <div class="col-md-6">
                                    <ul class="mb-2">
                                        <li><i class="fas fa-newspaper text-primary"></i> <strong>Статьи</strong> (приоритет: 0.8, обновление: еженедельно)</li>
                                        <li><i class="fas fa-envelope text-primary"></i> <strong>Контакты</strong> (приоритет: 0.8, обновление: еженедельно)</li>
                                    </ul>
                                </div>
                            </div>
                            <div class="mt-2">
                                <small class="text-muted">
                                    <i class="fas fa-plus-circle"></i> Также автоматически добавляются все объекты (приоритет: 0.7) и опубликованные статьи (приоритет: 0.6)
                                </small>
                            </div>
                        </div>
                        
                        <form method="POST" action="">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                            <input type="hidden" name="action" value="generate_sitemap">
                            
                            <div class="d-flex align-items-center gap-3 flex-wrap">
                                <button type="submit" class="btn btn-generate">
                                    <i class="fas fa-sync-alt"></i> Сгенерировать карту сайта
                                </button>
                                
                                <?php if (file_exists(ROOT_PATH . 'sitemap.xml')): ?>
                                    <a href="<?php echo url('sitemap.xml'); ?>" target="_blank" class="btn btn-outline-primary">
                                        <i class="fas fa-external-link-alt"></i> Просмотреть sitemap.xml
                                    </a>
                                    <span class="text-muted small">
                                        <i class="fas fa-clock"></i> Последнее обновление: <?php echo date('d.m.Y H:i', filemtime(ROOT_PATH . 'sitemap.xml')); ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Верификация в поисковых системах -->
                <div class="seo-card">
                    <div class="seo-card-header">
                        <h5><i class="fas fa-shield-alt"></i> Верификация в поисковых системах</h5>
                    </div>
                    <div class="seo-card-body">
                        <div class="info-box mb-4">
                            <i class="fas fa-info-circle"></i>
                            Мета-теги для подтверждения прав собственности на сайт в поисковых системах. 
                            Вставьте только код верификации (content="...").
                        </div>
                        
                        <form method="POST" action="">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                            <input type="hidden" name="action" value="save_verification">
                            
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label fw-bold">
                                        <i class="fab fa-google text-danger"></i> Google Search Console
                                    </label>
                                    <input type="text" class="form-control" name="verification_google" 
                                           value="<?php echo htmlspecialchars(getSetting('verification_google', '')); ?>" 
                                           placeholder="Код верификации Google">
                                    <small class="form-text text-muted">
                                        Например: abc123def456ghi789
                                    </small>
                                </div>
                                
                                <div class="col-md-4 mb-3">
                                    <label class="form-label fw-bold">
                                        <i class="fab fa-yandex text-danger"></i> Яндекс.Вебмастер
                                    </label>
                                    <input type="text" class="form-control" name="verification_yandex" 
                                           value="<?php echo htmlspecialchars(getSetting('verification_yandex', '')); ?>" 
                                           placeholder="Код верификации Яндекс">
                                    <small class="form-text text-muted">
                                        Например: 1234567890abcdef
                                    </small>
                                </div>
                                
                                <div class="col-md-4 mb-3">
                                    <label class="form-label fw-bold">
                                        <i class="fab fa-microsoft text-primary"></i> Bing Webmaster
                                    </label>
                                    <input type="text" class="form-control" name="verification_bing" 
                                           value="<?php echo htmlspecialchars(getSetting('verification_bing', '')); ?>" 
                                           placeholder="Код верификации Bing">
                                    <small class="form-text text-muted">
                                        Например: ABCD1234EFGH5678
                                    </small>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-save">
                                <i class="fas fa-save"></i> Сохранить мета-теги верификации
                            </button>
                        </form>
                    </div>
                </div>
                
                <!-- Robots.txt -->
                <div class="seo-card">
                    <div class="seo-card-header">
                        <h5><i class="fas fa-robot"></i> Редактор robots.txt</h5>
                    </div>
                    <div class="seo-card-body">
                        <div class="info-box">
                            <i class="fas fa-info-circle"></i>
                            Файл robots.txt указывает поисковым роботам, какие страницы можно индексировать.
                        </div>
                        
                        <form method="POST" action="">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                            <input type="hidden" name="action" value="save_robots">
                            
                            <div class="mb-3">
                                <textarea class="form-control" name="robots_content" rows="10"><?php echo htmlspecialchars($robots_content); ?></textarea>
                            </div>
                            
                            <div class="d-flex align-items-center gap-3">
                                <button type="submit" class="btn btn-save">
                                    <i class="fas fa-save"></i> Сохранить robots.txt
                                </button>
                                
                                <?php if (file_exists(ROOT_PATH . 'robots.txt')): ?>
                                    <a href="<?php echo url('robots.txt'); ?>" target="_blank" class="btn btn-outline-primary">
                                        <i class="fas fa-external-link-alt"></i> Просмотреть robots.txt
                                    </a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- .htaccess -->
                <div class="seo-card">
                    <div class="seo-card-header">
                        <h5><i class="fas fa-file-code"></i> Редактор .htaccess</h5>
                    </div>
                    <div class="seo-card-body">
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle"></i>
                            <strong>Внимание!</strong> Неправильная настройка .htaccess может сломать работу сайта. Будьте осторожны!
                        </div>
                        
                        <form method="POST" action="">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                            <input type="hidden" name="action" value="save_htaccess">
                            
                            <div class="mb-3">
                                <textarea class="form-control" name="htaccess_content" rows="15"><?php echo htmlspecialchars($htaccess_content); ?></textarea>
                            </div>
                            
                            <button type="submit" class="btn btn-save">
                                <i class="fas fa-save"></i> Сохранить .htaccess
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="/assets/vendor/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function updateCharCounter(input, counterId, recommended) {
            const counter = document.getElementById(counterId);
            const length = input.value.length;
            
            counter.textContent = `${length} символов`;
            
            if (length < recommended - 10) {
                counter.className = 'char-counter';
            } else if (length >= recommended - 10 && length <= recommended + 10) {
                counter.className = 'char-counter';
                counter.style.color = '#27ae60';
            } else if (length > recommended + 10 && length <= recommended + 20) {
                counter.className = 'char-counter warning';
            } else {
                counter.className = 'char-counter danger';
            }
        }
        
        // Инициализация счетчиков при загрузке
        document.addEventListener('DOMContentLoaded', function() {
            <?php foreach ($pages as $page_key => $page_label): ?>
                const titleInput<?php echo $page_key; ?> = document.querySelector('[name="meta_title"][form] input[value*="<?php echo $page_key; ?>"]');
                if (titleInput<?php echo $page_key; ?>) {
                    updateCharCounter(titleInput<?php echo $page_key; ?>, 'title-counter-<?php echo $page_key; ?>', 60);
                }
                
                const descInput<?php echo $page_key; ?> = document.querySelector('[name="meta_description"][form] input[value*="<?php echo $page_key; ?>"]');
                if (descInput<?php echo $page_key; ?>) {
                    updateCharCounter(descInput<?php echo $page_key; ?>, 'desc-counter-<?php echo $page_key; ?>', 160);
                }
            <?php endforeach; ?>
        });
    </script>
</body>
</html>
