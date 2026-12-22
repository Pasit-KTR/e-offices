<?php
/**
 * Shared helper for post-approval vehicle/driver swap and cancellation with audit trail.
 * Uses additive-only schema changes so legacy myoffices remains 100% compatible.
 */

if (!defined('TB_CAR_SWAP_LOG')) {
	define('TB_CAR_SWAP_LOG', 'web_car_swap_log');
}

function mo_car_ensure_swap_schema($db) {
	static $done = false;
	if ($done) {
		return;
	}
	$done = true;

	$cols = array(
		'cancel_reason' => "VARCHAR(500) NOT NULL DEFAULT ''",
		'cancel_by'     => "VARCHAR(150) NOT NULL DEFAULT ''",
		'cancel_date'   => "DATETIME DEFAULT NULL",
		'orig_tabain'   => "VARCHAR(255) NOT NULL DEFAULT ''",
		'orig_driver'   => "VARCHAR(255) NOT NULL DEFAULT ''",
		'swap_count'    => "INT NOT NULL DEFAULT 0",
		'last_swap_by'  => "VARCHAR(150) NOT NULL DEFAULT ''",
		'last_swap_at'  => "DATETIME DEFAULT NULL",
	);
	foreach ($cols as $col => $def) {
		$chk = @mysql_query("SHOW COLUMNS FROM `" . TB_CAR . "` LIKE '{$col}'");
		if (!$chk || @mysql_num_rows($chk) === 0) {
			@$db->select_query("ALTER TABLE `" . TB_CAR . "` ADD COLUMN `{$col}` {$def}");
		}
	}

	$sql_tbl = "CREATE TABLE IF NOT EXISTS `" . TB_CAR_SWAP_LOG . "` (
		`id` INT NOT NULL AUTO_INCREMENT,
		`car_id` INT NOT NULL DEFAULT 0,
		`swap_type` VARCHAR(20) NOT NULL DEFAULT '',
		`old_tabain` VARCHAR(255) NOT NULL DEFAULT '',
		`new_tabain` VARCHAR(255) NOT NULL DEFAULT '',
		`old_driver` VARCHAR(255) NOT NULL DEFAULT '',
		`new_driver` VARCHAR(255) NOT NULL DEFAULT '',
		`reason` VARCHAR(500) NOT NULL DEFAULT '',
		`swapped_by_id` INT NOT NULL DEFAULT 0,
		`swapped_by_name` VARCHAR(150) NOT NULL DEFAULT '',
		`swapped_at` DATETIME DEFAULT NULL,
		PRIMARY KEY (`id`),
		KEY `idx_car_id` (`car_id`)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
	@$db->select_query($sql_tbl);
}

function mo_car_active_options($db) {
	$car_options = array();
	$chk_sort = @mysql_query("SHOW COLUMNS FROM `" . TB_TABAINCAR . "` LIKE 'sort'");
	$car_ord = ($chk_sort && @mysql_num_rows($chk_sort) > 0) ? "sort ASC, id ASC" : "id ASC";
	$res_cars = $db->select_query("SELECT id, name FROM `" . TB_TABAINCAR . "` WHERE status='1' ORDER BY {$car_ord}");
	while ($res_cars && ($c = $db->fetch($res_cars))) {
		$nm = trim((string)($c['name'] ?? ''));
		if ($nm !== '') {
			$car_options[] = $nm;
		}
	}

	$driver_options = array();
	$chk_drv = @mysql_query("SHOW COLUMNS FROM `" . TB_user . "` LIKE 'driver_mgr'");
	if ($chk_drv && @mysql_num_rows($chk_drv) > 0) {
		$chk_dsort = @mysql_query("SHOW COLUMNS FROM `" . TB_user . "` LIKE 'driver_sort'");
		$drv_ord = ($chk_dsort && @mysql_num_rows($chk_dsort) > 0)
			? "(CASE WHEN driver_sort > 0 THEN 0 ELSE 1 END) ASC, driver_sort ASC, id ASC"
			: "id ASC";
		$q_drv = $db->select_query("SELECT id, category_name FROM `" . TB_user . "` WHERE status='1' AND (driver_mgr='20' OR work='20') ORDER BY {$drv_ord}");
	} else {
		$q_drv = $db->select_query("SELECT id, category_name FROM `" . TB_user . "` WHERE status='1' AND work='20' ORDER BY id ASC");
	}
	while ($q_drv && ($d = $db->fetch($q_drv))) {
		$dn = trim((string)($d['category_name'] ?? ''));
		if ($dn !== '') {
			$driver_options[] = $dn;
		}
	}

	return array('cars' => $car_options, 'drivers' => $driver_options);
}

