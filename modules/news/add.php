<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<div class="container-md my-3" style="max-width: 840px;">
<?php 
 if($_GET['op'] == "news_add" AND $_GET['action'] == "add"){
	//////////////////////////////////////////// กรณีเพิ่ม Database
	//if(""""){

		require("includes/class.resizepic.php");
		$FILE = $_FILES['FILE'];
		if (!$_POST['CATEGORY'] OR !$_POST['TOPIC'] OR !$_POST['DETAIL'] OR !$FILE['type']){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}
		if (( $FILE['type']!="image/gif" ) AND ( $FILE['type']!="image/png" ) AND ($FILE['type']!="image/jpg") AND ($FILE['type']!="image/jpeg") AND ($FILE['type']!="image/pjpeg")){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณาใช้ไฟล์นามสกุล jpg เท่านั้น')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}else{
			@copy ($FILE['tmp_name'] , DATA_DIR."/newsicon/".TIMESTAMP.".jpg" );
			$original_image = DATA_DIR."/newsicon/".TIMESTAMP.".jpg" ;
			$desired_width = _INEWS_W ;
			$desired_height = _INEWS_H ;
			$image = new hft_image($original_image);
			$image->resize($desired_width, $desired_height, '0');
			$image->output_resized(DATA_DIR."/newsicon/".TIMESTAMP.".jpg", "JPG");
		}
		//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->add_db(TB_NEWS,array(
			"category"=>"$_POST[CATEGORY]",
			"topic"=>"$_POST[TOPIC]",
			"posted"=>"$_POST[POSTED]",
			"post_date"=>"".TIMESTAMP."",
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"$_POST[ENABLE_COMMENT]"
		));
		$db->closedb ();

		//ทำการสร้างไฟล์ text ของข่าวสาร
		$Filename = TIMESTAMP.".txt";
		$txt_name = DATA_DIR."/newsdata/".$Filename."";
		$txt_open = @fopen("$txt_name", "w");
		is_resource($txt_open) && @fwrite($txt_open, "".$_POST['DETAIL']."");
		if (is_resource($txt_open)) @fclose($txt_open);

		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการเพิ่มข่าวสาร / ประชาสัมพันธ์   เข้าสู่ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"index.php\"><B>กลับหน้าข่าวสาร / ประชาสัมพันธ์ </B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><meta http-equiv='refresh' content='2 ;url=?name=news&file=index'><BR>";
//	}else{
		//กรณีไม่ผ่าน
		//$ProcessOutput = $PermissionFalse ;
	//}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "news_add"){
	//////////////////////////////////////////// กรณีเพิ่ม Form
	//if(CheckLevelUser($_SESSION['user_user'],$_GET[op])){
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
<?php 

	//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE username='".$_SESSION['usersch_user']."' ");
		$arr['usersch'] = $db->fetch($res['usersch']);
		?>
