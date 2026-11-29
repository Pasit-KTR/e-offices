<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<link href="style.css" rel="stylesheet" type="text/css">
	<TABLE align="center" cellSpacing=0 cellPadding=0 width=100% height=420 border=0>
      <TBODY>
        <TR>
          <TD align="center" vAlign=top>
<div align=left>&nbsp;&nbsp;&nbsp;&nbsp;&copy; <a href="?name=reports&file=reportkpi&op=report_read"><B>กลับหน้าโครงการ</B></a></div>
<?php 

	//////////////////////////////////////////// กรณีเพิ่ม Database
if($_GET['op'] == "reportcat_add"){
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
<font color=red><B>รายละเอียดการเบิกจ่ายงบประมาณโครงการ<?php echo $arr['report']['topic'];?></B></font>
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
   <td width="70%" align="center"><font color="#FFFFFF"><B>รายการ</B></font></td>
   <td width="15%" align="center"><font color="#FFFFFF"><B>จำนวนเงิน</B></font></td>
   <td width="10%" align="center"><font color="#FFFFFF"><B>วัน/เดือน/ปี</B></font></td>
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