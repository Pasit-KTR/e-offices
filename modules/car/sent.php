<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
require_once('includes/director_proxy.in.php');
$__proxy = mo_proxy_resolve_actor($db);
if ($__proxy['requested'] && !$__proxy['active']) {
	mo_proxy_render_banner($__proxy, 'เสนอแฟ้มขออนุญาตใช้รถยนต์ราชการ');
	return;
}
?>
<link href="style_web.css" rel="stylesheet" type="text/css" />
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
  
if(document.myform.rdo1.checked == false && document.myform.rdo2.checked == false && document.myform.rdo3.checked == false && document.myform.rdo4.checked == false  )   
{        
alert('คุณไม่ได้เลือกการปฏิบัติหน้าที่ ');       
return false;    
}    

//********************************************
}
</script>
	<TABLE cellSpacing=0 cellPadding=0 width=100% height=500 border=0>
      <TBODY>
        <TR>
          <TD  vAlign=top>
<TABLE width="880" align=center cellSpacing=0 cellPadding=0 bgcolor=FFFFFF border=0>
				<TR>
					<TD>
 <?php 
 if($_GET['op'] == "car_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไข Database Edit
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['car'] = $db->select_query("SELECT * FROM ".TB_CAR." WHERE id='".$_GET['id']."' ");
		$arr['car'] = $db->fetch($res['car']);
		$db->closedb ();
		
		$post_c1 = trim((string)($_POST['COMMENT1'] ?? ''));
		$post_cat = ($post_c1 === '3') ? 'CAR_POOL' : trim((string)($_POST['CATEGORY'] ?? ''));

		if ($post_cat === '' || $post_c1 === '') {
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}

		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_CAR,array(
			"category"=>$post_cat,
			"comment1"=>$post_c1,
			"enable_comment"=>"1"
		)," id=".intval($_GET['id'])." ");
		$db->closedb ();

		if ($__proxy['active']) {
			mo_proxy_audit($__proxy, 'proxy_car_sent', 'เสนอแฟ้มขออนุญาตใช้รถยนต์ราชการ (ID #' . intval($_GET['id'] ?? 0) . ')');
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>" . ($__proxy['active'] ? 'ได้ทำการเสนอแฟ้มขออนุญาตใช้รถยนต์ราชการในนาม ผอ.เขต เรียบร้อยแล้ว' : 'ได้ทำการบันทึกเสนอ เรียบร้อยแล้ว') . "</B></FONT><BR><BR>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=" . ($__proxy['active'] ? 'index.php' : ('?name=car&op=car_read&category=' . $arr['user']['id'])) . "\">";
		$ProcessOutput .= "";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	} else {
		$ProcessOutput = $PermissionFalse;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "car_edit"){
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
		$res['years'] = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." ORDER BY id ");
		$arr['years'] = $db->fetch($res['years']);	
		?>

<?php if ($__proxy['active']) { mo_proxy_render_banner($__proxy, 'เสนอแฟ้มขออนุญาตใช้รถยนต์ราชการ'); } ?>
<FORM NAME="myform" METHOD=POST ACTION="?name=car&file=sent&op=car_edit&action=edit&id=<?=$_GET['id'];?><?=$__proxy['qs_amp'];?>" enctype="multipart/form-data" onSubmit="return checkregis()">
<?php if ($__proxy['active']) { ?><input type="hidden" name="for_director" value="1"><?php } ?>
<TABLE width="750" align=center cellSpacing=0 cellPadding=0 border=0>
<?php 
$_GET['id'] = intval($_GET['id']);
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['car'] = $db->select_query("SELECT * FROM ".TB_CAR." WHERE id='$_GET[id]' ");
$arr['car'] = $db->fetch($res['car']);
$db->closedb ();

?>
<table width="900" align="center"border="0" cellspacing="0" cellpadding="0" bgcolor=ffffff>
<table width="900" border="0" cellspacing="0" cellpadding="0">
    <tr> 
   <td width="850"align="center"><B>&nbsp;แบบขออนุญาตใช้รถยนต์ราชการ&nbsp;&nbsp;&nbsp;</B></td>
   </tr>
   <tr> 
   <td width="850"align="right"><B>&nbsp;แบบ 3&nbsp;&nbsp;&nbsp;</B></td>
   </tr>
