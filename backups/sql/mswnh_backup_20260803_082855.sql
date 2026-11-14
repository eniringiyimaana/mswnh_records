--------------------------------------
XAMPP-Lite - https://xampplite.sf.net/
Launcher for mariadb-dump.exe
--------------------------------------

/*M!999999\- enable the sandbox mode */ 

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*M!100616 SET @OLD_NOTE_VERBOSITY=@@NOTE_VERBOSITY, NOTE_VERBOSITY=0 */;
DROP TABLE IF EXISTS `archives`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `archives` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `file_id` int(11) NOT NULL,
  `archived_date` date NOT NULL,
  `retention_period_months` int(3) DEFAULT 60,
  `expiry_date` date DEFAULT NULL,
  `archival_reason` text DEFAULT NULL,
  `destroyed` tinyint(1) DEFAULT 0,
  `destruction_date` date DEFAULT NULL,
  `destruction_reason` text DEFAULT NULL,
  `destruction_certificate` text DEFAULT NULL,
  `destroyed_by_user_id` int(11) DEFAULT NULL,
  `archived_by_user_id` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `file_id` (`file_id`),
  KEY `archived_by_user_id` (`archived_by_user_id`),
  KEY `destroyed_by_user_id` (`destroyed_by_user_id`),
  CONSTRAINT `archives_ibfk_1` FOREIGN KEY (`file_id`) REFERENCES `patient_files` (`id`) ON DELETE CASCADE,
  CONSTRAINT `archives_ibfk_2` FOREIGN KEY (`archived_by_user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `archives_ibfk_3` FOREIGN KEY (`destroyed_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `archives` WRITE;
/*!40000 ALTER TABLE `archives` DISABLE KEYS */;
INSERT INTO `archives` (`id`, `file_id`, `archived_date`, `retention_period_months`, `expiry_date`, `archival_reason`, `destroyed`, `destruction_date`, `destruction_reason`, `destruction_certificate`, `destroyed_by_user_id`, `archived_by_user_id`, `created_at`) VALUES (2,3,'2026-08-02',12,NULL,'',0,NULL,NULL,NULL,NULL,1,'2026-08-02 11:07:26');
/*!40000 ALTER TABLE `archives` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `action` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `timestamp` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_timestamp` (`timestamp`),
  KEY `idx_user` (`user_id`),
  KEY `idx_action` (`action`),
  KEY `idx_audit_timestamp` (`timestamp` DESC),
  CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=65 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `timestamp`) VALUES (1,1,'Login','User logged in successfully','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36 Edg/151.0.0.0','2026-08-02 10:34:26'),
(2,1,'Login','User logged in successfully','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36 Edg/151.0.0.0','2026-08-02 11:12:41'),
(3,1,'Login','User logged in successfully','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36 Edg/151.0.0.0','2026-08-02 11:57:17'),
(4,1,'Login','User logged in successfully','127.0.0.1','Chrome/120.0.0.0','2024-01-10 08:00:00'),
(5,1,'Create User','Created user: records','127.0.0.1','Chrome/120.0.0.0','2024-01-10 08:05:00'),
(6,1,'Add Patient','Added patient: Sarah Nakato','127.0.0.1','Chrome/120.0.0.0','2024-01-10 09:00:00'),
(7,1,'Add Patient','Added patient: Grace Muwonge','127.0.0.1','Chrome/120.0.0.0','2024-01-15 09:00:00'),
(8,2,'Login','User logged in successfully','127.0.0.1','Chrome/120.0.0.0','2024-01-15 10:00:00'),
(9,2,'File Request','Requested file #1 for department #1','127.0.0.1','Chrome/120.0.0.0','2024-07-10 08:30:00'),
(10,2,'Approve Request','Approved request #1','127.0.0.1','Chrome/120.0.0.0','2024-07-10 09:00:00'),
(11,3,'Login','User logged in successfully','127.0.0.1','Chrome/120.0.0.0','2024-07-10 09:15:00'),
(12,1,'Add Department','Added department: Emergency Unit','127.0.0.1','Chrome/120.0.0.0','2024-02-01 10:00:00'),
(13,1,'Update Settings','System settings updated','127.0.0.1','Chrome/120.0.0.0','2024-02-01 11:00:00'),
(14,1,'Login','User logged in successfully','127.0.0.1','Chrome/120.0.0.0','2024-01-10 08:00:00'),
(15,1,'Create User','Created user: records','127.0.0.1','Chrome/120.0.0.0','2024-01-10 08:05:00'),
(16,1,'Add Patient','Added patient: Sarah Nakato','127.0.0.1','Chrome/120.0.0.0','2024-01-10 09:00:00'),
(17,1,'Add Patient','Added patient: Grace Muwonge','127.0.0.1','Chrome/120.0.0.0','2024-01-15 09:00:00'),
(18,2,'Login','User logged in successfully','127.0.0.1','Chrome/120.0.0.0','2024-01-15 10:00:00'),
(19,2,'File Request','Requested file #1 for department #1','127.0.0.1','Chrome/120.0.0.0','2024-07-10 08:30:00'),
(20,2,'Approve Request','Approved request #1','127.0.0.1','Chrome/120.0.0.0','2024-07-10 09:00:00'),
(21,3,'Login','User logged in successfully','127.0.0.1','Chrome/120.0.0.0','2024-07-10 09:15:00'),
(22,1,'Add Department','Added department: Emergency Unit','127.0.0.1','Chrome/120.0.0.0','2024-02-01 10:00:00'),
(23,1,'Update Settings','System settings updated','127.0.0.1','Chrome/120.0.0.0','2024-02-01 11:00:00'),
(24,1,'Add Patient','Added patient: Emma Loic (MSW20260802561)','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36 Edg/151.0.0.0','2026-08-02 12:09:56'),
(25,1,'Edit File','Updated file #21 status to Available','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36 Edg/151.0.0.0','2026-08-02 12:38:36'),
(26,1,'Edit File','Updated file #21 status to Available','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36 Edg/151.0.0.0','2026-08-02 12:39:47'),
(27,1,'Edit File','Updated file #21 status to Available','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36 Edg/151.0.0.0','2026-08-02 12:39:55'),
(28,1,'File Movement','Moved file #21 to department #13','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36 Edg/151.0.0.0','2026-08-02 12:42:53'),
(29,1,'Approve Request','Approved request #5','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36 Edg/151.0.0.0','2026-08-02 12:52:25'),
(30,1,'Approve Request','Approved request #11','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36 Edg/151.0.0.0','2026-08-02 12:52:38'),
(31,1,'File Request','Requested file #21 for department #17','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36 Edg/151.0.0.0','2026-08-02 13:04:25'),
(32,1,'Approve Request','Approved request #13','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36 Edg/151.0.0.0','2026-08-02 13:04:34'),
(33,1,'Edit Patient','Updated patient #5: Jane Akello','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36 Edg/151.0.0.0','2026-08-02 13:55:27'),
(34,1,'Create Backup','Created backup: mswnh_backup_20260802_115641.sql','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36 Edg/151.0.0.0','2026-08-02 13:56:46'),
(35,1,'Create Backup','Created backup: mswnh_backup_20260802_115657.sql','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36 Edg/151.0.0.0','2026-08-02 13:56:57'),
(36,1,'Archive File','Archived file #10 with retention period of 12 months','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36 Edg/151.0.0.0','2026-08-02 14:07:01'),
(37,1,'Restore Archive','Restored file #10 from archive','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36 Edg/151.0.0.0','2026-08-02 14:07:16'),
(38,1,'Archive File','Archived file #3 with retention period of 12 months','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36 Edg/151.0.0.0','2026-08-02 14:07:26'),
(39,1,'Return File','Returned file #21 from movement #17','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36 Edg/151.0.0.0','2026-08-02 14:19:54'),
(40,1,'Add Department','Added department: demo','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36 Edg/151.0.0.0','2026-08-02 14:20:47'),
(41,1,'Delete Department','Deleted department #23','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36 Edg/151.0.0.0','2026-08-02 14:20:55'),
(42,1,'Edit Room','Edited storage room #2','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36 Edg/151.0.0.0','2026-08-02 14:21:25'),
(43,1,'Add Room','Added storage room: Library Info','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36 Edg/151.0.0.0','2026-08-02 14:22:02'),
(44,1,'Change Password','User changed their password','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36 Edg/151.0.0.0','2026-08-02 14:31:59'),
(45,1,'Login','User logged in successfully','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36 Edg/151.0.0.0','2026-08-02 14:32:11'),
(46,1,'Create User','Created user: demo (ID: 12)','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36 Edg/151.0.0.0','2026-08-02 14:53:28'),
(47,12,'Login','User logged in successfully','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36 Edg/151.0.0.0','2026-08-02 14:53:42'),
(48,1,'Login','User logged in successfully','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36 Edg/151.0.0.0','2026-08-02 14:53:53'),
(49,1,'Login','User logged in successfully','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0','2026-08-02 14:54:33'),
(50,1,'Add Patient','Added patient: Sandra Doreen (MSW20260802915)','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0','2026-08-02 14:58:08'),
(51,1,'Login','User logged in successfully','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0','2026-08-02 15:11:01'),
(52,1,'Create User','Created user: Dzziwa (ID: 13)','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0','2026-08-02 15:13:35'),
(53,13,'Login','User logged in successfully','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0','2026-08-02 15:14:07'),
(54,1,'Login','User logged in successfully','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36 Edg/151.0.0.0','2026-08-02 15:24:42'),
(55,1,'Login','User logged in successfully','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36 Edg/151.0.0.0','2026-08-02 15:24:51'),
(56,1,'Login','User logged in successfully','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36 Edg/151.0.0.0','2026-08-02 15:48:41'),
(57,1,'Login','User logged in successfully','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36 Edg/151.0.0.0','2026-08-02 15:49:20'),
(58,1,'Login','User logged in successfully','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36 Edg/151.0.0.0','2026-08-02 15:49:34'),
(59,1,'Login','User logged in successfully','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36 Edg/151.0.0.0','2026-08-03 08:06:25'),
(60,1,'Login','User logged in successfully','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36 Edg/151.0.0.0','2026-08-03 10:12:13'),
(61,1,'Edit File','Updated file #22 status to Available','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36 Edg/151.0.0.0','2026-08-03 10:13:10'),
(62,1,'Update Settings','System settings updated','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36 Edg/151.0.0.0','2026-08-03 10:28:07'),
(63,1,'Delete Backup','Deleted backup: mswnh_backup_20260802_115657.sql','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36 Edg/151.0.0.0','2026-08-03 10:28:48'),
(64,1,'Delete Backup','Deleted backup: mswnh_backup_20260802_115641.sql','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36 Edg/151.0.0.0','2026-08-03 10:28:52');
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `babies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `babies` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `mother_id` int(11) NOT NULL,
  `first_name` varchar(50) DEFAULT NULL,
  `last_name` varchar(50) DEFAULT NULL,
  `gender` enum('Male','Female','Other') NOT NULL,
  `date_of_birth` date NOT NULL,
  `birth_weight` decimal(5,2) DEFAULT NULL,
  `birth_length` decimal(5,2) DEFAULT NULL,
  `head_circumference` decimal(5,2) DEFAULT NULL,
  `apgar_score_1min` int(2) DEFAULT NULL,
  `apgar_score_5min` int(2) DEFAULT NULL,
  `apgar_score_10min` int(2) DEFAULT NULL,
  `condition_at_birth` text DEFAULT NULL,
  `baby_number` varchar(10) DEFAULT NULL,
  `birth_order` int(2) DEFAULT NULL,
  `delivery_method` enum('Normal','Caesarean','Assisted') DEFAULT 'Normal',
  `patient_file_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_mother_baby` (`mother_id`),
  CONSTRAINT `babies_ibfk_1` FOREIGN KEY (`mother_id`) REFERENCES `mothers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `babies` WRITE;
/*!40000 ALTER TABLE `babies` DISABLE KEYS */;
INSERT INTO `babies` (`id`, `mother_id`, `first_name`, `last_name`, `gender`, `date_of_birth`, `birth_weight`, `birth_length`, `head_circumference`, `apgar_score_1min`, `apgar_score_5min`, `apgar_score_10min`, `condition_at_birth`, `baby_number`, `birth_order`, `delivery_method`, `patient_file_id`, `created_at`, `updated_at`) VALUES (1,1,'Baby Girl','Nakato','Female','2024-07-12',3.20,49.00,33.50,8,9,10,'Good','Baby 1',1,'Normal',1,'2026-08-02 09:02:17','2026-08-02 09:02:17'),
(2,1,'Baby Boy','Nakato','Male','2024-07-12',3.50,50.00,34.00,7,8,9,'Good','Baby 2',2,'Normal',2,'2026-08-02 09:02:17','2026-08-02 09:02:17'),
(3,2,'Baby Boy','Muwonge','Male','2024-08-18',2.80,47.00,32.00,6,7,8,'Transient tachypnea','Baby 1',1,'Caesarean',3,'2026-08-02 09:02:17','2026-08-02 09:02:17'),
(4,2,'Baby Girl','Muwonge','Female','2024-08-18',2.90,48.00,32.50,7,8,9,'Good','Baby 2',2,'Caesarean',4,'2026-08-02 09:02:17','2026-08-02 09:02:17'),
(5,3,'Baby Girl','Namugenyi','Female','2024-09-08',3.40,50.00,34.50,9,9,10,'Excellent','Baby 1',1,'Normal',5,'2026-08-02 09:02:17','2026-08-02 09:02:17'),
(6,4,'Baby Boy','Nalubega','Male','2024-10-03',3.10,48.50,33.00,7,8,9,'Good','Baby 1',1,'Assisted',6,'2026-08-02 09:02:17','2026-08-02 09:02:17'),
(7,5,'Baby Girl','Akello','Female','2024-11-12',3.30,49.50,34.00,8,9,9,'Good','Baby 1',1,'Caesarean',NULL,'2026-08-02 09:02:17','2026-08-02 09:02:17'),
(8,5,'Baby Boy','Akello','Male','2024-11-12',3.60,50.50,34.50,7,8,9,'Good','Baby 2',2,'Caesarean',NULL,'2026-08-02 09:02:17','2026-08-02 09:02:17'),
(9,6,'Baby Girl','Nakibuka','Female','2024-12-18',3.00,48.00,33.00,8,9,10,'Good','Baby 1',1,'Normal',NULL,'2026-08-02 09:02:17','2026-08-02 09:02:17'),
(10,7,'Baby Boy','Nalumansi','Male','2025-01-12',3.50,50.00,34.50,9,9,10,'Excellent','Baby 1',1,'Normal',NULL,'2026-08-02 09:02:17','2026-08-02 09:02:17'),
(11,1,'Baby Girl','Nakato','Female','2024-07-12',3.20,49.00,33.50,8,9,10,'Good','Baby 1',1,'Normal',NULL,'2026-08-02 09:04:15','2026-08-02 09:04:15'),
(12,1,'Baby Boy','Nakato','Male','2024-07-12',3.50,50.00,34.00,7,8,9,'Good','Baby 2',2,'Normal',NULL,'2026-08-02 09:04:15','2026-08-02 09:04:15'),
(13,2,'Baby Boy','Muwonge','Male','2024-08-18',2.80,47.00,32.00,6,7,8,'Transient tachypnea','Baby 1',1,'Caesarean',NULL,'2026-08-02 09:04:15','2026-08-02 09:04:15'),
(14,2,'Baby Girl','Muwonge','Female','2024-08-18',2.90,48.00,32.50,7,8,9,'Good','Baby 2',2,'Caesarean',NULL,'2026-08-02 09:04:15','2026-08-02 09:04:15'),
(15,3,'Baby Girl','Namugenyi','Female','2024-09-08',3.40,50.00,34.50,9,9,10,'Excellent','Baby 1',1,'Normal',NULL,'2026-08-02 09:04:15','2026-08-02 09:04:15'),
(16,4,'Baby Boy','Nalubega','Male','2024-10-03',3.10,48.50,33.00,7,8,9,'Good','Baby 1',1,'Assisted',NULL,'2026-08-02 09:04:15','2026-08-02 09:04:15'),
(17,5,'Baby Girl','Akello','Female','2024-11-12',3.30,49.50,34.00,8,9,9,'Good','Baby 1',1,'Caesarean',NULL,'2026-08-02 09:04:15','2026-08-02 09:04:15'),
(18,5,'Baby Boy','Akello','Male','2024-11-12',3.60,50.50,34.50,7,8,9,'Good','Baby 2',2,'Caesarean',NULL,'2026-08-02 09:04:15','2026-08-02 09:04:15'),
(19,6,'Baby Girl','Nakibuka','Female','2024-12-18',3.00,48.00,33.00,8,9,10,'Good','Baby 1',1,'Normal',NULL,'2026-08-02 09:04:15','2026-08-02 09:04:15'),
(20,7,'Baby Boy','Nalumansi','Male','2025-01-12',3.50,50.00,34.50,9,9,10,'Excellent','Baby 1',1,'Normal',NULL,'2026-08-02 09:04:15','2026-08-02 09:04:15');
/*!40000 ALTER TABLE `babies` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `backups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `backups` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `backup_file` varchar(255) NOT NULL,
  `backup_size` int(11) DEFAULT 0,
  `backup_type` enum('manual','automatic','scheduled') DEFAULT 'manual',
  `created_at` datetime DEFAULT current_timestamp(),
  `created_by_user_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `created_by_user_id` (`created_by_user_id`),
  CONSTRAINT `backups_ibfk_1` FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `backups` WRITE;
/*!40000 ALTER TABLE `backups` DISABLE KEYS */;
/*!40000 ALTER TABLE `backups` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `boxes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `boxes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `drawer_id` int(11) NOT NULL,
  `box_name` varchar(50) NOT NULL,
  `box_code` varchar(10) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `drawer_id` (`drawer_id`),
  CONSTRAINT `boxes_ibfk_1` FOREIGN KEY (`drawer_id`) REFERENCES `drawers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `boxes` WRITE;
/*!40000 ALTER TABLE `boxes` DISABLE KEYS */;
/*!40000 ALTER TABLE `boxes` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `cabinets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cabinets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `room_id` int(11) NOT NULL,
  `cabinet_name` varchar(50) NOT NULL,
  `cabinet_code` varchar(10) NOT NULL,
  `description` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `room_id` (`room_id`),
  CONSTRAINT `cabinets_ibfk_1` FOREIGN KEY (`room_id`) REFERENCES `storage_rooms` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cabinets` WRITE;
/*!40000 ALTER TABLE `cabinets` DISABLE KEYS */;
INSERT INTO `cabinets` (`id`, `room_id`, `cabinet_name`, `cabinet_code`, `description`) VALUES (1,1,'Cabinet A1','CAB-A1','Active patient files A-C'),
(2,1,'Cabinet A2','CAB-A2','Active patient files D-F'),
(3,1,'Cabinet B1','CAB-B1','Active patient files G-I'),
(4,1,'Cabinet B2','CAB-B2','Active patient files J-L'),
(5,2,'Archive Cabinet 1','ARC-01','Archived files 2020-2021'),
(6,2,'Archive Cabinet 2','ARC-02','Archived files 2022-2023'),
(7,3,'Confidential Cabinet','CONF-01','Confidential and sensitive records'),
(8,1,'Cabinet A1','CAB-A1','Active patient files A-C'),
(9,1,'Cabinet A2','CAB-A2','Active patient files D-F'),
(10,1,'Cabinet B1','CAB-B1','Active patient files G-I'),
(11,1,'Cabinet B2','CAB-B2','Active patient files J-L'),
(12,2,'Archive Cabinet 1','ARC-01','Archived files 2020-2021'),
(13,2,'Archive Cabinet 2','ARC-02','Archived files 2022-2023'),
(14,3,'Confidential Cabinet','CONF-01','Confidential and sensitive records');
/*!40000 ALTER TABLE `cabinets` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `departments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `departments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `dept_name` varchar(100) NOT NULL,
  `dept_code` varchar(10) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `dept_name` (`dept_name`),
  UNIQUE KEY `dept_code` (`dept_code`)
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `departments` WRITE;
/*!40000 ALTER TABLE `departments` DISABLE KEYS */;
INSERT INTO `departments` (`id`, `dept_name`, `dept_code`, `description`, `is_active`, `created_at`) VALUES (1,'Antenatal Care','ANC','Prenatal care services',1,'2026-08-02 07:32:46'),
(2,'Labour Ward','LW','Delivery and labor services',1,'2026-08-02 07:32:46'),
(3,'Operating Theatre','OT','Surgical operations',1,'2026-08-02 07:32:46'),
(4,'Postnatal Ward','PNW','Post-delivery care',1,'2026-08-02 07:32:46'),
(5,'NICU','NICU','Neonatal Intensive Care Unit',1,'2026-08-02 07:32:46'),
(6,'HDU','HDU','High Dependency Unit',1,'2026-08-02 07:32:46'),
(7,'Gynecology','GYN','Women\'s reproductive health',1,'2026-08-02 07:32:46'),
(8,'Oncology','ONC','Cancer treatment services',1,'2026-08-02 07:32:46'),
(9,'Outpatient Department','OPD','General outpatient services',1,'2026-08-02 07:32:46'),
(10,'Pharmacy','PHARM','Medication dispensing',1,'2026-08-02 07:32:46'),
(11,'Laboratory','LAB','Diagnostic testing services',1,'2026-08-02 07:32:46'),
(12,'Medical Records','MR','Records management and storage',1,'2026-08-02 07:32:46'),
(13,'Emergency Unit','ER','Emergency and trauma care',1,'2026-08-02 09:02:17'),
(14,'Radiology','RAD','Medical imaging and radiology services',1,'2026-08-02 09:02:17'),
(15,'Physiotherapy','PT','Physical therapy and rehabilitation',1,'2026-08-02 09:02:17'),
(16,'Nutrition','NUT','Dietary and nutrition services',1,'2026-08-02 09:02:17'),
(17,'Mental Health','MH','Psychiatric and mental health services',1,'2026-08-02 09:02:17');
/*!40000 ALTER TABLE `departments` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `drawers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `drawers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `shelf_id` int(11) NOT NULL,
  `drawer_name` varchar(50) NOT NULL,
  `drawer_code` varchar(10) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `shelf_id` (`shelf_id`),
  CONSTRAINT `drawers_ibfk_1` FOREIGN KEY (`shelf_id`) REFERENCES `shelves` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `drawers` WRITE;
/*!40000 ALTER TABLE `drawers` DISABLE KEYS */;
/*!40000 ALTER TABLE `drawers` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `file_movements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `file_movements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `file_id` int(11) NOT NULL,
  `from_department_id` int(11) DEFAULT NULL,
  `to_department_id` int(11) NOT NULL,
  `moved_by_user_id` int(11) NOT NULL,
  `movement_date` datetime NOT NULL,
  `reason` text DEFAULT NULL,
  `expected_return_date` date DEFAULT NULL,
  `actual_return_date` date DEFAULT NULL,
  `status` enum('Pending','In Transit','Returned','Overdue') DEFAULT 'Pending',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `from_department_id` (`from_department_id`),
  KEY `to_department_id` (`to_department_id`),
  KEY `moved_by_user_id` (`moved_by_user_id`),
  KEY `idx_movement_date` (`movement_date`),
  KEY `idx_file_movement` (`file_id`),
  KEY `idx_movements_file_status` (`file_id`,`status`),
  CONSTRAINT `file_movements_ibfk_1` FOREIGN KEY (`file_id`) REFERENCES `patient_files` (`id`) ON DELETE CASCADE,
  CONSTRAINT `file_movements_ibfk_2` FOREIGN KEY (`from_department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `file_movements_ibfk_3` FOREIGN KEY (`to_department_id`) REFERENCES `departments` (`id`),
  CONSTRAINT `file_movements_ibfk_4` FOREIGN KEY (`moved_by_user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `file_movements` WRITE;
/*!40000 ALTER TABLE `file_movements` DISABLE KEYS */;
INSERT INTO `file_movements` (`id`, `file_id`, `from_department_id`, `to_department_id`, `moved_by_user_id`, `movement_date`, `reason`, `expected_return_date`, `actual_return_date`, `status`, `notes`, `created_at`) VALUES (1,1,12,1,2,'2024-07-10 09:00:00','Antenatal checkup','2024-07-15','2024-07-15','Returned',NULL,'2026-08-02 09:02:17'),
(2,1,1,2,2,'2024-07-15 14:00:00','Delivery','2024-07-18','2024-07-18','Returned',NULL,'2026-08-02 09:02:17'),
(3,2,12,1,2,'2024-08-15 10:00:00','Antenatal checkup','2024-08-20','2024-08-20','Returned',NULL,'2026-08-02 09:02:17'),
(4,2,1,3,2,'2024-08-20 08:00:00','Caesarean section','2024-08-25','2024-08-25','Returned',NULL,'2026-08-02 09:02:17'),
(5,2,3,4,2,'2024-08-25 12:00:00','Postnatal care','2024-08-30','2024-08-30','Returned',NULL,'2026-08-02 09:02:17'),
(6,3,12,1,2,'2024-09-05 09:00:00','Antenatal checkup','2024-09-10','2024-09-10','Returned',NULL,'2026-08-02 09:02:17'),
(7,4,12,1,2,'2024-10-01 08:00:00','Antenatal checkup','2024-10-05',NULL,'In Transit',NULL,'2026-08-02 09:02:17'),
(8,6,12,9,2,'2024-03-01 10:00:00','OPD consultation','2024-03-05','2024-03-05','Returned',NULL,'2026-08-02 09:02:17'),
(9,1,12,1,2,'2024-07-10 09:00:00','Antenatal checkup','2024-07-15','2024-07-15','Returned',NULL,'2026-08-02 09:04:15'),
(10,1,1,2,2,'2024-07-15 14:00:00','Delivery','2024-07-18','2024-07-18','Returned',NULL,'2026-08-02 09:04:15'),
(11,2,12,1,2,'2024-08-15 10:00:00','Antenatal checkup','2024-08-20','2024-08-20','Returned',NULL,'2026-08-02 09:04:15'),
(12,2,1,3,2,'2024-08-20 08:00:00','Caesarean section','2024-08-25','2024-08-25','Returned',NULL,'2026-08-02 09:04:15'),
(13,2,3,4,2,'2024-08-25 12:00:00','Postnatal care','2024-08-30','2024-08-30','Returned',NULL,'2026-08-02 09:04:15'),
(14,3,12,1,2,'2024-09-05 09:00:00','Antenatal checkup','2024-09-10','2024-09-10','Returned',NULL,'2026-08-02 09:04:15'),
(15,4,12,1,2,'2024-10-01 08:00:00','Antenatal checkup','2024-10-05',NULL,'In Transit',NULL,'2026-08-02 09:04:15'),
(16,6,12,9,2,'2024-03-01 10:00:00','OPD consultation','2024-03-05','2024-03-05','Returned',NULL,'2026-08-02 09:04:15'),
(17,21,1,13,1,'2026-08-02 12:42:53','N/A','2026-08-03','2026-08-02','Returned','N/A','2026-08-02 09:42:53');
/*!40000 ALTER TABLE `file_movements` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `file_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `file_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `file_id` int(11) NOT NULL,
  `requester_user_id` int(11) NOT NULL,
  `request_date` datetime NOT NULL,
  `department_id` int(11) NOT NULL,
  `reason` text DEFAULT NULL,
  `status` enum('Pending','Approved','Rejected','Collected','Delivered','Returned') DEFAULT 'Pending',
  `approver_user_id` int(11) DEFAULT NULL,
  `approval_date` datetime DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `collection_date` datetime DEFAULT NULL,
  `collected_by_user_id` int(11) DEFAULT NULL,
  `delivery_date` datetime DEFAULT NULL,
  `delivered_by_user_id` int(11) DEFAULT NULL,
  `return_date` datetime DEFAULT NULL,
  `returned_by_user_id` int(11) DEFAULT NULL,
  `expected_return_date` date DEFAULT NULL,
  `overdue_notification_sent` tinyint(1) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `requester_user_id` (`requester_user_id`),
  KEY `approver_user_id` (`approver_user_id`),
  KEY `collected_by_user_id` (`collected_by_user_id`),
  KEY `delivered_by_user_id` (`delivered_by_user_id`),
  KEY `returned_by_user_id` (`returned_by_user_id`),
  KEY `department_id` (`department_id`),
  KEY `idx_request_date` (`request_date`),
  KEY `idx_status` (`status`),
  KEY `idx_requests_file_status` (`file_id`,`status`),
  CONSTRAINT `file_requests_ibfk_1` FOREIGN KEY (`file_id`) REFERENCES `patient_files` (`id`) ON DELETE CASCADE,
  CONSTRAINT `file_requests_ibfk_2` FOREIGN KEY (`requester_user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `file_requests_ibfk_3` FOREIGN KEY (`approver_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `file_requests_ibfk_4` FOREIGN KEY (`collected_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `file_requests_ibfk_5` FOREIGN KEY (`delivered_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `file_requests_ibfk_6` FOREIGN KEY (`returned_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `file_requests_ibfk_7` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `file_requests` WRITE;
/*!40000 ALTER TABLE `file_requests` DISABLE KEYS */;
INSERT INTO `file_requests` (`id`, `file_id`, `requester_user_id`, `request_date`, `department_id`, `reason`, `status`, `approver_user_id`, `approval_date`, `rejection_reason`, `collection_date`, `collected_by_user_id`, `delivery_date`, `delivered_by_user_id`, `return_date`, `returned_by_user_id`, `expected_return_date`, `overdue_notification_sent`, `created_at`, `updated_at`) VALUES (1,1,3,'2024-07-10 08:30:00',1,'Need for antenatal review','Returned',2,'2024-07-10 09:00:00',NULL,'2024-07-10 09:15:00',2,'2024-07-10 09:30:00',2,'2024-07-15 16:00:00',3,'2024-07-15',0,'2026-08-02 09:02:17','2026-08-02 09:02:17'),
(2,2,4,'2024-08-15 08:00:00',1,'Antenatal checkup','Returned',2,'2024-08-15 08:30:00',NULL,'2024-08-15 09:00:00',2,'2024-08-15 09:30:00',2,'2024-08-20 17:00:00',4,'2024-08-20',0,'2026-08-02 09:02:17','2026-08-02 09:02:17'),
(3,4,5,'2024-10-01 07:30:00',1,'Antenatal checkup','Delivered',2,'2024-10-01 08:00:00',NULL,'2024-10-01 08:30:00',2,'2024-10-01 09:00:00',2,NULL,NULL,'2024-10-05',0,'2026-08-02 09:02:17','2026-08-02 09:02:17'),
(4,6,6,'2024-03-01 09:00:00',9,'OPD consultation','Returned',2,'2024-03-01 09:30:00',NULL,'2024-03-01 10:00:00',2,'2024-03-01 10:30:00',2,'2024-03-05 15:00:00',6,'2024-03-05',0,'2026-08-02 09:02:17','2026-08-02 09:02:17'),
(5,8,3,'2024-03-10 08:00:00',1,'Review required','Approved',1,'2026-08-02 12:52:25',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2024-03-15',0,'2026-08-02 09:02:17','2026-08-02 09:52:25'),
(6,5,4,'2024-11-10 09:00:00',1,'Antenatal checkup','Returned',2,'2024-11-10 09:30:00',NULL,'2024-11-10 10:00:00',2,'2024-11-10 10:30:00',2,'2024-11-20 16:00:00',4,'2024-11-20',0,'2026-08-02 09:02:17','2026-08-02 09:02:17'),
(7,1,3,'2024-07-10 08:30:00',1,'Need for antenatal review','Returned',2,'2024-07-10 09:00:00',NULL,'2024-07-10 09:15:00',2,'2024-07-10 09:30:00',2,'2024-07-15 16:00:00',3,'2024-07-15',0,'2026-08-02 09:04:15','2026-08-02 09:04:15'),
(8,2,4,'2024-08-15 08:00:00',1,'Antenatal checkup','Returned',2,'2024-08-15 08:30:00',NULL,'2024-08-15 09:00:00',2,'2024-08-15 09:30:00',2,'2024-08-20 17:00:00',4,'2024-08-20',0,'2026-08-02 09:04:15','2026-08-02 09:04:15'),
(9,4,5,'2024-10-01 07:30:00',1,'Antenatal checkup','Delivered',2,'2024-10-01 08:00:00',NULL,'2024-10-01 08:30:00',2,'2024-10-01 09:00:00',2,NULL,NULL,'2024-10-05',0,'2026-08-02 09:04:15','2026-08-02 09:04:15'),
(10,6,6,'2024-03-01 09:00:00',9,'OPD consultation','Returned',2,'2024-03-01 09:30:00',NULL,'2024-03-01 10:00:00',2,'2024-03-01 10:30:00',2,'2024-03-05 15:00:00',6,'2024-03-05',0,'2026-08-02 09:04:15','2026-08-02 09:04:15'),
(11,8,3,'2024-03-10 08:00:00',1,'Review required','Approved',1,'2026-08-02 12:52:38',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2024-03-15',0,'2026-08-02 09:04:15','2026-08-02 09:52:38'),
(12,5,4,'2024-11-10 09:00:00',1,'Antenatal checkup','Returned',2,'2024-11-10 09:30:00',NULL,'2024-11-10 10:00:00',2,'2024-11-10 10:30:00',2,'2024-11-20 16:00:00',4,'2024-11-20',0,'2026-08-02 09:04:15','2026-08-02 09:04:15'),
(13,21,1,'2026-08-02 13:04:25',17,'N/A','Approved',1,'2026-08-02 13:04:34',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-08-09',0,'2026-08-02 10:04:25','2026-08-02 10:04:34');
/*!40000 ALTER TABLE `file_requests` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `login_attempts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `login_attempts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `attempt_time` datetime NOT NULL,
  `success` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_username` (`username`),
  KEY `idx_time` (`attempt_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `login_attempts` WRITE;
/*!40000 ALTER TABLE `login_attempts` DISABLE KEYS */;
/*!40000 ALTER TABLE `login_attempts` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `mothers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mothers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `patient_id` int(11) NOT NULL,
  `expected_delivery_date` date DEFAULT NULL,
  `actual_delivery_date` date DEFAULT NULL,
  `delivery_type` enum('Normal','Caesarean','Assisted','Vacuum','Forceps','Unknown') DEFAULT 'Unknown',
  `gravida` int(3) DEFAULT 0,
  `para` int(3) DEFAULT 0,
  `abortions` int(3) DEFAULT 0,
  `living_children` int(3) DEFAULT 0,
  `gestational_age` int(3) DEFAULT NULL,
  `delivery_complications` text DEFAULT NULL,
  `admission_date` date DEFAULT NULL,
  `discharge_date` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `patient_id` (`patient_id`),
  CONSTRAINT `mothers_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `mothers` WRITE;
/*!40000 ALTER TABLE `mothers` DISABLE KEYS */;
INSERT INTO `mothers` (`id`, `patient_id`, `expected_delivery_date`, `actual_delivery_date`, `delivery_type`, `gravida`, `para`, `abortions`, `living_children`, `gestational_age`, `delivery_complications`, `admission_date`, `discharge_date`, `created_at`, `updated_at`) VALUES (1,1,'2024-07-15','2024-07-12','Normal',3,2,1,2,39,'None','2024-07-10','2024-07-18','2026-08-02 09:02:17','2026-08-02 09:02:17'),
(2,2,'2024-08-20','2024-08-18','Caesarean',4,3,0,3,38,'Breech presentation','2024-08-15','2024-08-25','2026-08-02 09:02:17','2026-08-02 09:02:17'),
(3,3,'2024-09-10','2024-09-08','Normal',2,2,0,2,40,'None','2024-09-05','2024-09-12','2026-08-02 09:02:17','2026-08-02 09:02:17'),
(4,4,'2024-10-05','2024-10-03','Assisted',1,1,0,1,39,'Prolonged labor','2024-10-01','2024-10-10','2026-08-02 09:02:17','2026-08-02 09:02:17'),
(5,5,'2024-11-15','2024-11-12','Caesarean',5,4,1,4,38,'Previous C-section','2024-11-10','2024-11-20','2026-08-02 09:02:17','2026-08-02 09:02:17'),
(6,9,'2024-12-20','2024-12-18','Normal',2,2,0,2,39,'None','2024-12-15','2024-12-22','2026-08-02 09:02:17','2026-08-02 09:02:17'),
(7,10,'2025-01-15','2025-01-12','Normal',3,2,1,2,40,'None','2025-01-10','2025-01-18','2026-08-02 09:02:17','2026-08-02 09:02:17');
/*!40000 ALTER TABLE `mothers` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `type` varchar(50) DEFAULT 'info',
  `message` text NOT NULL,
  `link` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `read_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_user_read` (`user_id`,`is_read`),
  CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` (`id`, `user_id`, `type`, `message`, `link`, `is_read`, `read_at`, `created_at`) VALUES (1,2,'info','New file request from Dr. Sarah Johnson','file_tracking/request_view.php?id=1',1,'2024-07-10 09:00:00','2024-07-10 08:35:00'),
(2,3,'success','Your file request has been approved. Please collect the file.','file_tracking/request_view.php?id=1',1,'2024-07-10 09:15:00','2024-07-10 09:05:00'),
(3,4,'info','New file request from Nurse Mary Williams','file_tracking/request_view.php?id=2',1,'2024-08-15 08:30:00','2024-08-15 08:15:00'),
(4,5,'info','New file request from Nurse Mary Williams','file_tracking/request_view.php?id=4',0,NULL,'2024-10-01 07:35:00'),
(5,2,'success','File request approved successfully!','file_tracking/requests.php',0,NULL,'2024-10-01 08:05:00'),
(6,1,'success','Patient Emma Loic registered successfully.','patients/view.php?id=21',1,'2026-08-02 12:24:19','2026-08-02 12:09:56'),
(7,3,'success','Your file request has been approved. Please collect the file.','file_tracking/request_view.php?id=5',0,NULL,'2026-08-02 12:52:25'),
(8,3,'success','Your file request has been approved. Please collect the file.','file_tracking/request_view.php?id=11',0,NULL,'2026-08-02 12:52:38'),
(9,2,'info','New file request from System Administrator','file_tracking/request_view.php?id=13',0,NULL,'2026-08-02 13:04:25'),
(10,6,'info','New file request from System Administrator','file_tracking/request_view.php?id=13',0,NULL,'2026-08-02 13:04:25'),
(11,7,'info','New file request from System Administrator','file_tracking/request_view.php?id=13',0,NULL,'2026-08-02 13:04:25'),
(12,1,'success','Your file request has been approved. Please collect the file.','file_tracking/request_view.php?id=13',1,'2026-08-02 13:53:08','2026-08-02 13:04:34'),
(13,1,'success','File MSWNH-202600001 has been returned successfully.','file_tracking/movements_view.php?id=17',1,'2026-08-02 14:22:18','2026-08-02 14:19:54'),
(14,12,'success','Welcome to the MSWNH Records System! Your account has been created.',NULL,0,NULL,'2026-08-02 14:53:28'),
(15,1,'success','Patient Sandra Doreen registered successfully.','patients/view.php?id=23',1,'2026-08-03 10:26:29','2026-08-02 14:58:08'),
(16,13,'success','Welcome to the MSWNH Records System! Your account has been created.',NULL,0,NULL,'2026-08-02 15:13:35');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `patient_files`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `patient_files` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `patient_id` int(11) NOT NULL,
  `file_number` varchar(20) NOT NULL,
  `barcode` varchar(50) NOT NULL,
  `qr_code` text DEFAULT NULL,
  `file_type` enum('Medical','Maternity','Baby','General') DEFAULT 'Medical',
  `status` enum('Available','Requested','In Transit','Checked Out','Missing','Archived','Destroyed') DEFAULT 'Available',
  `location_room_id` int(11) DEFAULT NULL,
  `location_cabinet_id` int(11) DEFAULT NULL,
  `location_rack_id` int(11) DEFAULT NULL,
  `location_shelf_id` int(11) DEFAULT NULL,
  `location_drawer_id` int(11) DEFAULT NULL,
  `location_box_id` int(11) DEFAULT NULL,
  `created_by_user_id` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `file_number` (`file_number`),
  UNIQUE KEY `barcode` (`barcode`),
  KEY `location_room_id` (`location_room_id`),
  KEY `location_cabinet_id` (`location_cabinet_id`),
  KEY `location_rack_id` (`location_rack_id`),
  KEY `location_shelf_id` (`location_shelf_id`),
  KEY `location_drawer_id` (`location_drawer_id`),
  KEY `location_box_id` (`location_box_id`),
  KEY `created_by_user_id` (`created_by_user_id`),
  KEY `idx_file_number` (`file_number`),
  KEY `idx_barcode` (`barcode`),
  KEY `idx_status` (`status`),
  KEY `idx_files_patient` (`patient_id`),
  CONSTRAINT `patient_files_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `patient_files_ibfk_2` FOREIGN KEY (`location_room_id`) REFERENCES `storage_rooms` (`id`) ON DELETE SET NULL,
  CONSTRAINT `patient_files_ibfk_3` FOREIGN KEY (`location_cabinet_id`) REFERENCES `cabinets` (`id`) ON DELETE SET NULL,
  CONSTRAINT `patient_files_ibfk_4` FOREIGN KEY (`location_rack_id`) REFERENCES `racks` (`id`) ON DELETE SET NULL,
  CONSTRAINT `patient_files_ibfk_5` FOREIGN KEY (`location_shelf_id`) REFERENCES `shelves` (`id`) ON DELETE SET NULL,
  CONSTRAINT `patient_files_ibfk_6` FOREIGN KEY (`location_drawer_id`) REFERENCES `drawers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `patient_files_ibfk_7` FOREIGN KEY (`location_box_id`) REFERENCES `boxes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `patient_files_ibfk_8` FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `patient_files` WRITE;
/*!40000 ALTER TABLE `patient_files` DISABLE KEYS */;
INSERT INTO `patient_files` (`id`, `patient_id`, `file_number`, `barcode`, `qr_code`, `file_type`, `status`, `location_room_id`, `location_cabinet_id`, `location_rack_id`, `location_shelf_id`, `location_drawer_id`, `location_box_id`, `created_by_user_id`, `created_at`, `updated_at`) VALUES (1,1,'MSWNH-2024-0001','BAR00000001','Patient: Sarah Nakato','Maternity','Available',1,1,1,1,NULL,NULL,1,'2026-08-02 09:02:17','2026-08-02 09:02:17'),
(2,2,'MSWNH-2024-0002','BAR00000002','Patient: Grace Muwonge','Maternity','Available',1,1,1,2,NULL,NULL,1,'2026-08-02 09:02:17','2026-08-02 09:02:17'),
(3,3,'MSWNH-2024-0003','BAR00000003','Patient: Rose Namugenyi','Maternity','Archived',1,2,2,1,NULL,NULL,1,'2026-08-02 09:02:17','2026-08-02 11:07:26'),
(4,4,'MSWNH-2024-0004','BAR00000004','Patient: Esther Nalubega','Maternity','Checked Out',1,2,2,2,NULL,NULL,1,'2026-08-02 09:02:17','2026-08-02 09:02:17'),
(5,5,'MSWNH-2024-0005','BAR00000005','Patient: Jane Akello','Maternity','Available',2,5,1,1,NULL,NULL,1,'2026-08-02 09:02:17','2026-08-02 09:02:17'),
(6,6,'MSWNH-2024-0006','BAR00000006','Patient: John Mukasa','Medical','Available',1,3,1,1,NULL,NULL,1,'2026-08-02 09:02:17','2026-08-02 09:02:17'),
(7,7,'MSWNH-2024-0007','BAR00000007','Patient: David Ssebunya','Medical','Available',1,3,1,1,NULL,NULL,1,'2026-08-02 09:02:17','2026-08-02 09:02:17'),
(8,8,'MSWNH-2024-0008','BAR00000008','Patient: Susan Nantongo','Medical','Requested',1,4,1,1,NULL,NULL,1,'2026-08-02 09:02:17','2026-08-02 09:02:17'),
(9,9,'MSWNH-2024-0009','BAR00000009','Patient: Mary Nakibuka','Maternity','Available',2,6,1,1,NULL,NULL,1,'2026-08-02 09:02:17','2026-08-02 09:02:17'),
(10,10,'MSWNH-2024-0010','BAR00000010','Patient: Alice Nalumansi','Maternity','Available',2,6,1,2,NULL,NULL,1,'2026-08-02 09:02:17','2026-08-02 11:07:16'),
(21,21,'MSWNH-202600001','BAR00000021','Patient: Emma Loic','Medical','Available',1,12,1,1,NULL,NULL,1,'2026-08-02 09:09:56','2026-08-02 11:19:54'),
(22,23,'MSWNH-202600002','BAR00000023','Patient: Sandra Doreen','Medical','Available',2,12,1,1,NULL,NULL,1,'2026-08-02 11:58:08','2026-08-03 07:13:10');
/*!40000 ALTER TABLE `patient_files` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `patients`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `patients` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `hospital_number` varchar(20) NOT NULL,
  `national_id` varchar(20) DEFAULT NULL,
  `passport_number` varchar(20) DEFAULT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `gender` enum('Male','Female','Other') NOT NULL,
  `date_of_birth` date NOT NULL,
  `age` int(3) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `next_of_kin` varchar(100) DEFAULT NULL,
  `next_of_kin_phone` varchar(20) DEFAULT NULL,
  `blood_group` enum('A+','A-','B+','B-','AB+','AB-','O+','O-','Unknown') DEFAULT 'Unknown',
  `allergies` text DEFAULT NULL,
  `insurance_provider` varchar(100) DEFAULT NULL,
  `insurance_number` varchar(50) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `registration_date` date NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `hospital_number` (`hospital_number`),
  UNIQUE KEY `national_id` (`national_id`),
  UNIQUE KEY `passport_number` (`passport_number`),
  KEY `idx_hospital_number` (`hospital_number`),
  KEY `idx_name` (`first_name`,`last_name`),
  KEY `idx_phone` (`phone`),
  KEY `idx_email` (`email`),
  KEY `idx_patients_name_first` (`first_name`),
  KEY `idx_patients_name_last` (`last_name`)
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `patients` WRITE;
/*!40000 ALTER TABLE `patients` DISABLE KEYS */;
INSERT INTO `patients` (`id`, `hospital_number`, `national_id`, `passport_number`, `first_name`, `last_name`, `gender`, `date_of_birth`, `age`, `address`, `phone`, `email`, `next_of_kin`, `next_of_kin_phone`, `blood_group`, `allergies`, `insurance_provider`, `insurance_number`, `photo`, `registration_date`, `is_active`, `created_at`, `updated_at`) VALUES (1,'MSW2024-0001','198501234567','PASSPORT001','Sarah','Nakato','Female','1990-05-15',34,'Plot 23, Kampala Road, Kampala','0755123001','sarah.nakato@email.com','Joseph Nakato','0755123002','O+','None','AAR Insurance','AAR-2024-001',NULL,'2024-01-10',1,'2026-08-02 09:02:17','2026-08-02 09:02:17'),
(2,'MSW2024-0002','198502345678',NULL,'Grace','Muwonge','Female','1988-08-20',36,'Plot 45, Jinja Road, Jinja','0755123003','grace.muwonge@email.com','David Muwonge','0755123004','A+','Penicillin','Sanlam Insurance','SAN-2024-002',NULL,'2024-01-15',1,'2026-08-02 09:02:17','2026-08-02 09:02:17'),
(3,'MSW2024-0003','198503456789','PASSPORT003','Rose','Namugenyi','Female','1992-03-10',32,'Plot 12, Mityana Road, Mityana','0755123005','rose.namugenyi@email.com','Peter Namugenyi','0755123006','B+','None','Britam Insurance','BRI-2024-003',NULL,'2024-01-20',1,'2026-08-02 09:02:17','2026-08-02 09:02:17'),
(4,'MSW2024-0004','198504567890',NULL,'Esther','Nalubega','Female','1995-11-25',29,'Plot 67, Entebbe Road, Entebbe','0755123007','esther.nalubega@email.com','Robert Nalubega','0755123008','AB+','Sulfa Drugs','AAR Insurance','AAR-2024-004',NULL,'2024-02-01',1,'2026-08-02 09:02:17','2026-08-02 09:02:17'),
(5,'MSW2024-0005','198505678901','PASSPORT005','Jane','Akello','Female','1987-07-05',39,'Plot 34, Masaka Road, Masaka','0755123009','jane.akello@email.com','Michael Akello','0755123010','O-','None','Sanlam Insurance','SAN-2024-005',NULL,'2024-02-10',1,'2026-08-02 09:02:17','2026-08-02 10:55:27'),
(6,'MSW2024-0006','198506789012',NULL,'John','Mukasa','Male','1985-09-12',39,'Plot 56, Ggaba Road, Kampala','0755123011','john.mukasa@email.com','Mary Mukasa','0755123012','A+','None','Britam Insurance','BRI-2024-006',NULL,'2024-02-15',1,'2026-08-02 09:02:17','2026-08-02 09:02:17'),
(7,'MSW2024-0007','198507890123','PASSPORT007','David','Ssebunya','Male','1990-12-01',34,'Plot 78, Bombo Road, Kampala','0755123013','david.ssebunya@email.com','Susan Ssebunya','0755123014','B-','Peanuts','AAR Insurance','AAR-2024-007',NULL,'2024-03-01',1,'2026-08-02 09:02:17','2026-08-02 09:02:17'),
(8,'MSW2024-0008','198508901234',NULL,'Susan','Nantongo','Female','1992-04-18',32,'Plot 89, Gayaza Road, Gayaza','0755123015','susan.nantongo@email.com','Henry Nantongo','0755123016','O+','None','Sanlam Insurance','SAN-2024-008',NULL,'2024-03-10',1,'2026-08-02 09:02:17','2026-08-02 09:02:17'),
(9,'MSW2024-0009','198509012345','PASSPORT009','Mary','Nakibuka','Female','1991-06-30',33,'Plot 90, Nansana, Wakiso','0755123017','mary.nakibuka@email.com','Samuel Nakibuka','0755123018','AB-','Latex','Britam Insurance','BRI-2024-009',NULL,'2024-03-15',1,'2026-08-02 09:02:17','2026-08-02 09:02:17'),
(10,'MSW2024-0010','198510123456',NULL,'Alice','Nalumansi','Female','1989-10-22',35,'Plot 100, Mukono Road, Mukono','0755123019','alice.nalumansi@email.com','Charles Nalumansi','0755123020','A-','None','AAR Insurance','AAR-2024-010',NULL,'2024-04-01',1,'2026-08-02 09:02:17','2026-08-02 09:02:17'),
(21,'MSW20260802561','','','Emma','Loic','Female','2006-03-23',20,'','0706131928','moses@ugagritech.ug','','','A+','','','',NULL,'2026-08-02',1,'2026-08-02 09:09:56','2026-08-02 09:09:56'),
(23,'MSW20260802915','354676tr5tuyi','123465754345','Sandra','Doreen','Male','2014-06-13',12,'None','0751067824','namutebisandra@gmail.com','','','A-','','','',NULL,'2026-08-02',1,'2026-08-02 11:58:08','2026-08-02 11:58:08');
/*!40000 ALTER TABLE `patients` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `racks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `racks` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cabinet_id` int(11) NOT NULL,
  `rack_name` varchar(50) NOT NULL,
  `rack_code` varchar(10) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `cabinet_id` (`cabinet_id`),
  CONSTRAINT `racks_ibfk_1` FOREIGN KEY (`cabinet_id`) REFERENCES `cabinets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `racks` WRITE;
/*!40000 ALTER TABLE `racks` DISABLE KEYS */;
INSERT INTO `racks` (`id`, `cabinet_id`, `rack_name`, `rack_code`) VALUES (1,1,'Rack 1','R-1'),
(2,1,'Rack 2','R-2'),
(3,2,'Rack 1','R-1'),
(4,2,'Rack 2','R-2'),
(5,3,'Rack 1','R-1'),
(6,4,'Rack 1','R-1'),
(7,5,'Rack 1','R-1'),
(8,1,'Rack 1','R-1'),
(9,1,'Rack 2','R-2'),
(10,2,'Rack 1','R-1'),
(11,2,'Rack 2','R-2'),
(12,3,'Rack 1','R-1'),
(13,4,'Rack 1','R-1'),
(14,5,'Rack 1','R-1');
/*!40000 ALTER TABLE `racks` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `roles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `role_name` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `role_name` (`role_name`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` (`id`, `role_name`, `description`, `created_at`) VALUES (1,'System Administrator','Full system control with all permissions','2026-08-02 07:32:46'),
(2,'Records Officer','Manage files, tracking, and archiving','2026-08-02 07:32:46'),
(3,'Doctor','Request files and add visit notes','2026-08-02 07:32:46'),
(4,'Nurse','Request and return patient files','2026-08-02 07:32:46'),
(5,'Receptionist','Register patients and search records','2026-08-02 07:32:46'),
(6,'Auditor','Read-only access for compliance checking','2026-08-02 07:32:46');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(50) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `setting_group` varchar(50) DEFAULT 'general',
  `description` text DEFAULT NULL,
  `is_editable` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `setting_group`, `description`, `is_editable`, `created_at`, `updated_at`) VALUES (1,'site_name','MSWNH Records Filing System','general','System display name',1,'2026-08-02 07:32:46','2026-08-03 07:28:07'),
(2,'site_logo','assets/images/logo.png','general','System logo path',1,'2026-08-02 07:32:46','2026-08-03 07:28:07'),
(3,'retention_period','60','archiving','Default retention period in months',1,'2026-08-02 07:32:46','2026-08-03 07:28:07'),
(4,'file_number_prefix','MSWNH-','files','Prefix for file numbers',1,'2026-08-02 07:32:46','2026-08-03 07:28:07'),
(5,'timezone','Africa/Nairobi','general','Default timezone',1,'2026-08-02 07:32:46','2026-08-03 07:28:07'),
(6,'backup_path','../backups/sql/','backup','Path to store database backups',1,'2026-08-02 07:32:46','2026-08-03 07:28:07'),
(7,'backup_frequency','daily','backup','Automatic backup frequency',1,'2026-08-02 07:32:46','2026-08-03 07:28:07'),
(8,'max_login_attempts','5','security','Maximum login attempts before lockout',1,'2026-08-02 07:32:46','2026-08-03 07:28:07'),
(9,'session_timeout','30','security','Session timeout in minutes',1,'2026-08-02 07:32:46','2026-08-03 07:28:07'),
(10,'date_format','Y-m-d','general','Date display format',1,'2026-08-02 07:32:46','2026-08-03 07:28:07'),
(11,'notification_enabled','1','notifications','Enable/disable notifications',1,'2026-08-02 07:32:46','2026-08-03 07:28:07'),
(12,'system_version','1.0.0','general','System version number',1,'2026-08-02 09:04:15','2026-08-03 07:28:07'),
(13,'maintenance_mode','0','general','Enable maintenance mode (0=off, 1=on)',1,'2026-08-02 09:04:15','2026-08-03 07:28:07'),
(14,'auto_archive_days','365','archiving','Auto-archive files after X days of inactivity',1,'2026-08-02 09:04:15','2026-08-03 07:28:07'),
(15,'max_file_requests','5','files','Maximum file requests per user per day',1,'2026-08-02 09:04:15','2026-08-03 07:28:07');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `shelves`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `shelves` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `rack_id` int(11) NOT NULL,
  `shelf_name` varchar(50) NOT NULL,
  `shelf_code` varchar(10) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `rack_id` (`rack_id`),
  CONSTRAINT `shelves_ibfk_1` FOREIGN KEY (`rack_id`) REFERENCES `racks` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `shelves` WRITE;
/*!40000 ALTER TABLE `shelves` DISABLE KEYS */;
INSERT INTO `shelves` (`id`, `rack_id`, `shelf_name`, `shelf_code`) VALUES (1,1,'Shelf 1','SH-1'),
(2,1,'Shelf 2','SH-2'),
(3,2,'Shelf 1','SH-1'),
(4,2,'Shelf 2','SH-2'),
(5,3,'Shelf 1','SH-1'),
(6,4,'Shelf 1','SH-1'),
(7,5,'Shelf 1','SH-1'),
(8,1,'Shelf 1','SH-1'),
(9,1,'Shelf 2','SH-2'),
(10,2,'Shelf 1','SH-1'),
(11,2,'Shelf 2','SH-2'),
(12,3,'Shelf 1','SH-1'),
(13,4,'Shelf 1','SH-1'),
(14,5,'Shelf 1','SH-1');
/*!40000 ALTER TABLE `shelves` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `storage_rooms`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `storage_rooms` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `room_name` varchar(50) NOT NULL,
  `room_code` varchar(10) NOT NULL,
  `description` text DEFAULT NULL,
  `capacity` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `room_code` (`room_code`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `storage_rooms` WRITE;
/*!40000 ALTER TABLE `storage_rooms` DISABLE KEYS */;
INSERT INTO `storage_rooms` (`id`, `room_name`, `room_code`, `description`, `capacity`, `is_active`) VALUES (1,'Main Records Room','MR-01','Primary records storage',0,1),
(2,'Archive Room-01','AR-01','Archived records storage',0,1),
(3,'Secure Storage','SS-01','Locked storage for confidential records',200,1),
(4,'Satellite Records','SR-01','Satellite office records storage',150,1),
(11,'Library Info','L-I','N/A',700,1);
/*!40000 ALTER TABLE `storage_rooms` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role_id` int(11) NOT NULL,
  `department_id` int(11) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `last_login` datetime DEFAULT NULL,
  `remember_token` varchar(255) DEFAULT NULL,
  `reset_token` varchar(255) DEFAULT NULL,
  `reset_token_expiry` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  KEY `role_id` (`role_id`),
  KEY `department_id` (`department_id`),
  CONSTRAINT `users_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`),
  CONSTRAINT `users_ibfk_2` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` (`id`, `username`, `password`, `full_name`, `email`, `phone`, `role_id`, `department_id`, `is_active`, `last_login`, `remember_token`, `reset_token`, `reset_token_expiry`, `created_at`, `updated_at`) VALUES (1,'admin','$2y$12$ZQE4nkwfMOeg6279RD7/m.G.fLtXoXZNfWAq3Im4vJVZzs94gz3.u','System Administrator','admin@mswnh.ug',NULL,1,NULL,1,'2026-08-03 10:12:13',NULL,NULL,NULL,'2026-08-02 07:32:46','2026-08-03 07:12:13'),
(2,'records','$2y$10$eImiTXuWVxfM37uY4JANjO/.K8bF5MqQfZ.9ZvZ1qLrT5P2M6QvW','Records Officer','records@mswnh.ug',NULL,2,12,1,NULL,NULL,NULL,NULL,'2026-08-02 07:32:46','2026-08-02 07:32:46'),
(3,'doctor','$2y$10$eImiTXuWVxfM37uY4JANjO/.K8bF5MqQfZ.9ZvZ1qLrT5P2M6QvW','Dr. Sarah Johnson','sarah.j@mswnh.ug',NULL,3,1,1,NULL,NULL,NULL,NULL,'2026-08-02 07:32:46','2026-08-02 07:32:46'),
(4,'nurse','$2y$10$eImiTXuWVxfM37uY4JANjO/.K8bF5MqQfZ.9ZvZ1qLrT5P2M6QvW','Nurse Mary Williams','mary.w@mswnh.ug',NULL,4,2,1,NULL,NULL,NULL,NULL,'2026-08-02 07:32:46','2026-08-02 07:32:46'),
(5,'reception','$2y$10$eImiTXuWVxfM37uY4JANjO/.K8bF5MqQfZ.9ZvZ1qLrT5P2M6QvW','Jane Receptionist','jane.r@mswnh.ug',NULL,5,12,1,NULL,NULL,NULL,NULL,'2026-08-02 07:32:46','2026-08-02 07:32:46'),
(6,'pharmacist','$2y$10$eImiTXuWVxfM37uY4JANjO/.K8bF5MqQfZ.9ZvZ1qLrT5P2M6QvW','John Pharmacist','john.p@mswnh.ug','0755123456',2,10,1,NULL,NULL,NULL,NULL,'2026-08-02 09:02:17','2026-08-02 09:02:17'),
(7,'labtech','$2y$10$eImiTXuWVxfM37uY4JANjO/.K8bF5MqQfZ.9ZvZ1qLrT5P2M6QvW','Mary Technician','mary.t@mswnh.ug','0755123457',2,11,1,NULL,NULL,NULL,NULL,'2026-08-02 09:02:17','2026-08-02 09:02:17'),
(8,'auditor1','$2y$10$eImiTXuWVxfM37uY4JANjO/.K8bF5MqQfZ.9ZvZ1qLrT5P2M6QvW','Peter Auditor','peter.a@mswnh.ug','0755123458',6,12,1,NULL,NULL,NULL,NULL,'2026-08-02 09:02:17','2026-08-02 09:02:17'),
(12,'demo','$2y$12$SOzV0M60HINxoYZXTSBKnOFLKhaeOyuBMsITiWgYKuCbtIVTgvV2a','Demo user','demo@ug.ug','08686756464',2,1,1,'2026-08-02 14:53:42',NULL,NULL,NULL,'2026-08-02 11:53:28','2026-08-02 11:53:42'),
(13,'Dzziwa','$2y$12$XU/8nRYTS6pZYjgIXzmlROgvNi5/TEb0MvqtBGfPR7/e//nbYs/gq','Daniel Zziwa','','',2,NULL,1,'2026-08-02 15:14:07',NULL,NULL,NULL,'2026-08-02 12:13:35','2026-08-02 12:14:07');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `vw_active_patients`;
/*!50001 DROP VIEW IF EXISTS `vw_active_patients`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
/*!50001 CREATE VIEW `vw_active_patients` AS SELECT
 1 AS `id`,
  1 AS `first_name`,
  1 AS `last_name`,
  1 AS `hospital_number`,
  1 AS `gender`,
  1 AS `age`,
  1 AS `phone`,
  1 AS `file_number`,
  1 AS `file_status`,
  1 AS `request_count` */;
SET character_set_client = @saved_cs_client;
DROP TABLE IF EXISTS `vw_delivery_summary`;
/*!50001 DROP VIEW IF EXISTS `vw_delivery_summary`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
/*!50001 CREATE VIEW `vw_delivery_summary` AS SELECT
 1 AS `mother_id`,
  1 AS `mother_first_name`,
  1 AS `mother_last_name`,
  1 AS `delivery_type`,
  1 AS `actual_delivery_date`,
  1 AS `baby_count`,
  1 AS `avg_birth_weight` */;
SET character_set_client = @saved_cs_client;
DROP TABLE IF EXISTS `vw_department_activity`;
/*!50001 DROP VIEW IF EXISTS `vw_department_activity`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
/*!50001 CREATE VIEW `vw_department_activity` AS SELECT
 1 AS `dept_name`,
  1 AS `request_count`,
  1 AS `movement_count` */;
SET character_set_client = @saved_cs_client;
DROP TABLE IF EXISTS `vw_file_status_summary`;
/*!50001 DROP VIEW IF EXISTS `vw_file_status_summary`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
/*!50001 CREATE VIEW `vw_file_status_summary` AS SELECT
 1 AS `status`,
  1 AS `count`,
  1 AS `date` */;
SET character_set_client = @saved_cs_client;
DROP TABLE IF EXISTS `vw_mother_baby_summary`;
/*!50001 DROP VIEW IF EXISTS `vw_mother_baby_summary`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
/*!50001 CREATE VIEW `vw_mother_baby_summary` AS SELECT
 1 AS `mother_id`,
  1 AS `mother_first_name`,
  1 AS `mother_last_name`,
  1 AS `baby_count`,
  1 AS `first_baby_dob`,
  1 AS `last_baby_dob` */;
SET character_set_client = @saved_cs_client;
/*!50001 DROP VIEW IF EXISTS `vw_active_patients`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_unicode_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `vw_active_patients` AS select `p`.`id` AS `id`,`p`.`first_name` AS `first_name`,`p`.`last_name` AS `last_name`,`p`.`hospital_number` AS `hospital_number`,`p`.`gender` AS `gender`,`p`.`age` AS `age`,`p`.`phone` AS `phone`,`pf`.`file_number` AS `file_number`,`pf`.`status` AS `file_status`,count(distinct `fr`.`id`) AS `request_count` from ((`patients` `p` left join `patient_files` `pf` on(`p`.`id` = `pf`.`patient_id`)) left join `file_requests` `fr` on(`pf`.`id` = `fr`.`file_id`)) where `p`.`is_active` = 1 group by `p`.`id` */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!50001 DROP VIEW IF EXISTS `vw_delivery_summary`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_unicode_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `vw_delivery_summary` AS select `m`.`id` AS `mother_id`,`p`.`first_name` AS `mother_first_name`,`p`.`last_name` AS `mother_last_name`,`m`.`delivery_type` AS `delivery_type`,`m`.`actual_delivery_date` AS `actual_delivery_date`,count(`b`.`id`) AS `baby_count`,avg(`b`.`birth_weight`) AS `avg_birth_weight` from ((`mothers` `m` join `patients` `p` on(`m`.`patient_id` = `p`.`id`)) left join `babies` `b` on(`m`.`id` = `b`.`mother_id`)) where `m`.`actual_delivery_date` is not null group by `m`.`id` */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!50001 DROP VIEW IF EXISTS `vw_department_activity`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_unicode_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `vw_department_activity` AS select `d`.`dept_name` AS `dept_name`,count(distinct `fr`.`id`) AS `request_count`,count(distinct `fm`.`id`) AS `movement_count` from ((`departments` `d` left join `file_requests` `fr` on(`d`.`id` = `fr`.`department_id`)) left join `file_movements` `fm` on(`d`.`id` = `fm`.`to_department_id`)) where `d`.`is_active` = 1 group by `d`.`id` */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!50001 DROP VIEW IF EXISTS `vw_file_status_summary`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_unicode_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `vw_file_status_summary` AS select `patient_files`.`status` AS `status`,count(0) AS `count`,cast(`patient_files`.`created_at` as date) AS `date` from `patient_files` group by `patient_files`.`status`,cast(`patient_files`.`created_at` as date) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!50001 DROP VIEW IF EXISTS `vw_mother_baby_summary`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_unicode_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `vw_mother_baby_summary` AS select `m`.`id` AS `mother_id`,`p`.`first_name` AS `mother_first_name`,`p`.`last_name` AS `mother_last_name`,count(`b`.`id`) AS `baby_count`,min(`b`.`date_of_birth`) AS `first_baby_dob`,max(`b`.`date_of_birth`) AS `last_baby_dob` from ((`mothers` `m` join `patients` `p` on(`m`.`patient_id` = `p`.`id`)) left join `babies` `b` on(`m`.`id` = `b`.`mother_id`)) group by `m`.`id` */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*M!100616 SET NOTE_VERBOSITY=@OLD_NOTE_VERBOSITY */;

