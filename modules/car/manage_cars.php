<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$__u_esc = mysql_real_escape_string((string)($_SESSION['user_user'] ?? ''));
$res_u = $db->select_query("SELECT * FROM `" . TB_user . "` WHERE username='{$__u_esc}' LIMIT 1");
$cur_u = $res_u ? $db->fetch($res_u) : array();
$actor_name = trim((string)($cur_u['category_name'] ?? $_SESSION['user_user'] ?? 'staff'));
$is_car_officer = (intval($cur_u['status'] ?? 0) === 1 && ((string)($cur_u['car'] ?? '') === '13' || (string)($cur_u['work'] ?? '') === '13'));

if (!$is_car_officer) {
	$db->closedb();
	echo '<div class="container-lg py-4"><div class="alert alert-danger border-0 shadow-sm"><strong>⛔ ไม่มีสิทธิ์เข้าถึง:</strong> หน้านี้สำหรับเจ้าหน้าที่ยานพาหนะ (จนท.จองรถ) เท่านั้น</div><a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a></div>';
	return;
}

$mo_msg = '';
$mo_err = '';
$edit_row = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	if (!mo_form_token_ok('car_manage_cars', (string)($_POST['mo_token'] ?? ''))) {
		$mo_err = 'แบบฟอร์มหมดอายุหรือส่งซ้ำ กรุณาลองใหม่อีกครั้ง';
	} else {
		$act = trim((string)($_POST['act'] ?? ''));

		if ($act === 'add') {
			$name = trim((string)($_POST['name'] ?? ''));
			if ($name === '') {
				$mo_err = 'กรุณาระบุหมายเลขทะเบียนรถยนต์';
			} else {
				$q_s = $db->select_query("SELECT MAX(sort) AS ms FROM `" . TB_TABAINCAR . "`");
				$r_s = $q_s ? $db->fetch($q_s) : null;
				$next_sort = intval($r_s['ms'] ?? 0) + 1;
				$ok = $db->add_db(TB_TABAINCAR, array(
					'name' => $name,
					'status' => '1',
					'sort' => $next_sort,
				));
				if ($ok) {
					$mo_msg = 'เพิ่มทะเบียนรถยนต์ "' . $name . '" เรียบร้อยแล้ว';
					if (function_exists('mo_sec_audit_log')) {
						mo_sec_audit_log('car_tabain_add', $actor_name, 'เพิ่มทะเบียนรถ: ' . $name, 'car_officer');
					}
				} else {
					$mo_err = 'ไม่สามารถเพิ่มทะเบียนรถยนต์ได้';
				}
			}
		} elseif ($act === 'edit') {
			$id = intval($_POST['id'] ?? 0);
			$name = trim((string)($_POST['name'] ?? ''));
			$status = (isset($_POST['status']) && (string)$_POST['status'] === '0') ? '0' : '1';
			if ($id <= 0 || $name === '') {
				$mo_err = 'ข้อมูลไม่ครบถ้วน กรุณาระบุหมายเลขทะเบียนรถยนต์';
			} else {
				$ok = $db->update_db(TB_TABAINCAR, array(
					'name' => $name,
					'status' => $status,
				), "id='{$id}'");
				if ($ok) {
					$mo_msg = 'บันทึกการแก้ไขทะเบียนรถยนต์เรียบร้อยแล้ว';
					if (function_exists('mo_sec_audit_log')) {
						mo_sec_audit_log('car_tabain_edit', $actor_name, 'แก้ไขทะเบียนรถ id=' . $id . ' name=' . $name . ' status=' . $status, 'car_officer');
					}
				} else {
					$mo_err = 'ไม่สามารถบันทึกการแก้ไขได้';
				}
			}
		} elseif ($act === 'toggle') {
			$id = intval($_POST['id'] ?? 0);
			$new_st = ((string)($_POST['new_status'] ?? '1') === '1') ? '1' : '0';
			if ($id > 0) {
				$ok = $db->update_db(TB_TABAINCAR, array('status' => $new_st), "id='{$id}'");
				if ($ok) {
					$mo_msg = ($new_st === '1') ? 'เปิดใช้งานรถยนต์เรียบร้อยแล้ว' : 'เปลี่ยนสถานะเป็นปิดปรับปรุงเรียบร้อยแล้ว';
					if (function_exists('mo_sec_audit_log')) {
						mo_sec_audit_log('car_tabain_toggle', $actor_name, 'เปลี่ยนสถานะรถ id=' . $id . ' status=' . $new_st, 'car_officer');
					}
				} else {
					$mo_err = 'ไม่สามารถเปลี่ยนสถานะได้';
				}
			}
		} elseif ($act === 'delete') {
			$id = intval($_POST['id'] ?? 0);
			if ($id > 0) {
				$q_info = $db->select_query("SELECT name FROM `" . TB_TABAINCAR . "` WHERE id='{$id}' LIMIT 1");
				$r_info = $q_info ? $db->fetch($q_info) : null;
				$ok = $db->del(TB_TABAINCAR, "id='{$id}'");
				if ($ok) {
					$mo_msg = 'ลบทะเบียนรถยนต์เรียบร้อยแล้ว';
					if (function_exists('mo_sec_audit_log')) {
						mo_sec_audit_log('car_tabain_delete', $actor_name, 'ลบทะเบียนรถ id=' . $id . ' name=' . trim((string)($r_info['name'] ?? '')), 'car_officer');
					}
				} else {
					$mo_err = 'ไม่สามารถลบทะเบียนรถยนต์ได้';
				}
			}
		} elseif ($act === 'move') {
			$id = intval($_POST['id'] ?? 0);
			$dir = trim((string)($_POST['dir'] ?? ''));
			if ($id > 0 && ($dir === 'up' || $dir === 'down')) {
				$q_all = $db->select_query("SELECT id, sort FROM `" . TB_TABAINCAR . "` ORDER BY sort ASC, id ASC");
				$all_ids = array();
				while ($q_all && ($r = $db->fetch($q_all))) {
					$all_ids[] = intval($r['id']);
				}
				$pos = array_search($id, $all_ids, true);
				if ($pos !== false) {
					$swap_pos = ($dir === 'up') ? ($pos - 1) : ($pos + 1);
					if ($swap_pos >= 0 && $swap_pos < count($all_ids)) {
						$tmp = $all_ids[$pos];
						$all_ids[$pos] = $all_ids[$swap_pos];
						$all_ids[$swap_pos] = $tmp;
						foreach ($all_ids as $idx => $cid) {
							$db->update_db(TB_TABAINCAR, array('sort' => ($idx + 1)), "id='{$cid}'");
						}
						$mo_msg = 'ปรับลำดับรถยนต์เรียบร้อยแล้ว';
					}
				}
			}
		}
	}
}

