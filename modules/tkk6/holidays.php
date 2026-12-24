<?php
/**
 * Public Holidays Management Page (?name=tkk6&file=holidays)
 * Accessible by Leave Officers (la='10' OR work='10') or Admin.
 */
require_once __DIR__ . '/holiday_helper.php';
require_once dirname(dirname(__DIR__)) . '/includes/google_calendar.in.php';

$is_admin = !empty($_SESSION['admin_user']);
if (!$is_admin) {
	CheckUser($_SESSION['user_user'] ?? '', $_SESSION['user_pwd'] ?? '');
}

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
mo_tkk6_ensure_holidays_table($db);

if (function_exists('mo_ensure_la_school_column')) {
	mo_ensure_la_school_column($db);
}
$me = array();
if (!empty($_SESSION['user_user'])) {
	$u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
	$me = $db->fetch($db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$u_esc}' LIMIT 1")) ?: array();
	if (function_exists('mo_tkk6_merge_auth_role_flags')) {
		$me = mo_tkk6_merge_auth_role_flags($me);
	}
}

$is_leave_officer = (function_exists('mo_is_office_leave_officer') && mo_is_office_leave_officer($me))
	|| (function_exists('mo_is_school_leave_officer') && mo_is_school_leave_officer($me))
	|| ((string)($me['la'] ?? '') === '10' || (string)($me['work'] ?? '') === '10' || (string)($me['la_school'] ?? '') === '22' || (string)($me['work'] ?? '') === '22');
$is_level_admin   = ((string)($me['level'] ?? '') === '1');
$can_manage       = ($is_admin || $is_leave_officer || $is_level_admin);

if (!$can_manage) {
	$db->closedb();
	echo '<div class="container-md my-4"><div class="alert alert-danger border-0 shadow-sm">⛔ สิทธิ์การเข้าถึงจำกัดเฉพาะเจ้าหน้าที่วันลา หรือผู้ดูแลระบบเท่านั้น</div><a href="javascript:history.back();" class="btn btn-outline-secondary btn-sm">&larr; ย้อนกลับ</a></div>';
	return;
}

