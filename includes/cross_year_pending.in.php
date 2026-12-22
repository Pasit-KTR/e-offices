<?php
/**
 * Cross-year pending document counter helpers (Seamless Multi-Year)
 * Scans previous year DBs in $GLOBALS['MO_YEARS'] using isolated mysqli connections
 * so pending items from prior years (e.g. submitted Dec 30) remain visible and actionable
 * in the new year without requiring manual year switching or unlocking.
 */

if (!function_exists('mo_cyp_connect')) {
	function mo_cyp_connect($ycfg) {
		$y_db = trim((string)($ycfg['db'] ?? ''));
		if ($y_db === '' || !function_exists('mysqli_init')) return null;
		$creds = function_exists('mo_year_creds_for_db') ? mo_year_creds_for_db($y_db) : array();
		$u = !empty($creds['db_user']) ? (string)$creds['db_user'] : (defined('DB_USERNAME') ? DB_USERNAME : 'root');
		$p = !empty($creds['db_user']) ? (string)($creds['db_pass'] ?? '') : (defined('DB_PASSWORD') ? DB_PASSWORD : '');
		$h = defined('DB_HOST') ? DB_HOST : 'localhost';

		mysqli_report(MYSQLI_REPORT_OFF);
		$c = @mysqli_init();
		if (!$c) return null;
		@mysqli_options($c, MYSQLI_OPT_CONNECT_TIMEOUT, 2);
		if (!@mysqli_real_connect($c, $h, $u, $p, $y_db)) {
			return null;
		}
		@mysqli_set_charset($c, 'utf8');
		@mysqli_query($c, "SET SESSION sql_mode=''");
		return $c;
	}
}

if (!function_exists('mo_cyp_tables')) {
	function mo_cyp_tables($conn) {
		$set = array();
		$q = @mysqli_query($conn, "SHOW TABLES");
		while ($q && ($r = @mysqli_fetch_row($q))) {
			if (!empty($r[0])) $set[(string)$r[0]] = true;
		}
		return $set;
	}
}

if (!function_exists('mo_cyp_count')) {
	function mo_cyp_count($conn, $sql) {
		$q = @mysqli_query($conn, $sql);
		if (!$q) return 0;
		$r = @mysqli_fetch_row($q);
		return $r ? intval($r[0]) : 0;
	}
}

if (!function_exists('mo_cyp_should_scan_year')) {
	/**
	 * Determine whether a configured year should be scanned for cross-year pending items.
	 */
	function mo_cyp_should_scan_year($yr_str, $ycfg, $cur_active, $years_list) {
		if ($yr_str === $cur_active) return false;
		if (function_exists('mo_is_future_year') && mo_is_future_year($yr_str)) return false;
		if (function_exists('mo_year_shows_pending') && !mo_year_shows_pending($yr_str, $years_list)) return false;
		if (empty($ycfg['db']) || $ycfg['db'] === (defined('DB_NAME') ? DB_NAME : '')) return false;
		return true;
	}
}

