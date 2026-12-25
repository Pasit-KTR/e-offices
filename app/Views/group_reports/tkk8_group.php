<?php
use App\Core\Security;
?>
<div class="container-fluid px-0">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">
				🏫 หนังสือเวียนไปยังโรงเรียนของ<?= Security::e($groupName) ?>
				<span class="badge rounded-pill text-bg-primary align-middle ms-1"><?= number_format($total) ?></span>
			</h4>
			<div class="text-muted small">คลิกที่ชื่อเรื่องเพื่อเปิดดูรายละเอียดและสถานะการรับของโรงเรียน</div>
		</div>
		<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
	</div>

	<?php
	$mo_circ_tab_mode   = 'group';
	$mo_circ_tab_active = 'tkk8';
	include __DIR__ . '/../partials/circular_tabs.php';
	?>

	<div class="card border-0 shadow-sm mb-3">
		<div class="card-body py-3">
			<form method="get" action="index.php" class="row g-2 align-items-center" data-mo-year-picker="1">
				<input type="hidden" name="name" value="tkk8">
				<input type="hidden" name="file" value="tabaingroup">
				<input type="hidden" name="op" value="tkk8_read">
				<?php include __DIR__ . '/../partials/year_filter.php'; ?>
				<div class="col-12 col-md-auto"><label for="mo-g-tkk8" class="col-form-label fw-semibold text-secondary small mb-0">🔍 ค้นหาชื่อเรื่อง / ผู้ส่ง</label></div>
				<div class="col-12 col-md">
					<div class="input-group input-group-sm">
						<input id="mo-g-tkk8" name="search" type="text" class="form-control" placeholder="พิมพ์คำค้นหา..." value="<?= Security::e($search) ?>">
						<button type="submit" class="btn btn-outline-primary px-3 fw-semibold">ค้นหา</button>
						<?php if ($search !== ''): ?><a href="?name=tkk8&amp;file=tabaingroup&amp;op=tkk8_read" class="btn btn-outline-secondary">ล้างค่า</a><?php endif; ?>
					</div>
				</div>
			</form>
		</div>
	</div>

	<?php if (empty($rows)): ?>
		<div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">ไม่พบรายการหนังสือเวียนไปยังโรงเรียนของกลุ่ม</div></div>
	<?php else: ?>
		<div class="card border-0 shadow-sm d-none d-lg-block">
			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0 small">
					<thead class="table-light border-bottom">
						<tr class="text-secondary">
							<th>เรื่อง</th>
							<th class="text-center" style="width:160px;">วัน-เดือน-ปี</th>
							<th style="width:220px;">ผู้ส่ง</th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($rows as $r): $rid = (int)$r['id']; ?>
						<tr>
							<td><a href="popup.php?name=tkk8&amp;file=readtkk8_1&amp;id=<?= $rid ?>" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 620 })" class="highslide text-decoration-none fw-medium text-dark"><?= Security::e($r['topic'] ?? '-') ?></a></td>
							<td class="text-center text-muted text-nowrap"><?= !empty($r['post_date']) ? ThaiTimeConvert($r['post_date'], '', '') : '-' ?></td>
							<td class="text-secondary"><?= Security::e($r['posted'] ?? '-') ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<div class="card border-0 shadow-sm d-lg-none">
			<div class="list-group list-group-flush">
				<?php foreach ($rows as $r): $rid = (int)$r['id']; ?>
					<div class="list-group-item py-2 px-3">
						<a href="popup.php?name=tkk8&amp;file=readtkk8_1&amp;id=<?= $rid ?>" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 620 })" class="highslide text-decoration-none fw-medium text-dark d-block mb-1"><?= Security::e($r['topic'] ?? '-') ?></a>
						<div class="small text-muted">
							<?= !empty($r['post_date']) ? ThaiTimeConvert($r['post_date'], '', '') : '-' ?> จาก <?= Security::e($r['posted'] ?? '-') ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>
	<?php if (function_exists('mo_ui_pagination')) mo_ui_pagination($page, $pages, $baseUrl); ?>
</div>
