<?php
/**
 * Pending inbox view for secret receive register (modules/lab)
 * Styled and structured to match modules/tkk2/index.php (เอกสารรอดำเนินการ ทะเบียนรับหนังสือทั่วไป).
 */
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
require_once __DIR__ . '/_lab_helpers.php';

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
mo_lab_ensure_history_schema();

$__u_esc = mysql_real_escape_string((string)($_SESSION['user_user'] ?? ''));
$__cur_u = $db->fetch($db->select_query("SELECT id, category_name, work, odgroup, working, lab, saraban FROM " . TB_user . " WHERE username='{$__u_esc}' LIMIT 1")) ?: array();
$__my_uid   = intval($__cur_u['id'] ?? 0);
$__my_wg    = intval($__cur_u['working'] ?? 0);
$__my_uname = trim((string)($__cur_u['category_name'] ?? ($_SESSION['user_user'] ?? '')));
$__uwork    = (string)($__cur_u['work'] ?? '');
$__is_odg   = ($__uwork === '4' || (string)($__cur_u['odgroup'] ?? '') === '4');
$__is_sar   = ($__uwork === '8' || (string)($__cur_u['saraban'] ?? '') === '8');

$__p_parts = array("posted='" . $__my_uid . "'");
if ($__is_odg && $__my_wg > 0) $__p_parts[] = "posted='WG:" . $__my_wg . "'";
if ($__is_sar) $__p_parts[] = "posted='B1'";
$__holder_cond = '(' . implode(' OR ', $__p_parts) . ')';

$res['year'] = $db->select_query("SELECT * FROM " . TB_YEARS_CAT . " ORDER BY id DESC LIMIT 1");
$arr['year'] = $res['year'] ? $db->fetch($res['year']) : array();
$year_name = (string)($arr['year']['name'] ?? '');
$__year_esc = mysql_real_escape_string($year_name);

// Handle "รับเรื่อง" (ack) and "ดำเนินการแล้ว" (done)
$act = (string)($_REQUEST['action'] ?? '');
if ($act === 'ack' || $act === 'done') {
	$lid = intval($_POST['id'] ?? ($_GET['id'] ?? 0));
	$curPage = max(1, intval($_REQUEST['page'] ?? 1));
	$redirBase = '?name=lab&file=tabain&scope=pending&page=' . $curPage;

	if ($act === 'ack' && $lid > 0) {
		$ackOk = 0;
		$alreadyBy = '';
		$recMapCheck = mo_lab_get_received_map(array($lid));
		if (isset($recMapCheck[$lid])) {
			$who = trim((string)($recMapCheck[$lid]['actor_name'] ?? ''));
			if (intval($recMapCheck[$lid]['actor_id'] ?? 0) !== $__my_uid) {
				$alreadyBy = ($who !== '' ? $who : 'ผู้ใช้งานท่านอื่น');
			}
		} else {
			$chk = $db->select_query("SELECT id, posted, category FROM " . TB_LAB . " WHERE id='{$lid}' AND category='o' AND {$__holder_cond} LIMIT 1");
			$docRow = $chk ? $db->fetch($chk) : false;
			if (!$docRow) {
				$recNow = mo_lab_get_received_map(array($lid));
				if (!empty($recNow[$lid]['actor_name'])) {
					$alreadyBy = (string)$recNow[$lid]['actor_name'];
				} else {
					$rawQ = $db->select_query("SELECT posted FROM " . TB_LAB . " WHERE id='{$lid}' LIMIT 1");
					$rawR = $rawQ ? $db->fetch($rawQ) : false;
					if ($rawR && trim((string)$rawR['posted']) !== '') {
						$alreadyBy = mo_lab_format_posted_label($rawR['posted']);
					}
				}
			} else {
				$origPosted = trim((string)($docRow['posted'] ?? ''));
				$isGroupPosted = (strpos($origPosted, 'WG:') === 0);
				if ($isGroupPosted) {
					$origEsc = mysql_real_escape_string($origPosted);
					@mysql_query("UPDATE `" . TB_LAB . "` SET `posted`='" . $__my_uid . "', `update_date`='" . time() . "' WHERE `id`='{$lid}' AND `posted`='{$origEsc}' AND `category`='o' LIMIT 1");
					if (@mysql_affected_rows() <= 0) {
						$recNow = mo_lab_get_received_map(array($lid));
						$alreadyBy = !empty($recNow[$lid]['actor_name']) ? (string)$recNow[$lid]['actor_name'] : 'ผู้ใช้งานท่านอื่น';
					}
				}
				if ($alreadyBy === '') {
					$holderLabel = mo_lab_format_posted_label($origPosted);
					mo_lab_log_history(
						$lid,
						'ACK',
						$__my_uid,
						$__my_uname,
						$holderLabel,
						$__my_uname,
						"รับเรื่องแล้วโดย {$__my_uname}",
						(string)$__my_uid,
						(string)$__my_uid
					);
					$ackOk = 1;
				}
			}
		}
		$db->closedb();
		$redirUrl = $redirBase;
		if ($ackOk > 0) $redirUrl .= '&ack_ok=1';
		if ($alreadyBy !== '') $redirUrl .= '&ack_taken=' . urlencode($alreadyBy);
		echo '<meta http-equiv="refresh" content="0;url=' . htmlspecialchars($redirUrl, ENT_QUOTES, 'UTF-8') . '">';
		return;
	}

	if ($act === 'done' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && $lid > 0) {
		$chk = $db->select_query("SELECT id FROM " . TB_LAB . " WHERE id='{$lid}' AND category='o' AND {$__holder_cond} LIMIT 1");
		$docRow = $chk ? $db->fetch($chk) : false;
		$doneOk = 0;
		if ($docRow) {
			$now = time();
			$db->update_db(TB_LAB, array(
				'category'    => 'done',
				'update_date' => (string)$now,
			), " id='{$lid}' ");
			mo_lab_log_history(
				$lid,
				'RECEIVE',
				$__my_uid,
				$__my_uname,
				$__my_uname,
				'รับทราบ / จัดเก็บเข้าแฟ้ม',
				'ดำเนินการแล้ว',
				(string)$__my_uid,
				(string)$__my_uid
			);
			$doneOk = 1;
		}
		$db->closedb();
		$redirUrl = $redirBase . ($doneOk ? '&done_ok=1' : '');
		echo '<meta http-equiv="refresh" content="0;url=' . htmlspecialchars($redirUrl, ENT_QUOTES, 'UTF-8') . '">';
		return;
	}
}

