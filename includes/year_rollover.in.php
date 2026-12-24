<?php
/**
 * Automatic Year Rollover & Future Year Database Preparation
 * - Clones structure + master tables + fiscal-year leave tables from latest active year
 *   into an empty pre-created future year DB (using separate connections for aaPanel multi-user DBs).
 * - Creates data25XX folders automatically.
 * - Switches latest_year automatically when server date reaches Jan 1 of a configured year.
 */

if (!function_exists('mo_rollover_wipe_tables')) {
	function mo_rollover_wipe_tables($wipe_leave = false) {
		$tables = array(
			'web_tkk1', 'web_tkk1file', 'web_tkk2', 'web_tkk3', 'web_tkk4', 'web_tkk5',
			'web_approval', 'web_tkk7', 'web_tkk8', 'web_tkk9', 'web_number', 'web_numbook',
			'web_tkk1_comment', 'web_tkk2_comment', 'web_tkk3_comment', 'web_tkk4_comment',
			'web_approval_comment', 'web_tkk7_comment', 'web_tkk8_comment', 'web_tkk9_comment',
			'web_publish', 'web_kamsang', 'web_calendar', 'web_calendars',
			'web_supper', 'web_supperfile', 'web_news', 'web_news_comment',
			'web_report', 'web_report_comment', 'web_reportfile', 'web_report_category',
			'web_car', 'web_car_comment', 'web_calendarcar', 'web_lab', 'web_lab_history',
			'web_sent', 'web_sang', 'web_years_category', 'web_tkk2_history',
			'web_tkk1_snapshot', 'web_tkk1_comment_snapshot', 'web_approval_snapshot',
			'web_approval_comment_snapshot', 'web_comment_snapshot', 'web_doc_snapshot',
			'web_approvalkru', 'web_approvalkru_comment', 'web_useronline', 'web_calendarswork',
		);
		if ($wipe_leave) {
			$tables = array_merge($tables, array('web_tkk6', 'web_tkk6_comment', 'web_tkknola', 'web_tkknola_comment'));
		}
		return $tables;
	}
}

if (!function_exists('mo_rollover_connect')) {
	function mo_rollover_connect($ycfg) {
		$y_db = trim((string)($ycfg['db'] ?? ''));
		if ($y_db === '' || !function_exists('mysqli_init')) {
			return array('ok' => false, 'error' => 'ไม่พบชื่อฐานข้อมูลหรือ mysqli');
		}
		$u = trim((string)($ycfg['db_user'] ?? ''));
		$p = ($u !== '') ? (string)($ycfg['db_pass'] ?? '') : (defined('DB_PASSWORD') ? DB_PASSWORD : '');
		if ($u === '') $u = defined('DB_USERNAME') ? DB_USERNAME : 'root';
		$h = defined('DB_HOST') ? DB_HOST : 'localhost';

		mysqli_report(MYSQLI_REPORT_OFF);
		$c = @mysqli_init();
		if (!$c) return array('ok' => false, 'error' => 'ไม่สามารถเริ่มต้น mysqli');
		@mysqli_options($c, MYSQLI_OPT_CONNECT_TIMEOUT, 3);
		if (!@mysqli_real_connect($c, $h, $u, $p, $y_db)) {
			return array('ok' => false, 'error' => mysqli_connect_error());
		}
		@mysqli_set_charset($c, 'utf8');
		@mysqli_query($c, "SET SESSION sql_mode=''");
		return array('ok' => true, 'conn' => $c);
	}
}

if (!function_exists('mo_year_db_table_count')) {
	function mo_year_db_table_count($ycfg) {
		$rc = mo_rollover_connect($ycfg);
		if (empty($rc['ok'])) return -1;
		$conn = $rc['conn'];
		$q = @mysqli_query($conn, "SHOW TABLES");
		$cnt = $q ? intval(@mysqli_num_rows($q)) : 0;
		@mysqli_close($conn);
		return $cnt;
	}
}

