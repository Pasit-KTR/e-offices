<?php
/**
 * Configurable Annual Leave (ลาพักผ่อน) Policy Engine & Auto-Rollover Helper
 * - Config file: includes/leave_policy_config.json (preserved on system updates)
 * - Allows Admin / Leave Officer to adjust rules if government regulations change.
 */

if (!function_exists('mo_leave_policy_config_path')) {
	function mo_leave_policy_config_path() {
		return dirname(__FILE__) . '/leave_policy_config.json';
	}
}

if (!function_exists('mo_leave_policy_defaults')) {
	function mo_leave_policy_defaults() {
		return array(
			'types' => array(
				'civil_servant' => array(
					'label'                 => 'ข้าราชการ',
					'annual_days'           => 10.0,
					'min_months_first_year' => 6,
					'min_years_to_carry'    => 0,
					'max_carry_days'        => 20.0, // เพดานสะสมกรณีสูงสุด (ถูกจำกัดเพิ่มด้วย tier1/tier2)
					'tier1_max_total'       => 20.0, // อายุราชการไม่ถึง tier2_min_years รวมปีนี้ไม่เกิน 20 วัน
					'tier2_min_years'       => 10,   // รับราชการติดต่อกันตั้งแต่ 10 ปีขึ้นไป
					'tier2_max_total'       => 30.0, // รวมปีนี้ไม่เกิน 30 วัน
					'can_carry'             => true,
				),
				'gov_employee' => array(
					'label'                 => 'พนักงานราชการ',
					'annual_days'           => 10.0,
					'min_months_first_year' => 6,
					'min_years_to_carry'    => 1,
					'max_carry_days'        => 5.0,
					'tier1_max_total'       => 15.0,
					'tier2_min_years'       => 0,
					'tier2_max_total'       => 15.0,
					'can_carry'             => true,
				),
				'permanent_emp' => array(
					'label'                 => 'ลูกจ้างประจำ',
					'annual_days'           => 10.0,
					'min_months_first_year' => 6,
					'min_years_to_carry'    => 0,
					'max_carry_days'        => 20.0,
					'tier1_max_total'       => 20.0,
					'tier2_min_years'       => 10,
					'tier2_max_total'       => 30.0,
					'can_carry'             => true,
				),
				'temp_emp' => array(
					'label'                 => 'ลูกจ้างชั่วคราว',
					'annual_days'           => 10.0,
					'min_months_first_year' => 6,
					'min_years_to_carry'    => 0,
					'max_carry_days'        => 0.0,
					'tier1_max_total'       => 10.0,
					'tier2_min_years'       => 0,
					'tier2_max_total'       => 10.0,
					'can_carry'             => false,
				),
				'contractor' => array(
					'label'                 => 'จ้างเหมาบริการ',
					'annual_days'           => 0.0,
					'min_months_first_year' => 0,
					'min_years_to_carry'    => 0,
					'max_carry_days'        => 0.0,
					'tier1_max_total'       => 0.0,
					'tier2_min_years'       => 0,
					'tier2_max_total'       => 0.0,
					'can_carry'             => false,
				),
			),
			'default_type'      => 'civil_servant',
			'auto_leave_system' => false,
			'updated_at'        => 0,
		);
	}
}

