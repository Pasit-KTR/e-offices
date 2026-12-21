<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$__u_esc = mysql_real_escape_string((string)($_SESSION['user_user'] ?? ''));
$res_u = $db->select_query("SELECT * FROM `" . TB_user . "` WHERE username='{$__u_esc}' LIMIT 1");
$cur_u = $res_u ? $db->fetch($res_u) : array();
$cur_uid = intval($cur_u['id'] ?? 0);
$is_car_officer = (intval($cur_u['status'] ?? 0) === 1 && ((string)($cur_u['car'] ?? '') === '13' || (string)($cur_u['work'] ?? '') === '13'));

if (!$is_car_officer) {
	$db->closedb();
	echo '<div class="container-lg py-4"><div class="alert alert-danger border-0 shadow-sm"><strong>⛔ ไม่มีสิทธิ์เข้าถึง:</strong> หน้านี้สำหรับเจ้าหน้าที่ยานพาหนะ (จนท.จองรถ) เท่านั้น</div><a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a></div>';
	return;
}

$today = date('Y-m-d');
$today_esc = mysql_real_escape_string($today);
$th_m_short = array(1=>'ม.ค.',2=>'ก.พ.',3=>'มี.ค.',4=>'เม.ย.',5=>'พ.ค.',6=>'มิ.ย.',7=>'ก.ค.',8=>'ส.ค.',9=>'ก.ย.',10=>'ต.ค.',11=>'พ.ย.',12=>'ธ.ค.');
$fmt_th_date = function($d) use ($th_m_short) {
	$d = trim((string)$d);
	$ts = ($d !== '' && $d !== '0000-00-00') ? strtotime($d) : false;
	if (!$ts) return '-';
	return intval(date('j', $ts)) . ' ' . $th_m_short[intval(date('n', $ts))] . ' ' . (intval(date('Y', $ts)) + 543);
};

// 1) โหลดทะเบียนรถยนต์ทั้งหมด
$cars = array();
$active_car_count = 0;
$res_cars = $db->select_query("SELECT * FROM `" . TB_TABAINCAR . "` ORDER BY status DESC, sort ASC, id ASC");
while ($res_cars && ($c = $db->fetch($res_cars))) {
	$cars[] = $c;
	if ((string)($c['status'] ?? '0') === '1') {
		$active_car_count++;
	}
}

// 2) นับพนักงานขับรถที่แต่งตั้ง
$driver_count = 0;
$chk_drv = @mysql_query("SHOW COLUMNS FROM `" . TB_user . "` LIKE 'driver_mgr'");
if ($chk_drv && @mysql_num_rows($chk_drv) > 0) {
	$q_dc = $db->select_query("SELECT COUNT(*) AS cnt FROM `" . TB_user . "` WHERE status='1' AND (driver_mgr='20' OR work='20')");
	$r_dc = $q_dc ? $db->fetch($q_dc) : null;
	$driver_count = intval($r_dc['cnt'] ?? 0);
} else {
	$q_dc = $db->select_query("SELECT COUNT(*) AS cnt FROM `" . TB_user . "` WHERE status='1' AND work='20'");
	$r_dc = $q_dc ? $db->fetch($q_dc) : null;
	$driver_count = intval($r_dc['cnt'] ?? 0);
}

// 3) นับรายการขอใช้รถที่รอดำเนินการในคิว จนท.
$pending_where = "(category='{$cur_uid}' OR category LIKE '%,{$cur_uid},%' OR category='CAR_POOL') AND comment1 NOT IN ('อนุญาต','ไม่อนุญาต','ยกเลิก')";
$q_pc = $db->select_query("SELECT COUNT(*) AS cnt FROM `" . TB_CAR . "` WHERE {$pending_where}");
$r_pc = $q_pc ? $db->fetch($q_pc) : null;
$pending_count = intval($r_pc['cnt'] ?? 0);

