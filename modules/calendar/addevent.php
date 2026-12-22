<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
require_once __DIR__ . '/_calendar_helpers.php';

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
mo_cal_ensure_schema();

$__u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
$res_u   = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$__u_esc}' LIMIT 1");
$cur_u   = $res_u ? $db->fetch($res_u) : null;
$uid     = intval($cur_u['id'] ?? 0);

$res_yr = $db->select_query("SELECT name FROM " . TB_YEARS_CAT . " ORDER BY id DESC LIMIT 1");
$yr_row = $res_yr ? $db->fetch($res_yr) : null;
$cur_yr = trim((string)($yr_row['name'] ?? MO_ACTIVE_YEAR));

$mo_err = '';
$mo_msg = '';
$mo_saved = false;

if (($_GET['op'] ?? '') === 'calendar_add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
	if (!CheckLevelUser($_SESSION['user_user'], 'calendar_add')) {
		mo_ui_alert('คุณไม่มีสิทธิ์จองห้องประชุม', 'danger', false);
		return;
	}
	$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);

	$room    = trim((string)($_POST['ROOM'] ?? ''));
	$ev_date = trim((string)($_POST['EventDate'] ?? ''));
	$t_in    = mo_cal_norm_dot($_POST['TIMEIN'] ?? '');
	$t_out   = mo_cal_norm_dot($_POST['times'] ?? '');
	$subject = trim((string)($_POST['subject'] ?? ''));
	$detail  = trim((string)($_POST['DETAIL'] ?? ''));
	$num_day = max(1, min(7, intval($_POST['num'] ?? 1)));

	$m_in  = mo_cal_to_mins($t_in);
	$m_out = mo_cal_to_mins($t_out);

	if ($room === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $ev_date) || $t_in === '' || $t_out === '' || $subject === '' || $detail === '') {
		$mo_err = 'กรุณากรอกข้อมูลให้ครบทุกช่อง (ห้องประชุม, วันที่, ช่วงเวลา, เรื่อง และจำนวนผู้เข้าประชุม)';
	} elseif ($m_in < 0 || $m_out < 0 || $m_out <= $m_in) {
		$mo_err = 'เวลาสิ้นสุดต้องมากกว่าเวลาเริ่มต้น (เช่น 08:30 ถึง 12:00)';
	} else {
		// ตรวจสอบการจองซ้อนทับ (ข้ามรายการที่ "ไม่อนุมัติ" แล้ว)
		$conflict = mo_cal_find_conflict($room, $ev_date, $num_day, $m_in, $m_out, 0);
		if ($conflict !== '') {
			$mo_err = 'ไม่สามารถจองได้ (เวลาซ้ำ): ' . $conflict;
		} else {
			for ($d = 0; $d < $num_day; $d++) {
				$d_str = date('Y-m-d', strtotime("+{$d} day", strtotime($ev_date)));
				$sub_d = ($num_day > 1) ? ($subject . ' (วันที่ ' . ($d + 1) . ')') : $subject;
				$db->add_db(TB_CALENDAR, array(
					'year'           => $cur_yr,
					'date_event'     => $d_str,
					'room'           => $room,
					'timein'         => $t_in,
					'timeout'        => $t_out,
					'subject'        => $sub_d,
					'detail'         => $detail,
					'person'         => (string)$uid,
					'post_date'      => (string)TIMESTAMP,
					'approve_status' => 'pending',
				));
			}
			$mo_saved = true;
			$mo_msg = "บันทึกการจองห้องประชุม \"{$room}\" วันที่ {$ev_date} เวลา {$t_in}–{$t_out} น." . ($num_day > 1 ? " ({$num_day} วันต่อเนื่อง)" : '') . ' เรียบร้อยแล้ว (สถานะ: รออนุมัติ)';
		}
	}
}

