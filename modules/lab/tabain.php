<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$__u_esc = mysql_real_escape_string((string)($_SESSION['user_user'] ?? ''));
$__cur_u = $db->fetch($db->select_query("SELECT id, category_name, work, odgroup, working, lab, saraban FROM " . TB_user . " WHERE username='{$__u_esc}' LIMIT 1")) ?: array();
$__uid = intval($__cur_u['id'] ?? 0);
$__uname = trim((string)($__cur_u['category_name'] ?? ''));
$__uwork = (string)($__cur_u['work'] ?? '');
$__is_admin = !empty($_SESSION['admin_user']);
$__is_full_secret = $__is_admin || in_array($__uwork, array('2', '3', '17'), true) || ((string)($__cur_u['lab'] ?? '') === '17');
$__is_odgroup = ($__uwork === '4' || (string)($__cur_u['odgroup'] ?? '') === '4');
$__is_saraban = ($__uwork === '8' || (string)($__cur_u['saraban'] ?? '') === '8');

$__scope = trim((string)($_REQUEST['scope'] ?? ''));
if ($__scope !== 'person' && $__scope !== 'group' && $__scope !== 'pending') {
	$__scope = $__is_full_secret ? 'all' : ($__is_odgroup ? 'group' : 'person');
}
if ($__scope === 'group' && !$__is_odgroup && !$__is_full_secret) {
	$__scope = 'person';
}

$__scope_where = '';
$__scope_label = '';
if ($__scope === 'pending') {
	$__scope_label = ' (รอดำเนินการ)';
	$__wg = intval($__cur_u['working'] ?? 0);
	$__p_parts = array("posted='" . $__uid . "'");
	if ($__is_odgroup && $__wg > 0) $__p_parts[] = "posted='WG:" . $__wg . "'";
	if ($__is_saraban) $__p_parts[] = "posted='B1'";
	$__scope_where = " AND category='o' AND (" . implode(' OR ', $__p_parts) . ") ";
} elseif ($__scope === 'person') {
	$__scope_label = ' (เฉพาะของฉัน)';
	$__un_esc = mysql_real_escape_string($__uname);
	$__scope_where = " AND (posted='{$__uid}' OR posted='{$__un_esc}') ";
} elseif ($__scope === 'group') {
	$__scope_label = ' (ระดับกลุ่ม)';
	if (!$__is_odgroup && !$__is_full_secret) {
		$__scope_where = " AND 1=0 ";
	} else {
		$__wg = intval($__cur_u['working'] ?? 0);
		$__cond_parts = array();
		if ($__wg > 0) {
			$__cond_parts[] = "posted='WG:" . $__wg . "'";
		}
		$__cond_parts[] = "posted='" . $__uid . "'";
		$__scope_where = " AND (" . implode(' OR ', $__cond_parts) . ") ";
	}
}
$__scope_qs = ($__scope === 'person' || $__scope === 'group' || $__scope === 'pending') ? '&scope=' . $__scope : '';
$search = trim((string)($_REQUEST['search'] ?? ''));

$res['year'] = $db->select_query("SELECT * FROM " . TB_YEARS_CAT . " ORDER BY id DESC LIMIT 1");
$arr['year'] = $res['year'] ? $db->fetch($res['year']) : array();
$year_name = (string)($arr['year']['name'] ?? '');

$limit = 20;
$__s_esc = mysql_real_escape_string($search);
$__cond = "(tabain LIKE '%{$__s_esc}%' OR topic LIKE '%{$__s_esc}%') AND praphet!='0' AND year='" . mysql_real_escape_string($year_name) . "'{$__scope_where}";
$SUMPAGE = intval($db->num_rows(TB_LAB, "id", $__cond));
$page = max(1, intval($_GET['page'] ?? 1));
$totalpage = $SUMPAGE > 0 ? (int)ceil($SUMPAGE / $limit) : 1;
if ($page > $totalpage) $page = $totalpage;
$goto = ($page - 1) * $limit;

