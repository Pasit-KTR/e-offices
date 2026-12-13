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
		$res = @mysql_query("SELECT tkk2_id, actor_id, actor_name, created_at, send_date FROM `web_tkk2_history` WHERE tkk2_id IN ({$in}) AND step_type='receive' ORDER BY history_id ASC");
		while ($res && ($row = @mysql_fetch_assoc($res))) {
			$tid = intval($row['tkk2_id']);
			$map[$tid] = array(
				'actor_id'   => intval($row['actor_id']),
				'actor_name' => (string)($row['actor_name'] ?? ''),
				'created_at' => intval($row['created_at'] ?: $row['send_date']),
			);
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

if (!function_exists('mo_tkk2_upload_file')) {
	function mo_tkk2_upload_file($field_name, $subdir = 'tkk2', $pdf_only = false) {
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
			echo "<script language='javascript'>alert('" . $msg . "');history.back();</script>";
			exit();
		}
		if ($err !== UPLOAD_ERR_OK || empty($_FILES[$field_name]['tmp_name']) || !is_uploaded_file($_FILES[$field_name]['tmp_name'])) {
			$msg = 'ไม่สามารถแนบไฟล์ ' . $safe_fn . ' ได้ (รหัสข้อผิดพลาด: ' . $err . ') กรุณาลองใหม่อีกครั้ง';
			echo "<script language='javascript'>alert('" . $msg . "');history.back();</script>";
			exit();
		}
		if (intval($_FILES[$field_name]['size'] ?? 0) <= 0) {
			$msg = 'ไม่สามารถแนบไฟล์ ' . $safe_fn . ' ได้ เนื่องจากไฟล์มีขนาด 0 ไบต์ (ไฟล์ว่างหรือเสียหาย)';
			echo "<script language='javascript'>alert('" . $msg . "');history.back();</script>";
			exit();
		}
		$ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
		$allowed = $pdf_only
			? array('pdf')
			: array('pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'zip', 'rar', 'jpg', 'jpeg', 'png', 'gif');
		if (!in_array($ext, $allowed, true)) {
			$msg = $pdf_only
				? ('ไม่สามารถแนบไฟล์ ' . $safe_fn . ' ได้: หนังสือนำรองรับเฉพาะไฟล์ .pdf เท่านั้น')
				: ('ไม่สามารถแนบไฟล์ ' . $safe_fn . ' ได้: นามสกุล .' . $ext . ' ไม่ได้รับอนุญาต (รองรับ .pdf .doc .docx .xls .xlsx .ppt .pptx .zip .rar .jpg .png .gif)');
			echo "<script language='javascript'>alert('" . $msg . "');history.back();</script>";
			exit();
		}
		$gen_file_name = '';
		require 'includes/gen_file_name.php';
		$new_name = $gen_file_name . '.' . $ext;
		$dest_dir = rtrim((string)DATA_DIR, '/\\') . '/' . trim((string)$subdir, '/\\');
		if (!is_dir($dest_dir)) @mkdir($dest_dir, 0755, true);
		if (@copy($_FILES[$field_name]['tmp_name'], $dest_dir . '/' . $new_name)) {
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
