<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

$op     = trim((string)($_GET['op'] ?? ''));
$action = trim((string)($_GET['action'] ?? ''));
$doc_id = intval($_GET['id'] ?? 0);
$ProcessOutput = '';

if ($op === 'tkknola_edit' && $action === 'edit') {
	//////////////////////////////////////////// กรณีแก้ไข Database Edit
	if (CheckLevelUser($_SESSION['user_user'], $op)) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
		$res_u = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$u_esc}' LIMIT 1");
		$arr_u = $res_u ? ($db->fetch($res_u) ?: array()) : array();

		$res_n = $db->select_query("SELECT * FROM " . TB_TKKNOLA . " WHERE id='{$doc_id}' LIMIT 1");
		$arr_n = $res_n ? ($db->fetch($res_n) ?: array()) : array();
		$db->closedb();

		$post_cmd = trim((string)($_POST['COMMENT1'] ?? ''));
		$post_cat = trim((string)($_POST['CATEGORY'] ?? ($arr_n['cat'] ?? '')));
		$post_dtl = trim((string)($_POST['DETAIL'] ?? ''));
		$plain_dtl = trim(strip_tags(str_replace('&nbsp;', ' ', $post_dtl)));

		if (!in_array($post_cmd, array('อนุญาต', 'ไม่อนุญาต'), true) || $post_cat === '') {
			echo "<script language='javascript'>alert('กรุณาติ๊กเลือก อนุญาต หรือ ไม่อนุญาต');history.back();</script>";
			exit();
		}
		if ($post_cmd === 'ไม่อนุญาต' && $plain_dtl === '') {
			echo "<script language='javascript'>alert('กรุณากรอกความคิดเห็นกรณีไม่อนุญาต');history.back();</script>";
			exit();
		}

		$FILES = $_FILES['filesw'] ?? null;
		if (!empty($FILES['tmp_name'])) {
			if (!empty($arr_n['full_text'])) {
				@unlink("tkknola/" . $arr_n['full_text']);
			}
			if (!@copy($FILES['tmp_name'], "tkknola/" . TIMESTAMP . "_" . $FILES['name'])) {
				print "<center><font color='red'>เกิดความผิดพลาด ไม่สามารถ UpLoad ไฟล์ " . htmlspecialchars((string)$FILES['name'], ENT_QUOTES, 'UTF-8') . " ได้</font></center><br>";
			}
		}

		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$db->update_db(TB_TKKNOLA, array(
			"category"       => $post_cat,
			"comment1"       => htmlspecialchars($post_cmd, ENT_QUOTES, 'UTF-8'),
			"namecom"        => htmlspecialchars((string)($_POST['NAMECOM'] ?? ($arr_u['category_name'] ?? '')), ENT_QUOTES, 'UTF-8'),
			"update_date"    => "" . TIMESTAMP . "",
			"enable_comment" => "1"
		), " id='{$doc_id}' ");

		$db->add_db(TB_TKKNOLA_COMMENT, array(
			"tkknola_id" => "{$doc_id}",
			"detail"     => $plain_dtl,
			"work"       => trim((string)($_POST['WORK'] ?? '3')),
			"comment1"   => htmlspecialchars($post_cmd, ENT_QUOTES, 'UTF-8'),
			"laysen1"    => (string)intval($_POST['LAYSEN1'] ?? ($arr_u['id'] ?? 0)),
			"post_date"  => "" . TIMESTAMP . ""
		));

		// คืนวันลาไปยังใบลาเดิม (TB_TKK6) เมื่อ ผอ. อนุญาตยกเลิกวันลา
		if ($post_cmd === 'อนุญาต') {
			$__orig_id = intval($arr_n['edit'] ?? 0);
			$__orig_row = null;
			if ($__orig_id > 0) {
				$__res_orig = $db->select_query("SELECT id, numpoi, comment1 FROM " . TB_TKK6 . " WHERE id='" . $__orig_id . "' LIMIT 1");
				$__orig_row = $__res_orig ? $db->fetch($__res_orig) : null;
			}
			if (!$__orig_row && !empty($arr_n['cat'])) {
				$__cat_e = mysql_real_escape_string((string)$arr_n['cat']);
				$__la_e  = mysql_real_escape_string((string)($arr_n['la'] ?? ''));
				$__d1_e  = mysql_real_escape_string((string)($arr_n['date1'] ?? ''));
				$__d2_e  = mysql_real_escape_string((string)($arr_n['date2'] ?? ''));
				$__res_orig = $db->select_query("SELECT id, numpoi, comment1 FROM " . TB_TKK6 . " WHERE cat='{$__cat_e}' AND la='{$__la_e}' AND date1='{$__d1_e}' AND date2='{$__d2_e}' AND comment1='อนุญาต' ORDER BY id DESC LIMIT 1");
				$__orig_row = $__res_orig ? $db->fetch($__res_orig) : null;
			}
			if ($__orig_row && trim((string)($__orig_row['comment1'] ?? '')) === 'อนุญาต') {
				$__orig_days   = (float)($__orig_row['numpoi'] ?? 0);
				$__cancel_days = (float)($arr_n['tel'] ?? 0);
				if ($__cancel_days <= 0) {
					$__cancel_days = $__orig_days;
				}
				$__remain_days = round($__orig_days - $__cancel_days, 2);
				$__target_id   = intval($__orig_row['id']);
				if ($__remain_days <= 0) {
					$db->update_db(TB_TKK6, array(
						"numpoi"   => "0",
						"comment1" => "ยกเลิกวันลา"
					), " id='{$__target_id}' ");
				} else {
					$db->update_db(TB_TKK6, array(
						"numpoi" => (string)$__remain_days
					), " id='{$__target_id}' ");
				}
			}
		}
		$db->closedb();

		$next_url = '?name=tkknola&op=tkknola_read&category=' . intval($arr_u['id'] ?? 0);
		if (function_exists('mo_ui_result_card')) {
			mo_ui_result_card('บันทึกคำสั่งยกเลิกวันลาเรียบร้อยแล้ว', $next_url, 'success', 1);
		} else {
			$ProcessOutput .= "<BR><BR><CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"><BR><BR>";
			$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการผ่านหนังสือ เรียบร้อยแล้ว</B></FONT><BR><BR>";
			$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=" . htmlspecialchars($next_url, ENT_QUOTES, 'UTF-8') . "\">";
			$ProcessOutput .= "</CENTER><BR><BR>";
			echo $ProcessOutput;
		}
	} else {
		echo $PermissionFalse;
	}
} elseif ($op === 'tkknola_edit') {
	//////////////////////////////////////////// กรณีแสดงฟอร์มพิจารณาคำขอยกเลิกวันลา
	if (CheckLevelUser($_SESSION['user_user'], $op)) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
		$res_cu = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$u_esc}' LIMIT 1");
		$current_user = $res_cu ? ($db->fetch($res_cu) ?: array()) : array();

		$res_n = $db->select_query("SELECT * FROM " . TB_TKKNOLA . " WHERE id='{$doc_id}' LIMIT 1");
		$arr_n = $res_n ? ($db->fetch($res_n) ?: array()) : array();

		if (empty($arr_n) || empty($arr_n['id'])) {
			$db->closedb();
			echo "<BR><BR><BR><BR><CENTER><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\"><BR><BR><B>ไม่มีเรื่อง</B></CENTER><BR><BR><BR><BR>";
		} else {
			@mysql_query("UPDATE " . TB_TKKNOLA . " SET pageview = pageview+1 WHERE id = '{$doc_id}'");

			$applicant_id = intval($arr_n['cat'] ?? 0);
			$res_app = $applicant_id > 0 ? $db->select_query("SELECT * FROM " . TB_user . " WHERE id='{$applicant_id}' LIMIT 1") : false;
			$applicant_user = $res_app ? ($db->fetch($res_app) ?: array()) : array();

			$comments = array();
			if (!empty($arr_n['enable_comment'])) {
				$res_c = $db->select_query("SELECT * FROM " . TB_TKKNOLA_COMMENT . " WHERE tkknola_id='{$doc_id}' ORDER BY id ASC");
				while ($res_c && ($cmt_row = $db->fetch($res_c))) {
					$c_uid = intval($cmt_row['laysen1'] ?? 0);
					$c_user = false;
					if ($c_uid > 0) {
						$res_cu2 = $db->select_query("SELECT * FROM " . TB_user . " WHERE id='{$c_uid}' LIMIT 1");
						$c_user = $res_cu2 ? $db->fetch($res_cu2) : false;
					}
					$cmt_row['_actor'] = mo_comment_actor_info('web_tkknola_comment', $cmt_row, $c_user);
					$comments[] = $cmt_row;
				}
			}
			$db->closedb();

			$__font_cfg  = function_exists('mo_fonts_load_config') ? mo_fonts_load_config() : array();
			$__memo_font = trim((string)($__font_cfg['default_font'] ?? ''));
			$__memo_font = str_replace(array("'", '"', ';', '<', '>'), '', $__memo_font);
			$__font_stack = ($__memo_font !== '' ? "'{$__memo_font}', " : "") . "'TH Sarabun New', 'TH SarabunPSK', 'Sarabun', sans-serif";
			$__pm = function_exists('mo_print_margins') ? mo_print_margins() : array('top_css'=>'2cm','right_css'=>'2cm','bottom_css'=>'2cm','left_css'=>'3cm');

			$esc = function ($v) {
				return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
			};
			$clean_thai_text = function ($s) {
				$raw = html_entity_decode((string)$s, ENT_QUOTES, 'UTF-8');
				$raw = str_replace(array('&nbsp;', "\xC2\xA0"), ' ', $raw);
				return trim(preg_replace('/\s+/u', ' ', $raw));
			};
			$fmt_thai_date = function ($val) use ($clean_thai_text) {
				$s = trim((string)$val);
				if ($s === '' || $s === '0000-00-00') return '-';
				$ts = strtotime($s);
				if ($ts === false) return '-';
				return thainumDigit($clean_thai_text(thai_date_fullmonth($ts)));
			};
			$fmt_num = function ($n) {
				$v = round((float)$n, 1);
				$str = ($v == floor($v)) ? (string)intval($v) : (string)$v;
				return thainumDigit($str);
			};

			$la_raw  = trim((string)($arr_n['la'] ?? ''));
			$la_word = preg_replace('/^ลา/u', '', $la_raw);
			$data_dir = defined('DATA_DIR') ? rtrim((string)DATA_DIR, '/\\') : 'data';
			$att_file = trim((string)($arr_n['full_text'] ?? ''));
			$att_href = '';
			if ($att_file !== '') {
				$cand1 = $data_dir . '/tkknola/' . $att_file;
				$cand2 = 'data/tkknola/' . $att_file;
				$att_href = is_file($cand1) ? $cand1 : $cand2;
			}

			$cur_work_code = '3';
			if (($current_user['odpr'] ?? '') === 'D2') {
				$cur_work_code = '2';
			} elseif (($current_user['work'] ?? '') == '3') {
				$cur_work_code = '1';
			}
?>
<link href="style_web.css" rel="stylesheet" type="text/css" />
<style type="text/css">
.nola-review-wrap {
	width: 100%;
	max-width: 960px;
	margin: 0 auto 24px;
	text-align: left !important;
}
.nola-toolbar {
	margin: 12px 0 10px;
	display: flex;
	flex-wrap: wrap;
	justify-content: space-between;
	align-items: center;
	gap: 8px;
}
.nola-print-shell {
	width: 100%;
	background: #ffffff;
	border: 1px solid #e2e8f0;
	border-radius: 6px;
	box-shadow: 0 2px 12px rgba(0, 0, 0, 0.06);
	padding: 1.2cm 1.4cm;
	box-sizing: border-box;
	font-family: <?= $__font_stack; ?> !important;
	color: #000000;
	text-align: left !important;
}
.nola-print-shell td,
.nola-print-shell th,
.nola-print-shell div,
.nola-print-shell p,
.nola-print-shell span {
	font-family: <?= $__font_stack; ?> !important;
	word-break: normal;
	overflow-wrap: break-word;
	line-break: strict;
}
.nola-doc-title {
	font-size: 20pt !important;
	font-weight: 700 !important;
	color: #000000;
	text-align: center;
	line-height: 1.2;
	margin-bottom: 4mm;
}
.nola-body-text {
	font-size: 16pt !important;
	font-weight: 400;
	line-height: 1.3 !important;
	color: #000000;
	text-align: left;
}
.nola-label {
	font-size: 16pt !important;
	font-weight: 700 !important;
	color: #000000;
}
.nola-indent {
	text-indent: 2.5cm;
	text-align: justify;
	text-justify: inter-character;
	margin: 2mm 0;
}
.nola-sign-img {
	max-height: 60px;
	max-width: 160px;
	width: auto;
	object-fit: contain;
	display: inline-block;
}
.nola-comment-item {
	padding: 3mm 0;
	border-bottom: 1px dotted #999999;
	font-size: 16pt !important;
	line-height: 1.3 !important;
	text-align: center;
}
.nola-comment-item:last-child {
	border-bottom: none;
}
.nola-action-card {
	background: #f8fafc;
	border: 1px solid #cbd5e1;
	border-radius: 10px;
	padding: 16px 18px;
	margin-top: 16px;
	font-size: 16pt !important;
	line-height: 1.35 !important;
	color: #1e293b;
	text-align: left;
}
.nola-action-card .nola-action-title {
	font-weight: 700;
	font-size: 16pt !important;
	padding-bottom: 8px;
	margin-bottom: 12px;
	border-bottom: 1px solid #e2e8f0;
}
.nola-action-card .nola-pick-group {
	display: flex;
	flex-wrap: wrap;
	gap: 10px 20px;
	margin-bottom: 12px;
}
.nola-action-card .nola-pick-item {
	display: inline-flex;
	align-items: center;
	gap: 8px;
	font-size: 16pt !important;
	font-weight: 600;
	cursor: pointer;
	margin: 0;
}
.nola-action-card .nola-pick-item input[type="checkbox"] {
	width: 18px;
	height: 18px;
}
.nola-action-card label,
.nola-action-card textarea,
.nola-action-card button,
.nola-action-card .btn {
	font-size: 16pt !important;
	line-height: 1.35 !important;
}
@media (max-width: 767.98px) {
	.nola-print-shell { padding: 16px 14px; }
}
@media print {
	@page {
		size: A4;
		margin: <?= $__pm['top_css']; ?> 0 0 0;
		@top-left { content: none; }
		@top-center { content: none; }
		@top-right {
			content: counter(page, thai) "/" counter(pages, thai);
			font-family: 'Sarabun', Tahoma, sans-serif;
			font-size: 10pt;
			color: #000000;
			vertical-align: bottom;
			padding-right: <?= $__pm['right_css']; ?>;
			padding-bottom: <?= $__pm['top_right_pb_css'] ?? '0.4cm'; ?>;
		}
		@bottom-left { content: none; }
		@bottom-center { content: none; }
		@bottom-right { content: none; }
	}
	html, body { background: #ffffff !important; margin: 0 !important; padding: 0 !important; }
	.noprint, .mo-footer, .mo-header, .mo-topbar, .mo-sidebar, .navbar, .sidebar, aside, nav, header, footer, .nola-action-card { display: none !important; }
	.nola-review-wrap { max-width: none !important; width: 100% !important; margin: 0 !important; padding: 0 !important; }
	.nola-print-shell { border: none !important; box-shadow: none !important; border-radius: 0 !important; margin: 0 !important; padding: 0 <?= $__pm['right_css']; ?> <?= $__pm['bottom_css']; ?> <?= $__pm['left_css']; ?> !important; }
}
</style>

<script type="text/javascript">
function moNolaGetDetail() {
	if (window.CKEDITOR && CKEDITOR.instances && CKEDITOR.instances.DETAIL) {
		return String(CKEDITOR.instances.DETAIL.getData() || '').replace(/<[^>]*>/g, '').replace(/&nbsp;/gi, ' ').trim();
	}
	var ta = document.getElementById('DETAIL');
	return ta ? String(ta.value || '').trim() : '';
}

function moNolaSync() {
	var chk2 = document.getElementById('chk2');
	var reqNote = document.getElementById('mo-nola-detail-req');
	var btn = document.getElementById('mo-nola-save-btn');
	var isDeny = !!(chk2 && chk2.checked);
	if (reqNote) reqNote.style.display = isDeny ? '' : 'none';
	if (btn) btn.disabled = isDeny && moNolaGetDetail() === '';
}

function moNolaPick(el) {
	var ids = ['chk1', 'chk2'];
	for (var i = 0; i < ids.length; i++) {
		var c = document.getElementById(ids[i]);
		if (c && c !== el) c.checked = false;
	}
	moNolaSync();
}

function checkregis() {
	var chk1 = document.getElementById('chk1');
	var chk2 = document.getElementById('chk2');
	if ((!chk1 || !chk1.checked) && (!chk2 || !chk2.checked)) {
		alert('กรุณาติ๊กเลือก อนุญาต หรือ ไม่อนุญาต');
		return false;
	}
	if (chk2 && chk2.checked && moNolaGetDetail() === '') {
		alert('กรุณากรอกความคิดเห็นกรณีไม่อนุญาต');
		var ta = document.getElementById('DETAIL');
		if (ta) ta.focus();
		return false;
	}
	return true;
}

document.addEventListener('DOMContentLoaded', function () {
	var ta = document.getElementById('DETAIL');
	if (ta) {
		ta.addEventListener('input', moNolaSync);
		ta.addEventListener('change', moNolaSync);
	}
	if (window.CKEDITOR && CKEDITOR.instances && CKEDITOR.instances.DETAIL) {
		CKEDITOR.instances.DETAIL.on('change', moNolaSync);
		CKEDITOR.instances.DETAIL.on('key', function () { setTimeout(moNolaSync, 0); });
	} else if (window.CKEDITOR) {
		CKEDITOR.on('instanceReady', function (ev) {
			if (ev && ev.editor && ev.editor.name === 'DETAIL') {
				ev.editor.on('change', moNolaSync);
				ev.editor.on('key', function () { setTimeout(moNolaSync, 0); });
				moNolaSync();
			}
		});
	}
	moNolaSync();
});
</script>

<div class="nola-review-wrap">
	<div class="nola-toolbar noprint">
		<div class="small text-muted">
			คำขอยกเลิกวันลา #<?= $doc_id; ?>
			<?= !empty($arr_n['yearla']) ? (' · ปีงบประมาณ ' . $esc($arr_n['yearla'])) : ''; ?>
		</div>
		<div class="d-flex gap-2">
			<button type="button" class="btn btn-outline-secondary btn-sm px-3" onclick="history.back();">&larr; ย้อนกลับ</button>
			<button type="button" class="btn btn-primary btn-sm px-3" onclick="window.print();">พิมพ์เอกสาร</button>
		</div>
	</div>

	<div class="nola-print-shell">
		<div class="nola-doc-title">แบบใบขอยกเลิกวันลา</div>

		<div class="nola-body-text" style="text-align: right; margin-bottom: 1mm;">
			<span class="nola-label">เขียนที่</span>&nbsp;&nbsp;<?= $esc(thainumDigit((string)($arr_n['address'] ?? '-'))); ?>
		</div>
		<div class="nola-body-text" style="display: flex; width: 100%; margin-bottom: 2mm;">
			<div style="width: 50%;"></div>
			<div style="width: 50%; text-align: left;">
				<span class="nola-label">วันที่</span>&nbsp;&nbsp;<?= $esc($fmt_thai_date($arr_n['date'] ?? '')); ?>
			</div>
		</div>
		<div class="nola-body-text" style="margin-bottom: 1mm;">
			<span class="nola-label">เรื่อง</span>&nbsp;&nbsp;<?= $esc(thainumDigit((string)($arr_n['topic'] ?? 'ขอยกเลิกวันลา'))); ?>
		</div>
		<div class="nola-body-text" style="margin-bottom: 2mm;">
			<span class="nola-label">เรียน</span>&nbsp;&nbsp;ผู้อำนวยการ<?= $esc(WEB_TITLE); ?>
		</div>

		<div class="nola-body-text">
			<p class="nola-indent">
				ตามที่ข้าพเจ้า&nbsp;<?= $esc($arr_n['name'] ?? '-'); ?>
				&nbsp;<span class="nola-label">ตำแหน่ง</span>&nbsp;<?= $esc(trim((string)($arr_n['position'] ?? '') . ' ' . (string)($arr_n['kom'] ?? ''))); ?>
				&nbsp;สังกัด&nbsp;<?= $esc(WEB_TITLE); ?>
				&nbsp;ได้รับอนุญาตให้ลา<?= $esc($la_word !== '' ? $la_word : '-'); ?>
				&nbsp;ตั้งแต่วันที่&nbsp;<?= $esc($fmt_thai_date($arr_n['date1'] ?? '')); ?>
				&nbsp;ถึงวันที่&nbsp;<?= $esc($fmt_thai_date($arr_n['date2'] ?? '')); ?>
				&nbsp;รวม&nbsp;<?= $esc($fmt_num($arr_n['numpoi'] ?? 0)); ?>&nbsp;วัน นั้น
			</p>
			<p class="nola-indent">
				เนื่องจาก&nbsp;<?= $esc($arr_n['reason'] ?? '-'); ?>
				&nbsp;จึงขอยกเลิกวันลา<?= $esc($la_word !== '' ? $la_word : '-'); ?>
				&nbsp;ตั้งแต่วันที่&nbsp;<?= $esc($fmt_thai_date($arr_n['date3'] ?? '')); ?>
				&nbsp;ถึงวันที่&nbsp;<?= $esc($fmt_thai_date($arr_n['date4'] ?? '')); ?>
				&nbsp;จำนวน&nbsp;<?= $esc($fmt_num($arr_n['tel'] ?? 0)); ?>&nbsp;วัน
			</p>
		</div>

		<!-- ลงชื่อผู้ขอยกเลิกวันลา -->
		<div class="nola-body-text" style="padding-top: 3mm; padding-bottom: 4mm;">
			<div style="display: flex; width: 100%;">
				<div style="width: 45%;"></div>
				<div style="width: 55%; text-align: center;">
					<div class="nola-label" style="margin-bottom: 2mm;">ขอแสดงความนับถือ</div>
					<?php
					$__nola_app = function_exists('mo_doc_actor_info') ? mo_doc_actor_info('web_tkknola', $doc_id, 'applicant', $applicant_user) : array('name' => ($applicant_user['category_name'] ?? ($arr_n['name'] ?? '-')), 'posit' => ($applicant_user['posit'] ?? ''), 'school' => ($applicant_user['school'] ?? ''), 'work' => ($applicant_user['work'] ?? ''), 'level' => ($applicant_user['level'] ?? ''), 'laysen' => ($applicant_id > 0 && is_file('laysen/' . $applicant_id . '.jpg') ? ($applicant_id . '.jpg') : ''));
					if (!empty($__nola_app['laysen']) && is_file('laysen/' . $__nola_app['laysen'])): ?>
						<div><img src="laysen/<?= $esc($__nola_app['laysen']); ?>" alt="" class="nola-sign-img"></div>
					<?php endif; ?>
					<div>(<?= $esc(($__nola_app['name'] ?? '') !== '' ? $__nola_app['name'] : ($arr_n['name'] ?? '-')); ?>)</div>
					<?php if (!empty($__nola_app['posit'])): ?>
						<div>
							<?= $esc($__nola_app['posit']); ?>
							<?php if (in_array((string)($__nola_app['work'] ?? ''), array('2', '3'), true) || (string)($__nola_app['level'] ?? '') === '3'): ?>
								&nbsp;<?= $esc($__nola_app['school'] ?? ''); ?>
							<?php endif; ?>
						</div>
					<?php endif; ?>
				</div>
			</div>

			<?php if ($att_href !== ''): ?>
				<div class="noprint" style="margin-top: 3mm;">
					<span class="nola-label" style="color: #990000;">เอกสารแนบ</span>
					[<a href="<?= $esc($att_href); ?>" target="_blank" rel="noopener"><b>ไฟล์ที่ 1</b></a>]
				</div>
			<?php endif; ?>
		</div>

		<!-- ประวัติความเห็นผู้บังคับบัญชา -->
		<div class="nola-body-text" style="border-top: 1px solid #e2e8f0; padding-top: 4mm;">
			<div class="nola-label" style="margin-bottom: 2mm;"><u>ความเห็นผู้บังคับบัญชา</u></div>
			<?php if (!empty($comments)): ?>
				<?php foreach ($comments as $cmt):
					$actor = is_array($cmt['_actor'] ?? null) ? $cmt['_actor'] : array();
					$cmt_laysen = trim((string)($actor['laysen'] ?? ''));
					if ($cmt_laysen === '' && !empty($cmt['laysen1'])) {
						$cmt_laysen = intval($cmt['laysen1']) . '.jpg';
					}
					$cmt_work = trim((string)($cmt['work'] ?? ''));
					$cmt_dt   = !empty($cmt['post_date']) ? $clean_thai_text(ThaiTimeConvert($cmt['post_date'], '1', '')) : '';
				?>
					<div class="nola-comment-item">
						<?php if (!empty($cmt['comment3'])): ?>
							<div class="nola-label"><?= $esc($cmt['comment3']); ?></div>
						<?php endif; ?>
						<?php if (!empty($cmt['detail'])): ?>
							<div class="nola-label"><?= $esc(thainumDigit((string)$cmt['detail'])); ?></div>
						<?php endif; ?>
						<?php if (!empty($cmt['comment1'])): ?>
							<div class="nola-label"><?= $esc($cmt['comment1']); ?></div>
						<?php endif; ?>
						<?php if ($cmt_laysen !== '' && is_file('laysen/' . $cmt_laysen)): ?>
							<div style="margin: 2px 0;"><img src="laysen/<?= $esc($cmt_laysen); ?>" alt="" class="nola-sign-img"></div>
						<?php endif; ?>
						<?php if (!empty($actor['name'])): ?>
							<div class="nola-label">(<?= $esc($actor['name']); ?>)</div>
						<?php endif; ?>
						<?php if ($cmt_work === '' && !empty($actor['posit'])): ?>
							<div><?= $esc($actor['posit']); ?></div>
						<?php elseif ($cmt_work === '1'): ?>
							<div><?= $esc(($actor['posit'] ?? '') . 'สำนักงานเขตพื้นที่การศึกษา ปฏิบัติราชการแทน'); ?><br>ผู้อำนวยการ<?= $esc($actor['school'] ?? WEB_TITLE); ?></div>
						<?php elseif ($cmt_work === '2'): ?>
							<div><?= $esc(($actor['posit'] ?? '') . 'สำนักงานเขตพื้นที่การศึกษา รักษาราชการแทน'); ?><br>ผู้อำนวยการ<?= $esc($actor['school'] ?? WEB_TITLE); ?></div>
						<?php elseif ($cmt_work === '3'): ?>
							<div><?= $esc(($actor['posit'] ?? '') . WEB_TITLE); ?></div>
						<?php endif; ?>
						<?php if ($cmt_dt !== ''): ?>
							<div style="color: #1d4ed8;"><?= $esc(thainumDigit($cmt_dt)); ?></div>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			<?php else: ?>
				<div style="color: #64748b; margin-bottom: 3mm;">ยังไม่มีความเห็นผู้บังคับบัญชา</div>
			<?php endif; ?>
		</div>

		<!-- กล่องคำสั่ง / การพิจารณา -->
		<form name="myform" method="post" action="?name=tkknola&amp;file=readod&amp;op=tkknola_edit&amp;action=edit&amp;id=<?= $doc_id; ?>" enctype="multipart/form-data" onsubmit="return checkregis()" class="noprint">
			<input type="hidden" name="CATEGORY" value="<?= $applicant_id; ?>">
			<input type="hidden" name="LAYSEN1" value="<?= intval($current_user['id'] ?? 0); ?>">
			<input type="hidden" name="NAMECOM" value="<?= $esc($current_user['category_name'] ?? ''); ?>">
			<input type="hidden" name="WORK" value="<?= $esc($cur_work_code); ?>">

			<div class="nola-action-card">
				<div class="nola-action-title text-danger">คำสั่ง / การพิจารณา</div>
				<div class="nola-pick-group">
					<label class="nola-pick-item">
						<input type="checkbox" name="COMMENT1" id="chk1" value="อนุญาต" onclick="moNolaPick(this)">
						<span class="text-success">อนุญาต</span>
					</label>
					<label class="nola-pick-item">
						<input type="checkbox" name="COMMENT1" id="chk2" value="ไม่อนุญาต" onclick="moNolaPick(this)">
						<span class="text-danger">ไม่อนุญาต</span>
					</label>
				</div>

				<div class="mb-3">
					<label for="DETAIL" class="form-label fw-semibold mb-1">
						ความคิดเห็น
						<span id="mo-nola-detail-req" style="display:none;color:#dc2626;font-weight:bold;">* (บังคับกรอกกรณีไม่อนุญาต)</span>
					</label>
					<textarea cols="60" id="DETAIL" rows="3" class="ckeditor form-control" name="DETAIL"></textarea>
				</div>

				<div class="text-center pt-2">
					<button type="submit" id="mo-nola-save-btn" name="submit" class="btn btn-primary px-4 fw-semibold">บันทึกเอกสาร</button>
				</div>
			</div>
		</form>
	</div>
</div>
<?php
		}
	} else {
		echo $PermissionFalse;
	}
} elseif ($op === 'tkknola_del' && $action === 'multidel') {
	//////////////////////////////////////////// กรณีลบ Multi
	if (CheckLevel($_SESSION['user_user'], $op)) {
		foreach ((array)($_POST['list'] ?? array()) as $value) {
			$vid = intval($value);
			$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
			$res_d = $db->select_query("SELECT * FROM " . TB_TKKNOLA . " WHERE id='{$vid}'");
			$arr_d = $res_d ? $db->fetch($res_d) : array();
			$db->del(TB_TKKNOLA, " id='{$vid}' ");
			if (!empty($arr_d['post_date'])) {
				@unlink("tkknoladata/" . $arr_d['post_date'] . ".txt");
				@unlink("tkknolaicon/" . $arr_d['post_date'] . ".jpg");
			}
			if (!empty($arr_d['full_text'])) {
				@unlink("tkknola/" . $arr_d['full_text']);
			}
			$db->closedb();
		}
		$ProcessOutput .= "<BR><BR><CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=user&file=tkknola\"><B>กลับหน้า จัดการ</B></A></CENTER><BR><BR>";
		echo $ProcessOutput;
	} else {
		echo $PermissionFalse;
	}
} elseif ($op === 'tkknola_del') {
	//////////////////////////////////////////// กรณีลบ Form
	if (CheckLevel($_SESSION['user_user'], $op)) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$res_d = $db->select_query("SELECT * FROM " . TB_TKKNOLA . " WHERE id='{$doc_id}'");
		$arr_d = $res_d ? $db->fetch($res_d) : array();
		$db->del(TB_TKKNOLA, " id='{$doc_id}' ");
		if (!empty($arr_d['post_date'])) {
			@unlink("tkknoladata/" . $arr_d['post_date'] . ".txt");
			@unlink("tkknolaicon/" . $arr_d['post_date'] . ".jpg");
		}
		if (!empty($arr_d['full_text'])) {
			@unlink("tkknola/" . $arr_d['full_text']);
		}
		$db->closedb();
		$ProcessOutput .= "<BR><BR><CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=tkknola\"><B>กลับหน้า จัดการ</B></A></CENTER><BR><BR>";
		echo $ProcessOutput;
	} else {
		echo $PermissionFalse;
	}
}
?>
