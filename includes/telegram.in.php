<?php
// ระบบเชื่อมต่อและเข้าสู่ระบบด้วย Telegram Bot (วิธี A: Bot Polling + OTP / Deep Link)
if (preg_match("/telegram\.in\.php/i", $_SERVER['PHP_SELF'] ?? '')) {
	header("Location: ../index.php");
	die();
}

if (!defined('MO_TG_TOKEN_TTL')) define('MO_TG_TOKEN_TTL', 300);
if (!defined('MO_TG_OTP_COOLDOWN')) define('MO_TG_OTP_COOLDOWN', 60);
if (!defined('MO_TG_OTP_MAX_ATTEMPTS')) define('MO_TG_OTP_MAX_ATTEMPTS', 5);
if (!defined('MO_TG_OTP_WINDOW_MAX')) define('MO_TG_OTP_WINDOW_MAX', 5);
if (!defined('MO_TG_POLL_THROTTLE')) define('MO_TG_POLL_THROTTLE', 1);

$GLOBALS['__MO_TG_ERR'] = '';
$GLOBALS['__MO_TG_CONFIG_CACHE'] = null;

/**
 * คืนค่า error ล่าสุดของโมดูล Telegram
 */
function mo_telegram_last_error() {
	return isset($GLOBALS['__MO_TG_ERR']) ? (string)$GLOBALS['__MO_TG_ERR'] : '';
}

/**
 * ปรับชนิดบัญชีให้อยู่ในชุดที่รองรับ ('user' หรือ 'usersch')
 */
function mo_telegram_norm_account_type($account_type) {
	$t = strtolower(trim((string)$account_type));
	return ($t === 'usersch') ? 'usersch' : 'user';
}

/**
 * สร้างสตริงสุ่มแบบเลขฐานสิบหกอย่างปลอดภัย
 */
function mo_telegram_random_hex($bytes = 16) {
	$bytes = max(8, min(64, intval($bytes)));
	if (function_exists('random_bytes')) {
		return bin2hex(random_bytes($bytes));
	}
	if (function_exists('openssl_random_pseudo_bytes')) {
		$raw = openssl_random_pseudo_bytes($bytes);
		if (is_string($raw) && strlen($raw) === $bytes) {
			return bin2hex($raw);
		}
	}
	return substr(hash('sha256', uniqid((string)mt_rand(), true) . microtime()), 0, $bytes * 2);
}

/**
 * สุ่มรหัส OTP ตัวเลข 6 หลักอย่างปลอดภัย
 */
function mo_telegram_random_otp() {
	if (function_exists('random_int')) {
		return str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
	}
	return str_pad((string)mt_rand(0, 999999), 6, '0', STR_PAD_LEFT);
}

/**
 * แฮชโทเคนด้วย SHA-256 ก่อนเก็บลงฐานข้อมูล
 */
function mo_telegram_hash_token($raw) {
	return hash('sha256', (string)$raw);
}

/**
 * แฮชรหัส OTP ผูกกับบัญชีผู้ใช้
 */
function mo_telegram_hash_otp($account_type, $user_id, $otp) {
	$acct = mo_telegram_norm_account_type($account_type);
	return hash('sha256', $acct . '|' . intval($user_id) . '|' . trim((string)$otp));
}

/**
 * เทียบค่าแฮชแบบเวลาคงที่
 */
function mo_telegram_hash_equals($a, $b) {
	$a = (string)$a;
	$b = (string)$b;
	if (function_exists('hash_equals')) {
		return hash_equals($a, $b);
	}
	if (function_exists('mo_equals')) {
		return mo_equals($a, $b);
	}
	if (strlen($a) !== strlen($b)) return false;
	$diff = 0;
	for ($i = 0; $i < strlen($a); $i++) {
		$diff |= ord($a[$i]) ^ ord($b[$i]);
	}
	return $diff === 0;
}

/**
 * บังบางส่วนของ Bot Token สำหรับแสดงผลหน้าตั้งค่า
 */
function mo_telegram_mask_token($token) {
	$t = trim((string)$token);
	if ($t === '') return '';
	$len = strlen($t);
	if ($len <= 12) {
		return substr($t, 0, 3) . str_repeat('*', max(3, $len - 3));
	}
	return substr($t, 0, 8) . '...' . substr($t, -4);
}

/**
 * ตรวจสอบและปรับ Bot Username (ตัด @ ออก)
 */
function mo_telegram_normalize_username($raw) {
	$u = ltrim(trim((string)$raw), '@');
	if ($u === '') return '';
	return preg_match('/^[A-Za-z0-9_]{3,64}$/', $u) ? $u : '';
}

/**
 * แยกคำสั่ง /start LINK_<token> หรือ /start LOGIN_<token> หรือ /start
 */
function mo_telegram_parse_start_command($text) {
	$txt = trim((string)$text);
	if ($txt === '') return null;
	if (preg_match('/^\/start(?:@[A-Za-z0-9_]+)?(?:\s+(LINK|LOGIN)_([A-Fa-f0-9]{24,64}))?\s*$/', $txt, $m)) {
		if (!empty($m[1]) && !empty($m[2])) {
			return array(
				'is_start' => true,
				'mode' => strtolower($m[1]),
				'token' => strtolower($m[2]),
			);
		}
		return array(
			'is_start' => true,
			'mode' => 'plain',
			'token' => '',
		);
	}
	return null;
}

/**
 * เชื่อมต่อ MySQL สำหรับโมดูล Telegram โดยตรวจการเชื่อมต่อที่ยังมีชีวิต
 */
function mo_telegram_db_connect($db_override = null) {
	$__tg_db = ($db_override !== null && $db_override !== '')
		? (string)$db_override
		: (defined('AUTH_DB_NAME') ? AUTH_DB_NAME : (defined('DB_NAME') ? DB_NAME : ''));
	$__tgu = defined('DB_USERNAME') ? DB_USERNAME : 'root';
	$__tgp = defined('DB_PASSWORD') ? DB_PASSWORD : '';
	if (function_exists('mo_year_creds_for_db') && $__tg_db !== '') {
		$__yc = mo_year_creds_for_db($__tg_db);
		if (!empty($__yc['db_user'])) {
			$__tgu = $__yc['db_user'];
			$__tgp = $__yc['db_pass'];
		}
	}

	$link = null;
	if (function_exists('mysql_connect') && defined('DB_HOST')) {
		$link = @mysql_connect(DB_HOST, $__tgu, $__tgp);
	}
	if (!$link && isset($GLOBALS['db']) && is_object($GLOBALS['db']) && $__tg_db !== '') {
		@$GLOBALS['db']->connectdb($__tg_db, $__tgu, $__tgp);
		$link = function_exists('__mysql_ensure_link') ? __mysql_ensure_link() : ($GLOBALS['__MYSQL_LAST_LINK'] ?? null);
	}
	if ($link && $__tg_db !== '') {
		@mysql_select_db($__tg_db, $link);
	}
	if (!$link) {
		$err = function_exists('mysql_error') ? trim((string)mysql_error()) : '';
		$GLOBALS['__MO_TG_ERR'] = $err !== '' ? $err : 'Cannot connect to MySQL';
		return null;
	}
	return $link;
}

/**
 * เชื่อมต่อ MySQL สำหรับตารางบุคลากร/โรงเรียน (web_user, web_usersch) ตาม mo_user_auth_db()
 */
function mo_telegram_user_db_connect() {
	$__udb = function_exists('mo_user_auth_db') ? mo_user_auth_db() : '';
	return mo_telegram_db_connect($__udb !== '' ? $__udb : null);
}

/**
 * escape สตริง SQL ด้วยการเชื่อมต่อที่ใช้งานอยู่
 */
function mo_telegram_sql_str($str, $link = null) {
	$s = (string)$str;
	if ($link instanceof mysqli) {
		return mysqli_real_escape_string($link, $s);
	}
	if (function_exists('mysql_real_escape_string')) {
		return mysql_real_escape_string($s);
	}
	return addslashes($s);
}

/**
 * รันคำสั่ง SQL บนการเชื่อมต่อของโมดูล Telegram
 */
function mo_telegram_db_query($sql, &$link_out = null) {
	$link = mo_telegram_db_connect();
	$link_out = $link;
	if (!$link) return false;
	$res = @mysqli_query($link, (string)$sql);
	if ($res === false) {
		$GLOBALS['__MO_TG_ERR'] = mysqli_errno($link) . ': ' . mysqli_error($link);
	}
	return $res;
}

/**
 * สร้างตารางเฉพาะสำหรับระบบ Telegram Login (ไม่ใช้ ALTER TABLE กับตารางเดิม)
 */
