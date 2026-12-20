<?php
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);

$op     = trim((string)($_GET['op'] ?? ''));
$action = trim((string)($_GET['action'] ?? ''));
?>
<div class="container-xl py-3 px-2 px-md-3">
<?php
if ($op === '') {
	$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);

	$search_q  = trim((string)($_REQUEST['search'] ?? ''));
	$level_f   = intval($_REQUEST['level_f'] ?? 0);
	$page      = max(1, intval($_GET['page'] ?? ($_GET['Page'] ?? 1)));
	$limit     = 20;

	$where_parts = array("status='2'", "level BETWEEN 4 AND 5");
	if ($level_f === 4 || $level_f === 5) {
		$where_parts[] = "level='{$level_f}'";
	}
	if ($search_q !== '') {
		$s_esc = mysql_real_escape_string($search_q);
		$where_parts[] = "(username LIKE '%{$s_esc}%' OR category_name LIKE '%{$s_esc}%' OR posit LIKE '%{$s_esc}%' OR id LIKE '%{$s_esc}%')";
	}
	$where_sql = implode(' AND ', $where_parts);

	$SUMPAGE   = intval($db->num_rows(TB_user, "id", $where_sql));
	$totalpage = max(1, (int)ceil($SUMPAGE / $limit));
	if ($page > $totalpage) $page = $totalpage;
	$goto = ($page - 1) * $limit;

	// โหลดชื่อกลุ่มงานและชื่อกลุ่มสิทธิ์ครั้งเดียว (ลด N+1 query)
	$wg_map = array();
	$res_wg = $db->select_query("SELECT id, category_name FROM `" . TB_WORKING_CAT . "`");
	while ($res_wg && ($w = $db->fetch($res_wg))) {
		$wg_map[intval($w['id'])] = trim((string)$w['category_name']);
	}
	$grp_map = array();
	$res_gr = $db->select_query("SELECT id, name FROM `" . TB_ADMIN_GROUP . "`");
	while ($res_gr && ($g = $db->fetch($res_gr))) {
		$grp_map[intval($g['id'])] = trim((string)$g['name']);
	}

	$rows = array();
	$res_u = $db->select_query("SELECT * FROM `" . TB_user . "` WHERE {$where_sql} ORDER BY id DESC LIMIT {$goto}, {$limit}");
	while ($res_u && ($u = $db->fetch($res_u))) {
		$rows[] = $u;
	}
	$db->closedb();

	$base_url = '?name=admin&file=user_cpstatus2'
		. ($search_q !== '' ? '&search=' . urlencode($search_q) : '')
		. ($level_f > 0 ? '&level_f=' . $level_f : '');
