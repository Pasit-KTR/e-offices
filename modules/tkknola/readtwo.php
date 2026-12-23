<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

$op     = trim((string)($_GET['op'] ?? ''));
$action = trim((string)($_GET['action'] ?? ''));
$doc_id = intval($_GET['id'] ?? 0);
$ProcessOutput = '';

if ($op === 'tkknola_edit' && $action === 'edit') {
	if (CheckLevelUser($_SESSION['user_user'], $op)) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
		$res_u = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$u_esc}' LIMIT 1");
		$arr_u = $res_u ? ($db->fetch($res_u) ?: array()) : array();
		$res_n = $db->select_query("SELECT * FROM " . TB_TKKNOLA . " WHERE id='{$doc_id}' LIMIT 1");
		$arr_n = $res_n ? ($db->fetch($res_n) ?: array()) : array();
		$db->closedb();

		$route_tgt = trim((string)($_POST['ROUTE_TARGET'] ?? ''));
		$post_cat  = trim((string)($_POST['CATEGORY'] ?? ''));
		$post_c1   = trim((string)($_POST['COMMENT1'] ?? ''));
		$opinion   = trim((string)($_POST['OPINION'] ?? ''));
		$raw_dtl   = trim((string)($_POST['DETAIL'] ?? ''));
		$plain_dtl = trim(strip_tags(str_replace('&nbsp;', ' ', $raw_dtl)));

		if ($route_tgt !== '' && strpos($route_tgt, ':') !== false) {
			list($rt_c1, $rt_cat) = explode(':', $route_tgt, 2);
			$rt_c1  = trim($rt_c1);
			$rt_cat = trim($rt_cat);
			if (in_array($rt_c1, array('7', '9', '10', 'ส่งคืน'), true) && $rt_cat !== '') {
				$post_c1  = $rt_c1;
				$post_cat = $rt_cat;
			}
		}
		if ($post_c1 === 'ส่งคืน' && $post_cat === '') {
			$post_cat = (string)intval($arr_n['cat'] ?? 0);
		}
		if ($doc_id <= 0 || $post_cat === '' || $post_c1 === '') {
			echo "<script language='javascript'>alert('กรุณาเลือกความเห็นและผู้รับให้ครบถ้วน');history.back();</script>";
			exit();
		}
		if ($post_c1 === 'ส่งคืน' && $plain_dtl === '') {
			echo "<script language='javascript'>alert('กรุณากรอกความคิดเห็นกรณีส่งคืนแก้ไข');history.back();</script>";
			exit();
		}

		$cmt_detail = $plain_dtl;
		if ($opinion !== '' && $post_c1 !== 'ส่งคืน') {
			$cmt_detail = ($plain_dtl !== '') ? ($opinion . ' — ' . $plain_dtl) : $opinion;
		}

		$FILES = $_FILES['filesw'] ?? null;
		if (!empty($FILES['tmp_name'])) {
			if (!empty($arr_n['full_text'])) @unlink(DATA_DIR . "/tkknola/" . $arr_n['full_text']);
			@copy($FILES['tmp_name'], DATA_DIR . "/tkknola/" . TIMESTAMP . "_" . $FILES['name']);
		}

		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$db->update_db(TB_TKKNOLA, array(
			"category"       => $post_cat,
			"comment1"       => htmlspecialchars($post_c1, ENT_QUOTES, 'UTF-8'),
			"namecom"        => htmlspecialchars((string)($arr_u['category_name'] ?? ''), ENT_QUOTES, 'UTF-8'),
			"update_date"    => "" . TIMESTAMP . "",
			"enable_comment" => "1"
		), " id='{$doc_id}' ");

		$db->add_db(TB_TKKNOLA_COMMENT, array(
			"tkknola_id" => "{$doc_id}",
			"detail"     => $cmt_detail,
			"work"       => "",
			"comment1"   => ($post_c1 === 'ส่งคืน') ? 'ส่งคืน' : '',
			"laysen1"    => (string)intval($arr_u['id'] ?? 0),
			"post_date"  => "" . TIMESTAMP . ""
		));
		$db->closedb();

		$next_url = '?name=tkknola&op=tkknola_read&category=' . intval($arr_u['id'] ?? 0);
		if (function_exists('mo_ui_result_card')) {
			mo_ui_result_card('บันทึกความเห็นและเสนอคำขอยกเลิกวันลาเรียบร้อยแล้ว', $next_url, 'success', 1);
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

			$deputy_list = array();
			$q_dep = $db->select_query("SELECT id, category_name FROM " . TB_user . " WHERE work='3' AND odpr!='D2' AND status='1' ORDER BY " . $user_ord_sql);
			while ($q_dep && ($r = $db->fetch($q_dep))) $deputy_list[] = $r;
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
function moNolaTwoPick(el) {
	var list = document.querySelectorAll('.mo-nola-op');
	for (var i = 0; i < list.length; i++) if (list[i] !== el) list[i].checked = false;
}
function moNolaTwoCheck() {
	var rt = document.getElementById('mo-nola-route');
	if (!rt || !rt.value) { alert('กรุณาเลือกผู้รับเพื่อเสนอต่อ'); if (rt) rt.focus(); return false; }
	if (rt.value.indexOf('ส่งคืน:') !== 0) {
		var op = document.querySelector('.mo-nola-op:checked');
		if (!op) { alert('กรุณาติ๊กเลือก เห็นควรอนุญาต หรือ ไม่เห็นควรอนุญาต'); return false; }
	}
	return true;
}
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
		<form name="myform" method="post" action="?name=tkknola&amp;file=readtwo&amp;op=tkknola_edit&amp;action=edit&amp;id=<?= $doc_id; ?>" enctype="multipart/form-data" onsubmit="return moNolaTwoCheck()" class="noprint">
			<div class="nola-action-card">
				<div class="nola-action-title text-primary">การพิจารณาผู้อำนวยการกลุ่ม</div>
				<div class="nola-pick-group">
					<label class="nola-pick-item"><input type="checkbox" name="OPINION" class="mo-nola-op" value="เห็นควรอนุญาต" onclick="moNolaTwoPick(this)"><span>เห็นควรอนุญาต</span></label>
					<label class="nola-pick-item"><input type="checkbox" name="OPINION" class="mo-nola-op" value="ไม่เห็นควรอนุญาต" onclick="moNolaTwoPick(this)"><span>ไม่เห็นควรอนุญาต</span></label>
				</div>
				<div class="mb-3">
					<label for="DETAIL" class="form-label fw-semibold mb-1">ความเห็นเพิ่มเติม (ถ้ามี)</label>
					<textarea cols="60" id="DETAIL" rows="3" class="ckeditor form-control" name="DETAIL"></textarea>
				</div>
				<div class="row g-2 align-items-end pt-2 border-top">
					<div class="col-12 col-md-7 text-start">
						<label for="mo-nola-route" class="form-label fw-semibold text-secondary mb-1">เลือกเสนอต่อ <span class="text-danger">*</span></label>
						<select name="ROUTE_TARGET" id="mo-nola-route" class="form-select" required>
							<option value="">-- เลือกเสนอ ผอ.สำนักงาน / รอง ผอ. / ส่งคืน --</option>
							<?php $mo_dir_target = mo_active_director_target($db); ?>
							<?php if ($mo_dir_target['id'] > 0): ?>
							<optgroup label="ผู้อำนวยการสำนักงาน / รักษาการ (อัตโนมัติ)">
								<option value="<?= $mo_dir_target['is_acting'] ? '10' : '9'; ?>:<?= intval($mo_dir_target['id']); ?>">ผอ.สำนักงาน / รักษาการ — <?= $esc($mo_dir_target['name'] . ' (' . $mo_dir_target['role_text'] . ')'); ?></option>
							</optgroup>
							<?php endif; ?>
							<?php if (!empty($deputy_list)): ?>
							<optgroup label="รองผู้อำนวยการสำนักงาน">
								<?php foreach ($deputy_list as $dp): ?>
									<option value="7:<?= intval($dp['id']); ?>">รอง ผอ. — <?= $esc(trim((string)$dp['category_name'])); ?></option>
								<?php endforeach; ?>
							</optgroup>
							<?php endif; ?>
							<optgroup label="ส่งคืนแก้ไข">
								<option value="ส่งคืน:<?= $applicant_id; ?>">ส่งคืนเจ้าของเรื่องเพื่อแก้ไข</option>
							</optgroup>
						</select>
					</div>
					<div class="col-12 col-md-5 text-md-end">
						<button type="submit" name="submit" class="btn btn-primary px-4 fw-semibold">บันทึกความเห็นและเสนอต่อ</button>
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
