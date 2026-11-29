<?php  CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']); //SEC-024: account editing is admin-only (decided 2026-10-22) ?>

<SCRIPT LANGUAGE='JAVASCRIPT' TYPE='TEXT/JAVASCRIPT'>
 <!--
var win=null;
function NewWindow(mypage,myname,w,h,pos,infocus){
if(pos=="random"){myleft=(screen.width)?Math.floor(Math.random()*(screen.width-w)):100;mytop=(screen.height)?Math.floor(Math.random()*((screen.height-h)-75)):100;}
if(pos=="center"){myleft=(screen.width)?(screen.width-w)/2:100;mytop=(screen.height)?(screen.height-h)/2:100;}
else if((pos!='center' && pos!="random") || pos==null){myleft=0;mytop=20}
settings="width=" + w + ",height=" + h + ",top=" + mytop + ",left=" + myleft + ",scrollbars=yes,location=no,directories=no,status=no,menubar=no,toolbar=no,resizable=no";win=window.open(mypage,myname,settings);
win.focus();}
// -->
</script>
<div align="center">
	  <table cellspacing="0" cellpadding="0" width="1005" height=450 border="0">
                  <tbody>
                    <tr>
                      <td align="center" Valign="top">
                              <table width="700" align="center" cellspacing="0" cellpadding="0" border="0">		
                                <tr>
                                  <td align="left"><br />
                                     
                                      <!-- แสดงผลรายการ -->
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE username='".$_SESSION['usersch_user']."' ");
		$arr['usersch'] = $db->fetch($res['usersch']);
?>
                                      <?php 
