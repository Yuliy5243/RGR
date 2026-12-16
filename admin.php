<?php
ini_set('display_errors', 1); error_reporting(E_ALL);
require_once 'config.php';
require_once 'includes/session.php';

// --- Проверка прав (ЛР 13) ---
// Только admin может заходить в управление
if (!auth_check()) {
    header('Location: login.php', true, 303);
    exit;
}
if (!auth_is_admin($pdo)) {
    http_response_code(403);
    die('Доступ запрещён. Требуются права администратора.');
}

// ============================================================
// 1. Режим страницы
// ============================================================
$rawEdit = $_GET['edit'] ?? null;
$editId  = 0;

if ($rawEdit !== null && !is_array($rawEdit)) {
    $editId = filter_var($rawEdit, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($editId === false) $editId = 0;
}

// ============================================================
// 2. Обработка POST
// ============================================================
$errors = [];
$old    = ['title' => '', 'content' => '', 'year' => ''];
$successMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF — первая проверка
    if (!csrf_check()) {
        http_response_code(403);
        $errors['general'] = 'Ошибка безопасности: неверный CSRF-токен.';
    } else {
        $action = $_POST['action'] ?? '';

        // --- УДАЛЕНИЕ ---
        if ($action === 'delete') {
            $rawId = $_POST['id'] ?? '';
            $delId = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

            if ($delId === false) {
                $errors['general'] = 'Некорректный id для удаления.';
            } else {
                try {
                    $stmt = $pdo->prepare("DELETE FROM books WHERE id = :id");
                    $stmt->execute(['id' => $delId]);

                    if ($stmt->rowCount() === 0) {
                        $errors['general'] = 'Запись #' . $delId . ' не найдена или уже удалена.';
                    } else {
                        $successMessage = 'Запись #' . $delId . ' удалена.';
                    }
                } catch (PDOException $e) {
                    $errors['general'] = 'Ошибка удаления: ' . $e->getMessage();
                }
            }

            header('Location: admin.php', true, 303);
            exit;
        }

        // --- ДОБАВЛЕНИЕ / РЕДАКТИРОВАНИЕ ---
        $rawTitle   = $_POST['title']   ?? '';
        $rawContent = $_POST['content'] ?? '';
        $rawYear    = $_POST['year']    ?? '';
        $rawEditPost = $_POST['edit_id'] ?? '';

        if (is_array($rawTitle) || is_array($rawContent) || is_array($rawYear)) {
            $errors['general'] = 'Некорректный формат данных.';
        } else {
            $title   = is_string($rawTitle)   ? trim($rawTitle)   : '';
            $content = is_string($rawContent) ? trim($rawContent) : '';
            $yearRaw = $rawYear;

            $old = ['title' => $title, 'content' => $content, 'year' => (string)$yearRaw];
            $postEditId = filter_var($rawEditPost, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $isUpdate = ($postEditId !== false);

            $titleLen = mb_strlen($title);
            if ($titleLen < 3 || $titleLen > 120) {
                $errors['title'] = 'Название: от 3 до 120 символов (сейчас ' . $titleLen . ').';
            }

            $contentLen = mb_strlen($content);
            if ($contentLen < 20 || $contentLen > 3000) {
                $errors['content'] = 'Описание: от 20 до 3000 символов (сейчас ' . $contentLen . ').';
            }

            $yearInt = filter_var($yearRaw, FILTER_VALIDATE_INT);
            if ($yearInt === false || $yearInt < 1900 || $yearInt > 2026) {
                $errors['year'] = 'Год: целое число от 1900 до 2026.';
            }

            if (empty($errors)) {
                try {
                    if ($isUpdate) {
                        $stmt = $pdo->prepare(
                            "UPDATE books SET title = :title, content = :content, year = :year WHERE id = :id"
                        );
                        $stmt->execute([
                            'title'   => $title,
                            'content' => $content,
                            'year'    => $yearInt,
                            'id'      => $postEditId,
                        ]);
                        if ($stmt->rowCount() === 0) {
                            $errors['general'] = 'Запись не найдена или не была изменена.';
                        } else {
                            $successMessage = 'Запись #' . $postEditId . ' обновлена.';
                        }
                    } else {
                        $stmt = $pdo->prepare(
                            "INSERT INTO books (title, content, created_at, year) VALUES (:title, :content, :created_at, :year)"
                        );
                        $stmt->execute([
                            'title'      => $title,
                            'content'    => $content,
                            'created_at' => date('Y-m-d'),
                            'year'       => $yearInt,
                        ]);
                        $successMessage = 'Запись добавлена.';
                    }

                    header('Location: admin.php', true, 303);
                    exit;

                } catch (PDOException $e) {
                    $errors['general'] = 'Ошибка сохранения: ' . $e->getMessage();
                }
            }
        }
    }
}

// ============================================================
// 3. Чтение данных из БД
// ============================================================
$stmt = $pdo->query("SELECT id, title, content, created_at, year FROM books ORDER BY id");
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($courses as &$c) {
    $c['id']   = (int)$c['id'];
    $c['year'] = (int)$c['year'];
}
unset($c);

if ($editId > 0 && $old['title'] === '') {
    foreach ($courses as $c) {
        if ($c['id'] === $editId) {
            $old = ['title' => $c['title'], 'content' => $c['content'], 'year' => (string)$c['year']];
            break;
        }
    }
    if ($old['title'] === '') $editId = 0;
}

$siteTitle   = 'Новый навык';
$pageTitle   = $editId > 0 ? 'Редактирование записии #' . $editId : 'Управление записями';
$currentPage = 'admin';
include 'includes/header.php';
?>

<h1><?= $editId > 0 ? 'Редактирование записии #' . $editId : 'Управление записями' ?></h1>
<p style="color:#6c7d8a">Вы вошли как <strong>admin</strong> (проверка роли из БД).</p>

<?php if (!empty($errors['general'])): ?>
    <p class="notice" style="border-left-color:#c0392b;background:#fdf0f0">
        <?= htmlspecialchars($errors['general']) ?>
    </p>
<?php endif; ?>

<?php if ($successMessage): ?>
    <p class="notice" style="border-left-color:#27ae60;background:#f0fdf4">
        <?= htmlspecialchars($successMessage) ?>
    </p>
<?php endif; ?>

<form class="form" method="post" action="admin.php">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
    <input type="hidden" name="action" value="<?= $editId > 0 ? 'update' : 'create' ?>">
    <input type="hidden" name="edit_id" value="<?= $editId > 0 ? $editId : '' ?>">

    <label>Название
        <input type="text" name="title" value="<?= htmlspecialchars($old['title']) ?>" required>
        <?php if (!empty($errors['title'])): ?>
            <small style="color:#c0392b"><?= htmlspecialchars($errors['title']) ?></small>
        <?php endif; ?>
    </label>

    <label>Описание
        <textarea name="content" required><?= htmlspecialchars($old['content']) ?></textarea>
        <?php if (!empty($errors['content'])): ?>
            <small style="color:#c0392b"><?= htmlspecialchars($errors['content']) ?></small>
        <?php endif; ?>
    </label>

    <label>Год издания
        <input type="number" name="year" min="1900" max="2026"
               value="<?= htmlspecialchars($old['year']) ?>" required>
        <?php if (!empty($errors['year'])): ?>
            <small style="color:#c0392b"><?= htmlspecialchars($errors['year']) ?></small>
        <?php endif; ?>
    </label>

    <button type="submit"><?= $editId > 0 ? 'Сохранить изменения' : 'Добавить запись' ?></button>
    <?php if ($editId > 0): ?>
        <a href="admin.php" class="button" style="background:#6c7d8a">Отмена</a>
    <?php endif; ?>
</form>

<h2>Записии (<?= count($courses) ?>)</h2>
<div class="table-wrap">
    <table>
        <thead><tr><th>ID</th><th>Название</th><th>Год</th><th>Действия</th></tr></thead>
        <tbody>
            <?php foreach ($courses as $course): ?>
            <tr>
                <td><?= (int)$course['id'] ?></td>
                <td><?= htmlspecialchars($course['title']) ?></td>
                <td><?= (int)$course['year'] ?></td>
                <td>
                    <a href="admin.php?edit=<?= (int)$course['id'] ?>">Редактировать</a>
                    <form method="post" action="admin.php" style="display:inline"
                          onsubmit="return confirm('Точно удалить «<?= htmlspecialchars($course['title']) ?>»?');">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int)$course['id'] ?>">
                        <button type="submit" style="background:#c0392b;padding:4px 10px;font-size:14px">Удалить</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<p class="notice">Учебный макет. <a href="README.html">Инструкция</a>.</p>

<?php include 'includes/footer.php'; ?>