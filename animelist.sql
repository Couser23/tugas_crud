-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Nov 21, 2025 at 08:39 AM
-- Server version: 8.4.3
-- PHP Version: 8.4.14

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `animelist`
--

-- --------------------------------------------------------

--
-- Table structure for table `anime`
--

CREATE TABLE `anime` (
  `id` int NOT NULL,
  `title` varchar(255) NOT NULL,
  `studio` varchar(255) NOT NULL,
  `release_year` int NOT NULL,
  `genre` varchar(255) NOT NULL,
  `episodes_total` int NOT NULL,
  `deskripsi` varchar(2500) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `cover` varchar(500) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `anime`
--

INSERT INTO `anime` (`id`, `title`, `studio`, `release_year`, `genre`, `episodes_total`, `deskripsi`, `cover`, `created_at`) VALUES
(1, 'Violet Evergarden', 'Monsta', 2019, 'Fantasy', 13, 'Menceritakan tentang...', '1763650024_55f38e6872d1.png', '2025-11-20 14:47:04'),
(4, 'Naruto Shippuden', 'TV Tokyo', 2000, 'Action, Fantasy', 500, 'Seorang ninja muda yang berisik, hiperaktif, dan ambisius', '1763713388_ab0755585f2e.jpg', '2025-11-21 08:23:08'),
(5, 'Tokyo Revenger', 'Mappa', 2020, 'Action', 50, 'Menceritakan tentang geng jalanan', '1763714076_3df4020961d8.png', '2025-11-21 08:34:36');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `anime`
--
ALTER TABLE `anime`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `anime`
--
ALTER TABLE `anime`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
