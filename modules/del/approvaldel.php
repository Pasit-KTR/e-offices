<?php
require_once __DIR__ . '/_auth.php';
mo_del_require_auth();

$op = trim((string)($_GET['op'] ?? ''));
$action = trim((string)($_GET['action'] ?? ''));

if ($op === 'approval_del' && $action === 'multidel') {
	if (mo_del_can_delete($op)) {
		$year = trim((string)($_POST['year'] ?? $_GET['year'] ?? ''));
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		foreach ((array)($_POST['list'] ?? array()) as $value) {
			$vid = intval($value);
			if ($vid <= 0) continue;
			$res_row = $db->select_query("SELECT * FROM " . TB_APPROVAL . " WHERE id='" . $vid . "' LIMIT 1");
			$row = $res_row ? $db->fetch($res_row) : null;
			if ($row) {
				if ($year === '' && !empty($row['year'])) {
					$year = trim((string)$row['year']);
				}
				$db->del(TB_APPROVAL, " id='" . $vid . "' ");
				if (!empty($row['post_date']))  @unlink(DATA_DIR . "/approvaltext/" . $row['post_date'] . ".txt");
				if (!empty($row['full_text']))  @unlink(DATA_DIR . "/approval/" . $row['full_text']);
				if (!empty($row['full_texts'])) @unlink(DATA_DIR . "/approval/" . $row['full_texts']);
				if (!empty($row['full_textu'])) @unlink(DATA_DIR . "/approval/" . $row['full_textu']);
				if (!empty($row['full_texto'])) @unlink(DATA_DIR . "/approval/" . $row['full_texto']);
			}
			$db->del(TB_APPROVAL_COMMENT, " id='" . $vid . "' ");
		}
		$db->closedb();
		$return_url = '?name=del&file=approval&op=approval_read' . ($year !== '' ? '&year=' . urlencode($year) : '');
		mo_del_render_result($return_url);
	} else {
		echo $PermissionFalse ?? '';
	}
}
?>