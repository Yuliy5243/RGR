<?php
ini_set('display_errors', 1); error_reporting(E_ALL);
require_once 'config.php';
require_once 'includes/data.php';

// ============================================================
// 1. Размер страницы
// ============================================================
$perPage = 5;
if ($perPage < 1) $perPage = 5;

// ============================================================
// 2. Чтение и валидация параметров из GET
// ============================================================
$rawQ    = $_GET['q']    ?? '';
$rawYear = $_GET['year'] ?? '';
$rawSort = $_GET['sort'] ?? 'new';
$rawPage = $_GET['page'] ?? '1';

$isError  = false;
$errorMsg = '';

if (is_array($rawQ) || is_array($rawYear) || is_array($rawSort) || is_array($rawPage)) {
    $isError  = true;
    $errorMsg = 'Параметры должны быть строками, а не массивами.';
}

$q          = is_string($rawQ) ? trim($rawQ) : '';
$filterYear = ($rawYear === '') ? null : filter_var($rawYear, FILTER_VALIDATE_INT);

if (!$isError) {
    if (mb_strlen($q) > 100) {
        $isError  = true;
        $errorMsg = 'Поисковый запрос не может быть длиннее 100 символов.';
    }
    if ($rawYear !== '' && $filterYear === false) {
        $isError  = true;
        $errorMsg = 'Год должен быть целым числом.';
    }
}

$sortWhitelist = [
    'new'   => 'created_at DESC, id DESC',
    'old'   => 'created_at ASC, id ASC',
    'title' => 'title ASC, id ASC',
];
$sortLabels = [
    'new'   => 'Сначала новые',
    'old'   => 'Сначала старые',
    'title' => 'По названию',
];

if (!$isError && !isset($sortWhitelist[$rawSort])) {
    $isError  = true;
    $errorMsg = 'Недопустимое значение параметра sort (допустимы: new, old, title).';
}

