<?php

ini_set('display_errors', 0);
error_reporting(E_ALL);
ini_set('log_errors', 1);


header('Content-Type: application/json; charset=utf-8');

;

require __DIR__ . '/includes/data.php';

// 5. Формируем ответ
$method = $_SERVER['REQUEST_METHOD'];

if ($method !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'status'  => 'error',
        'code'    => 405,
        'message' => 'Метод не поддерживается. Используйте GET.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Одна запись или все?
$idParam = $_GET['id'] ?? null;

if ($idParam !== null) {
    $id = filter_var($idParam, FILTER_VALIDATE_INT);
    if ($id === false || !isset($courses[$id])) {
        http_response_code(404);
        echo json_encode([
            'status'  => 'error',
            'code'    => 404,
            'message' => 'Запись не найдена.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $data = $courses[$id];
} else {
    // Все записии — возвращаем как список (нумерованный массив, а не объект)
    $data = array_values($courses);
}


echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);