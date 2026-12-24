<?php
mo_require_any_login();
$doc_id = intval($_GET['id'] ?? 0);

$__tkk6_font_cfg = function_exists('mo_fonts_load_config') ? mo_fonts_load_config() : array();
$__tkk6_memo_font = trim((string)($__tkk6_font_cfg['default_font'] ?? ''));
$__tkk6_memo_font = str_replace(array("'", '"', ';', '<', '>'), '', $__tkk6_memo_font);
$__tkk6_font_stack = ($__tkk6_memo_font !== '' ? "'{$__tkk6_memo_font}', " : "") . "'TH Sarabun New', 'TH SarabunPSK', 'Sarabun', sans-serif";
$__pm = function_exists('mo_print_margins') ? mo_print_margins() : array('top'=>2.0,'bottom'=>2.0,'left'=>3.0,'right'=>2.0,'top_css'=>'2cm','right_css'=>'2cm','bottom_css'=>'2cm','left_css'=>'3cm','footer_bottom_css'=>'0.5cm','top_right_pb_css'=>'0.4cm');

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);

// ดึงข้อมูลใบลา
$arr_tkk6 = false;
if ($doc_id > 0) {
	$res_tkk6 = $db->select_query("SELECT * FROM " . TB_TKK6 . " WHERE id='{$doc_id}' LIMIT 1");
	$arr_tkk6 = $res_tkk6 ? $db->fetch($res_tkk6) : false;
}

if (!$arr_tkk6 || empty($arr_tkk6['id'])) {
	$db->closedb();
	echo '<div class="container py-5" style="max-width:640px;"><div class="alert alert-warning text-center shadow-sm">ไม่พบข้อมูลใบลาที่ระบุ</div></div>';
	return;
}

// ดึงข้อมูลผู้ขอลา
$cat_uid = intval($arr_tkk6['cat'] ?? 0);
$arr_applicant = false;
if ($cat_uid > 0) {
	$res_u = $db->select_query("SELECT * FROM " . TB_user . " WHERE id='{$cat_uid}' LIMIT 1");
	$arr_applicant = $res_u ? $db->fetch($res_u) : false;
}

// ปีงบประมาณการลา (ยึดตามใบลาก่อน ถ้าไม่มีจึงดึงจาก TB_YEARLA_CAT)
$yearla = trim((string)($arr_tkk6['yearla'] ?? ''));
if ($yearla === '') {
	$res_yl = $db->select_query("SELECT name FROM " . TB_YEARLA_CAT . " ORDER BY id ASC LIMIT 1");
	$yl_row = $res_yl ? $db->fetch($res_yl) : false;
	$yearla = trim((string)($yl_row['name'] ?? ''));
}

$uid_sql = intval($arr_applicant['id'] ?? $cat_uid);
$yl_esc  = mysql_real_escape_string($yearla);
$la_type = trim((string)($arr_tkk6['la'] ?? ''));
$la_word = preg_replace('/^ลา/u', '', $la_type);
$la_esc  = mysql_real_escape_string($la_type);

// ประวัติการลาประเภทเดียวกันครั้งสุดท้ายก่อนหน้าใบนี้
$last_leave = false;
if ($uid_sql > 0 && $la_esc !== '') {
	$la_alt = mysql_real_escape_string($la_word !== '' ? $la_word : $la_type);
	$la_with_prefix = mysql_real_escape_string('ลา' . $la_word);
	$res_last = $db->select_query(
		"SELECT date1, date2, numpoi FROM " . TB_TKK6 .
		" WHERE cat='{$uid_sql}' AND yearla='{$yl_esc}' AND la IN ('{$la_esc}', '{$la_alt}', '{$la_with_prefix}') AND id<'{$doc_id}' ORDER BY id DESC LIMIT 1"
	);
	$last_leave = $res_last ? $db->fetch($res_last) : false;
}

// สถิติการลาในปีงบประมาณนี้ (รองรับทั้งค่าที่มีและไม่มีคำว่า "ลา" นำหน้าในฐานข้อมูล)
$sum_before = function ($leave_name) use ($db, $uid_sql, $yl_esc, $doc_id) {
	if ($uid_sql <= 0) return 0.0;
	$ln1 = mysql_real_escape_string($leave_name);
	$ln2 = mysql_real_escape_string('ลา' . $leave_name);
	$r = $db->select_query(
		"SELECT COALESCE(SUM(numpoi), 0) AS tt FROM " . TB_TKK6 .
		" WHERE cat='{$uid_sql}' AND yearla='{$yl_esc}' AND la IN ('{$ln1}', '{$ln2}') AND id<'{$doc_id}'"
	);
	$row = $r ? $db->fetch($r) : false;
	return round((float)($row['tt'] ?? 0), 1);
};

