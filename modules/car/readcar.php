<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>

<link href="style_web.css" rel="stylesheet" type="text/css" />
	<TABLE cellSpacing=0 cellPadding=0 width=100% height=500 border=0 align="center">
      <TBODY>
        <TR>
          <TD  align="center" vAlign=top>
<TABLE cellSpacing=0 cellPadding=0 width=900 height="345"border=0 bgcolor=FFFFFF>
        <TR>
                  <TD  align="center" vAlign=top>
<?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
$_GET['id'] = intval($_GET['id']);

//แสดงข่าวสาร/ประชาสัมพันธ์ 
//ดึงค่า
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['years'] = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." ORDER BY id ");
$arr['years'] = $db->fetch($res['years']);		
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['car'] = $db->select_query("SELECT * FROM ".TB_CAR." WHERE id='$_GET[id]'  ");
$arr['car'] = $db->fetch($res['car']);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['car']['cat']."'  ");
$arr['user'] = $db->fetch($res['user']);

$db->closedb ();
{
?>   
<table width="850" align="center"border="0" cellspacing="0" cellpadding="0" bgcolor=ffffff>
<table width="850" border="0" cellspacing="0" cellpadding="0">
    <tr> 
   <td width="850"align="center"><B>&nbsp;แบบขออนุญาตใช้รถยนต์ราชการ&nbsp;&nbsp;&nbsp;</B></td>
   </tr>
   <tr> 
   <td width="850"align="right"><B>&nbsp;แบบ 3&nbsp;&nbsp;&nbsp;</B></td>
   </tr>
<tr>
<td>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<B>วันที่&nbsp;&nbsp;<?php echo ("".thai_date_fullmonth(strtotime($arr['car']['date']))."" );?>
</td>
  </tr>
   <tr>
   <td>
 <B>เรียน&nbsp;&nbsp;ผู้อำนวยการ<?=WEB_TITLE;?></B>
<BR>
 &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<B>ข้าพเจ้า&nbsp;&nbsp;<?=$arr['car']['name'];?>&nbsp;&nbsp;ตำแหน่ง&nbsp;&nbsp;<?=$arr['car']['position'];?> <?=$arr['car']['kom'];?>&nbsp;&nbsp;สังกัด <?=WEB_TITLE;?>&nbsp;&nbsp;
 	  <?php 
		 if($arr['car']['person']){ 	  
	?>
 พร้อมด้วย&nbsp;&nbsp;<?=$arr['car']['person'];?> 
 		  <?php  } else {echo "";}?>
 ขออนุญาตใช้รถเพื่อ&nbsp;&nbsp;<?=$arr['car']['topic'];?> &nbsp;&nbsp;ณ&nbsp;&nbsp;<?=$arr['car']['na'];?> &nbsp;&nbsp; มีคนนั่ง&nbsp;&nbsp;<?=$arr['car']['num'];?>&nbsp;&nbsp;คน&nbsp;&nbsp;ตั้งแต่วันที่&nbsp;&nbsp;<?php echo ("".thai_date_fullmonth(strtotime($arr['car']['date1']))."" );?>&nbsp;&nbsp;เวลา&nbsp;&nbsp;<?=$arr['car']['time1'];?>&nbsp;&nbsp;น.&nbsp;&nbsp;ถึงวันที่&nbsp;&nbsp;<?php echo ("".thai_date_fullmonth(strtotime($arr['car']['date2']))."" );?>&nbsp;&nbsp;เวลา&nbsp;&nbsp;<?=$arr['car']['time2'];?>&nbsp;&nbsp;น.&nbsp;&nbsp; จำนวน&nbsp;&nbsp;<?=$arr['car']['sumday'];?>&nbsp;&nbsp;วัน&nbsp;&nbsp;โดยใช้น้ำมันเชื้อเพลิงจาก  <?=($arr['car']['pay']);?></B>
  <td>
<tr>
<td align="center">
<BR>
		<?php 
	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['car']['cat']."'  ");
	$arr['user'] = $db->fetch($res['user']);
