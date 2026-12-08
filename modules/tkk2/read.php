<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
$__doc_id = intval($_GET['id'] ?? 0);
if ($__doc_id > 0) {
	$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
	@$db->select_query("UPDATE " . TB_TKK2 . " SET pageview = pageview + 1 WHERE id='{$__doc_id}' LIMIT 1");
	$db->closedb();
}
require __DIR__ . '/readtkk2.php';
