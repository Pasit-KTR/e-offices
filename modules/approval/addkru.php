<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>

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
<script type="text/javascript">
function myoffice1(val, group_num)
{
if(val==true)
{
	document.getElementById("group1"+group_num+"").style.display="";
}
else
{
	document.getElementById("group1"+group_num+"").style.display="none";
}

}
</script>
<script>
    function checkall(formname,checkname,thestate){
      var el_collection=eval("document.forms."+formname+"."+checkname)
      for (c=0;c<el_collection.length;c++)
      el_collection[c].checked=thestate
    }
 </script>
<script language="JavaScript">

//******************************************
function checkregis() {

if(document.myform.RACHAKAN.value=="") {
alert("กรุณาเลือกไปราชเพื่อ") ;
document.myform.RACHAKAN.select() ;
return false ;
}

if(document.myform.NA.value=="") {
alert("กรุณากรอกสถานที่") ;
document.myform.NA.select() ;
return false ;
}
if(document.myform.DATE.value=="") {
alert("กรุณากรอกวันเดือนปี") ;
document.myform.DATE.select() ;
return false ;
}
if(document.myform.DATE1.value=="") {
alert("กรุณากรอกวันเดือนปี") ;
document.myform.DATE1.select() ;
return false ;
}
if(document.myform.DAY3.value=="") {
alert("กรุณากรอกจำนวน") ;
document.myform.DAY3.select() ;
return false ;
}
if(!document.querySelector('input[name="PAHANA"]:checked'))   
{        
alert('กรุณาเลือกพาหนะ ');       
return false;    
}    
if(document.myform.chk1.checked == false && document.myform.chk2.checked == false )   
{        
alert('กรุณาเลือกความประสงค์ ');       
return false;    
}    

//********************************************
}
</script>
<script language="JavaScript">
	function chkNumber(ele)
	{
	var vchar = String.fromCharCode(event.keyCode);
	if ((vchar<'0' || vchar>'9') && (vchar != '.')) return false;
	ele.onKeyPress=vchar;
	}
	function moCalcApprovalDays()
	{
		var d1El = document.getElementById('inp_app_date');
		var d2El = document.getElementById('inp_app_date1');
		var dayEl = document.getElementById('inp_app_day3');
		if (!d1El || !d2El || !dayEl) return;
		var v1 = (d1El.value || '').trim();
		var v2 = (d2El.value || '').trim();
		var m1 = v1.match(/^(\d{4})-(\d{2})-(\d{2})$/);
		var m2 = v2.match(/^(\d{4})-(\d{2})-(\d{2})$/);
		if (!m1 || !m2) return;
		var t1 = Date.UTC(parseInt(m1[1], 10), parseInt(m1[2], 10) - 1, parseInt(m1[3], 10));
		var t2 = Date.UTC(parseInt(m2[1], 10), parseInt(m2[2], 10) - 1, parseInt(m2[3], 10));
		var rawDiff = Math.round((t2 - t1) / 86400000);
		var diff = rawDiff >= 0 ? (rawDiff + 1) : rawDiff;
		dayEl.value = String(diff);
	}
	document.addEventListener('DOMContentLoaded', moCalcApprovalDays);
</script>
<div class="container-md my-3" style="max-width: 860px;">
<?php 
 if($_GET['op'] == "approval_add" AND $_GET['action'] == "add"){
	//////////////////////////////////////////// กรณีเพิ่ม Database
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);

			$FILE = $_FILES['files1'];
			$FILE = $_FILES['files2'];
		if ((!$_POST['CATEGORY'])OR(!$_POST['TOPIC'])){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
	}
		mo_require_valid_date_range($_POST['DATE'] ?? '', $_POST['DATE1'] ?? '', $_POST['DAY3'] ?? null);
//==========================================================================================
//======================================================== BEGIN ===== UPLOAD 1 ============
//==========================================================================================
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
copy($_FILES["files1"]["tmp_name"], DATA_DIR."/approval/$new1_upload");		
//======================================================== END ======= UPLOAD 4 ============
// เร่อม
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
			
copy($_FILES["files2"]["tmp_name"], DATA_DIR."/approval/$new2_upload");		
//======================================================== BEGIN ===== UPLOAD 3 ============

 }	

