<?php
$is_admin = !empty($_SESSION['admin_user']);
if ($is_admin) {
	CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd'] ?? '');
} else {
	CheckUser($_SESSION['user_user'] ?? '', $_SESSION['user_pwd'] ?? '');
}

require_once __DIR__ . '/holiday_helper.php';
require_once dirname(dirname(__DIR__)) . '/includes/leave_policy.in.php';

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
if (function_exists('mo_ensure_la_school_column')) {
	mo_ensure_la_school_column($db);
}
mo_leave_policy_ensure_schema($db);

$me = array();
if (!empty($_SESSION['user_user'])) {
	$me_user = mysql_real_escape_string((string)$_SESSION['user_user']);
	$res_me = $db->select_query("SELECT * FROM " . TB_user . " WHERE username = '{$me_user}' LIMIT 1");
	$me = $res_me ? ($db->fetch($res_me) ?: array()) : array();
	if (function_exists('mo_tkk6_merge_auth_role_flags')) {
		$me = mo_tkk6_merge_auth_role_flags($me);
	}
}

$is_office_la = function_exists('mo_is_office_leave_officer')
	? mo_is_office_leave_officer($me)
	: (intval($me['status'] ?? 0) === 1 && ((string)($me['work'] ?? '') === '10' || (string)($me['la'] ?? '') === '10'));
$is_school_la = function_exists('mo_is_school_leave_officer')
	? mo_is_school_leave_officer($me)
	: (intval($me['status'] ?? 0) === 1 && ((string)($me['la_school'] ?? '') === '22' || (string)($me['work'] ?? '') === '22'));

// ตรวจสิทธิ์ เจ้าหน้าที่วันลา หรือผู้ดูแลระบบ
if (!$is_admin && !$is_office_la && !$is_school_la) {
	echo '<div class="container-xl py-4 px-2 px-md-3">';
	mo_ui_alert('หน้านี้สำหรับเจ้าหน้าที่วันลาหรือผู้ดูแลระบบเท่านั้น', 'warning', false);
	echo '</div>';
	return;
}

$req_scope = trim((string)($_GET['scope'] ?? $_POST['scope'] ?? ''));
if (($req_scope === 'school' && ($is_school_la || $is_admin)) || (!$is_admin && !$is_office_la && $is_school_la)) {
	$scope = 'school';
} else {
	$scope = 'office';
}

// ปีงบประมาณอัตโนมัติ (รองรับเลือกดูปีงบอื่นได้)
$auto_fy = mo_tkk6_fiscal_year_be();
$yearla_name = trim((string)($_GET['yearla'] ?? $_POST['yearla'] ?? ''));
if ($yearla_name === '' || !preg_match('/^25\d{2}$/', $yearla_name)) {
	$yearla_name = $auto_fy;
}
$yl_esc = mysql_real_escape_string($yearla_name);
$scope_qs = ($scope === 'school' ? '&amp;scope=school' : '') . '&amp;yearla=' . urlencode($yearla_name);

$mo_msg = '';
$mo_err = '';

