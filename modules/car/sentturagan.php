<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<link href="style_web.css" rel="stylesheet" type="text/css">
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
  
if(!document.myform.querySelector('input[name="COMMENT1"]:checked')   )   
{        
alert('คุณไม่ได้เลือกรายการเสนอ');       
return false;    
}  
//********************************************
}
</script>
	<TABLE cellSpacing=0 cellPadding=0 width=100% height=500 border=0>
      <TBODY>
        <TR>
           <TD vAlign=top>
		  <!-- user -->
				<TABLE width="950" align=center cellSpacing=0 cellPadding=0 bgcolor=FFFFFF border=0>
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
		//require("includes/class.resizepic.php");
		//$FILE = $_FILES['FILE'];
		$FILES = $_FILES['filesw'];
		$cur_cat_car = trim((string)($arr['car']['category'] ?? ''));
		$cur_uid_str = (string)intval($arr['user']['id'] ?? 0);
		if ($cur_cat_car !== 'CAR_POOL' && $cur_cat_car !== $cur_uid_str) {
			echo "<script language='javascript'>alert('รายการนี้มีเจ้าหน้าที่ท่านอื่นดำเนินการไปแล้ว');window.location='?name=car&op=car_read&category=" . intval($arr['user']['id'] ?? 0) . "';</script>";
			exit();
		}
		if ((!$_POST['CATEGORY'])){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
/*		}
		if ((( $FILE['type']!="image/gif" ) AND ($FILE['type']!="image/jpg") AND ($FILE['type']!="image/jpeg") AND ($FILE['type']!="image/pjpeg")) AND $FILE['size']){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณาใช้ไฟล์นามสกุล jpg เท่านั้น')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}else{
			@copy ($FILE['tmp_name'] , "caricon/".$arr[car][post_date].".jpg" );
			$original_image = "caricon/".$arr[car][post_date].".jpg" ;
			$desired_width = _Icar_W ;
			$desired_height = _Icar_H ;
			$image = new hft_image($original_image);
			$image->resize($desired_width, $desired_height, '0');
			$image->output_resized("caricon/".$arr[car][post_date].".jpg", "JPG");
*/		}

		$post_driver_sel = trim((string)($_POST['DRIVER_SEL'] ?? ''));
		if ($post_driver_sel === '__OTHER__') {
			$post_driver = trim((string)($_POST['DRIVER_OTHER'] ?? ''));
		} elseif (isset($_POST['DRIVER_SEL'])) {
			$post_driver = $post_driver_sel;
		} else {
			$post_driver = trim((string)($_POST['DRIVER'] ?? ''));
		}

		if ($FILES['tmp_name'] != '' )
{
			   unlink($arr['car']['full_text'] ,"car/".$arr['car']['full_text']);
                if ( $upload=copy( $FILES['tmp_name'], "car/".TIMESTAMP."_$FILES[name]")) {
                }else{
                        print "<center><font color='red'>เกิดความผิดพลาด ไม่สามารถ UpLoad ไฟล์ $FILES[name] ได้</font></center><br>";
                }

		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_CAR,array(
			"category"=>"$_POST[CATEGORY]",
			"tabain"=>"$_POST[TABAIN]",
			"driver"=>$post_driver,
			"reson"=>"$_POST[RESON]",
			"comment1"=>"$_POST[COMMENT1]",
			"laysen2"=>"$_POST[LAYSEN2]",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();

} else {
		//ทำการแก้ไขข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_CAR,array(
			"category"=>"$_POST[CATEGORY]",
			"tabain"=>"$_POST[TABAIN]",
			"driver"=>$post_driver,
			"reson"=>"$_POST[RESON]",
			"comment1"=>"$_POST[COMMENT1]",
			"laysen2"=>"$_POST[LAYSEN2]",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();
}

		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการบันทึกเสนอ เรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=car&op=car_read&category=".$arr['user']['id']."\">";
		$ProcessOutput .= "";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "car_edit"){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['car'] = $db->select_query("SELECT * FROM ".TB_CAR." WHERE id='".$_GET['id']."' ");
		$arr['car'] = $db->fetch($res['car']);
		$db->closedb ();

//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['yearla'] = $db->select_query("SELECT * FROM ".TB_YEARLA_CAT." ORDER BY id ");
		$arr['yearla'] = $db->fetch($res['yearla']);	

		?>
<FORM NAME="myform" METHOD=POST ACTION="?name=car&file=sentturagan&op=car_edit&action=edit&id=<?=$_GET['id'];?>" enctype="multipart/form-data" onSubmit="return checkregis()">
<?php 
$_GET['id'] = intval($_GET['id']);
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['car'] = $db->select_query("SELECT * FROM ".TB_CAR." WHERE id='$_GET[id]' ");
$arr['car'] = $db->fetch($res['car']);
$db->closedb ();
if(!$arr['car']['id']){
	echo "<BR><BR><BR><BR><CENTER><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\" ><BR><BR><B>ไม่มีเรื่อง</B></CENTER><BR><BR><BR><BR>";
}else{
	$FilecarTopic = "cardata/".$arr['car']['post_date'].".txt";
	$file_open = @fopen($FilecarTopic, "r");
	$content = (is_resource($file_open) && ($__sz = (int)@filesize($FilecarTopic)) > 0 ? @fread($file_open, $__sz) : "");
	$Detail = stripslashes(FixQuotes($content));
	if (function_exists('mo_sec_sanitize_html')) $Detail = mo_sec_sanitize_html($Detail);
	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$q['Pageview'] = "UPDATE ".TB_CAR." SET pageview = pageview+1 WHERE id = '".$_GET['id']."' ";
	$sql['Pageview'] = mysql_query ( $q['Pageview'] ) or sql_error ( "db-query",mysql_error() );
	$db->closedb ();
?>

<table width="900" border="0" cellspacing="0" cellpadding="0">
    <tr> 
   <td width="850"align="center">&nbsp;แบบขออนุญาตใช้รถยนต์&nbsp;&nbsp;&nbsp;</td>
   </tr>
   <tr> 
   <td width="850"align="right">&nbsp;แบบ 3&nbsp;&nbsp;&nbsp;</td>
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
<BR>
<td align="center">
<BR>
		<?php 
	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['car']['cat']."'  ");
	$arr['user'] = $db->fetch($res['user']);
?>
<IMG SRC="laysen/<?=$arr['car']['cat'];?>.jpg">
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
<IMG SRC="laysen/<?=$arr['car']['laysen3'];?>.jpg">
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
<BR>
<b><FONT COLOR="#990000">เอกสารแนบ</FONT></B> [<a href="data/car/<?=$arr['car']['full_text'];?>" target="_blank"><b>ไฟล์ที่ 1</b></A>]  
		  <?php  } else {
		 echo "";
	 }?>
	 <BR>
