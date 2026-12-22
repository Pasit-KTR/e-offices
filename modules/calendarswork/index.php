<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

if (!function_exists('mo_cw_sanitize_gps')) {
	function mo_cw_sanitize_gps($raw) {
		$s = trim((string)$raw);
		if (preg_match('/^(-?\d{1,2}(?:\.\d{1,8})?)\s*,\s*(-?\d{1,3}(?:\.\d{1,8})?)$/', $s, $m)) {
			$lat = floatval($m[1]);
			$lng = floatval($m[2]);
			if ($lat >= -90 && $lat <= 90 && $lng >= -180 && $lng <= 180) {
				return sprintf('%.6f,%.6f', $lat, $lng);
			}
		}
		return '';
	}
}

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);

$req_date_raw = trim((string)($_GET['date'] ?? ($_GET['dates'] ?? '')));
$today_ymd = preg_match('/^\d{4}-\d{2}-\d{2}$/', $req_date_raw) ? $req_date_raw : date('Y-m-d');
$today_ts  = strtotime($today_ymd) ?: time();
$today_esc = mysql_real_escape_string($today_ymd);
$thaiweek  = array('วันอาทิตย์', 'วันจันทร์', 'วันอังคาร', 'วันพุธ', 'วันพฤหัสบดี', 'วันศุกร์', 'วันเสาร์');
$thaimonth = array('มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม');
$thai_today = $thaiweek[intval(date('w', $today_ts))] . 'ที่ ' . intval(date('j', $today_ts)) . ' ' . $thaimonth[intval(date('n', $today_ts)) - 1] . ' พ.ศ. ' . (intval(date('Y', $today_ts)) + 543);
$person_q = intval($_GET['person'] ?? 0);

$workgroups = array();
$wg_rank = array();
$__wg_idx = 0;
if (defined('TB_WORKING_CAT')) {
	$res_wk = $db->select_query("SELECT id, category_name FROM " . TB_WORKING_CAT . " ORDER BY " . mo_workgroup_order_sql());
	if ($res_wk) {
		while ($w = $db->fetch($res_wk)) {
			$wid = intval($w['id']);
			$workgroups[$wid] = trim((string)$w['category_name']);
			$wg_rank[$wid] = $__wg_idx++;
		}
	}
}

// 1) รายการลงเวลาวันนี้
$logged_rows = array();
$logged_ids  = array();
$res_c = $db->select_query(
	"SELECT c.*, u.category_name AS full_name, u.posit, u.working "
	. "FROM " . TB_CALENDARSWORK . " c "
	. "LEFT JOIN " . TB_user . " u ON u.id = c.person "
	. "WHERE TRIM(c.date_event)='{$today_esc}' "
	. "ORDER BY c.p_work ASC, c.timeout ASC, c.id ASC"
);
if ($res_c) {
	while ($r = $db->fetch($res_c)) {
		$logged_rows[] = $r;
		$logged_ids[intval($r['person'] ?? 0)] = true;
	}
}

// โหลดปีการลาล่าสุด + ข้อมูลการลาและไปราชการวันนี้ทั้งหมดครั้งเดียว (ลด N+1 query)
$yearla_name = '';
$res_yl = $db->select_query("SELECT name FROM " . TB_YEARLA_CAT . " ORDER BY id DESC LIMIT 1");
if ($res_yl && ($yl = $db->fetch($res_yl))) $yearla_name = trim((string)($yl['name'] ?? ''));

$cw_leave_map = array();
if ($yearla_name !== '') {
	$yl_esc = mysql_real_escape_string($yearla_name);
	$res_la_all = $db->select_query("SELECT id, cat, category, la, date1, date2, comment1 FROM " . TB_TKK6 . " WHERE yearla='{$yl_esc}' AND '{$today_esc}' BETWEEN date1 AND date2 ORDER BY id DESC");
	while ($res_la_all && ($lr = $db->fetch($res_la_all))) {
		$cid = intval($lr['cat'] ?? 0);
		if ($cid > 0 && !isset($cw_leave_map[$cid])) $cw_leave_map[$cid] = $lr;
	}
}
$cw_travel_map = array();
$res_ap_all = $db->select_query("SELECT id, cat, category, person, date, date1, comment FROM " . TB_APPROVAL . " WHERE '{$today_esc}' BETWEEN date AND date1 ORDER BY id DESC");
while ($res_ap_all && ($ap = $db->fetch($res_ap_all))) {
	$cid = intval($ap['cat'] ?? 0);
	if ($cid > 0 && !isset($cw_travel_map[$cid])) $cw_travel_map[$cid] = $ap;
	foreach (explode(',', (string)($ap['person'] ?? '')) as $raw_pid) {
		$pid = intval(trim($raw_pid));
		if ($pid > 0 && !isset($cw_travel_map[$pid])) $cw_travel_map[$pid] = $ap;
	}
}

