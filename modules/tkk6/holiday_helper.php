<?php
/**
 * Leave working-days & public holidays helper for modules/tkk6
 */

if (!function_exists('mo_tkk6_ensure_holidays_table')) {
	function mo_tkk6_ensure_holidays_table($db) {
		static $ensured = false;
		if ($ensured) {
			return true;
		}
		$sql = "CREATE TABLE IF NOT EXISTS `web_holidays` (
			`id` INT AUTO_INCREMENT PRIMARY KEY,
			`holiday_date` DATE NOT NULL UNIQUE,
			`title` VARCHAR(255) NOT NULL,
			`yearla` VARCHAR(10) NOT NULL DEFAULT '',
			`created_by` INT NOT NULL DEFAULT 0,
			`created_at` INT NOT NULL DEFAULT 0
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
		$ok = @mysql_query($sql);
		if ($ok) {
			$ensured = true;
		}
		return (bool)$ok;
	}
}

if (!function_exists('mo_tkk6_get_holidays_map')) {
	function mo_tkk6_get_holidays_map($db, $start_date = '', $end_date = '') {
		mo_tkk6_ensure_holidays_table($db);
		$where = array();
		$start_date = trim((string)$start_date);
		$end_date   = trim((string)$end_date);
		if ($start_date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $start_date)) {
			$where[] = "holiday_date >= '" . mysql_real_escape_string($start_date) . "'";
		}
		if ($end_date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $end_date)) {
			$where[] = "holiday_date <= '" . mysql_real_escape_string($end_date) . "'";
		}
		$sql = "SELECT holiday_date, title FROM web_holidays";
		if (!empty($where)) {
			$sql .= " WHERE " . implode(" AND ", $where);
		}
		$sql .= " ORDER BY holiday_date ASC";

		$map = array();
		$res = @mysql_query($sql);
		if ($res) {
			while ($row = @mysql_fetch_assoc($res)) {
				$d = (string)($row['holiday_date'] ?? '');
				if ($d !== '') {
					$map[$d] = (string)($row['title'] ?? '');
				}
			}
		}
		return $map;
	}
}

if (!function_exists('mo_tkk6_calc_working_days')) {
	function mo_tkk6_calc_working_days($date1, $date2, $raw_numpoi, $holidays_map = array()) {
		$raw = (float)$raw_numpoi;
		if ($raw > 0 && $raw < 1) {
			return round($raw, 1);
		}

		$d1_str = trim((string)$date1);
		$d2_str = trim((string)$date2);
		if ($d1_str === '' || $d2_str === '' || $d1_str === '0000-00-00' || $d2_str === '0000-00-00') {
			return round($raw, 1);
		}

		$ts1 = strtotime($d1_str);
		$ts2 = strtotime($d2_str);
		if ($ts1 === false || $ts2 === false || $ts2 < $ts1) {
			return round($raw, 1);
		}

		try {
			$start = new DateTime(date('Y-m-d', $ts1));
			$end   = new DateTime(date('Y-m-d', $ts2));
		} catch (Exception $e) {
			return round($raw, 1);
		}

		// Guard against absurdly wide date ranges
		$diff_days = (int)$start->diff($end)->days;
		if ($diff_days > 3660) {
			return round($raw, 1);
		}

		if (!is_array($holidays_map)) {
			$holidays_map = array();
		}

		$working_days = 0;
		$cur = clone $start;
		while ($cur <= $end) {
			$dow = (int)$cur->format('N'); // 6 = Saturday, 7 = Sunday
			$ymd = $cur->format('Y-m-d');
			if ($dow !== 6 && $dow !== 7 && !isset($holidays_map[$ymd])) {
				$working_days++;
			}
			$cur->modify('+1 day');
		}

		return round((float)$working_days, 1);
	}
}

