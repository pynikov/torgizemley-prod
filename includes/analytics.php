<?php
// Система сбора аналитики

function trackVisit() {
    if(PUBLIC_DEMO)return;
    $db = Database::getInstance();
    
    // Проверяем, включена ли аналитика
    $enabled = $db->fetchOne("SELECT setting_value FROM analytics_settings WHERE setting_key = 'analytics_enabled'");
    if (!$enabled || $enabled['setting_value'] != '1') {
        return;
    }
    
    // Не отслеживаем админку и служебные страницы
    $currentUrl = $_SERVER['REQUEST_URI'] ?? '';
    if (strpos($currentUrl, '/admin') !== false || strpos($currentUrl, '.css') !== false || 
        strpos($currentUrl, '.js') !== false || strpos($currentUrl, '.jpg') !== false ||
        strpos($currentUrl, '.png') !== false || strpos($currentUrl, '.gif') !== false) {
        return;
    }
    
    // Генерируем уникальный ID посетителя (cookie на 2 года)
    if (!isset($_COOKIE['visitor_id'])) {
        $visitorId = bin2hex(random_bytes(16));
        setcookie('visitor_id', $visitorId, time() + 63072000, '/'); // 2 года
    } else {
        $visitorId = $_COOKIE['visitor_id'];
    }
    
    // Session ID (cookie на сессию)
    if (!isset($_COOKIE['session_id'])) {
        $sessionId = bin2hex(random_bytes(16));
        setcookie('session_id', $sessionId, 0, '/'); // До закрытия браузера
    } else {
        $sessionId = $_COOKIE['session_id'];
    }
    
    $ipAddress = getClientIP();
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $pageUrl = $_SERVER['REQUEST_URI'] ?? '';
    $referrer = $_SERVER['HTTP_REFERER'] ?? '';
    
    // Определяем тип устройства
    $deviceType = getDeviceType($userAgent);
    
    // Определяем браузер
    $browser = getBrowser($userAgent);
    
    // Определяем ОС
    $os = getOS($userAgent);
    
    // Геолокация по IP (простая версия, можно улучшить)
    $geo = getGeoLocation($ipAddress);
    
    // Сохраняем визит
    try {
        $db->execute(
            "INSERT INTO analytics_visits (visitor_id, ip_address, user_agent, page_url, referrer, 
             country, city, device_type, browser, os, session_id, visit_date, visit_time) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE(), CURTIME())",
            [$visitorId, $ipAddress, $userAgent, $pageUrl, $referrer, 
             $geo['country'], $geo['city'], $deviceType, $browser, $os, $sessionId]
        );
    } catch (Exception $e) {
        // Тихо игнорируем ошибки аналитики
    }
}

function getClientIP() {return filter_var($_SERVER['REMOTE_ADDR']??'',FILTER_VALIDATE_IP)?:'';}

function getDeviceType($userAgent) {
    if (preg_match('/mobile|android|iphone|ipad|phone/i', $userAgent)) {
        if (preg_match('/ipad|tablet/i', $userAgent)) {
            return 'tablet';
        }
        return 'mobile';
    }
    return 'desktop';
}

function getBrowser($userAgent) {
    if (preg_match('/Edge/i', $userAgent)) return 'Edge';
    if (preg_match('/Chrome/i', $userAgent)) return 'Chrome';
    if (preg_match('/Safari/i', $userAgent)) return 'Safari';
    if (preg_match('/Firefox/i', $userAgent)) return 'Firefox';
    if (preg_match('/MSIE|Trident/i', $userAgent)) return 'IE';
    if (preg_match('/Opera|OPR/i', $userAgent)) return 'Opera';
    return 'Other';
}

function getOS($userAgent) {
    if (preg_match('/windows/i', $userAgent)) return 'Windows';
    if (preg_match('/macintosh|mac os x/i', $userAgent)) return 'MacOS';
    if (preg_match('/linux/i', $userAgent)) return 'Linux';
    if (preg_match('/android/i', $userAgent)) return 'Android';
    if (preg_match('/iphone|ipad|ipod/i', $userAgent)) return 'iOS';
    return 'Other';
}

function getGeoLocation($ip) { return ['country'=>'Не определено','city'=>'Не определено']; }
