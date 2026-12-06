<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$__u_esc = mysql_real_escape_string((string)($_SESSION['user_user'] ?? ''));
$res['user'] = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$__u_esc}' LIMIT 1");
$cur_u = $res['user'] ? $db->fetch($res['user']) : array();
$uid = intval($cur_u['id'] ?? 0);
$user_name = (string)($cur_u['category_name'] ?? '');
$cat_param = intval($_GET['category'] ?? $uid);

$res['year'] = $db->select_query("SELECT * FROM " . TB_YEARS_CAT . " ORDER BY id DESC LIMIT 1");
$arr['year'] = $res['year'] ? $db->fetch($res['year']) : array();
$year_name = (string)($arr['year']['name'] ?? '');

$search = trim((string)($_REQUEST['search'] ?? ''));
$s_esc = mysql_real_escape_string($search);
$y_esc = mysql_real_escape_string($year_name);

$where_sql = "cate='{$uid}' AND year='{$y_esc}'";
if ($search !== '') {
	$where_sql .= " AND (topic LIKE '%{$s_esc}%' OR idtabain LIKE '%{$s_esc}%')";
}

$limit = 20;
$SUMPAGE = intval($db->num_rows(TB_KAMSANG, "id", $where_sql));
$page = max(1, intval($_GET['page'] ?? 1));
$totalpage = $SUMPAGE > 0 ? (int)ceil($SUMPAGE / $limit) : 1;
if ($page > $totalpage) $page = $totalpage;
$goto = ($page - 1) * $limit;

