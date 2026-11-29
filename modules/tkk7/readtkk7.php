<?php 
CheckUsersch($_SESSION['usersch_user'], $_SESSION['usersch_pwd']);
?>
<?php
include 'includes/connect.php';
?>
	<TABLE cellSpacing=0 cellPadding=0 width=1005 height=450 align=center border=0>
        <TR>
          <TD align=center  Valign=top>
		  <BR>
<?php 
$_GET['id'] = intval($_GET['id']);
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['tkk7'] = $db->select_query("SELECT * FROM ".TB_TKK7." WHERE id='".$_GET['id']."' ");
$arr['tkk7'] = $db->fetch($res['tkk7']);

$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE id='".$arr['tkk7']['posted']."' ");
$arr['usersch'] = $db->fetch($res['usersch']);
$db->closedb ();
if(!$arr['tkk7']['id']){
	echo "<BR><BR><BR><BR><CENTER><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\" ><BR><BR><B>ไม่มีเรื่อง</B></CENTER><BR><BR><BR><BR>";
}else{
	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$q['Pageview'] = "UPDATE ".TB_TKK7." SET pageview = pageview+1 WHERE id = '".$_GET['id']."' ";
	$sql['Pageview'] = mysql_query ( $q['Pageview'] ) or sql_error ( "db-query",mysql_error() );
	$db->closedb ();
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE username='".$_SESSION['usersch_user']."' ");
		$arr['usersch'] = $db->fetch($res['usersch']);
?>
<TABLE align=center cellSpacing=0 cellPadding=0 width=800  border=0  >
        <TR align="left">
<td width=700></td>
			<td width=100 align=center background="images/1234.jpg"><a href="?name=tkk7&file=checkschool&category=<?php  echo $arr['usersch']['id'];?>"><font color=red><u>ออกจากหน้านี้</u></font></a></td>
			</TR>
			</TABLE>
<table width="800" border="0" cellspacing="0" cellpadding="0"background="images/1234.jpg">
<tr>
<td width="800" valign="top"><B><FONT COLOR="#990000" >
<?php 

if($_SESSION['user_user']){
	//Admin Login Show Icon
?>
				  <a href="javascript:Confirm('?name=tkk7&file=addschool&op=tkk7_del&id=<?php  echo $arr['tkk7']['id'];?>&prefix=<?php  echo $arr['tkk7']['post_date'];?>','คุณมั่นใจในการลบหัวข้อนี้ ?');"><img src="images/admin/trash.gif"  border="0" alt="ลบ" >ลบ</a>
<?php 
}
?>
</FONT></B></td>
				   <tr>
    <td width="800"  colspan="5"> <IMG SRC="images/crut.png"></td>
				 </tr>
  <tr>
    <td width="800"  colspan="5"> <B>เลขทะเบียน :  <?=$arr['tkk7']['tabain'];?> </B></td>
				 </tr>
 <tr>
    <td width="800" colspan="5"> <B>เรื่อง : <?=$arr['tkk7']['topic'];?> </B></td>
				 </tr>
 <tr>
    <td width="800"  colspan="5"> <B>	ลงวันที่ : <?php echo ("".thai_date_fullmonth(strtotime($arr['tkk7']['date']))."" );?>
 </B></td>
				 </tr>
 <tr>
    <td width="800"  colspan="5"> <B>ผู้ส่ง : <?=$arr['usersch']['name'];?></B></td>
				 </tr>
 <tr>
    <td width="800" colspan="5"> <B>ว/ด/ป ที่ส่ง : <?php echo ThaiTimeConvert($arr['tkk7']['post_date'],'','');?></B></td>
				 </tr>
				  <tr>
<?php 
					 if($arr['tkk7']['full_text']){ 	  
?>
    <td width="800"  colspan="5">
	<BR><b>เอกสาร : </b>
<?php 
					 if($arr['tkk7']['full_text']){ 	  
?>
<a href="data/tkk7/<?=$arr['tkk7']['full_text'];?>" target="_blank"><b>หนังสือนำ</b></A>
<?php  } else {echo "";}?>
 <?php 
					 if($arr['tkk7']['full_texts']){ 	  
?>
<a href="data/tkk7/<?=$arr['tkk7']['full_texts'];?>" target="_blank"><b>สิ่งที่ส่งมาด้วย  1</b></A>
<?php  } else {echo "";}?>
<?php 
					 if($arr['tkk7']['full_textu']){ 	  
?>
<a href="data/tkk7/<?=$arr['tkk7']['full_textu'];?>" target="_blank"><b>สิ่งที่ส่งมาด้วย  2</b></A>
<?php  } else {echo "";}?>
<?php 
					 if($arr['tkk7']['full_texto']){ 	  
?>
<a href="data/tkk7/<?=$arr['tkk7']['full_texto'];?>" target="_blank"><b>สิ่งที่ส่งมาด้วย  3</b></A>
<?php  } else {echo "";}?>
</td>
<?php  } ?>
		 </tr></table>
<table width="800"   border="0" cellspacing="0" cellpadding="0"background="images/127.jpg">
<tr>
<td width="400" valign="top" ><b><FONT COLOR="#990000" >หน่วยงานที่รับหนังสือรับแล้ว</font></b><br>
<?php 
	//ต้นเพิ่มไม่ให้แสดงในกรณีรายชื่อโรงเรียนไม่มี 18 ก.พ. 54
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['comment'] = $db->select_query("SELECT * FROM ".TB_TKK7_COMMENT." WHERE tkk7_id='".$arr['tkk7']['id']."' and catno <>'' ORDER BY id ");
	$count=0;
	$i=1;
	while($arr['comment'] = $db->fetch($res['comment'])){

		$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE id='".$arr['comment']['catno']."' ");
		$arr['usersch'] = $db->fetch($res['usersch']);	
		$__cmt_actor = mo_comment_actor_info('web_tkk7_comment', $arr['comment'], $arr['usersch']);

		$count  ++;
		
?>
<FONT COLOR="#000000"> <?=" ".$i."."?><b><?=$__cmt_actor['name'];?> </font></b><br>
<?php 
$count++;
$i++;


}

}
//$db->closedb ();
?>

