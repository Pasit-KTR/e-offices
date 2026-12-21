<?php
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);
require_once("includes/director_proxy.in.php");

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
mo_proxy_ensure_secretary_table($db);

$admin_actor = trim((string)($_SESSION['admin_user'] ?? 'admin'));
$mo_msg = '';
$mo_err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	if (!mo_form_token_ok('admin_exec_secretaries', (string)($_POST['mo_token'] ?? ''))) {
		$mo_err = 'แบบฟอร์มหมดอายุหรือส่งซ้ำ กรุณาลองใหม่อีกครั้ง';
	} else {
		$act = trim((string)($_POST['act'] ?? ''));
		$now_dt = date('Y-m-d H:i:s');

		// 1) เพิ่มหัวหน้าเลขานุการ (เลขารวม)
		if ($act === 'add_central') {
			$uid = intval($_POST['sec_id'] ?? 0);
			if ($uid <= 0) {
				$mo_err = 'กรุณาเลือกบุคลากรที่ต้องการตั้งเป็นหัวหน้าเลขานุการ (เลขารวม)';
			} else {
				$q_u = $db->select_query("SELECT id, category_name FROM `" . TB_user . "` WHERE id='{$uid}' AND status='1' LIMIT 1");
				$u_row = $q_u ? $db->fetch($q_u) : null;
				if (!$u_row) {
					$mo_err = 'ไม่พบบัญชีบุคลากรที่เลือก หรือบัญชีถูกปิดการใช้งาน';
				} else {
					$ok = $db->update_db(TB_user, array('raekha' => '9'), "id='{$uid}'");
					if ($ok) {
						$uname = trim((string)($u_row['category_name'] ?? 'ID #' . $uid));
						$mo_msg = 'ตั้ง ' . $uname . ' เป็นหัวหน้าเลขานุการ (เลขารวม) เรียบร้อยแล้ว';
						if (function_exists('mo_sec_audit_log')) {
							mo_sec_audit_log('admin_central_secretary_add', $admin_actor, 'ตั้งหัวหน้าเลขานุการ (เลขารวม): ' . $uname, 'admin');
						}
					} else {
						$mo_err = 'ไม่สามารถบันทึกข้อมูลได้ กรุณาลองใหม่อีกครั้ง';
					}
				}
			}
		}
		// 2) ยกเลิกหัวหน้าเลขานุการ (เลขารวม)
		elseif ($act === 'revoke_central') {
			$uid = intval($_POST['sec_id'] ?? 0);
			if ($uid > 0) {
				$q_u = $db->select_query("SELECT id, category_name, work FROM `" . TB_user . "` WHERE id='{$uid}' LIMIT 1");
				$u_row = $q_u ? $db->fetch($q_u) : null;
				$upd = array('raekha' => '');
				if ($u_row && (string)($u_row['work'] ?? '') === '9') {
					$upd['work'] = '1';
				}
				$ok = $db->update_db(TB_user, $upd, "id='{$uid}'");
				if ($ok) {
					$uname = trim((string)($u_row['category_name'] ?? 'ID #' . $uid));
					$mo_msg = 'ยกเลิกสิทธิ์หัวหน้าเลขานุการ (เลขารวม) ของ ' . $uname . ' เรียบร้อยแล้ว';
					if (function_exists('mo_sec_audit_log')) {
						mo_sec_audit_log('admin_central_secretary_revoke', $admin_actor, 'ยกเลิกหัวหน้าเลขานุการ (เลขารวม): ' . $uname, 'admin');
					}
				} else {
					$mo_err = 'ไม่สามารถยกเลิกสิทธิ์ได้';
				}
			}
		}
		// 3) แต่งตั้งเลขานุการส่วนตัว (แยกตามผู้บริหาร)
		elseif ($act === 'add_personal') {
			$exec_id  = intval($_POST['exec_id'] ?? 0);
			$sec_id   = intval($_POST['sec_id'] ?? 0);
			$can_doc  = !empty($_POST['can_proxy_doc']) ? 1 : 0;
			$can_att  = !empty($_POST['can_attendance']) ? 1 : 0;
			$can_memo = !empty($_POST['can_memo']) ? 1 : 0;

			if ($exec_id <= 0 || $sec_id <= 0) {
				$mo_err = 'กรุณาเลือกทั้งผู้บริหารและเลขานุการให้ครบถ้วน';
			} elseif ($exec_id === $sec_id) {
				$mo_err = 'ไม่สามารถแต่งตั้งผู้บริหารเป็นเลขานุการของตนเองได้';
			} elseif ($can_doc === 0 && $can_att === 0 && $can_memo === 0) {
				$mo_err = 'กรุณาเลือกขอบเขตสิทธิ์อย่างน้อย 1 รายการ';
			} else {
				$q_ex = $db->select_query("SELECT id, category_name, work, odpr FROM `" . TB_user . "` WHERE id='{$exec_id}' AND status='1' LIMIT 1");
				$q_sc = $db->select_query("SELECT id, category_name FROM `" . TB_user . "` WHERE id='{$sec_id}' AND status='1' LIMIT 1");
				$ex_u = $q_ex ? $db->fetch($q_ex) : null;
				$sc_u = $q_sc ? $db->fetch($q_sc) : null;
				if (!$ex_u || !$sc_u) {
					$mo_err = 'ไม่พบข้อมูลบัญชีผู้บริหารหรือเลขานุการที่เลือก';
				} else {
					$is_dir_exec = ((string)($ex_u['work'] ?? '') === '2' || (string)($ex_u['odpr'] ?? '') === 'D2');
					if (!$is_dir_exec) {
						$can_memo = 0;
					}
					if ($can_doc === 0 && $can_att === 0 && $can_memo === 0) {
						$mo_err = 'กรุณาเลือกขอบเขตสิทธิ์อย่างน้อย 1 รายการ';
					} else {
						$q_cur = $db->select_query("SELECT id FROM `web_exec_secretary` WHERE exec_id='{$exec_id}' AND sec_id='{$sec_id}' LIMIT 1");
						$cur_r = $q_cur ? $db->fetch($q_cur) : null;
						$assign_label = 'ผู้ดูแลระบบ (' . $admin_actor . ')';
						if ($cur_r && !empty($cur_r['id'])) {
							$ok = $db->update_db('web_exec_secretary', array(
								'can_proxy_doc'    => $can_doc,
								'can_attendance'   => $can_att,
								'can_memo'         => $can_memo,
								'assigned_by'      => 0,
								'assigned_by_name' => $assign_label,
								'status'           => 1,
								'updated_at'       => $now_dt,
							), "id='" . intval($cur_r['id']) . "'");
						} else {
							$ok = $db->add_db('web_exec_secretary', array(
								'exec_id'          => $exec_id,
								'sec_id'           => $sec_id,
								'can_proxy_doc'    => $can_doc,
								'can_attendance'   => $can_att,
								'can_memo'         => $can_memo,
								'assigned_by'      => 0,
								'assigned_by_name' => $assign_label,
								'status'           => 1,
								'created_at'       => $now_dt,
								'updated_at'       => $now_dt,
							));
						}
						if ($ok) {
							$ename = trim((string)($ex_u['category_name'] ?? ''));
							$sname = trim((string)($sc_u['category_name'] ?? ''));
							$mo_msg = 'แต่งตั้ง ' . $sname . ' เป็นเลขานุการของ ' . $ename . ' เรียบร้อยแล้ว';
							if (function_exists('mo_sec_audit_log')) {
								mo_sec_audit_log('admin_exec_secretary_assign', $admin_actor, 'แต่งตั้ง ' . $sname . ' เป็นเลขาของ ' . $ename . ' (doc=' . $can_doc . ', attendance=' . $can_att . ', memo=' . $can_memo . ')', 'admin');
							}
						} else {
							$mo_err = 'ไม่สามารถบันทึกข้อมูลได้ กรุณาลองใหม่อีกครั้ง';
						}
					}
				}
			}
		}
		// 4) แก้ไขสิทธิ์เลขานุการส่วนตัว
		elseif ($act === 'update_personal') {
			$row_id   = intval($_POST['row_id'] ?? 0);
			$can_doc  = !empty($_POST['can_proxy_doc']) ? 1 : 0;
			$can_att  = !empty($_POST['can_attendance']) ? 1 : 0;
			$can_memo = !empty($_POST['can_memo']) ? 1 : 0;
			if ($row_id <= 0) {
				$mo_err = 'ไม่พบรายการที่ต้องการปรับปรุง';
			} else {
				$q_row = $db->select_query(
					"SELECT s.id, u.work, u.odpr FROM `web_exec_secretary` s "
					. "LEFT JOIN `" . TB_user . "` u ON u.id = s.exec_id "
					. "WHERE s.id='{$row_id}' LIMIT 1"
				);
				$row_info = $q_row ? $db->fetch($q_row) : null;
				$is_dir_exec = ($row_info && ((string)($row_info['work'] ?? '') === '2' || (string)($row_info['odpr'] ?? '') === 'D2'));
				if (!$is_dir_exec) {
					$can_memo = 0;
				}
				if ($can_doc === 0 && $can_att === 0 && $can_memo === 0) {
					$mo_err = 'กรุณาเปิดสิทธิ์อย่างน้อย 1 รายการ (หากต้องการยกเลิกทั้งหมดให้กดปุ่ม "ยกเลิก")';
				} else {
					$ok = $db->update_db('web_exec_secretary', array(
						'can_proxy_doc'  => $can_doc,
						'can_attendance' => $can_att,
						'can_memo'       => $can_memo,
						'updated_at'     => $now_dt,
					), "id='{$row_id}'");
					if ($ok) {
						$mo_msg = 'ปรับปรุงขอบเขตสิทธิ์เรียบร้อยแล้ว';
						if (function_exists('mo_sec_audit_log')) {
							mo_sec_audit_log('admin_exec_secretary_update', $admin_actor, 'ปรับสิทธิ์เลขาส่วนตัว row_id=' . $row_id . ' (doc=' . $can_doc . ', attendance=' . $can_att . ', memo=' . $can_memo . ')', 'admin');
						}
					} else {
						$mo_err = 'ไม่สามารถปรับปรุงข้อมูลได้';
					}
				}
			}
		}
		// 5) ยกเลิกเลขานุการส่วนตัว
		elseif ($act === 'revoke_personal') {
			$row_id = intval($_POST['row_id'] ?? 0);
			if ($row_id > 0) {
				$q_i = $db->select_query(
					"SELECT s.id, u1.category_name AS exec_name, u2.category_name AS sec_name "
					. "FROM `web_exec_secretary` s "
					. "LEFT JOIN `" . TB_user . "` u1 ON u1.id = s.exec_id "
					. "LEFT JOIN `" . TB_user . "` u2 ON u2.id = s.sec_id "
					. "WHERE s.id='{$row_id}' LIMIT 1"
				);
				$info = $q_i ? $db->fetch($q_i) : null;
				$ok = $db->update_db('web_exec_secretary', array(
					'status'     => 0,
					'updated_at' => $now_dt,
				), "id='{$row_id}'");
				if ($ok) {
					$mo_msg = 'ยกเลิกการแต่งตั้ง ' . trim((string)($info['sec_name'] ?? '')) . ' จาก ' . trim((string)($info['exec_name'] ?? '')) . ' เรียบร้อยแล้ว';
					if (function_exists('mo_sec_audit_log')) {
						mo_sec_audit_log('admin_exec_secretary_revoke', $admin_actor, 'ยกเลิกเลขาส่วนตัว row_id=' . $row_id, 'admin');
					}
				} else {
					$mo_err = 'ไม่สามารถยกเลิกการแต่งตั้งได้';
				}
			}
		}
	}
}

