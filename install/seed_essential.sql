/*M!999999\- enable the sandbox mode */ 

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

LOCK TABLES `web_groups` WRITE;
/*!40000 ALTER TABLE `web_groups` DISABLE KEYS */;
INSERT IGNORE INTO `web_groups` (`id`, `name`, `description`, `news_add`, `news_edit`, `news_del`, `newscat_add`, `newscat_edit`, `newscat_del`, `admin_add`, `admin_edit`, `admin_del`, `group_add`, `group_edit`, `group_del`, `calendar_add`, `calendar_edit`, `calendar_del`, `minepass_edit`, `user_add`, `user_edit`, `user_del`, `usersch_add`, `usersch_edit`, `usersch_del`, `tkk1_add`, `tkk1_edit`, `tkk1_del`, `tkk1_read`, `tkk1_readod2`, `tkk1_readod3`, `tkk1_group`, `tkk1_sent`, `tkk1file_add`, `tkk1file_edit`, `tkk1file_del`, `tkk2_add`, `tkk2_edit`, `tkk2_del`, `tkk2_read`, `tkk3_add`, `tkk3_edit`, `tkk3_del`, `tkk3_read`, `tkk3_group`, `tkk3_area`, `tkk4_add`, `tkk4_edit`, `tkk4_del`, `tkk4_read`, `tkk5_add`, `tkk5_edit`, `tkk5_del`, `tkk6_add`, `tkk6_edit`, `tkk6_del`, `tkk6_read`, `tkk6cat_add`, `tkk6cat_edit`, `tkk6cat_del`, `tkknola_add`, `tkknola_edit`, `tkknola_del`, `tkknola_read`, `numbook_add`, `numbook_edit`, `numbook_del`, `numbook_read`, `number_add`, `number_edit`, `number_del`, `number_read`, `tkk7_add`, `tkk7_edit`, `tkk7_del`, `tkk7_read`, `tkk7_group`, `tkk7_ska2`, `tkk8_add`, `tkk8_edit`, `tkk8_del`, `tkk8_read`, `tkk9_add`, `tkk9_edit`, `tkk9_del`, `tkk9_read`, `tkk9_group`, `tkk9_area`, `report_add`, `report_edit`, `report_del`, `report_read`, `reportfile_add`, `reportfile_edit`, `reportcat_add`, `reportcat_edit`, `reportcat_del`, `reportfile_del`, `kamsang_add`, `kamsang_edit`, `kamsang_del`, `kamsang_read`, `kamsang_ska2`, `publish_add`, `publish_edit`, `publish_del`, `page_add`, `page_edit`, `page_del`, `approval_add`, `approval_edit`, `approval_del`, `approval_read`, `radabcat_add`, `radabcat_edit`, `radabcat_del`, `approvalkru_add`, `approvalkru_edit`, `approvalkru_del`, `approvalkru_read`, `workingcat_add`, `workingcat_edit`, `workingcat_del`, `supper_add`, `supper_edit`, `supper_del`, `car_add`, `car_edit`, `car_del`, `car_read`) VALUES (1,'Admin','admin',1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,0,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,0,0,0,0,0,0,0),
(2,'ผู้ดูแลระบบ','2',1,1,1,1,1,1,1,1,1,0,0,0,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,0,0,0,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,0,0,0,0,0,0,0,0,0,0,0,1,1,1,1,0,0,0,0,1,1,1,1,1,1,1,1,1,1,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,0,0,0,0,1,1,0,0,0,0,0,0,0,0),
(3,'หน่วยรับหนังสือ','3',1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,0,0,0,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,0,0,0,0,0,0,0,0,0,0),
(4,'กลุ่มผู้บริหาร','4',1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1),
(5,'เจ้าหน้าที่','5',1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1);
/*!40000 ALTER TABLE `web_groups` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `web_role_permissions` WRITE;
/*!40000 ALTER TABLE `web_role_permissions` DISABLE KEYS */;
INSERT IGNORE INTO `web_role_permissions` (`tier_key`, `perm_key`, `allowed`, `updated_at`) VALUES ('deputy','extra_roles',0,1795845626),
('deputy','group_reports',0,1795845626),
('deputy','inspection_group',0,1795845626),
('deputy','inspection_office',1,1795845626),
('deputy','office_reports',1,1795845626),
('deputy','person_reports',1,1795845626),
('deputy','secret_docs',0,1795845626),
('deputy','secret_group_reg',0,1795845626),
('deputy','secret_person_reg',0,1795845626),
('deputy','tile_approval',1,1795845626),
('deputy','tile_calendar',1,1795845626),
('deputy','tile_calendars',1,1795845626),
('deputy','tile_car',1,1795845626),
('deputy','tile_kamsang',1,1795845626),
('deputy','tile_number',1,1795845626),
('deputy','tile_numbook',1,1795845626),
('deputy','tile_publish',1,1795845626),
('deputy','tile_supper',1,1795845626),
('deputy','tile_tkk1',1,1795845626),
('deputy','tile_tkk3',1,1795845626),
('deputy','tile_tkk4',1,1795845626),
('deputy','tile_tkk6',1,1795845626),
('deputy','tile_tkk9',1,1795845626),
('director','extra_roles',0,1795845626),
('director','group_reports',0,1795845626),
('director','inspection_group',0,1795845626),
('director','inspection_office',1,1795845626),
('director','office_reports',1,1795845626),
('director','person_reports',1,1795845626),
('director','secret_docs',0,1795845626),
('director','secret_group_reg',0,1795845626),
('director','secret_person_reg',0,1795845626),
('director','tile_approval',1,1795845626),
('director','tile_calendar',0,1795845626),
('director','tile_calendars',0,1795845626),
('director','tile_car',1,1795845626),
('director','tile_kamsang',0,1795845626),
('director','tile_number',0,1795845626),
('director','tile_numbook',0,1795845626),
('director','tile_publish',0,1795845626),
('director','tile_supper',0,1795845626),
('director','tile_tkk1',0,1795845626),
('director','tile_tkk3',1,1795845626),
('director','tile_tkk4',0,1795845626),
('director','tile_tkk6',1,1795845626),
('director','tile_tkk9',0,1795845626),
('general_staff','extra_roles',0,1795845626),
('general_staff','group_reports',0,1795845626),
('general_staff','inspection_group',0,1795845626),
('general_staff','inspection_office',0,1795845626),
('general_staff','office_reports',0,1795845626),
('general_staff','person_reports',1,1795845626),
('general_staff','secret_docs',0,1795845626),
('general_staff','secret_group_reg',0,1795845626),
('general_staff','secret_person_reg',0,1795845626),
('general_staff','tile_approval',1,1795845626),
('general_staff','tile_calendar',1,1795845626),
('general_staff','tile_calendars',0,1795845626),
('general_staff','tile_car',1,1795845626),
('general_staff','tile_kamsang',0,1795845626),
('general_staff','tile_number',0,1795845626),
('general_staff','tile_numbook',0,1795845626),
('general_staff','tile_publish',0,1795845626),
('general_staff','tile_supper',0,1795845626),
('general_staff','tile_tkk1',1,1795845626),
('general_staff','tile_tkk3',1,1795845626),
('general_staff','tile_tkk4',0,1795845626),
('general_staff','tile_tkk6',1,1795845626),
('general_staff','tile_tkk9',1,1795845626),
('group_head','extra_roles',1,1795845626),
('group_head','group_reports',1,1795845626),
('group_head','inspection_group',1,1795845626),
('group_head','inspection_office',0,1795845626),
('group_head','office_reports',1,1795845626),
('group_head','person_reports',1,1795845626),
('group_head','secret_docs',1,1795845626),
('group_head','secret_group_reg',1,1795845626),
('group_head','secret_person_reg',1,1795845626),
('group_head','tile_approval',1,1795845626),
('group_head','tile_calendar',1,1795845626),
('group_head','tile_calendars',1,1795845626),
('group_head','tile_car',1,1795845626),
('group_head','tile_kamsang',1,1795845626),
('group_head','tile_number',1,1795845626),
('group_head','tile_numbook',1,1795845626),
('group_head','tile_publish',1,1795845626),
('group_head','tile_supper',1,1795845626),
('group_head','tile_tkk1',1,1795845626),
('group_head','tile_tkk3',1,1795845626),
('group_head','tile_tkk4',1,1795845626),
('group_head','tile_tkk6',1,1795845626),
('group_head','tile_tkk9',1,1795845626),
('office_staff','extra_roles',1,1795845626),
('office_staff','group_reports',1,1795845626),
('office_staff','inspection_group',0,1795845626),
('office_staff','inspection_office',0,1795845626),
('office_staff','office_reports',1,1795845626),
('office_staff','person_reports',1,1795845626),
('office_staff','secret_docs',1,1795845626),
('office_staff','secret_group_reg',0,1795845626),
('office_staff','secret_person_reg',1,1795845626),
('office_staff','tile_approval',1,1795845626),
('office_staff','tile_calendar',1,1795845626),
('office_staff','tile_calendars',1,1795845626),
('office_staff','tile_car',1,1795845626),
('office_staff','tile_kamsang',1,1795845626),
('office_staff','tile_number',1,1795845626),
('office_staff','tile_numbook',1,1795845626),
('office_staff','tile_publish',1,1795845626),
('office_staff','tile_supper',1,1795845626),
('office_staff','tile_tkk1',1,1795845626),
('office_staff','tile_tkk3',1,1795845626),
('office_staff','tile_tkk4',1,1795845626),
('office_staff','tile_tkk6',1,1795845626),
('office_staff','tile_tkk9',1,1795845626);
/*!40000 ALTER TABLE `web_role_permissions` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

