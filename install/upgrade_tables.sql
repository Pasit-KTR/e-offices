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
CREATE TABLE IF NOT EXISTS `web_approval_comment_snapshot` (
  `comment_id` int(11) NOT NULL,
  `approval_id` int(11) NOT NULL DEFAULT 0,
  `signer_id` int(11) NOT NULL DEFAULT 0,
  `signer_name` varchar(255) NOT NULL DEFAULT '',
  `signer_posit` varchar(255) NOT NULL DEFAULT '',
  `signer_school` varchar(255) NOT NULL DEFAULT '',
  `signer_work` varchar(20) NOT NULL DEFAULT '',
  `signer_level` varchar(20) NOT NULL DEFAULT '',
  `signer_working` varchar(50) NOT NULL DEFAULT '',
  `laysen_file` varchar(120) NOT NULL DEFAULT '',
  `created_at` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`comment_id`),
  KEY `idx_approval_id` (`approval_id`),
  KEY `idx_signer_id` (`signer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `web_approval_snapshot` (
  `approval_id` int(11) NOT NULL,
  `cat_id` int(11) NOT NULL DEFAULT 0,
  `requester_name` varchar(255) NOT NULL DEFAULT '',
  `requester_posit` varchar(255) NOT NULL DEFAULT '',
  `requester_school` varchar(255) NOT NULL DEFAULT '',
  `requester_work` varchar(20) NOT NULL DEFAULT '',
  `requester_level` varchar(20) NOT NULL DEFAULT '',
  `requester_working` varchar(50) NOT NULL DEFAULT '',
  `requester_laysen` varchar(120) NOT NULL DEFAULT '',
  `person_names` text NOT NULL,
  `created_at` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`approval_id`),
  KEY `idx_cat_id` (`cat_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `web_comment_snapshot` (
  `comment_table` varchar(40) NOT NULL,
  `comment_id` int(11) NOT NULL,
  `parent_id` int(11) NOT NULL DEFAULT 0,
  `actor_type` varchar(10) NOT NULL DEFAULT 'user',
  `actor_id` int(11) NOT NULL DEFAULT 0,
  `actor_name` varchar(255) NOT NULL DEFAULT '',
  `actor_posit` varchar(255) NOT NULL DEFAULT '',
  `actor_school` varchar(255) NOT NULL DEFAULT '',
  `actor_work` varchar(20) NOT NULL DEFAULT '',
  `actor_level` varchar(20) NOT NULL DEFAULT '',
  `actor_working` varchar(50) NOT NULL DEFAULT '',
  `laysen_file` varchar(120) NOT NULL DEFAULT '',
  `created_at` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`comment_table`,`comment_id`),
  KEY `idx_tbl_parent` (`comment_table`,`parent_id`),
  KEY `idx_actor` (`actor_type`,`actor_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `web_doc_snapshot` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `doc_table` varchar(64) NOT NULL DEFAULT '',
  `doc_id` int(11) NOT NULL DEFAULT 0,
  `role_key` varchar(32) NOT NULL DEFAULT '',
  `user_id` int(11) NOT NULL DEFAULT 0,
  `actor_name` varchar(255) NOT NULL DEFAULT '',
  `actor_posit` varchar(255) NOT NULL DEFAULT '',
  `actor_school` varchar(255) NOT NULL DEFAULT '',
  `actor_working` varchar(50) NOT NULL DEFAULT '',
  `actor_work` varchar(50) NOT NULL DEFAULT '',
  `actor_level` varchar(50) NOT NULL DEFAULT '',
  `laysen_file` varchar(120) NOT NULL DEFAULT '',
  `snapped_at` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_doc_role` (`doc_table`,`doc_id`,`role_key`),
  KEY `idx_doc_lookup` (`doc_table`,`doc_id`),
  KEY `idx_doc_user` (`user_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `web_holidays` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `holiday_date` date NOT NULL,
  `title` varchar(255) NOT NULL,
  `yearla` varchar(10) NOT NULL DEFAULT '',
  `created_by` int(11) NOT NULL DEFAULT 0,
  `created_at` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `holiday_date` (`holiday_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `web_odpr_history` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL DEFAULT 0,
  `full_name` varchar(255) NOT NULL DEFAULT '',
  `posit` varchar(255) NOT NULL DEFAULT '',
  `school` varchar(255) NOT NULL DEFAULT '',
  `duty_type` varchar(10) NOT NULL DEFAULT '',
  `started_at` int(11) NOT NULL DEFAULT 0,
  `ended_at` int(11) NOT NULL DEFAULT 0,
  `changed_by` varchar(120) NOT NULL DEFAULT '',
  `note` varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_duty_started` (`duty_type`,`started_at`)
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
CREATE TABLE IF NOT EXISTS `web_tkk1_comment_snapshot` (
  `comment_id` int(11) NOT NULL,
  `tkk1_id` int(11) NOT NULL DEFAULT 0,
  `signer_id` int(11) NOT NULL DEFAULT 0,
  `signer_name` varchar(255) NOT NULL DEFAULT '',
  `signer_posit` varchar(255) NOT NULL DEFAULT '',
  `signer_school` varchar(255) NOT NULL DEFAULT '',
  `signer_working` varchar(50) NOT NULL DEFAULT '',
  `laysen_file` varchar(120) NOT NULL DEFAULT '',
  `created_at` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`comment_id`),
  KEY `idx_tkk1_id` (`tkk1_id`),
  KEY `idx_signer_id` (`signer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `web_tkk1_refs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tkk1_id` int(11) NOT NULL DEFAULT 0,
  `ref_type` varchar(24) NOT NULL DEFAULT '',
  `ref_doc_id` int(11) NOT NULL DEFAULT 0,
  `ref_no` varchar(120) NOT NULL DEFAULT '',
  `ref_topic` varchar(500) NOT NULL DEFAULT '',
  `ref_files_json` text DEFAULT NULL,
  `created_at` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_tkk1_id` (`tkk1_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `web_tkk3_refs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tkk3_id` int(11) NOT NULL DEFAULT 0,
  `ref_type` varchar(24) NOT NULL DEFAULT '',
  `ref_doc_id` int(11) NOT NULL DEFAULT 0,
  `ref_no` varchar(120) NOT NULL DEFAULT '',
  `ref_topic` varchar(500) NOT NULL DEFAULT '',
  `ref_files_json` text DEFAULT NULL,
  `created_at` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_tkk3_id` (`tkk3_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `web_tkk1_snapshot` (
  `tkk1_id` int(11) NOT NULL,
  `posted_id` int(11) NOT NULL DEFAULT 0,
  `posted_name` varchar(255) NOT NULL DEFAULT '',
  `posted_posit` varchar(255) NOT NULL DEFAULT '',
  `posted_school` varchar(255) NOT NULL DEFAULT '',
  `posted_work` varchar(20) NOT NULL DEFAULT '',
  `posted_level` varchar(20) NOT NULL DEFAULT '',
  `posted_laysen` varchar(120) NOT NULL DEFAULT '',
  `created_at` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`tkk1_id`),
  KEY `idx_posted_id` (`posted_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `web_tkk2_history` (
  `history_id` int(11) NOT NULL AUTO_INCREMENT,
  `tkk2_id` int(11) NOT NULL,
  `sender_id` varchar(50) NOT NULL,
  `receiver_id` varchar(50) NOT NULL,
  `send_date` varchar(50) NOT NULL,
  `step_type` varchar(32) NOT NULL DEFAULT '',
  `actor_id` int(11) NOT NULL DEFAULT 0,
  `actor_name` varchar(150) NOT NULL DEFAULT '',
  `from_label` varchar(200) NOT NULL DEFAULT '',
  `to_label` varchar(200) NOT NULL DEFAULT '',
  `note` text DEFAULT NULL,
  `created_at` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`history_id`),
  KEY `idx_tkk2` (`tkk2_id`)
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

