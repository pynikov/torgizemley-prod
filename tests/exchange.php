<?php
declare(strict_types=1);
$root=$argv[1];require $root.'/config/config.php';require_once $root.'/includes/db.php';require_once $root.'/includes/lot_exchange.php';
require_once $root.'/includes/functions.php';
$results=[];
function checkTest(string $name,bool $ok):void{global $results;$results[]=['name'=>$name,'ok'=>$ok];}
$html=safeHtml('<p>Текст <strong>важно</strong><img src=x onerror=alert(1)><script>alert(1)</script><a href="javascript:alert(1)">ссылка</a><span id="safe-root" onclick="alert(1)">ещё</span></p>');
checkTest('HTML: удалены скрипты и обработчики',!preg_match('/script|onerror|onclick|javascript:/i',$html)&&str_contains($html,'<strong>важно</strong>'));
$db=Database::getInstance()->getConnection();$before=(int)$db->query('SELECT COUNT(*) FROM lots')->fetchColumn();
$data=TorgiLotExchange::export($db);checkTest('Экспорт содержит все лоты',count($data['lots'])===$before&&!isset($data['lots'][0]['owner_id']));
$sample=$data['lots'][0];$sample['slug']='exchange-'.bin2hex(random_bytes(8));$sample['notice_number']='EXCHANGE-'.bin2hex(random_bytes(8));$packet=['format'=>'torgizemley-lots','version'=>1,'lots'=>[$sample]];
$added=TorgiLotExchange::import($db,json_encode($packet,JSON_THROW_ON_ERROR));checkTest('Импорт корректного лота',$added===1&&(int)$db->query('SELECT COUNT(*) FROM lots')->fetchColumn()===$before+1);
$sample2=$sample;$sample2['slug']='exchange-'.bin2hex(random_bytes(8));$sample2['notice_number']='EXCHANGE-'.bin2hex(random_bytes(8));$packet['lots']=[$sample2,$sample];
try{TorgiLotExchange::import($db,json_encode($packet,JSON_THROW_ON_ERROR));checkTest('Откат всего импорта при дубле',false);}catch(Throwable){checkTest('Откат всего импорта при дубле',(int)$db->query('SELECT COUNT(*) FROM lots')->fetchColumn()===$before+1);}
$sample2['starting_price']='-10';$packet['lots']=[$sample2];try{TorgiLotExchange::import($db,json_encode($packet,JSON_THROW_ON_ERROR));checkTest('Импорт отклоняет отрицательную цену',false);}catch(InvalidArgumentException){checkTest('Импорт отклоняет отрицательную цену',true);}
$db->prepare('DELETE FROM lots WHERE slug=?')->execute([$sample['slug']]);$db->prepare('DELETE FROM notices WHERE notice_number=?')->execute([$sample['notice_number']]);
checkTest('Количество лотов восстановлено',(int)$db->query('SELECT COUNT(*) FROM lots')->fetchColumn()===$before);
checkTest('JSON характеристики читаются как пары',lotAttributeRows('{"Площадь":"700 м²"}')===[['Площадь','700 м²']]);
checkTest('Прежние характеристики поддерживаются',lotAttributeRows("Площадь : 700 м²; Регион : Московская область")===[['Площадь','700 м²'],['Регион','Московская область']]);
checkTest('Вывод характеристик экранирует HTML',!str_contains(renderLotAttributes('{"Поле":"<script>alert(1)</script>"}'),'<script>'));
echo json_encode($results,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR).PHP_EOL;
exit(count(array_filter($results,static fn($row)=>!$row['ok']))>0?1:0);
