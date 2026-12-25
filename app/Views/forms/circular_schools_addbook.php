<?php
use App\Core\Security;
?>
<div class="container-md px-0" style="max-width:860px;">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">🏫 ส่งหนังสือเวียนไปยังโรงเรียน</h4>
			<div class="text-muted small">ปีสารบรรณ พ.ศ. <?= Security::e($year) ?> · ผู้ส่ง: <?= Security::e($user['category_name'] ?? '') ?><?= $wgName !== '' ? (' (' . Security::e($wgName) . ')') : '' ?></div>
		</div>
		<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
	</div>

	<?php
	$mo_circ_tab_mode   = 'add';
	$mo_circ_tab_active = 'tkk8';
	include __DIR__ . '/../partials/circular_tabs.php';
	?>

	<?php if ($error !== ''): ?>
		<div class="alert alert-danger py-2 px-3 small fw-semibold"><?= Security::e($error) ?></div>
	<?php endif; ?>

	<div class="card border-0 shadow-sm">
		<div class="card-body p-3 p-md-4">
			<form method="post" action="?name=tkk8&amp;file=addbook&amp;op=tkk8_add&amp;action=add" enctype="multipart/form-data" class="row g-3">
				<?= Security::csrfField() ?>

				<div class="col-12">
					<label for="mo-circ-sch-topic" class="form-label fw-semibold small mb-1">เรื่อง <span class="text-danger">*</span></label>
					<input type="text" id="mo-circ-sch-topic" name="TOPIC" class="form-control" placeholder="ระบุชื่อเรื่องหนังสือเวียนถึงโรงเรียน..." value="<?= Security::e($_POST['TOPIC'] ?? '') ?>" required>
				</div>

				<div class="col-12">
					<label for="mo-circ-sch-detail" class="form-label fw-semibold small mb-1">รายละเอียดเพิ่มเติม</label>
					<textarea id="mo-circ-sch-detail" name="DETAIL" rows="4" class="form-control" placeholder="ระบุรายละเอียดหรือข้อความถึงโรงเรียน (ถ้ามี)..."><?= Security::e($_POST['DETAIL'] ?? '') ?></textarea>
				</div>

				<div class="col-12">
					<div class="fw-semibold small text-secondary mb-2">📎 แนบเอกสาร (สูงสุด 4 ไฟล์ · PDF, Word, Excel, ZIP, รูปภาพ)</div>
					<div class="row g-2">
						<?php for ($i = 1; $i <= 4; $i++): ?>
						<div class="col-12 col-sm-6">
							<label for="mo-circ-sch-f<?= $i ?>" class="form-label small text-muted mb-1"><?= $i === 1 ? 'หนังสือนำ / เอกสารแนบ 1' : ('เอกสารแนบ ' . $i) ?></label>
							<input type="file" id="mo-circ-sch-f<?= $i ?>" name="files<?= $i ?>" class="form-control form-control-sm">
						</div>
						<?php endfor; ?>
					</div>
				</div>

				<div class="col-12">
					<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
						<label class="form-label fw-semibold small mb-0">
							🏫 เลือกโรงเรียนปลายทาง <span class="text-danger">*</span>
							<span id="mo-sch-count" class="badge rounded-pill text-bg-primary ms-1"><?= count($selectedIds ?? []) ?> แห่ง</span>
						</label>
						<div class="d-flex flex-wrap gap-1">
							<button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" onclick="moSchAll(true)">เลือกทั้งหมด</button>
							<button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" onclick="moSchAll(false)">ล้างทั้งหมด</button>
						</div>
					</div>
					<input type="text" id="mo-sch-search" class="form-control form-control-sm mb-2" placeholder="🔍 พิมพ์ค้นหาชื่อโรงเรียนหรืออำเภอ/กลุ่ม..." oninput="moFilterSch(this.value)">

					<div class="border rounded p-2 bg-light-subtle" style="max-height:380px;overflow-y:auto;">
						<?php if (empty($schoolGroups)): ?>
							<div class="text-center text-muted small py-3">ไม่พบรายชื่อโรงเรียนในสังกัด</div>
						<?php else: ?>
							<?php foreach ($schoolGroups as $g): $gid = (int)($g['id'] ?? 0); ?>
								<div class="mo-sch-group mb-2 border rounded bg-white">
									<div class="d-flex align-items-center justify-content-between px-2 py-1 bg-light border-bottom">
										<span class="small fw-bold text-primary"><?= Security::e($g['name'] ?? '') ?> (<?= count($g['schools'] ?? []) ?>)</span>
										<label class="small text-secondary mb-0" style="cursor:pointer;">
											<input type="checkbox" class="form-check-input me-1" onchange="moSchGroup(<?= $gid ?>, this.checked)">เลือกทั้งกลุ่ม
										</label>
									</div>
									<div class="p-2 row row-cols-1 row-cols-sm-2 g-1">
										<?php foreach (($g['schools'] ?? []) as $s):
											$sid = (int)($s['id'] ?? 0);
											$checked = !empty($selectedIds[$sid]);
										?>
										<div class="col mo-sch-item" data-search="<?= Security::e(mb_strtolower(($s['name'] ?? '') . ' ' . ($g['name'] ?? ''), 'UTF-8')) ?>">
											<label class="d-flex align-items-center gap-2 small mb-0 p-1 rounded" style="cursor:pointer;">
												<input type="checkbox" name="CATEGORY[]" value="<?= $sid ?>" class="form-check-input m-0 mo-sch-cb mo-sch-g-<?= $gid ?>"<?= $checked ? ' checked' : '' ?> onchange="moSchCount()">
												<span><?= Security::e($s['name'] ?? '') ?></span>
											</label>
										</div>
										<?php endforeach; ?>
									</div>
								</div>
							<?php endforeach; ?>
						<?php endif; ?>
					</div>
				</div>

				<div class="col-12 pt-2 d-grid d-sm-flex justify-content-sm-end gap-2">
					<a href="index.php" class="btn btn-outline-secondary">ยกเลิก</a>
					<button type="submit" class="btn btn-primary fw-semibold px-4">ส่งหนังสือเวียนถึงโรงเรียน</button>
				</div>
			</form>
		</div>
	</div>
</div>
<script>
function moSchCount() {
	var n = document.querySelectorAll('.mo-sch-cb:checked').length;
	var el = document.getElementById('mo-sch-count');
	if (el) el.textContent = n + ' แห่ง';
}
function moSchAll(checked) {
	document.querySelectorAll('.mo-sch-cb').forEach(function(cb) {
		if (cb.closest('.mo-sch-item').style.display !== 'none') cb.checked = checked;
	});
	moSchCount();
}
function moSchGroup(gid, checked) {
	document.querySelectorAll('.mo-sch-g-' + gid).forEach(function(cb) {
		if (cb.closest('.mo-sch-item').style.display !== 'none') cb.checked = checked;
	});
	moSchCount();
}
function moFilterSch(q) {
	q = (q || '').trim().toLowerCase();
	document.querySelectorAll('.mo-sch-group').forEach(function(grp) {
		var shown = 0;
		grp.querySelectorAll('.mo-sch-item').forEach(function(item) {
			var ok = !q || (item.getAttribute('data-search') || '').indexOf(q) !== -1;
			item.style.display = ok ? '' : 'none';
			if (ok) shown++;
		});
		grp.style.display = shown > 0 ? '' : 'none';
	});
}
moSchCount();
</script>
