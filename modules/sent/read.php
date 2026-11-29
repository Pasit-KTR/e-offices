<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

$doc_id = intval($_GET['id'] ?? 0);
$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);

$q_doc = $db->select_query("SELECT * FROM " . TB_SENT . " WHERE id='{$doc_id}' LIMIT 1");
$doc = $q_doc ? $db->fetch($q_doc) : false;

if (!empty($doc)) {
	@$db->select_query("UPDATE " . TB_SENT . " SET pageview = pageview + 1 WHERE id='{$doc_id}'");
}
$db->closedb();

$priorities = array('1' => 'ปกติ', '2' => 'ด่วน', '3' => 'ด่วนมาก', '4' => 'ด่วนที่สุด');
$pr_val = (string)($doc['praphet'] ?? '1');
$pr_lbl = $priorities[$pr_val] ?? 'ปกติ';
$full_no = trim((string)($doc['tabain'] ?? '')) . trim((string)($doc['idtabain'] ?? ''));
?>
<div class="container py-3 px-2 px-md-3" style="max-width:860px;">
	<?php if (empty($doc)): ?>
		<div class="alert alert-warning text-center">ไม่พบข้อมูลหนังสือส่งลับที่ระบุ</div>
	<?php else: ?>
		<div class="card border-0 shadow-sm" style="border-radius:14px;overflow:hidden;">
			<div class="card-header bg-danger bg-opacity-10 border-bottom py-3 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
				<div class="d-flex align-items-center gap-2">
					<img src="images/crut.png" height="36" alt="">
					<div>
						<h5 class="mb-0 fw-bold text-danger">🔒 รายละเอียดหนังสือส่งลับ</h5>
						<div class="text-muted small">เลขทะเบียนส่งลับที่ <strong><?= htmlspecialchars((string)($doc['idtabain'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></strong> / พ.ศ. <?= htmlspecialchars((string)($doc['year'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
					</div>
				</div>
				<span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1 d-inline-flex align-items-center gap-1">
					<img src="myoffice/<?= htmlspecialchars($pr_val, ENT_QUOTES, 'UTF-8') ?>.png" width="14" height="14" alt="">
					<span><?= htmlspecialchars($pr_lbl, ENT_QUOTES, 'UTF-8') ?></span>
				</span>
			</div>

			<div class="card-body p-3 p-md-4">
				<div class="row g-3 mb-2">
					<div class="col-12 col-md-6">
						<div class="small text-muted">เลขทะเบียนส่งลับ</div>
						<div class="fw-bold text-dark"><?= htmlspecialchars($full_no !== '' ? $full_no : '-', ENT_QUOTES, 'UTF-8') ?></div>
					</div>
					<div class="col-12 col-md-6">
						<div class="small text-muted">ลงวันที่</div>
						<div class="fw-semibold text-dark">
							<?= !empty($doc['date']) ? thai_date_fullmonth(strtotime($doc['date'])) : '-' ?>
						</div>
					</div>
					<div class="col-12">
						<div class="small text-muted">เรื่อง</div>
						<div class="fw-bold text-danger fs-6"><?= htmlspecialchars((string)($doc['topic'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></div>
					</div>
					<div class="col-12 col-md-6">
						<div class="small text-muted">จาก (ผู้ออกเลขส่ง)</div>
						<div class="fw-semibold text-dark"><?= htmlspecialchars((string)($doc['posted'] ?? WEB_AREA), ENT_QUOTES, 'UTF-8') ?></div>
					</div>
					<div class="col-12 col-md-6">
						<div class="small text-muted">ถึง (หน่วยงานปลายทาง)</div>
						<div class="fw-semibold text-dark"><?= htmlspecialchars((string)($doc['kom'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></div>
					</div>
					<div class="col-12 col-md-6">
						<div class="small text-muted">วัน-เวลาที่ออกเลขส่ง</div>
						<div class="small text-dark">
							<?= !empty($doc['post_date']) ? ThaiTimeConvert($doc['post_date'], '', '2') : '-' ?>
						</div>
					</div>
				</div>

				<div class="alert alert-light border small text-muted mb-0 mt-3">
					🔒 โหมดหนังสือลับ: เก็บเป็นทะเบียนส่งหนังสือลับเท่านั้น ไม่จัดเก็บไฟล์แนบและไม่ส่งผ่านระบบออนไลน์
				</div>
			</div>
		</div>
	<?php endif; ?>
</div>
