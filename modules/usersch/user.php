<?php 
CheckUsersch($_SESSION['usersch_user'], $_SESSION['usersch_pwd']);
?>
<script language="JavaScript">
function checkregis() {
if(document.frmregis.NAME.value=="") {
alert("กรุณากรอก ชื่อ-นามสกุล") ;
document.frmregis.NAME.select() ;
return false ;
}

if(document.frmregis.EMAIL.value=="") {
alert("กรุณากรอก อีเมล์") ;
document.frmregis.EMAIL.select() ;
return false ;
}

if(document.frmregis.ADDRESS.value=="") {
alert("กรุณากรอก ที่อยู่") ;
document.frmregis.ADDRESS.select() ;
return false ;
}

if(!check_number(document.frmregis.TEL.value) ){
alert('กรุณากรอก  เบอร์โทรศัพท์ เป็นตัวเลขเท่านั้น');
document.frmregis.TEL.select() ;
return false;
}

if(document.frmregis.TEL.value=="") {
alert("กรุณากรอก เบอร์โทรศัพท์") ;
document.frmregis.TEL.select() ;
return false ;
}

//********************************************
}
</script>
<div align="left">
	  <table cellspacing="0" cellpadding="0" width="100%" height=500 border="0">
        <tbody>
          <tr>
            <td vAlign=top><div align="center">
                <table cellspacing="0" cellpadding="0" width="500" border="0">
                  <tbody>
                    <tr>
                      <td><table width="100%">
                        <tr>
                          <td><div align="right"><a href="javascript:history.go(-1);" class="btn btn-outline-secondary btn-sm mb-2">⬅️ ย้อนกลับ</a></div></td>
                        </tr>
                      </table>
                    <table width="500"border="1">
                          <tr>
                            <td vAlign=top>
