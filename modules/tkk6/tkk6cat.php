<?php
$is_admin = !empty($_SESSION['admin_user']);
if ($is_admin) {
	CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd'] ?? '');
} else {
	CheckUser($_SESSION['user_user'] ?? '', $_SESSION['user_pwd'] ?? '');
}

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
if (function_exists('mo_ensure_la_school_column')) {
	mo_ensure_la_school_column($db);
}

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
	mo_ui_alert('หน้านี้สำหรับเจ้าหน้าที่วันลาเท่านั้น', 'warning', false);
	echo '</div>';
	return;
}

$req_scope = trim((string)($_GET['scope'] ?? ''));
if (($req_scope === 'school' && ($is_school_la || $is_admin)) || (!$is_admin && !$is_office_la && $is_school_la)) {
	$scope = 'school';
} else {
	$scope = 'office';
}
$scope_qs = ($scope === 'school') ? '&amp;scope=school' : '';

// ปีงบประมาณล่าสุด
$yearla_name = '';
$res_yl = $db->select_query("SELECT name FROM " . TB_YEARLA_CAT . " ORDER BY id DESC LIMIT 1");
if ($res_yl && ($yl = $db->fetch($res_yl))) {
	$yearla_name = trim((string)($yl['name'] ?? ''));
}
$yl_esc = mysql_real_escape_string($yearla_name);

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

// โหลดบุคลากร + สิทธิวันลาของปีงบประมาณนี้
$users = array();
$wg_counts = array();
$recorded_cnt = 0;

if ($scope === 'school') {
	$res_u = $db->select_query(
		"SELECT u.id, u.category_name, u.posit, u.working, u.school, c.id AS cat_id, c.cumulative, c.claim "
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
		"SELECT u.id, u.category_name, u.posit, u.working, c.id AS cat_id, c.cumulative, c.claim "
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
?>
<div class="container-xl py-3 px-2 px-md-3">
<?php
$header_actions = array();
if ($is_admin || ($is_office_la && $is_school_la)) {
	$header_actions[] = array(
		'label' => '🏢 เจ้าหน้าที่สำนักงาน',
		'href'  => '?name=tkk6&file=tkk6cat',
		'class' => ($scope === 'office') ? 'btn-primary' : 'btn-outline-secondary',
	);
	$header_actions[] = array(
		'label' => '🏫 ผู้บริหารสถานศึกษา',
		'href'  => '?name=tkk6&file=tkk6cat&scope=school',
		'class' => ($scope === 'school') ? 'btn-primary' : 'btn-outline-secondary',
	);
}
mo_ui_page_header(
	$scope === 'school' ? 'ทะเบียนแสดงสิทธิวันลาพักผ่อน (ผู้บริหารสถานศึกษา)' : 'ทะเบียนแสดงสิทธิวันลาพักผ่อนของบุคลากร',
	'ปีงบประมาณ ' . $yearla_name . ' · บันทึกแล้ว ' . number_format($recorded_cnt) . ' / ' . number_format(count($users)) . ' คน',
	$header_actions
);

mo_ui_card_start(($scope === 'school' ? 'รายชื่อผู้บริหารสถานศึกษาและสิทธิวันลาพักผ่อน (' : 'รายชื่อบุคลากรและสิทธิวันลาพักผ่อน (') . count($users) . ' คน)');
if (empty($users)) {
	mo_ui_empty($scope === 'school' ? 'ไม่พบข้อมูลผู้บริหารสถานศึกษา' : 'ไม่พบข้อมูลบุคลากร');
} else {
	mo_ui_table_start(array(
		array('label' => 'ที่', 'class' => 'text-center', 'width' => '48'),
		'ชื่อ - สกุล / ตำแหน่ง',
		($scope === 'school' ? 'สถานศึกษา' : 'กลุ่มงาน'),
		array('label' => 'วันลาสะสม', 'class' => 'text-center', 'width' => '110'),
		array('label' => 'สิทธิการลาปีนี้', 'class' => 'text-center', 'width' => '120'),
		array('label' => 'จัดการ', 'class' => 'text-center', 'width' => '110'),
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
			echo '<tr class="table-primary"><td colspan="6" class="fw-bold text-primary py-2 px-3">🏢 ' . mo_e($wg_n) . ' <span class="badge rounded-pill text-bg-light border text-secondary ms-1">' . number_format($wcnt) . ' คน</span></td></tr>';
		}
		$full_name = trim((string)($u['category_name'] ?? '-'));
		$school_name = trim((string)($u['school'] ?? ''));
?>
		<tr>
			<td class="text-center text-muted fw-semibold"><?=$i++;?></td>
			<td>
				<div class="fw-semibold text-dark"><?=mo_e($full_name);?></div>
				<?php if (!empty($u['posit'])) { ?><div class="text-muted" style="font-size:11.5px;"><?=mo_e($u['posit']);?></div><?php } ?>
			</td>
			<td class="text-secondary"><?= $scope === 'school' ? ($school_name !== '' ? ('🏫 ' . mo_e($school_name)) : '-') : mo_e($wg_n); ?></td>
			<?php if (!empty($u['cat_id'])) { ?>
				<td class="text-center fw-semibold text-primary"><?=($u['cumulative'] !== '' && $u['cumulative'] !== null ? mo_e($u['cumulative']) : '-');?></td>
				<td class="text-center fw-semibold text-success"><?=($u['claim'] !== '' && $u['claim'] !== null ? mo_e($u['claim']) : '-');?></td>
				<td class="text-center text-nowrap">
					<a href="?name=admin&amp;file=tkk6_cat&amp;op=tkk6cat_edit&amp;id=<?=intval($u['cat_id']);?><?=$scope_qs;?>" class="btn btn-outline-primary btn-sm py-0 px-2 fw-semibold" aria-label="แก้ไขสิทธิวันลา <?=mo_e($full_name);?>">✏️ แก้ไข</a>
				</td>
			<?php } else { ?>
				<td colspan="2" class="text-center">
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
