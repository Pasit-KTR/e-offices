<?php
use App\Core\Security;
$e = static fn($v) => Security::e($v);
$uid = (int)($user['id'] ?? 0);
$laysenPath = 'laysen/' . $uid . '.jpg';
$hasLaysen = is_file(dirname(__DIR__, 3) . '/' . $laysenPath);
?>
<div class="container-md py-3 px-0" style="max-width:780px;">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">
				📋 บันทึกการนิเทศ ออกตรวจเยี่ยมโรงเรียนในสังกัด
				<span class="badge rounded-pill text-bg-light border text-secondary align-middle ms-1">ปี <?= $e($year) ?></span>
			</h4>
			<div class="text-muted small">ผู้บันทึก: <?= $e($user['category_name'] ?? '') ?></div>
		</div>
		<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
	</div>

	<?php if (!empty($error)): ?>
		<div class="alert alert-danger py-2 px-3 small fw-semibold"><?= $e($error) ?></div>
	<?php endif; ?>

	<div class="card border-0 shadow-sm">
		<div class="card-body p-3 p-md-4">
			<form method="post" action="?name=supper&amp;file=add&amp;op=supper_add&amp;action=add" enctype="multipart/form-data" id="moSupperForm">
				<?= Security::csrfField() ?>

				<div class="mb-3">
					<label class="form-label fw-semibold small" for="TOPIC">หัวข้อ / เรื่องการนิเทศ <span class="text-danger">*</span></label>
					<input type="text" class="form-control" id="TOPIC" name="TOPIC" required
						value="<?= $e($_POST['TOPIC'] ?? '') ?>" placeholder="ระบุหัวข้อการนิเทศ หรือการออกตรวจเยี่ยม">
				</div>

				<div class="row g-3 mb-3">
					<div class="col-12 col-md-6">
						<label class="form-label fw-semibold small" for="SCHOOL">โรงเรียนที่ออกนิเทศ</label>
						<select class="form-select" id="SCHOOL" name="SCHOOL">
							<option value="">-- เลือกโรงเรียนในสังกัด --</option>
							<?php foreach ($schools as $sch):
								$sname = (string)($sch['name'] ?? '');
								$sel = (($_POST['SCHOOL'] ?? '') === $sname) ? ' selected' : '';
							?>
								<option value="<?= $e($sname) ?>"<?= $sel ?>><?= $e($sname) ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="col-12 col-md-6">
						<label class="form-label fw-semibold small" for="APPROVAL_ID">อ้างถึงหนังสือขออนุญาตไปราชการ</label>
						<select class="form-select" id="APPROVAL_ID" name="APPROVAL_ID">
							<option value="">-- เลือกเอกสารขอไปราชการ (ถ้ามี) --</option>
							<?php
							$cleanDate = static function ($raw): string {
								$s = html_entity_decode((string)$raw, ENT_QUOTES, 'UTF-8');
								return trim((string)preg_replace('/\s+/u', ' ', str_replace(["&nbsp;", "\xC2\xA0"], ' ', $s)));
							};
							foreach ($approvals as $ap):
								$aid = (int)($ap['id'] ?? 0);
								$d1 = !empty($ap['date']) ? $cleanDate(thai_date_short(strtotime((string)$ap['date']))) : '';
								$d2 = !empty($ap['date1']) ? $cleanDate(thai_date_short(strtotime((string)$ap['date1']))) : '';
								$label = trim((string)($ap['rachakan'] ?: ($ap['topic'] ?? 'ขอไปราชการ')));
								if (mb_strlen($label, 'UTF-8') > 45) {
									$label = mb_substr($label, 0, 45, 'UTF-8') . '…';
								}
								$sel = ((string)($_POST['APPROVAL_ID'] ?? '') === (string)$aid) ? ' selected' : '';
							?>
								<option value="<?= $aid ?>"<?= $sel ?>><?= $e($label) ?> (<?= $e($d1) ?> - <?= $e($d2) ?>)</option>
							<?php endforeach; ?>
						</select>
					</div>
				</div>

				<div class="mb-4">
					<label class="form-label fw-semibold small" for="DETAIL">รายละเอียดผลการนิเทศ / ข้อเสนอแนะ</label>
					<textarea class="form-control" id="DETAIL" name="DETAIL" rows="8" placeholder="บันทึกรายละเอียดผลการนิเทศ การตรวจเยี่ยม และข้อเสนอแนะ..."><?= $e($_POST['DETAIL'] ?? '') ?></textarea>
				</div>

				<div class="border rounded-3 bg-light-subtle p-3 mb-4 text-center">
					<?php if ($hasLaysen): ?>
						<img src="<?= $e($laysenPath) ?>" alt="ลายเซ็น" class="img-fluid mb-1" style="max-height:56px;">
					<?php endif; ?>
					<div class="fw-semibold text-dark small">(<?= $e($user['category_name'] ?? '') ?>)</div>
					<?php if (!empty($user['posit'])): ?>
						<div class="text-muted" style="font-size:12px;"><?= $e($user['posit']) ?></div>
					<?php endif; ?>
				</div>

				<div class="d-grid gap-2">
					<button type="submit" class="btn btn-primary btn-lg fw-semibold" id="moSupperSubmit">บันทึกการนิเทศ</button>
					<a href="?name=supper&amp;file=indexsent&amp;category=<?= $uid ?>" class="btn btn-outline-secondary">ดูแฟ้มรายงานการนิเทศของฉัน</a>
				</div>
			</form>
		</div>
	</div>
</div>

<script>
(function(){
	var form = document.getElementById('moSupperForm');
	var btn  = document.getElementById('moSupperSubmit');
	if (form && btn) {
		form.addEventListener('submit', function(){
			btn.disabled = true;
			btn.textContent = 'กำลังบันทึก...';
		});
	}
})();
</script>
