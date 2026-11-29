<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>

<link href="style.css" rel="stylesheet" type="text/css">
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
<script type="text/javascript">
function myoffice1(val, group_num)
{
if(val==true)
{
	document.getElementById("group1"+group_num+"").style.display="";
}
else
{
	document.getElementById("group1"+group_num+"").style.display="none";
}

}
</script>
<script>
    function checkall(formname,checkname,thestate){
      var el_collection=eval("document.forms."+formname+"."+checkname)
      for (c=0;c<el_collection.length;c++)
      el_collection[c].checked=thestate
    }
 </script>
<script language="JavaScript">

//******************************************
function checkregis() {

if(document.myform.rdo1.checked == false && document.myform.rdo2.checked == false && document.myform.rdo3.checked == false && document.myform.rdo4.checked == false && document.myform.rdo5.checked == false )   
{        
alert('กรุณาเช็คเลือก 1 หัวข้อ ');       
return false;    
}
if(document.myform.TOPIC.value=="") {
alert("กรุณาใส่ชื่อเรื่อง") ;
document.myform.TOPIC.select() ;
return false ;
}
//********************************************
}
</script>
	<TABLE align="center" cellSpacing=0 cellPadding=0 width=1000 height=420 border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>

<?php 
 if($_GET['op'] == "reportcat_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีเพิ่ม Database
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
			$FILE = $_FILES['files1'];
			$FILE = $_FILES['files2'];
			$FILE = $_FILES['files3'];
			$FILE = $_FILES['files4'];
		if ((!$_POST['TOPIC'])OR(!$_POST['REAM'])){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน หรือไฟล์มีขนาดใหญ่กว่า 2 MB')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}
//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_REPORT_CAT,array(
			"report_id"=>"$_POST[REPORT_ID]",
			"year"=>"$_POST[YEAR]",
			"topic"=>"$_POST[TOPIC]",
			"ream"=>"$_POST[REAM]",
			"post_date"=>"".TIMESTAMP.""
		)," id=$_GET[id] ");
		$db->closedb ();
} else {
			//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$db->update_db(TB_REPORT_CAT,array(
			"report_id"=>"$_POST[REPORT_ID]",
			"year"=>"$_POST[YEAR]",
			"topic"=>"$_POST[TOPIC]",
			"ream"=>"$_POST[REAM]",
			"post_date"=>"".TIMESTAMP.""
		)," id=$_GET[id] ");
		$db->closedb ();
}

		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการเพิ่ม  เข้าสู่ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=reports&file=kpi&op=report_read\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";


	echo $ProcessOutput ;
}
else if($_GET['op'] == "reportcat_edit"){
	//////////////////////////////////////////// กรณีเพิ่ม Form
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
	//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
	//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['year'] = $db->select_query("SELECT * FROM ".TB_YEAR_CAT." ORDER BY id ");
		$arr['year'] = $db->fetch($res['year']);	
//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['report'] = $db->select_query("SELECT * FROM ".TB_REPORT_CAT." WHERE id='".$_GET['id']."' ");
		$arr['report'] = $db->fetch($res['report']);
		$db->closedb ();
		?>
<FORM NAME="myform" METHOD=POST ACTION="?name=reports&file=reamedit&op=reportcat_edit&action=edit&id=<?=$_GET['id'];?>" enctype="multipart/form-data" id="myform" onSubmit="return checkregis()">
<BR>
<TABLE width=930 height="80" align="center" background="images/124.jpg" border=0 cellPadding=0 cellSpacing=0>
     <TR>
          <TD align="center" vAlign=top><B>แก้ไขรายการเบิกจ่าย</B>
		  </TD>
		  </TR>
     <TR>
          <TD vAlign=top>
<TABLE width=900 height="80" align="center" border=0 cellPadding=0 cellSpacing=0>
     <TR>
          <TD vAlign=top>
<INPUT TYPE="hidden" NAME="YEAR" size="60" VALUE="<?=$arr['year']['name'];?>"  >
<BR>
<INPUT TYPE="hidden" NAME="REPORT_ID" size="10" VALUE="<?=$arr['report']['report_id'];?>" >
<B> ชื่อรายการ : </B>
<INPUT TYPE="text" NAME="TOPIC" size="60" VALUE="<?=$arr['report']['topic'];?>" >
<B> จำนวนเงิน:</B>
<INPUT TYPE="text" NAME="REAM" id="rdo1"  size="10"VALUE="<?=$arr['report']['ream'];?>"> บาท
<INPUT TYPE="submit" value=" บันทึกการส่ง" name="submit"style="background-color:#FFFF99"></center>
		  </TD>
				</TR>
</table>
</FORM>

<form action="?name=reports&file=reamedit&op=report_del&action=multidel" name="myform2" method="post" id=<?php $_GET['id'];?>  >
</FORM>
<BR><BR>
<?php 
	}else{
		//กรณีไม่ผ่าน
		echo  $PermissionFalse ;
	}
}else if($_GET['op'] == "report_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['report'] = $db->select_query("SELECT * FROM ".TB_REPORT." WHERE id='".$value."' ");
			$arr['report'] = $db->fetch($res['report']);
			$db->del(TB_REPORT," id='".$value."' "); 
			$db->closedb ();
		}

	}else{
	}
}
else if($_GET['op'] == "report_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$db->del(TB_REPORT," id='".$_GET[id]."' ");
			$res['report'] = $db->select_query("SELECT * FROM ".TB_REPORT." WHERE id='".$_GET['id']."' ");
			$arr['report'] = $db->fetch($res['report']);
			$db->del(TB_REPORT," id='".$_GET['id']."' "); 
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=user&file=report\"><B>กลับหน้า จัดการขุมความรู้</B></A>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=reports&file=kpi&op=reportcat_add&id=".$_GET['id']." \">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
?>

			<!-- user -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>