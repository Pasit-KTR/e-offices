<?php
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);
require_once("includes/google_calendar.in.php");

$mo_msg = '';
$mo_err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mo_gcal_save'])) {
	if (!mo_form_token_ok('admin_google_calendar', isset($_POST['mo_token']) ? $_POST['mo_token'] : '')) {
		$mo_err = 'แบบฟอร์มหมดอายุหรือส่งซ้ำ กรุณาลองใหม่อีกครั้ง';
	} else {
		$execs_in = array();
		$roles   = (array)($_POST['exec_role'] ?? array());
		$titles  = (array)($_POST['exec_title'] ?? array());
		$urls    = (array)($_POST['exec_url'] ?? array());
		$heights = (array)($_POST['exec_height'] ?? array());
		$enableds = (array)($_POST['exec_enabled'] ?? array());
		$cnt = max(count($roles), count($titles), count($urls));
		for ($i = 0; $i < $cnt; $i++) {
			$execs_in[] = array(
				'role'      => $roles[$i] ?? 'deputy',
				'title'     => $titles[$i] ?? '',
				'embed_url' => $urls[$i] ?? '',
				'height'    => $heights[$i] ?? 540,
				'enabled'   => !empty($enableds[$i]),
			);
		}

		$res = mo_gcal_save_config(
			!empty($_POST['gcal_enabled']),
			isset($_POST['gcal_title']) ? $_POST['gcal_title'] : '',
			isset($_POST['gcal_url']) ? $_POST['gcal_url'] : '',
			isset($_POST['gcal_height']) ? $_POST['gcal_height'] : 420,
			$execs_in
		);
		if (!empty($res['ok'])) $mo_msg = $res['message'];
		else $mo_err = $res['error'];
	}
}

$gcfg = mo_gcal_load_config();
$exec_list = (array)($gcfg['executives'] ?? array());
$mo_token = mo_form_token_new('admin_google_calendar');
$role_labels = array(
	'director' => 'ผู้อำนวยการ (แสดงหน้าแรก ผอ. + หน้าปฏิทินผู้บริหาร)',
	'deputy'   => 'รองผู้อำนวยการ (แสดงหน้าปฏิทินผู้บริหาร)',
	'other'    => 'ปฏิทินอื่น ๆ / มอบหมาย (แสดงหน้าปฏิทินผู้บริหาร)',
);
?>
<div class="container-lg py-3 px-2 px-md-3">
<?php
mo_ui_page_header(
	'ตั้งค่า Google Calendar',
	'จัดการปฏิทิน Google Calendar หน้าเข้าสู่ระบบ และปฏิทินสำหรับผู้อำนวยการ / รองผู้อำนวยการ',
	array(
		array('label' => '← กลับหน้าจัดการระบบ', 'href' => 'index.php?name=admin&file=main', 'class' => 'btn-outline-secondary'),
	)
);
mo_ui_alert($mo_msg, 'success');
mo_ui_alert($mo_err, 'danger');
?>

