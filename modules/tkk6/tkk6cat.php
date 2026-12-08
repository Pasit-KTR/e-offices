<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);

$me_user = mysql_real_escape_string($_SESSION['user_user'] ?? '');
$res_me = $db->select_query("SELECT work, la, status FROM " . TB_user . " WHERE username = '{$me_user}'");
$me = $res_me ? $db->fetch($res_me) : array();

// ตรวจสิทธิ์ เจ้าหน้าที่วันลา (เงื่อนไขเดียวกับเมนู "บันทึกวันลาสะสม" ใน index.php)
if (!(((($me['work'] ?? '') == '10') || (($me['la'] ?? '') == '10')) && (intval($me['status'] ?? 0) === 1))) {
	echo '<div class="container-xl py-4 px-2 px-md-3">';
	mo_ui_alert('หน้านี้สำหรับเจ้าหน้าที่วันลาเท่านั้น', 'warning', false);
	echo '</div>';
	return;
}

// ปีงบประมาณล่าสุด
$yearla_name = '';
$res_yl = $db->select_query("SELECT name FROM " . TB_YEARLA_CAT . " ORDER BY id DESC LIMIT 1");
if ($res_yl && ($yl = $db->fetch($res_yl))) {
	$yearla_name = trim((string)($yl['name'] ?? ''));
}
$yl_esc = mysql_real_escape_string($yearla_name);

// โหลดกลุ่มงานตามลำดับมาตรฐาน
$workgroups = array();
if (defined('TB_WORKING_CAT')) {
	$res_wk = $db->select_query("SELECT id, category_name FROM " . TB_WORKING_CAT . " ORDER BY " . mo_workgroup_order_sql());
	if ($res_wk) {
		while ($w = $db->fetch($res_wk)) {
			$workgroups[intval($w['id'])] = trim((string)$w['category_name']);
		}
	}
}

// โหลดบุคลากร + สิทธิวันลาของปีงบประมาณนี้ เรียงตามกลุ่มงานและลำดับบุคลากร
$wg_join = defined('TB_WORKING_CAT') ? ("LEFT JOIN " . TB_WORKING_CAT . " w ON w.id = u.working ") : '';
$wg_ord  = defined('TB_WORKING_CAT') ? ("(CASE WHEN w.id IS NULL THEN 1 ELSE 0 END) ASC, " . mo_workgroup_order_sql('w') . ", ") : '';
$users = array();
$wg_counts = array();
$recorded_cnt = 0;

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
?>
<div class="container-xl py-3 px-2 px-md-3">
<?php
mo_ui_page_header(
	'ทะเบียนแสดงสิทธิวันลาพักผ่อนของบุคลากร',
	'ปีงบประมาณ ' . $yearla_name . ' · บันทึกแล้ว ' . number_format($recorded_cnt) . ' / ' . number_format(count($users)) . ' คน',
	array()
);

mo_ui_card_start('รายชื่อบุคลากรและสิทธิวันลาพักผ่อน (' . count($users) . ' คน)');
if (empty($users)) {
	mo_ui_empty('ไม่พบข้อมูลบุคลากร');
} else {
	mo_ui_table_start(array(
		array('label' => 'ที่', 'class' => 'text-center', 'width' => '48'),
		'ชื่อ - สกุล / ตำแหน่ง',
		'กลุ่มงาน',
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
		if ($last_wg !== $wgid) {
			$last_wg = $wgid;
			$wcnt = $wg_counts[$wgid] ?? 0;
			echo '<tr class="table-primary"><td colspan="6" class="fw-bold text-primary py-2 px-3">🏢 ' . mo_e($wg_n) . ' <span class="badge rounded-pill text-bg-light border text-secondary ms-1">' . number_format($wcnt) . ' คน</span></td></tr>';
		}
		$full_name = trim((string)($u['category_name'] ?? '-'));
?>
		<tr>
			<td class="text-center text-muted fw-semibold"><?=$i++;?></td>
			<td>
				<div class="fw-semibold text-dark"><?=mo_e($full_name);?></div>
				<?php if (!empty($u['posit'])) { ?><div class="text-muted" style="font-size:11.5px;"><?=mo_e($u['posit']);?></div><?php } ?>
			</td>
			<td class="text-secondary"><?=mo_e($wg_n);?></td>
			<?php if (!empty($u['cat_id'])) { ?>
				<td class="text-center fw-semibold text-primary"><?=($u['cumulative'] !== '' && $u['cumulative'] !== null ? mo_e($u['cumulative']) : '-');?></td>
				<td class="text-center fw-semibold text-success"><?=($u['claim'] !== '' && $u['claim'] !== null ? mo_e($u['claim']) : '-');?></td>
				<td class="text-center text-nowrap">
					<a href="?name=admin&amp;file=tkk6_cat&amp;op=tkk6cat_edit&amp;id=<?=intval($u['cat_id']);?>" class="btn btn-outline-primary btn-sm py-0 px-2 fw-semibold" aria-label="แก้ไขสิทธิวันลา <?=mo_e($full_name);?>">✏️ แก้ไข</a>
				</td>
			<?php } else { ?>
				<td colspan="2" class="text-center">
					<span class="badge rounded-pill text-bg-warning text-dark">ยังไม่บันทึกสิทธิปี <?=mo_e($yearla_name);?></span>
				</td>
				<td class="text-center text-nowrap">
					<a href="?name=admin&amp;file=tkk6_cat&amp;op=tkk6cat_add&amp;id=<?=$uid;?>" class="btn btn-success btn-sm py-0 px-2 fw-semibold" aria-label="เพิ่มสิทธิวันลา <?=mo_e($full_name);?>">➕ เพิ่ม</a>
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
