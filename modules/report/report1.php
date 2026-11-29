<?php
mo_require_any_login();

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);

// 1) ดึงกลุ่มงานทั้งหมด (เรียงตามลำดับกลุ่มงานใน working_cat)
$groups = array();
$res_wg = $db->select_query("SELECT id, category_name FROM `" . TB_WORKING_CAT . "` WHERE status='1' ORDER BY " . mo_workgroup_order_sql());
while ($res_wg && ($w = $db->fetch($res_wg))) {
	$groups[] = array(
		'id'   => intval($w['id']),
		'name' => trim((string)$w['category_name']),
	);
}

// 2) สรุปบันทึกข้อความ (tkk1) แยกตามชื่อกลุ่ม (1 query)
$tkk1_map = array();
$res_1 = $db->select_query("SELECT kom, COUNT(*) AS total, SUM(CASE WHEN rabob='30' THEN 1 ELSE 0 END) AS done FROM `" . TB_TKK1 . "` GROUP BY kom");
while ($res_1 && ($r = $db->fetch($res_1))) {
	$k = trim((string)($r['kom'] ?? ''));
	if ($k !== '') {
		$tkk1_map[$k] = array('total' => intval($r['total']), 'done' => intval($r['done']));
	}
}

// 3) สรุปทะเบียนส่ง (tkk4) แยกตามรหัสกลุ่ม (1 query)
$tkk4_map = array();
$res_4 = $db->select_query("SELECT kom, COUNT(*) AS total, SUM(CASE WHEN ska2='' OR ska2 IS NULL THEN 1 ELSE 0 END) AS pending FROM `" . TB_TKK4 . "` GROUP BY kom");
while ($res_4 && ($r = $db->fetch($res_4))) {
	$k = trim((string)($r['kom'] ?? ''));
	if ($k !== '') {
		$tkk4_map[$k] = array('total' => intval($r['total']), 'pending' => intval($r['pending']));
	}
}

// 4) สรุปทะเบียนรับ (tkk2) แยกตาม group_ska (รองรับทั้งรหัสกลุ่มและชื่อกลุ่ม) (1 query)
$tkk2_map = array();
$res_2 = $db->select_query("SELECT group_ska, COUNT(*) AS total, SUM(CASE WHEN category='o' THEN 1 ELSE 0 END) AS done FROM `" . TB_TKK2 . "` GROUP BY group_ska");
while ($res_2 && ($r = $db->fetch($res_2))) {
	$k = trim((string)($r['group_ska'] ?? ''));
	if ($k !== '') {
		$tkk2_map[$k] = array('total' => intval($r['total']), 'done' => intval($r['done']));
	}
}
$db->closedb();

