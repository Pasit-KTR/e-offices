<?php
if (preg_match("/security\.in\.php/i", $_SERVER['PHP_SELF'] ?? '')) {
	Header("Location: ../index.php");
	die();
}

function mo_sec_client_ip() {
	if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
		$cf_ip = trim((string)$_SERVER['HTTP_CF_CONNECTING_IP']);
		if (filter_var($cf_ip, FILTER_VALIDATE_IP)) return $cf_ip;
	}
	if (!empty($_SERVER['HTTP_CLIENT_IP'])) return trim((string)$_SERVER['HTTP_CLIENT_IP']);
	if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
		$parts = explode(',', (string)$_SERVER['HTTP_X_FORWARDED_FOR']);
		return trim($parts[0]);
	}
	return trim((string)($_SERVER['REMOTE_ADDR'] ?? ''));
}

function mo_sec_send_headers() {
	if (PHP_SAPI === 'cli' || headers_sent()) return;
	header('X-Frame-Options: SAMEORIGIN');
	header('X-Content-Type-Options: nosniff');
	header('Referrer-Policy: strict-origin-when-cross-origin');
	header('Permissions-Policy: geolocation=(self), camera=(), microphone=()');
	if ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')) {
		header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
	}
}
mo_sec_send_headers();

function mo_sec_config_path() {
	return dirname(__FILE__) . '/security_config.json';
}
function mo_sec_locks_path() {
	return dirname(__FILE__) . '/security_locks.json';
}
function mo_sec_audit_dir() {
	$dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'audit_log';
	if (!is_dir($dir)) {
		@mkdir($dir, 0775, true);
	}
	return $dir;
}

function mo_sec_audit_month_key($ts = null) {
	$t = ($ts !== null) ? intval($ts) : time();
	$be2 = substr((string)(intval(date('Y', $t)) + 543), -2);
	return $be2 . date('m', $t);
}

function mo_sec_audit_path($month_key = '') {
	$ym = preg_replace('/[^0-9]/', '', (string)$month_key);
	if ($ym === '' || strlen($ym) !== 4) {
		$ym = mo_sec_audit_month_key();
	}
	return mo_sec_audit_dir() . DIRECTORY_SEPARATOR . $ym . '.log';
}

function mo_sec_audit_list_months() {
	$dir = mo_sec_audit_dir();
	$out = array();
	$files = @glob($dir . DIRECTORY_SEPARATOR . '*.log');
	if (is_array($files)) {
		foreach ($files as $fp) {
			$base = basename($fp);
			if (!preg_match('/^(\d{4})\.log$/', $base, $m)) continue;
			$out[] = array(
				'key'  => $m[1],
				'file' => $base,
				'size' => (int)@filesize($fp),
				'path' => $fp,
			);
		}
	}
	usort($out, function($a, $b) {
		return strcmp($b['key'], $a['key']);
	});
	return $out;
}

function mo_sec_default_config() {
	return array(
		'max_login_attempts' => 5,
		'admin_tg_chat_ids'  => array(),
		'alert_admin_login'  => true,
		'alert_lockout'      => true,
		'alert_upload_block' => true,
	);
}

function mo_sec_load_config() {
	$def = mo_sec_default_config();
	$p = mo_sec_config_path();
	if (!is_file($p)) return $def;
	$raw = @file_get_contents($p);
	$d = $raw !== false ? @json_decode($raw, true) : null;
	if (!is_array($d)) return $def;

	$max = intval($d['max_login_attempts'] ?? $def['max_login_attempts']);
	if ($max < 3) $max = 3;
	if ($max > 20) $max = 20;

	$cids = array();
	if (isset($d['admin_tg_chat_ids']) && is_array($d['admin_tg_chat_ids'])) {
		foreach ($d['admin_tg_chat_ids'] as $cid) {
			$cid = trim((string)$cid);
			if ($cid !== '' && preg_match('/^-?\d{5,20}$/', $cid)) {
				$cids[$cid] = $cid;
			}
		}
	}

	return array(
		'max_login_attempts' => $max,
		'admin_tg_chat_ids'  => array_values($cids),
		'alert_admin_login'  => array_key_exists('alert_admin_login', $d) ? !empty($d['alert_admin_login']) : true,
		'alert_lockout'      => array_key_exists('alert_lockout', $d) ? !empty($d['alert_lockout']) : true,
		'alert_upload_block' => array_key_exists('alert_upload_block', $d) ? !empty($d['alert_upload_block']) : true,
	);
}

