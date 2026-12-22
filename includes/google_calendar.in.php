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

/**
 * แปลงค่าพารามิเตอร์ src จาก Google Calendar Embed URL เป็น Calendar ID (อีเมล)
 */
function mo_gcal_decode_calendar_src($raw_src) {
	$src = trim((string)$raw_src);
	if ($src === '') return '';
	if (strpos($src, '@') !== false) return $src;

	// รองรับ base64 (รวมถึง URL-safe base64 ที่ไม่มี padding '=')
	$b64 = strtr($src, '-_', '+/');
	$pad = strlen($b64) % 4;
	if ($pad > 0) $b64 .= str_repeat('=', 4 - $pad);
	$dec = @base64_decode($b64, true);
	if (is_string($dec) && strpos($dec, '@') !== false) {
		return trim($dec);
	}
	return '';
}

/**
 * ถอดรหัส Calendar ID ตัวแรกจากพารามิเตอร์ src= ใน Google Calendar Embed URL
 */
function mo_gcal_extract_calendar_id($embed_url) {
	$all = mo_gcal_extract_all_calendar_ids($embed_url);
	return !empty($all) ? $all[0] : '';
}

/**
 * ดึง Calendar ID ทั้งหมดที่ฝังอยู่ใน Google Calendar Embed URL (รองรับหลาย src= ในลิงก์เดียว)
 */
function mo_gcal_extract_all_calendar_ids($embed_url) {
	$url = trim((string)$embed_url);
	if ($url === '') return array();
	$parts = @parse_url($url);
	if (empty($parts['query'])) return array();

	$ids = array();
	if (preg_match_all('/(?:^|&)src=([^&]+)/i', (string)$parts['query'], $matches)) {
		foreach ($matches[1] as $raw) {
			$cid = mo_gcal_decode_calendar_src(urldecode((string)$raw));
			if ($cid !== '' && !in_array($cid, $ids, true)) {
				$ids[] = $cid;
			}
		}
	}
	return $ids;
}

/**
 * อ่านชื่อปฏิทินจากแคช .ics ในเครื่อง (ไม่ยิงเครือข่ายตอนโหลดหน้า)
 */
function mo_gcal_cached_ics_name($calendar_id) {
	$cid = trim((string)$calendar_id);
	if ($cid === '' || strpos($cid, '@') === false) return '';
	$cache_file = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'mo_gcal_' . md5($cid) . '.ics';
	if (!is_file($cache_file)) return '';
	$raw = @file_get_contents($cache_file);
	if (!is_string($raw) || $raw === '') return '';
	$meta = mo_gcal_parse_ics_meta($raw);
	return $meta['name'];
}

/**
 * รวมรายการ Calendar ID ที่ใส่ไว้ในปฏิทินหน้า Login พร้อมระบุอันที่เป็นปฏิทินวันหยุดอัตโนมัติ
 * @return array<int, array{id:string, label:string, is_holiday_candidate:bool, is_exec:bool}>
 */
function mo_gcal_login_holiday_candidates() {
	$cfg = mo_gcal_load_config();
	$login_cids = mo_gcal_extract_all_calendar_ids($cfg['embed_url'] ?? '');
	if (empty($login_cids)) return array();

	$exec_titles = array();
	foreach ((array)($cfg['executives'] ?? array()) as $ex) {
		foreach (mo_gcal_extract_all_calendar_ids($ex['embed_url'] ?? '') as $ecid) {
			if (!isset($exec_titles[$ecid]) && !empty($ex['title'])) {
				$exec_titles[$ecid] = (string)$ex['title'];
			}
		}
	}

	$items = array();
	foreach ($login_cids as $idx => $cid) {
		$is_exec = isset($exec_titles[$cid]);
		$cached_name = mo_gcal_cached_ics_name($cid);
		$looks_holiday = ($cached_name !== '' && preg_match('/(?:วันหยุด|holiday)/iu', $cached_name))
			|| (stripos($cid, 'holiday') !== false);
		if ($cached_name !== '') {
			$label = $cached_name;
		} elseif ($is_exec) {
			$label = $exec_titles[$cid];
		} else {
			$label = 'ปฏิทินเพิ่มเติมในหน้า Login #' . ($idx + 1);
		}
		$items[] = array(
			'id'                   => $cid,
			'label'                => $label,
			'is_holiday_candidate' => ($looks_holiday || !$is_exec),
			'is_exec'              => $is_exec,
			'looks_holiday'        => $looks_holiday,
		);
	}

	usort($items, function ($a, $b) {
		$sa = ($a['looks_holiday'] ? 2 : 0) + (!$a['is_exec'] ? 1 : 0);
		$sb = ($b['looks_holiday'] ? 2 : 0) + (!$b['is_exec'] ? 1 : 0);
		return $sb <=> $sa;
	});
	return $items;
}

