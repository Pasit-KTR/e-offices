<?php
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);

$sig_max_bytes    = 20480;
$sig_upload_ok    = false;
$sig_upload_error = '';

$post_update  = (string)($_POST['update'] ?? ($update ?? ''));
$post_idedit  = intval($_POST['idedit'] ?? ($idedit ?? 0));
$req_showedit = intval($_GET['id'] ?? ($_GET['showedit'] ?? ($showedit ?? 0)));
$target_id    = $req_showedit > 0 ? $req_showedit : $post_idedit;

if ($post_update === '1') {
	if (!isset($_FILES['filesw']['tmp_name']) || !is_uploaded_file($_FILES['filesw']['tmp_name'])) {
		$sig_upload_error = 'กรุณาเลือกไฟล์รูปลายเซ็นก่อนกดบันทึก';
	} else {
		$actor = (string)($_SESSION['admin_user'] ?? 'admin');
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
				$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
				$db->update_db(TB_user, array("update_date" => "" . TIMESTAMP . ""), " id='" . $filesw_name . "' ");
				$db->closedb();
				if (function_exists('mo_sec_audit_log')) {
					mo_sec_audit_log('upload_laysen', $actor, 'อัปโหลดลายเซ็นบุคลากร ID ' . $filesw_name, 'admin');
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
	$res_u = $db->select_query("SELECT id, category_name, posit FROM " . TB_user . " WHERE id='" . $target_id . "' LIMIT 1");
	$sig_user = $res_u ? $db->fetch($res_u) : null;
	$db->closedb();
}

$sig_form_action = '?name=admin&file=signature2&op=minepass_edit&id=' . $target_id;
include __DIR__ . '/../../includes/signature_upload_widget.tpl.php';
