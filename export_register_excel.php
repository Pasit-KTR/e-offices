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

$__admin_db = function_exists('mo_admin_auth_db') ? mo_admin_auth_db() : (defined('AUTH_DB_NAME') ? AUTH_DB_NAME : DB_NAME);
$__user_db  = function_exists('mo_user_auth_db') ? mo_user_auth_db() : $__admin_db;

$isAdmin = false;
if (!empty($_SESSION['admin_user']) && !empty($_SESSION['admin_pwd'])) {
	$db->connectdb($__admin_db, DB_USERNAME, DB_PASSWORD);
	$__au = mysql_real_escape_string((string)$_SESSION['admin_user']);
	$__ap = mysql_real_escape_string((string)$_SESSION['admin_pwd']);
	$__ra = $db->select_query("SELECT id FROM " . TB_ADMIN . " WHERE username='{$__au}' AND password='{$__ap}' AND username<>'' LIMIT 1");
	$__ar = $__ra ? $db->fetch($__ra) : null;
	if ($__ar && !empty($__ar['id'])) {
		$isAdmin = true;
	} elseif (function_exists('mo_staff_is_admin_id')) {
		$db->connectdb($__user_db, DB_USERNAME, DB_PASSWORD);
		$__rs = $db->select_query("SELECT id FROM " . TB_user . " WHERE username='{$__au}' AND password='{$__ap}' AND username<>'' AND status<>'2' LIMIT 1");
		$__sr = $__rs ? $db->fetch($__rs) : null;
		if ($__sr && !empty($__sr['id']) && mo_staff_is_admin_id($__sr['id'])) {
			$isAdmin = true;
		}
	}
}

$curUser = [];
if (!empty($_SESSION['user_user']) && !empty($_SESSION['user_pwd'])) {
	$db->connectdb($__user_db, DB_USERNAME, DB_PASSWORD);
	$uEsc = mysql_real_escape_string((string)$_SESSION['user_user']);
	$pEsc = mysql_real_escape_string((string)$_SESSION['user_pwd']);
	$qU = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$uEsc}' AND password='{$pEsc}' AND username<>'' AND status<>'2' LIMIT 1");
	$curUser = ($qU ? $db->fetch($qU) : null) ?: [];
}

if (!$isAdmin && empty($curUser['id'])) {
	http_response_code(403);
	header('Content-Type: text/plain; charset=utf-8');
	echo 'กรุณาเข้าสู่ระบบก่อนดาวน์โหลดเอกสาร';
	exit();
}

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);

$uid     = intval($curUser['id'] ?? 0);
$uname   = trim((string)($curUser['category_name'] ?? ''));
$wgId    = intval($curUser['working'] ?? 0);
$uwork   = (string)($curUser['work'] ?? '');
$odgroup = (string)($curUser['odgroup'] ?? '');
$ulab    = (string)($curUser['lab'] ?? '');

$qYear = $db->select_query("SELECT name FROM " . TB_YEARS_CAT . " ORDER BY id DESC LIMIT 1");
$rYear = $qYear ? $db->fetch($qYear) : null;
$year  = (string)($rYear['name'] ?? (defined('MO_ACTIVE_YEAR') ? MO_ACTIVE_YEAR : ''));
$yearEsc = mysql_real_escape_string($year);

$type   = strtolower(trim((string)($_REQUEST['type'] ?? '')));
$scope  = strtolower(trim((string)($_REQUEST['scope'] ?? '')));
$search = trim((string)($_REQUEST['search'] ?? ''));
$searchEsc = mysql_real_escape_string($search);

$webArea = defined('WEB_AREA') ? (string)WEB_AREA : '';

if (!function_exists('mo_reg_parse_int')) {
	function mo_reg_parse_int($val): int
	{
		$s = strtr(trim((string)$val), ['๐'=>'0','๑'=>'1','๒'=>'2','๓'=>'3','๔'=>'4','๕'=>'5','๖'=>'6','๗'=>'7','๘'=>'8','๙'=>'9']);
		$s = preg_replace('/[^\d]/', '', $s);
		return ($s !== '' && $s !== null) ? (int)$s : 0;
	}
}

if (!function_exists('mo_reg_tkk4_seq_int')) {
	function mo_reg_tkk4_seq_int($idtabain, $tabain, int $fallback): int
	{
		$n = mo_reg_parse_int($idtabain);
		if ($n > 0) {
			return $n;
		}
		$t = strtr(trim((string)$tabain), ['๐'=>'0','๑'=>'1','๒'=>'2','๓'=>'3','๔'=>'4','๕'=>'5','๖'=>'6','๗'=>'7','๘'=>'8','๙'=>'9']);
		if (preg_match('/\/\D*(\d+)\s*$/', $t, $m)) {
			$n = (int)$m[1];
			if ($n > 0) return $n;
		}
		return $fallback;
	}
}

if (!function_exists('mo_reg_match_search')) {
	function mo_reg_match_search(array $fields, string $needle): bool
	{
		if ($needle === '') return true;
		foreach ($fields as $f) {
			$s = (string)$f;
			if ($s !== '' && mb_stripos($s, $needle, 0, 'UTF-8') !== false) {
				return true;
			}
		}
		return false;
	}
}

$expMode = strtolower(trim((string)($_REQUEST['mode'] ?? '')));
if (!in_array($expMode, ['', 'all', 'range', 'selected'], true)) {
	$expMode = '';
}
$expFrom = mo_reg_parse_int($_REQUEST['from'] ?? '');
$expTo   = mo_reg_parse_int($_REQUEST['to'] ?? '');
if ($expFrom > 0 && $expTo > 0 && $expFrom > $expTo) {
	$tmp = $expFrom;
	$expFrom = $expTo;
	$expTo = $tmp;
}

