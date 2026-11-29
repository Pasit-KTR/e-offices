<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<script language="JavaScript">

//******************************************
function checkregis() {

if(document.myform.DATE.value=="") {
alert("กรุณาเลือกวันเดือนปี") ;
document.myform.DATE.focus() ;
return false ;
}

if(document.myform.TOPIC.value=="") {
alert("กรุณากรอกเรื่อง") ;
document.myform.TOPIC.focus() ;
return false ;
}
if(document.myform.KOM.value=="") {
alert("กรุณากรอกกลุ่มครับ") ;
document.myform.KOM.focus() ;
return false ;
}

//********************************************
}
</script>
<script type="text/javascript">
 function checkboxlimit(checkgroup, limit){
   var checkgroup=checkgroup
   var limit=limit
   for (var i=0; i<checkgroup.length; i++){
      checkgroup[i].onclick=function(){
      var checkedcount=0
      for (var i=0; i<checkgroup.length; i++)
        checkedcount+=(checkgroup[i].checked)? 1 : 0
      if (checkedcount>limit){
         alert("คุณสามารถเลือกได้ไม่เกิน "+limit+" หัวข้อครับ") // กำหนดข้อความที่ต้องการให้ Alert เตือน 
         this.checked=false
         }
      }
   }
}
</script>
<div class="container-md py-3" style="max-width: 820px;">
<?php 
 if($_GET['op'] == "tkk4_add" AND $_GET['action'] == "add"){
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
		$res['tkk4'] = $db->select_query("SELECT * FROM ".TB_SENT." WHERE  year='".$arr['year']['name']."' ORDER BY id DESC LIMIT 1 ");
		$arr['tkk4'] = $db->fetch($res['tkk4']);
         $newid=$arr['tkk4']['idtabain']+1;
		$db->closedb ();
		if (!$_POST['CATEGORY'] OR !$_POST['TOPIC'] OR !$_POST['KOM']OR !$_POST['POSTED'] ){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}
            
	//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->add_db(TB_SENT,array(
			"idtabain"=>"$newid",
			"year"=>"$_POST[YEAR]",
			"category"=>"$_POST[CATEGORY]",
			"praphet"=>"$_POST[PRAPHET]",
			"tabain"=>"$_POST[TABAIN]",
			"date"=>"$_POST[DATE]",
			"topic"=>"$_POST[TOPIC]",
			"kom"=>"$_POST[KOM]",
			"cat"=>"".intval($arr['user']['id'] ?? 0)."",
			"posted"=>"$_POST[POSTED]",
			"post_date"=>"".TIMESTAMP.""));
		$db->closedb ();
} else {
			//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$db->add_db(TB_SENT,array(
			"idtabain"=>"$newid",
			"year"=>"$_POST[YEAR]",
			"category"=>"$_POST[CATEGORY]",
			"praphet"=>"$_POST[PRAPHET]",
			"tabain"=>"$_POST[TABAIN]",
			"date"=>"$_POST[DATE]",
			"topic"=>"$_POST[TOPIC]",
			"kom"=>"$_POST[KOM]",
			"cat"=>"".intval($arr['user']['id'] ?? 0)."",
			"posted"=>"$_POST[POSTED]",
			"post_date"=>"".TIMESTAMP.""));
		$db->closedb ();
}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการเพิ่ม  เข้าสู่ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
	$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=sent\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";

	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk4_add"){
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

		?>
