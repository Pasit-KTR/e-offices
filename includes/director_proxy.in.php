<?php
if (preg_match("/director_proxy\.in\.php/i", $_SERVER['PHP_SELF'] ?? '')) {
	Header("Location: ../index.php");
	die();
}

/**
 * Helper สำหรับเมนูเลขาหน้าห้อง: บันทึกและเสนอเอกสารในนามผู้บริหาร (ผอ.สำนักงาน / รอง ผอ.สำนักงาน)
 * รองรับ: จองรถยนต์ (car), ไปราชการ (approval), ขออนุญาตลา (tkk6)
 * - ตรวจสอบสิทธิ์เลขา (work='9' หรือ raekha='9' และ status='1') ทุกครั้งทั้งหน้าฟอร์มและตอนบันทึก
 * - เมื่อเข้าด้วย ?for_director=1 โดยยังไม่ระบุ for_exec_id จะแสดงหน้าเลือกผู้บริหาร (ผอ.สำนักงาน / รอง ผอ.สำนักงาน เรียงตาม user_cp)
 * - เมื่อเลือกแล้ว (?for_director=1&for_exec_id=<id>) ดึงบัญชีผู้บริหารท่านนั้นมาเป็นเจ้าของรายการเสมือนผู้บริหารเขียนเอง
 * - บันทึก Audit Log ว่าเลขาคนใดเป็นผู้บันทึกแทนผู้บริหารท่านใด
 */

function mo_proxy_is_requested() {
	return (!empty($_GET['for_director']) && (string)$_GET['for_director'] === '1')
		|| (!empty($_POST['for_director']) && (string)$_POST['for_director'] === '1');
}

function mo_proxy_ensure_secretary_table($db) {
	static $checked = array();
	$key = defined('DB_NAME') ? (string)DB_NAME : 'default';
	if (!empty($checked[$key])) return true;
	$sql = "CREATE TABLE IF NOT EXISTS `web_exec_secretary` (
		`id` INT(11) NOT NULL AUTO_INCREMENT,
		`exec_id` INT(11) NOT NULL DEFAULT 0,
		`sec_id` INT(11) NOT NULL DEFAULT 0,
		`can_proxy_doc` TINYINT(1) NOT NULL DEFAULT 1,
		`can_attendance` TINYINT(1) NOT NULL DEFAULT 1,
		`can_memo` TINYINT(1) NOT NULL DEFAULT 0,
		`assigned_by` INT(11) NOT NULL DEFAULT 0,
		`assigned_by_name` VARCHAR(150) NOT NULL DEFAULT '',
		`status` TINYINT(1) NOT NULL DEFAULT 1,
		`created_at` DATETIME DEFAULT NULL,
		`updated_at` DATETIME DEFAULT NULL,
		PRIMARY KEY (`id`),
		UNIQUE KEY `uq_exec_sec` (`exec_id`, `sec_id`),
		KEY `idx_sec_status` (`sec_id`, `status`),
		KEY `idx_exec_status` (`exec_id`, `status`)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
	$ok = (bool)@$db->select_query($sql);
	if ($ok) {
		$q_col = @$db->select_query("SHOW COLUMNS FROM `web_exec_secretary` LIKE 'can_memo'");
		$has_col = ($q_col && $db->fetch($q_col));
		if (!$has_col) {
			$added = (bool)@$db->select_query("ALTER TABLE `web_exec_secretary` ADD COLUMN `can_memo` TINYINT(1) NOT NULL DEFAULT 0 AFTER `can_attendance`");
			if ($added) {
				// เปิดสิทธิ์บันทึกข้อความ (ลงนัด/มอบ) ให้เลขาส่วนตัวของ ผอ.สำนักงาน ที่มีอยู่เดิมโดยอัตโนมัติ
				@$db->select_query("UPDATE `web_exec_secretary` s INNER JOIN `" . TB_user . "` u ON u.id = s.exec_id SET s.can_memo='1' WHERE s.status='1' AND (u.work='2' OR u.odpr='D2')");
			}
		}
		$checked[$key] = true;
	}
	return $ok;
}

