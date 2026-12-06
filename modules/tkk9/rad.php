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
$cat_param = intval($_GET['category'] ?? $uid);

$where_sql = "c.catno='{$uid}'";
if ($search_q !== '') {
	$where_sql .= " AND (t.topic LIKE '%{$search_esc}%' OR t.posted LIKE '%{$search_esc}%')";
}

$limit = 20;
$res['cnt'] = $db->select_query(
	"SELECT COUNT(*) AS cnt FROM " . TB_TKK9_COMMENT . " c " .
	"INNER JOIN " . TB_TKK9 . " t ON t.id = c.tkk9_id " .
	"WHERE {$where_sql}"
);
$cnt_row = $res['cnt'] ? $db->fetch($res['cnt']) : array();
$SUMPAGE = intval($cnt_row['cnt'] ?? 0);

$page = max(1, intval($_GET['page'] ?? 1));
$totalpage = $SUMPAGE > 0 ? (int)ceil($SUMPAGE / $limit) : 1;
if ($page > $totalpage) $page = $totalpage;
$goto = ($page - 1) * $limit;

$res['rows'] = $db->select_query(
	"SELECT t.id, t.topic, t.post_date, t.posted " .
	"FROM " . TB_TKK9_COMMENT . " c " .
	"INNER JOIN " . TB_TKK9 . " t ON t.id = c.tkk9_id " .
	"WHERE {$where_sql} " .
	"ORDER BY c.id DESC LIMIT {$goto}, {$limit}"
);
$rows = array();
while ($res['rows'] && ($r = $db->fetch($res['rows']))) {
	$rows[] = $r;
}
$db->closedb();
$base_url = '?name=tkk9&file=rad&op=tkk9_read&category=' . $cat_param . ($search_q !== '' ? '&search=' . urlencode($search_q) : '');
?>
<div class="container-fluid px-0">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">
				📄 ทะเบียนรับเอกสารส่วนบุคคลของ <?= htmlspecialchars($user_name, ENT_QUOTES, 'UTF-8') ?>
				<span class="badge rounded-pill text-bg-primary align-middle ms-1"><?= number_format($SUMPAGE) ?></span>
			</h4>
			<div class="text-muted small">คลิกที่ชื่อเรื่องเพื่อเปิดอ่านรายละเอียดและดาวน์โหลดเอกสารแนบ</div>
		</div>
		<div class="d-flex flex-wrap gap-2">
			<a href="export_register_excel.php?type=tkk9&amp;scope=person_recv<?= $search_q !== '' ? '&amp;search=' . urlencode($search_q) : '' ?>" class="btn btn-outline-success btn-sm">📊 ส่งออก Excel</a>
			<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
		</div>
	</div>

	<div class="card border-0 shadow-sm mb-3">
		<div class="card-body py-3">
			<form name="form3" method="post" action="?name=tkk9&file=rad&op=tkk9_read&category=<?= $cat_param ?>" class="row g-2 align-items-center">
				<div class="col-12 col-md-auto">
					<label for="search" class="col-form-label fw-semibold text-secondary small mb-0">🔍 ค้นหาชื่อเรื่อง / เจ้าของเรื่อง</label>
				</div>
				<div class="col-12 col-md">
					<div class="input-group input-group-sm">
						<input name="search" type="text" id="search" class="form-control" placeholder="พิมพ์คำค้นหา..." value="<?= htmlspecialchars($search_q, ENT_QUOTES, 'UTF-8') ?>">
						<button type="submit" name="Submit2" class="btn btn-outline-primary px-3 fw-semibold">ค้นหา</button>
						<?php if ($search_q !== ''): ?>
							<a href="?name=tkk9&file=rad&op=tkk9_read&category=<?= $cat_param ?>" class="btn btn-outline-secondary">ล้างค่า</a>
						<?php endif; ?>
					</div>
				</div>
			</form>
		</div>
	</div>

	<?php if (empty($rows)): ?>
		<div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">ไม่พบรายการเอกสารส่วนบุคคล</div></div>
	<?php else: ?>
		<!-- เดสก์ท็อป -->
		<div class="card border-0 shadow-sm d-none d-lg-block">
			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0">
					<thead class="table-light border-bottom">
						<tr class="text-secondary small">
							<th>เรื่อง</th>
							<th class="text-center" style="width:180px;">วันที่ส่ง</th>
							<th style="width:240px;">เจ้าของเรื่อง</th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($rows as $r):
						$tid = intval($r['id']);
					?>
						<tr>
							<td>
								<a href="?name=tkk9&file=readtkk9_2&id=<?= $tid ?>" class="text-decoration-none fw-medium text-dark">
									<?= $r['topic'] ?>
								</a>
							</td>
							<td class="text-center small text-muted text-nowrap"><?= ThaiTimeConvert($r['post_date'], '', '') ?></td>
							<td class="small text-secondary"><?= htmlspecialchars((string)($r['posted'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<!-- มือถือ & แท็บเล็ต -->
		<div class="d-lg-none">
			<?php foreach ($rows as $r):
				$tid = intval($r['id']);
			?>
				<div class="card border-0 shadow-sm mb-2">
					<div class="card-body p-3">
						<a href="?name=tkk9&file=readtkk9_2&id=<?= $tid ?>" class="text-decoration-none fw-semibold text-dark d-block mb-2">
							<?= $r['topic'] ?>
						</a>
						<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 text-muted small">
							<span>👤 <?= htmlspecialchars((string)($r['posted'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></span>
							<span class="text-nowrap">📅 <?= ThaiTimeConvert($r['post_date'], '', '') ?></span>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<?php if ($totalpage > 1): ?>
		<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3 px-1">
			<?php
			SplitPage($page, $totalpage, $base_url);
			echo '<div class="small text-muted">' . $ShowSumPages . '</div>';
			echo '<div class="mo-pagination">' . $ShowPages . '</div>';
			?>
		</div>
	<?php endif; ?>
</div>
