<?php 
/*
ระบบสมาชิก เวอร์ชั่น @V.3
สำหรับไทย CMS MAXSITE 1.10
จัดทำโดย นายวัชระ บุตรโท
เว็บมาสเตอร์ www.kokostudio.net
*/
if($_SESSION['user_user']){
	include 'modules/user/main2.php';
}
else
{
?>
<script language="JavaScript">
function checklogin(){
if(document.frmlogin.username.value=="") {
alert("กรุณากรอก รหัสผู้ใช้");
document.frmlogin.username.focus() ;
return false ;
}
if(document.frmlogin.password.value=="") {
alert("กรุณากรอก  รหัสผ่าน");
document.frmlogin.password.focus() ;
return false ;
}
<?php $__ch_mode = function_exists('mo_challenge_mode') ? mo_challenge_mode() : ((defined('USE_CAPCHA') && USE_CAPCHA) ? 'legacy' : 'none'); ?>
<?php if ($__ch_mode === 'turnstile') { ?>
var tsResp = document.frmlogin.querySelector('input[name="cf-turnstile-response"]');
if (tsResp && tsResp.value.trim() === "") {
alert("กรุณารอสักครู่หรือยืนยันตัวตน Cloudflare Turnstile");
return false ;
}
<?php } elseif ($__ch_mode === 'legacy') { ?>
if(document.frmlogin.security_code && document.frmlogin.security_code.value=="") {
alert("กรุณากรอก  โค๊ด");
document.frmlogin.security_code.focus() ;
return false ;
}
<?php } ?>
	return true;
}

</script>	
    <table width="100%" align="center" cellspacing="0" cellpadding="0" border="0">
      <tr>
        <td height="1" ></td>
      </tr>
      <tr>
        <td><form method="post"  name="frmlogin"  action="?name=user&amp;file=login" onSubmit="return checklogin()">
          <table width="100%" align="center">
                <tr>
                  <td width="27%" align="right"><b>ชื่อผู้ใช้ : </b></td>
                  <td width="1103"><input name="username" type="text" /></td>
            </tr>
                <tr>
                  <td align="right"><b>รหัสผ่าน : </b></td>
                  <td><input type="password" name="password" /></td>
                </tr>
<?php echo function_exists('mo_challenge_render_html') ? mo_challenge_render_html('mo-user-idx2', true) : ''; ?>
                <tr>
                  <td align="right"></td>
                  <td><input type="submit" value=" เข้าระบบ " /></td>
                </tr>
                <tr>
                  <td align="right">&nbsp;</td>
            </tr>
                <tr>
                  <td align="right">&nbsp;</td>
                  
                </tr>
              </table>
            </form>
<?php mo_telegram_render_login_widget('user_index2'); ?></td>
      </tr>
    </table>
<?php 
}
?>