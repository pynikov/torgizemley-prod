<?php
require_once __DIR__.'/config/config.php';header('Content-Type: text/plain; charset=utf-8');readfile(__DIR__.'/robots.txt');echo 'Sitemap: '.BASE_URL.'sitemap.xml'.PHP_EOL;
