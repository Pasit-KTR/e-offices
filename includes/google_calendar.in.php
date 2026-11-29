<?php
if (preg_match("/google_calendar\.in\.php/i", $_SERVER['PHP_SELF'] ?? '')) {
	Header("Location: ../index.php");
	die();
}

function mo_gcal_config_path() {
	return dirname(__FILE__) . '/google_calendar_config.json';
}

function mo_gcal_extract_embed_url($raw) {
	$s = trim((string)$raw);
	if ($s === '') return '';
	// หากแอดมินวางโค้ด <iframe src="..."></iframe> ทั้งก้อน ให้ดึงค่า src ออกมาอัตโนมัติ
	if (preg_match('/<iframe\b[^>]*\bsrc\s*=\s*["\']([^"\']+)["\']/i', $s, $m)) {
		$s = html_entity_decode(trim($m[1]), ENT_QUOTES, 'UTF-8');
	} else {
		$s = html_entity_decode($s, ENT_QUOTES, 'UTF-8');
	}
	// อนุญาตเฉพาะ URL ของ Google Calendar Embed เท่านั้น (ป้องกัน XSS / iframe แปลกปลอม)
	if (!preg_match('#^https://calendar\.google\.com/calendar/(?:u/\d+/)?embed\?#i', $s)) {
		return '';
	}
	return $s;
}

function mo_gcal_default_executives() {
	return array(
		array(
			'role'      => 'director',
			'title'     => 'ปฏิทินการปฏิบัติงานของ ผอ.ไพชยา พิมพ์สารี',
			'embed_url' => 'https://calendar.google.com/calendar/embed?height=720&wkst=1&ctz=Asia%2FBangkok&showPrint=0&src=Y181MTY4YjA0ZTk5ZDk1ZDYxYzk3YTQ4Y2QyYTVmZWFkYTQ1YmZkM2ZhNjMzODViMWIyZDZlYzg5MTNlMjBiMDRjQGdyb3VwLmNhbGVuZGFyLmdvb2dsZS5jb20&color=%230b8043',
			'height'    => 540,
			'enabled'   => true,
		),
		array(
			'role'      => 'deputy',
			'title'     => 'ปฏิทินการปฏิบัติงานของรองฯ บุญส่ง โซยรัมย์',
			'embed_url' => 'https://calendar.google.com/calendar/embed?height=720&wkst=1&ctz=Asia%2FBangkok&showPrint=0&src=Y19hMTlhN2MxY2E5YjA5OWM3MTE0MDcxNzQxZGY3ZGFkOGMzMmRkMTkyMjI2NWFkNTRhNTY0OTViZWM5ODA2NDY3QGdyb3VwLmNhbGVuZGFyLmdvb2dsZS5jb20&color=%23795548',
			'height'    => 540,
			'enabled'   => true,
		),
		array(
			'role'      => 'deputy',
			'title'     => 'ปฏิทินการปฏิบัติงานของรองฯ สุนันทา พร้าวตะคุ',
			'embed_url' => 'https://calendar.google.com/calendar/embed?height=720&wkst=1&ctz=Asia%2FBangkok&showPrint=0&src=Y18yMDE3ZDc3ODUwNDQwYzE1MmE5NWI4NWE5ODI1ZjhjNTdkYTRkMjM4MTZiNmYzZDg5MDIyZDljZjc3ZmUyZTY2QGdyb3VwLmNhbGVuZGFyLmdvb2dsZS5jb20&color=%238e24aa',
			'height'    => 540,
			'enabled'   => true,
		),
		array(
			'role'      => 'other',
			'title'     => 'ปฏิทินการมอบหมายบุคลากรในสังกัด',
			'embed_url' => 'https://calendar.google.com/calendar/embed?height=720&wkst=1&ctz=Asia%2FBangkok&showPrint=0&src=Y183M2I0YzljOTUxYzE4MTc4MWQzMzc2YWEyM2M1N2U5NWVlMTM0MzYwNjczYzE1N2U4MGRlNWRkOWIwNWVmNDY4QGdyb3VwLmNhbGVuZGFyLmdvb2dsZS5jb20&color=%23ef6c00',
			'height'    => 540,
			'enabled'   => true,
		),
	);
}

