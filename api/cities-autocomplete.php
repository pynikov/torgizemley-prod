<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';

header('Content-Type: application/json; charset=utf-8');

$query = isset($_GET['q']) ? trim($_GET['q']) : '';

if (empty($query) || mb_strlen($query) < 2) {
    echo json_encode([]);
    exit;
}

$db = Database::getInstance();

// Ищем города в разных форматах
$searchTerm = "%{$query}%";
$cities = $db->fetchAll("
    SELECT DISTINCT location, region 
    FROM lots 
    WHERE location LIKE ? OR region LIKE ?
    LIMIT 50
", [$searchTerm, $searchTerm]);

$result = [];
$citiesSet = [];

foreach ($cities as $row) {
    $text = $row['location'] . ' ' . $row['region'];
    
    if(preg_match('/(?:городской округ|город|г\.)\s+([А-Яа-яёЁ\-]+)/ui',$text,$match))$citiesSet[$match[1]]=true;
    // Ищем "город НАЗВАНИЕ" или "г. НАЗВАНИЕ" или "г НАЗВАНИЕ"
    if (preg_match('/\bгород\s+([А-Яа-яёЁ\-]+)/u', $text, $matches)) {
        $citiesSet[$matches[1]] = true;
    }
    if (preg_match('/\bг\.\s*([А-Яа-яёЁ\-]+)/u', $text, $matches)) {
        $citiesSet[$matches[1]] = true;
    }
    if (preg_match('/\bг\s+([А-Яа-яёЁ\-]+)/u', $text, $matches)) {
        $citiesSet[$matches[1]] = true;
    }
}

// Фильтруем по запросу
$result = [];
foreach (array_keys($citiesSet) as $city) {
    if (mb_stripos($city, $query) !== false) {
        $result[] = $city;
    }
}

// Сортируем и ограничиваем
sort($result);
$result = array_slice($result, 0, 10);

echo json_encode($result, JSON_UNESCAPED_UNICODE);