<div class="card border-0 shadow-sm">
	<div class="card-header bg-primary text-white py-3 px-4">
		<h5 class="mb-0 fw-bold">📰 เพิ่มข่าวสาร / ประชาสัมพันธ์</h5>
	</div>
	<div class="card-body p-3 p-md-4">
		<form name="myform" method="post" action="?name=news&file=add&op=news_add&action=add" enctype="multipart/form-data">
			<div class="row g-3">
				<div class="col-12 col-md-8">
					<label class="form-label fw-semibold">หัวข้อ</label>
					<input type="text" name="TOPIC" class="form-control">
				</div>
				<div class="col-12 col-md-4">
					<label class="form-label fw-semibold">หมวดหมู่</label>
					<select name="CATEGORY" class="form-select">
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['category'] = $db->select_query("SELECT * FROM ".TB_NEWS_CAT." ORDER BY sort ");
while ($arr['category'] = $db->fetch($res['category'])){
	   echo "<option value=\"".$arr['category']['id']."\"";
	   echo ">".$arr['category']['category_name']."</option>";
}
$db->closedb ();
?>
					</select>
				</div>
				<div class="col-12">
					<label class="form-label fw-semibold">รูปไอคอนข่าวสาร</label>
					<div class="d-flex flex-column flex-sm-row align-items-sm-center gap-3">
						<img id="view01" name="view01" src="images/news_blank.gif" <?php echo " width=\""._INEWS_W."\" height=\""._INEWS_H."\" ";?> class="rounded border bg-light flex-shrink-0" alt="รูปไอคอนข่าวสาร">
						<div class="flex-grow-1 w-100">
							<input type="file" name="FILE" class="form-control" accept="image/*" onchange="if(this.files && this.files[0]){document.getElementById('view01').src=URL.createObjectURL(this.files[0]);}">
							<div class="form-text">รูปเป็นไฟล์ .jpg .jpeg ขนาด <?php echo _INEWS_W." x "._INEWS_H ;?> Pixels เท่านั้น (หากรูปใหญ่จะย่อให้อัตโนมัติ)</div>
						</div>
					</div>
				</div>
				<div class="col-12">
					<label class="form-label fw-semibold">เนื้อหา</label>
<?php 
include("includes/ckeditor5.php") ;
$oFCKeditor = new FCKeditor('DETAIL') ;
$oFCKeditor->BasePath	= 'FCKeditor/' ;
$oFCKeditor->Width	= '100%' ;
$oFCKeditor->Height	= '300' ;
$oFCKeditor->Value		= $TextContent ;
$oFCKeditor->Create() ;
?>
				</div>
				<input type="hidden" name="POSTED" value="<?=$arr['usersch']['name'];?> <?=$arr['user']['category_name'];?>" readonly>
				<div class="col-12">
					<div class="form-check">
						<input type="checkbox" name="ENABLE_COMMENT" id="enable_comment_add" class="form-check-input" value="1">
						<label class="form-check-label" for="enable_comment_add">อนุญาติให้มีการแสดงความคิดเห็น</label>
					</div>
				</div>
				<div class="col-12 pt-2 d-flex flex-wrap gap-2">
					<button type="submit" name="submit" value=" ส่งข้อความ " class="btn btn-primary px-4">💾 ส่งข้อความ</button>
					<button type="reset" name="reset" value=" เคลีย " class="btn btn-outline-secondary px-4">ล้างข้อมูล</button>
				</div>
			</div>
		</form>
	</div>
</div>
<?php 
	//}else{
		//กรณีไม่ผ่าน
		//echo  $PermissionFalse ;
//	}
	}
else if($_GET['op'] == "news_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไข Database Edit
//	if($_SESSION['admin_user']<>"" || $arr[user]<>""){
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['news'] = $db->select_query("SELECT * FROM ".TB_NEWS." WHERE id='".$_GET['id']."' ");
		$arr['news'] = $db->fetch($res['news']);
		$db->closedb ();
		require("includes/class.resizepic.php");
		$FILE = $_FILES['FILE'];
		if (!$_POST['CATEGORY'] OR !$_POST['TOPIC'] OR !$_POST['HEADLINE'] OR !$_POST['DETAIL']){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}
		if ((( $FILE['type']!="image/gif" ) AND ($FILE['type']!="image/jpg") AND ($FILE['type']!="image/jpeg") AND ($FILE['type']!="image/pjpeg")) AND $FILE['size']){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณาใช้ไฟล์นามสกุล jpg เท่านั้น')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}else{
			@copy ($FILE['tmp_name'] , DATA_DIR."/newsicon/".$arr['news']['post_date'].".jpg" );
			$original_image = DATA_DIR."/newsicon/".$arr['news']['post_date'].".jpg" ;
			$desired_width = _INEWS_W ;
			$desired_height = _INEWS_H ;
			$image = new hft_image($original_image);
			$image->resize($desired_width, $desired_height, '0');
			$image->output_resized(DATA_DIR."/newsicon/".$arr['news']['post_date'].".jpg", "JPG");
		}
		//ทำการแก้ไขข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_NEWS,array(
			"category"=>"$_POST[CATEGORY]",
			"topic"=>"".htmlspecialchars($_POST['TOPIC'])."",
			//BUG-001: web_news has no headline column (the update failed); the summary field is not stored
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"$_POST[ENABLE_COMMENT]"
		)," id=".$_GET['id']."");
		$db->closedb ();

		//ทำการสร้างไฟล์ text ของข่าวสาร
		$Filename = $arr['news']['post_date'].".txt";
		$txt_name = DATA_DIR."/newsdata/".$Filename."";
		$txt_open = @fopen("$txt_name", "w");
		is_resource($txt_open) && @fwrite($txt_open, "".$_POST['DETAIL']."");
		if (is_resource($txt_open)) @fclose($txt_open);

		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการแก้ไขข่าวสาร / ประชาสัมพันธ์   เข้าสู่ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=news\"><B>กลับหน้า จัดการข่าวสาร / ประชาสัมพันธ์ </B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><meta http-equiv='refresh' content='2 ;url=?name=news&file=index2'><BR>";
	//}else{
		//กรณีไม่ผ่าน
		//$ProcessOutput = $PermissionFalse ;
	//}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "news_edit"){
	//////////////////////////////////////////// กรณีแก้ไข Form
