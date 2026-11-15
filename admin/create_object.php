<?php
require_once '../config/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireAuth();

$db = Database::getInstance();
validateLotInput();

// Получаем статистику для бейджей
$stats = [
    'participate_requests' => $db->fetchOne("SELECT COUNT(*) as count FROM contact_requests WHERE is_read = 0 AND request_type = 'participation'")['count'] ?? 0,
    'requests' => $db->fetchOne("SELECT COUNT(*) as count FROM contact_requests WHERE is_read = 0 AND request_type = 'contact'")['count'] ?? 0,
    'reviews' => $db->fetchOne("SELECT COUNT(*) as count FROM reviews WHERE status = 'pending'")['count'] ?? 0,
];

$success = '';
$error = '';

// Обработка создания
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create') {
    $subject = trim($_POST['subject'] ?? '');
    
    if (empty($subject)) {
        $error = 'Название объекта обязательно!';
    } else {
        $slug='uchastok-'.bin2hex(random_bytes(10));
        $db->getConnection()->beginTransaction();
        // Создаем извещение
        $db->execute("INSERT INTO notices (notice_number, notice_status, applications_start_at, applications_end_at, auction_start_at) VALUES (?, ?, ?, ?, ?)", [
            'MANUAL-' . bin2hex(random_bytes(10)),
            'Создан вручную',
            $_POST['applications_start_at'] ?: null,
            $_POST['applications_end_at'] ?: null,
            $_POST['auction_start_at'] ?: null
        ]);
        
        $noticeId = $db->lastInsertId();
        
        // Создаем лот
        $db->execute("
            INSERT INTO lots (
                slug, notice_id, lot_number, subject, description, region, location,
                starting_price, deposit_amount, auction_step_amount, final_price,
                lot_status, ownership_form, property_category, characteristics, extra_attributes, lot_url
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ", [
            $slug,
            $noticeId,
            $_POST['lot_number'] ?? 1,
            $subject,
            trim($_POST['description'] ?? ''),
            trim($_POST['region'] ?? ''),
            trim($_POST['location'] ?? ''),
            $_POST['starting_price'] !== '' ? $_POST['starting_price'] : null,
            $_POST['deposit_amount'] !== '' ? $_POST['deposit_amount'] : null,
            $_POST['auction_step_amount'] !== '' ? $_POST['auction_step_amount'] : null,
            $_POST['final_price'] !== '' ? $_POST['final_price'] : null,
            trim($_POST['lot_status'] ?? 'Прием заявок'),
            trim($_POST['ownership_form'] ?? ''),
            trim($_POST['property_category'] ?? ''),
            trim($_POST['characteristics'] ?? ''),
            trim($_POST['extra_attributes'] ?? ''),
            trim($_POST['lot_url'] ?? '')
        ]);
        
        $newId = $db->lastInsertId();
        $db->getConnection()->commit();
        header("Location: edit_object.php?id=$newId&table=lots&created=1");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Создание объекта - Админ панель</title>
    <link href="/assets/vendor/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="<?php echo url('assets/css/admin.css'); ?>">
    <link rel="icon" type="image/png" href="<?php echo url('favicon.php'); ?>">
    <link rel="icon" type="image/x-icon" href="<?php echo url('assets/images/favicon.ico'); ?>">
    <style>
        .create-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
            border: 1px solid #e0f7fa;
            margin-bottom: 30px;
            overflow: hidden;
        }
        
        .create-card-header {
            background: linear-gradient(135deg, #00bcd4 0%, #0097a7 100%);
            color: white;
            padding: 20px 30px;
            border-bottom: none;
        }
        
        .create-card-header h5 {
            margin: 0;
            font-size: 18px;
            font-weight: 700;
        }
        
        .create-card-body {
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
        
        .btn-back {
            background: white;
            color: #0d5268;
            border: 2px solid white;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
        }
        
        .btn-back:hover {
            background: #0d5268;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(255,255,255,0.3);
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
                        <i class="fas fa-plus-circle"></i> Создание нового объекта
                    </h1>
                    <p style="margin: 0; opacity: 0.9; font-size: 14px;">
                        Добавление лота или объекта недвижимости
                    </p>
                </div>
                <a href="objects.php" class="btn-back">
                    <i class="fas fa-arrow-left"></i> Назад
                </a>
            </div>
            
            <div class="container-fluid py-4">

                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <input type="hidden" name="action" value="create">
                    
                    <div class="row">
                        <div class="col-lg-8">
                            <!-- Основная информация -->
                            <div class="create-card">
                                <div class="create-card-header">
                                    <h5 class="mb-0"><i class="fas fa-info-circle"></i> Основная информация</h5>
                                </div>
                                <div class="create-card-body">
                                    <div class="mb-3">
                                        <label for="subject" class="form-label">Название / Предмет торгов *</label>
                                        <input type="text" class="form-control form-control-lg" id="subject" name="subject" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="description" class="form-label">Описание</label>
                                        <textarea class="form-control" id="description" name="description" rows="5"></textarea>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-4 mb-3">
                                            <label for="lot_number" class="form-label">Номер лота</label>
                                            <input type="number" class="form-control" id="lot_number" name="lot_number" value="1">
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label for="region" class="form-label">Регион</label>
                                            <input type="text" class="form-control" id="region" name="region">
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label for="location" class="form-label">Местоположение</label>
                                            <input type="text" class="form-control" id="location" name="location">
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="property_category" class="form-label">Категория имущества</label>
                                            <input type="text" class="form-control" id="property_category" name="property_category">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="ownership_form" class="form-label">Форма собственности</label>
                                            <input type="text" class="form-control" id="ownership_form" name="ownership_form">
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="lot_url" class="form-label">Ссылка на лот</label>
                                        <input type="url" class="form-control" id="lot_url" name="lot_url">
                                    </div>
                                </div>
                            </div>

                            <!-- Финансовая информация -->
                            <div class="create-card">
                                <div class="create-card-header">
                                    <h5 class="mb-0"><i class="fas fa-ruble-sign"></i> Финансовая информация</h5>
                                </div>
                                <div class="create-card-body">
                                    <div class="row">
                                        <div class="col-md-3 mb-3">
                                            <label for="starting_price" class="form-label">Начальная цена</label>
                                            <div class="input-group">
                                                <input type="number" class="form-control" id="starting_price" name="starting_price" step="0.01">
                                                <span class="input-group-text">₽</span>
                                            </div>
                                        </div>
                                        <div class="col-md-3 mb-3">
                                            <label for="deposit_amount" class="form-label">Размер задатка</label>
                                            <div class="input-group">
                                                <input type="number" class="form-control" id="deposit_amount" name="deposit_amount" step="0.01">
                                                <span class="input-group-text">₽</span>
                                            </div>
                                        </div>
                                        <div class="col-md-3 mb-3">
                                            <label for="auction_step_amount" class="form-label">Шаг аукциона</label>
                                            <div class="input-group">
                                                <input type="number" class="form-control" id="auction_step_amount" name="auction_step_amount" step="0.01">
                                                <span class="input-group-text">₽</span>
                                            </div>
                                        </div>
                                        <div class="col-md-3 mb-3">
                                            <label for="final_price" class="form-label">Итоговая цена</label>
                                            <div class="input-group">
                                                <input type="number" class="form-control" id="final_price" name="final_price" step="0.01">
                                                <span class="input-group-text">₽</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Характеристики и атрибуты -->
                            <div class="create-card">
                                <div class="create-card-header">
                                    <h5 class="mb-0"><i class="fas fa-list"></i> Характеристики и атрибуты</h5>
                                </div>
                                <div class="create-card-body">
                                    <div class="mb-3">
                                        <label for="characteristics" class="form-label">Характеристики</label>
                                        <textarea class="form-control" id="characteristics" name="characteristics" rows="4"></textarea>
                                        <small class="form-text text-muted">Основные характеристики объекта</small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="extra_attributes" class="form-label">Дополнительные атрибуты</label>
                                        <textarea class="form-control" id="extra_attributes" name="extra_attributes" rows="4"></textarea>
                                        <small class="form-text text-muted">Дополнительная информация</small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="lot_status" class="form-label">Статус лота</label>
                                        <select class="form-select" id="lot_status" name="lot_status">
                                            <option value="Прием заявок" selected>Прием заявок</option>
                                            <option value="Опубликован">Опубликован</option>
                                            <option value="Завершен">Завершен</option>
                                            <option value="Отменен">Отменен</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <!-- Кнопки -->
                            <div class="create-card">
                                <div class="create-card-body">
                                    <button type="submit" class="btn-save">
                                        <i class="fas fa-plus"></i> Создать объект
                                    </button>
                                    <a href="objects.php" class="btn-back" style="display: inline-block; margin-left: 10px;">
                                        <i class="fas fa-times"></i> Отмена
                                    </a>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-4">
                            <!-- Даты -->
                            <div class="create-card">
                                <div class="create-card-header">
                                    <h5 class="mb-0"><i class="fas fa-calendar"></i> Даты и сроки</h5>
                                </div>
                                <div class="create-card-body">
                                    <div class="mb-3">
                                        <label for="applications_start_at" class="form-label">Начало приема заявок</label>
                                        <input type="datetime-local" class="form-control" id="applications_start_at" name="applications_start_at">
                                    </div>
                                    <div class="mb-3">
                                        <label for="applications_end_at" class="form-label">Окончание приема заявок</label>
                                        <input type="datetime-local" class="form-control" id="applications_end_at" name="applications_end_at">
                                    </div>
                                    <div class="mb-3">
                                        <label for="auction_start_at" class="form-label">Дата проведения торгов</label>
                                        <input type="datetime-local" class="form-control" id="auction_start_at" name="auction_start_at">
                                    </div>
                                </div>
                            </div>

                            <div class="alert alert-success">
                                <h6 class="alert-heading"><i class="fas fa-info-circle"></i> Подсказка</h6>
                                <p class="small mb-0">После создания вы сможете отредактировать все остальные поля объекта на странице редактирования.</p>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script src="/assets/vendor/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
