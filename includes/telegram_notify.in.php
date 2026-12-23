<?php
if (preg_match("/telegram_notify\.in\.php/i", $_SERVER['PHP_SELF'] ?? '')) {
	Header("Location: ../index.php");
	die();
}

/**
 * Centralized Telegram Notification Dispatcher for ALL MyOffice modules
 * เรียกอัตโนมัติจาก DB::add_db() และ DB::update_db() ใน includes/class.mysql.php
 * ตรวจสอบสิทธิ์การเชื่อมต่อ + การตั้งค่ารายหมวดหมู่ของผู้รับแต่ละคนก่อนส่งเสมอ
 */

function mo_tg_notify_parse_ids($raw) {
	$out = array();
	if (is_int($raw)) {
		return $raw > 0 ? array($raw) : array();
	}
	$s = trim((string)$raw);
	if ($s === '') return $out;
	if (preg_match('/^\d+$/', $s)) {
		$v = intval($s);
		return $v > 0 ? array($v) : array();
	}
	if (strpos($s, ',') !== false) {
		foreach (explode(',', $s) as $part) {
			$part = trim($part);
			if (preg_match('/^\d+$/', $part)) {
				$v = intval($part);
				if ($v > 0) $out[$v] = $v;
			}
		}
		return array_values($out);
	}
	return $out;
}

function mo_tg_notify_current_actor() {
	static $cached = null;
	if ($cached !== null) return $cached;
	$cached = array('account_type' => '', 'user_id' => 0, 'name' => '');
	if (function_exists('mo_telegram_current_logged_in_account')) {
		$acct = mo_telegram_current_logged_in_account();
		if (is_array($acct)) {
			$cached = array(
				'account_type' => (string)($acct['account_type'] ?? ''),
				'user_id'      => intval($acct['user_id'] ?? 0),
				'name'         => (string)($acct['display_name'] ?? ''),
			);
		}
	}
	return $cached;
}

function mo_tg_notify_clean_text($str, $max = 160) {
	$s = trim(preg_replace('/\s+/u', ' ', strip_tags((string)$str)));
	if ($s === '') return '';
	if (function_exists('mb_strlen') && mb_strlen($s, 'UTF-8') > $max) {
		return mb_substr($s, 0, $max, 'UTF-8') . '…';
	}
	return strlen($s) > $max ? (substr($s, 0, $max) . '...') : $s;
}

function mo_tg_notify_fetch_row($table, $id) {
	$id = intval($id);
	if ($id <= 0) return null;
	$tbl = preg_replace('/[^A-Za-z0-9_]/', '', (string)$table);
	if ($tbl === '') return null;
	$link = (function_exists('mo_telegram_db_connect') && defined('DB_NAME') && DB_NAME !== '')
		? mo_telegram_db_connect(DB_NAME)
		: null;
	$res = $link
		? @mysql_query("SELECT * FROM `{$tbl}` WHERE id = {$id} LIMIT 1", $link)
		: @mysql_query("SELECT * FROM `{$tbl}` WHERE id = {$id} LIMIT 1");
	if (!$res) return null;
	$row = @mysql_fetch_assoc($res);
	return is_array($row) ? $row : null;
}

function mo_tg_notify_extract_id_from_where($where) {
	if (preg_match('/\bid\s*=\s*[\'"]?(\d+)[\'"]?/i', (string)$where, $m)) {
		return intval($m[1]);
	}
	return 0;
}

