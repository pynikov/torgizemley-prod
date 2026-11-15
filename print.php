<?php
require_once 'config/config.php';
require_once INCLUDES_PATH . 'db.php';
require_once INCLUDES_PATH . 'functions.php';

$db = Database::getInstance();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$id) {
    appAbort(400,'Укажите объект для печати.');
}

// Получаем данные лота
$object = $db->fetchOne("
    SELECT l.*, 
           n.notice_number, n.trade_type, n.auction_form, n.platform, n.notice_status, 
           n.notice_url, n.applications_start_at, n.applications_end_at, 
           n.applications_review_date, n.auction_start_at,
           org_notice.name as organizer_name, org_notice.inn as organizer_inn, 
           org_notice.kpp as organizer_kpp,
           org_owner.name as owner_name, org_owner.inn as owner_inn, org_owner.kpp as owner_kpp
    FROM lots l 
    LEFT JOIN notices n ON l.notice_id = n.id 
    LEFT JOIN organizations org_notice ON n.organizer_id = org_notice.id
    LEFT JOIN organizations org_owner ON l.owner_id = org_owner.id
    WHERE l.id = ? 
    LIMIT 1
", [$id]);

if (!$object) {
    appAbort(404,'Объект не найден.');
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Печать - Лот №<?php echo sanitize($object['lot_number']); ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            font-size: 10pt;
            line-height: 1.3;
            padding: 10mm;
            background: white;
        }
        
        .document {
            max-width: 190mm;
            margin: 0 auto;
        }
        
        /* Шапка документа */
        .doc-header {
            text-align: center;
            border-bottom: 2px solid #000;
            padding-bottom: 8px;
            margin-bottom: 10px;
        }
        
        .doc-header h1 {
            font-size: 14pt;
            font-weight: bold;
            margin-bottom: 4px;
        }
        
        .doc-header .badges {
            font-size: 9pt;
            margin-top: 4px;
        }
        
        .doc-header .badge {
            display: inline-block;
            border: 1px solid #000;
            padding: 2px 8px;
            margin: 0 3px;
            font-weight: bold;
        }
        
        /* Блок с ценой */
        .price-box {
            border: 2px solid #000;
            padding: 8px;
            text-align: center;
            margin: 10px 0;
            background: #f0f0f0;
        }
        
        .price-box .label {
            font-size: 9pt;
            font-weight: bold;
        }
        
        .price-box .value {
            font-size: 16pt;
            font-weight: bold;
            margin-top: 3px;
        }
        
        /* Таблицы */
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0;
            font-size: 9pt;
        }
        
        table th {
            background: #e0e0e0;
            border: 1px solid #000;
            padding: 4px 6px;
            text-align: left;
            font-weight: bold;
            width: 35%;
        }
        
        table td {
            border: 1px solid #000;
            padding: 4px 6px;
        }
        
        /* Заголовки секций */
        .section-title {
            font-size: 11pt;
            font-weight: bold;
            margin-top: 10px;
            margin-bottom: 5px;
            padding-bottom: 2px;
            border-bottom: 1px solid #000;
        }
        
        /* Описание */
        .description {
            border: 1px solid #000;
            padding: 6px;
            margin: 8px 0;
            background: #f9f9f9;
            font-size: 9pt;
        }
        
        /* Футер */
        .doc-footer {
            margin-top: 15px;
            padding-top: 8px;
            border-top: 1px solid #000;
            text-align: center;
            font-size: 8pt;
            color: #666;
        }
        
        /* Две колонки для цен */
        .price-row {
            display: flex;
            gap: 10px;
            margin: 10px 0;
        }
        
        .price-col {
            flex: 1;
        }
        
        @media print {
            body {
                padding: 5mm;
            }
            
            @page {
                size: A4 portrait;
                margin: 0;
            }
        }
    </style>
