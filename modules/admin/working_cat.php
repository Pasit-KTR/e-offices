<?php
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);

$op     = (string)($_GET['op'] ?? '');
$action = (string)($_GET['action'] ?? '');

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);

// ตรวจสอบและเพิ่มคอลัมน์ sort_order ใน TB_WORKING_CAT อัตโนมัติ (รองรับฐานข้อมูลทุกปี)
$__wg_col_res = $db->select_query("SHOW COLUMNS FROM `" . TB_WORKING_CAT . "` LIKE 'sort_order'");
$__wg_has_sort = (bool)($__wg_col_res && $db->fetch($__wg_col_res));
if (!$__wg_has_sort) {
	@$db->select_query("ALTER TABLE `" . TB_WORKING_CAT . "` ADD COLUMN `sort_order` INT NOT NULL DEFAULT 0");
	$__wg_col_res2 = $db->select_query("SHOW COLUMNS FROM `" . TB_WORKING_CAT . "` LIKE 'sort_order'");
	$__wg_has_sort = (bool)($__wg_col_res2 && $db->fetch($__wg_col_res2));
}

$__wg_status_labels = array(
	'2'  => array('label' => 'กลุ่มผู้บริหารเขต',               'badge' => 'text-bg-danger'),
	'1'  => array('label' => 'กลุ่มงานสำนักงาน',                'badge' => 'text-bg-primary'),
	'4'  => array('label' => 'กลุ่มผู้อำนวยการโรงเรียน',         'badge' => 'text-bg-info text-dark'),
	'5'  => array('label' => 'กลุ่มรอง ผอ. ครูและบุคลากรโรงเรียน', 'badge' => 'text-bg-secondary'),
	'p1' => array('label' => 'ปิดการใช้งาน',                    'badge' => 'text-bg-light border text-danger'),
);
?>
<div class="container-xl py-3 px-2 px-md-3" style="max-width:1040px;">
<?php
//////////////////////////////////////////// 1. แสดงรายการกลุ่มงาน + เรียงลำดับ
if ($op === '') {
	$order_sql = 'ORDER BY ' . mo_workgroup_order_sql('', true);
	$mo_wg_msg = '';

	if ($__wg_has_sort && $_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['mo_wg_sort_action'])) {
		$act_sort = (string)$_POST['mo_wg_sort_action'];

		if ($act_sort === 'move') {
			$move_id = intval($_POST['wg_id'] ?? 0);
			$dir     = ((string)($_POST['dir'] ?? '') === 'up') ? -1 : 1;
			$res_ids = $db->select_query("SELECT id FROM `" . TB_WORKING_CAT . "` {$order_sql}");
			$ids = array();
			while ($res_ids && ($r = $db->fetch($res_ids))) {
				$ids[] = intval($r['id']);
			}
			$pos = array_search($move_id, $ids, true);
			if ($pos !== false) {
				$swap = $pos + $dir;
				if ($swap >= 0 && $swap < count($ids)) {
					$tmp = $ids[$pos];
					$ids[$pos] = $ids[$swap];
					$ids[$swap] = $tmp;
					foreach ($ids as $idx => $id_item) {
						$ord = $idx + 1;
						$db->update_db(TB_WORKING_CAT, array('sort_order' => $ord), " id='{$id_item}' ");
					}
					$mo_wg_msg = 'อัปเดตลำดับกลุ่มงานเรียบร้อยแล้ว';
				}
			}
		} elseif ($act_sort === 'save_all' && !empty($_POST['sort_val']) && is_array($_POST['sort_val'])) {
			$pairs = array();
			foreach ($_POST['sort_val'] as $k_id => $v_ord) {
				$id_i  = intval($k_id);
				$ord_i = intval($v_ord);
				if ($id_i > 0) {
					$pairs[] = array('id' => $id_i, 'ord' => $ord_i);
				}
			}
			usort($pairs, function($a, $b) {
				if ($a['ord'] === $b['ord']) return $a['id'] <=> $b['id'];
				return $a['ord'] <=> $b['ord'];
			});
			foreach ($pairs as $idx => $p) {
				$ord = $idx + 1;
				$db->update_db(TB_WORKING_CAT, array('sort_order' => $ord), " id='{$p['id']}' ");
			}
			$mo_wg_msg = 'บันทึกลำดับกลุ่มงานทั้งหมดเรียบร้อยแล้ว';
		}
	}

	$rows = array();
	$res_cat = $db->select_query("SELECT * FROM `" . TB_WORKING_CAT . "` {$order_sql}");
	while ($res_cat && ($r = $db->fetch($res_cat))) {
		$rows[] = $r;
	}
	$total_wg = count($rows);

	$wg_member_counts = array();
	$res_mc = $db->select_query("SELECT working, COUNT(*) AS cnt FROM `" . TB_user . "` WHERE status='1' GROUP BY working");
	while ($res_mc && ($mc = $db->fetch($res_mc))) {
		$wg_member_counts[intval($mc['working'] ?? 0)] = intval($mc['cnt'] ?? 0);
	}
