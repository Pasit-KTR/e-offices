<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
require_once __DIR__ . '/_calendar_helpers.php';

$cur_u = function_exists('mo_current_staff_user') ? mo_current_staff_user($_SESSION['user_user']) : null;
$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
mo_cal_ensure_schema();

if (!$cur_u) {
	$__u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
	$res_u   = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$__u_esc}' LIMIT 1");
	$cur_u   = $res_u ? $db->fetch($res_u) : null;
}
$uid         = intval($cur_u['id'] ?? 0);
$cur_uname   = trim((string)($cur_u['category_name'] ?? $_SESSION['user_user']));
$is_room_mgr = mo_cal_is_room_manager($cur_u);

$mgr_flash = '';
$mgr_err   = '';

// จัดการอนุมัติ / ไม่อนุมัติ / ยกเลิกอนุมัติ สำหรับเจ้าหน้าที่จัดการห้องประชุม
if ($is_room_mgr && $_SERVER['REQUEST_METHOD'] === 'POST' && in_array((string)($_POST['cal_mgr_action'] ?? ''), array('approve', 'reject', 'cancel_approve'), true)) {
	$act_type = (string)$_POST['cal_mgr_action'];
	$bk_id    = intval($_POST['booking_id'] ?? 0);
	$bk_note  = trim((string)($_POST['approve_note'] ?? ''));
	if ($bk_id > 0) {
		$q_bk = $db->select_query("SELECT * FROM " . TB_CALENDAR . " WHERE id='{$bk_id}' LIMIT 1");
		$bk_row = $q_bk ? $db->fetch($q_bk) : null;
		if (!$bk_row) {
			$mgr_err = 'ไม่พบรายการจองห้องประชุมที่ต้องการดำเนินการ';
		} elseif ($act_type === 'approve') {
			$m_in  = mo_cal_to_mins($bk_row['timein'] ?? '');
			$m_out = mo_cal_to_mins($bk_row['timeout'] ?? '');
			$conflict = ($m_in >= 0 && $m_out > $m_in)
				? mo_cal_find_conflict($bk_row['room'] ?? '', $bk_row['date_event'] ?? '', 1, $m_in, $m_out, $bk_id)
				: '';
			if ($conflict !== '') {
				$mgr_err = 'ไม่สามารถอนุมัติได้เนื่องจากเวลาทับซ้อนกับรายการอื่น: ' . $conflict;
			} else {
				$db->update_db(TB_CALENDAR, array(
					'approve_status' => 'approved',
					'approve_by'     => (string)$uid,
					'approve_name'   => $cur_uname,
					'approve_note'   => $bk_note,
					'approve_date'   => (string)TIMESTAMP,
				), " id='{$bk_id}' ");
				$mgr_flash = 'อนุมัติการจองห้องประชุม "' . strip_tags((string)($bk_row['subject'] ?? '')) . '" เรียบร้อยแล้ว';
			}
		} elseif ($act_type === 'cancel_approve') {
			$cur_st = strtolower(trim((string)($bk_row['approve_status'] ?? '')));
			if ($cur_st !== 'approved') {
				$mgr_err = 'รายการนี้ไม่ได้อยู่ในสถานะอนุมัติแล้ว';
			} elseif (mo_cal_is_past_day($bk_row['date_event'] ?? '')) {
				$mgr_err = 'ไม่สามารถยกเลิกอนุมัติได้ เนื่องจากรายการนี้ผ่านวันไปแล้ว';
			} elseif ($bk_note === '') {
				$mgr_err = 'กรุณาระบุเหตุผลในการยกเลิกอนุมัติ';
			} else {
				$db->update_db(TB_CALENDAR, array(
					'approve_status' => 'cancelled',
					'approve_by'     => (string)$uid,
					'approve_name'   => $cur_uname,
					'approve_note'   => $bk_note,
					'approve_date'   => (string)TIMESTAMP,
				), " id='{$bk_id}' ");
				$mgr_flash = 'ยกเลิกอนุมัติการจองห้องประชุม "' . strip_tags((string)($bk_row['subject'] ?? '')) . '" เรียบร้อยแล้ว — ช่วงเวลานี้เปิดว่างให้ผู้อื่นจองได้ทันที';
			}
		} else {
			$db->update_db(TB_CALENDAR, array(
				'approve_status' => 'rejected',
				'approve_by'     => (string)$uid,
				'approve_name'   => $cur_uname,
				'approve_note'   => $bk_note,
				'approve_date'   => (string)TIMESTAMP,
			), " id='{$bk_id}' ");
			$mgr_flash = 'บันทึก "ไม่อนุมัติ" เรียบร้อยแล้ว — ช่วงเวลานี้เปิดว่างให้ผู้อื่นจองได้ทันที';
		}
	}
}

