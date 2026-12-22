<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$__u_esc = mysql_real_escape_string((string)($_SESSION['user_user'] ?? ''));
$res_u = $db->select_query("SELECT * FROM `" . TB_user . "` WHERE username='{$__u_esc}' LIMIT 1");
$cur_u = $res_u ? $db->fetch($res_u) : array();
$actor_name = trim((string)($cur_u['category_name'] ?? $_SESSION['user_user'] ?? 'staff'));
$is_car_officer = (intval($cur_u['status'] ?? 0) === 1 && ((string)($cur_u['car'] ?? '') === '13' || (string)($cur_u['work'] ?? '') === '13'));

require_once dirname(__DIR__, 2) . '/includes/car_swap.in.php';
mo_car_ensure_swap_schema($db);

$today = date('Y-m-d');
$today_esc = mysql_real_escape_string($today);
$mo_msg = '';
$mo_err = '';

// จัดการสลับรถ/คนขับ และยกเลิกการอนุญาต (POST + CSRF + สิทธิ์เจ้าหน้าที่ยานพาหนะ)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$act = trim((string)($_POST['act'] ?? ''));
	if ($act === 'cancel_approval' || $act === 'swap_car') {
		if (!$is_car_officer) {
			$mo_err = 'เฉพาะเจ้าหน้าที่ยานพาหนะเท่านั้นที่สามารถดำเนินการนี้ได้';
		} elseif (!mo_form_token_ok('car_tabain_cancel', (string)($_POST['mo_token'] ?? ''))) {
			$mo_err = 'แบบฟอร์มหมดอายุหรือส่งซ้ำ กรุณาลองใหม่อีกครั้ง';
		} elseif ($act === 'swap_car') {
			$sw_res = mo_car_handle_swap_post($db, intval($cur_u['id'] ?? 0), $actor_name);
			if ($sw_res['ok']) {
				$mo_msg = $sw_res['msg'];
			} else {
				$mo_err = $sw_res['err'];
			}
		} else {
			$cn_res = mo_car_handle_cancel_post($db, $actor_name);
			if ($cn_res['ok']) {
				$mo_msg = $cn_res['msg'];
			} else {
				$mo_err = $cn_res['err'];
			}
		}
	}
}

$mo_token = mo_form_token_new('car_tabain_cancel');
$__swap_opts = $is_car_officer ? mo_car_active_options($db) : array('cars' => array(), 'drivers' => array());

$res_years = $db->select_query("SELECT * FROM `" . TB_YEARS_CAT . "` ORDER BY id DESC LIMIT 1");
$arr_years = $res_years ? $db->fetch($res_years) : array();
$cur_year = (string)($arr_years['name'] ?? '');
$cur_year_esc = mysql_real_escape_string($cur_year);

// ปฏิทินรายการจองรถยนต์ส่วนกลางรายเดือน
$cal_month = !empty($_GET['month']) ? max(1, min(12, intval($_GET['month']))) : intval(date('n'));
$cal_year  = (!empty($_GET['year']) && intval($_GET['year']) >= 2000) ? min(2100, intval($_GET['year'])) : intval(date('Y'));
$sel_date  = trim((string)($_GET['date'] ?? ''));
if ($sel_date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $sel_date)) {
	$sel_date = '';
}
$ym_start = sprintf('%04d-%02d-01', $cal_year, $cal_month);
$ym_end   = date('Y-m-t', strtotime($ym_start));
$day_counts = array();
$res_cal = $db->select_query(
	"SELECT date1, date2 FROM `" . TB_CAR . "` "
	. "WHERE comment1 NOT IN ('ไม่อนุญาต','ยกเลิก','ยกเลิกการอนุญาต') "
	. "AND date1 <= '" . mysql_real_escape_string($ym_end) . "' "
	. "AND date2 >= '" . mysql_real_escape_string($ym_start) . "'"
);
while ($res_cal && ($cr = $db->fetch($res_cal))) {
	$d1c = max($ym_start, trim((string)($cr['date1'] ?? '')));
	$d2c = min($ym_end, trim((string)($cr['date2'] ?? '')));
	$t1c = strtotime($d1c);
	$t2c = strtotime($d2c);
	if ($t1c && $t2c && $t2c >= $t1c) {
		for ($tc = $t1c; $tc <= $t2c; $tc += 86400) {
			$kc = date('Y-m-d', $tc);
			$day_counts[$kc] = ($day_counts[$kc] ?? 0) + 1;
		}
	}
}

