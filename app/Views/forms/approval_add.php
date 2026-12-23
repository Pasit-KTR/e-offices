<?php
use App\Core\Security;
$today = date('Y-m-d');
$defDate = Security::safeDate($_POST['DATE'] ?? ($_GET['dates'] ?? $today), $today);
$defDate1 = Security::safeDate($_POST['DATE1'] ?? ($_GET['dates'] ?? $today), $today);
$selPahana = (string)($_POST['PAHANA'] ?? '');
$selMoney  = (string)($_POST['MONEY'] ?? 'ไม่ขอเบิก');
$selPraman = (string)($_POST['PRAMAN'] ?? '');
?>
<div class="container-md px-0" style="max-width:820px;">
	<?php if (!empty($proxy['active']) && function_exists('mo_proxy_render_banner')) mo_proxy_render_banner($proxy, 'ไปราชการ'); ?>
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">✈️ บันทึกการขออนุญาตไปราชการ<?= !empty($proxy['active']) ? ' (ในนามผู้บริหาร)' : '' ?></h4>
			<div class="text-muted small">ผู้ขออนุญาต: <?= Security::e($user['category_name'] ?? '') ?> · ปี พ.ศ. <?= Security::e($year) ?></div>
		</div>
		<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
	</div>

	<?php if ($error !== ''): ?>
		<div class="alert alert-danger py-2 px-3 small fw-semibold"><?= Security::e($error) ?></div>
	<?php endif; ?>

	<div class="card border-0 shadow-sm">
		<div class="card-body p-3 p-md-4">
			<form id="mo-app-form" method="post" action="?name=approval&amp;file=add&amp;op=approval_add&amp;action=add<?= !empty($proxy['qs_amp']) ? $proxy['qs_amp'] : '' ?>" enctype="multipart/form-data" class="row g-3">
				<?= Security::csrfField() ?>
				<?php if (!empty($proxy['active'])): ?><?= $proxy['hidden_fields'] ?? '<input type="hidden" name="for_director" value="1">' ?><?php endif; ?>

				<!-- ผู้ร่วมเดินทาง -->
				<div class="col-12">
					<div class="border rounded p-3 bg-light-subtle">
						<div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
							<label class="form-check-label fw-semibold small text-dark d-inline-flex align-items-center gap-2" style="cursor:pointer;">
								<input type="checkbox" id="mo-app-has-companion" class="form-check-input m-0" onchange="document.getElementById('mo-app-companions').classList.toggle('d-none', !this.checked);">
								<span>👥 ข้าพเจ้าพร้อมด้วย (เลือกบุคลากรที่ไปราชการด้วย)</span>
								<span id="mo-app-comp-count" class="badge rounded-pill text-bg-primary">0 คน</span>
							</label>
						</div>

						<div id="mo-app-companions" class="d-none mt-3">
							<input type="text" class="form-control form-control-sm mb-2" placeholder="🔍 พิมพ์ค้นหาชื่อบุคลากรหรือกลุ่มงาน..." oninput="moAppFilter(this.value)">
							<div class="border rounded p-2 bg-white" style="max-height:280px;overflow-y:auto;">
								<?php foreach ($groups as $g): ?>
									<div class="mo-app-grp mb-2 border rounded">
										<div class="d-flex align-items-center justify-content-between px-2 py-1 bg-light border-bottom">
											<span class="small fw-bold text-primary"><?= Security::e($g['name']) ?></span>
											<label class="small text-secondary mb-0" style="cursor:pointer;">
												<input type="checkbox" class="form-check-input me-1" onchange="moAppGrp(<?= (int)$g['id'] ?>, this.checked)">เลือกทั้งกลุ่ม
											</label>
										</div>
										<div class="p-2 row row-cols-1 row-cols-sm-2 g-1">
											<?php foreach ($g['members'] as $m): ?>
											<div class="col mo-app-item" data-search="<?= Security::e(mb_strtolower($m['name'] . ' ' . $g['name'], 'UTF-8')) ?>">
												<label class="d-flex align-items-center gap-2 small mb-0 p-1" style="cursor:pointer;">
													<input type="checkbox" name="PERSON[]" value="<?= (int)$m['id'] ?>" class="form-check-input m-0 mo-app-cb mo-app-g-<?= (int)$g['id'] ?>" onchange="moAppCount()">
													<span><?= Security::e($m['name']) ?></span>
												</label>
											</div>
											<?php endforeach; ?>
										</div>
									</div>
								<?php endforeach; ?>
							</div>
						</div>
					</div>
				</div>

				<!-- รายละเอียดการไปราชการ -->
				<div class="col-12">
					<label for="mo-app-rachakan" class="form-label fw-semibold small mb-1">ขออนุญาตไปราชการเพื่อ <span class="text-danger">*</span></label>
					<input type="text" id="mo-app-rachakan" name="RACHAKAN" class="form-control" placeholder="เช่น เข้าร่วมประชุมชี้แจง / ตรวจเยี่ยมสถานศึกษา..." value="<?= Security::e($_POST['RACHAKAN'] ?? '') ?>" required>
				</div>

				<div class="col-12">
					<label for="mo-app-na" class="form-label fw-semibold small mb-1">ณ (สถานที่) <span class="text-danger">*</span></label>
					<input type="text" id="mo-app-na" name="NA" class="form-control" placeholder="ระบุสถานที่ไปราชการ..." value="<?= Security::e($_POST['NA'] ?? '') ?>" required>
				</div>

				<div class="col-12 col-sm-4">
					<label for="mo-app-d1" class="form-label fw-semibold small mb-1">ตั้งแต่วันที่ <span class="text-danger">*</span></label>
					<input type="date" id="mo-app-d1" name="DATE" class="form-control" value="<?= Security::e($defDate) ?>" onchange="moAppCalcDays()" required>
				</div>

				<div class="col-12 col-sm-4">
					<label for="mo-app-d2" class="form-label fw-semibold small mb-1">ถึงวันที่ <span class="text-danger">*</span></label>
					<input type="date" id="mo-app-d2" name="DATE1" class="form-control" value="<?= Security::e($defDate1) ?>" onchange="moAppCalcDays()" required>
				</div>

				<div class="col-12 col-sm-4">
					<label for="mo-app-days" class="form-label fw-semibold small mb-1">มีกำหนด (วัน) <span class="text-danger">*</span></label>
					<div class="input-group">
						<input type="number" step="0.5" id="mo-app-days" name="DAY3" class="form-control" value="<?= Security::e($_POST['DAY3'] ?? '1') ?>" required>
						<span class="input-group-text">วัน</span>
					</div>
				</div>

				<!-- ยานพาหนะ -->
				<div class="col-12">
					<label class="form-label fw-semibold small mb-2">ยานพาหนะในการเดินทาง <span class="text-danger">*</span></label>
					<div class="row row-cols-1 row-cols-sm-2 g-2 mb-2">
						<?php
						$vehicles = [
							'รถยนต์ส่วนกลาง หมายเลขทะเบียน'  => 'รถยนต์ส่วนกลาง',
							'รถยนต์ส่วนบุคคล หมายเลขทะเบียน' => 'รถยนต์ส่วนบุคคล',
							'เครื่องบิน'                     => 'เครื่องบิน',
							'เรือ'                           => 'เรือ',
							'รถไฟ'                           => 'รถไฟ',
							'รถยนต์โดยสารประจำทาง'           => 'รถยนต์โดยสารประจำทาง',
							'__OTHER__'                      => 'พาหนะอื่น ๆ (ระบุเพิ่มเติม)',
						];
						$aoVal = (string)($_POST['AO'] ?? '');
						$showAoBox = ($selPahana === '__OTHER__' || ($selPahana === '' && trim($aoVal) !== ''));
						foreach ($vehicles as $val => $lbl):
							$isVehChk = ($selPahana === $val) || ($val === '__OTHER__' && $showAoBox);
						?>
						<div class="col">
							<label class="d-flex align-items-center gap-2 border rounded p-2 bg-white small mb-0" style="cursor:pointer;">
								<input type="radio" name="PAHANA" value="<?= Security::e($val) ?>" class="form-check-input m-0 mo-app-pahana-radio"<?= $isVehChk ? ' checked' : '' ?> onchange="moAppToggleVehicle()">
								<span><?= Security::e($lbl) ?></span>
							</label>
						</div>
						<?php endforeach; ?>
					</div>

					<!-- ส่วนจองรถยนต์ส่วนกลาง (แสดงเฉพาะเมื่อเลือก รถยนต์ส่วนกลาง) -->
					<?php
					$valCarTabain = (string)($_POST['CAR_TABAIN'] ?? '');
					$valDriverSel = (string)($_POST['DRIVER_SEL'] ?? '');
					$valCarPay    = (string)($_POST['CAR_PAY'] ?? 'ส่วนกลาง');
					$showPoolBox  = ($selPahana === 'รถยนต์ส่วนกลาง หมายเลขทะเบียน');
					$showPrivBox  = ($selPahana === 'รถยนต์ส่วนบุคคล หมายเลขทะเบียน');
					?>
					<div id="mo-app-pool-car-box" class="border border-primary border-opacity-25 rounded-3 bg-primary-subtle bg-opacity-10 p-3 mb-2<?= $showPoolBox ? '' : ' d-none' ?>">
						<div class="fw-semibold small text-primary mb-2">🚗 จองรถยนต์ส่วนกลางไปในตัว (ระบบจะตรวจสอบคิวว่างและบันทึกการจองรถให้อัตโนมัติ)</div>
						<div class="row g-2 mb-2">
							<div class="col-12 col-md-7">
								<label class="form-label fw-semibold small mb-1" for="mo-app-car-tabain">🚗 เลือกรถยนต์ส่วนกลาง (หมายเลขทะเบียน) <span class="text-danger">*</span></label>
								<select class="form-select form-select-sm" id="mo-app-car-tabain" name="CAR_TABAIN" onchange="moAppCheckCarConflict()">
									<option value="">-- เลือกหมายเลขทะเบียนรถ --</option>
									<?php foreach ((array)($cars ?? []) as $carItem):
										$cname = (string)($carItem['name'] ?? '');
										if ($cname === '') continue;
										$cnameDisp = function_exists('thainumDigit') ? thainumDigit($cname) : $cname;
									?>
										<option value="<?= Security::e($cname) ?>"<?= $valCarTabain === $cname ? ' selected' : '' ?>><?= Security::e($cnameDisp) ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="col-12 col-md-5">
								<label class="form-label fw-semibold small mb-1" for="mo-app-driver-sel">🚘 พนักงานขับรถ (ถ้ามี)</label>
								<select class="form-select form-select-sm" id="mo-app-driver-sel" name="DRIVER_SEL" onchange="moAppToggleDriverOther()">
									<option value=""<?= $valDriverSel === '' ? ' selected' : '' ?>>ไม่ระบุชื่อคนขับ</option>
									<?php foreach ((array)($drivers ?? []) as $drv):
										$dname = trim((string)($drv['category_name'] ?? ''));
										if ($dname === '') continue;
									?>
										<option value="<?= Security::e($dname) ?>"<?= $valDriverSel === $dname ? ' selected' : '' ?>><?= Security::e($dname) ?></option>
									<?php endforeach; ?>
									<option value="__OTHER__"<?= $valDriverSel === '__OTHER__' ? ' selected' : '' ?>>อื่น ๆ (ระบุชื่อ)</option>
								</select>
								<div id="mo-app-driver-other-wrap" class="mt-2<?= $valDriverSel === '__OTHER__' ? '' : ' d-none' ?>">
									<input type="text" class="form-control form-control-sm" id="mo-app-driver-other" name="DRIVER_OTHER"
										value="<?= Security::e($_POST['DRIVER_OTHER'] ?? '') ?>" placeholder="ระบุชื่อพนักงานขับรถ..." oninput="moAppCheckCarConflict()">
								</div>
							</div>
						</div>
						<div class="row g-2 mb-2">
							<div class="col-6 col-sm-4">
								<label class="form-label small text-secondary mb-1" for="mo-app-car-t1">เวลาไป <span class="text-danger">*</span></label>
								<input type="time" class="form-control form-control-sm" id="mo-app-car-t1" name="CAR_TIME1" value="<?= Security::e($_POST['CAR_TIME1'] ?? '08:30') ?>" onchange="moAppCheckCarConflict()" oninput="moAppCheckCarConflict()">
							</div>
							<div class="col-6 col-sm-4">
								<label class="form-label small text-secondary mb-1" for="mo-app-car-t2">เวลากลับ <span class="text-danger">*</span></label>
								<input type="time" class="form-control form-control-sm" id="mo-app-car-t2" name="CAR_TIME2" value="<?= Security::e($_POST['CAR_TIME2'] ?? '16:30') ?>" onchange="moAppCheckCarConflict()" oninput="moAppCheckCarConflict()">
							</div>
							<div class="col-12 col-sm-4">
								<label class="form-label small text-secondary mb-1 d-block">⛽ น้ำมันเชื้อเพลิงจาก</label>
								<select class="form-select form-select-sm" name="CAR_PAY">
									<?php foreach (['ส่วนกลาง', 'โครงการ', 'ผู้ใช้'] as $pOpt): ?>
										<option value="<?= Security::e($pOpt) ?>"<?= $valCarPay === $pOpt ? ' selected' : '' ?>><?= Security::e($pOpt) ?></option>
									<?php endforeach; ?>
								</select>
							</div>
						</div>
						<div id="mo-app-car-conflict-alert" class="alert alert-danger py-2 px-3 small fw-semibold mt-2 mb-0 d-none"></div>
					</div>

					<!-- ส่วนหมายเลขทะเบียนรถส่วนตัว (แสดงเฉพาะเมื่อเลือก รถยนต์ส่วนบุคคล) -->
					<?php
					$tabainRaw  = (string)($_POST['TABAIN'] ?? '');
					$tabainDisp = function_exists('thainumDigit') ? thainumDigit($tabainRaw) : $tabainRaw;
					?>
					<div class="row g-2">
						<div class="col-12 col-sm-5<?= $showPrivBox ? '' : ' d-none' ?>" id="mo-app-private-tabain-wrap">
							<label for="mo-app-tabain" class="form-label small text-muted mb-1">หมายเลขทะเบียนรถ</label>
							<input type="text" id="mo-app-tabain" name="TABAIN" class="form-control form-control-sm" placeholder="เช่น กข ๑๒๓๔ กาญจนบุรี" value="<?= Security::e($tabainDisp) ?>" oninput="moAppUpdateTabainPreview()" onblur="moAppFormatTabainThai(this)">
							<div id="mo-app-tabain-preview" class="form-text text-primary small mt-1 d-none"></div>
						</div>
						<div class="col-12 col-sm-7<?= $showAoBox ? '' : ' d-none' ?>" id="mo-app-ao-wrap">
							<label for="mo-app-ao" class="form-label small text-muted mb-1">ระบุพาหนะอื่น ๆ <span class="text-danger">*</span></label>
							<input type="text" id="mo-app-ao" name="AO" class="form-control form-control-sm" placeholder="ระบุพาหนะที่ใช้เดินทาง..." value="<?= Security::e($aoVal) ?>">
						</div>
					</div>
				</div>

				<!-- ความประสงค์ค่าใช้จ่าย -->
				<div class="col-12">
					<label class="form-label fw-semibold small mb-2">ความประสงค์ในการเบิกค่าใช้จ่าย <span class="text-danger">*</span></label>
					<div class="row g-2 mb-2">
						<div class="col-12 col-sm-6">
							<label class="d-flex align-items-center gap-2 border rounded p-2 bg-white small mb-0" style="cursor:pointer;">
								<input type="radio" name="MONEY" value="ไม่ขอเบิก" class="form-check-input m-0"<?= $selMoney !== 'ขอเบิก' ? ' checked' : '' ?> onchange="moAppToggleBudget()">
								<span class="fw-semibold">ไม่ขอเบิก ค่าใช้จ่ายในการเดินทาง</span>
							</label>
						</div>
						<div class="col-12 col-sm-6">
							<label class="d-flex align-items-center gap-2 border rounded p-2 bg-white small mb-0" style="cursor:pointer;">
								<input type="radio" name="MONEY" value="ขอเบิก" class="form-check-input m-0"<?= $selMoney === 'ขอเบิก' ? ' checked' : '' ?> onchange="moAppToggleBudget()">
								<span class="fw-semibold">ขอเบิก ค่าใช้จ่ายในการเดินทาง</span>
							</label>
						</div>
					</div>

					<div id="mo-app-budget-box" class="border rounded p-3 bg-light-subtle<?= $selMoney === 'ขอเบิก' ? '' : ' d-none' ?>">
						<div class="small fw-semibold text-secondary mb-2">แหล่งงบประมาณที่ขอเบิก:</div>
						<div class="row row-cols-1 row-cols-sm-2 row-cols-md-4 g-2">
							<?php
							$budgets = [
								'จากงบประมาณสำนักงาน' => 'งบประมาณสำนักงาน',
								'จากงบประมาณโครงการ'  => 'งบประมาณโครงการ',
								'จากหน่วยงานผู้จัด'    => 'หน่วยงานผู้จัด',
								'__OTHER__'            => 'อื่น ๆ',
							];
							$ao2Val = (string)($_POST['AO2'] ?? '');
							$showAo2 = ($selPraman === '__OTHER__' || ($selPraman === '' && trim($ao2Val) !== ''));
							foreach ($budgets as $bval => $blbl):
								$isChk = ($selPraman === $bval) || ($bval === '__OTHER__' && $showAo2);
							?>
							<div class="col">
								<label class="d-flex align-items-center gap-2 small mb-0" style="cursor:pointer;">
									<input type="radio" name="PRAMAN" value="<?= Security::e($bval) ?>" class="form-check-input m-0"<?= $isChk ? ' checked' : '' ?> onchange="moAppToggleBudgetOther()">
									<span><?= Security::e($blbl) ?></span>
								</label>
							</div>
							<?php endforeach; ?>
						</div>
						<div id="mo-app-ao2-wrap" class="mt-2<?= $showAo2 ? '' : ' d-none' ?>">
							<input type="text" id="mo-app-ao2" name="AO2" class="form-control form-control-sm" placeholder="ระบุแหล่งงบประมาณอื่น ๆ..." value="<?= Security::e($ao2Val) ?>">
						</div>
					</div>

					<div id="mo-app-travel-extra-box" class="border rounded p-3 bg-light-subtle mt-2<?= $selMoney === 'ขอเบิก' ? '' : ' d-none' ?>">
						<div class="small fw-semibold text-secondary mb-2">กรณี ขอเบิกค่าชดเชยพาหนะส่วนตัว:</div>
						<div class="row g-2">
							<div class="col-12 col-sm-7">
								<label for="mo-app-depart-from" class="form-label fw-semibold small mb-1">โดยออกเดินทางจาก</label>
								<input type="text" id="mo-app-depart-from" name="DEPART_FROM" class="form-control form-control-sm" placeholder="เช่น สำนักงาน / บ้านพัก / โรงเรียน..." value="<?= Security::e($_POST['DEPART_FROM'] ?? '') ?>">
							</div>
							<div class="col-12 col-sm-5">
								<label for="mo-app-distance-km" class="form-label fw-semibold small mb-1">เป็นระยะทางไปกลับ รวม</label>
								<div class="input-group input-group-sm">
									<input type="number" step="0.1" min="0" id="mo-app-distance-km" name="DISTANCE_KM" class="form-control" placeholder="0" value="<?= Security::e($_POST['DISTANCE_KM'] ?? '') ?>">
									<span class="input-group-text">กิโลเมตร</span>
								</div>
							</div>
						</div>
					</div>
				</div>

				<!-- ไฟล์แนบ -->
				<div class="col-12">
					<div class="fw-semibold small text-secondary mb-2">📎 แนบเอกสารประกอบ (ถ้ามี · PDF, Word, Excel, ZIP, รูปภาพ)</div>
					<div class="row g-2">
						<div class="col-12 col-sm-6">
							<label for="mo-app-f1" class="form-label small text-muted mb-1">ไฟล์แนบ 1</label>
							<input type="file" id="mo-app-f1" name="files1" class="form-control form-control-sm">
						</div>
						<div class="col-12 col-sm-6">
							<label for="mo-app-f2" class="form-label small text-muted mb-1">ไฟล์แนบ 2</label>
							<input type="file" id="mo-app-f2" name="files2" class="form-control form-control-sm">
						</div>
					</div>
				</div>

				<div class="col-12 pt-2 d-grid d-sm-flex justify-content-sm-end gap-2">
					<button type="reset" class="btn btn-outline-secondary">ล้างข้อมูล</button>
					<button type="submit" id="mo-app-submit" class="btn btn-primary fw-semibold px-4">บันทึกเอกสารขอไปราชการ</button>
				</div>
			</form>
		</div>
	</div>
