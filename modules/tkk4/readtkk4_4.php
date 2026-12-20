<?php
CheckUsersch($_SESSION['usersch_user'], $_SESSION['usersch_pwd']);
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
	<TABLE cellSpacing=0 cellPadding=0 width=500 height=420 border=0>
        <TR>
          <TD valign="top">
<?php 
$_GET['id'] = intval($_GET['id']);
//แสดงข่าวสาร/ประชาสัมพันธ์ 
//CheckUser($_SESSION['user_user']);
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$query = $db->select_query("SELECT * FROM ".TB_usersch." WHERE username='".$_SESSION['usersch_user']."' ");
		$arr['usersch'] = $db->fetch($query);

$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = $db->select_query("SELECT * FROM ".TB_TKK4." WHERE id='".$_GET['id']."' ");
$arr['tkk4'] = $db->fetch($query);

$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk4']['cat']."'  ");
$arr['user'] = $db->fetch($query);
$db->closedb ();
if(!$arr['tkk4']['id']){
	echo "<BR><BR><BR><BR><CENTER><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\" ><BR><BR><B>ไม่มีเรื่อง</B></CENTER><BR><BR><BR><BR>";
}else{
	$Filetkk4Topic = DATA_DIR."/tkk4text/".$arr['tkk4']['post_date'].".txt";
	$file_open = @fopen($Filetkk4Topic, "r");
	$content = (is_resource($file_open) && ($__sz = (int)@filesize($Filetkk4Topic)) > 0 ? @fread($file_open, $__sz) : "");
	$Detail = stripslashes(FixQuotes($content));
	if (function_exists('mo_sec_sanitize_html')) $Detail = mo_sec_sanitize_html($Detail);
	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$q['Pageview'] = "UPDATE ".TB_TKK4." SET pageview = pageview+1 WHERE id = '".$_GET['id']."' ";
	$sql['Pageview'] = mysql_query ( $q['Pageview'] ) or sql_error ( "db-query",mysql_error() );
	
	$db->closedb ();
?>
<table width="500" align=""border="0" cellspacing="0" cellpadding="0">
	<tr>
    <td width="500" background="images/1234.jpg" colspan="5"> 
	<BR>
	<IMG SRC="images/crut.png">
	<BR>
	<FONT COLOR="#000000" >เลขทะเบียน :  <?= htmlspecialchars(function_exists('mo_tkk4_format_tabain') ? mo_tkk4_format_tabain($arr['tkk4'], false) : (string)($arr['tkk4']['tabain'] ?? ''), ENT_QUOTES, 'UTF-8');?>
	<BR>
	<FONT COLOR="#000000">เรื่อง : <?=$arr['tkk4']['topic'];?> 
	<BR>
ลงวันที่ <?php echo ("".thai_date_fullmonth(strtotime($arr['tkk4']['date']))."" );?>
	<BR>
ถึง <?=$arr['tkk4']['group_ska'];?>
	<BR>
<FONT COLOR="#000000">ผู้ส่ง : <?=$arr['user']['category_name'];?>  <?=$arr['tkk4']['kom'];?>
<BR>
<FONT COLOR="#000000">ว/ด/ป ที่ส่ง: <?php echo ThaiTimeConvert($arr['tkk4']['post_date'],'','');?>
<BR>
เอกสาร : 
	<?php 
					 if($arr['tkk4']['full_text']){ 	  
?>
<FONT COLOR="#0000FF">
<a href="data/tkk4/<?=$arr['tkk4']['full_text'];?>" target="_blank"><FONT COLOR="#FF0000"><b>หนังสือนำ</b></A>,
<?php  } else {echo "ไม่มีเอกสาร";}?>
	 <?php 
					 if($arr['tkk4']['full_texts']){ 	  
?>
<a href="data/tkk4/<?=$arr['tkk4']['full_texts'];?>" target="_blank"><FONT COLOR="#0000FF" ><b>สิ่งที่ส่งมาด้วย  1</b></A>,
		  <?php  } else {
		 echo "";
	 }?>
	 <?php 
					 if($arr['tkk4']['full_textu']){ 	  
?>
<a href="data/tkk4/<?=$arr['tkk4']['full_textu'];?>" target="_blank"><FONT COLOR="#0000FF"><b>สิ่งที่ส่งมาด้วย  2</b></A>,
		  <?php  } else {
		 echo "";
	 }?>
	 <?php 
					 if($arr['tkk4']['full_texto']){ 	  
?>
<a href="data/tkk4/<?=$arr['tkk4']['full_texto'];?>" target="_blank"><FONT COLOR="#0000FF" ><b>สิ่งที่ส่งมาด้วย  3</b></A>,
		  <?php  } else {
		 echo "";
	 }?>
 <?php 
					 if($arr['tkk4']['full_texty']){ 	  
?>
<a href="data/tkk4/<?=$arr['tkk4']['full_texty'];?>" target="_blank"><FONT COLOR="#0000FF"><b>สิ่งที่ส่งมาด้วย  4</b></A>
		  <?php  } else {
		 echo "";
	 }?>
	 <BR><BR>
<?php 
	}
?>
							</TD>
						</TR>
						</TABLE>
			</td>
		 <tr>
		 </table>
			<CENTER>
		  </TD>
        </TR>
      </TBODY>
    </TABLE>