//////////////////////////////////////////// แสดงรายชื่อ
if($_GET['op'] == ""){
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 150 ;
$SUMPAGE = $db->num_rows(TB_user,"id","status='4'");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;
?>
                                        <table width="100%" align="center" cellspacing="2" cellpadding="1" >
                                          <tr bgcolor="#990000" height="25">
											<td><div align="center"><font color="#FFFFFF"><b>edit</b></font></div></td>
                                            <td><div align="center"><font color="#FFFFFF"><b>ชื่อผู้ใช้</b></font></div></td>
                                            <td><div align="center"><font color="#FFFFFF"><b>ชื่อ - นามสกุล</b></font></div></td>
											<td><div align="center"><font color="#FFFFFF"><b>ตำแหน่ง ผอ.ร.ร.</b></font></div></td>
											<td><div align="center"><font color="#FFFFFF"><b>สิทธิการใช้</b></font></div></td>
                                            <td><div align="center"><font color="#FFFFFF"><b>เปิด/ปิด การใช้</b></font></div></td>

                                           
                                          </tr>
                                          <?php 
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE  status='4' ORDER BY id DESC LIMIT $goto, $limit ");
while($arr['user'] = $db->fetch($res['user'])){
	$res['groups'] = $db->select_query("SELECT * FROM ".TB_ADMIN_GROUP." WHERE id='".$arr['user']['level']."'  ");
	$arr['groups'] = $db->fetch($res['groups']);
$res['working'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE id='".$arr['user']['working']."'  ");
	$arr['working'] = $db->fetch($res['working']);
$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE id='".$arr['user']['sangkad']."'  ");
	$arr['usersch'] = $db->fetch($res['usersch']);
?>
                                          <tr bgcolor="#FFFF99">
											<td width="40" ><a href="?name=user&amp;file=usersch_school&amp;op=minepass_edit&amp;id=<?php  echo $arr['user']['id'];?>"><img src="images/edits.png" border="0" alt="แก้ไข" /></a></td>
                                            <td width="80"> <?php echo $arr['user']['username'];?></td>
                                            <td width="150" ><?php  echo $arr['user']['category_name'];?></td>
											<td width="220" ><?php  echo $arr['user']['posit'];?><?php  echo $arr['usersch']['name'];?></td>
                                            <td  width="100" ><?php  echo $arr['groups']['name'];?></td>

											<?php  
											if  ($arr['user']['status']=='4'){  // ตรวจสิทธิ์ ผอ.Fi'giupo ============================================ 
											?>
											<td align="center" width="120" >
<form method="post" action="?name=usersch&file=usersch_schoolout&op=minepass_edit&action=edit&id=<?php  echo $arr['user']['id'];?>" enctype="multipart/form-data">   
 <INPUT TYPE="hidden" NAME="WORKING" VALUE="0" >
 <INPUT TYPE="hidden" NAME="LEVEL" VALUE="<?=$arr['user']['level'];?>" >
 <INPUT TYPE="hidden" NAME="STATUS" VALUE="2" >
<input type="hidden" name="PASSWORD" size="40" value="111111"  id="PASSWORD" />
<button type="submit" name="submit" class="btn <?= ((string)($arr['user']['status'] ?? '') === '2') ? 'btn-outline-danger' : 'btn-outline-success' ?> btn-sm py-0 px-2" title="ปิดการใช้งาน"><?= ((string)($arr['user']['status'] ?? '') === '2') ? 'ปิด' : 'เปิด' ?></button>


                                    </form>
											</td>
											<?php 
											} else 	if   ($arr['user']['status']=='2'){  // ตรวจสิทธิ์ รอง ผอ.เขต ============================================ 
											?>
											<td align="center" width="60" >
											<a href="?name=user&amp;file=user_school&amp;op=minepass_edit&amp;id=<?php  echo $arr['user']['id'];?>"><font color="#FF0000"><img src="images/<?php  echo $arr['user']['status'];?>.png"></font></a> 
											</td>
											<?php  } ?>
                                            

                                          </tr>
                                          <tr>
                                            <td colspan="6" height="1" class="dotline"></td>
                                          </tr>
                                          <?php 
 } 
?>
                                        </table>
                                      
                                      </form>
                                    <?php 
	SplitPage($page,$totalpage,"?name=admin&file=user_school");
	echo $ShowSumPages ;
	echo "<BR>";
	echo $ShowPages ;
	echo "<BR><BR>";

$res['groupstext'] = $db->select_query("SELECT * FROM ".TB_ADMIN_GROUP." ORDER BY id ");
while ($arr['groupstext'] = $db->fetch($res['groupstext']))
   {
		echo "<LI><B>".$arr['groupstext']['name']." : </B>".$arr['groupstext']['description']."</LI>";
   }
$db->closedb ();

}
else if($_GET['op'] == "user_add" AND $_GET['action'] == "add"){
	//////////////////////////////////////////// กรณีเพิ่ม User Admin Database
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
	if($_GET['id']){
	$SQLwhere = " id='".$_GET['id']."' ";
	$SQLwhere4 = " WHERE id='".$_GET['id']."' ";
	}
	$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." $SQLwhere4  ORDER BY id DESC LIMIT 1  ");
	while ($arr['usersch'] = $db->fetch($res['usersch'])){

	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	if (!$_POST['WORKING'] OR !$_POST['POSIT'] OR !$_POST['SANGKAD'] OR !$_POST['CATEGORY_NAME']OR !$_POST['STATUS']OR !$_POST['COTTON']){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
			}
	//ตรวจสอบมี user นี้หรือยัง
	$res['user'] = $db->select_query("SELECT id FROM ".TB_user." WHERE username='".mysql_real_escape_string((string)($_POST['USERNAME'] ?? ''))."' ");
	$rows['user'] = $db->rows($res['user']); 
	$db->closedb ();
		if($rows['user']){
			$ProcessOutput .= "<BR><BR>";
			$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\"><BR><BR>";
			$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ชื่อสมาชิกเวป : ".$_POST['USERNAME']." มีในระบบแล้วไม่สามารถเพิ่มได้</B></FONT><BR><BR>";
			$ProcessOutput .= "<A HREF=\"javascript:history.go(-1);\"><B>กลับไปแก้ไข</B></A>";
			$ProcessOutput .= "</CENTER>";
			$ProcessOutput .= "<BR><BR>";
		}else{
		
		/*require("includes/class.resizepic.php");
		$FILE = $_FILES['FILE'];
		if (($FILE['type']!="image/jpg") AND ($FILE['type']!="image/jpeg") AND ($FILE['type']!="image/pjpeg")){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณาใช้ไฟล์นามสกุล jpg เท่านั้น')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}else{
			@copy ($FILE['tmp_name'] , "usericon/".TIMESTAMP.".jpg" );
			$original_image = "usericon/".TIMESTAMP.".jpg" ;
			$desired_width = _Iuser_W ;
			$desired_height = _Iuser_H ;
			$image = new hft_image($original_image);
			$image->resize($desired_width, $desired_height, '0');
			$image->output_resized("usericon/".TIMESTAMP.".jpg", "JPG");
		}		
		*/
			//ทำการเพิ่มข้อมูลลงดาต้าเบส
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$db->add_db(TB_user,array(
				"username"=>"$_POST[USERNAME]",
				"password"=>"".md5($_POST['PASSWORD'])."",
				"category_name"=>"$_POST[CATEGORY_NAME]",
				"posit"=>"$_POST[POSIT]",
				"working"=>"$_POST[WORKING]",
				"sangkad"=>"$_POST[SANGKAD]",
				"school"=>"$_POST[SCHOOL]",
				"cotton"=>"$_POST[COTTON]",
				"level"=>"$_POST[LEVEL]",
				"post_date"=>"".TIMESTAMP."",
			    "update_date"=>"".TIMESTAMP."",
				"status"=>"$_POST[STATUS]"
			));
			$db->closedb ();

			$ProcessOutput .= "<BR><BR>";
			$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
			$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการเพิ่มชื่อสมาชิกเวป : ".$_POST['USERNAME']." เข้าสู่ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
			$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=user&file=editschool&sangkad=".$arr['usersch']['id']."\">";
			$ProcessOutput .= "</CENTER>";
			$ProcessOutput .= "<BR><BR>";
		}
		}
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "user_add"){
	//////////////////////////////////////////// กรณีเพิ่ม User Admin Form
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){

if($_GET['id']){
	$SQLwhere = " id='".$_GET['id']."' ";
	$SQLwhere4 = " WHERE id='".$_GET['id']."' ";
}
$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." $SQLwhere4  ORDER BY id DESC LIMIT 1  ");
while ($arr['usersch'] = $db->fetch($res['usersch'])){
?>
                                      <form method="post" action="?name=user&amp;file=usersch_school&amp;op=user_add&amp;action=add&amp;id=<?php  echo $arr['usersch']['id'];?>" enctype="multipart/form-data">
                                        <table width="700" bgcolor=CCFFDD><CENTER>แก้ไขข้อมูลบุคลากร<?=$arr['usersch']['name'];?></CENTER>
                                          <tr>
                                            <td width="150">
											<div align="right"><b>ชื่อผู้ใช้ :</b></div></td>
                                            <td><input type="text" name="USERNAME" size="40" id="USERNAME" /> *** อักษรภาษาอังกฤษ/ตัวเลข</td>
                                          </tr>
                                          <tr>
                                            <td><div align="right"><b>รหัสผ่าน :</b></div></td>
                                            <td><input type="password" name="PASSWORD" size="40" id="PASSWORD" />*** อักษรภาษาอังกฤษ/ตัวเลข</td>
                                          </tr>
                                          <tr>
                                            <td><div align="right"><b>ชื่อ - นามสกุล :</b></div></td>
                                            <td><input type="text" name="CATEGORY_NAME" size="40" id="CATEGORY_NAME" />  ***ภาษาไทย
													<input type="hidden" name="SANGKAD"   value="<?=$arr['usersch']['id'];?>">
													<input type="hidden" name="SCHOOL"   value="<?=$arr['usersch']['name'];?>">
											</td>
                                          </tr>
											<tr>
                                            <td><div align="right"><b> ตำแหน่ง :</b></div></td>
                                            <td><SELECT NAME="POSIT"><option></option>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['position'] = $db->select_query("SELECT * FROM ".TB_POSITION_CAT." WHERE school='2' ORDER BY id ASC ");
while ($arr['position'] = $db->fetch($res['position'])){
	   echo "<option value=\"".$arr['position']['category_name']."\"";
	   echo ">".$arr['position']['category_name']."</option>";
}
$db->closedb ();
?>
</SELECT>	</td>

 </tr>

 <tr>
                                            <td><div align="right"><b>กลุ่ม :</b></div></td>
                                            <td><SELECT NAME="WORKING"><option></option>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['category'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE status='4' or status='5' ORDER BY id ");
while ($arr['category'] = $db->fetch($res['category'])){
	   echo "<option value=\"".$arr['category']['level']."\"";
	   echo ">".$arr['category']['category_name']."</option>";
}
$db->closedb ();
?>
</SELECT>	
</td>
</tr>
										 <tr>
                                            <td><div align="right"><b>ฝ่าย :</b></div></td>
                                            <td><SELECT NAME="COTTON"><option></option>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['cotton'] = $db->select_query("SELECT * FROM ".TB_COTTON_CAT." WHERE status='1' ORDER BY id ");
while ($arr['cotton'] = $db->fetch($res['cotton'])){
	   echo "<option value=\"".$arr['cotton']['id']."\"";
	   echo ">".$arr['cotton']['category_name']."</option>";
}
$db->closedb ();
?>
</SELECT></td>
 </tr> 
    
										<tr>
										<td><div align="right"><b>สิทธิการใช้ :</b></div></td>
                                         <td><div align="left">
										<input type="hidden" name="LEVEL"   value="3">
										 <input type="radio" name="STATUS"  id="status" value="4"> ผ.อ.ร.ร.
										<input type="radio" name="STATUS"  id="status" value="5"> รอง ผอ.
										<input type="radio" name="STATUS"  id="status" value="5"> ครูและบุคลากร
										 </div></td>
                                          </tr>
              
                                          <tr>
                                         <td><div align="right">
										 </div></td>
                                          <td><input type="submit" value=" เพิ่มสมาชิก" /></td>
                                          </tr>
                                        </table>
                                    </form>
<?php 
}
 ?>
                                    <?php 
	}else{
		//กรณีไม่ผ่าน
		echo  $PermissionFalse ;
	}
}

