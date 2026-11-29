<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
 <?php 
 if($_GET['op'] == "tkk4_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีเพิ่ม Database
if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$query = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($query);

//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$query = $db->select_query("SELECT * FROM ".TB_TKK4." WHERE id='".$_GET['id']."' ");
		$arr['tkk4'] = $db->fetch($query);

	$FILES = $_FILES['filesw'];
		if (!$_POST['SKA2']){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();

			  		//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK4,array(
			"category"=>"$_POST[CATEGORY]",
			"ska2"=>"$_POST[SKA2]",
			"post_date"=>"".TIMESTAMP."",
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();
} else {
			//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$db->update_db(TB_TKK4,array(
			"category"=>"$_POST[CATEGORY]",
			"ska2"=>"$_POST[SKA2]",
			"post_date"=>"".TIMESTAMP."",
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();
}
if ($filesw != '' ){
            
			  	
}
	
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><FONT COLOR=\"#336600\"><B>ได้ทำการส่งเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=tkk4&file=updatetabain&op=tkk4_read&category=".$arr['user']['id']."\"><B>กลับหน้าแก้ไขหนังสือฉบับนี้</B></A>";
$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=tkk4&file=updatebook&op=tkk4_read&category=".$arr['user']['id']."\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk4_edit"){
	//////////////////////////////////////////// กรณีเพิ่ม Form
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){

		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$query = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($query);
		
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$query = $db->select_query("SELECT * FROM ".TB_TKK4."  WHERE id='".$_GET['id']."' ");
		$arr['tkk4'] = $db->fetch($query);
		$db->closedb ();
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$query1 = $db->select_query("SELECT * FROM ".TB_TKK4_COMMENT." WHERE tkk4_id='".$arr['tkk4']['id']."' ORDER BY id DESC LIMIT 1");
		$arr['comment'] = $db->fetch($query1);
		$db->closedb();
		$__has_received = (!empty($arr['comment']) && ($arr['comment']['tkk4_id'] ?? '') == ($arr['tkk4']['id'] ?? ''));
		?>
<div class="container-md py-3 px-2 px-md-3" style="max-width:780px;">
	<form name="myform" method="post" action="?name=tkk4&file=editbackschool&op=tkk4_edit&action=edit&id=<?=htmlspecialchars((string)($_GET['id'] ?? ''), ENT_QUOTES, 'UTF-8');?>" enctype="multipart/form-data" id="myform">
		<input type="hidden" name="CATEGORY" value="">
		<input type="hidden" name="SKA2" value="2">

		<div class="card border-0 shadow-sm" style="border-radius:14px;overflow:hidden;">
			<div class="card-header bg-light border-bottom py-3 px-3 px-md-4">
				<h5 class="mb-0 fw-bold text-dark">↩️ ดึงกลับหนังสือส่ง</h5>
				<?php if (!empty($arr['tkk4']['topic'])): ?>
					<div class="text-muted small mt-1">เรื่อง <?=htmlspecialchars((string)$arr['tkk4']['topic'], ENT_QUOTES, 'UTF-8');?></div>
				<?php endif; ?>
			</div>
			<div class="card-body p-3 p-md-4 text-center">
				<?php if ($__has_received): ?>
					<div class="alert alert-warning text-start mb-4" role="alert">
						<div class="fw-bold mb-1">⚠️ มีหน่วยงานรับเอกสารแล้ว</div>
						<div class="small mb-2">กรุณาลบรายชื่อหน่วยงานที่รับเอกสารแล้วก่อนกดบันทึกดึงกลับ</div>
						<a href="popup.php?name=tkk4&file=editrub&op=tkk4_edit&id=<?=htmlspecialchars((string)$arr['tkk4']['id'], ENT_QUOTES, 'UTF-8');?>" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 1000} )" class="highslide btn btn-warning btn-sm fw-semibold">
							คลิกที่นี่เพื่อลบรายชื่อหน่วยงานที่รับเอกสารแล้ว
						</a>
					</div>
				<?php endif; ?>

				<div class="d-flex flex-wrap justify-content-center gap-2">
					<button type="button" class="btn btn-outline-secondary px-4 py-2 fw-semibold" style="min-height:44px;" onclick="history.back();">
						&larr; ย้อนกลับ
					</button>
					<button type="submit" name="submit" class="btn btn-primary px-5 py-2 fw-semibold" style="min-height:44px;">
						บันทึกดึงกลับ
					</button>
				</div>
			</div>
		</div>
	</form>
</div>
<?php 
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk4_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$query = $db->select_query("SELECT * FROM ".TB_TKK4." WHERE id='".$value."' ");
			$arr['tkk4'] = $db->fetch($query);
			$db->del(TB_TKK4," id='".$value."' "); 

			@unlink("tkk4data/".$arr['tkk4']['post_date'].".txt");
			@unlink("tkk4icon/".$arr['tkk4']['post_date'].".jpg");
			@unlink("tkk4/".$arr['tkk4']['full_text']);
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=tkk4&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=tkk4&file=addschool&op=tkk4_add\"><B>ส่งหนังสือถึงโรงเรียนใหม่</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk4_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$db->del(TB_TKK4," id='".$_GET[id]."' ");
			$query = $db->select_query("SELECT * FROM ".TB_TKK4." WHERE id='".$_GET['id']."' ");
			$arr['tkk4'] = $db->fetch($query);
			$db->del(TB_TKK4," id='".$_GET['id']."' "); 

			@unlink("tkk4data/".$arr['tkk4']['post_date'].".txt");
			@unlink("tkk4icon/".$arr['tkk4']['post_date'].".jpg");
			@unlink("tkk4/".$arr['tkk4']['full_text']);
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=tkk4&file=addschool&op=tkk4_add\"><B>ส่งหนังสือถึงโรงเรียนใหม่</B></A>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
?>
