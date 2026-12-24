-- MySQL dump 10.13  Distrib 8.4.3, for Win64 (x86_64)
--
-- Host: localhost    Database: lamaa
-- ------------------------------------------------------
-- Server version	8.4.3

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Current Database: `lamaa`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `lamaa` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;

USE `lamaa`;

--
-- Table structure for table `accounting_periods`
--

DROP TABLE IF EXISTS `accounting_periods`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `accounting_periods` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `type` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'month',
  `year` int NOT NULL,
  `month` int DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `closed_by` bigint unsigned DEFAULT NULL,
  `closed_at` timestamp NULL DEFAULT NULL,
  `reopened_by` bigint unsigned DEFAULT NULL,
  `reopen_reason` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `accounting_periods_closed_by_foreign` (`closed_by`),
  KEY `accounting_periods_reopened_by_foreign` (`reopened_by`),
  KEY `accounting_periods_company_id_year_month_index` (`company_id`,`year`,`month`),
  CONSTRAINT `accounting_periods_closed_by_foreign` FOREIGN KEY (`closed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `accounting_periods_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `accounting_periods_reopened_by_foreign` FOREIGN KEY (`reopened_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `accounting_periods`
--

LOCK TABLES `accounting_periods` WRITE;
/*!40000 ALTER TABLE `accounting_periods` DISABLE KEYS */;
/*!40000 ALTER TABLE `accounting_periods` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `advance_installments`
--

DROP TABLE IF EXISTS `advance_installments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `advance_installments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `advance_id` bigint unsigned NOT NULL,
  `due_month` varchar(7) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'due',
  `payslip_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `advance_installments_advance_id_foreign` (`advance_id`),
  KEY `advance_installments_payslip_id_foreign` (`payslip_id`),
  CONSTRAINT `advance_installments_advance_id_foreign` FOREIGN KEY (`advance_id`) REFERENCES `advances` (`id`) ON DELETE CASCADE,
  CONSTRAINT `advance_installments_payslip_id_foreign` FOREIGN KEY (`payslip_id`) REFERENCES `payslips` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `advance_installments`
--

LOCK TABLES `advance_installments` WRITE;
/*!40000 ALTER TABLE `advance_installments` DISABLE KEYS */;
/*!40000 ALTER TABLE `advance_installments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `advances`
--

DROP TABLE IF EXISTS `advances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `advances` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `employee_id` bigint unsigned NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `installments_count` int NOT NULL,
  `installment_amount` decimal(10,2) NOT NULL,
  `first_due_month` varchar(7) COLLATE utf8mb4_unicode_ci NOT NULL,
  `remaining_amount` decimal(10,2) NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `advances_company_id_foreign` (`company_id`),
  KEY `advances_employee_id_foreign` (`employee_id`),
  CONSTRAINT `advances_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `advances_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `advances`
--

LOCK TABLES `advances` WRITE;
/*!40000 ALTER TABLE `advances` DISABLE KEYS */;
/*!40000 ALTER TABLE `advances` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `action` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `module` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `model_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `model_id` bigint unsigned DEFAULT NULL,
  `old_values` json DEFAULT NULL,
  `new_values` json DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `audit_logs_user_id_foreign` (`user_id`),
  KEY `audit_logs_company_id_created_at_index` (`company_id`,`created_at`),
  CONSTRAINT `audit_logs_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
INSERT INTO `audit_logs` VALUES (1,1,1,'expense_created','expenses','سند صرف EXP-2026-00001','App\\Models\\Expense',1,NULL,NULL,'127.0.0.1','curl/8.13.0','2026-12-02 07:18:11','2026-12-02 07:18:11'),(2,1,1,'stock_issued','inventory','صرف 1 من شامبو سيارات مركّز','App\\Models\\StockIssue',1,NULL,NULL,'127.0.0.1','curl/8.13.0','2026-12-02 07:18:12','2026-12-02 07:18:12'),(3,1,1,'user_created','users','حفظ مستخدم: TestCashier','App\\Models\\User',7,NULL,NULL,'127.0.0.1','curl/8.13.0','2026-12-02 07:18:14','2026-12-02 07:18:14'),(4,1,1,'payroll_generated','payroll','توليد مسير 2026-12 لعدد 3 موظف',NULL,NULL,NULL,NULL,'127.0.0.1','curl/8.13.0','2026-12-02 07:18:15','2026-12-02 07:18:15'),(5,1,1,'transfer_sent','transfers','إرسال نقل TRF-2026-00001','App\\Models\\StockTransfer',1,NULL,NULL,'127.0.0.1','curl/8.13.0','2026-12-02 07:18:50','2026-12-02 07:18:50'),(6,1,1,'transfer_received','transfers','استلام نقل TRF-2026-00001','App\\Models\\StockTransfer',1,NULL,NULL,'127.0.0.1','curl/8.13.0','2026-12-02 07:18:51','2026-12-02 07:18:51'),(7,1,1,'stock_count_posted','inventory','ترحيل جرد رقم 1','App\\Models\\StockCount',1,NULL,NULL,'127.0.0.1','curl/8.13.0','2026-12-02 07:18:54','2026-12-02 07:18:54'),(8,1,1,'purchase_posted','purchases','ترحيل فاتورة شراء PUR-2026-00001','App\\Models\\PurchaseInvoice',1,NULL,NULL,'127.0.0.1','curl/8.13.0','2026-12-02 07:19:50','2026-12-02 07:19:50'),(9,1,1,'vehicle_created','customers','إضافة سيارة TEST-999','App\\Models\\Vehicle',3,NULL,NULL,'127.0.0.1','curl/8.13.0','2026-12-02 10:50:31','2026-12-02 10:50:31'),(10,1,1,'wallet_credit','customers','تعديل محفظة أحمد العتيبي','App\\Models\\Customer',1,NULL,NULL,'127.0.0.1','curl/8.13.0','2026-12-02 10:51:35','2026-12-02 10:51:35'),(11,1,1,'support_created','support','تذكرة دعم: Test support ticket','App\\Models\\SupportTicket',1,NULL,NULL,'127.0.0.1','curl/8.13.0','2026-12-02 10:56:23','2026-12-02 10:56:23'),(12,1,1,'payroll_updated','payroll','تعديل مسير #1','App\\Models\\Payslip',1,NULL,NULL,'127.0.0.1','curl/8.13.0','2026-12-02 11:00:49','2026-12-02 11:00:49'),(13,1,1,'purchase_paid','purchases','دفعة على فاتورة PUR-2026-00001','App\\Models\\PurchaseInvoice',1,NULL,NULL,'127.0.0.1','curl/8.13.0','2026-12-02 11:00:50','2026-12-02 11:00:50'),(14,2,6,'support_created','support','تذكرة دعم: نان','App\\Models\\SupportTicket',2,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-12-02 11:29:09','2026-12-02 11:29:09');
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `booking_services`
--

DROP TABLE IF EXISTS `booking_services`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `booking_services` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `booking_id` bigint unsigned NOT NULL,
  `service_id` bigint unsigned NOT NULL,
  `quantity` decimal(8,2) NOT NULL DEFAULT '1.00',
  `price` decimal(10,2) NOT NULL DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `booking_services_booking_id_foreign` (`booking_id`),
  KEY `booking_services_service_id_foreign` (`service_id`),
  CONSTRAINT `booking_services_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  CONSTRAINT `booking_services_service_id_foreign` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `booking_services`
--

LOCK TABLES `booking_services` WRITE;
/*!40000 ALTER TABLE `booking_services` DISABLE KEYS */;
INSERT INTO `booking_services` VALUES (1,1,1,1.00,35.00,'2026-12-02 11:07:24','2026-12-02 11:07:24');
/*!40000 ALTER TABLE `booking_services` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bookings`
--

DROP TABLE IF EXISTS `bookings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bookings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned NOT NULL,
  `customer_id` bigint unsigned DEFAULT NULL,
  `vehicle_id` bigint unsigned DEFAULT NULL,
  `customer_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `customer_phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `starts_at` timestamp NOT NULL,
  `ends_at` timestamp NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `source` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'web',
  `invoice_id` bigint unsigned DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `bookings_branch_id_foreign` (`branch_id`),
  KEY `bookings_customer_id_foreign` (`customer_id`),
  KEY `bookings_vehicle_id_foreign` (`vehicle_id`),
  KEY `bookings_invoice_id_foreign` (`invoice_id`),
  KEY `bookings_company_id_branch_id_starts_at_index` (`company_id`,`branch_id`,`starts_at`),
  CONSTRAINT `bookings_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `bookings_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `bookings_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `bookings_invoice_id_foreign` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE SET NULL,
  CONSTRAINT `bookings_vehicle_id_foreign` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bookings`
--

LOCK TABLES `bookings` WRITE;
/*!40000 ALTER TABLE `bookings` DISABLE KEYS */;
INSERT INTO `bookings` VALUES (1,1,1,3,4,'فهد السالم','0555555555','2026-12-15 07:00:00','2026-12-15 07:30:00','pending','web',NULL,NULL,'2026-12-02 11:07:24','2026-12-02 11:07:24');
/*!40000 ALTER TABLE `bookings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `branch_user`
--

DROP TABLE IF EXISTS `branch_user`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `branch_user` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `branch_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `branch_user_branch_id_user_id_unique` (`branch_id`,`user_id`),
  KEY `branch_user_user_id_foreign` (`user_id`),
  CONSTRAINT `branch_user_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `branch_user_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `branch_user`
--

LOCK TABLES `branch_user` WRITE;
/*!40000 ALTER TABLE `branch_user` DISABLE KEYS */;
INSERT INTO `branch_user` VALUES (1,1,2,'2026-12-02 06:37:11','2026-12-02 06:37:11'),(2,1,3,'2026-12-02 06:37:11','2026-12-02 06:37:11');
/*!40000 ALTER TABLE `branch_user` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `branches`
--

DROP TABLE IF EXISTS `branches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `branches` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'branch',
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `lat` decimal(10,8) DEFAULT NULL,
  `lng` decimal(11,8) DEFAULT NULL,
  `capacity` int NOT NULL DEFAULT '4',
  `working_hours` json DEFAULT NULL,
  `busy_until` timestamp NULL DEFAULT NULL,
  `invoice_prefix` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'INV',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `branches_company_id_code_unique` (`company_id`,`code`),
  KEY `branches_company_id_type_index` (`company_id`,`type`),
  CONSTRAINT `branches_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `branches`
--

LOCK TABLES `branches` WRITE;
/*!40000 ALTER TABLE `branches` DISABLE KEYS */;
INSERT INTO `branches` VALUES (1,1,'فرع الملز','MLZ','branch','0112345678','الرياض - الملز - شارع العليا',NULL,NULL,6,'{\"fri\": {\"open\": \"14:00\", \"close\": \"23:00\"}, \"mon\": {\"open\": \"09:00\", \"close\": \"23:00\"}, \"sat\": {\"open\": \"09:00\", \"close\": \"23:00\"}, \"sun\": {\"open\": \"09:00\", \"close\": \"23:00\"}, \"thu\": {\"open\": \"09:00\", \"close\": \"23:00\"}, \"tue\": {\"open\": \"09:00\", \"close\": \"23:00\"}, \"wed\": {\"open\": \"09:00\", \"close\": \"23:00\"}}',NULL,'MLZ',1,'2026-12-02 06:37:10','2026-12-02 06:37:10'),(2,1,'المستودع الرئيسي','WH','warehouse',NULL,NULL,NULL,NULL,0,NULL,NULL,'WH',1,'2026-12-02 06:37:10','2026-12-02 06:37:10'),(3,2,'فرع النخبة','ELT','branch',NULL,NULL,NULL,NULL,4,NULL,NULL,'ELT',1,'2026-12-02 06:37:13','2026-12-02 06:37:13');
/*!40000 ALTER TABLE `branches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache_locks`
--

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cash_movements`
--

DROP TABLE IF EXISTS `cash_movements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cash_movements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `shift_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned NOT NULL,
  `type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `reference_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference_id` bigint unsigned DEFAULT NULL,
  `notes` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `occurred_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cash_movements_company_id_foreign` (`company_id`),
  KEY `cash_movements_shift_id_foreign` (`shift_id`),
  KEY `cash_movements_branch_id_foreign` (`branch_id`),
  KEY `cash_movements_created_by_foreign` (`created_by`),
  CONSTRAINT `cash_movements_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cash_movements_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cash_movements_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `cash_movements_shift_id_foreign` FOREIGN KEY (`shift_id`) REFERENCES `shifts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cash_movements`
--

LOCK TABLES `cash_movements` WRITE;
/*!40000 ALTER TABLE `cash_movements` DISABLE KEYS */;
/*!40000 ALTER TABLE `cash_movements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `commission_rules`
--

DROP TABLE IF EXISTS `commission_rules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `commission_rules` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `service_id` bigint unsigned DEFAULT NULL,
  `type` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'fixed',
  `value` decimal(10,2) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `commission_rules_company_id_foreign` (`company_id`),
  KEY `commission_rules_service_id_foreign` (`service_id`),
  CONSTRAINT `commission_rules_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `commission_rules_service_id_foreign` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `commission_rules`
--

LOCK TABLES `commission_rules` WRITE;
/*!40000 ALTER TABLE `commission_rules` DISABLE KEYS */;
INSERT INTO `commission_rules` VALUES (1,1,2,'fixed',5.00,1,'2026-12-02 06:37:13','2026-12-02 06:37:13'),(2,1,7,'fixed',20.00,1,'2026-12-02 06:37:13','2026-12-02 06:37:13');
/*!40000 ALTER TABLE `commission_rules` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `commissions`
--

DROP TABLE IF EXISTS `commissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `commissions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `employee_id` bigint unsigned NOT NULL,
  `invoice_item_id` bigint unsigned DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `commissions_employee_id_foreign` (`employee_id`),
  KEY `commissions_invoice_item_id_foreign` (`invoice_item_id`),
  KEY `commissions_company_id_status_index` (`company_id`,`status`),
  CONSTRAINT `commissions_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `commissions_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `commissions_invoice_item_id_foreign` FOREIGN KEY (`invoice_item_id`) REFERENCES `invoice_items` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `commissions`
--

LOCK TABLES `commissions` WRITE;
/*!40000 ALTER TABLE `commissions` DISABLE KEYS */;
/*!40000 ALTER TABLE `commissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `companies`
--

DROP TABLE IF EXISTS `companies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `companies` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name_ar` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_en` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `slug` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `logo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `vat_number` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cr_number` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `building_number` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `street_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `district` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `city` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `postal_code` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `additional_number` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `currency` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'SAR',
  `vat_rate` decimal(5,2) NOT NULL DEFAULT '15.00',
  `global_discount_percent` decimal(5,2) NOT NULL DEFAULT '0.00',
  `allow_negative_stock` tinyint(1) NOT NULL DEFAULT '0',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'trial',
  `trial_ends_at` timestamp NULL DEFAULT NULL,
  `settings` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `companies_slug_unique` (`slug`),
  KEY `companies_status_index` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `companies`
--

LOCK TABLES `companies` WRITE;
/*!40000 ALTER TABLE `companies` DISABLE KEYS */;
INSERT INTO `companies` VALUES (1,'مغاسل لمعة','Lamaa Car Wash','lamaa',NULL,'310123456700003','1010123456','1234','شارع العليا','الملز','الرياض','12629','5678','0112345678','info@lamaa.sa','SAR',15.00,0.00,0,'active',NULL,NULL,'2026-12-02 06:37:10','2026-12-02 06:37:10'),(2,'غسيل النخبة','Elite Wash','elite',NULL,NULL,NULL,NULL,NULL,NULL,'جدة',NULL,NULL,'0122345678',NULL,'SAR',15.00,0.00,0,'active',NULL,NULL,'2026-12-02 06:37:13','2026-12-02 06:37:13');
/*!40000 ALTER TABLE `companies` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customer_subscriptions`
--

DROP TABLE IF EXISTS `customer_subscriptions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `customer_subscriptions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `plan_id` bigint unsigned NOT NULL,
  `customer_id` bigint unsigned NOT NULL,
  `vehicle_id` bigint unsigned DEFAULT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `sale_invoice_id` bigint unsigned DEFAULT NULL,
  `visits_total` int NOT NULL,
  `visits_used` int NOT NULL DEFAULT '0',
  `starts_at` date NOT NULL,
  `expires_at` date NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `price_paid` decimal(10,2) NOT NULL DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `customer_subscriptions_plan_id_foreign` (`plan_id`),
  KEY `customer_subscriptions_customer_id_foreign` (`customer_id`),
  KEY `customer_subscriptions_vehicle_id_foreign` (`vehicle_id`),
  KEY `customer_subscriptions_branch_id_foreign` (`branch_id`),
  KEY `customer_subscriptions_company_id_status_index` (`company_id`,`status`),
  KEY `customer_subscriptions_sale_invoice_id_index` (`sale_invoice_id`),
  CONSTRAINT `customer_subscriptions_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `customer_subscriptions_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `customer_subscriptions_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `customer_subscriptions_plan_id_foreign` FOREIGN KEY (`plan_id`) REFERENCES `subscription_plans` (`id`) ON DELETE CASCADE,
  CONSTRAINT `customer_subscriptions_vehicle_id_foreign` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customer_subscriptions`
--

LOCK TABLES `customer_subscriptions` WRITE;
/*!40000 ALTER TABLE `customer_subscriptions` DISABLE KEYS */;
INSERT INTO `customer_subscriptions` VALUES (1,1,1,1,1,1,NULL,5,1,'2026-11-22','2026-12-05','active',120.00,'2026-12-02 06:37:13','2026-12-02 06:37:13');
/*!40000 ALTER TABLE `customer_subscriptions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customers`
--

DROP TABLE IF EXISTS `customers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `customers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `wallet_balance` decimal(10,2) NOT NULL DEFAULT '0.00',
  `loyalty_points` int NOT NULL DEFAULT '0',
  `source` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pos',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `customers_company_id_phone_unique` (`company_id`,`phone`),
  KEY `customers_company_id_name_index` (`company_id`,`name`),
  CONSTRAINT `customers_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customers`
--

LOCK TABLES `customers` WRITE;
/*!40000 ALTER TABLE `customers` DISABLE KEYS */;
INSERT INTO `customers` VALUES (1,1,'أحمد العتيبي','0501111111','ahmed@example.com',NULL,150.00,30,'pos','2026-12-02 06:37:12','2026-12-02 10:51:36'),(2,1,'سارة القحطاني','0502222222',NULL,NULL,0.00,10,'booking','2026-12-02 06:37:12','2026-12-02 06:37:12'),(3,1,'فهد السالم','0555555555',NULL,NULL,0.00,0,'booking','2026-12-02 11:07:24','2026-12-02 11:07:24');
/*!40000 ALTER TABLE `customers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `discount_codes`
--

DROP TABLE IF EXISTS `discount_codes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `discount_codes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'percent',
  `value` decimal(10,2) NOT NULL,
  `min_order` decimal(10,2) NOT NULL DEFAULT '0.00',
  `max_uses` int DEFAULT NULL,
  `used_count` int NOT NULL DEFAULT '0',
  `starts_at` date DEFAULT NULL,
  `expires_at` date DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `discount_codes_company_id_code_unique` (`company_id`,`code`),
  CONSTRAINT `discount_codes_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `discount_codes`
--

LOCK TABLES `discount_codes` WRITE;
/*!40000 ALTER TABLE `discount_codes` DISABLE KEYS */;
INSERT INTO `discount_codes` VALUES (1,1,'WELCOME10','percent',10.00,50.00,100,0,NULL,'2027-03-02',1,'2026-12-02 06:37:13','2026-12-02 06:37:13');
/*!40000 ALTER TABLE `discount_codes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `employees`
--

DROP TABLE IF EXISTS `employees`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `employees` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `job_title` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `national_id` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `iqama_expiry` date DEFAULT NULL,
  `hire_date` date DEFAULT NULL,
  `salary_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'monthly',
  `salary_amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `employees_branch_id_foreign` (`branch_id`),
  KEY `employees_user_id_foreign` (`user_id`),
  KEY `employees_company_id_is_active_index` (`company_id`,`is_active`),
  CONSTRAINT `employees_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `employees_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `employees_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `employees`
--

LOCK TABLES `employees` WRITE;
/*!40000 ALTER TABLE `employees` DISABLE KEYS */;
INSERT INTO `employees` VALUES (1,1,1,NULL,'محمد الغامدي',NULL,'فني غسيل',NULL,'2026-12-12','2025-12-02','monthly',3000.00,1,'2026-12-02 06:37:13','2026-12-02 06:37:13'),(2,1,1,NULL,'خالد الشهري',NULL,'فني تلميع',NULL,NULL,'2025-12-02','monthly',3500.00,1,'2026-12-02 06:37:13','2026-12-02 06:37:13'),(3,1,1,2,'عبدالله الحربي',NULL,'مشرف فرع',NULL,NULL,'2025-12-02','monthly',5000.00,1,'2026-12-02 06:37:13','2026-12-02 06:37:13');
/*!40000 ALTER TABLE `employees` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `expense_categories`
--

DROP TABLE IF EXISTS `expense_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `expense_categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `expense_categories_company_id_foreign` (`company_id`),
  CONSTRAINT `expense_categories_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `expense_categories`
--

LOCK TABLES `expense_categories` WRITE;
/*!40000 ALTER TABLE `expense_categories` DISABLE KEYS */;
INSERT INTO `expense_categories` VALUES (1,1,'إيجار','2026-12-02 06:37:13','2026-12-02 06:37:13'),(2,1,'كهرباء ومياه','2026-12-02 06:37:13','2026-12-02 06:37:13'),(3,1,'صيانة معدات','2026-12-02 06:37:13','2026-12-02 06:37:13'),(4,1,'إكراميات','2026-12-02 06:37:13','2026-12-02 06:37:13'),(5,1,'نقل','2026-12-02 06:37:13','2026-12-02 06:37:13'),(6,1,'ضيافة','2026-12-02 06:37:13','2026-12-02 06:37:13');
/*!40000 ALTER TABLE `expense_categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `expense_payments`
--

DROP TABLE IF EXISTS `expense_payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `expense_payments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `expense_id` bigint unsigned NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `method` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'cash',
  `paid_at` timestamp NOT NULL,
  `notes` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `expense_payments_expense_id_foreign` (`expense_id`),
  CONSTRAINT `expense_payments_expense_id_foreign` FOREIGN KEY (`expense_id`) REFERENCES `expenses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `expense_payments`
--

LOCK TABLES `expense_payments` WRITE;
/*!40000 ALTER TABLE `expense_payments` DISABLE KEYS */;
/*!40000 ALTER TABLE `expense_payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `expenses`
--

DROP TABLE IF EXISTS `expenses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `expenses` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `category_id` bigint unsigned DEFAULT NULL,
  `expense_date` date NOT NULL,
  `voucher_no` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reference_no` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `paid_amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'paid',
  `is_recurring` tinyint(1) NOT NULL DEFAULT '0',
  `recurrence` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `attachment` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `expenses_voucher_no_unique` (`voucher_no`),
  KEY `expenses_company_id_foreign` (`company_id`),
  KEY `expenses_branch_id_foreign` (`branch_id`),
  KEY `expenses_category_id_foreign` (`category_id`),
  KEY `expenses_created_by_foreign` (`created_by`),
  CONSTRAINT `expenses_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `expenses_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `expense_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `expenses_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `expenses_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `expenses`
--

LOCK TABLES `expenses` WRITE;
/*!40000 ALTER TABLE `expenses` DISABLE KEYS */;
/*!40000 ALTER TABLE `expenses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `failed_jobs`
--

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `incomes`
--

DROP TABLE IF EXISTS `incomes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `incomes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `income_date` date NOT NULL,
  `voucher_no` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `incomes_voucher_no_unique` (`voucher_no`),
  KEY `incomes_company_id_foreign` (`company_id`),
  KEY `incomes_branch_id_foreign` (`branch_id`),
  KEY `incomes_created_by_foreign` (`created_by`),
  CONSTRAINT `incomes_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `incomes_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `incomes_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `incomes`
--

LOCK TABLES `incomes` WRITE;
/*!40000 ALTER TABLE `incomes` DISABLE KEYS */;
/*!40000 ALTER TABLE `incomes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `invoice_items`
--

DROP TABLE IF EXISTS `invoice_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `invoice_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `invoice_id` bigint unsigned NOT NULL,
  `kind` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'service',
  `service_id` bigint unsigned DEFAULT NULL,
  `bundle_id` bigint unsigned DEFAULT NULL,
  `plan_id` bigint unsigned DEFAULT NULL,
  `item_id` bigint unsigned DEFAULT NULL,
  `name_snapshot` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity` decimal(8,2) NOT NULL DEFAULT '1.00',
  `unit_price` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `cost_snapshot` decimal(10,2) NOT NULL DEFAULT '0.00',
  `is_covered_by_subscription` tinyint(1) NOT NULL DEFAULT '0',
  `subscription_id` bigint unsigned DEFAULT NULL,
  `assigned_employee_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `invoice_items_invoice_id_foreign` (`invoice_id`),
  KEY `invoice_items_service_id_foreign` (`service_id`),
  KEY `invoice_items_bundle_id_foreign` (`bundle_id`),
  KEY `invoice_items_plan_id_foreign` (`plan_id`),
  KEY `invoice_items_item_id_foreign` (`item_id`),
  KEY `invoice_items_subscription_id_foreign` (`subscription_id`),
  KEY `invoice_items_assigned_employee_id_foreign` (`assigned_employee_id`),
  CONSTRAINT `invoice_items_assigned_employee_id_foreign` FOREIGN KEY (`assigned_employee_id`) REFERENCES `employees` (`id`) ON DELETE SET NULL,
  CONSTRAINT `invoice_items_bundle_id_foreign` FOREIGN KEY (`bundle_id`) REFERENCES `service_bundles` (`id`) ON DELETE SET NULL,
  CONSTRAINT `invoice_items_invoice_id_foreign` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE,
  CONSTRAINT `invoice_items_item_id_foreign` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`) ON DELETE SET NULL,
  CONSTRAINT `invoice_items_plan_id_foreign` FOREIGN KEY (`plan_id`) REFERENCES `subscription_plans` (`id`) ON DELETE SET NULL,
  CONSTRAINT `invoice_items_service_id_foreign` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE SET NULL,
  CONSTRAINT `invoice_items_subscription_id_foreign` FOREIGN KEY (`subscription_id`) REFERENCES `customer_subscriptions` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoice_items`
--

LOCK TABLES `invoice_items` WRITE;
/*!40000 ALTER TABLE `invoice_items` DISABLE KEYS */;
INSERT INTO `invoice_items` VALUES (1,1,'service',2,NULL,NULL,NULL,'غسيل داخلي وخارجي',1.00,110.00,110.00,0.00,0,NULL,NULL,'2026-12-02 06:37:13','2026-12-02 06:37:13'),(2,2,'service',1,NULL,NULL,NULL,'غسيل خارجي سريع',1.00,70.00,70.00,0.00,0,NULL,NULL,'2026-12-02 06:37:13','2026-12-02 06:37:13'),(3,3,'service',4,NULL,NULL,NULL,'تلميع إطارات',1.00,15.00,15.00,0.00,0,NULL,NULL,'2026-12-02 06:37:13','2026-12-02 06:37:13'),(4,4,'service',7,NULL,NULL,NULL,'تلميع ساطع',1.00,250.00,250.00,0.00,0,NULL,NULL,'2026-12-02 06:37:13','2026-12-02 06:37:13'),(5,5,'service',3,NULL,NULL,NULL,'غسيل بخار',1.00,20.00,20.00,0.00,0,NULL,NULL,'2026-12-02 06:37:13','2026-12-02 06:37:13'),(6,6,'service',2,NULL,NULL,NULL,'غسيل داخلي وخارجي',1.00,80.00,80.00,0.00,0,NULL,NULL,'2026-12-02 06:37:13','2026-12-02 06:37:13'),(8,9,'service',9,NULL,NULL,NULL,'غسيل داخلي وخارجي',2.00,80.00,160.00,0.00,0,NULL,NULL,'2026-12-02 11:31:05','2026-12-02 11:31:05'),(9,9,'service',10,NULL,NULL,NULL,'غسيل بخار',1.00,70.00,70.00,0.00,0,NULL,NULL,'2026-12-02 11:31:05','2026-12-02 11:31:05');
/*!40000 ALTER TABLE `invoice_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `invoice_payments`
--

DROP TABLE IF EXISTS `invoice_payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `invoice_payments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `invoice_id` bigint unsigned NOT NULL,
  `shift_id` bigint unsigned DEFAULT NULL,
  `method` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'cash',
  `amount` decimal(10,2) NOT NULL,
  `reference_number` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `paid_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `invoice_payments_invoice_id_foreign` (`invoice_id`),
  KEY `invoice_payments_shift_id_foreign` (`shift_id`),
  CONSTRAINT `invoice_payments_invoice_id_foreign` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE,
  CONSTRAINT `invoice_payments_shift_id_foreign` FOREIGN KEY (`shift_id`) REFERENCES `shifts` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoice_payments`
--

LOCK TABLES `invoice_payments` WRITE;
/*!40000 ALTER TABLE `invoice_payments` DISABLE KEYS */;
INSERT INTO `invoice_payments` VALUES (1,1,1,'pos_card',126.50,NULL,'2026-12-01 12:06:00','2026-12-02 06:37:13','2026-12-02 06:37:13'),(2,2,1,'cash',80.50,NULL,'2026-12-01 08:49:00','2026-12-02 06:37:13','2026-12-02 06:37:13'),(3,3,1,'cash',17.25,NULL,'2026-12-01 14:12:00','2026-12-02 06:37:13','2026-12-02 06:37:13'),(4,4,1,'pos_card',287.50,NULL,'2026-12-01 11:14:00','2026-12-02 06:37:13','2026-12-02 06:37:13'),(5,5,1,'cash',23.00,NULL,'2026-12-01 12:08:00','2026-12-02 06:37:13','2026-12-02 06:37:13'),(6,6,1,'cash',92.00,NULL,'2026-12-01 06:05:00','2026-12-02 06:37:13','2026-12-02 06:37:13'),(8,9,3,'cash',264.50,NULL,'2026-12-02 11:31:05','2026-12-02 11:31:05','2026-12-02 11:31:05');
/*!40000 ALTER TABLE `invoice_payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `invoices`
--

DROP TABLE IF EXISTS `invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `invoices` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned NOT NULL,
  `number` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'sale',
  `customer_id` bigint unsigned DEFAULT NULL,
  `vehicle_id` bigint unsigned DEFAULT NULL,
  `shift_id` bigint unsigned DEFAULT NULL,
  `booking_id` bigint unsigned DEFAULT NULL,
  `parent_invoice_id` bigint unsigned DEFAULT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'paid',
  `subtotal` decimal(10,2) NOT NULL DEFAULT '0.00',
  `discount_type` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `discount_value` decimal(10,2) NOT NULL DEFAULT '0.00',
  `discount_amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `vat_rate` decimal(5,2) NOT NULL DEFAULT '15.00',
  `vat_amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `total` decimal(10,2) NOT NULL DEFAULT '0.00',
  `paid_amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `change_amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `estimated_cost` decimal(10,2) NOT NULL DEFAULT '0.00',
  `estimated_profit` decimal(10,2) NOT NULL DEFAULT '0.00',
  `cashier_id` bigint unsigned DEFAULT NULL,
  `issued_at` timestamp NULL DEFAULT NULL,
  `printed_count` int NOT NULL DEFAULT '0',
  `qr_payload` text COLLATE utf8mb4_unicode_ci,
  `cancel_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `cancelled_by` bigint unsigned DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoices_number_unique` (`number`),
  KEY `invoices_branch_id_foreign` (`branch_id`),
  KEY `invoices_customer_id_foreign` (`customer_id`),
  KEY `invoices_vehicle_id_foreign` (`vehicle_id`),
  KEY `invoices_shift_id_foreign` (`shift_id`),
  KEY `invoices_cashier_id_foreign` (`cashier_id`),
  KEY `invoices_cancelled_by_foreign` (`cancelled_by`),
  KEY `invoices_company_id_branch_id_status_index` (`company_id`,`branch_id`,`status`),
  KEY `invoices_company_id_issued_at_index` (`company_id`,`issued_at`),
  KEY `invoices_booking_id_index` (`booking_id`),
  KEY `invoices_parent_invoice_id_index` (`parent_invoice_id`),
  CONSTRAINT `invoices_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `invoices_cancelled_by_foreign` FOREIGN KEY (`cancelled_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `invoices_cashier_id_foreign` FOREIGN KEY (`cashier_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `invoices_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `invoices_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `invoices_shift_id_foreign` FOREIGN KEY (`shift_id`) REFERENCES `shifts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `invoices_vehicle_id_foreign` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoices`
--

LOCK TABLES `invoices` WRITE;
/*!40000 ALTER TABLE `invoices` DISABLE KEYS */;
INSERT INTO `invoices` VALUES (1,1,1,'MLZ-2026-00001','sale',1,1,1,NULL,NULL,'paid',110.00,NULL,0.00,0.00,15.00,16.50,126.50,126.50,0.00,0.00,0.00,3,'2026-12-01 12:06:00',5,NULL,NULL,NULL,NULL,NULL,'2026-12-02 06:37:13','2026-12-02 11:01:57'),(2,1,1,'MLZ-2026-00002','sale',NULL,NULL,1,NULL,NULL,'paid',70.00,NULL,0.00,0.00,15.00,10.50,80.50,80.50,0.00,0.00,0.00,3,'2026-12-01 08:49:00',0,NULL,NULL,NULL,NULL,NULL,'2026-12-02 06:37:13','2026-12-02 06:37:13'),(3,1,1,'MLZ-2026-00003','sale',1,1,1,NULL,NULL,'paid',15.00,NULL,0.00,0.00,15.00,2.25,17.25,17.25,0.00,0.00,0.00,3,'2026-12-01 14:12:00',0,NULL,NULL,NULL,NULL,NULL,'2026-12-02 06:37:13','2026-12-02 06:37:13'),(4,1,1,'MLZ-2026-00004','sale',NULL,NULL,1,NULL,NULL,'paid',250.00,NULL,0.00,0.00,15.00,37.50,287.50,287.50,0.00,0.00,0.00,3,'2026-12-01 11:14:00',0,NULL,NULL,NULL,NULL,NULL,'2026-12-02 06:37:13','2026-12-02 06:37:13'),(5,1,1,'MLZ-2026-00005','sale',1,1,1,NULL,NULL,'paid',20.00,NULL,0.00,0.00,15.00,3.00,23.00,23.00,0.00,0.00,0.00,3,'2026-12-01 12:08:00',0,NULL,NULL,NULL,NULL,NULL,'2026-12-02 06:37:13','2026-12-02 06:37:13'),(6,1,1,'MLZ-2026-00006','sale',NULL,NULL,1,NULL,NULL,'paid',80.00,NULL,0.00,0.00,15.00,12.00,92.00,92.00,0.00,0.00,0.00,3,'2026-12-01 06:05:00',0,NULL,NULL,NULL,NULL,NULL,'2026-12-02 06:37:13','2026-12-02 06:37:13'),(9,2,3,'ELT-2026-00001','sale',NULL,NULL,3,NULL,NULL,'paid',230.00,NULL,0.00,0.00,15.00,34.50,264.50,264.50,235.50,0.00,230.00,6,'2026-12-02 11:31:05',0,'ARXYutiz2YrZhCDYp9mE2YbYrtio2KkCAAMZMjAyNi0xMi0wMlQxNDozMTowNSswMDowMAQGMjY0LjUwBQUzNC41MA==',NULL,NULL,NULL,NULL,'2026-12-02 11:31:05','2026-12-02 11:31:05');
/*!40000 ALTER TABLE `invoices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `item_categories`
--

DROP TABLE IF EXISTS `item_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `item_categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `item_categories_company_id_foreign` (`company_id`),
  CONSTRAINT `item_categories_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `item_categories`
--

LOCK TABLES `item_categories` WRITE;
/*!40000 ALTER TABLE `item_categories` DISABLE KEYS */;
INSERT INTO `item_categories` VALUES (1,1,'مواد كيميائية','2026-12-02 06:37:12','2026-12-02 06:37:12'),(2,1,'عُهد وأدوات','2026-12-02 06:37:12','2026-12-02 06:37:12'),(3,1,'منتجات تجزئة','2026-12-02 06:37:12','2026-12-02 06:37:12');
/*!40000 ALTER TABLE `item_categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `items`
--

DROP TABLE IF EXISTS `items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_ar` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_en` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `item_class` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'main',
  `category_id` bigint unsigned DEFAULT NULL,
  `unit_id` bigint unsigned DEFAULT NULL,
  `min_stock` decimal(10,2) NOT NULL DEFAULT '0.00',
  `reorder_qty` decimal(10,2) NOT NULL DEFAULT '0.00',
  `is_diluted` tinyint(1) NOT NULL DEFAULT '0',
  `dilution_water_parts` decimal(5,2) NOT NULL DEFAULT '0.00',
  `cost_price` decimal(10,2) NOT NULL DEFAULT '0.00',
  `sale_price` decimal(10,2) NOT NULL DEFAULT '0.00',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `items_company_id_code_unique` (`company_id`,`code`),
  KEY `items_category_id_foreign` (`category_id`),
  KEY `items_unit_id_foreign` (`unit_id`),
  KEY `items_company_id_item_class_index` (`company_id`,`item_class`),
  CONSTRAINT `items_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `item_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `items_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `items_unit_id_foreign` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `items`
--

LOCK TABLES `items` WRITE;
/*!40000 ALTER TABLE `items` DISABLE KEYS */;
INSERT INTO `items` VALUES (1,1,'CHM-001','شامبو سيارات مركّز',NULL,'main',1,1,5.00,20.00,1,5.00,20.00,0.00,1,'2026-12-02 06:37:12','2026-12-02 07:19:50'),(2,1,'PLS-001','ملمع إطارات',NULL,'main',1,1,3.00,10.00,0,0.00,25.00,0.00,1,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(3,1,'GLS-001','منظف زجاج',NULL,'main',1,1,3.00,10.00,0,0.00,12.00,0.00,1,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(4,1,'TWL-001','مناشف مايكروفايبر',NULL,'simple',2,2,20.00,50.00,0,0.00,4.00,0.00,1,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(5,1,'SPG-001','إسفنج غسيل',NULL,'simple',2,2,20.00,50.00,0,0.00,2.00,0.00,1,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(6,1,'AIR-001','معطر جو فاخر',NULL,'retail',3,2,10.00,30.00,0,0.00,12.00,25.00,1,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(7,1,'DSH-001','ملمع داشبورد',NULL,'retail',3,2,10.00,20.00,0,0.00,10.00,20.00,1,'2026-12-02 06:37:12','2026-12-02 06:37:12');
/*!40000 ALTER TABLE `items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `job_batches`
--

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` smallint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jobs`
--

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `loyalty_transactions`
--

DROP TABLE IF EXISTS `loyalty_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `loyalty_transactions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `customer_id` bigint unsigned NOT NULL,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `points` int NOT NULL,
  `balance_after` int NOT NULL,
  `reference_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `loyalty_transactions_company_id_foreign` (`company_id`),
  KEY `loyalty_transactions_customer_id_foreign` (`customer_id`),
  CONSTRAINT `loyalty_transactions_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `loyalty_transactions_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `loyalty_transactions`
--

LOCK TABLES `loyalty_transactions` WRITE;
/*!40000 ALTER TABLE `loyalty_transactions` DISABLE KEYS */;
/*!40000 ALTER TABLE `loyalty_transactions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2025_01_01_000001_create_companies_table',1),(5,'2025_01_01_000002_create_branches_table',1),(6,'2025_01_01_000003_add_tenancy_to_users_table',1),(7,'2025_01_01_000004_create_platform_users_table',1),(8,'2025_01_01_000010_create_catalog_tables',1),(9,'2025_01_01_000020_create_customer_tables',1),(10,'2025_01_01_000030_create_item_and_supplier_tables',1),(11,'2025_01_01_000035_create_employees_table',1),(12,'2025_01_01_000040_create_subscription_tables',1),(13,'2025_01_01_000050_create_inventory_tables',1),(14,'2025_01_01_000060_create_purchasing_tables',1),(15,'2025_01_01_000070_create_finance_tables',1),(16,'2025_01_01_000080_create_invoice_tables',1),(17,'2025_01_01_000090_create_booking_tables',1),(18,'2025_01_01_000100_create_payroll_tables',1),(19,'2025_01_01_000110_create_accounting_and_support_tables',1),(20,'2026_12_02_092705_create_permission_tables',1),(21,'2025_01_01_000120_create_notifications_table',2);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `model_has_permissions`
--

DROP TABLE IF EXISTS `model_has_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `model_has_permissions` (
  `permission_id` bigint unsigned NOT NULL,
  `model_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `model_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`company_id`,`permission_id`,`model_id`,`model_type`),
  KEY `model_has_permissions_model_id_model_type_index` (`model_id`,`model_type`),
  KEY `model_has_permissions_permission_id_foreign` (`permission_id`),
  KEY `model_has_permissions_team_foreign_key_index` (`company_id`),
  CONSTRAINT `model_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `model_has_permissions`
--

LOCK TABLES `model_has_permissions` WRITE;
/*!40000 ALTER TABLE `model_has_permissions` DISABLE KEYS */;
/*!40000 ALTER TABLE `model_has_permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `model_has_roles`
--

DROP TABLE IF EXISTS `model_has_roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `model_has_roles` (
  `role_id` bigint unsigned NOT NULL,
  `model_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `model_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`company_id`,`role_id`,`model_id`,`model_type`),
  KEY `model_has_roles_model_id_model_type_index` (`model_id`,`model_type`),
  KEY `model_has_roles_role_id_foreign` (`role_id`),
  KEY `model_has_roles_team_foreign_key_index` (`company_id`),
  CONSTRAINT `model_has_roles_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `model_has_roles`
--

LOCK TABLES `model_has_roles` WRITE;
/*!40000 ALTER TABLE `model_has_roles` DISABLE KEYS */;
INSERT INTO `model_has_roles` VALUES (1,'App\\Models\\User',1,1),(2,'App\\Models\\User',2,1),(3,'App\\Models\\User',3,1),(4,'App\\Models\\User',4,1),(5,'App\\Models\\User',5,1),(6,'App\\Models\\User',6,2);
/*!40000 ALTER TABLE `model_has_roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_id` bigint unsigned NOT NULL,
  `data` text COLLATE utf8mb4_unicode_ci NOT NULL,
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
INSERT INTO `notifications` VALUES ('0fa00924-9655-4880-b75d-2f8a4da09a69','App\\Notifications\\SystemAlert','App\\Models\\User',2,'{\"title\":\"\\u062a\\u0646\\u0628\\u064a\\u0647 \\u0625\\u0642\\u0627\\u0645\\u0627\\u062a\",\"body\":\"\\u064a\\u0648\\u062c\\u062f 1 \\u0645\\u0648\\u0638\\u0641 \\u062a\\u0646\\u062a\\u0647\\u064a \\u0625\\u0642\\u0627\\u0645\\u062a\\u0647 \\u062e\\u0644\\u0627\\u0644 30 \\u064a\\u0648\\u0645\\u0627\\u064b.\",\"icon\":\"id-card\",\"url\":\"\\/lamaa\\/employees\"}',NULL,'2026-12-02 10:55:59','2026-12-02 10:55:59'),('1603d702-10fa-4c6d-94d0-ce8199c90bc3','App\\Notifications\\SystemAlert','App\\Models\\User',1,'{\"title\":\"\\u0627\\u0634\\u062a\\u0631\\u0627\\u0643\\u0627\\u062a \\u0642\\u0627\\u0631\\u0628\\u062a \\u0627\\u0644\\u0627\\u0646\\u062a\\u0647\\u0627\\u0621\",\"body\":\"\\u064a\\u0648\\u062c\\u062f 1 \\u0627\\u0634\\u062a\\u0631\\u0627\\u0643 \\u064a\\u0646\\u062a\\u0647\\u064a \\u062e\\u0644\\u0627\\u0644 7 \\u0623\\u064a\\u0627\\u0645.\",\"icon\":\"ticket\",\"url\":\"\\/lamaa\\/subscriptions\"}',NULL,'2026-12-02 10:55:59','2026-12-02 10:55:59'),('162fa123-c30f-4929-8c66-904cfcc5b36f','App\\Notifications\\SystemAlert','App\\Models\\User',1,'{\"title\":\"\\u062a\\u0646\\u0628\\u064a\\u0647 \\u0625\\u0642\\u0627\\u0645\\u0627\\u062a\",\"body\":\"\\u064a\\u0648\\u062c\\u062f 1 \\u0645\\u0648\\u0638\\u0641 \\u062a\\u0646\\u062a\\u0647\\u064a \\u0625\\u0642\\u0627\\u0645\\u062a\\u0647 \\u062e\\u0644\\u0627\\u0644 30 \\u064a\\u0648\\u0645\\u0627\\u064b.\",\"icon\":\"id-card\",\"url\":\"\\/lamaa\\/employees\"}',NULL,'2026-12-02 10:55:59','2026-12-02 10:55:59'),('49b77724-1f08-4240-aa73-6d8df38c5f12','App\\Notifications\\SystemAlert','App\\Models\\User',2,'{\"title\":\"\\u0627\\u0634\\u062a\\u0631\\u0627\\u0643\\u0627\\u062a \\u0642\\u0627\\u0631\\u0628\\u062a \\u0627\\u0644\\u0627\\u0646\\u062a\\u0647\\u0627\\u0621\",\"body\":\"\\u064a\\u0648\\u062c\\u062f 1 \\u0627\\u0634\\u062a\\u0631\\u0627\\u0643 \\u064a\\u0646\\u062a\\u0647\\u064a \\u062e\\u0644\\u0627\\u0644 7 \\u0623\\u064a\\u0627\\u0645.\",\"icon\":\"ticket\",\"url\":\"\\/lamaa\\/subscriptions\"}',NULL,'2026-12-02 10:55:59','2026-12-02 10:55:59');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_tokens`
--

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payslips`
--

DROP TABLE IF EXISTS `payslips`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `payslips` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `employee_id` bigint unsigned NOT NULL,
  `period_start` date NOT NULL,
  `period_end` date NOT NULL,
  `base_amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `bonuses` decimal(10,2) NOT NULL DEFAULT '0.00',
  `commissions` decimal(10,2) NOT NULL DEFAULT '0.00',
  `advance_deductions` decimal(10,2) NOT NULL DEFAULT '0.00',
  `other_deductions` decimal(10,2) NOT NULL DEFAULT '0.00',
  `net_amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `paid_amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `payslips_employee_id_foreign` (`employee_id`),
  KEY `payslips_company_id_period_start_index` (`company_id`,`period_start`),
  CONSTRAINT `payslips_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `payslips_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payslips`
--

LOCK TABLES `payslips` WRITE;
/*!40000 ALTER TABLE `payslips` DISABLE KEYS */;
INSERT INTO `payslips` VALUES (1,1,1,'2026-12-01','2026-12-31',3000.00,100.00,0.00,0.00,0.00,3100.00,0.00,'draft',NULL,'2026-12-02 07:18:15','2026-12-02 11:00:49'),(2,1,2,'2026-12-01','2026-12-31',3500.00,0.00,0.00,0.00,0.00,3500.00,0.00,'draft',NULL,'2026-12-02 07:18:15','2026-12-02 07:18:15'),(3,1,3,'2026-12-01','2026-12-31',5000.00,0.00,0.00,0.00,0.00,5000.00,0.00,'draft',NULL,'2026-12-02 07:18:15','2026-12-02 07:18:15');
/*!40000 ALTER TABLE `payslips` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `period_snapshots`
--

DROP TABLE IF EXISTS `period_snapshots`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `period_snapshots` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `accounting_period_id` bigint unsigned NOT NULL,
  `data` json NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `period_snapshots_accounting_period_id_foreign` (`accounting_period_id`),
  CONSTRAINT `period_snapshots_accounting_period_id_foreign` FOREIGN KEY (`accounting_period_id`) REFERENCES `accounting_periods` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `period_snapshots`
--

LOCK TABLES `period_snapshots` WRITE;
/*!40000 ALTER TABLE `period_snapshots` DISABLE KEYS */;
/*!40000 ALTER TABLE `period_snapshots` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `permissions`
--

DROP TABLE IF EXISTS `permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `permissions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `guard_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_name_guard_name_unique` (`name`,`guard_name`)
) ENGINE=InnoDB AUTO_INCREMENT=98 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permissions`
--

LOCK TABLES `permissions` WRITE;
/*!40000 ALTER TABLE `permissions` DISABLE KEYS */;
INSERT INTO `permissions` VALUES (1,'dashboard.view','web','2026-12-02 06:37:08','2026-12-02 06:37:08'),(2,'dashboard.view_financials','web','2026-12-02 06:37:08','2026-12-02 06:37:08'),(3,'pos.operate','web','2026-12-02 06:37:08','2026-12-02 06:37:08'),(4,'invoices.view','web','2026-12-02 06:37:08','2026-12-02 06:37:08'),(5,'invoices.create','web','2026-12-02 06:37:08','2026-12-02 06:37:08'),(6,'invoices.update','web','2026-12-02 06:37:08','2026-12-02 06:37:08'),(7,'invoices.delete','web','2026-12-02 06:37:08','2026-12-02 06:37:08'),(8,'invoices.cancel','web','2026-12-02 06:37:08','2026-12-02 06:37:08'),(9,'invoices.print','web','2026-12-02 06:37:08','2026-12-02 06:37:08'),(10,'invoices.refund','web','2026-12-02 06:37:08','2026-12-02 06:37:08'),(11,'customers.view','web','2026-12-02 06:37:08','2026-12-02 06:37:08'),(12,'customers.create','web','2026-12-02 06:37:08','2026-12-02 06:37:08'),(13,'customers.update','web','2026-12-02 06:37:08','2026-12-02 06:37:08'),(14,'customers.delete','web','2026-12-02 06:37:08','2026-12-02 06:37:08'),(15,'vehicles.view','web','2026-12-02 06:37:08','2026-12-02 06:37:08'),(16,'vehicles.create','web','2026-12-02 06:37:08','2026-12-02 06:37:08'),(17,'vehicles.update','web','2026-12-02 06:37:08','2026-12-02 06:37:08'),(18,'vehicles.delete','web','2026-12-02 06:37:08','2026-12-02 06:37:08'),(19,'services.view','web','2026-12-02 06:37:08','2026-12-02 06:37:08'),(20,'services.create','web','2026-12-02 06:37:08','2026-12-02 06:37:08'),(21,'services.update','web','2026-12-02 06:37:08','2026-12-02 06:37:08'),(22,'services.delete','web','2026-12-02 06:37:08','2026-12-02 06:37:08'),(23,'bundles.view','web','2026-12-02 06:37:08','2026-12-02 06:37:08'),(24,'bundles.create','web','2026-12-02 06:37:08','2026-12-02 06:37:08'),(25,'bundles.update','web','2026-12-02 06:37:08','2026-12-02 06:37:08'),(26,'bundles.delete','web','2026-12-02 06:37:08','2026-12-02 06:37:08'),(27,'inventory.view','web','2026-12-02 06:37:08','2026-12-02 06:37:08'),(28,'inventory.create','web','2026-12-02 06:37:08','2026-12-02 06:37:08'),(29,'inventory.update','web','2026-12-02 06:37:08','2026-12-02 06:37:08'),(30,'inventory.delete','web','2026-12-02 06:37:08','2026-12-02 06:37:08'),(31,'inventory.post','web','2026-12-02 06:37:08','2026-12-02 06:37:08'),(32,'inventory.issue','web','2026-12-02 06:37:08','2026-12-02 06:37:08'),(33,'purchases.view','web','2026-12-02 06:37:08','2026-12-02 06:37:08'),(34,'purchases.create','web','2026-12-02 06:37:08','2026-12-02 06:37:08'),(35,'purchases.update','web','2026-12-02 06:37:08','2026-12-02 06:37:08'),(36,'purchases.delete','web','2026-12-02 06:37:08','2026-12-02 06:37:08'),(37,'purchases.post','web','2026-12-02 06:37:08','2026-12-02 06:37:08'),(38,'transfers.view','web','2026-12-02 06:37:08','2026-12-02 06:37:08'),(39,'transfers.create','web','2026-12-02 06:37:08','2026-12-02 06:37:08'),(40,'transfers.update','web','2026-12-02 06:37:08','2026-12-02 06:37:08'),(41,'transfers.delete','web','2026-12-02 06:37:08','2026-12-02 06:37:08'),(42,'transfers.receive','web','2026-12-02 06:37:08','2026-12-02 06:37:08'),(43,'expenses.view','web','2026-12-02 06:37:08','2026-12-02 06:37:08'),(44,'expenses.create','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(45,'expenses.update','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(46,'expenses.delete','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(47,'incomes.view','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(48,'incomes.create','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(49,'incomes.update','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(50,'incomes.delete','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(51,'shifts.view','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(52,'shifts.open','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(53,'shifts.close','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(54,'employees.view','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(55,'employees.create','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(56,'employees.update','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(57,'employees.delete','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(58,'payroll.view','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(59,'payroll.create','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(60,'payroll.update','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(61,'payroll.delete','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(62,'payroll.approve','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(63,'advances.view','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(64,'advances.create','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(65,'advances.delete','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(66,'commissions.view','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(67,'commissions.approve','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(68,'subscriptions.view','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(69,'subscriptions.create','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(70,'subscriptions.update','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(71,'subscriptions.delete','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(72,'bookings.view','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(73,'bookings.create','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(74,'bookings.update','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(75,'bookings.delete','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(76,'discounts.view','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(77,'discounts.create','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(78,'discounts.update','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(79,'discounts.delete','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(80,'reports.view','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(81,'accounting.view','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(82,'accounting.close','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(83,'accounting.reopen','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(84,'users.view','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(85,'users.create','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(86,'users.update','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(87,'users.delete','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(88,'users.set_discount_limit','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(89,'branches.view','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(90,'branches.create','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(91,'branches.update','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(92,'branches.delete','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(93,'settings.view','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(94,'settings.update','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(95,'audit.view','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(96,'support.view','web','2026-12-02 06:37:09','2026-12-02 06:37:09'),(97,'support.create','web','2026-12-02 06:37:09','2026-12-02 06:37:09');
/*!40000 ALTER TABLE `permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `platform_users`
--

DROP TABLE IF EXISTS `platform_users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `platform_users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_super` tinyint(1) NOT NULL DEFAULT '0',
  `permissions` json DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_login_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `platform_users_email_unique` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `platform_users`
--

LOCK TABLES `platform_users` WRITE;
/*!40000 ALTER TABLE `platform_users` DISABLE KEYS */;
INSERT INTO `platform_users` VALUES (1,'مالك المنصة','admin@lamaa.sa','$2y$12$vwOIZP8BAWgWEy6fZSdQpeW2meTgHTYEObOpWO5.0NftlxN4ct1EG',1,NULL,1,NULL,'2026-12-02 11:33:35','2026-12-02 06:37:09','2026-12-02 11:33:35'),(2,'فريق الدعم الفني','support@lamaa.sa','$2y$12$rO2Q98vqhGozpruht9UFiuaP8GfvotOB7mN0Dk4Lc4otFoy6kAjta',0,'[\"companies.view\", \"companies.impersonate\", \"support.view\"]',1,NULL,NULL,'2026-12-02 06:37:10','2026-12-02 06:37:10');
/*!40000 ALTER TABLE `platform_users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `purchase_invoice_items`
--

DROP TABLE IF EXISTS `purchase_invoice_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `purchase_invoice_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `purchase_invoice_id` bigint unsigned NOT NULL,
  `item_id` bigint unsigned NOT NULL,
  `quantity` decimal(14,3) NOT NULL,
  `unit_cost` decimal(12,4) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `purchase_invoice_items_purchase_invoice_id_foreign` (`purchase_invoice_id`),
  KEY `purchase_invoice_items_item_id_foreign` (`item_id`),
  CONSTRAINT `purchase_invoice_items_item_id_foreign` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`) ON DELETE CASCADE,
  CONSTRAINT `purchase_invoice_items_purchase_invoice_id_foreign` FOREIGN KEY (`purchase_invoice_id`) REFERENCES `purchase_invoices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `purchase_invoice_items`
--

LOCK TABLES `purchase_invoice_items` WRITE;
/*!40000 ALTER TABLE `purchase_invoice_items` DISABLE KEYS */;
INSERT INTO `purchase_invoice_items` VALUES (1,1,1,10.000,20.0000,200.00,'2026-12-02 07:19:49','2026-12-02 07:19:49');
/*!40000 ALTER TABLE `purchase_invoice_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `purchase_invoices`
--

DROP TABLE IF EXISTS `purchase_invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `purchase_invoices` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned NOT NULL,
  `supplier_id` bigint unsigned DEFAULT NULL,
  `number` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `supplier_invoice_no` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date` date NOT NULL,
  `subtotal` decimal(12,2) NOT NULL DEFAULT '0.00',
  `discount_type` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `discount_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `vat_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `paid_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `purchase_invoices_number_unique` (`number`),
  KEY `purchase_invoices_company_id_foreign` (`company_id`),
  KEY `purchase_invoices_branch_id_foreign` (`branch_id`),
  KEY `purchase_invoices_supplier_id_foreign` (`supplier_id`),
  KEY `purchase_invoices_created_by_foreign` (`created_by`),
  CONSTRAINT `purchase_invoices_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `purchase_invoices_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `purchase_invoices_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `purchase_invoices_supplier_id_foreign` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `purchase_invoices`
--

LOCK TABLES `purchase_invoices` WRITE;
/*!40000 ALTER TABLE `purchase_invoices` DISABLE KEYS */;
INSERT INTO `purchase_invoices` VALUES (1,1,1,1,'PUR-2026-00001',NULL,'2026-12-02',200.00,NULL,0.00,30.00,230.00,100.00,'posted',NULL,1,'2026-12-02 07:19:49','2026-12-02 11:00:50');
/*!40000 ALTER TABLE `purchase_invoices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `role_has_permissions`
--

DROP TABLE IF EXISTS `role_has_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `role_has_permissions` (
  `permission_id` bigint unsigned NOT NULL,
  `role_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`role_id`),
  KEY `role_has_permissions_role_id_foreign` (`role_id`),
  CONSTRAINT `role_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_has_permissions_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `role_has_permissions`
--

LOCK TABLES `role_has_permissions` WRITE;
/*!40000 ALTER TABLE `role_has_permissions` DISABLE KEYS */;
INSERT INTO `role_has_permissions` VALUES (1,1),(2,1),(3,1),(4,1),(5,1),(6,1),(7,1),(8,1),(9,1),(10,1),(11,1),(12,1),(13,1),(14,1),(15,1),(16,1),(17,1),(18,1),(19,1),(20,1),(21,1),(22,1),(23,1),(24,1),(25,1),(26,1),(27,1),(28,1),(29,1),(30,1),(31,1),(32,1),(33,1),(34,1),(35,1),(36,1),(37,1),(38,1),(39,1),(40,1),(41,1),(42,1),(43,1),(44,1),(45,1),(46,1),(47,1),(48,1),(49,1),(50,1),(51,1),(52,1),(53,1),(54,1),(55,1),(56,1),(57,1),(58,1),(59,1),(60,1),(61,1),(62,1),(63,1),(64,1),(65,1),(66,1),(67,1),(68,1),(69,1),(70,1),(71,1),(72,1),(73,1),(74,1),(75,1),(76,1),(77,1),(78,1),(79,1),(80,1),(81,1),(82,1),(83,1),(84,1),(85,1),(86,1),(87,1),(88,1),(89,1),(90,1),(91,1),(92,1),(93,1),(94,1),(95,1),(96,1),(97,1),(1,2),(3,2),(4,2),(5,2),(6,2),(8,2),(9,2),(11,2),(12,2),(13,2),(15,2),(16,2),(17,2),(19,2),(23,2),(27,2),(31,2),(32,2),(33,2),(38,2),(39,2),(42,2),(43,2),(44,2),(51,2),(52,2),(53,2),(54,2),(66,2),(67,2),(68,2),(69,2),(70,2),(72,2),(73,2),(74,2),(76,2),(77,2),(80,2),(1,3),(3,3),(4,3),(5,3),(9,3),(11,3),(12,3),(13,3),(15,3),(16,3),(17,3),(52,3),(53,3),(68,3),(72,3),(73,3),(1,4),(2,4),(4,4),(9,4),(11,4),(33,4),(43,4),(44,4),(45,4),(46,4),(47,4),(48,4),(49,4),(50,4),(58,4),(62,4),(66,4),(68,4),(80,4),(81,4),(82,4),(1,5),(27,5),(28,5),(29,5),(30,5),(31,5),(32,5),(33,5),(34,5),(35,5),(36,5),(37,5),(38,5),(39,5),(40,5),(41,5),(42,5),(54,5),(1,6),(2,6),(3,6),(4,6),(5,6),(6,6),(7,6),(8,6),(9,6),(10,6),(11,6),(12,6),(13,6),(14,6),(15,6),(16,6),(17,6),(18,6),(19,6),(20,6),(21,6),(22,6),(23,6),(24,6),(25,6),(26,6),(27,6),(28,6),(29,6),(30,6),(31,6),(32,6),(33,6),(34,6),(35,6),(36,6),(37,6),(38,6),(39,6),(40,6),(41,6),(42,6),(43,6),(44,6),(45,6),(46,6),(47,6),(48,6),(49,6),(50,6),(51,6),(52,6),(53,6),(54,6),(55,6),(56,6),(57,6),(58,6),(59,6),(60,6),(61,6),(62,6),(63,6),(64,6),(65,6),(66,6),(67,6),(68,6),(69,6),(70,6),(71,6),(72,6),(73,6),(74,6),(75,6),(76,6),(77,6),(78,6),(79,6),(80,6),(81,6),(82,6),(83,6),(84,6),(85,6),(86,6),(87,6),(88,6),(89,6),(90,6),(91,6),(92,6),(93,6),(94,6),(95,6),(96,6),(97,6),(1,7),(3,7),(4,7),(5,7),(6,7),(8,7),(9,7),(11,7),(12,7),(13,7),(15,7),(16,7),(17,7),(19,7),(23,7),(27,7),(31,7),(32,7),(33,7),(38,7),(39,7),(42,7),(43,7),(44,7),(51,7),(52,7),(53,7),(54,7),(66,7),(67,7),(68,7),(69,7),(70,7),(72,7),(73,7),(74,7),(76,7),(77,7),(80,7),(1,8),(3,8),(4,8),(5,8),(9,8),(11,8),(12,8),(13,8),(15,8),(16,8),(17,8),(52,8),(53,8),(68,8),(72,8),(73,8),(1,9),(2,9),(4,9),(9,9),(11,9),(33,9),(43,9),(44,9),(45,9),(46,9),(47,9),(48,9),(49,9),(50,9),(58,9),(62,9),(66,9),(68,9),(80,9),(81,9),(82,9),(1,10),(27,10),(28,10),(29,10),(30,10),(31,10),(32,10),(33,10),(34,10),(35,10),(36,10),(37,10),(38,10),(39,10),(40,10),(41,10),(42,10),(54,10);
/*!40000 ALTER TABLE `role_has_permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `roles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `guard_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_company_id_name_guard_name_unique` (`company_id`,`name`,`guard_name`),
  KEY `roles_team_foreign_key_index` (`company_id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `roles`
--

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,1,'owner','web','2026-12-02 06:37:10','2026-12-02 06:37:10'),(2,1,'branch_manager','web','2026-12-02 06:37:10','2026-12-02 06:37:10'),(3,1,'cashier','web','2026-12-02 06:37:10','2026-12-02 06:37:10'),(4,1,'accountant','web','2026-12-02 06:37:10','2026-12-02 06:37:10'),(5,1,'storekeeper','web','2026-12-02 06:37:10','2026-12-02 06:37:10'),(6,2,'owner','web','2026-12-02 06:37:13','2026-12-02 06:37:13'),(7,2,'branch_manager','web','2026-12-02 06:37:13','2026-12-02 06:37:13'),(8,2,'cashier','web','2026-12-02 06:37:13','2026-12-02 06:37:13'),(9,2,'accountant','web','2026-12-02 06:37:13','2026-12-02 06:37:13'),(10,2,'storekeeper','web','2026-12-02 06:37:13','2026-12-02 06:37:13');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `service_bundle_items`
--

DROP TABLE IF EXISTS `service_bundle_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `service_bundle_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `service_bundle_id` bigint unsigned NOT NULL,
  `service_id` bigint unsigned NOT NULL,
  `quantity` decimal(8,2) NOT NULL DEFAULT '1.00',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `service_bundle_items_service_bundle_id_foreign` (`service_bundle_id`),
  KEY `service_bundle_items_service_id_foreign` (`service_id`),
  CONSTRAINT `service_bundle_items_service_bundle_id_foreign` FOREIGN KEY (`service_bundle_id`) REFERENCES `service_bundles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `service_bundle_items_service_id_foreign` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `service_bundle_items`
--

LOCK TABLES `service_bundle_items` WRITE;
/*!40000 ALTER TABLE `service_bundle_items` DISABLE KEYS */;
INSERT INTO `service_bundle_items` VALUES (1,1,2,1.00,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(2,1,4,1.00,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(3,1,6,1.00,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(4,2,9,1.00,'2026-12-02 06:37:14','2026-12-02 06:37:14'),(5,2,11,1.00,'2026-12-02 06:37:14','2026-12-02 06:37:14'),(6,2,13,1.00,'2026-12-02 06:37:14','2026-12-02 06:37:14');
/*!40000 ALTER TABLE `service_bundle_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `service_bundles`
--

DROP TABLE IF EXISTS `service_bundles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `service_bundles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `name_ar` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_en` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `service_bundles_company_id_foreign` (`company_id`),
  CONSTRAINT `service_bundles_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `service_bundles`
--

LOCK TABLES `service_bundles` WRITE;
/*!40000 ALTER TABLE `service_bundles` DISABLE KEYS */;
INSERT INTO `service_bundles` VALUES (1,1,'باقة لمعة VIP','Lamaa VIP Bundle',120.00,1,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(2,2,'باقة لمعة VIP','Lamaa VIP Bundle',120.00,1,'2026-12-02 06:37:14','2026-12-02 06:37:14');
/*!40000 ALTER TABLE `service_bundles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `service_categories`
--

DROP TABLE IF EXISTS `service_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `service_categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `name_ar` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_en` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort_order` int NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `service_categories_company_id_foreign` (`company_id`),
  CONSTRAINT `service_categories_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `service_categories`
--

LOCK TABLES `service_categories` WRITE;
/*!40000 ALTER TABLE `service_categories` DISABLE KEYS */;
INSERT INTO `service_categories` VALUES (1,1,'غسيل خارجي',NULL,1,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(2,1,'غسيل داخلي',NULL,2,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(3,1,'تلميع',NULL,3,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(4,1,'حماية ولمعان',NULL,4,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(5,2,'غسيل خارجي',NULL,1,'2026-12-02 06:37:14','2026-12-02 06:37:14'),(6,2,'غسيل داخلي',NULL,2,'2026-12-02 06:37:14','2026-12-02 06:37:14'),(7,2,'تلميع',NULL,3,'2026-12-02 06:37:14','2026-12-02 06:37:14'),(8,2,'حماية ولمعان',NULL,4,'2026-12-02 06:37:14','2026-12-02 06:37:14');
/*!40000 ALTER TABLE `service_categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `service_materials`
--

DROP TABLE IF EXISTS `service_materials`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `service_materials` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `service_id` bigint unsigned NOT NULL,
  `vehicle_class_id` bigint unsigned DEFAULT NULL,
  `item_id` bigint unsigned NOT NULL,
  `quantity` decimal(12,3) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `service_materials_service_id_foreign` (`service_id`),
  KEY `service_materials_vehicle_class_id_foreign` (`vehicle_class_id`),
  KEY `service_materials_item_id_index` (`item_id`),
  CONSTRAINT `service_materials_service_id_foreign` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE,
  CONSTRAINT `service_materials_vehicle_class_id_foreign` FOREIGN KEY (`vehicle_class_id`) REFERENCES `vehicle_classes` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `service_materials`
--

LOCK TABLES `service_materials` WRITE;
/*!40000 ALTER TABLE `service_materials` DISABLE KEYS */;
INSERT INTO `service_materials` VALUES (1,2,NULL,1,0.050,'2026-12-02 13:59:11','2026-12-02 13:59:11'),(2,2,NULL,2,0.020,'2026-12-02 13:59:11','2026-12-02 13:59:11'),(3,1,NULL,1,0.030,'2026-12-02 13:59:11','2026-12-02 13:59:11'),(4,7,NULL,2,0.050,'2026-12-02 13:59:11','2026-12-02 13:59:11');
/*!40000 ALTER TABLE `service_materials` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `service_prices`
--

DROP TABLE IF EXISTS `service_prices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `service_prices` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `service_id` bigint unsigned NOT NULL,
  `vehicle_class_id` bigint unsigned DEFAULT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `service_price_unique` (`service_id`,`vehicle_class_id`,`branch_id`),
  KEY `service_prices_vehicle_class_id_foreign` (`vehicle_class_id`),
  KEY `service_prices_branch_id_foreign` (`branch_id`),
  CONSTRAINT `service_prices_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `service_prices_service_id_foreign` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE,
  CONSTRAINT `service_prices_vehicle_class_id_foreign` FOREIGN KEY (`vehicle_class_id`) REFERENCES `vehicle_classes` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=45 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `service_prices`
--

LOCK TABLES `service_prices` WRITE;
/*!40000 ALTER TABLE `service_prices` DISABLE KEYS */;
INSERT INTO `service_prices` VALUES (1,1,1,1,35.00,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(2,1,2,1,50.00,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(3,1,3,1,60.00,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(4,1,4,1,70.00,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(5,1,5,1,60.00,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(6,1,6,1,15.00,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(7,2,1,1,60.00,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(8,2,2,1,80.00,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(9,2,3,1,95.00,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(10,2,4,1,110.00,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(11,2,5,1,90.00,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(12,2,6,1,25.00,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(13,3,1,1,50.00,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(14,3,2,1,70.00,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(15,3,3,1,85.00,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(16,3,4,1,100.00,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(17,3,5,1,80.00,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(18,3,6,1,20.00,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(19,4,NULL,NULL,15.00,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(20,5,NULL,NULL,20.00,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(21,6,NULL,NULL,150.00,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(22,7,NULL,NULL,250.00,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(23,8,7,3,35.00,'2026-12-02 06:37:14','2026-12-02 06:37:14'),(24,8,8,3,50.00,'2026-12-02 06:37:14','2026-12-02 06:37:14'),(25,8,9,3,60.00,'2026-12-02 06:37:14','2026-12-02 06:37:14'),(26,8,10,3,70.00,'2026-12-02 06:37:14','2026-12-02 06:37:14'),(27,8,11,3,60.00,'2026-12-02 06:37:14','2026-12-02 06:37:14'),(28,8,12,3,15.00,'2026-12-02 06:37:14','2026-12-02 06:37:14'),(29,9,7,3,60.00,'2026-12-02 06:37:14','2026-12-02 06:37:14'),(30,9,8,3,80.00,'2026-12-02 06:37:14','2026-12-02 06:37:14'),(31,9,9,3,95.00,'2026-12-02 06:37:14','2026-12-02 06:37:14'),(32,9,10,3,110.00,'2026-12-02 06:37:14','2026-12-02 06:37:14'),(33,9,11,3,90.00,'2026-12-02 06:37:14','2026-12-02 06:37:14'),(34,9,12,3,25.00,'2026-12-02 06:37:14','2026-12-02 06:37:14'),(35,10,7,3,50.00,'2026-12-02 06:37:14','2026-12-02 06:37:14'),(36,10,8,3,70.00,'2026-12-02 06:37:14','2026-12-02 06:37:14'),(37,10,9,3,85.00,'2026-12-02 06:37:14','2026-12-02 06:37:14'),(38,10,10,3,100.00,'2026-12-02 06:37:14','2026-12-02 06:37:14'),(39,10,11,3,80.00,'2026-12-02 06:37:14','2026-12-02 06:37:14'),(40,10,12,3,20.00,'2026-12-02 06:37:14','2026-12-02 06:37:14'),(41,11,NULL,NULL,15.00,'2026-12-02 06:37:14','2026-12-02 06:37:14'),(42,12,NULL,NULL,20.00,'2026-12-02 06:37:14','2026-12-02 06:37:14'),(43,13,NULL,NULL,150.00,'2026-12-02 06:37:14','2026-12-02 06:37:14'),(44,14,NULL,NULL,250.00,'2026-12-02 06:37:14','2026-12-02 06:37:14');
/*!40000 ALTER TABLE `service_prices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `service_vehicle_class_availability`
--

DROP TABLE IF EXISTS `service_vehicle_class_availability`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `service_vehicle_class_availability` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `service_id` bigint unsigned NOT NULL,
  `vehicle_class_id` bigint unsigned NOT NULL,
  `is_available` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `service_availability_unique` (`service_id`,`vehicle_class_id`),
  KEY `service_vehicle_class_availability_vehicle_class_id_foreign` (`vehicle_class_id`),
  CONSTRAINT `service_vehicle_class_availability_service_id_foreign` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE,
  CONSTRAINT `service_vehicle_class_availability_vehicle_class_id_foreign` FOREIGN KEY (`vehicle_class_id`) REFERENCES `vehicle_classes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `service_vehicle_class_availability`
--

LOCK TABLES `service_vehicle_class_availability` WRITE;
/*!40000 ALTER TABLE `service_vehicle_class_availability` DISABLE KEYS */;
INSERT INTO `service_vehicle_class_availability` VALUES (1,7,6,0,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(2,14,12,0,'2026-12-02 06:37:14','2026-12-02 06:37:14');
/*!40000 ALTER TABLE `service_vehicle_class_availability` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `services`
--

DROP TABLE IF EXISTS `services`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `services` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `category_id` bigint unsigned DEFAULT NULL,
  `name_ar` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_en` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'service',
  `duration_minutes` int NOT NULL DEFAULT '30',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `show_online` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `services_category_id_foreign` (`category_id`),
  KEY `services_company_id_is_active_index` (`company_id`,`is_active`),
  CONSTRAINT `services_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `service_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `services_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `services`
--

LOCK TABLES `services` WRITE;
/*!40000 ALTER TABLE `services` DISABLE KEYS */;
INSERT INTO `services` VALUES (1,1,1,'غسيل خارجي سريع',NULL,'service',20,1,1,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(2,1,1,'غسيل داخلي وخارجي',NULL,'service',40,1,1,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(3,1,1,'غسيل بخار',NULL,'service',45,1,1,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(4,1,3,'تلميع إطارات',NULL,'service',15,1,1,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(5,1,2,'تعطير داخلي',NULL,'service',10,1,1,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(6,1,4,'حماية نانو شمعية',NULL,'service',60,1,1,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(7,1,4,'تلميع ساطع',NULL,'service',90,1,1,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(8,2,5,'غسيل خارجي سريع',NULL,'service',20,1,1,'2026-12-02 06:37:14','2026-12-02 06:37:14'),(9,2,5,'غسيل داخلي وخارجي',NULL,'service',40,1,1,'2026-12-02 06:37:14','2026-12-02 06:37:14'),(10,2,5,'غسيل بخار',NULL,'service',45,1,1,'2026-12-02 06:37:14','2026-12-02 06:37:14'),(11,2,7,'تلميع إطارات',NULL,'service',15,1,1,'2026-12-02 06:37:14','2026-12-02 06:37:14'),(12,2,6,'تعطير داخلي',NULL,'service',10,1,1,'2026-12-02 06:37:14','2026-12-02 06:37:14'),(13,2,8,'حماية نانو شمعية',NULL,'service',60,1,1,'2026-12-02 06:37:14','2026-12-02 06:37:14'),(14,2,8,'تلميع ساطع',NULL,'service',90,1,1,'2026-12-02 06:37:14','2026-12-02 06:37:14');
/*!40000 ALTER TABLE `services` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
INSERT INTO `sessions` VALUES ('5NeFguLvXKNAFnX7sc9rqpv0VIgk1rYaBsJiJpyU',6,'127.0.0.1','curl/8.13.0','eyJfdG9rZW4iOiJRZW5zdWxET0NWMTBSVTRzdk95eGdZRWYyTE5GUUEzR1RScFVjT3Q0IiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9lbGl0ZSIsInJvdXRlIjoiY29tcGFueS5kYXNoYm9hcmQifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119LCJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI6NiwicGFzc3dvcmRfaGFzaF93ZWIiOiI4YzkzNmVmYjhmMzI4ZmU5YmM1NzVjMjdmZjUzYjg4ZTA3OGQyNjE3MjE5NmQwZjBmZTZmMjZkZGMxMDM5NzE2In0=',1796221235),('5SGquAWnotU1xB6Jgz42KkVv0mdLxsHrc8SfaRcD',1,'127.0.0.1','curl/8.13.0','eyJfdG9rZW4iOiJqMkZZSlVLWkhuMElmM1RGU3lGcHR3bERFODJybEljUkJJcnJCakFKIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9wbGF0Zm9ybVwvc3VwcG9ydCIsInJvdXRlIjoicGxhdGZvcm0uc3VwcG9ydC5pbmRleCJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX0sImxvZ2luX3BsYXRmb3JtXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiOjEsInBhc3N3b3JkX2hhc2hfcGxhdGZvcm0iOiI5ODJhN2ZlYzU1MGY0MjM3NDQ2ZTYyYTY5YzkxZmExZWI4OWE5NmQ1YTczMmI1N2UxYWNmOGNiNDA1MzdiYjZlIn0=',1796220524),('8CrMLslZTE5QQiw4LXDhQzBecB1yCL4fpaApChqa',1,'127.0.0.1','curl/8.13.0','eyJfdG9rZW4iOiJVMHZHRFRjQzAyZ05TSG1MY1ZIUDJFclFCTTZaWkVxdmtwTVhtOXR2IiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9sYW1hYVwvc2V0dGluZ3MiLCJyb3V0ZSI6ImNvbXBhbnkuc2V0dGluZ3MuZWRpdCJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX0sImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjoxLCJwYXNzd29yZF9oYXNoX3dlYiI6ImE0Njk5MzIyYWY2NjFlNWZmOWJkYzY5ODJkNzk4MmU4ZWY0ZWI2N2MwMWM0YmI3OGY1YWU4NDcyYmJkMWYxYmMifQ==',1796220140),('a5dO8qwx0JKG1OAZs6ENo4WxIxzHwYCnUzclCbXr',1,'127.0.0.1','curl/8.13.0','eyJfdG9rZW4iOiJDZ2hyQnhkcXRnWnpRODVSQnpZeGlRaDdmSkszZ1FPUndjMUFKUGEzIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9ib29rXC9sYW1hYSIsInJvdXRlIjoiYm9va2luZy5wb3J0YWwifSwiX2ZsYXNoIjp7Im9sZCI6WyJib29raW5nX3N1Y2Nlc3MiXSwibmV3IjpbXX0sImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjoxLCJwYXNzd29yZF9oYXNoX3dlYiI6ImE0Njk5MzIyYWY2NjFlNWZmOWJkYzY5ODJkNzk4MmU4ZWY0ZWI2N2MwMWM0YmI3OGY1YWU4NDcyYmJkMWYxYmMiLCJib29raW5nX3N1Y2Nlc3MiOiJcdTA2MmFcdTA2NDUgXHUwNjI3XHUwNjMzXHUwNjJhXHUwNjQ0XHUwNjI3XHUwNjQ1IFx1MDYyZFx1MDYyY1x1MDYzMlx1MDY0MyBcdTA2MjhcdTA2NDZcdTA2MmNcdTA2MjdcdTA2MmQuIFx1MDYzM1x1MDY0Nlx1MDYyNFx1MDY0M1x1MDYyZiBcdTA2MjdcdTA2NDRcdTA2NDVcdTA2NDhcdTA2MzlcdTA2MmYgXHUwNjQyXHUwNjMxXHUwNjRhXHUwNjI4XHUwNjI3XHUwNjRiIFx1MDYzOVx1MDYyOFx1MDYzMSBcdTA2MzFcdTA2NDJcdTA2NDUgXHUwNjI3XHUwNjQ0XHUwNjJjXHUwNjQ4XHUwNjI3XHUwNjQ0LiJ9',1796220444),('AH0Ypr0FqMJpq7uBCTM9nlHw60WFFzPIJrYMOjDR',6,'127.0.0.1','curl/8.13.0','eyJfdG9rZW4iOiJIUU13bXBSdWZJRlRyYklhdTlTMGpBZ0pYYnBYdTAxZXM1MDVMd1BEIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9lbGl0ZVwvcG9zIiwicm91dGUiOiJjb21wYW55LnBvcyJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX0sImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjo2LCJwYXNzd29yZF9oYXNoX3dlYiI6IjhjOTM2ZWZiOGYzMjhmZTliYzU3NWMyN2ZmNTNiODhlMDc4ZDI2MTcyMTk2ZDBmMGZlNmYyNmRkYzEwMzk3MTYifQ==',1796221731),('aneNKbazBOlmng1AmCMVJPLxgxNe0rsztV7wykg7',1,'127.0.0.1','curl/8.13.0','eyJfdG9rZW4iOiJ1dHdkTUt0bk0ySlluZUNOcDhJak4wVnBvUGtYRFNPYUJpOWpiOUpoIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9sYW1hYVwvc3VwcG9ydFwvY3JlYXRlIiwicm91dGUiOiJjb21wYW55LnN1cHBvcnQuY3JlYXRlIn0sIl9mbGFzaCI6eyJvbGQiOlsic3RhdHVzIl0sIm5ldyI6W119LCJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI6MSwicGFzc3dvcmRfaGFzaF93ZWIiOiJhNDY5OTMyMmFmNjYxZTVmZjliZGM2OTgyZDc5ODJlOGVmNGViNjdjMDFjNGJiNzhmNWFlODQ3MmJiZDFmMWJjIiwic3RhdHVzIjoiXHUwNjJhXHUwNjQ1IFx1MDYyNVx1MDYzMVx1MDYzM1x1MDYyN1x1MDY0NCBcdTA2MjdcdTA2NDRcdTA2MmFcdTA2MzBcdTA2NDNcdTA2MzFcdTA2MjkgXHUwNjQ0XHUwNjQxXHUwNjMxXHUwNjRhXHUwNjQyIFx1MDYyN1x1MDY0NFx1MDYyZlx1MDYzOVx1MDY0NS4ifQ==',1796219783),('EEMwhdrVUzg6GbRzljDFfDEZ1x8MbBA56xQ1IC1d',1,'127.0.0.1','curl/8.13.0','eyJfdG9rZW4iOiJJa1d1azdza2E1TXlkQ3RGNEVYQ0JjcWtTNTNQeFFtSG9xU2tHVFp3IiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9sYW1hYVwvY3VzdG9tZXJzXC8xIiwicm91dGUiOiJjb21wYW55LmN1c3RvbWVycy5zaG93In0sIl9mbGFzaCI6eyJvbGQiOlsic3RhdHVzIl0sIm5ldyI6W119LCJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI6MSwicGFzc3dvcmRfaGFzaF93ZWIiOiJhNDY5OTMyMmFmNjYxZTVmZjliZGM2OTgyZDc5ODJlOGVmNGViNjdjMDFjNGJiNzhmNWFlODQ3MmJiZDFmMWJjIiwic3RhdHVzIjoiXHUwNjJhXHUwNjQ1IFx1MDYyYVx1MDYyZFx1MDYyZlx1MDY0YVx1MDYyYiBcdTA2NDZcdTA2NDJcdTA2MjdcdTA2MzcgXHUwNjI3XHUwNjQ0XHUwNjQ4XHUwNjQ0XHUwNjI3XHUwNjIxLiJ9',1796219496),('iA2KMRRKa3ujUmywMvcmPYPj9EuNqGuLS0U6UJUt',1,'127.0.0.1','curl/8.13.0','eyJfdG9rZW4iOiI0TXBiM051UVQyZXFtVFFYdFQ0bUFsSWNoSnQxVUdZZGNXN2Rwc2RNIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9wbGF0Zm9ybVwvc3VwcG9ydCIsInJvdXRlIjoicGxhdGZvcm0uc3VwcG9ydC5pbmRleCJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX0sImxvZ2luX3BsYXRmb3JtXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiOjEsInBhc3N3b3JkX2hhc2hfcGxhdGZvcm0iOiI5ODJhN2ZlYzU1MGY0MjM3NDQ2ZTYyYTY5YzkxZmExZWI4OWE5NmQ1YTczMmI1N2UxYWNmOGNiNDA1MzdiYjZlIn0=',1796220143),('mHeoeS0uJzNnteM9mdnPzCHSDJwkCHyGRXGDjNIO',1,'127.0.0.1','curl/8.13.0','eyJfdG9rZW4iOiJTWngyZHZWblZXb0theWFUR3BFTWdBZkNlaUVIbFpnWThmeFZnQlVXIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9sYW1hYSIsInJvdXRlIjoiY29tcGFueS5kYXNoYm9hcmQifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119LCJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI6MSwicGFzc3dvcmRfaGFzaF93ZWIiOiJhNDY5OTMyMmFmNjYxZTVmZjliZGM2OTgyZDc5ODJlOGVmNGViNjdjMDFjNGJiNzhmNWFlODQ3MmJiZDFmMWJjIn0=',1796220747),('MTbUNVh8R2m8Cp9mFqII80V2BNK89EaXWRX5I2U8',1,'127.0.0.1','curl/8.13.0','eyJfdG9rZW4iOiJOVWxZRE5LVXZDa2pKbXZpSEZjaVUxbDZjVUkxbHkzUWg5MXp1dmYwIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9sYW1hYVwvcHVyY2hhc2VzXC8xIiwicm91dGUiOiJjb21wYW55LnB1cmNoYXNlcy5zaG93In0sIl9mbGFzaCI6eyJvbGQiOltdLCJuZXciOltdfSwibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiOjEsInBhc3N3b3JkX2hhc2hfd2ViIjoiYTQ2OTkzMjJhZjY2MWU1ZmY5YmRjNjk4MmQ3OTgyZThlZjRlYjY3YzAxYzRiYjc4ZjVhZTg0NzJiYmQxZjFiYyJ9',1796220522),('V0q8nXXtzodDSYOtrtvnGQ5mKePOHXxB9LlQHpF2',1,'127.0.0.1','curl/8.13.0','eyJfdG9rZW4iOiJtZkExQmVHUjN3TkFRZFJSU0pZbG84dFQ5TGptb2RTNUdLYzZWTjRCIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9wbGF0Zm9ybVwvc3VwcG9ydCIsInJvdXRlIjoicGxhdGZvcm0uc3VwcG9ydC5pbmRleCJ9LCJfZmxhc2giOnsib2xkIjpbInN0YXR1cyJdLCJuZXciOltdfSwibG9naW5fcGxhdGZvcm1fNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI6MSwicGFzc3dvcmRfaGFzaF9wbGF0Zm9ybSI6Ijk4MmE3ZmVjNTUwZjQyMzc0NDZlNjJhNjljOTFmYTFlYjg5YTk2ZDVhNzMyYjU3ZTFhY2Y4Y2I0MDUzN2JiNmUiLCJzdGF0dXMiOiJcdTA2MmFcdTA2NDUgXHUwNjJkXHUwNjQxXHUwNjM4IFx1MDYyN1x1MDY0NFx1MDYzMVx1MDYyZi4ifQ==',1796219786),('YZcpYRzjVOHFgZ4EANIF4TTmc64yPgM7QlAffJOO',6,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','eyJfdG9rZW4iOiI4aVhFVjFnZm1Kb1VmeERWUDNSbHgxZVV5aGpDMGlxZkFxSGU5bm5TIiwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cDpcL1wvMTI3LjAuMC4xOjgwMDBcL2Jvb2tcL2VsaXRlIiwicm91dGUiOiJib29raW5nLnBvcnRhbCJ9LCJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI6NiwicGFzc3dvcmRfaGFzaF93ZWIiOiI4YzkzNmVmYjhmMzI4ZmU5YmM1NzVjMjdmZjUzYjg4ZTA3OGQyNjE3MjE5NmQwZjBmZTZmMjZkZGMxMDM5NzE2In0=',1796225557),('ZBrx3bC1X3wvWzvKXGVGUgJjT5RcJkvBeFwjXaW1',1,'127.0.0.1','curl/8.13.0','eyJfdG9rZW4iOiJmUXA3MTYzVTFoT1g4T0pWclcwWDhaZ0k0RUhVakdBMjlBelJEektFIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9sYW1hYVwvcHVyY2hhc2VzXC8xIiwicm91dGUiOiJjb21wYW55LnB1cmNoYXNlcy5zaG93In0sIl9mbGFzaCI6eyJvbGQiOlsic3RhdHVzIl0sIm5ldyI6W119LCJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI6MSwicGFzc3dvcmRfaGFzaF93ZWIiOiJhNDY5OTMyMmFmNjYxZTVmZjliZGM2OTgyZDc5ODJlOGVmNGViNjdjMDFjNGJiNzhmNWFlODQ3MmJiZDFmMWJjIiwic3RhdHVzIjoiXHUwNjJhXHUwNjQ1IFx1MDYyYVx1MDYzM1x1MDYyY1x1MDY0YVx1MDY0NCBcdTA2MjdcdTA2NDRcdTA2MmZcdTA2NDFcdTA2MzlcdTA2MjkuIn0=',1796220050);
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `shifts`
--

DROP TABLE IF EXISTS `shifts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `shifts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `starts_at` timestamp NOT NULL,
  `ends_at` timestamp NULL DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `opening_cash` decimal(10,2) NOT NULL DEFAULT '0.00',
  `closing_cash_declared` decimal(10,2) DEFAULT NULL,
  `expected_cash` decimal(10,2) DEFAULT NULL,
  `difference` decimal(10,2) DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `shifts_branch_id_foreign` (`branch_id`),
  KEY `shifts_user_id_foreign` (`user_id`),
  KEY `shifts_company_id_branch_id_status_index` (`company_id`,`branch_id`,`status`),
  CONSTRAINT `shifts_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `shifts_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `shifts_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `shifts`
--

LOCK TABLES `shifts` WRITE;
/*!40000 ALTER TABLE `shifts` DISABLE KEYS */;
INSERT INTO `shifts` VALUES (1,1,1,3,'2026-12-01 06:00:00','2026-12-01 15:00:00','closed',200.00,480.00,480.00,0.00,NULL,'2026-12-02 06:37:13','2026-12-02 06:37:13'),(3,2,3,6,'2026-12-02 11:31:02',NULL,'open',0.00,NULL,NULL,NULL,NULL,'2026-12-02 11:31:02','2026-12-02 11:31:02');
/*!40000 ALTER TABLE `shifts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_balances`
--

DROP TABLE IF EXISTS `stock_balances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_balances` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned NOT NULL,
  `item_id` bigint unsigned NOT NULL,
  `quantity` decimal(14,3) NOT NULL DEFAULT '0.000',
  `avg_cost` decimal(12,4) NOT NULL DEFAULT '0.0000',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `stock_balances_branch_id_item_id_unique` (`branch_id`,`item_id`),
  KEY `stock_balances_company_id_foreign` (`company_id`),
  KEY `stock_balances_item_id_foreign` (`item_id`),
  CONSTRAINT `stock_balances_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_balances_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_balances_item_id_foreign` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_balances`
--

LOCK TABLES `stock_balances` WRITE;
/*!40000 ALTER TABLE `stock_balances` DISABLE KEYS */;
INSERT INTO `stock_balances` VALUES (1,1,1,1,57.000,18.3509,'2026-12-02 06:37:12','2026-12-02 07:19:50'),(2,1,2,1,102.000,18.0000,'2026-12-02 06:37:12','2026-12-02 07:18:51'),(3,1,1,2,15.000,25.0000,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(4,1,2,2,40.000,25.0000,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(5,1,1,3,12.000,12.0000,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(6,1,2,3,30.000,12.0000,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(7,1,1,4,120.000,4.0000,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(8,1,2,4,300.000,4.0000,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(9,1,1,5,100.000,2.0000,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(10,1,2,5,200.000,2.0000,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(11,1,1,6,40.000,12.0000,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(12,1,1,7,30.000,10.0000,'2026-12-02 06:37:12','2026-12-02 06:37:12');
/*!40000 ALTER TABLE `stock_balances` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_count_items`
--

DROP TABLE IF EXISTS `stock_count_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_count_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `stock_count_id` bigint unsigned NOT NULL,
  `item_id` bigint unsigned NOT NULL,
  `expected_qty` decimal(14,3) NOT NULL DEFAULT '0.000',
  `counted_qty` decimal(14,3) NOT NULL DEFAULT '0.000',
  `diff_qty` decimal(14,3) NOT NULL DEFAULT '0.000',
  `unit_cost` decimal(12,4) NOT NULL DEFAULT '0.0000',
  `diff_value` decimal(12,4) NOT NULL DEFAULT '0.0000',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `stock_count_items_stock_count_id_foreign` (`stock_count_id`),
  KEY `stock_count_items_item_id_foreign` (`item_id`),
  CONSTRAINT `stock_count_items_item_id_foreign` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_count_items_stock_count_id_foreign` FOREIGN KEY (`stock_count_id`) REFERENCES `stock_counts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_count_items`
--

LOCK TABLES `stock_count_items` WRITE;
/*!40000 ALTER TABLE `stock_count_items` DISABLE KEYS */;
INSERT INTO `stock_count_items` VALUES (1,1,1,37.000,47.000,10.000,18.0000,180.0000,NULL,'2026-12-02 07:18:52','2026-12-02 07:18:52'),(2,1,2,15.000,15.000,0.000,25.0000,0.0000,NULL,'2026-12-02 07:18:52','2026-12-02 07:18:52');
/*!40000 ALTER TABLE `stock_count_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_counts`
--

DROP TABLE IF EXISTS `stock_counts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_counts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned NOT NULL,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'weekly',
  `count_date` date NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `counted_by` bigint unsigned DEFAULT NULL,
  `approved_by` bigint unsigned DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `stock_counts_company_id_foreign` (`company_id`),
  KEY `stock_counts_branch_id_foreign` (`branch_id`),
  KEY `stock_counts_counted_by_foreign` (`counted_by`),
  KEY `stock_counts_approved_by_foreign` (`approved_by`),
  CONSTRAINT `stock_counts_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `stock_counts_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_counts_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_counts_counted_by_foreign` FOREIGN KEY (`counted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_counts`
--

LOCK TABLES `stock_counts` WRITE;
/*!40000 ALTER TABLE `stock_counts` DISABLE KEYS */;
INSERT INTO `stock_counts` VALUES (1,1,1,'surprise','2026-12-02','posted',1,1,NULL,'2026-12-02 07:18:52','2026-12-02 07:18:54');
/*!40000 ALTER TABLE `stock_counts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_issues`
--

DROP TABLE IF EXISTS `stock_issues`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_issues` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned NOT NULL,
  `item_id` bigint unsigned NOT NULL,
  `quantity` decimal(14,3) NOT NULL,
  `issue_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'operational',
  `receiver_employee_id` bigint unsigned DEFAULT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci,
  `returned_old_qty` decimal(14,3) DEFAULT NULL,
  `issued_by` bigint unsigned DEFAULT NULL,
  `approved_by` bigint unsigned DEFAULT NULL,
  `issued_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `stock_issues_company_id_foreign` (`company_id`),
  KEY `stock_issues_branch_id_foreign` (`branch_id`),
  KEY `stock_issues_item_id_foreign` (`item_id`),
  KEY `stock_issues_receiver_employee_id_foreign` (`receiver_employee_id`),
  KEY `stock_issues_issued_by_foreign` (`issued_by`),
  KEY `stock_issues_approved_by_foreign` (`approved_by`),
  CONSTRAINT `stock_issues_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `stock_issues_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_issues_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_issues_issued_by_foreign` FOREIGN KEY (`issued_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `stock_issues_item_id_foreign` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_issues_receiver_employee_id_foreign` FOREIGN KEY (`receiver_employee_id`) REFERENCES `employees` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_issues`
--

LOCK TABLES `stock_issues` WRITE;
/*!40000 ALTER TABLE `stock_issues` DISABLE KEYS */;
INSERT INTO `stock_issues` VALUES (1,1,1,1,1.000,'operational',NULL,NULL,NULL,1,NULL,'2026-12-02 07:18:12','2026-12-02 07:18:12','2026-12-02 07:18:12');
/*!40000 ALTER TABLE `stock_issues` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_movements`
--

DROP TABLE IF EXISTS `stock_movements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_movements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned NOT NULL,
  `item_id` bigint unsigned NOT NULL,
  `type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity` decimal(14,3) NOT NULL,
  `unit_cost` decimal(12,4) NOT NULL DEFAULT '0.0000',
  `total_cost` decimal(12,4) NOT NULL DEFAULT '0.0000',
  `balance_after` decimal(14,3) NOT NULL DEFAULT '0.000',
  `reference_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference_id` bigint unsigned DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `occurred_at` timestamp NOT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `stock_movements_branch_id_foreign` (`branch_id`),
  KEY `stock_movements_item_id_foreign` (`item_id`),
  KEY `stock_movements_created_by_foreign` (`created_by`),
  KEY `stock_movements_company_id_item_id_index` (`company_id`,`item_id`),
  KEY `stock_movements_reference_type_reference_id_index` (`reference_type`,`reference_id`),
  CONSTRAINT `stock_movements_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_movements_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_movements_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `stock_movements_item_id_foreign` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_movements`
--

LOCK TABLES `stock_movements` WRITE;
/*!40000 ALTER TABLE `stock_movements` DISABLE KEYS */;
INSERT INTO `stock_movements` VALUES (1,1,1,1,'opening',40.000,18.0000,720.0000,40.000,NULL,NULL,'رصيد افتتاحي','2026-11-02 06:37:12',NULL,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(2,1,1,2,'opening',15.000,25.0000,375.0000,15.000,NULL,NULL,'رصيد افتتاحي','2026-11-02 06:37:12',NULL,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(3,1,1,3,'opening',12.000,12.0000,144.0000,12.000,NULL,NULL,'رصيد افتتاحي','2026-11-02 06:37:12',NULL,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(4,1,1,4,'opening',120.000,4.0000,480.0000,120.000,NULL,NULL,'رصيد افتتاحي','2026-11-02 06:37:12',NULL,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(5,1,1,5,'opening',100.000,2.0000,200.0000,100.000,NULL,NULL,'رصيد افتتاحي','2026-11-02 06:37:12',NULL,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(6,1,1,6,'opening',40.000,12.0000,480.0000,40.000,NULL,NULL,'رصيد افتتاحي','2026-11-02 06:37:12',NULL,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(7,1,1,7,'opening',30.000,10.0000,300.0000,30.000,NULL,NULL,'رصيد افتتاحي','2026-11-02 06:37:12',NULL,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(8,1,1,1,'issue_operational',-1.000,18.0000,18.0000,39.000,'App\\Models\\StockIssue',1,NULL,'2026-12-02 07:18:12',1,'2026-12-02 07:18:12','2026-12-02 07:18:12'),(9,1,1,1,'transfer_out',-2.000,18.0000,36.0000,37.000,'App\\Models\\StockTransfer',1,NULL,'2026-12-02 07:18:50',1,'2026-12-02 07:18:50','2026-12-02 07:18:50'),(10,1,2,1,'transfer_in',2.000,18.0000,36.0000,102.000,'App\\Models\\StockTransfer',1,NULL,'2026-12-02 07:18:51',1,'2026-12-02 07:18:51','2026-12-02 07:18:51'),(11,1,1,1,'count_surplus',10.000,18.0000,180.0000,47.000,'App\\Models\\StockCount',1,'زيادة جرد','2026-12-02 07:18:54',1,'2026-12-02 07:18:54','2026-12-02 07:18:54'),(12,1,1,1,'purchase',10.000,20.0000,200.0000,57.000,'App\\Models\\PurchaseInvoice',1,'فاتورة شراء PUR-2026-00001','2026-12-02 07:19:50',1,'2026-12-02 07:19:50','2026-12-02 07:19:50');
/*!40000 ALTER TABLE `stock_movements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_transfer_items`
--

DROP TABLE IF EXISTS `stock_transfer_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_transfer_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `stock_transfer_id` bigint unsigned NOT NULL,
  `item_id` bigint unsigned NOT NULL,
  `quantity` decimal(14,3) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `stock_transfer_items_stock_transfer_id_foreign` (`stock_transfer_id`),
  KEY `stock_transfer_items_item_id_foreign` (`item_id`),
  CONSTRAINT `stock_transfer_items_item_id_foreign` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_transfer_items_stock_transfer_id_foreign` FOREIGN KEY (`stock_transfer_id`) REFERENCES `stock_transfers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_transfer_items`
--

LOCK TABLES `stock_transfer_items` WRITE;
/*!40000 ALTER TABLE `stock_transfer_items` DISABLE KEYS */;
INSERT INTO `stock_transfer_items` VALUES (1,1,1,2.000,'2026-12-02 07:18:49','2026-12-02 07:18:49');
/*!40000 ALTER TABLE `stock_transfer_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_transfers`
--

DROP TABLE IF EXISTS `stock_transfers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_transfers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `from_branch_id` bigint unsigned NOT NULL,
  `to_branch_id` bigint unsigned NOT NULL,
  `transfer_number` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `sent_at` timestamp NULL DEFAULT NULL,
  `received_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `stock_transfers_transfer_number_unique` (`transfer_number`),
  KEY `stock_transfers_company_id_foreign` (`company_id`),
  KEY `stock_transfers_from_branch_id_foreign` (`from_branch_id`),
  KEY `stock_transfers_to_branch_id_foreign` (`to_branch_id`),
  KEY `stock_transfers_created_by_foreign` (`created_by`),
  CONSTRAINT `stock_transfers_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_transfers_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `stock_transfers_from_branch_id_foreign` FOREIGN KEY (`from_branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_transfers_to_branch_id_foreign` FOREIGN KEY (`to_branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_transfers`
--

LOCK TABLES `stock_transfers` WRITE;
/*!40000 ALTER TABLE `stock_transfers` DISABLE KEYS */;
INSERT INTO `stock_transfers` VALUES (1,1,1,2,'TRF-2026-00001','received','2026-12-02 07:18:50','2026-12-02 07:18:51',1,NULL,'2026-12-02 07:18:49','2026-12-02 07:18:51');
/*!40000 ALTER TABLE `stock_transfers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `subscription_plan_services`
--

DROP TABLE IF EXISTS `subscription_plan_services`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `subscription_plan_services` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `subscription_plan_id` bigint unsigned NOT NULL,
  `service_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `subscription_plan_services_subscription_plan_id_foreign` (`subscription_plan_id`),
  KEY `subscription_plan_services_service_id_foreign` (`service_id`),
  CONSTRAINT `subscription_plan_services_service_id_foreign` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE,
  CONSTRAINT `subscription_plan_services_subscription_plan_id_foreign` FOREIGN KEY (`subscription_plan_id`) REFERENCES `subscription_plans` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `subscription_plan_services`
--

LOCK TABLES `subscription_plan_services` WRITE;
/*!40000 ALTER TABLE `subscription_plan_services` DISABLE KEYS */;
INSERT INTO `subscription_plan_services` VALUES (1,1,2,'2026-12-02 06:37:13','2026-12-02 06:37:13');
/*!40000 ALTER TABLE `subscription_plan_services` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `subscription_plans`
--

DROP TABLE IF EXISTS `subscription_plans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `subscription_plans` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `visits_count` int NOT NULL,
  `validity_days` int NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `subscription_plans_company_id_foreign` (`company_id`),
  CONSTRAINT `subscription_plans_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `subscription_plans`
--

LOCK TABLES `subscription_plans` WRITE;
/*!40000 ALTER TABLE `subscription_plans` DISABLE KEYS */;
INSERT INTO `subscription_plans` VALUES (1,1,'باقة لمعة الذهبية',120.00,5,60,1,'2026-12-02 06:37:12','2026-12-02 06:37:12');
/*!40000 ALTER TABLE `subscription_plans` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `subscription_usages`
--

DROP TABLE IF EXISTS `subscription_usages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `subscription_usages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `customer_subscription_id` bigint unsigned NOT NULL,
  `invoice_id` bigint unsigned DEFAULT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `used_at` timestamp NOT NULL,
  `notes` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `subscription_usages_company_id_foreign` (`company_id`),
  KEY `subscription_usages_customer_subscription_id_foreign` (`customer_subscription_id`),
  KEY `subscription_usages_branch_id_foreign` (`branch_id`),
  KEY `subscription_usages_invoice_id_index` (`invoice_id`),
  CONSTRAINT `subscription_usages_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `subscription_usages_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `subscription_usages_customer_subscription_id_foreign` FOREIGN KEY (`customer_subscription_id`) REFERENCES `customer_subscriptions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `subscription_usages`
--

LOCK TABLES `subscription_usages` WRITE;
/*!40000 ALTER TABLE `subscription_usages` DISABLE KEYS */;
/*!40000 ALTER TABLE `subscription_usages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `suppliers`
--

DROP TABLE IF EXISTS `suppliers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `suppliers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `vat_number` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `suppliers_company_id_foreign` (`company_id`),
  CONSTRAINT `suppliers_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `suppliers`
--

LOCK TABLES `suppliers` WRITE;
/*!40000 ALTER TABLE `suppliers` DISABLE KEYS */;
INSERT INTO `suppliers` VALUES (1,1,'شركة مواد الغسيل','0111111111',NULL,NULL,NULL,'2026-12-02 07:19:35','2026-12-02 07:19:35'),(2,1,'مؤسسة النخبة للتوريدات','0122222222',NULL,NULL,NULL,'2026-12-02 07:19:35','2026-12-02 07:19:35');
/*!40000 ALTER TABLE `suppliers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `support_tickets`
--

DROP TABLE IF EXISTS `support_tickets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `support_tickets` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `subject` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `priority` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'normal',
  `admin_reply` text COLLATE utf8mb4_unicode_ci,
  `replied_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `support_tickets_company_id_foreign` (`company_id`),
  KEY `support_tickets_user_id_foreign` (`user_id`),
  CONSTRAINT `support_tickets_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `support_tickets_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `support_tickets`
--

LOCK TABLES `support_tickets` WRITE;
/*!40000 ALTER TABLE `support_tickets` DISABLE KEYS */;
INSERT INTO `support_tickets` VALUES (1,1,1,'استفسار عن الفوترة الإلكترونية','نود التأكد من طريقة إظهار رمز QR على الفاتورة الحرارية، وهل يمكن طباعة نسخة بدون دفع؟','replied','normal','مرحباً، رمز QR يظهر تلقائياً أسفل الفاتورة، ويمكن استخدام خيار «طباعة بدون دفع» من شاشة الكاشير.','2026-12-02 10:56:26','2026-12-02 10:56:23','2026-12-02 10:56:26'),(2,2,6,'نان','نمتانت','open','normal','223','2026-12-02 11:34:18','2026-12-02 11:29:09','2026-12-02 11:34:18');
/*!40000 ALTER TABLE `support_tickets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `units`
--

DROP TABLE IF EXISTS `units`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `units` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `units_company_id_foreign` (`company_id`),
  CONSTRAINT `units_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `units`
--

LOCK TABLES `units` WRITE;
/*!40000 ALTER TABLE `units` DISABLE KEYS */;
INSERT INTO `units` VALUES (1,1,'لتر','L','2026-12-02 06:37:12','2026-12-02 06:37:12'),(2,1,'حبة','PCS','2026-12-02 06:37:12','2026-12-02 06:37:12'),(3,1,'كرتون','CTN','2026-12-02 06:37:12','2026-12-02 06:37:12'),(4,1,'جالون','GAL','2026-12-02 06:37:12','2026-12-02 06:37:12');
/*!40000 ALTER TABLE `units` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `job_title` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `all_branches` tinyint(1) NOT NULL DEFAULT '0',
  `max_discount_percent` decimal(5,2) NOT NULL DEFAULT '0.00',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `last_login_at` timestamp NULL DEFAULT NULL,
  `default_branch_id` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_company_id_email_unique` (`company_id`,`email`),
  KEY `users_default_branch_id_index` (`default_branch_id`),
  CONSTRAINT `users_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,1,'مالك لمعة','owner@lamaa.sa','0526150603',NULL,'$2y$12$qZMpECAtELnW2lbb2Ffx8.9lwH8bYRGcsYGszUIr4zdzA3ikH8dAW',NULL,'2026-12-02 06:37:10','2026-12-02 11:12:26','مالك',1,30.00,1,'2026-12-02 11:12:26',1),(2,1,'مدير الفرع','manager@lamaa.sa','0544733509',NULL,'$2y$12$xTynWfSG1Rl0eqXxLaqSfO0uh3r7Nt4yiu90OJEXAipWwhC7qCFhK',NULL,'2026-12-02 06:37:11','2026-12-02 06:37:11','مدير فرع',0,15.00,1,NULL,1),(3,1,'سالم الكاشير','cashier@lamaa.sa','0526628030',NULL,'$2y$12$ytxH82egJGBkqMIA2Ra56O8i7j/ae8gZ1qbJDi33NKBEOQUYVLXuG',NULL,'2026-12-02 06:37:11','2026-12-02 06:37:11','كاشير',0,5.00,1,NULL,1),(4,1,'المحاسب','accountant@lamaa.sa','0579302239',NULL,'$2y$12$73HdewhvMUVd4l.jnHXTz.15Vp8mUoQTqD3Urp0u4xARJazJt/PF2',NULL,'2026-12-02 06:37:11','2026-12-02 06:37:11','محاسب',1,0.00,1,NULL,1),(5,1,'أمين المخزن','storekeeper@lamaa.sa','0546239182',NULL,'$2y$12$xuJ87MIZ/ucSjYRvIVQYPeFN/UBkTMMX/dDxMaw3.yBLpVThaGfGy',NULL,'2026-12-02 06:37:12','2026-12-02 06:37:12','أمين مخزن',1,0.00,1,NULL,1),(6,2,'مالك النخبة','owner@elite.sa',NULL,NULL,'$2y$12$W4khZKwfjrKpUrALjQSV9./FcP4QbbcjOhL5fD3F/7e9cLr71ZaGq','Mzliw22ULAoT6ajcVUfx83LFZdfQo8uWWgePW6UMsM11Sn9Q1vzKPopI9ycI','2026-12-02 06:37:14','2026-12-02 12:08:58',NULL,1,30.00,1,'2026-12-02 12:08:58',3);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `vehicle_classes`
--

DROP TABLE IF EXISTS `vehicle_classes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `vehicle_classes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `name_ar` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_en` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort_order` int NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `vehicle_classes_company_id_foreign` (`company_id`),
  CONSTRAINT `vehicle_classes_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vehicle_classes`
--

LOCK TABLES `vehicle_classes` WRITE;
/*!40000 ALTER TABLE `vehicle_classes` DISABLE KEYS */;
INSERT INTO `vehicle_classes` VALUES (1,1,'سيدان','Sedan',1,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(2,1,'SUV','SUV',2,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(3,1,'بيك آب','Pickup',3,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(4,1,'شاحنة','Truck',4,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(5,1,'فارهة','Luxury',5,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(6,1,'دراجة نارية','Motorcycle',6,'2026-12-02 06:37:12','2026-12-02 06:37:12'),(7,2,'سيدان','Sedan',1,'2026-12-02 06:37:14','2026-12-02 06:37:14'),(8,2,'SUV','SUV',2,'2026-12-02 06:37:14','2026-12-02 06:37:14'),(9,2,'بيك آب','Pickup',3,'2026-12-02 06:37:14','2026-12-02 06:37:14'),(10,2,'شاحنة','Truck',4,'2026-12-02 06:37:14','2026-12-02 06:37:14'),(11,2,'فارهة','Luxury',5,'2026-12-02 06:37:14','2026-12-02 06:37:14'),(12,2,'دراجة نارية','Motorcycle',6,'2026-12-02 06:37:14','2026-12-02 06:37:14');
/*!40000 ALTER TABLE `vehicle_classes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `vehicles`
--

DROP TABLE IF EXISTS `vehicles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `vehicles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `customer_id` bigint unsigned NOT NULL,
  `vehicle_class_id` bigint unsigned DEFAULT NULL,
  `plate_number` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `make` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `model` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `color` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `vehicles_customer_id_foreign` (`customer_id`),
  KEY `vehicles_vehicle_class_id_foreign` (`vehicle_class_id`),
  KEY `vehicles_company_id_plate_number_index` (`company_id`,`plate_number`),
  CONSTRAINT `vehicles_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `vehicles_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `vehicles_vehicle_class_id_foreign` FOREIGN KEY (`vehicle_class_id`) REFERENCES `vehicle_classes` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vehicles`
--

LOCK TABLES `vehicles` WRITE;
/*!40000 ALTER TABLE `vehicles` DISABLE KEYS */;
INSERT INTO `vehicles` VALUES (1,1,1,1,'ABC-1234','تويوتا','كامري','أبيض','2026-12-02 06:37:12','2026-12-02 06:37:12'),(2,1,2,2,'XYZ-9876','هيونداي','توسان','أسود','2026-12-02 06:37:12','2026-12-02 06:37:12'),(4,1,3,1,'JED-4321','تويوتا','لاندكروزر',NULL,'2026-12-02 11:07:24','2026-12-02 11:07:24');
/*!40000 ALTER TABLE `vehicles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `wallet_transactions`
--

DROP TABLE IF EXISTS `wallet_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `wallet_transactions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `customer_id` bigint unsigned NOT NULL,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `balance_after` decimal(10,2) NOT NULL,
  `reference_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference_id` bigint unsigned DEFAULT NULL,
  `notes` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `wallet_transactions_company_id_foreign` (`company_id`),
  KEY `wallet_transactions_customer_id_foreign` (`customer_id`),
  KEY `wallet_transactions_created_by_foreign` (`created_by`),
  CONSTRAINT `wallet_transactions_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `wallet_transactions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `wallet_transactions_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `wallet_transactions`
--

LOCK TABLES `wallet_transactions` WRITE;
/*!40000 ALTER TABLE `wallet_transactions` DISABLE KEYS */;
/*!40000 ALTER TABLE `wallet_transactions` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-02 18:36:58
