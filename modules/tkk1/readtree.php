
<link href="style_web.css" rel="stylesheet" type="text/css" />
<script type="text/javascript">
function myoffice(val, group_num)
{
var g = document.getElementById("group"+group_num+"");
if(val==true)
{
	if (g) g.style.display="";
	var cats = g ? g.querySelectorAll('input[name="CATEGORY"]') : [];
	if (cats.length === 1) cats[0].checked = true;
	var rdo = document.getElementById("rdo"+group_num);
	if (rdo) rdo.checked = true;
}
else
{
	if (g) {
		g.style.display="none";
		var cats = g.querySelectorAll('input[name="CATEGORY"]');
		for (var i = 0; i < cats.length; i++) cats[i].checked = false;
	}
}
var errBox = document.getElementById("mo-readtree-err");
if (errBox) { errBox.style.display = "none"; errBox.textContent = ""; }
}
</script>
<script language="JavaScript">

//******************************************
function checkregis() {
var errBox = document.getElementById("mo-readtree-err");
function showErr(msg) {
	if (errBox) {
		errBox.textContent = "⚠️ " + msg;
		errBox.style.display = "block";
		errBox.scrollIntoView({ behavior: "smooth", block: "center" });
	}
	try { alert(msg); } catch (e) {}
	return false;
}
if(!document.myform.querySelector('input[name="COMMENT1"]:checked') && !document.myform.querySelector('input[name="COMMENT_B"]:checked'))   
{        
return showErr('กรุณาเลือกการดำเนินการอย่างน้อย 1 รายการ');
}
var hasCat = false;
var cats = document.myform.querySelectorAll('input[name="CATEGORY"]');
for (var i = 0; i < cats.length; i++) {
	if (cats[i].checked) { hasCat = true; break; }
}
if (!hasCat) {
	return showErr('กรุณาเลือกรายชื่อผู้รับ (เช่น ผู้อำนวยการ หรือ เจ้าของเรื่อง)');
}
if(document.myform.rdo1.checked == false && document.myform.rdo2.checked == false && document.myform.rdo3.checked == false && document.myform.rdo4.checked == false)   
{        
return showErr('กรุณาเช็คเลือก "ลายเซ็นรอง" ก่อนบันทึกเอกสาร');
}    
if (errBox) { errBox.style.display = "none"; }
return true;
//********************************************
}
</script>
	<TABLE cellSpacing=0 cellPadding=0 width=100% height=500 border=0>
      <TBODY>
        <TR>
          <TD  vAlign=top align=center>
		  <BR>
				<TABLE width="950" align=center  bgcolor=FFFFFF cellSpacing=0 cellPadding=0 border=0 >
				<TR>
					<TD align=center>
