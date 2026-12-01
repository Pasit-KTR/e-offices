<?php
if (preg_match("/time_config\.in\.php/i", $_SERVER['PHP_SELF'] ?? '')) {
	Header("Location: ../index.php");
	die();
}

function mo_time_config_path() {
	return dirname(__FILE__) . '/time_config.json';
}

function mo_time_default_config() {
	return array(
		'office_lat'          => 14.020733,
		'office_lng'          => 99.531284,
		'radius_meters'       => 50,
		'enforce_geofence'    => true,
		'allow_wfh'           => true,
		'telegram_receipt'    => true,
		'print_checker_name'  => '',
		'print_checker_pos'   => '',
		'print_approver_name' => '',
		'print_approver_pos'  => '',
		'work_start'          => '08:30',
		'work_end'            => '16:30',
		'office_ips'          => array(
			'203.172.244.72',
			'203.172.233.192',
			'203.172.233.199',
			'203.172.233.205',
		),
	);
}

function mo_time_load_config() {
	$def = mo_time_default_config();
	$path = mo_time_config_path();
	if (!is_file($path)) return $def;
	$raw = @file_get_contents($path);
	$data = $raw !== false ? @json_decode($raw, true) : null;
	if (!is_array($data)) return $def;

	$lat = isset($data['office_lat']) && is_numeric($data['office_lat']) ? (float)$data['office_lat'] : $def['office_lat'];
	$lng = isset($data['office_lng']) && is_numeric($data['office_lng']) ? (float)$data['office_lng'] : $def['office_lng'];
	$rad = isset($data['radius_meters']) ? intval($data['radius_meters']) : $def['radius_meters'];
	if ($rad < 10) $rad = 10;
	if ($rad > 50000) $rad = 50000;

	$ips = array();
	if (isset($data['office_ips']) && is_array($data['office_ips'])) {
		foreach ($data['office_ips'] as $ip) {
			$ip = trim((string)$ip);
			if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP)) {
				$ips[$ip] = $ip;
			}
		}
	}

	return array(
		'office_lat'          => $lat,
		'office_lng'          => $lng,
		'radius_meters'       => $rad,
		'enforce_geofence'    => array_key_exists('enforce_geofence', $data) ? !empty($data['enforce_geofence']) : $def['enforce_geofence'],
		'allow_wfh'           => array_key_exists('allow_wfh', $data) ? !empty($data['allow_wfh']) : $def['allow_wfh'],
		'telegram_receipt'    => array_key_exists('telegram_receipt', $data) ? !empty($data['telegram_receipt']) : $def['telegram_receipt'],
		'print_checker_name'  => isset($data['print_checker_name']) ? trim((string)$data['print_checker_name']) : '',
		'print_checker_pos'   => isset($data['print_checker_pos']) ? trim((string)$data['print_checker_pos']) : '',
		'print_approver_name' => isset($data['print_approver_name']) ? trim((string)$data['print_approver_name']) : '',
		'print_approver_pos'  => isset($data['print_approver_pos']) ? trim((string)$data['print_approver_pos']) : '',
		'work_start'          => (isset($data['work_start']) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', trim((string)$data['work_start']))) ? trim((string)$data['work_start']) : $def['work_start'],
		'work_end'            => (isset($data['work_end']) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', trim((string)$data['work_end']))) ? trim((string)$data['work_end']) : $def['work_end'],
		'office_ips'          => array_values($ips),
	);
}

function mo_time_save_config($in) {
	if (!is_array($in)) return array('ok' => false, 'error' => 'ข้อมูลไม่ถูกต้อง');
	$lat = isset($in['office_lat']) ? trim((string)$in['office_lat']) : '';
	$lng = isset($in['office_lng']) ? trim((string)$in['office_lng']) : '';
	if (!is_numeric($lat) || !is_numeric($lng) || (float)$lat < -90 || (float)$lat > 90 || (float)$lng < -180 || (float)$lng > 180) {
		return array('ok' => false, 'error' => 'พิกัด GPS สำนักงานไม่ถูกต้อง (เช่น 14.020733 และ 99.531284)');
	}
	$rad = intval($in['radius_meters'] ?? 50);
	if ($rad < 10) $rad = 10;
	if ($rad > 50000) $rad = 50000;

	$ips_clean = array();
	$ips_raw = isset($in['office_ips_text']) ? (string)$in['office_ips_text'] : '';
	foreach (preg_split('/[\r\n,;]+/', $ips_raw) as $part) {
		$part = trim($part);
		if ($part !== '' && filter_var($part, FILTER_VALIDATE_IP)) {
			$ips_clean[$part] = $part;
		}
	}

	$cur = mo_time_load_config();
	$payload = array(
		'office_lat'          => round((float)$lat, 6),
		'office_lng'          => round((float)$lng, 6),
		'radius_meters'       => $rad,
		'enforce_geofence'    => !empty($in['enforce_geofence']),
		'allow_wfh'           => !empty($in['allow_wfh']),
		'telegram_receipt'    => !empty($in['telegram_receipt']),
		'print_checker_name'  => array_key_exists('print_checker_name', $in) ? trim((string)$in['print_checker_name']) : $cur['print_checker_name'],
		'print_checker_pos'   => array_key_exists('print_checker_pos', $in) ? trim((string)$in['print_checker_pos']) : $cur['print_checker_pos'],
		'print_approver_name' => array_key_exists('print_approver_name', $in) ? trim((string)$in['print_approver_name']) : $cur['print_approver_name'],
		'print_approver_pos'  => array_key_exists('print_approver_pos', $in) ? trim((string)$in['print_approver_pos']) : $cur['print_approver_pos'],
		'work_start'          => $cur['work_start'],
		'work_end'            => $cur['work_end'],
		'office_ips'          => array_values($ips_clean),
		'updated_at'          => time(),
	);
	$json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	if ($json === false || @file_put_contents(mo_time_config_path(), $json . "\n", LOCK_EX) === false) {
		return array('ok' => false, 'error' => 'ไม่สามารถบันทึกไฟล์ includes/time_config.json ได้');
	}
	return array('ok' => true, 'message' => 'บันทึกการตั้งค่าระบบลงเวลาปฏิบัติราชการเรียบร้อยแล้ว');
}

function mo_time_save_signers($in) {
	if (!is_array($in)) return array('ok' => false, 'error' => 'ข้อมูลไม่ถูกต้อง');
	$cur = mo_time_load_config();
	$payload = array(
		'office_lat'          => $cur['office_lat'],
		'office_lng'          => $cur['office_lng'],
		'radius_meters'       => $cur['radius_meters'],
		'enforce_geofence'    => !empty($cur['enforce_geofence']),
		'allow_wfh'           => !empty($cur['allow_wfh']),
		'telegram_receipt'    => !empty($cur['telegram_receipt']),
		'print_checker_name'  => trim((string)($in['print_checker_name'] ?? '')),
		'print_checker_pos'   => trim((string)($in['print_checker_pos'] ?? '')),
		'print_approver_name' => trim((string)($in['print_approver_name'] ?? '')),
		'print_approver_pos'  => trim((string)($in['print_approver_pos'] ?? '')),
		'work_start'          => $cur['work_start'],
		'work_end'            => $cur['work_end'],
		'office_ips'          => $cur['office_ips'],
		'updated_at'          => time(),
	);
	$json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	if ($json === false || @file_put_contents(mo_time_config_path(), $json . "\n", LOCK_EX) === false) {
		return array('ok' => false, 'error' => 'ไม่สามารถบันทึกไฟล์ includes/time_config.json ได้');
	}
	return array('ok' => true, 'message' => 'บันทึกข้อมูลผู้ลงนามท้ายเอกสารบัญชีลงเวลาเรียบร้อยแล้ว');
}

function mo_time_save_working_hours($in) {
	if (!is_array($in)) return array('ok' => false, 'error' => 'ข้อมูลไม่ถูกต้อง');
	$ws = trim((string)($in['work_start'] ?? ''));
	$we = trim((string)($in['work_end'] ?? ''));
	if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $ws) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $we)) {
		return array('ok' => false, 'error' => 'รูปแบบเวลาไม่ถูกต้อง กรุณาระบุเป็น HH:MM (เช่น 08:30 และ 16:30)');
	}
	if ($we <= $ws) {
		return array('ok' => false, 'error' => 'เวลาสิ้นสุดทำการต้องมากกว่าเวลาเริ่มต้นทำการ');
	}
	$cur = mo_time_load_config();
	$payload = array(
		'office_lat'          => $cur['office_lat'],
		'office_lng'          => $cur['office_lng'],
		'radius_meters'       => $cur['radius_meters'],
		'enforce_geofence'    => !empty($cur['enforce_geofence']),
		'allow_wfh'           => !empty($cur['allow_wfh']),
		'telegram_receipt'    => !empty($cur['telegram_receipt']),
		'print_checker_name'  => $cur['print_checker_name'],
		'print_checker_pos'   => $cur['print_checker_pos'],
		'print_approver_name' => $cur['print_approver_name'],
		'print_approver_pos'  => $cur['print_approver_pos'],
		'work_start'          => $ws,
		'work_end'            => $we,
		'office_ips'          => $cur['office_ips'],
		'updated_at'          => time(),
	);
	$json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	if ($json === false || @file_put_contents(mo_time_config_path(), $json . "\n", LOCK_EX) === false) {
		return array('ok' => false, 'error' => 'ไม่สามารถบันทึกไฟล์ includes/time_config.json ได้');
	}
	return array('ok' => true, 'message' => "บันทึกเวลาทำการ ({$ws} - {$we} น.) เรียบร้อยแล้ว");
}