// โหลดรายชื่อห้องประชุม
$rooms = array();
$res_rm = $db->select_query("SELECT * FROM " . TB_MEETING . " ORDER BY id ASC");
if ($res_rm) {
	while ($rm = $db->fetch($res_rm)) {
		if (!empty($rm['name'])) $rooms[] = trim((string)$rm['name']);
	}
}

// โหลดรายการจองที่ยังใช้งานอยู่ (รออนุมัติ / อนุมัติแล้ว — ไม่รวม "ไม่อนุมัติ") สำหรับเช็คเวลาซ้ำแบบเรียลไทม์
$active_bookings = array();
$min_date_q = date('Y-m-d', strtotime('-7 day'));
$res_bk = $db->select_query("SELECT room, date_event, timein, timeout, subject, approve_status FROM " . TB_CALENDAR . " WHERE date_event >= '{$min_date_q}' AND (approve_status IS NULL OR approve_status NOT IN ('rejected','cancelled')) ORDER BY date_event ASC, timein ASC");
if ($res_bk) {
	while ($bk = $db->fetch($res_bk)) {
		$active_bookings[] = array(
			'room'    => trim((string)($bk['room'] ?? '')),
			'date'    => trim((string)($bk['date_event'] ?? '')),
			'timein'  => trim((string)($bk['timein'] ?? '')),
			'timeout' => trim((string)($bk['timeout'] ?? '')),
			'subject' => trim(strip_tags((string)($bk['subject'] ?? ''))),
			'status'  => strtolower(trim((string)($bk['approve_status'] ?? 'pending'))),
		);
	}
}

