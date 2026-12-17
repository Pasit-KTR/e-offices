<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<link href="style_web.css" rel="stylesheet" type="text/css" />
<script language="JavaScript">
//******************************************
function checkregis() {
if(document.myform.rdo1 && document.myform.rdo1.checked == false && document.myform.rdo2.checked == false && document.myform.rdo3.checked == false && document.myform.rdo4.checked == false)
{
alert('กรุณาเลือกประเภท ');
return false;
}
if(document.myform.KOM.value=="") {
alert("กรุณาเลือกกลุ่ม") ;
document.myform.KOM.select() ;
return false ;
}

if(document.myform.TOPIC.value=="") {
alert("กรุณากรอกเรื่อง") ;
document.myform.TOPIC.select() ;
return false ;
}

//********************************************
}
</script>
 <?php 
 if($_GET['op'] == "tkk1_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไข Database Edit
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk1'] = $db->select_query("SELECT * FROM ".TB_TKK1." WHERE id='".$_GET['id']."' ");
		$arr['tkk1'] = $db->fetch($res['tkk1']);
		
		if (!$_POST['CATEGORY']){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
}
//ทำการแก้ไขข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK1,array(
			"category"=>"$_POST[CATEGORY]",
			"topic"=>"$_POST[TOPIC]",
			"num"=>"$_POST[NUM]",
			"edit"=>"15",
			"comment1"=>"รอเสนอแฟ้ม",
			"namecom"=>"",
			"posted"=>"$_POST[POSTED]",
			"post_date"=>"".TIMESTAMP."",
			"update_date"=>"",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		if (isset($_POST['mo_refs_present']) && function_exists('mo_tkk1_refs_replace')) {
			mo_tkk1_refs_replace(intval($_GET['id']), isset($_POST['ref_items']) && is_array($_POST['ref_items']) ? $_POST['ref_items'] : array());
		}
		$db->closedb ();
} else {
//ทำการแก้ไขข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK1,array(
			"category"=>"$_POST[CATEGORY]",
			"topic"=>"$_POST[TOPIC]",
			"num"=>"$_POST[NUM]",
			"edit"=>"15",
			"comment1"=>"รอเสนอแฟ้ม",
			"namecom"=>"",
			"post_date"=>"".TIMESTAMP."",
			"posted"=>"$_POST[POSTED]",
			"update_date"=>"",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		if (isset($_POST['mo_refs_present']) && function_exists('mo_tkk1_refs_replace')) {
			mo_tkk1_refs_replace(intval($_GET['id']), isset($_POST['ref_items']) && is_array($_POST['ref_items']) ? $_POST['ref_items'] : array());
		}
		$db->closedb ();

}
//ทำการสร้างไฟล์ text ของข่าวสาร
		$Filename = TIMESTAMP.".txt";
		$txt_name = DATA_DIR."/tkk1text/".$Filename."";
		$txt_open = @fopen("$txt_name", "w");
		is_resource($txt_open) && @fwrite($txt_open, "".$_POST['DETAIL']."");
		if (is_resource($txt_open)) @fclose($txt_open);
		
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการแก้ไข เรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"2 ;url=?name=tkk1&file=bookperson&op=tkk1_read&category=".$arr['user']['id']."\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";

	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk1_edit"){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk1'] = $db->select_query("SELECT * FROM ".TB_TKK1." WHERE id='".$_GET['id']."' ");
		$arr['tkk1'] = $db->fetch($res['tkk1']);
		$db->closedb ();

		//อ่านค่าจากไฟล์ Text เพื่อแก้ไข
		$Filetkk1Topic = DATA_DIR."/tkk1text/".$arr['tkk1']['post_date'].".txt";
		$file_open = @fopen($Filetkk1Topic, "r");
		$TextContent = (is_resource($file_open) && ($__sz = (int)@filesize($Filetkk1Topic)) > 0 ? @fread($file_open, $__sz) : "");
		if (is_resource($file_open)) @fclose($file_open);
		$TextContent = stripslashes($TextContent);
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		$__cur_num = (string)($arr['tkk1']['num'] ?? '');
		$__num_opts = array(
			'ผู้อำนวยการ'.WEB_TITLE,
			'รองผู้อำนวยการ'.WEB_TITLE,
			'รอง ผอ.สพป.ชัยภูมิ เขต 2/ผอ.กลุ่ม/ผอ.หน่วย',
		);
		?>

