<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<link href="style_web.css" rel="stylesheet" type="text/css">
<script type="text/javascript">
function test(val, group_num)
{
if(val==true)
{
	document.getElementById("group"+group_num+"").style.display="";
}
else
{
	document.getElementById("group"+group_num+"").style.display="none";
}

}
</script>
<TABLE cellSpacing=0 cellPadding=0 width=100% height=500  border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
		  <!-- user -->
				<TABLE width="75%" align=center cellSpacing=0 cellPadding=0 border=0 bgcolor=FFFFFF>				
				<TR>
					<TD>

<?php 
if($_GET['op'] == "approval_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไข Database Edit
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
	//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['approval'] = $db->select_query("SELECT * FROM ".TB_APPROVAL." WHERE id='".$_GET['id']."' ");
		$arr['approval'] = $db->fetch($res['approval']);
		$db->closedb ();
	
		if (!$_POST['CATEGORY'] OR !$_POST['LAYSEN1']  ){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		$__comm = trim((string)($_POST['COMMENT'] ?? ''));
		if (($__comm === 'ไม่อนุมัติ' || $__comm === 'แก้ไข' || $__comm === 'แก้ไช') && trim(strip_tags((string)($_POST['DETAIL'] ?? ''))) === '') {
			echo "<script language='javascript'>alert('กรุณากรอกความคิดเห็นกรณีไม่อนุมัติหรือส่งแก้ไข');history.back();</script>";
			exit();
		}

		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_APPROVAL,array(
			"category"=>"$_POST[CATEGORY]",
			"comment"=>"$_POST[COMMENT]",
			"namecom"=>"$_POST[NAMECOM]",
			"edit"=>"",
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();

} else {
		//ทำการแก้ไขข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_APPROVAL,array(
			"category"=>"$_POST[CATEGORY]",
			"comment"=>"$_POST[COMMENT]",
			"namecom"=>"$_POST[NAMECOM]",
			"edit"=>"",
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();


//ทำการเพิ่มข้อมูลลงดาต้าเบส
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$db->add_db(TB_APPROVAL_COMMENT,array(
	"approval_id"=>"$_GET[id]",
	"detail"=>"".($_POST['DETAIL'])."",
   	"comment"=>"$_POST[COMMENT]",
   	"work"=>"$_POST[WORK]",
    "laysen1"=>"$_POST[LAYSEN1]",
	"post_date"=>"".TIMESTAMP.""
));
$db->closedb ();
}		
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการผ่านหนังสือ เรียบร้อยแล้ว</B></FONT><BR><BR>";
	$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=approval&op=approval_read&category=".$arr['user']['id']."\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "approval_edit"){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if(CheckLevelUser($_SESSION['user_user'], $_GET['op'])){
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['approval'] = $db->select_query("SELECT * FROM ".TB_APPROVAL." WHERE id='".$_GET['id']."' ");
		$arr['approval'] = $db->fetch($res['approval']);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['approval']['cat']."'  ");
		$arr['user'] = $db->fetch($res['user']);
		$db->closedb ();
		?>

<TABLE width="90%" align=center cellSpacing=0 cellPadding=0 border=0>
<?php 
$_GET['id'] = intval($_GET['id']);
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['approval'] = $db->select_query("SELECT * FROM ".TB_APPROVAL." WHERE  id='$_GET[id]' ");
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
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);

	$res['comment'] = $db->select_query("SELECT * FROM ".TB_APPROVAL_COMMENT." WHERE approval_id='".$arr['approval']['id']."'  ORDER BY id ");
	$arr['comment'] = $db->fetch($res['comment']);
	$__app_req = mo_approval_requester_info($arr['approval'], $arr['user']);
	$db->closedb ();
?>
 		<TR>
			<TD>
<table width="100%" border="0" cellspacing="0" cellpadding="0">
   <tr> 
	<td align="center">
<B>บันทึกการขออนุญาตไปราชการ</FONT></B></td>
  </tr>
  <tr> 
    <td ><IMG SRC="images/crut.png">
	<br>
	<B>ส่วนราชการ  <?=WEB_TITLE;?>
	<br>
	ที่..............................................................................<?php echo thainumDigit("".ThaiTimeConvert($arr['approval']['post_date'],'1','')." " );?>
	<br>
	เรื่อง  <?=$arr['approval']['topic'];?>
<BR>
	เรียน ผู้อำนวยการ<?=WEB_TITLE;?>
<BR>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;ข้าพเจ้า <?=$__app_req['name'];?>   
ตำแหน่ง <?php  echo $__app_req['posit'];?> 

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
<?php 
if  ($__app_req['working']=='12'){
 ?>
<?php  echo $__app_req['school'];?>
<?php  } ?>
สังกัด     <?=WEB_TITLE;?> 
<?php 
if  ($arr['approval']['personal']){
 ?>
พร้อมด้วย 
<?php  } ?>
<?php 
if  ($arr['approval']['person']!=',0,'){
 ?>
พร้อมด้วย 
<?php  } ?>
<?php 
if ($__app_req['has_snap']) {
	if ($__app_req['person_names'] !== '') {
		echo $__app_req['person_names'];
	}
	if (!empty($arr['approval']['personal'])) {
		echo '&nbsp;' . $arr['approval']['personal'];
	}
} else {
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE   status='1' ORDER BY work  ");
while ($arr['user'] = $db->fetch($res['user'])){
		 $res['approval'] = $db->select_query("SELECT * FROM ".TB_APPROVAL." WHERE person like '%,".$arr['user']['id'].",%'  and id='$_GET[id]' ");
		$arr['approval'] = $db->fetch($res['approval']); 

?>
	<?php  
		if  ($arr['approval']['person']){  
	?>
<?=$arr['user']['category_name'];?>&nbsp;<?=$arr['approval']['personal'];?>
<?php  } ?>
<?php 
	}
	$db->closedb ();
}
?>		 
 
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
  <?=$arr['approval']['pahana'];?>    <?=$arr['approval']['tabain'];?><?=$arr['approval']['ao'];?>
และมีความประสงค์    <?=$arr['approval']['money'];?> ค่าใช้จ่ายในการเดินทางไปราชการจาก<?=$arr['approval']['praman'];?>
<?php 
if  ($arr['approval']['praman']==''){
 ?>
<?=$arr['approval']['ao2'];?>
<?php  } ?>
<?php 
if  ($arr['approval']['praman']){
 ?>
และ<?=$arr['approval']['ao2'];?>
<?php  } ?>
<BR>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;ทั้งนี้ ข้าพเจ้าจะถือปฏิบัติตามระเบียบกระทรวงการคลังว่าด้วยการเบิกจ่ายค่าใช้จ่ายในการเดินทางไปราชการ พ.ศ.๒๕๖๓  และ อื่น ๆ ที่เกี่ยวข้องทุกประการ
<BR>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;จึงเรียนมาเพื่อโปรดพิจารณาอนุมัติ
</B>
	</td>
  </tr>
 

<tr>
<td  bgcolor="#ffffff" colspan="3" align="left">
<?php 
					 if($arr['approval']['full_text']){ 	  
?>
<B><br><FONT COLOR="#990000">เอกสารแนบ</FONT></B>
[<a href="data/approval/<?=$arr['approval']['full_text'];?>" target="_blank"><b>ไฟล์ที่ 1</b></A>]  
		  <?php  } else {
		 echo "";
	 }?>
	 <?php 
					 if($arr['approval']['full_texts']){ 	  
?>
[<a href="data/approval/<?=$arr['approval']['full_texts'];?>" target="_blank"><b>ไฟล์ที่ 2</b></A>]  
		  <?php  } else {
		 echo "";
	 }?>
	 </td>
	 </tr>
<tr>
    <td  bgcolor="#ffffff" colspan="3" align="center">
   <IMG SRC="laysen/<?=htmlspecialchars($__app_req['laysen'], ENT_QUOTES, 'UTF-8');?>">
	<BR>
	(<?=$__app_req['name'];?>)
	<BR>
	<?=$__app_req['posit'];?>
<?php 
		if  (($__app_req['work']=='2') OR ($__app_req['work']=='3')){  
?>
<?=$__app_req['school'];?>
<?php }?>
</td>
  </tr>
<tr>
    <td>
	<TABLE cellSpacing=0 cellPadding=0 width=600 border=0 align="center" >
<?php 
if($arr['approval']['enable_comment']){
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);

	
	//Check Comment
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['comment'] = $db->select_query("SELECT * FROM ".TB_APPROVAL_COMMENT." WHERE approval_id='".$arr['approval']['id']."' ORDER BY id ");
	$count=0;
	while($arr['comment'] = $db->fetch($res['comment'])){
	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['comment']['laysen1']."'  ");
	$arr['user'] = $db->fetch($res['user']);
	$__app_signer = mo_approval_signer_info($arr['comment'], $arr['user']);
		$count  ++;
	if(!$arr['comment']['id']){
	echo "<BR><BR><BR><BR><CENTER><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\" ><BR><BR><B>ไม่มีเรื่อง</B></CENTER><BR><BR><BR><BR>";
	
?>
<?php  } ?>			
			<TR>
			<TD align="center">
			<B><?=($arr['comment']['detail']);?></B>
			<Br>
			<IMG SRC="laysen/<?=htmlspecialchars($__app_signer['laysen'], ENT_QUOTES, 'UTF-8');?>">
			<BR>
				(<?=($__app_signer['name']);?>)
			<BR>
			<?=$__app_signer['posit'];?>
<?php 
		if  ($__app_signer['work']=='3'){  
?>
<?=$__app_signer['school'];?>
<?php 
}
?>
		<BR>
			<?php echo thainumDigit("".ThaiTimeConvert($arr['comment']['post_date'],'','')." " );?>
			</TD>
			</TR>
			<TR>
				<TD height="1" ></TD>
			</TR>
			
<?php 
}
?>
			</TABLE>
