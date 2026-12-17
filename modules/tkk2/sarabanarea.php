<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
require_once __DIR__ . '/_tkk2_helpers.php';

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
mo_tkk2_ensure_schema();

$u_esc = mysql_real_escape_string((string)($_SESSION['user_user'] ?? ''));
$res['user'] = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$u_esc}' LIMIT 1");
$arr['user'] = $res['user'] ? $db->fetch($res['user']) : array();

$limit = 20;
$SUMPAGE = intval($db->num_rows(TB_TKK2, "id", "category='B1'"));
$returnedCount = intval($db->num_rows(TB_TKK2, "id", "category='B1' AND edit='คืน'"));
$page = max(1, intval($_GET['page'] ?? 1));
$rt = $SUMPAGE % $limit;
$totalpage = ($rt != 0) ? (int)(floor($SUMPAGE / $limit) + 1) : (int)floor($SUMPAGE / $limit);
$goto = ($page - 1) * $limit;

$docs = array();
$returnedIds = array();
$res['tkk2'] = $db->select_query("SELECT * FROM " . TB_TKK2 . " WHERE category='B1' ORDER BY post_date DESC LIMIT {$goto}, {$limit}");
while ($res['tkk2'] && ($row = $db->fetch($res['tkk2']))) {
	$docs[] = $row;
	if (trim((string)($row['edit'] ?? '')) === 'คืน') {
		$rid = intval($row['id'] ?? 0);
		if ($rid > 0) {
			$returnedIds[] = $rid;
		}
	}
}

$wgNameCache = array();
$rw = $db->select_query("SELECT id, category_name FROM " . TB_WORKING_CAT);
while ($rw && ($wr = $db->fetch($rw))) {
	$wgNameCache[intval($wr['id'])] = trim((string)$wr['category_name']);
}

