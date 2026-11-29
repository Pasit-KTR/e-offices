<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<link href="style_web.css" rel="stylesheet" type="text/css" />
<div class="container-md py-3 px-2 px-sm-3" style="max-width: 820px;">

<?php 
 if($_GET['op'] == "supper_add" AND $_GET['action'] == "add"){
	//////////////////////////////////////////// กรณีเพิ่ม Database
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		require("includes/class.resizepic.php");
			$FILE = $_FILES['files1'];
		if (!$_POST['SUPPER_ID']){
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
			$file_size=10024;
//ตรวจสอบชนิดของไฟล์
	if ($file_size>"10024"){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณาใช้ไฟล์ .pdf .doc .xls .zip ')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}
//ตรวจสอบชนิดของไฟล์
	if (($upload_file!="image/gif")  AND ($upload_file!="image/jpg") AND  ($upload_file!="image/jpeg")AND ($upload_file!="image/png")){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณาใช้ไฟล์ jpg , gif ,png ')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}

#แปลงนามสกุล และทำการ upload
if( $upload_file == "image/gif" )
				{
						$filename = $upload_name.".gif";
				}
		if( $upload_file == "image/jpg" )
				{
						$filename = $upload_name.".jpg";
				}

				if( $upload_file == "image/png" )
				{
						$filename = $upload_name.".png";
				}

							if( $upload_file == "image/jpeg" )
				{
						$filename = $upload_name.".jpg";
				}
				$new1_upload = $upload_time.$filename;
copy($_FILES["files1"]["tmp_name"], DATA_DIR."/supper/$new1_upload");		
			$original_image = DATA_DIR."/supper/$new1_upload" ;
			$desired_width = _ISUPER_W ;
			$desired_height = _ISUPER_H ;
			$image = new hft_image($original_image);
			$image->resize($desired_width, $desired_height, '0');
			$image->output_resized(DATA_DIR."/supper/$new1_upload");
//======================================================== END ======= UPLOAD 4 ============

//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->add_db(TB_SUPPERFILE,array(
			"supper_id"=>"$_POST[SUPPER_ID]",
			"name"=>"$_POST[NAME]",
			"post_date"=>"".TIMESTAMP."",
			"full_text"=>"$new1_upload"));
		$db->closedb ();
} else {
			//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->add_db(TB_SUPPERFILE,array(
			"supper_id"=>"$_POST[SUPPER_ID]",
			"name"=>"$_POST[NAME]",
			"post_date"=>"".TIMESTAMP.""));
		$db->closedb ();
}

		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการเพิ่ม  เข้าสู่ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=supper&file=bookperson&category=".$arr['user']['id']."&id='".$_GET['id']."' \">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "supper_add"){
	//////////////////////////////////////////// กรณีเพิ่ม Form
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
	//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['supper'] = $db->select_query("SELECT * FROM ".TB_SUPPER." WHERE id='".$_GET['id']."' ");
		$arr['supper'] = $db->fetch($res['supper']);
		$db->closedb ();
		?>
	<div class="card border-0 shadow-sm overflow-hidden">
		<div class="card-header bg-primary text-white py-3 px-3 px-sm-4 d-flex align-items-center justify-content-between">
			<h5 class="mb-0 fw-bold fs-6">📎 แนบไฟล์บันทึกข้อความ</h5>
		</div>
		<div class="card-body p-3 p-sm-4">
			<form name="myform" method="post" action="?name=supper&amp;file=addfile&amp;op=supper_add&amp;action=add" enctype="multipart/form-data" id="myform">
				<input type="hidden" name="SUPPER_ID" value="<?=$arr['supper']['id'];?>">

				<div class="row g-3">
					<div class="col-12">
						<div class="p-3 rounded bg-light border">
							<div class="small text-muted mb-1">เรื่อง</div>
							<div class="fw-semibold text-dark"><?=htmlspecialchars((string)($arr['supper']['topic'] ?? '-'), ENT_QUOTES, 'UTF-8');?></div>
						</div>
					</div>

					<div class="col-12 col-md-6">
						<label for="NAME" class="form-label fw-semibold small mb-1">ชื่อเอกสาร</label>
						<input type="text" id="NAME" name="NAME" class="form-control" placeholder="ระบุชื่อเอกสาร">
					</div>

					<div class="col-12 col-md-6">
						<label for="files1" class="form-label fw-semibold small mb-1">ไฟล์แนบ</label>
						<input type="file" id="files1" name="files1" class="form-control" accept="image/jpeg,image/png,image/gif">
						<div class="form-text">รองรับไฟล์รูปภาพ .jpg, .png, .gif</div>
					</div>

					<div class="col-12 pt-2 d-flex flex-wrap gap-2 justify-content-end">
						<button type="button" class="btn btn-outline-secondary" onclick="history.back()">ย้อนกลับ</button>
						<button type="submit" name="submit" class="btn btn-primary fw-semibold px-4">📤 บันทึกการส่ง</button>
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
}else if($_GET['op'] == "supper_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['supperfile'] = $db->select_query("SELECT * FROM ".SUPPERFILE." WHERE id='".$value."' ");
			$arr['supperfile'] = $db->fetch($res['supperfile']);
			$db->del(TB_SUPPERFILE," id='".$value."' "); 

			@unlink(DATA_DIR."/supper/".$arr['supperfile']['full_text']);
			$db->closedb ();
		}

	}else{
	}
}
else if($_GET['op'] == "supper_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$db->del(TB_supper," id='".$_GET[id]."' ");
			$res['supperfile'] = $db->select_query("SELECT * FROM ".TB_SUPPERFILE." WHERE id='".$_GET['id']."' ");
			$arr['supperfile'] = $db->fetch($res['supperfile']);
			$db->del(TB_SUPPERFILE," id='".$_GET['id']."' "); 

			@unlink(DATA_DIR."/supper/".$arr['supperfile']['full_text']);
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=supper&file=bookperson&op=supper_read&category=".$arr['user']['id']."\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
?>

			<!-- user -->
</div>