$limit = 10;
$__cond = "category='o' AND praphet!='0' AND {$__holder_cond}" . ($__year_esc !== '' ? " AND year='{$__year_esc}'" : "");
$SUMPAGE = intval($db->num_rows(TB_LAB, "id", $__cond));
$page = max(1, intval($_GET['page'] ?? 1));
$totalpage = $SUMPAGE > 0 ? (int)ceil($SUMPAGE / $limit) : 1;
if ($page > $totalpage) $page = $totalpage;
$goto = ($page - 1) * $limit;

$docs = array();
$docIds = array();
$res['lab'] = $db->select_query("SELECT * FROM " . TB_LAB . " WHERE {$__cond} ORDER BY post_date DESC, id DESC LIMIT {$goto}, {$limit}");
while ($res['lab'] && ($row = $db->fetch($res['lab']))) {
	$docs[] = $row;
	$docIds[] = intval($row['id']);
}
$receivedMap = mo_lab_get_received_map($docIds);

$wgNameCache = array();
if (defined('TB_WORKING_CAT')) {
	$rw = $db->select_query("SELECT id, category_name FROM " . TB_WORKING_CAT);
	while ($rw && ($wr = $db->fetch($rw))) {
		$wgNameCache[intval($wr['id'])] = trim((string)$wr['category_name']);
	}
}

$userNameCache = array();
$ru = $db->select_query("SELECT id, category_name FROM " . TB_user);
while ($ru && ($ur = $db->fetch($ru))) {
	$userNameCache[intval($ur['id'])] = trim((string)$ur['category_name']);
}
$db->closedb();

