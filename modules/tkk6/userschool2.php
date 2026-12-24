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

// โหลดสถิติการลาครั้งที่ 2 (1 เม.ย. - 30 ก.ย.) และวันลาพักผ่อนสะสมรอบที่ 1 (1 ต.ค. - 31 มี.ค.) แบบรวมครั้งเดียว
$stats_map = array();
$p1_rest_map = array();
if ($yearla_name !== '') {
	$period2_cond = "(date1 LIKE '____-04-__' OR date1 LIKE '____-05-__' OR date1 LIKE '____-06-__' OR date1 LIKE '____-07-__' OR date1 LIKE '____-08-__' OR date1 LIKE '____-09-__')";
	$res_st = $db->select_query(
		"SELECT cat, "
		. "SUM(la = 'ป่วย') AS poi_cnt, "
		. "SUM(CASE WHEN la = 'ป่วย' THEN numpoi ELSE 0 END) AS poi_days, "
		. "SUM(CASE WHEN la = 'กิจส่วนตัว' AND numpoi > 0 THEN 1 ELSE 0 END) AS kit_cnt, "
		. "SUM(CASE WHEN la = 'กิจส่วนตัว' THEN numpoi ELSE 0 END) AS kit_days, "
		. "SUM(la = 'คลอดบุตร') AS klod_cnt, "
		. "SUM(CASE WHEN la = 'คลอดบุตร' THEN numpoi ELSE 0 END) AS klod_days, "
		. "SUM(CASE WHEN la = 'พักผ่อน' AND numpoi > 0 THEN 1 ELSE 0 END) AS rest_cnt, "
		. "SUM(CASE WHEN la = 'พักผ่อน' THEN numpoi ELSE 0 END) AS rest_days "
		. "FROM " . TB_TKK6 . " "
		. "WHERE yearla = '{$yl_esc}' AND comment1 = 'อนุญาต' AND {$period2_cond} "
		. "GROUP BY cat"
	);
	if ($res_st) {
		while ($st = $db->fetch($res_st)) {
			$stats_map[intval($st['cat'])] = $st;
		}
	}

	$period1_cond = "(date1 LIKE '____-10-__' OR date1 LIKE '____-11-__' OR date1 LIKE '____-12-__' OR date1 LIKE '____-01-__' OR date1 LIKE '____-02-__' OR date1 LIKE '____-03-__')";
	$res_p1 = $db->select_query(
		"SELECT cat, SUM(numpoi) AS rest_days "
		. "FROM " . TB_TKK6 . " "
		. "WHERE yearla = '{$yl_esc}' AND la = 'พักผ่อน' AND comment1 = 'อนุญาต' AND {$period1_cond} "
		. "GROUP BY cat"
	);
	if ($res_p1) {
		while ($p1 = $db->fetch($res_p1)) {
			$p1_rest_map[intval($p1['cat'])] = (float)($p1['rest_days'] ?? 0);
		}
	}
}

// โหลดสิทธิวันลาพักผ่อน (วันลาสะสม + สิทธิปีนี้)
$ent_map = array();
if ($yearla_name !== '') {
	$res_ent = $db->select_query("SELECT cat, cumulative, claim FROM " . TB_TKK6_CAT . " WHERE yearla = '{$yl_esc}' ORDER BY id ASC");
	if ($res_ent) {
		while ($er = $db->fetch($res_ent)) {
			$cid = intval($er['cat']);
			if (!isset($ent_map[$cid])) {
				$ent_map[$cid] = $er;
			}
		}
	}
}
?>
<script src="assets/vendor/sheetjs-0.20.3/xlsx.full.min.js"></script>
<script src="assets/vendor/file-saver-2.0.5/FileSaver.min.js"></script>
<script>
function ExcelReport() {
	var elt = document.getElementById('myTable');
	if (!elt) return;
	var wb = XLSX.utils.table_to_book(elt, {sheet: 'สถิติการลาครั้งที่ 2 ผอ.'});
	XLSX.writeFile(wb, 'สถิติการลาครั้งที่ 2_ผอ.สถานศึกษา.xlsx');
}
</script>

<div class="container-xl py-3 px-2 px-md-3">
<?php
mo_ui_page_header(
	'สถิติการลาของผู้บริหารสถานศึกษา (ครั้งที่ 2)',
	'วันที่ 1 เมษายน - 30 กันยายน ปีงบประมาณ ' . $yearla_name,
	array(
		array('label' => '👤 สถิติบุคลากรสำนักงาน (ครั้งที่ 2)', 'href' => '?name=tkk6&file=userkm2', 'class' => 'btn-outline-secondary'),
		array('label' => '📊 ดาวน์โหลดเอกสาร Excel', 'href' => 'javascript:ExcelReport();', 'class' => 'btn-success'),
	)
);