$def_date = $mo_saved ? date('Y-m-d') : trim((string)($_POST['EventDate'] ?? ($_GET['dates'] ?? date('Y-m-d'))));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $def_date)) $def_date = date('Y-m-d');
$def_room = $mo_saved ? '' : trim((string)($_POST['ROOM'] ?? ''));
if ($def_room === '' && !empty($rooms)) {
	$def_room = $rooms[0];
}
$def_in   = $mo_saved ? '08:30' : str_replace('.', ':', trim((string)($_POST['TIMEIN'] ?? '08:30')));
$def_out  = $mo_saved ? '12:00' : str_replace('.', ':', trim((string)($_POST['times'] ?? '12:00')));
$def_sub  = $mo_saved ? '' : trim((string)($_POST['subject'] ?? ''));
$def_det  = $mo_saved ? '' : trim((string)($_POST['DETAIL'] ?? ''));
$def_num  = $mo_saved ? 1 : max(1, min(7, intval($_POST['num'] ?? 1)));
?>
<div class="container py-3 px-2 px-sm-3" style="max-width:720px;">
	<div class="card shadow-sm border overflow-hidden">
		<div class="card-header bg-primary text-white py-2 px-3 d-flex align-items-center justify-content-between">
			<div class="fw-bold d-flex align-items-center gap-2">
				<?=mo_bi('calendar-event', 18);?>
				<span>จองห้องประชุม</span>
			</div>
			<span class="small opacity-75">ผู้จอง: <?=mo_e($cur_u['category_name'] ?? '-');?></span>
		</div>

		<div class="card-body p-3 p-sm-4">
			<?php if ($mo_saved && $mo_msg !== '') { ?>
				<div class="alert alert-success border-success border-opacity-25 text-center py-4">
					<div style="font-size:2.2rem;" class="mb-2">✅</div>
					<div class="fw-bold text-success mb-1"><?=mo_e($mo_msg);?></div>
					<div class="small text-muted mb-3">กำลังพากลับไปยังหน้าปฏิทินห้องประชุม...</div>
					<div class="d-flex flex-wrap justify-content-center gap-2">
						<a href="index.php?name=calendar" target="_top" class="btn btn-primary btn-sm px-3">📅 กลับหน้าปฏิทินห้องประชุม</a>
						<a href="?name=calendar&amp;file=addevent" class="btn btn-outline-success btn-sm px-3">+ จองห้องเพิ่มอีก</a>
					</div>
				</div>
				<script>
				setTimeout(function () {
					if (window.parent && window.parent !== window) {
						window.parent.location.reload();
					} else {
						window.location.href = 'index.php?name=calendar';
					}
				}, 1500);
				</script>
			<?php } ?>
			<?php if ($mo_err !== '') { ?>
				<div class="alert alert-danger small fw-semibold">⚠️ <?=mo_e($mo_err);?></div>
			<?php } ?>

			<?php if (!$mo_saved) { ?>
			<form name="myform" method="post" action="?name=calendar&amp;file=addevent&amp;op=calendar_add" id="mo-cal-form">
				<input type="hidden" name="YEAR" value="<?=mo_e($cur_yr);?>">
				<input type="hidden" name="PERSON" value="<?=$uid;?>">

				<div class="row g-3">
					<div class="col-12">
						<label for="cal-room" class="form-label small fw-semibold mb-1">ห้องประชุม <span class="text-danger">*</span></label>
						<select id="cal-room" name="ROOM" class="form-select" required>
							<option value="">-- เลือกห้องประชุม --</option>
							<?php foreach ($rooms as $rn) { ?>
								<option value="<?=mo_e($rn);?>"<?=$def_room === $rn ? ' selected' : '';?>><?=mo_e($rn);?></option>
							<?php } ?>
						</select>
					</div>

					<div class="col-7 col-sm-7">
						<label for="cal-date" class="form-label small fw-semibold mb-1">วันที่ประชุม <span class="text-danger">*</span></label>
						<input id="cal-date" type="date" name="EventDate" value="<?=mo_e($def_date);?>" class="form-control" required>
					</div>
					<div class="col-5 col-sm-5">
						<label for="cal-num" class="form-label small fw-semibold mb-1">จำนวนวัน (ต่อเนื่อง)</label>
						<select id="cal-num" name="num" class="form-select">
							<?php for ($d = 1; $d <= 7; $d++) { ?>
								<option value="<?=$d;?>"<?=$def_num === $d ? ' selected' : '';?>><?=$d;?> วัน</option>
							<?php } ?>
						</select>
					</div>

					<!-- แสดงรายการจองที่มีอยู่แล้ว + แจ้งเตือนเวลาซ้ำแบบเรียลไทม์ -->
					<div class="col-12" id="cal-existing-wrap" style="display:none;">
						<div id="cal-existing-box" class="border rounded-3 p-2 px-3 bg-light small"></div>
					</div>

					<!-- เลือกช่วงเวลาแบบใหม่ + ปุ่มลัด -->
					<div class="col-12">
						<label class="form-label small fw-semibold mb-1">ช่วงเวลา <span class="text-danger">*</span></label>
						<div class="d-flex flex-wrap gap-1 mb-2">
							<button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" onclick="moSetCalTime('08:30','12:00')">🌅 ครึ่งเช้า (08:30–12:00)</button>
							<button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" onclick="moSetCalTime('13:00','16:30')">☀️ ครึ่งบ่าย (13:00–16:30)</button>
							<button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" onclick="moSetCalTime('08:30','16:30')">📅 เต็มวัน (08:30–16:30)</button>
						</div>
						<div class="row g-2 align-items-center">
							<div class="col-5">
								<div class="input-group input-group-sm">
									<span class="input-group-text">เริ่ม</span>
									<input id="cal-tin" type="time" name="TIMEIN" value="<?=mo_e($def_in);?>" class="form-control fw-semibold" required>
								</div>
							</div>
							<div class="col-2 text-center small text-muted fw-semibold">ถึง</div>
							<div class="col-5">
								<div class="input-group input-group-sm">
									<span class="input-group-text">สิ้นสุด</span>
									<input id="cal-tout" type="time" name="times" value="<?=mo_e($def_out);?>" class="form-control fw-semibold" required>
								</div>
							</div>
						</div>
						<div id="cal-dur-hint" class="form-text text-primary fw-semibold mt-1"></div>
						<div id="cal-conflict-alert" class="alert alert-danger py-2 px-3 small fw-semibold mt-2 mb-0" style="display:none;"></div>
					</div>

					<div class="col-12">
						<label for="cal-subject" class="form-label small fw-semibold mb-1">เรื่อง / หัวข้อการประชุม <span class="text-danger">*</span></label>
						<textarea id="cal-subject" name="subject" rows="3" class="form-control" placeholder="ระบุชื่อการประชุมหรือกิจกรรม..." required><?=mo_e($def_sub);?></textarea>
					</div>

					<div class="col-12 col-sm-6">
						<label for="cal-detail" class="form-label small fw-semibold mb-1">จำนวนผู้เข้าประชุม (คน) <span class="text-danger">*</span></label>
						<div class="input-group">
							<input id="cal-detail" type="number" name="DETAIL" min="1" max="1000" value="<?=mo_e($def_det);?>" class="form-control" placeholder="เช่น 30" required>
							<span class="input-group-text">คน</span>
						</div>
					</div>

					<div class="col-12 pt-1 d-flex flex-wrap gap-2 justify-content-end">
						<button type="submit" id="cal-submit-btn" name="submit" class="btn btn-primary fw-semibold px-4">
							<?=mo_bi('calendar-check', 18);?> <span>บันทึกการจองห้องประชุม</span>
						</button>
					</div>
				</div>
			</form>
			<?php } ?>
		</div>
	</div>
