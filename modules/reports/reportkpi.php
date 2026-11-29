<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
 <?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
	//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['year'] = $db->select_query("SELECT * FROM ".TB_YEAR_CAT." ORDER BY id ");
		$arr['year'] = $db->fetch($res['year']);	
?>
<TABLE cellSpacing=0 cellPadding=0 width=100% height=400 align=center  border=0>
      <TBODY>
		<TR height=25>
			<TD width=100% align=center> <font color=blue>รานงานผลการใช้จ่ายงบประมาณและรายงานผลการดำเนินงานตามแผนงานโครงการ ปีงบประมาณ <?php echo $arr['year']['name'];?></font></TD>
			</TR>
			<TR>
			<TD colspan="3" valign="top" >			
			<form action="?name=report&file=index2&op=report_del&action=multidel" name="myform" method="post">
			 <table width="100%"  align=center cellspacing="2" cellpadding="1" >
				<tr bgcolor="#336633" height=25>
				<td width="5%" align="center"><font color="#FFFFFF"><B>ที่</B></font></td>
				<td width="30%" align="center"><font color="#FFFFFF"><B>ชื่อโครงการ</B></font></td>
				<td width="10%"  align="center"><font color="#FFFFFF"><B>ระยะเวลา</B></font></td>
				<td width="10%" align="center"><font color="#FFFFFF"><B>งบประมาณ</B></font></td>
				<td width="10%" align="center"><font color="#FFFFFF"><B>เบิกจ่าย</B></font></td>
				<td width="10%" align="center"><font color="#FFFFFF"><B>คงเหลือ</B></font></td>
				<td width="10%" align="center"><font color="#FFFFFF"><B>ร้อยละ</B></font></td>
				<td width="5%" align="center"><font color="#FFFFFF"><B>ดู</B></font></td>
				<td width="10%"  align="center"><font color="#FFFFFF"><B>เอกสารโครงการ</B></font></td>
				</tr>  
 <?php 
//แสดงบทความ
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['report'] = $db->select_query("SELECT * FROM ".TB_REPORT." WHERE year='".$arr['year']['name']."'  ORDER BY id ASC  ");
$count=0;
$i=1;
while($arr['report'] = $db->fetch($res['report']))
	{
 ?>
<tr bgcolor="#FFFFFF" >
		<td align="center" valign="top"><?php  echo"".$i?></td>
		<td valign="top"><?php echo $arr['report']['topic'];?>
		<BR>
		<?php 
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE status='1' ORDER BY post_date DESC ");
while($arr['user'] = $db->fetch($res['user']))
	{
//เรียกชื่อโรงเรียนที่มีชื่อที่ต้องรับหนังสือ
		$sql1="select * from web_report where web_report.id='".$arr['report']['id']."' and cat like '%,".$arr['user']['id'].",%' order by id";
		
		$dbquery1 = mysql_query($sql1);
		$num_rows1 = mysql_num_rows($dbquery1);

		$result1 = mysql_fetch_array($dbquery1);
		
		if($num_rows1!=0)
		{
?> 
<font color=blue><?php echo $arr['user']['category_name'];?> ,</font>
<?php 
}}
?> 			
		</td>
<td align="center" valign="top"><?php echo $arr['report']['date'];?></td>
<td valign="top" align="right"><?php echo number_format((float)str_replace(',', '', (string)($arr['report']['draw'] ?? 0)),2, '.', ',') ;?></td>
		<td valign="top" align="right">
<?php
// Make 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = "SELECT ream SUM(ream) FROM web_report_category  WHERE  report_id='".$arr['report']['id']."' and year='".$arr['year']['name']."' GROUP BY id"; 
$sql1="select sum(ream) as tt1 from web_report_category where   report_id='".$arr['report']['id']."' and year='".$arr['year']['name']."'  ";
			$dbquery1 = mysql_query($sql1);
			$result1 = mysql_fetch_array($dbquery1);
			$sum=$result1['tt1'];
?>
<?php  echo number_format((float)str_replace(',', '', (string)($sum ?? 0)),2, '.', ','); ?>
</td>
		<td valign="top" align="right"><?php $__draw = (float)($arr['report']['draw'] ?? 0); $__sum = (float)($sum ?? 0); echo number_format($__draw - $__sum, 2, '.', ',');?></td>
		<td valign="top" align="right"><?php echo number_format($__draw != 0 ? ($__sum * 100 / $__draw) : 0, 2, '.', ',');?></td>		
		<td valign="top" align="center"><a href="?name=reports&file=reream&op=reportcat_add&id=<?php echo $arr['report']['id'];?>"><img alt=อ่าน src="images/read.png" width=20></a></td>		
<td valign="top"  >
<?php 
$res['reportfile'] = $db->select_query("SELECT * FROM ".TB_REPORTFILE." WHERE report_id='".$arr['report']['id']."' and year='".$arr['year']['name']."'  ORDER BY post_date DESC ");
while($arr['reportfile'] = $db->fetch($res['reportfile']))
	{
?>	
<?php 
					 if(($arr['reportfile']['full_text'])){ 	  
?>
 <?php 
$str = $arr['reportfile']['name'];
$cutstr = substr($str,0,40);
echo "<A HREF=\"data/report/".$arr['reportfile']['full_text']."\" target=\"_blank\" >&copy; <font color=red>$cutstr</A></font><BR>";
//</font><BR>
	?>	
<?php  } else {echo "";}?>
<?php 
if (($count%1) == 0) { echo ""; $count=0; }
}
?>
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
 </form>		 <table width="100%"  align=center cellspacing="2" cellpadding="1" >
				<tr bgcolor="#CCFFDD" height=25>
		  <td width="45%"align="right" valign="top">&nbsp;รวมยอดทั้งหมด</td>
<?php
// Make 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = "SELECT draw SUM(draw) FROM web_report WHERE  year='".$arr['year']['name']."' GROUP BY id"; 
$sql2="select sum(draw) as tt2 from web_report where   year='".$arr['year']['name']."'  ";
			$dbquery2 = mysql_query($sql2);
			$result2 = mysql_fetch_array($dbquery2);
			$suma=$result2['tt2'];
?>

		<td width="10%" valign="top" align="right"><?php $__suma = (float)($suma ?? 0); echo number_format($__suma, 2, '.', ','); ?></td>
		<td width="10%" valign="top" align="right">
<?php
// Make 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = "SELECT ream SUM(ream) FROM web_report_category  WHERE   year='".$arr['year']['name']."' GROUP BY id"; 
$sql1="select sum(ream) as tt1 from web_report_category where   year='".$arr['year']['name']."'  ";
			$dbquery1 = mysql_query($sql1);
			$result1 = mysql_fetch_array($dbquery1);
			$sum=$result1['tt1'];
			$__sum_all = (float)($sum ?? 0);
?>
<?php  echo number_format($__sum_all, 2, '.', ','); ?>
</td>
		<td width="10%" valign="top" align="right"><?php echo number_format($__suma - $__sum_all, 2, '.', ',');?></td>
		<td width="10%"valign="top" align="right"><?php echo number_format($__suma != 0 ? ($__sum_all * 100 / $__suma) : 0, 2, '.', ',');?></td>		
		<td width="5%"valign="top" align="right">&nbsp;</td>		
		<td width="10%"valign="top" align="right">&nbsp;</td>		
</tr>
</table>
 
		  </TD>
        </TR>
      </TBODY>
    </TABLE>