</div>
<script>
var MO_APP_CAR_ACTIVE = <?= json_encode($activeBookings ?? [], JSON_UNESCAPED_UNICODE); ?>;
function moAppCarToTs(d, t, isEnd) {
	if (!d || !/^\d{4}-\d{2}-\d{2}$/.test(d)) return 0;
	var ts = String(t || '').replace('.', ':').trim();
	var m = ts.match(/^(\d{1,2}):(\d{2})/);
	var hh = m ? String(Math.min(23, Math.max(0, parseInt(m[1], 10)))).padStart(2, '0') : (isEnd ? '23' : '00');
	var mm = m ? String(Math.min(59, Math.max(0, parseInt(m[2], 10)))).padStart(2, '0') : (isEnd ? '59' : '00');
	return new Date(d + 'T' + hh + ':' + mm + ':00').getTime();
}
function moAppSelectedPahana() {
	var r = document.querySelector('input[name="PAHANA"]:checked');
	return r ? r.value : '';
}
function moAppToThaiDigits(s) {
	var map = {'0':'๐','1':'๑','2':'๒','3':'๓','4':'๔','5':'๕','6':'๖','7':'๗','8':'๘','9':'๙'};
	return String(s == null ? '' : s).replace(/[0-9]/g, function(d) { return map[d] || d; });
}
function moAppUpdateTabainPreview() {
	var inp = document.getElementById('mo-app-tabain');
	var note = document.getElementById('mo-app-tabain-preview');
	if (!inp || !note) return;
	var raw = String(inp.value || '');
	var thai = moAppToThaiDigits(raw).trim();
	if (/[0-9]/.test(raw) && thai !== '') {
		note.textContent = 'แสดงเป็นเลขไทย: ' + thai;
		note.classList.remove('d-none');
	} else {
		note.textContent = '';
		note.classList.add('d-none');
	}
}
function moAppFormatTabainThai(inp) {
	if (!inp) return;
	var conv = moAppToThaiDigits(inp.value || '');
	if (conv !== inp.value) {
		inp.value = conv;
	}
	moAppUpdateTabainPreview();
}
function moAppToggleVehicle() {
	var val = moAppSelectedPahana();
	var isPool = (val === 'รถยนต์ส่วนกลาง หมายเลขทะเบียน');
	var isPriv = (val === 'รถยนต์ส่วนบุคคล หมายเลขทะเบียน');
	var isOther = (val === '__OTHER__');
	var poolBox = document.getElementById('mo-app-pool-car-box');
	var privWrap = document.getElementById('mo-app-private-tabain-wrap');
	var aoWrap = document.getElementById('mo-app-ao-wrap');
	var aoInp = document.getElementById('mo-app-ao');
	var carSel = document.getElementById('mo-app-car-tabain');
	if (poolBox) poolBox.classList.toggle('d-none', !isPool);
	if (privWrap) privWrap.classList.toggle('d-none', !isPriv);
	if (aoWrap) aoWrap.classList.toggle('d-none', !isOther);
	if (carSel) carSel.required = isPool;
	if (isOther && aoInp) aoInp.focus();
	moAppCheckCarConflict();
}
function moAppToggleDriverOther() {
	var sel = document.getElementById('mo-app-driver-sel');
	var wrap = document.getElementById('mo-app-driver-other-wrap');
	var inp = document.getElementById('mo-app-driver-other');
	if (!sel || !wrap) return;
	var isOther = (sel.value === '__OTHER__');
	wrap.classList.toggle('d-none', !isOther);
	if (isOther && inp) inp.focus();
	moAppCheckCarConflict();
}
function moAppCheckCarConflict() {
	var isPool = (moAppSelectedPahana() === 'รถยนต์ส่วนกลาง หมายเลขทะเบียน');
	var alertEl = document.getElementById('mo-app-car-conflict-alert');
	var btn = document.getElementById('mo-app-submit');
	if (!isPool) {
		if (alertEl) alertEl.classList.add('d-none');
		if (btn) btn.disabled = false;
		return '';
	}
	var tabain = (document.getElementById('mo-app-car-tabain') ? document.getElementById('mo-app-car-tabain').value : '').trim();
	var drvSel = document.getElementById('mo-app-driver-sel') ? document.getElementById('mo-app-driver-sel').value : '';
	var driver = (drvSel === '__OTHER__')
		? ((document.getElementById('mo-app-driver-other') ? document.getElementById('mo-app-driver-other').value : '').trim())
		: drvSel.trim();
	var d1 = document.getElementById('mo-app-d1') ? document.getElementById('mo-app-d1').value : '';
	var t1 = document.getElementById('mo-app-car-t1') ? document.getElementById('mo-app-car-t1').value : '';
	var d2 = document.getElementById('mo-app-d2') ? document.getElementById('mo-app-d2').value : '';
	var t2 = document.getElementById('mo-app-car-t2') ? document.getElementById('mo-app-car-t2').value : '';

	var msg = '';
	var sTs = moAppCarToTs(d1, t1, false);
	var eTs = moAppCarToTs(d2, t2, true);
	if (sTs > 0 && eTs > 0 && eTs <= sTs) {
		msg = '⚠️ วันและเวลากลับต้องมากกว่าวันและเวลาไป';
	} else if ((tabain || driver) && sTs > 0 && eTs > sTs) {
		var carHit = null, drvHit = null;
		for (var i = 0; i < MO_APP_CAR_ACTIVE.length; i++) {
			var b = MO_APP_CAR_ACTIVE[i];
			var bS = moAppCarToTs(b.date1, b.time1, false);
			var bE = moAppCarToTs(b.date2, b.time2, true);
			if (bS <= 0 || bE <= bS) continue;
			if (!(bS < eTs && bE > sTs)) continue;
			var bTab = String(b.tabain || '').trim();
			var bDrv = String(b.driver || '').trim();
			if (!carHit && tabain && bTab && bTab === tabain) carHit = b;
			if (!drvHit && driver && bDrv && bDrv === driver) drvHit = b;
			if (carHit && drvHit) break;
		}
		var tabainThai = moAppToThaiDigits(tabain);
		if (carHit && drvHit) {
			msg = '⚠️ ทั้งรถยนต์ (ทะเบียน ' + tabainThai + ') และพนักงานขับรถ (' + driver + ') ไม่ว่างในช่วงวันและเวลานี้ (' + carHit.date1 + ' ' + carHit.time1 + ' น. – ' + carHit.date2 + ' ' + carHit.time2 + ' น.)';
		} else if (carHit) {
			msg = '⚠️ รถยนต์หมายเลขทะเบียน "' + tabainThai + '" ไม่ว่างในช่วงวันและเวลานี้ (' + carHit.date1 + ' ' + carHit.time1 + ' น. – ' + carHit.date2 + ' ' + carHit.time2 + ' น.)';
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
function moAppCalcDays() {
	var el1 = document.getElementById('mo-app-d1');
	var el2 = document.getElementById('mo-app-d2');
	var daysEl = document.getElementById('mo-app-days');
	if (!el1 || !el2 || !daysEl || !el1.value || !el2.value) return;
	var t1 = new Date(el1.value + 'T00:00:00');
	var t2 = new Date(el2.value + 'T00:00:00');
	if (isNaN(t1.getTime()) || isNaN(t2.getTime())) return;
	if (t2 < t1) {
		el2.value = el1.value;
		t2 = t1;
	}
	var diff = Math.round((t2 - t1) / 86400000) + 1;
	daysEl.value = diff > 0 ? diff : 1;
	moAppCheckCarConflict();
}
(function(){
	var el1 = document.getElementById('mo-app-d1');
	var el2 = document.getElementById('mo-app-d2');
	if (el1) el1.addEventListener('input', moAppCalcDays);
	if (el2) el2.addEventListener('input', moAppCalcDays);
	var form = document.getElementById('mo-app-form');
	if (form) {
		form.addEventListener('submit', function(e) {
			var tabainInp = document.getElementById('mo-app-tabain');
			if (tabainInp) moAppFormatTabainThai(tabainInp);
			if (moAppSelectedPahana() === 'รถยนต์ส่วนกลาง หมายเลขทะเบียน') {
				var tabain = (document.getElementById('mo-app-car-tabain') ? document.getElementById('mo-app-car-tabain').value : '').trim();
				if (!tabain) {
					e.preventDefault();
					alert('กรุณาเลือกรถยนต์ส่วนกลาง (หมายเลขทะเบียน)');
					return;
				}
				var cMsg = moAppCheckCarConflict();
				if (cMsg) {
					e.preventDefault();
					alert(cMsg);
					return;
				}
			}
		});
		form.addEventListener('reset', function() {
			setTimeout(function() {
				moAppToggleVehicle();
				moAppUpdateTabainPreview();
			}, 0);
		});
	}
	moAppToggleVehicle();
	moAppUpdateTabainPreview();
})();
function moAppToggleBudget() {
	var checked = document.querySelector('input[name="MONEY"]:checked');
	var isClaim = !!(checked && checked.value === 'ขอเบิก');
	var box = document.getElementById('mo-app-budget-box');
	var travelBox = document.getElementById('mo-app-travel-extra-box');
	if (box) box.classList.toggle('d-none', !isClaim);
	if (travelBox) travelBox.classList.toggle('d-none', !isClaim);
	moAppToggleBudgetOther();
}
function moAppToggleBudgetOther() {
	var checked = document.querySelector('input[name="PRAMAN"]:checked');
	var isOther = !!(checked && checked.value === '__OTHER__');
	var wrap = document.getElementById('mo-app-ao2-wrap');
	var inp = document.getElementById('mo-app-ao2');
	if (wrap) wrap.classList.toggle('d-none', !isOther);
	if (isOther && inp) inp.focus();
}
function moAppCount() {
	var n = document.querySelectorAll('.mo-app-cb:checked').length;
	var el = document.getElementById('mo-app-comp-count');
	if (el) el.textContent = n + ' คน';
}
function moAppGrp(gid, checked) {
	document.querySelectorAll('.mo-app-g-' + gid).forEach(function(cb) { cb.checked = checked; });
	moAppCount();
}
function moAppFilter(q) {
	q = (q || '').trim().toLowerCase();
	document.querySelectorAll('.mo-app-grp').forEach(function(grp) {
		var shown = 0;
		grp.querySelectorAll('.mo-app-item').forEach(function(item) {
			var ok = !q || (item.getAttribute('data-search') || '').indexOf(q) !== -1;
			item.style.display = ok ? '' : 'none';
			if (ok) shown++;
		});
		grp.style.display = shown > 0 ? '' : 'none';
	});
}
</script>
