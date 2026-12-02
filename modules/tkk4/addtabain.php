<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<script language="JavaScript">

//******************************************
function checkregis() {

if(document.myform.DATE.value=="") {
alert("กรุณาเลือกวันเดือนปี") ;
document.myform.DATE.focus() ;
return false ;
}

if(document.myform.TOPIC.value=="") {
alert("กรุณากรอกเรื่อง") ;
document.myform.TOPIC.focus() ;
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
<script type="text/javascript">
 function checkboxlimit(checkgroup, limit){
   var checkgroup=checkgroup
   var limit=limit
   for (var i=0; i<checkgroup.length; i++){
      checkgroup[i].onclick=function(){
      var checkedcount=0
      for (var i=0; i<checkgroup.length; i++)
        checkedcount+=(checkgroup[i].checked)? 1 : 0
      if (checkedcount>limit){
         alert("คุณสามารถเลือกได้ไม่เกิน "+limit+" หัวข้อครับ") // กำหนดข้อความที่ต้องการให้ Alert เตือน 
         this.checked=false
         }
      }
   }
}
</script>
<link href="style_web.css" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="datepicker.js"></script>
	<TABLE align="center" cellSpacing=0 cellPadding=0 width=1005 height=450 border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
<?php 
 if($_GET['op'] == "tkk4_add" AND $_GET['action'] == "add"){
	//////////////////////////////////////////// กรณีเพิ่ม Database
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$query = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($query);
//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$query = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." ORDER BY id DESC LIMIT 1 ");
		$arr['year'] = $db->fetch($query);

	 	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$query = $db->select_query("SELECT * FROM ".TB_TKK4." WHERE  year='".$arr['year']['name']."' ORDER BY id DESC LIMIT 1 ");
		$arr['tkk4'] = $db->fetch($query);
         $newid = intval($arr['tkk4']['idtabain'] ?? 0) + 1;
		$db->closedb ();
		if (!$_POST['CATEGORY'] OR !$_POST['TOPIC'] OR !$_POST['GROUP_SKA'] OR !$_POST['KOM']OR !$_POST['POSTED'] ){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}
            
	//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->add_db(TB_TKK4,array(
			"idtabain"=>"$newid",
			"year"=>"$_POST[YEAR]",
			"category"=>"$_POST[CATEGORY]",
			"cat"=>"$_POST[CAT]",
			"praphet"=>"$_POST[PRAPHET]",
			"tabain"=>"$_POST[TABAIN]",
			"date"=>"$_POST[DATE]",
			"tab"=>"$_POST[TAB]",
			"topic"=>"$_POST[TOPIC]",
			"kom"=>"$_POST[KOM]",
			"group_ska"=>"$_POST[GROUP_SKA]",
			"posted"=>"$_POST[POSTED]",
			"post_date"=>"".TIMESTAMP.""));
		$db->closedb ();
} else {
			//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$db->add_db(TB_TKK4,array(
			"idtabain"=>"$newid",
			"year"=>"$_POST[YEAR]",
			"category"=>"$_POST[CATEGORY]",
			"cat"=>"$_POST[CAT]",
			"praphet"=>"$_POST[PRAPHET]",
			"tabain"=>"$_POST[TABAIN]",
			"date"=>"$_POST[DATE]",
			"tab"=>"$_POST[TAB]",
			"topic"=>"$_POST[TOPIC]",
			"kom"=>"$_POST[KOM]",
			"group_ska"=>"$_POST[GROUP_SKA]",
			"posted"=>"$_POST[POSTED]",
			"post_date"=>"".TIMESTAMP.""));
		$db->closedb ();
}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการเพิ่ม  เข้าสู่ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
	$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=tkk4&file=index2&op=tkk4_add&category=".$arr['user']['id']."\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";

	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk4_add"){
	//////////////////////////////////////////// กรณีเพิ่ม Form
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){

	//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$query = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($query);
//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$query = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." ORDER BY id DESC LIMIT 1");
		$arr['year'] = $db->fetch($query);

		?>
<FORM NAME="myform" METHOD=POST ACTION="?name=tkk4&file=addtabain&op=tkk4_add&action=add" enctype="multipart/form-data" id="myform"onSubmit="return checkregis()">
<table width="700" align="center"background="images/1234.jpg">
  <tr> 
    <td width="150" height="22" align="right" valign="top"><strong>ประเภท :</strong></td>
    <td width="550" align="left" valign="top">
	<!--
<INPUT TYPE="hidden" NAME="IDTABAIN"  VALUE="<?=$arr['tkk4']['idtabain']+1;?>" size="50%"style="background-color:#FFFF99">
-->
	<INPUT TYPE="hidden" NAME="YEAR" size="80" VALUE="<?=$arr['year']['name'];?>" >
	<INPUT TYPE="hidden" NAME="CATEGORY" VALUE="<?=$arr['user']['id'];?>" readonly style=\"color: #FF0000"></font>	
<?php 
if  (($arr['user']['work']!=7)OR($arr['user']['turakan']!=7)){  // ตรวจสิทธิ์ ธุรการกลุ่ม============================ 
?>
	<INPUT TYPE="hidden" NAME="CAT" VALUE="<?=$arr['user']['id'];?>" readonly style=\"color: #FF0000">
<?php  } ?>

	<INPUT TYPE="hidden" NAME="POSTED" VALUE="<?=$arr['user']['id'];?>" readonly style=\"color: #FF0000">

<INPUT TYPE="radio" NAME="PRAPHET" VALUE="1" checked>
          <img src="myoffice/1.png" width="18" height="18">  ปกติ
<INPUT TYPE="radio" NAME="PRAPHET" VALUE="2">
          <img src="myoffice/2.png" width="18" height="18"> ด่วน
<INPUT TYPE="radio" NAME="PRAPHET" VALUE="3">
          <img src="myoffice/3.png" width="18" height="18"> ด่วนมาก
<INPUT TYPE="radio" NAME="PRAPHET" VALUE="4">
          <img src="myoffice/4.png" width="18" height="18"> ด่วนที่สุด
	</td>
  </tr>
<tr> 
	<br>
    <td height="22" align="right" valign="top"><strong>เลขทะเบียน :</strong></td>
    <td align="left" valign="top"><INPUT TYPE="hidden" NAME="TABAIN" size="60" VALUE="<?=WEB_ADDRESS;?>" ><?=WEB_ADDRESS;?><INPUT TYPE="checkbox" NAME="TAB" size="60" VALUE="ว" >ว</td>
  </tr>
  <tr> 
    <td height="22" align="right" valign="top"><strong>ลงวันที่ :</strong></td>
    <td align="left" valign="top">
	<input name="DATE"  value="<?=$_GET['dates'];?>"style="background-color:#FFFF99"> <IMG SRC="images/admin/dateselect.gif" BORDER="0" ALT="เลือกวันที่" onclick="displayDatePicker('DATE', false, 'ymd', '-');" align="absmiddle">
	</td>
  </tr>
  <tr> 
    <td height="22" align="right" valign="top"><strong>เรื่อง :</strong></td>
    <td align="left" valign="top"><INPUT TYPE="text" NAME="TOPIC" size="52"  ></td>
  </tr>
  <tr> 
    <td height="22" align="right" valign="top"><strong>ผู้ส่ง :</strong></td>
    <td align="left" valign="top">
	<SELECT NAME="KOM">
	<option value=""></option>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE status='1' ORDER BY id ");
while ($arr['category'] = $db->fetch($query)){
	   echo "<option value=\"".$arr['category']['id']."\"";
	   echo ">".$arr['category']['category_name']."</option>";
}
$db->closedb ();
?>
</SELECT>
	</td>
  </tr>
<?php 
//////////////////////////////////////////// แสดงรายชื่อสมาชิกเว็บ
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$query = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($query);

$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$query = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE id='".$arr['user']['working']."'  ");
		$arr['category'] = $db->fetch($query);

?>
<?php 
if  (($arr['user']['work']==7)OR($arr['user']['turakan']==7)){  // ตรวจสิทธิ์ ธุรการกลุ่ม============================ 
?>
  <tr> 
    <td height="24" align="right" valign="top"><strong>เจ้าของเรื่อง :</strong></td>
    <td align="left" valign="top">	
<SELECT NAME="CAT"><option></option>

<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);		
$query1 = $db->select_query("SELECT * FROM ".TB_user." WHERE working='".$arr['user']['working']."' and status='1' ORDER BY id DESC ");
while($arr['user'] = $db->fetch($query1)){

$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);		
$query = $db->select_query("SELECT * FROM ".TB_ADMIN_GROUP." WHERE id='".$arr['user']['working']."'  ");
$arr['groups'] = $db->fetch($query);
echo "<option value=\"".$arr['user']['id']."\"";
 echo ">".$arr['user']['category_name']."</option>";
}
$db->closedb ();
?>		
</select>

	</td>
  </tr>
