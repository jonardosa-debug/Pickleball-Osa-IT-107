-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: pickleball_secure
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
-- Table structure for table `activity_log`
--

DROP TABLE IF EXISTS `activity_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `activity_log` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `event_type` varchar(40) NOT NULL,
  `username_typed` varchar(100) DEFAULT NULL,
  `user_id` char(9) DEFAULT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` varchar(500) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_log_event` (`event_type`,`created_at`),
  KEY `idx_log_created` (`created_at`),
  KEY `idx_log_ip` (`ip_address`,`created_at`),
  KEY `idx_log_username` (`username_typed`,`created_at`),
  KEY `idx_log_user` (`user_id`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=197 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activity_log`
--

LOCK TABLES `activity_log` WRITE;
/*!40000 ALTER TABLE `activity_log` DISABLE KEYS */;
INSERT INTO `activity_log` VALUES (1,'LOGIN_FAILED','jdelacruz','2023-0147','192.168.50.7','Mozilla/5.0 (Windows NT 10.0; Win64; x64) DemoBrowser/1.0','demo: password guessing','2026-11-15 01:39:14'),(2,'LOGIN_FAILED','mreyes','2023-0148','192.168.50.7','Mozilla/5.0 (Windows NT 10.0; Win64; x64) DemoBrowser/1.0','demo: password guessing','2026-11-15 02:39:14'),(3,'LOGIN_FAILED','admin','0000-0001','192.168.50.7','Mozilla/5.0 (Windows NT 10.0; Win64; x64) DemoBrowser/1.0','demo: password guessing','2026-11-15 03:39:14'),(4,'LOGIN_FAILED','jdelacruz','2023-0147','192.168.50.7','Mozilla/5.0 (Windows NT 10.0; Win64; x64) DemoBrowser/1.0','demo: password guessing','2026-11-15 04:39:14'),(5,'LOGIN_FAILED','mreyes','2023-0148','192.168.50.7','Mozilla/5.0 (Windows NT 10.0; Win64; x64) DemoBrowser/1.0','demo: password guessing','2026-11-15 05:39:14'),(6,'LOGIN_FAILED','admin','0000-0001','192.168.50.7','Mozilla/5.0 (Windows NT 10.0; Win64; x64) DemoBrowser/1.0','demo: password guessing','2026-11-15 06:39:14'),(7,'LOGIN_FAILED','jdelacruz','2023-0147','192.168.50.7','Mozilla/5.0 (Windows NT 10.0; Win64; x64) DemoBrowser/1.0','demo: password guessing','2026-11-15 07:39:14'),(8,'LOGIN_FAILED','mreyes','2023-0148','192.168.50.7','Mozilla/5.0 (Windows NT 10.0; Win64; x64) DemoBrowser/1.0','demo: password guessing','2026-11-15 08:39:14'),(9,'LOGIN_FAILED','admin','0000-0001','192.168.50.7','Mozilla/5.0 (Windows NT 10.0; Win64; x64) DemoBrowser/1.0','demo: password guessing','2026-11-15 09:39:14'),(10,'LOGIN_FAILED','jdelacruz','2023-0147','192.168.50.7','Mozilla/5.0 (Windows NT 10.0; Win64; x64) DemoBrowser/1.0','demo: password guessing','2026-11-15 10:39:14'),(11,'LOGIN_FAILED','mreyes','2023-0148','192.168.50.7','Mozilla/5.0 (Windows NT 10.0; Win64; x64) DemoBrowser/1.0','demo: password guessing','2026-11-15 11:39:14'),(12,'LOGIN_FAILED','admin','0000-0001','192.168.50.7','Mozilla/5.0 (Windows NT 10.0; Win64; x64) DemoBrowser/1.0','demo: password guessing','2026-11-15 12:39:14'),(13,'LOGIN_FAILED','jdelacruz','2023-0147','192.168.50.7','Mozilla/5.0 (Windows NT 10.0; Win64; x64) DemoBrowser/1.0','demo: password guessing','2026-11-15 13:39:14'),(14,'LOGIN_FAILED','mreyes','2023-0148','192.168.50.7','Mozilla/5.0 (Windows NT 10.0; Win64; x64) DemoBrowser/1.0','demo: password guessing','2026-11-15 14:39:14'),(15,'LOGIN_FAILED','admin','0000-0001','192.168.50.7','Mozilla/5.0 (Windows NT 10.0; Win64; x64) DemoBrowser/1.0','demo: password guessing','2026-11-15 15:39:14'),(16,'LOGIN_FAILED','jdelacruz','2023-0147','192.168.50.7','Mozilla/5.0 (Windows NT 10.0; Win64; x64) DemoBrowser/1.0','demo: password guessing','2026-11-15 16:39:14'),(17,'LOGIN_FAILED','mreyes','2023-0148','192.168.50.8','Mozilla/5.0 (Windows NT 10.0; Win64; x64) DemoBrowser/1.0','demo: targeted attack','2026-11-15 15:39:14'),(18,'LOGIN_FAILED','mreyes','2023-0148','192.168.50.8','Mozilla/5.0 (Windows NT 10.0; Win64; x64) DemoBrowser/1.0','demo: targeted attack','2026-11-15 15:29:14'),(19,'LOGIN_FAILED','mreyes','2023-0148','192.168.50.8','Mozilla/5.0 (Windows NT 10.0; Win64; x64) DemoBrowser/1.0','demo: targeted attack','2026-11-15 15:19:14'),(20,'LOGIN_FAILED','mreyes','2023-0148','192.168.50.8','Mozilla/5.0 (Windows NT 10.0; Win64; x64) DemoBrowser/1.0','demo: targeted attack','2026-11-15 15:09:14'),(21,'LOGIN_FAILED','mreyes','2023-0148','192.168.50.9','Mozilla/5.0 (Windows NT 10.0; Win64; x64) DemoBrowser/1.0','demo: targeted attack','2026-11-15 15:39:14'),(22,'LOGIN_FAILED','mreyes','2023-0148','192.168.50.9','Mozilla/5.0 (Windows NT 10.0; Win64; x64) DemoBrowser/1.0','demo: targeted attack','2026-11-15 15:29:14'),(23,'LOGIN_FAILED','mreyes','2023-0148','192.168.50.9','Mozilla/5.0 (Windows NT 10.0; Win64; x64) DemoBrowser/1.0','demo: targeted attack','2026-11-15 15:19:14'),(24,'LOGIN_FAILED','mreyes','2023-0148','192.168.50.9','Mozilla/5.0 (Windows NT 10.0; Win64; x64) DemoBrowser/1.0','demo: targeted attack','2026-11-15 15:09:14'),(25,'OTP_FAILED',NULL,'2023-0148','192.168.50.9','Mozilla/5.0 (Windows NT 10.0; Win64; x64) DemoBrowser/1.0','demo: wrong login OTP (attempt 1)','2026-11-15 17:20:00'),(26,'OTP_FAILED',NULL,'2023-0148','192.168.50.9','Mozilla/5.0 (Windows NT 10.0; Win64; x64) DemoBrowser/1.0','demo: wrong login OTP (attempt 2)','2026-11-15 17:21:00'),(27,'OTP_FAILED',NULL,'2023-0148','192.168.50.9','Mozilla/5.0 (Windows NT 10.0; Win64; x64) DemoBrowser/1.0','demo: wrong login OTP (attempt 3)','2026-11-15 17:22:00'),(28,'OTP_FAILED',NULL,'2023-0148','192.168.50.9','Mozilla/5.0 (Windows NT 10.0; Win64; x64) DemoBrowser/1.0','demo: wrong login OTP (attempt 4)','2026-11-15 17:23:00'),(29,'OTP_FAILED',NULL,'2023-0148','192.168.50.9','Mozilla/5.0 (Windows NT 10.0; Win64; x64) DemoBrowser/1.0','demo: wrong login OTP (attempt 5)','2026-11-15 17:24:00'),(30,'LOGIN_SUCCESS','mreyes','2023-0148','192.168.50.9','Mozilla/5.0 (Windows NT 10.0; Win64; x64) DemoBrowser/1.0','demo: off-hours log-in','2026-11-15 02:15:00'),(31,'LOGIN_SUCCESS','jdelacruz','2023-0147','192.168.50.20','Mozilla/5.0 (Windows NT 10.0; Win64; x64) DemoBrowser/1.0','demo: normal log-in','2026-11-15 09:20:00'),(32,'LOGIN_SUCCESS','jdelacruz','2023-0147','192.168.50.20','Mozilla/5.0 (Windows NT 10.0; Win64; x64) DemoBrowser/1.0','demo: normal log-in','2026-11-15 12:20:00'),(33,'LOGIN_SUCCESS','jdelacruz','2023-0147','192.168.50.20','Mozilla/5.0 (Windows NT 10.0; Win64; x64) DemoBrowser/1.0','demo: normal log-in','2026-11-15 15:20:00'),(34,'CSRF_REJECTED','someone',NULL,'127.0.0.1','Unknown','Missing or invalid CSRF token.','2026-11-15 17:40:34'),(35,'CAPTCHA_FAILED','smoke4c2ae26',NULL,'127.0.0.1','Unknown','Registration CAPTCHA failed.','2026-11-15 17:40:34'),(36,'CAPTCHA_FAILED','smoke4c2ae26',NULL,'127.0.0.1','Unknown','Log-in CAPTCHA failed.','2026-11-15 17:40:34'),(37,'CAPTCHA_FAILED','smoke4c2ae26',NULL,'127.0.0.1','Unknown','Log-in CAPTCHA failed.','2026-11-15 17:40:35'),(38,'CAPTCHA_FAILED','smoke4c2ae26',NULL,'127.0.0.1','Unknown','Log-in CAPTCHA failed.','2026-11-15 17:40:35'),(39,'CAPTCHA_FAILED','smoke4c2ae26',NULL,'127.0.0.1','Unknown','Log-in CAPTCHA failed.','2026-11-15 17:40:35'),(40,'CAPTCHA_FAILED','smoke4c2ae26',NULL,'127.0.0.1','Unknown','Log-in CAPTCHA failed.','2026-11-15 17:40:35'),(41,'CAPTCHA_FAILED','admin',NULL,'127.0.0.1','Unknown','Log-in CAPTCHA failed.','2026-11-15 17:40:35'),(42,'CAPTCHA_FAILED','smoke4c2ae26',NULL,'127.0.0.1','Unknown','Forgot-password CAPTCHA failed.','2026-11-15 17:40:35'),(43,'CSRF_REJECTED','someone',NULL,'127.0.0.1','Unknown','Missing or invalid CSRF token.','2026-11-15 17:41:40'),(44,'REGISTERED','smoke65d8463','9280-9294','127.0.0.1','Unknown','Account created; email not yet verified.','2026-11-15 17:41:41'),(45,'OTP_SENT','smoke65d8463','9280-9294','127.0.0.1','Unknown','Purpose: register','2026-11-15 17:41:41'),(46,'OTP_FAILED',NULL,'9280-9294','127.0.0.1','Unknown','Wrong register OTP (attempt 1)','2026-11-15 17:41:41'),(47,'ACCOUNT_VERIFIED','smoke65d8463','9280-9294','127.0.0.1','Unknown','Registration OTP accepted.','2026-11-15 17:41:41'),(48,'CAPTCHA_FAILED','smoke65d8463',NULL,'127.0.0.1','Unknown','Log-in CAPTCHA failed.','2026-11-15 17:41:41'),(49,'LOGIN_FAILED','smoke65d8463','9280-9294','127.0.0.1','Unknown','Wrong username or password.','2026-11-15 17:41:42'),(50,'LOGIN_FAILED','smoke65d8463','9280-9294','127.0.0.1','Unknown','Wrong username or password.','2026-11-15 17:41:42'),(51,'LOCKOUT_TIER_1','smoke65d8463','9280-9294','127.0.0.1','Unknown','Failed attempts: 3','2026-11-15 17:41:42'),(52,'ALERT_EMAIL_SENT','smoke65d8463','9280-9294','127.0.0.1','Unknown','Lockout tier 1','2026-11-15 17:41:42'),(53,'LOGIN_FAILED','smoke65d8463','9280-9294','127.0.0.1','Unknown','Wrong username or password.','2026-11-15 17:41:42'),(54,'OTP_SENT','smoke65d8463','9280-9294','127.0.0.1','Unknown','Purpose: login','2026-11-15 17:42:02'),(55,'OTP_FAILED',NULL,'9280-9294','127.0.0.1','Unknown','Wrong login OTP (attempt 1)','2026-11-15 17:42:03'),(56,'LOGIN_SUCCESS','smoke65d8463','9280-9294','127.0.0.1','Unknown','Password and log-in OTP accepted.','2026-11-15 17:42:03'),(57,'ADMIN_ACCESS_DENIED','smoke65d8463','9280-9294','127.0.0.1','Unknown','Non-admin tried to open the dashboard.','2026-11-15 17:42:03'),(58,'ADMIN_ACCESS_DENIED','smoke65d8463','9280-9294','127.0.0.1','Unknown','Non-admin tried to open the dashboard JSON endpoint.','2026-11-15 17:42:03'),(59,'LOGOUT','smoke65d8463','9280-9294','127.0.0.1','Unknown','User logged out.','2026-11-15 17:42:03'),(60,'OTP_SENT','admin','0000-0001','127.0.0.1','Unknown','Purpose: login','2026-11-15 17:42:03'),(61,'LOGIN_SUCCESS','admin','0000-0001','127.0.0.1','Unknown','Password and log-in OTP accepted.','2026-11-15 17:42:03'),(62,'ADMIN_VIEWED_DASHBOARD','admin','0000-0001','127.0.0.1','Unknown','Admin opened the monitoring dashboard.','2026-11-15 17:42:03'),(63,'LOGOUT','admin','0000-0001','127.0.0.1','Unknown','User logged out.','2026-11-15 17:42:04'),(64,'RESET_REQUESTED','smoke65d8463','9280-9294','127.0.0.1','Unknown','Forgot-password flow started.','2026-11-15 17:42:04'),(65,'OTP_SENT','smoke65d8463','9280-9294','127.0.0.1','Unknown','Purpose: reset','2026-11-15 17:42:04'),(66,'CSRF_REJECTED','someone',NULL,'127.0.0.1','Unknown','Missing or invalid CSRF token.','2026-11-15 17:43:09'),(67,'REGISTERED','smoke1497839','5335-6241','127.0.0.1','Unknown','Account created; email not yet verified.','2026-11-15 17:43:10'),(68,'OTP_SENT','smoke1497839','5335-6241','127.0.0.1','Unknown','Purpose: register','2026-11-15 17:43:10'),(69,'OTP_FAILED',NULL,'5335-6241','127.0.0.1','Unknown','Wrong register OTP (attempt 1)','2026-11-15 17:43:10'),(70,'ACCOUNT_VERIFIED','smoke1497839','5335-6241','127.0.0.1','Unknown','Registration OTP accepted.','2026-11-15 17:43:10'),(71,'CAPTCHA_FAILED','smoke1497839',NULL,'127.0.0.1','Unknown','Log-in CAPTCHA failed.','2026-11-15 17:43:10'),(72,'LOGIN_FAILED','smoke1497839','5335-6241','127.0.0.1','Unknown','Wrong username or password.','2026-11-15 17:43:10'),(73,'LOGIN_FAILED','smoke1497839','5335-6241','127.0.0.1','Unknown','Wrong username or password.','2026-11-15 17:43:10'),(74,'LOCKOUT_TIER_1','smoke1497839','5335-6241','127.0.0.1','Unknown','Failed attempts: 3','2026-11-15 17:43:10'),(75,'ALERT_EMAIL_SENT','smoke1497839','5335-6241','127.0.0.1','Unknown','Lockout tier 1','2026-11-15 17:43:10'),(76,'LOGIN_FAILED','smoke1497839','5335-6241','127.0.0.1','Unknown','Wrong username or password.','2026-11-15 17:43:10'),(77,'OTP_SENT','smoke1497839','5335-6241','127.0.0.1','Unknown','Purpose: login','2026-11-15 17:43:31'),(78,'OTP_FAILED',NULL,'5335-6241','127.0.0.1','Unknown','Wrong login OTP (attempt 1)','2026-11-15 17:43:31'),(79,'LOGIN_SUCCESS','smoke1497839','5335-6241','127.0.0.1','Unknown','Password and log-in OTP accepted.','2026-11-15 17:43:31'),(80,'ADMIN_ACCESS_DENIED','smoke1497839','5335-6241','127.0.0.1','Unknown','Non-admin tried to open the dashboard.','2026-11-15 17:43:31'),(81,'ADMIN_ACCESS_DENIED','smoke1497839','5335-6241','127.0.0.1','Unknown','Non-admin tried to open the dashboard JSON endpoint.','2026-11-15 17:43:31'),(82,'LOGOUT','smoke1497839','5335-6241','127.0.0.1','Unknown','User logged out.','2026-11-15 17:43:31'),(83,'OTP_SENT','admin','0000-0001','127.0.0.1','Unknown','Purpose: login','2026-11-15 17:43:31'),(84,'LOGIN_SUCCESS','admin','0000-0001','127.0.0.1','Unknown','Password and log-in OTP accepted.','2026-11-15 17:43:32'),(85,'ADMIN_VIEWED_DASHBOARD','admin','0000-0001','127.0.0.1','Unknown','Admin opened the monitoring dashboard.','2026-11-15 17:43:32'),(86,'LOGOUT','admin','0000-0001','127.0.0.1','Unknown','User logged out.','2026-11-15 17:43:32'),(87,'RESET_REQUESTED','smoke1497839','5335-6241','127.0.0.1','Unknown','Forgot-password flow started.','2026-11-15 17:43:32'),(88,'OTP_SENT','smoke1497839','5335-6241','127.0.0.1','Unknown','Purpose: reset','2026-11-15 17:43:32'),(89,'PASSWORD_CHANGED','smoke1497839','5335-6241','127.0.0.1','Unknown','Password reset completed.','2026-11-15 17:43:32'),(90,'ALERT_EMAIL_SENT','smoke1497839','5335-6241','127.0.0.1','Unknown','Password changed alert','2026-11-15 17:43:33'),(91,'CSRF_REJECTED','someone',NULL,'127.0.0.1','Unknown','Missing or invalid CSRF token.','2026-11-15 17:44:13'),(92,'REGISTERED','smoke3850e52','3935-7919','127.0.0.1','Unknown','Account created; email not yet verified.','2026-11-15 17:44:14'),(93,'OTP_SENT','smoke3850e52','3935-7919','127.0.0.1','Unknown','Purpose: register','2026-11-15 17:44:14'),(94,'OTP_FAILED',NULL,'3935-7919','127.0.0.1','Unknown','Wrong register OTP (attempt 1)','2026-11-15 17:44:14'),(95,'ACCOUNT_VERIFIED','smoke3850e52','3935-7919','127.0.0.1','Unknown','Registration OTP accepted.','2026-11-15 17:44:14'),(96,'CAPTCHA_FAILED','smoke3850e52',NULL,'127.0.0.1','Unknown','Log-in CAPTCHA failed.','2026-11-15 17:44:14'),(97,'LOGIN_FAILED','smoke3850e52','3935-7919','127.0.0.1','Unknown','Wrong username or password.','2026-11-15 17:44:14'),(98,'LOGIN_FAILED','smoke3850e52','3935-7919','127.0.0.1','Unknown','Wrong username or password.','2026-11-15 17:44:14'),(99,'LOCKOUT_TIER_1','smoke3850e52','3935-7919','127.0.0.1','Unknown','Failed attempts: 3','2026-11-15 17:44:15'),(100,'ALERT_EMAIL_SENT','smoke3850e52','3935-7919','127.0.0.1','Unknown','Lockout tier 1','2026-11-15 17:44:15'),(101,'LOGIN_FAILED','smoke3850e52','3935-7919','127.0.0.1','Unknown','Wrong username or password.','2026-11-15 17:44:15'),(102,'OTP_SENT','smoke3850e52','3935-7919','127.0.0.1','Unknown','Purpose: login','2026-11-15 17:44:35'),(103,'OTP_FAILED',NULL,'3935-7919','127.0.0.1','Unknown','Wrong login OTP (attempt 1)','2026-11-15 17:44:35'),(104,'LOGIN_SUCCESS','smoke3850e52','3935-7919','127.0.0.1','Unknown','Password and log-in OTP accepted.','2026-11-15 17:44:35'),(105,'ADMIN_ACCESS_DENIED','smoke3850e52','3935-7919','127.0.0.1','Unknown','Non-admin tried to open the dashboard.','2026-11-15 17:44:35'),(106,'ADMIN_ACCESS_DENIED','smoke3850e52','3935-7919','127.0.0.1','Unknown','Non-admin tried to open the dashboard JSON endpoint.','2026-11-15 17:44:35'),(107,'LOGOUT','smoke3850e52','3935-7919','127.0.0.1','Unknown','User logged out.','2026-11-15 17:44:35'),(108,'OTP_SENT','admin','0000-0001','127.0.0.1','Unknown','Purpose: login','2026-11-15 17:44:36'),(109,'LOGIN_SUCCESS','admin','0000-0001','127.0.0.1','Unknown','Password and log-in OTP accepted.','2026-11-15 17:44:36'),(110,'ADMIN_VIEWED_DASHBOARD','admin','0000-0001','127.0.0.1','Unknown','Admin opened the monitoring dashboard.','2026-11-15 17:44:36'),(111,'LOGOUT','admin','0000-0001','127.0.0.1','Unknown','User logged out.','2026-11-15 17:44:36'),(112,'RESET_REQUESTED','smoke3850e52','3935-7919','127.0.0.1','Unknown','Forgot-password flow started.','2026-11-15 17:44:36'),(113,'OTP_SENT','smoke3850e52','3935-7919','127.0.0.1','Unknown','Purpose: reset','2026-11-15 17:44:36'),(114,'PASSWORD_CHANGED','smoke3850e52','3935-7919','127.0.0.1','Unknown','Password reset completed.','2026-11-15 17:44:37'),(115,'ALERT_EMAIL_SENT','smoke3850e52','3935-7919','127.0.0.1','Unknown','Password changed alert','2026-11-15 17:44:37'),(116,'CSRF_REJECTED','jdelacruz',NULL,'127.0.0.1','Unknown','Missing or invalid CSRF token.','2026-11-15 17:46:51'),(117,'CAPTCHA_FAILED','jdelacruz',NULL,'127.0.0.1','Unknown','Log-in CAPTCHA failed.','2026-11-15 17:46:51'),(118,'LOGIN_FAILED','nonexistentuser',NULL,'127.0.0.1','Unknown','Wrong username or password.','2026-11-15 17:46:51'),(119,'LOGIN_FAILED','jdelacruz','2023-0147','127.0.0.1','Unknown','Wrong username or password.','2026-11-15 17:46:51'),(120,'LOGIN_FAILED','admin\' OR \'1\'=\'1',NULL,'127.0.0.1','Unknown','Wrong username or password.','2026-11-15 17:46:51'),(121,'OTP_SENT','jdelacruz','2023-0147','127.0.0.1','Unknown','Purpose: login','2026-11-15 17:46:51'),(122,'LOGIN_SUCCESS','jdelacruz','2023-0147','127.0.0.1','Unknown','Password and log-in OTP accepted.','2026-11-15 17:46:51'),(123,'ADMIN_ACCESS_DENIED','jdelacruz','2023-0147','127.0.0.1','Unknown','Non-admin tried to open the dashboard.','2026-11-15 17:46:51'),(124,'ADMIN_ACCESS_DENIED','jdelacruz','2023-0147','127.0.0.1','Unknown','Non-admin tried to open the dashboard JSON endpoint.','2026-11-15 17:46:51'),(125,'LOGOUT','jdelacruz','2023-0147','127.0.0.1','Unknown','User logged out.','2026-11-15 17:46:51'),(126,'OTP_SENT','admin','0000-0001','127.0.0.1','Unknown','Purpose: login','2026-11-15 17:46:52'),(127,'LOGIN_SUCCESS','admin','0000-0001','127.0.0.1','Unknown','Password and log-in OTP accepted.','2026-11-15 17:46:52'),(128,'ADMIN_VIEWED_DASHBOARD','admin','0000-0001','127.0.0.1','Unknown','Admin opened the monitoring dashboard.','2026-11-15 17:46:52'),(129,'LOGOUT','admin','0000-0001','127.0.0.1','Unknown','User logged out.','2026-11-15 17:46:52'),(130,'LOGIN_FAILED','jdelacruz','2023-0147','127.0.0.1','Unknown','Wrong username or password.','2026-11-15 17:46:52'),(131,'LOGIN_FAILED','jdelacruz','2023-0147','127.0.0.1','Unknown','Wrong username or password.','2026-11-15 17:46:52'),(132,'LOCKOUT_TIER_1','jdelacruz','2023-0147','127.0.0.1','Unknown','Failed attempts: 3','2026-11-15 17:46:52'),(133,'ALERT_EMAIL_SENT','jdelacruz','2023-0147','127.0.0.1','Unknown','Lockout tier 1','2026-11-15 17:46:52'),(134,'LOGIN_FAILED','jdelacruz','2023-0147','127.0.0.1','Unknown','Wrong username or password.','2026-11-15 17:46:52'),(135,'LOGIN_FAILED','<script>alert(1)</script>',NULL,'127.0.0.1','Unknown','Wrong username or password.','2026-11-15 17:46:53'),(136,'HONEYPOT_TRIGGERED','testbot123',NULL,'127.0.0.1','Unknown','Hidden registration field was filled.','2026-11-15 17:46:53'),(137,'LOGIN_FAILED','jdelacruz','2023-0147','127.0.0.1','Unknown','Wrong username or password.','2026-11-15 17:46:53'),(138,'LOGIN_FAILED','jdelacruz','2023-0147','127.0.0.1','Unknown','Wrong username or password.','2026-11-15 17:46:53'),(139,'LOGIN_FAILED','jdelacruz','2023-0147','127.0.0.1','Unknown','Wrong username or password.','2026-11-15 17:46:53'),(140,'LOGIN_FAILED','jdelacruz','2023-0147','127.0.0.1','Unknown','Wrong username or password.','2026-11-15 17:46:53'),(141,'LOGIN_FAILED','jdelacruz','2023-0147','127.0.0.1','Unknown','Wrong username or password.','2026-11-15 17:46:54'),(142,'CSRF_REJECTED','jdelacruz',NULL,'127.0.0.1','Unknown','Missing or invalid CSRF token.','2026-11-15 18:19:32'),(143,'CAPTCHA_FAILED','jdelacruz',NULL,'127.0.0.1','Unknown','Log-in CAPTCHA failed.','2026-11-15 18:19:32'),(144,'LOGIN_FAILED','nonexistentuser',NULL,'127.0.0.1','Unknown','Wrong username or password.','2026-11-15 18:19:32'),(145,'LOGIN_FAILED','jdelacruz','2023-0147','127.0.0.1','Unknown','Wrong username or password.','2026-11-15 18:19:32'),(146,'LOGIN_FAILED','admin\' OR \'1\'=\'1',NULL,'127.0.0.1','Unknown','Wrong username or password.','2026-11-15 18:19:32'),(147,'OTP_SENT','jdelacruz','2023-0147','127.0.0.1','Unknown','Purpose: login','2026-11-15 18:19:33'),(148,'LOGIN_SUCCESS','jdelacruz','2023-0147','127.0.0.1','Unknown','Password and log-in OTP accepted.','2026-11-15 18:19:33'),(149,'ADMIN_ACCESS_DENIED','jdelacruz','2023-0147','127.0.0.1','Unknown','Non-admin tried to open the dashboard.','2026-11-15 18:19:33'),(150,'ADMIN_ACCESS_DENIED','jdelacruz','2023-0147','127.0.0.1','Unknown','Non-admin tried to open the dashboard JSON endpoint.','2026-11-15 18:19:33'),(151,'LOGOUT','jdelacruz','2023-0147','127.0.0.1','Unknown','User logged out.','2026-11-15 18:19:33'),(152,'OTP_SENT','admin','0000-0001','127.0.0.1','Unknown','Purpose: login','2026-11-15 18:19:33'),(153,'LOGIN_SUCCESS','admin','0000-0001','127.0.0.1','Unknown','Password and log-in OTP accepted.','2026-11-15 18:19:34'),(154,'ADMIN_VIEWED_DASHBOARD','admin','0000-0001','127.0.0.1','Unknown','Admin opened the monitoring dashboard.','2026-11-15 18:19:34'),(155,'LOGOUT','admin','0000-0001','127.0.0.1','Unknown','User logged out.','2026-11-15 18:19:34'),(156,'LOGIN_FAILED','jdelacruz','2023-0147','127.0.0.1','Unknown','Wrong username or password.','2026-11-15 18:19:34'),(157,'LOGIN_FAILED','jdelacruz','2023-0147','127.0.0.1','Unknown','Wrong username or password.','2026-11-15 18:19:34'),(158,'LOCKOUT_TIER_1','jdelacruz','2023-0147','127.0.0.1','Unknown','Failed attempts: 3','2026-11-15 18:19:34'),(159,'ALERT_EMAIL_SENT','jdelacruz','2023-0147','127.0.0.1','Unknown','Lockout tier 1','2026-11-15 18:19:34'),(160,'LOGIN_FAILED','jdelacruz','2023-0147','127.0.0.1','Unknown','Wrong username or password.','2026-11-15 18:19:34'),(161,'LOGIN_FAILED','<script>alert(1)</script>',NULL,'127.0.0.1','Unknown','Wrong username or password.','2026-11-15 18:19:34'),(162,'HONEYPOT_TRIGGERED','testbot123',NULL,'127.0.0.1','Unknown','Hidden registration field was filled.','2026-11-15 18:19:34'),(163,'LOGIN_FAILED','jdelacruz','2023-0147','127.0.0.1','Unknown','Wrong username or password.','2026-11-15 18:19:35'),(164,'LOGIN_FAILED','jdelacruz','2023-0147','127.0.0.1','Unknown','Wrong username or password.','2026-11-15 18:19:35'),(165,'LOGIN_FAILED','jdelacruz','2023-0147','127.0.0.1','Unknown','Wrong username or password.','2026-11-15 18:19:35'),(166,'LOGIN_FAILED','jdelacruz','2023-0147','127.0.0.1','Unknown','Wrong username or password.','2026-11-15 18:19:35'),(167,'LOGIN_FAILED','jdelacruz','2023-0147','127.0.0.1','Unknown','Wrong username or password.','2026-11-15 18:19:35'),(168,'CSRF_REJECTED','someone',NULL,'127.0.0.1','Unknown','Missing or invalid CSRF token.','2026-11-15 18:19:43'),(169,'REGISTERED','smoked9afa28','5683-2656','127.0.0.1','Unknown','Account created; email not yet verified.','2026-11-15 18:19:43'),(170,'OTP_SENT','smoked9afa28','5683-2656','127.0.0.1','Unknown','Purpose: register','2026-11-15 18:19:44'),(171,'OTP_FAILED',NULL,'5683-2656','127.0.0.1','Unknown','Wrong register OTP (attempt 1)','2026-11-15 18:19:44'),(172,'ACCOUNT_VERIFIED','smoked9afa28','5683-2656','127.0.0.1','Unknown','Registration OTP accepted.','2026-11-15 18:19:44'),(173,'CAPTCHA_FAILED','smoked9afa28',NULL,'127.0.0.1','Unknown','Log-in CAPTCHA failed.','2026-11-15 18:19:44'),(174,'LOGIN_FAILED','smoked9afa28','5683-2656','127.0.0.1','Unknown','Wrong username or password.','2026-11-15 18:19:44'),(175,'LOGIN_FAILED','smoked9afa28','5683-2656','127.0.0.1','Unknown','Wrong username or password.','2026-11-15 18:19:44'),(176,'LOCKOUT_TIER_1','smoked9afa28','5683-2656','127.0.0.1','Unknown','Failed attempts: 3','2026-11-15 18:19:44'),(177,'ALERT_EMAIL_SENT','smoked9afa28','5683-2656','127.0.0.1','Unknown','Lockout tier 1','2026-11-15 18:19:44'),(178,'LOGIN_FAILED','smoked9afa28','5683-2656','127.0.0.1','Unknown','Wrong username or password.','2026-11-15 18:19:44'),(179,'OTP_SENT','smoked9afa28','5683-2656','127.0.0.1','Unknown','Purpose: login','2026-11-15 18:20:05'),(180,'OTP_FAILED',NULL,'5683-2656','127.0.0.1','Unknown','Wrong login OTP (attempt 1)','2026-11-15 18:20:05'),(181,'LOGIN_SUCCESS','smoked9afa28','5683-2656','127.0.0.1','Unknown','Password and log-in OTP accepted.','2026-11-15 18:20:05'),(182,'ADMIN_ACCESS_DENIED','smoked9afa28','5683-2656','127.0.0.1','Unknown','Non-admin tried to open the dashboard.','2026-11-15 18:20:05'),(183,'ADMIN_ACCESS_DENIED','smoked9afa28','5683-2656','127.0.0.1','Unknown','Non-admin tried to open the dashboard JSON endpoint.','2026-11-15 18:20:05'),(184,'LOGOUT','smoked9afa28','5683-2656','127.0.0.1','Unknown','User logged out.','2026-11-15 18:20:05'),(185,'OTP_SENT','admin','0000-0001','127.0.0.1','Unknown','Purpose: login','2026-11-15 18:20:05'),(186,'LOGIN_SUCCESS','admin','0000-0001','127.0.0.1','Unknown','Password and log-in OTP accepted.','2026-11-15 18:20:06'),(187,'ADMIN_VIEWED_DASHBOARD','admin','0000-0001','127.0.0.1','Unknown','Admin opened the monitoring dashboard.','2026-11-15 18:20:06'),(188,'LOGOUT','admin','0000-0001','127.0.0.1','Unknown','User logged out.','2026-11-15 18:20:06'),(189,'RESET_REQUESTED','smoked9afa28','5683-2656','127.0.0.1','Unknown','Forgot-password flow started.','2026-11-15 18:20:06'),(190,'OTP_SENT','smoked9afa28','5683-2656','127.0.0.1','Unknown','Purpose: reset','2026-11-15 18:20:06'),(191,'PASSWORD_CHANGED','smoked9afa28','5683-2656','127.0.0.1','Unknown','Password reset completed.','2026-11-15 18:20:07'),(192,'ALERT_EMAIL_SENT','smoked9afa28','5683-2656','127.0.0.1','Unknown','Password changed alert','2026-11-15 18:20:07'),(193,'LOCKOUT_TIER_2','mreyes','2023-0148','0.0.0.0','Unknown','Failed attempts: 6','2026-11-15 18:24:30'),(194,'ALERT_EMAIL_SENT','mreyes','2023-0148','0.0.0.0','Unknown','Lockout tier 2','2026-11-15 18:24:30'),(195,'LOCKOUT_TIER_3','mreyes','2023-0148','0.0.0.0','Unknown','Failed attempts: 9','2026-11-15 18:24:30'),(196,'ALERT_EMAIL_SENT','mreyes','2023-0148','0.0.0.0','Unknown','Lockout tier 3','2026-11-15 18:24:30');
/*!40000 ALTER TABLE `activity_log` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER trg_activity_log_no_update
BEFORE UPDATE ON activity_log FOR EACH ROW
SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'activity_log is append-only: rows cannot be updated' */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER trg_activity_log_no_delete
BEFORE DELETE ON activity_log FOR EACH ROW
SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'activity_log is append-only: rows cannot be deleted' */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `auth_answers`
--

