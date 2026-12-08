<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

if (!function_exists('mo_cw_sanitize_gps')) {
	function mo_cw_sanitize_gps($raw) {
		$s = trim((string)$raw);
		if (preg_match('/^(-?\d{1,2}(?:\.\d{1,8})?)\s*,\s*(-?\d{1,3}(?:\.\d{1,8})?)$/', $s, $m)) {
			$lat = floatval($m[1]);
			$lng = floatval($m[2]);
			if ($lat >= -90 && $lat <= 90 && $lng >= -180 && $lng <= 180) {
				return sprintf('%.6f,%.6f', $lat, $lng);
			}
		}
		return '';
	}
}

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);

$sel_date = trim((string)($_GET['date'] ?? date('Y-m-d')));
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/', $sel_date)) {
	$sel_date = date('Y-m-d');
}
$sel_working = intval($_GET['working'] ?? 0);

$thaiweek  = array('วันอาทิตย์', 'วันจันทร์', 'วันอังคาร', 'วันพุธ', 'วันพฤหัสบดี', 'วันศุกร์', 'วันเสาร์');
$thaimonth = array('มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม');
$ts = strtotime($sel_date);
$thai_date = $thaiweek[intval(date('w', $ts))] . 'ที่ ' . intval(date('j', $ts)) . ' ' . $thaimonth[intval(date('n', $ts)) - 1] . ' พ.ศ. ' . (intval(date('Y', $ts)) + 543);

$workgroups = array();
if (defined('TB_WORKING_CAT')) {
	$res_wk = $db->select_query("SELECT id, category_name FROM " . TB_WORKING_CAT . " ORDER BY " . mo_workgroup_order_sql());
	if ($res_wk) {
		while ($w = $db->fetch($res_wk)) {
			$workgroups[intval($w['id'])] = trim((string)$w['category_name']);
		}
	}
}

$date_esc = mysql_real_escape_string($sel_date);
$where_wg = $sel_working > 0 ? " AND u.working='{$sel_working}'" : '';
$wg_join = defined('TB_WORKING_CAT') ? ("LEFT JOIN " . TB_WORKING_CAT . " w ON w.id = u.working ") : '';
$wg_ord  = defined('TB_WORKING_CAT') ? ("(CASE WHEN w.id IS NULL THEN 1 ELSE 0 END) ASC, " . mo_workgroup_order_sql('w') . ", ") : '';
$rows = array();
$res_c = $db->select_query(
	"SELECT c.*, u.category_name AS full_name, u.posit, u.working "
	. "FROM " . TB_CALENDARSWORK . " c "
	. "LEFT JOIN " . TB_user . " u ON u.id = c.person "
	. $wg_join
	. "WHERE TRIM(c.date_event)='{$date_esc}'{$where_wg} "
	. "ORDER BY {$wg_ord}u.working ASC, " . mo_user_order_sql('u') . ", c.id ASC"
);
if ($res_c) {
	while ($r = $db->fetch($res_c)) $rows[] = $r;
}

