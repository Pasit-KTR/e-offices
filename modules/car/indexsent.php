<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
$__cat = urlencode((string)($_GET['category'] ?? ''));
if ($__cat === '') {
	$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
	$__u = $db->fetch($db->select_query("SELECT id FROM " . TB_user . " WHERE username='" . mysql_real_escape_string((string)$_SESSION['user_user']) . "' LIMIT 1"));
	$db->closedb();
	$__cat = urlencode((string)intval($__u['id'] ?? 0));
}
echo '<meta http-equiv="refresh" content="0;url=?name=car&op=car_read&category=' . $__cat . '">';
exit();
