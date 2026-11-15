<?php
require_once __DIR__.'/config/config.php';
$id=$_GET['id']??'';if(!is_string($id)||!preg_match('/^[a-f0-9]{40}$/D',$id))appAbort(404,'Изображение не найдено.');
$path=PRIVATE_PATH.'media/'.$id.'.png';if(!is_file($path)||is_link($path))appAbort(404,'Изображение не найдено.');
header('Content-Type: image/png');header('X-Content-Type-Options: nosniff');header('Cache-Control: public,max-age=86400');header('Content-Length: '.filesize($path));readfile($path);