// 1) รายการจองรถยนต์ส่วนกลางที่กำลังจะถึง (หรือกรองตามวันที่เมื่อคลิกปฏิทิน)
if ($sel_date !== '') {
	$sd_esc = mysql_real_escape_string($sel_date);
	$upcoming_where = "date1 <= '{$sd_esc}' AND (CASE WHEN TRIM(COALESCE(date2,'')) <> '' AND date2 <> '0000-00-00' THEN date2 ELSE date1 END) >= '{$sd_esc}'";
} else {
	$upcoming_where = "(CASE WHEN TRIM(COALESCE(date2,'')) <> '' AND date2 <> '0000-00-00' THEN date2 ELSE date1 END) >= '{$today_esc}'";
}
$upcoming_rows = array();
$res_up = $db->select_query(
	"SELECT id, category, cat, topic, na, date1, time1, date2, time2, tabain, driver, orig_tabain, orig_driver, swap_count, name, comment1, cancel_reason "
	. "FROM `" . TB_CAR . "` "
	. "WHERE {$upcoming_where} "
	. "ORDER BY date1 ASC, time1 ASC, id ASC"
);
$lookup_uids = array();
while ($res_up && ($r = $db->fetch($res_up))) {
	$upcoming_rows[] = $r;
	$c_raw = trim((string)($r['category'] ?? ''));
	if (ctype_digit($c_raw) && intval($c_raw) > 0) $lookup_uids[intval($c_raw)] = intval($c_raw);
}

// 1.5) รายการที่รอดำเนินการทั้งหมด (ยังไม่ อนุญาต/ไม่อนุญาต/ยกเลิก)
$pending_where = "COALESCE(comment1,'') NOT IN ('อนุญาต','ไม่อนุญาต','ยกเลิก','ยกเลิกการอนุญาต','ส่งคืน')" . ($cur_year !== '' ? " AND year='{$cur_year_esc}'" : '');
$pending_rows = array();
$res_pend = $db->select_query(
	"SELECT id, category, cat, topic, na, date1, time1, date2, time2, tabain, driver, orig_tabain, orig_driver, swap_count, name, comment1, cancel_reason "
	. "FROM `" . TB_CAR . "` "
	. "WHERE {$pending_where} "
	. "ORDER BY date1 ASC, time1 ASC, id DESC"
);
while ($res_pend && ($r = $db->fetch($res_pend))) {
	$pending_rows[] = $r;
	$c_raw = trim((string)($r['category'] ?? ''));
	if (ctype_digit($c_raw) && intval($c_raw) > 0) $lookup_uids[intval($c_raw)] = intval($c_raw);
}

// 2) รายการจองรถยนต์ทั้งหมด (10 แถวต่อหน้า + ปุ่มถัดไป)
$limit = 10;
$page = max(1, intval($_GET['page'] ?? 1));
$all_where = ($cur_year !== '' ? "year='{$cur_year_esc}'" : "1=1");
$total_rows = intval($db->num_rows(TB_CAR, 'id', $all_where));
$total_pages = max(1, (int)ceil($total_rows / $limit));
if ($page > $total_pages) $page = $total_pages;
$goto = ($page - 1) * $limit;

$all_rows = array();
$res_all = $db->select_query(
	"SELECT id, category, cat, topic, na, date1, time1, date2, time2, tabain, driver, orig_tabain, orig_driver, swap_count, name, comment1, cancel_reason "
	. "FROM `" . TB_CAR . "` "
	. "WHERE {$all_where} "
	. "ORDER BY id DESC LIMIT {$goto}, {$limit}"
);
while ($res_all && ($r = $db->fetch($res_all))) {
	$all_rows[] = $r;
	$c_raw = trim((string)($r['category'] ?? ''));
	if (ctype_digit($c_raw) && intval($c_raw) > 0) $lookup_uids[intval($c_raw)] = intval($c_raw);
}