?>
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
		<div>
			<h4 class="mb-0 fw-bold text-dark">
				🏢 จัดการกลุ่มงาน / สังกัด
				<span class="badge rounded-pill text-bg-primary align-middle ms-1"><?= number_format($total_wg) ?> กลุ่ม</span>
			</h4>
			<div class="text-muted small">กดปุ่ม ▲ / ▼ หรือกรอกเลขลำดับแล้วกด "บันทึกลำดับกลุ่มงาน" เพื่อกำหนดลำดับการแสดงผลทั้งระบบ</div>
		</div>
		<div class="d-flex flex-wrap gap-2">
			<a href="?name=admin&amp;file=working_cat&amp;op=workingcat_add" class="btn btn-primary btn-sm fw-semibold">+ เพิ่มกลุ่มงาน</a>
			<a href="?name=admin&amp;file=user_cp" class="btn btn-outline-primary btn-sm fw-semibold">👥 จัดการบุคลากรเขต</a>
			<a href="?name=admin&amp;file=main" class="btn btn-outline-secondary btn-sm">&larr; หน้าหลักผู้ดูแลระบบ</a>
		</div>
	</div>

	<?php if ($mo_wg_msg !== ''): ?>
		<div class="alert alert-success py-2 px-3 small fw-semibold mb-3"><?= htmlspecialchars($mo_wg_msg, ENT_QUOTES, 'UTF-8') ?></div>
	<?php endif; ?>

	<div class="card border-0 shadow-sm">
		<div class="card-header bg-light d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 px-3">
			<div class="fw-bold text-primary">📋 รายการกลุ่มงานทั้งหมด</div>
			<?php if ($__wg_has_sort && $total_wg > 1): ?>
				<button type="submit" form="moSortWgForm" class="btn btn-primary btn-sm fw-semibold px-3">💾 บันทึกลำดับกลุ่มงาน</button>
			<?php endif; ?>
		</div>
		<form method="post" action="?name=admin&amp;file=working_cat" id="moSortWgForm">
			<input type="hidden" name="mo_wg_sort_action" value="save_all">
		</form>
		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0 small">
				<thead class="table-light border-bottom">
					<tr class="text-secondary">
						<th class="text-center" style="width:136px;">ลำดับ</th>
						<th>ชื่อกลุ่มงาน / สังกัด</th>
						<th class="text-center" style="width:210px;">ประเภท / สถานะ</th>
						<th class="text-center" style="width:76px;">รหัส</th>
						<th class="text-center" style="width:116px;">จัดการ</th>
					</tr>
				</thead>
				<tbody>
				<?php if (empty($rows)): ?>
					<tr><td colspan="5" class="text-center text-muted py-4">ยังไม่มีรายการกลุ่มงาน</td></tr>
				<?php else: ?>
					<?php foreach ($rows as $idx => $cat):
						$cid    = intval($cat['id']);
						$seq    = $idx + 1;
						$cname  = trim((string)($cat['category_name'] ?? ''));
						$cstat  = (string)($cat['status'] ?? '');
						$clvl   = (string)($cat['level'] ?? $cid);
						$is_off = ($cstat === 'p1');
						$st_info = $__wg_status_labels[$cstat] ?? array('label' => ($is_off ? 'ปิดการใช้งาน' : 'ใช้งาน'), 'badge' => 'text-bg-success');
						$mcount = intval($wg_member_counts[$cid] ?? 0);
					?>
					<tr<?= $is_off ? ' class="table-light"' : '' ?>>
						<td class="text-center text-nowrap">
							<?php if ($__wg_has_sort): ?>
								<div class="d-inline-flex align-items-center gap-1">
									<input type="number" name="sort_val[<?= $cid ?>]" form="moSortWgForm" value="<?= $seq ?>" min="1" class="form-control form-control-sm text-center px-1" style="width:48px;" title="ลำดับกลุ่มงาน">
									<form method="post" action="?name=admin&amp;file=working_cat" class="d-inline">
										<input type="hidden" name="mo_wg_sort_action" value="move">
										<input type="hidden" name="wg_id" value="<?= $cid ?>">
										<input type="hidden" name="dir" value="up">
										<button type="submit" class="btn btn-outline-secondary btn-sm py-0 px-1" title="เลื่อนขึ้น"<?= $idx === 0 ? ' disabled' : '' ?>>▲</button>
									</form>
									<form method="post" action="?name=admin&amp;file=working_cat" class="d-inline">
										<input type="hidden" name="mo_wg_sort_action" value="move">
										<input type="hidden" name="wg_id" value="<?= $cid ?>">
										<input type="hidden" name="dir" value="down">
										<button type="submit" class="btn btn-outline-secondary btn-sm py-0 px-1" title="เลื่อนลง"<?= $idx === $total_wg - 1 ? ' disabled' : '' ?>>▼</button>
									</form>
								</div>
							<?php else: ?>
								<span class="text-muted fw-semibold"><?= $seq ?></span>
							<?php endif; ?>
						</td>
						<td>
							<div class="fw-semibold <?= $is_off ? 'text-danger text-decoration-line-through' : 'text-dark' ?>">
								<?= htmlspecialchars($cname, ENT_QUOTES, 'UTF-8') ?>
								<?php if ($mcount > 0): ?>
									<span class="badge rounded-pill text-bg-light border text-secondary fw-normal ms-1"><?= number_format($mcount) ?> คน</span>
								<?php endif; ?>
							</div>
						</td>
						<td class="text-center">
							<span class="badge rounded-pill <?= $st_info['badge'] ?>"><?= htmlspecialchars($st_info['label'], ENT_QUOTES, 'UTF-8') ?></span>
						</td>
						<td class="text-center text-muted font-monospace"><?= htmlspecialchars($clvl, ENT_QUOTES, 'UTF-8') ?></td>
						<td class="text-center text-nowrap">
							<a href="?name=admin&amp;file=working_cat&amp;op=workingcat_edit&amp;id=<?= $cid ?>" class="btn btn-outline-primary btn-sm py-0 px-2" title="แก้ไข">แก้ไข</a>
							<?php if ($mcount > 0): ?>
								<button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" title="ไม่สามารถลบได้ เนื่องจากยังมีสมาชิก <?= $mcount ?> คน" onclick="alert('ไม่สามารถลบกลุ่มงาน <?= htmlspecialchars($cname, ENT_QUOTES, 'UTF-8') ?> ได้ เนื่องจากยังมีบุคลากรสังกัดอยู่ <?= $mcount ?> คน กรุณาย้ายบุคลากรออกจากกลุ่มก่อน');">ลบ</button>
							<?php else: ?>
								<a href="?name=admin&amp;file=working_cat&amp;op=workingcat_del&amp;id=<?= $cid ?>" class="btn btn-outline-danger btn-sm py-0 px-2" title="ลบ" onclick="return confirm('คุณมั่นใจในการลบกลุ่มงาน <?= htmlspecialchars($cname, ENT_QUOTES, 'UTF-8') ?> ?');">ลบ</a>
							<?php endif; ?>
						</td>
					</tr>
					<?php endforeach; ?>
				<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php if ($__wg_has_sort && $total_wg > 1): ?>
		<div class="card-footer bg-white py-2 px-3 d-flex justify-content-end">
			<button type="submit" form="moSortWgForm" class="btn btn-primary btn-sm fw-semibold px-3">💾 บันทึกลำดับกลุ่มงาน</button>
		</div>
		<?php endif; ?>
	</div>
