<?php
require_once __DIR__ . '/_tkk2_helpers.php';
$ProcessOutput = $ProcessOutput ?? '';
if (($_GET['op'] ?? '') == "tkk2_add" AND ($_GET['action'] ?? '') == "add") {
	//////////////////////////////////////////// กรณีเพิ่ม Database
	if (CheckLevelUser($_SESSION['user_user'], $_GET['op'])) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$__u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
		$res['user'] = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$__u_esc}' LIMIT 1");
		$arr['user'] = $db->fetch($res['user']);
		$res['year'] = $db->select_query("SELECT * FROM " . TB_YEARS_CAT . " ORDER BY id DESC LIMIT 1");
		$arr['year'] = $db->fetch($res['year']);
		$year_name = (string)($_POST['YEAR'] ?? ($arr['year']['name'] ?? ''));

		if (empty($_POST['CATEGORY']) || empty($_POST['GROUP_SKA'])) {
			$db->closedb();
			echo "<script language='javascript'>alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน');history.back();</script>";
			exit();
		}

		$GLOBALS['MO_TKK2_PENDING_UPLOADS'] = array();
		$new1_upload = mo_tkk2_upload_file('files1', 'tkk2');
		$new2_upload = mo_tkk2_upload_file('files2', 'tkk2');
		$new3_upload = mo_tkk2_upload_file('files3', 'tkk2');
		$new4_upload = mo_tkk2_upload_file('files4', 'tkk2');
		$newid = 0;
		$inserted_id = 0;
		$ins_ok = false;
		$tkk2_row = array();
		$num_lock = mo_tkk2_acquire_num_lock($db, $year_name, TB_TKK2);
		if (empty($num_lock['acquired'])) {
			mo_tkk2_cleanup_uploaded_files($GLOBALS['MO_TKK2_PENDING_UPLOADS'], 'tkk2');
			$GLOBALS['MO_TKK2_PENDING_UPLOADS'] = array();
			$db->closedb();
			echo "<script language='javascript'>alert('ขณะนี้มีผู้ลงรับหนังสือพร้อมกันจำนวนมาก กรุณากดบันทึกอีกครั้ง');history.back();</script>";
			exit();
		}
		try {
			$newid = mo_tkk2_next_idtabain($db, $year_name, TB_TKK2);
			$reg_ts = time();
			$tkk2_row = array(
				"year"           => $year_name,
				"idtabain"       => (string)$newid,
				"category"       => (string)($_POST['CATEGORY'] ?? ''),
				"praphet"        => (string)($_POST['PRAPHET'] ?? ''),
				"date"           => (string)($_POST['DATE'] ?? ''),
				"group_ska"      => (string)($_POST['GROUP_SKA'] ?? ''),
				"school"         => (string)($_POST['SCHOOL'] ?? ''),
				"topic"          => (string)($_POST['TOPIC'] ?? ''),
				"edit"           => (string)($_POST['EDIT'] ?? ''),
				"sentback"       => (string)($_POST['SENTBACK'] ?? ''),
				"namecom"        => (string)($_POST['NAMECOM'] ?? ''),
				"posted"         => (string)($_POST['POSTED'] ?? ''),
				"status"         => (string)($_POST['STATUS'] ?? '1'),
				"post_date"      => (string)$reg_ts,
				"update_date"    => (string)$reg_ts,
				"last_date"      => (string)$reg_ts,
				"enable_comment" => "1",
				"full_text"      => $new1_upload,
				"full_texts"     => $new2_upload,
				"full_textu"     => $new3_upload,
				"full_texto"     => $new4_upload,
			);
			$GLOBALS['MO_SKIP_TELEGRAM_DISPATCH'] = true;
			$ins_ok = $db->add_db(TB_TKK2, $tkk2_row);
			if ($ins_ok) {
				$inserted_id = intval($db->last_insert_id);
			}
		} finally {
			unset($GLOBALS['MO_SKIP_TELEGRAM_DISPATCH']);
			mo_tkk2_release_num_lock($num_lock);
		}
		if (!$ins_ok) {
			mo_tkk2_cleanup_uploaded_files($GLOBALS['MO_TKK2_PENDING_UPLOADS'], 'tkk2');
			$GLOBALS['MO_TKK2_PENDING_UPLOADS'] = array();
			$db->closedb();
			echo "<script language='javascript'>alert('ไม่สามารถบันทึกข้อมูลลงฐานข้อมูลได้ กรุณาลองใหม่อีกครั้ง');history.back();</script>";
			exit();
		}
		$GLOBALS['MO_TKK2_PENDING_UPLOADS'] = array();
		if (function_exists('mo_telegram_dispatch_db_event')) {
			mo_telegram_dispatch_db_event('insert', TB_TKK2, $tkk2_row, $inserted_id, '');
		}
		$db->closedb();

		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการเพิ่ม เข้าสู่ระบบเรียบร้อยแล้ว (เลขทะเบียนรับ {$newid})</B></FONT><BR><BR>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=tkk2&file=index5&op=tkk2_add&id=" . $inserted_id . "&idtabain=" . $newid . "&category=" . intval($arr['user']['id'] ?? 0) . "\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	} else {
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse;
	}
	echo $ProcessOutput;
} else if (($_GET['op'] ?? '') == "tkk2_add") {
	//////////////////////////////////////////// กรณีเพิ่ม Form
	if (CheckLevelUser($_SESSION['user_user'], $_GET['op'])) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$__u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
		$res['user'] = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$__u_esc}' LIMIT 1");
		$arr['user'] = $db->fetch($res['user']);
		$res['year'] = $db->select_query("SELECT * FROM " . TB_YEARS_CAT . " ORDER BY id DESC LIMIT 1");
		$arr['year'] = $db->fetch($res['year']);
		$__yr_name = (string)($arr['year']['name'] ?? '');
		$__next_idtabain = mo_tkk2_next_idtabain($db, $__yr_name, TB_TKK2);
		$db->closedb();
		$__default_date = !empty($_GET['dates']) ? trim((string)$_GET['dates']) : date('Y-m-d');
		$__cur_uid = intval($arr['user']['id'] ?? 0);
		$__cur_wg = intval($arr['user']['working'] ?? 0);
		$__year_name = (string)($arr['year']['name'] ?? '');

		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$__workings = array();
		$res['working'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE status='1' ORDER BY id ");
		while ($res['working'] && ($__w = $db->fetch($res['working']))) {
			$__workings[] = $__w;
		}
		$__send_groups = array(
			'1' => array('title' => 'ธุรการกลุ่ม', 'edit' => 'จัดเก็บ', 'sql' => "SELECT id, category_name FROM ".TB_user." WHERE turakan='7' and status='1' ORDER by id"),
			'2' => array('title' => 'ผู้อำนวยการกลุ่ม', 'edit' => 'จัดเก็บ', 'sql' => "SELECT id, category_name FROM ".TB_user." WHERE odgroup='4' and status='1' ORDER by id"),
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
	<form name="myform" method="post" action="?name=tkk2&file=addnotabain&op=tkk2_add&action=add" enctype="multipart/form-data" id="myform" onsubmit="return checkregis()">
		<input type="hidden" name="IDTABAIN" value="<?=$__next_idtabain;?>">
		<input type="hidden" name="YEAR" value="<?=htmlspecialchars($__year_name, ENT_QUOTES, 'UTF-8');?>">
		<input type="hidden" name="SENTBACK" value="ส่งคืนสารบรรณ">
		<input type="hidden" name="NAMECOM" value="<?=$__cur_uid;?>">
		<input type="hidden" name="POSTED" value="<?=$__cur_uid;?>">
		<input type="hidden" name="STATUS" value="1">

		<div class="card border-0 shadow-sm" style="border-radius:14px;overflow:hidden;">
			<div class="card-header bg-light border-bottom py-3 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
				<div>
					<h5 class="mb-0 fw-bold text-dark">📥 ลงทะเบียนรับหนังสือนอกระบบ (ไม่มีเลขที่หนังสือ)</h5>
					<div class="text-muted small">ปี พ.ศ. <?=htmlspecialchars($__year_name, ENT_QUOTES, 'UTF-8');?></div>
				</div>
				<span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-3 py-2 fs-6">
					เลขทะเบียนรับ <?=$__next_idtabain;?>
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
								<label class="mo-tkk2-pill <?=$__pv==='1'?'is-active':'';?>" for="pr_<?=$__pv;?>">
									<input type="radio" class="form-check-input m-0 mo-pr-radio" name="PRAPHET" id="pr_<?=$__pv;?>" value="<?=$__pv;?>" <?=$__pv==='1'?'checked':'';?> onchange="moTkk2PrHighlight(this)">
									<img src="myoffice/<?=$__pv;?>.png" width="18" height="18" alt="">
									<span><?=$__plbl;?></span>
								</label>
							</div>
						<?php endforeach; ?>
					</div>
				</div>

				<div class="row g-3 mb-3">
					<div class="col-12 col-md-4">
						<label for="inp_date" class="form-label fw-semibold small text-secondary">ลงวันที่ <span class="text-danger">*</span></label>
						<input type="date" name="DATE" id="inp_date" class="form-control" value="<?=htmlspecialchars($__default_date, ENT_QUOTES, 'UTF-8');?>" required>
					</div>
					<div class="col-12 col-md-8">
						<label for="inp_topic" class="form-label fw-semibold small text-secondary">เรื่อง <span class="text-danger">*</span></label>
						<input type="text" name="TOPIC" id="inp_topic" class="form-control" placeholder="ระบุชื่อเรื่องของหนังสือ" required>
					</div>
				</div>

				<div class="row g-3 mb-3">
					<div class="col-12 col-md-6">
						<label for="inp_school" class="form-label fw-semibold small text-secondary">จาก (หน่วยงานต้นทาง)</label>
						<input type="text" name="SCHOOL" id="inp_school" class="form-control" placeholder="ระบุชื่อหน่วยงาน / โรงเรียน">
					</div>
					<div class="col-12 col-md-6">
						<label for="inp_group_ska" class="form-label fw-semibold small text-secondary">ถึงกลุ่ม <span class="text-danger">*</span></label>
						<select name="GROUP_SKA" id="inp_group_ska" class="form-select" required>
							<option value="">-- เลือกกลุ่ม --</option>
							<?php foreach ($__workings as $__w): ?>
								<option value="<?=intval($__w['id']);?>" <?=(($_GET['working'] ?? '') == $__w['id'] ? 'selected' : '');?>>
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
							<label class="form-label small text-muted mb-1">เอกสารแนบ 1</label>
							<input type="file" name="files2" class="form-control form-control-sm">
						</div>
						<div class="col-12 col-md-6">
							<label class="form-label small text-muted mb-1">เอกสารแนบ 2</label>
							<input type="file" name="files3" class="form-control form-control-sm">
						</div>
						<div class="col-12 col-md-6">
							<label class="form-label small text-muted mb-1">เอกสารแนบ 3</label>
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