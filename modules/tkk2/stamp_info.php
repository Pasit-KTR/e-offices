<?php
// คืนข้อมูลเลขทะเบียนรับถัดไป + วันที่/เวลาปัจจุบัน (พ.ศ.) สำหรับประทับตรารับหนังสืออัตโนมัติ
if (session_status() === PHP_SESSION_NONE) {
	ini_set('session.cookie_httponly', 1);
	ini_set('session.cookie_samesite', 'Lax');
	if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ini_set('session.cookie_secure', 1);
	session_name('MO2570');
	@session_start();
}
$GLOBALS['MO_NO_DATA_REWRITE'] = true;
chdir(dirname(__DIR__, 2));
require_once 'mainfile.php';
require_once __DIR__ . '/_tkk2_helpers.php';

if (empty($_SESSION['user_user']) && empty($_SESSION['usersch_user']) && empty($_SESSION['admin_user'])) {
	mo_tkk2_json_response(array('ok' => false, 'error' => 'unauthorized'), 403);
}

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$res_y = $db->select_query("SELECT name FROM " . TB_YEARS_CAT . " ORDER BY id DESC LIMIT 1");
$row_y = $res_y ? $db->fetch($res_y) : false;
$year_name = trim((string)($row_y['name'] ?? (date('Y') + 543)));

$next_id = mo_tkk2_next_idtabain($db, $year_name, TB_TKK2);

$stamp_ts = time();
if (($_GET['mode'] ?? '') === 'area') {
	require_once 'includes/time_config.in.php';
	require_once 'modules/tkk6/holiday_helper.php';
	$hmap = mo_tkk6_get_holidays_map($db, date('Y-m-d', $stamp_ts), date('Y-m-d', strtotime('+60 days', $stamp_ts)));
	$stamp_ts = mo_time_effective_receive_timestamp($stamp_ts, $hmap);
}
$db->closedb();

$dt = mo_tkk2_format_thai_stamp_dt($stamp_ts);

mo_tkk2_json_response(array(
	'ok'      => true,
	'next_id' => $next_id,
	'year'    => $year_name,
	'date_th' => $dt['date_th'],
	'time_th' => $dt['time_th'],
), 200);