function mo_car_get_swap_logs($db, $car_id) {
	$car_id = intval($car_id);
	if ($car_id <= 0) {
		return array();
	}
	$logs = array();
	$res = @$db->select_query(
		"SELECT * FROM `" . TB_CAR_SWAP_LOG . "` WHERE car_id='{$car_id}' ORDER BY id ASC"
	);
	while ($res && ($row = $db->fetch($res))) {
		$logs[] = $row;
	}
	return $logs;
}

function mo_car_swap_lines($log_row) {
	$lines = array();
	$old_tabain = trim((string)($log_row['old_tabain'] ?? ''));
	$new_tabain = trim((string)($log_row['new_tabain'] ?? ''));
	$old_driver = trim((string)($log_row['old_driver'] ?? ''));
	$new_driver = trim((string)($log_row['new_driver'] ?? ''));

	if ($old_tabain !== $new_tabain) {
		$lines[] = 'สลับการใช้รถยนต์ส่วนกลาง หมายเลขทะเบียน '
			. ($old_tabain !== '' ? $old_tabain : 'ไม่ระบุ')
			. ' ไปเป็นรถยนต์ส่วนกลาง '
			. ($new_tabain !== '' ? $new_tabain : 'ไม่ระบุ');
	}
	if ($old_driver !== $new_driver) {
		$lines[] = 'สลับพนักงานขับรถ จาก '
			. ($old_driver !== '' ? $old_driver : 'ไม่ระบุ')
			. ' ไปเป็น '
			. ($new_driver !== '' ? $new_driver : 'ไม่ระบุ');
	}
	return $lines;
}

function mo_car_fmt_th_datetime($dt) {
	$dt = trim((string)$dt);
	if ($dt === '' || $dt === '0000-00-00 00:00:00') {
		return '';
	}
	$ts = strtotime($dt);
	if (!$ts) {
		return $dt;
	}
	$th_m_short = array(1=>'ม.ค.',2=>'ก.พ.',3=>'มี.ค.',4=>'เม.ย.',5=>'พ.ค.',6=>'มิ.ย.',7=>'ก.ค.',8=>'ส.ค.',9=>'ก.ย.',10=>'ต.ค.',11=>'พ.ย.',12=>'ธ.ค.');
	return intval(date('j', $ts)) . ' ' . $th_m_short[intval(date('n', $ts))] . ' ' . (intval(date('Y', $ts)) + 543) . ' เวลา ' . date('H:i', $ts) . ' น.';
}

