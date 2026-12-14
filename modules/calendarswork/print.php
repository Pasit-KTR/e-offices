<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
require_once("includes/time_config.in.php");

$tcfg = mo_time_load_config();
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

// โหลดรายการกลุ่มงานสำหรับตัวกรอง (เรียงตามลำดับกลุ่มงานเหมือนหน้า admin/user_cp)
$workgroups = array();
if (defined('TB_WORKING_CAT')) {
	$res_wk = $db->select_query("SELECT id, category_name FROM " . TB_WORKING_CAT . " ORDER BY " . mo_workgroup_order_sql());
	if ($res_wk) {
		while ($w = $db->fetch($res_wk)) {
			$workgroups[intval($w['id'])] = trim((string)$w['category_name']);
		}
	}
}

// โหลดรายชื่อบุคลากรทั้งหมด (กรองตามกลุ่มงานถ้าเลือก, เรียงกลุ่มและคนตามหน้า admin/user_cp)
$where_u = "u.level > 1 AND u.status = '1'";
if ($sel_working > 0) {
	$where_u .= " AND u.working = '{$sel_working}'";
}
$users = array();
$wg_join = defined('TB_WORKING_CAT') ? ("LEFT JOIN " . TB_WORKING_CAT . " w ON w.id = u.working ") : '';
$wg_ord  = defined('TB_WORKING_CAT') ? ("(CASE WHEN w.id IS NULL THEN 1 ELSE 0 END) ASC, " . mo_workgroup_order_sql('w') . ", ") : '';
$res_u = $db->select_query(
	"SELECT u.id, u.category_name, u.posit, u.working "
	. "FROM " . TB_user . " u "
	. $wg_join
	. "WHERE {$where_u} "
	. "ORDER BY {$wg_ord}u.working ASC, " . mo_user_order_sql('u')
);
if ($res_u) {
	while ($u = $db->fetch($res_u)) {
		$users[intval($u['id'])] = $u;
	}
}

// โหลดข้อมูลการลงเวลาของวันที่เลือก
$date_esc = mysql_real_escape_string($sel_date);
$att_map = array();
$res_c = $db->select_query(
	"SELECT * FROM " . TB_CALENDARSWORK . " WHERE TRIM(date_event)='{$date_esc}' ORDER BY id DESC"
);
if ($res_c) {
	while ($c = $db->fetch($res_c)) {
		$pid = intval($c['person'] ?? 0);
		if ($pid > 0 && !isset($att_map[$pid])) {
			$att_map[$pid] = $c;
		}
	}
}

// โหลดข้อมูลการลา (TB_TKK6) และคำขอไปราชการ (TB_APPROVAL) ของวันที่เลือก
$yearla_name = '';
if (defined('TB_YEARLA_CAT')) {
	$res_yl = $db->select_query("SELECT name FROM " . TB_YEARLA_CAT . " ORDER BY id DESC LIMIT 1");
	if ($res_yl && ($yl = $db->fetch($res_yl))) $yearla_name = trim((string)($yl['name'] ?? ''));
}
$cw_leave_map = array();
if (defined('TB_TKK6') && $yearla_name !== '') {
	$yl_esc = mysql_real_escape_string($yearla_name);
	$res_la_all = $db->select_query("SELECT id, cat, la, comment1 FROM " . TB_TKK6 . " WHERE yearla='{$yl_esc}' AND '{$date_esc}' BETWEEN date1 AND date2 ORDER BY id DESC");
	while ($res_la_all && ($lr = $db->fetch($res_la_all))) {
		$cid = intval($lr['cat'] ?? 0);
		if ($cid > 0 && !isset($cw_leave_map[$cid])) $cw_leave_map[$cid] = $lr;
	}
}
$cw_travel_map = array();
if (defined('TB_APPROVAL')) {
	$res_ap_all = $db->select_query("SELECT id, cat, person, comment FROM " . TB_APPROVAL . " WHERE '{$date_esc}' BETWEEN date AND date1 ORDER BY id DESC");
	while ($res_ap_all && ($ap = $db->fetch($res_ap_all))) {
		$cid = intval($ap['cat'] ?? 0);
		if ($cid > 0 && !isset($cw_travel_map[$cid])) $cw_travel_map[$cid] = $ap;
		foreach (explode(',', (string)($ap['person'] ?? '')) as $raw_pid) {
			$pid = intval(trim($raw_pid));
			if ($pid > 0 && !isset($cw_travel_map[$pid])) $cw_travel_map[$pid] = $ap;
		}
	}
}

