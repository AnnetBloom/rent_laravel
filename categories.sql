-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: rent_laravel-mysql
-- Generation Time: Jul 15, 2026 at 12:32 PM
-- Server version: 8.0.46
-- PHP Version: 8.3.32

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `laravel_rent`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `_lft` int UNSIGNED NOT NULL DEFAULT '0',
  `_rgt` int UNSIGNED NOT NULL DEFAULT '0',
  `parent_id` int UNSIGNED DEFAULT NULL,
  `depth` smallint NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `slug`, `_lft`, `_rgt`, `parent_id`, `depth`, `created_at`, `updated_at`) VALUES
(1, 'Электроника', 'elektronika', 1, 20, NULL, 0, '2026-07-15 11:58:47', '2026-07-15 11:58:47'),
(3, 'Одежда', 'odezda', 21, 22, NULL, 0, '2026-07-15 12:01:04', '2026-07-15 12:01:04'),
(4, 'Обувь', 'obuv', 23, 24, NULL, 0, '2026-07-15 12:01:16', '2026-07-15 12:01:16'),
(5, 'Аксессуары', 'aksessuary', 25, 26, NULL, 0, '2026-07-15 12:01:30', '2026-07-15 12:01:30'),
(6, 'Красота и уход', 'krasota-i-uxod', 27, 28, NULL, 0, '2026-07-15 12:02:45', '2026-07-15 12:02:45'),
(8, 'Товары для дома', 'tovary-dlia-doma', 29, 30, NULL, 0, '2026-07-15 12:03:21', '2026-07-15 12:03:21'),
(9, 'Бытовая техника', 'bytovaia-texnika', 31, 32, NULL, 0, '2026-07-15 12:03:36', '2026-07-15 12:03:36'),
(11, 'Мебель', 'mebel', 33, 42, NULL, 0, '2026-07-15 12:14:55', '2026-07-15 12:17:50'),
(12, 'Столы и стулья', 'stoly-i-stulia', 34, 35, 11, 1, '2026-07-15 12:15:22', '2026-07-15 12:15:40'),
(13, 'Мебель для кухни', 'miagkaia-mebel', 36, 37, 11, 1, '2026-07-15 12:16:10', '2026-07-15 12:16:19'),
(14, 'Офисная мебель', 'ofisnaia-mebel', 40, 41, 11, 1, '2026-07-15 12:17:11', '2026-07-15 12:17:50'),
(15, 'Мебель для хранения', 'mebel-dlia-xraneniia', 38, 39, 11, 1, '2026-07-15 12:17:36', '2026-07-15 12:17:36'),
(16, 'Смартфоны и телефоны', 'smartfony-i-telefony', 6, 11, 1, 1, '2026-07-15 12:18:18', '2026-07-15 12:19:09'),
(17, 'Компьютерная техника', 'kompiuternaia-texnika', 2, 5, 1, 1, '2026-07-15 12:18:44', '2026-07-15 12:18:44'),
(18, 'Наушники и аудиотехника', 'nausniki-i-audiotexnika', 12, 13, 1, 1, '2026-07-15 12:19:47', '2026-07-15 12:19:47'),
(19, 'Ноутбуки, планшеты', 'noutbuki-plansety', 14, 19, 1, 1, '2026-07-15 12:20:27', '2026-07-15 12:20:27'),
(20, 'Ноутбуки', 'noutbuki', 15, 16, 19, 2, '2026-07-15 12:21:22', '2026-07-15 12:21:22'),
(21, 'Планшеты и электронные книги', 'plansety-i-elektronnye-knigi', 17, 18, 19, 2, '2026-07-15 12:21:45', '2026-07-15 12:21:56'),
(22, 'Смартфоны', 'smartfony', 7, 8, 16, 2, '2026-07-15 12:22:37', '2026-07-15 12:22:37'),
(23, 'Компьютерная переферия', 'kompiuternaia-pereferiia', 3, 4, 17, 2, '2026-07-15 12:25:16', '2026-07-15 12:25:16'),
(24, 'Кнопочные телефоны', 'knopocnye-telefony', 9, 10, 16, 2, '2026-07-15 12:32:10', '2026-07-15 12:32:10');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `categories_slug_unique` (`slug`),
  ADD KEY `categories_parent_id__lft_index` (`parent_id`,`_lft`),
  ADD KEY `categories__lft__rgt_index` (`_lft`,`_rgt`),
  ADD KEY `categories__rgt_index` (`_rgt`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