function mo_car_handle_swap_post($db, $cur_uid, $actor_name) {
	$cid = intval($_POST['car_id'] ?? 0);
	$new_tabain_sel = trim((string)($_POST['new_tabain'] ?? ''));
	$new_driver_sel = trim((string)($_POST['new_driver_sel'] ?? ''));
	$new_driver = ($new_driver_sel === '__OTHER__')
		? trim((string)($_POST['new_driver_other'] ?? ''))
		: $new_driver_sel;
	$reason = trim((string)($_POST['swap_reason'] ?? ''));

	if ($cid <= 0) {
		return array('ok' => false, 'msg' => '', 'err' => 'ไม่พบรหัสรายการขอใช้รถยนต์');
	}
	if ($reason === '') {
		return array('ok' => false, 'msg' => '', 'err' => 'กรุณาระบุเหตุผลการสลับรถ/คนขับ');
	}

	$q_row = $db->select_query("SELECT * FROM `" . TB_CAR . "` WHERE id='{$cid}' LIMIT 1");
	$c_row = $q_row ? $db->fetch($q_row) : null;
	if (!$c_row) {
		return array('ok' => false, 'msg' => '', 'err' => 'ไม่พบรายการขอใช้รถยนต์ที่ต้องการสลับ');
	}
	if (trim((string)($c_row['comment1'] ?? '')) !== 'อนุญาต') {
		return array('ok' => false, 'msg' => '', 'err' => 'สามารถสลับรถ/คนขับได้เฉพาะรายการที่ได้รับอนุญาตแล้วเท่านั้น');
	}

	$old_tabain = trim((string)($c_row['tabain'] ?? ''));
	$old_driver = trim((string)($c_row['driver'] ?? ''));
	$new_tabain = ($new_tabain_sel === '__KEEP__') ? $old_tabain : $new_tabain_sel;
	if ($new_driver_sel === '__KEEP__') {
		$new_driver = $old_driver;
	}

	$car_changed = ($new_tabain !== $old_tabain);
	$drv_changed = ($new_driver !== $old_driver);
	if (!$car_changed && !$drv_changed) {
		return array('ok' => false, 'msg' => '', 'err' => 'กรุณาเปลี่ยนทะเบียนรถหรือพนักงานขับรถอย่างน้อย 1 รายการ');
	}

	$swap_type = ($car_changed && $drv_changed) ? 'both' : ($car_changed ? 'car' : 'driver');
	$now = date('Y-m-d H:i:s');
	$cur_swap_count = intval($c_row['swap_count'] ?? 0);
	$orig_tabain = trim((string)($c_row['orig_tabain'] ?? ''));
	$orig_driver = trim((string)($c_row['orig_driver'] ?? ''));
	if ($cur_swap_count === 0) {
		if ($orig_tabain === '') $orig_tabain = $old_tabain;
		if ($orig_driver === '') $orig_driver = $old_driver;
	}

	$ins_ok = $db->add_db(TB_CAR_SWAP_LOG, array(
		'car_id'          => $cid,
		'swap_type'       => $swap_type,
		'old_tabain'      => $old_tabain,
		'new_tabain'      => $new_tabain,
		'old_driver'      => $old_driver,
		'new_driver'      => $new_driver,
		'reason'          => $reason,
		'swapped_by_id'   => intval($cur_uid),
		'swapped_by_name' => $actor_name,
		'swapped_at'      => $now,
	));
	if (!$ins_ok) {
		return array('ok' => false, 'msg' => '', 'err' => 'ไม่สามารถบันทึกประวัติการสลับได้');
	}

	$upd_ok = $db->update_db(TB_CAR, array(
		'tabain'       => $new_tabain,
		'driver'       => $new_driver,
		'orig_tabain'  => $orig_tabain,
		'orig_driver'  => $orig_driver,
		'swap_count'   => $cur_swap_count + 1,
		'last_swap_by' => $actor_name,
		'last_swap_at' => $now,
	), "id='{$cid}'");
	if (!$upd_ok) {
		return array('ok' => false, 'msg' => '', 'err' => 'บันทึกประวัติแล้ว แต่ไม่สามารถปรับปรุงรายการหลักได้');
	}

	if (function_exists('mo_sec_audit_log')) {
		mo_sec_audit_log(
			'car_swap',
			$actor_name,
			"car_id={$cid} type={$swap_type} tabain:{$old_tabain}->{$new_tabain} driver:{$old_driver}->{$new_driver} reason={$reason}",
			'car_officer'
		);
	}

	$what = ($swap_type === 'both') ? 'สลับรถและพนักงานขับรถ' : (($swap_type === 'car') ? 'สลับรถยนต์' : 'สลับพนักงานขับรถ');
	return array('ok' => true, 'msg' => "บันทึกการ{$what}เรียบร้อยแล้ว (ข้อมูลเดิมและประวัติถูกแสดงไว้ในหมายเหตุของบันทึก)", 'err' => '');
}

function mo_car_handle_cancel_post($db, $actor_name) {
	$today = date('Y-m-d');
	$cid = intval($_POST['car_id'] ?? 0);
	$reason = trim((string)($_POST['cancel_reason'] ?? ''));
	if ($cid <= 0 || $reason === '') {
		return array('ok' => false, 'msg' => '', 'err' => 'กรุณาระบุเหตุผลการยกเลิกการอนุญาต');
	}

	$q_row = $db->select_query("SELECT id, topic, date1, date2, comment1 FROM `" . TB_CAR . "` WHERE id='{$cid}' LIMIT 1");
	$c_row = $q_row ? $db->fetch($q_row) : null;
	if (!$c_row) {
		return array('ok' => false, 'msg' => '', 'err' => 'ไม่พบรายการขอใช้รถยนต์ที่ต้องการยกเลิก');
	}
	$d_end = trim((string)($c_row['date2'] ?? ''));
	if ($d_end === '' || $d_end === '0000-00-00') {
		$d_end = trim((string)($c_row['date1'] ?? ''));
	}
	if ($d_end !== '' && $d_end < $today) {
		return array('ok' => false, 'msg' => '', 'err' => 'ไม่สามารถยกเลิกการอนุญาตรายการที่วันที่ผ่านมาแล้วได้');
	}
	if (trim((string)($c_row['comment1'] ?? '')) !== 'อนุญาต') {
		return array('ok' => false, 'msg' => '', 'err' => 'รายการนี้ไม่ได้อยู่ในสถานะอนุญาตแล้ว');
	}

	$ok = $db->update_db(TB_CAR, array(
		'comment1'      => 'ยกเลิกการอนุญาต',
		'cancel_reason' => $reason,
		'cancel_by'     => $actor_name,
		'cancel_date'   => date('Y-m-d H:i:s'),
	), "id='{$cid}'");
	if (!$ok) {
		return array('ok' => false, 'msg' => '', 'err' => 'ไม่สามารถบันทึกการยกเลิกการอนุญาตได้');
	}

	if (function_exists('mo_sec_audit_log')) {
		mo_sec_audit_log('car_cancel_approval', $actor_name, 'ยกเลิกการอนุญาต car_id=' . $cid . ' reason=' . $reason, 'car_officer');
	}
	return array('ok' => true, 'msg' => 'ยกเลิกการอนุญาตใช้รถยนต์เรียบร้อยแล้ว (เหตุผลจะไปแสดงใต้ความเห็นผู้บังคับบัญชาในบันทึก)', 'err' => '');
}

