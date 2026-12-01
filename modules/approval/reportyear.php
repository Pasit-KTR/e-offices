<?php
mo_require_any_login();

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);

$sangkad_id = !empty($_GET['sangkad']) ? intval($_GET['sangkad']) : 0;
$cur_user = null;
$cur_uid = 0;
if (!empty($_SESSION['user_user'])) {
	$u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
	$q_cu = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$u_esc}' LIMIT 1");
	$cur_user = $q_cu ? $db->fetch($q_cu) : null;
	$cur_uid = intval($cur_user['id'] ?? 0);
	if ($sangkad_id <= 0 && !empty($cur_user['sangkad'])) {
		$sangkad_id = intval($cur_user['sangkad']);
	}
} elseif (!empty($_SESSION['usersch_user']) && $sangkad_id <= 0) {
	$su_esc = mysql_real_escape_string((string)$_SESSION['usersch_user']);
	$q_su = $db->select_query("SELECT id FROM " . TB_usersch . " WHERE username='{$su_esc}' LIMIT 1");
	$r_su = $q_su ? $db->fetch($q_su) : null;
	$sangkad_id = intval($r_su['id'] ?? 0);
}

$school_name = '';
if ($sangkad_id > 0) {
	$q_sch = $db->select_query("SELECT name FROM " . TB_usersch . " WHERE id='{$sangkad_id}' LIMIT 1");
	$r_sch = $q_sch ? $db->fetch($q_sch) : null;
	$school_name = trim((string)($r_sch['name'] ?? ''));
}

// ดึงรายชื่อบุคลากร/ผอ. ที่ปฏิบัติหน้าที่อยู่ในโรงเรียน (ไม่รวม status=2)
$user_where = ($sangkad_id > 0) ? "WHERE sangkad='{$sangkad_id}' AND status!='2'" : "WHERE status!='2'";
$q_users = $db->select_query("SELECT id, category_name, posit, level FROM " . TB_user . " {$user_where} ORDER BY level ASC, id ASC");
$stat_users = array();
$school_user_ids = array();
while ($q_users && ($ur = $db->fetch($q_users))) {
	$uid_i = intval($ur['id']);
	$school_user_ids[] = $uid_i;
	$months = array();
	for ($m = 1; $m <= 12; $m++) {
		$months[$m] = array('cnt' => 0, 'days' => 0.0);
	}
	$q_m = mysql_query(
		"SELECT SUBSTRING(`date`, 6, 2) AS mm, COUNT(*) AS cnt, SUM(day3) AS days "
		. "FROM " . TB_APPROVAL . " "
		. "WHERE cat='{$uid_i}' AND comment='อนุมัติ' AND `date` LIKE '____-__-__' "
		. "GROUP BY SUBSTRING(`date`, 6, 2)"
	);
	while ($q_m && ($mr = mysql_fetch_assoc($q_m))) {
		$mm = intval($mr['mm'] ?? 0);
		if ($mm >= 1 && $mm <= 12) {
			$months[$mm] = array(
				'cnt'  => intval($mr['cnt'] ?? 0),
				'days' => (float)($mr['days'] ?? 0),
			);
		}
	}
	$stat_users[] = array(
		'id'     => $uid_i,
		'name'   => trim((string)($ur['category_name'] ?? '')),
		'months' => $months,
	);
}

// ส่วนที่ 2: ทะเบียนขอไปราชการ (ยุบจาก mytabain.php มาต่อใต้สถิติ)
$search_q = trim((string)($_REQUEST['search'] ?? ''));
$search_esc = mysql_real_escape_string($search_q);
$is_ro = mo_is_readonly_year();
$is_logged_user = ($cur_uid > 0);
$add_href = (intval($cur_user['level'] ?? 0) === 3)
	? '?name=approval&amp;file=addkru&amp;op=approval_add'
	: '?name=approval&amp;file=add&amp;op=approval_add';