$user_name_map = array();
if (!empty($lookup_uids)) {
	$in_uids = implode(',', array_values($lookup_uids));
	$q_un = $db->select_query("SELECT id, category_name FROM `" . TB_user . "` WHERE id IN ({$in_uids})");
	while ($q_un && ($ur = $db->fetch($q_un))) {
		$user_name_map[intval($ur['id'])] = trim((string)($ur['category_name'] ?? ''));
	}
}
$db->closedb();

$th_m_short = array(1=>'ม.ค.',2=>'ก.พ.',3=>'มี.ค.',4=>'เม.ย.',5=>'พ.ค.',6=>'มิ.ย.',7=>'ก.ค.',8=>'ส.ค.',9=>'ก.ย.',10=>'ต.ค.',11=>'พ.ย.',12=>'ธ.ค.');
$fmt_th_date = function($d) use ($th_m_short) {
	$d = trim((string)$d);
	$ts = ($d !== '' && $d !== '0000-00-00') ? strtotime($d) : false;
	if (!$ts) return '-';
	return intval(date('j', $ts)) . ' ' . $th_m_short[intval(date('n', $ts))] . ' ' . (intval(date('Y', $ts)) + 543);
};

$fmt_car_step = function($row) use ($user_name_map) {
	$st = trim((string)($row['comment1'] ?? ''));
	$c_raw = trim((string)($row['category'] ?? ''));
	$c_uid = ctype_digit($c_raw) ? intval($c_raw) : 0;
	$holder = ($c_uid > 0 && !empty($user_name_map[$c_uid])) ? $user_name_map[$c_uid] : '';

	if ($st === 'อนุญาต') return array('อนุญาตแล้ว', 'text-bg-success');
	if ($st === 'ไม่อนุญาต') return array('ไม่อนุญาต', 'text-bg-danger');
	if ($st === 'ยกเลิก' || $st === 'ยกเลิกการอนุญาต') return array('ยกเลิกแล้ว', 'text-bg-danger');
	if ($st === 'ส่งคืน') return array('ส่งคืนแก้ไข', 'text-bg-secondary');
	if ($st === '5') return array('เสนอ ผอ.กลุ่ม' . ($holder !== '' ? ' (' . $holder . ')' : ''), 'text-bg-warning text-dark');
	if ($st === '7') return array('เสนอ รอง ผอ.เขต' . ($holder !== '' ? ' (' . $holder . ')' : ''), 'text-bg-info text-dark');
	if ($st === '9') return array('เสนอ ผอ.เขต' . ($holder !== '' ? ' (' . $holder . ')' : ''), 'text-bg-primary');
	if ($holder !== '') return array('รอ ' . $holder . ' พิจารณา', 'text-bg-warning text-dark');
	if ($st === 'B') return array('เสนอ ผอ.กลุ่ม', 'text-bg-warning text-dark');
	return array('รอดำเนินการ', 'text-bg-warning text-dark');
};