// 4) รายการที่ใช้รถวันนี้ (จาก web_car และ web_calendarcar)
$today_bookings = array();
$busy_cars = array();
$res_tb = $db->select_query(
	"SELECT id, topic, name, na, date1, date2, time1, time2, tabain, driver, comment1 "
	. "FROM `" . TB_CAR . "` "
	. "WHERE date1 <= '{$today_esc}' AND date2 >= '{$today_esc}' AND comment1 NOT IN ('ไม่อนุญาต','ยกเลิก') "
	. "ORDER BY id DESC"
);
while ($res_tb && ($b = $db->fetch($res_tb))) {
	$today_bookings[] = $b;
	$tb_key = trim((string)($b['tabain'] ?? ''));
	if ($tb_key !== '') {
		$busy_cars[$tb_key][] = $b;
	}
}

$today_cal = array();
if (defined('TB_CALENDARCAR')) {
	$res_tc = $db->select_query(
		"SELECT id, date_event, timeout, tabain, subject, detail, person, work "
		. "FROM `" . TB_CALENDARCAR . "` "
		. "WHERE date_event='{$today_esc}' "
		. "ORDER BY timeout ASC, id DESC"
	);
	while ($res_tc && ($ev = $db->fetch($res_tc))) {
		$today_cal[] = $ev;
		$tb_key = trim((string)($ev['tabain'] ?? ''));
		if ($tb_key !== '' && !isset($busy_cars[$tb_key])) {
			$busy_cars[$tb_key][] = array(
				'name' => trim((string)($ev['person'] ?? '')),
				'driver' => trim((string)($ev['work'] ?? '')),
				'comment1' => 'ลงปฏิทิน',
				'time1' => trim((string)($ev['timeout'] ?? '')),
			);
		}
	}
}

// 5) รายการขอใช้รถที่รอดำเนินการล่าสุด 10 รายการ
$pending_rows = array();
$res_pr = $db->select_query(
	"SELECT id, topic, name, na, date1, date2, tabain, driver, comment1, post_date "
	. "FROM `" . TB_CAR . "` "
	. "WHERE (category='{$cur_uid}' OR category LIKE '%,{$cur_uid},%' OR category='CAR_POOL') "
	. "ORDER BY id DESC LIMIT 10"
);
while ($res_pr && ($pr = $db->fetch($res_pr))) {
	$pending_rows[] = $pr;
}

