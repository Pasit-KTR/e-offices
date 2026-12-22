<?php
use App\Core\Security;
?>
<div class="container-fluid px-0">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">
				📝 บันทึกข้อความของ<?= Security::e($groupName) ?>
				<span class="badge rounded-pill text-bg-light border text-secondary align-middle ms-1">ปี <?= Security::e($year) ?></span>
				<span class="badge rounded-pill text-bg-primary align-middle ms-1"><?= number_format($total) ?></span>
			</h4>
			<div class="text-muted small">คลิกที่ชื่อเรื่องเพื่อเปิดดูรายละเอียดและสั่งพิมพ์</div>
		</div>
		<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
	</div>

	<div class="card border-0 shadow-sm mb-3">
		<div class="card-body py-3">
			<form method="get" action="index.php" class="row g-2 align-items-center" data-mo-year-picker="1">
				<input type="hidden" name="name" value="tkk1">
				<input type="hidden" name="file" value="tabaingroup">
				<input type="hidden" name="op" value="tkk1_read">
				<?php include __DIR__ . '/../partials/year_filter.php'; ?>
				<div class="col-12 col-md-auto"><label for="mo-g-tkk1" class="col-form-label fw-semibold text-secondary small mb-0">🔍 ค้นหาชื่อเรื่อง</label></div>
				<div class="col-12 col-md">
					<div class="input-group input-group-sm">
						<input id="mo-g-tkk1" name="search" type="text" class="form-control" placeholder="พิมพ์คำค้นหา..." value="<?= Security::e($search) ?>">
						<button type="submit" class="btn btn-outline-primary px-3 fw-semibold">ค้นหา</button>
						<?php if ($search !== ''): ?><a href="?name=tkk1&amp;file=tabaingroup&amp;op=tkk1_read" class="btn btn-outline-secondary">ล้างค่า</a><?php endif; ?>
					</div>
				</div>
			</form>
		</div>
	</div>

	<?php if (empty($rows)): ?>
		<div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">ไม่พบรายการบันทึกข้อความของกลุ่ม</div></div>
	<?php else: ?>
		<div class="card border-0 shadow-sm d-none d-lg-block">
			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0 small">
					<thead class="table-light border-bottom">
						<tr class="text-secondary">
							<th class="text-center" style="width:60px;">ประเภท</th>
							<th>เรื่อง</th>
							<th style="width:190px;">เจ้าของเรื่อง</th>
							<th style="width:190px;">ผู้ผ่านแฟ้ม</th>
							<th class="text-center" style="width:150px;">สถานะ</th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($rows as $r):
						$rid = (int)$r['id'];
						$praphet = Security::e($r['praphet'] ?? '1');
					?>
						<tr>
							<td class="text-center"><img src="myoffice/<?= $praphet ?>.png" width="16" height="16" alt=""></td>
							<td><a href="javascript:NewWindow('popup2.php?name=tkk1&file=readtkk1&id=<?= $rid ?>','acepopup','1024','720','center','front');" class="text-decoration-none fw-medium text-dark"><?= $r['topic'] ?></a></td>
							<td>
								<div class="fw-medium text-dark"><?= Security::e($r['_author_name']) ?></div>
								<div class="text-muted" style="font-size:11.5px;"><?= !empty($r['post_date']) ? ThaiTimeConvert($r['post_date'], '', '2') : '-' ?></div>
							</td>
							<td>
								<div class="text-secondary"><?= Security::e($r['_handler_name']) ?></div>
								<div class="text-muted" style="font-size:11.5px;"><?= !empty($r['update_date']) ? ThaiTimeConvert($r['update_date'], '', '2') : '-' ?></div>
							</td>
							<td class="text-center">
								<span class="badge rounded-pill text-bg-light border text-dark"><?= Security::e(trim((string)($r['comment1'] ?? '') . ' ' . (string)($r['comment3'] ?? '')) ?: '-') ?></span>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<div class="d-lg-none">
			<?php foreach ($rows as $r):
				$rid = (int)$r['id'];
				$praphet = Security::e($r['praphet'] ?? '1');
			?>
				<div class="card border-0 shadow-sm mb-2">
					<div class="card-body p-3">
						<a href="javascript:NewWindow('popup2.php?name=tkk1&file=readtkk1&id=<?= $rid ?>','acepopup','1024','720','center','front');" class="text-decoration-none fw-semibold text-dark d-flex align-items-start gap-2 mb-2">
							<img src="myoffice/<?= $praphet ?>.png" width="15" height="15" alt="" class="mt-1 flex-shrink-0">
							<span><?= $r['topic'] ?></span>
						</a>
						<div class="d-flex flex-wrap justify-content-between gap-2 small text-muted">
							<span>👤 <?= Security::e($r['_author_name']) ?></span>
							<span class="badge rounded-pill text-bg-light border text-dark"><?= Security::e(trim((string)($r['comment1'] ?? '') . ' ' . (string)($r['comment3'] ?? '')) ?: '-') ?></span>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<?php if (function_exists('mo_ui_pagination')) mo_ui_pagination($page, $pages, $baseUrl); ?>
</div>
