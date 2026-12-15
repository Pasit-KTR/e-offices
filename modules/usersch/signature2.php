<?php  //SEC-021: this page had no login check
if ($_SESSION['admin_user'] != "") CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);
else if ($_SESSION['usersch_user'] != "") CheckUsersch($_SESSION['usersch_user'], $_SESSION['usersch_pwd']);
else CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

$sig_max_bytes    = 20480;
$sig_upload_ok    = false;
$sig_upload_error = '';

$post_update = (string)($_POST['update'] ?? ($update ?? ''));
$post_idedit = intval($_POST['idedit'] ?? ($idedit ?? 0));
$req_showedit = intval($_GET['showedit'] ?? ($showedit ?? 0));
$target_id   = $req_showedit > 0 ? $req_showedit : $post_idedit;

if ($post_update === '1') {
	if ($_SESSION['admin_user'] == "" && $_SESSION['user_user'] != "") { //SEC-024: staff only their own signature
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$arr['sec024'] = $db->fetch($db->select_query("SELECT id FROM " . TB_user . " WHERE id='" . $post_idedit . "' AND username='" . mysql_real_escape_string($_SESSION['user_user']) . "' "));
		if (!$arr['sec024']['id']) { echo $PermissionFalse; exit(); }
	}
	if ($_SESSION['admin_user'] == "" && $_SESSION['user_user'] == "") { //SEC-021: a school only for its own staff
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$arr['sec021'] = $db->fetch($db->select_query("SELECT u.id FROM " . TB_user . " u, " . TB_usersch . " s WHERE u.id='" . $post_idedit . "' AND u.sangkad=s.id AND s.username='" . mysql_real_escape_string($_SESSION['usersch_user']) . "' "));
		if (!$arr['sec021']['id']) { echo $PermissionFalse; exit(); }
	}

	if (!isset($_FILES['filesw']['tmp_name']) || !is_uploaded_file($_FILES['filesw']['tmp_name'])) {
		$sig_upload_error = 'กรุณาเลือกไฟล์รูปลายเซ็นก่อนกดบันทึก';
	} else {
		$actor = (string)($_SESSION['admin_user'] ?: ($_SESSION['usersch_user'] ?: ($_SESSION['user_user'] ?? 'user')));
		if (function_exists('mo_sec_validate_image_upload')) {
			$__vimg = mo_sec_validate_image_upload($_FILES['filesw'], $actor);
			if (empty($__vimg['ok'])) {
				$sig_upload_error = (string)($__vimg['error'] ?? 'ไฟล์ที่อัปโหลดไม่ถูกต้อง');
			}
		}

		$filesw_name = $post_idedit; //SEC-021: a numeric id, never a path
		$sizefile = intval($_FILES['filesw']['size'] ?? 0);
		if ($sig_upload_error === '' && $sizefile > $sig_max_bytes) {
			$sig_upload_error = 'ขนาดไฟล์เกิน 20 KB กรุณาลดขนาดรูปภาพแล้วลองใหม่';
		}

		if ($sig_upload_error === '' && $filesw_name > 0) {
			if (function_exists('mo_tkk1_backfill_user_snapshots')) mo_tkk1_backfill_user_snapshots($filesw_name);
			if (function_exists('mo_approval_backfill_user_snapshots')) mo_approval_backfill_user_snapshots($filesw_name);
			if (function_exists('mo_comment_backfill_user_snapshots')) mo_comment_backfill_user_snapshots($filesw_name);
if (function_exists('mo_doc_backfill_user_snapshots')) mo_doc_backfill_user_snapshots($filesw_name);

			$dest_path = "laysen/" . $filesw_name . ".jpg";
			if (@move_uploaded_file($_FILES['filesw']['tmp_name'], $dest_path)) {
				clearstatcache(true, $dest_path);
				if (function_exists('mo_sec_audit_log')) {
					mo_sec_audit_log('upload_laysen', $actor, 'อัปโหลดลายเซ็น ID ' . $filesw_name, 'usersch');
				}
				$sig_upload_ok = true;
			} else {
				$sig_upload_error = 'ไม่สามารถบันทึกไฟล์ลายเซ็นลงเซิร์ฟเวอร์ได้';
			}
		}
	}
}

$sig_user = null;
if ($target_id > 0) {
	$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
	$sql = "SELECT id, category_name, posit FROM " . TB_user . " WHERE id=" . $target_id . " "; //SEC-021
	$dbquery = mysql_query($sql);
	if ($dbquery) {
		$sig_user = mysql_fetch_array($dbquery);
	}
}

$sig_form_action = '?name=usersch&file=signature2&showedit=' . $target_id;
include __DIR__ . '/../../includes/signature_upload_widget.tpl.php';