function mo_time_client_ip() {
	if (!empty($_SERVER['HTTP_CLIENT_IP'])) return trim((string)$_SERVER['HTTP_CLIENT_IP']);
	if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
		$parts = explode(',', (string)$_SERVER['HTTP_X_FORWARDED_FOR']);
		return trim($parts[0]);
	}
	return trim((string)($_SERVER['REMOTE_ADDR'] ?? ''));
}

/**
 * คำนวณระยะทาง Haversine ระหว่างพิกัด GPS 2 จุด (หน่วยเป็นเมตร)
 */
function mo_time_distance_meters($lat1, $lng1, $lat2, $lng2) {
	if (!is_numeric($lat1) || !is_numeric($lng1) || !is_numeric($lat2) || !is_numeric($lng2)) {
		return 9999999.0;
	}
	$r = 6371000.0;
	$dLat = deg2rad((float)$lat2 - (float)$lat1);
	$dLng = deg2rad((float)$lng2 - (float)$lng1);
	$a = sin($dLat / 2) * sin($dLat / 2)
		+ cos(deg2rad((float)$lat1)) * cos(deg2rad((float)$lat2))
		* sin($dLng / 2) * sin($dLng / 2);
	$c = 2 * atan2(sqrt($a), sqrt(max(0.0, 1 - $a)));
	return $r * $c;
}

