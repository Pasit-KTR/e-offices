<?php
use App\Core\Security;
?>
<div class="container-fluid px-0">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">
				📜 ทะเบียนคำสั่ง <?= Security::e(defined('WEB_AREA') ? WEB_AREA : '') ?>
				<span class="badge rounded-pill text-bg-light border text-secondary align-middle ms-1">ปี <?= Security::e($year) ?></span>
				<span class="badge rounded-pill text-bg-primary align-middle ms-1"><?= number_format($total) ?></span>
			</h4>
			<div class="text-muted small">ตรวจสอบเลขที่คำสั่ง วันที่บังคับใช้ และดาวน์โหลดไฟล์คำสั่ง</div>
		</div>
		<div class="d-flex flex-wrap gap-2">
			<a href="export_register_excel.php?type=kamsang&amp;scope=office<?= $search !== '' ? '&amp;search=' . urlencode($search) : '' ?>" class="btn btn-outline-success btn-sm">📊 ส่งออก Excel</a>
			<?php if (!$isReadonly): ?>
				<a href="?name=kamsang&amp;file=addtabain&amp;op=kamsang_add" class="btn btn-outline-primary btn-sm">+ ออกเลขคำสั่ง</a>
			<?php endif; ?>
			<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
		</div>
	</div>

	<div class="card border-0 shadow-sm mb-3">
		<div class="card-body py-3">
			<form method="get" action="index.php" class="row g-2 align-items-center">
				<input type="hidden" name="name" value="kamsang">
				<input type="hidden" name="file" value="tabainkamsang">
				<input type="hidden" name="op" value="kamsang_read">
				<div class="col-12 col-md-auto">
					<label for="mo-s-ks" class="col-form-label fw-semibold text-secondary small mb-0">🔍 ค้นหาเลขที่คำสั่ง / เรื่อง / กลุ่มงาน</label>
				</div>
				<div class="col-12 col-md">
					<div class="input-group input-group-sm">
						<input id="mo-s-ks" name="search" type="text" class="form-control" placeholder="พิมพ์คำค้นหา..." value="<?= Security::e($search) ?>">
						<button type="submit" class="btn btn-outline-primary px-3 fw-semibold">ค้นหา</button>
						<?php if ($search !== ''): ?>
							<a href="?name=kamsang&amp;file=tabainkamsang&amp;op=kamsang_read" class="btn btn-outline-secondary">ล้างค่า</a>
						<?php endif; ?>
					</div>
				</div>
			</form>
		</div>
	</div>

	<?php if (empty($rows)): ?>
		<div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">ไม่พบรายการทะเบียนคำสั่ง</div></div>
	<?php else: ?>
		<!-- เดสก์ท็อป -->
		<div class="card border-0 shadow-sm d-none d-lg-block">
			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0 small">
					<thead class="table-light border-bottom">
						<tr class="text-secondary">
							<th class="text-center" style="width:110px;">เลขที่คำสั่ง</th>
							<th>เรื่อง</th>
							<th class="text-center" style="width:140px;">ทั้งนี้ตั้งแต่วันที่</th>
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
								<?php if (empty($files)): ?>
									<span class="text-muted">ไม่มีไฟล์</span>
								<?php else: ?>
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

		<!-- มือถือ & แท็บเล็ต: แสดงเฉพาะ เลขที่คำสั่ง / เรื่อง -->
		<div class="card border-0 shadow-sm d-lg-none">
			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0 small">
					<thead class="table-light border-bottom">
						<tr class="text-secondary">
							<th class="text-center text-nowrap" style="width:92px;">เลขที่คำสั่ง</th>
							<th>เรื่อง</th>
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
							<td>
								<?php if (!empty($files)): ?>
									<a href="<?= Security::e($dataDir . '/kamsang/' . $files[0]) ?>" target="_blank" class="text-decoration-none fw-medium text-dark">
										<?= $r['topic'] ?>
									</a>
								<?php else: ?>
									<span class="fw-medium text-dark"><?= $r['topic'] ?></span>
								<?php endif; ?>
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
