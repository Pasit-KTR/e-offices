<?php
$is_admin = !empty($_SESSION['admin_user']);
$actor_name = '';
$my_working = 0;

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$me = null;
if (!empty($_SESSION['user_user'])) {
	$__u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
	$res_me = $db->select_query("SELECT id, category_name, work, odgroup, working, status FROM `" . TB_user . "` WHERE username='{$__u_esc}' LIMIT 1");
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
	$res_wk = $db->select_query("SELECT category_name FROM `" . TB_WORKING_CAT . "` WHERE id='{$my_working}' LIMIT 1");
	$wk_r = $res_wk ? $db->fetch($res_wk) : null;
	$wg_name = trim((string)($wk_r['category_name'] ?? ''));
}

if (empty($_SESSION['mo_unit_head_csrf'])) {
	$_SESSION['mo_unit_head_csrf'] = bin2hex(random_bytes(16));
}
$csrf_token = (string)$_SESSION['mo_unit_head_csrf'];

$mo_msg = '';
$mo_err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['op'] ?? '') === 'toggle_unit_head') {
	$posted_csrf = (string)($_POST['csrf_token'] ?? '');
	$target_id   = intval($_POST['target_id'] ?? 0);
	$enable_head = ((string)($_POST['is_unit_head'] ?? '0') === '1');

	if ($posted_csrf === '' || !hash_equals($csrf_token, $posted_csrf)) {
		$mo_err = 'เซสชันหมดอายุ กรุณารีเฟรชหน้าแล้วลองใหม่อีกครั้ง';
	} elseif ($target_id <= 0) {
		$mo_err = 'ไม่พบข้อมูลบุคลากรที่ต้องการแก้ไข';
	} else {
		$res_t = $db->select_query("SELECT id, username, category_name, work, level, working FROM `" . TB_user . "` WHERE id='{$target_id}' LIMIT 1");
		$target = $res_t ? $db->fetch($res_t) : null;
		if (!$target) {
			$mo_err = 'ไม่พบข้อมูลบุคลากรที่ต้องการแก้ไข';
		} elseif ($my_working > 0 && intval($target['working'] ?? 0) !== $my_working) {
			$mo_err = 'ไม่สามารถแต่งตั้งบุคลากรต่างกลุ่มงานได้';
		} elseif (in_array((string)($target['work'] ?? ''), array('2', '3', '4'), true)) {
			$mo_err = 'ไม่สามารถเปลี่ยนระดับสิทธิ์ของผู้บริหารหรือ ผอ.กลุ่ม จากหน้านี้ได้';
		} else {
			$new_work  = $enable_head ? '21' : '5';
			$new_level = '5';
			$auth_db   = function_exists('mo_user_auth_db') ? (string)mo_user_auth_db() : '';
			$target_dbs = array_values(array_unique(array_filter(array(DB_NAME, $auth_db))));
			$uname_esc = mysql_real_escape_string((string)($target['username'] ?? ''));

			foreach ($target_dbs as $tdb) {
				$db->connectdb($tdb, DB_USERNAME, DB_PASSWORD);
				$__where = " id='{$target_id}' ";
				if ($tdb !== DB_NAME && $uname_esc !== '') {
					$__chk = $db->select_query("SELECT id FROM `" . TB_user . "` WHERE id='{$target_id}' AND username='{$uname_esc}' LIMIT 1");
					if (!$__chk || !$db->fetch($__chk)) {
						$__by_un = $db->select_query("SELECT id FROM `" . TB_user . "` WHERE username='{$uname_esc}' LIMIT 1");
						if ($__by_un && ($__r_un = $db->fetch($__by_un))) {
							$__where = " id='" . intval($__r_un['id']) . "' ";
						}
					}
				}
				$db->update_db(TB_user, array(
					'work'        => $new_work,
					'level'       => $new_level,
					'update_date' => (string)time(),
				), $__where);
			}
			$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);

			$role_txt = $enable_head ? '4. หัวหน้างาน' : '5. เจ้าหน้าที่สำนักงาน';
			$mo_msg = 'อัปเดตสิทธิ์ของ ' . ($target['category_name'] ?? '') . ' เป็น "' . $role_txt . '" เรียบร้อยแล้ว';
			if (function_exists('mo_sec_audit_log')) {
				mo_sec_audit_log('role_unit_head_change', $actor_name, ($target['category_name'] ?? '') . ' => ' . $role_txt, $is_admin ? 'admin' : 'user');
			}
		}
	}
}

$auth_db_list = function_exists('mo_user_auth_db') ? (string)mo_user_auth_db() : '';
$auth_roles_by_un = array();
if ($auth_db_list !== '' && $auth_db_list !== DB_NAME && $my_working > 0) {
	$db->connectdb($auth_db_list, DB_USERNAME, DB_PASSWORD);
	$q_ar = $db->select_query("SELECT username, work, level, odgroup FROM `" . TB_user . "` WHERE working='{$my_working}' AND level > 3 AND status != '2'");
	while ($q_ar && ($ar = $db->fetch($q_ar))) {
		$un_k = (string)($ar['username'] ?? '');
		if ($un_k !== '') $auth_roles_by_un[$un_k] = $ar;
	}
	$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
}