$page = 1;
if (!$isError) {
    $pageInt = filter_var($rawPage, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($pageInt === false) {
        $isError  = true;
        $errorMsg = 'Параметр page должен быть целым числом ≥ 1.';
    } else {
        $page = $pageInt;
    }
}

if ($isError) {
    http_response_code(400);
}

// ============================================================
// 3. WHERE (одинаковый для COUNT и SELECT)
// ============================================================
$where  = '1=1';
$params = [];

if (!$isError && $q !== '') {
    $where .= " AND title LIKE :q";
    $params[':q'] = '%' . $q . '%';
}
if (!$isError && $filterYear !== null) {
    $where .= " AND year = :year";
    $params[':year'] = $filterYear;
}

// ============================================================
// 4. COUNT
// ============================================================
$totalCount = 0;
if (!$isError) {
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM books WHERE $where");
    $countStmt->execute($params);
    $totalCount = (int)$countStmt->fetchColumn();
}

// ============================================================
// 5. totalPages, page, offset
// ============================================================
$totalPages = ($totalCount > 0) ? (int)ceil($totalCount / $perPage) : 1;
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $perPage;
if ($offset < 0) $offset = 0;

// ============================================================
// 6. SELECT с LIMIT/OFFSET
// ============================================================
$courses = [];
if (!$isError) {
    $sql = "SELECT id, title, content, created_at, year FROM books WHERE $where";
    $sql .= " ORDER BY " . $sortWhitelist[$rawSort];
    $sql .= " LIMIT " . (int)$perPage . " OFFSET " . (int)$offset;

    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($courses as &$c) {
        $c['id']   = (int)$c['id'];
        $c['year'] = (int)$c['year'];
    }
    unset($c);
}

// ============================================================
// 7. Годы для фильтра + статистика по ВСЕЙ выборке
// ============================================================
$yearsStmt = $pdo->query("SELECT DISTINCT year FROM books ORDER BY year DESC");
$availableYears = $yearsStmt->fetchAll(PDO::FETCH_COLUMN);

$allStmt = $pdo->prepare("SELECT title FROM books WHERE $where");
$allStmt->execute($params);
$allTitles = $allStmt->fetchAll(PDO::FETCH_COLUMN);
$stats = course_stats(array_map(fn($t) => ['title' => $t], $allTitles));

$siteTitle   = 'Новый навык';
$pageTitle   = 'Курсы';
$currentPage = 'catalog';
include 'includes/header.php';
?>

<h1>Курсы</h1>

<?php if ($isError): ?>
    <p class="notice" style="border-left-color:#c0392b;background:#fdf0f0">
        Ошибка 400: <?= htmlspecialchars($errorMsg) ?>
    </p>
<?php endif; ?>

<form class="filters" method="get" action="catalog.php" id="search-form" autocomplete="off">
    <input type="text" name="dummy_guard" autocomplete="off" style="display:none" tabindex="-1" aria-hidden="true">

    <label>Поиск по названию
        <input type="text" name="q" value="<?= htmlspecialchars($q) ?>"
               maxlength="100" placeholder="Введите название..." autocomplete="off">
    </label>

    <label>Год издания
        <select name="year" id="year-select" autocomplete="off">
            <option value="">Любой год</option>
            <?php foreach ($availableYears as $y): ?>
                <option value="<?= (int)$y ?>" <?= ((string)$filterYear === (string)$y) ? 'selected' : '' ?>>
                    <?= (int)$y ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>

    <label>Порядок
        <select name="sort" id="sort-select" autocomplete="off">
            <?php foreach ($sortLabels as $val => $label): ?>
                <option value="<?= $val ?>" <?= ($rawSort === $val) ? 'selected' : '' ?>>
                    <?= $label ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>

    <button type="submit">Найти</button>

    <?php if ($q !== '' || $filterYear !== null || $rawSort !== 'new'): ?>
        <a href="catalog.php" class="button" style="background:#6c7d8a">Сбросить</a>
    <?php endif; ?>
</form>

<!-- Панель ЛР 5 -->
<div class="toolbar" style="display:flex;align-items:center;gap:16px;margin:16px 0 24px;padding:12px 16px;background:#f4f6f8;border-radius:6px">
    <span id="card-counter" aria-live="polite">Видимо карточек: 0</span>
    <button type="button" id="toggle-descriptions" class="button" style="padding:8px 14px;font-size:15px">
        Скрыть описания
    </button>
</div>

<!-- Результаты -->
<?php if (count($courses) === 0 && !$isError): ?>
    <p class="notice" style="border-left-color:#e67e22;background:#fef9f0">
        Ничего не найдено. Попробуйте изменить параметры поиска.
    </p>
<?php elseif (count($courses) > 0): ?>
    <div class="grid" id="cards-grid">
        <?php foreach ($courses as $course): ?>
        <article class="card" data-id="<?= (int)$course['id'] ?>">
            <span class="tag"><?= (int)$course['year'] ?></span>
            <h2><a href="detail.php?id=<?= (int)$course['id'] ?>"><?= htmlspecialchars($course['title']) ?></a></h2>
            <p class="meta"><?= ruDate($course['created_at']) ?></p>
            <p class="card-desc"><?= htmlspecialchars($course['content']) ?></p>
            <a href="detail.php?id=<?= (int)$course['id'] ?>">Подробнее</a>
        </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Пагинация -->
<?php if ($totalCount > 0 && !$isError): ?>
    <?php
    $baseParams = [];
    if ($q !== '')            $baseParams['q']    = $q;
    if ($filterYear !== null) $baseParams['year'] = (string)$filterYear;
    if ($rawSort !== 'new')   $baseParams['sort'] = $rawSort;

    $buildUrl = function (int $p) use ($baseParams): string {
        $params = $baseParams;
        $params['page'] = $p;
        return 'catalog.php?' . http_build_query($params);
    };
    ?>
    <nav class="pagination" aria-label="Навигация по страницам" style="display:flex;gap:8px;margin:24px 0;flex-wrap:wrap">
        <?php if ($page > 1): ?>
            <a class="button" href="<?= $buildUrl($page - 1) ?>" style="background:#6c7d8a">← Назад</a>
        <?php else: ?>
            <span class="button" style="background:#6c7d8a;opacity:0.5;cursor:not-allowed">← Назад</span>
        <?php endif; ?>

        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <?php if ($i === $page): ?>
                <span class="button" aria-current="page" style="background:#176851;cursor:default"><?= $i ?></span>
            <?php else: ?>
                <a class="button" href="<?= $buildUrl($i) ?>" style="background:#6c7d8a"><?= $i ?></a>
            <?php endif; ?>
        <?php endfor; ?>

        <?php if ($page < $totalPages): ?>
            <a class="button" href="<?= $buildUrl($page + 1) ?>" style="background:#6c7d8a">Вперёд →</a>
        <?php else: ?>
            <span class="button" style="background:#6c7d8a;opacity:0.5;cursor:not-allowed">Вперёд →</span>
        <?php endif; ?>
    </nav>
<?php endif; ?>

<p class="notice">
    Страница <strong><?= $page ?></strong> из <strong><?= $totalPages ?></strong> ·
    Найдено записей: <strong><?= $totalCount ?></strong> ·
    На странице: <strong><?= count($courses) ?></strong> ·
    Средняя длина заголовка: <strong><?= number_format($stats['avg_title_length'], 1) ?></strong> символов
</p>

<p class="notice">Учебный макет. <a href="README.html">Инструкция</a>.</p>

<script>
(function () {
    const form = document.getElementById('search-form');
    if (!form) return;

    form.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && e.target.tagName !== 'BUTTON') {
            e.preventDefault();
        }
    });

    function resetIfMissing() {
        const params = new URLSearchParams(window.location.search);

        if (!params.has('q')) {
            const el = form.querySelector('input[name="q"]');
            if (el) el.value = '';
        }
        if (!params.has('year')) {
            const el = document.getElementById('year-select');
            if (el) el.value = '';
        }
        if (!params.has('sort')) {
            const el = document.getElementById('sort-select');
            if (el) el.value = 'new';
        }
    }

    resetIfMissing();
    setTimeout(resetIfMissing, 0);
    setTimeout(resetIfMissing, 60);

    window.addEventListener('pageshow', function (e) {
        if (e.persisted) {
            resetIfMissing();
            setTimeout(resetIfMissing, 60);
        }
    });
})();
</script>

<script src="catalog.js" defer></script>

<?php include 'includes/footer.php'; ?>