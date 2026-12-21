/*M!999999\- enable the sandbox mode */ 
-- MariaDB dump 10.19  Distrib 10.11.14-MariaDB, for debian-linux-gnu (x86_64)
--
-- Host: localhost    Database: fixture
-- ------------------------------------------------------
-- Server version	10.11.14-MariaDB-0ubuntu0.24.04.1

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
-- Table structure for table `balances`
--

DROP TABLE IF EXISTS `balances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `balances` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`data`)),
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `balances`
--

LOCK TABLES `balances` WRITE;
/*!40000 ALTER TABLE `balances` DISABLE KEYS */;
INSERT INTO `balances` VALUES
(1,'{\"1\":700000,\"2\":0}','2026-12-16 11:03:36','2026-12-16 11:03:36');
/*!40000 ALTER TABLE `balances` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `currencies`
--

DROP TABLE IF EXISTS `currencies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `currencies` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `symbol` varchar(255) DEFAULT NULL,
  `type` enum('up','down') NOT NULL,
  `rate` float NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_by` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `currencies_name_unique` (`name`)
) ENGINE=MyISAM AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `currencies`
--

LOCK TABLES `currencies` WRITE;
/*!40000 ALTER TABLE `currencies` DISABLE KEYS */;
INSERT INTO `currencies` VALUES
(1,'افغانی','؋','up',69.4,'2026-12-16 11:03:36','2026-12-16 11:03:36',NULL),
(2,'ډالر','$','up',1,'2026-12-16 11:03:36','2026-12-16 11:03:36',NULL),
(3,'کلداری','₨','down',284,'2026-12-16 11:03:36','2026-12-16 11:03:36',NULL),
(4,'ایرو','€','up',114.4,'2026-12-16 11:03:36','2026-12-16 11:03:36',NULL);
/*!40000 ALTER TABLE `currencies` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `currency_lists`
--

DROP TABLE IF EXISTS `currency_lists`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `currency_lists` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `currency_id` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `currency_lists`
--

LOCK TABLES `currency_lists` WRITE;
/*!40000 ALTER TABLE `currency_lists` DISABLE KEYS */;
/*!40000 ALTER TABLE `currency_lists` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customers`
--

DROP TABLE IF EXISTS `customers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `customers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `address` varchar(255) NOT NULL,
  `is_saraf` int(11) NOT NULL DEFAULT 0,
  `is_bank` int(11) NOT NULL DEFAULT 0,
  `contact` varchar(255) DEFAULT NULL,
  `grade` char(1) NOT NULL DEFAULT 'C',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customers`
--

LOCK TABLES `customers` WRITE;
/*!40000 ALTER TABLE `customers` DISABLE KEYS */;
INSERT INTO `customers` VALUES
(3,'نقیب صراف','0',1,0,'0','A','2026-12-16 11:03:36','2026-12-16 11:03:36'),
(4,'Bank','.',0,1,'.','C','2026-12-16 11:03:36','2026-12-16 11:03:36'),
(5,'Ahmad','Kabul',0,0,'93700000000','D','2026-12-16 11:03:36','2026-12-16 11:03:36');
/*!40000 ALTER TABLE `customers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `details`
--

DROP TABLE IF EXISTS `details`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `details` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `lang` varchar(12) NOT NULL DEFAULT 'pr',
  `company_name` varchar(255) NOT NULL,
  `address` varchar(255) NOT NULL,
  `contacts` varchar(255) DEFAULT NULL,
  `note1` varchar(255) DEFAULT NULL,
  `note2` varchar(255) DEFAULT NULL,
  `background` varchar(122) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `details`
--

