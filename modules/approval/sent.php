<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
require_once('includes/director_proxy.in.php');
$__proxy = mo_proxy_resolve_actor($db);
if ($__proxy['requested'] && !$__proxy['active']) {
	mo_proxy_render_banner($__proxy, 'เสนอแฟ้มขออนุมัติไปราชการ');
	return;
}
?>
<style>
.mo-sent-card {
	border: 1px solid #e2e8f0;
	border-radius: 14px;
	box-shadow: 0 4px 18px rgba(15, 23, 42, 0.05);
	overflow: hidden;
	background: #fff;
}
.mo-sent-header {
	background: linear-gradient(135deg, #f8fafc 0%, #eff6ff 100%);
	border-bottom: 1px solid #e2e8f0;
	padding: 16px 20px;
}
.mo-sent-pill {
	display: flex;
	align-items: center;
	gap: 8px;
	padding: 11px 14px;
	border: 1.5px solid #e2e8f0;
	border-radius: 10px;
	background: #fff;
	cursor: pointer;
	transition: all .15s ease;
	font-weight: 500;
	font-size: 0.94rem;
	user-select: none;
	margin: 0;
	min-height: 46px;
}
.mo-sent-pill:hover {
	border-color: #93c5fd;
	background: #f8fafc;
}
.mo-sent-pill.is-active {
	border-color: var(--mo-primary, #0b5cad);
	background: var(--mo-primary-soft, #eff6ff);
	color: var(--mo-primary-dark, #073f78);
	box-shadow: 0 0 0 2px rgba(11, 92, 173, 0.12);
	font-weight: 600;
}
.mo-sent-box {
	background: #f8fafc;
	border: 1px solid #e2e8f0;
	border-radius: 12px;
	padding: 14px 16px;
	margin-top: 14px;
}
.mo-sent-person {
	display: flex;
	align-items: center;
	gap: 8px;
	padding: 10px 12px;
	background: #fff;
	border: 1.5px solid #e2e8f0;
	border-radius: 10px;
	cursor: pointer;
	transition: all .12s ease;
	margin: 0;
	font-size: 0.94rem;
	min-height: 44px;
}
.mo-sent-person:hover {
	border-color: #93c5fd;
	background: #f0f9ff;
}
.mo-sent-person.is-selected {
	border-color: var(--mo-primary, #0b5cad);
	background: var(--mo-primary-soft, #eff6ff);
	color: var(--mo-primary-dark, #073f78);
	font-weight: 600;
}
</style>
<script type="text/javascript">
function moAppSentSelectGroup(checkboxEl, groupNum) {
	var allChecks = document.querySelectorAll('.mo-app-sent-chk');
	for (var i = 0; i < allChecks.length; i++) {
		if (allChecks[i] !== checkboxEl) {
			allChecks[i].checked = false;
		}
		var pill = allChecks[i].closest('.mo-sent-pill');
		if (pill) {
			pill.classList.toggle('is-active', allChecks[i].checked);
		}
	}

	var allGroups = ['group1', 'group2', 'group3'];
	for (var g = 0; g < allGroups.length; g++) {
		var box = document.getElementById(allGroups[g]);
		if (!box) continue;
		var isTarget = checkboxEl.checked && (allGroups[g] === 'group' + groupNum);
		box.style.display = isTarget ? '' : 'none';
		var radios = box.querySelectorAll('input[type="radio"]');
		if (!isTarget) {
			for (var r = 0; r < radios.length; r++) {
				radios[r].checked = false;
				var item = radios[r].closest('.mo-sent-person');
				if (item) item.classList.remove('is-selected');
			}
		} else if (radios.length === 1) {
			radios[0].checked = true;
			var singleItem = radios[0].closest('.mo-sent-person');
			if (singleItem) singleItem.classList.add('is-selected');
		}
	}
}

function moAppSentHighlight(radioEl) {
	var allItems = document.querySelectorAll('.mo-sent-person');
	for (var i = 0; i < allItems.length; i++) {
		allItems[i].classList.remove('is-selected');
	}
	var item = radioEl.closest('.mo-sent-person');
	if (item && radioEl.checked) {
		item.classList.add('is-selected');
	}
}

function checkregis() {
	if (!document.myform.querySelector('.mo-app-sent-chk:checked')) {
		alert('กรุณาเลือกตำแหน่งที่ต้องการเสนอ 1 รายการ');
		return false;
	}
	if (!document.myform.querySelector('input[name="CATEGORY"]:checked')) {
		alert('กรุณาเลือกรายชื่อผู้รับเสนอแฟ้ม');
		return false;
	}
	return true;
}
</script>
	<TABLE cellSpacing=0 cellPadding=0 width=100% height=500 border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
		  <!-- user -->
				<TABLE width="90%" align=center  cellSpacing=0 cellPadding=0 border=0>
				<TR>
					<TD height="1" class="dotline"></TD>
				</TR>
				<TR>
					<TD>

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
	
		if (!$_POST['CATEGORY'] ){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}

		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_APPROVAL,array(
			"category"=>"$_POST[CATEGORY]",
			"comment"=>"$_POST[COMMENT]",
			"namecom"=>"$_POST[NAMECOM]",
			"edit"=>"",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();
		if ($__proxy['active']) {
			mo_proxy_audit($__proxy, 'proxy_approval_sent', 'เสนอแฟ้มขออนุมัติไปราชการ (ID #' . intval($_GET['id'] ?? 0) . ') ถึง ' . (string)($_POST['COMMENT'] ?? ''));
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>" . ($__proxy['active'] ? 'ได้ทำการเสนอแฟ้มขออนุมัติไปราชการในนามผู้บริหารเรียบร้อยแล้ว' : 'ได้ทำการผ่านหนังสือ เรียบร้อยแล้ว') . "</B></FONT><BR><BR>";
	$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=" . ($__proxy['active'] ? 'index.php' : ('?name=approval&file=myline&op=approval_read&category=' . $arr['user']['id'])) . "\">";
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
	if(CheckLevelUser($_SESSION['user_user'], $_GET['op'])){
		$app_id = intval($_GET['id'] ?? 0);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".mysql_real_escape_string((string)$_SESSION['user_user'])."' LIMIT 1");
		$arr['user'] = $db->fetch($res['user']);
		$res['approval'] = $db->select_query("SELECT * FROM ".TB_APPROVAL." WHERE id='{$app_id}' LIMIT 1");
		$arr['approval'] = $db->fetch($res['approval']);
		$mo_dir_target = mo_active_director_target($db);

		$group1_list = array();
		$q_g1 = $db->select_query("SELECT id, category_name FROM ".TB_user." WHERE odgroup='4' AND status='1' ORDER BY id ASC");
		while ($q_g1 && ($r = $db->fetch($q_g1))) $group1_list[] = $r;

		$group2_list = array();
		$q_g2 = $db->select_query("SELECT id, category_name FROM ".TB_user." WHERE work='3' AND odpr!='D2' AND status='1' ORDER BY id ASC");
		while ($q_g2 && ($r = $db->fetch($q_g2))) $group2_list[] = $r;

		$db->closedb();
		?>
<div class="container py-3 px-2 px-md-3" style="max-width:760px;">
	<?php if ($__proxy['active']) { mo_proxy_render_banner($__proxy, 'เลือกผู้พิจารณาอนุมัติไปราชการ'); } ?>
	<form name="myform" method="post" action="?name=approval&file=sent&op=approval_edit&action=edit&id=<?= $app_id ?><?= $__proxy['qs_amp'] ?>" enctype="multipart/form-data" onsubmit="return checkregis()">
		<?php if ($__proxy['active']) { echo $__proxy['hidden_fields']; } ?>
		<div class="mo-sent-card">
			<div class="mo-sent-header d-flex flex-wrap align-items-center justify-content-between gap-2">
				<div>
					<h5 class="mb-0 fw-bold text-dark">✈️ เสนอแฟ้มขออนุญาตไปราชการ</h5>
					<div class="text-muted small">เลือกตำแหน่งผู้รับที่ต้องการเสนอ 1 รายการ แล้วเลือกรายชื่อ</div>
				</div>
				<a href="javascript:NewWindow('popup2.php?name=approval&file=readapproval&id=<?= $app_id ?>','acepopup','1024','720','center','front');" class="btn btn-outline-secondary btn-sm">
					ดูตัวอย่างคำขอ
				</a>
			</div>

			<div class="p-3 p-md-4">
				<?php if (!empty($arr['approval']['topic'])): ?>
					<div class="p-3 rounded-3 bg-light border mb-3">
						<div class="small text-muted mb-1">เรื่องที่จะเสนอแฟ้ม</div>
						<div class="fw-semibold text-dark"><?= htmlspecialchars((string)$arr['approval']['topic'], ENT_QUOTES, 'UTF-8') ?></div>
					</div>
				<?php endif; ?>

				<div class="fw-semibold text-secondary small mb-2">1. เลือกตำแหน่งที่ต้องการเสนอ (เลือก 1 รายการ)</div>
				<div class="row g-2">
					<div class="col-12 col-md-4">
						<label class="mo-sent-pill" for="chk1">
							<input type="checkbox" class="form-check-input m-0 mo-app-sent-chk" name="COMMENT" id="chk1" value="ผู้อำนวยการกลุ่ม" onclick="moAppSentSelectGroup(this, '1')">
							<span>เสนอ ผอ.กลุ่ม</span>
						</label>
					</div>
					<div class="col-12 col-md-4">
						<label class="mo-sent-pill" for="chk2">
							<input type="checkbox" class="form-check-input m-0 mo-app-sent-chk" name="COMMENT" id="chk2" value="รองผู้อำนวยการ" onclick="moAppSentSelectGroup(this, '2')">
							<span>เสนอ รอง ผอ.</span>
						</label>
					</div>
					<div class="col-12 col-md-4">
						<label class="mo-sent-pill" for="chk3">
							<input type="checkbox" class="form-check-input m-0 mo-app-sent-chk" name="COMMENT" id="chk3" value="<?= htmlspecialchars($mo_dir_target['label_type'], ENT_QUOTES, 'UTF-8') ?>" onclick="moAppSentSelectGroup(this, '3')">
							<span>เสนอผู้อำนวยการ/รักษาการ</span>
						</label>
					</div>
				</div>

				<div id="group1" class="mo-sent-box" style="display:none;">
					<div class="small fw-semibold text-primary mb-2">2. เลือกรายชื่อ (ผู้อำนวยการกลุ่ม)</div>
					<?php if (empty($group1_list)): ?>
						<div class="text-muted small py-2">ไม่พบรายชื่อในตำแหน่งนี้</div>
					<?php else: ?>
						<div class="row g-2">
							<?php foreach ($group1_list as $m): ?>
								<div class="col-12 col-md-6">
									<label class="mo-sent-person">
										<input type="radio" class="form-check-input m-0" name="CATEGORY" value="<?= intval($m['id']) ?>" onchange="moAppSentHighlight(this)">
										<span><?= htmlspecialchars((string)$m['category_name'], ENT_QUOTES, 'UTF-8') ?></span>
									</label>
								</div>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>

				<div id="group2" class="mo-sent-box" style="display:none;">
					<div class="small fw-semibold text-primary mb-2">2. เลือกรายชื่อ (รองผู้อำนวยการ)</div>
					<?php if (empty($group2_list)): ?>
						<div class="text-muted small py-2">ไม่พบรายชื่อในตำแหน่งนี้</div>
					<?php else: ?>
						<div class="row g-2">
							<?php foreach ($group2_list as $m): ?>
								<div class="col-12 col-md-6">
									<label class="mo-sent-person">
										<input type="radio" class="form-check-input m-0" name="CATEGORY" value="<?= intval($m['id']) ?>" onchange="moAppSentHighlight(this)">
										<span><?= htmlspecialchars((string)$m['category_name'], ENT_QUOTES, 'UTF-8') ?></span>
									</label>
								</div>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>

				<div id="group3" class="mo-sent-box" style="display:none;">
					<?php if ($mo_dir_target['id'] > 0): ?>
						<input type="radio" class="d-none" name="CATEGORY" value="<?= intval($mo_dir_target['id']) ?>">
						<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 small">
							<div>
								<span class="text-muted">จะเสนอไปยังผู้ปฏิบัติหน้าที่ปัจจุบันอัตโนมัติ:</span>
								<strong class="text-primary ms-1"><?= htmlspecialchars($mo_dir_target['name'], ENT_QUOTES, 'UTF-8') ?></strong>
							</div>
							<span class="badge rounded-pill <?= $mo_dir_target['is_acting'] ? 'text-bg-warning' : 'text-bg-primary' ?>">
								<?= htmlspecialchars($mo_dir_target['role_text'], ENT_QUOTES, 'UTF-8') ?>
							</span>
						</div>
					<?php else: ?>
						<div class="text-danger small py-1">ไม่พบข้อมูลผู้ปฏิบัติหน้าที่ ผอ./รักษาการ กรุณาตั้งค่าที่เมนูจัดการการปฏิบัติราชการ</div>
					<?php endif; ?>
				</div>

				<input type="hidden" name="NAMECOM" value="<?= htmlspecialchars((string)($arr['user']['category_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
				<input type="hidden" name="NAME" value="<?= htmlspecialchars((string)($arr['user']['category_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">

				<div class="row g-2 mt-4 pt-3 border-top">
					<div class="col-6 col-md-auto ms-md-auto">
						<button type="button" class="btn btn-outline-secondary w-100 px-4 py-2 fw-semibold" style="min-height:44px;" onclick="history.back();">
							&larr; ย้อนกลับ
						</button>
					</div>
					<div class="col-6 col-md-auto">
						<button type="submit" name="submit" class="btn btn-primary w-100 px-5 py-2 fw-semibold" style="min-height:44px;">
							บันทึกเสนอแฟ้ม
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
else if($_GET['op'] == "approval_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevel($_SESSION['user_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['approval'] = $db->select_query("SELECT * FROM ".TB_approval." WHERE id='".$value."' ");
			$arr['approval'] = $db->fetch($res['approval']);
			$db->del(TB_approval," id='".$value."' "); 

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
//		$db->del(TB_approval," id='".$_GET[id]."' ");
			$res['approval'] = $db->select_query("SELECT * FROM ".TB_approval." WHERE id='".$_GET['id']."' ");
			$arr['approval'] = $db->fetch($res['approval']);
			$db->del(TB_approval," id='".$_GET['id']."' "); 

			@unlink("approvaldata/".$arr['approval']['post_date'].".txt");
			@unlink("approvalicon/".$arr['approval']['post_date'].".jpg");
			@unlink("approval/".$arr['approval']['full_text']);
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=approval\"><B>กลับหน้า จัดการขุมความรู้</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
?>
						<BR><BR>
					</TD>
				</TR>
			</TABLE>
			<!-- Admin -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>