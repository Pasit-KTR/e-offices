<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$__u_esc = mysql_real_escape_string((string)($_SESSION['user_user'] ?? ''));
$res_u   = $db->select_query("SELECT id, category_name, work, car, status FROM " . TB_user . " WHERE username='{$__u_esc}' LIMIT 1");
$cur_u   = $res_u ? $db->fetch($res_u) : array();
$uid     = intval($cur_u['id'] ?? 0);

$cal_month = !empty($_GET['month']) ? max(1, min(12, intval($_GET['month']))) : intval(date('n'));
$cal_year  = (!empty($_GET['year']) && intval($_GET['year']) >= 2000) ? min(2100, intval($_GET['year'])) : intval(date('Y'));
$sel_date  = trim((string)($_GET['date'] ?? ''));
if ($sel_date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $sel_date)) {
	$sel_date = '';
}

$ym_start = sprintf('%04d-%02d-01', $cal_year, $cal_month);
$ym_end   = date('Y-m-t', strtotime($ym_start));

// นับจำนวนการจองในแต่ละวันของเดือนที่เลือก (จาก TB_CAR ที่ยังไม่ถูกยกเลิก/ไม่อนุญาต)
$day_counts = array();
$res_cal = $db->select_query(
	"SELECT date1, date2 FROM `" . TB_CAR . "` "
	. "WHERE comment1 NOT IN ('ไม่อนุญาต','ยกเลิก') "
	. "AND date1 <= '" . mysql_real_escape_string($ym_end) . "' "
	. "AND date2 >= '" . mysql_real_escape_string($ym_start) . "'"
);
while ($res_cal && ($cr = $db->fetch($res_cal))) {
	$d1 = max($ym_start, trim((string)($cr['date1'] ?? '')));
	$d2 = min($ym_end, trim((string)($cr['date2'] ?? '')));
	$t1 = strtotime($d1);
	$t2 = strtotime($d2);
	if ($t1 && $t2 && $t2 >= $t1) {
		for ($t = $t1; $t <= $t2; $t += 86400) {
			$k = date('Y-m-d', $t);
			$day_counts[$k] = ($day_counts[$k] ?? 0) + 1;
		}
	}
}

// รายการจองของฉัน
$limit = 10;
$page  = max(1, intval($_GET['page'] ?? 1));
$my_where = $uid > 0 ? "(cat='{$uid}' OR category='{$uid}')" : "1=0";
$q_my_cnt = @mysql_query("SELECT COUNT(*) AS cnt FROM `" . TB_CAR . "` WHERE {$my_where}");
$total_rows = ($q_my_cnt && ($r_cnt = @mysql_fetch_assoc($q_my_cnt))) ? intval($r_cnt['cnt']) : 0;
$total_pages = max(1, (int)ceil($total_rows / $limit));
if ($page > $total_pages) $page = $total_pages;
$goto = ($page - 1) * $limit;

$my_rows = array();
if ($uid > 0) {
	$res_my = $db->select_query(
		"SELECT id, topic, na, date1, time1, date2, time2, tabain, driver, name, comment1 "
		. "FROM `" . TB_CAR . "` WHERE {$my_where} "
		. "ORDER BY date1 DESC, id DESC LIMIT {$goto}, {$limit}"
	);
	while ($res_my && ($r = $db->fetch($res_my))) {
		$my_rows[] = $r;
	}
}

// รายการจองรถยนต์ส่วนกลางของสำนักงาน (กรองตามวันที่เมื่อคลิกปฏิทิน หรือแสดงรายการล่าสุด/กำลังจะถึง)
$off_limit = 10;
$off_where = "comment1 NOT IN ('ไม่อนุญาต','ยกเลิก')";
if ($sel_date !== '') {
	$sd_esc = mysql_real_escape_string($sel_date);
	$off_where .= " AND date1 <= '{$sd_esc}' AND date2 >= '{$sd_esc}'";
} else {
	$today_esc = mysql_real_escape_string(date('Y-m-d'));
	$off_where .= " AND date2 >= '{$today_esc}'";
}
$q_off_cnt = @mysql_query("SELECT COUNT(*) AS cnt FROM `" . TB_CAR . "` WHERE {$off_where}");
$off_total = ($q_off_cnt && ($r_oc = @mysql_fetch_assoc($q_off_cnt))) ? intval($r_oc['cnt']) : 0;
$off_pages = max(1, (int)ceil($off_total / $off_limit));
$off_page  = max(1, min($off_pages, intval($_GET['off_page'] ?? 1)));
$off_goto  = ($off_page - 1) * $off_limit;

