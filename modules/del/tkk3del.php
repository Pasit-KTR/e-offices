<?php
require_once __DIR__ . '/_auth.php';
mo_del_require_auth();

$op = trim((string)($_GET['op'] ?? ''));
$action = trim((string)($_GET['action'] ?? ''));

if ($op === 'tkk3_del' && $action === 'multidel') {
	if (mo_del_can_delete($op)) {
		$year = trim((string)($_POST['year'] ?? $_GET['year'] ?? ''));
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		foreach ((array)($_POST['list'] ?? array()) as $value) {
			$vid = intval($value);
			if ($vid <= 0) continue;
			$res_row = $db->select_query("SELECT * FROM " . TB_TKK3 . " WHERE id='" . $vid . "' LIMIT 1");
			$row = $res_row ? $db->fetch($res_row) : null;
			if ($row) {
				if ($year === '' && !empty($row['year'])) {
					$year = trim((string)$row['year']);
				}
				$db->del(TB_TKK3, " id='" . $vid . "' ");
				if (!empty($row['post_date']))  @unlink(DATA_DIR . "/tkk3text/" . $row['post_date'] . ".txt");
				if (!empty($row['full_text']))  @unlink(DATA_DIR . "/tkk3/" . $row['full_text']);
				if (!empty($row['full_texts'])) @unlink(DATA_DIR . "/tkk3/" . $row['full_texts']);
				if (!empty($row['full_textu'])) @unlink(DATA_DIR . "/tkk3/" . $row['full_textu']);
				if (!empty($row['full_texto'])) @unlink(DATA_DIR . "/tkk3/" . $row['full_texto']);
			}
		}
		$db->closedb();
		$return_url = '?name=del&file=tabaintkk3&op=tkk3_read' . ($year !== '' ? '&year=' . urlencode($year) : '');
		mo_del_render_result($return_url);
	} else {
		echo $PermissionFalse ?? '';
	}
} elseif ($op === 'tkk3_del') {
	if (mo_del_can_delete($op)) {
		$year = trim((string)($_POST['year'] ?? $_GET['year'] ?? ''));
		$vid = intval($_GET['id'] ?? 0);
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		if ($vid > 0) {
			$res_row = $db->select_query("SELECT * FROM " . TB_TKK3 . " WHERE id='" . $vid . "' LIMIT 1");
			$row = $res_row ? $db->fetch($res_row) : null;
			if ($row) {
				if ($year === '' && !empty($row['year'])) {
					$year = trim((string)$row['year']);
				}
				$db->del(TB_TKK3, " id='" . $vid . "' ");
				if (!empty($row['post_date']))  @unlink(DATA_DIR . "/tkk3text/" . $row['post_date'] . ".txt");
				if (!empty($row['full_text']))  @unlink(DATA_DIR . "/tkk3/" . $row['full_text']);
				if (!empty($row['full_texts'])) @unlink(DATA_DIR . "/tkk3/" . $row['full_texts']);
				if (!empty($row['full_textu'])) @unlink(DATA_DIR . "/tkk3/" . $row['full_textu']);
				if (!empty($row['full_texto'])) @unlink(DATA_DIR . "/tkk3/" . $row['full_texto']);
			}
		}
		$db->closedb();
		$return_url = '?name=del&file=tabaintkk3&op=tkk3_read' . ($year !== '' ? '&year=' . urlencode($year) : '');
		mo_del_render_result($return_url);
	} else {
		echo $PermissionFalse ?? '';
	}
}
?>