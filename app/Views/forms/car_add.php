<?php
use App\Core\Security;
$e = static fn($v) => Security::e($v);
$uid = (int)($user['id'] ?? 0);
$today = (!empty($prefDate) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$prefDate)) ? (string)$prefDate : date('Y-m-d');
$valKom   = (string)($_POST['KOM'] ?? $defaultKom);
$valDate  = (string)($_POST['DATE'] ?? $today);
$valDate1 = (string)($_POST['DATE1'] ?? $today);
$valDate2 = (string)($_POST['DATE2'] ?? $today);
$valPay   = (string)($_POST['PAY'] ?? 'ส่วนกลาง');
?>
<div class="container-md py-3 px-0" style="max-width:780px;">
	<?php if (!empty($proxy['active']) && function_exists('mo_proxy_render_banner')) mo_proxy_render_banner($proxy, 'จองรถยนต์'); ?>
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">
				🚗 บันทึกขอจองรถยนต์ส่วนกลาง<?= !empty($proxy['active']) ? ' (ในนามผู้บริหาร)' : '' ?>
				<span class="badge rounded-pill text-bg-light border text-secondary align-middle ms-1">ปี <?= $e($year) ?></span>
			</h4>
			<div class="text-muted small">ผู้ขอใช้รถ: <?= $e($user['category_name'] ?? '') ?><?= !empty($user['posit']) ? ' · ' . $e($user['posit']) : '' ?></div>
		</div>
		<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
	</div>

	<?php if (!empty($error)): ?>
		<div class="alert alert-danger py-2 px-3 small fw-semibold"><?= $e($error) ?></div>
	<?php endif; ?>

	<div class="card border-0 shadow-sm">
		<div class="card-body p-3 p-md-4">
			<form method="post" action="?name=car&amp;file=add&amp;op=car_add&amp;action=add<?= !empty($proxy['qs_amp']) ? $proxy['qs_amp'] : '' ?>" enctype="multipart/form-data" id="moCarForm">
				<?= Security::csrfField() ?>
				<?php if (!empty($proxy['active'])): ?><?= $proxy['hidden_fields'] ?? '<input type="hidden" name="for_director" value="1">' ?><?php endif; ?>

				<div class="row g-3 mb-3">
					<div class="col-12 col-md-7">
						<label class="form-label fw-semibold small" for="KOM">ส่วนราชการ / กลุ่มงาน <span class="text-danger">*</span></label>
						<?php if (!empty($proxy['active'])): ?>
							<input type="text" class="form-control bg-light fw-semibold" id="KOM" name="KOM" value="<?= $e($defaultKom) ?>" readonly required>
						<?php else: ?>
							<select class="form-select" id="KOM" name="KOM" required>
								<option value="">-- เลือกกลุ่มงาน --</option>
								<?php foreach ($workgroups as $wg):
									$wname = (string)($wg['category_name'] ?? '');
									$sel = ($valKom === $wname) ? ' selected' : '';
								?>
									<option value="<?= $e($wname) ?>"<?= $sel ?>><?= $e($wname) ?></option>
								<?php endforeach; ?>
							</select>
						<?php endif; ?>
					</div>
					<div class="col-12 col-md-5">
						<label class="form-label fw-semibold small" for="DATE">วันที่เขียนคำขอ <span class="text-danger">*</span></label>
						<input type="date" class="form-control" id="DATE" name="DATE" required value="<?= $e($valDate) ?>">
					</div>
				</div>

				<div class="mb-3">
					<label class="form-label fw-semibold small" for="TOPIC">ขออนุญาตใช้รถเพื่อ <span class="text-danger">*</span></label>
					<input type="text" class="form-control" id="TOPIC" name="TOPIC" required
						value="<?= $e($_POST['TOPIC'] ?? '') ?>" placeholder="ระบุภารกิจ / วัตถุประสงค์การใช้รถ">
				</div>

				<div class="row g-3 mb-3">
					<div class="col-12 col-md-8">
						<label class="form-label fw-semibold small" for="NA">ณ สถานที่ <span class="text-danger">*</span></label>
						<input type="text" class="form-control" id="NA" name="NA" required
							value="<?= $e($_POST['NA'] ?? '') ?>" placeholder="ระบุสถานที่ปลายทาง">
					</div>
					<div class="col-12 col-md-4">
						<label class="form-label fw-semibold small" for="NUM">จำนวนผู้โดยสาร (คน) <span class="text-danger">*</span></label>
						<input type="number" class="form-control" id="NUM" name="NUM" min="1" step="1" inputmode="numeric" required
							value="<?= $e($_POST['NUM'] ?? '1') ?>">
					</div>
				</div>

				<div class="mb-3">
					<div class="border rounded p-3 bg-light-subtle">
						<div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
							<label class="form-check-label fw-semibold small text-dark d-inline-flex align-items-center gap-2" style="cursor:pointer;">
								<input type="checkbox" id="mo-car-has-companion" class="form-check-input m-0" onchange="document.getElementById('mo-car-companions').classList.toggle('d-none', !this.checked);">
								<span>👥 ข้าพเจ้าพร้อมด้วย (เลือกบุคลากรผู้ร่วมเดินทาง)</span>
								<span id="mo-car-comp-count" class="badge rounded-pill text-bg-primary">0 คน</span>
							</label>
						</div>

						<div id="mo-car-companions" class="d-none mt-3">
							<input type="text" class="form-control form-control-sm mb-2" placeholder="🔍 พิมพ์ค้นหาชื่อบุคลากรหรือกลุ่มงาน..." oninput="moCarFilter(this.value)">
							<div class="border rounded p-2 bg-white mb-2" style="max-height:260px;overflow-y:auto;">
								<?php foreach ((array)($groups ?? []) as $g): ?>
									<div class="mo-car-grp mb-2 border rounded">
										<div class="d-flex align-items-center justify-content-between px-2 py-1 bg-light border-bottom">
											<span class="small fw-bold text-primary"><?= $e($g['name']) ?></span>
											<label class="small text-secondary mb-0" style="cursor:pointer;">
												<input type="checkbox" class="form-check-input me-1" onchange="moCarGrp(<?= (int)$g['id'] ?>, this.checked)">เลือกทั้งกลุ่ม
											</label>
										</div>
										<div class="p-2 row row-cols-1 row-cols-sm-2 g-1">
											<?php foreach ((array)($g['members'] ?? []) as $m): ?>
											<div class="col mo-car-item" data-search="<?= $e(mb_strtolower($m['name'] . ' ' . $g['name'], 'UTF-8')) ?>">
												<label class="d-flex align-items-center gap-2 small mb-0 p-1" style="cursor:pointer;">
													<input type="checkbox" name="PERSON_NAMES[]" value="<?= $e($m['name']) ?>" class="form-check-input m-0 mo-car-cb mo-car-g-<?= (int)$g['id'] ?>" onchange="moCarCount()">
													<span><?= $e($m['name']) ?></span>
												</label>
											</div>
											<?php endforeach; ?>
										</div>
									</div>
								<?php endforeach; ?>
							</div>
							<input type="text" class="form-control form-control-sm" name="PERSON_OTHER" value="<?= $e($_POST['PERSON_OTHER'] ?? '') ?>" placeholder="ผู้ร่วมเดินทางอื่น ๆ นอกเหนือจากรายชื่อด้านบน (ถ้ามี)">
						</div>
					</div>
				</div>

				<div class="row g-3 mb-3">
					<div class="col-12 col-md-7">
						<label class="form-label fw-semibold small" for="TABAIN">🚗 เลือกรถยนต์ส่วนกลาง (หมายเลขทะเบียน)</label>
						<select class="form-select" id="TABAIN" name="TABAIN">
							<option value="">-- เลือกหมายเลขทะเบียนรถ (ถ้าต้องการระบุ) --</option>
							<?php
							$valTabain = (string)($_POST['TABAIN'] ?? '');
							foreach ((array)($cars ?? []) as $carItem):
								$cname = (string)($carItem['name'] ?? '');
								if ($cname === '') continue;
							?>
								<option value="<?= $e($cname) ?>"<?= $valTabain === $cname ? ' selected' : '' ?>><?= $e($cname) ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="col-12 col-md-5">
						<label class="form-label fw-semibold small" for="DRIVER_SEL">🚘 พนักงานขับรถ (ถ้ามี)</label>
						<?php $valDriverSel = (string)($_POST['DRIVER_SEL'] ?? ''); ?>
						<select class="form-select" id="DRIVER_SEL" name="DRIVER_SEL" onchange="moCarToggleDriverOther()">
							<option value=""<?= $valDriverSel === '' ? ' selected' : '' ?>>ไม่ระบุชื่อคนขับ</option>
							<?php foreach ((array)($drivers ?? []) as $drv):
								$dname = trim((string)($drv['category_name'] ?? ''));
								if ($dname === '') continue;
							?>
								<option value="<?= $e($dname) ?>"<?= $valDriverSel === $dname ? ' selected' : '' ?>><?= $e($dname) ?></option>
							<?php endforeach; ?>
							<option value="__OTHER__"<?= $valDriverSel === '__OTHER__' ? ' selected' : '' ?>>อื่น ๆ (ระบุชื่อ)</option>
						</select>
						<div id="mo-car-driver-other-wrap" class="mt-2<?= $valDriverSel === '__OTHER__' ? '' : ' d-none' ?>">
							<input type="text" class="form-control form-control-sm" id="DRIVER_OTHER" name="DRIVER_OTHER"
								value="<?= $e($_POST['DRIVER_OTHER'] ?? '') ?>" placeholder="ระบุชื่อพนักงานขับรถ...">
						</div>
					</div>
				</div>

				<div class="border rounded-3 bg-light-subtle p-3 mb-3">
					<div class="fw-semibold small text-dark mb-2">🗓️ วันและเวลาเดินทาง</div>
					<div class="row g-2 mb-2">
						<div class="col-7 col-sm-6">
							<label class="form-label small text-secondary mb-1" for="DATE1">ตั้งแต่วันที่ <span class="text-danger">*</span></label>
							<input type="date" class="form-control" id="DATE1" name="DATE1" required value="<?= $e($valDate1) ?>">
						</div>
						<div class="col-5 col-sm-6">
							<label class="form-label small text-secondary mb-1" for="TIME1">เวลาไป <span class="text-danger">*</span></label>
							<input type="time" class="form-control" id="TIME1" name="TIME1" required value="<?= $e($_POST['TIME1'] ?? '08:30') ?>">
						</div>
					</div>
					<div class="row g-2">
						<div class="col-7 col-sm-4">
							<label class="form-label small text-secondary mb-1" for="DATE2">ถึงวันที่ <span class="text-danger">*</span></label>
							<input type="date" class="form-control" id="DATE2" name="DATE2" required value="<?= $e($valDate2) ?>">
						</div>
						<div class="col-5 col-sm-4">
							<label class="form-label small text-secondary mb-1" for="TIME2">เวลากลับ <span class="text-danger">*</span></label>
							<input type="time" class="form-control" id="TIME2" name="TIME2" required value="<?= $e($_POST['TIME2'] ?? '16:30') ?>">
						</div>
						<div class="col-12 col-sm-4">
							<label class="form-label small text-secondary mb-1" for="SUMDAY">รวมจำนวน (วัน) <span class="text-danger">*</span></label>
							<input type="number" class="form-control" id="SUMDAY" name="SUMDAY" min="0.5" step="0.5" inputmode="decimal" required
								value="<?= $e($_POST['SUMDAY'] ?? '1') ?>">
						</div>
					</div>
					<div id="mo-car-conflict-alert" class="alert alert-danger py-2 px-3 small fw-semibold mt-2 mb-0 d-none"></div>
				</div>

				<div class="mb-3">
					<label class="form-label fw-semibold small d-block">⛽ ใช้น้ำมันเชื้อเพลิงจาก</label>
					<div class="d-flex flex-wrap gap-2">
						<?php foreach (['ส่วนกลาง', 'โครงการ', 'ผู้ใช้'] as $idx => $pOpt): ?>
							<div class="form-check form-check-inline border rounded-pill px-3 py-1 bg-light-subtle m-0">
								<input class="form-check-input" type="radio" name="PAY" id="pay_<?= $idx ?>" value="<?= $e($pOpt) ?>"<?= $valPay === $pOpt ? ' checked' : '' ?>>
								<label class="form-check-label small fw-semibold" for="pay_<?= $idx ?>"><?= $e($pOpt) ?></label>
							</div>
						<?php endforeach; ?>
					</div>
				</div>

				<div class="mb-4">
					<label class="form-label fw-semibold small" for="files1">📎 แนบเอกสารประกอบ (ถ้ามี)</label>
					<input type="file" class="form-control" id="files1" name="files1" accept=".pdf,.doc,.docx,.xls,.xlsx,.zip,.rar,.jpg,.jpeg,.png">
					<div class="form-text">รองรับ PDF, Word, Excel, ZIP, รูปภาพ</div>
				</div>

				<?php if (!empty($proxy['active'])): ?>
					<div class="alert alert-info py-2 px-3 small mb-3">
						🚗 เมื่อกดบันทึกคำขอ ระบบจะส่งถึง <strong>เจ้าหน้าที่รับจองรถยนต์ทุกคน</strong> โดยอัตโนมัติ (ไม่ต้องเลือกเสนอ)
					</div>
				<?php endif; ?>

				<div class="d-grid gap-2">
					<button type="submit" class="btn btn-primary btn-lg fw-semibold" id="moCarSubmit">บันทึกคำขอจองรถยนต์</button>
					<a href="?name=car&amp;op=car_read&amp;category=<?= $uid ?>" class="btn btn-outline-secondary">ดูรายการขอใช้รถยนต์</a>
				</div>
			</form>
		</div>
	</div>
