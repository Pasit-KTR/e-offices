<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>

<SCRIPT LANGUAGE='JAVASCRIPT' TYPE='TEXT/JAVASCRIPT'>
 <!--
var win=null;
function NewWindow(mypage,myname,w,h,pos,infocus){
if(pos=="random"){myleft=(screen.width)?Math.floor(Math.random()*(screen.width-w)):100;mytop=(screen.height)?Math.floor(Math.random()*((screen.height-h)-75)):100;}
if(pos=="center"){myleft=(screen.width)?(screen.width-w)/2:100;mytop=(screen.height)?(screen.height-h)/2:100;}
else if((pos!='center' && pos!="random") || pos==null){myleft=0;mytop=20}
settings="width=" + w + ",height=" + h + ",top=" + mytop + ",left=" + myleft + ",scrollbars=yes,location=no,directories=no,status=no,menubar=no,toolbar=no,resizable=no";win=window.open(mypage,myname,settings);
win.focus();}
// -->
</script>
<TABLE cellSpacing=0 cellPadding=0 width=100% height=400 align=center  border=0>
      <TBODY>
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
<TR height=25>
			<TD width=20% align=left>&nbsp;&nbsp;&nbsp;
			<?php 
			if  ($arr['user']['work']=='15'){  // ตรวจสิทธิ์ ผู้กำกับ============================ 
			?>
			<A HREF="?name=reports&file=addbook&op=report_add"><B>บันทึกโครงการ</B></A>	</font>
			<?php  } ?>	
			</TD>
			<TD width=55% align=center> <font color=blue>รายงานผลการใช้จ่ายงบประมาณและการดำเนินงานตามแผนงานโครงการ ปีงบประมาณ <?php echo $arr['year']['name'];?></font></TD>
			<TD width=5% align=right>&nbsp;&nbsp;&nbsp;</TD>
			</TR>
		<TR>
			<TD colspan="3" valign="top" >			
<form action="?name=report&file=index2&op=report_del&action=multidel" name="myform" method="post">
 <table width="100%"  align=center cellspacing="2" cellpadding="1" >
  <tr bgcolor="#336633" height=25>
   <td width="3%" align="center"><font color="#FFFFFF"><B>ที่</B></font></td>
   <td width="31%" align="center"><font color="#FFFFFF"><B>ชื่อโครงการ</B></font></td>
   <td width="10%" align="center"><font color="#FFFFFF"><B>วัน-เดือน-ปี </B></font></td>
   <td width="8%" align="center"><font color="#FFFFFF"><B>งบประมาณ</B></font></td>
   <td width="8%" align="center"><font color="#FFFFFF"><B>เบิกจ่าย</B></font></td>
   <td width="8%" align="center"><font color="#FFFFFF"><B>คงเหลือ</B></font></td>
   <td width="5%" align="center"><font color="#FFFFFF"><B>ร้อยละ</B></font></td>
	<td width="15%"  align="center"><font color="#FFFFFF"><B>เอกสาร</B></font></td>
	<td width="5%"  align="center"><font color="#FFFFFF"><B>แนบไฟล์</B></font></td>
	<td width="10%"  align="center"><font color="#FFFFFF"><B>จัดการ</B></font></td>
  </tr>  
 <?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);


//แสดงบทความ
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 100 ;
$SUMPAGE = $db->num_rows(TB_REPORT,"id","$SQLwhere year='".$arr['year']['name']."' ");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;
$res['report'] = $db->select_query("SELECT * FROM ".TB_REPORT."  WHERE year='".$arr['year']['name']."' ORDER BY id DESC LIMIT $goto, $limit   ");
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
		<td valign="top"><?php echo $arr['report']['topic'];?> <BR>ผู้รับผิดชอบ : 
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
		<td valign="top" align="center"><?php echo $arr['report']['date'];?> </td>
		<td valign="top" align="right"><?php echo number_format((float)str_replace(',', '', (string)($arr['report']['draw'] ?? 0)),2, '.', ',') ;?></td>
		<td valign="top" align="right">
		<?php
// Make สถิติลาป่วย
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = "SELECT ream SUM(ream) FROM web_report_category  WHERE  report_id='".$arr['report']['id']."' and year='".$arr['year']['name']."' GROUP BY id"; 
$sql1="select sum(ream) as tt1 from web_report_category where   report_id='".$arr['report']['id']."' and year='".$arr['year']['name']."'  ";
			$dbquery1 = mysql_query($sql1);
			$result1 = mysql_fetch_array($dbquery1);
			$sum=$result1['tt1'];
?>
<?php $__sum = (float)($sum ?? 0); $__draw = (float)($arr['report']['draw'] ?? 0); echo number_format($__sum, 2, '.', ','); ?>
</td>
		<td valign="top" align="right"><?php echo number_format($__draw - $__sum, 2, '.', ',');?></td>
		<td valign="top" align="right"><?php echo number_format($__draw != 0 ? ($__sum * 100 / $__draw) : 0, 2, '.', ',');?></td>
<td valign="top" >
<?php 
$res['reportfile'] = $db->select_query("SELECT * FROM ".TB_REPORTFILE." WHERE report_id='".$arr['report']['id']."' and year='".$arr['year']['name']."' ORDER BY post_date DESC ");
while($arr['reportfile'] = $db->fetch($res['reportfile']))
	{
?>	
<?php 
					 if(($arr['reportfile']['full_text'])){ 	  
?>
<?php 
$str = $arr['reportfile']['name'];
$cutstr = substr($str,0,55);
echo "<A HREF=\"data/report/".$arr['reportfile']['full_text']."\" target=\"_blank\" >&nbsp;&reg; ".$cutstr."</A>";
// </font><BR>
	?>	
&nbsp;<font color=red><a href="javascript:Confirm('?name=reports&file=addfile2&op=reportfile_del&id=<?php  echo $arr['reportfile']['id'];?>&prefix=<?php  echo $arr['reportfile']['post_date'];?>','คุณมั่นใจในการลบหัวข้อนี้ ?');"><img src="images/publish_x.png"  border="0" alt="ลบ" ></a></font><BR>
<?php  } else {echo "";}?>

	<?php 
$count++;
$i++;
if (($count%1) == 0) { echo ""; $count=0; }
}
?> 			

			</td>
<td valign="top" align="center"  >
<a href="?name=reports&file=addfile2&op=reportfile_add&id=<?php echo $arr['report']['id'];?>"><img alt=แก้ไข src="images/edit.gif"></a></td>
<td valign="top" align="center">
 <?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);	
?>
<?php 
					 if(($arr['user']['plan']==15)){ 	  
?>
<a href="?name=reports&file=ream&op=report_edit&id=<?php echo $arr['report']['id'];?>"><img src="images/b_edit.png"></a>
<?php  } else {echo "";}?>
&nbsp;
<a href="?name=reports&file=addream&op=reportcat_add&id=<?php echo $arr['report']['id'];?>"><img src="images/add.gif"></a>
&nbsp;
<?php 
					 if(($arr['user']['plan']==15)){ 	  
?>
<a href="?name=reports&file=delream&op=reportcat_add&id=<?php echo $arr['report']['id'];?>"><img src="images/publish_x.png"  border="0" alt="ลบ" ></a>
<?php  } else {echo "";}?>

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

 </form>	
	<div align=right>
<?php 
SplitPage($page,$totalpage,"?name=reports&file=kpi&op=report_read");
				echo $ShowSumPages ;
				echo $ShowPages ;
?>
</div>
		  </TD>
        </TR>
      </TBODY>
    </TABLE>