/**
 * ดึงไฟล์ Public iCal (.ics) ของ Google Calendar พร้อม Cache 10 นาที
 */
function mo_gcal_fetch_ics($calendar_id, $force_refresh = false, $ttl = 600) {
	$cid = trim((string)$calendar_id);
	if ($cid === '' || strpos($cid, '@') === false) return '';

	$cache_file = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'mo_gcal_' . md5($cid) . '.ics';
	if (!$force_refresh && is_file($cache_file) && (time() - @filemtime($cache_file)) < $ttl) {
		$cached = @file_get_contents($cache_file);
		if (is_string($cached) && strpos($cached, 'BEGIN:VCALENDAR') !== false) {
			return $cached;
		}
	}

	$ics_url = 'https://calendar.google.com/calendar/ical/' . rawurlencode($cid) . '/public/basic.ics';
	$body = '';
	if (function_exists('curl_init')) {
		$ch = curl_init($ics_url);
		curl_setopt_array($ch, array(
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_FOLLOWLOCATION => true,
			CURLOPT_CONNECTTIMEOUT => 5,
			CURLOPT_TIMEOUT        => 8,
			CURLOPT_USERAGENT      => 'E-Office-Calendar/1.0',
		));
		$res = @curl_exec($ch);
		$code = intval(@curl_getinfo($ch, CURLINFO_HTTP_CODE));
		curl_close($ch);
		if (is_string($res) && $code >= 200 && $code < 300) {
			$body = $res;
		}
	} elseif (ini_get('allow_url_fopen')) {
		$ctx = stream_context_create(array('http' => array('timeout' => 8, 'user_agent' => 'E-Office-Calendar/1.0')));
		$res = @file_get_contents($ics_url, false, $ctx);
		if (is_string($res)) $body = $res;
	}

	if ($body !== '' && strpos($body, 'BEGIN:VCALENDAR') !== false) {
		@file_put_contents($cache_file, $body, LOCK_EX);
		return $body;
	}

	// หากดึงใหม่ไม่สำเร็จ ให้ใช้ไฟล์แคชเดิม (ถ้ามี)
	if (is_file($cache_file)) {
		$stale = @file_get_contents($cache_file);
		if (is_string($stale) && strpos($stale, 'BEGIN:VCALENDAR') !== false) {
			return $stale;
		}
	}
	return '';
}

function mo_gcal_unescape_ics($s) {
	$s = str_replace(array('\\n', '\\N'), "\n", (string)$s);
	$s = str_replace(array('\\,', '\\;', '\\\\'), array(',', ';', '\\'), $s);
	return trim($s);
}

