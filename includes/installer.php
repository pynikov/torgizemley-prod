<?php
declare(strict_types=1);
require_once __DIR__.'/install_storage.php';

/** Fresh-install services. This file never loads config.php or connects on import. */
final class TorgiInstaller {
    private string $root;
    private array $state=[],$errors=[],$checks=[];
    private const TTL=1800;
    public function __construct(string $root){$this->root=torgi_install_normalize_path(realpath($root)?:$root);}
    public static function requiresSetup(string $root):bool {
        foreach(['TORGIZEMLEY_CONFIG','TORGIZEMLEY_ENV_FILE','TORGIZEMLEY_DB_NAME','TORGIZEMLEY_DB_USER','TORGIZEMLEY_DB_PASS'] as $key)if(getenv($key)!==false)return false;
        foreach(['.env','resources/installed.json'] as $file)if(file_exists($root.'/'.$file)||is_link($root.'/'.$file))return false;
        return true;
    }
    public static function installedEnvironment(string $root):?string {
        $path=$root.'/resources/installed.json';if(!file_exists($path)&&!is_link($path))return null;
        if(is_link($path)||!is_file($path)||filesize($path)>8192)throw new RuntimeException('Некорректный указатель установки.');
        $value=json_decode((string)file_get_contents($path),true,16,JSON_THROW_ON_ERROR);$keys=is_array($value)?array_keys($value):[];sort($keys);
        if($keys!==['env_file','installation_id','version']||!is_string($value['env_file'])||!preg_match('/^[a-f0-9]{32}$/D',(string)$value['installation_id'])||!preg_match('/^[0-9]+\.[0-9]+\.[0-9]+$/D',(string)$value['version']))throw new RuntimeException('Некорректный указатель установки.');
        $lock=$root.'/resources/install.lock';if(is_link($lock)||!is_file($lock)||filesize($lock)>8192)throw new RuntimeException('Блокировка установки недоступна.');$completed=json_decode((string)file_get_contents($lock),true);if(!is_array($completed)||($completed['phase']??'')!=='complete'||($completed['installation_id']??'')!==$value['installation_id'])throw new RuntimeException('Установка ещё не завершена.');
        $file=$value['env_file'];if(!preg_match('~^(?:[A-Za-z]:[\\\\/]|/)~',$file)||is_link($file)||!is_file($file))throw new RuntimeException('Файл настроек установки недоступен.');
        if(torgi_install_normalize_path($file)!==str_replace('\\','/',$file))throw new RuntimeException('Некорректный путь настроек.');
        if(PHP_OS_FAMILY!=='Windows'&&(fileperms($file)&0007)!==0)throw new RuntimeException('Настройки должны быть доступны только владельцу PHP.');
        if(torgi_install_path_inside($file,$root))TorgiInstallStorage::readEnvelope($root,$file);
        return $file;
    }
    private function configured():bool {return !self::requiresSetup($this->root)||file_exists($this->root.'/resources/install.lock')||is_link($this->root.'/resources/install.lock');}
    private function https():bool{return in_array(strtolower((string)($_SERVER['HTTPS']??'')),['on','1'],true)||(int)($_SERVER['SERVER_PORT']??0)===443;}
    private function local():bool {$host=trim((string)parse_url('http://'.($_SERVER['HTTP_HOST']??''),PHP_URL_HOST),'[]');return in_array($_SERVER['REMOTE_ADDR']??'',['127.0.0.1','::1'],true)&&in_array($host,['localhost','127.0.0.1','::1'],true);}
    private function defaults():array {
        $host=(string)($_SERVER['HTTP_HOST']??'localhost');if(!preg_match('/^[A-Za-z0-9.\[\]:-]{1,255}$/D',$host))$host='localhost';
        $public=is_dir((string)($_SERVER['DOCUMENT_ROOT']??''))?realpath($_SERVER['DOCUMENT_ROOT']):$this->root;
        return ['db_host'=>'localhost','db_port'=>'3306','db_name'=>'','db_user'=>'','app_url'=>($this->https()?'https':'http').'://'.$host,'storage_mode'=>'auto','storage_dir'=>str_replace('\\','/',dirname($public)).'/torgizemley-private-'.substr(hash('sha256',$this->root),0,10),'timezone'=>'Europe/Moscow','admin_username'=>''];
    }
    private function start():void {
        if(!$this->https()&&!$this->local()){http_response_code(403);throw new RuntimeException('Откройте мастер по HTTPS. HTTP разрешён только на локальном компьютере.');}
        if(session_status()!==PHP_SESSION_NONE)throw new RuntimeException('Откройте установщик отдельно от приложения.');
        ini_set('session.use_strict_mode','1');ini_set('session.gc_maxlifetime',(string)self::TTL);session_name('TORGIZEMLEY_INSTALL');
        session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$this->https(),'httponly'=>true,'samesite'=>'Strict']);
        if(!session_start())throw new RuntimeException('Не удалось сохранить сессию. Проверьте настройки session.save_path в панели хостинга.');
        $state=$_SESSION['torgi_installer']??null;
        if(!is_array($state)||($state['root']??'')!==hash('sha256',$this->root)||($state['expires']??0)<time())$state=['root'=>hash('sha256',$this->root),'step'=>'welcome','csrf'=>bin2hex(random_bytes(32)),'expires'=>time()+self::TTL,'values'=>$this->defaults()];
        $this->state=$state;
    }
    private function scalar(string $key,int $max=4096):string {$value=$_POST[$key]??'';if(!is_string($value)||strlen($value)>$max||preg_match('/[\x00-\x1f\x7f]/',$value)||preg_match('//u',$value)!==1)throw new InvalidArgumentException('Проверьте формат полей: переносы строк и управляющие символы не поддерживаются.');return $value;}
    private function requirement(string $label,bool $ok,string $hint,bool $required=true):void {$this->checks[]=['label'=>$label,'ok'=>$ok,'hint'=>$hint,'required'=>$required];}
    private function requirements():bool {
        $this->checks=[];$this->requirement('PHP 8.3 или новее',PHP_VERSION_ID>=80300,'Выберите актуальную версию PHP в панели хостинга.');
        foreach(['pdo_mysql','gd','mbstring','fileinfo','openssl','dom','json','session','filter','hash','ctype'] as $extension)$this->requirement('Расширение '.$extension,extension_loaded($extension),'Включите расширение в настройках PHP.');
        foreach(['password_hash','password_verify','fopen','flock','fwrite','fflush','chmod','mkdir'] as $function)$this->requirement('Функция '.$function,function_exists($function),'Разрешите функцию в настройках PHP.');
        $this->requirement('Загрузка изображений',filter_var(ini_get('file_uploads'),FILTER_VALIDATE_BOOLEAN),'Включите file_uploads.');
        $this->requirement('Каталог настройки',is_dir($this->root.'/resources')&&is_writable($this->root.'/resources'),'Разрешите пользователю PHP запись в resources на время установки; не используйте права 777.');
        $this->requirement('Сессия установщика',session_status()===PHP_SESSION_ACTIVE,'Проверьте session.save_path в панели хостинга.');
        $this->requirement('Пакет установки',is_readable($this->root.'/database/schema.sql'),'Загрузите полную сборку, включая database/schema.sql.');
        foreach($this->checks as $check)if($check['required']&&!$check['ok'])return false;return true;
    }
    private function rate():void {
        $dir=rtrim(sys_get_temp_dir(),'/\\').'/tender-install-'.substr(hash('sha256',$this->root),0,20);
        if(is_link($dir)||(!is_dir($dir)&&!@mkdir($dir,0700)))throw new RuntimeException('Не удалось сохранить ограничения попыток установки.');
        if(PHP_OS_FAMILY!=='Windows'&&((fileperms($dir)&0077)!==0||(function_exists('posix_geteuid')&&fileowner($dir)!==posix_geteuid())))throw new RuntimeException('Небезопасный временный каталог установки.');
        $file=$dir.'/budget.json';if(is_link($file))throw new RuntimeException('Небезопасный счётчик попыток.');$h=fopen($file,'c+b');if(!$h)throw new RuntimeException('Не удалось сохранить ограничения попыток.');
        try{chmod($file,0600);if(!flock($h,LOCK_EX))throw new RuntimeException('Повторите позже.');$data=json_decode(stream_get_contents($h,131073),true);if(!is_array($data))$data=[];$now=time();foreach($data as $key=>$v)if(!is_array($v)||($v['start']??0)<$now-900)unset($data[$key]);$key=hash('sha256',(string)($_SERVER['REMOTE_ADDR']??''));$v=$data[$key]??['start'=>$now,'count'=>0];if($v['count']>=80||count($data)>256){http_response_code(429);throw new RuntimeException('Слишком много попыток. Подождите 15 минут.');}$v['count']++;$data[$key]=$v;rewind($h);ftruncate($h,0);fwrite($h,json_encode($data,JSON_THROW_ON_ERROR));fflush($h);}finally{flock($h,LOCK_UN);fclose($h);}
    }
    private function external(string $input):string {
        if(!preg_match('~^(?:[A-Za-z]:[\\\\/]|/)~',$input)||str_contains($input,"\0")||preg_match('~(?:^|[\\\\/])\.\.(?:[\\\\/]|$)~',$input))throw new InvalidArgumentException('Укажите полный путь к новой папке вне сайта, без ..');
        $path=torgi_install_normalize_path($input);$cursor=$path;while(dirname($cursor)!==$cursor){if(is_link($cursor))throw new InvalidArgumentException('Не используйте символические ссылки в приватном пути.');$cursor=dirname($cursor);}
        $public=realpath((string)($_SERVER['DOCUMENT_ROOT']??''));if(torgi_install_path_inside($path,$this->root)||($public&&torgi_install_path_inside($path,$public)))throw new InvalidArgumentException('Выберите папку вне публичного каталога сайта.');
        if(is_dir($path)){if(count(array_diff(scandir($path)?:[],['.','..']))!==0||!is_writable($path))throw new InvalidArgumentException('Выберите новую пустую папку, доступную PHP.');if(PHP_OS_FAMILY!=='Windows'&&(fileperms($path)&0077)!==0)throw new InvalidArgumentException('Приватной папке нужны права 0700.');}
        elseif(file_exists($path)||!is_dir(dirname($path))||!is_writable(dirname($path)))throw new InvalidArgumentException('Родитель выбранной папки должен существовать и быть доступен PHP.');return $path;
    }
    private function storage():void {
        $v=$this->state['values'];$mode=$v['storage_mode'];if(!in_array($mode,['auto','external','protected'],true))throw new InvalidArgumentException('Выберите вариант хранения.');
        if($mode!=='protected'){
            try{$v['storage_dir']=$this->external($mode==='auto'?$this->defaults()['storage_dir']:$v['storage_dir']);$v['selected_mode']='external';}
            catch(InvalidArgumentException $e){if($mode!=='auto')throw $e;$mode='protected';}
        }
        if($mode==='protected'){
            $v['storage_dir']=TorgiInstallStorage::prepare($this->root,$this->state['inside_candidate']??null);$this->state['inside_candidate']=$v['storage_dir'];
            $this->state['storage_guard']=TorgiInstallStorage::verifyHttp($this->root,$v['storage_dir']);$v['selected_mode']='protected';
        }
        $this->state['values']=$v;
    }
    private function databaseValues():void {
        unset($this->state['database_validated'],$this->state['admin_hash']);
        foreach(['db_host','db_port','db_name','db_user','app_url','storage_mode','storage_dir','timezone'] as $key)$this->state['values'][$key]=trim($this->scalar($key));
        $v=$this->state['values'];if(!preg_match('/^[A-Za-z0-9_.:\[\]-]{1,255}$/D',$v['db_host'])||!ctype_digit($v['db_port'])||(int)$v['db_port']<1||(int)$v['db_port']>65535||!preg_match('/^[A-Za-z0-9_]{1,64}$/D',$v['db_name'])||$v['db_user']===''||strlen($v['db_user'])>128||preg_match('/[\r\n]/',$v['db_user']))throw new InvalidArgumentException('Проверьте сервер, порт, имя базы и пользователя.');
        $url=rtrim($v['app_url'],'/');$parts=parse_url($url);if(!filter_var($url,FILTER_VALIDATE_URL)||!$parts||!in_array($parts['scheme']??'',['http','https'],true)||empty($parts['host'])||isset($parts['user'])||isset($parts['pass'])||isset($parts['query'])||isset($parts['fragment'])||!empty($parts['path'])||($parts['scheme']==='http'&&!in_array(trim($parts['host'],'[]'),['localhost','127.0.0.1','::1'],true)))throw new InvalidArgumentException('Укажите основной HTTPS-адрес сайта без подпапки и параметров.');
        if(!in_array($v['timezone'],DateTimeZone::listIdentifiers(),true))throw new InvalidArgumentException('Выберите существующий часовой пояс.');
        $password=$this->scalar('db_password');if(preg_match('/[\r\n]/',$password))throw new InvalidArgumentException('Пароль базы не должен содержать переносы строк.');if($password!==''||!array_key_exists('db_password',$this->state))$this->state['db_password']=$password;
        $this->state['values']['app_url']=$url;$this->storage();$pdo=$this->connect();if($pdo->query('SHOW TABLES')->fetchColumn()!==false)throw new InvalidArgumentException('База не пуста. Выберите новую пустую базу: существующие записи не изменяются.');
        $version=(string)$pdo->query('SELECT VERSION()')->fetchColumn();if(version_compare(preg_replace('/[^0-9.].*$/','',$version),str_contains(strtolower($version),'mariadb')?'10.6':'8.0.16','<'))throw new InvalidArgumentException('Нужна MySQL 8.0.16 или MariaDB 10.6 и новее.');
        $this->state['database_validated']=true;$this->state['step']='administrator';
    }
    private function connect():PDO {$v=$this->state['values'];$pdo=new PDO('mysql:host='.$v['db_host'].';port='.$v['db_port'].';dbname='.$v['db_name'].';charset=utf8mb4',$v['db_user'],$this->state['db_password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_TIMEOUT=>5]);$offset=(new DateTimeImmutable('now',new DateTimeZone($v['timezone'])))->format('P');$pdo->exec('SET SESSION time_zone='.$pdo->quote($offset));return $pdo;}
    public static function administrator(string $username,string $password,string $confirm):string {
        if(!preg_match('/^[A-Za-z0-9_.@-]{3,50}$/D',$username))throw new InvalidArgumentException('Логин: от 3 до 50 латинских букв, цифр или символов _ . @ -');
        if(strlen($password)<12||strlen($password)>72||trim($password)===''||preg_match('/[\x00-\x1f\x7f]/',$password)||preg_match('//u',$password)!==1)throw new InvalidArgumentException('Пароль: от 12 до 72 байт, без управляющих символов.');
        if(!hash_equals($password,$confirm))throw new InvalidArgumentException('Подтверждение пароля не совпадает.');return password_hash($password,PASSWORD_BCRYPT,['cost'=>12]);
    }
    public static function publish(string $path,string $data):void {
        if(file_exists($path)||is_link($path))throw new RuntimeException('Установка не перезаписывает существующие файлы.');
        $h=@fopen($path,'xb');if(!$h)throw new RuntimeException('Не удалось сохранить новый файл конфигурации.');
        try{chmod($path,0600);if(fwrite($h,$data)!==strlen($data)||!fflush($h)||(function_exists('fsync')&&!fsync($h)))throw new RuntimeException('Не удалось надёжно сохранить конфигурацию.');}finally{fclose($h);}
    }
    private static function lockState($handle,array $state):void {rewind($handle);if(!ftruncate($handle,0))throw new RuntimeException('Не удалось сохранить блокировку установки.');$raw=json_encode($state,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);if(fwrite($handle,$raw)!==strlen($raw)||!fflush($handle)||(function_exists('fsync')&&!fsync($handle)))throw new RuntimeException('Не удалось сохранить блокировку установки.');}
    public static function assertRuntime():void {
        if(PHP_VERSION_ID<80300)throw new RuntimeException('Нужен PHP 8.3 или новее.');
        foreach(['pdo_mysql','gd','mbstring','fileinfo','session','openssl','dom','json','filter','hash','ctype'] as $extension)if(!extension_loaded($extension))throw new RuntimeException('Включите расширение '.$extension.' перед установкой.');
        foreach(['password_hash','password_verify','random_bytes','fopen','flock','fwrite','fflush','chmod','mkdir'] as $function)if(!function_exists($function))throw new RuntimeException('Разрешите функцию '.$function.' перед установкой.');
        if(!filter_var(ini_get('file_uploads'),FILTER_VALIDATE_BOOLEAN))throw new RuntimeException('Включите file_uploads перед установкой.');
    }
    public static function installDatabase(PDO $pdo,string $root,string $username,string $passwordHash,bool $demo=false,string $storage=''):array {
        $hash=password_get_info($passwordHash);if(!preg_match('/^[A-Za-z0-9_.@-]{3,50}$/D',$username)||($hash['algoName']??'')!=='bcrypt'||($hash['options']['cost']??0)<12)throw new InvalidArgumentException('Некорректные данные администратора установки.');
        $name='tender-install-'.substr(hash('sha256',(string)$pdo->query('SELECT DATABASE()')->fetchColumn()),0,40);$q=$pdo->prepare('SELECT GET_LOCK(?,0)');$q->execute([$name]);if((int)$q->fetchColumn()!==1)throw new RuntimeException('С этой базой уже работает другой установщик.');
        try{
            if($pdo->query('SHOW TABLES')->fetchColumn()!==false)throw new RuntimeException('База не пуста; установка запрещена.');
            self::assertRuntime();
            if($storage===''||!preg_match('~^(?:[A-Za-z]:[\\\\/]|/)~',$storage)||is_link($storage))throw new RuntimeException('Укажите безопасное приватное хранилище.');
            if(torgi_install_path_inside($storage,$root))TorgiInstallStorage::assertInside($root,$storage);
            if(!is_dir($storage)&&!mkdir($storage,0700,true))throw new RuntimeException('Не удалось создать приватное хранилище.');
            foreach(['media','security','backups','branding','rate-limit','logs','sessions','tmp'] as $directory){$path=$storage.'/'.$directory;if(is_link($path))throw new RuntimeException('Приватные папки не должны быть символическими ссылками.');if(!is_dir($path)&&!mkdir($path,0700,true))throw new RuntimeException('Не удалось создать приватные папки.');if(!is_writable($path))throw new RuntimeException('Приватные папки должны быть доступны пользователю PHP для записи.');}
            $sql=file_get_contents($root.'/database/schema.sql');if(!is_string($sql)||substr_count($sql,'CREATE TABLE `')!==20)throw new RuntimeException('Нужна полная схема текущей сборки.');
            try{foreach(preg_split('/;\s*(?:\r?\n|$)/',$sql) as $statement)if(trim($statement)!=='')$pdo->exec($statement);}finally{$pdo->exec('SET FOREIGN_KEY_CHECKS=1');}
            $pdo->beginTransaction();
            $pdo->prepare("INSERT INTO users(username,password,full_name,role,status)VALUES(?,?,?,'admin','active')")->execute([$username,$passwordHash,'Администратор']);$admin=(int)$pdo->lastInsertId();
            require_once $root.'/includes/demo_seed.php';TorgiDemoSeed::defaults($pdo);$result=['admin_id'=>$admin,'demo_credentials'=>[]];
            if($demo)TorgiDemoSeed::seed($pdo,$admin);
            $pdo->commit();return $result;
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}finally{$pdo->prepare('SELECT RELEASE_LOCK(?)')->execute([$name]);}
    }
    private function install():array {
        if($this->state['step']!=='review'||empty($this->state['database_validated'])||!isset($this->state['admin_hash']))throw new InvalidArgumentException('Пройдите шаги базы данных и администратора.');
        $seed=$_POST['seed_demo']??'0';if(!is_string($seed)||!in_array($seed,['0','1'],true))throw new InvalidArgumentException('Выберите чистую систему или учебный пример.');
        if(!$this->requirements())throw new RuntimeException('Исправьте обязательные требования.');
        $v=$this->state['values'];$pdo=$this->connect();if($pdo->query('SHOW TABLES')->fetchColumn()!==false)throw new RuntimeException('База больше не пуста. Установка отменена до изменений.');
        // Repeat HTTP protection proof before publishing ANY secret to an inside folder.
        if($v['selected_mode']==='protected')$this->state['storage_guard']=TorgiInstallStorage::verifyHttp($this->root,$v['storage_dir']);else $this->external($v['storage_dir']);
        $local=@fopen($this->root.'/resources/install.lock','xb');if(!$local)throw new RuntimeException('Установка уже начата или resources недоступен для записи.');
        chmod($this->root.'/resources/install.lock',0600);$outside=null;$id=bin2hex(random_bytes(16));$status=['installation_id'=>$id,'phase'=>'preparing','version'=>'1.4.1','created_at'=>gmdate('c')];
        try{
            self::lockState($local,$status);if(!is_dir($v['storage_dir'])&&!mkdir($v['storage_dir'],0700))throw new RuntimeException('Не удалось создать приватное хранилище.');
            foreach(['media','security','backups','branding','rate-limit','logs','sessions','tmp'] as $dir){$p=$v['storage_dir'].'/'.$dir;if(!is_dir($p)&&!mkdir($p,0700,true))throw new RuntimeException('Не удалось подготовить папки данных.');}
            $outside=@fopen($v['storage_dir'].'/.install.lock','xb');if(!$outside)throw new RuntimeException('Приватный каталог уже занят другой установкой.');chmod($v['storage_dir'].'/.install.lock',0600);
            $status['phase']='schema';self::lockState($local,$status);self::lockState($outside,$status);
            date_default_timezone_set($v['timezone']);$result=self::installDatabase($pdo,$this->root,$v['admin_username'],$this->state['admin_hash'],$seed==='1',$v['storage_dir']);
            $settings=['ENV'=>'production','BASE_URL'=>$v['app_url'],'DB_HOST'=>$v['db_host'],'DB_PORT'=>$v['db_port'],'DB_NAME'=>$v['db_name'],'DB_USER'=>$v['db_user'],'DB_PASS'=>$this->state['db_password'],'STORAGE_DIR'=>$v['storage_dir'],'STORAGE_MODE'=>$v['selected_mode'],'TIMEZONE'=>$v['timezone'],'TRUST_PROXY'=>'0','READ_ONLY_DEMO'=>'0'];
            if($v['selected_mode']==='protected'){$settings['STORAGE_GUARD']=$this->state['storage_guard'];$file=$v['storage_dir'].'/environment.php';$raw=TorgiInstallStorage::envelope($settings);}else{$file=$v['storage_dir'].'/environment.php';$raw='<?php return '.var_export($settings,true).';';}
            $status['phase']='configuration';self::lockState($local,$status);self::lockState($outside,$status);self::publish($file,$raw);
            self::publish($this->root.'/resources/installed.json',json_encode(['env_file'=>$file,'installation_id'=>$id,'version'=>'1.4.1'],JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));
            $status['phase']='complete';$status['completed_at']=gmdate('c');self::lockState($outside,$status);self::lockState($local,$status);
            unset($_SESSION['torgi_installer']);session_regenerate_id(true);$this->state=[];
            return ['step'=>'success','values'=>['admin_username'=>$v['admin_username']],'csrf'=>'','checks'=>[],'errors'=>[],'demo_credentials'=>$result['demo_credentials'],'login_url'=>$v['app_url'].'/admin/login.php'];
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$status['phase']='failed';$status['failed_at']=gmdate('c');foreach([$local,$outside] as $h)if(is_resource($h))try{self::lockState($h,$status);}catch(Throwable){}unset($this->state['db_password'],$this->state['admin_hash'],$_SESSION['torgi_installer']);$this->state['step']='locked';http_response_code(410);$this->errors[]='Установка остановлена после начала изменений. Существующие таблицы и файлы сохранены. Не удаляйте блокировку для повторной установки: сохраните копию и восстановите состояние вручную либо выберите отдельную пустую базу и новую папку.';return $this->view();}
        finally{if(is_resource($outside))fclose($outside);fclose($local);}
    }
    private function view():array{return ['step'=>$this->state['step']??'welcome','values'=>$this->state['values']??$this->defaults(),'csrf'=>$this->state['csrf']??'','errors'=>$this->errors,'checks'=>$this->checks,'db_password_saved'=>array_key_exists('db_password',$this->state),'demo_credentials'=>[]];}
    public function handle():array {
        if($this->configured()){http_response_code(410);$this->state['step']='locked';return $this->view();}
        try{$this->start();if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
            $token=$_POST['csrf']??null;if(!is_string($token)||!hash_equals($this->state['csrf'],$token)){http_response_code(403);throw new RuntimeException('Форма устарела. Обновите страницу и повторите действие.');}$this->rate();$action=$this->scalar('action',32);
            if($action==='begin'){session_regenerate_id(true);$this->state['csrf']=bin2hex(random_bytes(32));$this->state['step']='requirements';$this->requirements();}
            elseif($action==='requirements'){$this->state['step']='requirements';if($this->requirements())$this->state['step']='database';}
            elseif($action==='database'&&in_array($this->state['step'],['database','administrator','review'],true))$this->databaseValues();
            elseif($action==='administrator'&&$this->state['step']==='administrator'){$username=trim($this->scalar('admin_username',50));$this->state['values']['admin_username']=$username;$this->state['admin_hash']=self::administrator($username,$this->scalar('admin_password',1024),$this->scalar('admin_password_confirm',1024));unset($_POST['admin_password'],$_POST['admin_password_confirm']);$this->state['step']='review';}
            elseif($action==='install')return $this->install();
            elseif($action==='back_database'){$this->state['step']='database';unset($this->state['admin_hash']);}
            elseif($action==='back_administrator'&&$this->state['step']==='review'){$this->state['step']='administrator';unset($this->state['admin_hash']);}
            else throw new InvalidArgumentException('Продолжите установку с текущего шага.');
        }}catch(PDOException $e){http_response_code(422);$this->errors[]='Не удалось проверить подключение. Сверьте имя сервера, базу, пользователя, пароль и права в панели хостинга. Пароль не выводится.';}
        catch(Throwable $e){if(http_response_code()<400)http_response_code(422);$this->errors[]=$e instanceof InvalidArgumentException||$e instanceof RuntimeException?$e->getMessage():'Не удалось выполнить шаг. Проверьте настройки хостинга и повторите.';}
        if(session_status()===PHP_SESSION_ACTIVE&&$this->state)$_SESSION['torgi_installer']=$this->state;return $this->view();
    }
    public static function render(array $view):void {require __DIR__.'/installer_view.php';}
}
