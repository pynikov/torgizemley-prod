<?php
require_once dirname(__DIR__).'/config/config.php';require_once INCLUDES_PATH.'db.php';require_once INCLUDES_PATH.'functions.php';require_once INCLUDES_PATH.'auth.php';require_once INCLUDES_PATH.'lot_exchange.php';
requireAuth();if(!isAdmin())appAbort(403,'Доступ только администратору.');
$db=Database::getInstance();$error='';$success='';
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
    try{
        if(($_POST['action']??'')==='export'){
            $json=json_encode(TorgiLotExchange::export($db->getConnection()),JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);
            header('Content-Type: application/json; charset=utf-8');header('Content-Disposition: attachment; filename="torgizemley-lots-'.date('Ymd').'.json"');header('Cache-Control: no-store');echo $json;exit;
        }
        if(($_POST['action']??'')==='import'){
            $file=$_FILES['exchange']??null;if(!$file||$file['error']!==UPLOAD_ERR_OK||$file['size']>10*1024*1024||!is_uploaded_file($file['tmp_name']))throw new InvalidArgumentException('Выберите JSON-файл до 10 МБ.');
            $count=TorgiLotExchange::import($db->getConnection(),(string)file_get_contents($file['tmp_name']));$success='Импортировано объектов: '.$count;
        }
    }catch(Throwable $e){error_log('Обмен объектами: '.$e->getMessage());$error=$e instanceof InvalidArgumentException?$e->getMessage():'Импорт отменён. Проверьте формат файла и уникальность номеров лотов. Существующие записи сохранены.';}
}
?><!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Импорт и экспорт — ТоргиЗемлей</title><link rel="stylesheet" href="/assets/vendor/bootstrap/dist/css/bootstrap.min.css"><link rel="stylesheet" href="/assets/vendor/fontawesome/css/all.min.css"><link rel="stylesheet" href="/assets/css/admin.css"></head><body class="admin-body"><div class="admin-wrapper"><?php include __DIR__.'/includes/sidebar.php';?><main class="admin-content"><h1>Импорт и экспорт объектов</h1><p class="text-muted mt-2">Перенос карточек участков и извещений между установками ТоргиЗемлей.</p><?php if($error):?><div class="alert alert-danger"><?=appEscape($error)?></div><?php endif;?><?php if($success):?><div class="alert alert-success"><?=appEscape($success)?></div><?php endif;?>
<div class="row g-4 mt-1"><section class="col-lg-6"><div class="card p-4 h-100"><h2 class="h4">Загрузить объекты</h2><p>Выберите файл обмена JSON, созданный этой системой. До 1000 объектов и 10 МБ за одну загрузку. Совпадение адреса карточки или номера лота отменяет весь импорт.</p><form method="post" enctype="multipart/form-data"><input type="hidden" name="action" value="import"><label class="form-label" for="exchange">Файл обмена</label><input class="form-control mb-3" id="exchange" name="exchange" type="file" accept=".json,application/json" required><button class="btn btn-primary" type="submit">Импортировать</button></form></div></section><section class="col-lg-6"><div class="card p-4 h-100"><h2 class="h4">Выгрузить каталог</h2><p>В файл войдут карточки и сведения извещений. Учётные записи, пароли и обращения клиентов в выгрузку не включаются.</p><form method="post"><input type="hidden" name="action" value="export"><button class="btn btn-outline-primary" type="submit">Скачать JSON</button></form></div></section></div></main></div></body></html>
