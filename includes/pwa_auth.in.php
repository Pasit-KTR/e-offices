<?php
if (preg_match("/pwa_auth\.in\.php/i", $_SERVER['PHP_SELF'] ?? '')) {
	header("Location: ../index.php");
	die();
}

/**
 * ระบบ Login ค้างเฉพาะโหมดแอป (PWA Standalone) และ Login ด้วยลายนิ้วมือ / ใบหน้า (WebAuthn / Passkey)
 * - เก็บข้อมูลใน Core DB (AUTH_DB_NAME) แบบสร้างตารางอัตโนมัติ (additive-only):
 *   1) `web_pwa_tokens`      : โทเคนอุปกรณ์สำหรับ Login ค้างในโหมด PWA (selector + sha256(validator))
 *   2) `web_user_webauthn`   : Public Key (PEM) ของลายนิ้วมือ / ใบหน้า (WebAuthn / Passkey)
 * - ใช้ Pure PHP + OpenSSL (ไม่ต้องติดตั้งไลบรารีภายนอก)
 */

if (!defined('MO_PWA_COOKIE_NAME')) {
	define('MO_PWA_COOKIE_NAME', 'MO_PWA_DEVICE');
}
if (!defined('MO_PWA_TOKEN_TTL')) {
	define('MO_PWA_TOKEN_TTL', 90 * 86400); // 90 วัน (ต่ออายุอัตโนมัติเมื่อเปิดใช้งาน)
}

/* =========================================================================
 * 1) Base64URL & Utility Helpers
 * ========================================================================= */

function mo_pwa_b64u_encode($bin) {
	return rtrim(strtr(base64_encode((string)$bin), '+/', '-_'), '=');
}

function mo_pwa_b64u_decode($str) {
	$s = strtr((string)$str, '-_', '+/');
	$pad = strlen($s) % 4;
	if ($pad > 0) {
		$s .= str_repeat('=', 4 - $pad);
	}
	$out = base64_decode($s, true);
	return ($out === false) ? '' : $out;
}

function mo_pwa_random_bytes($len = 32) {
	try {
		return random_bytes($len);
	} catch (Exception $e) {
		if (function_exists('openssl_random_pseudo_bytes')) {
			$b = openssl_random_pseudo_bytes($len);
			if ($b !== false) return $b;
		}
		$out = '';
		while (strlen($out) < $len) {
			$out .= hash('sha256', uniqid('mo_pwa_', true) . mt_rand() . microtime(true), true);
		}
		return substr($out, 0, $len);
	}
}

function mo_pwa_detect_device_label($ua = '') {
	$ua = (string)($ua !== '' ? $ua : ($_SERVER['HTTP_USER_AGENT'] ?? ''));
	$os = 'อุปกรณ์';
	if (stripos($ua, 'iPhone') !== false) $os = 'iPhone';
	elseif (stripos($ua, 'iPad') !== false) $os = 'iPad';
	elseif (stripos($ua, 'Android') !== false) $os = 'Android';
	elseif (stripos($ua, 'Windows') !== false) $os = 'Windows';
	elseif (stripos($ua, 'Macintosh') !== false || stripos($ua, 'Mac OS') !== false) $os = 'Mac';
	elseif (stripos($ua, 'Linux') !== false) $os = 'Linux';

	$br = '';
	if (stripos($ua, 'Edg/') !== false) $br = 'Edge';
	elseif (stripos($ua, 'Brave') !== false) $br = 'Brave';
	elseif (stripos($ua, 'Chrome/') !== false && stripos($ua, 'Chromium') === false) $br = 'Chrome';
	elseif (stripos($ua, 'Safari/') !== false && stripos($ua, 'Chrome/') === false) $br = 'Safari';
	elseif (stripos($ua, 'Firefox/') !== false) $br = 'Firefox';

	return $br !== '' ? ($os . ' (' . $br . ')') : $os;
}

function mo_pwa_get_rp_id() {
	$host = '';
	if (!empty($_SERVER['HTTP_HOST'])) {
		$host = strtolower(trim((string)$_SERVER['HTTP_HOST']));
	} elseif (!empty($_SERVER['SERVER_NAME'])) {
		$host = strtolower(trim((string)$_SERVER['SERVER_NAME']));
	}
	// ตัดพอร์ตออก (เช่น localhost:8080 -> localhost)
	if (strpos($host, ':') !== false && substr($host, 0, 1) !== '[') {
		$host = explode(':', $host, 2)[0];
	}
	return $host !== '' ? $host : 'localhost';
}

function mo_pwa_get_origin() {
	$scheme = (function_exists('mo_is_https') && mo_is_https()) ? 'https' : 'http';
	$host = !empty($_SERVER['HTTP_HOST']) ? trim((string)$_SERVER['HTTP_HOST']) : mo_pwa_get_rp_id();
	return $scheme . '://' . $host;
}

/* =========================================================================
 * 2) Core DB Connection & Auto-Schema (Additive-only)
 * ========================================================================= */

function mo_pwa_db_connect() {
	if (function_exists('mo_telegram_db_connect')) {
		return mo_telegram_db_connect();
	}
	return null;
}

function mo_pwa_sql_str($str, $link = null) {
	if (function_exists('mo_telegram_sql_str')) {
		return mo_telegram_sql_str($str, $link);
	}
	if ($link instanceof mysqli) {
		return mysqli_real_escape_string($link, (string)$str);
	}
	return addslashes((string)$str);
}

function mo_pwa_ensure_schema() {
	static $ensured = false;
	if ($ensured) return true;
	$link = mo_pwa_db_connect();
	if (!$link) return false;

	$sql1 = "CREATE TABLE IF NOT EXISTS `web_pwa_tokens` (
		`id` INT NOT NULL AUTO_INCREMENT,
		`account_type` ENUM('user','usersch') NOT NULL DEFAULT 'user',
		`user_id` INT NOT NULL,
		`username` VARCHAR(100) NOT NULL DEFAULT '',
		`selector` CHAR(32) NOT NULL,
		`validator_hash` CHAR(64) NOT NULL,
		`device_label` VARCHAR(160) NOT NULL DEFAULT '',
		`ip_address` VARCHAR(64) NOT NULL DEFAULT '',
		`created_at` INT NOT NULL DEFAULT 0,
		`last_used_at` INT NOT NULL DEFAULT 0,
		`expires_at` INT NOT NULL DEFAULT 0,
		PRIMARY KEY (`id`),
		UNIQUE KEY `uq_selector` (`selector`),
		KEY `idx_acct_user` (`account_type`, `user_id`),
		KEY `idx_expires` (`expires_at`)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

	$sql2 = "CREATE TABLE IF NOT EXISTS `web_user_webauthn` (
		`id` INT NOT NULL AUTO_INCREMENT,
		`account_type` ENUM('user','usersch') NOT NULL DEFAULT 'user',
		`user_id` INT NOT NULL,
		`username` VARCHAR(100) NOT NULL DEFAULT '',
		`credential_id` VARCHAR(255) NOT NULL,
		`public_key_pem` TEXT NOT NULL,
		`alg` INT NOT NULL DEFAULT -7,
		`sign_count` INT UNSIGNED NOT NULL DEFAULT 0,
		`device_name` VARCHAR(160) NOT NULL DEFAULT '',
		`created_at` INT NOT NULL DEFAULT 0,
		`last_used_at` INT NOT NULL DEFAULT 0,
		PRIMARY KEY (`id`),
		UNIQUE KEY `uq_credential_id` (`credential_id`),
		KEY `idx_acct_user` (`account_type`, `user_id`)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

	$ok1 = @mysqli_query($link, $sql1);
	$ok2 = @mysqli_query($link, $sql2);
	if ($ok1 && $ok2) {
		$ensured = true;
		return true;
	}
	return false;
}

