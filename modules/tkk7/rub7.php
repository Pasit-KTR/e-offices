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

$where_join = "c.catno = '{$sch_id}'";
if ($search !== '') {
	$where_join .= " AND (a.tabain LIKE '%{$s_esc}%' OR a.topic LIKE '%{$s_esc}%')";
}

$q_cnt = $db->select_query(
	"SELECT COUNT(*) AS cnt FROM " . TB_TKK7_COMMENT . " c "
	. "INNER JOIN " . TB_TKK7 . " a ON a.id = c.tkk7_id "
	. "WHERE {$where_join}"
);
$r_cnt = $q_cnt ? $db->fetch($q_cnt) : false;
$SUMPAGE = intval($r_cnt['cnt'] ?? 0);
$totalpage = ($SUMPAGE > 0) ? (int)ceil($SUMPAGE / $limit) : 1;

$rows = array();
$sender_sch_ids = array();
$q_list = $db->select_query(
	"SELECT a.* FROM " . TB_TKK7_COMMENT . " c "
	. "INNER JOIN " . TB_TKK7 . " a ON a.id = c.tkk7_id "
	. "WHERE {$where_join} "
	. "ORDER BY c.tkk7_id DESC LIMIT {$goto}, {$limit}"
);
while ($q_list && ($r = $db->fetch($q_list))) {
	$rows[] = $r;
	$pid = intval($r['posted'] ?? 0);
	if ($pid > 0) $sender_sch_ids[$pid] = $pid;
}

$sender_schools = array();
if (!empty($sender_sch_ids)) {
	$id_list = implode(',', array_map('intval', $sender_sch_ids));
	$q_s = $db->select_query("SELECT id, name FROM " . TB_usersch . " WHERE id IN ({$id_list})");
	while ($q_s && ($sr = $db->fetch($q_s))) {
		$sender_schools[intval($sr['id'])] = trim((string)$sr['name']);
	}
}
$db->closedb();
?>
<div class="container-fluid px-0">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">
				📥 ทะเบียนรับหนังสือจากโรงเรียน<?= $sch_name !== '' ? ('ของ' . htmlspecialchars($sch_name, ENT_QUOTES, 'UTF-8')) : '' ?>
				<span class="badge rounded-pill text-bg-primary align-middle ms-1"><?= number_format($SUMPAGE) ?></span>
			</h4>
			<div class="text-muted small">คลิกที่ชื่อเรื่องเพื่อเปิดดูรายละเอียดหนังสือและไฟล์แนบ</div>
		</div>
		<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
	</div>

	<div class="card border-0 shadow-sm mb-3">
		<div class="card-body py-3">
			<form name="form3" method="get" action="index.php" class="row g-2 align-items-center">
				<input type="hidden" name="name" value="tkk7">
				<input type="hidden" name="file" value="rub7">
				<input type="hidden" name="category" value="<?= $sch_id ?>">
				<div class="col-12 col-md-auto">
					<label for="mo-s-rub7" class="col-form-label fw-semibold text-secondary small mb-0">🔍 ค้นหาเลขหนังสือ / เรื่อง</label>
				</div>
				<div class="col-12 col-md">
					<div class="input-group input-group-sm">
						<input id="mo-s-rub7" name="search" type="text" class="form-control" placeholder="พิมพ์คำค้นหา..." value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
						<button type="submit" class="btn btn-outline-primary px-3 fw-semibold">ค้นหา</button>
						<?php if ($search !== ''): ?>
							<a href="?name=tkk7&amp;file=rub7&amp;category=<?= $sch_id ?>" class="btn btn-outline-secondary">ล้างค่า</a>
						<?php endif; ?>
					</div>
				</div>
			</form>
		</div>
	</div>

	<?php if (empty($rows)): ?>
		<div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">ไม่พบรายการทะเบียนรับหนังสือจากโรงเรียน</div></div>
	<?php else: ?>
		<!-- เดสก์ท็อป -->
		<div class="card border-0 shadow-sm d-none d-lg-block" style="border-radius:14px;overflow:hidden;">
			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0 small">
					<thead class="table-success">
						<tr>
							<th style="width:150px;">เลขหนังสือ</th>
							<th class="text-center" style="width:54px;">ประเภท</th>
							<th>เรื่อง</th>
							<th class="text-center" style="width:210px;">จาก</th>
							<th class="text-center" style="width:95px;">สถานะ</th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($rows as $r):
						$rid = intval($r['id']);
						$pr  = htmlspecialchars((string)($r['praphet'] ?? '1'), ENT_QUOTES, 'UTF-8');
						$from_sch = $sender_schools[intval($r['posted'] ?? 0)] ?? '-';
					?>
						<tr>
							<td class="fw-medium text-nowrap"><?= htmlspecialchars((string)($r['tabain'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
							<td class="text-center"><img src="myoffice/<?= $pr ?>.png" width="16" height="16" alt=""></td>
							<td>
								<a href="popup.php?name=tkk7&amp;file=readtkk7_2&amp;id=<?= $rid ?>" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 600 })" class="highslide text-decoration-none fw-medium text-dark">
									<?= $r['topic'] ?>
								</a>
							</td>
							<td class="text-center text-secondary"><?= htmlspecialchars($from_sch, ENT_QUOTES, 'UTF-8') ?></td>
							<td class="text-center"><span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">รับแล้ว</span></td>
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
								<a href="popup.php?name=tkk7&amp;file=readtkk7_2&amp;id=<?= $rid ?>" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 600 })" class="highslide text-decoration-none fw-medium text-dark">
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
		$qs = "?name=tkk7&file=rub7&category=" . $sch_id . ($search !== '' ? "&search=" . urlencode($search) : "");
		SplitPage($page, $totalpage, $qs);
		echo $ShowSumPages;
		echo $ShowPages;
		?>
	</div>
</div>