<div class="card border-0 shadow-sm rounded-3">
	<div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between flex-wrap gap-2">
		<h5 class="mb-0 fw-bold text-primary">📤 ออกเลขทะเบียนหนังสือส่ง</h5>
		<span class="badge bg-light text-secondary border">ปี <?=htmlspecialchars((string)($arr['year']['name'] ?? ''), ENT_QUOTES, 'UTF-8');?></span>
	</div>
	<div class="card-body p-3 p-md-4">
		<form name="myform" method="post" action="?name=sent&file=add&op=tkk4_add&action=add" enctype="multipart/form-data" id="myform" onsubmit="return checkregis()">
			<input type="hidden" name="YEAR" value="<?=htmlspecialchars((string)($arr['year']['name'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
			<input type="hidden" name="CATEGORY" value="o">
			<input type="hidden" name="POSTED" value="<?=htmlspecialchars((string)($arr['user']['category_name'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
			<input type="hidden" name="TABAIN" value="<?=htmlspecialchars((string)WEB_ADDRESS, ENT_QUOTES, 'UTF-8');?>">

			<div class="row g-3">
				<div class="col-12">
					<label class="form-label fw-semibold d-block">ประเภทความเร่งด่วน</label>
					<div class="d-flex flex-wrap gap-3 p-2 px-3 bg-light rounded border">
						<div class="form-check form-check-inline mb-0">
							<input class="form-check-input" type="radio" name="PRAPHET" id="sent_praphet1" value="1" checked>
							<label class="form-check-label d-inline-flex align-items-center gap-1" for="sent_praphet1">
								<img src="myoffice/1.png" width="18" height="18" alt=""> ปกติ
							</label>
						</div>
						<div class="form-check form-check-inline mb-0">
							<input class="form-check-input" type="radio" name="PRAPHET" id="sent_praphet2" value="2">
							<label class="form-check-label d-inline-flex align-items-center gap-1" for="sent_praphet2">
								<img src="myoffice/2.png" width="18" height="18" alt=""> ด่วน
							</label>
						</div>
						<div class="form-check form-check-inline mb-0">
							<input class="form-check-input" type="radio" name="PRAPHET" id="sent_praphet3" value="3">
							<label class="form-check-label d-inline-flex align-items-center gap-1" for="sent_praphet3">
								<img src="myoffice/3.png" width="18" height="18" alt=""> ด่วนมาก
							</label>
						</div>
						<div class="form-check form-check-inline mb-0">
							<input class="form-check-input" type="radio" name="PRAPHET" id="sent_praphet4" value="4">
							<label class="form-check-label d-inline-flex align-items-center gap-1" for="sent_praphet4">
								<img src="myoffice/4.png" width="18" height="18" alt=""> ด่วนที่สุด
							</label>
						</div>
					</div>
				</div>

				<div class="col-12 col-md-6">
					<label class="form-label fw-semibold">เลขทะเบียน</label>
					<input type="text" class="form-control bg-light" value="<?=htmlspecialchars((string)WEB_ADDRESS, ENT_QUOTES, 'UTF-8');?>" disabled readonly>
				</div>

				<div class="col-12 col-md-6">
					<label for="sent_date" class="form-label fw-semibold">ลงวันที่ <span class="text-danger">*</span></label>
					<input type="date" class="form-control" name="DATE" id="sent_date" value="<?=htmlspecialchars((string)($_GET['dates'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
				</div>

				<div class="col-12">
					<label for="sent_topic" class="form-label fw-semibold">เรื่อง <span class="text-danger">*</span></label>
					<input type="text" class="form-control" name="TOPIC" id="sent_topic" placeholder="ระบุเรื่อง">
				</div>

				<div class="col-12">
					<label for="sent_kom" class="form-label fw-semibold">ส่งถึง <span class="text-danger">*</span></label>
					<input type="text" class="form-control" name="KOM" id="sent_kom" placeholder="ระบุชื่อหน่วยงาน">
					<div class="form-text text-danger">*ระบุชื่อหน่วยงาน</div>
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
else if($_GET['op'] == "tkk4_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['tkk4'] = $db->select_query("SELECT * FROM ".TB_TKK4." WHERE id='".$value."' ");
			$arr['tkk4'] = $db->fetch($res['tkk4']);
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
			$res['tkk4'] = $db->select_query("SELECT * FROM ".TB_TKK4." WHERE id='".$_GET['id']."' ");
			$arr['tkk4'] = $db->fetch($res['tkk4']);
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
</div>