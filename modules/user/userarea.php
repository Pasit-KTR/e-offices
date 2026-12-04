
<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<script type="text/javascript">
function autoTab2(obj,typeCheck){
        if(typeCheck==1){
            var pattern=new String("__-____-____"); // กำหนดรูปแบบในนี้
            var pattern_ex=new String("-"); // กำหนดสัญลักษณ์หรือเครื่องหมายที่ใช้แบ่งในนี้                 
        }
        var returnText=new String("");
        var obj_l=obj.value.length;
        var obj_l2=obj_l-1;
        for(i=0;i<pattern.length;i++){           
            if(obj_l2==i && pattern.charAt(i+1)==pattern_ex){
                returnText+=obj.value+pattern_ex;
                obj.value=returnText;
            }
        }
        if(obj_l>=pattern.length){
            obj.value=obj.value.substr(0,pattern.length);           
        }
}
</script>
<script language="JavaScript">

function check_charname(ch){
var len, digit;
if(ch == " "){ 
return false;
len=0;
}else{
len = ch.length;
}
for(var i=0 ; i<len ; i++)
{
digit = ch.charAt(i)
if(!(digit >="0" && digit <="9")){
; 
}else{
return false; 
} 
} 
return true;
}

//***************************************
function check_number(ch){
var len, digit;
if(ch == " "){ 
return false;
len=0;
}else{
len = ch.length;
}
for(var i=0 ; i<len ; i++)
{
digit = ch.charAt(i)
if(digit >="0" && digit <="9"){
; 
}else{
return false; 
} 
} 
return true;
}

