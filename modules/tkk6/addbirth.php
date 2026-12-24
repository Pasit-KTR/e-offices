<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
require_once('includes/director_proxy.in.php');
require_once(__DIR__ . '/holiday_helper.php');
require_once(dirname(dirname(__DIR__)) . '/includes/leave_policy.in.php');
$__proxy = mo_proxy_resolve_actor($db);
$__auto_leave_on = mo_leave_policy_auto_enabled();
if ($__proxy['requested'] && !$__proxy['active']) {
	mo_proxy_render_banner($__proxy, 'ลาคลอดบุตร');
	return;
}
?>
<script language="JavaScript">

//******************************************
function checkregis() {
if(document.myform.chk1.checked == false && document.myform.chk2.checked == false  )   
{        
alert('กรุณาเลือกช่วงที่ลา ');       
return false;    
}    
if(document.myform.ADDRESS.value=="") {
alert("กรุณากรอกสถานที่") ;
document.myform.ADDRESS.select() ;
return false ;
}

if(document.myform.DATE.value=="") {
alert("กรุณาเลือกวันเดือนปีที่เขียน") ;
document.myform.DATE.select() ;
return false ;
}

if(document.myform.TOPIC.value=="") {
alert("กรุณาขออนุญาตลา") ;
document.myform.TOPIC.select() ;
return false ;
}



if(document.myform.REASON.value=="") {
alert("กรุณากรอกเหตุผล") ;
document.myform.REASON.select() ;
return false ;
}

if(document.myform.DATE1.value=="") {
alert("กรุณาเลือกวันเดือนปีที่เขียน") ;
document.myform.DATE1.select() ;
return false ;
}

if(document.myform.DATE2.value=="") {
alert("กรุณาเลือกวันเดือนปีที่เขียน") ;
document.myform.DATE2.select() ;
return false ;
}

if(document.myform.NUMKLOD.value=="") {
alert("กรุณากรอกจำนวนวันลา") ;
document.myform.NUMKLOD.select() ;
return false ;
}
if(document.myform.SATANTI.value=="") {
alert("กรุณากรอกที่อยู่") ;
document.myform.SATANTI.select() ;
return false ;
}


//********************************************
}
</script>
<script language="JavaScript">
	function chkNumber(ele)
	{
	var vchar = String.fromCharCode(event.keyCode);
	if ((vchar<'0' || vchar>'9') && (vchar != '.')) return false;
	ele.onKeyPress=vchar;
	}
</script>
	<TABLE cellSpacing=0 cellPadding=0 width=100% height=500 border=0 >
      <TBODY>
        <TR>
          <TD vAlign=top>
		  <!-- user -->
				<TABLE width="100%" align=center cellSpacing=0 cellPadding=0 border=0 >
				
				<TR>
					<TD>
					<BR>
