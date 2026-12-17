<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<script type="text/javascript">
function moGetReadtwoDetail() {
	if (window.CKEDITOR && CKEDITOR.instances && CKEDITOR.instances.DETAIL) {
		return String(CKEDITOR.instances.DETAIL.getData() || '').replace(/<[^>]*>/g, '').replace(/&nbsp;/gi, ' ').trim();
	}
	var ta = document.getElementById('DETAIL');
	return ta ? String(ta.value || '').trim() : '';
}

function moPickRadioCheckbox(el, groupClass) {
	var list = document.querySelectorAll('.' + groupClass);
	for (var i = 0; i < list.length; i++) {
		if (list[i] !== el) list[i].checked = false;
	}
	moSyncReadtwoState();
}

function moSyncReadtwoState() {
	var modeSel = document.getElementById('mo-deputy-mode');
	if (!modeSel) return;

	var mode = modeSel.value;
	var boxFwd = document.getElementById('mo-deputy-pick-forward');
	var boxAct = document.getElementById('mo-deputy-pick-acting');
	var dirWrap = document.getElementById('mo-director-select-wrap');
	var ownerNote = document.getElementById('mo-owner-return-note');
	var reqNote = document.getElementById('mo-detail-req-note');
	var btn = document.getElementById('mo-btn-save-readtwo');

	var isActing = (mode === 'acting');
	if (boxFwd) boxFwd.style.display = isActing ? 'none' : '';
	if (boxAct) boxAct.style.display = isActing ? '' : 'none';
	if (dirWrap) dirWrap.style.display = isActing ? 'none' : '';
	if (ownerNote) ownerNote.style.display = isActing ? '' : 'none';

	var fwdInputs = boxFwd ? boxFwd.querySelectorAll('input[type="checkbox"]') : [];
	var actInputs = boxAct ? boxAct.querySelectorAll('input[type="checkbox"]') : [];
	for (var i = 0; i < fwdInputs.length; i++) {
		fwdInputs[i].disabled = isActing;
		if (isActing) fwdInputs[i].checked = false;
	}
	for (var j = 0; j < actInputs.length; j++) {
		actInputs[j].disabled = !isActing;
		if (!isActing) actInputs[j].checked = false;
	}

	var dirSel = document.getElementById('mo-director-select');
	if (dirSel) dirSel.disabled = isActing;

	var denyChk = document.getElementById('chk-act-deny');
	var isDeny = isActing && !!(denyChk && denyChk.checked);
	if (reqNote) reqNote.style.display = isDeny ? '' : 'none';
	if (btn) {
		btn.textContent = isActing ? 'บันทึกคำสั่ง (ปฏิบัติราชการแทน)' : 'บันทึกความเห็นและเสนอ ผอ.สำนักงาน / รักษาการ';
	}
}

function checkregis() {
	var stageEl = document.getElementById('mo-review-stage');
	var stage = stageEl ? stageEl.value : '';

	if (stage === 'group_dir') {
		var opChk = document.querySelectorAll('.mo-gd-opinion:checked');
		if (!opChk || opChk.length === 0) {
			alert('กรุณาติ๊กเลือก เห็นควรอนุญาต หรือ ไม่เห็นควรอนุญาต');
			return false;
		}
		var rtSel = document.getElementById('mo-route-target');
		if (!rtSel || !rtSel.value) {
			alert('กรุณาเลือกผู้รับเพื่อเสนอ (ผอ.สำนักงาน / รอง ผอ. / รักษาการ)');
			if (rtSel) rtSel.focus();
			return false;
		}
		return true;
	}

	if (stage === 'deputy') {
		var modeSel = document.getElementById('mo-deputy-mode');
		var mode = modeSel ? modeSel.value : 'forward';
		if (mode === 'acting') {
			var actChk = document.querySelectorAll('.mo-dep-acting:checked');
			if (!actChk || actChk.length === 0) {
				alert('กรุณาติ๊กเลือก อนุญาต หรือ ไม่อนุญาต');
				return false;
			}
			var denyChk = document.getElementById('chk-act-deny');
			if (denyChk && denyChk.checked && moGetReadtwoDetail() === '') {
				alert('กรุณากรอกความเห็นเพิ่มเติมกรณีไม่อนุญาต');
				var ta = document.getElementById('DETAIL');
				if (ta) ta.focus();
				return false;
			}
			return true;
		} else {
			var fwdChk = document.querySelectorAll('.mo-dep-forward:checked');
			if (!fwdChk || fwdChk.length === 0) {
				alert('กรุณาติ๊กเลือก เห็นควรอนุญาต หรือ ไม่เห็นควรอนุญาต');
				return false;
			}
			var dirSel = document.getElementById('mo-director-select');
			if (!dirSel || !dirSel.value) {
				alert('กรุณาเลือกผู้อำนวยการสำนักงาน');
				if (dirSel) dirSel.focus();
				return false;
			}
			return true;
		}
	}

	return true;
}

