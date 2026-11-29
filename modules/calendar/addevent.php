<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$__u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
$res_u   = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$__u_esc}' LIMIT 1");
$cur_u   = $res_u ? $db->fetch($res_u) : null;
$uid     = intval($cur_u['id'] ?? 0);

$res_yr = $db->select_query("SELECT name FROM " . TB_YEARS_CAT . " ORDER BY id DESC LIMIT 1");
$yr_row = $res_yr ? $db->fetch($res_yr) : null;
$cur_yr = trim((string)($yr_row['name'] ?? MO_ACTIVE_YEAR));

// แปลงสตริงเวลา ("08:30" หรือ "08.30") เป็นนาทีเพื่อเทียบช่วงเวลาทับซ้อนได้แม่นยำ
function mo_cal_to_mins($t) {
	$s = str_replace(':', '.', trim((string)$t));
	if (preg_match('/^(\d{1,2})\.(\d{2})/', $s, $m)) {
		return intval($m[1]) * 60 + intval($m[2]);
	}
	return -1;
}
function mo_cal_norm_dot($t) {
	$s = str_replace(':', '.', trim((string)$t));
	if (preg_match('/^(\d{1,2})\.(\d{2})/', $s, $m)) {
		return sprintf('%02d.%02d', intval($m[1]), intval($m[2]));
	}
	return '';
}

$mo_err = '';
$mo_msg = '';

if (($_GET['op'] ?? '') === 'calendar_add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
	if (!CheckLevelUser($_SESSION['user_user'], 'calendar_add')) {
		mo_ui_alert('คุณไม่มีสิทธิ์จองห้องประชุม', 'danger', false);
		return;
	}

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
		// ตรวจสอบการจองซ้อนทับ (Time-Range Overlap) ทุกวันที่ต้องการจอง
		$room_esc = mysql_real_escape_string($room);
		$conflict = '';
		for ($d = 0; $d < $num_day; $d++) {
			$chk_date = date('Y-m-d', strtotime("+{$d} day", strtotime($ev_date)));
			$d_esc = mysql_real_escape_string($chk_date);
			$res_chk = $db->select_query("SELECT timein, timeout, subject FROM " . TB_CALENDAR . " WHERE room='{$room_esc}' AND date_event='{$d_esc}'");
			if ($res_chk) {
				while ($ex = $db->fetch($res_chk)) {
					$ex_in  = mo_cal_to_mins($ex['timein'] ?? '');
					$ex_out = mo_cal_to_mins($ex['timeout'] ?? '');
					if ($ex_in >= 0 && $ex_out > $ex_in && $ex_in < $m_out && $ex_out > $m_in) {
						$conflict = "วันที่ {$chk_date} เวลา {$ex['timein']}–{$ex['timeout']} น. มีผู้จองห้อง \"{$room}\" ไว้แล้ว (" . strip_tags((string)$ex['subject']) . ')';
						break 2;
					}
				}
			}
		}

		if ($conflict !== '') {
			$mo_err = 'ไม่สามารถจองได้: ' . $conflict;
		} else {
			for ($d = 0; $d < $num_day; $d++) {
				$d_str = date('Y-m-d', strtotime("+{$d} day", strtotime($ev_date)));
				$sub_d = ($num_day > 1) ? ($subject . ' (วันที่ ' . ($d + 1) . ')') : $subject;
				$db->add_db(TB_CALENDAR, array(
					'year'       => $cur_yr,
					'date_event' => $d_str,
					'room'       => $room,
					'timein'     => $t_in,
					'timeout'    => $t_out,
					'subject'    => $sub_d,
					'detail'     => $detail,
					'person'     => (string)$uid,
					'post_date'  => (string)TIMESTAMP,
				));
			}
			$mo_msg = "บันทึกการจองห้องประชุม \"{$room}\" วันที่ {$ev_date} เวลา {$t_in}–{$t_out} น." . ($num_day > 1 ? " ({$num_day} วันต่อเนื่อง)" : '') . ' เรียบร้อยแล้ว';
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

$def_date = trim((string)($_POST['EventDate'] ?? ($_GET['dates'] ?? date('Y-m-d'))));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $def_date)) $def_date = date('Y-m-d');
$def_room = trim((string)($_POST['ROOM'] ?? ''));
$def_in   = str_replace('.', ':', trim((string)($_POST['TIMEIN'] ?? '08:30')));
$def_out  = str_replace('.', ':', trim((string)($_POST['times'] ?? '12:00')));
$def_sub  = trim((string)($_POST['subject'] ?? ''));
$def_det  = trim((string)($_POST['DETAIL'] ?? ''));
$def_num  = max(1, min(7, intval($_POST['num'] ?? 1)));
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
			<?php if ($mo_msg !== '') { ?>
				<div class="alert alert-success small fw-semibold d-flex flex-wrap align-items-center justify-content-between gap-2">
					<span>✅ <?=mo_e($mo_msg);?></span>
					<div class="d-flex gap-1">
						<a href="?name=calendar&amp;file=addevent" class="btn btn-success btn-sm">จองเพิ่มอีก</a>
						<button type="button" onclick="if(window.parent && window.parent!==window){window.parent.location.reload();}else{window.close();}" class="btn btn-outline-success btn-sm">ปิดและรีเฟรชปฏิทิน</button>
					</div>
				</div>
			<?php } ?>
			<?php if ($mo_err !== '') { ?>
				<div class="alert alert-danger small fw-semibold">⚠️ <?=mo_e($mo_err);?></div>
			<?php } ?>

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
						<button type="submit" name="submit" class="btn btn-primary fw-semibold px-4">
							<?=mo_bi('calendar-check', 18);?> <span>บันทึกการจองห้องประชุม</span>
						</button>
					</div>
				</div>
			</form>
		</div>
	</div>
</div>
<script>
function moSetCalTime(tIn, tOut) {
	document.getElementById('cal-tin').value = tIn;
	document.getElementById('cal-tout').value = tOut;
	moUpdateCalDur();
}
function moUpdateCalDur() {
	var el = document.getElementById('cal-dur-hint');
	var a = document.getElementById('cal-tin').value;
	var b = document.getElementById('cal-tout').value;
	if (!el || !a || !b) return;
	var pa = a.split(':'), pb = b.split(':');
	var ma = parseInt(pa[0], 10) * 60 + parseInt(pa[1], 10);
	var mb = parseInt(pb[0], 10) * 60 + parseInt(pb[1], 10);
	if (mb <= ma) {
		el.className = 'form-text text-danger fw-semibold mt-1';
		el.textContent = '⚠️ เวลาสิ้นสุดต้องมากกว่าเวลาเริ่มต้น';
	} else {
		var diff = mb - ma, h = Math.floor(diff / 60), m = diff % 60;
		el.className = 'form-text text-primary fw-semibold mt-1';
		el.textContent = 'ระยะเวลาการประชุม: ' + (h > 0 ? h + ' ชั่วโมง ' : '') + (m > 0 ? m + ' นาที' : '');
	}
}
document.getElementById('cal-tin').addEventListener('change', moUpdateCalDur);
document.getElementById('cal-tout').addEventListener('change', moUpdateCalDur);
document.getElementById('mo-cal-form').addEventListener('submit', function(e){
	var a = document.getElementById('cal-tin').value, b = document.getElementById('cal-tout').value;
	if (a && b && b <= a) {
		e.preventDefault();
		alert('เวลาสิ้นสุดต้องมากกว่าเวลาเริ่มต้น');
	}
});
moUpdateCalDur();
</script>