$flash_msg  = '';
$flash_type = 'success';
$action     = (string)($_POST['mo_action'] ?? $_GET['action'] ?? '');
$gcal_candidates   = function_exists('mo_gcal_login_holiday_candidates') ? mo_gcal_login_holiday_candidates() : array();
$gcal_selected_cid = !empty($gcal_candidates) ? (string)$gcal_candidates[0]['id'] : '';
$gcal_pull_year    = 'all';
$gcal_preview      = null;
$gcal_meta         = array('name' => '', 'description' => '');
$gcal_pick_err     = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'add') {
	$h_date  = trim((string)($_POST['holiday_date'] ?? ''));
	$h_title = trim((string)($_POST['title'] ?? ''));
	$h_year  = trim((string)($_POST['yearla'] ?? ''));

	if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $h_date) || strtotime($h_date) === false) {
		$flash_msg  = 'กรุณาเลือกวันที่วันหยุดราชการให้ถูกต้อง';
		$flash_type = 'danger';
	} elseif ($h_title === '') {
		$flash_msg  = 'กรุณาระบุชื่อวันหยุดราชการ';
		$flash_type = 'danger';
	} else {
		if ($h_year === '') {
			$h_year = (string)(intval(substr($h_date, 0, 4)) + 543);
		}
		$d_esc = mysql_real_escape_string($h_date);
		$t_esc = mysql_real_escape_string($h_title);
		$y_esc = mysql_real_escape_string($h_year);
		$uid   = intval($me['id'] ?? 0);
		$now   = time();

		$exists = $db->fetch($db->select_query("SELECT id FROM web_holidays WHERE holiday_date='{$d_esc}' LIMIT 1"));
		$mirrored_yr = '';
		if (!empty($exists)) {
			$upd = @mysql_query("UPDATE web_holidays SET title='{$t_esc}', yearla='{$y_esc}' WHERE id='" . intval($exists['id']) . "'");
			if ($upd) {
				$mirrored_yr = mo_tkk6_mirror_holiday_to_year_db($h_date, $h_title, $h_year, $uid, $now);
				$flash_msg  = 'อัปเดตข้อมูลวันหยุดราชการเรียบร้อยแล้ว' . ($mirrored_yr !== '' ? " (บันทึกซิงค์ลงฐานข้อมูลปี พ.ศ. {$mirrored_yr} แล้ว)" : '');
				$flash_type = 'success';
			} else {
				$flash_msg  = 'ไม่สามารถอัปเดตข้อมูลวันหยุดราชการได้';
				$flash_type = 'danger';
			}
		} else {
			$ins = @mysql_query("INSERT INTO web_holidays (holiday_date, title, yearla, created_by, created_at) VALUES ('{$d_esc}', '{$t_esc}', '{$y_esc}', '{$uid}', '{$now}')");
			if ($ins) {
				$mirrored_yr = mo_tkk6_mirror_holiday_to_year_db($h_date, $h_title, $h_year, $uid, $now);
				$flash_msg  = 'บันทึกวันหยุดราชการเรียบร้อยแล้ว' . ($mirrored_yr !== '' ? " (บันทึกซิงค์ลงฐานข้อมูลปี พ.ศ. {$mirrored_yr} แล้ว)" : '');
				$flash_type = 'success';
			} else {
				$flash_msg  = 'ไม่สามารถบันทึกวันหยุดราชการได้';
				$flash_type = 'danger';
			}
		}
	}
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'fetch_gcal_preview') {
	$req_cid = trim((string)($_POST['gcal_cid'] ?? ''));
	$gcal_pull_year = trim((string)($_POST['gcal_year'] ?? 'all'));
	if ($gcal_pull_year === '') $gcal_pull_year = 'all';

	$allowed_cids = array();
	foreach ($gcal_candidates as $gc) {
		$allowed_cids[(string)$gc['id']] = true;
	}
	if ($req_cid !== '' && isset($allowed_cids[$req_cid])) {
		$gcal_selected_cid = $req_cid;
	}

	if ($gcal_selected_cid === '') {
		$flash_msg  = 'ยังไม่ได้ตั้งค่าปฏิทิน Google Calendar บนหน้าเข้าสู่ระบบ';
		$flash_type = 'warning';
	} else {
		$ics = mo_gcal_fetch_ics($gcal_selected_cid, true, 0);
		if ($ics === '') {
			$flash_msg  = 'ไม่สามารถเชื่อมต่อดึงข้อมูลจาก Google Calendar ได้ (ตรวจสอบอินเทอร์เน็ตของเซิร์ฟเวอร์ หรือการเปิดแชร์สาธารณะของปฏิทิน)';
			$flash_type = 'danger';
		} else {
			$gcal_meta = mo_gcal_parse_ics_meta($ics);
			$gcal_candidates = mo_gcal_login_holiday_candidates();
			$parsed = mo_gcal_parse_ics_holidays($ics, $gcal_pull_year);
			$existing_map = mo_tkk6_get_holidays_map($db);

			$gcal_preview = array();
			foreach ($parsed as $row) {
				$ymd = $row['holiday_date'];
				$has = isset($existing_map[$ymd]);
				$same = $has && (trim((string)$existing_map[$ymd]) === trim((string)$row['title']));
				$gcal_preview[] = array(
					'holiday_date' => $ymd,
					'title'        => $row['title'],
					'yearla'       => $row['yearla'],
					'status'       => !$has ? 'new' : ($same ? 'exists_same' : 'exists_diff'),
					'old_title'    => $has ? (string)$existing_map[$ymd] : '',
					'checked'      => (!$has || !$same),
				);
			}
			if (empty($gcal_preview)) {
				$gcal_pick_err = 'ไม่พบรายการวันหยุดในปฏิทิน' . ($gcal_pull_year !== 'all' ? ' สำหรับปี พ.ศ. ' . $gcal_pull_year . ' (ลองเลือก "ทั้งหมดในปฏิทิน")' : '');
			}
		}
	}
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'import_gcal') {
	$picks   = (array)($_POST['gcal_picks'] ?? array());
	$dates   = (array)($_POST['gcal_dates'] ?? array());
	$titles  = (array)($_POST['gcal_titles'] ?? array());
	$cal_lbl = trim((string)($_POST['gcal_cal_name'] ?? 'Google Calendar หน้า Login'));
	$req_cid = trim((string)($_POST['gcal_cid'] ?? ''));
	if ($req_cid !== '') $gcal_selected_cid = $req_cid;

	if (empty($picks)) {
		$flash_msg  = 'กรุณาเลือกรายการวันหยุดอย่างน้อย 1 รายการก่อนกดนำเข้า';
		$flash_type = 'warning';
	} else {
		$uid = intval($me['id'] ?? 0);
		$now = time();
		$added = 0;
		$updated = 0;
		$imported_years = array();
		$mirrored_years = array();

		foreach ($picks as $idx_raw) {
			$idx = (string)$idx_raw;
			$d = trim((string)($dates[$idx] ?? ''));
			$t = trim((string)($titles[$idx] ?? ''));
			if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) || strtotime($d) === false || $t === '') {
				continue;
			}
			$yr_be = (string)(intval(substr($d, 0, 4)) + 543);
			$d_esc = mysql_real_escape_string($d);
			$t_esc = mysql_real_escape_string($t);
			$y_esc = mysql_real_escape_string($yr_be);

			$exists = $db->fetch($db->select_query("SELECT id FROM web_holidays WHERE holiday_date='{$d_esc}' LIMIT 1"));
			if (!empty($exists)) {
				if (@mysql_query("UPDATE web_holidays SET title='{$t_esc}', yearla='{$y_esc}' WHERE id='" . intval($exists['id']) . "'")) {
					$updated++;
					$imported_years[$yr_be] = true;
					$myr = mo_tkk6_mirror_holiday_to_year_db($d, $t, $yr_be, $uid, $now);
					if ($myr !== '') $mirrored_years[$myr] = true;
				}
			} else {
				if (@mysql_query("INSERT INTO web_holidays (holiday_date, title, yearla, created_by, created_at) VALUES ('{$d_esc}', '{$t_esc}', '{$y_esc}', '{$uid}', '{$now}')")) {
					$added++;
					$imported_years[$yr_be] = true;
					$myr = mo_tkk6_mirror_holiday_to_year_db($d, $t, $yr_be, $uid, $now);
					if ($myr !== '') $mirrored_years[$myr] = true;
				}
			}
		}

		if (function_exists('mo_sec_audit_log') && ($added > 0 || $updated > 0)) {
			$actor = (string)($_SESSION['user_user'] ?? ($_SESSION['admin_user'] ?? 'staff'));
			mo_sec_audit_log('tkk6_holidays_import_gcal', $actor, "นำเข้าวันหยุดจาก {$cal_lbl} (+{$added} ใหม่, อัปเดต {$updated})", $is_admin ? 'admin' : 'user');
		}

		if ($added > 0 || $updated > 0) {
			$mirror_note = !empty($mirrored_years) ? (' · ซิงค์ลงฐานข้อมูลปี พ.ศ. ' . implode(', ', array_keys($mirrored_years)) . ' แล้ว') : '';
			$flash_msg  = "นำเข้าวันหยุดจากปฏิทิน \"{$cal_lbl}\" เรียบร้อยแล้ว (เพิ่มใหม่ {$added} รายการ, อัปเดต {$updated} รายการ{$mirror_note})";
			$flash_type = 'success';
			if (!empty($imported_years) && isset($_GET['year']) && $_GET['year'] !== 'all' && !isset($imported_years[(string)$_GET['year']])) {
				$_GET['year'] = 'all';
			}
		} else {
			$flash_msg  = 'ไม่มีรายการที่ถูกบันทึกเพิ่ม (กรุณาตรวจสอบวันที่และชื่อวันหยุด)';
			$flash_type = 'warning';
		}
	}
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'delete') {
	$del_id = intval($_POST['id'] ?? 0);
	if ($del_id > 0) {
		$del_row = $db->fetch($db->select_query("SELECT holiday_date FROM web_holidays WHERE id='{$del_id}' LIMIT 1"));
		$del_date = (string)($del_row['holiday_date'] ?? '');
		$ok = @mysql_query("DELETE FROM web_holidays WHERE id='{$del_id}' LIMIT 1");
		if ($ok) {
			$mirrored_del = ($del_date !== '') ? mo_tkk6_delete_holiday_from_year_db($del_date) : '';
			$flash_msg  = 'ลบรายการวันหยุดราชการเรียบร้อยแล้ว' . ($mirrored_del !== '' ? " (ลบออกจากฐานข้อมูลปี พ.ศ. {$mirrored_del} แล้ว)" : '');
			$flash_type = 'success';
		} else {
			$flash_msg  = 'ไม่สามารถลบรายการได้';
			$flash_type = 'danger';
		}
	}
}

