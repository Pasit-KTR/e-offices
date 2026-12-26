<?php
require_once __DIR__ . '/includes/session.in.php';
mo_session_start();
require_once __DIR__ . '/mainfile.php';
require_once __DIR__ . '/includes/pwa_auth.in.php';

header('Cache-Control: no-store, no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');
header('Content-Type: application/json; charset=utf-8');

function mo_pwa_json_exit($payload, $status = 200) {
	if (function_exists('http_response_code')) {
		http_response_code(intval($status));
	}
	echo json_encode($payload, JSON_UNESCAPED_UNICODE);
	exit();
}

if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
	mo_pwa_json_exit(array('ok' => false, 'error' => 'Method Not Allowed'), 405);
}

$raw = @file_get_contents('php://input');
$body = ($raw !== false && trim($raw) !== '') ? @json_decode($raw, true) : null;
if (!is_array($body)) {
	$body = $_POST;
}

$action = isset($body['action']) ? trim((string)$body['action']) : '';
$csrf   = isset($body['csrf_token']) ? (string)$body['csrf_token'] : '';

// 1) กู้คืนเซสชันอัตโนมัติเฉพาะโหมดแอป (PWA Standalone)
if ($action === 'pwa_restore') {
	$is_pwa = !empty($body['is_pwa']);
	if (!$is_pwa) {
		mo_pwa_json_exit(array('ok' => false, 'reason' => 'not_pwa'));
	}
	if (!empty($_SESSION['user_user']) || !empty($_SESSION['usersch_user']) || !empty($_SESSION['admin_user'])) {
		$_SESSION['mo_pwa_persistent'] = true;
		mo_pwa_json_exit(array('ok' => true, 'already' => true));
	}
	$res = mo_pwa_restore_from_cookie();
	mo_pwa_json_exit($res);
}

// 2) เข้าสู่ระบบด้วยลายนิ้วมือ / ใบหน้า (WebAuthn Assertion)
if ($action === 'webauthn_login_begin') {
	$hint = isset($body['username']) ? trim((string)$body['username']) : '';
	$res = mo_webauthn_begin_login($hint);
	mo_pwa_json_exit($res);
}

if ($action === 'webauthn_login_finish') {
	$res = mo_webauthn_finish_login($body);
	mo_pwa_json_exit($res, !empty($res['ok']) ? 200 : 400);
}

// 3) คำสั่งต่อไปนี้ต้องล็อกอินและตรวจ CSRF Token
if (!function_exists('mo_csrf_ok') || !mo_csrf_ok($csrf)) {
	mo_pwa_json_exit(array('ok' => false, 'error' => 'โทเคนความปลอดภัยหมดอายุ กรุณารีเฟรชหน้าเว็บแล้วลองใหม่'), 403);
}

$acct = function_exists('mo_telegram_current_logged_in_account') ? mo_telegram_current_logged_in_account() : null;
if (!$acct || empty($acct['user_id'])) {
	mo_pwa_json_exit(array('ok' => false, 'error' => 'กรุณาเข้าสู่ระบบก่อนทำรายการ'), 401);
}

$acct_type = ($acct['account_type'] === 'usersch') ? 'usersch' : 'user';
$user_id   = intval($acct['user_id']);
$username  = (string)($acct['username'] ?? '');
$disp_name = (string)($acct['display_name'] ?? $username);

if ($action === 'pwa_enable_here') {
	if (empty($body['is_pwa'])) {
		mo_pwa_json_exit(array('ok' => false, 'error' => 'การเข้าสู่ระบบค้างเปิดใช้งานได้เฉพาะเมื่อเปิดผ่านแอป (PWA) เท่านั้น'), 400);
	}
	$ok = mo_pwa_issue_token($acct_type, $user_id, $username);
	if (!$ok) {
		mo_pwa_json_exit(array('ok' => false, 'error' => 'ไม่สามารถบันทึกโทเคนอุปกรณ์ได้'), 500);
	}
	mo_pwa_json_exit(array('ok' => true));
}

if ($action === 'pwa_revoke_token') {
	$tid = isset($body['token_id']) ? intval($body['token_id']) : 0;
	$ok = mo_pwa_revoke_user_token($acct_type, $user_id, $tid);
	if (!$ok) {
		mo_pwa_json_exit(array('ok' => false, 'error' => 'ไม่พบรายการอุปกรณ์ที่ต้องการยกเลิก'), 404);
	}
	if (function_exists('mo_sec_audit_log')) {
		mo_sec_audit_log('pwa_revoke', $username, $tid > 0 ? 'ยกเลิกอุปกรณ์ PWA #' . $tid : 'ยกเลิกอุปกรณ์ PWA ทั้งหมด', $acct_type);
	}
	mo_pwa_json_exit(array('ok' => true));
}

if ($action === 'webauthn_register_begin') {
	$res = mo_webauthn_begin_register($acct_type, $user_id, $username, $disp_name);
	mo_pwa_json_exit($res, !empty($res['ok']) ? 200 : 400);
}

if ($action === 'webauthn_register_finish') {
	$res = mo_webauthn_finish_register($body);
	mo_pwa_json_exit($res, !empty($res['ok']) ? 200 : 400);
}

if ($action === 'webauthn_delete') {
	$cid = isset($body['id']) ? intval($body['id']) : 0;
	$ok = mo_webauthn_delete_credential($acct_type, $user_id, $cid);
	if (!$ok) {
		mo_pwa_json_exit(array('ok' => false, 'error' => 'ไม่พบรายการลายนิ้วมือที่ต้องการลบ'), 404);
	}
	if (function_exists('mo_sec_audit_log')) {
		mo_sec_audit_log('webauthn_delete', $username, 'ลบอุปกรณ์ลายนิ้วมือ/ใบหน้า #' . $cid, $acct_type);
	}
	mo_pwa_json_exit(array('ok' => true));
}

mo_pwa_json_exit(array('ok' => false, 'error' => 'คำสั่งไม่ถูกต้อง'), 400);