if (!function_exists('mo_leave_policy_load')) {
	function mo_leave_policy_load() {
		$defaults = mo_leave_policy_defaults();
		$path = mo_leave_policy_config_path();
		if (!is_file($path)) {
			return $defaults;
		}
		$raw = @file_get_contents($path);
		$data = ($raw !== false) ? @json_decode($raw, true) : null;
		if (!is_array($data) || empty($data['types']) || !is_array($data['types'])) {
			return $defaults;
		}

		$merged = $defaults;
		foreach ($defaults['types'] as $tk => $tdef) {
			if (isset($data['types'][$tk]) && is_array($data['types'][$tk])) {
				$in = $data['types'][$tk];
				$merged['types'][$tk] = array(
					'label'                 => isset($in['label']) && trim((string)$in['label']) !== '' ? trim((string)$in['label']) : $tdef['label'],
					'annual_days'           => max(0.0, round((float)($in['annual_days'] ?? $tdef['annual_days']), 1)),
					'min_months_first_year' => max(0, intval($in['min_months_first_year'] ?? $tdef['min_months_first_year'])),
					'min_years_to_carry'    => max(0, intval($in['min_years_to_carry'] ?? $tdef['min_years_to_carry'])),
					'max_carry_days'        => max(0.0, round((float)($in['max_carry_days'] ?? $tdef['max_carry_days']), 1)),
					'tier1_max_total'       => max(0.0, round((float)($in['tier1_max_total'] ?? $tdef['tier1_max_total']), 1)),
					'tier2_min_years'       => max(0, intval($in['tier2_min_years'] ?? $tdef['tier2_min_years'])),
					'tier2_max_total'       => max(0.0, round((float)($in['tier2_max_total'] ?? $tdef['tier2_max_total']), 1)),
					'can_carry'             => array_key_exists('can_carry', $in) ? !empty($in['can_carry']) : $tdef['can_carry'],
				);
			}
		}
		if (!empty($data['default_type']) && isset($merged['types'][(string)$data['default_type']])) {
			$merged['default_type'] = (string)$data['default_type'];
		}
		$merged['auto_leave_system'] = !empty($data['auto_leave_system']);
		$merged['updated_at'] = intval($data['updated_at'] ?? 0);
		return $merged;
	}
}

if (!function_exists('mo_leave_policy_auto_enabled')) {
	/**
	 * ตรวจสอบว่าเปิดใช้งาน "ระบบตรวจสอบและส่งใบลาอัตโนมัติ (ข้ามเจ้าหน้าที่วันลา)" หรือไม่
	 * ค่าเริ่มต้น = false (ปิดไว้ก่อน เพื่อใช้ระบบเดิมผ่านเจ้าหน้าที่วันลาจนกว่าแอดมินจะกดเปิด)
	 */
	function mo_leave_policy_auto_enabled() {
		$cfg = mo_leave_policy_load();
		return !empty($cfg['auto_leave_system']);
	}
}

