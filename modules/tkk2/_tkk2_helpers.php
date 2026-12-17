<?php
/**
 * Shared helpers for modules/tkk2 (schema auto-migration, routing history, workgroup targeting, uploads)
 */

if (!function_exists('mo_tkk2_ensure_schema')) {
	function mo_tkk2_ensure_schema() {
		static $checked = false;
		if ($checked) return;
		$checked = true;

		// 1. Widen web_tkk2.category if still small varchar(10) so group + multi-member CSV fits safely
		$tbTkk2 = defined('TB_TKK2') ? TB_TKK2 : 'web_tkk2';
		$colRes = @mysql_query("SHOW COLUMNS FROM `{$tbTkk2}` LIKE 'category'");
		if ($colRes && ($col = @mysql_fetch_assoc($colRes))) {
			$type = strtolower((string)($col['Type'] ?? ''));
			if (preg_match('/^varchar\((\d+)\)$/', $type, $m) && intval($m[1]) < 255) {
				@mysql_query("ALTER TABLE `{$tbTkk2}` MODIFY `category` TEXT NOT NULL");
			}
		}

		// 2. Ensure web_tkk2_history exists and has rich timeline columns (backward-compatible with legacy columns)
		$tblCheck = @mysql_query("SHOW TABLES LIKE 'web_tkk2_history'");
		$exists = ($tblCheck && @mysql_num_rows($tblCheck) > 0);
		if (!$exists) {
			@mysql_query(
				"CREATE TABLE IF NOT EXISTS `web_tkk2_history` ("
				. "`history_id` INT NOT NULL AUTO_INCREMENT,"
				. "`tkk2_id` INT NOT NULL,"
				. "`sender_id` VARCHAR(50) NOT NULL DEFAULT '',"
				. "`receiver_id` VARCHAR(50) NOT NULL DEFAULT '',"
				. "`send_date` VARCHAR(50) NOT NULL DEFAULT '',"
				. "`step_type` VARCHAR(32) NOT NULL DEFAULT '',"
				. "`actor_id` INT NOT NULL DEFAULT 0,"
				. "`actor_name` VARCHAR(150) NOT NULL DEFAULT '',"
				. "`from_label` VARCHAR(200) NOT NULL DEFAULT '',"
				. "`to_label` VARCHAR(200) NOT NULL DEFAULT '',"
				. "`note` TEXT NULL,"
				. "`created_at` INT NOT NULL DEFAULT 0,"
				. "PRIMARY KEY (`history_id`),"
				. "KEY `idx_tkk2` (`tkk2_id`)"
				. ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
			);
			return;
		}

		$existingCols = array();
		$cr = @mysql_query("SHOW COLUMNS FROM `web_tkk2_history`");
		while ($cr && ($row = @mysql_fetch_assoc($cr))) {
			$existingCols[strtolower((string)$row['Field'])] = true;
		}
		$addCols = array(
			'step_type'  => "VARCHAR(32) NOT NULL DEFAULT ''",
			'actor_id'   => "INT NOT NULL DEFAULT 0",
			'actor_name' => "VARCHAR(150) NOT NULL DEFAULT ''",
			'from_label' => "VARCHAR(200) NOT NULL DEFAULT ''",
			'to_label'   => "VARCHAR(200) NOT NULL DEFAULT ''",
			'note'       => "TEXT NULL",
			'created_at' => "INT NOT NULL DEFAULT 0",
		);
		foreach ($addCols as $cname => $cdef) {
			if (!isset($existingCols[$cname])) {
				@mysql_query("ALTER TABLE `web_tkk2_history` ADD COLUMN `{$cname}` {$cdef}");
			}
		}

		// Ensure index on tkk2_id
		$idxRes = @mysql_query("SHOW INDEX FROM `web_tkk2_history` WHERE Column_name = 'tkk2_id'");
		if (!$idxRes || @mysql_num_rows($idxRes) === 0) {
			@mysql_query("ALTER TABLE `web_tkk2_history` ADD KEY `idx_tkk2` (`tkk2_id`)");
		}
	}
}

