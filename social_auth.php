<?php
require_once __DIR__ . '/includes/session.in.php';
mo_session_start();
require_once('mainfile.php');
require_once('includes/social_login.in.php');

header('Cache-Control: no-store, no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');

function mo_social_json_exit($payload, $status = 200) {
	header('Content-Type: application/json; charset=utf-8');
	if (function_exists('http_response_code')) {
		http_response_code(intval($status));
	}
	echo json_encode($payload, JSON_UNESCAPED_UNICODE);
	exit();
}

function mo_social_redirect_err($mode, $provider, $return_url, $message) {
	$dest = mo_social_sanitize_return_url($return_url, 'index.php');
	if ($mode === 'link') {
		$_SESSION['mo_social_flash'] = array(
			'type'     => 'danger',
			'provider' => $provider,
			'message'  => $message,
		);
	} else {
		$_SESSION['mo_social_login_err'] = $message;
	}
	header('Location: ' . $dest);
	exit();
}

function mo_social_redirect_ok($mode, $provider, $return_url, $message = '') {
	$dest = mo_social_sanitize_return_url($return_url, 'index.php');
	if ($mode === 'link' && $message !== '') {
		$_SESSION['mo_social_flash'] = array(
			'type'     => 'success',
			'provider' => $provider,
			'message'  => $message,
		);
	}
	header('Location: ' . $dest);
	exit();
}

/* =========================================================================
 * 1) POST: ยกเลิกการเชื่อมต่อบัญชี (AJAX + CSRF)
 * ========================================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$csrf = isset($_POST['csrf_token']) ? (string)$_POST['csrf_token'] : '';
	if (!function_exists('mo_csrf_ok') || !mo_csrf_ok($csrf)) {
		mo_social_json_exit(array('ok' => false, 'error' => 'โทเคนความปลอดภัยหมดอายุ กรุณารีเฟรชหน้าเว็บแล้วลองใหม่'), 403);
	}
	$act      = isset($_POST['action']) ? trim((string)$_POST['action']) : '';
	$provider = isset($_POST['provider']) ? strtolower(trim((string)$_POST['provider'])) : '';
	if ($act !== 'unlink' || !in_array($provider, array('google', 'line'), true)) {
		mo_social_json_exit(array('ok' => false, 'error' => 'คำสั่งไม่ถูกต้อง'), 400);
	}
	$acct = function_exists('mo_telegram_current_logged_in_account') ? mo_telegram_current_logged_in_account() : null;
	if (!$acct) {
		mo_social_json_exit(array('ok' => false, 'error' => 'กรุณาเข้าสู่ระบบก่อนทำรายการ'), 401);
	}
	$res = mo_social_unlink($acct['account_type'], $acct['user_id'], $provider);
	if (!empty($res['ok']) && function_exists('mo_sec_audit_log')) {
		mo_sec_audit_log('social_unlink', $acct['username'], 'ยกเลิกการเชื่อมต่อ ' . mo_social_provider_label($provider), $acct['account_type']);
	}
	mo_social_json_exit($res);
}

/* =========================================================================
 * 2) GET: เริ่มต้น OAuth Flow (?provider=google|line&action=login|link)
 *    หรือ รับ Callback (?provider=google|line&code=...&state=...)
 * ========================================================================= */
$provider = isset($_GET['provider']) ? strtolower(trim((string)$_GET['provider'])) : '';
if (!in_array($provider, array('google', 'line'), true)) {
	mo_social_redirect_err('login', '', 'index.php', 'ไม่รองรับช่องทางเข้าสู่ระบบนี้');
}
$prov_label = mo_social_provider_label($provider);
$cfg_all    = mo_social_load_config();
$pcfg       = $cfg_all[$provider];

