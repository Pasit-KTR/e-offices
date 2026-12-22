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

// ตรวจสอบให้มีคอลัมน์ driver_mgr และ driver_sort ใน web_user
$chk_drv = @mysql_query("SHOW COLUMNS FROM `" . TB_user . "` LIKE 'driver_mgr'");
if (!$chk_drv || @mysql_num_rows($chk_drv) === 0) {
	@$db->select_query("ALTER TABLE `" . TB_user . "` ADD COLUMN `driver_mgr` VARCHAR(5) NOT NULL DEFAULT '' AFTER `car`");
}
$chk_dsort = @mysql_query("SHOW COLUMNS FROM `" . TB_user . "` LIKE 'driver_sort'");
if (!$chk_dsort || @mysql_num_rows($chk_dsort) === 0) {
	@$db->select_query("ALTER TABLE `" . TB_user . "` ADD COLUMN `driver_sort` INT NOT NULL DEFAULT 0 AFTER `driver_mgr`");
}

$mo_msg = '';
$mo_err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	if (!mo_form_token_ok('car_manage_drivers', (string)($_POST['mo_token'] ?? ''))) {
		$mo_err = 'แบบฟอร์มหมดอายุหรือส่งซ้ำ กรุณาลองใหม่อีกครั้ง';
	} else {
		$act = trim((string)($_POST['act'] ?? ''));
		$uid = intval($_POST['driver_id'] ?? 0);

		if ($act === 'add') {
			if ($uid <= 0) {
				$mo_err = 'กรุณาเลือกบุคลากรที่ต้องการแต่งตั้งเป็นพนักงานขับรถ';
			} else {
				$q_t = $db->select_query("SELECT id, category_name FROM `" . TB_user . "` WHERE id='{$uid}' AND status='1' LIMIT 1");
				$t_row = $q_t ? $db->fetch($q_t) : null;
				if (!$t_row) {
					$mo_err = 'ไม่พบบัญชีบุคลากรที่เลือก หรือบัญชีถูกปิดการใช้งาน';
				} else {
					$q_ms = $db->select_query("SELECT MAX(driver_sort) AS ms FROM `" . TB_user . "` WHERE status='1' AND (driver_mgr='20' OR work='20')");
					$r_ms = $q_ms ? $db->fetch($q_ms) : null;
					$next_sort = intval($r_ms['ms'] ?? 0) + 1;
					$ok = $db->update_db(TB_user, array('driver_mgr' => '20', 'driver_sort' => $next_sort), "id='{$uid}'");
					if ($ok) {
						$tname = trim((string)($t_row['category_name'] ?? 'ID #' . $uid));
						$mo_msg = 'แต่งตั้ง "' . $tname . '" เป็นพนักงานขับรถเรียบร้อยแล้ว';
						if (function_exists('mo_sec_audit_log')) {
							mo_sec_audit_log('car_driver_add', $actor_name, 'แต่งตั้งพนักงานขับรถ: ' . $tname . ' (id=' . $uid . ')', 'car_officer');
						}
					} else {
						$mo_err = 'ไม่สามารถบันทึกข้อมูลได้ กรุณาลองใหม่อีกครั้ง';
					}
				}
			}
		} elseif ($act === 'revoke') {
			if ($uid > 0) {
				$q_t = $db->select_query("SELECT id, category_name, work FROM `" . TB_user . "` WHERE id='{$uid}' LIMIT 1");
				$t_row = $q_t ? $db->fetch($q_t) : null;
				$upd = array('driver_mgr' => '', 'driver_sort' => 0);
				if ($t_row && (string)($t_row['work'] ?? '') === '20') {
					$upd['work'] = '1';
				}
				$ok = $db->update_db(TB_user, $upd, "id='{$uid}'");
				if ($ok) {
					$tname = trim((string)($t_row['category_name'] ?? 'ID #' . $uid));
					$mo_msg = 'ยกเลิกการแต่งตั้งพนักงานขับรถของ "' . $tname . '" เรียบร้อยแล้ว';
					if (function_exists('mo_sec_audit_log')) {
						mo_sec_audit_log('car_driver_revoke', $actor_name, 'ยกเลิกพนักงานขับรถ: ' . $tname . ' (id=' . $uid . ')', 'car_officer');
					}
				} else {
					$mo_err = 'ไม่สามารถยกเลิกสิทธิ์ได้';
				}
			}
		} elseif ($act === 'move') {
			$dir = trim((string)($_POST['dir'] ?? ''));
			if ($uid > 0 && ($dir === 'up' || $dir === 'down')) {
				$q_all = $db->select_query(
					"SELECT id FROM `" . TB_user . "` "
					. "WHERE status='1' AND level > 1 AND (driver_mgr='20' OR work='20') "
					. "ORDER BY (CASE WHEN driver_sort > 0 THEN 0 ELSE 1 END) ASC, driver_sort ASC, id ASC"
				);
				$all_ids = array();
				while ($q_all && ($r = $db->fetch($q_all))) {
					$all_ids[] = intval($r['id']);
				}
				$pos = array_search($uid, $all_ids, true);
				if ($pos !== false) {
					$swap_pos = ($dir === 'up') ? ($pos - 1) : ($pos + 1);
					if ($swap_pos >= 0 && $swap_pos < count($all_ids)) {
						$tmp = $all_ids[$pos];
						$all_ids[$pos] = $all_ids[$swap_pos];
						$all_ids[$swap_pos] = $tmp;
						foreach ($all_ids as $idx => $did_item) {
							$db->update_db(TB_user, array('driver_sort' => $idx + 1), "id='{$did_item}'");
						}
						$mo_msg = 'ปรับลำดับรายชื่อพนักงานขับรถเรียบร้อยแล้ว';
					}
				}
			}
		}
	}
}

