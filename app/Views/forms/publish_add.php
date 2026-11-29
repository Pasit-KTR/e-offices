<?php
use App\Core\Security;
$today = date('Y-m-d');
?>
<div class="container-md px-0" style="max-width:720px;">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">📢 แนบไฟล์ประกาศ</h4>
			<div class="text-muted small">ปีสารบรรณ พ.ศ. <?= Security::e($year) ?></div>
		</div>
		<a href="?name=publish&amp;file=tabainpublish" class="btn btn-outline-secondary btn-sm">&larr; ทะเบียนประกาศ</a>
	</div>

	<?php if ($error !== ''): ?>
		<div class="alert alert-danger py-2 px-3 small fw-semibold"><?= Security::e($error) ?></div>
	<?php endif; ?>

	<div class="card border-0 shadow-sm">
		<div class="card-body p-3 p-md-4">
			<form method="post" action="?name=publish&amp;file=add&amp;op=publish_add&amp;action=add" enctype="multipart/form-data" class="row g-3">
				<?= Security::csrfField() ?>

				<div class="col-12 col-sm-4">
					<label class="form-label fw-semibold small mb-1">ปีที่ออกประกาศ</label>
					<input type="text" class="form-control bg-light" value="<?= Security::e($year) ?>" readonly>
				</div>

				<div class="col-12 col-sm-8">
					<label for="mo-pub-date" class="form-label fw-semibold small mb-1">ประกาศ ณ วันที่ <span class="text-danger">*</span></label>
					<input type="date" id="mo-pub-date" name="DATE" class="form-control" value="<?= Security::e($_POST['DATE'] ?? $today) ?>" required>
				</div>

				<div class="col-12">
					<label for="mo-pub-topic" class="form-label fw-semibold small mb-1">เรื่องประกาศ <span class="text-danger">*</span></label>
					<input type="text" id="mo-pub-topic" name="TOPIC" class="form-control" placeholder="ระบุชื่อเรื่องประกาศ..." value="<?= Security::e($_POST['TOPIC'] ?? '') ?>" required>
				</div>

				<div class="col-12">
					<div class="fw-semibold small text-secondary mb-2">📎 แนบเอกสาร (รองรับ PDF, Word, Excel, ZIP, รูปภาพ)</div>
					<div class="row g-2">
						<?php for ($i = 1; $i <= 4; $i++): ?>
						<div class="col-12 col-sm-6">
							<label for="mo-pub-f<?= $i ?>" class="form-label small text-muted mb-1">เอกสารแนบ <?= $i ?></label>
							<input type="file" id="mo-pub-f<?= $i ?>" name="files<?= $i ?>" class="form-control form-control-sm">
						</div>
						<?php endfor; ?>
					</div>
				</div>

				<div class="col-12 pt-2 d-grid d-sm-flex justify-content-sm-end gap-2">
					<a href="index.php" class="btn btn-outline-secondary">ยกเลิก</a>
					<button type="submit" class="btn btn-primary fw-semibold px-4">บันทึกประกาศ</button>
				</div>
			</form>
		</div>
	</div>
</div>
