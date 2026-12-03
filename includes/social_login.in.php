<?php
if (preg_match("/social_login\.in\.php/i", $_SERVER['PHP_SELF'] ?? '')) {
	Header("Location: ../index.php");
	die();
}

/**
 * ระบบจัดการ Google Login และ LINE Login (OAuth 2.0) แบบครบวงจร
 * - ตั้งค่าเก็บที่ includes/social_login_config.json (ไม่อยู่ใน Git)
 * - การผูกบัญชีผู้ใช้เก็บในตาราง `web_user_social` ใน Core DB (AUTH_DB_NAME)
 */

function mo_social_config_path() {
	return dirname(__FILE__) . '/social_login_config.json';
}

function mo_social_default_config() {
	return array(
		'google' => array(
			'enabled'        => false,
			'client_id'      => '',
			'client_secret'  => '',
			'allowed_domain' => '',
			'updated_at'     => '',
		),
		'line' => array(
			'enabled'        => false,
			'channel_id'     => '',
			'channel_secret' => '',
			'updated_at'     => '',
		),
	);
}

function mo_social_load_config() {
	$cfg = mo_social_default_config();
	$path = mo_social_config_path();
	if (!is_file($path)) return $cfg;
	$raw = @file_get_contents($path);
	$data = ($raw !== false) ? @json_decode($raw, true) : null;
	if (!is_array($data)) return $cfg;

	if (isset($data['google']) && is_array($data['google'])) {
		$cfg['google']['enabled']        = !empty($data['google']['enabled']);
		$cfg['google']['client_id']      = trim((string)($data['google']['client_id'] ?? ''));
		$cfg['google']['client_secret']  = trim((string)($data['google']['client_secret'] ?? ''));
		$cfg['google']['allowed_domain'] = strtolower(trim((string)($data['google']['allowed_domain'] ?? '')));
		$cfg['google']['updated_at']     = (string)($data['google']['updated_at'] ?? '');
	}
	if (isset($data['line']) && is_array($data['line'])) {
		$cfg['line']['enabled']        = !empty($data['line']['enabled']);
		$cfg['line']['channel_id']     = trim((string)($data['line']['channel_id'] ?? ''));
		$cfg['line']['channel_secret'] = trim((string)($data['line']['channel_secret'] ?? ''));
		$cfg['line']['updated_at']     = (string)($data['line']['updated_at'] ?? '');
	}
	return $cfg;
}