function mo_sec_save_config($in) {
	if (!is_array($in)) return array('ok' => false, 'error' => 'ข้อมูลไม่ถูกต้อง');
	$max = intval($in['max_login_attempts'] ?? 5);
	if ($max < 3) $max = 3;
	if ($max > 20) $max = 20;

	$cids = array();
	$raw_cids = (string)($in['admin_tg_chat_ids_text'] ?? '');
	foreach (preg_split('/[\r\n,; ]+/', $raw_cids) as $part) {
		$part = trim($part);
		if ($part !== '' && preg_match('/^-?\d{5,20}$/', $part)) {
			$cids[$part] = $part;
		}
	}

	$payload = array(
		'max_login_attempts' => $max,
		'admin_tg_chat_ids'  => array_values($cids),
		'alert_admin_login'  => !empty($in['alert_admin_login']),
		'alert_lockout'      => !empty($in['alert_lockout']),
		'alert_upload_block' => !empty($in['alert_upload_block']),
		'updated_at'         => time(),
	);
	$json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
	if ($json === false || @file_put_contents(mo_sec_config_path(), $json . "\n", LOCK_EX) === false) {
		return array('ok' => false, 'error' => 'ไม่สามารถบันทึกไฟล์ includes/security_config.json ได้');
	}
	return array('ok' => true, 'message' => 'บันทึกการตั้งค่าความปลอดภัยเรียบร้อยแล้ว');
}

/**
 * บันทึก Audit Log มาตรฐานสากล (JSON Lines ลงไฟล์รายเดือน audit_log/YYMM.log เช่น 6911.log)
 */
