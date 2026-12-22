<?php
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
	$target = '?name=tkk2&file=addgroup&op=tkk2_add';
	echo '<script>window.location.replace(' . json_encode($target) . ');</script>';
	echo '<meta http-equiv="refresh" content="0;url=' . htmlspecialchars($target, ENT_QUOTES, 'UTF-8') . '">';
	return;
}
?>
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
<div class="container-md py-3" style="max-width: 820px;">
<?php 
 if($_GET['op'] == "tkk2_add" AND $_GET['action'] == "add"){
	//////////////////////////////////////////// กรณีเพิ่ม Database
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['year'] = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." ORDER BY id DESC LIMIT 1 ");
		$arr['year'] = $db->fetch($res['year']);

		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_LAB." WHERE  year='".$arr['year']['name']."' ORDER BY id DESC LIMIT 1 ");
		$arr['tkk2'] = $db->fetch($res['tkk2']);
         $newid=$arr['tkk2']['idtabain']+1;
		$db->closedb ();
       		$FILE = $_FILES['files1'];
			$FILE = $_FILES['files2'];
			$FILE = $_FILES['files3'];
			$FILE = $_FILES['files4'];
		if (!$_POST['CATEGORY'] OR !$_POST['TABAIN']  ){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}//ตรวจสอบมี user นี้หรือยัง
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['tkk2'] = $db->select_query("SELECT id FROM ".TB_LAB." WHERE tabain='".mysql_real_escape_string((string)($_POST['TABAIN'] ?? ''))."' and year='".$arr['year']['name']."' ");
	$rows['tkk2'] = $db->rows($res['tkk2']); 
	$db->closedb ();
		if($rows['tkk2']){
			echo "<script language='javascript'>" ;
			echo "alert('เลขที่หนังสือ ".str_replace(array('\\', "\r", "\n"), '', htmlspecialchars((string)($_POST['TABAIN'] ?? ''), ENT_QUOTES, 'UTF-8'))." มีในระบบแล้ว คลิกตกลงลงทะเบียนใหม่ ')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
} else 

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
copy($_FILES["files1"]["tmp_name"], DATA_DIR."/lab/$new1_upload");		
//======================================================== END ======= UPLOAD 4 ============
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
			
copy($_FILES["files2"]["tmp_name"], DATA_DIR."/lab/$new2_upload");		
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
			
copy($_FILES["files3"]["tmp_name"], DATA_DIR."/lab/$new3_upload");		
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
			
copy($_FILES["files4"]["tmp_name"], DATA_DIR."/lab/$new4_upload");		
//======================================================== END ======= UPLOAD 4 ============
}
}
}
			  		//ทำการเพิ่มข้อมูลลงดาต้าเบส
	
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->add_db(TB_LAB,array(
			"year"=>"$_POST[YEAR]",
			"idtabain"=>"$newid",
			"category"=>"$_POST[CATEGORY]",
			"praphet"=>"$_POST[PRAPHET]",
			"date"=>"$_POST[DATE]",
			"school"=>"$_POST[SCHOOL]",
			"topic"=>"$_POST[TOPIC]",
			"tabain"=>"$_POST[TABAIN]",
			"posted"=>"$_POST[POSTED]",
			"status"=>"$_POST[STATUS]",
			"post_date"=>"".TIMESTAMP."",
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1",
			"full_text"=>"$new1_upload",
			"full_texts"=>"$new2_upload",
			"full_textu"=>"$new3_upload",
			"full_texto"=>"$new4_upload"));
		$db->closedb ();
} else {
			//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$db->add_db(TB_LAB,array(
			"year"=>"$_POST[YEAR]",
			"idtabain"=>"$newid",
			"category"=>"$_POST[CATEGORY]",
			"praphet"=>"$_POST[PRAPHET]",
			"date"=>"$_POST[DATE]",
			"school"=>"$_POST[SCHOOL]",
			"topic"=>"$_POST[TOPIC]",
			"tabain"=>"$_POST[TABAIN]",
			"posted"=>"$_POST[POSTED]",
			"status"=>"$_POST[STATUS]",
			"post_date"=>"".TIMESTAMP."",
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1"));
		$db->closedb ();
}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการเพิ่ม  เข้าสู่ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=lab&file=index5&op=tkk2_add&idtabain=".$newid."\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk2_add"){
	//////////////////////////////////////////// กรณีเพิ่ม Form
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);	
//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['year'] = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." ORDER BY id DESC LIMIT 1 ");
		$arr['year'] = $db->fetch($res['year']);
	//ดึงค่า
		/*$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res[tkk2] = $db->select_query("SELECT * FROM ".TB_TKK2." WHERE  year='".$arr[year][name]."' ORDER BY id DESC LIMIT 1 ");
		$arr[tkk2] = $db->fetch($res[tkk2]);
		$db->closedb ();*/
		?>