// สรุปสถิติและนับจำนวนบุคลากรต่อกลุ่มงาน
$cnt_total = count($users);
$cnt_office = 0;
$cnt_wfh = 0;
$cnt_travel = 0;
$cnt_leave = 0;
$cnt_none = 0;
$wg_counts = array();

foreach ($users as $uid => $u) {
	$wid_u = intval($u['working'] ?? 0);
	$wg_counts[$wid_u] = ($wg_counts[$wid_u] ?? 0) + 1;
	$c = isset($att_map[$uid]) ? $att_map[$uid] : null;
	$pw = $c ? trim((string)($c['p_work'] ?? '')) : '';
	if ($pw === '') {
		if (isset($cw_travel_map[$uid])) {
			$pw = 'ไปราชการ';
		} elseif (isset($cw_leave_map[$uid])) {
			$la_txt = trim((string)($cw_leave_map[$uid]['la'] ?? ''));
			$pw = ($la_txt !== '' && mb_strpos($la_txt, 'ลา') === 0) ? $la_txt : ('ลา' . $la_txt);
		}
	}
	if ($pw === '') {
		$cnt_none++;
	} elseif (stripos($pw, 'WFH') !== false || mb_strpos($pw, 'นอกสถานที่') !== false) {
		$cnt_wfh++;
	} elseif (mb_strpos($pw, 'มาปฏิบัติราชการ') !== false) {
		$cnt_office++;
	} elseif (mb_strpos($pw, 'ไปราชการ') !== false) {
		$cnt_travel++;
	} else {
		$cnt_leave++;
	}
}

$org_title = defined('WEB_TITLE') ? trim(strip_tags((string)WEB_TITLE)) : 'สำนักงาน';
$wg_label  = ($sel_working > 0 && isset($workgroups[$sel_working])) ? $workgroups[$sel_working] : 'ทุกกลุ่มงาน';

$chk_name = trim((string)($tcfg['print_checker_name'] ?? ''));
$chk_pos  = trim((string)($tcfg['print_checker_pos'] ?? ''));
$app_name = trim((string)($tcfg['print_approver_name'] ?? ''));
$app_pos  = trim((string)($tcfg['print_approver_pos'] ?? ''));

$chk_name_line = $chk_name !== '' ? '(' . $chk_name . ')' : '(............................................................)';
$chk_pos_line  = $chk_pos !== '' ? 'ตำแหน่ง ' . $chk_pos : 'ตำแหน่ง .......................................................';
$app_name_line = $app_name !== '' ? '(' . $app_name . ')' : '(............................................................)';
$app_pos_line  = $app_pos !== '' ? 'ตำแหน่ง ' . $app_pos : 'ตำแหน่ง .......................................................';

