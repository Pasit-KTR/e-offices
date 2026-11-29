<?php
use App\Core\Security;
$curUid = (int)($user['id'] ?? 0);
?>
<div class="container-fluid px-0">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">
				📢 ทะเบียนประกาศ
				<span class="badge rounded-pill text-bg-light border text-secondary align-middle ms-1">ปี <?= Security::e($year) ?></span>
				<span class="badge rounded-pill text-bg-primary align-middle ms-1"><?= number_format($total) ?></span>
			</h4>
			<div class="text-muted small">ตรวจสอบรายการประกาศและดาวน์โหลดเอกสารแนบ</div>
		</div>
		<div class="d-flex flex-wrap gap-2">
			<?php if (!$isReadonly): ?>
				<a href="?name=publish&amp;file=add&amp;op=publish_add" class="btn btn-outline-primary btn-sm">+ เพิ่มประกาศ</a>
			<?php endif; ?>
			<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
		</div>
	</div>

	<div class="card border-0 shadow-sm mb-3">
		<div class="card-body py-3">
			<form method="get" action="index.php" class="row g-2 align-items-center">
				<input type="hidden" name="name" value="publish">
				<input type="hidden" name="file" value="tabainpublish">
				<div class="col-12 col-md-auto">
					<label for="mo-s-pub" class="col-form-label fw-semibold text-secondary small mb-0">🔍 ค้นหาเลขที่ประกาศ / เรื่อง</label>
				</div>
				<div class="col-12 col-md">
					<div class="input-group input-group-sm">
						<input id="mo-s-pub" name="search" type="text" class="form-control" placeholder="พิมพ์คำค้นหา..." value="<?= Security::e($search) ?>">
						<button type="submit" class="btn btn-outline-primary px-3 fw-semibold">ค้นหา</button>
						<?php if ($search !== ''): ?>
							<a href="?name=publish&amp;file=tabainpublish" class="btn btn-outline-secondary">ล้างค่า</a>
						<?php endif; ?>
					</div>
				</div>
			</form>
		</div>
	</div>

	<?php if (empty($rows)): ?>
		<div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">ไม่พบรายการทะเบียนประกาศ</div></div>
	<?php else: ?>
		<!-- เดสก์ท็อป -->
		<div class="card border-0 shadow-sm d-none d-lg-block">
			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0 small">
					<thead class="table-light border-bottom">
						<tr class="text-secondary">
							<th class="text-center" style="width:80px;">ที่</th>
							<th>เรื่อง</th>
							<th class="text-center" style="width:150px;">วัน เดือน ปี</th>
							<th class="text-center" style="width:190px;">ไฟล์แนบ</th>
							<?php if (!$isReadonly): ?><th class="text-center" style="width:80px;">จัดการ</th><?php endif; ?>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($rows as $r):
						$rid = (int)$r['id'];
						$files = array_values(array_filter([
							trim((string)($r['full_text'] ?? '')),
							trim((string)($r['full_texts'] ?? '')),
							trim((string)($r['full_textu'] ?? '')),
							trim((string)($r['full_texto'] ?? '')),
						]));
						$canEdit = !$isReadonly && ((int)($r['posted'] ?? 0) === $curUid || !empty($_SESSION['admin_user']));
					?>
						<tr>
							<td class="text-center fw-semibold text-primary"><?= Security::e($r['tabain'] ?? $rid) ?></td>
							<td>
								<a href="?name=publish&amp;file=readpublish&amp;id=<?= $rid ?>" class="text-decoration-none fw-medium text-dark">
									<?= $r['topic'] ?>
								</a>
							</td>
							<td class="text-center text-muted text-nowrap"><?= !empty($r['date2']) ? ThaiTimeConvert($r['date2']) : '-' ?></td>
							<td class="text-center">
								<?php if (empty($files)): ?>
									<span class="text-muted">ไม่มีไฟล์</span>
								<?php else: ?>
									<div class="d-flex flex-wrap justify-content-center gap-1">
									<?php foreach ($files as $idx => $fn): ?>
										<a href="<?= Security::e($dataDir . '/publish/' . $fn) ?>" target="_blank" class="btn btn-outline-primary btn-sm py-0 px-2">ไฟล์ <?= $idx + 1 ?></a>
									<?php endforeach; ?>
									</div>
								<?php endif; ?>
							</td>
							<?php if (!$isReadonly): ?>
							<td class="text-center">
								<?php if ($canEdit): ?>
									<a href="?name=publish&amp;file=edit&amp;op=publish_edit&amp;id=<?= $rid ?>" class="btn btn-outline-secondary btn-sm py-0 px-2">แก้ไข</a>
								<?php else: ?>
									<span class="text-muted">-</span>
								<?php endif; ?>
							</td>
							<?php endif; ?>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<!-- มือถือ & แท็บเล็ต: แสดงเฉพาะ ที่ / เรื่อง -->
		<div class="card border-0 shadow-sm d-lg-none">
			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0 small">
					<thead class="table-light border-bottom">
						<tr class="text-secondary">
							<th class="text-center text-nowrap" style="width:68px;">ที่</th>
							<th>เรื่อง</th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($rows as $r):
						$rid = (int)$r['id'];
					?>
						<tr>
							<td class="text-center fw-semibold text-primary text-nowrap"><?= Security::e($r['tabain'] ?? $rid) ?></td>
							<td>
								<a href="?name=publish&amp;file=readpublish&amp;id=<?= $rid ?>" class="text-decoration-none fw-medium text-dark">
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

	<?php if (function_exists('mo_ui_pagination')) mo_ui_pagination($page, $pages, $baseUrl); ?>
</div>