if (!function_exists('mo_tkk6_calc_calendar_days')) {
	/**
	 * นับจำนวนวันรวมทุกวันตามปฏิทินตั้งแต่ $date1 ถึง $date2 (ไม่หักเสาร์-อาทิตย์และวันหยุดราชการ)
	 * กรณีลาครึ่งวัน ($fallback_numpoi > 0 && < 1) คืนค่าเดิม
	 */
	function mo_tkk6_calc_calendar_days($date1, $date2, $fallback_numpoi = 0) {
		$raw = (float)$fallback_numpoi;
		if ($raw > 0 && $raw < 1) {
			return round($raw, 1);
		}
		$d1 = trim((string)$date1);
		$d2 = trim((string)$date2);
		$ts1 = ($d1 !== '' && $d1 !== '0000-00-00') ? strtotime($d1) : false;
		$ts2 = ($d2 !== '' && $d2 !== '0000-00-00') ? strtotime($d2) : false;
		if ($ts1 === false || $ts2 === false) {
			return round($raw, 1);
		}
		if ($ts2 < $ts1) {
			$tmp = $ts1; $ts1 = $ts2; $ts2 = $tmp;
		}
		try {
			$start = new DateTime(date('Y-m-d', $ts1));
			$end   = new DateTime(date('Y-m-d', $ts2));
		} catch (Exception $e) {
			return round($raw, 1);
		}
		$diff_days = (int)$start->diff($end)->days;
		if ($diff_days > 3660) {
			return round($raw, 1);
		}
		return round((float)($diff_days + 1), 1);
	}
}

if (!function_exists('mo_tkk6_is_no_holiday_deduct')) {
	/**
	 * ตรวจว่าประเภทการลานี้ "ไม่หักวันหยุด" หรือไม่ (เช่น ลาคลอดบุตร)
	 */
	function mo_tkk6_is_no_holiday_deduct($la_type) {
		$t = trim((string)$la_type);
		return ($t !== '' && mb_strpos($t, 'คลอดบุตร', 0, 'UTF-8') !== false);
	}
}

if (!function_exists('mo_tkk6_calc_effective_days')) {
	/**
	 * คำนวณวันลาที่ใช้จริงตามระเบียบ:
	 * - ลาคลอดบุตร: ไม่หักวันหยุด (นับรวมทุกวันตามปฏิทิน)
	 * - ลาป่วย / ลากิจส่วนตัว / ลาพักผ่อน ฯลฯ: หักเสาร์-อาทิตย์ และวันหยุดราชการ
	 */
	function mo_tkk6_calc_effective_days($la_type, $date1, $date2, $fallback_numpoi = 0, $holidays_map = array()) {
		if (mo_tkk6_is_no_holiday_deduct($la_type)) {
			return mo_tkk6_calc_calendar_days($date1, $date2, $fallback_numpoi);
		}
		return mo_tkk6_calc_working_days($date1, $date2, $fallback_numpoi, $holidays_map);
	}
}

if (!function_exists('mo_tkk6_fmt_days')) {
	function mo_tkk6_fmt_days($v) {
		$f = round((float)$v, 1);
		return (abs($f - round($f)) < 0.001) ? (string)intval(round($f)) : rtrim(rtrim(number_format($f, 1, '.', ''), '0'), '.');
	}
}

