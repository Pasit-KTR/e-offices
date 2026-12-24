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