// กดคำนวณ / ยกยอดวันลาพักผ่อนสะสมอัตโนมัติทั้งชุดตามระเบียบ
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['mo_action'] ?? '') === 'auto_rollover_all') {
	if (!mo_form_token_ok('tkk6cat_rollover', (string)($_POST['mo_token'] ?? ''))) {
		$mo_err = 'แบบฟอร์มหมดอายุหรือส่งซ้ำ กรุณาลองใหม่อีกครั้ง';
	} else {
		$refresh_auto = !empty($_POST['refresh_auto']);
		$sql_targets = ($scope === 'school')
			? "SELECT * FROM " . TB_user . " WHERE level = '3' AND status = '4'"
			: "SELECT * FROM " . TB_user . " WHERE level > 3 AND status != '2'";
		$qt = $db->select_query($sql_targets);
		$created_n = 0;
		$updated_n = 0;
		$skipped_manual = 0;
		while ($qt && ($tu = $db->fetch($qt))) {
			$tuid = intval($tu['id'] ?? 0);
			if ($tuid <= 0) continue;
			$q_ex = $db->select_query("SELECT id, is_manual_override FROM " . TB_TKK6_CAT . " WHERE cat='{$tuid}' AND yearla='{$yl_esc}' LIMIT 1");
			$ex = $q_ex ? $db->fetch($q_ex) : false;
			if ($ex) {
				if (!$refresh_auto) {
					continue;
				}
				if (!empty($ex['is_manual_override'])) {
					$skipped_manual++;
					continue;
				}
				mo_leave_policy_auto_rollover_user($db, $tu, $yearla_name, true);
				$updated_n++;
			} else {
				mo_leave_policy_auto_rollover_user($db, $tu, $yearla_name, false);
				$created_n++;
			}
		}
		$mo_msg = "คำนวณและยกยอดวันลาพักผ่อนอัตโนมัติ ปีงบประมาณ {$yearla_name} เรียบร้อยแล้ว (สร้างใหม่ {$created_n} คน"
			. ($updated_n > 0 ? ", คำนวณอัปเดต {$updated_n} คน" : '')
			. ($skipped_manual > 0 ? ", ข้ามรายการที่กำหนดเอง {$skipped_manual} คน" : '')
			. ')';
		if (function_exists('mo_sec_audit_log')) {
			$actor = (string)($_SESSION['admin_user'] ?? ($_SESSION['user_user'] ?? 'staff'));
			mo_sec_audit_log('tkk6cat_auto_rollover', $actor, $mo_msg, $is_admin ? 'admin' : 'user');
		}
	}
}

$mo_token = mo_form_token_new('tkk6cat_rollover');

// โหลดกลุ่มงานตามลำดับมาตรฐาน
$workgroups = array();
if ($scope === 'office' && defined('TB_WORKING_CAT')) {
	$res_wk = $db->select_query("SELECT id, category_name FROM " . TB_WORKING_CAT . " ORDER BY " . mo_workgroup_order_sql());
	if ($res_wk) {
		while ($w = $db->fetch($res_wk)) {
			$workgroups[intval($w['id'])] = trim((string)$w['category_name']);
		}
	}
}

// รายการปีงบประมาณสำหรับ dropdown
$fy_choices = array((string)(intval($auto_fy) + 1), $auto_fy, (string)(intval($auto_fy) - 1));
$q_fy = $db->select_query("SELECT DISTINCT yearla FROM " . TB_TKK6_CAT . " WHERE yearla != '' ORDER BY yearla DESC LIMIT 6");
while ($q_fy && ($fyr = $db->fetch($q_fy))) {
	$v = trim((string)($fyr['yearla'] ?? ''));
	if ($v !== '' && !in_array($v, $fy_choices, true)) $fy_choices[] = $v;
}
rsort($fy_choices);

// โหลดบุคลากร + สิทธิวันลาของปีงบประมาณนี้
$users = array();
$wg_counts = array();
$recorded_cnt = 0;