if (!function_exists('mo_tkk6_mirror_holiday_to_year_db')) {
	/**
	 * Mirror a holiday entry into its matching Buddhist year database (e.g. 2027-01-01 -> year 2570 DB)
	 * when that year is configured in $GLOBALS['MO_YEARS'] and differs from the active year.
	 * Returns the target BE year string if mirrored, or '' otherwise.
	 */
	function mo_tkk6_mirror_holiday_to_year_db($h_date, $h_title, $h_year = '', $uid = 0, $now = 0) {
		$h_date = trim((string)$h_date);
		if (!preg_match('/^(\d{4})-\d{2}-\d{2}$/', $h_date, $m)) {
			return '';
		}
		$target_yr = (string)(intval($m[1]) + 543);
		$active_yr = defined('MO_ACTIVE_YEAR') ? (string)MO_ACTIVE_YEAR : '';
		if ($target_yr === '' || $target_yr === $active_yr) {
			return '';
		}
		$years = !empty($GLOBALS['MO_YEARS']) && is_array($GLOBALS['MO_YEARS']) ? $GLOBALS['MO_YEARS'] : array();
		if (!isset($years[$target_yr]) || !is_array($years[$target_yr])) {
			return '';
		}

		$rollover_file = dirname(dirname(__DIR__)) . '/includes/year_rollover.in.php';
		if (is_file($rollover_file)) {
			require_once $rollover_file;
		}
		if (!function_exists('mo_rollover_connect')) {
			return '';
		}

		$rc = mo_rollover_connect($years[$target_yr]);
		if (empty($rc['ok'])) {
			return '';
		}
		$conn = $rc['conn'];
		@mysqli_set_charset($conn, 'utf8mb4');

		$create_sql = "CREATE TABLE IF NOT EXISTS `web_holidays` (
			`id` INT AUTO_INCREMENT PRIMARY KEY,
			`holiday_date` DATE NOT NULL UNIQUE,
			`title` VARCHAR(255) NOT NULL,
			`yearla` VARCHAR(10) NOT NULL DEFAULT '',
			`created_by` INT NOT NULL DEFAULT 0,
			`created_at` INT NOT NULL DEFAULT 0
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
		$ok = @mysqli_query($conn, $create_sql);
		if ($ok) {
			$yl = trim((string)$h_year) !== '' ? trim((string)$h_year) : $target_yr;
			$d_e = mysqli_real_escape_string($conn, $h_date);
			$t_e = mysqli_real_escape_string($conn, (string)$h_title);
			$y_e = mysqli_real_escape_string($conn, $yl);
			$u_i = intval($uid);
			$n_i = intval($now) > 0 ? intval($now) : time();
			$sql = "INSERT INTO `web_holidays` (`holiday_date`, `title`, `yearla`, `created_by`, `created_at`) "
				. "VALUES ('{$d_e}', '{$t_e}', '{$y_e}', '{$u_i}', '{$n_i}') "
				. "ON DUPLICATE KEY UPDATE `title`=VALUES(`title`), `yearla`=VALUES(`yearla`)";
			$ok = (bool)@mysqli_query($conn, $sql);
		}
		@mysqli_close($conn);
		return $ok ? $target_yr : '';
	}
}

if (!function_exists('mo_tkk6_delete_holiday_from_year_db')) {
	/**
	 * Delete a holiday date from its matching Buddhist year database (when different from active year).
	 */
	function mo_tkk6_delete_holiday_from_year_db($h_date) {
		$h_date = trim((string)$h_date);
		if (!preg_match('/^(\d{4})-\d{2}-\d{2}$/', $h_date, $m)) {
			return '';
		}
		$target_yr = (string)(intval($m[1]) + 543);
		$active_yr = defined('MO_ACTIVE_YEAR') ? (string)MO_ACTIVE_YEAR : '';
		if ($target_yr === '' || $target_yr === $active_yr) {
			return '';
		}
		$years = !empty($GLOBALS['MO_YEARS']) && is_array($GLOBALS['MO_YEARS']) ? $GLOBALS['MO_YEARS'] : array();
		if (!isset($years[$target_yr]) || !is_array($years[$target_yr])) {
			return '';
		}

		$rollover_file = dirname(dirname(__DIR__)) . '/includes/year_rollover.in.php';
		if (is_file($rollover_file)) {
			require_once $rollover_file;
		}
		if (!function_exists('mo_rollover_connect')) {
			return '';
		}

		$rc = mo_rollover_connect($years[$target_yr]);
		if (empty($rc['ok'])) {
			return '';
		}
		$conn = $rc['conn'];
		$deleted = false;
		$qt = @mysqli_query($conn, "SHOW TABLES LIKE 'web_holidays'");
		if ($qt && @mysqli_num_rows($qt) > 0) {
			$d_e = mysqli_real_escape_string($conn, $h_date);
			$deleted = (bool)@mysqli_query($conn, "DELETE FROM `web_holidays` WHERE `holiday_date`='{$d_e}' LIMIT 1");
		}
		@mysqli_close($conn);
		return $deleted ? $target_yr : '';
	}
}

