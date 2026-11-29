<?php
use App\Core\Security;
?>
<div class="container-md px-0" style="max-width:720px;">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">🔢 ออกเลขลำดับเอกสาร</h4>
			<div class="text-muted small">ปีสารบรรณ พ.ศ. <?= Security::e($year) ?></div>
		</div>
		<a href="?name=numbook" class="btn btn-outline-secondary btn-sm">&larr; ทะเบียนลำดับเอกสาร</a>
	</div>

	<?php if ($error !== ''): ?>
		<div class="alert alert-danger py-2 px-3 small fw-semibold"><?= Security::e($error) ?></div>
	<?php endif; ?>

	<div class="card border-0 shadow-sm">
		<div class="card-body p-3 p-md-4">
			<form method="post" action="?name=numbook&amp;file=addtabain&amp;op=numbook_add&amp;action=add" enctype="multipart/form-data" class="row g-3">
				<?= Security::csrfField() ?>

				<div class="col-12 col-sm-4">
					<label class="form-label fw-semibold small mb-1">ปีสารบรรณ</label>
					<input type="text" class="form-control bg-light" value="<?= Security::e($year) ?>" readonly>
				</div>

				<div class="col-12 col-sm-8">
					<label for="mo-nb-kom" class="form-label fw-semibold small mb-1">กลุ่มงานผู้ขอ <span class="text-danger">*</span></label>
					<select id="mo-nb-kom" name="KOM" class="form-select" required>
						<option value="">-- เลือกกลุ่มงาน --</option>
						<?php foreach ($workgroups as $wg): ?>
							<option value="<?= Security::e($wg['category_name']) ?>"<?= (int)($user['working'] ?? 0) === (int)$wg['id'] ? ' selected' : '' ?>><?= Security::e($wg['category_name']) ?></option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="col-12">
					<label for="mo-nb-topic" class="form-label fw-semibold small mb-1">เรื่อง <span class="text-danger">*</span></label>
					<input type="text" id="mo-nb-topic" name="TOPIC" class="form-control" placeholder="ระบุชื่อเรื่องเอกสาร..." value="<?= Security::e($_POST['TOPIC'] ?? '') ?>" required>
				</div>

				<div class="col-12">
					<label for="mo-nb-file" class="form-label fw-semibold small mb-1">แนบเอกสาร (PDF / Word / Excel / ZIP)</label>
					<input type="file" id="mo-nb-file" name="files1" class="form-control">
				</div>

				<div class="col-12 pt-2 d-grid d-sm-flex justify-content-sm-end gap-2">
					<a href="index.php" class="btn btn-outline-secondary">ยกเลิก</a>
					<button type="submit" class="btn btn-primary fw-semibold px-4">บันทึกออกเลขลำดับเอกสาร</button>
				</div>
			</form>
		</div>
	</div>
</div>
