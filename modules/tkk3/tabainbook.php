<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$res['year'] = $db->select_query("SELECT * FROM " . TB_YEARS_CAT . " ORDER BY id DESC LIMIT 1");
$arr['year'] = $db->fetch($res['year']);
$year_name = (string)($arr['year']['name'] ?? '');

$search = trim((string)($_REQUEST['search'] ?? ''));
$s_esc  = mysql_real_escape_string($search);
$y_esc  = mysql_real_escape_string($year_name);

$limit = 20;
$SUMPAGE = $db->num_rows(TB_TKK3, "id", "topic LIKE '%{$s_esc}%' AND year='{$y_esc}'");
$page = max(1, intval($_GET['page'] ?? 1));
$rt = $SUMPAGE % $limit;
$totalpage = ($rt != 0) ? (int)(floor($SUMPAGE / $limit) + 1) : (int)floor($SUMPAGE / $limit);
$goto = ($page - 1) * $limit;

$rows = array();
$res['tkk3'] = $db->select_query("SELECT * FROM " . TB_TKK3 . " WHERE topic LIKE '%{$s_esc}%' AND year='{$y_esc}' ORDER BY id DESC LIMIT {$goto}, {$limit}");
while ($res['tkk3'] && ($r = $db->fetch($res['tkk3']))) {
	$rows[] = $r;
}
$db->closedb();
?>
<div class="container-fluid px-0">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">
				📨 ทะเบียนหนังสือเวียนภายใน
				<span class="badge rounded-pill text-bg-light border text-secondary align-middle ms-1">ปี <?= htmlspecialchars($year_name, ENT_QUOTES, 'UTF-8') ?></span>
				<span class="badge rounded-pill text-bg-primary align-middle ms-1"><?= number_format($SUMPAGE) ?></span>
			</h4>
			<div class="text-muted small">คลิกที่ชื่อเรื่องเพื่อเปิดดูรายละเอียดและเอกสารแนบ</div>
		</div>
		<div class="d-flex flex-wrap gap-2">
			<a href="export_register_excel.php?type=tkk3&amp;scope=office<?= $search !== '' ? '&amp;search=' . urlencode($search) : '' ?>" class="btn btn-outline-success btn-sm">📊 ส่งออก Excel</a>
			<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
		</div>
	</div>

	<?php
	$mo_circ_tab_mode   = 'office';
	$mo_circ_tab_active = 'tkk3';
	include __DIR__ . '/../../app/Views/partials/circular_tabs.php';
	?>

	<div class="card border-0 shadow-sm mb-3">
		<div class="card-body py-3">
			<form name="form3" method="get" action="index.php" class="row g-2 align-items-center">
				<input type="hidden" name="name" value="tkk3">
				<input type="hidden" name="file" value="tabainbook">
				<div class="col-12 col-md-auto">
					<label for="mo-s-tkk3" class="col-form-label fw-semibold text-secondary small mb-0">🔍 ค้นหาชื่อหนังสือเวียน</label>
				</div>
				<div class="col-12 col-md">
					<div class="input-group input-group-sm">
						<input id="mo-s-tkk3" name="search" type="text" class="form-control" placeholder="พิมพ์ชื่อเรื่องที่ต้องการค้นหา..." value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
						<button type="submit" class="btn btn-outline-primary px-3 fw-semibold">ค้นหา</button>
						<?php if ($search !== ''): ?>
							<a href="?name=tkk3&amp;file=tabainbook" class="btn btn-outline-secondary">ล้างค่า</a>
						<?php endif; ?>
					</div>
				</div>
			</form>
		</div>
	</div>

	<?php if (empty($rows)): ?>
		<div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">ไม่พบรายการทะเบียนหนังสือเวียนภายใน</div></div>
	<?php else: ?>
		<!-- เดสก์ท็อป -->
		<div class="card border-0 shadow-sm d-none d-lg-block">
			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0 small">
					<thead class="table-light border-bottom">
						<tr class="text-secondary">
							<th>เรื่อง</th>
							<th class="text-center" style="width:170px;">วัน เดือน ปี</th>
							<th style="width:220px;">จาก</th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($rows as $r):
						$rid = intval($r['id']);
					?>
						<tr>
							<td>
								<a href="popup.php?name=tkk3&amp;file=readtkk3_1&amp;id=<?= $rid ?>" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 600 })" class="highslide text-decoration-none fw-medium text-dark d-flex align-items-start gap-2">
									<img src="images/krut.png" width="15" alt="" class="mt-1 flex-shrink-0">
									<span><?= $r['topic'] ?></span>
								</a>
							</td>
							<td class="text-center text-muted text-nowrap"><?= !empty($r['post_date']) ? ThaiTimeConvert($r['post_date'], '', '') : '-' ?></td>
							<td class="text-secondary"><?= htmlspecialchars((string)($r['posted'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<!-- มือถือ & แท็บเล็ต: แสดงเรื่อง + วันเดือนปี ต่อด้วย จาก ชื่อผู้ส่ง -->
		<div class="card border-0 shadow-sm d-lg-none">
			<div class="list-group list-group-flush">
				<?php foreach ($rows as $r):
					$rid = intval($r['id']);
					$dt  = !empty($r['post_date']) ? ThaiTimeConvert($r['post_date'], '', '') : '-';
					$snd = htmlspecialchars((string)($r['posted'] ?? '-'), ENT_QUOTES, 'UTF-8');
				?>
					<div class="list-group-item py-2 px-3">
						<a href="popup.php?name=tkk3&amp;file=readtkk3_1&amp;id=<?= $rid ?>" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 600 })" class="highslide text-decoration-none fw-medium text-dark d-flex align-items-start gap-2 mb-1">
							<img src="images/krut.png" width="15" alt="" class="mt-1 flex-shrink-0">
							<span><?= $r['topic'] ?></span>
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
		SplitPage($page, $totalpage, "?name=tkk3&file=tabainbook&search=" . urlencode($search));
		echo $ShowSumPages;
		echo $ShowPages;
		?>
	</div>
</div>
