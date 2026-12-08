<?php
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Lax');
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ini_set('session.cookie_secure', 1);
session_name('MO2570');
session_start();

require_once("mainfile.php");

if (empty($_SESSION['user_user']) && empty($_SESSION['admin_user'])) {
	header('HTTP/1.1 403 Forbidden');
	echo 'กรุณาเข้าสู่ระบบก่อนส่งออกข้อมูล';
	exit();
}

$__admin_db = function_exists('mo_admin_auth_db') ? mo_admin_auth_db() : (defined('AUTH_DB_NAME') ? AUTH_DB_NAME : DB_NAME);
$__user_db  = function_exists('mo_user_auth_db') ? mo_user_auth_db() : $__admin_db;
$__is_admin = false;
if (!empty($_SESSION['admin_user']) && !empty($_SESSION['admin_pwd'])) {
	$db->connectdb($__admin_db, DB_USERNAME, DB_PASSWORD);
	$__au = mysql_real_escape_string((string)$_SESSION['admin_user']);
	$__ap = mysql_real_escape_string((string)$_SESSION['admin_pwd']);
	$__ra = $db->select_query("SELECT id FROM " . TB_ADMIN . " WHERE username='{$__au}' AND password='{$__ap}' LIMIT 1");
	$__ar = $__ra ? $db->fetch($__ra) : null;
	if ($__ar && !empty($__ar['id'])) {
		$__is_admin = true;
	} elseif (function_exists('mo_staff_is_admin_id')) {
		$db->connectdb($__user_db, DB_USERNAME, DB_PASSWORD);
		$__rs = $db->select_query("SELECT id FROM " . TB_user . " WHERE username='{$__au}' AND password='{$__ap}' AND status<>'2' LIMIT 1");
		$__sr = $__rs ? $db->fetch($__rs) : null;
		if ($__sr && !empty($__sr['id']) && mo_staff_is_admin_id($__sr['id'])) {
			$__is_admin = true;
		}
	}
}

if (!$__is_admin) {
	CheckUser($_SESSION['user_user'] ?? '', $_SESSION['user_pwd'] ?? '');
	$db->connectdb($__user_db, DB_USERNAME, DB_PASSWORD);
	$__uu = mysql_real_escape_string((string)($_SESSION['user_user'] ?? ''));
	$__ru = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$__uu}' AND status<>'2' LIMIT 1");
	$__u  = $__ru ? $db->fetch($__ru) : null;
	$__can_export = is_array($__u) && (
		(string)($__u['worktime'] ?? '') === '18'
		|| (string)($__u['la'] ?? '') === '10'
		|| (function_exists('mo_role_can') && mo_role_can($__u, 'office_reports'))
	);
	if (!$__can_export) {
		header('HTTP/1.1 403 Forbidden');
		echo 'ไม่มีสิทธิ์ส่งออกข้อมูลการปฏิบัติงาน';
		exit();
	}
}

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);

$mode        = trim((string)($_GET['mode'] ?? 'day'));
$sel_working = intval($_GET['working'] ?? 0);

$workgroups = array();
if (defined('TB_WORKING_CAT')) {
	$res_wk = $db->select_query("SELECT id, category_name FROM " . TB_WORKING_CAT . " ORDER BY " . mo_workgroup_order_sql());
	if ($res_wk) {
		while ($w = $db->fetch($res_wk)) {
			$workgroups[intval($w['id'])] = trim((string)$w['category_name']);
		}
	}
}
$wg_join = defined('TB_WORKING_CAT') ? ("LEFT JOIN " . TB_WORKING_CAT . " w ON w.id = u.working ") : '';
$wg_ord  = defined('TB_WORKING_CAT') ? ("(CASE WHEN w.id IS NULL THEN 1 ELSE 0 END) ASC, " . mo_workgroup_order_sql('w') . ", ") : '';

$csv_safe = function ($v) {
	$s = trim((string)$v);
	if ($s !== '' && in_array($s[0], array('=', '+', '-', '@'), true)) {
		$s = "'" . $s;
	}
	return $s;
};

