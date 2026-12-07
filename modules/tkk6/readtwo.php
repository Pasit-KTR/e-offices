<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<script type="text/javascript">
function myoffice(val, group_num) {
	var groups = ['1', '2', '3', '4'];
	for (var i = 0; i < groups.length; i++) {
		var el = document.getElementById("group" + groups[i]);
		if (el && groups[i] !== String(group_num)) {
			el.style.display = "none";
		}
	}
	var target = document.getElementById("group" + group_num);
	if (target) {
		target.style.display = val ? "" : "none";
	}
}
</script>
<script language="JavaScript">
function checkregis() {
	var checked = document.querySelectorAll('form[name="myform"] input[name="COMMENT1"]:checked');
	if (!checked || checked.length === 0) {
		alert('กรุณาเช็คเลือก 1 หัวข้อ ');
		return false;
	}
	return true;
}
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
			$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
			$db->update_db(TB_TKK6, array(
				"category"       => "$_POST[CATEGORY]",
				"comment1"       => "" . htmlspecialchars($_POST['COMMENT1']) . "",
				"namecom"        => "" . htmlspecialchars($_POST['NAME'] ?? $_POST['NAMECOM'] ?? '') . "",
				"update_date"    => "" . TIMESTAMP . "",
				"enable_comment" => "1"
			), " id=" . intval($_GET['id']) . " ");
			$db->closedb();
		} else {
			$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
			$db->update_db(TB_TKK6, array(
				"category"       => "$_POST[CATEGORY]",
				"comment1"       => "" . htmlspecialchars($_POST['COMMENT1']) . "",
				"namecom"        => "" . htmlspecialchars($_POST['NAMECOM']) . "",
				"update_date"    => "" . TIMESTAMP . "",
				"enable_comment" => "1"
			), " id=" . intval($_GET['id']) . " ");
			$db->closedb();
		}

		$_GET['id'] = intval($_GET['id']);
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$db->add_db(TB_TKK6_COMMENT, array(
			"tkk6_id"   => "$_GET[id]",
			"detail"    => "" . ($_POST['DETAIL']) . "",
			"work"      => "" . ($_POST['WORK']) . "",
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

			$g1_list = array();
			$res_g1 = $db->select_query("SELECT id, category_name FROM " . TB_user . " WHERE la='10' AND status='1' ");
			while ($res_g1 && ($r1 = $db->fetch($res_g1))) $g1_list[] = $r1;

			$g2_list = array();
			$res_g2 = $db->select_query("SELECT id, category_name FROM " . TB_user . " WHERE tel='1' OR tel='2' ");
			while ($res_g2 && ($r2 = $db->fetch($res_g2))) $g2_list[] = $r2;

			$g4_list = array();
			$res_g4 = $db->select_query("SELECT id, category_name FROM " . TB_user . " WHERE work='3' AND odpr!='D2' AND status='1' ");
			while ($res_g4 && ($r4 = $db->fetch($res_g4))) $g4_list[] = $r4;

			$db->closedb();

			ob_start();
			?>
			<form name="myform" method="post" action="?name=tkk6&file=readtwo&op=tkk6_edit&action=edit&id=<?= $doc_id; ?>" enctype="multipart/form-data" onsubmit="return checkregis()">
				<div class="tkk6-action-card">
					<div class="tkk6-action-title">การดำเนินการ / ส่งต่อ</div>
					<div class="tkk6-pick-group">
						<?php if (($arr_tkk6['comment1'] ?? '') == 7 || (($current_user['work'] ?? '') == 3 && ($arr_tkk6['comment1'] ?? '') == '')): ?>
							<label class="tkk6-pick-item">
								<input type="checkbox" name="COMMENT1" id="chk1" value="3" onclick="myoffice(this.checked, '1')">
								<span>นำส่งเจ้าหน้าที่วันลา</span>
							</label>
							<input type="hidden" name="WORK" value="3">
						<?php endif; ?>
						<?php if (($arr_tkk6['comment1'] ?? '') == 5 || (($current_user['odgroup'] ?? '') == 4 && ($arr_tkk6['comment1'] ?? '') == '')): ?>
							<label class="tkk6-pick-item">
								<input type="checkbox" name="COMMENT1" id="chk2" value="7" onclick="myoffice(this.checked, '4')">
								<span>เสนอรองผู้อำนวยการ</span>
							</label>
							<label class="tkk6-pick-item">
								<input type="checkbox" name="COMMENT1" id="chk3" value="3" onclick="myoffice(this.checked, '1')">
								<span>นำส่งเจ้าหน้าที่วันลา</span>
							</label>
							<input type="hidden" name="WORK" value="">
						<?php endif; ?>
					</div>

					<div id="group1" class="tkk6-recipient-box" style="display:none;">
						<div class="fw-semibold mb-1 small text-secondary">เลือกเจ้าหน้าที่วันลา</div>
						<?php foreach ($g1_list as $r1): ?>
							<label class="tkk6-recipient-row" style="cursor:pointer;">
								<input type="radio" name="CATEGORY" value="<?= intval($r1['id']); ?>">
								<span><?= htmlspecialchars((string)$r1['category_name'], ENT_QUOTES, 'UTF-8'); ?></span>
							</label>
						<?php endforeach; ?>
					</div>

					<div id="group2" class="tkk6-recipient-box" style="display:none;">
						<div class="fw-semibold mb-1 small text-secondary">เลือกผู้บริหาร</div>
						<?php foreach ($g2_list as $r2): ?>
							<label class="tkk6-recipient-row" style="cursor:pointer;">
								<input type="radio" name="CATEGORY" value="<?= intval($r2['id']); ?>">
								<span><?= htmlspecialchars((string)$r2['category_name'], ENT_QUOTES, 'UTF-8'); ?></span>
							</label>
						<?php endforeach; ?>
					</div>

					<div id="group3" class="tkk6-recipient-box" style="display:none;">
						<label class="tkk6-recipient-row" style="cursor:pointer;">
							<input type="radio" name="CATEGORY" value="<?= intval($arr_tkk6['cat'] ?? 0); ?>">
							<span>เจ้าของเรื่อง</span>
						</label>
					</div>

					<div id="group4" class="tkk6-recipient-box" style="display:none;">
						<div class="fw-semibold mb-1 small text-secondary">เลือกรองผู้อำนวยการ</div>
						<?php foreach ($g4_list as $r4): ?>
							<label class="tkk6-recipient-row" style="cursor:pointer;">
								<input type="radio" name="CATEGORY" value="<?= intval($r4['id']); ?>">
								<span><?= htmlspecialchars((string)$r4['category_name'], ENT_QUOTES, 'UTF-8'); ?></span>
							</label>
						<?php endforeach; ?>
					</div>

					<div class="mb-2">
						<label for="DETAIL" class="form-label fw-semibold mb-1">ความเห็นผู้บังคับบัญชา</label>
						<textarea cols="60" id="DETAIL" rows="3" class="ckeditor form-control form-control-sm" name="DETAIL"></textarea>
					</div>

					<input type="hidden" name="LAYSEN1" value="<?= intval($current_user['id'] ?? 0); ?>">
					<input type="hidden" name="NAMECOM" value="<?= htmlspecialchars((string)($current_user['category_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">

					<div class="text-center mt-3">
						<button type="submit" name="submit" class="btn btn-primary btn-sm px-4 fw-semibold">บันทึกความเห็น</button>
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