if (!function_exists('mo_year_db_is_initialized')) {
	/**
	 * Check whether a yearly DB has core operational tables (web_user & web_tkk2),
	 * rather than merely tbl_cnt > 0 (since web_holidays may be pre-populated early).
	 */
	function mo_year_db_is_initialized($ycfg) {
		$rc = mo_rollover_connect($ycfg);
		if (empty($rc['ok'])) return false;
		$conn = $rc['conn'];
		$q1 = @mysqli_query($conn, "SHOW TABLES LIKE 'web_user'");
		$q2 = @mysqli_query($conn, "SHOW TABLES LIKE 'web_tkk2'");
		$ok = ($q1 && @mysqli_num_rows($q1) > 0 && $q2 && @mysqli_num_rows($q2) > 0);
		@mysqli_close($conn);
		return $ok;
	}
}

if (!function_exists('mo_rollover_fiscal_start_date')) {
	/**
	 * Return the start date (YYYY-MM-DD) of the Thai fiscal year for a given BE year.
	 * Example: BE 2570 (CE 2027) -> '2026-10-01' (covers Q1 Oct-Dec 2569 + year-end rollover Dec 31 + all of 2570).
	 */
	function mo_rollover_fiscal_start_date($dst_yr) {
		$be = intval($dst_yr);
		if ($be < 2500) return '';
		$ce_prev = $be - 543 - 1;
		return sprintf('%04d-10-01', $ce_prev);
	}
}