if (!function_exists('mo_leave_policy_set_auto')) {
	function mo_leave_policy_set_auto($enabled) {
		$cfg = mo_leave_policy_load();
		$cfg['auto_leave_system'] = (bool)$enabled;
		$cfg['updated_at'] = time();
		$json = json_encode($cfg, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		if ($json === false || @file_put_contents(mo_leave_policy_config_path(), $json . "\n", LOCK_EX) === false) {
			return array('ok' => false, 'error' => 'ไม่สามารถบันทึกไฟล์ includes/leave_policy_config.json ได้');
		}
		return array(
			'ok'      => true,
			'enabled' => $cfg['auto_leave_system'],
			'message' => $cfg['auto_leave_system']
				? 'เปิดใช้งานระบบใบลาอัตโนมัติ (ตรวจสอบโดยระบบ · ไม่ผ่านเจ้าหน้าที่วันลา) เรียบร้อยแล้ว'
				: 'ปิดระบบใบลาอัตโนมัติแล้ว (กลับไปใช้ระบบเดิมผ่านเจ้าหน้าที่วันลา)',
		);
	}
}

if (!function_exists('mo_leave_policy_save')) {
	function mo_leave_policy_save($input_types) {
		$existing = mo_leave_policy_load();
		$defaults = mo_leave_policy_defaults();
		$payload = $defaults;
		$payload['auto_leave_system'] = !empty($existing['auto_leave_system']);
		foreach ($defaults['types'] as $tk => $tdef) {
			$in = isset($input_types[$tk]) && is_array($input_types[$tk]) ? $input_types[$tk] : array();
			$annual  = max(0.0, min(60.0, round((float)($in['annual_days'] ?? $tdef['annual_days']), 1)));
			$min_m   = max(0, min(36, intval($in['min_months_first_year'] ?? $tdef['min_months_first_year'])));
			$min_yc  = max(0, min(30, intval($in['min_years_to_carry'] ?? $tdef['min_years_to_carry'])));
			$can_c   = !empty($in['can_carry']);
			$t1_max  = max($annual, min(90.0, round((float)($in['tier1_max_total'] ?? $tdef['tier1_max_total']), 1)));
			$t2_yrs  = max(0, min(50, intval($in['tier2_min_years'] ?? $tdef['tier2_min_years'])));
			$t2_max  = max($t1_max, min(90.0, round((float)($in['tier2_max_total'] ?? $tdef['tier2_max_total']), 1)));
			$max_c   = $can_c ? max(0.0, min(60.0, round((float)($in['max_carry_days'] ?? $tdef['max_carry_days']), 1))) : 0.0;
			if (!$can_c) {
				$t1_max = $annual;
				$t2_max = $annual;
			}
			$payload['types'][$tk] = array(
				'label'                 => $tdef['label'],
				'annual_days'           => $annual,
				'min_months_first_year' => $min_m,
				'min_years_to_carry'    => $min_yc,
				'max_carry_days'        => $max_c,
				'tier1_max_total'       => $t1_max,
				'tier2_min_years'       => $t2_yrs,
				'tier2_max_total'       => $t2_max,
				'can_carry'             => $can_c,
			);
		}
		$payload['updated_at'] = time();
		$json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		if ($json === false || @file_put_contents(mo_leave_policy_config_path(), $json . "\n", LOCK_EX) === false) {
			return array('ok' => false, 'error' => 'ไม่สามารถบันทึกไฟล์ includes/leave_policy_config.json ได้');
		}
		return array('ok' => true, 'message' => 'บันทึกเกณฑ์วันลาพักผ่อนเรียบร้อยแล้ว');
	}
}

if (!function_exists('mo_leave_policy_reset')) {
	function mo_leave_policy_reset() {
		$existing = mo_leave_policy_load();
		$defaults = mo_leave_policy_defaults();
		$defaults['auto_leave_system'] = !empty($existing['auto_leave_system']);
		$defaults['updated_at'] = time();
		$json = json_encode($defaults, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		if ($json === false || @file_put_contents(mo_leave_policy_config_path(), $json . "\n", LOCK_EX) === false) {
			return array('ok' => false, 'error' => 'ไม่สามารถรีเซ็ตไฟล์ includes/leave_policy_config.json ได้');
		}
		return array('ok' => true, 'message' => 'คืนค่าเริ่มต้นตามระเบียบราชการเรียบร้อยแล้ว');
	}
}

if (!function_exists('mo_leave_policy_type_options')) {
	function mo_leave_policy_type_options() {
		$cfg = mo_leave_policy_load();
		$out = array();
		foreach ($cfg['types'] as $k => $v) {
			$out[$k] = (string)$v['label'];
		}
		return $out;
	}
}

if (!function_exists('mo_leave_policy_type_label')) {
	function mo_leave_policy_type_label($type_key) {
		$opts = mo_leave_policy_type_options();
		$k = trim((string)$type_key);
		if ($k !== '' && isset($opts[$k])) return $opts[$k];
		return 'ข้าราชการ (ค่าเริ่มต้น)';
	}
}

if (!function_exists('mo_leave_policy_ensure_schema')) {
	/**
	 * Additive-only schema upgrades for web_user (personnel_type, hire_date)
	 * and web_tkk6_category (transfer prior-used leave fields & manual override flag).
	 */
	function mo_leave_policy_ensure_schema($db = null) {
		static $checked = array();
		$db_key = defined('DB_NAME') ? (string)DB_NAME : 'default';
		if (!empty($checked[$db_key])) return true;

		$tb_user = defined('TB_user') ? TB_user : 'web_user';
		$tb_cat  = defined('TB_TKK6_CAT') ? TB_TKK6_CAT : 'web_tkk6_category';

		$run_q = function ($sql) use ($db) {
			if ($db && method_exists($db, 'select_query')) {
				return @$db->select_query($sql);
			}
			return @mysql_query($sql);
		};
		$has_col = function ($tbl, $col) use ($run_q) {
			$r = $run_q("SHOW COLUMNS FROM `{$tbl}` LIKE '{$col}'");
			if (!$r) return false;
			if ($r instanceof mysqli_result) return $r->num_rows > 0;
			return @mysql_num_rows($r) > 0;
		};
		$has_tbl = function ($tbl) use ($run_q) {
			$r = $run_q("SHOW TABLES LIKE '{$tbl}'");
			if (!$r) return false;
			if ($r instanceof mysqli_result) return $r->num_rows > 0;
			return @mysql_num_rows($r) > 0;
		};

		if ($has_tbl($tb_user)) {
			if (!$has_col($tb_user, 'personnel_type')) {
				$run_q("ALTER TABLE `{$tb_user}` ADD COLUMN `personnel_type` VARCHAR(30) NOT NULL DEFAULT '' AFTER `posit`");
			}
			if (!$has_col($tb_user, 'hire_date')) {
				$run_q("ALTER TABLE `{$tb_user}` ADD COLUMN `hire_date` VARCHAR(10) NOT NULL DEFAULT '' AFTER `personnel_type`");
			}
		}

		if ($has_tbl($tb_cat)) {
			$cat_cols = array(
				'prev_used_rest'     => "DECIMAL(5,1) NOT NULL DEFAULT 0.0",
				'prev_used_sick'     => "DECIMAL(5,1) NOT NULL DEFAULT 0.0",
				'prev_used_personal' => "DECIMAL(5,1) NOT NULL DEFAULT 0.0",
				'is_manual_override' => "TINYINT(1) NOT NULL DEFAULT 0",
			);
			foreach ($cat_cols as $col => $def) {
				if (!$has_col($tb_cat, $col)) {
					$run_q("ALTER TABLE `{$tb_cat}` ADD COLUMN `{$col}` {$def}");
				}
			}
		}

		$checked[$db_key] = true;
		return true;
	}
}

if (!function_exists('mo_leave_policy_service_duration')) {
	/**
	 * Calculate service length from $hire_date to $ref_date (YYYY-MM-DD).
	 * @return array{valid:bool, years:int, months:int, days:int, total_months:int, label:string}
	 */
	function mo_leave_policy_service_duration($hire_date, $ref_date = '') {
		$hd = trim((string)$hire_date);
		if ($hd === '' || $hd === '0000-00-00' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $hd)) {
			return array('valid' => false, 'years' => 0, 'months' => 0, 'days' => 0, 'total_months' => 0, 'label' => '-');
		}
		$rd = trim((string)$ref_date);
		if ($rd === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $rd)) {
			$rd = date('Y-m-d');
		}
		try {
			$d1 = new DateTime($hd);
			$d2 = new DateTime($rd);
		} catch (Exception $e) {
			return array('valid' => false, 'years' => 0, 'months' => 0, 'days' => 0, 'total_months' => 0, 'label' => '-');
		}
		if ($d2 < $d1) {
			return array('valid' => true, 'years' => 0, 'months' => 0, 'days' => 0, 'total_months' => 0, 'label' => 'ยังไม่ถึงวันบรรจุ');
		}
		$diff = $d1->diff($d2);
		$y = (int)$diff->y;
		$m = (int)$diff->m;
		$d = (int)$diff->d;
		$total_m = ($y * 12) + $m;
		$parts = array();
		if ($y > 0) $parts[] = $y . ' ปี';
		if ($m > 0) $parts[] = $m . ' เดือน';
		if (empty($parts)) $parts[] = $d . ' วัน';
		return array(
			'valid'        => true,
			'years'        => $y,
			'months'       => $m,
			'days'         => $d,
			'total_months' => $total_m,
			'label'        => implode(' ', $parts),
		);
	}
}