$mo_token = mo_form_token_new('admin_exec_secretaries');

// โหลดกลุ่มงาน
$workgroups = array();
if (defined('TB_WORKING_CAT')) {
	$q_wg = $db->select_query("SELECT id, category_name FROM `" . TB_WORKING_CAT . "` ORDER BY " . mo_workgroup_order_sql());
	while ($q_wg && ($w = $db->fetch($q_wg))) {
		$workgroups[intval($w['id'])] = trim((string)$w['category_name']);
	}
}

// โหลดรายชื่อผู้บริหารทั้งหมด
$execs = mo_proxy_list_executives($db);

// โหลดรายชื่อบุคลากรทั้งหมด
$ord = function_exists('mo_user_order_sql') ? mo_user_order_sql('', true) : 'id ASC';
$all_staff = array();
$central_secs = array();
$central_ids = array();
$q_st = $db->select_query("SELECT id, category_name, posit, working, work, raekha FROM `" . TB_user . "` WHERE status='1' AND level > 1 ORDER BY working ASC, {$ord}");
while ($q_st && ($u = $db->fetch($q_st))) {
	$all_staff[] = $u;
	if ((string)($u['work'] ?? '') === '9' || (string)($u['raekha'] ?? '') === '9') {
		$central_secs[] = $u;
		$central_ids[intval($u['id'])] = true;
	}
}

