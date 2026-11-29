<?php
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);
require_once("includes/time_config.in.php");

$mo_msg = '';
$mo_err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mo_signers_save'])) {
	if (!mo_form_token_ok('admin_time_signers', isset($_POST['mo_token']) ? $_POST['mo_token'] : '')) {
		$mo_err = 'แบบฟอร์มหมดอายุหรือส่งซ้ำ กรุณาลองใหม่อีกครั้ง';
	} else {
		$res = mo_time_save_signers($_POST);
		if (!empty($res['ok'])) $mo_msg = $res['message'];
		else $mo_err = $res['error'];
	}
}

$tcfg     = mo_time_load_config();
$mo_token = mo_form_token_new('admin_time_signers');
$org_name = defined('WEB_TITLE') ? trim(strip_tags((string)WEB_TITLE)) : '';

// โหลดรายชื่อบุคลากรพร้อมตำแหน่งเต็ม (เหมือน tkk1)
$staff_list = array();
$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$res_st = $db->select_query("SELECT id, category_name, posit, work FROM " . TB_user . " WHERE level > 1 AND status = '1' ORDER BY working ASC, id ASC");
if ($res_st) {
	while ($st = $db->fetch($res_st)) {
		$nm  = trim((string)($st['category_name'] ?? ''));
		$pos = trim((string)($st['posit'] ?? ''));
		$wk  = trim((string)($st['work'] ?? ''));
		if ($pos !== '' && $org_name !== '' && in_array($wk, array('1', '2', '3', '4'), true) && mb_strpos($pos, $org_name) === false) {
			$pos .= $org_name;
		}
		$staff_list[] = array(
			'name' => $nm,
			'pos'  => $pos,
		);
	}
}
?>
<div class="container-lg py-3 px-2 px-md-3" style="max-width:920px;">
<?php
mo_ui_page_header(
	'ตั้งค่าผู้ลงนามบัญชีลงเวลาปฏิบัติราชการ',
	'กำหนดชื่อและตำแหน่งของผู้ตรวจสอบและผู้บังคับบัญชาที่แสดงท้ายเอกสารทุกหน้าตอนพิมพ์ A4',
	array(
		array('label' => 'ตั้งค่า GPS / IP', 'href' => 'index.php?name=admin&file=time_settings', 'class' => 'btn-outline-primary'),
		array('label' => '← กลับหน้าจัดการระบบ', 'href' => 'index.php?name=admin&file=main', 'class' => 'btn-outline-secondary'),
	)
);
mo_ui_alert($mo_msg, 'success');
mo_ui_alert($mo_err, 'danger');