$db->closedb();
$today_used_count = count($busy_cars);
?>
<div class="container-xl py-3 px-2 px-md-3">
	<?php
	mo_ui_page_header(
		'ศูนย์จัดการยานพาหนะ (เจ้าหน้าที่ยานพาหนะ)',
		'ภาพรวมการจัดรถวันนี้ สถานะความพร้อมของรถยนต์ และเครื่องมือจัดการทะเบียนรถยนต์/พนักงานขับรถ',
		array(
			array('label' => '← กลับหน้าหลัก', 'href' => 'index.php', 'class' => 'btn-outline-secondary'),
		)
	);
	?>

	<!-- KPI Cards -->
	<div class="row g-2 g-md-3 mb-3">
		<div class="col-6 col-lg-3">
			<div class="card border-0 shadow-sm h-100" style="border-radius:12px;border-left:4px solid #0d6efd !important;">
				<div class="card-body py-3">
					<div class="small text-muted fw-semibold">🚗 รถยนต์พร้อมใช้งาน</div>
					<div class="fs-3 fw-bold text-primary mt-1"><?= number_format($active_car_count); ?> <span class="fs-6 fw-normal text-muted">คัน</span></div>
				</div>
			</div>
		</div>
		<div class="col-6 col-lg-3">
			<div class="card border-0 shadow-sm h-100" style="border-radius:12px;border-left:4px solid #198754 !important;">
				<div class="card-body py-3">
					<div class="small text-muted fw-semibold">🧑‍✈️ พนักงานขับรถ</div>
					<div class="fs-3 fw-bold text-success mt-1"><?= number_format($driver_count); ?> <span class="fs-6 fw-normal text-muted">คน</span></div>
				</div>
			</div>
		</div>
		<div class="col-6 col-lg-3">
			<div class="card border-0 shadow-sm h-100" style="border-radius:12px;border-left:4px solid #fd7e14 !important;">
				<div class="card-body py-3">
					<div class="small text-muted fw-semibold">📋 รอจัดรถ/ดำเนินการ</div>
					<div class="fs-3 fw-bold text-warning-emphasis mt-1"><?= number_format($pending_count); ?> <span class="fs-6 fw-normal text-muted">รายการ</span></div>
				</div>
			</div>
		</div>
		<div class="col-6 col-lg-3">
			<div class="card border-0 shadow-sm h-100" style="border-radius:12px;border-left:4px solid #6f42c1 !important;">
				<div class="card-body py-3">
					<div class="small text-muted fw-semibold">📅 รถถูกใช้งานวันนี้</div>
					<div class="fs-3 fw-bold mt-1" style="color:#6f42c1;"><?= number_format($today_used_count); ?> <span class="fs-6 fw-normal text-muted">คัน</span></div>
				</div>
			</div>
		</div>
	</div>

	<!-- เมนูลัดจัดการยานพาหนะ -->
	<div class="card border-0 shadow-sm mb-3" style="border-radius:14px;">
		<div class="card-header bg-white border-bottom py-2 px-3 fw-bold text-dark">เมนูจัดการงานยานพาหนะ</div>
		<div class="card-body p-3">
			<div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 g-2">
				<div class="col">
					<a href="?name=car&amp;op=car_read&amp;category=<?= $cur_uid; ?>" class="d-flex align-items-center justify-content-between p-2 px-3 rounded border bg-light-subtle text-decoration-none fw-semibold text-dark h-100">
						<span>📥 รายการขอใช้รถยนต์</span>
						<?php if ($pending_count > 0): ?><span class="badge rounded-pill text-bg-danger"><?= $pending_count; ?></span><?php endif; ?>
					</a>
				</div>
				<div class="col">
					<a href="?name=car&amp;file=manage_cars" class="d-block p-2 px-3 rounded border bg-light-subtle text-decoration-none fw-semibold text-primary h-100">🚗 จัดการทะเบียนรถยนต์</a>
				</div>
				<div class="col">
					<a href="?name=car&amp;file=manage_drivers" class="d-block p-2 px-3 rounded border bg-light-subtle text-decoration-none fw-semibold text-success h-100">🧑‍✈️ แต่งตั้งพนักงานขับรถ</a>
				</div>
				<div class="col">
					<a href="?name=car&amp;file=indexcar" class="d-block p-2 px-3 rounded border bg-light-subtle text-decoration-none fw-semibold text-dark h-100">📅 ปฏิทินการใช้รถยนต์ส่วนกลาง</a>
				</div>
				<div class="col">
					<a href="?name=car&amp;file=tabaincar&amp;op=car_read" class="d-block p-2 px-3 rounded border bg-light-subtle text-decoration-none fw-semibold text-dark h-100">📚 ทะเบียนจองรถที่อนุญาตแล้ว</a>
				</div>
				<div class="col">
					<a href="?name=car&amp;file=add&amp;op=car_add" class="d-block p-2 px-3 rounded border bg-light-subtle text-decoration-none fw-semibold text-dark h-100">➕ บันทึกจองรถยนต์ใหม่</a>
				</div>
			</div>
		</div>
	</div>

	<!-- สถานะความพร้อมรถยนต์วันนี้ -->
	<div class="card border-0 shadow-sm mb-3" style="border-radius:14px;">
		<div class="card-header bg-white border-bottom py-2 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
			<span class="fw-bold text-dark">🚘 สถานะรถยนต์วันนี้ (<?= htmlspecialchars($fmt_th_date($today), ENT_QUOTES, 'UTF-8'); ?>)</span>
			<a href="?name=car&amp;file=manage_cars" class="btn btn-outline-primary btn-sm py-0 px-2">จัดการทะเบียนรถ</a>
		</div>
		<div class="card-body p-3">
			<?php if (empty($cars)): ?>
				<div class="text-muted small text-center py-3">ยังไม่มีข้อมูลทะเบียนรถยนต์ กรุณาเพิ่มที่เมนู "จัดการทะเบียนรถยนต์"</div>
			<?php else: ?>
				<div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-2">
					<?php foreach ($cars as $c):
						$cname = trim((string)($c['name'] ?? ''));
						$is_active = ((string)($c['status'] ?? '0') === '1');
						$uses = $busy_cars[$cname] ?? array();
						if (!$is_active) {
							$badge = '<span class="badge text-bg-secondary">ปิดปรับปรุง</span>';
							$border_c = '#adb5bd';
						} elseif (!empty($uses)) {
							$badge = '<span class="badge text-bg-warning text-dark">ถูกจอง/ใช้งาน</span>';
							$border_c = '#ffc107';
						} else {
							$badge = '<span class="badge text-bg-success">ว่าง</span>';
							$border_c = '#198754';
						}
					?>
					<div class="col">
						<div class="border rounded-3 p-2 px-3 h-100 bg-white" style="border-left:4px solid <?= $border_c; ?> !important;">
							<div class="d-flex align-items-center justify-content-between gap-2">
								<strong class="text-dark"><?= htmlspecialchars($cname !== '' ? $cname : '-', ENT_QUOTES, 'UTF-8'); ?></strong>
								<?= $badge; ?>
							</div>
							<?php if (!empty($uses)): ?>
								<div class="small text-muted mt-1">
									<?php foreach ($uses as $u): ?>
										<div>ผู้ขอ: <?= htmlspecialchars(trim((string)($u['name'] ?? '-')), ENT_QUOTES, 'UTF-8'); ?> · คนขับ: <?= htmlspecialchars(trim((string)($u['driver'] ?? '-')), ENT_QUOTES, 'UTF-8'); ?></div>
									<?php endforeach; ?>
								</div>
							<?php elseif ($is_active): ?>
								<div class="small text-success mt-1">พร้อมให้จัดสรรวันนี้</div>
							<?php endif; ?>
						</div>
					</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	</div>

	<!-- ตารางการจัดรถวันนี้ -->
	<div class="card border-0 shadow-sm mb-3" style="border-radius:14px;">
		<div class="card-header bg-white border-bottom py-2 px-3 fw-bold text-dark">
			🗓️ รายการจัดรถวันนี้ (<?= count($today_bookings); ?> รายการ)
		</div>
		<div class="table-responsive">
			<table class="table table-hover table-bordered align-middle mb-0 small">
				<thead class="table-light">
					<tr>
						<th style="min-width:200px;">เรื่อง / สถานที่</th>
						<th class="text-center" style="width:140px;">วันที่ใช้รถ</th>
						<th class="text-center" style="width:140px;">ทะเบียนรถ</th>
						<th style="width:150px;">พนักงานขับรถ</th>
						<th style="width:150px;">ผู้ขอใช้รถ</th>
						<th class="text-center" style="width:110px;">สถานะ</th>
						<th class="text-center" style="width:90px;">จัดการ</th>
					</tr>
				</thead>
				<tbody>
					<?php if (empty($today_bookings)): ?>
						<tr><td colspan="7" class="text-center text-muted py-3">ไม่มีรายการขอใช้รถยนต์สำหรับวันนี้</td></tr>
					<?php else: ?>
						<?php foreach ($today_bookings as $b):
							$bid = intval($b['id'] ?? 0);
							$st = trim((string)($b['comment1'] ?? ''));
							$st_badge = ($st === 'อนุญาต') ? 'text-bg-success' : 'text-bg-warning text-dark';
						?>
						<tr>
							<td>
								<div class="fw-semibold text-dark"><?= htmlspecialchars(trim((string)($b['topic'] ?? '-')), ENT_QUOTES, 'UTF-8'); ?></div>
								<?php if (trim((string)($b['na'] ?? '')) !== ''): ?>
									<div class="text-muted">ณ <?= htmlspecialchars(trim((string)$b['na']), ENT_QUOTES, 'UTF-8'); ?></div>
								<?php endif; ?>
							</td>
							<td class="text-center text-nowrap"><?= htmlspecialchars($fmt_th_date($b['date1'] ?? '') . ' - ' . $fmt_th_date($b['date2'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
							<td class="text-center fw-semibold text-primary"><?= htmlspecialchars(trim((string)($b['tabain'] ?? '-')) ?: '-', ENT_QUOTES, 'UTF-8'); ?></td>
							<td><?= htmlspecialchars(trim((string)($b['driver'] ?? '-')) ?: '-', ENT_QUOTES, 'UTF-8'); ?></td>
							<td><?= htmlspecialchars(trim((string)($b['name'] ?? '-')) ?: '-', ENT_QUOTES, 'UTF-8'); ?></td>
							<td class="text-center"><span class="badge <?= $st_badge; ?>"><?= htmlspecialchars($st !== '' ? $st : 'รอดำเนินการ', ENT_QUOTES, 'UTF-8'); ?></span></td>
							<td class="text-center">
								<a href="popup2.php?name=car&amp;file=readcar&amp;id=<?= $bid; ?>" target="_blank" class="btn btn-outline-primary btn-sm py-0 px-2">ดู</a>
							</td>
						</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
	</div>

	<!-- รายการขอใช้รถล่าสุด -->
	<div class="card border-0 shadow-sm" style="border-radius:14px;">
		<div class="card-header bg-white border-bottom py-2 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
			<span class="fw-bold text-dark">📥 รายการขอใช้รถยนต์ในคิวล่าสุด (10 รายการ)</span>
			<a href="?name=car&amp;op=car_read&amp;category=<?= $cur_uid; ?>" class="btn btn-outline-secondary btn-sm py-0 px-2">ดูทั้งหมด</a>
		</div>
		<div class="table-responsive">
			<table class="table table-hover table-bordered align-middle mb-0 small">
				<thead class="table-light">
					<tr>
						<th style="min-width:200px;">เรื่อง</th>
						<th class="text-center" style="width:150px;">วันที่ใช้รถ</th>
						<th class="text-center" style="width:130px;">ทะเบียนรถ</th>
						<th style="width:140px;">พนักงานขับรถ</th>
						<th style="width:140px;">ผู้ขอใช้รถ</th>
						<th class="text-center" style="width:110px;">สถานะ</th>
						<th class="text-center" style="width:110px;">ดำเนินการ</th>
					</tr>
				</thead>
				<tbody>
					<?php if (empty($pending_rows)): ?>
						<tr><td colspan="7" class="text-center text-muted py-3">ยังไม่มีรายการขอใช้รถยนต์ในคิว</td></tr>
					<?php else: ?>
						<?php foreach ($pending_rows as $pr):
							$pid = intval($pr['id'] ?? 0);
							$st = trim((string)($pr['comment1'] ?? ''));
						?>
						<tr>
							<td class="fw-semibold text-dark"><?= htmlspecialchars(trim((string)($pr['topic'] ?? '-')), ENT_QUOTES, 'UTF-8'); ?></td>
							<td class="text-center text-nowrap"><?= htmlspecialchars($fmt_th_date($pr['date1'] ?? '') . ' - ' . $fmt_th_date($pr['date2'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
							<td class="text-center"><?= htmlspecialchars(trim((string)($pr['tabain'] ?? '-')) ?: '-', ENT_QUOTES, 'UTF-8'); ?></td>
							<td><?= htmlspecialchars(trim((string)($pr['driver'] ?? '-')) ?: '-', ENT_QUOTES, 'UTF-8'); ?></td>
							<td><?= htmlspecialchars(trim((string)($pr['name'] ?? '-')) ?: '-', ENT_QUOTES, 'UTF-8'); ?></td>
							<td class="text-center">
								<?php if ($st === 'อนุญาต'): ?>
									<span class="badge text-bg-success">อนุญาต</span>
								<?php elseif ($st === 'ไม่อนุญาต' || $st === 'ยกเลิก'): ?>
									<span class="badge text-bg-danger"><?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8'); ?></span>
								<?php else: ?>
									<span class="badge text-bg-warning text-dark"><?= htmlspecialchars($st !== '' ? $st : 'รอดำเนินการ', ENT_QUOTES, 'UTF-8'); ?></span>
								<?php endif; ?>
							</td>
							<td class="text-center text-nowrap">
								<a href="popup2.php?name=car&amp;file=readcar&amp;id=<?= $pid; ?>" target="_blank" class="btn btn-outline-secondary btn-sm py-0 px-2">ดู</a>
								<a href="?name=car&amp;file=sentturagan&amp;op=car_edit&amp;id=<?= $pid; ?>" class="btn btn-outline-primary btn-sm py-0 px-2">จัดรถ</a>
							</td>
						</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>