if ($scope === 'school') {
	$res_u = $db->select_query(
		"SELECT u.id, u.category_name, u.posit, u.working, u.school, u.personnel_type, u.hire_date, "
		. "c.id AS cat_id, c.cumulative, c.claim, c.prev_used_rest, c.prev_used_sick, c.prev_used_personal, c.is_manual_override "
		. "FROM " . TB_user . " u "
		. "LEFT JOIN " . TB_TKK6_CAT . " c ON c.id = (SELECT MIN(id) FROM " . TB_TKK6_CAT . " WHERE cat = u.id AND yearla = '{$yl_esc}') "
		. "WHERE u.level = '3' AND u.status = '4' "
		. "ORDER BY u.school ASC, u.category_name ASC"
	);
	if ($res_u) {
		while ($u = $db->fetch($res_u)) {
			$users[] = $u;
			if (!empty($u['cat_id'])) $recorded_cnt++;
		}
	}
} else {
	$wg_join = defined('TB_WORKING_CAT') ? ("LEFT JOIN " . TB_WORKING_CAT . " w ON w.id = u.working ") : '';
	$wg_ord  = defined('TB_WORKING_CAT') ? ("(CASE WHEN w.id IS NULL THEN 1 ELSE 0 END) ASC, " . mo_workgroup_order_sql('w') . ", ") : '';
	$res_u = $db->select_query(
		"SELECT u.id, u.category_name, u.posit, u.working, u.personnel_type, u.hire_date, "
		. "c.id AS cat_id, c.cumulative, c.claim, c.prev_used_rest, c.prev_used_sick, c.prev_used_personal, c.is_manual_override "
		. "FROM " . TB_user . " u "
		. $wg_join
		. "LEFT JOIN " . TB_TKK6_CAT . " c ON c.id = (SELECT MIN(id) FROM " . TB_TKK6_CAT . " WHERE cat = u.id AND yearla = '{$yl_esc}') "
		. "WHERE u.level > 3 AND u.status != '2' "
		. "ORDER BY {$wg_ord}u.working ASC, " . mo_user_order_sql('u')
	);
	if ($res_u) {
		while ($u = $db->fetch($res_u)) {
			$users[] = $u;
			$wid = intval($u['working'] ?? 0);
			$wg_counts[$wid] = ($wg_counts[$wid] ?? 0) + 1;
			if (!empty($u['cat_id'])) $recorded_cnt++;
		}
	}
}
$type_opts = mo_leave_policy_type_options();
?>
<div class="container-xl py-3 px-2 px-md-3">
<?php
$header_actions = array();
if ($is_admin || ($is_office_la && $is_school_la)) {
	$header_actions[] = array(
		'label' => '🏢 เจ้าหน้าที่สำนักงาน',
		'href'  => '?name=tkk6&file=tkk6cat&yearla=' . urlencode($yearla_name),
		'class' => ($scope === 'office') ? 'btn-primary' : 'btn-outline-secondary',
	);
	$header_actions[] = array(
		'label' => '🏫 ผู้บริหารสถานศึกษา',
		'href'  => '?name=tkk6&file=tkk6cat&scope=school&yearla=' . urlencode($yearla_name),
		'class' => ($scope === 'school') ? 'btn-primary' : 'btn-outline-secondary',
	);
}
$header_actions[] = array(
	'label' => '⚙️ ตั้งค่าเกณฑ์วันลาพักผ่อน',
	'href'  => '?name=admin&file=leave_policy',
	'class' => 'btn-outline-primary',
);
mo_ui_page_header(
	$scope === 'school' ? 'ทะเบียนแสดงสิทธิวันลาพักผ่อน (ผู้บริหารสถานศึกษา)' : 'ทะเบียนแสดงสิทธิวันลาพักผ่อนของบุคลากร',
	'ปีงบประมาณ ' . $yearla_name . ' · บันทึกแล้ว ' . number_format($recorded_cnt) . ' / ' . number_format(count($users)) . ' คน',
	$header_actions
);