$cur_days = round((float)($arr_tkk6['numpoi'] ?? 0), 1);
$__tr_used_gen = array('sick' => 0.0, 'personal' => 0.0);
if (is_file(dirname(dirname(__DIR__)) . '/includes/leave_policy.in.php')) {
	require_once dirname(dirname(__DIR__)) . '/includes/leave_policy.in.php';
	$__tr_used_gen = mo_leave_policy_get_prior_transfer_used($db, $uid_sql, $yearla);
}
$poi   = round($sum_before('ป่วย') + (float)($__tr_used_gen['sick'] ?? 0), 1);
$lapoi = ($la_word === 'ป่วย') ? $cur_days : 0.0;
$kit   = round($sum_before('กิจส่วนตัว') + (float)($__tr_used_gen['personal'] ?? 0), 1);
$lakit = ($la_word === 'กิจส่วนตัว') ? $cur_days : 0.0;
$klod  = $sum_before('คลอดบุตร');
$laklod = ($la_word === 'คลอดบุตร') ? $cur_days : 0.0;

// ข้อมูลผู้ตรวจสอบ (laysen2)
$verifier_raw = trim((string)($arr_tkk6['laysen2'] ?? ''));
$is_sys_verifier = (strtoupper($verifier_raw) === 'SYSTEM');
$verifier_id = $is_sys_verifier ? 0 : intval($verifier_raw);
$arr_verifier = false;
if ($verifier_id > 0) {
	$res_v = $db->select_query("SELECT * FROM " . TB_user . " WHERE id='{$verifier_id}' LIMIT 1");
	$arr_verifier = $res_v ? $db->fetch($res_v) : false;
}

// ความเห็นผู้บังคับบัญชาและคำสั่งอนุญาต
$comments = array();
if (!empty($arr_tkk6['enable_comment'])) {
	$res_c = $db->select_query("SELECT * FROM " . TB_TKK6_COMMENT . " WHERE tkk6_id='{$doc_id}' ORDER BY id ASC");
	while ($res_c && ($c_row = $db->fetch($res_c))) {
		$c_uid = intval($c_row['laysen1'] ?? 0);
		$c_user = false;
		if ($c_uid > 0) {
			$res_cu = $db->select_query("SELECT * FROM " . TB_user . " WHERE id='{$c_uid}' LIMIT 1");
			$c_user = $res_cu ? $db->fetch($res_cu) : false;
		}
		$c_row['_actor'] = mo_comment_actor_info('web_tkk6_comment', $c_row, $c_user);
		$comments[] = $c_row;
	}
}
$db->closedb();

$fmt_thai_date = function ($val) {
	$s = trim((string)$val);
	if ($s === '' || $s === '0000-00-00') return '-';
	$ts = strtotime($s);
	if ($ts === false) return '-';
	return thainumDigit((string)thai_date_fullmonth($ts));
};
$fmt_num = function ($n) {
	$v = round((float)$n, 1);
	$str = ($v == floor($v)) ? (string)intval($v) : (string)$v;
	return thainumDigit($str);
};
$fmt_pos = function ($text) {
	return preg_replace('/&lt;br\s*\/?&gt;/i', '<br>', mo_e((string)$text));
};

