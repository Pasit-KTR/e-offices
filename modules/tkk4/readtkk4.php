<?php 
mo_require_any_login();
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
	<TABLE cellSpacing=0 cellPadding=0 width=1005 height=450 border=0>
        <TR>
          <TD valign="top">
<?php 
$_GET['id'] = intval($_GET['id']);
//แสดงข่าวสาร/ประชาสัมพันธ์ 
//CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$query = $db->select_query("SELECT * FROM ".TB_usersch." WHERE username='".$_SESSION['usersch_user']."' ");
		$arr['usersch'] = $db->fetch($query);
//CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$query = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($query);

$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = $db->select_query("SELECT  id, idtabain, tab, ska2, tabain, topic, kom, group_ska, posted,  post_date, full_text, full_texts, full_textu, full_texto,  full_texty, UNIX_TIMESTAMP(date) AS date2 FROM ".TB_TKK4." WHERE id='".$_GET['id']."' ");
$arr['tkk4'] = $db->fetch($query);

$query = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE id='".$arr['tkk4']['kom']."'  ");
$arr['category'] = $db->fetch($query);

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
<TABLE align=center cellSpacing=0 cellPadding=0 width=800  border=0  >
        <TR align="left">
			<td width=700></td>
			<td width=100 align=center background="images/1234.jpg"><CENTER>
<?php 
 if($arr['usersch']['level']==3){ 	  
?>
	<FORM NAME="form2" METHOD=POST ACTION="?name=tkk4&file=comment&id=<?php echo $arr['tkk4']['id'];?>">
	<INPUT TYPE="hidden" NAME="catno" style="width:150px" VALUE="<?=$arr['usersch']['id'];?> "  readonly style=\"color: #FF0000" > 
	<INPUT TYPE="submit" value="ลงทะเบียนรับ"style="background-color:#FFFF99"></FORM>
 <?php  } else {echo ""; }?>
<?php 
 if($arr['user']['level']==3){ 	  
?>
<A HREF="?name=tkk4&category=<?=$arr['user']['id'];?>"><FONT COLOR="red"><B>ออกจากหน้านี้</B></FONT></A>
 <?php  } else {echo ""; }?>
	</CENTER></td>
			</TR>
			</TABLE>
<CENTER>
<table width="800" align=""border="0" cellspacing="0" cellpadding="0">
	<tr>
    <td width="700" background="images/1234.jpg" colspan="5"> 
	<IMG SRC="images/crut.png">
	<BR>
	<FONT COLOR="#000000" >เลขทะเบียน :  <?php echo thainumDigit(function_exists('mo_tkk4_format_tabain') ? mo_tkk4_format_tabain($arr['tkk4'], false) : (string)($arr['tkk4']['tabain'] ?? ''));?>
	<BR>
	<FONT COLOR="#000000">เรื่อง : <?php echo thainumDigit($arr['tkk4']['topic']);?>
	<BR>
ลง<?php echo thainumDigit(ThaiTimeConvert($arr['tkk4']['date2'],'1',''));?>
	<BR>
ถึง <?=$arr['tkk4']['group_ska'];?>
	<BR>
<FONT COLOR="#000000">ผู้ส่ง : <?=$arr['user']['category_name'];?>  <?=$arr['category']['category_name'];?>
<BR>
<FONT COLOR="#000000">ว/ด/ป ที่ส่ง: <?php echo thainumDigit(ThaiTimeConvert($arr['tkk4']['post_date'],'',''));?>
<BR>
	<?php 
					 if($arr['tkk4']['full_text']){ 	  
?>
<FONT COLOR="#0000FF">เอกสาร :
<a href="data/tkk4/<?=$arr['tkk4']['full_text'];?>" target="_blank"><FONT COLOR="#FF0000"><b>หนังสือนำ</b></A>,
		  <?php  } else {
		 echo "";
	 }?>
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
		 <tr></table>
			<CENTER>
		  </TD>
        </TR>
      </TBODY>
    </TABLE>