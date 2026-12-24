<?php
/**
 * Shared leave review document layout for tkk6 approval pages:
 * readod.php, readodrest.php, readtwo.php, readtworest.php, readtree.php
 *
 * Expects:
 * - $review_mode        ('general'|'rest')
 * - $review_doc_id      (int)
 * - $review_tkk6        (array)
 * - $review_applicant   (array|false)
 * - $review_yearla      (string)
 * - $review_category    (array|false)   // for 'rest'
 * - $review_stats       (array)         // poi,poi1,kit,kit1,klod,klod1 OR rest,rest1
 * - $review_last_leave  (array|false)   // for 'general'
 * - $review_checker     (array|false)
 * - $review_delegate    (array|false)   // for 'rest'
 * - $review_comments    (array)
 * - $review_attach_url  (string)
 * - $review_action_html (string)
 */
$__tkk6_font_cfg = function_exists('mo_fonts_load_config') ? mo_fonts_load_config() : array();
$__tkk6_memo_font = trim((string)($__tkk6_font_cfg['default_font'] ?? ''));
$__tkk6_memo_font = str_replace(array("'", '"', ';', '<', '>'), '', $__tkk6_memo_font);
$__tkk6_font_stack = ($__tkk6_memo_font !== '' ? "'{$__tkk6_memo_font}', " : "") . "'TH Sarabun New', 'TH SarabunPSK', 'Sarabun', sans-serif";
$__pm = function_exists('mo_print_margins') ? mo_print_margins() : array('top'=>2.0,'bottom'=>2.0,'left'=>3.0,'right'=>2.0,'top_css'=>'2cm','right_css'=>'2cm','bottom_css'=>'2cm','left_css'=>'3cm','footer_bottom_css'=>'0.5cm','top_right_pb_css'=>'0.4cm');

$review_mode        = ($review_mode ?? 'general') === 'rest' ? 'rest' : 'general';
$review_doc_id      = intval($review_doc_id ?? 0);
$review_tkk6        = is_array($review_tkk6 ?? null) ? $review_tkk6 : array();
$review_applicant   = is_array($review_applicant ?? null) ? $review_applicant : false;
$review_yearla      = trim((string)($review_yearla ?? ''));
$review_category    = is_array($review_category ?? null) ? $review_category : false;
$review_stats       = is_array($review_stats ?? null) ? $review_stats : array();
$review_last_leave  = is_array($review_last_leave ?? null) ? $review_last_leave : false;
$review_checker     = is_array($review_checker ?? null) ? $review_checker : false;
$review_delegate    = is_array($review_delegate ?? null) ? $review_delegate : false;
$review_comments    = is_array($review_comments ?? null) ? $review_comments : array();
$review_attach_url  = trim((string)($review_attach_url ?? ''));
$review_action_html = (string)($review_action_html ?? '');

$esc = function ($v) {
	return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
};
$fmt_thai_date = function ($val) {
	$s = trim((string)$val);
	if ($s === '' || $s === '0000-00-00') return '-';
	$ts = strtotime($s);
	if ($ts === false) return '-';
	$raw = html_entity_decode((string)thai_date_fullmonth($ts), ENT_QUOTES, 'UTF-8');
	$raw = str_replace(array('&nbsp;', "\xC2\xA0"), ' ', $raw);
	$raw = trim(preg_replace('/\s+/u', ' ', $raw));
	return thainumDigit($raw);
};
$fmt_num = function ($n) {
	$v = round((float)$n, 1);
	$str = ($v == floor($v)) ? (string)intval($v) : (string)$v;
	return thainumDigit($str);
};

$la_raw  = trim((string)($review_tkk6['la'] ?? ''));
$la_word = preg_replace('/^ลา/u', '', $la_raw);
if ($la_raw === '') {
	$doc_heading = ($review_mode === 'rest') ? 'แบบใบลาพักผ่อน' : 'แบบใบลาป่วย ลาคลอดบุตร ลากิจส่วนตัว';
} elseif (preg_match('/^ลา/u', $la_raw)) {
	$doc_heading = 'แบบใบ' . $la_raw;
} else {
	$doc_heading = 'แบบใบลา' . $la_raw;
}

