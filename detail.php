<?php
ini_set('display_errors', 1); error_reporting(E_ALL);
require_once 'config.php';
require_once 'includes/data.php'; // для функции ruDate()

$rawId = $_GET['id'] ?? null;

if ($rawId === null || is_array($rawId)) {
    http_response_code(400);
    $siteTitle   = 'Новый навык';
    $pageTitle   = 'Некорректный запрос';
    $currentPage = 'catalog';
    include 'includes/header.php';
    ?>
    <h1>Ошибка 400</h1>
    <p>Параметр <code>id</code> должен быть целым числом.</p>
    <p><a href="catalog.php">Вернуться в каталог</a></p>
    <?php
    include 'includes/footer.php';
    exit;
}

$id = filter_var($rawId, FILTER_VALIDATE_INT);
if ($id === false) {
    http_response_code(400);
    $siteTitle   = 'Новый навык';
    $pageTitle   = 'Некорректный запрос';
    $currentPage = 'catalog';
    include 'includes/header.php';
    ?>
    <h1>Ошибка 400</h1>
    <p>Параметр <code>id</code> должен быть целым числом.</p>
    <p><a href="catalog.php">Вернуться в каталог</a></p>
    <?php
    include 'includes/footer.php';
    exit;
}

$stmt = $pdo->prepare("SELECT id, title, content, created_at, year FROM books WHERE id = :id");
$stmt->execute(['id' => $id]);
$course = $stmt->fetch(PDO::FETCH_ASSOC);


if (!$course) {
    http_response_code(404);
    $siteTitle   = 'Новый навык';
    $pageTitle   = 'Запись не найдена';
    $currentPage = 'catalog';
    include 'includes/header.php';
    ?>
    <h1>Запись не найдена</h1>
    <p>Запись с id=<?= (int)$id ?> отсутствует в базе.</p>
    <p><a href="catalog.php">Вернуться в каталог</a></p>
    <?php
    include 'includes/footer.php';
    exit;
}

$siteTitle   = 'Новый навык';
$pageTitle   = $course['title'];
$currentPage = 'catalog';
include 'includes/header.php';
?>

<p><a href="catalog.php">← Вернуться в каталог</a></p>

<h1><?= htmlspecialchars($course['title'], ENT_QUOTES, 'UTF-8') ?></h1>
<p class="meta"><?= ruDate($course['created_at']) ?> · Год издания: <?= (int)$course['year'] ?></p>

<div class="prose">
    <p><?= nl2br(htmlspecialchars($course['content'], ENT_QUOTES, 'UTF-8')) ?></p>
</div>

<p><a class="button" href="saved.php">Добавить в избранное</a></p>

<p class="notice">Учебный макет. <a href="README.html">Инструкция</a>.</p>

<?php include 'includes/footer.php'; ?>