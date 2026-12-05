<?php
if (!empty($_SESSION['usersch_user'])) {
	echo "<meta http-equiv=\"refresh\" content=\"0;URL=index.php\">";
	return;
}
?>
<script>
function checklogin() {
	if (document.frmlogin.username.value.trim() === "") {
		alert("กรุณากรอก รหัสผู้ใช้");
		document.frmlogin.username.focus();
		return false;
	}
	if (document.frmlogin.password.value === "") {
		alert("กรุณากรอก รหัสผ่าน");
		document.frmlogin.password.focus();
		return false;
	}
	<?php $__ch_mode = function_exists('mo_challenge_mode') ? mo_challenge_mode() : ((defined('USE_CAPCHA') && USE_CAPCHA) ? 'legacy' : 'none'); ?>
	<?php if ($__ch_mode === 'turnstile') { ?>
	var tsResp = document.frmlogin.querySelector('input[name="cf-turnstile-response"]');
	if (tsResp && tsResp.value.trim() === "") {
		alert("กรุณารอสักครู่หรือยืนยันตัวตน Cloudflare Turnstile");
		return false;
	}
	<?php } elseif ($__ch_mode === 'legacy') { ?>
	if (document.frmlogin.security_code && document.frmlogin.security_code.value.trim() === "") {
		alert("กรุณากรอก โค๊ดยืนยัน");
		document.frmlogin.security_code.focus();
		return false;
	}
	<?php } ?>
	return true;
}
</script>
<?php
$mo_login_opts = array(
	'action'     => '?name=usersch&amp;file=login',
	'form_name'  => 'frmlogin',
	'onsubmit'   => 'return checklogin();',
	'title'      => 'เข้าสู่ระบบสำหรับโรงเรียน',
	'subtitle'   => 'ระบบรับ-ส่งหนังสือราชการและเอกสารอิเล็กทรอนิกส์',
	'error'      => (!empty($_GET['err'])) ? 'ชื่อผู้ใช้ หรือ รหัสผ่าน ไม่ถูกต้อง กรุณาตรวจสอบอีกครั้ง' : '',
	'show_links' => true,
	'telegram'   => '',
	'standalone' => true,
	'id_prefix'  => 'mo-sch-login',
);
include("includes/layout/login_card.php");
?>