<?php 
	}
	$db->closedb ();
?>
		<!-- Enable Comment -->
</td>
  </tr>
<?php  } ?>
</table>	
					</TD>
				</TR>				
			</TABLE>
<?php 
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
?>
<?php 
		if  ($arr['user']['rad']=='11'){  // ตรวจสิทธิ์ผอกลุ่ม========================================== 
?>
<script language="JavaScript">
//******************************************
function checkregis1() { 
if(document.myform1.chk1.checked == false && document.myform1.chk2.checked == false && document.myform1.chk3.checked == false && document.myform1.chk4.checked == false&& document.myform5.chk4.checked == false)   
{        
alert('คุณไม่ได้เลือกรายการเสนอ');       
return false;    
} 
//********************************************
}
</script>
<FORM NAME="myform1" METHOD=POST ACTION="?name=approval&file=readtwo&op=approval_edit&action=edit&id=<?=$_GET['id'];?>" enctype="multipart/form-data" onSubmit="return checkregis1()">
 <table align="center" width="500" border="0" cellpadding="0" cellspacing="0" background="images/1234.jpg">
    <tr> 
<td valign="top" align="left">
<center>ดำเนินการเสนอแฟ้ม</center><hr>
<table width="600" align="center" border="0"  cellspacing="0" cellpadding="0">
<TR>
<TD>
เสนอ <input type="checkbox" name="COMMENT"  id="chk5" VALUE="ผู้อำนวยการกลุ่ม" onclick="test(this.checked, '5')" /><font color="blue">ผู้อำนวยการกลุ่ม.</font>
<input type="checkbox" name="COMMENT"  id="chk1" VALUE="รองผู้อำนวยการ" onclick="test(this.checked, '1')" /><font color="blue">รอง ผอ.</font>
<input type="checkbox" name="COMMENT"  id="chk2" VALUE="ผู้อำนวยการ"  onclick="test(this.checked, '2')" /><font color="green">ผู้อำนวยการ</font>
<input type="checkbox" NAME="COMMENT" id="chk3" VALUE="รักษาการ"onclick="test(this.checked, '3')" /><font color="red">รักษาการ ผอ.</font>
<input type="checkbox" NAME="COMMENT" id="chk4" VALUE="แก้ไข"  onclick="test(this.checked, '4')" /> <font color="000000">แก้ไข</font>
</TD>
</TR>
</table>
<!--แสดงการขออนุญาตไปราชการ-->
<div id="group5" style="display:none;">
<table width="100%" align="rigth" border="0" cellspacing="0" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE odgroup='4'  and odpr!='D2' and status='1' ");
while ($arr['user'] = $db->fetch($res['user'])){
?>
<td width="50%"  valign="top">
<input type="radio" name="CATEGORY"value="<?=$arr['user']['id'];?>"><b> <?=$arr['user']['category_name'];?></b>
<?php 
$count++;

if (($count%2) == 0) { echo "<TR><TD colspan=3 height=\"1\" class=\"dotline\"></TD></TR>"; $count=0; 
} else{
	echo "</TD>";
} 
}
$db->closedb ();
?>
</td></tr>
  </table>
</div>
<!--แสดงการขออนุญาตไปราชการ-->
<div id="group1" style="display:none;">
<table width="100%" align="rigth" border="0" cellspacing="0" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE work='3'  and odpr!='D2' and status='1' ");
while ($arr['user'] = $db->fetch($res['user'])){
?>
<td width="50%"  valign="top">
<input type="radio" name="CATEGORY"value="<?=$arr['user']['id'];?>"><b> <?=$arr['user']['category_name'];?></b>
<?php 
$count++;

if (($count%2) == 0) { echo "<TR><TD colspan=3 height=\"1\" class=\"dotline\"></TD></TR>"; $count=0; 
} else{
	echo "</TD>";
} 
}
$db->closedb ();
?>
</td></tr>
  </table>
</div>
<!--แสดงการขออนุญาตไปราชการ-->
<div id="group2" style="display:none;">
<table width="100%" align="rigth" border="0" cellspacing="0" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE work='2' and status='1'");
while ($arr['user'] = $db->fetch($res['user'])){
?>
<td width="100%"  valign="top">
<input type="radio" name="CATEGORY" value="<?=$arr['user']['id'];?>"><b> <?=$arr['user']['category_name'];?></b><br>
<?php 
$count++;

if (($count%1) == 0) { echo "<TR><TD colspan=3 height=\"1\" class=\"dotline\"></TD></TR>"; $count=0; 
} else{
	echo "</TD>";
} 
}
$db->closedb ();
?>
</td></tr>
  </table>
</div>

<div id="group3" style="display:none;">
<table width="100%" align="rigth" border="0" cellspacing="0" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE odpr='D2' ");
while ($arr['user'] = $db->fetch($res['user'])){
?>
<td width="100%"  valign="top">
<input type="radio" name="CATEGORY" value="<?=$arr['user']['id'];?>"><b> <?=$arr['user']['category_name'];?></b><br>
<?php 
$count++;

if (($count%1) == 0) { echo "<TR><TD colspan=3 height=\"1\" class=\"dotline\"></TD></TR>"; $count=0; 
} else{
	echo "</TD>";
} 
}
$db->closedb ();
?>
</td></tr>
  </table>
</div>

<!--กำหนดเมนูย่อยของเมนู2-->
<div id="group4" style="display:none;">
<table width="100%" align="rigth" border="0" cellspacing="0" cellpadding="0">
<tr><td>
<input type="radio" name="CATEGORY" value="<?=$arr['approval']['cat'];?>"><b> เจ้าของเรื่อง </b>
</td></tr>
  </table>
</div>
</td></tr>
	  <tr> 
      <td colspan="4"><div align="center">
<B><font color="#FF0000"  face="MS Sans Serif">ความคิดเห็น</FONT> </B>
<BR>
<textarea cols="60" id="DETAIL"  class="ckeditor"  name="DETAIL" ></textarea>
</strong></p>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
?>
	<INPUT TYPE="hidden" NAME="WORK" VALUE="" readonly style=\"color: #FF0000">	
	<INPUT TYPE="hidden" NAME="LAYSEN1" VALUE="<?=$arr['user']['id'];?>" readonly style=\"color: #FF0000">	
	<INPUT TYPE="hidden" NAME="NAMECOM" VALUE="<?=$arr['user']['category_name'];?>" readonly style=\"color: #FF0000">
	<INPUT TYPE="submit" value=" บันทึกเอกสาร" name="submit"id=myfrom1 style="background-color:#FFFF99">
	</div></td>
    </tr>
  </table>
</FORM>
<?php  }  ?>	
<?php 
		if  ($arr['user']['odgroup']=='4'){  // ตรวจสิทธิ์ผอกลุ่ม========================================== 
?>
<script language="JavaScript">
//******************************************
function checkregis1() { 
if(document.myform1.chk1.checked == false && document.myform1.chk2.checked == false && document.myform1.chk3.checked == false && document.myform1.chk4.checked == false)   
{        
alert('คุณไม่ได้เลือกรายการเสนอ');       
return false;    
} 
//********************************************
}
</script>
<FORM NAME="myform1" METHOD=POST ACTION="?name=approval&file=readtwo&op=approval_edit&action=edit&id=<?=$_GET['id'];?>" enctype="multipart/form-data" onSubmit="return checkregis1()">
 <table align="center" width="500" border="0" cellpadding="0" cellspacing="0" background="images/1234.jpg">
    <tr> 
<td valign="top" align="left">
<center>ดำเนินการเสนอแฟ้ม</center><hr>
<table width="500" align="center" border="0"  cellspacing="0" cellpadding="0">
<TR>
<TD>
<input type="checkbox" name="COMMENT"  id="chk1" VALUE="รองผู้อำนวยการ" onclick="test(this.checked, '1')" /><font color="blue">เสนอ รอง ผอ.</font>
<input type="checkbox" name="COMMENT"  id="chk2" VALUE="ผู้อำนวยการ"  onclick="test(this.checked, '2')" /><font color="green">เสนอผู้อำนวยการ</font>
<input type="checkbox" NAME="COMMENT" id="chk3" VALUE="รักษาการ"onclick="test(this.checked, '3')" /><font color="red">เสนอรักษาการ ผอ.</font>
<input type="checkbox" NAME="COMMENT" id="chk4" VALUE="แก้ไข"  onclick="test(this.checked, '4')" /> <font color="000000">แก้ไข</font>
</TD>
</TR>
</table>
<!--แสดงการขออนุญาตไปราชการ-->
<div id="group1" style="display:none;">
<table width="100%" align="rigth" border="0" cellspacing="0" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE work='3'  and odpr!='D2' and status='1' ");
while ($arr['user'] = $db->fetch($res['user'])){
?>
<td width="50%"  valign="top">
<input type="radio" name="CATEGORY"value="<?=$arr['user']['id'];?>"><b> <?=$arr['user']['category_name'];?></b>
<?php 
$count++;

if (($count%2) == 0) { echo "<TR><TD colspan=3 height=\"1\" class=\"dotline\"></TD></TR>"; $count=0; 
} else{
	echo "</TD>";
} 
}
$db->closedb ();
?>
</td></tr>
  </table>
</div>
<!--แสดงการขออนุญาตไปราชการ-->
<div id="group2" style="display:none;">
<table width="100%" align="rigth" border="0" cellspacing="0" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE work='2' and status='1'");
while ($arr['user'] = $db->fetch($res['user'])){
?>
<td width="100%"  valign="top">
<input type="radio" name="CATEGORY" value="<?=$arr['user']['id'];?>"><b> <?=$arr['user']['category_name'];?></b><br>
<?php 
$count++;

if (($count%1) == 0) { echo "<TR><TD colspan=3 height=\"1\" class=\"dotline\"></TD></TR>"; $count=0; 
} else{
	echo "</TD>";
} 
}
$db->closedb ();
?>
</td></tr>
  </table>
</div>

<div id="group3" style="display:none;">
<table width="100%" align="rigth" border="0" cellspacing="0" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE odpr='D2' ");
while ($arr['user'] = $db->fetch($res['user'])){
?>
<td width="100%"  valign="top">
<input type="radio" name="CATEGORY" value="<?=$arr['user']['id'];?>"><b> <?=$arr['user']['category_name'];?></b><br>
<?php 
$count++;

if (($count%1) == 0) { echo "<TR><TD colspan=3 height=\"1\" class=\"dotline\"></TD></TR>"; $count=0; 
} else{
	echo "</TD>";
} 
}
$db->closedb ();
?>
</td></tr>
  </table>
</div>

<!--กำหนดเมนูย่อยของเมนู2-->
<div id="group4" style="display:none;">
<table width="100%" align="rigth" border="0" cellspacing="0" cellpadding="0">
<tr><td>
<input type="radio" name="CATEGORY" value="<?=$arr['approval']['cat'];?>"><b> เจ้าของเรื่อง </b>
</td></tr>
  </table>
</div>
</td></tr>
	  <tr> 
      <td colspan="4"><div align="center">
<B><font color="#FF0000"  face="MS Sans Serif">ความคิดเห็น</FONT> </B>
<BR>
<textarea cols="60" id="DETAIL"  class="ckeditor"  name="DETAIL" ></textarea>
</strong></p>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
?>
	<INPUT TYPE="hidden" NAME="WORK" VALUE="" readonly style=\"color: #FF0000">	
	<INPUT TYPE="hidden" NAME="LAYSEN1" VALUE="<?=$arr['user']['id'];?>" readonly style=\"color: #FF0000">	
	<INPUT TYPE="hidden" NAME="NAMECOM" VALUE="<?=$arr['user']['category_name'];?>" readonly style=\"color: #FF0000">
	<INPUT TYPE="submit" value=" บันทึกเอกสาร" name="submit"id=myfrom1 style="background-color:#FFFF99">
	</div></td>
    </tr>
  </table>
</FORM>
<?php  }  ?>	

	
<?php 
		if  (($arr['user']['work']=='3')AND($arr['user']['odpr']!='D2')){  // ตรวจสิทธิ์รองผอ.========================================= 
?>
<script language="JavaScript">
//******************************************
function checkregis2() { 
if(document.myform2.chk1.checked == false && document.myform2.chk2.checked == false && document.myform2.chk3.checked == false && document.myform2.chk4.checked == false&& document.myform2.chk5.checked == false       )   
{        
alert('คุณไม่ได้เลือกการปฏิบัติหน้าที่ ');       
return false;    
} 
if(document.myform2.rdo1.checked == false && document.myform2.rdo2.checked == false && document.myform2.rdo3.checked == false&& document.myform2.rdo4.checked == false)   
{        
alert('กรุณาเช็คลายเซ็น...... ');       
return false;    
}     
//********************************************
}
</script>
<FORM NAME="myform2" METHOD=POST ACTION="?name=approval&file=readtwo&op=approval_edit&action=edit&id=<?=$_GET['id'];?>" enctype="multipart/form-data" onSubmit="return checkregis2()">
 <table align="center" width="500" border="0" cellpadding="0" cellspacing="0" background="images/1234.jpg">
    <tr> 
<td valign="top" align="left"><strong> <font color="#0000FF"  face="Microsoft Sans Serif" dir="ltr" lang="th"> 
<font color="#FF0099"  face="MS Sans Serif"><center>รอง ผอ. ดำเนินการ</center></font><hr>
<table width="500" align="center" border="0" cellspacing="0" cellpadding="0">
<TR>
<TD>
<input type="checkbox" NAME="COMMENT"  id="chk1" VALUE="ผู้อำนวยการ"  onclick="test(this.checked, '1')" /><font color="green">เสนอ ผอ.</font>
<input type="checkbox" NAME="COMMENT" id="chk2" VALUE="รักษาการ"onclick="test(this.checked, '2')" /><font color="blue">เสนอรักษาการ ผอ.</font>
<input type="checkbox" NAME="COMMENT" id="chk3" VALUE="อนุมัติ"  onclick="test(this.checked, '3')" /><font color="red">อนุมัติ (ป)</font>
<INPUT TYPE="checkbox" NAME="COMMENT" id="chk4" VALUE="ไม่อนุมัติ"  onclick="test(this.checked, '3')" /><font color="red">ไม่อนุมัติ(ป)</font>
<input type="checkbox" NAME="COMMENT" id="chk5" VALUE="แก้ไข"  onclick="test(this.checked, '4')" /> <font color="red">แก้ไข</font>



</TD>
</TR>
</table>
<!--แสดงการขออนุญาตไปราชการ-->
<div id="group1" style="display:none;">
<table width="100%" align="rigth" border="0" cellspacing="0" cellpadding="0">
<tr><td width="100%"  valign="top">
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE work='2' and status='1'  ");
while ($arr['user'] = $db->fetch($res['user'])){
?>
<input type="radio" name="CATEGORY" value="<?=$arr['user']['id'];?>"><b> <?=$arr['user']['category_name'];?></b><BR>

<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
$arr['user'] = $db->fetch($res['user']);
?>
<INPUT TYPE="radio" NAME="WORK" VALUE="3" id='rdo1' readonly style=\"color: #FF0000">	<b>	<font color=red><B>ลายเซ็นผู้ผ่านเรื่อง</b></font>

<?php 
$count++;

if (($count%1) == 0) { echo "<TR><TD colspan=3 height=\"1\" class=\"dotline\"></TD></TR>"; $count=0; 
} else{
	echo "</TD>";
} 
}
$db->closedb ();
?>
</td></tr>
  </table>
</div>
<div id="group2" style="display:none;">

<table width="100%" align="rigth" border="0" cellspacing="0" cellpadding="0">
<tr>
<td width="100%"  valign="top">
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE odpr='D2' and status='1'  ");
while ($arr['user'] = $db->fetch($res['user'])){
?>
<input type="radio" name="CATEGORY" value="<?=$arr['user']['id'];?>"><b> <?=$arr['user']['category_name'];?></b><BR>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
$arr['user'] = $db->fetch($res['user']);
?>
<INPUT TYPE="radio" NAME="WORK" VALUE="3"  id='rdo2' readonly style=\"color: #FF0000">	<b>	ลายเซ็นผู้ผ่านเรื่อง</b>
<?php 
$count++;

if (($count%1) == 0) { echo "<TR><TD colspan=3 height=\"1\" class=\"dotline\"></TD></TR>"; $count=0; 
} else{
	echo "</TD>";
} 
}
$db->closedb ();
?>
</td></tr>
  </table>
</div>

<!--กำหนดเมนูย่อยของเมนู4-->
<div id="group3" style="display:none;">
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
$arr['user'] = $db->fetch($res['user']);
?>
<table width="100%" align="rigth" border="0" cellspacing="0" cellpadding="0">
<tr><td>
<input type="radio" name="CATEGORY" value="<?=$arr['approval']['cat'];?>"><b> เจ้าของเรื่อง </b><BR>
<INPUT TYPE="radio" NAME="WORK" VALUE="1"  id='rdo3' readonly style=\"color: #FF0000">	<b>	ลายเซ็นผู้ลงนาม</b>
</td></tr>
  </table>
</div>

<!--กำหนดเมนูย่อยของเมนู2-->
<div id="group4" style="display:none;">
<table "width="100%" align="rigth" border="0" cellspacing="0" cellpadding="0">
<tr><td>
<input type="radio" name="CATEGORY" value="<?=$arr['approval']['cat'];?>"><b> เจ้าของเรื่อง </b>
<BR>
<INPUT TYPE="radio" NAME="WORK" VALUE="3"  id='rdo4' readonly style=\"color: #FF0000">	<b>	ลายเซ็น</b>
</td></tr>
  </table>
</div>
</td></tr>
	  <tr> 
      <td colspan="4"><div align="center">
<B><font color="#FF0000" face="MS Sans Serif">ความคิดเห็น</FONT> </B>
<BR>
<textarea cols="60" id="DETAIL" class="ckeditor"  name="DETAIL" ></textarea>
</strong></p>	
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
$arr['user'] = $db->fetch($res['user']);
?>
	<INPUT TYPE="hidden" NAME="LAYSEN1" VALUE="<?=$arr['user']['id'];?>" readonly style=\"color: #FF0000">
	<INPUT TYPE="hidden" NAME="NAMECOM" VALUE="<?=$arr['user']['category_name'];?>" readonly style=\"color: #FF0000">
	<INPUT TYPE="submit" value=" บันทึกเอกสาร" name="submit"style="background-color:#FFFF99"> 
	</div></td>
    </tr>
  </table>
</FORM>
<?php  }  ?>	