</div>

<script>
function moCarCount() {
	var n = document.querySelectorAll('.mo-car-cb:checked').length;
	var el = document.getElementById('mo-car-comp-count');
	if (el) el.textContent = n + ' คน';
}
function moCarGrp(gid, checked) {
	document.querySelectorAll('.mo-car-g-' + gid).forEach(function(cb) { cb.checked = checked; });
	moCarCount();
}
function moCarFilter(q) {
	q = (q || '').trim().toLowerCase();
	document.querySelectorAll('.mo-car-grp').forEach(function(grp) {
		var shown = 0;
		grp.querySelectorAll('.mo-car-item').forEach(function(item) {
			var ok = !q || (item.getAttribute('data-search') || '').indexOf(q) !== -1;
			item.style.display = ok ? '' : 'none';
			if (ok) shown++;
		});
		grp.style.display = shown > 0 ? '' : 'none';
	});
}
var MO_CAR_ACTIVE = <?= json_encode($activeBookings ?? [], JSON_UNESCAPED_UNICODE); ?>;
function moCarToTs(d, t, isEnd) {
	if (!d || !/^\d{4}-\d{2}-\d{2}$/.test(d)) return 0;
	var ts = String(t || '').replace('.', ':').trim();
	var m = ts.match(/^(\d{1,2}):(\d{2})/);
	var hh = m ? String(Math.min(23, Math.max(0, parseInt(m[1], 10)))).padStart(2, '0') : (isEnd ? '23' : '00');
	var mm = m ? String(Math.min(59, Math.max(0, parseInt(m[2], 10)))).padStart(2, '0') : (isEnd ? '59' : '00');
	return new Date(d + 'T' + hh + ':' + mm + ':00').getTime();
}
function moCarCheckConflict() {
	var tabain = (document.getElementById('TABAIN') ? document.getElementById('TABAIN').value : '').trim();
	var drvSel = document.getElementById('DRIVER_SEL') ? document.getElementById('DRIVER_SEL').value : '';
	var driver = (drvSel === '__OTHER__')
		? ((document.getElementById('DRIVER_OTHER') ? document.getElementById('DRIVER_OTHER').value : '').trim())
		: drvSel.trim();
	var d1 = document.getElementById('DATE1') ? document.getElementById('DATE1').value : '';
	var t1 = document.getElementById('TIME1') ? document.getElementById('TIME1').value : '';
	var d2 = document.getElementById('DATE2') ? document.getElementById('DATE2').value : '';
	var t2 = document.getElementById('TIME2') ? document.getElementById('TIME2').value : '';
	var alertEl = document.getElementById('mo-car-conflict-alert');
	var btn = document.getElementById('moCarSubmit');

	var msg = '';
	var sTs = moCarToTs(d1, t1, false);
	var eTs = moCarToTs(d2, t2, true);
	if (sTs > 0 && eTs > 0 && eTs <= sTs) {
		msg = '⚠️ วันและเวลากลับต้องมากกว่าวันและเวลาไป';
	} else if ((tabain || driver) && sTs > 0 && eTs > sTs) {
		var carHit = null, drvHit = null;
		for (var i = 0; i < MO_CAR_ACTIVE.length; i++) {
			var b = MO_CAR_ACTIVE[i];
			var bS = moCarToTs(b.date1, b.time1, false);
			var bE = moCarToTs(b.date2, b.time2, true);
			if (bS <= 0 || bE <= bS) continue;
			if (!(bS < eTs && bE > sTs)) continue;
			var bTab = String(b.tabain || '').trim();
			var bDrv = String(b.driver || '').trim();
			if (!carHit && tabain && bTab && bTab === tabain) carHit = b;
			if (!drvHit && driver && bDrv && bDrv === driver) drvHit = b;
			if (carHit && drvHit) break;
		}
		if (carHit && drvHit) {
			msg = '⚠️ ทั้งรถยนต์ (ทะเบียน ' + tabain + ') และพนักงานขับรถ (' + driver + ') ไม่ว่างในช่วงวันและเวลานี้ (' + carHit.date1 + ' ' + carHit.time1 + ' น. – ' + carHit.date2 + ' ' + carHit.time2 + ' น.)';
		} else if (carHit) {
			msg = '⚠️ รถยนต์หมายเลขทะเบียน "' + tabain + '" ไม่ว่างในช่วงวันและเวลานี้ (' + carHit.date1 + ' ' + carHit.time1 + ' น. – ' + carHit.date2 + ' ' + carHit.time2 + ' น.)';
		} else if (drvHit) {
			msg = '⚠️ พนักงานขับรถ "' + driver + '" ไม่ว่างในช่วงวันและเวลานี้ (' + drvHit.date1 + ' ' + drvHit.time1 + ' น. – ' + drvHit.date2 + ' ' + drvHit.time2 + ' น.)';
		}
	}
	if (alertEl) {
		if (msg) {
			alertEl.textContent = msg;
			alertEl.classList.remove('d-none');
		} else {
			alertEl.classList.add('d-none');
		}
	}
	if (btn) btn.disabled = !!msg;
	return msg;
}
function moCarToggleDriverOther() {
	var sel = document.getElementById('DRIVER_SEL');
	var wrap = document.getElementById('mo-car-driver-other-wrap');
	var inp = document.getElementById('DRIVER_OTHER');
	if (!sel || !wrap) return;
	var isOther = (sel.value === '__OTHER__');
	wrap.classList.toggle('d-none', !isOther);
	if (isOther && inp) inp.focus();
	moCarCheckConflict();
}
(function(){
	var d1 = document.getElementById('DATE1');
	var d2 = document.getElementById('DATE2');
	var sum = document.getElementById('SUMDAY');
	function calcDays(){
		if (!d1 || !d2 || !sum || !d1.value || !d2.value) return;
		var t1 = new Date(d1.value + 'T00:00:00');
		var t2 = new Date(d2.value + 'T00:00:00');
		if (t2 < t1) {
			d2.value = d1.value;
			t2 = t1;
		}
		var diff = Math.round((t2 - t1) / 86400000) + 1;
		if (diff > 0) sum.value = diff;
		moCarCheckConflict();
	}
	if (d1) { d1.addEventListener('change', calcDays); d1.addEventListener('input', calcDays); }
	if (d2) { d2.addEventListener('change', calcDays); d2.addEventListener('input', calcDays); }
	['TABAIN', 'DRIVER_SEL', 'DRIVER_OTHER', 'TIME1', 'TIME2'].forEach(function(id){
		var el = document.getElementById(id);
		if (el) {
			el.addEventListener('change', moCarCheckConflict);
			el.addEventListener('input', moCarCheckConflict);
		}
	});

	var form = document.getElementById('moCarForm');
	var btn  = document.getElementById('moCarSubmit');
	if (form && btn) {
		form.addEventListener('submit', function(e){
			var cMsg = moCarCheckConflict();
			if (cMsg) {
				e.preventDefault();
				alert(cMsg);
				return;
			}
			btn.disabled = true;
			btn.textContent = 'กำลังบันทึก...';
		});
	}
	moCarCheckConflict();
})();
</script>
