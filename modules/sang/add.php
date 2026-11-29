<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<script language="JavaScript">

//******************************************
function checkregis() {

if(document.myform.TOPIC.value=="") {
alert("กรุณากรอกเรื่อง") ;
document.myform.TOPIC.focus() ;
return false ;
}
if(document.myform.DATE.value=="") {
alert("กรุณาเลือกวันเดือนปี") ;
document.myform.DATE.focus() ;
return false ;
}
if(document.myform.DATE1.value=="") {
alert("กรุณาเลือกวันเดือนปี") ;
document.myform.DATE1.focus() ;
return false ;
}

//********************************************
}
</script>
<div class="container-md py-3" style="max-width: 820px;">
<?php 
 if($_GET['op'] == "kamsang_add" AND $_GET['action'] == "add"){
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
		$res['kamsnag'] = $db->select_query("SELECT * FROM ".TB_SANG." WHERE  year='".$arr['year']['name']."' ORDER BY id DESC LIMIT 1 ");
		$arr['kamsnag'] = $db->fetch($res['kamsnag']);
         $newid=$arr['kamsnag']['idtabain']+1;
		$db->closedb ();
		if (!$_POST['CATEGORY']){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
}
	//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->add_db(TB_SANG,array(
			"idtabain"=>"$newid",
			"year"=>$_POST['YEAR'],
			"category"=>$_POST['CATEGORY'],
			"cate"=>$_POST['CATE'],
			"topic"=>$_POST['TOPIC'],
			"date"=>$_POST['DATE'],
			"date1"=>$_POST['DATE1'],
			"posted"=>$_POST['POSTED'],
			"post_date"=>"".TIMESTAMP."",
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1"));
		$db->closedb ();
} else {
			//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$db->add_db(TB_SANG,array(
			"idtabain"=>"$newid",
			"year"=>$_POST['YEAR'],
			"category"=>$_POST['CATEGORY'],
			"cate"=>$_POST['CATE'],
			"topic"=>$_POST['TOPIC'],
			"date"=>$_POST['DATE'],
			"date1"=>$_POST['DATE1'],
			"posted"=>$_POST['POSTED'],
			"post_date"=>"".TIMESTAMP."",
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1",));
		$db->closedb ();
}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการเพิ่ม  เข้าสู่ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=sang\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";


	echo $ProcessOutput ;
}
else if($_GET['op'] == "kamsang_add"){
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
<?php 
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
?>
<div class="card border-0 shadow-sm rounded-3">
	<div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between flex-wrap gap-2">
		<h5 class="mb-0 fw-bold text-primary">📜 ระบบออกเลขคำสั่ง หนังสือลับ</h5>
		<span class="badge bg-light text-secondary border">ปี <?=htmlspecialchars((string)($arr['year']['name'] ?? ''), ENT_QUOTES, 'UTF-8');?></span>
	</div>
	<div class="card-body p-3 p-md-4">
		<form name="myform" method="post" action="?name=sang&file=add&op=kamsang_add&action=add" enctype="multipart/form-data" id="myform" onsubmit="return checkregis()">
			<input type="hidden" name="YEAR" value="<?=htmlspecialchars((string)($arr['year']['name'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
			<input type="hidden" name="CATEGORY" value="o">
			<input type="hidden" name="CATE" value="<?=htmlspecialchars((string)($arr['user']['id'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
			<input type="hidden" name="POSTED" value="<?=htmlspecialchars((string)($arr['user']['category_name'] ?? ''), ENT_QUOTES, 'UTF-8');?>">

			<div class="row g-3">
				<div class="col-12">
					<label for="sang_topic" class="form-label fw-semibold">เรื่อง <span class="text-danger">*</span></label>
					<input type="text" class="form-control" name="TOPIC" id="sang_topic" placeholder="ระบุเรื่องคำสั่ง">
				</div>
				<div class="col-12 col-md-6">
					<label for="sang_date" class="form-label fw-semibold">ทั้งนี้ตั้งแต่วันที่ <span class="text-danger">*</span></label>
					<input type="date" class="form-control" name="DATE" id="sang_date" value="<?=htmlspecialchars((string)($_GET['dates'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
				</div>
				<div class="col-12 col-md-6">
					<label for="sang_date1" class="form-label fw-semibold">สั่ง ณ วันที่ <span class="text-danger">*</span></label>
					<input type="date" class="form-control" name="DATE1" id="sang_date1" value="<?=htmlspecialchars((string)($_GET['dates'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
				</div>
				<div class="col-12 d-flex flex-wrap justify-content-end gap-2 pt-2 border-top">
					<button type="button" class="btn btn-outline-secondary" onclick="history.back()">ย้อนกลับ</button>
					<button type="submit" name="submit" value="บันทึกออกเลข" class="btn btn-primary px-4">💾 บันทึกออกเลข</button>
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
?>
</div>