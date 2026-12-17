<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<script language="JavaScript">
function moGetDetailText() {
	if (window.CKEDITOR && CKEDITOR.instances && CKEDITOR.instances.DETAIL) {
		return String(CKEDITOR.instances.DETAIL.getData() || '').replace(/<[^>]*>/g, '').replace(/&nbsp;/gi, ' ').trim();
	}
	var ta = document.getElementById('DETAIL');
	return ta ? String(ta.value || '').trim() : '';
}

function moSyncOdState() {
	var chk1 = document.getElementById('chk1');
	var chk2 = document.getElementById('chk2');
	var chk3 = document.getElementById('chk3');
	var chk4 = document.getElementById('chk4');
	var autoCat = document.getElementById('mo-auto-cat');
	var g3 = document.getElementById('group3');
	var reqNote = document.getElementById('mo-detail-req-note');
	var btn = document.getElementById('btn_save_od');

	var isDirectOwner = (chk1 && chk1.checked) || (chk2 && chk2.checked) || (chk4 && chk4.checked);
	var isSendDirector = !!(chk3 && chk3.checked);

	if (autoCat) {
		autoCat.disabled = !isDirectOwner;
	}
	if (g3) {
		g3.style.display = isSendDirector ? '' : 'none';
		if (!isSendDirector) {
			var radios = g3.querySelectorAll('input[type="radio"][name="CATEGORY"]');
			for (var i = 0; i < radios.length; i++) radios[i].checked = false;
		}
	}

	var isDeny = !!(chk2 && chk2.checked);
	var detailOk = !isDeny || moGetDetailText() !== '';
	if (reqNote) {
		reqNote.style.display = isDeny ? '' : 'none';
	}
	if (btn) {
		btn.disabled = !detailOk;
	}
}

function moPickCommand(el) {
	var ids = ['chk1', 'chk2', 'chk3', 'chk4'];
	for (var i = 0; i < ids.length; i++) {
		var c = document.getElementById(ids[i]);
		if (c && c !== el) c.checked = false;
	}
	moSyncOdState();
}

function checkregis() {
	var chk1 = document.getElementById('chk1');
	var chk2 = document.getElementById('chk2');
	var chk3 = document.getElementById('chk3');
	var chk4 = document.getElementById('chk4');
	if ((!chk1 || !chk1.checked) && (!chk2 || !chk2.checked) && (!chk3 || !chk3.checked) && (!chk4 || !chk4.checked)) {
		alert('กรุณาเช็คเลือก 1 หัวข้อ ');
		return false;
	}
	if (chk3 && chk3.checked) {
		var g3 = document.getElementById('group3');
		if (g3 && !g3.querySelector('input[type="radio"][name="CATEGORY"]:checked')) {
			alert('กรุณาเลือกผู้รับเพื่อเสนอผู้อำนวยการ');
			return false;
		}
	}
	if (chk2 && chk2.checked && moGetDetailText() === '') {
		alert('กรุณากรอกบันทึกความเห็นกรณีไม่อนุญาต');
		var ta = document.getElementById('DETAIL');
		if (ta) ta.focus();
		return false;
	}
	return true;
}

