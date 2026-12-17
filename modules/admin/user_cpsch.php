<?php
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);

function mo_usersch_ensure_book_prefix_col($db) {
	static $checked = array();
	$key = defined('DB_NAME') ? DB_NAME : 'default';
	if (!empty($checked[$key])) return;
	$checked[$key] = true;
	$q = @$db->select_query("SHOW COLUMNS FROM " . TB_usersch . " LIKE 'book_prefix'");
	if (!$q || !$db->rows($q)) {
		@$db->select_query("ALTER TABLE " . TB_usersch . " ADD COLUMN `book_prefix` VARCHAR(50) NOT NULL DEFAULT '' AFTER `logo`");
	}
}

function mo_usersch_handle_logo_upload($sch_id, $old_logo = '') {
	$logo_dir = 'images/school_logo';
	if (!is_dir($logo_dir)) {
		@mkdir($logo_dir, 0775, true);
	}
	if (!empty($_POST['REMOVE_LOGO']) && $old_logo !== '') {
		@unlink($logo_dir . '/' . basename($old_logo));
		return '';
	}
	if (empty($_FILES['SCHOOL_LOGO']['name']) || ($_FILES['SCHOOL_LOGO']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
		return $old_logo;
	}
	$tmp = $_FILES['SCHOOL_LOGO']['tmp_name'];
	$ext = strtolower(pathinfo((string)$_FILES['SCHOOL_LOGO']['name'], PATHINFO_EXTENSION));
	if (!in_array($ext, array('jpg', 'jpeg', 'png', 'gif'), true)) {
		return $old_logo;
	}
	if (@getimagesize($tmp) === false) {
		return $old_logo;
	}
	$new_name = 'sch_' . intval($sch_id) . '_' . time() . '_' . mt_rand(100, 999) . '.' . $ext;
	if (@move_uploaded_file($tmp, $logo_dir . '/' . $new_name)) {
		if ($old_logo !== '' && basename($old_logo) !== $new_name) {
			@unlink($logo_dir . '/' . basename($old_logo));
		}
		return $new_name;
	}
	return $old_logo;
}

$op     = (string)($_GET['op'] ?? '');
$action = (string)($_GET['action'] ?? '');

if ($op === 'usersch_add' && $action === 'add') {
	if (CheckLevel($_SESSION['admin_user'], $op)) {
		$u_val = trim((string)($_POST['USERNAME'] ?? ''));
		$p_val = (string)($_POST['PASSWORD'] ?? '');
		$n_val = trim((string)($_POST['NAME'] ?? ''));

		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		mo_usersch_ensure_book_prefix_col($db);
		$q_dup = $db->select_query("SELECT id FROM " . TB_usersch . " WHERE username='" . mysql_real_escape_string($u_val) . "' LIMIT 1");
		$is_dup = ($q_dup && $db->rows($q_dup));

		if ($u_val === '' || $p_val === '' || $n_val === '') {
			$db->closedb();
			echo '<div class="container py-5 text-center" style="max-width:480px;"><div class="alert alert-warning">กรุณากรอกชื่อผู้ใช้ รหัสผ่าน และชื่อโรงเรียนให้ครบถ้วน</div><a href="javascript:history.back();" class="btn btn-outline-secondary btn-sm">&larr; กลับไปแก้ไข</a></div>';
		} elseif ($is_dup) {
			$db->closedb();
			echo '<div class="container py-5 text-center" style="max-width:480px;"><div class="alert alert-danger">ชื่อผู้ใช้ <strong>' . htmlspecialchars($u_val, ENT_QUOTES, 'UTF-8') . '</strong> มีในระบบแล้ว</div><a href="javascript:history.back();" class="btn btn-outline-secondary btn-sm">&larr; กลับไปแก้ไข</a></div>';
		} else {
			$logo_fn = mo_usersch_handle_logo_upload(0, '');
			$db->add_db(TB_usersch, array(
				"username"    => $u_val,
				"password"    => md5($p_val),
				"name"        => $n_val,
				"radab"       => (string)($_POST['RADAB'] ?? ''),
				"email"       => trim((string)($_POST['EMAIL'] ?? '')),
				"level"       => (string)($_POST['LEVEL'] ?? '3'),
				"address"     => (string)($_POST['ADDRESS'] ?? ''),
				"status"      => "1",
				"logo"        => $logo_fn,
				"book_prefix" => trim((string)($_POST['BOOK_PREFIX'] ?? '')),
				"post_date"   => (string)TIMESTAMP,
				"update_date" => (string)TIMESTAMP,
			));
			$db->closedb();
			?>
			<div class="container py-5 text-center" style="max-width:480px;">
				<div class="card border-0 shadow-sm p-4" style="border-radius:14px;">
					<div class="mb-2" style="font-size:2.2rem;">✅</div>
					<h5 class="fw-bold text-success mb-2">เพิ่มข้อมูลโรงเรียนเรียบร้อยแล้ว</h5>
					<div class="text-muted small">กำลังกลับไปยังหน้าทะเบียนผู้ใช้โรงเรียน...</div>
				</div>
			</div>
			<meta http-equiv="refresh" content="1;url=?name=admin&file=tabainuserschool">
			<?php
		}
	} else {
		echo $PermissionFalse;
	}
} elseif ($op === 'usersch_add') {
	if (CheckLevel($_SESSION['admin_user'], $op)) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$amps = array();
		$q1 = $db->select_query("SELECT * FROM " . TB_AMP_CAT . " ORDER BY id");
		while ($q1 && ($r = $db->fetch($q1))) $amps[] = $r;
		$radabs = array();
		$q2 = $db->select_query("SELECT * FROM " . TB_RADAB_CAT . " ORDER BY id");
		while ($q2 && ($r = $db->fetch($q2))) $radabs[] = $r;
		$groups = array();
		$q3 = $db->select_query("SELECT * FROM " . TB_ADMIN_GROUP . " WHERE id='3' OR id='4' ORDER BY id");
		while ($q3 && ($r = $db->fetch($q3))) $groups[] = $r;
		$db->closedb();
		?>
<div class="container py-3 px-2 px-md-3" style="max-width:760px;">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<h5 class="mb-0 fw-bold text-dark">🏫 เพิ่มผู้ใช้โรงเรียน</h5>
		<a href="?name=admin&amp;file=tabainuserschool" class="btn btn-outline-secondary btn-sm">&larr; กลับทะเบียนโรงเรียน</a>
	</div>

	<form name="myform" method="post" action="?name=admin&amp;file=user_cpsch&amp;op=usersch_add&amp;action=add" enctype="multipart/form-data">
		<div class="card border-0 shadow-sm" style="border-radius:14px;overflow:hidden;">
			<div class="card-body p-3 p-md-4">
				<div class="text-center mb-4 pb-3 border-bottom">
					<div class="mb-2">
						<img id="mo-sch-logo-preview" src="images/crut.png" alt="ตัวอย่างรูปโรงเรียน" style="width:104px;height:104px;object-fit:contain;border-radius:14px;border:1px solid #e2e8f0;background:#fff;padding:6px;">
					</div>
					<label class="btn btn-outline-primary btn-sm fw-semibold" style="cursor:pointer;">
						📷 เลือกรูป / โลโก้โรงเรียน
						<input type="file" name="SCHOOL_LOGO" accept=".jpg,.jpeg,.png,.gif" class="d-none" onchange="moPreviewSchLogo(this)">
					</label>
					<div class="text-muted small mt-1">รองรับไฟล์ .jpg, .png, .gif</div>
				</div>

				<div class="row g-3">
					<div class="col-12 col-md-6">
						<label class="form-label fw-semibold small">ชื่อผู้ใช้ <span class="text-danger">*</span></label>
						<input type="text" name="USERNAME" id="USERNAME" class="form-control" required placeholder="อักษรอังกฤษหรือเลขอารบิค">
					</div>
					<div class="col-12 col-md-6">
						<label class="form-label fw-semibold small">รหัสผ่าน <span class="text-danger">*</span></label>
						<input type="password" name="PASSWORD" id="PASSWORD" class="form-control" required>
					</div>
					<div class="col-12">
						<label class="form-label fw-semibold small">ชื่อโรงเรียน <span class="text-danger">*</span></label>
						<input type="text" name="NAME" id="NAME" class="form-control" required placeholder="เช่น โรงเรียนกาญจนานุเคราะห์">
					</div>
					<div class="col-12">
						<label class="form-label fw-semibold small">เลขที่หนังสือตั้งต้น <span class="text-muted fw-normal">(ขึ้นรอในหน้าส่งหนังสือถึงสำนักงานและส่งหนังสือถึงโรงเรียน)</span></label>
						<input type="text" name="BOOK_PREFIX" id="BOOK_PREFIX" class="form-control" maxlength="50" placeholder="เช่น ศธ 04292.01/">
					</div>
					<div class="col-12 col-md-6">
						<label class="form-label fw-semibold small">หน่วย / อำเภอ</label>
						<select name="ADDRESS" class="form-select">
							<option value="">-- เลือก --</option>
							<?php foreach ($amps as $a): ?>
								<option value="<?= intval($a['id']) ?>"><?= htmlspecialchars((string)$a['category_name'], ENT_QUOTES, 'UTF-8') ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="col-12 col-md-6">
						<label class="form-label fw-semibold small">สังกัด</label>
						<select name="RADAB" class="form-select">
							<option value="">-- เลือก --</option>
							<?php foreach ($radabs as $rb): ?>
								<option value="<?= intval($rb['id']) ?>"><?= htmlspecialchars((string)$rb['category_name'], ENT_QUOTES, 'UTF-8') ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="col-12 col-md-6">
						<label class="form-label fw-semibold small">อีเมล</label>
						<input type="text" name="EMAIL" id="EMAIL" class="form-control">
					</div>
					<div class="col-12 col-md-6">
						<label class="form-label fw-semibold small">Level</label>
						<select name="LEVEL" id="LEVEL" class="form-select">
							<?php foreach ($groups as $g): ?>
								<option value="<?= intval($g['id']) ?>"><?= htmlspecialchars((string)$g['name'], ENT_QUOTES, 'UTF-8') ?></option>
							<?php endforeach; ?>
						</select>
					</div>
				</div>

				<div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
					<a href="?name=admin&amp;file=tabainuserschool" class="btn btn-outline-secondary px-4">ยกเลิก</a>
					<button type="submit" class="btn btn-primary fw-semibold px-4">💾 เพิ่มสมาชิกโรงเรียน</button>
				</div>
			</div>
		</div>
	</form>
</div>
<script>
function moPreviewSchLogo(inp) {
	if (!inp.files || !inp.files[0]) return;
	var reader = new FileReader();
	reader.onload = function (e) {
		var img = document.getElementById('mo-sch-logo-preview');
		if (img) img.src = e.target.result;
	};
	reader.readAsDataURL(inp.files[0]);
}
</script>
		<?php
	} else {
		echo $PermissionFalse;
	}
} elseif ($op === 'minepass_edit' && $action === 'edit') {
	if (CheckLevel($_SESSION['admin_user'], $op)) {
		$sch_id = intval($_GET['id'] ?? 0);
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		mo_usersch_ensure_book_prefix_col($db);
		$q_old = $db->select_query("SELECT * FROM " . TB_usersch . " WHERE id='{$sch_id}' LIMIT 1");
		$old_row = $q_old ? $db->fetch($q_old) : false;

		$u_val = trim((string)($_POST['USERNAME'] ?? ''));
		$n_val = trim((string)($_POST['NAME'] ?? ''));

		if ($sch_id <= 0 || $u_val === '' || $n_val === '') {
			$db->closedb();
			echo '<div class="container py-5 text-center" style="max-width:480px;"><div class="alert alert-warning">กรุณากรอกชื่อผู้ใช้และชื่อโรงเรียนให้ครบถ้วน</div><a href="javascript:history.back();" class="btn btn-outline-secondary btn-sm">&larr; กลับไปแก้ไข</a></div>';
		} else {
			$new_pass = !empty($_POST['PASSWORD']) ? md5((string)$_POST['PASSWORD']) : (string)($_POST['oldpass'] ?? ($old_row['password'] ?? ''));
			$old_logo = trim((string)($old_row['logo'] ?? ''));
			$new_logo = mo_usersch_handle_logo_upload($sch_id, $old_logo);

			$db->update_db(TB_usersch, array(
				"username"    => $u_val,
				"password"    => $new_pass,
				"name"        => $n_val,
				"radab"       => (string)($_POST['RADAB'] ?? ''),
				"email"       => trim((string)($_POST['EMAIL'] ?? '')),
				"level"       => (string)($_POST['LEVEL'] ?? '3'),
				"address"     => (string)($_POST['ADDRESS'] ?? ''),
				"status"      => (string)($_POST['STATUS'] ?? '1'),
				"logo"        => $new_logo,
				"book_prefix" => trim((string)($_POST['BOOK_PREFIX'] ?? '')),
				"update_date" => (string)TIMESTAMP,
			), " id='{$sch_id}' ");
			$db->closedb();
			?>
			<div class="container py-5 text-center" style="max-width:480px;">
				<div class="card border-0 shadow-sm p-4" style="border-radius:14px;">
					<div class="mb-2" style="font-size:2.2rem;">✅</div>
					<h5 class="fw-bold text-success mb-2">แก้ไขข้อมูลโรงเรียนเรียบร้อยแล้ว</h5>
					<div class="text-muted small mb-3">กำลังกลับไปยังหน้าทะเบียนผู้ใช้โรงเรียน...</div>
					<a href="?name=admin&amp;file=tabainuserschool" class="btn btn-outline-primary btn-sm px-4">กลับทะเบียนโรงเรียน</a>
				</div>
			</div>
			<meta http-equiv="refresh" content="1;url=?name=admin&file=tabainuserschool">
			<?php
		}
	} else {
		echo $PermissionFalse;
	}
} elseif ($op === 'minepass_edit') {
	if (CheckLevel($_SESSION['admin_user'], $op)) {
		$sch_id = intval($_GET['id'] ?? 0);
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		mo_usersch_ensure_book_prefix_col($db);
		$q_sch = $db->select_query("SELECT * FROM " . TB_usersch . " WHERE id='{$sch_id}' LIMIT 1");
		$arr['usersch'] = $q_sch ? $db->fetch($q_sch) : false;

		$amps = array();
		$q1 = $db->select_query("SELECT * FROM " . TB_AMP_CAT . " ORDER BY id");
		while ($q1 && ($r = $db->fetch($q1))) $amps[] = $r;
		$radabs = array();
		$q2 = $db->select_query("SELECT * FROM " . TB_RADAB_CAT . " ORDER BY id");
		while ($q2 && ($r = $db->fetch($q2))) $radabs[] = $r;
		$groups = array();
		$q3 = $db->select_query("SELECT * FROM " . TB_ADMIN_GROUP . " WHERE id='3' OR id='4' ORDER BY id");
		while ($q3 && ($r = $db->fetch($q3))) $groups[] = $r;
		$db->closedb();

		$cur_logo = trim((string)($arr['usersch']['logo'] ?? ''));
		$logo_src = ($cur_logo !== '' && is_file('images/school_logo/' . $cur_logo)) ? ('images/school_logo/' . $cur_logo) : '';
		?>
<div class="container py-3 px-2 px-md-3" style="max-width:760px;">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<h5 class="mb-0 fw-bold text-dark">🏫 แก้ไขข้อมูลโรงเรียน</h5>
		<a href="?name=admin&amp;file=tabainuserschool" class="btn btn-outline-secondary btn-sm">&larr; กลับทะเบียนโรงเรียน</a>
	</div>

	<?php if (empty($arr['usersch'])): ?>
		<div class="alert alert-warning text-center">ไม่พบข้อมูลโรงเรียนที่ระบุ</div>
	<?php else: ?>
		<form method="post" action="?name=admin&amp;file=user_cpsch&amp;op=minepass_edit&amp;action=edit&amp;id=<?= intval($arr['usersch']['id']) ?>" enctype="multipart/form-data">
			<input type="hidden" name="STATUS" value="<?= htmlspecialchars((string)($arr['usersch']['status'] ?? '1'), ENT_QUOTES, 'UTF-8') ?>">
			<input type="hidden" name="oldpass" value="<?= htmlspecialchars((string)($arr['usersch']['password'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">

			<div class="card border-0 shadow-sm" style="border-radius:14px;overflow:hidden;">
				<div class="card-body p-3 p-md-4">
					<!-- รูป/โลโก้โรงเรียน -->
					<div class="text-center mb-4 pb-3 border-bottom">
						<div class="mb-2">
							<?php if ($logo_src !== ''): ?>
								<img id="mo-sch-logo-preview" src="<?= htmlspecialchars($logo_src, ENT_QUOTES, 'UTF-8') ?>" alt="รูปโรงเรียน" style="width:110px;height:110px;object-fit:contain;border-radius:14px;border:1px solid #e2e8f0;background:#fff;padding:6px;box-shadow:0 2px 8px rgba(15,23,42,0.06);">
							<?php else: ?>
								<div id="mo-sch-logo-placeholder" class="d-inline-flex align-items-center justify-content-center rounded-circle bg-light border" style="width:104px;height:104px;font-size:2.4rem;">🏫</div>
								<img id="mo-sch-logo-preview" src="" alt="รูปโรงเรียน" class="d-none" style="width:110px;height:110px;object-fit:contain;border-radius:14px;border:1px solid #e2e8f0;background:#fff;padding:6px;box-shadow:0 2px 8px rgba(15,23,42,0.06);">
							<?php endif; ?>
						</div>
						<div class="d-flex flex-wrap justify-content-center align-items-center gap-2">
							<label class="btn btn-outline-primary btn-sm fw-semibold mb-0" style="cursor:pointer;">
								📷 <?= $logo_src !== '' ? 'เปลี่ยนรูป / โลโก้โรงเรียน' : 'เพิ่มรูป / โลโก้โรงเรียน' ?>
								<input type="file" name="SCHOOL_LOGO" accept=".jpg,.jpeg,.png,.gif" class="d-none" onchange="moPreviewSchLogo(this)">
							</label>
							<?php if ($logo_src !== ''): ?>
								<label class="form-check-label small text-danger d-inline-flex align-items-center gap-1" style="cursor:pointer;">
									<input type="checkbox" name="REMOVE_LOGO" value="1" class="form-check-input m-0">
									<span>ลบรูปเดิม</span>
								</label>
							<?php endif; ?>
						</div>
						<div class="text-muted small mt-1">รองรับไฟล์ .jpg, .png, .gif — จะแสดงใต้คำว่า "ยินดีต้อนรับโรงเรียน" หน้าแรก</div>
					</div>

					<div class="row g-3">
						<div class="col-12 col-md-6">
							<label class="form-label fw-semibold small">ชื่อผู้ใช้ <span class="text-danger">*</span></label>
							<input name="USERNAME" type="text" id="USERNAME" class="form-control" value="<?= htmlspecialchars((string)($arr['usersch']['username'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
						</div>
						<div class="col-12 col-md-6">
							<label class="form-label fw-semibold small">รหัสผ่านใหม่ <span class="text-muted fw-normal">(เว้นว่างถ้าไม่เปลี่ยน)</span></label>
							<input type="password" name="PASSWORD" id="PASSWORD" class="form-control" value="">
						</div>
						<div class="col-12">
							<label class="form-label fw-semibold small">ชื่อหน่วยงาน / โรงเรียน <span class="text-danger">*</span></label>
							<input name="NAME" type="text" id="NAME" class="form-control" value="<?= htmlspecialchars((string)($arr['usersch']['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
						</div>
						<div class="col-12">
							<label class="form-label fw-semibold small">เลขที่หนังสือตั้งต้น <span class="text-muted fw-normal">(ขึ้นรอในหน้าส่งหนังสือถึงสำนักงานและส่งหนังสือถึงโรงเรียน)</span></label>
							<input name="BOOK_PREFIX" type="text" id="BOOK_PREFIX" class="form-control" maxlength="50" placeholder="เช่น ศธ 04292.01/" value="<?= htmlspecialchars((string)($arr['usersch']['book_prefix'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
						</div>
						<div class="col-12 col-md-6">
							<label class="form-label fw-semibold small">หน่วย / อำเภอ</label>
							<select name="ADDRESS" class="form-select">
								<option value="">-- เลือก --</option>
								<?php foreach ($amps as $a): ?>
									<option value="<?= intval($a['id']) ?>" <?= ((string)$a['id'] === (string)($arr['usersch']['address'] ?? '')) ? 'selected' : '' ?>>
										<?= htmlspecialchars((string)$a['category_name'], ENT_QUOTES, 'UTF-8') ?>
									</option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="col-12 col-md-6">
							<label class="form-label fw-semibold small">สังกัด</label>
							<select name="RADAB" class="form-select">
								<option value="">-- เลือก --</option>
								<?php foreach ($radabs as $rb): ?>
									<option value="<?= intval($rb['id']) ?>" <?= ((string)$rb['id'] === (string)($arr['usersch']['radab'] ?? '')) ? 'selected' : '' ?>>
										<?= htmlspecialchars((string)$rb['category_name'], ENT_QUOTES, 'UTF-8') ?>
									</option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="col-12 col-md-6">
							<label class="form-label fw-semibold small">อีเมล</label>
							<input name="EMAIL" type="text" id="EMAIL" class="form-control" value="<?= htmlspecialchars((string)($arr['usersch']['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
						</div>
						<div class="col-12 col-md-6">
							<label class="form-label fw-semibold small">Level</label>
							<select name="LEVEL" id="LEVEL" class="form-select">
								<option value="">-- เลือก --</option>
								<?php foreach ($groups as $g): ?>
									<option value="<?= intval($g['id']) ?>" <?= ((string)$g['id'] === (string)($arr['usersch']['level'] ?? '')) ? 'selected' : '' ?>>
										<?= htmlspecialchars((string)$g['name'], ENT_QUOTES, 'UTF-8') ?>
									</option>
								<?php endforeach; ?>
							</select>
						</div>
					</div>

					<div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
						<a href="?name=admin&amp;file=tabainuserschool" class="btn btn-outline-secondary px-4">ยกเลิก</a>
						<button type="submit" class="btn btn-primary fw-semibold px-4">💾 บันทึกการแก้ไข</button>
					</div>
				</div>
			</div>
		</form>
	<?php endif; ?>
</div>
<script>
function moPreviewSchLogo(inp) {
	if (!inp.files || !inp.files[0]) return;
	var reader = new FileReader();
	reader.onload = function (e) {
		var ph = document.getElementById('mo-sch-logo-placeholder');
		if (ph) ph.classList.add('d-none');
		var img = document.getElementById('mo-sch-logo-preview');
		if (img) {
			img.src = e.target.result;
			img.classList.remove('d-none');
		}
	};
	reader.readAsDataURL(inp.files[0]);
}
</script>
		<?php
	} else {
		echo $PermissionFalse;
	}
} else {
	echo '<meta http-equiv="refresh" content="0;url=?name=admin&file=tabainuserschool">';
}
?>
