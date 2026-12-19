<?php
require_once __DIR__ . '/includes/session.in.php';
mo_session_start();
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
		$msg = "🔔 ทดสอบการเชื่อมต่อ Telegram กับระบบ E-Office สำเร็จ!\nบัญชี: " . $acct['display_name'] . " (" . $acct['username'] . ")";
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

// คำสั่งสำหรับผู้ดูแลระบบ (ทดสอบ Bot Token / ล้าง Webhook / ทดสอบส่งรูปแบบข้อความ)
if (in_array($act, array('admin_test_bot', 'admin_delete_webhook', 'admin_test_format'), true)) {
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
	if ($act === 'admin_test_format') {
		require_once __DIR__ . '/includes/telegram_notify.in.php';
		$link_row = null;
		$actor_name = trim((string)($_SESSION['admin_user'] ?? 'ผู้ดูแลระบบ'));

		$cur_acct = function_exists('mo_telegram_current_logged_in_account') ? mo_telegram_current_logged_in_account() : null;
		if (is_array($cur_acct) && !empty($cur_acct['account_type']) && !empty($cur_acct['user_id'])) {
			$cand = mo_telegram_get_link($cur_acct['account_type'], intval($cur_acct['user_id']));
			if (is_array($cand) && !empty($cand['telegram_id'])) {
				$link_row = $cand;
				if (!empty($cur_acct['display_name'])) $actor_name = (string)$cur_acct['display_name'];
			}
		}
		if (!$link_row && !empty($_SESSION['user_user']) && function_exists('mo_current_staff_user')) {
			$su = mo_current_staff_user($_SESSION['user_user']);
			if (is_array($su) && !empty($su['id'])) {
				$cand = mo_telegram_get_link('user', intval($su['id']));
				if (is_array($cand) && !empty($cand['telegram_id'])) {
					$link_row = $cand;
					if (!empty($su['category_name'])) $actor_name = (string)$su['category_name'];
				}
			}
		}
		if (!$link_row || empty($link_row['telegram_id'])) {
			mo_tg_json_exit(array('ok' => false, 'error' => 'บัญชีของคุณยังไม่ได้เชื่อมต่อ Telegram — กรุณาผูกบัญชี Telegram ในหน้าข้อมูลส่วนตัวก่อนทดสอบ'));
		}

		$def = mo_tg_format_defaults();
		$maxlen = max(40, min(600, intval($_POST['max_detail_len'] ?? $def['max_detail_len'])));
		$link_lbl = trim((string)($_POST['link_label'] ?? ''));
		if ($link_lbl === '') $link_lbl = $def['link_label'];
		$btn_lbl = trim((string)($_POST['button_label'] ?? ''));
		if ($btn_lbl === '') $btn_lbl = $def['button_label'];
		$tpl = mo_tg_format_sanitize_template($_POST['default_template'] ?? '');
		if ($tpl === '') $tpl = $def['default_template'];

		$fmt_override = array(
			'header_text'        => trim((string)($_POST['header_text'] ?? '')),
			'footer_text'        => trim((string)($_POST['footer_text'] ?? '')),
			'show_actor'         => !empty($_POST['show_actor']),
			'actor_prefix'       => (string)($_POST['actor_prefix'] ?? $def['actor_prefix']),
			'show_link_text'     => !empty($_POST['show_link_text']),
			'link_label'         => $link_lbl,
			'show_inline_button' => !empty($_POST['show_inline_button']),
			'button_label'       => $btn_lbl,
			'max_detail_len'     => $maxlen,
			'default_template'   => $tpl,
			'category_templates' => array(),
		);

		$open_url = mo_tg_notify_make_url('name=admin&file=telegram_settings&tab=telegram');
		$is_local = ($open_url !== '') ? (bool)preg_match('#^https?://(localhost|127\.0\.0\.1)(:|/|$)#i', $open_url) : false;
		$rendered = mo_tg_format_render_message(
			'tkk2',
			'📥 ทดสอบรูปแบบข้อความแจ้งเตือน Telegram',
			array('เรื่อง: ทดสอบการแสดงผลข้อความจากหน้าตั้งค่าระบบ', 'สถานะ: การเชื่อมต่อและรูปแบบข้อความทำงานปกติ'),
			$actor_name,
			$open_url,
			$is_local,
			$fmt_override
		);

		$extra = array('parse_mode' => 'HTML');
		if (!empty($rendered['reply_markup'])) {
			$extra['reply_markup'] = $rendered['reply_markup'];
		}
		$send_res = mo_telegram_send_message($link_row['telegram_id'], $rendered['text'], $override, $extra);
		if (!empty($send_res['ok'])) {
			mo_tg_json_exit(array('ok' => true, 'message' => 'ส่งข้อความทดสอบไปยัง Telegram ของคุณเรียบร้อยแล้ว'));
		}
		mo_tg_json_exit(array('ok' => false, 'error' => !empty($send_res['description']) ? $send_res['description'] : 'ส่งข้อความทดสอบไม่สำเร็จ'));
	}
}

mo_tg_json_exit(array('ok' => false, 'error' => 'คำสั่งไม่ถูกต้อง'), 400);
?>
