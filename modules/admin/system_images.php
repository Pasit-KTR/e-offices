<?php
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);
if (function_exists('mo_require_admin_pin')) {
	mo_require_admin_pin(1);
}
require_once("includes/system_images.in.php");

$mo_msg = '';
$mo_err = '';
$actor = (string)($_SESSION['admin_user'] ?? 'admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	if (!mo_form_token_ok('admin_system_images', isset($_POST['mo_token']) ? $_POST['mo_token'] : '')) {
		$mo_err = 'แบบฟอร์มหมดอายุหรือส่งซ้ำ กรุณาลองใหม่อีกครั้ง';
	} elseif (isset($_POST['mo_sysimg_upload'])) {
		$img_key = trim((string)($_POST['img_key'] ?? ''));
		$res = mo_sysimg_upload($img_key, $_FILES['image_file'] ?? array(), $actor);
		if (!empty($res['ok'])) {
			$mo_msg = (string)$res['message'];
		} else {
			$mo_err = (string)($res['error'] ?? 'อัปโหลดรูปภาพไม่สำเร็จ');
		}
	} elseif (isset($_POST['mo_sysimg_restore'])) {
		$img_key = trim((string)($_POST['img_key'] ?? ''));
		$res = mo_sysimg_restore($img_key, $actor);
		if (!empty($res['ok'])) {
			$mo_msg = (string)$res['message'];
		} else {
			$mo_err = (string)($res['error'] ?? 'คืนค่าภาพเริ่มต้นไม่สำเร็จ');
		}
	}
}