function mo_social_save_provider($provider, $input) {
	$provider = strtolower(trim((string)$provider));
	if (!in_array($provider, array('google', 'line'), true)) {
		return array('ok' => false, 'error' => 'ไม่รองรับผู้ให้บริการนี้');
	}
	$cfg = mo_social_load_config();
	$now = date('Y-m-d H:i:s');

	if ($provider === 'google') {
		$enabled = !empty($input['enabled']);
		$cid     = trim((string)($input['client_id'] ?? ''));
		$csec    = trim((string)($input['client_secret'] ?? ''));
		$domain  = strtolower(trim((string)($input['allowed_domain'] ?? '')));
		$domain  = ltrim($domain, '@');
		if ($csec === '') {
			$csec = $cfg['google']['client_secret'];
		}
		if ($enabled && ($cid === '' || $csec === '')) {
			return array('ok' => false, 'error' => 'กรุณากรอก Google Client ID และ Client Secret ก่อนเปิดใช้งาน');
		}
		if ($domain !== '' && !preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/i', $domain)) {
			return array('ok' => false, 'error' => 'รูปแบบโดเมนอีเมลไม่ถูกต้อง (ตัวอย่าง: sesaok.go.th)');
		}
		$cfg['google'] = array(
			'enabled'        => $enabled,
			'client_id'      => $cid,
			'client_secret'  => $csec,
			'allowed_domain' => $domain,
			'updated_at'     => $now,
		);
	} elseif ($provider === 'line') {
		$enabled = !empty($input['enabled']);
		$cid     = trim((string)($input['channel_id'] ?? ''));
		$csec    = trim((string)($input['channel_secret'] ?? ''));
		if ($csec === '') {
			$csec = $cfg['line']['channel_secret'];
		}
		if ($enabled && ($cid === '' || $csec === '')) {
			return array('ok' => false, 'error' => 'กรุณากรอก LINE Channel ID และ Channel Secret ก่อนเปิดใช้งาน');
		}
		$cfg['line'] = array(
			'enabled'        => $enabled,
			'channel_id'     => $cid,
			'channel_secret' => $csec,
			'updated_at'     => $now,
		);
	}

	$path = mo_social_config_path();
	$json = json_encode($cfg, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	if ($json === false || @file_put_contents($path, $json . "\n", LOCK_EX) === false) {
		return array('ok' => false, 'error' => 'ไม่สามารถเขียนไฟล์ includes/social_login_config.json ได้ กรุณาตรวจสอบสิทธิ์โฟลเดอร์ includes/');
	}
	@chmod($path, 0600);

	if (function_exists('mo_sec_audit_log')) {
		$actor = isset($_SESSION['admin_user']) ? (string)$_SESSION['admin_user'] : 'admin';
		mo_sec_audit_log('social_login_config', $actor, 'อัปเดตการตั้งค่า ' . strtoupper($provider) . ' Login', 'admin');
	}
	return array('ok' => true);
}

function mo_social_mask_secret($secret) {
	$s = trim((string)$secret);
	if ($s === '') return '';
	$len = strlen($s);
	if ($len <= 8) return str_repeat('*', $len);
	return substr($s, 0, 4) . str_repeat('*', min(12, $len - 8)) . substr($s, -4);
}

function mo_social_is_ready($provider) {
	$cfg = mo_social_load_config();
	if ($provider === 'google') {
		return !empty($cfg['google']['enabled']) && $cfg['google']['client_id'] !== '' && $cfg['google']['client_secret'] !== '';
	}
	if ($provider === 'line') {
		return !empty($cfg['line']['enabled']) && $cfg['line']['channel_id'] !== '' && $cfg['line']['channel_secret'] !== '';
	}
	return false;
}

function mo_social_callback_url($provider) {
	$provider = strtolower(trim((string)$provider));
	$is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
		|| (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
		|| (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');
	$scheme = $is_https ? 'https' : 'http';
	$host = !empty($_SERVER['HTTP_HOST']) ? (string)$_SERVER['HTTP_HOST'] : 'localhost';
	$script = isset($_SERVER['SCRIPT_NAME']) ? (string)$_SERVER['SCRIPT_NAME'] : '/index.php';
	$dir = rtrim(str_replace('\\', '/', dirname($script)), '/');
	return $scheme . '://' . $host . $dir . '/social_auth.php?provider=' . rawurlencode($provider);
}

function mo_social_provider_label($provider) {
	$p = strtolower(trim((string)$provider));
	if ($p === 'google') return 'Google';
	if ($p === 'line') return 'LINE';
	return strtoupper($p);
}

function mo_social_sanitize_return_url($raw, $fallback = 'index.php') {
	$u = trim((string)$raw);
	if ($u === '' || preg_match('#^(?:https?:)?//#i', $u) || strpos($u, "\r") !== false || strpos($u, "\n") !== false) {
		return $fallback;
	}
	$u = ltrim($u, '/');
	if (!preg_match('/^(?:index\.php)?(?:\?[A-Za-z0-9_=&%.-]*)?$/', $u)) {
		return $fallback;
	}
	return $u !== '' ? $u : $fallback;
}

function mo_social_current_relative_url($fallback = 'index.php') {
	$qs = isset($_SERVER['QUERY_STRING']) ? (string)$_SERVER['QUERY_STRING'] : '';
	$url = 'index.php' . ($qs !== '' ? ('?' . $qs) : '');
	return mo_social_sanitize_return_url($url, $fallback);
}

/* =========================================================================
 * Database Layer: ตาราง `web_user_social` ใน Core DB (AUTH_DB_NAME)
 * ========================================================================= */

function mo_social_db_connect() {
	if (function_exists('mo_telegram_db_connect')) {
		return mo_telegram_db_connect();
	}
	return null;
}

function mo_social_sql_str($str, $link = null) {
	if (function_exists('mo_telegram_sql_str')) {
		return mo_telegram_sql_str($str, $link);
	}
	return addslashes((string)$str);
}

function mo_social_ensure_schema() {
	static $ensured = false;
	if ($ensured) return true;
	$link = mo_social_db_connect();
	if (!$link) return false;

	$sql = "CREATE TABLE IF NOT EXISTS `web_user_social` (
		`id` INT NOT NULL AUTO_INCREMENT,
		`account_type` ENUM('user','usersch') NOT NULL DEFAULT 'user',
		`user_id` INT NOT NULL,
		`provider` VARCHAR(20) NOT NULL,
		`provider_uid` VARCHAR(191) NOT NULL,
		`provider_email` VARCHAR(191) NOT NULL DEFAULT '',
		`provider_name` VARCHAR(191) NOT NULL DEFAULT '',
		`provider_avatar` VARCHAR(512) NOT NULL DEFAULT '',
		`linked_at` INT NOT NULL DEFAULT 0,
		PRIMARY KEY (`id`),
		UNIQUE KEY `uq_acct_provider` (`account_type`, `user_id`, `provider`),
		UNIQUE KEY `uq_provider_uid` (`provider`, `provider_uid`),
		KEY `idx_provider` (`provider`)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

	$ok = @mysqli_query($link, $sql);
	if ($ok) {
		$ensured = true;
		return true;
	}
	return false;
}

function mo_social_get_link($account_type, $user_id, $provider) {
	if (!mo_social_ensure_schema()) return null;
	$link = mo_social_db_connect();
	if (!$link) return null;
	$acct = ($account_type === 'usersch') ? 'usersch' : 'user';
	$uid  = intval($user_id);
	$prov = strtolower(trim((string)$provider));
	if ($uid <= 0 || !in_array($prov, array('google', 'line'), true)) return null;

	$sql = "SELECT * FROM `web_user_social` WHERE `account_type`='" . mo_social_sql_str($acct, $link) . "' AND `user_id`='" . $uid . "' AND `provider`='" . mo_social_sql_str($prov, $link) . "' LIMIT 1";
	$res = @mysqli_query($link, $sql);
	if (!$res) return null;
	$row = mysqli_fetch_assoc($res);
	mysqli_free_result($res);
	return is_array($row) ? $row : null;
}

function mo_social_get_all_links($account_type, $user_id) {
	$out = array('google' => null, 'line' => null);
	if (!mo_social_ensure_schema()) return $out;
	$link = mo_social_db_connect();
	if (!$link) return $out;
	$acct = ($account_type === 'usersch') ? 'usersch' : 'user';
	$uid  = intval($user_id);
	if ($uid <= 0) return $out;

	$sql = "SELECT * FROM `web_user_social` WHERE `account_type`='" . mo_social_sql_str($acct, $link) . "' AND `user_id`='" . $uid . "'";
	$res = @mysqli_query($link, $sql);
	if (!$res) return $out;
	while ($row = mysqli_fetch_assoc($res)) {
		$p = strtolower((string)($row['provider'] ?? ''));
		if (array_key_exists($p, $out)) {
			$out[$p] = $row;
		}
	}
	mysqli_free_result($res);
	return $out;
}

function mo_social_find_link_by_provider_uid($provider, $provider_uid) {
	if (!mo_social_ensure_schema()) return null;
	$link = mo_social_db_connect();
	if (!$link) return null;
	$prov = strtolower(trim((string)$provider));
	$puid = trim((string)$provider_uid);
	if (!in_array($prov, array('google', 'line'), true) || $puid === '') return null;

	$sql = "SELECT * FROM `web_user_social` WHERE `provider`='" . mo_social_sql_str($prov, $link) . "' AND `provider_uid`='" . mo_social_sql_str($puid, $link) . "' LIMIT 1";
	$res = @mysqli_query($link, $sql);
	if (!$res) return null;
	$row = mysqli_fetch_assoc($res);
	mysqli_free_result($res);
	return is_array($row) ? $row : null;
}

function mo_social_save_link($account_type, $user_id, $provider, $provider_uid, $email = '', $name = '', $avatar = '') {
	if (!mo_social_ensure_schema()) {
		return array('ok' => false, 'error' => 'ไม่สามารถเชื่อมต่อฐานข้อมูลเพื่อบันทึกการเชื่อมต่อได้');
	}
	$link = mo_social_db_connect();
	if (!$link) {
		return array('ok' => false, 'error' => 'ไม่สามารถเชื่อมต่อฐานข้อมูลได้');
	}
	$acct = ($account_type === 'usersch') ? 'usersch' : 'user';
	$uid  = intval($user_id);
	$prov = strtolower(trim((string)$provider));
	$puid = trim((string)$provider_uid);
	if ($uid <= 0 || !in_array($prov, array('google', 'line'), true) || $puid === '') {
		return array('ok' => false, 'error' => 'ข้อมูลบัญชีไม่ครบถ้วน');
	}

	// ป้องกันการผูกบัญชี Google/LINE เดียวกันกับผู้ใช้คนอื่น
	$existing = mo_social_find_link_by_provider_uid($prov, $puid);
	if ($existing && ($existing['account_type'] !== $acct || intval($existing['user_id']) !== $uid)) {
		return array(
			'ok' => false,
			'error' => 'บัญชี ' . mo_social_provider_label($prov) . ' นี้ถูกเชื่อมต่อกับผู้ใช้งานอื่นในระบบอยู่แล้ว กรุณายกเลิกการเชื่อมต่อจากบัญชีเดิมก่อน',
		);
	}

	$now = time();
	$sql = "INSERT INTO `web_user_social` (`account_type`, `user_id`, `provider`, `provider_uid`, `provider_email`, `provider_name`, `provider_avatar`, `linked_at`)
		VALUES ('" . mo_social_sql_str($acct, $link) . "', '" . $uid . "', '" . mo_social_sql_str($prov, $link) . "', '" . mo_social_sql_str($puid, $link) . "', '" . mo_social_sql_str(mb_substr(trim((string)$email), 0, 190, 'UTF-8'), $link) . "', '" . mo_social_sql_str(mb_substr(trim((string)$name), 0, 190, 'UTF-8'), $link) . "', '" . mo_social_sql_str(substr(trim((string)$avatar), 0, 500), $link) . "', '" . $now . "')
		ON DUPLICATE KEY UPDATE
			`provider_uid` = VALUES(`provider_uid`),
			`provider_email` = VALUES(`provider_email`),
			`provider_name` = VALUES(`provider_name`),
			`provider_avatar` = VALUES(`provider_avatar`),
			`linked_at` = VALUES(`linked_at`)";

	if (!@mysqli_query($link, $sql)) {
		return array('ok' => false, 'error' => 'บันทึกการเชื่อมต่อบัญชีไม่สำเร็จ');
	}
	return array('ok' => true);
}

function mo_social_unlink($account_type, $user_id, $provider) {
	if (!mo_social_ensure_schema()) {
		return array('ok' => false, 'error' => 'ไม่สามารถเชื่อมต่อฐานข้อมูลได้');
	}
	$link = mo_social_db_connect();
	if (!$link) {
		return array('ok' => false, 'error' => 'ไม่สามารถเชื่อมต่อฐานข้อมูลได้');
	}
	$acct = ($account_type === 'usersch') ? 'usersch' : 'user';
	$uid  = intval($user_id);
	$prov = strtolower(trim((string)$provider));
	if ($uid <= 0 || !in_array($prov, array('google', 'line'), true)) {
		return array('ok' => false, 'error' => 'ข้อมูลไม่ถูกต้อง');
	}
	$sql = "DELETE FROM `web_user_social` WHERE `account_type`='" . mo_social_sql_str($acct, $link) . "' AND `user_id`='" . $uid . "' AND `provider`='" . mo_social_sql_str($prov, $link) . "'";
	@mysqli_query($link, $sql);
	return array('ok' => true, 'message' => 'ยกเลิกการเชื่อมต่อ ' . mo_social_provider_label($prov) . ' เรียบร้อยแล้ว');
}

function mo_social_stats() {
	$stats = array(
		'google' => array('total' => 0, 'user' => 0, 'usersch' => 0),
		'line'   => array('total' => 0, 'user' => 0, 'usersch' => 0),
	);
	if (!mo_social_ensure_schema()) return $stats;
	$link = mo_social_db_connect();
	if (!$link) return $stats;
	$res = @mysqli_query($link, "SELECT `provider`, `account_type`, COUNT(*) AS c FROM `web_user_social` GROUP BY `provider`, `account_type`");
	if (!$res) return $stats;
	while ($row = mysqli_fetch_assoc($res)) {
		$p = strtolower((string)($row['provider'] ?? ''));
		$t = ($row['account_type'] === 'usersch') ? 'usersch' : 'user';
		$c = intval($row['c'] ?? 0);
		if (isset($stats[$p])) {
			$stats[$p][$t] = $c;
			$stats[$p]['total'] += $c;
		}
	}
	mysqli_free_result($res);
	return $stats;
}

/* =========================================================================
 * HTTP Client (Pure PHP cURL สำหรับ OAuth 2.0 Token & UserInfo)
 * ========================================================================= */

function mo_social_http_request($url, $method = 'GET', $params = array(), $headers = array()) {
	if (!function_exists('curl_init')) {
		return array('ok' => false, 'status' => 0, 'data' => null, 'error' => 'ไม่พบ PHP extension cURL');
	}
	$ch = curl_init((string)$url);
	if (!$ch) {
		return array('ok' => false, 'status' => 0, 'data' => null, 'error' => 'ไม่สามารถเริ่มต้น cURL ได้');
	}

	$opts = array(
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_CONNECTTIMEOUT => 5,
		CURLOPT_TIMEOUT        => 12,
		CURLOPT_SSL_VERIFYPEER => true,
		CURLOPT_SSL_VERIFYHOST => 2,
		CURLOPT_FOLLOWLOCATION => false,
	);
	if (strtoupper($method) === 'POST') {
		$opts[CURLOPT_POST] = true;
		$opts[CURLOPT_POSTFIELDS] = is_array($params) ? http_build_query($params) : (string)$params;
		$headers[] = 'Content-Type: application/x-www-form-urlencoded';
	}
	if (!empty($headers)) {
		$opts[CURLOPT_HTTPHEADER] = $headers;
	}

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
	$raw   = curl_exec($ch);
	$http  = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
	$cerr  = curl_error($ch);
	$cerno = curl_errno($ch);
	if (PHP_VERSION_ID < 80000 && is_resource($ch)) {
		@curl_close($ch);
	}
	unset($ch);

	if ($raw === false || $cerno !== 0) {
		return array('ok' => false, 'status' => $http, 'data' => null, 'error' => 'เชื่อมต่อเซิร์ฟเวอร์ภายนอกไม่สำเร็จ: ' . ($cerr !== '' ? $cerr : ('cURL #' . $cerno)));
	}
	$decoded = @json_decode((string)$raw, true);
	if (!is_array($decoded)) {
		return array('ok' => false, 'status' => $http, 'data' => null, 'error' => 'ข้อมูลตอบกลับจากเซิร์ฟเวอร์ OAuth ไม่ถูกต้อง (HTTP ' . $http . ')');
	}
	if ($http < 200 || $http >= 300) {
		$desc = (string)($decoded['error_description'] ?? $decoded['error'] ?? ('HTTP ' . $http));
		return array('ok' => false, 'status' => $http, 'data' => $decoded, 'error' => $desc);
	}
	return array('ok' => true, 'status' => $http, 'data' => $decoded, 'error' => '');
}

/* =========================================================================
 * UI Widget สำหรับหน้าข้อมูลส่วนตัว (Telegram / Google / LINE)
 * ========================================================================= */

function mo_social_render_profile_widget($user_type, $user_id) {
	$user_type = ($user_type === 'usersch') ? 'usersch' : 'user';
	$user_id   = intval($user_id);
	$uid_pfx   = 'mo-prof-social-' . $user_type . '-' . $user_id;

	$cfg        = mo_social_load_config();
	$gg_ready   = mo_social_is_ready('google');
	$ln_ready   = mo_social_is_ready('line');
	$tg_ready   = function_exists('mo_telegram_is_ready') && mo_telegram_is_ready();
	$tg_linked  = ($tg_ready && function_exists('mo_telegram_get_link')) ? mo_telegram_get_link($user_type, $user_id) : null;
	$has_tg_lnk = is_array($tg_linked) && !empty($tg_linked['telegram_id']);

	$links      = mo_social_get_all_links($user_type, $user_id);
	$gg_link    = $links['google'];
	$ln_link    = $links['line'];
	$has_gg_lnk = is_array($gg_link) && !empty($gg_link['provider_uid']);
	$has_ln_lnk = is_array($ln_link) && !empty($ln_link['provider_uid']);

	$return_url = mo_social_current_relative_url();
	$csrf       = function_exists('mo_csrf_token') ? mo_csrf_token() : '';

	$flash = null;
	if (!empty($_SESSION['mo_social_flash']) && is_array($_SESSION['mo_social_flash'])) {
		$flash = $_SESSION['mo_social_flash'];
		unset($_SESSION['mo_social_flash']);
	}
	$open_tab = ($flash && !empty($flash['provider'])) ? strtolower((string)$flash['provider']) : '';
	?>
<div class="card shadow-sm border-0 mt-3 mo-social-profile-card" id="<?=$uid_pfx;?>">
	<div class="card-body p-3 p-md-4">
		<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
			<div>
				<h6 class="fw-bold mb-0 text-dark">เชื่อมต่อบัญชีเข้าสู่ระบบ (Telegram / Google / LINE)</h6>
				<div class="small text-muted">กดเลือกช่องทางด้านล่างเพื่อตั้งค่าหรือเชื่อมต่อบัญชีเข้าสู่ระบบโดยไม่ต้องจำรหัสผ่าน</div>
			</div>
			<div class="d-flex flex-wrap gap-1">
				<?php if ($has_tg_lnk) { ?><span class="badge rounded-pill text-bg-info text-white px-2 py-1">Telegram ✓</span><?php } ?>
				<?php if ($has_gg_lnk) { ?><span class="badge rounded-pill text-bg-primary px-2 py-1">Google ✓</span><?php } ?>
				<?php if ($has_ln_lnk) { ?><span class="badge rounded-pill text-bg-success px-2 py-1">LINE ✓</span><?php } ?>
			</div>
		</div>

		<?php if ($flash && !empty($flash['message'])) { ?>
		<div class="alert alert-<?=($flash['type'] ?? '') === 'success' ? 'success' : 'danger';?> py-2 px-3 small fw-semibold mb-2">
			<?=htmlspecialchars((string)$flash['message'], ENT_QUOTES, 'UTF-8');?>
		</div>
		<?php } ?>

		<div class="mo-social-login-grid mo-social-login-grid--3 mt-3" data-mo-prof-grid>
			<button type="button" class="mo-social-btn mo-social-btn--telegram<?=$open_tab === 'telegram' ? ' is-active' : '';?>" data-mo-prof-tab="telegram" aria-expanded="<?=$open_tab === 'telegram' ? 'true' : 'false';?>" aria-controls="<?=$uid_pfx;?>-panel-telegram">
				<svg class="mo-social-btn__icon" viewBox="0 0 24 24" aria-hidden="true">
					<path fill="currentColor" d="M9.04 15.47l-.38 5.36c.54 0 .78-.23 1.06-.51l2.55-2.44 5.29 3.87c.97.53 1.66.25 1.92-.89l3.48-16.32h.01c.31-1.44-.52-2-1.46-1.65L1.11 10.62c-1.39.54-1.37 1.32-.24 1.67l5.22 1.63 12.12-7.58c.57-.38 1.09-.17.66.21"/>
				</svg>
				<span>Telegram</span>
			</button>

			<button type="button" class="mo-social-btn mo-social-btn--google<?=$open_tab === 'google' ? ' is-active' : '';?>" data-mo-prof-tab="google" aria-expanded="<?=$open_tab === 'google' ? 'true' : 'false';?>" aria-controls="<?=$uid_pfx;?>-panel-google">
				<svg class="mo-social-btn__icon" viewBox="0 0 24 24" aria-hidden="true">
					<path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.19-2.27H12v4.51h6.47a5.54 5.54 0 0 1-2.4 3.63v3h3.88c2.27-2.09 3.54-5.17 3.54-8.87z"/>
					<path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.09A11.99 11.99 0 0 0 12 24z"/>
					<path fill="#FBBC05" d="M5.28 14.29A7.12 7.12 0 0 1 4.9 12c0-.79.14-1.56.38-2.29V6.62H1.29A11.99 11.99 0 0 0 0 12c0 1.94.46 3.77 1.29 5.38l3.99-3.09z"/>
					<path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0A11.99 11.99 0 0 0 1.29 6.62l3.99 3.09c.95-2.85 3.6-4.96 6.72-4.96z"/>
				</svg>
				<span>Google</span>
			</button>

			<button type="button" class="mo-social-btn mo-social-btn--line<?=$open_tab === 'line' ? ' is-active' : '';?>" data-mo-prof-tab="line" aria-expanded="<?=$open_tab === 'line' ? 'true' : 'false';?>" aria-controls="<?=$uid_pfx;?>-panel-line">
				<svg class="mo-social-btn__icon" viewBox="0 0 24 24" aria-hidden="true">
					<path fill="currentColor" d="M19.365 9.863c.349 0 .63.285.63.631 0 .345-.281.63-.63.63H17.61v1.125h1.755c.349 0 .63.283.63.63 0 .344-.281.629-.63.629h-2.386c-.345 0-.627-.285-.627-.629V8.108c0-.345.282-.63.63-.63h2.386c.346 0 .627.285.627.63 0 .349-.281.63-.63.63H17.61v1.125h1.755zm-3.855 3.016c0 .27-.174.51-.432.596-.064.021-.133.031-.199.031-.211 0-.391-.09-.51-.25l-2.443-3.317v2.94c0 .344-.279.629-.631.629-.346 0-.626-.285-.626-.629V8.108c0-.27.173-.51.43-.595.06-.023.136-.033.194-.033.195 0 .375.104.495.254l2.462 3.33V8.108c0-.345.282-.63.63-.63.345 0 .63.285.63.63v4.771zm-5.741 0c0 .344-.282.629-.631.629-.345 0-.627-.285-.627-.629V8.108c0-.345.282-.63.63-.63.346 0 .628.285.628.63v4.771zm-2.466.629H4.917c-.345 0-.63-.285-.63-.629V8.108c0-.345.285-.63.63-.63.348 0 .63.285.63.63v4.141h1.756c.348 0 .629.283.629.63 0 .344-.282.629-.629.629M24 10.314C24 4.943 18.615.572 12 .572S0 4.943 0 10.314c0 4.811 4.27 8.842 10.035 9.608.391.082.923.258 1.058.59.12.301.079.766.038 1.08l-.164 1.02c-.045.301-.24 1.186 1.049.645 1.291-.539 6.916-4.078 9.436-6.975C23.176 14.393 24 12.458 24 10.314"/>
				</svg>
				<span>LINE</span>
			</button>
		</div>

		<!-- เมนูย่อย: Telegram -->
		<div class="mo-tg-collapse-panel" id="<?=$uid_pfx;?>-panel-telegram" data-mo-prof-panel="telegram"<?=$open_tab === 'telegram' ? '' : ' hidden';?>>
			<?php
			if (function_exists('mo_telegram_render_profile_widget')) {
				mo_telegram_render_profile_widget($user_type, $user_id);
			} else {
				echo '<div class="alert alert-secondary small mb-0">ไม่พบโมดูลเชื่อมต่อ Telegram</div>';
			}
			?>
		</div>

		<!-- เมนูย่อย: Google -->
		<div class="mo-tg-collapse-panel" id="<?=$uid_pfx;?>-panel-google" data-mo-prof-panel="google"<?=$open_tab === 'google' ? '' : ' hidden';?>>
			<div class="p-3 rounded-3 border bg-light">
				<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
					<strong class="text-dark">เชื่อมต่อบัญชี Google</strong>
					<?php if ($has_gg_lnk) { ?>
						<span class="badge rounded-pill text-bg-success">เชื่อมต่อแล้ว</span>
					<?php } elseif ($gg_ready) { ?>
						<span class="badge rounded-pill text-bg-primary">พร้อมเชื่อมต่อ</span>
					<?php } else { ?>
						<span class="badge rounded-pill text-bg-secondary">ยังไม่เปิดใช้งาน</span>
					<?php } ?>
				</div>

				<?php if ($has_gg_lnk) { ?>
					<div class="small mb-2">
						<div>ชื่อบัญชี: <strong><?=htmlspecialchars((string)($gg_link['provider_name'] ?: '-'), ENT_QUOTES, 'UTF-8');?></strong></div>
						<?php if (!empty($gg_link['provider_email'])) { ?>
							<div>อีเมล: <code><?=htmlspecialchars((string)$gg_link['provider_email'], ENT_QUOTES, 'UTF-8');?></code></div>
						<?php } ?>
						<?php if (!empty($gg_link['linked_at'])) { ?>
							<div class="text-muted">เชื่อมต่อเมื่อ: <?=date('d/m/Y H:i', intval($gg_link['linked_at']));?></div>
						<?php } ?>
					</div>
					<div class="d-flex flex-wrap gap-2">
						<?php if ($gg_ready) { ?>
						<a href="social_auth.php?provider=google&amp;action=link&amp;return=<?=rawurlencode($return_url);?>" class="mo-social-btn mo-social-btn--google" style="width:auto;padding:0.42rem 0.95rem;font-size:0.85rem;">เปลี่ยนบัญชี Google</a>
						<?php } ?>
						<button type="button" class="btn btn-outline-danger btn-sm fw-semibold" data-mo-prof-unlink="google">ยกเลิกการเชื่อมต่อ Google</button>
					</div>
				<?php } elseif ($gg_ready) { ?>
					<p class="small text-muted mb-2">
						เชื่อมต่อบัญชี Google ของคุณเพื่อใช้กดเข้าสู่ระบบได้ทันทีในคลิกเดียว
						<?php if (!empty($cfg['google']['allowed_domain'])) { ?>
							(เฉพาะอีเมล <code>@<?=htmlspecialchars($cfg['google']['allowed_domain'], ENT_QUOTES, 'UTF-8');?></code>)
						<?php } ?>
					</p>
					<a href="social_auth.php?provider=google&amp;action=link&amp;return=<?=rawurlencode($return_url);?>" class="mo-social-btn mo-social-btn--google" style="width:auto;padding:0.48rem 1.1rem;">
						<svg class="mo-social-btn__icon" viewBox="0 0 24 24" aria-hidden="true">
							<path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.19-2.27H12v4.51h6.47a5.54 5.54 0 0 1-2.4 3.63v3h3.88c2.27-2.09 3.54-5.17 3.54-8.87z"/>
							<path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.09A11.99 11.99 0 0 0 12 24z"/>
							<path fill="#FBBC05" d="M5.28 14.29A7.12 7.12 0 0 1 4.9 12c0-.79.14-1.56.38-2.29V6.62H1.29A11.99 11.99 0 0 0 0 12c0 1.94.46 3.77 1.29 5.38l3.99-3.09z"/>
							<path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0A11.99 11.99 0 0 0 1.29 6.62l3.99 3.09c.95-2.85 3.6-4.96 6.72-4.96z"/>
						</svg>
						<span>เชื่อมต่อบัญชี Google</span>
					</a>
				<?php } else { ?>
					<div class="small text-muted mb-0">ผู้ดูแลระบบยังไม่ได้ตั้งค่าเปิดใช้งาน Google Login (ตั้งค่าได้ที่หน้า Admin → ตั้งค่า Login ด้วย Social)</div>
				<?php } ?>
				<div class="mo-social-notice mt-2" data-mo-prof-msg="google" hidden></div>
			</div>
		</div>

		<!-- เมนูย่อย: LINE -->
		<div class="mo-tg-collapse-panel" id="<?=$uid_pfx;?>-panel-line" data-mo-prof-panel="line"<?=$open_tab === 'line' ? '' : ' hidden';?>>
			<div class="p-3 rounded-3 border bg-light">
				<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
					<strong class="text-dark">เชื่อมต่อบัญชี LINE</strong>
					<?php if ($has_ln_lnk) { ?>
						<span class="badge rounded-pill text-bg-success">เชื่อมต่อแล้ว</span>
					<?php } elseif ($ln_ready) { ?>
						<span class="badge rounded-pill text-bg-primary">พร้อมเชื่อมต่อ</span>
					<?php } else { ?>
						<span class="badge rounded-pill text-bg-secondary">ยังไม่เปิดใช้งาน</span>
					<?php } ?>
				</div>

				<?php if ($has_ln_lnk) { ?>
					<div class="small mb-2">
						<div>ชื่อบัญชี LINE: <strong><?=htmlspecialchars((string)($ln_link['provider_name'] ?: '-'), ENT_QUOTES, 'UTF-8');?></strong></div>
						<?php if (!empty($ln_link['provider_email'])) { ?>
							<div>อีเมล: <code><?=htmlspecialchars((string)$ln_link['provider_email'], ENT_QUOTES, 'UTF-8');?></code></div>
						<?php } ?>
						<?php if (!empty($ln_link['linked_at'])) { ?>
							<div class="text-muted">เชื่อมต่อเมื่อ: <?=date('d/m/Y H:i', intval($ln_link['linked_at']));?></div>
						<?php } ?>
					</div>
					<div class="d-flex flex-wrap gap-2">
						<?php if ($ln_ready) { ?>
						<a href="social_auth.php?provider=line&amp;action=link&amp;return=<?=rawurlencode($return_url);?>" class="mo-social-btn mo-social-btn--line" style="width:auto;padding:0.42rem 0.95rem;font-size:0.85rem;">เปลี่ยนบัญชี LINE</a>
						<?php } ?>
						<button type="button" class="btn btn-outline-danger btn-sm fw-semibold" data-mo-prof-unlink="line">ยกเลิกการเชื่อมต่อ LINE</button>
					</div>
				<?php } elseif ($ln_ready) { ?>
					<p class="small text-muted mb-2">เชื่อมต่อบัญชี LINE ของคุณเพื่อใช้เข้าสู่ระบบได้อย่างรวดเร็วทั้งบนมือถือและคอมพิวเตอร์</p>
					<a href="social_auth.php?provider=line&amp;action=link&amp;return=<?=rawurlencode($return_url);?>" class="mo-social-btn mo-social-btn--line" style="width:auto;padding:0.48rem 1.1rem;">
						<svg class="mo-social-btn__icon" viewBox="0 0 24 24" aria-hidden="true">
							<path fill="currentColor" d="M19.365 9.863c.349 0 .63.285.63.631 0 .345-.281.63-.63.63H17.61v1.125h1.755c.349 0 .63.283.63.63 0 .344-.281.629-.63.629h-2.386c-.345 0-.627-.285-.627-.629V8.108c0-.345.282-.63.63-.63h2.386c.346 0 .627.285.627.63 0 .349-.281.63-.63.63H17.61v1.125h1.755zm-3.855 3.016c0 .27-.174.51-.432.596-.064.021-.133.031-.199.031-.211 0-.391-.09-.51-.25l-2.443-3.317v2.94c0 .344-.279.629-.631.629-.346 0-.626-.285-.626-.629V8.108c0-.27.173-.51.43-.595.06-.023.136-.033.194-.033.195 0 .375.104.495.254l2.462 3.33V8.108c0-.345.282-.63.63-.63.345 0 .63.285.63.63v4.771zm-5.741 0c0 .344-.282.629-.631.629-.345 0-.627-.285-.627-.629V8.108c0-.345.282-.63.63-.63.346 0 .628.285.628.63v4.771zm-2.466.629H4.917c-.345 0-.63-.285-.63-.629V8.108c0-.345.285-.63.63-.63.348 0 .63.285.63.63v4.141h1.756c.348 0 .629.283.629.63 0 .344-.282.629-.629.629M24 10.314C24 4.943 18.615.572 12 .572S0 4.943 0 10.314c0 4.811 4.27 8.842 10.035 9.608.391.082.923.258 1.058.59.12.301.079.766.038 1.08l-.164 1.02c-.045.301-.24 1.186 1.049.645 1.291-.539 6.916-4.078 9.436-6.975C23.176 14.393 24 12.458 24 10.314"/>
						</svg>
						<span>เชื่อมต่อบัญชี LINE</span>
					</a>
				<?php } else { ?>
					<div class="small text-muted mb-0">ผู้ดูแลระบบยังไม่ได้ตั้งค่าเปิดใช้งาน LINE Login (ตั้งค่าได้ที่หน้า Admin → ตั้งค่า Login ด้วย Social)</div>
				<?php } ?>
				<div class="mo-social-notice mt-2" data-mo-prof-msg="line" hidden></div>
			</div>
		</div>
	</div>
</div>
<script>
(function(){
	var root = document.getElementById(<?=json_encode($uid_pfx);?>);
	if (!root) return;
	var csrf = <?=json_encode($csrf);?>;
	var btns = root.querySelectorAll('[data-mo-prof-tab]');
	var panels = root.querySelectorAll('[data-mo-prof-panel]');
	btns.forEach(function(btn){
		btn.addEventListener('click', function(){
			var target = btn.getAttribute('data-mo-prof-tab');
			var panel = root.querySelector('[data-mo-prof-panel="' + target + '"]');
			if (!panel) return;
			var willOpen = panel.hidden;
			panels.forEach(function(p){ p.hidden = true; });
			btns.forEach(function(b){
				b.setAttribute('aria-expanded', 'false');
				b.classList.remove('is-active');
			});
			if (willOpen) {
				panel.hidden = false;
				btn.setAttribute('aria-expanded', 'true');
				btn.classList.add('is-active');
			}
		});
	});
	root.querySelectorAll('[data-mo-prof-unlink]').forEach(function(uBtn){
		uBtn.addEventListener('click', function(){
			var p = uBtn.getAttribute('data-mo-prof-unlink');
			var label = (p === 'google') ? 'Google' : 'LINE';
			if (!confirm('ยืนยันยกเลิกการเชื่อมต่อบัญชี ' + label + ' ใช่หรือไม่?')) return;
			uBtn.disabled = true;
			var fd = new FormData();
			fd.append('action', 'unlink');
			fd.append('provider', p);
			fd.append('csrf_token', csrf);
			fetch('social_auth.php', { method: 'POST', credentials: 'same-origin', body: fd })
				.then(function(r){ return r.json(); })
				.then(function(res){
					if (res && res.ok) {
						window.location.reload();
					} else {
						uBtn.disabled = false;
						var box = root.querySelector('[data-mo-prof-msg="' + p + '"]');
						if (box) {
							box.textContent = (res && res.error) ? res.error : 'ยกเลิกการเชื่อมต่อไม่สำเร็จ';
							box.hidden = false;
						}
					}
				})
				.catch(function(){
					uBtn.disabled = false;
					var box = root.querySelector('[data-mo-prof-msg="' + p + '"]');
					if (box) {
						box.textContent = 'ไม่สามารถติดต่อเซิร์ฟเวอร์ได้';
						box.hidden = false;
					}
				});
		});
	});
})();
</script>
	<?php
}
