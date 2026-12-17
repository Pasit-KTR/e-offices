<?php
mo_require_any_login();

function mo_tkk7_upload_file($field) {
	if (empty($_FILES[$field]['tmp_name']) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
		return '';
	}
	$orig_name = (string)($_FILES[$field]['name'] ?? '');
	$ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
	$allowed = array('pdf', 'doc', 'docx', 'xls', 'xlsx', 'zip', 'rar');
	if (!in_array($ext, $allowed, true)) {
		echo "<script>alert('กรุณาใช้ไฟล์ .pdf, .doc, .docx, .xls, .xlsx, .zip หรือ .rar เท่านั้น');history.back();</script>";
		exit();
	}
	$dir = rtrim((string)DATA_DIR, '/\\') . '/tkk7';
	if (!is_dir($dir)) {
		@mkdir($dir, 0775, true);
	}
	$new_name = (date('Y') + 543) . date('md_His') . '_' . mt_rand(1000, 9999) . '.' . $ext;
	if (@move_uploaded_file($_FILES[$field]['tmp_name'], $dir . '/' . $new_name) || @copy($_FILES[$field]['tmp_name'], $dir . '/' . $new_name)) {
		return $new_name;
	}
	return '';
}

$op     = (string)($_GET['op'] ?? '');
$action = (string)($_GET['action'] ?? '');

$__is_sch_acct = !empty($_SESSION['usersch_user']);
$__can_send_tkk7 = false;
$__cur_sch_row = array();
$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
if ($__is_sch_acct) {
	$__can_send_tkk7 = (bool)CheckLevelUsersch($_SESSION['usersch_user'], $op);
	$u_esc = mysql_real_escape_string((string)$_SESSION['usersch_user']);
	$__cur_sch_row = $db->fetch($db->select_query("SELECT * FROM " . TB_usersch . " WHERE username='{$u_esc}' LIMIT 1")) ?: array();
} elseif (!empty($_SESSION['user_user'])) {
	$u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
	$__u_row = $db->fetch($db->select_query("SELECT id, status, sangkad FROM " . TB_user . " WHERE username='{$u_esc}' LIMIT 1"));
	if ($__u_row && intval($__u_row['status'] ?? 0) === 4 && intval($__u_row['sangkad'] ?? 0) > 0) {
		$__can_send_tkk7 = true;
		$__cur_sch_row = $db->fetch($db->select_query("SELECT * FROM " . TB_usersch . " WHERE id='" . intval($__u_row['sangkad']) . "' LIMIT 1")) ?: array();
	}
}
$db->closedb();