$cur_be_year = intval(date('Y')) + 543;
$filter_year = trim((string)($_GET['year'] ?? ''));
if ($filter_year === '' && !isset($_GET['year'])) {
	$filter_year = (string)$cur_be_year;
}

// Fetch available years for filter dropdown
$years = array((string)$cur_be_year, (string)($cur_be_year + 1), (string)($cur_be_year - 1));
$yq = @mysql_query("SELECT DISTINCT yearla FROM web_holidays WHERE yearla != '' ORDER BY yearla DESC");
if ($yq) {
	while ($yr = @mysql_fetch_assoc($yq)) {
		$yv = trim((string)($yr['yearla'] ?? ''));
		if ($yv !== '' && !in_array($yv, $years, true)) {
			$years[] = $yv;
		}
	}
}
rsort($years);

// Fetch holiday rows
$where_sql = '';
if ($filter_year !== '' && $filter_year !== 'all') {
	$fy_esc    = mysql_real_escape_string($filter_year);
	$where_sql = " WHERE yearla='{$fy_esc}' ";
}
$holidays = array();
$hq = @mysql_query("SELECT * FROM web_holidays {$where_sql} ORDER BY holiday_date ASC");
if ($hq) {
	while ($hr = @mysql_fetch_assoc($hq)) {
		$holidays[] = $hr;
	}
}
$db->closedb();