function mo_gcal_load_config() {
	$default = array(
		'enabled'    => false,
		'title'      => 'ปฏิทินกิจกรรมสำนักงาน',
		'embed_url'  => '',
		'height'     => 420,
		'executives' => mo_gcal_default_executives(),
	);
	$path = mo_gcal_config_path();
	if (!is_file($path)) return $default;
	$raw = @file_get_contents($path);
	$data = $raw !== false ? @json_decode($raw, true) : null;
	if (!is_array($data)) return $default;

	$url = mo_gcal_extract_embed_url(isset($data['embed_url']) ? $data['embed_url'] : '');
	$h = isset($data['height']) ? intval($data['height']) : 420;
	if ($h < 260) $h = 260;
	if ($h > 900) $h = 900;

	$execs = array();
	if (array_key_exists('executives', $data) && is_array($data['executives'])) {
		foreach ($data['executives'] as $item) {
			if (!is_array($item)) continue;
			$role = trim((string)($item['role'] ?? 'deputy'));
			if (!in_array($role, array('director', 'deputy', 'other'), true)) $role = 'deputy';
			$eurl = mo_gcal_extract_embed_url($item['embed_url'] ?? '');
			$eh   = intval($item['height'] ?? 540);
			if ($eh < 260) $eh = 260;
			if ($eh > 900) $eh = 900;
			$etitle = trim((string)($item['title'] ?? ''));
			if ($etitle === '' && $eurl === '') continue;
			$execs[] = array(
				'role'      => $role,
				'title'     => $etitle !== '' ? $etitle : ($role === 'director' ? 'ปฏิทินผู้อำนวยการ' : 'ปฏิทินรองผู้อำนวยการ'),
				'embed_url' => $eurl,
				'height'    => $eh,
				'enabled'   => !empty($item['enabled']) && $eurl !== '',
			);
		}
	} else {
		$execs = mo_gcal_default_executives();
	}

	return array(
		'enabled'    => !empty($data['enabled']) && $url !== '',
		'title'      => trim((string)($data['title'] ?? '')) !== '' ? trim((string)$data['title']) : $default['title'],
		'embed_url'  => $url,
		'height'     => $h,
		'executives' => $execs,
	);
}

/**
 * ดึงรายการ Google Calendar ของผู้บริหารที่เปิดใช้งานอยู่
 * @param string $role '' = ทั้งหมด, 'director' = ผู้อำนวยการ, 'deputy' = รองผู้อำนวยการ, 'other' = อื่นๆ
 */
function mo_gcal_get_executives($role = '') {
	$cfg = mo_gcal_load_config();
	$out = array();
	foreach ((array)($cfg['executives'] ?? array()) as $ex) {
		if (empty($ex['enabled']) || empty($ex['embed_url'])) continue;
		if ($role !== '' && ($ex['role'] ?? '') !== $role) continue;
		$out[] = $ex;
	}
	return $out;
}

function mo_gcal_save_config($enabled, $title, $raw_url, $height = 420, $executives_in = null) {
	$raw_url = trim((string)$raw_url);
	$clean_url = '';
	if ($raw_url !== '') {
		$clean_url = mo_gcal_extract_embed_url($raw_url);
		if ($clean_url === '') {
			return array(
				'ok'    => false,
				'error' => 'ลิงก์ปฏิทินหน้า Login ไม่ถูกต้อง กรุณาวาง URL หรือโค้ด <iframe> จาก Google Calendar (ต้องขึ้นต้นด้วย https://calendar.google.com/calendar/embed?...)',
			);
		}
	}
	$title = trim((string)$title);
	if ($title === '') $title = 'ปฏิทินกิจกรรมสำนักงาน';
	$h = intval($height);
	if ($h < 260) $h = 260;
	if ($h > 900) $h = 900;

	if ($executives_in === null) {
		$cur = mo_gcal_load_config();
		$execs = $cur['executives'];
	} else {
		$execs = array();
		foreach ((array)$executives_in as $idx => $item) {
			if (!is_array($item)) continue;
			$etitle = trim((string)($item['title'] ?? ''));
			$eraw   = trim((string)($item['embed_url'] ?? ''));
			if ($etitle === '' && $eraw === '') continue;
			$eurl = '';
			if ($eraw !== '') {
				$eurl = mo_gcal_extract_embed_url($eraw);
				if ($eurl === '') {
					return array(
						'ok'    => false,
						'error' => 'ลิงก์ Google Calendar ผู้บริหารรายการที่ ' . ($idx + 1) . ' ไม่ถูกต้อง (ต้องเป็นลิงก์ https://calendar.google.com/calendar/embed?...)',
					);
				}
			}
			$role = trim((string)($item['role'] ?? 'deputy'));
			if (!in_array($role, array('director', 'deputy', 'other'), true)) $role = 'deputy';
			$eh = intval($item['height'] ?? 540);
			if ($eh < 260) $eh = 260;
			if ($eh > 900) $eh = 900;
			$execs[] = array(
				'role'      => $role,
				'title'     => $etitle !== '' ? $etitle : ($role === 'director' ? 'ปฏิทินผู้อำนวยการ' : 'ปฏิทินรองผู้อำนวยการ'),
				'embed_url' => $eurl,
				'height'    => $eh,
				'enabled'   => !empty($item['enabled']) && $eurl !== '',
			);
		}
	}

	$payload = array(
		'enabled'    => (!empty($enabled) && $clean_url !== ''),
		'title'      => $title,
		'embed_url'  => $clean_url,
		'height'     => $h,
		'executives' => $execs,
		'updated_at' => time(),
	);
	$json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	if ($json === false || @file_put_contents(mo_gcal_config_path(), $json . "\n", LOCK_EX) === false) {
		return array('ok' => false, 'error' => 'ไม่สามารถบันทึกไฟล์ includes/google_calendar_config.json ได้');
	}
	return array('ok' => true, 'message' => 'บันทึกการตั้งค่า Google Calendar เรียบร้อยแล้ว');
}
