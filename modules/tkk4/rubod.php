<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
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
	$where_join .= " AND (a.idtabain LIKE '%{$s_esc}%' OR a.tabain LIKE '%{$s_esc}%' OR a.topic LIKE '%{$s_esc}%')";
}

$q_cnt = $db->select_query(
	"SELECT COUNT(*) AS cnt FROM " . TB_TKK4_COMMENT . " c "
	. "INNER JOIN " . TB_TKK4 . " a ON a.id = c.tkk4_id "
	. "WHERE {$where_join}"
);
$r_cnt = $q_cnt ? $db->fetch($q_cnt) : false;
$SUMPAGE = intval($r_cnt['cnt'] ?? 0);
$totalpage = ($SUMPAGE > 0) ? (int)ceil($SUMPAGE / $limit) : 1;

$rows = array();
$sender_ids = array();
$q_list = $db->select_query(
	"SELECT a.* FROM " . TB_TKK4_COMMENT . " c "
	. "INNER JOIN " . TB_TKK4 . " a ON a.id = c.tkk4_id "
	. "WHERE {$where_join} "
	. "ORDER BY c.tkk4_id DESC LIMIT {$goto}, {$limit}"
);
while ($q_list && ($r = $db->fetch($q_list))) {
	$rows[] = $r;
	$cid = intval($r['cat'] ?? 0);
	if ($cid > 0) $sender_ids[$cid] = $cid;
}

