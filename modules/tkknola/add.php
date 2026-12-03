<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<script language="JavaScript">

//******************************************
function checkregis() {

if(document.myform.ADDRESS.value=="") {
alert("กรุณากรอกสถานที่") ;
document.myform.ADDRESS.select() ;
return false ;
}

if(document.myform.DATE.value=="") {
alert("กรุณาเลือกวันเดือนปีที่เขียน") ;
document.myform.DATE.select() ;
return false ;
}

if(document.myform.LA.value=="") {
alert("ลาอะไร") ;
document.myform.LA.select() ;
return false ;
}


if(document.myform.DATE1.value=="") {
alert("กรุณาเลือกวันเดือนปีที่") ;
document.myform.DATE1.select() ;
return false ;
}

if(document.myform.DATE2.value=="") {
alert("กรุณาเลือกวันเดือนปี") ;
document.myform.DATE2.select() ;
return false ;
}

if(document.myform.NUMPOI.value=="") {
alert("กรุณากรอกจำนวนวัน") ;
document.myform.NUMPOI.select() ;
return false ;
}


if(document.myform.REASON.value=="") {
alert("กรุณากรอกเหตุผล") ;
document.myform.REASON.select() ;
return false ;
}
if(document.myform.DATE3.value=="") {
alert("กรุณาเลือกวันเดือนปี") ;
document.myform.DATE3.select() ;
return false ;
}

if(document.myform.DATE4.value=="") {
alert("กรุณาเลือกวันเดือนปี") ;
document.myform.DATE4.select() ;
return false ;
}
if(document.myform.TEL.value=="") {
alert("กรุณากรอกจำนวนวัน") ;
document.myform.TEL.select() ;
return false ;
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
</script>
<div class="container-md py-3" style="max-width: 820px;">
<?php 
 if($_GET['op'] == "tkknola_add" AND $_GET['action'] == "add"){
	//////////////////////////////////////////// กรณีเพิ่ม Database
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);

			$FILE = $_FILES['files1'];
			$FILE = $_FILES['files2'];
			$FILE = $_FILES['files3'];
			$FILE = $_FILES['files4'];
		if (!$_POST['CATEGORY'] OR !$_POST['TOPIC']){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วนหรือขนาดไฟล์เกิน 1 mb')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
	}
//==========================================================================================
//======================================================== BEGIN ===== UPLOAD 1 ============
//==========================================================================================

	//echo $filesw_name;
 if($_FILES["files1"]["tmp_name"] != "")
{
			$upload = $_FILES["files1"]["tmp_name"];
			$upload_file = $_FILES["files1"]["type"];
			require 'includes/gen_file_name.php';
			$upload_time=$gen_file_name;
//ตรวจสอบชนิดของไฟล์
	if (( $upload_file!="application/pdf" ) AND ($upload_file!="application/msword") AND ($upload_file!="application/vnd.ms-excel") AND ($upload_file!="application/vnd.openxmlformats-officedocument.wordprocessingml.document") AND ($upload_file!="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet") AND ($upload_file!="application/octet-stream") AND ($upload_file!="application/x-zip-compressed")){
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
			
copy($_FILES["files1"]["tmp_name"], DATA_DIR."/tkknola/$new1_upload");		

//==========================================================================================
//======================================================== END ======= UPLOAD 1 ============
//==========================================================================================

//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->add_db(TB_TKKNOLA,array(
			"category"=>"$_POST[CATEGORY]",
			"yearla"=>"$_POST[YEARLA]",
			"address"=>"$_POST[ADDRESS]",
			"date"=>"$_POST[DATE]",
			"topic"=>"$_POST[TOPIC]",
			"name"=>"$_POST[NAME]",
			"position"=>"$_POST[POSITION]",
			"kom"=>"$_POST[KOM]",
			"la"=>"$_POST[LA]",
			"numpoi"=>"$_POST[NUMPOI]",
			"date1"=>"$_POST[DATE1]",
			"date2"=>"$_POST[DATE2]",
			"reason"=>"$_POST[REASON]",
			"date3"=>"$_POST[DATE3]",
			"date4"=>"$_POST[DATE4]",
			"tel"=>"$_POST[TEL]",
			"comment1"=>"1",
			"cat"=>"$_POST[CAT]",
			"edit"=>"$_POST[EDIT]",
			"post_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1"));
		$db->closedb ();
} else {
			//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->add_db(TB_TKKNOLA,array(
			"category"=>"$_POST[CATEGORY]",
			"yearla"=>"$_POST[YEARLA]",
			"address"=>"$_POST[ADDRESS]",
			"date"=>"$_POST[DATE]",
			"topic"=>"$_POST[TOPIC]",
			"name"=>"$_POST[NAME]",
			"position"=>"$_POST[POSITION]",
			"kom"=>"$_POST[KOM]",
			"la"=>"$_POST[LA]",
			"numpoi"=>"$_POST[NUMPOI]",
			"date1"=>"$_POST[DATE1]",
			"date2"=>"$_POST[DATE2]",
			"reason"=>"$_POST[REASON]",
			"date3"=>"$_POST[DATE3]",
			"date4"=>"$_POST[DATE4]",
			"tel"=>"$_POST[TEL]",
			"comment1"=>"1",
			"cat"=>"$_POST[CAT]",
			"edit"=>"$_POST[EDIT]",
			"post_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1"));
		$db->closedb ();
}

		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการเพิ่ม  เข้าสู่ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
	$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=tkknola&op=tkknola_read&category=".$arr['user']['id']."\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkknola_add"){
	//////////////////////////////////////////// กรณีเพิ่ม Form
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
//	CheckUser($_SESSION['user_user']);
//ดึงค่า
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['tkk6'] = $db->select_query("SELECT * FROM ".TB_TKK6." WHERE id='$_GET[id]'  ");
$arr['tkk6'] = $db->fetch($res['tkk6']);