if (!function_exists('mo_tkk2_log_history')) {
	function mo_tkk2_log_history($tkk2_id, $step_type, $actor_id, $actor_name, $from_label, $to_label, $note = '', $sender_id = '', $receiver_id = '') {
		$tid = intval($tkk2_id);
		if ($tid <= 0) return false;
		mo_tkk2_ensure_schema();

		$now = time();
		$aid = intval($actor_id);
		$sid = ($sender_id !== '') ? (string)$sender_id : (string)$aid;
		$rid = (string)$receiver_id;
		if (strlen($rid) > 50) {
			$rid = substr($rid, 0, 50);
		}
		if (strlen($sid) > 50) {
			$sid = substr($sid, 0, 50);
		}

		$sql = "INSERT INTO `web_tkk2_history` "
			. "(`tkk2_id`, `sender_id`, `receiver_id`, `send_date`, `step_type`, `actor_id`, `actor_name`, `from_label`, `to_label`, `note`, `created_at`) VALUES ("
			. "'{$tid}', "
			. "'" . mysql_real_escape_string($sid) . "', "
			. "'" . mysql_real_escape_string($rid) . "', "
			. "'{$now}', "
			. "'" . mysql_real_escape_string((string)$step_type) . "', "
			. "'{$aid}', "
			. "'" . mysql_real_escape_string(mb_substr((string)$actor_name, 0, 150, 'UTF-8')) . "', "
			. "'" . mysql_real_escape_string(mb_substr((string)$from_label, 0, 200, 'UTF-8')) . "', "
			. "'" . mysql_real_escape_string(mb_substr((string)$to_label, 0, 200, 'UTF-8')) . "', "
			. "'" . mysql_real_escape_string((string)$note) . "', "
			. "'{$now}'"
			. ")";
		return (bool)@mysql_query($sql);
	}
}

if (!function_exists('mo_tkk2_get_workgroups')) {
	function mo_tkk2_get_workgroups() {
		$tbWg = defined('TB_WORKING_CAT') ? TB_WORKING_CAT : 'web_working_category';
		$orderBy = "id ASC";
		$cr = @mysql_query("SHOW COLUMNS FROM `{$tbWg}` LIKE 'sort_order'");
		if ($cr && @mysql_num_rows($cr) > 0) {
			$orderBy = "(CASE WHEN sort_order > 0 THEN 0 ELSE 1 END) ASC, sort_order ASC, id ASC";
		} else {
			$cr2 = @mysql_query("SHOW COLUMNS FROM `{$tbWg}` LIKE 'sort'");
			if ($cr2 && @mysql_num_rows($cr2) > 0) {
				$orderBy = "(CASE WHEN sort > 0 THEN 0 ELSE 1 END) ASC, sort ASC, id ASC";
			}
		}
		$list = array();
		$res = @mysql_query("SELECT id, category_name FROM `{$tbWg}` WHERE status='1' ORDER BY {$orderBy}");
		while ($res && ($row = @mysql_fetch_assoc($res))) {
			$list[] = $row;
		}
		return $list;
	}
}

if (!function_exists('mo_tkk2_workgroup_name')) {
	function mo_tkk2_workgroup_name($wg_id) {
		static $cache = array();
		$wid = intval($wg_id);
		if ($wid <= 0) return '';
		if (isset($cache[$wid])) return $cache[$wid];
		$tbWg = defined('TB_WORKING_CAT') ? TB_WORKING_CAT : 'web_working_category';
		$r = @mysql_query("SELECT category_name FROM `{$tbWg}` WHERE id='{$wid}' LIMIT 1");
		$row = $r ? @mysql_fetch_assoc($r) : false;
		$cache[$wid] = $row ? trim((string)$row['category_name']) : ('กลุ่มงาน #' . $wid);
		return $cache[$wid];
	}
}

if (!function_exists('mo_tkk2_workgroup_category_value')) {
	/**
	 * Resolve a workgroup ID to category value ",G<wg_id>,<uid1>,<uid2>,..."
	 * so every active member in that workgroup sees the document.
	 */
	function mo_tkk2_workgroup_category_value($wg_id) {
		$wid = intval($wg_id);
		$wgName = mo_tkk2_workgroup_name($wid);
		$tbUser = defined('TB_user') ? TB_user : 'web_user';
		$ids = array();
		$res = @mysql_query("SELECT id FROM `{$tbUser}` WHERE working='{$wid}' AND status='1' ORDER BY id ASC");
		while ($res && ($row = @mysql_fetch_assoc($res))) {
			$uid = intval($row['id'] ?? 0);
			if ($uid > 0) $ids[] = $uid;
		}
		$tokens = array('G' . $wid);
		foreach ($ids as $uid) {
			$tokens[] = (string)$uid;
		}
		return array(
			'category'     => ',' . implode(',', $tokens) . ',',
			'wg_id'        => $wid,
			'wg_name'      => $wgName,
			'member_ids'   => $ids,
			'member_count' => count($ids),
		);
	}
}