if (!function_exists('mo_clone_year_database')) {
	/**
	 * Clone database schema + master data (and fiscal-year leave data) from $src_yr into $dst_yr.
	 */
	function mo_clone_year_database($src_yr, $dst_yr, $options = array()) {
		$years = !empty($GLOBALS['MO_YEARS']) && is_array($GLOBALS['MO_YEARS'])
			? $GLOBALS['MO_YEARS']
			: (mo_years_load_config()['years'] ?? array());

		$src_yr = (string)$src_yr;
		$dst_yr = (string)$dst_yr;
		if (!isset($years[$src_yr]) || !isset($years[$dst_yr])) {
			return array('ok' => false, 'error' => 'ไม่พบข้อมูลเชื่อมต่อปีต้นทางหรือปลายทาง');
		}
		if ($src_yr === $dst_yr) {
			return array('ok' => false, 'error' => 'ปีต้นทางและปลายทางต้องไม่ซ้ำกัน');
		}

		$src_res = mo_rollover_connect($years[$src_yr]);
		if (empty($src_res['ok'])) {
			return array('ok' => false, 'error' => 'เชื่อมต่อปีต้นทาง (' . $src_yr . ') ไม่สำเร็จ: ' . $src_res['error']);
		}
		$dst_res = mo_rollover_connect($years[$dst_yr]);
		if (empty($dst_res['ok'])) {
			@mysqli_close($src_res['conn']);
			return array('ok' => false, 'error' => 'เชื่อมต่อปีปลายทาง (' . $dst_yr . ') ไม่สำเร็จ: ' . $dst_res['error']);
		}

		$src = $src_res['conn'];
		$dst = $dst_res['conn'];
		@set_time_limit(300);

		$existing_dst = array();
		$qt_dst = @mysqli_query($dst, "SHOW TABLES");
		while ($qt_dst && ($r = @mysqli_fetch_row($qt_dst))) {
			$existing_dst[(string)$r[0]] = true;
		}
		if (!empty($existing_dst) && empty($options['allow_non_empty'])) {
			@mysqli_close($src);
			@mysqli_close($dst);
			return array('ok' => false, 'error' => 'ฐานข้อมูลปลายทาง (' . $years[$dst_yr]['db'] . ') มีตารางอยู่แล้ว ' . count($existing_dst) . ' ตาราง');
		}

		$wipe_set = array_flip(mo_rollover_wipe_tables(!empty($options['wipe_leave'])));
		$base_tables = array();
		$qt_src = @mysqli_query($src, "SHOW FULL TABLES");
		while ($qt_src && ($r = @mysqli_fetch_row($qt_src))) {
			$tname = (string)($r[0] ?? '');
			$ttype = strtoupper((string)($r[1] ?? 'BASE TABLE'));
			if ($tname !== '' && $ttype === 'BASE TABLE') {
				$base_tables[] = $tname;
			}
		}

		if (empty($base_tables)) {
			@mysqli_close($src);
			@mysqli_close($dst);
			return array('ok' => false, 'error' => 'ไม่พบตารางในฐานข้อมูลปีต้นทาง (' . $src_yr . ')');
		}

		@mysqli_query($dst, "SET FOREIGN_KEY_CHECKS=0");
		@mysqli_query($dst, "SET UNIQUE_CHECKS=0");

		$created_tables = 0;
		$copied_rows_total = 0;
		$errors = array();

		foreach ($base_tables as $tbl) {
			if (!empty($existing_dst[$tbl])) {
				continue;
			}
			$qc = @mysqli_query($src, "SHOW CREATE TABLE `{$tbl}`");
			$rc = $qc ? @mysqli_fetch_row($qc) : false;
			$create_sql = ($rc && !empty($rc[1])) ? (string)$rc[1] : '';
			if ($create_sql === '') {
				$errors[] = "อ่านโครงสร้างตาราง {$tbl} ไม่สำเร็จ";
				continue;
			}

			$is_wipe = isset($wipe_set[$tbl]);
			if ($is_wipe) {
				$create_sql = preg_replace('/\s+AUTO_INCREMENT=\d+/i', '', $create_sql);
			}
			$create_sql = preg_replace('/^CREATE TABLE\s+/i', 'CREATE TABLE IF NOT EXISTS ', $create_sql, 1);

			if (!@mysqli_query($dst, $create_sql)) {
				$errors[] = "สร้างตาราง {$tbl} ไม่สำเร็จ: " . mysqli_error($dst);
				continue;
			}
			$created_tables++;

			if (!$is_wipe) {
				$q_cols = @mysqli_query($src, "SHOW COLUMNS FROM `{$tbl}`");
				$cols = array();
				while ($q_cols && ($cr = @mysqli_fetch_assoc($q_cols))) {
					$cols[] = '`' . str_replace('`', '``', (string)$cr['Field']) . '`';
				}
				if (empty($cols)) continue;
				$col_sql = implode(',', $cols);

				$sel_where = '';
				if ($tbl === 'web_holidays') {
					$fstart = mo_rollover_fiscal_start_date($dst_yr);
					if ($fstart !== '') {
						$sel_where = " WHERE `holiday_date` >= '" . mysqli_real_escape_string($src, $fstart) . "'";
					}
				}
				$q_rows = @mysqli_query($src, "SELECT * FROM `{$tbl}`{$sel_where}", MYSQLI_USE_RESULT);
				if ($q_rows) {
					$batch = array();
					$batch_count = 0;
					while ($row = @mysqli_fetch_assoc($q_rows)) {
						$vals = array();
						foreach ($row as $k => $v) {
							if ($tbl === 'web_user' && $k === 'pageview') {
								$v = '0';
							}
							if ($v === null) {
								$vals[] = 'NULL';
							} else {
								$vals[] = "'" . mysqli_real_escape_string($dst, (string)$v) . "'";
							}
						}
						$batch[] = '(' . implode(',', $vals) . ')';
						$batch_count++;
						if ($batch_count >= 200) {
							$ins_sql = "INSERT IGNORE INTO `{$tbl}` ({$col_sql}) VALUES " . implode(',', $batch);
							if (!@mysqli_query($dst, $ins_sql)) {
								$errors[] = "คัดลอกข้อมูลตาราง {$tbl} ผิดพลาด: " . mysqli_error($dst);
							} else {
								$copied_rows_total += $batch_count;
							}
							$batch = array();
							$batch_count = 0;
						}
					}
					if (!empty($batch)) {
						$ins_sql = "INSERT IGNORE INTO `{$tbl}` ({$col_sql}) VALUES " . implode(',', $batch);
						if (!@mysqli_query($dst, $ins_sql)) {
							$errors[] = "คัดลอกข้อมูลตาราง {$tbl} ผิดพลาด: " . mysqli_error($dst);
						} else {
							$copied_rows_total += $batch_count;
						}
					}
					@mysqli_free_result($q_rows);
				}
			}
		}

		// เพิ่มปีใหม่ลงในตาราง web_years_category
		$esc_dst_yr = mysqli_real_escape_string($dst, $dst_yr);
		$q_yc = @mysqli_query($dst, "SHOW TABLES LIKE 'web_years_category'");
		if ($q_yc && @mysqli_num_rows($q_yc) > 0) {
			$q_exist_yc = @mysqli_query($dst, "SELECT id FROM `web_years_category` WHERE name='{$esc_dst_yr}' LIMIT 1");
			if (!$q_exist_yc || @mysqli_num_rows($q_exist_yc) === 0) {
				@mysqli_query($dst, "INSERT INTO `web_years_category` (`name`, `level`) VALUES ('{$esc_dst_yr}', '1')");
			}
		}

		@mysqli_query($dst, "SET UNIQUE_CHECKS=1");
		@mysqli_query($dst, "SET FOREIGN_KEY_CHECKS=1");

		// สร้างโฟลเดอร์ไฟล์แนบรายปีและโฟลเดอร์ย่อยทั้งหมด
		$dst_dir = trim((string)($years[$dst_yr]['data_dir'] ?? ('data' . $dst_yr)));
		if ($dst_dir !== '' && function_exists('mo_years_create_data_dir')) {
			mo_years_create_data_dir($dst_dir);
		}

		// อัปเกรดโครงสร้างเพิ่มเติม (additive-only) ให้พร้อมสำหรับระบบใหม่
		$upgrader_file = dirname(__FILE__) . '/schema_upgrader.in.php';
		if (is_file($upgrader_file)) {
			require_once $upgrader_file;
			if (function_exists('mo_schema_upgrade_apply')) {
				@mo_schema_upgrade_apply($dst, (string)$years[$dst_yr]['db']);
			}
		}

		@mysqli_close($src);
		@mysqli_close($dst);

		if (function_exists('mo_rollover_sync_holidays')) {
			@mo_rollover_sync_holidays($years[$src_yr], $years[$dst_yr], false, mo_rollover_fiscal_start_date($dst_yr));
		}

		if (!empty($errors)) {
			return array(
				'ok'     => ($created_tables > 0),
				'tables' => $created_tables,
				'rows'   => $copied_rows_total,
				'error'  => implode(' | ', array_slice($errors, 0, 5)),
			);
		}

		return array(
			'ok'     => true,
			'tables' => $created_tables,
			'rows'   => $copied_rows_total,
			'error'  => '',
		);
	}
}

