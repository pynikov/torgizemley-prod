<?php
declare(strict_types=1);
define('ROOT_PATH',dirname(__DIR__).'/');
foreach(['CONFIG'=>'config','INCLUDES'=>'includes','TEMPLATES'=>'templates','ADMIN'=>'admin','ASSETS'=>'assets'] as $name=>$dir) define($name.'_PATH',ROOT_PATH.$dir.'/');
$configFile=getenv('TORGIZEMLEY_CONFIG')?:'';
if($configFile!==''){$appConfig=require $configFile;}
else{
 require_once __DIR__.'/installer.php';$installed=TorgiInstaller::installedEnvironment(rtrim(ROOT_PATH,'/'));
 if($installed===null){if(PHP_SAPI==='cli')throw new RuntimeException('Система не установлена');header('Location: /install.php');exit;}
 if(torgi_install_path_inside($installed,rtrim(ROOT_PATH,'/')))$values=TorgiInstallStorage::readEnvelope(rtrim(ROOT_PATH,'/'),$installed);else $values=require $installed;
 if(!is_array($values))throw new RuntimeException('Неверная конфигурация');
 $mapping=['BASE_URL'=>'app_url','DB_HOST'=>'db_host','DB_PORT'=>'db_port','DB_NAME'=>'db_name','DB_USER'=>'db_user','DB_PASS'=>'db_password','STORAGE_DIR'=>'storage_dir','TIMEZONE'=>'timezone','READ_ONLY_DEMO'=>'read_only_demo'];$appConfig=[];
 foreach($mapping as $key=>$target)$appConfig[$target]=$values['TORGIZEMLEY_'.$key]??$values[$key]??null;
}
if(!is_array($appConfig))throw new RuntimeException('Неверный формат конфигурации');
function appConfig(string $key,mixed $default=null):mixed{return $GLOBALS['appConfig'][$key]??$default;}
define('PUBLIC_DEMO',(bool)appConfig('read_only_demo',false));
define('BASE_URL',rtrim((string)appConfig('app_url'),'/').'/');
if(!filter_var(BASE_URL,FILTER_VALIDATE_URL))throw new RuntimeException('Неверный адрес сайта');
foreach(['HOST'=>'db_host','NAME'=>'db_name','USER'=>'db_user','PASS'=>'db_password'] as $constant=>$key)define('DB_'.$constant,(string)appConfig($key,''));
define('DB_CHARSET','utf8mb4');define('DB_PORT',(int)appConfig('db_port',3306));
define('SITE_NAME',(string)appConfig('site_name','ТоргиЗемлей'));
define('SITE_DESCRIPTION','Каталог земельных участков, управление обращениями и сопровождение торгов');
define('DEFAULT_TEMPLATE','default');define('SESSION_NAME','TORGIZEMLEY_SESSION');define('SESSION_LIFETIME',3600);
define('PASSWORD_HASH_ALGO',PASSWORD_BCRYPT);define('PASSWORD_HASH_COST',12);define('DEBUG_MODE',false);
define('PRIVATE_PATH',rtrim((string)appConfig('storage_dir',dirname(ROOT_PATH).'/torgizemley-private'),'/').'/');
date_default_timezone_set((string)appConfig('timezone','Europe/Moscow'));
error_reporting(E_ALL);ini_set('display_errors','0');
require_once __DIR__.'/security.php';
require_once __DIR__.'/error_handler.php';
if(PHP_SAPI!=='cli'){
 foreach($_GET as $key=>$value)if(!is_string($value)||strlen($value)>2048)appAbort(400,'Некорректный параметр адреса.');
 foreach(['filter','status','view','tab','filter_type','filter_period','sort','order'] as $key)if(isset($_GET[$key])&&!preg_match('/^[a-zA-Z0-9_-]{0,40}$/D',$_GET[$key]))appAbort(400,'Некорректный параметр фильтра.');
 if(isset($_GET['page'])&&(!ctype_digit($_GET['page'])||(int)$_GET['page']>100000))appAbort(400,'Некорректный номер страницы.');
 if(isset($_GET['page']))$_GET['page']=(string)max(1,(int)$_GET['page']);
 header('X-Content-Type-Options: nosniff');header('Referrer-Policy: strict-origin-when-cross-origin');header('X-Frame-Options: SAMEORIGIN');
 header("Permissions-Policy: camera=(), microphone=(), geolocation=()");
 if(str_contains($_SERVER['SCRIPT_NAME']??'','/admin/')){header('X-Robots-Tag: noindex, nofollow');header('Cache-Control: no-store');}
 if(PUBLIC_DEMO){
  $_SESSION=['user_id'=>(int)appConfig('demo_user_id',1),'username'=>'Обзор системы','role'=>'admin','csrf_token'=>'read-only'];
  if(!in_array($_SERVER['REQUEST_METHOD']??'GET',['GET','HEAD'],true))appAbort(403,'Демонстрация доступна только для просмотра.');
 }else{
  if(session_status()===PHP_SESSION_NONE){session_name(SESSION_NAME);ini_set('session.use_strict_mode','1');session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>str_starts_with(BASE_URL,'https://'),'httponly'=>true,'samesite'=>'Lax']);session_start();}
  $_SESSION['csrf_token']??=bin2hex(random_bytes(32));
  if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
   $token=$_POST['csrf_token']??$_SERVER['HTTP_X_CSRF_TOKEN']??'';
   if(!is_string($token)||!hash_equals($_SESSION['csrf_token'],$token))appAbort(403,'Срок действия формы истёк. Обновите страницу.');
   if(in_array(basename($_SERVER['SCRIPT_NAME']??''),['contacts.php','submit_request.php','add_review_handler.php'],true))assertPublicRate();
   foreach($_POST as $key=>$value)if(is_array($value)&&!in_array($key,['selected','ids','delete_ids','selected_ids','menu_items','settings','meta','social_links'],true))appAbort(422,'Некорректный формат поля.');
   foreach(['content','full_content','short_content','description','notes','answer','response'] as $field)if(isset($_POST[$field])&&is_string($_POST[$field]))$_POST[$field]=safeHtml($_POST[$field]);
  }
 }
 ob_start('appRender');
}