if (!function_exists('mo_tkk6_fiscal_year_be')) {
	/**
	 * คำนวณปีงบประมาณราชการไทย (พ.ศ.) อัตโนมัติจากวันที่ (เช่น date1 ของใบลา):
	 * - 1 ต.ค. – 31 ธ.ค. => ปี พ.ศ. + 1 (เช่น 24 ธ.ค. 2569 -> ปีงบประมาณ 2570)
	 * - 1 ม.ค. – 30 ก.ย. => ปี พ.ศ. เดิม (เช่น 15 ม.ค. 2570 -> ปีงบประมาณ 2570)
	 */
	function mo_tkk6_fiscal_year_be($date_str = '') {
		$tz_prev = @date_default_timezone_get();
		if ($tz_prev !== 'Asia/Bangkok') {
			@date_default_timezone_set('Asia/Bangkok');
		}
		try {
			$raw = trim((string)$date_str);
			$ts = ($raw !== '' && $raw !== '0000-00-00') ? @strtotime($raw) : false;
			if ($ts === false) {
				$ts = time();
			}
			$ce_yr = (int)date('Y', $ts);
			$month = (int)date('n', $ts);
			$be_yr = $ce_yr + 543;
			if ($month >= 10) {
				$be_yr += 1;
			}
			return (string)$be_yr;
		} finally {
			if ($tz_prev && $tz_prev !== 'Asia/Bangkok') {
				@date_default_timezone_set($tz_prev);
			}
		}
	}
}

if (!function_exists('mo_tkk6_is_system_checked')) {
	function mo_tkk6_is_system_checked($tkk6_row_or_laysen2) {
		$val = is_array($tkk6_row_or_laysen2)
			? (string)($tkk6_row_or_laysen2['laysen2'] ?? '')
			: (string)$tkk6_row_or_laysen2;
		return strtoupper(trim($val)) === 'SYSTEM';
	}
}

