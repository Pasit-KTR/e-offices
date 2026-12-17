<?php
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);

$auth_db = defined('AUTH_DB_NAME') ? AUTH_DB_NAME : DB_NAME;
$db->connectdb($auth_db, DB_USERNAME, DB_PASSWORD);
@$db->select_query("CREATE TABLE IF NOT EXISTS `web_role_permissions` (
	`tier_key` VARCHAR(32) NOT NULL,
	`perm_key` VARCHAR(64) NOT NULL,
	`allowed` TINYINT(1) NOT NULL DEFAULT 0,
	`updated_at` INT(11) NOT NULL DEFAULT 0,
	PRIMARY KEY (`tier_key`, `perm_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$tiers    = mo_role_tiers_meta();
$perms    = mo_role_permissions_meta();
$defaults = mo_role_permissions_defaults();
$flash    = '';
$flashCls = 'alert-success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$act = trim((string)($_POST['mo_rp_action'] ?? 'save'));
	$now = time();
	if ($act === 'reset') {
		@$db->select_query("DELETE FROM `web_role_permissions`");
		$flash = 'คืนค่าเริ่มต้นระดับสิทธิ์การใช้ระบบทั้ง 6 ระดับเรียบร้อยแล้ว';
	} else {
		$posted = isset($_POST['perm']) && is_array($_POST['perm']) ? $_POST['perm'] : array();
		foreach ($tiers as $tk => $tinfo) {
			foreach ($perms as $pk => $pinfo) {
				$allow = !empty($posted[$tk][$pk]) ? 1 : 0;
				$tk_e = mysql_real_escape_string($tk);
				$pk_e = mysql_real_escape_string($pk);
				@$db->select_query("INSERT INTO `web_role_permissions` (`tier_key`, `perm_key`, `allowed`, `updated_at`)
					VALUES ('{$tk_e}', '{$pk_e}', {$allow}, {$now})
					ON DUPLICATE KEY UPDATE `allowed` = {$allow}, `updated_at` = {$now}");
			}
		}
		$flash = 'บันทึกระดับสิทธิ์การใช้ระบบเรียบร้อยแล้ว มีผลทันทีกับผู้ใช้ทุกระดับ';
	}
	mo_role_permissions_load(true);
}

$matrix = mo_role_permissions_load(true);

// นับจำนวนบุคลากรที่ใช้งานอยู่ในแต่ละระดับสิทธิ์ (web_user อยู่ในฐานข้อมูลบุคลากร mo_user_auth_db)
$tier_counts = array();
foreach ($tiers as $tk => $tinfo) $tier_counts[$tk] = 0;
$user_db = function_exists('mo_user_auth_db') ? mo_user_auth_db() : $auth_db;
if ($user_db !== $auth_db) $db->connectdb($user_db, DB_USERNAME, DB_PASSWORD);
$q_u = $db->select_query("SELECT work, level FROM `" . TB_user . "` WHERE status='1'");
while ($q_u && ($ur = $db->fetch($q_u))) {
	$ut = mo_get_user_tier($ur);
	if (isset($tier_counts[$ut])) $tier_counts[$ut]++;
}
if ($user_db !== DB_NAME) $db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);

$extra_role_list = array(
	array('icon' => '📥', 'name' => 'สารบรรณกลาง',         'desc' => 'รับหนังสือจากหน่วยงานภายนอก/โรงเรียน และจัดการทะเบียนรับกลาง'),
	array('icon' => '👔', 'name' => 'ผอ.กลุ่ม (ปฏิบัติแทน)', 'desc' => 'ตรวจ/อนุมัติเอกสารระดับกลุ่ม และจัดการผู้ปฏิบัติงานแทน ผอ.กลุ่ม'),
	array('icon' => '📋', 'name' => 'เลขาหน้าห้อง',         'desc' => 'จัดการการปฏิบัติราชการ บันทึกข้อความลงนัด/มอบหมายงาน'),
	array('icon' => '🏖️', 'name' => 'เจ้าหน้าที่รับเรื่องลา / ควบคุมสมุดลงเวลา (เจ้าหน้าที่สำนักงาน)', 'desc' => 'ดูแลบัญชีลงเวลาปฏิบัติงาน ทะเบียนลา ยกเลิกวันลา ปีการลา และวันลาสะสม เฉพาะเจ้าหน้าที่สำนักงาน'),
	array('icon' => '🏖️', 'name' => 'เจ้าหน้าที่รับเรื่องลา (ผู้บริหารสถานศึกษา)', 'desc' => 'รับเรื่องและเสนอใบลาของผู้บริหารสถานศึกษาไปยัง ผอ.สำนักงาน / รอง ผอ. / รักษาการ รวมถึงจัดการวันลาสะสมและทะเบียนลาของผู้บริหารสถานศึกษา'),
	array('icon' => '✈️', 'name' => 'เจ้าหน้าที่ไปราชการ',   'desc' => 'ดูแลทะเบียนไปราชการสำนักงาน/โรงเรียน และสถิติไปราชการ'),
	array('icon' => '🚗', 'name' => 'เจ้าหน้าที่จองรถ',      'desc' => 'จัดการคำขอใช้รถยนต์ราชการและตารางรถ'),
	array('icon' => '📊', 'name' => 'เจ้าหน้าที่แผนงาน',     'desc' => 'ดูแลงานด้านแผนงานและโครงการ'),
	array('icon' => '💰', 'name' => 'เจ้าหน้าที่การเงิน',    'desc' => 'ดูแลงานด้านการเงินและงบประมาณ'),
	array('icon' => '🔒', 'name' => 'เจ้าหน้าที่หนังสือลับ', 'desc' => 'เข้าถึงทะเบียนรับ/ส่ง/คำสั่งหนังสือลับทั้งหมดของสำนักงาน'),
);
?>
<div class="container-lg py-3 px-2 px-md-3" style="max-width:1040px;">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
		<div>
			<h2 class="h5 fw-bold text-dark mb-1">🛡️ จัดการระดับสิทธิ์การใช้ระบบ (6 ระดับ)</h2>
			<div class="small text-muted">กำหนดและตรวจสอบว่าผู้ใช้แต่ละระดับสิทธิ์สามารถเห็นเมนูและใช้งานส่วนใดในระบบได้บ้าง</div>
		</div>
		<div class="d-flex flex-wrap gap-2">
			<a href="?name=admin&amp;file=user_cp" class="btn btn-outline-primary btn-sm fw-semibold">👥 จัดการบุคลากรเขต</a>
			<a href="?name=admin&amp;file=main" class="btn btn-outline-secondary btn-sm fw-semibold">&larr; หน้าหลักผู้ดูแลระบบ</a>
		</div>
	</div>

	<?php if ($flash !== ''): ?>
		<div class="alert <?= $flashCls ?> py-2 px-3 small fw-semibold"><?= mo_e($flash) ?></div>
	<?php endif; ?>

	<!-- สรุปจำนวนผู้ใช้ในแต่ละระดับ -->
	<div class="row row-cols-2 row-cols-sm-3 row-cols-lg-6 g-2 mb-4">
		<?php foreach ($tiers as $tk => $tinfo): ?>
		<div class="col">
			<div class="card border-0 shadow-sm h-100">
				<div class="card-body p-3 text-center">
					<span class="badge <?= $tinfo['badge'] ?> mb-2"><?= mo_e($tinfo['short']) ?></span>
					<div class="h4 fw-bold text-dark mb-0"><?= number_format($tier_counts[$tk] ?? 0) ?></div>
					<div class="text-muted" style="font-size:.75rem;">คนใช้งานอยู่</div>
					<div class="text-secondary mt-1" style="font-size:.7rem;">level=<?= mo_e($tinfo['level']) ?> · work=<?= mo_e($tinfo['work']) ?></div>
				</div>
			</div>
		</div>
		<?php endforeach; ?>
	</div>

	<!-- ตารางกำหนดสิทธิ์แบบสวิตช์ -->
	<form method="post" action="?name=admin&amp;file=role_permissions" class="card border-0 shadow-sm mb-4">
		<div class="card-header bg-white py-3 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
			<div>
				<div class="fw-bold text-dark">ตารางสิทธิ์การใช้งานแยกตามระดับ</div>
				<div class="small text-muted">เปิด/ปิดสวิตช์แล้วกดบันทึก การตั้งค่าจะมีผลทันทีทั้งหน้าแรกและสิทธิ์เข้าถึงโมดูล</div>
			</div>
			<div class="d-flex gap-2">
				<button type="submit" name="mo_rp_action" value="reset" class="btn btn-outline-secondary btn-sm" onclick="return confirm('ยืนยันคืนค่าเริ่มต้นระดับสิทธิ์ทั้งหมด?');">คืนค่าเริ่มต้น</button>
				<button type="submit" name="mo_rp_action" value="save" class="btn btn-primary btn-sm fw-semibold px-3">💾 บันทึกการตั้งค่า</button>
			</div>
		</div>
		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0">
				<thead class="table-light">
					<tr>
						<th style="min-width:240px;">ความสามารถ / เมนูในระบบ</th>
						<?php foreach ($tiers as $tk => $tinfo): ?>
						<th class="text-center text-nowrap" style="width:120px;">
							<span class="badge <?= $tinfo['badge'] ?>"><?= mo_e($tinfo['short']) ?></span>
						</th>
						<?php endforeach; ?>
					</tr>
				</thead>
				<tbody>
					<?php
					$sections = array(
						'saraban' => 'หมวด 1: เมนูในระบบสารบรรณอิเลกทรอนิกส์ (เปิด/ปิดรายเมนู)',
						'general' => 'หมวด 2: รายงาน หนังสือลับ และสิทธิ์ปฏิบัติหน้าที่เพิ่มเติม',
					);
					$colspan = count($tiers) + 1;
					foreach ($sections as $secKey => $secTitle):
					?>
					<tr class="table-primary">
						<td colspan="<?= $colspan ?>" class="fw-bold small py-2 px-3 text-primary-emphasis"><?= mo_e($secTitle) ?></td>
					</tr>
					<?php foreach ($perms as $pk => $pinfo):
						if (($pinfo['group'] ?? 'general') !== $secKey) continue;
					?>
					<tr>
						<td>
							<div class="fw-semibold text-dark small"><?= mo_e($pinfo['label']) ?></div>
							<div class="text-muted" style="font-size:.76rem;"><?= mo_e($pinfo['desc']) ?></div>
						</td>
						<?php foreach ($tiers as $tk => $tinfo):
							$checked = !empty($matrix[$tk][$pk]);
							$swId = 'rp_' . $tk . '_' . $pk;
						?>
						<td class="text-center">
							<div class="form-check form-switch d-inline-flex justify-content-center m-0">
								<input class="form-check-input" type="checkbox" role="switch" id="<?= mo_e($swId) ?>" name="perm[<?= mo_e($tk) ?>][<?= mo_e($pk) ?>]" value="1"<?= $checked ? ' checked' : '' ?> style="cursor:pointer;">
							</div>
						</td>
						<?php endforeach; ?>
					</tr>
					<?php endforeach; ?>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<div class="card-footer bg-white py-3 px-3 px-md-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
			<div class="small text-muted">
				💡 หากมีการกำหนด <strong>สิทธิ์ปฏิบัติหน้าที่เพิ่มเติม</strong> ให้รายบุคคลในหน้า <a href="?name=admin&amp;file=user_cp" class="fw-semibold">แก้ไขข้อมูลบุคลากร &amp; กำหนดสิทธิ์</a> ระบบจะยึดค่าที่กำหนดในหน้ารายบุคคลเป็นหลัก
			</div>
			<button type="submit" name="mo_rp_action" value="save" class="btn btn-primary fw-semibold px-4">💾 บันทึกการตั้งค่า</button>
		</div>
	</form>

	<!-- คำอธิบายสิทธิ์ปฏิบัติหน้าที่เพิ่มเติม 11 รายการ -->
	<div class="card border-0 shadow-sm">
		<div class="card-header bg-white py-3 px-3 px-md-4">
			<div class="fw-bold text-dark">📋 รายการสิทธิ์ปฏิบัติหน้าที่เพิ่มเติม (สวิตช์เสริมรายบุคคล)</div>
			<div class="small text-muted">กำหนดเพิ่มเติมให้รายบุคคลได้ที่หน้า <a href="?name=admin&amp;file=user_cp" class="fw-semibold">จัดการบุคลากรเขต</a> (เฉพาะระดับที่เปิดสวิตช์ "กำหนดสิทธิ์ปฏิบัติหน้าที่เพิ่มเติม" ด้านบน)</div>
		</div>
		<div class="card-body p-3 p-md-4">
			<div class="row g-2">
				<?php foreach ($extra_role_list as $er): ?>
				<div class="col-12 col-md-6">
					<div class="p-2 px-3 rounded border bg-light-subtle h-100">
						<div class="fw-semibold small text-dark"><?= $er['icon'] ?> <?= mo_e($er['name']) ?></div>
						<div class="text-muted" style="font-size:.78rem;"><?= mo_e($er['desc']) ?></div>
					</div>
				</div>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
</div>