LOCK TABLES `details` WRITE;
/*!40000 ALTER TABLE `details` DISABLE KEYS */;
INSERT INTO `details` VALUES
(1,'pr','Test Sarafi','Kabul','0700','n1','',NULL,'2026-12-16 11:03:36','2026-12-16 11:03:36');
/*!40000 ALTER TABLE `details` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `entries`
--

DROP TABLE IF EXISTS `entries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `entries` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `customer_id` bigint(20) unsigned NOT NULL,
  `description` mediumtext NOT NULL,
  `currency_id` bigint(20) unsigned NOT NULL,
  `credit` varchar(255) DEFAULT NULL,
  `debit` varchar(255) DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'active',
  `is_safe` varchar(255) NOT NULL DEFAULT '1',
  `remittance_id` bigint(20) unsigned DEFAULT NULL,
  `exchange_id` bigint(20) unsigned DEFAULT NULL,
  `is_ok` int(11) DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint(20) unsigned NOT NULL,
  `deleted_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `entries_customer_id_foreign` (`customer_id`),
  KEY `entries_currency_id_foreign` (`currency_id`),
  KEY `entries_remittance_id_foreign` (`remittance_id`),
  KEY `entries_exchange_id_foreign` (`exchange_id`),
  KEY `entries_created_by_foreign` (`created_by`),
  KEY `entries_deleted_by_foreign` (`deleted_by`)
) ENGINE=MyISAM AUTO_INCREMENT=27 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `entries`
--

LOCK TABLES `entries` WRITE;
/*!40000 ALTER TABLE `entries` DISABLE KEYS */;
INSERT INTO `entries` VALUES
(1,1,'opening',1,'700000',NULL,'10','active','1',NULL,1,NULL,NULL,1,0,'2026-01-01 13:00:00','2026-12-16 11:03:36'),
(2,1,'opening',2,NULL,'0','10','active','1',NULL,1,NULL,NULL,1,0,'2026-01-01 13:00:00','2026-12-16 11:03:36'),
(3,5,'deposit',2,'1000',NULL,'1','active','1',NULL,NULL,NULL,NULL,1,0,'2026-01-01 14:00:00','2026-12-16 11:03:36'),
(4,5,'withdraw',2,NULL,'200','2','active','1',NULL,NULL,NULL,NULL,1,0,'2026-01-01 13:30:00','2026-12-16 11:03:36'),
(5,5,'deleted',2,'999',NULL,'1','deleted','1',NULL,NULL,NULL,NULL,1,1,'2026-01-01 15:00:00','2026-12-16 11:03:36'),
(6,5,'restored',2,NULL,'50','2','active','1',NULL,NULL,NULL,NULL,1,1,'2026-01-01 16:00:00','2026-12-16 11:03:36'),
(7,1,'ex',1,'7000',NULL,'10','active','1',NULL,2,NULL,NULL,1,0,'2026-01-02 14:00:00','2026-12-16 11:03:36'),
(8,1,'ex',2,NULL,'100','10','active','1',NULL,2,NULL,NULL,1,0,'2026-01-02 14:00:00','2026-12-16 11:03:36'),
(9,5,'ex acc',2,NULL,'50','10','active','1',NULL,3,NULL,NULL,1,0,'2026-01-02 15:00:00','2026-12-16 11:03:36'),
(10,1,'ex acc',2,'50',NULL,'10','active','1',NULL,3,NULL,NULL,1,0,'2026-01-02 15:00:00','2026-12-16 11:03:36'),
(11,5,'ex acc',1,'3500',NULL,'10','active','1',NULL,3,NULL,NULL,1,0,'2026-01-02 15:00:00','2026-12-16 11:03:36'),
(12,3,'hawala in pending',2,NULL,'1000','12','active','0',1,NULL,0,NULL,1,0,'2026-01-03 15:00:00','2026-12-16 11:03:36'),
(13,3,'hawala in comm',2,NULL,'10','12','active','1',1,NULL,1,NULL,1,0,'2026-01-03 15:00:00','2026-12-16 11:03:36'),
(14,5,'hawala out',2,NULL,'505','10','active','1',2,NULL,NULL,NULL,1,0,'2026-01-03 16:00:00','2026-12-16 11:03:36'),
(15,1,'comm',2,'5',NULL,'11','active','1',2,NULL,NULL,NULL,1,0,'2026-01-03 16:00:00','2026-12-16 11:03:36'),
(16,3,'hawala out',2,'500',NULL,'11','active','1',2,NULL,NULL,NULL,1,0,'2026-01-03 16:00:00','2026-12-16 11:03:36'),
(17,4,'transfer',2,'300',NULL,'9','active','0',NULL,NULL,NULL,NULL,1,0,'2026-01-04 15:00:00','2026-12-16 11:03:36'),
(18,5,'junk',1,'2000`',NULL,'1','active','1',NULL,NULL,NULL,NULL,1,0,'2026-01-04 16:00:00','2026-12-16 11:03:36'),
(19,5,'junk2',1,NULL,'?6010','2','active','1',NULL,NULL,NULL,NULL,1,0,'2026-01-04 17:00:00','2026-12-16 11:03:36'),
(20,5,'both',1,'12000','500','1','active','1',NULL,NULL,NULL,NULL,1,0,'2026-01-04 18:00:00','2026-12-16 11:03:36'),
(21,7,'missing account',3,'5000',NULL,'1','active','1',NULL,NULL,NULL,NULL,1,0,'2026-01-05 15:00:00','2026-12-16 11:03:36'),
(22,1,'expense',1,NULL,'1500','13','active','1',NULL,NULL,NULL,NULL,1,0,'2026-01-05 16:00:00','2026-12-16 11:03:36'),
(23,1,'not safe cash',2,'10',NULL,'2','active','0',NULL,NULL,NULL,NULL,1,0,'2026-01-05 17:00:00','2026-12-16 11:03:36'),
(24,5,'decimal',2,'10.12345',NULL,'1','active','1',NULL,NULL,NULL,NULL,9,0,'2026-01-05 18:00:00','2026-12-16 11:03:36'),
(25,5,'empty',2,'',NULL,'10','active','1',NULL,NULL,NULL,NULL,1,0,'2026-01-05 19:00:00','2026-12-16 11:03:36'),
(26,5,'multi\nline; with \'quotes\' and -- dashes',2,'1',NULL,'1','active','1',NULL,NULL,NULL,NULL,1,0,'2026-01-05 20:00:00','2026-12-16 11:03:36');
/*!40000 ALTER TABLE `entries` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `exchanges`
--

DROP TABLE IF EXISTS `exchanges`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `exchanges` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `purchase_currency` int(11) NOT NULL,
  `purchase_amount` int(11) NOT NULL,
  `rate` double NOT NULL,
  `sale_currency` int(11) NOT NULL,
  `sale_amount` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `exchanges`
--

LOCK TABLES `exchanges` WRITE;
/*!40000 ALTER TABLE `exchanges` DISABLE KEYS */;
INSERT INTO `exchanges` VALUES
(1,1,700000,1,2,0,'2026-01-01 13:00:00','2026-12-16 11:03:36'),
(2,1,7000,1,2,100,'2026-01-02 14:00:00','2026-12-16 11:03:36'),
(3,2,50,1,1,3500,'2026-01-02 15:00:00','2026-12-16 11:03:36');
/*!40000 ALTER TABLE `exchanges` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `id` char(36) NOT NULL,
  `type` varchar(255) NOT NULL,
  `notifiable_type` varchar(255) NOT NULL,
  `notifiable_id` bigint(20) unsigned NOT NULL,
  `data` text NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES
('a1','x','App\\Models\\User',1,'{\"message\":{\"transaction_id\":3,\"action\":\"inserted\"}}',NULL,'2026-12-16 11:03:36','2026-12-16 11:03:36');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `prices`
--

DROP TABLE IF EXISTS `prices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `prices` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `price` double NOT NULL,
  `currency_id` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `prices`
--

LOCK TABLES `prices` WRITE;
/*!40000 ALTER TABLE `prices` DISABLE KEYS */;
/*!40000 ALTER TABLE `prices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `remittances`
--

DROP TABLE IF EXISTS `remittances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `remittances` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `exchange_rate` double NOT NULL,
  `saraf_id` int(11) NOT NULL,
  `hawala_number` varchar(255) DEFAULT NULL,
  `from` text DEFAULT NULL,
  `to` text DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'approved',
  `first_currency` int(11) NOT NULL,
  `first_amount` double NOT NULL,
  `second_currency` int(11) NOT NULL,
  `second_amount` double NOT NULL,
  `commission` double NOT NULL,
  `customer_id` int(11) NOT NULL,
  `marje` int(11) NOT NULL,
  `hawala_type` varchar(255) NOT NULL,
  `received_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `is_ok` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `remittances`
--

LOCK TABLES `remittances` WRITE;
/*!40000 ALTER TABLE `remittances` DISABLE KEYS */;
INSERT INTO `remittances` VALUES
(1,0,3,'H1','A','B','pending',2,1000,2,1000,10,0,1,'IN',NULL,'2026-01-03 15:00:00','2026-12-16 11:03:36',NULL),
(2,0,3,'H2','C','D','1',2,500,2,500,5,5,2,'OUT',NULL,'2026-01-03 16:00:00','2026-12-16 11:03:36',NULL);
/*!40000 ALTER TABLE `remittances` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES
(1,'Owner','owner@example.com',NULL,'$2y$10$9t5PtworqTk5DsA//8qz2urAMK9uDxAuB5pcKD2RRSXzEpI4lhuhC',NULL,'2026-12-16 11:03:36','2026-12-16 11:03:36'),
(2,'Dup','OWNER@example.com',NULL,'$2y$10$abc',NULL,'2026-12-16 11:03:36','2026-12-16 11:03:36');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-16  6:03:42
