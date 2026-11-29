<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<script language="JavaScript">

//******************************************
function checkregis() {

if(document.myform.NAME.value=="") {
alert("กรุณาตั้งชื่อไฟล์ค่ะ") ;
document.myform.NAME.focus() ;
return false ;
}

if(document.myform.files1.value=="") {
alert("กรุณาแนบไฟล์ด้วยค่ะ") ;
document.myform.files1.focus() ;
return false ;
}
//********************************************
}
</script>
<link href="style_web.css" rel="stylesheet" type="text/css" />
<?php 
 if($_GET['op'] == "tkk1file_add" AND $_GET['action'] == "add"){
	//////////////////////////////////////////// กรณีเพิ่ม Database
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
			$FILE = $_FILES['files1'];
		if (!$_POST['TKK1_ID'] OR !$_POST['NAME'] ){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน หรือไฟล์มีขนาดใหญ่กว่า 2 MB')" ;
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
copy($_FILES["files1"]["tmp_name"], DATA_DIR."/tkk1/$new1_upload");		
//======================================================== END ======= UPLOAD 4 ============

//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->add_db(TB_TKK1FILE,array(
			"tkk1_id"=>"$_POST[TKK1_ID]",
			"name"=>"$_POST[NAME]",
			"post_date"=>"".TIMESTAMP."",
			"full_text"=>"$new1_upload"));
		$db->closedb ();
} else {
			//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$db->add_db(TB_TKK1FILE,array(
			"tkk1_id"=>"$_POST[TKK1_ID]",
			"name"=>"$_POST[NAME]",
			"post_date"=>"".TIMESTAMP.""));
		$db->closedb ();
}

		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการเพิ่ม  เข้าสู่ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=tkk1&file=bookperson&op=tkk1_read&category=".$arr['user']['id']."&id='".$_GET['id']."' \">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk1file_add"){
	//////////////////////////////////////////// กรณีเพิ่ม Form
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
		?>
<div class="container-md py-3 px-2 px-md-3" style="max-width:780px;">
	<form name="myform" method="post" action="?name=tkk1&file=addfile&op=tkk1file_add&action=add" enctype="multipart/form-data" id="myform" onsubmit="return checkregis()">
		<input type="hidden" name="TKK1_ID" value="<?=htmlspecialchars((string)($arr['tkk1']['id'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
		<div class="card border-0 shadow-sm" style="border-radius:14px;overflow:hidden;">
			<div class="card-header bg-light border-bottom py-3 px-3 px-md-4">
				<h5 class="mb-0 fw-bold text-dark">📎 แนบไฟล์บันทึกข้อความ</h5>
				<div class="text-muted small mt-1">เรื่อง <?=htmlspecialchars((string)($arr['tkk1']['topic'] ?? ''), ENT_QUOTES, 'UTF-8');?></div>
			</div>
			<div class="card-body p-3 p-md-4">
				<div class="row g-3">
					<div class="col-12 col-md-6">
						<label for="inp_name" class="form-label fw-semibold small text-secondary">ชื่อเอกสาร <span class="text-danger">*</span></label>
						<input type="text" name="NAME" id="inp_name" class="form-control" placeholder="ระบุชื่อเอกสารที่แนบ" required>
					</div>
					<div class="col-12 col-md-6">
						<label for="inp_files1" class="form-label fw-semibold small text-secondary">ไฟล์แนบ (.pdf, .doc, .xls, .zip) <span class="text-danger">*</span></label>
						<input type="file" name="files1" id="inp_files1" class="form-control" required>
					</div>
				</div>
				<div class="row g-2 mt-4 pt-3 border-top">
					<div class="col-6 col-md-auto ms-md-auto">
						<button type="button" class="btn btn-outline-secondary w-100 px-4 py-2 fw-semibold" style="min-height:44px;" onclick="history.back();">
							&larr; ย้อนกลับ
						</button>
					</div>
					<div class="col-6 col-md-auto">
						<button type="submit" name="submit" class="btn btn-primary w-100 px-5 py-2 fw-semibold" style="min-height:44px;">
							บันทึกการส่ง
						</button>
					</div>
				</div>
			</div>
		</div>
	</form>
</div>
<?php 
	}else{
		//กรณีไม่ผ่าน
		echo  $PermissionFalse ;
	}
}else if($_GET['op'] == "tkk1del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['tkk1file'] = $db->select_query("SELECT * FROM ".TB_TKK1FILE." WHERE id='".$value."' ");
			$arr['tkk1file'] = $db->fetch($res['tkk1file']);
			$db->del(TB_TKK1FILE," id='".$value."' "); 

			@unlink(DATA_DIR."/tkk1/".$arr['tkk1file']['full_text']);
			$db->closedb ();
		}

	}else{
	}
}
else if($_GET['op'] == "tkk1_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$db->del(TB_tkk1," id='".$_GET[id]."' ");
			$res['tkk1file'] = $db->select_query("SELECT * FROM ".TB_TKK1FILE." WHERE id='".$_GET['id']."' ");
			$arr['tkk1file'] = $db->fetch($res['tkk1file']);
			$db->del(TB_TKK1FILE," id='".$_GET['id']."' "); 

			@unlink(DATA_DIR."/tkk1/".$arr['tkk1file']['full_text']);
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=tkk1&file=bookperson&op=tkk1_read&category=".$arr['user']['id']."\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
?>