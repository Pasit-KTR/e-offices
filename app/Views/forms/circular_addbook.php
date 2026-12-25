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

	<?php if ($mod === 'tkk3'):
		$mo_circ_tab_mode   = 'add';
		$mo_circ_tab_active = 'tkk3';
		include __DIR__ . '/../partials/circular_tabs.php';
	endif; ?>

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

				<?php if ($mod === 'tkk3' && function_exists('mo_tkk1_ref_types')):
					$__prevRefs = [];
					if (!empty($_POST['ref_items']) && is_array($_POST['ref_items']) && function_exists('mo_tkk1_ref_lookup_by_id')) {
						$__seenPrev = [];
						foreach ($_POST['ref_items'] as $__rawSpec) {
							$__spec = trim((string)$__rawSpec);
							if (!preg_match('/^([a-z0-9_]+):(\d+)$/i', $__spec, $__m)) continue;
							$__rt = strtolower($__m[1]);
							$__di = (int)$__m[2];
							$__dk = $__rt . ':' . $__di;
							if ($__di <= 0 || isset($__seenPrev[$__dk])) continue;
							$__seenPrev[$__dk] = true;
							$__info = mo_tkk1_ref_lookup_by_id($__rt, $__di);
							if (!empty($__info['ok'])) $__prevRefs[] = $__info;
						}
					}
				?>
				<div class="col-12">
					<div class="card border shadow-sm" id="mo-ref-widget">
						<div class="card-header bg-light py-2 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
							<span class="fw-bold small text-dark">📎 อ้างถึงเอกสารในระบบ (ดึงไฟล์แนบอัตโนมัติ ไม่ต้องอัปโหลด PDF ซ้ำ)</span>
							<span class="small text-muted">เพิ่มได้หลายรายการ</span>
						</div>
						<div class="card-body p-3">
							<div class="row g-2 align-items-center">
								<div class="col-12 col-md-5">
									<select id="mo-ref-type" class="form-select form-select-sm" aria-label="เลือกทะเบียนเอกสาร">
										<?php foreach (mo_tkk1_ref_types() as $rk => $rcfg): ?>
											<option value="<?= Security::e($rk) ?>"><?= Security::e($rcfg['label']) ?></option>
										<?php endforeach; ?>
									</select>
								</div>
								<div class="col-7 col-md-4">
									<input type="text" id="mo-ref-no" class="form-control form-control-sm" placeholder="กรอกเลขทะเบียน เช่น 515" autocomplete="off">
								</div>
								<div class="col-5 col-md-3">
									<button type="button" id="mo-ref-add-btn" class="btn btn-primary btn-sm fw-semibold w-100">+ เพิ่มอ้างถึง</button>
								</div>
							</div>
							<div id="mo-ref-err" class="small text-danger fw-semibold mt-2 d-none"></div>
							<div id="mo-ref-list" class="mt-2 d-flex flex-column gap-2"></div>
						</div>
					</div>
				</div>
				<script>
				(function(){
					var selType = document.getElementById('mo-ref-type');
					var inpNo   = document.getElementById('mo-ref-no');
					var btnAdd  = document.getElementById('mo-ref-add-btn');
					var errBox  = document.getElementById('mo-ref-err');
					var listBox = document.getElementById('mo-ref-list');
					if (!selType || !inpNo || !btnAdd || !listBox) return;

					var addedKeys = {};

					function showErr(msg) {
						if (!msg) { errBox.classList.add('d-none'); errBox.textContent = ''; }
						else { errBox.classList.remove('d-none'); errBox.textContent = '⚠️ ' + msg; }
					}
					function esc(s) {
						var d = document.createElement('div');
						d.textContent = s == null ? '' : String(s);
						return d.innerHTML;
					}
					function appendRefItem(res) {
						var key = res.ref_type + ':' + res.doc_id;
						if (addedKeys[key]) return false;
						addedKeys[key] = true;
						var filesHtml = '';
						if (res.files && res.files.length) {
							var parts = [];
							for (var i = 0; i < res.files.length; i++) {
								parts.push('<a href="' + esc(res.files[i].url) + '" target="_blank" rel="noopener" class="fw-semibold text-primary text-decoration-underline">' + esc(res.files[i].label) + '</a>');
							}
							filesHtml = '<div class="small mt-1">รายการเอกสาร : | ' + parts.join(' | ') + ' |</div>';
						} else {
							filesHtml = '<div class="small text-muted mt-1">รายการเอกสาร : ไม่มีไฟล์แนบ</div>';
						}
						var titleTxt = res.display_title ? res.display_title : (res.type_label + ' เลขที่ ' + res.ref_no);
						var item = document.createElement('div');
						item.className = 'p-2 px-3 rounded border bg-light d-flex align-items-start justify-content-between gap-2';
						item.innerHTML =
							'<div class="flex-grow-1 min-w-0" style="overflow-wrap:anywhere;word-break:break-word;">'
							+ '<div class="small fw-bold text-dark">' + esc(titleTxt) + '</div>'
							+ (res.topic ? '<div class="small text-secondary text-break">เรื่อง ' + esc(res.topic) + '</div>' : '')
							+ filesHtml
							+ '<input type="hidden" name="ref_items[]" value="' + esc(key) + '">'
							+ '</div>'
							+ '<button type="button" class="btn btn-outline-danger btn-sm py-0 px-2 flex-shrink-0" title="ลบรายการนี้">✕</button>';
						item.querySelector('button').addEventListener('click', function(){
							delete addedKeys[key];
							item.remove();
						});
						listBox.appendChild(item);
						return true;
					}
					function doLookup() {
						var t = selType.value;
						var n = inpNo.value.trim();
						showErr('');
						if (!n) { showErr('กรุณากรอกเลขทะเบียนที่ต้องการอ้างถึง'); inpNo.focus(); return; }
						btnAdd.disabled = true;
						btnAdd.textContent = 'กำลังค้นหา...';
						fetch('tkk1_ref_lookup.php?type=' + encodeURIComponent(t) + '&no=' + encodeURIComponent(n), { credentials: 'same-origin' })
							.then(function(r){ return r.json(); })
							.then(function(res){
								btnAdd.disabled = false;
								btnAdd.textContent = '+ เพิ่มอ้างถึง';
								if (!res || !res.ok) {
									showErr((res && res.error) ? res.error : 'ไม่พบเอกสารที่ค้นหา');
									return;
								}
								if (!appendRefItem(res)) {
									showErr('เอกสารถูกเพิ่มในรายการอ้างถึงแล้ว');
									return;
								}
								inpNo.value = '';
								inpNo.focus();
							})
							.catch(function(){
								btnAdd.disabled = false;
								btnAdd.textContent = '+ เพิ่มอ้างถึง';
								showErr('ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์เพื่อค้นหาเอกสารได้');
							});
					}
					btnAdd.addEventListener('click', doLookup);
					inpNo.addEventListener('keydown', function(e){
						if (e.key === 'Enter') { e.preventDefault(); doLookup(); }
					});
					var prevRefs = <?= json_encode($__prevRefs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
					if (Array.isArray(prevRefs)) {
						prevRefs.forEach(function(r){ appendRefItem(r); });
					}
				})();
				</script>
				<?php endif; ?>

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