<tr>
<td>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<B>วันที่&nbsp;&nbsp;<?php echo thainumDigit("".thai_date_fullmonth(strtotime($arr['car']['date']))."" );?>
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
 ขออนุญาตใช้รถเพื่อ&nbsp;&nbsp;<?=$arr['car']['topic'];?> &nbsp;&nbsp;ณ&nbsp;&nbsp;<?=$arr['car']['na'];?> &nbsp;&nbsp; มีคนนั่ง&nbsp;&nbsp;<?=$arr['car']['num'];?>&nbsp;&nbsp;คน&nbsp;&nbsp;ตั้งแต่วันที่&nbsp;&nbsp;<?php echo thainumDigit("".thai_date_fullmonth(strtotime($arr['car']['date1']))."" );?>&nbsp;&nbsp;เวลา&nbsp;&nbsp;<?=$arr['car']['time1'];?>&nbsp;&nbsp;น.&nbsp;&nbsp;ถึงวันที่&nbsp;&nbsp;<?php echo thainumDigit("".thai_date_fullmonth(strtotime($arr['car']['date2']))."" );?>&nbsp;&nbsp;เวลา&nbsp;&nbsp;<?=$arr['car']['time2'];?>&nbsp;&nbsp;น.&nbsp;&nbsp; จำนวน&nbsp;&nbsp;<?=$arr['car']['sumday'];?>&nbsp;&nbsp;วัน&nbsp;&nbsp;โดยใช้น้ำมันเชื้อเพลิงจาก  <?=($arr['car']['pay']);?></B>
  <td>
<tr>
<td align="center">
<BR>
<B>ลงชื่อ&nbsp;&nbsp;<IMG SRC="laysen/<?=$arr['car']['cat'];?>.jpg">&nbsp;&nbsp;ผู้ขออนุญาต</B>
<BR><B>	(<?=$arr['car']['name'];?>)</B>
<BR><B>	<?=$arr['car']['position'];?></B>
</td>
  </tr>
<tr>
<td>
<?php 
					 if($arr['car']['full_text']){ 	  
?>
<br><FONT COLOR="#990000">เอกสารแนบ</FONT></B> [<a href="car/<?=$arr['car']['post_date'];?><?=$arr['car']['full_text'];?>" target="_blank"><b>ไฟล์ที่ 1</b></A>]  
<BR>
		  <?php  } else {
		 echo "";
	 }?>
</td>
  </tr>
<tr>
<tr>
<td align="center">
<BR><BR>
 <table width="450" background="images/1234.jpg"  border="0" cellspacing="0" cellpadding="0">
	<tr> 
<td align="center"><font size=3 color="#996600"><B>ดำเนินการเสนอแฟ้ม</B></font><BR></td></tr>
<tr><td valign="top" align="center">
<table width="450" align="center" border="0" bgcolor="#D9FFD9" cellspacing="0" cellpadding="0">
<TR>
<TD>


<input type="checkbox" name="COMMENT1"  id="chk1" VALUE="B" onclick="myoffice(this.checked, '1')" />เสนอผู้อำนวยการกลุ่ม
<!--
<input type="checkbox" NAME="COMMENT1" id="chk2" VALUE="7"  onclick="myoffice(this.checked, '2')" />เสนอรองผู้อำนวยการ
-->
<input type="checkbox" NAME="COMMENT1" id="chk3" VALUE="3"  onclick="myoffice(this.checked, '3')" />นำส่งเจ้าหน้าที่

</TD>
</TR>
</table>
<?php 
//หัวหน้ากลุ่มสาระ
?>
<div id="group1" style="display:none;">
<table width="450"   bgcolor="" border="0"  cellspacing="0" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE  odgroup='4' and status='1' ORDER BY level");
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
<table width="450" border="0" bgcolor="" cellspacing="3" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE work='3' and odpr!='D2' and status='1' ");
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
<?php 
//รอง ผอ.
?>
<div id="group3" style="display:none;">
<table width="450" border="0" bgcolor="#eef6ff" cellspacing="3" cellpadding="8">
<tr>
<td align="left" valign="top" style="color:#0b5cad;font-size:13px;">
<input type="hidden" id="car_pool_cat" value="CAR_POOL">
<b>🚗 ส่งถึงเจ้าหน้าที่รับจองรถยนต์ทุกคนโดยอัตโนมัติ</b><br>
<span style="color:#475569;">ไม่ต้องเลือกชื่อรายบุคคล — เมื่อเจ้าหน้าที่ท่านใดดำเนินการแล้ว รายการจะหายไปจากเจ้าหน้าที่ท่านอื่นทันที</span>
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
else if($_GET['op'] == "car_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevel($_SESSION['user_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['car'] = $db->select_query("SELECT * FROM ".TB_CAR." WHERE id='".$value."' ");
			$arr['car'] = $db->fetch($res['car']);
			$db->del(TB_CAR," id='".$value."' "); 

			@unlink("cardata/".$arr['car']['post_date'].".txt");
			@unlink("caricon/".$arr['car']['post_date'].".jpg");
			@unlink("car/".$arr['car']['full_text']);
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=user&file=car\"><B>กลับหน้า จัดการ</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "car_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLevel($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$db->del(TB_CAR," id='".$_GET[id]."' ");
			$res['car'] = $db->select_query("SELECT * FROM ".TB_CAR." WHERE id='".$_GET['id']."' ");
			$arr['car'] = $db->fetch($res['car']);
			$db->del(TB_CAR," id='".$_GET['id']."' "); 

			@unlink("cardata/".$arr['car']['post_date'].".txt");
			@unlink("caricon/".$arr['car']['post_date'].".jpg");
			@unlink("car/".$arr['car']['full_text']);
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=user&file=car\"><B>กลับหน้า จัดการขุมความรู้</B></A>";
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