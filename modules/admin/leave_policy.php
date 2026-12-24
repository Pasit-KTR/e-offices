<?php
/**
 * ตั้งค่าเกณฑ์วันลาพักผ่อนและวันลาสะสมตามประเภทบุคลากร (?name=admin&file=leave_policy)
 * รองรับการปรับตัวเลขเมื่อระเบียบ/กฎหมายเปลี่ยนแปลง (บันทึกใน includes/leave_policy_config.json)
 */
$is_admin = !empty($_SESSION['admin_user']);
$is_leave_officer = false;
if ($is_admin) {
	CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd'] ?? '');
} else {
	CheckUser($_SESSION['user_user'] ?? '', $_SESSION['user_pwd'] ?? '');
	$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
	if (function_exists('mo_ensure_la_school_column')) {
		mo_ensure_la_school_column($db);
	}
	$u_esc = mysql_real_escape_string((string)($_SESSION['user_user'] ?? ''));
	$me = $db->fetch($db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$u_esc}' LIMIT 1")) ?: array();
	$db->closedb();
	if (function_exists('mo_tkk6_merge_auth_role_flags')) {
		$me = mo_tkk6_merge_auth_role_flags($me);
	}
	$is_leave_officer = (function_exists('mo_is_office_leave_officer') && mo_is_office_leave_officer($me))
		|| (function_exists('mo_is_school_leave_officer') && mo_is_school_leave_officer($me))
		|| (intval($me['status'] ?? 0) === 1 && ((string)($me['la'] ?? '') === '10' || (string)($me['work'] ?? '') === '10' || (string)($me['la_school'] ?? '') === '22' || (string)($me['work'] ?? '') === '22'));
	if (!$is_leave_officer) {
		echo '<div class="container-md my-4"><div class="alert alert-danger border-0 shadow-sm">⛔ สิทธิ์การเข้าถึงจำกัดเฉพาะผู้ดูแลระบบหรือเจ้าหน้าที่วันลาเท่านั้น</div><a href="javascript:history.back();" class="btn btn-outline-secondary btn-sm">&larr; ย้อนกลับ</a></div>';
		return;
	}
}

require_once dirname(dirname(__DIR__)) . '/includes/leave_policy.in.php';

$mo_msg = '';
$mo_err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mo_leave_policy_action'])) {
	if (!mo_form_token_ok('admin_leave_policy', (string)($_POST['mo_token'] ?? ''))) {
		$mo_err = 'แบบฟอร์มหมดอายุหรือส่งซ้ำ กรุณาลองใหม่อีกครั้ง';
	} else {
		$act = trim((string)$_POST['mo_leave_policy_action']);
		if ($act === 'reset') {
			$res = mo_leave_policy_reset();
		} elseif ($act === 'toggle_auto') {
			$want = !empty($_POST['auto_leave_system']);
			$res = mo_leave_policy_set_auto($want);
		} else {
			$res = mo_leave_policy_save((array)($_POST['policy'] ?? array()));
		}
		if (!empty($res['ok'])) {
			$mo_msg = (string)$res['message'];
			if (function_exists('mo_sec_audit_log')) {
				$actor = (string)($_SESSION['admin_user'] ?? ($_SESSION['user_user'] ?? 'staff'));
				mo_sec_audit_log('leave_policy_' . $act, $actor, $mo_msg, $is_admin ? 'admin' : 'user');
			}
		} else {
			$mo_err = (string)($res['error'] ?? 'เกิดข้อผิดพลาดในการบันทึก');
		}
	}
}