$thai_days = array(
	1 => 'วันจันทร์',
	2 => 'วันอังคาร',
	3 => 'วันพุธ',
	4 => 'วันพฤหัสบดี',
	5 => 'วันศุกร์',
	6 => 'วันเสาร์',
	7 => 'วันอาทิตย์',
);
?>
<div class="container-lg py-3 px-2 px-md-3" style="max-width:960px;">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
		<div>
			<h2 class="h5 fw-bold text-dark mb-1">📅 จัดการวันหยุดราชการ</h2>
			<div class="small text-muted">ลงทะเบียนวันหยุดราชการเพื่อให้ระบบคำนวณวันทำการลาหักวันหยุดให้อัตโนมัติ</div>
		</div>
		<a href="javascript:history.back();" class="btn btn-outline-secondary btn-sm fw-semibold">&larr; ย้อนกลับ</a>
	</div>

	<?php if ($flash_msg !== ''): ?>
	<div class="alert alert-<?= htmlspecialchars($flash_type, ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show border-0 shadow-sm small" role="alert">
		<?= htmlspecialchars($flash_msg, ENT_QUOTES, 'UTF-8') ?>
		<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
	</div>
	<?php endif; ?>

	<!-- ดึงวันหยุดจากปฏิทินหน้า Login (Google Calendar) -->
	<div class="card border-0 shadow-sm mb-3">
		<div class="card-header bg-white py-2 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
			<div class="fw-bold text-success">📆 ดึงวันหยุดราชการจากปฏิทินหน้า Login (Google Calendar)</div>
			<?php if ($is_admin): ?>
				<a href="?name=admin&amp;file=google_calendar" class="small text-decoration-none">⚙️ ตั้งค่าปฏิทินหน้า Login</a>
			<?php endif; ?>
		</div>
		<div class="card-body p-3 p-md-4">
			<?php if (empty($gcal_candidates)): ?>
				<div class="small text-muted">
					ยังไม่ได้ตั้งค่าลิงก์ Google Calendar ในหน้าเข้าสู่ระบบ
					<?php if ($is_admin): ?>— สามารถเพิ่มได้ที่ <a href="?name=admin&amp;file=google_calendar">ตั้งค่า Google Calendar</a><?php endif; ?>
				</div>
			<?php else: ?>
				<form method="post" action="?name=tkk6&amp;file=holidays&amp;year=<?= urlencode($filter_year) ?>" class="row g-2 align-items-end">
					<input type="hidden" name="mo_action" value="fetch_gcal_preview">
					<div class="col-12 col-md-6">
						<label for="mo-hol-gcal-cid" class="form-label small fw-semibold mb-1">ปฏิทินที่เชื่อมไว้บนหน้าเข้าสู่ระบบ</label>
						<select id="mo-hol-gcal-cid" name="gcal_cid" class="form-select form-select-sm">
							<?php foreach ($gcal_candidates as $gc):
								$g_lbl = (string)$gc['label'];
								if (!empty($gc['looks_holiday'])) {
									$g_lbl .= ' (แนะนำ · วันหยุด)';
								} elseif (!$gc['is_exec']) {
									$g_lbl .= ' (ปฏิทินเพิ่มเติมหน้า Login)';
								}
							?>
								<option value="<?= htmlspecialchars((string)$gc['id'], ENT_QUOTES, 'UTF-8') ?>"<?= $gcal_selected_cid === (string)$gc['id'] ? ' selected' : '' ?>>
									<?= htmlspecialchars($g_lbl, ENT_QUOTES, 'UTF-8') ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="col-6 col-md-3">
						<label for="mo-hol-gcal-yr" class="form-label small fw-semibold mb-1">ช่วงปี พ.ศ. ที่ดึง</label>
						<select id="mo-hol-gcal-yr" name="gcal_year" class="form-select form-select-sm">
							<option value="all"<?= $gcal_pull_year === 'all' ? ' selected' : '' ?>>ทั้งหมดที่มีในปฏิทิน</option>
							<?php foreach ($years as $yv): ?>
								<option value="<?= htmlspecialchars($yv, ENT_QUOTES, 'UTF-8') ?>"<?= $gcal_pull_year === $yv ? ' selected' : '' ?>>พ.ศ. <?= htmlspecialchars($yv, ENT_QUOTES, 'UTF-8') ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="col-6 col-md-3">
						<button type="submit" class="btn btn-success btn-sm fw-semibold w-100 py-2">🔄 ดึงรายการมาตรวจสอบ</button>
					</div>
				</form>

				<?php if ($gcal_pick_err !== ''): ?>
					<div class="alert alert-warning border-0 small mt-3 mb-0"><?= htmlspecialchars($gcal_pick_err, ENT_QUOTES, 'UTF-8') ?></div>
				<?php elseif (is_array($gcal_preview) && !empty($gcal_preview)):
					$cal_title_disp = $gcal_meta['name'] !== '' ? $gcal_meta['name'] : 'Google Calendar หน้า Login';
				?>
					<hr class="my-3">
					<form method="post" action="?name=tkk6&amp;file=holidays&amp;year=<?= urlencode($filter_year) ?>">
						<input type="hidden" name="mo_action" value="import_gcal">
						<input type="hidden" name="gcal_cid" value="<?= htmlspecialchars($gcal_selected_cid, ENT_QUOTES, 'UTF-8') ?>">
						<input type="hidden" name="gcal_cal_name" value="<?= htmlspecialchars($cal_title_disp, ENT_QUOTES, 'UTF-8') ?>">
						<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
							<div class="small fw-semibold text-dark">
								พบ <span class="badge text-bg-success"><?= count($gcal_preview) ?></span> รายการจากปฏิทิน
								<span class="text-primary">"<?= htmlspecialchars($cal_title_disp, ENT_QUOTES, 'UTF-8') ?>"</span>
								<span class="text-muted fw-normal">— ตรวจสอบ/แก้ชื่อแล้วติ๊กเลือกรายการที่ต้องการนำเข้า</span>
							</div>
							<button type="submit" class="btn btn-primary btn-sm fw-semibold px-3">✅ นำเข้าวันหยุดที่เลือก</button>
						</div>
						<div class="table-responsive border rounded">
							<table class="table table-sm table-hover align-middle mb-0">
								<thead class="table-light">
									<tr class="small text-secondary">
										<th class="text-center" style="width:42px;">
											<input type="checkbox" class="form-check-input" id="mo-gcal-check-all" title="เลือกทั้งหมด / ยกเลิกทั้งหมด">
										</th>
										<th style="width:190px;">วันที่</th>
										<th>ชื่อวันหยุดราชการ (แก้ไขก่อนนำเข้าได้)</th>
										<th class="text-center" style="width:80px;">พ.ศ.</th>
										<th class="text-center" style="width:125px;">สถานะ</th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ($gcal_preview as $pidx => $pr):
										$pts = strtotime($pr['holiday_date']);
										$pdow = $pts ? (int)date('N', $pts) : 0;
										$pdow_txt = $thai_days[$pdow] ?? '';
										$pthai_dt = ($pts && function_exists('thai_date_fullmonth')) ? thai_date_fullmonth($pts) : $pr['holiday_date'];
									?>
									<tr>
										<td class="text-center">
											<input type="checkbox" class="form-check-input mo-gcal-pick" name="gcal_picks[]" value="<?= intval($pidx) ?>"<?= !empty($pr['checked']) ? ' checked' : '' ?>>
											<input type="hidden" name="gcal_dates[<?= intval($pidx) ?>]" value="<?= htmlspecialchars($pr['holiday_date'], ENT_QUOTES, 'UTF-8') ?>">
										</td>
										<td>
											<div class="fw-semibold small text-dark"><?= htmlspecialchars($pthai_dt, ENT_QUOTES, 'UTF-8') ?></div>
											<?php if ($pdow_txt !== ''): ?><div class="text-muted" style="font-size:.74rem;"><?= htmlspecialchars($pdow_txt, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
										</td>
										<td>
											<input type="text" name="gcal_titles[<?= intval($pidx) ?>]" class="form-control form-control-sm" maxlength="255" value="<?= htmlspecialchars($pr['title'], ENT_QUOTES, 'UTF-8') ?>">
											<?php if ($pr['status'] === 'exists_diff'): ?>
												<div class="text-muted" style="font-size:.72rem;">ชื่อเดิมในระบบ: <?= htmlspecialchars($pr['old_title'], ENT_QUOTES, 'UTF-8') ?></div>
											<?php endif; ?>
										</td>
										<td class="text-center"><span class="badge bg-light text-dark border"><?= htmlspecialchars($pr['yearla'], ENT_QUOTES, 'UTF-8') ?></span></td>
										<td class="text-center">
											<?php if ($pr['status'] === 'new'): ?>
												<span class="badge text-bg-success">🆕 ใหม่</span>
											<?php elseif ($pr['status'] === 'exists_same'): ?>
												<span class="badge text-bg-secondary">✓ มีแล้ว</span>
											<?php else: ?>
												<span class="badge text-bg-warning text-dark">🔄 ชื่อต่าง</span>
											<?php endif; ?>
										</td>
									</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
					</form>
				<?php endif; ?>
			<?php endif; ?>
		</div>
	</div>

	<!-- ฟอร์มเพิ่มวันหยุดราชการ -->
	<div class="card border-0 shadow-sm mb-3">
		<div class="card-header bg-white py-2 px-3 px-md-4 fw-bold text-primary">➕ ลงทะเบียนวันหยุดราชการ</div>
		<div class="card-body p-3 p-md-4">
			<form method="post" action="?name=tkk6&amp;file=holidays&amp;year=<?= urlencode($filter_year) ?>">
				<input type="hidden" name="mo_action" value="add">
				<div class="row g-3 align-items-end">
					<div class="col-12 col-sm-6 col-md-4">
						<label for="mo-hol-date" class="form-label small fw-semibold mb-1">วันที่วันหยุด <span class="text-danger">*</span></label>
						<input type="date" id="mo-hol-date" name="holiday_date" class="form-control" required>
					</div>
					<div class="col-12 col-sm-6 col-md-5">
						<label for="mo-hol-title" class="form-label small fw-semibold mb-1">ชื่อวันหยุดราชการ <span class="text-danger">*</span></label>
						<input type="text" id="mo-hol-title" name="title" class="form-control" maxlength="255" placeholder="เช่น วันขึ้นปีใหม่, วันสงกรานต์" required>
					</div>
					<div class="col-6 col-md-3">
						<label for="mo-hol-year" class="form-label small fw-semibold mb-1">ปี พ.ศ.</label>
						<input type="text" id="mo-hol-year" name="yearla" class="form-control" maxlength="10" value="<?= htmlspecialchars($filter_year !== 'all' && $filter_year !== '' ? $filter_year : (string)$cur_be_year, ENT_QUOTES, 'UTF-8') ?>" placeholder="เช่น <?= $cur_be_year ?>">
					</div>
					<div class="col-6 col-md-12 d-flex justify-content-md-end">
						<button type="submit" class="btn btn-primary fw-semibold px-4 w-100 w-md-auto">💾 บันทึกวันหยุด</button>
					</div>
				</div>
				<div class="form-text mt-2">หากเลือกวันที่ที่มีอยู่ในระบบแล้ว ระบบจะอัปเดตชื่อวันหยุดของวันนั้นให้โดยอัตโนมัติ</div>
			</form>
		</div>
	</div>

	<!-- รายการวันหยุดราชการ -->
	<div class="card border-0 shadow-sm">
		<div class="card-header bg-white py-2 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
			<div class="fw-bold text-dark">
				📋 รายการวันหยุดราชการ
				<span class="badge rounded-pill text-bg-primary ms-1"><?= count($holidays) ?></span>
			</div>
			<form method="get" action="" class="d-flex align-items-center gap-2">
				<input type="hidden" name="name" value="tkk6">
				<input type="hidden" name="file" value="holidays">
				<label for="mo-hol-filter-year" class="small text-muted mb-0 text-nowrap">กรองตามปี พ.ศ.:</label>
				<select id="mo-hol-filter-year" name="year" class="form-select form-select-sm" style="width:auto;min-width:110px;" onchange="this.form.submit()">
					<option value="all"<?= $filter_year === 'all' ? ' selected' : '' ?>>ทั้งหมด</option>
					<?php foreach ($years as $yv): ?>
					<option value="<?= htmlspecialchars($yv, ENT_QUOTES, 'UTF-8') ?>"<?= $filter_year === $yv ? ' selected' : '' ?>>พ.ศ. <?= htmlspecialchars($yv, ENT_QUOTES, 'UTF-8') ?></option>
					<?php endforeach; ?>
				</select>
			</form>
		</div>

		<?php if (empty($holidays)): ?>
			<div class="card-body text-center text-muted py-5 small">
				ยังไม่มีรายการวันหยุดราชการ<?= ($filter_year !== '' && $filter_year !== 'all') ? ' ในปี พ.ศ. ' . htmlspecialchars($filter_year, ENT_QUOTES, 'UTF-8') : '' ?>
			</div>
		<?php else: ?>
			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0">
					<thead class="table-light">
						<tr class="small text-secondary">
							<th class="text-center" style="width:56px;">ที่</th>
							<th style="width:220px;">วันที่</th>
							<th>ชื่อวันหยุดราชการ</th>
							<th class="text-center" style="width:90px;">ปี พ.ศ.</th>
							<th class="text-center" style="width:90px;">จัดการ</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ($holidays as $idx => $h):
							$ts  = strtotime((string)$h['holiday_date']);
							$dow = $ts ? (int)date('N', $ts) : 0;
							$dow_txt = $thai_days[$dow] ?? '';
							$thai_dt = ($ts && function_exists('thai_date_fullmonth'))
								? thai_date_fullmonth($ts)
								: (string)$h['holiday_date'];
						?>
						<tr>
							<td class="text-center text-muted small"><?= $idx + 1 ?></td>
							<td>
								<div class="fw-semibold text-dark small"><?= htmlspecialchars($thai_dt, ENT_QUOTES, 'UTF-8') ?></div>
								<?php if ($dow_txt !== ''): ?>
								<div class="text-muted" style="font-size:.75rem;"><?= htmlspecialchars($dow_txt, ENT_QUOTES, 'UTF-8') ?></div>
								<?php endif; ?>
							</td>
							<td class="fw-medium text-dark"><?= htmlspecialchars((string)$h['title'], ENT_QUOTES, 'UTF-8') ?></td>
							<td class="text-center"><span class="badge bg-light text-dark border"><?= htmlspecialchars((string)$h['yearla'], ENT_QUOTES, 'UTF-8') ?></span></td>
							<td class="text-center">
								<form method="post" action="?name=tkk6&amp;file=holidays&amp;year=<?= urlencode($filter_year) ?>" class="d-inline" onsubmit="return confirm('ยืนยันลบวันหยุดราชการรายการนี้?');">
									<input type="hidden" name="mo_action" value="delete">
									<input type="hidden" name="id" value="<?= intval($h['id']) ?>">
									<button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2">🗑️ ลบ</button>
								</form>
							</td>
						</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</div>
</div>
<script>
(function() {
	var dateInput = document.getElementById('mo-hol-date');
	var yearInput = document.getElementById('mo-hol-year');
	if (dateInput && yearInput) {
		dateInput.addEventListener('change', function() {
			var v = (dateInput.value || '').trim();
			var m = v.match(/^(\d{4})-\d{2}-\d{2}$/);
			if (m) {
				yearInput.value = String(parseInt(m[1], 10) + 543);
			}
		});
	}
	var checkAll = document.getElementById('mo-gcal-check-all');
	if (checkAll) {
		var picks = document.querySelectorAll('.mo-gcal-pick');
		checkAll.addEventListener('change', function() {
			for (var i = 0; i < picks.length; i++) {
				picks[i].checked = checkAll.checked;
			}
		});
	}
})();
</script>
