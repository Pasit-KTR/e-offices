<?php
mo_require_any_login();

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);

$today_ymd  = date('Y-m-d');
$today_esc  = mysql_real_escape_string($today_ymd);
$thaiweek   = array('วันอาทิตย์', 'วันจันทร์', 'วันอังคาร', 'วันพุธ', 'วันพฤหัสบดี', 'วันศุกร์', 'วันเสาร์');
$thaimonth  = array('มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม');
$thai_today = $thaiweek[intval(date('w'))] . 'ที่ ' . intval(date('j')) . ' ' . $thaimonth[intval(date('n')) - 1] . ' พ.ศ. ' . (intval(date('Y')) + 543);

$filter_q = trim((string)($_GET['q'] ?? ''));

// 1) โหลดรายชื่อโรงเรียน + ผู้บริหารโรงเรียน (status='4')
$schools = array();
$res_sch = $db->select_query("SELECT id, name FROM " . TB_usersch . " WHERE radab='1' ORDER BY name ASC");
if ($res_sch) {
	while ($s = $db->fetch($res_sch)) {
		$schools[] = $s;
	}
}

$dir_map = array();
$res_dir = $db->select_query("SELECT id, sangkad, category_name, posit FROM " . TB_user . " WHERE status='4' ORDER BY id ASC");
if ($res_dir) {
	while ($d = $db->fetch($res_dir)) {
		$sid = intval($d['sangkad'] ?? 0);
		if ($sid > 0 && !isset($dir_map[$sid])) {
			$dir_map[$sid] = $d;
		}
	}
}

// 2) โหลดข้อมูลลงเวลาวันนี้ (1 query)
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

// 3) โหลดข้อมูลการลาที่ได้รับอนุญาตวันนี้ (1 query)
$leave_map = array();
$yearla_name = '';
$res_yl = $db->select_query("SELECT name FROM " . TB_YEARLA_CAT . " ORDER BY id DESC LIMIT 1");
if ($res_yl && ($yl = $db->fetch($res_yl))) {
	$yearla_name = trim((string)($yl['name'] ?? ''));
}
if ($yearla_name !== '') {
	$yl_esc = mysql_real_escape_string($yearla_name);
	$res_la = $db->select_query("SELECT cat, la, date1, date2 FROM " . TB_TKK6 . " WHERE yearla='{$yl_esc}' AND '{$today_esc}' BETWEEN date1 AND date2 AND comment1='อนุญาต' ORDER BY id DESC");
	if ($res_la) {
		while ($lr = $db->fetch($res_la)) {
			$cid = intval($lr['cat'] ?? 0);
			if ($cid > 0 && !isset($leave_map[$cid])) {
				$leave_map[$cid] = $lr;
			}
		}
	}
}

// 4) โหลดข้อมูลไปราชการที่ได้รับอนุมัติ/อนุญาตวันนี้ (1 query)
$travel_map = array();
$res_ap = $db->select_query("SELECT cat, person, mount, date, date1 FROM " . TB_APPROVAL . " WHERE comment IN ('อนุมัติ','อนุญาต') AND '{$today_esc}' BETWEEN date AND date1 ORDER BY id DESC");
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

$rows = array();
$stat_total = 0;
$stat_in = 0;
$stat_travel = 0;
$stat_leave = 0;
$stat_normal = 0;