<?php 
 if($_GET['op'] == "tkk6_add" AND $_GET['action'] == "add"){
	//////////////////////////////////////////// กรณีเพิ่ม Database
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		if ($__proxy['active']) {
			$arr['user'] = $__proxy['director'];
			$_POST['CAT'] = $arr['user']['id'];
			$_POST['CATEGORY'] = $arr['user']['id'];
		}
			$FILE = $_FILES['files1'];
		if (!$_POST['CATEGORY'] OR !$_POST['TOPIC']){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วนหรือขนาดไฟล์เกิน 1 mb')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
	}
		mo_require_valid_date_range($_POST['DATE1'] ?? '', $_POST['DATE2'] ?? '', $_POST['NUMPOI'] ?? null);
//==========================================================================================
//======================================================== BEGIN ===== UPLOAD 1 ============
//==========================================================================================

	//echo $filesw_name;
 if($_FILES["files1"]["tmp_name"] != "")
{
			$upload = $_FILES["files1"]["tmp_name"];
			$upload_file = $_FILES["files1"]["type"];
			require 'includes/gen_file_name.php';
			$upload_time=$gen_file_name;
//ตรวจสอบชนิดของไฟล์
	if (( $upload_file!="application/pdf" ) AND ($upload_file!="application/msword") AND ($upload_file!="application/vnd.ms-excel") AND ($upload_file!="application/vnd.openxmlformats-officedocument.wordprocessingml.document") AND ($upload_file!="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet") AND ($upload_file!="application/octet-stream") AND ($upload_file!="application/x-zip-compressed")){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณาใช้ไฟล์ .pdf .doc .xls .zip ')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}
#แปลงนามสกุล และทำการ upload
if( $upload_file == "application/pdf" )
				{
						$filename = $upload_name.".pdf";
				}
if( $upload_file == "application/msword" )
				{
						$filename = $upload_name.".doc";
				}
		if( $upload_file == "application/vnd.openxmlformats-officedocument.wordprocessingml.document" )
				{
						$filename = $upload_name.".docx";
				}
				if( $upload_file == "application/vnd.ms-excel" )
				{
						$filename = $upload_name.".xls";
				}
				if( $upload_file == "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" )
				{
						$filename = $upload_name.".xlsx";
				}
				if( $upload_file == "application/x-zip-compressed" )
				{
						$filename = $upload_name.".zip";
				}
				if( $upload_file == "application/octet-stream" )
				{
						$filename = $upload_name.".rar";
				}
								$new1_upload = $upload_time.$filename;
			
copy($_FILES["files1"]["tmp_name"], DATA_DIR."/tkk6/$new1_upload");		

//==========================================================================================
//======================================================== END ======= UPLOAD 1 ============
//==========================================================================================

//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		if ($__auto_leave_on) {
			$__auto_yearla = mo_tkk6_fiscal_year_be($_POST['DATE1'] ?? '');
			$__route = mo_tkk6_auto_route_after_system_check($db, $arr['user'], 'general');
			$__row_data = array(
				"category"=>$__route['category'],
				"yearla"=>$__auto_yearla,
				"address"=>"$_POST[ADDRESS]",
				"date"=>"$_POST[DATE]",
				"topic"=>"$_POST[TOPIC]",
				"name"=>"$_POST[NAME]",
				"position"=>"$_POST[POSITION]",
				"kom"=>"$_POST[KOM]",
				"la"=>"$_POST[LA]",
				"numpoi"=>"$_POST[NUMPOI]",
				"date1"=>"$_POST[DATE1]",
				"date2"=>"$_POST[DATE2]",
				"reason"=>"$_POST[REASON]",
				"satanti"=>"$_POST[SATANTI]",
				"tel"=>"$_POST[TEL]",
				"comment1"=>$__route['comment1'],
				"laysen2"=>$__route['laysen2'],
				"namecom"=>$__route['namecom'],
				"update_date"=>"".TIMESTAMP."",
				"cat"=>"$_POST[CAT]",
				"post_date"=>"".TIMESTAMP."",
				"enable_comment"=>"1",
				"full_text"=>"$new1_upload");
		} else {
			$__pool_cat = function_exists('mo_tkk6_pool_for_user') ? mo_tkk6_pool_for_user($arr['user']) : 'LA_POOL';
			$__row_data = array(
				"category"=>$__pool_cat,
				"yearla"=>"$_POST[YEARLA]",
				"address"=>"$_POST[ADDRESS]",
				"date"=>"$_POST[DATE]",
				"topic"=>"$_POST[TOPIC]",
				"name"=>"$_POST[NAME]",
				"position"=>"$_POST[POSITION]",
				"kom"=>"$_POST[KOM]",
				"la"=>"$_POST[LA]",
				"numpoi"=>"$_POST[NUMPOI]",
				"date1"=>"$_POST[DATE1]",
				"date2"=>"$_POST[DATE2]",
				"reason"=>"$_POST[REASON]",
				"satanti"=>"$_POST[SATANTI]",
				"tel"=>"$_POST[TEL]",
				"comment1"=>"3",
				"cat"=>"$_POST[CAT]",
				"post_date"=>"".TIMESTAMP."",
				"enable_comment"=>"1",
				"full_text"=>"$new1_upload");
		}
		$db->add_db(TB_TKK6,$__row_data);
		$db->closedb ();
} else {
			//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		if ($__auto_leave_on) {
			$__auto_yearla = mo_tkk6_fiscal_year_be($_POST['DATE1'] ?? '');
			$__route = mo_tkk6_auto_route_after_system_check($db, $arr['user'], 'general');
			$__row_data = array(
				"category"=>$__route['category'],
				"yearla"=>$__auto_yearla,
				"address"=>"$_POST[ADDRESS]",
				"date"=>"$_POST[DATE]",
				"topic"=>"$_POST[TOPIC]",
				"name"=>"$_POST[NAME]",
				"position"=>"$_POST[POSITION]",
				"kom"=>"$_POST[KOM]",
				"la"=>"$_POST[LA]",
				"numpoi"=>"$_POST[NUMPOI]",
				"date1"=>"$_POST[DATE1]",
				"date2"=>"$_POST[DATE2]",
				"reason"=>"$_POST[REASON]",
				"satanti"=>"$_POST[SATANTI]",
				"tel"=>"$_POST[TEL]",
				"comment1"=>$__route['comment1'],
				"laysen2"=>$__route['laysen2'],
				"namecom"=>$__route['namecom'],
				"update_date"=>"".TIMESTAMP."",
				"cat"=>"$_POST[CAT]",
				"post_date"=>"".TIMESTAMP."",
				"enable_comment"=>"1");
		} else {
			$__pool_cat = function_exists('mo_tkk6_pool_for_user') ? mo_tkk6_pool_for_user($arr['user']) : 'LA_POOL';
			$__row_data = array(
				"category"=>$__pool_cat,
				"yearla"=>"$_POST[YEARLA]",
				"address"=>"$_POST[ADDRESS]",
				"date"=>"$_POST[DATE]",
				"topic"=>"$_POST[TOPIC]",
				"name"=>"$_POST[NAME]",
				"position"=>"$_POST[POSITION]",
				"kom"=>"$_POST[KOM]",
				"la"=>"$_POST[LA]",
				"numpoi"=>"$_POST[NUMPOI]",
				"date1"=>"$_POST[DATE1]",
				"date2"=>"$_POST[DATE2]",
				"reason"=>"$_POST[REASON]",
				"satanti"=>"$_POST[SATANTI]",
				"tel"=>"$_POST[TEL]",
				"comment1"=>"3",
				"cat"=>"$_POST[CAT]",
				"post_date"=>"".TIMESTAMP."",
				"enable_comment"=>"1");
		}
		$db->add_db(TB_TKK6,$__row_data);
		$db->closedb ();
}

		if ($__proxy['active']) {
			mo_proxy_audit($__proxy, 'proxy_leave_add', 'ขออนุญาตลาคลอดบุตร (' . (string)($_POST['DATE1'] ?? '') . ' - ' . (string)($_POST['DATE2'] ?? '') . ')');
		}
		$__done_lbl = ($__auto_leave_on && !empty($__route['target_label'])) ? htmlspecialchars((string)$__route['target_label'], ENT_QUOTES, 'UTF-8') : '';
		$__save_msg = $__proxy['active']
			? 'ได้ทำการบันทึกลาคลอดบุตรในนาม ผอ.เขต เรียบร้อยแล้ว'
			: ($__auto_leave_on
				? ('ได้ทำการบันทึก ตรวจสอบโดยระบบ (ปีงบประมาณ ' . htmlspecialchars((string)($__auto_yearla ?? ''), ENT_QUOTES, 'UTF-8') . ') และเสนอ ' . $__done_lbl . ' เรียบร้อยแล้ว')
				: 'ได้ทำการบันทึกและนำส่งเจ้าหน้าที่วันลาเรียบร้อยแล้ว');
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>" . $__save_msg . "</B></FONT><BR><BR>";
	$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=" . ($__proxy['active'] ? '?name=tkk6&file=from&op=tkk6_add&for_director=1' : ('?name=tkk6&file=sentline&op=tkk6_read&category=' . $arr['user']['id'])) . "\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk6_add"){
	//////////////////////////////////////////// กรณีเพิ่ม Form
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		if ($__proxy['active']) {
			$arr['user'] = $__proxy['director'];
			$_POST['CAT'] = $arr['user']['id'];
			$_POST['CATEGORY'] = $arr['user']['id'];
		}
	$res['working'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE id='".$arr['user']['working']."'  ");
	$arr['working'] = $db->fetch($res['working']);
$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE id='".$arr['user']['sangkad']."'  ");
	$arr['usersch'] = $db->fetch($res['usersch']);
	//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['yearla'] = $db->select_query("SELECT * FROM ".TB_YEARLA_CAT." ORDER BY id ");
		$arr['yearla'] = $db->fetch($res['yearla']);	
		if ($__proxy['active']) {
			mo_proxy_render_banner($__proxy, 'ลาคลอดบุตร');
		}
		?>
<script type="text/javascript" src="datepicker.js"></script>
<FORM NAME="myform" METHOD=POST ACTION="?name=tkk6&file=addbirth&op=tkk6_add&action=add<?=$__proxy['qs_amp'];?>" enctype="multipart/form-data" id="myform" onSubmit="return checkregis()">
<?php if ($__proxy['active']) { ?><input type="hidden" name="for_director" value="1"><?php } ?>
<tr><td width="100%" align="center"><font size="3" color="#FF0000"><B>บันทึกลาคลอดบุตรของ<?=$arr['user']['category_name'];?></B></font>
<BR><INPUT TYPE="hidden" NAME="YEARLA" VALUE="<?=$__auto_leave_on ? mo_tkk6_fiscal_year_be() : ($arr['yearla']['name'] ?? '');?>">
<table width="1000" height="300"> 
    <td width="330" height="22" align="right" valign="top"><strong>เขียนที่ :</strong></td>
     <td width="670" align="left" valign="top">
	<INPUT TYPE="text" NAME="ADDRESS" size="50"style="background-color:#FFFF99">
	</td>
  </tr>
  <tr> 
    <td height="22" align="right" valign="top"><strong>วันที่เขียน :</strong></td>
    <td align="left" valign="top">
	<input name="DATE" readonly value="<?=$_GET['dates'];?>"style="background-color:#FFFF99"> <IMG SRC="images/admin/dateselect.gif" BORDER="0" ALT="เลือกวันที่" onclick="displayDatePicker('DATE', false, 'ymd', '-');" align="absmiddle">
	<INPUT TYPE="hidden" NAME="TOPIC" size="30"   VALUE="ขอลาคลอดบุตร">
	<INPUT TYPE="hidden" NAME="NAME" size="30"   VALUE="<?=$arr['user']['category_name'];?>">
<?php 
					 if($arr['user']['level']==3){ 	  
?>
<INPUT TYPE="hidden" NAME="POSITION" size="30"VALUE="<?=$arr['user']['posit'];?>">
<INPUT TYPE="hidden" NAME="KOM" size="30"VALUE="<?=$arr['usersch']['name'];?>">
  <?php   }?>	 
 <?php 
					 if($arr['user']['level']>6){ 	  
?>
<INPUT TYPE="hidden" NAME="POSITION" size="30"VALUE="<?=$arr['user']['posit'];?>">
<INPUT TYPE="hidden" NAME="KOM" size="30"VALUE="<?=$arr['working']['category_name'];?>">
  <?php   }?>	
   <?php 
					 if(($arr['user']['level']==5)OR($arr['user']['level']==6)){ 	  
?>
<INPUT TYPE="hidden" NAME="POSITION" size="30"VALUE="<?=$arr['user']['posit'];?>">
<INPUT TYPE="hidden" NAME="KOM" size="30"VALUE="">
  <?php   }?>	 
	</td>
  </tr>
  <tr> 
    <td height="24" align="right" valign="top"><strong>ขอลาคลอดบุตรเนื่องจาก :</strong></td>
    <td align="left" valign="top">
	<input NAME="LA" type="hidden" id="rdo1" VALUE="คลอดบุตร" checked/>
<INPUT TYPE="text" NAME="REASON" size="50"  style="background-color:#FFFF99">
	</td>
  </tr>
  <tr> 
    <td height="24" align="right" valign="top"><strong>ตั้งแต่วันที่ :</strong></td>
    <td align="left" valign="top">
	<input name="DATE1" readonly value="<?=$_GET['dates'];?>"style="background-color:#FFFF99"> <IMG SRC="images/admin/dateselect.gif" BORDER="0" ALT="เลือกวันที่" onclick="displayDatePicker('DATE1', false, 'ymd', '-');" align="absmiddle">
	</td>
  </tr>
  <tr> 
    <td height="24" align="right" valign="top"><strong>ถึงวันที่ :</strong></td>
    <td align="left" valign="top">
	<input name="DATE2" readonly value="<?=$_GET['dates'];?>"style="background-color:#FFFF99"> <IMG SRC="images/admin/dateselect.gif" BORDER="0" ALT="เลือกวันที่" onclick="displayDatePicker('DATE2', false, 'ymd', '-');" align="absmiddle">
	</td>
  </tr>
  <tr> 
    <td height="24" align="right" valign="top"><strong>จำนวน :</strong></td>
    <td align="left" valign="top"> <input NAME="NUMPOI" type="text"size="20" OnKeyPress="return chkNumber(this)"style="background-color:#FFFF99"> วัน</td>
  </tr>
 
  <tr> 
    <td height="24" align="right" valign="top"><strong>ในระหว่างลาติดต่อข้าพเจ้าได้ที่ 
      : </strong></td>
    <td align="left" valign="top">
	<INPUT TYPE="text" NAME="SATANTI" size="50"  style="background-color:#FFFF99">
	</td>
  </tr>
  <tr> 
    <td height="24" align="right" valign="top"><strong>โทรศัพท์ :</strong></td>
    <td align="left" valign="top">
	<INPUT TYPE="text" NAME="TEL" size="25" OnKeyPress="return chkNumber(this)"style="background-color:#FFFF99">	
	</td>
  </tr>
<tr> 
    <td height="24" align="right" valign="top"><strong>ใบรับรองแพทย์ : </strong></td>
    <td align="left" valign="top">
<INPUT TYPE="hidden" NAME="CAT" VALUE="<?=$arr['user']['id'];?>" readonly style=\"color: #FF0000" >
	<INPUT TYPE="hidden" NAME="CATEGORY" VALUE="<?=$arr['user']['id'];?>" readonly style=\"color: #FF0000" >
	<input type="file" name="files1" maxlength ="50" size="35">
	</td>
  </tr>
  <tr> 
    <td height="24" colspan="2" align="right" valign="top"><div align="center">
	<INPUT TYPE="submit" value="นำส่งเจ้าหน้าที่วันลา" name="submit"></div></td>
  </tr>
  <tr> 
    <td height="24" colspan="2" align="right" valign="top"><div align="center"></div></td>
  </tr>
</table>
</FORM>

<?php 
	}else{
		//กรณีไม่ผ่าน
		echo  $PermissionFalse ;
	}
}
else  if($_GET['op'] == "tkk6_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไข Database Edit
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		if ($__proxy['active']) {
			$arr['user'] = $__proxy['director'];
			$_POST['CAT'] = $arr['user']['id'];
			$_POST['CATEGORY'] = $arr['user']['id'];
		}
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk6'] = $db->select_query("SELECT * FROM ".TB_TKK6." WHERE id='".$_GET['id']."' ");
		$arr['tkk6'] = $db->fetch($res['tkk6']);
		$db->closedb ();
		//require("includes/class.resizepic.php");
		//$FILE = $_FILES['FILE'];
		$FILES = $_FILES['files1'];
		if (!$_POST['CATEGORY'] OR !$_POST['COMMENT_A'] OR !$_POST['PRAPHET'] OR !$_POST['TOPIC'] OR !$_POST['KOM'] OR !$_POST['DETAIL']){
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
			@copy ($FILE['tmp_name'] , "tkk6icon/".$arr[tkk6][post_date].".jpg" );
			$original_image = "tkk6icon/".$arr[tkk6][post_date].".jpg" ;
			$desired_width = _Itkk6_W ;
			$desired_height = _Itkk6_H ;
			$image = new hft_image($original_image);
			$image->resize($desired_width, $desired_height, '0');
			$image->output_resized("tkk6icon/".$arr[tkk6][post_date].".jpg", "JPG");
*/		}
//echo $files1_name;
		if ($files1 != '' )
{
               if ( $upload=copy( $files1, DATA_DIR . "/tkk6/".TIMESTAMP."".$files1_name."")) {
                }else{
                        print "<center><font color='red'>เกิดความผิดพลาด ไม่สามารถ UpLoad ไฟล์ $files_name ได้</font></center><br>";
                }
if ($filess != '' )
{
               if ( $upload=copy( $filess, DATA_DIR . "/tkk6/".TIMESTAMP."".$filess_name."")) {
                }else{
                        print "<center><font color='red'>เกิดความผิดพลาด ไม่สามารถ UpLoad ไฟล์ $files_name ได้</font></center><br>";
                }
if ($filesu != '' )
{
               if ( $upload=copy( $filesu, DATA_DIR . "/tkk6/".TIMESTAMP."".$filesu_name."")) {
                }else{
                        print "<center><font color='red'>เกิดความผิดพลาด ไม่สามารถ UpLoad ไฟล์ $fileu_name ได้</font></center><br>";
                }
if ($fileso != '' )
{
               if ( $upload=copy( $fileso, DATA_DIR . "/tkk6/".TIMESTAMP."".$fileso_name."")) {
                }else{
                        print "<center><font color='red'>เกิดความผิดพลาด ไม่สามารถ UpLoad ไฟล์ $fileu_name ได้</font></center><br>";
                }
}
}
}

		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK6,array(
			"category"=>"$_POST[CATEGORY]",
			"kom"=>"$_POST[KOM]",
			"topic"=>"$_POST[TOPIC]",
			"praphet"=>"$_POST[PRAPHET]",
			"namecom"=>"$_POST[NAMECOM]",
			"comment_a"=>"$_POST[COMMENT_A]",
			"laysen"=>"$_POST[LAYSEN]",
			"postedit"=>"$_POST[POSTEDIT]",
			"postedit_2"=>"12",
			"post_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1",
			"full_text"=>"$files1_name",
			"full_texts"=>"$filess_name",
			"full_textu"=>"$filesu_name",
			"full_texto"=>"$fileso_name"
		)," id=$_GET[id] ");
		$db->closedb ();

} else {
		//ทำการแก้ไขข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK6,array(
			"category"=>"$_POST[CATEGORY]",
			"kom"=>"$_POST[KOM]",
			"topic"=>"$_POST[TOPIC]",
			"namecom"=>"$_POST[NAMECOM]",
			"praphet"=>"$_POST[PRAPHET]",
			"comment_a"=>"$_POST[COMMENT_A]",
			"laysen"=>"$_POST[LAYSEN]",
			"postedit"=>"$_POST[POSTEDIT]",
			"postedit_2"=>"12",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();
}
	//ทำการสร้างไฟล์ text ของข่าวสาร
		$Filename = $arr['tkk6']['post_date'].".txt";
		$txt_name = "tkk6data/".$Filename."";
		$txt_open = @fopen("$txt_name", "w");
		is_resource($txt_open) && @fwrite($txt_open, "".$_POST['DETAIL']."");
		if (is_resource($txt_open)) @fclose($txt_open);
		
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการแก้ไข เรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=tkk6&category=".$arr['user']['id']."\"><B>กลับหน้าหลักเอกสาร</B></A>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=tkk6&op=tkk6_read&category=".$arr['user']['id']."\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk6_edit"){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk6'] = $db->select_query("SELECT * FROM ".TB_TKK6." WHERE id='".$_GET['id']."' ");
		$arr['tkk6'] = $db->fetch($res['tkk6']);
		$db->closedb ();

		
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		if ($__proxy['active']) {
			$arr['user'] = $__proxy['director'];
			$_POST['CAT'] = $arr['user']['id'];
			$_POST['CATEGORY'] = $arr['user']['id'];
		}
		?>

<FORM NAME="myform" METHOD=POST ACTION="?name=tkk6&file=add&op=tkk6_edit&action=edit&id=<?=$_GET['id'];?>" enctype="multipart/form-data">
<font color="#0000FF" size="2" face="MS Sans Serif"><B>เลือกเสนอหนังสือถึง :</B><BR></FONT>
<SELECT NAME="CATEGORY"><option></option>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['od_one'] = $db->select_query("SELECT * FROM ".TB_TKK6_CAT." WHERE od_one='7' ");
while ($arr['od_one'] = $db->fetch($res['od_one'])){
	   echo "<option value=\"".$arr['od_one']['id']."\"";
	   echo ">".$arr['od_one']['category_name']."</option>";
}
$db->closedb ();
?>
</SELECT>	<BR><BR>
<font color="#0000FF" size="2" face="MS Sans Serif"><B>ปฏิบัติหน้าที่
<br><INPUT TYPE="checkbox" NAME="COMMENT_A" VALUE="3" >
    หน.งาน 
	<INPUT TYPE="checkbox" NAME="COMMENT_A" VALUE="5" >
    รอง ผอ. ร.ร.
      <INPUT TYPE="checkbox" NAME="COMMENT_A" VALUE="6" >
    ผอ.ร.ร.</B></font>
<BR><BR>
<font color="#0000FF" size="2" face="MS Sans Serif"><B>ประเภท:</B></font><BR>
<INPUT TYPE="radio" NAME="PRAPHET" VALUE="1">
          <img src="myoffice/1.png" width="18" height="18">  
<INPUT TYPE="radio" NAME="PRAPHET" VALUE="2">
          <img src="myoffice/2.png" width="18" height="18">
<INPUT TYPE="radio" NAME="PRAPHET" VALUE="3">
          <img src="myoffice/3.png" width="18" height="18">
<table width="750" border="0" cellspacing="0" cellpadding="0">
 <tr> 
    <td width="750"><B><FONT COLOR="#000000" size=2></FONT></B><br><br><IMG SRC="images/crut.jpg">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<B><FONT COLOR="#000000" size=4>บันทึกข้อความ</FONT></B></td>
  </tr>
  <tr> 
    <td ><br><B><FONT COLOR="#000000" size=2>ส่วนราชการ <INPUT TYPE="text" NAME="KOM" size="40" VALUE="<?=$arr['tkk6']['kom'];?>" <?=WEB_TITLE;?></FONT></B><br><br><FONT COLOR="#000000" size=2>ที่..............................................................................วันที่ .............................................................</FONT></B><br><br><B><FONT COLOR="#000000" size=2></FONT></B>
	<B>เรื่อง:</B>
<INPUT TYPE="text" NAME="TOPIC" size="80" VALUE="<?=$arr['tkk6']['topic'];?>" ><hr />					
<B>รายละเอียด :</B><BR>

	  <tr> 
      <td colspan="4"><div align="center"><br>
	<INPUT TYPE="hidden" NAME="POSTEDIT" VALUE="0" readonly style=\"color: #FF0000"><br>
	<INPUT TYPE="hidden" NAME="LAYSEN" VALUE="<?=$arr['user']['id'];?>" readonly style=\"color: #FF0000"><IMG SRC="laysen/<?=$arr['user']['id'];?>.jpg"><br>
	<INPUT TYPE="hidden" NAME="POSTED" VALUE="<?=$arr['user']['name'];?>" readonly style=\"color: #FF0000">
<br><font face="MS Sans serif" ><b>ไฟล์แนบ 1  : <input type="file" name="files1" maxlength ="50" size="50"><font face="MS Sans serif"><br>
<br><font face="MS Sans serif" ><b>ไฟล์แนบ 2 : <input type="file" name="filess" maxlength ="50" size="50"><font face="MS Sans serif"><br>
<br><font face="MS Sans serif" ><b>ไฟล์แนบ 3 : <input type="file" name="filesu" maxlength ="50" size="50"><font face="MS Sans serif"><br>
<br><font face="MS Sans serif" ><b>ไฟล์แนบ 4  : <input type="file" name="fileso" maxlength ="50" size="50"><font face="MS Sans serif"><br>
	<INPUT TYPE="submit" value=" บันทึกแก้ไข" name="submit"> <INPUT TYPE="reset" value=" เคลีย " name="reset">
	</div></td>
    </tr></td>
  </tr>
  </table>
</FORM>
<?php 
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk6_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevel($_SESSION['user_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['tkk6'] = $db->select_query("SELECT * FROM ".TB_TKK6." WHERE id='".$value."' ");
			$arr['tkk6'] = $db->fetch($res['tkk6']);
			$db->del(TB_TKK6," id='".$value."' "); 

			@unlink("tkk6data/".$arr['tkk6']['post_date'].".txt");
			@unlink(DATA_DIR . "/tkk6/".$arr['tkk6']['full_text']);
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=user&file=tkk6\"><B>กลับหน้า จัดการ</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk6_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLevel($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$db->del(TB_TKK6," id='".$_GET[id]."' ");
			$res['tkk6'] = $db->select_query("SELECT * FROM ".TB_TKK6." WHERE id='".$_GET['id']."' ");
			$arr['tkk6'] = $db->fetch($res['tkk6']);
			$db->del(TB_TKK6," id='".$_GET['id']."' "); 

			@unlink("tkk6data/".$arr['tkk6']['post_date'].".txt");
			@unlink(DATA_DIR . "/tkk6/".$arr['tkk6']['full_text']);
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=user&file=tkk6\"><B>กลับหน้า จัดการขุมความรู้</B></A>";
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