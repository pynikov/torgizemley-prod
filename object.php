<?php
require_once 'config/config.php';
require_once INCLUDES_PATH . 'db.php';
require_once INCLUDES_PATH . 'functions.php';
require_once INCLUDES_PATH . 'auth.php';

$db = Database::getInstance();

// Проверяем slug или id
$slug = isset($_GET['slug']) ? trim($_GET['slug']) : '';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$slug && !$id) {
    redirect(url('catalog.php'));
}

// Получаем данные лота с информацией об извещении и организаторе
if ($slug) {
    $object = $db->fetchOne("
        SELECT l.*, 
               n.notice_number, n.trade_type, n.auction_form, n.platform, n.notice_status, 
               n.notice_url, n.applications_start_at, n.applications_end_at, 
               n.applications_review_date, n.auction_start_at,
               org_notice.name as organizer_name, org_notice.inn as organizer_inn, org_notice.kpp as organizer_kpp,
               org_owner.name as owner_name, org_owner.inn as owner_inn, org_owner.kpp as owner_kpp
        FROM lots l 
        LEFT JOIN notices n ON l.notice_id = n.id 
        LEFT JOIN organizations org_notice ON n.organizer_id = org_notice.id
        LEFT JOIN organizations org_owner ON l.owner_id = org_owner.id
        WHERE l.slug = ? 
        LIMIT 1
    ", [$slug]);
} else {
    // Если открывают по ID - получаем объект и делаем редирект на SEO URL
    $object = $db->fetchOne("
        SELECT l.*, 
               n.notice_number, n.trade_type, n.auction_form, n.platform, n.notice_status, 
               n.notice_url, n.applications_start_at, n.applications_end_at, 
               n.applications_review_date, n.auction_start_at,
               org_notice.name as organizer_name, org_notice.inn as organizer_inn, org_notice.kpp as organizer_kpp,
               org_owner.name as owner_name, org_owner.inn as owner_inn, org_owner.kpp as owner_kpp
        FROM lots l 
        LEFT JOIN notices n ON l.notice_id = n.id 
        LEFT JOIN organizations org_notice ON n.organizer_id = org_notice.id
        LEFT JOIN organizations org_owner ON l.owner_id = org_owner.id
        WHERE l.id = ? 
        LIMIT 1
    ", [$id]);
    
    // Если нашли объект и у него есть slug - делаем 301 редирект на SEO URL
    if ($object && !empty($object['slug'])) {
        header('HTTP/1.1 301 Moved Permanently');
        header('Location: ' . seoUrl('object', ['slug' => $object['slug']]));
        exit;
    }
}

if (!$object) appAbort(404,'Объект не найден.');

if(!PUBLIC_DEMO){
// Отслеживание просмотров лота
$visitorId = $_COOKIE['visitor_id'] ?? md5($_SERVER['REMOTE_ADDR'] . $_SERVER['HTTP_USER_AGENT']);
if (!isset($_COOKIE['visitor_id'])) {
    setcookie('visitor_id', $visitorId, time() + 63072000, '/'); // 2 года
}

// Добавляем просмотр (IGNORE для избежания дублей)
try {
    $db->execute(
        "INSERT IGNORE INTO lot_views (lot_id, visitor_id, ip_address, view_date) 
         VALUES (?, ?, ?, CURDATE())",
        [$object['id'], $visitorId, $_SERVER['REMOTE_ADDR']]
    );
} catch (Exception $e) {
    // Игнорируем ошибки отслеживания
}

}
// Получаем статистику просмотров
$totalViews = $db->fetchOne("SELECT COUNT(DISTINCT visitor_id) as count FROM lot_views WHERE lot_id = ?", [$object['id']])['count'] ?? 0;
$todayViews = $db->fetchOne("SELECT COUNT(DISTINCT visitor_id) as count FROM lot_views WHERE lot_id = ? AND view_date = CURDATE()", [$object['id']])['count'] ?? 0;
$yesterdayViews = $db->fetchOne("SELECT COUNT(DISTINCT visitor_id) as count FROM lot_views WHERE lot_id = ? AND view_date = DATE_SUB(CURDATE(), INTERVAL 1 DAY)", [$object['id']])['count'] ?? 0;
$last7DaysViews = $db->fetchOne("SELECT COUNT(DISTINCT visitor_id) as count FROM lot_views WHERE lot_id = ? AND view_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)", [$object['id']])['count'] ?? 0;

// Статистика по дням (последние 7 дней)
$viewsByDay = $db->fetchAll("
    SELECT view_date, COUNT(DISTINCT visitor_id) as count 
    FROM lot_views 
    WHERE lot_id = ? AND view_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY view_date 
    ORDER BY view_date DESC
", [$object['id']]);

// Функция для извлечения адреса из subject для title
function extractAddress($subject) {
    if (empty($subject)) {
        return '';
    }
    
    // Убираем лишние фразы перед адресом
    $address = $subject;
    
    // Убираем "Продажа имущества, находящегося в собственности города Москвы:" и подобное
    $address = preg_replace('/^.+?находящегося в собственности\s+города?\s+[^:]+:\s*/iu', '', $address);
    // Убираем "города Москвы, жилое помещение по адресу:" и подобные конструкции
    $address = preg_replace('/^города?\s+[^,]+,\s*жилое помещение по адресу:\s*/iu', '', $address);
    $address = preg_replace('/^города?\s+[^,]+,\s*(?:земельный участок|помещение|квартира|дом)\s+по адресу:\s*/iu', '', $address);
    $address = preg_replace('/^жилое помещение по адресу:\s*/iu', '', $address);
    
    // Паттерны для извлечения адреса С кадастровым номером
    $patterns = [
        // Паттерн 1: "Объект: адрес ... кадастровый номер: ХХХ" (включаем кадастровый номер)
        '/Объект:\s*(.+?кадастровый номер:\s*[^\s,\.]+)/iu',
        // Паттерн 2: Начинается с г./обл./р-н/ул. ... кадастровый номер (включаем кадастровый номер)
        '/((?:обл|г\.|город|р-н|район|с\.|село|д\.|деревня|ул\.|улица|пр-кт|проспект).+?кадастровый номер:\s*[^\s,\.]+)/iu',
        // Паттерн 3: "местоположение:" или "адрес:" до конца или запятой
        '/(?:местоположение|адрес):\s*(.+?)(?:,\s*вправе|$)/iu',
        // Паттерн 4: Извлекаем из длинного текста между "Российская Федерация" и "вправе"
        '/Российская Федерация,\s*(.+?)(?:,\s*вправе|$)/iu',
    ];
    
    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $address, $matches)) {
            $result = trim($matches[1]);
            // Убираем лишние пробелы
            $result = preg_replace('/\s+/', ' ', $result);
            
            // Обрезаем всё после кадастрового номера (оставляем только сам номер без точки/запятой)
            if (preg_match('/(.*кадастровый номер:\s*[\d:]+)/iu', $result, $kadMatch)) {
                $result = $kadMatch[1];
            }
            
            // Добавляем "Объект: " если его нет
            if (!preg_match('/^Объект:/iu', $result)) {
                $result = 'Объект: ' . $result;
            }
            
            // Если адрес слишком длинный (более 200 символов), берем первые 180
            if (mb_strlen($result) > 200) {
                $result = mb_substr($result, 0, 180) . '...';
            }
            return $result;
        }
    }
    
    // Если паттерны не сработали, добавляем "Объект:" и берем первые 150 символов
    $short = mb_substr($subject, 0, 150);
    if (mb_strlen($subject) > 150) {
        $short .= '...';
    }
    if (!preg_match('/^Объект:/iu', $short)) {
        $short = 'Объект: ' . $short;
    }
    return $short;
}