<?php
}
//////////////////////////////////////////// 2. บันทึกเพิ่มกลุ่มงาน
elseif ($op === 'workingcat_add' && $action === 'add') {
	if (CheckLevel($_SESSION['admin_user'], $op)) {
		$res_ms = $db->select_query("SELECT MAX(sort) AS max_s FROM `" . TB_WORKING_CAT . "`");
		$arr_ms = $res_ms ? $db->fetch($res_ms) : array();
		$next_sort = intval($arr_ms['max_s'] ?? 0) + 1;

		$insert_data = array(
			'category_name' => trim((string)($_POST['CATEGORY_NAME'] ?? '')),
			'level'         => trim((string)($_POST['LEVEL'] ?? '')),
			'status'        => trim((string)($_POST['STATUS'] ?? '1')),
			'sort'          => $next_sort,
		);
		if ($__wg_has_sort) {
			$res_mso = $db->select_query("SELECT MAX(sort_order) AS max_so FROM `" . TB_WORKING_CAT . "`");
			$arr_mso = $res_mso ? $db->fetch($res_mso) : array();
			$insert_data['sort_order'] = intval($arr_mso['max_so'] ?? 0) + 1;
		}
		$db->add_db(TB_WORKING_CAT, $insert_data);
		$db->closedb();
		if (function_exists('mo_ui_result_card')) {
			mo_ui_result_card('เพิ่มกลุ่มงานเรียบร้อยแล้ว', '?name=admin&file=working_cat', 'success', 1, $insert_data['category_name']);
		} else {
			echo '<div class="alert alert-success text-center my-4 fw-semibold">เพิ่มกลุ่มงานเรียบร้อยแล้ว <div class="mt-2"><a href="?name=admin&amp;file=working_cat" class="btn btn-primary btn-sm">กลับหน้ารายการกลุ่มงาน</a></div></div>';
		}
	} else {
		echo $PermissionFalse;
	}
}
//////////////////////////////////////////// 3. ฟอร์มเพิ่มกลุ่มงาน
elseif ($op === 'workingcat_add') {
	if (CheckLevel($_SESSION['admin_user'], $op)) {
		$res_last = $db->select_query("SELECT id FROM `" . TB_WORKING_CAT . "` ORDER BY id DESC LIMIT 1");
		$arr_last = $res_last ? $db->fetch($res_last) : array();
		$next_level = intval($arr_last['id'] ?? 0) + 1;
?>
	<div class="mx-auto" style="max-width:680px;">
		<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
			<h4 class="mb-0 fw-bold text-dark">➕ เพิ่มกลุ่มงานใหม่</h4>
			<a href="?name=admin&amp;file=working_cat" class="btn btn-outline-secondary btn-sm">&larr; กลับรายการกลุ่มงาน</a>
		</div>
		<div class="card border-0 shadow-sm">
			<div class="card-body p-3 p-md-4">
				<form name="myform" method="post" action="?name=admin&amp;file=working_cat&amp;op=workingcat_add&amp;action=add">
					<input type="hidden" name="LEVEL" value="<?= $next_level ?>">
					<div class="mb-3">
						<label class="form-label fw-semibold small" for="CATEGORY_NAME">ชื่อกลุ่มงาน <span class="text-danger">*</span></label>
						<input type="text" name="CATEGORY_NAME" id="CATEGORY_NAME" class="form-control" required placeholder="ระบุชื่อกลุ่มงาน / สังกัด">
					</div>
					<div class="mb-4">
						<label class="form-label fw-semibold small d-block">ประเภท / สิทธิการใช้ <span class="text-danger">*</span></label>
						<div class="row g-2">
							<?php
							$add_opts = array(
								'2' => 'กลุ่มผู้บริหารเขต',
								'1' => 'กลุ่มงานสำนักงาน',
								'4' => 'กลุ่มผู้อำนวยการโรงเรียน',
								'5' => 'กลุ่มรอง ผอ. ครู และบุคลากร',
							);
							foreach ($add_opts as $val => $lbl):
							?>
							<div class="col-12 col-sm-6">
								<label class="d-flex align-items-center gap-2 p-2 px-3 rounded border bg-light-subtle" style="cursor:pointer;">
									<input type="radio" class="form-check-input m-0" name="STATUS" value="<?= $val ?>"<?= $val === '1' ? ' checked' : '' ?>>
									<span class="small fw-semibold"><?= htmlspecialchars($lbl, ENT_QUOTES, 'UTF-8') ?></span>
								</label>
							</div>
							<?php endforeach; ?>
						</div>
					</div>
					<div class="d-grid d-sm-flex justify-content-sm-end gap-2">
						<a href="?name=admin&amp;file=working_cat" class="btn btn-outline-secondary">ยกเลิก</a>
						<button type="submit" name="submit" class="btn btn-primary fw-semibold px-4">💾 เพิ่มกลุ่มงาน</button>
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
//////////////////////////////////////////// 4. บันทึกแก้ไขกลุ่มงาน
elseif ($op === 'workingcat_edit' && $action === 'edit') {
	if (CheckLevel($_SESSION['admin_user'], $op)) {
		$edit_id = intval($_GET['id'] ?? 0);
		$cname   = trim((string)($_POST['CATEGORY_NAME'] ?? ''));
		$cstat   = trim((string)($_POST['STATUS'] ?? '1'));
		if ($edit_id > 0) {
			$db->update_db(TB_WORKING_CAT, array(
				'category_name' => $cname,
				'status'        => $cstat,
			), " id='{$edit_id}' ");
		}
		$db->closedb();
		if (function_exists('mo_ui_result_card')) {
			mo_ui_result_card('บันทึกการแก้ไขกลุ่มงานเรียบร้อยแล้ว', '?name=admin&file=working_cat', 'success', 1, $cname);
		} else {
			echo '<div class="alert alert-success text-center my-4 fw-semibold">บันทึกการแก้ไขกลุ่มงานเรียบร้อยแล้ว <div class="mt-2"><a href="?name=admin&amp;file=working_cat" class="btn btn-primary btn-sm">กลับหน้ารายการกลุ่มงาน</a></div></div>';
		}
	} else {
		echo $PermissionFalse;
	}
}
//////////////////////////////////////////// 5. ฟอร์มแก้ไขกลุ่มงาน
elseif ($op === 'workingcat_edit') {
	if (CheckLevel($_SESSION['admin_user'], $op)) {
		$edit_id = intval($_GET['id'] ?? 0);
		$res_c = $db->select_query("SELECT * FROM `" . TB_WORKING_CAT . "` WHERE id='{$edit_id}' LIMIT 1");
		$cat   = $res_c ? $db->fetch($res_c) : null;
		$db->closedb();
		if (!$cat) {
			echo '<div class="alert alert-danger my-3">ไม่พบข้อมูลกลุ่มงานที่ต้องการแก้ไข</div>';
		} else {
			$cur_status = (string)($cat['status'] ?? '1');
?>
	<div class="mx-auto" style="max-width:680px;">
		<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
			<h4 class="mb-0 fw-bold text-dark">✏️ แก้ไขกลุ่มงาน</h4>
			<a href="?name=admin&amp;file=working_cat" class="btn btn-outline-secondary btn-sm">&larr; กลับรายการกลุ่มงาน</a>
		</div>
		<div class="card border-0 shadow-sm">
			<div class="card-body p-3 p-md-4">
				<form name="myform" method="post" action="?name=admin&amp;file=working_cat&amp;op=workingcat_edit&amp;action=edit&amp;id=<?= $edit_id ?>">
					<div class="mb-3">
						<label class="form-label fw-semibold small" for="CATEGORY_NAME">ชื่อกลุ่มงาน <span class="text-danger">*</span></label>
						<input type="text" name="CATEGORY_NAME" id="CATEGORY_NAME" class="form-control" required value="<?= htmlspecialchars((string)($cat['category_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
					</div>
					<div class="mb-4">
						<label class="form-label fw-semibold small d-block">ประเภท / สถานะการใช้งาน <span class="text-danger">*</span></label>
						<div class="row g-2">
							<?php
							$edit_opts = array(
								'2'  => 'กลุ่มผู้บริหารเขต',
								'1'  => 'กลุ่มงานในสำนักงาน',
								'4'  => 'กลุ่มผู้อำนวยการโรงเรียน',
								'5'  => 'กลุ่มรอง ผอ. ครูและบุคลากรโรงเรียน',
								'p1' => 'ปิดการใช้งาน',
							);
							foreach ($edit_opts as $val => $lbl):
							?>
							<div class="col-12 col-sm-6">
								<label class="d-flex align-items-center gap-2 p-2 px-3 rounded border <?= $val === 'p1' ? 'border-danger-subtle bg-danger-subtle' : 'bg-light-subtle' ?>" style="cursor:pointer;">
									<input type="radio" class="form-check-input m-0" name="STATUS" value="<?= $val ?>"<?= $cur_status === $val ? ' checked' : '' ?>>
									<span class="small fw-semibold <?= $val === 'p1' ? 'text-danger' : '' ?>"><?= htmlspecialchars($lbl, ENT_QUOTES, 'UTF-8') ?></span>
								</label>
							</div>
							<?php endforeach; ?>
						</div>
					</div>
					<div class="d-grid d-sm-flex justify-content-sm-end gap-2">
						<a href="?name=admin&amp;file=working_cat" class="btn btn-outline-secondary">ยกเลิก</a>
						<button type="submit" name="submit" class="btn btn-primary fw-semibold px-4">💾 บันทึกการแก้ไข</button>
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
//////////////////////////////////////////// 6. ลบหลายรายการ
elseif ($op === 'workingcat_del' && $action === 'multidel') {
	if (CheckLevel($_SESSION['admin_user'], $op)) {
		$skipped = 0;
		foreach ((array)($_POST['list'] ?? array()) as $value) {
			$del_id = intval($value);
			if ($del_id > 0) {
				$cnt_m = intval($db->num_rows(TB_user, "id", " working='{$del_id}' AND status='1' "));
				if ($cnt_m > 0) {
					$skipped++;
					continue;
				}
				$db->del(TB_WORKING_CAT, " id='{$del_id}' ");
			}
		}
		$db->closedb();
		$msg_del = $skipped > 0
			? "ลบกลุ่มงานที่ไม่มีสมาชิกเรียบร้อยแล้ว (ข้าม {$skipped} กลุ่มที่ยังมีบุคลากรสังกัดอยู่)"
			: 'ลบกลุ่มงานที่เลือกเรียบร้อยแล้ว';
		if (function_exists('mo_ui_result_card')) {
			mo_ui_result_card($msg_del, '?name=admin&file=working_cat', $skipped > 0 ? 'warning' : 'success', 2);
		} else {
			echo '<div class="alert alert-success text-center my-4 fw-semibold">' . htmlspecialchars($msg_del, ENT_QUOTES, 'UTF-8') . ' <div class="mt-2"><a href="?name=admin&amp;file=working_cat" class="btn btn-primary btn-sm">กลับหน้ารายการกลุ่มงาน</a></div></div>';
		}
	} else {
		echo $PermissionFalse;
	}
}
//////////////////////////////////////////// 7. ลบรายการเดียว
elseif ($op === 'workingcat_del') {
	if (CheckLevel($_SESSION['admin_user'], $op)) {
		$del_id = intval($_GET['id'] ?? 0);
		if ($del_id > 0) {
			$cnt_m = intval($db->num_rows(TB_user, "id", " working='{$del_id}' AND status='1' "));
			if ($cnt_m > 0) {
				$db->closedb();
				$err_msg = "ไม่สามารถลบกลุ่มงานนี้ได้ เนื่องจากยังมีบุคลากรสังกัดอยู่ {$cnt_m} คน กรุณาย้ายบุคลากรออกจากกลุ่มก่อน";
				if (function_exists('mo_ui_result_card')) {
					mo_ui_result_card($err_msg, '?name=admin&file=working_cat', 'danger', 3);
				} else {
					echo '<div class="alert alert-danger text-center my-4 fw-semibold">' . htmlspecialchars($err_msg, ENT_QUOTES, 'UTF-8') . ' <div class="mt-2"><a href="?name=admin&amp;file=working_cat" class="btn btn-outline-danger btn-sm">กลับหน้ารายการกลุ่มงาน</a></div></div>';
				}
				return;
			}
			$db->del(TB_WORKING_CAT, " id='{$del_id}' ");
		}
		$db->closedb();
		if (function_exists('mo_ui_result_card')) {
			mo_ui_result_card('ลบกลุ่มงานเรียบร้อยแล้ว', '?name=admin&file=working_cat', 'success', 1);
		} else {
			echo '<div class="alert alert-success text-center my-4 fw-semibold">ลบกลุ่มงานเรียบร้อยแล้ว <div class="mt-2"><a href="?name=admin&amp;file=working_cat" class="btn btn-primary btn-sm">กลับหน้ารายการกลุ่มงาน</a></div></div>';
		}
	} else {
		echo $PermissionFalse;
	}
}
?>
</div>