$applicant_uid  = intval($review_tkk6['cat'] ?? 0);
$checker_raw    = trim((string)($review_tkk6['laysen2'] ?? ''));
$is_sys_checker = (strtoupper($checker_raw) === 'SYSTEM');
$checker_uid    = $is_sys_checker ? 0 : intval($checker_raw);
$delegate_uid   = intval($review_tkk6['reason'] ?? 0);

$snap_applicant = function_exists('mo_doc_actor_info')
	? mo_doc_actor_info('web_tkk6', $review_doc_id, 'applicant', $review_applicant)
	: array('name' => (string)($review_tkk6['name'] ?? ''), 'posit' => (string)($review_applicant['posit'] ?? ''), 'school' => (string)($review_applicant['school'] ?? ''), 'work' => (string)($review_applicant['work'] ?? ''), 'level' => (string)($review_applicant['level'] ?? ''), 'laysen' => ($applicant_uid > 0 && is_file('laysen/' . $applicant_uid . '.jpg') ? ($applicant_uid . '.jpg') : ''));
$snap_checker = ($checker_uid > 0 || $review_checker)
	? (function_exists('mo_doc_actor_info')
		? mo_doc_actor_info('web_tkk6', $review_doc_id, 'checker', $review_checker)
		: array('name' => (string)($review_checker['category_name'] ?? ''), 'posit' => (string)($review_checker['posit'] ?? ''), 'laysen' => ($checker_uid > 0 && is_file('laysen/' . $checker_uid . '.jpg') ? ($checker_uid . '.jpg') : '')))
	: null;
$snap_delegate = ($review_mode === 'rest' && ($delegate_uid > 0 || $review_delegate))
	? (function_exists('mo_doc_actor_info')
		? mo_doc_actor_info('web_tkk6', $review_doc_id, 'delegate', $review_delegate)
		: array('name' => (string)($review_delegate['category_name'] ?? ''), 'posit' => (string)($review_delegate['posit'] ?? ''), 'school' => (string)($review_delegate['school'] ?? ''), 'work' => (string)($review_delegate['work'] ?? ''), 'level' => (string)($review_delegate['level'] ?? ''), 'laysen' => ($delegate_uid > 0 && is_file('laysen/' . $delegate_uid . '.jpg') ? ($delegate_uid . '.jpg') : '')))
	: null;
