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
	<TABLE cellSpacing=0 cellPadding=0 width=100% height=450 border=0>
        <TR>
          <TD valign="top">
<?php 
$_GET['id'] = intval($_GET['id']);
//แสดงข่าวสาร/ประชาสัมพันธ์ 
//CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE username='".$_SESSION['usersch_user']."' ");
		$arr['usersch'] = $db->fetch($res['usersch']);
//CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//แสดงข่าวสาร/ประชาสัมพันธ์
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['tkk8'] = $db->select_query("SELECT * FROM ".TB_TKK8." WHERE id='".$_GET['id']."' ");
$arr['tkk8'] = $db->fetch($res['tkk8']);
$db->closedb ();
{
	$Filetkk8Topic = DATA_DIR."/tkk8text/".$arr['tkk8']['post_date'].".txt";
	$file_open = @fopen($Filetkk8Topic, "r");
	$content = (is_resource($file_open) && ($__sz = (int)@filesize($Filetkk8Topic)) > 0 ? @fread($file_open, $__sz) : "");
	$Detail = stripslashes(FixQuotes($content));
	if (function_exists('mo_sec_sanitize_html')) $Detail = mo_sec_sanitize_html($Detail);
?>
<TABLE align=center cellSpacing=0 cellPadding=0 width=80%  border=0  >
        <TR align="left">
			<td width=90%></td>
			<td width=10% align=center background="images/1234.jpg"><CENTER>
<?php 
 if($arr['usersch']['level']==3){ 	  
?>
	<FORM NAME="form2" METHOD=POST ACTION="?name=tkk8&file=comment&id=<?php echo $arr['tkk8']['id'];?>">
	<INPUT TYPE="hidden" NAME="CATNO" style="width:150px" VALUE="<?=$arr['usersch']['id'];?> "  readonly style=\"color: #FF0000" > 
	<button type="submit" name="submit" value="submit" class="btn btn-success btn-sm" title="จัดเก็บ">💾 จัดเก็บ</button>
 <?php  } else {echo ""; }?>
<?php 
 if($arr['user']['level']==3){ 	  
?>
<A HREF="?name=tkk8&category=<?=$arr['user']['id'];?>"><FONT COLOR="red"><B>ออกจากหน้านี้</B></FONT></A>
 <?php  } else {echo ""; }?>
	</CENTER></td>
			</TR>
			</TABLE>
<CENTER>
<table width="80%" align=""border="0" cellspacing="0" cellpadding="0">
	<tr>
    <td width="90%" background="images/1234.jpg" colspan="5"> 
	<IMG SRC="images/crut.png">
	</td>
	</tr>
	<tr>
	<td>
เรื่อง : <?php echo thainumDigit($arr['tkk8']['topic']);?>
</td>
	</tr>
	<tr>
	<td>
ผู้ส่ง : <?=$arr['tkk8']['posted'];?>  <?=$arr['tkk8']['kom'];?>
</td>
	</tr>
	<tr>
	<td>
ว/ด/ป ที่ส่ง: <?php echo thainumDigit(ThaiTimeConvert($arr['tkk8']['post_date'],'1',''));?>
<BR>
<U><B>รายละเอียด </B></U> 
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
<FONT COLOR="#0000FF"><B>เอกสารแนบ</B> :
<a href="data/tkk8/<?=$arr['tkk8']['full_text'];?>" target="_blank"><FONT COLOR="#FF0000"><b>หนังสือนำ</b></A>,
		  <?php  } else {
		 echo "";
	 }?>
	 <?php 
					 if($arr['tkk8']['full_texts']){ 	  
?>
<a href="data/tkk8/<?=$arr['tkk8']['full_texts'];?>" target="_blank"><FONT COLOR="#0000FF" ><b>แนบฉบับ 1</b></A>,
		  <?php  } else {
		 echo "";
	 }?>
	 <?php 
					 if($arr['tkk8']['full_textu']){ 	  
?>
<a href="data/tkk8/<?=$arr['tkk8']['full_textu'];?>" target="_blank"><FONT COLOR="#0000FF"><b>แนบฉบับ 2</b></A>,
		  <?php  } else {
		 echo "";
	 }?>
	 <?php 
					 if($arr['tkk8']['full_texto']){ 	  
?>
<a href="data/tkk8/<?=$arr['tkk8']['full_texto'];?>" target="_blank"><FONT COLOR="#0000FF" ><b>แนบฉบับ 3</b></A>,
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