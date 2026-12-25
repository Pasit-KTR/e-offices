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

$where_sql = "cat='{$uid}'";
if ($search !== '') {
	$where_sql .= " AND (topic LIKE '%{$s_esc}%' OR year LIKE '%{$s_esc}%')";
}

$limit = 20;
$SUMPAGE = intval($db->num_rows(TB_TKK8, "id", $where_sql));
$page = max(1, intval($_GET['page'] ?? 1));
$totalpage = $SUMPAGE > 0 ? (int)ceil($SUMPAGE / $limit) : 1;
if ($page > $totalpage) $page = $totalpage;
$goto = ($page - 1) * $limit;

$rows = array();
$res['tkk8'] = $db->select_query("SELECT * FROM " . TB_TKK8 . " WHERE {$where_sql} ORDER BY id DESC LIMIT {$goto}, {$limit}");
while ($res['tkk8'] && ($r = $db->fetch($res['tkk8']))) {
	$rows[] = $r;
}
$db->closedb();
$isReadonly = function_exists('mo_is_readonly_year') ? mo_is_readonly_year() : false;
$base_url = '?name=tkk8&file=bookperson&category=' . $cat_param . ($search !== '' ? '&search=' . urlencode($search) : '');
$clear_url = '?name=tkk8&file=bookperson&category=' . $cat_param;
?>
<div class="container-fluid px-0">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">
				🏫 ทะเบียนส่งหนังสือเวียนไปยังโรงเรียนของ <?= htmlspecialchars($user_name, ENT_QUOTES, 'UTF-8') ?>
				<span class="badge rounded-pill text-bg-primary align-middle ms-1"><?= number_format($SUMPAGE) ?></span>
			</h4>
			<div class="text-muted small">คลิกที่ชื่อเรื่องเพื่อเปิดดูรายละเอียด เอกสารแนบ และสถานะการรับของโรงเรียน</div>
		</div>
		<div class="d-flex flex-wrap gap-2">
			<a href="?name=tkk8&amp;file=addbook&amp;op=tkk8_add" class="btn btn-primary btn-sm fw-semibold">+ ส่งหนังสือเวียนถึงโรงเรียน</a>
			<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
		</div>
	</div>

	<?php
	$mo_circ_tab_mode   = 'person';
	$mo_circ_tab_active = 'tkk8';
	$mo_circ_tab_cat    = $cat_param;
	include __DIR__ . '/../../app/Views/partials/circular_tabs.php';
	?>

	<div class="card border-0 shadow-sm mb-3">
		<div class="card-body py-3">
			<form name="form3" method="get" action="index.php" class="row g-2 align-items-center">
				<input type="hidden" name="name" value="tkk8">
				<input type="hidden" name="file" value="bookperson">
				<input type="hidden" name="category" value="<?= $cat_param ?>">
				<div class="col-12 col-md-auto">
					<label for="mo-s-tkk8-bp" class="col-form-label fw-semibold text-secondary small mb-0">🔍 ค้นหาชื่อเรื่อง / ปี</label>
				</div>
				<div class="col-12 col-md">
					<div class="input-group input-group-sm">
						<input id="mo-s-tkk8-bp" name="search" type="text" class="form-control" placeholder="พิมพ์คำค้นหา..." value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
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
		<div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">ไม่พบรายการส่งหนังสือเวียนไปยังโรงเรียน</div></div>
	<?php else: ?>
		<form action="?name=tkk8&amp;file=index2&amp;op=tkk8_del&amp;action=multidel" name="myform" method="post">
			<?= function_exists('mo_csrf_field') ? mo_csrf_field() : '' ?>
			<div class="card border-0 shadow-sm">
				<div class="table-responsive">
					<table class="table table-hover align-middle mb-0 small">
						<thead class="table-light border-bottom">
							<tr class="text-secondary">
								<th class="text-center" style="width:76px;">ปี</th>
								<th>เรื่อง</th>
								<th class="text-center" style="width:170px;">วันที่ส่ง</th>
								<th class="text-center" style="width:120px;">สถานะรับ</th>
								<?php if (!$isReadonly): ?><th class="text-center" style="width:70px;">ลบ</th><?php endif; ?>
							</tr>
						</thead>
						<tbody>
						<?php foreach ($rows as $r):
							$rid = intval($r['id']);
						?>
							<tr>
								<td class="text-center text-muted fw-semibold"><?= htmlspecialchars((string)($r['year'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
								<td>
									<a href="popup.php?name=tkk8&amp;file=readtkk8_1&amp;id=<?= $rid ?>" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 620 })" class="highslide text-decoration-none fw-medium text-dark">
										<?= htmlspecialchars((string)($r['topic'] ?? '-'), ENT_QUOTES, 'UTF-8') ?>
									</a>
								</td>
								<td class="text-center text-muted text-nowrap"><?= !empty($r['post_date']) ? ThaiTimeConvert($r['post_date'], '', '2') : '-' ?></td>
								<td class="text-center">
									<a href="popup.php?name=tkk8&amp;file=readtkk8_1&amp;id=<?= $rid ?>" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 620 })" class="highslide btn btn-outline-primary btn-sm py-0 px-2 text-nowrap">ตรวจสอบ</a>
								</td>
								<?php if (!$isReadonly): ?>
									<td class="text-center">
										<input type="checkbox" class="form-check-input" name="list[]" value="<?= $rid ?>">
									</td>
								<?php endif; ?>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				</div>
				<?php if (!$isReadonly): ?>
					<div class="card-footer bg-light d-flex justify-content-end py-2">
						<input type="hidden" name="ACTION" value="tkk8_del">
						<button type="submit" name="submit" class="btn btn-outline-danger btn-sm fw-semibold" onclick="if(typeof delConfirm==='function'){return delConfirm(document.myform);}return confirm('ยืนยันการลบเอกสารที่เลือก?');">🗑️ ลบเอกสารที่เลือก</button>
					</div>
				<?php endif; ?>
			</div>
		</form>
	<?php endif; ?>
	<?php if (function_exists('mo_ui_pagination')) mo_ui_pagination($page, $totalpage, $base_url); ?>
</div>
