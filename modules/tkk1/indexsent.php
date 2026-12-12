<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$__u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
$res['user'] = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$__u_esc}' LIMIT 1");
$arr['user'] = $db->fetch($res['user']);

$uid = intval($arr['user']['id'] ?? 0);
$user_name = (string)($arr['user']['category_name'] ?? '');
$search_q = trim((string)($_REQUEST['search'] ?? ''));
$search_esc = mysql_real_escape_string($search_q);
$cat_param = intval($_GET['category'] ?? $uid);

$where_sql = "posted='{$uid}'";
if ($search_q !== '') {
	$where_sql .= " AND topic LIKE '%{$search_esc}%'";
}

$limit = 10;
$SUMPAGE = intval($db->num_rows(TB_TKK1, "id", $where_sql));
$page = max(1, intval($_GET['page'] ?? 1));
$totalpage = $SUMPAGE > 0 ? (int)ceil($SUMPAGE / $limit) : 1;
if ($page > $totalpage) {
	$page = $totalpage;
}
$goto = ($page - 1) * $limit;

$res['tkk1'] = $db->select_query("SELECT * FROM " . TB_TKK1 . " WHERE {$where_sql} ORDER BY id DESC LIMIT {$goto}, {$limit}");
$rows = array();
while ($r = $db->fetch($res['tkk1'])) {
	$rows[] = $r;
}
$__del_csrf = htmlspecialchars(mo_csrf_token(), ENT_QUOTES, 'UTF-8');
$base_page_url = '?name=tkk1&file=indexsent&op=tkk1_read&category=' . $cat_param . ($search_q !== '' ? '&search=' . urlencode($search_q) : '');
?>
<div class="container-fluid px-0">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">
				📁 ทะเบียนบันทึกเสนอแฟ้มของ <?= htmlspecialchars($user_name, ENT_QUOTES, 'UTF-8') ?>
			</h4>
			<div class="text-muted small">ทั้งหมด <?= number_format($SUMPAGE) ?> เรื่อง (หน้า <?= $page ?> / <?= $totalpage ?>)</div>
		</div>
		<div class="d-flex flex-wrap gap-2">
			<a href="?name=tkk1&file=sentok&op=tkk1_read&category=<?= $cat_param ?>" class="btn btn-outline-secondary btn-sm">
				รายการล่าสุด
			</a>
			<a href="?name=tkk1&file=add&op=tkk1_add" class="btn btn-outline-primary btn-sm">
				+ สร้างบันทึกข้อความ
			</a>
		</div>
	</div>

	<div class="card border-0 shadow-sm mb-3">
		<div class="card-body py-3">
			<form name="form3" method="post" action="?name=tkk1&file=indexsent&op=tkk1_read&category=<?= $cat_param ?>" class="row g-2 align-items-center">
				<div class="col-12 col-md-auto">
					<label for="search" class="col-form-label fw-semibold text-secondary small mb-0">
						🔍 ระบุชื่อหนังสือที่ต้องการค้นหา
					</label>
				</div>
				<div class="col-12 col-md">
					<div class="input-group input-group-sm">
						<input name="search" type="text" id="search" class="form-control" placeholder="พิมพ์คำค้นหาจากชื่อเรื่อง..." value="<?= htmlspecialchars($search_q, ENT_QUOTES, 'UTF-8') ?>">
						<button type="submit" name="Submit2" class="btn btn-primary px-3">
							ค้นหา
						</button>
						<?php if ($search_q !== ''): ?>
							<a href="?name=tkk1&file=indexsent&op=tkk1_read&category=<?= $cat_param ?>" class="btn btn-outline-secondary">ล้างค่า</a>
						<?php endif; ?>
					</div>
				</div>
			</form>
		</div>
	</div>

	<div class="card border-0 shadow-sm">
		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0">
				<thead class="table-light border-bottom">
					<tr class="text-secondary small text-uppercase">
						<th class="text-center" style="width:72px;">ประเภท</th>
						<th>เรื่อง</th>
						<th class="text-center" style="width:200px;">ที่อยู่หนังสือ</th>
						<th class="text-center" style="width:96px;">ดึงกลับ</th>
						<th class="text-center" style="width:84px;">ลบ</th>
					</tr>
				</thead>
				<tbody>
				<?php if (empty($rows)): ?>
					<tr>
						<td colspan="5" class="text-center text-muted py-5">
							ไม่พบรายการบันทึกเสนอแฟ้ม<?= $search_q !== '' ? 'ที่ตรงกับคำค้นหา' : '' ?>
						</td>
					</tr>
				<?php else: ?>
					<?php foreach ($rows as $row): ?>
						<?php
						$rid = intval($row['id']);
						$praphet = htmlspecialchars((string)($row['praphet'] ?? ''), ENT_QUOTES, 'UTF-8');
						$topic_html = (string)($row['topic'] ?? '');
						$comment = trim((string)($row['comment'] ?? ''));
						$comment1 = trim((string)($row['comment1'] ?? ''));
						$comment2 = trim((string)($row['comment2'] ?? ''));
						$comment3 = trim((string)($row['comment3'] ?? ''));
						$comment_b = trim((string)($row['comment_b'] ?? ''));
						$postedit = trim((string)($row['postedit'] ?? ''));
						$is_od_signed = mo_tkk1_is_od_signed($db, $rid, $row);
						?>
						<tr>
							<td class="text-center">
								<?php if ($praphet !== ''): ?>
									<img src="myoffice/<?= $praphet ?>.png" alt="" style="max-height:28px;">
								<?php endif; ?>
							</td>
							<td>
								<a href="javascript:NewWindow('popup2.php?name=tkk1&file=readtkk1&id=<?= $rid ?>','acepopup','1024','760','center','front');" class="text-decoration-none fw-medium text-dark">
									<?= $topic_html ?>
								</a>
								<?php if (!empty($row['post_date'])): ?>
									<div class="text-muted small mt-1">
										🕒 <?= ThaiTimeConvert($row['post_date'], '', '2') ?>
									</div>
								<?php endif; ?>
							</td>
							<td class="text-center">
								<div class="d-flex flex-column align-items-center gap-1">
									<?php if ($comment !== ''): ?>
										<a href="?name=tkk1&file=sent&op=tkk1_edit&id=<?= $rid ?>" title="ส่งเสนอแฟ้ม">
											<img src="myoffice/<?= htmlspecialchars($comment, ENT_QUOTES, 'UTF-8') ?>.gif" alt="ส่งเสนอแฟ้ม">
										</a>
									<?php endif; ?>
									<?php if ($comment1 !== ''): ?>
										<span class="badge rounded-pill text-bg-info bg-opacity-10 text-info border border-info-subtle fw-normal"><?= htmlspecialchars($comment1, ENT_QUOTES, 'UTF-8') ?></span>
									<?php endif; ?>
									<?php if ($comment2 !== ''): ?>
										<span class="badge rounded-pill text-bg-secondary bg-opacity-10 text-secondary border border-secondary-subtle fw-normal"><?= htmlspecialchars($comment2, ENT_QUOTES, 'UTF-8') ?></span>
									<?php endif; ?>
									<?php if ($comment3 !== ''): ?>
										<span class="badge rounded-pill text-bg-success bg-opacity-10 text-success border border-success-subtle fw-normal"><?= htmlspecialchars($comment3, ENT_QUOTES, 'UTF-8') ?></span>
									<?php endif; ?>
									<?php if ($comment_b !== ''): ?>
										<a href="?name=tkk1&file=sent&op=tkk1_edit&id=<?= $rid ?>" title="ดำเนินการส่ง">
											<img src="myoffice/<?= htmlspecialchars($comment_b, ENT_QUOTES, 'UTF-8') ?>.png" alt="">
										</a>
									<?php endif; ?>
									<?php if ($postedit !== ''): ?>
										<img src="myoffice/<?= htmlspecialchars($postedit, ENT_QUOTES, 'UTF-8') ?>.gif" alt="">
									<?php endif; ?>
								</div>
							</td>
							<td class="text-center">
								<?php if (!$is_od_signed && $comment1 !== 'รอเสนอแฟ้ม' && $comment1 !== ''): ?>
									<form method="post" action="?name=tkk1&op=tkk1_retract&id=<?= $rid ?>" class="d-inline m-0" onsubmit="return confirm('กรณีดึงบันทึกกลับมาแก้ไข การลงนามจะถูกลบทั้งหมด\n\nกด ตกลง เพื่อดำเนินการ หรือ ยกเลิก');">
										<input type="hidden" name="csrf_token" value="<?= $__del_csrf ?>">
										<button type="submit" class="btn btn-outline-warning btn-sm" title="ดึงบันทึกกลับมาแก้ไข">ดึงกลับ</button>
									</form>
								<?php else: ?>
									<span class="text-muted small">-</span>
								<?php endif; ?>
							</td>
							<td class="text-center">
								<?php if (!empty($_SESSION['user_user'])): ?>
									<?php if ($is_od_signed): ?>
										<span class="badge text-bg-light text-muted border fw-normal" title="ผู้อำนวยการ/รักษาการฯ สั่งการ/ลงนามแล้ว ห้ามลบ">ห้ามลบ</span>
									<?php else: ?>
										<form method="post" action="?name=tkk1&file=index&op=tkk1_del&id=<?= $rid ?>" class="d-inline m-0" onsubmit="return confirm('ยืนยันการลบรายการนี้?');">
											<input type="hidden" name="csrf_token" value="<?= $__del_csrf ?>">
											<button type="submit" class="btn btn-outline-danger btn-sm d-inline-flex align-items-center gap-1" title="ลบรายการ">
												<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
												<span>ลบ</span>
											</button>
										</form>
									<?php endif; ?>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
				</tbody>
			</table>
		</div>

		<?php if ($totalpage > 1): ?>
			<div class="card-footer bg-white border-top py-2 px-3">
				<nav aria-label="Pagination" class="d-flex flex-wrap align-items-center justify-content-between gap-2">
					<div class="text-muted small">
						หน้า <?= $page ?> จาก <?= $totalpage ?> (ทั้งหมด <?= number_format($SUMPAGE) ?> เรื่อง)
					</div>
					<ul class="pagination pagination-sm mb-0">
						<li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
							<a class="page-link" href="<?= $base_page_url ?>&page=<?= max(1, $page - 1) ?>">ก่อนหน้า</a>
						</li>
						<?php
						$start_p = max(1, $page - 2);
						$end_p = min($totalpage, $page + 2);
						if ($start_p > 1) {
							echo '<li class="page-item"><a class="page-link" href="' . $base_page_url . '&page=1">1</a></li>';
							if ($start_p > 2) {
								echo '<li class="page-item disabled"><span class="page-link">&hellip;</span></li>';
							}
						}
						for ($p = $start_p; $p <= $end_p; $p++) {
							$active = ($p === $page) ? ' active' : '';
							echo '<li class="page-item' . $active . '"><a class="page-link" href="' . $base_page_url . '&page=' . $p . '">' . $p . '</a></li>';
						}
						if ($end_p < $totalpage) {
							if ($end_p < $totalpage - 1) {
								echo '<li class="page-item disabled"><span class="page-link">&hellip;</span></li>';
							}
							echo '<li class="page-item"><a class="page-link" href="' . $base_page_url . '&page=' . $totalpage . '">' . $totalpage . '</a></li>';
						}
						?>
						<li class="page-item <?= $page >= $totalpage ? 'disabled' : '' ?>">
							<a class="page-link" href="<?= $base_page_url ?>&page=<?= min($totalpage, $page + 1) ?>">ถัดไป</a>
						</li>
					</ul>
				</nav>
			</div>
		<?php endif; ?>
	</div>
</div>