function mo_car_render_swap_modal($action_url, $mo_token, $car_options, $driver_options) {
	$h = function($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };
	?>
	<div class="modal fade" id="moCarSwapModal" tabindex="-1" aria-hidden="true">
		<div class="modal-dialog modal-dialog-centered">
			<div class="modal-content border-0 shadow" style="border-radius:14px;">
				<form method="post" action="<?= $h($action_url); ?>">
					<input type="hidden" name="mo_token" value="<?= $h($mo_token); ?>">
					<input type="hidden" name="act" value="swap_car">
					<input type="hidden" name="car_id" id="mo-swap-car-id" value="">
					<div class="modal-header border-bottom">
						<h6 class="modal-title fw-bold text-primary mb-0">⇄ สลับรถ / สลับพนักงานขับรถ</h6>
						<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
					</div>
					<div class="modal-body">
						<div class="small mb-2">เรื่อง: <strong class="text-dark" id="mo-swap-topic">-</strong></div>
						<div class="rounded border bg-light p-2 mb-3 small">
							<div>รถปัจจุบัน: <strong class="text-primary" id="mo-swap-cur-tabain">-</strong></div>
							<div>คนขับปัจจุบัน: <strong class="text-dark" id="mo-swap-cur-driver">-</strong></div>
							<div id="mo-swap-orig-wrap" class="text-muted mt-1" style="display:none;">
								ค่าเดิมที่อนุมัติ: <span id="mo-swap-orig-tabain">-</span> · คนขับ: <span id="mo-swap-orig-driver">-</span>
							</div>
						</div>

						<div class="mb-3">
							<label for="mo-swap-new-tabain" class="form-label small fw-semibold mb-1">เปลี่ยนทะเบียนรถยนต์เป็น</label>
							<select name="new_tabain" id="mo-swap-new-tabain" class="form-select form-select-sm">
								<option value="__KEEP__">-- คงรถคันเดิม --</option>
								<?php foreach ($car_options as $cn): ?>
									<option value="<?= $h($cn); ?>"><?= $h($cn); ?></option>
								<?php endforeach; ?>
							</select>
						</div>

						<div class="mb-3">
							<label for="mo-swap-new-driver" class="form-label small fw-semibold mb-1">เปลี่ยนพนักงานขับรถเป็น</label>
							<select name="new_driver_sel" id="mo-swap-new-driver" class="form-select form-select-sm" onchange="moSwapToggleOtherDriver()">
								<option value="__KEEP__">-- คงคนขับคนเดิม --</option>
								<?php foreach ($driver_options as $dn): ?>
									<option value="<?= $h($dn); ?>"><?= $h($dn); ?></option>
								<?php endforeach; ?>
								<option value="__OTHER__">อื่น ๆ (ระบุชื่อเอง)</option>
							</select>
							<div id="mo-swap-other-driver-wrap" class="mt-2" style="display:none;">
								<input type="text" name="new_driver_other" id="mo-swap-other-driver" class="form-control form-control-sm" placeholder="ระบุชื่อ-สกุลพนักงานขับรถใหม่">
							</div>
						</div>

						<div class="mb-2">
							<label for="mo-swap-reason" class="form-label small fw-semibold mb-1">เหตุผลการสลับ <span class="text-danger">*</span></label>
							<textarea name="swap_reason" id="mo-swap-reason" class="form-control form-control-sm" rows="2" required placeholder="เช่น รถเข้าซ่อมด่วน / คนขับติดภารกิจฉุกเฉิน..."></textarea>
							<div class="form-text">ระบบจะเก็บข้อมูลเดิมและบันทึกประวัติการสลับเป็นข้อ ๆ ในส่วนหมายเหตุใต้ความเห็นเจ้าหน้าที่ควบคุมยานพาหนะ</div>
						</div>
					</div>
					<div class="modal-footer border-top">
						<button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">ปิด</button>
						<button type="submit" class="btn btn-primary btn-sm fw-semibold">ยืนยันการสลับ</button>
					</div>
				</form>
			</div>
		</div>
	</div>
	<script>
	function moSwapToggleOtherDriver() {
		var sel = document.getElementById('mo-swap-new-driver');
		var wrap = document.getElementById('mo-swap-other-driver-wrap');
		var inp = document.getElementById('mo-swap-other-driver');
		var show = sel && sel.value === '__OTHER__';
		if (wrap) wrap.style.display = show ? '' : 'none';
		if (inp) {
			inp.required = show;
			if (!show) inp.value = '';
		}
	}
	function moOpenCarSwapModal(data) {
		document.getElementById('mo-swap-car-id').value = data.id || '';
		document.getElementById('mo-swap-topic').textContent = data.topic || ('รายการ #' + (data.id || ''));
		document.getElementById('mo-swap-cur-tabain').textContent = data.tabain || '-';
		document.getElementById('mo-swap-cur-driver').textContent = data.driver || '-';
		var origWrap = document.getElementById('mo-swap-orig-wrap');
		if (data.swap_count && parseInt(data.swap_count, 10) > 0) {
			document.getElementById('mo-swap-orig-tabain').textContent = data.orig_tabain || '-';
			document.getElementById('mo-swap-orig-driver').textContent = data.orig_driver || '-';
			origWrap.style.display = '';
		} else {
			origWrap.style.display = 'none';
		}
		document.getElementById('mo-swap-new-tabain').value = '__KEEP__';
		document.getElementById('mo-swap-new-driver').value = '__KEEP__';
		document.getElementById('mo-swap-reason').value = '';
		moSwapToggleOtherDriver();
		var el = document.getElementById('moCarSwapModal');
		if (window.bootstrap && bootstrap.Modal) {
			bootstrap.Modal.getOrCreateInstance(el).show();
		}
	}
	</script>
	<?php
}

