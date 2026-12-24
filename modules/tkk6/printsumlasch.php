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

// โหลดสถิติการลาประจำปีทั้งหมดครั้งเดียว
$stats_map = array();
$ent_map = array();
if ($yearla_name !== '') {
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
		. "WHERE yearla = '{$yl_esc}' AND comment1 = 'อนุญาต' "
		. "GROUP BY cat"
	);
	if ($res_st) {
		while ($st = $db->fetch($res_st)) {
			$stats_map[intval($st['cat'])] = $st;
		}
	}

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
<style>
.mo-print-sheet {
	max-width: 1080px;
	margin: 16px auto;
	background: #fff;
	border-radius: 10px;
	padding: 20px 24px;
	box-shadow: 0 2px 12px rgba(15, 23, 42, 0.08);
}
.mo-print-table th, .mo-print-table td {
	font-size: 13px;
	padding: 6px 8px;
	border-color: #cbd5e1 !important;
}
@media print {
	.mo-print-sheet {
		max-width: 100%;
		margin: 0;
		padding: 0;
		box-shadow: none;
		border-radius: 0;
	}
	.mo-print-table th, .mo-print-table td {
		font-size: 11.5px;
		padding: 4px 6px;
		border-color: #333 !important;
	}
}
</style>

<div class="mo-print-sheet">
	<div class="mo-no-print d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
		<div class="small text-muted">หน้าพิมพ์สรุปสถิติการลาของผู้บริหารสถานศึกษา</div>
		<div class="d-flex gap-2">
			<button type="button" class="btn btn-primary btn-sm fw-semibold" onclick="window.print();">🖨️ พิมพ์เอกสาร</button>
			<button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.close();">ปิดหน้าต่าง</button>
		</div>
	</div>

	<div class="text-center mb-3">
		<h5 class="fw-bold text-dark mb-1">สถิติการลาของผู้บริหารสถานศึกษา</h5>
		<div class="text-muted small">
			ปีงบประมาณ <?=mo_e($yearla_name);?> · จำนวน <?=number_format(count($users));?> คน
			· ข้อมูล ณ วันที่ <?=mo_e(thai_date_fullmonth(time()));?>
		</div>
	</div>

	<?php if (empty($users)) { ?>
		<div class="text-center text-muted py-4 border rounded">ไม่พบข้อมูลผู้บริหารสถานศึกษา</div>
	<?php } else { ?>
		<div class="table-responsive">
			<table class="table table-bordered table-striped align-middle mb-0 mo-print-table">
				<thead class="table-light text-center align-middle">
					<tr>
						<th rowspan="2" style="width:44px;">ที่</th>
						<th rowspan="2">ชื่อ - นามสกุล</th>
						<th rowspan="2">สถานศึกษา</th>
						<th colspan="2">ลาป่วย</th>
						<th colspan="2">ลากิจ</th>
						<th colspan="2">ลาคลอด</th>
						<th colspan="3">ลาพักผ่อน</th>
					</tr>
					<tr>
						<th style="width:48px;">ครั้ง</th>
						<th style="width:48px;">วัน</th>
						<th style="width:48px;">ครั้ง</th>
						<th style="width:48px;">วัน</th>
						<th style="width:48px;">ครั้ง</th>
						<th style="width:48px;">วัน</th>
						<th style="width:48px;">ครั้ง</th>
						<th style="width:48px;">วัน</th>
						<th style="width:62px;">คงเหลือ</th>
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
					$ent = $ent_map[$uid] ?? array();
					$remain = round((float)($ent['cumulative'] ?? 0) + (float)($ent['claim'] ?? 0) - $rest_days, 1);
				?>
					<tr>
						<td class="text-center"><?=$i++;?></td>
						<td>
							<div class="fw-semibold text-dark"><?=mo_e($u['category_name'] ?? '-');?></div>
							<?php if (!empty($u['posit'])) { ?><div class="text-muted" style="font-size:11px;"><?=mo_e($u['posit']);?></div><?php } ?>
						</td>
						<td><?=mo_e($sch_name !== '' ? $sch_name : '-');?></td>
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
				<?php } ?>
				</tbody>
			</table>
		</div>
	<?php } ?>
</div>
