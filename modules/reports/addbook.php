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
 if($_GET['op'] == "report_add" AND $_GET['action'] == "add"){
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
		if (!$_POST['CAT'] ){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน หรือไฟล์มีขนาดใหญ่กว่า 2 MB')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}
//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->add_db(TB_REPORT,array(
			"year"=>"$_POST[YEAR]",
			"cat"=>",".implode(",", $_POST['CAT']).",",
			"topic"=>"$_POST[TOPIC]",
			"draw"=>"$_POST[DRAW]",
			"date"=>"$_POST[DATE]",
			"posted"=>"$_POST[POSTED]",
			"post_date"=>"".TIMESTAMP."",
			"enable_comment"=>"$_POST[ENABLE_COMMENT]"
		));
		$db->closedb ();
} else {
			//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$db->add_db(TB_REPORT,array(
			"year"=>"$_POST[YEAR]",
			"cat"=>",".implode(",", $_POST['CAT']).",",
			"topic"=>"$_POST[TOPIC]",
			"draw"=>"$_POST[DRAW]",
			"date"=>"$_POST[DATE]",
			"posted"=>"$_POST[POSTED]",
			"post_date"=>"".TIMESTAMP."",
			"enable_comment"=>"$_POST[ENABLE_COMMENT]"));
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
else if($_GET['op'] == "report_add"){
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
		$db->closedb ();
		?>
<FORM NAME="myform" METHOD=POST ACTION="?name=reports&file=addbook&op=report_add&action=add" enctype="multipart/form-data" id="myform" onSubmit="return checkregis()">
<BR>
<TABLE width=930 height="80" align="center" background="images/124.jpg" border=0 cellPadding=0 cellSpacing=0>
     <TR>
          <TD align="center" vAlign=top><B>ระบบบันทึกชื่อโครงการและงบประมาณที่ได้รับจัดสรร</B>
		  </TD>
		  </TR>
     <TR>
          <TD vAlign=top>
<TABLE width=900 height="80" align="center" border=0 cellPadding=0 cellSpacing=0>
     <TR>
          <TD vAlign=top>
<BR>
<INPUT TYPE="hidden" NAME="YEAR" size="60" VALUE="<?=$arr['year']['name'];?>"  >
<B> ชื่อโครงการ : </B>
<INPUT TYPE="text" NAME="TOPIC" size="35" >
<B> งบประมาณ : </B>
<INPUT TYPE="text" NAME="DRAW" size="10" > บาท
<B> วันที่ดำเนินการ : </B>
<INPUT TYPE="text" NAME="DATE" size="15" >
</TD>
</TR>
  <tr> 
    <td align="left" valign="top">
	<TABLE width=650 align="left" border=0 cellPadding=0 cellSpacing=0>
<tr>
<td>	<font color=red><b>ผู้รับผิดชอบโครงการ<b><BR>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['category'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT."  WHERE status='1' or status='2' ORDER by id ");
		while ($arr['category'] = $db->fetch($res['category'])){
?>
<font color=blue><B><u><input type="checkbox"  onclick="myoffice(this.checked, '<?=$arr['category']['id'];?>')" /><?=$arr['category']['category_name'];?></u></B></font><BR>
<div id="group<?=$arr['category']['id'];?>" style="display:none;">
<a href="javascript:checkall('myform','v<?=$arr['category']['id'];?>',true)">เลือกทั้งหมด</a>  &nbsp;&nbsp;
<a href="javascript:checkall('myform','v<?=$arr['category']['id'];?>',false)">เอาออกทั้งหมด</a> <BR>
<TABLE WIDTH="650" align="center" bgcolor="#FFFFcd" border=0 cellspacing="0" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE working='".$arr['category']['id']."' and status='1' ORDER BY id  ");
while ($arr['user'] = $db->fetch($res['user'])){
?>
<td width="30%"  valign="top">
<input type="checkbox" name="CAT[]"  id="v<?=$arr['category']['id'];?>"  value="<?=$arr['user']['id'];?>"><b> <?=$arr['user']['category_name'];?></b>
<?php 
$count++;

if (($count%2) == 0) { echo "<TR><TD></TD></TR>"; $count=0; 
} else{
	echo "</TD>";
} 
?>
<?php 
}
$db->closedb ();
?>
    </tr>
  </table>
</div>

<?php 
}
?>

    
</TD>
</TR>
</table>
<table width="700" align="center"  border="0" cellspacing="0" cellpadding="0">
<tr>
<td  align="center"valign="top">
 <?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
?>
	<INPUT TYPE="hidden" NAME="ENABLE_COMMENT" size="5" VALUE="1">
	<INPUT TYPE="hidden" NAME="POSTED" VALUE="<?=$arr['user']['category_name'];?>" readonly style=\"color: #FF0000">
<br>
	<center><INPUT TYPE="submit" value=" บันทึกโครงการ" name="submit"style="background-color:#FFFF99"></center>
</td>
    </tr>
    </tr>
  </table>
<br>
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

			@unlink("reportdata/".$arr['report']['post_date'].".txt");
			@unlink("reporticon/".$arr['report']['post_date'].".jpg");
			@unlink("report/".$arr['report']['full_text']);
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

			@unlink("reportdata/".$arr['report']['post_date'].".txt");
			@unlink("reporticon/".$arr['report']['post_date'].".jpg");
			@unlink("report/".$arr['report']['full_text']);
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=user&file=report\"><B>กลับหน้า จัดการขุมความรู้</B></A>";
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