$policy_cfg = mo_leave_policy_load();
$auto_on    = !empty($policy_cfg['auto_leave_system']);
$mo_token   = mo_form_token_new('admin_leave_policy');
?>
<div class="container-xl py-3 px-2 px-md-3" style="max-width:1120px;">
<?php
$hdr_actions = array(
	array('label' => '📋 ทะเบียนวันลาสะสม', 'href' => 'index.php?name=tkk6&file=tkk6cat', 'class' => 'btn-outline-primary'),
);
if ($is_admin) {
	$hdr_actions[] = array('label' => '← กลับหน้าตั้งวันและเวลาทำงาน', 'href' => 'index.php?name=admin&file=work_schedule', 'class' => 'btn-outline-secondary');
}
mo_ui_page_header(
	'ตั้งค่าเกณฑ์วันลาพักผ่อนและวันลาสะสม',
	'กำหนดสิทธิวันลาประจำปี เงื่อนไขปีแรก และเพดานการสะสมแยกตามประเภทบุคลากร (ปรับเปลี่ยนได้เมื่อระเบียบ/กฎหมายเปลี่ยน)',
	$hdr_actions
);
?>

<?php if ($is_admin): ?>
	<ul class="nav nav-pills gap-2 mb-3">
		<li class="nav-item">
			<a class="nav-link bg-white border text-dark fw-semibold" href="index.php?name=admin&amp;file=work_schedule">
				🕒 1. เวลาเริ่มต้นและสิ้นสุดเวลาทำการ
			</a>
		</li>
		<li class="nav-item">
			<a class="nav-link bg-white border text-dark fw-semibold" href="index.php?name=tkk6&amp;file=holidays">
				📅 2. จัดการวันหยุดราชการ
			</a>
		</li>
		<li class="nav-item">
			<a class="nav-link active fw-semibold" href="index.php?name=admin&amp;file=leave_policy">
				🏖️ 3. ตั้งค่าเกณฑ์วันลาพักผ่อน
			</a>
		</li>
	</ul>
<?php endif; ?>