<form method="post" action="index.php?name=admin&amp;file=google_calendar">
	<input type="hidden" name="mo_token" value="<?=mo_e($mo_token);?>">
	<input type="hidden" name="mo_gcal_save" value="1">

	<!-- ส่วนที่ 1: Google Calendar หน้า Login -->
	<?php mo_ui_card_start('1. Google Calendar หน้าเข้าสู่ระบบ (Login)'); ?>
		<div class="row g-3">
			<div class="col-12">
				<div class="form-check form-switch">
					<input class="form-check-input" type="checkbox" role="switch" id="gcal_enabled" name="gcal_enabled" value="1"<?=$gcfg['enabled'] ? ' checked' : '';?>>
					<label class="form-check-label fw-bold" for="gcal_enabled">เปิดแสดง Google Calendar บนหน้า Login</label>
				</div>
			</div>

			<div class="col-12 col-md-8">
				<label class="form-label fw-semibold small" for="gcal_title">หัวข้อกรอบปฏิทิน</label>
				<input id="gcal_title" type="text" name="gcal_title" class="form-control" value="<?=mo_e($gcfg['title']);?>" placeholder="เช่น ปฏิทินกิจกรรมสำนักงาน">
			</div>

			<div class="col-12 col-md-4">
				<label class="form-label fw-semibold small" for="gcal_height">ความสูง (px)</label>
				<input id="gcal_height" type="number" name="gcal_height" class="form-control" min="260" max="900" step="10" value="<?=intval($gcfg['height']);?>">
			</div>

			<div class="col-12">
				<label class="form-label fw-semibold small" for="gcal_url">ลิงก์ฝัง Google Calendar (Embed URL หรือวางโค้ด &lt;iframe&gt; ทั้งหมดได้เลย)</label>
				<textarea id="gcal_url" name="gcal_url" rows="2" class="form-control font-monospace small" placeholder="https://calendar.google.com/calendar/embed?src=...&ctz=Asia%2FBangkok"><?=mo_e($gcfg['embed_url']);?></textarea>
			</div>
		</div>
	<?php mo_ui_card_end(); ?>

	<!-- ส่วนที่ 2: Google Calendar ผู้อำนวยการ และรองผู้อำนวยการ (กด + เพิ่มได้ไม่จำกัด) -->
	<div class="card border-0 shadow-sm mb-3">
		<div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
			<div>
				<h6 class="mb-0 fw-bold text-primary">2. Google Calendar ผู้อำนวยการ และรองผู้อำนวยการ</h6>
				<div class="text-muted small">ปฏิทินที่ตั้งประเภทเป็น <strong>ผู้อำนวยการ</strong> จะแสดงแทนปฏิทินการปฏิบัติงานบนหน้าแรกของ ผอ. และแสดงทั้งหมดในหน้าปฏิทินผู้บริหาร</div>
			</div>
			<button type="button" class="btn btn-success btn-sm fw-semibold px-3" onclick="moGcalAddRow();">
				➕ เพิ่ม Google Calendar
			</button>
		</div>
		<div class="card-body p-3 p-md-4">
			<div id="mo-gcal-exec-list" class="d-flex flex-column gap-3">
				<?php foreach ($exec_list as $idx => $ex): ?>
				<div class="border rounded-3 p-3 bg-light mo-gcal-row">
					<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2 pb-2 border-bottom">
						<div class="d-flex align-items-center gap-3">
							<span class="badge text-bg-primary mo-gcal-idx">#<?= $idx + 1 ?></span>
							<div class="form-check form-switch mb-0">
								<input type="hidden" name="exec_enabled[<?= $idx ?>]" value="0">
								<input class="form-check-input mo-gcal-en" type="checkbox" role="switch" name="exec_enabled[<?= $idx ?>]" value="1"<?= !empty($ex['enabled']) ? ' checked' : '' ?>>
								<label class="form-check-label small fw-semibold">เปิดแสดง</label>
							</div>
						</div>
						<button type="button" class="btn btn-outline-danger btn-sm py-0 px-2" onclick="moGcalRemoveRow(this);">🗑️ ลบรายการนี้</button>
					</div>
					<div class="row g-2">
						<div class="col-12 col-md-5">
							<label class="form-label small fw-semibold mb-1">ตำแหน่ง / กลุ่มผู้บริหาร</label>
							<select name="exec_role[<?= $idx ?>]" class="form-select form-select-sm mo-gcal-role">
								<?php foreach ($role_labels as $rk => $rl): ?>
									<option value="<?=mo_e($rk);?>"<?= ($ex['role'] ?? '') === $rk ? ' selected' : '' ?>><?=mo_e($rl);?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="col-12 col-md-5">
							<label class="form-label small fw-semibold mb-1">ชื่อหัวข้อปฏิทิน</label>
							<input type="text" name="exec_title[<?= $idx ?>]" class="form-control form-control-sm mo-gcal-title" value="<?=mo_e($ex['title'] ?? '');?>" placeholder="เช่น ปฏิทินการปฏิบัติงานของ ผอ....">
						</div>
						<div class="col-12 col-md-2">
							<label class="form-label small fw-semibold mb-1">ความสูง (px)</label>
							<input type="number" name="exec_height[<?= $idx ?>]" class="form-control form-control-sm mo-gcal-height" min="260" max="900" step="10" value="<?=intval($ex['height'] ?? 540);?>">
						</div>
						<div class="col-12">
							<label class="form-label small fw-semibold mb-1">ลิงก์ฝัง Google Calendar (URL หรือโค้ด &lt;iframe&gt;)</label>
							<textarea name="exec_url[<?= $idx ?>]" rows="2" class="form-control form-control-sm font-monospace mo-gcal-url" placeholder="https://calendar.google.com/calendar/embed?src=...&ctz=Asia%2FBangkok"><?=mo_e($ex['embed_url'] ?? '');?></textarea>
						</div>
					</div>
				</div>
				<?php endforeach; ?>
			</div>

			<div class="form-text mt-3">
				วิธีคัดลอก: เปิด <strong>Google Calendar</strong> → การตั้งค่า (Settings) → เลือกปฏิทิน → เปิดสิทธิ์แชร์เป็นสาธารณะ → คัดลอกลิงก์จาก <strong>Integrate calendar → Embed code</strong> แล้ววางในช่องได้เลย (ระบบดึง URL จาก <code>&lt;iframe&gt;</code> ให้อัตโนมัติ)
			</div>

			<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-4 pt-3 border-top">
				<button type="button" class="btn btn-outline-success btn-sm fw-semibold px-3" onclick="moGcalAddRow();">
					➕ เพิ่ม Google Calendar
				</button>
				<button type="submit" class="btn btn-primary fw-semibold px-5">
					💾 บันทึกการตั้งค่า Google Calendar ทั้งหมด
				</button>
			</div>
		</div>
	</div>
</form>

<!-- ตัวอย่างการแสดงผล (Preview) -->
<?php
$preview_execs = mo_gcal_get_executives();
if ($gcfg['embed_url'] !== '' || !empty($preview_execs)):
	mo_ui_card_start('ตัวอย่างการแสดงผล (Preview)');
