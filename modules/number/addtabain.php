<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<script language="JavaScript">

//******************************************
function checkregis() {

if(document.myform.NUMBER2.value=="") {
alert("กรุณา.ใส่เลข") ;
document.myform.NUMBER2.focus() ;
return false ;
}
if(document.myform.TOPIC.value=="") {
alert("กรุณาใสชื่อเรื่อง") ;
document.myform.TOPIC.focus() ;
return false ;
}
if(document.myform.KOM.value=="") {
alert("กรุณาใส่ชื่อกลุ่ม") ;
document.myform.KOM.focus() ;
return false ;
}
if(document.myform.files1.value=="") {
alert("กรุณาแนบไฟล์ครับ") ;
document.myform.files1.focus() ;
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
	<TABLE cellSpacing=0 cellPadding=0 width=100% height=420 border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
					<BR>
<?php 
 if($_GET['op'] == "number_add" AND $_GET['action'] == "add"){
	//////////////////////////////////////////// กรณีเพิ่ม Database
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['year'] = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." ORDER BY id DESC LIMIT 1");
		$arr['year'] = $db->fetch($res['year']);

		if (!$_POST['CATEGORY'] OR !$_POST['TOPIC'] OR !$_POST['KOM'] OR !$_POST['NUMBER2'] OR !$_POST['YEAR'] ){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}
//ตรวจสอบมี user นี้หรือยัง
	$res['num'] = $db->select_query("SELECT id FROM ".TB_NUMBER." WHERE number2>".intval($_POST['NUMBER2'] ?? 0)."  and year='".$arr['year']['name']."' ORDER by number2 DESC LIMIT 1");
	$rows['num'] = $db->rows($res['num']); 
	$db->closedb ();
		if($rows['num']){
			$ProcessOutput .= "<BR><BR>";
			$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\"><BR><BR>";
			$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>เลขนี้ : ".$_POST['USERNAME']." มีในระบบแล้วไม่สามารถเพิ่มได้</B></FONT><BR><BR>";
			$ProcessOutput .= "<A HREF=\"javascript:history.go(-1);\"><B>กลับไปแก้ไข</B></A>";
			$ProcessOutput .= "</CENTER>";
			$ProcessOutput .= "<BR><BR>";
}else{
// นำฟังก์ชั่น Ramdom password มาใช้เพื่อกำหนดชื่อไฟล์ป้องกันการซ้ำกัน
 if($_FILES["files1"]["tmp_name"] != "")
{
			$upload = $_FILES["files1"]["tmp_name"];
			$upload_file = $_FILES["files1"]["type"];
			require 'includes/gen_file_name.php';
			$upload_time=$gen_file_name;
//ตรวจสอบชนิดของไฟล์
	if (( $upload_file!="application/pdf" ) AND ($upload_file!="application/msword") AND ($upload_file!="application/vnd.ms-excel") AND ($upload_file!="application/vnd.openxmlformats-officedocument.wordprocessingml.document") AND ($upload_file!="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet") AND  ($upload_file!="application/x-zip-compressed")AND ($upload_file!="application/octet-stream")){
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
copy($_FILES["files1"]["tmp_name"], DATA_DIR."/number/$new1_upload");		
//======================================================== END ======= UPLOAD 4 ============
		//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->add_db(TB_NUMBER,array(
			"number1"=>"$_POST[NUMBER1]",
			"number2"=>"$_POST[NUMBER2]",
			"category"=>"$_POST[CATEGORY]",
			"year"=>"$_POST[YEAR]",
			"topic"=>"$_POST[TOPIC]",
			"kom"=>"$_POST[KOM]",
			"full_text"=>"$new1_upload",
			"posted"=>"$_POST[POSTED]",
			"post_date"=>"".TIMESTAMP."",
			"update_date"=>"".TIMESTAMP.""));
		$db->closedb ();
} else {
			//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$db->add_db(TB_NUMBER,array(
			"number1"=>"$_POST[NUMBER1]",
			"number2"=>"$_POST[NUMBER2]",
			"category"=>"$_POST[CATEGORY]",
			"year"=>"$_POST[YEAR]",
			"topic"=>"$_POST[TOPIC]",
			"kom"=>"$_POST[KOM]",
			"posted"=>"$_POST[POSTED]",
			"post_date"=>"".TIMESTAMP."",
			"update_date"=>"".TIMESTAMP.""));
		$db->closedb ();
}

		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการเพิ่ม  เข้าสู่ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
	$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=number&file=index2&op=number_add&category=".$arr['user']['id']."\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "number_add"){
	//////////////////////////////////////////// กรณีเพิ่ม Form
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);

