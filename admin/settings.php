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

// Изображение перекодируется в PNG и хранится вне публичного каталога.
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'&&isset($_FILES['logo'])){
 try{
  $file=$_FILES['logo'];if($file['error']!==UPLOAD_ERR_OK||$file['size']>5*1024*1024||!is_uploaded_file($file['tmp_name']))throw new InvalidArgumentException('Выберите изображение до 5 МБ.');
  if(!extension_loaded('gd'))throw new InvalidArgumentException('Для обработки изображений включите расширение GD.');
  $info=getimagesize($file['tmp_name']);if(!$info||!in_array($info[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP],true)||$info[0]>4096||$info[1]>4096||$info[0]*$info[1]>16000000)throw new InvalidArgumentException('Нужен PNG, JPEG или WebP до 4096×4096 пикселей.');
  $image=imagecreatefromstring((string)file_get_contents($file['tmp_name']));if(!$image)throw new InvalidArgumentException('Изображение повреждено.');
  $dir=PRIVATE_PATH.'branding';if(!is_dir($dir)&&!mkdir($dir,0700,true))throw new RuntimeException('Хранилище недоступно.');
  $temp=tempnam($dir,'logo-');if(!$temp)throw new RuntimeException('Хранилище недоступно.');chmod($temp,0600);
  try{if(!imagepng($image,$temp)||!rename($temp,$dir.'/logo.png'))throw new RuntimeException('Не удалось сохранить изображение.');}finally{imagedestroy($image);if(is_file($temp))unlink($temp);}
  $success='Логотип обновлён.';
 }catch(Throwable $e){error_log('Логотип: '.$e->getMessage());$error=$e instanceof InvalidArgumentException?$e->getMessage():'Не удалось сохранить логотип. Проверьте приватное хранилище.';}
}

// Обработка сохранения настроек
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_FILES['logo'])) {
    $settings = [
        'site_name' => trim($_POST['site_name'] ?? ''),
        'site_tagline' => trim($_POST['site_tagline'] ?? ''),
        'company_address' => trim($_POST['company_address'] ?? ''),
        'company_email' => trim($_POST['company_email'] ?? ''),
        'company_phone' => trim($_POST['company_phone'] ?? ''),
        'company_legal_name' => trim($_POST['company_legal_name'] ?? ''),
        'company_inn' => trim($_POST['company_inn'] ?? ''),
        'company_ogrn' => trim($_POST['company_ogrn'] ?? ''),
        'copyright_year' => trim($_POST['copyright_year'] ?? ''),
    ];
    
    foreach ($settings as $key => $value) {
        $existing = $db->fetchOne("SELECT id FROM settings WHERE setting_key = ?", [$key]);
        
        if ($existing) {
            $db->execute("UPDATE settings SET setting_value = ? WHERE setting_key = ?", [$value, $key]);
        } else {
            $db->execute("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)", [$key, $value]);
        }
    }
    
    $success = 'Настройки успешно сохранены!';
}

