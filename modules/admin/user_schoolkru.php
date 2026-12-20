<?php  CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']); //SEC-036 ?>

  <table cellspacing="0" cellpadding="0" width="1005" height=450 border="0">
                  <tbody>
                    <tr>
                      <td Valign="top" align="center" >
<table width=100%  border="0" align="right" cellpadding="0" cellspacing="0">
    <tr class="unnamed1">
		<td  width="600" class="unnamed2">
		<b><img src="images/icon/plus.gif" border="0" align="absmiddle" /> <a href="?name=admin&amp;file=main">หน้าหลักผู้ดูแลระบบ</a> 
		&nbsp;&nbsp;&nbsp;<a href="?name=admin&amp;file=user_cp&amp;op=user_add"><img src="images/admin/user.gif"  border="0" align="absmiddle" /> เพิ่มผู้ใช้ใหม่</a> &nbsp;&nbsp;&nbsp;<a href="?name=admin&amp;file=user_cpstatus2"><img src="images/admin/user.gif"  border="0" align="absmiddle" /> จัดการผู้ใช้ในอดีต</a><br /> 
		</td>
		<td width="200" class="unnamed2">
			<div align="right">
			<strong>ระบุชื่อที่ต้องการค้นหา</strong>
			</div>
		</td>
		<td width="120">
			<label>
			</label>
				<input name="search" type="text" id="search" value="<?=htmlspecialchars((string)($_REQUEST['search'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
		</td>
      <td width="80">
        <div align="left">
          <input type="submit" name="Submit2" value="ค้นหา">
        </div></td>
    </tr>
  </table>