<?php 
 if($_GET['op'] == "minepass_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไขข้อมูลส่วนตัว
	if(CheckLevelUsersch($_SESSION['usersch_user'],$_GET['op'])){
		//ดึงค่าของผู้ดูแลระบบออกมา	
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE username='".$_SESSION['usersch_user']."' ");
//		$res[user] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$_GET[id]."' ");
		$arr['usersch'] = $db->fetch($res['usersch']);
		$db->closedb ();
			if(!$_POST['USERNAME'] OR !$_POST['NAME'] OR !$_POST['ADDRESS2']OR !$_POST['WEBSITE']OR !$_POST['EMAIL'] ){
				$ProcessOutput .= "<BR><BR>";
				$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\"><BR><BR>";
				$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>คุณไม่ได้แทรกรูปภาพประจำตัวคุณ</B></FONT><BR><BR>";
				$ProcessOutput .= "<A HREF=\"javascript:history.go(-1);\"><B>กลับไปแก้ไข</B></A>";
				$ProcessOutput .= "</CENTER>";
				$ProcessOutput .= "<BR><BR>";
			}else{
				$User_User = $_SESSION['usersch_user'];
				$__pw_changed = ((string)($_POST['PASSWORD'] ?? '') !== '');
				if($__pw_changed){
					$NewPass = md5($_POST['PASSWORD']);
					$URLre = "index.php";
				}else{
					//SEC-003: keep the stored hash; never take one from the browser
					$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
					$res['oldpass'] = $db->select_query("SELECT password FROM ".TB_usersch." WHERE username='".mysql_real_escape_string($_SESSION['usersch_user'])."' ");
					$arr['oldpass'] = $db->fetch($res['oldpass']);
					$NewPass = $arr['oldpass']['password'];
					$URLre = "?name=usersch&file=main";
				}
				
				//ทำการแก้ไขข้อมูลลงดาต้าเบส
				$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
				$__upd_sch = array(
					//SEC-003: the username is read-only; never rename the account from POST
					"password"=>"$NewPass",
					"name"=>"$_POST[NAME]",
					"address2"=>"$_POST[ADDRESS2]",
					"website"=>"$_POST[WEBSITE]",
					"email"=>"$_POST[EMAIL]",
					//SEC-018: the level is never taken from the browser (the form only re-posts the stored value)
					"address"=>"$_POST[ADDRESS]",
					"update_date"=>"".TIMESTAMP.""
				);
				$db->update_db(TB_usersch, $__upd_sch, " username='$User_User' ");
				$__auth_db = function_exists('mo_user_auth_db') ? (string)mo_user_auth_db() : '';
				if ($__auth_db !== '' && $__auth_db !== DB_NAME) {
					$db->connectdb($__auth_db, DB_USERNAME, DB_PASSWORD);
					$db->update_db(TB_usersch, $__upd_sch, " username='" . mysql_real_escape_string((string)$User_User) . "' ");
					$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
				}
				$db->closedb ();
				if ($__pw_changed) {
					mo_clear_auth_session($User_User);
				}
				$ProcessOutput .= "<BR><BR>";
				$ProcessOutput .= "<CENTER><A HREF=\"".$URLre."\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
				if ($__pw_changed) {
					$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>เปลี่ยนรหัสผ่านเรียบร้อยแล้ว ระบบกำลังออกจากระบบอัตโนมัติ กรุณาเข้าสู่ระบบใหม่</B></FONT><BR><BR>";
					$ProcessOutput .= "<A HREF=\"index.php\"><B>เข้าสู่ระบบใหม่ทันที</B></A>";
					$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"2;url=index.php\">";
				} else {
					$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการแก้ไขข้อมูลเรียบร้อยแล้ว</B></FONT><BR><BR>";
					$ProcessOutput .= "<A HREF=\"".$URLre."\"><B>กลับหน้าหลัก</B></A>";
					$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1;url=".$URLre."\">";
				}
				$ProcessOutput .= "</CENTER>";
		}
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "minepass_edit"){
	//////////////////////////////////////////// กรณีแก้ไขข้อมูลส่วนตัว
	if(CheckLevelUsersch($_SESSION['usersch_user'],$_GET['op'])){
		//ดึงค่าของผู้ดูแลระบบออกมา
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE username='".$_SESSION['usersch_user']."' ");
		$arr['usersch'] = $db->fetch($res['usersch']);
		$db->closedb ();
?>
                              <form method="post" name="frmregis" action="?name=usersch&amp;file=user&amp;op=minepass_edit&amp;action=edit" enctype="multipart/form-data" onSubmit="return checkregis()">
                                <table width="500" >
                                  <tr>
                                    <td><div align="right"><b>ชื่อผู้ใช้ :</b></div></td>
                                    <td align="left"><input type="hidden" name="USERNAME" size="40" value="<?=$arr['usersch']['username'];?>" readonly="readonly" style="color=#FF0000;" /><?=$arr['usersch']['username'];?></td>
                                  </tr>
                                  <tr>
                                    <td><div align="right"><b>รหัสผ่าน :</b></div></td>
                                   <td align="left"><input type="password" name="PASSWORD" size="40" value="" /></td>
                                  </tr>
                                  <tr>
                                    <td>&nbsp;</td>
                                    <td>&nbsp;</td>
                                  </tr>
                                  <tr>
                                    <td><div align="right"><b>ชื่อโรงเรียน :</b></div></td>
                                    <td align="left"><input type="text" name="NAME" size="40" value="<?=$arr['usersch']['name'];?>" /></td>
                                  </tr>
                                    <tr>
									<td><div align="right"><b>ที่อยู่ :</b></div></td>
                                   <td align="left"><input name="ADDRESS2" type="text" id="ADDRESS2" value="<?=$arr['usersch']['address2'];?>" size="40" />
                              </td>
                                  </tr>
                                  <tr>
									<td><div align="right"><b>website :</b></div></td>
                                   <td align="left"><input name="WEBSITE" type="text" id="WEBSITE" value="<?=$arr['usersch']['website'];?>" size="40" />
								</td>
                                  </tr>								  
                                  <tr>
                                    <td><div align="right"><b>เบอร์โทร :</b></div></td>
                                    <td align="left"><input name="EMAIL" type="text" id="EMAIL" value="<?=$arr['usersch']['email'];?>" size="40" /></td>
                                  </tr>
                                  <tr>
                                   <td align="left"><input name="ADDRESS" type="hidden" id="ADDRESS" value="<?=$arr['usersch']['address'];?>" size="40" />
                              </td>
                                  </tr>
                                  
                                 
									<tr>
                                    <td align="left"><input name="LEVEL" type="hidden" id="LEVEL" value="<?=$arr['usersch']['level'];?>" readonly="readonly" style="color=#FF0000;" /></td>
                                  </tr>
                                  <tr>
                                    <td><div align="right"></div></td>
                                    <td><input type="submit" value=" แก้ไขข้อมูลส่วนตัว " /></td>
                                  </tr>
                                </table>
                              </form>
<?php
require_once(dirname(dirname(dirname(__FILE__))) . '/includes/social_login.in.php');
mo_social_render_profile_widget('usersch', intval($arr['usersch']['id']));
require_once(dirname(dirname(dirname(__FILE__))) . '/includes/pwa_auth.in.php');
mo_pwa_auth_render_profile_widget('usersch', intval($arr['usersch']['id']), (string)($arr['usersch']['username'] ?? ''), (string)($arr['usersch']['category_name'] ?? ''));
?>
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
