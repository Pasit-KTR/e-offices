<?php
mo_require_any_login();

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);

// ปีงบประมาณล่าสุด
$yearla_name = '';
$res_yl = $db->select_query("SELECT name FROM " . TB_YEARLA_CAT . " ORDER BY id DESC LIMIT 1");
if ($res_yl && ($yl = $db->fetch($res_yl))) {
	$yearla_name = trim((string)($yl['name'] ?? ''));
}
if ($yearla_name === '' && !empty($arr['year']['name'])) {
	$yearla_name = trim((string)$arr['year']['name']);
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

// โหลดบุคลากรทั้งหมดเรียงตามกลุ่มงานและลำดับบุคลากร
$wg_join = defined('TB_WORKING_CAT') ? ("LEFT JOIN " . TB_WORKING_CAT . " w ON w.id = u.working ") : '';
$wg_ord  = defined('TB_WORKING_CAT') ? ("(CASE WHEN w.id IS NULL THEN 1 ELSE 0 END) ASC, " . mo_workgroup_order_sql('w') . ", ") : '';
$users = array();
$wg_counts = array();
$res_u = $db->select_query(
	"SELECT u.id, u.category_name, u.posit, u.working "
	. "FROM " . TB_user . " u "
	. $wg_join
	. "WHERE u.level > 1 AND u.status = '1' "
	. "ORDER BY {$wg_ord}u.working ASC, " . mo_user_order_sql('u')
);
if ($res_u) {
	while ($u = $db->fetch($res_u)) {
		$users[] = $u;
		$wid = intval($u['working'] ?? 0);
		$wg_counts[$wid] = ($wg_counts[$wid] ?? 0) + 1;
	}
}

// โหลดยอดรวมวันลาทุกประเภท และใบลาล่าสุดของแต่ละบุคลากรในครั้งเดียว
$total_days_map = array();
$latest_leave_map = array();
if ($yearla_name !== '') {
	$res_tot = $db->select_query(
		"SELECT cat, SUM(numpoi) AS total_days "
		. "FROM " . TB_TKK6 . " "
		. "WHERE yearla = '{$yl_esc}' AND la IN ('ป่วย', 'กิจส่วนตัว', 'คลอดบุตร', 'พักผ่อน') "
		. "GROUP BY cat"
	);
	if ($res_tot) {
		while ($tr = $db->fetch($res_tot)) {
			$total_days_map[intval($tr['cat'])] = round((float)($tr['total_days'] ?? 0), 1);
		}
	}

	$res_lat = $db->select_query(
		"SELECT id, cat, topic, date1, date2, numpoi "
		. "FROM " . TB_TKK6 . " "
		. "WHERE yearla = '{$yl_esc}' "
		. "ORDER BY id DESC"
	);
	if ($res_lat) {
		while ($lr = $db->fetch($res_lat)) {
			$cid = intval($lr['cat']);
			if ($cid > 0 && !isset($latest_leave_map[$cid])) {
				$latest_leave_map[$cid] = $lr;
			}
		}
	}
}
?>
<div class="container-xl py-3 px-2 px-md-3">
<?php
mo_ui_page_header(
	'ทะเบียนการลาของบุคลากรเขตพื้นที่การศึกษา',
	'รายการลาล่าสุดและวันลารวม ปีงบประมาณ ' . $yearla_name,
	array(
		array('label' => '👤 ทะเบียนการลาของผู้บริหารโรงเรียน', 'href' => '?name=tkk6&file=leaveupsch', 'class' => 'btn-outline-secondary'),
		array('label' => '🖨️ พิมพ์หน้านี้', 'href' => "javascript:NewWindow('popup2.php?name=tkk6&file=printsumla','acepopup','1024','720','center','front');", 'class' => 'btn-primary'),
	)
);

mo_ui_card_start('ทะเบียนการลาบุคลากร (' . count($users) . ' คน)');
if (empty($users)) {
	mo_ui_empty('ไม่พบข้อมูลบุคลากร');
} else {
	mo_ui_table_start(array(
		array('label' => 'ที่', 'class' => 'text-center', 'width' => '48'),
		'ชื่อ - สกุล / ตำแหน่ง',
		'ประเภท (ล่าสุด)',
		array('label' => 'ตั้งแต่วันที่', 'class' => 'text-center'),
		array('label' => 'ถึงวันที่', 'class' => 'text-center'),
		array('label' => 'ลาครั้งนี้ (วัน)', 'class' => 'text-center'),
		array('label' => 'รวมทั้งหมด (วัน)', 'class' => 'text-center'),
		array('label' => 'ดูทั้งหมด', 'class' => 'text-center', 'width' => '100'),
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
			echo '<tr class="table-primary"><td colspan="8" class="fw-bold text-primary py-2 px-3">🏢 ' . mo_e($wg_n) . ' <span class="badge rounded-pill text-bg-light border text-secondary ms-1">' . number_format($wcnt) . ' คน</span></td></tr>';
		}

		$lat = $latest_leave_map[$uid] ?? null;
		$tot_days = $total_days_map[$uid] ?? 0;
		$d1_str = '-';
		$d2_str = '-';
		if ($lat) {
			$t1 = !empty($lat['date1']) ? strtotime($lat['date1']) : false;
			$t2 = !empty($lat['date2']) ? strtotime($lat['date2']) : false;
			if ($t1 && $t1 > 0) $d1_str = thai_date_fullmonth($t1);
			if ($t2 && $t2 > 0) $d2_str = thai_date_fullmonth($t2);
		}
?>
		<tr>
			<td class="text-center text-muted fw-semibold"><?=$i++;?></td>
			<td>
				<div class="fw-semibold text-dark"><?=mo_e($u['category_name'] ?? '-');?></div>
				<?php if (!empty($u['posit'])) { ?><div class="text-muted" style="font-size:11.5px;"><?=mo_e($u['posit']);?></div><?php } ?>
			</td>
			<?php if ($lat) { ?>
				<td><?=mo_e($lat['topic'] ?? '-');?></td>
				<td class="text-center text-nowrap"><?=mo_e($d1_str);?></td>
				<td class="text-center text-nowrap"><?=mo_e($d2_str);?></td>
				<td class="text-center fw-semibold text-primary"><?=mo_e($lat['numpoi'] ?? '0');?></td>
				<td class="text-center fw-bold <?=$tot_days > 0 ? 'text-danger' : 'text-muted';?>"><?=$tot_days;?></td>
				<td class="text-center text-nowrap">
					<a href="?name=tkk6&amp;file=checkall&amp;op=tkk6_read&amp;cat=<?=$uid;?>" class="btn btn-outline-primary btn-sm py-0 px-2 fw-semibold">👁️ ดู</a>
				</td>
			<?php } else { ?>
				<td class="text-muted">-</td>
				<td class="text-center text-muted">-</td>
				<td class="text-center text-muted">-</td>
				<td class="text-center text-muted">-</td>
				<td class="text-center <?=$tot_days > 0 ? 'fw-bold text-danger' : 'text-muted';?>"><?=$tot_days;?></td>
				<td class="text-center text-muted">-</td>
			<?php } ?>
		</tr>
<?php
	}
	mo_ui_table_end();
}
mo_ui_card_end();
?>
</div>
