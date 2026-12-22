<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
require_once('includes/director_proxy.in.php');
$__proxy = mo_proxy_resolve_actor($db);
if ($__proxy['requested'] && !$__proxy['active']) {
	mo_proxy_render_banner($__proxy, 'เสนอแฟ้มขออนุญาตใช้รถยนต์ราชการ');
	return;
}
?>
<?php
$__car_font_cfg = function_exists('mo_fonts_load_config') ? mo_fonts_load_config() : array();
$__car_memo_font = trim((string)($__car_font_cfg['default_font'] ?? ''));
$__car_memo_font = str_replace(array("'", '"', ';', '<', '>'), '', $__car_memo_font);
$__car_font_stack = ($__car_memo_font !== '' ? "'{$__car_memo_font}', " : "") . "'TH Sarabun New', 'TH SarabunPSK', 'Sarabun', sans-serif";
?>
<style>
.mo-sent-wrap { max-width: 21cm; margin: 16px auto; padding: 0 12px; }
.mo-sent-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; box-shadow: 0 4px 16px rgba(15,23,42,.06); overflow: hidden; margin-bottom: 18px; }
.mo-sent-head { background: linear-gradient(135deg, #f8fafc 0%, #eef2ff 100%); border-bottom: 1px solid #e2e8f0; padding: 14px 20px; }
.mo-doc-sheet {
	background: #ffffff;
	padding: 1.4cm 1.8cm;
	font-family: <?=$__car_font_stack;?> !important;
	color: #000000;
	text-align: left !important;
}
.mo-doc-sheet div, .mo-doc-sheet p, .mo-doc-sheet span {
	font-family: <?=$__car_font_stack;?> !important;
	word-break: normal;
	overflow-wrap: break-word;
	line-break: strict;
}
.mo-doc-title { font-size: 20pt !important; font-weight: 700 !important; font-synthesis: weight; text-align: center; line-height: 1.15; margin-bottom: 2mm; color: #000; }
.mo-doc-body { font-size: 16pt !important; font-weight: 400; line-height: 1.25 !important; color: #000; text-align: left; }
.mo-doc-label { font-size: 16pt !important; font-weight: 700 !important; font-synthesis: weight; color: #000; }
.mo-doc-indent { text-indent: 2.5cm; text-align: justify; text-justify: inter-character; margin: 2mm 0; }
.mo-doc-sign-img { max-height: 60px; max-width: 160px; width: auto; object-fit: contain; display: inline-block; }
@media (max-width: 640px) {
	.mo-doc-sheet { padding: 20px 18px; }
	.mo-doc-indent { text-indent: 1.2cm; }
}
.mo-sent-opt { display: flex; align-items: flex-start; gap: 10px; padding: 12px 14px; border: 1.5px solid #e2e8f0; border-radius: 10px; cursor: pointer; transition: all .15s ease; background: #fff; }
.mo-sent-opt:hover { border-color: #93c5fd; background: #f8fbff; }
.mo-sent-opt.is-active { border-color: #2563eb; background: #eff6ff; box-shadow: 0 0 0 3px rgba(37,99,235,.1); }
.mo-sent-pick { display: flex; align-items: center; gap: 8px; padding: 9px 12px; border: 1px solid #e2e8f0; border-radius: 8px; cursor: pointer; background: #fff; transition: all .15s ease; }
.mo-sent-pick:hover { border-color: #93c5fd; background: #f8fafc; }
.mo-sent-panel { margin-top: 12px; padding: 14px; border-radius: 10px; background: #f8fafc; border: 1px solid #e2e8f0; }
</style>
<script type="text/javascript">
function moSelectSentType(val) {
	var panels = { 'B': 'group1', '7': 'group2', '3': 'group3' };
	for (var k in panels) {
		var el = document.getElementById(panels[k]);
		if (el) el.style.display = (k === val) ? 'block' : 'none';
		var card = document.getElementById('opt_card_' + k);
		if (card) {
			if (k === val) card.classList.add('is-active');
			else card.classList.remove('is-active');
		}
		if (k !== val && el) {
			var radios = el.querySelectorAll('input[name="CATEGORY"]');
			for (var i = 0; i < radios.length; i++) radios[i].checked = false;
		}
	}
}
function checkregis() {
	var c1 = document.querySelector('form[name="myform"] input[name="COMMENT1"]:checked');
	if (!c1) {
		var c1Hidden = document.querySelector('form[name="myform"] input[name="COMMENT1"][type="hidden"]');
		if (c1Hidden && c1Hidden.value === '3') return true;
		alert('กรุณาเลือกรายการดำเนินการเสนอแฟ้ม');
		return false;
	}
	var v = c1.value;
	if (v === 'B' || v === '7') {
		var panelId = (v === 'B') ? 'group1' : 'group2';
		var panel = document.getElementById(panelId);
		var picked = panel ? panel.querySelector('input[name="CATEGORY"]:checked') : null;
		if (!picked) {
			alert(v === 'B' ? 'กรุณาเลือกผู้อำนวยการกลุ่ม' : 'กรุณาเลือกท่านรองผู้อำนวยการ');
			return false;
		}
	}
	return true;
}
</script>
<div class="mo-sent-wrap">
 <?php 
 if($_GET['op'] == "car_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไข Database Edit
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		$res['car'] = $db->select_query("SELECT * FROM ".TB_CAR." WHERE id='".intval($_GET['id'])."' ");
		$arr['car'] = $db->fetch($res['car']);
		$db->closedb ();

		$__actor_u = ($__proxy['active'] && !empty($__proxy['director'])) ? $__proxy['director'] : $arr['user'];
		$__actor_work = intval($__actor_u['work'] ?? 0);
		$__is_exec_auto = ($__proxy['active'] || $__actor_work === 2 || $__actor_work === 3);

		if ($__is_exec_auto) {
			$post_c1 = '3';
			$post_cat = 'CAR_POOL';
		} else {
			$post_c1 = trim((string)($_POST['COMMENT1'] ?? ''));
			$post_cat = ($post_c1 === '3') ? 'CAR_POOL' : trim((string)($_POST['CATEGORY'] ?? ''));
		}

		if ($post_cat === '' || $post_c1 === '') {
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}

		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_CAR,array(
			"category"=>$post_cat,
			"comment1"=>$post_c1,
			"enable_comment"=>"1"
		)," id=".intval($_GET['id'])." ");
		$db->closedb ();

		if ($__proxy['active']) {
			mo_proxy_audit($__proxy, 'proxy_car_sent', 'เสนอแฟ้มขออนุญาตใช้รถยนต์ราชการ (ID #' . intval($_GET['id'] ?? 0) . ')');
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>" . ($__proxy['active'] ? 'ได้ทำการเสนอแฟ้มขออนุญาตใช้รถยนต์ราชการในนามผู้บริหารเรียบร้อยแล้ว' : 'ได้ทำการบันทึกเสนอ เรียบร้อยแล้ว') . "</B></FONT><BR><BR>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=" . ($__proxy['active'] ? 'index.php' : ('?name=car&op=car_read&category=' . $arr['user']['id'])) . "\">";
		$ProcessOutput .= "";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	} else {
		$ProcessOutput = $PermissionFalse;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "car_edit"){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		$cur_user = $arr['user'];
		$__actor_u = ($__proxy['active'] && !empty($__proxy['director'])) ? $__proxy['director'] : $cur_user;
		$__actor_work = intval($__actor_u['work'] ?? 0);
		$__actor_odgroup = intval($__actor_u['odgroup'] ?? 0);
		$__is_exec_auto = ($__proxy['active'] || $__actor_work === 2 || $__actor_work === 3);
		$__is_group_head = (!$__is_exec_auto && ($__actor_work === 4 || $__actor_odgroup === 4));
		$__role_label = $__is_exec_auto
			? ($__actor_work === 2 ? 'ผอ.สำนักงาน' : 'รองฯ ผอ.สำนักงาน')
			: ($__is_group_head ? 'ผอ.กลุ่ม' : 'เจ้าหน้าที่');

		$_GET['id'] = intval($_GET['id']);
		$res['car'] = $db->select_query("SELECT * FROM ".TB_CAR." WHERE id='$_GET[id]' ");
		$arr['car'] = $db->fetch($res['car']);
		$applicant_id = intval($arr['car']['cat'] ?? 0);
		$res_app = $applicant_id > 0 ? $db->select_query("SELECT * FROM " . TB_user . " WHERE id='" . $applicant_id . "' ") : false;
		$applicant_user = $res_app ? $db->fetch($res_app) : false;
		$db->closedb ();

		$esc = function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };
		$fmt_thai_date = function ($val) {
			$s = trim((string)$val);
			if ($s === '' || $s === '0000-00-00') return '-';
			$ts = strtotime($s);
			if ($ts === false) return '-';
			return thainumDigit((string)thai_date_fullmonth($ts));
		};
		$__car_req = function_exists('mo_doc_actor_info')
			? mo_doc_actor_info('web_car', intval($_GET['id']), 'requester', $applicant_user)
			: array('name' => ($applicant_user['category_name'] ?? ($arr['car']['name'] ?? '-')), 'posit' => ($applicant_user['posit'] ?? ''), 'school' => ($applicant_user['school'] ?? ''), 'work' => ($applicant_user['work'] ?? ''), 'laysen' => ($applicant_id > 0 && is_file('laysen/' . $applicant_id . '.jpg') ? ($applicant_id . '.jpg') : ''));
		?>

<?php if ($__proxy['active']) { mo_proxy_render_banner($__proxy, 'เสนอแฟ้มขออนุญาตใช้รถยนต์ราชการ'); } ?>
<FORM NAME="myform" METHOD=POST ACTION="?name=car&file=sent&op=car_edit&action=edit&id=<?=$_GET['id'];?><?=$__proxy['qs_amp'];?>" enctype="multipart/form-data" onSubmit="return checkregis()">
<?php if ($__proxy['active']) { echo $__proxy['hidden_fields']; } ?>

<div class="mo-sent-card">
	<div class="mo-doc-sheet">
		<div class="mo-doc-title">แบบขออนุญาตใช้รถยนต์ราชการ</div>
		<div class="mo-doc-body" style="text-align: right; margin-bottom: 1mm;">
			<span class="mo-doc-label">แบบ ๓</span>
		</div>
		<div class="mo-doc-body" style="display: flex; width: 100%; margin-bottom: 2mm;">
			<div style="width: 50%;"></div>
			<div style="width: 50%; text-align: left;"><span class="mo-doc-label">วันที่</span>&nbsp;&nbsp;<?= $esc($fmt_thai_date($arr['car']['date'] ?? '')); ?></div>
		</div>
		<div class="mo-doc-body" style="text-align: left; margin-bottom: 2mm;">
			<span class="mo-doc-label">เรียน</span>&nbsp;&nbsp;ผู้อำนวยการ<?= $esc(WEB_TITLE); ?>
		</div>

		<div class="mo-doc-body">
			<p class="mo-doc-indent">
				<span class="mo-doc-label">ข้าพเจ้า</span>&nbsp;<?= $esc($arr['car']['name'] ?? '-'); ?>
				&nbsp;<span class="mo-doc-label">ตำแหน่ง</span>&nbsp;<?= $esc(trim((string)($arr['car']['position'] ?? '') . ' ' . (string)($arr['car']['kom'] ?? ''))); ?>
				&nbsp;สังกัด&nbsp;<?= $esc(WEB_TITLE); ?>
				<?php if (!empty($arr['car']['person'])): ?>
					&nbsp;พร้อมด้วย&nbsp;<?= $esc($arr['car']['person']); ?>
				<?php endif; ?>
				&nbsp;ขออนุญาตใช้รถเพื่อ&nbsp;<?= $esc(thainumDigit((string)($arr['car']['topic'] ?? '-'))); ?>
				&nbsp;ณ&nbsp;<?= $esc(thainumDigit((string)($arr['car']['na'] ?? '-'))); ?>
				&nbsp;มีคนนั่ง&nbsp;<?= $esc(thainumDigit((string)($arr['car']['num'] ?? '0'))); ?>&nbsp;คน
				&nbsp;ตั้งแต่วันที่&nbsp;<?= $esc($fmt_thai_date($arr['car']['date1'] ?? '')); ?>
				&nbsp;เวลา&nbsp;<?= $esc(thainumDigit((string)($arr['car']['time1'] ?? ''))); ?>&nbsp;น.
				&nbsp;ถึงวันที่&nbsp;<?= $esc($fmt_thai_date($arr['car']['date2'] ?? '')); ?>
				&nbsp;เวลา&nbsp;<?= $esc(thainumDigit((string)($arr['car']['time2'] ?? ''))); ?>&nbsp;น.
				&nbsp;จำนวน&nbsp;<?= $esc(thainumDigit((string)($arr['car']['sumday'] ?? '0'))); ?>&nbsp;วัน
				&nbsp;โดยใช้น้ำมันเชื้อเพลิงจาก&nbsp;<?= $esc(thainumDigit((string)($arr['car']['pay'] ?? '-'))); ?>
			</p>
		</div>

		<div class="mo-doc-body" style="padding-top: 3mm; padding-bottom: 2mm;">
			<div style="display: flex; width: 100%;">
				<div style="width: 45%;"></div>
				<div style="width: 55%; text-align: center;">
					<?php if (!empty($__car_req['laysen']) && is_file('laysen/' . $__car_req['laysen'])): ?>
						<div><img src="laysen/<?= $esc($__car_req['laysen']); ?>" alt="" class="mo-doc-sign-img"></div>
					<?php endif; ?>
					<div>(<?= $esc($__car_req['name'] !== '' ? $__car_req['name'] : ($arr['car']['name'] ?? '-')); ?>)</div>
					<div>
						<?= $esc($__car_req['posit'] ?? ''); ?>
						<?php if ((string)($__car_req['work'] ?? '') === '2' || (string)($__car_req['work'] ?? '') === '3'): ?>
							&nbsp;<?= $esc($__car_req['school'] ?? ''); ?>
						<?php endif; ?>
					</div>
					<div>ผู้ขออนุญาต</div>
				</div>
			</div>
			<?php if (!empty($arr['car']['full_text'])): ?>
				<div style="margin-top: 3mm; text-align: left;">
					<span class="mo-doc-label" style="color: #990000;">เอกสารแนบ</span>
					[<a href="data/car/<?= $esc($arr['car']['full_text']); ?>" target="_blank" rel="noopener"><b>ไฟล์ที่ 1</b></a>]
				</div>
			<?php endif; ?>
		</div>
	</div>
</div>

<div class="mo-sent-card">
	<div class="mo-sent-head d-flex flex-wrap align-items-center justify-content-between gap-2">
		<div class="fw-bold text-dark fs-6">📤 ดำเนินการเสนอแฟ้ม</div>
		<span class="badge rounded-pill text-bg-primary px-3 py-2">สิทธิ์ผู้เสนอ: <?= htmlspecialchars($__role_label, ENT_QUOTES, 'UTF-8'); ?></span>
	</div>
	<div class="p-3 p-md-4">
		<?php if ($__is_exec_auto): ?>
			<input type="hidden" name="COMMENT1" value="3">
			<div class="alert alert-info border-0 mb-3" style="background:#eef6ff;color:#0b5cad;">
				<div class="fw-bold mb-1">🚗 ส่งถึงเจ้าหน้าที่รับจองรถยนต์ทุกคนโดยอัตโนมัติ</div>
				<div class="small" style="color:#475569;">สำหรับ<?= htmlspecialchars($__role_label, ENT_QUOTES, 'UTF-8'); ?> ระบบจะนำส่งคำขอไปยังคิวเจ้าหน้าที่รับจองรถยนต์ทุกคนทันทีโดยไม่ต้องเลือกผู้รับ (เมื่อเจ้าหน้าที่ท่านใดดำเนินการแล้ว รายการจะหายไปจากเจ้าหน้าที่ท่านอื่นทันที)</div>
			</div>
		<?php else: ?>
			<div class="row g-2 mb-3">
				<?php if (!$__is_group_head): ?>
				<div class="col-12 col-md-4">
					<label class="mo-sent-opt h-100" id="opt_card_B">
						<input class="form-check-input mt-1" type="radio" name="COMMENT1" id="chk1" value="B" onclick="moSelectSentType('B')">
						<div>
							<div class="fw-bold text-dark">👤 เสนอ ผอ.กลุ่ม</div>
							<div class="small text-muted">ส่งให้ผู้อำนวยการกลุ่มพิจารณา</div>
						</div>
					</label>
				</div>
				<?php endif; ?>
				<div class="col-12 <?= $__is_group_head ? 'col-md-6' : 'col-md-4'; ?>">
					<label class="mo-sent-opt h-100" id="opt_card_7">
						<input class="form-check-input mt-1" type="radio" name="COMMENT1" id="chk2" value="7" onclick="moSelectSentType('7')">
						<div>
							<div class="fw-bold text-dark">🏛️ เสนอ รองฯ ผอ.</div>
							<div class="small text-muted">ส่งให้รองผู้อำนวยการพิจารณา</div>
						</div>
					</label>
				</div>
				<div class="col-12 <?= $__is_group_head ? 'col-md-6' : 'col-md-4'; ?>">
					<label class="mo-sent-opt h-100" id="opt_card_3">
						<input class="form-check-input mt-1" type="radio" name="COMMENT1" id="chk3" value="3" onclick="moSelectSentType('3')">
						<div>
							<div class="fw-bold text-dark">🚗 นำส่งเจ้าหน้าที่</div>
							<div class="small text-muted">ส่งถึงเจ้าหน้าที่รับจองรถยนต์ทุกคน</div>
						</div>
					</label>
				</div>
			</div>

			<?php if (!$__is_group_head): ?>
			<div id="group1" class="mo-sent-panel" style="display:none;">
				<div class="fw-semibold text-primary mb-2 small">เลือกผู้อำนวยการกลุ่มที่ต้องการเสนอ:</div>
				<div class="row g-2">
				<?php
				$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
				$res_g = $db->select_query("SELECT * FROM ".TB_user." WHERE odgroup='4' and status='1' ORDER BY level");
				while ($row_g = $db->fetch($res_g)) {
				?>
					<div class="col-12 col-md-6">
						<label class="mo-sent-pick">
							<input class="form-check-input mt-0" type="radio" name="CATEGORY" value="<?= intval($row_g['id']); ?>">
							<span class="small fw-semibold text-dark"><?= htmlspecialchars((string)$row_g['category_name'], ENT_QUOTES, 'UTF-8'); ?></span>
						</label>
					</div>
				<?php } $db->closedb(); ?>
				</div>
			</div>
			<?php endif; ?>

			<div id="group2" class="mo-sent-panel" style="display:none;">
				<div class="fw-semibold text-primary mb-2 small">เลือกท่านรองผู้อำนวยการที่ต้องการเสนอ:</div>
				<div class="row g-2">
				<?php
				$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
				$res_d = $db->select_query("SELECT * FROM ".TB_user." WHERE work='3' and odpr!='D2' and status='1' ORDER BY level, id");
				while ($row_d = $db->fetch($res_d)) {
				?>
					<div class="col-12 col-md-6">
						<label class="mo-sent-pick">
							<input class="form-check-input mt-0" type="radio" name="CATEGORY" value="<?= intval($row_d['id']); ?>">
							<span class="small fw-semibold text-dark"><?= htmlspecialchars((string)$row_d['category_name'], ENT_QUOTES, 'UTF-8'); ?></span>
						</label>
					</div>
				<?php } $db->closedb(); ?>
				</div>
			</div>

			<div id="group3" class="mo-sent-panel" style="display:none;background:#eef6ff;border-color:#bfdbfe;">
				<div class="fw-bold text-primary mb-1">🚗 ส่งถึงเจ้าหน้าที่รับจองรถยนต์ทุกคนโดยอัตโนมัติ</div>
				<div class="small text-muted">ไม่ต้องเลือกชื่อรายบุคคล — เมื่อเจ้าหน้าที่ท่านใดดำเนินการแล้ว รายการจะหายไปจากเจ้าหน้าที่ท่านอื่นทันที</div>
			</div>
		<?php endif; ?>

		<div class="d-flex flex-wrap justify-content-center gap-2 mt-4">
			<input type="hidden" name="LAYSEN1" value="<?= intval($cur_user['id'] ?? 0); ?>">
			<button type="submit" name="submit" class="btn btn-primary px-4 py-2 fw-semibold">
				<?= $__is_exec_auto ? '🚗 บันทึกและส่งถึงเจ้าหน้าที่รับจองรถยนต์' : '💾 บันทึกเสนอแฟ้ม'; ?>
			</button>
			<a href="?name=car&amp;op=car_read&amp;category=<?= intval($cur_user['id'] ?? 0); ?>" class="btn btn-outline-secondary px-4 py-2">← กลับ</a>
		</div>
	</div>
</div>
</FORM>
<?php 
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "car_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevel($_SESSION['user_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['car'] = $db->select_query("SELECT * FROM ".TB_CAR." WHERE id='".$value."' ");
			$arr['car'] = $db->fetch($res['car']);
			$db->del(TB_CAR," id='".$value."' "); 

			@unlink("cardata/".$arr['car']['post_date'].".txt");
			@unlink("caricon/".$arr['car']['post_date'].".jpg");
			@unlink("car/".$arr['car']['full_text']);
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=user&file=car\"><B>กลับหน้า จัดการ</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "car_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLevel($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$db->del(TB_CAR," id='".$_GET[id]."' ");
			$res['car'] = $db->select_query("SELECT * FROM ".TB_CAR." WHERE id='".$_GET['id']."' ");
			$arr['car'] = $db->fetch($res['car']);
			$db->del(TB_CAR," id='".$_GET['id']."' "); 

			@unlink("cardata/".$arr['car']['post_date'].".txt");
			@unlink("caricon/".$arr['car']['post_date'].".jpg");
			@unlink("car/".$arr['car']['full_text']);
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=user&file=car\"><B>กลับหน้า จัดการขุมความรู้</B></A>";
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