if (!function_exists('mo_tkk6_auto_route_after_system_check')) {
	/**
	 * เส้นทางส่งใบลาอัตโนมัติ (ตรวจสอบโดยระบบ — ข้ามขั้นตอนเจ้าหน้าที่วันลา):
	 * - บุคลากรในกลุ่มงานที่มี ผอ.กลุ่ม -> ส่งตรง ผอ.กลุ่มงานของผู้ขอลา (comment1 = 5 หรือ 6)
	 * - ผอ.กลุ่ม / รอง ผอ. / ผอ.โรงเรียน / กลุ่มที่ไม่มี ผอ.กลุ่ม -> ส่งตรง ผอ.สำนักงาน / รักษาการ (comment1 = 9 หรือ 10)
	 * - กรณี ผอ.สำนักงานลาเอง (Proxy) -> ส่งให้รักษาราชการแทน หรือ รอง ผอ. (comment1 = 7 หรือ 8)
	 * - Fallback ปลอดภัย: หากไม่พบผู้รับใดเลย ส่งเข้า Pool เจ้าหน้าที่วันลา (LA_POOL / LA_SCH)
	 *
	 * @param object $db
	 * @param array  $owner_user แถวจาก web_user ของผู้ขอลา
	 * @param string $mode 'general' (ลาป่วย/กิจ/คลอด) หรือ 'rest' (ลาพักผ่อน)
	 * @return array{category:string, comment1:string, laysen2:string, namecom:string, target_label:string, used_fallback:bool}
	 */
	function mo_tkk6_auto_route_after_system_check($db, $owner_user, $mode = 'general') {
		$is_rest   = ($mode === 'rest');
		$c_gd      = $is_rest ? '6' : '5';
		$c_dep     = $is_rest ? '8' : '7';
		$c_dir     = $is_rest ? '10' : '9';
		$c_pool    = $is_rest ? '4' : '3';
		$tb_user   = defined('TB_user') ? TB_user : 'web_user';

		$owner_id      = intval($owner_user['id'] ?? 0);
		$owner_is_gd   = ((string)($owner_user['odgroup'] ?? '') === '4' || (string)($owner_user['work'] ?? '') === '4');
		$owner_is_exec = in_array((string)($owner_user['work'] ?? ''), array('2', '3'), true);
		$owner_wg      = trim((string)($owner_user['working'] ?? ''));
		$owner_status  = (string)($owner_user['status'] ?? '');
		$user_ord_sql  = function_exists('mo_user_order_sql') ? mo_user_order_sql('', true) : 'id ASC';

		// 1) บุคลากรทั่วไปในกลุ่มงาน -> ส่งตรง ผอ.กลุ่มงานของผู้ขอลา
		if (!$owner_is_gd && !$owner_is_exec && $owner_status === '1' && $owner_wg !== '' && $owner_wg !== '0') {
			$wg_esc = mysql_real_escape_string($owner_wg);
			$q_gd = $db->select_query(
				"SELECT id, category_name FROM `{$tb_user}` "
				. "WHERE working='{$wg_esc}' AND (odgroup='4' OR work='4') AND status='1' AND id!='{$owner_id}' "
				. "ORDER BY {$user_ord_sql} LIMIT 1"
			);
			$gd = $q_gd ? $db->fetch($q_gd) : false;
			if ($gd && intval($gd['id'] ?? 0) > 0) {
				return array(
					'category'      => (string)intval($gd['id']),
					'comment1'      => $c_gd,
					'laysen2'       => 'SYSTEM',
					'namecom'       => 'ตรวจสอบโดยระบบ',
					'target_label'  => 'ผู้อำนวยการกลุ่ม (' . trim((string)$gd['category_name']) . ')',
					'used_fallback' => false,
				);
			}
		}

		// 2) ผอ.กลุ่ม / รอง ผอ. / ผอ.โรงเรียน / กลุ่มที่ไม่มี ผอ.กลุ่ม -> ส่งตรง ผอ.สำนักงาน หรือ รักษาราชการแทน
		if (function_exists('mo_active_director_target')) {
			$dir_tgt = mo_active_director_target($db);
			if (!empty($dir_tgt['id']) && intval($dir_tgt['id']) > 0 && intval($dir_tgt['id']) !== $owner_id) {
				$role_lbl = !empty($dir_tgt['is_acting']) ? 'รักษาราชการแทนผู้อำนวยการสำนักงาน' : 'ผู้อำนวยการสำนักงาน';
				return array(
					'category'      => (string)intval($dir_tgt['id']),
					'comment1'      => $c_dir,
					'laysen2'       => 'SYSTEM',
					'namecom'       => 'ตรวจสอบโดยระบบ',
					'target_label'  => $role_lbl . ' (' . trim((string)($dir_tgt['name'] ?? '')) . ')',
					'used_fallback' => false,
				);
			}
		}

		// 3) กรณีผู้ขอลาคือตัว ผอ.สำนักงานเอง (หรือยังหา ผอ.ไม่ได้) -> ส่งให้รักษาราชการแทน หรือ รอง ผอ.
		$q_alt = $db->select_query(
			"SELECT id, category_name, odpr, work FROM `{$tb_user}` "
			. "WHERE ((odpr='D2' AND status!='2') OR (work='3' AND status='1')) AND id!='{$owner_id}' "
			. "ORDER BY (CASE WHEN odpr='D2' THEN 0 ELSE 1 END) ASC, {$user_ord_sql} LIMIT 1"
		);
		$alt = $q_alt ? $db->fetch($q_alt) : false;
		if ($alt && intval($alt['id'] ?? 0) > 0) {
			$is_act = ((string)($alt['odpr'] ?? '') === 'D2');
			return array(
				'category'      => (string)intval($alt['id']),
				'comment1'      => $is_act ? $c_dir : $c_dep,
				'laysen2'       => 'SYSTEM',
				'namecom'       => 'ตรวจสอบโดยระบบ',
				'target_label'  => ($is_act ? 'รักษาราชการแทนผู้อำนวยการสำนักงาน' : 'รองผู้อำนวยการสำนักงาน') . ' (' . trim((string)$alt['category_name']) . ')',
				'used_fallback' => false,
			);
		}

		// 4) Fallback ปลอดภัยหากยังไม่ตั้งค่าผู้บังคับบัญชาในระบบ
		$pool_cat = function_exists('mo_tkk6_pool_for_user') ? mo_tkk6_pool_for_user($owner_user) : 'LA_POOL';
		return array(
			'category'      => $pool_cat,
			'comment1'      => $c_pool,
			'laysen2'       => 'SYSTEM',
			'namecom'       => 'ตรวจสอบโดยระบบ',
			'target_label'  => 'เจ้าหน้าที่วันลา',
			'used_fallback' => true,
		);
	}
}
