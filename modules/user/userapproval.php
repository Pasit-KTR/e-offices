<?php
mo_require_any_login();

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);

$today_ymd  = date('Y-m-d');
$today_esc  = mysql_real_escape_string($today_ymd);
$thaiweek   = array('วันอาทิตย์', 'วันจันทร์', 'วันอังคาร', 'วันพุธ', 'วันพฤหัสบดี', 'วันศุกร์', 'วันเสาร์');
$thaimonth  = array('มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม');
$thai_today = $thaiweek[intval(date('w'))] . 'ที่ ' . intval(date('j')) . ' ' . $thaimonth[intval(date('n')) - 1] . ' พ.ศ. ' . (intval(date('Y')) + 543);

// 1) โหลดกลุ่มงานทั้งหมด
$workgroups = array();
if (defined('TB_WORKING_CAT')) {
	$res_wk = $db->select_query("SELECT id, category_name FROM " . TB_WORKING_CAT . " ORDER BY id ASC");
	if ($res_wk) {
		while ($w = $db->fetch($res_wk)) {
			$workgroups[intval($w['id'])] = trim((string)$w['category_name']);
		}
	}
}

// ตัวกรองกลุ่มงานและคำค้นหา
$filter_wg = intval($_GET['wg'] ?? 0);
$filter_q  = trim((string)($_GET['q'] ?? ''));

// 2) โหลดรายชื่อบุคลากรสำนักงานทั้งหมด + สร้าง map id => ชื่อ เพื่อใช้อ้างอิงผู้พิจารณา (เรียงตาม sort_order)
$__col_s = $db->select_query("SHOW COLUMNS FROM `" . TB_user . "` LIKE 'sort_order'");
$__order_u = ($__col_s && $db->fetch($__col_s))
	? "working ASC, (CASE WHEN sort_order > 0 THEN 0 ELSE 1 END) ASC, sort_order ASC, level ASC, id ASC"
	: "working ASC, level ASC, id ASC";
$users = array();
$user_name_map = array();
$res_u = $db->select_query("SELECT id, category_name, posit, working FROM " . TB_user . " WHERE level > 1 AND status = '1' ORDER BY {$__order_u}");
if ($res_u) {
	while ($u = $db->fetch($res_u)) {
		$users[] = $u;
		$user_name_map[intval($u['id'])] = trim((string)($u['category_name'] ?? ''));
	}
}

// 3) โหลดข้อมูลลงเวลาวันนี้ (1 query)
$att_map = array();
$res_att = $db->select_query("SELECT person, p_work, timeout, timeout2 FROM " . TB_CALENDARSWORK . " WHERE TRIM(date_event)='{$today_esc}' ORDER BY id DESC");
if ($res_att) {
	while ($ar = $db->fetch($res_att)) {
		$pid = intval($ar['person'] ?? 0);
		if ($pid > 0 && !isset($att_map[$pid])) {
			$att_map[$pid] = $ar;
		}
	}
}

// 4) โหลดข้อมูลการลาวันนี้ทั้งหมด (รวมที่ยังไม่เสนอ / รอพิจารณา / อนุญาตแล้ว) (1 query)
$leave_map = array();
$yearla_name = '';
$res_yl = $db->select_query("SELECT name FROM " . TB_YEARLA_CAT . " ORDER BY id DESC LIMIT 1");
if ($res_yl && ($yl = $db->fetch($res_yl))) {
	$yearla_name = trim((string)($yl['name'] ?? ''));
}
if ($yearla_name !== '') {
	$yl_esc = mysql_real_escape_string($yearla_name);
	$res_la = $db->select_query("SELECT id, cat, category, la, date1, date2, comment1 FROM " . TB_TKK6 . " WHERE yearla='{$yl_esc}' AND '{$today_esc}' BETWEEN date1 AND date2 ORDER BY id DESC");
	if ($res_la) {
		while ($lr = $db->fetch($res_la)) {
			$cid = intval($lr['cat'] ?? 0);
			if ($cid > 0 && !isset($leave_map[$cid])) {
				$leave_map[$cid] = $lr;
			}
		}
	}
}