$selectedIds = [];
$rawIds = $_REQUEST['ids'] ?? '';
if (is_array($rawIds)) {
	foreach ($rawIds as $v) {
		$iv = (int)$v;
		if ($iv > 0) $selectedIds[$iv] = true;
	}
} elseif (is_string($rawIds) && trim($rawIds) !== '') {
	foreach (explode(',', $rawIds) as $part) {
		$iv = (int)trim($part);
		if ($iv > 0) $selectedIds[$iv] = true;
	}
}

$signRaw = $_REQUEST['sign'] ?? null;
$includeSign = ($signRaw === null || $signRaw === '') ? true : !in_array(strtolower(trim((string)$signRaw)), ['0', 'false', 'no'], true);

$useSelected = ($expMode === 'selected') || ($expMode === '' && !empty($selectedIds));
$useRange    = !$useSelected && (($expMode === 'range') || ($expMode === '' && ($expFrom > 0 || $expTo > 0)));

$buildRangeDesc = static function (string $seqWord, int $from, int $to, bool $sel, int $selCount): string {
	if ($sel) {
		return ' (ที่เลือก ' . $selCount . ' รายการ)';
	}
	if ($from > 0 && $to > 0) {
		return $from === $to ? " ({$seqWord} {$from})" : " ({$seqWord} {$from} - {$to})";
	}
	if ($from > 0) {
		return " ({$seqWord}ตั้งแต่ {$from})";
	}
	if ($to > 0) {
		return " ({$seqWord}ถึง {$to})";
	}
	return '';
};

$buildFileSuffix = static function (int $from, int $to, bool $sel): string {
	if ($sel) return '_ที่เลือก';
	if ($from > 0 && $to > 0) return $from === $to ? "_{$from}" : "_{$from}-{$to}";
	if ($from > 0) return "_ตั้งแต่{$from}";
	if ($to > 0) return "_ถึง{$to}";
	return '';
};

$deny403 = static function (string $msg): void {
	http_response_code(403);
	header('Content-Type: text/plain; charset=utf-8');
	echo $msg;
	exit();
};

if (!in_array($type, ['tkk2', 'tkk4', 'lab', 'sent', 'kamsang', 'sang', 'tkk3', 'tkk9'], true)) {
	http_response_code(400);
	header('Content-Type: text/plain; charset=utf-8');
	echo 'ประเภททะเบียนไม่ถูกต้อง';
	exit();
}

$headers     = [];
$rowsOut     = [];
$colWidths   = [];
$xlsxOptions = [];
$filename    = "register_{$year}.xlsx";
$sheetName   = "ทะเบียน {$year}";