?>
<IMG SRC="laysen/<?=$arr['car']['cat'];?>.jpg"width=120>
<BR>
	(<?=$arr['user']['category_name'];?>)
	<BR>
	<?=$arr['user']['posit'];?>
<?php 
					 if($arr['user']['work']=='2'){ 	  
?>
<?=$arr['user']['school'];?>
<?php  }?>
<?php 
					 if($arr['user']['work']=='3'){ 	  
?>
<?=$arr['user']['school'];?>
<?php  }?>
	<BR>ผู้ขออนุญาต
<?php 
					 if($arr['car']['laysen3']){ 	  
?>
<?php 
	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['car']['laysen3']."'  ");
	$arr['user'] = $db->fetch($res['user']);
?>
<BR>
<IMG SRC="laysen/<?=$arr['car']['laysen3'];?>.jpg" width=120>
<BR>
	   (<?=$arr['user']['category_name'];?>)
	<BR>
	ผู้อำนวยการ<?=$arr['car']['kom'];?>
<?php  }?>
</td>
  </tr>
<tr>
<td>
<?php 
					 if($arr['car']['full_text']){ 	  
?>
<br><FONT COLOR="#990000">เอกสารแนบ</FONT></B>[<a href="data/car/<?=$arr['car']['full_text'];?>" target="_blank"><b>ไฟล์ที่ 1</b></A>]  
<BR>
		  <?php  } else {echo "";}?>
</td>
  </tr>
<tr>
<td align="center">
	<BR>
<?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['car']['cat']."'  ");
		$arr['user'] = $db->fetch($res['user']);
?>

<table cellspacing="1" cellpadding="1" align="center"width="850" border="0">
  <tr>
    <td valign="top">	
<tr> 
      <td colspan="4" valign="top" align="left">
	  <B><u>ความเห็นเจ้าหน้าที่ควบคุมยานพาหนะ</u>
	  <BR>
	  1.ควรอนุญาตให้ใช้รถยนต์ส่วนกลาง หมายเลขทะเบียน  <?=($arr['car']['tabain']);?> โดยมี  <?=($arr['car']['driver']);?> ทำหน้าที่พนักงานขับรถ 
	  <BR>
	  2.อื่นๆ <font color=red><?php  echo $arr['car']['reson'];?></font>
	  <?php 
		 if($arr['car']['reson']==''){ 	  
	?>
............................................................................
 <?php  } else {echo ""; }?>
	  </B><div align=center>
	  <BR>
	<?php 
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['car']['laysen2']."'  ");
		$arr['user'] = $db->fetch($res['user']);
?>
<table width="400" border="0" bordercolor="#000000">
  <tr> 
    <td height="5"align="center" </td>
    <td width="271" rowspan="2"align="center">
<IMG SRC="laysen/<?=($arr['car']['laysen2']);?>.jpg"align="top"width=120>
<BR>
<B>	(<?=$arr['user']['category_name'];?>)</B>
	<BR>
	<B><?=$arr['user']['posit'];?></B>
	</td>
    <td height="5"></td>
  </tr>
  <tr> 
    <td width="100" align="right" valign="top"><B>ลงชื่อ</B></td>
    <td width="100" height="25" align="left" valign="top"><B>ผู้ตรวจสอบ</B></td>
  </tr>
</table>

</td>
    <td width="500" height="39" valign="top"><TABLE cellSpacing=0 cellPadding=0 width=500 border=0 align="center" >
&nbsp;<B>ความเห็นผู้บังคับบัญชา</B>
<?php 
if($arr['car']['enable_comment']){
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);

	
	//Check Comment
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['comment'] = $db->select_query("SELECT * FROM ".TB_CAR_COMMENT." WHERE car_id='".$arr['car']['id']."' ORDER BY id ");
	$count=0;
	while($arr['comment'] = $db->fetch($res['comment'])){
	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['comment']['laysen1']."'  ");
	$arr['user'] = $db->fetch($res['user']);
	$__cmt_actor = mo_comment_actor_info('web_car_comment', $arr['comment'], $arr['user']);
		$count  ++;
?>	