<?php  } ?>
  <tr> 
    <td height="22" align="right" valign="top"><strong>ส่งถึง :</strong></td>
    <td align="left" valign="top">
	<INPUT TYPE="checkbox"><b>หน่วยงานนอกระบบ : </b><INPUT TYPE="text" NAME="GROUP_SKA" size="25" style="background-color:#FFFF99"></B><font color=red >*ระบุชื่อหน่วยงาน</font>
	</td>
  </tr>

  <tr> 
    <td height="24" align="right" valign="top"><strong>ส่งถึง :</strong></td>
    <td align="left" valign="top">
	<INPUT TYPE="checkbox" NAME="GROUP_SKA" size="30" VALUE="หน่วยงานในระบบ" ><B>หน่วยงานในระบบ</B>
	</td>
  </tr>

  <tr> 
    <td height="24" colspan="2" align="right" valign="top">
	<div align="center">
	<INPUT TYPE="submit" value=" บันทึกออกเลข" name="submit"style="background-color:#FFFF99">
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
else if($_GET['op'] == "tkk4_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$query = $db->select_query("SELECT * FROM ".TB_TKK4." WHERE id='".$value."' ");
			$arr['tkk4'] = $db->fetch($query);
			$db->del(TB_TKK4," id='".$value."' "); 

			@unlink("tkk4data/".$arr['tkk4']['post_date'].".txt");
			@unlink("tkk4icon/".$arr['tkk4']['post_date'].".jpg");
			@unlink("tkk4/".$arr['tkk4']['full_text']);
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=tkk4&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=tkk4&file=addschool&op=tkk4_add\"><B>ส่งหนังสือถึงโรงเรียนใหม่</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk4_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$db->del(TB_TKK4," id='".$_GET[id]."' ");
			$query = $db->select_query("SELECT * FROM ".TB_TKK4." WHERE id='".$_GET['id']."' ");
			$arr['tkk4'] = $db->fetch($query);
			$db->del(TB_TKK4," id='".$_GET['id']."' "); 

			@unlink("tkk4data/".$arr['tkk4']['post_date'].".txt");
			@unlink("tkk4icon/".$arr['tkk4']['post_date'].".jpg");
			@unlink("tkk4/".$arr['tkk4']['full_text']);
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=tkk4&file=addschool&op=tkk4_add\"><B>ส่งหนังสือถึงโรงเรียนใหม่</B></A>";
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