if (!function_exists('mo_cross_year_pending_staff')) {
	/**
	 * @return array<string, array<int, array{label:string, count:int, href:string, tone:string}>>
	 */
	function mo_cross_year_pending_staff($cur_user) {
		$out = array();
		if (empty($cur_user) || empty($GLOBALS['MO_YEARS']) || !is_array($GLOBALS['MO_YEARS'])) return $out;
		$cur_active = defined('MO_ACTIVE_YEAR') ? (string)MO_ACTIVE_YEAR : '';
		$uname_login = trim((string)($cur_user['username'] ?? ''));
		$base_uid = intval($cur_user['id'] ?? 0);
		if ($base_uid <= 0 && $uname_login === '') return $out;

		$years_list = $GLOBALS['MO_YEARS'];
		krsort($years_list, SORT_STRING);

		foreach ($years_list as $yr => $ycfg) {
			$yr_str = (string)$yr;
			if (!mo_cyp_should_scan_year($yr_str, $ycfg, $cur_active, $years_list)) continue;

			$conn = mo_cyp_connect($ycfg);
			if (!$conn) continue;

			$tbls = mo_cyp_tables($conn);
			$u_row = $cur_user;
			$uid = $base_uid;
			if ($uname_login !== '' && !empty($tbls['web_user'])) {
				$qu = @mysqli_query($conn, "SELECT * FROM `web_user` WHERE username='" . mysqli_real_escape_string($conn, $uname_login) . "' LIMIT 1");
				if ($qu && ($ru = @mysqli_fetch_assoc($qu))) {
					$uid = intval($ru['id'] ?? $base_uid);
					$u_row = array_merge($cur_user, $ru);
				}
			}
			if ($uid <= 0) {
				@mysqli_close($conn);
				continue;
			}

			$wg = intval($u_row['working'] ?? 0);
			$uwork = (string)($u_row['work'] ?? '');
			$is_sar = ($uwork === '8' || (string)($u_row['saraban'] ?? '') === '8') && (string)($u_row['status'] ?? '1') === '1';
			$is_odg = ($uwork === '4' || (string)($u_row['odgroup'] ?? '') === '4');
			$is_rad = ((string)($u_row['rad'] ?? '') === '11');
			$is_car_off = (intval($u_row['car'] ?? 0) === 13 || intval($u_row['work'] ?? 0) === 13);
			$is_room_mgr = ((string)($u_row['room_mgr'] ?? '') === '19' || $uwork === '19');

			$items = array();
			$yr_q = rawurlencode($yr_str);

			if ($is_sar && !empty($tbls['web_tkk2'])) {
				$cnt = mo_cyp_count($conn, "SELECT COUNT(*) FROM `web_tkk2` WHERE category='B1'");
				if ($cnt > 0) $items[] = array('label' => 'หนังสือจากหน่วยงาน', 'count' => $cnt, 'href' => "?name=tkk2&amp;file=sarabanarea&amp;op=tkk2_read&amp;category={$uid}&amp;yr={$yr_q}", 'tone' => '');
				$cnt = mo_cyp_count($conn, "SELECT COUNT(*) FROM `web_tkk2` WHERE namecom='{$uid}' AND category='D1'");
				if ($cnt > 0) $items[] = array('label' => 'ทะเบียนรับค้าง', 'count' => $cnt, 'href' => "?name=tkk2&amp;file=sarabanarea2&amp;op=tkk2_read&amp;category={$uid}&amp;yr={$yr_q}", 'tone' => 'info');
			}

			if (!empty($tbls['web_tkk2'])) {
				$p = array("category='{$uid}'", "category LIKE '%,{$uid},%'");
				if ($wg > 0) {
					$p[] = "category='G{$wg}'";
					$p[] = "category LIKE '%,G{$wg},%'";
				}
				$cnt = mo_cyp_count($conn, "SELECT COUNT(*) FROM `web_tkk2` WHERE (" . implode(' OR ', $p) . ")");
				if ($cnt > 0) $items[] = array('label' => 'ทะเบียนหนังสือราชการ', 'count' => $cnt, 'href' => "?name=tkk2&amp;op=tkk2_read&amp;category={$uid}&amp;yr={$yr_q}", 'tone' => '');
			}

			if (!empty($tbls['web_tkk1'])) {
				$cnt = mo_cyp_count($conn, "SELECT COUNT(*) FROM `web_tkk1` WHERE (category='{$uid}' AND edit IN ('1','5','15')) OR (comment1='' AND posted='{$uid}' AND category!='{$uid}' AND edit IN ('1','15'))");
				if ($cnt > 0) $items[] = array('label' => 'ทะเบียนบันทึกเสนอ', 'count' => $cnt, 'href' => "?name=tkk1&amp;op=tkk1_read&amp;category={$uid}&amp;yr={$yr_q}", 'tone' => '');
			}

			if (!empty($tbls['web_approval'])) {
				$cond = $is_rad ? "(category='{$uid}' OR category='RAD_POOL')" : "category='{$uid}'";
				$cnt = mo_cyp_count($conn, "SELECT COUNT(*) FROM `web_approval` WHERE {$cond}");
				if ($cnt > 0) $items[] = array('label' => 'ทะเบียนขอไปราชการ', 'count' => $cnt, 'href' => "?name=approval&amp;op=approval_read&amp;category={$uid}&amp;yr={$yr_q}", 'tone' => '');
			}

			if (!empty($tbls['web_tkk6'])) {
				$is_off_la = ((string)($u_row['la'] ?? '') === '10' || $uwork === '10');
				$is_sch_la = ((string)($u_row['la_school'] ?? '') === '22' || $uwork === '22');
				$la_parts = array("(category='{$uid}' AND comment1 NOT IN ('3','4'))");
				if ($is_off_la) {
					$has_la_col = false;
					$q_lc = @mysqli_query($conn, "SHOW COLUMNS FROM `web_user` LIKE 'la'");
					if ($q_lc && @mysqli_num_rows($q_lc) > 0) $has_la_col = true;
					$la_off_sql = $has_la_col ? "(la='10' OR work='10')" : "work='10'";
					$la_parts[] = "(comment1 IN ('3','4') AND category != 'LA_SCH' AND cat NOT IN (SELECT id FROM `web_user` WHERE status='4' OR level='3') AND (category IN ('LA_POOL','0','') OR category='{$uid}' OR category NOT IN (SELECT id FROM `web_user` WHERE {$la_off_sql} AND status='1')))";
				}
				if ($is_sch_la) {
					$la_parts[] = "(comment1 IN ('3','4') AND (category='LA_SCH' OR cat IN (SELECT id FROM `web_user` WHERE status='4' OR level='3')) AND (category IN ('LA_SCH','LA_POOL','0','') OR category='{$uid}' OR category NOT IN (SELECT id FROM `web_user` WHERE work='22' AND status='1')))";
				}
				$cnt = mo_cyp_count($conn, "SELECT COUNT(*) FROM `web_tkk6` WHERE (" . implode(' OR ', $la_parts) . ") AND comment1!=''");
				if ($cnt > 0) $items[] = array('label' => 'ทะเบียนการลา', 'count' => $cnt, 'href' => "?name=tkk6&amp;op=tkk6_read&amp;category={$uid}&amp;yr={$yr_q}", 'tone' => '');

				$cnt_bad = mo_cyp_count($conn, "SELECT COUNT(*) FROM `web_tkk6` WHERE comment1='' AND cat='{$uid}'");
				if ($cnt_bad > 0) $items[] = array('label' => 'ทะเบียนลาดำเนินการไม่ได้', 'count' => $cnt_bad, 'href' => "?name=tkk6&amp;file=indexsent&amp;op=tkk6_read&amp;category={$uid}&amp;yr={$yr_q}", 'tone' => '');
			}

			if (!empty($tbls['web_tkknola'])) {
				$cnt = mo_cyp_count($conn, "SELECT COUNT(*) FROM `web_tkknola` WHERE category='{$uid}'");
				if ($cnt > 0) $items[] = array('label' => 'ทะเบียนยกเลิกวันลา', 'count' => $cnt, 'href' => "?name=tkknola&amp;op=tkknola_read&amp;category={$uid}&amp;yr={$yr_q}", 'tone' => '');
			}

			if (!empty($tbls['web_tkk4'])) {
				$cnt = mo_cyp_count($conn, "SELECT COUNT(*) FROM `web_tkk4` WHERE category='{$uid}'");
				if ($cnt > 0) $items[] = array('label' => 'ทะเบียนรอแนบไฟล์ส่ง', 'count' => $cnt, 'href' => "?name=tkk4&amp;file=updatetabain&amp;op=tkk4_read&amp;category={$uid}&amp;yr={$yr_q}", 'tone' => '');
			}

			if (!empty($tbls['web_kamsang'])) {
				$cnt = mo_cyp_count($conn, "SELECT COUNT(*) FROM `web_kamsang` WHERE category='{$uid}'");
				if ($cnt > 0) $items[] = array('label' => 'ทะเบียนรอแนบไฟล์คำสั่ง', 'count' => $cnt, 'href' => "?name=kamsang&amp;op=kamsang_read&amp;category={$uid}&amp;yr={$yr_q}", 'tone' => '');
			}

			if (!empty($tbls['web_tkk3']) && !empty($tbls['web_tkk3_comment'])) {
				$cnt = mo_cyp_count($conn, "SELECT COUNT(*) FROM `web_tkk3` a LEFT JOIN `web_tkk3_comment` b ON a.id = b.tkk3_id AND b.catno = {$uid} WHERE a.category LIKE '%,{$uid},%' AND b.tkk3_id IS NULL");
				if ($cnt > 0) $items[] = array('label' => 'ทะเบียนหนังสือเวียน', 'count' => $cnt, 'href' => "?name=tkk3&amp;op=tkk3_read&amp;category={$uid}&amp;yr={$yr_q}", 'tone' => '');
			}

			if (!empty($tbls['web_tkk9']) && !empty($tbls['web_tkk9_comment'])) {
				$cnt = mo_cyp_count($conn, "SELECT COUNT(*) FROM `web_tkk9` a LEFT JOIN `web_tkk9_comment` b ON a.id = b.tkk9_id AND b.catno = {$uid} WHERE a.category LIKE '%,{$uid},%' AND b.tkk9_id IS NULL");
				if ($cnt > 0) $items[] = array('label' => 'ทะเบียนเอกสารส่วนบุคคล', 'count' => $cnt, 'href' => "?name=tkk9&amp;op=tkk9_read&amp;category={$uid}&amp;yr={$yr_q}", 'tone' => '');
			}

			if (!empty($tbls['web_car'])) {
				$cond = $is_car_off
					? "(category='{$uid}' OR category LIKE '%,{$uid},%' OR category='CAR_POOL') AND comment1!=''"
					: "(category='{$uid}' OR category LIKE '%,{$uid},%') AND comment1!=''";
				$cnt = mo_cyp_count($conn, "SELECT COUNT(*) FROM `web_car` WHERE {$cond}");
				if ($cnt > 0) $items[] = array('label' => 'ทะเบียนขอใช้รถยนต์', 'count' => $cnt, 'href' => "?name=car&amp;op=car_read&amp;category={$uid}&amp;yr={$yr_q}", 'tone' => '');
			}

			if (!empty($tbls['web_lab'])) {
				$lp = array("posted='{$uid}'");
				if ($is_odg && $wg > 0) $lp[] = "posted='WG:{$wg}'";
				if ($is_sar) $lp[] = "posted='B1'";
				$ly_where = '';
				if (!empty($tbls['web_years_category'])) {
					$qly = @mysqli_query($conn, "SELECT name FROM `web_years_category` ORDER BY id DESC LIMIT 1");
					$rly = $qly ? @mysqli_fetch_assoc($qly) : false;
					if (!empty($rly['name'])) {
						$ly_where = " AND year='" . mysqli_real_escape_string($conn, (string)$rly['name']) . "'";
					}
				}
				$cnt = mo_cyp_count($conn, "SELECT COUNT(*) FROM `web_lab` WHERE category='o' AND praphet!='0'{$ly_where} AND (" . implode(' OR ', $lp) . ")");
				if ($cnt > 0) $items[] = array('label' => 'ทะเบียนรับหนังสือลับ', 'count' => $cnt, 'href' => "?name=lab&amp;file=tabain&amp;scope=pending&amp;yr={$yr_q}", 'tone' => '');
			}

			if ($is_room_mgr && !empty($tbls['web_calendar'])) {
				$chk_col = @mysqli_query($conn, "SHOW COLUMNS FROM `web_calendar` LIKE 'approve_status'");
				if ($chk_col && @mysqli_num_rows($chk_col) > 0) {
					$cnt = mo_cyp_count($conn, "SELECT COUNT(*) FROM `web_calendar` WHERE approve_status IS NULL OR approve_status='' OR approve_status='pending'");
					if ($cnt > 0) $items[] = array('label' => 'ขอจองห้องประชุมรออนุมัติ', 'count' => $cnt, 'href' => "?name=calendar&amp;yr={$yr_q}#room-mgr-queue", 'tone' => '');
				}
			}

			@mysqli_close($conn);
			if (!empty($items)) {
				$out[$yr_str] = $items;
			}
		}

		return $out;
	}
}

