-- phpMyAdmin SQL Dump
-- version 5.1.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jan 16, 2026 at 10:57 PM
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
-- Table structure for table `tbl_live_products`
--

CREATE TABLE `tbl_live_products` (
  `id` int(11) NOT NULL,
  `live_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `price_live` decimal(10,2) DEFAULT NULL,
  `stock_live` int(11) DEFAULT NULL,
  `is_pinned` tinyint(4) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Dumping data for table `tbl_live_products`
--

INSERT INTO `tbl_live_products` (`id`, `live_id`, `product_id`, `price_live`, `stock_live`, `is_pinned`) VALUES
(1, 1, 1, '9.99', 50, 1),
(2, 1, 2, '14.99', 30, 0),
(3, 2, 3, '19.99', 20, 1),
(4, 2, 4, '24.99', 15, 0),
(5, 3, 5, '29.99', 40, 1),
(6, 1, 1, '9.99', 50, 1),
(7, 1, 83, '9.99', 50, 1),
(8, 10, 83, '9.99', 50, 1),
(9, 10, 84, '19.99', 30, 0),
(10, 11, 85, '49.99', 20, 1),
(11, 11, 83, '9.99', 50, 0),
(12, 12, 84, '19.99', 25, 1);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `tbl_live_products`
--
ALTER TABLE `tbl_live_products`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `tbl_live_products`
--
ALTER TABLE `tbl_live_products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
