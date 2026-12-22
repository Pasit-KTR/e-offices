<?php
use App\Core\Security;
$months = [1=>'ม.ค.',2=>'ก.พ.',3=>'มี.ค.',4=>'เม.ย.',5=>'พ.ค.',6=>'มิ.ย.',7=>'ก.ค.',8=>'ส.ค.',9=>'ก.ย.',10=>'ต.ค.',11=>'พ.ย.',12=>'ธ.ค.'];
?>
<div class="container-fluid px-0">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">
				📥 ทะเบียนรับหนังสือราชการ
				<span class="badge rounded-pill text-bg-light border text-secondary align-middle ms-1">ปี <?= Security::e($year) ?></span>
				<span class="badge rounded-pill text-bg-primary align-middle ms-1"><?= number_format($total) ?></span>
			</h4>
			<div class="text-muted small">คลิกที่ชื่อเรื่องเพื่อเปิดดูรายละเอียดและเอกสารแนบ</div>
		</div>
		<div class="d-flex flex-wrap gap-2">
			<button type="button" class="btn btn-success btn-sm fw-semibold mo-reg-open-export">
				☑️ เลือกหนังสือส่งออก Excel <span class="badge bg-white text-success ms-1 d-none mo-reg-open-badge"></span>
			</button>
			<a href="export_register_excel.php?type=tkk2&amp;scope=office&amp;sign=1<?= $search !== '' ? '&amp;search=' . urlencode($search) : '' ?>" class="btn btn-outline-success btn-sm">📊 ส่งออก Excel ทั้งหมด</a>
			<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
		</div>
	</div>

	<!-- ลิงก์ทะเบียนรับรายเดือน -->
	<div class="card border-0 shadow-sm mb-3">
		<div class="card-body py-2 px-3">
			<div class="d-flex flex-wrap align-items-center gap-1 small">
				<span class="text-secondary fw-semibold me-1">📅 รายเดือน:</span>
				<?php foreach ($months as $mNum => $mLbl): ?>
					<a href="javascript:NewWindow('popup.php?name=tkk2&file=tabainrubmonth<?= $mNum ?>','acepopup','1024','720','center','front');" class="btn btn-outline-secondary btn-sm py-0 px-2"><?= $mLbl ?></a>
				<?php endforeach; ?>
			</div>
		</div>
	</div>

	<div class="card border-0 shadow-sm mb-3">
		<div class="card-body py-3">
			<form method="get" action="index.php" class="row g-2 align-items-center" data-mo-year-picker="1">
				<input type="hidden" name="name" value="tkk2">
				<input type="hidden" name="file" value="tabainrub">
				<?php include __DIR__ . '/../partials/year_filter.php'; ?>
				<div class="col-12 col-md-auto">
					<label for="mo-s-tkk2" class="col-form-label fw-semibold text-secondary small mb-0">🔍 ค้นหาเลขรับ / เลขหนังสือ / เรื่อง / หน่วยงาน</label>
				</div>
				<div class="col-12 col-md">
					<div class="input-group input-group-sm">
						<input id="mo-s-tkk2" name="search" type="text" class="form-control" placeholder="พิมพ์คำค้นหา..." value="<?= Security::e($search) ?>">
						<button type="submit" class="btn btn-outline-primary px-3 fw-semibold">ค้นหา</button>
						<?php if ($search !== ''): ?>
							<a href="?name=tkk2&amp;file=tabainrub" class="btn btn-outline-secondary">ล้างค่า</a>
						<?php endif; ?>
					</div>
				</div>
			</form>
		</div>
	</div>

	<?php if (empty($rows)): ?>
		<div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">ไม่พบรายการทะเบียนรับหนังสือราชการ</div></div>
	<?php else: ?>
		<div id="mo-reg-sel-bar" class="d-none mb-3"></div>

		<!-- เดสก์ท็อป -->
		<div id="mo-reg-desktop-wrap" class="card border-0 shadow-sm d-none d-lg-block">
			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0 small">
					<thead class="table-light border-bottom">
						<tr class="text-secondary">
							<th class="text-center" style="width:40px;"><input type="checkbox" class="form-check-input mo-reg-check-all" data-target="#mo-reg-desktop-wrap" aria-label="เลือกทั้งหมดในหน้านี้"></th>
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
						$rseq = (int)($r['_seq'] ?? 0);
						$praphet = Security::e($r['praphet'] ?? '1');
					?>
						<tr>
							<td class="text-center"><input type="checkbox" class="form-check-input mo-reg-check" value="<?= $rid ?>" data-seq="<?= $rseq ?>" aria-label="เลือกเลขรับที่ <?= $rseq ?>"></td>
							<td class="text-center text-muted fw-semibold"><?= Security::e(thainumDigit((string)($r['idtabain'] ?? $rid))) ?></td>
							<td class="fw-medium text-nowrap"><?= Security::e(thainumDigit((string)($r['tabain'] ?? '-'))) ?></td>
							<td class="text-center"><img src="myoffice/<?= $praphet ?>.png" width="16" height="16" alt=""></td>
							<td>
								<a href="popup.php?name=tkk2&amp;file=readtkk2&amp;id=<?= $rid ?>" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 600 })" class="highslide text-decoration-none fw-medium text-dark">
									<?= Security::e(thainumDigit((string)($r['topic'] ?? ''))) ?>
								</a>
							</td>
							<td class="text-center text-muted text-nowrap"><?= !empty($r['post_date']) ? @thainumDigit(thai_date_short($r['post_date'], '', '')) : '-' ?></td>
							<td class="text-secondary"><?= Security::e(thainumDigit((string)($r['school'] ?? '-'))) ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<!-- มือถือ & แท็บเล็ต: แสดงเฉพาะ เลือก / เลขรับ / ประเภท / เรื่อง -->
		<div id="mo-reg-mobile-wrap" class="card border-0 shadow-sm d-lg-none">
			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0 small">
					<thead class="table-light border-bottom">
						<tr class="text-secondary">
							<th class="text-center" style="width:36px;"><input type="checkbox" class="form-check-input mo-reg-check-all" data-target="#mo-reg-mobile-wrap" aria-label="เลือกทั้งหมดในหน้านี้"></th>
							<th class="text-center text-nowrap" style="width:64px;">เลขรับ</th>
							<th class="text-center text-nowrap" style="width:44px;">ประเภท</th>
							<th>เรื่อง</th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($rows as $r):
						$rid = (int)$r['id'];
						$rseq = (int)($r['_seq'] ?? 0);
						$praphet = Security::e($r['praphet'] ?? '1');
					?>
						<tr>
							<td class="text-center"><input type="checkbox" class="form-check-input mo-reg-check" value="<?= $rid ?>" data-seq="<?= $rseq ?>" aria-label="เลือกเลขรับที่ <?= $rseq ?>"></td>
							<td class="text-center text-muted fw-semibold text-nowrap"><?= Security::e(thainumDigit((string)($r['idtabain'] ?? $rid))) ?></td>
							<td class="text-center"><img src="myoffice/<?= $praphet ?>.png" width="16" height="16" alt=""></td>
							<td>
								<a href="popup.php?name=tkk2&amp;file=readtkk2&amp;id=<?= $rid ?>" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 600 })" class="highslide text-decoration-none fw-medium text-dark">
									<?= Security::e(thainumDigit((string)($r['topic'] ?? ''))) ?>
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
	<?php
	$moRegExport = [
		'type'      => 'tkk2',
		'scope'     => 'office',
		'year'      => $year,
		'search'    => $search,
		'title'     => 'ทะเบียนรับหนังสือราชการ',
		'seqLabel'  => 'เลขรับ',
		'minSeq'    => (int)($minSeq ?? 0),
		'maxSeq'    => (int)($maxSeq ?? 0),
		'fullTotal' => (int)($fullTotal ?? $total),
	];
	require dirname(__DIR__) . '/partials/register_export_tools.php';
	?>
</div>
