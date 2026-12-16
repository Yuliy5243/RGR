/**
 * catalog.js — ЛР 5: DOM и события
 *
 * Основная часть:
 *   - Счётчик видимых карточек
 *   - Кнопка показа/скрытия кратких описаний у ВСЕХ карточек
 *
 * Самостоятельная часть:
 *   - Клик по карточке скрывает/показывает описание ТОЛЬКО у неё
 *   - Клик по ссылкам внутри карточки не перехватывается
 *   - Поддержка клавиатуры (Enter/Space)
 *
 * Все динамические тексты — через textContent (защита от XSS).
 */

(function () {
    'use strict';

    // ============================================================
    // СОСТОЯНИЕ
    // ============================================================
    let descriptionsVisible = true; // глобальное состояние (для кнопки)

    // ============================================================
    // ЭЛЕМЕНТЫ
    // ============================================================
    const counterEl = document.getElementById('card-counter');
    const toggleBtn = document.getElementById('toggle-descriptions');
    const cards     = document.querySelectorAll('.card');

    if (!counterEl || !toggleBtn || cards.length === 0) {
        console.warn('catalog.js: не найдены нужные элементы на странице');
        return;
    }

    // ============================================================
    // ПОДПИСИ КНОПКИ (самостоятельный выбор)
    // ============================================================
    const LABEL_SHOW = 'Показать описания';
    const LABEL_HIDE = 'Скрыть описания';

    // ============================================================
    // СЧЁТЧИК ВИДИМЫХ КАРТОЧЕК
    // ============================================================
    function updateCounter() {
        let visible = 0;
        cards.forEach(function (card) {
            // Считаем карточку видимой, если она сама не скрыта через display:none
            const style = window.getComputedStyle(card);
            if (style.display !== 'none') {
                visible++;
            }
        });
        // textContent — безопасно, даже если бы значение пришло извне
        counterEl.textContent = 'Видимо карточек: ' + visible;
    }

    // ============================================================
    // ГЛОБАЛЬНЫЙ TOGGLE (кнопка — все карточки сразу)
    // ============================================================
    function toggleAllDescriptions() {
        descriptionsVisible = !descriptionsVisible;

        cards.forEach(function (card) {
            const desc = card.querySelector('.card-desc');
            if (!desc) return;

            if (descriptionsVisible) {
                desc.style.display = '';
                desc.removeAttribute('hidden');
            } else {
                desc.style.display = 'none';
                desc.setAttribute('hidden', '');
            }
        });

        // Подпись кнопки — через textContent (не innerHTML!)
        toggleBtn.textContent = descriptionsVisible ? LABEL_HIDE : LABEL_SHOW;
        toggleBtn.setAttribute('aria-pressed', String(descriptionsVisible));
    }

    // ============================================================
    // САМОСТОЯТЕЛЬНАЯ ЧАСТЬ: toggle описания по клику на карточку
    // ============================================================
    function toggleSingleDescription(card) {
        const desc = card.querySelector('.card-desc');
        if (!desc) return;

        // Определяем текущее состояние по inline-стилю
        const isHidden = (desc.style.display === 'none');

        if (isHidden) {
            desc.style.display = '';
            desc.removeAttribute('hidden');
            card.setAttribute('aria-expanded', 'true');
        } else {
            desc.style.display = 'none';
            desc.setAttribute('hidden', '');
            card.setAttribute('aria-expanded', 'false');
        }

        // Счётчик не меняем: карточка остаётся видимой, скрыто только описание
    }

    function handleCardClick(event) {
        // Игнорируем клики по интерактивным элементам внутри карточки:
        // ссылкам (заголовок, "Подробнее"), кнопкам, инпутам
        if (event.target.closest('a') ||
            event.target.closest('button') ||
            event.target.closest('input') ||
            event.target.closest('select') ||
            event.target.closest('textarea')) {
            return;
        }

        toggleSingleDescription(event.currentTarget);
    }

    function handleCardKeydown(event) {
        // Enter или Space — имитируем клик
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            event.currentTarget.click();
        }
    }

    // ============================================================
    // ИНИЦИАЛИЗАЦИЯ
    // ============================================================
    updateCounter();
    toggleBtn.textContent = LABEL_HIDE;
    toggleBtn.setAttribute('aria-pressed', 'true');

    // ============================================================
    // ОБРАБОТЧИКИ
    // ============================================================
    // Глобальная кнопка
    toggleBtn.addEventListener('click', toggleAllDescriptions);

    // Клик по каждой карточке (самостоятельная часть)
    cards.forEach(function (card) {
        card.addEventListener('click', handleCardClick);
        card.addEventListener('keydown', handleCardKeydown);

        // Доступность: карточка фокусируема, имеет роль кнопки
        card.style.cursor = 'pointer';
        card.setAttribute('tabindex', '0');
        card.setAttribute('role', 'button');
        card.setAttribute('aria-expanded', 'true');
        card.setAttribute('aria-label', 'Карточка: ' + (card.querySelector('h2')?.textContent || ''));
    });

    // Пересчёт при изменении размера окна (на случай CSS-скрытия)
    window.addEventListener('resize', updateCounter);

    // Экспорт для возможного использования извне (например, при фильтрации)
    window.catalogUpdateCounter = updateCounter;
})();