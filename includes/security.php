<?php
function appEscape(mixed $value):string{return htmlspecialchars(is_scalar($value)?(string)$value:'',ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function assertPublicRate():void{
 $directory=PRIVATE_PATH.'rate-limit';if(!is_dir($directory)&&!mkdir($directory,0700,true))appAbort(503,'Форма временно недоступна.');
 $path=$directory.'/forms-'.hash('sha256',$_SERVER['REMOTE_ADDR']??'local').'.json';$handle=fopen($path,'c+');if(!$handle||!flock($handle,LOCK_EX))appAbort(503,'Форма временно недоступна.');chmod($path,0600);
 try{$state=json_decode(stream_get_contents($handle,2048),true)?:['time'=>time(),'count'=>0];if(time()-$state['time']>=900)$state=['time'=>time(),'count'=>0];if($state['count']>=30){header('Retry-After: 900');appAbort(429,'Слишком частые обращения. Повторите отправку позже.');}$state['count']++;rewind($handle);ftruncate($handle,0);fwrite($handle,json_encode($state,JSON_THROW_ON_ERROR));fflush($handle);}finally{flock($handle,LOCK_UN);fclose($handle);}
}
function appAbort(int $status,string $message):never{http_response_code($status);header('Content-Type: text/html; charset=utf-8');echo '<!doctype html><html lang="ru"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>ТоргиЗемлей</title><link rel="stylesheet" href="/assets/installer.css"><body class="installer-page"><main class="installer-shell"><section class="installer-card"><h1>'.appEscape($message).'</h1><p><a href="'.appEscape(BASE_URL).'">На главную</a></p></section></main>'.appFooter().'</body></html>';exit;}
function safeHtml(string $html):string{
 if($html==='')return '';if(!class_exists('DOMDocument'))return strip_tags($html);
 $doc=new DOMDocument();$previous=libxml_use_internal_errors(true);$doc->loadHTML('<?xml encoding="UTF-8"><div id="safe-root">'.$html.'</div>',LIBXML_HTML_NOIMPLIED|LIBXML_HTML_NODEFDTD|LIBXML_NONET);libxml_clear_errors();libxml_use_internal_errors($previous);
 $allowed=['p','br','strong','b','em','i','u','s','h2','h3','h4','h5','ul','ol','li','blockquote','a','pre','code','table','thead','tbody','tr','th','td','span','div','hr','img'];
 $safeRoot=$doc->getElementById('safe-root');$nodes=[];foreach($doc->getElementsByTagName('*') as $node)$nodes[]=$node;
 foreach(array_reverse($nodes) as $node){if($node===$safeRoot)continue;if(!in_array($node->tagName,$allowed,true)){$node->parentNode?->removeChild($node);continue;}
  foreach(iterator_to_array($node->attributes) as $attr){$name=$attr->name;$value=$attr->value;
   if($node->tagName==='img'&&$name==='src'&&(preg_match('~^/media\.php\?id=[a-f0-9]{40}$~D',$value)||preg_match('~^'.preg_quote(BASE_URL,'~').'media\.php\?id=[a-f0-9]{40}$~D',$value)))continue;
   if($node->tagName==='img'&&$name==='alt')continue;
   if($name==='class'&&preg_match('/^ql-(?:align-(?:center|right|justify)|indent-[1-8]|syntax)$/D',$value))continue;
   if($name==='style'&&preg_match('/^(?:(?:color|background-color):\s*(?:#[a-f0-9]{3,6}|rgb\(\d{1,3},\s*\d{1,3},\s*\d{1,3}\));?\s*)+$/Di',$value))continue;if($node->tagName==='a'&&$name==='href'&&preg_match('~^(https?://|mailto:|/[^/]|#)~i',$value)&&!preg_match('/[\x00-\x20]/',$value))continue;if(in_array($name,['colspan','rowspan'],true)&&ctype_digit($value)&&(int)$value<30)continue;$node->removeAttribute($name);}
  if($node->tagName==='img'&&!$node->hasAttribute('src')){$node->parentNode?->removeChild($node);continue;}
  if($node->tagName==='a')$node->setAttribute('rel','noopener noreferrer');
 }
 $root=$doc->getElementById('safe-root');if(!$root)return '';$out='';foreach($root->childNodes as $node)$out.=$doc->saveHTML($node);return $out;
}
function appFooter():string{return '<footer id="wdsr-attribution" data-attribution="WDSR.RU" class="wdsr-attribution wdsr-attribution--login" style="display:block!important;visibility:visible!important;opacity:1!important;position:relative!important;float:none!important;clear:both!important;width:auto!important;height:auto!important;min-height:64px!important;max-height:none!important;overflow:visible!important;transform:none!important;clip:auto!important;clip-path:none!important;font-size:12px!important;line-height:1.55!important;text-align:center!important;color:#173452!important;background:#f5f8fc!important;padding:16px 12px!important;margin:20px 0 0!important;border-top:1px solid #dbe5ef!important"><div><a href="https://wdsr.ru/" rel="noopener" target="_blank" style="display:inline!important;visibility:visible!important;opacity:1!important;color:#124d79!important;text-decoration:underline!important;font-weight:650!important;font-size:12px!important">Создание сайтов WDSR.RU</a></div><div>© 2026 Общество с ограниченной ответственностью «Веб Девелопмент Систем Рус»</div><div>ИНН 5043091883 · КПП 504301001 · ОГРН 1255000092995</div></footer>';}
function appRender(string $html):string{
 if(!str_contains(strtolower($html),'</body>'))return $html;
 $admin=str_contains($_SERVER['SCRIPT_NAME']??'','/admin/');
 $html=preg_replace_callback('~<form\b[^>]*\bmethod\s*=\s*(["\x27])post\1[^>]*>~i',fn($m)=>$m[0].'<input type="hidden" name="csrf_token" value="'.appEscape($_SESSION['csrf_token']??'').'">',$html);
 if(!$admin){
  $path=parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH)?:'/';$query=array_intersect_key($_GET,array_flip(['page','slug','id']));
  $canonical=BASE_URL.ltrim($path,'/').($query?'?'.http_build_query($query):'');
  $meta='<link rel="canonical" href="'.appEscape($canonical).'">';
  if(str_contains($_SERVER['SCRIPT_NAME']??'','search.php'))$meta.='<meta name="robots" content="noindex,follow">';
  $html=str_ireplace('</head>',$meta.'</head>',$html);
 }
 $html=str_ireplace('</head>','<link rel="stylesheet" href="'.BASE_URL.'assets/css/polish.css?v=1.4.1"><meta name="csrf-token" content="'.appEscape($_SESSION['csrf_token']??'').'"></head>',$html);
 if(PUBLIC_DEMO){$notice='<aside class="demo-strip"><span>ТоргиЗемлей · Демонстрация. Изменения и отправка данных отключены.</span><a href="'.BASE_URL.'admin/login.php">Обзор системы →</a></aside>';$html=preg_replace('~(<body\b[^>]*>)~i','$1'.$notice,$html,1);}
 $footer=str_contains($html,'id="wdsr-attribution"')?'':appFooter();
 return str_ireplace('</body>',$footer.'<script src="'.BASE_URL.'assets/js/polish.js" defer data-readonly="'.(PUBLIC_DEMO?'1':'0').'"></script></body>',$html);
}
function validateTaskInput():void{
 if(($_SERVER['REQUEST_METHOD']??'GET')!=='POST')return;
 foreach(['status'=>['new','in_progress','completed','on_hold','cancelled'],'priority'=>['low','medium','high','urgent'],'payment_status'=>['not_required','not_paid','partially_paid','paid']] as $key=>$allowed)if(isset($_POST[$key])&&!in_array($_POST[$key],$allowed,true))appAbort(422,'Неизвестное значение поля.');
 foreach(['description','notes'] as $key)if(isset($_POST[$key])&&mb_strlen($_POST[$key])>16000)appAbort(422,'Превышена длина текста задачи.');
 if(isset($_POST['title'])&&(trim($_POST['title'])===''||mb_strlen($_POST['title'])>255))appAbort(422,'Укажите название задачи до 255 символов.');
 if(!empty($_POST['due_date'])){$date=DateTimeImmutable::createFromFormat('!Y-m-d',$_POST['due_date']);if(!$date||$date->format('Y-m-d')!==$_POST['due_date'])appAbort(422,'Некорректная дата задачи.');}
 if(!empty($_POST['assigned_to'])&&!Database::getInstance()->fetchOne("SELECT id FROM users WHERE id=? AND status='active'",[(int)$_POST['assigned_to']]))appAbort(422,'Выберите действующего сотрудника.');
}
function validateLotInput():void{
 if(($_SERVER['REQUEST_METHOD']??'GET')!=='POST')return;
 if(trim($_POST['subject']??'')===''||mb_strlen($_POST['subject'])>512)appAbort(422,'Укажите название объекта до 512 символов.');
 foreach(['starting_price','deposit_amount','auction_step_amount','final_price'] as $key){$value=trim((string)($_POST[$key]??''));if($value!==''&&!preg_match('/^\d{1,18}(?:[.,]\d{1,2})?$/D',$value))appAbort(422,'Суммы должны быть положительными, не более двух знаков после запятой.');$_POST[$key]=str_replace(',','.',$value);}
 foreach(['description'=>16000,'region'=>100,'location'=>512,'lot_status'=>64,'ownership_form'=>255,'property_category'=>255,'characteristics'=>16000,'extra_attributes'=>16000,'lot_url'=>255] as $key=>$limit)if(isset($_POST[$key])&&mb_strlen($_POST[$key])>$limit)appAbort(422,'Превышена допустимая длина поля объекта.');
 $dates=[];foreach(['applications_start_at','applications_end_at','auction_start_at'] as $key){$v=$_POST[$key]??'';if($v!==''){if(!preg_match('/^\d{4}-\d\d-\d\d[T ]\d\d:\d\d(?::\d\d)?$/D',$v)||strtotime($v)===false||!checkdate((int)substr($v,5,2),(int)substr($v,8,2),(int)substr($v,0,4)))appAbort(422,'Некорректная дата торгов.');$dates[$key]=strtotime($v);}}
 if(isset($dates['applications_start_at'],$dates['applications_end_at'])&&$dates['applications_start_at']>$dates['applications_end_at'])appAbort(422,'Начало приёма заявок должно предшествовать окончанию.');
 if(isset($dates['applications_end_at'],$dates['auction_start_at'])&&$dates['applications_end_at']>$dates['auction_start_at'])appAbort(422,'Торги не могут начаться до окончания приёма заявок.');
 if(!empty($_POST['lot_url'])&&!preg_match('~^https?://[^\s]+$~Di',$_POST['lot_url']))appAbort(422,'Укажите полный адрес ссылки HTTPS или HTTP.');
}
