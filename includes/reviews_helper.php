<?php
function getApprovedReviews($limit = 10) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            SELECT id, name, position, rating, review_text, created_at 
            FROM reviews 
            WHERE status = 'approved' 
            ORDER BY created_at DESC 
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }
}

function renderStars($rating) {
    $html = '';
    for ($i = 0; $i < 5; $i++) {
        $html .= '<i class="fas fa-star"></i>';
    }
    return $html;
}

function getAvatarByGender($name) {
    // Простое определение по последней букве имени
    $lastChar = mb_substr($name, -1);
    $femaleEndings = ['а', 'я'];
    
    if (in_array(mb_strtolower($lastChar), $femaleEndings)) {
        return asset('images/avatar-female.svg');
    }
    return asset('images/avatar-male.svg');
}