// โหลดกลุ่มงาน
$workgroups = array();
if (defined('TB_WORKING_CAT')) {
	$ord_wg = function_exists('mo_workgroup_order_sql') ? mo_workgroup_order_sql() : 'id ASC';
	$q_wg = $db->select_query("SELECT id, category_name FROM `" . TB_WORKING_CAT . "` ORDER BY {$ord_wg}");
	while ($q_wg && ($w = $db->fetch($q_wg))) {
		$workgroups[intval($w['id'])] = trim((string)$w['category_name']);
	}
}

// โหลดบุคลากรทั้งหมด (สำหรับ dropdown แต่งตั้งเพิ่มเติม)
$ord = function_exists('mo_user_order_sql') ? mo_user_order_sql('', true) : 'id ASC';
$all_staff = array();
$driver_ids = array();
$q_st = $db->select_query("SELECT id, category_name, posit, working, work, driver_mgr, tel FROM `" . TB_user . "` WHERE status='1' AND level > 1 ORDER BY working ASC, {$ord}");
while ($q_st && ($u = $db->fetch($q_st))) {
	$all_staff[] = $u;
	if ((string)($u['driver_mgr'] ?? '') === '20' || (string)($u['work'] ?? '') === '20') {
		$driver_ids[intval($u['id'])] = true;
	}
}

