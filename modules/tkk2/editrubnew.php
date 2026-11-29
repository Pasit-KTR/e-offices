<script language="JavaScript">
//******************************************
function checkregis() {

if(document.myform.TABAIN.value=="") {
alert("กรุณาใส่เลขทะเบียนหนังสือ") ;
document.myform.TABAIN.focus() ;
return false ;
}

if(document.myform.DATE.value=="") {
alert("กรุณากรอกวันเดือนปี") ;
document.myform.DATE.focus() ;
return false ;
}

if(document.myform.TOPIC.value=="") {
alert("กรุณาใส่ชื่อเรื่อง") ;
document.myform.TOPIC.focus() ;
return false ;
}
if(document.myform.SCHOOL.value=="") {
alert("กรุณาใส่ชื่อหน่วยงาน") ;
document.myform.SCHOOL.focus() ;
return false ;
}
if(document.myform.GROUP_SKA.value=="") {
alert("กรุณาเลือกกลุ่ม") ;
document.myform.GROUP_SKA.focus() ;
return false ;
}

//********************************************
}
</script>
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

<TABLE cellSpacing=0 cellPadding=0 width=100% height=450 border=0>
      <TBODY>
        <TR>
          <TD vAlign=top align=center><B>ลงทะเบียนรับหนังสือนอกระบบ</B>
				<TABLE width="600" align=center background="images/1234.jpg" cellSpacing=0 cellPadding=0 border=0>
				<TR>
					<TD>
					<BR>
<?php 
 if($_GET['op'] == "tkk2_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีเพิ่ม Database
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
//ดึงค่า
		$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_TKK2." WHERE posted='".$arr['user']['id']."' ORDER BY update_date DESC LIMIT 1 ");
		$arr['tkk2'] = $db->fetch($res['tkk2']);
		$db->closedb ();
			$FILE = $_FILES['files1'];
			$FILE = $_FILES['files2'];
			$FILE = $_FILES['files3'];
			$FILE = $_FILES['files4'];
		if (!$_POST['CATEGORY']){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}
//======================================================== BEGIN ===== UPLOAD 1 ============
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
copy($_FILES["files1"]["tmp_name"], DATA_DIR."/tkk2/$new1_upload");		
//======================================================== END ======= UPLOAD 1 ============
//======================================================== BEGIN ===== UPLOAD 2 ============
  if($_FILES["files2"]["tmp_name"] != "")
{
			$upload = $_FILES["files2"]["tmp_name"];
			$upload_file = $_FILES["files2"]["type"];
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
					$new2_upload = $upload_time.$filename;
			
copy($_FILES["files2"]["tmp_name"], DATA_DIR."/tkk2/$new2_upload");		
//======================================================== BEGIN ===== UPLOAD 2 ============
//======================================================== BEGIN ===== UPLOAD 3 ============
 if($_FILES["files3"]["tmp_name"] != "")
{
			$upload = $_FILES["files3"]["tmp_name"];
			$upload_file = $_FILES["files3"]["type"];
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
						$new3_upload = $upload_time.$filename;
			
copy($_FILES["files3"]["tmp_name"], DATA_DIR."/tkk2/$new3_upload");		
//======================================================== BEGIN ===== UPLOAD 3 ============
//======================================================== BEGIN ===== UPLOAD 4 ============
 if($_FILES["files4"]["tmp_name"] != "")
{
			$upload = $_FILES["files4"]["tmp_name"];
			$upload_file = $_FILES["files4"]["type"];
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
							$new4_upload = $upload_time.$filename;
			
copy($_FILES["files4"]["tmp_name"], DATA_DIR."/tkk2/$new4_upload");		
//======================================================== END ======= UPLOAD 4 ============
}
}
}
//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK2,array(
			"category"=>"$_POST[CATEGORY]",
			"praphet"=>"$_POST[PRAPHET]",
			"date"=>"$_POST[DATE]",
			"group_ska"=>"$_POST[GROUP_SKA]",
			"school"=>"$_POST[SCHOOL]",
			"topic"=>"$_POST[TOPIC]",
			"tabain"=>"$_POST[TABAIN]",
			"edit"=>"$_POST[EDIT]",
			"sentback"=>"$_POST[SENTBACK]",
			"namecom"=>"$_POST[NAMECOM]",
			"status"=>"$_POST[STATUS]",
			"post_date"=>"".TIMESTAMP."",
			"update_date"=>"".TIMESTAMP."",
			"full_text"=>"$new1_upload",
			"full_texts"=>"$new2_upload",
			"full_textu"=>"$new3_upload",
			"full_texto"=>"$new4_upload"
		)," id=$_GET[id] ");
		$db->closedb ();
} else {
			//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK2,array(
			"category"=>"$_POST[CATEGORY]",
			"praphet"=>"$_POST[PRAPHET]",
			"date"=>"$_POST[DATE]",
			"group_ska"=>"$_POST[GROUP_SKA]",
			"school"=>"$_POST[SCHOOL]",
			"topic"=>"$_POST[TOPIC]",
			"tabain"=>"$_POST[TABAIN]",
			"sentback"=>"$_POST[SENTBACK]",
			"namecom"=>"$_POST[NAMECOM]",
			"edit"=>"$_POST[EDIT]",
			"status"=>"$_POST[STATUS]",
			"post_date"=>"".TIMESTAMP."",
			"update_date"=>"".TIMESTAMP.""
		)," id=$_GET[id] ");
		$db->closedb ();
}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการเพิ่ม  เข้าสู่ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=tkk2&file=index5&op=tkk2_add&id=".$arr['tkk2']['id']."\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk2_edit"){
	//////////////////////////////////////////// กรณีเพิ่ม Form
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);	
//ดึงค่า
		$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_TKK2." WHERE posted='".$arr['user']['id']."' ORDER BY update_date DESC LIMIT 1 ");
		$arr['tkk2'] = $db->fetch($res['tkk2']);
		$db->closedb ();
		?>