<?php
mo_ui_alert($mo_msg, 'success');
mo_ui_alert($mo_err, 'danger');
?>

	<!-- สวิตช์ เปิด / ปิด ระบบตรวจสอบและส่งใบลาอัตโนมัติ -->
	<div class="card border-0 shadow-sm mb-3 <?= $auto_on ? 'border-start border-success border-4' : 'border-start border-secondary border-4'; ?>">
		<div class="card-body py-3 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
			<div style="max-width:720px;">
				<div class="d-flex flex-wrap align-items-center gap-2 mb-1">
					<h6 class="fw-bold mb-0 text-dark">🤖 ระบบตรวจสอบและส่งใบลาอัตโนมัติ (ข้ามเจ้าหน้าที่วันลา)</h6>
					<?php if ($auto_on): ?>
						<span class="badge rounded-pill text-bg-success px-3 py-1">🟢 เปิดใช้งานอยู่</span>
					<?php else: ?>
						<span class="badge rounded-pill text-bg-secondary px-3 py-1">⚪ ปิดอยู่ (ใช้ระบบเดิมผ่านเจ้าหน้าที่วันลา)</span>
					<?php endif; ?>
				</div>
				<div class="small text-muted">
					<?php if ($auto_on): ?>
						ใบลาใหม่จะคำนวณปีงบประมาณและวันลาพักผ่อนสะสมอัตโนมัติ แสดงคำว่า <strong>"ตรวจสอบโดยระบบ"</strong> และส่งตรงถึง ผอ.กลุ่มงาน / ผู้บริหาร โดยไม่ต้องผ่านเจ้าหน้าที่วันลา
					<?php else: ?>
						ใบลาใหม่จะยังคงส่งผ่าน <strong>เจ้าหน้าที่วันลา</strong> เหมือนเดิมทุกขั้นตอน — สามารถทยอยกรอก <em>ประเภทบุคลากร / วันที่บรรจุ</em> และตั้งค่าเกณฑ์ด้านล่างเตรียมไว้ล่วงหน้าได้ เมื่อพร้อมแล้วค่อยกดเปิดใช้งานที่นี่ครับ
					<?php endif; ?>
				</div>
			</div>
			<form method="post" action="index.php?name=admin&amp;file=leave_policy" class="m-0" onsubmit="return confirm('<?= $auto_on ? 'ยืนยันการปิดระบบใบลาอัตโนมัติ (กลับไปใช้ระบบเดิมผ่านเจ้าหน้าที่วันลา)?' : 'ยืนยันการเปิดใช้งานระบบใบลาอัตโนมัติ (ตรวจสอบโดยระบบ · ข้ามขั้นตอนเจ้าหน้าที่วันลา)?'; ?>');">
				<input type="hidden" name="mo_token" value="<?= mo_e($mo_token); ?>">
				<input type="hidden" name="mo_leave_policy_action" value="toggle_auto">
				<input type="hidden" name="auto_leave_system" value="<?= $auto_on ? '0' : '1'; ?>">
				<?php if ($auto_on): ?>
					<button type="submit" class="btn btn-outline-danger fw-semibold px-4">⏸️ ปิดระบบอัตโนมัติ</button>
				<?php else: ?>
					<button type="submit" class="btn btn-success fw-semibold px-4">▶️ เปิดใช้งานระบบอัตโนมัติ</button>
				<?php endif; ?>
			</form>
		</div>
	</div>

	<div class="alert alert-info border-0 shadow-sm small mb-3">
		<div class="fw-bold mb-1">💡 หลักการคำนวณอัตโนมัติของระบบ</div>
		<ul class="mb-0 ps-3">
			<li><strong>ปีงบประมาณราชการ:</strong> นับตั้งแต่ <code>1 ตุลาคม</code> ถึง <code>30 กันยายน</code> ของปีถัดไป (ระบบคำนวณอัตโนมัติจากวันที่เริ่มลา)</li>
			<li><strong>อายุราชการ / อายุงาน:</strong> คำนวณจาก <strong>วันที่บรรจุ / วันเริ่มปฏิบัติงาน</strong> ที่บันทึกไว้ในข้อมูลบุคลากร (<code>user_cp</code> / <code>user_cp_school</code>)</li>
			<li><strong>ข้าราชการ/พนักงานราชการย้ายมา:</strong> กรอกวันบรรจุเดิมในข้อมูลบุคลากร และกรอกยอดสะสม/วันลาที่ใช้ไปแล้วจากหน่วยงานเดิม 1 ครั้งในหน้า <a href="index.php?name=tkk6&amp;file=tkk6cat" class="fw-semibold">ทะเบียนวันลาสะสม</a></li>
		</ul>
	</div>

	<form method="post" action="index.php?name=admin&amp;file=leave_policy">
		<input type="hidden" name="mo_token" value="<?= mo_e($mo_token); ?>">
		<input type="hidden" name="mo_leave_policy_action" value="save">

		<div class="card border-0 shadow-sm mb-3">
			<div class="card-header bg-light d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
				<h6 class="fw-bold mb-0">🏖️ ตารางเกณฑ์สิทธิลาพักผ่อนและการสะสมแยกตามประเภทบุคลากร</h6>
				<?php if (!empty($policy_cfg['updated_at'])): ?>
					<span class="badge text-bg-light border text-secondary">อัปเดตล่าสุด: <?= mo_e(ThaiTimeConvert($policy_cfg['updated_at'], '', '2')); ?></span>
				<?php else: ?>
					<span class="badge text-bg-success-subtle text-success border border-success-subtle">ค่ามาตรฐานตามระเบียบราชการ</span>
				<?php endif; ?>
			</div>
			<div class="table-responsive">
				<table class="table table-bordered table-hover align-middle mb-0 small">
					<thead class="table-light text-center">
						<tr>
							<th style="min-width:155px;">ประเภทบุคลากร</th>
							<th style="width:105px;">สิทธิต่อปี<br><span class="text-muted fw-normal">(วันทำการ)</span></th>
							<th style="width:110px;">ปีแรกต้องครบ<br><span class="text-muted fw-normal">(เดือน)</span></th>
							<th style="width:85px;">สะสมได้</th>
							<th style="width:110px;">สะสมเมื่อครบ<br><span class="text-muted fw-normal">(ปีขึ้นไป)</span></th>
							<th style="width:115px;">ยกยอดสะสมสูงสุด<br><span class="text-muted fw-normal">(วัน/ปี)</span></th>
							<th style="width:115px;">เพดานรวมขั้นที่ 1<br><span class="text-muted fw-normal">(วันทำการ)</span></th>
							<th style="width:115px;">เงื่อนไขขั้นที่ 2<br><span class="text-muted fw-normal">(อายุงาน ≥ ปี)</span></th>
							<th style="width:115px;">เพดานรวมขั้นที่ 2<br><span class="text-muted fw-normal">(วันทำการ)</span></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ($policy_cfg['types'] as $tk => $r): ?>
							<tr>
								<td class="fw-semibold text-dark">
									<?= mo_e($r['label']); ?>
									<div class="text-muted font-monospace" style="font-size:0.72rem;"><?= mo_e($tk); ?></div>
								</td>
								<td>
									<input type="number" step="0.5" min="0" max="60" name="policy[<?= mo_e($tk); ?>][annual_days]" class="form-control form-control-sm text-center fw-semibold" value="<?= mo_e($r['annual_days']); ?>">
								</td>
								<td>
									<input type="number" step="1" min="0" max="36" name="policy[<?= mo_e($tk); ?>][min_months_first_year]" class="form-control form-control-sm text-center" value="<?= intval($r['min_months_first_year']); ?>">
								</td>
								<td class="text-center">
									<div class="form-check form-switch d-inline-block m-0">
										<input class="form-check-input" type="checkbox" role="switch" name="policy[<?= mo_e($tk); ?>][can_carry]" value="1"<?= !empty($r['can_carry']) ? ' checked' : ''; ?>>
									</div>
								</td>
								<td>
									<input type="number" step="1" min="0" max="30" name="policy[<?= mo_e($tk); ?>][min_years_to_carry]" class="form-control form-control-sm text-center" value="<?= intval($r['min_years_to_carry']); ?>">
								</td>
								<td>
									<input type="number" step="0.5" min="0" max="60" name="policy[<?= mo_e($tk); ?>][max_carry_days]" class="form-control form-control-sm text-center" value="<?= mo_e($r['max_carry_days']); ?>">
								</td>
								<td>
									<input type="number" step="0.5" min="0" max="90" name="policy[<?= mo_e($tk); ?>][tier1_max_total]" class="form-control form-control-sm text-center fw-semibold text-primary" value="<?= mo_e($r['tier1_max_total']); ?>">
								</td>
								<td>
									<input type="number" step="1" min="0" max="50" name="policy[<?= mo_e($tk); ?>][tier2_min_years]" class="form-control form-control-sm text-center" value="<?= intval($r['tier2_min_years']); ?>" title="ใส่ 0 หากไม่มีขั้นที่ 2">
								</td>
								<td>
									<input type="number" step="0.5" min="0" max="90" name="policy[<?= mo_e($tk); ?>][tier2_max_total]" class="form-control form-control-sm text-center fw-semibold text-success" value="<?= mo_e($r['tier2_max_total']); ?>">
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
				<div class="small text-muted">
					บันทึกไว้ที่ <code>includes/leave_policy_config.json</code> (ไม่ถูกเขียนทับเมื่อกดอัปเดตระบบ)
				</div>
				<div class="d-flex flex-wrap gap-2">
					<button type="submit" class="btn btn-primary fw-semibold px-4">💾 บันทึกเกณฑ์วันลาพักผ่อน</button>
				</div>
			</div>
		</div>
	</form>

	<form method="post" action="index.php?name=admin&amp;file=leave_policy" class="text-end" onsubmit="return confirm('ยืนยันการคืนค่าเกณฑ์วันลาพักผ่อนทั้งหมดกลับเป็นค่ามาตรฐานตามระเบียบราชการ?');">
		<input type="hidden" name="mo_token" value="<?= mo_e($mo_token); ?>">
		<input type="hidden" name="mo_leave_policy_action" value="reset">
		<button type="submit" class="btn btn-outline-secondary btn-sm">↺ คืนค่ามาตรฐานตามระเบียบราชการ</button>
	</form>
</div>