// โหลดรายชื่อพนักงานขับรถเรียงตามลำดับที่จัดไว้ (driver_sort)
$drivers = array();
$q_drv = $db->select_query(
	"SELECT id, category_name, posit, working, work, driver_mgr, driver_sort, tel "
	. "FROM `" . TB_user . "` "
	. "WHERE status='1' AND level > 1 AND (driver_mgr='20' OR work='20') "
	. "ORDER BY (CASE WHEN driver_sort > 0 THEN 0 ELSE 1 END) ASC, driver_sort ASC, id ASC"
);
while ($q_drv && ($du = $db->fetch($q_drv))) {
	$drivers[] = $du;
}
$db->closedb();
$mo_token = mo_form_token_new('car_manage_drivers');
?>
<div class="container-lg py-3 px-2 px-md-3" style="max-width:920px;">
	<?php
	mo_ui_page_header(
		'แต่งตั้งพนักงานขับรถ',
		'กำหนดรายชื่อพนักงานขับรถที่จะแสดงในแบบฟอร์มขอใช้รถ และได้รับสิทธิ์ดูปฏิทินการใช้รถยนต์ส่วนกลาง',
		array(
			array('label' => '← ศูนย์จัดการยานพาหนะ', 'href' => '?name=car&file=officer_home', 'class' => 'btn-outline-secondary'),
		)
	);
	mo_ui_alert($mo_msg, 'success');
	mo_ui_alert($mo_err, 'danger');
	?>

	<div class="card border-0 shadow-sm mb-4" style="border-radius:14px;">
		<div class="card-header bg-white border-bottom py-3 px-3 fw-bold text-dark">
			➕ แต่งตั้งพนักงานขับรถเพิ่มเติม
		</div>
		<div class="card-body p-3">
			<form method="post" action="?name=car&amp;file=manage_drivers" class="row g-2 align-items-end">
				<input type="hidden" name="mo_token" value="<?= htmlspecialchars($mo_token, ENT_QUOTES, 'UTF-8'); ?>">
				<input type="hidden" name="act" value="add">
				<div class="col-12 col-md-9">
					<label class="form-label small fw-semibold mb-1" for="driver-select">เลือกบุคลากร</label>
					<select id="driver-select" name="driver_id" class="form-select" required>
						<option value="">-- เลือกบุคลากรที่จะแต่งตั้งเป็นพนักงานขับรถ --</option>
						<?php
						$cur_wg = null;
						foreach ($all_staff as $st):
							if (!empty($driver_ids[intval($st['id'])])) continue;
							$wg_id = intval($st['working'] ?? 0);
							$wg_name = $workgroups[$wg_id] ?? 'กลุ่มงานอื่น ๆ';
							if ($cur_wg !== $wg_name) {
								if ($cur_wg !== null) echo '</optgroup>';
								echo '<optgroup label="' . htmlspecialchars($wg_name, ENT_QUOTES, 'UTF-8') . '">';
								$cur_wg = $wg_name;
							}
						?>
							<option value="<?= intval($st['id']); ?>">
								<?= htmlspecialchars(trim((string)($st['category_name'] ?? '-')), ENT_QUOTES, 'UTF-8'); ?>
								<?= trim((string)($st['posit'] ?? '')) !== '' ? ' (' . htmlspecialchars(trim((string)$st['posit']), ENT_QUOTES, 'UTF-8') . ')' : ''; ?>
							</option>
						<?php endforeach; if ($cur_wg !== null) echo '</optgroup>'; ?>
					</select>
				</div>
				<div class="col-12 col-md-3 d-grid">
					<button type="submit" class="btn btn-success fw-semibold">+ แต่งตั้งพนักงานขับรถ</button>
				</div>
			</form>
		</div>
	</div>

	<div class="card border-0 shadow-sm" style="border-radius:14px;">
		<div class="card-header bg-white border-bottom py-3 px-3 d-flex align-items-center justify-content-between">
			<span class="fw-bold text-dark">🧑‍✈️ รายชื่อพนักงานขับรถปัจจุบัน</span>
			<span class="badge rounded-pill text-bg-success"><?= count($drivers); ?> คน</span>
		</div>
		<div class="table-responsive">
			<table class="table table-hover table-bordered align-middle mb-0 small">
				<thead class="table-light">
					<tr>
						<th class="text-center" style="width:60px;">ที่</th>
						<th>ชื่อ-สกุล</th>
						<th>ตำแหน่ง</th>
						<th>กลุ่มงาน</th>
						<th class="text-center" style="width:120px;">โทรศัพท์</th>
						<th class="text-center" style="width:90px;">ลำดับ</th>
						<th class="text-center" style="width:110px;">จัดการ</th>
					</tr>
				</thead>
				<tbody>
					<?php if (empty($drivers)): ?>
						<tr><td colspan="7" class="text-center text-muted py-4">ยังไม่ได้แต่งตั้งพนักงานขับรถ</td></tr>
					<?php else: ?>
						<?php $drv_total = count($drivers); foreach ($drivers as $i => $d):
							$did = intval($d['id']);
							$dname = trim((string)($d['category_name'] ?? '-'));
							$dwg = $workgroups[intval($d['working'] ?? 0)] ?? '-';
						?>
						<tr>
							<td class="text-center fw-semibold"><?= $i + 1; ?></td>
							<td class="fw-semibold text-dark"><?= htmlspecialchars($dname, ENT_QUOTES, 'UTF-8'); ?></td>
							<td><?= htmlspecialchars(trim((string)($d['posit'] ?? '-')) ?: '-', ENT_QUOTES, 'UTF-8'); ?></td>
							<td><?= htmlspecialchars($dwg, ENT_QUOTES, 'UTF-8'); ?></td>
							<td class="text-center"><?= htmlspecialchars(trim((string)($d['tel'] ?? '-')) ?: '-', ENT_QUOTES, 'UTF-8'); ?></td>
							<td class="text-center text-nowrap">
								<form method="post" action="?name=car&amp;file=manage_drivers" class="d-inline">
									<input type="hidden" name="mo_token" value="<?= htmlspecialchars($mo_token, ENT_QUOTES, 'UTF-8'); ?>">
									<input type="hidden" name="act" value="move">
									<input type="hidden" name="driver_id" value="<?= $did; ?>">
									<input type="hidden" name="dir" value="up">
									<button type="submit" class="btn btn-outline-secondary btn-sm py-0 px-1" title="เลื่อนขึ้น"<?= $i === 0 ? ' disabled' : ''; ?>>▲</button>
								</form>
								<form method="post" action="?name=car&amp;file=manage_drivers" class="d-inline">
									<input type="hidden" name="mo_token" value="<?= htmlspecialchars($mo_token, ENT_QUOTES, 'UTF-8'); ?>">
									<input type="hidden" name="act" value="move">
									<input type="hidden" name="driver_id" value="<?= $did; ?>">
									<input type="hidden" name="dir" value="down">
									<button type="submit" class="btn btn-outline-secondary btn-sm py-0 px-1" title="เลื่อนลง"<?= $i === $drv_total - 1 ? ' disabled' : ''; ?>>▼</button>
								</form>
							</td>
							<td class="text-center">
								<form method="post" action="?name=car&amp;file=manage_drivers" onsubmit="return confirm('ยืนยันยกเลิกการแต่งตั้งพนักงานขับรถของ <?= htmlspecialchars($dname, ENT_QUOTES, 'UTF-8'); ?> ?');">
									<input type="hidden" name="mo_token" value="<?= htmlspecialchars($mo_token, ENT_QUOTES, 'UTF-8'); ?>">
									<input type="hidden" name="act" value="revoke">
									<input type="hidden" name="driver_id" value="<?= $did; ?>">
									<button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2">ยกเลิก</button>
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
