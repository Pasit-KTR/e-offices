<?php
/**
 * Shared helpers for modules/lab (web_lab_history auto-migration & routing timeline)
 */

if (!function_exists('mo_lab_ensure_history_schema')) {
	function mo_lab_ensure_history_schema() {
		static $checked = false;
		if ($checked) return;
		$checked = true;

		$tblCheck = @mysql_query("SHOW TABLES LIKE 'web_lab_history'");
		$exists = ($tblCheck && @mysql_num_rows($tblCheck) > 0);
		if (!$exists) {
			@mysql_query(
				"CREATE TABLE IF NOT EXISTS `web_lab_history` ("
				. "`history_id` INT NOT NULL AUTO_INCREMENT,"
				. "`lab_id` INT NOT NULL,"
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
				. "KEY `idx_lab` (`lab_id`)"
				. ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
			);
		}
	}
}

if (!function_exists('mo_lab_log_history')) {
	function mo_lab_log_history($lab_id, $step_type, $actor_id, $actor_name, $from_label, $to_label, $note = '', $sender_id = '', $receiver_id = '') {
		$lid = intval($lab_id);
		if ($lid <= 0) return false;
		mo_lab_ensure_history_schema();

		$now = time();
		$aid = intval($actor_id);
		$sid = ($sender_id !== '') ? (string)$sender_id : (string)$aid;
		$rid = (string)$receiver_id;
		if (strlen($rid) > 50) $rid = substr($rid, 0, 50);
		if (strlen($sid) > 50) $sid = substr($sid, 0, 50);

		$sql = "INSERT INTO `web_lab_history` "
			. "(`lab_id`, `sender_id`, `receiver_id`, `send_date`, `step_type`, `actor_id`, `actor_name`, `from_label`, `to_label`, `note`, `created_at`) VALUES ("
			. "'{$lid}', "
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

if (!function_exists('mo_lab_get_received_map')) {
	/**
	 * Batch-fetch latest 'ACK' history record for given lab IDs (cleared on FORWARD/RETURN).
	 * @param array<int> $ids
	 * @return array<int, array{actor_id:int, actor_name:string, created_at:int}>
	 */
	function mo_lab_get_received_map($ids) {
		$map = array();
		$clean = array();
		foreach ((array)$ids as $id) {
			$i = intval($id);
			if ($i > 0) $clean[$i] = $i;
		}
		if (empty($clean)) return $map;
		mo_lab_ensure_history_schema();
		$in = implode(',', $clean);
		$res = @mysql_query("SELECT lab_id, step_type, actor_id, actor_name, created_at, send_date FROM `web_lab_history` WHERE lab_id IN ({$in}) AND step_type IN ('ACK', 'FORWARD', 'RETURN', 'RECEIVE') ORDER BY history_id ASC");
		while ($res && ($row = @mysql_fetch_assoc($res))) {
			$lid = intval($row['lab_id']);
			$st = strtoupper(trim((string)($row['step_type'] ?? '')));
			if ($st === 'ACK') {
				$map[$lid] = array(
					'actor_id'   => intval($row['actor_id']),
					'actor_name' => (string)($row['actor_name'] ?? ''),
					'created_at' => intval($row['created_at'] ?: $row['send_date']),
				);
			} elseif ($st === 'FORWARD' || $st === 'RETURN') {
				unset($map[$lid]);
			}
		}
		return $map;
	}
}

if (!function_exists('mo_lab_format_posted_label')) {
	function mo_lab_format_posted_label($posted) {
		$val = trim((string)$posted);
		if ($val === '' || $val === '0') return '-';
		if ($val === 'B1') return 'สารบรรณกลาง';
		if (strpos($val, 'WG:') === 0) {
			$wg_id = intval(substr($val, 3));
			if ($wg_id > 0 && defined('TB_WORKING_CAT')) {
				$r = @mysql_query("SELECT category_name FROM `" . TB_WORKING_CAT . "` WHERE id='{$wg_id}' LIMIT 1");
				$row = $r ? @mysql_fetch_assoc($r) : false;
				if (!empty($row['category_name'])) return trim((string)$row['category_name']);
			}
			return 'กลุ่มงาน #' . $wg_id;
		}
		if (ctype_digit($val)) {
			$uid = intval($val);
			$tbUser = defined('TB_user') ? TB_user : 'web_user';
			$r = @mysql_query("SELECT category_name FROM `{$tbUser}` WHERE id='{$uid}' LIMIT 1");
			$row = $r ? @mysql_fetch_assoc($r) : false;
			if (!empty($row['category_name'])) return trim((string)$row['category_name']);
			return 'ผู้ใช้ #' . $uid;
		}
		return $val;
	}
}
