<?php
$MO_ADMIN_PIN_PAGE = true;
$is_admin = !empty($_SESSION['admin_user']);
$actor_name = '';
$my_working = 0;

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$me = null;
if (!empty($_SESSION['user_user'])) {
	$__u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
	$res_me = $db->select_query("SELECT id, category_name, work, odgroup, working, status FROM " . TB_user . " WHERE username='{$__u_esc}' LIMIT 1");
	$me = $res_me ? $db->fetch($res_me) : null;
	if ($me) {
		$my_working = intval($me['working'] ?? 0);
	}
}
if ($is_admin) {
	CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);
	$actor_name = ($me && !empty($me['category_name'])) ? (string)$me['category_name'] : (string)$_SESSION['admin_user'];
} else {
	CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
	if (!$me || intval($me['status'] ?? 0) !== 1 || ((string)($me['work'] ?? '') !== '4' && (string)($me['odgroup'] ?? '') !== '4') || $my_working <= 0) {
		echo $PermissionFalse;
		return;
	}
	$actor_name = (string)($me['category_name'] ?? $_SESSION['user_user']);
}

$wg_name = '';
if ($my_working > 0 && defined('TB_WORKING_CAT')) {
	$res_wk = $db->select_query("SELECT category_name FROM " . TB_WORKING_CAT . " WHERE id='{$my_working}' LIMIT 1");
	$wk_r = $res_wk ? $db->fetch($res_wk) : null;
	$wg_name = trim((string)($wk_r['category_name'] ?? ''));
}

$mo_msg = '';
$mo_err = '';
if (($_GET['op'] ?? '') === 'minepass_edit' && ($_GET['action'] ?? '') === 'edit' && $_SERVER['REQUEST_METHOD'] === 'POST') {
	$target_id = intval($_GET['id'] ?? ($_POST['id'] ?? 0));
	$new_val = ((string)($_POST['ODGROUP'] ?? '') === '4') ? '4' : '1';
	if ($target_id <= 0) {
		$mo_err = 'ไม่พบข้อมูลบุคลากรที่ต้องการแก้ไข';
	} else {
		$res_t = $db->select_query("SELECT id, category_name, working FROM " . TB_user . " WHERE id='{$target_id}' LIMIT 1");
		$target = $res_t ? $db->fetch($res_t) : null;
		if (!$target) {
			$mo_err = 'ไม่พบข้อมูลบุคลากรที่ต้องการแก้ไข';
		} elseif ($my_working > 0 && intval($target['working'] ?? 0) !== $my_working) {
			$mo_err = 'ไม่สามารถแก้ไขบุคลากรต่างกลุ่มงานได้';
		} else {
			$db->update_db(TB_user, array(
				'odgroup'     => $new_val,
				'update_date' => (string)time(),
			), " id='{$target_id}' ");
			$st_txt = ($new_val === '4') ? 'ปฏิบัติหน้าที่แทน ผอ.กลุ่ม' : 'ยกเลิกการปฏิบัติหน้าที่แทน ผอ.กลุ่ม';
			$mo_msg = 'อัปเดตสถานะของ ' . ($target['category_name'] ?? '') . ' (' . $st_txt . ') เรียบร้อยแล้ว';
			if (function_exists('mo_sec_audit_log')) {
				mo_sec_audit_log('role_odgroup_change', $actor_name, ($target['category_name'] ?? '') . ' => ' . $st_txt, $is_admin ? 'admin' : 'user');
			}
		}
	}
}

$where_sql = "status='1' AND level > 1";
if ($my_working > 0) {
	$where_sql .= " AND working='{$my_working}'";
}
$res_list = $db->select_query("SELECT id, category_name, posit, odgroup, working FROM " . TB_user . " WHERE {$where_sql} ORDER BY level ASC, id ASC");
$rows = array();
while ($res_list && ($r = $db->fetch($res_list))) {
	$rows[] = $r;
}
$db->closedb();
?>
<div class="container-md py-3 px-0" style="max-width:860px;">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">👔 จัดการผู้ปฏิบัติงานแทน ผอ.กลุ่ม</h4>
			<div class="text-muted small"><?= $wg_name !== '' ? htmlspecialchars($wg_name, ENT_QUOTES, 'UTF-8') : 'บุคลากรในกลุ่มงาน' ?> · เลือกสถานะการปฏิบัติหน้าที่แทน ผอ.กลุ่ม แล้วกดบันทึก</div>
		</div>
		<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
	</div>

	<?php if ($mo_msg !== ''): ?><div class="alert alert-success py-2 px-3 small fw-semibold"><?= htmlspecialchars($mo_msg, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
	<?php if ($mo_err !== ''): ?><div class="alert alert-danger py-2 px-3 small fw-semibold"><?= htmlspecialchars($mo_err, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

	<?php if (empty($rows)): ?>
		<div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">ไม่พบรายชื่อบุคลากรในกลุ่มงาน</div></div>
	<?php else: ?>
		<div class="card border-0 shadow-sm">
			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0 small">
					<thead class="table-light border-bottom">
						<tr class="text-secondary">
							<th class="text-center" style="width:52px;">ที่</th>
							<th>ชื่อ - นามสกุล</th>
							<th class="text-center" style="width:170px;">สถานะปัจจุบัน</th>
							<th class="text-center" style="width:270px;">จัดการสิทธิ์</th>
						</tr>
					</thead>
					<tbody>
					<?php $i = 1; foreach ($rows as $r):
						$rid = intval($r['id']);
						$is_od = ((string)($r['odgroup'] ?? '') === '4');
					?>
						<tr>
							<td class="text-center text-muted fw-semibold"><?= $i++ ?></td>
							<td>
								<div class="fw-semibold text-dark"><?= htmlspecialchars((string)$r['category_name'], ENT_QUOTES, 'UTF-8') ?></div>
								<?php if (!empty($r['posit'])): ?><div class="text-muted" style="font-size:11.5px;"><?= htmlspecialchars((string)$r['posit'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
							</td>
							<td class="text-center">
								<?php if ($is_od): ?>
									<span class="badge rounded-pill text-bg-primary">ปฏิบัติหน้าที่แทน ผอ.กลุ่ม</span>
								<?php else: ?>
									<span class="text-muted">-</span>
								<?php endif; ?>
							</td>
							<td class="text-center">
								<form method="post" action="?name=admin&amp;file=user_cp_odgroup1&amp;op=minepass_edit&amp;action=edit&amp;id=<?= $rid ?>" class="d-inline-flex align-items-center gap-2">
									<label class="form-check-label d-inline-flex align-items-center gap-1" style="cursor:pointer;">
										<input type="radio" name="ODGROUP" value="4" class="form-check-input m-0"<?= $is_od ? ' checked' : '' ?>>
										<span>ปฏิบัติแทน</span>
									</label>
									<label class="form-check-label d-inline-flex align-items-center gap-1" style="cursor:pointer;">
										<input type="radio" name="ODGROUP" value="1" class="form-check-input m-0"<?= !$is_od ? ' checked' : '' ?>>
										<span>ปกติ</span>
									</label>
									<button type="submit" class="btn btn-outline-primary btn-sm py-0 px-2">บันทึก</button>
								</form>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
	<?php endif; ?>
</div>