$returnMap = array();
if (!empty($returnedIds)) {
	$inRet = implode(',', array_unique(array_map('intval', $returnedIds)));
	$rr = @mysql_query("SELECT tkk2_id, actor_name, created_at, send_date FROM `web_tkk2_history` WHERE tkk2_id IN ({$inRet}) AND step_type='return' ORDER BY history_id ASC");
	while ($rr && ($rrow = @mysql_fetch_assoc($rr))) {
		$rtid = intval($rrow['tkk2_id']);
		$returnMap[$rtid] = trim((string)($rrow['actor_name'] ?? ''));
	}
}
$db->closedb();
?>
<div class="container-fluid py-2 px-1 px-md-3">
	<div class="card border-0 shadow-sm" style="border-radius:14px;overflow:hidden;">
		<div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
			<div class="d-flex align-items-center gap-2">
				<a href="?name=tkk3&file=tabainperson" class="btn btn-outline-secondary btn-sm">&larr; ย้อนกลับ</a>
				<div>
					<h5 class="mb-0 fw-bold text-dark">📥 หนังสือราชการเข้าใหม่ (สารบรรณกลาง)</h5>
					<div class="text-muted small">รอสารบรรณกลางตรวจสอบและนำส่งกลุ่มงาน (<?= intval($SUMPAGE) ?> รายการ)</div>
				</div>
			</div>
			<div class="d-flex flex-wrap align-items-center gap-2">
				<?php if ($returnedCount > 0): ?>
					<span class="badge bg-warning bg-opacity-25 text-dark border border-warning px-3 py-2">
						↩️ ส่งคืนจากกลุ่มงาน <?= intval($returnedCount) ?> รายการ
					</span>
				<?php endif; ?>
			</div>
		</div>

		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0" style="font-size:0.9rem;">
				<thead class="table-success">
					<tr>
						<th style="min-width:120px;">เลขหนังสือ</th>
						<th style="min-width:260px;">เรื่อง / เอกสารแนบ</th>
						<th class="text-center" style="min-width:150px;">จาก</th>
						<th class="text-center" style="min-width:130px;">กลุ่มงาน</th>
						<th class="text-center" style="min-width:130px;">การปฏิบัติ</th>
					</tr>
				</thead>
				<tbody>
					<?php if (empty($docs)): ?>
						<tr>
							<td colspan="5" class="text-center text-muted py-4">ไม่มีหนังสือราชการเข้าใหม่</td>
						</tr>
					<?php else: ?>
						<?php foreach ($docs as $doc):
							$did = intval($doc['id'] ?? 0);
							$editStatus = trim((string)($doc['edit'] ?? ''));
							$isReturned = ($editStatus === 'คืน');
							$wgName = $wgNameCache[intval($doc['group_ska'] ?? 0)] ?? '-';
							$returnBy = $returnMap[$did] ?? '';
							$docTs = !empty($doc['date']) ? @strtotime((string)$doc['date']) : false;
						?>
							<tr>
								<td class="fw-semibold text-nowrap">
									<?= htmlspecialchars((string)($doc['tabain'] ?? ''), ENT_QUOTES, 'UTF-8', false) ?>
									<?php if ($isReturned): ?>
										<div><span class="badge bg-warning bg-opacity-25 text-dark border border-warning" style="font-size:0.7rem;">↩️ ส่งคืน</span></div>
									<?php endif; ?>
								</td>
								<td>
									<div class="d-flex align-items-start gap-2">
										<img src="myoffice/<?= htmlspecialchars((string)($doc['praphet'] ?? '1'), ENT_QUOTES, 'UTF-8', false) ?>.png" width="16" height="16" class="mt-1 flex-shrink-0" alt="">
										<div>
											<a href="?name=tkk2&file=readtkk2_saraban&id=<?= $did ?>" class="fw-semibold text-decoration-none text-dark">
												<?= htmlspecialchars((string)($doc['topic'] ?? ''), ENT_QUOTES, 'UTF-8', false) ?>
											</a>
											<div class="text-muted small">
												<?php if ($docTs && $docTs > 0): ?>
													ลว. <?= thai_date_fullmonth($docTs) ?>
												<?php endif; ?>
												<?php if ($isReturned && $returnBy !== ''): ?>
													<span class="text-danger<?= ($docTs && $docTs > 0) ? ' ms-1' : '' ?>"><?= ($docTs && $docTs > 0) ? '· ' : '' ?>ส่งคืนโดย <?= htmlspecialchars($returnBy, ENT_QUOTES, 'UTF-8') ?></span>
												<?php endif; ?>
											</div>
											<?php if (!empty($doc['full_text']) || !empty($doc['full_texts']) || !empty($doc['full_textu']) || !empty($doc['full_texto']) || !empty($doc['full_texty'])): ?>
												<div class="d-flex flex-wrap gap-1 mt-1 small">
													<span class="text-muted">📎</span>
													<?php if (!empty($doc['full_text'])): ?>
														<a href="data/tkk2/<?= htmlspecialchars((string)$doc['full_text'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="badge bg-danger bg-opacity-10 text-danger text-decoration-none border border-danger border-opacity-25">หนังสือนำ</a>
													<?php endif; ?>
													<?php if (!empty($doc['full_texts'])): ?>
														<a href="data/tkk2/<?= htmlspecialchars((string)$doc['full_texts'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="badge bg-light text-danger text-decoration-none border">สิ่งที่ส่งมาด้วย 1</a>
													<?php endif; ?>
													<?php if (!empty($doc['full_textu'])): ?>
														<a href="data/tkk2/<?= htmlspecialchars((string)$doc['full_textu'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="badge bg-light text-danger text-decoration-none border">สิ่งที่ส่งมาด้วย 2</a>
													<?php endif; ?>
													<?php if (!empty($doc['full_texto'])): ?>
														<a href="data/tkk2/<?= htmlspecialchars((string)$doc['full_texto'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="badge bg-light text-danger text-decoration-none border">สิ่งที่ส่งมาด้วย 3</a>
													<?php endif; ?>
													<?php if (!empty($doc['full_texty'])): ?>
														<a href="data/tkk2/<?= htmlspecialchars((string)$doc['full_texty'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="badge bg-light text-danger text-decoration-none border">สิ่งที่ส่งมาด้วย 4</a>
													<?php endif; ?>
												</div>
											<?php else: ?>
												<div class="text-muted small mt-1">ไม่มีเอกสารแนบ</div>
											<?php endif; ?>
										</div>
									</div>
								</td>
								<td class="text-center small">
									<div><?= htmlspecialchars((string)($doc['school'] ?? '-'), ENT_QUOTES, 'UTF-8', false) ?></div>
									<?php if (!empty($doc['post_date'])): ?>
										<div class="text-muted" style="font-size:0.78rem;"><?= thai_date_and_time_short($doc['post_date'], '1', '') ?></div>
									<?php endif; ?>
								</td>
								<td class="text-center small">
									<?php if ($isReturned): ?>
										<div class="text-danger" style="font-size:0.75rem;">ส่งคืนจากกลุ่ม</div>
									<?php endif; ?>
									<?= htmlspecialchars($wgName, ENT_QUOTES, 'UTF-8') ?>
								</td>
								<td class="text-center small">
									<?php if ($editStatus === 'นำส่งเอกสาร'): ?>
										<a href="?name=tkk2&file=sent_to1&op=tkk2_edit&id=<?= $did ?>" class="btn btn-outline-primary btn-sm py-0 px-2 fw-semibold">นำส่งเอกสาร</a>
									<?php elseif ($editStatus === 'จัดเก็บ' || $editStatus === 'นำส่งเจ้าหน้าที่'): ?>
										<a href="?name=tkk2&file=sentperson&op=tkk2_edit&id=<?= $did ?>" class="btn btn-outline-primary btn-sm py-0 px-2 fw-semibold">นำส่งเจ้าหน้าที่</a>
									<?php else: ?>
										<a href="?name=tkk2&file=sentgroup&op=tkk2_edit&id=<?= $did ?>" class="btn btn-outline-primary btn-sm py-0 px-2 fw-semibold">นำส่งกลุ่ม</a>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>

		<div class="card-footer bg-light border-top py-3 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
			<div class="small">
				<?php
				SplitPage($page, $totalpage, "?name=tkk2&file=sarabanarea&op=tkk2_read&category=" . urlencode((string)($_GET['category'] ?? '')));
				echo $ShowSumPages;
				echo $ShowPages;
				?>
			</div>
		</div>
	</div>
</div>