</head>
<body onload="window.print();">
<div class="document">
    <!-- Шапка документа -->
    <div class="doc-header">
        <h1><?php echo sanitize($object['subject']); ?></h1>
        <div class="badges">
            <span class="badge">Лот №<?php echo sanitize($object['lot_number']); ?></span>
            <span class="badge"><?php echo sanitize($object['lot_status']); ?></span>
            <?php if ($object['notice_number']): ?>
                <span class="badge">Извещение: <?php echo sanitize($object['notice_number']); ?></span>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Цены -->
    <?php if ($object['starting_price'] || $object['final_price']): ?>
    <div class="price-row">
        <?php if ($object['starting_price']): ?>
        <div class="price-col">
            <div class="price-box">
                <div class="label">НАЧАЛЬНАЯ ЦЕНА</div>
                <div class="value"><?php echo number_format($object['starting_price'], 0, ',', ' '); ?> ₽</div>
            </div>
        </div>
        <?php endif; ?>
        
        <?php if ($object['final_price']): ?>
        <div class="price-col">
            <div class="price-box">
                <div class="label">ФИНАЛЬНАЯ ЦЕНА</div>
                <div class="value"><?php echo number_format($object['final_price'], 0, ',', ' '); ?> ₽</div>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    
    <!-- Описание -->
    <?php if ($object['description']): ?>
    <div class="section-title">ОПИСАНИЕ</div>
    <div class="description">
        <?php echo nl2br(sanitize($object['description'])); ?>
    </div>
    <?php endif; ?>
    
    <!-- Основная информация -->
    <div class="section-title">ОСНОВНАЯ ИНФОРМАЦИЯ</div>
    <table>
        <?php if ($object['region']): ?>
        <tr>
            <th>Регион</th>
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
            <th>Категория земель</th>
            <td><?php echo sanitize($object['property_category']); ?></td>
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
            <td><?php echo number_format($object['deposit_amount'], 2, ',', ' '); ?> ₽</td>
        </tr>
        <?php endif; ?>
        
        <?php if ($object['auction_step_amount']): ?>
        <tr>
            <th>Шаг аукциона</th>
            <td><?php echo number_format($object['auction_step_amount'], 2, ',', ' '); ?> ₽</td>
        </tr>
        <?php endif; ?>
    </table>
    
    <!-- Характеристики -->
    <?php if ($object['characteristics']): ?>
    <div class="section-title">ХАРАКТЕРИСТИКИ</div>
    <table>
        <?php 
        $characteristics = $object['characteristics'];
        $items = preg_split('/\s*;\s*/', $characteristics);
        $items = array_filter($items);
        
        foreach ($items as $item) {
            $item = trim($item);
            if ($item) {
                if (strpos($item, ' : ') !== false) {
                    list($label, $value) = explode(' : ', $item, 2);
                    echo '<tr>';
                    echo '<th>' . sanitize(trim($label)) . '</th>';
                    echo '<td>' . sanitize(trim($value)) . '</td>';
                    echo '</tr>';
                } else {
                    echo '<tr><td colspan="2">' . sanitize($item) . '</td></tr>';
                }
            }
        }
        ?>
    </table>
    <?php endif; ?>
    
    <!-- Информация о торгах -->
    <?php if ($object['trade_type'] || $object['auction_form'] || $object['platform']): ?>
    <div class="section-title">ИНФОРМАЦИЯ О ТОРГАХ</div>
    <table>
        <?php if ($object['trade_type']): ?>
        <tr>
            <th>Вид торгов</th>
            <td><?php echo sanitize($object['trade_type']); ?></td>
        </tr>
        <?php endif; ?>
        
        <?php if ($object['auction_form']): ?>
        <tr>
            <th>Форма торгов</th>
            <td><?php echo sanitize($object['auction_form']); ?></td>
        </tr>
        <?php endif; ?>
        
        <?php if ($object['platform']): ?>
        <tr>
            <th>Площадка</th>
            <td><?php echo sanitize($object['platform']); ?></td>
        </tr>
        <?php endif; ?>
        
        <?php if ($object['applications_start_at']): ?>
        <tr>
            <th>Прием заявок</th>
            <td>
                с <?php echo date('d.m.Y H:i', strtotime($object['applications_start_at'])); ?>
                <?php if ($object['applications_end_at']): ?>
                    до <?php echo date('d.m.Y H:i', strtotime($object['applications_end_at'])); ?>
                <?php endif; ?>
            </td>
        </tr>
        <?php endif; ?>
    </table>
    <?php endif; ?>
    
    <!-- Организатор -->
    <?php if ($object['organizer_name']): ?>
    <div class="section-title">ОРГАНИЗАТОР</div>
    <table>
        <tr>
            <th>Наименование</th>
            <td><?php echo sanitize($object['organizer_name']); ?></td>
        </tr>
        <?php if ($object['organizer_inn']): ?>
        <tr>
            <th>ИНН</th>
            <td><?php echo sanitize($object['organizer_inn']); ?></td>
        </tr>
        <?php endif; ?>
        <?php if ($object['organizer_kpp']): ?>
        <tr>
            <th>КПП</th>
            <td><?php echo sanitize($object['organizer_kpp']); ?></td>
        </tr>
        <?php endif; ?>
    </table>
    <?php endif; ?>
    
    <!-- Футер документа -->
    <div class="doc-footer">
        <p><strong><?php echo SITE_NAME; ?></strong></p>
        <p>Дата печати: <?php echo date('d.m.Y H:i'); ?></p>
        <p><?php echo url(); ?></p>
    </div>
</div>
</body>
</html>