else if($_GET['op'] == "user_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ User Admin Multi
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$db->del(TB_user," id='".$value."' "); 
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบรายการผู้ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=user\"><B>กลับหน้า จัดการสมาชิกเวป</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "user_del"){
	//////////////////////////////////////////// กรณีลบ User Admin Form
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->del(TB_user," id='".$_GET['id']."' "); 
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบผู้ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=user\"><B>กลับหน้า จัดการสมาชิกเวป</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "minepass_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไขข้อมูลส่วนตัว
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$res[user] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$_GET['id']."' ");
		$arr['user'] = $db->fetch($res['user']);
		$db->closedb ();
			if (!$_POST['WORKING'] OR !$_POST['POSIT'] OR !$_POST['SANGKAD'] OR !$_POST['CATEGORY_NAME'] OR !$_POST['STATUS'] OR !$_POST['COTTON']){
				$ProcessOutput .= "<BR><BR>";
				$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\"><BR><BR>";
				$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>กรุณากรอกข้อมูลต่างๆให้ครบถ้วน</B></FONT><BR><BR>";
				$ProcessOutput .= "<A HREF=\"javascript:history.go(-1);\"><B>กลับไปแก้ไข</B></A>";
				$ProcessOutput .= "</CENTER>";
				$ProcessOutput .= "<BR><BR>";
			}else{
				$User_User = $_GET['id'];                     //$_SESSION[admin_user];
				if($_POST['PASSWORD']){
					$NewPass = md5($_POST['PASSWORD']);
					$URLre = "?name=admin&file=user_cp";
					//session_unset();
					//session_destroy();
				}else{
					$NewPass = $_POST['oldpass'];
					$URLre = "?name=admin&file=user_cp";
				}
				
		/*require("includes/class.resizepic.php");
		$FILE = $_FILES['FILE'];
		if ((($FILE['type']!="image/jpg") AND ($FILE['type']!="image/jpeg") AND ($FILE['type']!="image/pjpeg")) AND $FILE['size']){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณาใช้ไฟล์นามสกุล jpg เท่านั้น')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}else{
			@copy ($FILE['tmp_name'] , "usericon/".$arr[user][post_date].".jpg" );
			$original_image = "usericon/".$arr[user][post_date].".jpg" ;
			$desired_width = _Iuser_W ;
			$desired_height = _Iuser_H ;
			$image = new hft_image($original_image);
			$image->resize($desired_width, $desired_height, '0');
			$image->output_resized("usericon/".$arr[user][post_date].".jpg", "JPG");
		}
		*/		
				//ทำการแก้ไขข้อมูลลงดาต้าเบส
				$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
				$db->update_db(TB_user,array(
					"username"=>"$_POST[USERNAME]",
					"password"=>"$NewPass",
					"category_name"=>"$_POST[CATEGORY_NAME]",
					"posit"=>"$_POST[POSIT]",
					"working"=>"$_POST[WORKING]",
					"sangkad"=>"$_POST[SANGKAD]",
					"school"=>"$_POST[SCHOOL]",
					"cotton"=>"$_POST[COTTON]",
					"level"=>"$_POST[LEVEL]",		
					"status"=>"$_POST[STATUS]",
					"update_date"=>"".TIMESTAMP.""							
//				)," username='$Admin_User' ");
			)," id='$_GET[id]' ");				
				$db->closedb ();
				$ProcessOutput .= "<BR><BR>";
				$ProcessOutput .= "<CENTER><A HREF=\"".$URLre."\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
				$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการแก้ไขข้อมูลเรียบร้อยแล้ว</B></FONT><BR><BR>";
				$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=approvalkru&file=editareasch&sangkad=".$arr['user']['sangkad']."\">";
				$ProcessOutput .= "</CENTER>";
				$ProcessOutput .= "<BR><BR>";
		}
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "minepass_edit"){
	//////////////////////////////////////////// กรณีแก้ไขข้อมูลส่วนตัว
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
		//ดึงค่าของสมาชิกเวปออกมา
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$res[user] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$_GET['id']."' ");		
		$arr['user'] = $db->fetch($res['user']);
		$db->closedb ();
