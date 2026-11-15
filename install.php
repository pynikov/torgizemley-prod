<?php
declare(strict_types=1);
header('Cache-Control: no-store');header('X-Robots-Tag: noindex, nofollow');header('X-Content-Type-Options: nosniff');
require_once __DIR__.'/includes/installer.php';
$installer=new TorgiInstaller(__DIR__);$view=$installer->handle();TorgiInstaller::render($view);
