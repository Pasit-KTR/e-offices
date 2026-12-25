<?php
mo_require_any_login();
$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$__catno = '';
$__redirect = '';

if (!empty($_SESSION['usersch_user'])) {
	$u_esc = mysql_real_escape_string((string)$_SESSION['usersch_user']);
	$res_s = $db->select_query("SELECT id FROM " . TB_usersch . " WHERE username='{$u_esc}' LIMIT 1");
	$arr_s = $res_s ? $db->fetch($res_s) : false;
	if ($arr_s && !empty($arr_s['id'])) {
		$__catno = (string)intval($arr_s['id']);
		$__redirect = '?name=tkk8&category=' . $__catno;
	}
}
if ($__catno === '' && !empty($_SESSION['user_user'])) {
	$u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
	$res_u = $db->select_query("SELECT id, sangkad FROM " . TB_user . " WHERE username='{$u_esc}' LIMIT 1");
	$arr_u = $res_u ? $db->fetch($res_u) : false;
	if ($arr_u && !empty($arr_u['id'])) {
		$sangkad = intval($arr_u['sangkad'] ?? 0);
		$__catno = (string)($sangkad > 0 ? $sangkad : intval($arr_u['id']));
		$__redirect = '?name=tkk8&file=indexod&category=' . $__catno;
	}
}
if ($__catno === '' || $__catno === '0') {
	$db->closedb();
	echo "<script>alert('กรุณาเข้าสู่ระบบก่อนใช้งาน');history.go(-1);</script>";
	exit();
}

$doc_id = intval($_GET['id'] ?? 0);
if ($doc_id <= 0) {
	$db->closedb();
	echo "<script>alert('ไม่พบข้อมูลหนังสือ');history.go(-1);</script>";
	exit();
}

$cat_esc = mysql_real_escape_string($__catno);
$q_dup = $db->select_query("SELECT id FROM " . TB_TKK8_COMMENT . " WHERE tkk8_id='{$doc_id}' AND catno='{$cat_esc}' LIMIT 1");
if (!$q_dup || !$db->fetch($q_dup)) {
	$db->add_db(TB_TKK8_COMMENT, array(
		'tkk8_id'   => (string)$doc_id,
		'catno'     => $__catno,
		'ip'        => IPADDRESS,
		'post_date' => (string)TIMESTAMP,
	));
}
$db->closedb();
?>
<div class="container py-5 text-center" style="max-width:480px;">
	<div class="card border-0 shadow-sm p-4">
		<div class="fs-1 text-success mb-2">✓</div>
		<h5 class="fw-bold text-success mb-2">ท่านลงทะเบียนรับหนังสือเวียนเรียบร้อยแล้ว</h5>
		<p class="small text-muted mb-3">กำลังกลับไปยังหน้ารายการหนังสือเวียน...</p>
		<a href="<?= htmlspecialchars($__redirect, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-primary btn-sm">กลับหน้ารายการ</a>
		<meta http-equiv="refresh" content="1;url=<?= htmlspecialchars($__redirect, ENT_QUOTES, 'UTF-8') ?>">
	</div>
</div>