/* =========================================================================
 * 3) PWA Persistent Login Token (เฉพาะโหมดแอป PWA Standalone)
 * ========================================================================= */

function mo_pwa_set_cookie($value, $expires) {
	if (headers_sent()) return;
	$secure = function_exists('mo_is_https') ? mo_is_https() : false;
	$opts = array(
		'expires'  => intval($expires),
		'path'     => '/',
		'secure'   => $secure,
		'httponly' => true,
		'samesite' => 'Lax',
	);
	@setcookie(MO_PWA_COOKIE_NAME, (string)$value, $opts);
	if ($value === '' || $expires < time()) {
		unset($_COOKIE[MO_PWA_COOKIE_NAME]);
	} else {
		$_COOKIE[MO_PWA_COOKIE_NAME] = (string)$value;
	}
}

function mo_pwa_parse_cookie() {
	$raw = isset($_COOKIE[MO_PWA_COOKIE_NAME]) ? trim((string)$_COOKIE[MO_PWA_COOKIE_NAME]) : '';
	if ($raw === '' || strpos($raw, ':') === false) return null;
	$parts = explode(':', $raw, 2);
	$selector = trim($parts[0]);
	$validator = trim($parts[1]);
	if (!preg_match('/^[a-f0-9]{32}$/i', $selector) || !preg_match('/^[a-f0-9]{64}$/i', $validator)) {
		return null;
	}
	return array('selector' => strtolower($selector), 'validator' => strtolower($validator));
}

function mo_pwa_issue_token($account_type, $user_id, $username = '', $device_label = '') {
	$acct = ($account_type === 'usersch') ? 'usersch' : 'user';
	$uid  = intval($user_id);
	if ($uid <= 0 || !mo_pwa_ensure_schema()) return false;
	$link = mo_pwa_db_connect();
	if (!$link) return false;

	// ลบโทเคนเดิมของเครื่องนี้ก่อน (ถ้ามี) เพื่อไม่ให้ซ้ำซ้อน
	$cur = mo_pwa_parse_cookie();
	if ($cur) {
		@mysqli_query($link, "DELETE FROM `web_pwa_tokens` WHERE `selector`='" . mo_pwa_sql_str($cur['selector'], $link) . "'");
	}

	$now = time();
	$exp = $now + MO_PWA_TOKEN_TTL;
	$selector  = bin2hex(mo_pwa_random_bytes(16)); // 32 hex
	$validator = bin2hex(mo_pwa_random_bytes(32)); // 64 hex
	$vhash     = hash('sha256', $validator);
	$label     = trim((string)$device_label);
	if ($label === '') $label = mo_pwa_detect_device_label();
	$label     = mb_substr($label, 0, 150, 'UTF-8');
	$ip        = function_exists('mo_sec_client_ip') ? (string)mo_sec_client_ip() : (string)($_SERVER['REMOTE_ADDR'] ?? '');

	$sql = "INSERT INTO `web_pwa_tokens`
		(`account_type`,`user_id`,`username`,`selector`,`validator_hash`,`device_label`,`ip_address`,`created_at`,`last_used_at`,`expires_at`)
		VALUES (
			'" . mo_pwa_sql_str($acct, $link) . "',
			'" . $uid . "',
			'" . mo_pwa_sql_str((string)$username, $link) . "',
			'" . mo_pwa_sql_str($selector, $link) . "',
			'" . mo_pwa_sql_str($vhash, $link) . "',
			'" . mo_pwa_sql_str($label, $link) . "',
			'" . mo_pwa_sql_str($ip, $link) . "',
			'" . $now . "',
			'" . $now . "',
			'" . $exp . "'
		)";
	if (!@mysqli_query($link, $sql)) {
		return false;
	}

	// เก็บกวาดโทเคนหมดอายุเป็นระยะ
	@mysqli_query($link, "DELETE FROM `web_pwa_tokens` WHERE `expires_at` < '" . $now . "'");

	mo_pwa_set_cookie($selector . ':' . $validator, $exp);
	if (session_status() === PHP_SESSION_ACTIVE) {
		$_SESSION['mo_pwa_persistent'] = true;
		$_SESSION['mo_pwa_selector']   = $selector;
	}
	return true;
}

function mo_pwa_restore_from_cookie() {
	$parsed = mo_pwa_parse_cookie();
	if (!$parsed) {
		return array('ok' => false, 'reason' => 'no_token');
	}
	if (!mo_pwa_ensure_schema()) {
		return array('ok' => false, 'reason' => 'db_error');
	}
	$link = mo_pwa_db_connect();
	if (!$link) {
		return array('ok' => false, 'reason' => 'db_error');
	}

	$now = time();
	$sel_esc = mo_pwa_sql_str($parsed['selector'], $link);
	$res = @mysqli_query($link, "SELECT * FROM `web_pwa_tokens` WHERE `selector`='" . $sel_esc . "' LIMIT 1");
	$row = $res ? mysqli_fetch_assoc($res) : null;
	if ($res) mysqli_free_result($res);

	if (!$row || intval($row['expires_at']) < $now) {
		if ($row) {
			@mysqli_query($link, "DELETE FROM `web_pwa_tokens` WHERE `id`='" . intval($row['id']) . "'");
		}
		mo_pwa_set_cookie('', $now - 3600);
		return array('ok' => false, 'reason' => 'expired');
	}

	$calc_hash = hash('sha256', $parsed['validator']);
	if (!hash_equals((string)$row['validator_hash'], $calc_hash)) {
		// โทเคนไม่ตรงกัน — ลบทิ้งเพื่อป้องกันการเดา/ขโมยโทเคน
		@mysqli_query($link, "DELETE FROM `web_pwa_tokens` WHERE `id`='" . intval($row['id']) . "'");
		mo_pwa_set_cookie('', $now - 3600);
		return array('ok' => false, 'reason' => 'invalid');
	}

	$acct = ($row['account_type'] === 'usersch') ? 'usersch' : 'user';
	$uid  = intval($row['user_id']);
	$user_row = function_exists('mo_telegram_fetch_active_account') ? mo_telegram_fetch_active_account($acct, $uid) : null;
	if (!$user_row || empty($user_row['id'])) {
		@mysqli_query($link, "DELETE FROM `web_pwa_tokens` WHERE `id`='" . intval($row['id']) . "'");
		mo_pwa_set_cookie('', $now - 3600);
		return array('ok' => false, 'reason' => 'inactive');
	}

	$uname = (string)($user_row['username'] ?? '');
	if (function_exists('mo_sec_login_check_locked')) {
		$lock_st = mo_sec_login_check_locked('login', $uname);
		if (!empty($lock_st['locked'])) {
			return array('ok' => false, 'reason' => 'locked');
		}
	}

	// หมุน validator ใหม่ (Token Rotation) และต่ออายุ 90 วัน
	$new_validator = bin2hex(mo_pwa_random_bytes(32));
	$new_vhash     = hash('sha256', $new_validator);
	$new_exp       = $now + MO_PWA_TOKEN_TTL;
	$ip            = function_exists('mo_sec_client_ip') ? (string)mo_sec_client_ip() : (string)($_SERVER['REMOTE_ADDR'] ?? '');

	@mysqli_query(
		$link,
		"UPDATE `web_pwa_tokens`
		 SET `validator_hash`='" . mo_pwa_sql_str($new_vhash, $link) . "',
		     `last_used_at`='" . $now . "',
		     `expires_at`='" . $new_exp . "',
		     `ip_address`='" . mo_pwa_sql_str($ip, $link) . "'
		 WHERE `id`='" . intval($row['id']) . "'"
	);

	// สร้าง Session ให้เหมือนการเข้าสู่ระบบปกติ
	if (function_exists('mo_telegram_complete_login')) {
		mo_telegram_complete_login($acct, $user_row);
	}
	$_SESSION['mo_pwa_persistent'] = true;
	$_SESSION['mo_pwa_selector']   = $parsed['selector'];
	$_SESSION['mo_last_activity']  = $now;
	mo_pwa_set_cookie($parsed['selector'] . ':' . $new_validator, $new_exp);

	if (function_exists('mo_sec_audit_log')) {
		mo_sec_audit_log('pwa_auto_login', $uname, 'กู้คืนเซสชันอัตโนมัติในโหมดแอป (PWA)', $acct);
	}

	return array(
		'ok'           => true,
		'account_type' => $acct,
		'username'     => $uname,
	);
}

