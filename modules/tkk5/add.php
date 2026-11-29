<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<div class="container-md my-3" style="max-width: 780px;">
<?php 
 if($_GET['op'] == "tkk5_add" AND $_GET['action'] == "add"){
	//////////////////////////////////////////// กรณีเพิ่ม Database
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){

		//require("includes/class.resizepic.php");
		//$FILE = $_FILES['FILE'];
		if (!$_POST['CATEGORY'] OR !$_POST['TOPIC']){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}
		//if (( $FILE['type']!="image/gif" ) AND ( $FILE['type']!="image/png" ) AND ($FILE['type']!="image/jpg") AND ($FILE['type']!="image/jpeg") AND ($FILE['type']!="image/pjpeg")){
			//echo "<script language='javascript'>" ;
			//echo "alert('กรุณาใช้ไฟล์นามสกุล jpg เท่านั้น')" ;
			//echo "</script>" ;
			//echo "<script language='javascript'>javascript:history.back()</script>";
			//exit();
		//}else{
			//@copy ($FILE['tmp_name'] , "tkk5icon/".TIMESTAMP.".jpg" );
			//$original_image = "tkk5icon/".TIMESTAMP.".jpg" ;
		//	$desired_width = _Itkk5_W ;
			//$desired_height = _Itkk5_H ;
			//$image = new hft_image($original_image);
			//$image->resize($desired_width, $desired_height, '0');
			//$image->output_resized("tkk5icon/".TIMESTAMP.".jpg", "JPG");
		//}
		//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->add_db(TB_TKK5,array(
			"category"=>"$_POST[CATEGORY]",
			"topic"=>"$_POST[TOPIC]",
			"posted"=>"$_POST[POSTED]",
			"post_date"=>"".TIMESTAMP."",
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"$_POST[ENABLE_COMMENT]"
		));
		$db->closedb ();

		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการส่งข่าวด่วน   เข้าสู่ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "</CENTER>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk5_add"){
	//////////////////////////////////////////// กรณีเพิ่ม Form
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
//	CheckUser($_SESSION['admin_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['admin'] = $db->select_query("SELECT * FROM ".TB_ADMIN." WHERE username='".$_SESSION['admin_user']."' ");
		$arr['admin'] = $db->fetch($res['admin']);
		?>
<?php 

	//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		?>
<div class="card border-0 shadow-sm">
	<div class="card-header bg-primary text-white py-3 px-4">
		<h5 class="mb-0 fw-bold">📢 ส่งข่าวด่วน</h5>
	</div>
	<div class="card-body p-3 p-md-4">
		<div class="alert alert-warning py-2 px-3 small fw-semibold mb-3">
			⚠️ การเขียนข่าวด่วน เขียนบรรทัดเดียว ห้ามขึ้นบรรทัดใหม่
		</div>
		<form name="myform" method="post" action="?name=tkk5&file=add&op=tkk5_add&action=add" enctype="multipart/form-data">
			<div class="row g-3">
				<div class="col-12">
					<label class="form-label fw-semibold">ข้อความข่าวด่วน</label>
					<textarea rows="3" name="TOPIC" class="form-control" placeholder="พิมพ์ข้อความข่าวด่วนในบรรทัดเดียว..."></textarea>
				</div>
				<input type="hidden" name="CATEGORY" value="1" readonly>
				<input type="hidden" name="POSTED" value="<?=$arr['usersch']['name'];?> <?=$arr['user']['category_name'];?>" readonly>
				<div class="col-12 pt-2 d-flex flex-wrap gap-2">
					<button type="submit" name="submit" value=" ส่งข้อความ " class="btn btn-primary px-4">📨 ส่งข้อความ</button>
					<button type="reset" name="reset" value=" เคลีย " class="btn btn-outline-secondary px-4">ล้างข้อมูล</button>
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
else if($_GET['op'] == "tkk5_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['tkk5'] = $db->select_query("SELECT * FROM ".TB_TKK5." WHERE id='".$value."' ");
			$arr['tkk5'] = $db->fetch($res['tkk5']);
			$db->del(TB_TKK5," id='".$value."' "); 
			$db->closedb ();
			@unlink("tkk5data/".$arr['tkk5']['post_date'].".txt");
			@unlink("tkk5icon/".$arr['tkk5']['post_date'].".jpg");
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบข่าวสาร/ประชาสัมพันธ์เรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=tkk5\"><B>กลับหน้า จัดการข่าวสาร/ประชาสัมพันธ์</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk5_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->del(TB_TKK5," id='".$_GET['id']."' "); 
		$db->closedb ();
		@unlink("tkk5data/".basename($_GET['prefix']).".txt");
		@unlink("tkk5icon/".basename($_GET['prefix']).".jpg");
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบข่าวสาร/ประชาสัมพันธ์เรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=tkk5\"><B>กลับหน้า จัดการข่าวสาร/ประชาสัมพันธ์</B></A>";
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