$rows = array();
$sum = array('t1_done' => 0, 't1_pend' => 0, 't4_tot' => 0, 't4_pend' => 0, 't2_tot' => 0, 't2_pend' => 0);
foreach ($groups as $g) {
	$gid   = (string)$g['id'];
	$gname = $g['name'];

	$t1_tot  = $tkk1_map[$gname]['total'] ?? 0;
	$t1_done = $tkk1_map[$gname]['done']  ?? 0;
	$t1_pend = max(0, $t1_tot - $t1_done);

	$t4_tot  = ($tkk4_map[$gid]['total']   ?? 0) + ($tkk4_map[$gname]['total']   ?? 0);
	$t4_pend = ($tkk4_map[$gid]['pending'] ?? 0) + ($tkk4_map[$gname]['pending'] ?? 0);

	$t2_tot  = ($tkk2_map[$gid]['total'] ?? 0) + ($tkk2_map[$gname]['total'] ?? 0);
	$t2_done = ($tkk2_map[$gid]['done']  ?? 0) + ($tkk2_map[$gname]['done']  ?? 0);
	$t2_pend = max(0, $t2_tot - $t2_done);

	$sum['t1_done'] += $t1_done;
	$sum['t1_pend'] += $t1_pend;
	$sum['t4_tot']  += $t4_tot;
	$sum['t4_pend'] += $t4_pend;
	$sum['t2_tot']  += $t2_tot;
	$sum['t2_pend'] += $t2_pend;

	$rows[] = array(
		'id'      => $g['id'],
		'name'    => $gname,
		't1_done' => $t1_done,
		't1_pend' => $t1_pend,
		't4_tot'  => $t4_tot,
		't4_pend' => $t4_pend,
		't2_tot'  => $t2_tot,
		't2_pend' => $t2_pend,
	);
}
?>
<div class="container-xl py-3 px-2 px-md-3">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">
				📊 รายงานผลการดำเนินงานของกลุ่ม
				<span class="badge rounded-pill text-bg-light border text-secondary align-middle ms-1">พ.ศ. <?= htmlspecialchars((string)MO_ACTIVE_YEAR, ENT_QUOTES, 'UTF-8') ?></span>
			</h4>
			<div class="text-muted small">คลิกที่ชื่อกลุ่มเพื่อตรวจสอบผลการปฏิบัติงานของบุคลากรรายบุคคล</div>
		</div>
		<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
	</div>

	<!-- สรุปภาพรวมทั้งสำนักงาน -->
	<div class="row row-cols-1 row-cols-md-3 g-2 g-md-3 mb-3">
		<div class="col">
			<div class="card border-0 shadow-sm h-100">
				<div class="card-body py-3 px-3 d-flex align-items-center justify-content-between">
					<div>
						<div class="text-muted small fw-semibold">📄 ทะเบียนบันทึกข้อความ</div>
						<div class="fs-4 fw-bold text-primary"><?= number_format($sum['t1_done']) ?></div>
					</div>
					<div class="text-end">
						<div class="small text-muted">รอดำเนินการ</div>
						<span class="badge rounded-pill <?= $sum['t1_pend'] > 0 ? 'text-bg-danger' : 'text-bg-success' ?> fs-6"><?= number_format($sum['t1_pend']) ?></span>
					</div>
				</div>
			</div>
		</div>
		<div class="col">
			<div class="card border-0 shadow-sm h-100">
				<div class="card-body py-3 px-3 d-flex align-items-center justify-content-between">
					<div>
						<div class="text-muted small fw-semibold">📤 ทะเบียนส่งหนังสือ</div>
						<div class="fs-4 fw-bold text-primary"><?= number_format($sum['t4_tot']) ?></div>
					</div>
					<div class="text-end">
						<div class="small text-muted">รอแนบไฟล์</div>
						<span class="badge rounded-pill <?= $sum['t4_pend'] > 0 ? 'text-bg-danger' : 'text-bg-success' ?> fs-6"><?= number_format($sum['t4_pend']) ?></span>
					</div>
				</div>
			</div>
		</div>
		<div class="col">
			<div class="card border-0 shadow-sm h-100">
				<div class="card-body py-3 px-3 d-flex align-items-center justify-content-between">
					<div>
						<div class="text-muted small fw-semibold">📥 ทะเบียนรับหนังสือ</div>
						<div class="fs-4 fw-bold text-primary"><?= number_format($sum['t2_tot']) ?></div>
					</div>
					<div class="text-end">
						<div class="small text-muted">รอดำเนินการ</div>
						<span class="badge rounded-pill <?= $sum['t2_pend'] > 0 ? 'text-bg-danger' : 'text-bg-success' ?> fs-6"><?= number_format($sum['t2_pend']) ?></span>
					</div>
				</div>
			</div>
		</div>
	</div>

	<?php if (empty($rows)): ?>
		<div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">ไม่พบข้อมูลกลุ่มงาน</div></div>
	<?php else: ?>
		<!-- เดสก์ท็อป -->
		<div class="card border-0 shadow-sm d-none d-lg-block">
			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0 small">
					<thead class="table-light border-bottom">
						<tr class="text-secondary">
							<th class="text-center" style="width:52px;">ที่</th>
							<th>ชื่อกลุ่มงาน</th>
							<th class="text-center" style="width:115px;">ทะเบียนบันทึก</th>
							<th class="text-center" style="width:115px;">รอดำเนินการ</th>
							<th class="text-center" style="width:115px;">ทะเบียนส่ง</th>
							<th class="text-center" style="width:115px;">รอแนบไฟล์</th>
							<th class="text-center" style="width:115px;">ทะเบียนรับ</th>
							<th class="text-center" style="width:115px;">รอดำเนินการ</th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($rows as $i => $r):
						$gid = (int)$r['id'];
					?>
						<tr>
							<td class="text-center text-muted fw-semibold"><?= $i + 1 ?></td>
							<td>
								<a href="?name=report&amp;file=report&amp;working=<?= $gid ?>" class="fw-semibold text-decoration-none text-dark d-inline-flex align-items-center gap-1">
									<span>🏢 <?= htmlspecialchars($r['name'], ENT_QUOTES, 'UTF-8') ?></span>
									<span class="text-primary small">&rsaquo;</span>
								</a>
							</td>
							<td class="text-center fw-semibold">
								<a href="?name=report&amp;file=detail&amp;type=tkk1&amp;status=done&amp;working=<?= $gid ?>" class="text-decoration-none text-primary"><?= number_format($r['t1_done']) ?></a>
							</td>
							<td class="text-center">
								<a href="?name=report&amp;file=detail&amp;type=tkk1&amp;status=pending&amp;working=<?= $gid ?>" class="text-decoration-none">
									<?php if ($r['t1_pend'] > 0): ?><span class="badge rounded-pill text-bg-danger"><?= number_format($r['t1_pend']) ?></span><?php else: ?><span class="text-muted">0</span><?php endif; ?>
								</a>
							</td>
							<td class="text-center fw-semibold">
								<a href="?name=report&amp;file=detail&amp;type=tkk4&amp;status=all&amp;working=<?= $gid ?>" class="text-decoration-none text-primary"><?= number_format($r['t4_tot']) ?></a>
							</td>
							<td class="text-center">
								<a href="?name=report&amp;file=detail&amp;type=tkk4&amp;status=pending&amp;working=<?= $gid ?>" class="text-decoration-none">
									<?php if ($r['t4_pend'] > 0): ?><span class="badge rounded-pill text-bg-danger"><?= number_format($r['t4_pend']) ?></span><?php else: ?><span class="text-muted">0</span><?php endif; ?>
								</a>
							</td>
							<td class="text-center fw-semibold">
								<a href="?name=report&amp;file=detail&amp;type=tkk2&amp;status=all&amp;working=<?= $gid ?>" class="text-decoration-none text-primary"><?= number_format($r['t2_tot']) ?></a>
							</td>
							<td class="text-center">
								<a href="?name=report&amp;file=detail&amp;type=tkk2&amp;status=pending&amp;working=<?= $gid ?>" class="text-decoration-none">
									<?php if ($r['t2_pend'] > 0): ?><span class="badge rounded-pill text-bg-danger"><?= number_format($r['t2_pend']) ?></span><?php else: ?><span class="text-muted">0</span><?php endif; ?>
								</a>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
					<tfoot class="table-light fw-bold border-top">
						<tr>
							<td colspan="2" class="text-end">รวมทั้งสำนักงาน</td>
							<td class="text-center text-primary"><?= number_format($sum['t1_done']) ?></td>
							<td class="text-center text-danger"><?= number_format($sum['t1_pend']) ?></td>
							<td class="text-center text-primary"><?= number_format($sum['t4_tot']) ?></td>
							<td class="text-center text-danger"><?= number_format($sum['t4_pend']) ?></td>
							<td class="text-center text-primary"><?= number_format($sum['t2_tot']) ?></td>
							<td class="text-center text-danger"><?= number_format($sum['t2_pend']) ?></td>
						</tr>
					</tfoot>
				</table>
			</div>
		</div>

		<!-- มือถือ & แท็บเล็ต -->
		<div class="d-lg-none">
			<?php foreach ($rows as $i => $r): ?>
				<div class="card border-0 shadow-sm mb-2">
					<div class="card-body p-3">
						<div class="d-flex align-items-center justify-content-between gap-2 mb-2">
							<a href="?name=report&amp;file=report&amp;working=<?= $r['id'] ?>" class="fw-bold text-primary text-decoration-none">
								<?= ($i + 1) ?>. <?= htmlspecialchars($r['name'], ENT_QUOTES, 'UTF-8') ?>
							</a>
							<a href="?name=report&amp;file=report&amp;working=<?= $r['id'] ?>" class="btn btn-outline-primary btn-sm py-0 px-2 text-nowrap">รายบุคคล &rsaquo;</a>
						</div>
						<div class="row row-cols-3 g-2 text-center">
							<div class="col">
								<div class="border rounded p-2 bg-light-subtle">
									<div class="text-muted" style="font-size:11px;">บันทึก</div>
									<div class="fw-bold"><a href="?name=report&amp;file=detail&amp;type=tkk1&amp;status=done&amp;working=<?= (int)$r['id'] ?>" class="text-decoration-none text-primary"><?= number_format($r['t1_done']) ?></a></div>
									<div style="font-size:11px;"><a href="?name=report&amp;file=detail&amp;type=tkk1&amp;status=pending&amp;working=<?= (int)$r['id'] ?>" class="text-decoration-none <?= $r['t1_pend'] > 0 ? 'text-danger fw-semibold' : 'text-muted' ?>">รอ <?= number_format($r['t1_pend']) ?></a></div>
								</div>
							</div>
							<div class="col">
								<div class="border rounded p-2 bg-light-subtle">
									<div class="text-muted" style="font-size:11px;">ส่ง</div>
									<div class="fw-bold"><a href="?name=report&amp;file=detail&amp;type=tkk4&amp;status=all&amp;working=<?= (int)$r['id'] ?>" class="text-decoration-none text-primary"><?= number_format($r['t4_tot']) ?></a></div>
									<div style="font-size:11px;"><a href="?name=report&amp;file=detail&amp;type=tkk4&amp;status=pending&amp;working=<?= (int)$r['id'] ?>" class="text-decoration-none <?= $r['t4_pend'] > 0 ? 'text-danger fw-semibold' : 'text-muted' ?>">รอไฟล์ <?= number_format($r['t4_pend']) ?></a></div>
								</div>
							</div>
							<div class="col">
								<div class="border rounded p-2 bg-light-subtle">
									<div class="text-muted" style="font-size:11px;">รับ</div>
									<div class="fw-bold"><a href="?name=report&amp;file=detail&amp;type=tkk2&amp;status=all&amp;working=<?= (int)$r['id'] ?>" class="text-decoration-none text-primary"><?= number_format($r['t2_tot']) ?></a></div>
									<div style="font-size:11px;"><a href="?name=report&amp;file=detail&amp;type=tkk2&amp;status=pending&amp;working=<?= (int)$r['id'] ?>" class="text-decoration-none <?= $r['t2_pend'] > 0 ? 'text-danger fw-semibold' : 'text-muted' ?>">รอ <?= number_format($r['t2_pend']) ?></a></div>
								</div>
							</div>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>
