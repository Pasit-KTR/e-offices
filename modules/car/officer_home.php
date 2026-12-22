<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$__u_esc = mysql_real_escape_string((string)($_SESSION['user_user'] ?? ''));
$res_u = $db->select_query("SELECT * FROM `" . TB_user . "` WHERE username='{$__u_esc}' LIMIT 1");
$cur_u = $res_u ? $db->fetch($res_u) : array();
$cur_uid = intval($cur_u['id'] ?? 0);
$actor_name = trim((string)($cur_u['category_name'] ?? $_SESSION['user_user'] ?? 'staff'));
$is_car_officer = (intval($cur_u['status'] ?? 0) === 1 && ((string)($cur_u['car'] ?? '') === '13' || (string)($cur_u['work'] ?? '') === '13'));

if (!$is_car_officer) {
	$db->closedb();
	echo '<div class="container-lg py-4"><div class="alert alert-danger border-0 shadow-sm"><strong>⛔ ไม่มีสิทธิ์เข้าถึง:</strong> หน้านี้สำหรับเจ้าหน้าที่ยานพาหนะ (จนท.จองรถ) เท่านั้น</div><a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a></div>';
	return;
}

require_once dirname(__DIR__, 2) . '/includes/car_swap.in.php';
mo_car_ensure_swap_schema($db);

// ตรวจสอบให้มีคอลัมน์จัดการรถว่าง / คืนรถก่อนกำหนด (additive-only)
foreach (array(
	'return_early'      => "TINYINT(1) NOT NULL DEFAULT 0",
	'return_early_note' => "VARCHAR(500) NOT NULL DEFAULT ''",
	'return_early_at'   => "DATETIME DEFAULT NULL",
) as $__col => $__def) {
	$__chk = @mysql_query("SHOW COLUMNS FROM `" . TB_CAR . "` LIKE '{$__col}'");
	if (!$__chk || @mysql_num_rows($__chk) === 0) {
		@$db->select_query("ALTER TABLE `" . TB_CAR . "` ADD COLUMN `{$__col}` {$__def}");
	}
}

$mo_msg = '';
$mo_err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$act = trim((string)($_POST['act'] ?? ''));
	if (!mo_form_token_ok('car_officer_home', (string)($_POST['mo_token'] ?? ''))) {
		$mo_err = 'แบบฟอร์มหมดอายุหรือส่งซ้ำ กรุณาลองใหม่อีกครั้ง';
	} elseif ($act === 'mark_return_early') {
		$cid = intval($_POST['car_id'] ?? 0);
		$note = trim((string)($_POST['return_early_note'] ?? ''));
		if ($cid > 0) {
			$ok = $db->update_db(TB_CAR, array(
				'return_early'      => 1,
				'return_early_note' => $note,
				'return_early_at'   => date('Y-m-d H:i:s'),
			), "id='{$cid}'");
			if ($ok) {
				$mo_msg = 'บันทึกสถานะรถกลับมาแล้ว / ว่างพร้อมใช้งานเรียบร้อยแล้ว';
				if (function_exists('mo_sec_audit_log')) {
					mo_sec_audit_log('car_return_early', $actor_name, 'คืนรถก่อนกำหนด car_id=' . $cid . ' note=' . $note, 'car_officer');
				}
			} else {
				$mo_err = 'ไม่สามารถบันทึกสถานะรถว่างได้';
			}
		}
	} elseif ($act === 'undo_return_early') {
		$cid = intval($_POST['car_id'] ?? 0);
		if ($cid > 0) {
			$ok = $db->update_db(TB_CAR, array(
				'return_early'      => 0,
				'return_early_note' => '',
				'return_early_at'   => null,
			), "id='{$cid}'");
			if ($ok) {
				$mo_msg = 'ยกเลิกสถานะคืนรถก่อนกำหนดเรียบร้อยแล้ว';
			} else {
				$mo_err = 'ไม่สามารถปรับปรุงสถานะได้';
			}
		}
	} elseif ($act === 'swap_car') {
		$sw_res = mo_car_handle_swap_post($db, $cur_uid, $actor_name);
		if ($sw_res['ok']) {
			$mo_msg = $sw_res['msg'];
		} else {
			$mo_err = $sw_res['err'];
		}
	} elseif ($act === 'cancel_approval') {
		$cn_res = mo_car_handle_cancel_post($db, $actor_name);
		if ($cn_res['ok']) {
			$mo_msg = $cn_res['msg'];
		} else {
			$mo_err = $cn_res['err'];
		}
	}
}

