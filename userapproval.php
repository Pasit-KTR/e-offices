<?php
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Lax');
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ini_set('session.cookie_secure', 1);
session_name('MO2570');
session_start();
require_once("mainfile.php");
mo_require_any_login();

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);

// โหลดรายชื่อกลุ่มงานทั้งหมดไว้ในอาเรย์ (ลดการยิง SQL ซ้ำ)
$wg_map = array();
$rw = $db->select_query("SELECT id, category_name FROM " . TB_WORKING_CAT);
while ($rw && ($w = $db->fetch($rw))) {
	$wg_map[intval($w['id'])] = (string)$w['category_name'];
}

// ปีงบประมาณการลาล่าสุด
$ry = $db->select_query("SELECT name FROM " . TB_YEARLA_CAT . " ORDER BY id ASC LIMIT 1");
$yr = $ry ? $db->fetch($ry) : null;
$yearla_esc = mysql_real_escape_string((string)($yr['name'] ?? ''));

$res_u = $db->select_query("SELECT id, category_name, working FROM " . TB_user . " WHERE level>1 AND status='1' ORDER BY working ASC, id ASC");

$filename = 'userapproval_' . date('Y-m-d') . '.csv';
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$out = fopen('php://output', 'w');
// UTF-8 BOM เพื่อให้ Microsoft Excel เปิดภาษาไทยได้ถูกต้องทันที
fwrite($out, "\xEF\xBB\xBF");

$today_th = function_exists('thai_date_short') ? thai_date_short(time()) : date('d/m/Y');
fputcsv($out, array('การมาปฏิบัติราชการวันนี้ของบุคลากร' . (defined('WEB_TITLE') ? ' ' . strip_tags(WEB_TITLE) : '') . ' วันที่ ' . $today_th));
fputcsv($out, array('ที่', 'ชื่อ-สกุล', 'กลุ่ม', 'สถานะ', 'วันที่เริ่มต้น', 'วันที่สิ้นสุด'));

$i = 1;
while ($res_u && ($u = $db->fetch($res_u))) {
	$uid = intval($u['id']);
	$name = trim((string)($u['category_name'] ?? ''));
	$wg_name = $wg_map[intval($u['working'] ?? 0)] ?? '';

	$status_parts = array();
	$start_parts = array();
	$end_parts = array();

	// ตรวจการลาวันนี้ (ได้รับอนุญาตแล้ว)
	$rt = $db->select_query(
		"SELECT la, date1, date2 FROM " . TB_TKK6
		. " WHERE cat='{$uid}' AND yearla='{$yearla_esc}' AND CURRENT_DATE BETWEEN date1 AND date2 AND comment1='อนุญาต'"
		. " ORDER BY id DESC LIMIT 1"
	);
	if ($rt && ($t = $db->fetch($rt))) {
		$status_parts[] = 'ลา' . trim((string)$t['la']);
		$start_parts[] = !empty($t['date1']) ? (function_exists('thai_date_short') ? thai_date_short(strtotime($t['date1'])) : $t['date1']) : '';
		$end_parts[]   = !empty($t['date2']) ? (function_exists('thai_date_short') ? thai_date_short(strtotime($t['date2'])) : $t['date2']) : '';
	}

	// ตรวจการไปราชการวันนี้ (ได้รับอนุมัติแล้ว)
	$ra = $db->select_query(
		"SELECT date, date1 FROM " . TB_APPROVAL
		. " WHERE (cat='{$uid}' OR person LIKE '%,{$uid},%') AND comment='อนุมัติ' AND CURRENT_DATE BETWEEN date AND date1"
		. " ORDER BY id DESC LIMIT 1"
	);
	if ($ra && ($a = $db->fetch($ra))) {
		$status_parts[] = 'ไปราชการ';
		$start_parts[] = !empty($a['date']) ? (function_exists('thai_date_short') ? thai_date_short(strtotime($a['date'])) : $a['date']) : '';
		$end_parts[]   = !empty($a['date1']) ? (function_exists('thai_date_short') ? thai_date_short(strtotime($a['date1'])) : $a['date1']) : '';
	}

	$status_txt = !empty($status_parts) ? implode(' / ', $status_parts) : 'มาปฏิบัติราชการปกติ';
	$start_txt  = !empty($start_parts) ? implode(' / ', $start_parts) : '';
	$end_txt    = !empty($end_parts) ? implode(' / ', $end_parts) : '';

	fputcsv($out, array($i, $name, $wg_name, $status_txt, $start_txt, $end_txt));
	$i++;
}

$db->closedb();
fclose($out);
exit;
