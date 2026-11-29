<?php
//หากมีการเรียกไฟล์นี้โดยตรง
if (preg_match("/config\.in\.php/i", $_SERVER['PHP_SELF'] ?? "")) {
    Header("Location: ../index.php");
    die();
}

// โหลดค่าตั้งต้นจากการติดตั้ง (สร้างโดย install.php)
$__mo_local_cfg = dirname(__FILE__) . '/config.local.php';
if (is_file($__mo_local_cfg)) {
    require_once($__mo_local_cfg);
}
unset($__mo_local_cfg);

//Multi-Year Config (สลับฐานข้อมูลและโฟลเดอร์ dataXXXX ตามปี พ.ศ.)
require_once(dirname(__FILE__) . "/years.in.php");

//Web Config (ใช้ค่าจาก config.local.php เป็นหลัก หากไม่มีจะใช้ค่าเริ่มต้น)
if (!defined("WEB_TITLE")) define("WEB_TITLE", "ระบบสำนักงานอิเล็กทรอนิกส์");
if (!defined("WEB_FOOTER1")) define("WEB_FOOTER1", WEB_TITLE);
if (!defined("WEB_FOOTER2")) define("WEB_FOOTER2", "");
if (!defined("WEB_FOOTER3")) define("WEB_FOOTER3", "ระบบสำนักงานอิเล็กทรอนิกส์ " . WEB_TITLE . " พ.ศ. " . (defined('MO_ACTIVE_YEAR') ? MO_ACTIVE_YEAR : (date('Y') + 543)));
if (!defined("WEB_EMAIL")) define("WEB_EMAIL", "");
if (!defined("WEB_ADDRESS")) define("WEB_ADDRESS", "ศธ 04xxx/");
if (!defined("WEB_ADDRESS2")) define("WEB_ADDRESS2", "ศธ 04xxx.");
if (!defined("WEB_AREA")) define("WEB_AREA", WEB_TITLE);
if (!defined("TIMESTAMP")) define("TIMESTAMP", time());
if (!defined("WEB_D_DIRECTOR")) define("WEB_D_DIRECTOR", "รองผู้อำนวยการสำนักงานเขตพื้นที่การศึกษา");
if (!defined("WEB_R_DIRECTOR")) define("WEB_R_DIRECTOR", "รักษาราชการแทน<br>ผู้อำนวยการ");
if (!defined("WEB_P_DIRECTOR")) define("WEB_P_DIRECTOR", "ปฏิบัติราชการแทน<br>ผู้อำนวยการ");

//Capcha ตัวหนังสือยืนยันการโพสข้อความ
$__mo_captcha_file = dirname(__FILE__) . '/captcha_status.txt';
$__mo_captcha_enabled = !file_exists($__mo_captcha_file) || trim((string)@file_get_contents($__mo_captcha_file)) !== '0';
define("USE_CAPCHA", $__mo_captcha_enabled); //ใช้การป้องกันการโพสสแปม   true , false (ปรับเปิด-ปิดได้จากหน้า Admin)
unset($__mo_captcha_file, $__mo_captcha_enabled);
define("CAPCHA_TYPE","2"); //รูปแบบของตัวอักษร 1 = แบบสวยงาม , 2 = แบบธรรมดา
define("CAPCHA_NUM","3"); //จำนวนตัวอักษร
define("CAPCHA_WIDTH","80"); //ขนาดความกว้าง
define("CAPCHA_HEIGHT","25"); //ขนาดความสูง

//Calendar
define("USE_THAIYEAR", true); //แสดงผลเป็น พ.ศ. ใน calendar   true , false

//MySQL Connect (ค่าจริงถูกกำหนดใน includes/config.local.php จากตัวติดตั้ง)
if (!defined("DB_HOST")) define("DB_HOST", "localhost");
if (!defined("DB_NAME")) define("DB_NAME", MO_ACTIVE_DB_NAME);
$dbname = DB_NAME; //ชื่อฐานข้อมูล
if (!defined("DB_USERNAME")) define("DB_USERNAME", "root");
if (!defined("DB_PASSWORD")) define("DB_PASSWORD", "");

//MySQL table
define("TB_ADMIN","web_admin");
define("TB_user","web_user");  
define("TB_usersch","web_usersch");  
define("_VERSION","v 5 :taweerath2008@hotmail.com"); 
define("TB_ADMIN_GROUP","web_groups");
define("TB_NEWS","web_news");
define("TB_NEWS_COMMENT","web_news_comment");
define("TB_NEWS_CAT","web_news_category");
define("TB_CALENDAR","web_calendar");
define("TB_CALENDARS","web_calendars");
define("TB_CALENDARCAR","web_calendarcar");
define("TB_CALENDARSWORK","web_calendarswork");

