<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$__u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
$q_u = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$__u_esc}' LIMIT 1");
$cur_u = $db->fetch($q_u);
$uid = intval($cur_u['id'] ?? 0);
$user_name = (string)($cur_u['category_name'] ?? '');

$q_y = $db->select_query("SELECT name FROM " . TB_YEARS_CAT . " ORDER BY id DESC LIMIT 1");
$yr = $q_y ? $db->fetch($q_y) : null;
$year_name = (string)($yr['name'] ?? '');
$year_esc = mysql_real_escape_string($year_name);

$search_q = trim((string)($_REQUEST['search'] ?? ''));
$search_esc = mysql_real_escape_string($search_q);

$where_sql = "(cat='{$uid}' OR posted='{$uid}')";
if ($year_name !== '') {
	$where_sql .= " AND year='{$year_esc}'";
}
if ($search_q !== '') {
	$where_sql .= " AND (idtabain LIKE '%{$search_esc}%' OR tabain LIKE '%{$search_esc}%' OR topic LIKE '%{$search_esc}%' OR group_ska LIKE '%{$search_esc}%')";
}

$limit = 15;
$SUMPAGE = intval($db->num_rows(TB_TKK4, "id", $where_sql));
$page = max(1, intval($_GET['page'] ?? 1));
$totalpage = $SUMPAGE > 0 ? (int)ceil($SUMPAGE / $limit) : 1;
if ($page > $totalpage) $page = $totalpage;
$goto = ($page - 1) * $limit;

