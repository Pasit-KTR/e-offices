<?php
/**
 * Shared helpers for Meeting Room Booking (modules/calendar)
 * - Additive schema migration (approve_status/approve_by/approve_name/approve_note/approve_date on web_calendar, room_mgr on web_user)
 * - Time parsing & overlap conflict check (ignoring rejected bookings)
 * - Room manager permission check
 */

if (!function_exists('mo_cal_ensure_schema')) {
	function mo_cal_ensure_schema() {
		static $done = array();
		$db_key = defined('DB_NAME') ? (string)DB_NAME : 'default';
		if (!empty($done[$db_key])) return;
		$done[$db_key] = true;

		$cal_tbl = defined('TB_CALENDAR') ? TB_CALENDAR : 'web_calendar';
		$existing = array();
		$r = @mysql_query("SHOW COLUMNS FROM `{$cal_tbl}`");
		while ($r && ($c = @mysql_fetch_assoc($r))) {
			$existing[strtolower((string)$c['Field'])] = true;
		}
		$add = array(
			'approve_status' => "VARCHAR(20) NOT NULL DEFAULT 'pending'",
			'approve_by'     => "INT NOT NULL DEFAULT 0",
			'approve_name'   => "VARCHAR(150) NOT NULL DEFAULT ''",
			'approve_note'   => "VARCHAR(255) NOT NULL DEFAULT ''",
			'approve_date'   => "INT NOT NULL DEFAULT 0",
		);
		foreach ($add as $col => $ddl) {
			if (!isset($existing[$col])) {
				@mysql_query("ALTER TABLE `{$cal_tbl}` ADD COLUMN `{$col}` {$ddl}");
			}
		}

		$user_tbl = defined('TB_user') ? TB_user : 'web_user';
		$chk = @mysql_query("SHOW COLUMNS FROM `{$user_tbl}` LIKE 'room_mgr'");
		if (!$chk || @mysql_num_rows($chk) === 0) {
			@mysql_query("ALTER TABLE `{$user_tbl}` ADD COLUMN `room_mgr` VARCHAR(5) NOT NULL DEFAULT ''");
		}
	}
}

if (!function_exists('mo_cal_to_mins')) {
	function mo_cal_to_mins($t) {
		$s = str_replace(':', '.', trim((string)$t));
		if (preg_match('/^(\d{1,2})\.(\d{2})/', $s, $m)) {
			return intval($m[1]) * 60 + intval($m[2]);
		}
		return -1;
	}
}

if (!function_exists('mo_cal_norm_dot')) {
	function mo_cal_norm_dot($t) {
		$s = str_replace(':', '.', trim((string)$t));
		if (preg_match('/^(\d{1,2})\.(\d{2})/', $s, $m)) {
			return sprintf('%02d.%02d', intval($m[1]), intval($m[2]));
		}
		return '';
	}
}

if (!function_exists('mo_cal_is_room_manager')) {
	function mo_cal_is_room_manager($user_row = null) {
		if (!is_array($user_row)) return false;
		return ((string)($user_row['room_mgr'] ?? '') === '19' || (string)($user_row['work'] ?? '') === '19');
	}
}

if (!function_exists('mo_cal_is_past_day')) {
	function mo_cal_is_past_day($date_event) {
		$s = trim((string)$date_event);
		if ($s === '') return false;
		$ts = strtotime($s);
		if (!$ts) return false;
		return date('Y-m-d', $ts) < date('Y-m-d');
	}
}

if (!function_exists('mo_cal_status_badge')) {
	function mo_cal_status_badge($status) {
		$st = strtolower(trim((string)$status));
		if ($st === 'approved') {
			return '<span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">✅ อนุมัติแล้ว</span>';
		}
		if ($st === 'cancelled') {
			return '<span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25">🚫 ยกเลิกอนุมัติ</span>';
		}
		if ($st === 'rejected') {
			return '<span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25">❌ ไม่อนุมัติ</span>';
		}
		return '<span class="badge bg-warning bg-opacity-25 text-dark border border-warning">⏳ รออนุมัติ</span>';
	}
}

if (!function_exists('mo_cal_find_conflict')) {
	/**
	 * ตรวจสอบช่วงเวลาทับซ้อนในห้องประชุมเดียวกัน (ข้ามรายการที่ "ไม่อนุมัติ" หรือ "ยกเลิกอนุมัติ" แล้ว เพื่อให้คนอื่นจองได้)
	 */
	function mo_cal_find_conflict($room, $ev_date, $num_day, $m_in, $m_out, $exclude_id = 0) {
		mo_cal_ensure_schema();
		$cal_tbl = defined('TB_CALENDAR') ? TB_CALENDAR : 'web_calendar';
		$room_trim = trim((string)$room);
		$room_esc = mysql_real_escape_string($room_trim);
		$ex_sql = intval($exclude_id) > 0 ? (" AND id <> " . intval($exclude_id)) : '';

		for ($d = 0; $d < max(1, intval($num_day)); $d++) {
			$chk_date = date('Y-m-d', strtotime("+{$d} day", strtotime($ev_date)));
			$d_esc = mysql_real_escape_string($chk_date);
			$sql = "SELECT id, timein, timeout, subject, approve_status FROM `{$cal_tbl}` "
				. "WHERE TRIM(room)='{$room_esc}' AND date_event='{$d_esc}' "
				. "AND (approve_status IS NULL OR approve_status NOT IN ('rejected','cancelled')){$ex_sql}";
			$res = @mysql_query($sql);
			if ($res) {
				while ($ex = @mysql_fetch_assoc($res)) {
					$ex_in  = mo_cal_to_mins($ex['timein'] ?? '');
					$ex_out = mo_cal_to_mins($ex['timeout'] ?? '');
					if ($ex_in >= 0 && $ex_out > $ex_in && $ex_in < $m_out && $ex_out > $m_in) {
						$st_txt = (strtolower(trim((string)($ex['approve_status'] ?? ''))) === 'approved') ? 'อนุมัติแล้ว' : 'รออนุมัติ';
						return "วันที่ {$chk_date} เวลา {$ex['timein']}–{$ex['timeout']} น. มีผู้จองห้อง \"{$room_trim}\" ไว้แล้ว ({$st_txt}: " . strip_tags((string)($ex['subject'] ?? '')) . ')';
					}
				}
			}
		}
		return '';
	}
}
