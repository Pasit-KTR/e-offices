<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
require_once('includes/director_proxy.in.php');
$__proxy = mo_proxy_resolve_actor($db);
if ($__proxy['requested'] && !$__proxy['active']) {
	mo_proxy_render_banner($__proxy, 'เสนอแฟ้มขออนุญาตใช้รถยนต์ราชการ');
	return;
}
?>
<style>
.mo-sent-wrap { max-width: 920px; margin: 16px auto; padding: 0 12px; }
.mo-sent-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; box-shadow: 0 4px 16px rgba(15,23,42,.06); overflow: hidden; margin-bottom: 18px; }
.mo-sent-head { background: linear-gradient(135deg, #f8fafc 0%, #eef2ff 100%); border-bottom: 1px solid #e2e8f0; padding: 14px 20px; }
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
		$db->closedb ();
		?>

<?php if ($__proxy['active']) { mo_proxy_render_banner($__proxy, 'เสนอแฟ้มขออนุญาตใช้รถยนต์ราชการ'); } ?>
<FORM NAME="myform" METHOD=POST ACTION="?name=car&file=sent&op=car_edit&action=edit&id=<?=$_GET['id'];?><?=$__proxy['qs_amp'];?>" enctype="multipart/form-data" onSubmit="return checkregis()">
<?php if ($__proxy['active']) { echo $__proxy['hidden_fields']; } ?>

<div class="mo-sent-card">
	<div class="mo-sent-head d-flex flex-wrap align-items-center justify-content-between gap-2">
		<div>
			<h5 class="mb-0 fw-bold text-dark">🚗 แบบขออนุญาตใช้รถยนต์ราชการ (แบบ 3)</h5>
			<div class="small text-muted">ตรวจสอบรายละเอียดคำขอก่อนดำเนินการเสนอแฟ้ม</div>
		</div>
		<span class="badge text-bg-light border text-dark px-3 py-2">วันที่ <?= thainumDigit("".thai_date_fullmonth(strtotime($arr['car']['date'])).""); ?></span>
	</div>
	<div class="p-3 p-md-4" style="line-height:1.85;font-size:15px;">
		<div class="mb-2"><strong>เรียน</strong> ผู้อำนวยการ<?= WEB_TITLE; ?></div>
		<div class="mb-3" style="text-indent:2rem;">
			ข้าพเจ้า <strong><?= htmlspecialchars((string)$arr['car']['name'], ENT_QUOTES, 'UTF-8'); ?></strong>
			ตำแหน่ง <strong><?= htmlspecialchars((string)$arr['car']['position'], ENT_QUOTES, 'UTF-8'); ?> <?= htmlspecialchars((string)$arr['car']['kom'], ENT_QUOTES, 'UTF-8'); ?></strong>
			สังกัด <?= WEB_TITLE; ?>
			<?php if (!empty($arr['car']['person'])): ?>
				พร้อมด้วย <strong><?= htmlspecialchars((string)$arr['car']['person'], ENT_QUOTES, 'UTF-8'); ?></strong>
			<?php endif; ?>
			ขออนุญาตใช้รถเพื่อ <strong><?= htmlspecialchars((string)$arr['car']['topic'], ENT_QUOTES, 'UTF-8'); ?></strong>
			ณ <strong><?= htmlspecialchars((string)$arr['car']['na'], ENT_QUOTES, 'UTF-8'); ?></strong>
			มีคนนั่ง <strong><?= htmlspecialchars((string)$arr['car']['num'], ENT_QUOTES, 'UTF-8'); ?></strong> คน
			ตั้งแต่วันที่ <strong><?= thainumDigit("".thai_date_fullmonth(strtotime($arr['car']['date1'])).""); ?></strong> เวลา <strong><?= htmlspecialchars((string)$arr['car']['time1'], ENT_QUOTES, 'UTF-8'); ?></strong> น.
			ถึงวันที่ <strong><?= thainumDigit("".thai_date_fullmonth(strtotime($arr['car']['date2'])).""); ?></strong> เวลา <strong><?= htmlspecialchars((string)$arr['car']['time2'], ENT_QUOTES, 'UTF-8'); ?></strong> น.
			จำนวน <strong><?= htmlspecialchars((string)$arr['car']['sumday'], ENT_QUOTES, 'UTF-8'); ?></strong> วัน
			โดยใช้น้ำมันเชื้อเพลิงจาก <strong><?= htmlspecialchars((string)$arr['car']['pay'], ENT_QUOTES, 'UTF-8'); ?></strong>
		</div>
		<div class="text-center my-3 py-2">
			<div>ลงชื่อ <img src="laysen/<?= intval($arr['car']['cat']); ?>.jpg" style="max-height:56px;" onerror="this.style.display='none';"> ผู้ขออนุญาต</div>
			<div class="fw-semibold">(<?= htmlspecialchars((string)$arr['car']['name'], ENT_QUOTES, 'UTF-8'); ?>)</div>
			<div class="small text-muted"><?= htmlspecialchars((string)$arr['car']['position'], ENT_QUOTES, 'UTF-8'); ?></div>
		</div>
		<?php if (!empty($arr['car']['full_text'])): ?>
			<div class="pt-2 border-top small">
				<span class="fw-semibold text-danger">📎 เอกสารแนบ:</span>
				<a href="car/<?= htmlspecialchars((string)$arr['car']['post_date'] . (string)$arr['car']['full_text'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" class="fw-semibold text-decoration-none">เปิดดูไฟล์ที่ 1</a>
			</div>
		<?php endif; ?>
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