function mo_tg_notify_base_url() {
	if (defined('MO_BASE_URL') && MO_BASE_URL !== '') {
		return rtrim((string)MO_BASE_URL, '/');
	}
	$host = isset($_SERVER['HTTP_HOST']) ? trim((string)$_SERVER['HTTP_HOST']) : '';
	if ($host === '') return '';
	$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
		|| (isset($_SERVER['SERVER_PORT']) && intval($_SERVER['SERVER_PORT']) === 443)
		|| (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');
	$scheme = $https ? 'https' : 'http';
	$script = isset($_SERVER['SCRIPT_NAME']) ? (string)$_SERVER['SCRIPT_NAME'] : '/index.php';
	$dir = rtrim(str_replace('\\', '/', dirname($script)), '/');
	return $scheme . '://' . $host . $dir;
}

function mo_tg_notify_make_url($query = '') {
	$base = mo_tg_notify_base_url();
	if ($base === '') return '';
	$q = ltrim((string)$query, '?');
	if ($q !== '' && defined('MO_ACTIVE_YEAR') && MO_ACTIVE_YEAR !== '' && !preg_match('/(?:^|&)yr=/i', $q)) {
		$q = rtrim($q, '&') . '&yr=' . rawurlencode((string)MO_ACTIVE_YEAR);
	}
	return $q === '' ? ($base . '/index.php') : ($base . '/index.php?' . $q);
}

function mo_tg_format_file() {
	return dirname(__FILE__) . '/telegram_format.json';
}

function mo_tg_format_category_list() {
	return array(
		'tkk2'               => array('icon' => '📥', 'label' => 'หนังสือรับราชการเข้า'),
		'tkk1'               => array('icon' => '📝', 'label' => 'บันทึกข้อความเสนอแฟ้ม'),
		'tkk6'               => array('icon' => '🗓️', 'label' => 'การขออนุญาตลา / ยกเลิกวันลา'),
		'approval'           => array('icon' => '✈️', 'label' => 'การขออนุญาตไปราชการ'),
		'car'                => array('icon' => '🚗', 'label' => 'การขอใช้รถยนต์ราชการ'),
		'tkk3'               => array('icon' => '📢', 'label' => 'หนังสือเวียนภายใน'),
		'tkk9'               => array('icon' => '📄', 'label' => 'เอกสารทั่วไป'),
		'tkk4_8'             => array('icon' => '🏫', 'label' => 'หนังสือส่ง / หนังสือเวียนโรงเรียน'),
		'kamsang_supper'     => array('icon' => '📌', 'label' => 'ทะเบียนคำสั่ง / รายงานการนิเทศ'),
		'school_from_area'   => array('icon' => '🏛️', 'label' => 'หนังสือราชการจากเขตพื้นที่ฯ ถึงโรงเรียน'),
		'school_from_school' => array('icon' => '🏫', 'label' => 'หนังสือราชการระหว่างโรงเรียน'),
	);
}

function mo_tg_format_defaults() {
	$cat_tpls = array();
	foreach (mo_tg_format_category_list() as $ck => $_) {
		$cat_tpls[$ck] = '';
	}
	return array(
		'header_text'        => '',
		'footer_text'        => '',
		'show_actor'         => true,
		'actor_prefix'       => 'โดย: ',
		'show_link_text'     => true,
		'link_label'         => '🔗 เปิดดูเอกสารในระบบ',
		'show_inline_button' => true,
		'button_label'       => '🔗 เปิดดูเอกสารในระบบ',
		'max_detail_len'     => 160,
		'default_template'   => "{header}\n<b>{title}</b>\n{details}\n{actor}\n{link}\n{footer}",
		'category_templates' => $cat_tpls,
		'updated_at'         => '',
	);
}

function mo_tg_format_sanitize_template($tpl) {
	$tpl = str_replace(array("\r\n", "\r"), "\n", (string)$tpl);
	$allowed = array('b', 'i', 'u', 's', 'code');
	$placeholders = array();
	foreach ($allowed as $tag) {
		$tpl = preg_replace_callback('/<\/?' . $tag . '\s*>/i', function ($m) use (&$placeholders, $tag) {
			$key = '__MO_TG_TAG_' . count($placeholders) . '__';
			$is_close = (strpos($m[0], '</') === 0);
			$placeholders[$key] = $is_close ? ('</' . $tag . '>') : ('<' . $tag . '>');
			return $key;
		}, $tpl);
	}
	$tpl = htmlspecialchars($tpl, ENT_QUOTES, 'UTF-8');
	if (!empty($placeholders)) {
		$tpl = strtr($tpl, $placeholders);
	}
	return trim($tpl);
}

function &mo_tg_format_cache_ref() {
	static $cache = null;
	return $cache;
}

function mo_tg_format_load($force = false) {
	$cache =& mo_tg_format_cache_ref();
	if (!$force && is_array($cache)) {
		return $cache;
	}
	$def = mo_tg_format_defaults();
	$file = mo_tg_format_file();
	if (is_file($file)) {
		$raw = @file_get_contents($file);
		$data = is_string($raw) ? @json_decode($raw, true) : null;
		if (is_array($data)) {
			$def['header_text']        = trim((string)($data['header_text'] ?? $def['header_text']));
			$def['footer_text']        = trim((string)($data['footer_text'] ?? $def['footer_text']));
			$def['show_actor']         = isset($data['show_actor']) ? !empty($data['show_actor']) : $def['show_actor'];
			$def['actor_prefix']       = (string)($data['actor_prefix'] ?? $def['actor_prefix']);
			$def['show_link_text']     = isset($data['show_link_text']) ? !empty($data['show_link_text']) : $def['show_link_text'];
			$def['link_label']         = trim((string)($data['link_label'] ?? $def['link_label']));
			if ($def['link_label'] === '') $def['link_label'] = '🔗 เปิดดูเอกสารในระบบ';
			$def['show_inline_button'] = isset($data['show_inline_button']) ? !empty($data['show_inline_button']) : $def['show_inline_button'];
			$def['button_label']       = trim((string)($data['button_label'] ?? $def['button_label']));
			if ($def['button_label'] === '') $def['button_label'] = '🔗 เปิดดูเอกสารในระบบ';
			$maxlen = intval($data['max_detail_len'] ?? $def['max_detail_len']);
			$def['max_detail_len']     = max(40, min(600, $maxlen));
			$dtpl = trim((string)($data['default_template'] ?? ''));
			if ($dtpl !== '') {
				$def['default_template'] = $dtpl;
			}
			if (isset($data['category_templates']) && is_array($data['category_templates'])) {
				foreach ($def['category_templates'] as $ck => $_) {
					if (isset($data['category_templates'][$ck])) {
						$def['category_templates'][$ck] = trim((string)$data['category_templates'][$ck]);
					}
				}
			}
			$def['updated_at'] = trim((string)($data['updated_at'] ?? ''));
		}
	}
	$cache = $def;
	return $cache;
}

function mo_tg_format_save($input) {
	$def = mo_tg_format_defaults();
	$maxlen = intval($input['max_detail_len'] ?? $def['max_detail_len']);
	$maxlen = max(40, min(600, $maxlen));

	$link_label = trim((string)($input['link_label'] ?? ''));
	if ($link_label === '') $link_label = $def['link_label'];

	$button_label = trim((string)($input['button_label'] ?? ''));
	if ($button_label === '') $button_label = $def['button_label'];

	$default_tpl = mo_tg_format_sanitize_template($input['default_template'] ?? '');
	if ($default_tpl === '') {
		$default_tpl = $def['default_template'];
	}

	$cat_tpls = $def['category_templates'];
	$in_cats = isset($input['category_templates']) && is_array($input['category_templates']) ? $input['category_templates'] : array();
	foreach ($cat_tpls as $ck => $_) {
		$cat_tpls[$ck] = isset($in_cats[$ck]) ? mo_tg_format_sanitize_template($in_cats[$ck]) : '';
	}

	$save = array(
		'header_text'        => trim((string)($input['header_text'] ?? '')),
		'footer_text'        => trim((string)($input['footer_text'] ?? '')),
		'show_actor'         => !empty($input['show_actor']),
		'actor_prefix'       => (string)($input['actor_prefix'] ?? $def['actor_prefix']),
		'show_link_text'     => !empty($input['show_link_text']),
		'link_label'         => $link_label,
		'show_inline_button' => !empty($input['show_inline_button']),
		'button_label'       => $button_label,
		'max_detail_len'     => $maxlen,
		'default_template'   => $default_tpl,
		'category_templates' => $cat_tpls,
		'updated_at'         => date('Y-m-d H:i:s'),
	);

	$json = json_encode($save, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
	if (@file_put_contents(mo_tg_format_file(), $json, LOCK_EX) === false) {
		return array('ok' => false, 'error' => 'ไม่สามารถเขียนไฟล์ includes/telegram_format.json ได้');
	}
	$cache =& mo_tg_format_cache_ref();
	$cache = null;
	mo_tg_format_load(true);
	return array('ok' => true);
}

function mo_tg_format_reset() {
	$file = mo_tg_format_file();
	if (is_file($file) && !@unlink($file)) {
		return array('ok' => false, 'error' => 'ไม่สามารถลบไฟล์ตั้งค่าเดิมได้');
	}
	$cache =& mo_tg_format_cache_ref();
	$cache = null;
	mo_tg_format_load(true);
	return array('ok' => true);
}

function mo_tg_format_render_message($category_key, $title, $detail_lines, $actor_name, $open_url, $is_local, $fmt_override = null) {
	$fmt = is_array($fmt_override) ? $fmt_override : mo_tg_format_load();
	$esc = function ($s) {
		return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
	};

	$maxlen = max(40, min(600, intval($fmt['max_detail_len'] ?? 160)));
	$clean_details = array();
	if (is_array($detail_lines)) {
		foreach ($detail_lines as $ln) {
			$ln = trim((string)$ln);
			if ($ln === '') continue;
			if (function_exists('mb_strlen') && mb_strlen($ln, 'UTF-8') > $maxlen) {
				$ln = mb_substr($ln, 0, $maxlen, 'UTF-8') . '…';
			} elseif (!function_exists('mb_strlen') && strlen($ln) > $maxlen) {
				$ln = substr($ln, 0, $maxlen) . '...';
			}
			$clean_details[] = $esc($ln);
		}
	}

	$actor_clean = trim((string)$actor_name);
	$actor_short = $actor_clean !== '' ? mo_tg_notify_clean_text($actor_clean, 80) : '';
	$actor_line = '';
	if (!empty($fmt['show_actor']) && $actor_short !== '') {
		$actor_line = $esc((string)($fmt['actor_prefix'] ?? 'โดย: ')) . $esc($actor_short);
	}

	$link_line = '';
	$reply_markup = null;
	if ($open_url !== '') {
		if (!empty($fmt['show_link_text'])) {
			if ($is_local) {
				$link_line = '🔗 ลิงก์: <code>' . $esc($open_url) . '</code>';
			} else {
				$lbl = trim((string)($fmt['link_label'] ?? '🔗 เปิดดูเอกสารในระบบ'));
				if ($lbl === '') $lbl = '🔗 เปิดดูเอกสารในระบบ';
				$link_line = '<a href="' . $esc($open_url) . '">' . $esc($lbl) . '</a>';
			}
		}
		if (!$is_local && !empty($fmt['show_inline_button'])) {
			$btn_lbl = trim((string)($fmt['button_label'] ?? '🔗 เปิดดูเอกสารในระบบ'));
			if ($btn_lbl === '') $btn_lbl = '🔗 เปิดดูเอกสารในระบบ';
			$reply_markup = array(
				'inline_keyboard' => array(
					array(
						array('text' => $btn_lbl, 'url' => $open_url),
					),
				),
			);
		}
	}

	$cats = mo_tg_format_category_list();
	$cat_label = isset($cats[$category_key]) ? $cats[$category_key]['label'] : (string)$category_key;
	$org_name = defined('WEB_TITLE') ? trim(strip_tags((string)WEB_TITLE)) : 'E-Office';
	$dt_str = function_exists('ThaiTimeConvert')
		? trim((string)ThaiTimeConvert(time(), '1', ''))
		: date('d/m/Y H:i');

	$tpl = '';
	if (isset($fmt['category_templates'][$category_key])) {
		$tpl = trim((string)$fmt['category_templates'][$category_key]);
	}
	if ($tpl === '') {
		$tpl = trim((string)($fmt['default_template'] ?? ''));
	}
	if ($tpl === '') {
		$def = mo_tg_format_defaults();
		$tpl = $def['default_template'];
	}

	$vars = array(
		'{header}'     => trim((string)($fmt['header_text'] ?? '')) !== '' ? $esc($fmt['header_text']) : '',
		'{footer}'     => trim((string)($fmt['footer_text'] ?? '')) !== '' ? $esc($fmt['footer_text']) : '',
		'{title}'      => $esc($title),
		'{details}'    => implode("\n", $clean_details),
		'{actor}'      => $actor_line,
		'{actor_name}' => $esc($actor_short),
		'{link}'       => $link_line,
		'{url}'        => $esc($open_url),
		'{category}'   => $esc($cat_label),
		'{org}'        => $esc($org_name),
		'{datetime}'   => $esc($dt_str),
	);

	$text = strtr($tpl, $vars);
	$text = preg_replace('/[ \t]+\n/', "\n", $text);
	$text = preg_replace("/\n{3,}/", "\n\n", $text);
	$text = trim($text);

	return array(
		'text'         => $text,
		'reply_markup' => $reply_markup,
	);
}

/**
 * ส่งแจ้งเตือนไปยังผู้รับหลายคนแบบขนาน (กรองตาม notify_enabled + notify_prefs ของแต่ละคน)
 * $recipients = [ ['account_type' => 'user'|'usersch', 'user_id' => 19], ... ]
 */
function mo_tg_notify_send_to($category_key, $recipients, $title, $detail_lines = array(), $link_query = '', $skip_self = false) {
	if (!function_exists('mo_telegram_is_ready') || !mo_telegram_is_ready()) return;
	if (empty($recipients) || !is_array($recipients)) return;

	$actor = mo_tg_notify_current_actor();
	$seen = array();
	$targets = array();

	$school_allowed_cats = array('school_from_area', 'school_from_school');
	foreach ($recipients as $rc) {
		$acct = isset($rc['account_type']) ? mo_telegram_norm_account_type($rc['account_type']) : 'user';
		$uid  = intval($rc['user_id'] ?? 0);
		if ($uid <= 0) continue;
		// บัญชีโรงเรียน (usersch) รับแจ้งเตือนเฉพาะหนังสือส่งมาถึงจากเขตพื้นที่ฯ หรือจากโรงเรียนอื่นเท่านั้น
		if ($acct === 'usersch' && !in_array($category_key, $school_allowed_cats, true)) continue;
		if ($skip_self && $actor['account_type'] === $acct && $actor['user_id'] === $uid) continue;
		$k = $acct . ':' . $uid;
		if (isset($seen[$k])) continue;
		$seen[$k] = true;
		$targets[] = array('account_type' => $acct, 'user_id' => $uid);
	}
	if (empty($targets)) return;

	$open_url = mo_tg_notify_make_url($link_query);
	$is_local = ($open_url !== '') ? (bool)preg_match('#^https?://(localhost|127\.0\.0\.1)(:|/|$)#i', $open_url) : false;
	$rendered = mo_tg_format_render_message($category_key, $title, $detail_lines, $actor['name'], $open_url, $is_local);
	$msg = $rendered['text'];
	$reply_markup = $rendered['reply_markup'];

	$batch = array();
	foreach ($targets as $t) {
		if (count($batch) >= 300) break;
		$np = mo_telegram_get_notify_prefs($t['account_type'], $t['user_id']);
		if (empty($np['linked']) || empty($np['enabled']) || empty($np['chat_id'])) continue;
		if (empty($np['prefs'][$category_key])) continue;
		$item = array(
			'chat_id' => $np['chat_id'],
			'text' => $msg,
			'parse_mode' => 'HTML',
		);
		if ($reply_markup !== null) {
			$item['reply_markup'] = $reply_markup;
		}
		$batch[] = $item;
	}
	if (!empty($batch)) {
		if (function_exists('mo_telegram_send_batch')) {
			@mo_telegram_send_batch($batch);
		} else {
			foreach ($batch as $b) @mo_telegram_send_message($b['chat_id'], $b['text'], null, $b);
		}
	}
}

/**
 * จุดดักจับเหตุการณ์กลางจาก DB::add_db() และ DB::update_db()
 */
function mo_telegram_dispatch_db_event($event_type, $table, $data, $row_id = 0, $where = '') {
	static $in_notify = false;
	if ($in_notify) return;
	if (!function_exists('mo_telegram_is_ready') || !mo_telegram_is_ready()) return;
	if (!is_array($data)) return;

	$tbl = strtolower(trim((string)$table));
	// ข้ามตารางภายใน/สถิติ/Telegram เอง
	if (
		strpos($tbl, 'telegram') !== false
		|| $tbl === 'web_useronline'
		|| $tbl === 'web_activeuser'
		|| $tbl === 'web_tkk2_history'
		|| strpos($tbl, '_snapshot') !== false
	) {
		return;
	}

	static $notified_tkk1_result = array();
	static $__tg_tkk6_notified_req = array();
	static $__tg_approval_notified_req = array();
	static $__tg_car_notified_req = array();
	$in_notify = true;
	try {
		if ($row_id <= 0 && $where !== '') {
			$row_id = mo_tg_notify_extract_id_from_where($where);
		}

		// 1) บันทึกข้อความเสนอแฟ้ม (web_tkk1 / web_tkk1_comment)
		if ($tbl === 'web_tkk1') {
			$row = $row_id > 0 ? mo_tg_notify_fetch_row($tbl, $row_id) : null;
			$topic = mo_tg_notify_clean_text($data['topic'] ?? ($row['topic'] ?? ($data['headline'] ?? ($row['headline'] ?? ''))));
			$status = mo_tg_notify_clean_text($data['comment1'] ?? ($row['comment1'] ?? ''));
			$q_link = $row_id > 0 ? ('name=tkk1&file=readtkk1&id=' . $row_id) : '';
			$is_draft = in_array($status, array('รอเสนอแฟ้ม', 'รอเสนอ'), true);
			$author_id = $row ? intval($row['posted'] ?? 0) : intval($data['posted'] ?? 0);

			// ตรวจสอบคำสั่งการผู้บริหาร (comment3) เช่น ลงนามแล้ว, ทราบ, ชอบ, แจ้ง, มอบ, ลงนัด, อนุญาต, อนุมัติ, ไม่อนุมัติ, ขอพบ (เลือกได้มากกว่า 1)
			$c3_raw = array_key_exists('comment3', $data) ? trim((string)$data['comment3']) : '';
			$c3_parts = array();
			if ($c3_raw !== '') {
				foreach (explode(',', $c3_raw) as $__p) {
					$__p = mo_tg_notify_clean_text($__p, 60);
					if ($__p !== '') $c3_parts[] = $__p;
				}
			}
			$c3_label = '';
			if (count($c3_parts) === 1) {
				$__one = $c3_parts[0];
				$__no_suffix = in_array($__one, array('ไม่อนุมัติ', 'ขอพบ'), true)
					|| (function_exists('mb_substr') ? mb_substr($__one, -4, null, 'UTF-8') === 'แล้ว' : substr($__one, -12) === 'แล้ว');
				$c3_label = $__no_suffix ? $__one : ($__one . 'แล้ว');
			} elseif (count($c3_parts) > 1) {
				$c3_label = implode(', ', $c3_parts);
			}

			$cat_ids = isset($data['category']) ? mo_tg_notify_parse_ids($data['category']) : array();
			$is_returned_to_author = ($event_type === 'update' && !$is_draft && (
				$c3_label !== ''
				|| ($status === '' && $author_id > 0 && count($cat_ids) === 1 && $cat_ids[0] === $author_id)
			));

			if ($is_returned_to_author) {
				// ผู้บริหารสั่งการ/ลงนามส่งคืนเจ้าของเรื่อง -> แจ้งเฉพาะข้อความผลการสั่งการ (ไม่ส่งซ้ำเป็น "เสนอมาถึงคุณ")
				$target_uid = $author_id > 0 ? $author_id : (!empty($cat_ids) ? $cat_ids[0] : 0);
				if ($target_uid > 0) {
					$msg_title = ($c3_label !== '')
						? ('📝 บันทึกข้อความของคุณ ' . $c3_label)
						: '✅ บันทึกข้อความของคุณได้รับการพิจารณาแล้ว';
					mo_tg_notify_send_to('tkk1', array(array('account_type' => 'user', 'user_id' => $target_uid)), $msg_title, array(
						$topic !== '' ? ('เรื่อง: ' . $topic) : '',
					), $q_link, true);
					if ($row_id > 0) $notified_tkk1_result[$row_id] = true;
				}
			} else {
				// แจ้งผู้รับพิจารณาคนถัดไป (ข้ามสถานะร่าง/รอเสนอแฟ้มที่ยังไม่กดส่ง และไม่แจ้งเตือนตัวเอง)
				if (!$is_draft && !empty($cat_ids)) {
					$rec = array();
					foreach ($cat_ids as $uid) {
						$rec[] = array('account_type' => 'user', 'user_id' => $uid);
					}
					if (!empty($rec)) {
						mo_tg_notify_send_to('tkk1', $rec, '📝 มีบันทึกข้อความเสนอมาถึงคุณ', array(
							$topic !== '' ? ('เรื่อง: ' . $topic) : '',
						), $q_link, true);
					}
				}
				// แจ้งผู้เสนอเมื่อบันทึกมีการอัปเดตขั้นตอนการพิจารณา
				if (!$is_draft && $event_type === 'update' && $author_id > 0 && (array_key_exists('comment1', $data) || array_key_exists('edit', $data))) {
					$msg_title = ($status === '') ? '✅ บันทึกข้อความของคุณได้รับการพิจารณาแล้ว' : '📝 อัปเดตสถานะบันทึกข้อความของคุณ';
					mo_tg_notify_send_to('tkk1', array(array('account_type' => 'user', 'user_id' => $author_id)), $msg_title, array(
						$topic !== '' ? ('เรื่อง: ' . $topic) : '',
						$status !== '' ? ('ขั้นตอนปัจจุบัน: ' . $status) : '',
					), $q_link, true);
				}
			}
		} elseif ($tbl === 'web_tkk1_comment' && $event_type === 'insert') {
			$pid = intval($data['tkk1_id'] ?? 0);
			if ($pid > 0 && !empty($notified_tkk1_result[$pid])) {
				// แจ้งผลการสั่งการผู้บริหารไปแล้วในขั้นตอน update web_tkk1 ไม่ต้องส่งซ้ำ
			} else {
				$parent = $pid > 0 ? mo_tg_notify_fetch_row('web_tkk1', $pid) : null;
				if ($parent && !empty($parent['posted'])) {
					$topic = mo_tg_notify_clean_text($parent['topic'] ?? ($parent['headline'] ?? ''));
					$cmt = mo_tg_notify_clean_text($data['comment'] ?? ($data['detail'] ?? ''));
					mo_tg_notify_send_to('tkk1', array(array('account_type' => 'user', 'user_id' => intval($parent['posted']))), '💬 มีความเห็น/ลงนามในบันทึกข้อความของคุณ', array(
						$topic !== '' ? ('เรื่อง: ' . $topic) : '',
						$cmt !== '' ? ('ความเห็น: ' . $cmt) : '',
					), 'name=tkk1&file=readtkk1&id=' . $pid, true);
				}
			}
		}

		// 2) หนังสือรับราชการ (web_tkk2)
		elseif ($tbl === 'web_tkk2') {
			$row = $row_id > 0 ? mo_tg_notify_fetch_row($tbl, $row_id) : null;
			$topic = mo_tg_notify_clean_text($data['topic'] ?? ($row['topic'] ?? ($data['headline'] ?? ($row['headline'] ?? ''))));
			$bookno = mo_tg_notify_clean_text($data['num'] ?? ($row['num'] ?? ''));
			$q_link = $row_id > 0 ? ('name=tkk2&file=readtkk2&id=' . $row_id) : '';

			if (isset($data['category'])) {
				$cat_val = trim((string)$data['category']);
				$rec = array();
				if (preg_match('/^\d+$/', $cat_val)) {
					$rec[] = array('account_type' => 'user', 'user_id' => intval($cat_val));
				} elseif (preg_match('/^,[0-9,]+,$/', $cat_val)) {
					foreach (explode(',', trim($cat_val, ',')) as $__uid_s) {
						if (intval($__uid_s) > 0) $rec[] = array('account_type' => 'user', 'user_id' => intval($__uid_s));
					}
				} elseif ($cat_val === 'D1') {
					$nc = intval($data['namecom'] ?? ($row['namecom'] ?? 0));
					if ($nc > 0) $rec[] = array('account_type' => 'user', 'user_id' => $nc);
				} elseif ($cat_val === 'B1') {
					$u_link = function_exists('mo_telegram_user_db_connect') ? mo_telegram_user_db_connect() : null;
					$q = $u_link
						? @mysql_query("SELECT id FROM " . TB_user . " WHERE status='1' AND (work='8' OR saraban='8')", $u_link)
						: @mysql_query("SELECT id FROM " . TB_user . " WHERE status='1' AND (work='8' OR saraban='8')");
					if ($q) {
						while ($u = @mysql_fetch_assoc($q)) {
							$rec[] = array('account_type' => 'user', 'user_id' => intval($u['id']));
						}
					}
				}
				if (!empty($rec)) {
					mo_tg_notify_send_to('tkk2', $rec, '📥 มีหนังสือรับราชการเข้าถึงคุณ', array(
						$bookno !== '' ? ('เลขที่หนังสือ: ' . $bookno) : '',
						$topic !== '' ? ('เรื่อง: ' . $topic) : '',
					), $q_link, true);
				}
			}
		}

		// 3) การขออนุญาตลา / ยกเลิกวันลา (web_tkk6 / web_tkknola)
		elseif ($tbl === 'web_tkk6' || $tbl === 'web_tkknola') {
			$is_cancel = ($tbl === 'web_tkknola');
			$label = $is_cancel ? 'คำขอยกเลิกวันลา' : 'คำขออนุญาตลา';
			$row = $row_id > 0 ? mo_tg_notify_fetch_row($tbl, $row_id) : null;
			$topic = mo_tg_notify_clean_text($data['topic'] ?? ($row['topic'] ?? ($data['detail'] ?? ($row['detail'] ?? ''))));
			$c1 = trim((string)($data['comment1'] ?? ($row['comment1'] ?? '')));
			$req_id = intval($row['cat'] ?? ($row['posted'] ?? ($data['cat'] ?? ($data['posted'] ?? 0))));
			$raw_cat = trim((string)($data['category'] ?? ''));
			$target_cat = intval($data['category'] ?? 0);
			$is_final_or_owner = ($target_cat > 0 && $req_id > 0 && $target_cat === $req_id)
				|| in_array($c1, array('อนุญาต', 'ไม่อนุญาต', 'ส่งคืน', '11', '12', '13'), true);

			if ($row_id > 0) {
				if ($is_cancel) {
					$q_link = 'name=tkknola&file=readtkknola_1&id=' . $row_id;
				} else {
					$la_val = trim((string)($data['la'] ?? ($row['la'] ?? '')));
					$is_rest_leave = in_array($la_val, array('พักผ่อน', 'ลาพักผ่อน'), true);
					$q_link = 'name=tkk6&file=' . ($is_rest_leave ? 'readtkk6' : 'readtkk6_1') . '&id=' . $row_id;
				}
			} else {
				$q_link = '';
			}

			// แจ้งเจ้าหน้าที่รับเรื่องลา (แยก LA_POOL สำนักงาน และ LA_SCH ผู้บริหารสถานศึกษา) หรือผู้มีอำนาจพิจารณา/อนุมัติ
			if (($raw_cat === 'LA_POOL' || $raw_cat === 'LA_SCH') && !$is_final_or_owner && ($c1 !== '' || $is_cancel)) {
				$u_link = function_exists('mo_telegram_user_db_connect') ? mo_telegram_user_db_connect() : null;
				$rec = array();
				if ($raw_cat === 'LA_SCH') {
					$col_q = $u_link
						? @mysql_query("SHOW COLUMNS FROM " . TB_user . " LIKE 'la_school'", $u_link)
						: @mysql_query("SHOW COLUMNS FROM " . TB_user . " LIKE 'la_school'");
					$has_la_sch = (bool)($col_q && @mysql_fetch_assoc($col_q));
					$sch_cond = $has_la_sch ? "(la_school='22' OR work='22')" : "work='22'";
					$q = $u_link
						? @mysql_query("SELECT id FROM " . TB_user . " WHERE status='1' AND {$sch_cond}", $u_link)
						: @mysql_query("SELECT id FROM " . TB_user . " WHERE status='1' AND {$sch_cond}");
					$pool_title = '🗓️ มี' . $label . ' (ผู้บริหารสถานศึกษา) ส่งมาถึงคุณ';
				} else {
					$q = $u_link
						? @mysql_query("SELECT id FROM " . TB_user . " WHERE status='1' AND (la='10' OR work='10')", $u_link)
						: @mysql_query("SELECT id FROM " . TB_user . " WHERE status='1' AND (la='10' OR work='10')");
					$pool_title = '🗓️ มี' . $label . 'เสนอมาถึงคุณ';
				}
				if ($q) {
					while ($u = @mysql_fetch_assoc($q)) {
						$uid_n = intval($u['id'] ?? 0);
						if ($uid_n > 0) $rec[] = array('account_type' => 'user', 'user_id' => $uid_n);
					}
				}
				if (!empty($rec)) {
					mo_tg_notify_send_to('tkk6', $rec, $pool_title, array(
						$topic !== '' ? ('รายละเอียด: ' . $topic) : '',
					), $q_link, true);
				}
			} elseif ($target_cat > 0 && !$is_final_or_owner && ($c1 !== '' || $is_cancel)) {
				mo_tg_notify_send_to('tkk6', array(array('account_type' => 'user', 'user_id' => $target_cat)), '🗓️ มี' . $label . 'เสนอมาถึงคุณ', array(
					$topic !== '' ? ('รายละเอียด: ' . $topic) : '',
				), $q_link, true);
			}

			// แจ้งผู้ขอลาเมื่อมีการอนุมัติ/อัปเดตสถานะ
			if ($event_type === 'update' && $row && $req_id > 0 && (array_key_exists('comment1', $data) || array_key_exists('status', $data))) {
				if ($c1 === 'อนุญาต' || $c1 === '') {
					$title = '✅ ' . $label . 'ของคุณได้รับอนุญาตแล้ว';
				} elseif ($c1 === 'ไม่อนุญาต') {
					$title = '❌ ' . $label . 'ของคุณไม่ได้รับอนุญาต';
				} elseif (in_array($c1, array('ส่งคืน', '13', '2'), true)) {
					$title = '↩️ ' . $label . 'ของคุณถูกส่งคืนเพื่อแก้ไข';
				} elseif (in_array($c1, array('11', '12'), true)) {
					$title = '💬 ผู้บริหารขอพบเกี่ยวกับ' . $label . 'ของคุณ';
				} else {
					$title = '🗓️ อัปเดตสถานะ' . $label . 'ของคุณ';
				}
				mo_tg_notify_send_to('tkk6', array(array('account_type' => 'user', 'user_id' => $req_id)), $title, array(
					$topic !== '' ? ('รายละเอียด: ' . $topic) : '',
				), $q_link, true);
				$__tg_tkk6_notified_req[($is_cancel ? 'tkknola' : 'tkk6') . ':' . $row_id . ':' . $req_id] = true;
			}
		} elseif (($tbl === 'web_tkk6_comment' || $tbl === 'web_tkknola_comment') && $event_type === 'insert') {
			$is_cancel = ($tbl === 'web_tkknola_comment');
			$parent_tbl = $is_cancel ? 'web_tkknola' : 'web_tkk6';
			$fk = $is_cancel ? 'tkknola_id' : 'tkk6_id';
			$pid = intval($data[$fk] ?? 0);
			$parent = $pid > 0 ? mo_tg_notify_fetch_row($parent_tbl, $pid) : null;
			$req_id = $parent ? intval($parent['cat'] ?? ($parent['posted'] ?? 0)) : 0;
			$dedup_key = ($is_cancel ? 'tkknola' : 'tkk6') . ':' . $pid . ':' . $req_id;
			if ($req_id > 0 && empty($__tg_tkk6_notified_req[$dedup_key])) {
				$cmt = mo_tg_notify_clean_text($data['comment'] ?? ($data['detail'] ?? ''));
				if ($pid > 0) {
					if ($is_cancel) {
						$q_link = 'name=tkknola&file=readtkknola_1&id=' . $pid;
					} else {
						$la_val = trim((string)($parent['la'] ?? ''));
						$is_rest_leave = in_array($la_val, array('พักผ่อน', 'ลาพักผ่อน'), true);
						$q_link = 'name=tkk6&file=' . ($is_rest_leave ? 'readtkk6' : 'readtkk6_1') . '&id=' . $pid;
					}
				} else {
					$q_link = '';
				}
				mo_tg_notify_send_to('tkk6', array(array('account_type' => 'user', 'user_id' => $req_id)), '✅ มีการพิจารณา/อนุมัติใบลาของคุณ', array(
					$cmt !== '' ? ('ความเห็น: ' . $cmt) : '',
				), $q_link, true);
				$__tg_tkk6_notified_req[$dedup_key] = true;
			}
		}

		// 4) การขออนุญาตไปราชการ (web_approval / web_approval_comment)
		elseif ($tbl === 'web_approval') {
			$row = $row_id > 0 ? mo_tg_notify_fetch_row($tbl, $row_id) : null;
			$topic = mo_tg_notify_clean_text($data['topic'] ?? ($row['topic'] ?? ''));
			$cmt_state = trim((string)($data['comment'] ?? ($row['comment'] ?? '')));
			$q_link = $row_id > 0 ? ('name=approval&file=readapproval&id=' . $row_id) : '';
			$is_draft = in_array($cmt_state, array('รอเสนอแฟ้ม', 'รอเสนอ'), true);
			$req_id = intval(
				!empty($row['cat']) ? $row['cat']
				: (!empty($row['posted']) ? $row['posted']
				: ($data['cat'] ?? ($data['posted'] ?? 0)))
			);
			$target_cat = intval($data['category'] ?? 0);
			$is_final_or_owner = ($target_cat > 0 && $req_id > 0 && $target_cat === $req_id)
				|| in_array($cmt_state, array('อนุมัติ', 'ไม่อนุมัติ', 'แก้ไข', 'แก้ไช', 'ส่งคืน'), true);

			// แจ้งผู้มีอำนาจพิจารณา/อนุมัติคนถัดไป (ข้ามกรณีร่างหรือส่งกลับเจ้าของเรื่อง)
			if (!$is_draft && !$is_final_or_owner && $target_cat > 0) {
				mo_tg_notify_send_to('approval', array(array('account_type' => 'user', 'user_id' => $target_cat)), '✈️ มีคำขออนุญาตไปราชการเสนอมาถึงคุณ', array(
					$topic !== '' ? ('เรื่อง: ' . $topic) : '',
				), $q_link, true);
			}

			// แจ้งเจ้าของเรื่องเมื่อมีการอัปเดตสถานะ/อนุมัติ/ไม่อนุมัติ/ส่งคืนแก้ไข (ครั้งเดียวต่อ request)
			if (!$is_draft && $event_type === 'update' && $row && $req_id > 0 && (array_key_exists('comment', $data) || array_key_exists('category', $data))) {
				$is_return_edit = in_array($cmt_state, array('แก้ไข', 'แก้ไช', 'ส่งคืน'), true);
				if ($cmt_state === '' || $cmt_state === 'อนุมัติ' || intval($data['category'] ?? -1) === 0) {
					$title = '✅ คำขออนุญาตไปราชการของคุณได้รับการอนุมัติแล้ว';
					$details = array($topic !== '' ? ('เรื่อง: ' . $topic) : '');
				} elseif ($cmt_state === 'ไม่อนุมัติ') {
					$title = '❌ คำขออนุญาตไปราชการของคุณไม่ได้รับอนุมัติ';
					$details = array($topic !== '' ? ('เรื่อง: ' . $topic) : '');
				} elseif ($is_return_edit) {
					$title = '↩️ คำขออนุญาตไปราชการของคุณถูกส่งคืนเพื่อแก้ไข';
					$details = array($topic !== '' ? ('เรื่อง: ' . $topic) : '');
				} else {
					$title = '✈️ อัปเดตสถานะคำขอไปราชการของคุณ';
					$details = array(
						$topic !== '' ? ('เรื่อง: ' . $topic) : '',
						$cmt_state !== '' ? ('ขั้นตอนปัจจุบัน: ' . $cmt_state) : '',
					);
				}
				mo_tg_notify_send_to('approval', array(array('account_type' => 'user', 'user_id' => $req_id)), $title, $details, $q_link, true);
				$__tg_approval_notified_req[$row_id . ':' . $req_id] = true;
			}
		} elseif ($tbl === 'web_approval_comment' && $event_type === 'insert') {
			$pid = intval($data['approval_id'] ?? 0);
			$parent = $pid > 0 ? mo_tg_notify_fetch_row('web_approval', $pid) : null;
			$req_id = $parent
				? intval(!empty($parent['cat']) ? $parent['cat'] : ($parent['posted'] ?? 0))
				: 0;
			$dedup_key = $pid . ':' . $req_id;
			if ($req_id > 0 && empty($__tg_approval_notified_req[$dedup_key])) {
				$topic = mo_tg_notify_clean_text($parent['topic'] ?? '');
				$cmt = mo_tg_notify_clean_text($data['comment'] ?? ($data['detail'] ?? ''));
				if ($cmt === 'อนุมัติ') {
					$title = '✅ คำขออนุญาตไปราชการของคุณได้รับการอนุมัติแล้ว';
				} elseif ($cmt === 'ไม่อนุมัติ') {
					$title = '❌ คำขออนุญาตไปราชการของคุณไม่ได้รับอนุมัติ';
				} elseif (in_array($cmt, array('แก้ไข', 'แก้ไช', 'ส่งคืน'), true)) {
					$title = '↩️ คำขออนุญาตไปราชการของคุณถูกส่งคืนเพื่อแก้ไข';
				} else {
					$title = '✅ มีการพิจารณา/อนุมัติคำขอไปราชการของคุณ';
				}
				mo_tg_notify_send_to('approval', array(array('account_type' => 'user', 'user_id' => $req_id)), $title, array(
					$topic !== '' ? ('เรื่อง: ' . $topic) : '',
					$cmt !== '' ? ('ความเห็น: ' . $cmt) : '',
				), 'name=approval&file=readapproval&id=' . $pid, true);
				$__tg_approval_notified_req[$dedup_key] = true;
			}
		}

		// 5) การขอใช้รถยนต์ราชการ (web_car / web_car_comment)
		elseif ($tbl === 'web_car') {
			$row = $row_id > 0 ? mo_tg_notify_fetch_row($tbl, $row_id) : null;
			$topic = mo_tg_notify_clean_text($data['topic'] ?? ($row['topic'] ?? ($data['detail'] ?? ($row['detail'] ?? ''))));
			$c1 = trim((string)($data['comment1'] ?? ($row['comment1'] ?? '')));
			$q_link = $row_id > 0 ? ('name=car&file=readcar&id=' . $row_id) : '';
			$is_draft = in_array($c1, array('A', '1', 'รอเสนอแฟ้ม', 'รอเสนอ'), true);
			$req_id = intval(
				!empty($row['cat']) ? $row['cat']
				: (!empty($row['posted']) ? $row['posted']
				: ($data['cat'] ?? ($data['posted'] ?? 0)))
			);

			if (!$is_draft && isset($data['category']) && $c1 !== '') {
				$cat_car = trim((string)$data['category']);
				$rec = array();
				if ($cat_car === 'CAR_POOL') {
					$u_link = function_exists('mo_telegram_user_db_connect') ? mo_telegram_user_db_connect() : null;
					$q_co = $u_link
						? @mysql_query("SELECT id FROM " . TB_user . " WHERE status='1' AND (car='13' OR work='13')", $u_link)
						: @mysql_query("SELECT id FROM " . TB_user . " WHERE status='1' AND (car='13' OR work='13')");
					while ($q_co && ($co = @mysql_fetch_assoc($q_co))) {
						$rec[] = array('account_type' => 'user', 'user_id' => intval($co['id']));
					}
				} else {
					foreach (mo_tg_notify_parse_ids($cat_car) as $__cuid) {
						$rec[] = array('account_type' => 'user', 'user_id' => $__cuid);
					}
				}
				if (!empty($rec)) {
					$is_only_owner = ($req_id > 0 && count($rec) === 1 && intval($rec[0]['user_id'] ?? 0) === $req_id);
					if ($c1 === 'อนุญาต') {
						$car_title = '✅ คำขอใช้รถยนต์ราชการได้รับการอนุญาตแล้ว';
					} elseif ($c1 === 'ไม่อนุญาต') {
						$car_title = '❌ คำขอใช้รถยนต์ราชการไม่ได้รับอนุญาต';
					} elseif (in_array($c1, array('ส่งคืน', 'แก้ไข', 'แก้ไช'), true)) {
						$car_title = '↩️ คำขอใช้รถยนต์ราชการของคุณถูกส่งคืนเพื่อแก้ไข';
					} elseif (in_array($c1, array('ยกเลิก', 'ยกเลิกการอนุญาต'), true)) {
						$car_title = '❌ คำขอใช้รถยนต์ราชการของคุณถูกยกเลิก';
					} elseif ($is_only_owner) {
						$car_title = '🚗 อัปเดตสถานะการจองรถยนต์ของคุณ';
					} else {
						$car_title = '🚗 มีคำขอใช้รถยนต์ราชการเสนอมาถึงคุณ';
					}
					mo_tg_notify_send_to('car', $rec, $car_title, array(
						$topic !== '' ? ('เรื่อง/สถานที่: ' . $topic) : '',
					), $q_link, true);
					foreach ($rec as $__rc) {
						$__ruid = intval($__rc['user_id'] ?? 0);
						if ($__ruid > 0) {
							$__tg_car_notified_req[$row_id . ':' . $__ruid] = true;
						}
					}
				}
			}
			if (!$is_draft && $event_type === 'update' && $row && $req_id > 0 && array_key_exists('comment1', $data) && empty($__tg_car_notified_req[$row_id . ':' . $req_id])) {
				if ($c1 === '' || $c1 === 'อนุญาต') {
					$title = '✅ คำขอใช้รถยนต์ราชการของคุณได้รับการอนุมัติแล้ว';
				} elseif ($c1 === 'ไม่อนุญาต') {
					$title = '❌ คำขอใช้รถยนต์ราชการของคุณไม่ได้รับอนุญาต';
				} elseif (in_array($c1, array('ส่งคืน', 'แก้ไข', 'แก้ไช'), true)) {
					$title = '↩️ คำขอใช้รถยนต์ราชการของคุณถูกส่งคืนเพื่อแก้ไข';
				} elseif (in_array($c1, array('ยกเลิก', 'ยกเลิกการอนุญาต'), true)) {
					$title = '❌ คำขอใช้รถยนต์ราชการของคุณถูกยกเลิก';
				} else {
					$title = '🚗 อัปเดตสถานะการจองรถยนต์ของคุณ';
				}
				mo_tg_notify_send_to('car', array(array('account_type' => 'user', 'user_id' => $req_id)), $title, array(
					$topic !== '' ? ('เรื่อง/สถานที่: ' . $topic) : '',
				), $q_link, true);
				$__tg_car_notified_req[$row_id . ':' . $req_id] = true;
			}
		} elseif ($tbl === 'web_car_comment' && $event_type === 'insert') {
			$pid = intval($data['car_id'] ?? 0);
			$parent = $pid > 0 ? mo_tg_notify_fetch_row('web_car', $pid) : null;
			$req_id = $parent
				? intval(!empty($parent['cat']) ? $parent['cat'] : ($parent['posted'] ?? 0))
				: 0;
			$dedup_key = $pid . ':' . $req_id;
			if ($req_id > 0 && empty($__tg_car_notified_req[$dedup_key])) {
				$topic = mo_tg_notify_clean_text($parent['topic'] ?? '');
				$cmt = mo_tg_notify_clean_text($data['comment1'] ?? ($data['comment'] ?? ($data['detail'] ?? '')));
				if ($cmt === 'อนุญาต') {
					$title = '✅ คำขอใช้รถยนต์ราชการของคุณได้รับการอนุญาตแล้ว';
				} elseif ($cmt === 'ไม่อนุญาต') {
					$title = '❌ คำขอใช้รถยนต์ราชการของคุณไม่ได้รับอนุญาต';
				} elseif (in_array($cmt, array('ส่งคืน', 'แก้ไข', 'แก้ไช'), true)) {
					$title = '↩️ คำขอใช้รถยนต์ราชการของคุณถูกส่งคืนเพื่อแก้ไข';
				} elseif (in_array($cmt, array('ยกเลิก', 'ยกเลิกการอนุญาต'), true)) {
					$title = '❌ คำขอใช้รถยนต์ราชการของคุณถูกยกเลิก';
				} else {
					$title = '✅ มีการพิจารณา/อนุมัติการจองรถยนต์ของคุณ';
				}
				mo_tg_notify_send_to('car', array(array('account_type' => 'user', 'user_id' => $req_id)), $title, array(
					$topic !== '' ? ('เรื่อง/สถานที่: ' . $topic) : '',
					$cmt !== '' ? ('ความเห็น: ' . $cmt) : '',
				), 'name=car&file=readcar&id=' . $pid, true);
				$__tg_car_notified_req[$dedup_key] = true;
			}
		}

		// 6) หนังสือเวียนภายใน (web_tkk3)
		elseif ($tbl === 'web_tkk3' && $event_type === 'insert' && isset($data['category'])) {
			$topic = mo_tg_notify_clean_text($data['topic'] ?? ($data['headline'] ?? ''));
			$rec = array();
			foreach (mo_tg_notify_parse_ids($data['category']) as $uid) {
				$rec[] = array('account_type' => 'user', 'user_id' => $uid);
			}
			if (!empty($rec)) {
				$q_link = $row_id > 0 ? ('name=tkk3&file=readtkk3_1&id=' . $row_id) : '';
				mo_tg_notify_send_to('tkk3', $rec, '📢 มีหนังสือเวียนภายในมาถึงคุณ', array(
					$topic !== '' ? ('เรื่อง: ' . $topic) : '',
				), $q_link, true);
			}
		}

		// 7) เอกสารทั่วไป (web_tkk9)
		elseif ($tbl === 'web_tkk9' && $event_type === 'insert' && isset($data['category'])) {
			$topic = mo_tg_notify_clean_text($data['topic'] ?? ($data['headline'] ?? ''));
			$rec = array();
			foreach (mo_tg_notify_parse_ids($data['category']) as $uid) {
				$rec[] = array('account_type' => 'user', 'user_id' => $uid);
			}
			if (!empty($rec)) {
				$q_link = $row_id > 0 ? ('name=tkk9&file=readtkk9&id=' . $row_id) : '';
				mo_tg_notify_send_to('tkk9', $rec, '📄 มีเอกสารทั่วไปส่งถึงคุณ', array(
					$topic !== '' ? ('เรื่อง: ' . $topic) : '',
				), $q_link, true);
			}
		}

		// 8) หนังสือส่ง / หนังสือเวียนถึงโรงเรียน (web_tkk4 / web_tkk7 / web_tkk8)
		elseif (in_array($tbl, array('web_tkk4', 'web_tkk7', 'web_tkk8'), true) && (isset($data['category']) || ($tbl === 'web_tkk8' && isset($data['category2'])))) {
			static $sent_school_docs = array();
			$row = $row_id > 0 ? mo_tg_notify_fetch_row($tbl, $row_id) : null;
			$topic = mo_tg_notify_clean_text($data['topic'] ?? ($row['topic'] ?? ($data['headline'] ?? ($row['headline'] ?? ''))));
			$bookno = mo_tg_notify_clean_text($data['tabain'] ?? ($row['tabain'] ?? ''));

			$cat_str = '';
			if ($tbl === 'web_tkk8') {
				$cat_str = trim((string)($data['category'] ?? ($data['category2'] ?? '')));
			} else {
				$cat_str = trim((string)($data['category'] ?? ''));
			}

			if ($tbl === 'web_tkk4' && preg_match('/^\d+$/', $cat_str)) {
				// กรณีออกเลขส่งใหม่ (category = รหัสเจ้าหน้าที่เขต ไม่ใช่โรงเรียน)
				$q_link = $row_id > 0 ? ('name=tkk4&file=readtkk4&id=' . $row_id) : '';
				mo_tg_notify_send_to('tkk4_8', array(array('account_type' => 'user', 'user_id' => intval($cat_str))), '🏫 มีรายการออกเลขส่งหนังสือถึงโรงเรียน', array(
					$bookno !== '' ? ('เลขที่หนังสือ: ' . $bookno) : '',
					$topic !== '' ? ('เรื่อง: ' . $topic) : '',
				), $q_link, true);
			} else {
				$sch_ids = mo_tg_notify_parse_ids($cat_str);
				if (!empty($sch_ids)) {
					$dedup_key = $tbl . ':' . $row_id . ':' . implode(',', $sch_ids);
					if (!isset($sent_school_docs[$dedup_key])) {
						$sent_school_docs[$dedup_key] = true;
						$rec = array();
						foreach ($sch_ids as $sid) {
							$rec[] = array('account_type' => 'usersch', 'user_id' => $sid);
						}
						if ($tbl === 'web_tkk7') {
							$cat_key = 'school_from_school';
							$title = '🏫 มีหนังสือราชการส่งจากโรงเรียน';
							$q_link = $row_id > 0 ? ('name=tkk7&file=readtkk7_1&id=' . $row_id) : 'name=tkk7&file=index';
						} elseif ($tbl === 'web_tkk8') {
							$cat_key = 'school_from_area';
							$title = '📥 มีหนังสือเวียนจากเขตพื้นที่ฯ ส่งถึงโรงเรียน';
							$q_link = $row_id > 0 ? ('name=tkk8&file=readtkk8&id=' . $row_id) : 'name=tkk8&file=index';
						} else {
							$cat_key = 'school_from_area';
							$title = '📥 มีหนังสือราชการส่งจากเขตพื้นที่ฯ';
							$q_link = $row_id > 0 ? ('name=tkk4&file=readtkk4&id=' . $row_id) : 'name=tkk4&op=tkk4_read';
						}
						mo_tg_notify_send_to($cat_key, $rec, $title, array(
							$bookno !== '' ? ('เลขที่หนังสือ: ' . $bookno) : '',
							$topic !== '' ? ('เรื่อง: ' . $topic) : '',
						), $q_link, true);
					}
				}
			}
		}

		// 9) ทะเบียนคำสั่ง / รายงานการนิเทศ (web_kamsang / web_supper)
		elseif (($tbl === 'web_kamsang' || $tbl === 'web_supper') && isset($data['category'])) {
			$row = $row_id > 0 ? mo_tg_notify_fetch_row($tbl, $row_id) : null;
			$topic = mo_tg_notify_clean_text($data['topic'] ?? ($row['topic'] ?? ''));
			$rec = array();
			foreach (mo_tg_notify_parse_ids($data['category']) as $uid) {
				$rec[] = array('account_type' => 'user', 'user_id' => $uid);
			}
			if (!empty($rec)) {
				$q_link = ($tbl === 'web_supper' && $row_id > 0)
					? ('name=supper&file=readsupper&id=' . $row_id)
					: 'name=kamsang&file=tabainkamsang&op=kamsang_read';
				$title = ($tbl === 'web_kamsang') ? '📌 มีคำสั่งราชการส่งถึงคุณ' : '📌 มีรายงานการนิเทศส่งถึงคุณ';
				mo_tg_notify_send_to('kamsang_supper', $rec, $title, array(
					$topic !== '' ? ('เรื่อง: ' . $topic) : '',
				), $q_link, true);
			}
		}
	} catch (Throwable $e) {
		// ไม่ให้ข้อผิดพลาดจากการแจ้งเตือนกระทบการบันทึกข้อมูลหลัก
	} finally {
		// คืนค่าการเชื่อมต่อฐานข้อมูลกลับไปที่ DB ประจำปี (DB_NAME) เสมอ
		if (function_exists('mo_telegram_db_connect') && defined('DB_NAME') && DB_NAME !== '') {
			@mo_telegram_db_connect(DB_NAME);
		}
		$in_notify = false;
	}
}
