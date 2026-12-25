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
		//$db->closedb ();
			$FILE = $_FILES['files1'];
			$FILE = $_FILES['files2'];
			$FILE = $_FILES['files3'];
			$FILE = $_FILES['files4'];
			$FILE = $_FILES['files5'];
		if (!$_POST['CATEGORY'] OR !$_POST['KOM']){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}
		
		//echo $filesw_name;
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
copy($_FILES["files1"]["tmp_name"], DATA_DIR."/tkk4/$new1_upload");		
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
			
copy($_FILES["files2"]["tmp_name"], DATA_DIR."/tkk4/$new2_upload");		
//======================================================== BEGIN ===== UPLOAD 3 ============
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
			
copy($_FILES["files3"]["tmp_name"], DATA_DIR."/tkk4/$new3_upload");		
//======================================================== BEGIN ===== UPLOAD 4 ============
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
			
copy($_FILES["files4"]["tmp_name"], DATA_DIR."/tkk4/$new4_upload");		
//======================================================== END ======= UPLOAD 4 ============
// เร่อม
 if($_FILES["files5"]["tmp_name"] != "")
{
			$upload = $_FILES["files5"]["tmp_name"];
			$upload_file = $_FILES["files5"]["type"];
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
							$new5_upload = $upload_time.$filename;
			
copy($_FILES["files5"]["tmp_name"], DATA_DIR."/tkk4/$new5_upload");		
//======================================================== END ======= UPLOAD 4 ============
 }	
}	
}	
}	
			  		//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$__cat_vals = array_values(array_unique(array_filter(array_map(function($v) {
			return (string)intval($v);
		}, (array)($_POST['CATEGORY'] ?? array())), function($v) {
			return $v !== '';
		})));
		$__cat_str = ',' . implode(',', $__cat_vals) . ',';
		$__update_data = array(
			"category" => $__cat_str,
			"praphet" => "$_POST[PRAPHET]",
			"tabain" => "$_POST[TABAIN]",
			"topic" => "$_POST[TOPIC]",
			"ska2" => "$_POST[SKA2]",
			"kom" => "$_POST[KOM]",
			"group_ska" => "$_POST[GROUP_SKA]",
			"date" => "$_POST[DATE]",
			"update_date" => "".TIMESTAMP."",
			"enable_comment" => "1",
			"full_text" => "$new1_upload",
			"full_texts" => "$new2_upload",
			"full_textu" => "$new3_upload",
			"full_texto" => "$new4_upload",
			"full_texty" => "$new5_upload"
		);
		if (is_array($arr['tkk4']) && array_key_exists('target_schools', $arr['tkk4'])) {
			$__update_data['target_schools'] = $__cat_str;
		}
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK4, $__update_data, " id=$_GET[id] ");
		$db->closedb ();
} else {
		//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$__cat_vals = array_values(array_unique(array_filter(array_map(function($v) {
			return (string)intval($v);
		}, (array)($_POST['CATEGORY'] ?? array())), function($v) {
			return $v !== '';
		})));
		$__cat_str = ',' . implode(',', $__cat_vals) . ',';
		$__update_data = array(
			"category" => $__cat_str,
			"praphet" => "$_POST[PRAPHET]",
			"tabain" => "$_POST[TABAIN]",
			"topic" => "$_POST[TOPIC]",
			"ska2" => "$_POST[SKA2]",
			"kom" => "$_POST[KOM]",
			"group_ska" => "$_POST[GROUP_SKA]",
			"date" => "$_POST[DATE]",
			"update_date" => "".TIMESTAMP."",
			"enable_comment" => "1"
		);
		if (is_array($arr['tkk4']) && array_key_exists('target_schools', $arr['tkk4'])) {
			$__update_data['target_schools'] = $__cat_str;
		}
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK4, $__update_data, " id=$_GET[id] ");
		$db->closedb ();
}
		$ProcessOutput .= "<BR><BR>";
