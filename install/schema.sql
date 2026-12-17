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
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `web_admin` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL DEFAULT '',
  `password` varchar(255) NOT NULL DEFAULT '',
  `name` varchar(255) NOT NULL DEFAULT '',
  `email` varchar(100) NOT NULL DEFAULT '',
  `level` tinyint(4) NOT NULL DEFAULT 0,
  `status` int(5) NOT NULL DEFAULT 0,
  `picture` varchar(100) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id` (`id`),
  KEY `username` (`username`),
  KEY `password` (`password`),
  KEY `level` (`level`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `web_groups` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` tinytext NOT NULL,
  `description` text NOT NULL,
  `news_add` tinyint(4) NOT NULL DEFAULT 0,
  `news_edit` tinyint(4) NOT NULL DEFAULT 0,
  `news_del` tinyint(4) NOT NULL DEFAULT 0,
  `newscat_add` tinyint(4) NOT NULL DEFAULT 0,
  `newscat_edit` tinyint(4) NOT NULL DEFAULT 0,
  `newscat_del` tinyint(4) NOT NULL DEFAULT 0,
  `admin_add` tinyint(4) NOT NULL DEFAULT 0,
  `admin_edit` tinyint(4) NOT NULL DEFAULT 0,
  `admin_del` tinyint(4) NOT NULL DEFAULT 0,
  `group_add` tinyint(4) NOT NULL DEFAULT 0,
  `group_edit` tinyint(4) NOT NULL DEFAULT 0,
  `group_del` tinyint(4) NOT NULL DEFAULT 0,
  `calendar_add` tinyint(4) NOT NULL DEFAULT 0,
  `calendar_edit` tinyint(4) NOT NULL DEFAULT 0,
  `calendar_del` tinyint(4) NOT NULL DEFAULT 0,
  `minepass_edit` tinyint(4) NOT NULL DEFAULT 0,
  `user_add` tinyint(4) NOT NULL DEFAULT 0,
  `user_edit` tinyint(4) NOT NULL DEFAULT 0,
  `user_del` tinyint(4) NOT NULL DEFAULT 0,
  `usersch_add` tinyint(4) NOT NULL DEFAULT 0,
  `usersch_edit` tinyint(4) NOT NULL DEFAULT 0,
  `usersch_del` tinyint(4) NOT NULL DEFAULT 0,
  `tkk1_add` tinyint(4) NOT NULL DEFAULT 0,
  `tkk1_edit` tinyint(4) NOT NULL DEFAULT 0,
  `tkk1_del` tinyint(4) NOT NULL DEFAULT 0,
  `tkk1_read` tinyint(4) NOT NULL DEFAULT 0,
  `tkk1_readod2` tinyint(4) NOT NULL DEFAULT 0,
  `tkk1_readod3` tinyint(4) NOT NULL DEFAULT 0,
  `tkk1_group` tinyint(4) NOT NULL DEFAULT 0,
  `tkk1_sent` tinyint(4) NOT NULL DEFAULT 0,
  `tkk1file_add` tinyint(4) NOT NULL DEFAULT 0,
  `tkk1file_edit` tinyint(4) NOT NULL DEFAULT 0,
  `tkk1file_del` tinyint(4) NOT NULL DEFAULT 0,
  `tkk2_add` tinyint(4) NOT NULL DEFAULT 0,
  `tkk2_edit` tinyint(4) NOT NULL DEFAULT 0,
  `tkk2_del` tinyint(4) NOT NULL DEFAULT 0,
  `tkk2_read` tinyint(4) NOT NULL DEFAULT 0,
  `tkk3_add` tinyint(4) NOT NULL DEFAULT 0,
  `tkk3_edit` tinyint(4) NOT NULL DEFAULT 0,
  `tkk3_del` tinyint(4) NOT NULL DEFAULT 0,
  `tkk3_read` tinyint(4) NOT NULL DEFAULT 0,
  `tkk3_group` tinyint(4) NOT NULL DEFAULT 0,
  `tkk3_area` tinyint(4) NOT NULL DEFAULT 0,
  `tkk4_add` tinyint(4) NOT NULL DEFAULT 0,
  `tkk4_edit` tinyint(4) NOT NULL DEFAULT 0,
  `tkk4_del` tinyint(4) NOT NULL DEFAULT 0,
  `tkk4_read` tinyint(4) NOT NULL DEFAULT 0,
  `tkk5_add` tinyint(4) NOT NULL DEFAULT 0,
  `tkk5_edit` tinyint(4) NOT NULL DEFAULT 0,
  `tkk5_del` tinyint(4) NOT NULL DEFAULT 0,
  `tkk6_add` tinyint(4) NOT NULL DEFAULT 0,
  `tkk6_edit` tinyint(4) NOT NULL DEFAULT 0,
  `tkk6_del` tinyint(4) NOT NULL DEFAULT 0,
  `tkk6_read` tinyint(4) NOT NULL DEFAULT 0,
  `tkk6cat_add` tinyint(4) NOT NULL DEFAULT 0,
  `tkk6cat_edit` tinyint(4) NOT NULL DEFAULT 0,
  `tkk6cat_del` tinyint(4) NOT NULL DEFAULT 0,
  `tkknola_add` tinyint(4) NOT NULL DEFAULT 0,
  `tkknola_edit` tinyint(4) NOT NULL DEFAULT 0,
  `tkknola_del` tinyint(4) NOT NULL DEFAULT 0,
  `tkknola_read` tinyint(4) NOT NULL DEFAULT 0,
  `numbook_add` tinyint(4) NOT NULL DEFAULT 0,
  `numbook_edit` tinyint(4) NOT NULL DEFAULT 0,
  `numbook_del` tinyint(4) NOT NULL DEFAULT 0,
  `numbook_read` tinyint(4) NOT NULL DEFAULT 0,
  `number_add` tinyint(4) NOT NULL DEFAULT 0,
  `number_edit` tinyint(4) NOT NULL DEFAULT 0,
  `number_del` tinyint(4) NOT NULL DEFAULT 0,
  `number_read` tinyint(4) NOT NULL DEFAULT 0,
  `tkk7_add` tinyint(4) NOT NULL DEFAULT 0,
  `tkk7_edit` tinyint(4) NOT NULL DEFAULT 0,
  `tkk7_del` tinyint(4) NOT NULL DEFAULT 0,
  `tkk7_read` tinyint(4) NOT NULL DEFAULT 0,
  `tkk7_group` tinyint(4) NOT NULL DEFAULT 0,
  `tkk7_ska2` tinyint(4) NOT NULL DEFAULT 0,
  `tkk8_add` tinyint(4) NOT NULL DEFAULT 0,
  `tkk8_edit` tinyint(4) NOT NULL DEFAULT 0,
  `tkk8_del` tinyint(4) NOT NULL DEFAULT 0,
  `tkk8_read` tinyint(4) NOT NULL DEFAULT 0,
  `tkk9_add` tinyint(4) NOT NULL DEFAULT 0,
  `tkk9_edit` tinyint(4) NOT NULL DEFAULT 0,
  `tkk9_del` tinyint(4) NOT NULL DEFAULT 0,
  `tkk9_read` tinyint(4) NOT NULL DEFAULT 0,
  `tkk9_group` tinyint(4) NOT NULL DEFAULT 0,
  `tkk9_area` tinyint(4) NOT NULL DEFAULT 0,
  `report_add` tinyint(4) NOT NULL DEFAULT 0,
  `report_edit` tinyint(4) NOT NULL DEFAULT 0,
  `report_del` tinyint(4) NOT NULL DEFAULT 0,
  `report_read` tinyint(4) NOT NULL DEFAULT 0,
  `reportfile_add` tinyint(4) NOT NULL DEFAULT 0,
  `reportfile_edit` tinyint(4) NOT NULL DEFAULT 0,
  `reportcat_add` tinyint(4) NOT NULL,
  `reportcat_edit` int(4) NOT NULL,
  `reportcat_del` tinyint(4) NOT NULL,
  `reportfile_del` tinyint(4) NOT NULL DEFAULT 0,
  `kamsang_add` tinyint(4) NOT NULL DEFAULT 0,
  `kamsang_edit` tinyint(4) NOT NULL DEFAULT 0,
  `kamsang_del` tinyint(4) NOT NULL DEFAULT 0,
  `kamsang_read` tinyint(4) NOT NULL DEFAULT 0,
  `kamsang_ska2` tinyint(4) NOT NULL DEFAULT 0,
  `publish_add` tinyint(4) NOT NULL DEFAULT 0,
  `publish_edit` tinyint(4) NOT NULL DEFAULT 0,
  `publish_del` tinyint(4) NOT NULL DEFAULT 0,
  `page_add` tinyint(4) NOT NULL DEFAULT 0,
  `page_edit` tinyint(4) NOT NULL DEFAULT 0,
  `page_del` tinyint(4) NOT NULL DEFAULT 0,
  `approval_add` tinyint(4) NOT NULL DEFAULT 0,
  `approval_edit` tinyint(4) NOT NULL DEFAULT 0,
  `approval_del` tinyint(4) NOT NULL DEFAULT 0,
  `approval_read` tinyint(4) NOT NULL DEFAULT 0,
  `radabcat_add` tinyint(4) NOT NULL DEFAULT 0,
  `radabcat_edit` tinyint(4) NOT NULL DEFAULT 0,
  `radabcat_del` tinyint(4) NOT NULL DEFAULT 0,
  `approvalkru_add` tinyint(4) NOT NULL DEFAULT 0,
  `approvalkru_edit` tinyint(4) NOT NULL DEFAULT 0,
  `approvalkru_del` tinyint(4) NOT NULL DEFAULT 0,
  `approvalkru_read` tinyint(4) NOT NULL DEFAULT 0,
  `workingcat_add` tinyint(4) NOT NULL DEFAULT 0,
  `workingcat_edit` tinyint(4) NOT NULL DEFAULT 0,
  `workingcat_del` tinyint(4) NOT NULL DEFAULT 0,
  `supper_add` tinyint(4) NOT NULL DEFAULT 0,
  `supper_edit` tinyint(4) NOT NULL DEFAULT 0,
  `supper_del` tinyint(4) NOT NULL DEFAULT 0,
  `car_add` tinyint(4) NOT NULL,
  `car_edit` tinyint(4) NOT NULL,
  `car_del` tinyint(4) NOT NULL,
  `car_read` tinyint(4) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `web_role_permissions` (
  `tier_key` varchar(32) NOT NULL,
  `perm_key` varchar(64) NOT NULL,
  `allowed` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`tier_key`,`perm_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `web_useronline` (
  `post_date` varchar(50) NOT NULL,
  `useronline` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `web_user` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL DEFAULT '',
  `category_name` varchar(255) NOT NULL,
  `posit` varchar(100) NOT NULL,
  `school` varchar(100) NOT NULL,
  `work` int(5) NOT NULL DEFAULT 0,
  `cotton` varchar(5) NOT NULL,
  `working` int(5) NOT NULL DEFAULT 0,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `sangkad` int(5) NOT NULL DEFAULT 0,
  `level` varchar(5) NOT NULL DEFAULT '0',
  `odgroup` varchar(5) NOT NULL DEFAULT '1',
  `saraban` varchar(5) NOT NULL,
  `raekha` varchar(5) NOT NULL,
  `turakan` varchar(5) NOT NULL DEFAULT '1',
  `la` varchar(5) NOT NULL DEFAULT '1',
  `la_school` varchar(5) NOT NULL DEFAULT '',
  `rad` varchar(5) NOT NULL DEFAULT '1',
  `odpr` varchar(5) NOT NULL DEFAULT '1',
  `finance` varchar(5) NOT NULL,
  `plan` varchar(5) NOT NULL,
  `car` varchar(5) NOT NULL,
  `worktime` varchar(5) NOT NULL DEFAULT '',
  `lab` varchar(5) NOT NULL DEFAULT '',
  `pic` int(4) NOT NULL,
  `tel` varchar(20) NOT NULL,
  `status` int(4) NOT NULL,
  `pageview` int(11) NOT NULL DEFAULT 0,
  `update_date` varchar(50) NOT NULL,
  `post_date` varchar(50) NOT NULL,
  `last_date` varchar(50) NOT NULL,
  `ip` varchar(50) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id` (`id`),
  KEY `username` (`username`),
  KEY `password` (`password`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `web_usersch` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL DEFAULT '',
  `password` varchar(255) NOT NULL DEFAULT '',
  `name` varchar(255) NOT NULL DEFAULT '',
  `address2` text NOT NULL,
  `website` text NOT NULL,
  `email` varchar(100) NOT NULL DEFAULT '',
  `level` tinyint(4) NOT NULL DEFAULT 0,
  `address` varchar(100) NOT NULL DEFAULT '',
  `radab` varchar(5) NOT NULL,
  `update_date` varchar(50) NOT NULL,
  `pageview` int(11) NOT NULL,
  `post_date` varchar(50) NOT NULL,
  `last_date` varchar(50) NOT NULL,
  `ip` varchar(50) NOT NULL,
  `status` tinyint(4) NOT NULL,
  `pic` int(5) NOT NULL,
  `logo` varchar(255) NOT NULL DEFAULT '',
  `book_prefix` varchar(50) NOT NULL DEFAULT '',
  `sort_order` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `id` (`id`),
  KEY `username` (`username`),
  KEY `password` (`password`),
  KEY `level` (`level`)
) ENGINE=InnoDB DEFAULT CHARSET=tis620 COLLATE=tis620_thai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `web_telegram_config` (
  `id` tinyint(1) NOT NULL,
  `enabled` tinyint(1) NOT NULL DEFAULT 0,
  `bot_token` varchar(255) NOT NULL DEFAULT '',
  `bot_username` varchar(100) NOT NULL DEFAULT '',
  `last_update_id` bigint(20) NOT NULL DEFAULT 0,
  `updated_at` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `web_telegram_tokens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `token_type` varchar(16) NOT NULL DEFAULT '',
  `token_hash` varchar(64) NOT NULL DEFAULT '',
  `account_type` varchar(16) NOT NULL DEFAULT 'user',
  `user_id` int(11) NOT NULL DEFAULT 0,
  `telegram_id` bigint(20) NOT NULL DEFAULT 0,
  `session_hash` varchar(64) NOT NULL DEFAULT '',
  `attempts` tinyint(3) NOT NULL DEFAULT 0,
  `expires_at` int(11) NOT NULL DEFAULT 0,
  `used_at` int(11) NOT NULL DEFAULT 0,
  `created_at` int(11) NOT NULL DEFAULT 0,
  `ip` varchar(50) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  KEY `idx_type_hash` (`token_type`,`token_hash`),
  KEY `idx_user_type` (`account_type`,`user_id`,`token_type`),
  KEY `idx_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `web_user_telegram` (
  `account_type` varchar(16) NOT NULL DEFAULT 'user',
  `user_id` int(11) NOT NULL DEFAULT 0,
  `telegram_id` bigint(20) NOT NULL DEFAULT 0,
  `chat_id` bigint(20) NOT NULL DEFAULT 0,
  `tg_username` varchar(100) NOT NULL DEFAULT '',
  `tg_first_name` varchar(150) NOT NULL DEFAULT '',
  `linked_at` int(11) NOT NULL DEFAULT 0,
  `notify_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `notify_prefs` text DEFAULT NULL,
  PRIMARY KEY (`account_type`,`user_id`),
  UNIQUE KEY `uniq_telegram_id` (`telegram_id`),
  KEY `idx_chat_id` (`chat_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

