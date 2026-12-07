<?php
/**
 * Shared signature upload & client-side preview widget.
 * Expects:
 * - $sig_form_action (string)
 * - $sig_user (array|null) with keys: id, category_name, posit
 * - $sig_upload_ok (bool)
 * - $sig_upload_error (string)
 * - $sig_max_bytes (int, default 20480)
 */
$sig_form_action = isset($sig_form_action) ? (string)$sig_form_action : '';
$sig_user        = isset($sig_user) && is_array($sig_user) ? $sig_user : null;
$sig_upload_ok   = !empty($sig_upload_ok);
$sig_upload_error = isset($sig_upload_error) ? (string)$sig_upload_error : '';
$sig_max_bytes   = isset($sig_max_bytes) && intval($sig_max_bytes) > 0 ? intval($sig_max_bytes) : 20480;
$sig_max_kb      = round($sig_max_bytes / 1024, 1);

$uid       = $sig_user ? intval($sig_user['id'] ?? 0) : 0;
$full_name = $sig_user ? trim((string)($sig_user['category_name'] ?? '')) : '';
$posit     = $sig_user ? trim((string)($sig_user['posit'] ?? '')) : '';

$sign_rel  = $uid > 0 ? ('laysen/' . $uid . '.jpg') : '';
if ($sign_rel !== '') {
	clearstatcache(true, $sign_rel);
}
$has_sign  = ($sign_rel !== '' && is_file($sign_rel));
$sign_src  = $has_sign ? ($sign_rel . '?v=' . @filemtime($sign_rel)) : '';
?>
<div class="container py-3" style="max-width: 600px;">
	<div class="card border-0 shadow-sm rounded-3 overflow-hidden">
		<div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between gap-2">
			<div>
				<h6 class="mb-0 fw-bold text-dark">
					<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" class="me-1 text-primary" viewBox="0 0 16 16" aria-hidden="true">
						<path d="M12.146.146a.5.5 0 0 1 .708 0l3 3a.5.5 0 0 1 0 .708l-10 10a.5.5 0 0 1-.168.11l-5 2a.5.5 0 0 1-.65-.65l2-5a.5.5 0 0 1 .11-.168zM11.207 2.5 13.5 4.793 14.793 3.5 12.5 1.207zm1.586 3L10.5 3.207 4 9.707V10h.5a.5.5 0 0 1 .5.5v.5h.5a.5.5 0 0 1 .5.5v.5h.293zm-9.761 5.175-.106.106-1.528 3.821 3.821-1.528.106-.106A.5.5 0 0 1 5 12.5V12h-.5a.5.5 0 0 1-.5-.5V11h-.5a.5.5 0 0 1-.468-.325"/>
					</svg>
					จัดการลายเซ็นดิจิทัล
				</h6>
				<?php if ($uid > 0): ?>
					<div class="text-muted small mt-1">
						<strong><?= htmlspecialchars($full_name !== '' ? $full_name : ('ID ' . $uid), ENT_QUOTES, 'UTF-8') ?></strong>
						<?php if ($posit !== ''): ?>
							<span class="ms-1">(<?= htmlspecialchars($posit, ENT_QUOTES, 'UTF-8') ?>)</span>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</div>
			<button type="button" class="btn btn-outline-secondary btn-sm text-nowrap" onclick="window.open('','_self');window.close();">
				ปิดหน้าต่างนี้
			</button>
		</div>

		<div class="card-body p-3 p-md-4">
			<?php if ($sig_upload_ok): ?>
				<div class="alert alert-success py-2 px-3 small mb-3" role="alert">
					<strong>บันทึกลายเซ็นเรียบร้อยแล้ว</strong> — เมื่อปิดหน้าต่างนี้ กรุณารีเฟรซหน้าข้อมูลบุคลากร (กด F5 หรือ Ctrl+F5)
				</div>
			<?php endif; ?>

			<?php if ($sig_upload_error !== ''): ?>
				<div class="alert alert-danger py-2 px-3 small mb-3" role="alert">
					<?= htmlspecialchars($sig_upload_error, ENT_QUOTES, 'UTF-8') ?>
				</div>
			<?php endif; ?>

			<?php if (!$sig_user || $uid <= 0): ?>
				<div class="alert alert-warning py-3 px-3 mb-3 small" role="alert">
					ไม่พบข้อมูลบุคลากรที่ต้องการแก้ไขลายเซ็น
				</div>
				<div class="text-center">
					<button type="button" class="btn btn-secondary btn-sm" onclick="window.open('','_self');window.close();">ปิดหน้าต่าง</button>
				</div>
			<?php else: ?>
				<div class="row g-3 mb-3">
					<!-- ลายเซ็นปัจจุบัน -->
					<div class="col-12 col-sm-6">
						<div class="border rounded-3 bg-light p-2 h-100 d-flex flex-column">
							<div class="small fw-semibold text-secondary mb-2 text-center">ลายเซ็นปัจจุบัน</div>
							<div class="bg-white border rounded-2 p-2 flex-grow-1 d-flex flex-column align-items-center justify-content-center" style="min-height: 120px;">
								<?php if ($has_sign): ?>
									<img src="<?= htmlspecialchars($sign_src, ENT_QUOTES, 'UTF-8') ?>" alt="ลายเซ็นปัจจุบัน" style="max-height: 80px; max-width: 100%; object-fit: contain;">
									<div class="small text-dark mt-2 text-center" style="font-size: 0.78rem; line-height: 1.3;">
										(<?= htmlspecialchars($full_name, ENT_QUOTES, 'UTF-8') ?>)
										<?php if ($posit !== ''): ?>
											<div class="text-muted"><?= htmlspecialchars($posit, ENT_QUOTES, 'UTF-8') ?></div>
										<?php endif; ?>
									</div>
								<?php else: ?>
									<span class="text-muted small">ยังไม่มีลายเซ็นในระบบ</span>
								<?php endif; ?>
							</div>
						</div>
					</div>

					<!-- ตัวอย่างลายเซ็นใหม่ -->
					<div class="col-12 col-sm-6">
						<div class="border rounded-3 bg-light p-2 h-100 d-flex flex-column">
							<div class="small fw-semibold text-primary mb-2 text-center d-flex align-items-center justify-content-center gap-2">
								<span>ตัวอย่างลายเซ็นใหม่</span>
								<span id="sigPreviewBadge" class="badge bg-success d-none">พร้อมบันทึก</span>
							</div>
							<div class="bg-white border rounded-2 p-2 flex-grow-1 d-flex flex-column align-items-center justify-content-center" style="min-height: 120px;">
								<div id="sigPreviewPlaceholder" class="text-muted small text-center px-2">
									เลือกไฟล์ภาพเพื่อดูตัวอย่างก่อนบันทึก
								</div>
								<img id="sigPreviewImg" src="" alt="ตัวอย่างลายเซ็นใหม่" class="d-none" style="max-height: 80px; max-width: 100%; object-fit: contain;">
								<div id="sigPreviewCaption" class="small text-dark mt-2 text-center d-none" style="font-size: 0.78rem; line-height: 1.3;">
									(<?= htmlspecialchars($full_name, ENT_QUOTES, 'UTF-8') ?>)
									<?php if ($posit !== ''): ?>
										<div class="text-muted"><?= htmlspecialchars($posit, ENT_QUOTES, 'UTF-8') ?></div>
									<?php endif; ?>
								</div>
							</div>
						</div>
					</div>
				</div>

				<!-- ข้อมูลไฟล์ที่เลือก / สถานะการตรวจสอบ -->
				<div id="sigFileStatus" class="small rounded-2 px-3 py-2 mb-3 d-none"></div>

				<form id="sigUploadForm" name="form2" method="post" action="<?= htmlspecialchars($sig_form_action, ENT_QUOTES, 'UTF-8') ?>" enctype="multipart/form-data">
					<div class="mb-3">
						<label for="filesw" class="form-label fw-semibold small text-secondary">เลือกไฟล์รูปลายเซ็น</label>
						<input name="filesw" type="file" id="filesw" class="form-control form-control-sm" accept="image/jpeg,image/png,image/gif,image/webp" required>
						<div class="form-text">
							รองรับไฟล์ภาพ JPG, PNG, GIF, WEBP ขนาดไม่เกิน <?= htmlspecialchars((string)$sig_max_kb, ENT_QUOTES, 'UTF-8') ?> KB (<?= number_format($sig_max_bytes) ?> bytes)
						</div>
					</div>

					<input name="idedit" type="hidden" id="idedit" value="<?= $uid ?>">
					<input name="update" type="hidden" id="update" value="1">

					<div class="d-flex flex-wrap justify-content-center gap-2">
						<button type="submit" id="sigSubmitBtn" name="Submit" class="btn btn-primary btn-sm px-4" disabled>
							บันทึกการแก้ไข
						</button>
						<button type="button" id="sigResetBtn" class="btn btn-outline-secondary btn-sm px-3" disabled>
							ล้างไฟล์ที่เลือก
						</button>
					</div>
				</form>
			<?php endif; ?>
		</div>
	</div>
