<?php
require_once __DIR__.'/config/config.php';
$file=(string)appConfig('release_file','');$expected=(string)appConfig('release_sha256','');
if($file===''||!is_file($file)||is_link($file)||!preg_match('/^[a-f0-9]{64}$/D',$expected)||!hash_equals($expected,hash_file('sha256',$file)))appAbort(404,'Дистрибутив пока не опубликован.');
while(ob_get_level())ob_end_clean();
header('Content-Type: application/zip');header('Content-Disposition: attachment; filename="torgizemley-'.trim((string)file_get_contents(__DIR__.'/VERSION')).'-hosting.zip"');header('Content-Length: '.filesize($file));header('X-Accel-Buffering: no');header('Cache-Control: public,max-age=300');
if(($_SERVER['REQUEST_METHOD']??'GET')==='HEAD')exit;
$stream=fopen($file,'rb');if(!$stream){http_response_code(503);exit;}fpassthru($stream);fclose($stream);