function mo_pwa_revoke_current_cookie() {
	$parsed = mo_pwa_parse_cookie();
	if ($parsed && mo_pwa_ensure_schema()) {
		$link = mo_pwa_db_connect();
		if ($link) {
			@mysqli_query($link, "DELETE FROM `web_pwa_tokens` WHERE `selector`='" . mo_pwa_sql_str($parsed['selector'], $link) . "'");
		}
	}
	mo_pwa_set_cookie('', time() - 3600);
	if (session_status() === PHP_SESSION_ACTIVE) {
		unset($_SESSION['mo_pwa_persistent'], $_SESSION['mo_pwa_selector']);
	}
}

function mo_pwa_list_user_tokens($account_type, $user_id) {
	$out = array();
	if (!mo_pwa_ensure_schema()) return $out;
	$link = mo_pwa_db_connect();
	if (!$link) return $out;
	$acct = ($account_type === 'usersch') ? 'usersch' : 'user';
	$uid  = intval($user_id);
	$now  = time();
	$cur  = mo_pwa_parse_cookie();
	$cur_sel = $cur ? $cur['selector'] : '';

	$sql = "SELECT `id`,`selector`,`device_label`,`ip_address`,`created_at`,`last_used_at`,`expires_at`
		FROM `web_pwa_tokens`
		WHERE `account_type`='" . mo_pwa_sql_str($acct, $link) . "' AND `user_id`='" . $uid . "' AND `expires_at` >= '" . $now . "'
		ORDER BY `last_used_at` DESC, `id` DESC";
	$res = @mysqli_query($link, $sql);
	if ($res) {
		while ($r = mysqli_fetch_assoc($res)) {
			$r['is_current'] = ($cur_sel !== '' && hash_equals($cur_sel, (string)$r['selector']));
			unset($r['selector']);
			$out[] = $r;
		}
		mysqli_free_result($res);
	}
	return $out;
}

function mo_pwa_revoke_user_token($account_type, $user_id, $token_id = 0) {
	if (!mo_pwa_ensure_schema()) return false;
	$link = mo_pwa_db_connect();
	if (!$link) return false;
	$acct = ($account_type === 'usersch') ? 'usersch' : 'user';
	$uid  = intval($user_id);
	$tid  = intval($token_id);
	$cur  = mo_pwa_parse_cookie();

	if ($tid > 0) {
		$q = @mysqli_query($link, "SELECT `selector` FROM `web_pwa_tokens` WHERE `id`='" . $tid . "' AND `account_type`='" . mo_pwa_sql_str($acct, $link) . "' AND `user_id`='" . $uid . "' LIMIT 1");
		$row = $q ? mysqli_fetch_assoc($q) : null;
		if ($q) mysqli_free_result($q);
		if (!$row) return false;
		@mysqli_query($link, "DELETE FROM `web_pwa_tokens` WHERE `id`='" . $tid . "'");
		if ($cur && hash_equals($cur['selector'], (string)$row['selector'])) {
			mo_pwa_set_cookie('', time() - 3600);
			if (session_status() === PHP_SESSION_ACTIVE) {
				unset($_SESSION['mo_pwa_persistent'], $_SESSION['mo_pwa_selector']);
			}
		}
		return true;
	}

	// ลบทั้งหมดของบัญชีนี้
	@mysqli_query($link, "DELETE FROM `web_pwa_tokens` WHERE `account_type`='" . mo_pwa_sql_str($acct, $link) . "' AND `user_id`='" . $uid . "'");
	mo_pwa_set_cookie('', time() - 3600);
	if (session_status() === PHP_SESSION_ACTIVE) {
		unset($_SESSION['mo_pwa_persistent'], $_SESSION['mo_pwa_selector']);
	}
	return true;
}

/* =========================================================================
 * 4) Minimal CBOR Decoder & COSE -> PEM Converter (Pure PHP for WebAuthn)
 * ========================================================================= */

function mo_cbor_decode($bytes, &$offset = 0) {
	$len = strlen($bytes);
	if ($offset >= $len) {
		throw new Exception('CBOR unexpected EOF');
	}
	$initial = ord($bytes[$offset++]);
	$major   = $initial >> 5;
	$info    = $initial & 0x1f;

	$readUint = function ($ai) use ($bytes, &$offset, $len) {
		if ($ai < 24) return $ai;
		if ($ai === 24) {
			if ($offset + 1 > $len) throw new Exception('CBOR EOF');
			return ord($bytes[$offset++]);
		}
		if ($ai === 25) {
			if ($offset + 2 > $len) throw new Exception('CBOR EOF');
			$v = unpack('n', substr($bytes, $offset, 2))[1];
			$offset += 2;
			return $v;
		}
		if ($ai === 26) {
			if ($offset + 4 > $len) throw new Exception('CBOR EOF');
			$v = unpack('N', substr($bytes, $offset, 4))[1];
			$offset += 4;
			return $v;
		}
		if ($ai === 27) {
			if ($offset + 8 > $len) throw new Exception('CBOR EOF');
			$hi = unpack('N', substr($bytes, $offset, 4))[1];
			$lo = unpack('N', substr($bytes, $offset + 4, 4))[1];
			$offset += 8;
			return ($hi * 4294967296) + $lo;
		}
		throw new Exception('CBOR unsupported length info: ' . $ai);
	};

	switch ($major) {
		case 0: // unsigned int
			return $readUint($info);
		case 1: // negative int
			return -1 - $readUint($info);
		case 2: // byte string
			$n = $readUint($info);
			if ($offset + $n > $len) throw new Exception('CBOR byte string EOF');
			$val = substr($bytes, $offset, $n);
			$offset += $n;
			return $val;
		case 3: // text string
			$n = $readUint($info);
			if ($offset + $n > $len) throw new Exception('CBOR text string EOF');
			$val = substr($bytes, $offset, $n);
			$offset += $n;
			return $val;
		case 4: // array
			$n = $readUint($info);
			$arr = array();
			for ($i = 0; $i < $n; $i++) {
				$arr[] = mo_cbor_decode($bytes, $offset);
			}
			return $arr;
		case 5: // map
			$n = $readUint($info);
			$map = array();
			for ($i = 0; $i < $n; $i++) {
				$k = mo_cbor_decode($bytes, $offset);
				$v = mo_cbor_decode($bytes, $offset);
				$map[$k] = $v;
			}
			return $map;
		case 6: // tag
			$readUint($info);
			return mo_cbor_decode($bytes, $offset);
		case 7: // simple / float
			if ($info === 20) return false;
			if ($info === 21) return true;
			if ($info === 22 || $info === 23) return null;
			if ($info === 25) { $offset += 2; return 0.0; }
			if ($info === 26) { $offset += 4; return 0.0; }
			if ($info === 27) { $offset += 8; return 0.0; }
			return null;
	}
	throw new Exception('CBOR unsupported major type');
}

