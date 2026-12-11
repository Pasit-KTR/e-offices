<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
// ห้ามเจ้าของประกาศแก้ไขประกาศของตนเอง
if (($_GET['op'] ?? '') === 'publish_edit') {
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$__ru = $db->select_query("SELECT id FROM ".TB_user." WHERE username='".mysql_real_escape_string((string)$_SESSION['user_user'])."' LIMIT 1");
	$__me = $__ru ? $db->fetch($__ru) : array();
	$__rp = $db->select_query("SELECT posted FROM ".TB_PUBLISH." WHERE id='".intval($_GET['id'] ?? 0)."' LIMIT 1");
	$__pb = $__rp ? $db->fetch($__rp) : array();
	if (!empty($__me['id']) && (int)($__pb['posted'] ?? 0) === (int)$__me['id']) {
		echo '<div class="container-md py-4" style="max-width:820px;"><div class="alert alert-warning">เจ้าของประกาศไม่สามารถแก้ไขประกาศได้</div><a href="?name=publish&amp;file=tabainpublish" class="btn btn-outline-secondary btn-sm">&larr; กลับทะเบียนประกาศ</a></div>';
		return;
	}
}
?>

<div class="container-md py-3" style="max-width: 820px;">
<?php 
 if($_GET['op'] == "publish_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีเพิ่ม Database
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['publish'] = $db->select_query("SELECT * FROM ".TB_PUBLISH." WHERE id='".$_GET['id']."' ");
		$arr['publish'] = $db->fetch($res['publish']);
		$db->closedb ();
				$FILE = $_FILES['files1'];
			$FILE = $_FILES['files2'];
			$FILE = $_FILES['files3'];
			$FILE = $_FILES['files4'];
		if (!$_POST['CATEGORY'] ){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}
//==========================================================================================
//======================================================== BEGIN ===== UPLOAD 1 ============
//==========================================================================================
 if($_FILES["files1"]["tmp_name"] != "")
{
			$upload = $_FILES["files1"]["tmp_name"];
			$upload_file = $_FILES["files1"]["type"];
			require 'includes/gen_file_name.php';
			$upload_time=$gen_file_name;
//ตรวจสอบชนิดของไฟล์
	if (( $upload_file!="application/pdf" ) AND ($upload_file!="application/msword") AND ($upload_file!="application/vnd.ms-excel") AND ($upload_file!="application/vnd.openxmlformats-officedocument.wordprocessingml.document") AND ($upload_file!="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet") AND ($upload_file!="application/x-zip-compressed")){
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
				$new1_upload = $upload_time.$filename;
copy($_FILES["files1"]["tmp_name"], DATA_DIR."/publish/$new1_upload");		
//======================================================== BEGIN ===== UPLOAD 2 ============
 if($_FILES["files2"]["tmp_name"] != "")
{
			$upload = $_FILES["files2"]["tmp_name"];
			$upload_file = $_FILES["files2"]["type"];
			require 'includes/gen_file_name.php';
			$upload_time=$gen_file_name;
//ตรวจสอบชนิดของไฟล์
	if (( $upload_file!="application/pdf" ) AND ($upload_file!="application/msword") AND ($upload_file!="application/vnd.ms-excel") AND ($upload_file!="application/vnd.openxmlformats-officedocument.wordprocessingml.document") AND ($upload_file!="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet") AND ($upload_file!="application/x-zip-compressed")){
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
								$new2_upload = $upload_time.$filename;
			
copy($_FILES["files2"]["tmp_name"], DATA_DIR."/publish/$new2_upload");		
//======================================================== BEGIN ===== UPLOAD 3 ============
 if($_FILES["files3"]["tmp_name"] != "")
{
			$upload = $_FILES["files3"]["tmp_name"];
			$upload_file = $_FILES["files3"]["type"];
			require 'includes/gen_file_name.php';
			$upload_time=$gen_file_name;
//ตรวจสอบชนิดของไฟล์
	if (( $upload_file!="application/pdf" ) AND ($upload_file!="application/msword") AND ($upload_file!="application/vnd.ms-excel") AND ($upload_file!="application/vnd.openxmlformats-officedocument.wordprocessingml.document") AND ($upload_file!="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet") AND ($upload_file!="application/x-zip-compressed")){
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
								$new3_upload = $upload_time.$filename;
			
copy($_FILES["files3"]["tmp_name"], DATA_DIR."/publish/$new3_upload");		
//======================================================== BEGIN ===== UPLOAD 4 ============
 if($_FILES["files4"]["tmp_name"] != "")
{
			$upload = $_FILES["files4"]["tmp_name"];
			$upload_file = $_FILES["files4"]["type"];
			require 'includes/gen_file_name.php';
			$upload_time=$gen_file_name;
//ตรวจสอบชนิดของไฟล์
	if (( $upload_file!="application/pdf" ) AND ($upload_file!="application/msword") AND ($upload_file!="application/vnd.ms-excel") AND ($upload_file!="application/vnd.openxmlformats-officedocument.wordprocessingml.document") AND ($upload_file!="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet") AND ($upload_file!="application/x-zip-compressed")){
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
								$new4_upload = $upload_time.$filename;
			
copy($_FILES["files4"]["tmp_name"], DATA_DIR."/publish/$new4_upload");		
//======================================================== END ======= UPLOAD 4 ============
}
}
}
			  		//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_PUBLISH,array(
			"category"=>"$_POST[CATEGORY]",
			"topic"=>"".htmlspecialchars($_POST['TOPIC'])."",
			"date"=>"".htmlspecialchars($_POST['DATE'])."",
			"posted"=>"$_POST[POSTED]",
			"post_date"=>"".TIMESTAMP."",
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1",
				"full_text"=>"$new1_upload",
			"full_texts"=>"$new2_upload",
			"full_textu"=>"$new3_upload",
			"full_texto"=>"$new4_upload"
		)," id=$_GET[id] ");
		$db->closedb ();
} else {
			//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$db->update_db(TB_PUBLISH,array(
			"category"=>"$_POST[CATEGORY]",
			"topic"=>"".htmlspecialchars($_POST['TOPIC'])."",
			"date"=>"".htmlspecialchars($_POST['DATE'])."",
			"posted"=>"$_POST[POSTED]",
			"post_date"=>"".TIMESTAMP."",
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();
}
	
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการเพิ่ม  เข้าสู่ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
	$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=publish&file=tabainpublish\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "publish_edit"){
	//////////////////////////////////////////// กรณีเพิ่ม Form
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){

	//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['publish'] = $db->select_query("SELECT * FROM ".TB_PUBLISH." WHERE id='".$_GET['id']."' ");
		$arr['publish'] = $db->fetch($res['publish']);
		$db->closedb ();
         	
		?>
<div class="card border-0 shadow-sm rounded-3">
	<div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between flex-wrap gap-2">
		<h5 class="mb-0 fw-bold text-primary">📢 แก้ไขประกาศ / เอกสารเผยแพร่</h5>
		<span class="badge bg-primary-subtle text-primary border border-primary-subtle">ฉบับที่ <?=htmlspecialchars((string)($arr['publish']['tabain'] ?? ''), ENT_QUOTES, 'UTF-8');?></span>
	</div>
	<div class="card-body p-3 p-md-4">
		<form name="myform" method="post" action="?name=publish&file=edit&op=publish_edit&action=edit&id=<?=htmlspecialchars((string)($_GET['id'] ?? ''), ENT_QUOTES, 'UTF-8');?>" enctype="multipart/form-data" id="myform">
			<input type="hidden" name="CATEGORY" value="o">
			<input type="hidden" name="POSTED" value="<?=htmlspecialchars((string)($arr['user']['id'] ?? ''), ENT_QUOTES, 'UTF-8');?>">

			<div class="row g-3">
				<div class="col-12">
					<label for="pub_topic" class="form-label fw-semibold">เรื่อง</label>
					<input type="text" class="form-control" name="TOPIC" id="pub_topic" value="<?=htmlspecialchars((string)($arr['publish']['topic'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
				</div>
				<div class="col-12 col-md-6">
					<label for="pub_date" class="form-label fw-semibold">ประกาศ ณ วันที่</label>
					<input type="date" class="form-control" name="DATE" id="pub_date" value="<?=htmlspecialchars((string)(($arr['publish']['date'] ?? '') !== '' ? $arr['publish']['date'] : ($_GET['dates'] ?? '')), ENT_QUOTES, 'UTF-8');?>">
				</div>
				<div class="col-12">
					<div class="p-3 bg-light rounded border">
						<div class="fw-semibold mb-2">📎 ไฟล์แนบเอกสาร <span class="text-muted fw-normal small">(.pdf, .doc, .docx, .xls, .xlsx, .zip)</span></div>
						<div class="row g-3">
							<div class="col-12 col-md-6">
								<label for="pub_files1" class="form-label small fw-semibold mb-1">ไฟล์แนบ 1</label>
								<input type="file" class="form-control form-control-sm" name="files1" id="pub_files1">
							</div>
							<div class="col-12 col-md-6">
								<label for="pub_files2" class="form-label small fw-semibold mb-1">ไฟล์แนบ 2</label>
								<input type="file" class="form-control form-control-sm" name="files2" id="pub_files2">
							</div>
							<div class="col-12 col-md-6">
								<label for="pub_files3" class="form-label small fw-semibold mb-1">ไฟล์แนบ 3</label>
								<input type="file" class="form-control form-control-sm" name="files3" id="pub_files3">
							</div>
							<div class="col-12 col-md-6">
								<label for="pub_files4" class="form-label small fw-semibold mb-1">ไฟล์แนบ 4</label>
								<input type="file" class="form-control form-control-sm" name="files4" id="pub_files4">
							</div>
						</div>
					</div>
				</div>
				<div class="col-12 d-flex flex-wrap justify-content-end gap-2 pt-2 border-top">
					<button type="button" class="btn btn-outline-secondary" onclick="history.back()">ย้อนกลับ</button>
					<button type="submit" name="submit" value="บันทึกแก้ไข" class="btn btn-primary px-4">💾 บันทึกแก้ไข</button>
				</div>
			</div>
		</form>
	</div>
</div>
<?php 
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "publish_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['publish'] = $db->select_query("SELECT * FROM ".TB_PUBLISH." WHERE id='".$value."' ");
			$arr['publish'] = $db->fetch($res['publish']);
			$db->del(TB_PUBLISH," id='".$value."' "); 

			@unlink("publishdata/".$arr['publish']['post_date'].".txt");
			@unlink("publishicon/".$arr['publish']['post_date'].".jpg");
			@unlink("publish/".$arr['publish']['full_text']);
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=publish&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"index.php\"></B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "publish_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$db->del(TB_PUBLISH," id='".$_GET[id]."' ");
			$res['publish'] = $db->select_query("SELECT * FROM ".TB_PUBLISH." WHERE id='".$_GET['id']."' ");
			$arr['publish'] = $db->fetch($res['publish']);
			$db->del(TB_PUBLISH," id='".$_GET['id']."' "); 

			@unlink("publishdata/".$arr['publish']['post_date'].".txt");
			@unlink("publishicon/".$arr['publish']['post_date'].".jpg");
			@unlink("publish/".$arr['publish']['full_text']);
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=publish&file=addschool&op=publish_add\"><B>ส่งหนังสือถึงโรงเรียนใหม่</B></A>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
?>
</div>