//if($_SESSION['admin_user']<>"" || $arr[user]<>""){
	//	CheckUser($_SESSION['admin_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['news'] = $db->select_query("SELECT * FROM ".TB_NEWS." WHERE id='".$_GET['id']."' ");
		$arr['news'] = $db->fetch($res['news']);
		$db->closedb ();

		//อ่านค่าจากไฟล์ Text เพื่อแก้ไข
		$FileNewsTopic = DATA_DIR."/newsdata/".$arr['news']['post_date'].".txt";
		$file_open = @fopen($FileNewsTopic, "r");
		$TextContent = (is_resource($file_open) && ($__sz = (int)@filesize($FileNewsTopic)) > 0 ? @fread($file_open, $__sz) : "");
		if (is_resource($file_open)) @fclose($file_open);
		$TextContent = stripslashes($TextContent);
?>
<div class="card border-0 shadow-sm">
	<div class="card-header bg-primary text-white py-3 px-4">
		<h5 class="mb-0 fw-bold">✏️ แก้ไขข่าวสาร / ประชาสัมพันธ์</h5>
	</div>
	<div class="card-body p-3 p-md-4">
		<form name="myform" method="post" action="?name=news&file=add&op=news_edit&action=edit&id=<?=$_GET['id'];?>" enctype="multipart/form-data">
			<div class="row g-3">
				<div class="col-12 col-md-8">
					<label class="form-label fw-semibold">หัวข้อ</label>
					<input type="text" name="TOPIC" class="form-control" value="<?=$arr['news']['topic'];?>">
				</div>
				<div class="col-12 col-md-4">
					<label class="form-label fw-semibold">หมวดหมู่</label>
					<select name="CATEGORY" class="form-select">
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['category'] = $db->select_query("SELECT * FROM ".TB_NEWS_CAT." ORDER BY sort ");
while ($arr['category'] = $db->fetch($res['category'])){
	   echo "<option value=\"".$arr['category']['id']."\"";
	   if($arr['category']['id'] == $arr['news']['category']){echo " Selected";}
	   echo ">".$arr['category']['category_name']."</option>";
}
$db->closedb ();
?>
					</select>
				</div>
				<div class="col-12">
					<label class="form-label fw-semibold">รายละเอียดย่อสั้นๆ</label>
					<input type="text" name="HEADLINE" class="form-control" value="<?=$arr['news']['headline'];?>">
				</div>
				<div class="col-12">
					<label class="form-label fw-semibold">รูปไอคอนข่าวสาร</label>
					<div class="d-flex flex-column flex-sm-row align-items-sm-center gap-3">
						<img id="view01" name="view01" src="data/newsicon/<?=$arr['news']['post_date'];?>.jpg" <?php echo " width=\""._INEWS_W."\" height=\""._INEWS_H."\" ";?> class="rounded border bg-light flex-shrink-0" alt="รูปไอคอนข่าวสาร">
						<div class="flex-grow-1 w-100">
							<input type="file" name="FILE" class="form-control" accept="image/*" onchange="if(this.files && this.files[0]){document.getElementById('view01').src=URL.createObjectURL(this.files[0]);}">
							<div class="form-text">รูปเป็นไฟล์ .jpg .jpeg ขนาด <?php echo _INEWS_W." x "._INEWS_H ;?> Pixels เท่านั้น (หากรูปใหญ่จะย่อให้อัตโนมัติ)</div>
						</div>
					</div>
				</div>
				<div class="col-12">
					<label class="form-label fw-semibold">เนื้อหา</label>
