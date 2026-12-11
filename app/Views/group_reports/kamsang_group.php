<?php
use App\Core\Security;
?>
<div class="container-fluid px-0">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">
				📜 ทะเบียนคำสั่งของ<?= Security::e($groupName) ?>
				<span class="badge rounded-pill text-bg-light border text-secondary align-middle ms-1">ปี <?= Security::e($year) ?></span>
				<span class="badge rounded-pill text-bg-primary align-middle ms-1"><?= number_format($total) ?></span>
			</h4>
			<div class="text-muted small">ตรวจสอบเลขที่คำสั่งและดาวน์โหลดไฟล์คำสั่งของกลุ่มงาน</div>
		</div>
		<div class="d-flex flex-wrap gap-2">
			<a href="export_register_excel.php?type=kamsang&amp;scope=group<?= $search !== '' ? '&amp;search=' . urlencode($search) : '' ?>" class="btn btn-outline-success btn-sm">📊 ส่งออก Excel</a>
			<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
		</div>
	</div>

	<div class="card border-0 shadow-sm mb-3">
		<div class="card-body py-3">
			<form method="get" action="index.php" class="row g-2 align-items-center">
				<input type="hidden" name="name" value="kamsang">
				<input type="hidden" name="file" value="kamsanggroup">
				<div class="col-12 col-md-auto"><label for="mo-g-ks" class="col-form-label fw-semibold text-secondary small mb-0">🔍 ค้นหาเลขคำสั่ง / เรื่อง</label></div>
				<div class="col-12 col-md">
					<div class="input-group input-group-sm">
						<input id="mo-g-ks" name="search" type="text" class="form-control" placeholder="พิมพ์คำค้นหา..." value="<?= Security::e($search) ?>">
						<button type="submit" class="btn btn-outline-primary px-3 fw-semibold">ค้นหา</button>
						<?php if ($search !== ''): ?><a href="?name=kamsang&amp;file=kamsanggroup" class="btn btn-outline-secondary">ล้างค่า</a><?php endif; ?>
					</div>
				</div>
			</form>
		</div>
	</div>

	<?php if (empty($rows)): ?>
		<div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">ไม่พบรายการทะเบียนคำสั่งของกลุ่ม</div></div>
	<?php else: ?>
		<div class="card border-0 shadow-sm d-none d-lg-block">
			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0 small">
					<thead class="table-light border-bottom">
						<tr class="text-secondary">
							<th class="text-center" style="width:110px;">คำสั่งที่</th>
							<th>เรื่อง</th>
							<th class="text-center" style="width:140px;">ตั้งแต่วันที่</th>
							<th class="text-center" style="width:140px;">สั่ง ณ วันที่</th>
							<th class="text-center" style="width:170px;">ไฟล์แนบ</th>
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
					?>
						<tr>
							<td class="text-center fw-semibold text-primary text-nowrap"><?= Security::e(($r['idtabain'] ?? '') . '/' . ($r['year'] ?? '')) ?></td>
							<td class="fw-medium text-dark">
								<?php if (!$isReadonly): ?><a href="?name=kamsang&amp;file=addedit&amp;op=kamsang_edit&amp;id=<?= $rid ?>" class="text-decoration-none text-dark" title="คลิกเพื่อแก้ไข / แนบไฟล์"><?= $r['topic'] ?></a><?php else: ?><?= $r['topic'] ?><?php endif; ?>
								<?php $__by = trim((string)($r['posted'] ?? '')); $__kom = trim((string)($r['kom'] ?? '')); if ($__kom !== '' || $__by !== ''): ?><div class="text-muted" style="font-size:11.5px;"><?= Security::e($__kom) ?><?= $__by !== '' ? ' โดย ' . Security::e($__by) : '' ?></div><?php endif; ?>
							</td>
							<td class="text-center text-muted text-nowrap"><?= !empty($r['date']) ? thai_date_fullmonth(strtotime((string)$r['date'])) : '-' ?></td>
							<td class="text-center text-muted text-nowrap"><?= !empty($r['date1']) ? thai_date_fullmonth(strtotime((string)$r['date1'])) : '-' ?></td>
							<td class="text-center">
								<?php if (empty($files)): ?><span class="text-muted">ไม่มีไฟล์</span><?php else: ?>
									<div class="d-flex flex-wrap justify-content-center gap-1">
									<?php foreach ($files as $idx => $fn): ?>
										<a href="<?= Security::e($dataDir . '/kamsang/' . $fn) ?>" target="_blank" class="btn btn-outline-primary btn-sm py-0 px-2">ไฟล์ <?= $idx + 1 ?></a>
									<?php endforeach; ?>
									</div>
								<?php endif; ?>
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
				$files = array_values(array_filter([
					trim((string)($r['full_text'] ?? '')),
					trim((string)($r['full_texts'] ?? '')),
					trim((string)($r['full_textu'] ?? '')),
					trim((string)($r['full_texto'] ?? '')),
				]));
			?>
				<div class="card border-0 shadow-sm mb-2">
					<div class="card-body p-3">
						<div class="d-flex flex-wrap justify-content-between gap-2 mb-1 small">
							<span class="badge text-bg-light border text-primary fw-semibold">คำสั่งที่ <?= Security::e(($r['idtabain'] ?? '') . '/' . ($r['year'] ?? '')) ?></span>
							<span class="text-muted">สั่ง ณ <?= !empty($r['date1']) ? thai_date_fullmonth(strtotime((string)$r['date1'])) : '-' ?></span>
						</div>
						<div class="fw-semibold text-dark mb-2"><?= $r['topic'] ?></div>
						<div class="d-flex flex-wrap justify-content-between gap-2">
							<div class="d-flex flex-wrap gap-1">
								<?php foreach ($files as $idx => $fn): ?>
									<a href="<?= Security::e($dataDir . '/kamsang/' . $fn) ?>" target="_blank" class="btn btn-outline-primary btn-sm py-0 px-2">📎 ไฟล์ <?= $idx + 1 ?></a>
								<?php endforeach; ?>
							</div>
							<?php if (!$isReadonly): ?>
								<a href="?name=kamsang&amp;file=addedit&amp;op=kamsang_edit&amp;id=<?= $rid ?>" class="btn btn-outline-secondary btn-sm py-0 px-2">แก้ไข</a>
							<?php endif; ?>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<?php if (function_exists('mo_ui_pagination')) mo_ui_pagination($page, $pages, $baseUrl); ?>
</div>
