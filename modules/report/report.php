<?php
mo_require_any_login();

$working_id = intval($_GET['working'] ?? 0);
$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);

// ตรวจสอบสิทธิ์: ผู้บริหาร Lv 1-2 (work=2,3) หรือ Admin ดูได้ทุกกลุ่ม, ผอ.กลุ่ม/เจ้าหน้าที่ ดูได้เฉพาะกลุ่มของตัวเอง
$can_view_all_groups = !empty($_SESSION['admin_user']);
if (!empty($_SESSION['user_user'])) {
	$__me_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
	$res_me = $db->select_query("SELECT work, working FROM `" . TB_user . "` WHERE username='{$__me_esc}' LIMIT 1");
	$me_row = $res_me ? $db->fetch($res_me) : null;
	if ($me_row) {
		$me_work = intval($me_row['work'] ?? 0);
		$me_wg   = intval($me_row['working'] ?? 0);
		if (in_array($me_work, array(2, 3), true)) {
			$can_view_all_groups = true;
		} elseif (!$can_view_all_groups && $me_wg > 0) {
			$working_id = $me_wg;
		}
	}
}

$wg_name = 'บุคลากรทั้งหมด';
if ($working_id > 0) {
	$res_wg = $db->select_query("SELECT category_name FROM `" . TB_WORKING_CAT . "` WHERE id='{$working_id}' LIMIT 1");
	$wg_row = $res_wg ? $db->fetch($res_wg) : null;
	if ($wg_row && !empty($wg_row['category_name'])) {
		$wg_name = trim((string)$wg_row['category_name']);
	}
}

$__col_s = $db->select_query("SHOW COLUMNS FROM `" . TB_user . "` LIKE 'sort_order'");
$__order_u = ($__col_s && $db->fetch($__col_s))
	? "working ASC, (CASE WHEN sort_order > 0 THEN 0 ELSE 1 END) ASC, sort_order ASC, level ASC, id ASC"
	: "working ASC, level ASC, id ASC";

$where_u = "status='1'";
if ($working_id > 0) {
	$where_u .= " AND working='{$working_id}'";
} else {
	$where_u .= " AND level > 3";
}

$users = array();
$uids  = array();
$res_u = $db->select_query("SELECT id, category_name, posit, pageview FROM `" . TB_user . "` WHERE {$where_u} ORDER BY {$__order_u} LIMIT 250");
while ($res_u && ($u = $db->fetch($res_u))) {
	$uid = intval($u['id']);
	$users[] = $u;
	$uids[]  = $uid;
}

$t1_map = array();
$t4_map = array();
$t2_cat_map = array();
$t2_pend_map = array();

