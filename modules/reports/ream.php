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

if(document.myform.TOPIC.value=="") {
alert("กรุณาใส่ชื่อเรื่อง") ;
document.myform.TOPIC.select() ;
return false ;
}

//********************************************
}
</script>
	<TABLE cellSpacing=0 cellPadding=0 width=100% height=450 border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
				<TABLE width="800" bgcolor=#FFFFFF align=center cellSpacing=0 cellPadding=0 border=0>
				<TR>
					<TD height="1" class="dotline"></TD>
				</TR>
				<TR>
					<TD>
<?php 
  if($_GET['op'] == "report_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไข Database Edit
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['report'] = $db->select_query("SELECT * FROM ".TB_REPORT." WHERE id='".$_GET['id']."' ");
		$arr['report'] = $db->fetch($res['report']);
		$db->closedb ();
		//require("includes/class.resizepic.php");
		//$FILE = $_FILES['FILE'];
		if ((!$_POST['TOPIC'])OR(!$_POST['DRAW'])){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
	}
//บันทึกลงบานข้อมูล
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_REPORT,array(
			"year"=>"$_POST[YEAR]",
			"cat"=>",".implode(",", $_POST['CAT']).",",
			"topic"=>"$_POST[TOPIC]",
			"draw"=>"$_POST[DRAW]",
			"update_date"=>"".TIMESTAMP.""
		)," id=$_GET[id] ");
		$db->closedb ();
} else {
		//ทำการแก้ไขข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_REPORT,array(
			"year"=>"$_POST[YEAR]",
			"cat"=>",".implode(",", $_POST['CAT']).",",
			"topic"=>"$_POST[TOPIC]",
			"draw"=>"$_POST[DRAW]",
			"update_date"=>"".TIMESTAMP.""
		)," id=$_GET[id] ");
		$db->closedb ();
}
		
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการแก้ไข เรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=report&category=".$arr['user']['id']."\"><B>กลับหน้าหลักเอกสาร</B></A>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=reports&file=kpi&op=report_read\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	
	echo $ProcessOutput ;
}
else if($_GET['op'] == "report_edit"){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['report'] = $db->select_query("SELECT * FROM ".TB_REPORT." WHERE id='".$_GET['id']."' ");
		$arr['report'] = $db->fetch($res['report']);
		$db->closedb ();
	//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['year'] = $db->select_query("SELECT * FROM ".TB_YEAR_CAT." ORDER BY id ");
		$arr['year'] = $db->fetch($res['year']);	
		$db->closedb ();
//	CheckUser($_SESSION['user_user']);
		?>

<FORM NAME="myform" METHOD=POST ACTION="?name=reports&file=ream&op=report_edit&action=edit&id=<?=$_GET['id'];?>" enctype="multipart/form-data" onSubmit="return checkregis()">
<TABLE width=850 height="80" align="center" background="images/124.jpg" border=0 cellPadding=0 cellSpacing=0>
     <TR>
          <TD align="center" vAlign=top><B>ระบบบันทึกชื่อโครงการและงบประมาณที่ได้รับจัดสรร</B>
		  </TD>
		  </TR>
     <TR>
          <TD vAlign=top>
<TABLE width=800 height="80" align="center" border=0 cellPadding=0 cellSpacing=0>
     <TR>
          <TD vAlign=top>
<BR>
<INPUT TYPE="hidden" NAME="YEAR" size="60" VALUE="<?=$arr['year']['name'];?>"  >
<B> ชื่อโครงการ:</B>
<INPUT TYPE="text" NAME="TOPIC" size="50" VALUE="<?=$arr['report']['topic'];?>" >
<B> งบประมาณ:</B>
<INPUT TYPE="text" NAME="DRAW" size="10" VALUE="<?=$arr['report']['draw'];?>" >บาท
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
</TD>
</TR>
</table>
<TABLE width=600 height="80" align="center" border=0 cellPadding=0 cellSpacing=0>
     <TR>
          <TD vAlign=top>
<BR>
 <?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
$arr['user'] = $db->fetch($res['user']);
?>
 <table width="750" align="center" border="0" cellspacing="0" cellpadding="0">
<tr>
 <td colspan="2" align="center">
	<INPUT TYPE="submit" value=" บันทึกแก้ไข " name="submit"> 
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

?>
					</TD>
				</TR>
			</TABLE>
			<!-- user -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>