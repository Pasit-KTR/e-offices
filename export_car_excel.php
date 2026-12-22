<?php
require_once __DIR__ . '/includes/session.in.php';
mo_session_start();

require_once("mainfile.php");
require_once("includes/xlsx_writer.in.php");

if (empty($_SESSION['user_user']) && empty($_SESSION['admin_user'])) {
	http_response_code(403);
	header('Content-Type: text/plain; charset=utf-8');
	echo 'กรุณาเข้าสู่ระบบก่อนดาวน์โหลดเอกสาร';
	exit();
}

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$th_m_short = array(1=>'ม.ค.',2=>'ก.พ.',3=>'มี.ค.',4=>'เม.ย.',5=>'พ.ค.',6=>'มิ.ย.',7=>'ก.ค.',8=>'ส.ค.',9=>'ก.ย.',10=>'ต.ค.',11=>'พ.ย.',12=>'ธ.ค.');

if (trim((string)($_GET['mode'] ?? '')) === 'all') {
	$res_y = $db->select_query("SELECT name FROM `" . TB_YEARS_CAT . "` ORDER BY id DESC LIMIT 1");
	$arr_y = $res_y ? $db->fetch($res_y) : array();
	$cur_year = trim((string)($arr_y['name'] ?? ''));
	$all_where = ($cur_year !== '') ? ("year='" . mysql_real_escape_string($cur_year) . "'") : '1=1';

	$q_all = $db->select_query(
		"SELECT id, topic, na, date1, time1, date2, time2, tabain, driver, name, comment1 "
		. "FROM `" . TB_CAR . "` WHERE {$all_where} ORDER BY id DESC"
	);
	$fmt_d = function($d) use ($th_m_short) {
		$d = trim((string)$d);
		$ts = ($d !== '' && $d !== '0000-00-00') ? strtotime($d) : false;
		if (!$ts) return '-';
		return intval(date('j', $ts)) . ' ' . $th_m_short[intval(date('n', $ts))] . ' ' . (intval(date('Y', $ts)) + 543);
	};
	$fmt_st = function($raw) {
		$s = trim((string)$raw);
		if ($s === 'อนุญาต') return 'อนุญาตแล้ว';
		if ($s === 'ไม่อนุญาต') return 'ไม่อนุญาต';
		if ($s === 'ยกเลิก' || $s === 'ยกเลิกการอนุญาต') return 'ยกเลิกแล้ว';
		if ($s === 'ส่งคืน') return 'ส่งคืนแก้ไข';
		if ($s === '5' || $s === 'B') return 'เสนอ ผอ.กลุ่ม';
		if ($s === '7') return 'เสนอ รอง ผอ.เขต';
		if ($s === '9') return 'เสนอ ผอ.เขต';
		return 'รอดำเนินการ';
	};
	$headers   = array('ลำดับ', 'วันที่ใช้รถ', 'เวลา', 'ทะเบียนรถ', 'พนักงานขับรถ', 'เรื่อง / สถานที่', 'ผู้จองรถ', 'สถานะ');
	$colWidths = array(8, 22, 15, 20, 22, 42, 22, 18);
	$rowsOut   = array();
	$seq = 0;
	while ($q_all && ($r = $db->fetch($q_all))) {
		$seq++;
		$d1 = trim((string)($r['date1'] ?? ''));
		$d2 = trim((string)($r['date2'] ?? ''));
		$d_lbl = ($d1 !== '' && $d2 !== '' && $d1 !== $d2) ? ($fmt_d($d1) . ' - ' . $fmt_d($d2)) : $fmt_d($d1 !== '' ? $d1 : $d2);
		$t_str = trim((string)($r['time1'] ?? ''));
		if (trim((string)($r['time2'] ?? '')) !== '') $t_str .= '-' . trim((string)$r['time2']);
		$topic = trim((string)($r['topic'] ?? ''));
		$na    = trim((string)($r['na'] ?? ''));
		$desc  = $topic !== '' ? $topic : '-';
		if ($na !== '') $desc .= ' (ณ ' . $na . ')';
		$rowsOut[] = array(
			$seq,
			$d_lbl,
			$t_str !== '' ? $t_str : '-',
			trim((string)($r['tabain'] ?? '-')) ?: '-',
			trim((string)($r['driver'] ?? '-')) ?: '-',
			$desc,
			trim((string)($r['name'] ?? '-')) ?: '-',
			$fmt_st($r['comment1'] ?? ''),
		);
	}
	$db->closedb();
	$year_lbl = $cur_year !== '' ? $cur_year : (defined('MO_ACTIVE_YEAR') ? MO_ACTIVE_YEAR : (intval(date('Y')) + 543));
	mo_xlsx_download("รายการจองรถยนต์ทั้งหมด_{$year_lbl}.xlsx", "รายการจองรถยนต์ทั้งหมด", $headers, $rowsOut, $colWidths, array());
	exit();
}