if (!empty($uids)) {
	$in_num = implode(',', $uids);
	$in_str = "'" . implode("','", $uids) . "'";

	$res_1 = $db->select_query("SELECT posted, COUNT(*) AS total, SUM(CASE WHEN rabob='30' THEN 1 ELSE 0 END) AS done FROM `" . TB_TKK1 . "` WHERE posted IN ({$in_str}) GROUP BY posted");
	while ($res_1 && ($r = $db->fetch($res_1))) {
		$t1_map[intval($r['posted'])] = array('total' => intval($r['total']), 'done' => intval($r['done']));
	}

	$res_4 = $db->select_query("SELECT cat, COUNT(*) AS total, SUM(CASE WHEN ska2='1' THEN 1 ELSE 0 END) AS done FROM `" . TB_TKK4 . "` WHERE cat IN ({$in_str}) GROUP BY cat");
	while ($res_4 && ($r = $db->fetch($res_4))) {
		$t4_map[intval($r['cat'])] = array('total' => intval($r['total']), 'done' => intval($r['done']));
	}

	$res_2a = $db->select_query("SELECT cat, COUNT(*) AS total FROM `" . TB_TKK2 . "` WHERE cat IN ({$in_str}) GROUP BY cat");
	while ($res_2a && ($r = $db->fetch($res_2a))) {
		$t2_cat_map[intval($r['cat'])] = intval($r['total']);
	}

	$res_2b = $db->select_query("SELECT category, COUNT(*) AS pending FROM `" . TB_TKK2 . "` WHERE category IN ({$in_str}) GROUP BY category");
	while ($res_2b && ($r = $db->fetch($res_2b))) {
		$t2_pend_map[intval($r['category'])] = intval($r['pending']);
	}
}
$db->closedb();
?>
<div class="container-xl py-3 px-2 px-md-3">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">
				👤 ผลการปฏิบัติงานรายบุคคล
				<span class="badge rounded-pill text-bg-primary align-middle ms-1"><?= count($users) ?> คน</span>
			</h4>
			<div class="text-muted small">🏢 <?= htmlspecialchars($wg_name, ENT_QUOTES, 'UTF-8') ?> · พ.ศ. <?= htmlspecialchars((string)MO_ACTIVE_YEAR, ENT_QUOTES, 'UTF-8') ?></div>
		</div>
		<div class="d-flex gap-2">
			<?php if ($can_view_all_groups): ?>
				<a href="?name=report&amp;file=report1" class="btn btn-outline-primary btn-sm">&larr; กลับหน้ารายงานรายกลุ่ม</a>
			<?php endif; ?>
			<a href="index.php" class="btn btn-outline-secondary btn-sm">หน้าหลัก</a>
		</div>
	</div>

	<?php if (empty($users)): ?>
		<div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">ไม่พบรายชื่อบุคลากรในกลุ่มนี้</div></div>
	<?php else: ?>
		<!-- เดสก์ท็อป -->
		<div class="card border-0 shadow-sm d-none d-lg-block">
			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0 small">
					<thead class="table-light border-bottom">
						<tr class="text-secondary">
							<th class="text-center" style="width:48px;">ที่</th>
							<th>ชื่อ - นามสกุล</th>
							<th class="text-center" style="width:82px;">เข้าระบบ</th>
							<th class="text-center" style="width:105px;">ทะเบียนบันทึก</th>
							<th class="text-center" style="width:115px;">แฟ้มรอดำเนินการ</th>
							<th class="text-center" style="width:95px;">ทะเบียนส่ง</th>
							<th class="text-center" style="width:100px;">ยังไม่จัดเก็บ</th>
							<th class="text-center" style="width:95px;">ทะเบียนรับ</th>
							<th class="text-center" style="width:85px;">ยังไม่รับ</th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($users as $i => $u):
						$uid     = intval($u['id']);
						$ban1    = $t1_map[$uid]['done']  ?? 0;
						$ban_p   = max(0, ($t1_map[$uid]['total'] ?? 0) - $ban1);
						$sent    = $t4_map[$uid]['total'] ?? 0;
						$sent_p  = max(0, $sent - ($t4_map[$uid]['done'] ?? 0));
						$rab     = $t2_cat_map[$uid] ?? 0;
						$rab_p   = $t2_pend_map[$uid] ?? 0;
					?>
						<tr>
							<td class="text-center text-muted fw-semibold"><?= $i + 1 ?></td>
							<td>
								<div class="fw-semibold text-dark"><?= htmlspecialchars((string)$u['category_name'], ENT_QUOTES, 'UTF-8') ?></div>
								<?php if (!empty($u['posit'])): ?>
									<div class="text-muted" style="font-size:11.5px;"><?= htmlspecialchars((string)$u['posit'], ENT_QUOTES, 'UTF-8') ?></div>
								<?php endif; ?>
							</td>
							<td class="text-center text-muted"><?= number_format(intval($u['pageview'] ?? 0)) ?></td>
							<td class="text-center fw-semibold">
								<a href="?name=report&amp;file=detail&amp;type=tkk1&amp;status=done&amp;uid=<?= $uid ?>&amp;working=<?= $working_id ?>" class="text-decoration-none text-primary"><?= number_format($ban1) ?></a>
							</td>
							<td class="text-center">
								<a href="?name=report&amp;file=detail&amp;type=tkk1&amp;status=pending&amp;uid=<?= $uid ?>&amp;working=<?= $working_id ?>" class="text-decoration-none">
									<?php if ($ban_p > 0): ?><span class="badge rounded-pill text-bg-danger"><?= number_format($ban_p) ?></span><?php else: ?><span class="text-muted">0</span><?php endif; ?>
								</a>
							</td>
							<td class="text-center fw-semibold">
								<a href="?name=report&amp;file=detail&amp;type=tkk4&amp;status=all&amp;uid=<?= $uid ?>&amp;working=<?= $working_id ?>" class="text-decoration-none text-primary"><?= number_format($sent) ?></a>
							</td>
							<td class="text-center">
								<a href="?name=report&amp;file=detail&amp;type=tkk4&amp;status=pending&amp;uid=<?= $uid ?>&amp;working=<?= $working_id ?>" class="text-decoration-none">
									<?php if ($sent_p > 0): ?><span class="badge rounded-pill text-bg-danger"><?= number_format($sent_p) ?></span><?php else: ?><span class="text-muted">0</span><?php endif; ?>
								</a>
							</td>
							<td class="text-center">
								<a href="?name=report&amp;file=detail&amp;type=tkk2&amp;status=all&amp;uid=<?= $uid ?>&amp;working=<?= $working_id ?>" class="fw-semibold text-decoration-none text-primary"><?= number_format($rab) ?></a>
							</td>
							<td class="text-center">
								<a href="?name=report&amp;file=detail&amp;type=tkk2&amp;status=pending&amp;uid=<?= $uid ?>&amp;working=<?= $working_id ?>" class="text-decoration-none">
									<?php if ($rab_p > 0): ?><span class="badge rounded-pill text-bg-danger"><?= number_format($rab_p) ?></span><?php else: ?><span class="text-muted">0</span><?php endif; ?>
								</a>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<!-- มือถือ & แท็บเล็ต -->
		<div class="d-lg-none">
			<?php foreach ($users as $i => $u):
				$uid     = intval($u['id']);
				$ban1    = $t1_map[$uid]['done']  ?? 0;
				$ban_p   = max(0, ($t1_map[$uid]['total'] ?? 0) - $ban1);
				$sent    = $t4_map[$uid]['total'] ?? 0;
				$sent_p  = max(0, $sent - ($t4_map[$uid]['done'] ?? 0));
				$rab     = $t2_cat_map[$uid] ?? 0;
				$rab_p   = $t2_pend_map[$uid] ?? 0;
			?>
				<div class="card border-0 shadow-sm mb-2">
					<div class="card-body p-3">
						<div class="d-flex justify-content-between align-items-start gap-2 mb-2">
							<div>
								<div class="fw-bold text-dark"><?= ($i + 1) ?>. <?= htmlspecialchars((string)$u['category_name'], ENT_QUOTES, 'UTF-8') ?></div>
								<?php if (!empty($u['posit'])): ?>
									<div class="text-muted small"><?= htmlspecialchars((string)$u['posit'], ENT_QUOTES, 'UTF-8') ?></div>
								<?php endif; ?>
							</div>
							<span class="badge rounded-pill text-bg-light border text-secondary">เข้าระบบ <?= number_format(intval($u['pageview'] ?? 0)) ?></span>
						</div>
						<div class="row row-cols-3 g-2 text-center">
							<div class="col">
								<div class="border rounded p-2 bg-light-subtle">
									<div class="text-muted" style="font-size:11px;">บันทึก</div>
									<div class="fw-bold"><a href="?name=report&amp;file=detail&amp;type=tkk1&amp;status=done&amp;uid=<?= $uid ?>&amp;working=<?= $working_id ?>" class="text-decoration-none text-primary"><?= number_format($ban1) ?></a></div>
									<div style="font-size:11px;"><a href="?name=report&amp;file=detail&amp;type=tkk1&amp;status=pending&amp;uid=<?= $uid ?>&amp;working=<?= $working_id ?>" class="text-decoration-none <?= $ban_p > 0 ? 'text-danger fw-semibold' : 'text-muted' ?>">รอ <?= number_format($ban_p) ?></a></div>
								</div>
							</div>
							<div class="col">
								<div class="border rounded p-2 bg-light-subtle">
									<div class="text-muted" style="font-size:11px;">ส่ง</div>
									<div class="fw-bold"><a href="?name=report&amp;file=detail&amp;type=tkk4&amp;status=all&amp;uid=<?= $uid ?>&amp;working=<?= $working_id ?>" class="text-decoration-none text-primary"><?= number_format($sent) ?></a></div>
									<div style="font-size:11px;"><a href="?name=report&amp;file=detail&amp;type=tkk4&amp;status=pending&amp;uid=<?= $uid ?>&amp;working=<?= $working_id ?>" class="text-decoration-none <?= $sent_p > 0 ? 'text-danger fw-semibold' : 'text-muted' ?>">ค้าง <?= number_format($sent_p) ?></a></div>
								</div>
							</div>
							<div class="col">
								<div class="border rounded p-2 bg-light-subtle">
									<div class="text-muted" style="font-size:11px;">รับ</div>
									<div class="fw-bold"><a href="?name=report&amp;file=detail&amp;type=tkk2&amp;status=all&amp;uid=<?= $uid ?>&amp;working=<?= $working_id ?>" class="text-decoration-none text-primary"><?= number_format($rab) ?></a></div>
									<div style="font-size:11px;">
										<a href="?name=report&amp;file=detail&amp;type=tkk2&amp;status=pending&amp;uid=<?= $uid ?>&amp;working=<?= $working_id ?>" class="text-decoration-none <?= $rab_p > 0 ? 'text-danger fw-semibold' : 'text-muted' ?>">ยังไม่รับ <?= number_format($rab_p) ?></a>
									</div>
								</div>
							</div>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>
