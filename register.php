<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
require_once 'config.php';

$errors = [];
$old = ['name' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pwd = $_POST['password'] ?? '';
    $pwd2 = $_POST['password_confirm'] ?? '';

    $old = ['name' => $name, 'email' => $email];

    $nameLen = mb_strlen($name, 'UTF-8');
    if ($nameLen < 2 || $nameLen > 100) {
        $errors['name'] = 'Имя должно быть от 2 до 100 символов (сейчас ' . $nameLen . ').';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Некорректный формат email.';
    }

    $pwdBytes = strlen($pwd);
    if ($pwdBytes < 12 || $pwdBytes > 72) {
        $errors['password'] = 'Пароль должен быть от 12 до 72 байт (сейчас ' . $pwdBytes . ').';
    }

    if ($pwd !== $pwd2) {
        $errors['password_confirm'] = 'Пароли не совпадают.';
    }

    if (empty($errors)) {
        $hash = password_hash($pwd, PASSWORD_DEFAULT);
        $role = 'user';

        try {
            $stmt = $pdo->prepare(
                "INSERT INTO users (name, email, password_hash, role) VALUES (:name, :email, :hash, :role)"
            );
            $stmt->execute([
                ':name' => $name,
                ':email' => $email,
                ':hash' => $hash,
                ':role' => $role,
            ]);

            header('Location: login.php?registered=1', true, 303);
            exit;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errors['email'] = 'Этот email уже зарегистрирован.';
            } else {
                $errors['general'] = 'Ошибка сервера. Попробуйте позже.';
            }
        }
    }
}

$siteTitle = 'Новый навык';
$pageTitle = 'Регистрация';
$currentPage = 'login';
include 'includes/header.php';
?>

<h1>Регистрация</h1>

<?php if (!empty($errors['general'])): ?>
    <p class="notice" style="border-left-color:#c0392b;background:#fdf0f0">
        <?= htmlspecialchars($errors['general']) ?>
    </p>
<?php endif; ?>

<form class="form" method="post" action="register.php" autocomplete="off">
    <label>Имя
        <input type="text" name="name" value="<?= htmlspecialchars($old['name']) ?>" required>
        <?php if (!empty($errors['name'])): ?>
            <small style="color:#c0392b"><?= htmlspecialchars($errors['name']) ?></small>
        <?php endif; ?>
    </label>

    <label>Email
        <input type="email" name="email" value="<?= htmlspecialchars($old['email']) ?>" required>
        <?php if (!empty($errors['email'])): ?>
            <small style="color:#c0392b"><?= htmlspecialchars($errors['email']) ?></small>
        <?php endif; ?>
    </label>

    <label>Пароль (12–72 байта)
        <input type="password" name="password" required minlength="12" maxlength="72">
        <?php if (!empty($errors['password'])): ?>
            <small style="color:#c0392b"><?= htmlspecialchars($errors['password']) ?></small>
        <?php endif; ?>
    </label>

    <label>Повтор пароля
        <input type="password" name="password_confirm" required>
        <?php if (!empty($errors['password_confirm'])): ?>
            <small style="color:#c0392b"><?= htmlspecialchars($errors['password_confirm']) ?></small>
        <?php endif; ?>
    </label>

    <button type="submit">Зарегистрироваться</button>
</form>

<p><a href="login.php">Уже есть учётная запись</a></p>

<p class="notice">Учебный макет. <a href="README.html">Инструкция</a>.</p>

<?php include 'includes/footer.php'; ?>