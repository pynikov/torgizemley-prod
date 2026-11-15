<?php
require_once __DIR__.'/config/config.php';
$path=PRIVATE_PATH.'branding/logo.png';if(!is_file($path)||is_link($path))$path=ASSETS_PATH.'images/logo-new.png';
header('Content-Type: image/png');header('Cache-Control: public,max-age=300');header('X-Content-Type-Options: nosniff');readfile($path);
