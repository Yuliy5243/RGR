<?php
ini_set('display_errors', 1); error_reporting(E_ALL);
require_once 'config.php';
require_once 'includes/session.php';

// Если гость — редирект на вход
if (!auth_check()) {
    header('Location: login.php', true, 303);
    exit;
}

// Читаем данные ТОЛЬКО текущего пользователя из сессии
$userId = auth_user_id();
$stmt = $pdo->prepare("SELECT id, name, email, role, created_at FROM users WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    // Сессия ссылается на несуществующего пользователя — выход
    auth_logout();
    header('Location: login.php', true, 303);
    exit;
}

$siteTitle   = 'Новый навык';
$pageTitle   = 'Личный профиль';
$currentPage = 'home';
include 'includes/header.php';
?>

<h1>Личный профиль</h1>

<table class="profile-table" style="border-collapse:collapse;margin-bottom:20px">
    <tbody>
        <tr><th style="padding:8px 16px 8px 0;text-align:right">ID</th><td><?= (int)$user['id'] ?></td></tr>
        <tr><th style="padding:8px 16px 8px 0;text-align:right">Имя</th><td><?= htmlspecialchars($user['name']) ?></td></tr>
        <tr><th style="padding:8px 16px 8px 0;text-align:right">Email</th><td><?= htmlspecialchars($user['email']) ?></td></tr>
        <tr><th style="padding:8px 16px 8px 0;text-align:right">Роль</th><td><?= htmlspecialchars($user['role']) ?></td></tr>
        <tr><th style="padding:8px 16px 8px 0;text-align:right">Зарегистрирован</th><td><?= htmlspecialchars($user['created_at']) ?></td></tr>
    </tbody>
</table>

<!-- Форма выхода (POST с CSRF) -->
<form method="post" action="logout.php" style="display:inline">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
    <button type="submit" class="button" style="background:#c0392b">Выйти</button>
</form>

<a class="button" href="saved.php" style="background:#6c7d8a">Избранное (<?= saved_count() ?>)</a>

<p class="notice">Учебный макет. <a href="README.html">Инструкция</a>.</p>

<?php include 'includes/footer.php'; ?>