function mo_sec_audit_log($event, $actor = '', $detail = '', $role = '', $level = '', $extra = array()) {
	$ev = trim((string)$event);
	if ($level === '') {
		if (in_array($ev, array('account_locked', 'upload_blocked', 'access_denied'), true)) {
			$level = 'SECURITY';
		} elseif (in_array($ev, array('login_fail'), true)) {
			$level = 'WARN';
		} elseif (in_array($ev, array('form_submit', 'admin_login', 'login_ok', 'logout', 'account_unlocked', 'backup_db', 'audit_download', 'upload_laysen', 'security_scan'), true)) {
			$level = 'ACTION';
		} else {
			$level = 'INFO';
		}
	}

	$now = time();
	$ua = substr(trim((string)($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 200);
	$uri = (string)($_SERVER['REQUEST_URI'] ?? '');
	// กรองค่า sensitive ออกจาก query string (ถ้ามี)
	$uri = preg_replace('/([?&](?:password|pwd|pass|token|pin)=)[^&]*/i', '$1[REDACTED]', $uri);

	$entry = array(
		'ts'      => date('c', $now),
		'ts_unix' => $now,
		'level'   => $level,
		'event'   => $ev,
		'role'    => trim((string)$role),
		'actor'   => trim((string)$actor),
		'ip'      => mo_sec_client_ip(),
		'method'  => strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'CLI')),
		'module'  => (string)($_GET['name'] ?? ''),
		'file'    => (string)($_GET['file'] ?? ''),
		'op'      => (string)($_GET['op'] ?? ''),
		'action'  => (string)($_GET['action'] ?? ''),
		'uri'     => $uri,
		'detail'  => trim((string)$detail),
		'ua'      => $ua,
	);
	if (is_array($extra) && !empty($extra)) {
		foreach ($extra as $ek => $ev_v) {
			if (!isset($entry[$ek])) $entry[$ek] = $ev_v;
		}
	}

	$line = json_encode($entry, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	if ($line === false) return;
	$path = mo_sec_audit_path();
	@file_put_contents($path, $line . "\n", FILE_APPEND | LOCK_EX);
}

/**
 * บันทึกการเข้าใช้งานทุกหน้า PHP (GET = page_view, POST = form_submit)
 * ตัดข้อมูลรหัสผ่าน/PIN/Token ออกอัตโนมัติ
 */
function mo_sec_audit_log_request() {
	static $logged = false;
	if ($logged || PHP_SAPI === 'cli') return;
	$logged = true;

	$script = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));
	// ข้าม endpoint polling เบา ๆ ที่ไม่ได้เปลี่ยนแปลงข้อมูล
	if (in_array($script, array('stamp_info.php', 'captcha.php'), true)) {
		return;
	}

	$role  = 'guest';
	$actor = 'guest';
	if (!empty($_SESSION['admin_user'])) {
		$role  = 'admin';
		$actor = (string)$_SESSION['admin_user'];
	} elseif (!empty($_SESSION['user_user'])) {
		$role  = 'user';
		$actor = (string)$_SESSION['user_user'];
	} elseif (!empty($_SESSION['usersch_user'])) {
		$role  = 'school';
		$actor = (string)$_SESSION['usersch_user'];
	}

	$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
	$mod    = trim((string)($_GET['name'] ?? ''));
	$file   = trim((string)($_GET['file'] ?? ''));
	$op     = trim((string)($_GET['op'] ?? ''));
	$act    = trim((string)($_GET['action'] ?? ''));
	$id     = trim((string)($_GET['id'] ?? ''));

	if ($method === 'POST') {
		$safe_keys = array();
		foreach ((array)$_POST as $pk => $pv) {
			$kl = strtolower((string)$pk);
			if (preg_match('/pass|pwd|pin|token|csrf|secret|captcha|turnstile/', $kl)) {
				$safe_keys[] = $pk . '=[REDACTED]';
				continue;
			}
			if (is_array($pv)) {
				$safe_keys[] = $pk . '=[' . count($pv) . ' items]';
			} else {
				$val_s = trim((string)$pv);
				if ($val_s === '') continue;
				if (mb_strlen($val_s, 'UTF-8') > 40) {
					$val_s = mb_substr($val_s, 0, 40, 'UTF-8') . '...';
				}
				$safe_keys[] = $pk . '=' . $val_s;
			}
			if (count($safe_keys) >= 6) break;
		}
		$detail = 'POST ' . ($mod !== '' ? $mod : $script)
			. ($file !== '' ? '/' . $file : '')
			. ($op !== '' ? ' op=' . $op : '')
			. ($act !== '' ? ' action=' . $act : '')
			. ($id !== '' ? ' id=' . $id : '')
			. (!empty($safe_keys) ? ' | ' . implode(', ', $safe_keys) : '');
		mo_sec_audit_log('form_submit', $actor, $detail, $role, 'ACTION');
	} else {
		$detail = 'GET ' . ($mod !== '' ? $mod : $script)
			. ($file !== '' ? '/' . $file : '')
			. ($op !== '' ? ' op=' . $op : '')
			. ($id !== '' ? ' id=' . $id : '');
		mo_sec_audit_log('page_view', $actor, $detail, $role, 'INFO');
	}
}

function mo_sec_audit_read($limit = 200, $filter_event = '', $month_key = '', $search = '') {
	$path = mo_sec_audit_path($month_key);
	if (!is_file($path)) return array();

	// อ่านจากท้ายไฟล์ (สูงสุด 2MB ล่าสุด) เพื่อความเร็วแม้ไฟล์ใหญ่หลายสิบ MB
	$fsize = (int)@filesize($path);
	$chunk = 2097152;
	$fp = @fopen($path, 'rb');
	if (!$fp) return array();
	if ($fsize > $chunk) {
		@fseek($fp, -$chunk, SEEK_END);
		@fgets($fp); // ข้ามบรรทัดแรกที่อาจถูกตัดกลางบรรทัด
	}
	$raw = @stream_get_contents($fp);
	@fclose($fp);
	if ($raw === false || $raw === '') return array();

	$lines = preg_split('/\r?\n/', trim($raw));
	if (!is_array($lines)) return array();
	$lines = array_reverse($lines);

	$out = array();
	$filter_event = trim((string)$filter_event);
	$search_l = mb_strtolower(trim((string)$search), 'UTF-8');

	foreach ($lines as $ln) {
		if ($ln === '') continue;
		$d = @json_decode($ln, true);
		if (!is_array($d)) continue;
		if ($filter_event !== '' && ($d['event'] ?? '') !== $filter_event) continue;
		if ($search_l !== '') {
			$hay = mb_strtolower(
				($d['actor'] ?? '') . ' ' . ($d['ip'] ?? '') . ' ' . ($d['event'] ?? '') . ' ' . ($d['uri'] ?? '') . ' ' . ($d['detail'] ?? ''),
				'UTF-8'
			);
			if (mb_strpos($hay, $search_l, 0, 'UTF-8') === false) continue;
		}
		$out[] = $d;
		if (count($out) >= $limit) break;
	}
	return $out;
}