?>
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">
				🗂️ จัดการผู้ใช้ในอดีต (ปิดการใช้งาน)
				<span class="badge rounded-pill text-bg-secondary align-middle ms-1"><?= number_format($SUMPAGE) ?> คน</span>
			</h4>
			<div class="text-muted small">ค้นหาและเปิดใช้งานบัญชีบุคลากรที่ถูกปิดการใช้งานกลับมาใช้งานใหม่</div>
		</div>
		<div class="d-flex flex-wrap gap-2">
			<a href="?name=admin&amp;file=user_cp" class="btn btn-outline-primary btn-sm">&larr; กลับหน้าผู้ใช้ระดับเขต</a>
			<a href="?name=admin&amp;file=main" class="btn btn-outline-secondary btn-sm">หน้าหลักผู้ดูแลระบบ</a>
		</div>
	</div>

	<!-- ฟอร์มระบุเงื่อนไข / ค้นหา (ใช้งานได้จริง) -->
	<div class="card border-0 shadow-sm mb-3">
		<div class="card-body py-3">
			<form method="get" action="index.php" class="row g-2 align-items-center">
				<input type="hidden" name="name" value="admin">
				<input type="hidden" name="file" value="user_cpstatus2">
				<div class="col-12 col-md-5 col-lg-6">
					<input name="search" type="search" id="search" class="form-control form-control-sm"
						placeholder="🔍 ระบุเงื่อนไข: ชื่อผู้ใช้, ชื่อ-นามสกุล, ตำแหน่ง หรือรหัส..."
						value="<?= htmlspecialchars($search_q, ENT_QUOTES, 'UTF-8') ?>">
				</div>
				<div class="col-12 col-md-4 col-lg-3">
					<select name="level_f" class="form-select form-select-sm">
						<option value="0">-- ทุกระดับสิทธิ์ --</option>
						<option value="4"<?= $level_f === 4 ? ' selected' : '' ?>>กลุ่มผู้บริหาร</option>
						<option value="5"<?= $level_f === 5 ? ' selected' : '' ?>>เจ้าหน้าที่</option>
					</select>
				</div>
				<div class="col-12 col-md-3 col-lg-3 d-flex gap-2">
					<button type="submit" class="btn btn-primary btn-sm fw-semibold flex-grow-1">ค้นหา</button>
					<?php if ($search_q !== '' || $level_f > 0): ?>
						<a href="?name=admin&amp;file=user_cpstatus2" class="btn btn-outline-secondary btn-sm">ล้างค่า</a>
					<?php endif; ?>
				</div>
			</form>
		</div>
	</div>

	<?php if (empty($rows)): ?>
		<div class="card border-0 shadow-sm">
			<div class="card-body text-center text-muted py-5">ไม่พบรายชื่อผู้ใช้ในอดีตตามเงื่อนไขที่ค้นหา</div>
		</div>
	<?php else: ?>
		<!-- เดสก์ท็อป -->
		<div class="card border-0 shadow-sm d-none d-lg-block">
			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0 small">
					<thead class="table-light border-bottom">
						<tr class="text-secondary">
							<th class="text-center" style="width:56px;">ที่</th>
							<th style="width:130px;">ชื่อผู้ใช้</th>
							<th>ชื่อ - นามสกุล / ตำแหน่ง</th>
							<th style="width:200px;">กลุ่มงานเดิม</th>
							<th style="width:130px;">ระดับสิทธิ์เดิม</th>
							<th class="text-center" style="width:255px;">จัดการ</th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($rows as $idx => $u):
						$uid   = intval($u['id']);
						$seq   = $goto + $idx + 1;
						$wg_nm = $wg_map[intval($u['working'] ?? 0)] ?? '-';
						$gr_nm = $grp_map[intval($u['level'] ?? 0)] ?? '-';
					?>
						<tr>
							<td class="text-center text-muted fw-semibold"><?= $seq ?></td>
							<td class="text-muted font-monospace"><?= htmlspecialchars((string)($u['username'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
							<td>
								<div class="fw-semibold text-dark"><?= htmlspecialchars((string)($u['category_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
								<?php if (!empty($u['posit'])): ?>
									<div class="text-muted" style="font-size:11.5px;"><?= htmlspecialchars((string)$u['posit'], ENT_QUOTES, 'UTF-8') ?></div>
								<?php endif; ?>
							</td>
							<td class="text-secondary"><?= htmlspecialchars($wg_nm, ENT_QUOTES, 'UTF-8') ?></td>
							<td><span class="badge rounded-pill text-bg-light border text-secondary"><?= htmlspecialchars($gr_nm, ENT_QUOTES, 'UTF-8') ?></span></td>
							<td class="text-center text-nowrap">
								<a href="?name=admin&amp;file=user_cpstatus2&amp;op=minepass_edit&amp;id=<?= $uid ?>" class="btn btn-outline-success btn-sm py-0 px-2 fw-semibold">🔓 เปิดใช้งาน</a>
								<a href="?name=admin&amp;file=user_cp&amp;op=minepass_edit&amp;id=<?= $uid ?>" class="btn btn-outline-primary btn-sm py-0 px-2">แก้ไข</a>
								<a href="javascript:NewWindow('popup2.php?name=admin&file=signature2&op=minepass_edit&id=<?= $uid ?>','acepopup','860','760','center','front');" class="btn btn-outline-danger btn-sm py-0 px-2">✍️ ลายเซ็น</a>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<!-- มือถือ & แท็บเล็ต -->
		<div class="d-lg-none">
			<?php foreach ($rows as $idx => $u):
				$uid   = intval($u['id']);
				$seq   = $goto + $idx + 1;
				$wg_nm = $wg_map[intval($u['working'] ?? 0)] ?? '-';
				$gr_nm = $grp_map[intval($u['level'] ?? 0)] ?? '-';
			?>
				<div class="card border-0 shadow-sm mb-2">
					<div class="card-body p-3">
						<div class="d-flex justify-content-between align-items-start gap-2 mb-1">
							<div>
								<div class="fw-bold text-dark"><?= $seq ?>. <?= htmlspecialchars((string)($u['category_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
								<div class="small text-muted font-monospace"><?= htmlspecialchars((string)($u['username'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
							</div>
							<span class="badge rounded-pill text-bg-light border text-secondary"><?= htmlspecialchars($gr_nm, ENT_QUOTES, 'UTF-8') ?></span>
						</div>
						<?php if (!empty($u['posit'])): ?>
							<div class="small text-muted mb-1"><?= htmlspecialchars((string)$u['posit'], ENT_QUOTES, 'UTF-8') ?></div>
						<?php endif; ?>
						<div class="small text-secondary mb-2">🏢 <?= htmlspecialchars($wg_nm, ENT_QUOTES, 'UTF-8') ?></div>
						<div class="d-flex gap-2">
							<a href="?name=admin&amp;file=user_cpstatus2&amp;op=minepass_edit&amp;id=<?= $uid ?>" class="btn btn-outline-success btn-sm flex-grow-1 fw-semibold">🔓 เปิดใช้งาน</a>
							<a href="?name=admin&amp;file=user_cp&amp;op=minepass_edit&amp;id=<?= $uid ?>" class="btn btn-outline-primary btn-sm">แก้ไข</a>
							<a href="javascript:NewWindow('popup2.php?name=admin&file=signature2&op=minepass_edit&id=<?= $uid ?>','acepopup','860','760','center','front');" class="btn btn-outline-danger btn-sm">✍️ ลายเซ็น</a>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<?php if ($totalpage > 1): ?>
		<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3 px-1">
			<?php
			SplitPage($page, $totalpage, $base_url);
			echo '<div class="small text-muted">' . $ShowSumPages . '</div>';
			echo '<div class="mo-pagination">' . $ShowPages . '</div>';
			?>
		</div>
	<?php endif; ?>
<?php
} elseif ($op === 'minepass_edit' && $action === 'edit') {
	if (!CheckLevel($_SESSION['admin_user'], $op)) {
		echo $PermissionFalse;
		echo '</div>';
		return;
	}
	$edit_id = intval($_GET['id'] ?? 0);
	$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
	$res_u = $db->select_query("SELECT * FROM `" . TB_user . "` WHERE id='{$edit_id}' LIMIT 1");
	$arr_u = $res_u ? $db->fetch($res_u) : null;

	$post_user = trim((string)($_POST['USERNAME'] ?? ''));
	$post_name = trim((string)($_POST['CATEGORY_NAME'] ?? ''));

	if (!$arr_u || $post_user === '' || $post_name === '') {
		$db->closedb();
		echo '<div class="alert alert-danger my-3 mx-auto" style="max-width:600px;">กรุณากรอกชื่อผู้ใช้และชื่อ-นามสกุลให้ครบถ้วน <a href="javascript:history.go(-1);" class="btn btn-outline-danger btn-sm ms-2">&larr; กลับไปแก้ไข</a></div>';
	} else {
		$new_pass = !empty($_POST['PASSWORD']) ? md5((string)$_POST['PASSWORD']) : (string)($arr_u['password'] ?? '');
		$role_tier = trim((string)($_POST['ROLE_TIER'] ?? 'general_staff'));
		$tier_map = array(
			'director'      => array('level' => '4', 'work' => '2'),
			'deputy'        => array('level' => '4', 'work' => '3'),
			'group_head'    => array('level' => '4', 'work' => '4'),
			'unit_head'     => array('level' => '5', 'work' => '21'),
			'office_staff'  => array('level' => '5', 'work' => '5'),
			'general_staff' => array('level' => '5', 'work' => '6'),
		);
		$mapped      = $tier_map[$role_tier] ?? $tier_map['general_staff'];
		$new_posit   = (string)($_POST['POSIT'] ?? '');
		$new_working = intval($_POST['WORKING'] ?? 0);
		$val_odgroup = (string)($arr_u['odgroup'] ?? '');

		if ($role_tier === 'director') {
			$new_posit   = 'ผู้อำนวยการ';
			$new_working = 1;
		} elseif ($role_tier === 'deputy') {
			$new_posit   = 'รองผู้อำนวยการ';
			$new_working = 2;
		} elseif ($role_tier === 'group_head') {
			$val_odgroup = '4';
		}

		$db->update_db(TB_user, array(
			'username'      => $post_user,
			'password'      => $new_pass,
			'category_name' => $post_name,
			'posit'         => $new_posit,
			'working'       => (string)$new_working,
			'work'          => $mapped['work'],
			'level'         => $mapped['level'],
			'odgroup'       => $val_odgroup,
			'school'        => (string)($_POST['SCHOOL'] ?? WEB_AREA),
			'update_date'   => (string)TIMESTAMP,
			'status'        => '1',
		), " id='{$edit_id}' ");
		$db->closedb();

		if (function_exists('mo_ui_result_card')) {
			mo_ui_result_card(
				'เปิดใช้งานบัญชีบุคลากรเรียบร้อยแล้ว',
				'?name=admin&file=user_cp#wg-' . $new_working,
				'success',
				1,
				$post_name
			);
		} else {
			echo '<div class="alert alert-success text-center my-4">เปิดใช้งานเรียบร้อยแล้ว <meta http-equiv="refresh" content="1;url=?name=admin&file=user_cpstatus2"></div>';
		}
	}
} elseif ($op === 'minepass_edit') {
	if (!CheckLevel($_SESSION['admin_user'], $op)) {
		echo $PermissionFalse;
		echo '</div>';
		return;
	}
	$edit_id = intval($_GET['id'] ?? 0);
	$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
	$res_u = $db->select_query("SELECT * FROM `" . TB_user . "` WHERE id='{$edit_id}' LIMIT 1");
	$u = $res_u ? $db->fetch($res_u) : null;

	$pos_list = array();
	$res_p = $db->select_query("SELECT * FROM `" . TB_POSITION_CAT . "` WHERE area='2' ORDER BY category_name ASC, id ASC");
	while ($res_p && ($r = $db->fetch($res_p))) $pos_list[] = $r;
	if (function_exists('mo_sort_thai_rows')) {
		$pos_list = mo_sort_thai_rows($pos_list, 'category_name');
	}

	$wg_list = array();
	$res_w = $db->select_query("SELECT * FROM `" . TB_WORKING_CAT . "` WHERE status IN ('1','2') ORDER BY id");
	while ($res_w && ($r = $db->fetch($res_w))) $wg_list[] = $r;
	$db->closedb();

	if (!$u) {
		echo '<div class="alert alert-danger my-3">ไม่พบข้อมูลบุคลากรที่ต้องการเปิดใช้งาน</div>';
	} else {
		$cur_w = intval($u['work'] ?? 0);
		if ($cur_w === 2) $cur_tier = 'director';
		elseif ($cur_w === 3) $cur_tier = 'deputy';
		elseif ($cur_w === 4) $cur_tier = 'group_head';
		elseif ($cur_w === 21) $cur_tier = 'unit_head';
		elseif ($cur_w === 5 || in_array($cur_w, array(7,8,9,10,11,13,14,15,17,18), true)) $cur_tier = 'office_staff';
		else $cur_tier = 'general_staff';

		$tier_options = array(
			'director'      => '1. ผู้อำนวยการ',
			'deputy'        => '2. รองผู้อำนวยการ',
			'group_head'    => '3. ผอ.กลุ่ม',
			'unit_head'     => '4. หัวหน้างาน',
			'office_staff'  => '5. เจ้าหน้าที่สำนักงาน',
			'general_staff' => '6. เจ้าหน้าที่ทั่วไป',
		);
?>
	<div class="mx-auto" style="max-width:720px;">
		<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
			<div>
				<h4 class="mb-0 fw-bold text-dark">🔓 เปิดใช้งานบัญชีผู้ใช้ในอดีต</h4>
				<div class="text-muted small"><?= htmlspecialchars((string)($u['category_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars((string)($u['username'] ?? ''), ENT_QUOTES, 'UTF-8') ?>)</div>
			</div>
			<a href="?name=admin&amp;file=user_cpstatus2" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้ารายชื่อผู้ใช้ในอดีต</a>
		</div>

		<div class="card border-0 shadow-sm">
			<div class="card-body p-3 p-md-4">
				<form method="post" action="?name=admin&amp;file=user_cpstatus2&amp;op=minepass_edit&amp;action=edit&amp;id=<?= intval($u['id']) ?>">
					<input type="hidden" name="SCHOOL" value="<?= htmlspecialchars((string)($u['school'] ?: WEB_AREA), ENT_QUOTES, 'UTF-8') ?>">

					<div class="row g-3 mb-3">
						<div class="col-12 col-md-6">
							<label class="form-label fw-semibold small" for="USERNAME">ชื่อผู้ใช้ <span class="text-danger">*</span></label>
							<input name="USERNAME" type="text" id="USERNAME" class="form-control" required value="<?= htmlspecialchars((string)($u['username'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
						</div>
						<div class="col-12 col-md-6">
							<label class="form-label fw-semibold small" for="PASSWORD">ตั้งรหัสผ่านใหม่</label>
							<input type="password" name="PASSWORD" id="PASSWORD" class="form-control" value="" placeholder="เว้นว่างไว้หากใช้รหัสเดิม">
						</div>
					</div>

					<div class="mb-3">
						<label class="form-label fw-semibold small" for="CATEGORY_NAME">ชื่อ - นามสกุล <span class="text-danger">*</span></label>
						<input name="CATEGORY_NAME" type="text" id="CATEGORY_NAME" class="form-control" required value="<?= htmlspecialchars((string)($u['category_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
					</div>

					<div class="row g-3 mb-3">
						<div class="col-12 col-md-6">
							<label class="form-label fw-semibold small" for="ROLE_TIER">ระดับสิทธิ์การใช้ระบบ <span class="text-danger">*</span></label>
							<select name="ROLE_TIER" id="ROLE_TIER" class="form-select fw-semibold">
								<?php foreach ($tier_options as $tk => $tlabel): ?>
									<option value="<?= htmlspecialchars($tk, ENT_QUOTES, 'UTF-8') ?>"<?= $cur_tier === $tk ? ' selected' : '' ?>><?= htmlspecialchars($tlabel, ENT_QUOTES, 'UTF-8') ?></option>
								<?php endforeach; ?>
							</select>
							<div id="mo-auto-tier-note2" class="form-text text-primary fw-semibold" style="display:none;"></div>
						</div>
						<div class="col-12 col-md-6" id="mo-posit-wrap2">
							<label class="form-label fw-semibold small" for="POSIT">ตำแหน่ง</label>
							<select name="POSIT" id="POSIT" class="form-select">
								<option value="">-- เลือกตำแหน่ง --</option>
								<?php foreach ($pos_list as $p):
									$pname = (string)($p['category_name'] ?? '');
								?>
									<option value="<?= htmlspecialchars($pname, ENT_QUOTES, 'UTF-8') ?>"<?= $pname === (string)($u['posit'] ?? '') ? ' selected' : '' ?>><?= htmlspecialchars($pname, ENT_QUOTES, 'UTF-8') ?></option>
								<?php endforeach; ?>
							</select>
						</div>
					</div>

					<div class="mb-4" id="mo-working-wrap2">
						<label class="form-label fw-semibold small" for="WORKING">กลุ่มงาน</label>
						<select name="WORKING" id="WORKING" class="form-select">
							<option value="">-- เลือกกลุ่มงาน --</option>
							<?php foreach ($wg_list as $w):
								$wval = (string)($w['level'] ?? $w['id']);
							?>
								<option value="<?= htmlspecialchars($wval, ENT_QUOTES, 'UTF-8') ?>"<?= $wval == (string)($u['working'] ?? '') ? ' selected' : '' ?>><?= htmlspecialchars((string)($w['category_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></option>
							<?php endforeach; ?>
						</select>
					</div>

					<div class="d-grid d-sm-flex justify-content-sm-end gap-2">
						<a href="?name=admin&amp;file=user_cpstatus2" class="btn btn-outline-secondary">ยกเลิก</a>
						<button type="submit" class="btn btn-success fw-semibold px-4">🔓 ยืนยันเปิดใช้งานบัญชี</button>
					</div>
				</form>
			</div>
		</div>
	</div>
	<script>
	(function(){
		var tSel = document.getElementById('ROLE_TIER');
		var posWrap = document.getElementById('mo-posit-wrap2');
		var wgWrap  = document.getElementById('mo-working-wrap2');
		var posSel  = document.getElementById('POSIT');
		var wgSel   = document.getElementById('WORKING');
		var noteEl  = document.getElementById('mo-auto-tier-note2');
		if (!tSel) return;
		function sync() {
			var v = tSel.value;
			if (v === 'director') {
				if (posWrap) posWrap.style.display = 'none';
				if (wgWrap)  wgWrap.style.display  = 'none';
				if (posSel)  posSel.value = 'ผู้อำนวยการ';
				if (wgSel)   wgSel.value  = '1';
				if (noteEl) { noteEl.textContent = 'อัตโนมัติ: ตำแหน่ง "ผู้อำนวยการ" · กลุ่มงาน "ผู้อำนวยการสำนักงาน"'; noteEl.style.display = ''; }
			} else if (v === 'deputy') {
				if (posWrap) posWrap.style.display = 'none';
				if (wgWrap)  wgWrap.style.display  = 'none';
				if (posSel)  posSel.value = 'รองผู้อำนวยการ';
				if (wgSel)   wgSel.value  = '2';
				if (noteEl) { noteEl.textContent = 'อัตโนมัติ: ตำแหน่ง "รองผู้อำนวยการ" · กลุ่มงาน "กลุ่มรองผู้อำนวยการสำนักงาน"'; noteEl.style.display = ''; }
			} else {
				if (posWrap) posWrap.style.display = '';
				if (wgWrap)  wgWrap.style.display  = '';
				if (noteEl)  noteEl.style.display  = 'none';
			}
		}
		tSel.addEventListener('change', sync);
		sync();
	})();
	</script>
<?php
	}
}
?>
</div>