mo_ui_alert($mo_msg, 'success');
mo_ui_alert($mo_err, 'danger');
?>

	<!-- แถบเลือกปีงบประมาณ + ปุ่มคำนวณ/ยกยอดอัตโนมัติ -->
	<div class="card border-0 shadow-sm mb-3">
		<div class="card-body py-2 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
			<form method="get" action="index.php" class="d-flex flex-wrap align-items-center gap-2 m-0">
				<input type="hidden" name="name" value="tkk6">
				<input type="hidden" name="file" value="tkk6cat">
				<?php if ($scope === 'school'): ?><input type="hidden" name="scope" value="school"><?php endif; ?>
				<label for="mo-fy-select" class="small fw-semibold text-secondary mb-0">ปีงบประมาณ:</label>
				<select id="mo-fy-select" name="yearla" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
					<?php foreach ($fy_choices as $fyc): ?>
						<option value="<?= mo_e($fyc); ?>"<?= $fyc === $yearla_name ? ' selected' : ''; ?>>
							ปีงบประมาณ <?= mo_e($fyc); ?><?= $fyc === $auto_fy ? ' (ปัจจุบัน)' : ''; ?>
						</option>
					<?php endforeach; ?>
				</select>
			</form>

			<form method="post" action="index.php?name=tkk6&amp;file=tkk6cat<?= $scope_qs; ?>" class="d-flex flex-wrap align-items-center gap-2 m-0" onsubmit="return confirm('คำนวณและยกยอดวันลาพักผ่อนอัตโนมัติตามเกณฑ์ที่ตั้งไว้สำหรับปีงบประมาณ <?= mo_e($yearla_name); ?>?');">
				<input type="hidden" name="mo_token" value="<?= mo_e($mo_token); ?>">
				<input type="hidden" name="mo_action" value="auto_rollover_all">
				<input type="hidden" name="scope" value="<?= mo_e($scope); ?>">
				<input type="hidden" name="yearla" value="<?= mo_e($yearla_name); ?>">
				<label class="form-check form-check-inline small m-0">
					<input type="checkbox" class="form-check-input" name="refresh_auto" value="1">
					<span class="form-check-label text-muted">คำนวณทับรายการที่ไม่ได้ล็อกกำหนดเอง</span>
				</label>
				<button type="submit" class="btn btn-success btn-sm fw-semibold">
					⚡ คำนวณ / ยกยอดอัตโนมัติ (ปีงบ <?= mo_e($yearla_name); ?>)
				</button>
			</form>
		</div>
	</div>