/**
 * แจ้งเตือนเหตุการณ์ความปลอดภัยเข้า Telegram Admin
 */
function mo_sec_notify_admin_tg($title, $lines = array()) {
	if (!function_exists('mo_telegram_get_config') || !function_exists('mo_telegram_send_message')) return false;
	$scfg = mo_sec_load_config();
	if (empty($scfg['admin_tg_chat_ids'])) return false;
	$tcfg = mo_telegram_get_config();
	if (empty($tcfg['enabled']) || empty($tcfg['bot_token'])) return false;

	$msg = '<b>🛡️ ' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</b>';
	foreach ($lines as $ln) {
		$msg .= "\n" . htmlspecialchars((string)$ln, ENT_QUOTES, 'UTF-8');
	}
	$msg .= "\nเวลา: " . date('d/m/') . (intval(date('Y')) + 543) . ' ' . date('H:i:s') . ' น.';
	foreach ($scfg['admin_tg_chat_ids'] as $cid) {
		@mo_telegram_send_message($tcfg['bot_token'], $cid, $msg, array('parse_mode' => 'HTML'));
	}
	return true;
}

/**
 * ระบบล็อกบัญชีเมื่อกรอกรหัสผ่านผิดหลายครั้ง (ปลดล็อกโดย Admin)
 */
function mo_sec_locks_load() {
	$p = mo_sec_locks_path();
	if (!is_file($p)) return array();
	$raw = @file_get_contents($p);
	$d = $raw !== false ? @json_decode($raw, true) : null;
	return is_array($d) ? $d : array();
}

