
<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>

	<TABLE cellSpacing=0 cellPadding=0 width=1005 height=500 border=0>
      <TBODY>
        <TR>
		<TD valign="top" align="center">		
<?php 
$_GET['id'] = intval($_GET['id']);
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_TKK2." WHERE id='$_GET[id]' ");
$arr['tkk2'] = $db->fetch($res['tkk2']);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk2']['laysen']."' ");
$arr['user'] = $db->fetch($res['user']);
$db->closedb ();

if(!$arr['tkk2']['id']){
}else{
	$Filetkk2Topic = DATA_DIR."/tkk2text/".$arr['tkk2']['post_date'].".txt";
	$file_open = @fopen($Filetkk2Topic, "r");
	$content = (is_resource($file_open) && ($__sz = (int)@filesize($Filetkk2Topic)) > 0 ? @fread($file_open, $__sz) : "");
	$Detail = stripslashes(FixQuotes($content));
	if (function_exists('mo_sec_sanitize_html')) $Detail = mo_sec_sanitize_html($Detail);
?>
<TABLE cellSpacing=0 cellPadding=0 width=800  border=0>
<tr> 
    <td colspan="3"><IMG SRC="images/crut.png">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<FONT COLOR="#000000" size=4><B>บันทึกข้อความ</B></FONT></td>
  </tr>
  <tr>
  <td >
<br>
	<B>ส่วนราชการ  </B><?=WEB_TITLE;?>
	<br>
	<B>ที่</B>..............................................................................<?php echo thainumDigit(ThaiTimeConvert($arr['tkk2']['post_date'],'1',''));?>
	<br>
	<B>เรื่อง </B> <?php echo thainumDigit($arr['tkk2']['topic']);?><hr /></td>
  </tr>
  <tr>
  <td>
<?=$Detail;?>
</td>
  </tr>
<tr>
<td width="500"  colspan="3" valign="top" align="left"><B><FONT COLOR="#000000" >เอกสารแนบ</B>
<?php 
					 if($arr['tkk2']['full_text']){ 	  
?>
[<a href="data/tkk2/<?=$arr['tkk2']['full_text'];?>" target="_blank"><b>หนังสือนำ</b></A>]  
		  <?php  } else {
		 echo "";
	 }?>
	 <?php 
					 if($arr['tkk2']['full_texts']){ 	  
?>
[<a href="data/tkk2/<?=$arr['tkk2']['full_texts'];?>" target="_blank"><b>สิ่งที่ส่งมาด้วย  1</b></A>]  
		  <?php  } else {
		 echo "";
	 }?>
	 <?php 
					 if($arr['tkk2']['full_textu']){ 	  
?>
[<a href="data/tkk2/<?=$arr['tkk2']['full_textu'];?>" target="_blank"><b>สิ่งที่ส่งมาด้วย  2</b></A>]  
		  <?php  } else {
		 echo "";
	 }?>
	 <?php 
					 if($arr['tkk2']['full_texto']){ 	  
?>
[<a href="data/tkk2/<?=$arr['tkk2']['full_texto'];?>" target="_blank"><b>สิ่งที่ส่งมาด้วย  3</b></A>]</FONT>
		  <?php  } else {
		 echo "";
	 }?>
	 <BR>

	 <div align="center">
	<IMG SRC="laysen/<?=$arr['tkk2']['laysen'];?>.jpg">
	<BR>(<?=$arr['user']['category_name'];?>)
	<BR><?php echo $arr['user']['posit'];?>
<TABLE cellSpacing=0 cellPadding=0 width=500 border=0 align="center" >
<?php 
if($arr['tkk2']['enable_comment']){
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['comment'] = $db->select_query("SELECT * FROM ".TB_TKK2_COMMENT." WHERE tkk2_id='".$arr['tkk2']['id']."' ORDER BY id ");
	$count=0;
	while($arr['comment'] = $db->fetch($res['comment'])){
	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['comment']['laysen1']."'  ");
	$arr['user'] = $db->fetch($res['user']);
	$__cmt_actor = mo_comment_actor_info('web_tkk2_comment', $arr['comment'], $arr['user']);
	if ($count==0) { echo "<TR>"; }
?>	
	<TR>
	<TD><div align="center">
	<?php if($_SESSION['admin_user']){echo " <A HREF=\"?name=tkk1&file=delete_comment&id=".$_GET['id']."&comment=".$arr['comment']['id']."\"><IMG alt=ลบ SRC=\"images/admin/trash.gif\" WIDTH=\"20\" HEIGHT=\"20\" BORDER=\"0\" ALIGN=\"absmiddle\"></A>";};?>
</TD>
			</TR>
			<TR>
			<TD align="center">
			<FONT COLOR=BLUE><?=$arr['comment']['edit'];?></FONT>
			<BR>
			<FONT COLOR=BLUE><?=$arr['comment']['detail'];?></FONT>
			<BR>
			<IMG SRC="laysen/<?=htmlspecialchars($__cmt_actor['laysen'], ENT_QUOTES, 'UTF-8');?>">
			<BR>
			(<?php echo $__cmt_actor['name'];?>)
			<BR>
<?php 
					 if(($arr['comment']['work']=='2')AND($__cmt_actor['work']=='3')){ 	  
?>
<?=WEB_D_DIRECTOR;?> <?=WEB_R_DIRECTOR;?><?=WEB_TITLE;?>
				<BR>
<?php  }?>
<?php 
					 if(($arr['comment']['work']=='2')AND($__cmt_actor['working']=='12')){ 	  
?>
<?=($__cmt_actor['posit']);?><?=($__cmt_actor['school']);?> <?=WEB_R_DIRECTOR;?><?=WEB_TITLE;?>
<BR>
<?php  }?>
<?php 
					 if($arr['comment']['work']=='3'){ 	  
?>
	
				<?=($__cmt_actor['posit']);?><?=WEB_TITLE;?>
				<BR>
<?php  }?>
			<?php echo thainumDigit("".ThaiTimeConvert($arr['tkk2']['update_date'],'','')." " );?>
	         </TD>
			</TR>
			</TABLE>
	         </TD>
			</TR>
			</TABLE>
<?php 
$count++;
if (($count%2) == 0) { echo "</TR><TR><TD colspan=2 height=\"1\" class=\"dotline\"></TD></TR>"; $count=0; }
}}
$db->closedb ();
//จบการแสดงข่าวสาร
?>
</div>
	 </td>
	 </tr>


<?php 
	}
?>
		<!-- Enable Comment -->	
			</TABLE>