if (!function_exists('mo_leave_policy_calc_entitlement')) {
	/**
	 * Calculate annual leave entitlement & carryover for a user in $fiscal_year_be.
	 *
	 * @param array  $user_row       Row from web_user (personnel_type, hire_date)
	 * @param string $fiscal_year_be Buddhist fiscal year e.g. '2570' (Oct 1, 2026 - Sep 30, 2027)
	 * @param float  $prev_cum       Previous fiscal year's cumulative days
	 * @param float  $prev_claim     Previous fiscal year's annual claim days
	 * @param float  $prev_used_rest Total approved rest leave days used in previous fiscal year (including prev transfer used)
	 * @param string $as_of_date     Reference date YYYY-MM-DD (defaults to today or fiscal year start if in future)
	 * @return array{
	 *   type_key:string, type_label:string, eligible:bool,
	 *   claim:float, cumulative:float, max_total:float, max_carry:float,
	 *   service_start:array, service_as_of:array, note:string
	 * }
	 */
	function mo_leave_policy_calc_entitlement($user_row, $fiscal_year_be, $prev_cum = 0.0, $prev_claim = 0.0, $prev_used_rest = 0.0, $as_of_date = '') {
		$cfg = mo_leave_policy_load();
		$raw_type = trim((string)($user_row['personnel_type'] ?? ''));
		$type_key = ($raw_type !== '' && isset($cfg['types'][$raw_type])) ? $raw_type : $cfg['default_type'];
		$rule = $cfg['types'][$type_key];

		$fy_be = intval($fiscal_year_be);
		if ($fy_be < 2500) $fy_be = (int)date('Y') + 543;
		$fy_ce = $fy_be - 543;
		$fy_start = sprintf('%04d-10-01', $fy_ce - 1);
		$fy_end   = sprintf('%04d-09-30', $fy_ce);

		$ref_date = trim((string)$as_of_date);
		if ($ref_date === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $ref_date)) {
			$today = date('Y-m-d');
			if ($today < $fy_start) {
				$ref_date = $fy_start;
			} elseif ($today > $fy_end) {
				$ref_date = $fy_end;
			} else {
				$ref_date = $today;
			}
		}

		$hire_date = trim((string)($user_row['hire_date'] ?? ''));
		$svc_start = mo_leave_policy_service_duration($hire_date, $fy_start);
		$svc_now   = mo_leave_policy_service_duration($hire_date, $ref_date);

		$annual      = (float)$rule['annual_days'];
		$min_months  = intval($rule['min_months_first_year']);
		$min_y_carry = intval($rule['min_years_to_carry']);
		$can_carry   = !empty($rule['can_carry']);
		$t1_max      = (float)$rule['tier1_max_total'];
		$t2_min_y    = intval($rule['tier2_min_years']);
		$t2_max      = (float)$rule['tier2_max_total'];
		$rule_max_c  = (float)$rule['max_carry_days'];

		// 1) ไม่มีสิทธิ์ลาพักผ่อนตามประเภท (เช่น จ้างเหมาบริการ)
		if ($annual <= 0.0) {
			return array(
				'type_key'      => $type_key,
				'type_label'    => (string)$rule['label'],
				'eligible'      => false,
				'claim'         => 0.0,
				'cumulative'    => 0.0,
				'max_total'     => 0.0,
				'max_carry'     => 0.0,
				'service_start' => $svc_start,
				'service_as_of' => $svc_now,
				'note'          => $rule['label'] . ' ไม่มีสิทธิลาพักผ่อนตามเกณฑ์ที่ตั้งไว้',
			);
		}

		// 2) ตรวจเกณฑ์บรรจุใหม่ไม่ครบ X เดือน (เช็ค ณ $ref_date เพื่อรองรับคนครบ 6 เดือนระหว่างปีงบ)
		if ($svc_now['valid'] && $min_months > 0 && $svc_now['total_months'] < $min_months) {
			return array(
				'type_key'      => $type_key,
				'type_label'    => (string)$rule['label'],
				'eligible'      => false,
				'claim'         => 0.0,
				'cumulative'    => 0.0,
				'max_total'     => 0.0,
				'max_carry'     => 0.0,
				'service_start' => $svc_start,
				'service_as_of' => $svc_now,
				'note'          => 'ปฏิบัติงานยังไม่ครบ ' . $min_months . ' เดือน (ปัจจุบัน ' . $svc_now['label'] . ') ยังไม่มีสิทธิลาพักผ่อน',
			);
		}

		$claim = round($annual, 1);

		// 3) หาเพดานรวมสูงสุดตามอายุราชการ (เช็คอายุราชการ ณ ต้นปีงบประมาณ หรือ ณ ปัจจุบันที่มากกว่า)
		$years_for_tier = $svc_now['valid'] ? max($svc_start['years'], $svc_now['years']) : 0;
		$max_total = $t1_max;
		if ($t2_min_y > 0 && $svc_now['valid'] && $years_for_tier >= $t2_min_y) {
			$max_total = $t2_max;
		}

		// 4) คำนวณวันลาสะสมยกมาจากปีงบประมาณก่อน
		$allow_carry = $can_carry;
		if ($allow_carry && $min_y_carry > 0 && $svc_start['valid'] && $svc_start['years'] < $min_y_carry) {
			// เช่น พนักงานราชการต้องปฏิบัติงานครบ 1 ปีขึ้นไปจึงสะสมได้
			if ($svc_now['years'] < $min_y_carry) {
				$allow_carry = false;
			}
		}

		$max_carry_by_total = max(0.0, round($max_total - $claim, 1));
		$max_carry = $allow_carry
			? (($rule_max_c > 0.0) ? min($rule_max_c, $max_carry_by_total) : $max_carry_by_total)
			: 0.0;

		$prev_remain = max(0.0, round((float)$prev_cum + (float)$prev_claim - (float)$prev_used_rest, 1));
		// กรณีพนักงานราชการ: สะสมได้เฉพาะส่วนที่เหลือจากสิทธิ 10 วันในปีก่อน (ซึ่งถูกจำกัดด้วย max_carry อยู่แล้ว เช่น สูงสุด 5 วัน)
		$cumulative = $allow_carry ? min($prev_remain, $max_carry) : 0.0;
		$cumulative = max(0.0, round($cumulative, 1));

		$note_parts = array($rule['label']);
		if ($svc_now['valid']) {
			$note_parts[] = 'อายุงาน ' . $svc_now['label'];
		} else {
			$note_parts[] = 'ยังไม่ระบุวันบรรจุ (ใช้เพดานพื้นฐาน)';
		}
		if ($allow_carry) {
			$note_parts[] = 'สะสมรวมปีนี้ไม่เกิน ' . rtrim(rtrim(number_format($max_total, 1, '.', ''), '0'), '.') . ' วัน';
		} else {
			$note_parts[] = 'ไม่สะสมข้ามปี (สูงสุด ' . rtrim(rtrim(number_format($claim, 1, '.', ''), '0'), '.') . ' วัน)';
		}

		return array(
			'type_key'      => $type_key,
			'type_label'    => (string)$rule['label'],
			'eligible'      => true,
			'claim'         => $claim,
			'cumulative'    => $cumulative,
			'max_total'     => round($max_total, 1),
			'max_carry'     => round($max_carry, 1),
			'service_start' => $svc_start,
			'service_as_of' => $svc_now,
			'note'          => implode(' · ', $note_parts),
		);
	}
}

