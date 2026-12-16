<?php
ini_set('display_errors', 1); error_reporting(E_ALL);
require_once 'includes/session.php';

// Выход — только POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die('Метод не поддерживается. Используйте форму выхода.');
}

// CSRF
if (!csrf_check()) {
    http_response_code(403);
    die('Ошибка безопасности.');
}

auth_logout();

// Полное уничтожение сессии (опционально — можно оставить избранное)
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();

header('Location: login.php?logged_out=1', true, 303);
exit;