$q1 = $db->select_query("SELECT * FROM " . TB_TKK4 . " WHERE {$where_sql} ORDER BY id DESC LIMIT {$goto}, {$limit}");
$rows = array();
while ($q1 && ($r = $db->fetch($q1))) {
	$rows[] = $r;
}
$db->closedb();
$base_url = '?name=tkk4&file=sentschool&category=' . $uid . ($search_q !== '' ? '&search=' . urlencode($search_q) : '');
?>
<div class="container-fluid px-0">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">
				📤 แฟ้มส่งหนังสือราชการของ <?= htmlspecialchars($user_name, ENT_QUOTES, 'UTF-8') ?>
				<span class="badge rounded-pill text-bg-primary align-middle ms-1"><?= number_format($SUMPAGE) ?></span>
			</h4>
			<div class="text-muted small">คลิกที่ชื่อเรื่องเพื่อเปิดดูรายละเอียดและไฟล์แนบ</div>
		</div>
		<div class="d-flex flex-wrap gap-2">
			<a href="export_register_excel.php?type=tkk4&amp;scope=person<?= $search_q !== '' ? '&amp;search=' . urlencode($search_q) : '' ?>" class="btn btn-outline-success btn-sm">📊 ส่งออก Excel</a>
			<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
		</div>
	</div>

	<div class="card border-0 shadow-sm mb-3">
		<div class="card-body py-3">
			<form name="form3" method="post" action="?name=tkk4&file=sentschool&category=<?= $uid ?>" class="row g-2 align-items-center">
				<div class="col-12 col-md-auto">
					<label for="search" class="col-form-label fw-semibold text-secondary small mb-0">🔍 ค้นหาชื่อเรื่อง / เลขทะเบียน</label>
				</div>
				<div class="col-12 col-md">
					<div class="input-group input-group-sm">
						<input name="search" type="text" id="search" class="form-control" placeholder="พิมพ์คำค้นหา..." value="<?= htmlspecialchars($search_q, ENT_QUOTES, 'UTF-8') ?>">
						<button type="submit" name="Submit2" class="btn btn-outline-primary px-3 fw-semibold">ค้นหา</button>
						<?php if ($search_q !== ''): ?>
							<a href="?name=tkk4&file=sentschool&category=<?= $uid ?>" class="btn btn-outline-secondary">ล้างค่า</a>
						<?php endif; ?>
					</div>
				</div>
			</form>
		</div>
	</div>

	<?php if (empty($rows)): ?>
		<div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">ไม่พบรายการหนังสือส่ง</div></div>
	<?php else: ?>
		<!-- เดสก์ท็อป -->
		<div class="card border-0 shadow-sm d-none d-lg-block">
			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0">
					<thead class="table-light border-bottom">
						<tr class="text-secondary small">
							<th style="width:155px;">เลขทะเบียน</th>
							<th>เรื่อง</th>
							<th class="text-center" style="width:165px;">วันที่ส่ง</th>
							<th style="width:200px;">ถึง</th>
							<th class="text-center" style="width:95px;">จัดการ</th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($rows as $r):
						$rid = intval($r['id']);
						$dt = !empty($r['post_date']) ? ThaiTimeConvert($r['post_date'], '', '') : '-';
						$tabain_disp = function_exists('mo_tkk4_format_tabain') ? mo_tkk4_format_tabain($r, true) : (string)($r['tabain'] ?? '-');
						$is_attached = function_exists('mo_tkk4_is_attached') ? mo_tkk4_is_attached($r) : ((string)($r['ska2'] ?? '') === '1' || trim((string)($r['full_text'] ?? '')) !== '');
						$is_waiting_edit = ((string)($r['ska2'] ?? '') === '2');
					?>
						<tr>
							<td class="small fw-medium text-nowrap"><?= htmlspecialchars($tabain_disp, ENT_QUOTES, 'UTF-8') ?></td>
							<td>
								<a href="popup.php?name=tkk4&file=readtkk4_1&id=<?= $rid ?>" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 1024, objectHeight: 720 })" class="highslide text-decoration-none fw-medium text-dark d-inline-flex align-items-start gap-2">
									<img src="images/krut.png" width="15" alt="" class="mt-1 flex-shrink-0">
									<span><?= $r['topic'] ?></span>
								</a>
							</td>
							<td class="text-center small text-muted text-nowrap"><?= $dt ?></td>
							<td class="small text-secondary"><?= htmlspecialchars((string)($r['group_ska'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
							<td class="text-center">
								<?php if (!mo_is_readonly_year()): ?>
									<?php if ($is_waiting_edit): ?>
										<a href="?name=tkk4&amp;file=editschool&amp;op=tkk4_edit&amp;id=<?= $rid ?>" class="btn btn-outline-primary btn-sm py-0 px-2 fw-semibold text-nowrap">✏️ แก้ไข</a>
									<?php elseif (!$is_attached): ?>
										<a href="?name=tkk4&amp;file=addschool&amp;op=tkk4_edit&amp;id=<?= $rid ?>" class="btn btn-primary btn-sm py-0 px-2 fw-semibold text-nowrap">📎 แนบไฟล์</a>
									<?php else: ?>
										<a href="?name=tkk4&amp;file=editbackschool&amp;op=tkk4_edit&amp;id=<?= $rid ?>" class="btn btn-outline-warning btn-sm py-0 px-2 fw-semibold text-nowrap">ดึงกลับ</a>
									<?php endif; ?>
								<?php else: ?>
									<span class="text-muted small">-</span>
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
			<?php foreach ($rows as $r):
				$rid = intval($r['id']);
				$dt = !empty($r['post_date']) ? ThaiTimeConvert($r['post_date'], '', '') : '-';
				$tabain_disp = function_exists('mo_tkk4_format_tabain') ? mo_tkk4_format_tabain($r, true) : (string)($r['tabain'] ?? '-');
				$is_attached = function_exists('mo_tkk4_is_attached') ? mo_tkk4_is_attached($r) : ((string)($r['ska2'] ?? '') === '1' || trim((string)($r['full_text'] ?? '')) !== '');
				$is_waiting_edit = ((string)($r['ska2'] ?? '') === '2');
			?>
				<div class="card border-0 shadow-sm mb-2 rounded-3 mo-mobile-card">
					<div class="card-body p-3">
						<div class="d-flex align-items-center justify-content-between gap-2 mb-1 small text-muted">
							<strong>เลขที่ <?= htmlspecialchars($tabain_disp, ENT_QUOTES, 'UTF-8') ?></strong>
							<span><?= $dt ?></span>
						</div>
						<a href="popup.php?name=tkk4&file=readtkk4_1&id=<?= $rid ?>" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 1024, objectHeight: 720 })" class="highslide text-decoration-none fw-bold text-dark d-block mb-1" style="line-height:1.45;">
							<?= $r['topic'] ?>
						</a>
						<div class="small text-secondary">ถึง: <?= htmlspecialchars((string)($r['group_ska'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></div>
						<?php if (!mo_is_readonly_year()): ?>
							<div class="mt-2 pt-2 border-top">
								<?php if ($is_waiting_edit): ?>
									<a href="?name=tkk4&amp;file=editschool&amp;op=tkk4_edit&amp;id=<?= $rid ?>" class="btn btn-outline-primary btn-sm w-100 py-2 fw-semibold">✏️ แก้ไข</a>
								<?php elseif (!$is_attached): ?>
									<a href="?name=tkk4&amp;file=addschool&amp;op=tkk4_edit&amp;id=<?= $rid ?>" class="btn btn-primary btn-sm w-100 py-2 fw-semibold">📎 แนบไฟล์</a>
								<?php else: ?>
									<a href="?name=tkk4&amp;file=editbackschool&amp;op=tkk4_edit&amp;id=<?= $rid ?>" class="btn btn-outline-warning btn-sm w-100 py-2 fw-semibold">ดึงกลับ</a>
								<?php endif; ?>
							</div>
						<?php endif; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>

		<?php if ($totalpage > 1): ?>
			<nav class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3">
				<div class="text-muted small">หน้า <?= $page ?> / <?= $totalpage ?> (ทั้งหมด <?= number_format($SUMPAGE) ?> เรื่อง)</div>
				<ul class="pagination pagination-sm mb-0">
					<li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="<?= $base_url ?>&amp;page=<?= max(1, $page - 1) ?>">ก่อนหน้า</a></li>
					<?php for ($p = max(1, $page - 2); $p <= min($totalpage, $page + 2); $p++): ?>
						<li class="page-item <?= $p === $page ? 'active' : '' ?>"><a class="page-link" href="<?= $base_url ?>&amp;page=<?= $p ?>"><?= $p ?></a></li>
					<?php endfor; ?>
					<li class="page-item <?= $page >= $totalpage ? 'disabled' : '' ?>"><a class="page-link" href="<?= $base_url ?>&amp;page=<?= min($totalpage, $page + 1) ?>">ถัดไป</a></li>
				</ul>
			</nav>
		<?php endif; ?>
	<?php endif; ?>
</div>