function mo_gcal_parse_dt($raw_val, $params_str, DateTimeZone $bkk_tz) {
	$val = trim((string)$raw_val);
	if ($val === '') return null;
	$is_all_day = (stripos($params_str, 'VALUE=DATE') !== false && stripos($params_str, 'VALUE=DATE-TIME') === false)
		|| preg_match('/^\d{8}$/', $val);

	if ($is_all_day && preg_match('/^(\d{4})(\d{2})(\d{2})/', $val, $m)) {
		$dt = DateTime::createFromFormat('!Y-m-d', "{$m[1]}-{$m[2]}-{$m[3]}", $bkk_tz);
		return $dt ? array('dt' => $dt, 'all_day' => true) : null;
	}

	if (preg_match('/^(\d{4})(\d{2})(\d{2})T(\d{2})(\d{2})(\d{2})(Z?)$/', $val, $m)) {
		$tz = $bkk_tz;
		if ($m[7] === 'Z') {
			$tz = new DateTimeZone('UTC');
		} elseif (preg_match('/TZID=([^;:]+)/i', $params_str, $tm)) {
			try {
				$tz = new DateTimeZone(trim($tm[1], "\"' "));
			} catch (Exception $e) {
				$tz = $bkk_tz;
			}
		}
		$dt = DateTime::createFromFormat('!Y-m-d H:i:s', "{$m[1]}-{$m[2]}-{$m[3]} {$m[4]}:{$m[5]}:{$m[6]}", $tz);
		if (!$dt) return null;
		$dt->setTimezone($bkk_tz);
		return array('dt' => $dt, 'all_day' => false);
	}
	return null;
}

function mo_gcal_thai_date_short($ymd) {
	static $months = array(1=>'ม.ค.',2=>'ก.พ.',3=>'มี.ค.',4=>'เม.ย.',5=>'พ.ค.',6=>'มิ.ย.',7=>'ก.ค.',8=>'ส.ค.',9=>'ก.ย.',10=>'ต.ค.',11=>'พ.ย.',12=>'ธ.ค.');
	$ts = @strtotime($ymd);
	if (!$ts) return $ymd;
	return intval(date('j', $ts)) . ' ' . $months[intval(date('n', $ts))] . ' ' . (intval(date('Y', $ts)) + 543);
}

function mo_gcal_parse_ics_meta($ics_text) {
	$name = '';
	$desc = '';
	if (!is_string($ics_text) || $ics_text === '') {
		return array('name' => '', 'description' => '');
	}
	$unfolded = preg_replace("/\r\n[ \t]|\n[ \t]/", '', $ics_text);
	if (preg_match('/^X-WR-CALNAME(?:;[^:]*)?:([^\r\n]+)/mi', $unfolded, $m)) {
		$name = mo_gcal_unescape_ics($m[1]);
	}
	if (preg_match('/^X-WR-CALDESC(?:;[^:]*)?:([^\r\n]+)/mi', $unfolded, $m)) {
		$desc = mo_gcal_unescape_ics($m[1]);
	}
	return array('name' => $name, 'description' => $desc);
}

/**
 * แปลงไฟล์ .ics เป็นโครงสร้าง VEVENT ดิบ (ใช้ร่วมกันทั้งปฏิทินผู้บริหารและดึงวันหยุดราชการ)
 */
