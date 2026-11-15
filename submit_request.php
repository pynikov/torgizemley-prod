<?php
require_once 'config/config.php';
require_once 'includes/db.php';

header('Content-Type: application/json');

$db = Database::getInstance();

// Защита от спама
if (!isset($_POST['form_start_time'])) {
    echo json_encode(['success' => false, 'message' => 'Ошибка отправки формы']);
    exit;
}

$form_time = time() - (int)$_POST['form_start_time'];
if ($form_time < 3) {
    echo json_encode(['success' => false, 'message' => 'Форма заполнена слишком быстро']);
    exit;
}

// Honeypot
if (!empty($_POST['website'])) {
    echo json_encode(['success' => false, 'message' => 'Обнаружена спам-активность']);
    exit;
}

// Проверка капчи
if (!isset($_SESSION['captcha_answer']) || !isset($_POST['captcha'])) {
    echo json_encode(['success' => false, 'message' => 'Ошибка проверки капчи']);
    exit;
}

if ((int)$_POST['captcha'] !== (int)$_SESSION['captcha_answer']) {
    echo json_encode(['success' => false, 'message' => 'Неверный ответ на математический вопрос']);
    exit;
}

// Валидация
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$message = trim($_POST['message'] ?? '');
$object_id = intval($_POST['object_id'] ?? 0);
$object_title = trim($_POST['object_title'] ?? '');
if(mb_strlen($name)>255||strlen($email)>255||mb_strlen($phone)>50||mb_strlen($message)>10000)appAbort(422,'Превышена допустимая длина поля.');
$lot=$db->fetchOne('SELECT subject FROM lots WHERE id=?',[$object_id]);if(!$lot)appAbort(404,'Объект не найден.');$object_title=$lot['subject'];

if (empty($name) || mb_strlen($name) < 2) {
    echo json_encode(['success' => false, 'message' => 'Укажите ваше ФИО (минимум 2 символа)']);
    exit;
}

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Укажите корректный email']);
    exit;
}

if (empty($phone) || mb_strlen($phone) < 10) {
    echo json_encode(['success' => false, 'message' => 'Укажите корректный телефон']);
    exit;
}

// Проверка частоты (не чаще 1 раза в 5 минут с одного IP)
$ip_address = $_SERVER['REMOTE_ADDR'];
$recent = $db->fetchOne("SELECT COUNT(*) as count FROM contact_requests WHERE ip_address = ? AND created_at > DATE_SUB(NOW(), INTERVAL 5 MINUTE)", [$ip_address]);
if ($recent && $recent['count'] > 0) {
    echo json_encode(['success' => false, 'message' => 'Вы уже отправили заявку недавно. Попробуйте позже.']);
    exit;
}

// Сохранение заявки
try {
    $db->execute(
        "INSERT INTO contact_requests (name, email, phone, subject, request_type, message, object_id, object_title, ip_address, user_agent, referrer, status, created_at) 
         VALUES (?, ?, ?, ?, 'participation', ?, ?, ?, ?, ?, ?, 'open', NOW())",
        [
            $name,
            $email,
            $phone,
            'Заявка на участие в торгах',
            $message,
            $object_id > 0 ? $object_id : null,
            $object_title,
            $ip_address,
            $_SERVER['HTTP_USER_AGENT'] ?? '',
            $_SERVER['HTTP_REFERER'] ?? ''
        ]
    );
    
    unset($_SESSION['captcha_answer']);
    
    echo json_encode([
        'success' => true,
        'message' => 'Спасибо! Ваша заявка принята. Мы свяжемся с вами в ближайшее время.'
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Ошибка сохранения. Попробуйте позже.']);
}
