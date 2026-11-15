<?php
require_once '../config/config.php';
require_once INCLUDES_PATH . 'db.php';

header('Content-Type: application/json');

$db = Database::getInstance();

$query = isset($_GET['q']) ? trim($_GET['q']) : '';

if (strlen($query) < 2) {
    echo json_encode([]);
    exit;
}

try {
    $sql = "SELECT DISTINCT location 
            FROM lots 
            WHERE location LIKE ? 
            AND location IS NOT NULL 
            AND location != '' 
            ORDER BY location 
            LIMIT 10";
    
    $results = $db->fetchAll($sql, ['%' . $query . '%']);
    
    $locations = array_map(function($row) {
        return $row['location'];
    }, $results);
    
    echo json_encode($locations,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);
} catch (Exception $e) {
    echo json_encode([]);
}
