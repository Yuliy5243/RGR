<?php
$siteTitle   = 'Новый навык';
$pageTitle   = 'Курсы без перезагрузки';
$currentPage = 'catalog';
include 'includes/header.php';
?>

<h1>Курсы без перезагрузки</h1>

<!-- Панель состояния -->
<div id="status-bar" class="notice" style="display:none" aria-live="polite"></div>

<!-- Кнопка загрузки -->
<p>
    <button type="button" id="btn-load" class="button">Загрузить записи</button>
    <span id="loading-indicator" style="display:none;margin-left:12px;color:#506275">Загрузка…</span>
</p>

<!-- Список записей -->
<section id="books-list" aria-label="Список записей"></section>

<!-- Форма добавления -->
<h2>Добавить запись</h2>
<form id="add-form" class="form" novalidate>
    <label>Название
        <input type="text" name="title" required minlength="3" maxlength="120">
    </label>
    <label>Описание
        <textarea name="content" required minlength="20" maxlength="3000"></textarea>
    </label>
    <label>Год издания
        <input type="number" name="year" min="1900" max="2026" required>
    </label>
    <button type="submit" id="btn-add" class="button">Добавить</button>
</form>

<script>
(function () {
    'use strict';

    const API_URL = 'api-books.php';
    const listEl       = document.getElementById('books-list');
    const loadBtn      = document.getElementById('btn-load');
    const addForm      = document.getElementById('add-form');
    const addBtn       = document.getElementById('btn-add');
    const statusEl     = document.getElementById('status-bar');
    const loadingEl    = document.getElementById('loading-indicator');

    // --- Утилиты ---
    function showStatus(message, type) {
        statusEl.textContent = message;
        statusEl.style.display = 'block';
        statusEl.style.borderLeftColor = type === 'error' ? '#c0392b' : type === 'success' ? '#27ae60' : '#6c7d8a';
        statusEl.style.background = type === 'error' ? '#fdf0f0' : type === 'success' ? '#f0fdf4' : '#f4f6f8';
    }
    function hideStatus() { statusEl.style.display = 'none'; }

    function setLoading(on) {
        loadingEl.style.display = on ? 'inline' : 'none';
        loadBtn.disabled = on;
    }

    function escapeHtml(str) {
        // На случай если придёт неэкранированный текст
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    // --- Рендер одной карточки ---
    function renderBook(book) {
        const article = document.createElement('article');
        article.className = 'card';
        article.dataset.id = book.id;

        const tag = document.createElement('span');
        tag.className = 'tag';
        tag.textContent = book.year;

        const h2 = document.createElement('h2');
        h2.textContent = book.title;

        const meta = document.createElement('p');
        meta.className = 'meta';
        meta.textContent = book.created_at;

        const desc = document.createElement('p');
        desc.textContent = book.content;

        const delBtn = document.createElement('button');
        delBtn.type = 'button';
        delBtn.textContent = 'Удалить';
        delBtn.style.cssText = 'background:#c0392b;padding:6px 12px;margin-top:8px;font-size:14px';
        delBtn.addEventListener('click', () => deleteBook(book.id));

        article.append(tag, h2, meta, desc, delBtn);
        return article;
    }

    // --- Рендер списка ---
    function renderBooks(books) {
        listEl.innerHTML = '';
        if (books.length === 0) {
            const empty = document.createElement('p');
            empty.textContent = 'Список пуст. Добавьте первую запись.';
            empty.className = 'notice';
            listEl.appendChild(empty);
            return;
        }
        const grid = document.createElement('div');
        grid.className = 'grid';
        books.forEach(book => grid.appendChild(renderBook(book)));
        listEl.appendChild(grid);
    }

    // --- Загрузка ---
    async function loadBooks() {
        setLoading(true);
        hideStatus();
        try {
            const response = await fetch(API_URL);
            if (!response.ok) {
                const err = await response.json().catch(() => ({ message: 'HTTP ' + response.status }));
                throw new Error(err.message || 'Ошибка загрузки');
            }
            const books = await response.json();
            if (!Array.isArray(books)) throw new Error('Неверный формат ответа');
            renderBooks(books);
            showStatus('Загружено записей: ' + books.length, 'success');
        } catch (e) {
            showStatus('Ошибка сети или сервера: ' + e.message, 'error');
            listEl.innerHTML = '';
        } finally {
            setLoading(false);
        }
    }

    // --- Добавление ---
    async function addBook(e) {
        e.preventDefault();
        hideStatus();

        const formData = new FormData(addForm);
        const title   = formData.get('title').trim();
        const content = formData.get('content').trim();
        const year    = formData.get('year').trim();

        // Клиентская валидация (дублирует серверную)
        if (title.length < 3 || title.length > 120) {
            showStatus('Название: от 3 до 120 символов.', 'error');
            return;
        }
        if (content.length < 20 || content.length > 3000) {
            showStatus('Описание: от 20 до 3000 символов.', 'error');
            return;
        }
        const yearInt = parseInt(year, 10);
        if (isNaN(yearInt) || yearInt < 1900 || yearInt > 2026) {
            showStatus('Год: целое число от 1900 до 2026.', 'error');
            return;
        }

        addBtn.disabled = true;
        try {
            const response = await fetch(API_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ title, content, year: yearInt })
            });
            const data = await response.json();
            if (!response.ok) {
                throw new Error(data.message || 'Ошибка добавления');
            }
            // Добавляем в DOM без полной перезагрузки
            listEl.querySelector('.grid')?.appendChild(renderBook(data)) || renderBooks([data]);
            // Если был показан "Список пуст" — перерисовать
            if (listEl.querySelector('.notice')) renderBooks([data]);
            showStatus('Запись добавлена: ' + data.title, 'success');
            addForm.reset();
        } catch (e) {
            showStatus('Ошибка: ' + e.message, 'error');
        } finally {
            addBtn.disabled = false;
        }
    }

    // --- Удаление ---
    async function deleteBook(id) {
        if (!confirm('Удалить запись #' + id + '?')) return;
        hideStatus();
        try {
            const response = await fetch(API_URL + '?id=' + id, { method: 'DELETE' });
            const data = await response.json();
            if (!response.ok) {
                throw new Error(data.message || 'Ошибка удаления');
            }
            const card = listEl.querySelector('[data-id="' + id + '"]');
            if (card) card.remove();
            // Если список стал пуст — показать сообщение
            if (!listEl.querySelector('.card')) {
                listEl.innerHTML = '';
                const empty = document.createElement('p');
                empty.textContent = 'Список пуст. Добавьте первую запись.';
                empty.className = 'notice';
                listEl.appendChild(empty);
            }
            showStatus(data.message, 'success');
        } catch (e) {
            showStatus('Ошибка: ' + e.message, 'error');
        }
    }

    // --- Обработчики ---
    loadBtn.addEventListener('click', loadBooks);
    addForm.addEventListener('submit', addBook);
})();
</script>

<?php include 'includes/footer.php'; ?>