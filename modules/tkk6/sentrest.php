<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

$op     = trim((string)($_GET['op'] ?? ''));
$action = trim((string)($_GET['action'] ?? ''));
$doc_id = intval($_GET['id'] ?? 0);
$ProcessOutput = '';

if ($op === 'tkk6_edit' && $action === 'edit') {
	if (CheckLevelUser($_SESSION['user_user'], $op)) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		if (function_exists('mo_ensure_la_school_column')) {
			mo_ensure_la_school_column($db);
		}
		$u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
		$res_u = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$u_esc}' LIMIT 1");
		$arr_u = $res_u ? ($db->fetch($res_u) ?: array()) : array();
		if (function_exists('mo_tkk6_merge_auth_role_flags')) {
			$arr_u = mo_tkk6_merge_auth_role_flags($arr_u);
		}

		$res_t = $db->select_query("SELECT * FROM " . TB_TKK6 . " WHERE id='{$doc_id}' LIMIT 1");
		$arr_t = $res_t ? ($db->fetch($res_t) ?: array()) : array();
		$owner_post_id = intval($arr_t['cat'] ?? 0);
		$owner_post_u = $owner_post_id > 0
			? ($db->fetch($db->select_query("SELECT * FROM " . TB_user . " WHERE id='{$owner_post_id}' LIMIT 1")) ?: array())
			: array();
		$db->closedb();

		$post_owner_is_school_dir = ((string)($arr_t['category'] ?? '') === 'LA_SCH') || (function_exists('mo_is_school_director_user')
			? mo_is_school_director_user($owner_post_u)
			: (intval($owner_post_u['status'] ?? 0) === 4 || (string)($owner_post_u['level'] ?? '') === '3'));
		if (empty($_SESSION['admin_user'])) {
			$can_handle_la = $post_owner_is_school_dir
				? (function_exists('mo_is_school_leave_officer') ? mo_is_school_leave_officer($arr_u) : ((string)($arr_u['la_school'] ?? '') === '22' || (string)($arr_u['work'] ?? '') === '22'))
				: (function_exists('mo_is_office_leave_officer') ? mo_is_office_leave_officer($arr_u) : ((string)($arr_u['la'] ?? '') === '10' || (string)($arr_u['work'] ?? '') === '10'));
			if (!$can_handle_la) {
				$deny_msg = $post_owner_is_school_dir
					? 'ไม่มีสิทธิ์ดำเนินการ — เฉพาะเจ้าหน้าที่รับเรื่องลา (ผู้บริหารสถานศึกษา) เท่านั้น'
					: 'ไม่มีสิทธิ์ดำเนินการ — เฉพาะเจ้าหน้าที่รับเรื่องลา (เจ้าหน้าที่สำนักงาน) เท่านั้น';
				echo '<div class="container py-5 text-center"><div class="alert alert-danger">' . htmlspecialchars($deny_msg, ENT_QUOTES, 'UTF-8') . '</div><a href="javascript:history.back()" class="btn btn-outline-secondary">ย้อนกลับ</a></div>';
				exit();
			}
		}

		$FILES     = $_FILES['filesw'] ?? null;
		$post_cat  = trim((string)($_POST['CATEGORY'] ?? ''));
		$post_c1   = trim((string)($_POST['COMMENT1'] ?? ''));
		$post_yr   = trim((string)($_POST['YEARLA'] ?? ($arr_t['yearla'] ?? '')));
		$route_tgt = trim((string)($_POST['ROUTE_TARGET'] ?? ''));
		if ($route_tgt !== '' && strpos($route_tgt, ':') !== false) {
			list($rt_c1, $rt_cat) = explode(':', $route_tgt, 2);
			$rt_c1  = trim($rt_c1);
			$rt_cat = trim($rt_cat);
			if (in_array($rt_c1, array('6', '8', '10'), true) && $rt_cat !== '') {
				$post_c1  = $rt_c1;
				$post_cat = $rt_cat;
			}
		}
		if ($post_c1 === '4') {
			$post_cat = $post_owner_is_school_dir ? 'LA_SCH' : 'LA_POOL';
		}
		if ($doc_id <= 0 || $post_cat === '' || $post_c1 === '' || $post_yr === '') {
			echo "<script language='javascript'>alert('กรุณากรอกข้อมูลและเลือกผู้รับให้ครบถ้วน');history.back();</script>";
			exit();
		}

		if (!empty($FILES['tmp_name'])) {
			if (!empty($arr_t['full_text'])) {
				@unlink("tkk6/" . $arr_t['full_text']);
			}
			if (!@copy($FILES['tmp_name'], "tkk6/" . TIMESTAMP . "_" . $FILES['name'])) {
				print "<center><font color='red'>เกิดความผิดพลาด ไม่สามารถ UpLoad ไฟล์ " . htmlspecialchars((string)$FILES['name'], ENT_QUOTES, 'UTF-8') . " ได้</font></center><br>";
			}
		}

		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$db->update_db(TB_TKK6, array(
			"category"       => $post_cat,
			"yearla"         => $post_yr,
			"comment1"       => htmlspecialchars($post_c1, ENT_QUOTES, 'UTF-8'),
			"laysen2"        => (string)intval($_POST['LAYSEN2'] ?? ($arr_u['id'] ?? 0)),
			"namecom"        => htmlspecialchars((string)($arr_u['category_name'] ?? ''), ENT_QUOTES, 'UTF-8'),
			"update_date"    => "" . TIMESTAMP . "",
			"enable_comment" => "1",
		), " id='{$doc_id}' ");
		$db->closedb();

		$next_url = '?name=tkk6&op=tkk6_read&category=' . intval($arr_u['id'] ?? 0);
		$done_msg = 'บันทึกเสนอใบลาพักผ่อนเรียบร้อยแล้ว';
		if ($post_c1 === '6') {
			$done_msg = 'บันทึกเสนอผู้อำนวยการกลุ่มเรียบร้อยแล้ว';
		} elseif ($post_c1 === '8') {
			$done_msg = 'บันทึกเสนอรองผู้อำนวยการเรียบร้อยแล้ว';
		} elseif ($post_c1 === '10') {
			$done_msg = 'บันทึกเสนอผู้อำนวยการสำนักงานเรียบร้อยแล้ว';
		}
		if (function_exists('mo_ui_result_card')) {
			mo_ui_result_card($done_msg, $next_url, 'success', 1);
		} else {
			$ProcessOutput .= "<BR><BR><CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"><BR><BR>";
			$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>" . htmlspecialchars($done_msg, ENT_QUOTES, 'UTF-8') . "</B></FONT><BR><BR>";
			$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=" . htmlspecialchars($next_url, ENT_QUOTES, 'UTF-8') . "\"></CENTER><BR><BR>";
			echo $ProcessOutput;
		}
	} else {
		echo $PermissionFalse;
	}
} elseif ($op === 'tkk6_edit') {
	if (CheckLevelUser($_SESSION['user_user'], $op)) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		if (function_exists('mo_ensure_la_school_column')) {
			mo_ensure_la_school_column($db);
		}
		$u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
		$res_cu = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$u_esc}' LIMIT 1");
		$current_user = $res_cu ? ($db->fetch($res_cu) ?: array()) : array();
		if (function_exists('mo_tkk6_merge_auth_role_flags')) {
			$current_user = mo_tkk6_merge_auth_role_flags($current_user);
		}

		$res_yl = $db->select_query("SELECT * FROM " . TB_YEARLA_CAT . " ORDER BY id DESC LIMIT 1");
		$arr_yl = $res_yl ? $db->fetch($res_yl) : false;
		$yearla_val = trim((string)($arr_yl['name'] ?? ''));

		$res_t = $db->select_query("SELECT * FROM " . TB_TKK6 . " WHERE id='{$doc_id}' LIMIT 1");
		$arr_tkk6 = $res_t ? $db->fetch($res_t) : false;

		if (!$arr_tkk6 || empty($arr_tkk6['id'])) {
			$db->closedb();
			echo "<BR><BR><BR><BR><CENTER><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\"><BR><BR><B>ไม่มีเรื่อง</B></CENTER><BR><BR><BR><BR>";
		} else {
			@mysql_query("UPDATE " . TB_TKK6 . " SET pageview = pageview+1 WHERE id = '{$doc_id}'");

			$applicant_id = intval($arr_tkk6['cat'] ?? 0);
			$res_app = $applicant_id > 0 ? $db->select_query("SELECT * FROM " . TB_user . " WHERE id='{$applicant_id}' LIMIT 1") : false;
			$applicant_user = $res_app ? ($db->fetch($res_app) ?: array()) : array();

			$owner_is_school_dir = ((string)($arr_tkk6['category'] ?? '') === 'LA_SCH') || (function_exists('mo_is_school_director_user')
				? mo_is_school_director_user($applicant_user)
				: (intval($applicant_user['status'] ?? 0) === 4 || (string)($applicant_user['level'] ?? '') === '3'));
			if (empty($_SESSION['admin_user'])) {
				$can_handle_la = $owner_is_school_dir
					? (function_exists('mo_is_school_leave_officer') ? mo_is_school_leave_officer($current_user) : ((string)($current_user['la_school'] ?? '') === '22' || (string)($current_user['work'] ?? '') === '22'))
					: (function_exists('mo_is_office_leave_officer') ? mo_is_office_leave_officer($current_user) : ((string)($current_user['la'] ?? '') === '10' || (string)($current_user['work'] ?? '') === '10'));
				if (!$can_handle_la) {
					$db->closedb();
					$deny_msg = $owner_is_school_dir
						? 'ไม่มีสิทธิ์ดำเนินการ — เฉพาะเจ้าหน้าที่รับเรื่องลา (ผู้บริหารสถานศึกษา) เท่านั้น'
						: 'ไม่มีสิทธิ์ดำเนินการ — เฉพาะเจ้าหน้าที่รับเรื่องลา (เจ้าหน้าที่สำนักงาน) เท่านั้น';
					echo '<div class="container py-5 text-center"><div class="alert alert-danger">' . htmlspecialchars($deny_msg, ENT_QUOTES, 'UTF-8') . '</div><a href="javascript:history.back()" class="btn btn-outline-secondary">ย้อนกลับ</a></div>';
					return;
				}
			}

			if (!empty($arr_tkk6['yearla'])) {
				$yearla_val = trim((string)$arr_tkk6['yearla']);
			}
			if ($yearla_val === '') {
				$yearla_val = (string)(intval(date('Y')) + 543);
			}
			$uid_sql = intval($applicant_user['id'] ?? $applicant_id);
			$yl_esc  = mysql_real_escape_string($yearla_val);
			$la_esc  = mysql_real_escape_string((string)($arr_tkk6['la'] ?? 'พักผ่อน'));

			$res_cat = $db->select_query("SELECT * FROM " . TB_TKK6_CAT . " WHERE cat='{$applicant_id}' AND yearla='{$yl_esc}' LIMIT 1");
			$arr_category = $res_cat ? $db->fetch($res_cat) : false;

			$q7 = @mysql_query("SELECT COALESCE(SUM(numpoi),0) AS tt7 FROM web_tkk6 WHERE cat='{$uid_sql}' AND yearla='{$yl_esc}' AND la='{$la_esc}' AND id<'{$doc_id}' AND comment1='อนุญาต'");
			$r7 = $q7 ? mysql_fetch_array($q7) : false;
			$q8 = @mysql_query("SELECT COALESCE(numpoi,0) AS tt8 FROM web_tkk6 WHERE cat='{$uid_sql}' AND yearla='{$yl_esc}' AND la='{$la_esc}' AND id='{$doc_id}'");
			$r8 = $q8 ? mysql_fetch_array($q8) : false;
			$review_stats = array(
				'rest'  => (float)($r7['tt7'] ?? 0),
				'rest1' => (float)($r8['tt8'] ?? ($arr_tkk6['numpoi'] ?? 0)),
			);

			$checker_id = intval($arr_tkk6['laysen2'] ?? 0);
			$res_chk = $checker_id > 0 ? $db->select_query("SELECT * FROM " . TB_user . " WHERE id='{$checker_id}' LIMIT 1") : false;
			$checker_user = $res_chk ? $db->fetch($res_chk) : false;

			$delegate_id = intval($arr_tkk6['reason'] ?? 0);
			$res_del = $delegate_id > 0 ? $db->select_query("SELECT * FROM " . TB_user . " WHERE id='{$delegate_id}' LIMIT 1") : false;
			$delegate_user = $res_del ? $db->fetch($res_del) : false;

			$review_comments = array();
			if (!empty($arr_tkk6['enable_comment'])) {
				$res_c = $db->select_query("SELECT * FROM " . TB_TKK6_COMMENT . " WHERE tkk6_id='{$doc_id}' ORDER BY id ASC");
				while ($res_c && ($cmt_row = $db->fetch($res_c))) {
					$c_uid = intval($cmt_row['laysen1'] ?? 0);
					$c_user = false;
					if ($c_uid > 0) {
						$res_cu2 = $db->select_query("SELECT * FROM " . TB_user . " WHERE id='{$c_uid}' LIMIT 1");
						$c_user = $res_cu2 ? $db->fetch($res_cu2) : false;
					}
					$cmt_row['_actor'] = mo_comment_actor_info('web_tkk6_comment', $cmt_row, $c_user);
					$review_comments[] = $cmt_row;
				}
			}

			// เส้นทางเสนอต่อตามสถานะผู้ขอลา (เหมือน sentturagan.php)
			$owner_is_gd   = ((string)($applicant_user['odgroup'] ?? '') === '4' || (string)($applicant_user['work'] ?? '') === '4');
			$owner_is_exec = in_array((string)($applicant_user['work'] ?? ''), array('2', '3'), true);
			$owner_wg      = trim((string)($applicant_user['working'] ?? ''));
			$owner_status  = (string)($applicant_user['status'] ?? '');
			$user_ord_sql  = function_exists('mo_user_order_sql') ? mo_user_order_sql('', true) : 'id ASC';

			$same_gds  = array();
			$other_gds = array();
			$dirs_list = array();
			$deps_list = array();

			if (!$owner_is_gd && !$owner_is_exec && $owner_status === '1' && $owner_wg !== '' && $owner_wg !== '0') {
				$wg_e = mysql_real_escape_string($owner_wg);
				$q_gd = $db->select_query("SELECT id, category_name FROM " . TB_user . " WHERE working='{$wg_e}' AND (odgroup='4' OR work='4') AND status='1' AND id!='{$applicant_id}' ORDER BY " . $user_ord_sql);
				while ($q_gd && ($r_gd = $db->fetch($q_gd))) $same_gds[] = $r_gd;
			}
			$route_to_gd = !empty($same_gds);
			if ($route_to_gd) {
				$same_ids = array_map(function ($x) { return intval($x['id']); }, $same_gds);
				$q_ogd = $db->select_query("SELECT id, category_name FROM " . TB_user . " WHERE (odgroup='4' OR work='4') AND status='1' AND id!='{$applicant_id}' ORDER BY working ASC, " . $user_ord_sql);
				while ($q_ogd && ($r_ogd = $db->fetch($q_ogd))) {
					if (!in_array(intval($r_ogd['id']), $same_ids, true)) $other_gds[] = $r_ogd;
				}
			} else {
				$q_dr = $db->select_query("SELECT id, category_name, work, odpr FROM " . TB_user . " WHERE ((work='2' AND status='1') OR (odpr='D2' AND status='1')) AND id!='{$applicant_id}' ORDER BY work ASC, " . $user_ord_sql);
				while ($q_dr && ($r_dr = $db->fetch($q_dr))) $dirs_list[] = $r_dr;
				$q_dp = $db->select_query("SELECT id, category_name FROM " . TB_user . " WHERE work='3' AND status='1' AND id!='{$applicant_id}' ORDER BY " . $user_ord_sql);
				while ($q_dp && ($r_dp = $db->fetch($q_dp))) $deps_list[] = $r_dp;
			}
			$db->closedb();

			$be_now = intval(date('Y')) + 543;
			ob_start();
			?>
			<script type="text/javascript">
			function checkregis() {
				var yr = document.getElementById('YEARLA');
				if (yr && !yr.value) { alert('กรุณาเลือกปีงบประมาณ'); yr.focus(); return false; }
				var gd = document.getElementById('mo-rest-gd-select');
				if (gd && !gd.value) { alert('กรุณาเลือกผู้อำนวยการกลุ่ม'); gd.focus(); return false; }
				var rt = document.getElementById('mo-rest-route-target');
				if (rt && !rt.value) { alert('กรุณาเลือกเสนอ ผอ.สำนักงาน / รอง ผอ. / รักษาการ'); rt.focus(); return false; }
				return true;
			}
			</script>
			<form name="myform" method="post" action="?name=tkk6&amp;file=sentrest&amp;op=tkk6_edit&amp;action=edit&amp;id=<?= $doc_id; ?>" enctype="multipart/form-data" onsubmit="return checkregis()">
				<input type="hidden" name="LAYSEN2" value="<?= intval($current_user['id'] ?? 0); ?>">
				<div class="tkk6-action-card">
					<div class="tkk6-action-title text-danger">
						<?php if ($route_to_gd): ?>
							สำหรับเจ้าหน้าที่วันลา — เสนอผู้อำนวยการกลุ่ม
						<?php elseif ($owner_is_school_dir): ?>
							สำหรับเจ้าหน้าที่รับเรื่องลา (ผู้บริหารสถานศึกษา) — เสนอผู้บริหาร (ผอ.สำนักงาน / รอง ผอ. / รักษาการ)
						<?php else: ?>
							สำหรับเจ้าหน้าที่วันลา — เสนอผู้บริหาร (ผอ.สำนักงาน / รอง ผอ. / รักษาการ)
						<?php endif; ?>
					</div>

					<div class="mb-3">
						<label for="YEARLA" class="form-label fw-semibold mb-1">ปีงบประมาณ <span class="text-danger">*</span></label>
						<select name="YEARLA" id="YEARLA" class="form-select" required>
							<?php for ($i = 0; $i < 2; $i++): $yv = (string)($be_now + $i); ?>
								<option value="<?= $yv; ?>" <?= ($yearla_val === $yv) ? 'selected' : ''; ?>><?= $yv; ?></option>
							<?php endfor; ?>
						</select>
					</div>

					<?php if ($route_to_gd): ?>
						<input type="hidden" name="COMMENT1" value="6">
						<div class="mb-3">
							<label for="mo-rest-gd-select" class="form-label fw-semibold mb-1">ส่งไปยังผู้อำนวยการกลุ่ม <span class="text-danger">*</span></label>
							<select name="CATEGORY" id="mo-rest-gd-select" class="form-select" required>
								<optgroup label="ผู้อำนวยการกลุ่มงานของผู้ขอลา">
									<?php foreach ($same_gds as $idx => $gd): ?>
										<option value="<?= intval($gd['id']); ?>" <?= $idx === 0 ? 'selected' : ''; ?>><?= htmlspecialchars(trim((string)$gd['category_name']), ENT_QUOTES, 'UTF-8'); ?></option>
									<?php endforeach; ?>
								</optgroup>
								<?php if (!empty($other_gds)): ?>
								<optgroup label="ผู้อำนวยการกลุ่มอื่น (กรณีรักษาการ/ปฏิบัติหน้าที่แทน)">
									<?php foreach ($other_gds as $agd): ?>
										<option value="<?= intval($agd['id']); ?>"><?= htmlspecialchars(trim((string)$agd['category_name']), ENT_QUOTES, 'UTF-8'); ?></option>
									<?php endforeach; ?>
								</optgroup>
								<?php endif; ?>
							</select>
						</div>
					<?php else: ?>
						<div class="mb-3">
							<label for="mo-rest-route-target" class="form-label fw-semibold mb-1">เลือกเสนอ ผอ.สำนักงาน / รอง ผอ. / รักษาการ <span class="text-danger">*</span></label>
							<select name="ROUTE_TARGET" id="mo-rest-route-target" class="form-select" required>
								<option value="">-- เลือกผู้รับเพื่อเสนอพิจารณา --</option>
								<?php if (!empty($dirs_list)): ?>
								<optgroup label="ผู้อำนวยการสำนักงาน / รักษาการ">
									<?php foreach ($dirs_list as $dr):
										$is_act = ((string)($dr['work'] ?? '') !== '2' && (string)($dr['odpr'] ?? '') === 'D2');
										$dr_prefix = $is_act ? 'รักษาการ ผอ.สำนักงาน' : 'ผอ.สำนักงาน';
									?>
										<option value="10:<?= intval($dr['id']); ?>"><?= $dr_prefix; ?> — <?= htmlspecialchars(trim((string)$dr['category_name']), ENT_QUOTES, 'UTF-8'); ?></option>
									<?php endforeach; ?>
								</optgroup>
								<?php endif; ?>
								<?php if (!empty($deps_list)): ?>
								<optgroup label="รองผู้อำนวยการสำนักงาน">
									<?php foreach ($deps_list as $dp): ?>
										<option value="8:<?= intval($dp['id']); ?>">รอง ผอ. — <?= htmlspecialchars(trim((string)$dp['category_name']), ENT_QUOTES, 'UTF-8'); ?></option>
									<?php endforeach; ?>
								</optgroup>
								<?php endif; ?>
							</select>
						</div>
					<?php endif; ?>

					<div class="text-center pt-2">
						<button type="submit" name="submit" class="btn btn-primary px-4 fw-semibold">
							<?= $route_to_gd ? 'บันทึกเสนอ ผอ.กลุ่ม' : 'บันทึกเสนอผู้บริหาร' ?>
						</button>
					</div>
				</div>
			</form>
			<?php
			$review_action_html = ob_get_clean();

			$review_mode       = 'rest';
			$review_doc_id     = $doc_id;
			$review_tkk6       = $arr_tkk6;
			$review_applicant  = $applicant_user;
			$review_yearla     = $yearla_val;
			$review_category   = $arr_category;
			$review_last_leave = false;
			$review_checker    = $checker_user;
			$review_delegate   = $delegate_user;
			$review_attach_url = !empty($arr_tkk6['full_text']) ? ('data/tkk6/' . $arr_tkk6['full_text']) : '';

			include __DIR__ . '/_leave_review_doc.tpl.php';
		}
	} else {
		echo $PermissionFalse;
	}
} elseif ($op === 'tkk6_del' && $action === 'multidel') {
	if (CheckLevel($_SESSION['user_user'], $op)) {
		foreach ((array)($_POST['list'] ?? array()) as $value) {
			$vid = intval($value);
			$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
			$res_d = $db->select_query("SELECT * FROM " . TB_TKK6 . " WHERE id='{$vid}'");
			$arr_d = $res_d ? $db->fetch($res_d) : array();
			$db->del(TB_TKK6, " id='{$vid}' ");
			if (!empty($arr_d['post_date'])) {
				@unlink("tkk6data/" . $arr_d['post_date'] . ".txt");
				@unlink("tkk6icon/" . $arr_d['post_date'] . ".jpg");
			}
			if (!empty($arr_d['full_text'])) @unlink("tkk6/" . $arr_d['full_text']);
			$db->closedb();
		}
		echo "<BR><BR><CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR><FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR><A HREF=\"?name=user&file=tkk6\"><B>กลับหน้า จัดการ</B></A></CENTER><BR><BR>";
	} else {
		echo $PermissionFalse;
	}
} elseif ($op === 'tkk6_del') {
	if (CheckLevel($_SESSION['user_user'], $op)) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$res_d = $db->select_query("SELECT * FROM " . TB_TKK6 . " WHERE id='{$doc_id}'");
		$arr_d = $res_d ? $db->fetch($res_d) : array();
		$db->del(TB_TKK6, " id='{$doc_id}' ");
		if (!empty($arr_d['post_date'])) {
			@unlink("tkk6data/" . $arr_d['post_date'] . ".txt");
			@unlink("tkk6icon/" . $arr_d['post_date'] . ".jpg");
		}
		if (!empty($arr_d['full_text'])) @unlink("tkk6/" . $arr_d['full_text']);
		$db->closedb();
		echo "<BR><BR><CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR><FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR><A HREF=\"?name=admin&file=tkk6\"><B>กลับหน้า จัดการขุมความรู้</B></A></CENTER><BR><BR>";
	} else {
		echo $PermissionFalse;
	}
}
?>
