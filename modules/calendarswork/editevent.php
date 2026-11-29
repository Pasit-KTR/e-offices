<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$__u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
$res_u   = $db->select_query("SELECT id FROM " . TB_user . " WHERE username='{$__u_esc}' LIMIT 1");
$u_row   = $res_u ? $db->fetch($res_u) : null;
$uid     = !empty($u_row['id']) ? intval($u_row['id']) : 0;

$target = 'index.php?name=calendarswork&file=person' . ($uid > 0 ? '&person=' . $uid : '');
echo '<script type="text/javascript">window.location.replace(' . json_encode($target) . ');</script>';
echo '<meta http-equiv="refresh" content="0;url=' . htmlspecialchars($target, ENT_QUOTES, 'UTF-8') . '">';
echo '<div class="container py-4 text-center"><a class="btn btn-primary" href="' . htmlspecialchars($target, ENT_QUOTES, 'UTF-8') . '">ไปยังหน้าลงเวลาปฏิบัติราชการ</a></div>';
exit();