$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
	$ProcessOutput .= "<CENTER><FONT COLOR=\"#336600\"><B>ได้ทำการเพิ่ม  เข้าสู่ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
	$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=tkk4&file=checksong&op=tkk4_edit&id=".$arr['tkk4']['id']."\">";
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

	//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$query = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($query);
         	//ดึงค่า
		
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$query = $db->select_query("SELECT * FROM ".TB_TKK4."  WHERE id='".$_GET['id']."' ");
		$arr['tkk4'] = $db->fetch($query);
		$db->closedb ();
		$__full_tabain = WEB_ADDRESS . ($arr['tkk4']['tab'] ?? '') . ($arr['tkk4']['idtabain'] ?? '');
		$__cur_date = !empty($arr['tkk4']['date']) ? trim((string)$arr['tkk4']['date']) : (!empty($_GET['dates']) ? trim((string)$_GET['dates']) : date('Y-m-d'));
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$__amps = array();
		$__sch_name_map = array();
		$query1 = $db->select_query("SELECT * FROM ".TB_AMP_CAT." ");
		while ($query1 && ($__amp = $db->fetch($query1))) {
			$__schools = array();
			$__qsch = $db->select_query("SELECT * FROM ".TB_usersch." WHERE address='".$__amp['level']."' and status='1' ORDER BY id ");
			while ($__qsch && ($__sch = $db->fetch($__qsch))) {
				$__schools[] = $__sch;
				$__sch_name_map[intval($__sch['id'])] = trim((string)$__sch['name']);
			}
			$__amp['schools'] = $__schools;
			$__amps[] = $__amp;
		}
		// ตรวจสอบปลายทางที่เลือกไว้ตั้งแต่ตอนออกเลขส่ง (target_schools)
		$__preset_raw = trim((string)($arr['tkk4']['target_schools'] ?? ''));
		$__has_preset = ($__preset_raw !== '');
		$__preset_ids = array();
		$__preset_is_ext = false;
		if ($__has_preset) {
			$__parts = array_filter(array_map('trim', explode(',', $__preset_raw)), function($v) { return $v !== ''; });
			if (count($__parts) === 1 && reset($__parts) === '0') {
				$__preset_is_ext = true;
				$__preset_ids = array('0');
			} else {
				foreach ($__parts as $__pv) {
					$__pid = intval($__pv);
					if ($__pid > 0) $__preset_ids[] = (string)$__pid;
				}
				if (empty($__preset_ids)) {
					$__preset_is_ext = true;
					$__preset_ids = array('0');
				}
			}
		}
		$db->closedb();
		?>