//Permission Name
define("_NEWS","ข่าวประชาสัมพันธ์");
define("_NEWSCAT","หมวดหมู่ข่าวประชาสัมพันธ์");
define("_ADMIN","ผู้ดูแลระบบ");
define("_USER","บุคลากร");   // 
define("_USERSCH","ชื่อโรงเรียน");   // 
define("_GROUP","ระดับผู้ดูแลระบบ");
define("_CONTACT","อีเมล์ติดต่อในเว็บไซต์");
define("_CALENDAR","จองห้องประชุม");
define("_CALENDARS","ปฏิทินปฏิบัติงาน");
define("_CALENDARCAR","ปฏิทินการใช้รถยนต์");
define("_CALENDARSWORK","บัญชีลงเวลาปฏิบัติงาน");
define("_MINEPASS","ชื่อผู้ใช้ รหัสผ่าน");

//Icon Size
define("_ISUPER_W","400"); //ไอคอนข่าวสารกว้าง
define("_ISUPER_H","300"); //ไอคอนข่าวสารสูง
define("_INEWS_W","80"); //ไอคอนข่าวสารกว้าง
define("_INEWS_H","60"); //ไอคอนข่าวสารสูง
define("_IKNOW_W","80"); //ไอคอนความรู้กว้าง
define("_IKNOW_H","60"); //ไอคอนความรู้สูง 
define("_Iuser_W","80");//ไอคอนความรู้สูง
define("_Iuser_H","80"); //ไอคอนความรู้สู
define("_Iadmin_W","100"); //ไอคอนข่าวสารกว้าง
define("_Iadmin_H","120"); //ไอคอนข่าวสารสูง

//Show Topic
define("_NEWS_COL","2"); //จำนวนคอลัมน์ในการแสดงข่าวสาร
define("_KNOW_COL","2"); //จำนวนคอลัมน์ในการแสดงสาระความรู้ 

define("_MNAME",$_GET['name']) ; 
define("_MFILE",$_GET['file']) ; 

//ตรวจสอบ IP
if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
$IPADDRESS = $_SERVER['HTTP_CLIENT_IP'];
} elseif (isset($_SERVER["HTTP_X_FORWARDED_FOR"]) && preg_match("/[0-9]/", $_SERVER["HTTP_X_FORWARDED_FOR"])) {
$IPADDRESS = $_SERVER["HTTP_X_FORWARDED_FOR"];
} else { 
$IPADDRESS = $_SERVER["REMOTE_ADDR"];
}
define("IPADDRESS",$IPADDRESS) ;


//ผู้ดูแลระบบไม่ผ่านสิทธิการใช้งาน
$PermissionFalse = "<BR><BR>";
$PermissionFalse .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\"></A><BR><BR>";
$PermissionFalse .= "<FONT COLOR=\"#336600\"><B>ท่านยังไม่เข้าระบบเพื่อใช้งาน</B></FONT><BR><BR>";
$PermissionFalse .= "<A HREF=\"index.php\"><B>กลับหน้าแรกเพื่อเข้าระบบ</B></A>";
$PermissionFalse .= "</CENTER>";
$PermissionFalse .= "<BR><BR>";

//useronline
define("TB_useronline","web_useronline");
define("TB_ACTIVEUSER","web_activeuser");
//เมนูสร้างเอง
define("TB_PAGE","web_page");
define("_PAGE","เมนูสร้างเอง");
//tkk1
define("TB_TKK1","web_tkk1");
define("_TKK1","ระบบบันทึกข้อความ");
define("TB_TKK1_COMMENT","web_tkk1_comment");
define("TB_TKK1FILE","web_tkk1file");
define("_TKK1FILE","ส่งไฟล์บันทึกข้อความ");

//tkk2
define("TB_TKK2","web_tkk2");
define("_TKK2","ระบบส่งหนังสือถึงเขต");
define("TB_TKK2_COMMENT","web_tkk2_comment");

//tkk3
define("TB_TKK3","web_tkk3");
define("_TKK3","ระบบหนังสือราชการภายใน");
define("TB_TKK3_COMMENT","web_tkk3_comment");

//tkk4
define("TB_TKK4","web_tkk4");
define("_TKK4","ระบบส่งหนังสือถึงโรงเรียน");
define("TB_TKK4_COMMENT","web_tkk4_comment");

//tkk5
define("TB_TKK5","web_tkk5");
define("_TKK5","ข่าวด่วน");
define("TB_TKK5_CAT","web_tkk5_category");
define("_TKK5CAT","ประเภทข่าวด่วน");
define("_TKK5_COL","2");

//tkk5
define("TB_APPROVAL","web_approval");
define("_APPROVAL","ระบบขออนุญาตไปราชการ");
define("TB_APPROVAL_COMMENT","web_approval_comment");

//tkk5
define("TB_APPROVALKRU","web_approvalkru");
define("_APPROVALKRU","ระบบขออนุญาตไปราชการของโรงเรียน");
define("TB_APPROVALKRU_COMMENT","web_approvalkru_comment");

//tkk6
define("TB_TKK6","web_tkk6");
define("_TKK6","ระบบขออนุญาตลา");
define("TB_TKK6_CAT","web_tkk6_category");
define("_TKK6CAT",";วันลาสะสม");
define("TB_TKK6_COMMENT","web_tkk6_comment");

//tkknola
define("TB_TKKNOLA","web_tkknola");
define("_TKKNOLA","ระบบขอยกเลิกลา");
define("TB_TKKNOLA_COMMENT","web_tkknola_comment");