if (!function_exists('mo_rollover_sync_holidays')) {
	/**
	 * Sync web_holidays rows from $src_ycfg into $dst_ycfg.
	 * When $overwrite is false (default), preserves holidays already edited directly in $dst_ycfg.
	 * When $min_date (YYYY-MM-DD) is provided, only copies holidays on or after $min_date (e.g. fiscal year start).
	 */
	function mo_rollover_sync_holidays($src_ycfg, $dst_ycfg, $overwrite = false, $min_date = '') {
		$src_res = mo_rollover_connect($src_ycfg);
		if (empty($src_res['ok'])) return 0;
		$dst_res = mo_rollover_connect($dst_ycfg);
		if (empty($dst_res['ok'])) {
			@mysqli_close($src_res['conn']);
			return 0;
		}
		$src = $src_res['conn'];
		$dst = $dst_res['conn'];
		$synced = 0;

		$qs = @mysqli_query($src, "SHOW TABLES LIKE 'web_holidays'");
		$qd = @mysqli_query($dst, "SHOW TABLES LIKE 'web_holidays'");
		if ($qs && @mysqli_num_rows($qs) > 0 && $qd && @mysqli_num_rows($qd) > 0) {
			$where_sql = '';
			$min_date = trim((string)$min_date);
			if ($min_date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $min_date)) {
				$where_sql = " WHERE `holiday_date` >= '" . mysqli_real_escape_string($src, $min_date) . "'";
			}
			$qr = @mysqli_query($src, "SELECT holiday_date, title, yearla, created_by, created_at FROM `web_holidays`{$where_sql} ORDER BY holiday_date ASC");
			while ($qr && ($row = @mysqli_fetch_assoc($qr))) {
				$hd = trim((string)($row['holiday_date'] ?? ''));
				if ($hd === '') continue;
				$hd_e = mysqli_real_escape_string($dst, $hd);
				$tt_e = mysqli_real_escape_string($dst, (string)($row['title'] ?? ''));
				$yl_e = mysqli_real_escape_string($dst, (string)($row['yearla'] ?? ''));
				$cb_i = intval($row['created_by'] ?? 0);
				$ca_i = intval($row['created_at'] ?? 0);
				if ($overwrite) {
					$sql = "INSERT INTO `web_holidays` (`holiday_date`, `title`, `yearla`, `created_by`, `created_at`) "
						. "VALUES ('{$hd_e}', '{$tt_e}', '{$yl_e}', '{$cb_i}', '{$ca_i}') "
						. "ON DUPLICATE KEY UPDATE `title`=VALUES(`title`), `yearla`=VALUES(`yearla`)";
				} else {
					$sql = "INSERT IGNORE INTO `web_holidays` (`holiday_date`, `title`, `yearla`, `created_by`, `created_at`) "
						. "VALUES ('{$hd_e}', '{$tt_e}', '{$yl_e}', '{$cb_i}', '{$ca_i}')";
				}
				if (@mysqli_query($dst, $sql)) {
					$synced++;
				}
			}
		}

		@mysqli_close($src);
		@mysqli_close($dst);
		return $synced;
	}
}

