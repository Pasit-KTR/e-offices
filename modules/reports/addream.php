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
	<TABLE align="center" cellSpacing=0 cellPadding=0 width=100% height=420 border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>

<?php 
 if($_GET['op'] == "reportcat_add" AND $_GET['action'] == "add"){
	//////////////////////////////////////////// กรณีเพิ่ม Database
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
			$FILE = $_FILES['files1'];
			$FILE = $_FILES['files2'];
			$FILE = $_FILES['files3'];
			$FILE = $_FILES['files4'];
		if (!$_POST['TOPIC'] ){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน หรือไฟล์มีขนาดใหญ่กว่า 2 MB')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}
		$__ream_clean = str_replace(array(',', ' '), '', trim((string)($_POST['REAM'] ?? '0')));
		if ($__ream_clean === '' || !is_numeric($__ream_clean)) {
			echo "<script language='javascript'>alert('กรุณากรอกจำนวนเงินเป็นตัวเลขเท่านั้น');history.back();</script>";
			exit();
		}
//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->add_db(TB_REPORT_CAT,array(
			"year"=>"$_POST[YEAR]",
			"report_id"=>"$_POST[REPORT_ID]",
			"dmy"=>"$_POST[DMY]",
			"topic"=>"$_POST[TOPIC]",
			"ream"=>$__ream_clean,
			"post_date"=>"".TIMESTAMP.""));
		$db->closedb ();
} else {
		$__ream_clean = str_replace(array(',', ' '), '', trim((string)($_POST['REAM'] ?? '0')));
		if (!is_numeric($__ream_clean)) $__ream_clean = '0';
			//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$db->add_db(TB_REPORT_CAT,array(
			"year"=>"$_POST[YEAR]",
			"report_id"=>"$_POST[REPORT_ID]",
			"dmy"=>"$_POST[DMY]",
			"topic"=>"$_POST[TOPIC]",
			"ream"=>$__ream_clean,
			"post_date"=>"".TIMESTAMP.""));
		$db->closedb ();
}

		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการเพิ่ม  เข้าสู่ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
	    $ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=reports&file=addream&op=reportcat_add&id=".$arr['report']['id']."\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";


	echo $ProcessOutput ;
}
else if($_GET['op'] == "reportcat_add"){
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
//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['report'] = $db->select_query("SELECT * FROM ".TB_REPORT." WHERE year='".$arr['year']['name']."' and id='".$_GET['id']."' ");
		$arr['report'] = $db->fetch($res['report']);
		$db->closedb ();
		?>
<FORM NAME="myform" METHOD=POST ACTION="?name=reports&file=addream&op=reportcat_add&action=add&id=<?=$_GET['id'];?>"enctype="multipart/form-data" id="myform" onSubmit="return checkregis()">
<BR>
<TABLE width=90% height="80" align="center" background="images/124.jpg" border=0 cellPadding=0 cellSpacing=0>
     <TR>
          <TD align="center" vAlign=top><B>รายการเบิกจ่าย</B>
		  </TD>
		  </TR>
     <TR>
          <TD vAlign=top>
<TABLE width=900 height="80" align="center" border=0 cellPadding=0 cellSpacing=0>
     <TR>
          <TD vAlign=top>
<INPUT TYPE="hidden" NAME="YEAR" size="60" VALUE="<?=$arr['year']['name'];?>"  >
ชื่อโครงการ : <?=$arr['report']['topic'];?>
<BR>
<INPUT TYPE="hidden" NAME="REPORT_ID" size="10" VALUE="<?=$arr['report']['id'];?>" >
<B> ชื่อรายการ : </B>
<INPUT TYPE="text" NAME="TOPIC" size="40"  >
<B> เบิกจ่าย/ผูกพัน :</B>
<INPUT TYPE="number" step="0.01" NAME="REAM" id="rdo1" size="10" style="width:140px;"> บาท
<B> วัน/เดือน/ปี :</B>
<INPUT TYPE="text" NAME="DMY" id="rdo1"  size="10">
<INPUT TYPE="submit" value=" บันทึก" name="submit"style="background-color:#FFFF99"></center>
		  </TD>
				</TR>
</table>
</FORM>

	<?php
// Make สถิติลาป่วย
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = "SELECT ream SUM(ream) FROM web_report_category  WHERE  report_id='".$arr['report']['id']."' and year='".$arr['year']['name']."' GROUP BY id"; 
$sql1="select sum(ream) as tt1 from web_report_category where   report_id='".$arr['report']['id']."' and year='".$arr['year']['name']."'  ";
			$dbquery1 = mysql_query($sql1);
			$result1 = mysql_fetch_array($dbquery1);
			$sum=$result1['tt1'];
?>
<div align=right><?php $__draw = (float)str_replace(',', '', (string)($arr['report']['draw'] ?? 0)); $__sum = (float)str_replace(',', '', (string)($sum ?? 0)); ?>งบประมาณ <?php echo number_format($__draw,2, '.', ',');?> บาท เบิกจ่าย <?php echo number_format($__sum,2, '.', ','); ?> บาท คงเหลือ <?php echo number_format($__draw-$__sum,2, '.', ',');?> บาท&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</div>
<form action="?name=reports&file=addream&op=reportcat_del&action=multidel" name="myform2" method="post" id=<?php $_GET['id'];?>  >
<TABLE cellSpacing=0 cellPadding=0 width=100% height=400 align=center  border=0>
      <TBODY>
		<TR>
			<TD colspan="3" valign="top" >	
<TABLE cellSpacing=1 cellPadding=1 width=99%  align=center  border=0>
      <TBODY>

 <?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
?>

		<TR>
			<TD colspan="3" valign="top" >			
  <tr bgcolor="#336633" height=25>
   <td width="5%" align="center"><font color="#FFFFFF"><B>ที่</B></font></td>
   <td width="50%" align="center"><font color="#FFFFFF"><B>รายการ</B></font></td>
   <td width="15%" align="center"><font color="#FFFFFF"><B>จำนวนเงิน</B></font></td>
   <td width="10%" align="center"><font color="#FFFFFF"><B>วัน/เดือน/ปี</B></font></td>
	<td width="20%"  align="center"><font color="#FFFFFF"><B>จัดการ</B></font></td>
  </tr>  
 <?php 
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['report'] = $db->select_query("SELECT * FROM ".TB_REPORT_CAT." WHERE report_id='".$arr['report']['id']."' and year='".$arr['year']['name']."' ORDER BY id DESC  ");
$count=0;
$i=1;
while($arr['report'] = $db->fetch($res['report']))
	{
	if ($count==0) { echo "<TR>"; }


	if ($i%2==0) 
			{
				?><tr bgcolor="#FFFFCC"><?php 
			} else {
				?><tr bgcolor="#E6FE99" ><?php 
			} ?>

		<td valign="top"><?php  echo"".$i?></td>
		<td valign="top"><?php echo $arr['report']['topic'];?></td>
		<td valign="top" align="right"><?php $__rm_raw = trim((string)($arr['report']['ream'] ?? '')); $__rm_num = str_replace(',', '', $__rm_raw); echo (is_numeric($__rm_num) ? number_format((float)$__rm_num, 2, '.', ',') : htmlspecialchars($__rm_raw, ENT_QUOTES, 'UTF-8')); ?></td>
		<td valign="top" align="center"><?php echo $arr['report']['dmy'];?></td>
<td valign="top" align="center">
<a href="?name=reports&file=reamedit&op=reportcat_edit&id=<?php echo $arr['report']['id'];?>"><img src="images/B_edit.png"></a> 
<font color=red><a href="javascript:Confirm('?name=reports&file=addream&op=reportcat_del&id=<?php  echo $arr['report']['id'];?>&prefix=<?php  echo $arr['report']['post_date'];?>','คุณมั่นใจในการลบหัวข้อนี้ ?');"><img src="images/publish_x.png"  border="0" alt="ลบ" ></a></font><BR>
</td>
</tr>

	<?php 
$count++;
$i++;
if (($count%1) == 0) { echo ""; $count=0; }
}
$db->closedb ();
//จบการแสดงข่าวสาร
?> 
</table>
	</FORM>
</td>
</tr>
</table>

<BR><BR>
<?php 
	}else{
		//กรณีไม่ผ่าน
		echo  $PermissionFalse ;
	}
}else if($_GET['op'] == "reportcat_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['report'] = $db->select_query("SELECT * FROM ".TB_REPORT_CAT." WHERE id='".$value."' ");
			$arr['report'] = $db->fetch($res['report']);
			$db->del(TB_REPORT_CAT," id='".$value."' "); 
			$db->closedb ();
		}

	}else{
	}
}
else if($_GET['op'] == "reportcat_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$db->del(TB_REPORT," id='".$_GET[id]."' ");
			$res['report'] = $db->select_query("SELECT * FROM ".TB_REPORT_CAT." WHERE id='".$_GET['id']."' ");
			$arr['report'] = $db->fetch($res['report']);
			$db->del(TB_REPORT_CAT," id='".$_GET['id']."' "); 
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=user&file=report\"><B>กลับหน้า จัดการขุมความรู้</B></A>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=reports&file=addream&op=reportcat_add&id=".$arr['report']['report_id']." \">";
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