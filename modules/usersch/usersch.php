
<div align="left">
	  <table cellspacing="0" cellpadding="0" width="100%" height=500 border="0">
        <tbody>
          <tr>
            <td vAlign=top><div align="center">
<?php 
//SEC-003: only a fully logged-in school account (username + password hash) may change the password
CheckUsersch($_SESSION['usersch_user'], $_SESSION['usersch_pwd']);
 if($_GET['op'] == "minepass_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไขข้อมูลส่วนตัว
	if($_GET['op']){
		//ดึงค่าของผู้ดูแลระบบออกมา	
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE username='".$_SESSION['usersch_user']."' ");
//		$res[user] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$_GET[id]."' ");
		$arr['usersch'] = $db->fetch($res['usersch']);
		$db->closedb ();
			if(!$_POST['USERNAME'] ){
				$ProcessOutput .= "<BR><BR>";
				$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\"><BR><BR>";
				$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>คุณไม่ได้แทรกรูปภาพประจำตัวคุณ</B></FONT><BR><BR>";
				$ProcessOutput .= "<A HREF=\"javascript:history.go(-1);\"><B>กลับไปแก้ไข</B></A>";
				$ProcessOutput .= "</CENTER>";
				$ProcessOutput .= "<BR><BR>";
			}else{
				$User_User = $_SESSION['usersch_user'];
				if($_POST['PASSWORD']){
					$NewPass = md5($_POST['PASSWORD']);
					$URLre = "?name=user";
					session_unset();
					session_destroy();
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
				$db->update_db(TB_usersch,array(
					//SEC-003: the username is read-only; never rename the account from POST
					"password"=>"$NewPass",
					"update_date"=>"".TIMESTAMP.""
				)," username='$User_User' ");
				$db->closedb ();
				$ProcessOutput .= "<BR><BR>";
				$ProcessOutput .= "<CENTER><A HREF=\"".$URLre."\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
				$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการเปลี่ยนรหัสเรียบร้อยแล้ว</B></FONT><BR><BR>";
				$ProcessOutput .= "<A HREF=\"index.php\"><B>กรุณารอคลิกเข้าสู่ระบบ</B></A>";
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
	if($_GET['op']){
		//ดึงค่าของผู้ดูแลระบบออกมา
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE username='".$_SESSION['usersch_user']."' ");
		$arr['usersch'] = $db->fetch($res['usersch']);
		$db->closedb ();
?>
                              <form method="post" name="frmregis" action="?name=usersch&amp;file=usersch&amp;op=minepass_edit&amp;action=edit" enctype="multipart/form-data" onSubmit="return checkregis()">
<BR><BR>
                                <table width="500" >
                                  <tr>
                                    <td>
									<div align="right"><b>ชื่อผู้ใช้ :</b></div></td>
                                    <td align="left"><input type="hidden" name="USERNAME" size="40" value="<?=$arr['usersch']['username'];?>" readonly="readonly" style="color=#FF0000;" /><?=$arr['usersch']['username'];?></td>
                                  </tr>
                                  <tr>
                                    <td><div align="right"><b>รหัสผ่านใหม่ </b></div></td>
                                   <td align="left"><input type="password" name="PASSWORD" size="20" value="" />&nbsp;<input type="submit" value=" บันทึก " /></td>
                                  </tr>
                                  <tr>
                                    <td><div align="right"></div></td>
                                    <td></td>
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
</td>
          </tr>
        </tbody>
      </table>
	
</div>
