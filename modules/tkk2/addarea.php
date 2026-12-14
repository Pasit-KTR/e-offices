<?php
mo_require_any_login();
require_once __DIR__ . '/_tkk2_helpers.php';

$__is_sch_acct = !empty($_SESSION['usersch_user']);
$__can_send_tkk2 = false;
$__cur_sch_row = false;
$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
if ($__is_sch_acct) {
	$__can_send_tkk2 = (bool)CheckLevelUsersch($_SESSION['usersch_user'], $_GET['op'] ?? '');
	$u_esc = mysql_real_escape_string((string)$_SESSION['usersch_user']);
	$__cur_sch_row = $db->fetch($db->select_query("SELECT * FROM " . TB_usersch . " WHERE username='{$u_esc}' LIMIT 1"));
} elseif (!empty($_SESSION['user_user'])) {
	$u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
	$__u_row = $db->fetch($db->select_query("SELECT id, status, sangkad FROM " . TB_user . " WHERE username='{$u_esc}' LIMIT 1"));
	if ($__u_row && intval($__u_row['status'] ?? 0) === 4 && intval($__u_row['sangkad'] ?? 0) > 0) {
		$__can_send_tkk2 = true;
		$__cur_sch_row = $db->fetch($db->select_query("SELECT * FROM " . TB_usersch . " WHERE id='" . intval($__u_row['sangkad']) . "' LIMIT 1"));
	}
}
$db->closedb();