<FORM NAME="myform" METHOD=POST ACTION="?name=tkk2&file=editrubnew&op=tkk2_edit&action=edit&id=<?=$arr['tkk2']['id'];?>" enctype="multipart/form-data" id="myform"onSubmit="return checkregis()">
<table width="850" height="300">
  <tr> <center><font color=red size=4><b><u>เลขทะเบียนรับ <?=$arr['tkk2']['idtabain'];?></u></b></font></center>
    <td width="150" height="22" align="right" valign="top"><strong>ประเภท :</strong></td>
    <td width="700" align="left" valign="top">
		<INPUT TYPE="radio" NAME="PRAPHET" VALUE="1" checked><img src="myoffice/1.png" width="18" height="18">  ปกติ
		<INPUT TYPE="radio" NAME="PRAPHET" VALUE="2"><img src="myoffice/2.png" width="18" height="18"> ด่วน
		<INPUT TYPE="radio" NAME="PRAPHET" VALUE="3"><img src="myoffice/3.png" width="18" height="18"> ด่วนมาก
		<INPUT TYPE="radio" NAME="PRAPHET" VALUE="4"><img src="myoffice/4.png" width="18" height="18"> ด่วนที่สุด
	</td>
  </tr>
  <tr> 
    <td height="22" align="right" valign="top"><strong>เลขที่หนังสือ :</strong></td>
    <td align="left" valign="top">
	<INPUT TYPE="text" NAME="TABAIN" size="20" value="<?=$arr['tkk2']['tabain'];?>"  style="background-color:#FFFF99">
	</td>
  </tr>
<tr> 
    <td height="24" align="right" valign="top"><strong>ลงวันที่ :</strong></td>
    <td align="left" valign="top">
	<input type="date" name="DATE" value="<?=$_GET['dates'] ?? '';?>" class="form-control form-control-sm d-inline-block" style="width:auto;background-color:#FFFF99">
	</td>
  </tr>
  <tr> 
    <td height="22" align="right" valign="top"><strong>เรื่อง :</strong></td>
    <td align="left" valign="top">
<INPUT TYPE="text" NAME="TOPIC" size="50"  style="background-color:#FFFF99">
	</td>
  </tr>
<tr> 
    <td height="22" align="right" valign="top"><strong>จาก :</strong></td>
    <td align="left" valign="top">