</div>
<?php if (!$mo_saved) { ?>
<script>
var MO_CAL_BOOKINGS = <?= json_encode($active_bookings, JSON_UNESCAPED_UNICODE); ?>;
function moCalToMins(t) {
	if (!t) return -1;
	var p = String(t).replace(':', '.').split('.');
	if (p.length < 2) return -1;
	var h = parseInt(p[0], 10), m = parseInt(p[1], 10);
	if (isNaN(h) || isNaN(m)) return -1;
	return h * 60 + m;
}
function moCalAddDays(iso, d) {
	var p = String(iso || '').split('-');
	if (p.length !== 3) return '';
	var dt = new Date(parseInt(p[0], 10), parseInt(p[1], 10) - 1, parseInt(p[2], 10) + d);
	var mm = String(dt.getMonth() + 1).padStart(2, '0');
	var dd = String(dt.getDate()).padStart(2, '0');
	return dt.getFullYear() + '-' + mm + '-' + dd;
}
function moCalEsc(s) {
	var d = document.createElement('div');
	d.textContent = String(s || '');
	return d.innerHTML;
}
function moSetCalTime(tIn, tOut) {
	document.getElementById('cal-tin').value = tIn;
	document.getElementById('cal-tout').value = tOut;
	moUpdateCalDur();
}
function moCheckCalOverlap() {
	var room = (document.getElementById('cal-room').value || '').trim();
	var dt = (document.getElementById('cal-date').value || '').trim();
	var num = parseInt(document.getElementById('cal-num').value || '1', 10) || 1;
	var a = document.getElementById('cal-tin').value;
	var b = document.getElementById('cal-tout').value;
	var ma = moCalToMins(a), mb = moCalToMins(b);
	var wrap = document.getElementById('cal-existing-wrap');
	var box = document.getElementById('cal-existing-box');
	var alertEl = document.getElementById('cal-conflict-alert');
	var btn = document.getElementById('cal-submit-btn');

	var dates = [];
	for (var i = 0; i < num; i++) {
		var dStr = moCalAddDays(dt, i);
		if (dStr) dates.push(dStr);
	}

	var matched = [];
	var conflictMsg = '';
	if (room && dates.length > 0) {
		for (var j = 0; j < MO_CAL_BOOKINGS.length; j++) {
			var bk = MO_CAL_BOOKINGS[j];
			if (bk.room !== room) continue;
			if (dates.indexOf(bk.date) === -1) continue;
			matched.push(bk);
			var exIn = moCalToMins(bk.timein), exOut = moCalToMins(bk.timeout);
			if (!conflictMsg && ma >= 0 && mb > ma && exIn >= 0 && exOut > exIn && exIn < mb && exOut > ma) {
				var stTxt = (bk.status === 'approved') ? 'อนุมัติแล้ว' : 'รออนุมัติ';
				conflictMsg = '⚠️ เวลาทับซ้อน: วันที่ ' + bk.date + ' เวลา ' + bk.timein + '–' + bk.timeout + ' น. (' + stTxt + ': ' + bk.subject + ') กรุณาเลือกเวลาหรือห้องอื่น';
			}
		}
	}

	if (wrap && box) {
		if (matched.length > 0) {
			var html = '<div class="fw-semibold text-dark mb-1">📋 รายการจองที่มีอยู่แล้วในห้อง "' + moCalEsc(room) + '"</div><ul class="mb-0 ps-3">';
			for (var k = 0; k < matched.length; k++) {
				var it = matched[k];
				var badge = (it.status === 'approved')
					? '<span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 ms-1">อนุมัติแล้ว</span>'
					: '<span class="badge bg-warning bg-opacity-25 text-dark border border-warning ms-1">รออนุมัติ</span>';
				html += '<li><strong>' + moCalEsc(it.date) + '</strong> เวลา <strong>' + moCalEsc(it.timein) + '–' + moCalEsc(it.timeout) + ' น.</strong> · ' + moCalEsc(it.subject) + badge + '</li>';
			}
			html += '</ul>';
			box.innerHTML = html;
			wrap.style.display = '';
		} else {
			wrap.style.display = 'none';
		}
	}

	if (alertEl) {
		if (conflictMsg) {
			alertEl.textContent = conflictMsg;
			alertEl.style.display = '';
		} else {
			alertEl.style.display = 'none';
		}
	}
	if (btn) {
		btn.disabled = !!conflictMsg || (ma >= 0 && mb >= 0 && mb <= ma);
	}
	return conflictMsg;
}
function moUpdateCalDur() {
	var el = document.getElementById('cal-dur-hint');
	var a = document.getElementById('cal-tin').value;
	var b = document.getElementById('cal-tout').value;
	if (el && a && b) {
		var ma = moCalToMins(a), mb = moCalToMins(b);
		if (mb <= ma) {
			el.className = 'form-text text-danger fw-semibold mt-1';
			el.textContent = '⚠️ เวลาสิ้นสุดต้องมากกว่าเวลาเริ่มต้น';
		} else {
			var diff = mb - ma, h = Math.floor(diff / 60), m = diff % 60;
			el.className = 'form-text text-primary fw-semibold mt-1';
			el.textContent = 'ระยะเวลาการประชุม: ' + (h > 0 ? h + ' ชั่วโมง ' : '') + (m > 0 ? m + ' นาที' : '');
		}
	}
	moCheckCalOverlap();
}
['cal-room', 'cal-date', 'cal-num', 'cal-tin', 'cal-tout'].forEach(function(id) {
	var el = document.getElementById(id);
	if (el) {
		el.addEventListener('change', moUpdateCalDur);
		el.addEventListener('input', moUpdateCalDur);
	}
});
document.getElementById('mo-cal-form').addEventListener('submit', function(e){
	var a = document.getElementById('cal-tin').value, b = document.getElementById('cal-tout').value;
	if (a && b && b <= a) {
		e.preventDefault();
		alert('เวลาสิ้นสุดต้องมากกว่าเวลาเริ่มต้น');
		return;
	}
	var cMsg = moCheckCalOverlap();
	if (cMsg) {
		e.preventDefault();
		alert(cMsg);
	}
});
moUpdateCalDur();
</script>
<?php } ?>