document.addEventListener('DOMContentLoaded', function () {
	var ta = document.getElementById('DETAIL');
	if (ta) {
		ta.addEventListener('input', moSyncOdState);
		ta.addEventListener('change', moSyncOdState);
	}
	if (window.CKEDITOR && CKEDITOR.instances && CKEDITOR.instances.DETAIL) {
		CKEDITOR.instances.DETAIL.on('change', moSyncOdState);
		CKEDITOR.instances.DETAIL.on('key', function () { setTimeout(moSyncOdState, 0); });
	} else if (window.CKEDITOR) {
		CKEDITOR.on('instanceReady', function (ev) {
			if (ev && ev.editor && ev.editor.name === 'DETAIL') {
				ev.editor.on('change', moSyncOdState);
				ev.editor.on('key', function () { setTimeout(moSyncOdState, 0); });
				moSyncOdState();
			}
		});
	}
	moSyncOdState();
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
		if (empty($_POST['CATEGORY']) && in_array((string)($_POST['COMMENT1'] ?? ''), array('อนุญาต', 'ไม่อนุญาต', '11'), true)) {
			$_POST['CATEGORY'] = $arr['tkk6']['cat'] ?? '';
		}
		if (!$_POST['CATEGORY']) {
			echo "<script language='javascript'>alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน');</script>";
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
			"category"       => "$_POST[CATEGORY]",
			"comment1"       => "" . htmlspecialchars($_POST['COMMENT1']) . "",
			"namecom"        => "" . htmlspecialchars($_POST['NAMECOM']) . "",
			"update_date"    => "" . TIMESTAMP . "",
			"enable_comment" => "1"
		), " id=" . intval($_GET['id']) . " ");
		$db->closedb();

		$_GET['id'] = intval($_GET['id']);
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$db->add_db(TB_TKK6_COMMENT, array(
			"tkk6_id"   => "$_GET[id]",
			"detail"    => "" . ($_POST['DETAIL']) . "",
			"work"      => "$_POST[WORK]",
			"comment1"  => "$_POST[COMMENT1]",
			"laysen1"   => "" . htmlspecialchars($_POST['LAYSEN1']) . "",
			"post_date" => "" . TIMESTAMP . ""
		));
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
			$director_list = array();
			$res_dirs = $db->select_query("SELECT id, category_name FROM " . TB_user . " WHERE (work='2' AND status='1') OR (odpr='D2' AND status='1') ORDER BY work ASC, " . $user_ord_sql);
			while ($res_dirs && ($d_row = $db->fetch($res_dirs))) {
				$director_list[] = $d_row;
			}
			$db->closedb();

			ob_start();
			?>
			<form name="myform" method="post" action="?name=tkk6&file=readod&op=tkk6_edit&action=edit&id=<?= $doc_id; ?>" enctype="multipart/form-data" onsubmit="return checkregis()">
				<div class="tkk6-action-card">
					<div class="tkk6-action-title text-danger">คำสั่ง / การพิจารณา (ผู้อำนวยการสำนักงาน / รักษาการ)</div>
					<div class="tkk6-pick-group">
						<label class="tkk6-pick-item">
							<input type="checkbox" name="COMMENT1" id="chk1" value="อนุญาต" onclick="moPickCommand(this)">
							<span>อนุญาต</span>
						</label>
						<label class="tkk6-pick-item">
							<input type="checkbox" name="COMMENT1" id="chk2" value="ไม่อนุญาต" onclick="moPickCommand(this)">
							<span>ไม่อนุญาต</span>
						</label>
						<?php if (($current_user['tel'] ?? '') == 3): ?>
							<label class="tkk6-pick-item">
								<input type="checkbox" name="COMMENT1" id="chk3" value="9" onclick="moPickCommand(this)">
								<span>เสนอผู้อำนวยการ</span>
							</label>
							<label class="tkk6-pick-item">
								<input type="checkbox" name="COMMENT1" id="chk4" value="11" onclick="moPickCommand(this)">
								<span>ขอพบ</span>
							</label>
						<?php elseif (($current_user['tel'] ?? '') == 1): ?>
							<label class="tkk6-pick-item">
								<input type="checkbox" name="COMMENT1" id="chk4" value="11" onclick="moPickCommand(this)">
								<span>ขอพบ</span>
							</label>
						<?php endif; ?>
					</div>

					<input type="hidden" id="mo-auto-cat" name="CATEGORY" value="<?= intval($arr_tkk6['cat'] ?? 0); ?>" disabled>

					<div id="group3" class="tkk6-recipient-box" style="display:none;">
						<div class="fw-semibold mb-1 small text-secondary">เลือกผู้รับเพื่อเสนอผู้อำนวยการ</div>
						<?php foreach ($director_list as $d_row): ?>
							<label class="tkk6-recipient-row" style="cursor:pointer;">
								<input type="radio" name="CATEGORY" value="<?= intval($d_row['id']); ?>">
								<span><?= htmlspecialchars((string)$d_row['category_name'], ENT_QUOTES, 'UTF-8'); ?></span>
							</label>
						<?php endforeach; ?>
					</div>

					<div class="mb-2">
						<label for="DETAIL" class="form-label fw-semibold mb-1">
							ความคิดเห็น
							<span id="mo-detail-req-note" style="display:none;color:#dc2626;font-weight:bold;">* (บังคับกรอกกรณีไม่อนุญาต)</span>
						</label>
						<textarea cols="60" id="DETAIL" rows="3" class="ckeditor form-control" name="DETAIL"></textarea>
					</div>

					<?php if (($current_user['work'] ?? '') == 2): ?>
						<input type="hidden" name="LAYSEN1" value="<?= intval($current_user['id'] ?? 0); ?>">
						<input type="hidden" name="WORK" value="3">
					<?php elseif (($current_user['odpr'] ?? '') == 'D2'): ?>
						<input type="hidden" name="LAYSEN1" value="<?= intval($current_user['id'] ?? 0); ?>">
						<input type="hidden" name="WORK" value="2">
					<?php elseif (($current_user['work'] ?? '') == 3 && ($current_user['odpr'] ?? '') != 'D2'): ?>
						<input type="hidden" name="LAYSEN1" value="<?= intval($current_user['id'] ?? 0); ?>">
						<input type="hidden" name="WORK" value="1">
					<?php else: ?>
						<input type="hidden" name="LAYSEN1" value="<?= intval($current_user['id'] ?? 0); ?>">
						<input type="hidden" name="WORK" value="2">
					<?php endif; ?>
					<input type="hidden" name="NAMECOM" value="<?= htmlspecialchars((string)($current_user['category_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">

					<div class="text-center mt-3">
						<button type="submit" id="btn_save_od" name="submit" class="btn btn-primary px-4 fw-semibold">บันทึกเอกสาร</button>
					</div>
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
