<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
require_once('includes/director_proxy.in.php');
$__proxy = mo_proxy_resolve_actor($db);
if ($__proxy['requested'] && !$__proxy['active']) {
	mo_proxy_render_banner($__proxy, 'เสนอแฟ้มขออนุมัติไปราชการ');
	return;
}
?>
<link href="style_web.css" rel="stylesheet" type="text/css">
<script type="text/javascript">
function test(val, group_num)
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
  

if(document.myform.chk1.checked == false && document.myform.chk2.checked == false && document.myform.chk3.checked == false && document.myform.chk4.checked == false )   
{        
alert('คุณไม่ได้เลือกการปฏิบัติหน้าที่ ');       
return false;    
} 

//********************************************
}
</script>
	<TABLE cellSpacing=0 cellPadding=0 width=100% height=500 border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
		  <!-- user -->
				<TABLE width="90%" align=center  cellSpacing=0 cellPadding=0 border=0>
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
	
		if (!$_POST['CATEGORY'] ){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();

		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_APPROVAL,array(
			"category"=>"$_POST[CATEGORY]",
			"comment"=>"$_POST[COMMENT]",
			"namecom"=>"$_POST[NAMECOM]",
			"edit"=>"",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();

} else {
		//ทำการแก้ไขข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_APPROVAL,array(
			"category"=>"$_POST[CATEGORY]",
			"comment"=>"$_POST[COMMENT]",
			"namecom"=>"$_POST[NAMECOM]",
			"edit"=>"",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();
}		
		if ($__proxy['active']) {
			mo_proxy_audit($__proxy, 'proxy_approval_sent', 'เสนอแฟ้มขออนุมัติไปราชการ (ID #' . intval($_GET['id'] ?? 0) . ') ถึง ' . (string)($_POST['COMMENT'] ?? ''));
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>" . ($__proxy['active'] ? 'ได้ทำการเสนอแฟ้มขออนุมัติไปราชการในนาม ผอ.เขต เรียบร้อยแล้ว' : 'ได้ทำการผ่านหนังสือ เรียบร้อยแล้ว') . "</B></FONT><BR><BR>";
	$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=" . ($__proxy['active'] ? 'index.php' : ('?name=approval&file=myline&op=approval_read&category=' . $arr['user']['id'])) . "\">";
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
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		?>

				<TABLE width="87%" align=center cellSpacing=0 cellPadding=0 border=0>
<?php 
$_GET['id'] = intval($_GET['id']);
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['approval'] = $db->select_query("SELECT * FROM ".TB_APPROVAL." WHERE id='$_GET[id]' ");
$arr['approval'] = $db->fetch($res['approval']);
$db->closedb ();
{
?>
 		<TR>
		<TD>
	<?php if ($__proxy['active']) { mo_proxy_render_banner($__proxy, 'เลือกผู้พิจารณาอนุมัติไปราชการ'); } ?>
	<FORM NAME="myform" METHOD=POST ACTION="?name=approval&file=sent&op=approval_edit&action=edit&id=<?=$_GET['id'];?><?=$__proxy['qs_amp'];?>" enctype="multipart/form-data" onSubmit="return checkregis()">
	<?php if ($__proxy['active']) { ?><input type="hidden" name="for_director" value="1"><?php } ?>
	<BR>
	<BR>
 <table align="center" width="550" border="0" cellpadding="0" cellspacing="0" background="images/1234.jpg">
    <tr> 
<td  valign="top" align="left"><strong>  <center>เลือกเสนอแฟ้ม 1 รายการ</center>
<hr>
<table width="550" align="center" border="0"  cellspacing="0" cellpadding="0">
<TR>
<TD>
<input type="checkbox" name="COMMENT"  id="chk1" VALUE="ผู้อำนวยการกลุ่ม" onclick="test(this.checked, '1')" /><font color="#000000">เสนอ ผอ.กลุ่ม</font>
<input type="checkbox" name="COMMENT"  id="chk2" VALUE="รองผู้อำนวยการ" onclick="test(this.checked, '2')" /><font color="blue">เสนอ รอง ผอ.</font>
<input type="checkbox" name="COMMENT"  id="chk3" VALUE="ผู้อำนวยการ"  onclick="test(this.checked, '3')" /><font color="green">เสนอผู้อำนวยการ</font>
<input type="checkbox" NAME="COMMENT" id="chk4" VALUE="รักษาการ"onclick="test(this.checked, '4')" /><font color="red">เสนอรักษาการ ผอ.</font>
<hr>
</TD>
</TR>
</table>

<!--แสดงการขออนุญาตไปราชการ-->
<div id="group1" style="display:none;">
<table width="100%" align="rigth" border="0" cellspacing="0" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE odgroup='4' and status='1'");
while ($arr['user'] = $db->fetch($res['user'])){
?>
<td width="100%"  valign="top">
<input type="radio" name="CATEGORY" value="<?=$arr['user']['id'];?>"><b> <?=$arr['user']['category_name'];?></b>
<?php 
$count++;

if (($count%1) == 0) { echo "<TR><TD colspan=3 height=\"1\" class=\"dotline\"></TD></TR>"; $count=0; 
} else{
	echo "</TD>";
} 
}
$db->closedb ();
?>
</td></tr>
  </table>
</div>
<div id="group2" style="display:none;">
<table width="100%" align="rigth" border="0" cellspacing="0" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE work='3' and odpr!='D2' and status='1'  ");
while ($arr['user'] = $db->fetch($res['user'])){
?>
<td width="100%"  valign="top">
<input type="radio" name="CATEGORY" value="<?=$arr['user']['id'];?>"><b> <?=$arr['user']['category_name'];?></b>
<?php 
$count++;

if (($count%1) == 0) { echo "<TR><TD colspan=3 height=\"1\" class=\"dotline\"></TD></TR>"; $count=0; 
} else{
	echo "</TD>";
} 
}
$db->closedb ();
?>
</td></tr>
  </table>
</div>

<div id="group3" style="display:none;">
<table width="100%" align="rigth" border="0" cellspacing="0" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE work='2' and status='1'");
while ($arr['user'] = $db->fetch($res['user'])){
?>
<td width="100%"  valign="top">
<input type="radio" name="CATEGORY" value="<?=$arr['user']['id'];?>"><b> <?=$arr['user']['category_name'];?></b><br>
<?php 
$count++;

if (($count%1) == 0) { echo "<TR><TD colspan=3 height=\"1\" class=\"dotline\"></TD></TR>"; $count=0; 
} else{
	echo "</TD>";
} 
}
$db->closedb ();
?>
</td></tr>
  </table>
</div>
<!--กำหนดเมนูย่อยของเมนู2-->
<div id="group4" style="display:none;">
<table width="100%" align="rigth" border="0" cellspacing="0" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE odpr='D2' ");
while ($arr['user'] = $db->fetch($res['user'])){
?>
<td width="220"  align="left" valign="top">
<input type="radio" name="CATEGORY" value="<?=$arr['user']['id'];?>" ><b> <?=$arr['user']['category_name'];?></b>
<?php 
$count++;

if (($count%2) == 0) { echo "<TR><TD></TD></TR>"; $count=0; 
} else{
	echo "</TD>";
} 
}
$db->closedb ();
?>
</td></tr>
  </table>
</div>
</td></tr>
	  <tr> 
      <td colspan="4"><div align="center">
</strong></p>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
?>
<INPUT TYPE="hidden" NAME="NAME" VALUE="<?=$arr['user']['category_name'];?>" readonly style=\"color: #FF0000">
	<INPUT TYPE="submit" value=" บันทึกเอกสาร" name="submit" id=myform style="background-color:#FFFF99">
	</div></td>
    </tr>
  </table>
</FORM>
<?php  }  ?>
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
			$res['approval'] = $db->select_query("SELECT * FROM ".TB_approval." WHERE id='".$value."' ");
			$arr['approval'] = $db->fetch($res['approval']);
			$db->del(TB_approval," id='".$value."' "); 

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
//		$db->del(TB_approval," id='".$_GET[id]."' ");
			$res['approval'] = $db->select_query("SELECT * FROM ".TB_approval." WHERE id='".$_GET['id']."' ");
			$arr['approval'] = $db->fetch($res['approval']);
			$db->del(TB_approval," id='".$_GET['id']."' "); 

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
			<!-- Admin -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>