//******************************************
function checkregis() {

if(document.frmregis.CATEGORY_NAME.value.trim()=="") {
alert("กรุณากรอก ชื่อ-นามสกุล") ;
document.frmregis.CATEGORY_NAME.focus() ;
return false ;
}
if(document.frmregis.TEL.value.trim()=="") {
alert("กรุณากรอก โทรศัพท์ มือถือ") ;
document.frmregis.TEL.focus() ;
return false ;
}
//********************************************
}
</script>
<div class="container-md my-3" style="max-width: 820px;">
<?php 

 if($_GET['op'] == "minepass_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไขข้อมูลส่วนตัว
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		//ดึงค่าของผู้ดูแลระบบออกมา
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".intval($_GET['id'])."' ");		
		$arr['user'] = $db->fetch($res['user']);
		//ดึงค่าของผู้ดูแลระบบออกมา	
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
//		$res[user] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$_GET[id]."' ");
		$arr['user'] = $db->fetch($res['user']);
		$db->closedb ();
		}		
 if($update == '1' ){

//======================================================== BEGIN ===== UPLOAD 1 ============
	if (is_uploaded_file($_FILES['filesw']['tmp_name'])) { 
	$filesw_name = substr ($filesw, -4);			
	//SEC-019: name the avatar after the logged-in user's own id, never a request value
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['me'] = $db->select_query("SELECT id FROM ".TB_user." WHERE username='".mysql_real_escape_string($_SESSION['user_user'])."' ");
	$arr['me'] = $db->fetch($res['me']);
	$filesw_name = intval($arr['me']['id']);
	#ตรวจสอบชนิดและขนาดของไฟล์
	$sizefile = $_FILES["filesw"]["size"]; 
	if($sizefile>102400) {echo "<script language='javascript'>" ;
			echo "alert('กรุณาใช้รูปภาพ 30  kb ')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
}			
			copy($_FILES['filesw']['tmp_name'],"usericon/". $filesw_name.".jpg" );	
	}

//======================================================== END ======= UPLOAD 1 ============
	
			if(!$_POST['CATEGORY_NAME'] OR !$_POST['TEL'] ){
				$ProcessOutput .= "<BR><BR>";
				$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\"><BR><BR>";
				$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>กรอกข้อมูลไม่ครบ</B></FONT><BR><BR>";
				$ProcessOutput .= "<A HREF=\"javascript:history.go(-1);\"><B>กลับไปแก้ไข</B></A>";
				$ProcessOutput .= "</CENTER>";
				$ProcessOutput .= "<BR><BR>";
			}else{
				$User_User = $_SESSION['user_user'];
				if($_POST['PASSWORD']){
					$NewPass = md5($_POST['PASSWORD']);
					$URLre = "?name=user";
					session_unset();
					session_destroy();
				}else{
					//SEC-003: keep the stored hash; never take one from the browser
					$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
					$res['oldpass'] = $db->select_query("SELECT password FROM ".TB_user." WHERE username='".mysql_real_escape_string($_SESSION['user_user'])."' ");
					$arr['oldpass'] = $db->fetch($res['oldpass']);
					$NewPass = $arr['oldpass']['password'];
					$URLre = "?name=user&file=main";
				}
				
				//ทำการแก้ไขข้อมูลลงดาต้าเบส (ตำแหน่ง กลุ่ม และสังกัดให้แก้ไขได้เฉพาะผู้ดูแลระบบ)
				$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
				$__upd_data = array(
					//SEC-003: the username is read-only; never rename the account from POST
					"password"=>"$NewPass",
					"category_name"=>"$_POST[CATEGORY_NAME]",
					//SEC-020: working, posit, school are set by an administrator
					"tel"=>"".((preg_match('/^[123]$/', trim($arr['user']['tel'])) || preg_match('/^\s*[123]\s*$/', $_POST['TEL'])) ? $arr['user']['tel'] : $_POST['TEL'])."", //SEC-039					
					"pic"=>"$_POST[PIC]",
					"update_date"=>"".TIMESTAMP.""
				);
				if (function_exists('mo_user_is_group_head_role') && mo_user_is_group_head_role($arr['user'])) {
					if (function_exists('mo_user_ensure_group_head_mode_col')) {
						mo_user_ensure_group_head_mode_col();
					}
					$__ghm = trim((string)($_POST['GROUP_HEAD_MODE'] ?? ''));
					if (!in_array($__ghm, array('', 'show', 'acting'), true)) {
						$__ghm = '';
					}
					$__upd_data['group_head_mode'] = $__ghm;
				}
				$db->update_db(TB_user, $__upd_data, " username='$User_User' ");
				$db->closedb ();
				$ProcessOutput .= "<BR><BR>";
				$ProcessOutput .= "<CENTER><A HREF=\"".$URLre."\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
				$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการแก้ไขข้อมูลเรียบร้อยแล้ว</B></FONT><BR><BR>";
				$ProcessOutput .= "<A HREF=\"?name=user&amp;file=login\"><B>กรุณารอกลับหน้าหลักสมาชิก</B></A>";
				$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=user&file=userarea&op=minepass_edit&showedit=".$arr['user']['id']."\">";
				$ProcessOutput .= "</CENTER>";
		}
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "minepass_edit"){
	//////////////////////////////////////////// กรณีแก้ไขข้อมูลส่วนตัว
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		//ดึงค่าของผู้ดูแลระบบออกมา
		//ดึงค่าของผู้ดูแลระบบออกมา
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		if (function_exists('mo_user_ensure_group_head_mode_col')) {
			mo_user_ensure_group_head_mode_col();
		}
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".mysql_real_escape_string((string)$_SESSION['user_user'])."' LIMIT 1");
		$arr['user'] = $db->fetch($res['user']);
		$__wg_name = '-';
		$__wg_id = intval($arr['user']['working'] ?? 0);
		if ($__wg_id > 0) {
			$__q_wg = $db->select_query("SELECT category_name FROM ".TB_WORKING_CAT." WHERE id='{$__wg_id}' OR level='{$__wg_id}' LIMIT 1");
			$__r_wg = $__q_wg ? $db->fetch($__q_wg) : false;
			if (!empty($__r_wg['category_name'])) $__wg_name = (string)$__r_wg['category_name'];
		}
		$db->closedb ();
?>
<div class="card border-0 shadow-sm mb-3">
	<div class="card-header bg-primary text-white py-3 px-4">
		<h5 class="mb-0 fw-bold">👤 แก้ไขข้อมูลส่วนตัว</h5>
	</div>
	<div class="card-body p-3 p-md-4">
		<form method="post" name="frmregis" action="?name=user&amp;file=userarea&amp;op=minepass_edit&amp;action=edit&id=<?php  echo $arr['user']['id'];?>" enctype="multipart/form-data" onSubmit="return checkregis()">
			<div class="row g-3 mb-4">
				<div class="col-12 col-md-6">
					<div class="border rounded-3 p-3 bg-light text-center h-100 d-flex flex-column align-items-center justify-content-center">
						<div class="small text-muted fw-semibold mb-2">รูปประจำตัว</div>
<?php 
		  $__pic_cand = !empty($arr['user']['pic']) ? ('usericon/' . basename((string)$arr['user']['pic']) . '.jpg') : '';
		  $__pic_src = ($__pic_cand !== '' && is_file($__pic_cand)) ? $__pic_cand : 'usericon/user.jpg';
		  $__sign_src = 'laysen/' . intval($arr['user']['id']) . '.jpg';
?>
						<img id="mo-avatar-preview" src="<?= htmlspecialchars($__pic_src, ENT_QUOTES, 'UTF-8'); ?>" alt="ภาพสมาชิก" class="rounded border shadow-sm" style="width:100px;height:120px;object-fit:cover;">
						<div class="small fw-bold mt-2"><?= htmlspecialchars((string)($arr['user']['category_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
						<label for="filesw" class="btn btn-sm btn-outline-primary mt-2" style="cursor:pointer;">📷 เปลี่ยนรูปประจำตัว</label>
						<input name="filesw" type="file" id="filesw" class="d-none" accept="image/*" onchange="moPreviewAvatar(this)" />
						<div id="mo-avatar-fname" class="form-text text-muted mt-1" style="font-size:.75rem;">ไฟล์ภาพไม่เกิน 100KB (แนะนำ 120×160)</div>
					</div>
				</div>
				<div class="col-12 col-md-6">
					<div class="border rounded-3 p-3 bg-light text-center h-100 d-flex flex-column align-items-center justify-content-center">
						<div class="small text-muted fw-semibold mb-2">ลายเซ็น</div>
<?php if (is_file($__sign_src)) { ?>
						<img src="<?= htmlspecialchars($__sign_src, ENT_QUOTES, 'UTF-8'); ?>" alt="ลายเซ็น" class="img-fluid border rounded bg-white p-1" style="max-height:90px;">
<?php } else { ?>
						<div class="small text-muted border rounded bg-white py-3 px-4">ยังไม่มีรูปลายเซ็น</div>
<?php } ?>
						<div class="small fw-bold mt-2"><?=$arr['user']['category_name'];?></div>
						<a href="javascript:NewWindow('popup2.php?name=usersch&file=signature2&showedit=<?php  echo $arr['user']['id'];?>','acepopup','500','400','center','front');" class="btn btn-sm btn-outline-danger mt-2">✍️ แก้ไขลายเซ็น</a>
					</div>
				</div>
			</div>

			<div class="row g-3">
				<div class="col-12 col-md-6">
					<label class="form-label fw-semibold">ชื่อผู้ใช้</label>
					<input type="text" class="form-control bg-light text-secondary fw-semibold" value="<?= htmlspecialchars((string)($arr['user']['username'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" disabled readonly />
					<div class="form-text text-muted">ไม่สามารถเปลี่ยนชื่อผู้ใช้ได้</div>
				</div>
				<div class="col-12 col-md-6">
					<label class="form-label fw-semibold">รหัสผ่าน</label>
					<input type="password" name="PASSWORD" class="form-control" value="" autocomplete="new-password" />
					<div class="form-text text-danger">*ถ้าไม่ต้องการเปลี่ยนรหัสผ่านให้คงค่าว่างไว้</div>
				</div>
				<div class="col-12 col-md-6">
					<label class="form-label fw-semibold">ตำแหน่ง</label>
					<input type="text" class="form-control bg-light text-secondary fw-semibold" value="<?= htmlspecialchars((string)($arr['user']['posit'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?>" disabled readonly />
					<div class="form-text text-muted">ไม่สามารถเปลี่ยนตำแหน่งได้ (กำหนดโดยผู้ดูแลระบบ)</div>
				</div>
				<div class="col-12 col-md-6">
					<label class="form-label fw-semibold">กลุ่มงาน</label>
					<input type="text" class="form-control bg-light text-secondary fw-semibold" value="<?= htmlspecialchars($__wg_name, ENT_QUOTES, 'UTF-8'); ?>" disabled readonly />
					<div class="form-text text-muted">ไม่สามารถเปลี่ยนกลุ่มงานได้ (กำหนดโดยผู้ดูแลระบบ)</div>
				</div>
				<div class="col-12 col-md-6">
					<label class="form-label fw-semibold">ชื่อ-นามสกุล</label>
					<input type="text" name="CATEGORY_NAME" class="form-control" value="<?=$arr['user']['category_name'];?>" />
				</div>
				<div class="col-12 col-md-6">
					<label class="form-label fw-semibold">โทรศัพท์ มือถือ</label>
					<input type="text" name="TEL" id="TEL" class="form-control" value="<?=$arr['user']['tel'];?>" onkeyup="autoTab2(this,1)" />
					<input type="hidden" name="PIC" id="PIC" value="<?=$arr['user']['id'];?>" />
					<input name="idedit" type="hidden" id="idedit" value="<?=$arr['user']['id'];?>" />
					<input name="update" type="hidden" id="update" value="1" />
				</div>
<?php
		$__is_gh = function_exists('mo_user_is_group_head_role') && mo_user_is_group_head_role($arr['user']);
		if ($__is_gh):
			$__ghm_cur = trim((string)($arr['user']['group_head_mode'] ?? ''));
			if (!in_array($__ghm_cur, array('', 'show', 'acting'), true)) $__ghm_cur = '';
			$__raw_posit = trim((string)($arr['user']['posit'] ?? ''));
			$__raw_wg = ($__wg_name !== '-' ? trim($__wg_name) : '');
			if ($__raw_wg === '') {
				$__gh_line = 'ผู้อำนวยการกลุ่ม';
			} elseif (strpos($__raw_wg, 'ผู้อำนวยการ') === 0) {
				$__gh_line = $__raw_wg;
			} elseif (strpos($__raw_wg, 'กลุ่ม') === 0 || strpos($__raw_wg, 'หน่วย') === 0) {
				$__gh_line = 'ผู้อำนวยการ' . $__raw_wg;
			} else {
				$__gh_line = 'ผู้อำนวยการกลุ่ม' . $__raw_wg;
			}
?>
				<div class="col-12">
					<div class="border rounded-3 p-3 bg-light">
						<div class="fw-bold text-primary mb-2">👔 การแสดงตำแหน่ง ผอ.กลุ่ม (ระดับสิทธิ์ 3. ผอ.กลุ่ม)</div>
						<div class="d-flex flex-wrap gap-2">
							<label class="d-inline-flex align-items-center gap-2 bg-white border rounded-2 py-2 px-3 flex-fill" style="cursor:pointer;">
								<input type="radio" class="form-check-input m-0" name="GROUP_HEAD_MODE" value="" <?= $__ghm_cur === '' ? 'checked' : ''; ?> onchange="moUpdateGhPreview()">
								<span class="fw-semibold small">ไม่แสดงเพิ่มเติม</span>
							</label>
							<label class="d-inline-flex align-items-center gap-2 bg-white border rounded-2 py-2 px-3 flex-fill" style="cursor:pointer;">
								<input type="radio" class="form-check-input m-0" name="GROUP_HEAD_MODE" value="show" <?= $__ghm_cur === 'show' ? 'checked' : ''; ?> onchange="moUpdateGhPreview()">
								<span class="fw-semibold small">แสดง ตำแหน่งผู้อำนวยการกลุ่ม</span>
							</label>
							<label class="d-inline-flex align-items-center gap-2 bg-white border rounded-2 py-2 px-3 flex-fill" style="cursor:pointer;">
								<input type="radio" class="form-check-input m-0" name="GROUP_HEAD_MODE" value="acting" <?= $__ghm_cur === 'acting' ? 'checked' : ''; ?> onchange="moUpdateGhPreview()">
								<span class="fw-semibold small">ปฏิบัติหน้าที่ ผู้อำนวยการกลุ่ม</span>
							</label>
						</div>
						<div class="mt-3 p-2 px-3 bg-white border border-primary-subtle rounded-2 text-center">
							<div class="small text-muted mb-1">ตัวอย่างการแสดงผลในบันทึกข้อความและเอกสาร</div>
							<div class="fw-semibold text-dark">(<?= htmlspecialchars((string)($arr['user']['category_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>)</div>
							<div id="mo-gh-preview" class="text-dark" style="line-height:1.45;"></div>
						</div>
					</div>
				</div>
				<script>
				function moUpdateGhPreview() {
					var el = document.getElementById('mo-gh-preview');
					if (!el) return;
					var chk = document.querySelector('input[name="GROUP_HEAD_MODE"]:checked');
					var mode = chk ? chk.value : '';
					var posit = <?= json_encode($__raw_posit, JSON_UNESCAPED_UNICODE); ?>;
					var ghLine = <?= json_encode($__gh_line, JSON_UNESCAPED_UNICODE); ?>;
					var esc = function(s) {
						var d = document.createElement('div');
						d.textContent = s;
						return d.innerHTML;
					};
					if (mode === 'show') {
						el.innerHTML = (posit ? esc(posit) + '<br>' : '') + esc(ghLine);
					} else if (mode === 'acting') {
						el.innerHTML = (posit ? esc(posit) + ' ปฏิบัติหน้าที่<br>' : 'ปฏิบัติหน้าที่<br>') + esc(ghLine);
					} else {
						el.innerHTML = esc(posit || '-');
					}
				}
				moUpdateGhPreview();
				</script>
<?php endif; ?>
				<div class="col-12 pt-2 d-flex flex-wrap gap-2">
					<button type="submit" class="btn btn-primary px-4">💾 บันทึกข้อมูล</button>
				</div>
			</div>
		</form>
	</div>
</div>
<script>
function moPreviewAvatar(input) {
	if (!input || !input.files || !input.files[0]) return;
	var f = input.files[0];
	var img = document.getElementById('mo-avatar-preview');
	var fn = document.getElementById('mo-avatar-fname');
	if (img && window.URL && URL.createObjectURL) {
		img.src = URL.createObjectURL(f);
	}
	if (fn) {
		var kb = Math.round(f.size / 1024);
		fn.textContent = f.name + ' (' + kb + ' KB) — กดบันทึกข้อมูลเพื่ออัปเดต';
		fn.className = kb > 100 ? 'form-text text-danger fw-semibold mt-1' : 'form-text text-success fw-semibold mt-1';
	}
}
</script>
<?php
require_once(dirname(dirname(dirname(__FILE__))) . '/includes/social_login.in.php');
mo_social_render_profile_widget('user', intval($arr['user']['id']));
?>
<?php 
	}else{
		//กรณีไม่ผ่าน
		echo $PermissionFalse ;
	}
}
?>
</div>