if (!function_exists('mo_rollover_sync_master_and_leave')) {
	/**
	 * Refresh master tables (users, schools, workgroups, categories) and fiscal-year leave tables
	 * from $src_yr into an already-prepared $dst_yr DB at rollover time, without touching
	 * any document/saraban tables in $dst_yr and preserving pre-entered $dst_yr holidays.
	 */
	function mo_rollover_sync_master_and_leave($src_yr, $dst_yr) {
		$years = !empty($GLOBALS['MO_YEARS']) && is_array($GLOBALS['MO_YEARS'])
			? $GLOBALS['MO_YEARS']
			: (mo_years_load_config()['years'] ?? array());

		$src_yr = (string)$src_yr;
		$dst_yr = (string)$dst_yr;
		if (!isset($years[$src_yr]) || !isset($years[$dst_yr]) || $src_yr === $dst_yr) {
			return array('ok' => false, 'tables' => 0, 'rows' => 0);
		}

		$src_res = mo_rollover_connect($years[$src_yr]);
		if (empty($src_res['ok'])) return array('ok' => false, 'tables' => 0, 'rows' => 0);
		$dst_res = mo_rollover_connect($years[$dst_yr]);
		if (empty($dst_res['ok'])) {
			@mysqli_close($src_res['conn']);
			return array('ok' => false, 'tables' => 0, 'rows' => 0);
		}

		$src = $src_res['conn'];
		$dst = $dst_res['conn'];
		@set_time_limit(300);

		$wipe_set = array_flip(mo_rollover_wipe_tables(false));
		$dst_tables = array();
		$qd = @mysqli_query($dst, "SHOW TABLES");
		while ($qd && ($r = @mysqli_fetch_row($qd))) {
			$dst_tables[(string)$r[0]] = true;
		}

		$src_tables = array();
		$qs = @mysqli_query($src, "SHOW FULL TABLES");
		while ($qs && ($r = @mysqli_fetch_row($qs))) {
			$tname = (string)($r[0] ?? '');
			$ttype = strtoupper((string)($r[1] ?? 'BASE TABLE'));
			if ($tname !== '' && $ttype === 'BASE TABLE') {
				$src_tables[] = $tname;
			}
		}

		@mysqli_query($dst, "SET FOREIGN_KEY_CHECKS=0");
		@mysqli_query($dst, "SET UNIQUE_CHECKS=0");

		$synced_tables = 0;
		$synced_rows = 0;

		foreach ($src_tables as $tbl) {
			if (isset($wipe_set[$tbl])) continue;
			if ($tbl === 'web_holidays' || $tbl === 'web_years_category') continue;

			if (empty($dst_tables[$tbl])) {
				$qc = @mysqli_query($src, "SHOW CREATE TABLE `{$tbl}`");
				$rc = $qc ? @mysqli_fetch_row($qc) : false;
				$create_sql = ($rc && !empty($rc[1])) ? (string)$rc[1] : '';
				if ($create_sql === '') continue;
				$create_sql = preg_replace('/^CREATE TABLE\s+/i', 'CREATE TABLE IF NOT EXISTS ', $create_sql, 1);
				if (!@mysqli_query($dst, $create_sql)) continue;
				$dst_tables[$tbl] = true;
			}

			$src_cols = array();
			$qsc = @mysqli_query($src, "SHOW COLUMNS FROM `{$tbl}`");
			while ($qsc && ($cr = @mysqli_fetch_assoc($qsc))) {
				$src_cols[] = (string)$cr['Field'];
			}
			$dst_cols_map = array();
			$qdc = @mysqli_query($dst, "SHOW COLUMNS FROM `{$tbl}`");
			while ($qdc && ($cr = @mysqli_fetch_assoc($qdc))) {
				$dst_cols_map[(string)$cr['Field']] = true;
			}
			$common_cols = array();
			foreach ($src_cols as $c) {
				if (isset($dst_cols_map[$c])) $common_cols[] = $c;
			}
			if (empty($common_cols)) continue;

			$col_sql_parts = array();
			foreach ($common_cols as $c) {
				$col_sql_parts[] = '`' . str_replace('`', '``', $c) . '`';
			}
			$col_sql = implode(',', $col_sql_parts);

			$q_rows = @mysqli_query($src, "SELECT {$col_sql} FROM `{$tbl}`", MYSQLI_USE_RESULT);
			if (!$q_rows) continue;

			$batch = array();
			$batch_count = 0;
			$tbl_rows = 0;
			while ($row = @mysqli_fetch_assoc($q_rows)) {
				$vals = array();
				foreach ($common_cols as $c) {
					$v = array_key_exists($c, $row) ? $row[$c] : null;
					if ($tbl === 'web_user' && $c === 'pageview') {
						$v = '0';
					}
					if ($v === null) {
						$vals[] = 'NULL';
					} else {
						$vals[] = "'" . mysqli_real_escape_string($dst, (string)$v) . "'";
					}
				}
				$batch[] = '(' . implode(',', $vals) . ')';
				$batch_count++;
				if ($batch_count >= 200) {
					if (@mysqli_query($dst, "REPLACE INTO `{$tbl}` ({$col_sql}) VALUES " . implode(',', $batch))) {
						$tbl_rows += $batch_count;
					}
					$batch = array();
					$batch_count = 0;
				}
			}
			if (!empty($batch)) {
				if (@mysqli_query($dst, "REPLACE INTO `{$tbl}` ({$col_sql}) VALUES " . implode(',', $batch))) {
					$tbl_rows += $batch_count;
				}
			}
			@mysqli_free_result($q_rows);
			$synced_tables++;
			$synced_rows += $tbl_rows;
		}

		@mysqli_query($dst, "SET UNIQUE_CHECKS=1");
		@mysqli_query($dst, "SET FOREIGN_KEY_CHECKS=1");
		@mysqli_close($src);
		@mysqli_close($dst);

		// เติมวันหยุดตั้งแต่ต้นปีงบประมาณเป็นต้นไปจากปีเก่าโดยไม่ทับวันหยุดที่กำหนดไว้ใน DB ปีใหม่
		mo_rollover_sync_holidays($years[$src_yr], $years[$dst_yr], false, mo_rollover_fiscal_start_date($dst_yr));

		return array('ok' => true, 'tables' => $synced_tables, 'rows' => $synced_rows);
	}
}

