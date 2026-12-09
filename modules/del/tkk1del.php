<?php
require_once __DIR__ . '/_auth.php';
mo_del_require_auth();

$op = trim((string)($_GET['op'] ?? ''));
$action = trim((string)($_GET['action'] ?? ''));

if ($op === 'tkk1_del' && $action === 'multidel') {
	if (mo_del_can_delete($op)) {
		if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !mo_csrf_ok($_POST['csrf_token'] ?? '')) {
			echo "<script language='javascript'>alert('คำขอไม่ถูกต้องหรือหมดอายุ กรุณาลองใหม่');history.back();</script>";
			exit();
		}
		$year = trim((string)($_POST['year'] ?? $_GET['year'] ?? ''));
		$skipped_signed = 0;
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		foreach ((array)($_POST['list'] ?? array()) as $value) {
			$del_id = intval($value);
			if ($del_id <= 0) continue;
			$res_row = $db->select_query("SELECT * FROM " . TB_tkk1 . " WHERE id='" . $del_id . "' LIMIT 1");
			$row = $res_row ? $db->fetch($res_row) : null;
			if (!$row || empty($row['id'])) {
				continue;
			}
			if ($year === '' && !empty($row['year'])) {
				$year = trim((string)$row['year']);
			}
			if (mo_tkk1_is_od_signed($db, $del_id, $row)) {
				$skipped_signed++;
				continue;
			}
			$db->del(TB_tkk1, " id='" . $del_id . "' ");
			if (!empty($row['post_date']))  @unlink(DATA_DIR . "/tkk1text/" . $row['post_date'] . ".txt");
			if (!empty($row['full_text']))  @unlink(DATA_DIR . "/tkk1/" . $row['full_text']);
			if (!empty($row['full_texts'])) @unlink(DATA_DIR . "/tkk1/" . $row['full_texts']);
			if (!empty($row['full_textu'])) @unlink(DATA_DIR . "/tkk1/" . $row['full_textu']);
			if (!empty($row['full_texto'])) @unlink(DATA_DIR . "/tkk1/" . $row['full_texto']);

			$db->del(TB_tkk1_COMMENT, " tkk1_id='" . $del_id . "' ");
		}
		$db->closedb();
		$return_url = '?name=del&file=tabaintkk1&op=tkk1_read' . ($year !== '' ? '&year=' . urlencode($year) : '');
		if ($skipped_signed > 0) {
			mo_del_render_result($return_url, 'บางรายการไม่สามารถลบได้ เนื่องจากผู้อำนวยการหรือรักษาการผู้อำนวยการได้ลงนามแล้ว', true);
		} else {
			mo_del_render_result($return_url);
		}
	} else {
		echo $PermissionFalse ?? '';
	}
}
?>