<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

$tkk1_id = intval($_GET['id'] ?? 0);

if (($_GET['op'] ?? '') == "tkk1_edit" && ($_GET['action'] ?? '') == "edit") {
	$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
	$__u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
	$res['user'] = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$__u_esc}' LIMIT 1");
	$arr['user'] = $db->fetch($res['user']);
	$cur_uid = intval($arr['user']['id'] ?? 0);

	$post_category = trim((string)($_POST['CATEGORY'] ?? ''));
	$post_comment1 = trim((string)($_POST['COMMENT1'] ?? ''));
	if ($post_category !== '' && ctype_digit($post_category)) {
		$post_category = (string)intval($post_category);
	}

	if (CheckLevelUser($_SESSION['user_user'], $_GET['op'])) {
		if ($post_category === '' || $post_comment1 === '') {
			$db->closedb();
			echo "<script language='javascript'>alert('กรุณาเลือกผู้รับและรายชื่อที่ต้องการเสนอแฟ้มให้ครบถ้วน');history.back();</script>";
			exit();
		}
		$db->update_db(TB_TKK1, array(
			"category"       => $post_category,
			"comment1"       => $post_comment1,
			"edit"           => "1",
			"enable_comment" => "1"
		), " id={$tkk1_id} ");
		$db->closedb();
	} else {
		$db->update_db(TB_TKK1, array(
			"category"       => $post_category,
			"comment1"       => $post_comment1,
			"edit"           => "1",
			"enable_comment" => "1"
		), " id={$tkk1_id} ");
		$db->closedb();
	}
	?>
	<div class="container py-5" style="max-width:520px;">
		<div class="card border-0 shadow-sm text-center p-4">
			<div class="mb-2" style="font-size:2.4rem;">✅</div>
			<h5 class="fw-bold text-success mb-2">ได้ทำการบันทึกเสนอแฟ้มเรียบร้อยแล้ว</h5>
			<div class="text-muted small">กำลังพากลับไปยังทะเบียนบันทึกเสนอแฟ้ม...</div>
		</div>
	</div>
	<meta http-equiv="refresh" content="1;url=?name=tkk1&file=sentok&op=tkk1_read&category=<?= $cur_uid ?>">
	<?php
} elseif (($_GET['op'] ?? '') == "tkk1_edit") {
	if (CheckLevelUser($_SESSION['user_user'], $_GET['op'])) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$res['tkk1'] = $db->select_query("SELECT * FROM " . TB_TKK1 . " WHERE id='{$tkk1_id}' LIMIT 1");
		$arr['tkk1'] = $db->fetch($res['tkk1']);

		$__u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
		$res['cur_u'] = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$__u_esc}' LIMIT 1");
		$cur_u = $db->fetch($res['cur_u']);
		$cur_uid = intval($cur_u['id'] ?? 0);

		$mo_dir_target = mo_active_director_target($db);
		$groups = array(
			'1' => array('title' => 'หัวหน้างาน',      'val' => 'หัวหน้างาน',      'sql' => "SELECT id, category_name FROM " . TB_user . " WHERE work='21' AND status='1' ORDER BY id"),
			'2' => array('title' => 'ผอ.กลุ่ม',        'val' => 'ผู้อำนวยการกลุ่ม', 'sql' => "SELECT id, category_name FROM " . TB_user . " WHERE odgroup='4' AND status='1' ORDER BY id"),
			'3' => array('title' => 'รองผู้อำนวยการ',  'val' => 'รองผู้อำนวยการ',  'sql' => "SELECT id, category_name FROM " . TB_user . " WHERE work='3' AND odpr!='D2' AND status!='2' ORDER BY id"),
		);
		foreach ($groups as $gk => $gcfg) {
			$members = array();
			$rg = $db->select_query($gcfg['sql']);
			while ($rg && ($mr = $db->fetch($rg))) {
				$members[] = $mr;
			}
			$groups[$gk]['members'] = $members;
		}

		// ดึงรายชื่อบุคลากรในสำนักงานจัดกลุ่มตามกลุ่มงาน (รองรับ sort_order / sort)
		$wg_has_sort_order = false;
		$wg_has_sort = false;
		$rwc = $db->select_query("SHOW COLUMNS FROM `" . TB_WORKING_CAT . "`");
		while ($rwc && ($col = $db->fetch($rwc))) {
			$fn = (string)($col['Field'] ?? '');
			if ($fn === 'sort_order') $wg_has_sort_order = true;
			if ($fn === 'sort') $wg_has_sort = true;
		}
		if ($wg_has_sort_order) {
			$wg_order = "(CASE WHEN sort_order > 0 THEN 0 ELSE 1 END) ASC, sort_order ASC, id ASC";
		} elseif ($wg_has_sort) {
			$wg_order = "(CASE WHEN sort > 0 THEN 0 ELSE 1 END) ASC, sort ASC, id ASC";
		} else {
			$wg_order = "id ASC";
		}

		$u_has_sort = false;
		$ruc = $db->select_query("SHOW COLUMNS FROM `" . TB_user . "` LIKE 'sort_order'");
		if ($ruc && $db->fetch($ruc)) {
			$u_has_sort = true;
		}
		$u_order = $u_has_sort
			? "working ASC, (CASE WHEN sort_order > 0 THEN 0 ELSE 1 END) ASC, sort_order ASC, level ASC, id ASC"
			: "working ASC, level ASC, id ASC";

		$staff_by_wg = array();
		$rsu = $db->select_query("SELECT id, category_name, posit, working FROM `" . TB_user . "` WHERE status='1' AND level > 1 ORDER BY {$u_order}");
		while ($rsu && ($su = $db->fetch($rsu))) {
			$wid = intval($su['working'] ?? 0);
			$staff_by_wg[$wid][] = array(
				'id'    => intval($su['id']),
				'name'  => trim((string)($su['category_name'] ?? '')),
				'posit' => trim((string)($su['posit'] ?? '')),
			);
		}

		$office_staff_groups = array();
		$rsw = $db->select_query("SELECT id, category_name FROM `" . TB_WORKING_CAT . "` WHERE status='1' ORDER BY {$wg_order}");
		while ($rsw && ($wg = $db->fetch($rsw))) {
			$wid = intval($wg['id']);
			if (empty($staff_by_wg[$wid])) continue;
			$office_staff_groups[] = array(
				'id'      => $wid,
				'name'    => trim((string)($wg['category_name'] ?? '')),
				'members' => $staff_by_wg[$wid],
			);
		}
		$db->closedb();
		?>
