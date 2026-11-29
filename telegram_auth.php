<?php
session_name('MO2570');
session_start();
require_once('mainfile.php');

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');

function mo_tg_json_exit($payload, $status_code = 200) {
	if (function_exists('http_response_code')) {
		http_response_code(intval($status_code));
	}
	echo json_encode($payload, JSON_UNESCAPED_UNICODE);
	exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	mo_tg_json_exit(array('ok' => false, 'error' => 'Method Not Allowed'), 405);
}

$csrf = isset($_POST['csrf_token']) ? (string)$_POST['csrf_token'] : '';
if (!function_exists('mo_csrf_ok') || !mo_csrf_ok($csrf)) {
	mo_tg_json_exit(array('ok' => false, 'error' => 'โทเคนความปลอดภัยหมดอายุ กรุณารีเฟรชหน้าเว็บแล้วลองใหม่'), 403);
}

$act = isset($_POST['tg_action']) ? trim((string)$_POST['tg_action']) : '';

// คำสั่งสำหรับผู้ใช้ที่เข้าสู่ระบบอยู่แล้ว (ผูก / ทดสอบ / ตั้งค่าแจ้งเตือน / ยกเลิกการเชื่อมต่อ Telegram)
if (in_array($act, array('start_link', 'poll_link', 'test_message', 'save_notify_prefs', 'unlink'), true)) {
	$acct = mo_telegram_current_logged_in_account();
	if (!$acct) {
		mo_tg_json_exit(array('ok' => false, 'error' => 'กรุณาเข้าสู่ระบบก่อนทำรายการ'), 401);
	}

	if ($act === 'start_link') {
		mo_tg_json_exit(mo_telegram_create_link_token($acct['account_type'], $acct['user_id'], session_id()));
	}

	if ($act === 'poll_link') {
		$poll = mo_telegram_poll_updates(false);
		$link = mo_telegram_get_link($acct['account_type'], $acct['user_id']);
		if ($link) {
			mo_tg_json_exit(array(
				'ok' => true,
				'linked' => true,
				'link' => array(
					'telegram_id' => (string)$link['telegram_id'],
					'tg_username' => (string)$link['tg_username'],
					'tg_first_name' => (string)$link['tg_first_name'],
					'linked_at_thai' => (string)$link['linked_at_thai'],
				),
			));
		}
		if (empty($poll['ok'])) {
			mo_tg_json_exit(array(
				'ok' => false,
				'linked' => false,
				'error_code' => intval($poll['error_code'] ?? 0),
				'error' => !empty($poll['error']) ? (string)$poll['error'] : 'ตรวจสอบไม่สำเร็จ',
			));
		}
		mo_tg_json_exit(array('ok' => true, 'linked' => false));
	}

	if ($act === 'test_message') {
		$link = mo_telegram_get_link($acct['account_type'], $acct['user_id']);
		if (!$link) {
			mo_tg_json_exit(array('ok' => false, 'error' => 'บัญชีนี้ยังไม่ได้เชื่อมต่อ Telegram'));
		}
		$msg = "🔔 ทดสอบการเชื่อมต่อ Telegram กับระบบ MyOffice สำเร็จ!\nบัญชี: " . $acct['display_name'] . " (" . $acct['username'] . ")";
		$sent = mo_telegram_send_message($link['chat_id'], $msg);
		if (empty($sent['ok'])) {
			mo_tg_json_exit(array(
				'ok' => false,
				'error' => 'ส่งข้อความไม่สำเร็จ: ' . (!empty($sent['description']) ? $sent['description'] : 'เกิดข้อผิดพลาด'),
			));
		}
		mo_tg_json_exit(array('ok' => true, 'message' => 'ส่งข้อความทดสอบไปยัง Telegram เรียบร้อยแล้ว'));
	}

	if ($act === 'save_notify_prefs') {
		$en = !empty($_POST['notify_enabled']);
		$prefs_raw = isset($_POST['notify_prefs']) ? (string)$_POST['notify_prefs'] : '{}';
		$prefs_arr = @json_decode($prefs_raw, true);
		if (!is_array($prefs_arr)) $prefs_arr = array();
		mo_tg_json_exit(mo_telegram_save_notify_prefs($acct['account_type'], $acct['user_id'], $en, $prefs_arr));
	}

	if ($act === 'unlink') {
		mo_tg_json_exit(mo_telegram_unlink($acct['account_type'], $acct['user_id']));
	}
}

// คำสั่งสำหรับหน้าเข้าสู่ระบบ (ไม่จำเป็นต้องล็อกอินมาก่อน)
if (in_array($act, array('start_bot_login', 'poll_bot_login', 'request_otp', 'verify_otp'), true)) {
	if (!mo_telegram_is_ready()) {
		mo_tg_json_exit(array('ok' => false, 'error' => 'ระบบเข้าสู่ระบบด้วย Telegram ยังไม่เปิดใช้งาน'));
	}

	if ($act === 'start_bot_login') {
		mo_tg_json_exit(mo_telegram_create_bot_login_token(session_id()));
	}

	if ($act === 'poll_bot_login') {
		$raw_token = isset($_POST['raw_token']) ? (string)$_POST['raw_token'] : '';
		mo_tg_json_exit(mo_telegram_poll_and_consume_bot_login($raw_token, session_id()));
	}

	if ($act === 'request_otp') {
		$username = isset($_POST['username']) ? (string)$_POST['username'] : '';
		mo_tg_json_exit(mo_telegram_request_otp($username));
	}

	if ($act === 'verify_otp') {
		$username = isset($_POST['username']) ? (string)$_POST['username'] : '';
		$otp = isset($_POST['otp']) ? (string)$_POST['otp'] : '';
		mo_tg_json_exit(mo_telegram_verify_otp($username, $otp));
	}
}

// คำสั่งสำหรับผู้ดูแลระบบ (ทดสอบ Bot Token / ล้าง Webhook)
if (in_array($act, array('admin_test_bot', 'admin_delete_webhook'), true)) {
	if (!mo_telegram_is_current_admin()) {
		mo_tg_json_exit(array('ok' => false, 'error' => 'ไม่มีสิทธิ์ผู้ดูแลระบบหรือ Admin PIN หมดอายุ กรุณารีเฟรชหน้าผู้ดูแลระบบ'), 403);
	}
	$raw_bot_token = isset($_POST['bot_token']) ? trim((string)$_POST['bot_token']) : '';
	$override = ($raw_bot_token !== '') ? $raw_bot_token : null;

	if ($act === 'admin_test_bot') {
		mo_tg_json_exit(mo_telegram_test_bot($override));
	}
	if ($act === 'admin_delete_webhook') {
		mo_tg_json_exit(mo_telegram_delete_webhook($override));
	}
}

mo_tg_json_exit(array('ok' => false, 'error' => 'คำสั่งไม่ถูกต้อง'), 400);
?>