//tkk7
define("TB_TKK7","web_tkk7");
define("_TKK7","ระบบหนังสือระหว่างโรงเรียน");
define("TB_TKK7_COMMENT","web_tkk7_comment");

//tkk8
define("TB_TKK8","web_tkk8");
define("_TKK8","ระบบหนังสือเวียนถึงโรงเรียน");
define("TB_TKK8_COMMENT","web_tkk8_comment");

//tkk9
define("TB_TKK9","web_tkk9");
define("_TKK9","ระบบหนังสือเวียนทั่วไปภายใน");
define("TB_TKK9_COMMENT","web_tkk9_comment");
//car
define("TB_CAR","web_car");
define("_CAR","ระบบจองรถ");
define("TB_CAR_COMMENT","web_car_comment");

//tkk2
define("TB_LAB","web_lab");
define("_LAB","ระบบลงทะเบียนหนังสือลับ");

//tkk2
define("TB_SENT","web_sent");
define("_SENT","ระบบออกเลขส่งหนังสือลับ");

//tkk2
define("TB_SANG","web_sang");
define("_SANG","ระบบออกเลขคำสั่งลับ");

//reports
define("TB_REPORT","web_report");
define("_REPORT","ระบบรายงานตัวชี้วัด");
define("TB_REPORT_CAT","web_report_category");
define("_REPORTCAT","ประเภทตัวชี้วัด");
define("TB_REPORT_COMMENT","web_report_comment");
define("TB_REPORTFILE","web_reportfile");
define("_REPORTFILE","ส่งไฟล์รายงาน");
define("TB_REPORTFROM","web_reportfrom");
define("_REPORTFROM","ส่งไฟล์แบบฟอร์ม");

//tkk4

define("TB_AMP_CAT","web_amp_category");
define("TB_RADAB_CAT","web_radab_category");
define("TB_POSITION_CAT","web_position_category");
define("TB_WORK_CAT","web_work_category");
define("TB_MOUNT_CAT","web_mount_category");
define("TB_COTTON_CAT","web_cotton_category");
define("TB_COTTOM_CAT","web_cottom_category");
define("TB_SANGKAD_CAT","web_sangkad_category");
define("TB_DEGREE_CAT","web_degree_category");
define("TB_KOM_CAT","web_kom_category");
define("TB_YEARLA_CAT","web_yearla_category");
define("_YEARLACAT","จัดการปีการลา");
define("TB_YEAR_CAT","web_year_category");
define("_YEARCAT","จัดการปีงบประมาณ");
define("TB_YEARS_CAT","web_years_category");
define("_YEARSCAT","จัดการปีสารบรรณ");

//workingcat
define("TB_WORKING_CAT","web_working_category");
define("_WORKINGCAT","ระบบกำหนดกลุ่ม");

//kamsang
define("TB_KAMSANG","web_kamsang");
define("_KAMSANG","ระบบออกเลขคำสั่ง");

//publish
define("_RADABCAT","กำหนดสังกัด");
define("TB_PUBLISH","web_publish");
define("_PUBLISH","ประกาศ");

//รายงานการนิเทศ
define("TB_SUPPER","web_supper");
define("_SUPPER","ระบบนิเทศออนไลน์");
define("TB_SUPPER_COMMENT","web_supper_comment");
define("TB_SUPPERFILE","web_supperfile");
define("_SUPPERFILE","ส่งไฟล์การนิเทศ");
//numbook
define("TB_NUMBOOK","web_numbook");
define("_NUMBOOK","ระบบเลขเอกสาร");
//number
define("TB_NUMBER","web_number");
define("_NUMBER","ระบบออกเลขเกียรติบัตร");

//number
define("TB_MEETING","web_meeting");
define("_MEETING","ห้องประชุม");

//meeting
define("TB_TABAINCAR","web_tabaincar");
define("_TABAIN","ระบบขจองรถ");

// Legacy / case-insensitive table & config constant aliases for PHP 8+
if (!defined("TB_approval")) define("TB_approval", TB_APPROVAL);
if (!defined("TB_tkk1")) define("TB_tkk1", TB_TKK1);
if (!defined("TB_tkk1_COMMENT")) define("TB_tkk1_COMMENT", TB_TKK1_COMMENT);
if (!defined("TB_tkk8")) define("TB_tkk8", TB_TKK8);
if (!defined("TB_tkk8_CAT")) define("TB_tkk8_CAT", "web_tkk8_category");
if (!defined("TB_tkk9")) define("TB_tkk9", TB_TKK9);
if (!defined("TB_TKK9_CAT")) define("TB_TKK9_CAT", "web_tkk9_category");
if (!defined("TB_TKK3_CAT")) define("TB_TKK3_CAT", "web_tkk3_category");
if (!defined("SUPPERFILE")) define("SUPPERFILE", TB_SUPPERFILE);
if (!defined("TB_YEAR")) define("TB_YEAR", "web_year");
if (!defined("TB_YEARLA")) define("TB_YEARLA", "web_yearla");
if (!defined("WEB_PROVINCE")) define("WEB_PROVINCE", "");
?>