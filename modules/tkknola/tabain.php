<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<script type="text/javascript">
function myoffice(val, group_num)
{
if(val==true)
{
	document.getElementById("group"+group_num+"").style.display="";
}
else
{
	document.getElementById("group"+group_num+"").style.display="none";
}

}
</script>
<script language="JavaScript">

//******************************************
function checkregis() {
  
if(document.myform.chk1.checked == false && document.myform.chk2.checked == false && document.myform.chk3.checked == false && document.myform.chk4.checked == false && document.myform.chk5.checked == false )   
{        
alert('คุณไม่ได้เลือกรายการ ');       
return false;    
}    

//********************************************
}
</script>
	<TABLE cellSpacing=0 cellPadding=0 width="100%"  height=450 border=0>
      <TBODY>
        <TR>
          <TD  vAlign=top>
				<TABLE width="100%" align=center cellSpacing=0 cellPadding=0 border=0>
				<TR>
					<TD>
<?php 
	if($_GET['op'] == "tkknola_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไข Database Edit
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkknola'] = $db->select_query("SELECT * FROM ".TB_TKKNOLA." WHERE id='".$_GET['id']."' ");
		$arr['tkknola'] = $db->fetch($res['tkknola']);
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
			@copy ($FILE['tmp_name'] , "tkknolaicon/".$arr[tkknola][post_date].".jpg" );
			$original_image = "tkknolaicon/".$arr[tkknola][post_date].".jpg" ;
			$desired_width = _Itkknola_W ;
			$desired_height = _Itkknola_H ;
			$image = new hft_image($original_image);
			$image->resize($desired_width, $desired_height, '0');
			$image->output_resized("tkknolaicon/".$arr[tkknola][post_date].".jpg", "JPG");
*/		}

		if ($FILES['tmp_name'] != '' )
{
			if (!empty($arr['tkknola']['full_text'])) @unlink("tkknola/" . $arr['tkknola']['full_text']);
                if ( $upload=copy( $FILES['tmp_name'], "tkknola/".TIMESTAMP."_$FILES[name]")) {
                }else{
                        print "<center><font color='red'>เกิดความผิดพลาด ไม่สามารถ UpLoad ไฟล์ $FILES[name] ได้</font></center><br>";
                }

		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKKNOLA,array(
			"category"=>"$_POST[CATEGORY]",
			"comment1"=>"".htmlspecialchars($_POST['COMMENT1'])."",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();

} else {
		//ทำการแก้ไขข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKKNOLA,array(
			"category"=>"$_POST[CATEGORY]",
			"comment1"=>"".htmlspecialchars($_POST['COMMENT1'])."",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();
}	
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการจัดเก็บ เรียบร้อยแล้ว</B></FONT><BR><BR>";
$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"0 ;url=?name=tkknola&op=tkknola_read&category=".$arr['user']['id']."\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkknola_edit"){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if(CheckLevelUser($_SESSION['user_user'], $_GET['op'])){
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkknola'] = $db->select_query("SELECT * FROM ".TB_TKKNOLA." WHERE id='".$_GET['id']."' ");
		$arr['tkknola'] = $db->fetch($res['tkknola']);
		$db->closedb ();

//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		?>

<FORM NAME="myform" METHOD=POST ACTION="?name=tkknola&file=tabain&op=tkknola_edit&action=edit&id=<?=$_GET['id'];?>" enctype="multipart/form-data" onSubmit="return checkregis()">
<BR>
<table width="600" align="center" background="images/1234.jpg" border="0" cellspacing="0" cellpadding="0">
      <tr> 
      <td><div align="center"><p align="center"><BR><B>นำส่งเจ้าหน้าที่วันลา</B><HR>
 <table width="600" align="center" border="0"  cellspacing="0" cellpadding="0">
<TR>
<TD>
<INPUT TYPE="hidden" NAME="COMMENT1"  VALUE="3" >
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
if (function_exists('mo_ensure_la_school_column')) {
	mo_ensure_la_school_column($db);
}
$nola_cat_uid = intval($arr['tkknola']['cat'] ?? ($arr['tkknola']['posted'] ?? 0));
$nola_owner = array();
if ($nola_cat_uid > 0) {
	$res_no = $db->select_query("SELECT id, status, level FROM " . TB_user . " WHERE id='{$nola_cat_uid}' LIMIT 1");
	$nola_owner = $res_no ? ($db->fetch($res_no) ?: array()) : array();
}
$is_nola_school = function_exists('mo_is_school_director_user')
	? mo_is_school_director_user($nola_owner)
	: (intval($nola_owner['status'] ?? 0) === 4 || (string)($nola_owner['level'] ?? '') === '3');
$nola_officers = array();
if ($is_nola_school) {
	$res['user'] = $db->select_query("SELECT * FROM " . TB_user . " WHERE (la_school='22' OR work='22') AND status='1' ");
	while ($res['user'] && ($u_row = $db->fetch($res['user']))) {
		$nola_officers[] = $u_row;
	}
}
if (empty($nola_officers)) {
	$res['user'] = $db->select_query("SELECT * FROM " . TB_user . " WHERE (la='10' OR work='10') AND status='1' ");
	while ($res['user'] && ($u_row = $db->fetch($res['user']))) {
		$nola_officers[] = $u_row;
	}
}
?>
<center style="margin-bottom:8px;"><b><?= $is_nola_school ? 'นำส่งเจ้าหน้าที่รับเรื่องลา (ผู้บริหารสถานศึกษา)' : 'นำส่งเจ้าหน้าที่รับเรื่องลา (เจ้าหน้าที่สำนักงาน)'; ?></b></center>
<?php foreach ($nola_officers as $off_u) { ?>
<center><input type="radio" name="CATEGORY" value="<?=$off_u['id'];?>"><font color=blue><?=$off_u['category_name'];?></font></center>
<?php }
$db->closedb ();
?>
<tr> 
      <td colspan="4"><div align="center">
		<p>&nbsp;</p>
	<INPUT TYPE="submit" value=" บันทึก " name="submit"> 
	</div></td>
    </tr>
</TD>
</TR>
</table>
</td>
    </tr>
  </table>
</FORM>
<?php 
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkknola_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevel($_SESSION['user_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['tkknola'] = $db->select_query("SELECT * FROM ".TB_TKKNOLA." WHERE id='".$value."' ");
			$arr['tkknola'] = $db->fetch($res['tkknola']);
			$db->del(TB_TKKNOLA," id='".$value."' "); 

			@unlink("tkknoladata/".$arr['tkknola']['post_date'].".txt");
			@unlink("tkknolaicon/".$arr['tkknola']['post_date'].".jpg");
			@unlink("tkknola/".$arr['tkknola']['full_text']);
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=user&file=tkknola\"><B>กลับหน้า จัดการ</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkknola_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLevel($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$db->del(TB_TKKNOLA," id='".$_GET[id]."' ");
			$res['tkknola'] = $db->select_query("SELECT * FROM ".TB_TKKNOLA." WHERE id='".$_GET['id']."' ");
			$arr['tkknola'] = $db->fetch($res['tkknola']);
			$db->del(TB_TKKNOLA," id='".$_GET['id']."' "); 

			@unlink("tkknoladata/".$arr['tkknola']['post_date'].".txt");
			@unlink("tkknolaicon/".$arr['tkknola']['post_date'].".jpg");
			@unlink("tkknola/".$arr['tkknola']['full_text']);
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=tkknola\"><B>กลับหน้า จัดการขุมความรู้</B></A>";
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
			<!-- Admin -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>