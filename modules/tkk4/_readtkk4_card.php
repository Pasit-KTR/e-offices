<?php
// Shared Bootstrap 5 Outgoing Document Popup Card (matches modules/tkk2/readtkk2.php style)
$doc_id = intval($_GET['id'] ?? 0);
$is_school_view = !empty($MO_TKK4_SCHOOL_VIEW);
$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);

$q_doc = $db->select_query("SELECT * FROM " . TB_TKK4 . " WHERE id='{$doc_id}' LIMIT 1");
$doc = $q_doc ? $db->fetch($q_doc) : false;

$sender_name = '';
$wg_name = '';
$received_schools = array();
$pending_schools  = array();
$all_target_schools = array();
$has_school_targets = false;

if (!empty($doc)) {
	@$db->select_query("UPDATE " . TB_TKK4 . " SET pageview = pageview + 1 WHERE id='{$doc_id}'");

	$owner_id = intval($doc['cat'] ?? $doc['posted'] ?? 0);
	if ($owner_id > 0) {
		$q_u = $db->select_query("SELECT category_name FROM " . TB_user . " WHERE id='{$owner_id}' LIMIT 1");
		$r_u = $q_u ? $db->fetch($q_u) : false;
		if (!empty($r_u['category_name'])) $sender_name = trim((string)$r_u['category_name']);
	}
	$kom_id = intval($doc['kom'] ?? 0);
	if ($kom_id > 0) {
		$q_wg = $db->select_query("SELECT category_name FROM " . TB_WORKING_CAT . " WHERE id='{$kom_id}' OR level='{$kom_id}' LIMIT 1");
		$r_wg = $q_wg ? $db->fetch($q_wg) : false;
		if (!empty($r_wg['category_name'])) $wg_name = trim((string)$r_wg['category_name']);
	}

	// ดึงรายชื่อโรงเรียนทั้งหมดเรียงตามลำดับหน้า tabainuserschool
	$sch_order_sql = function_exists('mo_school_order_sql') ? mo_school_order_sql() : 'name ASC, id ASC';
	$sch_map = array();
	$sch_rank = array();
	$rank_i = 0;
	$q_sch = $db->select_query("SELECT id, name FROM " . TB_usersch . " ORDER BY {$sch_order_sql}");
	while ($q_sch && ($sr = $db->fetch($q_sch))) {
		$sid_k = intval($sr['id']);
		$sch_map[$sid_k]  = trim((string)$sr['name']);
		$sch_rank[$sid_k] = $rank_i++;
	}

	// โรงเรียนที่กดรับแล้ว (TB_TKK4_COMMENT)
	$received_ids = array();
	$received_time = array();
	$q_cmt = $db->select_query("SELECT * FROM " . TB_TKK4_COMMENT . " WHERE tkk4_id='{$doc_id}' AND catno <> '' ORDER BY id ASC");
	while ($q_cmt && ($cm = $db->fetch($q_cmt))) {
		$sid = intval($cm['catno']);
		if ($sid <= 0) continue;
		$received_ids[$sid] = true;
		$sname = $sch_map[$sid] ?? ('โรงเรียน #' . $sid);
		if (function_exists('mo_comment_actor_info')) {
			$actor = mo_comment_actor_info('web_tkk4_comment', $cm, array('name' => $sname));
			if (!empty($actor['name'])) $sname = $actor['name'];
		}
		$rtime = !empty($cm['post_date']) ? ThaiTimeConvert($cm['post_date'], '', '2') : '';
		$received_time[$sid] = $rtime;
		$received_schools[] = array(
			'id'   => $sid,
			'name' => $sname,
			'time' => $rtime,
			'rank' => $sch_rank[$sid] ?? 999999,
		);
	}

	// โรงเรียนเป้าหมายที่ส่งถึง (category หรือ target_schools รูปแบบ ,1,2,3,)
	$cat_raw = trim((string)($doc['category'] ?? ''));
	if (strpos($cat_raw, ',') === false && !empty($doc['target_schools'])) {
		$cat_raw = trim((string)$doc['target_schools']);
	}
	$target_id_set = array();
	if (strpos($cat_raw, ',') !== false) {
		$parts = array_filter(array_map('intval', explode(',', $cat_raw)), function($v) { return $v > 0; });
		foreach (array_unique($parts) as $sid) {
			if (isset($sch_map[$sid])) {
				$target_id_set[$sid] = true;
			}
		}
	}
	foreach ($received_ids as $sid => $_) {
		if (isset($sch_map[$sid])) {
			$target_id_set[$sid] = true;
		}
	}

	if (!empty($target_id_set)) {
		$has_school_targets = true;
		foreach ($target_id_set as $sid => $_) {
			$rk = $sch_rank[$sid] ?? 999999;
			$all_target_schools[] = array(
				'id'       => $sid,
				'name'     => $sch_map[$sid],
				'received' => !empty($received_ids[$sid]),
				'rank'     => $rk,
			);
			if (empty($received_ids[$sid])) {
				$pending_schools[] = array(
					'id'   => $sid,
					'name' => $sch_map[$sid],
					'rank' => $rk,
				);
			}
		}
		$cmpRank = function($a, $b) {
			if ($a['rank'] !== $b['rank']) return $a['rank'] - $b['rank'];
			return strcmp($a['name'], $b['name']);
		};
		usort($all_target_schools, $cmpRank);
		usort($received_schools, $cmpRank);
		usort($pending_schools, $cmpRank);
	}
}
$db->closedb();