mo_ui_card_start('รายชื่อผู้บริหารสถานศึกษาและสถิติการลาครั้งที่ 2 (' . count($users) . ' คน)');
if (empty($users)) {
	mo_ui_empty('ไม่พบข้อมูลผู้บริหารสถานศึกษา');
} else {
?>
	<div class="table-responsive">
		<table id="myTable" class="table table-hover table-striped table-bordered align-middle mb-0 small">
			<thead class="table-light text-center align-middle">
				<tr>
					<th rowspan="2" style="width:48px;">ที่</th>
					<th rowspan="2">ชื่อ - นามสกุล</th>
					<th rowspan="2">สถานศึกษา</th>
					<th colspan="2">ลาป่วย</th>
					<th colspan="2">ลากิจ</th>
					<th colspan="2">ลาคลอด</th>
					<th colspan="3">ลาพักผ่อน</th>
				</tr>
				<tr>
					<th style="width:56px;">ครั้ง</th>
					<th style="width:56px;">วัน</th>
					<th style="width:56px;">ครั้ง</th>
					<th style="width:56px;">วัน</th>
					<th style="width:56px;">ครั้ง</th>
					<th style="width:56px;">วัน</th>
					<th style="width:56px;">ครั้ง</th>
					<th style="width:56px;">วัน</th>
					<th style="width:68px;">คงเหลือ</th>
				</tr>
			</thead>
			<tbody>
<?php
	$i = 1;
	foreach ($users as $u) {
		$uid = intval($u['id']);
		$sch_name = trim((string)($u['sch_name'] ?? ''));
		if ($sch_name === '') {
			$sch_name = trim((string)($u['school'] ?? ''));
		}

		$st = $stats_map[$uid] ?? array();
		$poi_cnt   = intval($st['poi_cnt'] ?? 0);
		$poi_days  = round((float)($st['poi_days'] ?? 0), 1);
		$kit_cnt   = intval($st['kit_cnt'] ?? 0);
		$kit_days  = round((float)($st['kit_days'] ?? 0), 1);
		$klod_cnt  = intval($st['klod_cnt'] ?? 0);
		$klod_days = round((float)($st['klod_days'] ?? 0), 1);
		$rest_cnt  = intval($st['rest_cnt'] ?? 0);
		$rest_days = round((float)($st['rest_days'] ?? 0), 1);

		$p1_rest = (float)($p1_rest_map[$uid] ?? 0);
		$ent = $ent_map[$uid] ?? array();
		$remain = round(((float)($ent['cumulative'] ?? 0) + (float)($ent['claim'] ?? 0)) - ($p1_rest + $rest_days), 1);
?>
				<tr>
					<td class="text-center text-muted fw-semibold"><?=$i++;?></td>
					<td>
						<a href="?name=tkk6&amp;file=checkperson&amp;op=tkk6_read&amp;cat=<?=$uid;?>" class="fw-semibold text-decoration-none text-dark"><?=mo_e($u['category_name'] ?? '-');?></a>
						<?php if (!empty($u['posit'])) { ?><div class="text-muted" style="font-size:11.5px;"><?=mo_e($u['posit']);?></div><?php } ?>
					</td>
					<td class="text-secondary"><?=$sch_name !== '' ? ('🏫 ' . mo_e($sch_name)) : '-';?></td>
					<td class="text-center <?=$poi_cnt > 0 ? 'text-danger fw-semibold' : 'text-muted';?>"><?=number_format($poi_cnt);?></td>
					<td class="text-center <?=$poi_days > 0 ? 'text-primary fw-semibold' : 'text-muted';?>"><?=$poi_days;?></td>
					<td class="text-center <?=$kit_cnt > 0 ? 'text-danger fw-semibold' : 'text-muted';?>"><?=number_format($kit_cnt);?></td>
					<td class="text-center <?=$kit_days > 0 ? 'text-primary fw-semibold' : 'text-muted';?>"><?=$kit_days;?></td>
					<td class="text-center <?=$klod_cnt > 0 ? 'text-danger fw-semibold' : 'text-muted';?>"><?=number_format($klod_cnt);?></td>
					<td class="text-center <?=$klod_days > 0 ? 'text-primary fw-semibold' : 'text-muted';?>"><?=$klod_days;?></td>
					<td class="text-center <?=$rest_cnt > 0 ? 'text-danger fw-semibold' : 'text-muted';?>"><?=number_format($rest_cnt);?></td>
					<td class="text-center <?=$rest_days > 0 ? 'text-primary fw-semibold' : 'text-muted';?>"><?=$rest_days;?></td>
					<td class="text-center fw-bold <?=$remain < 0 ? 'text-danger' : 'text-success';?>"><?=$remain;?></td>
				</tr>
<?php
	}
?>
			</tbody>
		</table>
	</div>
<?php
}
mo_ui_card_end();
?>
</div>
