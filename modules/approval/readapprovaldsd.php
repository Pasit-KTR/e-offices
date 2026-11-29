<?php
mo_require_any_login();
?>
<link href="style_web.css" rel="stylesheet" type="text/css">
<SCRIPT LANGUAGE="JavaScript">
function printPage() {
if (window.print)
window.print()
else
alert("Sorry, your browser doesn't support this feature.");
}
</SCRIPT>
<script language="JavaScript1.2">
<!--
window.moveTo(0,0);
if (document.all) {
top.window.resizeTo(screen.availWidth,screen.availHeight);
}
else if (document.layers||document.getElementById) {
if (top.window.outerHeight<screen.availHeight||top.window.outerWidth<screen.availWidth){
top.window.outerHeight = screen.availHeight;
top.window.outerWidth = screen.availWidth;
}
}
//-->
</script>
	<TABLE cellSpacing=0 cellPadding=0 width=1005 border=0 align="center">
      <TBODY>
        <TR>
          <TD vAlign=top align=center>
<?php 
$_GET['id'] = intval($_GET['id']);

//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['approval'] = $db->select_query("SELECT * FROM ".TB_APPROVAL." WHERE id='$_GET[id]' ");
$arr['approval'] = $db->fetch($res['approval']);

$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['approval']['cat']."'  ");
$arr['user'] = $db->fetch($res['user']);

$res['working'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE id='".$arr['approval']['working']."'  ");
$arr['working'] = $db->fetch($res['working']);

$db->closedb ();

if(!$arr['approval']['id']){
	echo "<BR><BR><BR><BR><CENTER><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\" ><BR><BR><B>ไม่มีเรื่อง</B></CENTER><BR><BR><BR><BR>";
}else{
	
	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$q['Pageview'] = "UPDATE ".TB_APPROVAL." SET pageview = pageview+1 WHERE id = '".$_GET['id']."' ";
	$sql['Pageview'] = mysql_query ( $q['Pageview'] ) or sql_error ( "db-query",mysql_error() );
	$__app_req = mo_approval_requester_info($arr['approval'], $arr['user']);
	
	$db->closedb ();
?>
	<TR>
	<TD>
<table width="840" align=center border="0" cellspacing="0" cellpadding="0"bgcolor=FFFFFF>
	<tr>
	<td width="100%"align=right>
	<input type="button" name="Button" value="  พิมพ์เอกสาร " onclick="javascript:this.style.display='none';printPage();"></td>
  <tr> 
    <td >
	<IMG SRC="images/crut.png">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<strong><font size=5>บันทึกข้อความ</font></strong>
</td>
</tr>
<tr>
<td>
	<B>ส่วนราชการ   <?=WEB_TITLE;?>
<br><BR>
	ที่..............................................................................<?php echo thainumDigit("".ThaiTimeConvert($arr['approval']['post_date'],'1','')." " );?>  
	<br><BR>
	เรื่อง  <?=$arr['approval']['topic'];?>
<BR><BR>
	เรียน ผู้อำนวยการ<?=WEB_TITLE;?>
<BR><BR>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;ข้าพเจ้า <?=$__app_req['name'];?>    
ตำแหน่ง <?php  echo $__app_req['posit'];?>
<?php 
if  ($__app_req['working']==12){
 ?>
<?php  echo $__app_req['school'];?>
<?php  } ?>
<?php 
if  ($__app_req['work']=='2'){
 ?>
<?php  echo $__app_req['school'];?>
<?php  } ?>
<?php 
if  ($__app_req['work']=='3'){
 ?>
<?php  echo $__app_req['school'];?>
<?php  } ?>

&nbsp;สังกัด<?=WEB_TITLE;?> 
<?php 
if  ($arr['approval']['person']!=',0,'){
 ?>
พร้อมด้วย 
<?php  } ?>
<?php 
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
if ($__app_req['has_snap']) { if ($__app_req['person_names'] !== '') { echo ' ' . $__app_req['person_names'] . ' '; } } else { $res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE   status='1' ORDER BY id  ");
while ($arr['user'] = $db->fetch($res['user'])){
		 $res['approval'] = $db->select_query("SELECT * FROM ".TB_APPROVAL." WHERE person like '%,".$arr['user']['id'].",%'  and id='$_GET[id]' ");
		$arr['approval'] = $db->fetch($res['approval']); 

?>
<?php 
					 if($arr['approval']['person']){ 	  
?>
  <?=$arr['user']['category_name'];?>
		 <?php  } ?>
 <?php 
	}
	$db->closedb ();
} ?>		 
 <?php 
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		 $res['approval'] = $db->select_query("SELECT * FROM ".TB_APPROVAL." WHERE id='$_GET[id]' ");
		$arr['approval'] = $db->fetch($res['approval']); 
?>
 ขออนุญาตไปราชการเพื่อ <?=$arr['approval']['rachakan'];?>    ณ     <?=$arr['approval']['na'];?>
  ตั้งแต่วันที่ <?php echo thainumDigit("".thai_date_fullmonth(strtotime($arr['approval']['date']))."" );?>  ถึงวันที่ <?php echo thainumDigit("".thai_date_fullmonth(strtotime($arr['approval']['date1']))."" );?>
  <?php 
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		 $res['approval'] = $db->select_query("SELECT * FROM ".TB_APPROVAL." WHERE id='$_GET[id]' ");
		$arr['approval'] = $db->fetch($res['approval']); 
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['approval']['cat']."'  ");
		$arr['user'] = $db->fetch($res['user']);
?>
มีกำหนด  <?php echo thainumDigit("".$arr['approval']['day3']."");?>  วัน
ในการเดินทางไปราชการครั้งนี้  ข้าพเจ้าขออนุญาตเดินทางไปราชการโดยยานพาหนะ
  <?=$arr['approval']['pahana'];?>    <?php echo thainumDigit("".$arr['approval']['tabain']."");?><?=$arr['approval']['ao'];?> 
และมีความประสงค์    <?=$arr['approval']['money'];?> ค่าใช้จ่ายในการเดินทางไปราชการ<?=$arr['approval']['praman'];?>
<?php 
if  ($arr['approval']['praman']==''){
 ?>
<?=$arr['approval']['ao2'];?>
<?php  } ?>
<?php 
if  ($arr['approval']['praman']){
 ?>
 <?=$arr['approval']['ao2'];?>
<?php  } ?>
<BR><BR>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;ทั้งนี้ ข้าพเจ้าจะถือปฏิบัติตามระเบียบกระทรวงการคลังว่าด้วยการเบิกจ่ายค่าใช้จ่ายในการเดินทางไปราชการ <BR>พ.ศ.๒๕๖๓  และ อื่น ๆ ที่เกี่ยวข้องทุกประการ
<BR>
<BR>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;จึงเรียนมาเพื่อโปรดพิจารณาอนุมัติ
</B>
</FONT>
	</td>
  </tr>

<tr>
  <td  colspan="3" >
<?php 
					 if($arr['approval']['full_text']){ 	  
?>
<a href="data/approval/<?=$arr['approval']['full_text'];?>" target="_blank"><b>ไฟล์ที่ 1</b></A>
		  <?php  } else {
		 echo "";
	 }?>
	 <?php 
					 if($arr['approval']['full_texts']){ 	  
?>
<a href="data/approval/<?=$arr['approval']['full_texts'];?>" target="_blank"><b>ไฟล์ที่ 2</b></A>
		  <?php  } else {
		 echo "";
	 }?>
</td>
  </tr>
  <tr>
<td align="center">
<IMG SRC="laysen/<?=htmlspecialchars($__app_req['laysen'], ENT_QUOTES, 'UTF-8');?>">
	<BR>
<?php 
	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['approval']['cat']."'  ");
	$arr['user'] = $db->fetch($res['user']);