function mo_asn1_len($len) {
	if ($len < 128) return chr($len);
	$temp = ltrim(pack('N', $len), "\x00");
	return chr(0x80 | strlen($temp)) . $temp;
}

function mo_asn1_seq($body) {
	return "\x30" . mo_asn1_len(strlen($body)) . $body;
}

function mo_asn1_int($bin) {
	$bin = ltrim($bin, "\x00");
	if ($bin === '' || (ord($bin[0]) & 0x80)) {
		$bin = "\x00" . $bin;
	}
	return "\x02" . mo_asn1_len(strlen($bin)) . $bin;
}

function mo_asn1_bitstring($bin) {
	return "\x03" . mo_asn1_len(strlen($bin) + 1) . "\x00" . $bin;
}

function mo_cose_key_to_pem($cose) {
	if (!is_array($cose)) {
		throw new Exception('Invalid COSE key');
	}
	$kty = intval($cose[1] ?? 0);
	$alg = intval($cose[3] ?? 0);

	// EC2 (P-256 / ES256: kty=2, alg=-7, crv=1)
	if ($kty === 2 && isset($cose[-2], $cose[-3])) {
		$crv = intval($cose[-1] ?? 0);
		if ($crv !== 1) {
			throw new Exception('Unsupported EC curve: ' . $crv);
		}
		$x = str_pad((string)$cose[-2], 32, "\x00", STR_PAD_LEFT);
		$y = str_pad((string)$cose[-3], 32, "\x00", STR_PAD_LEFT);
		// SubjectPublicKeyInfo header for P-256 (id-ecPublicKey + prime256v1)
		$algId = "\x30\x13\x06\x07\x2a\x86\x48\xce\x3d\x02\x01\x06\x08\x2a\x86\x48\xce\x3d\x03\x01\x07";
		$der   = mo_asn1_seq($algId . mo_asn1_bitstring("\x04" . $x . $y));
		$pem   = "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n";
		return array('pem' => $pem, 'alg' => ($alg !== 0 ? $alg : -7));
	}

	// RSA (RS256: kty=3, alg=-257)
	if ($kty === 3 && isset($cose[-1], $cose[-2])) {
		$n = (string)$cose[-1];
		$e = (string)$cose[-2];
		$rsaPub = mo_asn1_seq(mo_asn1_int($n) . mo_asn1_int($e));
		// rsaEncryption OID + NULL
		$algId  = "\x30\x0d\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00";
		$der    = mo_asn1_seq($algId . mo_asn1_bitstring($rsaPub));
		$pem    = "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n";
		return array('pem' => $pem, 'alg' => ($alg !== 0 ? $alg : -257));
	}

	throw new Exception('Unsupported COSE key type: ' . $kty);
}

/* =========================================================================
 * 5) WebAuthn (Fingerprint / Face ID / Passkey) Operations
 * ========================================================================= */

function mo_webauthn_list_credentials($account_type, $user_id) {
	$out = array();
	if (!mo_pwa_ensure_schema()) return $out;
	$link = mo_pwa_db_connect();
	if (!$link) return $out;
	$acct = ($account_type === 'usersch') ? 'usersch' : 'user';
	$uid  = intval($user_id);

	$sql = "SELECT `id`,`credential_id`,`device_name`,`created_at`,`last_used_at`
		FROM `web_user_webauthn`
		WHERE `account_type`='" . mo_pwa_sql_str($acct, $link) . "' AND `user_id`='" . $uid . "'
		ORDER BY `last_used_at` DESC, `id` DESC";
	$res = @mysqli_query($link, $sql);
	if ($res) {
		while ($r = mysqli_fetch_assoc($res)) {
			$out[] = $r;
		}
		mysqli_free_result($res);
	}
	return $out;
}

function mo_webauthn_has_any_credentials() {
	if (!mo_pwa_ensure_schema()) return false;
	$link = mo_pwa_db_connect();
	if (!$link) return false;
	$res = @mysqli_query($link, "SELECT 1 FROM `web_user_webauthn` LIMIT 1");
	if (!$res) return false;
	$has = (mysqli_num_rows($res) > 0);
	mysqli_free_result($res);
	return $has;
}

function mo_webauthn_delete_credential($account_type, $user_id, $cred_row_id) {
	if (!mo_pwa_ensure_schema()) return false;
	$link = mo_pwa_db_connect();
	if (!$link) return false;
	$acct = ($account_type === 'usersch') ? 'usersch' : 'user';
	$uid  = intval($user_id);
	$cid  = intval($cred_row_id);
	if ($uid <= 0 || $cid <= 0) return false;
	@mysqli_query($link, "DELETE FROM `web_user_webauthn` WHERE `id`='" . $cid . "' AND `account_type`='" . mo_pwa_sql_str($acct, $link) . "' AND `user_id`='" . $uid . "'");
	return (mysqli_affected_rows($link) > 0);
}

function mo_webauthn_begin_register($account_type, $user_id, $username, $display_name = '') {
	$acct = ($account_type === 'usersch') ? 'usersch' : 'user';
	$uid  = intval($user_id);
	if ($uid <= 0) {
		return array('ok' => false, 'error' => 'ไม่พบข้อมูลบัญชีผู้ใช้');
	}
	$challenge = mo_pwa_b64u_encode(mo_pwa_random_bytes(32));
	$_SESSION['mo_webauthn_reg'] = array(
		'challenge'    => $challenge,
		'account_type' => $acct,
		'user_id'      => $uid,
		'username'     => (string)$username,
		'created_at'   => time(),
	);

	$existing = mo_webauthn_list_credentials($acct, $uid);
	$exclude = array();
	foreach ($existing as $ex) {
		$exclude[] = array(
			'type' => 'public-key',
			'id'   => (string)$ex['credential_id'],
		);
	}

	$rp_id = mo_pwa_get_rp_id();
	$disp  = trim((string)$display_name);
	if ($disp === '') $disp = (string)$username;

	return array(
		'ok' => true,
		'publicKey' => array(
			'challenge' => $challenge,
			'rp' => array(
				'name' => 'E-Office สารบรรณอิเล็กทรอนิกส์',
				'id'   => $rp_id,
			),
			'user' => array(
				'id'          => mo_pwa_b64u_encode($acct . ':' . $uid),
				'name'        => (string)$username,
				'displayName' => $disp,
			),
			'pubKeyCredParams' => array(
				array('type' => 'public-key', 'alg' => -7),   // ES256
				array('type' => 'public-key', 'alg' => -257), // RS256
			),
			'timeout' => 60000,
			'attestation' => 'none',
			'excludeCredentials' => $exclude,
			'authenticatorSelection' => array(
				'authenticatorAttachment' => 'platform',
				'residentKey'             => 'required',
				'requireResidentKey'      => true,
				'userVerification'        => 'required',
			),
		),
	);
}