<?php 
include("includes/ckeditor5.php") ;
$oFCKeditor = new FCKeditor('DETAIL') ;
$oFCKeditor->BasePath	= 'FCKeditor/' ;
$oFCKeditor->Width	= '100%' ;
$oFCKeditor->Height	= '500' ;
$oFCKeditor->Value		= $TextContent ;
$oFCKeditor->Create() ;
?>
				</div>
				<div class="col-12">
					<div class="form-check">
						<input type="checkbox" name="ENABLE_COMMENT" id="enable_comment_edit" class="form-check-input" value="1" <?php if($arr['news']['enable_comment']){echo " checked";};?>>
						<label class="form-check-label" for="enable_comment_edit">อนุญาติให้มีการแสดงความคิดเห็น</label>
					</div>
				</div>
				<div class="col-12 pt-2 d-flex flex-wrap gap-2">
					<button type="submit" name="submit" value=" แก้ไข ข่าวสาร / ประชาสัมพันธ์ " class="btn btn-primary px-4">💾 แก้ไข ข่าวสาร / ประชาสัมพันธ์</button>
					<button type="reset" name="reset" value=" เคลีย " class="btn btn-outline-secondary px-4">ล้างข้อมูล</button>
				</div>
			</div>
		</form>
	</div>
</div>
<?php 
	//}else{
		//กรณีไม่ผ่าน
	//	$ProcessOutput = $PermissionFalse ;
	//}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "news_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	//if(CheckLevel($_SESSION['admin_user'],$_GET[op])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['news'] = $db->select_query("SELECT * FROM ".TB_NEWS." WHERE id='".$value."' ");
			$arr['news'] = $db->fetch($res['news']);
			$db->del(TB_NEWS," id='".$value."' "); 
			$db->closedb ();
			@unlink(DATA_DIR."/newsdata/".$arr['news']['post_date'].".txt");
			@unlink(DATA_DIR."/newsicon/".$arr['news']['post_date'].".jpg");
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบข่าวสาร/ประชาสัมพันธ์เรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=news\"><B>กลับหน้า จัดการข่าวสาร/ประชาสัมพันธ์</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	//}else{
		//กรณีไม่ผ่าน
		//$ProcessOutput = $PermissionFalse ;
	//}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "news_del"){
	//////////////////////////////////////////// กรณีลบ Form
	//if(CheckLevel($_SESSION['admin_user'],$_GET[op])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->del(TB_NEWS," id='".$_GET['id']."' "); 
		$db->closedb ();
		@unlink(DATA_DIR."/newsdata/".basename($_GET['prefix']).".txt");
		@unlink(DATA_DIR."/newsicon/".basename($_GET['prefix']).".jpg");
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบข่าวสาร/ประชาสัมพันธ์เรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=news\"><B>กลับหน้า จัดการข่าวสาร/ประชาสัมพันธ์</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	//}else{
		//กรณีไม่ผ่าน
	//	$ProcessOutput = $PermissionFalse ;
//	}
	echo $ProcessOutput ;
}
?>
</div>