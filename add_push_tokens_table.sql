--
-- Table structure for table `push_tokens`
--
CREATE TABLE IF NOT EXISTS `push_tokens` (
  `user_id` INT NOT NULL,
  `token` VARCHAR(255) NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `token_UNIQUE` (`token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