if (!function_exists('mo_leave_policy_get_prior_transfer_used')) {
	/**
	 * Fetch prior-agency leave usage recorded on web_tkk6_category for a user in a fiscal year.
	 * @return array{rest:float, sick:float, personal:float}
	 */
	function mo_leave_policy_get_prior_transfer_used($db, $uid, $fiscal_year_be) {
		$out = array('rest' => 0.0, 'sick' => 0.0, 'personal' => 0.0);
		$uid_i = intval($uid);
		$yl = trim((string)$fiscal_year_be);
		if ($uid_i <= 0 || $yl === '') return $out;
		mo_leave_policy_ensure_schema($db);

		$tb_cat = defined('TB_TKK6_CAT') ? TB_TKK6_CAT : 'web_tkk6_category';
		$yl_e = mysql_real_escape_string($yl);
		$q = ($db && method_exists($db, 'select_query'))
			? @$db->select_query("SELECT prev_used_rest, prev_used_sick, prev_used_personal FROM `{$tb_cat}` WHERE cat='{$uid_i}' AND yearla='{$yl_e}' ORDER BY id ASC LIMIT 1")
			: @mysql_query("SELECT prev_used_rest, prev_used_sick, prev_used_personal FROM `{$tb_cat}` WHERE cat='{$uid_i}' AND yearla='{$yl_e}' ORDER BY id ASC LIMIT 1");
		$row = $q ? (($db && method_exists($db, 'fetch')) ? $db->fetch($q) : @mysql_fetch_assoc($q)) : false;
		if ($row) {
			$out['rest']     = max(0.0, round((float)($row['prev_used_rest'] ?? 0), 1));
			$out['sick']     = max(0.0, round((float)($row['prev_used_sick'] ?? 0), 1));
			$out['personal'] = max(0.0, round((float)($row['prev_used_personal'] ?? 0), 1));
		}
		return $out;
	}
}

