<?php
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Lax');
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ini_set('session.cookie_secure', 1);
session_name('MO2570');
session_start();

require_once("mainfile.php");

if (empty($_SESSION['admin_user']) || empty($_SESSION['admin_pwd'])) {
	header('HTTP/1.1 403 Forbidden');
	echo 'เฉพาะผู้ดูแลระบบ (Admin) เท่านั้น';
	exit();
}
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);

$tok = trim((string)($_GET['csrf'] ?? ''));
if ($tok === '' || !hash_equals(mo_csrf_token(), $tok)) {
	header('HTTP/1.1 403 Forbidden');
	echo 'Token ไม่ถูกต้อง กรุณากดจากหน้า Admin Security Center';
	exit();
}

@set_time_limit(180);
$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
mo_sec_audit_log('backup_db', (string)$_SESSION['admin_user'], 'ดาวน์โหลดสำรองฐานข้อมูล ' . DB_NAME, 'admin');

$fname = 'backup_' . DB_NAME . '_' . date('Ymd_His') . '.sql';
header('Content-Type: application/sql; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $fname . '"');
header('Cache-Control: no-store, no-cache, must-revalidate');

echo "-- Paperless Office SQL Backup\n";
echo "-- Database: " . DB_NAME . " (Year " . MO_ACTIVE_YEAR . ")\n";
echo "-- Generated: " . date('Y-m-d H:i:s') . " (Asia/Bangkok)\n";
echo "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n";

$tables = array();
$res_t = @mysql_query("SHOW TABLES");
if ($res_t) {
	while ($row = @mysql_fetch_row($res_t)) {
		$tables[] = $row[0];
	}
}

foreach ($tables as $tbl) {
	$tbl_safe = str_replace('`', '``', $tbl);
	echo "\n-- --------------------------------------------------------\n";
	echo "-- Table structure for `{$tbl_safe}`\n";
	echo "DROP TABLE IF EXISTS `{$tbl_safe}`;\n";
	$res_cr = @mysql_query("SHOW CREATE TABLE `{$tbl_safe}`");
	if ($res_cr && ($cr = @mysql_fetch_row($res_cr))) {
		echo $cr[1] . ";\n\n";
	}
	$res_d = @mysql_query("SELECT * FROM `{$tbl_safe}`");
	if ($res_d) {
		while ($r = @mysql_fetch_row($res_d)) {
			$vals = array();
			foreach ($r as $v) {
				if ($v === null) $vals[] = 'NULL';
				else $vals[] = "'" . mysql_real_escape_string((string)$v) . "'";
			}
			echo "INSERT INTO `{$tbl_safe}` VALUES (" . implode(',', $vals) . ");\n";
		}
	}
}
echo "\nSET FOREIGN_KEY_CHECKS=1;\n";
exit();