DROP TABLE IF EXISTS `auth_answers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `auth_answers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_number` char(9) NOT NULL,
  `question_code` char(2) NOT NULL,
  `question_text` varchar(255) NOT NULL,
  `answer_hash` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_answer_user_question` (`id_number`,`question_code`),
  CONSTRAINT `fk_answer_user` FOREIGN KEY (`id_number`) REFERENCES `users` (`id_number`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `auth_answers`
--

LOCK TABLES `auth_answers` WRITE;
/*!40000 ALTER TABLE `auth_answers` DISABLE KEYS */;
INSERT INTO `auth_answers` VALUES (1,'0000-0001','Q8','What dish did you cook for the first time?','$argon2id$v=19$m=65536,t=4,p=1$LlNxbE83NWk2bDd0VXNLcw$1umQLFtWULMzMsJbKMmfyziIBFFKBb6b7QaTpjJjzII','2026-11-15 17:28:43'),(2,'0000-0001','Q3','Who was your favorite teacher in high school?','$argon2id$v=19$m=65536,t=4,p=1$U2Fsb3BEaWRBbjlXbVUvUA$tdcJF7CW1oYuUpWOccYgsb1zTy9NCRYixJOv+5dMSpc','2026-11-15 17:28:43'),(3,'0000-0001','Q5','What street did you live on in Grade 1?','$argon2id$v=19$m=65536,t=4,p=1$OW4vRVdPTVJxamNyS2xZVg$GXL7u68AGCu79RUr3YXnBIOL6Nqrn1DxGEVUTFsA3IM','2026-11-15 17:28:43'),(4,'2023-0147','Q8','What dish did you cook for the first time?','$argon2id$v=19$m=65536,t=4,p=1$VnhiWFl5djQzR3lvZFdvSA$VI7psQkEh66i3J0ze/4SvGi6AFPmKKT2Yiu5vBnu6Qs','2026-11-15 17:28:44'),(5,'2023-0147','Q3','Who was your favorite teacher in high school?','$argon2id$v=19$m=65536,t=4,p=1$QVE3MVJzSzNqZ0pFa2pkcA$ycRBmb4z1qZNSBPhr12c9K8eRdf+VhgfSrfdAg7goFc','2026-11-15 17:28:44'),(6,'2023-0147','Q5','What street did you live on in Grade 1?','$argon2id$v=19$m=65536,t=4,p=1$Smk1NWZJajA2Y1ptQ3I4Zw$mlynzPVB5gxvfanoiV/ZOByftRbsDsBWjuY8r+4LHzo','2026-11-15 17:28:44'),(7,'2023-0148','Q8','What dish did you cook for the first time?','$argon2id$v=19$m=65536,t=4,p=1$T2xKa0dqN3RKS2hGN2h4SQ$LuTzqFF9HRLBDPrSXEoPL15ShFtAiMuERyiniMNHZ+0','2026-11-15 17:28:45'),(8,'2023-0148','Q3','Who was your favorite teacher in high school?','$argon2id$v=19$m=65536,t=4,p=1$UUptMUFSemlDN2NjM3Awag$5Q9X2J0dcAGgJbYEGlX7vmwh06cTtWy0Z/V70qREjVA','2026-11-15 17:28:45'),(9,'2023-0148','Q5','What street did you live on in Grade 1?','$argon2id$v=19$m=65536,t=4,p=1$c3dqUm1kQ2toMEF0Q2ZwNQ$/4s3AT4lCBy5SuH+lRfIh6ALQnURcT1lSLcFd08Y0P8','2026-11-15 17:28:45'),(10,'9280-9294','Q8','What dish did you cook for the first time?','$argon2id$v=19$m=65536,t=4,p=1$OE5CQnpQNGFqMU9KZXhTeQ$rbDFN+zPXtH/Xro14aWSCtJEiHFlH6Fi+bBfKRzfCEA','2026-11-15 17:41:41'),(11,'9280-9294','Q3','Who was your favorite teacher in high school?','$argon2id$v=19$m=65536,t=4,p=1$d21NbWZhV05KbFpILkNqTw$7TfnaofRA2oeeM1g9fnE/bq04TYhqwjDJm+hbwClRJU','2026-11-15 17:41:41'),(12,'9280-9294','Q5','What street did you live on in Grade 1?','$argon2id$v=19$m=65536,t=4,p=1$OHY2L0RlaDVBVlJCUnE0Yg$Y9M+H8xVbp8EWFUGl7kB8e67Q82fNaBCoIzkOJLbX0g','2026-11-15 17:41:41'),(13,'5335-6241','Q8','What dish did you cook for the first time?','$argon2id$v=19$m=65536,t=4,p=1$VnZhTS56NElqYXY4TDVuRw$onuTHpH7Mf1LhSOCO4RYaJVY2IQC6tCqyYlvvWcdQss','2026-11-15 17:43:09'),(14,'5335-6241','Q3','Who was your favorite teacher in high school?','$argon2id$v=19$m=65536,t=4,p=1$a00uZDNTZnF2UjUyVENCZg$0i+rL00tl1LWieH9ZBPihHIlSxv8mOqWx4lFV0Ww2xE','2026-11-15 17:43:09'),(15,'5335-6241','Q5','What street did you live on in Grade 1?','$argon2id$v=19$m=65536,t=4,p=1$UkN1ODY3TWpQbmVtUTlhYw$yytID0uESfOnUd8MgPBeEcVh86dNX+LCrNPNn+84VzY','2026-11-15 17:43:09'),(16,'3935-7919','Q8','What dish did you cook for the first time?','$argon2id$v=19$m=65536,t=4,p=1$VGttSko5dE5vc1Y3cWladQ$LLWgJ9H3kaKgQ8mDWvCj9kWwKnEg5+rvnKjIzNEj83s','2026-11-15 17:44:13'),(17,'3935-7919','Q3','Who was your favorite teacher in high school?','$argon2id$v=19$m=65536,t=4,p=1$RXpjVjMzUEdNRjZvRFkyZA$2ZzbAgGjmU3RQuaRnWghoKAc1upHe2YM+KuGQQuy4uw','2026-11-15 17:44:13'),(18,'3935-7919','Q5','What street did you live on in Grade 1?','$argon2id$v=19$m=65536,t=4,p=1$ZVNQNEtFTWVVRkVFdEtRMQ$jXI9EhTIfbijMI4iafxN5jg5lcYbE3JrmUmETAkCYhg','2026-11-15 17:44:13'),(19,'5683-2656','Q8','What dish did you cook for the first time?','$argon2id$v=19$m=65536,t=4,p=1$QVVNTkt5SWRRVmxTQ3R4Sw$y4lZ11ZRqpY2sMIEa47SuDXLaoxTcZ7IkzYExGnZ8zA','2026-11-15 18:19:43'),(20,'5683-2656','Q3','Who was your favorite teacher in high school?','$argon2id$v=19$m=65536,t=4,p=1$enExN01sd3FnL3RFaWg2bg$kNHVM9SXy4GU76JiLkqiKeK2clvCqqLMXQjQrj1oxq0','2026-11-15 18:19:43'),(21,'5683-2656','Q5','What street did you live on in Grade 1?','$argon2id$v=19$m=65536,t=4,p=1$Z2Q0US5ESmNoV3phdkRBLg$W4sgE9SnKrnVYNH0/9Mb8Tz3ltM0hR/Zy+LtppeYiLc','2026-11-15 18:19:43');
/*!40000 ALTER TABLE `auth_answers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `booking_slots`
--

DROP TABLE IF EXISTS `booking_slots`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `booking_slots` (
  `court_id` int(10) unsigned NOT NULL,
  `booking_date` date NOT NULL,
  `hour` tinyint(3) unsigned NOT NULL,
  `booking_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`court_id`,`booking_date`,`hour`),
  KEY `idx_slot_booking` (`booking_id`),
  CONSTRAINT `fk_slot_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_slot_court` FOREIGN KEY (`court_id`) REFERENCES `courts` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `booking_slots`
--

LOCK TABLES `booking_slots` WRITE;
/*!40000 ALTER TABLE `booking_slots` DISABLE KEYS */;
INSERT INTO `booking_slots` VALUES (1,'2026-11-17',18,1),(1,'2026-11-17',19,1),(1,'2026-11-17',8,2),(1,'2026-11-17',9,2),(1,'2026-11-16',6,4),(1,'2026-11-16',7,4),(1,'2026-11-16',8,5),(1,'2026-11-16',9,5);
/*!40000 ALTER TABLE `booking_slots` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bookings`
--

DROP TABLE IF EXISTS `bookings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bookings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `ref` varchar(12) NOT NULL,
  `id_number` char(9) NOT NULL,
  `court_id` int(10) unsigned NOT NULL,
  `booking_date` date NOT NULL,
  `start_hour` tinyint(3) unsigned NOT NULL,
  `hours` tinyint(3) unsigned NOT NULL,
  `players` tinyint(3) unsigned NOT NULL,
  `total` int(10) unsigned NOT NULL,
  `status` enum('confirmed','cancelled','paid') NOT NULL DEFAULT 'confirmed',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_booking_ref` (`ref`),
  KEY `idx_booking_user` (`id_number`,`booking_date`),
  KEY `idx_booking_date` (`booking_date`),
  KEY `fk_booking_court` (`court_id`),
  CONSTRAINT `fk_booking_court` FOREIGN KEY (`court_id`) REFERENCES `courts` (`id`),
  CONSTRAINT `fk_booking_user` FOREIGN KEY (`id_number`) REFERENCES `users` (`id_number`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bookings`
--

LOCK TABLES `bookings` WRITE;
/*!40000 ALTER TABLE `bookings` DISABLE KEYS */;
INSERT INTO `bookings` VALUES (1,'PB-X697VK','2023-0147',1,'2026-11-17',18,2,4,520,'confirmed','2026-11-15 17:28:45'),(2,'PB-XJEDYJ','9280-9294',1,'2026-11-17',8,2,4,400,'confirmed','2026-11-15 17:42:03'),(4,'PB-99FSHP','3935-7919',1,'2026-11-16',6,2,4,400,'confirmed','2026-11-15 17:44:35'),(5,'PB-3N9TJV','5683-2656',1,'2026-11-16',8,2,4,400,'confirmed','2026-11-15 18:20:05');
/*!40000 ALTER TABLE `bookings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `courts`
--

DROP TABLE IF EXISTS `courts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `courts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `hourly_rate` int(10) unsigned NOT NULL,
  `peak_rate` int(10) unsigned NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `courts`
--

LOCK TABLES `courts` WRITE;
/*!40000 ALTER TABLE `courts` DISABLE KEYS */;
INSERT INTO `courts` VALUES (1,'Court 1',200,260,1),(2,'Court 2',200,260,1),(3,'Court 3',250,320,1),(4,'Court 4',250,320,1);
/*!40000 ALTER TABLE `courts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ip_blocks`
--

DROP TABLE IF EXISTS `ip_blocks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ip_blocks` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `ip_address` varchar(45) NOT NULL,
  `blocked_until` datetime NOT NULL,
  `failure_count` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ip` (`ip_address`),
  KEY `idx_ip_until` (`blocked_until`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ip_blocks`
--

LOCK TABLES `ip_blocks` WRITE;
/*!40000 ALTER TABLE `ip_blocks` DISABLE KEYS */;
INSERT INTO `ip_blocks` VALUES (1,'192.168.50.7','2026-11-15 18:52:58',16,'2026-11-15 18:16:58');
/*!40000 ALTER TABLE `ip_blocks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `login_attempts`
--

DROP TABLE IF EXISTS `login_attempts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `login_attempts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `username_typed` varchar(100) NOT NULL,
  `id_number` char(9) DEFAULT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` varchar(500) DEFAULT NULL,
  `success` tinyint(1) NOT NULL DEFAULT 0,
  `reason` varchar(30) NOT NULL DEFAULT 'password',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_attempt_ip` (`ip_address`,`created_at`),
  KEY `idx_attempt_user` (`id_number`,`created_at`),
  KEY `idx_attempt_success` (`success`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=39 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `login_attempts`
--

LOCK TABLES `login_attempts` WRITE;
/*!40000 ALTER TABLE `login_attempts` DISABLE KEYS */;
INSERT INTO `login_attempts` VALUES (29,'jdelacruz','2023-0147','127.0.0.1','Unknown',0,'password','2026-11-15 18:19:35'),(30,'jdelacruz','2023-0147','127.0.0.1','Unknown',0,'password','2026-11-15 18:19:35'),(31,'jdelacruz','2023-0147','127.0.0.1','Unknown',0,'password','2026-11-15 18:19:35'),(32,'jdelacruz','2023-0147','127.0.0.1','Unknown',0,'password','2026-11-15 18:19:35'),(33,'jdelacruz','2023-0147','127.0.0.1','Unknown',0,'password','2026-11-15 18:19:35'),(34,'smoked9afa28','5683-2656','127.0.0.1','Unknown',0,'password','2026-11-15 18:19:44'),(35,'smoked9afa28','5683-2656','127.0.0.1','Unknown',0,'password','2026-11-15 18:19:44'),(36,'smoked9afa28','5683-2656','127.0.0.1','Unknown',0,'password','2026-11-15 18:19:44'),(37,'mreyes','2023-0148','0.0.0.0','Unknown',0,'password','2026-11-15 18:24:30'),(38,'mreyes','2023-0148','0.0.0.0','Unknown',0,'password','2026-11-15 18:24:30');
/*!40000 ALTER TABLE `login_attempts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `otps`
--

DROP TABLE IF EXISTS `otps`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `otps` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_number` char(9) NOT NULL,
  `purpose` enum('register','login','reset') NOT NULL,
  `otp_hash` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `used_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_otp_lookup` (`id_number`,`purpose`,`id`),
  KEY `idx_otp_created` (`created_at`),
  CONSTRAINT `fk_otp_user` FOREIGN KEY (`id_number`) REFERENCES `users` (`id_number`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `otps`
--

LOCK TABLES `otps` WRITE;
/*!40000 ALTER TABLE `otps` DISABLE KEYS */;
INSERT INTO `otps` VALUES (1,'9280-9294','register','$argon2id$v=19$m=65536,t=4,p=1$NjlOLzBvMThraEZVWm44aw$EGIiZ7+CcRGAACchw+LrZgyeP5Gdx8/WGTjHUCPV1Zg','2026-11-15 17:45:41',2,'2026-11-15 17:41:41','2026-11-15 17:41:41'),(2,'9280-9294','login','$argon2id$v=19$m=65536,t=4,p=1$Q1N3Q3ZOTjVuQTdmSkRGRA$XuDA2JNX6S/FVZSFYml2S8hZRAZbCG8rB2WN+dY2kO4','2026-11-15 17:46:02',2,'2026-11-15 17:42:03','2026-11-15 17:42:02'),(3,'0000-0001','login','$argon2id$v=19$m=65536,t=4,p=1$QkFvNFpQckducC5oSWJGOQ$jT0kbZC1F01pN+UwRPJGpqD2W5QPa7CdBJ5XqxTnf1g','2026-11-15 17:46:03',1,'2026-11-15 17:42:03','2026-11-15 17:42:03'),(4,'9280-9294','reset','$argon2id$v=19$m=65536,t=4,p=1$Q3pqSEphWW9ndWE2TXAwTQ$KbzWpRby6SHdEkHpX7onEitw0KIGT4puvkW/g132rrw','2026-11-15 17:46:04',1,'2026-11-15 17:42:04','2026-11-15 17:42:04'),(5,'5335-6241','register','$argon2id$v=19$m=65536,t=4,p=1$aFZ6L3R4MnVKOEppUE9Jcg$a4R9hy09Ieu1rU97HVfBM4k1EkHV/M3GpUNbewEVGME','2026-11-15 17:47:10',2,'2026-11-15 17:43:10','2026-11-15 17:43:10'),(6,'5335-6241','login','$argon2id$v=19$m=65536,t=4,p=1$Rm5yZUNUZm1BYWhkaGdDUg$fP5f9XBiNEG/+elhnB0xLhqjsbTHJlEBaHvM8jWzD+Q','2026-11-15 17:47:31',2,'2026-11-15 17:43:31','2026-11-15 17:43:31'),(7,'0000-0001','login','$argon2id$v=19$m=65536,t=4,p=1$b0VLZDhCQ0wvUmh2MnBhYw$Wn7MkXrKpjQUcP7rswI8ePIRpf9ChJVY6RZPmEY/VG4','2026-11-15 17:47:31',1,'2026-11-15 17:43:32','2026-11-15 17:43:31'),(8,'5335-6241','reset','$argon2id$v=19$m=65536,t=4,p=1$VFF3ZldJZEl4Q2RsbFFVTA$sCQzve+97agYcARjoFmCdmyK774NjlOyMinCRBC3czM','2026-11-15 17:47:32',1,'2026-11-15 17:43:32','2026-11-15 17:43:32'),(9,'3935-7919','register','$argon2id$v=19$m=65536,t=4,p=1$YTYxaE80clR3QXdLVXcuYg$feMVls67M3dq/HVG6ASdaO0pyUWNsvDuTtJaDE1ck98','2026-11-15 17:48:14',2,'2026-11-15 17:44:14','2026-11-15 17:44:14'),(10,'3935-7919','login','$argon2id$v=19$m=65536,t=4,p=1$N3p6bVU4dnFEdU5VMkJPVQ$3S+P/9i2Swhvo0GlOAdAMXtVAO36KtOHEVW0WfyN+fU','2026-11-15 17:48:35',2,'2026-11-15 17:44:35','2026-11-15 17:44:35'),(11,'0000-0001','login','$argon2id$v=19$m=65536,t=4,p=1$ZDZRYkJFbndZWS5ObHJBNA$j0r2q6G7C95FlxLXyX7G5L6Jf5RZbQrgQdcfIoLEZyE','2026-11-15 17:48:35',1,'2026-11-15 17:44:36','2026-11-15 17:44:36'),(12,'3935-7919','reset','$argon2id$v=19$m=65536,t=4,p=1$ZTNnTktsMDFNdndrRllyeQ$9oKBJUzc+1/Vjd6m/GoCtDYr6kAJZmD17hxacV/CYUY','2026-11-15 17:48:36',1,'2026-11-15 17:44:36','2026-11-15 17:44:36'),(13,'2023-0147','login','$argon2id$v=19$m=65536,t=4,p=1$QW9tVm5Fd3NGYS4vOFNnaw$KzoJ3MyMmwem3uFtQzwywmGO338PVC6wWVWCO4YXtTw','2026-11-15 17:50:51',1,'2026-11-15 17:46:51','2026-11-15 17:46:51'),(14,'0000-0001','login','$argon2id$v=19$m=65536,t=4,p=1$alQ4eC5DTmkudVlvTkpGaQ$rhtDINGnB/eon1pzNdatX0WvOi5EyokKBXCiqzdnXZU','2026-11-15 17:50:52',1,'2026-11-15 17:46:52','2026-11-15 17:46:52'),(15,'2023-0147','login','$argon2id$v=19$m=65536,t=4,p=1$TW40YmFyL00yYUV4UlBaRg$QgJwBM4LK8GTBo6mg6QBEz5x/kVLI/1dTYirZ+q/o7c','2026-11-15 18:23:33',1,'2026-11-15 18:19:33','2026-11-15 18:19:33'),(16,'0000-0001','login','$argon2id$v=19$m=65536,t=4,p=1$VmpOeWZpSnZUZW1CTlJLVQ$zCHqIMUKBfWKDFbmVZ/ZwTgj5Qri9uXS903LdbeImR4','2026-11-15 18:23:33',1,'2026-11-15 18:19:34','2026-11-15 18:19:33'),(17,'5683-2656','register','$argon2id$v=19$m=65536,t=4,p=1$VFZ0eC5JSkJrejFia3NIdw$UCIPxjtmYnHFovdoSvgho/9Y91A2Ot6TrOkR1zUF52c','2026-11-15 18:23:43',2,'2026-11-15 18:19:44','2026-11-15 18:19:44'),(18,'5683-2656','login','$argon2id$v=19$m=65536,t=4,p=1$OE42Q2JCVHNWY2tQVzhJZA$Phesoo2YfUd7lgKhDhoKlighGwrSVHXO5u3uvDAv+ys','2026-11-15 18:24:05',2,'2026-11-15 18:20:05','2026-11-15 18:20:05'),(19,'0000-0001','login','$argon2id$v=19$m=65536,t=4,p=1$ZWNjVDVOZ2dsUExWWjVHZQ$zn0Phc2wcvOVXWrwoPmBk2YVwQOmiUgu8pt+lP3z+lU','2026-11-15 18:24:05',1,'2026-11-15 18:20:06','2026-11-15 18:20:05'),(20,'5683-2656','reset','$argon2id$v=19$m=65536,t=4,p=1$SWdMSk1MRmxFNkpvRGJtdg$VGWEkrIVzb/MgI/mQnA8gaKLk328zkhxVBShuLzg64w','2026-11-15 18:24:06',1,'2026-11-15 18:20:06','2026-11-15 18:20:06');
/*!40000 ALTER TABLE `otps` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_history`
--

DROP TABLE IF EXISTS `password_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_number` char(9) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_history_user` (`id_number`,`id`),
  CONSTRAINT `fk_history_user` FOREIGN KEY (`id_number`) REFERENCES `users` (`id_number`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_history`
--

LOCK TABLES `password_history` WRITE;
/*!40000 ALTER TABLE `password_history` DISABLE KEYS */;
INSERT INTO `password_history` VALUES (1,'0000-0001','$argon2id$v=19$m=65536,t=4,p=1$VnF6N2tUT1ZZckkuUElwRw$IabwshQn+qdHF+Su4i0542CLXFv4OGnK+HeNBeGwots','2026-11-15 17:28:43'),(2,'2023-0147','$argon2id$v=19$m=65536,t=4,p=1$M1JTN2o4VFhXdjdpbjZ2RQ$cer+davR22qlhui5rwTsDEnR37Z6StlyWeOd7pqFC4k','2026-11-15 17:28:44'),(3,'2023-0148','$argon2id$v=19$m=65536,t=4,p=1$b1BEcXFhdWZrT3I2eUxFQw$qIMHTUtQXnFK1wE9e7DDkdxaxguE3lxt89SrXzdWEek','2026-11-15 17:28:45'),(4,'9280-9294','$argon2id$v=19$m=65536,t=4,p=1$NkNVY1R3b25sRy5raTJ6aw$kPe74SobgdeHprXm0vrNQlM9LYmwe2RUje0eOb1CdRk','2026-11-15 17:41:41'),(5,'5335-6241','$argon2id$v=19$m=65536,t=4,p=1$UFFwajM1MUVrNmFHZUZTTA$s/IpE1lG6ZhOjnkxfNoB4y9+MkGWu87RtQvLXR2Vllw','2026-11-15 17:43:10'),(6,'5335-6241','$argon2id$v=19$m=65536,t=4,p=1$dnVFNzE3ZXVrZFhjRHcwNQ$bsemTvusaRvyBGb44xeIZZb0r+iXqmbeV905oUki8CE','2026-11-15 17:43:32'),(7,'3935-7919','$argon2id$v=19$m=65536,t=4,p=1$Y1FZc3haa1ozRlA0cEc5WQ$UdabsHGoYU5msT31WiUu/F0L3CwCEw/3joQQ0RP8PGw','2026-11-15 17:44:14'),(8,'3935-7919','$argon2id$v=19$m=65536,t=4,p=1$ODE5OEhvUDlpS3Zwazdoeg$pnwiqBfeKNwQvjHscueV4NK0fZUHBGNEeJWdI3YdEsg','2026-11-15 17:44:37'),(9,'5683-2656','$argon2id$v=19$m=65536,t=4,p=1$NHI4ZG5MOW4xVXRZdzM4Mg$ByNmS/KqOs2M3lDVRLiMQ0zlhr4U8fY903+Qi0Hr+oM','2026-11-15 18:19:43'),(10,'5683-2656','$argon2id$v=19$m=65536,t=4,p=1$dUxabEk0UGRuVXlGMDVMag$uAE1EZMm3z+huTp5N+V9RvGYtQkbDxjikT+cz0sW8sE','2026-11-15 18:20:07');
/*!40000 ALTER TABLE `password_history` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `security_flags`
--

DROP TABLE IF EXISTS `security_flags`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `security_flags` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `pattern` varchar(40) NOT NULL,
  `target` varchar(100) NOT NULL,
  `severity` enum('HIGH','MEDIUM','LOW') NOT NULL,
  `details` text NOT NULL,
  `flag_date` date NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_flag_day` (`pattern`,`target`,`flag_date`),
  KEY `idx_flag_date` (`flag_date`)
) ENGINE=InnoDB AUTO_INCREMENT=53 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `security_flags`
--

LOCK TABLES `security_flags` WRITE;
/*!40000 ALTER TABLE `security_flags` DISABLE KEYS */;
INSERT INTO `security_flags` VALUES (1,'IP over threshold','192.168.50.7','HIGH','16 failures, 3 usernames','2026-11-15','2026-11-15 17:40:35'),(2,'Account targeted','mreyes','MEDIUM','failures from 3 IPs','2026-11-15','2026-11-15 17:40:35'),(3,'OTP guessing','mreyes','MEDIUM','5 wrong OTPs in 10 min (from 5:20 PM)','2026-11-15','2026-11-15 17:40:35'),(4,'Off-hours log-in','mreyes','MEDIUM','successful log-in at 2:15 AM','2026-11-15','2026-11-15 17:40:35'),(33,'IP over threshold','127.0.0.1','HIGH','21 failures, 7 usernames','2026-11-15','2026-11-15 17:46:54');
/*!40000 ALTER TABLE `security_flags` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id_number` char(9) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `middle_name` varchar(50) DEFAULT NULL,
  `family_name` varchar(50) NOT NULL,
  `name_extension` varchar(10) DEFAULT NULL,
  `birthdate` date NOT NULL,
  `age` tinyint(3) unsigned NOT NULL,
  `purok_street` varchar(50) NOT NULL,
  `barangay` varchar(50) NOT NULL,
  `municipality` varchar(50) NOT NULL,
  `province` varchar(50) NOT NULL,
  `country` varchar(50) NOT NULL,
  `zip_code` char(4) NOT NULL,
  `email` varchar(100) NOT NULL,
  `username` varchar(32) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('user','admin') NOT NULL DEFAULT 'user',
  `emergency_contact` varchar(11) NOT NULL,
  `skill_level` enum('Beginner','Intermediate','Advanced','Pro') NOT NULL,
  `years_playing` tinyint(3) unsigned NOT NULL,
  `preferred_court` enum('Court 1','Court 2','Court 3','Court 4') NOT NULL,
  `medical_notes_enc` text DEFAULT NULL,
  `email_verified_at` datetime DEFAULT NULL,
  `consent_at` datetime NOT NULL,
  `failed_attempts` int(10) unsigned NOT NULL DEFAULT 0,
  `lockout_tier` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `last_failed_at` datetime DEFAULT NULL,
  `last_login_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id_number`),
  UNIQUE KEY `uq_users_email` (`email`),
  UNIQUE KEY `uq_users_username` (`username`),
  KEY `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES ('0000-0001','System',NULL,'Administrator',NULL,'1990-01-01',36,'Main Street','Barangay Poblacion','Butuan City','Agusan del Norte','Philippines','8600','admin@example.com','admin','$argon2id$v=19$m=65536,t=4,p=1$TFJxcHJIZ29HeE5pUHhZWQ$y17aW90bFKnfxDEjZB4URJlfbB+lrphHcvZIuJQ+uyI','admin','09171234567','Advanced',5,'Court 1',NULL,'2026-11-15 17:28:43','2026-11-15 17:28:43',0,0,NULL,NULL,'2026-11-15 18:20:06','2026-11-15 17:28:43'),('2023-0147','Juan','Santos','Dela Cruz','Jr.','1998-05-14',28,'12 Mabini Street','Barangay San Jose','Butuan City','Agusan del Norte','Philippines','8600','jdelacruz@example.com','jdelacruz','$argon2id$v=19$m=65536,t=4,p=1$Zk9QUkMzS3p4bWpZbEVIYw$QGYcgV57E03MQFomFtsl8Ieh9aQJhM2mivkH+05WaTY','user','09181234567','Intermediate',3,'Court 2','v1.D4dFHeSpjQSrsxLU.rTuYIWjiFNoMV7PuqDSu5g==.VAVqPIsfH20qSmkLO4fbMjQ+','2026-11-15 17:28:44','2026-11-15 17:28:44',0,0,NULL,'2026-11-15 18:19:35','2026-11-15 18:19:33','2026-11-15 17:28:44'),('2023-0148','Maria',NULL,'Reyes',NULL,'1995-09-02',31,'45 Rizal Avenue','Barangay Libertad','Butuan City','Agusan del Norte','Philippines','8600','mreyes@example.com','mreyes','$argon2id$v=19$m=65536,t=4,p=1$aEhCbk9RNTBOSHJiNHJ5Ng$UZGD0UdEWA1oPmaxwIYP2UK0aRHBHTdWWAiyhKWpwDs','user','09191234567','Beginner',1,'Court 3',NULL,'2026-11-15 17:28:44','2026-11-15 17:28:44',0,0,NULL,NULL,NULL,'2026-11-15 17:28:44'),('3935-7919','Maria',NULL,'Santos',NULL,'1996-04-12',30,'Mabini Street','Poblacion','Santa Rosa','Laguna','Philippines','4026','smoke3850e52@example.com','smoke3850e52','$argon2id$v=19$m=65536,t=4,p=1$ODE5OEhvUDlpS3Zwazdoeg$pnwiqBfeKNwQvjHscueV4NK0fZUHBGNEeJWdI3YdEsg','user','09171234567','Beginner',3,'Court 2','v1.S/6Bj1YuDE1nVete.g4V0VXz/Ww7IryI84FlCnw==.4DQA9mJhuwiqwoN/Xw2qlpUUYUE8Smw=','2026-11-15 17:44:14','2026-11-15 17:44:13',0,0,NULL,'2026-11-15 17:44:15','2026-11-15 17:44:35','2026-11-15 17:44:13'),('5335-6241','Maria',NULL,'Santos',NULL,'1996-04-12',30,'Mabini Street','Poblacion','Santa Rosa','Laguna','Philippines','4026','smoke1497839@example.com','smoke1497839','$argon2id$v=19$m=65536,t=4,p=1$dnVFNzE3ZXVrZFhjRHcwNQ$bsemTvusaRvyBGb44xeIZZb0r+iXqmbeV905oUki8CE','user','09171234567','Beginner',3,'Court 2','v1.yDjgJFgNKHbbc6fr.ePnRVQ8nepDv53sbG9VWHg==.5DYVs5Hw10sswR5yPGD1AaXgP1et6Vs=','2026-11-15 17:43:10','2026-11-15 17:43:09',0,0,NULL,'2026-11-15 17:43:10','2026-11-15 17:43:31','2026-11-15 17:43:09'),('5683-2656','Maria',NULL,'Santos',NULL,'1996-04-12',30,'Mabini Street','Poblacion','Santa Rosa','Laguna','Philippines','4026','smoked9afa28@example.com','smoked9afa28','$argon2id$v=19$m=65536,t=4,p=1$dUxabEk0UGRuVXlGMDVMag$uAE1EZMm3z+huTp5N+V9RvGYtQkbDxjikT+cz0sW8sE','user','09171234567','Beginner',3,'Court 2','v1.49dwP8f7nyPONISG.QplxD0bLAJLDhb64fs3NCA==.MBIfgoR1eInpbjdfWOnCsBCiTXo7ljE=','2026-11-15 18:19:44','2026-11-15 18:19:43',0,0,NULL,'2026-11-15 18:19:44','2026-11-15 18:20:05','2026-11-15 18:19:43'),('9280-9294','Maria',NULL,'Santos',NULL,'1996-04-12',30,'Mabini Street','Poblacion','Santa Rosa','Laguna','Philippines','4026','smoke65d8463@example.com','smoke65d8463','$argon2id$v=19$m=65536,t=4,p=1$STRLYmVyc3RhcFlmbU5Icw$EZCD/fhEpuAMFEVmJobTQNp6Ecw5jtTREoyFj9laZ5s','user','09171234567','Beginner',3,'Court 2','v1.ADnq46uBf9YwThC4./IuSTNkZZrQ3ulPacIXF8w==.JjUMFkBuPrwSKRqGA3W2sfF3c/ahhdo=','2026-11-15 17:41:41','2026-11-15 17:41:40',0,0,NULL,'2026-11-15 17:41:42','2026-11-15 17:42:03','2026-11-15 17:41:40');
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

-- Dump completed on 2026-11-15 19:26:11