$f_date = trim((string)($_GET['date'] ?? ''));
if ($f_date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $f_date)) {
	$f_date = '';
}
$f_q = trim((string)($_GET['q'] ?? ''));

$where_parts = array('1=1');
if ($f_date !== '') {
	$d_esc = mysql_real_escape_string($f_date);
	$where_parts[] = "date_event='{$d_esc}'";
}
if ($f_q !== '') {
	$q_esc = mysql_real_escape_string($f_q);
	$where_parts[] = "(tabain LIKE '%{$q_esc}%' OR work LIKE '%{$q_esc}%' OR detail LIKE '%{$q_esc}%' OR subject LIKE '%{$q_esc}%' OR person LIKE '%{$q_esc}%')";
}
$where_sql = implode(' AND ', $where_parts);

$q = $db->select_query(
	"SELECT date_event, timeout, tabain, subject, detail, person, work "
	. "FROM `" . TB_CALENDARCAR . "` "
	. "WHERE {$where_sql} "
	. "ORDER BY date_event DESC, timeout ASC, id DESC"
);

$th_m_short = array(1=>'ม.ค.',2=>'ก.พ.',3=>'มี.ค.',4=>'เม.ย.',5=>'พ.ค.',6=>'มิ.ย.',7=>'ก.ค.',8=>'ส.ค.',9=>'ก.ย.',10=>'ต.ค.',11=>'พ.ย.',12=>'ธ.ค.');
$headers   = array('ลำดับ', 'วัน เดือน ปี', 'เวลา', 'เลขทะเบียนรถ', 'พนักงานขับรถ', 'สถานที่ / รายละเอียด', 'ผู้จองรถ');
$colWidths = array(8, 18, 15, 22, 22, 42, 22);
$rowsOut   = array();
$seq = 0;

while ($q && ($ev = $db->fetch($q))) {
	$seq++;
	$ts = strtotime(trim((string)($ev['date_event'] ?? '')));
	$d_lbl = $ts ? (intval(date('j', $ts)) . ' ' . $th_m_short[intval(date('n', $ts))] . ' ' . (intval(date('Y', $ts)) + 543)) : trim((string)($ev['date_event'] ?? '-'));
	$det = trim(strip_tags((string)($ev['detail'] ?? '')));
	$sub = trim(strip_tags((string)($ev['subject'] ?? '')));
	$desc = ($det !== '' ? $det : ($sub !== '' ? $sub : '-'));
	if ($sub !== '' && $det !== '' && $sub !== $det) {
		$desc .= ' (' . $sub . ')';
	}
	$rowsOut[] = array(
		$seq,
		$d_lbl,
		trim((string)($ev['timeout'] ?? '-')),
		trim((string)($ev['tabain'] ?? '-')),
		trim((string)($ev['work'] ?? '-')),
		$desc,
		trim((string)($ev['person'] ?? '-')),
	);
}

$db->closedb();
$year_lbl = defined('MO_ACTIVE_YEAR') ? MO_ACTIVE_YEAR : (intval(date('Y')) + 543);
$filename = "ตารางการใช้รถยนต์ส่วนกลาง_{$year_lbl}.xlsx";
$sheetName = "การใช้รถยนต์ส่วนกลาง";
mo_xlsx_download($filename, $sheetName, $headers, $rowsOut, $colWidths, array());