$rows = array();
$res['kamsang'] = $db->select_query("SELECT * FROM " . TB_KAMSANG . " WHERE {$where_sql} ORDER BY id DESC LIMIT {$goto}, {$limit}");
while ($res['kamsang'] && ($r = $db->fetch($res['kamsang']))) {
	$rows[] = $r;
}
$db->closedb();
$isReadonly = function_exists('mo_is_readonly_year') ? mo_is_readonly_year() : false;
$dataDir = defined('DATA_DIR') ? (string)DATA_DIR : 'data';
$base_url = '?name=kamsang&file=tabainuser&op=kamsang_read&category=' . $cat_param . ($search !== '' ? '&search=' . urlencode($search) : '');
$clear_url = '?name=kamsang&file=tabainuser&op=kamsang_read&category=' . $cat_param;
?>
<div class="container-fluid px-0">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">
				📜 แฟ้มจัดทำคำสั่ง ของ <?= htmlspecialchars($user_name, ENT_QUOTES, 'UTF-8') ?>
				<span class="badge rounded-pill text-bg-light border text-secondary align-middle ms-1">ปี <?= htmlspecialchars($year_name, ENT_QUOTES, 'UTF-8') ?></span>
				<span class="badge rounded-pill text-bg-primary align-middle ms-1"><?= number_format($SUMPAGE) ?></span>
			</h4>
			<div class="text-muted small">ตรวจสอบเลขที่คำสั่ง วันที่บังคับใช้ และดาวน์โหลดไฟล์คำสั่ง</div>
		</div>
		<div class="d-flex flex-wrap gap-2">
			<a href="export_register_excel.php?type=kamsang&amp;scope=person<?= $search !== '' ? '&amp;search=' . urlencode($search) : '' ?>" class="btn btn-outline-success btn-sm">📊 ส่งออก Excel</a>
			<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
		</div>
	</div>

	<div class="card border-0 shadow-sm mb-3">
		<div class="card-body py-3">
			<form name="form3" method="get" action="index.php" class="row g-2 align-items-center">
				<input type="hidden" name="name" value="kamsang">
				<input type="hidden" name="file" value="tabainuser">
				<input type="hidden" name="op" value="kamsang_read">
				<input type="hidden" name="category" value="<?= $cat_param ?>">
				<div class="col-12 col-md-auto">
					<label for="mo-s-ks-user" class="col-form-label fw-semibold text-secondary small mb-0">🔍 ค้นหาเลขที่คำสั่ง / เรื่อง</label>
				</div>
				<div class="col-12 col-md">
					<div class="input-group input-group-sm">
						<input id="mo-s-ks-user" name="search" type="text" class="form-control" placeholder="พิมพ์คำค้นหา..." value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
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
		<div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">ไม่พบรายการคำสั่ง</div></div>
	<?php else: ?>
		<!-- เดสก์ท็อป -->
		<div class="card border-0 shadow-sm d-none d-lg-block">
			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0 small">
					<thead class="table-light border-bottom">
						<tr class="text-secondary">
							<th class="text-center" style="width:110px;">คำสั่งที่</th>
							<th>เรื่อง</th>
							<th class="text-center" style="width:140px;">ตั้งแต่วันที่</th>
							<th class="text-center" style="width:140px;">สั่ง ณ วันที่</th>
							<th class="text-center" style="width:170px;">ไฟล์แนบ</th>
							<?php if (!$isReadonly): ?><th class="text-center" style="width:80px;">จัดการ</th><?php endif; ?>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($rows as $r):
						$rid = intval($r['id']);
						$files = array_values(array_filter([
							trim((string)($r['full_text'] ?? '')),
							trim((string)($r['full_texts'] ?? '')),
							trim((string)($r['full_textu'] ?? '')),
							trim((string)($r['full_texto'] ?? '')),
						]));
					?>
						<tr>
							<td class="text-center fw-semibold text-primary text-nowrap"><?= htmlspecialchars(($r['idtabain'] ?? '') . '/' . ($r['year'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
							<td class="fw-medium text-dark"><?= $r['topic'] ?></td>
							<td class="text-center text-muted text-nowrap"><?= !empty($r['date']) ? thai_date_fullmonth(strtotime((string)$r['date'])) : '-' ?></td>
							<td class="text-center text-muted text-nowrap"><?= !empty($r['date1']) ? thai_date_fullmonth(strtotime((string)$r['date1'])) : '-' ?></td>
							<td class="text-center">
								<?php if (empty($files)): ?>
									<span class="text-muted">ไม่มีไฟล์แนบ</span>
								<?php else: ?>
									<div class="d-flex flex-wrap justify-content-center gap-1">
									<?php foreach ($files as $idx => $fn): ?>
										<a href="<?= htmlspecialchars($dataDir . '/kamsang/' . $fn, ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-outline-primary btn-sm py-0 px-2">ไฟล์ <?= $idx + 1 ?></a>
									<?php endforeach; ?>
									</div>
								<?php endif; ?>
							</td>
							<?php if (!$isReadonly): ?>
							<td class="text-center">
								<a href="?name=kamsang&amp;file=addschool&amp;op=kamsang_edit&amp;id=<?= $rid ?>" class="btn btn-outline-secondary btn-sm py-0 px-2">แก้ไข</a>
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
				$files = array_values(array_filter([
					trim((string)($r['full_text'] ?? '')),
					trim((string)($r['full_texts'] ?? '')),
					trim((string)($r['full_textu'] ?? '')),
					trim((string)($r['full_texto'] ?? '')),
				]));
			?>
				<div class="card border-0 shadow-sm mb-2">
					<div class="card-body p-3">
						<div class="d-flex flex-wrap justify-content-between gap-2 mb-1 small">
							<span class="badge text-bg-light border text-primary fw-semibold">คำสั่งที่ <?= htmlspecialchars(($r['idtabain'] ?? '') . '/' . ($r['year'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
							<span class="text-muted">สั่ง ณ <?= !empty($r['date1']) ? thai_date_fullmonth(strtotime((string)$r['date1'])) : '-' ?></span>
						</div>
						<div class="fw-semibold text-dark mb-2"><?= $r['topic'] ?></div>
						<div class="d-flex flex-wrap justify-content-between gap-2">
							<div class="d-flex flex-wrap gap-1">
								<?php foreach ($files as $idx => $fn): ?>
									<a href="<?= htmlspecialchars($dataDir . '/kamsang/' . $fn, ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-outline-primary btn-sm py-0 px-2">📎 ไฟล์ <?= $idx + 1 ?></a>
								<?php endforeach; ?>
							</div>
							<?php if (!$isReadonly): ?>
								<a href="?name=kamsang&amp;file=addschool&amp;op=kamsang_edit&amp;id=<?= $rid ?>" class="btn btn-outline-secondary btn-sm py-0 px-2">แก้ไข</a>
							<?php endif; ?>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<?php if (function_exists('mo_ui_pagination')) mo_ui_pagination($page, $totalpage, $base_url); ?>
</div>
