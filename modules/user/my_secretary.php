<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
require_once("includes/director_proxy.in.php");

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
mo_proxy_ensure_secretary_table($db);

$sess_user = trim((string)($_SESSION['user_user'] ?? ''));
$safe_u = mysql_real_escape_string($sess_user);
$q_me = $db->select_query("SELECT * FROM `" . TB_user . "` WHERE username='{$safe_u}' LIMIT 1");
$me = $q_me ? $db->fetch($q_me) : null;

if (!$me || !mo_proxy_is_executive_row($me)) {
	mo_ui_alert('หน้านี้สงวนสิทธิ์เฉพาะผู้บริหาร (ผู้อำนวยการสำนักงาน / รองผู้อำนวยการสำนักงาน / รักษาราชการแทน ผอ.) เท่านั้น', 'danger', false);
	return;
}

$exec_id = intval($me['id']);
$exec_name = trim((string)($me['category_name'] ?? $sess_user));
$exec_pos = trim((string)($me['posit'] ?? ''));
$is_dir_exec = ((string)($me['work'] ?? '') === '2' || (string)($me['odpr'] ?? '') === 'D2');

if (empty($_SESSION['mo_mysec_csrf'])) {
	$_SESSION['mo_mysec_csrf'] = bin2hex(random_bytes(16));
}
$csrf_token = (string)$_SESSION['mo_mysec_csrf'];