<TR>
<TD><div align="center"><B></FONT></B></div>
</TD>
</TR>
<TR>
<TD align="center">
<?php 
					 if($arr['comment']['detail'] && $arr['comment']['comment1']!='อนุญาต' && $arr['comment']['comment1']!='ไม่อนุญาต' && $arr['comment']['comment1']!='ส่งคืน'){ 	  
?>
<?=($arr['comment']['detail']);?>
<BR>
<?php  } ?>
<?php 
					 if($arr['comment']['work']==''){ 	  
?>
<IMG SRC="laysen/<?=htmlspecialchars($__cmt_actor['laysen'], ENT_QUOTES, 'UTF-8');?>"width=120>
<BR>
(<?=($__cmt_actor['name']);?>)
<BR>
<?=($__cmt_actor['posit']);?>
<?php  } ?>

<?php 
					 if($arr['comment']['work']==3){ 	  
?>
<IMG SRC="laysen/<?=htmlspecialchars($__cmt_actor['laysen'], ENT_QUOTES, 'UTF-8');?>"width=130>
<BR>
<BR>
(<?=($__cmt_actor['name']);?>)
<BR>
<?=($__cmt_actor['posit']);?><?=($__cmt_actor['school']);?>
<?php  } ?>
			</div>
			</TD>
			</TR>
			<TR>
				<TD height="1" class="dotline"></TD>
			</TR>

<?php 
					 if($arr['comment']['comment1']=='ส่งคืน'){ 	  
?>
			<TR>
				<TD><div align="center"><B><?=($arr['comment']['detail']);?></FONT></B></div></TD>
				</TR>
			<TR><TD align="center"><B>
			<div align="center"><B><IMG SRC="laysen/<?=htmlspecialchars($__cmt_actor['laysen'], ENT_QUOTES, 'UTF-8');?>">
			</div></TD>
			</TR>
			<TR>
				<TD height="1" class="dotline"></TD>
			</TR>
<?php  } ?>	
<?php 
					 if($arr['comment']['comment1']=='อนุญาต' || $arr['comment']['comment1']=='ไม่อนุญาต'){ 	  
						$__is_deny = ($arr['comment']['comment1']=='ไม่อนุญาต');
?>
			<TR>
				<TD>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<B>คำสั่ง</B><?php if (!empty($arr['comment']['detail'])): ?><div align="center"><B><?=($arr['comment']['detail']);?></B></div><?php endif; ?>
				</TD>
				</TR>
			<TR>
			<TD align="left">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<B style="color:<?= $__is_deny ? '#dc2626' : '#15803d'; ?>;"><?= $__is_deny ? '❌' : '<IMG SRC="images/tick.png">'; ?> <?=($arr['comment']['comment1']);?></B>
			<BR>
			<div align="center">
			<IMG SRC="laysen/<?=htmlspecialchars($__cmt_actor['laysen'], ENT_QUOTES, 'UTF-8');?>"width=150>
		<BR>
						(<?=($__cmt_actor['name']);?>)
		<BR>
<?php 
					 if($arr['comment']['work']=='5'){ 	  
?>

<?=($__cmt_actor['posit']);?> <?=WEB_P_DIRECTOR;?><?=WEB_TITLE;?>
<?php  } ?>
<?php 
					 if($arr['comment']['work']=='1'){ 	  
?>

<?=WEB_D_DIRECTOR;?> <?=WEB_P_DIRECTOR;?><?=WEB_TITLE;?>
<?php  } ?>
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
					 if($arr['comment']['work']=='4'){ 	  
?>

<?=($__cmt_actor['posit']);?><?=WEB_TITLE;?>
<?php  } ?>
</div></TD>
				</TR>
			
			<TR>
				<TD height="1" class="dotline"></TD>
			</TR>
			<?php  } ?>
<?php }?>
			</TABLE>
<?php 
	}
	$db->closedb ();
?>
		<!-- Enable Comment -->
<?php  } ?>
</td>
  </tr>
</table>
	</td>
	 </tr>
			</TABLE>
		  </TD>
        </TR>
      </TBODY>
    </TABLE>