<div class="card border-0 shadow-sm rounded-3">
	<div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between flex-wrap gap-2">
		<h5 class="mb-0 fw-bold text-primary">🔒 ลงทะเบียนรับหนังสือลับ</h5>
		<span class="badge bg-light text-secondary border">ปี <?=htmlspecialchars((string)($arr['year']['name'] ?? ''), ENT_QUOTES, 'UTF-8');?></span>
	</div>
	<div class="card-body p-3 p-md-4">
		<form name="myform" method="post" action="?name=lab&file=addgroup&op=tkk2_add&action=add" enctype="multipart/form-data" id="myform" onsubmit="return checkregis()">
			<input type="hidden" name="YEAR" value="<?=htmlspecialchars((string)($arr['year']['name'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
			<?php 
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
			$arr['user'] = $db->fetch($res['user']);
			?>
			<input type="hidden" name="CATEGORY" value="o">
			<input type="hidden" name="POSTED" value="<?=htmlspecialchars((string)($arr['user']['id'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
			<input type="hidden" name="STATUS" value="1">

			<div class="row g-3">
				<div class="col-12">
					<label class="form-label fw-semibold d-block">ประเภทความเร่งด่วน</label>
					<div class="d-flex flex-wrap gap-3 p-2 px-3 bg-light rounded border">
						<div class="form-check form-check-inline mb-0">
							<input class="form-check-input" type="radio" name="PRAPHET" id="praphet1" value="1" checked>
							<label class="form-check-label d-inline-flex align-items-center gap-1" for="praphet1">
								<img src="myoffice/1.png" width="18" height="18" alt=""> ปกติ
							</label>
						</div>
						<div class="form-check form-check-inline mb-0">
							<input class="form-check-input" type="radio" name="PRAPHET" id="praphet2" value="2">
							<label class="form-check-label d-inline-flex align-items-center gap-1" for="praphet2">
								<img src="myoffice/2.png" width="18" height="18" alt=""> ด่วน
							</label>
						</div>
						<div class="form-check form-check-inline mb-0">
							<input class="form-check-input" type="radio" name="PRAPHET" id="praphet3" value="3">
							<label class="form-check-label d-inline-flex align-items-center gap-1" for="praphet3">
								<img src="myoffice/3.png" width="18" height="18" alt=""> ด่วนมาก
							</label>
						</div>
						<div class="form-check form-check-inline mb-0">
							<input class="form-check-input" type="radio" name="PRAPHET" id="praphet4" value="4">
							<label class="form-check-label d-inline-flex align-items-center gap-1" for="praphet4">
								<img src="myoffice/4.png" width="18" height="18" alt=""> ด่วนที่สุด
							</label>
						</div>
					</div>
				</div>

				<div class="col-12 col-md-6">
					<label for="lab_tabain" class="form-label fw-semibold">เลขที่หนังสือ <span class="text-danger">*</span></label>
					<input type="text" class="form-control" name="TABAIN" id="lab_tabain" placeholder="ระบุเลขที่หนังสือ">
				</div>

				<div class="col-12 col-md-6">
					<label for="lab_date" class="form-label fw-semibold">ลงวันที่ <span class="text-danger">*</span></label>
					<input type="date" class="form-control" name="DATE" id="lab_date" value="<?=htmlspecialchars((string)($_GET['dates'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
				</div>

				<div class="col-12">
					<label for="lab_topic" class="form-label fw-semibold">เรื่อง <span class="text-danger">*</span></label>
					<input type="text" class="form-control" name="TOPIC" id="lab_topic" placeholder="ระบุชื่อเรื่อง">
				</div>

				<div class="col-12">
					<label for="lab_school" class="form-label fw-semibold">จาก <span class="text-danger">*</span></label>
					<input type="text" class="form-control" name="SCHOOL" id="lab_school" placeholder="ระบุชื่อหน่วยงาน">
				</div>

				<div class="col-12">
					<div class="p-3 bg-light rounded border">
						<div class="fw-semibold mb-2">📎 ไฟล์แนบเอกสาร <span class="text-muted fw-normal small">(.pdf, .doc, .docx, .xls, .xlsx, .zip, .rar)</span></div>
						<div class="row g-3">
							<div class="col-12 col-md-6">
								<label for="lab_files1" class="form-label small fw-semibold mb-1">หนังสือนำ</label>
								<input type="file" class="form-control form-control-sm" name="files1" id="lab_files1">
							</div>
							<div class="col-12 col-md-6">
								<label for="lab_files2" class="form-label small fw-semibold mb-1">เอกสารแนบ 1</label>
								<input type="file" class="form-control form-control-sm" name="files2" id="lab_files2">
							</div>
							<div class="col-12 col-md-6">
								<label for="lab_files3" class="form-label small fw-semibold mb-1">เอกสารแนบ 2</label>
								<input type="file" class="form-control form-control-sm" name="files3" id="lab_files3">
							</div>
							<div class="col-12 col-md-6">
								<label for="lab_files4" class="form-label small fw-semibold mb-1">เอกสารแนบ 3</label>
								<input type="file" class="form-control form-control-sm" name="files4" id="lab_files4">
							</div>
						</div>
					</div>
				</div>

				<div class="col-12 d-flex flex-wrap justify-content-end gap-2 pt-2 border-top">
					<button type="button" class="btn btn-outline-secondary" onclick="history.back()">ย้อนกลับ</button>
					<button type="submit" name="submit" value="บันทึกเอกสาร" class="btn btn-primary px-4">💾 บันทึกเอกสาร</button>
				</div>
			</div>
		</form>
	</div>