$catalog  = mo_sysimg_catalog();
$manifest = mo_sysimg_load_manifest();
$mo_token = mo_form_token_new('admin_system_images');
?>
<style>
.mo-sysimg-preview-box {
	background-color: #f8fafc;
	background-image:
		linear-gradient(45deg, #e2e8f0 25%, transparent 25%),
		linear-gradient(-45deg, #e2e8f0 25%, transparent 25%),
		linear-gradient(45deg, transparent 75%, #e2e8f0 75%),
		linear-gradient(-45deg, transparent 75%, #e2e8f0 75%);
	background-size: 16px 16px;
	background-position: 0 0, 0 8px, 8px -8px, -8px 0;
	border: 1px solid #cbd5e1;
	border-radius: 0.75rem;
	min-height: 132px;
	display: flex;
	align-items: center;
	justify-content: center;
	padding: 0.75rem;
	overflow: hidden;
}
.mo-sysimg-preview-box img {
	max-width: 100%;
	max-height: 112px;
	object-fit: contain;
	display: block;
}
</style>

<div class="container-lg py-3 px-2 px-md-3" style="max-width:1040px;">
<?php
mo_ui_page_header(
	'จัดการรูปภาพและโลโก้ระบบ',
	'เปลี่ยนโลโก้หน้าเว็บ ตราครุฑ ตราประทับรับหนังสือ และไอคอน Favicon (ไม่รวมลายเซ็นและรูปบุคคล)',
	array(
		array('label' => '← กลับหน้าจัดการระบบ', 'href' => 'index.php?name=admin&file=main', 'class' => 'btn-outline-secondary'),
	)
);
mo_ui_alert($mo_msg, 'success');
mo_ui_alert($mo_err, 'danger');
?>

	<div class="alert alert-info py-2 px-3 small mb-3">
		<strong>คำแนะนำ:</strong> รูปภาพที่เปลี่ยนผ่านหน้านี้จะถูกเติมพารามิเตอร์เวอร์ชัน (<code>?v=</code>) อัตโนมัติเพื่อให้ผู้ใช้เห็นรูปใหม่ทันทีโดยไม่ต้องล้างแคช
		และจะถูกป้องกันไม่ให้ถูกเขียนทับเมื่อกดอัปเดตระบบผ่าน 1-Click Update
	</div>

	<div class="row row-cols-1 row-cols-md-2 g-3">
		<?php foreach ($catalog as $key => $item):
			$info = mo_sysimg_file_info($item['path']);
			$m_entry = isset($manifest[$key]) && is_array($manifest[$key]) ? $manifest[$key] : array();
			$is_custom = !empty($m_entry['customized']);
			$has_bkp = mo_sysimg_has_backup($key);
			$kb = $info['exists'] ? number_format($info['size'] / 1024, 1) . ' KB' : '-';
			$dim_txt = ($info['width'] > 0 && $info['height'] > 0) ? ($info['width'] . ' × ' . $info['height'] . ' px') : '-';
			$mtime_txt = $info['mtime'] > 0 ? date('d/m/Y H:i', $info['mtime']) : '-';
		?>
		<div class="col">
			<div class="card border-0 shadow-sm h-100">
				<div class="card-header bg-white border-bottom py-2 px-3 d-flex align-items-center justify-content-between gap-2">
					<div class="fw-bold text-dark"><?=mo_e($item['title']);?></div>
					<?php if ($is_custom): ?>
						<span class="badge rounded-pill text-bg-primary">ปรับแต่งแล้ว</span>
					<?php else: ?>
						<span class="badge rounded-pill text-bg-secondary">ภาพเริ่มต้น</span>
					<?php endif; ?>
				</div>

				<div class="card-body p-3 d-flex flex-column">
					<p class="small text-muted mb-2"><?=mo_e($item['desc']);?></p>

					<div class="mo-sysimg-preview-box mb-2">
						<?php if ($info['exists']): ?>
							<img id="mo-preview-<?=mo_e($key);?>" src="<?=mo_e($info['url']);?>" alt="<?=mo_e($item['title']);?>" data-orig-src="<?=mo_e($info['url']);?>">
						<?php else: ?>
							<img id="mo-preview-<?=mo_e($key);?>" src="" alt="<?=mo_e($item['title']);?>" data-orig-src="" style="display:none;">
							<span class="text-muted small" id="mo-empty-<?=mo_e($key);?>">ยังไม่มีไฟล์ภาพ</span>
						<?php endif; ?>
					</div>

					<div class="small text-muted mb-3 bg-light rounded p-2 border">
						<div><strong>ไฟล์:</strong> <code><?=mo_e($item['path']);?></code></div>
						<div class="d-flex flex-wrap gap-3 mt-1">
							<span><strong>ขนาดภาพ:</strong> <?=mo_e($dim_txt);?></span>
							<span><strong>ขนาดไฟล์:</strong> <?=mo_e($kb);?></span>
							<span><strong>แก้ไขล่าสุด:</strong> <?=mo_e($mtime_txt);?></span>
						</div>
					</div>

					<form method="post" action="index.php?name=admin&amp;file=system_images" enctype="multipart/form-data" class="mt-auto">
						<input type="hidden" name="mo_token" value="<?=mo_e($mo_token);?>">
						<input type="hidden" name="img_key" value="<?=mo_e($key);?>">

						<div class="mb-2">
							<label for="file-<?=mo_e($key);?>" class="form-label small fw-semibold mb-1">เลือกไฟล์รูปภาพใหม่ (PNG / JPG / WebP ไม่เกิน 5 MB)</label>
							<input id="file-<?=mo_e($key);?>" type="file" name="image_file" class="form-control form-control-sm" accept="image/png,image/jpeg,image/webp" required onchange="moSysImgPreview(this, '<?=mo_e($key);?>')">
						</div>

						<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-1">
							<button type="submit" name="mo_sysimg_upload" value="1" class="btn btn-primary btn-sm fw-semibold px-3">
								บันทึกรูปภาพ
							</button>
							<?php if ($has_bkp): ?>
							<button type="submit" name="mo_sysimg_restore" value="1" formnovalidate class="btn btn-outline-secondary btn-sm" onclick="return confirm('ต้องการคืนค่าภาพเริ่มต้นสำหรับ <?=mo_e($item['title']);?> ใช่หรือไม่?');">
								คืนค่าภาพเริ่มต้น
							</button>
							<?php endif; ?>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php endforeach; ?>
	</div>
</div>

<script>
function moSysImgPreview(input, key) {
	var img = document.getElementById('mo-preview-' + key);
	var empty = document.getElementById('mo-empty-' + key);
	if (!img) return;
	if (input.files && input.files[0]) {
		var reader = new FileReader();
		reader.onload = function (e) {
			img.src = e.target.result;
			img.style.display = 'block';
			if (empty) empty.style.display = 'none';
		};
		reader.readAsDataURL(input.files[0]);
	} else {
		var orig = img.getAttribute('data-orig-src') || '';
		if (orig) {
			img.src = orig;
			img.style.display = 'block';
		} else {
			img.style.display = 'none';
			if (empty) empty.style.display = 'inline';
		}
	}
}
</script>