$mo_token = mo_form_token_new('car_officer_home');
$__swap_opts = mo_car_active_options($db);

$today = date('Y-m-d');
$today_esc = mysql_real_escape_string($today);
$th_m_short = array(1=>'ม.ค.',2=>'ก.พ.',3=>'มี.ค.',4=>'เม.ย.',5=>'พ.ค.',6=>'มิ.ย.',7=>'ก.ค.',8=>'ส.ค.',9=>'ก.ย.',10=>'ต.ค.',11=>'พ.ย.',12=>'ธ.ค.');
$fmt_th_date = function($d) use ($th_m_short) {
	$d = trim((string)$d);
	$ts = ($d !== '' && $d !== '0000-00-00') ? strtotime($d) : false;
	if (!$ts) return '-';
	return intval(date('j', $ts)) . ' ' . $th_m_short[intval(date('n', $ts))] . ' ' . (intval(date('Y', $ts)) + 543);
};
$fmt_car_status = function($raw) {
	$s = trim((string)$raw);
	$map = array(
		''   => 'รอดำเนินการ',
		'A'  => 'รอเสนอแฟ้ม',
		'1'  => 'รอเสนอแฟ้ม',
		'B'  => 'เสนอ ผอ.กลุ่ม',
		'3'  => 'เจ้าหน้าที่',
		'4'  => 'เจ้าหน้าที่',
		'5'  => 'เสนอ ผอ.กลุ่ม',
		'6'  => 'เสนอ ผอ.กลุ่ม',
		'7'  => 'เสนอรองผู้อำนวยการ',
		'8'  => 'เสนอรองผู้อำนวยการ',
		'9'  => 'เสนอผู้บริหาร',
		'10' => 'เสนอผู้บริหาร',
		'11' => 'ส่งคืน',
		'12' => 'ส่งคืน',
	);
	return array_key_exists($s, $map) ? $map[$s] : $s;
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
$pending_where = "(category='{$cur_uid}' OR category LIKE '%,{$cur_uid},%' OR category='CAR_POOL') AND comment1 NOT IN ('อนุญาต','ไม่อนุญาต','ยกเลิก','ยกเลิกการอนุญาต')";
$q_pc = $db->select_query("SELECT COUNT(*) AS cnt FROM `" . TB_CAR . "` WHERE {$pending_where}");
$r_pc = $q_pc ? $db->fetch($q_pc) : null;
$pending_count = intval($r_pc['cnt'] ?? 0);

// 4) รายการที่ใช้รถวันนี้ (จาก web_car และ web_calendarcar)
$now_ts = time();
$thai_digits = array('๐','๑','๒','๓','๔','๕','๖','๗','๘','๙');
$arab_digits = array('0','1','2','3','4','5','6','7','8','9');
$parse_end_ts = function($d2, $t2) use ($thai_digits, $arab_digits) {
	$d2 = trim((string)$d2);
	$t2 = str_replace($thai_digits, $arab_digits, trim((string)$t2));
	if ($d2 === '' || $d2 === '0000-00-00' || $t2 === '') return false;
	if (!preg_match('/(\d{1,2})\s*[:.]\s*(\d{2})/', $t2, $m)) return false;
	$hh = intval($m[1]);
	$mm = intval($m[2]);
	if ($hh < 0 || $hh > 23 || $mm < 0 || $mm > 59) return false;
	return strtotime(sprintf('%s %02d:%02d:00', $d2, $hh, $mm));
};

$today_bookings = array();
$busy_cars = array();
$freed_cars = array();
$ended_cars = array();
$res_tb = $db->select_query(
	"SELECT id, topic, name, na, date1, date2, time1, time2, tabain, driver, orig_tabain, orig_driver, swap_count, last_swap_by, last_swap_at, comment1, return_early, return_early_note, return_early_at "
	. "FROM `" . TB_CAR . "` "
	. "WHERE date1 <= '{$today_esc}' AND date2 >= '{$today_esc}' AND comment1 NOT IN ('ไม่อนุญาต','ยกเลิก','ยกเลิกการอนุญาต') "
	. "ORDER BY id DESC"
);
while ($res_tb && ($b = $db->fetch($res_tb))) {
	$end_ts = $parse_end_ts($b['date2'] ?? '', $b['time2'] ?? '');
	$is_ended = ($end_ts !== false && $now_ts >= $end_ts);
	$b['_is_ended'] = $is_ended;
	$today_bookings[] = $b;
	$tb_key = trim((string)($b['tabain'] ?? ''));
	if ($tb_key !== '') {
		if (intval($b['return_early'] ?? 0) === 1) {
			$freed_cars[$tb_key][] = $b;
		} elseif ($is_ended) {
			$ended_cars[$tb_key][] = $b;
		} else {
			$busy_cars[$tb_key][] = $b;
		}
	}
}

if (defined('TB_CALENDARCAR')) {
	$res_tc = $db->select_query(
		"SELECT id, date_event, timeout, tabain, subject, detail, person, work "
		. "FROM `" . TB_CALENDARCAR . "` "
		. "WHERE date_event='{$today_esc}' "
		. "ORDER BY timeout ASC, id DESC"
	);
	while ($res_tc && ($ev = $db->fetch($res_tc))) {
		$tb_key = trim((string)($ev['tabain'] ?? ''));
		if ($tb_key !== '' && !isset($busy_cars[$tb_key]) && !isset($freed_cars[$tb_key])) {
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
	mo_ui_alert($mo_msg, 'success');
	mo_ui_alert($mo_err, 'danger');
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
					<a href="?name=car&amp;op=car_read&amp;category=<?= $cur_uid; ?>" class="d-flex align-items-center justify-content-center gap-2 p-2 px-3 rounded border bg-light-subtle text-decoration-none fw-semibold text-dark text-center h-100">
						<span>📥 รายการขอใช้รถยนต์</span>
						<?php if ($pending_count > 0): ?><span class="badge rounded-pill text-bg-danger"><?= $pending_count; ?></span><?php endif; ?>
					</a>
				</div>
				<div class="col">
					<a href="?name=car&amp;file=manage_cars" class="d-flex align-items-center justify-content-center p-2 px-3 rounded border bg-light-subtle text-decoration-none fw-semibold text-primary text-center h-100">🚗 จัดการทะเบียนรถยนต์</a>
				</div>
				<div class="col">
					<a href="?name=car&amp;file=manage_drivers" class="d-flex align-items-center justify-content-center p-2 px-3 rounded border bg-light-subtle text-decoration-none fw-semibold text-success text-center h-100">🧑‍✈️ แต่งตั้งพนักงานขับรถ</a>
				</div>
				<div class="col">
					<a href="?name=car&amp;file=indexcar" class="d-flex align-items-center justify-content-center p-2 px-3 rounded border bg-light-subtle text-decoration-none fw-semibold text-dark text-center h-100">📅 ปฏิทินการใช้รถยนต์ส่วนกลาง</a>
				</div>
				<div class="col">
					<a href="?name=car&amp;file=tabaincar&amp;op=car_read" class="d-flex align-items-center justify-content-center p-2 px-3 rounded border bg-light-subtle text-decoration-none fw-semibold text-dark text-center h-100">📚 ทะเบียนจองรถที่อนุญาตแล้ว</a>
				</div>
				<div class="col">
					<a href="?name=car&amp;file=add&amp;op=car_add" class="d-flex align-items-center justify-content-center p-2 px-3 rounded border bg-light-subtle text-decoration-none fw-semibold text-dark text-center h-100">➕ บันทึกจองรถยนต์ใหม่</a>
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
						$freed = $freed_cars[$cname] ?? array();
						$ended = $ended_cars[$cname] ?? array();
						if (!$is_active) {
							$badge = '<span class="badge text-bg-secondary">ปิดปรับปรุง</span>';
							$border_c = '#adb5bd';
						} elseif (!empty($uses)) {
							$badge = '<span class="badge text-bg-warning text-dark">ถูกจอง/ใช้งาน</span>';
							$border_c = '#ffc107';
						} elseif (!empty($freed)) {
							$badge = '<span class="badge text-bg-success">ว่าง (คืนก่อนกำหนด)</span>';
							$border_c = '#198754';
						} elseif (!empty($ended)) {
							$badge = '<span class="badge text-bg-success">ว่าง</span>';
							$border_c = '#198754';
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
							<?php elseif (!empty($freed)): ?>
								<div class="small text-success mt-1">
									รถกลับมาก่อนกำหนด พร้อมให้คนอื่นขอใช้ได้
									<?php $fn = trim((string)($freed[0]['return_early_note'] ?? '')); if ($fn !== ''): ?>
										<div class="text-muted"><?= htmlspecialchars($fn, ENT_QUOTES, 'UTF-8'); ?></div>
									<?php endif; ?>
								</div>
							<?php elseif (!empty($ended)): ?>
								<div class="small text-success mt-1">
									เสร็จสิ้นภารกิจตามกำหนดเวลาแล้ว
									<?php $et = trim((string)($ended[0]['time2'] ?? '')); if ($et !== ''): ?>
										<div class="text-muted">สิ้นสุดเวลา <?= htmlspecialchars($et, ENT_QUOTES, 'UTF-8'); ?> น.</div>
									<?php endif; ?>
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
						<th style="width:145px;">พนักงานขับรถ</th>
						<th style="width:145px;">ผู้ขอใช้รถ</th>
						<th class="text-center" style="width:110px;">สถานะ</th>
						<th class="text-center" style="width:190px;">จัดการ</th>
					</tr>
				</thead>
				<tbody>
					<?php if (empty($today_bookings)): ?>
						<tr><td colspan="7" class="text-center text-muted py-3">ไม่มีรายการขอใช้รถยนต์สำหรับวันนี้</td></tr>
					<?php else: ?>
						<?php foreach ($today_bookings as $b):
							$bid = intval($b['id'] ?? 0);
							$btopic = trim((string)($b['topic'] ?? ''));
							$st = trim((string)($b['comment1'] ?? ''));
							$is_approved = ($st === 'อนุญาต');
							$is_early = (intval($b['return_early'] ?? 0) === 1);
							$is_ended = !empty($b['_is_ended']);
							$swap_cnt = intval($b['swap_count'] ?? 0);
							$orig_tb = trim((string)($b['orig_tabain'] ?? ''));
							$orig_drv = trim((string)($b['orig_driver'] ?? ''));
							$cur_tb = trim((string)($b['tabain'] ?? ''));
							$cur_drv = trim((string)($b['driver'] ?? ''));
							$st_badge = $is_early
								? 'text-bg-info text-dark'
								: ($is_ended ? 'text-bg-secondary' : ($is_approved ? 'text-bg-success' : 'text-bg-warning text-dark'));
							$t1_disp = trim((string)($b['time1'] ?? ''));
							$t2_disp = trim((string)($b['time2'] ?? ''));
							$swap_payload = json_encode(array(
								'id' => $bid,
								'topic' => $btopic !== '' ? $btopic : ('รายการ #' . $bid),
								'tabain' => $cur_tb,
								'driver' => $cur_drv,
								'orig_tabain' => $orig_tb,
								'orig_driver' => $orig_drv,
								'swap_count' => $swap_cnt,
							), JSON_UNESCAPED_UNICODE);
						?>
						<tr>
							<td>
								<a href="popup2.php?name=car&amp;file=readcar&amp;id=<?= $bid; ?>" target="_blank" class="text-decoration-none fw-semibold text-dark">
									<?= htmlspecialchars($btopic !== '' ? $btopic : '(ไม่ระบุเรื่อง)', ENT_QUOTES, 'UTF-8'); ?>
								</a>
								<?php if ($swap_cnt > 0): ?>
									<span class="badge text-bg-warning text-dark ms-1">⇄ สลับ<?= $swap_cnt > 1 ? ' ×' . $swap_cnt : ''; ?></span>
								<?php endif; ?>
								<?php if (trim((string)($b['na'] ?? '')) !== ''): ?>
									<div class="text-muted">ณ <?= htmlspecialchars(trim((string)$b['na']), ENT_QUOTES, 'UTF-8'); ?></div>
								<?php endif; ?>
								<?php if ($is_early && trim((string)($b['return_early_note'] ?? '')) !== ''): ?>
									<div class="text-success" style="font-size:0.78rem;">หมายเหตุรถว่าง: <?= htmlspecialchars(trim((string)$b['return_early_note']), ENT_QUOTES, 'UTF-8'); ?></div>
								<?php endif; ?>
							</td>
							<td class="text-center text-nowrap">
								<?= htmlspecialchars($fmt_th_date($b['date1'] ?? '') . ' - ' . $fmt_th_date($b['date2'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
								<?php if ($t1_disp !== '' || $t2_disp !== ''): ?>
									<div class="text-muted" style="font-size:0.78rem;"><?= htmlspecialchars($t1_disp . ' - ' . $t2_disp . ' น.', ENT_QUOTES, 'UTF-8'); ?></div>
								<?php endif; ?>
							</td>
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
							<td><?= htmlspecialchars(trim((string)($b['name'] ?? '-')) ?: '-', ENT_QUOTES, 'UTF-8'); ?></td>
							<td class="text-center">
								<span class="badge <?= $st_badge; ?>"><?= $is_early ? 'คืนรถแล้ว/ว่าง' : ($is_ended ? 'ครบกำหนดเวลา' : htmlspecialchars($fmt_car_status($st), ENT_QUOTES, 'UTF-8')); ?></span>
							</td>
							<td class="text-center">
								<div class="d-flex flex-wrap justify-content-center gap-1">
								<?php if ($is_approved): ?>
									<button type="button"
											class="btn btn-outline-primary btn-sm py-0 px-2 fw-semibold"
											onclick='moOpenCarSwapModal(<?= htmlspecialchars($swap_payload, ENT_QUOTES, "UTF-8"); ?>)'>
										⇄ สลับ
									</button>
									<button type="button"
											class="btn btn-outline-danger btn-sm py-0 px-2"
											onclick="moOpenCarCancelModal(<?= $bid; ?>, <?= htmlspecialchars(json_encode($btopic !== '' ? $btopic : 'รายการ #' . $bid, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>)">
										ยกเลิก
									</button>
								<?php endif; ?>
								<?php if ($is_early): ?>
									<form method="post" action="?name=car&amp;file=officer_home" class="d-inline">
										<input type="hidden" name="mo_token" value="<?= htmlspecialchars($mo_token, ENT_QUOTES, 'UTF-8'); ?>">
										<input type="hidden" name="act" value="undo_return_early">
										<input type="hidden" name="car_id" value="<?= $bid; ?>">
										<button type="submit" class="btn btn-outline-secondary btn-sm py-0 px-2" onclick="return confirm('ต้องการคืนสถานะเป็นกำลังใช้งานอยู่?');">ยกเลิกว่าง</button>
									</form>
								<?php else: ?>
									<button type="button"
											class="btn btn-outline-success btn-sm py-0 px-2 fw-semibold"
											onclick="moOpenFreeCarModal(<?= $bid; ?>, <?= htmlspecialchars(json_encode($cur_tb !== '' ? $cur_tb : $btopic, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>)">
										คืนรถ
									</button>
								<?php endif; ?>
								</div>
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
								<?php elseif ($st === 'ไม่อนุญาต' || $st === 'ยกเลิก' || $st === 'ยกเลิกการอนุญาต'): ?>
									<span class="badge text-bg-danger"><?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8'); ?></span>
								<?php elseif ($st === '11' || $st === '12' || $st === 'ส่งคืน'): ?>
									<span class="badge text-bg-secondary"><?= htmlspecialchars($fmt_car_status($st), ENT_QUOTES, 'UTF-8'); ?></span>
								<?php else: ?>
									<span class="badge text-bg-warning text-dark"><?= htmlspecialchars($fmt_car_status($st), ENT_QUOTES, 'UTF-8'); ?></span>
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

<!-- Modal จัดการรถว่าง / คืนรถก่อนกำหนด -->
<div class="modal fade" id="moFreeCarModal" tabindex="-1" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered">
		<div class="modal-content border-0 shadow" style="border-radius:14px;">
			<form method="post" action="?name=car&amp;file=officer_home">
				<input type="hidden" name="mo_token" value="<?= htmlspecialchars($mo_token, ENT_QUOTES, 'UTF-8'); ?>">
				<input type="hidden" name="act" value="mark_return_early">
				<input type="hidden" name="car_id" id="mo-free-car-id" value="">
				<div class="modal-header border-bottom">
					<h6 class="modal-title fw-bold text-success mb-0">จัดการรถว่าง / คืนรถก่อนกำหนด</h6>
					<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
				</div>
				<div class="modal-body">
					<div class="small text-muted mb-2">รถ/รายการ: <strong class="text-dark" id="mo-free-car-label">-</strong></div>
					<label for="mo-free-car-note" class="form-label small fw-semibold">หมายเหตุ (ไม่บังคับ)</label>
					<input type="text" id="mo-free-car-note" name="return_early_note" class="form-control" placeholder="เช่น กลับถึงสำนักงานเวลา 13.00 น. พร้อมให้คนอื่นใช้ต่อ">
					<div class="form-text">เมื่อบันทึกแล้ว รถคันนี้จะเปลี่ยนสถานะเป็น "ว่าง (คืนก่อนกำหนด)" เพื่อให้บุคลากรอื่นขอใช้ต่อได้</div>
				</div>
				<div class="modal-footer border-top">
					<button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">ปิด</button>
					<button type="submit" class="btn btn-success btn-sm fw-semibold">ยืนยันว่ารถว่างแล้ว</button>
				</div>
			</form>
		</div>
	</div>
</div>

<script>
function moOpenFreeCarModal(id, label) {
	document.getElementById('mo-free-car-id').value = id;
	document.getElementById('mo-free-car-label').textContent = label;
	document.getElementById('mo-free-car-note').value = '';
	var el = document.getElementById('moFreeCarModal');
	if (window.bootstrap && bootstrap.Modal) {
		bootstrap.Modal.getOrCreateInstance(el).show();
	}
}
</script>
<?php
mo_car_render_swap_modal('?name=car&file=officer_home', $mo_token, $__swap_opts['cars'], $__swap_opts['drivers']);
mo_car_render_cancel_modal('?name=car&file=officer_home', $mo_token);
?>
