<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		?>
	<TABLE align=center cellSpacing=0 cellPadding=0 width=1005 height=500 border=0  >
			<TR>
          <TD valign="top">
		  <BR>
<TABLE align=center cellSpacing=0 cellPadding=0 width=850 background="images/124.jpg" border=0  >
        <TR align="right">
			<td width=750></td>
			<TD  width=120 align="right" valign="bottom"colspan="3"background="images/1234.jpg"><A HREF="?name=tkk3&file=bookperson&category=<?=$arr['user']['id'];?>"><FONT COLOR="red"><B>ออกจากหน้านี้</B></FONT></A></TD>
			</TR>
			</TABLE>
	
	
<?php 
$_GET['id'] = intval($_GET['id']);
//CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
//แสดงข่าวสาร/ประชาสัมพันธ์
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['tkk3'] = $db->select_query("SELECT * FROM ".TB_TKK3." WHERE id='".$_GET['id']."' ");
$arr['tkk3'] = $db->fetch($res['tkk3']);
$db->closedb ();
if(!$arr['tkk3']['id']){
	echo "<BR><BR><BR><BR><CENTER><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\" ><BR><BR><B>ไม่มีเรื่อง</B></CENTER><BR><BR><BR><BR>";
}else{
$Filetkk3Topic = DATA_DIR."/tkk3text/".$arr['tkk3']['post_date'].".txt";
	$file_open = @fopen($Filetkk3Topic, "r");
	$content = (is_resource($file_open) && ($__sz = (int)@filesize($Filetkk3Topic)) > 0 ? @fread($file_open, $__sz) : "");
	$Detail = stripslashes(FixQuotes($content));
	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$q['Pageview'] = "UPDATE ".TB_TKK3." SET pageview = pageview+1 WHERE id = '".$_GET['id']."' ";
	$sql['Pageview'] = mysql_query ( $q['Pageview'] ) or sql_error ( "db-query",mysql_error() );
	
	$db->closedb ();
?>
<table align="center" width="850" border="0" cellspacing="0" cellpadding="0" background="images/1234.jpg">
	<tr>
	<td width="850" valign="top"><B></B></td>
	<tr>
    <td width="850"  colspan="5"><B><FONT COLOR="#000066">เรื่อง : <?=$arr['tkk3']['topic'];?> (<?=$arr['tkk3']['pageview'];?>)</B>
	</td>
	</tr>
	<tr>
	<td><?=$Detail;?></td>
	</tr>
</table>

<TABLE align="center" width="850"  border="0" cellspacing="2" cellpadding="2">
	<tr>
<?php 
					 if($arr['tkk3']['full_text']){ 	  
?>
	<td width="750" align="center" bgcolor=#99FFFF ><b>รายการ</td>
    <td width="100" align="center"  bgcolor=#99FFFF align="center">ดาวน์โหลด</B></td>
	</tr>
<TR bgcolor=#ECFEE9>

	<td width="750"  >
<b><img src="images/attach.gif"> เอกสารแนบฉบับที่ 1</b>
</td>
<td width="100" align="center">
<a href="data/tkk3/<?=$arr['tkk3']['full_text'];?>" target="_blank"><b><img src="images/yfile1.png"></b> </a>
</td>
<?php  } else {
echo "";
}?>
	</tr>
<tr>
<?php 
					 if($arr['tkk3']['tkk2_id']){ 	  
?>
	<td width="750" align="center" bgcolor=#99FFFF ><b>รายการ</td>
    <td width="100" align="center"  bgcolor=#99FFFF align="center">ดาวน์โหลด</B></td>
	</tr>
	</table>
<TABLE align="center" width="850"   bgcolor=#FFFFFF border="0" cellspacing="1" cellpadding="1">
<TR >
<td width="750"  ><b><img src="images/attach.gif"> เอกสารแนบฉบับที่ 1</b></td>
<td width="100" align="center"><a href="?name=tkk2&file=readtkk3&id=<?=$arr['tkk3']['tkk2_id'];?>"><b><img src="images/yfile1.png" width="30" height="35"></b> </a></td>
<?php  } else {echo "";}?>
</tr>
	<tr bgcolor=#FFFFC6>
<?php 
					 if($arr['tkk3']['full_texts']){ 	  
?>
<td width="750"  >
<b><img src="images/attach.gif"> เอกสารแนบฉบับที่ 2</b>
</td>
<td width="100"  align="center">
<a href="data/tkk3/<?=$arr['tkk3']['full_texts'];?>" target="_blank"><b><img src="images/yfile2.png"></b></A>
</td>
<?php  } else {
echo "";
}?>
	</tr>
	<tr bgcolor=#ECFEE9>
<?php 
					 if($arr['tkk3']['full_textu']){ 	  
?>
	<td width="750" >
<b><img src="images/attach.gif"> เอกสารแนบฉบับที่ 3</b>
</td>
<td width="100"  align="center">
<a href="data/tkk3/<?=$arr['tkk3']['full_textu'];?>" target="_blank"><b><img src="images/yfile3.png"></b></A>
</td>
<?php  } else {
echo "";
}?>
	</tr>
	<tr bgcolor=#FFFFC6>
<?php 
					 if($arr['tkk3']['full_texto']){ 	  
?>
	<td width="750">
<b><img src="images/attach.gif"> เอกสารแนบฉบับที่ 4</b>
</td>
<td width="100"  align="center">
<a href="data/tkk3/<?=$arr['tkk3']['full_texto'];?>" target="_blank"><b><img src="images/yfile4.png"></b></A>
</td>
<?php  } else {
echo "";
}?>
	</tr>
	</table>

<table width="850" align="center"  border="0" cellspacing="1" cellpadding="1">
<tr>
<td valign="top"width="50%" background="images/124.jpg"><b><FONT COLOR="#000000">บุคลากรที่รับหนังสือรับแล้ว</font></b><br>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['comment'] = $db->select_query("SELECT * FROM ".TB_TKK3_COMMENT." WHERE tkk3_id='".$arr['tkk3']['id']."' and catno <>'' ORDER BY id ");
	$count=0;
	$i=0;
	while($arr['comment'] = $db->fetch($res['comment'])){

		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['comment']['catno']."' ");
		$arr['user'] = $db->fetch($res['user']);
		$__cmt_actor = mo_comment_actor_info('web_tkk3_comment', $arr['comment'], $arr['user']);

		$count  ++;
	$i++;
?>

<FONT COLOR="#000000"><?=$i.".".$__cmt_actor['name'];?></font><br>
</d>
  
<?php 



}

}
//$db->closedb ();
?>


  <?php 
