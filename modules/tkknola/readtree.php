<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<link href="style_web.css" rel="stylesheet" type="text/css">
<script type="text/javascript">
function myoffice(val, group_num)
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
<script language="JavaScript">

//******************************************
function checkregis() {
if(document.myform.chk1.checked == false && document.myform.chk2.checked == false && document.myform.chk3.checked == false&& document.myform.chk4.checked == false  )   
{        
alert('กรุณาเช็คเลือก 1 หัวข้อ ');       
return false;    
}
if(document.myform.rdo1.checked == false && document.myform.rdo2.checked == false && document.myform.rdo3.checked == false   )   
{        
alert('กรุณาเช็คเลือกลสยเซ็น ');       
return false;    
}
//********************************************
}
</script>
	<TABLE cellSpacing=0 cellPadding=0 width="100%"  height=400 border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
		  <!-- user -->
				<TABLE width="880" align=center cellSpacing=0 cellPadding=0 bgcolor=FFFFFF border=0>
				<TR>
					<TD>

<?php 
if($_GET['op'] == "tkknola_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไข Database Edit
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
	//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkknola'] = $db->select_query("SELECT * FROM ".TB_TKKNOLA." WHERE id='".$_GET['id']."' ");
		$arr['tkknola'] = $db->fetch($res['tkknola']);
		$db->closedb ();
		//require("includes/class.resizepic.php");
		//$FILE = $_FILES['FILE'];
		$FILES = $_FILES['filesw'];
		if (!$_POST['CATEGORY'] ){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
}
		if ($FILES['tmp_name'] != '' )
{
			   unlink($arr['tkknola']['full_text'] ,"tkknola/".$arr['tkknola']['full_text']);
                if ( $upload=copy( $FILES['tmp_name'], "tkknola/".TIMESTAMP."_$FILES[name]")) {
                }else{
                        print "<center><font color='red'>เกิดความผิดพลาด ไม่สามารถ UpLoad ไฟล์ $FILES[name] ได้</font></center><br>";
                }

		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKKNOLA,array(
			"category"=>"$_POST[CATEGORY]",
			"comment1"=>"$_POST[COMMENT1]",
			"namecom"=>"$_POST[NAMECOM]",
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();

} else {
		//ทำการแก้ไขข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKKNOLA,array(
			"category"=>"$_POST[CATEGORY]",
			"comment1"=>"$_POST[COMMENT1]",
			"namecom"=>"$_POST[NAMECOM]",
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();
}
$_GET['id'] = intval($_GET['id']);
//ทำการเพิ่มข้อมูลลงดาต้าเบส
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$db->add_db(TB_TKKNOLA_COMMENT,array(
	"tkknola_id"=>"$_GET[id]",
	"detail"=>"".($_POST['DETAIL'])."",
	"work"=>"$_POST[WORK]",
    "laysen1"=>"$_POST[LAYSEN1]",
	"post_date"=>"".TIMESTAMP.""
));
$db->closedb ();
// คืนวันลาไปยังใบลาเดิม (TB_TKK6) กรณีรอง ผอ. อนุญาต (ป)
if (trim((string)($_POST['COMMENT1'] ?? '')) === 'อนุญาต') {
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$__orig_id = intval($arr['tkknola']['edit'] ?? 0);
	$__orig_row = null;
	if ($__orig_id > 0) {
		$__res_orig = $db->select_query("SELECT id, numpoi, comment1 FROM ".TB_TKK6." WHERE id='".$__orig_id."' LIMIT 1");
		$__orig_row = $__res_orig ? $db->fetch($__res_orig) : null;
	}
	if (!$__orig_row && !empty($arr['tkknola']['cat'])) {
		$__cat_e = mysql_real_escape_string((string)$arr['tkknola']['cat']);
		$__la_e  = mysql_real_escape_string((string)($arr['tkknola']['la'] ?? ''));
		$__d1_e  = mysql_real_escape_string((string)($arr['tkknola']['date1'] ?? ''));
		$__d2_e  = mysql_real_escape_string((string)($arr['tkknola']['date2'] ?? ''));
		$__res_orig = $db->select_query("SELECT id, numpoi, comment1 FROM ".TB_TKK6." WHERE cat='{$__cat_e}' AND la='{$__la_e}' AND date1='{$__d1_e}' AND date2='{$__d2_e}' AND comment1='อนุญาต' ORDER BY id DESC LIMIT 1");
		$__orig_row = $__res_orig ? $db->fetch($__res_orig) : null;
	}
	if ($__orig_row && trim((string)($__orig_row['comment1'] ?? '')) === 'อนุญาต') {
		$__orig_days   = (float)($__orig_row['numpoi'] ?? 0);
		$__cancel_days = (float)($arr['tkknola']['tel'] ?? 0);
		if ($__cancel_days <= 0) {
			$__cancel_days = $__orig_days;
		}
		$__remain_days = round($__orig_days - $__cancel_days, 2);
		$__target_id   = intval($__orig_row['id']);
		if ($__remain_days <= 0) {
			$db->update_db(TB_TKK6, array(
				"numpoi"   => "0",
				"comment1" => "ยกเลิกวันลา"
			), " id='{$__target_id}' ");
		} else {
			$db->update_db(TB_TKK6, array(
				"numpoi" => (string)$__remain_days
			), " id='{$__target_id}' ");
		}
	}
	$db->closedb ();
}

		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการผ่านหนังสือ เรียบร้อยแล้ว</B></FONT><BR><BR>";
	$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=tkknola&op=tkknola_read&category=".$arr['user']['id']."\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkknola_edit"){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if(CheckLevelUser($_SESSION['user_user'], $_GET['op'])){
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkknola'] = $db->select_query("SELECT * FROM ".TB_TKKNOLA." WHERE id='".$_GET['id']."' ");
		$arr['tkknola'] = $db->fetch($res['tkknola']);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkknola']['cat']."'  ");
		$arr['user'] = $db->fetch($res['user']);
		$db->closedb ();

		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['yearla'] = $db->select_query("SELECT * FROM ".TB_YEARLA_CAT." ORDER BY id ");
		$arr['yearla'] = $db->fetch($res['yearla']);	
		?>

<FORM NAME="myform" METHOD=POST ACTION="?name=tkknola&file=readtwo&op=tkknola_edit&action=edit&id=<?=$_GET['id'];?>" enctype="multipart/form-data" onSubmit="return checkregis()">
<FORM NAME="form2" METHOD=POST ACTION="?name=tkknola&file=comment&id=<?=$_GET['id'];?>">
				<TABLE width="850" align=center cellSpacing=0 cellPadding=0 border=0 bgcolor=ffffff>
<?php 
$_GET['id'] = intval($_GET['id']);
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['tkknola'] = $db->select_query("SELECT * FROM ".TB_TKKNOLA." WHERE id='$_GET[id]' ");
$arr['tkknola'] = $db->fetch($res['tkknola']);
$db->closedb ();
if(!$arr['tkknola']['id']){
	echo "<BR><BR><BR><BR><CENTER><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\" ><BR><BR><B>ไม่มีเรื่อง</B></CENTER><BR><BR><BR><BR>";
}else{
	$FiletkknolaTopic = "tkknoladata/".$arr['tkknola']['post_date'].".txt";
	$file_open = @fopen($FiletkknolaTopic, "r");
	$content = (is_resource($file_open) && ($__sz = (int)@filesize($FiletkknolaTopic)) > 0 ? @fread($file_open, $__sz) : "");
	$Detail = stripslashes(FixQuotes($content));
	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$q['Pageview'] = "UPDATE ".TB_TKKNOLA." SET pageview = pageview+1 WHERE id = '".$_GET['id']."' ";
	$sql['Pageview'] = mysql_query ( $q['Pageview'] ) or sql_error ( "db-query",mysql_error() );

	$db->closedb ();
?>
 		<TR>
					<TD>

<table width="850" border="0" cellspacing="0" cellpadding="0">
  <tr> 
   <td width="850"align="right">
   <BR><B>ที่ &nbsp;&nbsp;<?php echo thainumDigit($arr['tkknola']['address']);?></B>
   </td>
   </tr>
   <tr>
   <td>

&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<B>วันที่&nbsp;&nbsp;<?php echo thainumDigit ("".thai_date_fullmonth(strtotime($arr['tkknola']['date']))."" );?>
	<BR>
 <B>เรื่อง&nbsp;&nbsp;<?=$arr['tkknola']['topic'];?></B>
	<BR>
 <B>เรียน&nbsp;&nbsp;ผู้อำนวยการ<?=WEB_TITLE;?></B>
<BR>
 &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<B>ตามที่ข้าพเจ้า&nbsp;&nbsp;<?=$arr['tkknola']['name'];?></B> <B>ตำแหน่ง&nbsp;&nbsp;<?=$arr['tkknola']['position'];?> <?=$arr['tkknola']['kom'];?></B>  <B>สังกัด <?=WEB_TITLE;?></B><B>ได้รับอนุญาตให้ลา&nbsp;&nbsp;<?=$arr['tkknola']['la'];?> 
<B>ตั้งแต่วันที่&nbsp;&nbsp;<?php echo thainumDigit("".thai_date_fullmonth(strtotime($arr['tkknola']['date1']))."" );?></B>    <B>ถึงวันที่&nbsp;&nbsp;<?php echo thainumDigit("".thai_date_fullmonth(strtotime($arr['tkknola']['date2']))."" );?></B> <B>รวม&nbsp;&nbsp;<?php echo thainumDigit($arr['tkknola']['numpoi']);?>&nbsp;&nbsp; วัน นั้น</B>
<BR>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<B>เนื่องจาก&nbsp;&nbsp;<?=$arr['tkknola']['reason'];?></B> จึงขอยกเลิกวันลา&nbsp;&nbsp;<?=$arr['tkknola']['la'];?> 
<B>ตั้งแต่วันที่&nbsp;&nbsp;<?php echo thainumDigit("".thai_date_fullmonth(strtotime($arr['tkknola']['date3']))."" );?></B>    <B>ถึงวันที่&nbsp;&nbsp;<?php echo thainumDigit("".thai_date_fullmonth(strtotime($arr['tkknola']['date4']))."" );?></B> <B>จำนวน&nbsp;&nbsp;<?php echo thainumDigit($arr['tkknola']['tel']);?>&nbsp;&nbsp; วัน </B>
 
<tr>
<td align="center"><BR><B>ขอแสดงความนับถือ</B>
</td>
  </tr>

<tr>
<td align="center">
<IMG SRC="laysen/<?=$arr['tkknola']['cat'];?>.jpg">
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
		if  (($arr['user']['work']=='2')OR($arr['user']['work']=='3')OR($arr['user']['level']=='3')){  
?>
<?=$arr['user']['school'];?>
<?php }?>
<BR>
	<TABLE cellSpacing=0 cellPadding=0 width=400 border=0 align="center" >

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
				<TD align="center"><B><?=($arr['comment']['detail']);?></B></TD>
			</TR>
			<TR>
			<TD align="center"><IMG SRC="laysen/<?=htmlspecialchars($__cmt_actor['laysen'], ENT_QUOTES, 'UTF-8');?>"></TD>
			</TR>
			<TR>
			<TD align="center"><?=($__cmt_actor['name']);?></TD>
			</TR>			
<?php 
}
?>
			</TABLE>
<?php 
	}
	$db->closedb ();
?>

</td>
  </tr>
<tr>
    <td align="center"> 
 <table width="600" background="images/1234.jpg"  border="0" cellspacing="0" cellpadding="0">
	<tr> 
<td align="center"><font size=3 color="#996600"><B>ดำเนินการเสนอแฟ้ม</B></font><BR></td></tr>
<tr><td valign="top" align="center">
<table width="600" align="center" border="0" bgcolor="#D9FFD9" cellspacing="0" cellpadding="0">
<TR>
<TD>
<input type="checkbox" NAME="COMMENT1" id="chk1" VALUE="9"  onclick="myoffice(this.checked, '1')" />เสนอผู้อำนวยการ
<input type="checkbox" NAME="COMMENT1" id="chk2" VALUE="10"  onclick="myoffice(this.checked, '2')" />เสนอรักษาการ		 
<input type="checkbox" NAME="COMMENT1" id="chk3" VALUE="อนุญาต"  onclick="myoffice(this.checked, '4')" />อนุญาต</font>
<input type="checkbox" NAME="COMMENT1" id="chk4" VALUE="ไม่อนุญาต"  onclick="myoffice(this.checked, '4')" />ไม่อนุญาต</font>
</TD>
</TR>
</table>
<div id="group1" style="display:none;">
<table width="600" border="0" bgcolor="" cellspacing="3" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE work='2' and status='1' ");
while ($arr['user'] = $db->fetch($res['user'])){
?>
<td align="left"width="100%"  align="rigth"valign="top">
<input type="radio" name="CATEGORY" value="<?=$arr['user']['id'];?>"> <?=$arr['user']['category_name'];?>
<?php 
$count++;

if (($count%1) == 0) { echo "<TR><TD colspan=3 height=\"1\" class=\"dotline\"></TD></TR>"; $count=0; 
} else{
	echo "</TD>";
} 
}
$db->closedb ();
?>
</td>
</tr>
<tr>
<td>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
?>
<INPUT TYPE="radio" NAME="WORK" id="rdo1" VALUE="" readonly style=\"color: #FF0000">	ลายเซ็นรอง
</td>
</tr>
  </table>
</div>
<div id="group2" style="display:none;">
<table width="600" border="0" bgcolor="" cellspacing="3" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE odpr='D2' ");
while ($arr['user'] = $db->fetch($res['user'])){
?>
<td align="left"width="100%"  align="rigth"valign="top">
<input type="radio" name="CATEGORY" value="<?=$arr['user']['id'];?>"> <?=$arr['user']['category_name'];?>
<?php 
$count++;

if (($count%1) == 0) { echo "<TR><TD colspan=3 height=\"1\" class=\"dotline\"></TD></TR>"; $count=0; 
} else{
	echo "</TD>";
} 
}
$db->closedb ();
?>
</td>
</tr>
<tr>
<td>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
?>
<INPUT TYPE="radio" NAME="WORK" id="rdo2" VALUE="2" readonly style=\"color: #FF0000">	ลายเซ็นรอง
</td>
</tr>
  </table>
</div>
<div id="group3" style="display:none;">
<table width="600" border="0" bgcolor="" cellspacing="3" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE work='2' and status='1' ");
while ($arr['user'] = $db->fetch($res['user'])){
?>
<td align="left"width="100%"  align="rigth"valign="top">
<input type="radio" name="CATEGORY" value="<?=$arr['user']['id'];?>"> <?=$arr['user']['category_name'];?>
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

<div id="group4" style="display:none;">
<table width="600" border="0" bgcolor="" cellspacing="3" cellpadding="0">
<tr>
<td align="left"width="100%"  align="rigth"valign="top">
<input type="radio" name="CATEGORY"  value="<?=$arr['tkknola']['cat'];?>"> เจ้าของเรื่อง
 <?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
?>
<INPUT TYPE="radio" NAME="WORK" id="rdo3" VALUE="2" readonly style=\"color: #FF0000">	ลายเซ็นรอง(ป)
</td>
</tr>
  </table>
</div>
<div  align="center"><B>ความเห็นผู้บังคับบัญชา</B></div>
<textarea cols="60" id="DETAIL" rows="3" class="ckeditor"  name="DETAIL" ></textarea>
 <?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
?>
	<INPUT TYPE="hidden" NAME="LAYSEN1" VALUE="<?=$arr['user']['id'];?>" readonly style=\"color: #FF0000">	
	<INPUT TYPE="hidden" NAME="NAMECOM" VALUE="<?=$arr['user']['category_name'];?>" readonly style=\"color: #FF0000">
	<INPUT TYPE="hidden" NAME="CATEGORY_NAME" VALUE="<?=$arr['user']['category_name'];?>" readonly style=\"color: #FF0000">
	<BR>
	<INPUT TYPE="submit" value=" บันทึกความเห็น " name="submit"> 
	</div></td>
    </tr>
  </table>
  </td>
  </tr>
</table>
<?php  } ?>

<BR>

</FORM>
<?php 
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkknola_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevel($_SESSION['user_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['tkknola'] = $db->select_query("SELECT * FROM ".TB_TKKNOLA." WHERE id='".$value."' ");
			$arr['tkknola'] = $db->fetch($res['tkknola']);
			$db->del(TB_TKKNOLA," id='".$value."' "); 

			@unlink("tkknoladata/".$arr['tkknola']['post_date'].".txt");
			@unlink("tkknolaicon/".$arr['tkknola']['post_date'].".jpg");
			@unlink("tkknola/".$arr['tkknola']['full_text']);
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=user&file=tkknola\"><B>กลับหน้า จัดการ</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkknola_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLevel($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$db->del(TB_TKKNOLA," id='".$_GET[id]."' ");
			$res['tkknola'] = $db->select_query("SELECT * FROM ".TB_TKKNOLA." WHERE id='".$_GET['id']."' ");
			$arr['tkknola'] = $db->fetch($res['tkknola']);
			$db->del(TB_TKKNOLA," id='".$_GET['id']."' "); 

			@unlink("tkknoladata/".$arr['tkknola']['post_date'].".txt");
			@unlink("tkknolaicon/".$arr['tkknola']['post_date'].".jpg");
			@unlink("tkknola/".$arr['tkknola']['full_text']);
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=tkknola\"><B>กลับหน้า จัดการขุมความรู้</B></A>";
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