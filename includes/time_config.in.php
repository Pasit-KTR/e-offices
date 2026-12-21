<?php
if (preg_match("/time_config\.in\.php/i", $_SERVER['PHP_SELF'] ?? '')) {
	Header("Location: ../index.php");
	die();
}

function mo_time_config_path() {
	return dirname(__FILE__) . '/time_config.json';
}

function mo_time_normalize_ip_rule($entry) {
	$entry = trim((string)$entry);
	if ($entry === '') return '';
	if (strpos($entry, '/') === false) {
		return filter_var($entry, FILTER_VALIDATE_IP) !== false ? $entry : '';
	}
	$parts = explode('/', $entry, 2);
	$net_ip = trim($parts[0]);
	$bits_s = trim($parts[1]);
	if (!ctype_digit($bits_s) || filter_var($net_ip, FILTER_VALIDATE_IP) === false) return '';
	$max_bits = (strpos($net_ip, ':') !== false) ? 128 : 32;
	$bits = intval($bits_s);
	if ($bits < 0 || $bits > $max_bits) return '';
	return $net_ip . '/' . $bits;
}

function mo_time_normalize_ddns_host($host) {
	$h = strtolower(trim((string)$host));
	if ($h === '') return '';
	$h = preg_replace('#^https?://#i', '', $h);
	$h = preg_replace('#[/?\#].*$#', '', $h);
	$h = preg_replace('#:\d+$#', '', $h);
	$h = rtrim(trim($h), '.');
	if ($h === '' || filter_var($h, FILTER_VALIDATE_IP) !== false) return '';
	if (!preg_match('/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/i', $h)) {
		return '';
	}
	return $h;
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
		'office_ddns_hosts'   => array(),
		'ddns_cache_ttl'      => 300,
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
			$norm = mo_time_normalize_ip_rule($ip);
			if ($norm !== '') {
				$ips[$norm] = $norm;
			}
		}
	}

	$ddns = array();
	if (isset($data['office_ddns_hosts']) && is_array($data['office_ddns_hosts'])) {
		foreach ($data['office_ddns_hosts'] as $dh) {
			$norm = mo_time_normalize_ddns_host($dh);
			if ($norm !== '') {
				$ddns[$norm] = $norm;
			}
		}
	}

	$ttl = isset($data['ddns_cache_ttl']) ? intval($data['ddns_cache_ttl']) : $def['ddns_cache_ttl'];
	if ($ttl < 30) $ttl = 30;
	if ($ttl > 3600) $ttl = 3600;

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
		'office_ddns_hosts'   => array_values($ddns),
		'ddns_cache_ttl'      => $ttl,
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
		$norm = mo_time_normalize_ip_rule($part);
		if ($norm !== '') {
			$ips_clean[$norm] = $norm;
		}
	}

	$cur = mo_time_load_config();

	$ddns_clean = $cur['office_ddns_hosts'];
	if (array_key_exists('office_ddns_hosts_text', $in)) {
		$ddns_clean = array();
		$ddns_raw = (string)$in['office_ddns_hosts_text'];
		foreach (preg_split('/[\r\n,;]+/', $ddns_raw) as $part) {
			$norm = mo_time_normalize_ddns_host($part);
			if ($norm !== '') {
				$ddns_clean[$norm] = $norm;
			}
		}
		$ddns_clean = array_values($ddns_clean);
	}

	$ttl = array_key_exists('ddns_cache_ttl', $in) ? intval($in['ddns_cache_ttl']) : intval($cur['ddns_cache_ttl']);
	if ($ttl < 30) $ttl = 30;
	if ($ttl > 3600) $ttl = 3600;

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
		'office_ddns_hosts'   => $ddns_clean,
		'ddns_cache_ttl'      => $ttl,
		'updated_at'          => time(),
	);
	$json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	if ($json === false || @file_put_contents(mo_time_config_path(), $json . "\n", LOCK_EX) === false) {
		return array('ok' => false, 'error' => 'ไม่สามารถบันทึกไฟล์ includes/time_config.json ได้');
	}
	if (!empty($ddns_clean)) {
		mo_time_get_ddns_resolved($ddns_clean, $ttl, true);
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
		'office_ddns_hosts'   => $cur['office_ddns_hosts'],
		'ddns_cache_ttl'      => $cur['ddns_cache_ttl'],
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
		'office_ddns_hosts'   => $cur['office_ddns_hosts'],
		'ddns_cache_ttl'      => $cur['ddns_cache_ttl'],
		'updated_at'          => time(),
	);
	$json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	if ($json === false || @file_put_contents(mo_time_config_path(), $json . "\n", LOCK_EX) === false) {
		return array('ok' => false, 'error' => 'ไม่สามารถบันทึกไฟล์ includes/time_config.json ได้');
	}
	return array('ok' => true, 'message' => "บันทึกเวลาทำการ ({$ws} - {$we} น.) เรียบร้อยแล้ว");
}

function mo_time_ddns_cache_path() {
	return dirname(__FILE__) . '/time_ddns_cache.json';
}

