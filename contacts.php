<?php
ini_set('display_errors', 1); error_reporting(E_ALL);
require_once 'config.php';

// Читаем контакты из БД
$stmt = $pdo->query("SELECT role, value FROM contacts ORDER BY id");
$contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);

$siteTitle   = 'Новый навык';
$pageTitle   = 'Контакты';
$currentPage = 'contacts';
include 'includes/header.php';
?>

<h1>Контакты</h1>

<?php foreach ($contacts as $contact): ?>
    <h2><?= htmlspecialchars($contact['role']) ?></h2>
    <?php if (strpos($contact['value'], '@') !== false): ?>
        <p><a href="mailto:<?= htmlspecialchars($contact['value']) ?>"><?= htmlspecialchars($contact['value']) ?></a></p>
    <?php else: ?>
        <p><?= htmlspecialchars($contact['value']) ?></p>
    <?php endif; ?>
<?php endforeach; ?>

<h2>Часы работы</h2>
<table><tbody><tr><td>Понедельник — пятница</td><td>09:00–16:00</td></tr></tbody></table>
<p><small>Контакты вымышлены.</small></p>

<p class="notice">Учебный макет. <a href="README.html">Инструкция</a>.</p>

<?php include 'includes/footer.php'; ?>