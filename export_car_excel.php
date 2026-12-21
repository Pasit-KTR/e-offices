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