</div>
<?php 
	}else{
		//กรณีไม่ผ่าน
		echo  $PermissionFalse ;
	}
}
else if($_GET['op'] == "tkk2_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevelUsersch($_SESSION['usersch_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_TKK2." WHERE id='".$value."' ");
			$arr['tkk2'] = $db->fetch($res['tkk2']);
			$db->del(TB_TKK2," id='".$value."' "); 

			@unlink("tkk2data/".$arr['tkk2']['post_date'].".txt");
			@unlink("tkk2icon/".$arr['tkk2']['post_date'].".jpg");
			@unlink("tkk2/".$arr['tkk2']['full_text']);
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=tkk2&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=tkk4&category=1\"><B>กลับหน้า จัดการ</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk2_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLevelUsersch($_SESSION['usersch_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$db->del(TB_TKK2," id='".$_GET[id]."' ");
			$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_TKK2." WHERE id='".$_GET['id']."' ");
			$arr['tkk2'] = $db->fetch($res['tkk2']);
			$db->del(TB_TKK2," id='".$_GET['id']."' "); 

			@unlink("tkk2data/".$arr['tkk2']['post_date'].".txt");
			@unlink("tkk2icon/".$arr['tkk2']['post_date'].".jpg");
			@unlink("tkk2/".$arr['tkk2']['full_text']);
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=tkk4&category=1\"><B>กลับหน้ารับหนังสือ/B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
?>
</div>