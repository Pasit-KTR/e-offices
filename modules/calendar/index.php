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

// จัดการอนุมัติ / ไม่อนุมัติ สำหรับเจ้าหน้าที่จัดการห้องประชุม
if ($is_room_mgr && $_SERVER['REQUEST_METHOD'] === 'POST' && in_array((string)($_POST['cal_mgr_action'] ?? ''), array('approve', 'reject'), true)) {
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

$cal_month = !empty($_GET['month']) ? $_GET['month'] : date('m');
$cal_year  = !empty($_GET['year'])  ? $_GET['year']  : date('Y');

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
	$q_cnt = @mysql_query("SELECT COUNT(*) AS cnt FROM " . TB_CALENDAR . " WHERE approve_status IS NULL OR approve_status='' OR approve_status='pending'");
	$mgr_pending_cnt = ($q_cnt && ($r_cnt = @mysql_fetch_assoc($q_cnt))) ? intval($r_cnt['cnt']) : 0;

	$q_tot = @mysql_query("SELECT COUNT(*) AS cnt FROM " . TB_CALENDAR);
	$mgr_total_rows = ($q_tot && ($r_tot = @mysql_fetch_assoc($q_tot))) ? intval($r_tot['cnt']) : 0;
	$mgr_total_pages = max(1, (int)ceil($mgr_total_rows / $mgr_limit));
	$mgr_page = max(1, min($mgr_total_pages, intval($_GET['mgr_page'] ?? 1)));
	$mgr_goto = ($mgr_page - 1) * $mgr_limit;

	$q_all = $db->select_query(
		"SELECT * FROM " . TB_CALENDAR . " "
		. "ORDER BY (CASE WHEN approve_status IS NULL OR approve_status='' OR approve_status='pending' THEN 0 ELSE 1 END) ASC, "
		. "date_event DESC, timein DESC, id DESC LIMIT {$mgr_goto}, {$mgr_limit}"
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
$q_off_tot = @mysql_query("SELECT COUNT(*) AS cnt FROM " . TB_CALENDAR);
$office_total_rows = ($q_off_tot && ($r_off_tot = @mysql_fetch_assoc($q_off_tot))) ? intval($r_off_tot['cnt']) : 0;
$office_total_pages = max(1, (int)ceil($office_total_rows / $office_limit));
$office_page = max(1, min($office_total_pages, intval($_GET['office_page'] ?? 1)));
$office_goto = ($office_page - 1) * $office_limit;

$office_rows = array();
$res_off = $db->select_query(
	"SELECT * FROM " . TB_CALENDAR . " ORDER BY date_event DESC, timein DESC, id DESC LIMIT {$office_goto}, {$office_limit}"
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
								<th class="text-center" style="width:170px;">พิจารณา</th>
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
						?>
							<tr class="<?= $mst === 'pending' ? 'table-warning bg-opacity-10' : ''; ?>">
								<td class="text-center text-nowrap"><?=mo_e($md);?></td>
								<td class="text-center text-nowrap">🕒 <?=mo_e($mr['timein'] ?? '');?>–<?=mo_e($mr['timeout'] ?? '');?> น.</td>
								<td class="fw-semibold text-primary"><?=mo_e($mr['room'] ?? '-');?></td>
								<td>
									<div class="fw-semibold text-dark"><?=mo_e(strip_tags((string)($mr['subject'] ?? '-')));?></div>
									<div class="text-muted" style="font-size:0.78rem;">ผู้จอง: <?=mo_e($mreq);?> · <?=mo_e($mr['detail'] ?? '-');?> คน</div>
									<?php if (!empty($mr['approve_note'])): ?>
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
									<div class="d-inline-flex gap-1">
										<?php if ($mst !== 'approved'): ?>
											<form method="post" action="?name=calendar&amp;mgr_page=<?=$mgr_page;?>#room-mgr-queue" class="d-inline" onsubmit="return confirm('ยืนยันอนุมัติการจองห้องประชุมนี้?');">
												<input type="hidden" name="cal_mgr_action" value="approve">
												<input type="hidden" name="booking_id" value="<?=$mid;?>">
												<button type="submit" class="btn btn-success btn-sm py-0 px-2 fw-semibold">✅ อนุมัติ</button>
											</form>
										<?php endif; ?>
										<?php if ($mst !== 'rejected'): ?>
											<button type="button" class="btn btn-outline-danger btn-sm py-0 px-2 fw-semibold" onclick="moCalReject(<?=$mid;?>);">❌ ไม่อนุมัติ</button>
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
	<script>
	function moCalReject(id) {
		var reason = prompt('ระบุเหตุผลที่ไม่อนุมัติ (เว้นว่างได้):', '');
		if (reason === null) return;
		document.getElementById('mo-cal-reject-id').value = String(id);
		document.getElementById('mo-cal-reject-note').value = reason;
		document.getElementById('mo-cal-reject-form').submit();
	}
	</script>
	<?php endif; ?>

	<!-- ปฏิทินการใช้ห้องประชุม -->
	<div class="card shadow-sm border mb-4">
		<div class="card-header bg-light fw-bold small">📅 ปฏิทินรายการจองห้องประชุม</div>
		<div class="card-body p-2 p-md-3 table-responsive text-center mo-cal-center">
			<?php
			$cal = new MyCalendar;
			echo $cal->getmonthView($cal_month, $cal_year);
			?>
		</div>
	</div>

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
				<?php if (!empty($cr['approve_note'])): ?>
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
				<?php if (!empty($or['approve_note'])): ?>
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