if (!function_exists('mo_rollover_target_be_year')) {
	/**
	 * Determine whether auto-rollover is due now and return the target BE year string (e.g. '2570'), or ''.
	 * Triggers when:
	 *  1) Current Bangkok calendar BE year > $cur_latest (Jan 1 00:00+ of new year), OR
	 *  2) Late December of $cur_latest after the last working day's closing time, so the next effective
	 *     working receive date (mo_time_effective_receive_timestamp) already falls in the next BE year.
	 */
	function mo_rollover_target_be_year($cur_latest, $years = null, $now_ts = null) {
		$years = is_array($years) ? $years : (!empty($GLOBALS['MO_YEARS']) && is_array($GLOBALS['MO_YEARS']) ? $GLOBALS['MO_YEARS'] : array());
		$cur_latest_i = intval($cur_latest);
		if ($cur_latest_i <= 0 || empty($years)) {
			return '';
		}

		$tz_prev = @date_default_timezone_get();
		if ($tz_prev !== 'Asia/Bangkok') {
			@date_default_timezone_set('Asia/Bangkok');
		}
		try {
			$ts = ($now_ts === null) ? time() : intval($now_ts);
			if ($ts <= 0) $ts = time();

			$cur_be_i = (int)date('Y', $ts) + 543;
			$cur_be   = (string)$cur_be_i;

			// Case 1: Calendar date has already entered the new BE year
			if ($cur_be_i > $cur_latest_i) {
				return isset($years[$cur_be]) ? $cur_be : '';
			}

			// Case 2: Late December — check if effective next working receive date is already in next BE year
			if ($cur_be_i === $cur_latest_i) {
				$mon = (int)date('n', $ts);
				$day = (int)date('j', $ts);
				$next_be = (string)($cur_be_i + 1);
				if ($mon === 12 && $day >= 20 && isset($years[$next_be]) && isset($years[(string)$cur_latest_i])) {
					$time_cfg_file = dirname(__FILE__) . '/time_config.in.php';
					if (is_file($time_cfg_file)) {
						require_once $time_cfg_file;
					}
					if (function_exists('mo_time_effective_receive_timestamp')) {
						$hmap = array();
						$rc = mo_rollover_connect($years[(string)$cur_latest_i]);
						if (!empty($rc['ok'])) {
							$conn = $rc['conn'];
							$qt = @mysqli_query($conn, "SHOW TABLES LIKE 'web_holidays'");
							if ($qt && @mysqli_num_rows($qt) > 0) {
								$d_start = date('Y-m-d', $ts);
								$d_end   = date('Y-m-d', strtotime('+20 days', $ts));
								$qr = @mysqli_query($conn, "SELECT holiday_date, title FROM `web_holidays` WHERE holiday_date >= '{$d_start}' AND holiday_date <= '{$d_end}'");
								while ($qr && ($hr = @mysqli_fetch_assoc($qr))) {
									$hd = (string)($hr['holiday_date'] ?? '');
									if ($hd !== '') $hmap[$hd] = (string)($hr['title'] ?? '');
								}
							}
							@mysqli_close($conn);
						}
						$eff_ts   = mo_time_effective_receive_timestamp($ts, $hmap);
						$eff_be_i = (int)date('Y', $eff_ts) + 543;
						$eff_be   = (string)$eff_be_i;
						if ($eff_be_i > $cur_latest_i && isset($years[$eff_be])) {
							return $eff_be;
						}
					}
				}
			}
			return '';
		} finally {
			if ($tz_prev && $tz_prev !== 'Asia/Bangkok') {
				@date_default_timezone_set($tz_prev);
			}
		}
	}
}

