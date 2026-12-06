<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$__u_esc = mysql_real_escape_string((string)($_SESSION['user_user'] ?? ''));
$res['user'] = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$__u_esc}' LIMIT 1");
$cur_u = $res['user'] ? $db->fetch($res['user']) : array();
$uid = intval($cur_u['id'] ?? 0);
$user_name = (string)($cur_u['category_name'] ?? '');
$cat_param = intval($_GET['category'] ?? $uid);

$search = trim((string)($_REQUEST['search'] ?? ''));
$s_esc = mysql_real_escape_string($search);

$where_sql = "c.catno='{$uid}'";
if ($search !== '') {
	$where_sql .= " AND (t.topic LIKE '%{$s_esc}%' OR t.posted LIKE '%{$s_esc}%')";
}

$limit = 20;
$res['cnt'] = $db->select_query(
	"SELECT COUNT(*) AS cnt FROM " . TB_TKK3_COMMENT . " c " .
	"INNER JOIN " . TB_TKK3 . " t ON t.id = c.tkk3_id " .
	"WHERE {$where_sql}"
);
$cnt_row = $res['cnt'] ? $db->fetch($res['cnt']) : array();
$SUMPAGE = intval($cnt_row['cnt'] ?? 0);

$page = max(1, intval($_GET['page'] ?? 1));
$totalpage = $SUMPAGE > 0 ? (int)ceil($SUMPAGE / $limit) : 1;
if ($page > $totalpage) $page = $totalpage;
$goto = ($page - 1) * $limit;

$rows = array();
$res['rows'] = $db->select_query(
	"SELECT t.id, t.topic, t.post_date, t.posted " .
	"FROM " . TB_TKK3_COMMENT . " c " .
	"INNER JOIN " . TB_TKK3 . " t ON t.id = c.tkk3_id " .
	"WHERE {$where_sql} " .
	"ORDER BY c.tkk3_id DESC LIMIT {$goto}, {$limit}"
);
while ($res['rows'] && ($r = $db->fetch($res['rows']))) {
	$rows[] = $r;
}
$db->closedb();
$base_url = '?name=tkk3&file=tabainperson&op=tkk3_read&category=' . $cat_param . ($search !== '' ? '&search=' . urlencode($search) : '');
$clear_url = '?name=tkk3&file=tabainperson&op=tkk3_read&category=' . $cat_param;
?>
<div class="container-fluid px-0">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">
				📥 ทะเบียนรับหนังสือเวียนภายในของ <?= htmlspecialchars($user_name, ENT_QUOTES, 'UTF-8') ?>
				<span class="badge rounded-pill text-bg-primary align-middle ms-1"><?= number_format($SUMPAGE) ?></span>
			</h4>
			<div class="text-muted small">คลิกที่ชื่อเรื่องเพื่อเปิดอ่านรายละเอียดและดาวน์โหลดเอกสารแนบ</div>
		</div>
		<div class="d-flex flex-wrap gap-2">
			<a href="export_register_excel.php?type=tkk3&amp;scope=person_recv<?= $search !== '' ? '&amp;search=' . urlencode($search) : '' ?>" class="btn btn-outline-success btn-sm">📊 ส่งออก Excel</a>
			<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
		</div>
	</div>

	<div class="card border-0 shadow-sm mb-3">
		<div class="card-body py-3">
			<form name="form3" method="get" action="index.php" class="row g-2 align-items-center">
				<input type="hidden" name="name" value="tkk3">
				<input type="hidden" name="file" value="tabainperson">
				<input type="hidden" name="op" value="tkk3_read">
				<input type="hidden" name="category" value="<?= $cat_param ?>">
				<div class="col-12 col-md-auto">
					<label for="mo-s-tkk3-tp" class="col-form-label fw-semibold text-secondary small mb-0">🔍 ค้นหาชื่อเรื่อง / ผู้ส่ง</label>
				</div>
				<div class="col-12 col-md">
					<div class="input-group input-group-sm">
						<input id="mo-s-tkk3-tp" name="search" type="text" class="form-control" placeholder="พิมพ์คำค้นหา..." value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
						<button type="submit" class="btn btn-outline-primary px-3 fw-semibold">ค้นหา</button>
						<?php if ($search !== ''): ?>
							<a href="<?= htmlspecialchars($clear_url, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-secondary">ล้างค่า</a>
						<?php endif; ?>
					</div>
				</div>
			</form>
		</div>
	</div>

	<?php if (empty($rows)): ?>
		<div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">ไม่พบรายการหนังสือเวียนภายใน</div></div>
	<?php else: ?>
		<!-- เดสก์ท็อป -->
		<div class="card border-0 shadow-sm d-none d-lg-block">
			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0 small">
					<thead class="table-light border-bottom">
						<tr class="text-secondary">
							<th class="text-center" style="width:76px;">ที่</th>
							<th>เรื่อง</th>
							<th style="width:200px;">ผู้ส่ง</th>
							<th class="text-center" style="width:170px;">วันที่ส่ง</th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($rows as $r):
						$rid = intval($r['id']);
					?>
						<tr>
							<td class="text-center text-muted fw-semibold"><?= $rid ?></td>
							<td>
								<a href="popup.php?name=tkk3&amp;file=readtkk3_1&amp;id=<?= $rid ?>" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 600 })" class="highslide text-decoration-none fw-medium text-dark">
									<?= $r['topic'] ?>
								</a>
							</td>
							<td class="text-secondary"><?= htmlspecialchars((string)($r['posted'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
							<td class="text-center text-muted text-nowrap"><?= !empty($r['post_date']) ? ThaiTimeConvert($r['post_date'], '', '2') : '-' ?></td>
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
			?>
				<div class="card border-0 shadow-sm mb-2">
					<div class="card-body p-3">
						<div class="d-flex flex-wrap justify-content-between gap-2 mb-1 small">
							<span class="badge text-bg-light border text-primary fw-semibold">ที่ <?= $rid ?></span>
							<span class="text-muted"><?= !empty($r['post_date']) ? ThaiTimeConvert($r['post_date'], '', '2') : '-' ?></span>
						</div>
						<a href="popup.php?name=tkk3&amp;file=readtkk3_1&amp;id=<?= $rid ?>" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 600 })" class="highslide text-decoration-none fw-semibold text-dark d-block mb-1">
							<?= $r['topic'] ?>
						</a>
						<div class="small text-secondary">👤 <?= htmlspecialchars((string)($r['posted'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<?php if (function_exists('mo_ui_pagination')) mo_ui_pagination($page, $totalpage, $base_url); ?>
</div>
