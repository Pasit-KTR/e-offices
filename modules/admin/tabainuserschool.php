<?php
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
if (function_exists('mo_school_ensure_sort_column')) {
	mo_school_ensure_sort_column();
}
$order_sql = function_exists('mo_school_order_sql') ? mo_school_order_sql('', true) : 'name ASC, id ASC';

$flash_msg = '';

// จัดการเลื่อนลำดับขึ้น-ลง (▲ / ▼)
$move_dir = (string)($_GET['move'] ?? '');
$move_id  = intval($_GET['move_id'] ?? 0);
if (($move_dir === 'up' || $move_dir === 'down') && $move_id > 0) {
	$all_ids = array();
	$qa = $db->select_query("SELECT id FROM " . TB_usersch . " WHERE status='1' ORDER BY {$order_sql}");
	while ($qa && ($ra = $db->fetch($qa))) {
		$all_ids[] = intval($ra['id']);
	}
	$idx = array_search($move_id, $all_ids, true);
	if ($idx !== false) {
		$swap_idx = ($move_dir === 'up') ? ($idx - 1) : ($idx + 1);
		if ($swap_idx >= 0 && $swap_idx < count($all_ids)) {
			$tmp = $all_ids[$idx];
			$all_ids[$idx] = $all_ids[$swap_idx];
			$all_ids[$swap_idx] = $tmp;
			foreach ($all_ids as $pos => $sid) {
				$db->update_db(TB_usersch, array("sort_order" => (string)($pos + 1)), " id=" . intval($sid) . " ");
			}
		}
	}
	$q_search = trim((string)($_GET['search'] ?? ''));
	$redir = '?name=admin&file=tabainuserschool' . ($q_search !== '' ? '&search=' . urlencode($q_search) : '') . '&saved=1';
	$db->closedb();
	echo '<meta http-equiv="refresh" content="0;url=' . htmlspecialchars($redir, ENT_QUOTES, 'UTF-8') . '">';
	exit();
}

// จัดการบันทึกลำดับจากช่องตัวเลขทั้งหมด
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['mo_action'] ?? '') === 'save_sort' && is_array($_POST['sort_order'] ?? null)) {
	$pairs = array();
	foreach ($_POST['sort_order'] as $sid => $val) {
		$sid_i = intval($sid);
		if ($sid_i <= 0) continue;
		$pairs[] = array('id' => $sid_i, 'ord' => max(1, intval($val)));
	}
	usort($pairs, function($a, $b) {
		if ($a['ord'] !== $b['ord']) return $a['ord'] - $b['ord'];
		return $a['id'] - $b['id'];
	});
	foreach ($pairs as $pos => $p) {
		$db->update_db(TB_usersch, array("sort_order" => (string)($pos + 1)), " id=" . intval($p['id']) . " ");
	}
	$flash_msg = 'บันทึกลำดับโรงเรียนเรียบร้อยแล้ว';
}

if (isset($_GET['saved'])) {
	$flash_msg = 'ปรับลำดับโรงเรียนเรียบร้อยแล้ว';
}

$search = trim((string)($_REQUEST['search'] ?? ''));
$s_esc  = mysql_real_escape_string($search);

$where = "status='1'";
if ($search !== '') {
	$where = "status='1' AND (id LIKE '%{$s_esc}%' OR name LIKE '%{$s_esc}%' OR username LIKE '%{$s_esc}%')";
}

// โหลดแผนที่อำเภอ/ประเภท (TB_AMP_CAT) และระดับ/หน่วยงาน (TB_RADAB_CAT)
$amp_map = array();
$qa_m = $db->select_query("SELECT id, category_name FROM " . TB_AMP_CAT);
while ($qa_m && ($am = $db->fetch($qa_m))) {
	$amp_map[intval($am['id'])] = trim((string)$am['category_name']);
}
$radab_map = array();
$qr_m = $db->select_query("SELECT id, category_name FROM " . TB_RADAB_CAT);
while ($qr_m && ($rm = $db->fetch($qr_m))) {
	$radab_map[intval($rm['id'])] = trim((string)$rm['category_name']);
}