/**
 * คำนวณเวลาลงรับที่มีผลจริงตามวันและเวลาทำการ:
 * - หากอยู่ในวันทำการและช่วงเวลาทำการ (work_start..work_end) คืนค่า $ts เดิม
 * - หากก่อนเวลาเปิดทำการในวันทำการ คืนค่าเวลา work_start ของวันเดียวกัน
 * - หากหลังเวลาปิดทำการ หรือเป็นวันเสาร์-อาทิตย์ หรือวันหยุดราชการ คืนค่าเวลา work_start ของวันทำการถัดไป
 */
function mo_time_effective_receive_timestamp($ts = null, $holidays_map = array()) {
	$ts = ($ts === null) ? time() : intval($ts);
	if ($ts <= 0) $ts = time();

	$tcfg = mo_time_load_config();
	$ws = isset($tcfg['work_start']) ? $tcfg['work_start'] : '08:30';
	$we = isset($tcfg['work_end']) ? $tcfg['work_end'] : '16:30';

	$d = date('Y-m-d', $ts);
	$hm = date('H:i', $ts);
	$dow = intval(date('N', $ts)); // 1=Mon .. 7=Sun
	$is_working_day = ($dow <= 5) && !isset($holidays_map[$d]);

	if ($is_working_day) {
		if ($hm >= $ws && $hm <= $we) {
			return $ts;
		}
		if ($hm < $ws) {
			$same_open = @strtotime($d . ' ' . $ws . ':00');
			return $same_open !== false ? $same_open : $ts;
		}
	}

	// นอกเวลาทำการ (หลังเวลาปิด) หรือวันหยุด -> หาวันทำการถัดไป
	for ($i = 1; $i <= 60; $i++) {
		$next_ts = @strtotime($d . ' +' . $i . ' day');
		if ($next_ts === false) break;
		$nd = date('Y-m-d', $next_ts);
		$ndow = intval(date('N', $next_ts));
		if ($ndow <= 5 && !isset($holidays_map[$nd])) {
			$open_ts = @strtotime($nd . ' ' . $ws . ':00');
			if ($open_ts !== false) {
				return $open_ts;
			}
		}
	}
	return $ts;
}
