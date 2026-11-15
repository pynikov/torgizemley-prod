<?php
require_once __DIR__.'/config/config.php';$path=PRIVATE_PATH.'branding/favicon.png';if(!is_file($path)||is_link($path))$path=ASSETS_PATH.'images/favicon.png';header('Content-Type: image/png');header('X-Content-Type-Options: nosniff');header('Cache-Control: public,max-age=300');readfile($path);