// Загрузка текущих настроек
$currentSettings = [];
$settingsData = $db->fetchAll("SELECT setting_key, setting_value FROM settings WHERE setting_key IN ('site_name', 'site_tagline', 'company_address', 'company_email', 'company_phone', 'company_legal_name', 'company_inn', 'company_ogrn', 'copyright_year')");
foreach ($settingsData as $setting) {
    $currentSettings[$setting['setting_key']] = $setting['setting_value'];
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Настройки сайта - Админ панель</title>
    <link href="/assets/vendor/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="<?php echo url('assets/css/admin.css'); ?>">
    <link rel="icon" type="image/png" href="<?php echo url('favicon.php'); ?>">
    <link rel="icon" type="image/x-icon" href="<?php echo url('assets/images/favicon.ico'); ?>">
    <style>
        .settings-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
            border: 1px solid #e0f7fa;
            margin-bottom: 30px;
            overflow: hidden;
        }
        
        .settings-card-header {
            background: linear-gradient(135deg, #00bcd4 0%, #0097a7 100%);
            color: white;
            padding: 20px 30px;
            border-bottom: none;
        }
        
        .settings-card-header h5 {
            margin: 0;
            font-size: 18px;
            font-weight: 700;
        }
        
        .settings-card-body {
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
        
        .form-text {
            color: #666 !important;
            font-size: 12px;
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
                        <i class="fas fa-cog"></i> Настройки сайта
                    </h1>
                    <p style="margin: 0; opacity: 0.9; font-size: 14px;">
                        Управление основными параметрами сайта
                    </p>
                </div>
            </div>
            
            <div class="container-fluid py-4">

                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Секция загрузки логотипа -->
                <div class="settings-card">
                    <div class="settings-card-header">
                        <h5><i class="fas fa-image"></i> Логотип сайта</h5>
                    </div>
                    <div class="settings-card-body">
                        <form method="POST" enctype="multipart/form-data">
                            <div class="row align-items-center">
                                <div class="col-md-3 text-center">
                                    <div class="current-logo-preview mb-3">
                                        <?php 
                                        $logo_path = '../assets/images/logo-new.png';
                                        if (file_exists($logo_path)): 
                                        ?>
                                            <img src="<?php echo url('logo.php'); ?>?v=<?php echo time(); ?>" 
                                                 alt="Текущий логотип" 
                                                 style="max-width: 150px; max-height: 150px; border-radius: 10px; border: 2px solid #ddd; padding: 10px; background: white;">
                                        <?php else: ?>
                                            <div style="width: 150px; height: 150px; border: 2px dashed #ddd; border-radius: 10px; display: flex; align-items: center; justify-content: center; color: #999;">
                                                <i class="fas fa-image fa-3x"></i>
                                            </div>
                                        <?php endif; ?>
                                        <p class="mt-2 mb-0"><small class="text-muted">Текущий логотип</small></p>
                                    </div>
                                </div>
                                <div class="col-md-9">
                                    <div class="mb-3">
                                        <label for="logo" class="form-label"><i class="fas fa-upload"></i> Загрузить новый логотип</label>
                                        <input type="file" class="form-control" id="logo" name="logo" accept="image/png,image/jpeg,image/webp" required>
                                        <small class="form-text text-muted">
                                            <i class="fas fa-info-circle"></i> Поддерживаемые форматы: JPEG, PNG, WebP. До 5 МБ и 4096×4096 пикселей<br>
                                            <i class="fas fa-lightbulb"></i> Рекомендуется квадратное изображение размером минимум 200x200px
                                        </small>
                                    </div>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-upload"></i> Загрузить логотип
                                    </button>
                                    <button type="button" class="btn btn-secondary" onclick="document.getElementById('logo').value = ''">
                                        <i class="fas fa-times"></i> Отменить
                                    </button>
                                </div>
                            </div>
                        </form>
                        
                        <hr class="my-4">
                        
                        <div class="alert alert-info mb-0">
                            <h6><i class="fas fa-info-circle"></i> Информация:</h6>
                            <ul class="mb-0" style="font-size: 0.9rem;">
                                <li>Логотип отображается в шапке сайта на всех страницах</li>
                                <li>При загрузке нового логотипа создается резервная копия старого</li>
                                <li>Файл сохраняется как <code>logo-new.png</code> в папке <code>assets/images/</code></li>
                                <li>После загрузки может потребоваться очистка кэша браузера (Ctrl+F5)</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <form method="POST">
                    <!-- Основная информация -->
                    <div class="settings-card">
                        <div class="settings-card-header">
                            <h5><i class="fas fa-building"></i> Основная информация</h5>
                        </div>
                        <div class="settings-card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="site_name" class="form-label">Название сайта</label>
                                    <input type="text" class="form-control" id="site_name" name="site_name" 
                                           value="<?php echo htmlspecialchars($currentSettings['site_name'] ?? ''); ?>" required>
                                    <small class="form-text text-muted">Отображается в шапке сайта и в title страниц</small>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="site_tagline" class="form-label">Слоган сайта</label>
                                    <input type="text" class="form-control" id="site_tagline" name="site_tagline" 
                                           value="<?php echo htmlspecialchars($currentSettings['site_tagline'] ?? ''); ?>" required>
                                    <small class="form-text text-muted">Краткое описание под названием сайта</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Контактная информация -->
                    <div class="settings-card">
                        <div class="settings-card-header">
                            <h5><i class="fas fa-address-book"></i> Контактная информация</h5>
                        </div>
                        <div class="settings-card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="company_address" class="form-label">Адрес компании</label>
                                    <input type="text" class="form-control" id="company_address" name="company_address" 
                                           value="<?php echo htmlspecialchars($currentSettings['company_address'] ?? ''); ?>" required>
                                    <small class="form-text text-muted">Отображается в шапке "Мы находимся"</small>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="company_email" class="form-label">Email</label>
                                    <input type="email" class="form-control" id="company_email" name="company_email" 
                                           value="<?php echo htmlspecialchars($currentSettings['company_email'] ?? ''); ?>" required>
                                    <small class="form-text text-muted">Отображается в шапке "Напишите нам"</small>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="company_phone" class="form-label">Телефон</label>
                                    <input type="text" class="form-control" id="company_phone" name="company_phone" 
                                           value="<?php echo htmlspecialchars($currentSettings['company_phone'] ?? ''); ?>" required>
                                    <small class="form-text text-muted">Отображается в шапке "Звоните нам"</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Юридическая информация -->
                    <div class="settings-card">
                        <div class="settings-card-header">
                            <h5><i class="fas fa-gavel"></i> Юридическая информация</h5>
                        </div>
                        <div class="settings-card-body">
                            <div class="row">
                                <div class="col-md-12 mb-3">
                                    <label for="company_legal_name" class="form-label">Полное наименование организации</label>
                                    <input type="text" class="form-control" id="company_legal_name" name="company_legal_name" 
                                           value="<?php echo htmlspecialchars($currentSettings['company_legal_name'] ?? ''); ?>" required>
                                    <small class="form-text text-muted">Отображается в подвале сайта</small>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label for="company_inn" class="form-label">ИНН</label>
                                    <input type="text" class="form-control" id="company_inn" name="company_inn" 
                                           value="<?php echo htmlspecialchars($currentSettings['company_inn'] ?? ''); ?>" 
                                           placeholder="1234567890">
                                    <small class="form-text text-muted">Идентификационный номер налогоплательщика</small>
                                </div>
                                
                                <div class="col-md-4 mb-3">
                                    <label for="company_ogrn" class="form-label">ОГРН</label>
                                    <input type="text" class="form-control" id="company_ogrn" name="company_ogrn" 
                                           value="<?php echo htmlspecialchars($currentSettings['company_ogrn'] ?? ''); ?>" 
                                           placeholder="1234567890123">
                                    <small class="form-text text-muted">Основной государственный регистрационный номер</small>
                                </div>
                                
                                <div class="col-md-4 mb-3">
                                    <label for="copyright_year" class="form-label">Годы Copyright</label>
                                    <input type="text" class="form-control" id="copyright_year" name="copyright_year" 
                                           value="<?php echo htmlspecialchars($currentSettings['copyright_year'] ?? ''); ?>" 
                                           placeholder="2025 - 2026" required>
                                    <small class="form-text text-muted">Например: 2025 - 2026</small>
                                </div>
                            </div>
                            
                            <div class="alert alert-info mt-3">
                                <i class="fas fa-info-circle"></i>
                                <strong>Важно:</strong> После сохранения настроек изменения сразу отобразятся на сайте. 
                                Убедитесь, что все данные введены корректно.
                            </div>
                        </div>
                    </div>

                    <!-- Кнопка сохранения -->
                    <div class="text-center mb-4">
                        <button type="submit" class="btn-save">
                            <i class="fas fa-save"></i> Сохранить все настройки
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script src="/assets/vendor/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