?>
	<div class="d-flex flex-column gap-4">
		<?php if ($gcfg['embed_url'] !== ''): ?>
		<div>
			<div class="small fw-bold text-secondary mb-1">หน้า Login: <?=mo_e($gcfg['title']);?> <?=!$gcfg['enabled'] ? '<span class="badge text-bg-secondary ms-1">ปิดอยู่</span>' : '<span class="badge text-bg-success ms-1">เปิดอยู่</span>';?></div>
			<div class="border rounded overflow-hidden bg-white">
				<iframe src="<?=mo_e($gcfg['embed_url']);?>" style="border:0;width:100%;height:<?=intval($gcfg['height']);?>px;display:block;" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="<?=mo_e($gcfg['title']);?>"></iframe>
			</div>
		</div>
		<?php endif; ?>
		<?php foreach ($preview_execs as $pex): ?>
		<div>
			<div class="small fw-bold text-primary mb-1">
				<?= $pex['role'] === 'director' ? '⭐ ผู้อำนวยการ' : ($pex['role'] === 'deputy' ? '👤 รองผู้อำนวยการ' : '📅 อื่น ๆ') ?>: <?=mo_e($pex['title']);?>
			</div>
			<div class="border rounded overflow-hidden bg-white">
				<iframe src="<?=mo_e($pex['embed_url']);?>" style="border:0;width:100%;height:<?=intval($pex['height']);?>px;display:block;" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="<?=mo_e($pex['title']);?>"></iframe>
			</div>
		</div>
		<?php endforeach; ?>
	</div>
<?php mo_ui_card_end(); endif; ?>
</div>

<template id="mo-gcal-row-tpl">
	<div class="border rounded-3 p-3 bg-light mo-gcal-row">
		<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2 pb-2 border-bottom">
			<div class="d-flex align-items-center gap-3">
				<span class="badge text-bg-primary mo-gcal-idx">#</span>
				<div class="form-check form-switch mb-0">
					<input type="hidden" name="exec_enabled[__IDX__]" value="0">
					<input class="form-check-input mo-gcal-en" type="checkbox" role="switch" name="exec_enabled[__IDX__]" value="1" checked>
					<label class="form-check-label small fw-semibold">เปิดแสดง</label>
				</div>
			</div>
			<button type="button" class="btn btn-outline-danger btn-sm py-0 px-2" onclick="moGcalRemoveRow(this);">🗑️ ลบรายการนี้</button>
		</div>
		<div class="row g-2">
			<div class="col-12 col-md-5">
				<label class="form-label small fw-semibold mb-1">ตำแหน่ง / กลุ่มผู้บริหาร</label>
				<select name="exec_role[__IDX__]" class="form-select form-select-sm mo-gcal-role">
					<?php foreach ($role_labels as $rk => $rl): ?>
						<option value="<?=mo_e($rk);?>"><?=mo_e($rl);?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="col-12 col-md-5">
				<label class="form-label small fw-semibold mb-1">ชื่อหัวข้อปฏิทิน</label>
				<input type="text" name="exec_title[__IDX__]" class="form-control form-control-sm mo-gcal-title" placeholder="เช่น ปฏิทินการปฏิบัติงานของรองฯ ...">
			</div>
			<div class="col-12 col-md-2">
				<label class="form-label small fw-semibold mb-1">ความสูง (px)</label>
				<input type="number" name="exec_height[__IDX__]" class="form-control form-control-sm mo-gcal-height" min="260" max="900" step="10" value="540">
			</div>
			<div class="col-12">
				<label class="form-label small fw-semibold mb-1">ลิงก์ฝัง Google Calendar (URL หรือโค้ด &lt;iframe&gt;)</label>
				<textarea name="exec_url[__IDX__]" rows="2" class="form-control form-control-sm font-monospace mo-gcal-url" placeholder="https://calendar.google.com/calendar/embed?src=...&ctz=Asia%2FBangkok"></textarea>
			</div>
		</div>
	</div>
</template>

<script>
function moGcalReindex() {
	var rows = document.querySelectorAll('#mo-gcal-exec-list .mo-gcal-row');
	rows.forEach(function (row, idx) {
		var badge = row.querySelector('.mo-gcal-idx');
		if (badge) badge.textContent = '#' + (idx + 1);
		row.querySelectorAll('[name]').forEach(function (el) {
			el.name = el.name.replace(/\[\d+\]|\[__IDX__\]/, '[' + idx + ']');
		});
	});
}
function moGcalAddRow() {
	var list = document.getElementById('mo-gcal-exec-list');
	var tpl = document.getElementById('mo-gcal-row-tpl');
	if (!list || !tpl) return;
	var clone = tpl.content.cloneNode(true);
	list.appendChild(clone);
	moGcalReindex();
	var lastTitle = list.querySelector('.mo-gcal-row:last-child .mo-gcal-title');
	if (lastTitle) lastTitle.focus();
}
function moGcalRemoveRow(btn) {
	var row = btn.closest('.mo-gcal-row');
	if (row) row.remove();
	moGcalReindex();
}
</script>
