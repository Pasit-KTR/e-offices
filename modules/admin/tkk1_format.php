<?php
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);
if (function_exists('mo_require_admin_pin')) {
	mo_require_admin_pin(1);
}

$mo_msg = '';
$mo_err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_tkk1_format'])) {
	if (mo_form_token_ok('save_tkk1_format', isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
		$new_enabled = (isset($_POST['enabled']) && $_POST['enabled'] === '1');
		$new_years = (isset($_POST['years']) && is_array($_POST['years'])) ? $_POST['years'] : array();
		if (mo_tkk1_format_save_config($new_enabled, $new_years)) {
			$mo_msg = $new_enabled
				? 'บันทึกการตั้งค่าแล้ว: เปิดใช้งานจัดรูปแบบบันทึกข้อความเก่า (' . (empty($new_years) ? 'ยังไม่เลือกปี' : count($new_years) . ' ปี') . ')'
				: 'บันทึกการตั้งค่าแล้ว: ปิดใช้งานจัดรูปแบบบันทึกข้อความเก่า';
		} else {
			$mo_err = 'ไม่สามารถบันทึกไฟล์ includes/tkk1_format_config.json ได้ กรุณาตรวจสอบสิทธิ์โฟลเดอร์ includes/';
		}
	} else {
		$mo_err = 'แบบฟอร์มหมดอายุ กรุณาลองใหม่อีกครั้ง';
	}
}

$cfg = mo_tkk1_format_load_config();
$all_years = function_exists('mo_years_list') ? mo_years_list() : array();
$csrf = mo_form_token_new('save_tkk1_format');

// Live Preview (ทดสอบด้วย ID หรือตัวอย่างไฟล์เก่า)
$preview_id = isset($_GET['preview_id']) ? intval($_GET['preview_id']) : 0;
$preview_sample = isset($_GET['preview_sample']) && $_GET['preview_sample'] === '1';
$preview_before = '';
$preview_after = '';
$preview_title = '';
$preview_err = '';

