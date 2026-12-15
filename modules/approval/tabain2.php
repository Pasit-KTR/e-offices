
<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>

	<TABLE cellSpacing=0 cellPadding=0 width=1000 height=500 border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
		  <!-- user -->
				<TABLE width="800" align=center cellSpacing=0 cellPadding=0 border=0>
				<TR>
					<TD height="1" class="dotline"></TD>
				</TR>
				<TR>
					<TD>
<?php 
	if($_GET['op'] == "approval_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไข Database Edit
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['approval'] = $db->select_query("SELECT * FROM ".TB_APPROVAL." WHERE id='".$_GET['id']."' ");
		$arr['approval'] = $db->fetch($res['approval']);
		$db->closedb ();
		//require("includes/class.resizepic.php");
		//$FILE = $_FILES['FILE'];
		$FILES = $_FILES['filesw'];
		if (!$_POST['CATEGORY'] ){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
/*		}
		if ((( $FILE['type']!="image/gif" ) AND ($FILE['type']!="image/jpg") AND ($FILE['type']!="image/jpeg") AND ($FILE['type']!="image/pjpeg")) AND $FILE['size']){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณาใช้ไฟล์นามสกุล jpg เท่านั้น')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}else{
			@copy ($FILE['tmp_name'] , "approvalicon/".$arr[approval][post_date].".jpg" );
			$original_image = "approvalicon/".$arr[approval][post_date].".jpg" ;
			$desired_width = _Iapproval_W ;
			$desired_height = _Iapproval_H ;
			$image = new hft_image($original_image);
			$image->resize($desired_width, $desired_height, '0');
			$image->output_resized("approvalicon/".$arr[approval][post_date].".jpg", "JPG");
*/		}

		if ($FILES['tmp_name'] != '' )
{
			if (!empty($arr['approval']['full_text'])) @unlink("approval/" . $arr['approval']['full_text']);
                if ( $upload=copy( $FILES['tmp_name'], "approval/".TIMESTAMP."_$FILES[name]")) {
                }else{
                        print "<center><font color='red'>เกิดความผิดพลาด ไม่สามารถ UpLoad ไฟล์ $FILES[name] ได้</font></center><br>";
                }

		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_APPROVAL,array(
			"category"=>"o",
			"edit"=>"1",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();

} else {
		//ทำการแก้ไขข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_APPROVAL,array(
			"category"=>"o",
			"edit"=>"1",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();
}	
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลงทะเบียนส่งให้ธุรการ เรียบร้อยแล้ว</B></FONT><BR><BR>";
$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"0 ;url=?name=approval&op=approval_read&category=".$arr['user']['id']."\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "approval_edit"){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if(CheckLevelUser($_SESSION['user_user'], $_GET['op'])){
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['approval'] = $db->select_query("SELECT * FROM ".TB_APPROVAL." WHERE id='".$_GET['id']."' ");
		$arr['approval'] = $db->fetch($res['approval']);
		$db->closedb ();

		//อ่านค่าจากไฟล์ Text เพื่อแก้ไข
		$FileapprovalTopic = "approvaldata/".$arr['approval']['post_date'].".txt";
		$file_open = @fopen($FileapprovalTopic, "r");
		$TextContent = (is_resource($file_open) && ($__sz = (int)@filesize($FileapprovalTopic)) > 0 ? @fread($file_open, $__sz) : "");
		if (is_resource($file_open)) @fclose($file_open);
		$TextContent = stripslashes($TextContent);
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		?>

<FORM NAME="myform" METHOD=POST ACTION="?name=approval&file=tabain2&op=approval_edit&action=edit&id=<?=$_GET['id'];?>" enctype="multipart/form-data">
<BR><BR>
				<TABLE width="750" align=center cellSpacing=0 cellPadding=0 border=0>

 		<TR>
					<TD>
					<table width="750" border="0" cellspacing="0" cellpadding="0">
<tr>
    <td><TABLE cellSpacing=0 cellPadding=0 width=400 border=0 align="center" >


 	<TR>
				
			</TR>
	
			
			
		
			<TABLE cellSpacing=0 cellPadding=0 width=600 border=0 align="center" >
						

			</TABLE>
			<BR>

		<!-- Enable Comment -->
</td>
  </tr>


</table>	
					</TD>
				</TR>
				
				
			</TABLE>

 <table width="400" align="center"border="0" cellspacing="0" cellpadding="0" bgcolor=00CCFF>
      <tr> 
      <td><div align="center"><p align="center"><strong> <font color="#0000FF" size="2" face="Microsoft Sans Serif" dir="ltr" lang="th"> 
 <font color="#FF0000" size="3" face="MS Sans Serif"><B>ลงทะเบียนจัดเก็บ</B></font><BR>
</td></tr>
	<tr> 
      <td><div align="center">
		<INPUT TYPE="hidden" NAME="COMMENT1" VALUE="จัดเก็บแล้ว" readonly style=\"color: #FF0000">
	  <INPUT TYPE="hidden" NAME="CATEGORY" VALUE="4" readonly style=\"color: #FF0000">ทะเบียนสมุดไปราชการ	
	  
	
</td>
</tr>
<tr><td>
<table width="400" align="center" border="0" cellspacing="0" cellpadding="0">
  <tr>
	<td align="center"></td>
   
  </tr>
</table>
</td>
  </tr>
 <p>&nbsp;</p>
	  <tr> 
      <td colspan="4"><div align="center">
		<p>&nbsp;</p>
	<INPUT TYPE="submit" value=" บันทึกจัดเก็บ " name="submit"> 
	</div></td>
    </tr>
    </tr>
  </table>
</FORM>

<BR>
<BR><BR>
<?php 
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "approval_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevel($_SESSION['user_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['approval'] = $db->select_query("SELECT * FROM ".TB_APPROVAL." WHERE id='".$value."' ");
			$arr['approval'] = $db->fetch($res['approval']);
			$db->del(TB_APPROVAL," id='".$value."' "); 

			@unlink("approvaldata/".$arr['approval']['post_date'].".txt");
			@unlink("approvalicon/".$arr['approval']['post_date'].".jpg");
			@unlink("approval/".$arr['approval']['full_text']);
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=user&file=approval\"><B>กลับหน้า จัดการ</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "approval_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLevel($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$db->del(TB_APPROVAL," id='".$_GET[id]."' ");
			$res['approval'] = $db->select_query("SELECT * FROM ".TB_APPROVAL." WHERE id='".$_GET['id']."' ");
			$arr['approval'] = $db->fetch($res['approval']);
			$db->del(TB_APPROVAL," id='".$_GET['id']."' "); 

			@unlink("approvaldata/".$arr['approval']['post_date'].".txt");
			@unlink("approvalicon/".$arr['approval']['post_date'].".jpg");
			@unlink("approval/".$arr['approval']['full_text']);
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=approval\"><B>กลับหน้า จัดการขุมความรู้</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
?>
						<BR><BR>
					</TD>
				</TR>
			</TABLE>
			<BR><BR>
			<!-- Admin -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>