<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<link href="style_web.css" rel="stylesheet" type="text/css">
<script language="JavaScript">

//******************************************
function checkregis() {
if(document.myform.rdo1.checked == false && document.myform.rdo2.checked == false && document.myform.rdo3.checked == false&& document.myform.rdo4.checked == false  )   
{        
alert('กรุณาเลือกประเภท ');       
return false;    
}    

if(document.myform.KOM.value=="") {
alert("กรุณาเลือกกลุ่ม") ;
document.myform.KOM.focus() ;
return false ;
}

if(document.myform.TOPIC.value=="") {
alert("กรุณากรอกเรื่อง") ;
document.myform.TOPIC.focus() ;
return false ;
}

//********************************************
}
</script>
<div class="container-fluid px-0">
  <div class="card border-0 shadow-sm mx-auto" style="max-width: 960px;">
    <div class="card-body p-3 p-md-4">

<?php 
 if($_GET['op'] == "tkk1_add" AND $_GET['action'] == "add"){
	//////////////////////////////////////////// กรณีเพิ่ม Database
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);

	if (!$_POST['CATEGORY'] OR !$_POST['PRAPHET'] OR !$_POST['TOPIC'] OR !$_POST['KOM'] OR !$_POST['DETAIL']){
		echo "<script language='javascript'>" ;
		echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
		echo "</script>" ;
		echo "<script language='javascript'>javascript:history.back()</script>";
		exit();
}
//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->add_db(TB_TKK1,array(
			"category"=>"$_POST[CATEGORY]",
			"year"=>"$_POST[YEAR]",
			"num"=>"$_POST[NUM]",
			"kom"=>"$_POST[KOM]",
			"topic"=>"$_POST[TOPIC]",
			"praphet"=>"$_POST[PRAPHET]",
			"comment1"=>"รอเสนอแฟ้ม",
			"laysen"=>"$_POST[LAYSEN]",
			"edit"=>"15",
			"posted"=>"$_POST[POSTED]",
			"post_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1"));
		$__new_tkk1_id = intval($db->last_insert_id ?? 0);
		if ($__new_tkk1_id <= 0) {
			$__rid_q = @mysql_query("SELECT id FROM ".TB_TKK1." WHERE post_date='".mysql_real_escape_string((string)TIMESTAMP)."' ORDER BY id DESC LIMIT 1");
			if ($__rid_q && ($__rid_r = @mysql_fetch_assoc($__rid_q))) {
				$__new_tkk1_id = intval($__rid_r['id']);
			}
		}
		if ($__new_tkk1_id > 0 && !empty($_POST['ref_items']) && function_exists('mo_tkk1_refs_save')) {
			mo_tkk1_refs_save($__new_tkk1_id, $_POST['ref_items']);
		}
		$db->closedb ();