// 2) โหลดรายชื่อบุคลากรทั้งหมด (เรียงกลุ่มและคนตามหน้า admin/user_cp) แยกผู้ที่มีสถานะไปราชการ/ลาขึ้นตารางที่ 1 เหลือเฉพาะ "ยังไม่ลงเวลา" ไว้ตารางที่ 2
$wg_join = defined('TB_WORKING_CAT') ? ("LEFT JOIN " . TB_WORKING_CAT . " w ON w.id = u.working ") : '';
$wg_ord  = defined('TB_WORKING_CAT') ? ("(CASE WHEN w.id IS NULL THEN 1 ELSE 0 END) ASC, " . mo_workgroup_order_sql('w') . ", ") : '';
$all_users = array();
$user_name_map = array();
$user_rank = array();
$__u_idx = 0;
$res_u = $db->select_query(
	"SELECT u.id, u.category_name, u.posit, u.working "
	. "FROM " . TB_user . " u "
	. $wg_join
	. "WHERE u.level > 1 AND u.status = '1' "
	. "ORDER BY {$wg_ord}u.working ASC, " . mo_user_order_sql('u')
);
if ($res_u) {
	while ($u = $db->fetch($res_u)) {
		$all_users[] = $u;
		$uid_k = intval($u['id']);
		$user_name_map[$uid_k] = trim((string)($u['category_name'] ?? ''));
		$user_rank[$uid_k] = $__u_idx++;
	}
}

$missing_rows = array();
foreach ($all_users as $u) {
	$uid = intval($u['id']);
	if (isset($logged_ids[$uid])) continue;
	$has_tr = isset($cw_travel_map[$uid]);
	$has_la = isset($cw_leave_map[$uid]);
	if ($has_tr || $has_la) {
		$logged_rows[] = array(
			'_is_virtual' => true,
			'id'          => 0,
			'person'      => $uid,
			'full_name'   => $u['category_name'] ?? '-',
			'posit'       => $u['posit'] ?? '',
			'working'     => $u['working'] ?? 0,
			'p_work'      => $has_tr ? 'มีคำขอไปราชการ' : ('ลา' . trim((string)($cw_leave_map[$uid]['la'] ?? ''))),
			'timeout'     => '',
			'timeout2'    => '',
		);
	} else {
		$missing_rows[] = $u;
	}
}

// เรียงตารางที่ 1 ตามลำดับกลุ่มงานและลำดับบุคลากรเดียวกับหน้า admin/user_cp
usort($logged_rows, function($a, $b) use ($wg_rank, $user_rank) {
	$wa = intval($a['working'] ?? 0);
	$wb = intval($b['working'] ?? 0);
	$ra = isset($wg_rank[$wa]) ? $wg_rank[$wa] : (100000 + $wa);
	$rb = isset($wg_rank[$wb]) ? $wg_rank[$wb] : (100000 + $wb);
	if ($ra !== $rb) return $ra <=> $rb;
	if ($wa !== $wb) return $wa <=> $wb;
	$pa = intval($a['person'] ?? 0);
	$pb = intval($b['person'] ?? 0);
	$ua = isset($user_rank[$pa]) ? $user_rank[$pa] : (100000 + $pa);
	$ub = isset($user_rank[$pb]) ? $user_rank[$pb] : (100000 + $pb);
	if ($ua !== $ub) return $ua <=> $ub;
	return $pa <=> $pb;
});
$logged_wg_counts = array();
foreach ($logged_rows as $__lr) {
	$k = intval($__lr['working'] ?? 0);
	$logged_wg_counts[$k] = ($logged_wg_counts[$k] ?? 0) + 1;
}
$missing_wg_counts = array();
foreach ($missing_rows as $__mr) {
	$k = intval($__mr['working'] ?? 0);
	$missing_wg_counts[$k] = ($missing_wg_counts[$k] ?? 0) + 1;
}