<INPUT TYPE="text" NAME="SCHOOL" size="30" style="background-color:#FFFF99">	
	</td>
  </tr>
 <tr> 
    <td height="24" align="right" valign="top"><strong>ถึงกลุ่ม :</strong></td>
    <td align="left" valign="top">
	<select NAME="GROUP_SKA"style="background-color:#FFFF99">
                            <option></option>
                            <?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['working'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE  status='1' ORDER BY id  ");
while($arr['working'] = $db->fetch($res['working'])){
	echo "<option value=\"".$arr['working']['id']."\" ";
	if($_GET['working'] == $arr['working']['id']){
		echo " Selected";
	}
	echo ">".$arr['working']['category_name']."</option>\n";
}
$db->closedb ();
?></select>
	</td>
  </tr>
<tr> 
    <td height="24" align="right" valign="top"><strong>นำส่ง :</strong></td>
    <td align="left" valign="top">
 <table width="700" border="0" cellspacing="0" cellpadding="0">
	  <tr> 
      <td colspan="4"><div align="left">
<table width="550"  border="0" bgcolor="#E0EEC8" cellspacing="0" cellpadding="0">
<TR>
<TD>
&nbsp;&nbsp;<input type="checkbox"  NAME="EDIT" VALUE="จัดเก็บ" id="chk1"   onclick="myoffice(this.checked, '1')" />ธุรการกลุ่ม
<input type="checkbox" NAME="EDIT" VALUE="จัดเก็บ" id="chk2"   onclick="myoffice(this.checked, '2')" /><font color=red>ผู้อำนวยการกลุ่ม</font>
<input type="checkbox" NAME="EDIT" VALUE="เสนอแฟ้ม" id="chk3" onclick="myoffice(this.checked, '3')" /><font color=blue>เลขานุการ</font>
&nbsp;&nbsp;<input type="checkbox" NAME="EDIT" VALUE="จัดเก็บ" id="chk4" onclick="myoffice(this.checked, '4')" /><font color=green>เจ้าหน้าที่ในกลุ่ม</font>
</TD>
</TR>
</table>
<!---นำส่งธุรการกลุ่ม--->
<div id="group1" style="display:none;">
<table width="550"   border="0" bgcolor="#FFFFD5" cellspacing="0" cellpadding="0">
<tr>

<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE turakan='7' and status='1' ORDER by id");
while ($arr['user'] = $db->fetch($res['user'])){
?>
<td width="50%"  valign="top">
<input type="radio" name="CATEGORY" value="<?=$arr['user']['id'];?>"><b> <?=$arr['user']['category_name'];?></b>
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
<!---นำส่ง ผอ. กลุ่ม--->
<div id="group2" style="display:none;">
<table width="550"  border="0"  bgcolor="#FFFFD5" cellspacing="0" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE odgroup='4'  and status='1' ORDER by id");
while ($arr['user'] = $db->fetch($res['user'])){
?>
<td width="50%"  valign="top">
<input type="radio" name="CATEGORY" id="v8" value="<?=$arr['user']['id'];?>"><b> <?=$arr['user']['category_name'];?></b>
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
<!--นำส่งเลขา-->
<div id="group3" style="display:none;">
<table width="550"  border="0"  bgcolor="#FFFFD5" cellspacing="0" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE raekha='9'  and status='1' ORDER by id");
while ($arr['user'] = $db->fetch($res['user'])){
?>
<td width="50%"  valign="top">
<input type="radio" name="CATEGORY" id="v8" value="<?=$arr['user']['id'];?>"><b> <?=$arr['user']['category_name'];?></b>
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

<!--กำหนดเมนูย่อยของมนู2-->
<div id="group4" style="display:none;">
<table width="550"  border="0"  bgcolor="#FFFFD5" cellspacing="0" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['category'] = $db->select_query("SELECT * FROM ".TB_user." WHERE working='".$arr['user']['working']."' and status='1' ORDER BY level ");
while ($arr['category'] = $db->fetch($res['category'])){


?>

<td width="50%"  valign="top">
<input type="radio" name="CATEGORY" id="v8" value="<?=$arr['category']['id'];?>"><b> <?=$arr['category']['category_name'];?></b>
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
	</td>
  </tr>
  </table>
	</td>
  </tr>
<tr> 
    <td height="24" align="right" valign="top"><strong>หนังสือนำ :</strong></td>
    <td align="left" valign="top">
	<input type="file" name="files1" size="40"style="background-color:#FFFF99">
	</td>
  </tr>
 <tr> 
    <td height="24" align="right" valign="top"><strong>สิ่งที่ส่งมาด้วย 1 :</strong></td>
    <td align="left" valign="top">
	<input type="file" name="files2"  size="40"style="background-color:#FFFF99">
	</td>
  </tr>
  <tr> 
    <td height="24" align="right" valign="top"><strong>สิ่งที่ส่งมาด้วย 2 :</strong></td>
    <td align="left" valign="top">
	<input type="file" name="files3"  size="40"style="background-color:#FFFF99">
	</td>
  </tr>
  <tr> 
    <td height="24" align="right" valign="top"><strong>สิ่งที่ส่งมาด้วย 3 :</strong></td>
    <td align="left" valign="top">
	<input type="file" name="files4"  size="40"style="background-color:#FFFF99">
	</td>
  </tr> 
  <tr> 
	<td>
 <?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
?>
<INPUT TYPE="hidden" NAME="SENTBACK" VALUE="ส่งคืนสารบรรณ" readonly style=\"color: #FF0000">
<INPUT TYPE="hidden" NAME="NAMECOM" VALUE="<?=$arr['user']['id'];?>" readonly style=\"color: #FF0000">
<INPUT TYPE="hidden" NAME="STATUS" VALUE="1" readonly style=\"color: #FF0000">
	</div>
	</td>
	<td>
	<INPUT TYPE="submit" value=" บันทึกเอกสาร" name="submit" style="color: #FF0000">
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
?>
				</TD>
				</TR>
			</TABLE>
			<!-- user -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>