$schools = array();
$q_sch = $db->select_query("SELECT * FROM " . TB_usersch . " WHERE {$where} ORDER BY {$order_sql}");
while ($q_sch && ($sr = $db->fetch($q_sch))) {
	$schools[] = $sr;
}
$db->closedb();
$total_rows = count($schools);
?>
<div class="container-fluid px-0">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">
				🏫 ทะเบียนผู้ใช้โรงเรียน &amp; จัดลำดับโรงเรียน
				<span class="badge rounded-pill text-bg-primary align-middle ms-1"><?= number_format($total_rows) ?></span>
			</h4>
			<div class="text-muted small">ลำดับในหน้านี้จะถูกนำไปใช้เรียงรายชื่อโรงเรียนในรายละเอียดหนังสือส่งและรายงานต่าง ๆ</div>
		</div>
		<div class="d-flex flex-wrap gap-2">
			<a href="?name=admin&amp;file=user_cpsch&amp;op=usersch_add" class="btn btn-primary btn-sm fw-semibold">+ เพิ่มผู้ใช้โรงเรียน</a>
			<a href="?name=admin&amp;file=main" class="btn btn-outline-secondary btn-sm">&larr; หน้าหลักผู้ดูแลระบบ</a>
		</div>
	</div>

	<?php if ($flash_msg !== ''): ?>
		<div class="alert alert-success py-2 px-3 small mb-3">✅ <?= htmlspecialchars($flash_msg, ENT_QUOTES, 'UTF-8') ?></div>
	<?php endif; ?>

	<div class="card border-0 shadow-sm mb-3">
		<div class="card-body py-3">
			<form name="form3" method="get" action="index.php" class="row g-2 align-items-center">
				<input type="hidden" name="name" value="admin">
				<input type="hidden" name="file" value="tabainuserschool">
				<div class="col-12 col-md-auto">
					<label for="mo-s-sch" class="col-form-label fw-semibold text-secondary small mb-0">🔍 ค้นหาโรงเรียน / ชื่อผู้ใช้</label>
				</div>
				<div class="col-12 col-md">
					<div class="input-group input-group-sm">
						<input id="mo-s-sch" name="search" type="text" class="form-control" placeholder="พิมพ์ชื่อโรงเรียนหรือรหัส..." value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
						<button type="submit" class="btn btn-outline-primary px-3 fw-semibold">ค้นหา</button>
						<?php if ($search !== ''): ?>
							<a href="?name=admin&amp;file=tabainuserschool" class="btn btn-outline-secondary">ล้างค่า</a>
						<?php endif; ?>
					</div>
				</div>
			</form>
		</div>
	</div>

	<form method="post" action="?name=admin&amp;file=tabainuserschool<?= $search !== '' ? '&amp;search=' . urlencode($search) : '' ?>">
		<input type="hidden" name="mo_action" value="save_sort">
		<div class="card border-0 shadow-sm" style="border-radius:14px;overflow:hidden;">
			<div class="card-header bg-white border-bottom py-2 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
				<div class="small text-muted">กดปุ่ม <strong>▲ / ▼</strong> เพื่อเลื่อนทีละตำแหน่ง หรือกรอกเลขลำดับแล้วกด <strong>บันทึกลำดับ</strong></div>
				<?php if ($total_rows > 0): ?>
					<button type="submit" class="btn btn-success btn-sm fw-semibold px-3">💾 บันทึกลำดับ</button>
				<?php endif; ?>
			</div>
			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0 small">
					<thead class="table-success">
						<tr>
							<th class="text-center text-nowrap" style="width:125px;">ลำดับ</th>
							<th style="width:140px;">ชื่อผู้ใช้</th>
							<th>ชื่อโรงเรียน</th>
							<th class="d-none d-lg-table-cell" style="width:180px;">ประเภท / อำเภอ</th>
							<th class="d-none d-lg-table-cell" style="width:180px;">หน่วยงาน</th>
							<th class="text-center" style="width:70px;">แก้ไข</th>
							<th class="text-center" style="width:85px;">สถานะ</th>
						</tr>
					</thead>
					<tbody>
					<?php if (empty($schools)): ?>
						<tr><td colspan="7" class="text-center text-muted py-4">ไม่พบข้อมูลโรงเรียน</td></tr>
					<?php else: ?>
						<?php foreach ($schools as $idx => $row):
							$sid   = intval($row['id']);
							$sord  = intval($row['sort_order'] ?? 0);
							if ($sord <= 0) $sord = $idx + 1;
							$is_first = ($idx === 0);
							$is_last  = ($idx === $total_rows - 1);
							$s_qs = $search !== '' ? '&amp;search=' . urlencode($search) : '';
							$amp_lbl   = $amp_map[intval($row['address'] ?? 0)] ?? '-';
							$radab_lbl = $radab_map[intval($row['radab'] ?? 0)] ?? '-';
							$is_active = ((string)($row['status'] ?? '1') === '1');
						?>
						<tr>
							<td class="text-center">
								<div class="d-inline-flex align-items-center gap-1">
									<input type="number" name="sort_order[<?= $sid ?>]" value="<?= $sord ?>" min="1" class="form-control form-control-sm text-center px-1" style="width:52px;">
									<?php if ($search === ''): ?>
										<a href="?name=admin&amp;file=tabainuserschool&amp;move=up&amp;move_id=<?= $sid ?><?= $s_qs ?>" class="btn btn-outline-secondary btn-sm py-0 px-1<?= $is_first ? ' disabled' : '' ?>" title="เลื่อนขึ้น">▲</a>
										<a href="?name=admin&amp;file=tabainuserschool&amp;move=down&amp;move_id=<?= $sid ?><?= $s_qs ?>" class="btn btn-outline-secondary btn-sm py-0 px-1<?= $is_last ? ' disabled' : '' ?>" title="เลื่อนลง">▼</a>
									<?php endif; ?>
								</div>
							</td>
							<td class="text-muted text-nowrap"><?= htmlspecialchars((string)($row['username'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
							<td class="fw-semibold text-dark"><?= htmlspecialchars((string)($row['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
							<td class="d-none d-lg-table-cell text-secondary"><?= htmlspecialchars($amp_lbl, ENT_QUOTES, 'UTF-8') ?></td>
							<td class="d-none d-lg-table-cell text-secondary"><?= htmlspecialchars($radab_lbl, ENT_QUOTES, 'UTF-8') ?></td>
							<td class="text-center">
								<a href="?name=admin&amp;file=user_cpsch&amp;op=minepass_edit&amp;id=<?= $sid ?>" class="btn btn-outline-primary btn-sm py-0 px-2" title="แก้ไข">แก้ไข</a>
							</td>
							<td class="text-center">
								<?php if ($is_active): ?>
									<button type="submit" form="mo-sch-toggle-<?= $sid ?>" class="btn btn-outline-success btn-sm py-0 px-2" title="คลิกเพื่อปิดการใช้งาน">เปิด</button>
								<?php else: ?>
									<button type="submit" form="mo-sch-toggle-<?= $sid ?>" class="btn btn-outline-danger btn-sm py-0 px-2" title="คลิกเพื่อเปิดการใช้งาน">ปิด</button>
								<?php endif; ?>
							</td>
						</tr>
						<?php endforeach; ?>
					<?php endif; ?>
					</tbody>
				</table>
			</div>
			<?php if ($total_rows > 0): ?>
			<div class="card-footer bg-light border-top py-2 px-3 d-flex justify-content-between align-items-center">
				<span class="small text-muted">ทั้งหมด <?= number_format($total_rows) ?> โรงเรียน</span>
				<button type="submit" class="btn btn-success btn-sm fw-semibold px-3">💾 บันทึกลำดับ</button>
			</div>
			<?php endif; ?>
		</div>
	</form>

	<!-- ฟอร์มซ่อนสำหรับปุ่มเปิด/ปิดการใช้งานแต่ละโรงเรียน -->
	<?php foreach ($schools as $row):
		$sid = intval($row['id']);
		$is_active = ((string)($row['status'] ?? '1') === '1');
		$action_file = $is_active ? 'user_schoff' : 'user_schopen';
		$next_status = $is_active ? '2' : '1';
		$def_pass    = $is_active ? '111111' : '123456';
	?>
	<form id="mo-sch-toggle-<?= $sid ?>" method="post" action="?name=admin&amp;file=<?= $action_file ?>&amp;op=minepass_edit&amp;action=edit&amp;id=<?= $sid ?>" class="d-none">
		<input type="hidden" name="USERNAME" value="<?= htmlspecialchars((string)($row['username'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
		<input type="hidden" name="PASSWORD" value="<?= $def_pass ?>">
		<input type="hidden" name="NAME" value="<?= htmlspecialchars((string)($row['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
		<input type="hidden" name="EMAIL" value="<?= htmlspecialchars((string)($row['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
		<input type="hidden" name="ADDRESS" value="<?= htmlspecialchars((string)($row['address'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
		<input type="hidden" name="RADAB" value="<?= htmlspecialchars((string)($row['radab'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
		<input type="hidden" name="LEVEL" value="3">
		<input type="hidden" name="STATUS" value="<?= $next_status ?>">
		<input type="hidden" name="oldpass" value="<?= htmlspecialchars((string)($row['password'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
	</form>
	<?php endforeach; ?>
</div>