function mo_sec_locks_save($locks) {
	$json = json_encode($locks, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
	if ($json === false) return false;
	return @file_put_contents(mo_sec_locks_path(), $json . "\n", LOCK_EX) !== false;
}

function mo_sec_login_key($role, $username) {
	$role = preg_replace('/[^a-z0-9_]/i', '', strtolower((string)$role));
	$u = strtolower(trim((string)$username));
	if ($u === '') $u = 'ip:' . mo_sec_client_ip();
	return $role . '|' . $u;
}

function mo_sec_login_check_locked($role, $username) {
	$locks = mo_sec_locks_load();
	$key = mo_sec_login_key($role, $username);
	if (!isset($locks[$key]) || !is_array($locks[$key])) {
		return array('locked' => false, 'attempts' => 0, 'locked_at' => 0, 'key' => $key);
	}
	$row = $locks[$key];
	return array(
		'locked'    => !empty($row['locked']),
		'attempts'  => intval($row['attempts'] ?? 0),
		'locked_at' => intval($row['locked_at'] ?? 0),
		'key'       => $key,
	);
}

function mo_sec_login_record_fail($role, $username) {
	$scfg  = mo_sec_load_config();
	$max   = $scfg['max_login_attempts'];
	$locks = mo_sec_locks_load();
	$key   = mo_sec_login_key($role, $username);
	$now   = time();
	$ip    = mo_sec_client_ip();

	$row = isset($locks[$key]) && is_array($locks[$key]) ? $locks[$key] : array(
		'role'       => (string)$role,
		'username'   => trim((string)$username),
		'attempts'   => 0,
		'locked'     => false,
		'locked_at'  => 0,
		'last_ip'    => $ip,
		'last_try'   => $now,
	);

	// หากเคยผิดไว้เกิน 24 ชม. และยังไม่ถูกล็อก ให้เริ่มนับใหม่
	if (empty($row['locked']) && ($now - intval($row['last_try'] ?? 0)) > 86400) {
		$row['attempts'] = 0;
	}

	$row['attempts'] = intval($row['attempts']) + 1;
	$row['last_ip']  = $ip;
	$row['last_try'] = $now;
	$just_locked     = false;

	if ($row['attempts'] >= $max && empty($row['locked'])) {
		$row['locked']    = true;
		$row['locked_at'] = $now;
		$just_locked      = true;
	}

	$locks[$key] = $row;
	mo_sec_locks_save($locks);

	mo_sec_audit_log('login_fail', $username, 'ครั้งที่ ' . $row['attempts'] . '/' . $max, $role);

	if ($just_locked) {
		mo_sec_audit_log('account_locked', $username, 'ถูกล็อกอัตโนมัติ (ผิดครบ ' . $max . ' ครั้ง)', $role);
		if (!empty($scfg['alert_lockout'])) {
			mo_sec_notify_admin_tg('แจ้งเตือน: บัญชีถูกล็อกจากการกรอกรหัสผิด', array(
				'ประเภท: ' . $role,
				'บัญชี: ' . ($username !== '' ? $username : '-'),
				'IP: ' . $ip,
				'จำนวนครั้งที่ผิด: ' . $row['attempts'] . ' ครั้ง (ต้องให้แอดมินปลดล็อก)',
			));
		}
	}

	return array(
		'locked'    => !empty($row['locked']),
		'attempts'  => $row['attempts'],
		'max'       => $max,
		'remaining' => max(0, $max - $row['attempts']),
	);
}

function mo_sec_login_clear($role, $username) {
	$locks = mo_sec_locks_load();
	$key = mo_sec_login_key($role, $username);
	if (isset($locks[$key])) {
		unset($locks[$key]);
		mo_sec_locks_save($locks);
	}
}

function mo_sec_login_unlock($key, $admin_actor = '') {
	$locks = mo_sec_locks_load();
	if (!isset($locks[$key])) return false;
	$info = $locks[$key];
	unset($locks[$key]);
	mo_sec_locks_save($locks);
	mo_sec_audit_log('account_unlocked', $admin_actor, 'ปลดล็อก ' . ($info['role'] ?? '') . ':' . ($info['username'] ?? $key), 'admin');
	return true;
}

function mo_sec_login_unlock_all($admin_actor = '') {
	$locks = mo_sec_locks_load();
	$cnt = count($locks);
	mo_sec_locks_save(array());
	if ($cnt > 0) {
		mo_sec_audit_log('account_unlocked', $admin_actor, 'ปลดล็อกทั้งหมด ' . $cnt . ' รายการ', 'admin');
	}
	return $cnt;
}

/**
 * ตรวจสอบไฟล์ภาพอัปโหลด (กันไฟล์ปลอมและโค้ด PHP แฝง)
 */
function mo_sec_validate_image_upload($file, $actor = '') {
	if (!is_array($file) || empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
		return array('ok' => false, 'error' => 'ไม่พบไฟล์ที่อัปโหลด');
	}
	$name = (string)($file['name'] ?? '');
	$size = intval($file['size'] ?? 0);
	if ($size <= 0 || $size > 5 * 1024 * 1024) {
		return array('ok' => false, 'error' => 'ขนาดไฟล์ต้องไม่เกิน 5 MB');
	}
	if (preg_match('/\.(php\d?|phtml|pht|phar|shtml|exe|sh|bat)(\.|$)/i', $name)) {
		mo_sec_audit_log('upload_blocked', $actor, 'นามสกุลต้องห้าม: ' . $name);
		$scfg = mo_sec_load_config();
		if (!empty($scfg['alert_upload_block'])) {
			mo_sec_notify_admin_tg('บล็อกการอัปโหลดไฟล์อันตราย', array('ผู้ใช้: ' . $actor, 'ไฟล์: ' . $name, 'IP: ' . mo_sec_client_ip()));
		}
		return array('ok' => false, 'error' => 'ไม่อนุญาตให้อัปโหลดไฟล์นามสกุลนี้');
	}
	$info = @getimagesize($file['tmp_name']);
	$allowed_mimes = array('image/jpeg', 'image/png', 'image/gif', 'image/webp');
	if (!$info || empty($info['mime']) || !in_array($info['mime'], $allowed_mimes, true)) {
		mo_sec_audit_log('upload_blocked', $actor, 'ไม่ใช่ไฟล์ภาพจริง: ' . $name);
		return array('ok' => false, 'error' => 'ไฟล์ที่อัปโหลดไม่ใช่ไฟล์ภาพที่ถูกต้อง (รองรับเฉพาะ JPG, PNG, GIF, WEBP)');
	}
	$raw = @file_get_contents($file['tmp_name'], false, null, 0, 65536);
	if ($raw !== false && preg_match('/<\?php|<\?=/i', $raw)) {
		mo_sec_audit_log('upload_blocked', $actor, 'พบโค้ด PHP แฝงในไฟล์ภาพ: ' . $name);
		$scfg = mo_sec_load_config();
		if (!empty($scfg['alert_upload_block'])) {
			mo_sec_notify_admin_tg('บล็อกไฟล์ภาพที่มีโค้ด PHP แฝง', array('ผู้ใช้: ' . $actor, 'ไฟล์: ' . $name, 'IP: ' . mo_sec_client_ip()));
		}
		return array('ok' => false, 'error' => 'ตรวจพบโค้ดต้องห้ามภายในไฟล์ ไม่อนุญาตให้อัปโหลด');
	}
	return array('ok' => true, 'mime' => $info['mime']);
}

/**
 * ระบบกำหนดสิทธิ์ Admin ให้บุคลากร (ใช้ User เดียวจาก TB_user ไม่ต้องแยก 2 บัญชี)
 */
function mo_staff_admins_path() {
	return dirname(__FILE__) . '/staff_admins.json';
}

function mo_staff_admin_ids() {
	$p = mo_staff_admins_path();
	if (!is_file($p)) return array();
	$raw = @file_get_contents($p);
	$d = $raw !== false ? @json_decode($raw, true) : null;
	if (!is_array($d) || !isset($d['user_ids']) || !is_array($d['user_ids'])) return array();
	$out = array();
	foreach ($d['user_ids'] as $id) {
		$i = intval($id);
		if ($i > 0) $out[$i] = $i;
	}
	return array_values($out);
}

function mo_staff_admin_save($ids) {
	$clean = array();
	if (is_array($ids)) {
		foreach ($ids as $id) {
			$i = intval($id);
			if ($i > 0) $clean[$i] = $i;
		}
	}
	$payload = array(
		'user_ids'   => array_values($clean),
		'updated_at' => time(),
	);
	$json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
	if ($json === false) return false;
	return @file_put_contents(mo_staff_admins_path(), $json . "\n", LOCK_EX) !== false;
}

function mo_staff_is_admin_id($uid) {
	$i = intval($uid);
	if ($i <= 0) return false;
	return in_array($i, mo_staff_admin_ids(), true);
}

/**
 * ระบบยืนยันตัวตน Cloudflare Turnstile (ใช้แทน CAPTCHA ภาพแบบเดิม)
 */
function mo_turnstile_config_path() {
	return dirname(__FILE__) . '/turnstile_config.json';
}

function mo_turnstile_load_config() {
	$def = array(
		'enabled'    => false,
		'site_key'   => '',
		'secret_key' => '',
		'theme'      => 'auto',
		'updated_at' => 0,
	);
	$p = mo_turnstile_config_path();
	if (!is_file($p)) return $def;
	$raw = @file_get_contents($p);
	$d = $raw !== false ? @json_decode($raw, true) : null;
	if (!is_array($d)) return $def;

	$theme = strtolower(trim((string)($d['theme'] ?? 'auto')));
	if (!in_array($theme, array('auto', 'light', 'dark'), true)) $theme = 'auto';

	return array(
		'enabled'    => !empty($d['enabled']),
		'site_key'   => trim((string)($d['site_key'] ?? '')),
		'secret_key' => trim((string)($d['secret_key'] ?? '')),
		'theme'      => $theme,
		'updated_at' => intval($d['updated_at'] ?? 0),
	);
}

function mo_turnstile_save_config($in) {
	if (!is_array($in)) return array('ok' => false, 'error' => 'ข้อมูลไม่ถูกต้อง');
	$cur = mo_turnstile_load_config();
	$enabled = !empty($in['ts_enabled']);
	$site_key = trim((string)($in['ts_site_key'] ?? ''));
	$secret_key = trim((string)($in['ts_secret_key'] ?? ''));
	if ($secret_key === '' && $cur['secret_key'] !== '') {
		$secret_key = $cur['secret_key'];
	}
	$theme = strtolower(trim((string)($in['ts_theme'] ?? 'auto')));
	if (!in_array($theme, array('auto', 'light', 'dark'), true)) $theme = 'auto';

	if ($enabled && ($site_key === '' || $secret_key === '')) {
		return array('ok' => false, 'error' => 'กรุณากรอก Site Key และ Secret Key ของ Cloudflare Turnstile ก่อนเปิดใช้งาน');
	}

	$payload = array(
		'enabled'    => $enabled,
		'site_key'   => $site_key,
		'secret_key' => $secret_key,
		'theme'      => $theme,
		'updated_at' => time(),
	);
	$json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	if ($json === false || @file_put_contents(mo_turnstile_config_path(), $json . "\n", LOCK_EX) === false) {
		return array('ok' => false, 'error' => 'ไม่สามารถบันทึกไฟล์ includes/turnstile_config.json ได้');
	}
	return array('ok' => true, 'message' => $enabled ? 'เปิดใช้งาน Cloudflare Turnstile แทน CAPTCHA เรียบร้อยแล้ว' : 'บันทึกการตั้งค่า Cloudflare Turnstile (ปิดใช้งาน) เรียบร้อยแล้ว');
}

function mo_turnstile_is_ready() {
	$cfg = mo_turnstile_load_config();
	return !empty($cfg['enabled']) && $cfg['site_key'] !== '' && $cfg['secret_key'] !== '';
}

function mo_challenge_mode() {
	if (mo_turnstile_is_ready()) return 'turnstile';
	if (defined('USE_CAPCHA') && USE_CAPCHA) return 'legacy';
	return 'none';
}

function mo_turnstile_render_widget($id_prefix = 'mo-ts') {
	$cfg = mo_turnstile_load_config();
	if (empty($cfg['enabled']) || $cfg['site_key'] === '' || $cfg['secret_key'] === '') return '';
	static $script_emitted = false;
	$out = '';
	if (!$script_emitted) {
		$out .= '<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>' . "\n";
		$script_emitted = true;
	}
	$sk = htmlspecialchars($cfg['site_key'], ENT_QUOTES, 'UTF-8');
	$th = htmlspecialchars($cfg['theme'], ENT_QUOTES, 'UTF-8');
	$pid = htmlspecialchars(preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$id_prefix), ENT_QUOTES, 'UTF-8');
	$out .= '<div id="' . $pid . '-turnstile" class="cf-turnstile" data-sitekey="' . $sk . '" data-theme="' . $th . '"></div>';
	return $out;
}