<div class="container-md py-3 px-2 px-md-3" style="max-width:860px;">
	<form name="myform" method="post" action="?name=tkk4&file=addschool&op=tkk4_edit&action=edit&id=<?=htmlspecialchars((string)($_GET['id'] ?? ''), ENT_QUOTES, 'UTF-8');?>" enctype="multipart/form-data" id="myform" onsubmit="return checkregis()">
		<input type="hidden" name="TABAIN" value="<?=htmlspecialchars($__full_tabain, ENT_QUOTES, 'UTF-8');?>">
		<input type="hidden" name="PRAPHET" value="<?=htmlspecialchars((string)($arr['tkk4']['praphet'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
		<input type="hidden" name="NAMECOME" value="1">
		<input type="hidden" name="KOM" value="<?=htmlspecialchars((string)($arr['tkk4']['kom'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
		<input type="hidden" name="SKA2" value="1">

		<div class="card border-0 shadow-sm" style="border-radius:14px;overflow:hidden;">
			<div class="card-header bg-light border-bottom py-3 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
				<div>
					<h5 class="mb-0 fw-bold text-dark">📤 แนบไฟล์หนังสือส่ง</h5>
					<div class="text-muted small">กำหนดผู้รับและแนบไฟล์เอกสารเพื่อส่งออก</div>
				</div>
				<span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-3 py-2 fs-6">
					<?=htmlspecialchars($__full_tabain, ENT_QUOTES, 'UTF-8');?>
				</span>
			</div>
			<div class="card-body p-3 p-md-4">
				<div class="row g-3 mb-3">
					<div class="col-12 col-md-8">
						<label for="inp_topic" class="form-label fw-semibold small text-secondary">เรื่อง <span class="text-danger">*</span></label>
						<input type="text" name="TOPIC" id="inp_topic" class="form-control" value="<?=htmlspecialchars((string)($arr['tkk4']['topic'] ?? ''), ENT_QUOTES, 'UTF-8');?>" required>
					</div>
					<div class="col-12 col-md-4">
						<label for="inp_date" class="form-label fw-semibold small text-secondary">ลงวันที่ <span class="text-danger">*</span></label>
						<input type="date" name="DATE" id="inp_date" class="form-control" value="<?=htmlspecialchars($__cur_date, ENT_QUOTES, 'UTF-8');?>" required>
					</div>
				</div>

				<!-- ส่งถึง -->
				<div class="mb-3 pt-2 border-top">
					<label class="form-label fw-semibold small text-secondary mb-2">📨 ส่งถึง</label>

					<?php if ($__has_preset): ?>
						<div id="moTkk4PresetView">
							<input type="hidden" name="GROUP_SKA" value="<?= htmlspecialchars((string)($arr['tkk4']['group_ska'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" data-preset-field="1">
							<?php foreach ($__preset_ids as $__pid): ?>
								<input type="hidden" name="CATEGORY[]" value="<?= htmlspecialchars($__pid, ENT_QUOTES, 'UTF-8'); ?>" data-preset-field="1">
							<?php endforeach; ?>

							<div class="p-3 rounded-3 bg-light border">
								<?php if ($__preset_is_ext): ?>
									<div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
										<div class="d-flex flex-wrap align-items-center gap-2">
											<span class="badge bg-secondary">🏢 หน่วยงานนอกระบบ</span>
											<span class="fw-semibold text-dark"><?= htmlspecialchars((string)($arr['tkk4']['group_ska'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></span>
										</div>
										<button type="button" class="btn btn-outline-primary btn-sm py-1 px-2" onclick="moTkk4ToggleEditTarget(true)">
											✏️ แก้ไข
										</button>
									</div>
								<?php else: ?>
									<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
										<span class="fw-semibold text-primary small">🏫 หน่วยงานในระบบ (โรงเรียนในสังกัด)</span>
										<div class="d-flex align-items-center gap-2">
											<span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25">เลือกไว้แล้ว <?= count($__preset_ids) ?> แห่ง</span>
											<button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" onclick="moTkk4ToggleEditTarget(true)">
												✏️ แก้ไข
											</button>
										</div>
									</div>
									<div class="d-flex flex-wrap gap-1" style="max-height:180px;overflow-y:auto;">
										<?php foreach ($__preset_ids as $__pid):
											$__sn = $__sch_name_map[intval($__pid)] ?? ('โรงเรียน #' . $__pid);
										?>
											<span class="badge bg-white text-dark border fw-normal py-1 px-2"><?= htmlspecialchars($__sn, ENT_QUOTES, 'UTF-8'); ?></span>
										<?php endforeach; ?>
									</div>
								<?php endif; ?>
								<div class="form-text text-muted mt-2 mb-0">กำหนดปลายทางไว้เรียบร้อยแล้วตั้งแต่ตอนออกเลขส่ง — กด <strong>แก้ไข</strong> หากต้องการเปลี่ยนโรงเรียนที่จะส่ง หรือแนบไฟล์แล้วกด <strong>บันทึกการส่ง</strong> ได้ทันที</div>
							</div>
						</div>

						<div id="moTkk4EditTarget" style="display:none;">
							<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
								<span class="small fw-semibold text-primary">✏️ กำลังแก้ไขปลายทางที่จะส่ง</span>
								<button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" onclick="moTkk4ToggleEditTarget(false)">
									ยกเลิกการแก้ไข (ใช้ค่าเดิม)
								</button>
							</div>

							<div class="p-3 rounded-3 bg-light border mb-2">
								<div class="row g-2 align-items-center">
									<div class="col-12 col-md-auto">
										<label class="form-check-label d-flex align-items-center gap-2 fw-semibold" style="cursor:pointer;">
											<input type="checkbox" class="form-check-input m-0" name="CATEGORY[]" value="0" data-edit-field="1" disabled<?= $__preset_is_ext ? ' checked' : ''; ?>>
											<span>หน่วยงานนอกระบบ</span>
										</label>
									</div>
									<div class="col-12 col-md">
										<input type="text" name="GROUP_SKA" class="form-control form-control-sm" placeholder="ระบุชื่อหน่วยงานนอกระบบ (ถ้ามี)" value="<?= htmlspecialchars($__preset_is_ext ? (string)($arr['tkk4']['group_ska'] ?? '') : '', ENT_QUOTES, 'UTF-8'); ?>" data-edit-field="1" disabled>
									</div>
								</div>
							</div>

							<div class="p-3 rounded-3 bg-light border">
								<div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
									<label class="form-check-label d-flex align-items-center gap-2 fw-semibold text-primary" style="cursor:pointer;">
										<input type="checkbox" class="form-check-input m-0" name="GROUP_SKA" value="หน่วยงานในระบบ" id="chkEditInternal" data-edit-field="1" disabled onclick="myoffice(this.checked, 'z1')"<?= !$__preset_is_ext ? ' checked' : ''; ?>>
										<span>🏫 โรงเรียนในสังกัด (คลิกเพื่อเลือกอำเภอ/โรงเรียน)</span>
									</label>
									<span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25" id="moTkk4SelectedCount">เลือกอยู่ <?= $__preset_is_ext ? 0 : count($__preset_ids); ?> แห่ง</span>
								</div>

								<div id="groupz1" style="<?= !$__preset_is_ext ? '' : 'display:none;'; ?>" class="mt-3 pt-2 border-top">
									<div class="d-flex flex-column gap-2">
										<?php foreach ($__amps as $__amp):
											$__aid = htmlspecialchars((string)$__amp['id'], ENT_QUOTES, 'UTF-8');
											$__amp_selected = 0;
											foreach ($__amp['schools'] as $__s_chk) {
												if (in_array((string)intval($__s_chk['id']), $__preset_ids, true)) {
													$__amp_selected++;
												}
											}
										?>
											<div class="rounded-3 border bg-white p-2 px-3">
												<label class="form-check-label d-flex align-items-center gap-2 fw-semibold text-dark" style="cursor:pointer;">
													<input type="checkbox" class="form-check-input m-0" onclick="myoffice(this.checked, '<?=$__aid;?>')"<?= $__amp_selected > 0 ? ' checked' : ''; ?>>
													<span><?=htmlspecialchars((string)$__amp['category_name'], ENT_QUOTES, 'UTF-8');?></span>
													<span class="badge <?= $__amp_selected > 0 ? 'bg-primary text-white' : 'bg-secondary bg-opacity-10 text-secondary'; ?> ms-auto" id="ampCount<?=$__aid;?>"><?= $__amp_selected > 0 ? ('เลือก ' . $__amp_selected . ' / ') : ''; ?><?=count($__amp['schools']);?> แห่ง</span>
												</label>

												<div id="group<?=$__aid;?>" style="<?= $__amp_selected > 0 ? '' : 'display:none;'; ?>" class="mt-2 pt-2 border-top">
													<div class="d-flex gap-2 mb-2">
														<button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" onclick="moTkk4CheckAll('group<?=$__aid;?>', true)">เลือกทั้งหมด</button>
														<button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" onclick="moTkk4CheckAll('group<?=$__aid;?>', false)">เอาออกทั้งหมด</button>
													</div>
													<div class="row g-2">
														<?php foreach ($__amp['schools'] as $__sch):
															$__is_checked = in_array((string)intval($__sch['id']), $__preset_ids, true);
														?>
															<div class="col-12 col-sm-6">
																<label class="d-flex align-items-center gap-2 p-2 rounded border bg-light small m-0" style="cursor:pointer;">
																	<input type="checkbox" class="form-check-input m-0" name="CATEGORY[]" value="<?=htmlspecialchars((string)$__sch['id'], ENT_QUOTES, 'UTF-8');?>" data-edit-field="1" data-amp-id="<?=$__aid;?>" disabled<?= $__is_checked ? ' checked' : ''; ?> onchange="moTkk4UpdateCounts()">
																	<span><strong class="text-danger"><?=htmlspecialchars((string)$__sch['id'], ENT_QUOTES, 'UTF-8');?></strong> <?=htmlspecialchars((string)$__sch['name'], ENT_QUOTES, 'UTF-8');?></span>
																</label>
															</div>
														<?php endforeach; ?>
													</div>
												</div>
											</div>
										<?php endforeach; ?>
									</div>
								</div>
							</div>
						</div>
					<?php else: ?>
						<!-- Fallback สำหรับรายการเก่าที่ออกเลขไว้ก่อนมีระบบจำปลายทาง -->
						<div class="p-3 rounded-3 bg-light border mb-2">
							<div class="row g-2 align-items-center">
								<div class="col-12 col-md-auto">
									<label class="form-check-label d-flex align-items-center gap-2 fw-semibold" style="cursor:pointer;">
										<input type="checkbox" class="form-check-input m-0" name="CATEGORY[]" value="0">
										<span>หน่วยงานนอกระบบ</span>
									</label>
								</div>
								<div class="col-12 col-md">
									<input type="text" name="GROUP_SKA" class="form-control form-control-sm" placeholder="ระบุชื่อหน่วยงานนอกระบบ (ถ้ามี)" value="<?= htmlspecialchars((string)($arr['tkk4']['group_ska'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
								</div>
							</div>
						</div>

						<div class="p-3 rounded-3 bg-light border">
							<label class="form-check-label d-flex align-items-center gap-2 fw-semibold text-primary" style="cursor:pointer;">
								<input type="checkbox" class="form-check-input m-0" name="GROUP_SKA" value="หน่วยงานในระบบ" onclick="myoffice(this.checked, 'z1')">
								<span>🏫 โรงเรียนในสังกัด (คลิกเพื่อเลือกอำเภอ/โรงเรียน)</span>
							</label>

							<div id="groupz1" style="display:none;" class="mt-3 pt-2 border-top">
								<div class="d-flex flex-column gap-2">
									<?php foreach ($__amps as $__amp):
										$__aid = htmlspecialchars((string)$__amp['id'], ENT_QUOTES, 'UTF-8');
									?>
										<div class="rounded-3 border bg-white p-2 px-3">
											<label class="form-check-label d-flex align-items-center gap-2 fw-semibold text-dark" style="cursor:pointer;">
												<input type="checkbox" class="form-check-input m-0" onclick="myoffice(this.checked, '<?=$__aid;?>')">
												<span><?=htmlspecialchars((string)$__amp['category_name'], ENT_QUOTES, 'UTF-8');?></span>
												<span class="badge bg-secondary bg-opacity-10 text-secondary ms-auto"><?=count($__amp['schools']);?> แห่ง</span>
											</label>

											<div id="group<?=$__aid;?>" style="display:none;" class="mt-2 pt-2 border-top">
												<div class="d-flex gap-2 mb-2">
													<button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" onclick="moTkk4CheckAll('group<?=$__aid;?>', true)">เลือกทั้งหมด</button>
													<button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" onclick="moTkk4CheckAll('group<?=$__aid;?>', false)">เอาออกทั้งหมด</button>
												</div>
												<div class="row g-2">
													<?php foreach ($__amp['schools'] as $__sch): ?>
														<div class="col-12 col-sm-6">
															<label class="d-flex align-items-center gap-2 p-2 rounded border bg-light small m-0" style="cursor:pointer;">
																<input type="checkbox" class="form-check-input m-0" name="CATEGORY[]" value="<?=htmlspecialchars((string)$__sch['id'], ENT_QUOTES, 'UTF-8');?>">
																<span><strong class="text-danger"><?=htmlspecialchars((string)$__sch['id'], ENT_QUOTES, 'UTF-8');?></strong> <?=htmlspecialchars((string)$__sch['name'], ENT_QUOTES, 'UTF-8');?></span>
															</label>
														</div>
													<?php endforeach; ?>
												</div>
											</div>
										</div>
									<?php endforeach; ?>
								</div>
							</div>
						</div>
					<?php endif; ?>
				</div>

				<!-- ไฟล์แนบ -->
				<div class="mb-3 pt-2 border-top">
					<label class="form-label fw-semibold small text-secondary mb-2">แนบไฟล์เอกสาร (หนังสือนำต้องเป็น .pdf)</label>
					<div class="row g-2">
						<div class="col-12 col-md-6">
							<label class="form-label small text-muted mb-1">หนังสือนำ (.pdf) <span class="text-danger">*</span></label>
							<input type="file" name="files1" class="form-control form-control-sm" accept=".pdf,application/pdf" required>
						</div>
						<div class="col-12 col-md-6">
							<label class="form-label small text-muted mb-1">สิ่งที่ส่งมาด้วย 1</label>
							<input type="file" name="files2" class="form-control form-control-sm">
						</div>
						<div class="col-12 col-md-6">
							<label class="form-label small text-muted mb-1">สิ่งที่ส่งมาด้วย 2</label>
							<input type="file" name="files3" class="form-control form-control-sm">
						</div>
						<div class="col-12 col-md-6">
							<label class="form-label small text-muted mb-1">สิ่งที่ส่งมาด้วย 3</label>
							<input type="file" name="files4" class="form-control form-control-sm">
						</div>
						<div class="col-12 col-md-6">
							<label class="form-label small text-muted mb-1">สิ่งที่ส่งมาด้วย 4</label>
							<input type="file" name="files5" class="form-control form-control-sm">
						</div>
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
							บันทึกการส่ง
						</button>
					</div>
				</div>
			</div>
		</div>
	</form>
</div>
<script type="text/javascript">
function myoffice(val, group_num) {
	var el = document.getElementById("group" + group_num);
	if (el) el.style.display = val ? "" : "none";
}
function moTkk4ToggleEditTarget(isEdit) {
	var presetView = document.getElementById("moTkk4PresetView");
	var editView = document.getElementById("moTkk4EditTarget");
	if (!presetView || !editView) return;
	presetView.style.display = isEdit ? "none" : "";
	editView.style.display = isEdit ? "" : "none";
	var presetFields = presetView.querySelectorAll("[data-preset-field]");
	for (var i = 0; i < presetFields.length; i++) presetFields[i].disabled = isEdit;
	var editFields = editView.querySelectorAll("[data-edit-field]");
	for (var j = 0; j < editFields.length; j++) editFields[j].disabled = !isEdit;
	if (isEdit) moTkk4UpdateCounts();
}
function moTkk4UpdateCounts() {
	var editView = document.getElementById("moTkk4EditTarget");
	if (!editView) return;
	var allSch = editView.querySelectorAll('input[type="checkbox"][name="CATEGORY[]"][data-amp-id]');
	var total = 0;
	var ampStats = {};
	for (var i = 0; i < allSch.length; i++) {
		var cb = allSch[i];
		var aid = cb.getAttribute("data-amp-id");
		if (!ampStats[aid]) ampStats[aid] = { total: 0, checked: 0 };
		ampStats[aid].total++;
		if (cb.checked) {
			total++;
			ampStats[aid].checked++;
		}
	}
	var badge = document.getElementById("moTkk4SelectedCount");
	if (badge) badge.textContent = "เลือกอยู่ " + total + " แห่ง";
	for (var key in ampStats) {
		var ab = document.getElementById("ampCount" + key);
		if (!ab) continue;
		var st = ampStats[key];
		if (st.checked > 0) {
			ab.textContent = "เลือก " + st.checked + " / " + st.total + " แห่ง";
			ab.className = "badge bg-primary text-white ms-auto";
		} else {
			ab.textContent = st.total + " แห่ง";
			ab.className = "badge bg-secondary bg-opacity-10 text-secondary ms-auto";
		}
	}
}
function moTkk4CheckAll(boxId, state) {
	var box = document.getElementById(boxId);
	if (!box) return;
	var chks = box.querySelectorAll('input[type="checkbox"][name="CATEGORY[]"]');
	for (var i = 0; i < chks.length; i++) chks[i].checked = state;
	moTkk4UpdateCounts();
}
function checkregis() {
	if (!document.myform.TOPIC.value.trim()) { alert("กรุณาใส่ชื่อเรื่อง"); document.myform.TOPIC.focus(); return false; }
	if (!document.myform.DATE.value.trim()) { alert("กรุณากรอกวันเดือนปี"); document.myform.DATE.focus(); return false; }
	var editView = document.getElementById("moTkk4EditTarget");
	if (editView && editView.style.display !== "none") {
		var checkedCats = editView.querySelectorAll('input[type="checkbox"][name="CATEGORY[]"]:checked');
		if (!checkedCats.length) { alert("กรุณาเลือกหน่วยงานหรือโรงเรียนที่จะส่งอย่างน้อย 1 แห่ง"); return false; }
	}
	if (!document.myform.files1.value) { alert("กรุณาแนบไฟล์"); document.myform.files1.focus(); return false; }
	return true;
}
</script>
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

