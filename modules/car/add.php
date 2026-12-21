<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
require_once('includes/director_proxy.in.php');
$__proxy = mo_proxy_resolve_actor($db);
if ($__proxy['requested'] && !$__proxy['active']) {
	mo_proxy_render_banner($__proxy, 'จองรถยนต์');
	return;
}
?>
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
<script language="JavaScript">

//******************************************
function checkregis() {
 
if(document.myform.DATE.value=="") {
alert("กรุณาเลือกวันเดือนปีที่เขียน") ;
document.myform.DATE.focus() ;
return false ;
}

if(document.myform.TOPIC.value=="") {
alert("กรุณารายการ") ;
document.myform.TOPIC.focus() ;
return false ;
}
if(document.myform.NA.value=="") {
alert("กรุณาสถานที่") ;
document.myform.NA.focus() ;
return false ;
}
if(document.myform.NUM.value=="") {
alert("กรุณาจำนวน") ;
document.myform.NUM.focus() ;
return false ;
}
if(document.myform.DATE1.value=="") {
alert("กรุณาเลือกวันเดือนปีที่ลา") ;
document.myform.DATE1.focus() ;
return false ;
}
if(document.myform.TIME1.value=="") {
alert("กรุณาจำนวนเวลาไป") ;
document.myform.TIME1.focus() ;
return false ;
}
if(document.myform.DATE2.value=="") {
alert("กรุณาเลือกวันเดือนปีที่ลา") ;
document.myform.DATE2.focus() ;
return false ;
}

if(document.myform.TIME2.value=="") {
alert("กรุณาจำนวนเวลากลับ") ;
document.myform.TIME2.focus() ;
return false ;
}
if(document.myform.SUMDAY.value=="") {
alert("กรุณาจำนวนวัน") ;
document.myform.SUMDAY.focus() ;
return false ;
}

//********************************************
}
</script>
<script language="javascript">
function IsNumeric(sText,obj)
{
    var ValidChars = "0123456789.";
   var IsNumber=true;
   var Char;
   for (i = 0; i < sText.length && IsNumber == true; i++) 
      { 
      Char = sText.charAt(i); 
      if (ValidChars.indexOf(Char) == -1) 
         {
         IsNumber = false;
         }
      }
        if(IsNumber==false){
            alert("โปรดใช้ตัวเลขอารบิกครับ");
            obj.value=sText.substr(0,sText.length-1);
        }
   }
</script>
	<TABLE cellSpacing=0 cellPadding=0 width=100% height=500 border=0 >
      <TBODY>
        <TR>
          <TD vAlign=top>
		  <!-- user -->
				<TABLE width="100%" align=center cellSpacing=0 cellPadding=0 border=0 >				

