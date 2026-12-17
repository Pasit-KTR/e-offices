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

		$cat_val  = trim((string)($_POST['CATEGORY'] ?? ''));
		$comm_val = trim((string)($_POST['COMMENT1'] ?? ''));
		if ($comm_val === '3') {
			$old_row = $db->fetch($db->select_query("SELECT cat FROM " . TB_TKK6 . " WHERE id='{$rec_id}' LIMIT 1")) ?: array();
			$owner_id = intval($old_row['cat'] ?? 0);
			$owner_u = $owner_id > 0 ? ($db->fetch($db->select_query("SELECT * FROM " . TB_user . " WHERE id='{$owner_id}' LIMIT 1")) ?: array()) : $cur_u;
			$cat_val = function_exists('mo_tkk6_pool_for_user') ? mo_tkk6_pool_for_user($owner_u) : 'LA_POOL';
		}
		if ($cat_val === '' || $comm_val === '') {
			echo "<script>alert('กรุณาเลือกขั้นตอนการเสนอและผู้รับให้ครบถ้วน');history.back();</script>";
			exit();
		}

		$db->update_db(TB_TKK6, array(
			'category'       => $cat_val,
			'comment1'       => $comm_val,
			'enable_comment' => '1',
		), " id='{$rec_id}' ");
		$db->closedb();

		$next_url = '?name=tkk6&file=sentline&op=tkk6_read&category=' . intval($cur_u['id'] ?? 0);
		if (function_exists('mo_ui_result_card')) {
			mo_ui_result_card('บันทึกเสนอใบขออนุญาตลาเรียบร้อยแล้ว', $next_url, 'success', 1);
		} else {
			echo '<div class="container-md my-4 text-center"><div class="alert alert-success">ได้ทำการบันทึกเสนอเรียบร้อยแล้ว</div><meta http-equiv="refresh" content="1;url=' . htmlspecialchars($next_url, ENT_QUOTES, 'UTF-8') . '"></div>';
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
			echo '<div class="container-md my-4"><div class="alert alert-warning">ไม่พบข้อมูลใบขออนุญาตลาที่ต้องการ</div><a href="javascript:history.back();" class="btn btn-outline-secondary btn-sm">&larr; ย้อนกลับ</a></div>';
		} else {
			$owner_id = intval($tkk6['cat'] ?? 0);
			$owner    = $db->fetch($db->select_query("SELECT * FROM " . TB_user . " WHERE id='{$owner_id}' LIMIT 1")) ?: array();

			$yr_row = $db->fetch($db->select_query("SELECT name FROM " . TB_YEARLA_CAT . " ORDER BY id DESC LIMIT 1")) ?: array();
			$yearla = !empty($tkk6['yearla']) ? (string)$tkk6['yearla'] : (string)($yr_row['name'] ?? '');
			$yearla_esc = mysql_real_escape_string($yearla);
			$la_type    = (string)($tkk6['la'] ?? '');
			$la_esc     = mysql_real_escape_string($la_type);

			// การลาครั้งสุดท้ายของประเภทเดียวกันก่อนหน้านี้
			$last_leave = $db->fetch($db->select_query(
				"SELECT date1, date2, numpoi FROM " . TB_TKK6 . " WHERE cat='{$owner_id}' AND yearla='{$yearla_esc}' AND la='{$la_esc}' AND id < '{$rec_id}' ORDER BY id DESC LIMIT 1"
			));

			// สถิติการลาในปีงบประมาณนี้ (ป่วย / กิจส่วนตัว หักเสาร์-อาทิตย์+วันหยุดราชการ; คลอดบุตร ไม่หักวันหยุด)
			$holidays_map = mo_tkk6_get_holidays_map($db);
			$cur_working_days = mo_tkk6_calc_effective_days(
				$la_type,
				(string)($tkk6['date1'] ?? ''),
				(string)($tkk6['date2'] ?? ''),
				(float)($tkk6['numpoi'] ?? 0),
				$holidays_map
			);
			$stats = array();
			foreach (array('ป่วย' => 'ลาป่วย', 'กิจส่วนตัว' => 'ลากิจส่วนตัว', 'คลอดบุตร' => 'ลาคลอดบุตร') as $k => $lbl) {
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

			// เตรียมตัวเลือกขั้นตอนการเสนอตามสิทธิ์ของผู้เสนอ (อ้างอิง $me)
			$me_work    = intval($me['work'] ?? 0);
			$me_odgroup = (string)($me['odgroup'] ?? '');
			$cur_c1     = (string)($tkk6['comment1'] ?? '');

			$routes = array();
			if ($me_work > 4 && $cur_c1 !== '11') {
				$routes[] = array('val' => '5', 'grp' => '1', 'label' => 'เสนอ ผอ.กลุ่ม');
				$routes[] = array('val' => '7', 'grp' => '2', 'label' => 'เสนอรองผู้อำนวยการ');
			}
			if ($me_work > 4 && $cur_c1 === '11') {
				$routes[] = array('val' => '3', 'grp' => '3', 'label' => 'นำส่งเจ้าหน้าที่วันลา');
			}
			if ($me_odgroup === '4' || $me_work === 4) {
				$routes[] = array('val' => '7', 'grp' => '2', 'label' => 'เสนอรองผู้อำนวยการ');
				$routes[] = array('val' => '3', 'grp' => '3', 'label' => 'นำส่งเจ้าหน้าที่วันลา');
			}
			if ($me_work === 2 || $me_work === 3) {
				$routes[] = array('val' => '3', 'grp' => '3', 'label' => 'นำส่งเจ้าหน้าที่วันลา');
			}
			// กรณีไม่เข้าเงื่อนไขใดเลย ให้เสนอ ผอ.กลุ่ม / รอง ผอ. / เจ้าหน้าที่วันลา ได้
			if (empty($routes)) {
				$routes[] = array('val' => '5', 'grp' => '1', 'label' => 'เสนอ ผอ.กลุ่ม');
				$routes[] = array('val' => '7', 'grp' => '2', 'label' => 'เสนอรองผู้อำนวยการ');
				$routes[] = array('val' => '3', 'grp' => '3', 'label' => 'นำส่งเจ้าหน้าที่วันลา');
			}
			// กันซ้ำตาม val
			$uniq_routes = array();
			foreach ($routes as $rt) {
				$uniq_routes[$rt['val']] = $rt;
			}
			$routes = array_values($uniq_routes);

			// รายชื่อผู้รับแต่ละกลุ่ม
			$list_g1 = array();
			$q1 = $db->select_query("SELECT id, category_name, posit FROM " . TB_user . " WHERE (odgroup='4' OR work='4') AND status='1' ORDER BY level ASC, id ASC");
			while ($q1 && ($r = $db->fetch($q1))) $list_g1[] = $r;

			$list_g2 = array();
			$q2 = $db->select_query("SELECT id, category_name, posit FROM " . TB_user . " WHERE work='3' AND odpr!='D2' AND status='1' ORDER BY id ASC");
			while ($q2 && ($r = $db->fetch($q2))) $list_g2[] = $r;

			$list_g3 = array();
			$q3 = $db->select_query("SELECT id, category_name, posit FROM " . TB_user . " WHERE (la='10' OR work='10') AND status='1' ORDER BY id ASC");
			while ($q3 && ($r = $db->fetch($q3))) $list_g3[] = $r;

			$db->closedb();

			$att_file = trim((string)($tkk6['full_text'] ?? ''));
			$att_href = '';
			if ($att_file !== '') {
				$cand1 = (defined('DATA_DIR') ? DATA_DIR : 'data') . '/tkk6/' . $att_file;
				$cand2 = 'tkk6/' . ($tkk6['post_date'] ?? '') . $att_file;
				$att_href = file_exists($cand1) ? $cand1 : $cand2;
			}
			$laysen_src = 'laysen/' . $owner_id . '.jpg';
			$date_doc   = !empty($tkk6['date'])  ? thainumDigit(thai_date_fullmonth(strtotime($tkk6['date'])))  : '-';
			$date_from  = !empty($tkk6['date1']) ? thainumDigit(thai_date_fullmonth(strtotime($tkk6['date1']))) : '-';
			$date_to    = !empty($tkk6['date2']) ? thainumDigit(thai_date_fullmonth(strtotime($tkk6['date2']))) : '-';
?>
<div class="container-lg py-3 px-2 px-md-3" style="max-width:960px;">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
		<div>
			<h2 class="h5 fw-bold text-dark mb-1">📄 เสนอใบขออนุญาตลา</h2>
			<div class="small text-muted">ตรวจสอบรายละเอียดใบลาและเลือกผู้รับเพื่อเสนอพิจารณา (ปีงบประมาณ พ.ศ. <?= htmlspecialchars($yearla, ENT_QUOTES, 'UTF-8') ?>)</div>
		</div>
		<a href="javascript:history.back();" class="btn btn-outline-secondary btn-sm fw-semibold">&larr; ย้อนกลับ</a>
	</div>

	<!-- การ์ดที่ 1: รายละเอียดใบขออนุญาตลา -->
	<div class="card border-0 shadow-sm mb-3">
		<div class="card-header bg-white py-2 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
			<span class="fw-bold text-primary">📝 รายละเอียดใบลา</span>
			<span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25">
				ลา<?= htmlspecialchars($la_type, ENT_QUOTES, 'UTF-8') ?> · <?= thainumDigit((string)round((float)($tkk6['numpoi'] ?? 0), 1)) ?> วัน
			</span>
		</div>
		<div class="card-body p-3 p-md-4" style="line-height:1.9;">
			<div class="text-end fw-semibold small text-secondary mb-2">
				เขียนที่ <?= htmlspecialchars(thainumDigit((string)($tkk6['address'] ?? '')), ENT_QUOTES, 'UTF-8') ?><br>
				วันที่ <?= $date_doc ?>
			</div>

			<div class="mb-2">
				<div><strong>เรื่อง</strong> &nbsp;<?= htmlspecialchars((string)($tkk6['topic'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
				<div><strong>เรียน</strong> &nbsp;ผู้อำนวยการ<?= htmlspecialchars((string)WEB_TITLE, ENT_QUOTES, 'UTF-8') ?></div>
			</div>

			<p class="mb-2" style="text-indent:2rem;">
				ข้าพเจ้า <strong><?= htmlspecialchars((string)($tkk6['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong>
				ตำแหน่ง <strong><?= htmlspecialchars(trim((string)($tkk6['position'] ?? '') . ' ' . (string)($tkk6['kom'] ?? '')), ENT_QUOTES, 'UTF-8') ?></strong>
				สังกัด <strong><?= htmlspecialchars((string)WEB_TITLE, ENT_QUOTES, 'UTF-8') ?></strong>
				ขอลา<strong><?= htmlspecialchars($la_type, ENT_QUOTES, 'UTF-8') ?></strong>
				เนื่องจาก <strong><?= htmlspecialchars((string)($tkk6['reason'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></strong>
				ตั้งแต่วันที่ <strong><?= $date_from ?></strong>
				ถึงวันที่ <strong><?= $date_to ?></strong>
				มีกำหนด <strong><?= thainumDigit((string)round((float)($tkk6['numpoi'] ?? 0), 1)) ?></strong> วัน
			</p>

			<p class="mb-2 small text-secondary" style="text-indent:2rem;">
				<?php if (!empty($last_leave) && (float)($last_leave['numpoi'] ?? 0) > 0): ?>
					ข้าพเจ้าลา<?= htmlspecialchars($la_type, ENT_QUOTES, 'UTF-8') ?>ครั้งสุดท้ายตั้งแต่วันที่
					<strong><?= thainumDigit(thai_date_fullmonth(strtotime($last_leave['date1']))) ?></strong>
					ถึงวันที่ <strong><?= thainumDigit(thai_date_fullmonth(strtotime($last_leave['date2']))) ?></strong>
					มีกำหนด <strong><?= thainumDigit((string)round((float)$last_leave['numpoi'], 1)) ?></strong> วัน
				<?php else: ?>
					ข้าพเจ้าลา<?= htmlspecialchars($la_type, ENT_QUOTES, 'UTF-8') ?>ครั้งสุดท้าย: <em>ยังไม่มีประวัติการลาก่อนหน้าในปีงบประมาณนี้</em>
				<?php endif; ?>
			</p>

			<div class="small mb-3">
				<strong>ในระหว่างลาติดต่อข้าพเจ้าได้ที่:</strong>
				<?= htmlspecialchars(thainumDigit((string)($tkk6['satanti'] ?? '-')), ENT_QUOTES, 'UTF-8') ?>
				· <strong>โทรศัพท์:</strong>
				<?= htmlspecialchars(thainumDigit((string)($tkk6['tel'] ?? '-')), ENT_QUOTES, 'UTF-8') ?>
			</div>

			<?php if ($att_href !== ''): ?>
			<div class="mb-3">
				<a href="<?= htmlspecialchars($att_href, ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-outline-danger btn-sm fw-semibold">
					📎 เปิดเอกสารแนบ (ไฟล์ที่ 1)
				</a>
			</div>
			<?php endif; ?>

			<div class="text-center pt-2 border-top">
				<div class="small fw-semibold mb-1">ขอแสดงความนับถือ</div>
				<?php if (file_exists($laysen_src)): ?>
					<img src="<?= htmlspecialchars($laysen_src, ENT_QUOTES, 'UTF-8') ?>" alt="ลายเซ็น" class="my-1" style="max-height:70px;">
				<?php endif; ?>
				<div class="fw-semibold">(<?= htmlspecialchars((string)($tkk6['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>)</div>
				<div class="small text-muted">
					<?= htmlspecialchars((string)($owner['posit'] ?? $tkk6['position'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
					<?php if ((string)($owner['level'] ?? '') === '6' && !empty($owner['school'])): ?>
						<?= htmlspecialchars((string)$owner['school'], ENT_QUOTES, 'UTF-8') ?>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>

	<!-- การ์ดที่ 2: สถิติการลา + ฟอร์มดำเนินการเสนอ -->
	<form name="myform" id="mo-tkk6-sent-form" method="post" action="?name=tkk6&amp;file=sent&amp;op=tkk6_edit&amp;action=edit&amp;id=<?= $rec_id ?>" onsubmit="return moTkk6CheckSent()">
		<input type="hidden" name="LAYSEN1" value="<?= intval($me['id'] ?? 0) ?>">
		<div class="row g-3">
			<!-- สถิติการลา -->
			<div class="col-12 col-lg-5">
				<div class="card border-0 shadow-sm h-100">
					<div class="card-header bg-white py-2 px-3 fw-bold text-dark">📊 สถิติการลาในปีงบประมาณนี้</div>
					<div class="table-responsive">
						<table class="table table-sm table-bordered align-middle mb-0 text-center">
							<thead class="table-light">
								<tr>
									<th>ประเภทการลา</th>
									<th>ลามาแล้ว<br><span class="fw-normal text-muted" style="font-size:.72rem;">(วันทำการ)</span></th>
									<th>ลาครั้งนี้<br><span class="fw-normal text-muted" style="font-size:.72rem;">(วันทำการ)</span></th>
									<th>รวมเป็น<br><span class="fw-normal text-muted" style="font-size:.72rem;">(วันทำการ)</span></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ($stats as $st): ?>
								<tr>
									<td class="text-start fw-semibold ps-2"><?= htmlspecialchars($st['label'], ENT_QUOTES, 'UTF-8') ?></td>
									<td><?= thainumDigit((string)$st['prev']) ?></td>
									<td class="<?= $st['cur'] > 0 ? 'fw-bold text-primary' : 'text-muted' ?>"><?= thainumDigit((string)$st['cur']) ?></td>
									<td class="fw-bold"><?= thainumDigit((string)$st['total']) ?></td>
								</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
					<div class="card-footer bg-light border-top py-2 px-3 small text-muted">
						ℹ️ คำนวณเฉพาะวันทำการ (หักวันเสาร์-อาทิตย์ และวันหยุดราชการที่ลงทะเบียนในระบบแล้วอัตโนมัติ)
						<?php if ((string)($me['la'] ?? '') === '10' || (string)($me['work'] ?? '') === '10' || !empty($_SESSION['admin_user'])): ?>
							· <a href="?name=tkk6&amp;file=holidays" class="text-decoration-none fw-semibold">จัดการวันหยุดราชการ</a>
						<?php endif; ?>
					</div>
				</div>
			</div>

			<!-- ดำเนินการเสนอทะเบียน -->
			<div class="col-12 col-lg-7">
				<div class="card border-0 shadow-sm h-100">
					<div class="card-header bg-white py-2 px-3 fw-bold text-primary">📤 ดำเนินการเสนอทะเบียน</div>
					<div class="card-body p-3">
						<label class="form-label fw-semibold small mb-2">1. เลือกขั้นตอนการเสนอ <span class="text-danger">*</span></label>
						<div class="d-flex flex-wrap gap-2 mb-3">
							<?php foreach ($routes as $idx => $rt):
								$is_def = (count($routes) === 1 || $idx === 0);
							?>
							<label class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-2" style="cursor:pointer;">
								<input type="radio" class="form-check-input m-0 mo-route-rdo" name="COMMENT1" value="<?= htmlspecialchars($rt['val'], ENT_QUOTES, 'UTF-8') ?>" data-grp="<?= htmlspecialchars($rt['grp'], ENT_QUOTES, 'UTF-8') ?>"<?= $is_def ? ' checked' : '' ?> onchange="moTkk6SwitchRoute('<?= htmlspecialchars($rt['grp'], ENT_QUOTES, 'UTF-8') ?>')">
								<span><?= htmlspecialchars($rt['label'], ENT_QUOTES, 'UTF-8') ?></span>
							</label>
							<?php endforeach; ?>
						</div>

						<?php $first_grp = $routes[0]['grp'] ?? '1'; ?>
						<label id="mo-tkk6-recipient-label" class="form-label fw-semibold small mb-2" style="<?= $first_grp === '3' ? 'display:none;' : '' ?>">2. เลือกผู้รับเรื่อง <span class="text-danger">*</span></label>
						<?php
						$groups_data = array(
							'1' => array('title' => 'ผู้อำนวยการกลุ่ม', 'list' => $list_g1),
							'2' => array('title' => 'รองผู้อำนวยการ',   'list' => $list_g2),
						);
						foreach ($groups_data as $gkey => $ginfo):
							$show_g = ($gkey === $first_grp);
						?>
						<div id="mo-tkk6-grp-<?= $gkey ?>" class="mo-tkk6-grp" style="<?= $show_g ? '' : 'display:none;' ?>">
							<?php if (empty($ginfo['list'])): ?>
								<div class="alert alert-light border small text-muted py-2 mb-0">ไม่พบรายชื่อ<?= htmlspecialchars($ginfo['title'], ENT_QUOTES, 'UTF-8') ?>ในระบบ</div>
							<?php else: ?>
								<div class="row g-2">
									<?php foreach ($ginfo['list'] as $person): ?>
									<div class="col-12 col-sm-6">
										<label class="d-flex align-items-center gap-2 p-2 rounded border bg-light small m-0 h-100" style="cursor:pointer;">
											<input type="radio" class="form-check-input m-0 mo-cat-rdo" name="CATEGORY" value="<?= intval($person['id']) ?>"<?= count($ginfo['list']) === 1 && $show_g ? ' checked' : '' ?>>
											<span>
												<span class="fw-semibold text-dark d-block"><?= htmlspecialchars((string)$person['category_name'], ENT_QUOTES, 'UTF-8') ?></span>
												<?php if (!empty($person['posit'])): ?>
													<span class="text-muted" style="font-size:.75rem;"><?= htmlspecialchars((string)$person['posit'], ENT_QUOTES, 'UTF-8') ?></span>
												<?php endif; ?>
											</span>
										</label>
									</div>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
						</div>
						<?php endforeach; ?>

						<!-- กลุ่ม 3: เจ้าหน้าที่วันลา (Pool กลาง ไม่ต้องเลือกรายบุคคล) -->
						<?php $__sent_pool = function_exists('mo_tkk6_pool_for_user') ? mo_tkk6_pool_for_user($owner) : 'LA_POOL'; ?>
						<div id="mo-tkk6-grp-3" class="mo-tkk6-grp" style="<?= $first_grp === '3' ? '' : 'display:none;' ?>">
							<input type="hidden" id="mo-tkk6-pool-cat" name="CATEGORY" value="<?= htmlspecialchars($__sent_pool, ENT_QUOTES, 'UTF-8') ?>"<?= $first_grp === '3' ? '' : ' disabled' ?>>
							<div class="alert alert-info border-0 bg-info bg-opacity-10 text-dark small py-2 px-3 mb-0 d-flex flex-wrap align-items-center gap-2">
								<span class="badge bg-info text-dark">👥 <?= $__sent_pool === 'LA_SCH' ? 'เจ้าหน้าที่รับเรื่องลา (ผู้บริหารสถานศึกษา)' : 'เจ้าหน้าที่วันลา' ?></span>
								<span><?= $__sent_pool === 'LA_SCH' ? 'ส่งถึงเจ้าหน้าที่รับเรื่องลา (ผู้บริหารสถานศึกษา) ทุกคนในระบบ' : 'ส่งถึงเจ้าหน้าที่วันลาทุกคนในระบบ สามารถดำเนินการต่อได้ทุกคน' ?></span>
							</div>
						</div>

						<div class="d-grid d-sm-flex justify-content-sm-end gap-2 mt-4 pt-3 border-top">
							<a href="javascript:history.back();" class="btn btn-outline-secondary">ยกเลิก</a>
							<button type="submit" name="submit" class="btn btn-primary fw-semibold px-4">📤 บันทึกเสนอ</button>
						</div>
					</div>
				</div>
			</div>
		</div>
	</form>
</div>
<script>
function moTkk6SwitchRoute(grpId) {
	var recLabel = document.getElementById('mo-tkk6-recipient-label');
	if (recLabel) {
		recLabel.style.display = (grpId === '3') ? 'none' : '';
	}
	var poolCat = document.getElementById('mo-tkk6-pool-cat');
	if (poolCat) {
		poolCat.disabled = (grpId !== '3');
	}
	document.querySelectorAll('.mo-tkk6-grp').forEach(function(el) {
		var isTarget = (el.id === 'mo-tkk6-grp-' + grpId);
		el.style.display = isTarget ? '' : 'none';
		if (!isTarget) {
			el.querySelectorAll('.mo-cat-rdo').forEach(function(r) { r.checked = false; });
		} else if (grpId !== '3') {
			var rdos = el.querySelectorAll('.mo-cat-rdo');
			if (rdos.length === 1) rdos[0].checked = true;
		}
	});
}
function moTkk6CheckSent() {
	var route = document.querySelector('.mo-route-rdo:checked');
	if (!route) {
		alert('กรุณาเลือกขั้นตอนการเสนอ');
		return false;
	}
	var grpId = route.getAttribute('data-grp');
	if (grpId === '3') {
		var poolCat = document.getElementById('mo-tkk6-pool-cat');
		if (poolCat) poolCat.disabled = false;
		return true;
	}
	var grp = document.getElementById('mo-tkk6-grp-' + grpId);
	var cat = grp ? grp.querySelector('.mo-cat-rdo:checked') : null;
	if (!cat) {
		alert('กรุณาเลือกผู้รับเรื่อง');
		return false;
	}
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
			$row = $db->fetch($db->select_query("SELECT * FROM " . TB_TKK6 . " WHERE id='{$vid}' "));
			$db->del(TB_TKK6, " id='{$vid}' ");
			if ($row) {
				@unlink("tkk6data/" . $row['post_date'] . ".txt");
				@unlink("tkk6icon/" . $row['post_date'] . ".jpg");
				@unlink("tkk6/" . $row['full_text']);
			}
			$db->closedb();
		}
		if (function_exists('mo_ui_result_card')) {
			mo_ui_result_card('ลบข้อมูลเรียบร้อยแล้ว', '?name=user&file=tkk6', 'success', 1);
		} else {
			echo '<div class="alert alert-success text-center my-4">ได้ทำการลบเรียบร้อยแล้ว</div>';
		}
	} else {
		echo $PermissionFalse;
	}
} elseif ($op === 'tkk6_del') {
	if (CheckLevel($_SESSION['user_user'], $op)) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$row = $db->fetch($db->select_query("SELECT * FROM " . TB_TKK6 . " WHERE id='{$rec_id}' "));
		$db->del(TB_TKK6, " id='{$rec_id}' ");
		if ($row) {
			@unlink("tkk6data/" . $row['post_date'] . ".txt");
			@unlink("tkk6icon/" . $row['post_date'] . ".jpg");
			@unlink("tkk6/" . $row['full_text']);
		}
		$db->closedb();
		if (function_exists('mo_ui_result_card')) {
			mo_ui_result_card('ลบข้อมูลเรียบร้อยแล้ว', '?name=user&file=tkk6', 'success', 1);
		} else {
			echo '<div class="alert alert-success text-center my-4">ได้ทำการลบเรียบร้อยแล้ว</div>';
		}
	} else {
		echo $PermissionFalse;
	}
}
?>
