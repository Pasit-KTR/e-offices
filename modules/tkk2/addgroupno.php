<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
require_once __DIR__ . '/_tkk2_helpers.php';

if (!function_exists('mo_tkk2_handle_upload_slot')) {
	function mo_tkk2_handle_upload_slot($field_name) {
		if (empty($_FILES[$field_name]['tmp_name']) || !is_uploaded_file($_FILES[$field_name]['tmp_name'])) {
			return '';
		}
		$ext = strtolower(pathinfo((string)($_FILES[$field_name]['name'] ?? ''), PATHINFO_EXTENSION));
		$allowed = array('pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'zip', 'rar', 'jpg', 'jpeg', 'png', 'gif');
		if (!in_array($ext, $allowed, true)) {
			echo "<script language='javascript'>alert('กรุณาใช้ไฟล์ .pdf .doc .docx .xls .xlsx .zip .rar .jpg .png เท่านั้น');history.back();</script>";
			exit();
		}
		$gen_file_name = '';
		require 'includes/gen_file_name.php';
		$new_name = $gen_file_name . '.' . $ext;
		$dest_dir = DATA_DIR . '/tkk2';
		if (!is_dir($dest_dir)) @mkdir($dest_dir, 0755, true);
		if (@copy($_FILES[$field_name]['tmp_name'], $dest_dir . '/' . $new_name)) {
			return $new_name;
		}
		return '';
	}
}

if (($_GET['op'] ?? '') == "tkk2_add" && ($_GET['action'] ?? '') == "add") {
	if (CheckLevelUser($_SESSION['user_user'], $_GET['op'])) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$__u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
		$res['user'] = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$__u_esc}' LIMIT 1");
		$arr['user'] = $db->fetch($res['user']);
		$cur_uid = intval($arr['user']['id'] ?? 0);

		$res['year'] = $db->select_query("SELECT * FROM " . TB_YEARS_CAT . " ORDER BY id DESC LIMIT 1");
		$arr['year'] = $db->fetch($res['year']);
		$year_name = (string)($_POST['YEAR'] ?? ($arr['year']['name'] ?? ''));

		if (empty($_POST['CATEGORY']) || empty($_POST['GROUP_SKA'])) {
			$db->closedb();
			echo "<script language='javascript'>alert('กรุณากรอกข้อมูลและเลือกผู้รับนำส่งให้ครบถ้วน');history.back();</script>";
			exit();
		}

		$new1_upload = mo_tkk2_handle_upload_slot('files1');
		$new2_upload = mo_tkk2_handle_upload_slot('files2');
		$new3_upload = mo_tkk2_handle_upload_slot('files3');
		$new4_upload = mo_tkk2_handle_upload_slot('files4');
		$uploaded = array_filter(array($new1_upload, $new2_upload, $new3_upload, $new4_upload));

		$newid = 0;
		$inserted_id = 0;
		$ins_ok = false;
		$tkk2_row = array();
		$num_lock = mo_tkk2_acquire_num_lock($db, $year_name, TB_TKK2);
		if (empty($num_lock['acquired'])) {
			mo_tkk2_cleanup_uploaded_files($uploaded, 'tkk2');
			$db->closedb();
			echo "<script language='javascript'>alert('ขณะนี้มีผู้ลงรับหนังสือพร้อมกันจำนวนมาก กรุณากดบันทึกอีกครั้ง');history.back();</script>";
			exit();
		}
		try {
			$newid = mo_tkk2_next_idtabain($db, $year_name, TB_TKK2);
			$reg_ts = time();
			$tkk2_row = array(
				"idtabain"       => (string)$newid,
				"year"           => $year_name,
				"category"       => (string)($_POST['CATEGORY'] ?? ''),
				"cateschool"     => (string)($_POST['CATESCHOOL'] ?? ''),
				"praphet"        => (string)($_POST['PRAPHET'] ?? '1'),
				"tabain"         => (string)($_POST['TABAIN'] ?? ''),
				"date"           => (string)($_POST['DATE'] ?? ''),
				"group_ska"      => (string)($_POST['GROUP_SKA'] ?? ''),
				"school"         => (string)($_POST['SCHOOL'] ?? ''),
				"topic"          => (string)($_POST['TOPIC'] ?? ''),
				"post_date"      => (string)$reg_ts,
				"update_date"    => (string)$reg_ts,
				"last_date"      => (string)$reg_ts,
				"enable_comment" => "1",
				"namecom"        => (string)($_POST['NAMECOM'] ?? ''),
				"cat"            => (string)($_POST['CAT'] ?? ''),
				"edit"           => (string)($_POST['EDIT'] ?? ''),
				"sentback"       => (string)($_POST['SENTBACK'] ?? 'ส่งคืนสารบรรณ'),
				"posted"         => (string)($_POST['POSTED'] ?? ''),
				"status"         => (string)($_POST['STATUS'] ?? '1'),
				"laysen"         => (string)($_POST['LAYSEN'] ?? ''),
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
			mo_tkk2_cleanup_uploaded_files($uploaded, 'tkk2');
			$db->closedb();
			echo "<script language='javascript'>alert('ไม่สามารถบันทึกข้อมูลลงฐานข้อมูลได้ กรุณาลองใหม่อีกครั้ง');history.back();</script>";
			exit();
		}
		if (function_exists('mo_telegram_dispatch_db_event')) {
			mo_telegram_dispatch_db_event('insert', TB_TKK2, $tkk2_row, $inserted_id, '');
		}
		$db->closedb();
		?>
		<div class="container py-5" style="max-width:520px;">
			<div class="card border-0 shadow-sm text-center p-4">
				<div class="mb-2" style="font-size:2.4rem;">✅</div>
				<h5 class="fw-bold text-success mb-2">ลงทะเบียนรับหนังสือนอกระบบเรียบร้อยแล้ว</h5>
				<div class="text-muted small">เลขทะเบียนรับที่ <strong><?= $newid ?></strong> กำลังนำทาง...</div>
			</div>
		</div>
		<meta http-equiv="refresh" content="1;url=?name=tkk2&file=index6&op=tkk2_add&category=<?= $cur_uid ?>">
		<?php
	} else {
		echo $PermissionFalse;
	}
} elseif (($_GET['op'] ?? '') == "tkk2_add") {
	if (CheckLevelUser($_SESSION['user_user'], $_GET['op'])) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$__u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
		$res['user'] = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$__u_esc}' LIMIT 1");
		$cur_u = $db->fetch($res['user']);
		$cur_uid = intval($cur_u['id'] ?? 0);
		$cur_wg  = intval($cur_u['working'] ?? 0);

		$res['year'] = $db->select_query("SELECT * FROM " . TB_YEARS_CAT . " ORDER BY id DESC LIMIT 1");
		$arr['year'] = $db->fetch($res['year']);
		$year_name = (string)($arr['year']['name'] ?? '');

		$workings = array();
		$rw = $db->select_query("SELECT id, category_name FROM " . TB_WORKING_CAT . " WHERE status='1' ORDER BY id");
		while ($rw && ($wr = $db->fetch($rw))) {
			$workings[] = $wr;
		}
		$sel_wg = isset($_GET['working']) && $_GET['working'] !== '' ? intval($_GET['working']) : $cur_wg;

		$send_groups = array(
			'1' => array('title' => 'ธุรการกลุ่ม',      'edit' => 'จัดเก็บ',   'sql' => "SELECT id, category_name FROM " . TB_user . " WHERE turakan='7' AND status='1' ORDER BY id"),
			'2' => array('title' => 'ผู้อำนวยการกลุ่ม', 'edit' => 'จัดเก็บ',   'sql' => "SELECT id, category_name FROM " . TB_user . " WHERE odgroup='4' AND status='1' ORDER BY id"),
			'4' => array('title' => 'เจ้าหน้าที่ในกลุ่ม', 'edit' => 'จัดเก็บ',  'sql' => "SELECT id, category_name FROM " . TB_user . " WHERE working='{$cur_wg}' AND status='1' ORDER BY level, id"),
		);
		foreach ($send_groups as $gk => $gcfg) {
			$mems = array();
			$rg = $db->select_query($gcfg['sql']);
			while ($rg && ($mr = $db->fetch($rg))) {
				$mems[] = $mr;
			}
			$send_groups[$gk]['members'] = $mems;
		}
		$db->closedb();

		$default_date = !empty($_GET['dates']) ? trim((string)$_GET['dates']) : date('Y-m-d');
		?>