$app_where = '1=0';
if ($is_logged_user) {
	$app_where = "(cat='{$cur_uid}' OR person LIKE '%,{$cur_uid},%')";
} elseif (!empty($school_user_ids)) {
	$id_csv = implode(',', array_map('intval', $school_user_ids));
	$app_where = "cat IN ({$id_csv})";
}
if ($search_q !== '' && $app_where !== '1=0') {
	$app_where .= " AND (rachakan LIKE '%{$search_esc}%' OR name LIKE '%{$search_esc}%')";
}

$limit = 15;
$SUMPAGE = ($app_where !== '1=0') ? intval($db->num_rows(TB_APPROVAL, "id", $app_where)) : 0;
$page = max(1, intval($_GET['Page'] ?? ($_GET['page'] ?? 1)));
$totalpage = $SUMPAGE > 0 ? (int)ceil($SUMPAGE / $limit) : 1;
if ($page > $totalpage) $page = $totalpage;
$goto = ($page - 1) * $limit;

$app_rows = array();
if ($SUMPAGE > 0) {
	$q_app = $db->select_query("SELECT * FROM " . TB_APPROVAL . " WHERE {$app_where} ORDER BY id DESC LIMIT {$goto}, {$limit}");
	while ($q_app && ($r = $db->fetch($q_app))) {
		$app_rows[] = $r;
	}
}
$db->closedb();

