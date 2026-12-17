<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<link href="style_web.css" rel="stylesheet" type="text/css" />
<script type="text/javascript">
function myoffice(val, group_num)
{
var g = document.getElementById("group"+group_num+"");
if(val==true)
{
	if (g) {
		g.style.display="";
		var cats = g.querySelectorAll('input[name="CATEGORY"]');
		if (cats.length === 1) cats[0].checked = true;
	}
}
else
{
	if (g) {
		g.style.display="none";
		var cats = g.querySelectorAll('input[name="CATEGORY"]');
		for (var i = 0; i < cats.length; i++) cats[i].checked = false;
	}
}

}
</script>
<script language="JavaScript">

//******************************************
function checkregis() {
  
if(!document.myform.querySelector('input[name="COMMENT1"]:checked')  )   
{        
alert('คุณไม่ได้เลือกการปฏิบัติหน้าที่ ');       
return false;    
}    

//********************************************
}
</script>
	<TABLE cellSpacing=0 cellPadding=0 width="100%"  height="420"border=0>
      <TBODY>
        <TR>
          <TD  vAlign=top>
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
		
		if (!$_POST['CATEGORY'] ){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
}

		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKKNOLA,array(
			"category"=>"$_POST[CATEGORY]",
			"comment1"=>"$_POST[COMMENT1]",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();

} else {
		//ทำการแก้ไขข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKKNOLA,array(
			"category"=>"$_POST[CATEGORY]",
			"comment1"=>"$_POST[COMMENT1]",
			"work"=>"",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();
}

		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการบันทึกเสนอ เรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=tkknola&op=tkknola_read&category=".$arr['user']['id']."\">";
		$ProcessOutput .= "";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkknola_edit"){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){