if ($la_type === '') {
	$leave_title = 'แบบใบลาป่วย ลาคลอดบุตร ลากิจส่วนตัว';
} elseif (preg_match('/^ลา/u', $la_type)) {
	$leave_title = 'แบบใบ' . $la_type;
} else {
	$leave_title = 'แบบใบลา' . $la_type;
}
?>
<link href="style_web.css" rel="stylesheet" type="text/css" />
<style type="text/css">
.tkk1-print-footer, .tkk6-print-head, .tkk6-print-foot { display: none; }
.tkk6-toolbar {
	width: 92%;
	max-width: 21cm;
	margin: 12px auto 10px;
	display: flex;
	justify-content: space-between;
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
	text-align: left;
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
	text-align: left;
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
	text-align: left;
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
	<div class="small text-muted">
		เลขที่ใบลา #<?= intval($arr_tkk6['id']); ?>
		<?= $yearla !== '' ? (' · ปีงบประมาณ ' . mo_e($yearla)) : ''; ?>
	</div>
	<div class="d-flex gap-2">
		<button type="button" class="btn btn-primary btn-sm px-3 d-inline-flex align-items-center gap-1" onclick="printPage();">
			<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
				<path d="M2.5 8a.5.5 0 1 0 0-1 .5.5 0 0 0 0 1"/>
				<path d="M5 1a2 2 0 0 0-2 2v2H2a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h1v1a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2v-1h1a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-1V3a2 2 0 0 0-2-2zM4 3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2H4zm1 5a2 2 0 0 0-2 2v1H2a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-1v-1a2 2 0 0 0-2-2zm7 2v3a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1"/>
			</svg>
			<span>พิมพ์เอกสาร</span>
		</button>
		<button type="button" class="btn btn-outline-secondary btn-sm px-3" onclick="window.open('','_self');window.close();">ปิดหน้าต่าง</button>
	</div>
</div>

<div class="tkk1-print-footer">
	<div class="tkk1-print-footer__line">พิมพ์เมื่อ <span id="tkk1-print-time"></span></div>
	<div class="tkk1-print-footer__line"><span id="tkk1-print-url"></span></div>
</div>

<table class="tkk6-print-shell" align="center" bgcolor="#ffffff" cellspacing="0" cellpadding="0" border="0">
	<thead class="tkk6-print-head"><tr><td class="tkk6-print-spacer-top"><div></div></td></tr></thead>
	<tfoot class="tkk6-print-foot"><tr><td class="tkk6-print-spacer-bottom"><div></div></td></tr></tfoot>
	<tbody>
		<tr class="tkk6-first-row tkk6-no-break">
			<td>
				<div class="tkk6-doc-title"><?= mo_e($leave_title); ?></div>
				<div class="tkk6-body-text" style="text-align: right; margin-bottom: 1mm;">
					<span class="tkk6-label">ที่</span>&nbsp;&nbsp;<?= mo_e(thainumDigit((string)($arr_tkk6['address'] ?? '-'))); ?>
				</div>
				<div class="tkk6-body-text" style="display: flex; width: 100%; margin-bottom: 2mm;">
					<div style="width: 50%;"></div>
					<div style="width: 50%; text-align: left;"><span class="tkk6-label">วันที่</span>&nbsp;&nbsp;<?= $fmt_thai_date($arr_tkk6['date'] ?? ''); ?></div>
				</div>
				<div class="tkk6-body-text" style="text-align: left; margin-bottom: 1mm;">
					<span class="tkk6-label">เรื่อง</span>&nbsp;&nbsp;<?= mo_e(thainumDigit((string)($arr_tkk6['topic'] ?? '-'))); ?>
				</div>
				<div class="tkk6-body-text" style="text-align: left; margin-bottom: 2mm;">
					<span class="tkk6-label">เรียน</span>&nbsp;&nbsp;ผู้อำนวยการ<?= mo_e(WEB_TITLE); ?>
				</div>
			</td>
		</tr>

		<tr>
			<td class="tkk6-body-text">
				<p class="tkk6-indent">
					<span class="tkk6-label">ข้าพเจ้า</span>&nbsp;<?= mo_e((string)($arr_tkk6['name'] ?? '-')); ?>
					&nbsp;<span class="tkk6-label">ตำแหน่ง</span>&nbsp;<?= mo_e(trim((string)($arr_tkk6['position'] ?? '') . ' ' . (string)($arr_tkk6['kom'] ?? ''))); ?>
					&nbsp;สังกัด&nbsp;<?= mo_e(WEB_TITLE); ?>
					&nbsp;ขอลา<?= mo_e($la_word !== '' ? $la_word : '-'); ?>
					&nbsp;เนื่องจาก&nbsp;<?= mo_e((string)($arr_tkk6['reason'] ?? '-')); ?>
					&nbsp;ตั้งแต่วันที่&nbsp;<?= $fmt_thai_date($arr_tkk6['date1'] ?? ''); ?>
					&nbsp;ถึงวันที่&nbsp;<?= $fmt_thai_date($arr_tkk6['date2'] ?? ''); ?>
					&nbsp;มีกำหนด&nbsp;<?= $fmt_num($cur_days); ?>&nbsp;วัน
				</p>

				<p class="tkk6-indent">
					ข้าพเจ้าได้ลา<?= mo_e($la_word !== '' ? $la_word : '-'); ?>
					<?php if (!empty($last_leave) && !empty($last_leave['numpoi'])): ?>
						&nbsp;ครั้งสุดท้ายตั้งแต่วันที่&nbsp;<?= $fmt_thai_date($last_leave['date1'] ?? ''); ?>
						&nbsp;ถึงวันที่&nbsp;<?= $fmt_thai_date($last_leave['date2'] ?? ''); ?>
						&nbsp;มีกำหนด&nbsp;<?= $fmt_num($last_leave['numpoi']); ?>&nbsp;วัน
					<?php else: ?>
						&nbsp;ครั้งสุดท้ายตั้งแต่วันที่&nbsp;-&nbsp;เดือน&nbsp;-&nbsp;พ.ศ.&nbsp;-
						&nbsp;ถึงวันที่&nbsp;-&nbsp;เดือน&nbsp;-&nbsp;พ.ศ.&nbsp;-
						&nbsp;จำนวน&nbsp;-&nbsp;วัน
					<?php endif; ?>
				</p>

				<p class="tkk6-indent">
					ในระหว่างลาติดต่อข้าพเจ้าได้ที่&nbsp;<?= mo_e(thainumDigit((string)($arr_tkk6['satanti'] ?? '-'))); ?>
					&nbsp;โทรศัพท์&nbsp;<?= mo_e(thainumDigit((string)($arr_tkk6['tel'] ?? '-'))); ?>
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
							? mo_doc_actor_info('web_tkk6', $doc_id, 'applicant', $arr_applicant)
							: array('name' => ($arr_tkk6['name'] ?? '-'), 'posit' => ($arr_applicant['posit'] ?? ''), 'school' => ($arr_applicant['school'] ?? ''), 'work' => ($arr_applicant['work'] ?? ''), 'level' => ($arr_applicant['level'] ?? ''), 'laysen' => ($cat_uid > 0 && is_file('laysen/' . $cat_uid . '.jpg') ? ($cat_uid . '.jpg') : ''));
						?>
						<?php if (!empty($__app_info['laysen']) && is_file('laysen/' . $__app_info['laysen'])): ?>
							<div><img src="laysen/<?= mo_e((string)$__app_info['laysen']); ?>" alt="" class="tkk6-sign-img"></div>
						<?php endif; ?>
						<div>(<?= mo_e((string)($__app_info['name'] !== '' ? $__app_info['name'] : ($arr_tkk6['name'] ?? '-'))); ?>)</div>
						<?php if (!empty($__app_info['posit'])): ?>
							<div><?= mo_e((string)$__app_info['posit']); ?><?php
								if (((string)($__app_info['level'] ?? '') === '3' || (string)($__app_info['work'] ?? '') === '3') && !empty($__app_info['school'])) {
									echo ' ' . mo_e((string)$__app_info['school']);
								}
							?></div>
						<?php endif; ?>
					</div>
				</div>
				<?php if (!empty($arr_tkk6['full_text'])): ?>
					<div class="noprint" style="margin-top: 3mm; text-align: left;">
						<span class="tkk6-label" style="color: #990000;">เอกสารแนบ</span>
						[<a href="data/tkk6/<?= mo_e((string)$arr_tkk6['full_text']); ?>" target="_blank" rel="noopener"><b>ไฟล์ที่ 1</b></a>]
					</div>
				<?php endif; ?>
			</td>
		</tr>

		<tr class="tkk6-last-row">
			<td class="tkk6-body-text">
				<table class="tkk6-cols-table" cellspacing="0" cellpadding="0" border="0">
					<tr>
						<!-- คอลัมน์ซ้าย: สถิติการลา + ผู้ตรวจสอบ -->
						<td style="width: 48%; padding-right: 4mm;">
							<div class="tkk6-no-break">
								<div class="tkk6-label" style="text-align: left; margin-bottom: 2mm;">สถิติการลาในปีงบประมาณนี้</div>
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
											<td style="text-align: left;">ลาป่วย</td>
											<td style="text-align: center;"><?= $fmt_num($poi); ?></td>
											<td style="text-align: center;"><?= $fmt_num($lapoi); ?></td>
											<td style="text-align: center;"><?= $fmt_num($poi + $lapoi); ?></td>
										</tr>
										<tr>
											<td style="text-align: left;">ลากิจส่วนตัว</td>
											<td style="text-align: center;"><?= $fmt_num($kit); ?></td>
											<td style="text-align: center;"><?= $fmt_num($lakit); ?></td>
											<td style="text-align: center;"><?= $fmt_num($kit + $lakit); ?></td>
										</tr>
										<tr>
											<td style="text-align: left;">ลาคลอดบุตร</td>
											<td style="text-align: center;"><?= $fmt_num($klod); ?></td>
											<td style="text-align: center;"><?= $fmt_num($laklod); ?></td>
											<td style="text-align: center;"><?= $fmt_num($klod + $laklod); ?></td>
										</tr>
									</tbody>
								</table>
							</div>

							<div class="tkk6-no-break" style="text-align: center; margin: 4mm 0;">
								<?php if ($is_sys_verifier): ?>
									<div>ลงชื่อ ...... <strong>ตรวจสอบโดยระบบ</strong> ...... ผู้ตรวจสอบ</div>
									<div>(ตรวจสอบโดยระบบ)</div>
								<?php else: ?>
									<?php
									$__ver_info = ($verifier_id > 0 && function_exists('mo_doc_actor_info'))
										? mo_doc_actor_info('web_tkk6', $doc_id, 'checker', $arr_verifier)
										: array('name' => ($arr_verifier['category_name'] ?? ''), 'posit' => ($arr_verifier['posit'] ?? ''), 'laysen' => ($verifier_id > 0 && is_file('laysen/' . $verifier_id . '.jpg') ? ($verifier_id . '.jpg') : ''));
									?>
									<?php if (!empty($__ver_info['laysen']) && is_file('laysen/' . $__ver_info['laysen'])): ?>
										<div><img src="laysen/<?= mo_e((string)$__ver_info['laysen']); ?>" alt="" class="tkk6-sign-img"></div>
									<?php endif; ?>
									<div>ลงชื่อ ................................. ผู้ตรวจสอบ</div>
									<?php if ($verifier_id > 0 || $arr_verifier): ?>
										<?php if (!empty($__ver_info['name'])): ?><div>(<?= mo_e((string)$__ver_info['name']); ?>)</div><?php endif; ?>
										<?php if (!empty($__ver_info['posit'])): ?>
											<div><?= mo_e((string)$__ver_info['posit']); ?></div>
										<?php endif; ?>
									<?php endif; ?>
								<?php endif; ?>
							</div>
						</td>

						<!-- คอลัมน์ขวา: ความเห็นผู้บังคับบัญชา -->
						<td style="width: 52%; padding-left: 4mm;">
							<div class="tkk6-label" style="text-align: left; margin-bottom: 2mm;">ความเห็นผู้บังคับบัญชา</div>
							<?php if (empty($comments)): ?>
								<div style="text-align: left; color: #666666;">ยังไม่มีความเห็นผู้บังคับบัญชา</div>
							<?php else: ?>
								<?php foreach ($comments as $cmt):
									$c_status = trim((string)($cmt['comment1'] ?? ''));
									$actor    = $cmt['_actor'];
									$c_work   = trim((string)($cmt['work'] ?? ''));
									$a_wg     = trim((string)($actor['working'] ?? ''));
								?>
									<div class="tkk6-comment-item tkk6-no-break" style="text-align: center;">
										<?php if ($c_status === 'อนุญาต' || $c_status === 'ไม่อนุญาต'): ?>
											<div style="text-align: left;"><span class="tkk6-label">คำสั่ง</span></div>
										<?php endif; ?>

										<?php if (!empty($cmt['detail'])): ?>
											<div class="tkk6-label"><?= mo_e(thainumDigit((string)$cmt['detail'])); ?></div>
										<?php endif; ?>

										<?php if ($c_status === 'อนุญาต'): ?>
											<div style="text-align: left; margin-bottom: 1mm;">
												<span class="tkk6-label"><img src="images/tick.png" alt="" style="vertical-align: middle;"> <?= mo_e($c_status); ?></span>
											</div>
										<?php elseif ($c_status === 'ไม่อนุญาต'): ?>
											<div style="text-align: left; margin-bottom: 1mm;">
												<span class="tkk6-label" style="color: #cc0000;">✗ <?= mo_e($c_status); ?></span>
											</div>
										<?php elseif ($c_status === 'ส่งคืน'): ?>
											<div class="tkk6-label" style="color: #cc0000;"><?= mo_e($c_status); ?></div>
										<?php endif; ?>

										<?php if (!empty($actor['laysen']) && is_file('laysen/' . $actor['laysen'])): ?>
											<div><img src="laysen/<?= mo_e($actor['laysen']); ?>" alt="" class="tkk6-sign-img"></div>
										<?php endif; ?>

										<?php if ($c_status !== 'ส่งคืน'): ?>
											<?php if (!empty($actor['name'])): ?>
												<div>(<?= mo_e($actor['name']); ?>)</div>
											<?php endif; ?>
											<?php
											if ($c_status === 'อนุญาต' || $c_status === 'ไม่อนุญาต') {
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
											} else {
												if ($c_work === '3') {
													echo '<div>' . mo_e(($actor['posit'] ?? '') . ($actor['school'] ?? '')) . '</div>';
												} elseif (!empty($actor['posit'])) {
													echo '<div>' . mo_e($actor['posit']) . '</div>';
												}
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