<?php 
		if  (($arr['user']['work']=='2')){
  // ตรวจสิทธิ์ผอ.เขต========================================== 
?>
<script language="JavaScript">
//******************************************
function checkregis4() { 
if(document.myform4.rdo1.checked == false && document.myform4.rdo2.checked == false && document.myform4.rdo3.checked == false  )   
{        
alert('คุณไม่ได้เลือกสั่งการ');       
return false;    
}   
//********************************************
}
</script>
	<FORM NAME="myform4" METHOD=POST ACTION="?name=approval&file=readtwo&op=approval_edit&action=edit&id=<?=$_GET['id'];?>" enctype="multipart/form-data" onSubmit="return checkregis4()">
 <table align="center" width="500" border="0" cellpadding="0" cellspacing="0" background="images/1234.jpg">
    <tr> 
<td  valign="top" align="left"><strong> <font color="#0000FF"  face="Microsoft Sans Serif" dir="ltr" lang="th"> 
<font color="#FF0099"  face="MS Sans Serif"><center> ผอ. ดำเนินการ</center></font><hr>
<table width="500" align="center" border="0"  cellspacing="0" cellpadding="0">
<TR>
<TD>
<input type="radio" NAME="COMMENT" id="rdo1" VALUE="อนุมัติ"  onclick="test(this.checked, '6')" />อนุมัติ
<INPUT TYPE="radio" NAME="COMMENT" id="rdo2" VALUE="ไม่อนุมัติ"  onclick="test(this.checked, '6')" />ไม่อนุมัติ
<input type="radio" NAME="COMMENT" id="rdo3" VALUE="แก้ไข"  onclick="test(this.checked, '7')" /> แก้ไข
</TD>
</TR>
</table>

<!--แสดงการขออนุญาตไปราชการ-->


<!--กำหนดเมนูย่อยของเมนู4-->
<div id="group6" style="display:none;">
<table width="100%" align="rigth" border="0" cellspacing="0" cellpadding="0">
<tr><td>
<input type="hidden" name="CATEGORY" value="<?=$arr['approval']['cat'];?>">
</td></tr>
  </table>
</div>
</td>
</tr>
	  <tr> 
      <td colspan="4"><div align="center">
<B><font color="#FF0000"  face="MS Sans Serif">ความคิดเห็น</FONT> </B>
<BR>
<textarea cols="60" id="DETAIL"  class="ckeditor"  name="DETAIL" ></textarea>
</strong></p>
	<INPUT TYPE="hidden" NAME="WORK" VALUE="3" readonly style=\"color: #FF0000">	
	<INPUT TYPE="hidden" NAME="LAYSEN1" VALUE="<?=$arr['user']['id'];?>" readonly style=\"color: #FF0000">	
	<INPUT TYPE="hidden" NAME="NAMECOM" VALUE="<?=$arr['user']['category_name'];?>" readonly style=\"color: #FF0000">
	<INPUT TYPE="submit" value=" บันทึกเอกสาร" name="submit"style="background-color:#FFFF99"> 
	</div></td>
    </tr>
  </table>
</FORM>
<?php  }  ?>	

