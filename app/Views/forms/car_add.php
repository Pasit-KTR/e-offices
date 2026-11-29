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
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">
				🚗 บันทึกขอจองรถยนต์ส่วนกลาง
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
			<form method="post" action="?name=car&amp;file=add&amp;op=car_add&amp;action=add" enctype="multipart/form-data" id="moCarForm">
				<?= Security::csrfField() ?>

				<div class="row g-3 mb-3">
					<div class="col-12 col-md-7">
						<label class="form-label fw-semibold small" for="KOM">ส่วนราชการ / กลุ่มงาน <span class="text-danger">*</span></label>
						<select class="form-select" id="KOM" name="KOM" required>
							<option value="">-- เลือกกลุ่มงาน --</option>
							<?php foreach ($workgroups as $wg):
								$wname = (string)($wg['category_name'] ?? '');
								$sel = ($valKom === $wname) ? ' selected' : '';
							?>
								<option value="<?= $e($wname) ?>"<?= $sel ?>><?= $e($wname) ?></option>
							<?php endforeach; ?>
						</select>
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
					<label class="form-label fw-semibold small" for="PERSON">ข้าพเจ้าพร้อมด้วย (รายชื่อผู้ร่วมเดินทาง)</label>
					<textarea class="form-control" id="PERSON" name="PERSON" rows="2" placeholder="ระบุรายชื่อผู้ร่วมเดินทาง (ถ้ามี)"><?= $e($_POST['PERSON'] ?? '') ?></textarea>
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

				<div class="d-grid gap-2">
					<button type="submit" class="btn btn-primary btn-lg fw-semibold" id="moCarSubmit">บันทึกคำขอจองรถยนต์</button>
					<a href="?name=car&amp;file=indexsent&amp;op=car_read&amp;category=<?= $uid ?>" class="btn btn-outline-secondary">ดูแฟ้มจองรถยนต์ของฉัน</a>
				</div>
			</form>
		</div>
	</div>
</div>

<script>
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
	}
	if (d1) d1.addEventListener('change', calcDays);
	if (d2) d2.addEventListener('change', calcDays);

	var form = document.getElementById('moCarForm');
	var btn  = document.getElementById('moCarSubmit');
	if (form && btn) {
		form.addEventListener('submit', function(){
			btn.disabled = true;
			btn.textContent = 'กำลังบันทึก...';
		});
	}
})();
</script>
