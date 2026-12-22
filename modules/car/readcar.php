<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
$doc_id = intval($_GET['id'] ?? 0);

$__car_font_cfg = function_exists('mo_fonts_load_config') ? mo_fonts_load_config() : array();
$__car_memo_font = trim((string)($__car_font_cfg['default_font'] ?? ''));
$__car_memo_font = str_replace(array("'", '"', ';', '<', '>'), '', $__car_memo_font);
$__car_font_stack = ($__car_memo_font !== '' ? "'{$__car_memo_font}', " : "") . "'TH Sarabun New', 'TH SarabunPSK', 'Sarabun', sans-serif";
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
	font-family: <?=$__car_font_stack;?> !important;
	color: #000000;
	text-align: left !important;
}
.tkk6-print-shell td,
.tkk6-print-shell th,
.tkk6-print-shell div,
.tkk6-print-shell p,
.tkk6-print-shell span {
	font-family: <?=$__car_font_stack;?> !important;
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
	margin-bottom: 2mm;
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
$res['car'] = $doc_id > 0 ? $db->select_query("SELECT * FROM " . TB_CAR . " WHERE id='" . $doc_id . "' ") : false;
$arr['car'] = $res['car'] ? $db->fetch($res['car']) : false;

if (!$arr['car'] || empty($arr['car']['id'])) {
	$db->closedb();
	echo '<div class="container py-5" style="max-width:640px;"><div class="alert alert-warning text-center shadow-sm">ไม่พบข้อมูลแบบขออนุญาตใช้รถยนต์ราชการ</div></div>';
	return;
}

$applicant_id = intval($arr['car']['cat'] ?? 0);
$res_app = $applicant_id > 0 ? $db->select_query("SELECT * FROM " . TB_user . " WHERE id='" . $applicant_id . "' ") : false;
$applicant_user = $res_app ? $db->fetch($res_app) : false;

$group_head_id = intval($arr['car']['laysen3'] ?? 0);
$res_gh = $group_head_id > 0 ? $db->select_query("SELECT * FROM " . TB_user . " WHERE id='" . $group_head_id . "' ") : false;
$group_head_user = $res_gh ? $db->fetch($res_gh) : false;

$checker_id = intval($arr['car']['laysen2'] ?? 0);
$res_chk = $checker_id > 0 ? $db->select_query("SELECT * FROM " . TB_user . " WHERE id='" . $checker_id . "' ") : false;
$checker_user = $res_chk ? $db->fetch($res_chk) : false;

$comments = array();
if (!empty($arr['car']['enable_comment'])) {
	$res['comment'] = $db->select_query("SELECT * FROM " . TB_CAR_COMMENT . " WHERE car_id='" . intval($arr['car']['id']) . "' ORDER BY id ");
	while ($res['comment'] && ($cmt_row = $db->fetch($res['comment']))) {
		$c_uid = intval($cmt_row['laysen1'] ?? 0);
		$cmt_user = false;
		if ($c_uid > 0) {
			$res_cu = $db->select_query("SELECT * FROM " . TB_user . " WHERE id='" . $c_uid . "' ");
			$cmt_user = $res_cu ? $db->fetch($res_cu) : false;
		}
		$cmt_row['_actor'] = mo_comment_actor_info('web_car_comment', $cmt_row, $cmt_user);
		$comments[] = $cmt_row;
	}
}
require_once dirname(__DIR__, 2) . '/includes/car_swap.in.php';
mo_car_ensure_swap_schema($db);
$swap_logs = mo_car_get_swap_logs($db, $doc_id);
$db->closedb();

$esc = function ($v) {
	return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
};
$fmt_pos = function ($text) use ($esc) {
	return preg_replace('/&lt;br\s*\/?&gt;/i', '<br>', $esc($text));
};
$fmt_thai_date = function ($val) {
	$s = trim((string)$val);
	if ($s === '' || $s === '0000-00-00') return '-';
	$ts = strtotime($s);
	if ($ts === false) return '-';
	return thainumDigit((string)thai_date_fullmonth($ts));
};
?>

<table class="tkk6-print-shell" align="center" bgcolor="#ffffff" cellspacing="0" cellpadding="0" border="0">
	<thead class="tkk6-print-head"><tr><td class="tkk6-print-spacer-top"><div></div></td></tr></thead>
	<tfoot class="tkk6-print-foot"><tr><td class="tkk6-print-spacer-bottom"><div></div></td></tr></tfoot>
	<tbody>
		<tr class="tkk6-first-row tkk6-no-break">
			<td>
				<div class="tkk6-doc-title">แบบขออนุญาตใช้รถยนต์ราชการ</div>
				<div class="tkk6-body-text" style="text-align: right; margin-bottom: 1mm;">
					<span class="tkk6-label">แบบ ๓</span>
				</div>
				<div class="tkk6-body-text" style="display: flex; width: 100%; margin-bottom: 2mm;">
					<div style="width: 50%;"></div>
					<div style="width: 50%; text-align: left;"><span class="tkk6-label">วันที่</span>&nbsp;&nbsp;<?= $esc($fmt_thai_date($arr['car']['date'] ?? '')); ?></div>
				</div>
				<div class="tkk6-body-text" style="text-align: left; margin-bottom: 2mm;">
					<span class="tkk6-label">เรียน</span>&nbsp;&nbsp;ผู้อำนวยการ<?= $esc(WEB_TITLE); ?>
				</div>
			</td>
		</tr>

		<tr>
			<td class="tkk6-body-text">
				<p class="tkk6-indent">
					<span class="tkk6-label">ข้าพเจ้า</span>&nbsp;<?= $esc($arr['car']['name'] ?? '-'); ?>
					&nbsp;<span class="tkk6-label">ตำแหน่ง</span>&nbsp;<?= $esc(trim((string)($arr['car']['position'] ?? '') . ' ' . (string)($arr['car']['kom'] ?? ''))); ?>
					&nbsp;สังกัด&nbsp;<?= $esc(WEB_TITLE); ?>
					<?php if (!empty($arr['car']['person'])): ?>
						&nbsp;พร้อมด้วย&nbsp;<?= $esc($arr['car']['person']); ?>
					<?php endif; ?>
					&nbsp;ขออนุญาตใช้รถเพื่อ&nbsp;<?= $esc(thainumDigit((string)($arr['car']['topic'] ?? '-'))); ?>
					&nbsp;ณ&nbsp;<?= $esc(thainumDigit((string)($arr['car']['na'] ?? '-'))); ?>
					&nbsp;มีคนนั่ง&nbsp;<?= $esc(thainumDigit((string)($arr['car']['num'] ?? '0'))); ?>&nbsp;คน
					&nbsp;ตั้งแต่วันที่&nbsp;<?= $esc($fmt_thai_date($arr['car']['date1'] ?? '')); ?>
					&nbsp;เวลา&nbsp;<?= $esc(thainumDigit((string)($arr['car']['time1'] ?? ''))); ?>&nbsp;น.
					&nbsp;ถึงวันที่&nbsp;<?= $esc($fmt_thai_date($arr['car']['date2'] ?? '')); ?>
					&nbsp;เวลา&nbsp;<?= $esc(thainumDigit((string)($arr['car']['time2'] ?? ''))); ?>&nbsp;น.
					&nbsp;จำนวน&nbsp;<?= $esc(thainumDigit((string)($arr['car']['sumday'] ?? '0'))); ?>&nbsp;วัน
					&nbsp;โดยใช้น้ำมันเชื้อเพลิงจาก&nbsp;<?= $esc(thainumDigit((string)($arr['car']['pay'] ?? '-'))); ?>
				</p>
			</td>
		</tr>

		<tr class="tkk6-no-break">
			<td class="tkk6-body-text" style="padding-top: 3mm; padding-bottom: 4mm;">
				<div style="display: flex; width: 100%;">
					<div style="width: 45%;"></div>
					<div style="width: 55%; text-align: center;">
						<?php
						$__car_req = function_exists('mo_doc_actor_info')
							? mo_doc_actor_info('web_car', $doc_id, 'requester', $applicant_user)
							: array('name' => ($applicant_user['category_name'] ?? ($arr['car']['name'] ?? '-')), 'posit' => ($applicant_user['posit'] ?? ''), 'school' => ($applicant_user['school'] ?? ''), 'work' => ($applicant_user['work'] ?? ''), 'laysen' => ($applicant_id > 0 && is_file('laysen/' . $applicant_id . '.jpg') ? ($applicant_id . '.jpg') : ''));
						?>
						<?php if (!empty($__car_req['laysen']) && is_file('laysen/' . $__car_req['laysen'])): ?>
							<div><img src="laysen/<?= $esc($__car_req['laysen']); ?>" alt="" class="tkk6-sign-img"></div>
						<?php endif; ?>
						<div>(<?= $esc($__car_req['name'] !== '' ? $__car_req['name'] : ($arr['car']['name'] ?? '-')); ?>)</div>
						<div>
							<?= $esc($__car_req['posit'] ?? ''); ?>
							<?php if ((string)($__car_req['work'] ?? '') === '2' || (string)($__car_req['work'] ?? '') === '3'): ?>
								&nbsp;<?= $esc($__car_req['school'] ?? ''); ?>
							<?php endif; ?>
						</div>
						<div>ผู้ขออนุญาต</div>

						<?php if ($group_head_id > 0):
							$__car_gh = function_exists('mo_doc_actor_info')
								? mo_doc_actor_info('web_car', $doc_id, 'group_head', $group_head_user)
								: array('name' => ($group_head_user['category_name'] ?? ''), 'laysen' => (is_file('laysen/' . $group_head_id . '.jpg') ? ($group_head_id . '.jpg') : ''));
						?>
							<div style="margin-top: 4mm;">
								<?php if (!empty($__car_gh['laysen']) && is_file('laysen/' . $__car_gh['laysen'])): ?>
									<div><img src="laysen/<?= $esc($__car_gh['laysen']); ?>" alt="" class="tkk6-sign-img"></div>
								<?php endif; ?>
								<div>(<?= $esc($__car_gh['name'] ?? ''); ?>)</div>
								<div>ผู้อำนวยการ<?= $esc($arr['car']['kom'] ?? ''); ?></div>
							</div>
						<?php endif; ?>
					</div>
				</div>

				<?php if (!empty($arr['car']['full_text'])): ?>
					<div class="noprint" style="margin-top: 3mm; text-align: left;">
						<span class="tkk6-label" style="color: #990000;">เอกสารแนบ</span>
						[<a href="data/car/<?= $esc($arr['car']['full_text']); ?>" target="_blank" rel="noopener"><b>ไฟล์ที่ 1</b></a>]
					</div>
				<?php endif; ?>
			</td>
		</tr>

		<tr class="tkk6-last-row">
			<td class="tkk6-body-text">
				<table class="tkk6-cols-table" cellspacing="0" cellpadding="0" border="0">
					<tr>
						<!-- คอลัมน์ซ้าย: ความเห็นเจ้าหน้าที่ควบคุมยานพาหนะ -->
						<td style="width: 48%; padding-right: 4mm;">
							<?php
							$__has_swap = !empty($swap_logs) || intval($arr['car']['swap_count'] ?? 0) > 0;
							$__disp_tabain = ($__has_swap && trim((string)($arr['car']['orig_tabain'] ?? '')) !== '')
								? trim((string)$arr['car']['orig_tabain'])
								: trim((string)($arr['car']['tabain'] ?? ''));
							$__disp_driver = ($__has_swap && trim((string)($arr['car']['orig_driver'] ?? '')) !== '')
								? trim((string)$arr['car']['orig_driver'])
								: trim((string)($arr['car']['driver'] ?? ''));
							?>
							<div class="tkk6-no-break">
								<div class="tkk6-label" style="margin-bottom: 2mm;"><u>ความเห็นเจ้าหน้าที่ควบคุมยานพาหนะ</u></div>
								<div>
									๑. ควรอนุญาตให้ใช้รถยนต์ส่วนกลาง หมายเลขทะเบียน
									<?= $esc(thainumDigit($__disp_tabain)); ?>
									โดยมี <?= $esc($__disp_driver); ?> ทำหน้าที่พนักงานขับรถ
								</div>
								<div>
									๒. อื่นๆ
									<?php if (trim((string)($arr['car']['reson'] ?? '')) !== ''): ?>
										<span style="color: #cc0000;"><?= $esc(thainumDigit((string)$arr['car']['reson'])); ?></span>
									<?php else: ?>
										.........................................................
									<?php endif; ?>
								</div>
							</div>

							<div class="tkk6-no-break" style="text-align: center; margin-top: 4mm;">
								<?php
								$__car_chk = ($checker_id > 0 && function_exists('mo_doc_actor_info'))
									? mo_doc_actor_info('web_car', $doc_id, 'checker', $checker_user)
									: array('name' => ($checker_user['category_name'] ?? ''), 'posit' => ($checker_user['posit'] ?? ''), 'laysen' => ($checker_id > 0 && is_file('laysen/' . $checker_id . '.jpg') ? ($checker_id . '.jpg') : ''));
								?>
								<?php if (!empty($__car_chk['laysen']) && is_file('laysen/' . $__car_chk['laysen'])): ?>
									<div><img src="laysen/<?= $esc($__car_chk['laysen']); ?>" alt="" class="tkk6-sign-img"></div>
								<?php endif; ?>
								<div>ลงชื่อ ................................. ผู้ตรวจสอบ</div>
								<?php if ($checker_id > 0 || $checker_user): ?>
									<?php if (!empty($__car_chk['name'])): ?><div>(<?= $esc($__car_chk['name']); ?>)</div><?php endif; ?>
									<?php if (!empty($__car_chk['posit'])): ?>
										<div><?= $esc($__car_chk['posit']); ?></div>
									<?php endif; ?>
								<?php endif; ?>
							</div>

							<?php if (!empty($swap_logs)): ?>
								<div class="tkk6-no-break" style="margin-top: 4mm; padding-top: 2mm; border-top: 1px dotted #999999; text-align: left;">
									<div class="tkk6-label" style="margin-bottom: 1mm;"><u>หมายเหตุ</u></div>
									<?php
									$__note_no = 0;
									foreach ($swap_logs as $__sl):
										$__sl_lines = mo_car_swap_lines($__sl);
										$__sl_reason = trim((string)($__sl['reason'] ?? ''));
										$__sl_by = trim((string)($__sl['swapped_by_name'] ?? ''));
										$__sl_at = mo_car_fmt_th_datetime($__sl['swapped_at'] ?? '');
										foreach ($__sl_lines as $__line_txt):
											$__note_no++;
									?>
										<div style="margin-bottom: 1mm;">
											<?= $esc(thainumDigit($__note_no . '. ' . $__line_txt)); ?>
										</div>
									<?php endforeach; ?>
										<?php if ($__sl_reason !== '' || $__sl_by !== ''): ?>
											<div style="font-size: 13pt; color: #333333; margin-bottom: 2mm; padding-left: 4mm;">
												<?php if ($__sl_reason !== ''): ?>เหตุผล: <?= $esc(thainumDigit($__sl_reason)); ?><?php endif; ?>
												<?php if ($__sl_by !== ''): ?><?= $__sl_reason !== '' ? ' · ' : ''; ?>ผู้บันทึก: <?= $esc($__sl_by); ?><?php endif; ?>
												<?php if ($__sl_at !== ''): ?> (<?= $esc(thainumDigit($__sl_at)); ?>)<?php endif; ?>
											</div>
										<?php endif; ?>
									<?php endforeach; ?>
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
										<?php if ($c_status === 'ส่งคืน'): ?>
											<?php if (!empty($cmt['detail'])): ?>
												<div class="tkk6-label"><?= $esc(thainumDigit((string)$cmt['detail'])); ?></div>
											<?php endif; ?>
											<div class="tkk6-label" style="color: #cc0000;"><?= $esc($c_status); ?></div>
											<?php if (!empty($actor['laysen']) && is_file('laysen/' . $actor['laysen'])): ?>
												<div><img src="laysen/<?= $esc($actor['laysen']); ?>" alt="" class="tkk6-sign-img"></div>
											<?php endif; ?>
										<?php elseif ($c_status === 'อนุญาต' || $c_status === 'ไม่อนุญาต'):
											$is_deny = ($c_status === 'ไม่อนุญาต');
										?>
											<div style="text-align: left;"><span class="tkk6-label">คำสั่ง</span></div>
											<?php if (!empty($cmt['detail'])): ?>
												<div class="tkk6-label"><?= $esc(thainumDigit((string)$cmt['detail'])); ?></div>
											<?php endif; ?>
											<div style="text-align: left; margin-bottom: 1mm;">
												<span class="tkk6-label" style="color: <?= $is_deny ? '#dc2626' : '#15803d'; ?>;">
													<?= $is_deny ? '❌' : '<img src="images/tick.png" alt="" style="vertical-align: middle;">'; ?>
													<?= $esc($c_status); ?>
												</span>
											</div>
											<?php if (!empty($actor['laysen']) && is_file('laysen/' . $actor['laysen'])): ?>
												<div><img src="laysen/<?= $esc($actor['laysen']); ?>" alt="" class="tkk6-sign-img"></div>
											<?php endif; ?>
											<div>(<?= $esc($actor['name'] ?? ''); ?>)</div>
											<?php
											if ($c_work === '5') {
												echo '<div>' . $fmt_pos(($actor['posit'] ?? '') . ' ' . WEB_P_DIRECTOR . WEB_TITLE) . '</div>';
											} elseif ($c_work === '1') {
												echo '<div>' . $fmt_pos(WEB_D_DIRECTOR . ' ' . WEB_P_DIRECTOR . WEB_TITLE) . '</div>';
											} elseif ($c_work === '2' && $a_wg === '2') {
												echo '<div>' . $fmt_pos(WEB_D_DIRECTOR . ' ' . WEB_R_DIRECTOR . WEB_TITLE) . '</div>';
											} elseif ($c_work === '2' && $a_wg === '4') {
												echo '<div>' . $fmt_pos(($actor['posit'] ?? '') . ' ' . WEB_R_DIRECTOR . WEB_TITLE) . '</div>';
											} elseif ($c_work === '2' && $a_wg === '12') {
												echo '<div>' . $fmt_pos(($actor['posit'] ?? '') . ($actor['school'] ?? '') . ' ' . WEB_R_DIRECTOR . WEB_TITLE) . '</div>';
											} elseif ($c_work === '4') {
												echo '<div>' . $fmt_pos(($actor['posit'] ?? '') . WEB_TITLE) . '</div>';
											}
											?>
										<?php else: ?>
											<?php if (!empty($cmt['detail'])): ?>
												<div><?= $esc(thainumDigit((string)$cmt['detail'])); ?></div>
											<?php endif; ?>
											<?php if (!empty($actor['laysen']) && is_file('laysen/' . $actor['laysen'])): ?>
												<div><img src="laysen/<?= $esc($actor['laysen']); ?>" alt="" class="tkk6-sign-img"></div>
											<?php endif; ?>
											<div>(<?= $esc($actor['name'] ?? ''); ?>)</div>
											<?php if ($c_work === '3'): ?>
												<div><?= $esc(($actor['posit'] ?? '') . ($actor['school'] ?? '')); ?></div>
											<?php else: ?>
												<div><?= $esc($actor['posit'] ?? ''); ?></div>
											<?php endif; ?>
										<?php endif; ?>
									</div>
								<?php endforeach; ?>
							<?php endif; ?>
							<?php
							$__cancel_reason = trim((string)($arr['car']['cancel_reason'] ?? ''));
							$__cancel_by     = trim((string)($arr['car']['cancel_by'] ?? ''));
							$__cancel_date   = trim((string)($arr['car']['cancel_date'] ?? ''));
							if ((string)($arr['car']['comment1'] ?? '') === 'ยกเลิกการอนุญาต' || $__cancel_reason !== ''):
							?>
								<div class="tkk6-no-break" style="margin-top: 3mm; padding: 2mm 3mm; border: 1px solid #dc2626; border-radius: 4px; background: #fef2f2; text-align: left; color: #991b1b;">
									<div class="tkk6-label" style="color: #dc2626;">ยกเลิกการอนุญาตใช้รถยนต์</div>
									<?php if ($__cancel_reason !== ''): ?>
										<div>เหตุผล: <?= $esc(thainumDigit($__cancel_reason)); ?></div>
									<?php endif; ?>
									<?php if ($__cancel_by !== ''): ?>
										<div style="font-size: 0.9em;">ผู้บันทึก: <?= $esc($__cancel_by); ?><?= $__cancel_date !== '' ? ' · ' . $esc(thainumDigit($__cancel_date)) : ''; ?></div>
									<?php endif; ?>
								</div>
							<?php endif; ?>
						</td>
					</tr>
				</table>
			</td>
		</tr>
	</tbody>
</table>
