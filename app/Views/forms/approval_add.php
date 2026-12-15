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
			<form method="post" action="?name=approval&amp;file=add&amp;op=approval_add&amp;action=add<?= !empty($proxy['qs_amp']) ? $proxy['qs_amp'] : '' ?>" enctype="multipart/form-data" class="row g-3">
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
							'เครื่องบิน'                             => 'เครื่องบิน',
							'เรือ'                                   => 'เรือ',
							'รถไฟ'                                   => 'รถไฟ',
							'รถยนต์โดยสารประจำทาง'                   => 'รถยนต์โดยสารประจำทาง',
							'รถยนต์ส่วนกลาง หมายเลขทะเบียน'          => 'รถยนต์ส่วนกลาง',
							'รถยนต์ส่วนบุคคล หมายเลขทะเบียน'         => 'รถยนต์ส่วนบุคคล',
							'รถจักรยานยนต์ส่วนบุคคล หมายเลขทะเบียน'  => 'รถจักรยานยนต์ส่วนบุคคล',
						];
						foreach ($vehicles as $val => $lbl):
						?>
						<div class="col">
							<label class="d-flex align-items-center gap-2 border rounded p-2 bg-white small mb-0" style="cursor:pointer;">
								<input type="radio" name="PAHANA" value="<?= Security::e($val) ?>" class="form-check-input m-0"<?= $selPahana === $val ? ' checked' : '' ?>>
								<span><?= Security::e($lbl) ?></span>
							</label>
						</div>
						<?php endforeach; ?>
					</div>
					<div class="row g-2">
						<div class="col-12 col-sm-5">
							<label for="mo-app-tabain" class="form-label small text-muted mb-1">หมายเลขทะเบียนรถ (ถ้าใช้รถยนต์/จยย.)</label>
							<input type="text" id="mo-app-tabain" name="TABAIN" class="form-control form-control-sm" placeholder="เช่น กข 1234 กาญจนบุรี" value="<?= Security::e($_POST['TABAIN'] ?? '') ?>">
						</div>
						<div class="col-12 col-sm-7">
							<label for="mo-app-ao" class="form-label small text-muted mb-1">พาหนะอื่น ๆ (ระบุเพิ่มเติม)</label>
							<input type="text" id="mo-app-ao" name="AO" class="form-control form-control-sm" placeholder="ระบุหากไม่มีในตัวเลือกด้านบน..." value="<?= Security::e($_POST['AO'] ?? '') ?>">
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
						<div class="row row-cols-1 row-cols-sm-3 g-2 mb-2">
							<?php
							$budgets = [
								'จากงบประมาณสำนักงาน' => 'งบประมาณสำนักงาน',
								'จากงบประมาณโครงการ'  => 'งบประมาณโครงการ',
								'จากหน่วยงานผู้จัด'    => 'หน่วยงานผู้จัด',
							];
							foreach ($budgets as $bval => $blbl):
							?>
							<div class="col">
								<label class="d-flex align-items-center gap-2 small mb-0" style="cursor:pointer;">
									<input type="radio" name="PRAMAN" value="<?= Security::e($bval) ?>" class="form-check-input m-0"<?= $selPraman === $bval ? ' checked' : '' ?>>
									<span><?= Security::e($blbl) ?></span>
								</label>
							</div>
							<?php endforeach; ?>
						</div>
						<input type="text" name="AO2" class="form-control form-control-sm" placeholder="หรือระบุแหล่งงบประมาณอื่น ๆ..." value="<?= Security::e($_POST['AO2'] ?? '') ?>">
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
					<button type="submit" class="btn btn-primary fw-semibold px-4">บันทึกเอกสารขอไปราชการ</button>
				</div>
			</form>
		</div>
	</div>
</div>
<script>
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
}
(function(){
	var el1 = document.getElementById('mo-app-d1');
	var el2 = document.getElementById('mo-app-d2');
	if (el1) el1.addEventListener('input', moAppCalcDays);
	if (el2) el2.addEventListener('input', moAppCalcDays);
})();
function moAppToggleBudget() {
	var checked = document.querySelector('input[name="MONEY"]:checked');
	var box = document.getElementById('mo-app-budget-box');
	if (box) box.classList.toggle('d-none', !checked || checked.value !== 'ขอเบิก');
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