function mo_telegram_ensure_schema() {
	static $ready = false;
	if ($ready) return true;

	$link = mo_telegram_db_connect();
	if (!$link) return false;

	$ddl = array(
		"CREATE TABLE IF NOT EXISTS `web_telegram_config` (
			`id` TINYINT(1) NOT NULL PRIMARY KEY,
			`enabled` TINYINT(1) NOT NULL DEFAULT 0,
			`bot_token` VARCHAR(255) NOT NULL DEFAULT '',
			`bot_username` VARCHAR(100) NOT NULL DEFAULT '',
			`last_update_id` BIGINT(20) NOT NULL DEFAULT 0,
			`updated_at` INT(11) NOT NULL DEFAULT 0
		) ENGINE=MyISAM DEFAULT CHARSET=utf8",
		"CREATE TABLE IF NOT EXISTS `web_user_telegram` (
			`account_type` VARCHAR(16) NOT NULL DEFAULT 'user',
			`user_id` INT(11) NOT NULL DEFAULT 0,
			`telegram_id` BIGINT(20) NOT NULL DEFAULT 0,
			`chat_id` BIGINT(20) NOT NULL DEFAULT 0,
			`tg_username` VARCHAR(100) NOT NULL DEFAULT '',
			`tg_first_name` VARCHAR(150) NOT NULL DEFAULT '',
			`linked_at` INT(11) NOT NULL DEFAULT 0,
			`notify_enabled` TINYINT(1) NOT NULL DEFAULT 1,
			PRIMARY KEY (`account_type`, `user_id`),
			UNIQUE KEY `uniq_telegram_id` (`telegram_id`),
			KEY `idx_chat_id` (`chat_id`)
		) ENGINE=MyISAM DEFAULT CHARSET=utf8",
		"CREATE TABLE IF NOT EXISTS `web_telegram_tokens` (
			`id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
			`token_type` VARCHAR(16) NOT NULL DEFAULT '',
			`token_hash` VARCHAR(64) NOT NULL DEFAULT '',
			`account_type` VARCHAR(16) NOT NULL DEFAULT 'user',
			`user_id` INT(11) NOT NULL DEFAULT 0,
			`telegram_id` BIGINT(20) NOT NULL DEFAULT 0,
			`session_hash` VARCHAR(64) NOT NULL DEFAULT '',
			`attempts` TINYINT(3) NOT NULL DEFAULT 0,
			`expires_at` INT(11) NOT NULL DEFAULT 0,
			`used_at` INT(11) NOT NULL DEFAULT 0,
			`created_at` INT(11) NOT NULL DEFAULT 0,
			`ip` VARCHAR(50) NOT NULL DEFAULT '',
			KEY `idx_type_hash` (`token_type`, `token_hash`),
			KEY `idx_user_type` (`account_type`, `user_id`, `token_type`),
			KEY `idx_expires` (`expires_at`)
		) ENGINE=MyISAM DEFAULT CHARSET=utf8",
	);

	foreach ($ddl as $sql) {
		if (!@mysqli_query($link, $sql)) {
			$GLOBALS['__MO_TG_ERR'] = mysqli_errno($link) . ': ' . mysqli_error($link);
			return false;
		}
	}

	// เพิ่มคอลัมน์ notify_prefs สำหรับเก็บการตั้งค่าแจ้งเตือนแยกรายระบบของผู้ใช้แต่ละคน
	$col_chk = @mysqli_query($link, "SHOW COLUMNS FROM `web_user_telegram` LIKE 'notify_prefs'");
	if ($col_chk && mysqli_num_rows($col_chk) === 0) {
		@mysqli_query($link, "ALTER TABLE `web_user_telegram` ADD COLUMN `notify_prefs` TEXT NULL AFTER `notify_enabled`");
	}

	$ready = true;
	$GLOBALS['__MO_TG_ERR'] = '';
	return true;
}

/**
 * รายการหมวดหมู่แจ้งเตือน Telegram ทั้งหมดในระบบ (แยกตามประเภทบัญชี 'user' หรือ 'usersch')
 */
function mo_telegram_notify_catalog($account_type = 'user') {
	if (mo_telegram_norm_account_type($account_type) === 'usersch') {
		return array(
			'school_from_area' => array(
				'label' => 'หนังสือส่งจากสำนักงานเขตฯ',
				'desc'  => 'เมื่อมีหนังสือราชการหรือหนังสือเวียนจากเขตพื้นที่ฯ ส่งมาถึงโรงเรียน',
				'icon'  => '📥',
			),
			'school_from_school' => array(
				'label' => 'หนังสือส่งจากโรงเรียน',
				'desc'  => 'เมื่อมีหนังสือราชการจากโรงเรียนอื่นส่งมาถึงโรงเรียน',
				'icon'  => '🏫',
			),
		);
	}
	return array(
		'tkk2' => array(
			'label' => 'หนังสือรับราชการเข้า',
			'desc'  => 'เมื่อมีหนังสือราชการเข้าถึงฉัน หรือถูกส่งต่อ/มอบหมายมาให้ดำเนินการ',
			'icon'  => '📥',
		),
		'tkk1' => array(
			'label' => 'บันทึกข้อความเสนอแฟ้ม',
			'desc'  => 'เมื่อมีบันทึกเสนอมาถึงฉัน หรือบันทึกของฉันได้รับการพิจารณา/ลงนาม',
			'icon'  => '📝',
		),
		'tkk6' => array(
			'label' => 'การขออนุญาตลา / ยกเลิกวันลา',
			'desc'  => 'เมื่อมีใบลาเสนอมาถึงฉัน หรือใบลาของฉันได้รับการอนุมัติ/พิจารณา',
			'icon'  => '🗓️',
		),
		'approval' => array(
			'label' => 'การขออนุญาตไปราชการ',
			'desc'  => 'เมื่อมีคำขอไปราชการเสนอมาถึงฉัน หรือคำขอของฉันได้รับการอนุมัติ',
			'icon'  => '✈️',
		),
		'car' => array(
			'label' => 'การขอใช้รถยนต์ราชการ',
			'desc'  => 'เมื่อมีคำขอจองรถเสนอมาถึงฉัน หรือคำขอจองรถของฉันได้รับการอนุมัติ',
			'icon'  => '🚗',
		),
		'tkk3' => array(
			'label' => 'หนังสือเวียนภายใน',
			'desc'  => 'เมื่อมีหนังสือเวียนภายในส่งถึงฉัน',
			'icon'  => '📢',
		),
		'tkk9' => array(
			'label' => 'เอกสารทั่วไป',
			'desc'  => 'เมื่อมีเอกสารทั่วไปส่งถึงฉัน',
			'icon'  => '📄',
		),
		'tkk4_8' => array(
			'label' => 'หนังสือส่ง / หนังสือเวียนโรงเรียน',
			'desc'  => 'เมื่อมีหนังสือราชการ หนังสือเวียน หรือหนังสือระหว่างโรงเรียนส่งถึง',
			'icon'  => '🏫',
		),
		'kamsang_supper' => array(
			'label' => 'ทะเบียนคำสั่ง / รายงานการนิเทศ',
			'desc'  => 'เมื่อมีคำสั่งหรือรายงานการนิเทศที่เกี่ยวข้องส่งถึงฉัน',
			'icon'  => '📌',
		),
	);
}

/**
 * อ่านการตั้งค่าแจ้งเตือนของผู้ใช้ (ค่าเริ่มต้นเปิดครบทุกหมวดหมู่)
 */
function mo_telegram_get_notify_prefs($account_type, $user_id) {
	$acct = mo_telegram_norm_account_type($account_type);
	$catalog = mo_telegram_notify_catalog($acct);
	$defaults = array();
	foreach ($catalog as $k => $_) $defaults[$k] = true;

	$link_row = mo_telegram_get_link($acct, $user_id);
	if (!$link_row) {
		return array('enabled' => false, 'prefs' => $defaults, 'linked' => false);
	}
	$enabled = !isset($link_row['notify_enabled']) || intval($link_row['notify_enabled']) === 1;
	$prefs = $defaults;
	if (!empty($link_row['notify_prefs'])) {
		$decoded = @json_decode((string)$link_row['notify_prefs'], true);
		if (is_array($decoded)) {
			foreach ($catalog as $k => $_) {
				if (array_key_exists($k, $decoded)) {
					$prefs[$k] = !empty($decoded[$k]);
				} elseif ($acct === 'usersch' && array_key_exists('tkk4_8', $decoded)) {
					$prefs[$k] = !empty($decoded['tkk4_8']);
				}
			}
		}
	}
	return array('enabled' => $enabled, 'prefs' => $prefs, 'linked' => true, 'chat_id' => $link_row['chat_id']);
}

/**
 * บันทึกการตั้งค่าแจ้งเตือนของผู้ใช้แต่ละคน
 */
function mo_telegram_save_notify_prefs($account_type, $user_id, $enabled, $prefs_in) {
	if (!mo_telegram_ensure_schema()) {
		return array('ok' => false, 'error' => 'ไม่สามารถเชื่อมต่อฐานข้อมูล Telegram ได้');
	}
	$acct = mo_telegram_norm_account_type($account_type);
	$uid = intval($user_id);
	if ($uid <= 0) {
		return array('ok' => false, 'error' => 'ไม่พบรหัสผู้ใช้');
	}
	$catalog = mo_telegram_notify_catalog($acct);
	$clean = array();
	foreach ($catalog as $k => $_) {
		$clean[$k] = (is_array($prefs_in) && !empty($prefs_in[$k])) ? 1 : 0;
	}
	$en = $enabled ? 1 : 0;
	$json = json_encode($clean, JSON_UNESCAPED_UNICODE);

	$link = mo_telegram_db_connect();
	if (!$link) return array('ok' => false, 'error' => 'ไม่สามารถเชื่อมต่อฐานข้อมูลได้');

	$sql = "UPDATE `web_user_telegram` SET `notify_enabled` = {$en}, `notify_prefs` = '" . mo_telegram_sql_str($json, $link) . "' "
		. "WHERE `account_type` = '" . mo_telegram_sql_str($acct, $link) . "' AND `user_id` = {$uid} LIMIT 1";
	if (!@mysqli_query($link, $sql)) {
		return array('ok' => false, 'error' => 'บันทึกการตั้งค่าไม่สำเร็จ');
	}
	return array('ok' => true, 'message' => 'บันทึกการตั้งค่าการแจ้งเตือน Telegram เรียบร้อยแล้ว');
}

/**
 * อ่านค่าตั้งค่า Telegram Bot ปัจจุบัน
 */
function mo_telegram_get_config($force_reload = false) {
	if (!$force_reload && is_array($GLOBALS['__MO_TG_CONFIG_CACHE'])) {
		return $GLOBALS['__MO_TG_CONFIG_CACHE'];
	}
	$cfg = array(
		'enabled' => 0,
		'bot_token' => '',
		'bot_username' => '',
		'last_update_id' => 0,
		'updated_at' => 0,
		'schema_ready' => false,
		'error' => '',
	);
	if (!mo_telegram_ensure_schema()) {
		$cfg['error'] = mo_telegram_last_error();
		return $cfg;
	}
	$cfg['schema_ready'] = true;
	$res = mo_telegram_db_query("SELECT enabled, bot_token, bot_username, last_update_id, updated_at FROM `web_telegram_config` WHERE id='1' LIMIT 1", $link);
	if ($res && ($row = mysqli_fetch_assoc($res))) {
		$cfg['enabled'] = intval($row['enabled']) === 1 ? 1 : 0;
		$cfg['bot_token'] = trim((string)($row['bot_token'] ?? ''));
		$cfg['bot_username'] = mo_telegram_normalize_username($row['bot_username'] ?? '');
		$cfg['last_update_id'] = intval($row['last_update_id'] ?? 0);
		$cfg['updated_at'] = intval($row['updated_at'] ?? 0);
	}
	$GLOBALS['__MO_TG_CONFIG_CACHE'] = $cfg;
	return $cfg;
}

/**
 * ตรวจสอบว่า Telegram Login เปิดใช้งานและตั้งค่าครบแล้วหรือไม่
 */
function mo_telegram_is_ready() {
	$cfg = mo_telegram_get_config();
	return !empty($cfg['schema_ready'])
		&& $cfg['enabled'] === 1
		&& $cfg['bot_token'] !== ''
		&& $cfg['bot_username'] !== '';
}

/**
 * บันทึกการตั้งค่า Telegram Bot (เว้นว่าง Bot Token เพื่อคงค่าเดิม)
 */
function mo_telegram_save_config($enabled, $bot_token_input, $bot_username_input) {
	$GLOBALS['__MO_TG_CONFIG_CACHE'] = null;
	if (!mo_telegram_ensure_schema()) {
		return array('ok' => false, 'error' => mo_telegram_last_error());
	}

	$cur = mo_telegram_get_config(true);
	$token_in = trim((string)$bot_token_input);
	$final_token = ($token_in !== '') ? $token_in : (string)$cur['bot_token'];
	$raw_user = trim((string)$bot_username_input);
	$final_user = mo_telegram_normalize_username($raw_user);

	if ($raw_user !== '' && $final_user === '') {
		return array('ok' => false, 'error' => 'รูปแบบ Bot Username ไม่ถูกต้อง (ใช้ได้เฉพาะ A-Z, 0-9 และ _ เช่น EOfficeBot)');
	}
	if ($final_token !== '' && !preg_match('/^[0-9]{5,15}:[A-Za-z0-9_-]{20,100}$/', $final_token)) {
		return array('ok' => false, 'error' => 'รูปแบบ Bot Token ไม่ถูกต้อง กรุณาคัดลอก Token เต็มจาก @BotFather');
	}

	$enable_val = $enabled ? 1 : 0;
	if ($enable_val === 1 && ($final_token === '' || $final_user === '')) {
		return array('ok' => false, 'error' => 'กรุณาระบุ Bot Token และ Bot Username ให้ครบก่อนเปิดใช้งาน');
	}

	$link = mo_telegram_db_connect();
	if (!$link) {
		return array('ok' => false, 'error' => mo_telegram_last_error());
	}
	$last_uid = intval($cur['last_update_id']);
	$now = time();
	$sql = "REPLACE INTO `web_telegram_config` (`id`, `enabled`, `bot_token`, `bot_username`, `last_update_id`, `updated_at`) VALUES ('1', '" . $enable_val . "', '" . mo_telegram_sql_str($final_token, $link) . "', '" . mo_telegram_sql_str($final_user, $link) . "', '" . $last_uid . "', '" . $now . "')";
	if (!@mysqli_query($link, $sql)) {
		$err = mysqli_errno($link) . ': ' . mysqli_error($link);
		$GLOBALS['__MO_TG_ERR'] = $err;
		return array('ok' => false, 'error' => $err);
	}
	$GLOBALS['__MO_TG_CONFIG_CACHE'] = null;
	return array('ok' => true, 'error' => '');
}

/**
 * สถิติจำนวนผู้ใช้ที่เชื่อมต่อ Telegram แล้ว
 */
function mo_telegram_stats() {
	$out = array(
		'schema_ready' => false,
		'linked_total' => 0,
		'linked_user' => 0,
		'linked_usersch' => 0,
		'error' => '',
	);
	if (!mo_telegram_ensure_schema()) {
		$out['error'] = mo_telegram_last_error();
		return $out;
	}
	$out['schema_ready'] = true;
	$res = mo_telegram_db_query("SELECT account_type, COUNT(*) AS cnt FROM `web_user_telegram` GROUP BY account_type");
	if ($res) {
		while ($row = mysqli_fetch_assoc($res)) {
			$c = intval($row['cnt']);
			$t = (string)$row['account_type'];
			if ($t === 'usersch') {
				$out['linked_usersch'] += $c;
			} else {
				$out['linked_user'] += $c;
			}
			$out['linked_total'] += $c;
		}
	}
	return $out;
}

/**
 * เรียก Telegram Bot API ผ่าน cURL (รองรับ CA bundle ของ XAMPP)
 */
function mo_telegram_api($method, $params = array(), $token_override = null) {
	$method = trim((string)$method);
	if (!preg_match('/^[A-Za-z0-9_]+$/', $method)) {
		return array('ok' => false, 'result' => null, 'error_code' => 0, 'description' => 'Invalid API method');
	}
	$token = ($token_override !== null && trim((string)$token_override) !== '')
		? trim((string)$token_override)
		: (string)(mo_telegram_get_config()['bot_token'] ?? '');
	if ($token === '') {
		return array('ok' => false, 'result' => null, 'error_code' => 0, 'description' => 'ยังไม่ได้ตั้งค่า Bot Token');
	}
	if (!function_exists('curl_init')) {
		return array('ok' => false, 'result' => null, 'error_code' => 0, 'description' => 'ไม่พบ PHP extension curl');
	}

	$url = 'https://api.telegram.org/bot' . $token . '/' . $method;
	$ch = curl_init($url);
	if (!$ch) {
		return array('ok' => false, 'result' => null, 'error_code' => 0, 'description' => 'ไม่สามารถเริ่มต้น cURL ได้');
	}

	$opts = array(
		CURLOPT_POST => true,
		CURLOPT_POSTFIELDS => http_build_query(is_array($params) ? $params : array()),
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_CONNECTTIMEOUT => 3,
		CURLOPT_TIMEOUT => 6,
		CURLOPT_SSL_VERIFYPEER => true,
		CURLOPT_SSL_VERIFYHOST => 2,
	);

	$cainfo = trim((string)ini_get('curl.cainfo'));
	$cafile = trim((string)ini_get('openssl.cafile'));
	if (($cainfo === '' || !is_file($cainfo)) && ($cafile === '' || !is_file($cafile))) {
		foreach (array('D:\\xampp\\apache\\bin\\curl-ca-bundle.crt', 'D:\\xampp\\php\\extras\\ssl\\cacert.pem') as $cand) {
			if (is_file($cand)) {
				$opts[CURLOPT_CAINFO] = $cand;
				break;
			}
		}
	}

	curl_setopt_array($ch, $opts);
	$raw = curl_exec($ch);
	$cerr = curl_error($ch);
	$cerno = curl_errno($ch);
	if (PHP_VERSION_ID < 80000 && is_resource($ch)) {
		@curl_close($ch);
	}
	unset($ch);

	if ($raw === false || $cerno !== 0) {
		$safe_err = str_replace($token, '***', (string)$cerr);
		return array(
			'ok' => false,
			'result' => null,
			'error_code' => 0,
			'description' => 'เชื่อมต่อ Telegram API ไม่สำเร็จ: ' . ($safe_err !== '' ? $safe_err : ('cURL error ' . $cerno)),
		);
	}

	$decoded = json_decode((string)$raw, true);
	if (!is_array($decoded)) {
		return array('ok' => false, 'result' => null, 'error_code' => 0, 'description' => 'ข้อมูลตอบกลับจาก Telegram API ไม่ถูกต้อง');
	}

	return array(
		'ok' => !empty($decoded['ok']),
		'result' => isset($decoded['result']) ? $decoded['result'] : null,
		'error_code' => intval($decoded['error_code'] ?? 0),
		'description' => (string)($decoded['description'] ?? ''),
	);
}

/**
 * ส่งข้อความผ่าน Telegram Bot API
 */
function mo_telegram_send_message($chat_id, $text, $token_override = null, $extra = array()) {
	$cid = trim((string)$chat_id);
	if (!preg_match('/^-?\d+$/', $cid)) {
		return array('ok' => false, 'result' => null, 'error_code' => 0, 'description' => 'Chat ID ไม่ถูกต้อง');
	}
	$params = array(
		'chat_id' => $cid,
		'text' => (string)$text,
		'disable_web_page_preview' => 1,
	);
	if (is_array($extra)) {
		if (!empty($extra['parse_mode'])) $params['parse_mode'] = (string)$extra['parse_mode'];
		if (!empty($extra['reply_markup'])) {
			$params['reply_markup'] = is_string($extra['reply_markup'])
				? $extra['reply_markup']
				: json_encode($extra['reply_markup'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		}
	}
	return mo_telegram_api('sendMessage', $params, $token_override);
}

/**
 * ส่งข้อความ Telegram แบบขนาน (curl_multi) สำหรับกรณีแจ้งเตือนหลายคนพร้อมกัน เช่น หนังสือเวียน
 * $items = [ ['chat_id' => '...', 'text' => '...', 'parse_mode' => 'HTML', 'reply_markup' => [...]], ... ]
 */
function mo_telegram_send_batch($items, $token_override = null) {
	if (empty($items) || !is_array($items)) return 0;
	if (count($items) === 1 || !function_exists('curl_multi_init')) {
		$ok = 0;
		foreach ($items as $it) {
			if (empty($it['chat_id']) || !isset($it['text'])) continue;
			$extra = array();
			if (!empty($it['parse_mode'])) $extra['parse_mode'] = $it['parse_mode'];
			if (!empty($it['reply_markup'])) $extra['reply_markup'] = $it['reply_markup'];
			$r = mo_telegram_send_message($it['chat_id'], $it['text'], $token_override, $extra);
			if (!empty($r['ok'])) $ok++;
		}
		return $ok;
	}

	$token = $token_override !== null ? trim((string)$token_override) : '';
	if ($token === '') {
		$cfg = mo_telegram_get_config();
		$token = trim((string)($cfg['bot_token'] ?? ''));
	}
	if ($token === '') return 0;

	$url = 'https://api.telegram.org/bot' . rawurlencode($token) . '/sendMessage';
	$sent = 0;
	foreach (array_chunk($items, 15) as $chunk) {
		$mh = @curl_multi_init();
		if (!$mh) break;
		$handles = array();
		foreach ($chunk as $idx => $it) {
			$cid = trim((string)($it['chat_id'] ?? ''));
			if (!preg_match('/^-?\d+$/', $cid) || !isset($it['text'])) continue;
			$post = array(
				'chat_id' => $cid,
				'text' => (string)$it['text'],
				'disable_web_page_preview' => 1,
			);
			if (!empty($it['parse_mode'])) $post['parse_mode'] = (string)$it['parse_mode'];
			if (!empty($it['reply_markup'])) {
				$post['reply_markup'] = is_string($it['reply_markup'])
					? $it['reply_markup']
					: json_encode($it['reply_markup'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
			}
			$ch = curl_init($url);
			curl_setopt($ch, CURLOPT_POST, true);
			curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
			curl_setopt($ch, CURLOPT_TIMEOUT, 5);
			curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
			curl_multi_add_handle($mh, $ch);
			$handles[$idx] = $ch;
		}
		if (empty($handles)) {
			curl_multi_close($mh);
			continue;
		}
		$running = null;
		do {
			$mrc = curl_multi_exec($mh, $running);
			if ($running) curl_multi_select($mh, 0.5);
		} while ($running > 0 && $mrc === CURLM_OK);

		foreach ($handles as $ch) {
			$raw = curl_multi_getcontent($ch);
			$dec = $raw ? @json_decode($raw, true) : null;
			if (is_array($dec) && !empty($dec['ok'])) $sent++;
			curl_multi_remove_handle($mh, $ch);
			curl_close($ch);
		}
		curl_multi_close($mh);
	}
	return $sent;
}

/**
 * ทดสอบ Bot Token และตรวจสอบสถานะ Webhook (getMe + getWebhookInfo)
 */
function mo_telegram_test_bot($token_override = null) {
	$me = mo_telegram_api('getMe', array(), $token_override);
	if (empty($me['ok']) || !is_array($me['result'])) {
		return array(
			'ok' => false,
			'error' => !empty($me['description']) ? $me['description'] : 'ไม่สามารถตรวจสอบ Bot Token ได้',
		);
	}
	$res = $me['result'];
	$wh = mo_telegram_api('getWebhookInfo', array(), $token_override);
	$wh_url = (!empty($wh['ok']) && is_array($wh['result']) && !empty($wh['result']['url']))
		? (string)$wh['result']['url']
		: '';
	return array(
		'ok' => true,
		'bot_id' => (string)($res['id'] ?? ''),
		'bot_username' => (string)($res['username'] ?? ''),
		'bot_name' => trim((string)($res['first_name'] ?? '')),
		'webhook_url' => $wh_url,
		'has_webhook' => ($wh_url !== ''),
	);
}

/**
 * ล้าง Webhook เพื่อให้ใช้แบบ Polling (วิธี A) ได้
 */
function mo_telegram_delete_webhook($token_override = null) {
	$res = mo_telegram_api('deleteWebhook', array('drop_pending_updates' => 'false'), $token_override);
	if (empty($res['ok'])) {
		return array('ok' => false, 'error' => !empty($res['description']) ? $res['description'] : 'ไม่สามารถล้าง Webhook ได้');
	}
	return array('ok' => true, 'message' => 'ล้าง Webhook เรียบร้อยแล้ว สามารถใช้โหมด Polling (วิธี A) ได้ตามปกติ');
}

/**
 * ตรวจสอบบัญชีผู้ใช้ที่กำลังเข้าสู่ระบบอยู่ใน session (ไม่รวม admin)
 */
function mo_telegram_current_logged_in_account() {
	$link = mo_telegram_user_db_connect();
	if (!$link) return null;

	$uu = isset($_SESSION['user_user']) ? trim((string)$_SESSION['user_user']) : '';
	$up = isset($_SESSION['user_pwd']) ? (string)$_SESSION['user_pwd'] : '';
	if ($uu !== '' && $up !== '') {
		$tbl = defined('TB_user') ? TB_user : 'web_user';
		$sql = "SELECT id, username, category_name FROM `" . $tbl . "` WHERE username='" . mo_telegram_sql_str($uu, $link) . "' AND password='" . mo_telegram_sql_str($up, $link) . "' AND username<>'' AND status<>'2' LIMIT 1";
		$res = @mysqli_query($link, $sql);
		if ($res && ($row = mysqli_fetch_assoc($res)) && !empty($row['id'])) {
			return array(
				'account_type' => 'user',
				'user_id' => intval($row['id']),
				'username' => (string)$row['username'],
				'display_name' => trim((string)($row['category_name'] ?? '')) !== '' ? (string)$row['category_name'] : (string)$row['username'],
			);
		}
	}

	$su = isset($_SESSION['usersch_user']) ? trim((string)$_SESSION['usersch_user']) : '';
	$sp = isset($_SESSION['usersch_pwd']) ? (string)$_SESSION['usersch_pwd'] : '';
	if ($su !== '' && $sp !== '') {
		$tbl = defined('TB_usersch') ? TB_usersch : 'web_usersch';
		$sql = "SELECT id, username, name FROM `" . $tbl . "` WHERE username='" . mo_telegram_sql_str($su, $link) . "' AND password='" . mo_telegram_sql_str($sp, $link) . "' AND username<>'' AND status<>'2' LIMIT 1";
		$res = @mysqli_query($link, $sql);
		if ($res && ($row = mysqli_fetch_assoc($res)) && !empty($row['id'])) {
			return array(
				'account_type' => 'usersch',
				'user_id' => intval($row['id']),
				'username' => (string)$row['username'],
				'display_name' => trim((string)($row['name'] ?? '')) !== '' ? (string)$row['name'] : (string)$row['username'],
			);
		}
	}

	return null;
}

/**
 * ตรวจสอบสิทธิ์ผู้ดูแลระบบและ Admin PIN (SEC-050) สำหรับ endpoint JSON
 */
function mo_telegram_is_current_admin() {
	$au = isset($_SESSION['admin_user']) ? trim((string)$_SESSION['admin_user']) : '';
	$ap = isset($_SESSION['admin_pwd']) ? (string)$_SESSION['admin_pwd'] : '';
	if ($au === '' || $ap === '') return false;

	$link = mo_telegram_db_connect();
	if (!$link) return false;

	$tbl = defined('TB_ADMIN') ? TB_ADMIN : 'web_admin';
	$sql = "SELECT id FROM `" . $tbl . "` WHERE username='" . mo_telegram_sql_str($au, $link) . "' AND password='" . mo_telegram_sql_str($ap, $link) . "' LIMIT 1";
	$res = @mysqli_query($link, $sql);
	$row = $res ? mysqli_fetch_assoc($res) : null;
	if ((!$row || empty($row['id'])) && function_exists('mo_staff_is_admin_id')) {
		$ulink = mo_telegram_user_db_connect();
		if ($ulink) {
			$utbl = defined('TB_user') ? TB_user : 'web_user';
			$usql = "SELECT id FROM `" . $utbl . "` WHERE username='" . mo_telegram_sql_str($au, $ulink) . "' AND password='" . mo_telegram_sql_str($ap, $ulink) . "' AND status<>'2' LIMIT 1";
			$ures = @mysqli_query($ulink, $usql);
			$urow = $ures ? mysqli_fetch_assoc($ures) : null;
			if ($urow && !empty($urow['id']) && mo_staff_is_admin_id($urow['id'])) {
				$row = $urow;
			}
		}
	}
	if (!$row || empty($row['id'])) return false;

	if (!function_exists('mo_admin_pin_state')) return false;
	$pin_state = mo_admin_pin_state();
	return (is_array($pin_state) && intval($pin_state['tier'] ?? 0) >= 1);
}

/**
 * ดึงข้อมูลบัญชีที่ใช้งานได้ (status <> '2') ตามประเภทและรหัส
 */
function mo_telegram_fetch_active_account($account_type, $user_id) {
	$uid = intval($user_id);
	if ($uid <= 0) return null;
	$acct = mo_telegram_norm_account_type($account_type);
	$link = mo_telegram_user_db_connect();
	if (!$link) return null;

	$tbl = ($acct === 'usersch') ? (defined('TB_usersch') ? TB_usersch : 'web_usersch') : (defined('TB_user') ? TB_user : 'web_user');
	$res = @mysqli_query($link, "SELECT * FROM `" . $tbl . "` WHERE id='" . $uid . "' AND status<>'2' LIMIT 1");
	$row = $res ? mysqli_fetch_assoc($res) : null;
	if (!$row || empty($row['id']) || trim((string)($row['username'] ?? '')) === '') {
		return null;
	}
	$row['_account_type'] = $acct;
	$row['_display_name'] = ($acct === 'usersch')
		? (trim((string)($row['name'] ?? '')) !== '' ? (string)$row['name'] : (string)$row['username'])
		: (trim((string)($row['category_name'] ?? '')) !== '' ? (string)$row['category_name'] : (string)$row['username']);
	return $row;
}

/**
 * ค้นหาบัญชีผู้ใช้ที่ใช้งานอยู่และผูก Telegram แล้ว จาก username
 */
function mo_telegram_find_linked_account_by_username($username) {
	$uname = trim((string)$username);
	if ($uname === '') return null;
	if (!mo_telegram_ensure_schema()) return null;

	$link = mo_telegram_user_db_connect();
	if (!$link) return null;
	$esc = mo_telegram_sql_str($uname, $link);

	$candidates = array(
		array('type' => 'user', 'table' => defined('TB_user') ? TB_user : 'web_user', 'name_col' => 'category_name'),
		array('type' => 'usersch', 'table' => defined('TB_usersch') ? TB_usersch : 'web_usersch', 'name_col' => 'name'),
	);
	foreach ($candidates as $c) {
		$res = @mysqli_query($link, "SELECT * FROM `" . $c['table'] . "` WHERE username='" . $esc . "' AND username<>'' AND status<>'2' LIMIT 1");
		$row = $res ? mysqli_fetch_assoc($res) : null;
		if ($row && !empty($row['id'])) {
			$uid = intval($row['id']);
			$tg = mo_telegram_get_link($c['type'], $uid);
			if ($tg) {
				$row['_account_type'] = $c['type'];
				$row['_display_name'] = trim((string)($row[$c['name_col']] ?? '')) !== '' ? (string)$row[$c['name_col']] : (string)$row['username'];
				return array(
					'account_type' => $c['type'],
					'user' => $row,
					'link' => $tg,
				);
			}
		}
	}
	return null;
}

/**
 * ดึงข้อมูลการเชื่อมต่อ Telegram ของบัญชี
 */
function mo_telegram_get_link($account_type, $user_id) {
	$uid = intval($user_id);
	if ($uid <= 0) return null;
	$acct = mo_telegram_norm_account_type($account_type);
	if (!mo_telegram_ensure_schema()) return null;

	$res = mo_telegram_db_query("SELECT * FROM `web_user_telegram` WHERE account_type='" . $acct . "' AND user_id='" . $uid . "' LIMIT 1", $link);
	$row = $res ? mysqli_fetch_assoc($res) : null;
	if (!$row || empty($row['telegram_id'])) return null;
	$row['linked_at_thai'] = function_exists('thai_date_and_time') && intval($row['linked_at']) > 0
		? thai_date_and_time(intval($row['linked_at']))
		: '';
	return $row;
}

/**
 * ดึงข้อมูลการเชื่อมต่อ Telegram จาก telegram_id
 */
function mo_telegram_get_link_by_tg_id($telegram_id) {
	$tg_id = preg_replace('/[^0-9]/', '', (string)$telegram_id);
	if ($tg_id === '') return null;
	if (!mo_telegram_ensure_schema()) return null;

	$res = mo_telegram_db_query("SELECT * FROM `web_user_telegram` WHERE telegram_id='" . $tg_id . "' LIMIT 1", $link);
	$row = $res ? mysqli_fetch_assoc($res) : null;
	return ($row && !empty($row['user_id'])) ? $row : null;
}

/**
 * ยกเลิกการเชื่อมต่อ Telegram ของบัญชี
 */
function mo_telegram_unlink($account_type, $user_id) {
	$uid = intval($user_id);
	if ($uid <= 0) return array('ok' => false, 'error' => 'บัญชีไม่ถูกต้อง');
	$acct = mo_telegram_norm_account_type($account_type);
	if (!mo_telegram_ensure_schema()) {
		return array('ok' => false, 'error' => mo_telegram_last_error());
	}
	$res = mo_telegram_db_query("DELETE FROM `web_user_telegram` WHERE account_type='" . $acct . "' AND user_id='" . $uid . "'", $link);
	if (!$res) {
		return array('ok' => false, 'error' => mo_telegram_last_error());
	}
	return array('ok' => true);
}

/**
 * ลบโทเคนที่หมดอายุนานแล้ว
 */
function mo_telegram_cleanup_tokens() {
	if (!mo_telegram_ensure_schema()) return;
	$cutoff = time() - 3600;
	mo_telegram_db_query("DELETE FROM `web_telegram_tokens` WHERE expires_at < '" . $cutoff . "'");
}

/**
 * สร้างลิงก์เชื่อมต่อบัญชีกับ Telegram Bot (อายุ 5 นาที)
 */
function mo_telegram_create_link_token($account_type, $user_id, $session_id) {
	$uid = intval($user_id);
	$acct = mo_telegram_norm_account_type($account_type);
	if ($uid <= 0) {
		return array('ok' => false, 'error' => 'ไม่พบข้อมูลบัญชีผู้ใช้');
	}
	if (!mo_telegram_is_ready()) {
		return array('ok' => false, 'error' => 'ผู้ดูแลระบบยังไม่ได้เปิดใช้งานระบบ Telegram Login');
	}
	$sid = trim((string)$session_id);
	if ($sid === '') {
		return array('ok' => false, 'error' => 'Session ไม่พร้อมใช้งาน กรุณารีเฟรชหน้าเว็บแล้วลองใหม่');
	}

	mo_telegram_cleanup_tokens();
	$now = time();
	$link = mo_telegram_db_connect();
	if (!$link) return array('ok' => false, 'error' => mo_telegram_last_error());

	// ยกเลิกคำขอเชื่อมต่อเดิมที่ยังไม่ถูกใช้ของบัญชีนี้
	@mysqli_query($link, "UPDATE `web_telegram_tokens` SET used_at='" . $now . "' WHERE token_type='link' AND account_type='" . $acct . "' AND user_id='" . $uid . "' AND used_at='0'");

	$raw = mo_telegram_random_hex(16);
	$thash = mo_telegram_hash_token($raw);
	$shash = mo_telegram_hash_token($sid);
	$exp = $now + MO_TG_TOKEN_TTL;
	$ip = defined('IPADDRESS') ? IPADDRESS : ($_SERVER['REMOTE_ADDR'] ?? '');

	$sql = "INSERT INTO `web_telegram_tokens` (`token_type`, `token_hash`, `account_type`, `user_id`, `telegram_id`, `session_hash`, `attempts`, `expires_at`, `used_at`, `created_at`, `ip`) VALUES ('link', '" . mo_telegram_sql_str($thash, $link) . "', '" . $acct . "', '" . $uid . "', '0', '" . mo_telegram_sql_str($shash, $link) . "', '0', '" . $exp . "', '0', '" . $now . "', '" . mo_telegram_sql_str($ip, $link) . "')";
	if (!@mysqli_query($link, $sql)) {
		return array('ok' => false, 'error' => mysqli_errno($link) . ': ' . mysqli_error($link));
	}

	$cfg = mo_telegram_get_config();
	return array(
		'ok' => true,
		'deep_link' => 'https://t.me/' . $cfg['bot_username'] . '?start=LINK_' . $raw,
		'command' => '/start LINK_' . $raw,
		'bot_username' => $cfg['bot_username'],
		'expires_in' => MO_TG_TOKEN_TTL,
	);
}

/**
 * ประมวลผลข้อความ /start ที่ได้รับจาก getUpdates
 */
function mo_telegram_handle_update_message($msg) {
	if (!is_array($msg)) return;
	$chat = isset($msg['chat']) && is_array($msg['chat']) ? $msg['chat'] : array();
	if (($chat['type'] ?? '') !== 'private') return;

	$from = isset($msg['from']) && is_array($msg['from']) ? $msg['from'] : array();
	$chat_id = (string)($chat['id'] ?? '');
	$from_id = (string)($from['id'] ?? '');
	if (!preg_match('/^-?\d+$/', $chat_id) || !preg_match('/^\d+$/', $from_id)) return;

	$cmd = mo_telegram_parse_start_command($msg['text'] ?? '');
	if (!$cmd) return;

	$link = mo_telegram_db_connect();
	if (!$link) return;
	$now = time();

	if ($cmd['mode'] === 'link') {
		$thash = mo_telegram_hash_token($cmd['token']);
		$q = "SELECT * FROM `web_telegram_tokens` WHERE token_type='link' AND token_hash='" . mo_telegram_sql_str($thash, $link) . "' AND used_at='0' AND expires_at>='" . $now . "' LIMIT 1";
		$res = @mysqli_query($link, $q);
		$tok = $res ? mysqli_fetch_assoc($res) : null;
		if (!$tok) {
			mo_telegram_send_message($chat_id, "❌ ลิงก์เชื่อมต่อหมดอายุหรือไม่ถูกต้อง กรุณากลับไปกดปุ่ม 'เชื่อมต่อ Telegram' ใหม่บนหน้าเว็บ E-Office");
			return;
		}

		$acct = mo_telegram_norm_account_type($tok['account_type']);
		$uid = intval($tok['user_id']);
		$target = mo_telegram_fetch_active_account($acct, $uid);
		if (!$target) {
			@mysqli_query($link, "UPDATE `web_telegram_tokens` SET used_at='" . $now . "' WHERE id='" . intval($tok['id']) . "'");
			mo_telegram_send_message($chat_id, "❌ ไม่พบบัญชีผู้ใช้งานนี้ หรือบัญชีถูกปิดการใช้งาน");
			return;
		}

		// ตรวจสอบว่าบัญชี Telegram นี้ผูกกับผู้ใช้งานอื่นอยู่หรือไม่
		$existing = mo_telegram_get_link_by_tg_id($from_id);
		if ($existing && ($existing['account_type'] !== $acct || intval($existing['user_id']) !== $uid)) {
			$other = mo_telegram_fetch_active_account($existing['account_type'], intval($existing['user_id']));
			if ($other !== null) {
				mo_telegram_send_message($chat_id, "⚠️ บัญชี Telegram นี้ถูกเชื่อมต่อกับบัญชีผู้ใช้อื่นในระบบอยู่แล้ว (" . $other['username'] . ")\nกรุณายกเลิกการเชื่อมต่อจากบัญชีเดิมก่อน");
				return;
			}
			@mysqli_query($link, "DELETE FROM `web_user_telegram` WHERE telegram_id='" . mo_telegram_sql_str($from_id, $link) . "'");
		}

		// ใช้โทเคนแบบอะตอมมิก (ใช้ได้ครั้งเดียว)
		@mysqli_query($link, "UPDATE `web_telegram_tokens` SET used_at='" . $now . "', telegram_id='" . mo_telegram_sql_str($from_id, $link) . "' WHERE id='" . intval($tok['id']) . "' AND used_at='0'");
		if (mysqli_affected_rows($link) !== 1) {
			mo_telegram_send_message($chat_id, "❌ ลิงก์เชื่อมต่อนี้ถูกใช้งานไปแล้ว กรุณาสร้างลิงก์ใหม่บนหน้าเว็บ");
			return;
		}

		$tg_user = trim((string)($from['username'] ?? ''));
		$tg_name = trim((string)($from['first_name'] ?? '') . ' ' . (string)($from['last_name'] ?? ''));
		$ins = "REPLACE INTO `web_user_telegram` (`account_type`, `user_id`, `telegram_id`, `chat_id`, `tg_username`, `tg_first_name`, `linked_at`, `notify_enabled`) VALUES ('" . $acct . "', '" . $uid . "', '" . mo_telegram_sql_str($from_id, $link) . "', '" . mo_telegram_sql_str($chat_id, $link) . "', '" . mo_telegram_sql_str($tg_user, $link) . "', '" . mo_telegram_sql_str($tg_name, $link) . "', '" . $now . "', '1')";
		@mysqli_query($link, $ins);

		mo_telegram_send_message($chat_id, "✅ เชื่อมต่อบัญชี E-Office เรียบร้อยแล้ว\nบัญชี: " . $target['_display_name'] . " (" . $target['username'] . ")\nคุณสามารถใช้ Telegram เข้าสู่ระบบได้ทันที");
		return;
	}

	if ($cmd['mode'] === 'login') {
		$thash = mo_telegram_hash_token($cmd['token']);
		$q = "SELECT * FROM `web_telegram_tokens` WHERE token_type='bot_login' AND token_hash='" . mo_telegram_sql_str($thash, $link) . "' AND used_at='0' AND user_id='0' AND expires_at>='" . $now . "' LIMIT 1";
		$res = @mysqli_query($link, $q);
		$tok = $res ? mysqli_fetch_assoc($res) : null;
		if (!$tok) {
			mo_telegram_send_message($chat_id, "❌ คำขอเข้าสู่ระบบหมดอายุหรือไม่ถูกต้อง กรุณากด 'เข้าสู่ระบบด้วย Telegram' ใหม่อีกครั้งบนหน้าเว็บ");
			return;
		}

		$existing = mo_telegram_get_link_by_tg_id($from_id);
		if (!$existing) {
			mo_telegram_send_message($chat_id, "⚠️ บัญชี Telegram นี้ยังไม่ได้เชื่อมต่อกับระบบ E-Office\nกรุณาเข้าสู่ระบบด้วยรหัสผ่านปกติก่อน แล้วไปที่เมนู 'แก้ไขข้อมูลส่วนตัว' เพื่อเชื่อมต่อ Telegram");
			return;
		}

		$acct = mo_telegram_norm_account_type($existing['account_type']);
		$uid = intval($existing['user_id']);
		$target = mo_telegram_fetch_active_account($acct, $uid);
		if (!$target) {
			mo_telegram_send_message($chat_id, "❌ บัญชีผู้ใช้งานนี้ถูกปิดการใช้งานหรือไม่พบในระบบ");
			return;
		}

		// อัปเดต chat_id / ชื่อ Telegram ล่าสุดให้ตรง
		$tg_user = trim((string)($from['username'] ?? ''));
		$tg_name = trim((string)($from['first_name'] ?? '') . ' ' . (string)($from['last_name'] ?? ''));
		@mysqli_query($link, "UPDATE `web_user_telegram` SET chat_id='" . mo_telegram_sql_str($chat_id, $link) . "', tg_username='" . mo_telegram_sql_str($tg_user, $link) . "', tg_first_name='" . mo_telegram_sql_str($tg_name, $link) . "' WHERE account_type='" . $acct . "' AND user_id='" . $uid . "'");

		@mysqli_query($link, "UPDATE `web_telegram_tokens` SET account_type='" . $acct . "', user_id='" . $uid . "', telegram_id='" . mo_telegram_sql_str($from_id, $link) . "' WHERE id='" . intval($tok['id']) . "' AND used_at='0' AND user_id='0'");
		if (mysqli_affected_rows($link) === 1) {
			mo_telegram_send_message($chat_id, "✅ ยืนยันการเข้าสู่ระบบ E-Office เรียบร้อยแล้ว\nบัญชี: " . $target['_display_name'] . " (" . $target['username'] . ")\nกรุณากลับไปที่หน้าเว็บเบราว์เซอร์ ระบบกำลังนำคุณเข้าสู่หน้าหลัก");
		}
		return;
	}

	// กรณีส่ง /start เฉยๆ
	$existing = mo_telegram_get_link_by_tg_id($from_id);
	if ($existing) {
		$target = mo_telegram_fetch_active_account($existing['account_type'], intval($existing['user_id']));
		if ($target) {
			mo_telegram_send_message($chat_id, "สวัสดีคุณ " . $target['_display_name'] . "\nบัญชี Telegram นี้เชื่อมต่อกับ E-Office (" . $target['username'] . ") เรียบร้อยแล้ว\nหากต้องการเข้าสู่ระบบ กรุณากดปุ่ม 'เข้าสู่ระบบด้วย Telegram' บนหน้าเว็บ");
			return;
		}
	}
	mo_telegram_send_message($chat_id, "สวัสดีครับ บอทนี้ใช้สำหรับเข้าสู่ระบบ E-Office\nกรุณาเข้าสู่ระบบด้วยรหัสผ่านปกติก่อน แล้วไปที่เมนู 'แก้ไขข้อมูลส่วนตัว' เพื่อกดเชื่อมต่อ Telegram");
}

/**
 * ดึงอัปเดตล่าสุดจาก Telegram Bot (getUpdates) พร้อมล็อกไฟล์กันชนกัน
 */
function mo_telegram_poll_updates($force = false) {
	if (!mo_telegram_is_ready()) {
		return array('ok' => false, 'throttled' => false, 'processed' => 0, 'error_code' => 0, 'error' => 'ระบบ Telegram ยังไม่พร้อมใช้งาน');
	}
	$link = mo_telegram_db_connect();
	if (!$link) {
		return array('ok' => false, 'throttled' => false, 'processed' => 0, 'error_code' => 0, 'error' => mo_telegram_last_error());
	}

	$lock_file = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'mo2570_tg_poll.lock';
	$fp = @fopen($lock_file, 'c+');
	if ($fp) {
		@flock($fp, LOCK_EX);
		rewind($fp);
		$last_ts = intval(trim((string)@fread($fp, 32)));
		if (!$force && $last_ts > 0 && (time() - $last_ts) < MO_TG_POLL_THROTTLE) {
			@flock($fp, LOCK_UN);
			@fclose($fp);
			return array('ok' => true, 'throttled' => true, 'processed' => 0, 'error_code' => 0, 'error' => '');
		}
	}

	$last_uid = 0;
	$q = @mysqli_query($link, "SELECT last_update_id FROM `web_telegram_config` WHERE id='1' LIMIT 1");
	if ($q && ($r = mysqli_fetch_assoc($q))) {
		$last_uid = intval($r['last_update_id']);
	}

	$params = array(
		'limit' => 100,
		'timeout' => 0,
		'allowed_updates' => json_encode(array('message')),
	);
	if ($last_uid > 0) {
		$params['offset'] = $last_uid + 1;
	}

	$api = mo_telegram_api('getUpdates', $params);
	if ($fp) {
		rewind($fp);
		@ftruncate($fp, 0);
		@fwrite($fp, (string)time());
		@fflush($fp);
	}

	if (empty($api['ok'])) {
		if ($fp) {
			@flock($fp, LOCK_UN);
			@fclose($fp);
		}
		$ecode = intval($api['error_code'] ?? 0);
		$desc = ($ecode === 409)
			? 'บอทนี้เปิด Webhook ค้างไว้อยู่ จึงใช้โหมด Polling ไม่ได้ กรุณาให้ Admin กด "ล้าง Webhook" ในหน้าผู้ดูแลระบบ'
			: (!empty($api['description']) ? $api['description'] : 'ดึงข้อมูลจาก Telegram ไม่สำเร็จ');
		return array('ok' => false, 'throttled' => false, 'processed' => 0, 'error_code' => $ecode, 'error' => $desc);
	}

	$updates = is_array($api['result']) ? $api['result'] : array();
	$max_uid = $last_uid;
	foreach ($updates as $u) {
		if (is_array($u) && isset($u['update_id'])) {
			$uid_val = intval($u['update_id']);
			if ($uid_val > $max_uid) $max_uid = $uid_val;
		}
	}
	if ($max_uid > $last_uid) {
		@mysqli_query($link, "UPDATE `web_telegram_config` SET last_update_id='" . $max_uid . "' WHERE id='1' AND last_update_id<'" . $max_uid . "'");
		$GLOBALS['__MO_TG_CONFIG_CACHE'] = null;
	}

	// ปล่อยล็อกก่อนประมวลผลส่งข้อความตอบกลับ เพื่อไม่ให้คำขออื่นค้างรอนาน
	if ($fp) {
		@flock($fp, LOCK_UN);
		@fclose($fp);
	}

	$processed = 0;
	foreach ($updates as $u) {
		if (is_array($u) && isset($u['message']) && is_array($u['message'])) {
			mo_telegram_handle_update_message($u['message']);
			$processed++;
		}
	}

	return array('ok' => true, 'throttled' => false, 'processed' => $processed, 'error_code' => 0, 'error' => '');
}

/**
 * สร้างคำขอเข้าสู่ระบบด้วย Bot Deep Link (ไม่ต้องกรอกรหัสผ่าน)
 */
function mo_telegram_create_bot_login_token($session_id) {
	if (!mo_telegram_is_ready()) {
		return array('ok' => false, 'error' => 'ระบบเข้าสู่ระบบด้วย Telegram ยังไม่เปิดใช้งาน');
	}
	$sid = trim((string)$session_id);
	if ($sid === '') {
		return array('ok' => false, 'error' => 'Session ไม่พร้อมใช้งาน กรุณารีเฟรชหน้าเว็บแล้วลองใหม่');
	}
	if (function_exists('mo_login_rate_check')) {
		$wait = mo_login_rate_check('__tg_bot_ip');
		if ($wait > 0) {
			return array('ok' => false, 'error' => 'ลองเข้าสู่ระบบผิดหลายครั้ง กรุณารอ ' . ceil($wait / 60) . ' นาทีแล้วลองใหม่');
		}
	}

	mo_telegram_cleanup_tokens();
	$link = mo_telegram_db_connect();
	if (!$link) return array('ok' => false, 'error' => mo_telegram_last_error());

	$now = time();
	$shash = mo_telegram_hash_token($sid);
	@mysqli_query($link, "UPDATE `web_telegram_tokens` SET used_at='" . $now . "' WHERE token_type='bot_login' AND session_hash='" . mo_telegram_sql_str($shash, $link) . "' AND used_at='0'");

	$raw = mo_telegram_random_hex(16);
	$thash = mo_telegram_hash_token($raw);
	$exp = $now + MO_TG_TOKEN_TTL;
	$ip = defined('IPADDRESS') ? IPADDRESS : ($_SERVER['REMOTE_ADDR'] ?? '');

	$sql = "INSERT INTO `web_telegram_tokens` (`token_type`, `token_hash`, `account_type`, `user_id`, `telegram_id`, `session_hash`, `attempts`, `expires_at`, `used_at`, `created_at`, `ip`) VALUES ('bot_login', '" . mo_telegram_sql_str($thash, $link) . "', 'user', '0', '0', '" . mo_telegram_sql_str($shash, $link) . "', '0', '" . $exp . "', '0', '" . $now . "', '" . mo_telegram_sql_str($ip, $link) . "')";
	if (!@mysqli_query($link, $sql)) {
		return array('ok' => false, 'error' => mysqli_errno($link) . ': ' . mysqli_error($link));
	}

	$cfg = mo_telegram_get_config();
	return array(
		'ok' => true,
		'raw_token' => $raw,
		'deep_link' => 'https://t.me/' . $cfg['bot_username'] . '?start=LOGIN_' . $raw,
		'command' => '/start LOGIN_' . $raw,
		'bot_username' => $cfg['bot_username'],
		'expires_in' => MO_TG_TOKEN_TTL,
	);
}

/**
 * ตรวจสอบสถานะการยืนยันเข้าสู่ระบบผ่าน Bot และสร้าง Session เมื่อยืนยันแล้ว
 */
function mo_telegram_poll_and_consume_bot_login($raw_token, $session_id) {
	if (!mo_telegram_is_ready()) {
		return array('ok' => false, 'status' => 'disabled', 'error' => 'ระบบ Telegram Login ปิดใช้งานอยู่');
	}
	$raw = strtolower(trim((string)$raw_token));
	$sid = trim((string)$session_id);
	if (!preg_match('/^[a-f0-9]{24,64}$/', $raw) || $sid === '') {
		return array('ok' => false, 'status' => 'expired', 'error' => 'คำขอเข้าสู่ระบบไม่ถูกต้อง กรุณากดเริ่มใหม่');
	}

	$poll = mo_telegram_poll_updates(false);
	if (empty($poll['ok']) && intval($poll['error_code'] ?? 0) === 409) {
		return array('ok' => false, 'status' => 'error', 'error' => $poll['error']);
	}

	$link = mo_telegram_db_connect();
	if (!$link) {
		return array('ok' => false, 'status' => 'error', 'error' => mo_telegram_last_error());
	}

	$thash = mo_telegram_hash_token($raw);
	$shash = mo_telegram_hash_token($sid);
	$res = @mysqli_query($link, "SELECT * FROM `web_telegram_tokens` WHERE token_type='bot_login' AND token_hash='" . mo_telegram_sql_str($thash, $link) . "' AND session_hash='" . mo_telegram_sql_str($shash, $link) . "' AND used_at='0' LIMIT 1");
	$row = $res ? mysqli_fetch_assoc($res) : null;
	if (!$row || intval($row['expires_at']) < time()) {
		return array('ok' => false, 'status' => 'expired', 'error' => 'คำขอเข้าสู่ระบบหมดอายุแล้ว กรุณากดเริ่มใหม่');
	}

	$uid = intval($row['user_id']);
	if ($uid <= 0) {
		return array('ok' => true, 'status' => 'pending');
	}

	$acct = mo_telegram_norm_account_type($row['account_type']);
	$now = time();
	@mysqli_query($link, "UPDATE `web_telegram_tokens` SET used_at='" . $now . "' WHERE id='" . intval($row['id']) . "' AND used_at='0'");
	if (mysqli_affected_rows($link) !== 1) {
		return array('ok' => false, 'status' => 'expired', 'error' => 'คำขอนี้ถูกใช้งานไปแล้ว กรุณากดเริ่มใหม่');
	}

	$user_row = mo_telegram_fetch_active_account($acct, $uid);
	$tg_link = mo_telegram_get_link($acct, $uid);
	if (!$user_row || !$tg_link || (string)$tg_link['telegram_id'] !== (string)$row['telegram_id']) {
		return array('ok' => false, 'status' => 'error', 'error' => 'บัญชีผู้ใช้หรือการเชื่อมต่อ Telegram ไม่ถูกต้อง');
	}

	mo_telegram_complete_login($acct, $user_row);
	return array(
		'ok' => true,
		'status' => 'authenticated',
		'redirect' => 'index.php',
		'display_name' => $user_row['_display_name'],
	);
}

/**
 * ส่งรหัส OTP 6 หลักไปยัง Telegram ของผู้ใช้
 */
function mo_telegram_request_otp($username) {
	if (!mo_telegram_is_ready()) {
		return array('ok' => false, 'error' => 'ระบบเข้าสู่ระบบด้วย Telegram ยังไม่เปิดใช้งาน');
	}
	$uname = trim((string)$username);
	if ($uname === '') {
		return array('ok' => false, 'error' => 'กรุณากรอกชื่อผู้ใช้ (Username)');
	}

	if (function_exists('mo_login_rate_check')) {
		$w1 = mo_login_rate_check($uname);
		$w2 = mo_login_rate_check('__tg_otp_ip');
		$wait = max($w1, $w2);
		if ($wait > 0) {
			return array('ok' => false, 'error' => 'ทำรายการผิดพลาดหลายครั้ง กรุณารอ ' . ceil($wait / 60) . ' นาทีแล้วลองใหม่');
		}
	}

	$found = mo_telegram_find_linked_account_by_username($uname);
	if (!$found) {
		if (function_exists('mo_login_rate_fail')) {
			mo_login_rate_fail($uname);
			mo_login_rate_fail('__tg_otp_ip');
		}
		return array('ok' => false, 'error' => 'ไม่พบชื่อผู้ใช้นี้ หรือบัญชีนี้ยังไม่ได้เชื่อมต่อ Telegram');
	}

	$acct = $found['account_type'];
	$uid = intval($found['user']['id']);
	$tg_link = $found['link'];
	$now = time();

	$link = mo_telegram_db_connect();
	if (!$link) return array('ok' => false, 'error' => mo_telegram_last_error());

	// ตรวจระยะรอขั้นต่ำ 60 วินาที
	$q_cool = @mysqli_query($link, "SELECT created_at FROM `web_telegram_tokens` WHERE token_type='otp' AND account_type='" . $acct . "' AND user_id='" . $uid . "' AND used_at='0' AND created_at>'" . ($now - MO_TG_OTP_COOLDOWN) . "' ORDER BY id DESC LIMIT 1");
	if ($q_cool && ($rc = mysqli_fetch_assoc($q_cool))) {
		$left = MO_TG_OTP_COOLDOWN - ($now - intval($rc['created_at']));
		if ($left > 0) {
			return array('ok' => false, 'error' => 'เพิ่งส่งรหัส OTP ไปแล้ว กรุณารอ ' . $left . ' วินาทีก่อนขอรหัสใหม่');
		}
	}

	// จำกัดจำนวนการขอ OTP ใน 10 นาทีต่อบัญชี
	$q_win = @mysqli_query($link, "SELECT COUNT(*) AS cnt FROM `web_telegram_tokens` WHERE token_type='otp' AND account_type='" . $acct . "' AND user_id='" . $uid . "' AND created_at>'" . ($now - 600) . "'");
	if ($q_win && ($rw = mysqli_fetch_assoc($q_win)) && intval($rw['cnt']) >= MO_TG_OTP_WINDOW_MAX) {
		return array('ok' => false, 'error' => 'ขอรหัส OTP บ่อยเกินไป กรุณารอสักครู่แล้วลองใหม่');
	}

	mo_telegram_cleanup_tokens();
	@mysqli_query($link, "UPDATE `web_telegram_tokens` SET used_at='" . $now . "' WHERE token_type='otp' AND account_type='" . $acct . "' AND user_id='" . $uid . "' AND used_at='0'");

	$otp = mo_telegram_random_otp();
	$ohash = mo_telegram_hash_otp($acct, $uid, $otp);
	$exp = $now + MO_TG_TOKEN_TTL;
	$ip = defined('IPADDRESS') ? IPADDRESS : ($_SERVER['REMOTE_ADDR'] ?? '');

	$sql = "INSERT INTO `web_telegram_tokens` (`token_type`, `token_hash`, `account_type`, `user_id`, `telegram_id`, `session_hash`, `attempts`, `expires_at`, `used_at`, `created_at`, `ip`) VALUES ('otp', '" . mo_telegram_sql_str($ohash, $link) . "', '" . $acct . "', '" . $uid . "', '" . mo_telegram_sql_str($tg_link['telegram_id'], $link) . "', '', '0', '" . $exp . "', '0', '" . $now . "', '" . mo_telegram_sql_str($ip, $link) . "')";
	if (!@mysqli_query($link, $sql)) {
		return array('ok' => false, 'error' => mysqli_errno($link) . ': ' . mysqli_error($link));
	}
	$tok_id = intval(mysqli_insert_id($link));

	$msg = "🔐 รหัส OTP สำหรับเข้าสู่ระบบ E-Office\nบัญชี: " . $found['user']['_display_name'] . " (" . $found['user']['username'] . ")\nรหัสของคุณคือ: " . $otp . "\n(ใช้ได้ภายใน 5 นาที หากคุณไม่ได้เป็นผู้ร้องขอ กรุณาเพิกเฉยข้อความนี้)";
	$sent = mo_telegram_send_message($tg_link['chat_id'], $msg);
	if (empty($sent['ok'])) {
		@mysqli_query($link, "UPDATE `web_telegram_tokens` SET used_at='" . $now . "' WHERE id='" . $tok_id . "'");
		return array('ok' => false, 'error' => 'ไม่สามารถส่งข้อความ OTP ทาง Telegram ได้: ' . (!empty($sent['description']) ? $sent['description'] : 'เกิดข้อผิดพลาด'));
	}

	return array(
		'ok' => true,
		'expires_in' => MO_TG_TOKEN_TTL,
		'cooldown' => MO_TG_OTP_COOLDOWN,
		'message' => 'ส่งรหัส OTP 6 หลักไปยัง Telegram ของคุณแล้ว (ใช้ได้ภายใน 5 นาที)',
	);
}

/**
 * ตรวจสอบรหัส OTP 6 หลักและเข้าสู่ระบบ
 */
function mo_telegram_verify_otp($username, $otp) {
	if (!mo_telegram_is_ready()) {
		return array('ok' => false, 'error' => 'ระบบเข้าสู่ระบบด้วย Telegram ยังไม่เปิดใช้งาน');
	}
	$uname = trim((string)$username);
	$code = preg_replace('/\s+/', '', (string)$otp);
	if ($uname === '' || !preg_match('/^\d{6}$/', $code)) {
		return array('ok' => false, 'error' => 'กรุณากรอกชื่อผู้ใช้และรหัส OTP ตัวเลข 6 หลัก');
	}

	if (function_exists('mo_login_rate_check')) {
		$wait = mo_login_rate_check($uname);
		if ($wait > 0) {
			return array('ok' => false, 'error' => 'เข้าสู่ระบบผิดหลายครั้ง กรุณารอ ' . ceil($wait / 60) . ' นาทีแล้วลองใหม่');
		}
	}

	$found = mo_telegram_find_linked_account_by_username($uname);
	if (!$found) {
		if (function_exists('mo_login_rate_fail')) mo_login_rate_fail($uname);
		return array('ok' => false, 'error' => 'รหัส OTP ไม่ถูกต้องหรือหมดอายุแล้ว');
	}

	$acct = $found['account_type'];
	$uid = intval($found['user']['id']);
	$now = time();
	$link = mo_telegram_db_connect();
	if (!$link) return array('ok' => false, 'error' => mo_telegram_last_error());

	$res = @mysqli_query($link, "SELECT * FROM `web_telegram_tokens` WHERE token_type='otp' AND account_type='" . $acct . "' AND user_id='" . $uid . "' AND used_at='0' AND expires_at>='" . $now . "' ORDER BY id DESC LIMIT 1");
	$row = $res ? mysqli_fetch_assoc($res) : null;
	if (!$row) {
		if (function_exists('mo_login_rate_fail')) mo_login_rate_fail($uname);
		return array('ok' => false, 'error' => 'รหัส OTP ไม่ถูกต้องหรือหมดอายุแล้ว กรุณาขอรหัสใหม่');
	}

	$attempts = intval($row['attempts']);
	if ($attempts >= MO_TG_OTP_MAX_ATTEMPTS) {
		@mysqli_query($link, "UPDATE `web_telegram_tokens` SET used_at='" . $now . "' WHERE id='" . intval($row['id']) . "'");
		return array('ok' => false, 'error' => 'กรอกรหัส OTP ผิดเกินจำนวนครั้งที่กำหนด กรุณาขอรหัสใหม่');
	}

	$expected_hash = (string)$row['token_hash'];
	$actual_hash = mo_telegram_hash_otp($acct, $uid, $code);
	if (!mo_telegram_hash_equals($expected_hash, $actual_hash)) {
		$new_att = $attempts + 1;
		$invalidate_sql = ($new_att >= MO_TG_OTP_MAX_ATTEMPTS) ? ", used_at='" . $now . "'" : "";
		@mysqli_query($link, "UPDATE `web_telegram_tokens` SET attempts='" . $new_att . "'" . $invalidate_sql . " WHERE id='" . intval($row['id']) . "'");
		if (function_exists('mo_login_rate_fail')) mo_login_rate_fail($uname);
		return array('ok' => false, 'error' => 'รหัส OTP ไม่ถูกต้อง');
	}

	@mysqli_query($link, "UPDATE `web_telegram_tokens` SET used_at='" . $now . "' WHERE id='" . intval($row['id']) . "' AND used_at='0'");
	if (mysqli_affected_rows($link) !== 1) {
		return array('ok' => false, 'error' => 'รหัส OTP นี้ถูกใช้งานไปแล้ว กรุณาขอรหัสใหม่');
	}

	mo_telegram_complete_login($acct, $found['user']);
	return array(
		'ok' => true,
		'redirect' => 'index.php',
		'display_name' => $found['user']['_display_name'],
	);
}

/**
 * สร้าง Session และอัปเดตสถานะผู้ใช้ออนไลน์เหมือน login.php
 */
function mo_telegram_complete_login($account_type, $user_row) {
	$acct = mo_telegram_norm_account_type($account_type);
	$uname = (string)($user_row['username'] ?? '');
	$pwd_hash = (string)($user_row['password'] ?? '');
	$uid = intval($user_row['id'] ?? 0);
	$ip = isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : '';
	$now_ts = time();
	$timeout = $now_ts - (defined('MO_SESSION_IDLE_TIMEOUT') ? intval(MO_SESSION_IDLE_TIMEOUT) : (30 * 60));

	$link = mo_telegram_db_connect();
	$online_tbl = defined('TB_useronline') ? TB_useronline : 'web_useronline';
	if ($link) {
		foreach (array('user_user', 'usersch_user', 'admin_user') as $old_k) {
			if (!empty($_SESSION[$old_k])) {
				@mysqli_query($link, "DELETE FROM `" . $online_tbl . "` WHERE useronline='" . mo_telegram_sql_str($_SESSION[$old_k], $link) . "'");
			}
		}
	}

	if (function_exists('mo_login_rate_reset')) {
		mo_login_rate_reset($uname);
		mo_login_rate_reset('__tg_otp_ip');
		mo_login_rate_reset('__tg_bot_ip');
	}

	if (session_status() === PHP_SESSION_ACTIVE) {
		@session_regenerate_id(true);
	}
	unset($_SESSION['admin_user'], $_SESSION['admin_pwd'], $_SESSION['mo_admin_pin'], $_SESSION['user_user'], $_SESSION['user_pwd'], $_SESSION['usersch_user'], $_SESSION['usersch_pwd']);

	if ($acct === 'usersch') {
		$_SESSION['usersch_user'] = $uname;
		$_SESSION['usersch_pwd'] = $pwd_hash;
		$target_tbl = defined('TB_usersch') ? TB_usersch : 'web_usersch';
	} else {
		$_SESSION['user_user'] = $uname;
		$_SESSION['user_pwd'] = $pwd_hash;
		if (function_exists('mo_staff_is_admin_id') && mo_staff_is_admin_id($user_row['id'] ?? 0)) {
			$_SESSION['admin_user'] = $uname;
			$_SESSION['admin_pwd'] = $pwd_hash;
		}
		$target_tbl = defined('TB_user') ? TB_user : 'web_user';
	}
	$_SESSION['ip'] = $ip;
	$_SESSION['timestamp2'] = $now_ts;

	if ($link) {
		$safe_u = mo_telegram_sql_str($uname, $link);
		$safe_ip = mo_telegram_sql_str($ip, $link);
		$q2 = @mysqli_query($link, "SELECT useronline FROM `" . $online_tbl . "` WHERE useronline='" . $safe_u . "' LIMIT 1");
		if ($q2 && mysqli_num_rows($q2) > 0) {
			@mysqli_query($link, "UPDATE `" . $online_tbl . "` SET post_date='" . $now_ts . "' WHERE useronline='" . $safe_u . "'");
		} else {
			@mysqli_query($link, "INSERT INTO `" . $online_tbl . "` (`post_date`, `useronline`) VALUES ('" . $now_ts . "', '" . $safe_u . "')");
		}
		@mysqli_query($link, "DELETE FROM `" . $online_tbl . "` WHERE post_date < '" . $timeout . "'");
	}
	$user_link = mo_telegram_user_db_connect();
	if ($user_link) {
		$safe_ip_u = mo_telegram_sql_str($ip, $user_link);
		@mysqli_query($user_link, "UPDATE `" . $target_tbl . "` SET last_date = update_date, pageview = pageview+1, ip = '" . $safe_ip_u . "' WHERE id='" . $uid . "'");
	}
}

/**
 * พิมพ์ CSS ร่วมของวิดเจ็ต Telegram เพียงครั้งเดียวต่อหน้า
 */
function mo_telegram_emit_widget_styles() {
	static $emitted = false;
	if ($emitted) return;
	$emitted = true;
	?>
<style type="text/css">
.mo-tg-box{margin:16px auto;padding:16px;border:1px solid #b6d4fe;border-radius:10px;background:#f7fbff;text-align:left;font-family:inherit;color:#1f2937;box-sizing:border-box}
.mo-tg-box--login{max-width:100%;margin:4px auto 0 auto}
.mo-tg-box--profile{max-width:760px;margin:18px auto}
.mo-tg-head{display:flex;align-items:center;gap:8px;font-size:15px;font-weight:700;color:#0b5ed7;margin-bottom:10px}
.mo-tg-head svg{width:20px;height:20px;fill:#0088cc;flex-shrink:0}
.mo-tg-badge{display:inline-block;padding:3px 9px;border-radius:999px;font-size:12px;font-weight:700}
.mo-tg-badge--ok{background:#d1e7dd;color:#0f5132}
.mo-tg-badge--off{background:#e2e8f0;color:#334155}
.mo-tg-btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;padding:9px 14px;border:none;border-radius:8px;font-size:13.5px;font-weight:700;cursor:pointer;text-decoration:none;box-sizing:border-box}
.mo-tg-btn--primary{background:#0088cc !important;border:1px solid #0088cc !important;color:#fff !important}
.mo-tg-btn--primary:hover{background:#0073ad !important;border-color:#0073ad !important;color:#fff !important;text-decoration:none}
.mo-tg-btn--sec{background:#fff !important;color:#1e293b !important;border:1px solid #cbd5e1 !important}
.mo-tg-btn--sec:hover{background:#f1f5f9 !important;color:#0f172a !important;text-decoration:none}
.mo-tg-btn--danger{background:#dc2626 !important;border:1px solid #dc2626 !important;color:#fff !important}
.mo-tg-btn--full{width:100%}
.mo-tg-tabs{display:flex;gap:4px;padding:4px;border-radius:8px;background:#e2eefb;margin-bottom:12px}
.mo-tg-tab{flex:1;padding:6px 8px;border:none !important;border-radius:6px;background:transparent !important;color:#334155 !important;font-size:12.5px;font-weight:700;cursor:pointer;text-align:center;transition:background .15s,color .15s}
.mo-tg-tab:hover{background:rgba(255,255,255,.65) !important;color:#0f172a !important}
.mo-tg-tab.is-active{background:#fff !important;color:#0088cc !important;box-shadow:0 1px 3px rgba(15,23,42,.12)}
.mo-tg-qr-wrap{text-align:center;margin:10px 0;padding:12px;background:#fff;border:1px solid #cbd5e1;border-radius:10px}
.mo-tg-qr-box{display:inline-flex;align-items:center;justify-content:center;padding:6px;background:#fff;border-radius:8px}
.mo-tg-qr-box svg{display:block;max-width:100%;height:auto}
.mo-tg-qr-hint{font-size:12.5px;color:#334155;margin-top:8px;line-height:1.45}
.mo-tg-qr-timer{display:inline-block;margin-top:6px;padding:2px 10px;border-radius:999px;background:#e0f2fe;color:#0369a1;font-size:12px;font-weight:700}
.mo-tg-manual{margin-top:8px;font-size:12px;color:#475569}
.mo-tg-manual summary{cursor:pointer;font-weight:600;color:#0088cc;user-select:none}
.mo-tg-field{margin-bottom:10px}
.mo-tg-field label{display:block;font-size:12px;font-weight:700;margin-bottom:4px;color:#334155}
.mo-tg-field input{width:100%;padding:7px 10px;border:1px solid #cbd5e1;border-radius:6px;font-size:13px;box-sizing:border-box;background:#fff;color:#0f172a}
.mo-tg-code-row{display:flex;gap:6px;margin-top:6px}
.mo-tg-code-row input{flex:1;font-family:monospace;font-size:12px;padding:6px 8px;border:1px solid #cbd5e1;border-radius:6px;background:#fff;color:#0f172a}
.mo-tg-msg{margin-top:10px;padding:8px 10px;border-radius:6px;font-size:12px;line-height:1.45;display:none}
.mo-tg-msg.is-info{display:block;background:#e0f2fe;color:#075985}
.mo-tg-msg.is-ok{display:block;background:#dcfce7;color:#166534}
.mo-tg-msg.is-err{display:block;background:#fee2e2;color:#991b1b}
.mo-tg-meta{font-size:13px;line-height:1.65;margin:8px 0 12px 0;color:#1e293b}
.mo-tg-actions{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.mo-tg-small{font-size:12px;color:#475569;line-height:1.5}
</style>
<?php
	$__qr_js = dirname(dirname(__FILE__)) . '/assets/js/qrcode-mini.js';
	$__qr_v = is_file($__qr_js) ? filemtime($__qr_js) : '1';
	echo '<script src="assets/js/qrcode-mini.js?v=' . $__qr_v . '"></script>' . "\n";
}

/**
 * แสดงกล่องเชื่อมต่อ Telegram ในหน้าแก้ไขข้อมูลส่วนตัว
 */
function mo_telegram_render_profile_widget($account_type, $user_id) {
	$acct = mo_telegram_norm_account_type($account_type);
	$uid = intval($user_id);
	if ($uid <= 0) return;

	mo_telegram_emit_widget_styles();
	$ready = mo_telegram_is_ready();
	$link_row = mo_telegram_get_link($acct, $uid);
	$csrf = mo_csrf_token();
	$cfg = mo_telegram_get_config();
	$dom_id = 'moTgProfile_' . $acct . '_' . $uid;

	$tg_svg = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9.04 15.47l-.38 5.36c.54 0 .78-.23 1.06-.51l2.55-2.44 5.29 3.87c.97.53 1.66.25 1.92-.89l3.48-16.32h.01c.31-1.44-.52-2-1.46-1.65L1.11 10.62c-1.39.54-1.37 1.32-.24 1.67l5.22 1.63 12.12-7.58c.57-.38 1.09-.17.66.21"/></svg>';
	?>
<div class="mo-tg-box mo-tg-box--profile" id="<?php echo htmlspecialchars($dom_id, ENT_QUOTES, 'UTF-8'); ?>">
	<div class="mo-tg-head">
		<?php echo $tg_svg; ?>
		<span>เชื่อมต่อ Telegram (เข้าสู่ระบบ &amp; แจ้งเตือน)</span>
		<span class="mo-tg-badge <?php echo $link_row ? 'mo-tg-badge--ok' : 'mo-tg-badge--off'; ?>" data-role="badge">
			<?php echo $link_row ? 'เชื่อมต่อแล้ว' : 'ยังไม่เชื่อมต่อ'; ?>
		</span>
	</div>
	<?php if (!$ready) { ?>
		<div class="mo-tg-small">
			ขณะนี้ผู้ดูแลระบบยังไม่ได้ตั้งค่าหรือเปิดใช้งานระบบ Telegram Login
			<?php if ($link_row) { ?>
				<div class="mo-tg-meta">บัญชี Telegram ที่ผูกไว้เดิม: <b><?php echo htmlspecialchars($link_row['tg_first_name'] !== '' ? $link_row['tg_first_name'] : $link_row['tg_username'], ENT_QUOTES, 'UTF-8'); ?></b></div>
			<?php } ?>
		</div>
	<?php } else { ?>
		<div data-role="linked-view" style="<?php echo $link_row ? '' : 'display:none;'; ?>">
			<div class="mo-tg-meta">
				บัญชี Telegram ที่เชื่อมต่อ:
				<b data-role="tg-name"><?php echo htmlspecialchars($link_row ? ($link_row['tg_first_name'] !== '' ? $link_row['tg_first_name'] : '-') : '', ENT_QUOTES, 'UTF-8'); ?></b>
				<span data-role="tg-user"><?php echo ($link_row && $link_row['tg_username'] !== '') ? '(@' . htmlspecialchars($link_row['tg_username'], ENT_QUOTES, 'UTF-8') . ')' : ''; ?></span>
				<br>
				Telegram ID: <code data-role="tg-id"><?php echo htmlspecialchars($link_row ? (string)$link_row['telegram_id'] : '', ENT_QUOTES, 'UTF-8'); ?></code>
				&nbsp;|&nbsp; เชื่อมต่อเมื่อ: <span data-role="tg-date"><?php echo htmlspecialchars($link_row ? (string)$link_row['linked_at_thai'] : '', ENT_QUOTES, 'UTF-8'); ?></span>
			</div>
			<div class="mo-tg-actions">
				<button type="button" class="mo-tg-btn mo-tg-btn--primary" data-role="btn-test">ส่งข้อความทดสอบ</button>
				<button type="button" class="mo-tg-btn mo-tg-btn--danger" data-role="btn-unlink">ยกเลิกการเชื่อมต่อ Telegram</button>
			</div>

			<?php
			$np = mo_telegram_get_notify_prefs($acct, $uid);
			$catalog = mo_telegram_notify_catalog($acct);
			?>
			<div class="mt-3 pt-3 border-top" data-role="notify-panel">
				<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
					<div class="form-check form-switch m-0">
						<input class="form-check-input" type="checkbox" role="switch" id="<?php echo htmlspecialchars($dom_id . '_master', ENT_QUOTES, 'UTF-8'); ?>" data-role="notify-master"<?php echo !empty($np['enabled']) ? ' checked' : ''; ?>>
						<label class="form-check-label fw-bold" for="<?php echo htmlspecialchars($dom_id . '_master', ENT_QUOTES, 'UTF-8'); ?>">เปิดรับการแจ้งเตือนผ่าน Telegram</label>
					</div>
					<div class="d-flex gap-1">
						<button type="button" class="mo-tg-btn mo-tg-btn--sec py-1 px-2" style="font-size:12px;" data-role="btn-notify-all">เลือกทั้งหมด</button>
						<button type="button" class="mo-tg-btn mo-tg-btn--sec py-1 px-2" style="font-size:12px;" data-role="btn-notify-none">ปิดทั้งหมด</button>
					</div>
				</div>
				<?php if ($acct === 'usersch') { ?>
				<div class="mo-tg-small mb-2">แจ้งเตือนเฉพาะเมื่อมีหนังสือราชการส่งมาถึงโรงเรียนจากเขตพื้นที่ฯ หรือจากโรงเรียนอื่นเท่านั้น</div>
				<?php } ?>
				<div class="row row-cols-1 row-cols-md-2 g-2 mb-3" data-role="notify-list">
					<?php foreach ($catalog as $nk => $ninfo) {
						$cid = $dom_id . '_np_' . $nk;
						$checked = !empty($np['prefs'][$nk]);
					?>
					<div class="col">
						<label class="d-flex align-items-start gap-2 p-2 bg-white border rounded h-100" style="cursor:pointer;" for="<?php echo htmlspecialchars($cid, ENT_QUOTES, 'UTF-8'); ?>">
							<input class="form-check-input mt-1 flex-shrink-0" type="checkbox" id="<?php echo htmlspecialchars($cid, ENT_QUOTES, 'UTF-8'); ?>" data-notify-key="<?php echo htmlspecialchars($nk, ENT_QUOTES, 'UTF-8'); ?>"<?php echo $checked ? ' checked' : ''; ?>>
							<span class="small lh-sm">
								<span class="fw-bold d-block text-dark"><?php echo $ninfo['icon'] . ' ' . htmlspecialchars($ninfo['label'], ENT_QUOTES, 'UTF-8'); ?></span>
								<span class="text-muted" style="font-size:11.5px;"><?php echo htmlspecialchars($ninfo['desc'], ENT_QUOTES, 'UTF-8'); ?></span>
							</span>
						</label>
					</div>
					<?php } ?>
				</div>
				<button type="button" class="mo-tg-btn mo-tg-btn--primary" data-role="btn-save-notify">บันทึกการตั้งค่าแจ้งเตือน</button>
			</div>
		</div>

		<div data-role="unlinked-view" style="<?php echo $link_row ? 'display:none;' : ''; ?>">
			<div class="mo-tg-small" style="margin-bottom:10px;">
				<?php if ($acct === 'usersch') { ?>
				ผูกบัญชีกับบอท <b>@<?php echo htmlspecialchars($cfg['bot_username'], ENT_QUOTES, 'UTF-8'); ?></b> เพื่อใช้เข้าสู่ระบบ และรับแจ้งเตือนเมื่อมีหนังสือราชการส่งมาถึงโรงเรียน (จากเขตพื้นที่ฯ หรือจากโรงเรียนอื่นเท่านั้น)
				<?php } else { ?>
				ผูกบัญชีกับบอท <b>@<?php echo htmlspecialchars($cfg['bot_username'], ENT_QUOTES, 'UTF-8'); ?></b> เพื่อใช้เข้าสู่ระบบโดยไม่ต้องจำรหัสผ่านหรือรับรหัส OTP ทาง Telegram
				<?php } ?>
			</div>
			<div class="mo-tg-actions">
				<button type="button" class="mo-tg-btn mo-tg-btn--primary" data-role="btn-start-link">เชื่อมต่อ Telegram</button>
			</div>
			<div data-role="link-steps" style="display:none; margin-top:12px; padding-top:10px; border-top:1px dashed #93c5fd;">
				<div class="mo-tg-qr-wrap" data-role="link-qr-wrap" style="display:none;">
					<div class="mo-tg-qr-box" data-role="link-qr"></div>
					<div class="mo-tg-qr-hint">ใช้กล้องมือถือสแกน QR Code เพื่อเปิด <b>@<?php echo htmlspecialchars($cfg['bot_username'], ENT_QUOTES, 'UTF-8'); ?></b> แล้วกดปุ่ม <b>Start</b><br>หน้านี้จะเชื่อมต่อให้อัตโนมัติ</div>
					<div class="mo-tg-qr-timer">หมดอายุใน <span data-role="countdown">05:00</span></div>
				</div>
				<div class="mo-tg-actions" style="margin-bottom:8px;">
					<a href="#" target="_blank" rel="noopener noreferrer" class="mo-tg-btn mo-tg-btn--primary" data-role="deep-link">เปิด Telegram แล้วกด Start</a>
					<button type="button" class="mo-tg-btn mo-tg-btn--sec" data-role="btn-check-now">ตรวจสอบการเชื่อมต่อทันที</button>
				</div>
				<div class="mo-tg-small">
					หรือเปิดแชท <b>@<?php echo htmlspecialchars($cfg['bot_username'], ENT_QUOTES, 'UTF-8'); ?></b> บนมือถือ แล้วส่งคำสั่งนี้:
				</div>
				<div class="mo-tg-code-row">
					<input type="text" readonly="readonly" value="" data-role="cmd-input" onclick="this.select();">
					<button type="button" class="mo-tg-btn mo-tg-btn--sec" data-role="btn-copy">คัดลอก</button>
				</div>
			</div>
		</div>
		<div class="mo-tg-msg" data-role="status-msg"></div>
	<?php } ?>
</div>
<?php if ($ready) { ?>
<script type="text/javascript">
(function(){
	var root = document.getElementById(<?php echo json_encode($dom_id); ?>);
	if (!root) return;
	var csrf = <?php echo json_encode($csrf); ?>;
	var linkedView = root.querySelector('[data-role="linked-view"]');
	var unlinkedView = root.querySelector('[data-role="unlinked-view"]');
	var badge = root.querySelector('[data-role="badge"]');
	var statusMsg = root.querySelector('[data-role="status-msg"]');
	var linkSteps = root.querySelector('[data-role="link-steps"]');
	var linkQrWrap = root.querySelector('[data-role="link-qr-wrap"]');
	var linkQr = root.querySelector('[data-role="link-qr"]');
	var deepLinkEl = root.querySelector('[data-role="deep-link"]');
	var cmdInput = root.querySelector('[data-role="cmd-input"]');
	var countdownEl = root.querySelector('[data-role="countdown"]');
	var pollTimer = null;
	var tickTimer = null;
	var expireAt = 0;

	function setMsg(text, kind) {
		if (!text) { statusMsg.className = 'mo-tg-msg'; statusMsg.textContent = ''; return; }
		statusMsg.className = 'mo-tg-msg is-' + (kind || 'info');
		statusMsg.textContent = text;
	}
	function stopTimers() {
		if (pollTimer) { clearInterval(pollTimer); pollTimer = null; }
		if (tickTimer) { clearInterval(tickTimer); tickTimer = null; }
	}
	function postAction(act, extra) {
		var fd = new FormData();
		fd.append('tg_action', act);
		fd.append('csrf_token', csrf);
		if (extra) {
			for (var k in extra) {
				if (Object.prototype.hasOwnProperty.call(extra, k)) fd.append(k, extra[k]);
			}
		}
		return fetch('telegram_auth.php', { method: 'POST', credentials: 'same-origin', body: fd })
			.then(function(r){ return r.json(); });
	}
	function showLinked(info) {
		stopTimers();
		root.querySelector('[data-role="tg-name"]').textContent = info.tg_first_name || '-';
		root.querySelector('[data-role="tg-user"]').textContent = info.tg_username ? ('(@' + info.tg_username + ')') : '';
		root.querySelector('[data-role="tg-id"]').textContent = info.telegram_id || '';
		root.querySelector('[data-role="tg-date"]').textContent = info.linked_at_thai || '-';
		badge.className = 'mo-tg-badge mo-tg-badge--ok';
		badge.textContent = 'เชื่อมต่อแล้ว';
		unlinkedView.style.display = 'none';
		linkSteps.style.display = 'none';
		linkedView.style.display = '';
	}
	function showUnlinked() {
		stopTimers();
		badge.className = 'mo-tg-badge mo-tg-badge--off';
		badge.textContent = 'ยังไม่เชื่อมต่อ';
		linkedView.style.display = 'none';
		unlinkedView.style.display = '';
		linkSteps.style.display = 'none';
	}
	function checkLinkOnce() {
		postAction('poll_link').then(function(res){
			if (res && res.linked) {
				showLinked(res.link || {});
				setMsg('เชื่อมต่อบัญชี Telegram เรียบร้อยแล้ว!', 'ok');
			} else if (res && res.error && res.error_code === 409) {
				stopTimers();
				setMsg(res.error, 'err');
			}
		}).catch(function(){});
	}
	function startCountdown(sec) {
		expireAt = Date.now() + (sec * 1000);
		if (tickTimer) clearInterval(tickTimer);
		tickTimer = setInterval(function(){
			var left = Math.max(0, Math.floor((expireAt - Date.now()) / 1000));
			var m = Math.floor(left / 60);
			var s = left % 60;
			countdownEl.textContent = (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
			if (left <= 0) {
				stopTimers();
				setMsg('ลิงก์เชื่อมต่อหมดอายุแล้ว กรุณากดปุ่ม "เชื่อมต่อ Telegram" ใหม่อีกครั้ง', 'err');
			}
		}, 1000);
	}

	root.querySelector('[data-role="btn-start-link"]').addEventListener('click', function(){
		setMsg('กำลังสร้างลิงก์เชื่อมต่อ Telegram...', 'info');
		postAction('start_link').then(function(res){
			if (!res || !res.ok) {
				setMsg((res && res.error) ? res.error : 'ไม่สามารถสร้างลิงก์เชื่อมต่อได้', 'err');
				return;
			}
			deepLinkEl.href = res.deep_link;
			cmdInput.value = res.command;
			if (linkQr && window.MoQRCode) {
				try {
					linkQr.innerHTML = window.MoQRCode.renderSvg(res.deep_link, 196);
					if (linkQrWrap) linkQrWrap.style.display = '';
				} catch (e) {
					linkQr.innerHTML = '';
					if (linkQrWrap) linkQrWrap.style.display = 'none';
				}
			}
			linkSteps.style.display = '';
			setMsg('สแกน QR Code ด้วยมือถือ หรือกดเปิด Telegram แล้วแตะปุ่ม Start ระบบกำลังรอตรวจสอบอัตโนมัติ...', 'info');
			stopTimers();
			startCountdown(res.expires_in || 300);
			pollTimer = setInterval(checkLinkOnce, 2500);
		}).catch(function(){ setMsg('เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์', 'err'); });
	});

	root.querySelector('[data-role="btn-check-now"]').addEventListener('click', function(){
		setMsg('กำลังตรวจสอบการเชื่อมต่อ...', 'info');
		postAction('poll_link').then(function(res){
			if (res && res.linked) {
				showLinked(res.link || {});
				setMsg('เชื่อมต่อบัญชี Telegram เรียบร้อยแล้ว!', 'ok');
			} else if (res && res.error) {
				setMsg(res.error, 'err');
			} else {
				setMsg('ยังไม่พบการกด Start ใน Telegram กรุณากด Start แล้วลองตรวจอีกครั้ง', 'info');
			}
		}).catch(function(){ setMsg('ตรวจสอบไม่สำเร็จ', 'err'); });
	});

	root.querySelector('[data-role="btn-copy"]').addEventListener('click', function(){
		if (!cmdInput.value) return;
		cmdInput.select();
		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(cmdInput.value);
		} else {
			try { document.execCommand('copy'); } catch (e) {}
		}
		setMsg('คัดลอกคำสั่งแล้ว นำไปวางส่งในแชท Telegram ได้เลย', 'info');
	});

	root.querySelector('[data-role="btn-test"]').addEventListener('click', function(){
		setMsg('กำลังส่งข้อความทดสอบไปยัง Telegram...', 'info');
		postAction('test_message').then(function(res){
			if (res && res.ok) setMsg(res.message || 'ส่งข้อความทดสอบสำเร็จ กรุณาตรวจสอบใน Telegram', 'ok');
			else setMsg((res && res.error) ? res.error : 'ส่งข้อความทดสอบไม่สำเร็จ', 'err');
		}).catch(function(){ setMsg('ส่งข้อความทดสอบไม่สำเร็จ', 'err'); });
	});

	root.querySelector('[data-role="btn-unlink"]').addEventListener('click', function(){
		if (!confirm('ยืนยันการยกเลิกเชื่อมต่อ Telegram กับบัญชีนี้ ?')) return;
		postAction('unlink').then(function(res){
			if (res && res.ok) {
				showUnlinked();
				setMsg('ยกเลิกการเชื่อมต่อ Telegram เรียบร้อยแล้ว', 'ok');
			} else {
				setMsg((res && res.error) ? res.error : 'ยกเลิกการเชื่อมต่อไม่สำเร็จ', 'err');
			}
		}).catch(function(){ setMsg('เกิดข้อผิดพลาดในการยกเลิกการเชื่อมต่อ', 'err'); });
	});

	var notifyMaster = root.querySelector('[data-role="notify-master"]');
	var notifyList = root.querySelector('[data-role="notify-list"]');
	var btnNotifyAll = root.querySelector('[data-role="btn-notify-all"]');
	var btnNotifyNone = root.querySelector('[data-role="btn-notify-none"]');
	var btnSaveNotify = root.querySelector('[data-role="btn-save-notify"]');

	function syncNotifyOpacity() {
		if (!notifyList || !notifyMaster) return;
		notifyList.style.opacity = notifyMaster.checked ? '1' : '0.5';
	}
	if (notifyMaster) {
		notifyMaster.addEventListener('change', syncNotifyOpacity);
		syncNotifyOpacity();
	}
	if (btnNotifyAll) {
		btnNotifyAll.addEventListener('click', function(){
			if (notifyMaster) notifyMaster.checked = true;
			var cbs = root.querySelectorAll('[data-notify-key]');
			for (var i = 0; i < cbs.length; i++) cbs[i].checked = true;
			syncNotifyOpacity();
		});
	}
	if (btnNotifyNone) {
		btnNotifyNone.addEventListener('click', function(){
			var cbs = root.querySelectorAll('[data-notify-key]');
			for (var i = 0; i < cbs.length; i++) cbs[i].checked = false;
			syncNotifyOpacity();
		});
	}
	if (btnSaveNotify) {
		btnSaveNotify.addEventListener('click', function(){
			var prefs = {};
			var cbs = root.querySelectorAll('[data-notify-key]');
			for (var i = 0; i < cbs.length; i++) {
				prefs[cbs[i].getAttribute('data-notify-key')] = cbs[i].checked ? 1 : 0;
			}
			setMsg('กำลังบันทึกการตั้งค่าการแจ้งเตือน...', 'info');
			postAction('save_notify_prefs', {
				notify_enabled: (notifyMaster && notifyMaster.checked) ? '1' : '0',
				notify_prefs: JSON.stringify(prefs)
			}).then(function(res){
				if (res && res.ok) setMsg(res.message || 'บันทึกการตั้งค่าเรียบร้อยแล้ว', 'ok');
				else setMsg((res && res.error) ? res.error : 'บันทึกไม่สำเร็จ', 'err');
			}).catch(function(){ setMsg('บันทึกไม่สำเร็จ กรุณาลองใหม่', 'err'); });
		});
	}

	document.addEventListener('visibilitychange', function(){
		if (!document.hidden && pollTimer) checkLinkOnce();
	});
})();
</script>
<?php } ?>
	<?php
}

/**
 * แสดงกล่องเข้าสู่ระบบด้วย Telegram (วิธี A: Bot Deep Link + OTP 6 หลัก)
 */
function mo_telegram_render_login_widget($widget_id = 'main') {
	if (!mo_telegram_is_ready()) return;

	mo_telegram_emit_widget_styles();
	$wid = preg_replace('/[^A-Za-z0-9_-]/', '', (string)$widget_id);
	if ($wid === '') $wid = 'main';
	$dom_id = 'moTgLogin_' . $wid;
	$csrf = mo_csrf_token();
	$cfg = mo_telegram_get_config();
	$tg_svg = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9.04 15.47l-.38 5.36c.54 0 .78-.23 1.06-.51l2.55-2.44 5.29 3.87c.97.53 1.66.25 1.92-.89l3.48-16.32h.01c.31-1.44-.52-2-1.46-1.65L1.11 10.62c-1.39.54-1.37 1.32-.24 1.67l5.22 1.63 12.12-7.58c.57-.38 1.09-.17.66.21"/></svg>';
	?>
<div class="mo-tg-box mo-tg-box--login" id="<?php echo htmlspecialchars($dom_id, ENT_QUOTES, 'UTF-8'); ?>">
	<div class="mo-tg-head">
		<?php echo $tg_svg; ?>
		<span>เข้าสู่ระบบด้วย Telegram</span>
	</div>
	<div class="mo-tg-tabs" role="tablist">
		<button type="button" class="mo-tg-tab is-active" data-tab="bot" role="tab" aria-selected="true">สแกน QR / แอป Telegram</button>
		<button type="button" class="mo-tg-tab" data-tab="otp" role="tab" aria-selected="false">รหัส OTP 6 หลัก</button>
	</div>

	<div data-pane="bot">
		<div class="mo-tg-small" style="margin-bottom:10px;">
			ไม่ต้องพิมพ์ชื่อผู้ใช้หรือรหัสผ่าน — บนคอมพิวเตอร์ <b>สแกน QR ด้วยมือถือ</b> หรือบนมือถือ <b>เด้งเปิดแอป Telegram อัตโนมัติ</b>
		</div>
		<button type="button" class="mo-tg-btn mo-tg-btn--primary mo-tg-btn--full" data-role="btn-start-bot">เข้าสู่ระบบด้วย Telegram</button>
		<div data-role="bot-steps" style="display:none; margin-top:10px; padding-top:10px; border-top:1px dashed #93c5fd;">
			<div class="mo-tg-qr-wrap" data-role="bot-qr-wrap">
				<div class="mo-tg-qr-box" data-role="bot-qr"></div>
				<div class="mo-tg-qr-hint">ใช้กล้องมือถือสแกน QR Code เพื่อเปิด <b>@<?php echo htmlspecialchars($cfg['bot_username'], ENT_QUOTES, 'UTF-8'); ?></b> แล้วกดปุ่ม <b>Start</b><br>หน้านี้จะเข้าสู่ระบบให้อัตโนมัติ</div>
				<div class="mo-tg-qr-timer">หมดอายุใน <span data-role="bot-countdown">05:00</span></div>
			</div>
			<a href="#" target="_blank" rel="noopener noreferrer" class="mo-tg-btn mo-tg-btn--primary mo-tg-btn--full" data-role="bot-deep-link" style="margin-bottom:8px;">เปิดแอป Telegram เพื่อกด Start ยืนยัน</a>
			<button type="button" class="mo-tg-btn mo-tg-btn--sec mo-tg-btn--full" data-role="btn-poll-bot">ตรวจสอบสถานะตอนนี้</button>
			<details class="mo-tg-manual">
				<summary>คัดลอกคำสั่งส่งให้บอทด้วยตนเอง</summary>
				<div class="mo-tg-code-row">
					<input type="text" readonly="readonly" value="" data-role="bot-cmd" onclick="this.select();">
					<button type="button" class="mo-tg-btn mo-tg-btn--sec" data-role="btn-copy-bot">คัดลอก</button>
				</div>
			</details>
		</div>
	</div>

	<div data-pane="otp" style="display:none;">
		<div class="mo-tg-field">
			<label for="<?php echo htmlspecialchars($dom_id . '_user', ENT_QUOTES, 'UTF-8'); ?>">ชื่อผู้ใช้ (Username)</label>
			<input type="text" id="<?php echo htmlspecialchars($dom_id . '_user', ENT_QUOTES, 'UTF-8'); ?>" data-role="otp-user" autocomplete="username" placeholder="กรอกชื่อผู้ใช้ในระบบ E-Office">
		</div>
		<button type="button" class="mo-tg-btn mo-tg-btn--primary mo-tg-btn--full" data-role="btn-req-otp">ส่งรหัส OTP ทาง Telegram</button>
		<div data-role="otp-verify-box" style="display:none; margin-top:10px; padding-top:10px; border-top:1px dashed #93c5fd;">
			<div class="mo-tg-field">
				<label for="<?php echo htmlspecialchars($dom_id . '_otp', ENT_QUOTES, 'UTF-8'); ?>">รหัส OTP 6 หลัก</label>
				<input type="text" id="<?php echo htmlspecialchars($dom_id . '_otp', ENT_QUOTES, 'UTF-8'); ?>" data-role="otp-code" maxlength="6" inputmode="numeric" autocomplete="one-time-code" placeholder="เช่น 123456">
			</div>
			<button type="button" class="mo-tg-btn mo-tg-btn--primary mo-tg-btn--full" data-role="btn-verify-otp">ยืนยันรหัส OTP เข้าสู่ระบบ</button>
		</div>
	</div>

	<div class="mo-tg-msg" data-role="login-msg"></div>
</div>
<script type="text/javascript">
(function(){
	var root = document.getElementById(<?php echo json_encode($dom_id); ?>);
	if (!root) return;
	var csrf = <?php echo json_encode($csrf); ?>;
	var msgEl = root.querySelector('[data-role="login-msg"]');
	var tabs = root.querySelectorAll('.mo-tg-tab');
	var paneBot = root.querySelector('[data-pane="bot"]');
	var paneOtp = root.querySelector('[data-pane="otp"]');
	var botSteps = root.querySelector('[data-role="bot-steps"]');
	var botQrWrap = root.querySelector('[data-role="bot-qr-wrap"]');
	var botQr = root.querySelector('[data-role="bot-qr"]');
	var botDeepLink = root.querySelector('[data-role="bot-deep-link"]');
	var botCmd = root.querySelector('[data-role="bot-cmd"]');
	var botCountdown = root.querySelector('[data-role="bot-countdown"]');
	var isMobile = /Android|iPhone|iPad|iPod|Mobile/i.test(navigator.userAgent || '');
	var otpUser = root.querySelector('[data-role="otp-user"]');
	var otpVerifyBox = root.querySelector('[data-role="otp-verify-box"]');
	var otpCode = root.querySelector('[data-role="otp-code"]');
	var rawToken = '';
	var pollTimer = null;
	var tickTimer = null;
	var expireAt = 0;
	var STORE_KEY = 'mo_tg_bot_pending';

	function setMsg(text, kind) {
		if (!text) { msgEl.className = 'mo-tg-msg'; msgEl.textContent = ''; return; }
		msgEl.className = 'mo-tg-msg is-' + (kind || 'info');
		msgEl.textContent = text;
	}
	function stopTimers() {
		if (pollTimer) { clearInterval(pollTimer); pollTimer = null; }
		if (tickTimer) { clearInterval(tickTimer); tickTimer = null; }
	}
	function savePending(data) {
		try { sessionStorage.setItem(STORE_KEY, JSON.stringify(data)); } catch (e) {}
	}
	function clearPending() {
		try { sessionStorage.removeItem(STORE_KEY); } catch (e) {}
	}
	function loadPending() {
		try {
			var s = sessionStorage.getItem(STORE_KEY);
			if (!s) return null;
			var obj = JSON.parse(s);
			if (obj && obj.token && obj.expireAt && obj.expireAt > Date.now()) return obj;
			clearPending();
		} catch (e) {}
		return null;
	}
	function toTgAppUrl(deepLink) {
		var m = String(deepLink || '').match(/^https?:\/\/t\.me\/([^/?#]+)\?start=([^&#]+)/i);
		if (!m) return '';
		return 'tg://resolve?domain=' + encodeURIComponent(m[1]) + '&start=' + encodeURIComponent(m[2]);
	}
	function postAction(act, extra) {
		var fd = new FormData();
		fd.append('tg_action', act);
		fd.append('csrf_token', csrf);
		if (extra) {
			for (var k in extra) {
				if (Object.prototype.hasOwnProperty.call(extra, k)) fd.append(k, extra[k]);
			}
		}
		return fetch('telegram_auth.php', { method: 'POST', credentials: 'same-origin', body: fd })
			.then(function(r){ return r.json(); });
	}
	function pollBotOnce() {
		if (!rawToken) return;
		postAction('poll_bot_login', { raw_token: rawToken }).then(function(res){
			if (!res) return;
			if (res.status === 'authenticated') {
				stopTimers();
				clearPending();
				rawToken = '';
				setMsg('ยืนยันสำเร็จ กำลังนำคุณเข้าสู่ระบบ...', 'ok');
				window.location.href = res.redirect || 'index.php';
			} else if (res.status === 'expired' || res.status === 'error') {
				stopTimers();
				clearPending();
				rawToken = '';
				setMsg(res.error || 'คำขอหมดอายุแล้ว กรุณากดเริ่มใหม่', 'err');
			}
		}).catch(function(){});
	}
	function showBotUi(token, deepLink, command, expAt, autoJump) {
		rawToken = token;
		expireAt = expAt;
		botDeepLink.href = deepLink;
		botDeepLink.setAttribute('target', '_blank');
		botCmd.value = command || '';
		if (botQr && window.MoQRCode) {
			try {
				botQr.innerHTML = window.MoQRCode.renderSvg(deepLink, 196);
			} catch (e) {
				botQr.innerHTML = '';
			}
		}
		botSteps.style.display = '';
		if (isMobile) {
			botDeepLink.className = 'mo-tg-btn mo-tg-btn--primary mo-tg-btn--full';
			botDeepLink.textContent = 'เปิดแอป Telegram เพื่อกด Start ยืนยัน';
			if (botQrWrap) botQrWrap.style.display = 'none';
			setMsg('เมื่อกด Start ใน Telegram แล้ว ให้สลับกลับมาหน้านี้ ระบบจะเข้าสู่ระบบให้อัตโนมัติ', 'info');
		} else {
			botDeepLink.className = 'mo-tg-btn mo-tg-btn--sec mo-tg-btn--full';
			botDeepLink.textContent = 'เปิด Telegram บนเครื่องนี้ (กรณีติดตั้งไว้แล้ว)';
			if (botQrWrap) botQrWrap.style.display = '';
			setMsg('สแกน QR Code ด้วยมือถือแล้วกด Start ใน Telegram หน้านี้จะเข้าสู่ระบบอัตโนมัติ', 'info');
		}
		stopTimers();
		function updateClock() {
			var left = Math.max(0, Math.floor((expireAt - Date.now()) / 1000));
			var m = Math.floor(left / 60);
			var s = left % 60;
			botCountdown.textContent = (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
			if (left <= 0) {
				stopTimers();
				clearPending();
				rawToken = '';
				setMsg('คำขอเข้าสู่ระบบหมดอายุแล้ว กรุณากดเริ่มใหม่อีกครั้ง', 'err');
			}
		}
		updateClock();
		tickTimer = setInterval(updateClock, 1000);
		pollTimer = setInterval(pollBotOnce, 2500);
		if (autoJump && isMobile) {
			// ใช้ tg:// เพื่อเปิดแอป Telegram โดยไม่ทำให้แท็บเบราว์เซอร์หลุดจากหน้านี้
			var tgUrl = toTgAppUrl(deepLink);
			if (tgUrl) {
				window.location.href = tgUrl;
			} else {
				window.open(deepLink, '_blank', 'noopener');
			}
		}
	}

	for (var i = 0; i < tabs.length; i++) {
		tabs[i].addEventListener('click', function(){
			var target = this.getAttribute('data-tab');
			for (var j = 0; j < tabs.length; j++) tabs[j].classList.remove('is-active');
			this.classList.add('is-active');
			paneBot.style.display = (target === 'bot') ? '' : 'none';
			paneOtp.style.display = (target === 'otp') ? '' : 'none';
			setMsg('', '');
			if (target === 'otp' && !otpUser.value) {
				var stdUser = document.querySelector('#mo-login-user, input[name="username"]');
				if (stdUser && stdUser.value) otpUser.value = stdUser.value;
			}
		});
	}

	root.querySelector('[data-role="btn-start-bot"]').addEventListener('click', function(){
		setMsg('กำลังสร้างรหัสยืนยันตัวตน...', 'info');
		postAction('start_bot_login').then(function(res){
			if (!res || !res.ok) {
				setMsg((res && res.error) ? res.error : 'ไม่สามารถสร้างคำขอเข้าสู่ระบบได้', 'err');
				return;
			}
			var expAt = Date.now() + ((res.expires_in || 300) * 1000);
			savePending({
				token: res.raw_token,
				deep_link: res.deep_link,
				command: res.command || '',
				expireAt: expAt
			});
			showBotUi(res.raw_token, res.deep_link, res.command, expAt, true);
		}).catch(function(){ setMsg('ไม่สามารถติดต่อเซิร์ฟเวอร์ได้', 'err'); });
	});

	// กู้คืนสถานะการรอเข้าสู่ระบบอัตโนมัติ (กรณีมือถือสลับแอปแล้วเบราว์เซอร์โหลดหน้าใหม่)
	var pending = loadPending();
	if (pending) {
		showBotUi(pending.token, pending.deep_link, pending.command, pending.expireAt, false);
		pollBotOnce();
	}

	document.addEventListener('visibilitychange', function(){
		if (!document.hidden && rawToken) pollBotOnce();
	});
	window.addEventListener('focus', function(){
		if (rawToken) pollBotOnce();
	});
	window.addEventListener('pageshow', function(){
		if (!rawToken) {
			var p = loadPending();
			if (p) showBotUi(p.token, p.deep_link, p.command, p.expireAt, false);
		}
		if (rawToken) pollBotOnce();
	});

	root.querySelector('[data-role="btn-poll-bot"]').addEventListener('click', pollBotOnce);

	root.querySelector('[data-role="btn-copy-bot"]').addEventListener('click', function(){
		if (!botCmd.value) return;
		botCmd.select();
		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(botCmd.value);
		} else {
			try { document.execCommand('copy'); } catch (e) {}
		}
		setMsg('คัดลอกคำสั่งแล้ว นำไปวางส่งในแชท Telegram ได้เลย', 'info');
	});

	function requestOtp() {
		var u = otpUser.value.trim();
		if (!u) { setMsg('กรุณากรอกชื่อผู้ใช้ก่อนขอรหัส OTP', 'err'); otpUser.focus(); return; }
		setMsg('กำลังส่งรหัส OTP ไปยัง Telegram...', 'info');
		postAction('request_otp', { username: u }).then(function(res){
			if (res && res.ok) {
				otpVerifyBox.style.display = '';
				otpCode.value = '';
				otpCode.focus();
				setMsg(res.message || 'ส่งรหัส OTP แล้ว กรุณาตรวจสอบใน Telegram', 'ok');
			} else {
				setMsg((res && res.error) ? res.error : 'ไม่สามารถส่งรหัส OTP ได้', 'err');
			}
		}).catch(function(){ setMsg('เกิดข้อผิดพลาดในการส่งรหัส OTP', 'err'); });
	}
	function verifyOtp() {
		var u = otpUser.value.trim();
		var c = otpCode.value.trim();
		if (!u || !/^\d{6}$/.test(c)) {
			setMsg('กรุณากรอกชื่อผู้ใช้และรหัส OTP ตัวเลข 6 หลัก', 'err');
			return;
		}
		setMsg('กำลังตรวจสอบรหัส OTP...', 'info');
		postAction('verify_otp', { username: u, otp: c }).then(function(res){
			if (res && res.ok) {
				setMsg('เข้าสู่ระบบสำเร็จ กำลังนำคุณเข้าสู่หน้าหลัก...', 'ok');
				window.location.href = res.redirect || 'index.php';
			} else {
				setMsg((res && res.error) ? res.error : 'รหัส OTP ไม่ถูกต้อง', 'err');
			}
		}).catch(function(){ setMsg('เกิดข้อผิดพลาดในการตรวจสอบ OTP', 'err'); });
	}

	root.querySelector('[data-role="btn-req-otp"]').addEventListener('click', requestOtp);
	root.querySelector('[data-role="btn-verify-otp"]').addEventListener('click', verifyOtp);
	otpUser.addEventListener('keydown', function(e){ if (e.key === 'Enter') { e.preventDefault(); requestOtp(); } });
	otpCode.addEventListener('keydown', function(e){ if (e.key === 'Enter') { e.preventDefault(); verifyOtp(); } });
})();
</script>
	<?php
}
?>
