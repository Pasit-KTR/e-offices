<?php 
CheckUsersch($_SESSION['usersch_user'], $_SESSION['usersch_pwd']);
require_once __DIR__ . '/_tkk2_helpers.php';
?>
<?php 
 if($_GET['op'] == "tkk2_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีเพิ่ม Database
if(CheckLevelUsersch($_SESSION['usersch_user'],$_GET['op'])){
		//	CheckUser($_SESSION['user_user']);
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE username='".$_SESSION['usersch_user']."' ");
		$arr['usersch'] = $db->fetch($res['usersch']);
		//require("includes/class.resizepic.php");
		//$FILE = $_FILES['FILE'];
        	$FILE = $_FILES['files1'];
			$FILE = $_FILES['files2'];
			$FILE = $_FILES['files3'];
			$FILE = $_FILES['files4'];
		if (!$_POST['CATEGORY'] OR !$_POST['TOPIC'] OR !$_POST['GROUP_SKA']){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}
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
	if ($upload_file!="application/pdf"){
			echo "<script language='javascript'>" ;
			echo "alert('หนังสือนำกรุณาใช้ไฟล์ .pdf')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}

#แปลงนามสกุล และทำการ upload
if( $upload_file == "application/pdf" )
				{
						$filename = $upload_name.".pdf";
				}
				$new1_upload = $upload_time.$filename;
copy($_FILES["files1"]["tmp_name"], DATA_DIR."/tkk2/$new1_upload");		
@unlink(DATA_DIR."/tkk2/".basename($_POST['temp_file1']));
}
//======================================================== END 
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
			
copy($_FILES["files2"]["tmp_name"], DATA_DIR."/tkk2/$new2_upload");		
@unlink(DATA_DIR."/tkk2/".basename($_POST['temp_file2']));
}
//======================================================== END ======= UPLOAD 2 
 if($_FILES["files3"]["tmp_name"] != "")
{
			$upload = $_FILES["files3"]["tmp_name"];
			$upload_file = $_FILES["files3"]["type"];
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
						$new3_upload = $upload_time.$filename;
			
copy($_FILES["files3"]["tmp_name"], DATA_DIR."/tkk2/$new3_upload");		
@unlink(DATA_DIR."/tkk2/".basename($_POST['temp_file3']));
}

//======================================================== END ======= UPLOAD 3============
// เร่อม
 if($_FILES["files4"]["tmp_name"] != "")
{
			$upload = $_FILES["files4"]["tmp_name"];
			$upload_file = $_FILES["files4"]["type"];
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
							$new4_upload = $upload_time.$filename;
			
copy($_FILES["files4"]["tmp_name"], DATA_DIR."/tkk2/$new4_upload");		
@unlink(DATA_DIR."/tkk2/".basename($_POST['temp_file4']));
}
//======================================================== END ======= UPLOAD 4 ============	

$GLOBALS['MO_TKK2_SKIP_AUTO_HISTORY'] = true;
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK2,array(
			"category"=>"$_POST[CATEGORY]",
			"cateschool"=>"$_POST[CATESCHOOL]",
			"date"=>"$_POST[DATE]",
			"group_ska"=>"$_POST[GROUP_SKA]",
			"school"=>"$_POST[SCHOOL]",
			"topic"=>"$_POST[TOPIC]",
			"tabain"=>"$_POST[TABAIN]",
			"namecom"=>"$_POST[NAMECOM]",
			"sentback"=>"$_POST[SENTBACK]",
			"edit"=>"$_POST[EDIT]",
			"post_date"=>"".TIMESTAMP."",
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1",
		)," id=$_GET[id] ");
		$db->closedb ();

if($new1_upload !=""){
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK2,array(
			"category"=>"$_POST[CATEGORY]",
			"full_text"=>"$new1_upload"
			)," id=$_GET[id] ");
		$db->closedb ();
	}
if($new2_upload !=""){
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK2,array(
			"category"=>"$_POST[CATEGORY]",
			"full_texts"=>"$new2_upload"
			)," id=$_GET[id] ");
		$db->closedb ();
	}

if($new3_upload !=""){
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK2,array(
			"category"=>"$_POST[CATEGORY]",
			"full_textu"=>"$new3_upload"
			)," id=$_GET[id] ");
		$db->closedb ();
	}