$cal_month = !empty($_GET['month']) ? max(1, min(12, intval($_GET['month']))) : intval(date('n', $today_ts));
$cal_year  = (!empty($_GET['year']) && intval($_GET['year']) >= 2000) ? min(2100, intval($_GET['year'])) : intval(date('Y', $today_ts));
$cal_ym_prefix = sprintf('%04d-%02d-', $cal_year, $cal_month);
$cal_day_counts = array();
$res_cd = $db->select_query("SELECT TRIM(date_event) AS d, COUNT(*) AS cnt FROM " . TB_CALENDARSWORK . " WHERE TRIM(date_event) LIKE '" . mysql_real_escape_string($cal_ym_prefix) . "%' GROUP BY TRIM(date_event)");
while ($res_cd && ($cdr = $db->fetch($res_cd))) {
	$cal_day_counts[(string)$cdr['d']] = intval($cdr['cnt']);
}
?>
<div class="container-xl py-3 px-2 px-md-3">
<?php
$hdrButtons = array(
	array('label' => '🖨️ พิมพ์เอกสาร (A4)', 'href' => '?name=calendarswork&file=print&date=' . urlencode($today_ymd), 'class' => 'btn-primary'),
	array('label' => '📊 Export Excel (รายวัน)', 'href' => 'export_attendance.php?mode=day&date=' . urlencode($today_ymd), 'class' => 'btn-success'),
	array('label' => '📊 Export Excel (รายเดือน)', 'href' => 'export_attendance.php?mode=month&ym=' . urlencode(sprintf('%04d-%02d', $cal_year, $cal_month)), 'class' => 'btn-outline-success'),
	array('label' => 'บันทึกผู้ไม่ลงเวลา', 'href' => '?name=calendarswork&file=nowork', 'class' => 'btn-outline-primary'),
);
if ($today_ymd !== date('Y-m-d')) {
	array_unshift($hdrButtons, array(
		'label' => '📅 กลับวันนี้',
		'href'  => '?name=calendarswork&file=index' . ($person_q > 0 ? '&person=' . $person_q : ''),
		'class' => 'btn-outline-secondary',
	));
}
mo_ui_page_header(
	'บัญชีลงเวลาปฏิบัติราชการ',
	'',
	$hdrButtons
);
?>

	<!-- ปฏิทินดูบัญชีย้อนหลังรายวัน -->
	<?php
	$cw_ym_start = sprintf('%04d-%02d-01', $cal_year, $cal_month);
	$cw_prev_ts  = mktime(0, 0, 0, $cal_month - 1, 1, $cal_year);
	$cw_next_ts  = mktime(0, 0, 0, $cal_month + 1, 1, $cal_year);
	$cw_prev_m   = intval(date('n', $cw_prev_ts));
	$cw_prev_y   = intval(date('Y', $cw_prev_ts));
	$cw_next_m   = intval(date('n', $cw_next_ts));
	$cw_next_y   = intval(date('Y', $cw_next_ts));
	$cw_days     = intval(date('t', strtotime($cw_ym_start)));
	$cw_wday     = intval(date('w', strtotime($cw_ym_start)));
	$cw_real_today = date('Y-m-d');
	$cw_base_qs  = '?name=calendarswork&amp;file=index' . ($person_q > 0 ? ('&amp;person=' . $person_q) : '');
	?>
	<div class="card shadow-sm border mb-3" style="border-radius:14px;">
		<div class="card-header bg-light fw-bold small d-flex flex-wrap align-items-center justify-content-between gap-2">
			<span>📅 ปฏิทินบัญชีลงเวลา (คลิกวันที่เพื่อแสดงข้อมูลด้านล่าง)</span>
			<div class="d-flex align-items-center gap-2">
				<a href="<?= $cw_base_qs; ?>&amp;date=<?= urlencode($today_ymd); ?>&amp;month=<?= $cw_prev_m; ?>&amp;year=<?= $cw_prev_y; ?>" class="btn btn-outline-secondary btn-sm py-0 px-2">&lsaquo;</a>
				<span class="fw-bold text-primary"><?= $thaimonth[$cal_month - 1] . ' ' . ($cal_year + 543); ?></span>
				<a href="<?= $cw_base_qs; ?>&amp;date=<?= urlencode($today_ymd); ?>&amp;month=<?= $cw_next_m; ?>&amp;year=<?= $cw_next_y; ?>" class="btn btn-outline-secondary btn-sm py-0 px-2">&rsaquo;</a>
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
				for ($i = 0; $i < $cw_wday; $i++) {
					echo '<td class="bg-light-subtle"></td>';
					$cell++;
				}
				for ($d = 1; $d <= $cw_days; $d++) {
					if ($cell > 0 && $cell % 7 === 0) {
						echo '</tr><tr>';
					}
					$ymd = sprintf('%04d-%02d-%02d', $cal_year, $cal_month, $d);
					$cnt = $cal_day_counts[$ymd] ?? 0;
					$is_sel   = ($ymd === $today_ymd);
					$is_today = ($ymd === $cw_real_today);
					$td_cls   = $is_sel ? 'table-primary' : ($is_today ? 'table-warning' : '');
					echo '<td class="' . $td_cls . ' p-1" style="height:56px;vertical-align:top;">';
					echo '<a href="' . $cw_base_qs . '&amp;date=' . $ymd . '&amp;month=' . $cal_month . '&amp;year=' . $cal_year . '" class="d-block text-decoration-none text-dark h-100">';
					echo '<div class="fw-semibold">' . $d . '</div>';
					if ($cnt > 0) {
						echo '<span class="badge rounded-pill text-bg-info text-dark" style="font-size:10.5px;">' . $cnt . ' คน</span>';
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
	<div class="text-center fw-semibold text-primary mb-3">📅 <?= mo_e($thai_today); ?></div>

	<!-- ตารางที่ 1: ลงเวลา / มีสถานะปฏิบัติงาน -->
	<?php
	mo_ui_card_start('ลงเวลา / แจ้งสถานะแล้ว (' . count($logged_rows) . ' รายการ)');
	if (empty($logged_rows)) {
		mo_ui_empty('ยังไม่มีผู้ลงเวลาหรือแจ้งสถานะในวันนี้');
	} else {
		mo_ui_table_start(array(
			array('label' => 'ที่', 'class' => 'text-center', 'width' => '48'),
			'ชื่อ - สกุล / กลุ่มงาน',
			'สถานะ / ข้อมูลอ้างอิง',
			array('label' => 'เวลาเข้า', 'class' => 'text-center'),
			array('label' => 'เวลาออก', 'class' => 'text-center'),
			'หมายเหตุ',
			array('label' => 'จัดการ', 'class' => 'text-center', 'width' => '90'),
		), 'table table-hover table-striped table-bordered align-middle mb-0 small');
		$i = 1;
		$last_lwg = null;
		foreach ($logged_rows as $r) {
			$is_virt = !empty($r['_is_virtual']);
			$pid  = intval($r['person'] ?? 0);
			$pw   = trim((string)($r['p_work'] ?? '-'));
			$r_wgid = intval($r['working'] ?? 0);
			$wg_n = isset($workgroups[$r_wgid]) ? $workgroups[$r_wgid] : 'ไม่ระบุกลุ่มงาน';
			if ($last_lwg !== $r_wgid) {
				$last_lwg = $r_wgid;
				$l_cnt = $logged_wg_counts[$r_wgid] ?? 0;
				echo '<tr class="table-primary"><td colspan="7" class="fw-bold text-primary py-2 px-3">🏢 ' . mo_e($wg_n) . ' <span class="badge rounded-pill text-bg-light border text-secondary ms-1">' . number_format($l_cnt) . ' คน</span></td></tr>';
			}
			$bcls = 'text-bg-warning text-dark';
			if (stripos($pw, 'WFH') !== false || mb_strpos($pw, 'นอกสถานที่') !== false) $bcls = 'text-bg-primary';
			elseif (mb_strpos($pw, 'มาปฏิบัติราชการ') !== false) $bcls = 'text-bg-success';
			elseif ($pw === 'ไปราชการ' || $pw === 'มีคำขอไปราชการ') $bcls = 'text-bg-info text-dark';
			elseif ($pw === 'ขาดราชการ' || $pw === 'ไม่ทราบสาเหตุ') $bcls = 'text-bg-danger';

			$notes_html = array();
			if (isset($cw_travel_map[$pid])) {
				$tr = $cw_travel_map[$pid];
				$ap_c = trim((string)($tr['comment'] ?? ''));
				$h_id = intval($tr['category'] ?? 0);
				$o_id = intval($tr['cat'] ?? 0);
				$h_nm = ($h_id > 0 && $h_id !== $o_id && !empty($user_name_map[$h_id])) ? $user_name_map[$h_id] : '';
				if ($ap_c === 'อนุมัติ') { $ap_st = 'อนุมัติแล้ว'; $ap_cls = 'text-bg-success'; }
				elseif ($ap_c === 'ไม่อนุมัติ') { $ap_st = 'ไม่อนุมัติ'; $ap_cls = 'text-bg-danger'; }
				elseif ($ap_c === '' || $ap_c === 'รอเสนอแฟ้ม' || ($h_id > 0 && $h_id === $o_id)) { $ap_st = 'ยังไม่เสนอแฟ้ม'; $ap_cls = 'text-bg-secondary'; }
				elseif ($h_nm !== '') { $ap_st = 'รอ ' . $h_nm . ' พิจารณา'; $ap_cls = 'text-bg-info text-dark'; }
				else { $ap_st = 'รอ' . $ap_c . 'พิจารณา'; $ap_cls = 'text-bg-info text-dark'; }
				$ap_href = "javascript:NewWindow('popup2.php?name=approval&file=readapproval&id=" . intval($tr['id'] ?? 0) . "','acepopup','1024','720','center','front');";
				$notes_html[] = '<a href="' . $ap_href . '" class="badge rounded-pill ' . $ap_cls . ' text-decoration-none">ไปราชการ · ' . mo_e($ap_st) . '</a>';
			}
			if (isset($cw_leave_map[$pid])) {
				$la = $cw_leave_map[$pid];
				$c1 = trim((string)($la['comment1'] ?? ''));
				$h_id = intval($la['category'] ?? 0);
				$h_nm = ($h_id > 0 && $h_id !== $pid && !empty($user_name_map[$h_id])) ? $user_name_map[$h_id] : '';
				if ($c1 === 'อนุญาต') { $la_st = 'อนุญาต'; $la_cls = 'text-bg-success'; }
				elseif ($c1 === 'ไม่อนุญาต') { $la_st = 'ไม่อนุญาต'; $la_cls = 'text-bg-danger'; }
				elseif ($c1 === 'ส่งคืน') { $la_st = 'ส่งคืนแก้ไข'; $la_cls = 'text-bg-danger'; }
				elseif ($c1 === '' || $c1 === '1' || $c1 === '2') { $la_st = 'ยังไม่เสนอแฟ้ม'; $la_cls = 'text-bg-secondary'; }
				elseif ($h_nm !== '') { $la_st = 'รอ ' . $h_nm . ' พิจารณา'; $la_cls = 'text-bg-warning text-dark'; }
				else { $la_st = 'รอพิจารณา'; $la_cls = 'text-bg-warning text-dark'; }
				$notes_html[] = '<span class="badge rounded-pill ' . $la_cls . '">ลา' . mo_e(trim((string)($la['la'] ?? ''))) . ' · ' . mo_e($la_st) . '</span>';
			}
	?>
		<tr>
			<td class="text-center text-muted fw-semibold"><?=$i++;?></td>
			<td>
				<div class="fw-semibold text-dark"><?=mo_e($r['full_name'] ?? '-');?></div>
				<?php if ($wg_n !== '') { ?><div class="text-muted" style="font-size:11.5px;"><?=mo_e($wg_n);?></div><?php } ?>
			</td>
			<td class="text-center"><span class="badge rounded-pill <?=$bcls;?>"><?=mo_e($pw);?></span></td>
			<td class="text-center text-nowrap text-success fw-semibold"><?=mo_e(trim((string)($r['timeout'] ?? '')) ?: '-');?></td>
			<td class="text-center text-nowrap text-primary fw-semibold"><?=mo_e(trim((string)($r['timeout2'] ?? '')) ?: '-');?></td>
			<td class="text-center">
				<?php if (!empty($notes_html)) { ?>
					<div class="d-flex flex-wrap justify-content-center gap-1"><?=implode(' ', $notes_html);?></div>
				<?php } else { ?>
					<span class="text-muted">-</span>
				<?php } ?>
			</td>
			<td class="text-center text-nowrap">
				<?php if (!$is_virt && !empty($r['id'])) { ?>
					<a href="?name=calendarswork&amp;file=edit&amp;id=<?= intval($r['id']); ?>" class="btn btn-outline-warning btn-sm py-0 px-2 fw-semibold">แก้ไข</a>
				<?php } else { ?>
					<span class="text-muted">-</span>
				<?php } ?>
			</td>
		</tr>
	<?php
		}
		mo_ui_table_end();
	}
	mo_ui_card_end();
	?>

	<!-- ตารางที่ 2: ยังไม่ลงเวลาวันนี้ (เฉพาะผู้ที่ยังไม่มีสถานะใด ๆ) -->
	<div class="mt-4">
	<?php
	mo_ui_card_start('บุคลากรที่ยังไม่ลงเวลาวันนี้ (' . count($missing_rows) . ' คน)');
	if (empty($missing_rows)) {
		mo_ui_empty('บุคลากรทุกคนลงเวลาหรือแจ้งสถานะครบถ้วนแล้ว');
	} else {
		mo_ui_table_start(array(
			array('label' => 'ที่', 'class' => 'text-center', 'width' => '48'),
			'ชื่อ - สกุล / ตำแหน่ง',
			'กลุ่มงาน',
			'สถานะ / ข้อมูลอ้างอิง',
			'หมายเหตุ',
			array('label' => 'บันทึกแทน', 'class' => 'text-center', 'width' => '130'),
		), 'table table-hover table-striped table-bordered align-middle mb-0 small');
		$m = 1;
		$last_mwg = null;
		foreach ($missing_rows as $u) {
			$uid = intval($u['id']);
			$u_wgid = intval($u['working'] ?? 0);
			$wg_n = isset($workgroups[$u_wgid]) ? $workgroups[$u_wgid] : 'ไม่ระบุกลุ่มงาน';
			if ($last_mwg !== $u_wgid) {
				$last_mwg = $u_wgid;
				$m_cnt = $missing_wg_counts[$u_wgid] ?? 0;
				echo '<tr class="table-primary"><td colspan="6" class="fw-bold text-primary py-2 px-3">🏢 ' . mo_e($wg_n) . ' <span class="badge rounded-pill text-bg-light border text-secondary ms-1">' . number_format($m_cnt) . ' คน</span></td></tr>';
			}
	?>
		<tr>
			<td class="text-center text-muted fw-semibold"><?=$m++;?></td>
			<td>
				<div class="fw-semibold text-dark"><?=mo_e($u['category_name'] ?? '-');?></div>
				<?php if (!empty($u['posit'])) { ?><div class="text-muted" style="font-size:11.5px;"><?=mo_e($u['posit']);?></div><?php } ?>
			</td>
			<td class="text-secondary"><?=mo_e($wg_n);?></td>
			<td class="text-center"><span class="badge rounded-pill text-bg-danger">ยังไม่ลงเวลา</span></td>
			<td class="text-center"><span class="text-muted">-</span></td>
			<td class="text-center text-nowrap">
				<a href="?name=calendarswork&amp;file=add2&amp;id=<?=$uid;?>" class="btn btn-outline-primary btn-sm py-0 px-2 fw-semibold">บันทึกลงสมุด</a>
			</td>
		</tr>
	<?php
		}
		mo_ui_table_end();
	}
	mo_ui_card_end();
	?>
	</div>
</div>
