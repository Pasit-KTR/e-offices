<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
require_once __DIR__ . '/_tkk2_helpers.php';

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

	if (CheckLevelUser($_SESSION['user_user'], $_GET['op'])) {
		if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && empty($_FILES) && intval($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
			$post_max_mb = round(mo_tkk2_ini_bytes(ini_get('post_max_size')) / 1048576, 1);
			$fail('ไม่สามารถบันทึกเอกสารได้ เนื่องจากขนาดไฟล์แนบรวมเกินกำหนดของเซิร์ฟเวอร์' . ($post_max_mb > 0 ? (' (รวมสูงสุด ' . $post_max_mb . ' MB)') : ''), 413);
		}

		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		mo_tkk2_ensure_schema();

		$__u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
		$res['user'] = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$__u_esc}' LIMIT 1");
		$arr['user'] = $db->fetch($res['user']);
		$cur_uid   = intval($arr['user']['id'] ?? 0);
		$cur_uname = trim((string)($arr['user']['category_name'] ?? $_SESSION['user_user']));

		$res['year'] = $db->select_query("SELECT * FROM " . TB_YEARS_CAT . " ORDER BY id DESC LIMIT 1");
		$arr['year'] = $db->fetch($res['year']);
		$year_name = (string)($_POST['YEAR'] ?? ($arr['year']['name'] ?? ''));

		// Req #4: Checkbox "ไม่มีเลข"
		$no_tabain  = !empty($_POST['NO_TABAIN']);
		$tabain_val = $no_tabain ? 'ไม่มีเลข' : trim((string)($_POST['TABAIN'] ?? ''));
		if (!$no_tabain && $tabain_val !== '' && $tabain_val !== 'ไม่มีเลข') {
			$tabain_val = str_replace(
				array('๐', '๑', '๒', '๓', '๔', '๕', '๖', '๗', '๘', '๙'),
				array('0', '1', '2', '3', '4', '5', '6', '7', '8', '9'),
				$tabain_val
			);
			$tabain_val = preg_replace('/[oO](?=\d)/', '0', $tabain_val);
			$tabain_val = preg_replace('/(?<=\d)[oO]/', '0', $tabain_val);
		}
		$is_no_num  = ($no_tabain || $tabain_val === 'ไม่มีเลข');

		// Req #5: "จาก (หน่วยงานต้นทาง)" internal school or external agency
		$src_mode   = trim((string)($_POST['SRC_MODE'] ?? 'internal'));
		$school_id  = 0;
		$school_val = '';
		if ($src_mode === 'internal') {
			$school_id = intval($_POST['SCHOOL_ID'] ?? 0);
			if ($school_id > 0) {
				$rs = $db->select_query("SELECT id, name FROM " . TB_usersch . " WHERE id='{$school_id}' LIMIT 1");
				$sr = $rs ? $db->fetch($rs) : false;
				if ($sr) {
					$school_val = trim((string)($sr['name'] ?? ''));
				}
			}
			// Fallback if legacy text submitted
			if ($school_val === '' && !empty($_POST['SCHOOL'])) {
				$school_val = trim((string)$_POST['SCHOOL']);
			}
		} else {
			$school_val = trim((string)($_POST['SCHOOL_EXT_TEXT'] ?? ''));
			if ($school_val === '' && !empty($_POST['SCHOOL_EXT_SELECT']) && $_POST['SCHOOL_EXT_SELECT'] !== '__other__') {
				$school_val = trim((string)$_POST['SCHOOL_EXT_SELECT']);
			}
		}

		$topic_val = trim((string)($_POST['TOPIC'] ?? ''));
		$date_val  = trim((string)($_POST['DATE'] ?? ''));
		$praphet   = (string)($_POST['PRAPHET'] ?? '1');
		$group_ska = trim((string)($_POST['GROUP_SKA'] ?? ''));
		$raw_cat   = trim((string)($_POST['CATEGORY'] ?? ''));

		// Req #9: ชั้นความลับ -> route secret docs to TB_LAB
		$secret_level = trim((string)($_POST['SECRET_LEVEL'] ?? 'ไม่ลับ'));
		$is_secret    = in_array($secret_level, array('ลับ', 'ลับมาก', 'ลับที่สุด'), true);

		if ($tabain_val === '' || $topic_val === '' || $date_val === '' || $school_val === '') {
			$db->closedb();
			$fail('กรุณากรอกข้อมูลเลขที่หนังสือ ลงวันที่ เรื่อง และหน่วยงานต้นทางให้ครบถ้วน', 400);
		}

		if ($raw_cat === '') {
			$db->closedb();
			$fail('กรุณาเลือกกลุ่มงานหรือผู้รับนำส่งให้ครบถ้วน', 400);
		}

		if ($is_secret) {
			// ผูกหนังสือลับกับรหัสกลุ่มงาน (WG:X) เพื่อให้ติดตามเฉพาะ ผอ.กลุ่มปัจจุบันเท่านั้น (เปลี่ยน ผอ.กลุ่ม คนเก่าจะดูไม่ได้)
			$lab_posted = (string)$cur_uid;
			if (strpos($raw_cat, 'WG:') === 0) {
				$t_wg = intval(substr($raw_cat, 3));
				if ($t_wg > 0) {
					$lab_posted = 'WG:' . $t_wg;
				}
			} elseif (ctype_digit($raw_cat) && intval($raw_cat) > 0) {
				$t_uid = intval($raw_cat);
				$q_tu = $db->select_query("SELECT id, working, work, odgroup FROM " . TB_user . " WHERE id='{$t_uid}' LIMIT 1");
				$r_tu = $q_tu ? $db->fetch($q_tu) : false;
				if ($r_tu && intval($r_tu['working'] ?? 0) > 0 && ((string)($r_tu['odgroup'] ?? '') === '4' || (string)($r_tu['work'] ?? '') === '4')) {
					$lab_posted = 'WG:' . intval($r_tu['working']);
				} else {
					$lab_posted = (string)$t_uid;
				}
			}

			// --- Route to TB_LAB ---
			$newid = 0;
			$inserted_id = 0;
			$dup_err = '';
			$ins_ok = false;
			$lab_row = array();
			$lab_lock = mo_tkk2_acquire_num_lock($db, $year_name, TB_LAB);
			if (empty($lab_lock['acquired'])) {
				$db->closedb();
				$fail('ขณะนี้มีผู้ลงรับหนังสือลับพร้อมกันจำนวนมาก กรุณากดบันทึกอีกครั้ง', 503);
			}
			try {
				if (!$is_no_num) {
					$res['dup'] = $db->select_query("SELECT id FROM " . TB_LAB . " WHERE tabain='" . mysql_real_escape_string($tabain_val) . "' AND year='" . mysql_real_escape_string($year_name) . "' LIMIT 1");
					if ($res['dup'] && $db->rows($res['dup'])) {
						$safe_tab = str_replace(array('\\', "\r", "\n", "'"), '', htmlspecialchars($tabain_val, ENT_QUOTES, 'UTF-8'));
						$dup_err = "เลขที่หนังสือลับ {$safe_tab} มีในระบบแล้ว คลิกตกลงเพื่อลงทะเบียนใหม่";
					}
				}
				if ($dup_err === '') {
					$newid = mo_tkk2_next_idtabain($db, $year_name, TB_LAB);
					$reg_ts = time();
					// โหมดหนังสือลับ: ไม่จัดเก็บไฟล์แนบ (ส่งเอกสารถึงเจ้าของเรื่องเองเท่านั้น)
					$lab_topic = (strpos($topic_val, '[' . $secret_level . ']') === 0)
						? $topic_val
						: ('[' . $secret_level . '] ' . $topic_val);
					$lab_row = array(
						"year"           => $year_name,
						"idtabain"       => (string)$newid,
						"category"       => "o",
						"praphet"        => $praphet,
						"date"           => $date_val,
						"school"         => mb_substr($school_val, 0, 100, 'UTF-8'),
						"topic"          => mb_substr($lab_topic, 0, 255, 'UTF-8'),
						"tabain"         => mb_substr($tabain_val, 0, 20, 'UTF-8'),
						"posted"         => $lab_posted,
						"status"         => "1",
						"post_date"      => (string)$reg_ts,
						"update_date"    => (string)$reg_ts,
						"enable_comment" => "1",
						"full_text"      => "",
						"full_texts"     => "",
						"full_textu"     => "",
						"full_texto"     => "",
					);
					$GLOBALS['MO_SKIP_TELEGRAM_DISPATCH'] = true;
					$ins_ok = $db->add_db(TB_LAB, $lab_row);
					if ($ins_ok) {
						$inserted_id = intval($db->last_insert_id);
					}
				}
			} finally {
				unset($GLOBALS['MO_SKIP_TELEGRAM_DISPATCH']);
				mo_tkk2_release_num_lock($lab_lock);
			}

			if ($dup_err !== '') {
				$db->closedb();
				$fail($dup_err, 409);
			}
			if (!$ins_ok) {
				$db->closedb();
				$fail('ไม่สามารถบันทึกข้อมูลหนังสือลับลงฐานข้อมูลได้ กรุณาลองใหม่อีกครั้ง', 500);
			}
			if ($ins_ok && $inserted_id > 0) {
				require_once __DIR__ . '/../lab/_lab_helpers.php';
				$lab_to_label = $lab_posted;
				if (strpos($lab_posted, 'WG:') === 0) {
					$twg_id = intval(substr($lab_posted, 3));
					$q_wgn = $db->select_query("SELECT category_name FROM " . TB_WORKING_CAT . " WHERE id='{$twg_id}' LIMIT 1");
					$r_wgn = $q_wgn ? $db->fetch($q_wgn) : false;
					if (!empty($r_wgn['category_name'])) $lab_to_label = (string)$r_wgn['category_name'];
				} elseif (ctype_digit($lab_posted) && intval($lab_posted) > 0) {
					$q_un = $db->select_query("SELECT category_name FROM " . TB_user . " WHERE id='" . intval($lab_posted) . "' LIMIT 1");
					$r_un = $q_un ? $db->fetch($q_un) : false;
					if (!empty($r_un['category_name'])) $lab_to_label = (string)$r_un['category_name'];
				}
				$cur_uname_lab = trim((string)($cur_u['category_name'] ?? ''));
				mo_lab_log_history(
					$inserted_id,
					'REGISTER',
					$cur_uid,
					$cur_uname_lab,
					$school_val,
					$lab_to_label,
					"ลงรับหนังสือลับ ({$secret_level}) โดย {$cur_uname_lab} จาก {$school_val} → นำส่งถึง {$lab_to_label}",
					(string)$cur_uid,
					$lab_posted
				);
			}
			if (function_exists('mo_telegram_dispatch_db_event')) {
				mo_telegram_dispatch_db_event('insert', TB_LAB, $lab_row, $inserted_id, '');
			}
			$db->closedb();
			$lab_redirect = '?name=lab&file=index5&op=tkk2_add&idtabain=' . $newid;
			if ($__is_ajax) {
				mo_tkk2_json_response(array(
					'ok'           => true,
					'doc_id'       => $inserted_id,
					'idtabain'     => $newid,
					'year'         => $year_name,
					'needs_stamp'  => false,
					'redirect_url' => $lab_redirect,
				), 200);
			}
			?>
			<div class="container py-5" style="max-width:540px;">
				<div class="card border-0 shadow-sm text-center p-4">
					<div class="mb-2" style="font-size:2.4rem;">🔒</div>
					<h5 class="fw-bold text-danger mb-2">ลงทะเบียนรับหนังสือลับเรียบร้อยแล้ว</h5>
					<div class="mb-2"><span class="badge bg-danger">ชั้นความลับ: <?= htmlspecialchars($secret_level, ENT_QUOTES, 'UTF-8') ?></span></div>
					<div class="text-muted small">เลขทะเบียนรับหนังสือลับที่ <strong><?= $newid ?></strong> กำลังนำทางไปยังทะเบียนหนังสือลับ...</div>
				</div>
			</div>
			<meta http-equiv="refresh" content="1;url=<?= htmlspecialchars($lab_redirect, ENT_QUOTES, 'UTF-8') ?>">
			<?php
			return;
		}

		// --- Normal TB_TKK2 registration ---
		// ตรวจสอบเลขที่หนังสือซ้ำก่อนอัปโหลดไฟล์ เพื่อไม่ให้เสียเวลาและไฟล์ค้าง
		if (!$is_no_num) {
			$res['dup'] = $db->select_query("SELECT id FROM " . TB_TKK2 . " WHERE tabain='" . mysql_real_escape_string($tabain_val) . "' AND year='" . mysql_real_escape_string($year_name) . "' LIMIT 1");
			if ($res['dup'] && $db->rows($res['dup'])) {
				$db->closedb();
				$safe_tab = str_replace(array('\\', "\r", "\n", "'"), '', htmlspecialchars($tabain_val, ENT_QUOTES, 'UTF-8'));
				$fail("เลขที่หนังสือ {$safe_tab} มีในระบบแล้ว คลิกตกลงเพื่อลงทะเบียนใหม่", 409);
			}
		}

		// Req #6: Resolve WG:<id> to all active workgroup members + group marker (ก่อน Lock)
		$target_cat = $raw_cat;
		$to_label   = '';
		$hist_rid   = $raw_cat;
		if (preg_match('/^WG:(\d+)$/', $raw_cat, $wm)) {
			$wg_id = intval($wm[1]);
			$wgInfo = mo_tkk2_workgroup_category_value($wg_id);
			$target_cat = $wgInfo['category'];
			$to_label   = $wgInfo['wg_name'];
			$hist_rid   = 'G' . $wg_id;
			$group_ska  = (string)$wg_id;
		} else {
			$to_label = mo_tkk2_format_category_label($target_cat);
			if ($group_ska === '') {
				$t_uid = intval($target_cat);
				if ($t_uid > 0) {
					$rt_u = $db->select_query("SELECT working FROM " . TB_user . " WHERE id='{$t_uid}' LIMIT 1");
					$tu_row = $rt_u ? $db->fetch($rt_u) : false;
					if (!empty($tu_row['working'])) {
						$group_ska = (string)intval($tu_row['working']);
					}
				}
				if ($group_ska === '' && !empty($cur_u['working'])) {
					$group_ska = (string)intval($cur_u['working']);
				}
			}
		}

		// อัปโหลดไฟล์แนบก่อนเข้า Lock เพื่อลดเวลาถือ Lock เหลือเพียงระดับมิลลิวินาที
		$GLOBALS['MO_TKK2_PENDING_UPLOADS'] = array();
		$new1_upload = mo_tkk2_upload_file('files1', 'tkk2');
		$new2_upload = mo_tkk2_upload_file('files2', 'tkk2');
		$new3_upload = mo_tkk2_upload_file('files3', 'tkk2');
		$new4_upload = mo_tkk2_upload_file('files4', 'tkk2');

		$newid = 0;
		$reg_ts = time();
		$inserted_id = 0;
		$dup_err = '';
		$ins_ok = false;
		$tkk2_row = array();

		$num_lock = mo_tkk2_acquire_num_lock($db, $year_name, TB_TKK2);
		if (empty($num_lock['acquired'])) {
			mo_tkk2_cleanup_uploaded_files($GLOBALS['MO_TKK2_PENDING_UPLOADS'], 'tkk2');
			$GLOBALS['MO_TKK2_PENDING_UPLOADS'] = array();
			$db->closedb();
			$fail('ขณะนี้มีผู้ลงรับหนังสือพร้อมกันจำนวนมาก กรุณากดบันทึกอีกครั้ง', 503);
		}
		try {
			if (!$is_no_num) {
				$res['dup'] = $db->select_query("SELECT id FROM " . TB_TKK2 . " WHERE tabain='" . mysql_real_escape_string($tabain_val) . "' AND year='" . mysql_real_escape_string($year_name) . "' LIMIT 1");
				if ($res['dup'] && $db->rows($res['dup'])) {
					$safe_tab = str_replace(array('\\', "\r", "\n", "'"), '', htmlspecialchars($tabain_val, ENT_QUOTES, 'UTF-8'));
					$dup_err = "เลขที่หนังสือ {$safe_tab} มีในระบบแล้ว คลิกตกลงเพื่อลงทะเบียนใหม่";
				}
			}
			if ($dup_err === '') {
				$newid = mo_tkk2_next_idtabain($db, $year_name, TB_TKK2);
				$reg_ts = time();
				$tkk2_row = array(
					"idtabain"       => (string)$newid,
					"year"           => $year_name,
					"category"       => $target_cat,
					"cateschool"     => $school_id > 0 ? (string)$school_id : (string)($_POST['CATESCHOOL'] ?? ''),
					"praphet"        => $praphet,
					"tabain"         => mb_substr($tabain_val, 0, 20, 'UTF-8'),
					"date"           => $date_val,
					"group_ska"      => $group_ska,
					"school"         => mb_substr($school_val, 0, 100, 'UTF-8'),
					"topic"          => mb_substr($topic_val, 0, 255, 'UTF-8'),
					"post_date"      => (string)$reg_ts,
					"update_date"    => (string)$reg_ts,
					"last_date"      => (string)$reg_ts,
					"enable_comment" => "1",
					"namecom"        => (string)$cur_uid,
					"cat"            => (string)($_POST['CAT'] ?? ''),
					"edit"           => (string)($_POST['EDIT'] ?? 'จัดเก็บ'),
					"sentback"       => (string)($_POST['SENTBACK'] ?? 'ส่งคืนสารบรรณ'),
					"posted"         => (string)$cur_uid,
					"status"         => (string)($_POST['STATUS'] ?? '1'),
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

		// Req #8: Log step 1 in web_tkk2_history
		$from_label = $school_val;
		$note_txt   = "ลงรับโดย {$cur_uname} จาก {$from_label} → นำส่งถึง {$to_label}";
		mo_tkk2_log_history($inserted_id, 'register', $cur_uid, $cur_uname, $from_label, $to_label, $note_txt, (string)$cur_uid, $hist_rid);

		$redirect_url = '?name=tkk2&file=index5&op=tkk2_add&id=' . $inserted_id . '&idtabain=' . $newid;

		if ($__is_ajax) {
			$dt = mo_tkk2_format_thai_stamp_dt($reg_ts);
			$needs_stamp = ($new1_upload !== '' && strtolower(pathinfo($new1_upload, PATHINFO_EXTENSION)) === 'pdf');
			$stamp_token = $needs_stamp ? mo_tkk2_issue_stamp_token($inserted_id, $new1_upload, $newid, $year_name) : '';
			$db->closedb();
			mo_tkk2_json_response(array(
				'ok'           => true,
				'doc_id'       => $inserted_id,
				'idtabain'     => $newid,
				'year'         => $year_name,
				'date_th'      => $dt['date_th'],
				'time_th'      => $dt['time_th'],
				'needs_stamp'  => $needs_stamp,
				'stamp_token'  => $stamp_token,
				'csrf_token'   => function_exists('mo_csrf_token') ? mo_csrf_token() : '',
				'redirect_url' => $redirect_url,
			), 200);
		}

		$db->closedb();
		?>
		<div class="container py-5" style="max-width:520px;">
			<div class="card border-0 shadow-sm text-center p-4">
				<div class="mb-2" style="font-size:2.4rem;">✅</div>
				<h5 class="fw-bold text-success mb-2">ลงทะเบียนรับหนังสือนอกระบบเรียบร้อยแล้ว</h5>
				<div class="text-muted small">เลขทะเบียนรับที่ <strong><?= $newid ?></strong> กำลังนำทาง...</div>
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
	if (CheckLevelUser($_SESSION['user_user'], $_GET['op'])) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		mo_tkk2_ensure_schema();

		$__u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
		$res['user'] = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$__u_esc}' LIMIT 1");
		$cur_u = $db->fetch($res['user']);
		$cur_uid = intval($cur_u['id'] ?? 0);
		$cur_wg  = intval($cur_u['working'] ?? 0);

		$res['year'] = $db->select_query("SELECT * FROM " . TB_YEARS_CAT . " ORDER BY id DESC LIMIT 1");
		$arr['year'] = $db->fetch($res['year']);
		$year_name = (string)($arr['year']['name'] ?? '');

		$initial_next_id = mo_tkk2_next_idtabain($db, $year_name, TB_TKK2);

		$workings = mo_tkk2_get_workgroups();
		$sel_wg = isset($_GET['working']) && $_GET['working'] !== '' ? intval($_GET['working']) : $cur_wg;

		// Count active members per workgroup for display
		$wg_counts = array();
		$rc = $db->select_query("SELECT working, COUNT(*) AS cnt FROM " . TB_user . " WHERE status='1' GROUP BY working");
		while ($rc && ($cr = $db->fetch($rc))) {
			$wg_counts[intval($cr['working'])] = intval($cr['cnt']);
		}

		// Req #5: Schools grouped by TB_AMP_CAT (from TB_usersch WHERE status='1')
		$amps = array();
		$ra = $db->select_query("SELECT id, level, category_name FROM " . TB_AMP_CAT . " ORDER BY id ASC");
		while ($ra && ($ar = $db->fetch($ra))) {
			$amps[] = $ar;
		}
		$sch_order_sql = function_exists('mo_school_order_sql') ? mo_school_order_sql() : 'name ASC, id ASC';
		$schools_by_lvl = array();
		$rsch = $db->select_query("SELECT id, name, address FROM " . TB_usersch . " WHERE status='1' ORDER BY {$sch_order_sql}");
		while ($rsch && ($sr = $db->fetch($rsch))) {
			$lvl = trim((string)($sr['address'] ?? ''));
			$schools_by_lvl[$lvl][] = array(
				'id'   => intval($sr['id']),
				'name' => trim((string)($sr['name'] ?? '')),
			);
		}
		$schoolGroups = array();
		$usedLevels = array();
		foreach ($amps as $a) {
			$lvl = trim((string)($a['level'] ?? ''));
			$usedLevels[$lvl] = true;
			$list = $schools_by_lvl[$lvl] ?? array();
			if (empty($list)) continue;
			$schoolGroups[] = array(
				'name'    => trim((string)($a['category_name'] ?? '')),
				'schools' => $list,
			);
		}
		$otherSchools = array();
		foreach ($schools_by_lvl as $lvl => $list) {
			if (!isset($usedLevels[$lvl])) {
				foreach ($list as $item) $otherSchools[] = $item;
			}
		}
		if (!empty($otherSchools)) {
			$schoolGroups[] = array(
				'name'    => 'โรงเรียนในสังกัดอื่น ๆ',
				'schools' => $otherSchools,
			);
		}

		// Req #5: External agencies from TB_RADAB_CAT + previously used external agencies in TB_TKK2
		$externalAgencies = array();
		$extSeen = array();
		$rr = $db->select_query("SELECT id, category_name FROM " . TB_RADAB_CAT . " ORDER BY sort ASC, id ASC");
		while ($rr && ($er = $db->fetch($rr))) {
			$nm = trim((string)($er['category_name'] ?? ''));
			if ($nm !== '' && !isset($extSeen[$nm])) {
				$extSeen[$nm] = true;
				$externalAgencies[] = $nm;
			}
		}
		$rh = $db->select_query("SELECT DISTINCT school FROM " . TB_TKK2 . " WHERE (cateschool='' OR cateschool='0' OR cateschool IS NULL) AND school<>'' ORDER BY school ASC LIMIT 200");
		while ($rh && ($hr = $db->fetch($rh))) {
			$nm = trim((string)($hr['school'] ?? ''));
			if ($nm !== '' && !isset($extSeen[$nm])) {
				$extSeen[$nm] = true;
				$externalAgencies[] = $nm;
			}
		}

		// Req #6: Target sections (group 1 = กลุ่มงาน, group 2 = ผู้อำนวยการกลุ่ม, group 4 = เจ้าหน้าที่ในกลุ่ม)
		$wg_items = array();
		foreach ($workings as $w) {
			$wid = intval($w['id']);
			$cnt = intval($wg_counts[$wid] ?? 0);
			$wg_items[] = array(
				'value' => 'WG:' . $wid,
				'label' => trim((string)$w['category_name']),
				'sub'   => 'บุคลากร ' . $cnt . ' คน (เห็นทุกคนในกลุ่ม)',
			);
		}

		$send_groups = array(
			'1' => array('title' => 'กลุ่มงาน',          'edit' => 'จัดเก็บ',  'is_wg' => true,  'items' => $wg_items),
			'2' => array('title' => 'ผู้อำนวยการกลุ่ม', 'edit' => 'จัดเก็บ',  'is_wg' => false, 'sql' => "SELECT id, category_name FROM " . TB_user . " WHERE odgroup='4' AND status='1' ORDER BY id"),
			'4' => array('title' => 'เจ้าหน้าที่ในกลุ่ม', 'edit' => 'จัดเก็บ',  'is_wg' => false, 'sql' => "SELECT id, category_name FROM " . TB_user . " WHERE working='{$cur_wg}' AND status='1' ORDER BY level, id"),
		);
		foreach ($send_groups as $gk => $gcfg) {
			if (!empty($gcfg['is_wg'])) continue;
			$items = array();
			$rg = $db->select_query($gcfg['sql']);
			while ($rg && ($mr = $db->fetch($rg))) {
				$items[] = array(
					'value' => (string)intval($mr['id']),
					'label' => trim((string)$mr['category_name']),
					'sub'   => '',
				);
			}
			$send_groups[$gk]['items'] = $items;
		}
		$db->closedb();

		$default_date = !empty($_GET['dates']) ? trim((string)$_GET['dates']) : date('Y-m-d');
		?>
<style>
.mo-tkk2-card {
	border: 1px solid #e2e8f0;
	border-radius: 14px;
	box-shadow: 0 4px 18px rgba(15, 23, 42, 0.06);
	overflow: hidden;
	background: #fff;
}
.mo-tkk2-header {
	background: linear-gradient(135deg, #f8fafc 0%, #eef2ff 100%);
	border-bottom: 1px solid #e2e8f0;
	padding: 16px 20px;
}
.mo-tkk2-pill {
	display: flex;
	align-items: center;
	gap: 8px;
	padding: 10px 12px;
	border: 1.5px solid #e2e8f0;
	border-radius: 10px;
	background: #fff;
	cursor: pointer;
	transition: all .15s ease;
	font-weight: 600;
	font-size: 0.92rem;
	user-select: none;
	margin: 0;
	min-height: 44px;
}
.mo-tkk2-pill:hover { border-color: #93c5fd; background: #f8fafc; }
.mo-tkk2-pill.is-active {
	border-color: var(--mo-primary, #0b5cad);
	background: var(--mo-primary-soft, #eff6ff);
	color: var(--mo-primary-dark, #073f78);
	box-shadow: 0 0 0 2px rgba(11, 92, 173, 0.14);
}
.mo-tkk2-pill.is-secret-active {
	border-color: #dc2626;
	background: #fef2f2;
	color: #991b1b;
	box-shadow: 0 0 0 2px rgba(220, 38, 38, 0.16);
}
.mo-tkk2-box {
	background: #f8fafc;
	border: 1px solid #e2e8f0;
	border-radius: 12px;
	padding: 14px 16px;
	margin-top: 12px;
}
.mo-tkk2-person {
	display: flex;
	align-items: center;
	gap: 8px;
	padding: 9px 12px;
	background: #fff;
	border: 1.5px solid #e2e8f0;
	border-radius: 9px;
	cursor: pointer;
	transition: all .12s ease;
	margin: 0;
	font-size: 0.92rem;
	min-height: 42px;
}
.mo-tkk2-person:hover { border-color: #93c5fd; background: #f0f9ff; }
.mo-tkk2-person.is-selected {
	border-color: var(--mo-primary, #0b5cad);
	background: var(--mo-primary-soft, #eff6ff);
	color: var(--mo-primary-dark, #073f78);
	font-weight: 600;
}
</style>

<div class="container py-3 px-2 px-md-3" style="max-width:860px;">
	<form name="myform" method="post" action="?name=tkk2&file=addgroup&op=tkk2_add&action=add" enctype="multipart/form-data" id="myform">
		<input type="hidden" name="YEAR" value="<?= htmlspecialchars($year_name, ENT_QUOTES, 'UTF-8') ?>">
		<input type="hidden" name="SENTBACK" value="ส่งคืนสารบรรณ">
		<input type="hidden" name="NAMECOM" value="<?= $cur_uid ?>">
		<input type="hidden" name="POSTED" value="<?= $cur_uid ?>">
		<input type="hidden" name="STATUS" value="1">

		<div class="mo-tkk2-card">
			<div class="mo-tkk2-header d-flex flex-wrap align-items-center justify-content-between gap-2">
				<div>
					<h5 class="mb-0 fw-bold text-dark">📥 ลงทะเบียนรับหนังสือนอกระบบ</h5>
					<div class="text-muted small">รองรับทั้งแบบมีเลข / ไม่มีเลข และหนังสือลับ — ปี พ.ศ. <?= htmlspecialchars($year_name, ENT_QUOTES, 'UTF-8') ?></div>
				</div>
				<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; หน้าหลัก</a>
			</div>

			<div class="p-3 p-md-4">
				<!-- Req #9: ชั้นความลับ (เหนือชั้นความเร็ว) -->
				<div class="mb-3">
					<label class="form-label fw-semibold small text-secondary mb-2">🔒 ชั้นความลับ</label>
					<div class="row g-2">
						<?php
						$secrets = array(
							'ไม่ลับ'     => array('icon' => '🔓', 'label' => 'ไม่ลับ'),
							'ลับ'        => array('icon' => '🔒', 'label' => 'ลับ'),
							'ลับมาก'     => array('icon' => '🔐', 'label' => 'ลับมาก'),
							'ลับที่สุด'  => array('icon' => '🚨', 'label' => 'ลับที่สุด'),
						);
						$sIdx = 0;
						foreach ($secrets as $sv => $scfg):
							$sIdx++;
							$isDef = ($sv === 'ไม่ลับ');
						?>
							<div class="col-6 col-sm-3">
								<label class="mo-tkk2-pill <?= $isDef ? 'is-active' : '' ?>" for="sec_<?= $sIdx ?>">
									<input type="radio" class="form-check-input m-0 mo-sec-radio" name="SECRET_LEVEL" id="sec_<?= $sIdx ?>" value="<?= htmlspecialchars($sv, ENT_QUOTES, 'UTF-8') ?>" <?= $isDef ? 'checked' : '' ?> onchange="moTkk2SecHighlight(this)">
									<span><?= $scfg['icon'] ?></span>
									<span><?= htmlspecialchars($scfg['label'], ENT_QUOTES, 'UTF-8') ?></span>
								</label>
							</div>
						<?php endforeach; ?>
					</div>
					<div id="mo-secret-notice" class="alert alert-danger py-2 px-3 small mt-2 mb-0" style="display:none;">
						🔒 <strong>โหมดหนังสือลับ :</strong> หนังสือลับจะถูกแยกออกเลขส่งไปเก็บที่ <strong>ทะเบียนรับหนังสือลับ</strong> โดยอัตโนมัติ และเอกสารจะต้องส่งถึงเจ้าของเรื่องเองเท่านั้น
					</div>
				</div>

				<!-- ชั้นความเร็ว -->
				<div class="mb-3">
					<label class="form-label fw-semibold small text-secondary mb-2">⚡ ชั้นความเร็ว</label>
					<div class="row g-2">
						<?php
						$priorities = array(
							'1' => 'ปกติ',
							'2' => 'ด่วน',
							'3' => 'ด่วนมาก',
							'4' => 'ด่วนที่สุด',
						);
						foreach ($priorities as $pv => $plbl):
							$isPrDef = ((string)$pv === '1');
						?>
							<div class="col-6 col-sm-3">
								<label class="mo-tkk2-pill <?= $isPrDef ? 'is-active' : '' ?>" for="pr_<?= $pv ?>">
									<input type="radio" class="form-check-input m-0 mo-pr-radio" name="PRAPHET" id="pr_<?= $pv ?>" value="<?= $pv ?>" <?= $isPrDef ? 'checked' : '' ?> onchange="moTkk2PrHighlight(this)">
									<img src="myoffice/<?= $pv ?>.png" width="18" height="18" alt="">
									<span><?= $plbl ?></span>
								</label>
							</div>
						<?php endforeach; ?>
					</div>
				</div>

				<!-- Req #4: เลขที่หนังสือ + Checkbox ไม่มีเลข + ลงวันที่ -->
				<div class="row g-3 mb-3">
					<div class="col-12 col-md-6">
						<label for="inp_tabain" class="form-label fw-semibold small text-secondary">เลขที่หนังสือ <span class="text-danger">*</span></label>
						<div class="input-group">
							<input type="text" name="TABAIN" id="inp_tabain" class="form-control" placeholder="เช่น ศธ 04009/ว123" oninput="moTkk2SanitizeTabain(this)" required>
							<label class="input-group-text bg-white gap-2" style="cursor:pointer;">
								<input type="checkbox" class="form-check-input mt-0" name="NO_TABAIN" id="chk_no_tabain" value="1" onchange="moTkk2ToggleNoTabain(this)">
								<span class="small fw-semibold">ไม่มีเลข</span>
							</label>
						</div>
						<div id="mo-tabain-thai-note" class="form-text text-primary small" style="display:none;">🔄 แปลงเลขไทยเป็นเลขอารบิกอัตโนมัติแล้ว</div>
					</div>
					<div class="col-12 col-md-6">
						<label for="inp_date" class="form-label fw-semibold small text-secondary">ลงวันที่ <span class="text-danger">*</span></label>
						<input type="date" name="DATE" id="inp_date" class="form-control" value="<?= htmlspecialchars($default_date, ENT_QUOTES, 'UTF-8') ?>" required>
					</div>
				</div>

				<!-- เรื่อง -->
				<div class="mb-3">
					<label for="inp_topic" class="form-label fw-semibold small text-secondary">เรื่อง <span class="text-danger">*</span></label>
					<input type="text" name="TOPIC" id="inp_topic" class="form-control" placeholder="ระบุชื่อเรื่องของหนังสือ" required>
				</div>

				<!-- Req #5: จาก (หน่วยงานต้นทาง) เหมือน tkk4/addtabain -->
				<div class="mb-3 pt-2 border-top">
					<label class="form-label fw-semibold small text-secondary mb-2">🏢 จาก (หน่วยงานต้นทาง) <span class="text-danger">*</span></label>
					<div class="d-flex flex-wrap align-items-center gap-3 mb-2">
						<div class="form-check mb-0">
							<input class="form-check-input" type="radio" name="SRC_MODE" id="mo-src-int" value="internal" checked onchange="moTkk2ToggleSrc('internal')">
							<label class="form-check-label small fw-semibold" for="mo-src-int">หน่วยงานในระบบ (โรงเรียนในสังกัด)</label>
						</div>
						<div class="d-flex flex-wrap align-items-center gap-2 flex-grow-1">
							<div class="form-check mb-0">
								<input class="form-check-input" type="radio" name="SRC_MODE" id="mo-src-ext" value="external" onchange="moTkk2ToggleSrc('external')">
								<label class="form-check-label small fw-semibold" for="mo-src-ext">หน่วยงานนอกระบบ</label>
							</div>
							<div id="mo-src-ext-wrap" class="flex-grow-1 position-relative" style="display:none; min-width:240px; max-width:480px;">
								<input type="text" id="mo-tkk2-ext-input" name="SCHOOL_EXT_TEXT" class="form-control form-control-sm" maxlength="100" autocomplete="off" placeholder="พิมพ์ชื่อหน่วยงานนอกระบบ (มีตัวช่วยเลือก)...">
								<div id="mo-tkk2-ext-suggest" class="list-group position-absolute w-100 shadow-sm mt-1" style="display:none; z-index:1050; max-height:220px; overflow-y:auto;"></div>
							</div>
						</div>
					</div>

					<!-- Internal schools grouped by TB_AMP_CAT -->
					<div id="mo-src-school-wrap">
						<div class="border rounded-3 bg-light p-3">
							<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
								<span class="small fw-semibold text-primary">🏫 เลือกโรงเรียนในสังกัด</span>
								<span id="mo-tkk2-sch-selected" class="badge bg-secondary bg-opacity-10 text-secondary border">ยังไม่ได้เลือกโรงเรียน</span>
							</div>
							<div class="mb-2">
								<input type="search" id="mo-tkk2-sch-search" class="form-control form-control-sm" placeholder="🔍 ค้นหาชื่อโรงเรียน..." oninput="moTkk2FilterSchools(this.value)">
							</div>
							<?php if (empty($schoolGroups)): ?>
								<div class="text-muted small py-2">ไม่พบรายชื่อโรงเรียนในสังกัด</div>
							<?php else: ?>
								<div class="d-flex flex-column gap-2" style="max-height:260px;overflow-y:auto;">
									<?php foreach ($schoolGroups as $grp): ?>
										<div class="rounded-3 border bg-white p-2 px-3 mo-sch-group">
											<div class="pb-1 mb-2 border-bottom small fw-bold text-dark">
												<?= htmlspecialchars($grp['name'], ENT_QUOTES, 'UTF-8') ?>
												<span class="badge bg-secondary bg-opacity-10 text-secondary ms-1"><?= count($grp['schools']) ?> แห่ง</span>
											</div>
											<div class="row g-2">
												<?php foreach ($grp['schools'] as $sch): ?>
													<div class="col-12 col-sm-6 mo-sch-item" data-name="<?= htmlspecialchars(mb_strtolower($sch['name'], 'UTF-8'), ENT_QUOTES, 'UTF-8') ?>">
														<label class="d-flex align-items-center gap-2 p-2 rounded border bg-light small m-0 h-100 mo-sch-label" style="cursor:pointer;">
															<input type="radio" class="form-check-input m-0 mo-sch-radio" name="SCHOOL_ID" value="<?= intval($sch['id']) ?>" data-label="<?= htmlspecialchars($sch['name'], ENT_QUOTES, 'UTF-8') ?>" onchange="moTkk2PickSchool(this)">
															<span class="text-dark"><?= htmlspecialchars($sch['name'], ENT_QUOTES, 'UTF-8') ?></span>
														</label>
													</div>
												<?php endforeach; ?>
											</div>
										</div>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
						</div>
					</div>
				</div>

				<!-- นำส่งถึง -->
				<div id="mo-routing-section">
					<!-- Req #6: นำส่งถึง (กลุ่มงาน แทน ธุรการกลุ่ม) -->
					<div class="mb-3 pt-2 border-top">
						<label class="form-label fw-semibold small text-secondary mb-2">📨 นำส่งถึง <span class="text-danger">*</span></label>
						<div class="row g-2">
							<?php foreach ($send_groups as $gk => $g): ?>
								<div class="col-6 col-md-3">
									<label class="mo-tkk2-pill" for="chk_send_<?= $gk ?>">
										<input type="checkbox" class="form-check-input m-0 mo-send-chk" name="EDIT" id="chk_send_<?= $gk ?>" value="<?= htmlspecialchars($g['edit'], ENT_QUOTES, 'UTF-8') ?>" onclick="moTkk2SelectGroup(this, '<?= $gk ?>')">
										<span><?= htmlspecialchars($g['title'], ENT_QUOTES, 'UTF-8') ?></span>
									</label>
								</div>
							<?php endforeach; ?>
						</div>

						<?php foreach ($send_groups as $gk => $g): ?>
							<div id="group<?= $gk ?>" class="mo-tkk2-box" style="display:none;">
								<div class="small fw-semibold text-primary mb-2">
									<?= !empty($g['is_wg']) ? 'เลือกกลุ่มงานปลายทาง (บุคลากรทุกคนในกลุ่มงานจะเห็นหนังสือนี้)' : ('เลือกรายชื่อผู้รับ (' . htmlspecialchars($g['title'], ENT_QUOTES, 'UTF-8') . ')') ?>
								</div>
								<?php if (empty($g['items'])): ?>
									<div class="text-muted small">ไม่พบรายชื่อในหมวดนี้</div>
								<?php else: ?>
									<div class="row g-2">
										<?php foreach ($g['items'] as $m): ?>
											<div class="col-12 col-md-6">
												<label class="mo-tkk2-person">
													<input type="radio" class="form-check-input m-0" name="CATEGORY" value="<?= htmlspecialchars($m['value'], ENT_QUOTES, 'UTF-8') ?>" onchange="moTkk2PersonHighlight(this)">
													<span class="d-flex flex-column">
														<span><?= htmlspecialchars($m['label'], ENT_QUOTES, 'UTF-8') ?></span>
														<?php if (!empty($m['sub'])): ?>
															<span class="text-muted" style="font-size:0.76rem;font-weight:400;"><?= htmlspecialchars($m['sub'], ENT_QUOTES, 'UTF-8') ?></span>
														<?php endif; ?>
													</span>
												</label>
											</div>
										<?php endforeach; ?>
									</div>
								<?php endif; ?>
							</div>
						<?php endforeach; ?>
					</div>
				</div>

				<!-- ไฟล์แนบ (ซ่อนเมื่อเป็นโหมดหนังสือลับ) -->
				<div id="mo-files-section" class="mb-3 pt-2 border-top">
					<label class="form-label fw-semibold small text-secondary mb-2">📎 แนบไฟล์เอกสาร (.pdf, .doc, .docx, .xls, .xlsx, .zip, .rar)</label>
					<div class="row g-2">
						<div class="col-12 col-md-6">
							<label class="form-label small text-muted mb-1">หนังสือนำ</label>
							<input type="file" name="files1" class="form-control form-control-sm">
						</div>
						<div class="col-12 col-md-6">
							<label class="form-label small text-muted mb-1">เอกสารแนบ 1</label>
							<input type="file" name="files2" class="form-control form-control-sm">
						</div>
						<div class="col-12 col-md-6">
							<label class="form-label small text-muted mb-1">เอกสารแนบ 2</label>
							<input type="file" name="files3" class="form-control form-control-sm">
						</div>
						<div class="col-12 col-md-6">
							<label class="form-label small text-muted mb-1">เอกสารแนบ 3</label>
							<input type="file" name="files4" class="form-control form-control-sm">
						</div>
					</div>
				</div>

				<div id="mo-stamp-recovery" class="alert alert-warning d-none mt-3 mb-0"></div>

				<div class="row g-2 mt-4 pt-3 border-top">
					<div class="col-6 col-md-auto ms-md-auto">
						<button type="button" class="btn btn-outline-secondary w-100 px-4 py-2 fw-semibold" style="min-height:44px;" onclick="history.back();">
							&larr; ย้อนกลับ
						</button>
					</div>
					<div class="col-6 col-md-auto">
						<button type="submit" id="btn_submit_tkk2" class="btn btn-primary w-100 px-5 py-2 fw-semibold" style="min-height:44px;">
							💾 บันทึกเอกสาร
						</button>
					</div>
				</div>
			</div>
		</div>
	</form>
</div>

<script type="text/javascript">
function moTkk2SecHighlight(el) {
	var all = document.querySelectorAll('.mo-sec-radio');
	var isSecret = false;
	for (var i = 0; i < all.length; i++) {
		var p = all[i].closest('.mo-tkk2-pill');
		if (!p) continue;
		var val = all[i].value;
		var sec = (val !== 'ไม่ลับ');
		p.classList.remove('is-active', 'is-secret-active');
		if (all[i].checked) {
			p.classList.add(sec ? 'is-secret-active' : 'is-active');
			if (sec) isSecret = true;
		}
	}
	var notice = document.getElementById('mo-secret-notice');
	var filesSec = document.getElementById('mo-files-section');
	var btn = document.getElementById('btn_submit_tkk2');
	if (notice) notice.style.display = isSecret ? '' : 'none';
	if (filesSec) {
		filesSec.style.display = isSecret ? 'none' : '';
		if (isSecret) {
			filesSec.querySelectorAll('input[type="file"]').forEach(function(fi) { fi.value = ''; });
		}
	}
	if (btn) {
		btn.classList.toggle('btn-danger', isSecret);
		btn.classList.toggle('btn-primary', !isSecret);
		btn.textContent = isSecret ? '🔒 บันทึกทะเบียนหนังสือลับ' : '💾 บันทึกเอกสาร';
	}
}
function moTkk2PrHighlight(el) {
	var all = document.querySelectorAll('.mo-pr-radio');
	for (var i = 0; i < all.length; i++) {
		var p = all[i].closest('.mo-tkk2-pill');
		if (p) p.classList.toggle('is-active', all[i].checked);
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
function moTkk2ToggleNoTabain(chk) {
	var inp = document.getElementById('inp_tabain');
	if (!inp) return;
	if (chk.checked) {
		inp.dataset.prevVal = inp.value !== 'ไม่มีเลข' ? inp.value : '';
		inp.value = 'ไม่มีเลข';
		inp.readOnly = true;
		inp.classList.add('bg-light', 'text-muted');
		var note = document.getElementById('mo-tabain-thai-note');
		if (note) note.style.display = 'none';
	} else {
		inp.readOnly = false;
		inp.classList.remove('bg-light', 'text-muted');
		inp.value = moTkk2ThaiToArabicDigits(inp.dataset.prevVal || '');
		inp.focus();
	}
}
var MO_TKK2_EXT_AGENCIES = <?= json_encode(array_values($externalAgencies), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
var moTkk2ExtActiveIdx = -1;

function moTkk2ToggleSrc(mode) {
	var schWrap = document.getElementById('mo-src-school-wrap');
	var extWrap = document.getElementById('mo-src-ext-wrap');
	var extInp  = document.getElementById('mo-tkk2-ext-input');
	if (mode === 'internal') {
		if (schWrap) schWrap.style.display = '';
		if (extWrap) extWrap.style.display = 'none';
		if (extInp) extInp.required = false;
		moTkk2HideExtSuggest();
	} else {
		if (schWrap) schWrap.style.display = 'none';
		if (extWrap) extWrap.style.display = '';
		if (extInp) {
			extInp.required = true;
			extInp.focus();
			moTkk2RenderExtSuggest(extInp.value);
		}
	}
}
function moTkk2HideExtSuggest() {
	var box = document.getElementById('mo-tkk2-ext-suggest');
	if (box) {
		box.style.display = 'none';
		box.innerHTML = '';
	}
	moTkk2ExtActiveIdx = -1;
}
function moTkk2RenderExtSuggest(query) {
	var box = document.getElementById('mo-tkk2-ext-suggest');
	var inp = document.getElementById('mo-tkk2-ext-input');
	if (!box || !inp || !Array.isArray(MO_TKK2_EXT_AGENCIES)) return;
	var q = (query || '').trim().toLowerCase();
	var matches = [];
	for (var i = 0; i < MO_TKK2_EXT_AGENCIES.length; i++) {
		var name = MO_TKK2_EXT_AGENCIES[i];
		if (!q || name.toLowerCase().indexOf(q) !== -1) {
			matches.push(name);
			if (matches.length >= 30) break;
		}
	}
	box.innerHTML = '';
	moTkk2ExtActiveIdx = -1;
	if (!matches.length) {
		box.style.display = 'none';
		return;
	}
	matches.forEach(function(itemName, idx) {
		var btn = document.createElement('button');
		btn.type = 'button';
		btn.className = 'list-group-item list-group-item-action py-1 px-2 small text-start';
		btn.textContent = itemName;
		btn.setAttribute('data-idx', String(idx));
		btn.addEventListener('mousedown', function(ev) {
			ev.preventDefault();
			inp.value = itemName;
			moTkk2HideExtSuggest();
		});
		box.appendChild(btn);
	});
	box.style.display = '';
}
(function() {
	var inp = document.getElementById('mo-tkk2-ext-input');
	var wrap = document.getElementById('mo-src-ext-wrap');
	if (!inp) return;
	inp.addEventListener('focus', function() {
		moTkk2RenderExtSuggest(inp.value);
	});
	inp.addEventListener('input', function() {
		moTkk2RenderExtSuggest(inp.value);
	});
	inp.addEventListener('keydown', function(e) {
		var box = document.getElementById('mo-tkk2-ext-suggest');
		if (!box || box.style.display === 'none') return;
		var items = box.querySelectorAll('.list-group-item');
		if (!items.length) return;
		if (e.key === 'ArrowDown') {
			e.preventDefault();
			moTkk2ExtActiveIdx = (moTkk2ExtActiveIdx + 1) % items.length;
		} else if (e.key === 'ArrowUp') {
			e.preventDefault();
			moTkk2ExtActiveIdx = (moTkk2ExtActiveIdx - 1 + items.length) % items.length;
		} else if (e.key === 'Enter' && moTkk2ExtActiveIdx >= 0 && items[moTkk2ExtActiveIdx]) {
			e.preventDefault();
			inp.value = items[moTkk2ExtActiveIdx].textContent;
			moTkk2HideExtSuggest();
			return;
		} else if (e.key === 'Escape') {
			moTkk2HideExtSuggest();
			return;
		} else {
			return;
		}
		for (var i = 0; i < items.length; i++) {
			items[i].classList.toggle('active', i === moTkk2ExtActiveIdx);
		}
		if (items[moTkk2ExtActiveIdx]) {
			items[moTkk2ExtActiveIdx].scrollIntoView({ block: 'nearest' });
		}
	});
	document.addEventListener('click', function(e) {
		if (wrap && !wrap.contains(e.target)) {
			moTkk2HideExtSuggest();
		}
	});
})();
function moTkk2PickSchool(r) {
	document.querySelectorAll('.mo-sch-label').forEach(function(lbl) {
		lbl.classList.remove('border-primary', 'bg-primary', 'bg-opacity-10');
		lbl.classList.add('bg-light');
	});
	var lbl = r.closest('.mo-sch-label');
	if (lbl && r.checked) {
		lbl.classList.remove('bg-light');
		lbl.classList.add('border-primary', 'bg-primary', 'bg-opacity-10');
	}
	var badge = document.getElementById('mo-tkk2-sch-selected');
	if (badge && r.checked) {
		badge.textContent = '✓ ' + (r.getAttribute('data-label') || '');
		badge.className = 'badge bg-primary text-white';
	}
}
function moTkk2FilterSchools(q) {
	var term = (q || '').trim().toLowerCase();
	document.querySelectorAll('.mo-sch-group').forEach(function(grp) {
		var visible = 0;
		grp.querySelectorAll('.mo-sch-item').forEach(function(item) {
			var name = item.getAttribute('data-name') || '';
			var show = !term || name.indexOf(term) !== -1;
			item.style.display = show ? '' : 'none';
			if (show) visible++;
		});
		grp.style.display = visible > 0 ? '' : 'none';
	});
}
function moTkk2SelectGroup(chk, num) {
	var all = document.querySelectorAll('.mo-send-chk');
	for (var i = 0; i < all.length; i++) {
		if (all[i] !== chk) all[i].checked = false;
		var p = all[i].closest('.mo-tkk2-pill');
		if (p) p.classList.toggle('is-active', all[i].checked);
	}
	var ids = ['group1', 'group2', 'group3', 'group4'];
	for (var g = 0; g < ids.length; g++) {
		var box = document.getElementById(ids[g]);
		if (!box) continue;
		var show = chk.checked && (ids[g] === 'group' + num);
		box.style.display = show ? '' : 'none';
		var radios = box.querySelectorAll('input[type="radio"]');
		if (!show) {
			for (var r = 0; r < radios.length; r++) {
				radios[r].checked = false;
				var it = radios[r].closest('.mo-tkk2-person');
				if (it) it.classList.remove('is-selected');
			}
		} else if (radios.length === 1) {
			radios[0].checked = true;
			var s = radios[0].closest('.mo-tkk2-person');
			if (s) s.classList.add('is-selected');
		}
	}
}
function moTkk2PersonHighlight(r) {
	var all = document.querySelectorAll('.mo-tkk2-person');
	for (var i = 0; i < all.length; i++) all[i].classList.remove('is-selected');
	var it = r.closest('.mo-tkk2-person');
	if (it && r.checked) it.classList.add('is-selected');
}
function moTkk2AddValidate() {
	if (document.myform.TABAIN && !document.myform.TABAIN.readOnly) {
		document.myform.TABAIN.value = moTkk2ThaiToArabicDigits(document.myform.TABAIN.value);
	}
	if (!document.myform.TABAIN.value.trim()) { alert('กรุณาใส่เลขที่หนังสือ หรือติ๊ก "ไม่มีเลข"'); document.myform.TABAIN.focus(); return false; }
	if (!document.myform.DATE.value.trim()) { alert('กรุณากรอกวันเดือนปี'); document.myform.DATE.focus(); return false; }
	if (!document.myform.TOPIC.value.trim()) { alert('กรุณาใส่ชื่อเรื่อง'); document.myform.TOPIC.focus(); return false; }
	var srcInt = document.getElementById('mo-src-int');
	if (srcInt && srcInt.checked) {
		if (!document.querySelector('input[name="SCHOOL_ID"]:checked')) {
			alert('กรุณาเลือกโรงเรียนในสังกัด');
			var schSearch = document.getElementById('mo-tkk2-sch-search');
			if (schSearch) schSearch.focus();
			return false;
		}
	} else {
		var extInp = document.getElementById('mo-tkk2-ext-input');
		if (!extInp || !extInp.value.trim()) { alert('กรุณาระบุชื่อหน่วยงานนอกระบบ'); if (extInp) extInp.focus(); return false; }
	}
	if (!document.querySelector('input[name="CATEGORY"]:checked')) { alert('กรุณาเลือกกลุ่มงานหรือผู้รับนำส่ง'); return false; }
	return true;
}

(function () {
	var form = document.getElementById('myform');
	if (!form) return;
	var isSubmitting = false;

	form.addEventListener('submit', function (e) {
		if (isSubmitting) {
			e.preventDefault();
			return;
		}
		if (!moTkk2AddValidate()) {
			e.preventDefault();
			return;
		}

		var secChecked = document.querySelector('input[name="SECRET_LEVEL"]:checked');
		var isSecret = secChecked && secChecked.value !== 'ไม่ลับ';
		var fileInput = form.querySelector('input[name="files1"]');
		var file = (fileInput && fileInput.files && fileInput.files[0]) ? fileInput.files[0] : null;
		var isPdf = file && (/\.pdf$/i.test(file.name) || file.type === 'application/pdf');

		if (isSecret || !isPdf || typeof window.moRegisterAndStampForm !== 'function' || typeof window.PDFLib === 'undefined') {
			isSubmitting = true;
			return;
		}

		e.preventDefault();
		isSubmitting = true;

		var btn = document.getElementById('btn_submit_tkk2');
		var recoveryEl = document.getElementById('mo-stamp-recovery');
		var origText = btn ? btn.textContent : '💾 บันทึกเอกสาร';
		if (recoveryEl) {
			recoveryEl.classList.add('d-none');
			recoveryEl.innerHTML = '';
		}
		if (btn) {
			btn.disabled = true;
			btn.textContent = '⏳ กำลังบันทึกและออกเลขทะเบียนรับ...';
		}

		var stampPngUrl = 'laysen/Received%20stamp.png?v=<?= @filemtime('laysen/Received stamp.png') ?: 1; ?>';

		window.moRegisterAndStampForm({
			form: form,
			file: file,
			stampPngUrl: stampPngUrl,
			applyStampUrl: 'modules/tkk2/apply_stamp.php',
			onStage: function (stage, regData) {
				if (!btn) return;
				if (stage === 'registering') {
					btn.textContent = '⏳ กำลังบันทึกและออกเลขทะเบียนรับ...';
				} else if (stage === 'stamping') {
					btn.textContent = '⏳ กำลังประทับตราเลขรับที่ ' + (regData && regData.idtabain ? regData.idtabain : '') + ' ลง PDF...';
				} else if (stage === 'uploading_stamp') {
					btn.textContent = '⏳ กำลังอัปโหลดไฟล์ประทับตรา...';
				} else if (stage === 'retrying') {
					btn.textContent = '⏳ กำลังลองส่งไฟล์ประทับตราอีกครั้ง...';
				}
			},
			onError: function (msg, extra) {
				isSubmitting = false;
				if (btn) {
					btn.disabled = false;
					btn.textContent = origText;
				}
				alert(msg || 'ไม่สามารถบันทึกข้อมูลได้ กรุณาลองใหม่อีกครั้ง');
				if (extra && extra.expired) {
					window.location.href = 'index.php?expired=1';
				}
			},
			onComplete: function (regData) {
				if (btn) {
					btn.textContent = '✅ บันทึกสำเร็จ (เลขรับที่ ' + (regData.idtabain || '') + ')';
				}
				var targetUrl = (regData && regData.redirect_url)
					? regData.redirect_url
					: ('?name=tkk2&file=index5&op=tkk2_add&id=' + encodeURIComponent(regData.doc_id || '') + '&idtabain=' + encodeURIComponent(regData.idtabain || ''));
				window.location.href = targetUrl;
			},
			onStampFailed: function (regData, errInfo, retryFn) {
				if (btn) {
					btn.disabled = true;
					btn.textContent = '✅ บันทึกเลขรับที่ ' + (regData && regData.idtabain ? regData.idtabain : '') + ' แล้ว (รอประทับตรา)';
				}
				if (!recoveryEl) {
					var fallbackUrl = (regData && regData.redirect_url) ? regData.redirect_url : '?name=tkk2&file=index5&op=tkk2_add';
					alert('บันทึกเลขทะเบียนรับที่ ' + (regData.idtabain || '') + ' แล้ว แต่ประทับตรา PDF ไม่สำเร็จ: ' + (errInfo && errInfo.message ? errInfo.message : ''));
					window.location.href = fallbackUrl;
					return;
				}
				recoveryEl.innerHTML = '';
				var titleDiv = document.createElement('div');
				titleDiv.className = 'fw-semibold mb-2';
				titleDiv.textContent = '⚠️ บันทึกหนังสือเลขทะเบียนรับที่ ' + (regData && regData.idtabain ? regData.idtabain : '-') + ' เรียบร้อยแล้ว แต่ขั้นตอนประทับตรา PDF ขัดข้อง: ' + (errInfo && errInfo.message ? errInfo.message : 'ไม่ทราบสาเหตุ');
				recoveryEl.appendChild(titleDiv);

				var btnRow = document.createElement('div');
				btnRow.className = 'd-flex flex-wrap gap-2';
				if (typeof retryFn === 'function') {
					var retryBtn = document.createElement('button');
					retryBtn.type = 'button';
					retryBtn.className = 'btn btn-primary btn-sm fw-semibold';
					retryBtn.textContent = '🔄 ลองประทับตราและอัปโหลดอีกครั้ง';
					retryBtn.addEventListener('click', function () {
						recoveryEl.classList.add('d-none');
						retryFn();
					});
					btnRow.appendChild(retryBtn);
				}
				var contBtn = document.createElement('button');
				contBtn.type = 'button';
				contBtn.className = 'btn btn-outline-secondary btn-sm';
				contBtn.textContent = 'ดำเนินการต่อโดยไม่ประทับตรา →';
				contBtn.addEventListener('click', function () {
					window.location.href = (regData && regData.redirect_url) ? regData.redirect_url : '?name=tkk2&file=index5&op=tkk2_add';
				});
				btnRow.appendChild(contBtn);
				recoveryEl.appendChild(btnRow);
				recoveryEl.classList.remove('d-none');
				try { recoveryEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); } catch (e) {}
			}
		});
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