mo_ui_card_start('กำหนดผู้ลงนามท้ายเอกสาร');
?>
	<form method="post" action="index.php?name=admin&amp;file=time_signers">
		<input type="hidden" name="mo_token" value="<?=mo_e($mo_token);?>">
		<input type="hidden" name="mo_signers_save" value="1">

		<div class="small text-muted mb-3">
			สามารถเลือกจากรายชื่อบุคลากรเพื่อเติมชื่อ-ตำแหน่งอัตโนมัติ หรือพิมพ์แก้ไขเองได้ (หากเว้นว่างจะแสดงเป็นเส้นประ <code>........</code> ให้เซ็นมือ)
		</div>

		<div class="row g-3">
			<div class="col-12 col-md-6">
				<div class="p-3 rounded border bg-light h-100">
					<div class="fw-bold text-dark mb-2">1. ผู้ตรวจสอบ (ฝั่งซ้าย)</div>
					<?php if (!empty($staff_list)) { ?>
					<div class="mb-2">
						<select class="form-select form-select-sm" id="pick-checker" aria-label="เลือกผู้ตรวจสอบจากรายชื่อ">
							<option value="">-- เลือกจากรายชื่อบุคลากร (เติมอัตโนมัติ) --</option>
							<?php foreach ($staff_list as $idx => $st) { ?>
								<option value="<?=$idx;?>"><?=mo_e($st['name'] . ($st['pos'] !== '' ? ' — ' . $st['pos'] : ''));?></option>
							<?php } ?>
						</select>
					</div>
					<?php } ?>
					<div class="mb-2">
						<label class="form-label small fw-semibold mb-1" for="print_checker_name">ชื่อ - สกุล (ไม่ต้องใส่วงเล็บ)</label>
						<input id="print_checker_name" type="text" name="print_checker_name" class="form-control form-control-sm" value="<?=mo_e($tcfg['print_checker_name']);?>" placeholder="เช่น นางสาวจันทิมา อาจสม">
					</div>
					<div>
						<label class="form-label small fw-semibold mb-1" for="print_checker_pos">ตำแหน่ง</label>
						<input id="print_checker_pos" type="text" name="print_checker_pos" class="form-control form-control-sm" value="<?=mo_e($tcfg['print_checker_pos']);?>" placeholder="เช่น นักจัดการงานทั่วไปปฏิบัติการ">
					</div>
				</div>
			</div>

			<div class="col-12 col-md-6">
				<div class="p-3 rounded border bg-light h-100">
					<div class="fw-bold text-dark mb-2">2. ผู้บังคับบัญชา (ฝั่งขวา)</div>
					<?php if (!empty($staff_list)) { ?>
					<div class="mb-2">
						<select class="form-select form-select-sm" id="pick-approver" aria-label="เลือกผู้บังคับบัญชาจากรายชื่อ">
							<option value="">-- เลือกจากรายชื่อบุคลากร (เติมอัตโนมัติ) --</option>
							<?php foreach ($staff_list as $idx => $st) { ?>
								<option value="<?=$idx;?>"><?=mo_e($st['name'] . ($st['pos'] !== '' ? ' — ' . $st['pos'] : ''));?></option>
							<?php } ?>
						</select>
					</div>
					<?php } ?>
					<div class="mb-2">
						<label class="form-label small fw-semibold mb-1" for="print_approver_name">ชื่อ - สกุล (ไม่ต้องใส่วงเล็บ)</label>
						<input id="print_approver_name" type="text" name="print_approver_name" class="form-control form-control-sm" value="<?=mo_e($tcfg['print_approver_name']);?>" placeholder="เช่น นายไพชยา พิมพ์สารี">
					</div>
					<div>
						<label class="form-label small fw-semibold mb-1" for="print_approver_pos">ตำแหน่ง</label>
						<input id="print_approver_pos" type="text" name="print_approver_pos" class="form-control form-control-sm" value="<?=mo_e($tcfg['print_approver_pos']);?>" placeholder="เช่น ผู้อำนวยการสำนักงานเขตพื้นที่การศึกษามัธยมศึกษากาญจนบุรี">
					</div>
				</div>
			</div>

			<!-- ตัวอย่างการแสดงผลท้ายเอกสาร -->
			<div class="col-12">
				<div class="p-3 rounded border bg-white">
					<div class="small text-muted fw-semibold mb-2">ตัวอย่างท้ายเอกสารตอนพิมพ์:</div>
					<div class="row text-center small g-2">
						<div class="col-6">
							<div>ลงชื่อ ....................................................... ผู้ตรวจสอบ</div>
							<div id="pv-chk-name" class="fw-semibold"></div>
							<div id="pv-chk-pos"></div>
						</div>
						<div class="col-6">
							<div>ลงชื่อ ....................................................... ผู้บังคับบัญชา</div>
							<div id="pv-app-name" class="fw-semibold"></div>
							<div id="pv-app-pos"></div>
						</div>
					</div>
				</div>
			</div>

			<div class="col-12 pt-1 d-flex flex-wrap gap-2">
				<button type="submit" class="btn btn-primary fw-semibold px-4">บันทึกผู้ลงนาม</button>
				<a href="?name=calendarswork&amp;file=print" target="_blank" rel="noopener" class="btn btn-outline-secondary fw-semibold">ดูตัวอย่างหน้าพิมพ์เอกสาร</a>
			</div>
		</div>
	</form>
<?php mo_ui_card_end(); ?>
</div>
<script>
(function(){
	var staff = <?=json_encode($staff_list, JSON_UNESCAPED_UNICODE);?>;
	var fChkN = document.getElementById('print_checker_name');
	var fChkP = document.getElementById('print_checker_pos');
	var fAppN = document.getElementById('print_approver_name');
	var fAppP = document.getElementById('print_approver_pos');

	function updatePreview() {
		var cn = fChkN ? fChkN.value.trim() : '';
		var cp = fChkP ? fChkP.value.trim() : '';
		var an = fAppN ? fAppN.value.trim() : '';
		var ap = fAppP ? fAppP.value.trim() : '';
		document.getElementById('pv-chk-name').textContent = cn ? '(' + cn + ')' : '(............................................................)';
		document.getElementById('pv-chk-pos').textContent  = cp ? 'ตำแหน่ง ' + cp : 'ตำแหน่ง .......................................................';
		document.getElementById('pv-app-name').textContent = an ? '(' + an + ')' : '(............................................................)';
		document.getElementById('pv-app-pos').textContent  = ap ? 'ตำแหน่ง ' + ap : 'ตำแหน่ง .......................................................';
	}
	function bindPicker(selId, nEl, pEl) {
		var sel = document.getElementById(selId);
		if (!sel) return;
		sel.addEventListener('change', function(){
			var idx = parseInt(sel.value, 10);
			if (isNaN(idx) || !staff[idx]) return;
			if (nEl) nEl.value = staff[idx].name || '';
			if (pEl) pEl.value = staff[idx].pos || '';
			updatePreview();
		});
	}
	bindPicker('pick-checker', fChkN, fChkP);
	bindPicker('pick-approver', fAppN, fAppP);
	[fChkN, fChkP, fAppN, fAppP].forEach(function(el){
		if (el) el.addEventListener('input', updatePreview);
	});
	updatePreview();
})();
</script>