function mo_gcal_parse_ics_raw_events($ics_text) {
	if (!is_string($ics_text) || $ics_text === '') return array();
	$bkk_tz = new DateTimeZone('Asia/Bangkok');

	// Unfold RFC 5545 folded lines
	$unfolded = preg_replace("/\r\n[ \t]|\n[ \t]/", '', $ics_text);
	$blocks = explode('BEGIN:VEVENT', $unfolded);
	array_shift($blocks);

	$raw_events = array();
	foreach ($blocks as $blk) {
		$end_pos = strpos($blk, 'END:VEVENT');
		if ($end_pos !== false) $blk = substr($blk, 0, $end_pos);
		$lines = preg_split("/\r\n|\n|\r/", $blk);

		$dtstart = null;
		$dtend = null;
		$summary = '';
		$location = '';
		$description = '';
		$status = '';
		$rrule = '';

		foreach ($lines as $line) {
			if ($line === '' || strpos($line, ':') === false) continue;
			list($left, $val) = explode(':', $line, 2);
			$semi = strpos($left, ';');
			$prop = strtoupper($semi !== false ? substr($left, 0, $semi) : $left);
			$params = $semi !== false ? substr($left, $semi + 1) : '';

			if ($prop === 'DTSTART') {
				$dtstart = mo_gcal_parse_dt($val, $params, $bkk_tz);
			} elseif ($prop === 'DTEND') {
				$dtend = mo_gcal_parse_dt($val, $params, $bkk_tz);
			} elseif ($prop === 'SUMMARY') {
				$summary = mo_gcal_unescape_ics($val);
			} elseif ($prop === 'LOCATION') {
				$location = mo_gcal_unescape_ics($val);
			} elseif ($prop === 'DESCRIPTION') {
				$description = mo_gcal_unescape_ics($val);
			} elseif ($prop === 'STATUS') {
				$status = strtoupper(trim($val));
			} elseif ($prop === 'RRULE') {
				$rrule = strtoupper(trim($val));
			}
		}

		if ($status === 'CANCELLED' || !$dtstart) continue;

		$start_dt = $dtstart['dt'];
		$is_all_day = $dtstart['all_day'];
		$start_ymd = $start_dt->format('Y-m-d');

		if ($dtend) {
			$end_dt = clone $dtend['dt'];
			if ($is_all_day) {
				$end_dt->modify('-1 day');
				if ($end_dt < $start_dt) $end_dt = clone $start_dt;
			}
			$end_ymd = $end_dt->format('Y-m-d');
		} else {
			$end_dt = clone $start_dt;
			$end_ymd = $start_ymd;
		}

		$raw_events[] = array(
			'start_dt'    => $start_dt,
			'end_dt'      => $end_dt,
			'start_ymd'   => $start_ymd,
			'end_ymd'     => $end_ymd,
			'dtend_raw'   => $dtend,
			'is_all_day'  => $is_all_day,
			'summary'     => $summary,
			'location'    => $location,
			'description' => $description,
			'rrule'       => $rrule,
		);
	}
	return $raw_events;
}

/**
 * แปลงไฟล์ .ics เป็นรายการกิจกรรมเฉพาะเดือนที่ระบุ (เรียงตามวันและเวลา)
 */
function mo_gcal_parse_ics_month_events($ics_text, $year, $month) {
	$raw_events = mo_gcal_parse_ics_raw_events($ics_text);
	if (empty($raw_events)) return array();

	$yr = intval($year);
	$mo = intval($month);
	$month_start = sprintf('%04d-%02d-01', $yr, $mo);
	$month_end   = date('Y-m-t', strtotime($month_start));

	$events = array();
	foreach ($raw_events as $ev) {
		$start_ymd = $ev['start_ymd'];
		$end_ymd   = $ev['end_ymd'];

		// เฉพาะกิจกรรมที่คาบเกี่ยวกับเดือนปัจจุบัน
		if ($end_ymd < $month_start || $start_ymd > $month_end) continue;

		$date_label = ($start_ymd === $end_ymd)
			? mo_gcal_thai_date_short($start_ymd)
			: (mo_gcal_thai_date_short($start_ymd) . ' – ' . mo_gcal_thai_date_short($end_ymd));

		if ($ev['is_all_day']) {
			$time_label = 'ตลอดวัน';
		} else {
			$t1 = $ev['start_dt']->format('H:i');
			$t2 = $ev['dtend_raw'] ? $ev['dtend_raw']['dt']->format('H:i') : '';
			$time_label = ($t2 !== '' && $t2 !== $t1) ? ($t1 . ' – ' . $t2 . ' น.') : ($t1 . ' น.');
		}

		$events[] = array(
			'date_ymd'    => $start_ymd,
			'start_ts'    => $ev['start_dt']->getTimestamp(),
			'date_label'  => $date_label,
			'time_label'  => $time_label,
			'summary'     => $ev['summary'] !== '' ? $ev['summary'] : '(ไม่มีชื่อเรื่อง)',
			'location'    => $ev['location'],
			'description' => $ev['description'],
		);
	}

	usort($events, function ($a, $b) {
		if ($a['date_ymd'] !== $b['date_ymd']) return strcmp($a['date_ymd'], $b['date_ymd']);
		return $a['start_ts'] <=> $b['start_ts'];
	});
	return $events;
}