foreach ($schools as $sch) {
	$sid   = intval($sch['id']);
	$sname = trim((string)($sch['name'] ?? '-'));
	$dir   = isset($dir_map[$sid]) ? $dir_map[$sid] : null;
	$uid   = $dir ? intval($dir['id']) : 0;
	$dname = $dir ? trim((string)($dir['category_name'] ?? '-')) : '-';
	$posit = $dir ? trim((string)($dir['posit'] ?? '')) : '';

	if ($filter_q !== '' && mb_stripos($dname . ' ' . $sname . ' ' . $posit, $filter_q, 0, 'UTF-8') === false) continue;

	$att = ($uid > 0 && isset($att_map[$uid])) ? $att_map[$uid] : null;
	$la  = ($uid > 0 && isset($leave_map[$uid])) ? $leave_map[$uid] : null;
	$tr  = ($uid > 0 && isset($travel_map[$uid])) ? $travel_map[$uid] : null;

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
		$notes[] = array(
			'text' => 'ลา' . trim((string)($la['la'] ?? '')) . ($range !== '' ? ' (' . $range . ')' : ''),
			'cls'  => 'text-bg-warning text-dark',
			'href' => '',
		);
	}
	if ($tr) {
		$has_travel = true;
		$d1 = !empty($tr['date']) ? thai_date_short(strtotime($tr['date'])) : '';
		$d2 = !empty($tr['date1']) ? thai_date_short(strtotime($tr['date1'])) : '';
		$range = ($d1 !== '' && $d2 !== '' && $d1 !== $d2) ? ($d1 . ' - ' . $d2) : $d1;
		$notes[] = array(
			'text' => 'ไปราชการ' . ($range !== '' ? ' (' . $range . ')' : ''),
			'cls'  => 'text-bg-info text-dark',
			'href' => $uid > 0 ? ('?name=approval&file=checkperson&op=approval_read&id=' . $uid . '&mount=' . urlencode((string)($tr['mount'] ?? ''))) : '',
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

	$stat_total++;
	if ($t_in !== '') $stat_in++;
	if ($has_travel) $stat_travel++;
	elseif ($has_leave) $stat_leave++;
	else $stat_normal++;

	$rows[] = array(
		'name'   => $dname,
		'posit'  => $posit,
		'school' => $sname,
		't_in'   => $t_in,
		't_out'  => $t_out,
		'notes'  => $notes,
	);
}
?>
<div class="container-xl py-3 px-2 px-md-3">
<?php
mo_ui_page_header(
	'การมาปฏิบัติราชการวันนี้ของผู้บริหารโรงเรียน',
	$thai_today,
	array(
		array('label' => 'บุคลากรเขตพื้นที่การศึกษา', 'href' => '?name=user&file=userapproval', 'class' => 'btn-outline-primary'),
		array('label' => '📊 Export Excel', 'href' => 'schapproval.php', 'class' => 'btn-outline-success', 'target' => '_blank'),
		array('label' => '← กลับหน้าหลัก', 'href' => 'index.php', 'class' => 'btn-outline-secondary'),
	)
);
?>

	<!-- สรุปจำนวน + ค้นหา -->
	<div class="card border-0 shadow-sm mb-3">
		<div class="card-body py-3">
			<div class="d-flex flex-wrap gap-2 small mb-3">
				<span class="badge rounded-pill text-bg-light border text-dark px-3 py-2">ทั้งหมด <?= number_format($stat_total) ?> โรงเรียน</span>
				<?php if ($stat_in > 0): ?>
					<span class="badge rounded-pill text-bg-success px-3 py-2">ลงเวลาแล้ว <?= number_format($stat_in) ?> คน</span>
				<?php endif; ?>
				<span class="badge rounded-pill text-bg-info text-dark px-3 py-2">ไปราชการ <?= number_format($stat_travel) ?> คน</span>
				<span class="badge rounded-pill text-bg-warning text-dark px-3 py-2">ลา <?= number_format($stat_leave) ?> คน</span>
				<span class="badge rounded-pill text-bg-secondary px-3 py-2">ปฏิบัติหน้าที่ปกติ <?= number_format($stat_normal) ?> คน</span>
			</div>
			<form method="get" action="index.php" class="row g-2 align-items-center">
				<input type="hidden" name="name" value="user">
				<input type="hidden" name="file" value="schapproval">
				<div class="col-12">
					<div class="input-group input-group-sm">
						<input type="text" name="q" class="form-control" placeholder="ค้นหาชื่อ-สกุลผู้บริหาร หรือชื่อโรงเรียน..." value="<?= mo_e($filter_q) ?>">
						<button type="submit" class="btn btn-outline-primary px-3 fw-semibold">ค้นหา</button>
						<?php if ($filter_q !== ''): ?>
							<a href="?name=user&amp;file=schapproval" class="btn btn-outline-secondary">ล้างค่า</a>
						<?php endif; ?>
					</div>
				</div>
			</form>
		</div>
	</div>

	<?php if (empty($rows)): ?>
		<div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">ไม่พบข้อมูลผู้บริหารโรงเรียนตามเงื่อนไขที่เลือก</div></div>
	<?php else: ?>
		<!-- เดสก์ท็อป -->
		<div class="card shadow-sm border d-none d-lg-block">
			<div class="table-responsive">
				<table class="table table-hover table-striped table-bordered align-middle mb-0 small">
					<thead class="table-light">
						<tr>
							<th class="text-center" style="width:52px;">ที่</th>
							<th>ชื่อ-สกุล</th>
							<th style="width:250px;">โรงเรียน</th>
							<th class="text-center" style="width:110px;">เวลาเข้า</th>
							<th class="text-center" style="width:110px;">เวลาออก</th>
							<th style="width:240px;">หมายเหตุ</th>
						</tr>
					</thead>
					<tbody>
					<?php $i = 1; foreach ($rows as $r): ?>
						<tr>
							<td class="text-center text-muted fw-semibold"><?= $i++ ?></td>
							<td>
								<div class="fw-semibold text-dark"><?= mo_e($r['name']) ?></div>
								<?php if ($r['posit'] !== ''): ?>
									<div class="text-muted" style="font-size:11.5px;"><?= mo_e($r['posit']) ?></div>
								<?php endif; ?>
							</td>
							<td class="text-secondary"><?= mo_e($r['school']) ?></td>
							<td class="text-center text-nowrap text-success fw-semibold"><?= $r['t_in'] !== '' ? mo_e($r['t_in']) : '<span class="text-muted fw-normal">-</span>' ?></td>
							<td class="text-center text-nowrap text-primary fw-semibold"><?= $r['t_out'] !== '' ? mo_e($r['t_out']) : '<span class="text-muted fw-normal">-</span>' ?></td>
							<td>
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
			<?php $i = 1; foreach ($rows as $r): ?>
				<div class="card border-0 shadow-sm mb-2">
					<div class="card-body p-3">
						<div class="mb-1">
							<span class="text-muted small fw-semibold me-1"><?= $i++ ?>.</span>
							<span class="fw-semibold text-dark"><?= mo_e($r['name']) ?></span>
							<?php if ($r['posit'] !== ''): ?>
								<div class="text-muted" style="font-size:11.5px;"><?= mo_e($r['posit']) ?></div>
							<?php endif; ?>
						</div>
						<div class="small text-secondary mb-2">🏫 <?= mo_e($r['school']) ?></div>
						<div class="d-flex flex-wrap align-items-center gap-3 small mb-2">
							<span>เข้า: <strong class="text-success"><?= $r['t_in'] !== '' ? mo_e($r['t_in']) : '-' ?></strong></span>
							<span>ออก: <strong class="text-primary"><?= $r['t_out'] !== '' ? mo_e($r['t_out']) : '-' ?></strong></span>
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
