-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: kimrah
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `tbl_messages`
--

DROP TABLE IF EXISTS `tbl_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_messages` (
  `msg_id` int(11) NOT NULL AUTO_INCREMENT,
  `conv_id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `vus` tinyint(1) DEFAULT 0,
  `lu` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `media` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`media`)),
  `deleted_for` text DEFAULT NULL,
  PRIMARY KEY (`msg_id`),
  KEY `idx_perf_msg_receiver` (`receiver_id`,`vus`),
  KEY `idx_perf_msg_conv` (`conv_id`)
) ENGINE=InnoDB AUTO_INCREMENT=123 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tbl_messages`
--

LOCK TABLES `tbl_messages` WRITE;
/*!40000 ALTER TABLE `tbl_messages` DISABLE KEYS */;
INSERT INTO `tbl_messages` VALUES (1,259,1,72,'Po',1,1,'2026-06-10 11:58:49',NULL,NULL),(2,259,1,72,'Ygvbbj',1,1,'2026-06-10 11:59:09',NULL,NULL),(3,259,1,72,'Qupoi',1,1,'2026-06-10 11:59:24',NULL,NULL),(4,259,72,1,'Ccc',1,0,'2026-06-10 11:59:43',NULL,NULL),(5,259,72,1,'Oui oui',1,0,'2026-06-10 11:59:55',NULL,NULL),(6,259,1,72,'Tu dis quoi',1,1,'2026-06-10 12:00:37',NULL,NULL),(7,259,72,1,'Rien du tout',1,0,'2026-06-10 12:00:53',NULL,NULL),(8,259,1,72,'????????????',1,1,'2026-06-10 12:01:36',NULL,NULL),(9,259,72,1,'Quoi',1,0,'2026-06-10 12:03:00',NULL,NULL),(10,259,1,72,'Rien',1,1,'2026-06-10 12:03:16',NULL,NULL),(11,259,72,1,'T\'es ou',1,0,'2026-06-10 12:03:48',NULL,NULL),(12,259,72,1,'Ccc',1,0,'2026-06-10 12:10:40',NULL,NULL),(13,259,72,1,'Chcc',1,0,'2026-06-10 12:38:39',NULL,NULL),(14,259,1,72,'Xxc',1,1,'2026-06-10 13:38:40',NULL,NULL),(15,259,1,72,'Uhun',1,1,'2026-06-10 13:38:45',NULL,NULL),(16,259,72,1,'Cc',0,0,'2026-06-10 13:42:32',NULL,NULL),(17,278,11,8,'Vh',0,0,'2026-06-10 13:54:22',NULL,NULL),(18,278,11,8,'Vhhhh',0,0,'2026-06-10 13:54:28',NULL,NULL),(19,278,11,8,'Hbhvhhhh',0,0,'2026-06-10 13:54:33',NULL,NULL),(20,259,11,72,'Hhhvh',1,1,'2026-06-10 13:54:56',NULL,NULL),(21,259,11,72,'Hhhhh',1,1,'2026-06-10 13:55:00',NULL,NULL),(22,279,1,11,'Ccc',1,1,'2026-06-11 10:24:45',NULL,NULL),(23,279,11,1,'[[auto_reply]]\nVvv',1,1,'2026-06-11 10:24:45',NULL,NULL),(24,279,1,11,'',1,1,'2026-06-11 10:25:50','[\"uploads/chat/chat_1781173550_530158db.jpg\"]',NULL),(25,279,1,11,'Ddff',1,1,'2026-06-11 10:26:00',NULL,NULL),(26,279,11,1,'Cccvvvv',1,1,'2026-06-11 10:27:06',NULL,NULL),(27,279,11,1,'Cc',1,1,'2026-06-11 11:08:54',NULL,NULL),(28,279,11,1,'',1,1,'2026-06-11 11:09:08','[\"uploads/chat/chat_1781176147_1e8d7332.jpg\",\"uploads/chat/chat_1781176147_f01fd83b.jpg\",\"uploads/chat/chat_1781176147_0f160fbc.jpg\",\"uploads/chat/chat_1781176147_7d2c5777.jpg\"]',NULL),(29,279,1,11,'Cc',1,1,'2026-06-11 11:11:56',NULL,NULL),(30,279,1,11,'Bnvn',1,1,'2026-06-11 11:12:08',NULL,NULL),(31,279,1,11,'Kvjf',1,1,'2026-06-11 11:12:14',NULL,NULL),(32,279,1,11,'Kgjfh',1,1,'2026-06-11 11:12:17',NULL,NULL),(33,279,11,1,'Gich',1,1,'2026-06-11 11:12:22',NULL,NULL),(34,279,11,1,'Vlcuh',1,1,'2026-06-11 11:12:28',NULL,NULL),(35,279,11,1,'V',1,1,'2026-06-11 12:39:55',NULL,NULL),(36,279,1,11,'Cvv',1,1,'2026-06-11 12:41:44',NULL,NULL),(37,279,1,11,'Kl\'k',1,1,'2026-06-11 12:41:50',NULL,NULL),(38,279,1,11,'Jknjj',1,1,'2026-06-11 12:41:55',NULL,NULL),(39,279,1,11,'Nkbj',1,1,'2026-06-11 12:42:14',NULL,NULL),(40,279,1,11,'Oui',1,1,'2026-06-11 12:42:21',NULL,NULL),(41,279,1,11,'T\'es ou',1,1,'2026-06-11 12:42:31',NULL,NULL),(42,279,11,1,'',1,1,'2026-06-11 12:42:53','[\"uploads/chat/chat_1781181773_3c8d26fa.png\"]',NULL),(43,279,1,11,'C\'est le client',1,1,'2026-06-11 12:43:57',NULL,NULL),(44,279,11,1,'C\'est fournisseurs',1,1,'2026-06-11 12:44:10',NULL,NULL),(45,279,11,1,'',1,1,'2026-06-11 12:48:24','[\"uploads/chat/chat_1781182104_207a5308.mp4\"]',NULL),(46,279,11,1,'Ygh',1,1,'2026-06-11 12:50:01',NULL,NULL),(47,265,11,18,'Hhy',0,0,'2026-06-11 12:50:19',NULL,NULL),(48,279,11,1,'Cc',1,1,'2026-06-11 23:46:05',NULL,NULL),(49,279,11,1,'',1,1,'2026-06-11 23:46:37','[\"uploads/chat/chat_1781221597_a1d5ad0a.jpg\"]',NULL),(50,279,1,11,'Fu',1,1,'2026-06-11 23:46:49',NULL,NULL),(51,256,72,38,'Hhh',0,0,'2026-06-12 08:54:07',NULL,NULL),(52,259,72,1,'Hhh',0,0,'2026-06-12 08:54:07',NULL,NULL),(53,259,1,72,'Gygghhyuu',1,1,'2026-06-12 10:08:00',NULL,NULL),(54,259,1,72,'Yhgg',1,1,'2026-06-12 10:08:12',NULL,NULL),(55,255,72,1,'Cc',0,0,'2026-06-12 14:18:02',NULL,NULL),(56,255,72,1,'Uvuvjj',0,0,'2026-06-12 14:34:32',NULL,NULL),(57,280,7,72,'Uhijhjj',1,1,'2026-06-12 15:49:45',NULL,NULL),(58,280,7,72,'Knjnj',1,1,'2026-06-12 15:49:55',NULL,NULL),(59,280,7,72,'',1,1,'2026-06-12 15:50:17','[\"uploads/chat/chat_1781279417_dc363b13.jpg\",\"uploads/chat/chat_1781279417_13ceda28.jpg\"]',NULL),(60,280,7,72,'Cc',1,1,'2026-06-12 19:09:31',NULL,NULL),(61,280,7,72,'Tes la',1,1,'2026-06-12 19:09:38',NULL,NULL),(62,280,72,7,'Oui',1,1,'2026-06-12 19:09:48',NULL,NULL),(63,280,72,7,'C\'est pas',1,1,'2026-06-12 19:10:08',NULL,NULL),(64,280,7,72,'',1,1,'2026-06-12 19:12:36','[\"uploads/chat/chat_1781291556_566bd9dd.jpg\"]',NULL),(65,280,72,7,'',1,1,'2026-06-12 19:12:46','[\"uploads/chat/chat_1781291566_d8d342bf.jpg\"]',NULL),(66,280,72,7,'Salut',1,1,'2026-06-12 20:00:43',NULL,NULL),(67,255,72,1,'Cc',0,0,'2026-06-12 21:25:39',NULL,NULL),(68,255,72,1,'Salut',0,0,'2026-06-12 22:39:29',NULL,NULL),(69,281,75,76,'Salut',1,1,'2026-06-13 17:51:24',NULL,NULL),(70,281,76,75,'Cc',1,1,'2026-06-13 17:52:15',NULL,NULL),(71,281,76,75,'C\'est comment pour le produit',1,1,'2026-06-13 17:52:40',NULL,NULL),(72,281,76,75,'Vkh',1,1,'2026-06-13 17:52:44',NULL,NULL),(73,281,76,75,'Ufjg',1,1,'2026-06-13 17:52:48',NULL,NULL),(74,281,75,76,'Jgjh',1,1,'2026-06-13 17:52:52',NULL,NULL),(75,281,76,75,'',1,1,'2026-06-13 17:53:29','[\"uploads/chat/chat_1781373209_16d61abb.jpg\"]',NULL),(76,281,76,75,'',1,1,'2026-06-13 17:53:47','[\"uploads/chat/chat_1781373227_8b8fc3d9.mp4\"]',NULL),(77,281,76,75,'C\'est quoi la mour',1,1,'2026-06-13 17:54:18','[\"uploads/chat/chat_1781373258_25bb7843.mp4\",\"uploads/chat/chat_1781373258_9953dab4.mp4\"]',NULL),(78,282,76,11,'Tt',1,1,'2026-06-15 10:20:13',NULL,NULL),(79,282,11,76,'[[auto_reply]]\nVvv',1,1,'2026-06-15 10:20:13',NULL,NULL),(80,282,76,11,'Jh',1,1,'2026-06-15 10:20:17',NULL,NULL),(81,282,76,11,'Hub',1,1,'2026-06-15 10:20:20',NULL,NULL),(82,281,76,75,'',0,0,'2026-06-16 09:51:15','[\"uploads/chat/chat_1781603475_1608c89f.jpg\"]',NULL),(83,281,76,75,'In',0,0,'2026-06-16 09:51:18',NULL,NULL),(84,280,7,72,'Salut',1,1,'2026-06-23 16:11:01',NULL,NULL),(85,280,7,72,'Cc',1,1,'2026-06-23 16:12:02',NULL,NULL),(86,283,73,77,'Cc',0,0,'2026-07-08 12:02:48',NULL,NULL),(87,284,73,76,'Salut',0,0,'2026-08-10 17:03:00',NULL,NULL),(88,284,76,73,'[[auto_reply]]\nRéduction',1,1,'2026-08-10 17:03:00',NULL,NULL),(89,284,73,76,'Oui',0,0,'2026-08-10 17:03:14',NULL,NULL),(90,284,73,76,'Quoique',0,0,'2026-08-10 17:03:20',NULL,NULL),(91,284,73,76,'',0,0,'2026-08-10 17:03:39','[\"uploads/chat/chat_1786381419_a96f3e58.jpg\"]',NULL),(92,284,73,76,'',0,0,'2026-08-10 17:04:30','[\"uploads/chat/chat_1786381470_6c62656e.mp4\"]',NULL),(93,285,73,1,'Salut',0,0,'2026-08-10 17:05:14',NULL,NULL),(94,285,73,1,'Oui',0,0,'2026-08-10 17:05:20',NULL,NULL),(95,285,73,1,'Qq',0,0,'2026-08-10 17:05:25',NULL,NULL),(96,285,73,1,'Salut',0,0,'2026-08-10 17:17:23',NULL,NULL),(97,286,73,11,'Salut',1,1,'2026-10-04 13:14:23',NULL,NULL),(98,286,11,73,'[[auto_reply]]\nVvv',1,1,'2026-10-04 13:14:23',NULL,NULL),(99,286,73,11,'Cc',1,1,'2026-10-04 13:14:29',NULL,NULL),(100,280,7,72,'G\'gjry',0,0,'2026-10-07 00:20:48',NULL,NULL),(101,286,11,73,'Salut',0,0,'2026-10-15 12:03:25',NULL,NULL),(102,286,11,73,'Cc',0,0,'2026-10-15 12:03:27',NULL,NULL),(103,286,11,73,'Fgg',0,0,'2026-10-15 12:03:45',NULL,NULL),(104,286,11,73,'Oui',0,0,'2026-10-15 12:03:50',NULL,NULL),(105,268,5,11,'Salut',1,1,'2026-10-15 12:06:15',NULL,NULL),(106,268,11,5,'[[auto_reply]]\nVvv',1,1,'2026-10-15 12:06:15',NULL,NULL),(107,268,5,11,'Cc',1,1,'2026-10-15 12:06:24',NULL,NULL),(108,268,5,11,'Cc',1,1,'2026-10-15 12:06:28',NULL,NULL),(109,268,5,11,'Oui',1,1,'2026-10-15 12:06:31',NULL,NULL),(110,268,5,11,'Tu vas bien',1,1,'2026-10-15 12:06:39',NULL,NULL),(111,268,11,5,'Oui',1,1,'2026-10-15 12:06:52',NULL,NULL),(112,268,11,5,'Tu dis',1,1,'2026-10-15 12:07:04',NULL,NULL),(113,268,5,11,'Riebn',1,1,'2026-10-15 12:07:11',NULL,NULL),(114,268,11,5,'',1,1,'2026-10-15 12:07:36','[\"uploads/chat/chat_1792066056_126aea6c.jpg\",\"uploads/chat/chat_1792066056_91ceb33c.jpg\",\"uploads/chat/chat_1792066056_129229a9.jpg\"]',NULL),(115,268,5,11,'Merci',1,1,'2026-10-15 12:07:47',NULL,NULL),(116,268,11,5,'Quoi',1,1,'2026-10-15 12:07:59',NULL,NULL),(117,287,87,86,'Salut',1,1,'2026-10-15 23:58:41',NULL,NULL),(118,287,86,87,'Oui',1,1,'2026-10-15 23:59:33',NULL,NULL),(119,287,86,87,'Bientôt une arrivage reste connecter',1,1,'2026-10-16 10:58:16','[\"uploads/chat/chat_1792151896_b622cf15.mp4\"]',NULL),(120,287,87,86,'Oui?',0,0,'2026-10-16 11:59:40',NULL,NULL),(121,287,87,86,'?',0,0,'2026-10-16 11:59:47',NULL,NULL),(122,287,87,86,'?NP:{\"id\":276,\"n\":\"Body push-up satiné - Marron\",\"p\":\"17,99 USD\",\"i\":\"http://192.168.83.171/00/htdocs/EVANTO/KIMRAH/nouru_/app/src/uploads/product_photos/%40KaidWoman/product-featured-1792107860-ddbf4b061f6b95eb.jpg\",\"q\":1,\"v\":\"\"}?\nBonjour, je souhaite discuter du prix de ce produit.',0,0,'2026-10-17 09:21:44',NULL,NULL);
/*!40000 ALTER TABLE `tbl_messages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tbl_conversations`
--

DROP TABLE IF EXISTS `tbl_conversations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_conversations` (
  `conv_id` int(11) NOT NULL AUTO_INCREMENT,
  `cust_id` int(11) NOT NULL,
  `boutique_id` int(11) NOT NULL,
  `last_message` text DEFAULT NULL,
  `last_update` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('active','archived') DEFAULT 'active',
  `archived_by_cust` tinyint(1) NOT NULL DEFAULT 0,
  `archived_by_vendor` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`conv_id`),
  UNIQUE KEY `uniq_customer_boutique` (`cust_id`,`boutique_id`)
) ENGINE=InnoDB AUTO_INCREMENT=289 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tbl_conversations`
--

LOCK TABLES `tbl_conversations` WRITE;
/*!40000 ALTER TABLE `tbl_conversations` DISABLE KEYS */;
INSERT INTO `tbl_conversations` VALUES (255,1,62,'Salut','2026-06-12 22:39:29','active',0,0),(256,38,62,'Hhh','2026-06-12 08:54:07','active',0,1),(257,1,1,'Fu','2026-06-11 23:46:49','active',0,0),(258,18,1,'Hhy','2026-06-11 12:50:19','active',0,0),(259,72,1,'Hhhhh','2026-06-10 13:55:00','active',0,0),(260,8,1,'Hbhvhhhh','2026-06-10 13:54:33','active',0,0),(261,11,1,'Yfg','2026-05-24 21:21:18','active',0,0),(262,11,17,'Hvyu','2026-05-24 21:20:12','active',0,0),(263,11,11,'T','2026-05-24 21:19:51','active',0,0),(264,5,17,'Salut comment tu vas ?','2026-05-11 13:31:55','active',0,0),(265,18,11,'Aaz','2026-05-11 13:28:38','active',0,0),(266,1,17,'Salut','2026-05-11 12:46:59','active',0,0),(267,1,7,'Zh','2026-05-11 12:25:50','active',0,0),(268,5,1,'Quoi','2026-10-15 12:07:59','active',0,0),(269,18,17,'Fh','2026-04-22 20:11:02','active',0,0),(270,18,18,'Suite','2026-04-22 20:06:48','active',0,0),(271,1,18,'T','2026-04-22 19:03:14','active',0,0),(272,1,11,'salut','2026-01-05 14:04:39','active',0,0),(273,1,51,'[Fichier média]','2025-12-20 18:02:53','active',0,0),(274,51,18,'AZ','2025-11-29 14:05:28','active',0,0),(275,17,18,'18 GET BOUTIQUE','2025-11-29 14:03:17','active',0,0),(276,8,11,'f','2025-11-27 19:35:11','active',0,0),(277,51,11,'cccc','2025-11-07 17:31:59','active',0,0),(278,11,8,'ff','2025-11-06 12:03:36','active',0,0),(279,11,51,'h','2025-11-05 22:53:41','active',0,1),(280,7,62,'G\'gjry','2026-10-07 00:20:48','active',0,0),(281,75,63,'In','2026-06-16 09:51:18','active',0,0),(282,76,1,'Hub','2026-06-15 10:20:20','active',0,0),(283,73,64,'Cc','2026-07-08 12:02:48','active',0,0),(284,73,63,'Vidéo','2026-08-10 17:04:30','active',0,0),(285,73,51,'Salut','2026-08-10 17:17:23','active',0,0),(286,73,1,'Oui','2026-10-15 12:03:50','active',0,0),(287,87,66,'?NP:{\"id\":276,\"n\":\"Body push-up satiné - Marron\",\"p\":\"17,99 USD\",\"i\":\"http://192.168.83.171/00/htdocs/EVANTO/KIMRAH/nouru_/app/src/uploads/product_photos/%40KaidWoman/product-featured-1792107860-ddbf4b061f6b95eb.jpg\",\"q\":1,\"v\":\"\"}?\nBonjour, je souhaite discuter du prix de ce produit.','2026-10-17 09:21:44','active',0,0);
/*!40000 ALTER TABLE `tbl_conversations` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-10-17 12:18:46
