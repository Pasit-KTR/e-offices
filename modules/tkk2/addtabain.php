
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
		if (!$_POST['CATEGORY']  ){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}//ตรวจสอบมี user นี้หรือยัง
$res['tkk2'] = $db->select_query("SELECT id FROM ".TB_TKK2." WHERE idtabain='".addslashes(htmlspecialchars($_POST['IDTABAIN']))."' and year='".$arr['year']['name']."' ");
	$rows['tkk2'] = $db->rows($res['tkk2']); 
	$db->closedb ();
		if($rows['tkk2']){
			echo "<script language='javascript'>" ;
			echo "alert('เลขทะเบียนรับ ".str_replace(array('\\', "\r", "\n"), '', htmlspecialchars((string)($_POST['IDTABAIN'] ?? ''), ENT_QUOTES, 'UTF-8'))."')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->add_db(TB_TKK2,array(
			"year"=>"$_POST[YEAR]",
			"idtabain"=>"$_POST[IDTABAIN]",
			"category"=>"$_POST[CATEGORY]",
			"posted"=>"$_POST[POSTED]",
			"edit"=>"5",
			"post_date"=>"".TIMESTAMP."",
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1",));
		$db->closedb ();
} else {
			//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$db->add_db(TB_TKK2,array(
			"year"=>"$_POST[YEAR]",
			"idtabain"=>"$_POST[IDTABAIN]",
			"category"=>"$_POST[CATEGORY]",
			"posted"=>"$_POST[POSTED]",
			"edit"=>"5",
			"post_date"=>"".TIMESTAMP."",
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1",));
		$db->closedb ();
}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการเพิ่ม  เข้าสู่ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=tkk2&file=editrubnew&op=tkk2_edit&category=".$arr['user']['id']."\">";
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
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_TKK2." WHERE  year='".$arr['year']['name']."' ORDER BY id DESC LIMIT 1 ");
		$arr['tkk2'] = $db->fetch($res['tkk2']);
		$db->closedb ();
		$__next_idtabain = intval($arr['tkk2']['idtabain'] ?? 0) + 1;
		?>
<div class="container-md py-3 px-2 px-md-3" style="max-width:780px;">
	<form name="myform" method="post" action="?name=tkk2&file=addtabain&op=tkk2_add&action=add" enctype="multipart/form-data" id="myform">
		<input type="hidden" name="IDTABAIN" value="<?=htmlspecialchars((string)$__next_idtabain, ENT_QUOTES, 'UTF-8');?>">
		<input type="hidden" name="YEAR" value="<?=htmlspecialchars((string)($arr['year']['name'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
		<input type="hidden" name="CATEGORY" value="<?=htmlspecialchars((string)($arr['user']['id'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
		<input type="hidden" name="POSTED" value="<?=htmlspecialchars((string)($arr['user']['id'] ?? ''), ENT_QUOTES, 'UTF-8');?>">

		<div class="card border-0 shadow-sm" style="border-radius:14px;overflow:hidden;">
			<div class="card-header bg-light border-bottom py-3 px-3 px-md-4">
				<h5 class="mb-0 fw-bold text-dark">📥 ลงทะเบียนรับหนังสือนอกระบบ</h5>
				<div class="text-muted small">ขอเลขทะเบียนรับหนังสือ — ปี พ.ศ. <?=htmlspecialchars((string)($arr['year']['name'] ?? ''), ENT_QUOTES, 'UTF-8');?></div>
			</div>
			<div class="card-body p-3 p-md-4 text-center">
				<div class="p-4 rounded-3 bg-light border mb-4">
					<div class="small text-muted mb-1">ปีงบประมาณ / ปี พ.ศ.</div>
					<div class="fs-4 fw-bold text-danger mb-2">ปี <?=htmlspecialchars((string)($arr['year']['name'] ?? ''), ENT_QUOTES, 'UTF-8');?></div>
					<div class="small text-secondary">เลขทะเบียนรับถัดไป: <strong class="text-primary"><?=$__next_idtabain;?></strong></div>
				</div>
				<div class="d-flex flex-wrap justify-content-center gap-2">
					<button type="button" class="btn btn-outline-secondary px-4 py-2 fw-semibold" style="min-height:44px;" onclick="history.back();">
						&larr; ย้อนกลับ
					</button>
					<button type="submit" name="submit" class="btn btn-primary px-5 py-2 fw-semibold" style="min-height:44px;">
						บันทึกขอเลข ทะเบียนรับ
					</button>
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