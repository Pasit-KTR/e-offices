<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>


	<TABLE cellSpacing=0 cellPadding=0 width=100% height=500 border=0>
      <TBODY>
        <TR>
          <TD align=center vAlign=top>
		<BR><BR>
				<TABLE width="500"  align=center cellSpacing=0 cellPadding=0 border=0 background="images/1234.jpg">
				<TR>
					<TD height="1" class="dotline"></TD>
				</TR>
				<TR>
					<TD>
<BR>
<?php 
 if($_GET['op'] == "tkk2_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไข Database Edit
if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_TKK2." WHERE id='".$_GET['id']."' ");
		$arr['tkk2'] = $db->fetch($res['tkk2']);
		$db->closedb ();
		//require("includes/class.resizepic.php");
	//	$FILE = $_FILES['FILE'];
		//$FILE = $_FILES['FILE'];
		if (!$_POST['CATESCHOOL']){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}
	/*	if ((( $FILE['type']!="image/gif" ) AND ($FILE['type']!="image/jpg") AND ($FILE['type']!="image/jpeg") AND ($FILE['type']!="image/pjpeg")) AND $FILE['size']){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณาใช้ไฟล์นามสกุล jpg เท่านั้น')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}else{
			@copy ($FILE['tmp_name'] , "tkk2icon/".$arr[tkk2][post_date].".jpg" );
			$original_image = "tkk2icon/".$arr[tkk2][post_date].".jpg" ;
			$desired_width = _Itkk2_W ;
			$desired_height = _Itkk2_H ;
			$image = new hft_image($original_image);
			$image->resize($desired_width, $desired_height, '0');
			$image->output_resized("tkk2icon/".$arr[tkk2][post_date].".jpg", "JPG");
		}
*/
		if ($filesw != '' )
{
			   unlink($arr['tkk2']['full_text'] ,"tkk2/".$arr['tkk2']['full_text']);
               if ( $upload=copy( $filesw, "tkk2/".TIMESTAMP."_$filesw_name")) {
                }else{
                        print "<center><font color='red'>เกิดความผิดพลาด ไม่สามารถ UpLoad ไฟล์ $files_name ได้</font></center><br>";
}


		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK2,array(
			"category"=>"$_POST[CATEGORY]",
			"cateschool"=>"$_POST[CATESCHOOL]",
			"namecom"=>"$_POST[NAMECOM]",
			"edit"=>"$_POST[EDIT]",
			"group_ska"=>"$_POST[GROUP_SKA]",
			"sentback"=>"",
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();

} else {
		//ทำการแก้ไขข้อมูลลงดาต้าเบส
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK2,array(
			"category"=>"$_POST[CATEGORY]",
			"cateschool"=>"$_POST[CATESCHOOL]",
			"namecom"=>"$_POST[NAMECOM]",
			"edit"=>"$_POST[EDIT]",
			"group_ska"=>"$_POST[GROUP_SKA]",
			"sentback"=>"",
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();
}
		
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการส่งคืน เรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=tkk2&category=".$arr['user']['id']."\"><B>กลับหน้าหลักเอกสาร</B></A>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"2 ;url=?name=tkk2&op=tkk2_read&category=".$arr['user']['id']."\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk2_edit"){
	//////////////////////////////////////////// กรณีแก้ไข Form
if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_TKK2." WHERE id='".$_GET['id']."' ");
		$arr['tkk2'] = $db->fetch($res['tkk2']);
		$db->closedb ();


	//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		?>
<TABLE width="100%" align="center" cellSpacing=0 cellPadding=0 border=0>
<?php 
$_GET['id'] = intval($_GET['id']);
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_TKK2." WHERE id='".$_GET['id']."' ");
$arr['tkk2'] = $db->fetch($res['tkk2']);
$db->closedb ();
if(!$arr['tkk2']['id']){
	echo "<BR><BR><BR><BR><CENTER><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\" ><BR><BR><B>ไม่มีเรื่อง</B></CENTER><BR><BR><BR><BR>";
}else{
	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$q['Pageview'] = "UPDATE ".TB_TKK2." SET pageview = pageview+1 WHERE id = '".$_GET['id']."' ";
	$sql['Pageview'] = mysql_query ( $q['Pageview'] ) or sql_error ( "db-query",mysql_error() );

	$db->closedb ();
?>
				 <tr>
    <td  colspan="3"><B>เรื่อง : <?=$arr['tkk2']['topic'];?> <?=$Detail;?><br>
	<?php 
					 if($arr['tkk2']['full_text']){ 	  
?>
<a href="data/tkk2/<?=$arr['tkk2']['full_text'];?>"><b>ไฟล์ที่ 1</b></A>
		  <?php  } else {
		 echo "";
	 }?>
	 <?php 
					 if($arr['tkk2']['full_texts']){ 	  
?>
<a href="data/tkk2/<?=$arr['tkk2']['full_texts'];?>"><b>ไฟล์ที่ 2</b></A>
		  <?php  } else {
		 echo "";
	 }?>
	 <?php 
					 if($arr['tkk2']['full_textu']){ 	  
?>
<a href="data/tkk2/<?=$arr['tkk2']['full_textu'];?>"><b>ไฟล์ที่ 3</b></A>
		  <?php  } else {
		 echo "";
	 }?>
	 <?php 
					 if($arr['tkk2']['full_texto']){ 	  
?>
<a href="data/tkk2/<?=$arr['tkk2']['full_texto'];?>"><b>ไฟล์ที่ 4</b></A>
		  <?php  } else {
		 echo "";
	 }?>
	 </td>
  </tr>

<?php 
}
?>
			</TABLE>
