<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
require_once __DIR__ . '/holiday_helper.php';

$op     = (string)($_GET['op'] ?? '');
$action = (string)($_GET['action'] ?? '');
$rec_id = intval($_GET['id'] ?? 0);

if ($op === 'tkk6_edit' && $action === 'edit') {
	if (CheckLevelUser($_SESSION['user_user'], $op)) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
		$cur_u = $db->fetch($db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$u_esc}' LIMIT 1")) ?: array();
		$old_row = $db->fetch($db->select_query("SELECT * FROM " . TB_TKK6 . " WHERE id='{$rec_id}' LIMIT 1")) ?: array();

		$comm_val = trim((string)($_POST['COMMENT1'] ?? '3'));
		$cat_val  = trim((string)($_POST['CATEGORY'] ?? ''));
		if ($comm_val === '3') {
			$owner_id = intval($old_row['cat'] ?? 0);
			$owner_u = $owner_id > 0 ? ($db->fetch($db->select_query("SELECT * FROM " . TB_user . " WHERE id='{$owner_id}' LIMIT 1")) ?: array()) : $cur_u;
			$cat_val = function_exists('mo_tkk6_pool_for_user') ? mo_tkk6_pool_for_user($owner_u) : 'LA_POOL';
		}

		if ($rec_id <= 0 || $cat_val === '') {
			$db->closedb();
			echo "<script>alert('กรุณาเลือกผู้รับให้ครบถ้วน');history.back();</script>";
			exit();
		}

		$was_la_officer_step = ((string)($old_row['comment1'] ?? '') === '3');
		$update_data = array(
			'category'       => $cat_val,
			'yearla'         => trim((string)($_POST['YEARLA'] ?? ($old_row['yearla'] ?? ''))),
			'comment1'       => $comm_val,
			'status'         => trim((string)($_POST['STATUS'] ?? ($old_row['status'] ?? '1'))),
			'laysen2'        => (string)intval($cur_u['id'] ?? ($_POST['LAYSEN2'] ?? 0)),
			'enable_comment' => '1',
		);
		// เจ้าหน้าที่วันลาต้องแก้วันที่ไม่ได้
		if (!$was_la_officer_step) {
			$update_data['numpoi'] = trim((string)($_POST['NUMPOI'] ?? ($old_row['numpoi'] ?? '')));
			$update_data['date1']  = trim((string)($_POST['DATE1'] ?? ($old_row['date1'] ?? '')));
			$update_data['date2']  = trim((string)($_POST['DATE2'] ?? ($old_row['date2'] ?? '')));
		}

		$db->update_db(TB_TKK6, $update_data, " id='{$rec_id}' ");
		$db->closedb();

		$next_url = '?name=tkk6&op=tkk6_read&category=' . intval($cur_u['id'] ?? 0);
		if (function_exists('mo_ui_result_card')) {
			mo_ui_result_card(
				$comm_val === '3' ? 'นำส่งเจ้าหน้าที่วันลาเรียบร้อยแล้ว' : 'บันทึกเสนอผู้อนุญาตการลาเรียบร้อยแล้ว',
				$next_url,
				'success',
				1
			);
		} else {
			?>
			<div class="container py-5 text-center" style="max-width:480px;">
				<div class="card border-0 shadow-sm p-4" style="border-radius:14px;">
					<div class="mb-2" style="font-size:2.2rem;">✅</div>
					<h5 class="fw-bold text-success mb-2"><?= $comm_val === '3' ? 'นำส่งเจ้าหน้าที่วันลาเรียบร้อยแล้ว' : 'บันทึกเสนอผู้อนุญาตการลาเรียบร้อยแล้ว' ?></h5>
					<div class="text-muted small">กำลังนำทางกลับ...</div>
				</div>
			</div>
			<meta http-equiv="refresh" content="1;url=<?= htmlspecialchars($next_url, ENT_QUOTES, 'UTF-8') ?>">
			<?php
		}
	} else {
		echo $PermissionFalse;
	}
} elseif ($op === 'tkk6_edit') {
	if (CheckLevelUser($_SESSION['user_user'], $op)) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
		$me    = $db->fetch($db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$u_esc}' LIMIT 1")) ?: array();
		$tkk6  = $db->fetch($db->select_query("SELECT * FROM " . TB_TKK6 . " WHERE id='{$rec_id}' LIMIT 1")) ?: array();

		if (empty($tkk6)) {
			$db->closedb();
			echo '<div class="container py-4" style="max-width:600px;"><div class="alert alert-warning text-center">ไม่พบข้อมูลใบขออนุญาตลาที่ระบุ</div><div class="text-center"><a href="javascript:history.back();" class="btn btn-outline-secondary btn-sm">&larr; ย้อนกลับ</a></div></div>';
		} else {
			@$db->select_query("UPDATE " . TB_TKK6 . " SET pageview = pageview + 1 WHERE id='{$rec_id}'");

			$owner_id = intval($tkk6['cat'] ?? 0);
			$yr_row = $db->fetch($db->select_query("SELECT name FROM " . TB_YEARLA_CAT . " ORDER BY id DESC LIMIT 1")) ?: array();
			$yearla = !empty($tkk6['yearla']) ? (string)$tkk6['yearla'] : (string)($yr_row['name'] ?? (date('Y') + 543));
			$yearla_esc = mysql_real_escape_string($yearla);
			$la_type    = (string)($tkk6['la'] ?? '');
			$la_esc     = mysql_real_escape_string($la_type);

			$last_leave = $db->fetch($db->select_query(
				"SELECT date1, date2, numpoi FROM " . TB_TKK6 . " WHERE cat='{$owner_id}' AND yearla='{$yearla_esc}' AND la='{$la_esc}' AND id < '{$rec_id}' ORDER BY id DESC LIMIT 1"
			));

			// สถิติการลาในปีงบประมาณนี้ (ป่วย / กิจส่วนตัว / พักผ่อน หักเสาร์-อาทิตย์+วันหยุดราชการ; คลอดบุตร ไม่หักวันหยุด)
			$holidays_map = mo_tkk6_get_holidays_map($db);
			$is_no_deduct = mo_tkk6_is_no_holiday_deduct($la_type);
			$cur_cal_days = mo_tkk6_calc_calendar_days(
				(string)($tkk6['date1'] ?? ''),
				(string)($tkk6['date2'] ?? ''),
				(float)($tkk6['numpoi'] ?? 0)
			);
			$cur_working_days = mo_tkk6_calc_effective_days(
				$la_type,
				(string)($tkk6['date1'] ?? ''),
				(string)($tkk6['date2'] ?? ''),
				(float)($tkk6['numpoi'] ?? 0),
				$holidays_map
			);
			$stats = array();
			foreach (array('ป่วย' => 'ลาป่วย', 'กิจส่วนตัว' => 'ลากิจส่วนตัว', 'คลอดบุตร' => 'ลาคลอดบุตร (ไม่หักวันหยุด)') as $k => $lbl) {
				$k_esc = mysql_real_escape_string($k);
				$q_prev = $db->select_query(
					"SELECT date1, date2, numpoi FROM " . TB_TKK6 . " WHERE cat='{$owner_id}' AND yearla='{$yearla_esc}' AND la='{$k_esc}' AND id < '{$rec_id}'"
				);
				$prev_days = 0.0;
				while ($q_prev && ($rp = $db->fetch($q_prev))) {
					$prev_days += mo_tkk6_calc_effective_days(
						$k,
						(string)($rp['date1'] ?? ''),
						(string)($rp['date2'] ?? ''),
						(float)($rp['numpoi'] ?? 0),
						$holidays_map
					);
				}
				$prev_days = round($prev_days, 1);
				$cur_days  = ($la_type === $k) ? $cur_working_days : 0.0;
				$stats[] = array(
					'label' => $lbl,
					'prev'  => $prev_days,
					'cur'   => $cur_days,
					'total' => round($prev_days + $cur_days, 1),
				);
			}

			$is_la_officer_step = ((string)($tkk6['comment1'] ?? '') === '3');
			$approvers = array();
			if ($is_la_officer_step) {
				$wg_map = array();
				$qw = $db->select_query("SELECT id, category_name FROM " . TB_WORKING_CAT);
				while ($qw && ($wr = $db->fetch($qw))) {
					$wg_map[intval($wr['id'])] = trim((string)$wr['category_name']);
				}
				$qa = $db->select_query("SELECT id, category_name, working FROM " . TB_user . " WHERE (turakan='2' OR turakan='3' OR work='2') AND status='1' ORDER BY level, id");
				while ($qa && ($ar = $db->fetch($qa))) {
					$approvers[] = array(
						'id'   => intval($ar['id']),
						'name' => trim((string)$ar['category_name']),
						'wg'   => $wg_map[intval($ar['working'] ?? 0)] ?? '',
					);
				}
			}
			$owner_u = $owner_id > 0 ? ($db->fetch($db->select_query("SELECT * FROM " . TB_user . " WHERE id='{$owner_id}' LIMIT 1")) ?: array()) : $me;
			$pool_cat_val = function_exists('mo_tkk6_pool_for_user') ? mo_tkk6_pool_for_user($owner_u) : 'LA_POOL';
			$db->closedb();

			$cur_status = (string)($tkk6['status'] ?? '');
			$be_now = intval(date('Y')) + 543;
			$data_dir = defined('DATA_DIR') ? rtrim((string)DATA_DIR, '/\\') : 'data';
			?>
<div class="container py-3 px-2 px-md-3" style="max-width:860px;">
	<form name="myform" id="mo-sentkru-form" method="post" action="?name=tkk6&amp;file=sentkru&amp;op=tkk6_edit&amp;action=edit&amp;id=<?= $rec_id ?>" enctype="multipart/form-data" onsubmit="return moSentkruValidate();">
		<input type="hidden" name="LAYSEN2" value="<?= intval($me['id'] ?? 0) ?>">

		<!-- การ์ดรายละเอียดใบขออนุญาตลา -->
		<div class="card border-0 shadow-sm mb-3" style="border-radius:14px;overflow:hidden;">
			<div class="card-header bg-light border-bottom py-3 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
				<div class="d-flex align-items-center gap-2">
					<img src="images/crut.png" height="36" alt="">
					<div>
						<h5 class="mb-0 fw-bold text-dark">📝 ใบขออนุญาตลา (ส่งเสนอ)</h5>
						<div class="text-muted small">ปีงบประมาณ <?= htmlspecialchars($yearla, ENT_QUOTES, 'UTF-8') ?> · ที่ <?= htmlspecialchars((string)($tkk6['address'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></div>
					</div>
				</div>
				<button type="button" class="btn btn-outline-secondary btn-sm" onclick="history.back();">&larr; ย้อนกลับ</button>
			</div>

			<div class="card-body p-3 p-md-4">
				<div class="d-flex flex-column gap-2 mb-3 text-start">
					<div>
						<span class="small text-muted">เรื่อง</span>
						<span class="fw-bold text-primary fs-6 ms-1"><?= htmlspecialchars((string)($tkk6['topic'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></span>
					</div>
					<div class="d-flex flex-wrap align-items-baseline gap-y-1">
						<div class="me-3">
							<span class="small text-muted">เรียน</span>
							<span class="fw-semibold text-dark ms-1">ผู้อำนวยการ<?= htmlspecialchars(WEB_TITLE, ENT_QUOTES, 'UTF-8') ?></span>
						</div>
						<div>
							<span class="small text-muted">ลงวันที่</span>
							<span class="fw-semibold text-dark ms-1"><?= !empty($tkk6['date']) ? thai_date_fullmonth(strtotime((string)$tkk6['date'])) : '-' ?></span>
						</div>
					</div>
					<div>
						<span class="small text-muted">ผู้ขออนุญาตลา</span>
						<span class="fw-semibold text-dark ms-1"><?= htmlspecialchars((string)($tkk6['name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></span>
						<span class="text-secondary small ms-1">(<?= htmlspecialchars(trim((string)($tkk6['position'] ?? '') . ' ' . (string)($tkk6['kom'] ?? '')), ENT_QUOTES, 'UTF-8') ?>)</span>
					</div>
					<div>
						<span class="small text-muted">ประเภทการลา</span>
						<span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 ms-1">ลา<?= htmlspecialchars($la_type, ENT_QUOTES, 'UTF-8') ?></span>
						<span class="small text-muted ms-2">เนื่องจาก</span>
						<span class="text-dark fw-medium ms-1"><?= htmlspecialchars((string)($tkk6['reason'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></span>
					</div>
				</div>

				<!-- ช่วงวันที่ลา -->
				<div class="p-3 bg-light rounded-3 border mb-3">
					<?php if ($is_la_officer_step): ?>
						<div class="row g-2 align-items-center">
							<div class="col-12 col-sm-6 col-md-3">
								<div class="small text-muted">ตั้งแต่วันที่</div>
								<div class="fw-semibold text-dark"><?= !empty($tkk6['date1']) ? thai_date_fullmonth(strtotime((string)$tkk6['date1'])) : '-' ?></div>
							</div>
							<div class="col-12 col-sm-6 col-md-3">
								<div class="small text-muted">ถึงวันที่</div>
								<div class="fw-semibold text-dark"><?= !empty($tkk6['date2']) ? thai_date_fullmonth(strtotime((string)$tkk6['date2'])) : '-' ?></div>
							</div>
							<div class="col-6 col-md-3">
								<div class="small text-muted">มีกำหนด (รวมทุกวัน)</div>
								<div class="fw-bold text-dark"><?= mo_tkk6_fmt_days($cur_cal_days) ?> วัน</div>
							</div>
							<div class="col-6 col-md-3">
								<div class="small text-muted">มีกำหนด (วันทำการ)</div>
								<div class="fw-bold text-primary">
									<?= mo_tkk6_fmt_days($cur_working_days) ?> วัน
									<?php if ($is_no_deduct): ?>
										<span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 ms-1 fw-normal">ไม่หักวันหยุด</span>
									<?php endif; ?>
								</div>
							</div>
						</div>
					<?php else: ?>
						<div class="row g-2 align-items-end">
							<div class="col-12 col-sm-6 col-md-3">
								<label class="form-label small fw-semibold text-secondary mb-1">ตั้งแต่วันที่</label>
								<input type="date" name="DATE1" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($tkk6['date1'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
							</div>
							<div class="col-12 col-sm-6 col-md-3">
								<label class="form-label small fw-semibold text-secondary mb-1">ถึงวันที่</label>
								<input type="date" name="DATE2" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($tkk6['date2'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
							</div>
							<div class="col-6 col-md-3">
								<label class="form-label small fw-semibold text-secondary mb-1">มีกำหนด (รวมทุกวัน)</label>
								<input type="text" class="form-control form-control-sm bg-white text-muted" value="<?= mo_tkk6_fmt_days($cur_cal_days) ?> วัน" disabled readonly>
							</div>
							<div class="col-6 col-md-3">
								<label class="form-label small fw-semibold text-secondary mb-1">มีกำหนด (วันทำการ)</label>
								<input type="text" name="NUMPOI" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($tkk6['numpoi'] ?? $cur_working_days), ENT_QUOTES, 'UTF-8') ?>" required>
							</div>
						</div>
					<?php endif; ?>
					<div class="small text-muted mt-2">
						<?php if (!empty($last_leave) && !empty($last_leave['numpoi'])): ?>
							การลา<?= htmlspecialchars($la_type, ENT_QUOTES, 'UTF-8') ?>ครั้งสุดท้าย:
							<?= !empty($last_leave['date1']) ? thai_date_fullmonth(strtotime((string)$last_leave['date1'])) : '-' ?>
							ถึง <?= !empty($last_leave['date2']) ? thai_date_fullmonth(strtotime((string)$last_leave['date2'])) : '-' ?>
							(<?= htmlspecialchars((string)$last_leave['numpoi'], ENT_QUOTES, 'UTF-8') ?> วัน)
						<?php else: ?>
							การลา<?= htmlspecialchars($la_type, ENT_QUOTES, 'UTF-8') ?>ครั้งสุดท้าย: ยังไม่มีประวัติการลาในปีงบประมาณนี้
						<?php endif; ?>
					</div>
				</div>

				<!-- ไฟล์แนบ (ถ้ามี) -->
				<?php if (!empty($tkk6['full_text'])):
					$att_href = file_exists($data_dir . '/tkk6/' . $tkk6['full_text']) ? ($data_dir . '/tkk6/' . $tkk6['full_text']) : ('tkk6/' . $tkk6['full_text']);
				?>
				<div class="mb-3">
					<a href="<?= htmlspecialchars($att_href, ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-outline-danger btn-sm">📎 เปิดดูเอกสารแนบ</a>
				</div>
				<?php endif; ?>

				<!-- ตารางสถิติการลา -->
				<div class="table-responsive">
					<table class="table table-bordered table-sm align-middle mb-0 small text-center">
						<thead class="table-light">
							<tr>
								<th class="text-start">ประเภทการลา (ปีงบประมาณ <?= htmlspecialchars($yearla, ENT_QUOTES, 'UTF-8') ?>)</th>
								<th style="width:100px;">ลามาแล้ว</th>
								<th style="width:100px;">ลาครั้งนี้</th>
								<th style="width:100px;">รวม (วันทำการ)</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ($stats as $st): ?>
							<tr>
								<td class="text-start fw-medium"><?= htmlspecialchars($st['label'], ENT_QUOTES, 'UTF-8') ?></td>
								<td><?= mo_tkk6_fmt_days($st['prev']) ?></td>
								<td class="fw-semibold text-primary"><?= mo_tkk6_fmt_days($st['cur']) ?></td>
								<td class="fw-bold"><?= mo_tkk6_fmt_days($st['total']) ?></td>
							</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</div>
		</div>

		<!-- การ์ดดำเนินการนำส่ง -->
		<div class="card border-0 shadow-sm" style="border-radius:14px;overflow:hidden;">
			<?php if ($is_la_officer_step): ?>
				<div class="card-header bg-white border-bottom py-3 px-3 px-md-4">
					<h6 class="mb-0 fw-bold text-danger">📋 สำหรับเจ้าหน้าที่วันลา — เสนอผู้อนุญาตการลา</h6>
				</div>
				<div class="card-body p-3 p-md-4">
					<input type="hidden" name="COMMENT1" value="9">
					<div class="row g-3 mb-3">
						<div class="col-12 col-md-6">
							<label class="form-label small fw-semibold text-secondary mb-1">ช่วงการยื่นใบลา <span class="text-danger">*</span></label>
							<div class="d-flex gap-3 pt-1">
								<label class="form-check-label d-inline-flex align-items-center gap-1" style="cursor:pointer;">
									<input type="radio" name="STATUS" id="rdo1" value="1" class="form-check-input m-0" <?= ($cur_status === '1' || $cur_status === '') ? 'checked' : '' ?>>
									<span>ครึ่งปีแรก</span>
								</label>
								<label class="form-check-label d-inline-flex align-items-center gap-1" style="cursor:pointer;">
									<input type="radio" name="STATUS" id="rdo2" value="2" class="form-check-input m-0" <?= ($cur_status === '2') ? 'checked' : '' ?>>
									<span>ครึ่งปีหลัง</span>
								</label>
							</div>
						</div>
						<div class="col-12 col-md-6">
							<label class="form-label small fw-semibold text-secondary mb-1">ปีงบประมาณ <span class="text-danger">*</span></label>
							<select name="YEARLA" id="YEARLA" class="form-select form-select-sm" required>
								<?php for ($i = 0; $i < 2; $i++): $yv = (string)($be_now + $i); ?>
									<option value="<?= $yv ?>" <?= ($yearla === $yv) ? 'selected' : '' ?>><?= $yv ?></option>
								<?php endfor; ?>
							</select>
						</div>
					</div>

					<div class="mb-3">
						<label class="form-label small fw-semibold text-secondary mb-2">เลือกผู้อนุญาตการลา <span class="text-danger">*</span></label>
						<div class="row g-2">
							<?php foreach ($approvers as $ap): ?>
								<div class="col-12 col-md-6">
									<label class="d-flex align-items-center gap-2 p-2 rounded border bg-light-subtle" style="cursor:pointer;">
										<input type="radio" name="CATEGORY" value="<?= $ap['id'] ?>" class="form-check-input m-0">
										<span class="small">
											<span class="fw-semibold text-dark"><?= htmlspecialchars($ap['name'], ENT_QUOTES, 'UTF-8') ?></span>
											<?php if ($ap['wg'] !== ''): ?>
												<span class="d-block text-muted" style="font-size:0.78rem;"><?= htmlspecialchars($ap['wg'], ENT_QUOTES, 'UTF-8') ?></span>
											<?php endif; ?>
										</span>
									</label>
								</div>
							<?php endforeach; ?>
						</div>
					</div>

					<div class="d-flex justify-content-end gap-2 pt-3 border-top">
						<button type="button" class="btn btn-outline-secondary px-4" onclick="history.back();">&larr; ย้อนกลับ</button>
						<button type="submit" class="btn btn-primary fw-semibold px-4">💾 บันทึกเสนอผู้อนุญาตการลา</button>
					</div>
				</div>
			<?php else: ?>
				<div class="card-header bg-white border-bottom py-3 px-3 px-md-4">
					<h6 class="mb-0 fw-bold text-primary">📨 <?= ($pool_cat_val === 'LA_SCH') ? 'นำส่งเจ้าหน้าที่รับเรื่องลา (ผู้บริหารสถานศึกษา)' : 'นำส่งเจ้าหน้าที่วันลา' ?></h6>
				</div>
				<div class="card-body p-3 p-md-4">
					<input type="hidden" name="CATEGORY" value="<?= htmlspecialchars($pool_cat_val, ENT_QUOTES, 'UTF-8') ?>">
					<input type="hidden" name="COMMENT1" value="3">
					<input type="hidden" name="YEARLA" value="<?= htmlspecialchars($yearla, ENT_QUOTES, 'UTF-8') ?>">
					<input type="hidden" name="STATUS" value="<?= htmlspecialchars($cur_status !== '' ? $cur_status : '1', ENT_QUOTES, 'UTF-8') ?>">

					<div class="alert alert-info py-2 px-3 small mb-3">
						📋 กดปุ่ม <strong><?= ($pool_cat_val === 'LA_SCH') ? 'นำส่งเจ้าหน้าที่รับเรื่องลา (ผู้บริหารสถานศึกษา)' : 'นำส่งเจ้าหน้าที่วันลา' ?></strong> ด้านล่างเพื่อส่งใบลาเข้าระบบกลางโดยตรง — <strong><?= ($pool_cat_val === 'LA_SCH') ? 'เจ้าหน้าที่รับเรื่องลา (ผู้บริหารสถานศึกษา)' : 'เจ้าหน้าที่วันลาทุกคนในสำนักงาน' ?></strong>จะมองเห็นและดำเนินการรับเรื่องต่อได้ทันทีโดยไม่ต้องระบุชื่อรายบุคคล
					</div>

					<div class="d-flex justify-content-end gap-2 pt-2">
						<button type="button" class="btn btn-outline-secondary px-4" onclick="history.back();">&larr; ย้อนกลับ</button>
						<button type="submit" class="btn btn-primary fw-semibold px-5 py-2">📨 <?= ($pool_cat_val === 'LA_SCH') ? 'นำส่งเจ้าหน้าที่รับเรื่องลา (ผู้บริหารสถานศึกษา)' : 'นำส่งเจ้าหน้าที่วันลา' ?></button>
					</div>
				</div>
			<?php endif; ?>
		</div>
	</form>
</div>
<script>
function moSentkruValidate() {
	<?php if ($is_la_officer_step): ?>
	if (!document.querySelector('#mo-sentkru-form input[name="STATUS"]:checked')) {
		alert('กรุณาเลือกช่วงการลา (ครึ่งปีแรก / ครึ่งปีหลัง)');
		return false;
	}
	if (!document.querySelector('#mo-sentkru-form input[name="CATEGORY"]:checked')) {
		alert('กรุณาเลือกผู้อนุญาตการลา');
		return false;
	}
	<?php endif; ?>
	return true;
}
</script>
			<?php
		}
	} else {
		echo $PermissionFalse;
	}
} elseif ($op === 'tkk6_del' && $action === 'multidel') {
	if (CheckLevel($_SESSION['user_user'], $op)) {
		foreach ((array)($_POST['list'] ?? array()) as $value) {
			$vid = intval($value);
			$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
			$res['tkk6'] = $db->select_query("SELECT * FROM " . TB_TKK6 . " WHERE id='{$vid}'");
			$arr['tkk6'] = $db->fetch($res['tkk6']);
			$db->del(TB_TKK6, " id='{$vid}' ");
			if (!empty($arr['tkk6']['post_date'])) {
				@unlink("tkk6data/" . $arr['tkk6']['post_date'] . ".txt");
				@unlink("tkk6icon/" . $arr['tkk6']['post_date'] . ".jpg");
			}
			if (!empty($arr['tkk6']['full_text'])) @unlink("tkk6/" . $arr['tkk6']['full_text']);
			$db->closedb();
		}
		echo '<div class="container py-4 text-center"><div class="alert alert-success">ได้ทำการลบเรียบร้อยแล้ว</div><a href="?name=user&file=tkk6" class="btn btn-outline-primary btn-sm">กลับหน้าจัดการ</a></div>';
	} else {
		echo $PermissionFalse;
	}
} elseif ($op === 'tkk6_del') {
	if (CheckLevel($_SESSION['user_user'], $op)) {
		$vid = intval($_GET['id'] ?? 0);
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$res['tkk6'] = $db->select_query("SELECT * FROM " . TB_TKK6 . " WHERE id='{$vid}'");
		$arr['tkk6'] = $db->fetch($res['tkk6']);
		$db->del(TB_TKK6, " id='{$vid}' ");
		if (!empty($arr['tkk6']['post_date'])) {
			@unlink("tkk6data/" . $arr['tkk6']['post_date'] . ".txt");
			@unlink("tkk6icon/" . $arr['tkk6']['post_date'] . ".jpg");
		}
		if (!empty($arr['tkk6']['full_text'])) @unlink("tkk6/" . $arr['tkk6']['full_text']);
		$db->closedb();
		echo '<div class="container py-4 text-center"><div class="alert alert-success">ได้ทำการลบเรียบร้อยแล้ว</div><a href="?name=user&file=tkk6" class="btn btn-outline-primary btn-sm">กลับหน้าจัดการ</a></div>';
	} else {
		echo $PermissionFalse;
	}
}
?>
