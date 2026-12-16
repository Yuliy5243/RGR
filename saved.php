<?php
ini_set('display_errors', 1); error_reporting(E_ALL);
require_once 'config.php';
require_once 'includes/session.php';
require_once 'includes/data.php'; // ruDate()

// ============================================================
// Обработка POST (добавление / удаление)
// ============================================================
$successMsg = '';
$errorMsg   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF — первая проверка, до любых действий
    if (!csrf_check()) {
        http_response_code(403);
        $errorMsg = 'Ошибка безопасности: неверный CSRF-токен. Обновите страницу и попробуйте снова.';
        // Не делаем exit — показываем страницу с ошибкой, но без изменений в сессии
    } else {
        $action = $_POST['action'] ?? '';
        $rawId  = $_POST['id'] ?? '';
        $id     = filter_var($rawId, FILTER_VALIDATE_INT);

        if ($id === false || $id < 1) {
            $errorMsg = 'Некорректный id.';
        } elseif ($action === 'add') {
            if (saved_add($id)) {
                $successMsg = 'Запись #' . $id . ' добавлена в избранное.';
            } else {
                $successMsg = 'Запись #' . $id . ' уже в избранном.';
            }
        } elseif ($action === 'remove') {
            if (saved_remove($id)) {
                $successMsg = 'Запись #' . $id . ' удалена из избранного.';
            } else {
                $errorMsg = 'Записи #' . $id . ' нет в избранном.';
            }
        } else {
            $errorMsg = 'Неизвестное действие.';
        }

        // POST → 303 → GET (даже при ошибке CSRF/валидации, чтобы F5 не дублировал)
        header('Location: saved.php', true, 303);
        exit;
    }
}

// ============================================================
// Чтение избранного из БД
// ============================================================
$ids    = saved_ids();
$books  = [];
$booksById = []; // id => запись, для быстрого доступа

if (count($ids) > 0) {
    // IN-список: только целые числа, никаких пользовательских строк
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare(
        "SELECT id, title, content, created_at, year FROM books WHERE id IN ($placeholders) ORDER BY id"
    );
    // Привязываем как INT — защита от инъекций
    foreach ($ids as $i => $id) {
        $stmt->bindValue($i + 1, (int)$id, PDO::PARAM_INT);
    }
    $stmt->execute();
    $books = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($books as &$b) {
        $b['id']   = (int)$b['id'];
        $b['year'] = (int)$b['year'];
        $booksById[$b['id']] = $b;
    }
    unset($b);

    // Чистим сессию от id, которых уже нет в БД (удалённые записии)
    $existingIds = array_column($books, 'id');
    $removedFromDb = array_diff($ids, $existingIds);
    if (count($removedFromDb) > 0) {
        foreach ($removedFromDb as $goneId) {
            unset($_SESSION['saved'][$goneId]);
        }
    }
}

$siteTitle   = 'Новый навык';
$pageTitle   = 'Избранное';
$currentPage = 'saved';
include 'includes/header.php';
?>

<h1>Избранное</h1>

<?php if ($errorMsg): ?>
    <p class="notice" style="border-left-color:#c0392b;background:#fdf0f0">
        <?= htmlspecialchars($errorMsg) ?>
    </p>
<?php endif; ?>

<?php if ($successMsg): ?>
    <p class="notice" style="border-left-color:#27ae60;background:#f0fdf4">
        <?= htmlspecialchars($successMsg) ?>
    </p>
<?php endif; ?>

<?php if (count($books) === 0): ?>
    <p>Пока здесь нет сохранённых записей.</p>
    <p><a class="button" href="catalog.php">Выбрать записии</a></p>
<?php else: ?>
    <p>Сохранено записей: <strong><?= count($books) ?></strong></p>

    <div class="grid">
        <?php foreach ($books as $book): ?>
        <article class="card">
            <span class="tag"><?= $book['year'] ?></span>
            <h2><a href="detail.php?id=<?= $book['id'] ?>"><?= htmlspecialchars($book['title']) ?></a></h2>
            <p class="meta"><?= ruDate($book['created_at']) ?></p>
            <p><?= htmlspecialchars($book['content']) ?></p>

            <!-- Форма удаления из избранного -->
            <form method="post" action="saved.php" style="display:inline;margin-top:8px">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
                <input type="hidden" name="action" value="remove">
                <input type="hidden" name="id" value="<?= $book['id'] ?>">
                <button type="submit" style="background:#c0392b;padding:6px 12px;font-size:14px"
                        onclick="return confirm('Убрать из избранного?')">Убрать</button>
            </form>
        </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Форма быстрого добавления (для демонстрации) -->
<h2>Добавить в избранное</h2>
<form method="post" action="saved.php" class="form" style="max-width:400px">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
    <input type="hidden" name="action" value="add">
    <label>id записии
        <input type="number" name="id" min="1" required placeholder="Например, 5">
    </label>
    <button type="submit">Добавить</button>
</form>

<p class="notice">Учебный макет. <a href="README.html">Инструкция</a>.</p>

<?php include 'includes/footer.php'; ?>