$cal_month = !empty($_GET['month']) ? max(1, min(12, intval($_GET['month']))) : intval(date('n'));
$cal_year  = (!empty($_GET['year']) && intval($_GET['year']) >= 2000) ? min(2100, intval($_GET['year'])) : intval(date('Y'));
$sel_date  = trim((string)($_GET['date'] ?? ''));
if ($sel_date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $sel_date)) {
	$sel_date = '';
}
$ym_start = sprintf('%04d-%02d-01', $cal_year, $cal_month);
$ym_end   = date('Y-m-t', strtotime($ym_start));
$cal_day_counts = array();
$res_cal_cnt = $db->select_query(
	"SELECT TRIM(date_event) AS d, COUNT(*) AS cnt FROM " . TB_CALENDAR . " "
	. "WHERE COALESCE(approve_status,'') NOT IN ('rejected','cancelled') "
	. "AND TRIM(date_event) >= '" . mysql_real_escape_string($ym_start) . "' "
	. "AND TRIM(date_event) <= '" . mysql_real_escape_string($ym_end) . "' "
	. "GROUP BY TRIM(date_event)"
);
while ($res_cal_cnt && ($ccr = $db->fetch($res_cal_cnt))) {
	$cal_day_counts[(string)$ccr['d']] = intval($ccr['cnt']);
}

$limit = 15;
$page  = max(1, intval($_GET['page'] ?? 1));
$total_rows = $uid > 0 ? intval($db->num_rows(TB_CALENDAR, "id", "person='{$uid}'")) : 0;
$total_pages = max(1, (int)ceil($total_rows / $limit));
if ($page > $total_pages) $page = $total_pages;
$goto = ($page - 1) * $limit;

$my_rows = array();
if ($uid > 0) {
	$res_c = $db->select_query("SELECT * FROM " . TB_CALENDAR . " WHERE person='{$uid}' ORDER BY date_event DESC, timein DESC, id DESC LIMIT {$goto}, {$limit}");
	if ($res_c) {
		while ($r = $db->fetch($res_c)) $my_rows[] = $r;
	}
}

// โหลดรายการจองทั้งหมดสำหรับเจ้าหน้าที่จัดการห้องประชุม (แบ่งหน้าละ 10 รายการ)
$mgr_rows = array();
$mgr_pending_cnt = 0;
$mgr_limit = 10;
$mgr_page = 1;
$mgr_total_rows = 0;
$mgr_total_pages = 1;
$user_name_map = array();
if ($is_room_mgr) {
	$mgr_today = mysql_real_escape_string(date('Y-m-d'));
	$mgr_date_where = "TRIM(date_event) >= '{$mgr_today}'";
	$q_cnt = @mysql_query("SELECT COUNT(*) AS cnt FROM " . TB_CALENDAR . " WHERE {$mgr_date_where} AND (approve_status IS NULL OR approve_status='' OR approve_status='pending')");
	$mgr_pending_cnt = ($q_cnt && ($r_cnt = @mysql_fetch_assoc($q_cnt))) ? intval($r_cnt['cnt']) : 0;

	$q_tot = @mysql_query("SELECT COUNT(*) AS cnt FROM " . TB_CALENDAR . " WHERE {$mgr_date_where}");
	$mgr_total_rows = ($q_tot && ($r_tot = @mysql_fetch_assoc($q_tot))) ? intval($r_tot['cnt']) : 0;
	$mgr_total_pages = max(1, (int)ceil($mgr_total_rows / $mgr_limit));
	$mgr_page = max(1, min($mgr_total_pages, intval($_GET['mgr_page'] ?? 1)));
	$mgr_goto = ($mgr_page - 1) * $mgr_limit;

	$q_all = $db->select_query(
		"SELECT * FROM " . TB_CALENDAR . " WHERE {$mgr_date_where} "
		. "ORDER BY (CASE WHEN approve_status IS NULL OR approve_status='' OR approve_status='pending' THEN 0 ELSE 1 END) ASC, "
		. "date_event ASC, timein ASC, id ASC LIMIT {$mgr_goto}, {$mgr_limit}"
	);
	$person_ids = array();
	if ($q_all) {
		while ($r = $db->fetch($q_all)) {
			$mgr_rows[] = $r;
			$pid = intval($r['person'] ?? 0);
			if ($pid > 0) $person_ids[$pid] = $pid;
		}
	}
	if (!empty($person_ids)) {
		$in_ids = implode(',', $person_ids);
		$q_us = $db->select_query("SELECT id, category_name FROM " . TB_user . " WHERE id IN ({$in_ids})");
		while ($q_us && ($ur = $db->fetch($q_us))) {
			$user_name_map[intval($ur['id'])] = trim((string)($ur['category_name'] ?? ''));
		}
	}
}