function mo_time_resolve_ddns_host($host) {
	$host = mo_time_normalize_ddns_host($host);
	if ($host === '') return array();
	$ips = array();
	if (function_exists('dns_get_record')) {
		$records = @dns_get_record($host, DNS_A | DNS_AAAA);
		if (is_array($records)) {
			foreach ($records as $rec) {
				$ip = '';
				if (!empty($rec['ip'])) $ip = trim((string)$rec['ip']);
				elseif (!empty($rec['ipv6'])) $ip = trim((string)$rec['ipv6']);
				if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP) !== false) {
					$ips[$ip] = $ip;
				}
			}
		}
	}
	if (empty($ips) && function_exists('gethostbynamel')) {
		$v4s = @gethostbynamel($host);
		if (is_array($v4s)) {
			foreach ($v4s as $ip) {
				$ip = trim((string)$ip);
				if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP) !== false) {
					$ips[$ip] = $ip;
				}
			}
		}
	}
	return array_values($ips);
}

function mo_time_get_ddns_resolved($hosts, $ttl = 300, $force_refresh = false) {
	$clean_hosts = array();
	if (is_array($hosts)) {
		foreach ($hosts as $h) {
			$norm = mo_time_normalize_ddns_host($h);
			if ($norm !== '') $clean_hosts[$norm] = $norm;
		}
	}
	$clean_hosts = array_values($clean_hosts);
	if (empty($clean_hosts)) {
		return array('hosts' => array(), 'ips' => array(), 'updated_at' => 0, 'from_cache' => false);
	}

	$ttl = intval($ttl);
	if ($ttl < 30) $ttl = 30;
	if ($ttl > 3600) $ttl = 3600;

	$cache_path = mo_time_ddns_cache_path();
	$now = time();
	$cached = null;
	if (is_file($cache_path)) {
		$raw = @file_get_contents($cache_path);
		$dec = $raw !== false ? @json_decode($raw, true) : null;
		if (is_array($dec) && isset($dec['hosts']) && is_array($dec['hosts'])) {
			$cached = $dec;
		}
	}

	if (!$force_refresh && is_array($cached)) {
		$cached_at = intval($cached['updated_at'] ?? 0);
		$cached_hosts = array_keys($cached['hosts']);
		sort($cached_hosts);
		$want_hosts = $clean_hosts;
		sort($want_hosts);
		if ($cached_at > 0 && ($now - $cached_at) < $ttl && $cached_hosts === $want_hosts) {
			$flat = array();
			foreach ($cached['hosts'] as $info) {
				if (!empty($info['ips']) && is_array($info['ips'])) {
					foreach ($info['ips'] as $ip) {
						if (filter_var($ip, FILTER_VALIDATE_IP) !== false) $flat[$ip] = $ip;
					}
				}
			}
			return array(
				'hosts'      => $cached['hosts'],
				'ips'        => array_values($flat),
				'updated_at' => $cached_at,
				'from_cache' => true,
			);
		}
	}

	$result_hosts = array();
	$flat_ips = array();
	foreach ($clean_hosts as $host) {
		$resolved = mo_time_resolve_ddns_host($host);
		foreach ($resolved as $ip) {
			$flat_ips[$ip] = $ip;
		}
		$result_hosts[$host] = array(
			'ips'        => $resolved,
			'updated_at' => $now,
			'error'      => empty($resolved) ? 'ไม่สามารถ resolve IP ได้' : '',
		);
	}

	$payload = array(
		'hosts'      => $result_hosts,
		'ips'        => array_values($flat_ips),
		'updated_at' => $now,
	);
	$json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	if ($json !== false) {
		@file_put_contents($cache_path, $json . "\n", LOCK_EX);
	}

	$payload['from_cache'] = false;
	return $payload;
}

function mo_time_ip_matches_rule($ip, $rule) {
	$ip = trim((string)$ip);
	$rule = trim((string)$rule);
	if ($ip === '' || $rule === '' || filter_var($ip, FILTER_VALIDATE_IP) === false) return false;
	if (function_exists('mo_sec_ip_in_cidr')) {
		return mo_sec_ip_in_cidr($ip, $rule);
	}
	if (strpos($rule, '/') === false) {
		$ip_bin = @inet_pton($ip);
		$net_bin = @inet_pton($rule);
		return $ip_bin !== false && $net_bin !== false && $ip_bin === $net_bin;
	}
	return false;
}

function mo_time_is_office_ip($ip, $tcfg = null) {
	$ip = trim((string)$ip);
	if ($ip === '' || filter_var($ip, FILTER_VALIDATE_IP) === false) return false;
	if (!is_array($tcfg)) $tcfg = mo_time_load_config();

	if (!empty($tcfg['office_ips']) && is_array($tcfg['office_ips'])) {
		foreach ($tcfg['office_ips'] as $rule) {
			if (mo_time_ip_matches_rule($ip, $rule)) {
				return true;
			}
		}
	}

	if (!empty($tcfg['office_ddns_hosts']) && is_array($tcfg['office_ddns_hosts'])) {
		$ddns = mo_time_get_ddns_resolved($tcfg['office_ddns_hosts'], intval($tcfg['ddns_cache_ttl'] ?? 300), false);
		if (!empty($ddns['ips'])) {
			foreach ($ddns['ips'] as $dip) {
				if (mo_time_ip_matches_rule($ip, $dip)) {
					return true;
				}
			}
		}
	}

	return false;
}

function mo_time_client_ip() {
	if (function_exists('mo_sec_client_ip')) {
		return mo_sec_client_ip();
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