<style>
.mo-tkk2-card {
	border: 1px solid #e2e8f0;
	border-radius: 14px;
	box-shadow: 0 4px 18px rgba(15, 23, 42, 0.06);
	overflow: hidden;
	background: #fff;
}
.mo-tkk2-header {
	background: linear-gradient(135deg, #f8fafc 0%, #eef2ff 100%);
	border-bottom: 1px solid #e2e8f0;
	padding: 16px 20px;
}
.mo-tkk2-pill {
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
.mo-tkk2-pill:hover { border-color: #93c5fd; background: #f8fafc; }
.mo-tkk2-pill.is-active {
	border-color: var(--mo-primary, #0b5cad);
	background: var(--mo-primary-soft, #eff6ff);
	color: var(--mo-primary-dark, #073f78);
	box-shadow: 0 0 0 2px rgba(11, 92, 173, 0.14);
}
.mo-tkk2-box {
	background: #f8fafc;
	border: 1px solid #e2e8f0;
	border-radius: 12px;
	padding: 14px 16px;
	margin-top: 12px;
}
.mo-tkk2-person {
	display: flex;
	align-items: center;
	gap: 8px;
	padding: 9px 12px;
	background: #fff;
	border: 1.5px solid #e2e8f0;
	border-radius: 9px;
	cursor: pointer;
	transition: all .12s ease;
	margin: 0;
	font-size: 0.92rem;
	min-height: 42px;
}
.mo-tkk2-person:hover { border-color: #93c5fd; background: #f0f9ff; }
.mo-tkk2-person.is-selected {
	border-color: var(--mo-primary, #0b5cad);
	background: var(--mo-primary-soft, #eff6ff);
	color: var(--mo-primary-dark, #073f78);
	font-weight: 600;
}
</style>

<div class="container py-3 px-2 px-md-3" style="max-width:860px;">
	<form name="myform" method="post" action="?name=tkk2&file=addgroupno&op=tkk2_add&action=add" enctype="multipart/form-data" id="myform" onsubmit="return moTkk2AddNoValidate();">
		<input type="hidden" name="YEAR" value="<?= htmlspecialchars($year_name, ENT_QUOTES, 'UTF-8') ?>">
		<input type="hidden" name="SENTBACK" value="ส่งคืนสารบรรณ">
		<input type="hidden" name="NAMECOM" value="<?= $cur_uid ?>">
		<input type="hidden" name="POSTED" value="<?= $cur_uid ?>">
		<input type="hidden" name="STATUS" value="1">

		<div class="mo-tkk2-card">
			<div class="mo-tkk2-header d-flex flex-wrap align-items-center justify-content-between gap-2">
				<div>
					<h5 class="mb-0 fw-bold text-dark">📥 ลงทะเบียนรับหนังสือนอกระบบ (ไม่มีเลขที่หนังสือ)</h5>
					<div class="text-muted small">ปี พ.ศ. <?= htmlspecialchars($year_name, ENT_QUOTES, 'UTF-8') ?></div>
				</div>
				<a href="?name=tkk2&file=addgroup&op=tkk2_add" class="btn btn-outline-secondary btn-sm">
					แบบมีเลขที่หนังสือ
				</a>
			</div>

			<div class="p-3 p-md-4">
				<!-- ชั้นความเร็ว -->
				<div class="mb-3">
					<label class="form-label fw-semibold small text-secondary mb-2">ชั้นความเร็ว</label>
					<div class="row g-2">
						<?php
						$priorities = array(
							'1' => 'ปกติ',
							'2' => 'ด่วน',
							'3' => 'ด่วนมาก',
							'4' => 'ด่วนที่สุด',
						);
						foreach ($priorities as $pv => $plbl): ?>
							<div class="col-6 col-sm-3">
								<label class="mo-tkk2-pill <?= $pv === '1' ? 'is-active' : '' ?>" for="pr_<?= $pv ?>">
									<input type="radio" class="form-check-input m-0 mo-pr-radio" name="PRAPHET" id="pr_<?= $pv ?>" value="<?= $pv ?>" <?= $pv === '1' ? 'checked' : '' ?> onchange="moTkk2PrHighlight(this)">
									<img src="myoffice/<?= $pv ?>.png" width="18" height="18" alt="">
									<span><?= $plbl ?></span>
								</label>
							</div>
						<?php endforeach; ?>
					</div>
				</div>

				<!-- ลงวันที่ + เรื่อง -->
				<div class="row g-3 mb-3">
					<div class="col-12 col-md-4">
						<label for="inp_date" class="form-label fw-semibold small text-secondary">ลงวันที่ <span class="text-danger">*</span></label>
						<input type="date" name="DATE" id="inp_date" class="form-control" value="<?= htmlspecialchars($default_date, ENT_QUOTES, 'UTF-8') ?>" required>
					</div>
					<div class="col-12 col-md-8">
						<label for="inp_topic" class="form-label fw-semibold small text-secondary">เรื่อง <span class="text-danger">*</span></label>
						<input type="text" name="TOPIC" id="inp_topic" class="form-control" placeholder="ระบุชื่อเรื่องของหนังสือ" required>
					</div>
				</div>

				<!-- จาก + ถึงกลุ่ม -->
				<div class="row g-3 mb-3">
					<div class="col-12 col-md-6">
						<label for="inp_school" class="form-label fw-semibold small text-secondary">จาก (หน่วยงานต้นทาง) <span class="text-danger">*</span></label>
						<input type="text" name="SCHOOL" id="inp_school" class="form-control" placeholder="ระบุชื่อหน่วยงาน / โรงเรียน" required>
					</div>
					<div class="col-12 col-md-6">
						<label for="inp_group_ska" class="form-label fw-semibold small text-secondary">ถึงกลุ่ม <span class="text-danger">*</span></label>
						<select name="GROUP_SKA" id="inp_group_ska" class="form-select" required>
							<option value="">-- เลือกกลุ่ม --</option>
							<?php foreach ($workings as $w): ?>
								<option value="<?= intval($w['id']) ?>" <?= (intval($w['id']) === $sel_wg ? 'selected' : '') ?>>
									<?= htmlspecialchars((string)$w['category_name'], ENT_QUOTES, 'UTF-8') ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>
				</div>

				<!-- นำส่ง -->
				<div class="mb-3 pt-2 border-top">
					<label class="form-label fw-semibold small text-secondary mb-2">นำส่งถึง <span class="text-danger">*</span></label>
					<div class="row g-2">
						<?php foreach ($send_groups as $gk => $g): ?>
							<div class="col-6 col-md-3">
								<label class="mo-tkk2-pill" for="chk_send_<?= $gk ?>">
									<input type="checkbox" class="form-check-input m-0 mo-send-chk" name="EDIT" id="chk_send_<?= $gk ?>" value="<?= htmlspecialchars($g['edit'], ENT_QUOTES, 'UTF-8') ?>" onclick="moTkk2SelectGroup(this, '<?= $gk ?>')">
									<span><?= htmlspecialchars($g['title'], ENT_QUOTES, 'UTF-8') ?></span>
								</label>
							</div>
						<?php endforeach; ?>
					</div>

					<?php foreach ($send_groups as $gk => $g): ?>
						<div id="group<?= $gk ?>" class="mo-tkk2-box" style="display:none;">
							<div class="small fw-semibold text-primary mb-2">เลือกรายชื่อผู้รับ (<?= htmlspecialchars($g['title'], ENT_QUOTES, 'UTF-8') ?>)</div>
							<?php if (empty($g['members'])): ?>
								<div class="text-muted small">ไม่พบรายชื่อในกลุ่มนี้</div>
							<?php else: ?>
								<div class="row g-2">
									<?php foreach ($g['members'] as $m): ?>
										<div class="col-12 col-md-6">
											<label class="mo-tkk2-person">
												<input type="radio" class="form-check-input m-0" name="CATEGORY" value="<?= intval($m['id']) ?>" onchange="moTkk2PersonHighlight(this)">
												<span><?= htmlspecialchars((string)$m['category_name'], ENT_QUOTES, 'UTF-8') ?></span>
											</label>
										</div>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>

				<!-- ไฟล์แนบ -->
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
						<button type="submit" name="submit" class="btn btn-outline-primary w-100 px-5 py-2 fw-semibold" style="min-height:44px;">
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
function moTkk2SelectGroup(chk, num) {
	var all = document.querySelectorAll('.mo-send-chk');
	for (var i = 0; i < all.length; i++) {
		if (all[i] !== chk) all[i].checked = false;
		var p = all[i].closest('.mo-tkk2-pill');
		if (p) p.classList.toggle('is-active', all[i].checked);
	}
	var ids = ['group1', 'group2', 'group3', 'group4'];
	for (var g = 0; g < ids.length; g++) {
		var box = document.getElementById(ids[g]);
		if (!box) continue;
		var show = chk.checked && (ids[g] === 'group' + num);
		box.style.display = show ? '' : 'none';
		var radios = box.querySelectorAll('input[type="radio"]');
		if (!show) {
			for (var r = 0; r < radios.length; r++) {
				radios[r].checked = false;
				var it = radios[r].closest('.mo-tkk2-person');
				if (it) it.classList.remove('is-selected');
			}
		} else if (radios.length === 1) {
			radios[0].checked = true;
			var s = radios[0].closest('.mo-tkk2-person');
			if (s) s.classList.add('is-selected');
		}
	}
}
function moTkk2PersonHighlight(r) {
	var all = document.querySelectorAll('.mo-tkk2-person');
	for (var i = 0; i < all.length; i++) all[i].classList.remove('is-selected');
	var it = r.closest('.mo-tkk2-person');
	if (it && r.checked) it.classList.add('is-selected');
}
function moTkk2AddNoValidate() {
	if (!document.myform.DATE.value.trim()) { alert('กรุณากรอกวันเดือนปี'); document.myform.DATE.focus(); return false; }
	if (!document.myform.TOPIC.value.trim()) { alert('กรุณาใส่ชื่อเรื่อง'); document.myform.TOPIC.focus(); return false; }
	if (!document.myform.SCHOOL.value.trim()) { alert('กรุณาใส่ชื่อหน่วยงาน'); document.myform.SCHOOL.focus(); return false; }
	if (!document.myform.GROUP_SKA.value) { alert('กรุณาเลือกกลุ่ม'); document.myform.GROUP_SKA.focus(); return false; }
	if (!document.querySelector('input[name="CATEGORY"]:checked')) { alert('กรุณาเลือกผู้รับนำส่ง'); return false; }
	return true;
}
</script>
		<?php
	} else {
		echo $PermissionFalse;
	}
} elseif (($_GET['op'] ?? '') == "tkk2_del" && ($_GET['action'] ?? '') == "multidel") {
	if (CheckLevelUsersch($_SESSION['usersch_user'], $_GET['op'])) {
		foreach ((array)($_POST['list'] ?? array()) as $value) {
			$vid = intval($value);
			$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
			$res['tkk2'] = $db->select_query("SELECT * FROM " . TB_TKK2 . " WHERE id='{$vid}'");
			$arr['tkk2'] = $db->fetch($res['tkk2']);
			$db->del(TB_TKK2, " id='{$vid}' ");
			if (!empty($arr['tkk2']['post_date'])) {
				@unlink("tkk2data/" . $arr['tkk2']['post_date'] . ".txt");
				@unlink("tkk2icon/" . $arr['tkk2']['post_date'] . ".jpg");
			}
			if (!empty($arr['tkk2']['full_text'])) @unlink("tkk2/" . $arr['tkk2']['full_text']);
			$db->closedb();
		}
		echo '<div class="container py-4 text-center"><div class="alert alert-success">ได้ทำการลบเรียบร้อยแล้ว</div><a href="?name=tkk4&category=1" class="btn btn-outline-primary btn-sm">กลับหน้าจัดการ</a></div>';
	} else {
		echo $PermissionFalse;
	}
} elseif (($_GET['op'] ?? '') == "tkk2_del") {
	if (CheckLevelUsersch($_SESSION['usersch_user'], $_GET['op'])) {
		$vid = intval($_GET['id'] ?? 0);
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$res['tkk2'] = $db->select_query("SELECT * FROM " . TB_TKK2 . " WHERE id='{$vid}'");
		$arr['tkk2'] = $db->fetch($res['tkk2']);
		$db->del(TB_TKK2, " id='{$vid}' ");
		if (!empty($arr['tkk2']['post_date'])) {
			@unlink("tkk2data/" . $arr['tkk2']['post_date'] . ".txt");
			@unlink("tkk2icon/" . $arr['tkk2']['post_date'] . ".jpg");
		}
		if (!empty($arr['tkk2']['full_text'])) @unlink("tkk2/" . $arr['tkk2']['full_text']);
		$db->closedb();
		echo '<div class="container py-4 text-center"><div class="alert alert-success">ได้ทำการลบเรียบร้อยแล้ว</div><a href="?name=tkk4&category=1" class="btn btn-outline-primary btn-sm">กลับหน้ารับหนังสือ</a></div>';
	} else {
		echo $PermissionFalse;
	}
}
?>