$base_url = '?name=lab&file=tabain&scope=pending';
?>
<div class="container-fluid py-2 px-1 px-md-3">
	<div class="card border-0 shadow-sm" style="border-radius:14px;overflow:hidden;">
		<div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
			<div class="d-flex align-items-center gap-2">
				<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; ย้อนกลับ</a>
				<div>
					<h5 class="mb-0 fw-bold text-dark">🔒 หนังสือลับเข้าใหม่ (รอดำเนินการ)</h5>
					<div class="text-muted small">ของ <?= htmlspecialchars($__my_uname, ENT_QUOTES, 'UTF-8') ?> (<?= intval($SUMPAGE) ?> รายการ)</div>
				</div>
			</div>
			<div class="d-flex flex-wrap align-items-center gap-2">
				<?php if (!empty($_GET['ack_ok']) && intval($_GET['ack_ok']) > 0): ?>
					<span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-3 py-2">
						✅ บันทึกการรับเรื่องเรียบร้อยแล้ว
					</span>
				<?php endif; ?>
				<?php if (!empty($_GET['done_ok']) && intval($_GET['done_ok']) > 0): ?>
					<span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-3 py-2">
						✅ ดำเนินการหนังสือลับเรียบร้อยแล้ว
					</span>
				<?php endif; ?>
				<?php if (!empty($_GET['ack_taken'])): ?>
					<span class="badge bg-warning bg-opacity-25 text-dark border border-warning px-3 py-2">
						⚠️ เอกสารนี้มีผู้รับเรื่องไปแล้วโดย: <?= htmlspecialchars((string)$_GET['ack_taken'], ENT_QUOTES, 'UTF-8') ?>
					</span>
				<?php endif; ?>
			</div>
		</div>
		<?php if (!empty($_GET['ack_taken'])): ?>
			<div class="alert alert-warning border-0 rounded-0 mb-0 py-2 px-3 px-md-4 small fw-semibold">
				⚠️ ไม่สามารถรับเรื่องซ้ำได้ — เอกสารนี้ถูกรับเรื่องไปแล้วโดย <strong><?= htmlspecialchars((string)$_GET['ack_taken'], ENT_QUOTES, 'UTF-8') ?></strong>
			</div>
		<?php endif; ?>

		<form name="labDoneForm" id="mo-lab-done-form" method="post" action="?name=lab&amp;file=tabain&amp;scope=pending&amp;action=done&amp;page=<?= $page ?>">
			<input type="hidden" name="id" id="mo-lab-done-id" value="">

			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0" style="font-size:0.9rem;">
					<thead class="table-success">
						<tr>
							<th style="min-width:120px;">เลขหนังสือ</th>
							<th style="min-width:260px;">เรื่อง / เอกสารแนบ</th>
							<th class="text-center" style="min-width:140px;">จาก</th>
							<th class="text-center" style="min-width:130px;">ถึง</th>
							<th class="text-center" style="min-width:120px;">การปฏิบัติ</th>
							<?php if ($__uwork !== '2'): ?>
								<th class="text-center" style="min-width:140px;">รับเรื่อง / ดำเนินการ</th>
							<?php endif; ?>
						</tr>
					</thead>
					<tbody>
						<?php if (empty($docs)): ?>
							<tr>
								<td colspan="<?= ($__uwork !== '2') ? '6' : '5' ?>" class="text-center text-muted py-4">ไม่มีหนังสือลับรอดำเนินการ</td>
							</tr>
						<?php else: ?>
							<?php foreach ($docs as $doc):
								$lid = intval($doc['id']);
								$postedRaw = trim((string)($doc['posted'] ?? ''));
								$isGroupDoc = (strpos($postedRaw, 'WG:') === 0);
								if ($isGroupDoc) {
									$wgId = intval(substr($postedRaw, 3));
									$toLabel = $wgNameCache[$wgId] ?? ('กลุ่มงาน #' . $wgId);
								} elseif ($postedRaw === 'B1') {
									$toLabel = 'สารบรรณกลาง';
								} elseif (ctype_digit($postedRaw)) {
									$toLabel = $userNameCache[intval($postedRaw)] ?? '-';
								} else {
									$toLabel = $postedRaw !== '' ? $postedRaw : '-';
								}
								$recInfo = $receivedMap[$lid] ?? null;
							?>
								<tr>
									<td class="fw-semibold text-nowrap">
										<?= htmlspecialchars((string)$doc['tabain'], ENT_QUOTES, 'UTF-8', false) ?>
										<?php if ($isGroupDoc): ?>
											<div><span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25" style="font-size:0.7rem;">กลุ่มงาน</span></div>
										<?php endif; ?>
									</td>
									<td>
										<div class="d-flex align-items-start gap-2">
											<img src="myoffice/<?= htmlspecialchars((string)$doc['praphet'], ENT_QUOTES, 'UTF-8', false) ?>.png" width="16" height="16" class="mt-1 flex-shrink-0" alt="">
											<div>
												<a href="popup.php?name=lab&amp;file=read&amp;id=<?= $lid ?>" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 600 })" class="highslide fw-semibold text-decoration-none text-dark">
													<?= htmlspecialchars((string)$doc['topic'], ENT_QUOTES, 'UTF-8', false) ?>
												</a>
												<div class="text-muted small">
													<?php if (!empty($doc['date'])): ?>
														ลว. <?= thai_date_fullmonth(strtotime($doc['date'])) ?>
													<?php else: ?>
														บันทึกลงทะเบียนรับผิดพลาด
													<?php endif; ?>
												</div>
												<?php if (!empty($doc['full_text']) || !empty($doc['full_texts']) || !empty($doc['full_textu']) || !empty($doc['full_texto'])): ?>
													<div class="d-flex flex-wrap gap-1 mt-1 small">
														<span class="text-muted">📎</span>
														<?php if (!empty($doc['full_text'])): ?>
															<a href="data/lab/<?= htmlspecialchars((string)$doc['full_text'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="badge bg-danger bg-opacity-10 text-danger text-decoration-none border border-danger border-opacity-25">หนังสือนำ</a>
														<?php endif; ?>
														<?php if (!empty($doc['full_texts'])): ?>
															<a href="data/lab/<?= htmlspecialchars((string)$doc['full_texts'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="badge bg-light text-danger text-decoration-none border">สิ่งที่ส่งมาด้วย 1</a>
														<?php endif; ?>
														<?php if (!empty($doc['full_textu'])): ?>
															<a href="data/lab/<?= htmlspecialchars((string)$doc['full_textu'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="badge bg-light text-danger text-decoration-none border">สิ่งที่ส่งมาด้วย 2</a>
														<?php endif; ?>
														<?php if (!empty($doc['full_texto'])): ?>
															<a href="data/lab/<?= htmlspecialchars((string)$doc['full_texto'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="badge bg-light text-danger text-decoration-none border">สิ่งที่ส่งมาด้วย 3</a>
														<?php endif; ?>
													</div>
												<?php endif; ?>
											</div>
										</div>
									</td>
									<td class="text-center small"><?= htmlspecialchars((string)$doc['school'], ENT_QUOTES, 'UTF-8', false) ?></td>
									<td class="text-center small"><?= htmlspecialchars($toLabel, ENT_QUOTES, 'UTF-8') ?></td>
									<td class="text-center small">
										<a href="popup.php?name=lab&amp;file=read&amp;id=<?= $lid ?>" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 600 })" class="highslide btn btn-outline-primary btn-sm py-0 px-2">
											ส่งต่อ / ดูรายละเอียด
										</a>
									</td>
									<?php if ($__uwork !== '2'): ?>
										<td class="text-center">
											<div class="d-flex flex-column align-items-center gap-1">
												<?php if ($recInfo): ?>
													<span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25" title="รับเรื่องโดย <?= htmlspecialchars($recInfo['actor_name'], ENT_QUOTES, 'UTF-8') ?>">
														✅ รับเรื่องแล้ว
													</span>
													<span class="text-muted" style="font-size:0.72rem;"><?= htmlspecialchars($recInfo['actor_name'], ENT_QUOTES, 'UTF-8') ?></span>
													<button type="button" class="btn btn-primary btn-sm py-0 px-2 fw-semibold mt-1" onclick="moLabMarkDone(<?= $lid ?>);">
														✅ ดำเนินการแล้ว
													</button>
												<?php else: ?>
													<a href="?name=lab&amp;file=tabain&amp;scope=pending&amp;action=ack&amp;id=<?= $lid ?>&amp;page=<?= $page ?>" class="btn btn-outline-success btn-sm py-0 px-2 fw-semibold">
														📥 รับเรื่อง
													</a>
												<?php endif; ?>
											</div>
										</td>
									<?php endif; ?>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>

			<?php if ($totalpage > 1): ?>
				<div class="card-footer bg-light border-top py-3 px-3">
					<?php if (function_exists('mo_ui_pagination')) mo_ui_pagination($page, $totalpage, $base_url); ?>
				</div>
			<?php endif; ?>
		</form>
	</div>
</div>
<script type="text/javascript">
function moLabMarkDone(docId) {
	if (!confirm('ยืนยันว่าดำเนินการหนังสือลับฉบับนี้เรียบร้อยแล้ว?')) return;
	var inp = document.getElementById('mo-lab-done-id');
	var form = document.getElementById('mo-lab-done-form');
	if (!inp || !form) return;
	inp.value = String(docId);
	HTMLFormElement.prototype.submit.call(form);
}
</script>
