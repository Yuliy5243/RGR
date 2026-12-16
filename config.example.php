<?php

$dbHost = 'localhost';
$dbName = 'variant_07';
$dbUser = 'root';
$dbPass = 'root';

try {
    $pdo = new PDO(
        "mysql:host=$dbHost;dbname=$dbName;charset=utf8mb4",
        $dbUser,
        $dbPass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    // В продакшене не выводим текст ошибки пользователю
    http_response_code(500);
    die('Ошибка подключения к базе данных. Проверьте config.php.');
}