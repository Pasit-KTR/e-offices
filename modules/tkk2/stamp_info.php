<?php
// คืนข้อมูลเลขทะเบียนรับถัดไป + วันที่/เวลาปัจจุบัน (พ.ศ.) สำหรับประทับตรารับหนังสืออัตโนมัติ
if (session_status() === PHP_SESSION_NONE) {
	@session_start();
}
chdir(dirname(__DIR__, 2));
require_once 'mainfile.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if (empty($_SESSION['user_user']) && empty($_SESSION['usersch_user']) && empty($_SESSION['admin_user'])) {
	http_response_code(403);
	echo json_encode(array('ok' => false, 'error' => 'unauthorized'));
	exit;
}

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$res_y = $db->select_query("SELECT name FROM " . TB_YEARS_CAT . " ORDER BY id DESC LIMIT 1");
$row_y = $res_y ? $db->fetch($res_y) : false;
$year_name = trim((string)($row_y['name'] ?? (date('Y') + 543)));

$res_t = $db->select_query("SELECT idtabain FROM " . TB_TKK2 . " WHERE year='" . mysql_real_escape_string($year_name) . "' ORDER BY id DESC LIMIT 1");
$row_t = $res_t ? $db->fetch($res_t) : false;
$next_id = intval($row_t['idtabain'] ?? 0) + 1;

$stamp_ts = time();
if (($_GET['mode'] ?? '') === 'area') {
	require_once 'includes/time_config.in.php';
	require_once 'modules/tkk6/holiday_helper.php';
	$hmap = mo_tkk6_get_holidays_map($db, date('Y-m-d', $stamp_ts), date('Y-m-d', strtotime('+60 days', $stamp_ts)));
	$stamp_ts = mo_time_effective_receive_timestamp($stamp_ts, $hmap);
}
$db->closedb();

$thai_months = array(
	1  => 'ม.ค.', 2  => 'ก.พ.', 3  => 'มี.ค.', 4  => 'เม.ย.',
	5  => 'พ.ค.', 6  => 'มิ.ย.', 7  => 'ก.ค.', 8  => 'ส.ค.',
	9  => 'ก.ย.', 10 => 'ต.ค.', 11 => 'พ.ย.', 12 => 'ธ.ค.'
);
$day     = intval(date('j', $stamp_ts));
$mon     = intval(date('n', $stamp_ts));
$be_year = intval(date('Y', $stamp_ts)) + 543;
$date_th = $day . ' ' . ($thai_months[$mon] ?? '') . ' ' . $be_year;
$time_th = date('H.i', $stamp_ts) . ' น.';

echo json_encode(array(
	'ok'      => true,
	'next_id' => $next_id,
	'year'    => $year_name,
	'date_th' => $date_th,
	'time_th' => $time_th,
), JSON_UNESCAPED_UNICODE);