$mo_msg = '';
$mo_err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$posted_csrf = (string)($_POST['csrf_token'] ?? '');
	if ($posted_csrf === '' || !hash_equals($csrf_token, $posted_csrf)) {
		$mo_err = 'คำขอไม่ถูกต้องหรือหมดอายุ (CSRF) กรุณาลองใหม่อีกครั้ง';
	} else {
		$act = trim((string)($_POST['act'] ?? ''));
		$now_dt = date('Y-m-d H:i:s');
		$safe_exec_name = mysql_real_escape_string($exec_name);

		if ($act === 'add') {
			$sec_id = intval($_POST['sec_id'] ?? 0);
			$can_doc = !empty($_POST['can_proxy_doc']) ? 1 : 0;
			$can_att = !empty($_POST['can_attendance']) ? 1 : 0;
			$can_memo = ($is_dir_exec && !empty($_POST['can_memo'])) ? 1 : 0;

			if ($sec_id <= 0) {
				$mo_err = 'กรุณาเลือกบุคลากรที่ต้องการแต่งตั้งเป็นเลขานุการ';
			} elseif ($sec_id === $exec_id) {
				$mo_err = 'ไม่สามารถแต่งตั้งตนเองเป็นเลขานุการได้';
			} elseif ($can_doc === 0 && $can_att === 0 && $can_memo === 0) {
				$mo_err = 'กรุณาเลือกสิทธิ์อย่างน้อย 1 รายการ';
			} else {
				$q_target = $db->select_query("SELECT id, category_name, posit FROM `" . TB_user . "` WHERE id='{$sec_id}' AND status='1' LIMIT 1");
				$target = $q_target ? $db->fetch($q_target) : null;
				if (!$target) {
					$mo_err = 'ไม่พบบัญชีบุคลากรที่เลือก หรือบัญชีถูกปิดการใช้งาน';
				} else {
					$q_ex = $db->select_query("SELECT id FROM `web_exec_secretary` WHERE exec_id='{$exec_id}' AND sec_id='{$sec_id}' LIMIT 1");
					$ex_row = $q_ex ? $db->fetch($q_ex) : null;
					if ($ex_row && !empty($ex_row['id'])) {
						$ok = $db->update_db('web_exec_secretary', array(
							'can_proxy_doc'    => $can_doc,
							'can_attendance'   => $can_att,
							'can_memo'         => $can_memo,
							'assigned_by'      => $exec_id,
							'assigned_by_name' => $exec_name,
							'status'           => 1,
							'updated_at'       => $now_dt,
						), "id='" . intval($ex_row['id']) . "' AND exec_id='{$exec_id}'");
					} else {
						$ok = $db->add_db('web_exec_secretary', array(
							'exec_id'          => $exec_id,
							'sec_id'           => $sec_id,
							'can_proxy_doc'    => $can_doc,
							'can_attendance'   => $can_att,
							'can_memo'         => $can_memo,
							'assigned_by'      => $exec_id,
							'assigned_by_name' => $exec_name,
							'status'           => 1,
							'created_at'       => $now_dt,
							'updated_at'       => $now_dt,
						));
					}

					if ($ok) {
						$tname = trim((string)($target['category_name'] ?? 'ID #' . $sec_id));
						$mo_msg = 'แต่งตั้ง ' . $tname . ' เป็นเลขานุการส่วนตัวเรียบร้อยแล้ว';
						if (function_exists('mo_sec_audit_log')) {
							mo_sec_audit_log(
								'exec_secretary_assign',
								$sess_user,
								$exec_name . ' แต่งตั้งเลขาส่วนตัว: ' . $tname . ' (doc=' . $can_doc . ', attendance=' . $can_att . ', memo=' . $can_memo . ')',
								'user'
							);
						}
					} else {
						$mo_err = 'ไม่สามารถบันทึกข้อมูลได้ กรุณาลองใหม่อีกครั้ง';
					}
				}
			}
		} elseif ($act === 'update') {
			$row_id = intval($_POST['row_id'] ?? 0);
			$can_doc = !empty($_POST['can_proxy_doc']) ? 1 : 0;
			$can_att = !empty($_POST['can_attendance']) ? 1 : 0;
			$can_memo = ($is_dir_exec && !empty($_POST['can_memo'])) ? 1 : 0;
			if ($row_id <= 0) {
				$mo_err = 'ไม่พบรายการที่ต้องการปรับปรุง';
			} elseif ($can_doc === 0 && $can_att === 0 && $can_memo === 0) {
				$mo_err = 'กรุณาเปิดสิทธิ์อย่างน้อย 1 รายการ (หากต้องการยกเลิกทั้งหมดให้กดปุ่ม "ยกเลิก")';
			} else {
				$ok = $db->update_db('web_exec_secretary', array(
					'can_proxy_doc'  => $can_doc,
					'can_attendance' => $can_att,
					'can_memo'       => $can_memo,
					'updated_at'     => $now_dt,
				), "id='{$row_id}' AND exec_id='{$exec_id}' AND status='1'");
				if ($ok) {
					$mo_msg = 'ปรับปรุงขอบเขตสิทธิ์เลขานุการเรียบร้อยแล้ว';
					if (function_exists('mo_sec_audit_log')) {
						mo_sec_audit_log(
							'exec_secretary_update',
							$sess_user,
							$exec_name . ' ปรับสิทธิ์เลขาส่วนตัว row_id=' . $row_id . ' (doc=' . $can_doc . ', attendance=' . $can_att . ', memo=' . $can_memo . ')',
							'user'
						);
					}
				} else {
					$mo_err = 'ไม่สามารถปรับปรุงข้อมูลได้';
				}
			}
		} elseif ($act === 'revoke') {
			$row_id = intval($_POST['row_id'] ?? 0);
			if ($row_id > 0) {
				$q_info = $db->select_query("SELECT s.id, u.category_name FROM `web_exec_secretary` s LEFT JOIN `" . TB_user . "` u ON u.id = s.sec_id WHERE s.id='{$row_id}' AND s.exec_id='{$exec_id}' LIMIT 1");
				$info = $q_info ? $db->fetch($q_info) : null;
				$ok = $db->update_db('web_exec_secretary', array(
					'status'     => 0,
					'updated_at' => $now_dt,
				), "id='{$row_id}' AND exec_id='{$exec_id}'");
				if ($ok) {
					$tname = trim((string)($info['category_name'] ?? 'row #' . $row_id));
					$mo_msg = 'ยกเลิกการแต่งตั้ง ' . $tname . ' เรียบร้อยแล้ว';
					if (function_exists('mo_sec_audit_log')) {
						mo_sec_audit_log(
							'exec_secretary_revoke',
							$sess_user,
							$exec_name . ' ยกเลิกการแต่งตั้งเลขาส่วนตัว: ' . $tname,
							'user'
						);
					}
				} else {
					$mo_err = 'ไม่สามารถยกเลิกการแต่งตั้งได้';
				}
			}
		}
	}
}