<style>
.mo-sent-card {
	border: 1px solid #e2e8f0;
	border-radius: 14px;
	box-shadow: 0 4px 18px rgba(15, 23, 42, 0.06);
	overflow: hidden;
	background: #fff;
}
.mo-sent-header {
	background: linear-gradient(135deg, #f8fafc 0%, #eef2ff 100%);
	border-bottom: 1px solid #e2e8f0;
	padding: 16px 20px;
}
.mo-sent-pill {
	display: flex;
	align-items: center;
	gap: 8px;
	padding: 11px 13px;
	border: 1.5px solid #e2e8f0;
	border-radius: 10px;
	background: #fff;
	cursor: pointer;
	transition: all .15s ease;
	font-weight: 600;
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
	box-shadow: 0 0 0 2px rgba(11, 92, 173, 0.14);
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
	gap: 10px;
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

<div class="container py-3 px-2 px-md-3" style="max-width:760px;">
	<form name="myform" method="post" action="?name=tkk1&file=sent&op=tkk1_edit&action=edit&id=<?= $tkk1_id ?>" onsubmit="return moSentValidate();">
		<div class="mo-sent-card">
			<div class="mo-sent-header d-flex flex-wrap align-items-center justify-content-between gap-2">
				<div>
					<h5 class="mb-0 fw-bold text-dark">📤 เสนอแฟ้มบันทึกข้อความ</h5>
					<div class="text-muted small">เลือกตำแหน่งผู้รับที่ต้องการเสนอ 1 รายการ แล้วเลือกรายชื่อ</div>
				</div>
				<a href="javascript:NewWindow('popup2.php?name=tkk1&file=readtkk1&id=<?= $tkk1_id ?>','acepopup','1024','720','center','front');" class="btn btn-outline-secondary btn-sm">
					ดูตัวอย่างบันทึก
				</a>
			</div>

			<div class="p-3 p-md-4">
				<?php if (!empty($arr['tkk1']['topic'])): ?>
					<div class="p-3 rounded-3 bg-light border mb-3">
						<div class="small text-muted mb-1">เรื่องที่จะเสนอแฟ้ม</div>
						<div class="fw-semibold text-dark"><?= $arr['tkk1']['topic'] ?></div>
					</div>
				<?php endif; ?>

				<div class="fw-semibold text-secondary small mb-2">1. เลือกตำแหน่งที่ต้องการเสนอ (เลือก 1 รายการ)</div>
				<div class="row g-2">
					<?php
					$order_keys = array('1', '2', '3');
					foreach ($order_keys as $idx => $gk):
						$g = $groups[$gk];
					?>
						<div class="col-6 col-md-4">
							<label class="mo-sent-pill" for="chk_g<?= $gk ?>">
								<input type="checkbox" class="form-check-input m-0 mo-sent-chk" name="COMMENT1" id="chk_g<?= $gk ?>" value="<?= htmlspecialchars($g['val'], ENT_QUOTES, 'UTF-8') ?>" onclick="moSentSelectGroup(this, '<?= $gk ?>')">
								<span><?= htmlspecialchars($g['title'], ENT_QUOTES, 'UTF-8') ?></span>
							</label>
						</div>
					<?php endforeach; ?>
					<div class="col-6 col-md-4">
						<label class="mo-sent-pill" for="chk_gdir">
							<input type="checkbox" class="form-check-input m-0 mo-sent-chk" name="COMMENT1" id="chk_gdir" value="<?= htmlspecialchars($mo_dir_target['label_type'], ENT_QUOTES, 'UTF-8') ?>" onclick="moSentSelectGroup(this, 'dir')">
							<span>ผู้อำนวยการ/รักษาการ</span>
						</label>
					</div>
					<div class="col-6 col-md-4">
						<label class="mo-sent-pill" for="chk_g6">
							<input type="checkbox" class="form-check-input m-0 mo-sent-chk" name="COMMENT1" id="chk_g6" value="บุคลากรในสำนักงาน" onclick="moSentSelectGroup(this, '6')">
							<span>บุคลากรในสำนักงาน</span>
						</label>
					</div>
				</div>

				<div id="groupdir" class="mo-sent-box" style="display:none;">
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

				<?php foreach ($order_keys as $gk): $g = $groups[$gk]; ?>
					<div id="group<?= $gk ?>" class="mo-sent-box" style="display:none;">
						<div class="small fw-semibold text-primary mb-2">
							2. เลือกรายชื่อ (<?= htmlspecialchars($g['title'], ENT_QUOTES, 'UTF-8') ?>)
						</div>
						<?php if (empty($g['members'])): ?>
							<div class="text-muted small py-2">ไม่พบรายชื่อในตำแหน่งนี้</div>
						<?php else: ?>
							<div class="row g-2">
								<?php foreach ($g['members'] as $m):
									$mid = intval($m['id']);
									$mnm = htmlspecialchars((string)$m['category_name'], ENT_QUOTES, 'UTF-8');
								?>
									<div class="col-12 col-md-6">
										<label class="mo-sent-person">
											<input type="radio" class="form-check-input m-0" name="CATEGORY" value="<?= $mid ?>" onchange="moSentHighlightPerson(this)">
											<span><?= $mnm ?></span>
										</label>
									</div>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>

				<div id="group6" class="mo-sent-box" style="display:none;">
					<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
						<div class="small fw-semibold text-primary">
							2. เลือกรายชื่อ (บุคลากรในสำนักงาน)
						</div>
						<span id="mo-staff-selected-badge" class="badge rounded-pill text-bg-primary d-none"></span>
					</div>
					<?php if (empty($office_staff_groups)): ?>
						<div class="text-muted small py-2">ไม่พบรายชื่อบุคลากรในสำนักงาน</div>
					<?php else: ?>
						<input type="text" id="mo-staff-search" class="form-control form-control-sm mb-2" placeholder="🔍 พิมพ์ค้นหาชื่อบุคลากร ตำแหน่ง หรือกลุ่มงาน..." oninput="moSentFilterStaff(this.value)">
						<div class="border rounded-3 p-2 bg-white" style="max-height:360px;overflow-y:auto;">
							<?php foreach ($office_staff_groups as $wg):
								$wg_name = htmlspecialchars($wg['name'], ENT_QUOTES, 'UTF-8');
							?>
								<div class="mo-staff-group mb-2 border rounded-3 overflow-hidden bg-white">
									<div class="d-flex align-items-center justify-content-between px-3 py-2 bg-light border-bottom">
										<span class="small fw-bold text-primary">👥 <?= $wg_name ?></span>
										<span class="badge rounded-pill text-bg-light border text-secondary fw-normal"><?= count($wg['members']) ?> คน</span>
									</div>
									<div class="p-2 row row-cols-1 row-cols-sm-2 g-2">
										<?php foreach ($wg['members'] as $m):
											$mid = intval($m['id']);
											$mnm = htmlspecialchars($m['name'], ENT_QUOTES, 'UTF-8');
											$mpos = htmlspecialchars($m['posit'], ENT_QUOTES, 'UTF-8');
											$search_key = htmlspecialchars(mb_strtolower($m['name'] . ' ' . $m['posit'] . ' ' . $wg['name'], 'UTF-8'), ENT_QUOTES, 'UTF-8');
										?>
											<div class="col mo-staff-item" data-search="<?= $search_key ?>">
												<label class="mo-sent-person h-100">
													<input type="radio" class="form-check-input m-0 flex-shrink-0" name="CATEGORY" value="<?= $mid ?>" data-staff-name="<?= $mnm ?>" onchange="moSentHighlightPerson(this)">
													<span class="d-flex flex-column lh-sm">
														<span><?= $mnm ?></span>
														<?php if ($mpos !== ''): ?>
															<span class="text-muted fw-normal" style="font-size:0.78rem;"><?= $mpos ?></span>
														<?php endif; ?>
													</span>
												</label>
											</div>
										<?php endforeach; ?>
									</div>
								</div>
							<?php endforeach; ?>
							<div id="mo-staff-empty" class="text-center text-muted small py-3 d-none">
								ไม่พบบุคลากรที่ตรงกับคำค้นหา
							</div>
						</div>
					<?php endif; ?>
				</div>

				<input type="hidden" name="POSTED" value="<?= $cur_uid ?>">

				<div class="row g-2 mt-4 pt-3 border-top">
					<div class="col-6 col-md-auto ms-md-auto">
						<button type="button" class="btn btn-outline-secondary w-100 px-4 py-2 fw-semibold" style="min-height:44px;" onclick="history.back();">
							&larr; ย้อนกลับ
						</button>
					</div>
					<div class="col-6 col-md-auto">
						<button type="submit" name="submit" class="btn btn-outline-primary w-100 px-5 py-2 fw-semibold" style="min-height:44px;">
							บันทึกเสนอแฟ้ม
						</button>
					</div>
				</div>
			</div>
		</div>
	</form>
</div>

<script type="text/javascript">
function moSentSelectGroup(checkboxEl, groupNum) {
	var allChecks = document.querySelectorAll('.mo-sent-chk');
	for (var i = 0; i < allChecks.length; i++) {
		if (allChecks[i] !== checkboxEl) {
			allChecks[i].checked = false;
		}
		var pill = allChecks[i].closest('.mo-sent-pill');
		if (pill) {
			pill.classList.toggle('is-active', allChecks[i].checked);
		}
	}

	var allGroups = ['group1', 'group2', 'group3', 'groupdir', 'group6'];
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
			if (allGroups[g] === 'group6') {
				var searchEl = document.getElementById('mo-staff-search');
				if (searchEl && searchEl.value !== '') {
					searchEl.value = '';
					moSentFilterStaff('');
				}
				var badgeEl = document.getElementById('mo-staff-selected-badge');
				if (badgeEl) {
					badgeEl.textContent = '';
					badgeEl.classList.add('d-none');
				}
			}
		} else if (radios.length === 1) {
			radios[0].checked = true;
			var singleItem = radios[0].closest('.mo-sent-person');
			if (singleItem) singleItem.classList.add('is-selected');
		}
	}
}