function mo_proxy_is_executive_row($row) {
	if (!is_array($row)) return false;
	if ((int)($row['status'] ?? 0) !== 1) return false;
	$work = (string)($row['work'] ?? '');
	$odpr = (string)($row['odpr'] ?? '');
	return ($work === '2' || $work === '3' || $odpr === 'D2');
}

function mo_proxy_is_central_secretary($row) {
	if (!is_array($row)) return false;
	return ((string)($row['work'] ?? '') === '9' || (string)($row['raekha'] ?? '') === '9')
		&& (int)($row['status'] ?? 0) === 1;
}

function mo_proxy_get_secretary_assignments($db, $sec_id, $scope = 'all') {
	$sec_id = intval($sec_id);
	if ($sec_id <= 0) return array();
	mo_proxy_ensure_secretary_table($db);
	$where = "sec_id='{$sec_id}' AND status='1'";
	if ($scope === 'doc') {
		$where .= " AND can_proxy_doc='1'";
	} elseif ($scope === 'attendance') {
		$where .= " AND can_attendance='1'";
	} elseif ($scope === 'memo') {
		$where .= " AND can_memo='1'";
	}
	$q = @$db->select_query("SELECT * FROM `web_exec_secretary` WHERE {$where} ORDER BY id ASC");
	$rows = array();
	while ($q && ($r = $db->fetch($q))) {
		$rows[] = $r;
	}
	return $rows;
}

function mo_proxy_get_secretary_summary($db, $sec_id) {
	$assigns = mo_proxy_get_secretary_assignments($db, $sec_id, 'all');
	if (empty($assigns)) return array();
	$eids = array();
	$amap = array();
	foreach ($assigns as $a) {
		$eid = intval($a['exec_id'] ?? 0);
		if ($eid > 0) {
			$eids[] = $eid;
			$amap[$eid] = $a;
		}
	}
	if (empty($eids)) return array();
	$q = @$db->select_query("SELECT id, category_name, posit, work, odpr FROM `" . TB_user . "` WHERE id IN (" . implode(',', $eids) . ") AND status='1' ORDER BY (CASE WHEN work='2' THEN 0 WHEN odpr='D2' THEN 1 ELSE 2 END) ASC, id ASC");
	$out = array();
	while ($q && ($u = $db->fetch($q))) {
		$eid = intval($u['id'] ?? 0);
		$u['can_proxy_doc'] = intval($amap[$eid]['can_proxy_doc'] ?? 0);
		$u['can_attendance'] = intval($amap[$eid]['can_attendance'] ?? 0);
		$u['can_memo'] = intval($amap[$eid]['can_memo'] ?? 0);
		$out[] = $u;
	}
	return $out;
}

function mo_proxy_user_menu_caps($db, $user_row) {
	$res = array(
		'is_central'     => false,
		'can_doc'        => false,
		'can_attendance' => false,
		'can_memo'       => false,
		'has_any'        => false,
		'assigned_count' => 0,
	);
	if (!is_array($user_row) || (int)($user_row['status'] ?? 0) !== 1) return $res;
	if (mo_proxy_is_central_secretary($user_row)) {
		$res['is_central']     = true;
		$res['can_doc']        = true;
		$res['can_attendance'] = true;
		$res['can_memo']       = true;
		$res['has_any']        = true;
		return $res;
	}
	$uid = intval($user_row['id'] ?? 0);
	if ($uid <= 0) return $res;
	$assigns = mo_proxy_get_secretary_assignments($db, $uid, 'all');
	$res['assigned_count'] = count($assigns);
	foreach ($assigns as $a) {
		if (!empty($a['can_proxy_doc'])) $res['can_doc'] = true;
		if (!empty($a['can_attendance'])) $res['can_attendance'] = true;
		if (!empty($a['can_memo'])) $res['can_memo'] = true;
	}
	$res['has_any'] = ($res['can_doc'] || $res['can_attendance'] || $res['can_memo']);
	return $res;
}