$edit_id = intval($_GET['edit_id'] ?? 0);
if ($edit_id > 0) {
	$q_ed = $db->select_query("SELECT * FROM `" . TB_TABAINCAR . "` WHERE id='{$edit_id}' LIMIT 1");
	$edit_row = $q_ed ? $db->fetch($q_ed) : null;
}

$rows = array();
$res = $db->select_query("SELECT * FROM `" . TB_TABAINCAR . "` ORDER BY sort ASC, id ASC");
while ($res && ($r = $db->fetch($res))) {
	$rows[] = $r;
}
$db->closedb();
$mo_token = mo_form_token_new('car_manage_cars');
?>
<div class="container-lg py-3 px-2 px-md-3" style="max-width:920px;">
	<?php
	mo_ui_page_header(
		'จัดการทะเบียนรถยนต์ส่วนกลาง',
		'เพิ่ม แก้ไข จัดลำดับ และเปิด/ปิดการใช้งานรถยนต์ส่วนกลาง (สำหรับเจ้าหน้าที่ยานพาหนะ)',
		array(
			array('label' => '← ศูนย์จัดการยานพาหนะ', 'href' => '?name=car&file=officer_home', 'class' => 'btn-outline-secondary'),
		)
	);
	mo_ui_alert($mo_msg, 'success');
	mo_ui_alert($mo_err, 'danger');
	?>

	<div class="card border-0 shadow-sm mb-4" style="border-radius:14px;">
		<div class="card-header bg-white border-bottom py-3 px-3 fw-bold text-dark">
			<?= $edit_row ? '✏️ แก้ไขทะเบียนรถยนต์' : '➕ เพิ่มทะเบียนรถยนต์ใหม่'; ?>
		</div>
		<div class="card-body p-3">
			<form method="post" action="?name=car&amp;file=manage_cars" class="row g-2 align-items-end">
				<input type="hidden" name="mo_token" value="<?= htmlspecialchars($mo_token, ENT_QUOTES, 'UTF-8'); ?>">
				<?php if ($edit_row): ?>
					<input type="hidden" name="act" value="edit">
					<input type="hidden" name="id" value="<?= intval($edit_row['id']); ?>">
					<div class="col-12 col-md-6">
						<label class="form-label small fw-semibold mb-1" for="car-name">หมายเลขทะเบียน / รายละเอียดรถ</label>
						<input type="text" id="car-name" name="name" class="form-control" required value="<?= htmlspecialchars(trim((string)($edit_row['name'] ?? '')), ENT_QUOTES, 'UTF-8'); ?>" placeholder="เช่น นข 1234 (รถตู้)">
					</div>
					<div class="col-12 col-md-3">
						<label class="form-label small fw-semibold mb-1" for="car-status">สถานะ</label>
						<select id="car-status" name="status" class="form-select">
							<option value="1"<?= (string)($edit_row['status'] ?? '1') === '1' ? ' selected' : ''; ?>>พร้อมใช้งาน</option>
							<option value="0"<?= (string)($edit_row['status'] ?? '1') === '0' ? ' selected' : ''; ?>>ปิดปรับปรุง / งดใช้</option>
						</select>
					</div>
					<div class="col-12 col-md-3 d-flex gap-2">
						<button type="submit" class="btn btn-primary fw-semibold flex-grow-1">บันทึกแก้ไข</button>
						<a href="?name=car&amp;file=manage_cars" class="btn btn-outline-secondary">ยกเลิก</a>
					</div>
				<?php else: ?>
					<input type="hidden" name="act" value="add">
					<div class="col-12 col-md-9">
						<label class="form-label small fw-semibold mb-1" for="car-name">หมายเลขทะเบียน / รายละเอียดรถ</label>
						<input type="text" id="car-name" name="name" class="form-control" required placeholder="เช่น นข 1234 กาญจนบุรี (รถตู้)">
					</div>
					<div class="col-12 col-md-3 d-grid">
						<button type="submit" class="btn btn-success fw-semibold">+ เพิ่มทะเบียนรถ</button>
					</div>
				<?php endif; ?>
			</form>
		</div>
	</div>

	<div class="card border-0 shadow-sm" style="border-radius:14px;">
		<div class="card-header bg-white border-bottom py-3 px-3 d-flex align-items-center justify-content-between">
			<span class="fw-bold text-dark">🚗 รายการทะเบียนรถยนต์ทั้งหมด</span>
			<span class="badge rounded-pill text-bg-primary"><?= count($rows); ?> คัน</span>
		</div>
		<div class="table-responsive">
			<table class="table table-hover table-bordered align-middle mb-0 small">
				<thead class="table-light">
					<tr>
						<th class="text-center" style="width:70px;">ลำดับ</th>
						<th>หมายเลขทะเบียนรถยนต์</th>
						<th class="text-center" style="width:120px;">สถานะ</th>
						<th class="text-center" style="width:120px;">จัดลำดับ</th>
						<th class="text-center" style="width:200px;">จัดการ</th>
					</tr>
				</thead>
				<tbody>
					<?php if (empty($rows)): ?>
						<tr><td colspan="5" class="text-center text-muted py-4">ยังไม่มีรายการทะเบียนรถยนต์</td></tr>
					<?php else: ?>
						<?php $total = count($rows); foreach ($rows as $idx => $r):
							$rid = intval($r['id']);
							$rname = trim((string)($r['name'] ?? ''));
							$is_on = ((string)($r['status'] ?? '0') === '1');
						?>
						<tr>
							<td class="text-center fw-semibold"><?= $idx + 1; ?></td>
							<td class="fw-semibold text-dark"><?= htmlspecialchars($rname, ENT_QUOTES, 'UTF-8'); ?></td>
							<td class="text-center">
								<?php if ($is_on): ?>
									<span class="badge text-bg-success">พร้อมใช้งาน</span>
								<?php else: ?>
									<span class="badge text-bg-secondary">ปิดปรับปรุง</span>
								<?php endif; ?>
							</td>
							<td class="text-center text-nowrap">
								<form method="post" action="?name=car&amp;file=manage_cars" class="d-inline">
									<input type="hidden" name="mo_token" value="<?= htmlspecialchars($mo_token, ENT_QUOTES, 'UTF-8'); ?>">
									<input type="hidden" name="act" value="move">
									<input type="hidden" name="id" value="<?= $rid; ?>">
									<input type="hidden" name="dir" value="up">
									<button type="submit" class="btn btn-outline-secondary btn-sm py-0 px-2"<?= $idx === 0 ? ' disabled' : ''; ?> title="เลื่อนขึ้น">▲</button>
								</form>
								<form method="post" action="?name=car&amp;file=manage_cars" class="d-inline">
									<input type="hidden" name="mo_token" value="<?= htmlspecialchars($mo_token, ENT_QUOTES, 'UTF-8'); ?>">
									<input type="hidden" name="act" value="move">
									<input type="hidden" name="id" value="<?= $rid; ?>">
									<input type="hidden" name="dir" value="down">
									<button type="submit" class="btn btn-outline-secondary btn-sm py-0 px-2"<?= $idx === $total - 1 ? ' disabled' : ''; ?> title="เลื่อนลง">▼</button>
								</form>
							</td>
							<td class="text-center text-nowrap">
								<a href="?name=car&amp;file=manage_cars&amp;edit_id=<?= $rid; ?>" class="btn btn-outline-primary btn-sm py-0 px-2">แก้ไข</a>
								<form method="post" action="?name=car&amp;file=manage_cars" class="d-inline">
									<input type="hidden" name="mo_token" value="<?= htmlspecialchars($mo_token, ENT_QUOTES, 'UTF-8'); ?>">
									<input type="hidden" name="act" value="toggle">
									<input type="hidden" name="id" value="<?= $rid; ?>">
									<input type="hidden" name="new_status" value="<?= $is_on ? '0' : '1'; ?>">
									<button type="submit" class="btn btn-outline-warning btn-sm py-0 px-2"><?= $is_on ? 'ปิดใช้' : 'เปิดใช้'; ?></button>
								</form>
								<form method="post" action="?name=car&amp;file=manage_cars" class="d-inline" onsubmit="return confirm('ยืนยันลบทะเบียนรถ <?= htmlspecialchars($rname, ENT_QUOTES, 'UTF-8'); ?> ?');">
									<input type="hidden" name="mo_token" value="<?= htmlspecialchars($mo_token, ENT_QUOTES, 'UTF-8'); ?>">
									<input type="hidden" name="act" value="delete">
									<input type="hidden" name="id" value="<?= $rid; ?>">
									<button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2">ลบ</button>
								</form>
							</td>
						</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>