$rows = array();
$res['tkk2'] = $db->select_query("SELECT * FROM " . TB_LAB . " WHERE {$__cond} ORDER BY id DESC LIMIT {$goto}, {$limit}");
while ($res['tkk2'] && ($r = $db->fetch($res['tkk2']))) {
	$rows[] = $r;
}
$db->closedb();
$base_url = '?name=lab&file=tabain' . $__scope_qs . ($search !== '' ? '&search=' . urlencode($search) : '');
$clear_url = '?name=lab&file=tabain' . $__scope_qs;
?>
<div class="container-fluid px-0">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">
				🔒 ทะเบียนรับหนังสือลับ<?= htmlspecialchars($__scope_label, ENT_QUOTES, 'UTF-8') ?>
				<span class="badge rounded-pill text-bg-light border text-secondary align-middle ms-1">ปี <?= htmlspecialchars($year_name, ENT_QUOTES, 'UTF-8') ?></span>
				<span class="badge rounded-pill text-bg-primary align-middle ms-1"><?= number_format($SUMPAGE) ?></span>
			</h4>
			<div class="text-muted small">คลิกที่ชื่อเรื่องเพื่อเปิดดูรายละเอียดและเอกสารแนบ</div>
		</div>
		<div class="d-flex flex-wrap gap-2">
			<a href="export_register_excel.php?type=lab&amp;scope=<?= htmlspecialchars($__scope, ENT_QUOTES, 'UTF-8') ?><?= $search !== '' ? '&amp;search=' . urlencode($search) : '' ?>" class="btn btn-outline-success btn-sm">📊 ส่งออก Excel</a>
			<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
		</div>
	</div>

	<div class="card border-0 shadow-sm mb-3">
		<div class="card-body py-3">
			<form name="form3" method="get" action="index.php" class="row g-2 align-items-center">
				<input type="hidden" name="name" value="lab">
				<input type="hidden" name="file" value="tabain">
				<?php if ($__scope === 'person' || $__scope === 'group' || $__scope === 'pending'): ?>
					<input type="hidden" name="scope" value="<?= htmlspecialchars($__scope, ENT_QUOTES, 'UTF-8') ?>">
				<?php endif; ?>
				<div class="col-12 col-md-auto">
					<label for="mo-s-lab" class="col-form-label fw-semibold text-secondary small mb-0">🔍 ค้นหาเลขหนังสือ / เรื่อง</label>
				</div>
				<div class="col-12 col-md">
					<div class="input-group input-group-sm">
						<input id="mo-s-lab" name="search" type="text" class="form-control" placeholder="พิมพ์คำค้นหา..." value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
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
		<div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">ไม่พบรายการทะเบียนรับหนังสือลับ</div></div>
	<?php else: ?>
		<!-- เดสก์ท็อป -->
		<div class="card border-0 shadow-sm d-none d-lg-block">
			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0 small">
					<thead class="table-light border-bottom">
						<tr class="text-secondary">
							<th class="text-center" style="width:76px;">เลขรับ</th>
							<th style="width:155px;">เลขหนังสือ</th>
							<th>เรื่อง</th>
							<th class="text-center" style="width:120px;">วัน-เดือน-ปี</th>
							<th style="width:200px;">จาก</th>
							<th style="width:160px;">ถึง</th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($rows as $r):
						$rid = intval($r['id']);
					?>
						<tr>
							<td class="text-center text-muted fw-semibold"><?= htmlspecialchars(thainumDigit((string)($r['idtabain'] ?? $rid)), ENT_QUOTES, 'UTF-8') ?></td>
							<td class="fw-medium text-nowrap"><?= htmlspecialchars(thainumDigit((string)($r['tabain'] ?? '-')), ENT_QUOTES, 'UTF-8') ?></td>
							<td>
								<a href="popup.php?name=lab&amp;file=read&amp;id=<?= $rid ?>" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 600 })" class="highslide text-decoration-none fw-medium text-dark">
									<?= htmlspecialchars(thainumDigit((string)($r['topic'] ?? '')), ENT_QUOTES, 'UTF-8') ?>
								</a>
							</td>
							<td class="text-center text-muted text-nowrap"><?= !empty($r['post_date']) ? @thainumDigit(thai_date_short($r['post_date'], '', '')) : '-' ?></td>
							<td class="text-secondary"><?= htmlspecialchars(thainumDigit((string)($r['school'] ?? '-')), ENT_QUOTES, 'UTF-8') ?></td>
							<td class="text-secondary"><?= htmlspecialchars(thainumDigit(defined('WEB_AREA') ? (string)WEB_AREA : ''), ENT_QUOTES, 'UTF-8') ?></td>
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
							<span class="badge text-bg-light border text-primary fw-semibold">รับที่ <?= htmlspecialchars(thainumDigit((string)($r['idtabain'] ?? $rid)), ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars(thainumDigit((string)($r['tabain'] ?? '-')), ENT_QUOTES, 'UTF-8') ?></span>
							<span class="text-muted"><?= !empty($r['post_date']) ? @thainumDigit(thai_date_short($r['post_date'], '', '')) : '-' ?></span>
						</div>
						<a href="popup.php?name=lab&amp;file=read&amp;id=<?= $rid ?>" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 600 })" class="highslide text-decoration-none fw-semibold text-dark d-block mb-1">
							<?= htmlspecialchars(thainumDigit((string)($r['topic'] ?? '')), ENT_QUOTES, 'UTF-8') ?>
						</a>
						<div class="small text-secondary">🏢 <?= htmlspecialchars(thainumDigit((string)($r['school'] ?? '-')), ENT_QUOTES, 'UTF-8') ?></div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<?php if (function_exists('mo_ui_pagination')) mo_ui_pagination($page, $totalpage, $base_url); ?>
</div>
