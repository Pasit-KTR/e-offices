<?php
use App\Core\Security;
$curUid = (int)($user['id'] ?? 0);
?>
<div class="container-md px-0" style="max-width:820px;">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<h4 class="mb-0 fw-bold text-dark">📢 รายละเอียดประกาศ</h4>
		<a href="?name=publish&amp;file=tabainpublish" class="btn btn-outline-secondary btn-sm">&larr; กลับทะเบียนประกาศ</a>
	</div>

	<?php if (!$doc): ?>
		<div class="card border-0 shadow-sm">
			<div class="card-body text-center py-5 text-muted">
				<div class="mb-2">ไม่พบรายการประกาศที่ระบุ</div>
				<a href="?name=publish&amp;file=tabainpublish" class="btn btn-outline-primary btn-sm">กลับไปทะเบียนประกาศ</a>
			</div>
		</div>
	<?php else:
		$files = array_values(array_filter([
			trim((string)($doc['full_text'] ?? '')),
			trim((string)($doc['full_texts'] ?? '')),
			trim((string)($doc['full_textu'] ?? '')),
			trim((string)($doc['full_texto'] ?? '')),
		]));
		// เจ้าของประกาศแก้ไขเองไม่ได้ (เฉพาะผู้ดูแลระบบ)
		$canEdit = !$isReadonly && !empty($_SESSION['admin_user']) && (int)($doc['posted'] ?? 0) !== $curUid;
	?>
		<div class="card border-0 shadow-sm">
			<div class="card-header bg-white py-3 d-flex flex-wrap align-items-start justify-content-between gap-2">
				<div>
					<div class="mb-1">
						<span class="badge rounded-pill text-bg-light border text-primary">ประกาศที่ <?= Security::e($doc['tabain'] ?? $doc['id']) ?><?= !empty($doc['yearpublish']) ? '/' . Security::e($doc['yearpublish']) : '' ?></span>
					</div>
					<h5 class="mb-1 fw-bold text-dark"><?= $doc['topic'] ?></h5>
					<div class="d-flex flex-wrap gap-3 small text-muted">
						<span>📅 ประกาศ ณ วันที่: <strong class="text-dark"><?= !empty($doc['date2']) ? ThaiTimeConvert($doc['date2']) : '-' ?></strong></span>
						<span>👤 ผู้ลงประกาศ: <strong class="text-dark"><?= Security::e($doc['_poster_name'] ?? '-') ?></strong></span>
					</div>
				</div>
				<?php if ($canEdit): ?>
					<a href="?name=publish&amp;file=edit&amp;op=publish_edit&amp;id=<?= (int)$doc['id'] ?>" class="btn btn-outline-secondary btn-sm">แก้ไขประกาศ</a>
				<?php endif; ?>
			</div>
			<div class="card-body p-3 p-md-4">
				<div class="fw-semibold text-secondary small mb-2">📎 เอกสารแนบ</div>
				<?php if (empty($files)): ?>
					<div class="text-muted small">ไม่มีเอกสารแนบ</div>
				<?php else: ?>
					<div class="d-flex flex-wrap gap-2">
						<?php foreach ($files as $idx => $fn): ?>
							<a href="<?= Security::e($dataDir . '/publish/' . $fn) ?>" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm">
								📎 เปิดไฟล์แนบ <?= $idx + 1 ?>
							</a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
		</div>
	<?php endif; ?>
</div>
