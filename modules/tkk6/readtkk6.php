<?php
mo_require_any_login();
$_GET['id'] = intval($_GET['id'] ?? 0);
$doc_id = $_GET['id'];

$__tkk6_font_cfg = function_exists('mo_fonts_load_config') ? mo_fonts_load_config() : array();
$__tkk6_memo_font = trim((string)($__tkk6_font_cfg['default_font'] ?? ''));
$__tkk6_memo_font = str_replace(array("'", '"', ';', '<', '>'), '', $__tkk6_memo_font);
$__tkk6_font_stack = ($__tkk6_memo_font !== '' ? "'{$__tkk6_memo_font}', " : "") . "'TH Sarabun New', 'TH SarabunPSK', 'Sarabun', sans-serif";
$__pm = function_exists('mo_print_margins') ? mo_print_margins() : array('top'=>2.0,'bottom'=>2.0,'left'=>3.0,'right'=>2.0,'top_css'=>'2cm','right_css'=>'2cm','bottom_css'=>'2cm','left_css'=>'3cm','footer_bottom_css'=>'0.5cm','top_right_pb_css'=>'0.4cm');
?>
<link href="style_web.css" rel="stylesheet" type="text/css" />
<style type="text/css">
.tkk1-print-footer, .tkk6-print-head, .tkk6-print-foot { display: none; }
.tkk6-toolbar {
	width: 92%;
	max-width: 21cm;
	margin: 12px auto 10px;
	display: flex;
	justify-content: flex-end;
	align-items: center;
	gap: 8px;
}
.tkk6-print-shell {
	width: 92%;
	max-width: 21cm;
	margin: 0 auto 24px;
	background: #ffffff;
	table-layout: fixed;
	border-collapse: collapse;
	box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
	font-family: <?=$__tkk6_font_stack;?> !important;
	color: #000000;
	text-align: left !important;
}
.tkk6-print-shell td,
.tkk6-print-shell th,
.tkk6-print-shell div,
.tkk6-print-shell p,
.tkk6-print-shell span {
	font-family: <?=$__tkk6_font_stack;?> !important;
	word-break: normal;
	overflow-wrap: break-word;
	line-break: strict;
}
.tkk6-print-shell > tbody > tr > td {
	padding: 0 2cm;
}
.tkk6-print-shell > tbody > tr.tkk6-first-row > td {
	padding-top: 1.6cm;
}
.tkk6-print-shell > tbody > tr.tkk6-last-row > td {
	padding-bottom: 1.6cm;
}
.tkk6-doc-title {
	font-size: 20pt !important;
	font-weight: 700 !important;
	font-synthesis: weight;
	color: #000000;
	text-align: center;
	line-height: 1.15;
	margin-bottom: 4mm;
}
.tkk6-body-text {
	font-size: 16pt !important;
	font-weight: 400;
	line-height: 1.25 !important;
	color: #000000;
}
.tkk6-label {
	font-size: 16pt !important;
	font-weight: 700 !important;
	font-synthesis: weight;
	color: #000000;
}
.tkk6-indent {
	text-indent: 2.5cm;
	text-align: justify;
	text-justify: inter-character;
	margin: 2mm 0;
}
.tkk6-sign-img {
	max-height: 60px;
	max-width: 160px;
	width: auto;
	object-fit: contain;
	display: inline-block;
}
.tkk6-stats-table {
	width: 100%;
	border-collapse: collapse;
	margin-bottom: 4mm;
	font-size: 16pt !important;
	line-height: 1.25 !important;
}
.tkk6-stats-table th,
.tkk6-stats-table td {
	border: 1px solid #000000;
	padding: 4px 6px;
	font-size: 16pt !important;
	line-height: 1.25 !important;
	color: #000000;
	vertical-align: middle;
}
.tkk6-stats-table th {
	font-weight: 700 !important;
	text-align: center;
	background: #f8f9fa;
}
.tkk6-stats-table td {
	font-weight: 400 !important;
}
.tkk6-cols-table {
	width: 100%;
	border-collapse: collapse;
	table-layout: fixed;
	font-size: 16pt !important;
	line-height: 1.25 !important;
}
.tkk6-cols-table > tbody > tr > td {
	vertical-align: top;
	padding-top: 4mm;
	font-size: 16pt !important;
	line-height: 1.25 !important;
}
.tkk6-comment-item {
	padding-bottom: 3mm;
	margin-bottom: 3mm;
	border-bottom: 1px dotted #999999;
}
.tkk6-comment-item:last-child {
	border-bottom: none;
	margin-bottom: 0;
}
.tkk6-no-break {
	page-break-inside: avoid;
	break-inside: avoid;
}
@media print {
	@page {
		size: A4;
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
	html, body { background: #ffffff !important; margin: 0 !important; padding: 0 !important; }
	.noprint, .mo-footer { display: none !important; }
	.tkk6-print-shell {
		width: 100% !important;
		max-width: none !important;
		height: auto !important;
		box-shadow: none !important;
		margin: 0 !important;
	}
	.tkk6-print-head { display: table-header-group; }
	.tkk6-print-foot { display: table-footer-group; }
	.tkk6-print-spacer-top { padding: 0 !important; border: 0 !important; }
	.tkk6-print-spacer-top > div { height: 0; }
	.tkk6-print-spacer-bottom { padding: 0 !important; border: 0 !important; }
	.tkk6-print-spacer-bottom > div { height: <?=$__pm['bottom_css'];?>; }
	.tkk6-print-shell > tbody > tr > td {
		padding-left: <?=$__pm['left_css'];?> !important;
		padding-right: <?=$__pm['right_css'];?> !important;
	}
	.tkk6-print-shell > tbody > tr.tkk6-first-row > td {
		padding-top: 0 !important;
	}
	.tkk6-print-shell > tbody > tr.tkk6-last-row > td {
		padding-bottom: 0 !important;
	}
	.tkk1-print-footer {
		display: block;
		position: fixed;
		bottom: <?=$__pm['footer_bottom_css'];?>;
		left: <?=$__pm['left_css'];?>;
		right: <?=$__pm['right_css'];?>;
		font-family: Tahoma, sans-serif;
		font-size: 9pt;
		line-height: 1.35;
		color: #000000;
		text-align: left;
		background: #ffffff;
		overflow: hidden;
	}
	.tkk1-print-footer__line {
		white-space: nowrap;
		overflow: hidden;
		text-overflow: ellipsis;
	}
}
</style>

<script type="text/javascript">
function updatePrintFooter() {
	var now = new Date();
	var d = String(now.getDate()).padStart(2, '0');
	var m = String(now.getMonth() + 1).padStart(2, '0');
	var y = now.getFullYear() + 543;
	var hh = String(now.getHours()).padStart(2, '0');
	var mm = String(now.getMinutes()).padStart(2, '0');
	var tEl = document.getElementById('tkk1-print-time');
	var uEl = document.getElementById('tkk1-print-url');
	if (tEl) tEl.textContent = d + '/' + m + '/' + y + ' ' + hh + ':' + mm;
	if (uEl) uEl.textContent = window.location.href;
}
window.addEventListener('beforeprint', updatePrintFooter);
function printPage() {
	updatePrintFooter();
	if (window.print) {
		window.print();
	} else {
		alert("Sorry, your browser doesn't support this feature.");
	}
}
</script>

<div class="tkk6-toolbar noprint">
	<button type="button" class="btn btn-primary btn-sm px-3 d-inline-flex align-items-center gap-1" onclick="printPage();">
		<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
			<path d="M2.5 8a.5.5 0 1 0 0-1 .5.5 0 0 0 0 1"/>
			<path d="M5 1a2 2 0 0 0-2 2v2H2a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h1v1a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2v-1h1a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-1V3a2 2 0 0 0-2-2zM4 3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2H4zm1 5a2 2 0 0 0-2 2v1H2a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-1v-1a2 2 0 0 0-2-2zm7 2v3a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1"/>
		</svg>
		<span>พิมพ์เอกสาร</span>
	</button>
	<button type="button" class="btn btn-outline-secondary btn-sm px-3" onclick="window.open('','_self');window.close();">ปิดหน้าต่าง</button>
</div>

<div class="tkk1-print-footer">
	<div class="tkk1-print-footer__line">พิมพ์เมื่อ <span id="tkk1-print-time"></span></div>
	<div class="tkk1-print-footer__line"><span id="tkk1-print-url"></span></div>
</div>

<?php
$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);

$res['yearla'] = $db->select_query("SELECT * FROM " . TB_YEARLA_CAT . " ORDER BY id ");
$arr['yearla'] = $res['yearla'] ? $db->fetch($res['yearla']) : false;

$res['tkk6'] = $doc_id > 0 ? $db->select_query("SELECT * FROM " . TB_TKK6 . " WHERE id='" . $doc_id . "' ") : false;
$arr['tkk6'] = $res['tkk6'] ? $db->fetch($res['tkk6']) : false;

if (!$arr['tkk6'] || empty($arr['tkk6']['id'])) {
	$db->closedb();
	echo '<div class="container py-5" style="max-width:640px;"><div class="alert alert-warning text-center shadow-sm">ไม่พบข้อมูลใบลาพักผ่อน</div></div>';
	return;
}

$applicant_id = intval($arr['tkk6']['cat'] ?? 0);
$res_applicant = $db->select_query("SELECT * FROM " . TB_user . " WHERE id='" . $applicant_id . "' ");
$applicant_user = $res_applicant ? $db->fetch($res_applicant) : false;

$yearla_val = trim((string)($arr['tkk6']['yearla'] ?? ''));
if ($yearla_val === '') {
	$yearla_val = trim((string)($arr['yearla']['name'] ?? ''));
}
$res['category'] = $db->select_query(
	"SELECT * FROM " . TB_TKK6_CAT . " WHERE cat='" . $applicant_id . "' AND yearla='" . mysql_real_escape_string($yearla_val) . "' "
);
$arr['category'] = $res['category'] ? $db->fetch($res['category']) : false;

// สถิติการลาในปีงบประมาณนี้
$uid_sql = intval($applicant_user['id'] ?? $applicant_id);
$yl_esc  = mysql_real_escape_string($yearla_val);
$la_esc  = mysql_real_escape_string((string)($arr['tkk6']['la'] ?? ''));

$sql7 = "SELECT SUM(numpoi) AS tt7 FROM web_tkk6 WHERE cat='" . $uid_sql . "' AND yearla='" . $yl_esc . "' AND la='" . $la_esc . "' AND id<'" . $doc_id . "' ";
$dbquery7 = mysql_query($sql7);
$result7 = $dbquery7 ? mysql_fetch_array($dbquery7) : false;
$rest = (float)($result7['tt7'] ?? 0);
if (is_file(dirname(dirname(__DIR__)) . '/includes/leave_policy.in.php')) {
	require_once dirname(dirname(__DIR__)) . '/includes/leave_policy.in.php';
	$__tr_used_rest = mo_leave_policy_get_prior_transfer_used($db, $uid_sql, $yearla_val);
	$rest = round($rest + (float)($__tr_used_rest['rest'] ?? 0), 1);
}

$sql8 = "SELECT numpoi AS tt8 FROM web_tkk6 WHERE cat='" . $uid_sql . "' AND yearla='" . $yl_esc . "' AND la='" . $la_esc . "' AND id='" . $doc_id . "' ";
$dbquery8 = mysql_query($sql8);
$result8 = $dbquery8 ? mysql_fetch_array($dbquery8) : false;
$rest1 = (float)($result8['tt8'] ?? 0);

// ผู้ตรวจสอบ (laysen2)
$checker_raw = trim((string)($arr['tkk6']['laysen2'] ?? ''));
$is_sys_checker = (strtoupper($checker_raw) === 'SYSTEM');
$checker_id = $is_sys_checker ? 0 : intval($checker_raw);
$res_checker = $checker_id > 0 ? $db->select_query("SELECT * FROM " . TB_user . " WHERE id='" . $checker_id . "' ") : false;
$checker_user = $res_checker ? $db->fetch($res_checker) : false;

// ผู้รับมอบหมายงาน (reason)
$delegate_id = intval($arr['tkk6']['reason'] ?? 0);
$res_delegate = $delegate_id > 0 ? $db->select_query("SELECT * FROM " . TB_user . " WHERE id='" . $delegate_id . "' ") : false;
$delegate_user = $res_delegate ? $db->fetch($res_delegate) : false;

// ความเห็นผู้บังคับบัญชา
$comments = array();
if (!empty($arr['tkk6']['enable_comment'])) {
	$res['comment'] = $db->select_query("SELECT * FROM " . TB_TKK6_COMMENT . " WHERE tkk6_id='" . intval($arr['tkk6']['id']) . "' ORDER BY id ");
	while ($res['comment'] && ($cmt_row = $db->fetch($res['comment']))) {
		$c_uid = intval($cmt_row['laysen1'] ?? 0);
		$cmt_user = false;
		if ($c_uid > 0) {
			$res_cu = $db->select_query("SELECT * FROM " . TB_user . " WHERE id='" . $c_uid . "' ");
			$cmt_user = $res_cu ? $db->fetch($res_cu) : false;
		}
		$cmt_row['_actor'] = mo_comment_actor_info('web_tkk6_comment', $cmt_row, $cmt_user);
		$comments[] = $cmt_row;
	}
}
$db->closedb();

$esc = function ($v) {
	return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
};
$fmt_pos = function ($text) use ($esc) {
	return preg_replace('/&lt;br\s*\/?&gt;/i', '<br>', $esc($text));
};

$la_raw = trim((string)($arr['tkk6']['la'] ?? ''));
if ($la_raw === '') {
	$doc_heading = 'แบบใบลาพักผ่อน';
} elseif (preg_match('/^ลา/u', $la_raw)) {
	$doc_heading = 'แบบใบ' . $la_raw;
} else {
	$doc_heading = 'แบบใบลา' . $la_raw;
}

$cum_days   = (float)($arr['category']['cumulative'] ?? 0);
$claim_days = (float)($arr['category']['claim'] ?? 0);
$total_days = $cum_days + $claim_days;

$date_main = !empty($arr['tkk6']['date']) ? thainumDigit((string)thai_date_fullmonth(strtotime($arr['tkk6']['date']))) : '-';
$date_from = !empty($arr['tkk6']['date1']) ? thainumDigit((string)thai_date_fullmonth(strtotime($arr['tkk6']['date1']))) : '-';
$date_to   = !empty($arr['tkk6']['date2']) ? thainumDigit((string)thai_date_fullmonth(strtotime($arr['tkk6']['date2']))) : '-';
?>

<table class="tkk6-print-shell" align="center" bgcolor="#ffffff" cellspacing="0" cellpadding="0" border="0">
	<thead class="tkk6-print-head"><tr><td class="tkk6-print-spacer-top"><div></div></td></tr></thead>
	<tfoot class="tkk6-print-foot"><tr><td class="tkk6-print-spacer-bottom"><div></div></td></tr></tfoot>
	<tbody>
		<tr class="tkk6-first-row tkk6-no-break">
			<td>
				<div class="tkk6-doc-title"><?= $esc($doc_heading); ?></div>
				<div class="tkk6-body-text" style="text-align: right; margin-bottom: 1mm;">
					<span class="tkk6-label">ที่</span>&nbsp;&nbsp;<?= $esc(thainumDigit((string)($arr['tkk6']['address'] ?? ''))); ?>
				</div>
				<div class="tkk6-body-text" style="display: flex; width: 100%; margin-bottom: 2mm;">
					<div style="width: 50%;"></div>
					<div style="width: 50%;"><span class="tkk6-label">วันที่</span>&nbsp;&nbsp;<?= $esc($date_main); ?></div>
				</div>
				<div class="tkk6-body-text" style="margin-bottom: 1mm;">
					<span class="tkk6-label">เรื่อง</span>&nbsp;&nbsp;<?= $esc(thainumDigit((string)($arr['tkk6']['topic'] ?? ''))); ?>
				</div>
				<div class="tkk6-body-text" style="margin-bottom: 2mm;">
					<span class="tkk6-label">เรียน</span>&nbsp;&nbsp;ผู้อำนวยการ<?= $esc(WEB_TITLE); ?>
				</div>
			</td>
		</tr>

		<tr>
			<td class="tkk6-body-text">
				<p class="tkk6-indent">
					<span class="tkk6-label">ข้าพเจ้า</span>&nbsp;<?= $esc($arr['tkk6']['name'] ?? ''); ?>
					&nbsp;<span class="tkk6-label">ตำแหน่ง</span>&nbsp;<?= $esc(trim((string)($arr['tkk6']['position'] ?? '') . ' ' . (string)($arr['tkk6']['kom'] ?? ''))); ?>
					&nbsp;สังกัด&nbsp;<?= $esc(WEB_TITLE); ?>
					&nbsp;มีวันลาพักผ่อนสะสม&nbsp;<?= $esc(thainumDigit((string)($arr['category']['cumulative'] ?? '0'))); ?>&nbsp;วันทำการ
					&nbsp;มีสิทธิลาพักผ่อนประจำปีนี้&nbsp;<?= $esc(thainumDigit((string)($arr['category']['claim'] ?? '0'))); ?>&nbsp;วันทำการ
					&nbsp;รวมเป็น&nbsp;<?= $esc(thainumDigit((string)$total_days)); ?>&nbsp;วันทำการ
					&nbsp;ขอลา<?= $esc($la_raw); ?>
					&nbsp;ตั้งแต่วันที่&nbsp;<?= $esc($date_from); ?>
					&nbsp;ถึงวันที่&nbsp;<?= $esc($date_to); ?>
					&nbsp;มีกำหนด&nbsp;<?= $esc(thainumDigit((string)($arr['tkk6']['numpoi'] ?? '0'))); ?>&nbsp;วัน
					&nbsp;ในระหว่างลาติดต่อข้าพเจ้าได้ที่&nbsp;<?= $esc(thainumDigit((string)($arr['tkk6']['satanti'] ?? ''))); ?>
					&nbsp;โทรศัพท์&nbsp;<?= $esc(thainumDigit((string)($arr['tkk6']['tel'] ?? ''))); ?>
				</p>
			</td>
		</tr>

		<tr class="tkk6-no-break">
			<td class="tkk6-body-text" style="padding-top: 3mm; padding-bottom: 4mm;">
				<div style="display: flex; width: 100%;">
					<div style="width: 45%;"></div>
					<div style="width: 55%; text-align: center;">
						<div class="tkk6-label" style="margin-bottom: 2mm;">ขอแสดงความนับถือ</div>
						<?php
						$__app_info = function_exists('mo_doc_actor_info')
							? mo_doc_actor_info('web_tkk6', $doc_id, 'applicant', $applicant_user)
							: array(
								'name'   => ($arr['tkk6']['name'] ?? ''),
								'posit'  => ($applicant_user['posit'] ?? ''),
								'work'   => ($applicant_user['work'] ?? ''),
								'level'  => ($applicant_user['level'] ?? ''),
								'status' => ($applicant_user['status'] ?? ''),
								'school' => ($applicant_user['school'] ?? ''),
								'laysen' => ($applicant_id > 0 && is_file('laysen/' . $applicant_id . '.jpg') ? ($applicant_id . '.jpg') : ''),
							);
						$__app_school = trim((string)($__app_info['school'] ?? ($applicant_user['school'] ?? '')));
						$__app_level  = (string)($__app_info['level'] ?? ($applicant_user['level'] ?? ''));
						$__app_status = intval($__app_info['status'] ?? ($applicant_user['status'] ?? 0));
						?>
						<?php if (!empty($__app_info['laysen']) && is_file('laysen/' . $__app_info['laysen'])): ?>
							<div><img src="laysen/<?= $esc($__app_info['laysen']); ?>" alt="" class="tkk6-sign-img"></div>
						<?php endif; ?>
						<div>(<?= $esc($__app_info['name'] !== '' ? $__app_info['name'] : ($arr['tkk6']['name'] ?? '')); ?>)</div>
						<div>
							<?= $esc($__app_info['posit'] ?? ''); ?>
							<?php if (($__app_info['work'] ?? '') == '2' || ($__app_info['work'] ?? '') == '3'): ?>
								&nbsp;<?= $esc(WEB_AREA); ?>
							<?php elseif (($__app_level === '3' || $__app_status === 4) && $__app_school !== ''): ?>
								&nbsp;<?= $esc($__app_school); ?>
							<?php endif; ?>
						</div>
					</div>
				</div>
				<?php if (!empty($arr['tkk6']['full_text'])): ?>
					<div class="noprint" style="margin-top: 3mm;">
						<span class="tkk6-label" style="color: #990000;">เอกสารแนบ</span>
						[<a href="<?= $esc((defined('DATA_DIR') ? DATA_DIR : 'data') . '/tkk6/' . ($arr['tkk6']['post_date'] ?? '') . ($arr['tkk6']['full_text'] ?? '')); ?>" target="_blank" rel="noopener"><b>ไฟล์ที่ 1</b></a>]
					</div>
				<?php endif; ?>
			</td>
		</tr>

		<tr class="tkk6-last-row">
			<td class="tkk6-body-text">
				<table class="tkk6-cols-table" cellspacing="0" cellpadding="0" border="0">
					<tr>
						<!-- คอลัมน์ซ้าย: สถิติการลา + ผู้ตรวจสอบ + มอบหมายงาน -->
						<td style="width: 48%; padding-right: 4mm;">
							<div class="tkk6-no-break">
								<div class="tkk6-label" style="margin-bottom: 2mm;">สถิติการลาในปีงบประมาณนี้</div>
								<table class="tkk6-stats-table" cellspacing="0" cellpadding="0">
									<thead>
										<tr>
											<th>ประเภทการลา</th>
											<th>ลามาแล้ว<br>วันทำการ</th>
											<th>ลาครั้งนี้<br>วันทำการ</th>
											<th>รวมเป็น<br>วันทำการ</th>
										</tr>
									</thead>
									<tbody>
										<tr>
											<td style="text-align: left;">ลาพักผ่อน</td>
											<td style="text-align: center;"><?= $esc(thainumDigit((string)round($rest, 1))); ?></td>
											<td style="text-align: center;"><?= $esc(thainumDigit((string)round($rest1, 1))); ?></td>
											<td style="text-align: center;"><?= $esc(thainumDigit((string)round($rest + $rest1, 1))); ?></td>
										</tr>
									</tbody>
								</table>
							</div>

							<div class="tkk6-no-break" style="text-align: center; margin: 4mm 0;">
								<?php if ($is_sys_checker): ?>
									<div>ลงชื่อ ...... <strong>ตรวจสอบโดยระบบ</strong> ...... ผู้ตรวจสอบ</div>
									<div>(ตรวจสอบโดยระบบ)</div>
								<?php else: ?>
									<?php
									$__chk_info = ($checker_id > 0 && function_exists('mo_doc_actor_info'))
										? mo_doc_actor_info('web_tkk6', $doc_id, 'checker', $checker_user)
										: array('name' => ($checker_user['category_name'] ?? ''), 'posit' => ($checker_user['posit'] ?? ''), 'laysen' => ($checker_id > 0 && is_file('laysen/' . $checker_id . '.jpg') ? ($checker_id . '.jpg') : ''));
									?>
									<?php if (!empty($__chk_info['laysen']) && is_file('laysen/' . $__chk_info['laysen'])): ?>
										<div><img src="laysen/<?= $esc($__chk_info['laysen']); ?>" alt="" class="tkk6-sign-img"></div>
									<?php endif; ?>
									<div>ลงชื่อ ................................. ผู้ตรวจสอบ</div>
									<?php if ($checker_id > 0 || $checker_user): ?>
										<?php if (!empty($__chk_info['name'])): ?><div>(<?= $esc($__chk_info['name']); ?>)</div><?php endif; ?>
										<?php if (!empty($__chk_info['posit'])): ?>
											<div><?= $esc($__chk_info['posit']); ?></div>
										<?php endif; ?>
									<?php endif; ?>
								<?php endif; ?>
							</div>

							<?php if ($delegate_id > 0 || !empty($delegate_user)): ?>
							<div class="tkk6-no-break" style="margin-top: 4mm;">
								<?php
								$__del_info = ($delegate_id > 0 && function_exists('mo_doc_actor_info'))
									? mo_doc_actor_info('web_tkk6', $doc_id, 'delegate', $delegate_user)
									: array('name' => ($delegate_user['category_name'] ?? ''), 'posit' => ($delegate_user['posit'] ?? ''), 'work' => ($delegate_user['work'] ?? ''), 'laysen' => ($delegate_id > 0 && is_file('laysen/' . $delegate_id . '.jpg') ? ($delegate_id . '.jpg') : ''));
								?>
								<div style="text-align: left;">
									<u>หมายเหตุ</u> ในการลาพักผ่อนครั้งนี้ข้าพเจ้าได้มอบหมายงานในหน้าที่ให้
									<?= $esc($__del_info['name'] ?? ''); ?>
									ปฏิบัติหน้าที่แทน
								</div>
								<div style="text-align: center; margin-top: 3mm;">
									<div>
										ลงชื่อ
										<?php if (!empty($__app_info['laysen']) && is_file('laysen/' . $__app_info['laysen'])): ?>
											<img src="laysen/<?= $esc($__app_info['laysen']); ?>" alt="" class="tkk6-sign-img" style="vertical-align: middle;">
										<?php else: ?>
											........................
										<?php endif; ?>
										ผู้มอบ
									</div>
									<div>(<?= $esc($__app_info['name'] !== '' ? $__app_info['name'] : ($arr['tkk6']['name'] ?? '')); ?>)</div>
									<div>
										<?= $esc($__app_info['posit'] !== '' ? $__app_info['posit'] : ($arr['tkk6']['position'] ?? '')); ?>
										<?php if (($__del_info['work'] ?? '') == '2' || ($__del_info['work'] ?? '') == '3'): ?>
											&nbsp;<?= $esc(WEB_AREA); ?>
										<?php endif; ?>
									</div>
								</div>
								<div style="text-align: center; margin-top: 3mm;">
									<div>
										ลงชื่อ
										<?php if (!empty($__del_info['laysen']) && is_file('laysen/' . $__del_info['laysen'])): ?>
											<img src="laysen/<?= $esc($__del_info['laysen']); ?>" alt="" class="tkk6-sign-img" style="vertical-align: middle;">
										<?php else: ?>
											........................
										<?php endif; ?>
										ผู้รับมอบ
									</div>
									<div>(<?= $esc($__del_info['name'] ?? ''); ?>)</div>
									<div>
										<?= $esc($__del_info['posit'] ?? ''); ?>
										<?php if (($delegate_id > 0 || $delegate_user) && intval($__del_info['work'] !== '' ? $__del_info['work'] : 99) < 4): ?>
											&nbsp;<?= $esc(WEB_AREA); ?>
										<?php endif; ?>
									</div>
								</div>
							</div>
							<?php endif; ?>
						</td>

						<!-- คอลัมน์ขวา: ความเห็นผู้บังคับบัญชา -->
						<td style="width: 52%; padding-left: 4mm;">
							<div class="tkk6-label" style="margin-bottom: 2mm;">ความเห็นผู้บังคับบัญชา</div>
							<?php if (!empty($comments)): ?>
								<?php foreach ($comments as $cmt):
									$c_status = trim((string)($cmt['comment1'] ?? ''));
									$actor    = $cmt['_actor'];
									$c_work   = trim((string)($cmt['work'] ?? ''));
									$a_wg     = trim((string)($actor['working'] ?? ''));
								?>
									<div class="tkk6-comment-item tkk6-no-break" style="text-align: center;">
										<?php if ($c_status === ''): ?>
											<?php if (!empty($cmt['detail'])): ?>
												<div><?= $esc(thainumDigit((string)$cmt['detail'])); ?></div>
											<?php endif; ?>
											<?php if (!empty($actor['laysen']) && is_file('laysen/' . $actor['laysen'])): ?>
												<div><img src="laysen/<?= $esc($actor['laysen']); ?>" alt="" class="tkk6-sign-img"></div>
											<?php endif; ?>
											<?php if ($c_work === ''): ?>
												<div>(<?= $esc($actor['name'] ?? ''); ?>)</div>
												<div><?= $esc($actor['posit'] ?? ''); ?></div>
											<?php elseif ($c_work === '3'): ?>
												<div>(<?= $esc($actor['name'] ?? ''); ?>)</div>
												<div><?= $esc(($actor['posit'] ?? '') . ($actor['school'] ?? '')); ?></div>
											<?php endif; ?>
										<?php elseif ($c_status === 'ส่งคืน'): ?>
											<?php if (!empty($cmt['detail'])): ?>
												<div class="tkk6-label"><?= $esc(thainumDigit((string)$cmt['detail'])); ?></div>
											<?php endif; ?>
											<div class="tkk6-label" style="color: #cc0000;"><?= $esc($c_status); ?></div>
											<?php if (!empty($actor['laysen']) && is_file('laysen/' . $actor['laysen'])): ?>
												<div><img src="laysen/<?= $esc($actor['laysen']); ?>" alt="" class="tkk6-sign-img"></div>
											<?php endif; ?>
										<?php elseif ($c_status === 'อนุญาต' || $c_status === 'ไม่อนุญาต'): ?>
											<div style="text-align: left;"><span class="tkk6-label">คำสั่ง</span></div>
											<?php if (!empty($cmt['detail'])): ?>
												<div class="tkk6-label"><?= $esc(thainumDigit((string)$cmt['detail'])); ?></div>
											<?php endif; ?>
											<?php if ($c_status === 'อนุญาต'): ?>
												<div style="text-align: left; margin-bottom: 1mm;">
													<span class="tkk6-label"><img src="images/tick.png" alt="" style="vertical-align: middle;"> <?= $esc($c_status); ?></span>
												</div>
											<?php else: ?>
												<div style="text-align: left; margin-bottom: 1mm;">
													<span class="tkk6-label" style="color: #cc0000;">✗ <?= $esc($c_status); ?></span>
												</div>
											<?php endif; ?>
											<?php if (!empty($actor['laysen']) && is_file('laysen/' . $actor['laysen'])): ?>
												<div><img src="laysen/<?= $esc($actor['laysen']); ?>" alt="" class="tkk6-sign-img"></div>
											<?php endif; ?>
											<div>(<?= $esc($actor['name'] ?? ''); ?>)</div>
											<?php
											if ($c_work === '1') {
												echo '<div>' . $fmt_pos(WEB_D_DIRECTOR . ' ' . WEB_P_DIRECTOR . WEB_TITLE) . '</div>';
											} elseif ($c_work === '2' && $a_wg === '2') {
												echo '<div>' . $fmt_pos(WEB_D_DIRECTOR . ' ' . WEB_R_DIRECTOR . WEB_TITLE) . '</div>';
											} elseif ($c_work === '2' && $a_wg === '4') {
												echo '<div>' . $fmt_pos(($actor['posit'] ?? '') . ' ' . WEB_R_DIRECTOR . WEB_TITLE) . '</div>';
											} elseif ($c_work === '2' && $a_wg === '12') {
												echo '<div>' . $fmt_pos(($actor['posit'] ?? '') . ($actor['school'] ?? '') . ' ' . WEB_R_DIRECTOR . WEB_TITLE) . '</div>';
											} elseif ($c_work === '2') {
												echo '<div>' . $fmt_pos(($actor['posit'] ?? '') . ' ' . WEB_R_DIRECTOR . WEB_TITLE) . '</div>';
											} elseif ($c_work === '3') {
												echo '<div>' . $fmt_pos(($actor['posit'] ?? '') . WEB_TITLE) . '</div>';
											}
											?>
										<?php endif; ?>
									</div>
								<?php endforeach; ?>
							<?php endif; ?>
						</td>
					</tr>
				</table>
			</td>
		</tr>
	</tbody>
</table>
