<?php
if (!isset($siteTitle))   $siteTitle   = 'Новый навык';   
if (!isset($pageTitle))   $pageTitle   = 'Страница';
if (!isset($currentPage)) $currentPage = '';
$siteYear = date('Y');
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle) ?> — <?= htmlspecialchars($siteTitle) ?></title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
<a class="skip" href="#main">К содержимому</a>
<header>
    <a class="brand" href="index.php"><?= htmlspecialchars($siteTitle) ?></a>
    <nav>
        <a href="index.php"    <?= $currentPage === 'home'     ? 'aria-current="page"' : '' ?>>Главная</a>
        <a href="catalog.php"  <?= $currentPage === 'catalog'  ? 'aria-current="page"' : '' ?>>Курсы</a>
        <a href="contacts.php" <?= $currentPage === 'contacts' ? 'aria-current="page"' : '' ?>>Контакты</a>
        <a href="saved.php"    <?= $currentPage === 'saved'    ? 'aria-current="page"' : '' ?>>Избранное</a>
    </nav>
    <div class="actions">
        <a href="login.php"    <?= $currentPage === 'login'    ? 'aria-current="page"' : '' ?>>Вход</a>
        <a href="admin.php"    <?= $currentPage === 'admin'    ? 'aria-current="page"' : '' ?>>Управление</a>
    </div>
</header>
<main id="main">