if($new4_upload !=""){
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK2,array(
			"category"=>"$_POST[CATEGORY]",
			"full_texto"=>"$new4_upload"
			)," id=$_GET[id] ");
		$db->closedb ();
	}

} else {
			//ทำการเพิ่มข้อมูลลงดาต้าเบส
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$db->update_db(TB_TKK2,array(
			"category"=>"$_POST[CATEGORY]",
			"cateschool"=>"$_POST[CATESCHOOL]",
			"date"=>"$_POST[DATE]",
			"group_ska"=>"$_POST[GROUP_SKA]",
			"school"=>"$_POST[SCHOOL]",
			"topic"=>"$_POST[TOPIC]",
			"tabain"=>"$_POST[TABAIN]",
			"namecom"=>"$_POST[NAMECOM]",
			"sentback"=>"$_POST[SENTBACK]",
			"edit"=>"$_POST[EDIT]",
			"post_date"=>"".TIMESTAMP."",
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1"
	)," id=$_GET[id] ");
		$db->closedb ();

if($new1_upload !=""){
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK2,array(
			"category"=>"$_POST[CATEGORY]",
			"full_text"=>"$new1_upload"
			)," id=$_GET[id] ");
		$db->closedb ();
	}

if($new2_upload !=""){
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK2,array(
			"category"=>"$_POST[CATEGORY]",
			"full_texts"=>"$new2_upload"
			)," id=$_GET[id] ");
		$db->closedb ();
	}

if($new3_upload !=""){
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK2,array(
			"category"=>"$_POST[CATEGORY]",
			"full_textu"=>"$new3_upload"
			)," id=$_GET[id] ");
		$db->closedb ();
	}