if ($op === 'tkk7_add' && $action === 'add') {
	if ($__can_send_tkk7 && !empty($__cur_sch_row['id'])) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$cur_sch = $__cur_sch_row;
		$sch_id = intval($cur_sch['id'] ?? 0);

		$cat_ids = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['CATEGORY'] ?? array())), function($v) { return $v > 0; })));
		$topic_val  = trim((string)($_POST['TOPIC'] ?? ''));
		$tabain_val = trim((string)($_POST['TABAIN'] ?? ''));
		if ($tabain_val !== '') {
			$tabain_val = str_replace(
				array('๐', '๑', '๒', '๓', '๔', '๕', '๖', '๗', '๘', '๙'),
				array('0', '1', '2', '3', '4', '5', '6', '7', '8', '9'),
				$tabain_val
			);
			$tabain_val = preg_replace('/[oO](?=\d)/', '0', $tabain_val);
			$tabain_val = preg_replace('/(?<=\d)[oO]/', '0', $tabain_val);
		}
		$date_val   = trim((string)($_POST['DATE'] ?? ''));
		$__sch_book_prefix = trim((string)($cur_sch['book_prefix'] ?? ''));

		if ($__sch_book_prefix !== '' && $tabain_val === $__sch_book_prefix) {
			$db->closedb();
			echo "<script>alert('กรุณากรอกเลขที่หนังสือต่อท้ายให้ครบถ้วน');history.back();</script>";
			exit();
		}
		if (empty($cat_ids) || $topic_val === '' || $tabain_val === '' || $date_val === '') {
			$db->closedb();
			echo "<script>alert('กรุณากรอกข้อมูลและเลือกโรงเรียนปลายทางอย่างน้อย 1 แห่ง');history.back();</script>";
			exit();
		}

		$f1 = mo_tkk7_upload_file('files1');
		$f2 = mo_tkk7_upload_file('files2');
		$f3 = mo_tkk7_upload_file('files3');
		$f4 = mo_tkk7_upload_file('files4');

		$db->add_db(TB_TKK7, array(
			"category"       => ',' . implode(',', $cat_ids) . ',',
			"year"           => trim((string)($_POST['YEAR'] ?? (date('Y') + 543))),
			"praphet"        => trim((string)($_POST['PRAPHET'] ?? '1')),
			"tabain"         => $tabain_val,
			"topic"          => $topic_val,
			"date"           => $date_val,
			"posted"         => (string)$sch_id,
			"post_date"      => (string)TIMESTAMP,
			"update_date"    => (string)TIMESTAMP,
			"enable_comment" => "1",
			"full_text"      => $f1,
			"full_texts"     => $f2,
			"full_textu"     => $f3,
			"full_texto"     => $f4,
		));
		$db->closedb();
		?>
		<div class="container py-5 text-center" style="max-width:500px;">
			<div class="card border-0 shadow-sm p-4" style="border-radius:14px;">
				<div class="mb-2" style="font-size:2.4rem;">✅</div>
				<h5 class="fw-bold text-success mb-2">ส่งหนังสือถึงโรงเรียนเรียบร้อยแล้ว</h5>
				<div class="text-muted small mb-3">ส่งถึงโรงเรียนปลายทางจำนวน <strong><?= count($cat_ids) ?></strong> แห่ง กำลังนำทาง...</div>
				<a href="?name=tkk7&amp;file=<?= $__is_sch_acct ? 'tabain' : 'tabainod' ?>&amp;category=<?= $sch_id ?>" class="btn btn-outline-primary btn-sm px-4">ดูทะเบียนส่งหนังสือถึงโรงเรียน</a>
			</div>
		</div>
		<meta http-equiv="refresh" content="1;url=?name=tkk7&file=<?= $__is_sch_acct ? 'index2' : 'tabainod' ?>&category=<?= $sch_id ?>">
		<?php
	} else {
		echo $PermissionFalse;
	}
} elseif ($op === 'tkk7_add') {
	if ($__can_send_tkk7 && !empty($__cur_sch_row['id'])) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$cur_sch  = $__cur_sch_row;
		$sch_id   = intval($cur_sch['id'] ?? 0);
		$sch_name = trim((string)($cur_sch['name'] ?? ''));

		$yr_row = $db->fetch($db->select_query("SELECT name FROM " . TB_YEARS_CAT . " ORDER BY id DESC LIMIT 1")) ?: array();
		$year_name = (string)($yr_row['name'] ?? (date('Y') + 543));

		// จัดกลุ่มโรงเรียนตาม TB_AMP_CAT และเรียงตามลำดับ tabainuserschool
		$amps = array();
		$qa = $db->select_query("SELECT id, level, category_name FROM " . TB_AMP_CAT . " ORDER BY id ASC");
		while ($qa && ($ar = $db->fetch($qa))) $amps[] = $ar;

		$sch_order_sql = function_exists('mo_school_order_sql') ? mo_school_order_sql() : 'name ASC, id ASC';
		$by_lvl = array();
		$qs = $db->select_query("SELECT id, name, address FROM " . TB_usersch . " WHERE status='1' AND id!='{$sch_id}' ORDER BY {$sch_order_sql}");
		$total_schools = 0;
		while ($qs && ($sr = $db->fetch($qs))) {
			$lvl = trim((string)($sr['address'] ?? ''));
			$by_lvl[$lvl][] = array(
				'id'   => intval($sr['id']),
				'name' => trim((string)($sr['name'] ?? '')),
			);
			$total_schools++;
		}

		$schoolGroups = array();
		$usedLevels = array();
		foreach ($amps as $a) {
			$lvl = trim((string)($a['level'] ?? ''));
			$usedLevels[$lvl] = true;
			$list = $by_lvl[$lvl] ?? array();
			if (empty($list)) continue;
			$schoolGroups[] = array(
				'name'    => trim((string)($a['category_name'] ?? '')),
				'schools' => $list,
			);
		}
		$otherSchools = array();
		foreach ($by_lvl as $lvl => $list) {
			if (!isset($usedLevels[$lvl])) {
				foreach ($list as $it) $otherSchools[] = $it;
			}
		}
		if (!empty($otherSchools)) {
			$schoolGroups[] = array(
				'name'    => 'โรงเรียนในสังกัดอื่น ๆ',
				'schools' => $otherSchools,
			);
		}
		$db->closedb();

		$today = !empty($_GET['dates']) ? trim((string)$_GET['dates']) : date('Y-m-d');
		$__book_prefix = trim((string)($cur_sch['book_prefix'] ?? ''));
		$priorities = array('1' => 'ปกติ', '2' => 'ด่วน', '3' => 'ด่วนมาก', '4' => 'ด่วนที่สุด');
		?>
<style>
.mo-tkk7-pill {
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
.mo-tkk7-pill:hover { border-color: #93c5fd; background: #f8fafc; }
.mo-tkk7-pill.is-active {
	border-color: var(--mo-primary, #0b5cad);
	background: var(--mo-primary-soft, #eff6ff);
	color: var(--mo-primary-dark, #073f78);
	box-shadow: 0 0 0 2px rgba(11, 92, 173, 0.14);
}
</style>

<div class="container-md py-3 px-2 px-md-3" style="max-width:860px;">
	<form name="myform" id="myform" method="post" action="?name=tkk7&amp;file=addschoolska&amp;op=tkk7_add&amp;action=add" enctype="multipart/form-data" onsubmit="return moTkk7Validate();">
		<input type="hidden" name="YEAR" value="<?= htmlspecialchars($year_name, ENT_QUOTES, 'UTF-8') ?>">
		<input type="hidden" name="POSTED" value="<?= $sch_id ?>">

		<div class="card border-0 shadow-sm" style="border-radius:14px;overflow:hidden;">
			<div class="card-header bg-light border-bottom py-3 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
				<div>
					<h5 class="mb-0 fw-bold text-dark">📤 ส่งหนังสือถึงโรงเรียน</h5>
					<div class="text-muted small">ปี พ.ศ. <?= htmlspecialchars($year_name, ENT_QUOTES, 'UTF-8') ?> — จาก: <?= htmlspecialchars($sch_name, ENT_QUOTES, 'UTF-8') ?></div>
				</div>
				<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
			</div>

			<div class="card-body p-3 p-md-4">
				<!-- ⚡ ชั้นความเร็ว -->
				<div class="mb-3">
					<label class="form-label fw-semibold small text-secondary mb-2">⚡ ประเภท / ชั้นความเร็ว</label>
					<div class="row g-2">
						<?php foreach ($priorities as $pv => $plbl): ?>
						<div class="col-6 col-sm-3">
							<label class="mo-tkk7-pill <?= $pv === '1' ? 'is-active' : '' ?>" for="tkk7_pr_<?= $pv ?>">
								<input type="radio" class="form-check-input m-0 mo-tkk7-pr-radio" name="PRAPHET" id="tkk7_pr_<?= $pv ?>" value="<?= $pv ?>" <?= $pv === '1' ? 'checked' : '' ?> onchange="moTkk7PrHighlight()">
								<img src="myoffice/<?= $pv ?>.png" width="18" height="18" alt="">
								<span><?= htmlspecialchars($plbl, ENT_QUOTES, 'UTF-8') ?></span>
							</label>
						</div>
						<?php endforeach; ?>
					</div>
				</div>

				<!-- เลขหนังสือ + ลงวันที่ -->
				<div class="row g-3 mb-3">
					<div class="col-12 col-md-7">
						<label for="mo-tkk7-tabain" class="form-label fw-semibold small text-secondary">เลขที่หนังสือ <span class="text-danger">*</span></label>
						<input type="text" id="mo-tkk7-tabain" name="TABAIN" class="form-control" value="<?= htmlspecialchars($__book_prefix, ENT_QUOTES, 'UTF-8') ?>" data-prefix="<?= htmlspecialchars($__book_prefix, ENT_QUOTES, 'UTF-8') ?>" placeholder="<?= $__book_prefix !== '' ? htmlspecialchars($__book_prefix . '...', ENT_QUOTES, 'UTF-8') : 'เช่น ศธ 04292.01/...' ?>" oninput="moTkk7SanitizeTabain(this)" required>
						<div id="mo-tkk7-tabain-thai-note" class="form-text text-primary small" style="display:none;">🔄 แปลงเลขไทยเป็นเลขอารบิกอัตโนมัติแล้ว</div>
					</div>
					<div class="col-12 col-md-5">
						<label for="mo-tkk7-date" class="form-label fw-semibold small text-secondary">ลงวันที่ <span class="text-danger">*</span></label>
						<input type="date" id="mo-tkk7-date" name="DATE" class="form-control" value="<?= htmlspecialchars($today, ENT_QUOTES, 'UTF-8') ?>" required>
					</div>
				</div>

				<!-- เรื่อง -->
				<div class="mb-3">
					<label for="mo-tkk7-topic" class="form-label fw-semibold small text-secondary">เรื่อง <span class="text-danger">*</span></label>
					<input type="text" id="mo-tkk7-topic" name="TOPIC" class="form-control" placeholder="ระบุชื่อเรื่องหนังสือราชการ..." required>
				</div>

				<!-- จากโรงเรียน -->
				<div class="mb-3">
					<label class="form-label fw-semibold small text-secondary">จากโรงเรียน</label>
					<input type="text" class="form-control bg-light" value="<?= htmlspecialchars($sch_name, ENT_QUOTES, 'UTF-8') ?>" readonly>
				</div>

				<!-- 🏫 เลือกโรงเรียนในสังกัด (แบบเดียวกับ tkk4/addtabain) -->
				<div class="mb-3 pt-2 border-top">
					<label class="form-label fw-semibold small text-secondary mb-2">🏢 ส่งถึง <span class="text-danger">*</span></label>
					<div class="border rounded-3 bg-light p-3">
						<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
							<span class="small fw-semibold text-primary">🏫 เลือกโรงเรียนในสังกัด</span>
							<div class="d-flex flex-wrap align-items-center gap-1">
								<span id="mo-tkk7-sch-count" class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 me-1">เลือกแล้ว 0 / <?= (int)$total_schools ?> แห่ง</span>
								<?php foreach ($schoolGroups as $gIdxTop => $grpTop): ?>
									<button type="button" class="btn btn-outline-success btn-sm py-0 px-2" onclick="moTkk7SelectGroup(<?= (int)$gIdxTop ?>, true)">เลือก <?= htmlspecialchars($grpTop['name'], ENT_QUOTES, 'UTF-8') ?> ทั้งหมด</button>
								<?php endforeach; ?>
								<button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" onclick="moTkk7SelectAll(true)">เลือกทั้งหมด</button>
								<button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" onclick="moTkk7SelectAll(false)">ล้างทั้งหมด</button>
							</div>
						</div>

						<div class="mb-2">
							<input type="search" id="mo-tkk7-sch-search" class="form-control form-control-sm" placeholder="🔍 ค้นหาชื่อโรงเรียน..." oninput="moTkk7FilterSchools(this.value)">
						</div>

						<?php if (empty($schoolGroups)): ?>
							<div class="text-muted small py-2">ไม่พบรายชื่อโรงเรียนปลายทาง</div>
						<?php else: ?>
							<div class="d-flex flex-column gap-2" style="max-height:320px;overflow-y:auto;">
								<?php foreach ($schoolGroups as $gIdx => $grp): ?>
									<div class="rounded-3 border bg-white p-2 px-3 mo-tkk7-sch-group" data-group-idx="<?= (int)$gIdx ?>">
										<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-2 mb-2 border-bottom">
											<span class="small fw-bold text-dark">
												<?= htmlspecialchars($grp['name'], ENT_QUOTES, 'UTF-8') ?>
												<span class="badge bg-secondary bg-opacity-10 text-secondary ms-1"><?= count($grp['schools']) ?> แห่ง</span>
											</span>
											<div class="d-flex gap-1">
												<button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" style="font-size:.75rem;" onclick="moTkk7SelectGroup(<?= (int)$gIdx ?>, true)">เลือกทั้งกลุ่ม</button>
												<button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size:.75rem;" onclick="moTkk7SelectGroup(<?= (int)$gIdx ?>, false)">ล้าง</button>
											</div>
										</div>
										<div class="row g-2">
											<?php foreach ($grp['schools'] as $sch): $sid = (int)$sch['id']; ?>
												<div class="col-12 col-sm-6 mo-tkk7-sch-item" data-name="<?= htmlspecialchars(mb_strtolower($sch['name'], 'UTF-8'), ENT_QUOTES, 'UTF-8') ?>">
													<label class="d-flex align-items-center gap-2 p-2 rounded border bg-light small m-0 h-100" style="cursor:pointer;">
														<input type="checkbox" class="form-check-input m-0 mo-tkk7-sch-cb" name="CATEGORY[]" value="<?= $sid ?>" onchange="moTkk7UpdateCount()">
														<span class="text-dark"><?= htmlspecialchars($sch['name'], ENT_QUOTES, 'UTF-8') ?></span>
													</label>
												</div>
											<?php endforeach; ?>
										</div>
									</div>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</div>
				</div>

				<!-- 📎 แนบไฟล์เอกสาร -->
				<div class="mb-3 pt-2 border-top">
					<label class="form-label fw-semibold small text-secondary mb-2">📎 แนบไฟล์เอกสาร (.pdf, .doc, .docx, .xls, .xlsx, .zip, .rar)</label>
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
						<a href="index.php" class="btn btn-outline-secondary w-100 px-4 py-2 fw-semibold" style="min-height:44px;">&larr; ยกเลิก</a>
					</div>
					<div class="col-6 col-md-auto">
						<button type="submit" class="btn btn-primary w-100 px-5 py-2 fw-semibold" style="min-height:44px;">📤 บันทึกส่งเอกสาร</button>
					</div>
				</div>
			</div>
		</div>
	</form>
</div>

<script>
function moTkk7PrHighlight() {
	document.querySelectorAll('.mo-tkk7-pr-radio').forEach(function(r) {
		var p = r.closest('.mo-tkk7-pill');
		if (p) p.classList.toggle('is-active', r.checked);
	});
}
function moTkk7UpdateCount() {
	var all = document.querySelectorAll('.mo-tkk7-sch-cb');
	var checked = 0;
	all.forEach(function(cb) { if (cb.checked) checked++; });
	var badge = document.getElementById('mo-tkk7-sch-count');
	if (badge) badge.textContent = 'เลือกแล้ว ' + checked + ' / ' + all.length + ' แห่ง';
}
function moTkk7SelectAll(flag) {
	document.querySelectorAll('.mo-tkk7-sch-cb').forEach(function(cb) {
		var item = cb.closest('.mo-tkk7-sch-item');
		if (!flag || !item || item.style.display !== 'none') {
			cb.checked = !!flag;
		}
	});
	moTkk7UpdateCount();
}
function moTkk7SelectGroup(gIdx, flag) {
	var grp = document.querySelector('.mo-tkk7-sch-group[data-group-idx="' + gIdx + '"]');
	if (!grp) return;
	grp.querySelectorAll('.mo-tkk7-sch-cb').forEach(function(cb) {
		var item = cb.closest('.mo-tkk7-sch-item');
		if (!flag || !item || item.style.display !== 'none') {
			cb.checked = !!flag;
		}
	});
	moTkk7UpdateCount();
}
function moTkk7FilterSchools(q) {
	var term = (q || '').trim().toLowerCase();
	document.querySelectorAll('.mo-tkk7-sch-group').forEach(function(grp) {
		var visible = 0;
		grp.querySelectorAll('.mo-tkk7-sch-item').forEach(function(item) {
			var nm = item.getAttribute('data-name') || '';
			var show = !term || nm.indexOf(term) !== -1;
			item.style.display = show ? '' : 'none';
			if (show) visible++;
		});
		grp.style.display = visible > 0 ? '' : 'none';
	});
}
function moTkk7ThaiToArabicDigits(str) {
	var s = String(str || '').replace(/[๐-๙]/g, function(ch) {
		return String(ch.charCodeAt(0) - 0x0E50);
	});
	return s.replace(/[oO](?=\d)/g, '0').replace(/(\d)[oO]/g, '$10');
}
function moTkk7SanitizeTabain(inp) {
	if (!inp || inp.readOnly) return;
	var orig = inp.value;
	var conv = moTkk7ThaiToArabicDigits(orig);
	if (conv !== orig) {
		var start = inp.selectionStart;
		var end = inp.selectionEnd;
		inp.value = conv;
		if (typeof start === 'number' && typeof end === 'number') {
			try { inp.setSelectionRange(start, end); } catch (e) {}
		}
		var note = document.getElementById('mo-tkk7-tabain-thai-note');
		if (note) {
			note.style.display = '';
			clearTimeout(inp._thaiNoteTimer);
			inp._thaiNoteTimer = setTimeout(function() {
				note.style.display = 'none';
			}, 3000);
		}
	}
}
function moTkk7Validate() {
	var tabInp = document.getElementById('mo-tkk7-tabain');
	if (tabInp) {
		if (!tabInp.readOnly) {
			tabInp.value = moTkk7ThaiToArabicDigits(tabInp.value);
		}
		var tabVal = tabInp.value.trim();
		var tabPrefix = (tabInp.getAttribute('data-prefix') || '').trim();
		if (!tabVal) {
			alert('กรุณาใส่เลขที่หนังสือ');
			tabInp.focus();
			return false;
		}
		if (tabPrefix !== '' && tabVal === tabPrefix) {
			alert('กรุณากรอกเลขที่หนังสือต่อท้าย');
			tabInp.focus();
			try { var len = tabInp.value.length; tabInp.setSelectionRange(len, len); } catch (e) {}
			return false;
		}
	}
	if (!document.querySelector('.mo-tkk7-sch-cb:checked')) {
		alert('กรุณาเลือกโรงเรียนปลายทางอย่างน้อย 1 แห่ง');
		return false;
	}
	return true;
}
</script>
		<?php
	} else {
		echo $PermissionFalse;
	}
} elseif ($op === 'tkk7_del' && $action === 'multidel') {
	if (CheckLevelUsersch($_SESSION['usersch_user'], $op)) {
		foreach ((array)($_POST['list'] ?? array()) as $value) {
			$vid = intval($value);
			$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
			$res['tkk7'] = $db->select_query("SELECT * FROM " . TB_TKK7 . " WHERE id='{$vid}'");
			$arr['tkk7'] = $db->fetch($res['tkk7']);
			$db->del(TB_TKK7, " id='{$vid}' ");
			if (!empty($arr['tkk7']['post_date'])) {
				@unlink("tkk7data/" . $arr['tkk7']['post_date'] . ".txt");
				@unlink("tkk7icon/" . $arr['tkk7']['post_date'] . ".jpg");
			}
			if (!empty($arr['tkk7']['full_text'])) @unlink("tkk7/" . $arr['tkk7']['full_text']);
			$db->closedb();
		}
		echo '<div class="container py-4 text-center"><div class="alert alert-success">ได้ทำการลบเรียบร้อยแล้ว</div><meta http-equiv="refresh" content="1;url=?name=tkk7&file=index2&category=1"></div>';
	} else {
		echo $PermissionFalse;
	}
} elseif ($op === 'tkk7_del') {
	if (CheckLevelUsersch($_SESSION['usersch_user'], $op)) {
		$vid = intval($_GET['id'] ?? 0);
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$res['tkk7'] = $db->select_query("SELECT * FROM " . TB_TKK7 . " WHERE id='{$vid}'");
		$arr['tkk7'] = $db->fetch($res['tkk7']);
		$db->del(TB_TKK7, " id='{$vid}' ");
		if (!empty($arr['tkk7']['post_date'])) {
			@unlink("tkk7data/" . $arr['tkk7']['post_date'] . ".txt");
			@unlink("tkk7icon/" . $arr['tkk7']['post_date'] . ".jpg");
		}
		if (!empty($arr['tkk7']['full_text'])) @unlink("tkk7/" . $arr['tkk7']['full_text']);
		$db->closedb();
		echo '<div class="container py-4 text-center"><div class="alert alert-success">ได้ทำการลบเรียบร้อยแล้ว</div><meta http-equiv="refresh" content="1;url=?name=tkk7&file=index"></div>';
	} else {
		echo $PermissionFalse;
	}
}
?>