?>
<link href="style_web.css" rel="stylesheet" type="text/css" />
<style type="text/css">
.tkk6-review-wrap {
	width: 100%;
	max-width: 960px;
	margin: 0 auto 24px;
	text-align: left !important;
}
.tkk6-toolbar {
	margin: 12px 0 10px;
	display: flex;
	flex-wrap: wrap;
	justify-content: space-between;
	align-items: center;
	gap: 8px;
}
.tkk6-print-shell {
	width: 100%;
	background: #ffffff;
	border: 1px solid #e2e8f0;
	border-radius: 6px;
	box-shadow: 0 2px 12px rgba(0, 0, 0, 0.06);
	padding: 1.2cm 1.4cm;
	box-sizing: border-box;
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
}
.tkk6-cols-table > tbody > tr > td {
	vertical-align: top;
	padding-top: 4mm;
	text-align: left;
	font-size: 16pt !important;
	line-height: 1.3 !important;
	color: #000000;
}
.tkk6-comment-item {
	padding-bottom: 2.5mm;
	margin-bottom: 2.5mm;
	border-bottom: 1px dotted #999999;
}
.tkk6-comment-item:last-child {
	border-bottom: none;
	margin-bottom: 0;
}
.tkk6-action-card,
.tkk6-action-card * {
	font-family: inherit !important;
}
.tkk6-action-card {
	background: #f8fafc;
	border: 1px solid #cbd5e1;
	border-radius: 10px;
	padding: 14px 16px;
	margin-top: 12px;
	font-size: 16pt !important;
	line-height: 1.35 !important;
	color: #1e293b;
	text-align: left;
}
.tkk6-action-card .tkk6-action-title {
	font-weight: 700;
	font-size: 16pt !important;
	color: #0f172a;
	padding-bottom: 8px;
	margin-bottom: 10px;
	border-bottom: 1px solid #e2e8f0;
}
.tkk6-action-card .tkk6-pick-group {
	display: flex;
	flex-wrap: wrap;
	gap: 8px 16px;
	margin-bottom: 10px;
}
.tkk6-action-card .tkk6-pick-item {
	display: inline-flex;
	align-items: center;
	gap: 6px;
	font-size: 16pt !important;
	font-weight: 600;
	cursor: pointer;
	margin: 0;
}
.tkk6-action-card .tkk6-pick-item input[type="checkbox"],
.tkk6-action-card .tkk6-pick-item input[type="radio"] {
	width: 18px;
	height: 18px;
}
.tkk6-action-card label,
.tkk6-action-card select,
.tkk6-action-card textarea,
.tkk6-action-card button,
.tkk6-action-card .btn {
	font-size: 16pt !important;
	line-height: 1.35 !important;
}
.tkk6-action-card .tkk6-recipient-box {
	background: #ffffff;
	border: 1px solid #cbd5e1;
	border-radius: 8px;
	padding: 8px 10px;
	margin-bottom: 10px;
	max-height: 220px;
	overflow-y: auto;
}
.tkk6-action-card .tkk6-recipient-row {
	display: flex;
	align-items: center;
	gap: 8px;
	padding: 4px 2px;
	border-bottom: 1px dashed #e2e8f0;
	font-size: 15pt !important;
}
.tkk6-action-card .tkk6-recipient-row:last-child {
	border-bottom: none;
}
@media (max-width: 767.98px) {
	.tkk6-print-shell { padding: 16px 14px; }
	.tkk6-cols-table,
	.tkk6-cols-table > tbody,
	.tkk6-cols-table > tbody > tr,
	.tkk6-cols-table > tbody > tr > td {
		display: block;
		width: 100% !important;
		padding-left: 0 !important;
		padding-right: 0 !important;
	}
}
@media print {
	@page {
		size: A4;
		margin: <?=$__pm['top_css'];?> 0 0 0;
		@top-left { content: none; }
		@top-center { content: none; }
		@top-right {
			content: counter(page, thai) "/" counter(pages, thai);
			font-family: 'Sarabun', Tahoma, sans-serif;
			font-size: 10pt;
			color: #000000;
			vertical-align: bottom;
			padding-right: <?=$__pm['right_css'];?>;
			padding-bottom: <?=$__pm['top_right_pb_css'];?>;
		}
		@bottom-left { content: none; }
		@bottom-center { content: none; }
		@bottom-right { content: none; }
	}
	html, body {
		background: #ffffff !important;
		margin: 0 !important;
		padding: 0 !important;
	}
	.noprint, .mo-footer, .mo-header, .mo-topbar, .mo-sidebar, .navbar, .sidebar, aside, nav, header, footer, .tkk6-action-card {
		display: none !important;
	}
	.tkk6-review-wrap {
		max-width: none !important;
		width: 100% !important;
		margin: 0 !important;
		padding: 0 !important;
	}
	.tkk6-print-shell {
		border: none !important;
		box-shadow: none !important;
		border-radius: 0 !important;
		margin: 0 !important;
		padding: 0 <?=$__pm['right_css'];?> <?=$__pm['bottom_css'];?> <?=$__pm['left_css'];?> !important;
	}
}
</style>