<FORM NAME="myform" METHOD=POST ACTION="?name=tkk2&file=sentbackschool&op=tkk2_edit&action=edit&id=<?=$_GET['id'];?>" enctype="multipart/form-data">
<br>
 <table width="500" align="center" border="0" cellspacing="0" cellpadding="0">
	  <tr> 
      <td colspan="4" align="center">

<br><div align="center">
	<INPUT TYPE="hidden" NAME="CATESCHOOL" VALUE="<?=$arr['tkk2']['posted'];?>" readonly style=\"color: #FF0000">ส่งคืน <?=$arr['tkk2']['school'];?><br>
	<INPUT TYPE="text" NAME="GROUP_SKA" size=50>
	<INPUT TYPE="hidden" NAME="EDIT" VALUE="แก้ไข" readonly style=\"color: #FF0000">
	<INPUT TYPE="hidden" NAME="NAMECOM" VALUE="o" readonly style=\"color: #FF0000"><br>
	<INPUT TYPE="submit" value=" บันทึกส่งคืน" name="submit"> 
	</div></td>
    </tr>
  </table>
</FORM>
<BR><BR>
<?php 
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk2_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_TKK2." WHERE id='".$value."' ");
			$arr['tkk2'] = $db->fetch($res['tkk2']);
			$db->del(TB_TKK2," id='".$value."' "); 

			@unlink("tkk2data/".$arr['tkk2']['post_date'].".txt");
			@unlink("tkk2icon/".$arr['tkk2']['post_date'].".jpg");
			@unlink("tkk2/".$arr['tkk2']['full_text']);
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=tkk2\"><B>กลับหน้า จัดการ</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk2_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$db->del(TB_TKK2," id='".$_GET[id]."' ");
			$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_TKK2." WHERE id='".$_GET['id']."' ");
			$arr['tkk2'] = $db->fetch($res['tkk2']);
			$db->del(TB_TKK2," id='".$_GET['id']."' "); 

			@unlink("tkk2data/".$arr['tkk2']['post_date'].".txt");
			@unlink("tkk2icon/".$arr['tkk2']['post_date'].".jpg");
			@unlink("tkk2/".$arr['tkk2']['full_text']);
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=user&file=tkk2\"><B>กลับหน้า จัดการขุมความรู้</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
?>
				</TD>
				</TR>
			</TABLE>
			<!-- user -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>