// 5) โหลดข้อมูลไปราชการวันนี้ทั้งหมด (รวมที่ยังไม่เสนอ / รอพิจารณา / อนุมัติแล้ว) (1 query)
$travel_map = array();
$res_ap = $db->select_query("SELECT id, cat, category, person, date, date1, comment FROM " . TB_APPROVAL . " WHERE '{$today_esc}' BETWEEN date AND date1 ORDER BY id DESC");
if ($res_ap) {
	while ($ap = $db->fetch($res_ap)) {
		$cid = intval($ap['cat'] ?? 0);
		if ($cid > 0 && !isset($travel_map[$cid])) {
			$travel_map[$cid] = $ap;
		}
		foreach (explode(',', (string)($ap['person'] ?? '')) as $raw_pid) {
			$pid = intval(trim($raw_pid));
			if ($pid > 0 && !isset($travel_map[$pid])) {
				$travel_map[$pid] = $ap;
			}
		}
	}
}
$db->closedb();

// ประกอบข้อมูลแต่ละแถว + นับสรุป
$rows = array();
$stat_total = 0;
$stat_in = 0;
$stat_travel = 0;
$stat_leave = 0;
$stat_none = 0;

foreach ($users as $u) {
	$uid  = intval($u['id']);
	$wgid = intval($u['working'] ?? 0);
	$wg_n = isset($workgroups[$wgid]) ? $workgroups[$wgid] : '-';
	$name = trim((string)($u['category_name'] ?? '-'));
	$posit = trim((string)($u['posit'] ?? ''));

	if ($filter_wg > 0 && $wgid !== $filter_wg) continue;
	if ($filter_q !== '' && mb_stripos($name . ' ' . $wg_n . ' ' . $posit, $filter_q, 0, 'UTF-8') === false) continue;

	$att = isset($att_map[$uid]) ? $att_map[$uid] : null;
	$la  = isset($leave_map[$uid]) ? $leave_map[$uid] : null;
	$tr  = isset($travel_map[$uid]) ? $travel_map[$uid] : null;

	$t_in  = $att ? trim((string)($att['timeout'] ?? '')) : '';
	$t_out = $att ? trim((string)($att['timeout2'] ?? '')) : '';
	$pw    = $att ? trim((string)($att['p_work'] ?? '')) : '';

	$notes = array();
	$has_leave = false;
	$has_travel = false;

	if ($la) {
		$has_leave = true;
		$d1 = !empty($la['date1']) ? thai_date_short(strtotime($la['date1'])) : '';
		$d2 = !empty($la['date2']) ? thai_date_short(strtotime($la['date2'])) : '';
		$range = ($d1 !== '' && $d2 !== '' && $d1 !== $d2) ? ($d1 . ' - ' . $d2) : $d1;
		$c1 = trim((string)($la['comment1'] ?? ''));
		$holder_id = intval($la['category'] ?? 0);
		$holder_nm = ($holder_id > 0 && $holder_id !== $uid && !empty($user_name_map[$holder_id])) ? $user_name_map[$holder_id] : '';

		if ($c1 === 'อนุญาต') {
			$la_st = 'อนุญาต';
			$la_cls = 'text-bg-success';
		} elseif ($c1 === 'ไม่อนุญาต') {
			$la_st = 'ไม่อนุญาต';
			$la_cls = 'text-bg-danger';
		} elseif ($c1 === 'ส่งคืน') {
			$la_st = 'ส่งคืนแก้ไข';
			$la_cls = 'text-bg-danger';
		} elseif ($c1 === '' || $c1 === '1' || $c1 === '2') {
			$la_st = 'ยังไม่เสนอแฟ้ม';
			$la_cls = 'text-bg-secondary';
		} elseif ($holder_nm !== '') {
			$la_st = 'รอ ' . $holder_nm . ' พิจารณา';
			$la_cls = 'text-bg-warning text-dark';
		} elseif ($c1 === '3' || $c1 === '4') {
			$la_st = 'รอเจ้าหน้าที่วันลาพิจารณา';
			$la_cls = 'text-bg-warning text-dark';
		} elseif ($c1 === '5' || $c1 === '6') {
			$la_st = 'รอผู้อำนวยการกลุ่มพิจารณา';
			$la_cls = 'text-bg-warning text-dark';
		} elseif ($c1 === '7' || $c1 === '8') {
			$la_st = 'รอรองผู้อำนวยการพิจารณา';
			$la_cls = 'text-bg-warning text-dark';
		} elseif ($c1 === '9' || $c1 === '10') {
			$la_st = 'รอผู้บริหารพิจารณา';
			$la_cls = 'text-bg-warning text-dark';
		} else {
			$la_st = 'รอพิจารณา (' . $c1 . ')';
			$la_cls = 'text-bg-warning text-dark';
		}

		$notes[] = array(
			'text' => 'ลา' . trim((string)($la['la'] ?? '')) . ' · ' . $la_st,
			'cls'  => $la_cls,
			'href' => '',
		);
	}
	if ($tr) {
		$has_travel = true;
		$d1 = !empty($tr['date']) ? thai_date_short(strtotime($tr['date'])) : '';
		$d2 = !empty($tr['date1']) ? thai_date_short(strtotime($tr['date1'])) : '';
		$range = ($d1 !== '' && $d2 !== '' && $d1 !== $d2) ? ($d1 . ' - ' . $d2) : $d1;
		$ap_c = trim((string)($tr['comment'] ?? ''));
		$holder_id = intval($tr['category'] ?? 0);
		$owner_id  = intval($tr['cat'] ?? 0);
		$holder_nm = ($holder_id > 0 && $holder_id !== $owner_id && !empty($user_name_map[$holder_id])) ? $user_name_map[$holder_id] : '';

		if ($ap_c === 'อนุมัติ') {
			$tr_st = 'อนุมัติแล้ว';
			$tr_cls = 'text-bg-success';
		} elseif ($ap_c === 'ไม่อนุมัติ') {
			$tr_st = 'ไม่อนุมัติ';
			$tr_cls = 'text-bg-danger';
		} elseif ($ap_c === '' || $ap_c === 'รอเสนอแฟ้ม' || ($holder_id > 0 && $holder_id === $owner_id && $ap_c !== 'อนุมัติ')) {
			$tr_st = 'ยังไม่เสนอแฟ้ม';
			$tr_cls = 'text-bg-secondary';
		} elseif ($holder_nm !== '') {
			$tr_st = 'รอ ' . $holder_nm . ' พิจารณา';
			$tr_cls = 'text-bg-info text-dark';
		} else {
			$tr_st = 'รอ' . $ap_c . 'พิจารณา';
			$tr_cls = 'text-bg-info text-dark';
		}

		$notes[] = array(
			'text' => 'ไปราชการ · ' . $tr_st,
			'cls'  => $tr_cls,
			'href' => "javascript:NewWindow('popup2.php?name=approval&file=readapproval&id=" . intval($tr['id'] ?? 0) . "','acepopup','1024','720','center','front');",
		);
	}
	if ($pw !== '' && mb_strpos($pw, 'มาปฏิบัติราชการ') === false) {
		if (stripos($pw, 'WFH') !== false || mb_strpos($pw, 'นอกสถานที่') !== false) {
			$notes[] = array('text' => $pw, 'cls' => 'text-bg-primary', 'href' => '');
		} elseif ($pw === 'ไปราชการ' && !$has_travel) {
			$has_travel = true;
			$notes[] = array('text' => 'ไปราชการ', 'cls' => 'text-bg-info text-dark', 'href' => '');
		} elseif (mb_strpos($pw, 'ลา') === 0 && !$has_leave) {
			$has_leave = true;
			$notes[] = array('text' => $pw, 'cls' => 'text-bg-warning text-dark', 'href' => '');
		} elseif ($pw === 'ขาดราชการ' || $pw === 'ไม่ทราบสาเหตุ') {
			$notes[] = array('text' => $pw, 'cls' => 'text-bg-danger', 'href' => '');
		}
	}

	// สถานะ / ข้อมูลอ้างอิง (แสดงสถานะเดียวชัดเจน: ถ้าขอไปราชการหรือลาแล้วไม่ต้องขึ้น "ยังไม่ลงเวลา")
	$status_badges = array();
	if ($t_in !== '' || $pw !== '') {
		$pw_label = ($pw !== '') ? $pw : 'มาปฏิบัติราชการ';
		$pw_cls = 'text-bg-warning text-dark';
		if (stripos($pw_label, 'WFH') !== false || mb_strpos($pw_label, 'นอกสถานที่') !== false) $pw_cls = 'text-bg-primary';
		elseif (mb_strpos($pw_label, 'มาปฏิบัติราชการ') !== false) $pw_cls = 'text-bg-success';
		elseif ($pw_label === 'ไปราชการ') $pw_cls = 'text-bg-info text-dark';
		elseif ($pw_label === 'ขาดราชการ' || $pw_label === 'ไม่ทราบสาเหตุ') $pw_cls = 'text-bg-danger';
		$status_badges[] = array('text' => $pw_label, 'cls' => $pw_cls);
	} elseif ($has_travel) {
		$status_badges[] = array('text' => 'มีคำขอไปราชการ', 'cls' => 'text-bg-info text-dark');
	} elseif ($has_leave) {
		$la_short = $la ? ('ลา' . trim((string)($la['la'] ?? ''))) : 'ลา';
		$status_badges[] = array('text' => $la_short, 'cls' => 'text-bg-warning text-dark');
	} else {
		$status_badges[] = array('text' => 'ยังไม่ลงเวลา', 'cls' => 'text-bg-danger');
	}

	$stat_total++;
	if ($t_in !== '') $stat_in++;
	elseif ($has_travel) $stat_travel++;
	elseif ($has_leave) $stat_leave++;
	else $stat_none++;

	$rows[] = array(
		'name'          => $name,
		'posit'         => $posit,
		'wg_id'         => $wgid,
		'wg'            => $wg_n,
		'status_badges' => $status_badges,
		'notes'         => $notes,
	);
}

