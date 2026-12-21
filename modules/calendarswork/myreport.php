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

$thai_months = array(
	1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน',
	5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม',
	9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม',
);

$mo_ym_label = function ($ym) use ($thai_months) {
	if (!preg_match('/^(\d{4})-(\d{2})$/', (string)$ym, $m)) return (string)$ym;
	$y_th = intval($m[1]) + 543;
	$m_i  = intval($m[2]);
	$mn   = isset($thai_months[$m_i]) ? $thai_months[$m_i] : $m[2];
	return $mn . ' พ.ศ. ' . $y_th;
};

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$__u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
$res_u   = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$__u_esc}' LIMIT 1");
$arr['user'] = $res_u ? $db->fetch($res_u) : null;
if (!$arr['user'] || empty($arr['user']['id'])) {
	mo_ui_alert('ไม่พบข้อมูลผู้ใช้งานในระบบ', 'danger', false);
	return;
}

$uid        = intval($arr['user']['id']);
$current_ym = date('Y-m');
$sel_ym     = trim((string)($_GET['ym'] ?? ''));
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $sel_ym)) {
	$sel_ym = $current_ym;
}

// คำนวณเดือนก่อนหน้า / เดือนถัดไป
$sel_ts  = strtotime($sel_ym . '-01');
$prev_ym = date('Y-m', strtotime('-1 month', $sel_ts));
$next_ym = date('Y-m', strtotime('+1 month', $sel_ts));
$has_next = ($sel_ym < $current_ym);

// รวบรวมรายการเดือนสำหรับ Dropdown (12 เดือนล่าสุด + ทุกเดือนที่มีประวัติลงเวลาใน DB)
$month_options = array();
for ($i = 0; $i < 12; $i++) {
	$ym_i = date('Y-m', strtotime("-{$i} months", strtotime($current_ym . '-01')));
	$month_options[$ym_i] = true;
}
$month_options[$sel_ym] = true;

$res_ym = $db->select_query("SELECT DISTINCT LEFT(TRIM(date_event), 7) AS ym FROM " . TB_CALENDARSWORK . " WHERE person='{$uid}' AND TRIM(date_event) REGEXP '^[0-9]{4}-[0-9]{2}' ORDER BY ym DESC");
if ($res_ym) {
	while ($ymr = $db->fetch($res_ym)) {
		$ym_v = trim((string)($ymr['ym'] ?? ''));
		if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $ym_v)) {
			$month_options[$ym_v] = true;
		}
	}
}
krsort($month_options);

// ดึงประวัติการลงเวลาของเดือนที่เลือก (1 เดือน)
$ym_esc = mysql_real_escape_string($sel_ym);
$rows   = array();
$res_c  = $db->select_query("SELECT * FROM " . TB_CALENDARSWORK . " WHERE person='{$uid}' AND TRIM(date_event) LIKE '{$ym_esc}-%' ORDER BY TRIM(date_event) DESC, id DESC");
if ($res_c) {
	while ($r = $db->fetch($res_c)) {
		$rows[] = $r;
	}
}

// สรุปสถิติประจำเดือน
$stat_total  = count($rows);
$stat_office = 0;
$stat_wfh    = 0;
$stat_other  = 0;
foreach ($rows as $r) {
	$pw = trim((string)($r['p_work'] ?? ''));
	if (stripos($pw, 'WFH') !== false || mb_strpos($pw, 'นอกสถานที่') !== false) {
		$stat_wfh++;
	} elseif (mb_strpos($pw, 'มาปฏิบัติราชการ') !== false) {
		$stat_office++;
	} else {
		$stat_other++;
	}
}

