<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$__u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
$res_u = $db->select_query("SELECT id, category_name, working FROM " . TB_user . " WHERE username='{$__u_esc}' LIMIT 1");
$cur_u = $res_u ? $db->fetch($res_u) : array();
$uid = intval($cur_u['id'] ?? 0);
$u_name = trim((string)($cur_u['category_name'] ?? ''));
$u_working = intval($cur_u['working'] ?? 0);

$wg_name = '';
if ($u_working > 0 && defined('TB_WORKING_CAT')) {
	$res_wk = $db->select_query("SELECT category_name FROM " . TB_WORKING_CAT . " WHERE id='{$u_working}' LIMIT 1");
	$wk_r = $res_wk ? $db->fetch($res_wk) : array();
	$wg_name = trim((string)($wk_r['category_name'] ?? ''));
}

$scope = trim((string)($_REQUEST['scope'] ?? ''));
if ($scope !== 'person' && $scope !== 'group') {
	$scope = 'office';
}

$res['year'] = $db->select_query("SELECT * FROM " . TB_YEARS_CAT . " ORDER BY id DESC LIMIT 1");
$arr_year = $res['year'] ? $db->fetch($res['year']) : array();
$cur_year = (string)($arr_year['name'] ?? '');
$year_esc = mysql_real_escape_string($cur_year);

$search_q = trim((string)($_REQUEST['search'] ?? ''));
$search_esc = mysql_real_escape_string($search_q);

$where_sql = "year > 0 AND year='{$year_esc}'";
if ($scope === 'person') {
	$uname_esc = mysql_real_escape_string($u_name);
	if ($u_name !== '') {
		$where_sql .= " AND (category='{$uid}' OR posted='{$uname_esc}')";
	} else {
		$where_sql .= " AND category='{$uid}'";
	}
} elseif ($scope === 'group') {
	if ($wg_name !== '') {
		$wg_esc = mysql_real_escape_string($wg_name);
		$where_sql .= " AND kom='{$wg_esc}'";
	} else {
		$where_sql .= " AND 1=0";
	}
}
if ($search_q !== '') {
	$where_sql .= " AND (topic LIKE '%{$search_esc}%' OR number1 LIKE '%{$search_esc}%' OR number2 LIKE '%{$search_esc}%' OR kom LIKE '%{$search_esc}%' OR year LIKE '%{$search_esc}%')";
}

$limit = 20;
$SUMPAGE = intval($db->num_rows(TB_NUMBER, "id", $where_sql));
$page = max(1, intval($_GET['page'] ?? 1));
$totalpage = $SUMPAGE > 0 ? (int)ceil($SUMPAGE / $limit) : 1;
if ($page > $totalpage) $page = $totalpage;
$goto = ($page - 1) * $limit;

$res['number'] = $db->select_query("SELECT * FROM " . TB_NUMBER . " WHERE {$where_sql} ORDER BY id DESC LIMIT {$goto}, {$limit}");
$rows = array();
while ($res['number'] && ($r = $db->fetch($res['number']))) {
	$rows[] = $r;
}
$db->closedb();

$data_dir_rel = defined('DATA_DIR') ? rtrim(DATA_DIR, '/') : 'data';
$scope_qs = ($scope !== 'office') ? ('&scope=' . urlencode($scope)) : '';
$action_url = '?name=number&file=index' . $scope_qs;
$base_url = $action_url . ($search_q !== '' ? '&search=' . urlencode($search_q) : '');