<div class="container-md py-3 px-2 px-md-3" style="max-width:860px;">
<form name="myform" method="post" action="?name=tkk1&file=addedit&op=tkk1_edit&action=edit&id=<?=htmlspecialchars((string)($_GET['id'] ?? ''), ENT_QUOTES, 'UTF-8');?>" enctype="multipart/form-data" onsubmit="return checkregis()">
	<div class="card border-0 shadow-sm" style="border-radius:14px;overflow:hidden;">
		<?php
		$__tkk1_pr_map = array(2 => 'ด่วน', 3 => 'ด่วนมาก', 4 => 'ด่วนที่สุด');
		$__tkk1_pr_text = $__tkk1_pr_map[intval($arr['tkk1']['praphet'] ?? 0)] ?? '';
		?>
		<div class="card-header bg-light border-bottom py-3 px-3 px-md-4 d-flex align-items-center justify-content-between gap-3">
			<div class="d-flex align-items-center flex-wrap gap-3">
				<div class="d-flex align-items-end">
					<img src="images/crut.png" alt="ครุฑ" style="height:52px;width:auto;">
					<?php if ($__tkk1_pr_text !== ''): ?>
					<span style="font-size:16pt;white-space:pre;">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><span style="font-family:'TH Sarabun New','TH SarabunPSK','Sarabun',sans-serif;font-size:32pt;font-weight:700;color:#cc0000;line-height:1;white-space:nowrap;"><?= $__tkk1_pr_text ?></span>
					<?php endif; ?>
				</div>
				<div>
					<h4 class="mb-0 fw-bold text-dark">บันทึกข้อความ</h4>
					<div class="text-muted small">แก้ไขบันทึกข้อความ — <?php echo ThaiTimeConvert($arr['tkk1']['post_date'],'1','');?></div>
				</div>
			</div>
		</div>
		<div class="card-body p-3 p-md-4">
			<div class="row g-3 mb-3">
				<div class="col-12 col-md-7">
					<label for="inp_kom" class="form-label fw-semibold small text-secondary">ส่วนราชการ <span class="text-danger">*</span></label>
					<input type="text" name="KOM" id="inp_kom" class="form-control" value="<?=htmlspecialchars((string)($arr['tkk1']['kom'] ?? ''), ENT_QUOTES, 'UTF-8');?>" required>
				</div>
				<div class="col-12 col-md-5 d-flex align-items-end">
					<div class="form-control bg-light text-secondary small"><?=WEB_TITLE;?></div>
				</div>
			</div>

			<div class="mb-3">
				<label for="inp_topic" class="form-label fw-semibold small text-secondary">เรื่อง <span class="text-danger">*</span></label>
				<input type="text" name="TOPIC" id="inp_topic" class="form-control" value="<?=htmlspecialchars((string)($arr['tkk1']['topic'] ?? ''), ENT_QUOTES, 'UTF-8');?>" required>
			</div>

			<div class="mb-3">
				<label for="inp_num" class="form-label fw-semibold small text-secondary">เรียน</label>
				<select name="NUM" id="inp_num" class="form-select">
					<?php foreach ($__num_opts as $__opt): ?>
						<option value="<?=htmlspecialchars($__opt, ENT_QUOTES, 'UTF-8');?>" <?=($__cur_num === $__opt ? 'selected' : '');?>><?=htmlspecialchars($__opt, ENT_QUOTES, 'UTF-8');?></option>
					<?php endforeach; ?>
					<?php if ($__cur_num !== '' && !in_array($__cur_num, $__num_opts, true)): ?>
						<option value="<?=htmlspecialchars($__cur_num, ENT_QUOTES, 'UTF-8');?>" selected><?=htmlspecialchars($__cur_num, ENT_QUOTES, 'UTF-8');?></option>
					<?php endif; ?>
				</select>
			</div>

			<div class="mb-3">
				<label class="form-label fw-semibold small text-secondary">รายละเอียด</label>
				<div>