<?php 
//=======================================================================================================================================
//			เริ่มแสดงชื่อโรงเรียนที่ยังไม่รับหนังสือ
//=======================================================================================================================================
?>

<?php 
	
	//เรียกชื่อโรงเรียนทั้งหมดมาเก็บค่าไว้
	$sql="select * from web_usersch order by name";

	$dbquery = mysql_query($sql);
	$num_rows = mysql_num_rows($dbquery);
	//echo $num_rows;
	$i=0;
	$j=1;
	$tmpschoolname="";
	$name="";
	while ($i < $num_rows)
	{

		$result = mysql_fetch_array($dbquery);

		$name = $result['name'];
		$schoolid = $result['id'];

		//echo $name." = ";
		
		//เรียกชื่อโรงเรียนที่มีชื่อที่ต้องรับหนังสือ
		$sql1="select * from web_tkk7 where web_tkk7.id='".$arr['tkk7']['id']."' and category like '%,".$schoolid.",%' order by id";
		
		$dbquery1 = mysql_query($sql1);
		$num_rows1 = mysql_num_rows($dbquery1);

		$result1 = mysql_fetch_array($dbquery1);
		
		if($num_rows1!=0)
		{
			//$name2 = $name2.",".$name." ";
			//echo "พบในรายการรับ = ";
			
			//เริ่มกระบวนการตรวจสอบว่าในรายชื่อโรงเรียนที่ต้องรับเอกสารรับหรือยัง
			$sql2="select * from web_tkk7_comment where tkk7_id='".$arr['tkk7']['id']."' and catno like '".$schoolid."%'";
		
			$dbquery2 = mysql_query($sql2);
			$num_rows2 = mysql_num_rows($dbquery2);

			$result2 = mysql_fetch_array($dbquery2);

			if($num_rows2==0)
			{
				
				$name1 = $name1." ".$j." . ".$name." <br>";
				$j++;
			}
			
		
		}
		

		$i++;
	} 

	if ($name1!=""){;
	?>
<td width=400 valign="top"><FONT COLOR="#990000" ><b><u> หน่วยงานที่ยังไม่รับหนังสือ<br>


<FONT COLOR="#ff0000"><?php  echo $name1; ?></font>
<?php 

	} else {
?>
<FONT COLOR="#000000" ><b><u>โรงเรียนรับหนังสือครบแล้ว<br></u></b></font>

<tr>
	<?php 
	}
//=======================================================================================================================================
//			จบการแสดงโรงเรียนที่ยังไม่รับหนังสือ
//=======================================================================================================================================
?>
</td></tr>
  </table>		
			
							</TD>
						</TR>
						</TABLE>
			<!-- End tkk7 -->	
			
		  </TD>
        </TR>
      </TBODY>
    </TABLE>