// --- 2A) เริ่มต้น Redirect ไปยัง Google / LINE ---
if (isset($_GET['action'])) {
	$mode = strtolower(trim((string)$_GET['action']));
	if (!in_array($mode, array('login', 'link'), true)) {
		$mode = 'login';
	}
	$return_url = mo_social_sanitize_return_url(isset($_GET['return']) ? $_GET['return'] : 'index.php', 'index.php');

	if (!mo_social_is_ready($provider)) {
		mo_social_redirect_err($mode, $provider, $return_url, 'ผู้ดูแลระบบยังไม่ได้เปิดใช้งานการเข้าสู่ระบบด้วย ' . $prov_label);
	}

	if ($mode === 'link') {
		$acct = function_exists('mo_telegram_current_logged_in_account') ? mo_telegram_current_logged_in_account() : null;
		if (!$acct) {
			mo_social_redirect_err('login', $provider, 'index.php', 'กรุณาเข้าสู่ระบบก่อนเชื่อมต่อบัญชี ' . $prov_label);
		}
	}

	try {
		$state = bin2hex(random_bytes(24));
	} catch (Exception $e) {
		$state = hash('sha256', uniqid('mo_social_', true) . mt_rand());
	}

	$_SESSION['mo_social_oauth'] = array(
		'state'      => $state,
		'provider'   => $provider,
		'mode'       => $mode,
		'return'     => $return_url,
		'created_at' => time(),
	);

	$callback_url = mo_social_callback_url($provider);

	if ($provider === 'google') {
		$params = array(
			'client_id'     => $pcfg['client_id'],
			'redirect_uri'  => $callback_url,
			'response_type' => 'code',
			'scope'         => 'openid email profile',
			'state'         => $state,
			'prompt'        => 'select_account',
		);
		if (!empty($pcfg['allowed_domain'])) {
			$params['hd'] = $pcfg['allowed_domain'];
		}
		header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params));
		exit();
	}

	if ($provider === 'line') {
		$params = array(
			'response_type' => 'code',
			'client_id'     => $pcfg['channel_id'],
			'redirect_uri'  => $callback_url,
			'state'         => $state,
			'scope'         => 'profile openid email',
		);
		header('Location: https://access.line.me/oauth2/v2.1/authorize?' . http_build_query($params));
		exit();
	}
}

// --- 2B) รับ Callback จาก Google / LINE ---
$oauth_sess = isset($_SESSION['mo_social_oauth']) && is_array($_SESSION['mo_social_oauth']) ? $_SESSION['mo_social_oauth'] : null;
unset($_SESSION['mo_social_oauth']); // ใช้ครั้งเดียว ป้องกัน replay

$mode       = ($oauth_sess && isset($oauth_sess['mode'])) ? (string)$oauth_sess['mode'] : 'login';
$return_url = ($oauth_sess && isset($oauth_sess['return'])) ? (string)$oauth_sess['return'] : 'index.php';

if (!empty($_GET['error'])) {
	$err_code = (string)$_GET['error'];
	if ($err_code === 'access_denied') {
		mo_social_redirect_err($mode, $provider, $return_url, 'คุณได้ยกเลิกการยืนยันตัวตนกับ ' . $prov_label);
	}
	mo_social_redirect_err($mode, $provider, $return_url, 'เกิดข้อผิดพลาดจาก ' . $prov_label . ': ' . $err_code);
}

$code  = isset($_GET['code']) ? trim((string)$_GET['code']) : '';
$state = isset($_GET['state']) ? trim((string)$_GET['state']) : '';

if (!$oauth_sess
	|| ($oauth_sess['provider'] ?? '') !== $provider
	|| $state === ''
	|| empty($oauth_sess['state'])
	|| !hash_equals((string)$oauth_sess['state'], $state)
	|| (time() - intval($oauth_sess['created_at'] ?? 0)) > 600
) {
	mo_social_redirect_err($mode, $provider, $return_url, 'เซสชันยืนยันตัวตน ' . $prov_label . ' หมดอายุหรือไม่ถูกต้อง กรุณาลองใหม่อีกครั้ง');
}

if ($code === '') {
	mo_social_redirect_err($mode, $provider, $return_url, 'ไม่ได้รับรหัสยืนยัน (Authorization Code) จาก ' . $prov_label);
}

if (!mo_social_is_ready($provider)) {
	mo_social_redirect_err($mode, $provider, $return_url, 'ระบบเข้าสู่ระบบด้วย ' . $prov_label . ' ยังไม่เปิดใช้งาน');
}

$callback_url   = mo_social_callback_url($provider);
$provider_uid   = '';
$provider_email = '';
$provider_name  = '';
$provider_img   = '';

