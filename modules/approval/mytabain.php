<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$__u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
$res['user'] = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$__u_esc}' LIMIT 1");
$cur_u = $db->fetch($res['user']);
$uid = intval($cur_u['id'] ?? 0);
$user_name = (string)($cur_u['category_name'] ?? '');

$search_q = trim((string)($_REQUEST['search'] ?? ''));
$search_esc = mysql_real_escape_string($search_q);

$where_sql = "(cat='{$uid}' OR person LIKE '%,{$uid},%')";
if ($search_q !== '') {
	$where_sql .= " AND (rachakan LIKE '%{$search_esc}%' OR name LIKE '%{$search_esc}%')";
}

$limit = 15;
$SUMPAGE = intval($db->num_rows(TB_APPROVAL, "id", $where_sql));
$page = max(1, intval($_GET['Page'] ?? ($_GET['page'] ?? 1)));
$totalpage = $SUMPAGE > 0 ? (int)ceil($SUMPAGE / $limit) : 1;
if ($page > $totalpage) $page = $totalpage;
$goto = ($page - 1) * $limit;

$res_app = $db->select_query("SELECT * FROM " . TB_APPROVAL . " WHERE {$where_sql} ORDER BY id DESC LIMIT {$goto}, {$limit}");
$rows = array();
while ($res_app && ($r = $db->fetch($res_app))) {
	$rows[] = $r;
}
$db->closedb();
$base_url = '?name=approval&file=mytabain&op=approval_read&id=' . $uid . ($search_q !== '' ? '&search=' . urlencode($search_q) : '');
$is_ro = mo_is_readonly_year();
?>
<div class="container-fluid px-0">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">
				✈️ ทะเบียนหนังสือขอไปราชการของ <?= htmlspecialchars($user_name, ENT_QUOTES, 'UTF-8') ?>
				<span class="badge rounded-pill text-bg-primary align-middle ms-1"><?= number_format($SUMPAGE) ?></span>
			</h4>
			<div class="text-muted small">คลิกที่ชื่อเรื่องเพื่อเปิดดูรายละเอียดและสั่งพิมพ์</div>
		</div>
		<div class="d-flex flex-wrap gap-2">
			<?php if (!$is_ro): ?>
				<a href="?name=approval&amp;file=add&amp;op=approval_add" class="btn btn-outline-primary btn-sm">+ ขอไปราชการ</a>
			<?php endif; ?>
			<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
		</div>
	</div>

	<div class="card border-0 shadow-sm mb-3">
		<div class="card-body py-3">
			<form method="post" action="?name=approval&file=mytabain&op=approval_read&id=<?= $uid ?>" class="row g-2 align-items-center">
				<div class="col-12 col-md-auto">
					<label for="search" class="col-form-label fw-semibold text-secondary small mb-0">🔍 ค้นหาเรื่องที่ไปราชการ</label>
				</div>
				<div class="col-12 col-md">
					<div class="input-group input-group-sm">
						<input name="search" type="text" id="search" class="form-control" placeholder="พิมพ์คำค้นหา..." value="<?= htmlspecialchars($search_q, ENT_QUOTES, 'UTF-8') ?>">
						<button type="submit" name="Submit2" class="btn btn-outline-primary px-3 fw-semibold">ค้นหา</button>
						<?php if ($search_q !== ''): ?>
							<a href="?name=approval&file=mytabain&op=approval_read&id=<?= $uid ?>" class="btn btn-outline-secondary">ล้างค่า</a>
						<?php endif; ?>
					</div>
				</div>
			</form>
		</div>
	</div>

	<?php if (empty($rows)): ?>
		<div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">ไม่พบรายการขอไปราชการ</div></div>
	<?php else: ?>
		<form action="?name=approval&file=mydel&op=approval_del&action=multidel" name="myform" method="post">
			<input type="hidden" name="ACTION" value="approval_del">
			<div class="card border-0 shadow-sm">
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
								<?php if (!$is_ro): ?>
									<th class="text-center" style="width:62px;">ลบ</th>
								<?php endif; ?>
							</tr>
						</thead>
						<tbody>
						<?php $has_deletable = false; foreach ($rows as $r):
							$rid = intval($r['id']);
							$d1 = !empty($r['date']) ? thai_date_short(strtotime($r['date'])) : '-';
							$d2 = !empty($r['date1']) ? thai_date_short(strtotime($r['date1'])) : '-';
							$st = trim((string)($r['comment'] ?? ''));
							$st_cls = ($st === 'อนุมัติ') ? 'text-bg-success' : (($st === 'ไม่อนุมัติ') ? 'text-bg-danger' : 'text-bg-info text-dark');
							$is_archived = ((string)($r['category'] ?? '') === 'o');
							$is_decided = in_array($st, array('อนุมัติ', 'ไม่อนุมัติ'), true);
							$can_del = (!$is_ro && intval($r['cat'] ?? 0) === $uid && !$is_decided);
							if ($can_del) $has_deletable = true;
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
								<?php if (!$is_ro): ?>
									<td class="text-center">
										<?php if ($can_del): ?>
											<input type="checkbox" class="form-check-input m-0" name="list[]" value="<?= $rid ?>" aria-label="เลือกลบ">
										<?php elseif ($is_decided): ?>
											<span class="text-muted small" title="พิจารณาแล้ว ไม่สามารถลบได้">🔒</span>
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
				<?php if (!$is_ro && $has_deletable): ?>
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
