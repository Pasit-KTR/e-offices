<?php
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);

$mo_msg = '';
$mo_err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	if (!mo_form_token_ok('admin_module_colors', isset($_POST['mo_token']) ? $_POST['mo_token'] : '')) {
		$mo_err = 'แบบฟอร์มหมดอายุหรือส่งซ้ำ กรุณาลองใหม่อีกครั้ง';
	} elseif (isset($_POST['mo_colors_reset'])) {
		$res = mo_module_colors_reset();
		if (!empty($res['ok'])) {
			$mo_msg = $res['message'];
			if (function_exists('mo_sec_audit_log')) {
				mo_sec_audit_log('module_colors_reset', (string)($_SESSION['admin_user'] ?? 'admin'), $mo_msg, 'admin');
			}
		} else {
			$mo_err = $res['error'];
		}
	} elseif (isset($_POST['mo_colors_save'])) {
		$in_colors = isset($_POST['colors']) && is_array($_POST['colors']) ? $_POST['colors'] : array();
		$res = mo_module_colors_save($in_colors);
		if (!empty($res['ok'])) {
			$mo_msg = $res['message'];
			if (function_exists('mo_sec_audit_log')) {
				mo_sec_audit_log('module_colors_save', (string)($_SESSION['admin_user'] ?? 'admin'), $mo_msg, 'admin');
			}
		} else {
			$mo_err = $res['error'];
		}
	}
}

$catalog = mo_module_color_catalog();
$current = mo_module_colors(true);
$mo_token = mo_form_token_new('admin_module_colors');
?>
<div class="container-lg py-3 px-2 px-md-3" style="max-width:960px;">
<?php
mo_ui_page_header(
	'ตั้งค่าสีเมนูและรายงาน',
	'กำหนดสีประจำหมวดหมู่สำหรับไอคอนเมนูสารบรรณ และแถบเน้นขอบซ้าย (Left Accent Border) ของรายงานทุกระดับ',
	array(
		array('label' => '← กลับหน้าจัดการระบบ', 'href' => 'index.php?name=admin&file=main', 'class' => 'btn-outline-secondary'),
	)
);

mo_ui_alert($mo_msg, 'success');
mo_ui_alert($mo_err, 'danger');
?>

	<form method="post" action="index.php?name=admin&amp;file=module_colors" id="moColorsForm">
		<input type="hidden" name="mo_token" value="<?=mo_e($mo_token);?>">

		<div class="row row-cols-1 row-cols-md-2 g-3 mb-4">
			<?php foreach ($catalog as $gkey => $info) {
				$hex = isset($current[$gkey]) ? $current[$gkey] : $info['default'];
				$cid = 'mo_col_' . $gkey;
			?>
			<div class="col">
				<div class="card border shadow-sm h-100 mo-color-card" data-group="<?=mo_e($gkey);?>" style="border-radius:12px;border-left:5px solid <?=mo_e($hex);?> !important;">
					<div class="card-body p-3 d-flex align-items-center justify-content-between gap-3">
						<div class="flex-grow-1">
							<div class="d-flex align-items-center gap-2 mb-1">
								<span class="d-inline-block rounded-circle mo-color-dot" style="width:12px;height:12px;background:<?=mo_e($hex);?>;flex-shrink:0;"></span>
								<span class="fw-bold text-dark small"><?=mo_e($info['label']);?></span>
							</div>
							<div class="text-muted" style="font-size:12px;"><?=mo_e($info['desc']);?></div>
							<div class="mt-2">
								<span class="d-inline-block px-2 py-1 rounded border bg-light small fw-semibold mo-color-preview" style="border-left:4px solid <?=mo_e($hex);?> !important;font-size:11.5px;">
									&raquo; ตัวอย่างแถบรายงาน
								</span>
							</div>
						</div>
						<div class="d-flex flex-column align-items-end gap-1 flex-shrink-0">
							<input type="color" id="<?=mo_e($cid);?>" name="colors[<?=mo_e($gkey);?>]" value="<?=mo_e($hex);?>" class="form-control form-control-color p-1 mo-color-picker" style="width:54px;height:40px;cursor:pointer;" title="เลือกสี">
							<input type="text" value="<?=mo_e($hex);?>" maxlength="7" class="form-control form-control-sm text-center font-monospace mo-color-hex" style="width:82px;font-size:12px;" aria-label="รหัสสี Hex">
						</div>
					</div>
				</div>
			</div>
			<?php } ?>
		</div>

		<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-3 border-top">
			<button type="submit" name="mo_colors_reset" value="1" class="btn btn-outline-secondary btn-sm px-3 fw-semibold" onclick="return confirm('ยืนยันการคืนค่าสีเริ่มต้นทั้งหมด?');">
				↩️ คืนค่าสีเริ่มต้นทั้งหมด
			</button>
			<button type="submit" name="mo_colors_save" value="1" class="btn btn-primary px-4 fw-semibold">
				💾 บันทึกการตั้งค่าสีทั้งหมด
			</button>
		</div>
	</form>
</div>

<script type="text/javascript">
(function(){
	var cards = document.querySelectorAll('.mo-color-card');
	for (var i = 0; i < cards.length; i++) {
		(function(card){
			var picker = card.querySelector('.mo-color-picker');
			var hexInp = card.querySelector('.mo-color-hex');
			var dot = card.querySelector('.mo-color-dot');
			var prev = card.querySelector('.mo-color-preview');
			function applyColor(c) {
				if (!/^#[0-9a-fA-F]{6}$/.test(c)) return;
				c = c.toLowerCase();
				card.style.setProperty('border-left-color', c, 'important');
				if (dot) dot.style.background = c;
				if (prev) prev.style.setProperty('border-left-color', c, 'important');
			}
			if (picker) {
				picker.addEventListener('input', function(){
					if (hexInp) hexInp.value = this.value.toLowerCase();
					applyColor(this.value);
				});
			}
			if (hexInp) {
				hexInp.addEventListener('input', function(){
					var v = this.value.trim();
					if (v.length === 6 && /^[0-9a-fA-F]{6}$/.test(v)) v = '#' + v;
					if (/^#[0-9a-fA-F]{6}$/.test(v)) {
						if (picker) picker.value = v.toLowerCase();
						applyColor(v);
					}
				});
			}
		})(cards[i]);
	}
})();
</script>
