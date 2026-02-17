-- MySQL dump 10.13  Distrib 8.0.40, for Win64 (x86_64)
--
-- Host: 127.0.0.1    Database: kkamt
-- ------------------------------------------------------
-- Server version	5.5.5-10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `admin`
--

DROP TABLE IF EXISTS `admin`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `admin` (
  `admin_ID` int(11) NOT NULL AUTO_INCREMENT,
  `admin_username` varchar(255) NOT NULL,
  `admin_pw` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `admin_email` varchar(255) NOT NULL,
  PRIMARY KEY (`admin_ID`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admin`
--

LOCK TABLES `admin` WRITE;
/*!40000 ALTER TABLE `admin` DISABLE KEYS */;
INSERT INTO `admin` VALUES (4,'ka','kka1234','2025-10-08 22:49:46','kka@gmail.com'),(5,'kkamt','kkamt_cmu','2025-10-10 12:51:57','kkamt.cmu@gmail.com');
/*!40000 ALTER TABLE `admin` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `appointment`
--

DROP TABLE IF EXISTS `appointment`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `appointment` (
  `appointment_id` int(11) NOT NULL AUTO_INCREMENT,
  `slot_id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `service_id` int(11) DEFAULT NULL,
  `preferred_language` varchar(50) NOT NULL,
  `status` enum('pending','confirmed','completed','canceled','no_show') NOT NULL DEFAULT 'confirmed',
  `requested_at` datetime NOT NULL DEFAULT current_timestamp(),
  `confirmed_at` datetime DEFAULT NULL,
  `canceled_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `notes` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`appointment_id`),
  KEY `idx_appt_patient` (`patient_id`,`requested_at`),
  KEY `fk_appt_service` (`service_id`),
  KEY `idx_appt_slot` (`slot_id`),
  CONSTRAINT `fk_appt_patient` FOREIGN KEY (`patient_id`) REFERENCES `patient` (`patient_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_appt_service` FOREIGN KEY (`service_id`) REFERENCES `service` (`service_ID`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_appt_slot` FOREIGN KEY (`slot_id`) REFERENCES `schedule_slot` (`slot_id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=77 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `appointment`
--

LOCK TABLES `appointment` WRITE;
/*!40000 ALTER TABLE `appointment` DISABLE KEYS */;
INSERT INTO `appointment` VALUES (57,225,9,1,'English','confirmed','2025-10-10 10:24:20','2025-10-10 10:25:31',NULL,NULL,'\"Something bit me on my finger. I didn\'t see the bug, but now my finger is tingling and painful.\"'),(58,226,9,1,'Chinese','confirmed','2025-10-10 10:38:46','2025-10-10 10:39:10',NULL,NULL,'-'),(59,227,9,1,'English','confirmed','2025-10-10 10:44:05','2025-10-10 10:44:41',NULL,NULL,''),(60,230,9,1,'Myanmar','confirmed','2025-10-10 10:44:13','2025-10-10 10:49:35',NULL,NULL,''),(61,236,9,1,'English','confirmed','2025-10-10 10:44:21','2025-10-10 10:51:48',NULL,NULL,''),(62,228,9,1,'Thai','confirmed','2025-10-10 10:56:31','2025-10-10 10:57:29',NULL,NULL,''),(63,231,9,1,'English','confirmed','2025-10-10 10:56:39','2025-10-10 11:02:21',NULL,NULL,''),(64,233,9,1,'Thai','confirmed','2025-10-10 10:56:49','2025-10-10 11:03:34',NULL,NULL,''),(65,241,9,1,'Chinese','confirmed','2025-10-10 10:56:59','2025-10-10 11:11:49',NULL,NULL,''),(66,239,9,1,'Thai','confirmed','2025-10-10 10:57:06','2025-10-10 11:05:16',NULL,NULL,''),(67,229,9,1,'Thai','confirmed','2025-10-10 11:17:46','2025-10-10 11:18:26',NULL,NULL,''),(68,234,9,1,'English','confirmed','2025-10-10 11:17:55','2025-10-10 11:24:42',NULL,NULL,''),(69,285,10,2,'Thai','canceled','2025-10-10 11:58:28',NULL,'2025-10-10 12:09:13',NULL,''),(70,344,10,1,'English','canceled','2025-10-10 12:09:20',NULL,'2025-10-10 12:09:26',NULL,''),(71,351,10,1,'Myanmar','canceled','2025-10-10 12:09:33',NULL,'2025-10-10 15:52:12',NULL,''),(72,288,9,1,'English','canceled','2025-10-10 12:53:08',NULL,'2025-10-10 12:59:58',NULL,''),(73,290,9,2,'Thai','canceled','2025-10-10 12:54:43',NULL,'2025-10-10 13:00:01',NULL,''),(74,289,9,2,'English','confirmed','2025-10-10 13:00:21','2025-10-10 13:11:49',NULL,NULL,''),(75,292,9,2,'English','confirmed','2025-10-10 14:53:04','2025-10-10 14:53:51',NULL,NULL,''),(76,250,11,1,'English','confirmed','2025-10-10 15:54:45','2025-10-10 15:59:12',NULL,NULL,'the cold');
/*!40000 ALTER TABLE `appointment` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `auth_user`
--

DROP TABLE IF EXISTS `auth_user`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `auth_user` (
  `user_id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('patient','doctor','admin') NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_login_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uq_auth_user_email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `auth_user`
--

LOCK TABLES `auth_user` WRITE;
/*!40000 ALTER TABLE `auth_user` DISABLE KEYS */;
INSERT INTO `auth_user` VALUES (19,'seintsanyay.mee@gmail.com','$2y$10$fLH3jJM/PYccTJO09jOP4.Y2ev1skLGsC9RFeNAgnwlrwQUl5eGUy','doctor',1,NULL,'2025-10-10 09:58:46','2025-10-10 10:00:08'),(20,'paingphuthet52@gmail.com','$2y$10$xocjOhhUhJxN2oK9US8ow.bqFa.k3NYXTqo8i30u0AtlP742dHmr2','patient',1,NULL,'2025-10-10 10:20:44','2025-10-10 10:20:44'),(21,'phuthetyipaing528@gmail.com','$2y$10$x3GKr/qPwCgFlVKBhX4g4uE2RHaNTe.Ob/6KF8HuTLN5dOjZWslUu','doctor',1,NULL,'2025-10-10 11:49:47','2025-10-10 11:50:11'),(22,'beam.seintsanyay.mee@gmail.com','$2y$10$TuQWDyQ2koxLZJ673Z0P4eBXvaOiTaPnRH9Nfyt80hI8Hs.kdo21W','patient',1,NULL,'2025-10-10 11:56:12','2025-10-10 11:56:12'),(23,'toeminyu@gmail.com','$2y$10$.dDDVHjmCN2QXMd.a/wRge42Khrc1QlGDqoohx2YXvdF3ujvSlSgm','doctor',1,NULL,'2025-10-10 12:07:09','2025-10-10 15:00:32'),(24,'petchee@gmail.com','$2y$10$oM6MGFiqdGf0o6k8sg6nqugKzSSb90063PcYbVvt6QLAApglrO6IK','patient',1,NULL,'2025-10-10 15:50:17','2025-10-10 15:50:17'),(25,'kkamt.cmu@gmail.com','$2y$10$ts1FhK6OwrcJz3cY8IgEpuIJ2PWzu6a8z83kmyQ7Uzt2.VDGNp..K','doctor',1,NULL,'2025-10-10 16:11:16','2025-10-10 16:11:47');
/*!40000 ALTER TABLE `auth_user` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `doctor`
--

DROP TABLE IF EXISTS `doctor`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `doctor` (
  `doctor_ID` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `doctor_name` varchar(255) NOT NULL,
  `doctor_gender` varchar(45) DEFAULT NULL,
  `doctor_ph` varchar(255) DEFAULT NULL,
  `doctor_email` varchar(255) DEFAULT NULL,
  `doctor_degree` varchar(255) DEFAULT NULL,
  `doctor_description` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`doctor_ID`),
  UNIQUE KEY `uq_doctor_user` (`user_id`),
  UNIQUE KEY `uq_doctor_email` (`doctor_email`),
  CONSTRAINT `fk_doctor_user` FOREIGN KEY (`user_id`) REFERENCES `auth_user` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `doctor`
--

LOCK TABLES `doctor` WRITE;
/*!40000 ALTER TABLE `doctor` DISABLE KEYS */;
INSERT INTO `doctor` VALUES (8,19,'Dr.Seint San Yay','Female','0945342422','seintsanyay.mee@gmail.com','General Practitioner','Dr. Seint San Yay focuses on family medicine and minor health issues such as colds, flu, and allergies. She provides friendly consultations and preventive health advice for all ages.','2025-10-10 09:58:46','2025-10-10 09:58:46'),(9,21,'Dr.Anchor','Female','0945342422','phuthetyipaing528@gmail.com','Support for Mental Well-being','Dr.Anchor specializes in providing supportive individual therapy for adults dealing with anxiety, mild depression, stress management, and adjustment difficulties.','2025-10-10 11:49:47','2025-10-10 11:49:47'),(10,23,'Dr.Toe','Male','09458435434','toeminyu@gmail.com','General Medical Consultation','Dr. Toe specializes in children’s health, managing minor illnesses such as fever, cough, and sore throat. She is known for her caring and child-friendly approach.','2025-10-10 12:07:09','2025-10-10 12:07:09'),(11,25,'Kkamt','Female','0945342422','kkamt.cmu@gmail.com','General Medical Consultation','-','2025-10-10 16:11:16','2025-10-10 16:11:16');
/*!40000 ALTER TABLE `doctor` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `doctor_shift`
--

DROP TABLE IF EXISTS `doctor_shift`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `doctor_shift` (
  `shift_id` int(11) NOT NULL AUTO_INCREMENT,
  `doctor_id` int(11) NOT NULL,
  `shift_start` time NOT NULL,
  `shift_end` time NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`shift_id`),
  KEY `fk_ds_doctor` (`doctor_id`),
  KEY `idx_shift_doctor_start_end` (`doctor_id`,`shift_start`,`shift_end`),
  CONSTRAINT `fk_ds_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `doctor` (`doctor_ID`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `doctor_shift`
--

LOCK TABLES `doctor_shift` WRITE;
/*!40000 ALTER TABLE `doctor_shift` DISABLE KEYS */;
INSERT INTO `doctor_shift` VALUES (16,8,'09:00:00','23:30:00',1,'2025-10-10 10:23:38'),(17,9,'09:00:00','23:30:00',1,'2025-10-10 11:58:04'),(18,10,'09:00:00','23:30:00',1,'2025-10-10 12:08:17'),(19,11,'09:00:00','23:30:00',1,'2025-10-10 16:12:46');
/*!40000 ALTER TABLE `doctor_shift` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `health_record`
--

DROP TABLE IF EXISTS `health_record`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `health_record` (
  `health_record_ID` int(11) NOT NULL AUTO_INCREMENT,
  `health_record_description` varchar(255) DEFAULT NULL,
  `patient_ID` int(11) NOT NULL,
  `appointment_ID` int(11) DEFAULT NULL,
  `prescription_ID` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`health_record_ID`),
  KEY `fk_hr_patient` (`patient_ID`),
  KEY `fk_hr_appointment` (`appointment_ID`),
  KEY `fk_hr_prescription` (`prescription_ID`),
  CONSTRAINT `fk_hr_appointment` FOREIGN KEY (`appointment_ID`) REFERENCES `appointment` (`appointment_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hr_patient` FOREIGN KEY (`patient_ID`) REFERENCES `patient` (`patient_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_hr_prescription` FOREIGN KEY (`prescription_ID`) REFERENCES `prescription` (`prescription_ID`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `health_record`
--

LOCK TABLES `health_record` WRITE;
/*!40000 ALTER TABLE `health_record` DISABLE KEYS */;
INSERT INTO `health_record` VALUES (5,'All good',11,76,NULL,'2025-10-10 11:02:34');
/*!40000 ALTER TABLE `health_record` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_resets`
--

DROP TABLE IF EXISTS `password_resets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_resets` (
  `user_id` int(11) NOT NULL,
  `token` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  PRIMARY KEY (`user_id`),
  KEY `idx_token` (`token`),
  CONSTRAINT `fk_pwreset_user` FOREIGN KEY (`user_id`) REFERENCES `auth_user` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_resets`
--

LOCK TABLES `password_resets` WRITE;
/*!40000 ALTER TABLE `password_resets` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_resets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `patient`
--

DROP TABLE IF EXISTS `patient`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `patient` (
  `patient_ID` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `patient_name` varchar(255) NOT NULL,
  `patient_dob` date DEFAULT NULL,
  `patient_gender` varchar(45) DEFAULT NULL,
  `patient_ph` varchar(255) DEFAULT NULL,
  `patient_email` varchar(255) DEFAULT NULL,
  `patient_address` varchar(255) DEFAULT NULL,
  `patient_weight` float DEFAULT NULL,
  `patient_height` float DEFAULT NULL,
  `patient_blood` varchar(255) DEFAULT NULL,
  `patient_condition` varchar(255) DEFAULT NULL,
  `patient_nationality` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`patient_ID`),
  UNIQUE KEY `uq_patient_user` (`user_id`),
  UNIQUE KEY `uq_patient_email` (`patient_email`),
  CONSTRAINT `fk_patient_user` FOREIGN KEY (`user_id`) REFERENCES `auth_user` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `patient`
--

LOCK TABLES `patient` WRITE;
/*!40000 ALTER TABLE `patient` DISABLE KEYS */;
INSERT INTO `patient` VALUES (9,20,'Phu Thet Yi Paing','2002-05-02','Female',NULL,'paingphuthet52@gmail.com',NULL,NULL,NULL,NULL,NULL,NULL,'2025-10-10 10:20:44','2025-10-10 10:20:44'),(10,22,'Mee Mee','1998-10-16','Female',NULL,'beam.seintsanyay.mee@gmail.com',NULL,NULL,NULL,NULL,NULL,NULL,'2025-10-10 11:56:12','2025-10-10 11:56:12'),(11,24,'Petch','2000-01-01','Female',NULL,'petchee@gmail.com',NULL,NULL,NULL,NULL,NULL,NULL,'2025-10-10 15:50:17','2025-10-10 15:50:17');
/*!40000 ALTER TABLE `patient` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `prescription`
--

DROP TABLE IF EXISTS `prescription`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `prescription` (
  `prescription_ID` int(11) NOT NULL AUTO_INCREMENT,
  `prescription_date` datetime NOT NULL DEFAULT current_timestamp(),
  `prescription_description` varchar(255) DEFAULT NULL,
  `patient_ID` int(11) NOT NULL,
  `doctor_ID` int(11) NOT NULL,
  `appointment_ID` int(11) NOT NULL,
  PRIMARY KEY (`prescription_ID`),
  KEY `fk_presc_patient` (`patient_ID`),
  KEY `fk_presc_doctor` (`doctor_ID`),
  KEY `fk_presc_appointment` (`appointment_ID`),
  CONSTRAINT `fk_presc_appointment` FOREIGN KEY (`appointment_ID`) REFERENCES `appointment` (`appointment_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_presc_doctor` FOREIGN KEY (`doctor_ID`) REFERENCES `doctor` (`doctor_ID`) ON UPDATE CASCADE,
  CONSTRAINT `fk_presc_patient` FOREIGN KEY (`patient_ID`) REFERENCES `patient` (`patient_ID`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `prescription`
--

LOCK TABLES `prescription` WRITE;
/*!40000 ALTER TABLE `prescription` DISABLE KEYS */;
INSERT INTO `prescription` VALUES (11,'2025-10-10 11:01:14',NULL,9,8,57),(12,'2025-10-10 13:16:37',NULL,9,9,74),(13,'2025-10-10 16:03:00','All good',11,8,76);
/*!40000 ALTER TABLE `prescription` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `prescription_items`
--

DROP TABLE IF EXISTS `prescription_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `prescription_items` (
  `item_id` int(11) NOT NULL AUTO_INCREMENT,
  `prescription_ID` int(11) NOT NULL,
  `medicine_name` varchar(255) NOT NULL,
  `dosage` varchar(100) NOT NULL,
  `instructions` varchar(255) DEFAULT NULL,
  `duration_days` int(11) DEFAULT NULL,
  PRIMARY KEY (`item_id`),
  KEY `fk_pi_prescription` (`prescription_ID`),
  CONSTRAINT `fk_pi_prescription` FOREIGN KEY (`prescription_ID`) REFERENCES `prescription` (`prescription_ID`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `prescription_items`
--

LOCK TABLES `prescription_items` WRITE;
/*!40000 ALTER TABLE `prescription_items` DISABLE KEYS */;
INSERT INTO `prescription_items` VALUES (6,13,'Paracetamol','100mg','3 times a day',3);
/*!40000 ALTER TABLE `prescription_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `schedule_slot`
--

DROP TABLE IF EXISTS `schedule_slot`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `schedule_slot` (
  `slot_id` int(11) NOT NULL AUTO_INCREMENT,
  `doctor_id` int(11) NOT NULL,
  `start_dt` time NOT NULL,
  `end_dt` time NOT NULL,
  `status` enum('available','held','booked','blocked') NOT NULL DEFAULT 'available',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`slot_id`),
  UNIQUE KEY `uq_slot_doctor_start` (`doctor_id`,`start_dt`),
  KEY `idx_slot_start` (`start_dt`),
  CONSTRAINT `fk_slot_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `doctor` (`doctor_ID`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=426 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `schedule_slot`
--

LOCK TABLES `schedule_slot` WRITE;
/*!40000 ALTER TABLE `schedule_slot` DISABLE KEYS */;
INSERT INTO `schedule_slot` VALUES (222,8,'09:00:00','09:30:00','','2025-10-10 10:23:38'),(223,8,'09:30:00','10:00:00','','2025-10-10 10:23:38'),(224,8,'10:00:00','10:30:00','','2025-10-10 10:23:38'),(225,8,'10:30:00','11:00:00','booked','2025-10-10 10:23:38'),(226,8,'11:00:00','11:30:00','booked','2025-10-10 10:23:38'),(227,8,'11:30:00','12:00:00','booked','2025-10-10 10:23:38'),(228,8,'12:00:00','12:30:00','booked','2025-10-10 10:23:38'),(229,8,'12:30:00','13:00:00','booked','2025-10-10 10:23:38'),(230,8,'13:00:00','13:30:00','booked','2025-10-10 10:23:38'),(231,8,'13:30:00','14:00:00','booked','2025-10-10 10:23:38'),(232,8,'14:00:00','14:30:00','','2025-10-10 10:23:38'),(233,8,'14:30:00','15:00:00','booked','2025-10-10 10:23:38'),(234,8,'15:00:00','15:30:00','booked','2025-10-10 10:23:38'),(235,8,'15:30:00','16:00:00','','2025-10-10 10:23:38'),(236,8,'16:00:00','16:30:00','booked','2025-10-10 10:23:38'),(237,8,'16:30:00','17:00:00','','2025-10-10 10:23:38'),(238,8,'17:00:00','17:30:00','','2025-10-10 10:23:38'),(239,8,'17:30:00','18:00:00','booked','2025-10-10 10:23:38'),(240,8,'18:00:00','18:30:00','','2025-10-10 10:23:38'),(241,8,'18:30:00','19:00:00','booked','2025-10-10 10:23:38'),(242,8,'19:00:00','19:30:00','','2025-10-10 10:23:38'),(243,8,'19:30:00','20:00:00','available','2025-10-10 10:23:38'),(244,8,'20:00:00','20:30:00','available','2025-10-10 10:23:38'),(245,8,'20:30:00','21:00:00','available','2025-10-10 10:23:38'),(246,8,'21:00:00','21:30:00','available','2025-10-10 10:23:38'),(247,8,'21:30:00','22:00:00','available','2025-10-10 10:23:38'),(248,8,'22:00:00','22:30:00','available','2025-10-10 10:23:38'),(249,8,'22:30:00','23:00:00','available','2025-10-10 10:23:38'),(250,8,'23:00:00','23:30:00','booked','2025-10-10 10:23:38'),(280,9,'09:00:00','09:30:00','','2025-10-10 11:58:04'),(281,9,'09:30:00','10:00:00','','2025-10-10 11:58:04'),(282,9,'10:00:00','10:30:00','','2025-10-10 11:58:04'),(283,9,'10:30:00','11:00:00','','2025-10-10 11:58:04'),(284,9,'11:00:00','11:30:00','','2025-10-10 11:58:04'),(285,9,'11:30:00','12:00:00','','2025-10-10 11:58:04'),(286,9,'12:00:00','12:30:00','','2025-10-10 11:58:04'),(287,9,'12:30:00','13:00:00','','2025-10-10 11:58:04'),(288,9,'13:00:00','13:30:00','','2025-10-10 11:58:04'),(289,9,'13:30:00','14:00:00','booked','2025-10-10 11:58:04'),(290,9,'14:00:00','14:30:00','','2025-10-10 11:58:04'),(291,9,'14:30:00','15:00:00','','2025-10-10 11:58:04'),(292,9,'15:00:00','15:30:00','booked','2025-10-10 11:58:04'),(293,9,'15:30:00','16:00:00','','2025-10-10 11:58:04'),(294,9,'16:00:00','16:30:00','','2025-10-10 11:58:04'),(295,9,'16:30:00','17:00:00','','2025-10-10 11:58:04'),(296,9,'17:00:00','17:30:00','','2025-10-10 11:58:04'),(297,9,'17:30:00','18:00:00','','2025-10-10 11:58:04'),(298,9,'18:00:00','18:30:00','','2025-10-10 11:58:04'),(299,9,'18:30:00','19:00:00','','2025-10-10 11:58:04'),(300,9,'19:00:00','19:30:00','','2025-10-10 11:58:04'),(301,9,'19:30:00','20:00:00','available','2025-10-10 11:58:04'),(302,9,'20:00:00','20:30:00','available','2025-10-10 11:58:04'),(303,9,'20:30:00','21:00:00','available','2025-10-10 11:58:04'),(304,9,'21:00:00','21:30:00','available','2025-10-10 11:58:04'),(305,9,'21:30:00','22:00:00','available','2025-10-10 11:58:04'),(306,9,'22:00:00','22:30:00','available','2025-10-10 11:58:04'),(307,9,'22:30:00','23:00:00','available','2025-10-10 11:58:04'),(308,9,'23:00:00','23:30:00','available','2025-10-10 11:58:04'),(338,10,'09:00:00','09:30:00','','2025-10-10 12:08:17'),(339,10,'09:30:00','10:00:00','','2025-10-10 12:08:17'),(340,10,'10:00:00','10:30:00','','2025-10-10 12:08:17'),(341,10,'10:30:00','11:00:00','','2025-10-10 12:08:17'),(342,10,'11:00:00','11:30:00','','2025-10-10 12:08:17'),(343,10,'11:30:00','12:00:00','','2025-10-10 12:08:17'),(344,10,'12:00:00','12:30:00','','2025-10-10 12:08:17'),(345,10,'12:30:00','13:00:00','','2025-10-10 12:08:17'),(346,10,'13:00:00','13:30:00','','2025-10-10 12:08:17'),(347,10,'13:30:00','14:00:00','','2025-10-10 12:08:17'),(348,10,'14:00:00','14:30:00','','2025-10-10 12:08:17'),(349,10,'14:30:00','15:00:00','','2025-10-10 12:08:17'),(350,10,'15:00:00','15:30:00','','2025-10-10 12:08:17'),(351,10,'15:30:00','16:00:00','','2025-10-10 12:08:17'),(352,10,'16:00:00','16:30:00','','2025-10-10 12:08:17'),(353,10,'16:30:00','17:00:00','','2025-10-10 12:08:17'),(354,10,'17:00:00','17:30:00','','2025-10-10 12:08:17'),(355,10,'17:30:00','18:00:00','','2025-10-10 12:08:17'),(356,10,'18:00:00','18:30:00','','2025-10-10 12:08:17'),(357,10,'18:30:00','19:00:00','','2025-10-10 12:08:17'),(358,10,'19:00:00','19:30:00','','2025-10-10 12:08:17'),(359,10,'19:30:00','20:00:00','available','2025-10-10 12:08:17'),(360,10,'20:00:00','20:30:00','available','2025-10-10 12:08:17'),(361,10,'20:30:00','21:00:00','available','2025-10-10 12:08:17'),(362,10,'21:00:00','21:30:00','available','2025-10-10 12:08:17'),(363,10,'21:30:00','22:00:00','available','2025-10-10 12:08:17'),(364,10,'22:00:00','22:30:00','available','2025-10-10 12:08:17'),(365,10,'22:30:00','23:00:00','available','2025-10-10 12:08:17'),(366,10,'23:00:00','23:30:00','available','2025-10-10 12:08:17'),(396,11,'09:00:00','09:30:00','','2025-10-10 16:12:46'),(397,11,'09:30:00','10:00:00','','2025-10-10 16:12:46'),(398,11,'10:00:00','10:30:00','','2025-10-10 16:12:46'),(399,11,'10:30:00','11:00:00','','2025-10-10 16:12:46'),(400,11,'11:00:00','11:30:00','','2025-10-10 16:12:46'),(401,11,'11:30:00','12:00:00','','2025-10-10 16:12:46'),(402,11,'12:00:00','12:30:00','','2025-10-10 16:12:46'),(403,11,'12:30:00','13:00:00','','2025-10-10 16:12:46'),(404,11,'13:00:00','13:30:00','','2025-10-10 16:12:46'),(405,11,'13:30:00','14:00:00','','2025-10-10 16:12:46'),(406,11,'14:00:00','14:30:00','','2025-10-10 16:12:46'),(407,11,'14:30:00','15:00:00','','2025-10-10 16:12:46'),(408,11,'15:00:00','15:30:00','','2025-10-10 16:12:46'),(409,11,'15:30:00','16:00:00','','2025-10-10 16:12:46'),(410,11,'16:00:00','16:30:00','','2025-10-10 16:12:46'),(411,11,'16:30:00','17:00:00','','2025-10-10 16:12:46'),(412,11,'17:00:00','17:30:00','','2025-10-10 16:12:46'),(413,11,'17:30:00','18:00:00','','2025-10-10 16:12:46'),(414,11,'18:00:00','18:30:00','','2025-10-10 16:12:46'),(415,11,'18:30:00','19:00:00','','2025-10-10 16:12:46'),(416,11,'19:00:00','19:30:00','','2025-10-10 16:12:46'),(417,11,'19:30:00','20:00:00','available','2025-10-10 16:12:46'),(418,11,'20:00:00','20:30:00','available','2025-10-10 16:12:46'),(419,11,'20:30:00','21:00:00','available','2025-10-10 16:12:46'),(420,11,'21:00:00','21:30:00','available','2025-10-10 16:12:46'),(421,11,'21:30:00','22:00:00','available','2025-10-10 16:12:46'),(422,11,'22:00:00','22:30:00','available','2025-10-10 16:12:46'),(423,11,'22:30:00','23:00:00','available','2025-10-10 16:12:46'),(424,11,'23:00:00','23:30:00','available','2025-10-10 16:12:46');
/*!40000 ALTER TABLE `schedule_slot` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `service`
--

DROP TABLE IF EXISTS `service`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `service` (
  `service_ID` int(11) NOT NULL AUTO_INCREMENT,
  `service_name` varchar(255) NOT NULL,
  `service_description` varchar(255) DEFAULT NULL,
  `service_duration_min` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`service_ID`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `service`
--

LOCK TABLES `service` WRITE;
/*!40000 ALTER TABLE `service` DISABLE KEYS */;
INSERT INTO `service` VALUES (1,'General Medical Consultation','Get immediate medical attention for common health concerns. Our experienced doctors are available 24/7 to diagnose and treat minor illnesses and injuries.',30,'2025-10-02 11:09:35','2025-10-09 21:56:19'),(2,'Support for Mental Well-being','Connect with licensed mental health professionals for confidential counseling and support. Your mental well-being is as important as your physical health.',30,'2025-10-02 11:09:35','2025-10-09 21:56:19');
/*!40000 ALTER TABLE `service` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2025-10-11 14:03:39
