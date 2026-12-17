<?php
CheckUsersch($_SESSION['usersch_user'], $_SESSION['usersch_pwd']);

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$sch_u_esc = mysql_real_escape_string((string)$_SESSION['usersch_user']);
$q_sch = $db->select_query("SELECT * FROM " . TB_usersch . " WHERE username='{$sch_u_esc}' LIMIT 1");
$arr['usersch'] = $db->fetch($q_sch);
$sch_id   = intval($arr['usersch']['id'] ?? 0);
$sch_name = trim((string)($arr['usersch']['name'] ?? ''));

$search = trim((string)($_REQUEST['search'] ?? ''));
$s_esc  = mysql_real_escape_string($search);

$limit = 20;
$page = max(1, intval($_GET['page'] ?? 1));
$goto = ($page - 1) * $limit;

$where = "posted='{$sch_id}' AND status='2' AND (category IS NULL OR category!='DEL')";
if ($search !== '') {
	$where .= " AND (tabain LIKE '%{$s_esc}%' OR topic LIKE '%{$s_esc}%')";
}

$SUMPAGE = $db->num_rows(TB_TKK2, "id", $where);
$totalpage = ($SUMPAGE > 0) ? (int)ceil($SUMPAGE / $limit) : 1;

$rows = array();
$q_list = $db->select_query("SELECT * FROM " . TB_TKK2 . " WHERE {$where} ORDER BY id DESC LIMIT {$goto}, {$limit}");
while ($q_list && ($r = $db->fetch($q_list))) {
	$rows[] = $r;
}
$db->closedb();
?>
<div class="container-fluid px-0">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">
				📤 ทะเบียนส่งหนังสือถึงเขต<?= $sch_name !== '' ? ('ของ' . htmlspecialchars($sch_name, ENT_QUOTES, 'UTF-8')) : '' ?>
				<span class="badge rounded-pill text-bg-primary align-middle ms-1"><?= number_format($SUMPAGE) ?></span>
			</h4>
			<div class="text-muted small">คลิกที่ชื่อเรื่องเพื่อเปิดดูรายละเอียดหนังสือและสถานะการดำเนินการ</div>
		</div>
		<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
	</div>

	<div class="card border-0 shadow-sm mb-3">
		<div class="card-body py-3">
			<form name="form3" method="get" action="index.php" class="row g-2 align-items-center">
				<input type="hidden" name="name" value="tkk2">
				<input type="hidden" name="file" value="tabainsongarea">
				<input type="hidden" name="category" value="<?= $sch_id ?>">
				<div class="col-12 col-md-auto">
					<label for="mo-s-songarea" class="col-form-label fw-semibold text-secondary small mb-0">🔍 ค้นหาเลขหนังสือ / เรื่อง</label>
				</div>
				<div class="col-12 col-md">
					<div class="input-group input-group-sm">
						<input id="mo-s-songarea" name="search" type="text" class="form-control" placeholder="พิมพ์คำค้นหา..." value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
						<button type="submit" class="btn btn-outline-primary px-3 fw-semibold">ค้นหา</button>
						<?php if ($search !== ''): ?>
							<a href="?name=tkk2&amp;file=tabainsongarea&amp;category=<?= $sch_id ?>" class="btn btn-outline-secondary">ล้างค่า</a>
						<?php endif; ?>
					</div>
				</div>
			</form>
		</div>
	</div>

	<?php if (empty($rows)): ?>
		<div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">ไม่พบรายการทะเบียนส่งหนังสือถึงเขต</div></div>
	<?php else: ?>
		<!-- เดสก์ท็อป -->
		<div class="card border-0 shadow-sm d-none d-lg-block" style="border-radius:14px;overflow:hidden;">
			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0 small">
					<thead class="table-success">
						<tr>
							<th class="text-center" style="width:76px;">เลขรับเขต</th>
							<th style="width:155px;">เลขหนังสือ</th>
							<th class="text-center" style="width:54px;">ประเภท</th>
							<th>เรื่อง</th>
							<th class="text-center" style="width:165px;">ว/ด/ป ที่ส่ง</th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($rows as $r):
						$rid = intval($r['id']);
						$pr  = htmlspecialchars((string)($r['praphet'] ?? '1'), ENT_QUOTES, 'UTF-8');
					?>
						<tr>
							<td class="text-center text-muted fw-semibold"><?= htmlspecialchars((string)($r['idtabain'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
							<td class="fw-medium text-nowrap"><?= htmlspecialchars((string)($r['tabain'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
							<td class="text-center"><img src="myoffice/<?= $pr ?>.png" width="16" height="16" alt=""></td>
							<td>
								<a href="popup.php?name=tkk2&amp;file=readtkk2_3&amp;id=<?= $rid ?>" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 600 })" class="highslide text-decoration-none fw-medium text-dark">
									<?= $r['topic'] ?>
								</a>
							</td>
							<td class="text-center text-muted text-nowrap"><?= !empty($r['post_date']) ? ThaiTimeConvert($r['post_date'], '', '') : '-' ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<!-- มือถือ & แท็บเล็ต: แสดงเฉพาะ เลขหนังสือ / ประเภท / เรื่อง -->
		<div class="card border-0 shadow-sm d-lg-none">
			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0 small">
					<thead class="table-light border-bottom">
						<tr class="text-secondary">
							<th class="text-nowrap" style="width:105px;">เลขหนังสือ</th>
							<th class="text-center text-nowrap" style="width:44px;">ประเภท</th>
							<th>เรื่อง</th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($rows as $r):
						$rid = intval($r['id']);
						$pr  = htmlspecialchars((string)($r['praphet'] ?? '1'), ENT_QUOTES, 'UTF-8');
					?>
						<tr>
							<td class="fw-medium text-nowrap"><?= htmlspecialchars((string)($r['tabain'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
							<td class="text-center"><img src="myoffice/<?= $pr ?>.png" width="16" height="16" alt=""></td>
							<td>
								<a href="popup.php?name=tkk2&amp;file=readtkk2_3&amp;id=<?= $rid ?>" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 600 })" class="highslide text-decoration-none fw-medium text-dark">
									<?= $r['topic'] ?>
								</a>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
	<?php endif; ?>

	<div class="mt-3">
		<?php
		$qs = "?name=tkk2&file=tabainsongarea&category=" . $sch_id . ($search !== '' ? "&search=" . urlencode($search) : "");
		SplitPage($page, $totalpage, $qs);
		echo $ShowSumPages;
		echo $ShowPages;
		?>
	</div>
</div>