// ดึงรายชื่อเลขาส่วนตัวที่แต่งตั้งไว้แล้ว
$assigned_rows = array();
$assigned_ids = array();
$q_as = $db->select_query(
	"SELECT s.*, u.category_name, u.posit, u.working, u.raekha, u.work AS u_work "
	. "FROM `web_exec_secretary` s "
	. "LEFT JOIN `" . TB_user . "` u ON u.id = s.sec_id "
	. "WHERE s.exec_id='{$exec_id}' AND s.status='1' "
	. "ORDER BY s.id ASC"
);
while ($q_as && ($r = $db->fetch($q_as))) {
	$assigned_rows[] = $r;
	$assigned_ids[intval($r['sec_id'])] = true;
}

// ดึงรายชื่อบุคลากรสำหรับ dropdown เลือกแต่งตั้ง
$workgroups = array();
if (defined('TB_WORKING_CAT')) {
	$q_wg = $db->select_query("SELECT id, category_name FROM `" . TB_WORKING_CAT . "` ORDER BY " . mo_workgroup_order_sql());
	while ($q_wg && ($w = $db->fetch($q_wg))) {
		$workgroups[intval($w['id'])] = trim((string)$w['category_name']);
	}
}

$staff_list = array();
$ord = function_exists('mo_user_order_sql') ? mo_user_order_sql('', true) : 'id ASC';
$q_st = $db->select_query("SELECT id, category_name, posit, working, raekha, work FROM `" . TB_user . "` WHERE status='1' AND id!='{$exec_id}' AND level > 1 ORDER BY working ASC, {$ord}");
while ($q_st && ($u = $db->fetch($q_st))) {
	$uid_k = intval($u['id']);
	if (isset($assigned_ids[$uid_k])) continue;
	$staff_list[] = $u;
}

// ดึงรายชื่อเลขาหน้าห้อง (สิทธิ์รวมจาก admin/user_cp) เพื่อให้ผู้บริหารทราบภาพรวม
$central_secs = array();
$q_cs = $db->select_query("SELECT id, category_name, posit FROM `" . TB_user . "` WHERE status='1' AND (work='9' OR raekha='9') ORDER BY {$ord}");
while ($q_cs && ($c = $db->fetch($q_cs))) {
	$central_secs[] = $c;
}