</div>

<?php if ($sig_user && $uid > 0): ?>
<script>
(function () {
	var fileInput   = document.getElementById('filesw');
	var previewImg  = document.getElementById('sigPreviewImg');
	var placeholder = document.getElementById('sigPreviewPlaceholder');
	var caption     = document.getElementById('sigPreviewCaption');
	var badge       = document.getElementById('sigPreviewBadge');
	var statusBox   = document.getElementById('sigFileStatus');
	var submitBtn   = document.getElementById('sigSubmitBtn');
	var resetBtn    = document.getElementById('sigResetBtn');
	var maxBytes    = <?= $sig_max_bytes ?>;
	var allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

	if (!fileInput) return;

	function resetPreview(keepStatus) {
		previewImg.src = '';
		previewImg.classList.add('d-none');
		caption.classList.add('d-none');
		placeholder.classList.remove('d-none');
		badge.classList.add('d-none');
		submitBtn.disabled = true;
		if (!keepStatus) {
			statusBox.className = 'small rounded-2 px-3 py-2 mb-3 d-none';
			statusBox.textContent = '';
			resetBtn.disabled = true;
		}
	}

	function showError(msg) {
		resetPreview(true);
		statusBox.className = 'small rounded-2 px-3 py-2 mb-3 bg-danger-subtle text-danger border border-danger-subtle';
		statusBox.textContent = msg;
		resetBtn.disabled = false;
	}

	fileInput.addEventListener('change', function () {
		var file = fileInput.files && fileInput.files[0];
		if (!file) {
			resetPreview(false);
			return;
		}

		resetBtn.disabled = false;
		var sizeKB = (file.size / 1024).toFixed(1);
		var maxKB  = (maxBytes / 1024).toFixed(0);

		if (allowedTypes.indexOf(file.type) === -1) {
			showError('ชนิดไฟล์ไม่ถูกต้อง (' + (file.type || 'ไม่ทราบชนิด') + ') — กรุณาเลือกไฟล์ JPG, PNG, GIF หรือ WEBP');
			return;
		}

		if (file.size > maxBytes) {
			showError('ไฟล์ "' + file.name + '" มีขนาด ' + sizeKB + ' KB เกินขีดจำกัด ' + maxKB + ' KB กรุณาลดขนาดภาพก่อนอัปโหลด');
			return;
		}

		var reader = new FileReader();
		reader.onload = function (ev) {
			previewImg.onload = function () {
				var dims = (previewImg.naturalWidth && previewImg.naturalHeight)
					? (' • ' + previewImg.naturalWidth + ' × ' + previewImg.naturalHeight + ' px')
					: '';
				statusBox.className = 'small rounded-2 px-3 py-2 mb-3 bg-success-subtle text-success border border-success-subtle';
				statusBox.textContent = 'ไฟล์: ' + file.name + ' (' + sizeKB + ' KB / สูงสุด ' + maxKB + ' KB' + dims + ')';
				badge.classList.remove('d-none');
				submitBtn.disabled = false;
			};
			previewImg.onerror = function () {
				showError('ไม่สามารถอ่านไฟล์ภาพนี้ได้ กรุณาเลือกไฟล์ภาพที่ถูกต้อง');
			};
			previewImg.src = ev.target.result;
			previewImg.classList.remove('d-none');
			caption.classList.remove('d-none');
			placeholder.classList.add('d-none');
		};
		reader.onerror = function () {
			showError('เกิดข้อผิดพลาดในการอ่านไฟล์จากเครื่องของคุณ');
		};
		reader.readAsDataURL(file);
	});

	resetBtn.addEventListener('click', function () {
		fileInput.value = '';
		resetPreview(false);
	});
})();
</script>
<?php endif; ?>