// Извлекаем адрес для мета-тегов
$objectAddress = extractAddress($object['subject']);

// Формируем динамические мета-теги
$pageTitle = $objectAddress ? $objectAddress : 'Лот №' . $object['lot_number'] . ' - ' . SITE_NAME;

// Description - полный текст описания (subject)
$pageDescription = $object['subject'];
// Убираем HTML теги если есть
$pageDescription = strip_tags($pageDescription);
// Ограничиваем длину description до 300 символов для SEO
if (mb_strlen($pageDescription) > 300) {
    $pageDescription = mb_substr($pageDescription, 0, 297) . '...';
}

$pageKeywords = '';
if ($object['region']) {
    $pageKeywords .= $object['region'] . ', ';
}
$pageKeywords .= 'земельные торги, аукцион земли, купить участок';
if ($object['property_category']) {
    $pageKeywords .= ', ' . $object['property_category'];
}

// Проверяем, архивный ли объект
$isArchived = false;
if ($object['applications_end_at']) {
    $isArchived = strtotime($object['applications_end_at']) < time();
}

include TEMPLATES_PATH . DEFAULT_TEMPLATE . '/header.php';
?>

<?php if ($isArchived): ?>
<style>
.object-page {
    position: relative;
}
.archive-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(13, 82, 104, 0.4);
    z-index: 9998;
    display: flex;
    align-items: center;
    justify-content: center;
    backdrop-filter: blur(3px);
}
.archive-notice {
    background: rgba(255, 255, 255, 0.95);
    padding: 40px;
    border-radius: 15px;
    box-shadow: 0 10px 40px rgba(13, 82, 104, 0.3);
    border: 2px solid rgba(38, 122, 155, 0.3);
    max-width: 500px;
    width: 90%;
    text-align: center;
    position: relative;
    z-index: 9999;
    animation: archiveSlideIn 0.3s ease-out;
}
@keyframes archiveSlideIn {
    from {
        opacity: 0;
        transform: translateY(-30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
.archive-notice-icon {
    font-size: 64px;
    color: #267a9b;
    margin-bottom: 20px;
    text-shadow: 0 2px 10px rgba(38, 122, 155, 0.2);
}
.archive-notice h3 {
    color: #0d5268;
    font-size: 24px;
    margin-bottom: 15px;
    font-weight: 600;
}
.archive-notice p {
    color: #555;
    font-size: 16px;
    margin-bottom: 25px;
    line-height: 1.6;
}
.archive-notice-date {
    background: linear-gradient(135deg, rgba(77, 168, 208, 0.2) 0%, rgba(38, 122, 155, 0.2) 100%);
    color: #0d5268;
    padding: 10px 15px;
    border-radius: 8px;
    font-weight: 500;
    margin-bottom: 20px;
    display: inline-block;
    border: 1px solid rgba(38, 122, 155, 0.3);
}
.archive-notice .btn {
    background: linear-gradient(to right, #0d5268 0%, #267a9b 50%, #4da8d0 100%);
    border: none;
    padding: 12px 30px;
    font-size: 16px;
    font-weight: 500;
    transition: all 0.3s;
    color: #fff;
}
.archive-notice .btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 20px rgba(38, 122, 155, 0.5);
    background: linear-gradient(to right, #267a9b 0%, #4da8d0 100%);
}
</style>

<div class="archive-overlay">
    <div class="archive-notice">
        <div class="archive-notice-icon">
            <i class="fas fa-archive"></i>
        </div>
        <h3>Объект в архиве</h3>
        <p>Данный объект находится в архиве. Срок подачи заявок истёк.</p>
        <?php if ($object['applications_end_at']): ?>
        <div class="archive-notice-date">
            <i class="fas fa-calendar-times"></i> Приём заявок завершён: <?php echo date('d.m.Y', strtotime($object['applications_end_at'])); ?>
        </div>
        <?php endif; ?>
        <p style="font-size: 14px; color: #999;">Вы можете ознакомиться с информацией об объекте ниже</p>
        <button class="btn btn-primary" onclick="this.closest('.archive-overlay').style.display='none'">
            <i class="fas fa-eye"></i> Просмотреть объект
        </button>
    </div>
</div>
<?php endif; ?>

<div class="object-page py-4">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?php echo url(); ?>">Главная</a></li>
                <li class="breadcrumb-item"><a href="<?php echo url('catalog.php'); ?>">Каталог</a></li>
                <li class="breadcrumb-item active">Лот №<?php echo sanitize($object['lot_number']); ?></li>
            </ol>
        </nav>
        
        <div class="row">
            <div class="col-lg-8">
                <div class="card mb-4">
                    <div class="card-body">
                        <div class="print-header">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div class="print-badges">
                                    <span class="badge bg-primary fs-6">Лот №<?php echo sanitize($object['lot_number']); ?></span>
                                    <span class="badge bg-info ms-2"><?php echo sanitize($object['lot_status']); ?></span>
                                    <?php if ($object['notice_number']): ?>
                                        <span class="badge bg-secondary ms-2"><i class="fas fa-file-alt"></i> Извещение: <?php echo sanitize($object['notice_number']); ?></span>
                                    <?php endif; ?>
                                </div>
                                <a href="<?php echo url('print.php?id=' . $object['id']); ?>" class="btn btn-sm btn-outline-secondary" target="_blank">
                                    <i class="fas fa-print"></i> Печать
                                </a>
                            </div>
                            
                            <h1><?php echo sanitize($object['subject']); ?></h1>
                        </div>
                        
                        <?php if ($object['starting_price']): ?>
                        <div class="price-display-block">
                            <div class="row g-3">
                                <div class="col-md-<?php echo $object['final_price'] ? '6' : '12'; ?>">
                                    <div class="price-card price-start">
                                        <div class="price-label">Начальная цена</div>
                                        <div class="price-value">
                                            <?php echo number_format($object['starting_price'], 0, ',', ' '); ?> <span class="price-currency">₽</span>
                                        </div>
                                    </div>
                                </div>
                                <?php if ($object['final_price']): ?>
                                <div class="col-md-6">
                                    <div class="price-card price-final">
                                        <div class="price-label">Финальная цена</div>
                                        <div class="price-value">
                                            <?php echo number_format($object['final_price'], 0, ',', ' '); ?> <span class="price-currency">₽</span>
                                        </div>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($object['description']): ?>
                        <h5 class="mb-3">Описание</h5>
                        <div class="alert alert-light object-description">
                            <?php echo nl2br(sanitize($object['description'])); ?>
                        </div>
                        <?php endif; ?>
                        
                        <h5 class="mb-3 mt-4">Основная информация</h5>
                        <table class="table table-bordered">
                            <tbody>
                            <?php if ($object['region']): ?>
                            <tr>
                                <th width="40%">Регион</th>
                                <td><?php echo sanitize($object['region']); ?></td>
                            </tr>
                            <?php endif; ?>
                            
                            <?php if ($object['location']): ?>
                            <tr>
                                <th>Местоположение</th>
                                <td><?php echo sanitize($object['location']); ?></td>
                            </tr>
                            <?php endif; ?>
                            
                            <?php if ($object['property_category']): ?>
                            <tr>
                                <th>Категория</th>
                                <td><strong><?php echo sanitize($object['property_category']); ?></strong></td>
                            </tr>
                            <?php endif; ?>
                            
                            <?php if ($object['ownership_form']): ?>
                            <tr>
                                <th>Форма собственности</th>
                                <td><?php echo sanitize($object['ownership_form']); ?></td>
                            </tr>
                            <?php endif; ?>
                            
                            <?php if ($object['deposit_amount']): ?>
                            <tr>
                                <th>Задаток</th>
                                <td><strong class="text-warning"><?php echo number_format($object['deposit_amount'], 2, ',', ' '); ?> ₽</strong></td>
                            </tr>
                            <?php endif; ?>
                            
                            <?php if ($object['auction_step_amount']): ?>
                            <tr>
                                <th>Шаг аукциона</th>
                                <td><?php echo number_format($object['auction_step_amount'], 2, ',', ' '); ?> ₽</td>
                            </tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                        
                        <?php if ($object['characteristics']): ?>
                        <h5 class="mb-3 mt-4">Характеристики</h5>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <tbody>
                            <?php 
                            // Разделяем по ; и парсим заголовок : значение
                            $characteristics = $object['characteristics'];
                            $items = preg_split('/\s*;\s*/', $characteristics);
                            $items = array_filter($items);
                            
                            foreach ($items as $item) {
                                $item = trim($item);
                                if ($item) {
                                    // Ищем разделитель :
                                    if (strpos($item, ' : ') !== false) {
                                        list($label, $value) = explode(' : ', $item, 2);
                                        echo '<tr>';
                                        echo '<th width="40%" class="fw-normal text-muted">' . sanitize(trim($label)) . '</th>';
                                        echo '<td>' . sanitize(trim($value)) . '</td>';
                                        echo '</tr>';
                                    } else {
                                        // Если нет разделителя, выводим как одну колонку
                                        echo '<tr><td colspan="2">' . sanitize($item) . '</td></tr>';
                                    }
                                }
                            }
                            ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($object['extra_attributes']): ?>
                        <h5 class="mb-3 mt-4">Дополнительные сведения</h5>
                        <div class="card bg-light">
                            <div class="card-body">
                                <table class="table table-sm table-borderless mb-0">
                                    <tbody>
                                <?php 
                                // Разделяем по ; и парсим заголовок : значение
                                $extraAttrs = $object['extra_attributes'];
                                $items = preg_split('/\s*;\s*/', $extraAttrs);
                                $items = array_filter($items);
                                
                                foreach ($items as $item) {
                                    $item = trim($item);
                                    if ($item) {
                                        // Ищем разделитель :
                                        if (strpos($item, ' : ') !== false) {
                                            list($label, $value) = explode(' : ', $item, 2);
                                            echo '<tr>';
                                            echo '<td width="45%" class="fw-bold text-primary">' . sanitize(trim($label)) . '</td>';
                                            echo '<td>' . sanitize(trim($value)) . '</td>';
                                            echo '</tr>';
                                        } else {
                                            // Если нет разделителя, выводим как одну строку
                                            echo '<tr><td colspan="2" class="text-muted"><em>' . sanitize($item) . '</em></td></tr>';
                                        }
                                    }
                                }
                                ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <?php endif; ?>
                        

                    </div>
                </div>
            </div>
            
            <div class="col-lg-4">
                <!-- Информация о торгах -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-gavel"></i> Информация о торгах</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($object['trade_type']): ?>
                        <p><strong>Вид торгов:</strong><br>
                           <?php echo sanitize($object['trade_type']); ?>
                        </p>
                        <?php endif; ?>
                        
                        <?php if ($object['auction_form']): ?>
                        <p><strong>Форма торгов:</strong><br>
                           <?php echo sanitize($object['auction_form']); ?>
                        </p>
                        <?php endif; ?>
                        
                        <?php if ($object['platform']): ?>
                        <p><strong>Площадка:</strong><br>
                           <?php echo sanitize($object['platform']); ?>
                        </p>
                        <?php endif; ?>
                        
                        <?php if ($object['auction_start_at']): ?>
                        <p><strong>Дата торгов:</strong><br>
                           <span class="text-primary"><?php echo date('d.m.Y H:i', strtotime($object['auction_start_at'])); ?></span>
                        </p>
                        <?php endif; ?>
                        
                        <?php if ($object['applications_start_at']): ?>
                        <p><strong>Прием заявок:</strong><br>
                           с <?php echo date('d.m.Y H:i', strtotime($object['applications_start_at'])); ?><br>
                           <?php if ($object['applications_end_at']): ?>
                               до <?php echo date('d.m.Y H:i', strtotime($object['applications_end_at'])); ?>
                           <?php endif; ?>
                        </p>
                        <?php endif; ?>
                        
                        <?php if ($object['notice_url']): ?>
                        <a href="<?php echo sanitize($object['notice_url']); ?>" class="btn btn-outline-primary w-100 mb-2" target="_blank">
                            <i class="fas fa-external-link-alt"></i> Извещение на torgi.gov.ru
                        </a>
                        <?php endif; ?>
                        
                        <?php if ($object['lot_url']): ?>
                        <a href="<?php echo sanitize($object['lot_url']); ?>" class="btn btn-outline-primary w-100 mb-2" target="_blank">
                            <i class="fas fa-file-alt"></i> Карточка лота
                        </a>
                        <?php endif; ?>
                        
                        <button type="button" class="btn btn-primary w-100" data-bs-toggle="modal" data-bs-target="#participateModal">
                            <i class="fas fa-gavel"></i> Принять участие в торгах
                        </button>
                    </div>
                </div>
                
                <!-- Организатор -->
                <?php if ($object['organizer_name']): ?>
                <div class="card mb-3">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-building"></i> Организатор</h5>
                    </div>
                    <div class="card-body">
                        <p class="mb-2"><strong><?php echo sanitize($object['organizer_name']); ?></strong></p>
                        
                        <?php if ($object['organizer_inn']): ?>
                        <p class="mb-1 small">
                            <i class="fas fa-info-circle"></i> ИНН: <?php echo sanitize($object['organizer_inn']); ?>
                        </p>
                        <?php endif; ?>
                        
                        <?php if ($object['organizer_kpp']): ?>
                        <p class="mb-0 small">
                            <i class="fas fa-info-circle"></i> КПП: <?php echo sanitize($object['organizer_kpp']); ?>
                        </p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Правообладатель -->
                <?php if ($object['owner_name']): ?>
                <div class="card mb-3">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-user-tie"></i> Правообладатель</h5>
                    </div>
                    <div class="card-body">
                        <p class="mb-2"><strong><?php echo sanitize($object['owner_name']); ?></strong></p>
                        
                        <?php if ($object['owner_inn']): ?>
                        <p class="mb-1 small">
                            <i class="fas fa-info-circle"></i> ИНН: <?php echo sanitize($object['owner_inn']); ?>
                        </p>
                        <?php endif; ?>
                        
                        <?php if ($object['owner_kpp']): ?>
                        <p class="mb-0 small">
                            <i class="fas fa-info-circle"></i> КПП: <?php echo sanitize($object['owner_kpp']); ?>
                        </p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Статистика интереса к лоту -->
                <div class="card shadow-sm border-0">
                    <div class="card-header" style="background: linear-gradient(to right, #0d5268 0%, #267a9b 50%, #4da8d0 100%); color: white;">
                        <h5 class="mb-0"><i class="fas fa-users"></i> Интересовались лотом</h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-4 mb-4">
                            <div class="col-md-6">
                                <div class="text-center p-4 rounded-4 shadow" style="background: linear-gradient(135deg, #2196f3 0%, #1976d2 100%); color: white; border: 3px solid rgba(255,255,255,0.2);">
                                    <i class="fas fa-eye fa-3x mb-3" style="opacity: 0.9; filter: drop-shadow(0 2px 4px rgba(0,0,0,0.3));"></i>
                                    <h1 class="mb-2 fw-bold" style="font-size: 3rem; text-shadow: 2px 2px 4px rgba(0,0,0,0.2);"><?php echo number_format($totalViews, 0, ',', ' '); ?></h1>
                                    <div style="font-size: 1.1rem; font-weight: 600; letter-spacing: 0.5px;">Всего человек</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="text-center p-4 rounded-4 shadow" style="background: linear-gradient(135deg, #00bcd4 0%, #0097a7 100%); color: white; border: 3px solid rgba(255,255,255,0.2);">
                                    <i class="fas fa-calendar-week fa-3x mb-3" style="opacity: 0.9; filter: drop-shadow(0 2px 4px rgba(0,0,0,0.3));"></i>
                                    <h1 class="mb-2 fw-bold" style="font-size: 3rem; text-shadow: 2px 2px 4px rgba(0,0,0,0.2);"><?php echo number_format($last7DaysViews, 0, ',', ' '); ?></h1>
                                    <div style="font-size: 1.1rem; font-weight: 600; letter-spacing: 0.5px;">За 7 дней</div>
                                </div>
                            </div>
                        </div>
                        
                        <?php if (!empty($viewsByDay)): ?>
                        <div class="mb-4">
                            <h6 class="mb-3 text-muted fw-bold"><i class="fas fa-chart-line text-primary"></i> Просмотры по дням</h6>
                            <div class="list-group">
                                <?php 
                                $maxCount = max(array_column($viewsByDay, 'count'));
                                foreach ($viewsByDay as $dayView): 
                                    $percentage = $maxCount > 0 ? ($dayView['count'] / $maxCount) * 100 : 0;
                                ?>
                                <div class="list-group-item border-0 px-0 py-2">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="small">
                                            <?php 
                                            $date = strtotime($dayView['view_date']);
                                            if ($dayView['view_date'] == date('Y-m-d')) {
                                                echo '<strong class="text-primary"><i class="fas fa-circle fa-xs"></i> Сегодня</strong>';
                                            } elseif ($dayView['view_date'] == date('Y-m-d', strtotime('-1 day'))) {
                                                echo '<strong class="text-secondary"><i class="fas fa-circle fa-xs"></i> Вчера</strong>';
                                            } else {
                                                echo '<span class="text-muted">' . date('d.m.Y', $date) . '</span>';
                                            }
                                            ?>
                                        </span>
                                        <span class="badge bg-primary rounded-pill"><?php echo $dayView['count']; ?> чел.</span>
                                    </div>
                                    <div class="progress" style="height: 6px;">
                                        <div class="progress-bar bg-primary" role="progressbar" 
                                             style="width: <?php echo $percentage; ?>%" 
                                             aria-valuenow="<?php echo $dayView['count']; ?>" 
                                             aria-valuemin="0" aria-valuemax="<?php echo $maxCount; ?>">
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <div class="p-3 rounded-3" style="<?php 
                            if ($totalViews >= 50) {
                                echo 'background: rgba(255, 87, 34, 0.1); border: 2px solid #ff5722;';
                            } elseif ($totalViews >= 20) {
                                echo 'background: rgba(77, 168, 208, 0.1); border: 2px solid #4da8d0;';
                            } else {
                                echo 'background: rgba(38, 122, 155, 0.1); border: 2px solid #267a9b;';
                            }
                        ?>">
                            <div class="d-flex align-items-center">
                                <div class="me-3">
                                    <i class="fas <?php 
                                        if ($totalViews >= 50) {
                                            echo 'fa-fire fa-2x';
                                        } elseif ($totalViews >= 20) {
                                            echo 'fa-chart-line fa-2x';
                                        } else {
                                            echo 'fa-info-circle fa-2x';
                                        }
                                    ?>" style="color: <?php 
                                        if ($totalViews >= 50) {
                                            echo '#ff5722';
                                        } elseif ($totalViews >= 20) {
                                            echo '#4da8d0';
                                        } else {
                                            echo '#267a9b';
                                        }
                                    ?>;"></i>
                                </div>
                                <div>
                                    <strong style="color: <?php 
                                        if ($totalViews >= 50) {
                                            echo '#ff5722';
                                        } elseif ($totalViews >= 20) {
                                            echo '#0d5268';
                                        } else {
                                            echo '#267a9b';
                                        }
                                    ?>;">
                                        <?php 
                                        if ($totalViews >= 50) {
                                            echo 'Высокий интерес к объекту!';
                                        } elseif ($totalViews >= 20) {
                                            echo 'Средний интерес к объекту';
                                        } else {
                                            echo 'Начните первым!';
                                        }
                                        ?>
                                    </strong>
                                    <br>
                                    <small class="text-muted">
                                        <?php 
                                        if ($totalViews >= 50) {
                                            echo 'Не упустите возможность участвовать в торгах';
                                        } elseif ($totalViews >= 20) {
                                            echo 'Успейте принять участие в торгах';
                                        } else {
                                            echo 'Будьте первым среди заинтересованных';
                                        }
                                        ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="mt-4">
            <a href="<?php echo url('catalog.php'); ?>" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Вернуться к каталогу
            </a>
        </div>
    </div>
</div>

<!-- Модальное окно заявки на участие -->
<div class="modal fade" id="participateModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-gavel"></i> Заявка на участие в торгах</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info mb-4">
                    <i class="fas fa-info-circle"></i> 
                    <strong>Объект:</strong> <?php echo htmlspecialchars($object['subject']); ?>
                </div>
                
                <form id="participateForm">
                    <input type="hidden" name="form_start_time" id="formStartTime">
                    <input type="text" name="website" style="display:none" tabindex="-1" autocomplete="off">
                    <input type="hidden" name="object_id" value="<?php echo $object['id']; ?>">
                    <input type="hidden" name="object_title" value="<?php echo htmlspecialchars($object['subject']); ?>">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">ФИО <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" required minlength="2">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Телефон <span class="text-danger">*</span></label>
                            <input type="tel" class="form-control" name="phone" required placeholder="+7 (___) ___-__-__">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" name="email" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Комментарий</label>
                        <textarea class="form-control" name="message" rows="3" placeholder="Укажите удобное время для звонка или задайте вопрос"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Проверка: <span id="captchaQuestion">Загрузка...</span> <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" name="captcha" required>
                    </div>
                    
                    <div class="alert alert-success" style="display:none;" id="successMessage"></div>
                    <div class="alert alert-danger" style="display:none;" id="errorMessage"></div>
                    
                    <div class="form-text mb-3">
                        <i class="fas fa-lock"></i> Ваши данные защищены и не передаются третьим лицам
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                <button type="button" class="btn btn-primary" id="submitRequest">
                    <i class="fas fa-paper-plane"></i> Отправить заявку
                </button>
            </div>
        </div>
    </div>
</div>

<script>
// Генерация капчи
document.getElementById('participateModal').addEventListener('show.bs.modal', function () {
    document.getElementById('formStartTime').value = Math.floor(Date.now() / 1000);
    
    fetch('<?php echo url("get_captcha.php"); ?>').then(response=>response.json()).then(data=>{document.getElementById('captchaQuestion').textContent=data.question;}).catch(()=>{document.getElementById('captchaQuestion').textContent='Обновите страницу';});
});

document.getElementById('participateForm').addEventListener('submit',event=>{event.preventDefault();document.getElementById('submitRequest').click();});
// Отправка формы
document.getElementById('submitRequest').addEventListener('click', function() {
    const form = document.getElementById('participateForm');
    const submitBtn = this;
    const successMsg = document.getElementById('successMessage');
    const errorMsg = document.getElementById('errorMessage');
    
    if (!form.checkValidity()) {
        form.reportValidity();
        return;
    }
    
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Отправка...';
    successMsg.style.display = 'none';
    errorMsg.style.display = 'none';
    
    const formData = new FormData(form);
    
    fetch('<?php echo url("submit_request.php"); ?>', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            successMsg.textContent = data.message;
            successMsg.style.display = 'block';
            form.reset();
            setTimeout(() => {
                bootstrap.Modal.getInstance(document.getElementById('participateModal')).hide();
                successMsg.style.display = 'none';
            }, 3000);
        } else {
            errorMsg.textContent = data.message;
            errorMsg.style.display = 'block';
        }
    })
    .catch(error => {
        errorMsg.textContent = 'Ошибка отправки. Попробуйте позже.';
        errorMsg.style.display = 'block';
    })
    .finally(() => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="fas fa-paper-plane"></i> Отправить заявку';
    });
});
</script>

<?php include TEMPLATES_PATH . DEFAULT_TEMPLATE . '/footer.php'; ?>