?>
                                      <form method="post" action="?name=user&file=usersch_school&op=minepass_edit&action=edit&id=<?php  echo $arr['user']['id'];?>" enctype="multipart/form-data">
                                        <table width="100%">
                                          <tr>
                                            <td width="150">
											<div align="right"><b>ชื่อผู้ใช้ :</b></div></td>
                                            <td><input name="USERNAME" type="text" id="USERNAME" style="color=#FF0000;" value="<?=$arr['user']['username'];?>" size="40" /></td>
                                          </tr>	
                                          <tr>
                                            <td><div align="right"><b>รหัสผ่าน :</b></div></td>
                                            <td><input type="password" name="PASSWORD" size="40" value="" id="PASSWORD" /></td>
                                          </tr>
                                          <tr>
                                            <td><div align="right"><b>ชื่อ - นามสกุล :</b></div></td>
                                            <td><input name="CATEGORY_NAME" type="text" id="CATEGORY_NAME" value="<?=$arr['user']['category_name'];?>" size="40" /></td>
                                          </tr>
<tr>
                                            <td><div align="right"><b>ตำแหน่ง :</b></div></td>
                                            <td><SELECT NAME="POSIT"><option></option>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['position'] = $db->select_query("SELECT * FROM ".TB_POSITION_CAT." WHERE school='2' ORDER BY id ASC ");