function mo_proxy_list_executives($db, $allowed_exec_ids = null) {
	if (is_array($allowed_exec_ids)) {
		$clean = array();
		foreach ($allowed_exec_ids as $eid) {
			$eid = intval($eid);
			if ($eid > 0) $clean[$eid] = $eid;
		}
		if (empty($clean)) return array();
		$id_filter = " AND id IN (" . implode(',', $clean) . ")";
	} else {
		$id_filter = '';
	}
	$ord = function_exists('mo_user_order_sql') ? mo_user_order_sql('', true) : 'id ASC';
	$sql = "SELECT * FROM " . TB_user
		. " WHERE status='1' AND (work='2' OR odpr='D2' OR work='3'){$id_filter}"
		. " ORDER BY (CASE WHEN work='2' THEN 0 WHEN odpr='D2' THEN 1 ELSE 2 END) ASC, " . $ord;
	$q = $db->select_query($sql);
	$list = array();
	$seen = array();
	while ($q && ($row = $db->fetch($q))) {
		$id = intval($row['id'] ?? 0);
		if ($id <= 0 || isset($seen[$id])) continue;
		$seen[$id] = true;
		$list[] = $row;
	}
	return $list;
}

function mo_proxy_resolve_actor($db, $scope = 'doc') {
	$res = array(
		'requested'     => mo_proxy_is_requested(),
		'active'        => false,
		'needs_pick'    => false,
		'executives'    => array(),
		'exec_id'       => 0,
		'director'      => null,
		'secretary'     => null,
		'is_central'    => false,
		'qs_amp'        => '',
		'qs_raw'        => '',
		'hidden_fields' => '',
		'error'         => '',
	);
	if (!$res['requested']) {
		return $res;
	}

	$sess_user = isset($_SESSION['user_user']) ? trim((string)$_SESSION['user_user']) : '';
	if ($sess_user === '') {
		$res['error'] = 'กรุณาเข้าสู่ระบบก่อนดำเนินการ';
		return $res;
	}

	$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
	$safe_u = function_exists('mysql_real_escape_string') ? mysql_real_escape_string($sess_user) : addslashes($sess_user);
	$q_me   = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$safe_u}' LIMIT 1");
	$me     = $q_me ? $db->fetch($q_me) : null;

	if (!is_array($me) || (int)($me['status'] ?? 0) !== 1) {
		$res['error'] = 'ไม่พบข้อมูลบัญชีผู้ใช้งาน หรือบัญชีถูกปิดการใช้งาน';
		return $res;
	}

	$is_central = mo_proxy_is_central_secretary($me);
	$allowed_ids = null;

	if (!$is_central) {
		$assigns = mo_proxy_get_secretary_assignments($db, intval($me['id'] ?? 0), $scope);
		if (empty($assigns)) {
			$res['error'] = ($scope === 'attendance')
				? 'คุณยังไม่ได้รับแต่งตั้งให้ลงเวลาปฏิบัติราชการแทนผู้บริหาร'
				: 'เฉพาะเลขาหน้าห้อง หรือเลขานุการส่วนตัวที่ได้รับแต่งตั้งเท่านั้น จึงจะสามารถดำเนินการในนามผู้บริหารได้';
			return $res;
		}
		$allowed_ids = array();
		foreach ($assigns as $a) {
			$allowed_ids[] = intval($a['exec_id'] ?? 0);
		}
	}

	$execs = mo_proxy_list_executives($db, $allowed_ids);
	if (empty($execs)) {
		$res['error'] = 'ไม่พบข้อมูลบัญชีผู้บริหาร (ผอ.สำนักงาน / รอง ผอ.สำนักงาน) ที่คุณได้รับมอบหมายให้ดูแล';
		return $res;
	}

	$res['secretary']  = $me;
	$res['executives'] = $execs;
	$res['is_central'] = $is_central;

	$chosen_id = intval($_GET['for_exec_id'] ?? ($_POST['for_exec_id'] ?? 0));
	if ($chosen_id <= 0) {
		$res['needs_pick'] = true;
		return $res;
	}

	$chosen = null;
	foreach ($execs as $ex) {
		if (intval($ex['id'] ?? 0) === $chosen_id) {
			$chosen = $ex;
			break;
		}
	}
	if (!$chosen) {
		$res['needs_pick'] = true;
		$res['error']      = 'คุณไม่มีสิทธิ์ดำเนินการในนามผู้บริหารท่านที่เลือก กรุณาเลือกใหม่อีกครั้ง';
		return $res;
	}

	$res['active']        = true;
	$res['exec_id']       = $chosen_id;
	$res['director']      = $chosen;
	$res['qs_amp']        = '&amp;for_director=1&amp;for_exec_id=' . $chosen_id;
	$res['qs_raw']        = '&for_director=1&for_exec_id=' . $chosen_id;
	$res['hidden_fields'] = '<input type="hidden" name="for_director" value="1"><input type="hidden" name="for_exec_id" value="' . $chosen_id . '">';
	return $res;
}

