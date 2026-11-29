<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<link href="style_web.css" rel="stylesheet" type="text/css" />
	<TABLE cellSpacing=0 cellPadding=0 width=1005 border=0 align="center">
      <TBODY>
        <TR>
           <TD vAlign=top>
		  <!-- user -->
				<TABLE width="880" align=center cellSpacing=0 cellPadding=0 bgcolor=FFFFFF border=0>
				<TR>
					<TD>
<?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['yearla'] = $db->select_query("SELECT * FROM ".TB_YEARLA_CAT." ORDER BY id ");
		$arr['yearla'] = $db->fetch($res['yearla']);	
$_GET['id'] = intval($_GET['id']);
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['tkknola'] = $db->select_query("SELECT * FROM ".TB_TKKNOLA." WHERE id='$_GET[id]'  ");
$arr['tkknola'] = $db->fetch($res['tkknola']);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkknola']['cat']."'  ");
		$arr['user'] = $db->fetch($res['user']);
$db->closedb ();
{	
?>
<table width="850" align="center"border="0" cellspacing="0" cellpadding="0" bgcolor=ffffff>
    <tr> 
   <td width="850"align="center">
   <BR><B>แบบขอยกเลิกวันลา</B>
   </td>
   </tr>
   <tr> 
   <td width="850"align="right">
   <BR><BR><B>ที่ &nbsp;&nbsp;<?php echo thainumDigit($arr['tkknola']['address']);?></B>
   </td>
   </tr>
   <tr>
   <td>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<B>วันที่&nbsp;<?php echo thainumDigit("".thai_date_fullmonth(strtotime($arr['tkknola']['date']))."" );?>
	<BR>
 <B>เรื่อง&nbsp;<?=$arr['tkknola']['topic'];?></B>
	<BR>
 <B>เรียน&nbsp;ผู้อำนวยการ<?=WEB_TITLE;?></B>
<BR>
 &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<B>ตามที่ข้าพเจ้า&nbsp;&nbsp;<?=$arr['tkknola']['name'];?></B> <B>ตำแหน่ง&nbsp;&nbsp;<?=$arr['tkknola']['position'];?> <?=$arr['tkknola']['kom'];?></B>  <B>สังกัด <?=WEB_TITLE;?></B> <B>ได้รับอนุญาตให้ลา&nbsp;&nbsp;<?=$arr['tkknola']['la'];?> 
<B>ตั้งแต่วันที่&nbsp;&nbsp;<?php echo thainumDigit("".thai_date_fullmonth(strtotime($arr['tkknola']['date1']))."" );?></B>    <B>ถึงวันที่&nbsp;&nbsp;<?php echo thainumDigit("".thai_date_fullmonth(strtotime($arr['tkknola']['date2']))."" );?></B> <B>รวม&nbsp;&nbsp;<?php echo thainumDigit($arr['tkknola']['numpoi']);?>&nbsp;&nbsp; วัน นั้น</B>
<BR>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<B>เนื่องจาก&nbsp;&nbsp;<?=$arr['tkknola']['reason'];?></B>  จึงขอยกเลิกวันลา&nbsp;&nbsp;<?=$arr['tkknola']['la'];?> 
<B>ตั้งแต่วันที่&nbsp;&nbsp;<?php echo thainumDigit("".thai_date_fullmonth(strtotime($arr['tkknola']['date3']))."" );?></B>    <B>ถึงวันที่&nbsp;&nbsp;<?php echo thainumDigit("".thai_date_fullmonth(strtotime($arr['tkknola']['date4']))."" );?></B> <B>จำนวน&nbsp;&nbsp;<?php echo thainumDigit($arr['tkknola']['tel']);?>&nbsp;&nbsp; วัน </B>
</td>
  </tr>
<tr>
<td align="center">
<IMG SRC="laysen/<?=($arr['tkknola']['cat']);?>.jpg">
	<BR>
<?php 
	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkknola']['cat']."'  ");
	$arr['user'] = $db->fetch($res['user']);
?>
	(<?=$arr['user']['category_name'];?>)
	<BR>
	<?=$arr['user']['posit'];?>
<?php 
					 if(($arr['user']['work']=='2')OR($arr['user']['work']=='3')OR($arr['user']['level']=='3')){ 	  
?>
<?=$arr['user']['school'];?>
<?php  }?>
</td>
  </tr>
<tr>
<td>

<?php 
					 if($arr['tkknola']['full_text']){ 	  
?>
<br><FONT COLOR="#990000">เอกสารแนบ</FONT></B>[<a href="data/tkknola/<?=$arr['tkknola']['full_text'];?>" target="_blank"><b>ไฟล์ที่ 1</b></A>]  
<BR>
		  <?php  } else {echo "";}?>
</td>
  </tr>
<tr>
    <td align="center"valign="top">
	<TABLE cellSpacing=0 cellPadding=0 width=100% border=0 align="center" >
<?php 
if($arr['tkknola']['enable_comment']){
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
	//Check Comment
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['comment'] = $db->select_query("SELECT * FROM ".TB_TKKNOLA_COMMENT." WHERE tkknola_id='".$arr['tkknola']['id']."' ORDER BY id ");
	$count=0;
	while($arr['comment'] = $db->fetch($res['comment'])){
	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['comment']['laysen1']."'  ");
	$arr['user'] = $db->fetch($res['user']);
	$__cmt_actor = mo_comment_actor_info('web_tkknola_comment', $arr['comment'], $arr['user']);
		$count  ++;	
?>	
			<TR>
			<TD align="center">
			<?php 
					 if($arr['comment']['comment3']){ 	  
			?>
				<?=($arr['comment']['comment3']);?>
				<br>
			<?php  }?>
			<?php 
					 if($arr['comment']['detail']){ 	  
			?>
				<?php echo thainumDigit($arr['comment']['detail']);?>
			<br>
<?php  }?>
			<IMG SRC="laysen/<?=htmlspecialchars($__cmt_actor['laysen'], ENT_QUOTES, 'UTF-8');?>">
			<br>
				(<?=($__cmt_actor['name']);?>)
				<BR>
<?php 
					 if($arr['comment']['work']==''){ 	  
?>

				<?=($__cmt_actor['posit']);?>
<BR>
<?php  }?>
<?php 
					 if($arr['comment']['work']=='1'){ 	  
?>

<?=WEB_D_DIRECTOR;?> <?=WEB_P_DIRECTOR;?><?=WEB_TITLE;?>
<BR>
<?php  }?>
<?php 
					 if(($arr['comment']['work']=='2')AND($__cmt_actor['working']=='2')){ 	  
?>
<?=WEB_D_DIRECTOR;?> <?=WEB_R_DIRECTOR;?><?=WEB_TITLE;?>
<BR>
<?php  }?>
<?php 
					 if(($arr['comment']['work']=='2')AND($__cmt_actor['working']=='4')){ 	  
?>
<?=($__cmt_actor['posit']);?> <?=WEB_R_DIRECTOR;?><?=WEB_TITLE;?>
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
				<font color=blue><?php echo thainumDigit("".ThaiTimeConvert($arr['tkknola']['update_date'],'','')." " );?></font>

			</TD>
			</TR>
			</TABLE>
<?php 
	}
	$db->closedb ();
?>
		<!-- Enable Comment -->
			<?php  } ?>	<?php  } ?>
</td>
  </tr>
</table>
	</td>
	 </tr>
			</TABLE>
			<!-- End tkknola -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>
