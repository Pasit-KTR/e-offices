<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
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
if(document.myform.rdo1.checked == false && document.myform.rdo2.checked == false && document.myform.rdo3.checked == false && document.myform.rdo4.checked == false && document.myform.rdo5.checked == false && document.myform.rdo6.checked == false && document.myform.rdo7.checked == false && document.myform.rdo7.checked == false&& document.myform.rdo8.checked == false)   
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
<script language="JavaScript">
	function chkNumber(ele)
	{
	var vchar = String.fromCharCode(event.keyCode);
	if ((vchar<'0' || vchar>'9') && (vchar != '.')) return false;
	ele.onKeyPress=vchar;
	}
</script>
<div class="container-md my-3" style="max-width: 860px;">
<?php 
  if($_GET['op'] == "approval_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไข Database Edit
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['approval'] = $db->select_query("SELECT * FROM ".TB_APPROVAL." WHERE id='".$_GET['id']."' ");
		$arr['approval'] = $db->fetch($res['approval']);
		$db->closedb ();
	$FILE = $_FILES['files1'];
			$FILE = $_FILES['files2'];
		if (!$_POST['CATEGORY'] OR !$_POST['TOPIC'] ){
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

		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_APPROVAL,array(
			"category"=>"$_POST[CATEGORY]",
			"topic"=>"$_POST[TOPIC]",
			"person"=>",".implode(",", $_POST['PERSON']).",",
			"rachakan"=>"$_POST[RACHAKAN]",
			"na"=>"$_POST[NA]",
			"date"=>"$_POST[DATE]",
			"date1"=>"$_POST[DATE1]",
			"day3"=>"$_POST[DAY3]",
			"pahana"=>"$_POST[PAHANA]",
			"money"=>"$_POST[MONEY]",
			"praman"=>"$_POST[PRAMAN]",
			"tabain"=>"$_POST[TABAIN]",
			"ao"=>"$_POST[AO]",
			"ao2"=>"$_POST[AO2]",
			"comment"=>"รอเสนอแฟ้ม",
			"edit"=>"15",
			"namecom"=>"",
			"enable_comment"=>"1",
			"post_date"=>"".TIMESTAMP."",
				"full_text"=>"$new1_upload",
			"full_texts"=>"$new2_upload"
		)," id=$_GET[id] ");
		$db->closedb ();

} else {
		//ทำการแก้ไขข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_APPROVAL,array(
		"category"=>"$_POST[CATEGORY]",
			"topic"=>"$_POST[TOPIC]",
			"person"=>",".implode(",", $_POST['PERSON']).",",
			"rachakan"=>"$_POST[RACHAKAN]",
			"na"=>"$_POST[NA]",
			"date"=>"$_POST[DATE]",
			"date1"=>"$_POST[DATE1]",
			"day3"=>"$_POST[DAY3]",
			"pahana"=>"$_POST[PAHANA]",
			"money"=>"$_POST[MONEY]",
			"praman"=>"$_POST[PRAMAN]",
			"tabain"=>"$_POST[TABAIN]",
			"ao"=>"$_POST[AO]",
			"ao2"=>"$_POST[AO2]",
			"comment"=>"รอเสนอแฟ้ม",
			"edit"=>"15",
			"namecom"=>"",
			"post_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();
}

		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการแก้ไข เรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=approval&category=".$arr['user']['id']."\"><B>กลับหน้าหลักเอกสาร</B></A>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=approval&op=approval_read&category=".$arr['user']['id']."\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "approval_edit"){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['approval'] = $db->select_query("SELECT * FROM ".TB_APPROVAL." WHERE id='".$_GET['id']."' ");
		$arr['approval'] = $db->fetch($res['approval']);
		$db->closedb ();

		
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		?>

