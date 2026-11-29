<?php
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);
require_once("includes/fonts.in.php");

$mo_msg = '';
$mo_err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	if (!mo_form_token_ok('admin_font_settings', isset($_POST['mo_token']) ? $_POST['mo_token'] : '')) {
		$mo_err = 'แบบฟอร์มหมดอายุหรือส่งซ้ำ กรุณาลองใหม่อีกครั้ง';
	} elseif (isset($_POST['mo_font_save_default'])) {
		$cfg = mo_fonts_load_config();
		$df = mo_fonts_sanitize_name($_POST['default_font'] ?? 'Sarabun');
		$ds = trim((string)($_POST['default_size'] ?? '16pt'));
		if (!in_array($ds, array('13pt', '14pt', '15pt', '16pt', '18pt', '20pt', '22pt', '24pt'), true)) {
			$ds = '16pt';
		}
		$cfg['default_font'] = $df !== '' ? $df : 'Sarabun';
		$cfg['default_size'] = $ds;
		if (mo_fonts_save_config($cfg)) {
			$mo_msg = 'บันทึกฟอนต์เริ่มต้นเรียบร้อยแล้ว';
		} else {
			$mo_err = 'ไม่สามารถบันทึกไฟล์ตั้งค่า includes/custom_fonts.json ได้';
		}
	} elseif (isset($_POST['mo_font_upload'])) {
		$res = mo_fonts_upload($_FILES['font_file'] ?? array(), $_POST['font_name'] ?? '');
		if (!empty($res['ok'])) {
			$mo_msg = 'อัปโหลดฟอนต์ "' . $res['name'] . '" เรียบร้อยแล้ว สามารถเลือกใช้ใน Editor ได้ทันที';
		} else {
			$mo_err = (string)($res['error'] ?? 'อัปโหลดฟอนต์ไม่สำเร็จ');
		}
	} elseif (isset($_POST['mo_font_delete'])) {
		$fid = trim((string)($_POST['font_id'] ?? ''));
		if (mo_fonts_delete($fid)) {
			$mo_msg = 'ลบฟอนต์เรียบร้อยแล้ว';
		} else {
			$mo_err = 'ไม่พบฟอนต์ที่ต้องการลบ';
		}
	}
}

$fcfg = mo_fonts_load_config();
$all_fams = mo_fonts_all_families();
$mo_token = mo_form_token_new('admin_font_settings');
?>
<div class="container-lg py-3 px-2 px-md-3" style="max-width:920px;">
<?php
mo_ui_page_header(
	'จัดการฟอนต์เอกสาร (CKEditor & พิมพ์บันทึกข้อความ)',
	'อัปโหลดฟอนต์เพิ่มเติม (.ttf / .otf / .woff / .woff2) และตั้งค่าฟอนต์เริ่มต้นสำหรับเขียนบันทึกข้อความ',
	array(
		array('href' => '?name=admin&file=main', 'label' => '← กลับหน้าผู้ดูแลระบบ', 'class' => 'btn btn-outline-secondary btn-sm'),
	)
);
?>

