<?php
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);

if (!function_exists('mo_admin_save_user_photo')) {
	function mo_admin_save_user_photo($file_arr, $uid, $target_type = 'profile') {
		$uid = intval($uid);
		if ($uid <= 0 || empty($file_arr['tmp_name']) || !is_uploaded_file($file_arr['tmp_name'])) {
			return array('ok' => false, 'skipped' => true);
		}
		if (function_exists('mo_sec_validate_image_upload')) {
			$v = mo_sec_validate_image_upload($file_arr, (string)($_SESSION['admin_user'] ?? 'admin'));
			if (empty($v['ok'])) {
				return array('ok' => false, 'error' => (string)($v['error'] ?? 'ไฟล์รูปภาพไม่ถูกต้อง'));
			}
		}
		$raw = @file_get_contents($file_arr['tmp_name']);
		$im = ($raw !== false && function_exists('imagecreatefromstring')) ? @imagecreatefromstring($raw) : false;

		if ($target_type === 'laysen') {
			if (function_exists('mo_tkk1_backfill_user_snapshots')) mo_tkk1_backfill_user_snapshots($uid);
			if (function_exists('mo_approval_backfill_user_snapshots')) mo_approval_backfill_user_snapshots($uid);
			if (function_exists('mo_comment_backfill_user_snapshots')) mo_comment_backfill_user_snapshots($uid);
if (function_exists('mo_doc_backfill_user_snapshots')) mo_doc_backfill_user_snapshots($uid);
			$dir = 'laysen';
			if (!is_dir($dir)) @mkdir($dir, 0755, true);
			$dest = $dir . '/' . $uid . '.jpg';
			if ($im) {
				$w = imagesx($im); $h = imagesy($im);
				$max_w = 240; $max_h = 120;
				$ratio = min(1, $max_w / max(1, $w), $max_h / max(1, $h));
				$nw = max(1, (int)round($w * $ratio));
				$nh = max(1, (int)round($h * $ratio));
				$canvas = imagecreatetruecolor($nw, $nh);
				$white = imagecolorallocate($canvas, 255, 255, 255);
				imagefill($canvas, 0, 0, $white);
				imagecopyresampled($canvas, $im, 0, 0, 0, 0, $nw, $nh, $w, $h);
				$ok = @imagejpeg($canvas, $dest, 90);
				imagedestroy($canvas);
				imagedestroy($im);
			} else {
				$ok = @move_uploaded_file($file_arr['tmp_name'], $dest);
			}
			if ($ok && function_exists('mo_sec_audit_log')) {
				mo_sec_audit_log('upload_laysen', (string)($_SESSION['admin_user'] ?? 'admin'), 'อัปโหลดลายเซ็นโรงเรียน ID ' . $uid, 'admin');
			}
			return array('ok' => (bool)$ok, 'error' => $ok ? '' : 'บันทึกรูปลายเซ็นไม่สำเร็จ');
		}

		// Profile photo -> usericon/<uid>.jpg
		$dir = 'usericon';
		if (!is_dir($dir)) @mkdir($dir, 0755, true);
		$dest = $dir . '/' . $uid . '.jpg';
		if ($im) {
			$w = imagesx($im); $h = imagesy($im);
			$max_w = 400; $max_h = 480;
			$ratio = min(1, $max_w / max(1, $w), $max_h / max(1, $h));
			$nw = max(1, (int)round($w * $ratio));
			$nh = max(1, (int)round($h * $ratio));
			$canvas = imagecreatetruecolor($nw, $nh);
			$white = imagecolorallocate($canvas, 255, 255, 255);
			imagefill($canvas, 0, 0, $white);
			imagecopyresampled($canvas, $im, 0, 0, 0, 0, $nw, $nh, $w, $h);
			$ok = @imagejpeg($canvas, $dest, 88);
			imagedestroy($canvas);
			imagedestroy($im);
		} else {
			$ok = @move_uploaded_file($file_arr['tmp_name'], $dest);
		}
		if ($ok && function_exists('mo_sec_audit_log')) {
			mo_sec_audit_log('upload_user_photo', (string)($_SESSION['admin_user'] ?? 'admin'), 'อัปโหลดรูปประจำตัวผู้ใช้โรงเรียน ID ' . $uid, 'admin');
		}
		return array('ok' => (bool)$ok, 'pic_val' => (string)$uid, 'error' => $ok ? '' : 'บันทึกรูปประจำตัวไม่สำเร็จ');
	}
}

$op = trim((string)($_GET['op'] ?? ''));
$action = trim((string)($_GET['action'] ?? ''));
$search_q = trim((string)($_REQUEST['search'] ?? ''));
?>
<script type="text/javascript">
function autoTab2(obj, typeCheck) {
	if (typeCheck == 1) {
		var pattern = "__-____-____";
		var pattern_ex = "-";
		var returnText = "";
		var obj_l = obj.value.length;
		var obj_l2 = obj_l - 1;
		for (var i = 0; i < pattern.length; i++) {
			if (obj_l2 == i && pattern.charAt(i + 1) == pattern_ex) {
				returnText += obj.value + pattern_ex;
				obj.value = returnText;
			}
		}
		if (obj_l >= pattern.length) {
			obj.value = obj.value.substr(0, pattern.length);
		}
	}
}
function moPreviewImg(input, imgId) {
	if (!input || !input.files || !input.files[0]) return;
	var file = input.files[0];
	var el = document.getElementById(imgId);
	var isSign = (input.name === 'LAYSEN_PIC');
	var maxW = isSign ? 600 : 800;
	var maxH = isSign ? 400 : 960;
	var reader = new FileReader();
	reader.onload = function (e) {
		if (el) {
			el.src = e.target.result;
			el.style.display = '';
		}
		// ย่อขนาดภาพอัตโนมัติฝั่งเบราว์เซอร์เมื่อไฟล์ใหญ่ (> 500 KB) เพื่อไม่ให้เกิน post_max_size
		if (file.size > 512000 && typeof DataTransfer === 'function' && typeof File === 'function') {
			var img = new Image();
			img.onload = function () {
				var ratio = Math.min(1, maxW / Math.max(1, img.width), maxH / Math.max(1, img.height));
				var w = Math.max(1, Math.round(img.width * ratio));
				var h = Math.max(1, Math.round(img.height * ratio));
				var cv = document.createElement('canvas');
				cv.width = w;
				cv.height = h;
				var ctx = cv.getContext('2d');
				if (!ctx) return;
				ctx.fillStyle = '#ffffff';
				ctx.fillRect(0, 0, w, h);
				ctx.drawImage(img, 0, 0, w, h);
				cv.toBlob(function (blob) {
					if (!blob || blob.size >= file.size) return;
					try {
						var outFile = new File([blob], (isSign ? 'laysen' : 'profile') + '.jpg', { type: 'image/jpeg' });
						var dt = new DataTransfer();
						dt.items.add(outFile);
						input.files = dt.files;
					} catch (err) {}
				}, 'image/jpeg', 0.88);
			};
			img.src = e.target.result;
		}
	};
	reader.readAsDataURL(file);
}
function moSyncSchoolName(sel) {
	var schSel = document.getElementById('SCHOOL');
	if (!sel || !schSel) return;
	var txt = sel.options[sel.selectedIndex] ? sel.options[sel.selectedIndex].text.trim() : '';
	if (!txt) return;
	for (var i = 0; i < schSel.options.length; i++) {
		if (schSel.options[i].value === txt) {
			schSel.selectedIndex = i;
			break;
		}
	}
}
</script>