function mo_challenge_render_html($id_prefix = 'mo-cap', $as_table_row = false) {
	$mode = mo_challenge_mode();
	if ($mode === 'none') return '';
	$pfx = htmlspecialchars(preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$id_prefix), ENT_QUOTES, 'UTF-8');

	if ($mode === 'turnstile') {
		$widget = mo_turnstile_render_widget($pfx);
		if ($as_table_row) {
			return '<tr><td colspan="2" align="center" style="padding:8px 0;">' . $widget . '</td></tr>';
		}
		return '<div class="mb-3"><div class="d-flex justify-content-center">' . $widget . '</div></div>';
	}

	$cap_file = (defined('CAPCHA_TYPE') && CAPCHA_TYPE == 2) ? 'capcha/val_img.php' : 'capcha/CaptchaSecurityImages.php';
	$cap_w = defined('CAPCHA_WIDTH') ? intval(CAPCHA_WIDTH) : 80;
	$cap_h = defined('CAPCHA_HEIGHT') ? intval(CAPCHA_HEIGHT) : 25;
	$cap_n = defined('CAPCHA_NUM') ? intval(CAPCHA_NUM) : 3;
	$cap_src = $cap_file . '?width=' . $cap_w . '&amp;height=' . $cap_h . '&amp;characters=' . $cap_n;

	if ($as_table_row) {
		return '<tr>'
			. '<td align="right"><img src="' . $cap_src . '" width="' . $cap_w . '" height="' . $cap_h . '" align="absmiddle" alt="CAPTCHA" /></td>'
			. '<td><input name="security_code" type="text" id="' . $pfx . '-code" maxlength="6" style="width:90px" /></td>'
			. '</tr>';
	}

	return '<div class="mb-3">'
		. '<label class="form-label fw-semibold small mb-1" for="' . $pfx . '-code">รหัสยืนยัน (CAPTCHA)</label>'
		. '<div class="mo-captcha-box">'
		. '<img id="' . $pfx . '-cap-img" src="' . $cap_src . '" width="' . $cap_w . '" height="' . $cap_h . '" alt="รหัสยืนยัน CAPTCHA">'
		. '<button type="button" class="btn btn-outline-secondary btn-sm" data-mo-refresh-captcha="' . $pfx . '-cap-img" title="เปลี่ยนรหัสยืนยันใหม่" aria-label="เปลี่ยนรหัสยืนยันใหม่">&#x21bb;</button>'
		. '<input id="' . $pfx . '-code" name="security_code" type="text" class="form-control" maxlength="6" placeholder="กรอกรหัส" autocomplete="off" required>'
		. '</div>'
		. '</div>';
}