if (!function_exists('mo_tkk2_user_inbox_condition')) {
	function mo_tkk2_user_inbox_condition($uid, $wg_id = 0) {
		$u = intval($uid);
		$w = intval($wg_id);
		$parts = array(
			"category='{$u}'",
			"category LIKE '%,{$u},%'",
		);
		if ($w > 0) {
			$parts[] = "category='G{$w}'";
			$parts[] = "category LIKE '%,G{$w},%'";
		}
		return '(' . implode(' OR ', $parts) . ')';
	}
}

if (!function_exists('mo_tkk2_format_category_label')) {
	function mo_tkk2_format_category_label($category) {
		$cat = trim((string)$category);
		if ($cat === '' || $cat === '0') return '-';
		if ($cat === 'o') return 'ทะเบียนรับ (ดำเนินการแล้ว)';
		if ($cat === 'B1') return 'สารบรรณกลาง';
		if ($cat === 'DEL') return 'ลบแล้ว (ซ่อนโดยโรงเรียน)';

		if (preg_match('/(?:^|,)G(\d+)(?:,|$)/', $cat, $m)) {
			return mo_tkk2_workgroup_name(intval($m[1]));
		}
		if (preg_match('/^WG:(\d+)$/', $cat, $m)) {
			return mo_tkk2_workgroup_name(intval($m[1]));
		}

		$tbUser = defined('TB_user') ? TB_user : 'web_user';
		if (preg_match('/^\d+$/', $cat)) {
			$uid = intval($cat);
			$r = @mysql_query("SELECT category_name FROM `{$tbUser}` WHERE id='{$uid}' LIMIT 1");
			$row = $r ? @mysql_fetch_assoc($r) : false;
			return $row ? trim((string)$row['category_name']) : ('ผู้ใช้ #' . $uid);
		}

		$parts = array_filter(explode(',', $cat), function($v) {
			return preg_match('/^\d+$/', trim($v));
		});
		if (!empty($parts)) {
			$ids = array_map('intval', $parts);
			$in = implode(',', array_unique($ids));
			$names = array();
			$r = @mysql_query("SELECT category_name FROM `{$tbUser}` WHERE id IN ({$in}) ORDER BY id ASC LIMIT 5");
			while ($r && ($row = @mysql_fetch_assoc($r))) {
				$names[] = trim((string)$row['category_name']);
			}
			if (!empty($names)) {
				$extra = count($ids) > 5 ? (' และอีก ' . (count($ids) - 5) . ' คน') : '';
				return implode(', ', $names) . $extra;
			}
		}
		return $cat;
	}
}

if (!function_exists('mo_tkk2_get_received_map')) {
	/**
	 * Batch-fetch latest 'receive' history record for given tkk2 IDs.
	 * @param array<int> $ids
	 * @return array<int, array{actor_id:int, actor_name:string, created_at:int}>
	 */
	function mo_tkk2_get_received_map($ids) {
		$map = array();
		$clean = array();
		foreach ((array)$ids as $id) {
			$i = intval($id);
			if ($i > 0) $clean[$i] = $i;
		}
		if (empty($clean)) return $map;
		mo_tkk2_ensure_schema();
		$in = implode(',', $clean);
		$res = @mysql_query("SELECT tkk2_id, step_type, actor_id, actor_name, created_at, send_date FROM `web_tkk2_history` WHERE tkk2_id IN ({$in}) AND step_type IN ('receive', 'forward', 'return') ORDER BY history_id ASC");
		while ($res && ($row = @mysql_fetch_assoc($res))) {
			$tid = intval($row['tkk2_id']);
			$st = trim((string)($row['step_type'] ?? ''));
			if ($st === 'receive') {
				$map[$tid] = array(
					'actor_id'   => intval($row['actor_id']),
					'actor_name' => (string)($row['actor_name'] ?? ''),
					'created_at' => intval($row['created_at'] ?: $row['send_date']),
				);
			} else {
				unset($map[$tid]);
			}
		}
		return $map;
	}
}

if (!function_exists('mo_tkk2_ini_bytes')) {
	function mo_tkk2_ini_bytes($val) {
		$val = trim((string)$val);
		if ($val === '') return 0;
		$last = strtolower(substr($val, -1));
		$num = (float)$val;
		if ($last === 'g') return (int)round($num * 1073741824);
		if ($last === 'm') return (int)round($num * 1048576);
		if ($last === 'k') return (int)round($num * 1024);
		return (int)round($num);
	}
}