$office_rows = array();
$res_off = $db->select_query(
	"SELECT id, topic, na, date1, time1, date2, time2, tabain, driver, name, comment1 "
	. "FROM `" . TB_CAR . "` WHERE {$off_where} "
	. "ORDER BY date1 ASC, time1 ASC, id ASC LIMIT {$off_goto}, {$off_limit}"
);
while ($res_off && ($r = $db->fetch($res_off))) {
	$office_rows[] = $r;
}
$db->closedb();

$th_m_full  = array(1=>'มกราคม',2=>'กุมภาพันธ์',3=>'มีนาคม',4=>'เมษายน',5=>'พฤษภาคม',6=>'มิถุนายน',7=>'กรกฎาคม',8=>'สิงหาคม',9=>'กันยายน',10=>'ตุลาคม',11=>'พฤศจิกายน',12=>'ธันวาคม');
$th_m_short = array(1=>'ม.ค.',2=>'ก.พ.',3=>'มี.ค.',4=>'เม.ย.',5=>'พ.ค.',6=>'มิ.ย.',7=>'ก.ค.',8=>'ส.ค.',9=>'ก.ย.',10=>'ต.ค.',11=>'พ.ย.',12=>'ธ.ค.');
$fmt_th_date = function ($d) use ($th_m_short) {
	$d = trim((string)$d);
	$ts = ($d !== '' && $d !== '0000-00-00') ? strtotime($d) : false;
	if (!$ts) return '-';
	return intval(date('j', $ts)) . ' ' . $th_m_short[intval(date('n', $ts))] . ' ' . (intval(date('Y', $ts)) + 543);
};
$fmt_status = function ($raw) {
	$s = trim((string)$raw);
	if ($s === 'อนุญาต') return array('อนุญาต', 'text-bg-success');
	if ($s === 'ไม่อนุญาต' || $s === 'ยกเลิก') return array($s, 'text-bg-danger');
	if ($s === 'ส่งคืน') return array('ส่งคืน', 'text-bg-secondary');
	if ($s === 'B') return array('เสนอ ผอ.กลุ่ม', 'text-bg-warning text-dark');
	return array('รออนุมัติ', 'text-bg-warning text-dark');
};