//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['year'] = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." ORDER BY id DESC LIMIT 1");
		$arr['year'] = $db->fetch($res['year']);

		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['number'] = $db->select_query("SELECT * FROM ".TB_NUMBER." WHERE year='".$arr['year']['name']."' ORDER BY id DESC LIMIT 1 ");
		$arr['number'] = $db->fetch($res['number']);
		$db->closedb ();
		?>
<FORM NAME="myform" METHOD=POST ACTION="?name=number&file=addtabain&op=number_add&action=add" enctype="multipart/form-data" id="myform"onSubmit="return checkregis()">
<table width="700" align="center" background="images/1234.jpg">
	<tr>
	<td height="24" colspan="2" align="right" valign="top">
	<div align="center"><B>ระบบออกเลขเกียรติบัตร</B></div>
	</td>
	</tr>
	 <tr> 
    <td width="200" height="22" align="right" valign="top"><strong>ปีที่ขอ::</strong></td>
    <td width="500" align="left" valign="top"><INPUT TYPE="text" NAME="YEAR" size="10"  VALUE="<?=$arr['year']['name'];?>"></td>
  </tr>
  <tr> 
    <td height="22" align="right" valign="top"><strong>จากลำดับที่ :</strong></td>
    <td align="left" valign="top">
	<INPUT TYPE="text" NAME="NUMBER1" size="10"  VALUE="<?=$arr['number']['number2']+1;?>"readonly style=\"color: #FF0000">
	</td>
	</tr>
	<tr> 
    <td height="22" align="right" valign="top"><strong>ถึงลำดับที่ :</strong></td>
    <td align="left" valign="top">
	<INPUT TYPE="text" NAME="NUMBER2" size="10" OnKeyPress="return chkNumber(this) "style="background-color:#FFFF99"> 
	</td>
	</tr>
	<tr> 
    <td height="24" align="right" valign="top"><strong>เรื่อง :</strong></td>
    <td align="left" valign="top"><INPUT TYPE="text" NAME="TOPIC" size="55"  ></td>
	</tr>
	<tr> 
    <td height="22" align="right" valign="top"><strong>ผู้ขอ :</strong></td>
    <td align="left" valign="top">
	<INPUT TYPE="hidden" NAME="CATEGORY" VALUE="<?=$arr['user']['id'];?>" readonly style=\"color: #FF0000"></font>			
	<INPUT TYPE="hidden" NAME="POSTED" VALUE="<?=$arr['user']['category_name'];?>" readonly style=\"color: #FF0000">
<select NAME="KOM"><option ></option>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['category'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE status='1' ORDER BY id ");
while ($arr['category'] = $db->fetch($res['category'])){
	   echo "<option value=\"".$arr['category']['category_name']."\"";
	   echo ">".$arr['category']['category_name']."</option>";
}
$db->closedb ();
?>
</select>
	</td>
  </tr>
  <tr> 
    <td height="24" align="right" valign="top"><strong>แนบเอกสารรายชื่อ :</strong></td>
    <td align="left" valign="top"><input type="file" name="files1" size="40"></td>
  </tr>
  <tr> 
    <td height="24" colspan="2" align="right" valign="top">
	<div align="center">
	<INPUT TYPE="submit" value=" บันทึกออกเลข" name="submit"style="background-color:#FFFF99"> 
	</div></td>
  </tr>
  <tr> 
    <td height="24" colspan="2" align="right" valign="top"><div align="center"></div></td>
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
?>
				</TD>
				</TR>
			</TABLE>
			<!-- user -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>