<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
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
		$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE username='".$_SESSION['usersch_user']."' ");
		$arr['usersch'] = $db->fetch($res['usersch']);

		?>
	<TABLE cellSpacing=0 cellPadding=0 width=1005 height=420 border=0>
        <TR>
          <TD Valign=top>
<BR>

<?php 
$_GET['id'] = intval($_GET['id']);
//CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
//แสดงข่าวสาร/ประชาสัมพันธ์
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['tkk8'] = $db->select_query("SELECT * FROM ".TB_TKK8." WHERE id='".$_GET['id']."' ");
$arr['tkk8'] = $db->fetch($res['tkk8']);
$db->closedb ();
if(!$arr['tkk8']['id']){
	echo "<BR><BR><BR><BR><CENTER><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\" ><BR><BR><B>ไม่มีเรื่อง</B></CENTER><BR><BR><BR><BR>";
}else{
$Filetkk8Topic = DATA_DIR."/tkk8text/".$arr['tkk8']['post_date'].".txt";
	$file_open = @fopen($Filetkk8Topic, "r");
	$content = (is_resource($file_open) && ($__sz = (int)@filesize($Filetkk8Topic)) > 0 ? @fread($file_open, $__sz) : "");
	$Detail = stripslashes(FixQuotes($content));
	if (function_exists('mo_sec_sanitize_html')) $Detail = mo_sec_sanitize_html($Detail);
	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$q['Pageview'] = "UPDATE ".TB_TKK8." SET pageview = pageview+1 WHERE id = '".$_GET['id']."' ";
	$sql['Pageview'] = mysql_query ( $q['Pageview'] ) or sql_error ( "db-query",mysql_error() );
	
	$db->closedb ();
?>
<TABLE align=center cellSpacing=0 cellPadding=0 width=800  border=0  >
        <TR align="left">
			<td width=700></td>
			<TD  width=150 align="right" colspan="3">
<A HREF="?name=tkk8&file=indexod&category=<?=$arr['user']['sangkad'];?>"><FONT COLOR="red"><B>ออกจากหน้านี้</B></FONT></A>
				</TD>
			</TR>
			</TABLE>
		<table align="center" width="800" border="0" cellspacing="0" cellpadding="0"background="images/1234.jpg">
		<TR>
		<td width="800"  colspan="5"><B>
		เรื่อง : <?=$arr['tkk8']['topic'];?> (<?=$arr['tkk8']['pageview'];?>)</B>
		</td>
		</tr>
		<tr>
		<td>
		<?=$Detail;?>
		</td>
		</tr>
		<tr>
		<td>
	
	<?php 
					 if($arr['tkk8']['full_text']){ 	  
?>
เอกสารแนบ : <a href="data/tkk8/<?=$arr['tkk8']['full_text'];?>" target="_blank"><b>ไฟล์ที่ 1</b></A>
		  <?php  } else {
		 echo "";
	 }?>
	 <?php 
					 if($arr['tkk8']['full_texts']){ 	  
?>
<a href="data/tkk8/<?=$arr['tkk8']['full_texts'];?>" target="_blank"><b>ไฟล์ที่ 2</b></A>
		  <?php  } else {
		 echo "";
	 }?>
	 <?php 
					 if($arr['tkk8']['full_textu']){ 	  
?>
<a href="data/tkk8/<?=$arr['tkk8']['full_textu'];?>"target="_blank"><b>ไฟล์ที่ 3</b></A>
		  <?php  } else {
		 echo "";
	 }?>
	 <?php 
					 if($arr['tkk8']['full_texto']){ 	  
?>
<a href="data/tkk8/<?=$arr['tkk8']['full_texto'];?>"target="_blank"><b>ไฟล์ที่ 4</b></A>
		  <?php  } else {
		 echo "";
	 }?></td>
				 <tr></table>

<table width="800" align="center"  border="0" cellspacing="0" cellpadding="0"background="images/127.jpg">
<tr>
<td valign="top"width="400" ><b>บุคลากรที่รับหนังสือรับแล้ว</b><br>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['comment'] = $db->select_query("SELECT * FROM ".TB_TKK8_COMMENT." WHERE tkk8_id='".$arr['tkk8']['id']."' and catno <>'' ORDER BY id ");
	$count=0;
	$i=0;
	while($arr['comment'] = $db->fetch($res['comment'])){

		$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE id='".$arr['comment']['catno']."' ");
		$arr['usersch'] = $db->fetch($res['usersch']);
		$__cmt_actor = mo_comment_actor_info('web_tkk8_comment', $arr['comment'], $arr['usersch']);
		$count  ++;
	$i++;
?>

<?=$i.".".$__cmt_actor['name'];?><br>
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
		
	//เรียกชื่อบุคลากรที่มีชื่อที่ต้องรับหนังสือ
		$sql1="select * from web_tkk8 where web_tkk8.id='".$arr['tkk8']['id']."' and category like '%,".$schoolid.",%' order by id";
		
		$dbquery1 = mysql_query($sql1);
		$num_rows1 = mysql_num_rows($dbquery1);

		$result1 = mysql_fetch_array($dbquery1);
		
		if($num_rows1!=0)
		{
			//$name2 = $name2.",".$name." ";
			//echo "พบในรายการรับ = ";
			
			//เริ่มกระบวนการตรวจสอบว่ารับหนังสือรึยัง
			$sql2="select * from web_tkk8_comment where tkk8_id='".$arr['tkk8']['id']."' and catno = '".$schoolid."'";
		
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


	
<?php 
	} else {
?>
	
<b><u> บุคลากรรับหนังสือครบแล้ว<br></u></b>


	<?php 
$db->closedb ();	
}
//=======================================================================================================================================
//			จบการแสดงโรงเรียนที่ยังไม่รับหนังสือ
//=======================================================================================================================================
?>
			
			<!-- End tkk8 -->	
		</td></tr>
  </table>		
		  </TD>
        </TR>
      </TBODY>
    </TABLE>