<?php
if (preg_match("/security\.in\.php/i", $_SERVER['PHP_SELF'] ?? '')) {
	Header("Location: ../index.php");
	die();
}

function mo_sec_client_ip() {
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
	$is_https = function_exists('mo_is_https')
		? mo_is_https()
		: ((!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') || (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https'));
	if ($is_https) {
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
		if (in_array($ev, array('account_locked', 'upload_blocked', 'access_denied', 'csrf_blocked'), true)) {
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
	$uri = preg_replace('/([?&](?:password|pwd|pass|token|pin|csrf)=)[^&]*/i', '$1[REDACTED]', $uri);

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
			if (preg_match('/pass|pwd|pin|token|csrf|secret|captcha/', $kl)) {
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
 * ตรวจสอบว่าเป็นคำขอแบบ JSON / AJAX หรือไม่
 */
function mo_sec_is_json_request() {
	if (($_GET['mo_ajax'] ?? '') === '1') return true;
	if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower((string)$_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') return true;
	if (strpos((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') !== false) return true;
	$script = strtolower(basename((string)($_SERVER['SCRIPT_NAME'] ?? '')));
	return in_array($script, array('telegram_auth.php', 'social_auth.php', 'apply_stamp.php', 'stamp_info.php', 'tkk1_ref_lookup.php'), true);
}

/**
 * ตรวจสอบ Origin / Referer ให้ตรงกับ Host ของเว็บไซต์นี้ (ป้องกัน Cross-Site Request Forgery)
 */
function mo_sec_same_origin_ok() {
	$raw_host = trim((string)($_SERVER['HTTP_HOST'] ?? ($_SERVER['SERVER_NAME'] ?? '')));
	if ($raw_host === '') return true;
	$cur_host = parse_url('http://' . $raw_host, PHP_URL_HOST);
	if (!is_string($cur_host) || $cur_host === '') return true;
	$cur_host = strtolower($cur_host);

	if (!empty($_SERVER['HTTP_ORIGIN'])) {
		$origin = trim((string)$_SERVER['HTTP_ORIGIN']);
		if (strtolower($origin) === 'null') return false;
		$oh = parse_url($origin, PHP_URL_HOST);
		return is_string($oh) && strtolower($oh) === $cur_host;
	}
	if (!empty($_SERVER['HTTP_REFERER'])) {
		$rh = parse_url((string)$_SERVER['HTTP_REFERER'], PHP_URL_HOST);
		if (is_string($rh) && $rh !== '') {
			return strtolower($rh) === $cur_host;
		}
	}
	return true;
}

/**
 * ปฏิเสธคำขอที่ละเมิด CSRF พร้อมบันทึก Audit Log
 */
function mo_sec_csrf_reject($reason, $http_code = 403) {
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
	mo_sec_audit_log('csrf_blocked', $actor, $reason, $role, 'SECURITY');

	while (ob_get_level() > 0) {
		@ob_end_clean();
	}
	if (!headers_sent()) {
		http_response_code(intval($http_code));
		header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
	}
	if (mo_sec_is_json_request()) {
		if (!headers_sent()) {
			header('Content-Type: application/json; charset=UTF-8');
		}
		echo json_encode(array('ok' => false, 'error' => (string)$reason), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		exit();
	}
	if (!headers_sent()) {
		header('Content-Type: text/html; charset=UTF-8');
	}
	$msg_js = json_encode((string)$reason, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
	echo '<!DOCTYPE html><html lang="th"><head><meta charset="utf-8"><title>403 Forbidden</title></head><body>';
	echo '<script type="text/javascript">alert(' . $msg_js . ');history.back();</script>';
	echo '</body></html>';
	exit();
}

/**
 * Global CSRF Guard สำหรับคำขอ POST ทั้งระบบ
 * - ทุกคำขอ POST ต้องผ่านการตรวจ Same-Origin (Origin/Referer)
 * - คำขอ POST ขณะเข้าสู่ระบบต้องมี CSRF token ที่ถูกต้อง (mo_csrf / csrf_token / X-CSRF-Token / mo_token)
 */
function mo_sec_enforce_csrf() {
	if (PHP_SAPI === 'cli') return;
	if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') return;
	if (session_status() !== PHP_SESSION_ACTIVE) return;

	if (!mo_sec_same_origin_ok()) {
		mo_sec_csrf_reject('ข้ามโดเมน (Origin/Referer ไม่ตรงกับเว็บไซต์นี้)', 403);
	}

	$is_authed = !empty($_SESSION['admin_user']) || !empty($_SESSION['user_user']) || !empty($_SESSION['usersch_user']);
	if (!$is_authed) return;

	// กรณีอัปโหลดไฟล์ใหญ่เกิน post_max_size จน PHP ล้าง $_POST และ $_FILES
	if (empty($_POST) && empty($_FILES) && intval($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
		$script = strtolower(basename((string)($_SERVER['SCRIPT_NAME'] ?? '')));
		if ($script === 'apply_stamp.php') {
			return;
		}
		mo_sec_csrf_reject('ขนาดข้อมูลที่ส่งเกินกว่าที่เซิร์ฟเวอร์กำหนด (post_max_size)', 413);
	}

	$candidates = array(
		$_POST['mo_csrf'] ?? '',
		$_POST['csrf_token'] ?? '',
		$_SERVER['HTTP_X_CSRF_TOKEN'] ?? '',
	);
	if (function_exists('mo_csrf_ok')) {
		foreach ($candidates as $cand) {
			if (is_string($cand) && $cand !== '' && mo_csrf_ok($cand)) {
				return;
			}
		}
	}

	// รองรับฟอร์มเดิมที่ใช้ one-time form token (mo_token) โดยไม่ consume ทิ้ง เพื่อให้โมดูลปลายทางตรวจซ้ำได้
	if (!empty($_POST['mo_token']) && is_string($_POST['mo_token']) && !empty($_SESSION['mo_form_token']) && is_array($_SESSION['mo_form_token'])) {
		$tok = $_POST['mo_token'];
		foreach ($_SESSION['mo_form_token'] as $expected) {
			if (is_string($expected) && $expected !== '' && hash_equals($expected, $tok)) {
				return;
			}
		}
	}

	mo_sec_csrf_reject('โทเคนความปลอดภัย (CSRF) ไม่ถูกต้องหรือหมดอายุ กรุณารีเฟรชหน้าเว็บแล้วลองใหม่อีกครั้ง', 403);
}

