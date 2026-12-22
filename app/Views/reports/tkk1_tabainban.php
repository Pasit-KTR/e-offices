<?php
use App\Core\Security;
?>
<div class="container-fluid px-0">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">
				📝 ทะเบียนบันทึกข้อความ
				<span class="badge rounded-pill text-bg-light border text-secondary align-middle ms-1">ปี <?= Security::e($year) ?></span>
				<span class="badge rounded-pill text-bg-primary align-middle ms-1"><?= number_format($total) ?></span>
			</h4>
			<div class="text-muted small">คลิกที่ชื่อเรื่องเพื่อเปิดดูรายละเอียดและสั่งพิมพ์บันทึกข้อความ</div>
		</div>
		<div class="d-flex flex-wrap gap-2">
			<?php if (!$isReadonly): ?>
				<a href="?name=tkk1&amp;file=add&amp;op=tkk1_add" class="btn btn-outline-primary btn-sm">+ สร้างบันทึกข้อความ</a>
			<?php endif; ?>
			<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
		</div>
	</div>

	<div class="card border-0 shadow-sm mb-3">
		<div class="card-body py-3">
			<form method="get" action="index.php" class="row g-2 align-items-center" data-mo-year-picker="1">
				<input type="hidden" name="name" value="tkk1">
				<input type="hidden" name="file" value="tabainban">
				<input type="hidden" name="op" value="tkk1_read">
				<?php include __DIR__ . '/../partials/year_filter.php'; ?>
				<div class="col-12 col-md-auto">
					<label for="mo-s-tkk1" class="col-form-label fw-semibold text-secondary small mb-0">🔍 ค้นหาเรื่อง / กลุ่มงาน</label>
				</div>
				<div class="col-12 col-md">
					<div class="input-group input-group-sm">
						<input id="mo-s-tkk1" name="search" type="text" class="form-control" placeholder="พิมพ์คำค้นหา..." value="<?= Security::e($search) ?>">
						<button type="submit" class="btn btn-outline-primary px-3 fw-semibold">ค้นหา</button>
						<?php if ($search !== ''): ?>
							<a href="?name=tkk1&amp;file=tabainban&amp;op=tkk1_read" class="btn btn-outline-secondary">ล้างค่า</a>
						<?php endif; ?>
					</div>
				</div>
			</form>
		</div>
	</div>

	<?php if (empty($rows)): ?>
		<div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">ไม่พบรายการบันทึกข้อความ</div></div>
	<?php else: ?>
		<!-- เดสก์ท็อป -->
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
							<td class="text-center"><img src="myoffice/<?= $praphet ?>.png" width="18" height="18" alt=""></td>
							<td>
								<a href="javascript:NewWindow('popup2.php?name=tkk1&file=readtkk1&op=tkk1_read&id=<?= $rid ?>','acepopup','1024','720','center','front');" class="text-decoration-none fw-medium text-dark">
									<?= thainumDigit($r['topic']) ?>
								</a>
								<?php if (!empty($r['kom'])): ?>
									<div class="text-muted" style="font-size:11.5px;"><?= Security::e(thainumDigit((string)$r['kom'])) ?></div>
								<?php endif; ?>
							</td>
							<td>
								<div class="fw-medium text-dark"><?= Security::e(thainumDigit((string)$r['_author_name'])) ?></div>
								<div class="text-muted" style="font-size:11.5px;"><?= !empty($r['post_date']) ? thainumDigit(ThaiTimeConvert($r['post_date'], '', '2')) : '-' ?></div>
							</td>
							<td>
								<div class="text-secondary"><?= Security::e(thainumDigit((string)$r['_handler_name'])) ?></div>
								<div class="text-muted" style="font-size:11.5px;"><?= !empty($r['update_date']) ? thainumDigit(ThaiTimeConvert($r['update_date'], '', '2')) : '-' ?></div>
							</td>
							<td class="text-center">
								<span class="badge rounded-pill text-bg-light border text-dark"><?= Security::e(thainumDigit(trim((string)($r['comment1'] ?? '') . ' ' . (string)($r['comment3'] ?? '')) ?: '-')) ?></span>
								<?php if (!empty($r['comment_b'])): ?>
									<div class="mt-1"><img src="myoffice/<?= Security::e($r['comment_b']) ?>.png" height="18" alt=""></div>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<!-- มือถือ & แท็บเล็ต: แสดงเฉพาะ ประเภท / เรื่อง -->
		<div class="card border-0 shadow-sm d-lg-none">
			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0 small">
					<thead class="table-light border-bottom">
						<tr class="text-secondary">
							<th class="text-center text-nowrap" style="width:48px;">ประเภท</th>
							<th>เรื่อง</th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($rows as $r):
						$rid = (int)$r['id'];
						$praphet = Security::e($r['praphet'] ?? '1');
					?>
						<tr>
							<td class="text-center"><img src="myoffice/<?= $praphet ?>.png" width="16" height="16" alt=""></td>
							<td>
								<a href="javascript:NewWindow('popup2.php?name=tkk1&file=readtkk1&op=tkk1_read&id=<?= $rid ?>','acepopup','1024','720','center','front');" class="text-decoration-none fw-medium text-dark">
									<?= thainumDigit($r['topic']) ?>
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