<?php 
if($_GET['op'] == "tkk1_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไข Database Edit
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
	//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk1'] = $db->select_query("SELECT * FROM ".TB_TKK1." WHERE id='".$_GET['id']."' ");
		$arr['tkk1'] = $db->fetch($res['tkk1']);
		$db->closedb ();

		if (!$_POST['CATEGORY'] OR !$_POST['WORK']  OR !$_POST['NAMECOM']){
			echo "<script language='javascript'>" ;
			echo "alert('ท่านไม่ได้คลิกเลือกรายชื่อ หรือ ท่านไม่ได้ให้ความเห็น')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();

		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK1,array(
			"category"=>"$_POST[CATEGORY]",
			"comment1"=>"$_POST[COMMENT1]",
			"comment_b"=>"$_POST[COMMENT_B]",
			"namecom"=>"$_POST[NAMECOM]",
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();

} else {
		//ทำการแก้ไขข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK1,array(
			"category"=>"$_POST[CATEGORY]",
			"comment1"=>"$_POST[COMMENT1]",
			"comment_b"=>"$_POST[COMMENT_B]",
			"namecom"=>"$_POST[NAMECOM]",
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();
}
$_GET['id'] = intval($_GET['id']);
//ทำการเพิ่มข้อมูลลงดาต้าเบส
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$db->add_db(TB_TKK1_COMMENT,array(
	"tkk1_id"=>"$_GET[id]",
	"detail"=>"".($_POST['DETAIL'])."",
	"comment"=>"".($_POST['COMMENT'])."",
	"work"=>"$_POST[WORK]",
    "laysen1"=>"$_POST[LAYSEN1]",
	"post_date"=>"".TIMESTAMP.""
));
$db->closedb ();
		
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการผ่านหนังสือ เรียบร้อยแล้ว</B></FONT><BR><BR>";
		if (basename($_SERVER['PHP_SELF'] ?? '') === 'popup2.php') {
			$ProcessOutput .= "<script>setTimeout(function(){try{if(window.opener&&!window.opener.closed){window.opener.location.reload();}}catch(e){}window.close();},600);</script>";
		} else {
			$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=tkk1&op=tkk1_read&category=".$arr['user']['id']."\">";
		}
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk1_edit"){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if(CheckLevelUser($_SESSION['user_user'], $_GET['op'])){
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk1'] = $db->select_query("SELECT * FROM ".TB_TKK1." WHERE id='".$_GET['id']."' ");
		$arr['tkk1'] = $db->fetch($res['tkk1']);
		$db->closedb ();
		//อ่านค่าจากไฟล์ Text เพื่อแก้ไข
		$Filetkk1Topic = DATA_DIR."/tkk1text/".$arr['tkk1']['post_date'].".txt";
		$file_open = @fopen($Filetkk1Topic, "r");
		$TextContent = (is_resource($file_open) && ($__sz = (int)@filesize($Filetkk1Topic)) > 0 ? @fread($file_open, $__sz) : "");
		if (is_resource($file_open)) @fclose($file_open);
		$TextContent = stripslashes($TextContent);
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		?>

<FORM NAME="myform" METHOD=POST ACTION="?name=tkk1&file=readtree&op=tkk1_edit&action=edit&id=<?=$_GET['id'];?>" enctype="multipart/form-data" onSubmit="return checkregis()">
<?php 
$_GET['id'] = intval($_GET['id']);
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['tkk1'] = $db->select_query("SELECT * FROM ".TB_TKK1." WHERE id='$_GET[id]' ");
$arr['tkk1'] = $db->fetch($res['tkk1']);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk1']['cat']."'  ");
$arr['user'] = $db->fetch($res['user']);
$db->closedb ();
{
	$Filetkk1Topic = DATA_DIR."/tkk1text/".$arr['tkk1']['post_date'].".txt";
	$file_open = @fopen($Filetkk1Topic, "r");
	$content = (is_resource($file_open) && ($__sz = (int)@filesize($Filetkk1Topic)) > 0 ? @fread($file_open, $__sz) : "");
	$Detail = stripslashes(FixQuotes($content));
	if (function_exists('mo_sec_sanitize_html')) $Detail = mo_sec_sanitize_html($Detail);
?>
	<table width="850" border="0" bgcolor=FFFFFF cellspacing="0" cellpadding="0">
   <tr> 
    <td width="850"><IMG SRC="images/crut.png"></td>
	</tr>
	<tr> 
    <td width="100%" align="center"><B><FONT COLOR="#000000" size=5>บันทึกข้อความ</FONT></B>
	</td>
  </tr>
 <tr> 
    <td><FONT size=3><B>ส่วนราชการ </B>&nbsp;&nbsp;<?=WEB_TITLE;?>&nbsp;&nbsp;<?=$arr['tkk1']['kom'];?></FONT></td>
  </tr>
<tr> 
    <td><FONT size=3><B>ที่</B>..............................................................................<?php echo thainumDigit(ThaiTimeConvert($arr['tkk1']['post_date'],'2',''));?></td>
  </tr> 
  <tr> 
    <td><FONT size=3><B>เรื่อง&nbsp;</B> <?php echo thainumDigit($arr['tkk1']['topic']);?></td>
  </tr> 
  <tr> 
    <td><FONT size=3><B>เรียน&nbsp;&nbsp;</B> <?php echo thainumDigit($arr['tkk1']['num']);?></td>
  </tr> 
  <tr>
   <td width="100%" "  colspan="3"><div class="mo-memo-body"><?php echo thainumDigit($Detail);?></div></td>
  </tr>
<tr>
<td width="100%"  colspan="3" align="left">
<BR>
<?php if (function_exists('mo_tkk1_refs_render')) echo mo_tkk1_refs_render($arr['tkk1']['id']); ?>
<strong>เอกสารแนบ : </strong>
<?php 
	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['tkk1file'] = $db->select_query("SELECT * FROM ".TB_TKK1FILE." WHERE tkk1_id='".$arr['tkk1']['id']."'  ORDER BY id ASC");
while($arr['tkk1file'] = $db->fetch($res['tkk1file']))
	{
?>	
<?php 
$str = $arr['tkk1file']['name'];
$cutstr = substr($str,0,100);
echo "<A HREF=\"".DATA_DIR."/tkk1/".$arr['tkk1file']['full_text']."\" target=\"_blank\" ><font color=blue>".$cutstr." , </font></A>";
// 
?>
<?php 
}
?> 			
	 
</td>
	 </tr>
<tr>
    <td width="100%"  colspan="3" align="center">
	<?php 
	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk1']['posted']."'  ");
	$arr['user'] = $db->fetch($res['user']);
	$__tkk1_author = mo_tkk1_author_info($arr['tkk1'], $arr['user']);
?>
	<IMG SRC="laysen/<?=htmlspecialchars($__tkk1_author['laysen'], ENT_QUOTES, 'UTF-8');?>">
	<BR>
	(<?=$__tkk1_author['name'];?>)
	<BR>
	<?=$__tkk1_author['posit'];?>
<?php 
					 if($__tkk1_author['work']=='3'){ 	  
?>
<?=$__tkk1_author['school'];?>
<?php  }?>
	</td>
  </tr>
</table>
<?php 
if($arr['tkk1']['enable_comment']){
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
	//Check Comment
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['comment'] = $db->select_query("SELECT * FROM ".TB_TKK1_COMMENT." WHERE tkk1_id='".$arr['tkk1']['id']."'".mo_tkk1_cmt_visible()." ORDER BY id DESC    ");
	$count=0;
	while($arr['comment'] = $db->fetch($res['comment'])){
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['comment']['laysen1']."'  ");
		$arr['user'] = $db->fetch($res['user']);
		$__tkk1_signer = mo_tkk1_signer_info($arr['comment'], $arr['user']);
		$count  ++;
?>
<table width="100%"  align="center" bgcolor=FFFFFF border="0"  cellspacing="0" cellpadding="0">
		<TR>
				<TD align="center">
			<?php 
					 if($arr['comment']['detail']){ 	  
			?>
				<?php echo thainumDigit($arr['comment']['detail']);?>
			<br>
<?php  }?>
			<?php 
					 if($arr['comment']['comment']){ 	  
			?>
				<?php echo thainumDigit($arr['comment']['comment']);?>
			<br>
<?php  }?>
			<IMG SRC="laysen/<?=htmlspecialchars($__tkk1_signer['laysen'], ENT_QUOTES, 'UTF-8');?>">
			<br>
				(<?=($__tkk1_signer['name']);?>)
				<BR>
<?php 
					 if($arr['comment']['work']==''){ 	  
?>
				<?=($__tkk1_signer['posit']);?>
				<BR>
<?php  }?>
<?php 
					 if($arr['comment']['work']=='3'){ 	  
?>
	
				<?=($__tkk1_signer['posit']);?><?=WEB_TITLE;?>
				<BR>
<?php  }?>
				<font color=blue><?php echo thainumDigit("".ThaiTimeConvert($arr['comment']['post_date'],'','')." " );?></font>

			</TD>
			</TR>
		</TABLE>
<?php 
}
?>	
<?php 
	}
	$db->closedb ();
?>
		<!-- Enable Comment -->
<?php  } ?>
<?php 
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
?>

 <table align="center" width="650" border="0" cellpadding="0" cellspacing="0"  background="images/1234.jpg">
    <tr> 
		<td align="center" valign="top" bgcolor=99ccCC><b>รอง ผอ.เขตพื้นที่การศึกษาเลือกดำเนินการ</b></td>
		</tr>
		<tr>
		<td align="center" valign="top">
<table width="650" align="center" border="0"  cellspacing="0" cellpadding="0">
<tr>
<td>
<?php
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$mo_dir_target = mo_active_director_target($db);
$db->closedb();
?>
<input type="checkbox" NAME="COMMENT1" id="chk1" VALUE="<?=htmlspecialchars($mo_dir_target['label_type'], ENT_QUOTES, 'UTF-8');?>"  onclick="myoffice(this.checked, '1')" /><font color=blue><b>ผู้อำนวยการ/รักษาการ</b></font>
<input type="checkbox" NAME="COMMENT_B" id="chk3" VALUE="18"  onclick="myoffice(this.checked, '3')" /><font color=green><b> ลงนาม(ป)</b></font>
<input type="checkbox" name="COMMENT1"  id="chk4" VALUE="แก้ไข" onclick="myoffice(this.checked, '4')" /><font color=red><b>กลับไปแก้ไข</b></font>
</TD>
</TR>
</table>
<!--กำหนดเมนูย่อยของเมนู1-->
<div id="group1" style="display:none;">
<table  width="100%" align="rigth" border="0" cellspacing="0" cellpadding="0">
<tr>
<td width="100%"  align="left" valign="top" style="padding:6px 0;">
<?php if ($mo_dir_target['id'] > 0): ?>
<input type="radio" name="CATEGORY" value="<?=intval($mo_dir_target['id']);?>" style="display:none;">
<span>จะเสนอไปยังผู้ปฏิบัติหน้าที่ปัจจุบันอัตโนมัติ: <b style="color:#0b5cad;"><?=htmlspecialchars($mo_dir_target['name'], ENT_QUOTES, 'UTF-8');?></b> (<?=htmlspecialchars($mo_dir_target['role_text'], ENT_QUOTES, 'UTF-8');?>)</span>
<?php else: ?>
<span style="color:#dc2626;">ไม่พบข้อมูลผู้ปฏิบัติหน้าที่ ผอ./รักษาการ กรุณาตั้งค่าที่เมนูจัดการการปฏิบัติราชการ</span>
<?php endif; ?>
</td></tr>
<tr><td align="left">
<INPUT TYPE="radio" NAME="WORK" id="rdo1" VALUE="3" readonly style="color: #FF0000">	<b>	ลายเซ็นรอง</b>
</td></tr>
  </table>
</div>
<!--กำหนดเมนูย่อยของเมนู1-->
<div id="group2" style="display:none;">
<table  width="100%" align="rigth" border="0" cellspacing="0" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE odpr='D2'  and status!='2' ");
while ($arr['user'] = $db->fetch($res['user'])){
?>
<td width="100%"  align="left" valign="top">
<input type="radio" name="CATEGORY" value="<?=$arr['user']['id'];?>" ><b><?=$arr['user']['category_name'];?></b>
<?php 
$count++;

if (($count%1) == 0) { echo "<TR><TD></TD></TR>"; $count=0; 
} else{
	echo "</TD>";
} 
}
$db->closedb ();
?>
</td></tr>
<tr><td align="left">
 <?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
?>
<INPUT TYPE="radio" NAME="WORK" id="rdo2" VALUE="3" readonly style=\"color: #FF0000">	<b>	ลายเซ็นรอง</b>
</td></tr>
  </table>
</div>
<!--กำหนดเมนูย่อยของเมนู2-->
<div id="group3" style="display:none;">
<table width="100%" align="rigth" border="0" cellspacing="0" cellpadding="0">
<tr><td align="left">
<input type="radio" name="CATEGORY" value="<?=$arr['tkk1']['posted'];?>">เจ้าของเรื่อง<br>
</td></tr>
<tr><td align="left">
 <?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
?>
<INPUT TYPE="radio" NAME="WORK" id="rdo3" VALUE="1" readonly style=\"color: #FF0000">	ลายเซ็นรอง(ป)
</td></tr>
  </table>
</div>

<!--กำหนดเมนูย่อยของเมนู2-->
<div id="group4" style="display:none;">
<table width="100%" align="left" border="0" cellspacing="0" cellpadding="0">
<tr><td align="left">
<input type="radio" name="CATEGORY" value="<?=$arr['tkk1']['posted'];?>"><b> เจ้าของเรื่อง </b>
</td></tr>
<tr><td align="left">
 <?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
?>
<INPUT TYPE="radio" NAME="WORK" id="rdo4" VALUE="3" readonly style=\"color: #FF0000">	<b>	ลายเซ็นรอง</b>
</td></tr>
</table>
</div>
</td>
</tr>
<tr> 
 <td  colspan="4">
<B><font color="#FF0000">ความคิดเห็น</FONT> </B>
<BR>
<input type="radio" name="DETAIL" value="เห็นควร ดำเนินการตามเสนอ"><b> เห็นควร ดำเนินการตามเสนอ </b>
<input type="radio" name="DETAIL" value="เพื่อโปรดพิจารณา"><b> เพื่อโปรดพิจารณา </b>
<input type="radio" name="DETAIL" value="เห็นควรอนุมัติ"><b> เห็นควรอนุมัติ </b>
<input type="radio" name="DETAIL" value="เห็นควรอนุญาต"><b> เห็นควรอนุญาต </b><br>
<input type="radio" name="DETAIL" value="ลงนามแล้ว"><b> ลงนามแล้ว</b><br>
<textarea cols="80" id="COMMENT" rows="3" class="ckeditor"  name="COMMENT" ></textarea><BR>
 <?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
$arr['user'] = $db->fetch($res['user']);
?>
<INPUT TYPE="hidden" NAME="LAYSEN1" VALUE="<?=$arr['user']['id'];?>" readonly style=\"color: #FF0000">
<INPUT TYPE="hidden" NAME="NAMECOM" VALUE="<?=$arr['user']['id'];?> " readonly style=\"color: #FF0000">
<BR>
<div id="mo-readtree-err" style="display:none;margin:8px auto;padding:10px 14px;border-radius:8px;background:#fef2f2;border:1px solid #fca5a5;color:#b91c1c;font-weight:bold;text-align:center;"></div>
<div align="center"><INPUT TYPE="submit" value=" บันทึกเอกสาร" name="submit"> </div>
</td>
    </tr>
  </table>
</FORM>
					
			</TD>
				</TR>
			</TABLE>
<?php 
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
?>

		  </TD>
        </TR>
      </TBODY>
    </TABLE>