if ($preview_id > 0) {
	$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
	$res_p = $db->select_query("SELECT id, topic, post_date FROM " . TB_TKK1 . " WHERE id='" . $preview_id . "' LIMIT 1");
	$row_p = $db->fetch($res_p);
	$db->closedb();
	if (!empty($row_p['id'])) {
		$preview_title = 'บันทึกข้อความ ID ' . intval($row_p['id']) . ' (' . htmlspecialchars((string)$row_p['topic'], ENT_QUOTES, 'UTF-8') . ') — ปี พ.ศ. ' . MO_ACTIVE_YEAR;
		$fpath = DATA_DIR . '/tkk1text/' . trim((string)$row_p['post_date']) . '.txt';
		if (is_file($fpath)) {
			$raw_txt = (string)@file_get_contents($fpath);
			$preview_before = stripslashes(FixQuotes($raw_txt));
			$preview_after = mo_tkk1_format_legacy_html($preview_before);
		} else {
			$preview_err = 'ไม่พบไฟล์ ' . htmlspecialchars($fpath, ENT_QUOTES, 'UTF-8');
		}
	} else {
		$preview_err = 'ไม่พบบันทึกข้อความ ID ' . $preview_id . ' ในฐานข้อมูลปี พ.ศ. ' . MO_ACTIVE_YEAR;
	}
} elseif ($preview_sample) {
	$preview_title = 'ตัวอย่างไฟล์เก่า (1666857457.txt)';
	$preview_before = '<p>&nbsp;<span style="font-size: medium;">&nbsp;</span><span style="font-size: medium; font-family: THSarabunNew; white-space: pre;">	</span><strong style="font-size: medium; font-family: THSarabunNew;"><span style="white-space: pre;">	</span></strong><strong style="font-size: medium;">เรื่องเดิม<br />' . "\n" . '</strong></p>'
		. '<p style="font-size: medium;"><span style="white-space: pre;">			</span>-</p>'
		. '<div style="font-size: medium;"><span style="font-family: THSarabunNew; white-space: pre;">	</span><strong style="font-family: THSarabunNew;"><span style="white-space: pre;">	</span></strong><b>ข้อเท็จจริง</b></div>'
		. '<div style="font-size: medium;"><span style="white-space: pre;">			</span><span style="font-size: 16px;">สำนักงานคณะกรรมการการศึกษาขั้นพื้นฐาน ขอความร่วมมือสำนักงานเขตพื้นที่การศึกษาทุกแห่งมอบหมายนิติกร...</span></div>'
		. '<div style="font-size: medium;"><div><span style="font-family: THSarabunNew; white-space: pre;">	</span><strong style="font-family: THSarabunNew;"><span style="white-space: pre;">	</span></strong><span style="font-family: THSarabunNew;"><strong>ข้อกฎหมาย/หนังสือที่เกี่ยวข้อง</strong></span></div>'
		. '<div><span style="white-space: pre;">			</span>๑.&nbsp;หนังสือสำนักงานคณะกรรมการการศึกษาขั้นพื้นฐาน ที่ ศธ ๐๔๒๘๕/ว๑๓๓๐ ลงวันที่ ๒๗ ตุลาคม ๒๕๖๕</div>'
		. '<div><span style="font-family: THSarabunNew; white-space: pre;">	</span><strong style="font-family: THSarabunNew;"><span style="white-space: pre;">	</span></strong><b>ข้อเสนอ</b></div></div>'
		. '<div style="font-size: medium;"><span style="font-family: THSarabunNew; white-space: pre;">			</span>จึงเรียนมาเพื่อโปรดทราบ</div>';
	$preview_after = mo_tkk1_format_legacy_html($preview_before);
}
?>
<div class="container-lg py-3 px-2 px-md-3" style="max-width:980px;">
<?php
mo_ui_page_header(
	'จัดรูปแบบบันทึกข้อความเก่าอัตโนมัติ',
	'ปรับย่อหน้า (text-indent 2.5 ซม.) และขนาดฟอนต์ตอนเปิดอ่าน/พิมพ์เอกสาร โดยไม่แก้ไขไฟล์ .txt ต้นฉบับ (ปลอดภัยกับ Soft Link)',
	array(
		array('label' => '← กลับหน้าจัดการระบบ', 'href' => 'index.php?name=admin&file=main', 'class' => 'btn-outline-secondary'),
	)
);
mo_ui_alert($mo_msg, 'success');
mo_ui_alert($mo_err, 'danger');
mo_ui_alert($preview_err, 'warning');
?>

	<div class="card shadow-sm border mb-4">
		<div class="card-header bg-light fw-bold d-flex flex-wrap justify-content-between align-items-center gap-2">
			<span>ตั้งค่าการเปิด-ปิด และเลือกปี พ.ศ. ที่ใช้งาน</span>
			<?php if (!empty($cfg['enabled'])) { ?>
				<span class="badge rounded-pill text-bg-success px-3 py-2">เปิดใช้งานอยู่ (<?=count($cfg['years']);?> ปี)</span>
			<?php } else { ?>
				<span class="badge rounded-pill text-bg-secondary px-3 py-2">ปิดใช้งาน</span>
			<?php } ?>
		</div>
		<div class="card-body">
			<form method="post" action="index.php?name=admin&amp;file=tkk1_format">
				<input type="hidden" name="save_tkk1_format" value="1">
				<input type="hidden" name="csrf_token" value="<?=mo_e($csrf);?>">

				<div class="form-check form-switch mb-3 pb-3 border-bottom">
					<input type="hidden" name="enabled" value="0">
					<input class="form-check-input" type="checkbox" role="switch" id="mo-fmt-enabled" name="enabled" value="1" <?=!empty($cfg['enabled']) ? 'checked' : '';?> style="transform:scale(1.2);margin-right:10px;">
					<label class="form-check-label fw-bold" for="mo-fmt-enabled">เปิดใช้งานการจัดรูปแบบบันทึกข้อความเก่าอัตโนมัติ (ตอนเปิดอ่าน &amp; พิมพ์เอกสาร)</label>
					<div class="small text-muted mt-1">ระบบจะแปลง <code>&lt;div&gt;</code>, แท็บ <code>white-space: pre</code> และขนาดฟอนต์เก่าเฉพาะตอนแสดงผลเท่านั้น ไม่แตะต้องไฟล์ <code>.txt</code> จริงบนดิสก์ จึงปลอดภัย 100% กับโฟลเดอร์ Soft Link ที่แชร์กับระบบเก่า</div>
				</div>

				<div class="mb-3">
					<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
						<label class="fw-bold mb-0">เลือกปี พ.ศ. ที่ต้องการให้จัดรูปแบบอัตโนมัติ:</label>
						<div class="btn-group btn-group-sm" role="group">
							<button type="button" class="btn btn-outline-primary" onclick="moFmtSelectOld()">เลือกเฉพาะปีเก่า</button>
							<button type="button" class="btn btn-outline-secondary" onclick="moFmtSelectAll(true)">เลือกทั้งหมด</button>
							<button type="button" class="btn btn-outline-secondary" onclick="moFmtSelectAll(false)">ล้างทั้งหมด</button>
						</div>
					</div>

					<?php if (empty($all_years)) { ?>
						<div class="alert alert-warning mb-0">ยังไม่มีรายการปี พ.ศ. ในระบบ</div>
					<?php } else { ?>
						<div class="row g-2">
							<?php foreach ($all_years as $yr => $ycfg) {
								$is_latest = (defined('MO_LATEST_YEAR') && (string)$yr === (string)MO_LATEST_YEAR);
								$is_ro = !empty($ycfg['readonly']);
								$checked = in_array((string)$yr, $cfg['years'], true);
							?>
							<div class="col-6 col-sm-4 col-md-3">
								<label class="border rounded p-2 d-flex align-items-center gap-2 bg-white h-100" style="cursor:pointer;">
									<input type="checkbox" class="form-check-input mo-fmt-yr-chk mt-0" name="years[]" value="<?=mo_e($yr);?>" data-latest="<?=$is_latest ? '1' : '0';?>" <?=$checked ? 'checked' : '';?>>
									<div>
										<div class="fw-bold">พ.ศ. <?=mo_e($yr);?></div>
										<div class="d-flex flex-wrap gap-1 mt-1">
											<?php if ($is_latest) { ?><span class="badge text-bg-primary" style="font-size:10px;">ปีปัจจุบัน</span><?php } ?>
											<?php if ($is_ro) { ?><span class="badge text-bg-secondary" style="font-size:10px;">อ่านอย่างเดียว</span><?php } ?>
										</div>
									</div>
								</label>
							</div>
							<?php } ?>
						</div>
					<?php } ?>
				</div>

				<div class="d-flex flex-wrap gap-2 pt-2">
					<button type="submit" class="btn btn-primary fw-semibold px-4">บันทึกการตั้งค่า</button>
				</div>
			</form>
		</div>
	</div>

	<div class="card shadow-sm border">
		<div class="card-header bg-light fw-bold">ทดสอบเปรียบเทียบผลลัพธ์ (Preview ก่อน-หลัง)</div>
		<div class="card-body">
			<form method="get" action="index.php" class="row g-2 align-items-center mb-3">
				<input type="hidden" name="name" value="admin">
				<input type="hidden" name="file" value="tkk1_format">
				<div class="col-auto">
					<label for="mo-preview-id" class="col-form-label fw-semibold">ทดสอบจาก ID บันทึกข้อความ (ปี พ.ศ. <?=mo_e(MO_ACTIVE_YEAR);?>):</label>
				</div>
				<div class="col-auto">
					<input type="number" min="1" class="form-control form-control-sm" id="mo-preview-id" name="preview_id" value="<?=$preview_id > 0 ? $preview_id : '';?>" placeholder="เช่น 2991">
				</div>
				<div class="col-auto">
					<button type="submit" class="btn btn-sm btn-outline-primary">ทดสอบจาก ID</button>
					<a href="index.php?name=admin&amp;file=tkk1_format&amp;preview_sample=1" class="btn btn-sm btn-outline-secondary">ใช้ตัวอย่างไฟล์เก่า (1666857457)</a>
				</div>
			</form>

			<?php if ($preview_before !== '') { ?>
				<div class="small fw-bold text-primary mb-2"><?=$preview_title;?></div>
				<style>
				.mo-fmt-preview-box {
					font-family: 'THSarabun', 'TH Sarabun New', 'Sarabun', sans-serif;
					font-size: 16pt;
					line-height: 1.15;
					background: #fff;
					border: 1px solid #cbd5e1;
					border-radius: 8px;
					padding: 16px;
					max-height: 440px;
					overflow: auto;
				}
				.mo-fmt-preview-box p { margin: 0; line-height: 1.15; }
				</style>
				<div class="row g-3">
					<div class="col-12 col-lg-6">
						<div class="small fw-bold text-danger mb-1">ก่อนจัดรูปแบบ (ไฟล์เดิม)</div>
						<div class="mo-fmt-preview-box"><?=$preview_before;?></div>
					</div>
					<div class="col-12 col-lg-6">
						<div class="small fw-bold text-success mb-1">หลังจัดรูปแบบ (อัตโนมัติ)</div>
						<div class="mo-fmt-preview-box"><?=$preview_after;?></div>
					</div>
				</div>
			<?php } ?>
		</div>
	</div>
</div>

<script>
function moFmtSelectAll(checked) {
	var chks = document.querySelectorAll('.mo-fmt-yr-chk');
	for (var i = 0; i < chks.length; i++) {
		chks[i].checked = !!checked;
	}
}
function moFmtSelectOld() {
	var chks = document.querySelectorAll('.mo-fmt-yr-chk');
	for (var i = 0; i < chks.length; i++) {
		chks[i].checked = (chks[i].getAttribute('data-latest') !== '1');
	}
}
</script>
