<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);

$today_ymd   = date('Y-m-d');
$today_esc   = mysql_real_escape_string($today_ymd);
$sel_working = intval($_GET['working'] ?? 0);

$thaiweek  = array('วันอาทิตย์', 'วันจันทร์', 'วันอังคาร', 'วันพุธ', 'วันพฤหัสบดี', 'วันศุกร์', 'วันเสาร์');
$thaimonth = array('มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม');
$thai_today = $thaiweek[intval(date('w'))] . 'ที่ ' . intval(date('j')) . ' ' . $thaimonth[intval(date('n')) - 1] . ' พ.ศ. ' . (intval(date('Y')) + 543);

$workgroups = array();
if (defined('TB_WORKING_CAT')) {
	$res_wk = $db->select_query("SELECT id, category_name FROM " . TB_WORKING_CAT . " ORDER BY " . mo_workgroup_order_sql());
	if ($res_wk) {
		while ($w = $db->fetch($res_wk)) $workgroups[intval($w['id'])] = trim((string)$w['category_name']);
	}
}

$logged_ids = array();
$res_c = $db->select_query("SELECT DISTINCT person FROM " . TB_CALENDARSWORK . " WHERE TRIM(date_event)='{$today_esc}'");
if ($res_c) {
	while ($c = $db->fetch($res_c)) $logged_ids[intval($c['person'] ?? 0)] = true;
}

$where_u = "u.level > 1 AND u.status = '1'";
if ($sel_working > 0) $where_u .= " AND u.working='{$sel_working}'";

$missing = array();
$wg_join = defined('TB_WORKING_CAT') ? ("LEFT JOIN " . TB_WORKING_CAT . " w ON w.id = u.working ") : '';
$wg_ord  = defined('TB_WORKING_CAT') ? ("(CASE WHEN w.id IS NULL THEN 1 ELSE 0 END) ASC, " . mo_workgroup_order_sql('w') . ", ") : '';
$res_u = $db->select_query("SELECT u.id, u.category_name, u.posit, u.working FROM " . TB_user . " u {$wg_join}WHERE {$where_u} ORDER BY {$wg_ord}u.working ASC, " . mo_user_order_sql('u'));
if ($res_u) {
	while ($u = $db->fetch($res_u)) {
		if (!isset($logged_ids[intval($u['id'])])) $missing[] = $u;
	}
}

$yearla_name = '';
$res_yl = $db->select_query("SELECT name FROM " . TB_YEARLA_CAT . " ORDER BY id DESC LIMIT 1");
if ($res_yl && ($yl = $db->fetch($res_yl))) $yearla_name = trim((string)($yl['name'] ?? ''));
?>
<div class="container-xl py-3 px-2 px-md-3">
<?php
mo_ui_page_header(
	'รายชื่อผู้ยังไม่ลงชื่อสมุดลงเวลาวันนี้',
	$thai_today,
	array(
		array('label' => '← กลับบัญชีลงเวลา', 'href' => '?name=calendarswork&file=index', 'class' => 'btn-outline-secondary'),
	)
);
?>

	<div class="card shadow-sm border mb-3">
		<div class="card-body py-2 px-3">
			<form method="get" action="index.php" class="d-flex flex-wrap align-items-center gap-2">
				<input type="hidden" name="name" value="calendarswork">
				<input type="hidden" name="file" value="nowork">
				<label for="nw-wg" class="small fw-semibold">กลุ่มงาน:</label>
				<select id="nw-wg" name="working" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit();">
					<option value="0">-- ทุกกลุ่มงาน --</option>
					<?php foreach ($workgroups as $wk_id => $wk_nm) { ?>
						<option value="<?=$wk_id;?>"<?=$sel_working === $wk_id ? ' selected' : '';?>><?=mo_e($wk_nm);?></option>
					<?php } ?>
				</select>
			</form>
		</div>
	</div>

	<?php
	mo_ui_card_start('บุคลากรที่ยังไม่ลงเวลา (' . count($missing) . ' คน)');
	if (empty($missing)) {
		mo_ui_empty('บุคลากรลงเวลาครบถ้วนทุกคนแล้ว');
	} else {
		mo_ui_table_start(array(
			array('label' => 'ที่', 'class' => 'text-center', 'width' => '52'),
			'ชื่อ - สกุล / ตำแหน่ง',
			'กลุ่มงาน',
			'สถานะ / คำขอที่อนุมัติแล้ววันนี้',
			array('label' => 'ดำเนินการ', 'class' => 'text-center', 'width' => '130'),
		), 'table table-hover table-striped table-bordered align-middle mb-0 small');
		$i = 1;
		foreach ($missing as $u) {
			$uid = intval($u['id']);
			$wg_n = isset($workgroups[intval($u['working'] ?? 0)]) ? $workgroups[intval($u['working'] ?? 0)] : '-';
			$hints = array();
			$res_ap = $db->select_query("SELECT id FROM " . TB_APPROVAL . " WHERE (cat='{$uid}' OR person LIKE '%,{$uid},%') AND comment='อนุมัติ' AND '{$today_esc}' BETWEEN date AND date1 ORDER BY id DESC LIMIT 1");
			if ($res_ap && $db->fetch($res_ap)) $hints[] = '<span class="badge rounded-pill text-bg-info text-dark">ไปราชการ</span>';
			if ($yearla_name !== '') {
				$yl_esc = mysql_real_escape_string($yearla_name);
				$res_la = $db->select_query("SELECT la FROM " . TB_TKK6 . " WHERE cat='{$uid}' AND yearla='{$yl_esc}' AND '{$today_esc}' BETWEEN date1 AND date2 AND comment1='อนุญาต' ORDER BY id DESC LIMIT 1");
				if ($res_la && ($la_r = $db->fetch($res_la))) $hints[] = '<span class="badge rounded-pill text-bg-warning text-dark">ลา' . mo_e($la_r['la']) . '</span>';
			}
	?>
		<tr>
			<td class="text-center text-muted fw-semibold"><?=$i++;?></td>
			<td>
				<div class="fw-semibold text-dark"><?=mo_e($u['category_name'] ?? '-');?></div>
				<?php if (!empty($u['posit'])) { ?><div class="text-muted" style="font-size:11.5px;"><?=mo_e($u['posit']);?></div><?php } ?>
			</td>
			<td class="text-secondary"><?=mo_e($wg_n);?></td>
			<td>
				<span class="badge rounded-pill text-bg-danger">ยังไม่ลงเวลา</span>
				<?=implode(' ', $hints);?>
			</td>
			<td class="text-center text-nowrap">
				<a href="?name=calendarswork&amp;file=add1&amp;id=<?=$uid;?>" class="btn btn-primary btn-sm py-0 px-2 fw-semibold">บันทึกลงสมุด</a>
			</td>
		</tr>
	<?php
		}
		mo_ui_table_end();
	}
	mo_ui_card_end();
	?>
</div>