if (!function_exists('mo_leave_policy_compute_prev_year_summary')) {
	/**
	 * Lookup a user's previous fiscal year (cumulative, claim, approved rest leave used + prev_used_rest).
	 */
	function mo_leave_policy_compute_prev_year_summary($db, $uid, $fiscal_year_be) {
		$uid_i = intval($uid);
		$prev_yr = (string)(intval($fiscal_year_be) - 1);
		$tb_cat  = defined('TB_TKK6_CAT') ? TB_TKK6_CAT : 'web_tkk6_category';
		$tb_tkk6 = defined('TB_TKK6') ? TB_TKK6 : 'web_tkk6';
		$py_e    = mysql_real_escape_string($prev_yr);

		$prev_cum = 0.0;
		$prev_claim = 0.0;
		$prev_transfer_rest = 0.0;
		$has_prev = false;

		$q_cat = @$db->select_query("SELECT cumulative, claim, prev_used_rest FROM `{$tb_cat}` WHERE cat='{$uid_i}' AND yearla='{$py_e}' ORDER BY id DESC LIMIT 1");
		$r_cat = $q_cat ? $db->fetch($q_cat) : false;
		if ($r_cat) {
			$has_prev = true;
			$prev_cum = (float)($r_cat['cumulative'] ?? 0);
			$prev_claim = (float)($r_cat['claim'] ?? 0);
			$prev_transfer_rest = (float)($r_cat['prev_used_rest'] ?? 0);
		}

		$q_used = @$db->select_query("SELECT COALESCE(SUM(numpoi), 0) AS used_days FROM `{$tb_tkk6}` WHERE cat='{$uid_i}' AND yearla='{$py_e}' AND la='พักผ่อน' AND comment1='อนุญาต'");
		$r_used = $q_used ? $db->fetch($q_used) : false;
		$prev_used_db = (float)($r_used['used_days'] ?? 0);

		return array(
			'prev_year'  => $prev_yr,
			'has_prev'   => $has_prev,
			'prev_cum'   => round($prev_cum, 1),
			'prev_claim' => round($prev_claim, 1),
			'prev_used'  => round($prev_used_db + $prev_transfer_rest, 1),
		);
	}
}