$user_order_sql = function_exists('mo_user_order_sql') ? mo_user_order_sql('', true) : 'level ASC, id ASC';
$where_sql = "status='1' AND level > 3";
if ($my_working > 0) {
	$where_sql .= " AND working='{$my_working}'";
}
$res_list = $db->select_query("SELECT id, username, category_name, posit, work, level, odgroup, working FROM `" . TB_user . "` WHERE {$where_sql} ORDER BY {$user_order_sql}");
$rows = array();
while ($res_list && ($r = $db->fetch($res_list))) {
	$un_k = (string)($r['username'] ?? '');
	if ($un_k !== '' && isset($auth_roles_by_un[$un_k])) {
		foreach (array('work', 'level', 'odgroup') as $rk) {
			if (array_key_exists($rk, $auth_roles_by_un[$un_k])) {
				$r[$rk] = $auth_roles_by_un[$un_k][$rk];
			}
		}
	}
	$rows[] = $r;
}
$db->closedb();
?>
<style>
.mo-uh-switch {
	position: relative;
	display: inline-flex;
	align-items: center;
	gap: 10px;
	cursor: pointer;
	user-select: none;
	margin: 0;
}
.mo-uh-switch input {
	position: absolute;
	opacity: 0;
	width: 0;
	height: 0;
}
.mo-uh-slider {
	position: relative;
	display: inline-block;
	width: 52px;
	height: 28px;
	background-color: #dc3545;
	border-radius: 999px;
	transition: background-color 0.2s ease;
	box-shadow: inset 0 1px 3px rgba(0, 0, 0, 0.2);
}
.mo-uh-slider::before {
	content: "";
	position: absolute;
	width: 22px;
	height: 22px;
	left: 3px;
	top: 3px;
	background-color: #ffffff;
	border-radius: 50%;
	transition: transform 0.2s ease;
	box-shadow: 0 1px 3px rgba(0, 0, 0, 0.25);
}
.mo-uh-switch input:checked + .mo-uh-slider {
	background-color: #198754;
}
.mo-uh-switch input:checked + .mo-uh-slider::before {
	transform: translateX(24px);
}
.mo-uh-switch input:focus-visible + .mo-uh-slider {
	outline: 2px solid #0d6efd;
	outline-offset: 2px;
}
.mo-uh-label-off {
	color: #dc3545;
	font-weight: 600;
	font-size: 12.5px;
}
.mo-uh-label-on {
	color: #198754;
	font-weight: 600;
	font-size: 12.5px;
}
</style>

<div class="container-md py-3 px-0" style="max-width:900px;">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">👥 แต่งตั้งหัวหน้างาน</h4>
			<div class="text-muted small">
				<?= $wg_name !== '' ? htmlspecialchars($wg_name, ENT_QUOTES, 'UTF-8') : 'บุคลากรในกลุ่มงาน' ?>
				· สลับสวิตช์: <span class="text-danger fw-semibold">ปิด = 5. เจ้าหน้าที่สำนักงาน</span> / <span class="text-success fw-semibold">เปิด = 4. หัวหน้างาน</span>
			</div>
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
							<th class="text-center" style="width:190px;">ระดับสิทธิ์ปัจจุบัน</th>
							<th class="text-center" style="width:240px;">เปิด / ปิด หัวหน้างาน</th>
						</tr>
					</thead>
					<tbody>
					<?php $i = 1; foreach ($rows as $r):
						$rid = intval($r['id']);
						$w_val = (string)($r['work'] ?? '');
						$is_group_head = in_array($w_val, array('2', '3', '4'), true);
						$is_unit_head  = ($w_val === '21');
					?>
						<tr>
							<td class="text-center text-muted fw-semibold"><?= $i++ ?></td>
							<td>
								<div class="fw-semibold text-dark"><?= htmlspecialchars((string)$r['category_name'], ENT_QUOTES, 'UTF-8') ?></div>
								<?php if (!empty($r['posit'])): ?><div class="text-muted" style="font-size:11.5px;"><?= htmlspecialchars((string)$r['posit'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
							</td>
							<td class="text-center">
								<?php if ($w_val === '4'): ?>
									<span class="badge rounded-pill text-bg-primary">3. ผอ.กลุ่ม</span>
								<?php elseif ($w_val === '2'): ?>
									<span class="badge rounded-pill text-bg-danger">1. ผู้อำนวยการ</span>
								<?php elseif ($w_val === '3'): ?>
									<span class="badge rounded-pill text-bg-warning text-dark">2. รองผู้อำนวยการ</span>
								<?php elseif ($is_unit_head): ?>
									<span class="badge rounded-pill text-bg-success">4. หัวหน้างาน</span>
								<?php else: ?>
									<span class="badge rounded-pill text-bg-danger">5. เจ้าหน้าที่สำนักงาน</span>
								<?php endif; ?>
							</td>
							<td class="text-center">
								<?php if ($is_group_head): ?>
									<span class="text-muted small">-</span>
								<?php else: ?>
									<form method="post" action="?name=user&amp;file=unit_head_assign" class="d-inline-block m-0">
										<input type="hidden" name="op" value="toggle_unit_head">
										<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
										<input type="hidden" name="target_id" value="<?= $rid ?>">
										<input type="hidden" name="is_unit_head" value="<?= $is_unit_head ? '0' : '1' ?>">
										<label class="mo-uh-switch" title="<?= $is_unit_head ? 'คลิกเพื่อเปลี่ยนเป็น 5. เจ้าหน้าที่สำนักงาน' : 'คลิกเพื่อแต่งตั้งเป็น 4. หัวหน้างาน' ?>">
											<input type="checkbox"<?= $is_unit_head ? ' checked' : '' ?> onchange="this.form.submit()">
											<span class="mo-uh-slider"></span>
											<span class="<?= $is_unit_head ? 'mo-uh-label-on' : 'mo-uh-label-off' ?>">
												<?= $is_unit_head ? 'เปิด (หัวหน้างาน)' : 'ปิด (เจ้าหน้าที่ฯ)' ?>
											</span>
										</label>
									</form>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
	<?php endif; ?>
</div>
