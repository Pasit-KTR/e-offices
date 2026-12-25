<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$u_esc = mysql_real_escape_string((string)($_SESSION['user_user'] ?? ''));
$q_u   = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$u_esc}' LIMIT 1");
$cur_u = $q_u ? $db->fetch($q_u) : false;
$sch_id = intval($cur_u['sangkad'] ?? 0);

$q_sch = $sch_id > 0 ? $db->select_query("SELECT * FROM " . TB_usersch . " WHERE id='{$sch_id}' LIMIT 1") : false;
$arr['usersch'] = $q_sch ? $db->fetch($q_sch) : false;
$sch_name = trim((string)($arr['usersch']['name'] ?? ''));

$search = trim((string)($_REQUEST['search'] ?? ''));
$s_esc  = mysql_real_escape_string($search);

$limit = 20;
$page = max(1, intval($_GET['page'] ?? 1));
$goto = ($page - 1) * $limit;

$where_join = "c.catno = '{$sch_id}'";
if ($search !== '') {
	$where_join .= " AND (a.topic LIKE '%{$s_esc}%' OR a.posted LIKE '%{$s_esc}%')";
}

$q_cnt = $db->select_query(
	"SELECT COUNT(*) AS cnt FROM " . TB_TKK8_COMMENT . " c "
	. "INNER JOIN " . TB_TKK8 . " a ON a.id = c.tkk8_id "
	. "WHERE {$where_join}"
);
$r_cnt = $q_cnt ? $db->fetch($q_cnt) : false;
$SUMPAGE = intval($r_cnt['cnt'] ?? 0);
$totalpage = ($SUMPAGE > 0) ? (int)ceil($SUMPAGE / $limit) : 1;

$rows = array();
$q_list = $db->select_query(
	"SELECT a.* FROM " . TB_TKK8_COMMENT . " c "
	. "INNER JOIN " . TB_TKK8 . " a ON a.id = c.tkk8_id "
	. "WHERE {$where_join} "
	. "ORDER BY c.tkk8_id DESC LIMIT {$goto}, {$limit}"
);
while ($q_list && ($r = $db->fetch($q_list))) {
	$rows[] = $r;
}
$db->closedb();
?>
<div class="container-fluid px-0">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">
				📨 ทะเบียนรับหนังสือเวียน<?= $sch_name !== '' ? ('ของ' . htmlspecialchars($sch_name, ENT_QUOTES, 'UTF-8')) : '' ?>
				<span class="badge rounded-pill text-bg-primary align-middle ms-1"><?= number_format($SUMPAGE) ?></span>
			</h4>
			<div class="text-muted small">คลิกที่ชื่อเรื่องเพื่อเปิดดูรายละเอียดและเอกสารแนบ</div>
		</div>
		<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
	</div>

	<?php
	$mo_srv_tab_role   = 'od';
	$mo_srv_tab_active = 'tkk8';
	$mo_srv_tab_cat    = $sch_id;
	include __DIR__ . '/../../app/Views/partials/school_recv_tabs.php';
	?>

	<div class="card border-0 shadow-sm mb-3">
		<div class="card-body py-3">
			<form name="form3" method="get" action="index.php" class="row g-2 align-items-center">
				<input type="hidden" name="name" value="tkk8">
				<input type="hidden" name="file" value="rubod">
				<input type="hidden" name="category" value="<?= $sch_id ?>">
				<div class="col-12 col-md-auto">
					<label for="mo-s-tkk8-od" class="col-form-label fw-semibold text-secondary small mb-0">🔍 ค้นหาชื่อเอกสาร / ผู้ส่ง</label>
				</div>
				<div class="col-12 col-md">
					<div class="input-group input-group-sm">
						<input id="mo-s-tkk8-od" name="search" type="text" class="form-control" placeholder="พิมพ์คำค้นหา..." value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
						<button type="submit" class="btn btn-outline-primary px-3 fw-semibold">ค้นหา</button>
						<?php if ($search !== ''): ?>
							<a href="?name=tkk8&amp;file=rubod&amp;category=<?= $sch_id ?>" class="btn btn-outline-secondary">ล้างค่า</a>
						<?php endif; ?>
					</div>
				</div>
			</form>
		</div>
	</div>

	<?php if (empty($rows)): ?>
		<div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">ไม่พบรายการทะเบียนรับหนังสือเวียน</div></div>
	<?php else: ?>
		<!-- เดสก์ท็อป -->
		<div class="card border-0 shadow-sm d-none d-lg-block" style="border-radius:14px;overflow:hidden;">
			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0 small">
					<thead class="table-success">
						<tr>
							<th>เรื่อง</th>
							<th class="text-center" style="width:165px;">ว/ด/ป ที่ส่ง</th>
							<th class="text-center" style="width:210px;">จาก</th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($rows as $r):
						$rid = intval($r['id']);
					?>
						<tr>
							<td>
								<a href="popup.php?name=tkk8&amp;file=readtkk8_2&amp;id=<?= $rid ?>" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 600 })" class="highslide text-decoration-none fw-medium text-dark d-flex align-items-start gap-2">
									<img src="images/krut.png" width="15" alt="" class="mt-1 flex-shrink-0">
									<span><?= htmlspecialchars((string)($r['topic'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></span>
								</a>
							</td>
							<td class="text-center text-muted text-nowrap"><?= !empty($r['post_date']) ? ThaiTimeConvert($r['post_date'], '', '') : '-' ?></td>
							<td class="text-center text-secondary"><?= htmlspecialchars((string)($r['posted'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<!-- มือถือ & แท็บเล็ต -->
		<div class="card border-0 shadow-sm d-lg-none">
			<div class="list-group list-group-flush">
				<?php foreach ($rows as $r):
					$rid = intval($r['id']);
					$dt  = !empty($r['post_date']) ? ThaiTimeConvert($r['post_date'], '', '') : '-';
					$snd = htmlspecialchars((string)($r['posted'] ?? '-'), ENT_QUOTES, 'UTF-8');
				?>
					<div class="list-group-item py-2 px-3">
						<a href="popup.php?name=tkk8&amp;file=readtkk8_2&amp;id=<?= $rid ?>" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 600 })" class="highslide text-decoration-none fw-medium text-dark d-flex align-items-start gap-2 mb-1">
							<img src="images/krut.png" width="15" alt="" class="mt-1 flex-shrink-0">
							<span><?= htmlspecialchars((string)($r['topic'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></span>
						</a>
						<div class="small text-muted ps-4">
							<?= $dt ?> จาก <?= $snd ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>

	<div class="mt-3">
		<?php
		$qs = "?name=tkk8&file=rubod&category=" . $sch_id . ($search !== '' ? "&search=" . urlencode($search) : "");
		SplitPage($page, $totalpage, $qs);
		echo $ShowSumPages;
		echo $ShowPages;
		?>
	</div>
</div>
