<script language="JavaScript">

function check_charname(ch){
var len, digit;
if(ch == " "){ 
return false;
len=0;
}else{
len = ch.length;
}
for(var i=0 ; i<len ; i++)
{
digit = ch.charAt(i)
if(!(digit >="0" && digit <="9")){
; 
}else{
return false; 
} 
} 
return true;
}

//***************************************
function check_number(ch){
var len, digit;
if(ch == " "){ 
return false;
len=0;
}else{
len = ch.length;
}
for(var i=0 ; i<len ; i++)
{
digit = ch.charAt(i)
if(digit >="0" && digit <="9"){
; 
}else{
return false; 
} 
} 
return true;
}

//******************************************
function checkregis() {

if(!check_charname(document.frmregis.CATEGORY.value) ){
alert('กรุณากรอก ตัวอักษร เท่านั้น');
document.frmregis.CATEGORY.select() ;
return false;
}



//********************************************
}
</script>
<div align="left">
    
	  <table cellspacing="0" cellpadding="0" width="100%" border="0" height=500>
        <tbody>
          <tr>
            <td valign="top" ><div align="center">
                    <table align="center"width="800">
                          <tr>
                            <td>
<?php 
//SEC-003: only a fully logged-in user (username + password hash) may change the password
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

 if($_GET['op'] == "minepass_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไขข้อมูลส่วนตัว
	if($_GET['op']){
		//ดึงค่าของผู้ดูแลระบบออกมา
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".intval($_GET['id'])."' ");		
		$arr['user'] = $db->fetch($res['user']);
		//ดึงค่าของผู้ดูแลระบบออกมา	
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
//		$res[user] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$_GET[id]."' ");
		$arr['user'] = $db->fetch($res['user']);
		$db->closedb ();
		}		


//======================================================== BEGIN ===== UPLOAD 1 ============



//======================================================== END ======= UPLOAD 1 ============
	
			if( !$_POST['USERNAME']   ){
				$ProcessOutput .= "<BR><BR>";
				$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\"><BR><BR>";
				$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>กรอกข้อมูลไม่ครบ</B></FONT><BR><BR>";
				$ProcessOutput .= "<A HREF=\"javascript:history.go(-1);\"><B>กลับไปแก้ไข</B></A>";
				$ProcessOutput .= "</CENTER>";
				$ProcessOutput .= "<BR><BR>";
			}else{
				$User_User = $_SESSION['user_user'];
				$__pw_changed = ((string)($_POST['PASSWORD'] ?? '') !== '');
				if($__pw_changed){
					$NewPass = md5($_POST['PASSWORD']);
					$URLre = "index.php";
				}else{
					//SEC-003: keep the stored hash; never take one from the browser
					$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
					$res['oldpass'] = $db->select_query("SELECT password FROM ".TB_user." WHERE username='".mysql_real_escape_string($_SESSION['user_user'])."' ");
					$arr['oldpass'] = $db->fetch($res['oldpass']);
					$NewPass = $arr['oldpass']['password'];
					$URLre = "?name=user&file=main";
				}
				
				//ทำการแก้ไขข้อมูลลงดาต้าเบส
				$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
				$__upd_pw = array(
					//SEC-003: the username is read-only; never rename the account from POST
					"password"=>"$NewPass",
					"update_date"=>"".TIMESTAMP.""
				);
				$db->update_db(TB_user, $__upd_pw, " username='$User_User' ");
				$__auth_db = function_exists('mo_user_auth_db') ? (string)mo_user_auth_db() : '';
				if ($__auth_db !== '' && $__auth_db !== DB_NAME) {
					$db->connectdb($__auth_db, DB_USERNAME, DB_PASSWORD);
					$db->update_db(TB_user, $__upd_pw, " username='" . mysql_real_escape_string((string)$User_User) . "' ");
					$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
				}
				$db->closedb ();
				if ($__pw_changed) {
					mo_clear_auth_session($User_User);
				}
		}
				$ProcessOutput .= "<BR><BR>";
				$ProcessOutput .= "<CENTER><A HREF=\"".$URLre."\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
				if (!empty($__pw_changed)) {
					$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการเปลี่ยนรหัสผ่านเรียบร้อยแล้ว ระบบกำลังออกจากระบบอัตโนมัติ กรุณาเข้าสู่ระบบใหม่</B></FONT><BR><BR>";
					$ProcessOutput .= "<A HREF=\"index.php\"><B>เข้าสู่ระบบใหม่ทันที</B></A>";
					$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"2;url=index.php\">";
				} else {
					$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการบันทึกข้อมูลเรียบร้อยแล้ว</B></FONT><BR><BR>";
					$ProcessOutput .= "<A HREF=\"".$URLre."\"><B>กลับหน้าหลักสมาชิก</B></A>";
					$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1;url=".$URLre."\">";
				}
				$ProcessOutput .= "</CENTER>";


	echo $ProcessOutput ;
}
else if($_GET['op'] == "minepass_edit"){
	//////////////////////////////////////////// กรณีแก้ไขข้อมูลส่วนตัว
	if($_GET['op']){
		//ดึงค่าของผู้ดูแลระบบออกมา
		//ดึงค่าของผู้ดูแลระบบออกมา
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".intval($_GET['id'])."' ");		
		$arr['user'] = $db->fetch($res['user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		$db->closedb ();
?>
<form method="post" name="frmregis" action="?name=user&amp;file=newpass&amp;op=minepass_edit&amp;action=edit&id=<?php  echo $arr['user']['id'];?>" enctype="multipart/form-data" onSubmit="return checkregis()">
                                <table width="800" bgcolor=CCFFAC>
 
									<tr>
                                    <td width="22%">&nbsp;</td>
                                    <td align="left"width="78%">&nbsp;</td>
                                  </tr>
                                  <tr>
                                    <td width="22%"><div align="right"><b>ชื่อผู้ใช้ :</b></div></td>
                                    <td align="left"width="78%"><input type="text" name="USERNAME" size="40" value="<?=$arr['user']['username'];?>" readonly="readonly" style="color=#FF0000;" /></td>
                                  </tr>
                                  <tr>
                                    <td><div align="right"><b>รหัสผ่านใหม่ :</b></div></td>
                                    <td align="left"><input type="password" name="PASSWORD" size="40" value="" /><font color=red>*เป็นภาษาอังกฤษหรือตัวเลข</font></td>
                                  </tr>
   <tr>
<td><div align="right"></div></td>
  <td align="left"><input type="submit" value="บันทึกข้อมูล" /></td>
</tr>
</table>
</form>
                              <?php 
	}else{
		//กรณีไม่ผ่าน
		echo $PermissionFalse ;
	}
}
?>
                              <br />
                            <br /></td>
                          </tr>
                      </table></td>
                    </tr>
                  </tbody>
                </table>
            </div></td>
          </tr>
        </tbody>
      </table>
	
</div>
