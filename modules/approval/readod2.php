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
				<TABLE width="80%" align=center cellSpacing=0 cellPadding=0 border=0 bgcolor=FFFFFF>				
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
	
		if (!$_POST['CATEGORY'] OR !$_POST['LAYSEN1'] ){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();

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
	<td>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<B>บันทึกการขออนุญาตไปราชการ</FONT></B></td>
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
ตำแหน่ง <?php  echo $__app_req['posit'];?> พร้อมด้วย
<?php 
if ($__app_req['has_snap']) {
	if ($__app_req['person_names'] !== '') {
		echo ' ' . $__app_req['person_names'] . ' ';
	}
} else {
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE   status='1' ORDER BY id  ");
while ($arr['user'] = $db->fetch($res['user'])){
		 $res['approval'] = $db->select_query("SELECT * FROM ".TB_APPROVAL." WHERE person like '%,".$arr['user']['id'].",%'  and id='$_GET[id]' ");
		$arr['approval'] = $db->fetch($res['approval']); 

?>
	<?php  
		if  ($arr['approval']['person']){  
	?>
<?=$arr['user']['category_name'];?>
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
  <?=htmlspecialchars(thainumDigit(trim((string)($arr['approval']['pahana'] ?? '') . ' ' . (string)($arr['approval']['tabain'] ?? '') . ' ' . (string)($arr['approval']['ao'] ?? ''))), ENT_QUOTES, 'UTF-8');?>
และมีความประสงค์    <?=$arr['approval']['money'];?> ค่าใช้จ่ายในการเดินทางไปราชการจาก<?=$arr['approval']['praman'];?><?=$arr['approval']['ao2'];?>
<BR>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;ทั้งนี้ ข้าพเจ้าจะถือปฏิบัติตามพระราชกฤษฎีกาค่าใช้จ่ายในการเดินทางไปราชการ พ.ศ. ๒๕๒๖ และที่แก้ไขเพิ่มเติม ระเบียบกระทรวงการคลังว่าด้วยการเบิกค่าใช้จ่ายในการเดินทางไปราชการ พ.ศ. ๒๕๕๐ และที่แก้ไขเพิ่มเติม และอื่น ๆ ที่เกี่ยวข้องทุกประการ
<BR>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;จึงเรียนมาเพื่อโปรดพิจารณาอนุญาต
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
		if  (($__app_req['level']=='5') OR ($__app_req['level']=='6')){  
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
		if  ($__app_signer['level']=='6'){  
?>
<?=$__app_signer['school'];?>
<?php 
}
?>
		<BR>
			<?php echo thainumDigit("".ThaiTimeConvert($arr['approval']['post_date'],'','')." " );?>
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
		if  (($arr['user']['cooton']=='D2')){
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
	<FORM NAME="myform4" METHOD=POST ACTION="?name=approval&file=readod2&op=approval_edit&action=edit&id=<?=$_GET['id'];?>" enctype="multipart/form-data" onSubmit="return checkregis4()">
 <table align="center" width="500" border="0" cellpadding="0" cellspacing="0" background="images/1234.jpg">
    <tr> 
<td  valign="top" align="left"><strong> <font color="#0000FF"  face="Microsoft Sans Serif" dir="ltr" lang="th"> 
<font color="#FF0099"  face="MS Sans Serif"><center> รักษาการ ผอ. ดำเนินการ</center></font><hr>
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
<textarea cols="60" id="DETAIL"  class="ckeditor"  name="DETAIL" ></textarea>
</strong></p>
	<INPUT TYPE="hidden" NAME="WORK" VALUE="2" readonly style=\"color: #FF0000">	
	<INPUT TYPE="hidden" NAME="LAYSEN1" VALUE="<?=$arr['user']['id'];?>" readonly style=\"color: #FF0000">	
	<INPUT TYPE="hidden" NAME="NAMECOM" VALUE="<?=$arr['user']['category_name'];?>" readonly style=\"color: #FF0000">
	<INPUT TYPE="submit" value=" บันทึกเอกสาร" name="submit"style="background-color:#FFFF99"> 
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