$role_badge = ((string)($me['work'] ?? '') === '2') ? 'ผู้อำนวยการสำนักงาน' : (((string)($me['odpr'] ?? '') === 'D2') ? 'รักษาราชการแทน ผอ.' : 'รองผู้อำนวยการสำนักงาน');
?>
<div class="container-md py-3 px-2 px-md-3" style="max-width:920px;">
	<?php
	mo_ui_page_header(
		'แต่งตั้งเลขานุการส่วนตัว',
		$exec_name . ($exec_pos !== '' ? ' · ' . $exec_pos : '') . ' (' . $role_badge . ')',
		array(
			array('label' => '← กลับหน้าหลัก', 'href' => 'index.php', 'class' => 'btn-outline-secondary'),
		)
	);
	mo_ui_alert($mo_msg, 'success');
	mo_ui_alert($mo_err, 'danger');
	?>

	<div class="alert alert-info border-info-subtle small mb-3">
		<strong>คำอธิบายสิทธิ์:</strong>
		เลขานุการส่วนตัวที่คุณแต่งตั้งจะดำเนินการแทนได้ <strong>เฉพาะบัญชีของคุณเท่านั้น</strong> ตามขอบเขตสิทธิ์ที่เลือกไว้
		(ไม่มีผลกระทบกับระบบ <strong>เลขานุการรวม / หน้าห้อง</strong> ที่ผู้ดูแลระบบตั้งค่าไว้ในหน้าจัดการบุคลากร)
	</div>

	<!-- ฟอร์มแต่งตั้งเลขาส่วนตัวใหม่ -->
	<div class="card border-0 shadow-sm mb-4" style="border-radius:14px;">
		<div class="card-header bg-white border-bottom py-3 px-3 px-md-4">
			<h6 class="mb-0 fw-bold text-dark">➕ แต่งตั้งเลขานุการส่วนตัวเพิ่ม</h6>
		</div>
		<div class="card-body p-3 p-md-4">
			<form method="post" action="?name=user&amp;file=my_secretary">
				<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
				<input type="hidden" name="act" value="add">
				<div class="row g-3 align-items-end">
					<div class="col-12 col-md-7">
						<label class="form-label small fw-semibold mb-1" for="mo-sec-select">เลือกบุคลากร</label>
						<select name="sec_id" id="mo-sec-select" class="form-select" required>
							<option value="">-- กรุณาเลือกบุคลากร --</option>
							<?php
							$cur_wg = null;
							foreach ($staff_list as $st):
								$wg_id = intval($st['working'] ?? 0);
								$wg_lbl = $workgroups[$wg_id] ?? 'กลุ่มงานอื่นๆ';
								if ($cur_wg !== $wg_id):
									if ($cur_wg !== null) echo '</optgroup>';
									echo '<optgroup label="' . htmlspecialchars($wg_lbl, ENT_QUOTES, 'UTF-8') . '">';
									$cur_wg = $wg_id;
								endif;
								$is_cs = ((string)($st['work'] ?? '') === '9' || (string)($st['raekha'] ?? '') === '9');
								$opt_txt = trim((string)($st['category_name'] ?? '-'))
									. (!empty($st['posit']) ? ' (' . trim((string)$st['posit']) . ')' : '')
									. ($is_cs ? ' [เลขาหน้าห้อง]' : '');
							?>
								<option value="<?= intval($st['id']); ?>"><?= htmlspecialchars($opt_txt, ENT_QUOTES, 'UTF-8'); ?></option>
							<?php endforeach; if ($cur_wg !== null) echo '</optgroup>'; ?>
						</select>
					</div>
					<div class="col-12 col-md-5">
						<div class="form-label small fw-semibold mb-1">ขอบเขตสิทธิ์ที่มอบหมาย</div>
						<div class="d-flex flex-column gap-1">
							<label class="form-check small mb-0">
								<input class="form-check-input" type="checkbox" name="can_proxy_doc" value="1" checked>
								<span class="form-check-label">ทำเอกสารแทน (จองรถ / ไปราชการ / ลา)</span>
							</label>
							<label class="form-check small mb-0">
								<input class="form-check-input" type="checkbox" name="can_attendance" value="1" checked>
								<span class="form-check-label">ลงเวลาปฏิบัติราชการแทน</span>
							</label>
							<?php if ($is_dir_exec): ?>
							<label class="form-check small mb-0">
								<input class="form-check-input" type="checkbox" name="can_memo" value="1" checked>
								<span class="form-check-label">บันทึกข้อความ (ลงนัด / มอบ)</span>
							</label>
							<?php endif; ?>
						</div>
					</div>
				</div>
				<div class="mt-3 text-end">
					<button type="submit" class="btn btn-primary fw-semibold px-4">บันทึกการแต่งตั้ง</button>
				</div>
			</form>
		</div>
	</div>

	<!-- รายชื่อเลขาส่วนตัวปัจจุบัน -->
	<div class="card border-0 shadow-sm mb-4" style="border-radius:14px;">
		<div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex align-items-center justify-content-between">
			<h6 class="mb-0 fw-bold text-dark">👥 เลขานุการส่วนตัวของคุณ</h6>
			<span class="badge rounded-pill text-bg-primary"><?= count($assigned_rows); ?> คน</span>
		</div>
		<div class="card-body p-3 p-md-4">
			<?php if (empty($assigned_rows)): ?>
				<div class="text-center text-muted py-4">ยังไม่ได้แต่งตั้งเลขานุการส่วนตัว</div>
			<?php else: ?>
				<div class="d-flex flex-column gap-3">
					<?php foreach ($assigned_rows as $ar):
						$rid = intval($ar['id']);
						$wg_lbl = $workgroups[intval($ar['working'] ?? 0)] ?? '';
						$is_cs = ((string)($ar['u_work'] ?? '') === '9' || (string)($ar['raekha'] ?? '') === '9');
					?>
					<div class="p-3 rounded-3 border bg-light-subtle">
						<div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-2">
							<div>
								<div class="fw-bold text-dark">
									<?= htmlspecialchars(trim((string)($ar['category_name'] ?? '-')), ENT_QUOTES, 'UTF-8'); ?>
									<?php if ($is_cs): ?>
										<span class="badge rounded-pill text-bg-secondary ms-1">เลขาหน้าห้อง (สิทธิ์รวม)</span>
									<?php endif; ?>
								</div>
								<div class="small text-muted">
									<?= htmlspecialchars(trim((string)($ar['posit'] ?? '')), ENT_QUOTES, 'UTF-8'); ?>
									<?= $wg_lbl !== '' ? ' · ' . htmlspecialchars($wg_lbl, ENT_QUOTES, 'UTF-8') : ''; ?>
								</div>
							</div>
							<form method="post" action="?name=user&amp;file=my_secretary" onsubmit="return confirm('ยืนยันยกเลิกการแต่งตั้งเลขานุการท่านนี้?');">
								<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
								<input type="hidden" name="act" value="revoke">
								<input type="hidden" name="row_id" value="<?= $rid; ?>">
								<button type="submit" class="btn btn-outline-danger btn-sm fw-semibold">ยกเลิกการแต่งตั้ง</button>
							</form>
						</div>
						<form method="post" action="?name=user&amp;file=my_secretary" class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-2 border-top">
							<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
							<input type="hidden" name="act" value="update">
							<input type="hidden" name="row_id" value="<?= $rid; ?>">
							<div class="d-flex flex-wrap gap-3 small">
								<label class="form-check mb-0">
									<input class="form-check-input" type="checkbox" name="can_proxy_doc" value="1" <?= !empty($ar['can_proxy_doc']) ? 'checked' : ''; ?>>
									<span class="form-check-label">ทำเอกสารแทน (จองรถ / ไปราชการ / ลา)</span>
								</label>
								<label class="form-check mb-0">
									<input class="form-check-input" type="checkbox" name="can_attendance" value="1" <?= !empty($ar['can_attendance']) ? 'checked' : ''; ?>>
									<span class="form-check-label">ลงเวลาปฏิบัติราชการแทน</span>
								</label>
								<?php if ($is_dir_exec): ?>
								<label class="form-check mb-0">
									<input class="form-check-input" type="checkbox" name="can_memo" value="1" <?= !empty($ar['can_memo']) ? 'checked' : ''; ?>>
									<span class="form-check-label">บันทึกข้อความ (ลงนัด / มอบ)</span>
								</label>
								<?php endif; ?>
							</div>
							<button type="submit" class="btn btn-outline-primary btn-sm fw-semibold">บันทึกสิทธิ์</button>
						</form>
					</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	</div>

	<!-- ภาพรวมเลขาหน้าห้อง (สิทธิ์รวม) -->
	<?php if (!empty($central_secs)): ?>
	<div class="card border-0 shadow-sm" style="border-radius:14px;">
		<div class="card-header bg-white border-bottom py-2 px-3 px-md-4">
			<div class="small fw-bold text-secondary">📋 เลขานุการรวม (หน้าห้อง) ที่ผู้ดูแลระบบตั้งค่าไว้</div>
		</div>
		<div class="card-body py-2 px-3 px-md-4">
			<div class="d-flex flex-wrap gap-2 py-1">
				<?php foreach ($central_secs as $cs): ?>
					<span class="badge rounded-pill text-bg-light border text-dark fw-normal px-3 py-2">
						<?= htmlspecialchars(trim((string)($cs['category_name'] ?? '-')), ENT_QUOTES, 'UTF-8'); ?>
					</span>
				<?php endforeach; ?>
			</div>
			<div class="small text-muted mt-1">ผู้มีสิทธิ์เลขาหน้าห้องยังคงดำเนินการแทนผู้บริหารได้ตามสิทธิ์เดิมที่แอดมินกำหนดในหน้าจัดการบุคลากร</div>
		</div>
	</div>
	<?php endif; ?>
</div>