//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
	$res['working'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE id='".$arr['user']['working']."'  ");
	$arr['working'] = $db->fetch($res['working']);

//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['yearla'] = $db->select_query("SELECT * FROM ".TB_YEARLA_CAT." ORDER BY id ");
		$arr['yearla'] = $db->fetch($res['yearla']);	
		?>

<FORM NAME="myform" METHOD=POST ACTION="?name=tkknola&file=sent&op=tkknola_edit&action=edit&id=<?=$_GET['id'];?>" enctype="multipart/form-data" onSubmit="return checkregis()">
<TABLE width="750" align=center cellSpacing=0 cellPadding=0 border=0>
<?php 
$_GET['id'] = intval($_GET['id']);
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['tkknola'] = $db->select_query("SELECT * FROM ".TB_TKKNOLA." WHERE id='$_GET[id]' ");
$arr['tkknola'] = $db->fetch($res['tkknola']);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkknola']['cat']."'  ");
$arr['user'] = $db->fetch($res['user']);
$db->closedb ();

?>
<table width="850" align="center"border="0" cellspacing="0" cellpadding="0">
   <tr> 
   <td width="850"align="right">
   <BR><B>ที่ &nbsp;&nbsp;<?php echo thainumDigit($arr['tkknola']['address']);?></B>
   </td>
   </tr>
   <tr>
   <td>
<BR>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<B>วันที่&nbsp;&nbsp;<?php echo thainumDigit("".thai_date_fullmonth(strtotime($arr['tkknola']['date']))."" );?>
	<BR>
 <B>เรื่อง&nbsp;&nbsp;<?=$arr['tkknola']['topic'];?></B>
	<BR>
 <B>เรียน&nbsp;&nbsp;ผู้อำนวยการ<?=WEB_TITLE;?></B>
<BR>
 &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<B>ตามที่ข้าพเจ้า&nbsp;&nbsp;<?=$arr['tkknola']['name'];?></B>  <B>ตำแหน่ง&nbsp;&nbsp;<?=$arr['user']['posit'];?> <?php  echo $arr['tkknola']['kom'];?></B>  <B>สังกัด <?=WEB_TITLE;?></B>
 <B>ได้รับอนุญาตให้ลา&nbsp;&nbsp;<?=$arr['tkknola']['la'];?> 
<B>ตั้งแต่วันที่&nbsp;&nbsp;<?php echo thainumDigit("".thai_date_fullmonth(strtotime($arr['tkknola']['date1']))."" );?></B>    <B>ถึงวันที่&nbsp;&nbsp;<?php echo thainumDigit("".thai_date_fullmonth(strtotime($arr['tkknola']['date2']))."" );?></B> <B>รวม&nbsp;&nbsp;<?php echo thainumDigit($arr['tkknola']['numpoi']);?>&nbsp;&nbsp; วัน นั้น</B>
<BR>
 &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<B>เนื่องจาก&nbsp;&nbsp;<?=$arr['tkknola']['reason'];?></B> จึงขอยกเลิกวันลา&nbsp;&nbsp;<?=$arr['tkknola']['la'];?> 
<B>ตั้งแต่วันที่&nbsp;&nbsp;<?php echo thainumDigit("".thai_date_fullmonth(strtotime($arr['tkknola']['date3']))."" );?></B>    <B>ถึงวันที่&nbsp;&nbsp;<?php echo thainumDigit("".thai_date_fullmonth(strtotime($arr['tkknola']['date4']))."" );?></B> <B>จำนวน&nbsp;&nbsp;<?php echo thainumDigit($arr['tkknola']['tel']);?>&nbsp;&nbsp; วัน </B>

<tr><td align="center"><BR><B>ขอแสดงความนับถือ</B>
</td>
  </tr>

<tr>
<td align="center">
<IMG SRC="laysen/<?=$arr['tkknola']['cat'];?>.jpg">
	<BR>
	(<?=$arr['user']['category_name'];?>)
	<BR>
	<?=$arr['user']['posit'];?>
<?php 
		if  (($arr['user']['work']=='3')OR($arr['user']['level']=='3')){  
?>
<?=$arr['user']['school'];?>
<?php }?>
</td>
  </tr>
<tr>
<td>

<?php 
					 if($arr['tkknola']['full_text']){ 	  
?>
<br><FONT COLOR="#990000">เอกสารแนบ</FONT></B> [<a href="tkknola/<?=$arr['tkknola']['post_date'];?><?=$arr['tkknola']['full_text'];?>" target="_blank"><b>ไฟล์ที่ 1</b></A>]  
<BR>
		  <?php  } else {
		 echo "";
	 }?>
</td>
  </tr>
<tr>
<td align="center" width="100%" Valign="top">
 <table width="600" background="images/1234.jpg"  border="0" cellspacing="0" cellpadding="0">
	<tr> 
<td align="center"><font size=3 color="#996600"><B>ดำเนินการเสนอแฟ้ม</B></font><BR></td></tr>
<tr><td valign="top" align="center">
<table width="600" align="center" border="0" bgcolor="#D9FFD9" cellspacing="0" cellpadding="0">
<TR>
<TD>เสนอ&nbsp;
<?php
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$mo_dir_target = mo_active_director_target($db);
$db->closedb();
$mo_nola_dir_code = $mo_dir_target['is_acting'] ? '10' : '9';
?>
<input type="checkbox" name="COMMENT1"  id="chk1" VALUE="5" onclick="myoffice(this.checked, '1')" />ผู้อำนวยการกลุ่ม
<input type="checkbox" NAME="COMMENT1" id="chk2" VALUE="7"  onclick="myoffice(this.checked, '2')" />รองผู้อำนวยการ
<input type="checkbox" NAME="COMMENT1" id="chk3" VALUE="<?=$mo_nola_dir_code;?>"  onclick="myoffice(this.checked, '3')" />ผู้อำนวยการ/รักษาการ		 
</TD>
</TR>
</table>
<?php 
//หัวหน้ากลุ่มสาระ
?>
<div id="group1" style="display:none;">
<table width="600"   bgcolor="" border="0"  cellspacing="0" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE odgroup='4' and status='1' ORDER BY level");
while ($arr['user'] = $db->fetch($res['user'])){
?>
<td  align="left" width="50%"  valign="top" bgcolor="">
<input type="radio" name="CATEGORY" value="<?=$arr['user']['id'];?>"> <?=$arr['user']['category_name'];?>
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

<?php 
//รอง ผอ.
?>
<div id="group2" style="display:none;">
<table width="600" border="0" bgcolor="" cellspacing="3" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE work='3'  and odpr!='D2' and status='1' ");
while ($arr['user'] = $db->fetch($res['user'])){
?>
<td align="left"width="50%"  align="rigth"valign="top">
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
<?php 
//ผอ.
?>
<div id="group3" style="display:none;">
<table width="600" border="0" bgcolor="" cellspacing="3" cellpadding="0">
<tr>
<td align="left" width="100%" valign="top" style="padding:6px 4px;">
<?php if ($mo_dir_target['id'] > 0): ?>
<input type="radio" name="CATEGORY" value="<?=intval($mo_dir_target['id']);?>" style="display:none;">
<span>จะเสนอไปยังผู้ปฏิบัติหน้าที่ปัจจุบันอัตโนมัติ: <b style="color:#0b5cad;"><?=htmlspecialchars($mo_dir_target['name'], ENT_QUOTES, 'UTF-8');?></b> (<?=htmlspecialchars($mo_dir_target['role_text'], ENT_QUOTES, 'UTF-8');?>)</span>
<?php else: ?>
<span style="color:#dc2626;">ไม่พบข้อมูลผู้ปฏิบัติหน้าที่ ผอ./รักษาการ กรุณาตั้งค่าที่เมนูจัดการการปฏิบัติราชการ</span>
<?php endif; ?>
</td></tr>
  </table>
</div>
<div id="group4" style="display:none;">
<table width="600" border="0" bgcolor="" cellspacing="3" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE odpr='D2'  ");
while ($arr['user'] = $db->fetch($res['user'])){
?>
<td align="left"width="50%"  align="rigth"valign="top">
<input type="radio" name="CATEGORY" value="<?=$arr['user']['id'];?>"> <?=$arr['user']['category_name'];?>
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
</td></tr>
	  <tr> 
      <td colspan="4"><div align="center">
	<INPUT TYPE="hidden" NAME="LAYSEN1" VALUE="<?=$arr['user']['id'];?>" readonly style=\"color: #FF0000">	
	<INPUT TYPE="submit" value=" บันทึกเสนอ" name="submit"> 
	</div></td>
    </tr>
  </table>
</td>
    </tr>
  </table>
</FORM>
<BR><BR>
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
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=user&file=tkknola\"><B>กลับหน้า จัดการขุมความรู้</B></A>";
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
			<!-- user -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>