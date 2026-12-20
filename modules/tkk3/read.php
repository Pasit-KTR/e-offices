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
	<TABLE cellSpacing=0 cellPadding=0 width=800 border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
		  <!-- tkk3 -->
 <BR>
				<TABLE width="100%" align=center cellSpacing=0 cellPadding=0 border=0>
<?php 
$_GET['id'] = intval($_GET['id']);
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['tkk3'] = $db->select_query("SELECT * FROM ".TB_TKK3." WHERE id='".$_GET['id']."' ");
$arr['tkk3'] = $db->fetch($res['tkk3']);
$db->closedb ();
if(!$arr['tkk3']['id']){
	echo "<BR><BR><BR><BR><CENTER><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\" ><BR><BR><B>ไม่มีเรื่อง</B></CENTER><BR><BR><BR><BR>";
}else{
	$Filetkk3Topic = "tkk3data/".$arr['tkk3']['post_date'].".txt";
	$file_open = @fopen($Filetkk3Topic, "r");
	$content = (is_resource($file_open) && ($__sz = (int)@filesize($Filetkk3Topic)) > 0 ? @fread($file_open, $__sz) : "");
	$Detail = stripslashes(FixQuotes($content));
	if (function_exists('mo_sec_sanitize_html')) $Detail = mo_sec_sanitize_html($Detail);
	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$q['Pageview'] = "UPDATE ".TB_TKK3." SET pageview = pageview+1 WHERE id = '".$_GET['id']."' ";
	$sql['Pageview'] = mysql_query ( $q['Pageview'] ) or sql_error ( "db-query",mysql_error() );
	//ชื่อหมวดหมู่ 
	$res['category'] = $db->select_query("SELECT * FROM ".TB_TKK3_CAT." WHERE id='".$arr['tkk3']['category']."' "); 
	$arr['category'] = $db->fetch($res['category']);
	$db->closedb ();
?>
				<TR>
					<TD>
					<table width="770" border="0" cellspacing="0" cellpadding="0">
	<tr>
	<td width="100%" valign="bottom" bgcolor="#FFFFFF"><B><FONT COLOR="#000000" size=2>
	เข้าชม : <?=$arr['tkk3']['pageview'];?></FONT></td>
<td width="200" valign="top"bgcolor="#FFFFCC"><B><FONT COLOR="#990000" size=2><?php 
if($_SESSION['admin_user']){
	//Admin Login Show Icon
?>
				  
				<?php 
}
 { 	  
?>
<?php  } ?>
</FONT></B></td>
  </tr>
</table>	
					</TD>
				</TR>
				 <tr>
    <td width="750" bgcolor="#ffffff" colspan="3"><B><FONT COLOR="#000066" size=2>เรื่อง : <?=$arr['tkk3']['topic'];?></B><br><B><FONT COLOR="#000000" size=2>
	<br><?=$Detail;?></FONT> <br>
	<?php 
					 if($arr['tkk3']['full_text']){ 	  
?>
<a href="tkk3/<?=$arr['tkk3']['post_date'];?><?=$arr['tkk3']['full_text'];?>"><b>ไฟล์ที่ 1</b></A>
		  <?php  } else {
		 echo "";
	 }?>
	 <?php 
					 if($arr['tkk3']['full_texts']){ 	  
?>
<a href="tkk3/<?=$arr['tkk3']['post_date'];?><?=$arr['tkk3']['full_texts'];?>"><b>ไฟล์ที่ 2</b></A>
		  <?php  } else {
		 echo "";
	 }?>
	 <?php 
					 if($arr['tkk3']['full_textu']){ 	  
?>
<a href="tkk3/<?=$arr['tkk3']['post_date'];?><?=$arr['tkk3']['full_textu'];?>"><b>ไฟล์ที่ 3</b></A>
		  <?php  } else {
		 echo "";
	 }?>
	 <?php 
					 if($arr['tkk3']['full_texto']){ 	  
?>
<a href="tkk3/<?=$arr['tkk3']['post_date'];?><?=$arr['tkk3']['full_texto'];?>"><b>ไฟล์ที่ 4</b></A>
		  <?php  } else {
		 echo "";
	 }?></td>
  </tr>

<?php 
}
?>
			</TABLE>
			<!-- End tkk3 -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>