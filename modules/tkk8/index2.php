<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$__u_esc = mysql_real_escape_string((string)($_SESSION['user_user'] ?? ''));
$res_u = $db->select_query("SELECT id FROM " . TB_user . " WHERE username='{$__u_esc}' LIMIT 1");
$cur_u = $res_u ? $db->fetch($res_u) : array();
$uid = intval($cur_u['id'] ?? 0);
$is_admin = !empty($_SESSION['admin_user']);
$data_dir = defined('DATA_DIR') ? rtrim((string)DATA_DIR, '/\\') : 'data';

$op = (string)($_GET['op'] ?? '');
$action = (string)($_GET['action'] ?? '');

if ($op === 'tkk8_del') {
	if (function_exists('mo_is_readonly_year') && mo_is_readonly_year()) {
		$msg = 'ไม่สามารถลบข้อมูลได้เนื่องจากอยู่ในโหมดดูย้อนหลัง';
		$tone = 'warning';
	} elseif ($_SERVER['REQUEST_METHOD'] !== 'POST' || (function_exists('mo_csrf_verify') && !mo_csrf_verify())) {
		$msg = 'คำขอหมดอายุหรือไม่อนุญาต กรุณาลองใหม่อีกครั้ง';
		$tone = 'danger';
	} else {
		$ids = array();
		if ($action === 'multidel' && !empty($_POST['list']) && is_array($_POST['list'])) {
			foreach ($_POST['list'] as $v) {
				$i = intval($v);
				if ($i > 0) $ids[$i] = $i;
			}
		} elseif (!empty($_GET['id'])) {
			$i = intval($_GET['id']);
			if ($i > 0) $ids[$i] = $i;
		}
		$deleted = 0;
		foreach ($ids as $id) {
			$res_row = $db->select_query("SELECT * FROM " . TB_TKK8 . " WHERE id='{$id}' LIMIT 1");
			$row = $res_row ? $db->fetch($res_row) : null;
			if (!$row) continue;
			if (!$is_admin && intval($row['cat'] ?? 0) !== $uid) continue;

			$db->del(TB_TKK8, " id='{$id}' ");
			$db->del(TB_TKK8_COMMENT, " tkk8_id='{$id}' ");
			if (!empty($row['post_date']))  @unlink($data_dir . '/tkk8text/' . basename((string)$row['post_date']) . '.txt');
			foreach (array('full_text', 'full_texts', 'full_textu', 'full_texto') as $col) {
				if (!empty($row[$col])) @unlink($data_dir . '/tkk8/' . basename((string)$row[$col]));
			}
			$deleted++;
		}
		$msg = "ลบเอกสารเรียบร้อยแล้ว ({$deleted} รายการ)";
		$tone = 'success';
	}
	$db->closedb();
	$ret = '?name=tkk8&file=bookperson&category=' . $uid;
	echo '<div class="container py-5 text-center" style="max-width:520px;">';
	echo '<div class="alert alert-' . $tone . ' shadow-sm fw-semibold">' . htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') . '</div>';
	echo '<a href="' . htmlspecialchars($ret, ENT_QUOTES, 'UTF-8') . '" class="btn btn-primary btn-sm">กลับหน้าทะเบียนส่ง</a>';
	echo '<meta http-equiv="refresh" content="1;url=' . htmlspecialchars($ret, ENT_QUOTES, 'UTF-8') . '">';
	echo '</div>';
	return;
}

$db->closedb();
echo '<meta http-equiv="refresh" content="0;url=?name=tkk8&amp;file=bookperson&amp;category=' . $uid . '">';
