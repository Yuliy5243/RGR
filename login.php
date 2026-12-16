<?php
ini_set('display_errors', 1); error_reporting(E_ALL);
require_once 'config.php';
require_once 'includes/session.php';

// Если уже авторизован — сразу в профиль
if (auth_check()) {
    header('Location: profile.php', true, 303);
    exit;
}

$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF
    if (!csrf_check()) {
        http_response_code(403);
        $errorMsg = 'Ошибка безопасности. Обновите страницу.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $pwd   = $_POST['password'] ?? '';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $pwd === '') {
            // Одинаковое сообщение для всех случаев — защита от enumeration
            $errorMsg = 'Неверный email или пароль.';
        } else {
            // Ищем пользователя по email
            $stmt = $pdo->prepare("SELECT id, password_hash FROM users WHERE email = :email LIMIT 1");
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($pwd, $user['password_hash'])) {
                // Успешный вход — обновляем id сессии и записываем user_id
                auth_login((int)$user['id']);
                header('Location: profile.php', true, 303);
                exit;
            } else {
                // Одинаковое сообщение: и для неверного пароля, и для неизвестного email
                $errorMsg = 'Неверный email или пароль.';
            }
        }
    }
}

$siteTitle   = 'Новый навык';
$pageTitle   = 'Вход';
$currentPage = 'login';
include 'includes/header.php';
?>

<h1>Вход</h1>

<?php if ($errorMsg): ?>
    <p class="notice" style="border-left-color:#c0392b;background:#fdf0f0">
        <?= htmlspecialchars($errorMsg) ?>
    </p>
<?php endif; ?>

<form class="form" method="post" action="login.php" autocomplete="off">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">

    <label>Email
        <input type="email" name="email" required>
    </label>

    <label>Пароль
        <input type="password" name="password" required>
    </label>

    <button type="submit">Войти</button>
</form>

<p><a href="register.php">Создать учётную запись</a></p>

<p class="notice">Учебный макет. <a href="README.html">Инструкция</a>.</p>

<?php include 'includes/footer.php'; ?>