// โหลดรายการจองห้องประชุมของสำนักงาน (เห็นทุกคนที่จอง แบ่งหน้าละ 10 รายการ)
$office_limit = 10;
$off_where = ($sel_date !== '') ? (" WHERE TRIM(date_event)='" . mysql_real_escape_string($sel_date) . "'") : '';
$q_off_tot = @mysql_query("SELECT COUNT(*) AS cnt FROM " . TB_CALENDAR . $off_where);
$office_total_rows = ($q_off_tot && ($r_off_tot = @mysql_fetch_assoc($q_off_tot))) ? intval($r_off_tot['cnt']) : 0;
$office_total_pages = max(1, (int)ceil($office_total_rows / $office_limit));
$office_page = max(1, min($office_total_pages, intval($_GET['office_page'] ?? 1)));
$office_goto = ($office_page - 1) * $office_limit;

$office_rows = array();
$res_off = $db->select_query(
	"SELECT * FROM " . TB_CALENDAR . $off_where . " ORDER BY date_event DESC, timein DESC, id DESC LIMIT {$office_goto}, {$office_limit}"
);
$off_missing_ids = array();
if ($res_off) {
	while ($r = $db->fetch($res_off)) {
		$office_rows[] = $r;
		$pid = intval($r['person'] ?? 0);
		if ($pid > 0 && !isset($user_name_map[$pid])) {
			$off_missing_ids[$pid] = $pid;
		}
	}
}
if (!empty($off_missing_ids)) {
	$in_off_ids = implode(',', $off_missing_ids);
	$q_off_us = $db->select_query("SELECT id, category_name FROM " . TB_user . " WHERE id IN ({$in_off_ids})");
	while ($q_off_us && ($ur = $db->fetch($q_off_us))) {
		$user_name_map[intval($ur['id'])] = trim((string)($ur['category_name'] ?? ''));
	}
}