<div class="card border-0 shadow-sm">
	<div class="card-header bg-primary text-white py-3 px-4">
		<h5 class="mb-0 fw-bold">📝 บันทึกขออนุญาตไปราชการ ของ <?=$arr['user']['category_name'];?></h5>
	</div>
	<div class="card-body p-3 p-md-4">
		<form name="myform" method="post" action="?name=approval&file=editarea&op=approval_edit&action=edit&id=<?=$_GET['id'];?>" enctype="multipart/form-data" onSubmit="return checkregis()">
			<input type="hidden" name="STATUS" value="<?=$arr['user']['status'];?>">
			<div class="row g-3">
				<div class="col-12">
					<label class="form-label fw-semibold">เรื่อง</label>
					<input type="text" name="TOPIC" class="form-control" value="<?=$arr['approval']['topic'];?>">
				</div>

				<div class="col-12">
					<label class="form-label fw-semibold">ข้าพเจ้าพร้อมด้วย</label>
					<div class="form-check">
						<input type="checkbox" name="" id="chk4" class="form-check-input" onclick="myoffice(this.checked, '0')" />
						<label class="form-check-label text-danger fw-semibold" for="chk4">เลือกบุคลากรที่ไปราชการด้วย</label>
					</div>
					<div id="group0" style="display:none;" class="mt-2 p-3 border rounded bg-light">
						<input type="hidden" name="PERSON[]" value="0" checked>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['category'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT."  WHERE status='1' or status='2' ORDER by id ");
		while ($arr['category'] = $db->fetch($res['category'])){
?>
						<div class="mb-2">
							<div class="form-check">
								<input type="checkbox" class="form-check-input" id="grp_chk_<?=$arr['category']['id'];?>" onclick="myoffice(this.checked, '<?=$arr['category']['id'];?>')" />
								<label class="form-check-label text-primary fw-bold text-decoration-underline" for="grp_chk_<?=$arr['category']['id'];?>"><?=$arr['category']['category_name'];?></label>
							</div>
							<div id="group<?=$arr['category']['id'];?>" style="display:none;" class="mt-2 ms-3 p-2 border rounded bg-white">
								<div class="mb-2 small">
									<a href="javascript:checkall('myform','v<?=$arr['category']['id'];?>',true)" class="me-3">เลือกทั้งหมด</a>
									<a href="javascript:checkall('myform','v<?=$arr['category']['id'];?>',false)">เอาออกทั้งหมด</a>
								</div>
								<div class="row g-2">
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE working='".$arr['category']['id']."' and status='1' ORDER BY id  ");
while ($arr['user'] = $db->fetch($res['user'])){
?>
									<div class="col-12 col-sm-6 col-md-4">
										<div class="form-check">
											<input type="checkbox" class="form-check-input" name="PERSON[]" id="v<?=$arr['category']['id'];?>" value="<?=$arr['user']['id'];?>">
											<label class="form-check-label fw-semibold"><?=$arr['user']['category_name'];?></label>
										</div>
									</div>
<?php 
}
$db->closedb ();
?>
								</div>
							</div>
						</div>
<?php 
}
?>
					</div>
				</div>

				<div class="col-12">
					<label class="form-label fw-semibold">ขออนุญาตไปราชการเพื่อ</label>
					<input type="text" name="RACHAKAN" class="form-control" value="<?=$arr['approval']['rachakan'];?>">
				</div>

				<div class="col-12">
					<label class="form-label fw-semibold">ณ (สถานที่)</label>
					<input type="text" name="NA" class="form-control" value="<?=$arr['approval']['na'];?>">
				</div>

				<div class="col-12 col-md-4">
					<label class="form-label fw-semibold">ตั้งแต่วันที่</label>
					<input type="date" name="DATE" class="form-control" value="<?=$arr['approval']['date'];?>">
				</div>
				<div class="col-12 col-md-4">
					<label class="form-label fw-semibold">ถึงวันที่</label>
					<input type="date" name="DATE1" class="form-control" value="<?=$arr['approval']['date1'];?>">
				</div>
				<div class="col-12 col-md-4">
					<label class="form-label fw-semibold">มีกำหนด</label>
					<div class="input-group">
						<input type="text" name="DAY3" class="form-control" value="<?=$arr['approval']['day3'];?>" OnKeyPress="return chkNumber(this)">
						<span class="input-group-text">วัน</span>
					</div>
				</div>

				<div class="col-12">
					<label class="form-label fw-semibold">ในการเดินทางไปราชการครั้งนี้ ข้าพเจ้าขออนุญาตไปราชการโดยยานพาหนะ</label>
					<div class="border rounded p-3 bg-light">
						<div class="row g-2">
							<div class="col-6 col-md-4">
								<div class="form-check">
									<input type="radio" class="form-check-input" id="rdo1" name="PAHANA" value="เครื่องบิน" <?php if($arr['approval']['pahana']=='เครื่องบิน'){echo 'checked';}?>>
									<label class="form-check-label" for="rdo1">เครื่องบิน</label>
								</div>
							</div>
							<div class="col-6 col-md-4">
								<div class="form-check">
									<input type="radio" class="form-check-input" id="rdo2" name="PAHANA" value="เรือ" <?php if($arr['approval']['pahana']=='เรือ'){echo 'checked';}?>>
									<label class="form-check-label" for="rdo2">เรือ</label>
								</div>
							</div>
							<div class="col-6 col-md-4">
								<div class="form-check">
									<input type="radio" class="form-check-input" id="rdo4" name="PAHANA" value="รถไฟ" <?php if($arr['approval']['pahana']=='รถไฟ'){echo 'checked';}?>>
									<label class="form-check-label" for="rdo4">รถไฟ</label>
								</div>
							</div>
							<div class="col-12 col-md-6">
								<div class="form-check">
									<input type="radio" class="form-check-input" id="rdo5" name="PAHANA" value="รถยนต์โดยสารประจำทาง" <?php if($arr['approval']['pahana']=='รถยนต์โดยสารประจำทาง'){echo 'checked';}?>>
									<label class="form-check-label" for="rdo5">รถยนต์โดยสารประจำทาง</label>
								</div>
							</div>
							<div class="col-12 col-md-6">
								<div class="form-check">
									<input type="radio" class="form-check-input" id="rdo3" name="PAHANA" value="รถยนต์ส่วนกลาง หมายเลขทะเบียน" <?php if($arr['approval']['pahana']=='รถยนต์ส่วนกลาง หมายเลขทะเบียน'){echo 'checked';}?>>
									<label class="form-check-label" for="rdo3">รถยนต์ส่วนกลาง <span class="text-danger">**</span></label>
								</div>
							</div>
							<div class="col-12 col-md-6">
								<div class="form-check">
									<input type="radio" class="form-check-input" id="rdo6" name="PAHANA" value="รถยนต์ส่วนบุคคล หมายเลขทะเบียน" <?php if($arr['approval']['pahana']=='รถยนต์ส่วนบุคคล หมายเลขทะเบียน'){echo 'checked';}?>>
									<label class="form-check-label" for="rdo6">รถยนต์ส่วนบุคคล <span class="text-danger">**</span></label>
								</div>
							</div>
							<div class="col-12 col-md-6">
								<div class="form-check">
									<input type="radio" class="form-check-input" id="rdo7" name="PAHANA" value="รถจักรยานยนต์ส่วนบุคคล หมายเลขทะเบียน" <?php if($arr['approval']['pahana']=='รถจักรยานยนต์ส่วนบุคคล หมายเลขทะเบียน'){echo 'checked';}?>>
									<label class="form-check-label" for="rdo7">รถจักรยานยนต์ส่วนบุคคล <span class="text-danger">**</span></label>
								</div>
							</div>
						</div>
						<div class="row g-2 mt-2">
							<div class="col-12 col-md-5">
								<label class="form-label small fw-semibold mb-1">หมายเลขทะเบียน <span class="text-danger">**</span></label>
								<input type="text" name="TABAIN" class="form-control form-control-sm" value="<?=$arr['approval']['tabain'];?>" placeholder="ระบุหมายเลขทะเบียน">
							</div>
							<div class="col-12 col-md-7">
								<label class="form-label small fw-semibold mb-1">อื่นๆ <span class="text-danger">**ระบุพาหนะ</span></label>
								<input type="text" name="AO" class="form-control form-control-sm" value="<?=$arr['approval']['ao'];?>" placeholder="ระบุพาหนะอื่นๆ">
							</div>
						</div>
					</div>
				</div>

				<div class="col-12">
					<label class="form-label fw-semibold">และมีความประสงค์</label>
					<div class="border rounded p-3 bg-light">
						<div class="form-check mb-2">
							<input type="radio" class="form-check-input" id="chk1" name="MONEY" value="ไม่ขอเบิก" <?php if($arr['approval']['money']=='ไม่ขอเบิก'){echo 'checked';}?>>
							<label class="form-check-label" for="chk1">ไม่ขอเบิก ค่าใช้จ่ายในการเดินทางไปราชการ</label>
						</div>
						<div class="form-check mb-2">
							<input type="radio" class="form-check-input" id="chk2" name="MONEY" value="ขอเบิก" <?php if($arr['approval']['money']=='ขอเบิก'){echo 'checked';}?>>
							<label class="form-check-label" for="chk2">ขอเบิก ค่าใช้จ่ายในการเดินทางไปราชการ</label>
						</div>
						<div class="ms-3 mt-2 pt-2 border-top">
							<div class="row g-2 align-items-center">
								<div class="col-12 col-md-4">
									<div class="form-check">
										<input type="radio" class="form-check-input" id="praman1" name="PRAMAN" value="จากงบประมาณสำนักงาน" <?php if($arr['approval']['praman']=='จากงบประมาณสำนักงาน'){echo 'checked';}?>>
										<label class="form-check-label" for="praman1">งบประมาณสำนักงาน</label>
									</div>
								</div>
								<div class="col-12 col-md-4">
									<div class="form-check">
										<input type="radio" class="form-check-input" id="praman2" name="PRAMAN" value="จากงบประมาณโครงการ" <?php if($arr['approval']['praman']=='จากงบประมาณโครงการ'){echo 'checked';}?>>
										<label class="form-check-label" for="praman2">งบประมาณโครงการ</label>
									</div>
								</div>
								<div class="col-12 col-md-4">
									<div class="form-check">
										<input type="radio" class="form-check-input" id="praman3" name="PRAMAN" value="จากหน่วยงานผู้จัด" <?php if($arr['approval']['praman']=='จากหน่วยงานผู้จัด'){echo 'checked';}?>>
										<label class="form-check-label" for="praman3">หน่วยงานผู้จัด</label>
									</div>
								</div>
								<div class="col-12 d-flex flex-wrap align-items-center gap-2 mt-1">
									<div class="form-check mb-0">
										<input type="radio" class="form-check-input" id="praman4" name="">
										<label class="form-check-label" for="praman4">อื่นๆ</label>
									</div>
									<input type="text" name="AO2" class="form-control form-control-sm" style="max-width: 280px;" value="<?=$arr['approval']['ao2'];?>" placeholder="ระบุแหล่งงบประมาณอื่นๆ">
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

				<div class="col-12 col-md-6">
					<label class="form-label fw-semibold">📎 ไฟล์แนบ 1</label>
					<input type="file" name="files1" class="form-control">
				</div>
				<div class="col-12 col-md-6">
					<label class="form-label fw-semibold">📎 ไฟล์แนบ 2</label>
					<input type="file" name="files2" class="form-control">
				</div>

				<div class="col-12 pt-2 d-flex flex-wrap gap-2">
					<button type="submit" name="submit" value="บันทึกเอกสาร" class="btn btn-primary px-4">💾 บันทึกเอกสาร</button>
					<button type="reset" name="reset" value=" เคลีย " class="btn btn-outline-secondary px-4">ล้างข้อมูล</button>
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