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
<?php if(USE_CAPCHA){ ?>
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
                <?php 
if(USE_CAPCHA){
?>
                <tr>
                  <td width="27%" align="right">&nbsp;</td>
                  <td><?php if(CAPCHA_TYPE == 1){ 
							echo "<img src=\"capcha/CaptchaSecurityImages.php?width=".CAPCHA_WIDTH."&height=".CAPCHA_HEIGHT."&characters=".CAPCHA_NUM."\" width=\"".CAPCHA_WIDTH."\" height=\"".CAPCHA_HEIGHT."\" align=\"absmiddle\" />";
						}else if(CAPCHA_TYPE == 2){ 
							echo "<img src=\"capcha/val_img.php?width=".CAPCHA_WIDTH."&height=".CAPCHA_HEIGHT."&characters=".CAPCHA_NUM."\" width=\"".CAPCHA_WIDTH."\" height=\"".CAPCHA_HEIGHT."\" align=\"absmiddle\" />";
						};?></td>
                </tr>
                <tr>
                  <td width="27%" align="right"></td>
                  <td><input name="security_code" type="text" id="security_code" size="6" maxlength="6" /></td>
                </tr>
                <?php 
}
?>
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