<?php 
include("includes/ckeditor5.php") ;
$oFCKeditor = new FCKeditor('DETAIL') ;
$oFCKeditor->BasePath	= 'FCKeditor/' ;
$oFCKeditor->Width	= '100%' ;
$oFCKeditor->Height	= '300' ;
$oFCKeditor->Value = $TextContent ;
$oFCKeditor->AllowPasteTable = true ;
$oFCKeditor->Create() ;
?>
				</div>
			</div>
<?php
$__existing_refs = function_exists('mo_tkk1_refs_get') ? mo_tkk1_refs_get($arr['tkk1']['id']) : array();
$__ref_types_map = function_exists('mo_tkk1_ref_types') ? mo_tkk1_ref_types() : array();
?>
<input type="hidden" name="mo_refs_present" value="1">
<div class="card border mt-3 mb-3 text-start shadow-sm" id="mo-ref-widget">
	<div class="card-header bg-light py-2 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
		<span class="fw-bold small text-dark">📎 อ้างถึงเอกสารในระบบ (ดึงไฟล์แนบอัตโนมัติ ไม่ต้องอัปโหลด PDF ซ้ำ)</span>
		<span class="small text-muted">เพิ่ม/ลบได้หลายรายการ</span>
	</div>
	<div class="card-body p-3">
		<div class="row g-2 align-items-center">
			<div class="col-12 col-md-5">
				<select id="mo-ref-type" class="form-select form-select-sm" aria-label="เลือกทะเบียนเอกสาร">
					<?php foreach ($__ref_types_map as $rk => $rcfg) { ?>
						<option value="<?=htmlspecialchars((string)$rk, ENT_QUOTES, 'UTF-8');?>"><?=htmlspecialchars((string)$rcfg['label'], ENT_QUOTES, 'UTF-8');?></option>
					<?php } ?>
				</select>
			</div>
			<div class="col-7 col-md-4">
				<input type="text" id="mo-ref-no" class="form-control form-control-sm" placeholder="กรอกเลขทะเบียน เช่น 515" autocomplete="off">
			</div>
			<div class="col-5 col-md-3">
				<button type="button" id="mo-ref-add-btn" class="btn btn-primary btn-sm fw-semibold w-100">+ เพิ่มอ้างถึง</button>
			</div>
		</div>
		<div id="mo-ref-err" class="small text-danger fw-semibold mt-2 d-none"></div>
		<div id="mo-ref-list" class="mt-2 d-flex flex-column gap-2">
			<?php foreach ($__existing_refs as $__er) {
				$__ekey = htmlspecialchars((string)$__er['ref_type'] . ':' . intval($__er['ref_doc_id']), ENT_QUOTES, 'UTF-8');
				$__elbl = isset($__ref_types_map[$__er['ref_type']]['label']) ? $__ref_types_map[$__er['ref_type']]['label'] : $__er['ref_type'];
				$__eno  = htmlspecialchars((string)($__er['ref_no'] ?? ''), ENT_QUOTES, 'UTF-8');
				$__etitle_raw = function_exists('mo_tkk1_ref_display_title')
					? mo_tkk1_ref_display_title($__er['ref_type'] ?? '', $__er['ref_doc_id'] ?? 0, $__er['ref_no'] ?? '')
					: ($__elbl . ' เลขที่ ' . (string)($__er['ref_no'] ?? ''));
				$__etitle = htmlspecialchars($__etitle_raw, ENT_QUOTES, 'UTF-8');
				$__etop = htmlspecialchars((string)($__er['ref_topic'] ?? ''), ENT_QUOTES, 'UTF-8');
				$__epop = function_exists('mo_tkk1_ref_popup_url') ? mo_tkk1_ref_popup_url($__er['ref_type'], $__er['ref_doc_id']) : '';
			?>
				<div class="p-2 px-3 rounded border bg-light d-flex align-items-start justify-content-between gap-2" data-ref-key="<?=$__ekey;?>">
					<div class="flex-grow-1 min-w-0" style="overflow-wrap:anywhere;word-break:break-word;">
						<div class="small fw-bold text-dark">
							<?php if ($__epop !== '') { ?>
								<a href="<?=htmlspecialchars($__epop, ENT_QUOTES, 'UTF-8');?>" onclick="window.open(this.href,'moRefPopup','width=1024,height=740,scrollbars=yes,resizable=yes');return false;" class="text-primary text-decoration-underline"><?=$__etitle;?></a>
							<?php } else { ?>
								<?=$__etitle;?>
							<?php } ?>
						</div>
						<?php if ($__etop !== '') { ?>
							<div class="small text-secondary text-break">เรื่อง <?=$__etop;?></div>
						<?php } ?>
						<?php if (!empty($__er['files'])) {
							$__flinks = array();
							foreach ($__er['files'] as $__ef) {
								$__flinks[] = '<a href="' . htmlspecialchars((string)($__ef['url'] ?? ''), ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener" class="fw-semibold text-primary text-decoration-underline">' . htmlspecialchars((string)($__ef['label'] ?? 'ไฟล์'), ENT_QUOTES, 'UTF-8') . '</a>';
							}
							echo '<div class="small mt-1">รายการเอกสาร : | ' . implode(' | ', $__flinks) . ' |</div>';
						} else {
							echo '<div class="small text-muted mt-1">รายการเอกสาร : ไม่มีไฟล์แนบ</div>';
						} ?>
						<input type="hidden" name="ref_items[]" value="<?=$__ekey;?>">
					</div>
					<button type="button" class="btn btn-outline-danger btn-sm py-0 px-2 flex-shrink-0 mo-ref-remove-btn" title="ลบรายการนี้">✕</button>
				</div>
			<?php } ?>
		</div>
	</div>
</div>
<script>
(function(){
	var selType = document.getElementById('mo-ref-type');
	var inpNo   = document.getElementById('mo-ref-no');
	var btnAdd  = document.getElementById('mo-ref-add-btn');
	var errBox  = document.getElementById('mo-ref-err');
	var listBox = document.getElementById('mo-ref-list');
	if (!selType || !inpNo || !btnAdd || !listBox) return;

	var addedKeys = {};
	listBox.querySelectorAll('[data-ref-key]').forEach(function(el){
		var k = el.getAttribute('data-ref-key');
		if (k) addedKeys[k] = true;
		var rm = el.querySelector('.mo-ref-remove-btn');
		if (rm) {
			rm.addEventListener('click', function(){
				delete addedKeys[k];
				el.remove();
			});
		}
	});

	function showErr(msg) {
		if (!msg) { errBox.classList.add('d-none'); errBox.textContent = ''; return; }
		errBox.textContent = msg;
		errBox.classList.remove('d-none');
	}
	function esc(s) {
		return String(s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
	}
	function doLookup() {
		var t = selType.value;
		var no = inpNo.value.trim();
		if (!no) { showErr('กรุณากรอกเลขทะเบียนก่อนกดเพิ่ม'); inpNo.focus(); return; }
		showErr('');
		btnAdd.disabled = true;
		btnAdd.textContent = 'กำลังค้นหา...';
		fetch('tkk1_ref_lookup.php?type=' + encodeURIComponent(t) + '&no=' + encodeURIComponent(no), { credentials: 'same-origin' })
			.then(function(r){ return r.json(); })
			.then(function(res){
				btnAdd.disabled = false;
				btnAdd.textContent = '+ เพิ่มอ้างถึง';
				if (!res || !res.ok) {
					showErr((res && res.error) ? res.error : 'ไม่พบเอกสารที่ค้นหา');
					return;
				}
				var key = res.ref_type + ':' + res.doc_id;
				if (addedKeys[key]) {
					showErr('เอกสารถูกเพิ่มในรายการอ้างถึงแล้ว');
					return;
				}
				addedKeys[key] = true;
				var filesHtml = '';
				if (res.files && res.files.length) {
					var parts = [];
					for (var i = 0; i < res.files.length; i++) {
						parts.push('<a href="' + esc(res.files[i].url) + '" target="_blank" rel="noopener" class="fw-semibold text-primary text-decoration-underline">' + esc(res.files[i].label) + '</a>');
					}
					filesHtml = '<div class="small mt-1">รายการเอกสาร : | ' + parts.join(' | ') + ' |</div>';
				} else {
					filesHtml = '<div class="small text-muted mt-1">รายการเอกสาร : ไม่มีไฟล์แนบ</div>';
				}
				var titleTxt = res.display_title ? res.display_title : (res.type_label + ' เลขที่ ' + res.ref_no);
				var item = document.createElement('div');
				item.className = 'p-2 px-3 rounded border bg-light d-flex align-items-start justify-content-between gap-2';
				item.innerHTML =
					'<div class="flex-grow-1 min-w-0" style="overflow-wrap:anywhere;word-break:break-word;">'
					+ '<div class="small fw-bold text-dark">' + esc(titleTxt) + '</div>'
					+ (res.topic ? '<div class="small text-secondary text-break">เรื่อง ' + esc(res.topic) + '</div>' : '')
					+ filesHtml
					+ '<input type="hidden" name="ref_items[]" value="' + esc(key) + '">'
					+ '</div>'
					+ '<button type="button" class="btn btn-outline-danger btn-sm py-0 px-2 flex-shrink-0" title="ลบรายการนี้">✕</button>';
				item.querySelector('button').addEventListener('click', function(){
					delete addedKeys[key];
					item.remove();
				});
				listBox.appendChild(item);
				inpNo.value = '';
				inpNo.focus();
			})
			.catch(function(){
				btnAdd.disabled = false;
				btnAdd.textContent = '+ เพิ่มอ้างถึง';
				showErr('ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์เพื่อค้นหาเอกสารได้');
			});
	}
	btnAdd.addEventListener('click', doLookup);
	inpNo.addEventListener('keydown', function(e){
		if (e.key === 'Enter') { e.preventDefault(); doLookup(); }
	});
})();
</script>
 <?php 
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
?>
		<input type="hidden" name="CATEGORY" value="<?=htmlspecialchars((string)($arr['user']['id'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
		<input type="hidden" name="POSTED" value="<?=htmlspecialchars((string)($arr['user']['id'] ?? ''), ENT_QUOTES, 'UTF-8');?>">

		<div class="text-center p-3 rounded-3 bg-light border mt-3">
			<img src="laysen/<?=htmlspecialchars((string)($arr['user']['id'] ?? ''), ENT_QUOTES, 'UTF-8');?>.jpg" alt="ลายเซ็น" class="img-fluid mb-2" style="max-height:70px;">
			<div class="fw-semibold">(<?=htmlspecialchars((string)($arr['user']['category_name'] ?? ''), ENT_QUOTES, 'UTF-8');?>)</div>
			<div class="small text-muted">
				<?=htmlspecialchars((string)($arr['user']['posit'] ?? ''), ENT_QUOTES, 'UTF-8');?>
				<?php if (($arr['user']['level'] ?? '') == '6') { echo ' ' . htmlspecialchars((string)($arr['user']['school'] ?? ''), ENT_QUOTES, 'UTF-8'); } ?>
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
					บันทึกแก้ไข
				</button>
			</div>
		</div>
		</div>
	</div>
</form>
</div>
<?php 
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
?>