<div class="container-fluid px-0">
<?php
// =========================================================================
// 1) แสดงรายชื่อผู้ใช้ระดับโรงเรียน (op == "")
// =========================================================================
if ($op === "") {
	$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
	$search_esc = mysql_real_escape_string($search_q);
	$where_sql = "level='3' AND status='4'";
	if ($search_q !== '') {
		$where_sql .= " AND (category_name LIKE '%{$search_esc}%' OR username LIKE '%{$search_esc}%' OR school LIKE '%{$search_esc}%')";
	}

	$limit = 100;
	$SUMPAGE = intval($db->num_rows(TB_user, "id", $where_sql));
	$page = max(1, intval($_GET['page'] ?? 1));
	$totalpage = $SUMPAGE > 0 ? (int)ceil($SUMPAGE / $limit) : 1;
	if ($page > $totalpage) $page = $totalpage;
	$goto = ($page - 1) * $limit;

	$res['user'] = $db->select_query("SELECT * FROM " . TB_user . " WHERE {$where_sql} ORDER BY school ASC, id ASC LIMIT {$goto}, {$limit}");
	$rows = array();
	while ($res['user'] && ($r = $db->fetch($res['user']))) {
		$rows[] = $r;
	}
	$db->closedb();
	$base_url = '?name=admin&file=user_cp_school' . ($search_q !== '' ? '&search=' . urlencode($search_q) : '');
	?>
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">
				🏫 จัดการผู้ใช้ระดับโรงเรียน
				<span class="badge rounded-pill text-bg-primary align-middle ms-1"><?= number_format($SUMPAGE) ?></span>
			</h4>
			<div class="text-muted small">รายชื่อผู้บริหารสถานศึกษาและผู้ใช้ระดับโรงเรียนที่เปิดใช้งานอยู่</div>
		</div>
		<div class="d-flex flex-wrap gap-2">
			<a href="?name=admin&amp;file=main" class="btn btn-outline-secondary btn-sm">&larr; หน้าหลักผู้ดูแลระบบ</a>
			<a href="?name=admin&amp;file=user_cp_school&amp;op=user_add" class="btn btn-outline-primary btn-sm">+ เพิ่มผู้ใช้ใหม่</a>
			<a href="?name=admin&amp;file=user_laysenschool" class="btn btn-outline-secondary btn-sm">จัดการลายเซ็น</a>
			<a href="?name=admin&amp;file=user_cp_schooladeet" class="btn btn-outline-secondary btn-sm">ผู้ใช้ในอดีต</a>
		</div>
	</div>

	<div class="card border-0 shadow-sm mb-3">
		<div class="card-body py-3">
			<form name="form3" method="post" action="?name=admin&file=user_cp_school" class="row g-2 align-items-center">
				<div class="col-12 col-md-auto">
					<label for="search" class="col-form-label fw-semibold text-secondary small mb-0">🔍 ค้นหาชื่อ / ชื่อผู้ใช้ / โรงเรียน</label>
				</div>
				<div class="col-12 col-md">
					<div class="input-group input-group-sm">
						<input name="search" type="text" id="search" class="form-control" placeholder="พิมพ์ชื่อ-สกุล ชื่อผู้ใช้ หรือชื่อโรงเรียน..." value="<?= htmlspecialchars($search_q, ENT_QUOTES, 'UTF-8') ?>">
						<button type="submit" name="Submit2" class="btn btn-outline-primary px-3 fw-semibold">ค้นหา</button>
						<?php if ($search_q !== ''): ?>
							<a href="?name=admin&file=user_cp_school" class="btn btn-outline-secondary">ล้างค่า</a>
						<?php endif; ?>
					</div>
				</div>
			</form>
		</div>
	</div>

	<div class="card border-0 shadow-sm">
		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0">
				<thead class="table-light border-bottom">
					<tr class="text-secondary small">
						<th class="text-center" style="width:54px;">ที่</th>
						<th class="text-center" style="width:62px;">รูป</th>
						<th style="width:140px;">ชื่อผู้ใช้</th>
						<th>ชื่อ - นามสกุล</th>
						<th>ตำแหน่ง</th>
						<th>โรงเรียน</th>
						<th class="text-center" style="width:215px;">จัดการ</th>
					</tr>
				</thead>
				<tbody>
				<?php if (empty($rows)): ?>
					<tr>
						<td colspan="7" class="text-center text-muted py-5">ไม่พบรายชื่อผู้ใช้ระดับโรงเรียน</td>
					</tr>
				<?php else: ?>
					<?php $i = $goto + 1; foreach ($rows as $u):
						$uid = intval($u['id']);
						$pic_file = !empty($u['pic']) ? ('usericon/' . basename((string)$u['pic']) . '.jpg') : '';
						$has_pic = ($pic_file !== '' && is_file($pic_file));
						$pic_src = $has_pic ? ($pic_file . '?v=' . @filemtime($pic_file)) : 'usericon/user.jpg';
					?>
						<tr>
							<td class="text-center text-muted small"><?= $i ?></td>
							<td class="text-center">
								<img src="<?= htmlspecialchars($pic_src, ENT_QUOTES, 'UTF-8') ?>" alt="" width="38" height="44" class="rounded border object-fit-cover" style="object-fit:cover;">
							</td>
							<td class="small"><code><?= htmlspecialchars((string)$u['username'], ENT_QUOTES, 'UTF-8') ?></code></td>
							<td class="fw-semibold text-dark"><?= htmlspecialchars((string)$u['category_name'], ENT_QUOTES, 'UTF-8') ?></td>
							<td class="small text-secondary"><?= htmlspecialchars((string)$u['posit'], ENT_QUOTES, 'UTF-8') ?></td>
							<td class="small"><?= htmlspecialchars((string)$u['school'], ENT_QUOTES, 'UTF-8') ?></td>
							<td class="text-center text-nowrap">
								<div class="d-inline-flex gap-1 align-items-center">
									<a href="?name=admin&amp;file=user_cp_school&amp;op=minepass_edit&amp;id=<?= $uid ?>" class="btn btn-outline-primary btn-sm py-0 px-2 fw-semibold">แก้ไข</a>
									<a href="javascript:NewWindow('popup2.php?name=admin&file=signaturesch&op=minepass_edit&showedit=<?= $uid ?>','acepopup','860','760','center','front');" class="btn btn-outline-danger btn-sm py-0 px-2">✍️ ลายเซ็น</a>
									<?php if ((string)$u['status'] === '4'): ?>
										<form method="post" action="?name=admin&file=user_cpout2&op=minepass_edit&action=edit&id=<?= $uid ?>" enctype="multipart/form-data" class="d-inline m-0" onsubmit="return confirm('ยืนยันปิดการใช้งานบัญชี <?= htmlspecialchars((string)$u['category_name'], ENT_QUOTES, 'UTF-8') ?> ?');">
											<input type="hidden" name="WORKING" value="0">
											<input type="hidden" name="LEVEL" value="<?= htmlspecialchars((string)$u['level'], ENT_QUOTES, 'UTF-8') ?>">
											<input type="hidden" name="STATUS" value="2">
											<input type="hidden" name="PASSWORD" value="111111">
											<button type="submit" name="submit" class="btn btn-outline-danger btn-sm py-0 px-2" title="ปิดการใช้งาน">ปิด</button>
										</form>
									<?php endif; ?>
								</div>
							</td>
						</tr>
					<?php $i++; endforeach; ?>
				<?php endif; ?>
				</tbody>
			</table>
		</div>

		<?php if ($totalpage > 1): ?>
			<div class="card-footer bg-white border-top py-2 px-3">
				<nav class="d-flex flex-wrap align-items-center justify-content-between gap-2">
					<div class="text-muted small">หน้า <?= $page ?> / <?= $totalpage ?> (ทั้งหมด <?= number_format($SUMPAGE) ?> รายการ)</div>
					<ul class="pagination pagination-sm mb-0">
						<li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="<?= $base_url ?>&page=<?= max(1, $page - 1) ?>">ก่อนหน้า</a></li>
						<?php for ($p = max(1, $page - 2); $p <= min($totalpage, $page + 2); $p++): ?>
							<li class="page-item <?= $p === $page ? 'active' : '' ?>"><a class="page-link" href="<?= $base_url ?>&page=<?= $p ?>"><?= $p ?></a></li>
						<?php endfor; ?>
						<li class="page-item <?= $page >= $totalpage ? 'disabled' : '' ?>"><a class="page-link" href="<?= $base_url ?>&page=<?= min($totalpage, $page + 1) ?>">ถัดไป</a></li>
					</ul>
				</nav>
			</div>
		<?php endif; ?>
	</div>
	<?php
}
// =========================================================================
// 2) บันทึกเพิ่มผู้ใช้ใหม่ (op == "user_add" & action == "add")
// =========================================================================
elseif ($op === "user_add" && $action === "add") {
	if (CheckLevel($_SESSION['admin_user'], $op) || CheckLevel($_SESSION['user_user'], $op) || CheckLevel($_SESSION['usersch_user'], $op)) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		if (empty($_POST['USERNAME']) || empty($_POST['WORKING']) || empty($_POST['POSIT']) || empty($_POST['SANGKAD']) || empty($_POST['CATEGORY_NAME']) || empty($_POST['COTTON']) || empty($_POST['STATUS'])) {
			$db->closedb();
			echo "<script language='javascript'>alert('กรุณากรอกข้อมูลต่างๆ ให้ครบถ้วน');history.back();</script>";
			exit();
		}
		$u_esc = mysql_real_escape_string(trim((string)$_POST['USERNAME']));
		$res_dup = $db->select_query("SELECT id FROM " . TB_user . " WHERE username='{$u_esc}' LIMIT 1");
		if ($db->rows($res_dup)) {
			$db->closedb();
			echo '<div class="container py-5" style="max-width:520px;"><div class="card border-0 shadow-sm text-center p-4"><div class="alert alert-danger mb-3">ชื่อผู้ใช้ <strong>' . htmlspecialchars((string)$_POST['USERNAME'], ENT_QUOTES, 'UTF-8') . '</strong> มีในระบบแล้ว ไม่สามารถเพิ่มซ้ำได้</div><a href="javascript:history.back();" class="btn btn-outline-secondary btn-sm">กลับไปแก้ไข</a></div></div>';
		} else {
			require_once dirname(dirname(__DIR__)) . '/includes/leave_policy.in.php';
			mo_leave_policy_ensure_schema($db);
			$add_ptype = trim((string)($_POST['PERSONNEL_TYPE'] ?? 'civil_servant'));
			$add_hdate = trim((string)($_POST['HIRE_DATE'] ?? ''));
			if ($add_hdate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $add_hdate)) $add_hdate = '';
			$db->add_db(TB_user, array(
				"username"       => trim((string)$_POST['USERNAME']),
				"password"       => md5((string)($_POST['PASSWORD'] ?? '')),
				"category_name"  => trim((string)$_POST['CATEGORY_NAME']),
				"posit"          => trim((string)$_POST['POSIT']),
				"personnel_type" => $add_ptype,
				"hire_date"      => $add_hdate,
				"school"         => trim((string)($_POST['SCHOOL'] ?? '')),
				"working"       => trim((string)$_POST['WORKING']),
				"sangkad"       => trim((string)$_POST['SANGKAD']),
				"cotton"        => trim((string)$_POST['COTTON']),
				"tel"           => trim((string)($_POST['TEL'] ?? '')),
				"level"         => trim((string)($_POST['LEVEL'] ?? '3')),
				"post_date"     => (string)TIMESTAMP,
				"update_date"   => (string)TIMESTAMP,
				"status"        => trim((string)$_POST['STATUS']),
			));
			$new_uid = intval($db->last_insert_id ?? 0);
			if ($new_uid <= 0) {
				$rq = $db->select_query("SELECT id FROM " . TB_user . " WHERE username='{$u_esc}' ORDER BY id DESC LIMIT 1");
				$rr = $rq ? $db->fetch($rq) : null;
				$new_uid = intval($rr['id'] ?? 0);
			}

			$photo_note = '';
			if ($new_uid > 0 && !empty($_FILES['PROFILE_PIC']['tmp_name'])) {
				$up = mo_admin_save_user_photo($_FILES['PROFILE_PIC'], $new_uid, 'profile');
				if (!empty($up['ok'])) {
					$db->update_db(TB_user, array("pic" => $up['pic_val']), " id='{$new_uid}' ");
					$photo_note = ' (อัปโหลดรูปประจำตัวเรียบร้อย)';
				} elseif (!empty($up['error'])) {
					$photo_note = ' (หมายเหตุรูปภาพ: ' . htmlspecialchars($up['error'], ENT_QUOTES, 'UTF-8') . ')';
				}
			}
			if ($new_uid > 0 && !empty($_FILES['LAYSEN_PIC']['tmp_name'])) {
				mo_admin_save_user_photo($_FILES['LAYSEN_PIC'], $new_uid, 'laysen');
			}
			$db->closedb();
			?>
			<div class="container py-5" style="max-width:520px;">
				<div class="card border-0 shadow-sm text-center p-4">
					<div class="mb-2" style="font-size:2.4rem;">✅</div>
					<h5 class="fw-bold text-success mb-2">เพิ่มผู้ใช้ <?= htmlspecialchars((string)$_POST['USERNAME'], ENT_QUOTES, 'UTF-8') ?> เรียบร้อยแล้ว</h5>
					<div class="text-muted small"><?= $photo_note ?> กำลังพากลับหน้ารายชื่อ...</div>
				</div>
			</div>
			<meta http-equiv="refresh" content="1;url=?name=admin&file=user_cp_school">
			<?php
		}
	} else {
		echo $PermissionFalse;
	}
}
// =========================================================================
// 3) ฟอร์มเพิ่มผู้ใช้ใหม่ (op == "user_add")
// =========================================================================
elseif ($op === "user_add") {
	if (CheckLevel($_SESSION['admin_user'], $op) || CheckLevel($_SESSION['user_user'], $op) || CheckLevel($_SESSION['usersch_user'], $op)) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$positions = array();
		$r1 = $db->select_query("SELECT * FROM " . TB_POSITION_CAT . " WHERE school='1' AND level='1' ORDER BY id ASC");
		while ($r1 && ($row = $db->fetch($r1))) $positions[] = $row;

		$schools = array();
		$r2 = $db->select_query("SELECT * FROM " . TB_usersch . " WHERE radab='1' AND status='1' ORDER BY name");
		while ($r2 && ($row = $db->fetch($r2))) $schools[] = $row;

		$workings = array();
		$r3 = $db->select_query("SELECT * FROM " . TB_WORKING_CAT . " WHERE status='4' OR status='5' ORDER BY id");
		while ($r3 && ($row = $db->fetch($r3))) $workings[] = $row;

		$levels = array();
		$r4 = $db->select_query("SELECT * FROM " . TB_ADMIN_GROUP . " WHERE id='3' ORDER BY id");
		while ($r4 && ($row = $db->fetch($r4))) $levels[] = $row;

		$cottons = array();
		$r5 = $db->select_query("SELECT * FROM " . TB_COTTOM_CAT . " WHERE id='1' AND status='1' ORDER BY id");
		while ($r5 && ($row = $db->fetch($r5))) $cottons[] = $row;
		$db->closedb();
		?>
		<div class="container py-2 px-0" style="max-width:820px;">
			<div class="card border-0 shadow-sm rounded-3 overflow-hidden">
				<div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between">
					<div>
						<h5 class="mb-0 fw-bold text-dark">➕ เพิ่มผู้ใช้ระดับโรงเรียนใหม่</h5>
						<div class="text-muted small">กรอกข้อมูลบัญชีและสามารถอัปโหลดรูปประจำตัว/ลายเซ็นได้ทันที</div>
					</div>
					<a href="?name=admin&amp;file=user_cp_school" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้ารายชื่อ</a>
				</div>
				<div class="card-body p-3 p-md-4">
					<form method="post" action="?name=admin&amp;file=user_cp_school&amp;op=user_add&amp;action=add" enctype="multipart/form-data">
						<div class="row g-3">
							<div class="col-12 col-md-6">
								<label for="USERNAME" class="form-label fw-semibold small text-secondary">ชื่อผู้ใช้ (Username) <span class="text-danger">*</span></label>
								<input type="text" name="USERNAME" id="USERNAME" class="form-control" placeholder="อักษรภาษาอังกฤษ/ตัวเลข" required>
							</div>
							<div class="col-12 col-md-6">
								<label for="PASSWORD" class="form-label fw-semibold small text-secondary">รหัสผ่าน <span class="text-danger">*</span></label>
								<input type="password" name="PASSWORD" id="PASSWORD" class="form-control" placeholder="อักษรภาษาอังกฤษ/ตัวเลข" required>
							</div>
							<div class="col-12 col-md-6">
								<label for="CATEGORY_NAME" class="form-label fw-semibold small text-secondary">ชื่อ - นามสกุล <span class="text-danger">*</span></label>
								<input type="text" name="CATEGORY_NAME" id="CATEGORY_NAME" class="form-control" placeholder="เช่น นายสมชาย ใจดี" required>
							</div>
							<div class="col-12 col-md-6">
								<label for="POSIT" class="form-label fw-semibold small text-secondary">ตำแหน่ง <span class="text-danger">*</span></label>
								<select name="POSIT" id="POSIT" class="form-select" required>
									<option value="">-- เลือกตำแหน่ง --</option>
									<?php foreach ($positions as $p): ?>
										<option value="<?= htmlspecialchars((string)$p['category_name'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string)$p['category_name'], ENT_QUOTES, 'UTF-8') ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="col-12 col-md-6">
								<label for="SANGKAD" class="form-label fw-semibold small text-secondary">โรงเรียน <span class="text-danger">*</span></label>
								<select name="SANGKAD" id="SANGKAD" class="form-select" onchange="moSyncSchoolName(this)" required>
									<option value="">-- เลือกโรงเรียน --</option>
									<?php foreach ($schools as $s): ?>
										<option value="<?= intval($s['id']) ?>"><?= htmlspecialchars((string)$s['name'], ENT_QUOTES, 'UTF-8') ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="col-12 col-md-6">
								<label for="SCHOOL" class="form-label fw-semibold small text-secondary">ยืนยันโรงเรียน <span class="text-danger">*</span></label>
								<select name="SCHOOL" id="SCHOOL" class="form-select" required>
									<option value="">-- ยืนยันโรงเรียน --</option>
									<?php foreach ($schools as $s): ?>
										<option value="<?= htmlspecialchars((string)$s['name'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string)$s['name'], ENT_QUOTES, 'UTF-8') ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="col-12 col-md-4">
								<label for="WORKING" class="form-label fw-semibold small text-secondary">กลุ่ม <span class="text-danger">*</span></label>
								<select name="WORKING" id="WORKING" class="form-select" required>
									<option value="">-- เลือกกลุ่ม --</option>
									<?php foreach ($workings as $w): ?>
										<option value="<?= htmlspecialchars((string)$w['level'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string)$w['category_name'], ENT_QUOTES, 'UTF-8') ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="col-12 col-md-4">
								<label for="TEL" class="form-label fw-semibold small text-secondary">โทรศัพท์มือถือ</label>
								<input type="text" name="TEL" id="TEL" class="form-control" placeholder="08-xxxx-xxxx" onkeyup="autoTab2(this,1)">
							</div>
							<div class="col-6 col-md-2">
								<label for="LEVEL" class="form-label fw-semibold small text-secondary">สิทธิใช้งาน</label>
								<select name="LEVEL" id="LEVEL" class="form-select">
									<?php foreach ($levels as $lv): ?>
										<option value="<?= intval($lv['id']) ?>"><?= htmlspecialchars((string)$lv['name'], ENT_QUOTES, 'UTF-8') ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="col-6 col-md-2">
								<label for="COTTON" class="form-label fw-semibold small text-secondary">ฝ่าย</label>
								<select name="COTTON" id="COTTON" class="form-select">
									<?php foreach ($cottons as $ct): ?>
										<option value="<?= intval($ct['id']) ?>"><?= htmlspecialchars((string)$ct['category_name'], ENT_QUOTES, 'UTF-8') ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<?php
							require_once dirname(dirname(__DIR__)) . '/includes/leave_policy.in.php';
							$__add_pt_opts = mo_leave_policy_type_options();
							?>
							<div class="col-12 col-md-6">
								<label for="PERSONNEL_TYPE" class="form-label fw-semibold small text-secondary">ประเภทบุคลากร</label>
								<select name="PERSONNEL_TYPE" id="PERSONNEL_TYPE" class="form-select">
									<?php foreach ($__add_pt_opts as $__ptk => $__ptl): ?>
										<option value="<?= htmlspecialchars($__ptk, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($__ptl, ENT_QUOTES, 'UTF-8') ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="col-12 col-md-6">
								<label for="HIRE_DATE" class="form-label fw-semibold small text-secondary">วันที่บรรจุ / เริ่มปฏิบัติงาน</label>
								<input type="date" name="HIRE_DATE" id="HIRE_DATE" data-thdp-confirm="1" class="form-control">
							</div>

							<!-- อัปโหลดรูปประจำตัว & ลายเซ็น -->
							<div class="col-12 pt-2 border-top">
								<div class="row g-3">
									<div class="col-12 col-md-6">
										<label class="form-label fw-semibold small text-secondary">📷 รูปประจำตัว (JPG / PNG)</label>
										<div class="d-flex align-items-center gap-3">
											<img id="prev_add_pic" src="usericon/user.jpg" alt="" width="64" height="76" class="rounded border" style="object-fit:cover;">
											<input type="file" name="PROFILE_PIC" class="form-control form-control-sm" accept="image/jpeg,image/png,image/gif" onchange="moPreviewImg(this,'prev_add_pic')">
										</div>
									</div>
									<div class="col-12 col-md-6">
										<label class="form-label fw-semibold small text-secondary">✍️ รูปลายเซ็น (ถ้ามี)</label>
										<div class="d-flex align-items-center gap-3">
											<img id="prev_add_sign" src="" alt="" style="max-height:56px;max-width:110px;display:none;" class="rounded border bg-white p-1">
											<div class="flex-grow-1">
												<input type="file" name="LAYSEN_PIC" class="form-control form-control-sm" accept="image/jpeg,image/png,image/gif" onchange="moPreviewImg(this,'prev_add_sign')">
												<div class="form-text">หลังบันทึก สามารถกดปุ่ม “✍️ ลายเซ็น” เพื่อเปิด Popup ปรับขนาด/ลบพื้นหลัง/ทับชื่อได้</div>
											</div>
										</div>
									</div>
								</div>
							</div>
						</div>

						<input type="hidden" name="STATUS" value="4">
						<div class="row g-2 mt-4 pt-3 border-top">
							<div class="col-6 col-md-auto ms-md-auto">
								<a href="?name=admin&amp;file=user_cp_school" class="btn btn-outline-secondary w-100 px-4 py-2 fw-semibold">ยกเลิก</a>
							</div>
							<div class="col-6 col-md-auto">
								<button type="submit" class="btn btn-outline-primary w-100 px-5 py-2 fw-semibold">เพิ่มสมาชิก</button>
							</div>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
	} else {
		echo $PermissionFalse;
	}
}
// =========================================================================
// 4) บันทึกแก้ไขข้อมูลผู้ใช้ + อัปโหลดรูป (op == "minepass_edit" & action == "edit")
// =========================================================================
elseif ($op === "minepass_edit" && $action === "edit") {
	if (CheckLevel($_SESSION['admin_user'], $op) || CheckLevel($_SESSION['user_user'], $op) || CheckLevel($_SESSION['usersch_user'], $op)) {
		$edit_id = intval($_GET['id'] ?? 0);
		if (empty($_POST['USERNAME']) || empty($_POST['WORKING']) || empty($_POST['POSIT']) || empty($_POST['SANGKAD']) || empty($_POST['CATEGORY_NAME']) || empty($_POST['COTTON']) || empty($_POST['STATUS'])) {
			echo '<div class="container py-5" style="max-width:520px;"><div class="card border-0 shadow-sm text-center p-4"><div class="alert alert-danger mb-3">กรุณากรอกข้อมูลต่างๆ ให้ครบถ้วน</div><a href="javascript:history.back();" class="btn btn-outline-secondary btn-sm">กลับไปแก้ไข</a></div></div>';
		} else {
			$NewPass = !empty($_POST['PASSWORD']) ? md5((string)$_POST['PASSWORD']) : (string)($_POST['oldpass'] ?? '');
			$edit_ptype = trim((string)($_POST['PERSONNEL_TYPE'] ?? 'civil_servant'));
			$edit_hdate = trim((string)($_POST['HIRE_DATE'] ?? ''));
			if ($edit_hdate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $edit_hdate)) $edit_hdate = '';
			$upd_data = array(
				"username"       => trim((string)$_POST['USERNAME']),
				"password"       => $NewPass,
				"category_name"  => trim((string)$_POST['CATEGORY_NAME']),
				"posit"          => trim((string)$_POST['POSIT']),
				"personnel_type" => $edit_ptype,
				"hire_date"      => $edit_hdate,
				"school"         => trim((string)($_POST['SCHOOL'] ?? '')),
				"working"       => trim((string)$_POST['WORKING']),
				"sangkad"       => trim((string)$_POST['SANGKAD']),
				"cotton"        => trim((string)$_POST['COTTON']),
				"tel"           => trim((string)($_POST['TEL'] ?? '')),
				"level"         => trim((string)($_POST['LEVEL'] ?? '3')),
				"update_date"   => (string)TIMESTAMP,
				"status"        => trim((string)$_POST['STATUS']),
			);

			$photo_msg = array();
			if (!empty($_FILES['PROFILE_PIC']['tmp_name'])) {
				$up = mo_admin_save_user_photo($_FILES['PROFILE_PIC'], $edit_id, 'profile');
				if (!empty($up['ok'])) {
					$upd_data['pic'] = $up['pic_val'];
					$photo_msg[] = 'อัปเดตรูปประจำตัวแล้ว';
				} elseif (!empty($up['error'])) {
					echo "<script language='javascript'>alert(" . json_encode($up['error'], JSON_UNESCAPED_UNICODE) . ");history.back();</script>";
					exit();
				}
			}
			if (!empty($_FILES['LAYSEN_PIC']['tmp_name'])) {
				$up_s = mo_admin_save_user_photo($_FILES['LAYSEN_PIC'], $edit_id, 'laysen');
				if (!empty($up_s['ok'])) {
					$photo_msg[] = 'อัปเดตรูปลายเซ็นแล้ว';
				} elseif (!empty($up_s['error'])) {
					echo "<script language='javascript'>alert(" . json_encode($up_s['error'], JSON_UNESCAPED_UNICODE) . ");history.back();</script>";
					exit();
				}
			}

			$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
			require_once dirname(dirname(__DIR__)) . '/includes/leave_policy.in.php';
			mo_leave_policy_ensure_schema($db);
			$db->update_db(TB_user, $upd_data, " id='{$edit_id}' ");
			$__auth_db = function_exists('mo_user_auth_db') ? (string)mo_user_auth_db() : '';
			if ($__auth_db !== '' && $__auth_db !== DB_NAME) {
				$db->connectdb($__auth_db, DB_USERNAME, DB_PASSWORD);
				foreach (array('personnel_type' => "VARCHAR(30) NOT NULL DEFAULT '' AFTER `posit`", 'hire_date' => "VARCHAR(10) NOT NULL DEFAULT '' AFTER `personnel_type`") as $__lc => $__ldef) {
					$__chk = $db->select_query("SHOW COLUMNS FROM `" . TB_user . "` LIKE '{$__lc}'");
					if (!$__chk || !$db->fetch($__chk)) {
						@$db->select_query("ALTER TABLE `" . TB_user . "` ADD COLUMN `{$__lc}` {$__ldef}");
					}
				}
				$__cols = array();
				$__cq = $db->select_query("SHOW COLUMNS FROM `" . TB_user . "`");
				while ($__cq && ($__cr = $db->fetch($__cq))) {
					if (!empty($__cr['Field'])) $__cols[$__cr['Field']] = true;
				}
				$__sync_data = $upd_data;
				if (!empty($__cols)) {
					foreach (array_keys($__sync_data) as $__sk) {
						if (!isset($__cols[$__sk])) unset($__sync_data[$__sk]);
					}
				}
				$__un_esc = mysql_real_escape_string((string)($upd_data['username'] ?? ''));
				$__where = " id='{$edit_id}' ";
				if ($__un_esc !== '') {
					$__chk_id = $db->select_query("SELECT id FROM `" . TB_user . "` WHERE id='{$edit_id}' AND username='{$__un_esc}' LIMIT 1");
					if (!$__chk_id || !$db->fetch($__chk_id)) {
						$__by_un = $db->select_query("SELECT id FROM `" . TB_user . "` WHERE username='{$__un_esc}' LIMIT 1");
						if ($__by_un && ($__r_un = $db->fetch($__by_un))) {
							$__where = " id='" . intval($__r_un['id']) . "' ";
						}
					}
				}
				if (!empty($__sync_data)) {
					$db->update_db(TB_user, $__sync_data, $__where);
				}
				$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
			}
			$db->closedb();
			?>
			<div class="container py-5" style="max-width:520px;">
				<div class="card border-0 shadow-sm text-center p-4">
					<div class="mb-2" style="font-size:2.4rem;">✅</div>
					<h5 class="fw-bold text-success mb-2">ได้ทำการแก้ไขข้อมูลเรียบร้อยแล้ว</h5>
					<?php if (!empty($photo_msg)): ?>
						<div class="text-primary small mb-1"><?= implode(' • ', $photo_msg) ?></div>
					<?php endif; ?>
					<div class="text-muted small">กำลังพากลับหน้ารายชื่อผู้ใช้ระดับโรงเรียน...</div>
				</div>
			</div>
			<meta http-equiv="refresh" content="1;url=?name=admin&file=user_cp_school">
			<?php
		}
	} else {
		echo $PermissionFalse;
	}
}
// =========================================================================
// 5) ฟอร์มแก้ไขข้อมูลผู้ใช้ + อัปโหลดรูป (op == "minepass_edit")
// =========================================================================
elseif ($op === "minepass_edit") {
	if (CheckLevel($_SESSION['admin_user'], $op) || CheckLevel($_SESSION['user_user'], $op) || CheckLevel($_SESSION['usersch_user'], $op)) {
		$edit_id = intval($_GET['id'] ?? 0);
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$res_u = $db->select_query("SELECT * FROM " . TB_user . " WHERE id='{$edit_id}' LIMIT 1");
		$u = $res_u ? $db->fetch($res_u) : null;

		$positions = array();
		$r1 = $db->select_query("SELECT * FROM " . TB_POSITION_CAT . " WHERE school='1' ORDER BY id ASC");
		while ($r1 && ($row = $db->fetch($r1))) $positions[] = $row;

		$schools = array();
		$r2 = $db->select_query("SELECT * FROM " . TB_usersch . " WHERE radab='1' ORDER BY name");
		while ($r2 && ($row = $db->fetch($r2))) $schools[] = $row;

		$workings = array();
		$r3 = $db->select_query("SELECT * FROM " . TB_WORKING_CAT . " WHERE status='4' OR status='5' ORDER BY status");
		while ($r3 && ($row = $db->fetch($r3))) $workings[] = $row;

		$levels = array();
		$r4 = $db->select_query("SELECT * FROM " . TB_ADMIN_GROUP . " WHERE id='3' ORDER BY id");
		while ($r4 && ($row = $db->fetch($r4))) $levels[] = $row;

		$cottons = array();
		$r5 = $db->select_query("SELECT * FROM " . TB_COTTOM_CAT . " WHERE id='1' ORDER BY id");
		while ($r5 && ($row = $db->fetch($r5))) $cottons[] = $row;
		$db->closedb();

		if (!$u) {
			echo '<div class="alert alert-danger">ไม่พบข้อมูลผู้ใช้งานที่ต้องการแก้ไข</div>';
		} else {
			$pic_file = !empty($u['pic']) ? ('usericon/' . basename((string)$u['pic']) . '.jpg') : '';
			$pic_src = ($pic_file !== '' && is_file($pic_file)) ? ($pic_file . '?v=' . @filemtime($pic_file)) : 'usericon/user.jpg';
			$sign_file = 'laysen/' . $edit_id . '.jpg';
			$has_sign = is_file($sign_file);
			$sign_src = $has_sign ? ($sign_file . '?v=' . @filemtime($sign_file)) : '';
		?>
		<div class="container py-2 px-0" style="max-width:820px;">
			<div class="card border-0 shadow-sm rounded-3 overflow-hidden">
				<div class="card-header bg-white border-bottom py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
					<div>
						<h5 class="mb-0 fw-bold text-dark">✏️ แก้ไขข้อมูลผู้ใช้ระดับโรงเรียน</h5>
						<div class="text-muted small"><?= htmlspecialchars((string)$u['category_name'], ENT_QUOTES, 'UTF-8') ?> (ID: <?= $edit_id ?>)</div>
					</div>
					<a href="?name=admin&amp;file=user_cp_school" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้ารายชื่อ</a>
				</div>
				<div class="card-body p-3 p-md-4">
					<form method="post" action="?name=admin&file=user_cp_school&op=minepass_edit&action=edit&id=<?= $edit_id ?>" enctype="multipart/form-data">
						<!-- ส่วนรูปประจำตัวและลายเซ็น -->
						<div class="p-3 rounded-3 bg-light border mb-4">
							<div class="row g-3 align-items-center">
								<div class="col-12 col-md-6">
									<label class="form-label fw-semibold small text-secondary mb-2">📷 รูปประจำตัวผู้ใช้</label>
									<div class="d-flex align-items-center gap-3">
										<img id="prev_edit_pic" src="<?= htmlspecialchars($pic_src, ENT_QUOTES, 'UTF-8') ?>" alt="รูปประจำตัว" width="76" height="92" class="rounded border bg-white" style="object-fit:cover;">
										<div class="flex-grow-1">
											<input type="file" name="PROFILE_PIC" class="form-control form-control-sm" accept="image/jpeg,image/png,image/gif" onchange="moPreviewImg(this,'prev_edit_pic')">
											<div class="form-text">รองรับ JPG / PNG ระบบย่อขนาดให้อัตโนมัติ</div>
										</div>
									</div>
								</div>
								<div class="col-12 col-md-6">
									<label class="form-label fw-semibold small text-secondary mb-2">✍️ รูปลายเซ็น (laysen/<?= $edit_id ?>.jpg)</label>
									<div class="d-flex flex-wrap align-items-center gap-3">
										<?php if ($has_sign): ?>
											<img data-sig-raw="1" id="prev_edit_sign" src="<?= htmlspecialchars($sign_src, ENT_QUOTES, 'UTF-8') ?>" alt="ลายเซ็น" style="max-height:64px;max-width:130px;object-fit:contain;" class="rounded border bg-white p-1">
										<?php else: ?>
											<div class="small text-muted rounded border bg-white px-3 py-2">ยังไม่มีรูปลายเซ็น</div>
										<?php endif; ?>
										<div class="flex-grow-1">
											<a href="javascript:NewWindow('popup2.php?name=admin&file=signaturesch&op=minepass_edit&showedit=<?= $edit_id ?>','acepopup','860','760','center','front');" class="btn btn-outline-danger btn-sm fw-semibold">✍️ จัดการ / ปรับแต่งลายเซ็น (Popup)</a>
											<div class="form-text">ย่อ/ขยาย ลบพื้นหลังขาว และลากวางทับชื่อได้ทันที</div>
										</div>
									</div>
								</div>
							</div>
						</div>

						<div class="row g-3">
							<div class="col-12 col-md-6">
								<label for="USERNAME" class="form-label fw-semibold small text-secondary">ชื่อผู้ใช้ (Username) <span class="text-danger">*</span></label>
								<input name="USERNAME" type="text" id="USERNAME" class="form-control" value="<?= htmlspecialchars((string)$u['username'], ENT_QUOTES, 'UTF-8') ?>" required>
							</div>
							<div class="col-12 col-md-6">
								<label for="PASSWORD" class="form-label fw-semibold small text-secondary">รหัสผ่านใหม่</label>
								<input type="password" name="PASSWORD" id="PASSWORD" class="form-control" value="" placeholder="เว้นว่างไว้หากไม่ต้องการเปลี่ยนรหัสผ่าน">
							</div>
							<div class="col-12 col-md-6">
								<label for="CATEGORY_NAME" class="form-label fw-semibold small text-secondary">ชื่อ - นามสกุล <span class="text-danger">*</span></label>
								<input name="CATEGORY_NAME" type="text" id="CATEGORY_NAME" class="form-control" value="<?= htmlspecialchars((string)$u['category_name'], ENT_QUOTES, 'UTF-8') ?>" required>
							</div>
							<div class="col-12 col-md-6">
								<label for="POSIT" class="form-label fw-semibold small text-secondary">ตำแหน่ง <span class="text-danger">*</span></label>
								<select name="POSIT" id="POSIT" class="form-select" required>
									<option value="">-- เลือกตำแหน่ง --</option>
									<?php foreach ($positions as $p):
										$pv = (string)$p['category_name'];
									?>
										<option value="<?= htmlspecialchars($pv, ENT_QUOTES, 'UTF-8') ?>" <?= ($pv === (string)$u['posit'] ? 'selected' : '') ?>><?= htmlspecialchars($pv, ENT_QUOTES, 'UTF-8') ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="col-12 col-md-6">
								<label for="SANGKAD" class="form-label fw-semibold small text-secondary">โรงเรียน <span class="text-danger">*</span></label>
								<select name="SANGKAD" id="SANGKAD" class="form-select" onchange="moSyncSchoolName(this)" required>
									<option value="">-- เลือกโรงเรียน --</option>
									<?php foreach ($schools as $s): ?>
										<option value="<?= intval($s['id']) ?>" <?= ((string)$s['id'] === (string)$u['sangkad'] ? 'selected' : '') ?>><?= htmlspecialchars((string)$s['name'], ENT_QUOTES, 'UTF-8') ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="col-12 col-md-6">
								<label for="SCHOOL" class="form-label fw-semibold small text-secondary">ยืนยันโรงเรียน <span class="text-danger">*</span></label>
								<select name="SCHOOL" id="SCHOOL" class="form-select" required>
									<option value="">-- ยืนยันโรงเรียน --</option>
									<?php foreach ($schools as $s):
										$sn = (string)$s['name'];
									?>
										<option value="<?= htmlspecialchars($sn, ENT_QUOTES, 'UTF-8') ?>" <?= ($sn === (string)$u['school'] ? 'selected' : '') ?>><?= htmlspecialchars($sn, ENT_QUOTES, 'UTF-8') ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="col-12 col-md-4">
								<label for="WORKING" class="form-label fw-semibold small text-secondary">กลุ่ม <span class="text-danger">*</span></label>
								<select name="WORKING" id="WORKING" class="form-select" required>
									<option value="">-- เลือกกลุ่ม --</option>
									<?php foreach ($workings as $w): ?>
										<option value="<?= htmlspecialchars((string)$w['level'], ENT_QUOTES, 'UTF-8') ?>" <?= ((string)$w['level'] === (string)$u['working'] ? 'selected' : '') ?>><?= htmlspecialchars((string)$w['category_name'], ENT_QUOTES, 'UTF-8') ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="col-12 col-md-4">
								<label for="TEL" class="form-label fw-semibold small text-secondary">โทรศัพท์มือถือ</label>
								<input type="text" name="TEL" id="TEL" class="form-control" value="<?= htmlspecialchars((string)($u['tel'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" onkeyup="autoTab2(this,1)">
							</div>
							<div class="col-6 col-md-2">
								<label for="LEVEL" class="form-label fw-semibold small text-secondary">สิทธิใช้งาน</label>
								<select name="LEVEL" id="LEVEL" class="form-select">
									<?php foreach ($levels as $lv): ?>
										<option value="<?= intval($lv['id']) ?>" <?= ((string)$lv['id'] === (string)$u['level'] ? 'selected' : '') ?>><?= htmlspecialchars((string)$lv['name'], ENT_QUOTES, 'UTF-8') ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="col-6 col-md-2">
								<label for="COTTON" class="form-label fw-semibold small text-secondary">ฝ่าย</label>
								<select name="COTTON" id="COTTON" class="form-select">
									<?php foreach ($cottons as $ct): ?>
										<option value="<?= intval($ct['id']) ?>" <?= ((string)$ct['id'] === (string)($u['cotton'] ?? $u['work'] ?? '') ? 'selected' : '') ?>><?= htmlspecialchars((string)$ct['category_name'], ENT_QUOTES, 'UTF-8') ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<?php
							require_once dirname(dirname(__DIR__)) . '/includes/leave_policy.in.php';
							$__sch_pt_opts = mo_leave_policy_type_options();
							$__sch_pt = trim((string)($u['personnel_type'] ?? ''));
							if ($__sch_pt === '' || !isset($__sch_pt_opts[$__sch_pt])) $__sch_pt = 'civil_servant';
							$__sch_hd = trim((string)($u['hire_date'] ?? ''));
							if ($__sch_hd === '0000-00-00') $__sch_hd = '';
							$__sch_svc = mo_leave_policy_service_duration($__sch_hd);
							?>
							<div class="col-12 col-md-6">
								<label for="PERSONNEL_TYPE" class="form-label fw-semibold small text-secondary">ประเภทบุคลากร</label>
								<select name="PERSONNEL_TYPE" id="PERSONNEL_TYPE" class="form-select">
									<?php foreach ($__sch_pt_opts as $__ptk => $__ptl): ?>
										<option value="<?= htmlspecialchars($__ptk, ENT_QUOTES, 'UTF-8') ?>" <?= $__sch_pt === $__ptk ? 'selected' : '' ?>><?= htmlspecialchars($__ptl, ENT_QUOTES, 'UTF-8') ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="col-12 col-md-6">
								<label for="HIRE_DATE" class="form-label fw-semibold small text-secondary">วันที่บรรจุ / เริ่มปฏิบัติงาน</label>
								<input type="date" name="HIRE_DATE" id="HIRE_DATE" data-thdp-confirm="1" class="form-control" value="<?= htmlspecialchars($__sch_hd, ENT_QUOTES, 'UTF-8') ?>">
								<?php if ($__sch_svc['valid']): ?>
									<div class="form-text text-success fw-semibold">อายุราชการ: <?= htmlspecialchars($__sch_svc['label'], ENT_QUOTES, 'UTF-8') ?></div>
								<?php endif; ?>
							</div>
						</div>

						<input type="hidden" name="STATUS" value="4">
						<input type="hidden" name="oldpass" value="<?= htmlspecialchars((string)$u['password'], ENT_QUOTES, 'UTF-8') ?>">

						<div class="row g-2 mt-4 pt-3 border-top">
							<div class="col-6 col-md-auto ms-md-auto">
								<a href="?name=admin&amp;file=user_cp_school" class="btn btn-outline-secondary w-100 px-4 py-2 fw-semibold">ย้อนกลับ</a>
							</div>
							<div class="col-6 col-md-auto">
								<button type="submit" class="btn btn-outline-primary w-100 px-5 py-2 fw-semibold">บันทึกการแก้ไข</button>
							</div>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
		}
	} else {
		echo $PermissionFalse;
	}
}
?>
</div>