$base_url = '?name=approval&amp;file=reportyear' . ($sangkad_id > 0 ? '&amp;sangkad=' . $sangkad_id : '') . ($search_q !== '' ? '&amp;search=' . urlencode($search_q) : '');
$month_labels = array(1 => 'ม.ค.', 2 => 'ก.พ.', 3 => 'มี.ค.', 4 => 'เม.ย.', 5 => 'พ.ค.', 6 => 'มิ.ย.', 7 => 'ก.ค.', 8 => 'ส.ค.', 9 => 'ก.ย.', 10 => 'ต.ค.', 11 => 'พ.ย.', 12 => 'ธ.ค.');
?>
<div class="container-fluid px-0">
	<!-- ส่วนที่ 1: สถิติไปราชการของโรงเรียน -->
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">
				📊 สถิติไปราชการ<?= $school_name !== '' ? ('ของ' . htmlspecialchars($school_name, ENT_QUOTES, 'UTF-8')) : '' ?>
			</h4>
			<div class="text-muted small">คลิกที่ตัวเลขแต่ละเดือนเพื่อดูรายละเอียดการไปราชการที่ได้รับอนุมัติ</div>
		</div>
		<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
	</div>

	<div class="card border-0 shadow-sm mb-4" style="border-radius:14px;overflow:hidden;">
		<div class="table-responsive">
			<table class="table table-bordered table-hover align-middle mb-0 small text-center">
				<thead class="table-primary">
					<tr>
						<th rowspan="2" class="align-middle" style="width:44px;">ที่</th>
						<th rowspan="2" class="align-middle text-start" style="min-width:170px;">ชื่อ - นามสกุล</th>
						<?php foreach ($month_labels as $ml): ?>
							<th colspan="2"><?= $ml ?></th>
						<?php endforeach; ?>
					</tr>
					<tr>
						<?php for ($m = 1; $m <= 12; $m++): ?>
							<th style="width:36px;">ครั้ง</th>
							<th style="width:36px;">วัน</th>
						<?php endfor; ?>
					</tr>
				</thead>
				<tbody>
				<?php if (empty($stat_users)): ?>
					<tr><td colspan="26" class="text-muted py-4">ไม่พบข้อมูลบุคลากรในสังกัดนี้</td></tr>
				<?php else: ?>
					<?php $idx = 1; foreach ($stat_users as $su): ?>
					<tr>
						<td><?= $idx++ ?></td>
						<td class="text-start fw-semibold text-nowrap"><?= htmlspecialchars($su['name'], ENT_QUOTES, 'UTF-8') ?></td>
						<?php for ($m = 1; $m <= 12; $m++):
							$mc = $su['months'][$m]['cnt'];
							$md = $su['months'][$m]['days'];
							$mhref = '?name=approval&amp;file=mount' . $m . '&amp;op=approval_read&amp;date=' . $m . '&amp;id=' . $su['id'];
						?>
							<td><a href="<?= $mhref ?>" class="text-danger text-decoration-none fw-semibold"><?= number_format($mc) ?></a></td>
							<td><a href="<?= $mhref ?>" class="text-primary text-decoration-none fw-semibold"><?= round($md, 1) ?></a></td>
						<?php endfor; ?>
					</tr>
					<?php endforeach; ?>
				<?php endif; ?>
				</tbody>
			</table>
		</div>
	</div>

	<!-- ส่วนที่ 2: ทะเบียนขอไปราชการ -->
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h5 class="mb-0 fw-bold text-dark">
				✈️ ทะเบียนขอไปราชการ<?= $is_logged_user && !empty($cur_user['category_name']) ? ('ของ ' . htmlspecialchars((string)$cur_user['category_name'], ENT_QUOTES, 'UTF-8')) : '' ?>
				<span class="badge rounded-pill text-bg-primary align-middle ms-1"><?= number_format($SUMPAGE) ?></span>
			</h5>
			<div class="text-muted small">คลิกที่ชื่อเรื่องเพื่อเปิดดูรายละเอียดและสั่งพิมพ์</div>
		</div>
		<?php if ($is_logged_user && !$is_ro): ?>
			<a href="<?= $add_href ?>" class="btn btn-outline-primary btn-sm fw-semibold">+ ขอไปราชการ</a>
		<?php endif; ?>
	</div>

	<div class="card border-0 shadow-sm mb-3">
		<div class="card-body py-3">
			<form method="get" action="index.php" class="row g-2 align-items-center">
				<input type="hidden" name="name" value="approval">
				<input type="hidden" name="file" value="reportyear">
				<?php if ($sangkad_id > 0): ?>
					<input type="hidden" name="sangkad" value="<?= $sangkad_id ?>">
				<?php endif; ?>
				<div class="col-12 col-md-auto">
					<label for="search" class="col-form-label fw-semibold text-secondary small mb-0">🔍 ค้นหาเรื่องที่ไปราชการ</label>
				</div>
				<div class="col-12 col-md">
					<div class="input-group input-group-sm">
						<input name="search" type="text" id="search" class="form-control" placeholder="พิมพ์คำค้นหา..." value="<?= htmlspecialchars($search_q, ENT_QUOTES, 'UTF-8') ?>">
						<button type="submit" class="btn btn-outline-primary px-3 fw-semibold">ค้นหา</button>
						<?php if ($search_q !== ''): ?>
							<a href="?name=approval&amp;file=reportyear<?= $sangkad_id > 0 ? '&amp;sangkad=' . $sangkad_id : '' ?>" class="btn btn-outline-secondary">ล้างค่า</a>
						<?php endif; ?>
					</div>
				</div>
			</form>
		</div>
	</div>

	<?php if (empty($app_rows)): ?>
		<div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-4">ไม่พบรายการขอไปราชการ</div></div>
	<?php else: ?>
		<form action="?name=approval&amp;file=mydel&amp;op=approval_del&amp;action=multidel" name="myform" method="post">
			<input type="hidden" name="ACTION" value="approval_del">
			<div class="card border-0 shadow-sm" style="border-radius:14px;overflow:hidden;">
				<div class="table-responsive">
					<table class="table table-hover align-middle mb-0">
						<thead class="table-light border-bottom">
							<tr class="text-secondary small">
								<th class="text-center" style="width:66px;">ที่</th>
								<th>เรื่อง</th>
								<th class="text-center" style="width:175px;">วัน/เดือน/ปี</th>
								<th class="d-none d-md-table-cell" style="width:175px;">ผู้ขออนุญาต</th>
								<th class="text-center" style="width:115px;">สถานะ</th>
								<th class="text-center d-none d-sm-table-cell" style="width:76px;">จัดเก็บ</th>
								<?php if ($is_logged_user && !$is_ro): ?>
									<th class="text-center" style="width:62px;">ลบ</th>
								<?php endif; ?>
							</tr>
						</thead>
						<tbody>
						<?php foreach ($app_rows as $r):
							$rid = intval($r['id']);
							$d1 = !empty($r['date']) ? thai_date_short(strtotime($r['date'])) : '-';
							$d2 = !empty($r['date1']) ? thai_date_short(strtotime($r['date1'])) : '-';
							$st = trim((string)($r['comment'] ?? ''));
							$st_cls = ($st === 'อนุมัติ') ? 'text-bg-success' : (($st === 'ไม่อนุมัติ') ? 'text-bg-danger' : 'text-bg-info text-dark');
							$is_archived = ((string)($r['category'] ?? '') === 'o');
							$can_del = ($is_logged_user && !$is_ro && intval($r['cat'] ?? 0) === $cur_uid);
						?>
							<tr>
								<td class="text-center small text-muted"><?= $rid ?></td>
								<td>
									<a href="javascript:NewWindow('popup2.php?name=approval&file=readapproval&id=<?= $rid ?>','acepopup','1024','720','center','front');" class="text-decoration-none fw-medium text-dark">
										<?= $r['rachakan'] ?>
									</a>
									<div class="d-md-none small text-muted mt-1"><?= htmlspecialchars((string)($r['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
								</td>
								<td class="text-center small text-nowrap"><?= $d1 ?> - <?= $d2 ?></td>
								<td class="small text-secondary d-none d-md-table-cell"><?= htmlspecialchars((string)($r['name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
								<td class="text-center">
									<?php if ($st !== ''): ?>
										<span class="badge rounded-pill <?= $st_cls ?> fw-normal"><?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?></span>
									<?php else: ?>
										<span class="badge rounded-pill text-bg-light text-muted border fw-normal">รอดำเนินการ</span>
									<?php endif; ?>
								</td>
								<td class="text-center d-none d-sm-table-cell">
									<?php if ($is_archived): ?>
										<span class="badge rounded-pill text-bg-success bg-opacity-10 text-success border border-success-subtle">แล้ว</span>
									<?php else: ?>
										<span class="text-muted small">รอ</span>
									<?php endif; ?>
								</td>
								<?php if ($is_logged_user && !$is_ro): ?>
									<td class="text-center">
										<?php if ($can_del): ?>
											<input type="checkbox" class="form-check-input m-0" name="list[]" value="<?= $rid ?>" aria-label="เลือกลบ">
										<?php else: ?>
											<span class="text-muted small">-</span>
										<?php endif; ?>
									</td>
								<?php endif; ?>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				</div>
				<?php if ($is_logged_user && !$is_ro): ?>
					<div class="card-footer bg-white border-top d-flex justify-content-end py-2 px-3">
						<button type="submit" class="btn btn-outline-danger btn-sm px-3 fw-semibold" onclick="return confirm('ยืนยันการลบรายการที่เลือก?');">
							ลบเอกสารที่เลือก
						</button>
					</div>
				<?php endif; ?>
			</div>
		</form>

		<?php if ($totalpage > 1): ?>
			<nav class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3">
				<div class="text-muted small">หน้า <?= $page ?> / <?= $totalpage ?> (ทั้งหมด <?= number_format($SUMPAGE) ?> เรื่อง)</div>
				<ul class="pagination pagination-sm mb-0">
					<li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="<?= $base_url ?>&amp;Page=<?= max(1, $page - 1) ?>">ก่อนหน้า</a></li>
					<?php for ($p = max(1, $page - 2); $p <= min($totalpage, $page + 2); $p++): ?>
						<li class="page-item <?= $p === $page ? 'active' : '' ?>"><a class="page-link" href="<?= $base_url ?>&amp;Page=<?= $p ?>"><?= $p ?></a></li>
					<?php endfor; ?>
					<li class="page-item <?= $page >= $totalpage ? 'disabled' : '' ?>"><a class="page-link" href="<?= $base_url ?>&amp;Page=<?= min($totalpage, $page + 1) ?>">ถัดไป</a></li>
				</ul>
			</nav>
		<?php endif; ?>
	<?php endif; ?>
</div>
