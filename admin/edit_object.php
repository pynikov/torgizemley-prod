<?php
require_once '../config/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireAuth();

$db = Database::getInstance();
validateLotInput();
$success = '';
$error = '';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$table = $_GET['table'] ?? 'lots';
if(!in_array($table,['lots'],true))appAbort(404,'Объект не найден.');

if (!$id) {
    header('Location: objects.php');
    exit;
}

// Получаем данные объекта
if ($table === 'lots') {
    $object = $db->fetchOne("
        SELECT l.*, n.applications_start_at, n.applications_end_at, n.auction_start_at, n.notice_number
        FROM lots l
        LEFT JOIN notices n ON l.notice_id = n.id
        WHERE l.id = ?
    ", [$id]);
} else {
    $object = $db->fetchOne("SELECT * FROM objects WHERE id = ?", [$id]);
}

if (!$object) {
    header('Location: objects.php');
    exit;
}

// Обработка сохранения
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save') {
    if ($table === 'lots') {
        $db->getConnection()->beginTransaction();
        $updates = [
            'subject' => trim($_POST['subject'] ?? ''),
            'description' => trim($_POST['description'] ?? ''),
            'region' => trim($_POST['region'] ?? ''),
            'location' => trim($_POST['location'] ?? ''),
            'starting_price' => $_POST['starting_price'] !== '' ? $_POST['starting_price'] : null,
            'deposit_amount' => $_POST['deposit_amount'] !== '' ? $_POST['deposit_amount'] : null,
            'auction_step_amount' => $_POST['auction_step_amount'] !== '' ? $_POST['auction_step_amount'] : null,
            'final_price' => $_POST['final_price'] !== '' ? $_POST['final_price'] : null,
            'lot_status' => trim($_POST['lot_status'] ?? ''),
            'ownership_form' => trim($_POST['ownership_form'] ?? ''),
            'property_category' => trim($_POST['property_category'] ?? ''),
            'characteristics' => trim($_POST['characteristics'] ?? ''),
            'extra_attributes' => trim($_POST['extra_attributes'] ?? ''),
            'lot_url' => trim($_POST['lot_url'] ?? ''),
        ];
        
        $db->execute("
            UPDATE lots SET 
            subject = ?,
            description = ?,
            region = ?,
            location = ?,
            starting_price = ?,
            deposit_amount = ?,
            auction_step_amount = ?,
            final_price = ?,
            lot_status = ?,
            ownership_form = ?,
            property_category = ?,
            characteristics = ?,
            extra_attributes = ?,
            lot_url = ?
            WHERE id = ?
        ", array_merge(array_values($updates), [$id]));
        
        // Обновляем также данные в таблице notices если они переданы
        if (isset($_POST['applications_start_at']) || isset($_POST['applications_end_at']) || isset($_POST['auction_start_at'])) {
            $noticeUpdates = [];
            $noticeParams = [];
            
            if (isset($_POST['applications_start_at'])) {
                $noticeUpdates[] = 'applications_start_at = ?';
                $noticeParams[] = $_POST['applications_start_at'] ?: null;
            }
            if (isset($_POST['applications_end_at'])) {
                $noticeUpdates[] = 'applications_end_at = ?';
                $noticeParams[] = $_POST['applications_end_at'] ?: null;
            }
            if (isset($_POST['auction_start_at'])) {
                $noticeUpdates[] = 'auction_start_at = ?';
                $noticeParams[] = $_POST['auction_start_at'] ?: null;
            }
            
            if (!empty($noticeUpdates) && $object['notice_id']) {
                $noticeParams[] = $object['notice_id'];
                $db->execute("UPDATE notices SET " . implode(', ', $noticeUpdates) . " WHERE id = ?", $noticeParams);
            }
        }
        
        $db->getConnection()->commit();
        $success = 'Объект успешно обновлен!';
        
        // Перезагружаем данные
        $object = $db->fetchOne("
            SELECT l.*, n.applications_start_at, n.applications_end_at, n.auction_start_at, n.notice_number
            FROM lots l
            LEFT JOIN notices n ON l.notice_id = n.id
            WHERE l.id = ?
        ", [$id]);
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Редактирование объекта - Админ панель</title>
    <link href="/assets/vendor/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="<?php echo url('assets/css/admin.css'); ?>">
    <link rel="icon" type="image/png" href="<?php echo url('favicon.php'); ?>">
    <link rel="icon" type="image/x-icon" href="<?php echo url('assets/images/favicon.ico'); ?>">
</head>
<body class="admin-body">
    <div class="admin-wrapper">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="admin-content">
            <div class="container-fluid">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1><i class="fas fa-edit"></i> Редактирование объекта #<?php echo $object['lot_number'] ?? $object['id']; ?></h1>
                    <a href="objects.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Назад к списку
                    </a>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <input type="hidden" name="action" value="save">
                    
                    <div class="row">
                        <div class="col-lg-8">
                            <!-- Основная информация -->
                            <div class="card mb-4">
                                <div class="card-header">
                                    <h5 class="mb-0"><i class="fas fa-info-circle"></i> Основная информация</h5>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label for="subject" class="form-label">Название / Предмет торгов *</label>
                                        <input type="text" class="form-control" id="subject" name="subject" 
                                               value="<?php echo htmlspecialchars($object['subject'] ?? ''); ?>" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="description" class="form-label">Описание</label>
                                        <textarea class="form-control" id="description" name="description" rows="5"><?php echo htmlspecialchars($object['description'] ?? ''); ?></textarea>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="region" class="form-label">Регион</label>
                                            <input type="text" class="form-control" id="region" name="region" 
                                                   value="<?php echo htmlspecialchars($object['region'] ?? ''); ?>">
                                        </div>
                                        
                                        <div class="col-md-6 mb-3">
                                            <label for="location" class="form-label">Местоположение</label>
                                            <input type="text" class="form-control" id="location" name="location" 
                                                   value="<?php echo htmlspecialchars($object['location'] ?? ''); ?>">
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="property_category" class="form-label">Категория имущества</label>
                                            <input type="text" class="form-control" id="property_category" name="property_category" 
                                                   value="<?php echo htmlspecialchars($object['property_category'] ?? ''); ?>">
                                        </div>
                                        
                                        <div class="col-md-6 mb-3">
                                            <label for="ownership_form" class="form-label">Форма собственности</label>
                                            <input type="text" class="form-control" id="ownership_form" name="ownership_form" 
                                                   value="<?php echo htmlspecialchars($object['ownership_form'] ?? ''); ?>">
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="lot_url" class="form-label">Ссылка на лот</label>
                                        <input type="url" class="form-control" id="lot_url" name="lot_url" 
                                               value="<?php echo htmlspecialchars($object['lot_url'] ?? ''); ?>">
                                    </div>
                                </div>
                            </div>

                            <!-- Финансовая информация -->
                            <div class="card mb-4">
                                <div class="card-header">
                                    <h5 class="mb-0"><i class="fas fa-ruble-sign"></i> Финансовая информация</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-3 mb-3">
                                            <label for="starting_price" class="form-label">Начальная цена</label>
                                            <div class="input-group">
                                                <input type="number" class="form-control" id="starting_price" name="starting_price" 
                                                       value="<?php echo $object['starting_price'] ?? ''; ?>" step="0.01">
                                                <span class="input-group-text">₽</span>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-3 mb-3">
                                            <label for="deposit_amount" class="form-label">Размер задатка</label>
                                            <div class="input-group">
                                                <input type="number" class="form-control" id="deposit_amount" name="deposit_amount" 
                                                       value="<?php echo $object['deposit_amount'] ?? ''; ?>" step="0.01">
                                                <span class="input-group-text">₽</span>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-3 mb-3">
                                            <label for="auction_step_amount" class="form-label">Шаг аукциона</label>
                                            <div class="input-group">
                                                <input type="number" class="form-control" id="auction_step_amount" name="auction_step_amount" 
                                                       value="<?php echo $object['auction_step_amount'] ?? ''; ?>" step="0.01">
                                                <span class="input-group-text">₽</span>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-3 mb-3">
                                            <label for="final_price" class="form-label">Итоговая цена</label>
                                            <div class="input-group">
                                                <input type="number" class="form-control" id="final_price" name="final_price" 
                                                       value="<?php echo $object['final_price'] ?? ''; ?>" step="0.01">
                                                <span class="input-group-text">₽</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Характеристики и атрибуты -->
                            <div class="card mb-4">
                                <div class="card-header">
                                    <h5 class="mb-0"><i class="fas fa-list"></i> Характеристики и атрибуты</h5>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label for="characteristics" class="form-label">Характеристики</label>
                                        <textarea class="form-control" id="characteristics" name="characteristics" rows="4"><?php echo htmlspecialchars(lotAttributeText($object['characteristics'] ?? '')); ?></textarea>
                                        <small class="form-text text-muted">Характеристики в формате «название : значение», каждая с новой строки</small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="extra_attributes" class="form-label">Дополнительные атрибуты</label>
                                        <textarea class="form-control" id="extra_attributes" name="extra_attributes" rows="4"><?php echo htmlspecialchars(lotAttributeText($object['extra_attributes'] ?? '')); ?></textarea>
                                        <small class="form-text text-muted">Дополнительные сведения в формате «название : значение»</small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="lot_status" class="form-label">Статус лота</label>
                                        <select class="form-select" id="lot_status" name="lot_status">
                                            <option value="Прием заявок" <?php echo ($object['lot_status'] ?? '') === 'Прием заявок' ? 'selected' : ''; ?>>Прием заявок</option>
                                            <option value="Опубликован" <?php echo ($object['lot_status'] ?? '') === 'Опубликован' ? 'selected' : ''; ?>>Опубликован</option>
                                            <option value="Завершен" <?php echo ($object['lot_status'] ?? '') === 'Завершен' ? 'selected' : ''; ?>>Завершен</option>
                                            <option value="Отменен" <?php echo ($object['lot_status'] ?? '') === 'Отменен' ? 'selected' : ''; ?>>Отменен</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <!-- Даты торгов -->
                            <div class="card mb-4">
                                <div class="card-header">
                                    <h5 class="mb-0"><i class="fas fa-calendar"></i> Даты и сроки</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-4 mb-3">
                                            <label for="applications_start_at" class="form-label">Начало приема заявок</label>
                                            <input type="datetime-local" class="form-control" id="applications_start_at" name="applications_start_at" 
                                                   value="<?php echo isset($object['applications_start_at']) ? date('Y-m-d\TH:i', strtotime($object['applications_start_at'])) : ''; ?>">
                                        </div>
                                        
                                        <div class="col-md-4 mb-3">
                                            <label for="applications_end_at" class="form-label">Окончание приема заявок</label>
                                            <input type="datetime-local" class="form-control" id="applications_end_at" name="applications_end_at" 
                                                   value="<?php echo isset($object['applications_end_at']) ? date('Y-m-d\TH:i', strtotime($object['applications_end_at'])) : ''; ?>">
                                        </div>
                                        
                                        <div class="col-md-4 mb-3">
                                            <label for="auction_start_at" class="form-label">Дата проведения торгов</label>
                                            <input type="datetime-local" class="form-control" id="auction_start_at" name="auction_start_at" 
                                                   value="<?php echo isset($object['auction_start_at']) ? date('Y-m-d\TH:i', strtotime($object['auction_start_at'])) : ''; ?>">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Кнопки сохранения -->
                            <div class="card">
                                <div class="card-body">
                                    <div class="d-flex gap-2">
                                        <button type="submit" class="btn btn-success btn-lg">
                                            <i class="fas fa-save"></i> Сохранить изменения
                                        </button>
                                        <a href="objects.php" class="btn btn-secondary btn-lg">
                                            <i class="fas fa-times"></i> Отмена
                                        </a>
                                        <a href="<?php echo url('object/' . $object['slug']); ?>" target="_blank" class="btn btn-info btn-lg ms-auto">
                                            <i class="fas fa-eye"></i> Просмотр на сайте
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-4">
                            <!-- Информация о торгах -->
                            <div class="card mb-4">
                                <div class="card-header bg-info text-white">
                                    <h5 class="mb-0"><i class="fas fa-gavel"></i> Информация о торгах</h5>
                                </div>
                                <div class="card-body">
                                    <?php if (isset($object['notice_number'])): ?>
                                        <p class="mb-2"><strong>Номер извещения:</strong><br>
                                        <?php echo htmlspecialchars($object['notice_number']); ?></p>
                                    <?php endif; ?>
                                    
                                    <?php if (isset($object['lot_number'])): ?>
                                        <p class="mb-2"><strong>Номер лота:</strong><br>
                                        <?php echo htmlspecialchars($object['lot_number']); ?></p>
                                    <?php endif; ?>
                                    
                                    <?php if (isset($object['applications_start_at'])): ?>
                                        <p class="mb-2"><strong>Начало приема заявок:</strong><br>
                                        <?php echo date('d.m.Y H:i', strtotime($object['applications_start_at'])); ?></p>
                                    <?php endif; ?>
                                    
                                    <?php if (isset($object['applications_end_at'])): ?>
                                        <p class="mb-2"><strong>Окончание приема заявок:</strong><br>
                                        <?php echo date('d.m.Y H:i', strtotime($object['applications_end_at'])); ?></p>
                                    <?php endif; ?>
                                    
                                    <?php if (isset($object['auction_start_at'])): ?>
                                        <p class="mb-0"><strong>Дата проведения торгов:</strong><br>
                                        <?php echo date('d.m.Y H:i', strtotime($object['auction_start_at'])); ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Дополнительная информация -->
                            <div class="card">
                                <div class="card-header bg-secondary text-white">
                                    <h5 class="mb-0"><i class="fas fa-info"></i> Дополнительно</h5>
                                </div>
                                <div class="card-body">
                                    <p class="mb-2 small"><strong>ID в базе:</strong> <?php echo $object['id']; ?></p>
                                    <p class="mb-2 small"><strong>Slug:</strong> <?php echo htmlspecialchars($object['slug']); ?></p>
                                    <p class="mb-0 small"><strong>Таблица:</strong> <?php echo $table; ?></p>
                                </div>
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
