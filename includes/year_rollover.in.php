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

				$q_rows = @mysqli_query($src, "SELECT * FROM `{$tbl}`", MYSQLI_USE_RESULT);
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

if (!function_exists('mo_auto_rollover_if_due')) {
	/**
	 * Automatically initializes & activates the new Buddhist year on Jan 1
	 * when auto_rollover is enabled and a pre-configured DB exists for the current year.
	 */
	function mo_auto_rollover_if_due() {
		if (empty($GLOBALS['MO_AUTO_ROLLOVER'])) return null;
		if (empty($GLOBALS['MO_YEARS']) || !is_array($GLOBALS['MO_YEARS'])) return null;

		$cur_be = function_exists('mo_current_be_year') ? mo_current_be_year() : (string)((int)date('Y') + 543);
		$cur_latest = defined('MO_LATEST_YEAR') ? (string)MO_LATEST_YEAR : '';
		if ($cur_latest === '' || intval($cur_be) <= intval($cur_latest)) {
			return null;
		}
		if (!isset($GLOBALS['MO_YEARS'][$cur_be])) {
			return null;
		}

		$lock_path = dirname(__FILE__) . '/.rollover_' . $cur_be . '.lock';
		$fp = @fopen($lock_path, 'c');
		if (!$fp) return null;

		$new_latest = null;
		if (@flock($fp, LOCK_EX)) {
			// Double-check inside lock in case another concurrent request already finished
			$fresh = mo_years_load_config();
			$fresh_years = $fresh['years'] ?? array();
			$fresh_latest = (string)($fresh['latest_year'] ?? '');

			if ($fresh_latest !== '' && intval($cur_be) <= intval($fresh_latest)) {
				$GLOBALS['MO_YEARS'] = $fresh_years;
				$new_latest = $fresh_latest;
			} elseif (isset($fresh_years[$cur_be])) {
				$GLOBALS['MO_YEARS'] = $fresh_years;
				$tbl_cnt = mo_year_db_table_count($fresh_years[$cur_be]);

				$ready = false;
				if ($tbl_cnt === 0) {
					$clone_res = mo_clone_year_database($fresh_latest, $cur_be, array('wipe_leave' => false));
					if (!empty($clone_res['ok'])) {
						$ready = true;
					} else {
						error_log('[mo_auto_rollover] Clone failed for year ' . $cur_be . ': ' . ($clone_res['error'] ?? 'unknown'));
					}
				} elseif ($tbl_cnt > 0) {
					// แอดมินอาจกดเตรียมโครงสร้างล่วงหน้าไว้แล้ว -> ตรวจความพร้อม data_dir และ web_years_category
					$dst_dir = trim((string)($fresh_years[$cur_be]['data_dir'] ?? ('data' . $cur_be)));
					if ($dst_dir !== '' && function_exists('mo_years_create_data_dir')) {
						mo_years_create_data_dir($dst_dir);
					}
					$rc_d = mo_rollover_connect($fresh_years[$cur_be]);
					if (!empty($rc_d['ok'])) {
						$esc_y = mysqli_real_escape_string($rc_d['conn'], $cur_be);
						$q_yc = @mysqli_query($rc_d['conn'], "SHOW TABLES LIKE 'web_years_category'");
						if ($q_yc && @mysqli_num_rows($q_yc) > 0) {
							$q_ex = @mysqli_query($rc_d['conn'], "SELECT id FROM `web_years_category` WHERE name='{$esc_y}' LIMIT 1");
							if (!$q_ex || @mysqli_num_rows($q_ex) === 0) {
								@mysqli_query($rc_d['conn'], "INSERT INTO `web_years_category` (`name`, `level`) VALUES ('{$esc_y}', '1')");
							}
						}
						@mysqli_close($rc_d['conn']);
					}
					$ready = true;
				}

				if ($ready) {
					$fresh_years[$cur_be]['readonly'] = false;
					$fresh_years[$cur_be]['show_pending'] = true;
					if (isset($fresh_years[$fresh_latest])) {
						$fresh_years[$fresh_latest]['show_pending'] = true;
					}
					if (mo_years_save_config($fresh_years, $cur_be, true)) {
						$GLOBALS['MO_YEARS'] = $fresh_years;
						$new_latest = $cur_be;
						if (function_exists('mo_sec_audit_log')) {
							@mo_sec_audit_log('auto_rollover_year', 'system', "สลับปีอัตโนมัติจาก พ.ศ. {$fresh_latest} → พ.ศ. {$cur_be}", 'system');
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