function mo_car_render_cancel_modal($action_url, $mo_token) {
	$h = function($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };
	?>
	<div class="modal fade" id="moCarCancelModal" tabindex="-1" aria-hidden="true">
		<div class="modal-dialog modal-dialog-centered">
			<div class="modal-content border-0 shadow" style="border-radius:14px;">
				<form method="post" action="<?= $h($action_url); ?>">
					<input type="hidden" name="mo_token" value="<?= $h($mo_token); ?>">
					<input type="hidden" name="act" value="cancel_approval">
					<input type="hidden" name="car_id" id="mo-cancel-car-id" value="">
					<div class="modal-header border-bottom">
						<h6 class="modal-title fw-bold text-danger mb-0">ยกเลิกการอนุญาตใช้รถยนต์</h6>
						<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
					</div>
					<div class="modal-body">
						<div class="small text-muted mb-2">เรื่อง: <strong class="text-dark" id="mo-cancel-car-topic">-</strong></div>
						<label for="mo-cancel-reason" class="form-label small fw-semibold">เหตุผลการยกเลิกการอนุญาต <span class="text-danger">*</span></label>
						<textarea id="mo-cancel-reason" name="cancel_reason" class="form-control" rows="3" required placeholder="ระบุเหตุผลที่ยกเลิกการอนุญาต เช่น ผอ.สำนักไปประชุมด่วน / ยกเลิกภารกิจ..."></textarea>
						<div class="form-text">ข้อความนี้จะนำไปแสดงบนบันทึก ใต้ความเห็นผู้บังคับบัญชา</div>
					</div>
					<div class="modal-footer border-top">
						<button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">ปิด</button>
						<button type="submit" class="btn btn-danger btn-sm fw-semibold">ยืนยันยกเลิกการอนุญาต</button>
					</div>
				</form>
			</div>
		</div>
	</div>
	<script>
	function moOpenCarCancelModal(id, topic) {
		document.getElementById('mo-cancel-car-id').value = id;
		document.getElementById('mo-cancel-car-topic').textContent = topic;
		document.getElementById('mo-cancel-reason').value = '';
		var el = document.getElementById('moCarCancelModal');
		if (window.bootstrap && bootstrap.Modal) {
			bootstrap.Modal.getOrCreateInstance(el).show();
		}
	}
	</script>
	<?php
}
