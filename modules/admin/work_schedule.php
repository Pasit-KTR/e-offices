<?php
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);
require_once("includes/time_config.in.php");

$mo_msg = '';
$mo_err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mo_work_hours_save'])) {
	if (!mo_form_token_ok('admin_work_schedule', isset($_POST['mo_token']) ? $_POST['mo_token'] : '')) {
		$mo_err = 'แบบฟอร์มหมดอายุหรือส่งซ้ำ กรุณาลองใหม่อีกครั้ง';
	} else {
		$res = mo_time_save_working_hours($_POST);
		if (!empty($res['ok'])) {
			$mo_msg = $res['message'];
			if (function_exists('mo_sec_audit_log')) {
				mo_sec_audit_log('work_schedule_save', (string)($_SESSION['admin_user'] ?? 'admin'), $mo_msg, 'admin');
			}
		} else {
			$mo_err = $res['error'];
		}
	}
}

$tcfg = mo_time_load_config();
$mo_token = mo_form_token_new('admin_work_schedule');

// นับจำนวนวันหยุดราชการในปีปัจจุบันเพื่อแสดงสรุปในเมนูย่อยที่ 2
$holiday_count = 0;
$cur_be_year = defined('MO_ACTIVE_YEAR') ? (string)MO_ACTIVE_YEAR : (string)(date('Y') + 543);
$holiday_helper = dirname(dirname(__FILE__)) . '/tkk6/holiday_helper.php';
if (is_file($holiday_helper)) {
	require_once($holiday_helper);
	$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
	if (function_exists('mo_tkk6_ensure_holidays_table')) {
		mo_tkk6_ensure_holidays_table($db);
		$y_esc = mysql_real_escape_string($cur_be_year);
		$rh = $db->select_query("SELECT COUNT(*) AS cnt FROM web_holidays WHERE yearla='{$y_esc}'");
		$hrow = $rh ? $db->fetch($rh) : false;
		$holiday_count = intval($hrow['cnt'] ?? 0);
	}
	$db->closedb();
}
?>
<div class="container-lg py-3 px-2 px-md-3" style="max-width:920px;">
<?php
mo_ui_page_header(
	'ตั้งวันและเวลาทำงาน',
	'กำหนดเวลาเริ่มต้น-สิ้นสุดเวลาทำการ และจัดการวันหยุดราชการของระบบ',
	array(
		array('label' => '← กลับหน้าจัดการระบบ', 'href' => 'index.php?name=admin&file=main', 'class' => 'btn-outline-secondary'),
	)
);
?>

	<!-- เมนูย่อยภายในหน้าตั้งวันและเวลาทำงาน -->
	<ul class="nav nav-pills gap-2 mb-3">
		<li class="nav-item">
			<a class="nav-link active fw-semibold" href="index.php?name=admin&amp;file=work_schedule">
				🕒 1. เวลาเริ่มต้นและสิ้นสุดเวลาทำการ
			</a>
		</li>
		<li class="nav-item">
			<a class="nav-link bg-white border text-dark fw-semibold" href="index.php?name=tkk6&amp;file=holidays">
				📅 2. จัดการวันหยุดราชการ
			</a>
		</li>
		<li class="nav-item">
			<a class="nav-link bg-white border text-dark fw-semibold" href="index.php?name=admin&amp;file=leave_policy">
				🏖️ 3. ตั้งค่าเกณฑ์วันลาพักผ่อน
			</a>
		</li>
	</ul>

<?php
mo_ui_alert($mo_msg, 'success');
mo_ui_alert($mo_err, 'danger');
?>

	<!-- เมนูย่อย 1: เวลาเริ่มต้นและสิ้นสุดเวลาทำการ -->
	<div class="card shadow-sm border mb-3">
		<div class="card-header bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
			<h6 class="fw-bold mb-0">🕒 1. กำหนดเวลาเริ่มต้น และเวลาสิ้นสุดเวลาทำการ</h6>
			<span class="badge text-bg-primary">ปัจจุบัน: <?=mo_e($tcfg['work_start']);?> – <?=mo_e($tcfg['work_end']);?> น.</span>
		</div>
		<div class="card-body">
			<form method="post" action="index.php?name=admin&amp;file=work_schedule">
				<input type="hidden" name="mo_token" value="<?=mo_e($mo_token);?>">
				<input type="hidden" name="mo_work_hours_save" value="1">
				<div class="row g-3 align-items-end">
					<div class="col-12 col-sm-4">
						<label class="form-label fw-semibold small" for="work_start">เวลาเริ่มต้นทำการ</label>
						<input id="work_start" type="time" name="work_start" class="form-control" value="<?=mo_e($tcfg['work_start']);?>" required>
					</div>
					<div class="col-12 col-sm-4">
						<label class="form-label fw-semibold small" for="work_end">เวลาสิ้นสุดทำการ</label>
						<input id="work_end" type="time" name="work_end" class="form-control" value="<?=mo_e($tcfg['work_end']);?>" required>
					</div>
					<div class="col-12 col-sm-4">
						<button type="submit" class="btn btn-primary fw-semibold w-100">บันทึกเวลาทำการ</button>
					</div>
				</div>
				<div class="form-text mt-2">
					ค่ามาตรฐานราชการ: เริ่มต้น <code>08:30</code> น. และสิ้นสุด <code>16:30</code> น. (บันทึกไว้ใน <code>includes/time_config.json</code>)
				</div>
			</form>
		</div>
	</div>

	<!-- เมนูย่อย 2: จัดการวันหยุดราชการ -->
	<div class="card shadow-sm border mb-3">
		<div class="card-header bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
			<h6 class="fw-bold mb-0">📅 2. จัดการวันหยุดราชการ</h6>
			<span class="badge text-bg-light border text-dark">ปี พ.ศ. <?=mo_e($cur_be_year);?>: <?=number_format($holiday_count);?> วัน</span>
		</div>
		<div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
			<div class="small text-muted">
				เพิ่ม แก้ไข หรือลบวันหยุดราชการประจำปี สำหรับใช้คำนวณวันลาและวันทำการของระบบ
			</div>
			<a href="index.php?name=tkk6&amp;file=holidays" class="btn btn-outline-primary fw-semibold px-4">
				เปิดหน้าจัดการวันหยุดราชการ →
			</a>
		</div>
	</div>

	<!-- เมนูย่อย 3: ตั้งค่าเกณฑ์วันลาพักผ่อน -->
	<div class="card shadow-sm border">
		<div class="card-header bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
			<h6 class="fw-bold mb-0">🏖️ 3. ตั้งค่าเกณฑ์วันลาพักผ่อนและวันลาสะสม</h6>
			<span class="badge text-bg-light border text-dark">รองรับการเปลี่ยนระเบียบ/กฎหมาย</span>
		</div>
		<div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
			<div class="small text-muted">
				กำหนดสิทธิวันลาประจำปี เงื่อนไขบรรจุใหม่ และเพดานสะสมแยกตามประเภทบุคลากร (ข้าราชการ / พนักงานราชการ / ลูกจ้างประจำ / ลูกจ้างชั่วคราว / จ้างเหมาบริการ)
			</div>
			<a href="index.php?name=admin&amp;file=leave_policy" class="btn btn-outline-primary fw-semibold px-4">
				เปิดหน้าตั้งค่าเกณฑ์วันลาพักผ่อน →
			</a>
		</div>
	</div>
</div>
