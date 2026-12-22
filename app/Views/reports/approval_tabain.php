<?php
use App\Core\Security;
?>
<div class="container-fluid px-0">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">
				✈️ ทะเบียนไปราชการสำนักงาน <?= Security::e(defined('WEB_AREA') ? WEB_AREA : '') ?>
				<span class="badge rounded-pill text-bg-light border text-secondary align-middle ms-1">ปี <?= Security::e($year) ?></span>
				<span class="badge rounded-pill text-bg-primary align-middle ms-1"><?= number_format($total) ?></span>
			</h4>
			<div class="text-muted small">รายการขออนุญาตไปราชการที่ได้รับอนุมัติแล้ว คลิกที่เรื่องเพื่อเปิดดูเอกสาร</div>
		</div>
		<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
	</div>

	<div class="card border-0 shadow-sm mb-3">
		<div class="card-body py-3">
			<form method="get" action="index.php" class="row g-2 align-items-center" data-mo-year-picker="1">
				<input type="hidden" name="name" value="approval">
				<input type="hidden" name="file" value="tabainratchakan">
				<input type="hidden" name="op" value="approval_read">
				<?php include __DIR__ . '/../partials/year_filter.php'; ?>
				<div class="col-12 col-md-auto">
					<label for="mo-s-app" class="col-form-label fw-semibold text-secondary small mb-0">🔍 ค้นหาเรื่อง / ชื่อผู้ขออนุญาต</label>
				</div>
				<div class="col-12 col-md">
					<div class="input-group input-group-sm">
						<input id="mo-s-app" name="search" type="text" class="form-control" placeholder="พิมพ์คำค้นหา..." value="<?= Security::e($search) ?>">
						<button type="submit" class="btn btn-outline-primary px-3 fw-semibold">ค้นหา</button>
						<?php if ($search !== ''): ?>
							<a href="?name=approval&amp;file=tabainratchakan&amp;op=approval_read" class="btn btn-outline-secondary">ล้างค่า</a>
						<?php endif; ?>
					</div>
				</div>
			</form>
		</div>
	</div>

	<?php if (empty($rows)): ?>
		<div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">ไม่พบรายการทะเบียนไปราชการ</div></div>
	<?php else: ?>
		<!-- เดสก์ท็อป -->
		<div class="card border-0 shadow-sm d-none d-lg-block">
			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0 small">
					<thead class="table-light border-bottom">
						<tr class="text-secondary">
							<th class="text-center" style="width:52px;">ที่</th>
							<th>เรื่อง</th>
							<th class="text-center" style="width:125px;">เริ่ม</th>
							<th class="text-center" style="width:125px;">สิ้นสุด</th>
							<th style="width:210px;">ผู้ขออนุญาต</th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($rows as $r):
						$rid = (int)$r['id'];
					?>
						<tr>
							<td class="text-center"><img src="images/crut.png" width="18" alt=""></td>
							<td>
								<a href="javascript:NewWindow('popup2.php?name=approval&file=readapproval&id=<?= $rid ?>','acepopup','1024','720','center','front');" class="text-decoration-none fw-medium text-dark">
									<?= $r['rachakan'] ?>
								</a>
							</td>
							<td class="text-center text-muted text-nowrap"><?= !empty($r['date']) ? thai_date_short(strtotime((string)$r['date'])) : '-' ?></td>
							<td class="text-center text-muted text-nowrap"><?= !empty($r['date1']) ? thai_date_short(strtotime((string)$r['date1'])) : '-' ?></td>
							<td class="text-secondary"><?= Security::e($r['_requester_name']) ?></td>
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
							<th class="text-center text-nowrap" style="width:44px;">ประเภท</th>
							<th>เรื่อง</th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($rows as $r):
						$rid = (int)$r['id'];
					?>
						<tr>
							<td class="text-center"><img src="images/crut.png" width="16" alt=""></td>
							<td>
								<a href="javascript:NewWindow('popup2.php?name=approval&file=readapproval&id=<?= $rid ?>','acepopup','1024','720','center','front');" class="text-decoration-none fw-medium text-dark">
									<?= $r['rachakan'] ?>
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
