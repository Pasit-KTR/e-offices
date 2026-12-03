<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
require_once('includes/director_proxy.in.php');
$__proxy = mo_proxy_resolve_actor($db);
if ($__proxy['requested'] && !$__proxy['active']) {
	mo_proxy_render_banner($__proxy, 'ไปราชการ');
	return;
}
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
<script type="text/javascript">
function myoffice1(val, group_num)
{
	if(val==true)
	{
		document.getElementById("group1"+group_num+"").style.display="";
	}
	else
	{
		document.getElementById("group1"+group_num+"").style.display="none";
	}
}
</script>
<script type="text/javascript">
    function checkall(formname,checkname,thestate){
      var el_collection=eval("document.forms."+formname+"."+checkname)
      for (c=0;c<el_collection.length;c++)
      el_collection[c].checked=thestate
    }
</script>
<script language="JavaScript">
//******************************************
function checkregis() {

	if(document.myform.RACHAKAN.value=="") {
		alert("กรุณาเลือกไปราชเพื่อ") ;
		document.myform.RACHAKAN.select() ;
		return false ;
	}

	if(document.myform.NA.value=="") {
		alert("กรุณากรอกสถานที่") ;
		document.myform.NA.select() ;
		return false ;
	}
	if(document.myform.DATE.value=="") {
		alert("กรุณากรอกวันเดือนปี") ;
		document.myform.DATE.select() ;
		return false ;
	}
	if(document.myform.DATE1.value=="") {
		alert("กรุณากรอกวันเดือนปี") ;
		document.myform.DATE1.select() ;
		return false ;
	}
	if(document.myform.DAY3.value=="") {
		alert("กรุณากรอกจำนวน") ;
		document.myform.DAY3.select() ;
		return false ;
	}
	if(document.myform.rdo1.checked == false && document.myform.rdo2.checked == false && document.myform.rdo3.checked == false && document.myform.rdo4.checked == false && document.myform.rdo5.checked == false && document.myform.rdo6.checked == false && document.myform.rdo7.checked == false && document.myform.rdo8.checked == false)   
	{        
		alert('กรุณาเลือกพาหนะ ');       
		return false;    
	}    
	if(document.myform.chk1.checked == false && document.myform.chk2.checked == false )   
	{        
		alert('กรุณาเลือกความประสงค์ ');       
		return false;    
	}    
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
	<TABLE cellSpacing=0 cellPadding=0 width="100%" height=500 border=0>
      <TBODY>
        <TR>
          <TD align=center vAlign=top>
		  <font size="3" color="#FF0000"><B>บันทึกการขออนุญาตไปราชการ</B></font>
<BR>
			<TABLE width="850" align=center cellSpacing=0 cellPadding=0 background="images/124.jpg" border=0>
			<TR>
					<TD>

<?php
$op = isset($_GET['op']) ? $_GET['op'] : '';
$action = isset($_GET['action']) ? $_GET['action'] : '';

if($op == "approval_add" AND $action == "add"){
	//////////////////////////////////////////// กรณีเพิ่ม Database
	if(CheckLevelUser($_SESSION['user_user'],$op)){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		if ($__proxy['active']) {
			$arr['user'] = $__proxy['director'];
			$_POST['CAT'] = $arr['user']['id'];
			$_POST['CATEGORY'] = $arr['user']['id'];
			$_POST['NAME'] = $arr['user']['category_name'];
			$_POST['WORKING'] = $arr['user']['working'];
			$_POST['STATUS'] = $arr['user']['status'];
		}

		if ((!isset($_POST['CATEGORY']) || !$_POST['CATEGORY']) OR (!isset($_POST['TOPIC']) || !$_POST['TOPIC'])){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}
		mo_require_valid_date_range($_POST['DATE'] ?? '', $_POST['DATE1'] ?? '', $_POST['DAY3'] ?? null);

		$new1_upload = "";
		$new2_upload = "";

		//======================================================== BEGIN ===== UPLOAD 1 ============
		if(isset($_FILES["files1"]["tmp_name"]) && $_FILES["files1"]["tmp_name"] != "")
		{
			$upload = $_FILES["files1"]["tmp_name"];
			$upload_file = $_FILES["files1"]["type"];
			require 'includes/gen_file_name.php';
			$upload_time=$gen_file_name;

			if (( $upload_file!="application/pdf" ) AND ($upload_file!="application/msword") AND ($upload_file!="application/vnd.ms-excel") AND ($upload_file!="application/vnd.openxmlformats-officedocument.wordprocessingml.document") AND ($upload_file!="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet") AND ($upload_file!="application/x-zip-compressed") AND ($upload_file!="application/octet-stream")){
				echo "<script language='javascript'>" ;
				echo "alert('กรุณาใช้ไฟล์ .pdf .doc .xls .zip ')" ;
				echo "</script>" ;
				echo "<script language='javascript'>javascript:history.back()</script>";
				exit();
			}

			if( $upload_file == "application/pdf" ) { $filename = $upload_name.".pdf"; }
			if( $upload_file == "application/msword" ) { $filename = $upload_name.".doc"; }
			if( $upload_file == "application/vnd.openxmlformats-officedocument.wordprocessingml.document" ) { $filename = $upload_name.".docx"; }
			if( $upload_file == "application/vnd.ms-excel" ) { $filename = $upload_name.".xls"; }
			if( $upload_file == "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" ) { $filename = $upload_name.".xlsx"; }
			if( $upload_file == "application/x-zip-compressed" ) { $filename = $upload_name.".zip"; }
			if( $upload_file == "application/octet-stream" ) { $filename = $upload_name.".rar"; }

			$new1_upload = $upload_time.$filename;
			copy($_FILES["files1"]["tmp_name"], DATA_DIR."/approval/$new1_upload");		
		}

		//======================================================== BEGIN ===== UPLOAD 2 ============
		if(isset($_FILES["files2"]["tmp_name"]) && $_FILES["files2"]["tmp_name"] != "")
		{
			$upload = $_FILES["files2"]["tmp_name"];
			$upload_file = $_FILES["files2"]["type"];
			require 'includes/gen_file_name.php';
			$upload_time=$gen_file_name;

			if (( $upload_file!="application/pdf" ) AND ($upload_file!="application/msword") AND ($upload_file!="application/vnd.ms-excel") AND ($upload_file!="application/vnd.openxmlformats-officedocument.wordprocessingml.document") AND ($upload_file!="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet") AND ($upload_file!="application/x-zip-compressed") AND ($upload_file!="application/octet-stream")){
				echo "<script language='javascript'>" ;
				echo "alert('กรุณาใช้ไฟล์ .pdf .doc .xls .zip ')" ;
				echo "</script>" ;
				echo "<script language='javascript'>javascript:history.back()</script>";
				exit();
			}

			if( $upload_file == "application/pdf" ) { $filename = $upload_name.".pdf"; }
			if( $upload_file == "application/msword" ) { $filename = $upload_name.".doc"; }
			if( $upload_file == "application/vnd.openxmlformats-officedocument.wordprocessingml.document" ) { $filename = $upload_name.".docx"; }
			if( $upload_file == "application/vnd.ms-excel" ) { $filename = $upload_name.".xls"; }
			if( $upload_file == "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" ) { $filename = $upload_name.".xlsx"; }
			if( $upload_file == "application/x-zip-compressed" ) { $filename = $upload_name.".zip"; }
			if( $upload_file == "application/octet-stream" ) { $filename = $upload_name.".rar"; }

			$new2_upload = $upload_time.$filename;
			copy($_FILES["files2"]["tmp_name"], DATA_DIR."/approval/$new2_upload");		
		}	

		//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$person_data = (isset($_POST['PERSON']) && is_array($_POST['PERSON'])) ? ",".implode(",", $_POST['PERSON'])."," : ",,";
		
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->add_db(TB_APPROVAL,array(
			"category"=> isset($_POST['CATEGORY']) ? $_POST['CATEGORY'] : "",
			"year"=> isset($_POST['YEAR']) ? $_POST['YEAR'] : "",
			"topic"=> isset($_POST['TOPIC']) ? $_POST['TOPIC'] : "",
			"person"=> $person_data,
			"name"=> isset($_POST['NAME']) ? $_POST['NAME'] : "",
			"working"=> isset($_POST['WORKING']) ? $_POST['WORKING'] : "",
			"rachakan"=> isset($_POST['RACHAKAN']) ? $_POST['RACHAKAN'] : "",
			"na"=> isset($_POST['NA']) ? $_POST['NA'] : "",
			"date"=> isset($_POST['DATE']) ? $_POST['DATE'] : "",
			"date1"=> isset($_POST['DATE1']) ? $_POST['DATE1'] : "",
			"day3"=> isset($_POST['DAY3']) ? $_POST['DAY3'] : "",
			"pahana"=> isset($_POST['PAHANA']) ? $_POST['PAHANA'] : "",
			"ao"=> isset($_POST['AO']) ? $_POST['AO'] : "",
			"money"=> isset($_POST['MONEY']) ? $_POST['MONEY'] : "",
			"praman"=> isset($_POST['PRAMAN']) ? $_POST['PRAMAN'] : "",
			"ao2"=> isset($_POST['AO2']) ? $_POST['AO2'] : "",
			"tabain"=> isset($_POST['TABAIN']) ? $_POST['TABAIN'] : "",
			"comment"=> "รอเสนอแฟ้ม",
			"edit"=> "15",
			"status"=> isset($_POST['STATUS']) ? $_POST['STATUS'] : "",
			"cat"=> isset($_POST['CAT']) ? $_POST['CAT'] : "",
			"post_date"=> "".TIMESTAMP."",
			"enable_comment"=> "1",
			"full_text"=> $new1_upload,
			"full_texts"=> $new2_upload
		));
		$db->closedb ();

		if ($__proxy['active']) {
			mo_proxy_audit($__proxy, 'proxy_approval_add', 'ขออนุมัติไปราชการ: ' . (string)($_POST['RACHAKAN'] ?? ''));
		}

		$ProcessOutput = "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>" . ($__proxy['active'] ? 'ได้ทำการบันทึกขออนุมัติไปราชการในนาม ผอ.เขต เรียบร้อยแล้ว' : 'ได้ทำการเพิ่ม เข้าสู่ระบบเรียบร้อยแล้ว') . "</B></FONT><BR><BR>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=" . ($__proxy['active'] ? 'index.php' : ('?name=approval&op=approval_read&category=' . $arr['user']['id'])) . "\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($op == "approval_add"){
	//////////////////////////////////////////// กรณีเพิ่ม Form
	if(CheckLevelUser($_SESSION['user_user'],$op)){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		if ($__proxy['active']) {
			$arr['user'] = $__proxy['director'];
			$_POST['CAT'] = $arr['user']['id'];
			$_POST['CATEGORY'] = $arr['user']['id'];
			$_POST['NAME'] = $arr['user']['category_name'];
			$_POST['WORKING'] = $arr['user']['working'];
			$_POST['STATUS'] = $arr['user']['status'];
		}

		$res['year'] = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." ORDER BY id DESC LIMIT 1");
		$arr['year'] = $db->fetch($res['year']);
		
		$year_val = isset($arr['year']['name']) ? $arr['year']['name'] : '';
		$status_val = isset($arr['user']['status']) ? $arr['user']['status'] : '';
		$working_val = isset($arr['user']['working']) ? $arr['user']['working'] : '';
		$cat_name_val = isset($arr['user']['category_name']) ? $arr['user']['category_name'] : '';
		$user_id_val = isset($arr['user']['id']) ? $arr['user']['id'] : '';
		$dates_val = isset($_GET['dates']) ? $_GET['dates'] : '';
		if ($__proxy['active']) {
			mo_proxy_render_banner($__proxy, 'ไปราชการ');
		}
		?>
<script type="text/javascript" src="datepicker.js"></script>
<FORM NAME="myform" METHOD=POST ACTION="?name=approval&file=add&op=approval_add&action=add<?=$__proxy['qs_amp'];?>" enctype="multipart/form-data" id="myform" onSubmit="return checkregis()">
<?php if ($__proxy['active']) { ?><input type="hidden" name="for_director" value="1"><?php } ?>
<table width="100%" border="0" cellspacing="0" cellpadding="0" background="images/1234.jpg">
  <tr> 
    <td width="100%" align="right">
<INPUT TYPE="hidden" NAME="YEAR" size="80" VALUE="<?php echo $year_val; ?>" >
<INPUT TYPE="hidden" NAME="STATUS" size="30" VALUE="<?php echo $status_val; ?>"  >
<INPUT TYPE="hidden" NAME="WORKING" size="30" VALUE="<?php echo $working_val; ?>"  >
<INPUT TYPE="hidden" NAME="NAME" size="50" VALUE="<?php echo $cat_name_val; ?>">
<INPUT TYPE="hidden" NAME="CAT" size="50" VALUE="<?php echo $user_id_val; ?>">
<INPUT TYPE="hidden" NAME="TOPIC" size="60" VALUE="ขออนุมัติไปราชการ" style="background-color:#FFFF99">
<table width="900" height="524">
  <tr> 
    <td height="24" align="right" valign="top"><B>ข้าพเจ้าพร้อมด้วย :</B></td>
    <td align="left" valign="top">
<input type="checkbox" name="" id="chk4" onclick="myoffice(this.checked, '0')" /><font color=red><b>เลือกบุคลากรที่ไปราชการด้วย</b></font>
<div id="group0" style="display:none;">
<input type="hidden" name="PERSON[]" value="0" checked>
<TABLE width=500 align="left" border=0 cellPadding=0 cellSpacing=0>
<tr>
<td>
<?php
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['category'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE status='1' or status='2' ORDER by id ");
		while ($arr['category'] = $db->fetch($res['category'])){
?>
<font color=blue><B><u><input type="checkbox" onclick="myoffice(this.checked, '<?php echo $arr['category']['id']; ?>')" /><?php echo $arr['category']['category_name']; ?></u></B></font><BR>

<div id="group<?php echo $arr['category']['id']; ?>" style="display:none;">
<a href="javascript:checkall('myform','v<?php echo $arr['category']['id']; ?>',true)">เลือกทั้งหมด</a>  &nbsp;&nbsp;
<a href="javascript:checkall('myform','v<?php echo $arr['category']['id']; ?>',false)">เอาออกทั้งหมด</a> <BR>
<TABLE WIDTH="500" align="center" bgcolor="#FFFFcd" border=0 cellspacing="0" cellpadding="0">
<TR>
<?php
$count = 0;
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE working='".$arr['category']['id']."' and status='1' ORDER BY id ");
while ($arr['user'] = $db->fetch($res['user'])){
    if ($count > 0 && ($count % 2) == 0) {
        echo "</TR><TR>";
    }
?>
	<td width="50%" valign="top">
		<input type="checkbox" name="PERSON[]" id="v<?php echo $arr['category']['id']; ?>" value="<?php echo $arr['user']['id']; ?>"><b> <?php echo $arr['user']['category_name']; ?></b>
	</td>
<?php
    $count++;
}
if ($count % 2 != 0) {
    echo "<td width='50%'>&nbsp;</td>";
}
?>
</TR>
</TABLE>
</div>
<?php
}
?>

</TD>
</TR>
</TABLE>
</div>
	</td>
  </tr>
  <tr> 
    <td height="24" align="right" valign="top"><B>ขออนุญาตไปราชการเพื่อ :</B></td>
    <td align="left" valign="top"><INPUT TYPE="text" NAME="RACHAKAN" size="60" style="background-color:#FFFF99"></td>
  </tr>
  <tr> 
    <td height="24" align="right" valign="top"><B>ณ :</B></td>
    <td align="left" valign="top"><INPUT TYPE="text" NAME="NA" size="60" style="background-color:#FFFF99"></td>
  </tr>
  <tr> 
    <td height="24" align="right" valign="top"><B>ตั้งแต่วันที่ :</B></td>
    <td align="left" valign="top"><input name="DATE" readonly value="<?php echo $dates_val; ?>" style="background-color:#FFFF99"> <IMG SRC="images/admin/dateselect.gif" BORDER="0" ALT="เลือกวันที่" onclick="displayDatePicker('DATE', false, 'ymd', '-');" align="absmiddle"></td>
  </tr>
<tr> 
    <td height="24" align="right" valign="top"><B>ถึงวันที่ :</B></td>
    <td align="left" valign="top"><input name="DATE1" readonly value="<?php echo $dates_val; ?>" style="background-color:#FFFF99"> <IMG SRC="images/admin/dateselect.gif" BORDER="0" ALT="เลือกวันที่" onclick="displayDatePicker('DATE1', false, 'ymd', '-');" align="absmiddle">   </td>
  </tr>
  <tr> 
    <td height="24" align="right" valign="top"><B>มีกำหนด :</B></td>
    <td align="left" valign="top"><INPUT TYPE="text" NAME="DAY3" size="20" style="background-color:#FFFF99" OnKeyPress="return chkNumber(this)"> วัน</td>
  </tr>
  <tr> 
    <td height="24" align="right" valign="top"> <B>ในการเดินทางครั้งนี้ไปราชการครั้งนี้ <BR>
      ข้าพเจ้าขออนุญาตไปราชการโดยยานพาหนะ :</B></td>
    <td align="left" valign="top"> <INPUT TYPE="radio" id="rdo1" NAME="PAHANA" size="40" VALUE="เครื่องบิน" style="background-color:#FFFF99">เครื่องบิน
 &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; <INPUT TYPE="radio" id="rdo2" NAME="PAHANA" size="40" VALUE="เรือ" style="background-color:#FFFF99">เรือ
<BR> <INPUT TYPE="radio" id="rdo4" NAME="PAHANA" size="40" VALUE="รถไฟ" style="background-color:#FFFF99">รถไฟ
 &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<INPUT TYPE="radio" id="rdo5" NAME="PAHANA" size="40" VALUE="รถยนต์โดยสารประจำทาง" style="background-color:#FFFF99">รถยนต์โดยสารประจำทาง  
 <BR>
<INPUT TYPE="radio" id="rdo3" NAME="PAHANA" size="40" VALUE="รถยนต์ส่วนกลาง หมายเลขทะเบียน" style="background-color:#FFFF99">รถยนต์ส่วนกลาง<font color=red>**</font> 
<BR>
 <INPUT TYPE="radio" NAME="PAHANA" id="rdo6" size="10" VALUE="รถยนต์ส่วนบุคคล หมายเลขทะเบียน" style="background-color:#FFFF99">รถยนต์ส่วนบุคคล<font color=red>**</font>  
  &nbsp;&nbsp;&nbsp;&nbsp; &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;หมายเลขทะเบียน<font color=red>**</font> <INPUT TYPE="text" NAME="TABAIN" size="15" style="background-color:#FFFF99">
 <BR>
 <INPUT TYPE="radio" id="rdo7" NAME="PAHANA" size="10" VALUE="รถจักรยานยนต์ส่วนบุคคล หมายเลขทะเบียน" style="background-color:#FFFF99">
 รถจักรยานยนต์ส่วนบุคคล<font color=red>**</font>  
 <BR>
 อื่นๆ   <INPUT TYPE="text" NAME="AO" size="55" style="background-color:#FFFF99"><FONT COLOR=RED>**ระบุพาหนะ</FONT></td>
  </tr>
  <tr> 
    <td height="24" align="right" valign="top"><B>และมีความประสงค์ :</B></td>
    <td align="left" valign="top"><INPUT TYPE="radio" id="chk1" NAME="MONEY" size="40" VALUE="ไม่ขอเบิก" style="background-color:#FFFF99">ไม่ขอเบิก ค่าใช้จ่ายในการเดินทางไปราชการ
 <BR>
 <INPUT TYPE="radio" id="chk2" NAME="MONEY" size="40" VALUE="ขอเบิก" style="background-color:#FFFF99">ขอเบิก ค่าใช้จ่ายในการเดินทางไปราชการ</td>
  </tr>
  <tr> 
    <td height="24" align="right" valign="top"></td>
    <td align="left" valign="top">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; <INPUT TYPE="radio" NAME="PRAMAN" size="40" VALUE="จากงบประมาณสำนักงาน" style="background-color:#FFFF99">งบประมาณสำนักงาน
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; <INPUT TYPE="radio" NAME="PRAMAN" size="40" VALUE="จากงบประมาณโครงการ" style="background-color:#FFFF99">งบประมาณโครงการ
 <BR>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; <INPUT TYPE="radio" NAME="PRAMAN" size="40" VALUE="จากหน่วยงานผู้จัด" style="background-color:#FFFF99">หน่วยงานผู้จัด
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; อื่นๆ   <INPUT TYPE="text" NAME="AO2" size="15" style="background-color:#FFFF99"></td>
  </tr>
  <tr> 
    <td height="24" colspan="2" align="right" valign="top"><div align="center">
	<?php
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		if ($__proxy['active']) {
			$arr['user'] = $__proxy['director'];
			$_POST['CAT'] = $arr['user']['id'];
			$_POST['CATEGORY'] = $arr['user']['id'];
			$_POST['NAME'] = $arr['user']['category_name'];
			$_POST['WORKING'] = $arr['user']['working'];
			$_POST['STATUS'] = $arr['user']['status'];
		}
		$user_id_val2 = isset($arr['user']['id']) ? $arr['user']['id'] : '';
?>
 <table width="100%" border="0" cellspacing="0" cellpadding="0">
	  <tr> 
      <td colspan="4"><div align="center">
<INPUT TYPE="hidden" NAME="CATEGORY" VALUE="<?php echo $user_id_val2; ?>" readonly style="color: #FF0000;" >
<br>
<font face="MS Sans serif" ><b>ไฟล์แนบ 1 : <input type="file" name="files1" maxlength ="50" size="50"><font face="MS Sans serif">
<br>
<br>
<font face="MS Sans serif" ><b>ไฟล์แนบ  2  : <input type="file" name="files2" maxlength ="50" size="50"><font face="MS Sans serif">
<br><br>
<INPUT TYPE="submit" value="บันทึกเอกสาร" name="submit" style="background-color:#FFFF99"> <INPUT TYPE="reset" value=" เคลีย " name="reset" style="background-color:#FFFF99">
	</div></td>
    </tr>
  </table>
	</div></td>
  </tr>
</table>

</FORM>
<?php
	}else{
		echo $PermissionFalse ;
	}
}
else if($op == "approval_del" AND $action == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevel($_SESSION['user_user'],$op)){
		if (isset($_POST['list']) && is_array($_POST['list'])) {
			foreach ($_POST['list'] as $key => $value) {
				$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
				$res['approval'] = $db->select_query("SELECT * FROM ".TB_APPROVAL." WHERE id='".intval($value)."' ");
				$arr['approval'] = $db->fetch($res['approval']);
				$db->del(TB_APPROVAL," id='".intval($value)."' "); 

				@unlink("approvaldata/".$arr['approval']['post_date'].".txt");
				@unlink("approvalicon/".$arr['approval']['post_date'].".jpg");
				@unlink("approval/".$arr['approval']['full_text']);
				$db->closedb ();
			}
		}
		$ProcessOutput = "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=user&file=approval\"><B>กลับหน้า จัดการ</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($op == "approval_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLevel($_SESSION['user_user'],$op)){
		$get_id = isset($_GET['id']) ? $_GET['id'] : 0;
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['approval'] = $db->select_query("SELECT * FROM ".TB_APPROVAL." WHERE id='".intval($get_id)."' ");
		$arr['approval'] = $db->fetch($res['approval']);
		$db->del(TB_APPROVAL," id='".intval($get_id)."' "); 

		@unlink("approvaldata/".$arr['approval']['post_date'].".txt");
		@unlink("approvalicon/".$arr['approval']['post_date'].".jpg");
		@unlink("approval/".$arr['approval']['full_text']);
		$db->closedb ();
		$ProcessOutput = "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=user&file=approval\"><B>กลับหน้า จัดการขุมความรู้</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
?>
					</TD>
				</TR>
			</TABLE>
			<BR><BR>
		  </TD>
        </TR>
      </TBODY>
    </TABLE>