// นับจำนวนคนในแต่ละกลุ่มงานสำหรับแสดงบนแถวคั่นกลุ่ม
$wg_counts = array();
foreach ($rows as $__r) {
	$k = $__r['wg_id'];
	$wg_counts[$k] = ($wg_counts[$k] ?? 0) + 1;
}
?>
<div class="container-xl py-3 px-2 px-md-3">
<?php
mo_ui_page_header(
	'การมาปฏิบัติราชการวันนี้ของบุคลากรสำนักงานเขตพื้นที่การศึกษา',
	$thai_today,
	array(
		array('label' => '← กลับหน้าหลัก', 'href' => 'index.php', 'class' => 'btn-outline-secondary'),
	)
);
?>

	<!-- สรุปจำนวน + ตัวกรอง -->
	<div class="card border-0 shadow-sm mb-3">
		<div class="card-body py-3">
			<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
				<div class="d-flex flex-wrap gap-2 small">
					<span class="badge rounded-pill text-bg-light border text-dark px-3 py-2">ทั้งหมด <?= number_format($stat_total) ?> คน</span>
					<span class="badge rounded-pill text-bg-success px-3 py-2">ลงเวลาแล้ว <?= number_format($stat_in) ?> คน</span>
					<span class="badge rounded-pill text-bg-info text-dark px-3 py-2">ไปราชการ <?= number_format($stat_travel) ?> คน</span>
					<span class="badge rounded-pill text-bg-warning text-dark px-3 py-2">ลา <?= number_format($stat_leave) ?> คน</span>
					<span class="badge rounded-pill text-bg-secondary px-3 py-2">ยังไม่ลงเวลา <?= number_format($stat_none) ?> คน</span>
				</div>
			</div>
			<form method="get" action="index.php" class="row g-2 align-items-center">
				<input type="hidden" name="name" value="user">
				<input type="hidden" name="file" value="userapproval">
				<div class="col-12 col-md-4">
					<select name="wg" class="form-select form-select-sm" onchange="this.form.submit()">
						<option value="0">-- ทุกกลุ่มงาน --</option>
						<?php foreach ($workgroups as $wk_id => $wk_name): ?>
							<option value="<?= $wk_id ?>"<?= $filter_wg === $wk_id ? ' selected' : '' ?>><?= mo_e($wk_name) ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="col-12 col-md">
					<div class="input-group input-group-sm">
						<input type="text" name="q" class="form-control" placeholder="ค้นหาชื่อ-สกุล หรือกลุ่มงาน..." value="<?= mo_e($filter_q) ?>">
						<button type="submit" class="btn btn-outline-primary px-3 fw-semibold">ค้นหา</button>
						<?php if ($filter_wg > 0 || $filter_q !== ''): ?>
							<a href="?name=user&amp;file=userapproval" class="btn btn-outline-secondary">ล้างค่า</a>
						<?php endif; ?>
					</div>
				</div>
			</form>
		</div>
	</div>

	<?php if (empty($rows)): ?>
		<div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">ไม่พบข้อมูลบุคลากรตามเงื่อนไขที่เลือก</div></div>
	<?php else: ?>
		<!-- เดสก์ท็อป -->
		<div class="card shadow-sm border d-none d-lg-block">
			<div class="table-responsive">
				<table class="table table-hover table-striped table-bordered align-middle mb-0 small">
					<thead class="table-light">
						<tr>
							<th class="text-center" style="width:52px;">ที่</th>
							<th>ชื่อ-สกุล</th>
							<th style="width:230px;">กลุ่ม</th>
							<th style="width:240px;">สถานะ / ข้อมูลอ้างอิง</th>
							<th style="width:240px;">หมายเหตุ</th>
						</tr>
					</thead>
					<tbody>
					<?php
					$i = 1;
					$last_wg_id = null;
					foreach ($rows as $r):
						if ($last_wg_id !== $r['wg_id']):
							$last_wg_id = $r['wg_id'];
							$g_cnt = $wg_counts[$r['wg_id']] ?? 0;
					?>
						<tr class="table-primary">
							<td colspan="5" class="fw-bold text-primary py-2 px-3">
								🏢 <?= mo_e($r['wg']) ?>
								<span class="badge rounded-pill text-bg-light border text-secondary ms-1"><?= number_format($g_cnt) ?> คน</span>
							</td>
						</tr>
					<?php endif; ?>
						<tr>
							<td class="text-center text-muted fw-semibold"><?= $i++ ?></td>
							<td>
								<div class="fw-semibold text-dark"><?= mo_e($r['name']) ?></div>
								<?php if ($r['posit'] !== ''): ?>
									<div class="text-muted" style="font-size:11.5px;"><?= mo_e($r['posit']) ?></div>
								<?php endif; ?>
							</td>
							<td class="text-secondary"><?= mo_e($r['wg']) ?></td>
							<td class="text-center">
								<div class="d-flex flex-wrap justify-content-center gap-1">
								<?php foreach ($r['status_badges'] as $sb): ?>
									<span class="badge rounded-pill <?= mo_e($sb['cls']) ?>"><?= mo_e($sb['text']) ?></span>
								<?php endforeach; ?>
								</div>
							</td>
							<td class="text-center">
								<?php if (!empty($r['notes'])): ?>
									<div class="d-flex flex-wrap justify-content-center gap-1">
									<?php foreach ($r['notes'] as $nt): ?>
										<?php if ($nt['href'] !== ''): ?>
											<a href="<?= mo_e($nt['href']) ?>" class="badge rounded-pill <?= mo_e($nt['cls']) ?> text-decoration-none"><?= mo_e($nt['text']) ?></a>
										<?php else: ?>
											<span class="badge rounded-pill <?= mo_e($nt['cls']) ?>"><?= mo_e($nt['text']) ?></span>
										<?php endif; ?>
									<?php endforeach; ?>
									</div>
								<?php else: ?>
									<span class="text-muted">-</span>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<!-- มือถือ & แท็บเล็ต -->
		<div class="d-lg-none">
			<?php
			$i = 1;
			$last_wg_m = null;
			foreach ($rows as $r):
				if ($last_wg_m !== $r['wg_id']):
					$last_wg_m = $r['wg_id'];
					$g_cnt = $wg_counts[$r['wg_id']] ?? 0;
			?>
				<div class="bg-primary-subtle border border-primary-subtle text-primary fw-bold small rounded px-3 py-2 mt-3 mb-2 d-flex align-items-center justify-content-between">
					<span>🏢 <?= mo_e($r['wg']) ?></span>
					<span class="badge rounded-pill text-bg-light border text-secondary"><?= number_format($g_cnt) ?> คน</span>
				</div>
			<?php endif; ?>
				<div class="card border-0 shadow-sm mb-2">
					<div class="card-body p-3">
						<div class="d-flex align-items-start justify-content-between gap-2 mb-1">
							<div>
								<span class="text-muted small fw-semibold me-1"><?= $i++ ?>.</span>
								<span class="fw-semibold text-dark"><?= mo_e($r['name']) ?></span>
								<?php if ($r['posit'] !== ''): ?>
									<div class="text-muted" style="font-size:11.5px;"><?= mo_e($r['posit']) ?></div>
								<?php endif; ?>
							</div>
						</div>
						<div class="small text-secondary mb-2">🏢 <?= mo_e($r['wg']) ?></div>
						<div class="d-flex flex-wrap align-items-center gap-1 mb-2">
							<?php foreach ($r['status_badges'] as $sb): ?>
								<span class="badge rounded-pill <?= mo_e($sb['cls']) ?>"><?= mo_e($sb['text']) ?></span>
							<?php endforeach; ?>
						</div>
						<?php if (!empty($r['notes'])): ?>
							<div class="d-flex flex-wrap gap-1">
								<?php foreach ($r['notes'] as $nt): ?>
									<?php if ($nt['href'] !== ''): ?>
										<a href="<?= mo_e($nt['href']) ?>" class="badge rounded-pill <?= mo_e($nt['cls']) ?> text-decoration-none"><?= mo_e($nt['text']) ?></a>
									<?php else: ?>
										<span class="badge rounded-pill <?= mo_e($nt['cls']) ?>"><?= mo_e($nt['text']) ?></span>
									<?php endif; ?>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>
