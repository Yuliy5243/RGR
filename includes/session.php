<?php
// includes/session.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --- CSRF ---
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function csrf_token(): string {
    return $_SESSION['csrf'] ?? '';
}

function csrf_check(): bool {
    $posted = $_POST['csrf'] ?? '';
    if (!is_string($posted) || $posted === '') return false;
    return hash_equals(csrf_token(), $posted);
}

// --- Избранное ---
function saved_init(): void {
    if (!isset($_SESSION['saved']) || !is_array($_SESSION['saved'])) {
        $_SESSION['saved'] = [];
    }
}

function saved_add(int $id): bool {
    saved_init();
    if (isset($_SESSION['saved'][$id])) return false;
    $_SESSION['saved'][$id] = true;
    return true;
}

function saved_remove(int $id): bool {
    saved_init();
    if (!isset($_SESSION['saved'][$id])) return false;
    unset($_SESSION['saved'][$id]);
    return true;
}

function saved_ids(): array {
    saved_init();
    return array_keys($_SESSION['saved']);
}

function saved_count(): int {
    saved_init();
    return count($_SESSION['saved']);
}

// --- Авторизация ---

function auth_user_id(): ?int {
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}

function auth_check(): bool {
    return auth_user_id() !== null;
}

function auth_login(int $userId): void {
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
}

function auth_logout(): void {
    unset($_SESSION['user_id']);
}

// --- ПРАВА (ЛР 13) ---
// Роль читается ИЗ БД, а не из сессии.
// Это значит: если админа понизили до user, доступ отзывается сразу,
// без необходимости перелогиниваться.

/**
 * Возвращает роль текущего пользователя из БД или null, если гость.
 * @param PDO $pdo
 * @return string|null 'admin', 'user' или null
 */
function auth_current_role(PDO $pdo): ?string {
    $id = auth_user_id();
    if ($id === null) return null;

    static $cache = null;
    static $cacheId = null;

    // Кэш на один запрос — чтобы не дёргать БД 10 раз на странице
    if ($cacheId === $id) return $cache;

    $stmt = $pdo->prepare("SELECT role FROM users WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $role = $stmt->fetchColumn();

    $cacheId = $id;
    $cache = $role !== false ? (string)$role : null;
    return $cache;
}

/**
 * Проверка: авторизован ли пользователь и является ли admin.
 * Возвращает true/false.
 */
function auth_is_admin(PDO $pdo): bool {
    return auth_current_role($pdo) === 'admin';
}

/**
 * Если пользователь не admin — отправляет JSON-ошибку и завершает скрипт.
 * Используется в API.
 * @param PDO $pdo
 * @param bool $requireAuth если false — гостю разрешено (для GET)
 */
function api_require_admin(PDO $pdo, bool $requireAuth = true): void {
    $role = auth_current_role($pdo);

    if ($role === null) {
        // Гость
        http_response_code(401);
        echo json_encode([
            'status'  => 'error',
            'code'    => 401,
            'message' => 'Требуется авторизация.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($role !== 'admin') {
        // Авторизован, но не admin
        http_response_code(403);
        echo json_encode([
            'status'  => 'error',
            'code'    => 403,
            'message' => 'Недостаточно прав. Требуется роль admin.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}