// โหลดรายการเลขานุการส่วนตัวทั้งหมด แยกตามผู้บริหาร
$assign_by_exec = array();
$total_personal = 0;
$q_as = $db->select_query(
	"SELECT s.*, u.category_name AS sec_name, u.posit AS sec_posit, u.working AS sec_working, u.work AS sec_work, u.raekha AS sec_raekha "
	. "FROM `web_exec_secretary` s "
	. "LEFT JOIN `" . TB_user . "` u ON u.id = s.sec_id "
	. "WHERE s.status='1' "
	. "ORDER BY s.exec_id ASC, s.id ASC"
);
while ($q_as && ($r = $db->fetch($q_as))) {
	$eid = intval($r['exec_id']);
	if (!isset($assign_by_exec[$eid])) $assign_by_exec[$eid] = array();
	$assign_by_exec[$eid][] = $r;
	$total_personal++;
}
?>
<div class="container-lg py-3 px-2 px-md-3" style="max-width:980px;">
	<?php
	mo_ui_page_header(
		'จัดการเลขานุการ',
		'กำหนดหัวหน้าเลขานุการ (เลขารวม) และเลขานุการส่วนตัวแยกตามผู้บริหาร (ผอ. / รอง ผอ.)',
		array(
			array('label' => '← กลับศูนย์จัดการระบบ', 'href' => '?name=admin&file=main', 'class' => 'btn-outline-secondary'),
		)
	);
	mo_ui_alert($mo_msg, 'success');
	mo_ui_alert($mo_err, 'danger');
	?>

	<!-- ส่วนที่ 1: หัวหน้าเลขานุการ (เลขารวม) -->
	<div class="card border-0 shadow-sm mb-4" style="border-radius:14px;">
		<div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
			<div>
				<h6 class="mb-0 fw-bold text-dark">👑 หัวหน้าเลขานุการ (เลขารวม)</h6>
				<div class="small text-muted">ดำเนินการแทนผู้บริหารได้ทุกท่าน + จัดการการปฏิบัติราชการ + บันทึกข้อความลงนัด/มอบ</div>
			</div>
			<span class="badge rounded-pill text-bg-primary"><?= count($central_secs); ?> คน</span>
		</div>
		<div class="card-body p-3 p-md-4">
			<form method="post" action="?name=admin&amp;file=exec_secretaries" class="row g-2 align-items-end mb-3">
				<input type="hidden" name="mo_token" value="<?= htmlspecialchars($mo_token, ENT_QUOTES, 'UTF-8'); ?>">
				<input type="hidden" name="act" value="add_central">
				<div class="col-12 col-md-9">
					<label class="form-label small fw-semibold mb-1" for="mo-central-sec">เพิ่มหัวหน้าเลขานุการ (เลขารวม)</label>
					<select name="sec_id" id="mo-central-sec" class="form-select" required>
						<option value="">-- เลือกบุคลากร --</option>
						<?php
						$cur_wg = null;
						foreach ($all_staff as $st):
							$sid = intval($st['id']);
							if (isset($central_ids[$sid])) continue;
							$wg_id = intval($st['working'] ?? 0);
							$wg_lbl = $workgroups[$wg_id] ?? 'กลุ่มงานอื่นๆ';
							if ($cur_wg !== $wg_id):
								if ($cur_wg !== null) echo '</optgroup>';
								echo '<optgroup label="' . htmlspecialchars($wg_lbl, ENT_QUOTES, 'UTF-8') . '">';
								$cur_wg = $wg_id;
							endif;
						?>
							<option value="<?= $sid; ?>"><?= htmlspecialchars(trim((string)($st['category_name'] ?? '-')) . (!empty($st['posit']) ? ' (' . trim((string)$st['posit']) . ')' : ''), ENT_QUOTES, 'UTF-8'); ?></option>
						<?php endforeach; if ($cur_wg !== null) echo '</optgroup>'; ?>
					</select>
				</div>
				<div class="col-12 col-md-3 d-grid">
					<button type="submit" class="btn btn-primary fw-semibold">ตั้งเป็นเลขารวม</button>
				</div>
			</form>

			<?php if (empty($central_secs)): ?>
				<div class="text-muted text-center py-3 small border rounded bg-light-subtle">ยังไม่มีหัวหน้าเลขานุการ (เลขารวม)</div>
			<?php else: ?>
				<div class="list-group">
					<?php foreach ($central_secs as $cs):
						$cid = intval($cs['id']);
						$wg_lbl = $workgroups[intval($cs['working'] ?? 0)] ?? '';
					?>
					<div class="list-group-item d-flex flex-wrap align-items-center justify-content-between gap-2">
						<div>
							<div class="fw-bold text-dark">
								<?= htmlspecialchars(trim((string)($cs['category_name'] ?? '-')), ENT_QUOTES, 'UTF-8'); ?>
								<span class="badge rounded-pill text-bg-warning text-dark ms-1">หัวหน้าเลขานุการ (เลขารวม)</span>
							</div>
							<div class="small text-muted">
								<?= htmlspecialchars(trim((string)($cs['posit'] ?? '')), ENT_QUOTES, 'UTF-8'); ?>
								<?= $wg_lbl !== '' ? ' · ' . htmlspecialchars($wg_lbl, ENT_QUOTES, 'UTF-8') : ''; ?>
							</div>
						</div>
						<div class="d-flex gap-2">
							<a href="?name=admin&amp;file=user_cp&amp;op=minepass_edit&amp;id=<?= $cid; ?>" class="btn btn-outline-secondary btn-sm">แก้ไขบัญชี</a>
							<form method="post" action="?name=admin&amp;file=exec_secretaries" onsubmit="return confirm('ยืนยันยกเลิกสิทธิ์หัวหน้าเลขานุการ (เลขารวม) ของท่านนี้?');">
								<input type="hidden" name="mo_token" value="<?= htmlspecialchars($mo_token, ENT_QUOTES, 'UTF-8'); ?>">
								<input type="hidden" name="act" value="revoke_central">
								<input type="hidden" name="sec_id" value="<?= $cid; ?>">
								<button type="submit" class="btn btn-outline-danger btn-sm fw-semibold">ยกเลิกสิทธิ์</button>
							</form>
						</div>
					</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	</div>

	<!-- ส่วนที่ 2: แต่งตั้งเลขานุการส่วนตัวแยกตามผู้บริหาร -->
	<div class="card border-0 shadow-sm mb-4" style="border-radius:14px;">
		<div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
			<div>
				<h6 class="mb-0 fw-bold text-dark">👥 แต่งตั้งเลขานุการส่วนตัว (แยกตามผู้บริหาร)</h6>
				<div class="small text-muted">เลขาส่วนตัวจะดูแลได้เฉพาะผู้บริหารท่านที่ถูกผูกไว้เท่านั้น</div>
			</div>
			<span class="badge rounded-pill text-bg-info text-dark"><?= $total_personal; ?> รายการ</span>
		</div>
		<div class="card-body p-3 p-md-4">
			<form method="post" action="?name=admin&amp;file=exec_secretaries" class="p-3 rounded-3 border bg-light-subtle mb-4">
				<input type="hidden" name="mo_token" value="<?= htmlspecialchars($mo_token, ENT_QUOTES, 'UTF-8'); ?>">
				<input type="hidden" name="act" value="add_personal">
				<div class="row g-3 align-items-end">
					<div class="col-12 col-md-4">
						<label class="form-label small fw-semibold mb-1" for="mo-exec-sel">ผู้บริหาร</label>
						<select name="exec_id" id="mo-exec-sel" class="form-select" required>
							<option value="">-- เลือกผู้บริหาร --</option>
							<?php foreach ($execs as $ex):
								$eid = intval($ex['id']);
								$is_dir_opt = ((string)($ex['work'] ?? '') === '2' || (string)($ex['odpr'] ?? '') === 'D2') ? '1' : '0';
								$role_lbl = ((string)($ex['work'] ?? '') === '2') ? 'ผอ.สำนักงาน' : (((string)($ex['odpr'] ?? '') === 'D2') ? 'รักษาราชการแทน ผอ.' : 'รอง ผอ.สำนักงาน');
							?>
								<option value="<?= $eid; ?>" data-is-dir="<?= $is_dir_opt; ?>">[<?= $role_lbl; ?>] <?= htmlspecialchars(trim((string)($ex['category_name'] ?? '-')), ENT_QUOTES, 'UTF-8'); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="col-12 col-md-4">
						<label class="form-label small fw-semibold mb-1" for="mo-psec-sel">เลขานุการ</label>
						<select name="sec_id" id="mo-psec-sel" class="form-select" required>
							<option value="">-- เลือกบุคลากร --</option>
							<?php
							$cur_wg = null;
							foreach ($all_staff as $st):
								$wg_id = intval($st['working'] ?? 0);
								$wg_lbl = $workgroups[$wg_id] ?? 'กลุ่มงานอื่นๆ';
								if ($cur_wg !== $wg_id):
									if ($cur_wg !== null) echo '</optgroup>';
									echo '<optgroup label="' . htmlspecialchars($wg_lbl, ENT_QUOTES, 'UTF-8') . '">';
									$cur_wg = $wg_id;
								endif;
							?>
								<option value="<?= intval($st['id']); ?>"><?= htmlspecialchars(trim((string)($st['category_name'] ?? '-')), ENT_QUOTES, 'UTF-8'); ?></option>
							<?php endforeach; if ($cur_wg !== null) echo '</optgroup>'; ?>
						</select>
					</div>
					<div class="col-12 col-md-4">
						<div class="form-label small fw-semibold mb-1">ขอบเขตสิทธิ์</div>
						<div class="d-flex flex-column gap-1">
							<label class="form-check small mb-0">
								<input class="form-check-input" type="checkbox" name="can_proxy_doc" value="1" checked>
								<span class="form-check-label">ทำเอกสารแทน (จองรถ/ไปราชการ/ลา)</span>
							</label>
							<label class="form-check small mb-0">
								<input class="form-check-input" type="checkbox" name="can_attendance" value="1" checked>
								<span class="form-check-label">ลงเวลาปฏิบัติราชการแทน</span>
							</label>
							<label class="form-check small mb-0" id="mo-add-memo-wrap" style="display:none;">
								<input class="form-check-input" type="checkbox" name="can_memo" id="mo-add-memo-chk" value="1" checked>
								<span class="form-check-label">บันทึกข้อความ (ลงนัด / มอบ)</span>
							</label>
						</div>
					</div>
				</div>
				<div class="mt-3 text-end">
					<button type="submit" class="btn btn-primary fw-semibold px-4">บันทึกการจับคู่ผู้บริหาร–เลขา</button>
				</div>
			</form>
			<script>
			(function(){
				var sel = document.getElementById('mo-exec-sel');
				var wrap = document.getElementById('mo-add-memo-wrap');
				var chk = document.getElementById('mo-add-memo-chk');
				if (!sel || !wrap || !chk) return;
				function syncMemoOpt() {
					var opt = sel.options[sel.selectedIndex];
					var isDir = opt && opt.getAttribute('data-is-dir') === '1';
					wrap.style.display = isDir ? '' : 'none';
					chk.disabled = !isDir;
					if (isDir) chk.checked = true;
				}
				sel.addEventListener('change', syncMemoOpt);
				syncMemoOpt();
			})();
			</script>

			<!-- ภาพรวมตารางจับคู่แยกตามผู้บริหาร -->
			<?php if (empty($execs)): ?>
				<div class="text-center text-muted py-4">ไม่พบข้อมูลผู้บริหารในระบบ</div>
			<?php else: ?>
				<div class="d-flex flex-column gap-3">
					<?php foreach ($execs as $ex):
						$eid = intval($ex['id']);
						$ework = (string)($ex['work'] ?? '');
						$eodpr = (string)($ex['odpr'] ?? '');
						if ($ework === '2') {
							$role_badge = 'ผอ.สำนักงาน';
							$badge_cls  = 'text-bg-primary';
						} elseif ($eodpr === 'D2') {
							$role_badge = 'รักษาราชการแทน ผอ.';
							$badge_cls  = 'text-bg-warning text-dark';
						} else {
							$role_badge = 'รอง ผอ.สำนักงาน';
							$badge_cls  = 'text-bg-info text-dark';
						}
						$rows = $assign_by_exec[$eid] ?? array();
					?>
					<div class="border rounded-3 overflow-hidden">
						<div class="bg-light px-3 py-2 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
							<div class="d-flex flex-wrap align-items-center gap-2">
								<span class="badge rounded-pill <?= $badge_cls; ?>"><?= $role_badge; ?></span>
								<strong class="text-dark"><?= htmlspecialchars(trim((string)($ex['category_name'] ?? '-')), ENT_QUOTES, 'UTF-8'); ?></strong>
							</div>
							<span class="small text-muted">เลขาส่วนตัว <?= count($rows); ?> คน</span>
						</div>
						<div class="p-3">
							<?php if (empty($rows)): ?>
								<div class="small text-muted">ยังไม่ได้แต่งตั้งเลขานุการส่วนตัว (ใช้หัวหน้าเลขานุการรวมดูแลแทน)</div>
							<?php else: ?>
								<div class="d-flex flex-column gap-2">
									<?php foreach ($rows as $ar):
										$rid = intval($ar['id']);
										$sec_is_central = ((string)($ar['sec_work'] ?? '') === '9' || (string)($ar['sec_raekha'] ?? '') === '9');
										$aby = trim((string)($ar['assigned_by_name'] ?? ''));
									?>
									<div class="p-2 px-3 rounded border bg-white d-flex flex-wrap align-items-center justify-content-between gap-2">
										<div>
											<div class="fw-semibold text-dark">
												<?= htmlspecialchars(trim((string)($ar['sec_name'] ?? '-')), ENT_QUOTES, 'UTF-8'); ?>
												<?php if ($sec_is_central): ?>
													<span class="badge rounded-pill text-bg-warning text-dark ms-1">เลขารวม</span>
												<?php endif; ?>
											</div>
											<div class="small text-muted">
												<?= htmlspecialchars(trim((string)($ar['sec_posit'] ?? '')), ENT_QUOTES, 'UTF-8'); ?>
												<?= $aby !== '' ? ' · แต่งตั้งโดย: ' . htmlspecialchars($aby, ENT_QUOTES, 'UTF-8') : ''; ?>
											</div>
										</div>
										<div class="d-flex flex-wrap align-items-center gap-2">
											<form method="post" action="?name=admin&amp;file=exec_secretaries" class="d-flex flex-wrap align-items-center gap-2 small">
												<input type="hidden" name="mo_token" value="<?= htmlspecialchars($mo_token, ENT_QUOTES, 'UTF-8'); ?>">
												<input type="hidden" name="act" value="update_personal">
												<input type="hidden" name="row_id" value="<?= $rid; ?>">
												<label class="form-check mb-0">
													<input class="form-check-input" type="checkbox" name="can_proxy_doc" value="1" <?= !empty($ar['can_proxy_doc']) ? 'checked' : ''; ?>>
													<span class="form-check-label">เอกสาร</span>
												</label>
												<label class="form-check mb-0">
													<input class="form-check-input" type="checkbox" name="can_attendance" value="1" <?= !empty($ar['can_attendance']) ? 'checked' : ''; ?>>
													<span class="form-check-label">ลงเวลา</span>
												</label>
												<?php if ($ework === '2' || $eodpr === 'D2'): ?>
												<label class="form-check mb-0">
													<input class="form-check-input" type="checkbox" name="can_memo" value="1" <?= !empty($ar['can_memo']) ? 'checked' : ''; ?>>
													<span class="form-check-label">ลงนัด/มอบ</span>
												</label>
												<?php endif; ?>
												<button type="submit" class="btn btn-outline-primary btn-sm py-0 px-2">บันทึก</button>
											</form>
											<form method="post" action="?name=admin&amp;file=exec_secretaries" onsubmit="return confirm('ยืนยันยกเลิกการแต่งตั้งเลขานุการท่านนี้?');">
												<input type="hidden" name="mo_token" value="<?= htmlspecialchars($mo_token, ENT_QUOTES, 'UTF-8'); ?>">
												<input type="hidden" name="act" value="revoke_personal">
												<input type="hidden" name="row_id" value="<?= $rid; ?>">
												<button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2">ยกเลิก</button>
											</form>
										</div>
									</div>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
						</div>
					</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	</div>
</div>
