<?php
ini_set('display_errors', 1); error_reporting(E_ALL);
include 'includes/data.php';

$stats  = course_stats($courses);
$latest = latest_courses($courses, 3);

$siteTitle   = 'Новый навык';
$pageTitle   = 'Учиться небольшими шагами';
$currentPage = 'home';
include 'includes/header.php';
?>

<div class="hero">
    <h1>Учиться небольшими шагами</h1>
    <p>Практические курсы с понятной целью каждого занятия.</p>
    <a class="button" href="catalog.php">Открыть каталог</a>
</div>

<h2>Последние обновления</h2>
<div class="grid">
    <?php foreach ($latest as $course): ?>
    <article class="card">
        <span class="tag"><?= (int)$course['year'] ?></span>
        <h2><a href="detail.php?id=<?= (int)$course['id'] ?>"><?= htmlspecialchars($course['title']) ?></a></h2>
        <p class="meta"><?= ruDate($course['created_at']) ?></p>
        <p><?= htmlspecialchars($course['content']) ?></p>
        <a href="detail.php?id=<?= (int)$course['id'] ?>">Подробнее</a>
    </article>
    <?php endforeach; ?>
</div>

<h2>О проекте</h2>
<p>Новый навык — небольшой учебный сайт. Все имена и записи вымышлены.</p>

<p class="notice">
    Всего записей: <strong><?= $stats['count'] ?></strong> ·
    Средняя длина заголовка: <strong><?= number_format($stats['avg_title_length'], 1) ?></strong> символов.
</p>

<p class="notice">Учебный макет. <a href="README.html">Инструкция</a>.</p>

<?php include 'includes/footer.php'; ?>