if (!function_exists('mo_cross_year_pending_school')) {
	/**
	 * @return array<string, array<int, array{label:string, count:int, href:string, tone:string}>>
	 */
	function mo_cross_year_pending_school($cur_sch) {
		$out = array();
		if (empty($cur_sch) || empty($GLOBALS['MO_YEARS']) || !is_array($GLOBALS['MO_YEARS'])) return $out;
		$cur_active = defined('MO_ACTIVE_YEAR') ? (string)MO_ACTIVE_YEAR : '';
		$uname_login = trim((string)($cur_sch['username'] ?? ''));
		$base_id = intval($cur_sch['id'] ?? 0);
		$base_sangkad = intval($cur_sch['sangkad'] ?? 0);
		if ($base_id <= 0 && $uname_login === '') return $out;

		$years_list = $GLOBALS['MO_YEARS'];
		krsort($years_list, SORT_STRING);

		foreach ($years_list as $yr => $ycfg) {
			$yr_str = (string)$yr;
			if (!mo_cyp_should_scan_year($yr_str, $ycfg, $cur_active, $years_list)) continue;

			$conn = mo_cyp_connect($ycfg);
			if (!$conn) continue;

			$tbls = mo_cyp_tables($conn);
			$sch_id = $base_id;
			if ($uname_login !== '' && !empty($tbls['web_usersch'])) {
				$qs = @mysqli_query($conn, "SELECT id, sangkad FROM `web_usersch` WHERE username='" . mysqli_real_escape_string($conn, $uname_login) . "' LIMIT 1");
				if ($qs && ($rs = @mysqli_fetch_assoc($qs))) {
					$sch_id = intval($rs['id'] ?? $base_id);
				}
			}
			if ($sch_id <= 0) {
				@mysqli_close($conn);
				continue;
			}

			$items = array();
			$yr_q = rawurlencode($yr_str);

			if (!empty($tbls['web_tkk4']) && !empty($tbls['web_tkk4_comment'])) {
				$cnt = mo_cyp_count($conn, "SELECT COUNT(*) FROM `web_tkk4` a LEFT JOIN `web_tkk4_comment` b ON a.id = b.tkk4_id AND b.catno = {$sch_id} WHERE a.category LIKE '%,{$sch_id},%' AND b.tkk4_id IS NULL");
				if ($cnt > 0) $items[] = array('label' => 'ทะเบียนหนังสือราชการ', 'count' => $cnt, 'href' => "?name=tkk4&amp;category={$sch_id}&amp;yr={$yr_q}", 'tone' => '');
			}

			if (!empty($tbls['web_tkk8']) && !empty($tbls['web_tkk8_comment'])) {
				$cnt = mo_cyp_count($conn, "SELECT COUNT(*) FROM `web_tkk8` a LEFT JOIN `web_tkk8_comment` b ON a.id = b.tkk8_id AND b.catno = {$sch_id} WHERE a.category LIKE '%,{$sch_id},%' AND b.tkk8_id IS NULL");
				if ($cnt > 0) $items[] = array('label' => 'ทะเบียนหนังสือเวียน', 'count' => $cnt, 'href' => "?name=tkk8&amp;category={$sch_id}&amp;yr={$yr_q}", 'tone' => '');
			}

			if (!empty($tbls['web_tkk2'])) {
				$cnt_ret = mo_cyp_count($conn, "SELECT COUNT(*) FROM `web_tkk2` WHERE cateschool='{$sch_id}' AND edit='แก้ไข' AND (category='' OR category IS NULL)");
				if ($cnt_ret > 0) $items[] = array('label' => 'ทะเบียนหนังสือส่งคืน', 'count' => $cnt_ret, 'href' => "?name=tkk2&amp;file=backarea&amp;op=tkk2_read&amp;category={$sch_id}&amp;yr={$yr_q}", 'tone' => '');

				$cnt_up = mo_cyp_count($conn, "SELECT COUNT(*) FROM `web_tkk2` WHERE posted='{$sch_id}' AND category='C1'");
				if ($cnt_up > 0) $items[] = array('label' => 'ทะเบียนรอแนบไฟล์ส่ง', 'count' => $cnt_up, 'href' => "?name=tkk2&amp;file=sarabanschool&amp;posted={$sch_id}&amp;yr={$yr_q}", 'tone' => '');
			}

			if (!empty($tbls['web_tkk7']) && !empty($tbls['web_tkk7_comment'])) {
				$cnt = mo_cyp_count($conn, "SELECT COUNT(*) FROM `web_tkk7` a LEFT JOIN `web_tkk7_comment` b ON a.id = b.tkk7_id AND b.catno = {$sch_id} WHERE a.category LIKE '%,{$sch_id},%' AND b.tkk7_id IS NULL");
				if ($cnt > 0) $items[] = array('label' => 'ทะเบียนหนังสือจาก ร.ร.', 'count' => $cnt, 'href' => "?name=tkk7&amp;category={$sch_id}&amp;yr={$yr_q}", 'tone' => '');
			}

			@mysqli_close($conn);
			if (!empty($items)) {
				$out[$yr_str] = $items;
			}
		}

		return $out;
	}
}