if ($provider === 'google') {
	// แลก code เป็น access_token
	$tok = mo_social_http_request('https://oauth2.googleapis.com/token', 'POST', array(
		'code'          => $code,
		'client_id'     => $pcfg['client_id'],
		'client_secret' => $pcfg['client_secret'],
		'redirect_uri'  => $callback_url,
		'grant_type'    => 'authorization_code',
	));
	if (empty($tok['ok']) || empty($tok['data']['access_token'])) {
		mo_social_redirect_err($mode, $provider, $return_url, 'ยืนยันสิทธิ์กับ Google ไม่สำเร็จ: ' . ($tok['error'] ?: 'ไม่พบ access_token'));
	}

	// ดึงข้อมูลโปรไฟล์ผู้ใช้จาก Google OpenID UserInfo
	$uinfo = mo_social_http_request('https://openidconnect.googleapis.com/v1/userinfo', 'GET', array(), array(
		'Authorization: Bearer ' . $tok['data']['access_token'],
	));
	if (empty($uinfo['ok']) || empty($uinfo['data']['sub'])) {
		mo_social_redirect_err($mode, $provider, $return_url, 'ไม่สามารถอ่านข้อมูลบัญชี Google ได้: ' . ($uinfo['error'] ?: 'ไม่พบข้อมูลผู้ใช้'));
	}

	$provider_uid   = trim((string)$uinfo['data']['sub']);
	$provider_email = strtolower(trim((string)($uinfo['data']['email'] ?? '')));
	$provider_name  = trim((string)($uinfo['data']['name'] ?? $provider_email));
	$provider_img   = trim((string)($uinfo['data']['picture'] ?? ''));
	$email_verified = !empty($uinfo['data']['email_verified']);

	// ตรวจโดเมนอีเมลองค์กร (ถ้าผู้ดูแลระบบกำหนดไว้)
	if (!empty($pcfg['allowed_domain'])) {
		$req_dom = '@' . strtolower($pcfg['allowed_domain']);
		if (!$email_verified || $provider_email === '' || substr($provider_email, -strlen($req_dom)) !== $req_dom) {
			mo_social_redirect_err($mode, $provider, $return_url, 'อนุญาตเฉพาะบัญชี Google ที่ลงท้ายด้วย ' . $req_dom . ' เท่านั้น');
		}
	}
} elseif ($provider === 'line') {
	// แลก code เป็น access_token
	$tok = mo_social_http_request('https://api.line.me/oauth2/v2.1/token', 'POST', array(
		'grant_type'    => 'authorization_code',
		'code'          => $code,
		'redirect_uri'  => $callback_url,
		'client_id'     => $pcfg['channel_id'],
		'client_secret' => $pcfg['channel_secret'],
	));
	if (empty($tok['ok']) || empty($tok['data']['access_token'])) {
		mo_social_redirect_err($mode, $provider, $return_url, 'ยืนยันสิทธิ์กับ LINE ไม่สำเร็จ: ' . ($tok['error'] ?: 'ไม่พบ access_token'));
	}

	// ดึงโปรไฟล์ผู้ใช้จาก LINE Profile API
	$prof = mo_social_http_request('https://api.line.me/v2/profile', 'GET', array(), array(
		'Authorization: Bearer ' . $tok['data']['access_token'],
	));
	if (empty($prof['ok']) || empty($prof['data']['userId'])) {
		mo_social_redirect_err($mode, $provider, $return_url, 'ไม่สามารถอ่านข้อมูลบัญชี LINE ได้: ' . ($prof['error'] ?: 'ไม่พบ userId'));
	}

	$provider_uid  = trim((string)$prof['data']['userId']);
	$provider_name = trim((string)($prof['data']['displayName'] ?? 'LINE User'));
	$provider_img  = trim((string)($prof['data']['pictureUrl'] ?? ''));

	// หากมี id_token ให้ verify เพื่อดึง email (ถ้าผู้ใช้กดยินยอม)
	if (!empty($tok['data']['id_token'])) {
		$ver = mo_social_http_request('https://api.line.me/oauth2/v2.1/verify', 'POST', array(
			'id_token'  => (string)$tok['data']['id_token'],
			'client_id' => $pcfg['channel_id'],
		));
		if (!empty($ver['ok']) && !empty($ver['data']['email'])) {
			$provider_email = strtolower(trim((string)$ver['data']['email']));
		}
	}
}