function mo_webauthn_finish_register($payload) {
	$sess = isset($_SESSION['mo_webauthn_reg']) && is_array($_SESSION['mo_webauthn_reg']) ? $_SESSION['mo_webauthn_reg'] : null;
	unset($_SESSION['mo_webauthn_reg']);

	if (!$sess || (time() - intval($sess['created_at'] ?? 0)) > 300) {
		return array('ok' => false, 'error' => 'เซสชันการลงทะเบียนลายนิ้วมือหมดอายุ กรุณาลองใหม่อีกครั้ง');
	}
	if (!mo_pwa_ensure_schema()) {
		return array('ok' => false, 'error' => 'ไม่สามารถเชื่อมต่อฐานข้อมูลได้');
	}

	$clientDataRaw = mo_pwa_b64u_decode((string)($payload['clientDataJSON'] ?? ''));
	$attestObjRaw  = mo_pwa_b64u_decode((string)($payload['attestationObject'] ?? ''));
	if ($clientDataRaw === '' || $attestObjRaw === '') {
		return array('ok' => false, 'error' => 'ข้อมูลจากอุปกรณ์ไม่ครบถ้วน');
	}

	$clientData = @json_decode($clientDataRaw, true);
	if (!is_array($clientData)) {
		return array('ok' => false, 'error' => 'ข้อมูล clientDataJSON ไม่ถูกต้อง');
	}
	if (($clientData['type'] ?? '') !== 'webauthn.create') {
		return array('ok' => false, 'error' => 'ประเภทคำขอไม่ถูกต้อง');
	}
	if (!hash_equals((string)$sess['challenge'], (string)($clientData['challenge'] ?? ''))) {
		return array('ok' => false, 'error' => 'Challenge ไม่ตรงกัน');
	}
	$expected_origin = mo_pwa_get_origin();
	if (strtolower((string)($clientData['origin'] ?? '')) !== strtolower($expected_origin)) {
		return array('ok' => false, 'error' => 'Origin ไม่ตรงกับเว็บไซต์นี้');
	}

	try {
		$off = 0;
		$attObj = mo_cbor_decode($attestObjRaw, $off);
		if (!is_array($attObj) || empty($attObj['authData'])) {
			throw new Exception('ไม่พบ authData');
		}
		$authData = (string)$attObj['authData'];
		if (strlen($authData) < 55) {
			throw new Exception('authData สั้นเกินไป');
		}

		$rpIdHash = substr($authData, 0, 32);
		$expectedRpHash = hash('sha256', mo_pwa_get_rp_id(), true);
		if (!hash_equals($expectedRpHash, $rpIdHash)) {
			throw new Exception('rpIdHash ไม่ตรงกัน');
		}

		$flags = ord($authData[32]);
		$up = ($flags & 0x01) !== 0; // User Present
		$at = ($flags & 0x40) !== 0; // Attested Credential Data included
		if (!$up || !$at) {
			throw new Exception('ไม่พบข้อมูลคีย์ยืนยันตัวตนจากอุปกรณ์');
		}

		$signCount = unpack('N', substr($authData, 33, 4))[1];
		// Bytes 37..52 = AAGUID (16 bytes), Bytes 53..54 = credIdLen (uint16 BE)
		$credIdLen = unpack('n', substr($authData, 53, 2))[1];
		if ($credIdLen <= 0 || strlen($authData) < 55 + $credIdLen) {
			throw new Exception('ความยาว Credential ID ไม่ถูกต้อง');
		}
		$credIdBin = substr($authData, 55, $credIdLen);
		$credIdB64 = mo_pwa_b64u_encode($credIdBin);

		$coseOffset = 55 + $credIdLen;
		$coseKey = mo_cbor_decode($authData, $coseOffset);
		$pubInfo = mo_cose_key_to_pem($coseKey);

		// ทดสอบว่า OpenSSL อ่าน Public Key PEM ได้จริง
		$pkey = @openssl_pkey_get_public($pubInfo['pem']);
		if ($pkey === false) {
			throw new Exception('รูปแบบ Public Key ไม่รองรับ');
		}
	} catch (Exception $e) {
		return array('ok' => false, 'error' => 'ตรวจสอบข้อมูลลายนิ้วมือไม่ผ่าน: ' . $e->getMessage());
	}

	$link = mo_pwa_db_connect();
	if (!$link) {
		return array('ok' => false, 'error' => 'ไม่สามารถเชื่อมต่อฐานข้อมูลได้');
	}

	$devName = trim((string)($payload['device_name'] ?? ''));
	if ($devName === '') {
		$devName = mo_pwa_detect_device_label();
	}
	$devName = mb_substr($devName, 0, 150, 'UTF-8');
	$now = time();

	$sql = "INSERT INTO `web_user_webauthn`
		(`account_type`,`user_id`,`username`,`credential_id`,`public_key_pem`,`alg`,`sign_count`,`device_name`,`created_at`,`last_used_at`)
		VALUES (
			'" . mo_pwa_sql_str($sess['account_type'], $link) . "',
			'" . intval($sess['user_id']) . "',
			'" . mo_pwa_sql_str($sess['username'], $link) . "',
			'" . mo_pwa_sql_str($credIdB64, $link) . "',
			'" . mo_pwa_sql_str($pubInfo['pem'], $link) . "',
			'" . intval($pubInfo['alg']) . "',
			'" . intval($signCount) . "',
			'" . mo_pwa_sql_str($devName, $link) . "',
			'" . $now . "',
			'" . $now . "'
		)
		ON DUPLICATE KEY UPDATE
			`public_key_pem`=VALUES(`public_key_pem`),
			`alg`=VALUES(`alg`),
			`sign_count`=VALUES(`sign_count`),
			`device_name`=VALUES(`device_name`),
			`last_used_at`=VALUES(`last_used_at`)";

	if (!@mysqli_query($link, $sql)) {
		return array('ok' => false, 'error' => 'ไม่สามารถบันทึกข้อมูลลายนิ้วมือลงฐานข้อมูลได้');
	}

	if (function_exists('mo_sec_audit_log')) {
		mo_sec_audit_log('webauthn_register', $sess['username'], 'ลงทะเบียนลายนิ้วมือ/ใบหน้า: ' . $devName, $sess['account_type']);
	}

	return array(
		'ok'            => true,
		'credential_id' => $credIdB64,
		'device_name'   => $devName,
	);
}

function mo_webauthn_begin_login($username_hint = '') {
	if (!mo_pwa_ensure_schema()) {
		return array('ok' => false, 'error' => 'ไม่สามารถเชื่อมต่อฐานข้อมูลได้');
	}
	$challenge = mo_pwa_b64u_encode(mo_pwa_random_bytes(32));
	$_SESSION['mo_webauthn_auth'] = array(
		'challenge'  => $challenge,
		'created_at' => time(),
	);

	$allow = array();
	$u = trim((string)$username_hint);
	if ($u !== '') {
		$link = mo_pwa_db_connect();
		if ($link) {
			$res = @mysqli_query($link, "SELECT `credential_id` FROM `web_user_webauthn` WHERE `username`='" . mo_pwa_sql_str($u, $link) . "'");
			if ($res) {
				while ($r = mysqli_fetch_assoc($res)) {
					$allow[] = array('type' => 'public-key', 'id' => (string)$r['credential_id']);
				}
				mysqli_free_result($res);
			}
		}
	}

	$pk = array(
		'challenge'        => $challenge,
		'rpId'             => mo_pwa_get_rp_id(),
		'timeout'          => 60000,
		'userVerification' => 'required',
	);
	if (!empty($allow)) {
		$pk['allowCredentials'] = $allow;
	}

	return array('ok' => true, 'publicKey' => $pk);
}