if (!function_exists('mo_tkk2_json_response')) {
	function mo_tkk2_json_response($payload, $status = 200) {
		while (ob_get_level() > 0) {
			@ob_end_clean();
		}
		if (!headers_sent()) {
			http_response_code(intval($status));
			header('Content-Type: application/json; charset=UTF-8');
			header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
		}
		echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		exit();
	}
}

if (!function_exists('mo_tkk2_cleanup_uploaded_files')) {
	function mo_tkk2_cleanup_uploaded_files($file_names, $subdir = 'tkk2') {
		$base = rtrim((string)(defined('DATA_DIR') ? DATA_DIR : 'data'), '/\\') . '/' . trim((string)$subdir, '/\\');
		foreach ((array)$file_names as $fn) {
			$bn = basename(trim((string)$fn));
			if ($bn === '' || $bn === '.' || $bn === '..') continue;
			$path = $base . '/' . $bn;
			if (is_file($path)) {
				@unlink($path);
			}
		}
	}
}

if (!function_exists('mo_tkk2_upload_file')) {
	function mo_tkk2_upload_file($field_name, $subdir = 'tkk2', $pdf_only = false) {
		$is_ajax = !empty($GLOBALS['MO_TKK2_AJAX_MODE']);
		$abort = function ($msg, $status = 400) use ($is_ajax, $subdir) {
			if (!empty($GLOBALS['MO_TKK2_PENDING_UPLOADS'])) {
				mo_tkk2_cleanup_uploaded_files($GLOBALS['MO_TKK2_PENDING_UPLOADS'], $subdir);
				$GLOBALS['MO_TKK2_PENDING_UPLOADS'] = array();
			}
			if ($is_ajax) {
				mo_tkk2_json_response(array('ok' => false, 'error' => $msg), $status);
			}
			echo "<script language='javascript'>alert('" . str_replace(array('\\', "\r", "\n", "'"), '', (string)$msg) . "');history.back();</script>";
			exit();
		};

		if (!isset($_FILES[$field_name])) {
			return '';
		}
		$err = intval($_FILES[$field_name]['error'] ?? UPLOAD_ERR_NO_FILE);
		if ($err === UPLOAD_ERR_NO_FILE) {
			return '';
		}
		$orig_name = trim((string)($_FILES[$field_name]['name'] ?? ''));
		$safe_fn = str_replace(array('\\', "\r", "\n", "'"), '', $orig_name);
		if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
			$max_mb = round(mo_tkk2_ini_bytes(ini_get('upload_max_filesize')) / 1048576, 1);
			$msg = 'ไม่สามารถแนบไฟล์ ' . $safe_fn . ' ได้ เนื่องจากขนาดไฟล์เกินกำหนด' . ($max_mb > 0 ? (' (สูงสุด ' . $max_mb . ' MB)') : '');
			$abort($msg, 413);
		}
		if ($err !== UPLOAD_ERR_OK || empty($_FILES[$field_name]['tmp_name']) || !is_uploaded_file($_FILES[$field_name]['tmp_name'])) {
			$msg = 'ไม่สามารถแนบไฟล์ ' . $safe_fn . ' ได้ (รหัสข้อผิดพลาด: ' . $err . ') กรุณาลองใหม่อีกครั้ง';
			$abort($msg, 400);
		}
		if (intval($_FILES[$field_name]['size'] ?? 0) <= 0) {
			$msg = 'ไม่สามารถแนบไฟล์ ' . $safe_fn . ' ได้ เนื่องจากไฟล์มีขนาด 0 ไบต์ (ไฟล์ว่างหรือเสียหาย)';
			$abort($msg, 400);
		}
		$ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
		$allowed = $pdf_only
			? array('pdf')
			: array('pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'zip', 'rar', 'jpg', 'jpeg', 'png', 'gif');
		if (!in_array($ext, $allowed, true)) {
			$msg = $pdf_only
				? ('ไม่สามารถแนบไฟล์ ' . $safe_fn . ' ได้: หนังสือนำรองรับเฉพาะไฟล์ .pdf เท่านั้น')
				: ('ไม่สามารถแนบไฟล์ ' . $safe_fn . ' ได้: นามสกุล .' . $ext . ' ไม่ได้รับอนุญาต (รองรับ .pdf .doc .docx .xls .xlsx .ppt .pptx .zip .rar .jpg .png .gif)');
			$abort($msg, 400);
		}
		$gen_file_name = '';
		require 'includes/gen_file_name.php';
		$new_name = $gen_file_name . '.' . $ext;
		$dest_dir = rtrim((string)DATA_DIR, '/\\') . '/' . trim((string)$subdir, '/\\');
		if (!is_dir($dest_dir)) @mkdir($dest_dir, 0755, true);
		if (@copy($_FILES[$field_name]['tmp_name'], $dest_dir . '/' . $new_name)) {
			if (!isset($GLOBALS['MO_TKK2_PENDING_UPLOADS']) || !is_array($GLOBALS['MO_TKK2_PENDING_UPLOADS'])) {
				$GLOBALS['MO_TKK2_PENDING_UPLOADS'] = array();
			}
			$GLOBALS['MO_TKK2_PENDING_UPLOADS'][] = $new_name;
			return $new_name;
		}
		return '';
	}
}