if (!function_exists('mo_leave_policy_auto_rollover_user')) {
	/**
	 * Auto-create (or refresh if not manually overridden when $refresh_auto=true) a user's
	 * web_tkk6_category row for $fiscal_year_be based on configured policy.
	 */
	function mo_leave_policy_auto_rollover_user($db, $user_row, $fiscal_year_be, $refresh_auto = false) {
		mo_leave_policy_ensure_schema($db);
		$uid = intval($user_row['id'] ?? 0);
		$fy  = trim((string)$fiscal_year_be);
		if ($uid <= 0 || $fy === '') return null;

		$tb_cat = defined('TB_TKK6_CAT') ? TB_TKK6_CAT : 'web_tkk6_category';
		$fy_e   = mysql_real_escape_string($fy);

		$q_ex = @$db->select_query("SELECT * FROM `{$tb_cat}` WHERE cat='{$uid}' AND yearla='{$fy_e}' ORDER BY id ASC LIMIT 1");
		$existing = $q_ex ? $db->fetch($q_ex) : false;
		if ($existing) {
			if (!$refresh_auto || !empty($existing['is_manual_override'])) {
				return $existing;
			}
		}

		$prev = mo_leave_policy_compute_prev_year_summary($db, $uid, $fy);
		$calc = mo_leave_policy_calc_entitlement($user_row, $fy, $prev['prev_cum'], $prev['prev_claim'], $prev['prev_used']);

		$now_ts = defined('TIMESTAMP') ? (string)TIMESTAMP : (string)time();
		$data = array(
			'yearla'             => $fy,
			'cat'                => (string)$uid,
			'category_name'      => (string)($user_row['category_name'] ?? ''),
			'working'            => (string)($user_row['working'] ?? ''),
			'cumulative'         => (string)$calc['cumulative'],
			'claim'              => (string)$calc['claim'],
			'is_manual_override' => '0',
			'update_date'        => $now_ts,
		);

		if ($existing && !empty($existing['id'])) {
			@$db->update_db($tb_cat, $data, " id='" . intval($existing['id']) . "' ");
			$existing['cumulative'] = $data['cumulative'];
			$existing['claim']      = $data['claim'];
			return $existing;
		}

		$data['post_date'] = $now_ts;
		@$db->add_db($tb_cat, $data);
		$q_new = @$db->select_query("SELECT * FROM `{$tb_cat}` WHERE cat='{$uid}' AND yearla='{$fy_e}' ORDER BY id DESC LIMIT 1");
		return ($q_new && ($nr = $db->fetch($q_new))) ? $nr : $data;
	}
}