if ($mode === 'month') {
	$ym = trim((string)($_GET['ym'] ?? date('Y-m')));
	if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $ym)) $ym = date('Y-m');
	$ym_esc = mysql_real_escape_string($ym);
	$where_wg = $sel_working > 0 ? " AND u.working='{$sel_working}'" : '';

	$filename = "attendance_{$ym}" . ($sel_working > 0 ? "_wg{$sel_working}" : '') . ".csv";
	header('Content-Type: text/csv; charset=UTF-8');
	header('Content-Disposition: attachment; filename="' . $filename . '"');
	header('Cache-Control: no-store, no-cache, must-revalidate');

	$out = fopen('php://output', 'w');
	fwrite($out, "\xEF\xBB\xBF");
	fputcsv($out, array('วันที่', 'ชื่อ-สกุล', 'ตำแหน่ง', 'กลุ่มงาน', 'สถานะ', 'เวลาเข้างาน', 'เวลาเลิกงาน', 'พิกัดเข้า', 'พิกัดออก', 'หมายเหตุ / งาน WFH'));

	$res = $db->select_query(
		"SELECT c.*, u.category_name AS full_name, u.posit, u.working "
		. "FROM " . TB_CALENDARSWORK . " c "
		. "LEFT JOIN " . TB_user . " u ON u.id = c.person "
		. $wg_join
		. "WHERE TRIM(c.date_event) LIKE '{$ym_esc}-%'{$where_wg} "
		. "ORDER BY TRIM(c.date_event) ASC, {$wg_ord}u.working ASC, " . mo_user_order_sql('u')
	);
	if ($res) {
		while ($r = $db->fetch($res)) {
			$wg_n = isset($workgroups[intval($r['working'] ?? 0)]) ? $workgroups[intval($r['working'] ?? 0)] : '';
			$wd   = trim((string)($r['work_detail'] ?? ''));
			if ($wd === 'ปฏิบัติงานในสำนักงาน') $wd = '';
			fputcsv($out, array(
				$csv_safe($r['date_event'] ?? ''),
				$csv_safe($r['full_name'] ?? ''),
				$csv_safe($r['posit'] ?? ''),
				$csv_safe($wg_n),
				$csv_safe($r['p_work'] ?? ''),
				$csv_safe($r['timeout'] ?? ''),
				$csv_safe($r['timeout2'] ?? ''),
				$csv_safe($r['gps_in'] ?? ''),
				$csv_safe($r['gps_out'] ?? ''),
				$csv_safe($wd),
			));
		}
	}
	fclose($out);
	exit();
}

// โหมดรายวัน (รวมบุคลากรทั้งหมดในกลุ่ม/สำนักงาน พร้อมคนที่ยังไม่ลงเวลา)
$sel_date = trim((string)($_GET['date'] ?? date('Y-m-d')));
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/', $sel_date)) {
	$sel_date = date('Y-m-d');
}
$date_esc = mysql_real_escape_string($sel_date);

$where_u = "u.level > 1 AND u.status = '1'";
if ($sel_working > 0) $where_u .= " AND u.working='{$sel_working}'";

$users = array();
$res_u = $db->select_query("SELECT u.id, u.category_name, u.posit, u.working FROM " . TB_user . " u {$wg_join}WHERE {$where_u} ORDER BY {$wg_ord}u.working ASC, " . mo_user_order_sql('u'));
if ($res_u) {
	while ($u = $db->fetch($res_u)) $users[intval($u['id'])] = $u;
}

$att_map = array();
$res_c = $db->select_query("SELECT * FROM " . TB_CALENDARSWORK . " WHERE TRIM(date_event)='{$date_esc}' ORDER BY id DESC");
if ($res_c) {
	while ($c = $db->fetch($res_c)) {
		$pid = intval($c['person'] ?? 0);
		if ($pid > 0 && !isset($att_map[$pid])) $att_map[$pid] = $c;
	}
}

$filename = "attendance_{$sel_date}" . ($sel_working > 0 ? "_wg{$sel_working}" : '') . ".csv";
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-store, no-cache, must-revalidate');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");
fputcsv($out, array('ลำดับ', 'วันที่', 'ชื่อ-สกุล', 'ตำแหน่ง', 'กลุ่มงาน', 'สถานะ', 'เวลาเข้างาน', 'เวลาเลิกงาน', 'พิกัดเข้า', 'พิกัดออก', 'หมายเหตุ / งาน WFH'));

$i = 1;
foreach ($users as $uid => $u) {
	$c    = isset($att_map[$uid]) ? $att_map[$uid] : null;
	$pw   = $c ? trim((string)($c['p_work'] ?? '')) : '';
	$wg_n = isset($workgroups[intval($u['working'] ?? 0)]) ? $workgroups[intval($u['working'] ?? 0)] : '';
	$wd   = $c ? trim((string)($c['work_detail'] ?? '')) : '';
	if ($wd === 'ปฏิบัติงานในสำนักงาน') $wd = '';
	fputcsv($out, array(
		$i++,
		$sel_date,
		$csv_safe($u['category_name'] ?? ''),
		$csv_safe($u['posit'] ?? ''),
		$csv_safe($wg_n),
		$csv_safe($pw !== '' ? $pw : 'ยังไม่ลงเวลา'),
		$csv_safe($c ? ($c['timeout'] ?? '') : ''),
		$csv_safe($c ? ($c['timeout2'] ?? '') : ''),
		$csv_safe($c ? ($c['gps_in'] ?? '') : ''),
		$csv_safe($c ? ($c['gps_out'] ?? '') : ''),
		$csv_safe($wd),
	));
}
fclose($out);
exit();