if (!function_exists('mo_tkk2_format_last_actor')) {
	/**
	 * Resolve the display label for the last actor (`web_tkk2.namecom`),
	 * guarding against legacy direct-to-group school submissions where `namecom` stored `cateschool`.
	 *
	 * @param array $doc Row from web_tkk2
	 * @return string
	 */
	function mo_tkk2_format_last_actor($doc) {
		$nc = trim((string)($doc['namecom'] ?? ''));
		if ($nc === '' || $nc === 'o' || stripos($nc, 'SCH:') === 0) {
			return 'ยังไม่รับ';
		}

		if (preg_match('/^\d+$/', $nc)) {
			$nc_id = intval($nc);
			$cateschool = intval($doc['cateschool'] ?? 0);
			if ($cateschool > 0 && $nc_id === $cateschool) {
				$doc_id = intval($doc['id'] ?? 0);
				if ($doc_id > 0) {
					$hr = @mysql_query("SELECT step_type FROM `web_tkk2_history` WHERE tkk2_id='{$doc_id}' ORDER BY history_id DESC LIMIT 1");
					$hrow = $hr ? @mysql_fetch_assoc($hr) : false;
					if ($hrow) {
						if (trim((string)($hrow['step_type'] ?? '')) === 'school_send') {
							return 'ยังไม่รับ';
						}
					} elseif (
						preg_match('/(?:^|,)G\d+(?:,|$)/', (string)($doc['category'] ?? ''))
						&& intval($doc['post_date'] ?? 0) === intval($doc['update_date'] ?? 0)
					) {
						return 'ยังไม่รับ';
					}
				}
			}

			$tbUser = defined('TB_user') ? TB_user : 'web_user';
			$ru = @mysql_query("SELECT category_name FROM `{$tbUser}` WHERE id='{$nc_id}' LIMIT 1");
			$ur = $ru ? @mysql_fetch_assoc($ru) : false;
			return $ur ? trim((string)$ur['category_name']) : $nc;
		}

		return $nc;
	}
}

if (!function_exists('mo_tkk2_format_thai_stamp_dt')) {
	function mo_tkk2_format_thai_stamp_dt($ts) {
		$ts = intval($ts);
		if ($ts <= 0) $ts = time();
		$thai_months = array(
			1  => 'ม.ค.', 2  => 'ก.พ.', 3  => 'มี.ค.', 4  => 'เม.ย.',
			5  => 'พ.ค.', 6  => 'มิ.ย.', 7  => 'ก.ค.', 8  => 'ส.ค.',
			9  => 'ก.ย.', 10 => 'ต.ค.', 11 => 'พ.ย.', 12 => 'ธ.ค.'
		);
		$day     = intval(date('j', $ts));
		$mon     = intval(date('n', $ts));
		$be_year = intval(date('Y', $ts)) + 543;
		return array(
			'date_th' => $day . ' ' . ($thai_months[$mon] ?? '') . ' ' . $be_year,
			'time_th' => date('H.i', $ts) . ' น.',
		);
	}
}