<?php 
//////////////////////////////////////////// แสดงรายชื่อ
if($_GET['op'] == ""){
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 300 ;
$SUMPAGE = $db->num_rows(TB_user,"id"," level='3'  and status='4'");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;
?>
                                 <table width="100%" align="center" cellspacing="2" cellpadding="1" >
                                          <tr bgcolor="#009900" height="25">
											<td width="30"><div align="center"><font color="#FFFFFF"><b>edit</b></font></div></td>
											<td width="75"><div align="center"><font color="#FFFFFF"><b>ลายเซ็น</b></font></div></td>
                                            <td width="80"><div align="center"><font color="#FFFFFF"><b>ชื่อผู้ใช้</b></font></div></td>
                                            <td width="150"><div align="center"><font color="#FFFFFF"><b>ชื่อ - นามสกุล</b></font></div></td>
											<td width="180"><div align="center"><font color="#FFFFFF"><b>ตำแหน่ง</b></font></div></td>
											<td width="180"><div align="center"><font color="#FFFFFF"><b>กลุ่ม</b></font></div></td>
											<td  width="120"><div align="center"><font color="#FFFFFF"><b>ปฏิบัติหน้าที่</b></font></div></td>
											<td  width="60"><div align="center"><font color="#FFFFFF"><b>กำหนด<BR>สิทธิ</b></font></div></td>
                                            <td width="50"><div align="center"><font color="#FFFFFF"><b>ปิด</b></font></div></td>

                                           
                                          </tr>
     <?php 
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE  level='3' and status='4' ORDER BY working DESC LIMIT $goto, $limit ");
while($arr['user'] = $db->fetch($res['user'])){
	$res['working'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE id='".$arr['user']['working']."'  ");
	$arr['working'] = $db->fetch($res['working']);
	$res['work'] = $db->select_query("SELECT * FROM ".TB_WORK_CAT." WHERE  id='".$arr['user']['work']."' ");
	$arr['work'] = $db->fetch($res['work']);
  if ($i%2==0) 
{
	?><tr bgcolor="#FFFFC6" class="unnamed1"><?php 
} else {
	?><tr bgcolor="ffffff" class="unnamed1"><?php 
} ?>

											<td><a href="?name=admin&amp;file=user_schoolkru&amp;op=minepass_edit&amp;id=<?php  echo $arr['user']['id'];?>"><img src="images/icon/edit.gif" border="0" alt="แก้ไข" /></a></td>
											<td align="center"><a href="javascript:NewWindow('popup2.php?name=admin&file=signaturesch&op=minepass_edit&showedit=<?php echo intval($arr['user']['id']);?>','acepopup','860','760','center','front');"><font color="#FF0000">ลายเซ็น</font></a></td>
                                            <td> <?php echo $arr['user']['username'];?></td>
                                            <td><?php  echo $arr['user']['category_name'];?></td>
											<td><?php  echo $arr['user']['posit'];?></td>
											<td><?php  echo $arr['user']['school'];?></td>
											<td><font color=red><?php  echo $arr['work']['category_name'];?></font></td>
											<td align="center" width="60" >
											<a href="?name=admin&amp;file=user_cp_odgroup2&amp;op=minepass_edit&amp;id=<?php  echo $arr['user']['id'];?>"><font color="#FF0000"><img src="images/icon_add.gif"></font></a> 
											</td>
											<?php  
											if  ($arr['user']['status']=='1'){  // 
											?>
											<td align="center" >
											<form method="post" action="?name=admin&file=user_cpout&op=minepass_edit&action=edit&id=<?php  echo $arr['user']['id'];?>" enctype="multipart/form-data">  
											<INPUT TYPE="hidden" NAME="WORKING" VALUE="0">
											<INPUT TYPE="hidden" NAME="LEVEL" VALUE="<?=$arr['user']['level'];?>">
											<INPUT TYPE="hidden" NAME="STATUS" VALUE="2">
											<input type="hidden" name="PASSWORD" size="40" value="111111"  id="PASSWORD"/>
											<button type="submit" name="submit" class="btn <?= ((string)($arr['user']['status'] ?? '') === '2') ? 'btn-outline-danger' : 'btn-outline-success' ?> btn-sm py-0 px-2" title="ปิดการใช้งาน"><?= ((string)($arr['user']['status'] ?? '') === '2') ? 'ปิด' : 'เปิด' ?></button>
											</form>
											</td>
											<?php 
											} else 	if   ($arr['user']['status']=='2'){  // แก้ไขสมาชิกในอดีต ============================================ 
											?>
											<td align="center" width="60" >
											<a href="?name=admin&amp;file=user_cp&amp;op=minepass_edit&amp;id=<?php  echo $arr['user']['id'];?>"><font color="#FF0000"><img src="images/<?php  echo $arr['user']['status'];?>.png"></font></a> 
											</td>
											<?php  } ?>
                                            

                                          </tr>

<?php 
	$i++;
 } 
?>
                                        </table>
                                      </form>
                                    <?php 
	SplitPage($page,$totalpage,"?name=admin&file=user_schoolkru");
	echo $ShowSumPages ;
	echo "<BR>";
	echo $ShowPages ;
	echo "<BR><BR>";
}
else 
 if($_GET['op'] == "user_add" AND $_GET['action'] == "add"){
	//////////////////////////////////////////// กรณีเพิ่ม User Admin Database
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){ //SEC-024
	if($_GET['id']){
	$SQLwhere = " id='".$_GET['id']."' ";
	$SQLwhere4 = " WHERE id='".$_GET['id']."' ";
	}
	$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." $SQLwhere4  ORDER BY id DESC LIMIT 1  ");
	while ($arr['usersch'] = $db->fetch($res['usersch'])){

	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	if (!$_POST['USERNAME'] OR !$_POST['WORKING'] OR  !$_POST['POSIT'] OR !$_POST['SANGKAD'] OR !$_POST['CATEGORY_NAME'] OR !$_POST['COTTON']  OR !$_POST['STATUS']){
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
				"school"=>"$_POST[SCHOOL]",
				"working"=>"$_POST[WORKING]",
				"sangkad"=>"$_POST[SANGKAD]",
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
			$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=admin&file=user_cp_school\">";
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
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){ //SEC-024

if($_GET['id']){
	$SQLwhere = " id='".$_GET['id']."' ";
	$SQLwhere4 = " WHERE id='".$_GET['id']."' ";
}
$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." $SQLwhere4  ORDER BY id DESC LIMIT 1  ");
while ($arr['usersch'] = $db->fetch($res['usersch'])){
?>	

                                      <form method="post" action="?name=admin&amp;file=user_schoolkru&amp;op=user_add&amp;action=add&id=<?php  echo $arr['usersch']['id'];?>" enctype="multipart/form-data">
									  -<CENTER><B>เพิ่มชื่อผู้ใช้</B>
                                        <table width="700" bgcolor=#ccFF99>
                                          <tr>
                                            <td width="150"><BR><div align="right"><b>ชื่อผู้ใช้ :</b></div></td>
                                            <td><BR><input type="text" name="USERNAME" size="40" id="USERNAME" /> *** อักษรภาษาอังกฤษ/ตัวเลข</td>
                                          </tr>
                                          <tr>
                                            <td><div align="right"><b>รหัสผ่าน :</b></div></td>
                                            <td><input type="password" name="PASSWORD" size="40" id="PASSWORD" />*** อักษรภาษาอังกฤษ/ตัวเลข</td>
                                          </tr>
                                          <tr>
                                            <td><div align="right"><b>ชื่อ - นามสกุล :</b></div></td>
                                            <td><input type="text" name="CATEGORY_NAME" size="40" id="CATEGORY_NAME" />  ***ภาษาไทย
											</td>
                                          </tr>
											<tr>
                                            <td><div align="right"><b> ตำแหน่ง :</b></div></td>
                                            <td><SELECT NAME="POSIT"><option></option>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['position'] = $db->select_query("SELECT * FROM ".TB_POSITION_CAT." WHERE school='1' ORDER BY id ASC ");
while ($arr['position'] = $db->fetch($res['position'])){
	   echo "<option value=\"".$arr['position']['category_name']."\"";
	   echo ">".$arr['position']['category_name']."</option>";
}
$db->closedb ();
?>
</SELECT>	</td>
                  </tr>
										 <tr>
                                            <td><div align="right"><b>โรงเรียน :</b></div></td>
                                            <td><SELECT NAME="SANGKAD"><option></option>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE radab='1' and status='1' ORDER BY name ");
while ($arr['usersch'] = $db->fetch($res['usersch'])){
	   echo "<option value=\"".$arr['usersch']['id']."\"";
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
$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE radab='1' and status='1' ORDER BY name ");
while ($arr['usersch'] = $db->fetch($res['usersch'])){
	   echo "<option value=\"".$arr['usersch']['name']."\"";
	   echo ">".$arr['usersch']['name']."</option>";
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
                                            <td><div align="right"><b>สิทธิการใช้งาน :</b></div></td>
                                            <td>  <select name="LEVEL" id="LEVEL">
											
                                                <?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['groups'] = $db->select_query("SELECT * FROM ".TB_ADMIN_GROUP." WHERE   id='3' ORDER BY id ");
   while ($arr['groups'] = $db->fetch($res['groups']))
   {
		echo "<option value=\"".$arr['groups']['id']."\">".$arr['groups']['name']."</option>";
   }
$db->closedb ();
?>
                                            </select>
											</td>
                                          </tr>
										<tr>
										<td><div align="right"><b>ระดับการใช้ :</b></div></td>
                                         <td><div align="left">
										 <input type="radio" name="STATUS"  id="status" value="4"> ผ.อ.ร.ร. - รักษาราชการแทน
										<input type="radio" name="STATUS"  id="status" value="5"> รอง ผอ.
										<input type="radio" name="STATUS"  id="status" value="5"> ครูและบุคลากร
										 </div>
										 </td>
                                          </tr>
										 <tr>
                                            <td><div align="right"><b>ฝ่าย :</b></div></td>
                                            <td>
											<SELECT NAME="COTTON"><option></option>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['cotton'] = $db->select_query("SELECT * FROM ".TB_COTTOM_CAT." WHERE status='1' ORDER BY id ");
while ($arr['cotton'] = $db->fetch($res['cotton'])){
	   echo "<option value=\"".$arr['cotton']['id']."\"";
	   echo ">".$arr['cotton']['category_name']."</option>";
}
$db->closedb ();
?>
</SELECT>	
											</td>
                                          </tr>                
                                          <tr>
                                         <td><div align="right"></div></td>
                                          <td><input type="submit" value=" เพิ่มสมาชิก" /></td>
                                          </tr>
                                        </table>
                                    </form>



								</CENTER>
   <?php 
}
	}else{
		//กรณีไม่ผ่าน
		echo  $PermissionFalse ;
	}
}
else if($_GET['op'] == "minepass_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไขข้อมูลส่วนตัว
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){ //SEC-024
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$res[user] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$_GET['id']."' ");
		$arr['user'] = $db->fetch($res['user']);
		$db->closedb ();
			if (!$_POST['USERNAME']  OR !$_POST['WORKING'] OR !$_POST['POSIT'] OR !$_POST['SANGKAD'] OR !$_POST['CATEGORY_NAME']  OR !$_POST['COTTON'] OR !$_POST['STATUS']){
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
				
				$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
				$db->update_db(TB_user,array(
					"username"=>"$_POST[USERNAME]",
					"password"=>"$NewPass",
					"category_name"=>"$_POST[CATEGORY_NAME]",
					"posit"=>"$_POST[POSIT]",
					"school"=>"$_POST[SCHOOL]",
					"working"=>"$_POST[WORKING]",
					"sangkad"=>"$_POST[SANGKAD]",
					"cotton"=>"$_POST[COTTON]",
					"level"=>"$_POST[LEVEL]",					
					"update_date"=>"".TIMESTAMP."",							
					"status"=>"$_POST[STATUS]"
//				)," username='$Admin_User' ");
			)," id='$_GET[id]' ");				
				$db->closedb ();
				$ProcessOutput .= "<BR><BR>";
				$ProcessOutput .= "<CENTER><A HREF=\"".$URLre."\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
				$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการแก้ไขข้อมูลเรียบร้อยแล้ว</B></FONT><BR><BR>";
			$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=admin&file=editschool&sangkad=".$arr['user']['sangkad']."\">";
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
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){ //SEC-024
		//ดึงค่าของสมาชิกเวปออกมา
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$res[user] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$_GET['id']."' ");		
		$arr['user'] = $db->fetch($res['user']);
		$db->closedb ();
?>
                                      <form method="post" action="?name=admin&file=user_schoolkru&op=minepass_edit&action=edit&id=<?php  echo $arr['user']['id'];?>" enctype="multipart/form-data">
                                        <table width="700">
แก้ไขข้อมูลผู้ใช้ระดับโรงเรียน
                                          <tr>
                                            <td width="150"><div align="right"><b>ชื่อผู้ใช้ :</b></div></td>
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
$res['position'] = $db->select_query("SELECT * FROM ".TB_POSITION_CAT." WHERE school='1' ORDER BY id ASC ");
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
                                            <td><div align="right"><b>โรงเรียน</b></div></td>
 <td><SELECT NAME="SANGKAD"><option></option>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE radab='1' ORDER BY name ");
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
                                            <td><div align="right"><b>ยืนยันโรงเรียน</b></div></td>
 <td><SELECT NAME="SCHOOL"><option></option>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE radab='1' ORDER BY name ");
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



<tr>

                                            <td><div align="right"><b>กลุ่ม</b></div></td>
 <td><SELECT NAME="WORKING"><option></option>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['category'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT."  WHERE status='4' or status='5' ORDER BY status ");
while ($arr['category'] = $db->fetch($res['category'])){

echo "<option value=\"".$arr['category']['level']."\" ";
		if($arr['category']['level'] == $arr['user']['working']){echo " Selected";};
		echo ">".$arr['category']['category_name']."</option>";

}
$db->closedb ();
?>
</SELECT>	</td>


                                          </tr>
								<tr>
                                            <td><div align="right"><b>สิทธิการใช้งาน :</b></div></td>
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
										<td><div align="right"><b>ระดับการใช้ :</b></div></td>
                                         <td><div align="left">
										 <input type="radio" name="STATUS"  id="status" value="4"> ผ.อ.ร.ร./รักษาราชการแทน
										<input type="radio" name="STATUS"  id="status" value="5"> รอง ผอ.
										<input type="radio" name="STATUS"  id="status" value="5"> ครูและบุคลากร
										 </div></td>
                                          </tr>
                    
                                            <td><div align="right"><b>ฝ่าย:</b></div></td>
                                            <td><SELECT NAME="COTTON"><option></option>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['cotton'] = $db->select_query("SELECT * FROM ".TB_COTTOM_CAT."  ORDER BY id  ");
while ($arr['cotton'] = $db->fetch($res['cotton'])){
	   echo "<option value=\"".$arr['cotton']['id']."\"";
if($arr['cotton']['id'] == $arr['user']['work']){echo " Selected";};
	   echo ">".$arr['cotton']['category_name']."</option>";
}
$db->closedb ();
?>
</SELECT></td>
                                          </tr>                                
                                          <tr>
                                            <td><div align="right"><b>ลายเซ็น :</b></div></td>
                                            <td>
                                              <?php
                                              $__sk_uid = intval($arr['user']['id'] ?? 0);
                                              $__sk_sign = 'laysen/' . $__sk_uid . '.jpg';
                                              clearstatcache(true, $__sk_sign);
                                              if ($__sk_uid > 0 && is_file($__sk_sign)) {
                                                  echo '<img data-sig-raw="1" src="' . htmlspecialchars($__sk_sign . '?v=' . @filemtime($__sk_sign), ENT_QUOTES, 'UTF-8') . '" alt="ลายเซ็น" style="max-height:52px;vertical-align:middle;margin-right:8px;" />';
                                              }
                                              ?>
                                              <a href="javascript:NewWindow('popup2.php?name=admin&file=signaturesch&op=minepass_edit&showedit=<?= $__sk_uid ?>','acepopup','860','760','center','front');" class="btn btn-outline-danger btn-sm">✍️ จัดการ / ปรับแต่งลายเซ็น (Popup)</a>
                                            </td>
                                          </tr>
                                          <tr>
                                            <td><div align="right"></div></td>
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

                                  </td>
                                </tr>
                              </table>
                          
            </div></td>
          </tr>
        </tbody>
      </table>
	  
</div>
