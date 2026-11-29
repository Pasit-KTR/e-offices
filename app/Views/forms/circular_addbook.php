<?php
use App\Core\Security;
?>
<div class="container-md px-0" style="max-width:860px;">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark"><?= Security::e($title) ?></h4>
			<div class="text-muted small">ปีสารบรรณ พ.ศ. <?= Security::e($year) ?> · ผู้ส่ง: <?= Security::e($user['category_name'] ?? '') ?></div>
		</div>
		<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
	</div>

	<?php if ($error !== ''): ?>
		<div class="alert alert-danger py-2 px-3 small fw-semibold"><?= Security::e($error) ?></div>
	<?php endif; ?>

	<div class="card border-0 shadow-sm">
		<div class="card-body p-3 p-md-4">
			<form method="post" action="?name=<?= Security::e($mod) ?>&amp;file=addbook&amp;op=<?= Security::e($mod) ?>_add&amp;action=add" enctype="multipart/form-data" class="row g-3">
				<?= Security::csrfField() ?>

				<div class="col-12">
					<label for="mo-circ-topic" class="form-label fw-semibold small mb-1">เรื่อง <span class="text-danger">*</span></label>
					<input type="text" id="mo-circ-topic" name="TOPIC" class="form-control" placeholder="ระบุชื่อเรื่องเอกสาร..." value="<?= Security::e($_POST['TOPIC'] ?? '') ?>" required>
				</div>

				<div class="col-12">
					<label for="mo-circ-detail" class="form-label fw-semibold small mb-1">รายละเอียดเพิ่มเติม</label>
					<textarea id="mo-circ-detail" name="DETAIL" rows="4" class="form-control" placeholder="ระบุรายละเอียดหรือข้อความถึงผู้รับ (ถ้ามี)..."><?= Security::e($_POST['DETAIL'] ?? '') ?></textarea>
				</div>

				<div class="col-12">
					<div class="fw-semibold small text-secondary mb-2">📎 แนบเอกสาร (สูงสุด 4 ไฟล์ · PDF, Word, Excel, ZIP, รูปภาพ)</div>
					<div class="row g-2">
						<?php for ($i = 1; $i <= 4; $i++): ?>
						<div class="col-12 col-sm-6">
							<label for="mo-circ-f<?= $i ?>" class="form-label small text-muted mb-1">เอกสารแนบ <?= $i ?></label>
							<input type="file" id="mo-circ-f<?= $i ?>" name="files<?= $i ?>" class="form-control form-control-sm">
						</div>
						<?php endfor; ?>
					</div>
				</div>

				<div class="col-12">
					<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
						<label class="form-label fw-semibold small mb-0">
							👥 เลือกผู้รับเอกสาร <span class="text-danger">*</span>
							<span id="mo-recip-count" class="badge rounded-pill text-bg-primary ms-1">0 คน</span>
						</label>
						<div class="d-flex flex-wrap gap-1">
							<button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" onclick="moRecipAll(true)">เลือกทั้งหมด</button>
							<button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" onclick="moRecipAll(false)">ล้างทั้งหมด</button>
						</div>
					</div>
					<input type="text" id="mo-recip-search" class="form-control form-control-sm mb-2" placeholder="🔍 พิมพ์ค้นหาชื่อผู้รับหรือกลุ่มงาน..." oninput="moFilterRecip(this.value)">

					<div class="border rounded p-2 bg-light-subtle" style="max-height:360px;overflow-y:auto;">
						<?php foreach ($groups as $g): ?>
							<div class="mo-recip-group mb-2 border rounded bg-white">
								<div class="d-flex align-items-center justify-content-between px-2 py-1 bg-light border-bottom">
									<span class="small fw-bold text-primary"><?= Security::e($g['name']) ?> (<?= count($g['members']) ?>)</span>
									<label class="small text-secondary mb-0" style="cursor:pointer;">
										<input type="checkbox" class="form-check-input me-1" onchange="moRecipGroup(<?= (int)$g['id'] ?>, this.checked)">เลือกทั้งกลุ่ม
									</label>
								</div>
								<div class="p-2 row row-cols-1 row-cols-sm-2 g-1">
									<?php foreach ($g['members'] as $m): ?>
									<div class="col mo-recip-item" data-search="<?= Security::e(mb_strtolower($m['name'] . ' ' . $g['name'], 'UTF-8')) ?>">
										<label class="d-flex align-items-center gap-2 small mb-0 p-1 rounded" style="cursor:pointer;">
											<input type="checkbox" name="CATEGORY[]" value="<?= (int)$m['id'] ?>" class="form-check-input m-0 mo-recip-cb mo-recip-g-<?= (int)$g['id'] ?>" onchange="moRecipCount()">
											<span><?= Security::e($m['name']) ?></span>
										</label>
									</div>
									<?php endforeach; ?>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
				</div>

				<div class="col-12 pt-2 d-grid d-sm-flex justify-content-sm-end gap-2">
					<a href="index.php" class="btn btn-outline-secondary">ยกเลิก</a>
					<button type="submit" class="btn btn-primary fw-semibold px-4">ส่งเอกสาร</button>
				</div>
			</form>
		</div>
	</div>
</div>
<script>
function moRecipCount() {
	var n = document.querySelectorAll('.mo-recip-cb:checked').length;
	var el = document.getElementById('mo-recip-count');
	if (el) el.textContent = n + ' คน';
}
function moRecipAll(checked) {
	document.querySelectorAll('.mo-recip-cb').forEach(function(cb) {
		if (cb.closest('.mo-recip-item').style.display !== 'none') cb.checked = checked;
	});
	moRecipCount();
}
function moRecipGroup(gid, checked) {
	document.querySelectorAll('.mo-recip-g-' + gid).forEach(function(cb) { cb.checked = checked; });
	moRecipCount();
}
function moFilterRecip(q) {
	q = (q || '').trim().toLowerCase();
	document.querySelectorAll('.mo-recip-group').forEach(function(grp) {
		var shown = 0;
		grp.querySelectorAll('.mo-recip-item').forEach(function(item) {
			var ok = !q || (item.getAttribute('data-search') || '').indexOf(q) !== -1;
			item.style.display = ok ? '' : 'none';
			if (ok) shown++;
		});
		grp.style.display = shown > 0 ? '' : 'none';
	});
}
</script>