$printed_at_php = date('d/m/') . (intval(date('Y')) + 543) . ' ' . date('H:i');
$__pm = function_exists('mo_print_margins') ? mo_print_margins() : array('top'=>2.0,'bottom'=>2.0,'left'=>3.0,'right'=>2.0,'top_css'=>'2cm','right_css'=>'2cm','bottom_css'=>'2cm','left_css'=>'3cm','footer_bottom_css'=>'0.5cm','top_right_pb_css'=>'0.4cm');
$__cw_footer_bottom_css = function_exists('mo_print_margins_css_value') ? mo_print_margins_css_value(max(0.4, round($__pm['bottom'] - 1.4, 2))) : '0.6cm';
$__cw_spacer_bottom_css = function_exists('mo_print_margins_css_value') ? mo_print_margins_css_value(max(3.6, round($__pm['bottom'] + 2.2, 2))) : '4.2cm';
?>
<style>
.mo-print-sheet {
	background: #fff;
	border: 1px solid var(--mo-border, #dbe3ef);
	border-radius: 0.75rem;
	padding: 1.5rem 1.75rem;
}
.cw-print-shell {
	width: 100%;
	border-collapse: collapse;
}
.cw-print-head,
.cw-print-foot {
	display: none;
}
.mo-print-table {
	width: 100%;
	border-collapse: collapse;
	font-size: 13.5px;
}
.mo-print-table th,
.mo-print-table td {
	border: 1px solid #334155;
	padding: 5px 8px;
	vertical-align: middle;
}
.mo-print-table thead th {
	background: #f1f5f9;
	font-weight: 700;
	text-align: center;
}
.mo-print-table tr.cw-wg-row td {
	background: #e2e8f0 !important;
	font-weight: 700;
	color: #0f172a;
	padding: 6px 10px;
	-webkit-print-color-adjust: exact;
	print-color-adjust: exact;
	page-break-after: avoid;
	break-after: avoid;
}
.cw-print-footer {
	margin-top: 2rem;
	padding-top: 0.75rem;
	background: #ffffff;
}
.cw-print-sig {
	display: flex;
	justify-content: space-between;
	gap: 1rem;
	text-align: center;
	font-size: 13px;
	line-height: 1.55;
	margin-bottom: 0.85rem;
}
.cw-print-sig__col {
	flex: 1 1 50%;
}
.cw-print-meta {
	border-top: 1px solid #cbd5e1;
	padding-top: 4px;
	font-family: Tahoma, sans-serif;
	font-size: 9pt;
	line-height: 1.35;
	color: #000000;
	text-align: left;
}
.cw-print-meta__line {
	white-space: nowrap;
	overflow: hidden;
	text-overflow: ellipsis;
}
@media print {
	@page {
		size: A4 portrait;
		margin: <?=$__pm['top_css'];?> 0 0 0;
		@top-right {
			content: counter(page, thai) "/" counter(pages, thai);
			font-family: 'Sarabun', Tahoma, sans-serif;
			font-size: 10pt;
			color: #000000;
			vertical-align: bottom;
			padding-right: <?=$__pm['right_css'];?>;
			padding-bottom: <?=$__pm['top_right_pb_css'];?>;
		}
	}
	html, body { margin: 0 !important; padding: 0 !important; background: #fff !important; }
	header.mo-header, footer, .mo-footer, .mo-no-print { display: none !important; }
	main.mo-main { background: #fff !important; padding: 0 !important; margin: 0 !important; }
	.container-lg { max-width: 100% !important; padding: 0 !important; margin: 0 !important; }
	.mo-print-sheet { border: none !important; border-radius: 0 !important; padding: 0 !important; box-shadow: none !important; }
	.cw-print-head { display: table-header-group; }
	.cw-print-foot { display: table-footer-group; }
	.cw-print-spacer-top { padding: 0 !important; border: 0 !important; }
	.cw-print-spacer-top > div { height: 0; }
	.cw-print-spacer-bottom { padding: 0 !important; border: 0 !important; }
	.cw-print-spacer-bottom > div { height: <?=$__cw_spacer_bottom_css;?>; }
	.cw-print-body-cell { padding: 0 <?=$__pm['right_css'];?> 0 <?=$__pm['left_css'];?> !important; }
	.mo-print-table { font-size: 12px; }
	.mo-print-table thead { display: table-header-group; }
	.mo-print-table tr { page-break-inside: avoid; break-inside: avoid; }
	.cw-print-footer {
		position: fixed;
		bottom: <?=$__cw_footer_bottom_css;?>;
		left: <?=$__pm['left_css'];?>;
		right: <?=$__pm['right_css'];?>;
		margin-top: 0 !important;
		padding-top: 4px;
		background: #ffffff;
	}
	.cw-print-sig {
		font-size: 11.5px;
		line-height: 1.45;
		margin-bottom: 4px;
	}
}
</style>

<div class="container-lg py-3 px-2 px-md-3" style="max-width:1020px;">
	<!-- แถบเครื่องมือเลือกวันที่ / กลุ่มงาน / สั่งพิมพ์ (ซ่อนเมื่อพิมพ์) -->
	<div class="card shadow-sm border mb-3 mo-no-print">
		<div class="card-body p-3">
			<form method="get" action="index.php" class="row g-2 align-items-end">
				<input type="hidden" name="name" value="calendarswork">
				<input type="hidden" name="file" value="print">

				<div class="col-12 col-sm-4 col-md-3">
					<label for="mo-p-date" class="form-label small fw-semibold mb-1">วันที่ต้องการพิมพ์</label>
					<input id="mo-p-date" type="date" name="date" value="<?=mo_e($sel_date);?>" class="form-control form-control-sm" onchange="this.form.submit();">
				</div>
				<div class="col-12 col-sm-5 col-md-4">
					<label for="mo-p-wg" class="form-label small fw-semibold mb-1">กลุ่มงาน</label>
					<select id="mo-p-wg" name="working" class="form-select form-select-sm" onchange="this.form.submit();">
						<option value="0">-- ทุกกลุ่มงาน --</option>
						<?php foreach ($workgroups as $wk_id => $wk_nm) { ?>
							<option value="<?=$wk_id;?>"<?=$sel_working === $wk_id ? ' selected' : '';?>><?=mo_e($wk_nm);?></option>
						<?php } ?>
					</select>
				</div>
				<div class="col-12 col-sm-3 col-md-5 d-flex flex-wrap justify-content-md-end gap-2">
					<button type="button" onclick="cwPrintPage();" class="btn btn-primary btn-sm fw-semibold px-3">
						🖨️ พิมพ์เอกสาร (A4)
					</button>
					<a href="export_attendance.php?mode=day&amp;date=<?=urlencode($sel_date);?>&amp;working=<?=$sel_working;?>" class="btn btn-success btn-sm fw-semibold">📊 Export Excel</a>
					<?php if (!empty($_SESSION['admin_user'])) { ?>
					<a href="?name=admin&amp;file=time_signers" class="btn btn-outline-primary btn-sm fw-semibold">ตั้งค่าผู้ลงนาม</a>
					<?php } ?>
					<a href="?name=calendarswork&amp;file=index" class="btn btn-outline-secondary btn-sm fw-semibold">← กลับบัญชีลงเวลา</a>
				</div>
			</form>
		</div>
	</div>

	<!-- เอกสารบัญชีลงเวลาสำหรับพิมพ์ -->
	<div class="mo-print-sheet shadow-sm">
		<table class="cw-print-shell">
			<thead class="cw-print-head"><tr><td class="cw-print-spacer-top"><div></div></td></tr></thead>
			<tbody>
				<tr>
					<td class="cw-print-body-cell">
						<div class="text-center mb-3">
							<div class="fs-5 fw-bold text-dark">บัญชีลงเวลาปฏิบัติราชการของบุคลากร</div>
							<div class="fw-semibold text-dark"><?=mo_e($org_title);?></div>
							<div class="small text-secondary mt-1">
								ประจำ<?=mo_e($thai_date);?> · กลุ่มงาน: <strong><?=mo_e($wg_label);?></strong>
							</div>
						</div>

						<div class="small mb-2 d-flex flex-wrap gap-3 justify-content-center border rounded py-1 px-2 bg-light">
							<span>รวมบุคลากร: <strong><?=$cnt_total;?></strong> คน</span>
							<span>มาปฏิบัติราชการ: <strong><?=$cnt_office;?></strong></span>
							<span>WFH: <strong><?=$cnt_wfh;?></strong></span>
							<span>ไปราชการ: <strong><?=$cnt_travel;?></strong></span>
							<span>ลา/อื่นๆ: <strong><?=$cnt_leave;?></strong></span>
							<span>ยังไม่ลงเวลา: <strong><?=$cnt_none;?></strong></span>
						</div>

						<div class="table-responsive">
							<table class="mo-print-table">
								<thead>
									<tr>
										<th style="width:44px;">ที่</th>
										<th>ชื่อ - สกุล</th>
										<th style="width:20%;">ตำแหน่ง</th>
										<th style="width:16%;">สถานะ</th>
										<th style="width:10%;">เวลาเข้า</th>
										<th style="width:10%;">เวลาออก</th>
										<th style="width:14%;">หมายเหตุ</th>
									</tr>
								</thead>
								<tbody>
								<?php
								if (empty($users)) {
									echo '<tr><td colspan="7" class="text-center py-3 text-muted">ไม่พบข้อมูลบุคลากร</td></tr>';
								} else {
									$i = 1;
									$cur_wg = null;
									foreach ($users as $uid => $u) {
										$wid_u = intval($u['working'] ?? 0);
										$wg_n  = isset($workgroups[$wid_u]) ? $workgroups[$wid_u] : 'ไม่ระบุกลุ่มงาน';
										if ($cur_wg !== $wid_u) {
											$cur_wg = $wid_u;
								?>
									<tr class="cw-wg-row">
										<td colspan="7"><?=mo_e($wg_n);?> (<?=number_format($wg_counts[$wid_u] ?? 0);?> คน)</td>
									</tr>
								<?php
										}
										$c = isset($att_map[$uid]) ? $att_map[$uid] : null;
										$pw = $c ? trim((string)($c['p_work'] ?? '')) : '';
										if ($pw === '') {
											if (isset($cw_travel_map[$uid])) {
												$pw = 'ไปราชการ';
											} elseif (isset($cw_leave_map[$uid])) {
												$la_txt = trim((string)($cw_leave_map[$uid]['la'] ?? ''));
												$pw = ($la_txt !== '' && mb_strpos($la_txt, 'ลา') === 0) ? $la_txt : ('ลา' . $la_txt);
											}
										}
										$t_in  = $c ? trim((string)($c['timeout'] ?? '')) : '';
										$t_out = $c ? trim((string)($c['timeout2'] ?? '')) : '';
										$wd    = $c ? trim((string)($c['work_detail'] ?? '')) : '';
										if ($wd === 'ปฏิบัติงานในสำนักงาน') $wd = '';

										$is_office = ($pw !== '' && mb_strpos($pw, 'มาปฏิบัติราชการ') !== false);
										$is_wfh    = ($pw !== '' && (stripos($pw, 'WFH') !== false || mb_strpos($pw, 'นอกสถานที่') !== false));
										if ($pw !== '' && !$is_office && !$is_wfh) {
											$status_display = '-';
											if ($wd === '') {
												$note_display = $pw;
											} elseif (mb_strpos($wd, $pw) !== false) {
												$note_display = $wd;
											} else {
												$note_display = $pw . ' (' . $wd . ')';
											}
										} else {
											$status_display = ($pw !== '' ? $pw : 'ยังไม่ลงเวลา');
											$note_display   = $wd;
										}
								?>
									<tr>
										<td class="text-center"><?=$i++;?></td>
										<td><?=mo_e($u['category_name'] ?? '-');?></td>
										<td style="font-size:12px;">
											<div><?=mo_e($u['posit'] ?? '');?></div>
										</td>
										<td class="text-center"><?=mo_e($status_display);?></td>
										<td class="text-center"><?=mo_e($t_in !== '' ? $t_in : '-');?></td>
										<td class="text-center"><?=mo_e($t_out !== '' ? $t_out : '-');?></td>
										<td style="font-size:12px;"><?=mo_e($note_display);?></td>
									</tr>
								<?php
									}
								}
								?>
								</tbody>
							</table>
						</div>
					</td>
				</tr>
			</tbody>
			<tfoot class="cw-print-foot"><tr><td class="cw-print-spacer-bottom"><div></div></td></tr></tfoot>
		</table>

		<!-- ส่วนท้ายเอกสาร (แสดงทุกหน้าตอนพิมพ์: ช่องลงนามอยู่เหนือ พิมพ์เมื่อ + ลิงก์ แบบ tkk1) -->
		<div class="cw-print-footer">
			<div class="cw-print-sig">
				<div class="cw-print-sig__col">
					<div>ลงชื่อ ....................................................... ผู้ตรวจสอบ</div>
					<div><?=mo_e($chk_name_line);?></div>
					<div><?=mo_e($chk_pos_line);?></div>
				</div>
				<div class="cw-print-sig__col">
					<div>ลงชื่อ ....................................................... ผู้บังคับบัญชา</div>
					<div><?=mo_e($app_name_line);?></div>
					<div><?=mo_e($app_pos_line);?></div>
				</div>
			</div>
			<div class="cw-print-meta">
				<div class="cw-print-meta__line">พิมพ์เมื่อ <span id="cw-print-time"><?=mo_e($printed_at_php);?></span></div>
			</div>
		</div>
	</div>
</div>
<script>
function cwUpdatePrintFooter() {
	var now = new Date();
	var d = String(now.getDate()).padStart(2, '0');
	var m = String(now.getMonth() + 1).padStart(2, '0');
	var y = now.getFullYear() + 543;
	var hh = String(now.getHours()).padStart(2, '0');
	var mm = String(now.getMinutes()).padStart(2, '0');
	var tEl = document.getElementById('cw-print-time');
	if (tEl) tEl.textContent = d + '/' + m + '/' + y + ' ' + hh + ':' + mm;
}
function cwPrintPage() {
	cwUpdatePrintFooter();
	window.print();
}
window.addEventListener('beforeprint', cwUpdatePrintFooter);
cwUpdatePrintFooter();
</script>