?>
	(<?=$__app_req['name'];?>)
	<BR>
	<?=$__app_req['posit'];?>
	<br>
	<?php  echo $__app_req['school'];?>
<?php 
}
?>
</td>
  </tr>
<?php 
if($arr['approval']['enable_comment']){

	//Check Comment
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['comment'] = $db->select_query("SELECT * FROM ".TB_APPROVAL_COMMENT." WHERE approval_id='".$arr['approval']['id']."' ORDER BY id ");
	$count=0;
	while($arr['comment'] = $db->fetch($res['comment'])){
	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['comment']['laysen1']."'  ");
	$arr['user'] = $db->fetch($res['user']);
		$count  ++;
?>
			<TR>
            <TD align="center"bgcolor=FFFFFF>
 <?php 
	 if($arr['comment']['comment']=='อนุมัติ'){ 	  
?>
<?=$arr['comment']['comment'];?>  
<BR>
<?php  } else {echo "";}?>
 <?php 
	 if($arr['comment']['comment']=='ไม่อนุมัติ'){ 	  
?>
<?=$arr['approval']['comment'];?>  
<BR>
<?php  } else {echo "";}?>
 <?php 
	 if($arr['comment']['detail']){ 	  
?>
<?=($arr['comment']['detail']);?>
<br>
<?php  } else {echo "";}?>
<?php $__app_signer = mo_approval_signer_info($arr['comment'], $arr['user']); ?><IMG SRC="laysen/<?=htmlspecialchars($__app_signer['laysen'], ENT_QUOTES, 'UTF-8');?>">
<br>
(<?=($__app_signer['name']);?>)
<br>
<?php 
		if  ($arr['comment']['work']==''){  
?>
<?=($__app_signer['posit']);?>
<BR>
<?php }?>
<?php 
		if  ($arr['comment']['work']=='1'){  
?>
<?=WEB_D_DIRECTOR;?> <?=WEB_P_DIRECTOR;?><?=WEB_TITLE;?>
<br>
<?php }?>
<?php 
					 if(($arr['comment']['work']=='2')AND($__app_signer['working']=='2')){ 	  
?>
<?=WEB_D_DIRECTOR;?> <?=WEB_R_DIRECTOR;?><?=WEB_TITLE;?>
<BR>
<?php  }?>

<?php 
					 if(($arr['comment']['work']=='2')AND($__app_signer['working']=='4')){ 	  
?>
<?=($__app_signer['posit']);?> <?=WEB_R_DIRECTOR;?><?=WEB_TITLE;?>
<BR>
<?php  }?>
<?php 
					 if(($arr['comment']['work']=='2')AND($__app_signer['working']=='12')){ 	  
?>
<?=($__app_signer['posit']);?><?=($__app_signer['school']);?> <?=WEB_R_DIRECTOR;?><?=WEB_TITLE;?>
<BR>
<?php  }?>
<?php 
		if  ($arr['comment']['work']=='3'){  
?>
<?=($__app_signer['posit']);?><?=WEB_TITLE;?>
<br>
<?php }?>

<?php echo thainumDigit("".ThaiTimeConvert($arr['comment']['post_date'],'1','')." " );?>
</div>
<?php 
	}
	$db->closedb ();
?>	
<?php  } ?>
			<!-- End Enable Comment -->
	
		  </TD>
        </TR>
      </TBODY>
    </TABLE>