<?php 
		if  ($arr['user']['odpr']=='D2'){
  // ตรวจสิทธิ์ผอ.เขต========================================== 
?>
<script language="JavaScript">
//******************************************
function checkregis6() { 
if(document.myform6.rdo1.checked == false && document.myform6.rdo2.checked == false && document.myform6.rdo3.checked == false  )   
{        
alert('คุณไม่ได้เลือกสั่งการ');       
return false;    
}   
//********************************************
}
</script>
	<FORM NAME="myform6" METHOD=POST ACTION="?name=approval&file=readtwo&op=approval_edit&action=edit&id=<?=$_GET['id'];?>" enctype="multipart/form-data" onSubmit="return checkregis()">
 <table align="center" width="500" border="0" cellpadding="0" cellspacing="0" background="images/1234.jpg">
  <tr> 
<td  valign="top" align="left"><strong> <font color="#0000FF" face="Microsoft Sans Serif" dir="ltr" lang="th"> 
<font color="#FF0099"  face="MS Sans Serif"><center> ดำเนินการ</center></font><hr>
<table width="500" align="center" border="0"  cellspacing="0" cellpadding="0">
<TR>
<TD>
<input type="radio" NAME="COMMENT" id="rdo1" VALUE="อนุมัติ"  onclick="test(this.checked, '6')" />อนุมัติ
<INPUT TYPE="radio" NAME="COMMENT" id="rdo2" VALUE="ไม่อนุมัติ"  onclick="test(this.checked, '6')" />ไม่อนุมัติ
<input type="radio" NAME="COMMENT" id="rdo3" VALUE="แก้ไช"  onclick="test(this.checked, '7')" /> แก้ไข


</TD>
</TR>
</table>

<!--แสดงการขออนุญาตไปราชการ-->


<!--กำหนดเมนูย่อยของเมนู4-->
<div id="group6" style="display:none;">
<table width="100%" align="rigth" border="0" cellspacing="0" cellpadding="0">
<tr><td>
<input type="hidden" name="CATEGORY" value="<?=$arr['approval']['cat'];?>">
</td></tr>
  </table>
</div>
</td></tr>
	  <tr> 
      <td colspan="4"><div align="center">
<B><font color="#FF0000"  face="MS Sans Serif">ความคิดเห็น</FONT> </B>
<BR>
<textarea cols="60" id="DETAIL" rows="5" class="ckeditor"  name="DETAIL" ></textarea>
</strong></p>
	<INPUT TYPE="hidden" NAME="WORK" VALUE="2" readonly style=\"color: #FF0000">	
	<INPUT TYPE="hidden" NAME="LAYSEN1" VALUE="<?=$arr['user']['id'];?>" readonly style=\"color: #FF0000">	
	<INPUT TYPE="hidden" NAME="NAMECOM" VALUE="<?=$arr['user']['category_name'];?>" readonly style=\"color: #FF0000">
	<INPUT TYPE="submit" value=" บันทึกเอกสาร" name="submit">
	</div></td>
    </tr>
  </table>
</FORM>
<?php  }  ?>	