if (!function_exists('mo_tkk2_acquire_num_lock')) {
	function mo_tkk2_acquire_num_lock($db, $year_name, $table = null, $timeout_sec = 15) {
		$tbl = $table ?: (defined('TB_TKK2') ? TB_TKK2 : 'web_tkk2');
		$tbl = preg_replace('/[^A-Za-z0-9_]/', '', (string)$tbl);
		$db_name = defined('DB_NAME') ? (string)DB_NAME : '';
		$lock_name = 'mo_num_' . substr(md5($db_name . '|' . $tbl . '|' . trim((string)$year_name)), 0, 32);
		$link = ($db && isset($db->connect_db) && ($db->connect_db instanceof mysqli))
			? $db->connect_db
			: (function_exists('__mysql_ensure_link') ? __mysql_ensure_link() : null);
		if (!($link instanceof mysqli)) {
			return array('acquired' => false, 'name' => $lock_name, 'link' => null);
		}
		$safe_lock = mysql_real_escape_string($lock_name, $link);
		$t = max(1, intval($timeout_sec));
		$res = @mysql_query("SELECT GET_LOCK('{$safe_lock}', {$t}) AS lck", $link);
		$row = $res ? @mysql_fetch_assoc($res) : false;
		$acquired = ($row && intval($row['lck'] ?? 0) === 1);
		return array('acquired' => $acquired, 'name' => $lock_name, 'link' => $link);
	}
}

if (!function_exists('mo_tkk2_release_num_lock')) {
	function mo_tkk2_release_num_lock($lock_info) {
		if (!is_array($lock_info) || empty($lock_info['acquired']) || empty($lock_info['name'])) {
			return false;
		}
		$link = (!empty($lock_info['link']) && ($lock_info['link'] instanceof mysqli))
			? $lock_info['link']
			: (function_exists('__mysql_ensure_link') ? __mysql_ensure_link() : null);
		if (!($link instanceof mysqli)) {
			return false;
		}
		$safe_lock = mysql_real_escape_string((string)$lock_info['name'], $link);
		return (bool)@mysql_query("SELECT RELEASE_LOCK('{$safe_lock}')", $link);
	}
}

if (!function_exists('mo_tkk2_next_idtabain')) {
	function mo_tkk2_next_idtabain($db, $year_name, $table = null) {
		$tbl = $table ?: (defined('TB_TKK2') ? TB_TKK2 : 'web_tkk2');
		$tbl = preg_replace('/[^A-Za-z0-9_]/', '', (string)$tbl);
		if ($tbl === '') $tbl = 'web_tkk2';
		$link = ($db && isset($db->connect_db) && ($db->connect_db instanceof mysqli))
			? $db->connect_db
			: (function_exists('__mysql_ensure_link') ? __mysql_ensure_link() : null);
		$yr_esc = $link ? mysql_real_escape_string((string)$year_name, $link) : addslashes((string)$year_name);
		$sql = "SELECT COALESCE(MAX(CAST(idtabain AS UNSIGNED)), 0) AS max_id FROM `{$tbl}` WHERE year='{$yr_esc}'";
		$res = $link ? @mysql_query($sql, $link) : @mysql_query($sql);
		$row = $res ? @mysql_fetch_assoc($res) : false;
		return intval($row['max_id'] ?? 0) + 1;
	}
}

if (!function_exists('mo_tkk2_issue_stamp_token')) {
	function mo_tkk2_issue_stamp_token($doc_id, $file_name, $idtabain, $year_name) {
		$now = time();
		if (!isset($_SESSION['mo_tkk2_stamp_tokens']) || !is_array($_SESSION['mo_tkk2_stamp_tokens'])) {
			$_SESSION['mo_tkk2_stamp_tokens'] = array();
		}
		foreach ($_SESSION['mo_tkk2_stamp_tokens'] as $tk => $tv) {
			if (!is_array($tv) || intval($tv['exp'] ?? 0) < $now) {
				unset($_SESSION['mo_tkk2_stamp_tokens'][$tk]);
			}
		}
		if (count($_SESSION['mo_tkk2_stamp_tokens']) >= 20) {
			$_SESSION['mo_tkk2_stamp_tokens'] = array_slice($_SESSION['mo_tkk2_stamp_tokens'], -19, 19, true);
		}
		if (function_exists('random_bytes')) {
			$token = bin2hex(random_bytes(16));
		} elseif (function_exists('openssl_random_pseudo_bytes')) {
			$token = bin2hex(openssl_random_pseudo_bytes(16));
		} else {
			$token = sha1(uniqid('', true) . mt_rand());
		}
		$_SESSION['mo_tkk2_stamp_tokens'][$token] = array(
			'doc_id'   => intval($doc_id),
			'file'     => basename((string)$file_name),
			'idtabain' => intval($idtabain),
			'year'     => (string)$year_name,
			'data_dir' => defined('DATA_DIR') ? (string)DATA_DIR : 'data',
			'db_name'  => defined('DB_NAME') ? (string)DB_NAME : '',
			'exp'      => $now + 300,
		);
		return $token;
	}
}
