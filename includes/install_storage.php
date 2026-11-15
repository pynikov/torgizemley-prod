<?php
/** Приватное хранилище хостинга. Файлы с PHP разбираются как данные и не подключаются. */
final class TorgiInstallStorage {
    private const DIRECTORIES=['media','security','backups','branding','rate-limit','logs','sessions','tmp'];
    private const DENY="Options -Indexes\n<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nOrder allow,deny\nDeny from all\n</IfModule>\n";
    private const INDEX="<?php\nhttp_response_code(404);\nexit;\n";
    private const ENV_PREFIX="<?php\nhttp_response_code(404);\nexit;\n/* TORGIZEMLEY_ENV_V1:";

    public static function isInsidePath(string $root,string $path): bool {
        $root=rtrim(str_replace('\\','/',realpath($root)?:$root),'/');
        return preg_match('~\A'.preg_quote($root,'~').'/var/private\z~D',str_replace('\\','/',$path))===1;
    }
    private static function noLinks(string $path): void {
        $path=str_replace('\\','/',$path);$windows=(bool)preg_match('~^[A-Za-z]:/~',$path);$cursor=$windows?substr($path,0,3):(str_starts_with($path,'/')?'/':'');
        foreach(explode('/',$windows?substr($path,3):$path) as $part){if($part==='')continue;$cursor=rtrim($cursor,'/').'/'.$part;if(is_link($cursor))throw new RuntimeException('В защищённом пути обнаружена символическая ссылка. Верните исходную папку либо выберите внешнее хранилище.');}
    }
    private static function privateFile(string $path): void {
        if(is_link($path)||!is_file($path)||!is_readable($path))throw new RuntimeException('Защитный файл внутреннего хранилища отсутствует. Восстановите исходную защиту через файловый менеджер.');
        if(PHP_OS_FAMILY!=='Windows'&&(fileperms($path)&0077)!==0)throw new RuntimeException('Для файлов внутреннего хранилища нужны права 0600.');
    }
    private static function writeNew(string $path,string $contents,int $mode=0600): void {
        $h=@fopen($path,'xb');if(!$h)throw new RuntimeException('Не удалось создать файл проверки. Проверьте доступ PHP к папке сайта; не используйте 777.');
        try{if(!@chmod($path,$mode)||fwrite($h,$contents)!==strlen($contents)||!fflush($h)||(function_exists('fsync')&&!fsync($h)))throw new RuntimeException('Не удалось надёжно сохранить файл проверки.');}finally{fclose($h);}
    }
    private static function guards(string $storage): void {
        foreach(array_merge([''],self::DIRECTORIES) as $dir){
            $path=$storage.($dir!==''?'/'.$dir:'');self::noLinks($path);
            if(!is_dir($path)||(PHP_OS_FAMILY!=='Windows'&&(fileperms($path)&0077)!==0))throw new RuntimeException('Защищённые папки должны существовать и иметь права 0700. Восстановите права в файловом менеджере.');
            foreach(['.htaccess'=>self::DENY,'index.php'=>self::INDEX] as $name=>$expected){self::privateFile($path.'/'.$name);if(file_get_contents($path.'/'.$name)!==$expected)throw new RuntimeException('Защитный файл внутреннего хранилища изменён. Запуск остановлен; восстановите исходную защиту.');}
        }
    }
    public static function prepare(string $root,?string $existing=null): string {
        $root=rtrim(str_replace('\\','/',realpath($root)?:$root),'/');
        if($existing!==null){if(!self::isInsidePath($root,$existing))throw new RuntimeException('Некорректный путь внутреннего хранилища.');self::guards($existing);return $existing;}
        self::noLinks($root.'/var');if(!is_dir($root.'/var')&&!@mkdir($root.'/var',0700))throw new RuntimeException('Не удалось создать защищённую папку сайта.');
        $path=$root.'/var/private';
        if(!@mkdir($path,0700))throw new RuntimeException('Не удалось создать защищённую папку внутри var. Разрешите PHP создание папок в var через файловый менеджер.');
        if(!@chmod($path,0700))throw new RuntimeException('Не удалось ограничить права новой папки до 0700. Выберите внешнее хранилище.');
        foreach(array_merge([''],self::DIRECTORIES) as $dir){$target=$path.($dir!==''?'/'.$dir:'');if($dir!==''&&(!@mkdir($target,0700,true)||!@chmod($target,0700)))throw new RuntimeException('Не удалось создать защищённые подпапки.');self::writeNew($target.'/.htaccess',self::DENY);self::writeNew($target.'/index.php',self::INDEX);}
        self::guards($path);return $path;
    }
    private static function origin(): array {
        foreach(['HTTP_FORWARDED','HTTP_X_FORWARDED_FOR','HTTP_X_FORWARDED_HOST','HTTP_X_FORWARDED_PROTO','HTTP_VIA'] as $header)if(isset($_SERVER[$header])&&$_SERVER[$header]!=='')throw new RuntimeException('Обнаружен промежуточный proxy: проверить публичную защиту внутренней папки однозначно нельзя. Выберите внешнюю папку или попросите хостинг настроить прямую проверку основного сайта.');
        $https=in_array(strtolower((string)($_SERVER['HTTPS']??'')),['on','1'],true)||(int)($_SERVER['SERVER_PORT']??0)===443;
        $address=(string)($_SERVER['SERVER_ADDR']??'');$port=(string)($_SERVER['SERVER_PORT']??'');$authority=(string)($_SERVER['HTTP_HOST']??'');$server=strtolower(rtrim((string)($_SERVER['SERVER_NAME']??''),'.'));
        if(!filter_var($address,FILTER_VALIDATE_IP)||!ctype_digit($port)||(int)$port<1||(int)$port>65535||!preg_match('/\A(?:[a-zA-Z0-9.-]+|\[[0-9a-fA-F:]+\])(?::[0-9]{1,5})?\z/D',$authority))throw new RuntimeException('Внутренняя папка недоступна: сервер не передал однозначный адрес сайта для проверки. Выберите автоматическую внешнюю папку либо уточните настройки сайта у хостинга.');
        $parsed=parse_url(($https?'https':'http').'://'.$authority);$host=strtolower(rtrim(trim((string)($parsed['host']??''),'[]'),'.'));$actualPort=(int)($parsed['port']??($https?443:80));$loopbacks=['localhost','127.0.0.1','::1'];$server=trim($server,'[]');
        if($host===''||$actualPort!==(int)$port||($server!==$host&&!(in_array($server,$loopbacks,true)&&in_array($host,$loopbacks,true))))throw new RuntimeException('Адрес открытой страницы не совпадает с основным адресом сайта. Откройте установщик по основному домену хостинга либо выберите внешнюю папку.');
        if(!$https&&(!in_array($_SERVER['REMOTE_ADDR']??'',['127.0.0.1','::1'],true)||!in_array($address,['127.0.0.1','::1'],true)||!in_array($host,$loopbacks,true)))throw new RuntimeException('Проверка внутренней папки требует HTTPS с действительным сертификатом.');
        return ['scheme'=>$https?'https':'http','address'=>$address,'port'=>(int)$port,'host'=>$host,'authority'=>$authority];
    }
    private static function request(array $origin,string $path): array {
        if(!function_exists('stream_socket_client')||!function_exists('stream_context_create')||!function_exists('stream_set_timeout'))throw new RuntimeException('Для проверки внутренней папки разрешите stream_socket_client, stream_context_create и stream_set_timeout в панели PHP либо выберите внешнюю папку.');
        if(!str_starts_with($path,'/')||str_contains($path,"\r")||str_contains($path,"\n"))throw new RuntimeException('Некорректный путь проверки.');
        $context=stream_context_create(['ssl'=>['verify_peer'=>true,'verify_peer_name'=>true,'allow_self_signed'=>false,'peer_name'=>$origin['host'],'SNI_enabled'=>true,'disable_compression'=>true]]);
        $address=str_contains($origin['address'],':')?'['.$origin['address'].']':$origin['address'];$endpoint=($origin['scheme']==='https'?'tls':'tcp').'://'.$address.':'.$origin['port'];
        $socket=@stream_socket_client($endpoint,$errno,$message,2,STREAM_CLIENT_CONNECT,$context);
        if(!$socket)throw new RuntimeException('Сайт не смог безопасно проверить сам себя по HTTP. Проверьте сертификат, основной домен и доступ сайта к своему адресу либо выберите внешнюю папку.');
        try{
            stream_set_timeout($socket,2);$request="GET ".$path." HTTP/1.0\r\nHost: ".$origin['authority']."\r\nConnection: close\r\nAccept: */*\r\n\r\n";
            if(fwrite($socket,$request)!==strlen($request))throw new RuntimeException('Не удалось отправить HTTP-проверку внутренней папки.');
            $response='';$deadline=microtime(true)+3;
            while(!feof($socket)&&strlen($response)<=65536&&microtime(true)<$deadline){$chunk=fread($socket,8192);if($chunk===false)break;$response.=$chunk;$meta=stream_get_meta_data($socket);if($meta['timed_out'])throw new RuntimeException('Проверка защиты не ответила вовремя. Выберите внешнюю папку либо уточните у хостинга возможность HTTP-проверки сайта.');}
            if(strlen($response)>65536||!feof($socket)||!preg_match('~\AHTTP/1\.[01] ([0-9]{3})[^\r\n]*\r\n~',$response,$m)||!str_contains($response,"\r\n\r\n"))throw new RuntimeException('Сервер вернул неподдерживаемый ответ проверки. Внутренняя папка не разрешена.');
            [$headers,$body]=explode("\r\n\r\n",$response,2);if(preg_match('/\r\nTransfer-Encoding\s*:/i',$headers))throw new RuntimeException('Неоднозначный HTTP-ответ проверки; выберите внешнюю папку.');return [(int)$m[1],$body];
        }finally{fclose($socket);}
    }
    /** Секреты не записываются до успешной HTTP-проверки всех адресов на выбранном домене. */
    public static function verifyHttp(string $root,string $storage): string {
        if(!self::isInsidePath($root,$storage))throw new RuntimeException('Некорректный путь внутреннего хранилища.');self::guards($storage);$origin=self::origin();
        $document=realpath((string)($_SERVER['DOCUMENT_ROOT']??''));$actualRoot=realpath($root);
        if($document===false||$actualRoot===false||!torgi_install_path_inside($actualRoot,$document))throw new RuntimeException('Не удалось установить URL папки сайта. Выберите внешнее хранилище.');
        $relative=substr(str_replace('\\','/',$actualRoot),strlen(rtrim(str_replace('\\','/',$document),'/')));$urlRoot=implode('/',array_map('rawurlencode',explode('/',$relative)));
        $filename=bin2hex(random_bytes(12));$content=bin2hex(random_bytes(32));$control=$root.'/storage-check-'.$filename.'.txt';$created=[];$marker=$storage.'/.storage-guard.json';
        try{
            self::writeNew($control,$content,0644);$created[]=$control;[$status,$body]=self::request($origin,$urlRoot.'/storage-check-'.$filename.'.txt');
            if($status!==200||!hash_equals($content,$body))throw new RuntimeException('Контрольная страница не открылась без перенаправлений. Внутренняя папка не разрешена: откройте основной адрес сайта или выберите внешнюю папку.');
            $formats=[''=>['env','php','json'],'tenders/uploads/techdocs'=>['zip','rar'],'contracts/dogovora'=>['pdf'],'bank_guarantees/guarantees'=>['pdf'],'commercial_offers/docs'=>['pdf'],'security'=>['json'],'backups'=>['sql'],'logs'=>['json','log','bak','lock'],'sessions'=>[''],'tmp'=>['txt','env','php']];
            foreach($formats as $dir=>$extensions){$suffix=$dir!==''?$dir.'/':'';foreach($extensions as $ext){$name=$ext===''?'sess_'.$filename:'check-'.$filename.'.'.$ext;$path=$storage.'/'.$suffix.$name;$body=$ext==='php'?"<?php echo '".$content."';\n":$content;self::writeNew($path,$body);$created[]=$path;
                    $url=$urlRoot.'/var/private/'.$suffix.$name;[$status,$response]=self::request($origin,$url);if(!in_array($status,[403,404],true)||str_contains($response,$content))throw new RuntimeException('Хостинг не закрыл внутреннюю папку для скачивания. Секреты не записаны. Выберите автоматическую внешнюю папку либо попросите хостинг закрыть URL /var/private/ целиком.');}
                [$status,$response]=self::request($origin,$urlRoot.'/var/private/'.$suffix);if(!in_array($status,[403,404],true)||str_contains($response,$content))throw new RuntimeException('Список файлов внутренней папки доступен или перенаправляется. Выберите внешнюю папку либо закройте URL /var/private/ целиком.');
            }
            $data=['format'=>1,'mode'=>'protected','root_sha256'=>hash('sha256',str_replace('\\','/',$actualRoot)),'storage_path'=>$storage,'origin'=>$origin,'http_verified'=>true,'verified_at'=>gmdate('c')];$raw=json_encode($data,JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)."\n";
            if(file_exists($marker)||is_link($marker)){self::privateFile($marker);$prior=self::marker($root,$storage);$temporary=$marker.'.new-'.bin2hex(random_bytes(8));self::writeNew($temporary,$raw);if(!@rename($temporary,$marker)){@unlink($temporary);throw new RuntimeException('Не удалось сохранить результат проверки защиты.');}}
            else self::writeNew($marker,$raw);
            return hash('sha256',$raw);
        }finally{foreach(array_reverse($created) as $path)if(is_file($path)&&!is_link($path))@unlink($path);}
    }
    private static function marker(string $root,string $storage): array {
        $path=$storage.'/.storage-guard.json';self::privateFile($path);if(filesize($path)>8192)throw new RuntimeException('Некорректный маркер защиты хранилища.');$data=json_decode((string)file_get_contents($path),true);
        if(!is_array($data)||($data['format']??0)!==1||($data['mode']??'')!=='protected'||($data['storage_path']??'')!==$storage||($data['root_sha256']??'')!==hash('sha256',rtrim(str_replace('\\','/',realpath($root)?:$root),'/'))||($data['http_verified']??false)!==true||!is_array($data['origin']??null))throw new RuntimeException('Маркер защиты не соответствует этой папке сайта. Повторите проверку после переноса через безопасную процедуру.');return $data;
    }
    public static function assertInside(string $root,string $storage,?string $guardHash=null): void {
        if(!self::isInsidePath($root,$storage))throw new RuntimeException('Разрешена только проверенная папка var/private выбранной установки.');self::noLinks($storage);self::guards($storage);self::marker($root,$storage);
        if($guardHash!==null&&(!preg_match('/\A[a-f0-9]{64}\z/D',$guardHash)||!hash_equals($guardHash,hash_file('sha256',$storage.'/.storage-guard.json'))))throw new RuntimeException('Маркер внутреннего хранилища изменён. Работа остановлена; восстановите исходную защиту.');
    }
    public static function envelope(array $settings): string {
        $data=[];foreach($settings as $key=>$value){if(!preg_match('/\A[A-Z0-9_]+\z/D',$key)||!is_string($value)||str_contains($value,"\0")||preg_match('//u',$value)!==1)throw new RuntimeException('Некорректное значение конфигурации.');$data['TORGIZEMLEY_'.$key]=$value;}
        return self::ENV_PREFIX.base64_encode(json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR))." */\n";
    }
    public static function readEnvelope(string $root,string $file): array {
        $storage=dirname($file);if(basename($file)!=='environment.php')throw new RuntimeException('Некорректное имя защищённой конфигурации.');self::assertInside($root,$storage);self::privateFile($file);
        if(filesize($file)>65536)throw new RuntimeException('Слишком большой файл конфигурации.');$raw=file_get_contents($file);
        if(!is_string($raw)||!preg_match('~\A'.preg_quote(self::ENV_PREFIX,'~').'([A-Za-z0-9+/]+={0,2}) \*/\n\z~D',$raw,$m))throw new RuntimeException('Защитный PHP-заголовок конфигурации изменён.');$json=base64_decode($m[1],true);$values=is_string($json)?json_decode($json,true):null;
        if(!is_string($json)||base64_encode($json)!==$m[1]||!is_array($values)||array_is_list($values))throw new RuntimeException('Некорректная защищённая конфигурация.');foreach($values as $key=>$value)if(!is_string($key)||!preg_match('/\ATORGIZEMLEY_[A-Z0-9_]+\z/D',$key)||!is_string($value)||str_contains($value,"\0")||preg_match('//u',$value)!==1)throw new RuntimeException('Некорректная защищённая конфигурация.');
        if(($values['TORGIZEMLEY_STORAGE_MODE']??'')!=='protected'||($values['TORGIZEMLEY_STORAGE_DIR']??'')!==$storage)throw new RuntimeException('Конфигурация не соответствует защищённой папке.');self::assertInside($root,$storage,$values['TORGIZEMLEY_STORAGE_GUARD']??'');return $values;
    }
}