</td>
</tr>
<tr>
<td  align="center">

<BR>

<table cellspacing="1" cellpadding="1" align="center"width="850" border="0">
  <tr>
    <td valign="top">	
	<table cellspacing="1" cellpadding="1" align="center" border="0">
<tr>
<td valign="top" align="left" >
<?php
	$__req_tabain = trim((string)($arr['car']['tabain'] ?? ''));
	$__req_driver = trim((string)($arr['car']['driver'] ?? ''));
?>
	<div style="margin-bottom:8px; padding:6px 10px; background:#f8fafc; border:1px solid #cbd5e1; border-radius:6px;">
		<b>ผู้ขอประสงค์ใช้</b> ยานพาหนะ หมายเลขทะเบียน <?= htmlspecialchars($__req_tabain !== '' ? $__req_tabain : '....................', ENT_QUOTES, 'UTF-8'); ?>
		โดยขอให้ <?= htmlspecialchars($__req_driver !== '' ? $__req_driver : '....................', ENT_QUOTES, 'UTF-8'); ?> ทำหน้าที่พนักงานขับรถ
	</div>
   <u><B>ความเห็นเจ้าหน้าที่ควบคุมยานพาหนะ</B></u>
	  <BR>
	  1.ควรอนุญาตให้ใช้รถยนต์ส่วนกลาง 
	  หมายเลขทะเบียน<select NAME="TABAIN">
     <option ></option>
<?php 
		$__cur_tabain = trim((string)($arr['car']['tabain'] ?? ''));
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['category'] = $db->select_query("SELECT * FROM ".TB_TABAINCAR." WHERE  status='1' ORDER BY id ");
		while ($arr['category'] = $db->fetch($res['category'])){
	   $__cname = (string)$arr['category']['name'];
	   $__sel = ($__cur_tabain !== '' && $__cur_tabain === trim($__cname)) ? ' selected' : '';
	   echo "<option value=\"".$__cname."\"".$__sel.">".$__cname."</option>";
}
?>
</select> 
&nbsp;&nbsp; 
<?php
		$__cur_driver = trim((string)($arr['car']['driver'] ?? ''));
		$__drv_list = array();
		$__chk_drv = @mysql_query("SHOW COLUMNS FROM `" . TB_user . "` LIKE 'driver_mgr'");
		if ($__chk_drv && @mysql_num_rows($__chk_drv) > 0) {
			$__q_drv = $db->select_query("SELECT id, category_name FROM `" . TB_user . "` WHERE status='1' AND (driver_mgr='20' OR work='20') ORDER BY id ASC");
			while ($__q_drv && ($__dr = $db->fetch($__q_drv))) {
				$__dn = trim((string)($__dr['category_name'] ?? ''));
				if ($__dn !== '') $__drv_list[] = $__dn;
			}
		}
		$__is_other_drv = ($__cur_driver !== '' && !in_array($__cur_driver, $__drv_list, true));