$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
$arr['user'] = $db->fetch($res['user']);

	$res['working'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE id='".$arr['user']['working']."'  ");
	$arr['working'] = $db->fetch($res['working']);

	$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE id='".$arr['user']['sangkad']."'  ");
	$arr['usersch'] = $db->fetch($res['usersch']);
	//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['yearla'] = $db->select_query("SELECT * FROM ".TB_YEARLA_CAT." ORDER BY id ");
		$arr['yearla'] = $db->fetch($res['yearla']);	
		?>

<div class="card border-0 shadow-sm rounded-3">
	<div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between flex-wrap gap-2">
		<h5 class="mb-0 fw-bold text-danger">📝 บันทึกยกเลิกการลา</h5>
		<span class="badge bg-light text-dark border">ของ <?=htmlspecialchars((string)($arr['user']['category_name'] ?? ''), ENT_QUOTES, 'UTF-8');?></span>
	</div>
	<div class="card-body p-3 p-md-4">
		<form name="myform" method="post" action="?name=tkknola&file=add&op=tkknola_add&action=add" enctype="multipart/form-data" id="myform" onsubmit="return checkregis()">
			<input type="hidden" name="YEARLA" value="<?=htmlspecialchars((string)($arr['yearla']['name'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
			<input type="hidden" name="TOPIC" value="ขอยกเลิกวันลา">
			<input type="hidden" name="NAME" value="<?=htmlspecialchars((string)($arr['user']['category_name'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
			<input type="hidden" name="EDIT" value="<?=htmlspecialchars((string)($arr['tkk6']['id'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
			<?php if($arr['user']['level']==3){ ?>
			<input type="hidden" name="POSITION" value="<?=htmlspecialchars((string)($arr['user']['posit'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
			<input type="hidden" name="KOM" value="<?=htmlspecialchars((string)($arr['usersch']['name'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
			<?php } ?>
			<?php if($arr['user']['level']>6){ ?>
			<input type="hidden" name="POSITION" value="<?=htmlspecialchars((string)($arr['user']['posit'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
			<input type="hidden" name="KOM" value="<?=htmlspecialchars((string)($arr['working']['category_name'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
			<?php } ?>
			<?php if(($arr['user']['level']==5)OR($arr['user']['level']==6)){ ?>
			<input type="hidden" name="POSITION" value="<?=htmlspecialchars((string)($arr['user']['posit'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
			<input type="hidden" name="KOM" value="">
			<?php } ?>
			<?php if(($arr['user']['level']==7)OR($arr['user']['level']==8)OR($arr['user']['level']==9)OR($arr['user']['level']==10)OR($arr['user']['level']==13)){ ?>
			<input type="hidden" name="KOM" value="<?=htmlspecialchars((string)($arr['working']['category_name'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
			<?php } ?>
			<input type="hidden" name="LA" value="<?=htmlspecialchars((string)($arr['tkk6']['la'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
			<input type="hidden" name="DATE1" value="<?=htmlspecialchars((string)($arr['tkk6']['date1'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
			<input type="hidden" name="DATE2" value="<?=htmlspecialchars((string)($arr['tkk6']['date2'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
			<input type="hidden" name="NUMPOI" value="<?=htmlspecialchars((string)($arr['tkk6']['numpoi'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
			<input type="hidden" name="CAT" value="<?=htmlspecialchars((string)($arr['user']['id'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
			<input type="hidden" name="CATEGORY" value="<?=htmlspecialchars((string)($arr['user']['id'] ?? ''), ENT_QUOTES, 'UTF-8');?>">

			<div class="p-3 bg-light rounded border mb-4 small">
				<div class="fw-semibold text-dark mb-1">📋 ข้อมูลการลาที่ได้รับอนุญาต</div>
				<div class="text-secondary">
					ได้รับอนุญาตให้ลา: <strong class="text-dark"><?=htmlspecialchars((string)($arr['tkk6']['la'] ?? ''), ENT_QUOTES, 'UTF-8');?></strong>
					ตั้งแต่วันที่ <strong class="text-dark"><?php echo thai_date_fullmonth(strtotime($arr['tkk6']['date1']));?></strong>
					ถึงวันที่ <strong class="text-dark"><?php echo thai_date_fullmonth(strtotime($arr['tkk6']['date2']));?></strong>
					(จำนวน <strong class="text-dark"><?=htmlspecialchars((string)($arr['tkk6']['numpoi'] ?? ''), ENT_QUOTES, 'UTF-8');?> วัน</strong>)
				</div>
			</div>

			<?php
			$__nola_today = !empty($_GET['dates']) ? (string)$_GET['dates'] : date('Y-m-d');
			$__nola_d3    = !empty($arr['tkk6']['date1']) ? (string)$arr['tkk6']['date1'] : $__nola_today;
			$__nola_d4    = !empty($arr['tkk6']['date2']) ? (string)$arr['tkk6']['date2'] : $__nola_today;
			$__nola_tel   = isset($arr['tkk6']['numpoi']) && $arr['tkk6']['numpoi'] !== '' ? (string)$arr['tkk6']['numpoi'] : '';
			?>
			<div class="row g-3">
				<div class="col-12 col-md-6">
					<label for="nola_address" class="form-label fw-semibold">เขียนที่ <span class="text-danger">*</span></label>
					<input type="text" class="form-control" name="ADDRESS" id="nola_address" placeholder="ระบุสถานที่เขียน">
				</div>
				<div class="col-12 col-md-6">
					<label for="nola_date" class="form-label fw-semibold">วันที่เขียน <span class="text-danger">*</span></label>
					<input type="date" class="form-control" name="DATE" id="nola_date" value="<?=htmlspecialchars($__nola_today, ENT_QUOTES, 'UTF-8');?>">
				</div>
				<div class="col-12">
					<label for="nola_reason" class="form-label fw-semibold">จึงขอยกเลิกวันลาเนื่องจาก <span class="text-danger">*</span></label>
					<input type="text" class="form-control" name="REASON" id="nola_reason" placeholder="ระบุเหตุผลที่ขอยกเลิกวันลา">
				</div>
				<div class="col-12 col-md-4">
					<label for="nola_date3" class="form-label fw-semibold">ตั้งแต่วันที่ <span class="text-danger">*</span></label>
					<input type="date" class="form-control" name="DATE3" id="nola_date3" value="<?=htmlspecialchars($__nola_d3, ENT_QUOTES, 'UTF-8');?>" onchange="moNolaCalcDays()">
				</div>
				<div class="col-12 col-md-4">
					<label for="nola_date4" class="form-label fw-semibold">ถึงวันที่ <span class="text-danger">*</span></label>
					<input type="date" class="form-control" name="DATE4" id="nola_date4" value="<?=htmlspecialchars($__nola_d4, ENT_QUOTES, 'UTF-8');?>" onchange="moNolaCalcDays()">
				</div>
				<div class="col-12 col-md-4">
					<label for="nola_tel" class="form-label fw-semibold">จำนวน <span class="text-danger">*</span></label>
					<div class="input-group">
						<input type="text" class="form-control" name="TEL" id="nola_tel" value="<?=htmlspecialchars($__nola_tel, ENT_QUOTES, 'UTF-8');?>" onkeypress="return chkNumber(this)" placeholder="0">
						<span class="input-group-text">วัน</span>
					</div>
				</div>
				<div class="col-12 d-flex flex-wrap justify-content-end gap-2 pt-2 border-top">
					<button type="button" class="btn btn-outline-secondary" onclick="history.back()">ย้อนกลับ</button>
					<button type="submit" name="submit" value="บันทึกยกเลิกการลา" class="btn btn-primary px-4">💾 บันทึกยกเลิกการลา</button>
				</div>
			</div>
			<script>
			function moNolaCalcDays() {
				var d3 = document.getElementById('nola_date3');
				var d4 = document.getElementById('nola_date4');
				var tel = document.getElementById('nola_tel');
				if (!d3 || !d4 || !tel || !d3.value || !d4.value) return;
				var dt1 = new Date(d3.value + 'T00:00:00');
				var dt2 = new Date(d4.value + 'T00:00:00');
				if (isNaN(dt1.getTime()) || isNaN(dt2.getTime())) return;
				if (dt2 < dt1) {
					d4.value = d3.value;
					dt2 = dt1;
				}
				var diff = Math.round((dt2 - dt1) / 86400000) + 1;
				if (diff > 0) tel.value = diff;
			}
			</script>
		</form>
	</div>
</div>

<?php 
	}else{
		//กรณีไม่ผ่าน
		echo  $PermissionFalse ;
	}
}
?>
</div>