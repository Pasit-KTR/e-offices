<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<script language="JavaScript">

//******************************************
function checkregis() {

if(document.myform.TOPIC.value=="") {
alert("กรุณากรอกเรื่อง") ;
document.myform.TOPIC.focus() ;
return false ;
}
if(document.myform.DATE.value=="") {
alert("กรุณาเลือกวันเดือนปี") ;
document.myform.DATE.focus() ;
return false ;
}
if(document.myform.DATE1.value=="") {
alert("กรุณาเลือกวันเดือนปี") ;
document.myform.DATE1.focus() ;
return false ;
}
if(document.myform.KOM.value=="") {
alert("กรุณากรอกกลุ่มครับ") ;
document.myform.KOM.focus() ;
return false ;
}

//********************************************
}
</script>
	<TABLE cellSpacing=0 cellPadding=0 width=100% height="420"border=0>
      <TBODY>
        <TR>
          <TD  vAlign=top><BR>

				<TABLE width="600" align=center cellSpacing=0 cellPadding=0 border=0 background="images/1234.jpg">
				<TR>
					<TD  vAlign=top>
<?php 
 if($_GET['op'] == "kamsang_add" AND $_GET['action'] == "add"){
	//////////////////////////////////////////// กรณีเพิ่ม Database
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['year'] = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." ORDER BY id DESC LIMIT 1 ");
		$arr['year'] = $db->fetch($res['year']);

	 	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['kamsnag'] = $db->select_query("SELECT * FROM ".TB_KAMSANG." WHERE  year='".$arr['year']['name']."' ORDER BY id DESC LIMIT 1 ");
		$arr['kamsnag'] = $db->fetch($res['kamsnag']);
         $newid=$arr['kamsnag']['idtabain']+1;
		$db->closedb ();
		if (!$_POST['CATEGORY']){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
}
	//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->add_db(TB_KAMSANG,array(
			"idtabain"=>"$newid",
			"year"=>$_POST['YEAR'],
			"category"=>$_POST['CATEGORY'],
			"cate"=>$_POST['CATE'],
			"topic"=>$_POST['TOPIC'],
			"date"=>$_POST['DATE'],
			"date1"=>$_POST['DATE1'],
			"kom"=>$_POST['KOM'],
			"posted"=>$_POST['POSTED'],
			"post_date"=>"".TIMESTAMP."",
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1"));
		$db->closedb ();
} else {
			//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$db->add_db(TB_KAMSANG,array(
			"idtabain"=>"$newid",
			"year"=>$_POST['YEAR'],
			"category"=>$_POST['CATEGORY'],
			"cate"=>$_POST['CATE'],
			"topic"=>$_POST['TOPIC'],
			"date"=>$_POST['DATE'],
			"date1"=>$_POST['DATE1'],
			"kom"=>$_POST['KOM'],
			"posted"=>$_POST['POSTED'],
			"post_date"=>"".TIMESTAMP."",
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1",));
		$db->closedb ();
}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการเพิ่ม  เข้าสู่ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=kamsang&file=index2&op=kamsang_read\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";


	echo $ProcessOutput ;
}
else if($_GET['op'] == "kamsang_add"){
	//////////////////////////////////////////// กรณีเพิ่ม Form
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){

	//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['year'] = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." ORDER BY id DESC LIMIT 1");
		$arr['year'] = $db->fetch($res['year']);
		$db->closedb ();

		?>
<script type="text/javascript" src="datepicker.js"></script>
<FORM NAME="myform" METHOD=POST ACTION="?name=kamsang&file=addtabain&op=kamsang_add&action=add" enctype="multipart/form-data" id="myform"onSubmit="return checkregis()">
<center><b>ระบบออกเลขคำสั่ง ปี <?=$arr['year']['name'];?></B></center>
<table width="700" >
  <tr> 
    <td width="150" height="22" align="right" valign="top">
	<!--
<INPUT TYPE="hidden" NAME="IDTABAIN"  VALUE="<?=$arr['kamsang']['idtabain']+1;?>" size="50%"style="background-color:#FFFF99">
--->
	<INPUT TYPE="hidden" NAME="YEAR" size="80" VALUE="<?=$arr['year']['name'];?>" >
	</td>
  </tr>
  <tr> 
    <td height="22" align="right" valign="top"><strong>เรื่อง :</strong></td>
    <td align="left" valign="top">
	<INPUT TYPE="text" NAME="TOPIC" size="60"  style="background-color:#FFFF99">
	</td>
  </tr>
  <tr> 
    <td height="22" align="right" valign="top"><strong>ทั้งนี้ตั้งแต่วันที่ :</strong></td>
    <td align="left" valign="top">
	<input name="DATE" readonly value="<?=$_GET['dates'];?>"style="background-color:#FFFF99"> <IMG SRC="images/admin/dateselect.gif" BORDER="0" ALT="เลือกวันที่" onclick="displayDatePicker('DATE', false, 'ymd', '-');" align="absmiddle"> 
	</td>
  </tr>
  <tr> 
    <td height="24" align="right" valign="top"><strong>สั่ง ณ วันที่ :</strong></td>
    <td align="left" valign="top">
	<input name="DATE1" readonly value="<?=$_GET['dates'];?>"style="background-color:#FFFF99"> <IMG SRC="images/admin/dateselect.gif" BORDER="0" ALT="เลือกวันที่" onclick="displayDatePicker('DATE1', false, 'ymd', '-');" align="absmiddle">
	</td>
  </tr>
  <tr> 
    <td height="22" align="right" valign="top"><strong>ผู้ออกเลขคำสั่ง :</strong></td>
    <td align="left" valign="top">
	<select NAME="KOM"style="background-color:#FFFF99">
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['category'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE id='".$arr['user']['working']."' and status='1' ORDER BY id ");
while ($arr['category'] = $db->fetch($res['category'])){
	   echo "<option value=\"".$arr['category']['category_name']."\"";
	   echo ">".$arr['category']['category_name']."</option>";
}
$db->closedb ();
?>
 </select> 
	</td>
  </tr>
  <tr> 
    <td height="24" colspan="2" align="right" valign="top">
	<div align="center">
<?php 
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
?>
	<INPUT TYPE="hidden" NAME="CATEGORY" VALUE="<?=$arr['user']['id'];?>" readonly style=\"color: #FF0000"></font>		
	<INPUT TYPE="hidden" NAME="CATE" VALUE="<?=$arr['user']['id'];?>" readonly style=\"color: #FF0000"></font>
	<INPUT TYPE="hidden" NAME="IDTWO" VALUE="<?=$arr['kamsang1']['id'];?>" readonly style=\"color: #FF0000">
	<INPUT TYPE="hidden" NAME="POSTED" VALUE="<?=$arr['user']['category_name'];?>" readonly style=\"color: #FF0000">
	<INPUT TYPE="submit" value=" บันทึกออกเลข" name="submit"style="background-color:#FFFF99">
	</div></td>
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
?>
				</TD>
				</TR>
			</TABLE>
			<!-- user -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>