<?php 
 if($_GET['op'] == "car_add" AND $_GET['action'] == "add"){
	//////////////////////////////////////////// กรณีเพิ่ม Database
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		if ($__proxy['active']) {
			$arr['user'] = $__proxy['director'];
			$_POST['CAT'] = $arr['user']['id'];
			$_POST['CATEGORY'] = 'CAR_POOL';
		}
		$__car_comment1 = $__proxy['active'] ? '3' : 'A';
			$FILE = $_FILES['files1'];
		if (!$_POST['CATEGORY']){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วนหรือขนาดไฟล์เกิน 1 mb')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
	}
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
			
copy($_FILES["files1"]["tmp_name"], DATA_DIR."/car/$new1_upload");		

//==========================================================================================
//======================================================== END ======= UPLOAD 1 ============
//==========================================================================================

//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->add_db(TB_CAR,array(
			"year"=>"$_POST[YEAR]",
			"category"=>"$_POST[CATEGORY]",
			"date"=>"$_POST[DATE]",
			"name"=>"$_POST[NAME]",
			"position"=>"$_POST[POSITION]",
			"kom"=>"$_POST[KOM]",
			"person"=>"$_POST[PERSON]",
			"topic"=>"$_POST[TOPIC]",
			"na"=>"$_POST[NA]",
			"num"=>"$_POST[NUM]",
			"date1"=>"$_POST[DATE1]",
			"time1"=>"$_POST[TIME1]",
			"date2"=>"$_POST[DATE2]",
			"time2"=>"$_POST[TIME2]",
			"sumday"=>"$_POST[SUMDAY]",
			"tabain"=>"$_POST[TABAIN]",
			"driver"=>"$_POST[DRIVER]",
			"pay"=>"$_POST[PAY]",
			"reson"=>"$_POST[RESON]",
			"laysen2"=>"$_POST[LAYSEN2]",
			"laysen3"=>"$_POST[LAYSEN3]",
			"cat"=>"$_POST[CAT]",
			"comment1"=>"$__car_comment1",
			"status"=>"$_POST[STATUS]",
			"post_date"=>"".TIMESTAMP."",
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1",
			"namecom"=>"$_POST[NAMECOM]",
			"full_text"=>"$new1_upload"));
		$db->closedb ();
} else {
			//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->add_db(TB_CAR,array(
			"year"=>"$_POST[YEAR]",
			"category"=>"$_POST[CATEGORY]",
			"date"=>"$_POST[DATE]",
			"name"=>"$_POST[NAME]",
			"position"=>"$_POST[POSITION]",
			"kom"=>"$_POST[KOM]",
			"person"=>"$_POST[PERSON]",
			"topic"=>"$_POST[TOPIC]",
			"na"=>"$_POST[NA]",
			"num"=>"$_POST[NUM]",
			"date1"=>"$_POST[DATE1]",
			"time1"=>"$_POST[TIME1]",
			"date2"=>"$_POST[DATE2]",
			"time2"=>"$_POST[TIME2]",
			"sumday"=>"$_POST[SUMDAY]",
			"tabain"=>"$_POST[TABAIN]",
			"driver"=>"$_POST[DRIVER]",
			"pay"=>"$_POST[PAY]",
			"reson"=>"$_POST[RESON]",
			"laysen2"=>"$_POST[LAYSEN2]",
			"laysen3"=>"$_POST[LAYSEN3]",
			"cat"=>"$_POST[CAT]",
			"comment1"=>"$__car_comment1",
			"status"=>"$_POST[STATUS]",
			"post_date"=>"".TIMESTAMP."",
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1",
			"namecom"=>"$_POST[NAMECOM]",
			"full_text"=>"$new1_upload"));
		$db->closedb ();
}

		if ($__proxy['active']) {
			mo_proxy_audit($__proxy, 'proxy_car_add', 'จองรถยนต์ (ส่งถึงเจ้าหน้าที่รับจองรถยนต์ทุกคนอัตโนมัติ): ' . (string)($_POST['TOPIC'] ?? ''));
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>" . ($__proxy['active'] ? 'ได้ทำการบันทึกคำขอจองรถยนต์ในนามผู้บริหาร และส่งถึงเจ้าหน้าที่รับจองรถยนต์ทุกคนโดยอัตโนมัติเรียบร้อยแล้ว' : 'ได้ทำการเพิ่ม  เข้าสู่ระบบเรียบร้อยแล้ว') . "</B></FONT><BR><BR>";
	$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=" . ($__proxy['active'] ? 'index.php' : ('?name=car&op=car_read&category=' . $arr['user']['id'])) . "\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "car_add"){
	//////////////////////////////////////////// กรณีเพิ่ม Form
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		if ($__proxy['active']) {
			$arr['user'] = $__proxy['director'];
			$_POST['CAT'] = $arr['user']['id'];
			$_POST['CATEGORY'] = 'CAR_POOL';
		}
		$__car_comment1 = $__proxy['active'] ? '3' : 'A';
	$res['working'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE id='".$arr['user']['working']."'  ");
	$arr['working'] = $db->fetch($res['working']);
	//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['years'] = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." ORDER BY id ");
		$arr['years'] = $db->fetch($res['years']);	
		if ($__proxy['active']) {
			mo_proxy_render_banner($__proxy, 'จองรถยนต์');
		}
		?>
<script type="text/javascript" src="datepicker.js"></script>
<FORM NAME="myform" METHOD=POST ACTION="?name=car&file=add&op=car_add&action=add<?=$__proxy['qs_amp'];?>" enctype="multipart/form-data" id="myform" onSubmit="return checkregis()">
<?php if ($__proxy['active']) { ?><input type="hidden" name="for_director" value="1"><?php } ?>
<tr>
<td width="100%" align="center"><font size="3" color="#FF0000"><B>บันทึกขอจองรถ ของ <?php  echo $arr['user']['category_name'];?></B></font>
<BR>
<INPUT TYPE="hidden" NAME="YEAR" VALUE="<?=$arr['years']['name'];?>">
<INPUT TYPE="hidden" NAME="CAT" VALUE="<?=$arr['user']['id'];?>" readonly style=\"color: #FF0000" >
<INPUT TYPE="hidden" NAME="CATEGORY" VALUE="<?=$arr['user']['id'];?>" readonly style=\"color: #FF0000" >
<table width="1000" height="300">
  <tr> 
    <td height="24" align="right" valign="top"><B>ส่วนราชการ :</B></td>
    <td align="left" valign="top">
	<B><select NAME="KOM">
     <option ></option>
<?php 
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['category'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE  status='1' ORDER BY id ");
		while ($arr['category'] = $db->fetch($res['category'])){
	   echo "<option value=\"".$arr['category']['category_name']."\"";
	   echo ">".$arr['category']['category_name']."</option>";
}
?>
</select> 
	</td>
  </tr>
  <tr> 
    <td height="22" align="right" valign="top"><strong>วันที่เขียน :</strong></td>
    <td align="left" valign="top">
	<input name="DATE" readonly value="<?=$_GET['dates'];?>"style="background-color:#FFFF99"> <IMG SRC="images/admin/dateselect.gif" BORDER="0" ALT="เลือกวันที่" onclick="displayDatePicker('DATE', false, 'ymd', '-');" align="absmiddle">

<INPUT TYPE="hidden" NAME="NAME" size="30"   VALUE="<?=$arr['user']['category_name'];?>">
<INPUT TYPE="hidden" NAME="POSITION" size="30"VALUE="<?=$arr['user']['posit'];?>">
	</td>
  </tr>
  <tr> 
    <td height="24" align="right" valign="top"><B>ข้าพเจ้าพร้อมด้วย :</B></td>
    <td align="left" valign="top">
<textarea cols=50 id="subject" rows="5" class="ckeditor"  NAME="PERSON" ></textarea>
	</td>
  </tr>
  
  <tr> 
    <td height="24" align="right" valign="top"><strong>ขออนุญาตใช้รถเพื่อ :</strong></td>
    <td align="left" valign="top">
	<INPUT TYPE="text" NAME="TOPIC" size="50"  style="background-color:#FFFF99">
	</td>
  </tr>
  <tr> 
    <td height="24" align="right" valign="top"><strong>ณ :</strong></td>
    <td align="left" valign="top">
<INPUT TYPE="text" NAME="NA" size="50"  style="background-color:#FFFF99">
	</td>
  </tr>
  <tr> 
    <td height="24" align="right" valign="top"><strong>มีคนนั่งจำนวน :</strong></td>
    <td align="left" valign="top">
<INPUT TYPE="text" NAME="NUM" size="10"  style="background-color:#FFFF99"> คน
	</td>
  </tr>
  <tr> 
    <td height="24" align="right" valign="top"><strong>ในวันที่ :</strong></td>
    <td align="left" valign="top">
	<input name="DATE1" readonly value="<?=$_GET['dates'];?>"style="background-color:#FFFF99"> <IMG SRC="images/admin/dateselect.gif" BORDER="0" ALT="เลือกวันที่" onclick="displayDatePicker('DATE1', false, 'ymd', '-');" align="absmiddle">
	</td>
  </tr>
  <tr> 
    <td height="24" align="right" valign="top"><strong>เวลา :</strong></td>
    <td align="left" valign="top">
<INPUT TYPE="text" NAME="TIME1" size="10"  style="background-color:#FFFF99"> น.
	</td>
  </tr>
  <tr> 
    <td height="24" align="right" valign="top"><strong>ถึงวันที่ :</strong></td>
    <td align="left" valign="top">
	<input name="DATE2" readonly value="<?=$_GET['dates'];?>"style="background-color:#FFFF99"> <IMG SRC="images/admin/dateselect.gif" BORDER="0" ALT="เลือกวันที่" onclick="displayDatePicker('DATE2', false, 'ymd', '-');" align="absmiddle">
	</td>
  </tr>
  <tr> 
    <td height="24" align="right" valign="top"><strong>เวลา :</strong></td>
    <td align="left" valign="top">
<INPUT TYPE="text" NAME="TIME2" size="10"  style="background-color:#FFFF99"> น.
	</td>
  </tr>
  <tr> 
    <td height="24" align="right" valign="top"><strong>จำนวน :</strong></td>
    <td align="left" valign="top">
<INPUT TYPE="text" NAME="SUMDAY" size="10"  style="background-color:#FFFF99"> วัน.
	</td>
  </tr>
  <tr> 
    <td height="24" align="right" valign="top"><strong>ใช้น้ำมันเชื้อเพลิงจาก :</strong></td>
    <td align="left" valign="top">
<input NAME="PAY" type="radio" VALUE="ส่วนกลาง"size="5">&nbsp;ส่วนกลาง<input NAME="PAY" type="radio" VALUE="โครงการ"size="5">&nbsp;โครงการ<input NAME="PAY" type="radio" VALUE="ผู้ใช้"size="5">&nbsp;ผู้ใช้
	</td>
  </tr>
  
<tr> 
    <td height="24" align="right" valign="top"><strong>แนบเอกสาร :</strong></td>
    <td align="left" valign="top">
	<input type="file" name="files1" maxlength ="50" size="40">
	</td>
  </tr>
  <tr> 
    <td height="24" colspan="2" align="right" valign="top">
	<div align="center">
		<?php if ($__proxy['active']) { ?>
		<div style="margin:8px 0 10px;padding:8px 14px;display:inline-block;background:#eef6ff;border:1px solid #bfdbfe;border-radius:8px;color:#0b5cad;font-size:13px;">
			🚗 เมื่อกดบันทึกคำขอ ระบบจะส่งถึง <b>เจ้าหน้าที่รับจองรถยนต์ทุกคน</b> โดยอัตโนมัติ (ไม่ต้องเลือกเสนอ)
		</div><br>
		<?php } ?>
		<INPUT TYPE="submit" value=" บันทึกคำขอ" name="submit">
	</div>
	</td>
  </tr>
</table>
</FORM>

<?php 
	}else{
		//กรณีไม่ผ่าน
		echo  $PermissionFalse ;
	}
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