$th_m_short = array(1=>'ม.ค.',2=>'ก.พ.',3=>'มี.ค.',4=>'เม.ย.',5=>'พ.ค.',6=>'มิ.ย.',7=>'ก.ค.',8=>'ส.ค.',9=>'ก.ย.',10=>'ต.ค.',11=>'พ.ย.',12=>'ธ.ค.');
?>
<style>
.mo-cal-center table { margin-left: auto !important; margin-right: auto !important; }
.mo-cal-act-btn {
	width: 112px;
	min-width: 112px;
	display: inline-flex;
	align-items: center;
	justify-content: center;
	gap: 3px;
	padding: 0.2rem 0.45rem !important;
	white-space: nowrap;
}
.mo-cal-modal-backdrop {
	position: fixed;
	inset: 0;
	background: rgba(15, 23, 42, 0.45);
	display: none;
	align-items: center;
	justify-content: center;
	z-index: 1080;
	padding: 16px;
}
.mo-cal-modal-backdrop.is-open { display: flex; }
.mo-cal-modal {
	background: #fff;
	border-radius: 10px;
	box-shadow: 0 20px 45px rgba(15, 23, 42, 0.25);
	width: 100%;
	max-width: 460px;
	overflow: hidden;
}
</style>
<div class="container-xl py-3 px-2 px-md-3">
<?php
mo_ui_page_header(
	'ระบบจองห้องประชุม (E-Meeting)',
	'ตรวจสอบตารางการใช้ห้องประชุมและจองห้องประชุมออนไลน์',
	array(
		array('label' => '← กลับหน้าแรก', 'href' => 'index.php', 'class' => 'btn-outline-secondary'),
	)
);
?>

	<?php if ($mgr_flash !== ''): ?>
		<div class="alert alert-success small fw-semibold mb-3">✅ <?=mo_e($mgr_flash);?></div>
	<?php endif; ?>
	<?php if ($mgr_err !== ''): ?>
		<div class="alert alert-danger small fw-semibold mb-3">⚠️ <?=mo_e($mgr_err);?></div>
	<?php endif; ?>

	<!-- ปุ่มจองห้องประชุมเด่นชัด -->
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div class="small text-muted">คลิกวันที่ในปฏิทินเพื่อดูรายละเอียด หรือกดปุ่มด้านขวาเพื่อจองห้องประชุมใหม่</div>
		<a href="popup.php?name=calendar&amp;file=addevent"
		   onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 760, objectHeight: 620 });"
		   class="btn btn-primary text-white fw-semibold px-4 highslide" style="color:#ffffff !important;">
			<?=mo_bi('calendar-event', 18);?> <span>+ จองห้องประชุม</span>
		</a>
	</div>

	<!-- ปฏิทินการใช้ห้องประชุม -->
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
	$today_ymd     = date('Y-m-d');
	?>
	<div class="card shadow-sm border mb-4">
		<div class="card-header bg-light fw-bold small d-flex flex-wrap align-items-center justify-content-between gap-2">
			<span>📅 ปฏิทินรายการจองห้องประชุม</span>
			<div class="d-flex align-items-center gap-2">
				<a href="?name=calendar&amp;month=<?= $prev_m; ?>&amp;year=<?= $prev_y; ?>" class="btn btn-outline-secondary btn-sm py-0 px-2">&lsaquo;</a>
				<span class="fw-bold text-primary"><?= $th_m_full[$cal_month] . ' ' . ($cal_year + 543); ?></span>
				<a href="?name=calendar&amp;month=<?= $next_m; ?>&amp;year=<?= $next_y; ?>" class="btn btn-outline-secondary btn-sm py-0 px-2">&rsaquo;</a>
				<?php if ($sel_date !== ''): ?>
					<a href="?name=calendar&amp;month=<?= $cal_month; ?>&amp;year=<?= $cal_year; ?>" class="btn btn-outline-primary btn-sm py-0 px-2">ดูทั้งหมด</a>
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
					$cnt = $cal_day_counts[$ymd] ?? 0;
					$is_today = ($ymd === $today_ymd);
					$is_sel   = ($ymd === $sel_date);
					$td_cls   = $is_sel ? 'table-primary' : ($is_today ? 'table-warning' : '');
					echo '<td class="' . $td_cls . ' p-1" style="height:56px;vertical-align:top;">';
					echo '<a href="?name=calendar&amp;date=' . $ymd . '&amp;month=' . $cal_month . '&amp;year=' . $cal_year . '" class="d-block text-decoration-none text-dark h-100">';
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

	<?php if ($is_room_mgr): ?>
	<!-- ส่วนจัดการคำขอจองห้องประชุม (เฉพาะเจ้าหน้าที่จัดการห้องประชุม / Admin) -->
	<div id="room-mgr-queue" class="card shadow-sm border border-primary border-opacity-25 mb-4">
		<div class="card-header bg-primary bg-opacity-10 py-2 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
			<div class="fw-bold text-primary">🏢 จัดการคำขอจองห้องประชุม (เจ้าหน้าที่จัดการห้องประชุม)</div>
			<?php if ($mgr_pending_cnt > 0): ?>
				<span class="badge rounded-pill text-bg-warning text-dark">รออนุมัติ <?=$mgr_pending_cnt;?> รายการ</span>
			<?php else: ?>
				<span class="badge rounded-pill text-bg-success">ไม่มีรายการค้างอนุมัติ</span>
			<?php endif; ?>
		</div>
		<div class="card-body p-0">
			<?php if (empty($mgr_rows)): ?>
				<div class="p-4 text-center text-muted small">ยังไม่มีคำขอจองห้องประชุมในระบบ</div>
			<?php else: ?>
				<div class="table-responsive">
					<table class="table table-hover table-bordered align-middle mb-0 small">
						<thead class="table-light">
							<tr>
								<th class="text-center" style="width:120px;">วัน เดือน ปี</th>
								<th class="text-center" style="width:125px;">ช่วงเวลา</th>
								<th style="min-width:150px;">ห้องประชุม</th>
								<th style="min-width:200px;">หัวข้อการประชุม / ผู้จอง</th>
								<th class="text-center" style="width:110px;">สถานะ</th>
								<th class="text-center" style="width:240px;">พิจารณา</th>
							</tr>
						</thead>
						<tbody>
						<?php foreach ($mgr_rows as $mr):
							$mid  = intval($mr['id']);
							$mts  = strtotime(trim((string)($mr['date_event'] ?? '')));
							$md   = $mts ? (intval(date('j', $mts)) . ' ' . $th_m_short[intval(date('n', $mts))] . ' ' . (intval(date('Y', $mts)) + 543)) : trim((string)($mr['date_event'] ?? '-'));
							$mst  = strtolower(trim((string)($mr['approve_status'] ?? 'pending')));
							if ($mst === '') $mst = 'pending';
							$mpid = intval($mr['person'] ?? 0);
							$mreq = $user_name_map[$mpid] ?? ('ผู้ใช้ #' . $mpid);
							$m_past = mo_cal_is_past_day($mr['date_event'] ?? '');
							$m_subj_plain = strip_tags((string)($mr['subject'] ?? '-'));
						?>
							<tr class="<?= $mst === 'pending' ? 'table-warning bg-opacity-10' : ''; ?>">
								<td class="text-center text-nowrap"><?=mo_e($md);?></td>
								<td class="text-center text-nowrap">🕒 <?=mo_e($mr['timein'] ?? '');?>–<?=mo_e($mr['timeout'] ?? '');?> น.</td>
								<td class="fw-semibold text-primary"><?=mo_e($mr['room'] ?? '-');?></td>
								<td>
									<div class="fw-semibold text-dark"><?=mo_e($m_subj_plain);?></div>
									<div class="text-muted" style="font-size:0.78rem;">ผู้จอง: <?=mo_e($mreq);?> · <?=mo_e($mr['detail'] ?? '-');?> คน</div>
									<?php if ($mst === 'cancelled'): ?>
										<div class="text-danger" style="font-size:0.76rem;">เหตุผลยกเลิก: <?=mo_e($mr['approve_note'] ?? '-');?></div>
										<?php if (!empty($mr['approve_name'])): ?>
											<div class="text-muted" style="font-size:0.74rem;">ผู้ยกเลิก: <?=mo_e($mr['approve_name']);?></div>
										<?php endif; ?>
									<?php elseif (!empty($mr['approve_note'])): ?>
										<div class="text-danger" style="font-size:0.76rem;">หมายเหตุ: <?=mo_e($mr['approve_note']);?></div>
									<?php endif; ?>
								</td>
								<td class="text-center text-nowrap">
									<?=mo_cal_status_badge($mst);?>
									<?php if (!empty($mr['approve_name'])): ?>
										<div class="text-muted mt-1" style="font-size:0.72rem;"><?=mo_e($mr['approve_name']);?></div>
									<?php endif; ?>
								</td>
								<td class="text-center text-nowrap">
									<div class="d-inline-flex gap-1 align-items-center justify-content-center">
										<?php if ($mst !== 'approved'): ?>
											<form method="post" action="?name=calendar&amp;mgr_page=<?=$mgr_page;?>#room-mgr-queue" class="d-inline" onsubmit="return confirm('ยืนยันอนุมัติการจองห้องประชุมนี้?');">
												<input type="hidden" name="cal_mgr_action" value="approve">
												<input type="hidden" name="booking_id" value="<?=$mid;?>">
												<button type="submit" class="btn btn-success btn-sm fw-semibold mo-cal-act-btn">✅ อนุมัติ</button>
											</form>
										<?php endif; ?>
										<?php if ($mst === 'approved'): ?>
											<?php if ($m_past): ?>
												<button type="button" class="btn btn-outline-secondary btn-sm fw-semibold mo-cal-act-btn" disabled title="ไม่สามารถยกเลิกอนุมัติรายการที่ผ่านวันไปแล้วได้">เลยวันแล้ว</button>
											<?php else: ?>
												<button type="button" class="btn btn-outline-danger btn-sm fw-semibold mo-cal-act-btn" data-subject="<?=mo_e($m_subj_plain);?>" onclick="moCalCancelApprove(<?=$mid;?>, this.getAttribute('data-subject'));">🚫 ยกเลิกอนุมัติ</button>
											<?php endif; ?>
										<?php elseif ($mst !== 'rejected' && $mst !== 'cancelled'): ?>
											<button type="button" class="btn btn-outline-danger btn-sm fw-semibold mo-cal-act-btn" onclick="moCalReject(<?=$mid;?>);">❌ ไม่อนุมัติ</button>
										<?php endif; ?>
									</div>
								</td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				</div>
				<?php if ($mgr_total_pages > 1):
					$mgr_opt = '?name=calendar';
					$mgr_start = (int)(floor(($mgr_page - 1) / 10) * 10 + 1);
					$mgr_end = min($mgr_start + 9, $mgr_total_pages);
					$mo_prev_svg = '<svg class="mo-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>';
					$mo_next_svg = '<svg class="mo-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>';
				?>
				<div class="card-footer bg-white py-2 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
					<span class="mo-pages__sum">ทั้งหมด <b><?=$mgr_total_rows;?></b> รายการ · จำนวน <b><?=$mgr_total_pages;?></b> หน้า</span>
					<span class="mo-pages" role="navigation" aria-label="เลขหน้ารายการจองห้องประชุม">
						<?php if ($mgr_start > 1): ?>
							<a class="mo-pages__step" href="<?=$mgr_opt;?>&amp;mgr_page=<?=($mgr_start - 1);?>#room-mgr-queue" title="10 หน้าก่อนนี้" aria-label="10 หน้าก่อนนี้"><?=$mo_prev_svg;?></a>
							<a href="<?=$mgr_opt;?>&amp;mgr_page=1#room-mgr-queue">1</a>
							<?php if ($mgr_start > 2): ?><span class="mo-pages__gap" aria-hidden="true">…</span><?php endif; ?>
						<?php else: ?>
							<span class="mo-pages__step" aria-hidden="true"><?=$mo_prev_svg;?></span>
						<?php endif; ?>
						<?php for ($mi = $mgr_start; $mi <= $mgr_end; $mi++): ?>
							<?php if ($mi === $mgr_page): ?>
								<span class="mo-pages__cur" aria-current="page"><?=$mi;?></span>
							<?php else: ?>
								<a href="<?=$mgr_opt;?>&amp;mgr_page=<?=$mi;?>#room-mgr-queue"><?=$mi;?></a>
							<?php endif; ?>
						<?php endfor; ?>
						<?php if ($mgr_end < $mgr_total_pages): ?>
							<?php if ($mgr_end < $mgr_total_pages - 1): ?><span class="mo-pages__gap" aria-hidden="true">…</span><?php endif; ?>
							<a href="<?=$mgr_opt;?>&amp;mgr_page=<?=$mgr_total_pages;?>#room-mgr-queue"><?=$mgr_total_pages;?></a>
							<a class="mo-pages__step" href="<?=$mgr_opt;?>&amp;mgr_page=<?=($mgr_end + 1);?>#room-mgr-queue" title="10 หน้าถัดไป" aria-label="10 หน้าถัดไป"><?=$mo_next_svg;?></a>
						<?php else: ?>
							<span class="mo-pages__step" aria-hidden="true"><?=$mo_next_svg;?></span>
						<?php endif; ?>
					</span>
				</div>
				<?php endif; ?>
			<?php endif; ?>
		</div>
	</div>
	<form id="mo-cal-reject-form" method="post" action="?name=calendar&amp;mgr_page=<?=$mgr_page;?>#room-mgr-queue" style="display:none;">
		<input type="hidden" name="cal_mgr_action" value="reject">
		<input type="hidden" name="booking_id" id="mo-cal-reject-id" value="">
		<input type="hidden" name="approve_note" id="mo-cal-reject-note" value="">
	</form>
	<div id="mo-cal-cancel-modal" class="mo-cal-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="mo-cal-cancel-title">
		<div class="mo-cal-modal">
			<div class="px-3 py-2 bg-danger bg-opacity-10 border-bottom d-flex align-items-center justify-content-between">
				<div id="mo-cal-cancel-title" class="fw-bold text-danger small">🚫 ยกเลิกอนุมัติการจองห้องประชุม</div>
				<button type="button" class="btn-close btn-sm" aria-label="ปิด" onclick="moCalCloseCancelModal();"></button>
			</div>
			<form id="mo-cal-cancel-form" method="post" action="?name=calendar&amp;mgr_page=<?=$mgr_page;?>#room-mgr-queue" onsubmit="return moCalSubmitCancel(event);">
				<input type="hidden" name="cal_mgr_action" value="cancel_approve">
				<input type="hidden" name="booking_id" id="mo-cal-cancel-id" value="">
				<div class="p-3">
					<div class="small text-muted mb-2">หัวข้อ: <strong class="text-dark" id="mo-cal-cancel-subj">-</strong></div>
					<label for="mo-cal-cancel-note" class="form-label small fw-semibold mb-1">เหตุผลในการยกเลิกอนุมัติ <span class="text-danger">*</span></label>
					<textarea name="approve_note" id="mo-cal-cancel-note" class="form-control form-control-sm" rows="3" placeholder="กรุณาระบุเหตุผลในการยกเลิกอนุมัติ..." required></textarea>
					<div id="mo-cal-cancel-err" class="text-danger small mt-1" style="display:none;">กรุณาระบุเหตุผลในการยกเลิกอนุมัติ</div>
				</div>
				<div class="px-3 py-2 bg-light border-top d-flex justify-content-end gap-2">
					<button type="button" class="btn btn-outline-secondary btn-sm" onclick="moCalCloseCancelModal();">ปิด</button>
					<button type="submit" class="btn btn-danger btn-sm fw-semibold">ยืนยันยกเลิกอนุมัติ</button>
				</div>
			</form>
		</div>
	</div>
	<script>
	function moCalReject(id) {
		var reason = prompt('ระบุเหตุผลที่ไม่อนุมัติ (เว้นว่างได้):', '');
		if (reason === null) return;
		document.getElementById('mo-cal-reject-id').value = String(id);
		document.getElementById('mo-cal-reject-note').value = reason;
		document.getElementById('mo-cal-reject-form').submit();
	}
	function moCalCancelApprove(id, subj) {
		document.getElementById('mo-cal-cancel-id').value = String(id);
		document.getElementById('mo-cal-cancel-subj').textContent = subj || '-';
		var noteEl = document.getElementById('mo-cal-cancel-note');
		noteEl.value = '';
		document.getElementById('mo-cal-cancel-err').style.display = 'none';
		document.getElementById('mo-cal-cancel-modal').classList.add('is-open');
		setTimeout(function () { noteEl.focus(); }, 50);
	}
	function moCalCloseCancelModal() {
		document.getElementById('mo-cal-cancel-modal').classList.remove('is-open');
	}
	function moCalSubmitCancel(e) {
		var noteEl = document.getElementById('mo-cal-cancel-note');
		var val = (noteEl.value || '').trim();
		if (!val) {
			document.getElementById('mo-cal-cancel-err').style.display = 'block';
			noteEl.focus();
			if (e) e.preventDefault();
			return false;
		}
		noteEl.value = val;
		return true;
	}
	document.getElementById('mo-cal-cancel-modal').addEventListener('click', function (e) {
		if (e.target === this) moCalCloseCancelModal();
	});
	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape') moCalCloseCancelModal();
	});
	</script>
	<?php endif; ?>

	<!-- รายการจองห้องประชุมของฉัน -->
	<?php
	mo_ui_card_start('รายการจองห้องประชุมของ ' . ($cur_u['category_name'] ?? '') . ' (' . $total_rows . ' รายการ)');
	if (empty($my_rows)) {
		mo_ui_empty('ยังไม่มีรายการจองห้องประชุมของคุณ');
	} else {
		mo_ui_table_start(array(
			array('label' => 'ที่', 'class' => 'text-center', 'width' => '48'),
			'ห้องประชุม',
			array('label' => 'วัน เดือน ปี', 'class' => 'text-center', 'width' => '130'),
			array('label' => 'ช่วงเวลา', 'class' => 'text-center', 'width' => '135'),
			'หัวข้อการประชุม',
			array('label' => 'จำนวน (คน)', 'class' => 'text-center', 'width' => '95'),
			array('label' => 'สถานะ', 'class' => 'text-center', 'width' => '115'),
			array('label' => 'ลบ', 'class' => 'text-center', 'width' => '70'),
		), 'table table-hover table-striped table-bordered align-middle mb-0 small');
		$rank = $goto + 1;
		foreach ($my_rows as $cr) {
			$ts = strtotime(trim((string)($cr['date_event'] ?? '')));
			$d_lbl = $ts ? (intval(date('j', $ts)) . ' ' . $th_m_short[intval(date('n', $ts))] . ' ' . (intval(date('Y', $ts)) + 543)) : trim((string)($cr['date_event'] ?? '-'));
			$tin  = trim((string)($cr['timein'] ?? ''));
			$tout = trim((string)($cr['timeout'] ?? ''));
			$cst  = strtolower(trim((string)($cr['approve_status'] ?? 'pending')));
	?>
		<tr>
			<td class="text-center text-muted fw-semibold"><?=$rank++;?></td>
			<td class="fw-semibold text-primary"><?=mo_e($cr['room'] ?? '-');?></td>
			<td class="text-center text-nowrap"><?=mo_e($d_lbl);?></td>
			<td class="text-center text-nowrap">
				<span class="badge rounded-pill text-bg-light border text-dark px-2 py-1">
					🕒 <?=mo_e($tin);?> – <?=mo_e($tout);?> น.
				</span>
			</td>
			<td>
				<?=mo_e(strip_tags((string)($cr['subject'] ?? '-')));?>
				<?php if ($cst === 'cancelled'): ?>
					<div class="text-danger" style="font-size:0.76rem;">เหตุผลยกเลิก: <?=mo_e($cr['approve_note'] ?? '-');?></div>
					<?php if (!empty($cr['approve_name'])): ?>
						<div class="text-muted" style="font-size:0.74rem;">ผู้ยกเลิก: <?=mo_e($cr['approve_name']);?></div>
					<?php endif; ?>
				<?php elseif (!empty($cr['approve_note'])): ?>
					<div class="text-danger" style="font-size:0.76rem;">หมายเหตุ: <?=mo_e($cr['approve_note']);?></div>
				<?php endif; ?>
			</td>
			<td class="text-center"><?=mo_e($cr['detail'] ?? '-');?></td>
			<td class="text-center text-nowrap"><?=mo_cal_status_badge($cst);?></td>
			<td class="text-center">
				<a href="?name=calendar&amp;file=delevent&amp;id=<?=intval($cr['id']);?>"
				   class="btn btn-outline-danger btn-sm py-0 px-2"
				   onclick="return confirm('คุณมั่นใจในการลบรายการจองห้องประชุมนี้?');">ลบ</a>
			</td>
		</tr>
	<?php
		}
		mo_ui_table_end();
		if ($total_pages > 1) {
			echo '<div class="mt-3">';
			mo_ui_pagination($page, $total_pages, '?name=calendar');
			echo '</div>';
		}
	}
	mo_ui_card_end();
	?>

	<!-- รายการจองห้องประชุมของสำนักงาน (แสดงของทุกคนที่จอง) -->
	<div id="office-room-bookings" class="mt-4">
	<?php
	mo_ui_card_start('รายการจองห้องประชุมของสำนักงาน (' . $office_total_rows . ' รายการ)');
	if (empty($office_rows)) {
		mo_ui_empty('ยังไม่มีรายการจองห้องประชุมของสำนักงาน');
	} else {
		mo_ui_table_start(array(
			array('label' => 'ที่', 'class' => 'text-center', 'width' => '48'),
			'ห้องประชุม',
			array('label' => 'วัน เดือน ปี', 'class' => 'text-center', 'width' => '130'),
			array('label' => 'ช่วงเวลา', 'class' => 'text-center', 'width' => '135'),
			'หัวข้อการประชุม',
			array('label' => 'ผู้จอง', 'width' => '180'),
			array('label' => 'จำนวน (คน)', 'class' => 'text-center', 'width' => '95'),
			array('label' => 'สถานะ', 'class' => 'text-center', 'width' => '115'),
		), 'table table-hover table-striped table-bordered align-middle mb-0 small');
		$off_rank = $office_goto + 1;
		foreach ($office_rows as $or) {
			$ots = strtotime(trim((string)($or['date_event'] ?? '')));
			$od_lbl = $ots ? (intval(date('j', $ots)) . ' ' . $th_m_short[intval(date('n', $ots))] . ' ' . (intval(date('Y', $ots)) + 543)) : trim((string)($or['date_event'] ?? '-'));
			$otin  = trim((string)($or['timein'] ?? ''));
			$otout = trim((string)($or['timeout'] ?? ''));
			$ost   = strtolower(trim((string)($or['approve_status'] ?? 'pending')));
			if ($ost === '') $ost = 'pending';
			$opid  = intval($or['person'] ?? 0);
			$oreq  = $user_name_map[$opid] ?? ($opid > 0 ? 'ผู้ใช้ #' . $opid : '-');
	?>
		<tr>
			<td class="text-center text-muted fw-semibold"><?=$off_rank++;?></td>
			<td class="fw-semibold text-primary"><?=mo_e($or['room'] ?? '-');?></td>
			<td class="text-center text-nowrap"><?=mo_e($od_lbl);?></td>
			<td class="text-center text-nowrap">
				<span class="badge rounded-pill text-bg-light border text-dark px-2 py-1">
					🕒 <?=mo_e($otin);?> – <?=mo_e($otout);?> น.
				</span>
			</td>
			<td>
				<?=mo_e(strip_tags((string)($or['subject'] ?? '-')));?>
				<?php if ($ost === 'cancelled'): ?>
					<div class="text-danger" style="font-size:0.76rem;">เหตุผลยกเลิก: <?=mo_e($or['approve_note'] ?? '-');?></div>
					<?php if (!empty($or['approve_name'])): ?>
						<div class="text-muted" style="font-size:0.74rem;">ผู้ยกเลิก: <?=mo_e($or['approve_name']);?></div>
					<?php endif; ?>
				<?php elseif (!empty($or['approve_note'])): ?>
					<div class="text-danger" style="font-size:0.76rem;">หมายเหตุ: <?=mo_e($or['approve_note']);?></div>
				<?php endif; ?>
			</td>
			<td class="text-nowrap"><?=mo_e($oreq);?></td>
			<td class="text-center"><?=mo_e($or['detail'] ?? '-');?></td>
			<td class="text-center text-nowrap"><?=mo_cal_status_badge($ost);?></td>
		</tr>
	<?php
		}
		mo_ui_table_end();
		if ($office_total_pages > 1) {
			$off_params = array('name' => 'calendar');
			if (!empty($_GET['month'])) $off_params['month'] = (string)$_GET['month'];
			if (!empty($_GET['year']))  $off_params['year']  = (string)$_GET['year'];
			if ($page > 1)              $off_params['page']  = $page;
			if ($is_room_mgr && $mgr_page > 1) $off_params['mgr_page'] = $mgr_page;
			$off_url = function ($p) use ($off_params) {
				$off_params['office_page'] = $p;
				return '?' . http_build_query($off_params) . '#office-room-bookings';
			};
			$off_start = max(1, $office_page - 2);
			$off_end   = min($office_total_pages, $office_page + 2);
	?>
		<div class="mt-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
			<div class="small text-muted">ทั้งหมด <b><?=$office_total_rows;?></b> รายการ · หน้า <b><?=$office_page;?></b> / <b><?=$office_total_pages;?></b></div>
			<nav aria-label="แบ่งหน้ารายการจองห้องประชุมของสำนักงาน">
				<ul class="pagination pagination-sm flex-wrap mb-0">
					<li class="page-item<?=($office_page <= 1 ? ' disabled' : '');?>">
						<a class="page-link" href="<?=mo_e($off_url(max(1, $office_page - 1)));?>">&laquo; ก่อนหน้า</a>
					</li>
					<?php if ($off_start > 1): ?>
						<li class="page-item"><a class="page-link" href="<?=mo_e($off_url(1));?>">1</a></li>
						<?php if ($off_start > 2): ?><li class="page-item disabled"><span class="page-link">&hellip;</span></li><?php endif; ?>
					<?php endif; ?>
					<?php for ($op = $off_start; $op <= $off_end; $op++): ?>
						<li class="page-item<?=($op === $office_page ? ' active' : '');?>">
							<a class="page-link" href="<?=mo_e($off_url($op));?>"><?=$op;?></a>
						</li>
					<?php endfor; ?>
					<?php if ($off_end < $office_total_pages): ?>
						<?php if ($off_end < $office_total_pages - 1): ?><li class="page-item disabled"><span class="page-link">&hellip;</span></li><?php endif; ?>
						<li class="page-item"><a class="page-link" href="<?=mo_e($off_url($office_total_pages));?>"><?=$office_total_pages;?></a></li>
					<?php endif; ?>
					<li class="page-item<?=($office_page >= $office_total_pages ? ' disabled' : '');?>">
						<a class="page-link" href="<?=mo_e($off_url(min($office_total_pages, $office_page + 1)));?>">หน้าถัดไป &raquo;</a>
					</li>
				</ul>
			</nav>
		</div>
	<?php
		}
	}
	mo_ui_card_end();
	?>
	</div>
</div>