if($new4_upload !=""){
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK2,array(
			"category"=>"$_POST[CATEGORY]",
			"full_texto"=>"$new4_upload"
			)," id=$_GET[id] ");
		$db->closedb ();
	}
}
$GLOBALS['MO_TKK2_SKIP_AUTO_HISTORY'] = false;
$__sch_id   = intval($arr['usersch']['id'] ?? 0);
$__sch_name = trim((string)($arr['usersch']['name'] ?? 'โรงเรียน'));
$__to_cat   = trim((string)($_POST['CATEGORY'] ?? 'B1'));
$__to_lbl   = mo_tkk2_format_category_label($__to_cat);
$__doc_id   = intval($_GET['id'] ?? 0);
$__is_ajax  = !empty($_GET['mo_ajax']);
$__reg_ts   = time();
$__receive_ts = $__reg_ts;
if ($__doc_id > 0) {
	$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
	if (file_exists('includes/time_config.in.php') && file_exists('modules/tkk6/holiday_helper.php')) {
		require_once 'includes/time_config.in.php';
		require_once 'modules/tkk6/holiday_helper.php';
		$__hmap = mo_tkk6_get_holidays_map($db, date('Y-m-d', $__reg_ts), date('Y-m-d', strtotime('+60 days', $__reg_ts)));
		$__receive_ts = mo_time_effective_receive_timestamp($__reg_ts, $__hmap);
		@$db->update_db(TB_TKK2, array("last_date" => (string)$__receive_ts), " id='{$__doc_id}' ");
	}
	mo_tkk2_log_history(
		$__doc_id,
		'school_send',
		$__sch_id,
		$__sch_name,
		$__sch_name,
		$__to_lbl,
		"{$__sch_name} ดึงกลับเพื่อแก้ไข และส่งไปยัง {$__to_lbl}",
		'SCH:' . $__sch_id,
		$__to_cat
	);
	$__doc_res = $db->select_query("SELECT idtabain, year FROM " . TB_TKK2 . " WHERE id='{$__doc_id}' LIMIT 1");
	$__doc_row = $__doc_res ? $db->fetch($__doc_res) : false;
	$db->closedb();
	if ($__is_ajax) {
		$__idtabain = trim((string)($__doc_row['idtabain'] ?? ''));
		$__year     = trim((string)($__doc_row['year'] ?? (date('Y') + 543)));
		$__dt       = mo_tkk2_format_thai_stamp_dt($__receive_ts);
		$__needs_stamp = ($new1_upload !== '' && strtolower(pathinfo($new1_upload, PATHINFO_EXTENSION)) === 'pdf');
		$__stamp_token = $__needs_stamp ? mo_tkk2_issue_stamp_token($__doc_id, $new1_upload, $__idtabain, $__year) : '';
		mo_tkk2_json_response(array(
			'ok'           => true,
			'doc_id'       => $__doc_id,
			'idtabain'     => $__idtabain,
			'year'         => $__year,
			'date_th'      => $__dt['date_th'],
			'time_th'      => $__dt['time_th'],
			'needs_stamp'  => $__needs_stamp,
			'stamp_token'  => $__stamp_token,
			'csrf_token'   => function_exists('mo_csrf_token') ? mo_csrf_token() : '',
			'redirect_url' => '?name=tkk2&file=index2&category=' . $__sch_id,
		), 200);
	}
}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการเพิ่ม  เข้าสู่ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
	    $ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"0 ;url=?name=tkk2&file=index2&category=".$arr['usersch']['id']."\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk2_edit"){
	//////////////////////////////////////////// กรณีเพิ่ม Form
	if(CheckLevelUsersch($_SESSION['usersch_user'],$_GET['op'])){
		//	CheckUser($_SESSION['user_user']);
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE username='".$_SESSION['usersch_user']."' ");
		$arr['usersch'] = $db->fetch($res['usersch']);
		//ดึงค่า
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_TKK2." WHERE id='".$_GET['id']."' ");
		$arr['tkk2'] = $db->fetch($res['tkk2']);
		$db->closedb ();
		
		$__cur_pr = (string)($arr['tkk2']['praphet'] ?? '1');
		if (!in_array($__cur_pr, array('1','2','3','4'), true)) $__cur_pr = '1';
		$__cur_date = !empty($arr['tkk2']['date']) ? trim((string)$arr['tkk2']['date']) : (!empty($_GET['dates']) ? trim((string)$_GET['dates']) : date('Y-m-d'));
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$__workings = array();
		$res['working'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE status='1' ORDER BY id ");
		while ($res['working'] && ($__w = $db->fetch($res['working']))) {
			$__workings[] = $__w;
		}
		$db->closedb();
		?>
<style>
.mo-tkk2-pill { display:flex; align-items:center; gap:8px; padding:10px 12px; border:1.5px solid #e2e8f0; border-radius:10px; background:#fff; cursor:pointer; transition:all .15s ease; font-weight:600; font-size:0.92rem; user-select:none; margin:0; min-height:44px; }
.mo-tkk2-pill:hover { border-color:#93c5fd; background:#f8fafc; }
.mo-tkk2-pill.is-active { border-color:var(--mo-primary,#0b5cad); background:var(--mo-primary-soft,#eff6ff); color:var(--mo-primary-dark,#073f78); box-shadow:0 0 0 2px rgba(11,92,173,0.14); }
</style>
<div class="container-md py-3 px-2 px-md-3" style="max-width:860px;">
	<form name="myform" method="post" action="?name=tkk2&file=addarea2&op=tkk2_edit&action=edit&id=<?=htmlspecialchars((string)($_GET['id'] ?? ''), ENT_QUOTES, 'UTF-8');?>" enctype="multipart/form-data" id="myform">
		<input type="hidden" name="CATEGORY" value="B1">
		<input type="hidden" name="SCHOOL" value="<?=htmlspecialchars((string)($arr['usersch']['name'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
		<input type="hidden" name="SENTBACK" value="ส่งคืน">
		<input type="hidden" name="EDIT" value="นำส่งกลุ่ม">
		<input type="hidden" name="NAMECOM" value="o">

		<div class="card border-0 shadow-sm" style="border-radius:14px;overflow:hidden;">
			<div class="card-header bg-light border-bottom py-3 px-3 px-md-4">
				<h5 class="mb-0 fw-bold text-dark">✏️ แก้ไขส่งหนังสือถึงสำนักงาน</h5>
				<div class="text-muted small">ผู้ส่ง: <?=htmlspecialchars((string)($arr['usersch']['name'] ?? ''), ENT_QUOTES, 'UTF-8');?></div>
			</div>
			<div class="card-body p-3 p-md-4">
				<div class="mb-3">
					<label class="form-label fw-semibold small text-secondary mb-2">ประเภท / ชั้นความเร็ว</label>
					<div class="row g-2">
						<?php
						$__priorities = array('1'=>'ปกติ','2'=>'ด่วน','3'=>'ด่วนมาก','4'=>'ด่วนที่สุด');
						foreach ($__priorities as $__pv => $__plbl): ?>
							<div class="col-6 col-sm-3">
								<label class="mo-tkk2-pill <?=$__pv===$__cur_pr?'is-active':'';?>" for="pr_<?=$__pv;?>">
									<input type="radio" class="form-check-input m-0 mo-pr-radio" name="PRAPHET" id="pr_<?=$__pv;?>" value="<?=$__pv;?>" <?=$__pv===$__cur_pr?'checked':'';?> onchange="moTkk2PrHighlight(this)">
									<img src="myoffice/<?=$__pv;?>.png" width="18" height="18" alt="">
									<span><?=$__plbl;?></span>
								</label>
							</div>
						<?php endforeach; ?>
					</div>
				</div>

				<div class="mb-3">
					<label for="inp_topic" class="form-label fw-semibold small text-secondary">เรื่อง <span class="text-danger">*</span></label>
					<input type="text" name="TOPIC" id="inp_topic" class="form-control" value="<?=htmlspecialchars((string)($arr['tkk2']['topic'] ?? ''), ENT_QUOTES, 'UTF-8');?>" required>
				</div>

				<div class="row g-3 mb-3">
					<div class="col-12 col-md-6">
						<label for="inp_tabain" class="form-label fw-semibold small text-secondary">เลขที่หนังสือ</label>
						<input type="text" name="TABAIN" id="inp_tabain" class="form-control" value="<?=htmlspecialchars((string)($arr['tkk2']['tabain'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
					</div>
					<div class="col-12 col-md-6">
						<label for="inp_date" class="form-label fw-semibold small text-secondary">ลงวันที่</label>
						<input type="date" name="DATE" id="inp_date" class="form-control" value="<?=htmlspecialchars($__cur_date, ENT_QUOTES, 'UTF-8');?>">
					</div>
				</div>

				<div class="row g-3 mb-3">
					<div class="col-12 col-md-6">
						<label class="form-label fw-semibold small text-secondary">ผู้ส่ง</label>
						<input type="text" class="form-control bg-light" value="<?=htmlspecialchars((string)($arr['usersch']['name'] ?? ''), ENT_QUOTES, 'UTF-8');?>" readonly>
					</div>
					<div class="col-12 col-md-6">
						<label for="inp_group_ska" class="form-label fw-semibold small text-secondary">ถึงกลุ่ม <span class="text-danger">*</span></label>
						<select name="GROUP_SKA" id="inp_group_ska" class="form-select" required>
							<option value="">-- เลือกกลุ่ม --</option>
							<?php foreach ($__workings as $__w): ?>
								<option value="<?=intval($__w['id']);?>" <?=($__w['id'] == ($arr['tkk2']['group_ska'] ?? '') ? 'selected' : '');?>>
									<?=htmlspecialchars((string)$__w['category_name'], ENT_QUOTES, 'UTF-8');?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>
				</div>

				<div class="mb-3 pt-2 border-top">
					<label class="form-label fw-semibold small text-secondary mb-2">แนบไฟล์เอกสาร (เลือกใหม่เฉพาะไฟล์ที่ต้องการเปลี่ยน)</label>
					<div class="row g-3">
						<?php
						$__file_slots = array(
							array('name'=>'files1', 'temp'=>'temp_file1', 'col'=>'full_text',  'label'=>'หนังสือนำ (.pdf)'),
							array('name'=>'files2', 'temp'=>'temp_file2', 'col'=>'full_texts', 'label'=>'สิ่งที่ส่งมาด้วย 1'),
							array('name'=>'files3', 'temp'=>'temp_file3', 'col'=>'full_textu', 'label'=>'สิ่งที่ส่งมาด้วย 2'),
							array('name'=>'files4', 'temp'=>'temp_file4', 'col'=>'full_texto', 'label'=>'สิ่งที่ส่งมาด้วย 3'),
						);
						foreach ($__file_slots as $__fs):
							$__cur_f = (string)($arr['tkk2'][$__fs['col']] ?? '');
						?>
							<div class="col-12 col-md-6">
								<label class="form-label small text-muted mb-1"><?=$__fs['label'];?></label>
								<input type="file" name="<?=$__fs['name'];?>" class="form-control form-control-sm">
								<?php if ($__cur_f !== ''): ?>
									<div class="small mt-1">
										📎 <a href="data/tkk2/<?=htmlspecialchars($__cur_f, ENT_QUOTES, 'UTF-8');?>" target="_blank" class="text-primary text-decoration-underline"><?=htmlspecialchars($__cur_f, ENT_QUOTES, 'UTF-8');?></a>
										<input type="hidden" name="<?=$__fs['temp'];?>" value="<?=htmlspecialchars($__cur_f, ENT_QUOTES, 'UTF-8');?>">
									</div>
								<?php endif; ?>
							</div>
						<?php endforeach; ?>
					</div>
				</div>

				<div class="row g-2 mt-4 pt-3 border-top">
					<div class="col-6 col-md-auto ms-md-auto">
						<button type="button" class="btn btn-outline-secondary w-100 px-4 py-2 fw-semibold" style="min-height:44px;" onclick="history.back();">
							&larr; ย้อนกลับ
						</button>
					</div>
					<div class="col-6 col-md-auto">
						<button type="submit" name="submit" class="btn btn-primary w-100 px-5 py-2 fw-semibold" style="min-height:44px;">
							บันทึกส่งเอกสาร
						</button>
					</div>
				</div>
			</div>
		</div>
	</form>
</div>
<script type="text/javascript">
function moTkk2PrHighlight(el) {
	var all = document.querySelectorAll('.mo-pr-radio');
	for (var i = 0; i < all.length; i++) {
		var p = all[i].closest('.mo-tkk2-pill');
		if (p) p.classList.toggle('is-active', all[i].checked);
	}
}
(function () {
	var form = document.getElementById('myform');
	if (!form) return;
	var isSubmitting = false;
	form.addEventListener('submit', function (e) {
		if (isSubmitting) return;
		var fileInput = form.querySelector('input[name="files1"]');
		var pdfFile = (fileInput && fileInput.files && fileInput.files[0]) ? fileInput.files[0] : null;
		if (!pdfFile || !/\.pdf$/i.test(pdfFile.name) || typeof window.moRegisterAndStampForm !== 'function') {
			return;
		}
		e.preventDefault();
		isSubmitting = true;
		var btn = form.querySelector('button[type="submit"]');
		var origText = btn ? btn.textContent : '';
		if (btn) btn.disabled = true;

		window.moRegisterAndStampForm({
			form: form,
			file: pdfFile,
			stampPngUrl: 'laysen/Received stamp.png',
			applyStampUrl: 'modules/tkk2/apply_stamp.php',
			onStage: function (stage, regData) {
				if (!btn) return;
				if (stage === 'registering') btn.textContent = '⏳ กำลังบันทึกข้อมูล...';
				else if (stage === 'stamping') btn.textContent = '⏳ กำลังประทับตราวันเวลาลง PDF...';
				else if (stage === 'uploading_stamp') btn.textContent = '⏳ กำลังอัปโหลดไฟล์ประทับตรา...';
				else if (stage === 'retrying') btn.textContent = '⏳ กำลังลองอัปโหลดอีกครั้ง...';
			},
			onError: function (msg, extra) {
				isSubmitting = false;
				if (btn) {
					btn.disabled = false;
					btn.textContent = origText;
				}
				alert(msg || 'ไม่สามารถบันทึกข้อมูลได้ กรุณาลองใหม่อีกครั้ง');
				if (extra && extra.expired) {
					window.location.href = 'index.php?expired=1';
				}
			},
			onComplete: function (regData) {
				window.location.href = (regData && regData.redirect_url) ? regData.redirect_url : '?name=tkk2&file=index2';
			},
			onStampFailed: function (regData, errInfo) {
				alert('บันทึกข้อมูลแล้ว แต่ประทับตรา PDF ไม่สำเร็จ: ' + (errInfo && errInfo.message ? errInfo.message : 'ไม่ทราบสาเหตุ'));
				window.location.href = (regData && regData.redirect_url) ? regData.redirect_url : '?name=tkk2&file=index2';
			}
		});
	});
})();
</script>
<script src="assets/vendor/pdf-lib/pdf-lib.min.js"></script>
<script src="assets/js/pdf-stamp.js?v=<?= @filemtime('assets/js/pdf-stamp.js') ?: 1; ?>"></script>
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
			@unlink("tkk2icon/".$arr['tkk2']['post_date'].".jpg");
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=tkk2&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=tkk2&category=1\"><B>กลับหน้า จัดการ</B></A>";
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
			@unlink("tkk2icon/".$arr['tkk2']['post_date'].".jpg");
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=tkk2&category=1\"><B>กลับหน้ารับหนังสือ/B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
?>