<?php if ($mo_msg !== ''): ?>
	<div class="alert alert-success py-2 small"><?= htmlspecialchars($mo_msg, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>
<?php if ($mo_err !== ''): ?>
	<div class="alert alert-danger py-2 small"><?= htmlspecialchars($mo_err, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<div class="row g-3">
	<!-- การ์ด 1: ตั้งค่าฟอนต์เริ่มต้น -->
	<div class="col-12 col-lg-6">
		<div class="card border-0 shadow-sm h-100">
			<div class="card-header bg-white fw-bold py-3">
				⚙️ ตั้งค่าฟอนต์เริ่มต้นของการพิมพ์รายละเอียด
			</div>
			<div class="card-body">
				<form method="post" action="?name=admin&file=font_settings">
					<input type="hidden" name="mo_token" value="<?= htmlspecialchars($mo_token, ENT_QUOTES, 'UTF-8') ?>">
					<div class="mb-3">
						<label for="default_font" class="form-label fw-semibold small">ฟอนต์เริ่มต้นของการพิมพ์รายละเอียด</label>
						<select id="default_font" name="default_font" class="form-select form-select-sm" onchange="moUpdateFontPreview()">
							<?php if (empty($all_fams)): ?>
								<option value="">-- ยังไม่มีฟอนต์ กรุณาอัปโหลดฟอนต์ก่อน --</option>
							<?php else: ?>
								<?php foreach ($all_fams as $fam_key => $fam_lbl): ?>
									<option value="<?= htmlspecialchars($fam_key, ENT_QUOTES, 'UTF-8') ?>" <?= ($fcfg['default_font'] === $fam_key ? 'selected' : '') ?>>
										<?= htmlspecialchars($fam_lbl, ENT_QUOTES, 'UTF-8') ?>
									</option>
								<?php endforeach; ?>
							<?php endif; ?>
						</select>
					</div>
					<div class="mb-3">
						<label for="default_size" class="form-label fw-semibold small">ขนาดตัวอักษรเริ่มต้น</label>
						<select id="default_size" name="default_size" class="form-select form-select-sm" onchange="moUpdateFontPreview()">
							<?php foreach (array('13pt', '14pt', '15pt', '16pt', '18pt', '20pt', '22pt', '24pt') as $sz): ?>
								<option value="<?= $sz ?>" <?= ($fcfg['default_size'] === $sz ? 'selected' : '') ?>><?= $sz ?><?= $sz === '16pt' ? ' (มาตรฐานหนังสือราชการ)' : '' ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="mb-3 p-3 rounded border bg-light">
						<div class="text-muted small mb-1">ตัวอย่างการแสดงผล:</div>
						<div id="mo-font-preview" style="font-family:'<?= htmlspecialchars($fcfg['default_font'], ENT_QUOTES, 'UTF-8') ?>',Sarabun,sans-serif; font-size:<?= htmlspecialchars($fcfg['default_size'], ENT_QUOTES, 'UTF-8') ?>; line-height:1.5;">
							บันทึกข้อความ ส่วนราชการ สำนักงานเขตพื้นที่การศึกษา ๑๒๓๔๕๖๗๘๙๐
						</div>
					</div>
					<button type="submit" name="mo_font_save_default" value="1" class="btn btn-primary btn-sm px-4 fw-semibold">
						บันทึกค่าเริ่มต้น
					</button>
				</form>
			</div>
		</div>
	</div>

	<!-- การ์ด 2: อัปโหลดฟอนต์ใหม่ -->
	<div class="col-12 col-lg-6">
		<div class="card border-0 shadow-sm h-100">
			<div class="card-header bg-white fw-bold py-3">
				⬆️ อัปโหลดฟอนต์เพิ่มเติมเข้าสู่ระบบ
			</div>
			<div class="card-body">
				<form method="post" action="?name=admin&file=font_settings" enctype="multipart/form-data">
					<input type="hidden" name="mo_token" value="<?= htmlspecialchars($mo_token, ENT_QUOTES, 'UTF-8') ?>">
					<div class="mb-3">
						<label for="font_name" class="form-label fw-semibold small">ชื่อฟอนต์ที่จะแสดงในเมนู</label>
						<input type="text" id="font_name" name="font_name" class="form-control form-control-sm" placeholder="เช่น TH SarabunIT9 หรือ TH Sarabun New" required maxlength="60">
					</div>
					<div class="mb-3">
						<label for="font_file" class="form-label fw-semibold small">เลือกไฟล์ฟอนต์</label>
						<input type="file" id="font_file" name="font_file" class="form-control form-control-sm" accept=".ttf,.otf,.woff,.woff2" required>
						<div class="form-text">รองรับไฟล์ <code>.ttf</code>, <code>.otf</code>, <code>.woff</code>, <code>.woff2</code> ขนาดไม่เกิน 10 MB</div>
					</div>
					<div class="alert alert-info py-2 small mb-3">
						เมื่ออัปโหลดแล้ว ระบบจะสร้าง <code>@font-face</code> ให้อัตโนมัติทั้งในหน้าเขียนบันทึก (CKEditor 5) และหน้าเปิดอ่าน/พิมพ์เอกสาร เพื่อให้ทุกคนเห็นฟอนต์ตรงกันแม้ไม่ได้ลงฟอนต์ไว้ในเครื่อง
					</div>
					<button type="submit" name="mo_font_upload" value="1" class="btn btn-success btn-sm px-4 fw-semibold">
						+ อัปโหลดฟอนต์
					</button>
				</form>
			</div>
		</div>
	</div>
</div>

<!-- ตารางฟอนต์ที่อัปโหลดไว้ -->
<div class="card border-0 shadow-sm mt-3">
	<div class="card-header bg-white fw-bold py-3 d-flex align-items-center justify-content-between">
		<span>🔤 ฟอนต์ที่อัปโหลดเพิ่มเติมไว้ในระบบ (<?= count($fcfg['fonts']) ?> รายการ)</span>
	</div>
	<div class="table-responsive">
		<table class="table table-hover align-middle mb-0">
			<thead class="table-light border-bottom">
				<tr class="text-secondary small">
					<th>ชื่อฟอนต์</th>
					<th>ตัวอย่างข้อความ</th>
					<th>ไฟล์ / ขนาด</th>
					<th class="text-center" style="width:100px;">จัดการ</th>
				</tr>
			</thead>
			<tbody>
			<?php if (empty($fcfg['fonts'])): ?>
				<tr>
					<td colspan="4" class="text-center text-muted py-4">
						ยังไม่มีฟอนต์ในระบบ — อัปโหลดไฟล์ฟอนต์ (.ttf / .otf / .woff / .woff2) ที่กล่องด้านบนเพื่อเพิ่มฟอนต์เองได้เลย
					</td>
				</tr>
			<?php else: ?>
				<?php foreach ($fcfg['fonts'] as $ft): ?>
					<?php
					$fid = htmlspecialchars((string)($ft['id'] ?? ''), ENT_QUOTES, 'UTF-8');
					$fnm = htmlspecialchars((string)($ft['name'] ?? ''), ENT_QUOTES, 'UTF-8');
					$ffn = htmlspecialchars((string)($ft['file'] ?? ''), ENT_QUOTES, 'UTF-8');
					$fsz = round(intval($ft['size'] ?? 0) / 1024, 1);
					?>
					<tr>
						<td class="fw-semibold"><?= $fnm ?></td>
						<td style="font-family:'<?= $fnm ?>',Sarabun,sans-serif; font-size:16pt;">
							บันทึกข้อความ ๑๒๓๔๕๖๗๘๙๐ Abc
						</td>
						<td class="small text-muted">
							<code><?= $ffn ?></code><br>
							<?= number_format($fsz, 1) ?> KB
						</td>
						<td class="text-center">
							<form method="post" action="?name=admin&file=font_settings" class="d-inline m-0" onsubmit="return confirm('ยืนยันการลบฟอนต์ <?= $fnm ?> ?');">
								<input type="hidden" name="mo_token" value="<?= htmlspecialchars($mo_token, ENT_QUOTES, 'UTF-8') ?>">
								<input type="hidden" name="font_id" value="<?= $fid ?>">
								<button type="submit" name="mo_font_delete" value="1" class="btn btn-outline-danger btn-sm d-inline-flex align-items-center gap-1">
									<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
									<span>ลบ</span>
								</button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
			<?php endif; ?>
			</tbody>
		</table>
	</div>
</div>
</div>

<script>
function moUpdateFontPreview() {
	var f = document.getElementById('default_font');
	var s = document.getElementById('default_size');
	var p = document.getElementById('mo-font-preview');
	if (!f || !s || !p) return;
	p.style.fontFamily = "'" + f.value.replace(/['"]/g, '') + "', Sarabun, sans-serif";
	p.style.fontSize = s.value;
}
</script>
