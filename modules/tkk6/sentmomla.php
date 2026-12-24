<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
require_once __DIR__ . '/holiday_helper.php';
require_once dirname(dirname(__DIR__)) . '/includes/leave_policy.in.php';
$__auto_leave_on = mo_leave_policy_auto_enabled();

$op     = trim((string)($_GET['op'] ?? ''));
$action = trim((string)($_GET['action'] ?? ''));
$doc_id = intval($_GET['id'] ?? 0);
$ProcessOutput = '';

if ($op === 'tkk6_edit' && $action === 'edit') {
	$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
	$u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
	$res_u = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$u_esc}' LIMIT 1");
	$arr_u = $res_u ? ($db->fetch($res_u) ?: array()) : array();

	$post_c1   = trim((string)($_POST['COMMENT1'] ?? ''));
	$is_accept = ($post_c1 === '4' || $post_c1 === '2');
	$reason    = $is_accept ? (string)intval($arr_u['id'] ?? 0) : '';
	$next_cat  = trim((string)($_POST['CATEGORY'] ?? ''));
	$next_c1   = 'A';
	$route_lbl = '';
	$update_fields = array(
		"reason"         => $reason,
		"namecom"        => htmlspecialchars((string)($arr_u['category_name'] ?? ''), ENT_QUOTES, 'UTF-8'),
		"update_date"    => "" . TIMESTAMP . "",
		"enable_comment" => "1"
	);

	if ($is_accept && $doc_id > 0) {
		$old_row = $db->fetch($db->select_query("SELECT cat, date1, yearla FROM " . TB_TKK6 . " WHERE id='{$doc_id}' LIMIT 1")) ?: array();
		$owner_id = intval($old_row['cat'] ?? 0);
		$owner_u = $owner_id > 0
			? ($db->fetch($db->select_query("SELECT * FROM " . TB_user . " WHERE id='{$owner_id}' LIMIT 1")) ?: array())
			: array();
		if ($__auto_leave_on) {
			$route = mo_tkk6_auto_route_after_system_check($db, $owner_u, 'rest');
			$next_cat  = $route['category'];
			$next_c1   = $route['comment1'];
			$route_lbl = (string)$route['target_label'];
			$auto_yr   = !empty($old_row['date1'])
				? mo_tkk6_fiscal_year_be((string)$old_row['date1'])
				: (!empty($old_row['yearla']) ? trim((string)$old_row['yearla']) : mo_tkk6_fiscal_year_be());
			$update_fields['yearla']  = $auto_yr;
			$update_fields['laysen2'] = $route['laysen2'];
			$update_fields['namecom'] = $route['namecom'];
		} else {
			$next_cat = function_exists('mo_tkk6_pool_for_user') ? mo_tkk6_pool_for_user($owner_u) : 'LA_POOL';
			$next_c1  = '4';
		}
	}

	if ($doc_id <= 0 || $next_cat === '' || $post_c1 === '') {
		$db->closedb();
		echo "<script language='javascript'>alert('กรุณาเลือกรับหรือไม่รับปฏิบัติงานแทน');history.back();</script>";
		exit();
	}

	$update_fields['category'] = $next_cat;
	$update_fields['comment1'] = htmlspecialchars($next_c1, ENT_QUOTES, 'UTF-8');
	$db->update_db(TB_TKK6, $update_fields, " id='{$doc_id}' ");
	$db->closedb();

	$next_url = '?name=tkk6&op=tkk6_read&category=' . intval($arr_u['id'] ?? 0);
	$done_msg = $is_accept
		? ($__auto_leave_on
			? ('รับปฏิบัติงานแทนเรียบร้อยแล้ว — ตรวจสอบโดยระบบและเสนอ ' . ($route_lbl !== '' ? $route_lbl : 'ผู้บังคับบัญชา') . ' อัตโนมัติ')
			: 'รับปฏิบัติงานแทนและนำส่งเจ้าหน้าที่วันลาเรียบร้อยแล้ว')
		: 'ส่งกลับเจ้าของเรื่องเรียบร้อยแล้ว';
	if (function_exists('mo_ui_result_card')) {
		mo_ui_result_card($done_msg, $next_url, 'success', 1);
	} else {
		$ProcessOutput .= "<BR><BR><CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>" . htmlspecialchars($done_msg, ENT_QUOTES, 'UTF-8') . "</B></FONT><BR><BR>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=" . htmlspecialchars($next_url, ENT_QUOTES, 'UTF-8') . "\"></CENTER><BR><BR>";
		echo $ProcessOutput;
	}
} elseif ($op === 'tkk6_edit') {
	if (CheckLevelUser($_SESSION['user_user'], $op)) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
		$res_cu = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$u_esc}' LIMIT 1");
		$current_user = $res_cu ? ($db->fetch($res_cu) ?: array()) : array();

		$res_yl = $db->select_query("SELECT * FROM " . TB_YEARLA_CAT . " ORDER BY id DESC LIMIT 1");
		$arr_yl = $res_yl ? $db->fetch($res_yl) : false;
		$yearla_val = trim((string)($arr_yl['name'] ?? ''));

		$res_t = $db->select_query("SELECT * FROM " . TB_TKK6 . " WHERE id='{$doc_id}' LIMIT 1");
		$arr_tkk6 = $res_t ? $db->fetch($res_t) : false;

		if (!$arr_tkk6 || empty($arr_tkk6['id'])) {
			$db->closedb();
			echo "<BR><BR><BR><BR><CENTER><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\"><BR><BR><B>ไม่มีเรื่อง</B></CENTER><BR><BR><BR><BR>";
		} else {
			@mysql_query("UPDATE " . TB_TKK6 . " SET pageview = pageview+1 WHERE id = '{$doc_id}'");

			$applicant_id = intval($arr_tkk6['cat'] ?? 0);
			$res_app = $applicant_id > 0 ? $db->select_query("SELECT * FROM " . TB_user . " WHERE id='{$applicant_id}' LIMIT 1") : false;
			$applicant_user = $res_app ? ($db->fetch($res_app) ?: array()) : array();

			if (!empty($arr_tkk6['yearla'])) {
				$yearla_val = trim((string)$arr_tkk6['yearla']);
			}
			$uid_sql = intval($applicant_user['id'] ?? $applicant_id);
			$yl_esc  = mysql_real_escape_string($yearla_val);
			$la_esc  = mysql_real_escape_string((string)($arr_tkk6['la'] ?? 'พักผ่อน'));

			$res_cat = $db->select_query("SELECT * FROM " . TB_TKK6_CAT . " WHERE cat='{$applicant_id}' AND yearla='{$yl_esc}' LIMIT 1");
			$arr_category = $res_cat ? $db->fetch($res_cat) : false;

			$q7 = @mysql_query("SELECT COALESCE(SUM(numpoi),0) AS tt7 FROM web_tkk6 WHERE cat='{$uid_sql}' AND yearla='{$yl_esc}' AND la='{$la_esc}' AND id<'{$doc_id}' AND comment1='อนุญาต'");
			$r7 = $q7 ? mysql_fetch_array($q7) : false;
			$q8 = @mysql_query("SELECT COALESCE(numpoi,0) AS tt8 FROM web_tkk6 WHERE cat='{$uid_sql}' AND yearla='{$yl_esc}' AND la='{$la_esc}' AND id='{$doc_id}'");
			$r8 = $q8 ? mysql_fetch_array($q8) : false;
			$review_stats = array(
				'rest'  => (float)($r7['tt7'] ?? 0),
				'rest1' => (float)($r8['tt8'] ?? ($arr_tkk6['numpoi'] ?? 0)),
			);

			$delegate_id = intval($arr_tkk6['reason'] ?? ($current_user['id'] ?? 0));
			$res_del = $delegate_id > 0 ? $db->select_query("SELECT * FROM " . TB_user . " WHERE id='{$delegate_id}' LIMIT 1") : false;
			$delegate_user = $res_del ? $db->fetch($res_del) : $current_user;
			$db->closedb();

			ob_start();
			?>
			<script type="text/javascript">
			function checkregis() {
				var r1 = document.getElementById('rdo1');
				var r2 = document.getElementById('rdo2');
				if ((!r1 || !r1.checked) && (!r2 || !r2.checked)) {
					alert('คุณไม่ได้เลือกรับหรือไม่รับปฏิบัติงานแทน');
					return false;
				}
				return true;
			}
			</script>
			<form name="myform" method="post" action="?name=tkk6&amp;file=sentmomla&amp;op=tkk6_edit&amp;action=edit&amp;id=<?= $doc_id; ?>" enctype="multipart/form-data" onsubmit="return checkregis()">
				<input type="hidden" name="CATEGORY" value="<?= $applicant_id; ?>">
				<input type="hidden" name="LAYSEN1" value="<?= intval($current_user['id'] ?? 0); ?>">
				<div class="tkk6-action-card">
					<div class="tkk6-action-title text-primary">ดำเนินการรับมอบหมายงาน (ปฏิบัติงานแทน)</div>
					<div class="tkk6-pick-group" style="flex-direction:column;gap:10px;">
						<label class="tkk6-pick-item">
							<input type="radio" name="COMMENT1" id="rdo1" value="4">
							<span class="text-success"><?= $__auto_leave_on ? 'รับปฏิบัติงานแทน (ตรวจสอบโดยระบบและเสนอผู้บังคับบัญชาอัตโนมัติ)' : 'รับปฏิบัติงานแทน (ส่งต่อเจ้าหน้าที่วันลา)' ?></span>
						</label>
						<label class="tkk6-pick-item">
							<input type="radio" name="COMMENT1" id="rdo2" value="A">
							<span class="text-danger">ไม่รับปฏิบัติงานแทน (ส่งกลับเจ้าของเรื่อง)</span>
						</label>
					</div>
					<div class="text-center pt-2">
						<button type="submit" name="submit" class="btn btn-primary px-4 fw-semibold">บันทึก</button>
					</div>
				</div>
			</form>
			<?php
			$review_action_html = ob_get_clean();

			$review_mode       = 'rest';
			$review_doc_id     = $doc_id;
			$review_tkk6       = $arr_tkk6;
			$review_applicant  = $applicant_user;
			$review_yearla     = $yearla_val;
			$review_category   = $arr_category;
			$review_last_leave = false;
			$review_checker    = false;
			$review_delegate   = $delegate_user;
			$review_comments   = array();
			$review_attach_url = !empty($arr_tkk6['full_text']) ? ('data/tkk6/' . $arr_tkk6['full_text']) : '';

			include __DIR__ . '/_leave_review_doc.tpl.php';
		}
	} else {
		echo $PermissionFalse;
	}
}
?>