document.addEventListener('DOMContentLoaded', function () {
	moSyncReadtwoState();
});
</script>
<?php
$ProcessOutput = '';
if ($_GET['op'] == "tkk6_edit" && $_GET['action'] == "edit") {
	if (CheckLevelUser($_SESSION['user_user'], $_GET['op'])) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='" . $_SESSION['user_user'] . "' ");
		$arr['user'] = $db->fetch($res['user']);
		$res['tkk6'] = $db->select_query("SELECT * FROM " . TB_TKK6 . " WHERE id='" . $_GET['id'] . "' ");
		$arr['tkk6'] = $db->fetch($res['tkk6']);
		$db->closedb();

		$FILES = $_FILES['filesw'] ?? null;
		$review_stage = trim((string)($_POST['REVIEW_STAGE'] ?? ''));
		$deputy_mode  = trim((string)($_POST['DEPUTY_MODE'] ?? 'forward'));
		$opinion_val  = trim((string)($_POST['OPINION'] ?? ''));
		$raw_detail   = trim((string)($_POST['DETAIL'] ?? ''));
		$plain_detail = trim(strip_tags(str_replace('&nbsp;', ' ', $raw_detail)));

		$next_cat  = trim((string)($_POST['CATEGORY'] ?? ''));
		$next_c1   = trim((string)($_POST['COMMENT1'] ?? ''));
		$cmt_c1    = '';
		$cmt_work  = trim((string)($_POST['WORK'] ?? ''));
		$cmt_detail = $raw_detail;

		if ($review_stage === 'group_dir') {
			$route_target = trim((string)($_POST['ROUTE_TARGET'] ?? ''));
			if ($route_target !== '' && strpos($route_target, ':') !== false) {
				list($rt_c1, $rt_cat) = explode(':', $route_target, 2);
				$rt_c1  = trim($rt_c1);
				$rt_cat = trim($rt_cat);
				if (in_array($rt_c1, array('7', '9'), true) && $rt_cat !== '') {
					$next_c1  = $rt_c1;
					$next_cat = $rt_cat;
				}
			}
			if ($opinion_val !== '') {
				$cmt_detail = ($plain_detail !== '') ? ($opinion_val . ' — ' . $plain_detail) : $opinion_val;
			}
			$cmt_work = '';
		} elseif ($review_stage === 'deputy') {
			if ($deputy_mode === 'acting') {
				$act_cmd = trim((string)($_POST['ACTING_CMD'] ?? ''));
				if (!in_array($act_cmd, array('อนุญาต', 'ไม่อนุญาต'), true)) {
					echo "<script language='javascript'>alert('กรุณาติ๊กเลือก อนุญาต หรือ ไม่อนุญาต');history.back();</script>";
					exit();
				}
				if ($act_cmd === 'ไม่อนุญาต' && $plain_detail === '') {
					echo "<script language='javascript'>alert('กรุณากรอกความเห็นเพิ่มเติมกรณีไม่อนุญาต');history.back();</script>";
					exit();
				}
				$next_cat   = (string)intval($arr['tkk6']['cat'] ?? 0);
				$next_c1    = $act_cmd;
				$cmt_c1     = $act_cmd;
				$cmt_work   = '1';
				$cmt_detail = $plain_detail;
			} else {
				$next_c1  = '9';
				$next_cat = trim((string)($_POST['DIRECTOR_ID'] ?? $next_cat));
				if ($opinion_val !== '') {
					$cmt_detail = ($plain_detail !== '') ? ($opinion_val . ' — ' . $plain_detail) : $opinion_val;
				}
				$cmt_work = '3';
			}
		}

		if ($next_cat === '' || $next_c1 === '') {
			echo "<script language='javascript'>alert('กรุณากรอกข้อมูลและเลือกผู้รับให้ครบถ้วน');</script>";
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}

		if (!empty($FILES['tmp_name'])) {
			@unlink("tkk6/" . $arr['tkk6']['full_text']);
			if (!@copy($FILES['tmp_name'], "tkk6/" . TIMESTAMP . "_" . $FILES['name'])) {
				print "<center><font color='red'>เกิดความผิดพลาด ไม่สามารถ UpLoad ไฟล์ {$FILES['name']} ได้</font></center><br>";
			}
		}

		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$db->update_db(TB_TKK6, array(
			"category"       => $next_cat,
			"comment1"       => htmlspecialchars($next_c1, ENT_QUOTES, 'UTF-8'),
			"namecom"        => htmlspecialchars((string)($_POST['NAMECOM'] ?? ($arr['user']['category_name'] ?? '')), ENT_QUOTES, 'UTF-8'),
			"update_date"    => "" . TIMESTAMP . "",
			"enable_comment" => "1"
		), " id=" . intval($_GET['id']) . " ");
		$db->closedb();

		$_GET['id'] = intval($_GET['id']);
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$cmt_row_data = array(
			"tkk6_id"   => "$_GET[id]",
			"detail"    => $cmt_detail,
			"work"      => $cmt_work,
			"laysen1"   => "" . htmlspecialchars((string)($_POST['LAYSEN1'] ?? ($arr['user']['id'] ?? '')), ENT_QUOTES, 'UTF-8') . "",
			"post_date" => "" . TIMESTAMP . ""
		);
		if ($cmt_c1 !== '') {
			$cmt_row_data['comment1'] = $cmt_c1;
		}
		$db->add_db(TB_TKK6_COMMENT, $cmt_row_data);
		$db->closedb();

		$ProcessOutput .= "<BR><BR><CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการผ่านหนังสือ เรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=tkk6&op=tkk6_read&category=" . $arr['user']['id'] . "\">";
		$ProcessOutput .= "</CENTER><BR><BR>";
	} else {
		$ProcessOutput = $PermissionFalse;
	}
	echo $ProcessOutput;
} else if ($_GET['op'] == "tkk6_edit") {
	if (CheckLevelUser($_SESSION['user_user'], $_GET['op'])) {
		$doc_id = intval($_GET['id'] ?? 0);
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);

		$res_cu = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='" . $_SESSION['user_user'] . "' ");
		$current_user = $res_cu ? $db->fetch($res_cu) : false;

		$res_yl = $db->select_query("SELECT * FROM " . TB_YEARLA_CAT . " ORDER BY id ");
		$arr_yearla = $res_yl ? $db->fetch($res_yl) : false;
		$yearla_val = trim((string)($arr_yearla['name'] ?? ''));

		$res_t = $db->select_query("SELECT * FROM " . TB_TKK6 . " WHERE id='" . $doc_id . "' ");
		$arr_tkk6 = $res_t ? $db->fetch($res_t) : false;

		if (!$arr_tkk6 || empty($arr_tkk6['id'])) {
			$db->closedb();
			echo "<BR><BR><BR><BR><CENTER><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\"><BR><BR><B>ไม่มีเรื่อง</B></CENTER><BR><BR><BR><BR>";
		} else {
			mysql_query("UPDATE " . TB_TKK6 . " SET pageview = pageview+1 WHERE id = '" . $doc_id . "' ") or sql_error("db-query", mysql_error());

			$applicant_id = intval($arr_tkk6['cat'] ?? 0);
			$res_app = $db->select_query("SELECT * FROM " . TB_user . " WHERE id='" . $applicant_id . "' ");
			$applicant_user = $res_app ? $db->fetch($res_app) : false;

			if ($yearla_val === '') {
				$yearla_val = trim((string)($arr_tkk6['yearla'] ?? ''));
			}
			$uid_sql = intval($applicant_user['id'] ?? $applicant_id);
			$yl_esc  = mysql_real_escape_string($yearla_val);
			$la_type = trim((string)($arr_tkk6['la'] ?? ''));
			$la_word = preg_replace('/^ลา/u', '', $la_type);

			$last_leave = false;
			if ($uid_sql > 0 && $la_type !== '') {
				$la1 = mysql_real_escape_string($la_type);
				$la2 = mysql_real_escape_string($la_word);
				$la3 = mysql_real_escape_string('ลา' . $la_word);
				$res_last = $db->select_query(
					"SELECT date1, date2, numpoi FROM " . TB_TKK6 .
					" WHERE cat='{$uid_sql}' AND yearla='{$yl_esc}' AND la IN ('{$la1}','{$la2}','{$la3}') AND id<'{$doc_id}' ORDER BY id DESC LIMIT 1"
				);
				$last_leave = $res_last ? $db->fetch($res_last) : false;
			}

			$sum_leave = function ($name, $op_cmp) use ($uid_sql, $yl_esc, $doc_id) {
				$n1 = mysql_real_escape_string($name);
				$n2 = mysql_real_escape_string('ลา' . $name);
				$sql = "SELECT COALESCE(SUM(numpoi),0) AS tt FROM web_tkk6 WHERE cat='{$uid_sql}' AND yearla='{$yl_esc}' AND la IN ('{$n1}','{$n2}') AND id{$op_cmp}'{$doc_id}'";
				$q = mysql_query($sql);
				$r = $q ? mysql_fetch_array($q) : false;
				return (float)($r['tt'] ?? 0);
			};

			$review_stats = array(
				'poi'   => $sum_leave('ป่วย', '<'),
				'poi1'  => $sum_leave('ป่วย', '='),
				'kit'   => $sum_leave('กิจส่วนตัว', '<'),
				'kit1'  => $sum_leave('กิจส่วนตัว', '='),
				'klod'  => $sum_leave('คลอดบุตร', '<'),
				'klod1' => $sum_leave('คลอดบุตร', '='),
			);

			$checker_id = intval($arr_tkk6['laysen2'] ?? 0);
			$res_chk = $checker_id > 0 ? $db->select_query("SELECT * FROM " . TB_user . " WHERE id='" . $checker_id . "' ") : false;
			$checker_user = $res_chk ? $db->fetch($res_chk) : false;

			$review_comments = array();
			if (!empty($arr_tkk6['enable_comment'])) {
				$res_c = $db->select_query("SELECT * FROM " . TB_TKK6_COMMENT . " WHERE tkk6_id='" . intval($arr_tkk6['id']) . "' ORDER BY id ");
				while ($res_c && ($cmt_row = $db->fetch($res_c))) {
					$c_uid = intval($cmt_row['laysen1'] ?? 0);
					$c_user = false;
					if ($c_uid > 0) {
						$res_cu2 = $db->select_query("SELECT * FROM " . TB_user . " WHERE id='" . $c_uid . "' ");
						$c_user = $res_cu2 ? $db->fetch($res_cu2) : false;
					}
					$cmt_row['_actor'] = mo_comment_actor_info('web_tkk6_comment', $cmt_row, $c_user);
					$review_comments[] = $cmt_row;
				}
			}

			$user_ord_sql = function_exists('mo_user_order_sql') ? mo_user_order_sql('', true) : 'id ASC';

			$deputy_list = array();
			$res_dep = $db->select_query("SELECT id, category_name FROM " . TB_user . " WHERE work='3' AND status='1' ORDER BY " . $user_ord_sql);
			while ($res_dep && ($r_dep = $db->fetch($res_dep))) $deputy_list[] = $r_dep;

			$director_list = array();
			$res_dir = $db->select_query("SELECT id, category_name, work, odpr FROM " . TB_user . " WHERE (work='2' AND status='1') OR (odpr='D2' AND status='1') ORDER BY work ASC, " . $user_ord_sql);
			while ($res_dir && ($r_dir = $db->fetch($res_dir))) $director_list[] = $r_dir;
			if (count($director_list) > 1) {
				$cur_uid_f = intval($current_user['id'] ?? 0);
				$filtered_dirs = array_values(array_filter($director_list, function ($d) use ($cur_uid_f) {
					return intval($d['id'] ?? 0) !== $cur_uid_f;
				}));
				if (!empty($filtered_dirs)) {
					$director_list = $filtered_dirs;
				}
			}

			$cur_c1_val = trim((string)($arr_tkk6['comment1'] ?? ''));
			$is_deputy_stage = ($cur_c1_val === '7' || ($cur_c1_val === '' && (string)($current_user['work'] ?? '') === '3'));
			$review_stage_val = $is_deputy_stage ? 'deputy' : 'group_dir';

			$db->closedb();

			ob_start();
			?>
			<style type="text/css">
			.tkk6-action-card.mo-readtwo-card,
			.tkk6-action-card.mo-readtwo-card .tkk6-action-title,
			.tkk6-action-card.mo-readtwo-card label,
			.tkk6-action-card.mo-readtwo-card .tkk6-pick-item,
			.tkk6-action-card.mo-readtwo-card select,
			.tkk6-action-card.mo-readtwo-card textarea,
			.tkk6-action-card.mo-readtwo-card button,
			.tkk6-action-card.mo-readtwo-card .mo-readtwo-note {
				font-size: 16pt !important;
				line-height: 1.35 !important;
			}
			.tkk6-action-card.mo-readtwo-card .tkk6-pick-item input[type="checkbox"] {
				width: 18px;
				height: 18px;
			}
			.tkk6-action-card.mo-readtwo-card select.form-select {
				padding-top: 4px;
				padding-bottom: 4px;
			}
			</style>
			<form name="myform" method="post" action="?name=tkk6&file=readtwo&op=tkk6_edit&action=edit&id=<?= $doc_id; ?>" enctype="multipart/form-data" onsubmit="return checkregis()">
				<input type="hidden" name="REVIEW_STAGE" id="mo-review-stage" value="<?= htmlspecialchars($review_stage_val, ENT_QUOTES, 'UTF-8'); ?>">
				<div class="tkk6-action-card mo-readtwo-card">
					<?php if ($is_deputy_stage): ?>
						<div class="tkk6-action-title text-primary">การพิจารณารองผู้อำนวยการสำนักงาน</div>

						<!-- ดรอปดาวน์เลือกโหมดการทำงานของ รอง ผอ. -->
						<div class="mb-3">
							<label for="mo-deputy-mode" class="form-label fw-semibold mb-1">รูปแบบการดำเนินการ</label>
							<select name="DEPUTY_MODE" id="mo-deputy-mode" class="form-select" onchange="moSyncReadtwoState()">
								<option value="forward">1. เสนอ ผอ.สำนักงาน / รักษาการ</option>
								<option value="acting">2. ปฏิบัติราชการแทน (อนุญาต / ไม่อนุญาต)</option>
							</select>
						</div>

						<!-- โหมด 1: เสนอ ผอ.สำนักงาน (เห็นควรอนุญาต / ไม่เห็นควรอนุญาต) -->
						<div id="mo-deputy-pick-forward" class="tkk6-pick-group">
							<label class="tkk6-pick-item">
								<input type="checkbox" name="OPINION" class="mo-dep-forward" value="เห็นควรอนุญาต" onclick="moPickRadioCheckbox(this, 'mo-dep-forward')">
								<span>เห็นควรอนุญาต</span>
							</label>
							<label class="tkk6-pick-item">
								<input type="checkbox" name="OPINION" class="mo-dep-forward" value="ไม่เห็นควรอนุญาต" onclick="moPickRadioCheckbox(this, 'mo-dep-forward')">
								<span>ไม่เห็นควรอนุญาต</span>
							</label>
						</div>

						<!-- โหมด 2: ปฏิบัติราชการแทน (อนุญาต / ไม่อนุญาต) -->
						<div id="mo-deputy-pick-acting" class="tkk6-pick-group" style="display:none;">
							<label class="tkk6-pick-item">
								<input type="checkbox" name="ACTING_CMD" id="chk-act-allow" class="mo-dep-acting" value="อนุญาต" onclick="moPickRadioCheckbox(this, 'mo-dep-acting')" disabled>
								<span class="text-success">อนุญาต</span>
							</label>
							<label class="tkk6-pick-item">
								<input type="checkbox" name="ACTING_CMD" id="chk-act-deny" class="mo-dep-acting" value="ไม่อนุญาต" onclick="moPickRadioCheckbox(this, 'mo-dep-acting')" disabled>
								<span class="text-danger">ไม่อนุญาต</span>
							</label>
						</div>

						<div class="mb-3">
							<label for="DETAIL" class="form-label fw-semibold mb-1">
								ความเห็นเพิ่มเติม
								<span id="mo-detail-req-note" style="display:none;color:#dc2626;font-weight:bold;">* (บังคับกรอกกรณีไม่อนุญาต)</span>
							</label>
							<textarea cols="60" id="DETAIL" rows="3" class="ckeditor form-control" name="DETAIL"></textarea>
						</div>

						<div class="row g-2 align-items-end pt-2 border-top">
							<div class="col-12 col-md-7 text-start">
								<div id="mo-director-select-wrap">
									<label for="mo-director-select" class="form-label fw-semibold text-secondary mb-1">เสนอผู้อำนวยการสำนักงาน / รักษาการ <span class="text-danger">*</span></label>
									<select name="DIRECTOR_ID" id="mo-director-select" class="form-select">
										<?php if (count($director_list) !== 1): ?>
											<option value="">-- เลือกผู้อำนวยการสำนักงาน / รักษาการ --</option>
										<?php endif; ?>
										<?php foreach ($director_list as $idx => $dr):
											$is_act = ((string)($dr['work'] ?? '') !== '2' && (string)($dr['odpr'] ?? '') === 'D2');
											$dr_prefix = $is_act ? 'รักษาการ ผอ.สำนักงาน' : 'ผอ.สำนักงาน';
										?>
											<option value="<?= intval($dr['id']); ?>" <?= (count($director_list) === 1 && $idx === 0) ? 'selected' : '' ?>>
												<?= $dr_prefix; ?> — <?= htmlspecialchars(trim((string)$dr['category_name']), ENT_QUOTES, 'UTF-8'); ?>
											</option>
										<?php endforeach; ?>
									</select>
								</div>
								<div id="mo-owner-return-note" class="mo-readtwo-note text-success fw-semibold" style="display:none;">
									↩️ ปฏิบัติราชการแทน — ระบบจะส่งผลการพิจารณากลับไปยังเจ้าของเรื่องโดยอัตโนมัติ
								</div>
							</div>
							<div class="col-12 col-md-5 text-md-end">
								<button type="submit" id="mo-btn-save-readtwo" name="submit" class="btn btn-primary px-4 fw-semibold">บันทึกความเห็นและเสนอ ผอ.สำนักงาน / รักษาการ</button>
							</div>
						</div>
					<?php else: ?>
						<div class="tkk6-action-title text-primary">การพิจารณาผู้อำนวยการกลุ่ม</div>

						<div class="tkk6-pick-group">
							<label class="tkk6-pick-item">
								<input type="checkbox" name="OPINION" class="mo-gd-opinion" value="เห็นควรอนุญาต" onclick="moPickRadioCheckbox(this, 'mo-gd-opinion')">
								<span>เห็นควรอนุญาต</span>
							</label>
							<label class="tkk6-pick-item">
								<input type="checkbox" name="OPINION" class="mo-gd-opinion" value="ไม่เห็นควรอนุญาต" onclick="moPickRadioCheckbox(this, 'mo-gd-opinion')">
								<span>ไม่เห็นควรอนุญาต</span>
							</label>
						</div>

						<div class="mb-3">
							<label for="DETAIL" class="form-label fw-semibold mb-1">ความเห็นเพิ่มเติม (ถ้ามี)</label>
							<textarea cols="60" id="DETAIL" rows="3" class="ckeditor form-control" name="DETAIL"></textarea>
						</div>

						<!-- ด้านซ้ายล่าง: ดรอปดาวน์เลือกเสนอได้ 2 ตำแหน่ง (ผอ.สำนักงาน และ รอง ผอ.) -->
						<div class="row g-2 align-items-end pt-2 border-top">
							<div class="col-12 col-md-7 text-start">
								<label for="mo-route-target" class="form-label fw-semibold text-secondary mb-1">เลือกเสนอต่อ <span class="text-danger">*</span></label>
								<select name="ROUTE_TARGET" id="mo-route-target" class="form-select" required>
									<option value="">-- เลือกเสนอ ผอ.สำนักงาน / รอง ผอ. / รักษาการ --</option>
									<?php if (!empty($director_list)): ?>
									<optgroup label="ผู้อำนวยการสำนักงาน / รักษาการ">
										<?php foreach ($director_list as $dr):
											$is_act = ((string)($dr['work'] ?? '') !== '2' && (string)($dr['odpr'] ?? '') === 'D2');
											$dr_prefix = $is_act ? 'รักษาการ ผอ.สำนักงาน' : 'ผอ.สำนักงาน';
										?>
											<option value="9:<?= intval($dr['id']); ?>"><?= $dr_prefix; ?> — <?= htmlspecialchars(trim((string)$dr['category_name']), ENT_QUOTES, 'UTF-8'); ?></option>
										<?php endforeach; ?>
									</optgroup>
									<?php endif; ?>
									<?php if (!empty($deputy_list)): ?>
									<optgroup label="รองผู้อำนวยการสำนักงาน">
										<?php foreach ($deputy_list as $dp): ?>
											<option value="7:<?= intval($dp['id']); ?>">รอง ผอ. — <?= htmlspecialchars(trim((string)$dp['category_name']), ENT_QUOTES, 'UTF-8'); ?></option>
										<?php endforeach; ?>
									</optgroup>
									<?php endif; ?>
								</select>
							</div>
							<div class="col-12 col-md-5 text-md-end">
								<button type="submit" name="submit" class="btn btn-primary px-4 fw-semibold">บันทึกความเห็นและเสนอต่อ</button>
							</div>
						</div>
					<?php endif; ?>

					<input type="hidden" name="LAYSEN1" value="<?= intval($current_user['id'] ?? 0); ?>">
					<input type="hidden" name="NAMECOM" value="<?= htmlspecialchars((string)($current_user['category_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
				</div>
			</form>
			<?php
			$review_action_html = ob_get_clean();

			$review_mode       = 'general';
			$review_doc_id     = $doc_id;
			$review_tkk6       = $arr_tkk6;
			$review_applicant  = $applicant_user;
			$review_yearla     = $yearla_val;
			$review_category   = false;
			$review_last_leave = $last_leave;
			$review_checker    = $checker_user;
			$review_delegate   = false;
			$review_attach_url = !empty($arr_tkk6['full_text']) ? ('data/tkk6/' . $arr_tkk6['full_text']) : '';

			include __DIR__ . '/_leave_review_doc.tpl.php';
		}
	} else {
		$ProcessOutput = $PermissionFalse;
		echo $ProcessOutput;
	}
} else if ($_GET['op'] == "tkk6_del" && $_GET['action'] == "multidel") {
	if (CheckLevelUser($_SESSION['user_user'], $_GET['op'])) {
		foreach ((array)($_POST['list'] ?? []) as $key => $value) {
			$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
			$res['tkk6'] = $db->select_query("SELECT * FROM " . TB_TKK6 . " WHERE id='" . $value . "' ");
			$arr['tkk6'] = $db->fetch($res['tkk6']);
			$db->del(TB_TKK6, " id='" . $value . "' ");
			@unlink("tkk6data/" . $arr['tkk6']['post_date'] . ".txt");
			@unlink("tkk6icon/" . $arr['tkk6']['post_date'] . ".jpg");
			@unlink("tkk6/" . $arr['tkk6']['full_text']);
			$db->closedb();
		}
		$ProcessOutput .= "<BR><BR><CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=user&file=tkk6\"><B>กลับหน้า จัดการ</B></A></CENTER><BR><BR>";
	} else {
		$ProcessOutput = $PermissionFalse;
	}
	echo $ProcessOutput;
} else if ($_GET['op'] == "tkk6_del") {
	if (CheckLevelUser($_SESSION['user_user'], $_GET['op'])) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$res['tkk6'] = $db->select_query("SELECT * FROM " . TB_TKK6 . " WHERE id='" . $_GET['id'] . "' ");
		$arr['tkk6'] = $db->fetch($res['tkk6']);
		$db->del(TB_TKK6, " id='" . $_GET['id'] . "' ");
		@unlink("tkk6data/" . $arr['tkk6']['post_date'] . ".txt");
		@unlink("tkk6icon/" . $arr['tkk6']['post_date'] . ".jpg");
		@unlink("tkk6/" . $arr['tkk6']['full_text']);
		$db->closedb();
		$ProcessOutput .= "<BR><BR><CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=tkk6\"><B>กลับหน้า จัดการขุมความรู้</B></A></CENTER><BR><BR>";
	} else {
		$ProcessOutput = $PermissionFalse;
	}
	echo $ProcessOutput;
}
?>