function mo_turnstile_verify($token = null, $remote_ip = null) {
	$cfg = mo_turnstile_load_config();
	if (empty($cfg['enabled']) || $cfg['site_key'] === '' || $cfg['secret_key'] === '') {
		return array('ok' => true);
	}
	$resp = ($token !== null) ? trim((string)$token) : trim((string)($_POST['cf-turnstile-response'] ?? ''));
	if ($resp === '') {
		return array('ok' => false, 'error' => 'กรุณายืนยันตัวตน Cloudflare Turnstile ก่อนดำเนินการ');
	}
	$ip = ($remote_ip !== null) ? trim((string)$remote_ip) : mo_sec_client_ip();
	$post_fields = http_build_query(array(
		'secret'   => $cfg['secret_key'],
		'response' => $resp,
		'remoteip' => $ip,
	));
	$url = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
	$raw = false;
	if (function_exists('curl_init')) {
		$ch = curl_init($url);
		curl_setopt($ch, CURLOPT_POST, true);
		curl_setopt($ch, CURLOPT_POSTFIELDS, $post_fields);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_TIMEOUT, 8);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
		$raw = curl_exec($ch);
		curl_close($ch);
	} else {
		$ctx = stream_context_create(array(
			'http' => array(
				'method'  => 'POST',
				'header'  => "Content-Type: application/x-www-form-urlencoded\r\n",
				'content' => $post_fields,
				'timeout' => 8,
			),
		));
		$raw = @file_get_contents($url, false, $ctx);
	}
	$data = is_string($raw) ? @json_decode($raw, true) : null;
	if (is_array($data) && !empty($data['success'])) {
		return array('ok' => true);
	}
	return array('ok' => false, 'error' => 'การยืนยันตัวตน Cloudflare Turnstile ไม่ผ่านหรือหมดอายุ กรุณาลองใหม่อีกครั้ง');
}

function mo_challenge_verify_or_fail() {
	$mode = mo_challenge_mode();
	if ($mode === 'none') return;
	if ($mode === 'turnstile') {
		$res = mo_turnstile_verify();
		if (empty($res['ok'])) {
			$msg = json_encode((string)($res['error'] ?? 'การยืนยันตัวตนไม่ผ่าน'), JSON_UNESCAPED_UNICODE);
			echo "<script>alert({$msg});javascript:history.go(-1);</script>";
			exit();
		}
		return;
	}
	$code = isset($_SESSION['security_code']) ? (string)$_SESSION['security_code'] : '';
	unset($_SESSION['security_code']); //SEC-027: one attempt per code
	$input_code = isset($_POST['security_code']) ? (string)$_POST['security_code'] : '';
	if ($code === '' || $code != $input_code || $input_code === '') {
		echo "<script>alert('!!!! กรุณากรอกโค๊ดให้ถูกต้อง !!!!');javascript:history.go(-1);</script>";
		exit();
	}
}