function mo_webauthn_finish_login($payload) {
	$sess = isset($_SESSION['mo_webauthn_auth']) && is_array($_SESSION['mo_webauthn_auth']) ? $_SESSION['mo_webauthn_auth'] : null;
	unset($_SESSION['mo_webauthn_auth']);

	if (!$sess || (time() - intval($sess['created_at'] ?? 0)) > 300) {
		return array('ok' => false, 'error' => 'เซสชันการยืนยันลายนิ้วมือหมดอายุ กรุณาลองใหม่อีกครั้ง');
	}
	if (!mo_pwa_ensure_schema()) {
		return array('ok' => false, 'error' => 'ไม่สามารถเชื่อมต่อฐานข้อมูลได้');
	}
	$link = mo_pwa_db_connect();
	if (!$link) {
		return array('ok' => false, 'error' => 'ไม่สามารถเชื่อมต่อฐานข้อมูลได้');
	}

	$credId        = trim((string)($payload['id'] ?? ''));
	$clientDataRaw = mo_pwa_b64u_decode((string)($payload['clientDataJSON'] ?? ''));
	$authDataRaw   = mo_pwa_b64u_decode((string)($payload['authenticatorData'] ?? ''));
	$sigRaw        = mo_pwa_b64u_decode((string)($payload['signature'] ?? ''));

	if ($credId === '' || $clientDataRaw === '' || $authDataRaw === '' || $sigRaw === '') {
		return array('ok' => false, 'error' => 'ข้อมูลยืนยันตัวตนไม่ครบถ้วน');
	}

	$res = @mysqli_query($link, "SELECT * FROM `web_user_webauthn` WHERE `credential_id`='" . mo_pwa_sql_str($credId, $link) . "' LIMIT 1");
	$cred = $res ? mysqli_fetch_assoc($res) : null;
	if ($res) mysqli_free_result($res);

	if (!$cred) {
		return array('ok' => false, 'error' => 'ไม่พบข้อมูลลายนิ้วมือนี้ในระบบ กรุณาเข้าสู่ระบบด้วยรหัสผ่านแล้วผูกอุปกรณ์ใหม่ในหน้า "แก้ไขข้อมูลส่วนตัว"');
	}

	$clientData = @json_decode($clientDataRaw, true);
	if (!is_array($clientData)) {
		return array('ok' => false, 'error' => 'ข้อมูล clientDataJSON ไม่ถูกต้อง');
	}
	if (($clientData['type'] ?? '') !== 'webauthn.get') {
		return array('ok' => false, 'error' => 'ประเภทคำขอไม่ถูกต้อง');
	}
	if (!hash_equals((string)$sess['challenge'], (string)($clientData['challenge'] ?? ''))) {
		return array('ok' => false, 'error' => 'Challenge ไม่ตรงกัน');
	}
	if (strtolower((string)($clientData['origin'] ?? '')) !== strtolower(mo_pwa_get_origin())) {
		return array('ok' => false, 'error' => 'Origin ไม่ตรงกับเว็บไซต์นี้');
	}

	if (strlen($authDataRaw) < 37) {
		return array('ok' => false, 'error' => 'ข้อมูล authenticatorData ไม่ถูกต้อง');
	}
	$rpIdHash = substr($authDataRaw, 0, 32);
	if (!hash_equals(hash('sha256', mo_pwa_get_rp_id(), true), $rpIdHash)) {
		return array('ok' => false, 'error' => 'rpIdHash ไม่ตรงกัน');
	}
	$flags = ord($authDataRaw[32]);
	$up = ($flags & 0x01) !== 0;
	$uv = ($flags & 0x04) !== 0;
	if (!$up || !$uv) {
		return array('ok' => false, 'error' => 'การยืนยันตัวตนด้วยลายนิ้วมือ/ใบหน้าไม่สมบูรณ์');
	}

	$newCount = unpack('N', substr($authDataRaw, 33, 4))[1];
	$oldCount = intval($cred['sign_count']);
	if ($oldCount > 0 && $newCount > 0 && $newCount <= $oldCount) {
		return array('ok' => false, 'error' => 'ตรวจพบความผิดปกติของตัวนับความปลอดภัย (Sign Count)');
	}

	$signedData = $authDataRaw . hash('sha256', $clientDataRaw, true);
	$verified = @openssl_verify($signedData, $sigRaw, (string)$cred['public_key_pem'], OPENSSL_ALGO_SHA256);
	if ($verified !== 1) {
		return array('ok' => false, 'error' => 'ลายเซ็นยืนยันตัวตนไม่ถูกต้อง');
	}

	$acct = ($cred['account_type'] === 'usersch') ? 'usersch' : 'user';
	$uid  = intval($cred['user_id']);
	$user_row = function_exists('mo_telegram_fetch_active_account') ? mo_telegram_fetch_active_account($acct, $uid) : null;
	if (!$user_row || empty($user_row['id'])) {
		return array('ok' => false, 'error' => 'ไม่พบบัญชีผู้ใช้ในระบบ หรือบัญชีถูกระงับการใช้งาน');
	}

	$uname = (string)($user_row['username'] ?? '');
	if (function_exists('mo_sec_login_check_locked')) {
		$lock_st = mo_sec_login_check_locked('login', $uname);
		if (!empty($lock_st['locked'])) {
			$msg = !empty($lock_st['remaining_sec'])
				? 'บัญชีนี้ถูกล็อกชั่วคราว กรุณารอ ' . max(1, (int)ceil($lock_st['remaining_sec'] / 60)) . ' นาที หรือติดต่อผู้ดูแลระบบ'
				: 'บัญชีนี้ถูกล็อกชั่วคราว กรุณาติดต่อผู้ดูแลระบบ';
			return array('ok' => false, 'error' => $msg);
		}
	}

	$now = time();
	@mysqli_query(
		$link,
		"UPDATE `web_user_webauthn` SET `sign_count`='" . intval($newCount) . "', `last_used_at`='" . $now . "' WHERE `id`='" . intval($cred['id']) . "'"
	);

	if (function_exists('mo_telegram_complete_login')) {
		mo_telegram_complete_login($acct, $user_row);
	}
	$_SESSION['mo_last_activity'] = $now;

	// หากเข้าใช้งานจากโหมดแอป (PWA) ให้ผูกโทเคนค้างไว้แบบ LINE อัตโนมัติ
	$is_pwa = !empty($payload['is_pwa']);
	if ($is_pwa) {
		mo_pwa_issue_token($acct, $uid, $uname);
	}

	if (function_exists('mo_sec_audit_log')) {
		mo_sec_audit_log('login_ok', $uname, 'เข้าสู่ระบบด้วยลายนิ้วมือ/ใบหน้า (' . $cred['device_name'] . ')', $acct);
	}

	return array(
		'ok'       => true,
		'redirect' => 'index.php',
		'username' => $uname,
	);
}

/* =========================================================================
 * 6) Profile Widget UI (หน้าแก้ไขข้อมูลส่วนตัว userarea.php / usersch/user.php)
 * ========================================================================= */

