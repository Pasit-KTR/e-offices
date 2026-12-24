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

// โหลดผู้บริหารสถานศึกษาทั้งหมดเรียงตามลำดับสถานศึกษามาตรฐาน
$has_usersch = defined('TB_usersch');
$sch_join = $has_usersch ? ("LEFT JOIN " . TB_usersch . " s ON s.id = u.sangkad ") : '';
$sch_ord  = $has_usersch
	? ("(CASE WHEN s.id IS NULL THEN 1 ELSE 0 END) ASC, " . (function_exists('mo_school_order_sql') ? mo_school_order_sql('s') : "s.name ASC, s.id ASC") . ", ")
	: '';

$users = array();
$res_u = $db->select_query(
	"SELECT u.id, u.category_name, u.posit, u.school, u.sangkad"
	. ($has_usersch ? ", s.name AS sch_name " : " ")
	. "FROM " . TB_user . " u "
	. $sch_join
	. "WHERE u.level > 1 AND u.status = '4' "
	. "ORDER BY {$sch_ord}u.school ASC, u.category_name ASC"
);
if ($res_u) {
	while ($u = $db->fetch($res_u)) {
		$users[] = $u;
	}
}

// โหลดยอดรวมวันลาทุกประเภท และใบลาล่าสุดของแต่ละคนในครั้งเดียว (ลด N+1 query)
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
		"SELECT id, cat, topic, la, date1, date2, numpoi "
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
	'ทะเบียนการลาของผู้บริหารสถานศึกษา',
	'รายการลาล่าสุดและวันลารวม ปีงบประมาณ ' . $yearla_name,
	array(
		array('label' => '👤 ทะเบียนการลาของบุคลากรเขตพื้นที่การศึกษา', 'href' => '?name=tkk6&file=leaveup', 'class' => 'btn-outline-secondary'),
		array('label' => '🖨️ พิมพ์หน้านี้', 'href' => "javascript:NewWindow('popup2.php?name=tkk6&file=printsumlasch','acepopup','1024','720','center','front');", 'class' => 'btn-primary'),
	)
);

mo_ui_card_start('ทะเบียนการลาผู้บริหารสถานศึกษา (' . count($users) . ' คน)');
if (empty($users)) {
	mo_ui_empty('ไม่พบข้อมูลผู้บริหารสถานศึกษา');
} else {
	mo_ui_table_start(array(
		array('label' => 'ที่', 'class' => 'text-center', 'width' => '48'),
		'ชื่อ - สกุล / ตำแหน่ง',
		'สถานศึกษา',
		'ประเภท (ล่าสุด)',
		array('label' => 'ตั้งแต่วันที่', 'class' => 'text-center'),
		array('label' => 'ถึงวันที่', 'class' => 'text-center'),
		array('label' => 'ลาครั้งนี้ (วัน)', 'class' => 'text-center'),
		array('label' => 'รวมทั้งหมด (วัน)', 'class' => 'text-center'),
		array('label' => 'ดูทั้งหมด', 'class' => 'text-center', 'width' => '100'),
	), 'table table-hover table-striped table-bordered align-middle mb-0 small');

	$i = 1;
	foreach ($users as $u) {
		$uid = intval($u['id']);
		$sch_name = trim((string)($u['sch_name'] ?? ''));
		if ($sch_name === '') {
			$sch_name = trim((string)($u['school'] ?? ''));
		}
		$lat = $latest_leave_map[$uid] ?? null;
		$tot_days = $total_days_map[$uid] ?? 0;
		$d1_str = '-';
		$d2_str = '-';
		$lat_topic = '-';
		if ($lat) {
			$t1 = !empty($lat['date1']) ? strtotime($lat['date1']) : false;
			$t2 = !empty($lat['date2']) ? strtotime($lat['date2']) : false;
			if ($t1 && $t1 > 0) $d1_str = thai_date_fullmonth($t1);
			if ($t2 && $t2 > 0) $d2_str = thai_date_fullmonth($t2);
			$lat_topic = trim((string)($lat['topic'] ?? ''));
			if ($lat_topic === '' && !empty($lat['la'])) {
				$lat_topic = 'ลา' . trim((string)$lat['la']);
			}
			if ($lat_topic === '') $lat_topic = '-';
		}
?>
		<tr>
			<td class="text-center text-muted fw-semibold"><?=$i++;?></td>
			<td>
				<div class="fw-semibold text-dark"><?=mo_e($u['category_name'] ?? '-');?></div>
				<?php if (!empty($u['posit'])) { ?><div class="text-muted" style="font-size:11.5px;"><?=mo_e($u['posit']);?></div><?php } ?>
			</td>
			<td class="text-secondary"><?=$sch_name !== '' ? ('🏫 ' . mo_e($sch_name)) : '-';?></td>
			<?php if ($lat) { ?>
				<td><?=mo_e($lat_topic);?></td>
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