$prev_ts = mktime(0, 0, 0, $cal_month - 1, 1, $cal_year);
$next_ts = mktime(0, 0, 0, $cal_month + 1, 1, $cal_year);
$prev_m  = intval(date('n', $prev_ts));
$prev_y  = intval(date('Y', $prev_ts));
$next_m  = intval(date('n', $next_ts));
$next_y  = intval(date('Y', $next_ts));
$days_in_month = intval(date('t', strtotime($ym_start)));
$first_wday    = intval(date('w', strtotime($ym_start))); // 0 = Sun
$today_ymd     = date('Y-m-d');
?>
<div class="container-xl py-3 px-2 px-md-3">
<?php
mo_ui_page_header(
	'ระบบจองรถยนต์ส่วนกลาง',
	'ตรวจสอบตารางการใช้รถยนต์ส่วนกลางและยื่นคำขอจองรถยนต์ออนไลน์',
	array(
		array('label' => '← กลับหน้าแรก', 'href' => 'index.php', 'class' => 'btn-outline-secondary'),
	)
);
?>

	<!-- ปุ่มจองรถยนต์ส่วนกลางเด่นชัด -->
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div class="small text-muted">คลิกวันที่ในปฏิทินเพื่อดูรายการใช้รถของวันนั้น หรือกดปุ่มด้านขวาเพื่อจองรถยนต์ส่วนกลาง</div>
		<a href="?name=car&amp;file=add&amp;op=car_add" class="btn btn-primary text-white fw-semibold px-4" style="color:#ffffff !important;">
			🚗 <span>+ จองรถยนต์ส่วนกลาง</span>
		</a>
	</div>

	<!-- ปฏิทินรายการจองรถยนต์ส่วนกลาง -->
	<div class="card shadow-sm border mb-4">
		<div class="card-header bg-light fw-bold small d-flex flex-wrap align-items-center justify-content-between gap-2">
			<span>📅 ปฏิทินรายการจองรถยนต์ส่วนกลาง</span>
			<div class="d-flex align-items-center gap-2">
				<a href="?name=car&amp;month=<?= $prev_m; ?>&amp;year=<?= $prev_y; ?>" class="btn btn-outline-secondary btn-sm py-0 px-2">&lsaquo;</a>
				<span class="fw-bold text-primary"><?= $th_m_full[$cal_month] . ' ' . ($cal_year + 543); ?></span>
				<a href="?name=car&amp;month=<?= $next_m; ?>&amp;year=<?= $next_y; ?>" class="btn btn-outline-secondary btn-sm py-0 px-2">&rsaquo;</a>
				<?php if ($sel_date !== ''): ?>
					<a href="?name=car&amp;month=<?= $cal_month; ?>&amp;year=<?= $cal_year; ?>" class="btn btn-outline-primary btn-sm py-0 px-2">ดูทั้งหมด</a>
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
					$is_today = ($ymd === $today_ymd);
					$is_sel   = ($ymd === $sel_date);
					$td_cls   = $is_sel ? 'table-primary' : ($is_today ? 'table-warning' : '');
					echo '<td class="' . $td_cls . ' p-1" style="height:56px;vertical-align:top;">';
					echo '<a href="?name=car&amp;date=' . $ymd . '&amp;month=' . $cal_month . '&amp;year=' . $cal_year . '" class="d-block text-decoration-none text-dark h-100">';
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

	<!-- ตารางการใช้รถยนต์ส่วนกลางของสำนักงาน -->
	<div class="mb-4">
	<?php
	$off_title = $sel_date !== ''
		? ('รายการจองรถยนต์ส่วนกลาง วันที่ ' . $fmt_th_date($sel_date) . ' (' . $off_total . ' รายการ)')
		: ('รายการจองรถยนต์ส่วนกลางที่กำลังจะถึง (' . $off_total . ' รายการ)');
	mo_ui_card_start($off_title);
	if (empty($office_rows)) {
		mo_ui_empty($sel_date !== '' ? 'ไม่มีรายการจองรถยนต์ส่วนกลางในวันที่เลือก' : 'ยังไม่มีรายการจองรถยนต์ส่วนกลางที่กำลังจะถึง');
	} else {
		mo_ui_table_start(array(
			array('label' => 'ที่', 'class' => 'text-center', 'width' => '48'),
			array('label' => 'วันที่ใช้รถ', 'class' => 'text-center', 'width' => '155'),
			array('label' => 'เวลา', 'class' => 'text-center', 'width' => '115'),
			array('label' => 'ทะเบียนรถ', 'class' => 'text-center', 'width' => '135'),
			'พนักงานขับรถ',
			'เรื่อง / สถานที่',
			'ผู้จองรถ',
			array('label' => 'สถานะ', 'class' => 'text-center', 'width' => '110'),
		), 'table table-hover table-striped table-bordered align-middle mb-0 small');
		$rk = $off_goto + 1;
		foreach ($office_rows as $r) {
			list($st_lbl, $st_cls) = $fmt_status($r['comment1'] ?? '');
			$d_str = $fmt_th_date($r['date1'] ?? '');
			if (!empty($r['date2']) && $r['date2'] !== $r['date1']) {
				$d_str .= ' – ' . $fmt_th_date($r['date2']);
			}
			$t_str = trim((string)($r['time1'] ?? ''));
			if (trim((string)($r['time2'] ?? '')) !== '') $t_str .= '–' . trim((string)$r['time2']);
			?>
			<tr>
				<td class="text-center text-muted fw-semibold"><?= $rk++; ?></td>
				<td class="text-center text-nowrap"><?= mo_e($d_str); ?></td>
				<td class="text-center text-nowrap"><?= mo_e($t_str ?: '-'); ?></td>
				<td class="text-center fw-semibold text-primary"><?= mo_e($r['tabain'] ?: '-'); ?></td>
				<td><?= mo_e($r['driver'] ?: '-'); ?></td>
				<td>
					<a href="javascript:NewWindow('popup2.php?name=car&file=readcar&id=<?= intval($r['id']); ?>','acepopup','1024','720','center','front');" class="text-decoration-none fw-medium text-dark">
						<?= mo_e($r['topic'] ?: '-'); ?>
					</a>
					<?php if (!empty($r['na'])): ?><div class="text-muted" style="font-size:11.5px;">ณ <?= mo_e($r['na']); ?></div><?php endif; ?>
				</td>
				<td><?= mo_e($r['name'] ?: '-'); ?></td>
				<td class="text-center"><span class="badge rounded-pill <?= $st_cls; ?>"><?= mo_e($st_lbl); ?></span></td>
			</tr>
			<?php
		}
		mo_ui_table_end();
	}
	mo_ui_card_end();
	?>
	</div>

	<!-- รายการจองรถยนต์ของฉัน -->
	<?php
	mo_ui_card_start('รายการจองรถยนต์ของ ' . ($cur_u['category_name'] ?? '') . ' (' . $total_rows . ' รายการ)');
	if (empty($my_rows)) {
		mo_ui_empty('ยังไม่มีรายการจองรถยนต์ของคุณ');
	} else {
		mo_ui_table_start(array(
			array('label' => 'ที่', 'class' => 'text-center', 'width' => '48'),
			array('label' => 'วันที่ใช้รถ', 'class' => 'text-center', 'width' => '155'),
			array('label' => 'เวลา', 'class' => 'text-center', 'width' => '115'),
			array('label' => 'ทะเบียนรถ', 'class' => 'text-center', 'width' => '135'),
			'เรื่อง / สถานที่',
			array('label' => 'สถานะ', 'class' => 'text-center', 'width' => '110'),
		), 'table table-hover table-striped table-bordered align-middle mb-0 small');
		$rk = $goto + 1;
		foreach ($my_rows as $r) {
			list($st_lbl, $st_cls) = $fmt_status($r['comment1'] ?? '');
			$d_str = $fmt_th_date($r['date1'] ?? '');
			if (!empty($r['date2']) && $r['date2'] !== $r['date1']) {
				$d_str .= ' – ' . $fmt_th_date($r['date2']);
			}
			$t_str = trim((string)($r['time1'] ?? ''));
			if (trim((string)($r['time2'] ?? '')) !== '') $t_str .= '–' . trim((string)$r['time2']);
			?>
			<tr>
				<td class="text-center text-muted fw-semibold"><?= $rk++; ?></td>
				<td class="text-center text-nowrap"><?= mo_e($d_str); ?></td>
				<td class="text-center text-nowrap"><?= mo_e($t_str ?: '-'); ?></td>
				<td class="text-center fw-semibold text-primary"><?= mo_e($r['tabain'] ?: '-'); ?></td>
				<td>
					<a href="javascript:NewWindow('popup2.php?name=car&file=readcar&id=<?= intval($r['id']); ?>','acepopup','1024','720','center','front');" class="text-decoration-none fw-medium text-dark">
						<?= mo_e($r['topic'] ?: '-'); ?>
					</a>
					<?php if (!empty($r['na'])): ?><div class="text-muted" style="font-size:11.5px;">ณ <?= mo_e($r['na']); ?></div><?php endif; ?>
				</td>
				<td class="text-center"><span class="badge rounded-pill <?= $st_cls; ?>"><?= mo_e($st_lbl); ?></span></td>
			</tr>
			<?php
		}
		mo_ui_table_end();
	}
	mo_ui_card_end();
	?>
</div>