//ทำการสร้างไฟล์ text ของข่าวสาร
		$Filename = TIMESTAMP.".txt";
		$txt_name = DATA_DIR."/tkk1text/".$Filename."";
		$txt_open = @fopen("$txt_name", "w");
		is_resource($txt_open) && @fwrite($txt_open, "".$_POST['DETAIL']."");
		if (is_resource($txt_open)) @fclose($txt_open);

		$ProcessOutput .= "<div class=\"text-center py-4\">";
		$ProcessOutput .= "<div class=\"alert alert-success d-inline-block\">✅ <b>ได้ทำการเพิ่ม เข้าสู่ระบบเรียบร้อยแล้ว</b></div>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=tkk1&file=bookperson&op=tkk1_read&category=".$arr['user']['id']."\">";
		$ProcessOutput .= "</div>";
	} else {
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk1_add"){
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

<style>
.mo-tkk1-pill {
	display: flex;
	align-items: center;
	gap: 8px;
	padding: 10px 12px;
	border: 1.5px solid #e2e8f0;
	border-radius: 10px;
	background: #fff;
	cursor: pointer;
	transition: all .15s ease;
	font-weight: 600;
	font-size: 0.92rem;
	user-select: none;
	margin: 0;
	min-height: 44px;
}
.mo-tkk1-pill:hover { border-color: #93c5fd; background: #f8fafc; }
.mo-tkk1-pill.is-active {
	border-color: var(--mo-primary, #0b5cad);
	background: var(--mo-primary-soft, #eff6ff);
	color: var(--mo-primary-dark, #073f78);
	box-shadow: 0 0 0 2px rgba(11, 92, 173, 0.14);
}
.mo-tkk1-head-wrap {
	position: relative;
	display: flex;
	flex-wrap: wrap;
	align-items: flex-end;
	justify-content: space-between;
	gap: 8px;
}
.mo-tkk1-head-left {
	display: flex;
	align-items: flex-end;
}
.mo-tkk1-pr-preview {
	font-family: 'TH Sarabun New', 'TH SarabunPSK', 'Sarabun', sans-serif;
	font-size: 32pt;
	font-weight: 700;
	color: #cc0000;
	line-height: 1;
	white-space: nowrap;
}
.mo-tkk1-pr-spacer {
	font-size: 16pt;
	white-space: pre;
}
@media (min-width: 576px) {
	.mo-tkk1-head-wrap {
		flex-wrap: nowrap;
		justify-content: center;
		min-height: 64px;
	}
	.mo-tkk1-head-left {
		position: absolute;
		left: 0;
		bottom: 0;
	}
}
</style>
<form NAME="myform" METHOD="POST" ACTION="?name=tkk1&file=add&op=tkk1_add&action=add" enctype="multipart/form-data" id="myform" onSubmit="return checkregis()">
<input TYPE="hidden" NAME="YEAR" VALUE="<?=$arr['year']['name'];?>" >
<div class="mb-3 px-1">
	<label class="form-label fw-semibold small text-secondary mb-2">⚡ ชั้นความเร็ว</label>
	<div class="row g-2">
		<?php
		$__tkk1_priorities = array(1 => 'ปกติ', 2 => 'ด่วน', 3 => 'ด่วนมาก', 4 => 'ด่วนที่สุด');
		foreach ($__tkk1_priorities as $__pv => $__plbl):
		?>
		<div class="col-6 col-sm-3">
			<label class="mo-tkk1-pill <?= $__pv === 1 ? 'is-active' : '' ?>" for="rdo<?= $__pv ?>">
				<input type="radio" class="form-check-input m-0 mo-tkk1-pr-radio" name="PRAPHET" id="rdo<?= $__pv ?>" value="<?= $__pv ?>"<?= $__pv === 1 ? ' checked' : '' ?> onchange="moTkk1PrHighlight()">
				<img src="myoffice/<?= $__pv ?>.png" width="18" height="18" alt="">
				<span><?= $__plbl ?></span>
			</label>
		</div>
		<?php endforeach; ?>
	</div>
</div>
<script>
function moTkk1PrHighlight() {
	var prMap = { '2': 'ด่วน', '3': 'ด่วนมาก', '4': 'ด่วนที่สุด' };
	var selectedVal = '1';
	document.querySelectorAll('.mo-tkk1-pr-radio').forEach(function(r) {
		var p = r.closest('.mo-tkk1-pill');
		if (p) p.classList.toggle('is-active', r.checked);
		if (r.checked) selectedVal = r.value;
	});
	var prBox = document.getElementById('mo-tkk1-pr-preview');
	var prTxt = document.getElementById('mo-tkk1-pr-preview-text');
	if (prBox && prTxt) {
		var label = prMap[selectedVal] || '';
		if (label) {
			prTxt.textContent = label;
			prBox.classList.remove('d-none');
		} else {
			prTxt.textContent = '';
			prBox.classList.add('d-none');
		}
	}
}
document.addEventListener('DOMContentLoaded', moTkk1PrHighlight);
</script>

<div class="mo-tkk1-head-wrap mb-3 pb-2 border-bottom">
	<div class="mo-tkk1-head-left">
		<img src="images/crut.png" alt="ครุฑ" class="img-fluid" style="max-height: 64px;">
		<span id="mo-tkk1-pr-preview" class="mo-tkk1-pr-preview d-none"><span class="mo-tkk1-pr-spacer">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><span id="mo-tkk1-pr-preview-text"></span></span>
	</div>
	<h4 class="fw-bold text-dark mb-0 mx-auto">บันทึกข้อความ</h4>
</div>

<div class="mb-3">
	<label class="form-label fw-bold">ส่วนราชการ</label>
	<div class="row g-2 align-items-center">
		<div class="col-12 col-md-6">
			<select NAME="KOM" class="form-select">
				<option value=""></option>
<?php 
		$__my_wg_id = intval($arr['user']['working'] ?? 0);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['category'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE  status='1' ORDER BY id ");
		while ($arr['category'] = $db->fetch($res['category'])){
			$__sel = ($__my_wg_id > 0 && intval($arr['category']['id']) === $__my_wg_id) ? ' selected' : '';
			echo '<option value="' . htmlspecialchars((string)$arr['category']['category_name'], ENT_QUOTES, 'UTF-8') . '"' . $__sel . '>' . htmlspecialchars((string)$arr['category']['category_name'], ENT_QUOTES, 'UTF-8') . '</option>';
		}
?>
			</select>
		</div>
		<div class="col-12 col-md-6 fw-bold"><?=WEB_TITLE;?></div>
	</div>
</div>

<div class="mb-3">
	<label class="form-label fw-bold">เรื่อง :</label>
	<input TYPE="text" NAME="TOPIC" class="form-control" VALUE="<?=$arr['tkk1']['topic'];?>" >
</div>

<div class="mb-3">
	<label class="form-label fw-bold">เรียน :</label>
	<input TYPE="text" NAME="NUM" class="form-control" VALUE="ผู้อำนวยการ<?=WEB_TITLE;?>" >
</div>

<div class="mb-3">
	<label class="form-label fw-bold">รายละเอียด</label>
	<div>
<?php 
include("includes/ckeditor5.php") ;
$oFCKeditor = new FCKeditor('DETAIL') ;
$oFCKeditor->BasePath	= 'FCKeditor/' ;
$oFCKeditor->Width	= '100%' ;
$oFCKeditor->Height	= '300' ;
$oFCKeditor->Value		= $TextContent ;
$oFCKeditor->AllowPasteTable = true ;
$oFCKeditor->Create() ;
?>
	</div>
</div>

<!-- ระบบ "อ้างถึง" เอกสารจากทะเบียนต่างๆ (ใต้กล่องข้อความ เหนือลายเซ็น — ไม่ต้องอัปโหลด PDF ซ้ำ) -->
<div class="card border mt-3 mb-3 text-start shadow-sm" id="mo-ref-widget">
	<div class="card-header bg-light py-2 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
		<span class="fw-bold small text-dark">📎 อ้างถึงเอกสารในระบบ (ดึงไฟล์แนบอัตโนมัติ ไม่ต้องอัปโหลด PDF ซ้ำ)</span>
		<span class="small text-muted">เพิ่มได้หลายรายการ</span>
	</div>
	<div class="card-body p-3">
		<div class="row g-2 align-items-center">
			<div class="col-12 col-md-5">
				<select id="mo-ref-type" class="form-select form-select-sm" aria-label="เลือกทะเบียนเอกสาร">
					<?php foreach (mo_tkk1_ref_types() as $rk => $rcfg) { ?>
						<option value="<?=mo_e($rk);?>"><?=mo_e($rcfg['label']);?></option>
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
		<div id="mo-ref-list" class="mt-2 d-flex flex-column gap-2"></div>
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

	function showErr(msg) {
		if (!msg) { errBox.classList.add('d-none'); errBox.textContent = ''; }
		else { errBox.classList.remove('d-none'); errBox.textContent = '⚠️ ' + msg; }
	}
	function esc(s) {
		var d = document.createElement('div');
		d.textContent = s == null ? '' : String(s);
		return d.innerHTML;
	}
	function doLookup() {
		var t = selType.value;
		var n = inpNo.value.trim();
		showErr('');
		if (!n) { showErr('กรุณากรอกเลขทะเบียนที่ต้องการอ้างถึง'); inpNo.focus(); return; }
		btnAdd.disabled = true;
		btnAdd.textContent = 'กำลังค้นหา...';
		fetch('tkk1_ref_lookup.php?type=' + encodeURIComponent(t) + '&no=' + encodeURIComponent(n), { credentials: 'same-origin' })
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

<div class="text-center mt-4 pt-3 border-top">
	<img src="laysen/<?=$arr['user']['id'];?>.jpg" alt="ลายเซ็น" class="img-fluid mb-2" style="max-height: 90px;">
	<div class="fw-semibold">(<?=$arr['user']['category_name'];?>)</div>
	<div class="text-secondary small">
		<?=$arr['user']['posit'];?>
<?php 
	 if($arr['user']['level']=='6'){ 	  
?>
		<?=$arr['user']['school'];?>
<?php  }?>
	</div>
<?php 
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
	$arr['user'] = $db->fetch($res['user']);
?>
	<input TYPE="hidden" NAME="CATEGORY" VALUE="<?=$arr['user']['id'];?>" readonly>
	<input TYPE="hidden" NAME="LAYSEN" VALUE="<?=$arr['user']['id'];?>.jpg" readonly>
	<input TYPE="hidden" NAME="POSTED" VALUE="<?=$arr['user']['id'];?>" readonly>
	<div class="mt-3">
		<input TYPE="submit" value="💾 บันทึกเอกสาร" name="submit" class="btn btn-primary px-4 fw-semibold" onClick="this.form.submit();this.disabled=true;this.value=' Wait... '">
	</div>
</div>
</form>
<?php 	
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
?>
    </div>
  </div>
</div>
