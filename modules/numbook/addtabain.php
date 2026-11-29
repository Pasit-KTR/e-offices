<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<script language="JavaScript">

//******************************************
function checkregis() {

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
	<TABLE cellSpacing=0 cellPadding=0 width=100% height=420 border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
				<BR>
<?php 
 if($_GET['op'] == "numbook_add" AND $_GET['action'] == "add"){
	//////////////////////////////////////////// กรณีเพิ่ม Database
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['year'] = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." ORDER BY id DESC LIMIT 1 ");
		$arr['year'] = $db->fetch($res['year']);

	 	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['numbook'] = $db->select_query("SELECT * FROM ".TB_NUMBOOK." WHERE  year='".$arr['year']['name']."' ORDER BY id DESC LIMIT 1 ");
		$arr['numbook'] = $db->fetch($res['numbook']);
         $newid=$arr['numbook']['idtabain']+1;
		$db->closedb ();

		if (!$_POST['CATEGORY'] OR !$_POST['TOPIC'] OR !$_POST['KOM'] OR !$_POST['YEAR'] ){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
} 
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
copy($_FILES["files1"]["tmp_name"], DATA_DIR."/numbook/$new1_upload");		
//======================================================== END ======= UPLOAD 4 ============

			  		//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->add_db(TB_NUMBOOK,array(
			"idtabain"=>"$newid",
			"category"=>"$_POST[CATEGORY]",
			"year"=>"$_POST[YEAR]",
			"topic"=>"$_POST[TOPIC]",
			"kom"=>"$_POST[KOM]",
			"posted"=>"$_POST[POSTED]",
			"full_text"=>"$new1_upload",
			"post_date"=>"".TIMESTAMP."",
			"update_date"=>"".TIMESTAMP.""));
		$db->closedb ();
} else {
			//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$db->add_db(TB_NUMBOOK,array(
			"idtabain"=>"$newid",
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
	$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=numbook&file=index2&op=numbook_add&category=".$arr['user']['id']."\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "numbook_add"){
	//////////////////////////////////////////// กรณีเพิ่ม Form
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){

	//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);

//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['year'] = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." ORDER BY id DESC LIMIT 1");
		$arr['year'] = $db->fetch($res['year']);
		$db->closedb ();
		?>
<FORM NAME="myform" METHOD=POST ACTION="?name=numbook&file=addtabain&op=numbook_add&action=add" enctype="multipart/form-data" id="myform"onSubmit="return checkregis()">
<table width="700" align="center" background="images/1234.jpg">
  <tr>
	<td height="24" colspan="2" align="right" valign="top">
	<!--
	<INPUT TYPE="hidden" NAME="IDTABAIN"  VALUE="<?=$arr['numbook']['idtabain']+1;?>" size="50%"style="background-color:#FFFF99">
	-->
	<INPUT TYPE="hidden" NAME="YEAR" size="80" VALUE="<?=$arr['year']['name'];?>" ><?=$arr['year']['name'];?>
<div align="center"><B>ระบบออกเลขที่ลำดับเอกสาร</B></div>
	</td>
	</tr>
  <tr> 
    <td height="22" align="right" valign="top"><strong>เรื่อง :</strong></td>
    <td align="left" valign="top"><INPUT TYPE="text" NAME="TOPIC" size="55"  ></td>
  </tr>
  <tr> 
    <td height="22" align="right" valign="top"><strong>ผู้ขอ :</strong></td>
    <td align="left" valign="top">
	<INPUT TYPE="hidden" NAME="CATEGORY" VALUE="<?=$arr['user']['id'];?>" readonly style=\"color: #FF0000"></font>			
	<INPUT TYPE="hidden" NAME="POSTED" VALUE="<?=$arr['user']['category_name'];?>" readonly style=\"color: #FF0000">
<select NAME="KOM">
<option></option>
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
    <td height="24" align="right" valign="top"><strong>แนบเอกสาร :</strong></td>
    <td align="left" valign="top"><input type="file" name="files1" size="40"></td>
  </tr>
  <tr> 
    <td height="24" colspan="2" align="right" valign="top">
	<div align="center">
	<INPUT TYPE="submit" value=" บันทึกออกเลข" name="submit"style="background-color:#FFFF99"> 
	</div></td>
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
else if($_GET['op'] == "numbook_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['numbook'] = $db->select_query("SELECT * FROM ".TB_NUMBOOK." WHERE id='".$value."' ");
			$arr['numbook'] = $db->fetch($res['numbook']);
			$db->del(TB_NUMBOOK," id='".$value."' "); 

			@unlink("numbookdata/".$arr['numbook']['post_date'].".txt");
			@unlink("numbookicon/".$arr['numbook']['post_date'].".jpg");
			@unlink("numbook/".$arr['numbook']['full_text']);
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=numbook&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=numbook&file=addschool&op=numbook_add\"><B>ส่งหนังสือถึงโรงเรียนใหม่</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "numbook_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$db->del(TB_NUMBOOK," id='".$_GET[id]."' ");
			$res['numbook'] = $db->select_query("SELECT * FROM ".TB_NUMBOOK." WHERE id='".$_GET['id']."' ");
			$arr['numbook'] = $db->fetch($res['numbook']);
			$db->del(TB_NUMBOOK," id='".$_GET['id']."' "); 

			@unlink("numbookdata/".$arr['numbook']['post_date'].".txt");
			@unlink("numbookicon/".$arr['numbook']['post_date'].".jpg");
			@unlink("numbook/".$arr['numbook']['full_text']);
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=numbook&file=addschool&op=numbook_add\"><B>ส่งหนังสือถึงโรงเรียนใหม่</B></A>";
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