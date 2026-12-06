<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$__u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
$res['user'] = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$__u_esc}' LIMIT 1");
$cur_u = $db->fetch($res['user']);
$uid = intval($cur_u['id'] ?? 0);
$user_name = (string)($cur_u['category_name'] ?? '');
$is_raekha = (intval($cur_u['work'] ?? 0) === 9);

$search_q = trim((string)($_REQUEST['search'] ?? ''));
$search_esc = mysql_real_escape_string($search_q);
$cat_param = intval($_GET['category'] ?? $uid);

$where_sql = "cat='{$uid}'";
if ($search_q !== '') {
	$where_sql .= " AND (tabain LIKE '%{$search_esc}%' OR topic LIKE '%{$search_esc}%' OR school LIKE '%{$search_esc}%')";
}

$limit = 20;
$SUMPAGE = intval($db->num_rows(TB_TKK2, "id", $where_sql));
$page = max(1, intval($_GET['page'] ?? 1));
$totalpage = $SUMPAGE > 0 ? (int)ceil($SUMPAGE / $limit) : 1;
if ($page > $totalpage) $page = $totalpage;
$goto = ($page - 1) * $limit;

$res['tkk2'] = $db->select_query("SELECT * FROM " . TB_TKK2 . " WHERE {$where_sql} ORDER BY id DESC LIMIT {$goto}, {$limit}");
$rows = array();
while ($res['tkk2'] && ($r = $db->fetch($res['tkk2']))) {
	$rows[] = $r;
}
$db->closedb();
$base_url = '?name=tkk2&file=indexperson&op=tkk2_read&category=' . $cat_param . ($search_q !== '' ? '&search=' . urlencode($search_q) : '');
?>
<div class="container-fluid px-0">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">
				📥 แฟ้มรับหนังสือราชการของ <?= htmlspecialchars($user_name, ENT_QUOTES, 'UTF-8') ?>
				<span class="badge rounded-pill text-bg-primary align-middle ms-1"><?= number_format($SUMPAGE) ?></span>
			</h4>
			<div class="text-muted small">คลิกที่ชื่อเรื่องเพื่อเปิดดูรายละเอียดและไฟล์แนบ</div>
		</div>
		<div class="d-flex flex-wrap gap-2">
			<a href="export_register_excel.php?type=tkk2&amp;scope=person<?= $search_q !== '' ? '&amp;search=' . urlencode($search_q) : '' ?>" class="btn btn-outline-success btn-sm">📊 ส่งออก Excel</a>
			<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
		</div>
	</div>

	<div class="card border-0 shadow-sm mb-3">
		<div class="card-body py-3">
			<form name="form3" method="post" action="?name=tkk2&file=indexperson&op=tkk2_read&category=<?= $cat_param ?>" class="row g-2 align-items-center">
				<div class="col-12 col-md-auto">
					<label for="search" class="col-form-label fw-semibold text-secondary small mb-0">🔍 ค้นหาเรื่อง / เลขทะเบียน / หน่วยงาน</label>
				</div>
				<div class="col-12 col-md">
					<div class="input-group input-group-sm">
						<input name="search" type="text" id="search" class="form-control" placeholder="พิมพ์คำค้นหา..." value="<?= htmlspecialchars($search_q, ENT_QUOTES, 'UTF-8') ?>">
						<button type="submit" name="Submit2" class="btn btn-outline-primary px-3 fw-semibold">ค้นหา</button>
						<?php if ($search_q !== ''): ?>
							<a href="?name=tkk2&file=indexperson&op=tkk2_read&category=<?= $cat_param ?>" class="btn btn-outline-secondary">ล้างค่า</a>
						<?php endif; ?>
					</div>
				</div>
			</form>
		</div>
	</div>

	<?php if (empty($rows)): ?>
		<div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">ไม่พบรายการหนังสือราชการ</div></div>
	<?php else: ?>
		<!-- เดสก์ท็อป -->
		<div class="card border-0 shadow-sm d-none d-lg-block">
			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0">
					<thead class="table-light border-bottom">
						<tr class="text-secondary small">
							<th class="text-center" style="width:76px;">เลขรับ</th>
							<th style="width:155px;">เลขทะเบียน</th>
							<th>เรื่อง</th>
							<th style="width:210px;">จาก</th>
							<?php if ($is_raekha): ?>
								<th class="text-center" style="width:120px;">สั่งการ</th>
							<?php endif; ?>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($rows as $r):
						$rid = intval($r['id']);
						$praphet = htmlspecialchars((string)($r['praphet'] ?? '1'), ENT_QUOTES, 'UTF-8');
					?>
						<tr>
							<td class="text-center small text-muted"><?= !empty($r['idtabain']) ? htmlspecialchars((string)$r['idtabain'], ENT_QUOTES, 'UTF-8') : $rid ?></td>
							<td class="small fw-medium text-nowrap"><?= htmlspecialchars((string)($r['tabain'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
							<td>
								<a href="popup.php?name=tkk2&file=readtkk2_2&id=<?= $rid ?>" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 600 })" class="highslide text-decoration-none fw-medium text-dark d-inline-flex align-items-start gap-2">
									<img src="myoffice/<?= $praphet ?>.png" width="14" height="14" alt="" class="mt-1 flex-shrink-0">
									<span><?= $r['topic'] ?></span>
								</a>
							</td>
							<td class="small text-secondary"><?= htmlspecialchars((string)($r['school'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
							<?php if ($is_raekha): ?>
								<td class="text-center">
									<?php if (!empty($r['edit'])): ?>
										<a href="javascript:NewWindow('popup2.php?name=tkk2&file=readsang&op=tkk2_edit&id=<?= $rid ?>','acepopup','1024','720','center','front');" class="btn btn-outline-primary btn-sm py-0 px-2">ดูรายละเอียด</a>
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
		</div>

		<!-- มือถือ & แท็บเล็ต -->
		<div class="d-lg-none">
			<?php foreach ($rows as $r):
				$rid = intval($r['id']);
				$praphet = htmlspecialchars((string)($r['praphet'] ?? '1'), ENT_QUOTES, 'UTF-8');
			?>
				<div class="card border-0 shadow-sm mb-2 rounded-3 mo-mobile-card">
					<div class="card-body p-3">
						<div class="d-flex align-items-center justify-content-between gap-2 mb-1 small text-muted">
							<span class="d-inline-flex align-items-center gap-1">
								<img src="myoffice/<?= $praphet ?>.png" width="14" height="14" alt="">
								<strong>เลขที่ <?= htmlspecialchars((string)($r['tabain'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></strong>
							</span>
							<span>รับที่ <?= !empty($r['idtabain']) ? htmlspecialchars((string)$r['idtabain'], ENT_QUOTES, 'UTF-8') : $rid ?></span>
						</div>
						<a href="popup.php?name=tkk2&file=readtkk2_2&id=<?= $rid ?>" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 600 })" class="highslide text-decoration-none fw-bold text-dark d-block mb-1" style="line-height:1.45;">
							<?= $r['topic'] ?>
						</a>
						<div class="small text-secondary">จาก: <?= htmlspecialchars((string)($r['school'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></div>
						<?php if ($is_raekha && !empty($r['edit'])): ?>
							<div class="mt-2 pt-2 border-top">
								<a href="javascript:NewWindow('popup2.php?name=tkk2&file=readsang&op=tkk2_edit&id=<?= $rid ?>','acepopup','1024','720','center','front');" class="btn btn-outline-primary btn-sm w-100 py-2 fw-semibold">ดูรายละเอียดสั่งการ</a>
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