/**
 * แปลงไฟล์ .ics เป็นรายการวันหยุดรายวัน (ขยายกิจกรรมหลายวัน + รองรับ RRULE:FREQ=YEARLY)
 * @return array<int, array{holiday_date:string, title:string, yearla:string}>
 */
function mo_gcal_parse_ics_holidays($ics_text, $filter_year_be = '') {
	$raw_events = mo_gcal_parse_ics_raw_events($ics_text);
	if (empty($raw_events)) return array();

	$fy = trim((string)$filter_year_be);
	$by_date = array();
	$bkk_tz = new DateTimeZone('Asia/Bangkok');

	$add_span = function ($start_ymd, $end_ymd, $title) use (&$by_date, $fy) {
		$t = trim((string)$title);
		if ($t === '') return;
		try {
			$cur = new DateTime($start_ymd);
			$end = new DateTime($end_ymd);
		} catch (Exception $e) {
			return;
		}
		if ($end < $cur) $end = clone $cur;
		$days = (int)$cur->diff($end)->days;
		if ($days > 60) $days = 60; // ป้องกันรายการผิดปกติ

		for ($i = 0; $i <= $days; $i++) {
			$ymd = $cur->format('Y-m-d');
			$be  = (string)(intval($cur->format('Y')) + 543);
			if ($fy === '' || $fy === 'all' || $be === $fy) {
				if (!isset($by_date[$ymd])) {
					$by_date[$ymd] = array(
						'holiday_date' => $ymd,
						'title'        => $t,
						'yearla'       => $be,
					);
				} elseif (strpos($by_date[$ymd]['title'], $t) === false) {
					$by_date[$ymd]['title'] .= ' / ' . $t;
				}
			}
			$cur->modify('+1 day');
		}
	};

	$cur_ce = intval(date('Y'));
	$target_ces = ($fy !== '' && $fy !== 'all' && ctype_digit($fy))
		? array(intval($fy) - 543)
		: array($cur_ce - 1, $cur_ce, $cur_ce + 1);

	foreach ($raw_events as $ev) {
		$title = trim((string)$ev['summary']);
		if ($title === '') continue;

		if ($ev['rrule'] !== '' && strpos($ev['rrule'], 'FREQ=YEARLY') !== false) {
			$start_ce = intval($ev['start_dt']->format('Y'));
			$span_days = (int)$ev['start_dt']->diff($ev['end_dt'])->days;
			$md = $ev['start_dt']->format('m-d');
			$until_ymd = '';
			if (preg_match('/UNTIL=(\d{4})(\d{2})(\d{2})/', $ev['rrule'], $um)) {
				$until_ymd = "{$um[1]}-{$um[2]}-{$um[3]}";
			}
			foreach ($target_ces as $tce) {
				if ($tce < $start_ce) continue;
				$cand_start = sprintf('%04d-%s', $tce, $md);
				$dt_test = DateTime::createFromFormat('!Y-m-d', $cand_start, $bkk_tz);
				if (!$dt_test || $dt_test->format('Y-m-d') !== $cand_start) continue;
				if ($until_ymd !== '' && $cand_start > $until_ymd) continue;
				$dt_end = clone $dt_test;
				if ($span_days > 0 && $span_days <= 60) {
					$dt_end->modify('+' . $span_days . ' day');
				}
				$add_span($cand_start, $dt_end->format('Y-m-d'), $title);
			}
			continue;
		}

		$add_span($ev['start_ymd'], $ev['end_ymd'], $title);
	}

	ksort($by_date);
	return array_values($by_date);
}

/**
 * ดึงกิจกรรมประจำเดือนจาก Google Calendar Embed URL
 */
function mo_gcal_get_month_events($embed_url, $year = null, $month = null, $force_refresh = false) {
	$cid = mo_gcal_extract_calendar_id($embed_url);
	if ($cid === '') return array();
	$ics = mo_gcal_fetch_ics($cid, $force_refresh);
	if ($ics === '') return array();
	$yr = $year !== null ? intval($year) : intval(date('Y'));
	$mo = $month !== null ? intval($month) : intval(date('n'));
	return mo_gcal_parse_ics_month_events($ics, $yr, $mo);
}
