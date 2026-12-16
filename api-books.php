<?php
ini_set('display_errors', 0);
error_reporting(E_ALL);
ini_set('log_errors', 1);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/session.php';

$method = $_SERVER['REQUEST_METHOD'];

function jsonResponse($data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function jsonError(string $message, int $code): void {
    jsonResponse(['status' => 'error', 'code' => $code, 'message' => $message], $code);
}

// ============================================================
// GET: публично, без проверки авторизации
// ============================================================
if ($method === 'GET') {
    $idParam = $_GET['id'] ?? null;

    if ($idParam !== null) {
        $id = filter_var($idParam, FILTER_VALIDATE_INT);
        if ($id === false) jsonError('Параметр id должен быть целым числом.', 400);

        $stmt = $pdo->prepare("SELECT id, title, content, created_at, year FROM books WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $book = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$book) jsonError('Запись не найдена.', 404);

        $book['id'] = (int)$book['id'];
        $book['year'] = (int)$book['year'];
        jsonResponse($book, 200);
    } else {
        $stmt = $pdo->query("SELECT id, title, content, created_at, year FROM books ORDER BY id");
        $books = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($books as &$b) {
            $b['id'] = (int)$b['id'];
            $b['year'] = (int)$b['year'];
        }
        unset($b);
        jsonResponse($books, 200);
    }
}

// ============================================================
// POST / DELETE: только admin + CSRF
// ============================================================
// Проверка авторизации и роли
if (!auth_check()) {
    jsonError('Требуется авторизация.', 401);
}
if (!auth_is_admin($pdo)) {
    jsonError('Недостаточно прав. Требуется роль admin.', 403);
}

// CSRF для изменяющих операций
if (!csrf_check()) {
    jsonError('Ошибка безопасности: неверный CSRF-токен.', 403);
}

if ($method === 'POST') {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);

    if (!is_array($data)) jsonError('Тело запроса должно быть JSON-объектом.', 400);

    $title   = is_string($data['title'] ?? '') ? trim($data['title']) : '';
    $content = is_string($data['content'] ?? '') ? trim($data['content']) : '';
    $yearRaw = $data['year'] ?? '';

    $titleLen = mb_strlen($title);
    if ($titleLen < 3 || $titleLen > 120) {
        jsonError('Название: от 3 до 120 символов (сейчас ' . $titleLen . ').', 400);
    }

    $contentLen = mb_strlen($content);
    if ($contentLen < 20 || $contentLen > 3000) {
        jsonError('Описание: от 20 до 3000 символов (сейчас ' . $contentLen . ').', 400);
    }

    $yearInt = filter_var($yearRaw, FILTER_VALIDATE_INT);
    if ($yearInt === false || $yearInt < 1900 || $yearInt > 2026) {
        jsonError('Год: целое число от 1900 до 2026.', 400);
    }

    try {
        $stmt = $pdo->prepare(
            "INSERT INTO books (title, content, created_at, year) VALUES (:title, :content, :created_at, :year)"
        );
        $stmt->execute([
            'title'      => $title,
            'content'    => $content,
            'created_at' => date('Y-m-d'),
            'year'       => $yearInt,
        ]);
        $newId = (int)$pdo->lastInsertId();

        jsonResponse([
            'id' => $newId, 'title' => $title, 'content' => $content,
            'created_at' => date('Y-m-d'), 'year' => $yearInt,
        ], 201);
    } catch (PDOException $e) {
        jsonError('Ошибка сохранения: ' . $e->getMessage(), 500);
    }
}

if ($method === 'DELETE') {
    $idParam = $_GET['id'] ?? null;
    if ($idParam === null) jsonError('Параметр id обязателен.', 400);

    $id = filter_var($idParam, FILTER_VALIDATE_INT);
    if ($id === false) jsonError('Параметр id должен быть целым числом.', 400);

    try {
        $stmt = $pdo->prepare("DELETE FROM books WHERE id = :id");
        $stmt->execute(['id' => $id]);

        if ($stmt->rowCount() === 0) {
            jsonError('Запись #' . $id . ' не найдена или уже удалена.', 404);
        }
        jsonResponse(['status' => 'ok', 'message' => 'Запись #' . $id . ' удалена.'], 200);
    } catch (PDOException $e) {
        jsonError('Ошибка удаления: ' . $e->getMessage(), 500);
    }
}

jsonError('Метод ' . $method . ' не поддерживается.', 405);