//=======================================================================================================================================
//			เริ่มแสดงรายชื่อบุคลากรที่ยังไม่รับหนังสือเวียน
//=======================================================================================================================================
?>

<?php 
	
	//เรียกชื่อบุคลากรทั้งหมดมาเก็บค่าไว้
	$sql="select * from web_user order by category_name";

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

		$name = $result['category_name'];
		$schoolid = $result['id'];

		//echo $name." = ";
		
	//เรียกชื่อบุคลากรที่มีชื่อที่ต้องรับหนังสือ
		$sql1="select * from web_tkk3 where web_tkk3.id='".$arr['tkk3']['id']."' and category like '%,".$schoolid.",%' order by id";
		
		$dbquery1 = mysql_query($sql1);
		$num_rows1 = mysql_num_rows($dbquery1);

		$result1 = mysql_fetch_array($dbquery1);
		
		if($num_rows1!=0)
		{
			//$name2 = $name2.",".$name." ";
			//echo "พบในรายการรับ = ";
			
			//เริ่มกระบวนการตรวจสอบว่ารับหนังสือรึยัง
			$sql2="select * from web_tkk3_comment where tkk3_id='".$arr['tkk3']['id']."' and catno = '".$schoolid."'";
		
			$dbquery2 = mysql_query($sql2);
			$num_rows2 = mysql_num_rows($dbquery2);

			$result2 = mysql_fetch_array($dbquery2);

			if($num_rows2==0)
			{
				//echo "ยัง<br>";
				$name1 = $name1." ".$j." . ".$name." <br>";
				$j++;
			} else {
				//echo " รับแล้ว<br>";
			}
			
		}else{
			//echo "no = <br>";
		}
		

		$i++;
	} 

	if ($name1!=""){;
	?>


	<td width=50% valign="top"background="images/124.jpg" ><FONT COLOR="#990000"><b><u> บุคลากรที่ยังไม่รับหนังสือ<br>


<FONT COLOR="#ff0000"><?php  echo $name1; ?></font>
<?php 
	} else {
?>
	
<FONT COLOR="#000000"><img src="images/emotion/10.png"><b><u> บุคลากรรับหนังสือครบแล้ว<br></u></b></font>


	<?php 
$db->closedb ();	
}
//=======================================================================================================================================
//			จบการแสดงโรงเรียนที่ยังไม่รับหนังสือ
//=======================================================================================================================================
?>
			
			<!-- End tkk3 -->	
		</td></tr>
  </table>		
		  </TD>
        </TR>
      </TBODY>
    </TABLE>