<?php 
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "approval_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevel($_SESSION['user_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['approval'] = $db->select_query("SELECT * FROM ".TB_approval." WHERE id='".$value."' ");
			$arr['approval'] = $db->fetch($res['approval']);
			$db->del(TB_approval," id='".$value."' "); 

			@unlink("approvaldata/".$arr['approval']['post_date'].".txt");
			@unlink("approvalicon/".$arr['approval']['post_date'].".jpg");
			@unlink("approval/".$arr['approval']['full_text']);
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=user&file=approval\"><B>กลับหน้า จัดการ</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
?>
<script type="text/javascript">
(function () {
	var ta = document.querySelector('textarea[name="DETAIL"]');
	if (!ta) return;
	var form = ta.closest('form') || document.querySelector('form[name^="myform"]');
	var btn = form ? form.querySelector('input[type="submit"][name="submit"], button[type="submit"]') : null;
	var note = document.getElementById('mo-app-detail-req');
	if (!note && ta.parentNode) {
		note = document.createElement('div');
		note.id = 'mo-app-detail-req';
		note.style.cssText = 'display:none;color:#dc2626;font-weight:bold;margin:4px 0;';
		note.textContent = '* (บังคับกรอกความคิดเห็นกรณีไม่อนุมัติหรือแก้ไข)';
		ta.parentNode.insertBefore(note, ta);
	}
	function getDetail() {
		if (window.CKEDITOR && CKEDITOR.instances && CKEDITOR.instances.DETAIL) {
			return String(CKEDITOR.instances.DETAIL.getData() || '').replace(/<[^>]*>/g, '').replace(/&nbsp;/gi, ' ').trim();
		}
		return String(ta.value || '').trim();
	}
	function needsDetail() {
		var opts = document.querySelectorAll('input[name="COMMENT"]:checked');
		for (var i = 0; i < opts.length; i++) {
			var v = String(opts[i].value || '').trim();
			if (v === 'ไม่อนุมัติ' || v === 'แก้ไข' || v === 'แก้ไช') return true;
		}
		return false;
	}
	function sync() {
		var req = needsDetail();
		var ok = !req || getDetail() !== '';
		if (note) note.style.display = req ? '' : 'none';
		if (btn) btn.disabled = !ok;
	}
	var allOpts = document.querySelectorAll('input[name="COMMENT"]');
	for (var i = 0; i < allOpts.length; i++) {
		allOpts[i].addEventListener('change', sync);
		allOpts[i].addEventListener('click', sync);
	}
	ta.addEventListener('input', sync);
	ta.addEventListener('change', sync);
	if (window.CKEDITOR && CKEDITOR.instances && CKEDITOR.instances.DETAIL) {
		CKEDITOR.instances.DETAIL.on('change', sync);
		CKEDITOR.instances.DETAIL.on('key', function () { setTimeout(sync, 0); });
	} else if (window.CKEDITOR) {
		CKEDITOR.on('instanceReady', function (ev) {
			if (ev && ev.editor && ev.editor.name === 'DETAIL') {
				ev.editor.on('change', sync);
				ev.editor.on('key', function () { setTimeout(sync, 0); });
				sync();
			}
		});
	}
	document.addEventListener('submit', function (e) {
		if (needsDetail() && getDetail() === '') {
			e.preventDefault();
			e.stopImmediatePropagation();
			alert('กรุณากรอกความคิดเห็นกรณีไม่อนุมัติหรือส่งแก้ไข');
			ta.focus();
		}
	}, true);
	sync();
})();
</script>
<?php
}
else if($_GET['op'] == "approval_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLevel($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$db->del(TB_approval," id='".$_GET[id]."' ");
			$res['approval'] = $db->select_query("SELECT * FROM ".TB_approval." WHERE id='".$_GET['id']."' ");
			$arr['approval'] = $db->fetch($res['approval']);
			$db->del(TB_approval," id='".$_GET['id']."' "); 

			@unlink("approvaldata/".$arr['approval']['post_date'].".txt");
			@unlink("approvalicon/".$arr['approval']['post_date'].".jpg");
			@unlink("approval/".$arr['approval']['full_text']);
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=approval\"><B>กลับหน้า จัดการขุมความรู้</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
?>
					</TD>
				</TR>
			</TABLE>
			<!-- Admin -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>