$priorities = array('1' => 'ปกติ', '2' => 'ด่วน', '3' => 'ด่วนมาก', '4' => 'ด่วนที่สุด');
$pr_val = (string)($doc['praphet'] ?? '1');
$pr_lbl = $priorities[$pr_val] ?? 'ปกติ';
$data_dir = defined('DATA_DIR') ? rtrim((string)DATA_DIR, '/\\') : 'data';

// เลขทะเบียนส่ง (รองรับทั้งกรณี tabain มีเลขแล้ว กับกรณีต้องต่อ tab + idtabain)
$idtabain = trim((string)($doc['idtabain'] ?? ''));
if (function_exists('mo_tkk4_format_tabain') && !empty($doc)) {
	$full_no = mo_tkk4_format_tabain($doc, false);
} else {
	$full_no = trim((string)($doc['tabain'] ?? ''));
	$tab_v = trim((string)($doc['tab'] ?? ''));
	if ($idtabain !== '' && substr($full_no, -strlen($idtabain)) !== $idtabain) {
		$full_no .= $tab_v . $idtabain;
	}
}
?>
<div class="container py-3 px-2 px-md-3" style="max-width:860px;">
	<?php if (empty($doc)): ?>
		<div class="alert alert-warning text-center">ไม่พบข้อมูลหนังสือส่งราชการที่ระบุ</div>
	<?php else: ?>
		<div class="card border-0 shadow-sm" style="border-radius:14px;overflow:hidden;">
			<div class="card-header bg-light border-bottom py-3 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
				<div class="d-flex align-items-center gap-2">
					<img src="images/crut.png" height="36" alt="ตราครุฑ" style="height:36px;width:auto;">
					<div>
						<h5 class="mb-0 fw-bold text-dark">📤 รายละเอียดหนังสือส่งราชการ</h5>
						<div class="text-muted small">เลขทะเบียนส่งที่ <strong><?= htmlspecialchars($idtabain !== '' ? $idtabain : '-', ENT_QUOTES, 'UTF-8') ?></strong> / พ.ศ. <?= htmlspecialchars((string)($doc['year'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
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
							<span class="small text-muted">เลขทะเบียนส่ง</span>
							<span class="fw-bold text-dark ms-1"><?= htmlspecialchars($full_no !== '' ? $full_no : '-', ENT_QUOTES, 'UTF-8') ?></span>
						</div>
						<div>
							<span class="small text-muted">ลงวันที่</span>
							<span class="fw-semibold text-dark ms-1"><?= !empty($doc['date']) ? thai_date_fullmonth(strtotime($doc['date'])) : '-' ?></span>
						</div>
					</div>
					<div class="d-flex flex-wrap align-items-baseline gap-y-1">
						<div class="me-3">
							<span class="small text-muted">จาก (ผู้ส่ง / กลุ่มงาน)</span>
							<span class="fw-semibold text-dark ms-1"><?= htmlspecialchars($sender_name !== '' ? $sender_name : WEB_AREA, ENT_QUOTES, 'UTF-8') ?><?= $wg_name !== '' ? (' ' . htmlspecialchars($wg_name, ENT_QUOTES, 'UTF-8')) : '' ?></span>
						</div>
						<div>
							<span class="small text-muted">วัน-เวลาที่ส่งหนังสือ</span>
							<span class="fw-semibold text-dark ms-1"><?= !empty($doc['post_date']) ? (thai_date_fullmonth((int)$doc['post_date']) . ' เวลา ' . date('H:i', (int)$doc['post_date']) . ' น.') : '-' ?></span>
						</div>
					</div>
					<?php if ($has_school_targets && !$is_school_view): ?>
					<div class="pt-1">
						<span class="small text-muted me-2">สรุปการรับหนังสือของโรงเรียน</span>
						<span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 me-1">✅ กดรับแล้ว <?= count($received_schools) ?> แห่ง</span>
						<span class="badge bg-warning bg-opacity-10 text-dark border border-warning border-opacity-50">⏳ ยังไม่รับ <?= count($pending_schools) ?> แห่ง</span>
					</div>
					<?php endif; ?>
				</div>

				<!-- ไฟล์แนบ -->
				<div class="p-3 bg-light rounded-3 border mb-3">
					<div class="small fw-bold text-dark mb-2">📎 รายการเอกสารแนบ</div>
					<div class="d-flex flex-wrap gap-2">
						<?php
						$atts = array(
							'full_text'  => array('📄 หนังสือนำ', 'btn-outline-danger'),
							'full_texts' => array('📎 สิ่งที่ส่งมาด้วย 1', 'btn-outline-secondary'),
							'full_textu' => array('📎 สิ่งที่ส่งมาด้วย 2', 'btn-outline-secondary'),
							'full_texto' => array('📎 สิ่งที่ส่งมาด้วย 3', 'btn-outline-secondary'),
							'full_texty' => array('📎 สิ่งที่ส่งมาด้วย 4', 'btn-outline-secondary'),
						);
						$has_att = false;
						foreach ($atts as $col => $meta) {
							$fn = trim((string)($doc[$col] ?? ''));
							if ($fn === '') continue;
							$has_att = true;
							$href = file_exists($data_dir . '/tkk4/' . $fn) ? ($data_dir . '/tkk4/' . $fn) : ('data/tkk4/' . $fn);
							echo '<a href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '" target="_blank" class="btn ' . $meta[1] . ' btn-sm">' . $meta[0] . '</a>';
						}
						if (!$has_att) {
							echo '<span class="text-muted small">ยังไม่มีไฟล์เอกสารแนบ</span>';
						}
						?>
					</div>
				</div>

				<!-- ถึง (แสดงเฉพาะฝั่งโรงเรียน หรือหนังสือส่งหน่วยงานนอกระบบ; ฝั่งเขตมีตารางกดรับแล้ว/ยังไม่กดรับด้านล่างแล้ว) -->
				<?php if (!$has_school_targets || $is_school_view): ?>
				<div class="p-3 bg-white rounded-3 border mb-3 text-start">
					<div class="small fw-bold text-dark mb-2">📨 ถึง</div>
					<?php if ($has_school_targets && !empty($all_target_schools)): ?>
						<ol class="mb-0 ps-3 small row g-1">
							<?php foreach ($all_target_schools as $ts): ?>
								<li class="col-12 col-sm-6 text-dark"><?= htmlspecialchars($ts['name'], ENT_QUOTES, 'UTF-8') ?></li>
							<?php endforeach; ?>
						</ol>
					<?php else: ?>
						<div class="small text-dark fw-semibold"><?= htmlspecialchars((string)($doc['group_ska'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></div>
					<?php endif; ?>
				</div>
				<?php endif; ?>

				<!-- กรณีเจ้าหน้าที่เขตดู: แสดงโรงเรียนที่กดรับแล้ว / ยังไม่กดรับ เรียงตามลำดับ tabainuserschool -->
				<?php if ($has_school_targets && !$is_school_view): ?>
				<div class="row g-3">
					<div class="col-12 col-md-6">
						<div class="border rounded-3 overflow-hidden h-100">
							<div class="bg-success bg-opacity-10 border-bottom px-3 py-2 fw-bold small text-success d-flex justify-content-between align-items-center">
								<span>✅ โรงเรียนที่กดรับแล้ว</span>
								<span class="badge bg-success"><?= count($received_schools) ?> แห่ง</span>
							</div>
							<div class="p-2 px-3" style="max-height:280px;overflow-y:auto;">
								<?php if (empty($received_schools)): ?>
									<div class="text-muted small py-2">ยังไม่มีโรงเรียนกดรับหนังสือ</div>
								<?php else: ?>
									<ol class="mb-0 ps-3 small">
										<?php foreach ($received_schools as $rs): ?>
										<li class="py-1 border-bottom">
											<div class="fw-semibold text-dark"><?= htmlspecialchars($rs['name'], ENT_QUOTES, 'UTF-8') ?></div>
											<?php if ($rs['time'] !== ''): ?>
												<div class="text-muted" style="font-size:.75rem;">รับเมื่อ: <?= htmlspecialchars($rs['time'], ENT_QUOTES, 'UTF-8') ?></div>
											<?php endif; ?>
										</li>
										<?php endforeach; ?>
									</ol>
								<?php endif; ?>
							</div>
						</div>
					</div>
					<div class="col-12 col-md-6">
						<div class="border rounded-3 overflow-hidden h-100">
							<div class="bg-warning bg-opacity-10 border-bottom px-3 py-2 fw-bold small text-dark d-flex justify-content-between align-items-center">
								<span>⏳ โรงเรียนที่ยังไม่กดรับ</span>
								<span class="badge bg-warning text-dark"><?= count($pending_schools) ?> แห่ง</span>
							</div>
							<div class="p-2 px-3" style="max-height:280px;overflow-y:auto;">
								<?php if (empty($pending_schools)): ?>
									<div class="text-success small py-2 fw-semibold">ทุกโรงเรียนกดรับเรียบร้อยแล้ว</div>
								<?php else: ?>
									<ol class="mb-0 ps-3 small">
										<?php foreach ($pending_schools as $ps): ?>
										<li class="py-1 border-bottom text-secondary"><?= htmlspecialchars($ps['name'], ENT_QUOTES, 'UTF-8') ?></li>
										<?php endforeach; ?>
									</ol>
								<?php endif; ?>
							</div>
						</div>
					</div>
				</div>
				<?php endif; ?>
			</div>
		</div>
	<?php endif; ?>
</div>
