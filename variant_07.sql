-- phpMyAdmin SQL Dump
-- version 5.0.4
-- https://www.phpmyadmin.net/
--
-- Хост: 127.0.0.1:3306
-- Время создания: Дек 16 2026 г., 23:37
-- Версия сервера: 8.0.19
-- Версия PHP: 8.0.1

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- База данных: `variant_07`
--

-- --------------------------------------------------------

--
-- Структура таблицы `books`
--

CREATE TABLE `books` (
  `id` int UNSIGNED NOT NULL,
  `title` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` date NOT NULL,
  `year` smallint UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `books`
--

INSERT INTO `books` (`id`, `title`, `content`, `created_at`, `year`) VALUES
(1, 'Введение в алгоритмы', 'Базовые структуры данных и методы сортировки. Примеры на псевдокоде.', '2024-03-15', 2024),
(2, 'Основы баз данных', 'Реляционная модель, SQL, нормализация. Практические задачи.', '2023-11-20', 2023),
(3, 'Программирование на Python', 'Синтаксис, функции, классы. Работа с файлами и модулями.', '2025-01-10', 2026),
(4, 'Веб-разработка', 'HTML, CSS, JavaScript. Создание адаптивных страниц.', '2024-06-01', 2024),
(5, 'Машинное обучение', 'Регрессия, классификация, кластеризация. Библиотека scikit-learn.', '2024-06-01', 2024),
(6, 'Компьютерные сети', 'Модель OSI, протоколы TCP/IP, маршрутизация.', '2022-09-15', 2022),
(7, 'Операционные системы', 'Процессы, потоки, файловые системы. Linux и Windows.', '2021-04-20', 2021),
(8, 'Книга \"Тест\" с кавычками', 'Проверка экранирования: \"двойные\" и \'одинарные\' кавычки.', '2026-12-01', 2026),
(9, 'Жирный и курсив (тест тегов)', 'Текст для проверки экранирования: <script> и <a href=\"#\">ссылка</a>.', '2020-07-10', 2020),
(10, 'Статистика и анализ данных', 'Описательная статистика, гипотезы, визуализация.', '2019-02-28', 2019),
(11, 'Искусственный интеллект', 'Поиск, логика, нейронные сети. Современные подходы.', '2023-11-20', 2023),
(12, 'Криптография', 'Шифры, хеши, цифровые подписи. История и практика.', '1998-05-15', 1998);

-- --------------------------------------------------------

--
-- Структура таблицы `contacts`
--

CREATE TABLE `contacts` (
  `id` int UNSIGNED NOT NULL,
  `role` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `contacts`
--

INSERT INTO `contacts` (`id`, `role`, `value`) VALUES
(1, 'Команда проекта', 'team@example.test'),
(2, 'Адрес', 'Учебный корпус, кабинет 205');

-- --------------------------------------------------------

--
-- Структура таблицы `users`
--

CREATE TABLE `users` (
  `id` int UNSIGNED NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'user',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `role`, `created_at`) VALUES
(1, 'Юлий', 'polykov_056@mail.ru', '$2y$10$ibUBmRLfh4mk1PSDdL5xTeS4ck/VTuZz6nr/IO4weHczZKswHfSKu', 'user', '2026-12-17 00:55:11'),
(5, 'Администратор', 'admin@example.test', '$2y$10$OnpYDSVNN4hTKh4OjfGlPeQYvwYyKJopQA1i1cVb4tWdv5u3wL8py', 'admin', '2026-12-17 01:23:28');

--
-- Индексы сохранённых таблиц
--

--
-- Индексы таблицы `books`
--
ALTER TABLE `books`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `contacts`
--
ALTER TABLE `contacts`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_email` (`email`);

--
-- AUTO_INCREMENT для сохранённых таблиц
--

--
-- AUTO_INCREMENT для таблицы `books`
--
ALTER TABLE `books`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT для таблицы `contacts`
--
ALTER TABLE `contacts`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT для таблицы `users`
--
ALTER TABLE `users`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