if (($_GET['op'] ?? '') == "tkk2_add" && ($_GET['action'] ?? '') == "add") {
	$__is_ajax = !empty($GLOBALS['MO_TKK2_AJAX_MODE']);
	$fail = function ($msg, $code = 400) use ($__is_ajax) {
		if ($__is_ajax) {
			mo_tkk2_json_response(array('ok' => false, 'error' => $msg), $code);
		}
		$safe = str_replace(array('\\', "\r", "\n", "'"), '', (string)$msg);
		echo "<script language='javascript'>alert('{$safe}');history.back();</script>";
		exit();
	};

	if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && empty($_FILES) && intval($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
		$post_max_mb = round(mo_tkk2_ini_bytes(ini_get('post_max_size')) / 1048576, 1);
		$msg = 'ไม่สามารถส่งหนังสือได้ เนื่องจากขนาดไฟล์แนบรวมเกินกำหนดของเซิร์ฟเวอร์' . ($post_max_mb > 0 ? (' (รวมสูงสุด ' . $post_max_mb . ' MB)') : '');
		$fail($msg, 413);
	}
	if ($__can_send_tkk2 && $__cur_sch_row) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		mo_tkk2_ensure_schema();

		$arr['usersch'] = $__cur_sch_row;
		$sch_id   = intval($arr['usersch']['id'] ?? 0);
		$sch_name = trim((string)($arr['usersch']['name'] ?? ($_POST['SCHOOL'] ?? '')));

		$res['year'] = $db->select_query("SELECT * FROM " . TB_YEARS_CAT . " ORDER BY id DESC LIMIT 1");
		$arr['year'] = $db->fetch($res['year']);
		$year_name = (string)($_POST['YEAR'] ?? ($arr['year']['name'] ?? ''));

		$tabain_val = trim((string)($_POST['TABAIN'] ?? ''));
		if ($tabain_val !== '') {
			$tabain_val = str_replace(
				array('๐', '๑', '๒', '๓', '๔', '๕', '๖', '๗', '๘', '๙'),
				array('0', '1', '2', '3', '4', '5', '6', '7', '8', '9'),
				$tabain_val
			);
			$tabain_val = preg_replace('/[oO](?=\d)/', '0', $tabain_val);
			$tabain_val = preg_replace('/(?<=\d)[oO]/', '0', $tabain_val);
		}
		$topic_val  = trim((string)($_POST['TOPIC'] ?? ''));
		$date_val   = trim((string)($_POST['DATE'] ?? ''));
		$group_ska  = intval($_POST['GROUP_SKA'] ?? 0);
		$send_target = trim((string)($_POST['SEND_TARGET'] ?? 'saraban')); // 'saraban' or 'group'

		$__sch_book_prefix = trim((string)($arr['usersch']['book_prefix'] ?? ''));
		if ($tabain_val === '' || ($__sch_book_prefix !== '' && $tabain_val === $__sch_book_prefix) || $topic_val === '' || $date_val === '' || ($send_target === 'group' && $group_ska <= 0)) {
			$db->closedb();
			$err_msg = ($__sch_book_prefix !== '' && $tabain_val === $__sch_book_prefix)
				? 'กรุณากรอกเลขที่หนังสือต่อท้ายให้ครบถ้วน'
				: 'กรุณากรอกข้อมูลให้ครบถ้วน';
			$fail($err_msg, 400);
		}

		// ตรวจสอบเลขที่หนังสือซ้ำก่อนอัปโหลดไฟล์
		$res['dup'] = $db->select_query("SELECT id FROM " . TB_TKK2 . " WHERE tabain='" . mysql_real_escape_string($tabain_val) . "' AND year='" . mysql_real_escape_string($year_name) . "' LIMIT 1");
		if ($res['dup'] && $db->rows($res['dup'])) {
			$db->closedb();
			$safe_tab = str_replace(array('\\', "\r", "\n", "'"), '', htmlspecialchars($tabain_val, ENT_QUOTES, 'UTF-8'));
			$fail("เลขที่หนังสือ {$safe_tab} มีในระบบแล้ว คลิกตกลงลงทะเบียนใหม่", 409);
		}

		// อัปโหลดไฟล์แนบก่อนเข้า Lock เพื่อลดเวลาถือ Lock เหลือเพียงระดับมิลลิวินาที
		$GLOBALS['MO_TKK2_PENDING_UPLOADS'] = array();
		$new1_upload = mo_tkk2_upload_file('files1', 'tkk2', true);
		if ($new1_upload === '') {
			mo_tkk2_cleanup_uploaded_files($GLOBALS['MO_TKK2_PENDING_UPLOADS'], 'tkk2');
			$GLOBALS['MO_TKK2_PENDING_UPLOADS'] = array();
			$db->closedb();
			$fail('กรุณาแนบไฟล์หนังสือนำ (.pdf) ให้ถูกต้อง', 400);
		}
		$new2_upload = mo_tkk2_upload_file('files2', 'tkk2', false);
		$new3_upload = mo_tkk2_upload_file('files3', 'tkk2', false);
		$new4_upload = mo_tkk2_upload_file('files4', 'tkk2', false);

		// Req #8: ผ่านสารบรรณกลาง OR ส่งตรงถึงกลุ่มงานโดยตรง (ก่อน Lock)
		if ($send_target === 'group') {
			$wgInfo      = mo_tkk2_workgroup_category_value($group_ska);
			$target_cat  = $wgInfo['category'];
			$edit_val    = 'จัดเก็บ';
			$namecom_val = 'o';
			$to_label    = $wgInfo['wg_name'];
			$hist_rid    = 'G' . $group_ska;
			$note_txt    = "ส่งจากโรงเรียน {$sch_name} → {$wgInfo['wg_name']} (ส่งตรง)";
		} else {
			$group_ska   = 0;
			$target_cat  = 'B1';
			$edit_val    = 'นำส่งกลุ่ม';
			$namecom_val = 'o';
			$to_label    = 'สารบรรณกลาง';
			$hist_rid    = 'B1';
			$note_txt    = "ส่งจากโรงเรียน {$sch_name} → สารบรรณกลาง";
		}

		require_once(dirname(dirname(__DIR__)) . '/includes/time_config.in.php');
		require_once(__DIR__ . '/../tkk6/holiday_helper.php');
		$__now_pre = time();
		$__hmap = mo_tkk6_get_holidays_map($db, date('Y-m-d', $__now_pre), date('Y-m-d', strtotime('+60 days', $__now_pre)));

		$newid = 0;
		$reg_ts = $__now_pre;
		$__receive_ts = $__now_pre;
		$inserted_id = 0;
		$dup_err = '';
		$ins_ok = false;
		$tkk2_row = array();

		$num_lock = mo_tkk2_acquire_num_lock($db, $year_name, TB_TKK2);
		if (empty($num_lock['acquired'])) {
			mo_tkk2_cleanup_uploaded_files($GLOBALS['MO_TKK2_PENDING_UPLOADS'], 'tkk2');
			$GLOBALS['MO_TKK2_PENDING_UPLOADS'] = array();
			$db->closedb();
			$fail('ขณะนี้มีผู้ส่งหนังสือพร้อมกันจำนวนมาก กรุณากดยืนยันการส่งอีกครั้ง', 503);
		}
		try {
			$res['dup'] = $db->select_query("SELECT id FROM " . TB_TKK2 . " WHERE tabain='" . mysql_real_escape_string($tabain_val) . "' AND year='" . mysql_real_escape_string($year_name) . "' LIMIT 1");
			if ($res['dup'] && $db->rows($res['dup'])) {
				$safe_tab = str_replace(array('\\', "\r", "\n", "'"), '', htmlspecialchars($tabain_val, ENT_QUOTES, 'UTF-8'));
				$dup_err = "เลขที่หนังสือ {$safe_tab} มีในระบบแล้ว คลิกตกลงลงทะเบียนใหม่";
			}
			if ($dup_err === '') {
				$newid = mo_tkk2_next_idtabain($db, $year_name, TB_TKK2);
				$reg_ts = time();
				$__receive_ts = mo_time_effective_receive_timestamp($reg_ts, $__hmap);
				$tkk2_row = array(
					"idtabain"       => (string)$newid,
					"year"           => $year_name,
					"category"       => $target_cat,
					"cateschool"     => (string)$sch_id,
					"praphet"        => (string)($_POST['PRAPHET'] ?? '1'),
					"tabain"         => mb_substr($tabain_val, 0, 20, 'UTF-8'),
					"date"           => $date_val,
					"group_ska"      => (string)$group_ska,
					"school"         => mb_substr($sch_name, 0, 100, 'UTF-8'),
					"topic"          => mb_substr($topic_val, 0, 255, 'UTF-8'),
					"post_date"      => (string)$reg_ts,
					"update_date"    => (string)$reg_ts,
					"last_date"      => (string)$__receive_ts,
					"enable_comment" => "1",
					"namecom"        => $namecom_val,
					"cat"            => (string)($_POST['CAT'] ?? ''),
					"edit"           => $edit_val,
					"sentback"       => "ส่งคืน",
					"posted"         => (string)$sch_id,
					"status"         => "2",
					"laysen"         => (string)($_POST['LAYSEN'] ?? ''),
					"full_text"      => $new1_upload,
					"full_texts"     => $new2_upload,
					"full_textu"     => $new3_upload,
					"full_texto"     => $new4_upload,
				);
				$GLOBALS['MO_SKIP_TELEGRAM_DISPATCH'] = true;
				$ins_ok = $db->add_db(TB_TKK2, $tkk2_row);
				if ($ins_ok) {
					$inserted_id = intval($db->last_insert_id);
					if ($inserted_id <= 0) {
						$ri = $db->select_query("SELECT id FROM " . TB_TKK2 . " WHERE idtabain='" . intval($newid) . "' AND year='" . mysql_real_escape_string($year_name) . "' ORDER BY id DESC LIMIT 1");
						$ir = $ri ? $db->fetch($ri) : false;
						$inserted_id = intval($ir['id'] ?? 0);
					}
				}
			}
		} finally {
			unset($GLOBALS['MO_SKIP_TELEGRAM_DISPATCH']);
			mo_tkk2_release_num_lock($num_lock);
		}

		if ($dup_err !== '') {
			mo_tkk2_cleanup_uploaded_files($GLOBALS['MO_TKK2_PENDING_UPLOADS'], 'tkk2');
			$GLOBALS['MO_TKK2_PENDING_UPLOADS'] = array();
			$db->closedb();
			$fail($dup_err, 409);
		}
		if (!$ins_ok || $inserted_id <= 0) {
			mo_tkk2_cleanup_uploaded_files($GLOBALS['MO_TKK2_PENDING_UPLOADS'], 'tkk2');
			$GLOBALS['MO_TKK2_PENDING_UPLOADS'] = array();
			$db->closedb();
			$fail('ไม่สามารถบันทึกข้อมูลลงฐานข้อมูลได้ กรุณาลองใหม่อีกครั้ง', 500);
		}
		$GLOBALS['MO_TKK2_PENDING_UPLOADS'] = array();

		if (function_exists('mo_telegram_dispatch_db_event')) {
			mo_telegram_dispatch_db_event('insert', TB_TKK2, $tkk2_row, $inserted_id, '');
		}

		$from_sch_lbl = (mb_strpos($sch_name, 'โรงเรียน', 0, 'UTF-8') === 0) ? $sch_name : ('โรงเรียน' . $sch_name);
		mo_tkk2_log_history($inserted_id, 'school_send', $sch_id, $sch_name, $from_sch_lbl, $to_label, $note_txt, 'SCH:' . $sch_id, $hist_rid);

		$redirect_url = $__is_sch_acct
			? ('?name=tkk2&file=index2&category=' . $sch_id)
			: ('?name=tkk2&file=tabainsongschool&category=' . $sch_id);

		if ($__is_ajax) {
			$dt = mo_tkk2_format_thai_stamp_dt($__receive_ts);
			$needs_stamp = ($new1_upload !== '' && strtolower(pathinfo($new1_upload, PATHINFO_EXTENSION)) === 'pdf');
			$stamp_token = $needs_stamp ? mo_tkk2_issue_stamp_token($inserted_id, $new1_upload, $newid, $year_name) : '';
			$is_after = ($__receive_ts > $reg_ts);
			$after_txt = $is_after ? ThaiTimeConvert($__receive_ts, '', '2') : '';
			$db->closedb();
			mo_tkk2_json_response(array(
				'ok'               => true,
				'doc_id'           => $inserted_id,
				'idtabain'         => $newid,
				'year'             => $year_name,
				'date_th'          => $dt['date_th'],
				'time_th'          => $dt['time_th'],
				'needs_stamp'      => $needs_stamp,
				'stamp_token'      => $stamp_token,
				'csrf_token'       => function_exists('mo_csrf_token') ? mo_csrf_token() : '',
				'redirect_url'     => $redirect_url,
				'to_label'         => $to_label,
				'is_after_hours'   => $is_after,
				'after_hours_text' => $after_txt,
			), 200);
		}

		$db->closedb();
		?>
		<div class="container py-5" style="max-width:520px;">
			<div class="card border-0 shadow-sm text-center p-4">
				<div class="mb-2" style="font-size:2.4rem;">✅</div>
				<h5 class="fw-bold text-success mb-2">ส่งหนังสือถึงสำนักงานเรียบร้อยแล้ว</h5>
				<div class="text-muted small mb-1">เลขทะเบียนรับที่ <strong><?= $newid ?></strong> · ปลายทาง: <strong><?= htmlspecialchars($to_label, ENT_QUOTES, 'UTF-8') ?></strong></div>
				<?php if ($__receive_ts > $reg_ts): ?>
					<div class="alert alert-info py-2 px-3 small mt-2 mb-1">
						🕒 ส่งนอกวัน/เวลาทำการ — ระบบลงวันและเวลาลงรับเป็น <strong><?= ThaiTimeConvert($__receive_ts, '', '2'); ?></strong>
					</div>
				<?php endif; ?>
				<div class="text-muted small">กำลังนำทาง...</div>
			</div>
		</div>
		<meta http-equiv="refresh" content="1;url=<?= htmlspecialchars($redirect_url, ENT_QUOTES, 'UTF-8') ?>">
		<?php
	} else {
		if ($__is_ajax) {
			mo_tkk2_json_response(array('ok' => false, 'error' => 'คุณไม่มีสิทธิ์ใช้งานส่วนนี้'), 403);
		}
		echo $PermissionFalse;
	}
} elseif (($_GET['op'] ?? '') == "tkk2_add") {
	if ($__can_send_tkk2 && $__cur_sch_row) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$arr['usersch'] = $__cur_sch_row;

		$res['year'] = $db->select_query("SELECT * FROM " . TB_YEARS_CAT . " ORDER BY id DESC LIMIT 1");
		$arr['year'] = $db->fetch($res['year']);

		$__workings = mo_tkk2_get_workgroups();

		$__yr_name = (string)($arr['year']['name'] ?? '');
		$__initial_next_id = mo_tkk2_next_idtabain($db, $__yr_name, TB_TKK2);

		require_once(dirname(dirname(__DIR__)) . '/includes/time_config.in.php');
		require_once(__DIR__ . '/../tkk6/holiday_helper.php');
		$__tcfg_now = mo_time_load_config();
		$__now_ts = time();
		$__hmap_now = mo_tkk6_get_holidays_map($db, date('Y-m-d', $__now_ts), date('Y-m-d', strtotime('+60 days', $__now_ts)));
		$__eff_receive_now = mo_time_effective_receive_timestamp($__now_ts, $__hmap_now);
		$__is_after_hours = ($__eff_receive_now > $__now_ts);

		$__dt_now = mo_tkk2_format_thai_stamp_dt($__eff_receive_now);
		$__stamp_date_th = $__dt_now['date_th'];
		$__stamp_time_th = $__dt_now['time_th'];

		$db->closedb();

		$__default_date = !empty($_GET['dates']) ? trim((string)$_GET['dates']) : date('Y-m-d');
		$__book_prefix  = trim((string)($arr['usersch']['book_prefix'] ?? ''));
		$__ini_up_bytes = mo_tkk2_ini_bytes(ini_get('upload_max_filesize'));
		$__ini_post_bytes = mo_tkk2_ini_bytes(ini_get('post_max_size'));
		$__max_file_bytes = ($__ini_up_bytes > 0) ? $__ini_up_bytes : (20 * 1048576);
		$__max_total_bytes = ($__ini_post_bytes > 0) ? $__ini_post_bytes : ($__max_file_bytes * 2);
		$__max_file_mb = round($__max_file_bytes / 1048576, 1);
		$__max_total_mb = round($__max_total_bytes / 1048576, 1);
		?>
<style>
.mo-tkk2-pill { display:flex; align-items:center; gap:8px; padding:10px 12px; border:1.5px solid #e2e8f0; border-radius:10px; background:#fff; cursor:pointer; transition:all .15s ease; font-weight:600; font-size:0.92rem; user-select:none; margin:0; min-height:44px; }
.mo-tkk2-pill:hover { border-color:#93c5fd; background:#f8fafc; }
.mo-tkk2-pill.is-active { border-color:var(--mo-primary,#0b5cad); background:var(--mo-primary-soft,#eff6ff); color:var(--mo-primary-dark,#073f78); box-shadow:0 0 0 2px rgba(11,92,173,0.14); }
</style>
<div class="container-md py-3 px-2 px-md-3" style="max-width:860px;">
	<form name="myform" method="post" action="?name=tkk2&file=addarea&op=tkk2_add&action=add" enctype="multipart/form-data" id="myform">
		<input type="hidden" name="YEAR" value="<?= htmlspecialchars((string)($arr['year']['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
		<input type="hidden" name="POSTED" value="<?= htmlspecialchars((string)($arr['usersch']['id'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
		<input type="hidden" name="SCHOOL" value="<?= htmlspecialchars((string)($arr['usersch']['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">

		<div class="card border-0 shadow-sm" style="border-radius:14px;overflow:hidden;">
			<div class="card-header bg-light border-bottom py-3 px-3 px-md-4">
				<h5 class="mb-0 fw-bold text-dark">📤 ส่งหนังสือถึงสำนักงาน</h5>
				<div class="text-muted small">ปี พ.ศ. <?= htmlspecialchars((string)($arr['year']['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?> — ผู้ส่ง: <?= htmlspecialchars((string)($arr['usersch']['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
			</div>
			<div class="card-body p-3 p-md-4">
				<div class="mb-3">
					<label class="form-label fw-semibold small text-secondary mb-2">⚡ ประเภท / ชั้นความเร็ว</label>
					<div class="row g-2">
						<?php
						$__priorities = array('1' => 'ปกติ', '2' => 'ด่วน', '3' => 'ด่วนมาก', '4' => 'ด่วนที่สุด');
						foreach ($__priorities as $__pv => $__plbl):
							$__is_pr_def = ((string)$__pv === '1');
						?>
							<div class="col-6 col-sm-3">
								<label class="mo-tkk2-pill <?= $__is_pr_def ? 'is-active' : ''; ?>" for="pr_<?= $__pv; ?>">
									<input type="radio" class="form-check-input m-0 mo-pr-radio" name="PRAPHET" id="pr_<?= $__pv; ?>" value="<?= $__pv; ?>" <?= $__is_pr_def ? 'checked' : ''; ?> onchange="moTkk2PrHighlight(this)">
									<img src="myoffice/<?= $__pv; ?>.png" width="18" height="18" alt="">
									<span><?= $__plbl; ?></span>
								</label>
							</div>
						<?php endforeach; ?>
					</div>
				</div>

				<div class="mb-3">
					<label for="inp_topic" class="form-label fw-semibold small text-secondary">เรื่อง <span class="text-danger">*</span></label>
					<input type="text" name="TOPIC" id="inp_topic" class="form-control" placeholder="ระบุชื่อเรื่องของหนังสือ" required>
				</div>

				<div class="row g-3 mb-3">
					<div class="col-12 col-md-6">
						<label for="inp_tabain" class="form-label fw-semibold small text-secondary">เลขที่หนังสือ <span class="text-danger">*</span></label>
						<input type="text" name="TABAIN" id="inp_tabain" class="form-control" value="<?= htmlspecialchars($__book_prefix, ENT_QUOTES, 'UTF-8'); ?>" data-prefix="<?= htmlspecialchars($__book_prefix, ENT_QUOTES, 'UTF-8'); ?>" placeholder="<?= $__book_prefix !== '' ? htmlspecialchars($__book_prefix . '...', ENT_QUOTES, 'UTF-8') : 'เช่น ศธ 04292.01/...'; ?>" oninput="moTkk2SanitizeTabain(this)" required>
						<div id="mo-tabain-thai-note" class="form-text text-primary small" style="display:none;">🔄 แปลงเลขไทยเป็นเลขอารบิกอัตโนมัติแล้ว</div>
					</div>
					<div class="col-12 col-md-6">
						<label for="inp_date" class="form-label fw-semibold small text-secondary">ลงวันที่ <span class="text-danger">*</span></label>
						<input type="date" name="DATE" id="inp_date" class="form-control" value="<?= htmlspecialchars($__default_date, ENT_QUOTES, 'UTF-8'); ?>" required>
					</div>
				</div>

				<!-- Req #8: ช่องทางการส่ง (ผ่านสารบรรณกลาง หรือ ส่งตรงถึงกลุ่มงานโดยตรง) -->
				<div class="mb-3 pt-2 border-top">
					<label class="form-label fw-semibold small text-secondary mb-2">🚀 ช่องทางการนำส่ง <span class="text-danger">*</span></label>
					<div class="row g-2">
						<div class="col-12 col-md-6">
							<label class="mo-tkk2-pill is-active" for="tgt_saraban">
								<input type="radio" class="form-check-input m-0 mo-tgt-radio" name="SEND_TARGET" id="tgt_saraban" value="saraban" checked onchange="moTkk2TgtHighlight(this)">
								<span>📬 ส่งผ่านสารบรรณกลาง</span>
							</label>
						</div>
						<div class="col-12 col-md-6">
							<label class="mo-tkk2-pill" for="tgt_group">
								<input type="radio" class="form-check-input m-0 mo-tgt-radio" name="SEND_TARGET" id="tgt_group" value="group" onchange="moTkk2TgtHighlight(this)">
								<span>🏢 ส่งตรงถึงกลุ่มงานโดยตรง</span>
							</label>
						</div>
					</div>
					<div id="mo-tgt-hint" class="form-text mt-1">ส่งเข้าสารบรรณกลางเพื่อตรวจสอบและกระจายต่อให้กลุ่มงาน</div>
				</div>

				<div class="row g-3 mb-3">
					<div class="col-12 col-md-6">
						<label class="form-label fw-semibold small text-secondary">ผู้ส่ง</label>
						<input type="text" class="form-control bg-light" value="<?= htmlspecialchars((string)($arr['usersch']['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" readonly>
					</div>
					<div class="col-12 col-md-6">
						<label for="inp_group_ska" class="form-label fw-semibold small text-secondary">ถึงกลุ่มงาน <span id="mo-grp-req" class="text-danger d-none">*</span></label>
						<select name="GROUP_SKA" id="inp_group_ska" class="form-select bg-light text-muted" disabled>
							<option value="">-- เลือกกลุ่มงาน --</option>
							<?php foreach ($__workings as $__w): ?>
								<option value="<?= intval($__w['id']); ?>" <?= (($_GET['working'] ?? '') == $__w['id'] ? 'selected' : ''); ?>>
									<?= htmlspecialchars((string)$__w['category_name'], ENT_QUOTES, 'UTF-8'); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>
				</div>

				<div class="mb-3 pt-2 border-top">
					<div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-2">
						<label class="form-label fw-semibold small text-secondary mb-0">📎 แนบไฟล์เอกสาร (หนังสือนำต้องเป็น .pdf)</label>
						<span class="text-muted" style="font-size:0.78rem;">ขนาดสูงสุด <?= $__max_file_mb; ?> MB/ไฟล์ · รวมไม่เกิน <?= $__max_total_mb; ?> MB</span>
					</div>
					<div id="mo-file-error-box" class="alert alert-danger py-2 px-3 small mb-2 d-none" role="alert"></div>
					<div class="row g-2">
						<div class="col-12 col-md-6">
							<label class="form-label small text-muted mb-1">หนังสือนำ (.pdf) <span class="text-danger">*</span></label>
							<input type="file" name="files1" id="inp_files1" class="form-control form-control-sm" accept=".pdf,application/pdf" onchange="moTkk2ValidateFileInput(this, true)" required>
							<div id="mo-file-msg-files1" class="form-text small"></div>
						</div>
						<div class="col-12 col-md-6">
							<label class="form-label small text-muted mb-1">สิ่งที่ส่งมาด้วย 1</label>
							<input type="file" name="files2" id="inp_files2" class="form-control form-control-sm" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.rar,.jpg,.jpeg,.png,.gif" onchange="moTkk2ValidateFileInput(this, false)">
							<div id="mo-file-msg-files2" class="form-text small"></div>
						</div>
						<div class="col-12 col-md-6">
							<label class="form-label small text-muted mb-1">สิ่งที่ส่งมาด้วย 2</label>
							<input type="file" name="files3" id="inp_files3" class="form-control form-control-sm" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.rar,.jpg,.jpeg,.png,.gif" onchange="moTkk2ValidateFileInput(this, false)">
							<div id="mo-file-msg-files3" class="form-text small"></div>
						</div>
						<div class="col-12 col-md-6">
							<label class="form-label small text-muted mb-1">สิ่งที่ส่งมาด้วย 3</label>
							<input type="file" name="files4" id="inp_files4" class="form-control form-control-sm" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.rar,.jpg,.jpeg,.png,.gif" onchange="moTkk2ValidateFileInput(this, false)">
							<div id="mo-file-msg-files4" class="form-text small"></div>
						</div>
					</div>
					<div class="form-text mt-1" style="font-size:0.78rem;">
						ไฟล์สิ่งที่ส่งมาด้วยรองรับ: .pdf, .doc, .docx, .xls, .xlsx, .ppt, .pptx, .zip, .rar, .jpg, .png, .gif
					</div>
				</div>

				<div id="mo-area-inline-recovery" class="alert alert-warning d-none mt-3 mb-0"></div>

				<div class="row g-2 mt-4 pt-3 border-top">
					<?php if ($__is_after_hours): ?>
						<div class="col-12 mb-2">
							<div class="alert alert-info py-2 px-3 small mb-0">
								🕒 <strong>ขณะนี้นอกวัน/เวลาทำการ</strong> (เวลาทำการ <?= htmlspecialchars($__tcfg_now['work_start'], ENT_QUOTES, 'UTF-8'); ?>–<?= htmlspecialchars($__tcfg_now['work_end'], ENT_QUOTES, 'UTF-8'); ?> น.) — ระบบจะบันทึกเวลาส่งตามจริง และลงตรารับเป็นวันและเวลาทำการถัดไป (<strong><?= ThaiTimeConvert($__eff_receive_now, '', '2'); ?></strong>)
							</div>
						</div>
					<?php endif; ?>
					<div class="col-6 col-md-auto ms-md-auto">
						<button type="button" class="btn btn-outline-secondary w-100 px-4 py-2 fw-semibold" style="min-height:44px;" onclick="history.back();">
							&larr; ย้อนกลับ
						</button>
					</div>
					<div class="col-6 col-md-auto">
						<button type="submit" name="submit" id="btn_submit_tkk2_area" class="btn btn-primary w-100 px-5 py-2 fw-semibold" style="min-height:44px;">
							📤 บันทึกส่งเอกสาร
						</button>
					</div>
				</div>
			</div>
		</div>
	</form>
</div>

<!-- Modal ตรวจสอบหนังสือที่จะส่งถึงสำนักงานเขตฯ -->
<div class="modal fade" id="moTkk2ConfirmModal" tabindex="-1" aria-labelledby="moTkk2ConfirmModalLabel" aria-hidden="true" data-bs-backdrop="static">
	<div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
		<div class="modal-content border-0 shadow-lg" style="border-radius:14px;overflow:hidden;">
			<div class="modal-header bg-primary text-white py-3">
				<h5 class="modal-title fw-bold mb-0" id="moTkk2ConfirmModalLabel">📋 ตรวจสอบหนังสือที่จะส่งถึงสำนักงานเขตฯ</h5>
				<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="ปิด" id="mo-btn-close-confirm-x"></button>
			</div>
			<div class="modal-body p-3 p-md-4">
				<div class="alert alert-warning py-2 px-3 small mb-3">
					⚠️ กรุณาตรวจสอบรายละเอียดหนังสือและไฟล์แนบให้ถูกต้องก่อนกด <strong>ยืนยันการส่งหนังสือ</strong>
				</div>

				<div class="table-responsive mb-3">
					<table class="table table-sm table-bordered align-middle mb-0 small">
						<tbody>
							<tr>
								<th class="bg-light text-secondary" style="width:165px;">ชั้นความเร็ว</th>
								<td id="mo-cf-priority"></td>
							</tr>
							<tr>
								<th class="bg-light text-secondary">เลขที่หนังสือ</th>
								<td class="fw-bold text-primary" id="mo-cf-tabain"></td>
							</tr>
							<tr>
								<th class="bg-light text-secondary">ลงวันที่</th>
								<td id="mo-cf-date"></td>
							</tr>
							<tr>
								<th class="bg-light text-secondary">เรื่อง</th>
								<td class="fw-semibold text-dark" id="mo-cf-topic" style="word-break:break-word;"></td>
							</tr>
							<tr>
								<th class="bg-light text-secondary">ผู้ส่ง</th>
								<td id="mo-cf-school"></td>
							</tr>
							<tr>
								<th class="bg-light text-secondary">ช่องทางการนำส่ง</th>
								<td id="mo-cf-target"></td>
							</tr>
						</tbody>
					</table>
				</div>

				<div class="mb-2">
					<div class="fw-semibold small text-secondary mb-2">📎 ไฟล์เอกสารที่จะส่งออก</div>
					<div id="mo-cf-files-list" class="list-group list-group-flush border rounded"></div>
				</div>

				<div id="mo-cf-preview-wrap" class="mt-3 d-none">
					<div class="d-flex align-items-center justify-content-between bg-light border border-bottom-0 rounded-top px-3 py-2">
						<span class="small fw-semibold text-dark" id="mo-cf-preview-title">ตัวอย่างเอกสาร</span>
						<div class="d-flex align-items-center gap-2">
							<a href="#" target="_blank" rel="noopener" id="mo-cf-preview-newtab" class="btn btn-outline-primary btn-sm py-0 px-2">เปิดเต็มจอ</a>
							<button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" onclick="moTkk2CloseInlinePreview()">ซ่อนตัวอย่าง</button>
						</div>
					</div>
					<div class="border rounded-bottom bg-dark-subtle" style="height:420px;">
						<iframe id="mo-cf-preview-iframe" src="about:blank" style="width:100%;height:100%;border:0;" title="ตัวอย่างเอกสาร"></iframe>
					</div>
				</div>

				<div id="mo-area-stamp-recovery" class="alert alert-warning d-none mt-3 mb-0"></div>
			</div>
			<div class="modal-footer bg-light d-flex flex-wrap justify-content-between gap-2 py-3">
				<button type="button" class="btn btn-outline-danger px-4 fw-semibold" data-bs-dismiss="modal" id="mo-btn-cancel-send">
					✖ ยกเลิกการส่ง
				</button>
				<button type="button" class="btn btn-success px-4 fw-semibold" id="mo-btn-confirm-send">
					✅ ยืนยันการส่งหนังสือ
				</button>
			</div>
		</div>
	</div>
</div>
<script type="text/javascript">
function moTkk2PrHighlight(el) {
	var all = document.querySelectorAll('.mo-pr-radio');
	for (var i = 0; i < all.length; i++) {
		var p = all[i].closest('.mo-tkk2-pill');
		if (p) p.classList.toggle('is-active', all[i].checked);
	}
}
function moTkk2TgtHighlight(el) {
	var all = document.querySelectorAll('.mo-tgt-radio');
	for (var i = 0; i < all.length; i++) {
		var p = all[i].closest('.mo-tkk2-pill');
		if (p) p.classList.toggle('is-active', all[i].checked);
	}
	var isGroup = el && el.value === 'group';
	var hint = document.getElementById('mo-tgt-hint');
	if (hint) {
		hint.textContent = isGroup
			? 'ส่งตรงถึงบุคลากรในกลุ่มงานที่เลือกทันที โดยไม่ต้องรอผ่านสารบรรณกลาง'
			: 'ส่งเข้าสารบรรณกลางเพื่อตรวจสอบและกระจายต่อให้กลุ่มงาน';
	}
	var sel = document.getElementById('inp_group_ska');
	var reqStar = document.getElementById('mo-grp-req');
	if (sel) {
		sel.disabled = !isGroup;
		sel.required = isGroup;
		sel.classList.toggle('bg-light', !isGroup);
		sel.classList.toggle('text-muted', !isGroup);
		if (!isGroup) sel.value = '';
	}
	if (reqStar) {
		reqStar.classList.toggle('d-none', !isGroup);
	}
}
function moTkk2ThaiToArabicDigits(str) {
	var s = String(str || '').replace(/[๐-๙]/g, function(ch) {
		return String(ch.charCodeAt(0) - 0x0E50);
	});
	return s.replace(/[oO](?=\d)/g, '0').replace(/(\d)[oO]/g, '$10');
}
function moTkk2SanitizeTabain(inp) {
	if (!inp || inp.readOnly) return;
	var orig = inp.value;
	var conv = moTkk2ThaiToArabicDigits(orig);
	if (conv !== orig) {
		var start = inp.selectionStart;
		var end = inp.selectionEnd;
		inp.value = conv;
		if (typeof start === 'number' && typeof end === 'number') {
			try { inp.setSelectionRange(start, end); } catch (e) {}
		}
		var note = document.getElementById('mo-tabain-thai-note');
		if (note) {
			note.style.display = '';
			clearTimeout(inp._thaiNoteTimer);
			inp._thaiNoteTimer = setTimeout(function() {
				note.style.display = 'none';
			}, 3000);
		}
	}
}
function checkregis() {
	if (document.myform.TABAIN && !document.myform.TABAIN.readOnly) {
		document.myform.TABAIN.value = moTkk2ThaiToArabicDigits(document.myform.TABAIN.value);
	}
	if (!document.myform.TOPIC.value.trim()) { alert("กรุณาใส่ชื่อเรื่อง"); document.myform.TOPIC.focus(); return false; }
	var tabVal = document.myform.TABAIN.value.trim();
	var tabPrefix = (document.myform.TABAIN.getAttribute('data-prefix') || '').trim();
	if (!tabVal) { alert("กรุณาใส่เลขที่หนังสือ"); document.myform.TABAIN.focus(); return false; }
	if (tabPrefix !== '' && tabVal === tabPrefix) {
		alert("กรุณากรอกเลขที่หนังสือต่อท้าย");
		document.myform.TABAIN.focus();
		try { var len = document.myform.TABAIN.value.length; document.myform.TABAIN.setSelectionRange(len, len); } catch (e) {}
		return false;
	}
	if (!document.myform.DATE.value.trim()) { alert("กรุณาใส่วันเดือนปี"); document.myform.DATE.focus(); return false; }
	var tgtGroup = document.getElementById('tgt_group');
	if (tgtGroup && tgtGroup.checked && !document.myform.GROUP_SKA.value) {
		alert("กรุณาเลือกกลุ่มงาน");
		document.myform.GROUP_SKA.focus();
		return false;
	}
	if (!document.myform.files1.value) { alert("กรุณาแนบไฟล์หนังสือนำ (.pdf)"); document.myform.files1.focus(); return false; }
	if (!moTkk2ValidateAllFiles()) { return false; }
	return true;
}

var MO_TKK2_MAX_FILE_BYTES = <?= intval($__max_file_bytes); ?>;
var MO_TKK2_MAX_TOTAL_BYTES = <?= intval($__max_total_bytes); ?>;
var MO_TKK2_ALLOWED_PDF = ['pdf'];
var MO_TKK2_ALLOWED_ATTACH = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'zip', 'rar', 'jpg', 'jpeg', 'png', 'gif'];
var MO_TKK2_PREVIEW_URLS = [];

function moTkk2FormatBytes(bytes) {
	if (!bytes || bytes <= 0) return '0 B';
	if (bytes < 1024) return bytes + ' B';
	if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
	return (bytes / 1048576).toFixed(2) + ' MB';
}

function moTkk2ShowFileErrorBox(msg) {
	var box = document.getElementById('mo-file-error-box');
	if (!box) return;
	if (!msg) {
		box.textContent = '';
		box.classList.add('d-none');
	} else {
		box.textContent = '⚠️ ' + msg;
		box.classList.remove('d-none');
	}
}

function moTkk2ValidateFileInput(inp, pdfOnly, silent) {
	if (!inp) return true;
	var msgEl = document.getElementById('mo-file-msg-' + inp.name);
	var f = (inp.files && inp.files[0]) ? inp.files[0] : null;
	if (!f) {
		if (msgEl) { msgEl.textContent = ''; msgEl.className = 'form-text small'; }
		return true;
	}
	var name = String(f.name || '');
	var dot = name.lastIndexOf('.');
	var ext = (dot >= 0) ? name.slice(dot + 1).toLowerCase() : '';
	var allowed = pdfOnly ? MO_TKK2_ALLOWED_PDF : MO_TKK2_ALLOWED_ATTACH;
	var errMsg = '';

	if (!ext || allowed.indexOf(ext) === -1) {
		errMsg = pdfOnly
			? ('ไฟล์ "' + name + '" ไม่ได้รับอนุญาต: หนังสือนำรองรับเฉพาะไฟล์ .pdf เท่านั้น')
			: ('ไฟล์ "' + name + '" นามสกุล .' + (ext || '?') + ' ไม่ได้รับอนุญาต (รองรับเฉพาะ .pdf .doc .docx .xls .xlsx .ppt .pptx .zip .rar .jpg .png .gif)');
	} else if (f.size <= 0) {
		errMsg = 'ไฟล์ "' + name + '" มีขนาด 0 ไบต์ (ไฟล์ว่างหรือเสียหาย) ไม่สามารถแนบได้';
	} else if (MO_TKK2_MAX_FILE_BYTES > 0 && f.size > MO_TKK2_MAX_FILE_BYTES) {
		errMsg = 'ไฟล์ "' + name + '" มีขนาด ' + moTkk2FormatBytes(f.size) + ' เกินขนาดสูงสุดที่อนุญาต (' + moTkk2FormatBytes(MO_TKK2_MAX_FILE_BYTES) + ')';
	}

	if (!errMsg && MO_TKK2_MAX_TOTAL_BYTES > 0) {
		var total = 0;
		['files1', 'files2', 'files3', 'files4'].forEach(function (fn) {
			var el = document.getElementById('inp_' + fn);
			if (el && el.files && el.files[0]) total += el.files[0].size;
		});
		if (total > MO_TKK2_MAX_TOTAL_BYTES) {
			errMsg = 'ขนาดไฟล์แนบรวมทั้งหมด (' + moTkk2FormatBytes(total) + ') เกินกำหนดสูงสุด (' + moTkk2FormatBytes(MO_TKK2_MAX_TOTAL_BYTES) + ') กรุณาลดขนาดไฟล์';
		}
	}

	if (errMsg) {
		inp.value = '';
		if (msgEl) {
			msgEl.textContent = '❌ ' + errMsg;
			msgEl.className = 'form-text small text-danger fw-semibold';
		}
		moTkk2ShowFileErrorBox(errMsg);
		if (!silent) alert(errMsg);
		return false;
	}

	moTkk2ShowFileErrorBox('');
	if (msgEl) {
		msgEl.textContent = '✅ ' + name + ' (' + moTkk2FormatBytes(f.size) + ')';
		msgEl.className = 'form-text small text-success';
	}
	return true;
}

function moTkk2ValidateAllFiles() {
	var fields = [
		{ id: 'inp_files1', pdfOnly: true },
		{ id: 'inp_files2', pdfOnly: false },
		{ id: 'inp_files3', pdfOnly: false },
		{ id: 'inp_files4', pdfOnly: false }
	];
	for (var i = 0; i < fields.length; i++) {
		var el = document.getElementById(fields[i].id);
		if (el && !moTkk2ValidateFileInput(el, fields[i].pdfOnly, false)) {
			el.focus();
			return false;
		}
	}
	return true;
}

function moTkk2RevokePreviewUrls() {
	while (MO_TKK2_PREVIEW_URLS.length) {
		try { URL.revokeObjectURL(MO_TKK2_PREVIEW_URLS.pop()); } catch (e) {}
	}
	moTkk2CloseInlinePreview();
}

function moTkk2CloseInlinePreview() {
	var wrap = document.getElementById('mo-cf-preview-wrap');
	var ifr = document.getElementById('mo-cf-preview-iframe');
	if (wrap) wrap.classList.add('d-none');
	if (ifr) ifr.src = 'about:blank';
}

function moTkk2OpenInlinePreview(url, title) {
	var wrap = document.getElementById('mo-cf-preview-wrap');
	var ifr = document.getElementById('mo-cf-preview-iframe');
	var ttl = document.getElementById('mo-cf-preview-title');
	var nt = document.getElementById('mo-cf-preview-newtab');
	if (!wrap || !ifr) {
		window.open(url, '_blank');
		return;
	}
	if (ttl) ttl.textContent = '📄 ตัวอย่าง: ' + title;
	if (nt) nt.href = url;
	ifr.src = url;
	wrap.classList.remove('d-none');
	try { wrap.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); } catch (e) {}
}

function moTkk2FormatThaiDate(ymd) {
	if (!ymd || !/^\d{4}-\d{2}-\d{2}$/.test(ymd)) return ymd || '-';
	var p = ymd.split('-');
	var months = ['', 'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
	return parseInt(p[2], 10) + ' ' + (months[parseInt(p[1], 10)] || p[1]) + ' ' + (parseInt(p[0], 10) + 543);
}

(function () {
	var form = document.getElementById('myform');
	if (!form) return;
	var isSubmitting = false;
	var modalEl = document.getElementById('moTkk2ConfirmModal');
	var confirmBtn = document.getElementById('mo-btn-confirm-send');
	var cancelBtn = document.getElementById('mo-btn-cancel-send');
	var closeXBtn = document.getElementById('mo-btn-close-confirm-x');
	var bsModal = null;

	function showConfirmModal() {
		moTkk2RevokePreviewUrls();

		var prMap = {
			'1': { label: 'ปกติ', cls: 'text-bg-secondary' },
			'2': { label: 'ด่วน', cls: 'text-bg-warning text-dark' },
			'3': { label: 'ด่วนมาก', cls: 'text-bg-danger' },
			'4': { label: 'ด่วนที่สุด', cls: 'text-bg-danger' }
		};
		var prChecked = form.querySelector('input[name="PRAPHET"]:checked');
		var prVal = prChecked ? prChecked.value : '1';
		var prInfo = prMap[prVal] || prMap['1'];
		var cfPr = document.getElementById('mo-cf-priority');
		if (cfPr) {
			cfPr.innerHTML = '';
			var sp = document.createElement('span');
			sp.className = 'badge rounded-pill ' + prInfo.cls;
			sp.textContent = prInfo.label;
			cfPr.appendChild(sp);
		}

		var cfTab = document.getElementById('mo-cf-tabain');
		if (cfTab) cfTab.textContent = (form.TABAIN ? form.TABAIN.value.trim() : '-');

		var cfDate = document.getElementById('mo-cf-date');
		if (cfDate) cfDate.textContent = moTkk2FormatThaiDate(form.DATE ? form.DATE.value.trim() : '');

		var cfTopic = document.getElementById('mo-cf-topic');
		if (cfTopic) cfTopic.textContent = (form.TOPIC ? form.TOPIC.value.trim() : '-');

		var cfSchool = document.getElementById('mo-cf-school');
		if (cfSchool) cfSchool.textContent = (form.SCHOOL ? form.SCHOOL.value.trim() : '-');

		var tgtGroup = document.getElementById('tgt_group');
		var selGrp = document.getElementById('inp_group_ska');
		var cfTarget = document.getElementById('mo-cf-target');
		if (cfTarget) {
			if (tgtGroup && tgtGroup.checked) {
				var grpTxt = (selGrp && selGrp.selectedIndex >= 0) ? selGrp.options[selGrp.selectedIndex].text : '';
				cfTarget.textContent = '🏢 ส่งตรงถึงกลุ่มงานโดยตรง: ' + grpTxt;
			} else {
				cfTarget.textContent = '📬 ส่งผ่านสารบรรณกลาง';
			}
		}

		var listEl = document.getElementById('mo-cf-files-list');
		if (listEl) {
			listEl.innerHTML = '';
			var fileSlots = [
				{ id: 'inp_files1', label: 'หนังสือนำ (.pdf)', isMain: true },
				{ id: 'inp_files2', label: 'สิ่งที่ส่งมาด้วย 1', isMain: false },
				{ id: 'inp_files3', label: 'สิ่งที่ส่งมาด้วย 2', isMain: false },
				{ id: 'inp_files4', label: 'สิ่งที่ส่งมาด้วย 3', isMain: false }
			];
			fileSlots.forEach(function (slot) {
				var inp = document.getElementById(slot.id);
				var f = (inp && inp.files && inp.files[0]) ? inp.files[0] : null;
				if (!f) return;

				var item = document.createElement('div');
				item.className = 'list-group-item d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 px-3';

				var left = document.createElement('div');
				left.className = 'small';
				var badge = document.createElement('span');
				badge.className = slot.isMain ? 'badge text-bg-primary me-2' : 'badge text-bg-secondary me-2';
				badge.textContent = slot.label;
				var fname = document.createElement('strong');
				fname.textContent = f.name;
				var fsize = document.createElement('span');
				fsize.className = 'text-muted ms-1';
				fsize.textContent = '(' + moTkk2FormatBytes(f.size) + ')';
				left.appendChild(badge);
				left.appendChild(fname);
				left.appendChild(fsize);
				item.appendChild(left);

				var dot = f.name.lastIndexOf('.');
				var ext = (dot >= 0) ? f.name.slice(dot + 1).toLowerCase() : '';
				var canPreview = (ext === 'pdf' || ext === 'jpg' || ext === 'jpeg' || ext === 'png' || ext === 'gif');
				if (canPreview && typeof URL !== 'undefined' && URL.createObjectURL) {
					var blobUrl = URL.createObjectURL(f);
					MO_TKK2_PREVIEW_URLS.push(blobUrl);

					var btns = document.createElement('div');
					btns.className = 'd-flex align-items-center gap-1';

					var btnInline = document.createElement('button');
					btnInline.type = 'button';
					btnInline.className = 'btn btn-outline-primary btn-sm py-0 px-2 fw-semibold';
					btnInline.textContent = slot.isMain ? '👁️ ดูหนังสือส่ง' : '👁️ ดูไฟล์';
					btnInline.addEventListener('click', function () {
						moTkk2OpenInlinePreview(blobUrl, f.name);
					});
					btns.appendChild(btnInline);

					var btnTab = document.createElement('a');
					btnTab.href = blobUrl;
					btnTab.target = '_blank';
					btnTab.rel = 'noopener';
					btnTab.className = 'btn btn-outline-secondary btn-sm py-0 px-2';
					btnTab.textContent = 'แท็บใหม่';
					btns.appendChild(btnTab);

					item.appendChild(btns);
				}

				listEl.appendChild(item);
			});
		}

		if (modalEl && window.bootstrap && window.bootstrap.Modal) {
			bsModal = window.bootstrap.Modal.getOrCreateInstance(modalEl);
			bsModal.show();
		} else {
			if (confirm('ตรวจสอบหนังสือที่จะส่งถึงสำนักงานเขตฯ\nเลขที่หนังสือ: ' + (form.TABAIN ? form.TABAIN.value : '') + '\nเรื่อง: ' + (form.TOPIC ? form.TOPIC.value : '') + '\n\nยืนยันการส่งหนังสือหรือไม่?')) {
				performFinalSubmit();
			}
		}
	}

	function renderAreaSuccessCard(regData) {
		var wrap = form.closest('.container-md');
		var targetUrl = (regData && regData.redirect_url) ? regData.redirect_url : 'index.php';
		if (wrap) {
			wrap.innerHTML = '';
			var card = document.createElement('div');
			card.className = 'card border-0 shadow-sm text-center p-4 mx-auto my-4';
			card.style.maxWidth = '520px';

			var icon = document.createElement('div');
			icon.className = 'mb-2';
			icon.style.fontSize = '2.4rem';
			icon.textContent = '✅';
			card.appendChild(icon);

			var h5 = document.createElement('h5');
			h5.className = 'fw-bold text-success mb-2';
			h5.textContent = 'ส่งหนังสือถึงสำนักงานเรียบร้อยแล้ว';
			card.appendChild(h5);

			var meta = document.createElement('div');
			meta.className = 'text-muted small mb-1';
			meta.appendChild(document.createTextNode('เลขทะเบียนรับที่ '));
			var stId = document.createElement('strong');
			stId.textContent = String((regData && regData.idtabain) || '');
			meta.appendChild(stId);
			meta.appendChild(document.createTextNode(' · ปลายทาง: '));
			var stTo = document.createElement('strong');
			stTo.textContent = String((regData && regData.to_label) || '');
			meta.appendChild(stTo);
			card.appendChild(meta);

			if (regData && regData.is_after_hours && regData.after_hours_text) {
				var ah = document.createElement('div');
				ah.className = 'alert alert-info py-2 px-3 small mt-2 mb-1';
				ah.appendChild(document.createTextNode('🕒 ส่งนอกวัน/เวลาทำการ — ระบบลงวันและเวลาลงรับเป็น '));
				var stAh = document.createElement('strong');
				stAh.textContent = String(regData.after_hours_text);
				ah.appendChild(stAh);
				card.appendChild(ah);
			}

			var nav = document.createElement('div');
			nav.className = 'text-muted small mt-2';
			nav.textContent = 'กำลังนำทาง...';
			card.appendChild(nav);

			wrap.appendChild(card);
		}
		setTimeout(function () {
			window.location.href = targetUrl;
		}, (regData && regData.is_after_hours) ? 2200 : 1200);
	}

	function performFinalSubmit() {
		if (isSubmitting) return;
		isSubmitting = true;

		var origConfirmText = confirmBtn ? confirmBtn.textContent : '✅ ยืนยันการส่งหนังสือ';
		var btn = document.getElementById('btn_submit_tkk2_area');
		var origBtnText = btn ? btn.textContent : '📤 บันทึกส่งเอกสาร';

		var modalRecEl = document.getElementById('mo-area-stamp-recovery');
		var inlineRecEl = document.getElementById('mo-area-inline-recovery');
		if (modalRecEl) { modalRecEl.classList.add('d-none'); modalRecEl.innerHTML = ''; }
		if (inlineRecEl) { inlineRecEl.classList.add('d-none'); inlineRecEl.innerHTML = ''; }

		if (confirmBtn) {
			confirmBtn.disabled = true;
			confirmBtn.textContent = '⏳ กำลังส่งข้อมูลและออกเลขรับ...';
		}
		if (cancelBtn) cancelBtn.disabled = true;
		if (closeXBtn) closeXBtn.disabled = true;

		if (btn) {
			btn.disabled = true;
			btn.textContent = '⏳ กำลังส่งข้อมูลและออกเลขรับ...';
		}

		var fileInput = form.querySelector('input[name="files1"]');
		var file = (fileInput && fileInput.files && fileInput.files[0]) ? fileInput.files[0] : null;
		var isPdf = file && (/\.pdf$/i.test(file.name) || file.type === 'application/pdf');

		if (!isPdf || typeof window.moRegisterAndStampForm !== 'function' || typeof window.PDFLib === 'undefined') {
			moTkk2RevokePreviewUrls();
			HTMLFormElement.prototype.submit.call(form);
			return;
		}

		var stampPngUrl = 'laysen/Received%20stamp.png?v=<?= @filemtime('laysen/Received stamp.png') ?: 1; ?>';

		window.moRegisterAndStampForm({
			form: form,
			file: file,
			stampPngUrl: stampPngUrl,
			applyStampUrl: 'modules/tkk2/apply_stamp.php',
			onStage: function (stage, regData) {
				var msg = '⏳ กำลังส่งข้อมูลและออกเลขรับ...';
				if (stage === 'stamping') {
					msg = '⏳ กำลังประทับตราเลขรับที่ ' + (regData && regData.idtabain ? regData.idtabain : '') + ' ลง PDF...';
				} else if (stage === 'uploading_stamp') {
					msg = '⏳ กำลังอัปโหลดไฟล์ประทับตรา...';
				} else if (stage === 'retrying') {
					msg = '⏳ กำลังลองส่งไฟล์ประทับตราอีกครั้ง...';
				}
				if (confirmBtn) confirmBtn.textContent = msg;
				if (btn) btn.textContent = msg;
			},
			onError: function (msg, extra) {
				isSubmitting = false;
				if (confirmBtn) {
					confirmBtn.disabled = false;
					confirmBtn.textContent = origConfirmText;
				}
				if (cancelBtn) cancelBtn.disabled = false;
				if (closeXBtn) closeXBtn.disabled = false;
				if (btn) {
					btn.disabled = false;
					btn.textContent = origBtnText;
				}
				if (bsModal) {
					try { bsModal.hide(); } catch (e) {}
				}
				alert(msg || 'ไม่สามารถส่งหนังสือได้ กรุณาลองใหม่อีกครั้ง');
				if (extra && extra.expired) {
					window.location.href = 'index.php?expired=1';
				}
			},
			onComplete: function (regData) {
				moTkk2RevokePreviewUrls();
				if (bsModal) {
					try { bsModal.hide(); } catch (e) {}
				}
				renderAreaSuccessCard(regData);
			},
			onStampFailed: function (regData, errInfo, retryFn) {
				if (confirmBtn) {
					confirmBtn.disabled = true;
					confirmBtn.textContent = '✅ ส่งข้อมูลสำเร็จแล้ว (รอประทับตรา)';
				}
				if (btn) {
					btn.disabled = true;
					btn.textContent = '✅ ส่งเลขรับที่ ' + (regData && regData.idtabain ? regData.idtabain : '') + ' แล้ว (รอประทับตรา)';
				}
				var recBox = (modalEl && modalEl.classList.contains('show') && modalRecEl) ? modalRecEl : inlineRecEl;
				if (!recBox) {
					alert('ส่งหนังสือเลขทะเบียนรับที่ ' + (regData && regData.idtabain ? regData.idtabain : '') + ' เรียบร้อยแล้ว แต่ประทับตรา PDF ไม่สำเร็จ: ' + (errInfo && errInfo.message ? errInfo.message : ''));
					if (bsModal) { try { bsModal.hide(); } catch (e) {} }
					renderAreaSuccessCard(regData);
					return;
				}
				recBox.innerHTML = '';
				var titleDiv = document.createElement('div');
				titleDiv.className = 'fw-semibold mb-2';
				titleDiv.textContent = '⚠️ ส่งหนังสือเลขทะเบียนรับที่ ' + (regData && regData.idtabain ? regData.idtabain : '-') + ' เข้าสู่ระบบเรียบร้อยแล้ว แต่ขั้นตอนประทับตรา PDF ขัดข้อง: ' + (errInfo && errInfo.message ? errInfo.message : 'ไม่ทราบสาเหตุ');
				recBox.appendChild(titleDiv);

				var btnRow = document.createElement('div');
				btnRow.className = 'd-flex flex-wrap gap-2';
				if (typeof retryFn === 'function') {
					var retryBtn = document.createElement('button');
					retryBtn.type = 'button';
					retryBtn.className = 'btn btn-primary btn-sm fw-semibold';
					retryBtn.textContent = '🔄 ลองประทับตราและอัปโหลดอีกครั้ง';
					retryBtn.addEventListener('click', function () {
						recBox.classList.add('d-none');
						retryFn();
					});
					btnRow.appendChild(retryBtn);
				}
				var contBtn = document.createElement('button');
				contBtn.type = 'button';
				contBtn.className = 'btn btn-outline-secondary btn-sm';
				contBtn.textContent = 'ดำเนินการต่อโดยไม่ประทับตรา →';
				contBtn.addEventListener('click', function () {
					moTkk2RevokePreviewUrls();
					if (bsModal) { try { bsModal.hide(); } catch (e) {} }
					renderAreaSuccessCard(regData);
				});
				btnRow.appendChild(contBtn);
				recBox.appendChild(btnRow);
				recBox.classList.remove('d-none');
				try { recBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); } catch (e) {}
			}
		});
	}

	if (confirmBtn) {
		confirmBtn.addEventListener('click', function () {
			performFinalSubmit();
		});
	}
	if (modalEl) {
		modalEl.addEventListener('hidden.bs.modal', function () {
			if (!isSubmitting) {
				moTkk2RevokePreviewUrls();
			}
		});
	}

	form.addEventListener('submit', function (e) {
		if (isSubmitting) return;
		e.preventDefault();
		if (!checkregis()) {
			return;
		}
		showConfirmModal();
	});
})();
</script>
<script src="assets/vendor/pdf-lib/pdf-lib.min.js"></script>
<script src="assets/js/pdf-stamp.js?v=<?= @filemtime('assets/js/pdf-stamp.js') ?: 1; ?>"></script>
<?php
	} else {
		echo $PermissionFalse;
	}
} elseif (($_GET['op'] ?? '') == "tkk2_del" && ($_GET['action'] ?? '') == "multidel") {
	if (CheckLevelUsersch($_SESSION['usersch_user'], $_GET['op'])) {
		foreach ((array)($_POST['list'] ?? array()) as $value) {
			$vid = intval($value);
			$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
			$res['tkk2'] = $db->select_query("SELECT * FROM " . TB_TKK2 . " WHERE id='{$vid}'");
			$arr['tkk2'] = $db->fetch($res['tkk2']);
			$db->del(TB_TKK2, " id='{$vid}' ");
			if (!empty($arr['tkk2']['post_date'])) {
				@unlink("tkk2data/" . $arr['tkk2']['post_date'] . ".txt");
				@unlink("tkk2icon/" . $arr['tkk2']['post_date'] . ".jpg");
			}
			if (!empty($arr['tkk2']['full_text'])) @unlink("tkk2/" . $arr['tkk2']['full_text']);
			$db->closedb();
		}
		echo '<div class="container py-4 text-center"><div class="alert alert-success">ได้ทำการลบเรียบร้อยแล้ว</div><a href="?name=tkk4&category=1" class="btn btn-outline-primary btn-sm">กลับหน้าจัดการ</a></div>';
	} else {
		echo $PermissionFalse;
	}
} elseif (($_GET['op'] ?? '') == "tkk2_del") {
	if (CheckLevelUsersch($_SESSION['usersch_user'], $_GET['op'])) {
		$vid = intval($_GET['id'] ?? 0);
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$res['tkk2'] = $db->select_query("SELECT * FROM " . TB_TKK2 . " WHERE id='{$vid}'");
		$arr['tkk2'] = $db->fetch($res['tkk2']);
		$db->del(TB_TKK2, " id='{$vid}' ");
		if (!empty($arr['tkk2']['post_date'])) {
			@unlink("tkk2data/" . $arr['tkk2']['post_date'] . ".txt");
			@unlink("tkk2icon/" . $arr['tkk2']['post_date'] . ".jpg");
		}
		if (!empty($arr['tkk2']['full_text'])) @unlink("tkk2/" . $arr['tkk2']['full_text']);
		$db->closedb();
		echo '<div class="container py-4 text-center"><div class="alert alert-success">ได้ทำการลบเรียบร้อยแล้ว</div><a href="?name=tkk4&category=1" class="btn btn-outline-primary btn-sm">กลับหน้ารับหนังสือ</a></div>';
	} else {
		echo $PermissionFalse;
	}
}
?>