function torgi_install_normalize_path(string $path):string {
    $path=str_replace('\\','/',$path);$windows=(bool)preg_match('~^[A-Za-z]:/~',$path);if(!$windows&&!str_starts_with($path,'/'))throw new RuntimeException('Нужен абсолютный путь.');
    $prefix=$windows?substr($path,0,3):'/';$parts=[];foreach(explode('/',$windows?substr($path,3):substr($path,1)) as $part){if($part===''||$part==='.')continue;if($part==='..'){if(!$parts)throw new RuntimeException('Некорректный путь.');array_pop($parts);}else $parts[]=$part;}
    $result=rtrim($prefix,'/').'/'.implode('/',$parts);$existing=$result;$tail=[];while(!file_exists($existing)&&dirname($existing)!==$existing){array_unshift($tail,basename($existing));$existing=dirname($existing);}$real=realpath($existing);return $real!==false?rtrim(str_replace('\\','/',$real),'/').($tail?'/'.implode('/',$tail):''):$result;
}
function torgi_install_path_inside(string $path,string $root):bool {$path=torgi_install_normalize_path($path);$root=torgi_install_normalize_path($root);if(PHP_OS_FAMILY==='Windows'){$path=strtolower($path);$root=strtolower($root);}return $path===$root||str_starts_with($path,$root.'/');}