function mo_pwa_auth_render_profile_widget($account_type, $user_id, $username = '', $display_name = '') {
	$acct = ($account_type === 'usersch') ? 'usersch' : 'user';
	$uid  = intval($user_id);
	if ($uid <= 0) return;

	$creds  = mo_webauthn_list_credentials($acct, $uid);
	$tokens = mo_pwa_list_user_tokens($acct, $uid);
	$csrf   = function_exists('mo_csrf_token') ? mo_csrf_token() : '';
	$is_https = function_exists('mo_is_https') ? mo_is_https() : false;
	$host = mo_pwa_get_rp_id();
	$can_webauthn_env = ($is_https || $host === 'localhost' || $host === '127.0.0.1');
?>
<div class="card border-0 shadow-sm mb-3" id="mo-pwa-bio-card">
	<div class="card-header py-3 px-4 d-flex align-items-center justify-content-between flex-wrap gap-2" style="background:linear-gradient(135deg,#0f766e,#0d9488);color:#fff;">
		<div class="d-flex align-items-center gap-2">
			<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
				<path d="M12 10a2 2 0 0 0-2 2c0 1.02-.1 2.51-.26 4"/>
				<path d="M14 13.12c0 2.38 0 6.38-1 8.88"/>
				<path d="M17.29 21.02c.12-.6.43-2.3.5-3.02"/>
				<path d="M2 12a10 10 0 0 1 18-6"/>
				<path d="M2 16h.01"/>
				<path d="M21.8 16c.2-2 .131-5.354 0-6"/>
				<path d="M5 19.5C5.5 18 6 15 6 12a6 6 0 0 1 .34-2"/>
				<path d="M8.65 22c.21-.66.45-1.32.57-2"/>
				<path d="M9 6.8a6 6 0 0 1 9 5.2v2"/>
			</svg>
			<h5 class="mb-0 fw-bold" style="font-size:1.05rem;">ลายนิ้วมือ / สแกนใบหน้า และแอปมือถือ (PWA)</h5>
		</div>
		<span class="badge bg-white text-dark fw-semibold" id="mo-pwa-mode-badge">กำลังตรวจสอบโหมด...</span>
	</div>
	<div class="card-body p-3 p-md-4">
		<div id="mo-pwa-bio-alert" class="alert d-none py-2 px-3 small fw-semibold mb-3" role="alert"></div>

		<!-- ส่วนที่ 1: ลายนิ้วมือ / สแกนใบหน้า -->
		<div class="border rounded-3 p-3 bg-light mb-3">
			<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
				<div>
					<div class="fw-bold text-dark">🔐 เข้าสู่ระบบด้วยลายนิ้วมือ / ใบหน้า (Passkey)</div>
					<div class="small text-muted">ผูกอุปกรณ์เครื่องนี้เพื่อแตะสแกนนิ้วหรือใบหน้าเข้าสู่ระบบได้ทันที โดยไม่ต้องพิมพ์รหัสผ่าน</div>
				</div>
				<button type="button" class="btn btn-success btn-sm fw-semibold px-3" id="mo-btn-add-passkey"<?= !$can_webauthn_env ? ' disabled' : ''; ?>>
					➕ เพิ่มลายนิ้วมือ / ใบหน้าเครื่องนี้
				</button>
			</div>
			<?php if (!$can_webauthn_env): ?>
			<div class="small text-danger mt-1">⚠️ การใช้งานลายนิ้วมือต้องเปิดผ่าน HTTPS เท่านั้น</div>
			<?php endif; ?>

			<div id="mo-passkey-list" class="mt-2">
				<?php if (empty($creds)): ?>
				<div class="small text-muted bg-white border rounded-2 p-2 px-3">ยังไม่ได้ผูกอุปกรณ์สำหรับสแกนลายนิ้วมือ/ใบหน้า</div>
				<?php else: ?>
				<div class="list-group list-group-flush border rounded-2 overflow-hidden">
					<?php foreach ($creds as $c): ?>
					<div class="list-group-item d-flex align-items-center justify-content-between gap-2 py-2 px-3 bg-white" data-cred-row="<?= intval($c['id']); ?>">
						<div class="small">
							<div class="fw-semibold text-dark">📱 <?= htmlspecialchars((string)$c['device_name'], ENT_QUOTES, 'UTF-8'); ?></div>
							<div class="text-muted" style="font-size:.78rem;">
								ลงทะเบียน: <?= date('d/m/Y H:i', intval($c['created_at'])); ?>
								<?php if (!empty($c['last_used_at'])): ?> · ใช้ล่าสุด: <?= date('d/m/Y H:i', intval($c['last_used_at'])); ?><?php endif; ?>
							</div>
						</div>
						<button type="button" class="btn btn-outline-danger btn-sm py-0 px-2" data-mo-del-passkey="<?= intval($c['id']); ?>">ลบ</button>
					</div>
					<?php endforeach; ?>
				</div>
				<?php endif; ?>
			</div>
		</div>

		<!-- ส่วนที่ 2: การเข้าสู่ระบบค้างในโหมดแอป (PWA) -->
		<div class="border rounded-3 p-3 bg-light">
			<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
				<div>
					<div class="fw-bold text-dark">📲 การเข้าสู่ระบบค้างแบบแอป (เฉพาะโหมดแอป PWA)</div>
					<div class="small text-muted">เมื่อติดตั้งเป็นแอปบนมือถือ ระบบจะจำการเข้าสู่ระบบค้างไว้ให้อัตโนมัติ (90 วัน) เหมือนแอป LINE — เบราว์เซอร์ปกติจะไม่ถูกจำค้าง</div>
				</div>
				<div class="d-flex gap-2">
					<button type="button" class="btn btn-outline-primary btn-sm fw-semibold d-none" id="mo-btn-enable-pwa-here">✨ เปิดจำค้างบนแอปเครื่องนี้</button>
					<?php if (!empty($tokens)): ?>
					<button type="button" class="btn btn-outline-danger btn-sm" id="mo-btn-revoke-all-pwa">ยกเลิกทุกเครื่อง</button>
					<?php endif; ?>
				</div>
			</div>

			<div id="mo-pwa-token-list" class="mt-2">
				<?php if (empty($tokens)): ?>
				<div class="small text-muted bg-white border rounded-2 p-2 px-3">ยังไม่มีอุปกรณ์แอป (PWA) ที่เข้าสู่ระบบค้างไว้</div>
				<?php else: ?>
				<div class="list-group list-group-flush border rounded-2 overflow-hidden">
					<?php foreach ($tokens as $tk): ?>
					<div class="list-group-item d-flex align-items-center justify-content-between gap-2 py-2 px-3 bg-white" data-pwa-row="<?= intval($tk['id']); ?>">
						<div class="small">
							<div class="fw-semibold text-dark">
								📲 <?= htmlspecialchars((string)$tk['device_label'], ENT_QUOTES, 'UTF-8'); ?>
								<?php if (!empty($tk['is_current'])): ?>
								<span class="badge text-bg-success ms-1">เครื่องนี้</span>
								<?php endif; ?>
							</div>
							<div class="text-muted" style="font-size:.78rem;">
								ใช้งานล่าสุด: <?= date('d/m/Y H:i', intval($tk['last_used_at'])); ?>
								· หมดอายุ: <?= date('d/m/Y', intval($tk['expires_at'])); ?>
							</div>
						</div>
						<button type="button" class="btn btn-outline-danger btn-sm py-0 px-2" data-mo-del-pwa="<?= intval($tk['id']); ?>">ยกเลิก</button>
					</div>
					<?php endforeach; ?>
				</div>
				<?php endif; ?>
			</div>
		</div>
	</div>
</div>
<script>
(function(){
	var csrf = <?= json_encode($csrf); ?>;
	var alertBox = document.getElementById('mo-pwa-bio-alert');
	var badge = document.getElementById('mo-pwa-mode-badge');
	var btnAdd = document.getElementById('mo-btn-add-passkey');
	var btnEnablePwa = document.getElementById('mo-btn-enable-pwa-here');
	var btnRevokeAll = document.getElementById('mo-btn-revoke-all-pwa');
	var isPwa = (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) || window.navigator.standalone === true;

	if (badge) {
		badge.textContent = isPwa ? '📱 กำลังเปิดในโหมดแอป (PWA)' : '🌐 เปิดผ่านเบราว์เซอร์ปกติ';
	}
	if (isPwa && btnEnablePwa) {
		btnEnablePwa.classList.remove('d-none');
	}

	function showAlert(type, msg) {
		if (!alertBox) return;
		alertBox.className = 'alert alert-' + type + ' py-2 px-3 small fw-semibold mb-3';
		alertBox.textContent = msg;
	}

	function b64uToBuf(b64u) {
		var pad = '='.repeat((4 - (b64u.length % 4)) % 4);
		var b64 = (b64u + pad).replace(/-/g, '+').replace(/_/g, '/');
		var bin = atob(b64);
		var arr = new Uint8Array(bin.length);
		for (var i = 0; i < bin.length; i++) arr[i] = bin.charCodeAt(i);
		return arr.buffer;
	}

	function bufToB64u(buf) {
		var arr = new Uint8Array(buf);
		var bin = '';
		for (var i = 0; i < arr.length; i++) bin += String.fromCharCode(arr[i]);
		return btoa(bin).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
	}

	function postApi(body) {
		body.csrf_token = csrf;
		return fetch('pwa_auth.php', {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
			body: JSON.stringify(body)
		}).then(function(r){ return r.json(); });
	}

	if (btnAdd) {
		if (!window.PublicKeyCredential) {
			btnAdd.disabled = true;
			btnAdd.textContent = 'อุปกรณ์นี้ไม่รองรับลายนิ้วมือบนเว็บ';
		}
		btnAdd.addEventListener('click', function(){
			if (!window.PublicKeyCredential) {
				showAlert('warning', 'เบราว์เซอร์หรืออุปกรณ์นี้ไม่รองรับการสแกนลายนิ้วมือ/ใบหน้า (WebAuthn)');
				return;
			}
			btnAdd.disabled = true;
			var origText = btnAdd.textContent;
			btnAdd.textContent = '⏳ กรุณาสแกนลายนิ้วมือ / ใบหน้า...';
			showAlert('info', 'กำลังเริ่มการยืนยันตัวตนกับอุปกรณ์...');

			postApi({ action: 'webauthn_register_begin' })
				.then(function(res){
					if (!res || !res.ok || !res.publicKey) {
						throw new Error((res && res.error) || 'ไม่สามารถเริ่มลงทะเบียนได้');
					}
					var pk = res.publicKey;
					pk.challenge = b64uToBuf(pk.challenge);
					pk.user.id = b64uToBuf(pk.user.id);
					if (Array.isArray(pk.excludeCredentials)) {
						pk.excludeCredentials = pk.excludeCredentials.map(function(c){
							return { type: c.type, id: b64uToBuf(c.id) };
						});
					}
					return navigator.credentials.create({ publicKey: pk });
				})
				.then(function(cred){
					if (!cred || !cred.response) {
						throw new Error('ไม่ได้รับข้อมูลยืนยันจากอุปกรณ์');
					}
					return postApi({
						action: 'webauthn_register_finish',
						id: cred.id,
						clientDataJSON: bufToB64u(cred.response.clientDataJSON),
						attestationObject: bufToB64u(cred.response.attestationObject)
					});
				})
				.then(function(fin){
					if (!fin || !fin.ok) {
						throw new Error((fin && fin.error) || 'บันทึกลายนิ้วมือไม่สำเร็จ');
					}
					try { localStorage.setItem('mo_webauthn_registered', '1'); } catch(e) {}
					showAlert('success', '✅ เพิ่มลายนิ้วมือ / ใบหน้าเรียบร้อยแล้ว! ครั้งต่อไปสามารถแตะสแกนเข้าสู่ระบบได้ทันที');
					setTimeout(function(){ window.location.reload(); }, 900);
				})
				.catch(function(err){
					var msg = (err && err.message) ? err.message : 'เกิดข้อผิดพลาด';
					if (err && err.name === 'NotAllowedError') {
						msg = 'คุณได้ยกเลิกการสแกนลายนิ้วมือ หรือหมดเวลา';
					} else if (err && err.name === 'InvalidStateError') {
						msg = 'อุปกรณ์เครื่องนี้ลงทะเบียนลายนิ้วมือกับบัญชีนี้ไว้แล้ว';
					}
					showAlert('danger', msg);
					btnAdd.disabled = false;
					btnAdd.textContent = origText;
				});
		});
	}

	if (btnEnablePwa) {
		btnEnablePwa.addEventListener('click', function(){
			btnEnablePwa.disabled = true;
			postApi({ action: 'pwa_enable_here', is_pwa: isPwa ? 1 : 0 })
				.then(function(res){
					if (!res || !res.ok) throw new Error((res && res.error) || 'ไม่สำเร็จ');
					showAlert('success', '✅ เปิดใช้งาน Login ค้างบนแอปเครื่องนี้เรียบร้อยแล้ว');
					setTimeout(function(){ window.location.reload(); }, 800);
				})
				.catch(function(err){
					showAlert('danger', (err && err.message) || 'เกิดข้อผิดพลาด');
					btnEnablePwa.disabled = false;
				});
		});
	}

	if (btnRevokeAll) {
		btnRevokeAll.addEventListener('click', function(){
			if (!confirm('ต้องการยกเลิกการ Login ค้างในโหมดแอป (PWA) ทุกเครื่องใช่หรือไม่?')) return;
			postApi({ action: 'pwa_revoke_token', token_id: 0 })
				.then(function(res){
					if (!res || !res.ok) throw new Error((res && res.error) || 'ไม่สำเร็จ');
					showAlert('success', 'ยกเลิกการ Login ค้างทุกเครื่องเรียบร้อยแล้ว');
					setTimeout(function(){ window.location.reload(); }, 700);
				})
				.catch(function(err){ showAlert('danger', (err && err.message) || 'เกิดข้อผิดพลาด'); });
		});
	}

	var card = document.getElementById('mo-pwa-bio-card');
	if (card) {
		card.addEventListener('click', function(ev){
			var delPk = ev.target.closest('[data-mo-del-passkey]');
			if (delPk) {
				var cid = parseInt(delPk.getAttribute('data-mo-del-passkey'), 10);
				if (!cid || !confirm('ต้องการลบลายนิ้วมือ/ใบหน้าของอุปกรณ์นี้ใช่หรือไม่?')) return;
				postApi({ action: 'webauthn_delete', id: cid })
					.then(function(res){
						if (!res || !res.ok) throw new Error((res && res.error) || 'ลบไม่สำเร็จ');
						var row = card.querySelector('[data-cred-row="' + cid + '"]');
						if (row) row.remove();
						showAlert('success', 'ลบอุปกรณ์เรียบร้อยแล้ว');
					})
					.catch(function(err){ showAlert('danger', (err && err.message) || 'เกิดข้อผิดพลาด'); });
				return;
			}
			var delPwa = ev.target.closest('[data-mo-del-pwa]');
			if (delPwa) {
				var tid = parseInt(delPwa.getAttribute('data-mo-del-pwa'), 10);
				if (!tid || !confirm('ต้องการยกเลิกการ Login ค้างของอุปกรณ์นี้ใช่หรือไม่?')) return;
				postApi({ action: 'pwa_revoke_token', token_id: tid })
					.then(function(res){
						if (!res || !res.ok) throw new Error((res && res.error) || 'ยกเลิกไม่สำเร็จ');
						var row = card.querySelector('[data-pwa-row="' + tid + '"]');
						if (row) row.remove();
						showAlert('success', 'ยกเลิกการ Login ค้างของอุปกรณ์นี้แล้ว');
					})
					.catch(function(err){ showAlert('danger', (err && err.message) || 'เกิดข้อผิดพลาด'); });
			}
		});
	}
})();
</script>
<?php
}
