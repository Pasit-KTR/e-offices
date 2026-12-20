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
	<TABLE cellSpacing=0 cellPadding=0 width=400 border=0>
        <TR>
       </TD>
          <TD >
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
	
	$db->closedb ();
?>
					<table width="400" border="0" cellspacing="0" cellpadding="0">
	<tr>
<td width="200" valign="top"bgcolor="#FFFFCC"><B><FONT COLOR="#990000" size=2>
<?php 

if($_SESSION['user_user']){
	//Admin Login Show Icon
?>
				  <a href="javascript:Confirm('?name=tkk3&file=addbook&op=tkk3_del&id=<?php  echo $arr['tkk3']['id'];?>&prefix=<?php  echo $arr['tkk3']['post_date'];?>','คุณมั่นใจในการลบหัวข้อนี้ ?');"><img src="images/admin/trash.gif"  border="0" alt="ลบ" >ลบ</a>
<?php 
}
?>
</FONT></B></td>
				  <tr>
    <td width="400" bgcolor="#00ffcc" colspan="5"><B><FONT COLOR="#000066" size=2>เรื่อง : <?=$arr['tkk3']['topic'];?> (<?=$arr['tkk3']['pageview'];?>)</B><BR><BR>
	<?php 
					 if($arr['tkk3']['full_text']){ 	  
?>
<a href="tkk3/<?=$arr['tkk3']['full_text'];?>" target="_blank"><b>ไฟล์ที่ 1</b></A>
		  <?php  } else {
		 echo "";
	 }?>
	 <?php 
					 if($arr['tkk3']['full_texts']){ 	  
?>
<a href="tkk3/<?=$arr['tkk3']['full_texts'];?>" target="_blank"><b>ไฟล์ที่ 2</b></A>
		  <?php  } else {
		 echo "";
	 }?>
	 <?php 
					 if($arr['tkk3']['full_textu']){ 	  
?>
<a href="tkk3/<?=$arr['tkk3']['full_textu'];?>"target="_blank"><b>ไฟล์ที่ 3</b></A>
		  <?php  } else {
		 echo "";
	 }?>
	 <?php 
					 if($arr['tkk3']['full_texto']){ 	  
?>
<a href="tkk3/<?=$arr['tkk3']['full_texto'];?>"target="_blank"><b>ไฟล์ที่ 4</b></A>
		  <?php  } else {
		 echo "";
	 }?></td>
				 <tr>
	 <td valign="top" align="center" bgcolor="#00ff99" ><FONT COLOR="#990000" size=2>ผู้ที่รับหนังสือแล้ว</font><br><br>
	 <TABLE cellSpacing=0 cellPadding=0 width=200 valign="top"border=0 align="center" >
<?php 	
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['comment'] = $db->select_query("SELECT * FROM ".TB_TKK3_COMMENT." WHERE tkk3_id='".$arr['tkk3']['id']."' ORDER BY id ");
	$count=0;
	while($arr['comment'] = $db->fetch($res['comment'])){
		$count  ++;
		
?>	
<tr>
<td>
<FONT COLOR="#000066" size=2><center><?=$arr['comment']['name'];?></center></font>
</td>
  </tr>
 
<?php 
}
?>
	<?php 
}$db->closedb ();
?>	<!-- Enable Comment -->
 </table>
 </td>
  </tr>
<?php 
//CheckUser($_SESSION['admin_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['admin'] = $db->select_query("SELECT * FROM ".TB_ADMIN." WHERE username='".$_SESSION['admin_user']."' ");
		$arr['admin'] = $db->fetch($res['admin']);

//CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		?>
			<TABLE bgcolor="#00ffcc" cellSpacing=0 cellPadding=0 width=400 border=0 align="center">
			  <TBODY>				
				  <TD>
						<FORM NAME="form2" METHOD=POST ACTION="?name=tkk3&file=comment&id=<?=$_GET['id'];?>">
						<TABLE cellSpacing=0 cellPadding=0 width=400 border=0 align="center">						
						<TR>
							<TD align="center"><INPUT TYPE="hidden" NAME="NAME" style="width:150px" VALUE="<?=$arr['admin']['name'];?> <?=$arr['user']['name'];?> "  readonly style=\"color: #FF0000" ><br><INPUT TYPE="submit" value=" บันทึกลงทะเบียนรับ ">
							</TD>
						</TR>
						</TABLE>
						</FORM>

			</TABLE>
			<!-- End tkk3 -->	
			
		  </TD>
        </TR>
      </TBODY>
    </TABLE>