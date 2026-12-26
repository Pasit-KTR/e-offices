<?php
/**
 * Shared signature upload & interactive client-side adjustment widget.
 * Expects:
 * - $sig_form_action (string)
 * - $sig_user (array|null) with keys: id, category_name, posit
 * - $sig_upload_ok (bool)
 * - $sig_upload_msg (string, optional)
 * - $sig_upload_error (string)
 * - $sig_max_bytes (int, default 102400)
 * - $sig_current_layout (array|null, optional)
 */
if (!function_exists('mo_sig_layout_defaults')) {
	$__sig_h = __DIR__ . '/signature_layout.in.php';
	if (is_file($__sig_h)) require_once $__sig_h;
}

$sig_form_action    = isset($sig_form_action) ? (string)$sig_form_action : '';
$sig_user           = isset($sig_user) && is_array($sig_user) ? $sig_user : null;
$sig_upload_ok      = !empty($sig_upload_ok);
$sig_upload_msg     = isset($sig_upload_msg) ? trim((string)$sig_upload_msg) : '';
$sig_upload_error   = isset($sig_upload_error) ? (string)$sig_upload_error : '';
$sig_max_bytes      = isset($sig_max_bytes) && intval($sig_max_bytes) > 0 ? intval($sig_max_bytes) : (defined('MO_SIG_MAX_UPLOAD_BYTES') ? MO_SIG_MAX_UPLOAD_BYTES : 102400);
$sig_max_kb         = round($sig_max_bytes / 1024, 0);
$sig_max_input      = defined('MO_SIG_MAX_INPUT_BYTES') ? MO_SIG_MAX_INPUT_BYTES : 5242880;
$sig_max_input_mb   = round($sig_max_input / 1048576, 1);

$uid       = $sig_user ? intval($sig_user['id'] ?? 0) : 0;
$full_name = $sig_user ? trim((string)($sig_user['category_name'] ?? '')) : '';
$posit     = $sig_user ? trim((string)($sig_user['posit'] ?? '')) : '';

$sign_rel  = $uid > 0 ? ('laysen/' . $uid . '.jpg') : '';
if ($sign_rel !== '') {
	clearstatcache(true, $sign_rel);
}
$has_sign  = ($sign_rel !== '' && is_file($sign_rel));
$sign_src  = $has_sign ? ($sign_rel . '?v=' . @filemtime($sign_rel)) : '';

$cur_layout = (isset($sig_current_layout) && is_array($sig_current_layout))
	? mo_sig_layout_sanitize($sig_current_layout)
	: null;
$cur_layout_style = ($cur_layout && mo_sig_layout_has_visual_adjustment($cur_layout))
	? mo_sig_layout_build_style($cur_layout)
	: 'max-height: 85px; max-width: 100%; object-fit: contain;';
$cur_layout_has_overlap = ($cur_layout && intval($cur_layout['overlap_y'] ?? 0) > 0);
$cur_layout_json = json_encode($cur_layout ?: mo_sig_layout_defaults(), JSON_UNESCAPED_UNICODE);

$__font_cfg = function_exists('mo_fonts_load_config') ? mo_fonts_load_config() : array();
$__memo_font = trim((string)($__font_cfg['default_font'] ?? ''));
$__memo_font = str_replace(array("'", '"', ';', '<', '>'), '', $__memo_font);
$__saraban_stack = ($__memo_font !== '' ? "'{$__memo_font}', " : "") . "'TH Sarabun New', 'TH SarabunPSK', 'Sarabun', sans-serif";
?>
<style>
.sig-editor-container { max-width: 820px; }
.sig-doc-stage {
	position: relative;
	background: #ffffff;
	border: 1px solid #d7e0eb;
	border-radius: 0.5rem;
	padding: 14px 10px 18px;
	font-family: <?= $__saraban_stack ?>;
	font-size: 16pt;
	line-height: 1.15;
	color: #000000;
	overflow: hidden;
	min-height: 175px;
	display: flex;
	flex-direction: column;
	justify-content: center;
}
.sig-doc-stage--compact { min-height: 150px; padding: 10px 8px 14px; font-size: 13pt; }
.sig-doc-stage--compact .sig-doc-closing-row {
	padding-left: 0;
	text-align: center;
	font-size: 12pt;
}
.sig-doc-guide-line {
	position: absolute;
	top: 0;
	bottom: 0;
	left: 50%;
	border-left: 1.5px dashed rgba(37, 99, 235, 0.5);
	pointer-events: none;
	z-index: 1;
}
.sig-doc-closing-row {
	position: relative;
	z-index: 1;
	text-align: left;
	padding-left: 50%;
	min-height: 1.15em;
	margin-bottom: 4px;
	user-select: none;
	pointer-events: none;
	white-space: nowrap;
}
.sig-doc-img-slot {
	position: relative;
	text-align: center;
	line-height: 0;
	min-height: 12px;
}
.sig-doc-text-line {
	position: relative;
	z-index: 1;
	text-align: center;
	user-select: none;
	pointer-events: none;
	word-break: break-word;
}
.sig-drag-wrap {
	display: inline-block;
	vertical-align: bottom;
	position: relative;
	z-index: 2;
	cursor: move;
	touch-action: none;
	border: 1px dashed rgba(13, 110, 253, 0.45);
	border-radius: 3px;
	background: transparent;
	mix-blend-mode: multiply;
	transition: border-color 0.12s ease;
}
.sig-drag-wrap.no-blend {
	mix-blend-mode: normal;
}
.sig-drag-wrap:hover,
.sig-drag-wrap.is-active {
	border-color: rgba(13, 110, 253, 0.95);
	box-shadow: 0 0 0 2px rgba(13, 110, 253, 0.12);
}
.sig-drag-wrap img {
	display: block;
	width: 160px;
	height: auto;
	pointer-events: none;
	user-select: none;
	-webkit-user-drag: none;
}
.sig-resize-handle {
	position: absolute;
	right: -6px;
	bottom: -6px;
	width: 12px;
	height: 12px;
	background: #0d6efd;
	border: 2px solid #ffffff;
	border-radius: 50%;
	cursor: nwse-resize;
	box-shadow: 0 1px 3px rgba(0, 0, 0, 0.25);
	touch-action: none;
}
.sig-current-preview-img {
	display: inline-block;
	vertical-align: bottom;
	pointer-events: none;
}
.sig-controls-panel {
	background: #f8fafc;
	border: 1px solid #e2e8f0;
	border-radius: 0.5rem;
	padding: 0.75rem 0.9rem;
}
.sig-controls-panel.is-disabled {
	opacity: 0.55;
	pointer-events: none;
}
.sig-ctrl-label {
	font-size: 0.78rem;
	font-weight: 600;
	color: #334155;
	display: flex;
	align-items: center;
	justify-content: space-between;
	margin-bottom: 0.15rem;
}
.sig-ctrl-val {
	font-size: 0.74rem;
	font-weight: 600;
	color: #0d6efd;
	font-variant-numeric: tabular-nums;
}
.sig-range { width: 100%; height: 1.15rem; }
.sig-preset-btn {
	font-size: 0.74rem;
	padding: 0.2rem 0.5rem;
	line-height: 1.3;
}
.sig-hint-pill {
	display: inline-flex;
	align-items: center;
	gap: 4px;
	font-size: 0.72rem;
	color: #475569;
	background: #eef2ff;
	border: 1px solid #c7d2fe;
	border-radius: 999px;
	padding: 2px 8px;
}
</style>

