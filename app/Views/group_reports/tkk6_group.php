<?php
use App\Core\Security;
?>
<div class="container-fluid px-0">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">
				📊 สถิติการลาของ<?= Security::e($groupName) ?>
				<?php if ($yearla !== ''): ?>
					<span class="badge rounded-pill text-bg-light border text-secondary align-middle ms-1">ปีงบประมาณ <?= Security::e($yearla) ?></span>
				<?php endif; ?>
				<span class="badge rounded-pill text-bg-primary align-middle ms-1"><?= count($rows) ?> คน</span>
			</h4>
			<div class="text-muted small">คลิกที่ชื่อบุคลากรเพื่อดูประวัติการลาโดยละเอียด</div>
		</div>
		<div class="d-flex flex-wrap align-items-center gap-2">
			<form method="get" action="index.php" class="row g-1 align-items-center m-0" data-mo-year-picker="1">
				<input type="hidden" name="name" value="tkk6">
				<input type="hidden" name="file" value="lagroup">
				<?php include __DIR__ . '/../partials/year_filter.php'; ?>
			</form>
			<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
		</div>
	</div>

	<?php if (empty($rows)): ?>
		<div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">ไม่พบรายชื่อบุคลากรในกลุ่มงาน</div></div>
	<?php else: ?>
		<div class="card border-0 shadow-sm d-none d-lg-block">
			<div class="table-responsive">
				<table class="table table-hover table-bordered align-middle mb-0 small">
					<thead class="table-light text-center">
						<tr>
							<th rowspan="2" class="align-middle" style="width:48px;">ที่</th>
							<th rowspan="2" class="align-middle text-start">ชื่อ - นามสกุล / ตำแหน่ง</th>
							<th colspan="2">ลาป่วย</th>
							<th colspan="2">ลากิจ</th>
							<th colspan="2">ลาคลอด</th>
							<th colspan="3">ลาพักผ่อน</th>
						</tr>
						<tr class="text-secondary">
							<th style="width:58px;">ครั้ง</th><th style="width:58px;">วัน</th>
							<th style="width:58px;">ครั้ง</th><th style="width:58px;">วัน</th>
							<th style="width:58px;">ครั้ง</th><th style="width:58px;">วัน</th>
							<th style="width:58px;">ครั้ง</th><th style="width:58px;">วัน</th><th style="width:72px;">คงเหลือ</th>
						</tr>
					</thead>
					<tbody>
					<?php $i = 1; foreach ($rows as $r): ?>
						<tr>
							<td class="text-center text-muted fw-semibold"><?= $i++ ?></td>
							<td>
								<a href="?name=tkk6&amp;file=checkall&amp;op=tkk6_read&amp;cat=<?= (int)$r['id'] ?>" class="text-decoration-none fw-semibold text-dark"><?= Security::e($r['name']) ?></a>
								<?php if ($r['posit'] !== ''): ?><div class="text-muted" style="font-size:11.5px;"><?= Security::e($r['posit']) ?></div><?php endif; ?>
							</td>
							<td class="text-center text-danger"><?= $r['poi_cnt'] ?></td>
							<td class="text-center text-primary fw-semibold"><?= $r['poi_days'] ?></td>
							<td class="text-center text-danger"><?= $r['kit_cnt'] ?></td>
							<td class="text-center text-primary fw-semibold"><?= $r['kit_days'] ?></td>
							<td class="text-center text-danger"><?= $r['klod_cnt'] ?></td>
							<td class="text-center text-primary fw-semibold"><?= $r['klod_days'] ?></td>
							<td class="text-center text-danger"><?= $r['rest_cnt'] ?></td>
							<td class="text-center text-primary fw-semibold"><?= $r['rest_days'] ?></td>
							<td class="text-center fw-bold text-success"><?= $r['remain'] ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<div class="d-lg-none">
			<?php $i = 1; foreach ($rows as $r): ?>
				<div class="card border-0 shadow-sm mb-2">
					<div class="card-body p-3">
						<a href="?name=tkk6&amp;file=checkall&amp;op=tkk6_read&amp;cat=<?= (int)$r['id'] ?>" class="text-decoration-none fw-semibold text-dark d-block">
							<?= $i++ ?>. <?= Security::e($r['name']) ?>
						</a>
						<?php if ($r['posit'] !== ''): ?><div class="text-muted small mb-2"><?= Security::e($r['posit']) ?></div><?php endif; ?>
						<div class="row g-1 text-center small">
							<div class="col-6"><div class="p-1 rounded bg-light">ป่วย: <strong><?= $r['poi_cnt'] ?></strong> ครั้ง / <strong><?= $r['poi_days'] ?></strong> วัน</div></div>
							<div class="col-6"><div class="p-1 rounded bg-light">กิจ: <strong><?= $r['kit_cnt'] ?></strong> ครั้ง / <strong><?= $r['kit_days'] ?></strong> วัน</div></div>
							<div class="col-6"><div class="p-1 rounded bg-light">คลอด: <strong><?= $r['klod_cnt'] ?></strong> ครั้ง / <strong><?= $r['klod_days'] ?></strong> วัน</div></div>
							<div class="col-6"><div class="p-1 rounded bg-light">พักผ่อน: <strong><?= $r['rest_days'] ?></strong> วัน · เหลือ <strong class="text-success"><?= $r['remain'] ?></strong></div></div>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>
