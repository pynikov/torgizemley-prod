<?php
require_once dirname(__DIR__).'/config/config.php';require_once INCLUDES_PATH.'db.php';require_once INCLUDES_PATH.'auth.php';
if(PUBLIC_DEMO){header('Location: '.BASE_URL);exit;}
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){logout();header('Location: '.BASE_URL.'admin/login.php');exit;}
?><!doctype html><html lang="ru"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Завершение работы</title><link rel="stylesheet" href="/assets/installer.css"><body class="installer-page"><main class="installer-shell"><section class="installer-card"><h1>Выйти из системы?</h1><form method="post"><button class="installer-button" type="submit">Выйти</button><a href="/admin/">Продолжить работу</a></form></section></main></body></html>