function moSentHighlightPerson(radioEl) {
	var allItems = document.querySelectorAll('.mo-sent-person');
	for (var i = 0; i < allItems.length; i++) {
		allItems[i].classList.remove('is-selected');
	}
	var item = radioEl.closest('.mo-sent-person');
	if (item && radioEl.checked) {
		item.classList.add('is-selected');
	}
	var badgeEl = document.getElementById('mo-staff-selected-badge');
	if (badgeEl) {
		var staffName = radioEl.getAttribute('data-staff-name');
		if (radioEl.checked && staffName) {
			badgeEl.textContent = 'เลือกแล้ว: ' + staffName;
			badgeEl.classList.remove('d-none');
		} else {
			badgeEl.textContent = '';
			badgeEl.classList.add('d-none');
		}
	}
}

function moSentFilterStaff(q) {
	q = (q || '').trim().toLowerCase();
	var totalShown = 0;
	var groups = document.querySelectorAll('#group6 .mo-staff-group');
	for (var i = 0; i < groups.length; i++) {
		var grp = groups[i];
		var shown = 0;
		var items = grp.querySelectorAll('.mo-staff-item');
		for (var j = 0; j < items.length; j++) {
			var ok = !q || (items[j].getAttribute('data-search') || '').indexOf(q) !== -1;
			items[j].style.display = ok ? '' : 'none';
			if (ok) shown++;
		}
		grp.style.display = shown > 0 ? '' : 'none';
		totalShown += shown;
	}
	var emptyEl = document.getElementById('mo-staff-empty');
	if (emptyEl) {
		emptyEl.classList.toggle('d-none', totalShown > 0);
	}
}

function moSentValidate() {
	if (!document.querySelector('.mo-sent-chk:checked')) {
		alert('กรุณาเลือกตำแหน่งที่ต้องการเสนอ 1 รายการ');
		return false;
	}
	if (!document.querySelector('input[name="CATEGORY"]:checked')) {
		alert('กรุณาเลือกรายชื่อผู้รับเสนอแฟ้ม');
		return false;
	}
	return true;
}
</script>
		<?php
	} else {
		echo $PermissionFalse;
	}
}
?>
