<?php
CheckUsersch($_SESSION['usersch_user'], $_SESSION['usersch_pwd']);

$doc_id = intval($_GET['id'] ?? 0);
$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);

$q_doc = $db->select_query("SELECT * FROM " . TB_TKK7 . " WHERE id='{$doc_id}' LIMIT 1");
$doc = $q_doc ? $db->fetch($q_doc) : false;

$sender_sch = '';
$all_target_schools = array();

if (!empty($doc)) {
	$sch_order_sql = function_exists('mo_school_order_sql') ? mo_school_order_sql() : 'name ASC, id ASC';
	$sch_map = array();
	$sch_rank = array();
	$rk = 0;
	$q_sch = $db->select_query("SELECT id, name FROM " . TB_usersch . " ORDER BY {$sch_order_sql}");
	while ($q_sch && ($sr = $db->fetch($q_sch))) {
		$sid_k = intval($sr['id']);
		$sch_map[$sid_k]  = trim((string)$sr['name']);
		$sch_rank[$sid_k] = $rk++;
	}

	$sender_sch = $sch_map[intval($doc['posted'] ?? 0)] ?? '';

	$target_ids = array();
	$cat_raw = trim((string)($doc['category'] ?? ''));
	if (strpos($cat_raw, ',') !== false) {
		$parts = array_filter(array_map('intval', explode(',', $cat_raw)), function($v) { return $v > 0; });
		foreach (array_unique($parts) as $sid) {
			if (isset($sch_map[$sid])) $target_ids[$sid] = true;
		}
	}
	foreach ($target_ids as $sid => $_) {
		$all_target_schools[] = array(
			'name' => $sch_map[$sid],
			'rank' => $sch_rank[$sid] ?? 999999,
		);
	}
	usort($all_target_schools, function($a, $b) {
		if ($a['rank'] !== $b['rank']) return $a['rank'] - $b['rank'];
		return strcmp($a['name'], $b['name']);
	});
}
$db->closedb();

$priorities = array('1' => 'ปกติ', '2' => 'ด่วน', '3' => 'ด่วนมาก', '4' => 'ด่วนที่สุด');
$pr_val = (string)($doc['praphet'] ?? '1');
$pr_lbl = $priorities[$pr_val] ?? 'ปกติ';
$data_dir = defined('DATA_DIR') ? rtrim((string)DATA_DIR, '/\\') : 'data';
?>
<div class="container py-3 px-2 px-md-3" style="max-width:860px;">
	<?php if (empty($doc)): ?>
		<div class="alert alert-warning text-center">ไม่พบข้อมูลหนังสือรับจากโรงเรียนที่ระบุ</div>
	<?php else: ?>
		<div class="card border-0 shadow-sm" style="border-radius:14px;overflow:hidden;">
			<div class="card-header bg-light border-bottom py-3 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
				<div class="d-flex align-items-center gap-2">
					<img src="images/crut.png" height="36" alt="">
					<div>
						<h5 class="mb-0 fw-bold text-dark">📥 รายละเอียดหนังสือรับจากโรงเรียน</h5>
						<div class="text-muted small">ทะเบียนรับหนังสือจากโรงเรียน<?= !empty($doc['year']) ? (' · พ.ศ. ' . htmlspecialchars((string)$doc['year'], ENT_QUOTES, 'UTF-8')) : '' ?></div>
					</div>
				</div>
				<span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-2 py-1 d-inline-flex align-items-center gap-1">
					<img src="myoffice/<?= htmlspecialchars($pr_val, ENT_QUOTES, 'UTF-8') ?>.png" width="14" height="14" alt="">
					<span><?= htmlspecialchars($pr_lbl, ENT_QUOTES, 'UTF-8') ?></span>
				</span>
			</div>

			<div class="card-body p-3 p-md-4">
				<div class="d-flex flex-column gap-2 mb-3 text-start">
					<div>
						<span class="small text-muted">เรื่อง</span>
						<span class="fw-bold text-primary fs-6 ms-1"><?= htmlspecialchars((string)($doc['topic'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></span>
					</div>
					<div class="d-flex flex-wrap align-items-baseline gap-y-1">
						<div class="me-3">
							<span class="small text-muted">เลขที่หนังสือ</span>
							<span class="fw-bold text-dark ms-1"><?= htmlspecialchars((string)($doc['tabain'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></span>
						</div>
						<div>
							<span class="small text-muted">ลงวันที่</span>
							<span class="fw-semibold text-dark ms-1"><?= !empty($doc['date']) ? thai_date_fullmonth(strtotime((string)$doc['date'])) : '-' ?></span>
						</div>
					</div>
					<div class="d-flex flex-wrap align-items-baseline gap-y-1">
						<div class="me-3">
							<span class="small text-muted">จาก</span>
							<span class="fw-semibold text-dark ms-1"><?= htmlspecialchars($sender_sch !== '' ? $sender_sch : '-', ENT_QUOTES, 'UTF-8') ?></span>
						</div>
						<div>
							<span class="small text-muted">วัน-เวลาที่ส่งหนังสือ</span>
							<span class="fw-semibold text-dark ms-1"><?= !empty($doc['post_date']) ? (thai_date_fullmonth((int)$doc['post_date']) . ' เวลา ' . date('H:i', (int)$doc['post_date']) . ' น.') : '-' ?></span>
						</div>
					</div>
				</div>

				<!-- ไฟล์แนบ -->
				<div class="p-3 bg-light rounded-3 border mb-3 text-start">
					<div class="small fw-bold text-dark mb-2">📎 รายการเอกสารแนบ</div>
					<div class="d-flex flex-wrap gap-2">
						<?php
						$atts = array(
							'full_text'  => array('📄 หนังสือนำ', 'btn-outline-danger'),
							'full_texts' => array('📎 สิ่งที่ส่งมาด้วย 1', 'btn-outline-secondary'),
							'full_textu' => array('📎 สิ่งที่ส่งมาด้วย 2', 'btn-outline-secondary'),
							'full_texto' => array('📎 สิ่งที่ส่งมาด้วย 3', 'btn-outline-secondary'),
						);
						$has_att = false;
						foreach ($atts as $col => $meta) {
							$fn = trim((string)($doc[$col] ?? ''));
							if ($fn === '') continue;
							$has_att = true;
							$href = file_exists($data_dir . '/tkk7/' . $fn) ? ($data_dir . '/tkk7/' . $fn) : ('data/tkk7/' . $fn);
							echo '<a href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '" target="_blank" class="btn ' . $meta[1] . ' btn-sm">' . $meta[0] . '</a>';
						}
						if (!$has_att) {
							echo '<span class="text-muted small">ยังไม่มีไฟล์เอกสารแนบ</span>';
						}
						?>
					</div>
				</div>

				<?php if (!empty($all_target_schools)): ?>
				<div class="p-3 bg-white rounded-3 border text-start">
					<div class="small fw-bold text-dark mb-2">📨 ถึง</div>
					<ol class="mb-0 ps-3 small row g-1">
						<?php foreach ($all_target_schools as $ts): ?>
							<li class="col-12 col-sm-6 text-dark"><?= htmlspecialchars($ts['name'], ENT_QUOTES, 'UTF-8') ?></li>
						<?php endforeach; ?>
					</ol>
				</div>
				<?php endif; ?>
			</div>
		</div>
	<?php endif; ?>
</div>
