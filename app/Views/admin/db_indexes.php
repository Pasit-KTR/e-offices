<?php
use App\Core\Security;
$missing = 0;
foreach ($indexes as $ix) {
	if ($ix['table_exists'] && !$ix['exists']) $missing++;
}
?>
<div class="container-lg py-3 px-2 px-md-3" style="max-width:960px;">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
		<div>
			<h4 class="mb-0 fw-bold text-dark">⚡ เร่งความเร็วฐานข้อมูล (DB Index Optimizer)</h4>
			<div class="text-muted small">ตรวจสอบและเพิ่ม Index ให้ตารางหลักของฐานข้อมูล <code><?= Security::e(defined('DB_NAME') ? DB_NAME : '') ?></code></div>
		</div>
		<a href="?name=admin&amp;file=main" class="btn btn-outline-secondary btn-sm">&larr; กลับศูนย์จัดการระบบ</a>
	</div>

	<?php if ($msg !== ''): ?><div class="alert alert-success py-2 px-3 small fw-semibold"><?= Security::e($msg) ?></div><?php endif; ?>
	<?php if ($err !== ''): ?><div class="alert alert-danger py-2 px-3 small fw-semibold"><?= Security::e($err) ?></div><?php endif; ?>

	<div class="card border-0 shadow-sm mb-3">
		<div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-2">
			<div class="small">
				<?php if ($missing > 0): ?>
					พบ Index ที่แนะนำให้เพิ่ม <strong class="text-danger"><?= $missing ?> รายการ</strong> (ปลอดภัย ไม่กระทบข้อมูลเดิม)
				<?php else: ?>
					<span class="text-success fw-bold">✅ ตารางหลักมี Index ครบทุกรายการแล้ว</span>
				<?php endif; ?>
			</div>
			<?php if ($missing > 0): ?>
			<form method="post" action="?name=admin&amp;file=db_indexes">
				<?= Security::csrfField() ?>
				<button type="submit" name="apply_indexes" value="1" class="btn btn-outline-primary btn-sm fw-semibold">⚡ สร้าง Index ที่ขาดทั้งหมด (<?= $missing ?>)</button>
			</form>
			<?php endif; ?>
		</div>
	</div>

	<div class="card border-0 shadow-sm">
		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0 small">
				<thead class="table-light">
					<tr>
						<th>ตาราง</th>
						<th>ชื่อ Index</th>
						<th>คอลัมน์</th>
						<th>ประโยชน์</th>
						<th class="text-center" style="width:110px;">สถานะ</th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ($indexes as $ix): ?>
					<tr>
						<td class="fw-semibold"><code><?= Security::e($ix['table']) ?></code></td>
						<td><code><?= Security::e($ix['index']) ?></code></td>
						<td class="text-secondary"><?= Security::e($ix['cols']) ?></td>
						<td class="text-muted"><?= Security::e($ix['desc']) ?></td>
						<td class="text-center">
							<?php if (!$ix['table_exists']): ?>
								<span class="badge rounded-pill text-bg-secondary">ไม่พบตาราง</span>
							<?php elseif ($ix['exists']): ?>
								<span class="badge rounded-pill text-bg-success">มีแล้ว</span>
							<?php else: ?>
								<span class="badge rounded-pill text-bg-warning text-dark">ยังไม่มี</span>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>
