<?php
require_once __DIR__.'/config/config.php';
header('Cache-Control: no-store');

// Генерация простого математического выражения
$num1 = rand(1, 10);
$num2 = rand(1, 10);
$operations = ['+', '-', '×'];
$operation = $operations[array_rand($operations)];

switch ($operation) {
    case '+':
        $answer = $num1 + $num2;
        break;
    case '-':
        // Чтобы результат был положительным
        if ($num1 < $num2) {
            $temp = $num1;
            $num1 = $num2;
            $num2 = $temp;
        }
        $answer = $num1 - $num2;
        break;
    case '×':
        // Упрощаем умножение
        $num1 = rand(2, 5);
        $num2 = rand(2, 5);
        $answer = $num1 * $num2;
        break;
}

$_SESSION['captcha_answer'] = $answer;

header('Content-Type: application/json');
echo json_encode([
    'question' => "$num1 $operation $num2 = ?"
]);