while ($arr['position'] = $db->fetch($res['position'])){
	   echo "<option value=\"".$arr['position']['category_name']."\"";
if($arr['position']['category_name'] == $arr['user']['posit']){echo " Selected";};
	   echo ">".$arr['position']['category_name']."</option>";
}
$db->closedb ();
?>
</SELECT>	</td>
                                          </tr>

<tr>

                                            <td><div align="right"><b>กลุ่ม</b></div></td>
 <td><SELECT NAME="WORKING"><option></option>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['category'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE status='4' or status='5'ORDER BY id ");
while ($arr['category'] = $db->fetch($res['category'])){

echo "<option value=\"".$arr['category']['level']."\" ";
		if($arr['category']['level'] == $arr['user']['working']){echo " Selected";};
		echo ">".$arr['category']['category_name']."</option>";

}
$db->closedb ();
?>
</SELECT>	
</td>
</tr>
 <tr>
                                            <td><div align="right"><b>โรงเรียน</b></div></td>
 <td><SELECT NAME="SANGKAD"><option></option>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE radab='1' ORDER BY id ");
while ($arr['usersch'] = $db->fetch($res['usersch'])){
	   echo "<option value=\"".$arr['usersch']['id']."\"";
if($arr['usersch']['id'] == $arr['user']['sangkad']){echo " Selected";};
	   echo ">".$arr['usersch']['name']."</option>";
}
$db->closedb ();
?>

</SELECT>	</td>
</tr>
<tr>
                                            <td><div align="right"><b>ยืนยันโรงเรียน :</b></div></td>
 <td><SELECT NAME="SCHOOL"><option></option>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE radab='1' ORDER BY id ");
while ($arr['usersch'] = $db->fetch($res['usersch'])){
	   echo "<option value=\"".$arr['usersch']['name']."\"";
if($arr['usersch']['name'] == $arr['user']['school']){echo " Selected";};
	   echo ">".$arr['usersch']['name']."</option>";
}
$db->closedb ();
?>

</SELECT>	</td>

                                          </tr>
 <tr>
                                            <td><div align="right"><b>ฝ่าย :</b></div></td>
                                            <td><SELECT NAME="COTTON"><option></option>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['cotton'] = $db->select_query("SELECT * FROM ".TB_COTTON_CAT."  ORDER BY id  ");
while ($arr['cotton'] = $db->fetch($res['cotton'])){
	   echo "<option value=\"".$arr['cotton']['id']."\"";
if($arr['cotton']['id'] == $arr['user']['cotton']){echo " Selected";};
	   echo ">".$arr['cotton']['category_name']."</option>";
}
$db->closedb ();
?>
</SELECT></td>
                                          </tr>
								<tr>
                                            <td><div align="right"><b>ปฏิบัติหน้าที่ :</b></div></td>
                                            <td><select name="LEVEL" id="LEVEL">
                                                <?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['groups'] = $db->select_query("SELECT * FROM ".TB_ADMIN_GROUP." WHERE   id='3' ORDER BY id ");
   while ($arr['groups'] = $db->fetch($res['groups']))
   {
		echo "<option value=\"".$arr['groups']['id']."\" ";
		if($arr['groups']['id'] == $arr['user']['level']){echo " Selected";};
		echo ">".$arr['groups']['name']."</option>";
   }
$db->closedb ();
?>
         </select>
		 </td>                                          
		 </tr>
										<tr>
										<td><div align="right"><b>สิทธิการใช้ :</b></div></td>
                                         <td><div align="left">
										 <input type="radio" name="STATUS"  id="status" value="4"> ผ.อ.ร.ร.
										<input type="radio" name="STATUS"  id="status" value="5"> รอง ผอ.
										<input type="radio" name="STATUS"  id="status" value="5"> ครูและบุคลากร
										 </div></td>
                                          </tr>                  
                                          <tr>
                                            <td></td>
                                            <td><input type="submit" value=" แก้ไขข้อมูลส่วนตัว " />
                                                <input type="hidden" name="oldpass" value="<?=$arr['user']['password'];?>" /></td>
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
                                    <br />
                                  </td>
                                </tr>
                              </table>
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