<?php
mo_ui_card_start(($scope === 'school' ? 'รายชื่อผู้บริหารสถานศึกษาและสิทธิวันลาพักผ่อน (' : 'รายชื่อบุคลากรและสิทธิวันลาพักผ่อน (') . count($users) . ' คน)');
if (empty($users)) {
	mo_ui_empty($scope === 'school' ? 'ไม่พบข้อมูลผู้บริหารสถานศึกษา' : 'ไม่พบข้อมูลบุคลากร');
} else {
	mo_ui_table_start(array(
		array('label' => 'ที่', 'class' => 'text-center', 'width' => '44'),
		'ชื่อ - สกุล / ตำแหน่ง',
		'ประเภทบุคลากร / อายุงาน',
		($scope === 'school' ? 'สถานศึกษา' : 'กลุ่มงาน'),
		array('label' => 'วันลาสะสม', 'class' => 'text-center', 'width' => '95'),
		array('label' => 'สิทธิปีนี้', 'class' => 'text-center', 'width' => '90'),
		array('label' => 'ใช้ไปจากที่เดิม', 'class' => 'text-center', 'width' => '115'),
		array('label' => 'จัดการ', 'class' => 'text-center', 'width' => '100'),
	), 'table table-hover table-striped table-bordered align-middle mb-0 small');

	$i = 1;
	$last_wg = null;
	foreach ($users as $u) {
		$uid = intval($u['id']);
		$wgid = intval($u['working'] ?? 0);
		$wg_n = isset($workgroups[$wgid]) ? $workgroups[$wgid] : 'ไม่ระบุกลุ่มงาน';
		if ($scope === 'office' && $last_wg !== $wgid) {
			$last_wg = $wgid;
			$wcnt = $wg_counts[$wgid] ?? 0;
			echo '<tr class="table-primary"><td colspan="8" class="fw-bold text-primary py-2 px-3">🏢 ' . mo_e($wg_n) . ' <span class="badge rounded-pill text-bg-light border text-secondary ms-1">' . number_format($wcnt) . ' คน</span></td></tr>';
		}
		$full_name = trim((string)($u['category_name'] ?? '-'));
		$school_name = trim((string)($u['school'] ?? ''));
		$pt_key = trim((string)($u['personnel_type'] ?? ''));
		$pt_lbl = ($pt_key !== '' && isset($type_opts[$pt_key])) ? $type_opts[$pt_key] : 'ข้าราชการ';
		$svc = mo_leave_policy_service_duration((string)($u['hire_date'] ?? ''));
		$tr_rest = (float)($u['prev_used_rest'] ?? 0);
		$tr_sick = (float)($u['prev_used_sick'] ?? 0);
		$tr_pers = (float)($u['prev_used_personal'] ?? 0);
		$has_transfer = ($tr_rest > 0 || $tr_sick > 0 || $tr_pers > 0);
?>
		<tr>
			<td class="text-center text-muted fw-semibold"><?=$i++;?></td>
			<td>
				<div class="fw-semibold text-dark"><?=mo_e($full_name);?></div>
				<?php if (!empty($u['posit'])) { ?><div class="text-muted" style="font-size:11.5px;"><?=mo_e($u['posit']);?></div><?php } ?>
			</td>
			<td>
				<span class="badge text-bg-light border text-dark"><?=mo_e($pt_lbl);?></span>
				<?php if ($svc['valid']): ?>
					<div class="text-muted mt-1" style="font-size:11.5px;">อายุงาน: <?=mo_e($svc['label']);?></div>
				<?php else: ?>
					<div class="text-warning-emphasis mt-1" style="font-size:11px;">ยังไม่ระบุวันบรรจุ</div>
				<?php endif; ?>
			</td>
			<td class="text-secondary"><?= $scope === 'school' ? ($school_name !== '' ? ('🏫 ' . mo_e($school_name)) : '-') : mo_e($wg_n); ?></td>
			<?php if (!empty($u['cat_id'])) { ?>
				<td class="text-center fw-semibold text-primary">
					<?=($u['cumulative'] !== '' && $u['cumulative'] !== null ? mo_e($u['cumulative']) : '-');?>
					<?php if (!empty($u['is_manual_override'])): ?>
						<div><span class="badge bg-secondary bg-opacity-10 text-secondary border" style="font-size:0.65rem;">กำหนดเอง</span></div>
					<?php endif; ?>
				</td>
				<td class="text-center fw-semibold text-success"><?=($u['claim'] !== '' && $u['claim'] !== null ? mo_e($u['claim']) : '-');?></td>
				<td class="text-center" style="font-size:11.5px;">
					<?php if ($has_transfer): ?>
						<?php if ($tr_rest > 0): ?><div>พักผ่อน: <strong><?= mo_tkk6_fmt_days($tr_rest); ?></strong></div><?php endif; ?>
						<?php if ($tr_sick > 0): ?><div>ป่วย: <strong><?= mo_tkk6_fmt_days($tr_sick); ?></strong></div><?php endif; ?>
						<?php if ($tr_pers > 0): ?><div>กิจ: <strong><?= mo_tkk6_fmt_days($tr_pers); ?></strong></div><?php endif; ?>
					<?php else: ?>
						<span class="text-muted">-</span>
					<?php endif; ?>
				</td>
				<td class="text-center text-nowrap">
					<a href="?name=admin&amp;file=tkk6_cat&amp;op=tkk6cat_edit&amp;id=<?=intval($u['cat_id']);?><?=$scope_qs;?>" class="btn btn-outline-primary btn-sm py-0 px-2 fw-semibold" aria-label="แก้ไขสิทธิวันลา <?=mo_e($full_name);?>">✏️ แก้ไข</a>
				</td>
			<?php } else { ?>
				<td colspan="3" class="text-center">
					<span class="badge rounded-pill text-bg-warning text-dark">ยังไม่บันทึกสิทธิปี <?=mo_e($yearla_name);?></span>
				</td>
				<td class="text-center text-nowrap">
					<a href="?name=admin&amp;file=tkk6_cat&amp;op=tkk6cat_add&amp;id=<?=$uid;?><?=$scope_qs;?>" class="btn btn-success btn-sm py-0 px-2 fw-semibold" aria-label="เพิ่มสิทธิวันลา <?=mo_e($full_name);?>">➕ เพิ่ม</a>
				</td>
			<?php } ?>
		</tr>
<?php
	}
	mo_ui_table_end();
}
mo_ui_card_end();
?>
</div>
