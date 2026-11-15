<?php
require_once 'config/config.php';
require_once 'includes/db.php';

header('Content-Type: application/json');

$db = Database::getInstance();

// Защита от спама: проверка минимального времени заполнения формы (3 секунды)
if (!isset($_POST['form_start_time'])) {
    echo json_encode(['success' => false, 'message' => 'Ошибка отправки формы']);
    exit;
}

$form_time = time() - (int)$_POST['form_start_time'];
if ($form_time < 3) {
    echo json_encode(['success' => false, 'message' => 'Форма заполнена слишком быстро. Подождите несколько секунд.']);
    exit;
}

// Honeypot проверка (скрытое поле должно быть пустым)
if (!empty($_POST['website'])) {
    echo json_encode(['success' => false, 'message' => 'Обнаружена спам-активность']);
    exit;
}

// Проверка капчи (математическое выражение)
if (!isset($_SESSION['captcha_answer']) || !isset($_POST['captcha'])) {
    echo json_encode(['success' => false, 'message' => 'Ошибка проверки капчи']);
    exit;
}

if ((int)$_POST['captcha'] !== (int)$_SESSION['captcha_answer']) {
    echo json_encode(['success' => false, 'message' => 'Неверный ответ на математический вопрос']);
    exit;
}

// Проверка частоты отправки с одного IP (не чаще 1 раза в 10 минут)
$ip_address = $_SERVER['REMOTE_ADDR'];
$recent = $db->fetchOne("SELECT COUNT(*) as count FROM reviews WHERE ip_address = ? AND created_at > DATE_SUB(NOW(), INTERVAL 10 MINUTE)", [$ip_address]);
if ($recent && $recent['count'] > 0) {
    echo json_encode(['success' => false, 'message' => 'Вы уже оставили отзыв недавно. Попробуйте позже.']);
    exit;
}

// Валидация данных
$name = trim($_POST['name'] ?? '');
$position = trim($_POST['position'] ?? '');
$rating = (int)($_POST['rating'] ?? 5);
$review_text = trim($_POST['review_text'] ?? '');

if (empty($name) || mb_strlen($name) < 2) {
    echo json_encode(['success' => false, 'message' => 'Укажите ваше имя (минимум 2 символа)']);
    exit;
}

if (empty($review_text) || mb_strlen($review_text) < 20) {
    echo json_encode(['success' => false, 'message' => 'Текст отзыва должен содержать минимум 20 символов']);
    exit;
}

if ($rating < 1 || $rating > 5) {
    $rating = 5;
}

if(mb_strlen($name)>100||mb_strlen($position)>100||mb_strlen($review_text)>10000)appAbort(422,'Превышена допустимая длина поля.');
$name=strip_tags($name);$position=strip_tags($position);$review_text=strip_tags($review_text);

// Сохранение отзыва в БД со статусом "pending"
try {
    $db->execute(
        "INSERT INTO reviews (name, position, rating, review_text, status, ip_address) 
         VALUES (?, ?, ?, ?, 'pending', ?)",
        [$name, $position, $rating, $review_text, $ip_address]
    );
    
    // Очистка капчи
    if (isset($_SESSION['captcha_answer'])) {
        unset($_SESSION['captcha_answer']);
    }
    
    echo json_encode([
        'success' => true, 
        'message' => 'Спасибо за отзыв! Он будет опубликован после модерации.'
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Ошибка сохранения отзыва. Попробуйте позже.']);
}
