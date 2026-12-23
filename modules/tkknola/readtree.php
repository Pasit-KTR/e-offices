<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

$op     = trim((string)($_GET['op'] ?? ''));
$action = trim((string)($_GET['action'] ?? ''));
$doc_id = intval($_GET['id'] ?? 0);

if ($op === 'tkknola_edit' && $action === 'edit') {
	if (CheckLevelUser($_SESSION['user_user'], $op)) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
		$arr_u = $db->fetch($db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$u_esc}' LIMIT 1")) ?: array();
		$arr_n = $db->fetch($db->select_query("SELECT * FROM " . TB_TKKNOLA . " WHERE id='{$doc_id}' LIMIT 1")) ?: array();
		$db->closedb();

		$mode      = trim((string)($_POST['DEPUTY_MODE'] ?? 'forward'));
		$opinion   = trim((string)($_POST['OPINION'] ?? ''));
		$act_cmd   = trim((string)($_POST['ACTING_CMD'] ?? ''));
		$raw_dtl   = trim((string)($_POST['DETAIL'] ?? ''));
		$plain_dtl = trim(strip_tags(str_replace('&nbsp;', ' ', $raw_dtl)));

		$next_cat   = '';
		$next_c1    = '';
		$cmt_c1     = '';
		$cmt_work   = '3';
		$cmt_detail = $plain_dtl;

		if ($mode === 'acting') {
			if (!in_array($act_cmd, array('อนุญาต', 'ไม่อนุญาต'), true)) {
				echo "<script language='javascript'>alert('กรุณาติ๊กเลือก อนุญาต หรือ ไม่อนุญาต');history.back();</script>";
				exit();
			}
			if ($act_cmd === 'ไม่อนุญาต' && $plain_dtl === '') {
				echo "<script language='javascript'>alert('กรุณากรอกความคิดเห็นกรณีไม่อนุญาต');history.back();</script>";
				exit();
			}
			$next_cat = (string)intval($arr_n['cat'] ?? 0);
			$next_c1  = $act_cmd;
			$cmt_c1   = $act_cmd;
			$cmt_work = '1';
		} else {
			$rt = trim((string)($_POST['DIRECTOR_TARGET'] ?? ''));
			if ($rt !== '' && strpos($rt, ':') !== false) {
				list($rt_c1, $rt_cat) = explode(':', $rt, 2);
				$next_c1  = trim($rt_c1);
				$next_cat = trim($rt_cat);
			}
			if ($opinion !== '') {
				$cmt_detail = ($plain_dtl !== '') ? ($opinion . ' — ' . $plain_dtl) : $opinion;
			}
		}

		if ($doc_id <= 0 || $next_cat === '' || $next_c1 === '') {
			echo "<script language='javascript'>alert('กรุณากรอกข้อมูลและเลือกผู้รับให้ครบถ้วน');history.back();</script>";
			exit();
		}

		$FILES = $_FILES['filesw'] ?? null;
		if (!empty($FILES['tmp_name'])) {
			if (!empty($arr_n['full_text'])) @unlink(DATA_DIR . "/tkknola/" . $arr_n['full_text']);
			@copy($FILES['tmp_name'], DATA_DIR . "/tkknola/" . TIMESTAMP . "_" . $FILES['name']);
		}

		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$db->update_db(TB_TKKNOLA, array(
			"category"       => $next_cat,
			"comment1"       => htmlspecialchars($next_c1, ENT_QUOTES, 'UTF-8'),
			"namecom"        => htmlspecialchars((string)($arr_u['category_name'] ?? ''), ENT_QUOTES, 'UTF-8'),
			"update_date"    => "" . TIMESTAMP . "",
			"enable_comment" => "1"
		), " id='{$doc_id}' ");

		$db->add_db(TB_TKKNOLA_COMMENT, array(
			"tkknola_id" => "{$doc_id}",
			"detail"     => $cmt_detail,
			"work"       => $cmt_work,
			"comment1"   => htmlspecialchars($cmt_c1, ENT_QUOTES, 'UTF-8'),
			"laysen1"    => (string)intval($arr_u['id'] ?? 0),
			"post_date"  => "" . TIMESTAMP . ""
		));

		// คืนวันลาไปยังใบลาเดิม (TB_TKK6) กรณีรอง ผอ. ปฏิบัติราชการแทน อนุญาตยกเลิกวันลา
		if ($next_c1 === 'อนุญาต') {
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
				if ($__cancel_days <= 0) $__cancel_days = $__orig_days;
				$__remain_days = round($__orig_days - $__cancel_days, 2);
				$__target_id   = intval($__orig_row['id']);
				if ($__remain_days <= 0) {
					$db->update_db(TB_TKK6, array("numpoi" => "0", "comment1" => "ยกเลิกวันลา"), " id='{$__target_id}' ");
				} else {
					$db->update_db(TB_TKK6, array("numpoi" => (string)$__remain_days), " id='{$__target_id}' ");
				}
			}
		}
		$db->closedb();

		$next_url = '?name=tkknola&op=tkknola_read&category=' . intval($arr_u['id'] ?? 0);
		if (function_exists('mo_ui_result_card')) {
			mo_ui_result_card('บันทึกการพิจารณายกเลิกวันลาเรียบร้อยแล้ว', $next_url, 'success', 1);
		} else {
			echo "<meta http-equiv=\"refresh\" content=\"1 ;url=" . htmlspecialchars($next_url, ENT_QUOTES, 'UTF-8') . "\">";
		}
	} else {
		echo $PermissionFalse;
	}
} elseif ($op === 'tkknola_edit') {
	if (CheckLevelUser($_SESSION['user_user'], $op)) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
		$current_user = $db->fetch($db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$u_esc}' LIMIT 1")) ?: array();
		$arr_n = $db->fetch($db->select_query("SELECT * FROM " . TB_TKKNOLA . " WHERE id='{$doc_id}' LIMIT 1")) ?: array();

		if (empty($arr_n['id'])) {
			$db->closedb();
			echo "<BR><BR><BR><BR><CENTER><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\"><BR><BR><B>ไม่มีเรื่อง</B></CENTER><BR><BR><BR><BR>";
		} else {
			@mysql_query("UPDATE " . TB_TKKNOLA . " SET pageview = pageview+1 WHERE id = '{$doc_id}'");
			$applicant_id   = intval($arr_n['cat'] ?? 0);
			$applicant_user = $applicant_id > 0 ? ($db->fetch($db->select_query("SELECT * FROM " . TB_user . " WHERE id='{$applicant_id}' LIMIT 1")) ?: array()) : array();

			$comments = array();
			if (!empty($arr_n['enable_comment'])) {
				$res_c = $db->select_query("SELECT * FROM " . TB_TKKNOLA_COMMENT . " WHERE tkknola_id='{$doc_id}' ORDER BY id ASC");
				while ($res_c && ($cmt_row = $db->fetch($res_c))) {
					$c_uid = intval($cmt_row['laysen1'] ?? 0);
					$c_user = $c_uid > 0 ? $db->fetch($db->select_query("SELECT * FROM " . TB_user . " WHERE id='{$c_uid}' LIMIT 1")) : false;
					$cmt_row['_actor'] = mo_comment_actor_info('web_tkknola_comment', $cmt_row, $c_user);
					$comments[] = $cmt_row;
				}
			}

			$user_ord_sql = function_exists('mo_user_order_sql') ? mo_user_order_sql('', true) : 'id ASC';
			$director_list = array();
			$q_dir = $db->select_query("SELECT id, category_name, odpr FROM " . TB_user . " WHERE (work='2' AND status='1') OR (odpr='D2' AND status='1') ORDER BY work ASC, " . $user_ord_sql);
			while ($q_dir && ($r = $db->fetch($q_dir))) $director_list[] = $r;
			$db->closedb();

			$__font_cfg  = function_exists('mo_fonts_load_config') ? mo_fonts_load_config() : array();
			$__memo_font = str_replace(array("'", '"', ';', '<', '>'), '', trim((string)($__font_cfg['default_font'] ?? '')));
			$__font_stack = ($__memo_font !== '' ? "'{$__memo_font}', " : "") . "'TH Sarabun New', 'TH SarabunPSK', 'Sarabun', sans-serif";
			$__pm = function_exists('mo_print_margins') ? mo_print_margins() : array('top_css'=>'2cm','right_css'=>'2cm','bottom_css'=>'2cm','left_css'=>'3cm','top_right_pb_css'=>'0.4cm');

			$esc = function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };
			$clean_thai = function ($s) {
				$raw = html_entity_decode((string)$s, ENT_QUOTES, 'UTF-8');
				return trim(preg_replace('/\s+/u', ' ', str_replace(array('&nbsp;', "\xC2\xA0"), ' ', $raw)));
			};
			$fmt_thai_date = function ($val) use ($clean_thai) {
				$s = trim((string)$val);
				if ($s === '' || $s === '0000-00-00') return '-';
				$ts = strtotime($s);
				return $ts === false ? '-' : thainumDigit($clean_thai(thai_date_fullmonth($ts)));
			};
			$fmt_num = function ($n) {
				$v = round((float)$n, 1);
				return thainumDigit(($v == floor($v)) ? (string)intval($v) : (string)$v);
			};
			$la_word = preg_replace('/^ลา/u', '', trim((string)($arr_n['la'] ?? '')));
?>
<link href="style_web.css" rel="stylesheet" type="text/css" />
<style type="text/css">
.nola-review-wrap { width:100%; max-width:960px; margin:0 auto 24px; text-align:left !important; }
.nola-toolbar { margin:12px 0 10px; display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:8px; }
.nola-print-shell { width:100%; background:#fff; border:1px solid #e2e8f0; border-radius:6px; box-shadow:0 2px 12px rgba(0,0,0,.06); padding:1.2cm 1.4cm; box-sizing:border-box; font-family:<?= $__font_stack; ?> !important; color:#000; text-align:left !important; }
.nola-print-shell td,.nola-print-shell th,.nola-print-shell div,.nola-print-shell p,.nola-print-shell span { font-family:<?= $__font_stack; ?> !important; word-break:normal; overflow-wrap:break-word; line-break:strict; }
.nola-doc-title { font-size:20pt !important; font-weight:700 !important; text-align:center; margin-bottom:4mm; }
.nola-body-text { font-size:16pt !important; line-height:1.3 !important; color:#000; }
.nola-label { font-size:16pt !important; font-weight:700 !important; color:#000; }
.nola-indent { text-indent:2.5cm; text-align:justify; text-justify:inter-character; margin:2mm 0; }
.nola-sign-img { max-height:60px; max-width:160px; width:auto; object-fit:contain; display:inline-block; }
.nola-comment-item { padding:3mm 0; border-bottom:1px dotted #999; font-size:16pt !important; line-height:1.3 !important; text-align:center; }
.nola-comment-item:last-child { border-bottom:none; }
.nola-action-card { background:#f8fafc; border:1px solid #cbd5e1; border-radius:10px; padding:16px 18px; margin-top:16px; font-size:16pt !important; line-height:1.35 !important; }
.nola-action-card .nola-action-title { font-weight:700; font-size:16pt !important; padding-bottom:8px; margin-bottom:12px; border-bottom:1px solid #e2e8f0; }
.nola-action-card .nola-pick-group { display:flex; flex-wrap:wrap; gap:10px 20px; margin-bottom:12px; }
.nola-action-card .nola-pick-item { display:inline-flex; align-items:center; gap:8px; font-size:16pt !important; font-weight:600; cursor:pointer; margin:0; }
.nola-action-card .nola-pick-item input { width:18px; height:18px; }
.nola-action-card label,.nola-action-card select,.nola-action-card textarea,.nola-action-card button,.nola-action-card .btn { font-size:16pt !important; line-height:1.35 !important; }
@media print {
	@page { size:A4; margin:<?= $__pm['top_css']; ?> 0 0 0; @top-left{content:none;} @top-center{content:none;} @top-right{content:counter(page,thai)"/"counter(pages,thai);font-family:'Sarabun',Tahoma,sans-serif;font-size:10pt;color:#000;vertical-align:bottom;padding-right:<?= $__pm['right_css']; ?>;padding-bottom:<?= $__pm['top_right_pb_css'] ?? '0.4cm'; ?>;} @bottom-left{content:none;} @bottom-center{content:none;} @bottom-right{content:none;} }
	html,body { background:#fff !important; margin:0 !important; padding:0 !important; }
	.noprint,.mo-footer,.mo-header,.mo-topbar,.mo-sidebar,.navbar,.sidebar,aside,nav,header,footer,.nola-action-card { display:none !important; }
	.nola-review-wrap { max-width:none !important; width:100% !important; margin:0 !important; padding:0 !important; }
	.nola-print-shell { border:none !important; box-shadow:none !important; border-radius:0 !important; margin:0 !important; padding:0 <?= $__pm['right_css']; ?> <?= $__pm['bottom_css']; ?> <?= $__pm['left_css']; ?> !important; }
}
</style>
<script type="text/javascript">
function moNolaTreePick(el, cls) {
	var list = document.querySelectorAll('.' + cls);
	for (var i = 0; i < list.length; i++) if (list[i] !== el) list[i].checked = false;
	moNolaTreeSync();
}
function moNolaTreeSync() {
	var mode = document.getElementById('mo-nola-dep-mode').value;
	var isAct = (mode === 'acting');
	document.getElementById('mo-nola-fwd-box').style.display = isAct ? 'none' : '';
	document.getElementById('mo-nola-act-box').style.display = isAct ? '' : 'none';
	document.getElementById('mo-nola-dir-wrap').style.display = isAct ? 'none' : '';
	document.getElementById('mo-nola-owner-note').style.display = isAct ? '' : 'none';
	var dirSel = document.getElementById('mo-nola-dir-sel');
	if (dirSel) dirSel.disabled = isAct;
}
function moNolaTreeCheck() {
	var mode = document.getElementById('mo-nola-dep-mode').value;
	if (mode === 'acting') {
		if (!document.querySelector('.mo-nola-act:checked')) { alert('กรุณาติ๊กเลือก อนุญาต หรือ ไม่อนุญาต'); return false; }
	} else {
		if (!document.querySelector('.mo-nola-fwd:checked')) { alert('กรุณาติ๊กเลือก เห็นควรอนุญาต หรือ ไม่เห็นควรอนุญาต'); return false; }
		var sel = document.getElementById('mo-nola-dir-sel');
		if (!sel || !sel.value) { alert('กรุณาเลือกผู้อำนวยการสำนักงาน'); return false; }
	}
	return true;
}
document.addEventListener('DOMContentLoaded', moNolaTreeSync);
</script>
<div class="nola-review-wrap">
	<div class="nola-toolbar noprint">
		<div class="small text-muted">คำขอยกเลิกวันลา #<?= $doc_id; ?></div>
		<div class="d-flex gap-2">
			<button type="button" class="btn btn-outline-secondary btn-sm px-3" onclick="history.back();">&larr; ย้อนกลับ</button>
			<button type="button" class="btn btn-primary btn-sm px-3" onclick="window.print();">พิมพ์เอกสาร</button>
		</div>
	</div>
	<div class="nola-print-shell">
		<div class="nola-doc-title">แบบใบขอยกเลิกวันลา</div>
		<div class="nola-body-text" style="text-align:right;margin-bottom:1mm;"><span class="nola-label">เขียนที่</span>&nbsp;&nbsp;<?= $esc(thainumDigit((string)($arr_n['address'] ?? '-'))); ?></div>
		<div class="nola-body-text" style="display:flex;width:100%;margin-bottom:2mm;"><div style="width:50%;"></div><div style="width:50%;"><span class="nola-label">วันที่</span>&nbsp;&nbsp;<?= $esc($fmt_thai_date($arr_n['date'] ?? '')); ?></div></div>
		<div class="nola-body-text" style="margin-bottom:1mm;"><span class="nola-label">เรื่อง</span>&nbsp;&nbsp;<?= $esc(thainumDigit((string)($arr_n['topic'] ?? 'ขอยกเลิกวันลา'))); ?></div>
		<div class="nola-body-text" style="margin-bottom:2mm;"><span class="nola-label">เรียน</span>&nbsp;&nbsp;ผู้อำนวยการ<?= $esc(WEB_TITLE); ?></div>
		<div class="nola-body-text">
			<p class="nola-indent">ตามที่ข้าพเจ้า&nbsp;<?= $esc($arr_n['name'] ?? '-'); ?>&nbsp;<span class="nola-label">ตำแหน่ง</span>&nbsp;<?= $esc(trim((string)($arr_n['position'] ?? '') . ' ' . (string)($arr_n['kom'] ?? ''))); ?>&nbsp;สังกัด&nbsp;<?= $esc(WEB_TITLE); ?>&nbsp;ได้รับอนุญาตให้ลา<?= $esc($la_word !== '' ? $la_word : '-'); ?>&nbsp;ตั้งแต่วันที่&nbsp;<?= $esc($fmt_thai_date($arr_n['date1'] ?? '')); ?>&nbsp;ถึงวันที่&nbsp;<?= $esc($fmt_thai_date($arr_n['date2'] ?? '')); ?>&nbsp;รวม&nbsp;<?= $esc($fmt_num($arr_n['numpoi'] ?? 0)); ?>&nbsp;วัน นั้น</p>
			<p class="nola-indent">เนื่องจาก&nbsp;<?= $esc($arr_n['reason'] ?? '-'); ?>&nbsp;จึงขอยกเลิกวันลา<?= $esc($la_word !== '' ? $la_word : '-'); ?>&nbsp;ตั้งแต่วันที่&nbsp;<?= $esc($fmt_thai_date($arr_n['date3'] ?? '')); ?>&nbsp;ถึงวันที่&nbsp;<?= $esc($fmt_thai_date($arr_n['date4'] ?? '')); ?>&nbsp;จำนวน&nbsp;<?= $esc($fmt_num($arr_n['tel'] ?? 0)); ?>&nbsp;วัน</p>
		</div>
		<div class="nola-body-text" style="padding:3mm 0 4mm;">
			<div style="display:flex;width:100%;"><div style="width:45%;"></div><div style="width:55%;text-align:center;">
				<div class="nola-label" style="margin-bottom:2mm;">ขอแสดงความนับถือ</div>
				<?php $__nola_app = function_exists('mo_doc_actor_info') ? mo_doc_actor_info('web_tkknola', $doc_id, 'applicant', $applicant_user) : array('name' => ($applicant_user['category_name'] ?? ($arr_n['name'] ?? '-')), 'posit' => ($applicant_user['posit'] ?? ''), 'laysen' => ($applicant_id > 0 && is_file('laysen/' . $applicant_id . '.jpg') ? ($applicant_id . '.jpg') : '')); ?>
				<?php if (!empty($__nola_app['laysen']) && is_file('laysen/' . $__nola_app['laysen'])): ?><div><img src="laysen/<?= $esc($__nola_app['laysen']); ?>" alt="" class="nola-sign-img"></div><?php endif; ?>
				<div>(<?= $esc($__nola_app['name'] !== '' ? $__nola_app['name'] : ($arr_n['name'] ?? '-')); ?>)</div>
				<?php if (!empty($__nola_app['posit'])): ?><div><?= $esc($__nola_app['posit']); ?></div><?php endif; ?>
			</div></div>
		</div>
		<?php if (!empty($comments)): ?>
		<div class="nola-body-text" style="border-top:1px solid #e2e8f0;padding-top:4mm;">
			<div class="nola-label" style="margin-bottom:2mm;"><u>ความเห็นผู้บังคับบัญชา</u></div>
			<?php foreach ($comments as $cmt):
				$actor = is_array($cmt['_actor'] ?? null) ? $cmt['_actor'] : array();
				$cl = trim((string)($actor['laysen'] ?? ''));
				if ($cl === '' && !empty($cmt['laysen1'])) $cl = intval($cmt['laysen1']) . '.jpg';
				$cd = !empty($cmt['post_date']) ? $clean_thai(ThaiTimeConvert($cmt['post_date'], '1', '')) : '';
			?>
				<div class="nola-comment-item">
					<?php if (!empty($cmt['detail'])): ?><div class="nola-label"><?= $esc(thainumDigit((string)$cmt['detail'])); ?></div><?php endif; ?>
					<?php if ($cl !== '' && is_file('laysen/' . $cl)): ?><div><img src="laysen/<?= $esc($cl); ?>" alt="" class="nola-sign-img"></div><?php endif; ?>
					<?php if (!empty($actor['name'])): ?><div class="nola-label">(<?= $esc($actor['name']); ?>)</div><?php endif; ?>
					<?php if (!empty($actor['posit'])): ?><div><?= $esc($actor['posit']); ?></div><?php endif; ?>
					<?php if ($cd !== ''): ?><div style="color:#1d4ed8;"><?= $esc(thainumDigit($cd)); ?></div><?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
		<?php endif; ?>
		<form name="myform" method="post" action="?name=tkknola&amp;file=readtree&amp;op=tkknola_edit&amp;action=edit&amp;id=<?= $doc_id; ?>" enctype="multipart/form-data" onsubmit="return moNolaTreeCheck()" class="noprint">
			<div class="nola-action-card">
				<div class="nola-action-title text-primary">การพิจารณารองผู้อำนวยการสำนักงาน</div>
				<div class="mb-3">
					<label for="mo-nola-dep-mode" class="form-label fw-semibold mb-1">รูปแบบการดำเนินการ</label>
					<select name="DEPUTY_MODE" id="mo-nola-dep-mode" class="form-select" onchange="moNolaTreeSync()">
						<option value="forward">1. เสนอ ผอ.สำนักงาน</option>
						<option value="acting">2. ปฏิบัติราชการแทน (อนุญาต / ไม่อนุญาต)</option>
					</select>
				</div>
				<div id="mo-nola-fwd-box" class="nola-pick-group">
					<label class="nola-pick-item"><input type="checkbox" name="OPINION" class="mo-nola-fwd" value="เห็นควรอนุญาต" onclick="moNolaTreePick(this,'mo-nola-fwd')"><span>เห็นควรอนุญาต</span></label>
					<label class="nola-pick-item"><input type="checkbox" name="OPINION" class="mo-nola-fwd" value="ไม่เห็นควรอนุญาต" onclick="moNolaTreePick(this,'mo-nola-fwd')"><span>ไม่เห็นควรอนุญาต</span></label>
				</div>
				<div id="mo-nola-act-box" class="nola-pick-group" style="display:none;">
					<label class="nola-pick-item"><input type="checkbox" name="ACTING_CMD" class="mo-nola-act" value="อนุญาต" onclick="moNolaTreePick(this,'mo-nola-act')"><span class="text-success">อนุญาต</span></label>
					<label class="nola-pick-item"><input type="checkbox" name="ACTING_CMD" class="mo-nola-act" value="ไม่อนุญาต" onclick="moNolaTreePick(this,'mo-nola-act')"><span class="text-danger">ไม่อนุญาต</span></label>
				</div>
				<div class="mb-3">
					<label for="DETAIL" class="form-label fw-semibold mb-1">ความเห็นเพิ่มเติม</label>
					<textarea cols="60" id="DETAIL" rows="3" class="ckeditor form-control" name="DETAIL"></textarea>
				</div>
				<div class="row g-2 align-items-end pt-2 border-top">
					<div class="col-12 col-md-7 text-start">
						<?php $mo_dir_target = mo_active_director_target($db); ?>
						<div id="mo-nola-dir-wrap">
							<?php if ($mo_dir_target['id'] > 0): ?>
								<input type="hidden" name="DIRECTOR_TARGET" id="mo-nola-dir-sel" value="<?= $mo_dir_target['is_acting'] ? '10' : '9'; ?>:<?= intval($mo_dir_target['id']); ?>">
								<div class="small">
									<span class="text-muted">จะเสนอไปยังผู้ปฏิบัติหน้าที่ปัจจุบันอัตโนมัติ:</span>
									<strong class="text-primary ms-1"><?= $esc($mo_dir_target['name']); ?></strong>
									<span class="badge rounded-pill ms-1 <?= $mo_dir_target['is_acting'] ? 'text-bg-warning' : 'text-bg-primary' ?>"><?= $esc($mo_dir_target['role_text']); ?></span>
								</div>
							<?php else: ?>
								<input type="hidden" name="DIRECTOR_TARGET" id="mo-nola-dir-sel" value="">
								<div class="text-danger small">ไม่พบข้อมูลผู้ปฏิบัติหน้าที่ ผอ./รักษาการ กรุณาตั้งค่าที่เมนูจัดการการปฏิบัติราชการ</div>
							<?php endif; ?>
						</div>
						<div id="mo-nola-owner-note" class="text-success fw-semibold" style="display:none;">↩️ ปฏิบัติราชการแทน — ส่งกลับเจ้าของเรื่องอัตโนมัติ</div>
					</div>
					<div class="col-12 col-md-5 text-md-end">
						<button type="submit" name="submit" class="btn btn-primary px-4 fw-semibold">บันทึกเอกสาร</button>
					</div>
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
}
?>
