<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
require_once __DIR__ . '/holiday_helper.php';

$op     = trim((string)($_GET['op'] ?? ''));
$action = trim((string)($_GET['action'] ?? ''));
$rec_id = intval($_GET['id'] ?? 0);

if ($op === 'tkk6_edit' && $action === 'edit') {
	if (CheckLevelUser($_SESSION['user_user'], $op)) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		if (function_exists('mo_ensure_la_school_column')) {
			mo_ensure_la_school_column($db);
		}
		$u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
		$cur_u = $db->fetch($db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$u_esc}' LIMIT 1")) ?: array();
		if (function_exists('mo_tkk6_merge_auth_role_flags')) {
			$cur_u = mo_tkk6_merge_auth_role_flags($cur_u);
		}
		$old_row = $db->fetch($db->select_query("SELECT * FROM " . TB_TKK6 . " WHERE id='{$rec_id}' LIMIT 1")) ?: array();
		$owner_post_id = intval($old_row['cat'] ?? 0);
		$owner_post_u = $owner_post_id > 0
			? ($db->fetch($db->select_query("SELECT * FROM " . TB_user . " WHERE id='{$owner_post_id}' LIMIT 1")) ?: array())
			: array();
		$post_owner_is_school_dir = ((string)($old_row['category'] ?? '') === 'LA_SCH') || (function_exists('mo_is_school_director_user')
			? mo_is_school_director_user($owner_post_u)
			: (intval($owner_post_u['status'] ?? 0) === 4 || (string)($owner_post_u['level'] ?? '') === '3'));
		$was_la_officer_step = ((string)($old_row['comment1'] ?? '') === '3');
		if ($was_la_officer_step && empty($_SESSION['admin_user'])) {
			$can_handle_la = $post_owner_is_school_dir
				? (function_exists('mo_is_school_leave_officer') ? mo_is_school_leave_officer($cur_u) : ((string)($cur_u['la_school'] ?? '') === '22' || (string)($cur_u['work'] ?? '') === '22'))
				: (function_exists('mo_is_office_leave_officer') ? mo_is_office_leave_officer($cur_u) : ((string)($cur_u['la'] ?? '') === '10' || (string)($cur_u['work'] ?? '') === '10'));
			if (!$can_handle_la) {
				$db->closedb();
				$deny_msg = $post_owner_is_school_dir
					? 'ไม่มีสิทธิ์ดำเนินการ — เฉพาะเจ้าหน้าที่รับเรื่องลา (ผู้บริหารสถานศึกษา) เท่านั้น'
					: 'ไม่มีสิทธิ์ดำเนินการ — เฉพาะเจ้าหน้าที่รับเรื่องลา (เจ้าหน้าที่สำนักงาน) เท่านั้น';
				echo '<div class="container py-5 text-center"><div class="alert alert-danger">' . htmlspecialchars($deny_msg, ENT_QUOTES, 'UTF-8') . '</div><a href="javascript:history.back()" class="btn btn-outline-secondary">ย้อนกลับ</a></div>';
				exit();
			}
		}

		$comm_val = trim((string)($_POST['COMMENT1'] ?? '3'));
		$cat_val  = trim((string)($_POST['CATEGORY'] ?? ''));
		$route_target = trim((string)($_POST['ROUTE_TARGET'] ?? ''));
		if ($route_target !== '' && strpos($route_target, ':') !== false) {
			list($rt_comm, $rt_cat) = explode(':', $route_target, 2);
			$rt_comm = trim($rt_comm);
			$rt_cat  = trim($rt_cat);
			if (in_array($rt_comm, array('5', '7', '9'), true) && $rt_cat !== '') {
				$comm_val = $rt_comm;
				$cat_val  = $rt_cat;
			}
		}
		$yr_val = trim((string)($_POST['YEARLA'] ?? ($old_row['yearla'] ?? '')));
		if ($comm_val === '3') {
			$cat_val = $post_owner_is_school_dir ? 'LA_SCH' : 'LA_POOL';
		}

		if ($rec_id <= 0 || $cat_val === '' || $yr_val === '') {
			$db->closedb();
			echo "<script>alert('กรุณากรอกข้อมูลและเลือกผู้รับให้ครบถ้วน');history.back();</script>";
			exit();
		}

		$update_data = array(
			'category'       => $cat_val,
			'yearla'         => $yr_val,
			'comment1'       => $comm_val,
			'laysen2'        => (string)intval($cur_u['id'] ?? ($_POST['LAYSEN2'] ?? 0)),
			'namecom'        => (string)($cur_u['category_name'] ?? ''),
			'update_date'    => (string)TIMESTAMP,
			'enable_comment' => '1',
		);
		if (!$was_la_officer_step) {
			$update_data['numpoi'] = trim((string)($_POST['NUMPOI'] ?? ($old_row['numpoi'] ?? '')));
			$update_data['date1']  = trim((string)($_POST['DATE1'] ?? ($old_row['date1'] ?? '')));
			$update_data['date2']  = trim((string)($_POST['DATE2'] ?? ($old_row['date2'] ?? '')));
		}

		$db->update_db(TB_TKK6, $update_data, " id='{$rec_id}' ");
		$db->closedb();

		$next_url = '?name=tkk6&op=tkk6_read&category=' . intval($cur_u['id'] ?? 0);
		$done_msg = 'บันทึกเสนอใบขออนุญาตลาเรียบร้อยแล้ว';
		if ($comm_val === '3') {
			$done_msg = 'นำส่งเจ้าหน้าที่วันลาเรียบร้อยแล้ว';
		} elseif ($comm_val === '5') {
			$done_msg = 'บันทึกเสนอผู้อำนวยการกลุ่มเรียบร้อยแล้ว';
		} elseif ($comm_val === '7') {
			$done_msg = 'บันทึกเสนอรองผู้อำนวยการเรียบร้อยแล้ว';
		} elseif ($comm_val === '9') {
			$done_msg = 'บันทึกเสนอผู้อำนวยการสำนักงานเรียบร้อยแล้ว';
		}
		if (function_exists('mo_ui_result_card')) {
			mo_ui_result_card($done_msg, $next_url, 'success', 1);
		} else {
			echo '<div class="container py-5 text-center"><div class="alert alert-success">' . htmlspecialchars($done_msg, ENT_QUOTES, 'UTF-8') . '</div><meta http-equiv="refresh" content="1;url=' . htmlspecialchars($next_url, ENT_QUOTES, 'UTF-8') . '"></div>';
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
		$me    = $db->fetch($db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$u_esc}' LIMIT 1")) ?: array();
		if (function_exists('mo_tkk6_merge_auth_role_flags')) {
			$me = mo_tkk6_merge_auth_role_flags($me);
		}
		$tkk6  = $db->fetch($db->select_query("SELECT * FROM " . TB_TKK6 . " WHERE id='{$rec_id}' LIMIT 1")) ?: array();

		if (empty($tkk6)) {
			$db->closedb();
			echo "<BR><BR><BR><BR><CENTER><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\"><BR><BR><B>ไม่พบข้อมูลใบขออนุญาตลาที่ระบุ</B></CENTER><BR><BR><BR><BR>";
		} else {
			@$db->select_query("UPDATE " . TB_TKK6 . " SET pageview = pageview + 1 WHERE id='{$rec_id}'");

			$owner_id = intval($tkk6['cat'] ?? 0);
			$owner_u  = $owner_id > 0
				? ($db->fetch($db->select_query("SELECT * FROM " . TB_user . " WHERE id='{$owner_id}' LIMIT 1")) ?: array())
				: array();

			$yr_row = $db->fetch($db->select_query("SELECT name FROM " . TB_YEARLA_CAT . " ORDER BY id DESC LIMIT 1")) ?: array();
			$yearla = !empty($tkk6['yearla']) ? trim((string)$tkk6['yearla']) : trim((string)($yr_row['name'] ?? (date('Y') + 543)));
			$yearla_esc = mysql_real_escape_string($yearla);
			$la_type    = trim((string)($tkk6['la'] ?? ''));
			$la_word    = preg_replace('/^ลา/u', '', $la_type);

			$last_leave = false;
			if ($owner_id > 0 && $la_type !== '') {
				$la1 = mysql_real_escape_string($la_type);
				$la2 = mysql_real_escape_string($la_word);
				$la3 = mysql_real_escape_string('ลา' . $la_word);
				$res_last = $db->select_query(
					"SELECT date1, date2, numpoi FROM " . TB_TKK6 . " WHERE cat='{$owner_id}' AND yearla='{$yearla_esc}' AND la IN ('{$la1}','{$la2}','{$la3}') AND id < '{$rec_id}' ORDER BY id DESC LIMIT 1"
				);
				$last_leave = $res_last ? $db->fetch($res_last) : false;
			}

			// คำนวณสถิติการลา (หักวันหยุดราชการตาม holiday_helper)
			$holidays_map = mo_tkk6_get_holidays_map($db);
			$cur_working_days = mo_tkk6_calc_effective_days(
				$la_type,
				(string)($tkk6['date1'] ?? ''),
				(string)($tkk6['date2'] ?? ''),
				(float)($tkk6['numpoi'] ?? 0),
				$holidays_map
			);
			$calc_prev = function ($k) use ($db, $owner_id, $yearla_esc, $rec_id, $holidays_map) {
				$k_esc = mysql_real_escape_string($k);
				$q_prev = $db->select_query(
					"SELECT date1, date2, numpoi FROM " . TB_TKK6 . " WHERE cat='{$owner_id}' AND yearla='{$yearla_esc}' AND la='{$k_esc}' AND id < '{$rec_id}' AND comment1='อนุญาต'"
				);
				$sum = 0.0;
				while ($q_prev && ($rp = $db->fetch($q_prev))) {
					$sum += mo_tkk6_calc_effective_days($k, (string)($rp['date1'] ?? ''), (string)($rp['date2'] ?? ''), (float)($rp['numpoi'] ?? 0), $holidays_map);
				}
				return round($sum, 1);
			};

			$review_stats = array(
				'poi'   => $calc_prev('ป่วย'),
				'poi1'  => ($la_word === 'ป่วย') ? $cur_working_days : 0.0,
				'kit'   => $calc_prev('กิจส่วนตัว'),
				'kit1'  => ($la_word === 'กิจส่วนตัว') ? $cur_working_days : 0.0,
				'klod'  => $calc_prev('คลอดบุตร'),
				'klod1' => ($la_word === 'คลอดบุตร') ? $cur_working_days : 0.0,
			);

			$checker_id = intval($tkk6['laysen2'] ?? 0);
			$res_chk = $checker_id > 0 ? $db->select_query("SELECT * FROM " . TB_user . " WHERE id='{$checker_id}' LIMIT 1") : false;
			$checker_user = $res_chk ? $db->fetch($res_chk) : false;

			$review_comments = array();
			if (!empty($tkk6['enable_comment'])) {
				$qc = $db->select_query("SELECT * FROM " . TB_TKK6_COMMENT . " WHERE tkk6_id='{$rec_id}' ORDER BY id ASC");
				while ($qc && ($cm = $db->fetch($qc))) {
					$l_uid = intval($cm['laysen1'] ?? 0);
					$lu = $l_uid > 0 ? $db->fetch($db->select_query("SELECT * FROM " . TB_user . " WHERE id='{$l_uid}' LIMIT 1")) : false;
					$cm['_actor'] = mo_comment_actor_info('web_tkk6_comment', $cm, $lu);
					$review_comments[] = $cm;
				}
			}

			$is_la_officer_step = ((string)($tkk6['comment1'] ?? '') === '3');
			$owner_is_school_dir = ((string)($tkk6['category'] ?? '') === 'LA_SCH') || (function_exists('mo_is_school_director_user')
				? mo_is_school_director_user($owner_u)
				: (intval($owner_u['status'] ?? 0) === 4 || (string)($owner_u['level'] ?? '') === '3'));
			if ($is_la_officer_step && empty($_SESSION['admin_user'])) {
				$can_handle_la = $owner_is_school_dir
					? (function_exists('mo_is_school_leave_officer') ? mo_is_school_leave_officer($me) : ((string)($me['la_school'] ?? '') === '22' || (string)($me['work'] ?? '') === '22'))
					: (function_exists('mo_is_office_leave_officer') ? mo_is_office_leave_officer($me) : ((string)($me['la'] ?? '') === '10' || (string)($me['work'] ?? '') === '10'));
				if (!$can_handle_la) {
					$db->closedb();
					$deny_msg = $owner_is_school_dir
						? 'ไม่มีสิทธิ์ดำเนินการ — เฉพาะเจ้าหน้าที่รับเรื่องลา (ผู้บริหารสถานศึกษา) เท่านั้น'
						: 'ไม่มีสิทธิ์ดำเนินการ — เฉพาะเจ้าหน้าที่รับเรื่องลา (เจ้าหน้าที่สำนักงาน) เท่านั้น';
					echo '<div class="container py-5 text-center"><div class="alert alert-danger">' . htmlspecialchars($deny_msg, ENT_QUOTES, 'UTF-8') . '</div><a href="javascript:history.back()" class="btn btn-outline-secondary">ย้อนกลับ</a></div>';
					return;
				}
			}
			$owner_is_group_dir = ((string)($owner_u['odgroup'] ?? '') === '4' || (string)($owner_u['work'] ?? '') === '4');
			$owner_is_exec      = in_array((string)($owner_u['work'] ?? ''), array('2', '3'), true);
			$owner_working      = trim((string)($owner_u['working'] ?? ''));
			$owner_status       = (string)($owner_u['status'] ?? '');

			$same_group_dirs    = array();
			$all_group_dirs     = array();
			$deputy_list        = array();
			$director_list      = array();
			$route_to_group_dir = false;

			if ($is_la_officer_step) {
				$user_ord_sql = function_exists('mo_user_order_sql') ? mo_user_order_sql('', true) : 'id ASC';
				if (!$owner_is_group_dir && !$owner_is_exec && $owner_status === '1' && $owner_working !== '' && $owner_working !== '0') {
					$wg_esc = mysql_real_escape_string($owner_working);
					$qgd = $db->select_query("SELECT id, category_name FROM " . TB_user . " WHERE working='{$wg_esc}' AND (odgroup='4' OR work='4') AND status='1' AND id!='{$owner_id}' ORDER BY " . $user_ord_sql);
					while ($qgd && ($gdr = $db->fetch($qgd))) {
						$same_group_dirs[] = array('id' => intval($gdr['id']), 'name' => trim((string)$gdr['category_name']));
					}
				}
				$route_to_group_dir = !empty($same_group_dirs);
				if ($route_to_group_dir) {
					$same_ids = array_map(function ($x) { return $x['id']; }, $same_group_dirs);
					$qagd = $db->select_query("SELECT id, category_name FROM " . TB_user . " WHERE (odgroup='4' OR work='4') AND status='1' AND id!='{$owner_id}' ORDER BY working ASC, " . $user_ord_sql);
					while ($qagd && ($ag = $db->fetch($qagd))) {
						$ag_id = intval($ag['id']);
						if (!in_array($ag_id, $same_ids, true)) {
							$all_group_dirs[] = array('id' => $ag_id, 'name' => trim((string)$ag['category_name']));
						}
					}
				} else {
					$qdir = $db->select_query("SELECT id, category_name, work, odpr FROM " . TB_user . " WHERE ((work='2' AND status='1') OR (odpr='D2' AND status='1')) AND id!='{$owner_id}' ORDER BY work ASC, " . $user_ord_sql);
					while ($qdir && ($dir = $db->fetch($qdir))) {
						$is_acting_dir = ((string)($dir['work'] ?? '') !== '2' && (string)($dir['odpr'] ?? '') === 'D2');
						$director_list[] = array(
							'id'        => intval($dir['id']),
							'name'      => trim((string)$dir['category_name']),
							'is_acting' => $is_acting_dir,
						);
					}
					$qd = $db->select_query("SELECT id, category_name FROM " . TB_user . " WHERE work='3' AND status='1' AND id!='{$owner_id}' ORDER BY " . $user_ord_sql);
					while ($qd && ($dr = $db->fetch($qd))) {
						$deputy_list[] = array('id' => intval($dr['id']), 'name' => trim((string)$dr['category_name']));
					}
				}
			}
			$db->closedb();

			$be_now   = intval(date('Y')) + 543;
			$data_dir = defined('DATA_DIR') ? rtrim((string)DATA_DIR, '/\\') : 'data';
			$att_url  = '';
			if (!empty($tkk6['full_text'])) {
				$att_url = is_file($data_dir . '/tkk6/' . $tkk6['full_text']) ? ($data_dir . '/tkk6/' . $tkk6['full_text']) : ('data/tkk6/' . $tkk6['full_text']);
			}

			ob_start();
			?>
			<script type="text/javascript">
			function moSentturaganValidate() {
				<?php if ($is_la_officer_step && $route_to_group_dir): ?>
				var selGd = document.getElementById('mo-group-dir-select');
				if (selGd && !selGd.value) { alert('กรุณาเลือกผู้อำนวยการกลุ่ม'); selGd.focus(); return false; }
				<?php elseif ($is_la_officer_step): ?>
				var selRt = document.getElementById('mo-route-target');
				if (selRt && !selRt.value) { alert('กรุณาเลือกเสนอ ผอ.สำนักงาน / รอง ผอ. / รักษาการ'); selRt.focus(); return false; }
				<?php endif; ?>
				return true;
			}
			</script>
			<form name="myform" id="mo-sentturagan-form" method="post" action="?name=tkk6&amp;file=sentturagan&amp;op=tkk6_edit&amp;action=edit&amp;id=<?= $rec_id; ?>" enctype="multipart/form-data" onsubmit="return moSentturaganValidate();">
				<input type="hidden" name="LAYSEN2" value="<?= intval($me['id'] ?? 0); ?>">
				<div class="tkk6-action-card">
					<?php if ($is_la_officer_step): ?>
						<div class="tkk6-action-title text-danger">
							<?php if ($route_to_group_dir): ?>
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
									<option value="<?= $yv; ?>" <?= ($yearla === $yv) ? 'selected' : ''; ?>><?= $yv; ?></option>
								<?php endfor; ?>
							</select>
						</div>
						<?php if ($route_to_group_dir): ?>
							<input type="hidden" name="COMMENT1" value="5">
							<div class="mb-3">
								<label for="mo-group-dir-select" class="form-label fw-semibold mb-1">ส่งไปยังผู้อำนวยการกลุ่ม <span class="text-danger">*</span></label>
								<select name="CATEGORY" id="mo-group-dir-select" class="form-select" required>
									<optgroup label="ผู้อำนวยการกลุ่มงานของผู้ขอลา">
										<?php foreach ($same_group_dirs as $idx => $gd): ?>
											<option value="<?= $gd['id']; ?>" <?= $idx === 0 ? 'selected' : ''; ?>><?= htmlspecialchars($gd['name'], ENT_QUOTES, 'UTF-8'); ?></option>
										<?php endforeach; ?>
									</optgroup>
									<?php if (!empty($all_group_dirs)): ?>
									<optgroup label="ผู้อำนวยการกลุ่มอื่น (กรณีรักษาการ/ปฏิบัติหน้าที่แทน)">
										<?php foreach ($all_group_dirs as $agd): ?>
											<option value="<?= $agd['id']; ?>"><?= htmlspecialchars($agd['name'], ENT_QUOTES, 'UTF-8'); ?></option>
										<?php endforeach; ?>
									</optgroup>
									<?php endif; ?>
								</select>
							</div>
						<?php else: ?>
							<div class="mb-3">
								<label for="mo-route-target" class="form-label fw-semibold mb-1">เลือกเสนอ ผอ.สำนักงาน / รอง ผอ. / รักษาการ <span class="text-danger">*</span></label>
								<select name="ROUTE_TARGET" id="mo-route-target" class="form-select" required>
									<option value="">-- เลือกผู้รับเพื่อเสนอพิจารณา --</option>
									<?php if (!empty($director_list)): ?>
									<optgroup label="ผู้อำนวยการสำนักงาน / รักษาการ">
										<?php foreach ($director_list as $dr):
											$dr_prefix = !empty($dr['is_acting']) ? 'รักษาการ ผอ.สำนักงาน' : 'ผอ.สำนักงาน';
										?>
											<option value="9:<?= $dr['id']; ?>"><?= $dr_prefix; ?> — <?= htmlspecialchars($dr['name'], ENT_QUOTES, 'UTF-8'); ?></option>
										<?php endforeach; ?>
									</optgroup>
									<?php endif; ?>
									<?php if (!empty($deputy_list)): ?>
									<optgroup label="รองผู้อำนวยการสำนักงาน">
										<?php foreach ($deputy_list as $dp): ?>
											<option value="7:<?= $dp['id']; ?>">รอง ผอ. — <?= htmlspecialchars($dp['name'], ENT_QUOTES, 'UTF-8'); ?></option>
										<?php endforeach; ?>
									</optgroup>
									<?php endif; ?>
								</select>
							</div>
						<?php endif; ?>
						<div class="text-center pt-2">
							<button type="submit" class="btn btn-primary px-4 fw-semibold">
								<?= $route_to_group_dir ? 'บันทึกเสนอ ผอ.กลุ่ม' : 'บันทึกเสนอผู้บริหาร' ?>
							</button>
						</div>
					<?php else: ?>
						<div class="tkk6-action-title text-primary">
							<?= $owner_is_school_dir ? 'นำส่งเจ้าหน้าที่รับเรื่องลา (ผู้บริหารสถานศึกษา)' : 'นำส่งเจ้าหน้าที่วันลา' ?>
						</div>
						<input type="hidden" name="CATEGORY" value="<?= $owner_is_school_dir ? 'LA_SCH' : 'LA_POOL'; ?>">
						<input type="hidden" name="COMMENT1" value="3">
						<input type="hidden" name="YEARLA" value="<?= htmlspecialchars($yearla, ENT_QUOTES, 'UTF-8'); ?>">
						<div class="text-center pt-2">
							<button type="submit" class="btn btn-primary px-4 fw-semibold">
								<?= $owner_is_school_dir ? 'นำส่งเจ้าหน้าที่รับเรื่องลา (ผู้บริหารสถานศึกษา)' : 'นำส่งเจ้าหน้าที่วันลา' ?>
							</button>
						</div>
					<?php endif; ?>
				</div>
			</form>
			<?php
			$review_action_html = ob_get_clean();

			$review_mode       = 'general';
			$review_doc_id     = $rec_id;
			$review_tkk6       = $tkk6;
			$review_applicant  = $owner_u;
			$review_yearla     = $yearla;
			$review_category   = false;
			$review_last_leave = $last_leave;
			$review_checker    = $checker_user;
			$review_delegate   = false;
			$review_attach_url = $att_url;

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
		echo '<div class="container py-4 text-center"><div class="alert alert-success">ได้ทำการลบเรียบร้อยแล้ว</div><a href="?name=user&file=tkk6" class="btn btn-outline-primary btn-sm">กลับหน้าจัดการ</a></div>';
	} else {
		echo $PermissionFalse;
	}
} elseif ($op === 'tkk6_del') {
	if (CheckLevel($_SESSION['user_user'], $op)) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$res_d = $db->select_query("SELECT * FROM " . TB_TKK6 . " WHERE id='{$rec_id}'");
		$arr_d = $res_d ? $db->fetch($res_d) : array();
		$db->del(TB_TKK6, " id='{$rec_id}' ");
		if (!empty($arr_d['post_date'])) {
			@unlink("tkk6data/" . $arr_d['post_date'] . ".txt");
			@unlink("tkk6icon/" . $arr_d['post_date'] . ".jpg");
		}
		if (!empty($arr_d['full_text'])) @unlink("tkk6/" . $arr_d['full_text']);
		$db->closedb();
		echo '<div class="container py-4 text-center"><div class="alert alert-success">ได้ทำการลบเรียบร้อยแล้ว</div><a href="?name=admin&file=tkk6" class="btn btn-outline-primary btn-sm">กลับหน้าจัดการ</a></div>';
	} else {
		echo $PermissionFalse;
	}
}
?>