<div class="container py-3 sig-editor-container">
	<div class="card border-0 shadow-sm rounded-3 overflow-hidden">
		<div class="card-header bg-white border-bottom py-2 px-3 d-flex align-items-center justify-content-between gap-2">
			<div>
				<h6 class="mb-0 fw-bold text-dark d-flex align-items-center gap-1">
					<svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" fill="currentColor" class="text-primary" viewBox="0 0 16 16" aria-hidden="true">
						<path d="M12.146.146a.5.5 0 0 1 .708 0l3 3a.5.5 0 0 1 0 .708l-10 10a.5.5 0 0 1-.168.11l-5 2a.5.5 0 0 1-.65-.65l2-5a.5.5 0 0 1 .11-.168zM11.207 2.5 13.5 4.793 14.793 3.5 12.5 1.207zm1.586 3L10.5 3.207 4 9.707V10h.5a.5.5 0 0 1 .5.5v.5h.5a.5.5 0 0 1 .5.5v.5h.293zm-9.761 5.175-.106.106-1.528 3.821 3.821-1.528.106-.106A.5.5 0 0 1 5 12.5V12h-.5a.5.5 0 0 1-.5-.5V11h-.5a.5.5 0 0 1-.468-.325"/>
					</svg>
					จัดการและปรับแต่งลายเซ็นดิจิทัล
				</h6>
				<?php if ($uid > 0): ?>
					<div class="text-muted small">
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

		<div class="card-body p-3">
			<?php if ($sig_upload_ok): ?>
				<div class="alert alert-success py-2 px-3 small mb-3" role="alert">
					<strong><?= htmlspecialchars($sig_upload_msg !== '' ? $sig_upload_msg : 'บันทึกลายเซ็นเรียบร้อยแล้ว', ENT_QUOTES, 'UTF-8') ?></strong>
					— เมื่อปิดหน้าต่างนี้ กรุณารีเฟรซหน้าข้อมูลบุคลากร (กด F5 หรือ Ctrl+F5)
					<div class="text-muted mt-1" style="font-size:0.75rem;">
						เอกสารที่แสดงลายเซ็นปัจจุบันจะอัปเดตตามตำแหน่งใหม่ทันที (เอกสารเก่าที่สร้าง Snapshot ไว้แล้วจะคงรูปแบบ ณ วันที่ลงนาม)
					</div>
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
					<div class="col-12 col-md-5">
						<div class="border rounded-3 bg-light p-2 h-100 d-flex flex-column">
							<div class="small fw-semibold text-secondary mb-2 text-center d-flex align-items-center justify-content-center gap-2">
								<span>ลายเซ็นปัจจุบัน</span>
								<?php if ($cur_layout && mo_sig_layout_has_visual_adjustment($cur_layout)): ?>
									<span class="badge bg-info-subtle text-primary-emphasis border border-info-subtle" style="font-size:0.68rem;">
										<?= $cur_layout_has_overlap ? ('ทับชื่อ ' . intval($cur_layout['overlap_y']) . 'px') : 'ปรับขนาดแล้ว' ?>
									</span>
								<?php endif; ?>
							</div>
							<div class="sig-doc-stage sig-doc-stage--compact flex-grow-1">
								<?php if ($has_sign): ?>
									<div class="sig-doc-closing-row">ขอแสดงความนับถือ</div>
									<div class="sig-doc-img-slot">
										<img id="sigCurrentImg" data-sig-raw="1" src="<?= htmlspecialchars($sign_src, ENT_QUOTES, 'UTF-8') ?>" alt="ลายเซ็นปัจจุบัน" class="sig-current-preview-img" style="<?= htmlspecialchars($cur_layout_style, ENT_QUOTES, 'UTF-8') ?>">
									</div>
									<div class="sig-doc-text-line">(<?= htmlspecialchars($full_name, ENT_QUOTES, 'UTF-8') ?>)</div>
									<?php if ($posit !== ''): ?>
										<div class="sig-doc-text-line"><?= htmlspecialchars($posit, ENT_QUOTES, 'UTF-8') ?></div>
									<?php endif; ?>
								<?php else: ?>
									<div class="text-center text-muted small" style="font-family: system-ui, sans-serif; font-size: 0.85rem;">
										ยังไม่มีลายเซ็นในระบบ
									</div>
								<?php endif; ?>
							</div>
							<?php if ($has_sign): ?>
								<div class="mt-2 text-center">
									<button type="button" id="sigEditExistingBtn" class="btn btn-outline-primary btn-sm w-100">
										ปรับแต่งลายเซ็นปัจจุบัน
									</button>
								</div>
							<?php endif; ?>
						</div>
					</div>

					<!-- ตัวอย่างและปรับแต่งลายเซ็นใหม่ -->
					<div class="col-12 col-md-7">
						<div class="border rounded-3 bg-light p-2 h-100 d-flex flex-column">
							<div class="small fw-semibold text-primary mb-2 d-flex align-items-center justify-content-between gap-2 px-1">
								<span>ตัวอย่างลายเซ็นใหม่ (เทียบแบบหนังสือราชการ)</span>
								<span id="sigPreviewBadge" class="badge bg-success d-none">พร้อมบันทึก</span>
							</div>

							<div id="sigStage" class="sig-doc-stage flex-grow-1">
								<div id="sigGuideLine" class="sig-doc-guide-line"></div>
								<div id="sigClosingRow" class="sig-doc-closing-row">ขอแสดงความนับถือ</div>
								<div id="sigPreviewImgSlot" class="sig-doc-img-slot">
									<div id="sigPreviewPlaceholder" class="text-muted text-center py-3" style="font-family: system-ui, sans-serif; font-size: 0.82rem; line-height: 1.4;">
										เลือกไฟล์รูปลายเซ็นด้านล่าง<br>หรือกด <strong>“ปรับแต่งลายเซ็นปัจจุบัน”</strong><br>เพื่อลาก ย่อ/ขยาย และวางทับชื่อได้ทันที
									</div>
									<div id="sigPreviewWrap" class="sig-drag-wrap d-none" title="ลากเพื่อย้ายตำแหน่ง • ลากมุมขวาล่างเพื่อย่อ/ขยาย">
										<img id="sigPreviewImg" data-sig-raw="1" src="" alt="ตัวอย่างลายเซ็นใหม่" draggable="false">
										<span id="sigResizeHandle" class="sig-resize-handle" title="ลากเพื่อย่อ/ขยาย"></span>
									</div>
								</div>
								<div id="sigNameLine" class="sig-doc-text-line">(<?= htmlspecialchars($full_name, ENT_QUOTES, 'UTF-8') ?>)</div>
								<?php if ($posit !== ''): ?>
									<div id="sigPositLine" class="sig-doc-text-line"><?= htmlspecialchars($posit, ENT_QUOTES, 'UTF-8') ?></div>
								<?php endif; ?>
							</div>

							<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-2 px-1">
								<span class="sig-hint-pill">
									ลากลายเซ็นในกรอบเพื่อเลื่อนทับชื่อ • ลากจุดมุมขวาล่างเพื่อย่อ/ขยาย
								</span>
								<div class="form-check form-check-inline mb-0 small">
									<input class="form-check-input" type="checkbox" id="sigShowClosingChk" checked>
									<label class="form-check-label text-secondary" for="sigShowClosingChk" style="font-size:0.75rem;">แสดง “ขอแสดงความนับถือ” & เส้นแนว</label>
								</div>
							</div>
						</div>
					</div>
				</div>

				<!-- แผงเครื่องมือปรับแต่ง -->
				<div id="sigControlsPanel" class="sig-controls-panel is-disabled mb-3">
					<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2 pb-2 border-bottom">
						<div class="d-flex flex-wrap align-items-center gap-1">
							<span class="small fw-semibold text-secondary me-1" style="font-size:0.75rem;">ตำแหน่งด่วน:</span>
							<button type="button" class="btn btn-outline-secondary btn-sm sig-preset-btn" data-preset="above">เหนือชื่อ (ปกติ)</button>
							<button type="button" class="btn btn-outline-primary btn-sm sig-preset-btn" data-preset="overlap_name">ทับชื่อ</button>
							<button type="button" class="btn btn-outline-primary btn-sm sig-preset-btn fw-semibold" data-preset="overlap_full">ทับชื่อ-ตำแหน่ง</button>
							<button type="button" class="btn btn-outline-secondary btn-sm sig-preset-btn" data-preset="reset">รีเซ็ตตำแหน่ง</button>
						</div>
						<div class="d-flex flex-wrap align-items-center gap-1">
							<button type="button" id="sigAutoTrimBtn" class="btn btn-outline-dark btn-sm sig-preset-btn">✂️ ตัดขอบขาวอัตโนมัติ</button>
							<button type="button" id="sigRestoreImgBtn" class="btn btn-outline-secondary btn-sm sig-preset-btn">↺ คืนภาพเดิม</button>
						</div>
					</div>

					<div class="row g-2">
						<div class="col-6 col-md-3">
							<label class="sig-ctrl-label" for="sigWidthRange">
								<span>ขนาด (ย่อ/ขยาย)</span>
								<span id="sigWidthVal" class="sig-ctrl-val">160 px</span>
							</label>
							<div class="d-flex align-items-center gap-1">
								<button type="button" id="sigShrinkBtn" class="btn btn-light border btn-sm py-0 px-2" title="ย่อ">−</button>
								<input type="range" id="sigWidthRange" class="form-range sig-range" min="50" max="360" step="2" value="160">
								<button type="button" id="sigGrowBtn" class="btn btn-light border btn-sm py-0 px-2" title="ขยาย">+</button>
							</div>
						</div>

						<div class="col-6 col-md-3">
							<label class="sig-ctrl-label" for="sigOverlapRange">
								<span>เลื่อนลงทับชื่อ</span>
								<span id="sigOverlapVal" class="sig-ctrl-val">0 px</span>
							</label>
							<input type="range" id="sigOverlapRange" class="form-range sig-range" min="-30" max="120" step="1" value="0">
						</div>

						<div class="col-6 col-md-3">
							<label class="sig-ctrl-label" for="sigMarginTopRange">
								<span>ระยะห่างด้านบน</span>
								<span id="sigMarginTopVal" class="sig-ctrl-val">4 px</span>
							</label>
							<input type="range" id="sigMarginTopRange" class="form-range sig-range" min="-30" max="60" step="1" value="4">
						</div>

						<div class="col-6 col-md-3">
							<label class="sig-ctrl-label" for="sigOffsetXRange">
								<span>ซ้าย / ขวา</span>
								<span id="sigOffsetXVal" class="sig-ctrl-val">0 px</span>
							</label>
							<input type="range" id="sigOffsetXRange" class="form-range sig-range" min="-100" max="100" step="1" value="0">
						</div>

						<div class="col-12 col-md-4">
							<label class="sig-ctrl-label" for="sigRotateRange">
								<span>หมุนเอียง</span>
								<span id="sigRotateVal" class="sig-ctrl-val">0°</span>
							</label>
							<input type="range" id="sigRotateRange" class="form-range sig-range" min="-25" max="25" step="0.5" value="0">
						</div>

						<div class="col-12 col-md-4 d-flex flex-column justify-content-center">
							<div class="form-check form-switch mb-1">
								<input class="form-check-input" type="checkbox" id="sigRemoveBgChk" checked>
								<label class="form-check-label small fw-semibold text-secondary" for="sigRemoveBgChk" style="font-size:0.77rem;">
									ลบพื้นหลังขาวให้โปร่งใส
								</label>
							</div>
							<div class="form-check form-switch mb-0">
								<input class="form-check-input" type="checkbox" id="sigBlendChk" checked>
								<label class="form-check-label small text-secondary" for="sigBlendChk" style="font-size:0.75rem;">
									โหมดทับตัวอักษรชัดเจน (Multiply)
								</label>
							</div>
						</div>

						<div class="col-12 col-md-4">
							<label class="sig-ctrl-label" for="sigThresholdRange">
								<span>ความไวลบพื้นหลังขาว</span>
								<span id="sigThresholdVal" class="sig-ctrl-val">225</span>
							</label>
							<input type="range" id="sigThresholdRange" class="form-range sig-range" min="150" max="250" step="1" value="225">
						</div>
					</div>
				</div>

				<!-- ข้อมูลไฟล์ที่เลือก / สถานะการตรวจสอบ -->
				<div id="sigFileStatus" class="small rounded-2 px-3 py-2 mb-3 d-none"></div>

				<form id="sigUploadForm" name="form2" method="post" action="<?= htmlspecialchars($sig_form_action, ENT_QUOTES, 'UTF-8') ?>" enctype="multipart/form-data">
					<div class="mb-3">
						<label for="filesw" class="form-label fw-semibold small text-secondary mb-1">เลือกไฟล์รูปลายเซ็นใหม่</label>
						<input name="filesw" type="file" id="filesw" class="form-control form-control-sm" accept="image/jpeg,image/png,image/gif,image/webp">
						<div class="form-text" style="font-size:0.76rem;">
							เลือกภาพจากเครื่องได้ถึง <?= htmlspecialchars((string)$sig_max_input_mb, ENT_QUOTES, 'UTF-8') ?> MB (JPG, PNG, GIF, WEBP) — ระบบจะตัดขอบ/ลบพื้นหลังขาว และบีบอัดให้อัตโนมัติไม่เกิน <?= htmlspecialchars((string)$sig_max_kb, ENT_QUOTES, 'UTF-8') ?> KB ก่อนบันทึก
						</div>
					</div>

					<input name="idedit" type="hidden" id="idedit" value="<?= $uid ?>">
					<input name="update" type="hidden" id="update" value="1">
					<input name="sig_layout_only" type="hidden" id="sigLayoutOnly" value="0">
					<input name="sig_layout_json" type="hidden" id="sigLayoutJson" value="">

					<div class="d-flex flex-wrap justify-content-center gap-2">
						<button type="submit" id="sigSubmitBtn" name="Submit" class="btn btn-primary btn-sm px-4" disabled>
							บันทึกการแก้ไข
						</button>
						<button type="button" id="sigResetBtn" class="btn btn-outline-secondary btn-sm px-3" disabled>
							ล้างค่าที่เลือก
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
	// ขยายหน้าต่าง popup อัตโนมัติถ้าเปิดมาจากลิงก์แคชเดิมที่ยังเล็กอยู่
	try {
		if (window.opener && window.innerWidth < 760) {
			var tw = Math.min(860, (screen.availWidth || 1024) - 40);
			var th = Math.min(780, (screen.availHeight || 820) - 40);
			window.resizeTo(tw, th);
		}
	} catch (e) {}

	var form           = document.getElementById('sigUploadForm');
	var fileInput      = document.getElementById('filesw');
	var editExistBtn   = document.getElementById('sigEditExistingBtn');
	var currentImgEl   = document.getElementById('sigCurrentImg');
	var stage          = document.getElementById('sigStage');
	var guideLine      = document.getElementById('sigGuideLine');
	var closingRow     = document.getElementById('sigClosingRow');
	var previewWrap    = document.getElementById('sigPreviewWrap');
	var previewImg     = document.getElementById('sigPreviewImg');
	var resizeHandle   = document.getElementById('sigResizeHandle');
	var placeholder    = document.getElementById('sigPreviewPlaceholder');
	var badge          = document.getElementById('sigPreviewBadge');
	var controlsPanel  = document.getElementById('sigControlsPanel');
	var statusBox      = document.getElementById('sigFileStatus');
	var submitBtn      = document.getElementById('sigSubmitBtn');
	var resetBtn       = document.getElementById('sigResetBtn');
	var layoutOnlyInp  = document.getElementById('sigLayoutOnly');
	var layoutJsonInp  = document.getElementById('sigLayoutJson');

	var widthRange     = document.getElementById('sigWidthRange');
	var widthVal       = document.getElementById('sigWidthVal');
	var shrinkBtn      = document.getElementById('sigShrinkBtn');
	var growBtn        = document.getElementById('sigGrowBtn');
	var overlapRange   = document.getElementById('sigOverlapRange');
	var overlapVal     = document.getElementById('sigOverlapVal');
	var marginTopRange = document.getElementById('sigMarginTopRange');
	var marginTopVal   = document.getElementById('sigMarginTopVal');
	var offsetXRange   = document.getElementById('sigOffsetXRange');
	var offsetXVal     = document.getElementById('sigOffsetXVal');
	var rotateRange    = document.getElementById('sigRotateRange');
	var rotateVal      = document.getElementById('sigRotateVal');
	var removeBgChk    = document.getElementById('sigRemoveBgChk');
	var blendChk       = document.getElementById('sigBlendChk');
	var thresholdRange = document.getElementById('sigThresholdRange');
	var thresholdVal   = document.getElementById('sigThresholdVal');
	var showClosingChk = document.getElementById('sigShowClosingChk');
	var autoTrimBtn    = document.getElementById('sigAutoTrimBtn');
	var restoreImgBtn  = document.getElementById('sigRestoreImgBtn');
	var presetBtns     = document.querySelectorAll('[data-preset]');

	if (!form || !fileInput) return;

	var maxOutputBytes = <?= intval($sig_max_bytes) ?>;
	var maxInputBytes  = <?= intval($sig_max_input) ?>;
	var allowedTypes   = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
	var savedLayout    = <?= $cur_layout_json ?> || {};

	var baseCanvas = document.createElement('canvas');
	var procCanvas = document.createElement('canvas');
	var hasLoaded  = false;
	var editingExisting = false;
	var pixelsDirty = false;
	var autoTrimActive = false;
	var origFileName = '';
	var origFileSize = 0;
	var defaultWidthPx = 160;
	var procNaturalW = 160;
	var procNaturalH = 80;
	var estimateTimer = null;
	var isSubmitting = false;

	var state = {
		widthPx: 160,
		marginTopPx: 4,
		overlapY: 0,
		offsetX: 0,
		rotateDeg: 0,
		removeBg: true,
		bgThreshold: 225,
		blendMultiply: true,
		showClosing: true
	};

	function clamp(v, min, max) {
		v = Number(v);
		if (!isFinite(v)) return min;
		return Math.max(min, Math.min(max, v));
	}

	function syncClosingGuide() {
		var on = !!state.showClosing;
		closingRow.classList.toggle('d-none', !on);
		guideLine.classList.toggle('d-none', !on);
		showClosingChk.checked = on;
	}

	function updateStatusText(extraSizeText, typeClass) {
		if (!hasLoaded) return;
		var modeLabel = editingExisting
			? (pixelsDirty ? 'ปรับแต่งภาพลายเซ็นเดิม' : 'ปรับตำแหน่ง/ขนาดลายเซ็นเดิม')
			: ('ไฟล์ต้นฉบับ: ' + (origFileName || 'ภาพลายเซ็น') + ' (' + (origFileSize / 1024).toFixed(1) + ' KB)');
		var dims = procNaturalW + '×' + procNaturalH + ' px';
		statusBox.className = 'small rounded-2 px-3 py-2 mb-3 ' + (typeClass || 'bg-success-subtle text-success border border-success-subtle');
		statusBox.textContent = modeLabel + ' • ขนาดภาพที่ปรับแล้ว ' + dims + (extraSizeText ? (' • ' + extraSizeText) : '');
	}

	function showError(msg) {
		statusBox.className = 'small rounded-2 px-3 py-2 mb-3 bg-danger-subtle text-danger border border-danger-subtle';
		statusBox.textContent = msg;
		resetBtn.disabled = false;
	}

	function renderedHeight() {
		if (procNaturalW <= 0 || procNaturalH <= 0) return 80;
		return Math.max(16, Math.round(state.widthPx * (procNaturalH / procNaturalW)));
	}

	function applyVisualLayout() {
		var w = Math.round(clamp(state.widthPx, 50, 360));
		var h = renderedHeight();
		var mt = Math.round(clamp(state.marginTopPx, -30, 60));
		var ovRaw = Math.round(clamp(state.overlapY, -30, 120));
		var ovEff = ovRaw > 0 ? Math.min(ovRaw, Math.max(0, h - 4)) : ovRaw;
		var ox = Math.round(clamp(state.offsetX, -100, 100));

		state.widthPx = w;
		state.marginTopPx = mt;
		state.overlapY = ovRaw;
		state.offsetX = ox;

		previewImg.style.width = w + 'px';
		previewImg.style.height = 'auto';
		previewWrap.style.marginTop = mt + 'px';
		previewWrap.style.marginBottom = (-ovEff) + 'px';
		previewWrap.style.transform = 'translateX(' + ox + 'px)';
		previewWrap.classList.toggle('no-blend', !state.blendMultiply);

		widthRange.value = w;
		widthVal.textContent = w + ' px';
		overlapRange.value = ovRaw;
		overlapVal.textContent = ovRaw > 0 ? ('ทับ ' + ovEff + ' px') : (ovRaw < 0 ? ('ห่าง ' + Math.abs(ovRaw) + ' px') : '0 px');
		marginTopRange.value = mt;
		marginTopVal.textContent = mt + ' px';
		offsetXRange.value = ox;
		offsetXVal.textContent = ox === 0 ? 'กึ่งกลาง' : (ox > 0 ? ('ขวา +' + ox + ' px') : ('ซ้าย ' + ox + ' px'));
		rotateRange.value = state.rotateDeg;
		rotateVal.textContent = state.rotateDeg + '°';
		removeBgChk.checked = state.removeBg;
		blendChk.checked = state.blendMultiply;
		thresholdRange.value = state.bgThreshold;
		thresholdVal.textContent = String(state.bgThreshold);
		thresholdRange.disabled = !state.removeBg;

		syncClosingGuide();
	}

	function scheduleSizeEstimate() {
		clearTimeout(estimateTimer);
		estimateTimer = setTimeout(function () {
			if (!hasLoaded || !procCanvas.width) return;
			if (editingExisting && !pixelsDirty) {
				updateStatusText('ไม่เปลี่ยนแปลงพิกเซลภาพเดิม (บันทึกเฉพาะตำแหน่ง/ขนาด)', 'bg-info-subtle text-primary-emphasis border border-info-subtle');
				return;
			}
			exportOptimizedBlob(function (blob, formatLabel) {
				if (!blob) return;
				var kb = (blob.size / 1024).toFixed(1);
				var maxKB = Math.round(maxOutputBytes / 1024);
				updateStatusText('ไฟล์ที่จะบันทึก: ' + formatLabel + ' ' + kb + ' KB / ' + maxKB + ' KB');
			});
		}, 180);
	}

	function processImagePipeline() {
		if (!baseCanvas.width || !baseCanvas.height) return;

		var rad = (state.rotateDeg * Math.PI) / 180;
		var absCos = Math.abs(Math.cos(rad));
		var absSin = Math.abs(Math.sin(rad));
		var bw = baseCanvas.width;
		var bh = baseCanvas.height;
		var rw = Math.max(1, Math.ceil(bw * absCos + bh * absSin));
		var rh = Math.max(1, Math.ceil(bw * absSin + bh * absCos));

		var work = document.createElement('canvas');
		work.width = rw;
		work.height = rh;
		var wctx = work.getContext('2d', { willReadFrequently: true });
		if (!wctx) return;

		if (!state.removeBg) {
			wctx.fillStyle = '#ffffff';
			wctx.fillRect(0, 0, rw, rh);
		}
		wctx.save();
		wctx.translate(rw / 2, rh / 2);
		wctx.rotate(rad);
		wctx.drawImage(baseCanvas, -bw / 2, -bh / 2);
		wctx.restore();

		var imgData = wctx.getImageData(0, 0, rw, rh);
		var d = imgData.data;

		if (state.removeBg) {
			var thr = state.bgThreshold;
			var feather = 42;
			var lo = thr - feather;
			for (var i = 0; i < d.length; i += 4) {
				var a = d[i + 3];
				if (a === 0) continue;
				var r = d[i], g = d[i + 1], b = d[i + 2];
				var maxC = r > g ? (r > b ? r : b) : (g > b ? g : b);
				var minC = r < g ? (r < b ? r : b) : (g < b ? g : b);
				var sat = maxC - minC;
				var lum = 0.299 * r + 0.587 * g + 0.114 * b;
				// คงสีหมึกน้ำเงิน/ดำให้เข้มชัด ลบเฉพาะพื้นหลังกระดาษขาว/เทาอ่อน พร้อม feather ให้ขอบเส้นเรียบ
				if (lum >= thr && sat < 40) {
					d[i + 3] = 0;
				} else if (lum >= lo && sat < 50) {
					var factor = (thr - lum) / feather;
					d[i + 3] = Math.round(a * Math.max(0, Math.min(1, factor)));
				}
			}
			wctx.putImageData(imgData, 0, 0);
		}

		var sx = 0, sy = 0, sw = rw, sh = rh;
		if (autoTrimActive) {
			var minX = rw, minY = rh, maxX = -1, maxY = -1;
			for (var y = 0; y < rh; y++) {
				var rowOff = y * rw * 4;
				for (var x = 0; x < rw; x++) {
					var idx = rowOff + x * 4;
					var pa = d[idx + 3];
					var keep = false;
					if (state.removeBg) {
						keep = (pa > 18);
					} else {
						var pl = 0.299 * d[idx] + 0.587 * d[idx + 1] + 0.114 * d[idx + 2];
						keep = (pa > 18 && pl < 242);
					}
					if (keep) {
						if (x < minX) minX = x;
						if (x > maxX) maxX = x;
						if (y < minY) minY = y;
						if (y > maxY) maxY = y;
					}
				}
			}
			if (maxX >= minX && maxY >= minY) {
				var pad = 8;
				sx = Math.max(0, minX - pad);
				sy = Math.max(0, minY - pad);
				sw = Math.min(rw - sx, (maxX - minX + 1) + pad * 2);
				sh = Math.min(rh - sy, (maxY - minY + 1) + pad * 2);
			}
		}

		var capW = 600, capH = 450;
		var scale = Math.min(1, capW / Math.max(1, sw), capH / Math.max(1, sh));
		var fw = Math.max(1, Math.round(sw * scale));
		var fh = Math.max(1, Math.round(sh * scale));

		procCanvas.width = fw;
		procCanvas.height = fh;
		var pctx = procCanvas.getContext('2d');
		pctx.clearRect(0, 0, fw, fh);
		pctx.drawImage(work, sx, sy, sw, sh, 0, 0, fw, fh);

		procNaturalW = fw;
		procNaturalH = fh;
		previewImg.src = procCanvas.toDataURL('image/png');
		applyVisualLayout();
		scheduleSizeEstimate();
	}

	function renderCanvasResized(srcCanvas, maxW, maxH, asJpeg, quality, cb) {
		var ratio = Math.min(1, maxW / Math.max(1, srcCanvas.width), maxH / Math.max(1, srcCanvas.height));
		var tw = Math.max(1, Math.round(srcCanvas.width * ratio));
		var th = Math.max(1, Math.round(srcCanvas.height * ratio));
		var out = document.createElement('canvas');
		out.width = tw;
		out.height = th;
		var ctx = out.getContext('2d');
		if (asJpeg) {
			ctx.fillStyle = '#ffffff';
			ctx.fillRect(0, 0, tw, th);
		}
		ctx.drawImage(srcCanvas, 0, 0, tw, th);
		out.toBlob(function (blob) { cb(blob); }, asJpeg ? 'image/jpeg' : 'image/png', quality);
	}

	function exportOptimizedBlob(done) {
		var preferJpeg = !state.removeBg;
		var attempts = preferJpeg
			? [
				{ maxW: 600, maxH: 450, jpeg: true, q: 0.90, label: 'JPEG' },
				{ maxW: 480, maxH: 360, jpeg: true, q: 0.82, label: 'JPEG' },
				{ maxW: 380, maxH: 280, jpeg: true, q: 0.72, label: 'JPEG' }
			]
			: [
				{ maxW: 600, maxH: 450, jpeg: false, q: 1.0, label: 'PNG โปร่งใส' },
				{ maxW: 460, maxH: 345, jpeg: false, q: 1.0, label: 'PNG โปร่งใส' },
				{ maxW: 360, maxH: 270, jpeg: false, q: 1.0, label: 'PNG โปร่งใส' },
				{ maxW: 290, maxH: 220, jpeg: false, q: 1.0, label: 'PNG โปร่งใส' },
				{ maxW: 440, maxH: 330, jpeg: true,  q: 0.82, label: 'JPEG (บีบอัดอัตโนมัติ)' },
				{ maxW: 340, maxH: 255, jpeg: true,  q: 0.72, label: 'JPEG (บีบอัดอัตโนมัติ)' }
			];

		var idx = 0;
		function next() {
			if (idx >= attempts.length) {
				done(null, '');
				return;
			}
			var a = attempts[idx++];
			renderCanvasResized(procCanvas, a.maxW, a.maxH, a.jpeg, a.q, function (blob) {
				if (blob && blob.size <= maxOutputBytes) {
					done(blob, a.label);
				} else if (idx >= attempts.length) {
					done(blob, a.label);
				} else {
					next();
				}
			});
		}
		next();
	}

	function loadImageToEditor(imgEl, isExisting) {
		var nw = imgEl.naturalWidth || 160;
		var nh = imgEl.naturalHeight || 80;
		var cap = 900;
		var ratio = Math.min(1, cap / Math.max(nw, nh));
		baseCanvas.width = Math.max(1, Math.round(nw * ratio));
		baseCanvas.height = Math.max(1, Math.round(nh * ratio));
		var bctx = baseCanvas.getContext('2d');
		bctx.clearRect(0, 0, baseCanvas.width, baseCanvas.height);
		bctx.drawImage(imgEl, 0, 0, baseCanvas.width, baseCanvas.height);

		hasLoaded = true;
		editingExisting = !!isExisting;
		pixelsDirty = !isExisting;
		autoTrimActive = false;

		if (isExisting && savedLayout && typeof savedLayout === 'object') {
			state.widthPx = (savedLayout.width_px && savedLayout.width_px >= 50)
				? Number(savedLayout.width_px)
				: clamp(Math.round(nw), 110, 220);
			state.marginTopPx = isFinite(Number(savedLayout.margin_top_px)) ? Number(savedLayout.margin_top_px) : 4;
			state.overlapY = isFinite(Number(savedLayout.overlap_y)) ? Number(savedLayout.overlap_y) : 0;
			state.offsetX = isFinite(Number(savedLayout.offset_x)) ? Number(savedLayout.offset_x) : 0;
			state.rotateDeg = 0; // saved image already contains rotation
			state.removeBg = savedLayout.remove_bg !== undefined ? !!savedLayout.remove_bg : true;
			state.bgThreshold = savedLayout.bg_threshold ? clamp(savedLayout.bg_threshold, 150, 250) : 225;
			state.blendMultiply = savedLayout.blend_multiply !== undefined ? !!savedLayout.blend_multiply : true;
			state.showClosing = savedLayout.show_closing !== undefined ? !!savedLayout.show_closing : true;
			defaultWidthPx = state.widthPx;
			procCanvas.width = Math.min(600, baseCanvas.width);
			procCanvas.height = Math.max(1, Math.round(baseCanvas.height * (procCanvas.width / baseCanvas.width)));
			var pctx = procCanvas.getContext('2d');
			pctx.clearRect(0, 0, procCanvas.width, procCanvas.height);
			pctx.drawImage(baseCanvas, 0, 0, procCanvas.width, procCanvas.height);
			procNaturalW = procCanvas.width;
			procNaturalH = procCanvas.height;
			previewImg.src = imgEl.src;
		} else {
			defaultWidthPx = clamp(Math.round(nw > 260 ? 175 : Math.max(120, nw)), 110, 220);
			state.widthPx = defaultWidthPx;
			state.marginTopPx = 4;
			state.overlapY = 0;
			state.offsetX = 0;
			state.rotateDeg = 0;
			state.removeBg = true;
			state.bgThreshold = 225;
			state.blendMultiply = true;
			state.showClosing = true;
			// ถ้าภาพใหม่ใหญ่ (เช่น ถ่ายจากมือถือ) ให้ตัดขอบขาวอัตโนมัติทันทีเพื่อความสวยคม
			if (Math.max(nw, nh) >= 320) {
				autoTrimActive = true;
			}
			processImagePipeline();
		}

		placeholder.classList.add('d-none');
		previewWrap.classList.remove('d-none');
		controlsPanel.classList.remove('is-disabled');
		badge.classList.remove('d-none');
		submitBtn.disabled = false;
		resetBtn.disabled = false;
		applyVisualLayout();
		scheduleSizeEstimate();
	}

	function resetAll() {
		fileInput.value = '';
		hasLoaded = false;
		editingExisting = false;
		pixelsDirty = false;
		autoTrimActive = false;
		origFileName = '';
		origFileSize = 0;
		previewImg.src = '';
		previewWrap.classList.add('d-none');
		placeholder.classList.remove('d-none');
		controlsPanel.classList.add('is-disabled');
		badge.classList.add('d-none');
		statusBox.className = 'small rounded-2 px-3 py-2 mb-3 d-none';
		statusBox.textContent = '';
		submitBtn.disabled = true;
		resetBtn.disabled = true;
		layoutOnlyInp.value = '0';
		layoutJsonInp.value = '';
	}

	fileInput.addEventListener('change', function () {
		var file = fileInput.files && fileInput.files[0];
		if (!file) {
			resetAll();
			return;
		}
		if (allowedTypes.indexOf(file.type) === -1) {
			resetAll();
			showError('ชนิดไฟล์ไม่ถูกต้อง (' + (file.type || 'ไม่ทราบชนิด') + ') — กรุณาเลือกไฟล์ JPG, PNG, GIF หรือ WEBP');
			return;
		}
		if (file.size > maxInputBytes) {
			resetAll();
			showError('ไฟล์ "' + file.name + '" มีขนาด ' + (file.size / 1048576).toFixed(2) + ' MB เกินขีดจำกัด ' + (maxInputBytes / 1048576).toFixed(1) + ' MB');
			return;
		}
		origFileName = file.name;
		origFileSize = file.size;

		var reader = new FileReader();
		reader.onload = function (ev) {
			var tmp = new Image();
			tmp.onload = function () {
				loadImageToEditor(tmp, false);
			};
			tmp.onerror = function () {
				resetAll();
				showError('ไม่สามารถอ่านไฟล์ภาพนี้ได้ กรุณาเลือกไฟล์ภาพที่ถูกต้อง');
			};
			tmp.src = ev.target.result;
		};
		reader.onerror = function () {
			resetAll();
			showError('เกิดข้อผิดพลาดในการอ่านไฟล์จากเครื่องของคุณ');
		};
		reader.readAsDataURL(file);
	});

	if (editExistBtn && currentImgEl) {
		editExistBtn.addEventListener('click', function () {
			var tmp = new Image();
			tmp.onload = function () {
				fileInput.value = '';
				origFileName = '';
				origFileSize = 0;
				loadImageToEditor(tmp, true);
			};
			tmp.onerror = function () {
				showError('ไม่สามารถโหลดรูปลายเซ็นปัจจุบันเพื่อนำมาปรับแต่งได้');
			};
			tmp.src = currentImgEl.src;
		});
	}

	resetBtn.addEventListener('click', resetAll);

	// Sliders & controls
	widthRange.addEventListener('input', function () {
		state.widthPx = Number(widthRange.value);
		applyVisualLayout();
	});
	shrinkBtn.addEventListener('click', function () {
		if (!hasLoaded) return;
		state.widthPx = clamp(state.widthPx - 12, 50, 360);
		applyVisualLayout();
	});
	growBtn.addEventListener('click', function () {
		if (!hasLoaded) return;
		state.widthPx = clamp(state.widthPx + 12, 50, 360);
		applyVisualLayout();
	});
	overlapRange.addEventListener('input', function () {
		state.overlapY = Number(overlapRange.value);
		applyVisualLayout();
	});
	marginTopRange.addEventListener('input', function () {
		state.marginTopPx = Number(marginTopRange.value);
		applyVisualLayout();
	});
	offsetXRange.addEventListener('input', function () {
		state.offsetX = Number(offsetXRange.value);
		applyVisualLayout();
	});
	rotateRange.addEventListener('input', function () {
		if (!hasLoaded) return;
		state.rotateDeg = Number(rotateRange.value);
		pixelsDirty = true;
		processImagePipeline();
	});
	removeBgChk.addEventListener('change', function () {
		if (!hasLoaded) return;
		state.removeBg = !!removeBgChk.checked;
		pixelsDirty = true;
		processImagePipeline();
	});
	thresholdRange.addEventListener('input', function () {
		if (!hasLoaded) return;
		state.bgThreshold = Number(thresholdRange.value);
		pixelsDirty = true;
		processImagePipeline();
	});
	blendChk.addEventListener('change', function () {
		state.blendMultiply = !!blendChk.checked;
		applyVisualLayout();
	});
	showClosingChk.addEventListener('change', function () {
		state.showClosing = !!showClosingChk.checked;
		syncClosingGuide();
	});

	autoTrimBtn.addEventListener('click', function () {
		if (!hasLoaded) return;
		autoTrimActive = true;
		pixelsDirty = true;
		processImagePipeline();
	});
	restoreImgBtn.addEventListener('click', function () {
		if (!hasLoaded) return;
		autoTrimActive = false;
		state.rotateDeg = 0;
		if (editingExisting) {
			pixelsDirty = false;
			procCanvas.width = Math.min(600, baseCanvas.width);
			procCanvas.height = Math.max(1, Math.round(baseCanvas.height * (procCanvas.width / baseCanvas.width)));
			var pctx = procCanvas.getContext('2d');
			pctx.clearRect(0, 0, procCanvas.width, procCanvas.height);
			pctx.drawImage(baseCanvas, 0, 0, procCanvas.width, procCanvas.height);
			procNaturalW = procCanvas.width;
			procNaturalH = procCanvas.height;
			previewImg.src = currentImgEl.src;
			applyVisualLayout();
			scheduleSizeEstimate();
		} else {
			pixelsDirty = true;
			processImagePipeline();
		}
	});

	presetBtns.forEach(function (btn) {
		btn.addEventListener('click', function () {
			if (!hasLoaded) return;
			var p = btn.getAttribute('data-preset');
			if (p === 'above') {
				state.marginTopPx = 6;
				state.overlapY = 0;
				state.offsetX = 0;
			} else if (p === 'overlap_name') {
				state.marginTopPx = 4;
				state.overlapY = 24;
				state.offsetX = 0;
			} else if (p === 'overlap_full') {
				state.marginTopPx = 2;
				state.overlapY = 44;
				state.offsetX = 0;
				state.widthPx = clamp(Math.max(state.widthPx, Math.round(defaultWidthPx * 1.18)), 140, 260);
			} else if (p === 'reset') {
				state.widthPx = defaultWidthPx;
				state.marginTopPx = 4;
				state.overlapY = 0;
				state.offsetX = 0;
			}
			applyVisualLayout();
		});
	});

	// Drag to move inside Saraban preview
	var dragMode = null; // 'move' | 'resize'
	var dragStartX = 0, dragStartY = 0;
	var dragOrig = null;

	previewWrap.addEventListener('pointerdown', function (ev) {
		if (!hasLoaded || ev.target === resizeHandle) return;
		dragMode = 'move';
		dragStartX = ev.clientX;
		dragStartY = ev.clientY;
		dragOrig = {
			offsetX: state.offsetX,
			marginTopPx: state.marginTopPx,
			overlapY: state.overlapY,
			widthPx: state.widthPx
		};
		previewWrap.classList.add('is-active');
		if (previewWrap.setPointerCapture) previewWrap.setPointerCapture(ev.pointerId);
		ev.preventDefault();
	});

	resizeHandle.addEventListener('pointerdown', function (ev) {
		if (!hasLoaded) return;
		ev.stopPropagation();
		dragMode = 'resize';
		dragStartX = ev.clientX;
		dragStartY = ev.clientY;
		dragOrig = {
			offsetX: state.offsetX,
			marginTopPx: state.marginTopPx,
			overlapY: state.overlapY,
			widthPx: state.widthPx
		};
		previewWrap.classList.add('is-active');
		if (resizeHandle.setPointerCapture) resizeHandle.setPointerCapture(ev.pointerId);
		ev.preventDefault();
	});

	function onPointerMove(ev) {
		if (!dragMode || !dragOrig) return;
		var dx = ev.clientX - dragStartX;
		var dy = ev.clientY - dragStartY;
		if (dragMode === 'move') {
			state.offsetX = clamp(dragOrig.offsetX + dx, -100, 100);
			var nextMt = clamp(dragOrig.marginTopPx + dy, -30, 60);
			var actualDy = nextMt - dragOrig.marginTopPx;
			var maxOv = Math.min(120, Math.max(40, renderedHeight() - 4));
			state.marginTopPx = nextMt;
			state.overlapY = clamp(dragOrig.overlapY + actualDy, -30, maxOv);
		} else if (dragMode === 'resize') {
			// เนื่องจากลายเซ็นจัดกึ่งกลาง การลากมุมขวาล่าง 1px เปลี่ยนความกว้างด้านละ 1px (รวม ~2px)
			state.widthPx = clamp(dragOrig.widthPx + dx * 2, 50, 360);
		}
		applyVisualLayout();
	}

	function onPointerUp(ev) {
		if (!dragMode) return;
		dragMode = null;
		dragOrig = null;
		previewWrap.classList.remove('is-active');
		try {
			if (previewWrap.releasePointerCapture) previewWrap.releasePointerCapture(ev.pointerId);
			if (resizeHandle.releasePointerCapture) resizeHandle.releasePointerCapture(ev.pointerId);
		} catch (e) {}
	}

	window.addEventListener('pointermove', onPointerMove);
	window.addEventListener('pointerup', onPointerUp);
	window.addEventListener('pointercancel', onPointerUp);

	function buildLayoutPayload() {
		var h = renderedHeight();
		return {
			version: 1,
			width_px: Math.round(state.widthPx),
			height_px: Math.round(h),
			scale: Number((state.widthPx / Math.max(1, defaultWidthPx)).toFixed(3)),
			offset_x: Math.round(state.offsetX),
			margin_top_px: Math.round(state.marginTopPx),
			overlap_y: Math.round(state.overlapY),
			rotate_deg: Number(state.rotateDeg),
			remove_bg: !!state.removeBg,
			bg_threshold: Math.round(state.bgThreshold),
			blend_multiply: !!state.blendMultiply,
			show_closing: !!state.showClosing
		};
	}

	form.addEventListener('submit', function (ev) {
		if (isSubmitting) {
			ev.preventDefault();
			return;
		}
		if (!hasLoaded) {
			ev.preventDefault();
			showError('กรุณาเลือกไฟล์รูปลายเซ็น หรือกด “ปรับแต่งลายเซ็นปัจจุบัน” ก่อนบันทึก');
			return;
		}

		layoutJsonInp.value = JSON.stringify(buildLayoutPayload());

		if (editingExisting && !pixelsDirty) {
			layoutOnlyInp.value = '1';
			fileInput.value = '';
			isSubmitting = true;
			submitBtn.disabled = true;
			submitBtn.textContent = 'กำลังบันทึก...';
			return;
		}

		ev.preventDefault();
		layoutOnlyInp.value = '0';
		submitBtn.disabled = true;
		submitBtn.textContent = 'กำลังเตรียมไฟล์...';

		exportOptimizedBlob(function (blob, formatLabel) {
			if (!blob) {
				submitBtn.disabled = false;
				submitBtn.textContent = 'บันทึกการแก้ไข';
				showError('ไม่สามารถแปลงภาพลายเซ็นเพื่อบันทึกได้ กรุณาลองเลือกไฟล์ภาพอื่น');
				return;
			}
			if (blob.size > maxOutputBytes) {
				submitBtn.disabled = false;
				submitBtn.textContent = 'บันทึกการแก้ไข';
				showError('ไม่สามารถบีบอัดภาพให้ต่ำกว่า ' + Math.round(maxOutputBytes / 1024) + ' KB ได้ (ขนาดปัจจุบัน ' + (blob.size / 1024).toFixed(1) + ' KB) กรุณาครอปหรือใช้ภาพที่เล็กกว่า');
				return;
			}
			var ext = (blob.type === 'image/jpeg') ? 'jpg' : 'png';
			var replaced = false;
			if (typeof DataTransfer === 'function' && typeof File === 'function') {
				try {
					var outFile = new File([blob], 'signature.' + ext, { type: blob.type });
					var dt = new DataTransfer();
					dt.items.add(outFile);
					fileInput.files = dt.files;
					if (fileInput.files && fileInput.files.length === 1 && fileInput.files[0].size <= maxOutputBytes) {
						replaced = true;
					}
				} catch (err) {
					replaced = false;
				}
			}

			if (replaced) {
				isSubmitting = true;
				submitBtn.textContent = 'กำลังบันทึก...';
				form.submit();
				return;
			}

			// Fallback: ส่งไฟล์ที่บีบอัดแล้วผ่าน FormData โดยตรง (ป้องกันการส่งไฟล์ต้นฉบับขนาดใหญ่เกิน post_max_size)
			if (typeof FormData === 'function' && typeof fetch === 'function') {
				isSubmitting = true;
				submitBtn.textContent = 'กำลังบันทึก...';
				var fd = new FormData(form);
				fd.set('filesw', blob, 'signature.' + ext);
				fetch(form.getAttribute('action') || window.location.href, {
					method: 'POST',
					body: fd,
					credentials: 'same-origin'
				}).then(function (resp) {
					return resp.text();
				}).then(function (html) {
					document.open();
					document.write(html);
					document.close();
				}).catch(function () {
					isSubmitting = false;
					submitBtn.disabled = false;
					submitBtn.textContent = 'บันทึกการแก้ไข';
					showError('เกิดข้อผิดพลาดในการอัปโหลดลายเซ็น กรุณาลองใหม่อีกครั้ง');
				});
				return;
			}

			submitBtn.disabled = false;
			submitBtn.textContent = 'บันทึกการแก้ไข';
			showError('เบราว์เซอร์ของคุณไม่รองรับการบีบอัดไฟล์ก่อนอัปโหลด กรุณาอัปเดตเบราว์เซอร์หรือลดขนาดรูปภาพก่อนอัปโหลด');
		});
	});
})();
</script>
<?php endif; ?>
