<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<link href="style_web.css" rel="stylesheet" type="text/css" />
<script type="text/javascript">
function showemotion() {
	emotion1.style.display = 'none';
	emotion2.style.display = '';
}
function closeemotion() {
	emotion1.style.display = '';
	emotion2.style.display = 'none';
}

function emoticon(theSmilie) {

	document.form2.COMMENT.value += ' ' + theSmilie + ' ';
	document.form2.COMMENT.focus();
}
</script>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);

//แสดงข่าวสาร/ประชาสัมพันธ์
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['tkk3'] = $db->select_query("SELECT * FROM ".TB_TKK3." WHERE id='".$_GET['id']."' ");
$arr['tkk3'] = $db->fetch($res['tkk3']);
$db->closedb ();
		?>	
<TABLE align=center cellSpacing=0 cellPadding=0 width=750 height=500  border=0  >
			<TR>
          <TD valign="top">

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
<table align="center" width="750" border="0" cellspacing="0" cellpadding="0" background="images/1234.jpg">
	<tr>
	<td width="750" valign="top"><B></B></td>
	<tr>
    <td width="750"  colspan="5"><B><FONT COLOR="#000066">เรื่อง : <?=$arr['tkk3']['topic'];?></B>
	</td>
	</tr>
	<tr>
	<td><?=$Detail;?></td>
	</tr>
</table>
<TABLE align="center" width="750"     border="0" cellspacing="1" cellpadding="1">
<tr>
<td valign="top">
<TABLE align="center" width="750"  bgcolor=#99FFFF border="0" cellspacing="1" cellpadding="1">
	<tr>
<?php 
					 if($arr['tkk3']['tkk2_id']){ 	  
?>
	<td width="400" align="center" bgcolor=#99FFFF ><b>รายการ</td>
    <td width="100" align="center"  bgcolor=#99FFFF align="center">ดาวน์โหลด</B></td>
	</tr>
	</table>
<TABLE align="center" width="750"   bgcolor=#FFFFFF border="0" cellspacing="1" cellpadding="1">
<TR >
<td width="650"  ><b><img src="images/attach.gif"> เอกสารแนบฉบับที่ 1</b></td>
<td width="100" align="center"><a href="?name=tkk2&file=readtkk3&id=<?=$arr['tkk3']['tkk2_id'];?>"><b><img src="images/yfile1.png" width="30" height="35"></b> </a></td>
<?php  } else {echo "";}?>
<?php 
					 if($arr['tkk3']['departrab_id']){ 	  
?>
	<td width="650" align="center" bgcolor=#99FFFF ><b>รายการ</td>
    <td width="100" align="center"  bgcolor=#99FFFF align="center">ดาวน์โหลด</B></td>
	</tr>
	</table>
<TABLE align="center" width="750"   bgcolor=#FFFFFF border="0" cellspacing="1" cellpadding="1">
<TR >
<td width="650"  ><b><img src="images/attach.gif"> เอกสารแนบฉบับที่ 1</b></td>
<td width="100" align="center"><a href="?name=departrab&file=readsang&id=<?=$arr['tkk3']['departrab_id'];?>"><b><img src="images/yfile1.png" width="30" height="35"></b> </a></td>
<?php  } else {echo "";}?>
</tr>
	<tr bgcolor=#ECFEE9>
<?php 
					 if($arr['tkk3']['full_text']){ 	  
?>
	<td width="650" align="center" bgcolor=#99FFFF ><b>รายการ</td>
    <td width="100" align="center"  bgcolor=#99FFFF align="center">ดาวน์โหลด</B></td>
	</tr>
	</table>
<TABLE align="center" width="750"   bgcolor=#FFFFFF border="0" cellspacing="1" cellpadding="1">
<TR bgcolor=#FFFFC6 >
<td width="650"  ><b><img src="images/attach.gif"> เอกสารแนบฉบับที่ 1</b></td>
<td width="100" align="center"><a href="data/tkk3/<?=$arr['tkk3']['full_text'];?>" target="_blank"><b><img src="images/yfile1.png" width="30" height="35"></b> </a></td>
<?php  } else {echo "";}?>
	</tr>
	<tr bgcolor=#ECFEE9>
<?php 
					 if($arr['tkk3']['full_texts']){ 	  
?>
<td width="650"  >
<b><img src="images/attach.gif"> เอกสารแนบฉบับที่ 2</b>
</td>
<td width="100"  align="center">
<a href="data/tkk3/<?=$arr['tkk3']['full_texts'];?>" target="_blank"><b><img src="images/yfile2.png"width="30" height="35"></b></A>
</td>
<?php  } else {
echo "";
}?>
	</tr>
	<tr bgcolor=#FFFFC6>
<?php 
					 if($arr['tkk3']['full_textu']){ 	  
?>
<td width="650" ><b><img src="images/attach.gif"> เอกสารแนบฉบับที่ 3</b></td><td width="100"   align="center">
<a href="data/tkk3/<?=$arr['tkk3']['full_textu'];?>" target="_blank"><b><img src="images/yfile3.png"width="30" height="35"></b></A></td>
<?php  } else {echo "";}?>
	</tr>
	<tr bgcolor=#ECFEE9>
<?php 
					 if($arr['tkk3']['full_texto']){ 	  
?>
<td width="650"><b><img src="images/attach.gif"> เอกสารแนบฉบับที่ 4</b></td>
<td width="100"  align="center"><a href="data/tkk3/<?=$arr['tkk3']['full_texto'];?>" target="_blank"><b><img src="images/yfile4.png"width="30" height="35"></b></A></td>
<?php  } else {
echo "";
}?>

	</tr>
	</table>
<table width="750" align="center"  border="0" cellspacing="1" cellpadding="1">
<tr>
<td valign="top"width="450" background="images/124.jpg"><b><FONT COLOR="#000000">บุคลากรที่รับหนังสือรับแล้ว</font></b><br>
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
				$name1 = $name1." ".$j.".".$name." <br>";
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


	<td width=400 valign="top"background="images/124.jpg" ><FONT COLOR="#990000"><b><u> บุคลากรที่ยังไม่รับหนังสือ<br>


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

	
			<!-- End tkk3 -->	
	</TD>
        </TR>

    </TABLE>
		  </TD>
        </TR>
      </TBODY>
    </TABLE>