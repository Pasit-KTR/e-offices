<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$u_esc = mysql_real_escape_string((string)($_SESSION['user_user'] ?? ''));
$q_u   = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$u_esc}' LIMIT 1");
$cur_u = $q_u ? $db->fetch($q_u) : false;
$sch_id = intval($cur_u['sangkad'] ?? 0);

$q_sch = $sch_id > 0 ? $db->select_query("SELECT * FROM " . TB_usersch . " WHERE id='{$sch_id}' LIMIT 1") : false;
$sch_row = $q_sch ? $db->fetch($q_sch) : false;
$sch_name = trim((string)($sch_row['name'] ?? ''));

$docs = array();
if ($sch_id > 0) {
	$q_docs = $db->select_query(
		"SELECT a.* FROM " . TB_TKK8 . " a "
		. "LEFT JOIN " . TB_TKK8_COMMENT . " c ON a.id = c.tkk8_id AND c.catno = '{$sch_id}' "
		. "WHERE a.category LIKE '%,{$sch_id},%' AND c.tkk8_id IS NULL "
		. "ORDER BY a.update_date DESC, a.id DESC"
	);
	while ($q_docs && ($r = $db->fetch($q_docs))) {
		$docs[] = $r;
	}
}
$db->closedb();
?>
<div class="container-fluid px-0">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">
				📨 หนังสือเวียนเข้าใหม่
				<span class="badge rounded-pill text-bg-danger align-middle ms-1"><?= count($docs) ?></span>
			</h4>
			<?php if ($sch_name !== ''): ?>
				<div class="text-muted small"><?= htmlspecialchars($sch_name, ENT_QUOTES, 'UTF-8') ?> — เปิดอ่านเอกสารแล้วกดปุ่ม <strong>จัดเก็บ / รับทราบ</strong> เพื่อลงทะเบียนรับ</div>
			<?php endif; ?>
		</div>
		<div class="d-flex flex-wrap gap-2">
			<a href="?name=tkk8&amp;file=rubod&amp;category=<?= $sch_id ?>" class="btn btn-outline-primary btn-sm">ทะเบียนรับหนังสือเวียน</a>
			<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
		</div>
	</div>

	<?php if (empty($docs)): ?>
		<div class="card border-0 shadow-sm">
			<div class="card-body text-center text-muted py-5">ไม่มีหนังสือเวียนเข้าใหม่ในขณะนี้</div>
		</div>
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
							<th class="text-center" style="width:120px;">จัดการ</th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($docs as $d):
						$did = intval($d['id']);
					?>
						<tr>
							<td>
								<a href="?name=tkk8&amp;file=readtkk8&amp;id=<?= $did ?>" class="text-decoration-none fw-semibold text-danger d-flex align-items-start gap-2">
									<img src="images/krut.png" width="15" alt="" class="mt-1 flex-shrink-0">
									<span><?= htmlspecialchars((string)($d['topic'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></span>
								</a>
							</td>
							<td class="text-center text-muted text-nowrap"><?= !empty($d['post_date']) ? ThaiTimeConvert($d['post_date'], '', '') : '-' ?></td>
							<td class="text-center text-secondary"><?= htmlspecialchars((string)($d['posted'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
							<td class="text-center">
								<a href="?name=tkk8&amp;file=readtkk8&amp;id=<?= $did ?>" class="btn btn-primary btn-sm py-0 px-2 text-nowrap">เปิดอ่าน / รับ</a>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<!-- มือถือ & แท็บเล็ต -->
		<div class="card border-0 shadow-sm d-lg-none">
			<div class="list-group list-group-flush">
				<?php foreach ($docs as $d):
					$did = intval($d['id']);
				?>
					<div class="list-group-item py-2 px-3">
						<a href="?name=tkk8&amp;file=readtkk8&amp;id=<?= $did ?>" class="text-decoration-none fw-semibold text-danger d-flex align-items-start gap-2 mb-1">
							<img src="images/krut.png" width="15" alt="" class="mt-1 flex-shrink-0">
							<span><?= htmlspecialchars((string)($d['topic'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></span>
						</a>
						<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 ps-4">
							<span class="small text-muted">
								<?= !empty($d['post_date']) ? ThaiTimeConvert($d['post_date'], '', '') : '-' ?> จาก <?= htmlspecialchars((string)($d['posted'] ?? '-'), ENT_QUOTES, 'UTF-8') ?>
							</span>
							<a href="?name=tkk8&amp;file=readtkk8&amp;id=<?= $did ?>" class="btn btn-primary btn-sm py-0 px-2">เปิดอ่าน / รับ</a>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>
</div>
