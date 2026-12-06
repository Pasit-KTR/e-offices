<?php
use App\Core\Security;
?>
<div class="container-fluid px-0">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">
				📥 ทะเบียนรับหนังสือราชการของ<?= Security::e($groupName) ?>
				<span class="badge rounded-pill text-bg-light border text-secondary align-middle ms-1">ปี <?= Security::e($year) ?></span>
				<span class="badge rounded-pill text-bg-primary align-middle ms-1"><?= number_format($total) ?></span>
			</h4>
			<div class="text-muted small">คลิกที่ชื่อเรื่องเพื่อเปิดดูรายละเอียดและไฟล์แนบ</div>
		</div>
		<div class="d-flex flex-wrap gap-2">
			<a href="export_register_excel.php?type=tkk2&amp;scope=group<?= $search !== '' ? '&amp;search=' . urlencode($search) : '' ?>" class="btn btn-outline-success btn-sm">📊 ส่งออก Excel</a>
			<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
		</div>
	</div>

	<div class="card border-0 shadow-sm mb-3">
		<div class="card-body py-3">
			<form method="get" action="index.php" class="row g-2 align-items-center">
				<input type="hidden" name="name" value="tkk2">
				<input type="hidden" name="file" value="tabaingroup">
				<div class="col-12 col-md-auto"><label for="mo-g-tkk2" class="col-form-label fw-semibold text-secondary small mb-0">🔍 ค้นหาเลขหนังสือ / เรื่อง / หน่วยงาน</label></div>
				<div class="col-12 col-md">
					<div class="input-group input-group-sm">
						<input id="mo-g-tkk2" name="search" type="text" class="form-control" placeholder="พิมพ์คำค้นหา..." value="<?= Security::e($search) ?>">
						<button type="submit" class="btn btn-outline-primary px-3 fw-semibold">ค้นหา</button>
						<?php if ($search !== ''): ?><a href="?name=tkk2&amp;file=tabaingroup" class="btn btn-outline-secondary">ล้างค่า</a><?php endif; ?>
					</div>
				</div>
			</form>
		</div>
	</div>

	<?php if (empty($rows)): ?>
		<div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">ไม่พบรายการทะเบียนรับของกลุ่ม</div></div>
	<?php else: ?>
		<div class="card border-0 shadow-sm d-none d-lg-block">
			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0 small">
					<thead class="table-light border-bottom">
						<tr class="text-secondary">
							<th class="text-center" style="width:76px;">เลขรับ</th>
							<th style="width:155px;">เลขหนังสือ</th>
							<th class="text-center" style="width:54px;">ประเภท</th>
							<th>เรื่อง</th>
							<th class="text-center" style="width:120px;">วัน-เดือน-ปี</th>
							<th style="width:200px;">จาก</th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($rows as $r):
						$rid = (int)$r['id'];
						$praphet = Security::e($r['praphet'] ?? '1');
					?>
						<tr>
							<td class="text-center text-muted fw-semibold"><?= Security::e(thainumDigit((string)($r['idtabain'] ?? $rid))) ?></td>
							<td class="fw-medium text-nowrap"><?= Security::e(thainumDigit((string)($r['tabain'] ?? '-'))) ?></td>
							<td class="text-center"><img src="myoffice/<?= $praphet ?>.png" width="16" height="16" alt=""></td>
							<td><a href="popup.php?name=tkk2&amp;file=readtkk2_group&amp;id=<?= $rid ?>" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 600 })" class="highslide text-decoration-none fw-medium text-dark"><?= Security::e(thainumDigit((string)($r['topic'] ?? ''))) ?></a></td>
							<td class="text-center text-muted text-nowrap"><?= !empty($r['post_date']) ? @thainumDigit(thai_date_short($r['post_date'], '', '')) : '-' ?></td>
							<td class="text-secondary"><?= Security::e(thainumDigit((string)($r['school'] ?? '-'))) ?></td>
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
						<div class="d-flex flex-wrap justify-content-between gap-2 mb-1 small">
							<span class="badge text-bg-light border text-primary fw-semibold">รับที่ <?= Security::e(thainumDigit((string)($r['idtabain'] ?? $rid))) ?> · <?= Security::e(thainumDigit((string)($r['tabain'] ?? '-'))) ?></span>
							<span class="text-muted"><?= !empty($r['post_date']) ? @thainumDigit(thai_date_short($r['post_date'], '', '')) : '-' ?></span>
						</div>
						<a href="popup.php?name=tkk2&amp;file=readtkk2_group&amp;id=<?= $rid ?>" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 600 })" class="highslide text-decoration-none fw-semibold text-dark d-flex align-items-start gap-2 mb-1">
							<img src="myoffice/<?= $praphet ?>.png" width="15" height="15" alt="" class="mt-1 flex-shrink-0">
							<span><?= Security::e(thainumDigit((string)($r['topic'] ?? ''))) ?></span>
						</a>
						<div class="small text-secondary">🏢 <?= Security::e(thainumDigit((string)($r['school'] ?? '-'))) ?></div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<?php if (function_exists('mo_ui_pagination')) mo_ui_pagination($page, $pages, $baseUrl); ?>
</div>