$senders = array();
if (!empty($sender_ids)) {
	$id_list = implode(',', array_map('intval', $sender_ids));
	$q_su = $db->select_query("SELECT id, category_name, tel FROM " . TB_user . " WHERE id IN ({$id_list})");
	while ($q_su && ($su = $db->fetch($q_su))) {
		$senders[intval($su['id'])] = array(
			'name' => trim((string)($su['category_name'] ?? '')),
			'tel'  => trim((string)($su['tel'] ?? '')),
		);
	}
}
$db->closedb();
?>
<div class="container-fluid px-0">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">
				📥 ทะเบียนรับหนังสือจากเขต<?= $sch_name !== '' ? ('ของ' . htmlspecialchars($sch_name, ENT_QUOTES, 'UTF-8')) : '' ?>
				<span class="badge rounded-pill text-bg-primary align-middle ms-1"><?= number_format($SUMPAGE) ?></span>
			</h4>
			<div class="text-muted small">คลิกที่ชื่อเรื่องเพื่อเปิดดูรายละเอียดหนังสือและไฟล์แนบ</div>
		</div>
		<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
	</div>

	<?php
	$mo_srv_tab_role   = 'od';
	$mo_srv_tab_active = 'tkk4';
	$mo_srv_tab_cat    = $sch_id;
	include __DIR__ . '/../../app/Views/partials/school_recv_tabs.php';
	?>

	<div class="card border-0 shadow-sm mb-3">
		<div class="card-body py-3">
			<form name="form3" method="get" action="index.php" class="row g-2 align-items-center">
				<input type="hidden" name="name" value="tkk4">
				<input type="hidden" name="file" value="rubod">
				<input type="hidden" name="category" value="<?= $sch_id ?>">
				<div class="col-12 col-md-auto">
					<label for="mo-s-rubod" class="col-form-label fw-semibold text-secondary small mb-0">🔍 ค้นหาเลขหนังสือ / เรื่อง</label>
				</div>
				<div class="col-12 col-md">
					<div class="input-group input-group-sm">
						<input id="mo-s-rubod" name="search" type="text" class="form-control" placeholder="พิมพ์คำค้นหา..." value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
						<button type="submit" class="btn btn-outline-primary px-3 fw-semibold">ค้นหา</button>
						<?php if ($search !== ''): ?>
							<a href="?name=tkk4&amp;file=rubod&amp;category=<?= $sch_id ?>" class="btn btn-outline-secondary">ล้างค่า</a>
						<?php endif; ?>
					</div>
				</div>
			</form>
		</div>
	</div>

	<?php if (empty($rows)): ?>
		<div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">ไม่พบรายการทะเบียนรับหนังสือจากเขต</div></div>
	<?php else: ?>
		<!-- เดสก์ท็อป -->
		<div class="card border-0 shadow-sm d-none d-lg-block" style="border-radius:14px;overflow:hidden;">
			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0 small">
					<thead class="table-success">
						<tr>
							<th style="width:155px;">เลขหนังสือ</th>
							<th class="text-center" style="width:54px;">ประเภท</th>
							<th>เรื่อง</th>
							<th class="text-center" style="width:155px;">ว/ด/ป ที่ส่ง</th>
							<th class="text-center" style="width:200px;">จาก</th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($rows as $r):
						$rid = intval($r['id']);
						$cid = intval($r['cat'] ?? 0);
						$pr  = htmlspecialchars((string)($r['praphet'] ?? '1'), ENT_QUOTES, 'UTF-8');
						$tabain = function_exists('mo_tkk4_format_tabain') ? mo_tkk4_format_tabain($r, false) : trim((string)($r['tabain'] ?? ''));
						$tabain_disp = ($tabain !== '' && $tabain !== '-' && strpos($tabain, 'ศธ') !== 0) ? ('ศธ ' . $tabain) : ($tabain !== '' ? $tabain : '-');
						$s_name = $senders[$cid]['name'] ?? '-';
						$s_tel  = $senders[$cid]['tel'] ?? '';
					?>
						<tr>
							<td class="fw-medium text-nowrap"><?= htmlspecialchars($tabain_disp, ENT_QUOTES, 'UTF-8') ?></td>
							<td class="text-center"><img src="myoffice/<?= $pr ?>.png" width="16" height="16" alt=""></td>
							<td>
								<a href="popup.php?name=tkk4&amp;file=readtkk4_od&amp;id=<?= $rid ?>" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 600 })" class="highslide text-decoration-none fw-medium text-dark">
									<?= $r['topic'] ?>
								</a>
							</td>
							<td class="text-center text-muted text-nowrap"><?= !empty($r['post_date']) ? ThaiTimeConvert($r['post_date'], '', '') : '-' ?></td>
							<td class="text-center">
								<div class="fw-medium text-dark"><?= htmlspecialchars($s_name, ENT_QUOTES, 'UTF-8') ?></div>
								<?php if ($s_tel !== ''): ?>
									<div class="text-muted" style="font-size:0.78rem;">โทร : <?= htmlspecialchars($s_tel, ENT_QUOTES, 'UTF-8') ?></div>
								<?php endif; ?>
							</td>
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
						$tabain = function_exists('mo_tkk4_format_tabain') ? mo_tkk4_format_tabain($r, false) : trim((string)($r['tabain'] ?? ''));
						$tabain_disp = ($tabain !== '' && $tabain !== '-' && strpos($tabain, 'ศธ') !== 0) ? ('ศธ ' . $tabain) : ($tabain !== '' ? $tabain : '-');
					?>
						<tr>
							<td class="fw-medium text-nowrap"><?= htmlspecialchars($tabain_disp, ENT_QUOTES, 'UTF-8') ?></td>
							<td class="text-center"><img src="myoffice/<?= $pr ?>.png" width="16" height="16" alt=""></td>
							<td>
								<a href="popup.php?name=tkk4&amp;file=readtkk4_od&amp;id=<?= $rid ?>" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 600 })" class="highslide text-decoration-none fw-medium text-dark">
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
		$qs = "?name=tkk4&file=rubod&category=" . $sch_id . ($search !== '' ? "&search=" . urlencode($search) : "");
		SplitPage($page, $totalpage, $qs);
		echo $ShowSumPages;
		echo $ShowPages;
		?>
	</div>
</div>