if (!function_exists('mo_auto_rollover_if_due')) {
	/**
	 * Automatically initializes & activates the new Buddhist year when:
	 * - server date reaches Jan 1 of a configured year, OR
	 * - after the closing time of the last working day of the year so the next effective receive date is in the new year.
	 */
	function mo_auto_rollover_if_due($cur_latest_override = null) {
		if (empty($GLOBALS['MO_AUTO_ROLLOVER'])) return null;
		if (empty($GLOBALS['MO_YEARS']) || !is_array($GLOBALS['MO_YEARS'])) return null;

		$cur_latest = ($cur_latest_override !== null && $cur_latest_override !== '')
			? (string)$cur_latest_override
			: (defined('MO_LATEST_YEAR') ? (string)MO_LATEST_YEAR : '');
		if ($cur_latest === '') {
			return null;
		}

		$target_be = mo_rollover_target_be_year($cur_latest, $GLOBALS['MO_YEARS']);
		if ($target_be === '' || !isset($GLOBALS['MO_YEARS'][$target_be])) {
			return null;
		}

		$lock_path = dirname(__FILE__) . '/.rollover_' . $target_be . '.lock';
		$fp = @fopen($lock_path, 'c');
		if (!$fp) return null;

		$new_latest = null;
		if (@flock($fp, LOCK_EX)) {
			// Double-check inside lock in case another concurrent request already finished
			$fresh = mo_years_load_config();
			$fresh_years = $fresh['years'] ?? array();
			$fresh_latest = (string)($fresh['latest_year'] ?? '');

			if ($fresh_latest !== '' && intval($target_be) <= intval($fresh_latest)) {
				$GLOBALS['MO_YEARS'] = $fresh_years;
				$new_latest = $fresh_latest;
			} elseif (isset($fresh_years[$target_be])) {
				$GLOBALS['MO_YEARS'] = $fresh_years;
				$recheck_target = mo_rollover_target_be_year($fresh_latest, $fresh_years);
				if ($recheck_target !== $target_be) {
					@flock($fp, LOCK_UN);
					@fclose($fp);
					return null;
				}
				$tbl_cnt = mo_year_db_table_count($fresh_years[$target_be]);
				$is_init = ($tbl_cnt > 0) && mo_year_db_is_initialized($fresh_years[$target_be]);

				$ready = false;
				if ($tbl_cnt >= 0 && !$is_init) {
					$clone_res = mo_clone_year_database($fresh_latest, $target_be, array(
						'wipe_leave'      => false,
						'allow_non_empty' => ($tbl_cnt > 0),
					));
					if (!empty($clone_res['ok'])) {
						$ready = true;
					} else {
						error_log('[mo_auto_rollover] Clone failed for year ' . $target_be . ': ' . ($clone_res['error'] ?? 'unknown'));
					}
				} elseif ($is_init) {
					// แอดมินอาจกดเตรียมโครงสร้างล่วงหน้าไว้แล้ว -> ตรวจความพร้อม data_dir, web_years_category และซิงค์วันหยุดล่าสุด
					$dst_dir = trim((string)($fresh_years[$target_be]['data_dir'] ?? ('data' . $target_be)));
					if ($dst_dir !== '' && function_exists('mo_years_create_data_dir')) {
						mo_years_create_data_dir($dst_dir);
					}
					$rc_d = mo_rollover_connect($fresh_years[$target_be]);
					if (!empty($rc_d['ok'])) {
						$esc_y = mysqli_real_escape_string($rc_d['conn'], $target_be);
						$q_yc = @mysqli_query($rc_d['conn'], "SHOW TABLES LIKE 'web_years_category'");
						if ($q_yc && @mysqli_num_rows($q_yc) > 0) {
							$q_ex = @mysqli_query($rc_d['conn'], "SELECT id FROM `web_years_category` WHERE name='{$esc_y}' LIMIT 1");
							if (!$q_ex || @mysqli_num_rows($q_ex) === 0) {
								@mysqli_query($rc_d['conn'], "INSERT INTO `web_years_category` (`name`, `level`) VALUES ('{$esc_y}', '1')");
							}
						}
						@mysqli_close($rc_d['conn']);
					}
					if (isset($fresh_years[$fresh_latest])) {
						// ซิงค์ข้อมูลตั้งต้น (บุคลากร/โรงเรียน/หมวดหมู่) + วันลาปีงบประมาณ + วันหยุดล่าสุดก่อนสลับขึ้นปีใหม่
						mo_rollover_sync_master_and_leave($fresh_latest, $target_be);
					}
					$ready = true;
				}

				if ($ready) {
					$fresh_years[$target_be]['readonly'] = false;
					$fresh_years[$target_be]['show_pending'] = true;
					if (isset($fresh_years[$fresh_latest])) {
						$fresh_years[$fresh_latest]['show_pending'] = true;
					}
					if (mo_years_save_config($fresh_years, $target_be, true)) {
						$GLOBALS['MO_YEARS'] = $fresh_years;
						$new_latest = $target_be;
						if (function_exists('mo_sec_audit_log')) {
							$cur_cal_be = function_exists('mo_current_be_year') ? mo_current_be_year() : (string)((int)date('Y') + 543);
							$reason_txt = (intval($target_be) > intval($cur_cal_be))
								? ' (พ้นเวลาทำการวันสุดท้ายของปี — วันลงรับถัดไปเข้าสู่ปีใหม่แล้ว)'
								: '';
							@mo_sec_audit_log('auto_rollover_year', 'system', "สลับปีอัตโนมัติจาก พ.ศ. {$fresh_latest} → พ.ศ. {$target_be}{$reason_txt}", 'system');
						}
					}
				}
			}
			@flock($fp, LOCK_UN);
		}
		@fclose($fp);
		return $new_latest;
	}
}