if ($type === 'tkk2' || $type === 'tkk4') {
	if ($scope === '' || $scope === 'all') {
		$scope = 'office';
	}
	if ($scope === 'office') {
		if (!$isAdmin && function_exists('mo_role_can') && !mo_role_can($curUser, 'office_reports')) {
			$deny403('ไม่มีสิทธิ์ส่งออกรายงานระดับสำนักงาน');
		}
	} elseif ($scope === 'group') {
		if ((!$isAdmin && function_exists('mo_role_can') && !mo_role_can($curUser, 'group_reports')) || $wgId <= 0) {
			$deny403('ไม่มีสิทธิ์ส่งออกรายงานระดับกลุ่ม');
		}
	} elseif ($scope === 'person') {
		if ($uid <= 0) {
			$deny403('ไม่พบข้อมูลผู้ใช้งาน');
		}
	} else {
		$deny403('ขอบเขตข้อมูลไม่ถูกต้อง');
	}

	if ($type === 'tkk2' && $scope === 'office') {
		$q = $db->select_query("SELECT id, idtabain, tabain, topic, post_date, school FROM " . TB_TKK2 . " WHERE praphet != '0' AND year = '{$yearEsc}' ORDER BY id ASC");
		$headers   = ['เลขรับ', 'เลขหนังสือ', 'เรื่อง', 'วัน-เดือน-ปี', 'จาก', 'ถึง'];
		$colWidths = [11, 20, 44, 17, 25, 20];
		if ($includeSign) {
			$headers[]   = 'ลงชื่อผู้รับ';
			$headers[]   = 'หมายเหตุ';
			$colWidths[] = 22;
			$colWidths[] = 18;
		}
		$seq = 0;
		while ($q && ($r = $db->fetch($q))) {
			$seq++;
			$numVal = mo_reg_parse_int($r['idtabain'] ?? '') ?: $seq;
			if ($useSelected) {
				if (!isset($selectedIds[(int)$r['id']])) continue;
			} elseif ($useRange) {
				if (($expFrom > 0 && $numVal < $expFrom) || ($expTo > 0 && $numVal > $expTo)) continue;
			} elseif ($search !== '') {
				if (!mo_reg_match_search([$r['idtabain'] ?? '', $r['tabain'] ?? '', $r['topic'] ?? '', $r['school'] ?? ''], $search)) continue;
			}
			$recNo = ($r['idtabain'] !== '' && $r['idtabain'] !== null) ? (string)$r['idtabain'] : (string)$numVal;
			$dt    = !empty($r['post_date']) ? @thainumDigit(thai_date_short($r['post_date'], '', '')) : '-';
			$row   = [
				thainumDigit($recNo),
				thainumDigit((string)($r['tabain'] ?? '-')),
				thainumDigit((string)($r['topic'] ?? '')),
				$dt,
				thainumDigit((string)($r['school'] ?? '-')),
				thainumDigit($webArea),
			];
			if ($includeSign) {
				$row[] = '';
				$row[] = '';
			}
			$rowsOut[] = $row;
		}
		$rangeDesc   = $buildRangeDesc('เลขรับที่', $expFrom, $expTo, $useSelected, count($rowsOut));
		$fileSuffix  = $buildFileSuffix($expFrom, $expTo, $useSelected);
		$filename    = "ทะเบียนรับ_{$year}{$fileSuffix}.xlsx";
		$sheetName   = "ทะเบียนรับ {$year}";
		$xlsxOptions = [
			'title'        => "ทะเบียนรับหนังสือราชการ ปี {$year}{$rangeDesc}",
			'landscape'    => true,
			'printBorders' => true,
		];
	} elseif ($type === 'tkk4' && $scope === 'office') {
		$q = $db->select_query("SELECT id, idtabain, tab, tabain, ska2, full_text, full_texts, full_textu, full_texto, full_texty, topic, date, post_date, group_ska FROM " . TB_TKK4 . " WHERE praphet != '0' AND year = '{$yearEsc}' ORDER BY id ASC");
		$headers   = ['เลขส่ง', 'เลขหนังสือ', 'เรื่อง', 'วัน-เดือน-ปี', 'จาก', 'ถึง'];
		$colWidths = [11, 20, 44, 19, 22, 25];
		if ($includeSign) {
			$headers[]   = 'ลงชื่อผู้รับ';
			$headers[]   = 'หมายเหตุ';
			$colWidths[] = 22;
			$colWidths[] = 18;
		}
		$seq = 0;
		while ($q && ($r = $db->fetch($q))) {
			$seq++;
			$numVal = mo_reg_tkk4_seq_int($r['idtabain'] ?? '', $r['tabain'] ?? '', $seq);
			$dispTabain = function_exists('mo_tkk4_format_tabain') ? mo_tkk4_format_tabain($r, true) : (string)($r['tabain'] ?? '-');
			if ($useSelected) {
				if (!isset($selectedIds[(int)$r['id']])) continue;
			} elseif ($useRange) {
				if (($expFrom > 0 && $numVal < $expFrom) || ($expTo > 0 && $numVal > $expTo)) continue;
			} elseif ($search !== '') {
				if (!mo_reg_match_search([$r['idtabain'] ?? '', $dispTabain, $r['tabain'] ?? '', $r['topic'] ?? '', $r['group_ska'] ?? ''], $search)) continue;
			}
			if (!empty($r['date'])) {
				$dt = @thai_date_fullmonth(strtotime((string)$r['date']));
			} elseif (!empty($r['post_date'])) {
				$dt = @ThaiTimeConvert($r['post_date'], '', '');
			} else {
				$dt = '-';
			}
			$row = [
				$numVal,
				$dispTabain,
				(string)($r['topic'] ?? ''),
				$dt,
				$webArea,
				(string)($r['group_ska'] ?? '-'),
			];
			if ($includeSign) {
				$row[] = '';
				$row[] = '';
			}
			$rowsOut[] = $row;
		}
		$rangeDesc   = $buildRangeDesc('เลขส่งที่', $expFrom, $expTo, $useSelected, count($rowsOut));
		$fileSuffix  = $buildFileSuffix($expFrom, $expTo, $useSelected);
		$filename    = "ทะเบียนส่ง_{$year}{$fileSuffix}.xlsx";
		$sheetName   = "ทะเบียนส่ง {$year}";
		$areaTxt     = $webArea !== '' ? " {$webArea}" : '';
		$xlsxOptions = [
			'title'        => "ทะเบียนส่งหนังสือราชการ{$areaTxt} ปี {$year}{$rangeDesc}",
			'landscape'    => true,
			'printBorders' => true,
		];
	} elseif ($type === 'tkk2' && $scope === 'group') {
		$qWg = $db->select_query("SELECT category_name FROM " . TB_WORKING_CAT . " WHERE id = '{$wgId}' LIMIT 1");
		$rWg = $qWg ? $db->fetch($qWg) : null;
		$wgName = trim((string)($rWg['category_name'] ?? 'กลุ่มงานของฉัน'));

		$q = $db->select_query("SELECT id, idtabain, tabain, topic, post_date, school FROM " . TB_TKK2 . " WHERE group_ska = '{$wgId}' AND year = '{$yearEsc}' ORDER BY id ASC");
		$headers   = ['ลำดับ', 'เลขรับ', 'เลขหนังสือ', 'เรื่อง', 'วัน-เดือน-ปี', 'จาก', 'ถึง'];
		$colWidths = [9, 11, 19, 42, 16, 24, 20];
		if ($includeSign) {
			$headers[]   = 'ลงชื่อผู้รับ';
			$headers[]   = 'หมายเหตุ';
			$colWidths[] = 22;
			$colWidths[] = 18;
		}
		$seq = 0;
		while ($q && ($r = $db->fetch($q))) {
			$seq++;
			if ($useSelected) {
				if (!isset($selectedIds[(int)$r['id']])) continue;
			} elseif ($useRange) {
				if (($expFrom > 0 && $seq < $expFrom) || ($expTo > 0 && $seq > $expTo)) continue;
			} elseif ($search !== '') {
				if (!mo_reg_match_search([$r['idtabain'] ?? '', $r['tabain'] ?? '', $r['topic'] ?? '', $r['school'] ?? ''], $search)) continue;
			}
			$dt = !empty($r['post_date']) ? @thainumDigit(thai_date_short($r['post_date'], '', '')) : '-';
			$row = [
				$seq,
				thainumDigit((string)($r['idtabain'] ?? $r['id'])),
				thainumDigit((string)($r['tabain'] ?? '-')),
				thainumDigit((string)($r['topic'] ?? '')),
				$dt,
				thainumDigit((string)($r['school'] ?? '-')),
				thainumDigit($webArea),
			];
			if ($includeSign) {
				$row[] = '';
				$row[] = '';
			}
			$rowsOut[] = $row;
		}
		$rangeDesc   = $buildRangeDesc('ลำดับที่', $expFrom, $expTo, $useSelected, count($rowsOut));
		$fileSuffix  = $buildFileSuffix($expFrom, $expTo, $useSelected);
		$filename    = "ทะเบียนรับกลุ่ม_{$year}{$fileSuffix}.xlsx";
		$sheetName   = "ทะเบียนรับกลุ่ม {$year}";
		$xlsxOptions = [
			'title'        => "ทะเบียนรับหนังสือราชการของ{$wgName} ปี {$year}{$rangeDesc}",
			'landscape'    => true,
			'printBorders' => true,
		];
	} elseif ($type === 'tkk4' && $scope === 'group') {
		$qWg = $db->select_query("SELECT category_name FROM " . TB_WORKING_CAT . " WHERE id = '{$wgId}' LIMIT 1");
		$rWg = $qWg ? $db->fetch($qWg) : null;
		$wgName = trim((string)($rWg['category_name'] ?? 'กลุ่มงานของฉัน'));

		$q = $db->select_query("SELECT id, idtabain, tab, tabain, ska2, full_text, full_texts, full_textu, full_texto, full_texty, topic, post_date, posted, group_ska FROM " . TB_TKK4 . " WHERE kom = '{$wgId}' AND year = '{$yearEsc}' ORDER BY id ASC");
		$filteredRows = [];
		$postedIds = [];
		$seq = 0;
		while ($q && ($r = $db->fetch($q))) {
			$seq++;
			$dispTabain = function_exists('mo_tkk4_format_tabain') ? mo_tkk4_format_tabain($r, true) : (string)($r['tabain'] ?? '-');
			if ($useSelected) {
				if (!isset($selectedIds[(int)$r['id']])) continue;
			} elseif ($useRange) {
				if (($expFrom > 0 && $seq < $expFrom) || ($expTo > 0 && $seq > $expTo)) continue;
			} elseif ($search !== '') {
				if (!mo_reg_match_search([$r['idtabain'] ?? '', $dispTabain, $r['tabain'] ?? '', $r['topic'] ?? '', $r['group_ska'] ?? ''], $search)) continue;
			}
			$r['_seq'] = $seq;
			$r['_tabain_disp'] = $dispTabain;
			$filteredRows[] = $r;
			$pid = intval($r['posted'] ?? 0);
			if ($pid > 0) {
				$postedIds[$pid] = $pid;
			}
		}
		$uMap = [];
		if (!empty($postedIds)) {
			$idList = implode(',', array_values($postedIds));
			$qUsers = $db->select_query("SELECT id, category_name FROM " . TB_user . " WHERE id IN ({$idList})");
			while ($qUsers && ($ur = $db->fetch($qUsers))) {
				$uMap[intval($ur['id'])] = (string)($ur['category_name'] ?? '-');
			}
		}
		$headers   = ['ลำดับ', 'เลขที่หนังสือ', 'เรื่อง', 'วัน-เดือน-ปี', 'ผู้ส่ง', 'ถึง'];
		$colWidths = [9, 20, 42, 19, 22, 22];
		if ($includeSign) {
			$headers[]   = 'ลงชื่อผู้รับ';
			$headers[]   = 'หมายเหตุ';
			$colWidths[] = 22;
			$colWidths[] = 18;
		}
		foreach ($filteredRows as $r) {
			$dt = !empty($r['post_date']) ? @ThaiTimeConvert($r['post_date'], '', '') : '-';
			$sender = $uMap[intval($r['posted'] ?? 0)] ?? '-';
			$row = [
				(int)$r['_seq'],
				(string)($r['_tabain_disp'] ?? ($r['tabain'] ?? '-')),
				(string)($r['topic'] ?? ''),
				$dt,
				$sender,
				(string)($r['group_ska'] ?? '-'),
			];
			if ($includeSign) {
				$row[] = '';
				$row[] = '';
			}
			$rowsOut[] = $row;
		}
		$rangeDesc   = $buildRangeDesc('ลำดับที่', $expFrom, $expTo, $useSelected, count($rowsOut));
		$fileSuffix  = $buildFileSuffix($expFrom, $expTo, $useSelected);
		$filename    = "ทะเบียนส่งกลุ่ม_{$year}{$fileSuffix}.xlsx";
		$sheetName   = "ทะเบียนส่งกลุ่ม {$year}";
		$xlsxOptions = [
			'title'        => "ทะเบียนส่งหนังสือราชการของ{$wgName} ปี {$year}{$rangeDesc}",
			'landscape'    => true,
			'printBorders' => true,
		];
	} elseif ($type === 'tkk2' && $scope === 'person') {
		$where = "cat = '{$uid}'";
		if ($searchEsc !== '') {
			$where .= " AND (tabain LIKE '%{$searchEsc}%' OR topic LIKE '%{$searchEsc}%' OR school LIKE '%{$searchEsc}%')";
		}
		$q = $db->select_query("SELECT id, idtabain, tabain, topic, post_date, school FROM " . TB_TKK2 . " WHERE {$where} ORDER BY id ASC");
		$headers   = ['ลำดับ', 'เลขรับ', 'เลขทะเบียน', 'เรื่อง', 'วัน-เดือน-ปี', 'จาก'];
		$colWidths = [10, 12, 22, 50, 18, 28];
		$filename  = "ทะเบียนรับบุคคล_{$year}.xlsx";
		$sheetName = "ทะเบียนรับบุคคล {$year}";
		$seq = 0;
		while ($q && ($r = $db->fetch($q))) {
			$seq++;
			$dt = !empty($r['post_date']) ? @thainumDigit(thai_date_short($r['post_date'], '', '')) : '-';
			$rowsOut[] = [
				$seq,
				(string)($r['idtabain'] ?: $r['id']),
				(string)($r['tabain'] ?? '-'),
				(string)($r['topic'] ?? ''),
				$dt,
				(string)($r['school'] ?? '-'),
			];
		}
	} elseif ($type === 'tkk4' && $scope === 'person') {
		$where = "(cat = '{$uid}' OR posted = '{$uid}')";
		if ($yearEsc !== '') {
			$where .= " AND year = '{$yearEsc}'";
		}
		if ($searchEsc !== '') {
			$where .= " AND (idtabain LIKE '%{$searchEsc}%' OR tabain LIKE '%{$searchEsc}%' OR topic LIKE '%{$searchEsc}%' OR group_ska LIKE '%{$searchEsc}%')";
		}
		$q = $db->select_query("SELECT id, idtabain, tab, tabain, ska2, full_text, full_texts, full_textu, full_texto, full_texty, topic, post_date, group_ska FROM " . TB_TKK4 . " WHERE {$where} ORDER BY id ASC");
		$headers   = ['ลำดับ', 'เลขทะเบียน', 'เรื่อง', 'วันที่ส่ง', 'ถึง'];
		$colWidths = [10, 22, 50, 22, 28];
		$filename  = "ทะเบียนส่งบุคคล_{$year}.xlsx";
		$sheetName = "ทะเบียนส่งบุคคล {$year}";
		$seq = 0;
		while ($q && ($r = $db->fetch($q))) {
			$seq++;
			$dt = !empty($r['post_date']) ? @ThaiTimeConvert($r['post_date'], '', '') : '-';
			$dispTabain = function_exists('mo_tkk4_format_tabain') ? mo_tkk4_format_tabain($r, true) : (string)($r['tabain'] ?? '-');
			$rowsOut[] = [
				$seq,
				$dispTabain,
				(string)($r['topic'] ?? ''),
				$dt,
				(string)($r['group_ska'] ?? '-'),
			];
		}
	}
} elseif ($type === 'kamsang') {
	if ($scope === '' || $scope === 'all') {
		$scope = 'office';
	}
	if ($scope === 'office') {
		if (!$isAdmin && function_exists('mo_role_can') && !mo_role_can($curUser, 'office_reports')) {
			$deny403('ไม่มีสิทธิ์ส่งออกรายงานระดับสำนักงาน');
		}
		$where = "year = '{$yearEsc}'";
		if ($searchEsc !== '') {
			$where .= " AND (topic LIKE '%{$searchEsc}%' OR idtabain LIKE '%{$searchEsc}%' OR kom LIKE '%{$searchEsc}%')";
		}
		$q = $db->select_query("SELECT id, idtabain, year, topic, kom, date, date1 FROM " . TB_KAMSANG . " WHERE {$where} ORDER BY id ASC");
		$headers   = ['เลขที่คำสั่ง', 'เรื่อง', 'กลุ่มงาน', 'ทั้งนี้ตั้งแต่วันที่', 'สั่ง ณ วันที่'];
		$colWidths = [16, 48, 24, 20, 20];
		$filename  = "ทะเบียนคำสั่ง_{$year}.xlsx";
		$sheetName = "ทะเบียนคำสั่ง {$year}";
		while ($q && ($r = $db->fetch($q))) {
			$d1 = !empty($r['date']) ? @thai_date_fullmonth(strtotime((string)$r['date'])) : '-';
			$d2 = !empty($r['date1']) ? @thai_date_fullmonth(strtotime((string)$r['date1'])) : '-';
			$rowsOut[] = [
				(string)($r['idtabain'] ?? '') . '/' . (string)($r['year'] ?? ''),
				(string)($r['topic'] ?? ''),
				(string)($r['kom'] ?? '-'),
				$d1,
				$d2,
			];
		}
	} elseif ($scope === 'group') {
		if ((!$isAdmin && function_exists('mo_role_can') && !mo_role_can($curUser, 'group_reports')) || $wgId <= 0) {
			$deny403('ไม่มีสิทธิ์ส่งออกรายงานระดับกลุ่ม');
		}
		$qWg = $db->select_query("SELECT category_name FROM " . TB_WORKING_CAT . " WHERE id = '{$wgId}' LIMIT 1");
		$rWg = $qWg ? $db->fetch($qWg) : null;
		$wgNameEsc = mysql_real_escape_string((string)($rWg['category_name'] ?? ''));
		$where = "kom = '{$wgNameEsc}' AND year = '{$yearEsc}'";
		if ($searchEsc !== '') {
			$where .= " AND (topic LIKE '%{$searchEsc}%' OR idtabain LIKE '%{$searchEsc}%')";
		}
		$q = $db->select_query("SELECT id, idtabain, year, topic, date, date1 FROM " . TB_KAMSANG . " WHERE {$where} ORDER BY id ASC");
		$headers   = ['ลำดับ', 'คำสั่งที่', 'เรื่อง', 'ทั้งนี้ตั้งแต่วันที่', 'สั่ง ณ วันที่'];
		$colWidths = [10, 16, 48, 20, 20];
		$filename  = "ทะเบียนคำสั่งกลุ่ม_{$year}.xlsx";
		$sheetName = "ทะเบียนคำสั่งกลุ่ม {$year}";
		$seq = 0;
		while ($q && ($r = $db->fetch($q))) {
			$seq++;
			$d1 = !empty($r['date']) ? @thai_date_fullmonth(strtotime((string)$r['date'])) : '-';
			$d2 = !empty($r['date1']) ? @thai_date_fullmonth(strtotime((string)$r['date1'])) : '-';
			$rowsOut[] = [
				$seq,
				(string)($r['idtabain'] ?? '') . '/' . (string)($r['year'] ?? ''),
				(string)($r['topic'] ?? ''),
				$d1,
				$d2,
			];
		}
	} elseif ($scope === 'person') {
		if ($uid <= 0) {
			$deny403('ไม่พบข้อมูลผู้ใช้งาน');
		}
		$where = "cate = '{$uid}' AND year = '{$yearEsc}'";
		if ($searchEsc !== '') {
			$where .= " AND (topic LIKE '%{$searchEsc}%' OR idtabain LIKE '%{$searchEsc}%')";
		}
		$q = $db->select_query("SELECT id, idtabain, year, topic, date, date1 FROM " . TB_KAMSANG . " WHERE {$where} ORDER BY id ASC");
		$headers   = ['ลำดับ', 'คำสั่งที่', 'เรื่อง', 'ทั้งนี้ตั้งแต่วันที่', 'สั่ง ณ วันที่'];
		$colWidths = [10, 16, 48, 20, 20];
		$filename  = "ทะเบียนคำสั่งบุคคล_{$year}.xlsx";
		$sheetName = "ทะเบียนคำสั่งบุคคล {$year}";
		$seq = 0;
		while ($q && ($r = $db->fetch($q))) {
			$seq++;
			$d1 = !empty($r['date']) ? @thai_date_fullmonth(strtotime((string)$r['date'])) : '-';
			$d2 = !empty($r['date1']) ? @thai_date_fullmonth(strtotime((string)$r['date1'])) : '-';
			$rowsOut[] = [
				$seq,
				(string)($r['idtabain'] ?? '') . '/' . (string)($r['year'] ?? ''),
				(string)($r['topic'] ?? ''),
				$d1,
				$d2,
			];
		}
	} else {
		$deny403('ขอบเขตข้อมูลไม่ถูกต้อง');
	}
} elseif ($type === 'tkk3') {
	if ($scope === '' || $scope === 'all') {
		$scope = 'office';
	}
	if ($scope === 'office') {
		$where = "year = '{$yearEsc}'";
		if ($searchEsc !== '') {
			$where .= " AND topic LIKE '%{$searchEsc}%'";
		}
		$q = $db->select_query("SELECT id, topic, post_date, posted FROM " . TB_TKK3 . " WHERE {$where} ORDER BY id ASC");
		$headers   = ['เรื่อง', 'วัน-เดือน-ปี', 'ผู้ส่ง'];
		$colWidths = [56, 22, 26];
		$filename  = "ทะเบียนหนังสือภายใน_{$year}.xlsx";
		$sheetName = "ทะเบียนหนังสือภายใน {$year}";
		while ($q && ($r = $db->fetch($q))) {
			$dt = !empty($r['post_date']) ? @ThaiTimeConvert($r['post_date'], '', '') : '-';
			$rowsOut[] = [
				(string)($r['topic'] ?? ''),
				$dt,
				(string)($r['posted'] ?? '-'),
			];
		}
	} elseif ($scope === 'group') {
		if ((!$isAdmin && function_exists('mo_role_can') && !mo_role_can($curUser, 'group_reports')) || $wgId <= 0) {
			$deny403('ไม่มีสิทธิ์ส่งออกรายงานระดับกลุ่ม');
		}
		$qWg = $db->select_query("SELECT category_name FROM " . TB_WORKING_CAT . " WHERE id = '{$wgId}' LIMIT 1");
		$rWg = $qWg ? $db->fetch($qWg) : null;
		$wgNameEsc = mysql_real_escape_string((string)($rWg['category_name'] ?? ''));
		$where = "namecom = '{$wgNameEsc}'";
		if ($searchEsc !== '') {
			$where .= " AND (topic LIKE '%{$searchEsc}%' OR posted LIKE '%{$searchEsc}%')";
		}
		$q = $db->select_query("SELECT id, topic, post_date, posted FROM " . TB_TKK3 . " WHERE {$where} ORDER BY id ASC");
		$headers   = ['ลำดับ', 'เรื่อง', 'วัน-เดือน-ปี', 'ผู้ส่ง'];
		$colWidths = [10, 52, 22, 26];
		$filename  = "ทะเบียนหนังสือภายในกลุ่ม_{$year}.xlsx";
		$sheetName = "ทะเบียนหนังสือภายในกลุ่ม {$year}";
		$seq = 0;
		while ($q && ($r = $db->fetch($q))) {
			$seq++;
			$dt = !empty($r['post_date']) ? @ThaiTimeConvert($r['post_date'], '', '') : '-';
			$rowsOut[] = [
				$seq,
				(string)($r['topic'] ?? ''),
				$dt,
				(string)($r['posted'] ?? '-'),
			];
		}
	} elseif ($scope === 'person_sent') {
		if ($uid <= 0) $deny403('ไม่พบข้อมูลผู้ใช้งาน');
		$where = "cat = '{$uid}'";
		if ($searchEsc !== '') {
			$where .= " AND (topic LIKE '%{$searchEsc}%' OR year LIKE '%{$searchEsc}%')";
		}
		$q = $db->select_query("SELECT id, year, topic, post_date FROM " . TB_TKK3 . " WHERE {$where} ORDER BY id ASC");
		$headers   = ['ลำดับ', 'ปี', 'เรื่อง', 'วันที่ส่ง'];
		$colWidths = [10, 12, 54, 24];
		$filename  = "ทะเบียนส่งหนังสือเวียนบุคคล_{$year}.xlsx";
		$sheetName = "ทะเบียนส่งหนังสือเวียน {$year}";
		$seq = 0;
		while ($q && ($r = $db->fetch($q))) {
			$seq++;
			$dt = !empty($r['post_date']) ? @ThaiTimeConvert($r['post_date'], '', '2') : '-';
			$rowsOut[] = [
				$seq,
				(string)($r['year'] ?? ''),
				(string)($r['topic'] ?? ''),
				$dt,
			];
		}
	} elseif ($scope === 'person_recv') {
		if ($uid <= 0) $deny403('ไม่พบข้อมูลผู้ใช้งาน');
		$where = "c.catno = '{$uid}'";
		if ($searchEsc !== '') {
			$where .= " AND (t.topic LIKE '%{$searchEsc}%' OR t.posted LIKE '%{$searchEsc}%')";
		}
		$q = $db->select_query("SELECT t.id, t.topic, t.post_date, t.posted FROM " . TB_TKK3_COMMENT . " c INNER JOIN " . TB_TKK3 . " t ON t.id = c.tkk3_id WHERE {$where} ORDER BY c.id ASC");
		$headers   = ['ลำดับ', 'เรื่อง', 'ผู้ส่ง', 'วันที่ส่ง'];
		$colWidths = [10, 52, 24, 24];
		$filename  = "ทะเบียนรับหนังสือเวียนบุคคล_{$year}.xlsx";
		$sheetName = "ทะเบียนรับหนังสือเวียน {$year}";
		$seq = 0;
		while ($q && ($r = $db->fetch($q))) {
			$seq++;
			$dt = !empty($r['post_date']) ? @ThaiTimeConvert($r['post_date'], '', '2') : '-';
			$rowsOut[] = [
				$seq,
				(string)($r['topic'] ?? ''),
				(string)($r['posted'] ?? '-'),
				$dt,
			];
		}
	} else {
		$deny403('ขอบเขตข้อมูลไม่ถูกต้อง');
	}
} elseif ($type === 'tkk9') {
	if ($uid <= 0) $deny403('ไม่พบข้อมูลผู้ใช้งาน');
	if ($scope === 'person_sent') {
		$where = "cat = '{$uid}'";
		if ($searchEsc !== '') {
			$where .= " AND topic LIKE '%{$searchEsc}%'";
		}
		$q = $db->select_query("SELECT id, topic, post_date FROM " . TB_TKK9 . " WHERE {$where} ORDER BY id ASC");
		$headers   = ['ลำดับ', 'เรื่อง', 'วันที่ส่ง'];
		$colWidths = [10, 58, 24];
		$filename  = "ทะเบียนส่งเอกสารส่วนบุคคล_{$year}.xlsx";
		$sheetName = "ทะเบียนส่งเอกสารบุคคล {$year}";
		$seq = 0;
		while ($q && ($r = $db->fetch($q))) {
			$seq++;
			$dt = !empty($r['post_date']) ? @ThaiTimeConvert($r['post_date'], '', '2') : '-';
			$rowsOut[] = [
				$seq,
				(string)($r['topic'] ?? ''),
				$dt,
			];
		}
	} elseif ($scope === 'person_recv') {
		$where = "c.catno = '{$uid}'";
		if ($searchEsc !== '') {
			$where .= " AND (t.topic LIKE '%{$searchEsc}%' OR t.posted LIKE '%{$searchEsc}%')";
		}
		$q = $db->select_query("SELECT t.id, t.topic, t.post_date, t.posted FROM " . TB_TKK9_COMMENT . " c INNER JOIN " . TB_TKK9 . " t ON t.id = c.tkk9_id WHERE {$where} ORDER BY c.id ASC");
		$headers   = ['ลำดับ', 'เรื่อง', 'ผู้ส่ง', 'วันที่ส่ง'];
		$colWidths = [10, 52, 24, 24];
		$filename  = "ทะเบียนรับเอกสารส่วนบุคคล_{$year}.xlsx";
		$sheetName = "ทะเบียนรับเอกสารบุคคล {$year}";
		$seq = 0;
		while ($q && ($r = $db->fetch($q))) {
			$seq++;
			$dt = !empty($r['post_date']) ? @ThaiTimeConvert($r['post_date'], '', '2') : '-';
			$rowsOut[] = [
				$seq,
				(string)($r['topic'] ?? ''),
				(string)($r['posted'] ?? '-'),
				$dt,
			];
		}
	} else {
		$deny403('ขอบเขตข้อมูลไม่ถูกต้อง');
	}
} else {
	// Secret registers: lab / sent / sang
	$isFullSecret = $isAdmin || in_array($uwork, ['2', '3', '17'], true) || ($ulab === '17');
	$isOdgroup    = ($uwork === '4' || $odgroup === '4');

	if ($scope !== 'person' && $scope !== 'group' && $scope !== 'all') {
		$scope = $isFullSecret ? 'all' : ($isOdgroup ? 'group' : 'person');
	}
	if ($scope === 'all' && !$isFullSecret) {
		$scope = $isOdgroup ? 'group' : 'person';
	}
	if ($scope === 'group' && !$isOdgroup && !$isFullSecret) {
		$scope = 'person';
	}

	$scopeWhere = '';
	if ($scope === 'person') {
		$unEsc = mysql_real_escape_string($uname);
		if ($type === 'lab') {
			$scopeWhere = " AND (posted='{$uid}' OR posted='{$unEsc}') ";
		} elseif ($type === 'sang') {
			$scopeWhere = " AND (cate='{$uid}' OR posted='{$uid}' OR posted='{$unEsc}') ";
		} else {
			$scopeWhere = " AND (cat='{$uid}' OR posted='{$uid}' OR posted='{$unEsc}') ";
		}
	} elseif ($scope === 'group') {
		$ids  = ["'" . $uid . "'"];
		$vals = ["'" . $uid . "'"];
		if ($uname !== '') {
			$vals[] = "'" . mysql_real_escape_string($uname) . "'";
		}
		if ($wgId > 0) {
			$qMem = $db->select_query("SELECT id, category_name FROM " . TB_user . " WHERE working='{$wgId}'");
			while ($qMem && ($m = $db->fetch($qMem))) {
				$mid = "'" . intval($m['id']) . "'";
				$ids[]  = $mid;
				$vals[] = $mid;
				$mn = trim((string)($m['category_name'] ?? ''));
				if ($mn !== '') {
					$vals[] = "'" . mysql_real_escape_string($mn) . "'";
				}
			}
		}
		$ids  = array_unique($ids);
		$vals = array_unique($vals);
		if ($type === 'lab') {
			$scopeWhere = " AND posted IN (" . implode(',', $vals) . ") ";
		} elseif ($type === 'sang') {
			$scopeWhere = " AND (cate IN (" . implode(',', $ids) . ") OR posted IN (" . implode(',', $vals) . ")) ";
		} else {
			$scopeWhere = " AND (cat IN (" . implode(',', $ids) . ") OR posted IN (" . implode(',', $vals) . ")) ";
		}
	}

	$cond = "(tabain LIKE '%{$searchEsc}%' OR topic LIKE '%{$searchEsc}%') AND praphet != '0' AND year = '{$yearEsc}'{$scopeWhere}";
	$withSeq = ($scope === 'group' || $scope === 'person');
	$scopeSuffix = $scope === 'group' ? '_กลุ่ม' : ($scope === 'person' ? '_บุคคล' : '');

	if ($type === 'lab') {
		$q = $db->select_query("SELECT id, idtabain, tabain, topic, post_date, school FROM " . TB_LAB . " WHERE {$cond} ORDER BY id ASC");
		if ($withSeq) {
			$headers   = ['ลำดับ', 'เลขรับ', 'เลขหนังสือ', 'เรื่อง', 'วัน-เดือน-ปี', 'จาก', 'ถึง'];
			$colWidths = [10, 12, 22, 48, 18, 28, 22];
		} else {
			$headers   = ['เลขรับ', 'เลขหนังสือ', 'เรื่อง', 'วัน-เดือน-ปี', 'จาก', 'ถึง'];
			$colWidths = [12, 22, 50, 18, 28, 22];
		}
		$filename  = "ทะเบียนรับหนังสือลับ{$scopeSuffix}_{$year}.xlsx";
		$sheetName = "ทะเบียนรับหนังสือลับ {$year}";
		$seq = 0;
		while ($q && ($r = $db->fetch($q))) {
			$seq++;
			$dt = !empty($r['post_date']) ? @thainumDigit(thai_date_short($r['post_date'], '', '')) : '-';
			$row = [
				thainumDigit((string)($r['idtabain'] ?? $r['id'])),
				thainumDigit((string)($r['tabain'] ?? '-')),
				thainumDigit((string)($r['topic'] ?? '')),
				$dt,
				thainumDigit((string)($r['school'] ?? '-')),
				thainumDigit($webArea),
			];
			if ($withSeq) {
				array_unshift($row, $seq);
			}
			$rowsOut[] = $row;
		}
	} elseif ($type === 'sang') {
		$sangCond = "year = '{$yearEsc}'{$scopeWhere}";
		if ($searchEsc !== '') {
			$sangCond .= " AND (topic LIKE '%{$searchEsc}%' OR idtabain LIKE '%{$searchEsc}%')";
		}
		$q = $db->select_query("SELECT id, idtabain, year, topic, date, date1 FROM " . TB_SANG . " WHERE {$sangCond} ORDER BY id ASC");
		if ($withSeq) {
			$headers   = ['ลำดับ', 'เลขที่คำสั่ง', 'เรื่อง', 'ทั้งนี้ตั้งแต่วันที่', 'สั่ง ณ วันที่'];
			$colWidths = [10, 16, 48, 20, 20];
		} else {
			$headers   = ['เลขที่คำสั่ง', 'เรื่อง', 'ทั้งนี้ตั้งแต่วันที่', 'สั่ง ณ วันที่'];
			$colWidths = [16, 52, 20, 20];
		}
		$filename  = "ทะเบียนคำสั่งหนังสือลับ{$scopeSuffix}_{$year}.xlsx";
		$sheetName = "ทะเบียนคำสั่งลับ {$year}";
		$seq = 0;
		while ($q && ($r = $db->fetch($q))) {
			$seq++;
			$d1 = !empty($r['date']) ? @thai_date_fullmonth(strtotime((string)$r['date'])) : '-';
			$d2 = !empty($r['date1']) ? @thai_date_fullmonth(strtotime((string)$r['date1'])) : '-';
			$row = [
				(string)($r['idtabain'] ?? '') . '/' . (string)($r['year'] ?? ''),
				(string)($r['topic'] ?? ''),
				$d1,
				$d2,
			];
			if ($withSeq) {
				array_unshift($row, $seq);
			}
			$rowsOut[] = $row;
		}
	} else {
		$q = $db->select_query("SELECT id, tabain, idtabain, topic, date, post_date, kom FROM " . TB_SENT . " WHERE {$cond} ORDER BY id ASC");
		if ($withSeq) {
			$headers   = ['ลำดับ', 'เลขหนังสือ', 'เรื่อง', 'วัน-เดือน-ปี', 'จาก', 'ถึง'];
			$colWidths = [10, 22, 48, 22, 24, 28];
		} else {
			$headers   = ['เลขหนังสือ', 'เรื่อง', 'วัน-เดือน-ปี', 'จาก', 'ถึง'];
			$colWidths = [22, 50, 22, 24, 28];
		}
		$filename  = "ทะเบียนส่งหนังสือลับ{$scopeSuffix}_{$year}.xlsx";
		$sheetName = "ทะเบียนส่งหนังสือลับ {$year}";
		$seq = 0;
		while ($q && ($r = $db->fetch($q))) {
			$seq++;
			if (!empty($r['date'])) {
				$dt = @thai_date_fullmonth(strtotime((string)$r['date']));
			} elseif (!empty($r['post_date'])) {
				$dt = @ThaiTimeConvert($r['post_date'], '', '');
			} else {
				$dt = '-';
			}
			$row = [
				(string)($r['tabain'] ?? '') . (string)($r['idtabain'] ?? ''),
				(string)($r['topic'] ?? ''),
				$dt,
				$webArea,
				(string)($r['kom'] ?? '-'),
			];
			if ($withSeq) {
				array_unshift($row, $seq);
			}
			$rowsOut[] = $row;
		}
	}
}

$db->closedb();
mo_xlsx_download($filename, $sheetName, $headers, $rowsOut, $colWidths, $xlsxOptions);