$pic_file = 'usericon/' . ($arr['user']['pic'] ?? '') . '.jpg';
if (empty($arr['user']['pic']) || !is_file($pic_file)) {
	$pic_file = 'images/icon/nopic.png';
}
?>
<style>
@media print {
	.mo-no-print { display: none !important; }
	.card { box-shadow: none !important; border-color: #cbd5e1 !important; }
}
</style>
<div class="container-lg py-3 px-2 px-md-3" style="max-width:960px;">
<?php
mo_ui_page_header(
	'สมุดลงเวลาของฉัน',
	'ประจำเดือน ' . $mo_ym_label($sel_ym),
	array(
		array('label' => 'ลงเวลาวันนี้', 'href' => '?name=calendarswork&file=person&person=' . $uid, 'class' => 'btn-primary mo-no-print'),
	)
);
?>

	<!-- การ์ดข้อมูลผู้ใช้ + เมนูเลือกดูเดือนย้อนหลัง -->
	<div class="card shadow-sm border mb-3">
		<div class="card-body p-3">
			<div class="row g-3 align-items-center">
				<div class="col-12 col-md-5 d-flex align-items-center gap-3">
					<img src="<?=mo_e($pic_file);?>" alt="ภาพสมาชิก" class="rounded-3 border flex-shrink-0" style="width:58px;height:68px;object-fit:cover;">
					<div class="min-w-0">
						<div class="fw-bold text-dark text-truncate"><?=mo_e($arr['user']['category_name'] ?? '');?></div>
						<?php if (!empty($arr['user']['posit'])) { ?>
							<div class="small text-muted text-truncate"><?=mo_e($arr['user']['posit']);?></div>
						<?php } ?>
					</div>
				</div>

				<div class="col-12 col-md-7 mo-no-print">
					<form method="get" action="index.php" class="d-flex flex-wrap align-items-center justify-content-md-end gap-2">
						<input type="hidden" name="name" value="calendarswork">
						<input type="hidden" name="file" value="myreport">

						<a href="?name=calendarswork&amp;file=myreport&amp;ym=<?=mo_e($prev_ym);?>" class="btn btn-outline-secondary btn-sm fw-semibold" title="เดือนก่อนหน้า">&lsaquo; เดือนก่อน</a>

						<select name="ym" class="form-select form-select-sm fw-semibold" style="width:auto;min-width:190px;" onchange="this.form.submit();" aria-label="เลือกเดือนที่ต้องการดู">
							<?php foreach (array_keys($month_options) as $ym_opt) { ?>
								<option value="<?=mo_e($ym_opt);?>"<?=$ym_opt === $sel_ym ? ' selected' : '';?>><?=mo_e($mo_ym_label($ym_opt));?></option>
							<?php } ?>
						</select>

						<?php if ($has_next) { ?>
							<a href="?name=calendarswork&amp;file=myreport&amp;ym=<?=mo_e($next_ym);?>" class="btn btn-outline-secondary btn-sm fw-semibold" title="เดือนถัดไป">เดือนถัดไป &rsaquo;</a>
						<?php } else { ?>
							<button type="button" class="btn btn-outline-secondary btn-sm fw-semibold" disabled>เดือนถัดไป &rsaquo;</button>
						<?php } ?>

						<?php if ($sel_ym !== $current_ym) { ?>
							<a href="?name=calendarswork&amp;file=myreport&amp;ym=<?=mo_e($current_ym);?>" class="btn btn-outline-primary btn-sm fw-semibold">เดือนปัจจุบัน</a>
						<?php } ?>

						<button type="button" onclick="window.print();" class="btn btn-outline-secondary btn-sm fw-semibold">พิมพ์</button>
					</form>
				</div>
			</div>
		</div>
	</div>

	<!-- สรุปจำนวนวันประจำเดือน -->
	<div class="row g-2 mb-3 text-center">
		<div class="col-6 col-sm-3">
			<div class="card border shadow-sm h-100">
				<div class="card-body py-2 px-2">
					<div class="small text-muted">รวมทั้งหมด</div>
					<div class="fs-5 fw-bold text-dark"><?=$stat_total;?> <span class="fs-6 fw-normal text-muted">วัน</span></div>
				</div>
			</div>
		</div>
		<div class="col-6 col-sm-3">
			<div class="card border shadow-sm h-100">
				<div class="card-body py-2 px-2">
					<div class="small text-muted">มาปฏิบัติราชการ</div>
					<div class="fs-5 fw-bold text-success"><?=$stat_office;?> <span class="fs-6 fw-normal text-muted">วัน</span></div>
				</div>
			</div>
		</div>
		<div class="col-6 col-sm-3">
			<div class="card border shadow-sm h-100">
				<div class="card-body py-2 px-2">
					<div class="small text-muted">นอกสถานที่ (WFH)</div>
					<div class="fs-5 fw-bold text-primary"><?=$stat_wfh;?> <span class="fs-6 fw-normal text-muted">วัน</span></div>
				</div>
			</div>
		</div>
		<div class="col-6 col-sm-3">
			<div class="card border shadow-sm h-100">
				<div class="card-body py-2 px-2">
					<div class="small text-muted">ไปราชการ / ลา / อื่นๆ</div>
					<div class="fs-5 fw-bold text-warning-emphasis"><?=$stat_other;?> <span class="fs-6 fw-normal text-muted">วัน</span></div>
				</div>
			</div>
		</div>
	</div>

	<!-- ตารางประวัติการลงเวลาประจำเดือน (ดีไซน์เดียวกับหน้าลงเวลา) -->
	<?php
	mo_ui_card_start('ประวัติการลงเวลาประจำเดือน ' . $mo_ym_label($sel_ym) . ' (' . $stat_total . ' รายการ)');
	if (empty($rows)) {
		mo_ui_empty('ไม่มีประวัติการลงเวลาในเดือน ' . $mo_ym_label($sel_ym));
	} else {
		mo_ui_table_start(array(
			'วันที่',
			'สถานะ / รายละเอียด',
			array('label' => 'เวลาเข้างาน', 'class' => 'text-center'),
			array('label' => 'เวลาเลิกงาน', 'class' => 'text-center'),
			array('label' => 'พิกัด GPS', 'class' => 'text-center'),
		), 'table table-hover table-striped table-bordered align-middle mb-0 small');

		foreach ($rows as $hr) {
			$ts = strtotime(trim((string)($hr['date_event'] ?? '')));
			$d_lbl = ($ts && function_exists('thai_date_fullmonth')) ? thai_date_fullmonth($ts) : trim((string)($hr['date_event'] ?? '-'));
			$gin  = mo_cw_sanitize_gps($hr['gps_in'] ?? '');
			$gout = mo_cw_sanitize_gps($hr['gps_out'] ?? '');
			$wd   = trim((string)($hr['work_detail'] ?? ''));
			$rby  = trim((string)($hr['recorded_by_name'] ?? ''));
	?>
		<tr>
			<td class="fw-semibold text-nowrap"><?=mo_e($d_lbl);?></td>
			<td>
				<div><?=mo_e($hr['p_work'] ?? '-');?></div>
				<?php if ($wd !== '' && $wd !== 'ปฏิบัติงานในสำนักงาน') { ?>
					<div class="text-muted" style="font-size:11.5px;"><?=mo_e($wd);?></div>
				<?php } ?>
				<?php if ($rby !== '') { ?>
					<div class="text-warning-emphasis" style="font-size:11.5px;">&#9998; ลงเวลาแทนโดย <?=mo_e($rby);?></div>
				<?php } ?>
			</td>
			<td class="text-center text-nowrap text-success fw-semibold"><?=mo_e(trim((string)($hr['timeout'] ?? '')) ?: '-');?></td>
			<td class="text-center text-nowrap text-primary fw-semibold"><?=mo_e(trim((string)($hr['timeout2'] ?? '')) ?: '-');?></td>
			<td class="text-center text-nowrap">
				<?php if ($gin !== '') { ?>
					<a href="https://maps.google.com/?q=<?=urlencode($gin);?>" target="_blank" rel="noopener" class="badge rounded-pill text-bg-success text-decoration-none">📍 เข้า</a>
				<?php } ?>
				<?php if ($gout !== '') { ?>
					<a href="https://maps.google.com/?q=<?=urlencode($gout);?>" target="_blank" rel="noopener" class="badge rounded-pill text-bg-primary text-decoration-none">📍 ออก</a>
				<?php } ?>
				<?php if ($gin === '' && $gout === '') { ?>
					<span class="text-muted">-</span>
				<?php } ?>
			</td>
		</tr>
	<?php
		}
		mo_ui_table_end();
	}
	mo_ui_card_end();
	?>
</div>
