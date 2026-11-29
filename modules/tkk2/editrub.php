<?php 
 if($_GET['op'] == "tkk2_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีเพิ่ม Database
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_TKK2." ORDER BY id DESC LIMIT 1 ");
		$arr['tkk2'] = $db->fetch($res['tkk2']);
		$db->closedb ();
			$FILE = $_FILES['files1'];
			$FILE = $_FILES['files2'];
			$FILE = $_FILES['files3'];
			$FILE = $_FILES['files4'];
		if (!$_POST['CATEGORY'] OR !$_POST['TABAIN'] OR !$_POST['GROUP_SKA'] ){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}

//======================================================== BEGIN ===== UPLOAD 1 ============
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
copy($_FILES["files1"]["tmp_name"], DATA_DIR."/tkk2/$new1_upload");		
//======================================================== END ======= UPLOAD 1 ============
//======================================================== BEGIN ===== UPLOAD 2 ============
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
//======================================================== BEGIN ===== UPLOAD 2 ============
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
			
copy($_FILES["files3"]["tmp_name"], DATA_DIR."/tkk2/$new3_upload");		
//======================================================== BEGIN ===== UPLOAD 3 ============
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
			
copy($_FILES["files4"]["tmp_name"], DATA_DIR."/tkk2/$new4_upload");		
//======================================================== END ======= UPLOAD 4 ============
}
}
}
//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK2,array(
			"category"=>"$_POST[CATEGORY]",
			"praphet"=>"$_POST[PRAPHET]",
			"date"=>"$_POST[DATE]",
			"group_ska"=>"$_POST[GROUP_SKA]",
			"school"=>"$_POST[SCHOOL]",
			"topic"=>"$_POST[TOPIC]",
			"tabain"=>"$_POST[TABAIN]",
			"edit"=>"$_POST[EDIT]",
			"sentback"=>"$_POST[SENTBACK]",
			"namecom"=>"$_POST[NAMECOM]",
			"post_date"=>"".TIMESTAMP."",
			"update_date"=>"".TIMESTAMP."",
			"full_text"=>"$new1_upload",
			"full_texts"=>"$new2_upload",
			"full_textu"=>"$new3_upload",
			"full_texto"=>"$new4_upload"
		)," id=$_GET[id] ");
		$db->closedb ();
} else {
			//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK2,array(
			"category"=>"$_POST[CATEGORY]",
			"praphet"=>"$_POST[PRAPHET]",
			"date"=>"$_POST[DATE]",
			"group_ska"=>"$_POST[GROUP_SKA]",
			"school"=>"$_POST[SCHOOL]",
			"topic"=>"$_POST[TOPIC]",
			"tabain"=>"$_POST[TABAIN]",
			"namecom"=>"$_POST[NAMECOM]",
			"edit"=>"$_POST[EDIT]",
			"sentback"=>"$_POST[SENTBACK]",
			"post_date"=>"".TIMESTAMP."",
			"update_date"=>"".TIMESTAMP.""
		)," id=$_GET[id] ");
		$db->closedb ();
}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการเพิ่ม  เข้าสู่ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=tkk2&file=index5&op=tkk2_add&id=".$arr['tkk2']['id']."\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk2_edit"){
	//////////////////////////////////////////// กรณีเพิ่ม Form
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);	
//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_TKK2." ORDER BY id DESC LIMIT 1 ");
		$arr['tkk2'] = $db->fetch($res['tkk2']);
		$db->closedb ();

		$__cur_uid = intval($arr['user']['id'] ?? 0);
		$__cur_wg = intval($arr['user']['working'] ?? 0);
		$__cur_pr = (string)($arr['tkk2']['praphet'] ?? '1');
		if (!in_array($__cur_pr, array('1','2','3','4'), true)) $__cur_pr = '1';
		$__cur_date = !empty($_GET['dates']) ? trim((string)$_GET['dates']) : (!empty($arr['tkk2']['date']) ? trim((string)$arr['tkk2']['date']) : date('Y-m-d'));

		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$__workings = array();
		$res['category'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE status='1' ORDER BY id ");
		while ($res['category'] && ($__w = $db->fetch($res['category']))) {
			$__workings[] = $__w;
		}
		$__send_groups = array(
			'1' => array('title' => 'ธุรการกลุ่ม', 'edit' => 'นำส่งเอกสาร', 'sql' => "SELECT id, category_name FROM ".TB_user." WHERE turakan='7' and status='1' ORDER by id"),
			'2' => array('title' => 'ผู้อำนวยการกลุ่ม', 'edit' => 'นำส่งเจ้าหน้าที่', 'sql' => "SELECT id, category_name FROM ".TB_user." WHERE odgroup='4' and status='1' ORDER by id"),
			'3' => array('title' => 'เลขานุการ', 'edit' => 'เสนอแฟ้ม', 'sql' => "SELECT id, category_name FROM ".TB_user." WHERE work='9' and status='1' ORDER by id"),
			'4' => array('title' => 'เจ้าหน้าที่ในกลุ่ม', 'edit' => 'จัดเก็บ', 'sql' => "SELECT id, category_name FROM ".TB_user." WHERE working='".$__cur_wg."' and status='1' ORDER BY level "),
		);
		foreach ($__send_groups as $__gk => $__gcfg) {
			$__mems = array();
			$__rg = $db->select_query($__gcfg['sql']);
			while ($__rg && ($__mr = $db->fetch($__rg))) {
				$__mems[] = $__mr;
			}
			$__send_groups[$__gk]['members'] = $__mems;
		}
		$db->closedb();
		?>
<style>
.mo-tkk2-pill { display:flex; align-items:center; gap:8px; padding:10px 12px; border:1.5px solid #e2e8f0; border-radius:10px; background:#fff; cursor:pointer; transition:all .15s ease; font-weight:600; font-size:0.92rem; user-select:none; margin:0; min-height:44px; }
.mo-tkk2-pill:hover { border-color:#93c5fd; background:#f8fafc; }
.mo-tkk2-pill.is-active { border-color:var(--mo-primary,#0b5cad); background:var(--mo-primary-soft,#eff6ff); color:var(--mo-primary-dark,#073f78); box-shadow:0 0 0 2px rgba(11,92,173,0.14); }
.mo-tkk2-box { background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:14px 16px; margin-top:12px; }
.mo-tkk2-person { display:flex; align-items:center; gap:8px; padding:9px 12px; background:#fff; border:1.5px solid #e2e8f0; border-radius:9px; cursor:pointer; transition:all .12s ease; margin:0; font-size:0.92rem; min-height:42px; }
.mo-tkk2-person:hover { border-color:#93c5fd; background:#f0f9ff; }
.mo-tkk2-person.is-selected { border-color:var(--mo-primary,#0b5cad); background:var(--mo-primary-soft,#eff6ff); color:var(--mo-primary-dark,#073f78); font-weight:600; }
</style>
<div class="container-md py-3 px-2 px-md-3" style="max-width:860px;">
	<form name="myform" method="post" action="?name=tkk2&file=editrub&op=tkk2_edit&action=edit&id=<?=htmlspecialchars((string)($arr['tkk2']['id'] ?? ''), ENT_QUOTES, 'UTF-8');?>" enctype="multipart/form-data" id="myform" onsubmit="return checkregis()">
		<input type="hidden" name="SENTBACK" value="ส่งคืนสารบรรณ">
		<input type="hidden" name="NAMECOM" value="<?=$__cur_uid;?>">

		<div class="card border-0 shadow-sm" style="border-radius:14px;overflow:hidden;">
			<div class="card-header bg-light border-bottom py-3 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
				<div>
					<h5 class="mb-0 fw-bold text-dark">📥 ลงทะเบียนรับหนังสือนอกระบบ</h5>
					<div class="text-muted small">แก้ไขรายละเอียดและนำส่งเอกสาร</div>
				</div>
				<span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-3 py-2 fs-6">
					เลขทะเบียนรับ <?=htmlspecialchars((string)($arr['tkk2']['idtabain'] ?? ''), ENT_QUOTES, 'UTF-8');?>
				</span>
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

				<div class="row g-3 mb-3">
					<div class="col-12 col-md-6">
						<label for="inp_tabain" class="form-label fw-semibold small text-secondary">เลขที่หนังสือ <span class="text-danger">*</span></label>
						<input type="text" name="TABAIN" id="inp_tabain" class="form-control" value="<?=htmlspecialchars((string)($arr['tkk2']['tabain'] ?? ''), ENT_QUOTES, 'UTF-8');?>" required>
					</div>
					<div class="col-12 col-md-6">
						<label for="inp_date" class="form-label fw-semibold small text-secondary">ลงวันที่ <span class="text-danger">*</span></label>
						<input type="date" name="DATE" id="inp_date" class="form-control" value="<?=htmlspecialchars($__cur_date, ENT_QUOTES, 'UTF-8');?>" required>
					</div>
				</div>

				<div class="mb-3">
					<label for="inp_topic" class="form-label fw-semibold small text-secondary">เรื่อง <span class="text-danger">*</span></label>
					<input type="text" name="TOPIC" id="inp_topic" class="form-control" value="<?=htmlspecialchars((string)($arr['tkk2']['topic'] ?? ''), ENT_QUOTES, 'UTF-8');?>" placeholder="ระบุชื่อเรื่องของหนังสือ" required>
				</div>

				<div class="row g-3 mb-3">
					<div class="col-12 col-md-6">
						<label for="inp_school" class="form-label fw-semibold small text-secondary">จาก (หน่วยงานต้นทาง)</label>
						<input type="text" name="SCHOOL" id="inp_school" class="form-control" value="<?=htmlspecialchars((string)($arr['tkk2']['school'] ?? ''), ENT_QUOTES, 'UTF-8');?>" placeholder="ระบุชื่อหน่วยงาน / โรงเรียน">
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
					<label class="form-label fw-semibold small text-secondary mb-2">นำส่ง <span class="text-danger">*</span></label>
					<div class="row g-2">
						<?php foreach ($__send_groups as $__gk => $__g): ?>
							<div class="col-6 col-md-3">
								<label class="mo-tkk2-pill" for="chk<?=$__gk;?>">
									<input type="checkbox" class="form-check-input m-0 mo-send-chk" name="EDIT" id="chk<?=$__gk;?>" value="<?=htmlspecialchars($__g['edit'], ENT_QUOTES, 'UTF-8');?>" onclick="myoffice(this.checked, '<?=$__gk;?>', this)">
									<span><?=htmlspecialchars($__g['title'], ENT_QUOTES, 'UTF-8');?></span>
								</label>
							</div>
						<?php endforeach; ?>
					</div>
					<?php foreach ($__send_groups as $__gk => $__g): ?>
						<div id="group<?=$__gk;?>" class="mo-tkk2-box" style="display:none;">
							<div class="small fw-semibold text-primary mb-2">เลือกรายชื่อผู้รับ (<?=htmlspecialchars($__g['title'], ENT_QUOTES, 'UTF-8');?>)</div>
							<?php if (empty($__g['members'])): ?>
								<div class="text-muted small">ไม่พบรายชื่อในกลุ่มนี้</div>
							<?php else: ?>
								<div class="row g-2">
									<?php foreach ($__g['members'] as $__m): ?>
										<div class="col-12 col-md-6">
											<label class="mo-tkk2-person">
												<input type="radio" class="form-check-input m-0" name="CATEGORY" value="<?=intval($__m['id']);?>" onchange="moTkk2PersonHighlight(this)">
												<span><?=htmlspecialchars((string)$__m['category_name'], ENT_QUOTES, 'UTF-8');?></span>
											</label>
										</div>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>

				<div class="mb-3 pt-2 border-top">
					<label class="form-label fw-semibold small text-secondary mb-2">แนบไฟล์เอกสาร (.pdf, .doc, .docx, .xls, .xlsx, .zip, .rar)</label>
					<div class="row g-2">
						<div class="col-12 col-md-6">
							<label class="form-label small text-muted mb-1">หนังสือนำ</label>
							<input type="file" name="files1" class="form-control form-control-sm">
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
							บันทึกเอกสาร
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
function myoffice(val, group_num, chk) {
	var all = document.querySelectorAll('.mo-send-chk');
	for (var i = 0; i < all.length; i++) {
		if (chk && all[i] !== chk) all[i].checked = false;
		var p = all[i].closest('.mo-tkk2-pill');
		if (p) p.classList.toggle('is-active', all[i].checked);
	}
	var ids = ['group1','group2','group3','group4'];
	for (var g = 0; g < ids.length; g++) {
		var box = document.getElementById(ids[g]);
		if (!box) continue;
		var show = val && (ids[g] === 'group' + group_num);
		box.style.display = show ? '' : 'none';
		if (!show) {
			var radios = box.querySelectorAll('input[type="radio"]');
			for (var r = 0; r < radios.length; r++) {
				radios[r].checked = false;
				var it = radios[r].closest('.mo-tkk2-person');
				if (it) it.classList.remove('is-selected');
			}
		}
	}
}
function moTkk2PersonHighlight(r) {
	var all = document.querySelectorAll('.mo-tkk2-person');
	for (var i = 0; i < all.length; i++) all[i].classList.remove('is-selected');
	var it = r.closest('.mo-tkk2-person');
	if (it && r.checked) it.classList.add('is-selected');
}
function checkregis() {
	if (!document.myform.TABAIN.value.trim()) { alert("กรุณาใส่เลขทะเบียนหนังสือ"); document.myform.TABAIN.focus(); return false; }
	if (!document.myform.DATE.value.trim()) { alert("กรุณากรอกวันเดือนปี"); document.myform.DATE.focus(); return false; }
	if (!document.myform.TOPIC.value.trim()) { alert("กรุณาใส่ชื่อเรื่อง"); document.myform.TOPIC.focus(); return false; }
	if (!document.myform.GROUP_SKA.value) { alert("กรุณาเลือกกลุ่ม"); document.myform.GROUP_SKA.focus(); return false; }
	if (!document.querySelector('input[name="CATEGORY"]:checked')) { alert("กรุณาเลือกผู้รับนำส่ง"); return false; }
	return true;
}
</script>
<?php 
	}else{
		//กรณีไม่ผ่าน
		echo  $PermissionFalse ;
	}
}
?>