/* =========================================================================
 * 3) โหมดเชื่อมต่อบัญชี (Link)
 * ========================================================================= */
if ($mode === 'link') {
	$acct = function_exists('mo_telegram_current_logged_in_account') ? mo_telegram_current_logged_in_account() : null;
	if (!$acct) {
		mo_social_redirect_err('login', $provider, 'index.php', 'เซสชันหมดอายุ กรุณาเข้าสู่ระบบใหม่ก่อนเชื่อมต่อบัญชี ' . $prov_label);
	}
	$saved = mo_social_save_link(
		$acct['account_type'],
		$acct['user_id'],
		$provider,
		$provider_uid,
		$provider_email,
		$provider_name,
		$provider_img
	);
	if (empty($saved['ok'])) {
		mo_social_redirect_err('link', $provider, $return_url, !empty($saved['error']) ? $saved['error'] : 'เชื่อมต่อบัญชีไม่สำเร็จ');
	}
	if (function_exists('mo_sec_audit_log')) {
		mo_sec_audit_log('social_link', $acct['username'], 'เชื่อมต่อบัญชี ' . $prov_label . ' (' . $provider_name . ')', $acct['account_type']);
	}
	mo_social_redirect_ok('link', $provider, $return_url, 'เชื่อมต่อบัญชี ' . $prov_label . ' (' . $provider_name . ') เรียบร้อยแล้ว');
}

/* =========================================================================
 * 4) โหมดเข้าสู่ระบบ (Login)
 * ========================================================================= */
$link_row = mo_social_find_link_by_provider_uid($provider, $provider_uid);
if (!$link_row) {
	mo_social_redirect_err(
		'login',
		$provider,
		$return_url,
		'บัญชี ' . $prov_label . ' (' . $provider_name . ') ยังไม่ได้เชื่อมต่อกับผู้ใช้ในระบบ กรุณาเข้าสู่ระบบด้วยชื่อผู้ใช้และรหัสผ่านก่อน แล้วไปที่ "แก้ไขข้อมูลส่วนตัว" เพื่อกดเชื่อมต่อบัญชี'
	);
}

$acct_type = ($link_row['account_type'] === 'usersch') ? 'usersch' : 'user';
$user_id   = intval($link_row['user_id']);
$user_row  = function_exists('mo_telegram_fetch_active_account') ? mo_telegram_fetch_active_account($acct_type, $user_id) : null;

if (!$user_row || empty($user_row['id'])) {
	mo_social_redirect_err('login', $provider, $return_url, 'ไม่พบบัญชีผู้ใช้ในระบบ หรือบัญชีถูกระงับการใช้งาน');
}

$uname = (string)($user_row['username'] ?? '');
if (function_exists('mo_sec_login_check_locked')) {
	$lock_st = mo_sec_login_check_locked('login', $uname);
	if (!empty($lock_st['locked'])) {
		$lock_msg = !empty($lock_st['remaining_sec'])
			? 'บัญชีนี้ถูกล็อกชั่วคราว ระบบจะปลดล็อกอัตโนมัติใน ' . max(1, (int)ceil($lock_st['remaining_sec'] / 60)) . ' นาที หรือติดต่อผู้ดูแลระบบ (Admin) เพื่อปลดล็อกทันที'
			: 'บัญชีนี้ถูกล็อกชั่วคราว กรุณาติดต่อผู้ดูแลระบบ (Admin) เพื่อปลดล็อก';
		mo_social_redirect_err('login', $provider, $return_url, $lock_msg);
	}
}

// อัปเดตชื่อ/อีเมลล่าสุดของบัญชีโซเชียล
mo_social_save_link($acct_type, $user_id, $provider, $provider_uid, $provider_email, $provider_name, $provider_img);

// เข้าสู่ระบบและสร้าง Session ตามมาตรฐาน E-Offices
mo_telegram_complete_login($acct_type, $user_row);

if (function_exists('mo_sec_audit_log')) {
	mo_sec_audit_log('login_ok', $uname, 'เข้าสู่ระบบด้วย ' . $prov_label . ' สำเร็จ', $acct_type);
}

header('Location: index.php');
exit();