$render_car_rows = function($list, $start_no = 1) use ($fmt_th_date, $fmt_car_step, $is_car_officer, $today) {
	$rk = $start_no;
	foreach ($list as $row) {
		$cid = intval($row['id'] ?? 0);
		$topic = trim((string)($row['topic'] ?? ''));
		$na = trim((string)($row['na'] ?? ''));
		$d1 = trim((string)($row['date1'] ?? ''));
		$d2 = trim((string)($row['date2'] ?? ''));
		$d_end = ($d2 !== '' && $d2 !== '0000-00-00') ? $d2 : $d1;
		$d_lbl = ($d1 !== '' && $d2 !== '' && $d1 !== $d2)
			? ($fmt_th_date($d1) . ' - ' . $fmt_th_date($d2))
			: $fmt_th_date($d1 !== '' ? $d1 : $d2);
		$t_str = trim((string)($row['time1'] ?? ''));
		if (trim((string)($row['time2'] ?? '')) !== '') $t_str .= '–' . trim((string)$row['time2']);
		list($step_lbl, $step_cls) = $fmt_car_step($row);
		$st = trim((string)($row['comment1'] ?? ''));
		$is_approved = ($st === 'อนุญาต');
		$is_cancelled = ($st === 'ยกเลิก' || $st === 'ยกเลิกการอนุญาต');
		$can_manage = ($is_car_officer && $is_approved && ($d_end === '' || $d_end >= $today));
		$cur_tb = trim((string)($row['tabain'] ?? ''));
		$cur_drv = trim((string)($row['driver'] ?? ''));
		$orig_tb = trim((string)($row['orig_tabain'] ?? ''));
		$orig_drv = trim((string)($row['orig_driver'] ?? ''));
		$swap_cnt = intval($row['swap_count'] ?? 0);
		$swap_payload = json_encode(array(
			'id' => $cid,
			'topic' => $topic !== '' ? $topic : ('รายการ #' . $cid),
			'tabain' => $cur_tb,
			'driver' => $cur_drv,
			'orig_tabain' => $orig_tb,
			'orig_driver' => $orig_drv,
			'swap_count' => $swap_cnt,
		), JSON_UNESCAPED_UNICODE);
		?>
		<tr>
			<td class="text-center text-muted fw-semibold"><?= $rk++; ?></td>
			<td class="text-center text-nowrap"><?= htmlspecialchars($d_lbl, ENT_QUOTES, 'UTF-8'); ?></td>
			<td class="text-center text-nowrap"><?= htmlspecialchars($t_str ?: '-', ENT_QUOTES, 'UTF-8'); ?></td>
			<td class="text-center fw-semibold text-primary">
				<?= htmlspecialchars($cur_tb !== '' ? $cur_tb : '-', ENT_QUOTES, 'UTF-8'); ?>
				<?php if ($swap_cnt > 0 && $orig_tb !== '' && $orig_tb !== $cur_tb): ?>
					<div class="text-muted fw-normal" style="font-size:0.74rem;">เดิม: <?= htmlspecialchars($orig_tb, ENT_QUOTES, 'UTF-8'); ?></div>
				<?php endif; ?>
			</td>
			<td>
				<?= htmlspecialchars($cur_drv !== '' ? $cur_drv : '-', ENT_QUOTES, 'UTF-8'); ?>
				<?php if ($swap_cnt > 0 && $orig_drv !== '' && $orig_drv !== $cur_drv): ?>
					<div class="text-muted" style="font-size:0.74rem;">เดิม: <?= htmlspecialchars($orig_drv, ENT_QUOTES, 'UTF-8'); ?></div>
				<?php endif; ?>
			</td>
			<td>
				<a href="javascript:NewWindow('popup2.php?name=car&file=readcar&id=<?= $cid; ?>','acepopup','1024','720','center','front');" class="text-decoration-none fw-semibold <?= $is_cancelled ? 'text-muted text-decoration-line-through' : 'text-dark'; ?>">
					<?= htmlspecialchars($topic !== '' ? $topic : '(ไม่ระบุเรื่อง)', ENT_QUOTES, 'UTF-8'); ?>
				</a>
				<?php if ($swap_cnt > 0): ?>
					<span class="badge text-bg-warning text-dark ms-1">⇄ สลับ<?= $swap_cnt > 1 ? ' ×' . $swap_cnt : ''; ?></span>
				<?php endif; ?>
				<?php if ($na !== ''): ?>
					<div class="text-muted" style="font-size:0.78rem;">ณ <?= htmlspecialchars($na, ENT_QUOTES, 'UTF-8'); ?></div>
				<?php endif; ?>
				<?php if ($is_cancelled && trim((string)($row['cancel_reason'] ?? '')) !== ''): ?>
					<div class="text-danger mt-1" style="font-size:0.78rem;">เหตุผลที่ยกเลิก: <?= htmlspecialchars(trim((string)$row['cancel_reason']), ENT_QUOTES, 'UTF-8'); ?></div>
				<?php endif; ?>
			</td>
			<td><?= htmlspecialchars(trim((string)($row['name'] ?? '-')) ?: '-', ENT_QUOTES, 'UTF-8'); ?></td>
			<td class="text-center"><span class="badge rounded-pill <?= $step_cls; ?>"><?= htmlspecialchars($step_lbl, ENT_QUOTES, 'UTF-8'); ?></span></td>
			<td class="text-center">
				<?php if ($can_manage): ?>
					<div class="d-flex flex-wrap justify-content-center gap-1">
						<button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 fw-semibold" title="สลับรถ/คนขับ" onclick='moOpenCarSwapModal(<?= htmlspecialchars($swap_payload, ENT_QUOTES, "UTF-8"); ?>)'>⇄ สลับ</button>
						<button type="button" class="btn btn-outline-danger btn-sm py-0 px-2" title="ยกเลิกการอนุญาต" onclick="moOpenCarCancelModal(<?= $cid; ?>, <?= htmlspecialchars(json_encode($topic !== '' ? $topic : 'รายการ #' . $cid, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>)">ยกเลิก</button>
					</div>
				<?php else: ?>
					<span class="text-muted">—</span>
				<?php endif; ?>
			</td>
		</tr>
		<?php
	}
};
?>
<div class="container-xl py-3 px-2 px-md-3">
	<?php
	mo_ui_page_header(
		'🚗 ทะเบียนจองรถยนต์ทั้งหมด',
		'ติดตามสถานะคำขอจองรถยนต์ที่กำลังจะถึงและรายการจองรถยนต์ทั้งหมด (ปี ' . ($cur_year !== '' ? $cur_year : '-') . ')',
		array(
			array('label' => '← ศูนย์จัดการยานพาหนะ', 'href' => '?name=car&file=officer_home', 'class' => 'btn-outline-secondary'),
			array('label' => '🚗 + จองรถยนต์ส่วนกลาง', 'href' => '?name=car&file=add&op=car_add', 'class' => 'btn-primary'),
		)
	);
	mo_ui_alert($mo_msg, 'success');
	mo_ui_alert($mo_err, 'danger');
	?>

	<!-- ปฏิทินรายการจองรถยนต์ส่วนกลาง -->
	<?php
	$th_m_full = array(1=>'มกราคม',2=>'กุมภาพันธ์',3=>'มีนาคม',4=>'เมษายน',5=>'พฤษภาคม',6=>'มิถุนายน',7=>'กรกฎาคม',8=>'สิงหาคม',9=>'กันยายน',10=>'ตุลาคม',11=>'พฤศจิกายน',12=>'ธันวาคม');
	$prev_ts = mktime(0, 0, 0, $cal_month - 1, 1, $cal_year);
	$next_ts = mktime(0, 0, 0, $cal_month + 1, 1, $cal_year);
	$prev_m  = intval(date('n', $prev_ts));
	$prev_y  = intval(date('Y', $prev_ts));
	$next_m  = intval(date('n', $next_ts));
	$next_y  = intval(date('Y', $next_ts));
	$days_in_month = intval(date('t', strtotime($ym_start)));
	$first_wday    = intval(date('w', strtotime($ym_start)));
	?>
	<div class="card border shadow-sm overflow-hidden mb-4" style="border-radius:14px;">
		<div class="card-header bg-light fw-bold small d-flex flex-wrap align-items-center justify-content-between gap-2">
			<span>📅 ปฏิทินรายการจองรถยนต์ส่วนกลาง</span>
			<div class="d-flex align-items-center gap-2">
				<a href="?name=car&amp;file=tabaincar&amp;op=car_read&amp;month=<?= $prev_m; ?>&amp;year=<?= $prev_y; ?>" class="btn btn-outline-secondary btn-sm py-0 px-2">&lsaquo;</a>
				<span class="fw-bold text-primary"><?= $th_m_full[$cal_month] . ' ' . ($cal_year + 543); ?></span>
				<a href="?name=car&amp;file=tabaincar&amp;op=car_read&amp;month=<?= $next_m; ?>&amp;year=<?= $next_y; ?>" class="btn btn-outline-secondary btn-sm py-0 px-2">&rsaquo;</a>
				<?php if ($sel_date !== ''): ?>
					<a href="?name=car&amp;file=tabaincar&amp;op=car_read&amp;month=<?= $cal_month; ?>&amp;year=<?= $cal_year; ?>" class="btn btn-outline-primary btn-sm py-0 px-2">ดูทั้งหมด</a>
				<?php endif; ?>
			</div>
		</div>
		<div class="card-body p-2 p-md-3 table-responsive">
			<table class="table table-bordered text-center align-middle mb-0 small" style="table-layout:fixed;min-width:520px;">
				<thead class="table-light">
					<tr>
						<th class="text-danger">อา.</th>
						<th>จ.</th>
						<th>อ.</th>
						<th>พ.</th>
						<th>พฤ.</th>
						<th>ศ.</th>
						<th class="text-primary">ส.</th>
					</tr>
				</thead>
				<tbody>
				<?php
				$cell = 0;
				echo '<tr>';
				for ($i = 0; $i < $first_wday; $i++) {
					echo '<td class="bg-light-subtle"></td>';
					$cell++;
				}
				for ($d = 1; $d <= $days_in_month; $d++) {
					if ($cell > 0 && $cell % 7 === 0) {
						echo '</tr><tr>';
					}
					$ymd = sprintf('%04d-%02d-%02d', $cal_year, $cal_month, $d);
					$cnt = $day_counts[$ymd] ?? 0;
					$is_today = ($ymd === $today);
					$is_sel   = ($ymd === $sel_date);
					$td_cls   = $is_sel ? 'table-primary' : ($is_today ? 'table-warning' : '');
					echo '<td class="' . $td_cls . ' p-1" style="height:56px;vertical-align:top;">';
					echo '<a href="?name=car&amp;file=tabaincar&amp;op=car_read&amp;date=' . $ymd . '&amp;month=' . $cal_month . '&amp;year=' . $cal_year . '" class="d-block text-decoration-none text-dark h-100">';
					echo '<div class="fw-semibold">' . $d . '</div>';
					if ($cnt > 0) {
						echo '<span class="badge rounded-pill text-bg-info text-dark" style="font-size:10.5px;">' . $cnt . ' คิว</span>';
					}
					echo '</a></td>';
					$cell++;
				}
				while ($cell % 7 !== 0) {
					echo '<td class="bg-light-subtle"></td>';
					$cell++;
				}
				echo '</tr>';
				?>
				</tbody>
			</table>
		</div>
	</div>

	<!-- ส่วนที่ 1: รายการจองรถยนต์ส่วนกลางที่กำลังจะถึง (แสดงทั้งหมด) -->
	<div class="card border shadow-sm overflow-hidden mb-4" style="border-radius:14px;">
		<div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
			<h6 class="mb-0 fw-bold text-dark">
				📅 <?= $sel_date !== '' ? ('รายการจองรถยนต์ส่วนกลาง วันที่ ' . htmlspecialchars($fmt_th_date($sel_date), ENT_QUOTES, 'UTF-8')) : 'รายการจองรถยนต์ส่วนกลางที่กำลังจะถึง'; ?>
				(<?= number_format(count($upcoming_rows)); ?> รายการ)
			</h6>
			<span class="text-muted small">แสดงทุกรายการตั้งแต่วันนี้เป็นต้นไป พร้อมสถานะขั้นตอนปัจจุบัน</span>
		</div>
		<div class="table-responsive">
			<table class="table table-hover table-striped table-bordered align-middle mb-0 small">
				<thead class="table-primary">
					<tr>
						<th class="text-center" style="width:48px;">ที่</th>
						<th class="text-center" style="width:150px;">วันที่ใช้รถ</th>
						<th class="text-center" style="width:110px;">เวลา</th>
						<th class="text-center" style="width:130px;">ทะเบียนรถ</th>
						<th style="width:140px;">พนักงานขับรถ</th>
						<th style="min-width:210px;">เรื่อง / สถานที่</th>
						<th style="width:140px;">ผู้จองรถ</th>
						<th class="text-center" style="width:155px;">สถานะ (ถึงขั้นไหนแล้ว)</th>
						<th class="text-center" style="width:135px;">จัดการ</th>
					</tr>
				</thead>
				<tbody>
					<?php if (empty($upcoming_rows)): ?>
						<tr><td colspan="9" class="text-center text-muted py-4">ยังไม่มีรายการจองรถยนต์ส่วนกลางที่กำลังจะถึง</td></tr>
					<?php else: ?>
						<?php $render_car_rows($upcoming_rows, 1); ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
	</div>

	<!-- ส่วนที่ 2: รายการที่รอดำเนินการทั้งหมด -->
	<div class="card border shadow-sm overflow-hidden mb-4" style="border-radius:14px;">
		<div class="card-header bg-warning bg-opacity-10 border-bottom py-3 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
			<h6 class="mb-0 fw-bold text-dark">⏳ รายการที่รอดำเนินการทั้งหมด (<?= number_format(count($pending_rows)); ?> รายการ)</h6>
			<span class="text-muted small">คำขอจองรถยนต์ที่อยู่ระหว่างการเสนอ/พิจารณา</span>
		</div>
		<div class="table-responsive">
			<table class="table table-hover table-striped table-bordered align-middle mb-0 small">
				<thead class="table-warning">
					<tr>
						<th class="text-center" style="width:48px;">ที่</th>
						<th class="text-center" style="width:150px;">วันที่ใช้รถ</th>
						<th class="text-center" style="width:110px;">เวลา</th>
						<th class="text-center" style="width:130px;">ทะเบียนรถ</th>
						<th style="width:140px;">พนักงานขับรถ</th>
						<th style="min-width:210px;">เรื่อง / สถานที่</th>
						<th style="width:140px;">ผู้จองรถ</th>
						<th class="text-center" style="width:155px;">สถานะ (ถึงขั้นไหนแล้ว)</th>
						<th class="text-center" style="width:135px;">จัดการ</th>
					</tr>
				</thead>
				<tbody>
					<?php if (empty($pending_rows)): ?>
						<tr><td colspan="9" class="text-center text-muted py-4">ไม่มีรายการจองรถยนต์ที่รอดำเนินการ</td></tr>
					<?php else: ?>
						<?php $render_car_rows($pending_rows, 1); ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
	</div>

	<!-- ส่วนที่ 3: รายการจองรถยนต์ทั้งหมด (แสดงหน้าละ 10 แถว + ปุ่มถัดไป) -->
	<div class="card border shadow-sm overflow-hidden mb-3" style="border-radius:14px;">
		<div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
			<div>
				<h6 class="mb-0 fw-bold text-dark">📚 รายการจองรถยนต์ทั้งหมด (<?= number_format($total_rows); ?> รายการ)</h6>
				<div class="text-muted small">แสดงหน้าละ 10 รายการ (หน้า <?= $page; ?> / <?= $total_pages; ?>)</div>
			</div>
			<a href="export_car_excel.php?mode=all" class="btn btn-success btn-sm fw-semibold">📊 ส่งออก Excel ทั้งหมด</a>
		</div>
		<div class="table-responsive">
			<table class="table table-hover table-striped table-bordered align-middle mb-0 small">
				<thead class="table-light">
					<tr>
						<th class="text-center" style="width:48px;">ที่</th>
						<th class="text-center" style="width:150px;">วันที่ใช้รถ</th>
						<th class="text-center" style="width:110px;">เวลา</th>
						<th class="text-center" style="width:130px;">ทะเบียนรถ</th>
						<th style="width:140px;">พนักงานขับรถ</th>
						<th style="min-width:210px;">เรื่อง / สถานที่</th>
						<th style="width:140px;">ผู้จองรถ</th>
						<th class="text-center" style="width:155px;">สถานะ</th>
						<th class="text-center" style="width:135px;">จัดการ</th>
					</tr>
				</thead>
				<tbody>
					<?php if (empty($all_rows)): ?>
						<tr><td colspan="9" class="text-center text-muted py-4">ยังไม่มีรายการจองรถยนต์</td></tr>
					<?php else: ?>
						<?php $render_car_rows($all_rows, $goto + 1); ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php if ($total_pages > 1): ?>
		<div class="card-footer bg-white border-top py-2 px-3">
			<?php mo_ui_pagination($page, $total_pages, '?name=car&file=tabaincar&op=car_read'); ?>
		</div>
		<?php endif; ?>
	</div>
</div>

<?php
if ($is_car_officer) {
	mo_car_render_swap_modal('?name=car&file=tabaincar&op=car_read', $mo_token, $__swap_opts['cars'], $__swap_opts['drivers']);
	mo_car_render_cancel_modal('?name=car&file=tabaincar&op=car_read', $mo_token);
}
?>