if ($scope === 'person') {
	$page_title = '🏆 ทะเบียนเลขเกียรติบัตรของ ' . ($u_name !== '' ? $u_name : 'ฉัน');
	$page_sub   = 'แสดงเฉพาะรายการเลขเกียรติบัตรที่คุณเป็นผู้ขอ';
} elseif ($scope === 'group') {
	$page_title = '🏆 ทะเบียนเลขเกียรติบัตรของกลุ่ม';
	$page_sub   = ($wg_name !== '' ? $wg_name : 'กลุ่มงานของฉัน') . ' · แสดงเฉพาะรายการของกลุ่มงาน';
} else {
	$page_title = '🏆 ทะเบียนเลขเกียรติบัตร ' . (string)WEB_AREA;
	$page_sub   = 'ตรวจสอบเลขเกียรติบัตร กลุ่มงานผู้ขอ และดาวน์โหลดไฟล์แนบ';
}
?>
<div class="container-fluid px-0">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">
				<?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?>
				<?php if ($cur_year !== ''): ?>
					<span class="badge rounded-pill text-bg-light border text-secondary align-middle ms-1">ปี <?= htmlspecialchars($cur_year, ENT_QUOTES, 'UTF-8') ?></span>
				<?php endif; ?>
				<span class="badge rounded-pill text-bg-primary align-middle ms-1"><?= number_format($SUMPAGE) ?></span>
			</h4>
			<div class="text-muted small"><?= htmlspecialchars($page_sub, ENT_QUOTES, 'UTF-8') ?></div>
		</div>
		<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
	</div>

	<div class="card border-0 shadow-sm mb-3">
		<div class="card-body py-3">
			<form name="form3" method="post" action="<?= htmlspecialchars($action_url, ENT_QUOTES, 'UTF-8') ?>" class="row g-2 align-items-center">
				<div class="col-12 col-md-auto">
					<label for="search" class="col-form-label fw-semibold text-secondary small mb-0">🔍 ค้นหาเรื่อง / เลขที่เกียรติบัตร / กลุ่มงาน</label>
				</div>
				<div class="col-12 col-md">
					<div class="input-group input-group-sm">
						<input name="search" type="text" id="search" class="form-control" placeholder="พิมพ์คำค้นหา..." value="<?= htmlspecialchars($search_q, ENT_QUOTES, 'UTF-8') ?>">
						<button type="submit" name="Submit2" class="btn btn-outline-primary px-3 fw-semibold">ค้นหา</button>
						<?php if ($search_q !== ''): ?>
							<a href="<?= htmlspecialchars($action_url, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-secondary">ล้างค่า</a>
						<?php endif; ?>
					</div>
				</div>
			</form>
		</div>
	</div>

	<?php if (empty($rows)): ?>
		<div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">ไม่พบรายการทะเบียนเลขเกียรติบัตร</div></div>
	<?php else: ?>
		<!-- เดสก์ท็อป -->
		<div class="card border-0 shadow-sm d-none d-lg-block">
			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0">
					<thead class="table-light border-bottom">
						<tr class="text-secondary small">
							<th class="text-center" style="width:76px;">ปี</th>
							<th class="text-center" style="width:140px;">ฉบับที่</th>
							<th>เรื่อง</th>
							<th class="text-center" style="width:150px;">วัน-เดือน-ปี</th>
							<th style="width:210px;">กลุ่ม</th>
							<th class="text-center" style="width:120px;">ไฟล์แนบ</th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($rows as $r):
						$n1 = trim((string)($r['number1'] ?? ''));
						$n2 = trim((string)($r['number2'] ?? ''));
						$num_label = ($n2 !== '' && $n2 !== $n1) ? ($n1 . ' - ' . $n2) : $n1;
						$file_name = trim((string)($r['full_text'] ?? ''));
					?>
						<tr>
							<td class="text-center small text-muted"><?= htmlspecialchars((string)($r['year'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
							<td class="text-center small fw-semibold text-primary text-nowrap"><?= htmlspecialchars($num_label, ENT_QUOTES, 'UTF-8') ?></td>
							<td class="fw-medium text-dark"><?= $r['topic'] ?></td>
							<td class="text-center small text-muted text-nowrap"><?= ThaiTimeConvert($r['post_date'], '', '') ?></td>
							<td class="small text-secondary"><?= htmlspecialchars((string)($r['kom'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
							<td class="text-center">
								<?php if ($file_name !== ''): ?>
									<a href="<?= htmlspecialchars($data_dir_rel . '/number/' . $file_name, ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-outline-primary btn-sm py-0 px-2 text-nowrap">📎 เปิดไฟล์</a>
								<?php else: ?>
									<span class="text-muted small">-</span>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<!-- มือถือ & แท็บเล็ต -->
		<div class="d-lg-none">
			<?php foreach ($rows as $r):
				$n1 = trim((string)($r['number1'] ?? ''));
				$n2 = trim((string)($r['number2'] ?? ''));
				$num_label = ($n2 !== '' && $n2 !== $n1) ? ($n1 . ' - ' . $n2) : $n1;
				$file_name = trim((string)($r['full_text'] ?? ''));
			?>
				<div class="card border-0 shadow-sm mb-2">
					<div class="card-body p-3">
						<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
							<span class="badge text-bg-light border text-primary fw-semibold">ฉบับที่ <?= htmlspecialchars($num_label, ENT_QUOTES, 'UTF-8') ?></span>
							<span class="small text-muted">ปี <?= htmlspecialchars((string)($r['year'] ?? ''), ENT_QUOTES, 'UTF-8') ?> · <?= ThaiTimeConvert($r['post_date'], '', '') ?></span>
						</div>
						<div class="fw-semibold text-dark mb-2"><?= $r['topic'] ?></div>
						<div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
							<span class="small text-secondary">🏢 <?= htmlspecialchars((string)($r['kom'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></span>
							<?php if ($file_name !== ''): ?>
								<a href="<?= htmlspecialchars($data_dir_rel . '/number/' . $file_name, ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-outline-primary btn-sm py-1 px-2">📎 เปิดไฟล์</a>
							<?php endif; ?>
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