//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->add_db(TB_APPROVAL,array(
			"category"=>"RAD_POOL",
			"year"=>$_POST['YEAR'],
			"topic"=>"$_POST[TOPIC]",
			"name"=>"$_POST[NAME]",
			"person"=>",".implode(",", $_POST['PERSON']).",",
			"working"=>"$_POST[WORKING]",
			"rachakan"=>"$_POST[RACHAKAN]",
			"na"=>"$_POST[NA]",
			"date"=>"$_POST[DATE]",
			"date1"=>"$_POST[DATE1]",
			"day3"=>"$_POST[DAY3]",
			"pahana"=>"$_POST[PAHANA]",
			"ao"=>"$_POST[AO]",
			"money"=>"$_POST[MONEY]",
			"praman"=>"$_POST[PRAMAN]",
			"ao2"=>"$_POST[AO2]",
			"tabain"=>"$_POST[TABAIN]",
			"comment"=>"เจ้าหน้าที่",
			"namecom"=>(string)($arr['user']['category_name'] ?? ''),
			"edit"=>"",
			"status"=>"$_POST[STATUS]",
			"cat"=>"$_POST[CATEGORY]",
			"post_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1",
				"full_text"=>"$new1_upload",
			"full_texts"=>"$new2_upload"));
		$db->closedb ();
} else {
			//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->add_db(TB_APPROVAL,array(
			"category"=>"RAD_POOL",
			"year"=>$_POST['YEAR'],
			"topic"=>"$_POST[TOPIC]",
			"name"=>"$_POST[NAME]",
			"person"=>",".implode(",", $_POST['PERSON']).",",
			"working"=>"$_POST[WORKING]",
			"rachakan"=>"$_POST[RACHAKAN]",
			"na"=>"$_POST[NA]",
			"date"=>"$_POST[DATE]",
			"date1"=>"$_POST[DATE1]",
			"day3"=>"$_POST[DAY3]",
			"pahana"=>"$_POST[PAHANA]",
			"ao"=>"$_POST[AO]",
			"money"=>"$_POST[MONEY]",
			"praman"=>"$_POST[PRAMAN]",
			"ao2"=>"$_POST[AO2]",
			"tabain"=>"$_POST[TABAIN]",
			"comment"=>"เจ้าหน้าที่",
			"namecom"=>(string)($arr['user']['category_name'] ?? ''),
			"edit"=>"",
			"status"=>"$_POST[STATUS]",
			"cat"=>"$_POST[CATEGORY]",
			"post_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1"));
		$db->closedb ();
}

		

		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการบันทึกและส่งเจ้าหน้าที่ไปราชการเรียบร้อยแล้ว</B></FONT><BR><BR>";
	$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=approval&file=myline&op=approval_read&category=".$arr['user']['id']."\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "approval_add"){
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
<div class="card border-0 shadow-sm">
	<div class="card-header bg-primary text-white py-3 px-4">
		<h5 class="mb-0 fw-bold">📝 บันทึกการขออนุญาตไปราชการ</h5>
	</div>
	<div class="card-body p-3 p-md-4">
		<form name="myform" method="post" action="?name=approval&file=addkru&op=approval_add&action=add" enctype="multipart/form-data" id="myform" onSubmit="return checkregis()">
			<input type="hidden" name="YEAR" value="<?=$arr['year']['name'];?>">
			<input type="hidden" name="STATUS" value="<?=$arr['user']['status'];?>">
			<input type="hidden" name="TOPIC" value="ขออนุมัติไปราชการ">
			<input type="hidden" name="NAME" value="<?=$arr['user']['category_name'];?>">
			<input type="hidden" name="PERSON[]" value="0" checked>

			<div class="row g-3">
				<div class="col-12">
					<label class="form-label fw-semibold">ข้าพเจ้า</label>
					<input type="text" class="form-control bg-light fw-semibold" value="<?=$arr['user']['category_name'];?>" readonly>
				</div>

				<div class="col-12">
					<label class="form-label fw-semibold">ขออนุญาตไปราชการเพื่อ</label>
					<input type="text" name="RACHAKAN" class="form-control">
				</div>

				<div class="col-12">
					<label class="form-label fw-semibold">ณ (สถานที่)</label>
					<input type="text" name="NA" class="form-control">
				</div>

				<div class="col-12 col-md-4">
					<label class="form-label fw-semibold">ตั้งแต่วันที่</label>
					<input type="date" name="DATE" id="inp_app_date" class="form-control" value="<?= htmlspecialchars((string)($_GET['dates'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" onchange="moCalcApprovalDays()" oninput="moCalcApprovalDays()">
				</div>
				<div class="col-12 col-md-4">
					<label class="form-label fw-semibold">ถึงวันที่</label>
					<input type="date" name="DATE1" id="inp_app_date1" class="form-control" value="<?= htmlspecialchars((string)($_GET['dates'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" onchange="moCalcApprovalDays()" oninput="moCalcApprovalDays()">
				</div>
				<div class="col-12 col-md-4">
					<label class="form-label fw-semibold">มีกำหนด</label>
					<div class="input-group">
						<input type="text" name="DAY3" id="inp_app_day3" class="form-control" OnKeyPress="return chkNumber(this)">
						<span class="input-group-text">วัน</span>
					</div>
				</div>

				<div class="col-12">
					<label class="form-label fw-semibold">ในการเดินทางไปราชการครั้งนี้ ข้าพเจ้าขออนุญาตไปราชการโดยยานพาหนะ</label>
					<div class="border rounded p-3 bg-light">
						<div class="row g-2">
							<div class="col-12 col-sm-6">
								<div class="form-check">
									<input type="radio" class="form-check-input" id="rdo1" name="PAHANA" value="เครื่องบิน">
									<label class="form-check-label" for="rdo1">เครื่องบิน</label>
								</div>
							</div>
							<div class="col-12 col-sm-6">
								<div class="form-check">
									<input type="radio" class="form-check-input" id="rdo2" name="PAHANA" value="เรือ">
									<label class="form-check-label" for="rdo2">เรือ</label>
								</div>
							</div>
							<div class="col-12 col-sm-6">
								<div class="form-check">
									<input type="radio" class="form-check-input" id="rdo4" name="PAHANA" value="รถไฟ">
									<label class="form-check-label" for="rdo4">รถไฟ</label>
								</div>
							</div>
							<div class="col-12 col-sm-6">
								<div class="form-check">
									<input type="radio" class="form-check-input" id="rdo5" name="PAHANA" value="รถยนต์โดยสารประจำทาง">
									<label class="form-check-label" for="rdo5">รถยนต์โดยสารประจำทาง</label>
								</div>
							</div>
							<div class="col-12 col-sm-6">
								<div class="form-check">
									<input type="radio" class="form-check-input" id="rdo3" name="PAHANA" value="รถยนต์ส่วนกลาง หมายเลขทะเบียน">
									<label class="form-check-label" for="rdo3">รถยนต์ส่วนกลาง <span class="text-danger">**</span></label>
								</div>
							</div>
							<div class="col-12 col-sm-6">
								<div class="form-check">
									<input type="radio" class="form-check-input" id="rdo6" name="PAHANA" value="รถยนต์ส่วนบุคคล หมายเลขทะเบียน">
									<label class="form-check-label" for="rdo6">รถยนต์ส่วนบุคคล <span class="text-danger">**</span></label>
								</div>
							</div>
							<div class="col-12 col-sm-6">
								<div class="form-check">
									<input type="radio" class="form-check-input" id="rdo7" name="PAHANA" value="รถจักรยานยนต์ส่วนบุคคล หมายเลขทะเบียน">
									<label class="form-check-label" for="rdo7">รถจักรยานยนต์ส่วนบุคคล <span class="text-danger">**</span></label>
								</div>
							</div>
							<div class="col-12 col-sm-6">
								<div class="form-check">
									<input type="radio" class="form-check-input" id="rdo8" name="PAHANA" value="อื่นๆ">
									<label class="form-check-label" for="rdo8">อื่นๆ <span class="text-danger">**ระบุพาหนะ</span></label>
								</div>
							</div>
						</div>
						<div class="row g-2 mt-2 pt-2 border-top">
							<div class="col-12 col-sm-6">
								<label class="form-label small fw-semibold mb-1">หมายเลขทะเบียน <span class="text-danger">**</span></label>
								<input type="text" name="TABAIN" class="form-control form-control-sm" placeholder="ระบุหมายเลขทะเบียน">
							</div>
							<div class="col-12 col-sm-6">
								<label class="form-label small fw-semibold mb-1">ระบุพาหนะอื่นๆ <span class="text-danger">**</span></label>
								<input type="text" name="AO" class="form-control form-control-sm" placeholder="ระบุพาหนะอื่นๆ">
							</div>
						</div>
					</div>
				</div>

				<div class="col-12">
					<label class="form-label fw-semibold">และมีความประสงค์</label>
					<div class="border rounded p-3 bg-light">
						<div class="form-check mb-2">
							<input type="radio" class="form-check-input" id="chk1" name="MONEY" value="ไม่ขอเบิก">
							<label class="form-check-label" for="chk1">ไม่ขอเบิก ค่าใช้จ่ายในการเดินทางไปราชการ</label>
						</div>
						<div class="form-check mb-2">
							<input type="radio" class="form-check-input" id="chk2" name="MONEY" value="ขอเบิก">
							<label class="form-check-label" for="chk2">ขอเบิก ค่าใช้จ่ายในการเดินทางไปราชการ</label>
						</div>
						<div class="ms-3 mt-2 pt-2 border-top">
							<div class="row g-2 align-items-center">
								<div class="col-12 col-md-4">
									<div class="form-check">
										<input type="radio" class="form-check-input" id="praman1" name="PRAMAN" value="จากงบประมาณของโรงเรียน">
										<label class="form-check-label" for="praman1">งบประมาณของโรงเรียน</label>
									</div>
								</div>
								<div class="col-12 col-md-4">
									<div class="form-check">
										<input type="radio" class="form-check-input" id="praman2" name="PRAMAN" value="จากงบประมาณโครงการ">
										<label class="form-check-label" for="praman2">งบประมาณโครงการ</label>
									</div>
								</div>
								<div class="col-12 col-md-4">
									<div class="form-check">
										<input type="radio" class="form-check-input" id="praman3" name="PRAMAN" value="จากหน่วยงานผู้จัด">
										<label class="form-check-label" for="praman3">หน่วยงานผู้จัด</label>
									</div>
								</div>
								<div class="col-12 d-flex flex-wrap align-items-center gap-2 mt-1">
									<div class="form-check mb-0">
										<input type="radio" class="form-check-input" id="praman4" name="">
										<label class="form-check-label" for="praman4">อื่นๆ</label>
									</div>
									<input type="text" name="AO2" class="form-control form-control-sm" style="max-width: 280px;" placeholder="ระบุแหล่งงบประมาณอื่นๆ">
								</div>
							</div>
						</div>
					</div>
				</div>

<?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
?>
				<input type="hidden" name="CATEGORY" value="<?=$arr['user']['id'];?>" readonly>
				<input type="hidden" name="COMMENT" value="รอเสนอ">

				<div class="col-12 col-md-6">
					<label class="form-label fw-semibold">📎 ไฟล์แนบ 1</label>
					<input type="file" name="files1" class="form-control">
				</div>
				<div class="col-12 col-md-6">
					<label class="form-label fw-semibold">📎 ไฟล์แนบ 2</label>
					<input type="file" name="files2" class="form-control">
				</div>

				<div class="col-12 pt-2 d-flex flex-wrap gap-2">
					<button type="submit" name="submit" value="ส่งเจ้าหน้าที่" class="btn btn-primary px-4">📤 ส่งเจ้าหน้าที่</button>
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
else if($_GET['op'] == "approval_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevel($_SESSION['user_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['approval'] = $db->select_query("SELECT * FROM ".TB_APPROVAL." WHERE id='".$value."' ");
			$arr['approval'] = $db->fetch($res['approval']);
			$db->del(TB_APPROVAL," id='".$value."' "); 

			@unlink("approvaldata/".$arr['approval']['post_date'].".txt");
			@unlink("approvalicon/".$arr['approval']['post_date'].".jpg");
			@unlink("approval/".$arr['approval']['full_text']);
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=user&file=approval\"><B>กลับหน้า จัดการ</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "approval_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLevel($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$db->del(TB_APPROVAL," id='".$_GET[id]."' ");
			$res['approval'] = $db->select_query("SELECT * FROM ".TB_APPROVAL." WHERE id='".$_GET['id']."' ");
			$arr['approval'] = $db->fetch($res['approval']);
			$db->del(TB_APPROVAL," id='".$_GET['id']."' "); 

			@unlink("approvaldata/".$arr['approval']['post_date'].".txt");
			@unlink("approvalicon/".$arr['approval']['post_date'].".jpg");
			@unlink("approval/".$arr['approval']['full_text']);
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=user&file=approval\"><B>กลับหน้า จัดการขุมความรู้</B></A>";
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