<div class="tkk6-review-wrap">
	<div class="tkk6-toolbar noprint">
		<div class="small text-muted">
			เลขที่ใบลา #<?= $review_doc_id; ?>
			<?= $review_yearla !== '' ? (' · ปีงบประมาณ ' . $esc($review_yearla)) : ''; ?>
		</div>
		<div class="d-flex gap-2">
			<button type="button" class="btn btn-primary btn-sm px-3 d-inline-flex align-items-center gap-1" onclick="window.print();">
				<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
					<path d="M2.5 8a.5.5 0 1 0 0-1 .5.5 0 0 0 0 1"/>
					<path d="M5 1a2 2 0 0 0-2 2v2H2a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h1v1a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2v-1h1a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-1V3a2 2 0 0 0-2-2zM4 3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2H4zm1 5a2 2 0 0 0-2 2v1H2a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-1v-1a2 2 0 0 0-2-2zm7 2v3a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1"/>
				</svg>
				<span>พิมพ์เอกสาร</span>
			</button>
		</div>
	</div>

	<div class="tkk6-print-shell">
		<div class="tkk6-doc-title"><?= $esc($doc_heading); ?></div>

		<div class="tkk6-body-text" style="text-align: right; margin-bottom: 1mm;">
			<span class="tkk6-label">ที่</span>&nbsp;&nbsp;<?= $esc(thainumDigit((string)($review_tkk6['address'] ?? '-'))); ?>
		</div>
		<div class="tkk6-body-text" style="display: flex; width: 100%; margin-bottom: 2mm;">
			<div style="width: 50%;"></div>
			<div style="width: 50%; text-align: left;">
				<span class="tkk6-label">วันที่</span>&nbsp;&nbsp;<?= $esc($fmt_thai_date($review_tkk6['date'] ?? '')); ?>
			</div>
		</div>
		<div class="tkk6-body-text" style="text-align: left; margin-bottom: 1mm;">
			<span class="tkk6-label">เรื่อง</span>&nbsp;&nbsp;<?= $esc(thainumDigit((string)($review_tkk6['topic'] ?? '-'))); ?>
		</div>
		<div class="tkk6-body-text" style="text-align: left; margin-bottom: 2mm;">
			<span class="tkk6-label">เรียน</span>&nbsp;&nbsp;ผู้อำนวยการ<?= $esc(WEB_TITLE); ?>
		</div>

		<div class="tkk6-body-text">
			<?php if ($review_mode === 'rest'): ?>
				<?php
				$cum_days   = (float)($review_category['cumulative'] ?? 0);
				$claim_days = (float)($review_category['claim'] ?? 0);
				$total_days = $cum_days + $claim_days;
				?>
				<p class="tkk6-indent">
					<span class="tkk6-label">ข้าพเจ้า</span>&nbsp;<?= $esc($review_tkk6['name'] ?? '-'); ?>
					&nbsp;<span class="tkk6-label">ตำแหน่ง</span>&nbsp;<?= $esc(trim((string)($review_tkk6['position'] ?? '') . ' ' . (string)($review_tkk6['kom'] ?? ''))); ?>
					&nbsp;สังกัด&nbsp;<?= $esc(WEB_TITLE); ?>
					&nbsp;มีวันลาพักผ่อนสะสม&nbsp;<?= $esc($fmt_num($cum_days)); ?>&nbsp;วันทำการ
					&nbsp;มีสิทธิลาพักผ่อนประจำปีนี้&nbsp;<?= $esc($fmt_num($claim_days)); ?>&nbsp;วันทำการ
					&nbsp;รวมเป็น&nbsp;<?= $esc($fmt_num($total_days)); ?>&nbsp;วันทำการ
					&nbsp;ขอลา<?= $esc($la_word !== '' ? $la_word : 'พักผ่อน'); ?>
					&nbsp;ตั้งแต่วันที่&nbsp;<?= $esc($fmt_thai_date($review_tkk6['date1'] ?? '')); ?>
					&nbsp;ถึงวันที่&nbsp;<?= $esc($fmt_thai_date($review_tkk6['date2'] ?? '')); ?>
					&nbsp;มีกำหนด&nbsp;<?= $esc($fmt_num($review_tkk6['numpoi'] ?? 0)); ?>&nbsp;วัน
					&nbsp;ในระหว่างลาติดต่อข้าพเจ้าได้ที่&nbsp;<?= $esc(thainumDigit((string)($review_tkk6['satanti'] ?? '-'))); ?>
					&nbsp;โทรศัพท์&nbsp;<?= $esc(thainumDigit((string)($review_tkk6['tel'] ?? '-'))); ?>
				</p>
			<?php else: ?>
				<p class="tkk6-indent">
					<span class="tkk6-label">ข้าพเจ้า</span>&nbsp;<?= $esc($review_tkk6['name'] ?? '-'); ?>
					&nbsp;<span class="tkk6-label">ตำแหน่ง</span>&nbsp;<?= $esc(trim((string)($review_tkk6['position'] ?? '') . ' ' . (string)($review_tkk6['kom'] ?? ''))); ?>
					&nbsp;สังกัด&nbsp;<?= $esc(WEB_TITLE); ?>
					&nbsp;ขอลา<?= $esc($la_word !== '' ? $la_word : '-'); ?>
					&nbsp;เนื่องจาก&nbsp;<?= $esc($review_tkk6['reason'] ?? '-'); ?>
					&nbsp;ตั้งแต่วันที่&nbsp;<?= $esc($fmt_thai_date($review_tkk6['date1'] ?? '')); ?>
					&nbsp;ถึงวันที่&nbsp;<?= $esc($fmt_thai_date($review_tkk6['date2'] ?? '')); ?>
					&nbsp;มีกำหนด&nbsp;<?= $esc($fmt_num($review_tkk6['numpoi'] ?? 0)); ?>&nbsp;วัน
				</p>
				<p class="tkk6-indent">
					ข้าพเจ้าได้ลา<?= $esc($la_word !== '' ? $la_word : '-'); ?>
					<?php if ($review_last_leave && !empty($review_last_leave['numpoi'])): ?>
						&nbsp;ครั้งสุดท้ายตั้งแต่วันที่&nbsp;<?= $esc($fmt_thai_date($review_last_leave['date1'] ?? '')); ?>
						&nbsp;ถึงวันที่&nbsp;<?= $esc($fmt_thai_date($review_last_leave['date2'] ?? '')); ?>
						&nbsp;มีกำหนด&nbsp;<?= $esc($fmt_num($review_last_leave['numpoi'])); ?>&nbsp;วัน
					<?php else: ?>
						&nbsp;ครั้งสุดท้ายตั้งแต่วันที่&nbsp;-&nbsp;เดือน&nbsp;-&nbsp;พ.ศ.&nbsp;-
						&nbsp;ถึงวันที่&nbsp;-&nbsp;เดือน&nbsp;-&nbsp;พ.ศ.&nbsp;-
						&nbsp;จำนวน&nbsp;-&nbsp;วัน
					<?php endif; ?>
				</p>
				<p class="tkk6-indent">
					ในระหว่างลาติดต่อข้าพเจ้าได้ที่&nbsp;<?= $esc(thainumDigit((string)($review_tkk6['satanti'] ?? '-'))); ?>
					&nbsp;โทรศัพท์&nbsp;<?= $esc(thainumDigit((string)($review_tkk6['tel'] ?? '-'))); ?>
				</p>
			<?php endif; ?>
		</div>

		<!-- ลงชื่อผู้ขอลา -->
		<div class="tkk6-body-text" style="padding-top: 3mm; padding-bottom: 4mm;">
			<div style="display: flex; width: 100%;">
				<div style="width: 45%;"></div>
				<div style="width: 55%; text-align: center;">
					<div class="tkk6-label" style="margin-bottom: 2mm;">ขอแสดงความนับถือ</div>
					<?php if (!empty($snap_applicant['laysen']) && is_file('laysen/' . $snap_applicant['laysen'])): ?>
						<div><img src="laysen/<?= $esc($snap_applicant['laysen']); ?>" alt="" class="tkk6-sign-img"></div>
					<?php endif; ?>
					<div>(<?= $esc(($snap_applicant['name'] ?? '') !== '' ? $snap_applicant['name'] : ($review_tkk6['name'] ?? '-')); ?>)</div>
					<?php if (!empty($snap_applicant['posit'])): ?>
						<div>
							<?= $esc($snap_applicant['posit']); ?>
							<?php
							if ($review_mode === 'rest') {
								if (($snap_applicant['work'] ?? '') == '2' || ($snap_applicant['work'] ?? '') == '3' || ($snap_applicant['level'] ?? '') == '3' || intval($snap_applicant['status'] ?? 0) === 4) {
									echo ' ' . $esc($snap_applicant['school'] ?? '');
								}
							} else {
								if (($snap_applicant['level'] ?? '') == '3' || ($snap_applicant['level'] ?? '') == '6' || ($snap_applicant['work'] ?? '') == '3') {
									echo ' ' . $esc($snap_applicant['school'] ?? '');
								}
							}
							?>
						</div>
					<?php endif; ?>
				</div>
			</div>

			<?php if (!empty($review_tkk6['full_text']) && $review_attach_url !== ''): ?>
				<div class="noprint" style="margin-top: 3mm; text-align: left;">
					<span class="tkk6-label" style="color: #990000;">เอกสารแนบ</span>
					[<a href="<?= $esc($review_attach_url); ?>" target="_blank" rel="noopener"><b>ไฟล์ที่ 1</b></a>]
				</div>
			<?php endif; ?>
		</div>

		<!-- ส่วนล่าง 2 คอลัมน์ -->
		<table class="tkk6-cols-table tkk6-body-text" cellspacing="0" cellpadding="0" border="0">
			<tr>
				<!-- คอลัมน์ซ้าย: สถิติการลา + ผู้ตรวจสอบ + (มอบหมายงาน) -->
				<td style="width: 46%; padding-right: 4mm;">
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
							<?php
							$__tr_used = array('rest' => 0.0, 'sick' => 0.0, 'personal' => 0.0);
							if (is_array($review_category) && (isset($review_category['prev_used_rest']) || isset($review_category['prev_used_sick']) || isset($review_category['prev_used_personal']))) {
								$__tr_used['rest']     = max(0.0, round((float)($review_category['prev_used_rest'] ?? 0), 1));
								$__tr_used['sick']     = max(0.0, round((float)($review_category['prev_used_sick'] ?? 0), 1));
								$__tr_used['personal'] = max(0.0, round((float)($review_category['prev_used_personal'] ?? 0), 1));
							} elseif ($applicant_uid > 0 && !empty($review_yearla) && is_file(dirname(dirname(__DIR__)) . '/includes/leave_policy.in.php')) {
								require_once dirname(dirname(__DIR__)) . '/includes/leave_policy.in.php';
								if (isset($db) && is_object($db) && method_exists($db, 'connectdb')) {
									$__was_closed = empty($db->connect_db);
									if ($__was_closed) {
										@$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
									}
									$__tr_used = mo_leave_policy_get_prior_transfer_used($db, $applicant_uid, $review_yearla);
									if ($__was_closed) {
										@$db->closedb();
									}
								}
							}
							?>
							<?php if ($review_mode === 'rest'):
								$r0 = round((float)($review_stats['rest'] ?? 0) + $__tr_used['rest'], 1);
								$r1 = (float)($review_stats['rest1'] ?? 0);
							?>
								<tr>
									<td style="text-align: left;">ลาพักผ่อน</td>
									<td style="text-align: center;"><?= $esc($fmt_num($r0)); ?></td>
									<td style="text-align: center;"><?= $esc($fmt_num($r1)); ?></td>
									<td style="text-align: center;"><?= $esc($fmt_num($r0 + $r1)); ?></td>
								</tr>
							<?php else:
								$p0 = round((float)($review_stats['poi'] ?? 0) + $__tr_used['sick'], 1);   $p1 = (float)($review_stats['poi1'] ?? 0);
								$k0 = round((float)($review_stats['kit'] ?? 0) + $__tr_used['personal'], 1);   $k1 = (float)($review_stats['kit1'] ?? 0);
								$m0 = (float)($review_stats['klod'] ?? 0);  $m1 = (float)($review_stats['klod1'] ?? 0);
							?>
								<tr>
									<td style="text-align: left;">ลาป่วย</td>
									<td style="text-align: center;"><?= $esc($fmt_num($p0)); ?></td>
									<td style="text-align: center;"><?= $esc($fmt_num($p1)); ?></td>
									<td style="text-align: center;"><?= $esc($fmt_num($p0 + $p1)); ?></td>
								</tr>
								<tr>
									<td style="text-align: left;">ลากิจส่วนตัว</td>
									<td style="text-align: center;"><?= $esc($fmt_num($k0)); ?></td>
									<td style="text-align: center;"><?= $esc($fmt_num($k1)); ?></td>
									<td style="text-align: center;"><?= $esc($fmt_num($k0 + $k1)); ?></td>
								</tr>
								<tr>
									<td style="text-align: left;">ลาคลอดบุตร</td>
									<td style="text-align: center;"><?= $esc($fmt_num($m0)); ?></td>
									<td style="text-align: center;"><?= $esc($fmt_num($m1)); ?></td>
									<td style="text-align: center;"><?= $esc($fmt_num($m0 + $m1)); ?></td>
								</tr>
							<?php endif; ?>
						</tbody>
					</table>

					<?php if ($is_sys_checker): ?>
						<div style="text-align: center; margin: 4mm 0;">
							<div>ลงชื่อ ...... <strong>ตรวจสอบโดยระบบ</strong> ...... ผู้ตรวจสอบ</div>
							<div>(ตรวจสอบโดยระบบ)</div>
						</div>
					<?php elseif ($snap_checker): ?>
						<div style="text-align: center; margin: 4mm 0;">
							<?php if (!empty($snap_checker['laysen']) && is_file('laysen/' . $snap_checker['laysen'])): ?>
								<div><img src="laysen/<?= $esc($snap_checker['laysen']); ?>" alt="" class="tkk6-sign-img"></div>
							<?php endif; ?>
							<div>ลงชื่อ ................................. ผู้ตรวจสอบ</div>
							<?php if (!empty($snap_checker['name'])): ?>
								<div>(<?= $esc($snap_checker['name']); ?>)</div>
								<?php if (!empty($snap_checker['posit'])): ?>
									<div><?= $esc($snap_checker['posit']); ?></div>
								<?php endif; ?>
							<?php endif; ?>
						</div>
					<?php endif; ?>

					<?php if ($review_mode === 'rest' && $snap_delegate && intval($snap_delegate['work'] ?? 0) > 2): ?>
						<div style="margin-top: 4mm;">
							<div style="text-align: left;">
								<u>หมายเหตุ</u> ในการลาพักผ่อนครั้งนี้ข้าพเจ้าได้มอบหมายงานในหน้าที่ให้
								<?= $esc($snap_delegate['name'] ?? ''); ?>
								ปฏิบัติหน้าที่แทน
							</div>
							<div style="text-align: center; margin-top: 3mm;">
								<div>
									ลงชื่อ
									<?php if (!empty($snap_applicant['laysen']) && is_file('laysen/' . $snap_applicant['laysen'])): ?>
										<img src="laysen/<?= $esc($snap_applicant['laysen']); ?>" alt="" class="tkk6-sign-img" style="vertical-align: middle;">
									<?php else: ?>
										........................
									<?php endif; ?>
									ผู้มอบ
								</div>
								<div>(<?= $esc(($snap_applicant['name'] ?? '') !== '' ? $snap_applicant['name'] : ($review_tkk6['name'] ?? '')); ?>)</div>
								<div>
									<?= $esc(($snap_applicant['posit'] ?? '') !== '' ? $snap_applicant['posit'] : ($review_tkk6['position'] ?? '')); ?>
									<?php if (($snap_delegate['level'] ?? '') == '5' || ($snap_delegate['level'] ?? '') == '6'): ?>
										&nbsp;<?= $esc($snap_delegate['school'] ?? ''); ?>
									<?php endif; ?>
								</div>
							</div>
							<div style="text-align: center; margin-top: 3mm;">
								<div>
									ลงชื่อ
									<?php if (!empty($snap_delegate['laysen']) && is_file('laysen/' . $snap_delegate['laysen'])): ?>
										<img src="laysen/<?= $esc($snap_delegate['laysen']); ?>" alt="" class="tkk6-sign-img" style="vertical-align: middle;">
									<?php else: ?>
										........................
									<?php endif; ?>
									ผู้รับมอบ
								</div>
								<div>(<?= $esc($snap_delegate['name'] ?? ''); ?>)</div>
								<div>
									<?= $esc($snap_delegate['posit'] ?? ''); ?>
									<?php if (($snap_delegate['level'] ?? '') == '5' || ($snap_delegate['level'] ?? '') == '6'): ?>
										&nbsp;<?= $esc($snap_delegate['school'] ?? ''); ?>
									<?php endif; ?>
								</div>
							</div>
						</div>
					<?php endif; ?>
				</td>

				<!-- คอลัมน์ขวา: ประวัติความเห็น + ฟอร์มสั่งการ -->
				<td style="width: 54%; padding-left: 4mm;">
					<div class="tkk6-label" style="text-align: left; margin-bottom: 2mm;"><u>ความเห็นผู้บังคับบัญชา</u></div>
					<?php if (!empty($review_comments)): ?>
						<?php foreach ($review_comments as $cmt):
							$actor = is_array($cmt['_actor'] ?? null) ? $cmt['_actor'] : array();
							$cmt_laysen_file = trim((string)($actor['laysen'] ?? ''));
							if ($cmt_laysen_file === '' && !empty($cmt['laysen1'])) {
								$cmt_laysen_file = intval($cmt['laysen1']) . '.jpg';
							}
						?>
							<div class="tkk6-comment-item" style="text-align: center;">
								<?php if (!empty($cmt['detail'])): ?>
									<div class="tkk6-label"><?= $esc(thainumDigit((string)$cmt['detail'])); ?></div>
								<?php endif; ?>
								<?php if (!empty($cmt['comment1'])): ?>
									<div><?= $esc($cmt['comment1']); ?></div>
								<?php endif; ?>
								<?php if ($cmt_laysen_file !== '' && is_file('laysen/' . $cmt_laysen_file)): ?>
									<div style="margin: 2px 0;"><img src="laysen/<?= $esc($cmt_laysen_file); ?>" alt="" class="tkk6-sign-img"></div>
								<?php endif; ?>
								<?php if (!empty($actor['name'])): ?>
									<div class="tkk6-label">(<?= $esc($actor['name']); ?>)</div>
								<?php endif; ?>
								<?php if (!empty($actor['posit'])): ?>
									<div><?= $esc($actor['posit']); ?></div>
								<?php endif; ?>
								<?php if (!empty($cmt['post_date'])):
									$cmt_dt_raw = html_entity_decode((string)ThaiTimeConvert($cmt['post_date'], '1', ''), ENT_QUOTES, 'UTF-8');
									$cmt_dt_raw = trim(preg_replace('/\s+/u', ' ', str_replace(array('&nbsp;', "\xC2\xA0"), ' ', $cmt_dt_raw)));
								?>
									<div><?= $esc(thainumDigit($cmt_dt_raw)); ?></div>
								<?php endif; ?>
							</div>
						<?php endforeach; ?>
					<?php else: ?>
						<div style="color: #666666; margin-bottom: 2mm;">ยังไม่มีความเห็นผู้บังคับบัญชา</div>
					<?php endif; ?>

					<?php if ($review_action_html !== ''): ?>
						<div class="noprint">
							<?= $review_action_html; ?>
						</div>
					<?php endif; ?>
				</td>
			</tr>
		</table>
	</div>
</div>
