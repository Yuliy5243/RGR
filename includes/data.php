<?php
// includes/data.php — чтение из БД + функции статистики
require_once __DIR__ . '/../config.php';

// Получаем все книги из БД
$stmt = $pdo->query("SELECT id, title, content, created_at, year FROM books ORDER BY id");
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Приводим year к int (PDO может вернуть строку)
foreach ($courses as &$c) {
    $c['id']   = (int)$c['id'];
    $c['year'] = (int)$c['year'];
}
unset($c);

// --- Функции (без изменений) ---

function ruDate(string $d): string {
    $m = [1=>'января','февраля','марта','апреля','мая','июня',
          'июля','августа','сентября','октября','ноября','декабря'];
    $t = strtotime($d);
    return date('j', $t) . ' ' . $m[(int)date('n', $t)] . ' ' . date('Y', $t);
}

function course_stats(array $items): array {
    $count = count($items);
    if ($count === 0) return ['count'=>0, 'avg_title_length'=>0.0];
    $sum = 0;
    foreach ($items as $it) $sum += mb_strlen((string)$it['title']);
    return ['count'=>$count, 'avg_title_length'=>$sum / $count];
}

function latest_courses(array $items, int $n = 3): array {
    $sorted = $items;
    usort($sorted, fn($a, $b) => strcmp($b['created_at'], $a['created_at']));
    return array_slice($sorted, 0, $n);
}