function mo_proxy_build_url_with_exec($exec_id = 0) {
	$params = $_GET;
	$params['for_director'] = '1';
	if ($exec_id > 0) {
		$params['for_exec_id'] = (string)$exec_id;
	} else {
		unset($params['for_exec_id']);
	}
	unset($params['action']);
	return '?' . http_build_query($params);
}

function mo_proxy_render_banner($ctx, $module_label = '') {
	if (!is_array($ctx)) return;
	$lbl = trim((string)$module_label);

	// โหมดเลือกผู้บริหาร (เมื่อเพิ่งกดเข้าจากเมนู "ในนามผู้บริหาร")
	if (!empty($ctx['needs_pick'])) {
		$execs    = is_array($ctx['executives'] ?? null) ? $ctx['executives'] : array();
		$sec_name = trim((string)($ctx['secretary']['category_name'] ?? ($_SESSION['user_user'] ?? '')));
		?>
<div class="container-md py-3 px-2" style="max-width:760px;">
	<?php if (!empty($ctx['error'])): ?>
		<div class="alert alert-danger fw-semibold mb-3"><?= htmlspecialchars((string)$ctx['error'], ENT_QUOTES, 'UTF-8'); ?></div>
	<?php endif; ?>
	<div class="card border-0 shadow-sm" style="border-radius:14px;overflow:hidden;">
		<div class="card-header bg-warning-subtle border-bottom py-3 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
			<div>
				<h5 class="mb-0 fw-bold text-dark">👤 เลือกผู้บริหารที่ต้องการดำเนินการแทน<?= $lbl !== '' ? (' — ' . htmlspecialchars($lbl, ENT_QUOTES, 'UTF-8')) : ''; ?></h5>
				<div class="small text-muted mt-1">ผู้บันทึกแทน (เลขา): <strong><?= htmlspecialchars($sec_name, ENT_QUOTES, 'UTF-8'); ?></strong> · กรุณาเลือก ผอ.สำนักงาน หรือ รอง ผอ.สำนักงาน</div>
			</div>
			<a href="index.php" class="btn btn-outline-secondary btn-sm fw-semibold">&larr; กลับหน้าหลัก</a>
		</div>
		<div class="card-body p-3 p-md-4">
			<div class="row g-3">
				<?php foreach ($execs as $ex):
					$eid   = intval($ex['id'] ?? 0);
					$ename = trim((string)($ex['category_name'] ?? '-'));
					$epos  = trim((string)($ex['posit'] ?? ''));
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
					$pick_href = mo_proxy_build_url_with_exec($eid);
				?>
				<div class="col-12">
					<a href="<?= htmlspecialchars($pick_href, ENT_QUOTES, 'UTF-8'); ?>" class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-3 rounded-3 border bg-light-subtle text-decoration-none text-dark shadow-sm">
						<div>
							<div class="d-flex flex-wrap align-items-center gap-2 mb-1">
								<span class="badge rounded-pill <?= $badge_cls; ?>"><?= htmlspecialchars($role_badge, ENT_QUOTES, 'UTF-8'); ?></span>
								<span class="fw-bold fs-6 text-dark"><?= htmlspecialchars($ename, ENT_QUOTES, 'UTF-8'); ?></span>
							</div>
							<?php if ($epos !== ''): ?>
								<div class="small text-muted"><?= htmlspecialchars($epos, ENT_QUOTES, 'UTF-8'); ?></div>
							<?php endif; ?>
						</div>
						<span class="btn btn-primary btn-sm fw-semibold px-3">ดำเนินการในนามท่านนี้ &rarr;</span>
					</a>
				</div>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
</div>
		<?php
		return;
	}

	if (!empty($ctx['error'])) {
		echo '<div class="alert alert-danger fw-semibold my-3" role="alert" style="max-width:960px;margin-left:auto;margin-right:auto;">'
			. htmlspecialchars((string)$ctx['error'], ENT_QUOTES, 'UTF-8')
			. '</div>';
		return;
	}
	if (empty($ctx['active']) || empty($ctx['director'])) return;

	$dir_name   = trim((string)($ctx['director']['category_name'] ?? 'ผู้บริหาร'));
	$dir_pos    = trim((string)($ctx['director']['posit'] ?? ''));
	$sec_name   = trim((string)($ctx['secretary']['category_name'] ?? ($_SESSION['user_user'] ?? '')));
	$switch_url = mo_proxy_build_url_with_exec(0);
	?>
<div class="alert alert-warning border-warning shadow-sm my-3 text-start d-flex flex-wrap align-items-center justify-content-between gap-2" role="alert" style="max-width:980px;margin-left:auto;margin-right:auto;background:#fffbeb;border-left:5px solid #d97706 !important;color:#78350f;">
	<div>
		<div class="fw-bold mb-1">
			&#9998; กำลังดำเนินการในนามผู้บริหาร<?= $lbl !== '' ? ' — ' . htmlspecialchars($lbl, ENT_QUOTES, 'UTF-8') : ''; ?>
		</div>
		<div class="small">
			ผู้ยื่นคำขอ: <strong><?= htmlspecialchars($dir_name, ENT_QUOTES, 'UTF-8'); ?></strong><?= $dir_pos !== '' ? ' (' . htmlspecialchars($dir_pos, ENT_QUOTES, 'UTF-8') . ')' : ''; ?>
			· บันทึกโดยเลขา: <strong><?= htmlspecialchars($sec_name, ENT_QUOTES, 'UTF-8'); ?></strong><br>
			เมื่อบันทึกแล้ว ระบบจะดำเนินการเสนอพิจารณาตามขั้นตอนปกติ
		</div>
	</div>
	<a href="<?= htmlspecialchars($switch_url, ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-outline-warning btn-sm fw-semibold text-dark bg-white">เปลี่ยนผู้บริหาร</a>
</div>
	<?php
}

function mo_proxy_audit($ctx, $action_key, $detail) {
	if (empty($ctx['active']) || !function_exists('mo_sec_audit_log')) return;
	$actor    = (string)($ctx['secretary']['username'] ?? ($_SESSION['user_user'] ?? 'secretary'));
	$dir_name = (string)($ctx['director']['category_name'] ?? 'ผู้บริหาร');
	mo_sec_audit_log((string)$action_key, $actor, (string)$detail . ' (บันทึกในนามผู้บริหาร: ' . $dir_name . ')', 'user');
}
