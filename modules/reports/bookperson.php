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
<TR height=25>
			<TD width=80% align=center>&nbsp;&nbsp;&nbsp; &nbsp;&nbsp;&nbsp; &nbsp;&nbsp;&nbsp; &nbsp;&nbsp;&nbsp; &nbsp;&nbsp;&nbsp; &nbsp;&nbsp;&nbsp; <font color=blue>แฟ้มส่งรายงานโครงการของฉัน</font></TD>
			
			</TR>
		<TR>
			<TD colspan="2" valign="top" >
			<div align=center>
<form action="?name=report&file=index2&op=report_del&action=multidel" name="myform" method="post">
 <table width="100%"  align=center cellspacing="2" cellpadding="1" >
  <tr bgcolor="#336633" height=25>
   <td width="15" align="center"><font color="#FFFFFF"><B>ที่</B></font></td>
   <td width="435" align="center"><font color="#FFFFFF"><B>ชื่อโครงการ</B></font></td>
   <td width="160" align="center"><font color="#FFFFFF"><B>วันดำเนินการ</B></font></td>
   <td width="80" align="center"><font color="#FFFFFF"><B>งบประมาณ</B></font></td>
   <td width="80" align="center"><font color="#FFFFFF"><B>เบิกจ่าย</B></font></td>
   <td width="80" align="center"><font color="#FFFFFF"><B>คงเหลือ</B></font></td>
	<td width="200"  align="center"><font color="#FFFFFF"><B>เอกสารแนบ</B></font></td>
	<td width="50"  align="center"><font color="#FFFFFF"><B>แนบไฟล์</B></font></td>
  </tr>  
 <?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
	//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['year'] = $db->select_query("SELECT * FROM ".TB_YEAR_CAT." ORDER BY id ");
		$arr['year'] = $db->fetch($res['year']);	
		$db->closedb ();
//แสดงบทความ
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 100 ;
$SUMPAGE = $db->num_rows(TB_REPORT,"id","$SQLwhere cat like '%,".$arr['user']['id'].",%'  and year='".$arr['year']['name']."'");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;
$res['report'] = $db->select_query("SELECT * FROM ".TB_REPORT." WHERE cat like '%,".$arr['user']['id'].",%'  and year='".$arr['year']['name']."' ORDER BY id DESC LIMIT $goto, $limit   ");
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
		<td valign="top"><img src="images/attach.gif"><?=$arr['reportfile']['full_text'];?></td>
		<td valign="top"><?php echo $arr['report']['topic'];?></td>
		<td valign="top"><?php echo $arr['report']['date'];?></td>
		<td valign="top" align="right"><?php $__draw = (float)str_replace(',', '', (string)($arr['report']['draw'] ?? 0)); echo number_format($__draw,2, '.', ',') ;?></td>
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

<?php $__sum = (float)str_replace(',', '', (string)($sum ?? 0)); echo number_format($__sum,2, '.', ','); ?>
</td>
		<td valign="top" align="right"><?php echo number_format($__draw-$__sum,2, '.', ',');?></td>
		<td valign="top" >

<?php 
$res['reportfile'] = $db->select_query("SELECT * FROM ".TB_REPORTFILE." WHERE report_id='".$arr['report']['id']."'  and year='".$arr['year']['name']."'  ORDER BY post_date ASC");
while($arr['reportfile'] = $db->fetch($res['reportfile']))
	{
?>	
<?php 
					 if(($arr['reportfile']['full_text'])){ 	  
?>
<?php 
$str = $arr['reportfile']['name'];
$cutstr = substr($str,0,80);
echo "<A HREF=\"data/report/".$arr['reportfile']['full_text']."\" target=\"_blank\" >&Oslash; ".$cutstr."</A>";
// 
?>
&nbsp;<font color=red><a href="javascript:Confirm('?name=reports&file=addfile&op=reportfile_del&id=<?php  echo $arr['reportfile']['id'];?>&prefix=<?php  echo $arr['reportfile']['post_date'];?>','คุณมั่นใจในการลบหัวข้อนี้ ?');"><img src="images/publish_x.png"  border="0" alt="ลบ" ></a></font><BR>
<?php  } else {echo "";}?>		
	<?php 
$count++;
$i++;
if (($count%1) == 0) { echo ""; $count=0; }
}
?> 			

	
			</td>

<td valign="top" align="center"  >
<a href="?name=reports&file=addfile&op=reportfile_add&id=<?php echo $arr['report']['id'];?>"><img alt=แก้ไข src="images/edit.gif"></a></td>
	
		</TR>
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
SplitPage($page,$totalpage,"?name=reports&file=bookperson&op=report_read&category=".$_GET['category']."");
				echo $ShowSumPages ;
				echo $ShowPages ;
?>
</div>
		  </TD>
        </TR>
      </TBODY>
    </TABLE>
