<?php
mo_require_any_login();

$doc_id = intval($_GET['id'] ?? 0);
$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);

$q_doc = $doc_id > 0 ? $db->select_query("SELECT * FROM " . TB_TKK8 . " WHERE id='{$doc_id}' LIMIT 1") : false;
$doc = $q_doc ? $db->fetch($q_doc) : false;

$detail_html = '';
$received_list = array();
$pending_list  = array();
$data_dir = defined('DATA_DIR') ? rtrim((string)DATA_DIR, '/\\') : 'data';

if (!empty($doc)) {
	@$db->select_query("UPDATE " . TB_TKK8 . " SET pageview = pageview + 1 WHERE id='{$doc_id}'");

	$txt_file = $data_dir . '/tkk8text/' . basename((string)($doc['post_date'] ?? '')) . '.txt';
	if (!empty($doc['post_date']) && is_file($txt_file)) {
		$raw_txt = (string)@file_get_contents($txt_file);
		$detail_html = trim(stripslashes(FixQuotes($raw_txt)));
		if (function_exists('mo_sec_sanitize_html')) $detail_html = mo_sec_sanitize_html($detail_html);
	}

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

	$received_map = array();
	$q_cmt = $db->select_query("SELECT * FROM " . TB_TKK8_COMMENT . " WHERE tkk8_id='{$doc_id}' AND catno <> '' ORDER BY id ASC");
	while ($q_cmt && ($cm = $db->fetch($q_cmt))) {
		$sid = intval($cm['catno']);
		if ($sid <= 0 || isset($received_map[$sid])) continue;
		$received_map[$sid] = true;
		$sch_name = $sch_map[$sid] ?? ('โรงเรียน #' . $sid);
		$received_list[] = array(
			'name' => $sch_name,
			'date' => intval($cm['post_date'] ?? 0),
			'rank' => $sch_rank[$sid] ?? 999999,
		);
	}

	$cat_raw = trim((string)($doc['category'] ?? ''));
	if ($cat_raw !== '') {
		$parts = array_filter(array_map('intval', explode(',', $cat_raw)), function($v) { return $v > 0; });
		foreach (array_unique($parts) as $sid) {
			if (!isset($received_map[$sid]) && isset($sch_map[$sid])) {
				$pending_list[] = array(
					'name' => $sch_map[$sid],
					'rank' => $sch_rank[$sid] ?? 999999,
				);
			}
		}
	}

	$sort_fn = function($a, $b) {
		if ($a['rank'] !== $b['rank']) return $a['rank'] - $b['rank'];
		return strcmp($a['name'], $b['name']);
	};
	usort($received_list, $sort_fn);
	usort($pending_list, $sort_fn);
}
$db->closedb();
$total_targets = count($received_list) + count($pending_list);
?>
<div class="container py-3 px-2 px-md-3" style="max-width:900px;">
	<?php if (empty($doc)): ?>
		<div class="alert alert-warning text-center shadow-sm border-0">ไม่พบข้อมูลหนังสือเวียนที่ระบุ</div>
	<?php else: ?>
		<div class="card border-0 shadow-sm" style="border-radius:14px;overflow:hidden;">
			<div class="card-header bg-light border-bottom py-3 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
				<div class="d-flex align-items-center gap-2">
					<img src="images/crut.png" height="36" alt="">
					<div>
						<h5 class="mb-0 fw-bold text-dark">🏫 รายละเอียดหนังสือเวียนไปยังโรงเรียน</h5>
						<div class="text-muted small">
							รหัสเอกสาร <strong>#<?= $doc_id ?></strong>
							<?= !empty($doc['year']) ? (' · พ.ศ. ' . htmlspecialchars((string)$doc['year'], ENT_QUOTES, 'UTF-8')) : '' ?>
							· 👁️ เข้าชม <?= number_format(intval($doc['pageview'] ?? 0)) ?> ครั้ง
						</div>
					</div>
				</div>
				<?php if ($total_targets > 0): ?>
					<span class="badge <?= count($pending_list) === 0 ? 'text-bg-success' : 'text-bg-primary' ?> rounded-pill px-3 py-2">
						รับแล้ว <?= count($received_list) ?> / <?= $total_targets ?> แห่ง
					</span>
				<?php endif; ?>
			</div>

			<div class="card-body p-3 p-md-4">
				<div class="row g-3 mb-3 text-start">
					<div class="col-12">
						<div class="small text-muted">เรื่อง</div>
						<div class="fw-bold text-primary fs-6"><?= htmlspecialchars((string)($doc['topic'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></div>
					</div>
					<div class="col-12 col-md-6">
						<div class="small text-muted">ผู้ส่ง</div>
						<div class="fw-semibold text-dark">👤 <?= htmlspecialchars(trim((string)($doc['posted'] ?? '')) !== '' ? (string)$doc['posted'] : '-', ENT_QUOTES, 'UTF-8') ?></div>
					</div>
					<div class="col-12 col-md-6">
						<div class="small text-muted">วันที่ส่ง</div>
						<div class="fw-semibold text-dark">🕒 <?= !empty($doc['post_date']) ? ThaiTimeConvert($doc['post_date'], '', '2') : '-' ?></div>
					</div>
				</div>

				<?php if ($detail_html !== ''): ?>
					<div class="p-3 bg-white rounded-3 border mb-3 text-start">
						<div class="small fw-bold text-secondary mb-2">📝 รายละเอียดเพิ่มเติม</div>
						<div class="small text-dark" style="line-height:1.7;word-break:break-word;"><?= $detail_html ?></div>
					</div>
				<?php endif; ?>

				<div class="p-3 bg-light rounded-3 border mb-3 text-start">
					<div class="small fw-bold text-dark mb-2">📎 รายการเอกสารแนบ</div>
					<div class="d-flex flex-wrap gap-2">
						<?php
						$atts = array(
							'full_text'  => array('📄 หนังสือนำ / ไฟล์ที่ 1', 'btn-outline-danger'),
							'full_texts' => array('📎 แนบฉบับ 1', 'btn-outline-secondary'),
							'full_textu' => array('📎 แนบฉบับ 2', 'btn-outline-secondary'),
							'full_texto' => array('📎 แนบฉบับ 3', 'btn-outline-secondary'),
						);
						$has_att = false;
						foreach ($atts as $col => $meta) {
							$fn = trim((string)($doc[$col] ?? ''));
							if ($fn === '') continue;
							$has_att = true;
							$href = is_file($data_dir . '/tkk8/' . $fn) ? ($data_dir . '/tkk8/' . $fn) : ('data/tkk8/' . $fn);
							echo '<a href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener" class="btn ' . $meta[1] . ' btn-sm fw-medium">' . $meta[0] . '</a>';
						}
						if (!$has_att) {
							echo '<span class="text-muted small">ไม่มีเอกสารแนบ</span>';
						}
						?>
					</div>
				</div>

				<div class="row g-3 text-start">
					<div class="col-12 col-md-6">
						<div class="border rounded-3 p-3 h-100 bg-success bg-opacity-10 border-success border-opacity-25">
							<div class="fw-bold small text-success mb-2">✓ โรงเรียนที่รับแล้ว (<?= count($received_list) ?>)</div>
							<?php if (empty($received_list)): ?>
								<div class="small text-muted">ยังไม่มีโรงเรียนกดรับ</div>
							<?php else: ?>
								<ol class="mb-0 ps-3 small">
									<?php foreach ($received_list as $it): ?>
										<li class="mb-1">
											<span class="text-dark fw-medium"><?= htmlspecialchars($it['name'], ENT_QUOTES, 'UTF-8') ?></span>
											<?php if ($it['date'] > 0): ?>
												<span class="text-muted d-block" style="font-size:0.78rem;"><?= ThaiTimeConvert($it['date'], '', '2') ?></span>
											<?php endif; ?>
										</li>
									<?php endforeach; ?>
								</ol>
							<?php endif; ?>
						</div>
					</div>
					<div class="col-12 col-md-6">
						<div class="border rounded-3 p-3 h-100 bg-warning bg-opacity-10 border-warning border-opacity-25">
							<div class="fw-bold small text-dark mb-2">⏳ โรงเรียนที่ยังไม่รับ (<?= count($pending_list) ?>)</div>
							<?php if (empty($pending_list)): ?>
								<div class="small text-success fw-semibold">รับครบทุกโรงเรียนแล้ว</div>
							<?php else: ?>
								<ol class="mb-0 ps-3 small">
									<?php foreach ($pending_list as $it): ?>
										<li class="mb-1 text-dark"><?= htmlspecialchars($it['name'], ENT_QUOTES, 'UTF-8') ?></li>
									<?php endforeach; ?>
								</ol>
							<?php endif; ?>
						</div>
					</div>
				</div>
			</div>
		</div>
	<?php endif; ?>
</div>
