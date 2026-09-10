-- phpMyAdmin SQL Dump
-- version 5.1.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jan 16, 2026 at 10:56 PM
-- Server version: 10.4.21-MariaDB
-- PHP Version: 8.0.11

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `kimrah`
--

-- --------------------------------------------------------

--
-- Table structure for table `tbl_lives`
--

CREATE TABLE `tbl_lives` (
  `live_id` int(11) NOT NULL,
  `seller_id` int(11) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `status` enum('scheduled','live','ended') DEFAULT 'scheduled',
  `started_at` datetime DEFAULT NULL,
  `ended_at` datetime DEFAULT NULL,
  `viewers` int(11) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Dumping data for table `tbl_lives`
--

INSERT INTO `tbl_lives` (`live_id`, `seller_id`, `title`, `status`, `started_at`, `ended_at`, `viewers`, `created_at`) VALUES
(1, 1, 'Live test KIMRAH', 'live', '2026-01-16 20:25:20', NULL, 0, '2026-01-16 20:25:20'),
(2, 1, 'Live 1', 'live', '2026-01-16 20:40:12', NULL, 0, '2026-01-16 20:40:12'),
(3, 1, 'Live 2', 'live', '2026-01-16 20:40:12', NULL, 0, '2026-01-16 20:40:12'),
(4, 1, 'Live 3', 'live', '2026-01-16 20:40:12', NULL, 0, '2026-01-16 20:40:12'),
(10, 0, 'Live T-Shirt', 'live', '2026-01-16 22:12:40', NULL, 0, '2026-01-16 22:12:40'),
(11, 0, 'Live Chaussures', 'live', '2026-01-16 22:12:40', NULL, 0, '2026-01-16 22:12:40'),
(12, 0, 'Live Accessoires', 'live', '2026-01-16 22:12:40', NULL, 0, '2026-01-16 22:12:40');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `tbl_lives`
--
ALTER TABLE `tbl_lives`
  ADD PRIMARY KEY (`live_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `tbl_lives`
--
ALTER TABLE `tbl_lives`
  MODIFY `live_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