$cnt_total = count($rows);
$cnt_office = 0; $cnt_wfh = 0; $cnt_other = 0;
foreach ($rows as $r) {
	$pw = trim((string)($r['p_work'] ?? ''));
	if (stripos($pw, 'WFH') !== false || mb_strpos($pw, 'นอกสถานที่') !== false) $cnt_wfh++;
	elseif (mb_strpos($pw, 'มาปฏิบัติราชการ') !== false) $cnt_office++;
	else $cnt_other++;
}
?>
<div class="container-xl py-3 px-2 px-md-3">
<?php
mo_ui_page_header(
	'สมุดลงเวลาการมาปฏิบัติราชการ',
	$thai_date,
	array(
		array('label' => '🖨️ พิมพ์เอกสาร (A4)', 'href' => '?name=calendarswork&file=print&date=' . urlencode($sel_date) . '&working=' . $sel_working, 'class' => 'btn-primary'),
		array('label' => '📊 Export Excel', 'href' => 'export_attendance.php?mode=day&date=' . urlencode($sel_date) . '&working=' . $sel_working, 'class' => 'btn-success'),
		array('label' => '← กลับหน้าแรก', 'href' => 'index.php', 'class' => 'btn-outline-secondary'),
	)
);
?>

	<!-- ตัวกรองวันที่และกลุ่มงาน -->
	<div class="card shadow-sm border mb-3">
		<div class="card-body py-2 px-3">
			<form method="get" action="index.php" class="row g-2 align-items-center">
				<input type="hidden" name="name" value="calendarswork">
				<input type="hidden" name="file" value="work">
				<div class="col-auto">
					<label for="wk-date" class="small fw-semibold me-1">วันที่:</label>
					<input id="wk-date" type="date" name="date" value="<?=mo_e($sel_date);?>" class="form-control form-control-sm d-inline-block" style="width:auto;" onchange="this.form.submit();">
				</div>
				<div class="col-auto">
					<select name="working" class="form-select form-select-sm" onchange="this.form.submit();" aria-label="กรองกลุ่มงาน">
						<option value="0">-- ทุกกลุ่มงาน --</option>
						<?php foreach ($workgroups as $wk_id => $wk_nm) { ?>
							<option value="<?=$wk_id;?>"<?=$sel_working === $wk_id ? ' selected' : '';?>><?=mo_e($wk_nm);?></option>
						<?php } ?>
					</select>
				</div>
				<?php if ($sel_date !== date('Y-m-d') || $sel_working > 0) { ?>
				<div class="col-auto">
					<a href="?name=calendarswork&amp;file=work" class="btn btn-outline-secondary btn-sm">รีเซ็ต (วันนี้)</a>
				</div>
				<?php } ?>
			</form>
		</div>
	</div>

	<!-- สรุปยอด -->
	<div class="row g-2 mb-3 text-center">
		<div class="col-6 col-sm-3"><div class="card border shadow-sm"><div class="card-body py-2"><div class="small text-muted">ลงเวลาแล้วทั้งหมด</div><div class="fs-5 fw-bold text-dark"><?=$cnt_total;?> <span class="fs-6 fw-normal text-muted">คน</span></div></div></div></div>
		<div class="col-6 col-sm-3"><div class="card border shadow-sm"><div class="card-body py-2"><div class="small text-muted">มาปฏิบัติราชการ</div><div class="fs-5 fw-bold text-success"><?=$cnt_office;?> <span class="fs-6 fw-normal text-muted">คน</span></div></div></div></div>
		<div class="col-6 col-sm-3"><div class="card border shadow-sm"><div class="card-body py-2"><div class="small text-muted">นอกสถานที่ (WFH)</div><div class="fs-5 fw-bold text-primary"><?=$cnt_wfh;?> <span class="fs-6 fw-normal text-muted">คน</span></div></div></div></div>
		<div class="col-6 col-sm-3"><div class="card border shadow-sm"><div class="card-body py-2"><div class="small text-muted">ไปราชการ / ลา / อื่นๆ</div><div class="fs-5 fw-bold text-warning-emphasis"><?=$cnt_other;?> <span class="fs-6 fw-normal text-muted">คน</span></div></div></div></div>
	</div>

	<?php
	mo_ui_card_start('รายชื่อบุคลากรที่ลงเวลา (' . $cnt_total . ' รายการ)');
	if (empty($rows)) {
		mo_ui_empty('ยังไม่มีข้อมูลการลงเวลาในวันที่ ' . $thai_date);
	} else {
		mo_ui_table_start(array(
			array('label' => 'ที่', 'class' => 'text-center', 'width' => '52'),
			'ชื่อ - สกุล / ตำแหน่ง',
			'กลุ่มงาน',
			'สถานะ / รายละเอียด',
			array('label' => 'เข้างาน', 'class' => 'text-center'),
			array('label' => 'เลิกงาน', 'class' => 'text-center'),
			array('label' => 'พิกัด GPS', 'class' => 'text-center'),
		), 'table table-hover table-striped table-bordered align-middle mb-0 small');
		$i = 1;
		foreach ($rows as $r) {
			$pw   = trim((string)($r['p_work'] ?? '-'));
			$gin  = mo_cw_sanitize_gps($r['gps_in'] ?? '');
			$gout = mo_cw_sanitize_gps($r['gps_out'] ?? '');
			$wd   = trim((string)($r['work_detail'] ?? ''));
			$wg_n = isset($workgroups[intval($r['working'] ?? 0)]) ? $workgroups[intval($r['working'] ?? 0)] : '-';
			$bcls = 'text-bg-warning text-dark';
			if (stripos($pw, 'WFH') !== false || mb_strpos($pw, 'นอกสถานที่') !== false) $bcls = 'text-bg-primary';
			elseif (mb_strpos($pw, 'มาปฏิบัติราชการ') !== false) $bcls = 'text-bg-success';
			elseif ($pw === 'ไปราชการ') $bcls = 'text-bg-info text-dark';
			elseif ($pw === 'ขาดราชการ' || $pw === 'ไม่ทราบสาเหตุ') $bcls = 'text-bg-danger';
	?>
		<tr>
			<td class="text-center text-muted fw-semibold"><?=$i++;?></td>
			<td>
				<div class="fw-semibold text-dark"><?=mo_e($r['full_name'] ?? '-');?></div>
				<?php if (!empty($r['posit'])) { ?><div class="text-muted" style="font-size:11.5px;"><?=mo_e($r['posit']);?></div><?php } ?>
			</td>
			<td class="text-secondary"><?=mo_e($wg_n);?></td>
			<td>
				<span class="badge rounded-pill <?=$bcls;?>"><?=mo_e($pw);?></span>
				<?php if ($wd !== '' && $wd !== 'ปฏิบัติงานในสำนักงาน') { ?>
					<div class="text-muted mt-1" style="font-size:11.5px;"><?=mo_e($wd);?></div>
				<?php } ?>
			</td>
			<td class="text-center text-nowrap text-success fw-semibold"><?=mo_e(trim((string)($r['timeout'] ?? '')) ?: '-');?></td>
			<td class="text-center text-nowrap text-primary fw-semibold"><?=mo_e(trim((string)($r['timeout2'] ?? '')) ?: '-');?></td>
			<td class="text-center text-nowrap">
				<?php if ($gin !== '') { ?><a href="https://maps.google.com/?q=<?=urlencode($gin);?>" target="_blank" rel="noopener" class="badge rounded-pill text-bg-success text-decoration-none">📍 เข้า</a><?php } ?>
				<?php if ($gout !== '') { ?><a href="https://maps.google.com/?q=<?=urlencode($gout);?>" target="_blank" rel="noopener" class="badge rounded-pill text-bg-primary text-decoration-none">📍 ออก</a><?php } ?>
				<?php if ($gin === '' && $gout === '') { ?><span class="text-muted">-</span><?php } ?>
			</td>
		</tr>
	<?php
		}
		mo_ui_table_end();
	}
	mo_ui_card_end();
	?>
</div>