?>
	โดยให้
	<select name="DRIVER_SEL" id="st-driver-sel" onchange="moStToggleDriverOther()">
		<option value=""<?= $__cur_driver === '' ? ' selected' : ''; ?>>ไม่ระบุชื่อคนขับ</option>
		<?php foreach ($__drv_list as $__dn): ?>
			<option value="<?= htmlspecialchars($__dn, ENT_QUOTES, 'UTF-8'); ?>"<?= $__cur_driver === $__dn ? ' selected' : ''; ?>><?= htmlspecialchars($__dn, ENT_QUOTES, 'UTF-8'); ?></option>
		<?php endforeach; ?>
		<option value="__OTHER__"<?= $__is_other_drv ? ' selected' : ''; ?>>อื่น ๆ (ระบุชื่อ)</option>
	</select>
	<span id="st-driver-other-wrap" style="<?= $__is_other_drv ? '' : 'display:none;'; ?>">
		<input name="DRIVER_OTHER" id="st-driver-other" type="text" size="20" placeholder="ระบุชื่อพนักงานขับรถ" value="<?= htmlspecialchars($__is_other_drv ? $__cur_driver : '', ENT_QUOTES, 'UTF-8'); ?>">
	</span>
	ทำหน้าที่พนักงานขับรถ
	<script>
	function moStToggleDriverOther() {
		var sel = document.getElementById('st-driver-sel');
		var wrap = document.getElementById('st-driver-other-wrap');
		var inp = document.getElementById('st-driver-other');
		if (!sel || !wrap) return;
		var isOther = (sel.value === '__OTHER__');
		wrap.style.display = isOther ? '' : 'none';
		if (isOther && inp) inp.focus();
	}
	</script>
	  <BR>
<!--เมนู2-->
<?php
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$mo_dir_target = mo_active_director_target($db);
$db->closedb();
?>
<input type="checkbox" NAME="COMMENT1" id="rdo1" VALUE="5"  onclick="myoffice(this.checked, '1')" /><B>เสนอ ผอ.กลุ่ม </B> 
<input type="checkbox" NAME="COMMENT1" id="rdo2" VALUE="7"  onclick="myoffice(this.checked, '3')" /><B>เสนอรองผู้บริหาร </B> 
<input type="checkbox" NAME="COMMENT1" id="rdo_dir" VALUE="9"  onclick="myoffice(this.checked, '4')" /><B>เสนอผู้อำนวยการ/รักษาการ </B> 
<BR>
<?php 
//รอง ผอ.
?>
<div id="group1" style="display:none;">
<table width="600" border="0" bgcolor="99CCCC" cellspacing="3" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE odgroup='4' and status='1' ORDER by id DESC");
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
<div id="group3" style="display:none;">
<table width="600" border="0" bgcolor="99CCCC"  cellspacing="3" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE work='3' and odpr!='D2' and status='1' ORDER by id DESC");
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
<table width="600" border="0" bgcolor="99CCCC"  cellspacing="3" cellpadding="0">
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
<div id="group5" style="display:none;">
<table width="600" border="0" bgcolor="99CCCC"  cellspacing="3" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE odpr='D2' and status='1' ");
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
</font>
	  <BR>
</td>
</tr>
<tr>
<td>
	  2.อื่นๆ<input NAME="RESON" type="text" size="40"> กรณีไม่สามารถจัดรถให้ได้  แล้วคลิกส่งกลับผู้ขออนุญาต
	  <!--กำหนดเมนูย่อยของเมนู2-->
	  <BR>
<input type="checkbox" NAME="COMMENT1" id="rdo3" VALUE="11"  onclick="myoffice(this.checked, '2')" /><B>ส่งคืนผู้ขอ </B> 
<div id="group2" style="display:none;">
<table width="600" border="0" bgcolor="99CCCC"  cellspacing="3" cellpadding="0">
<tr>
<td align="left"width="100%"  align="rigth"valign="top">
<input type="radio" name="CATEGORY" value="<?=$arr['car']['cat'];?>"> เจ้าของเรื่อง
</td>
</tr>
  </table>
</div>
</td>
</tr>
<?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
?>
	  <tr> 
      <td colspan="4"><div align="center"><br>
		<INPUT TYPE="hidden" NAME="LAYSEN2" VALUE="<?=$arr['user']['id'];?>" readonly style=\"color: #FF0000">	
	<INPUT TYPE="submit" value=" บันทึกเสนอ" name="submit"> 
	</div></td>
    </tr>
  </table>
<?php 
}
 { 	  
?>
<?php  } ?>
<BR>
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