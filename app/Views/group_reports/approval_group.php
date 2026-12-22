<?php
use App\Core\Security;
?>
<div class="container-fluid px-0">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">
				✈️ ทะเบียนไปราชการของ<?= Security::e($groupName) ?>
				<span class="badge rounded-pill text-bg-primary align-middle ms-1"><?= number_format($total) ?></span>
			</h4>
			<div class="text-muted small">คลิกที่ชื่อเรื่องเพื่อเปิดดูรายละเอียดคำขออนุญาตไปราชการ</div>
		</div>
		<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
	</div>

	<div class="card border-0 shadow-sm mb-3">
		<div class="card-body py-3">
			<form method="get" action="index.php" class="row g-2 align-items-center" data-mo-year-picker="1">
				<input type="hidden" name="name" value="approval">
				<input type="hidden" name="file" value="tabainratchakangroup">
				<input type="hidden" name="op" value="approval_read">
				<?php include __DIR__ . '/../partials/year_filter.php'; ?>
				<div class="col-12 col-md-auto"><label for="mo-g-app" class="col-form-label fw-semibold text-secondary small mb-0">🔍 ค้นหาเรื่อง / ผู้ขออนุญาต</label></div>
				<div class="col-12 col-md">
					<div class="input-group input-group-sm">
						<input id="mo-g-app" name="search" type="text" class="form-control" placeholder="พิมพ์คำค้นหา..." value="<?= Security::e($search) ?>">
						<button type="submit" class="btn btn-outline-primary px-3 fw-semibold">ค้นหา</button>
						<?php if ($search !== ''): ?><a href="?name=approval&amp;file=tabainratchakangroup&amp;op=approval_read" class="btn btn-outline-secondary">ล้างค่า</a><?php endif; ?>
					</div>
				</div>
			</form>
		</div>
	</div>

	<?php if (empty($rows)): ?>
		<div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">ไม่พบรายการทะเบียนไปราชการของกลุ่ม</div></div>
	<?php else: ?>
		<div class="card border-0 shadow-sm d-none d-lg-block">
			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0 small">
					<thead class="table-light border-bottom">
						<tr class="text-secondary">
							<th class="text-center" style="width:52px;">ที่</th>
							<th>เรื่อง</th>
							<th class="text-center" style="width:120px;">เริ่ม</th>
							<th class="text-center" style="width:120px;">สิ้นสุด</th>
							<th style="width:180px;">ผู้ขออนุญาต</th>
							<th class="text-center" style="width:120px;">สถานะ</th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($rows as $r):
						$rid = (int)$r['id'];
						$st = trim((string)($r['comment'] ?? ''));
						$stCls = ($st === 'อนุมัติ') ? 'text-bg-success' : (($st === 'ไม่อนุมัติ') ? 'text-bg-danger' : 'text-bg-light border text-dark');
					?>
						<tr>
							<td class="text-center"><img src="images/crut.png" width="18" alt=""></td>
							<td><a href="javascript:NewWindow('popup2.php?name=approval&file=readapproval&id=<?= $rid ?>','acepopup','1024','720','center','front');" class="text-decoration-none fw-medium text-dark"><?= $r['rachakan'] ?></a></td>
							<td class="text-center text-muted text-nowrap"><?= !empty($r['date']) ? thai_date_short(strtotime((string)$r['date'])) : '-' ?></td>
							<td class="text-center text-muted text-nowrap"><?= !empty($r['date1']) ? thai_date_short(strtotime((string)$r['date1'])) : '-' ?></td>
							<td class="text-secondary"><?= Security::e($r['name'] ?? '-') ?></td>
							<td class="text-center"><span class="badge rounded-pill <?= $stCls ?>"><?= Security::e($st !== '' ? $st : 'รอดำเนินการ') ?></span></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<div class="d-lg-none">
			<?php foreach ($rows as $r):
				$rid = (int)$r['id'];
				$st = trim((string)($r['comment'] ?? ''));
				$stCls = ($st === 'อนุมัติ') ? 'text-bg-success' : (($st === 'ไม่อนุมัติ') ? 'text-bg-danger' : 'text-bg-light border text-dark');
			?>
				<div class="card border-0 shadow-sm mb-2">
					<div class="card-body p-3">
						<div class="d-flex justify-content-between align-items-center gap-2 mb-1 small">
							<span class="text-muted">📅 <?= !empty($r['date']) ? thai_date_short(strtotime((string)$r['date'])) : '-' ?> – <?= !empty($r['date1']) ? thai_date_short(strtotime((string)$r['date1'])) : '-' ?></span>
							<span class="badge rounded-pill <?= $stCls ?>"><?= Security::e($st !== '' ? $st : 'รอดำเนินการ') ?></span>
						</div>
						<a href="javascript:NewWindow('popup2.php?name=approval&file=readapproval&id=<?= $rid ?>','acepopup','1024','720','center','front');" class="text-decoration-none fw-semibold text-dark d-block mb-1"><?= $r['rachakan'] ?></a>
						<div class="small text-secondary">👤 <?= Security::e($r['name'] ?? '-') ?></div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<?php if (function_exists('mo_ui_pagination')) mo_ui_pagination($page, $pages, $baseUrl); ?>
</div>
