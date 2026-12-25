<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
require_once __DIR__ . '/_tkk2_helpers.php';

if (isset($_GET['op']) && $_GET['op'] == "tkk2_read") {
	if (CheckLevelUser($_SESSION['user_user'], $_GET['op'])) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		mo_tkk2_ensure_schema();

		$u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
		$res['user'] = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$u_esc}' LIMIT 1");
		$arr['user'] = $db->fetch($res['user']);
		$__my_uid   = intval($arr['user']['id'] ?? 0);
		$__my_wg    = intval($arr['user']['working'] ?? 0);
		$__my_uname = trim((string)($arr['user']['category_name'] ?? $_SESSION['user_user']));
		$__cat_cond = mo_tkk2_user_inbox_condition($__my_uid, $__my_wg);

		// Req #7 & #8: Handle "รับเรื่อง" (single or batch) with atomic claim & concurrent-click notice
		$act = (string)($_GET['action'] ?? '');
		if ($act === 'ack' || $act === 'ack_batch') {
			$ackIds = array();
			if ($act === 'ack') {
				$aid = intval($_POST['id'] ?? ($_GET['id'] ?? 0));
				if ($aid > 0) $ackIds[] = $aid;
			} else {
				foreach ((array)($_POST['list'] ?? array()) as $v) {
					$vi = intval($v);
					if ($vi > 0) $ackIds[] = $vi;
				}
			}
			$ackCount = 0;
			$alreadyBy = array();
			if (!empty($ackIds)) {
				$recMapCheck = mo_tkk2_get_received_map($ackIds);
				foreach (array_unique($ackIds) as $tid) {
					// 1) ตรวจสอบก่อนว่ามีผู้รับเรื่องไปแล้วหรือไม่ (รองรับกรณีกดซ้อนกัน)
					if (isset($recMapCheck[$tid])) {
						$who = trim((string)($recMapCheck[$tid]['actor_name'] ?? ''));
						if (intval($recMapCheck[$tid]['actor_id'] ?? 0) !== $__my_uid) {
							$alreadyBy[] = ($who !== '' ? $who : 'ผู้ใช้งานท่านอื่น');
						}
						continue;
					}
					// 2) ตรวจสอบว่าเอกสารยังอยู่ในกล่องรับของผู้ใช้คนนี้หรือไม่
					$chk = $db->select_query("SELECT id, category, group_ska FROM " . TB_TKK2 . " WHERE id='{$tid}' AND {$__cat_cond} LIMIT 1");
					$docRow = $chk ? $db->fetch($chk) : false;
					if (!$docRow) {
						// อาจมีคนในกลุ่มเพิ่งกดรับเรื่องไปก่อนหน้านี้
						$recNow = mo_tkk2_get_received_map(array($tid));
						if (!empty($recNow[$tid]['actor_name'])) {
							$alreadyBy[] = (string)$recNow[$tid]['actor_name'];
						} else {
							$rawQ = $db->select_query("SELECT category FROM " . TB_TKK2 . " WHERE id='{$tid}' LIMIT 1");
							$rawR = $rawQ ? $db->fetch($rawQ) : false;
							if ($rawR && trim((string)$rawR['category']) !== '') {
								$alreadyBy[] = mo_tkk2_format_category_label($rawR['category']);
							}
						}
						continue;
					}
					// 3) หากเป็นหนังสือที่ส่งถึงกลุ่ม/หลายคน ให้โอน category เป็นรหัสผู้รับเรื่องคนเดียวแบบ atomic
					//    เพื่อให้การแจ้งเตือนของคนอื่นในกลุ่มหายไปทันที และป้องกันการกดรับซ้อนกัน
					$origCat = (string)($docRow['category'] ?? '');
					$isMultiCat = (strpos($origCat, ',') !== false || strpos($origCat, 'G') !== false);
					if ($isMultiCat) {
						$origCatEsc = mysql_real_escape_string($origCat);
						@mysql_query("UPDATE `" . TB_TKK2 . "` SET `category`='" . $__my_uid . "' WHERE `id`='{$tid}' AND `category`='{$origCatEsc}' LIMIT 1");
						if (@mysql_affected_rows() <= 0) {
							$recNow = mo_tkk2_get_received_map(array($tid));
							$who = !empty($recNow[$tid]['actor_name']) ? (string)$recNow[$tid]['actor_name'] : 'ผู้ใช้งานท่านอื่น';
							$alreadyBy[] = $who;
							continue;
						}
					}
					$holderLabel = mo_tkk2_format_category_label($origCat);
					$note = "รับเรื่องแล้วโดย {$__my_uname}";
					mo_tkk2_log_history($tid, 'receive', $__my_uid, $__my_uname, $holderLabel, $__my_uname, $note, (string)$__my_uid, (string)$__my_uid);
					$ackCount++;
				}
			}
			$db->closedb();
			$redirCat = urlencode((string)($_GET['category'] ?? $__my_uid));
			$redirPage = intval($_GET['page'] ?? 1);
			$redirUrl = '?name=tkk2&op=tkk2_read&category=' . $redirCat . '&page=' . $redirPage;
			if ($ackCount > 0) {
				$redirUrl .= '&ack_ok=' . $ackCount;
			}
			if (!empty($alreadyBy)) {
				$redirUrl .= '&ack_taken=' . urlencode(implode(', ', array_unique($alreadyBy)));
			}
			echo '<meta http-equiv="refresh" content="0;url=' . $redirUrl . '">';
			exit();
		}

		$limit = 10;
		$SUMPAGE = $db->num_rows(TB_TKK2, "id", "{$__cat_cond}");
		$page = max(1, intval($_GET['page'] ?? 1));
		$rt = $SUMPAGE % $limit;
		$totalpage = ($rt != 0) ? (int)(floor($SUMPAGE / $limit) + 1) : (int)floor($SUMPAGE / $limit);
		$goto = ($page - 1) * $limit;

		$docs = array();
		$docIds = array();
		$res['tkk2'] = $db->select_query("SELECT * FROM " . TB_TKK2 . " WHERE {$__cat_cond} ORDER BY post_date DESC LIMIT {$goto}, {$limit}");
		while ($res['tkk2'] && ($row = $db->fetch($res['tkk2']))) {
			$docs[] = $row;
			$docIds[] = intval($row['id']);
		}
		$receivedMap = mo_tkk2_get_received_map($docIds);

		$wgNameCache = array();
		$rw = $db->select_query("SELECT id, category_name FROM " . TB_WORKING_CAT);
		while ($rw && ($wr = $db->fetch($rw))) {
			$wgNameCache[intval($wr['id'])] = trim((string)$wr['category_name']);
		}
		$db->closedb();
		?>
<div class="container-fluid py-2 px-1 px-md-3">
	<div class="card border-0 shadow-sm" style="border-radius:14px;overflow:hidden;">
		<div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
			<div class="d-flex align-items-center gap-2">
				<a href="?name=tkk3&file=tabainperson" class="btn btn-outline-secondary btn-sm">&larr; ย้อนกลับ</a>
				<div>
					<h5 class="mb-0 fw-bold text-dark">📥 หนังสือราชการเข้าใหม่</h5>
					<div class="text-muted small">ของ <?= htmlspecialchars($__my_uname, ENT_QUOTES, 'UTF-8') ?> (<?= intval($SUMPAGE) ?> รายการ)</div>
				</div>
			</div>
			<div class="d-flex flex-wrap align-items-center gap-2">
				<?php if (!empty($_GET['ack_ok']) && intval($_GET['ack_ok']) > 0): ?>
					<span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-3 py-2">
						✅ บันทึกการรับเรื่องเรียบร้อยแล้ว (<?= intval($_GET['ack_ok']) ?> รายการ)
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

		<?php
		$__show_action_col = (($arr['user']['work'] ?? '') != 2);
		$__cur_cat_param = (string)($_GET['category'] ?? $__my_uid);
		$__ack_batch_url = '?name=tkk2&op=tkk2_read&action=ack_batch&category=' . urlencode($__cur_cat_param) . '&page=' . $page;
		$__done_action_url = '?name=tkk2&file=tabain2&op=tkk2_edit&action=edit';
		?>

		<form name="myform2" id="myform2" method="post" action="<?= htmlspecialchars($__done_action_url, ENT_QUOTES, 'UTF-8') ?>" enctype="multipart/form-data">
			<input type="hidden" name="CATEGORY" value="o">
			<input type="hidden" name="EDIT" value="ดำเนินการแล้ว">
			<input type="hidden" name="CAT" value="<?= $__my_uid ?>">
			<input type="hidden" name="NAMECOM" value="<?= $__my_uid ?>">
			<input type="hidden" name="ACTION" value="tkk2_edit">
			<input type="hidden" name="DONE_MODE" id="mo-tkk2-done-mode" value="">
			<input type="hidden" name="RETURN_CAT" value="<?= htmlspecialchars($__cur_cat_param, ENT_QUOTES, 'UTF-8') ?>">
			<input type="hidden" name="RETURN_PAGE" value="<?= $page ?>">
			<div id="mo-tkk2-batch-inputs"></div>

			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0" style="font-size:0.9rem;">
					<thead class="table-success">
						<tr>
							<th style="min-width:120px;">เลขหนังสือ</th>
							<th style="min-width:260px;">เรื่อง / เอกสารแนบ</th>
							<th class="text-center" style="min-width:140px;">จาก</th>
							<th class="text-center" style="min-width:130px;">ถึง</th>
							<th class="text-center" style="min-width:110px;">การปฏิบัติ</th>
							<?php if ($__show_action_col): ?>
								<th class="text-center" style="min-width:135px;">รับเรื่อง / ดำเนินการ</th>
								<th class="text-center" style="width:46px;">
									<input type="checkbox" class="form-check-input" id="mo-tkk2-check-all" title="เลือกทั้งหมด" aria-label="เลือกทั้งหมด">
								</th>
							<?php endif; ?>
						</tr>
					</thead>
					<tbody>
						<?php if (empty($docs)): ?>
							<tr>
								<td colspan="<?= $__show_action_col ? '7' : '5' ?>" class="text-center text-muted py-4">ไม่มีหนังสือราชการเข้าใหม่</td>
							</tr>
						<?php else: ?>
							<?php foreach ($docs as $doc):
								$did = intval($doc['id']);
								$wgName = $wgNameCache[intval($doc['group_ska'] ?? 0)] ?? '-';
								$recInfo = $receivedMap[$did] ?? null;
								$isGroupDoc = (strpos((string)($doc['category'] ?? ''), 'G') !== false);
								$canCheck = (
									($doc['edit'] == 'นำส่งเจ้าหน้าที่') ||
									($doc['edit'] == 'นำส่งเอกสาร') ||
									($doc['edit'] == 'จัดเก็บ') ||
									(($doc['edit'] == '') && (($arr['user']['turakan'] ?? '') == 7 || ($arr['user']['odgroup'] ?? '') == 4 || ($arr['user']['turakan'] ?? '') == 1)) ||
									in_array($doc['edit'], array('ทราบ', 'ชอบ', 'เอกสารมอบ', 'ลงนัด', 'แจ้ง', 'มอบ'), true) ||
									$isGroupDoc
								);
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
												<a href="?name=tkk2&file=readtkk2&id=<?= $did ?>" class="fw-semibold text-decoration-none text-dark">
													<?= htmlspecialchars((string)$doc['topic'], ENT_QUOTES, 'UTF-8', false) ?>
												</a>
												<div class="text-muted small">
													<?php if (!empty($doc['date'])): ?>
														ลว. <?= thai_date_fullmonth(strtotime($doc['date'])) ?>
													<?php else: ?>
														บันทึกลงทะเบียนรับผิดพลาด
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
												<?php endif; ?>
											</div>
										</div>
									</td>
									<td class="text-center small"><?= htmlspecialchars((string)$doc['school'], ENT_QUOTES, 'UTF-8', false) ?></td>
									<td class="text-center small">
										<?php if (($doc['enable_comment'] ?? '') == 2): ?>
											<span class="text-danger">ไม่ใช่หนังสือของ</span><br>
										<?php endif; ?>
										<?= htmlspecialchars($wgName, ENT_QUOTES, 'UTF-8') ?>
									</td>
									<td class="text-center small">
										<?php if ($doc['edit'] == 'นำส่งกลุ่ม'): ?>
											<a href="?name=tkk2&file=sentgroup&op=tkk2_edit&id=<?= $did ?>" class="btn btn-outline-primary btn-sm py-0 px-2"><?= htmlspecialchars((string)$doc['edit'], ENT_QUOTES, 'UTF-8') ?></a>
										<?php endif; ?>
										<?php if (($doc['edit'] == '5') && ($__my_uid == intval($doc['posted']))): ?>
											<a href="?name=tkk2&file=editrubnew2&op=tkk2_edit&id=<?= $did ?>" class="text-danger fw-semibold">แก้ไขลงทะเบียนรับ</a>
										<?php endif; ?>
										<?php if (($doc['edit'] == 'จัดเก็บ') || ($doc['edit'] == '' && (($arr['user']['work'] ?? '') == '8' || ($arr['user']['saraban'] ?? '') == '8'))): ?>
											<a href="?name=tkk2&file=sentperson&op=tkk2_edit&id=<?= $did ?>" class="btn btn-outline-primary btn-sm py-0 px-2">นำส่ง</a>
										<?php endif; ?>
										<?php if ($doc['edit'] == 'คืน'): ?>
											<a href="?name=tkk2&file=sentgroupedit&op=tkk2_edit&id=<?= $did ?>" class="text-danger fw-semibold">คืนแก้ไข</a>
										<?php endif; ?>
										<?php if (in_array($doc['edit'], array('ทราบ', 'ชอบ', 'เอกสารมอบ', 'ลงนัด', 'แจ้ง', 'มอบ'), true)): ?>
											<div class="fw-semibold"><?= htmlspecialchars((string)$doc['edit'], ENT_QUOTES, 'UTF-8') ?></div>
											<a href="javascript:NewWindow('popup2.php?name=tkk2&file=readsang&op=tkk2_edit&id=<?= $did ?>','acepopup','1024','720','center','front');" class="small">ดูรายละเอียด</a>
										<?php endif; ?>
									</td>

									<?php if ($__show_action_col): ?>
										<td class="text-center">
											<div class="d-flex flex-column align-items-center gap-1">
												<?php if ($recInfo): ?>
													<span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25" title="รับเรื่องโดย <?= htmlspecialchars($recInfo['actor_name'], ENT_QUOTES, 'UTF-8') ?>">
														✅ รับเรื่องแล้ว
													</span>
													<span class="text-muted" style="font-size:0.72rem;"><?= htmlspecialchars($recInfo['actor_name'], ENT_QUOTES, 'UTF-8') ?></span>
													<?php if ($canCheck): ?>
														<button type="button" class="btn btn-primary btn-sm py-0 px-2 fw-semibold mt-1" onclick="moTkk2MarkDone(<?= $did ?>);">
															✅ ดำเนินการแล้ว
														</button>
													<?php endif; ?>
												<?php else: ?>
													<a href="?name=tkk2&op=tkk2_read&action=ack&id=<?= $did ?>&category=<?= urlencode($__cur_cat_param) ?>&page=<?= $page ?>" class="btn btn-outline-success btn-sm py-0 px-2 fw-semibold">
														📥 รับเรื่อง
													</a>
												<?php endif; ?>
											</div>
										</td>
										<td class="text-center">
											<input type="checkbox"
												class="form-check-input mo-tkk2-row-check"
												value="<?= $did ?>"
												data-received="<?= $recInfo ? '1' : '0' ?>"
												data-can-done="<?= $canCheck ? '1' : '0' ?>"
												aria-label="เลือกหนังสือ <?= htmlspecialchars((string)$doc['tabain'], ENT_QUOTES, 'UTF-8', false) ?>">
										</td>
									<?php endif; ?>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>

			<div class="card-footer bg-light border-top py-3 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
				<div class="small">
					<?php
					SplitPage($page, $totalpage, "?name=tkk2&op=tkk2_read&category=" . urlencode($__cur_cat_param));
					echo $ShowSumPages;
					echo $ShowPages;
					?>
				</div>
				<?php if ($__show_action_col && !empty($docs)): ?>
					<div class="d-flex flex-wrap align-items-center gap-2">
						<button type="button" class="btn btn-outline-secondary btn-sm fw-semibold" id="mo-tkk2-btn-select-all">
							☑️ เลือกทั้งหมด
						</button>
						<button type="button" class="btn btn-outline-success btn-sm fw-semibold" id="mo-tkk2-btn-batch-ack">
							📥 กดรับเรื่อง
						</button>
						<button type="button" class="btn btn-primary btn-sm fw-semibold" id="mo-tkk2-btn-batch-done">
							✅ กดดำเนินการแล้ว
						</button>
					</div>
				<?php endif; ?>
			</div>
		</form>
	</div>
</div>

<?php if ($__show_action_col && !empty($docs)): ?>
<div class="modal fade" id="mo-tkk2-done-modal" tabindex="-1" aria-labelledby="mo-tkk2-done-modal-title" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered">
		<div class="modal-content border-0 shadow" style="border-radius:14px;overflow:hidden;">
			<div class="modal-header bg-light border-bottom py-3">
				<h6 class="modal-title fw-bold mb-0" id="mo-tkk2-done-modal-title">⚠️ พบรายการที่ยังไม่ได้รับเรื่อง</h6>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิด"></button>
			</div>
			<div class="modal-body py-3">
				<p class="mb-2">ท่านต้องการ <strong>บันทึกรับเรื่องพร้อมบันทึกดำเนินการทั้งหมด</strong> หรือ <strong>บันทึกดำเนินการเฉพาะเรื่องที่รับเรื่องแล้วเท่านั้น</strong>?</p>
				<div class="bg-light rounded p-2 px-3 small mb-2 border" id="mo-tkk2-done-modal-summary"></div>
				<div class="alert alert-warning py-2 px-3 small mb-0 d-none" id="mo-tkk2-done-modal-note"></div>
			</div>
			<div class="modal-footer border-top d-flex flex-column align-items-stretch gap-2 py-3">
				<button type="button" class="btn btn-primary fw-semibold" id="mo-tkk2-modal-btn-all">
					📥 บันทึกรับเรื่อง พร้อมบันทึกดำเนินการทั้งหมด
				</button>
				<button type="button" class="btn btn-outline-success fw-semibold" id="mo-tkk2-modal-btn-rec-only">
					✅ บันทึกดำเนินการเฉพาะเรื่องที่รับแล้วเท่านั้น
				</button>
				<button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">
					ยกเลิก
				</button>
			</div>
		</div>
	</div>
</div>
<?php endif; ?>

<script type="text/javascript">
(function() {
	var ACK_BATCH_URL = <?= json_encode($__ack_batch_url, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
	var DONE_ACTION_URL = <?= json_encode($__done_action_url, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;

	function getRowCheckboxes() {
		return Array.prototype.slice.call(document.querySelectorAll('.mo-tkk2-row-check'));
	}

	function submitBatch(actionUrl, ids, doneMode) {
		var form = document.getElementById('myform2');
		var box = document.getElementById('mo-tkk2-batch-inputs');
		var modeInp = document.getElementById('mo-tkk2-done-mode');
		if (!form || !box) return;
		box.innerHTML = '';
		for (var i = 0; i < ids.length; i++) {
			var h = document.createElement('input');
			h.type = 'hidden';
			h.name = 'list[]';
			h.value = String(ids[i]);
			box.appendChild(h);
		}
		if (modeInp) {
			modeInp.value = doneMode || '';
		}
		form.action = actionUrl;
		HTMLFormElement.prototype.submit.call(form);
	}

	window.moTkk2MarkDone = function(docId) {
		if (!confirm('ยืนยันว่าดำเนินการหนังสือฉบับนี้เรียบร้อยแล้ว?')) return;
		submitBatch(DONE_ACTION_URL, [docId], '');
	};

	var checkAllEl = document.getElementById('mo-tkk2-check-all');
	var btnSelectAll = document.getElementById('mo-tkk2-btn-select-all');
	var btnBatchAck = document.getElementById('mo-tkk2-btn-batch-ack');
	var btnBatchDone = document.getElementById('mo-tkk2-btn-batch-done');

	function syncSelectUI() {
		var boxes = getRowCheckboxes();
		var checkedCount = 0;
		for (var i = 0; i < boxes.length; i++) {
			if (boxes[i].checked) checkedCount++;
		}
		var allChecked = (boxes.length > 0 && checkedCount === boxes.length);
		if (checkAllEl) {
			checkAllEl.checked = allChecked;
			checkAllEl.indeterminate = (checkedCount > 0 && checkedCount < boxes.length);
		}
		if (btnSelectAll) {
			if (allChecked) {
				btnSelectAll.textContent = '☐ ยกเลิกเลือกทั้งหมด (' + checkedCount + ')';
			} else if (checkedCount > 0) {
				btnSelectAll.textContent = '☑️ เลือกทั้งหมด (เลือกแล้ว ' + checkedCount + ')';
			} else {
				btnSelectAll.textContent = '☑️ เลือกทั้งหมด';
			}
		}
	}

	function setAllChecked(state) {
		var boxes = getRowCheckboxes();
		for (var i = 0; i < boxes.length; i++) {
			boxes[i].checked = !!state;
		}
		syncSelectUI();
	}

	if (checkAllEl) {
		checkAllEl.addEventListener('change', function() {
			setAllChecked(checkAllEl.checked);
		});
	}

	if (btnSelectAll) {
		btnSelectAll.addEventListener('click', function() {
			var boxes = getRowCheckboxes();
			var allChecked = boxes.length > 0 && boxes.every(function(cb) { return cb.checked; });
			setAllChecked(!allChecked);
		});
	}

	var rowBoxes = getRowCheckboxes();
	for (var i = 0; i < rowBoxes.length; i++) {
		rowBoxes[i].addEventListener('change', syncSelectUI);
	}

	if (btnBatchAck) {
		btnBatchAck.addEventListener('click', function() {
			var checked = getRowCheckboxes().filter(function(cb) { return cb.checked; });
			if (checked.length === 0) {
				alert('กรุณาติ๊กเลือกรายการหนังสืออย่างน้อย 1 รายการ');
				return;
			}
			var unreceivedIds = checked
				.filter(function(cb) { return cb.getAttribute('data-received') !== '1'; })
				.map(function(cb) { return cb.value; });
			if (unreceivedIds.length === 0) {
				alert('รายการที่เลือกทั้งหมดมีการรับเรื่องเรียบร้อยแล้ว');
				return;
			}
			var msg = 'ยืนยันการรับเรื่องหนังสือจำนวน ' + unreceivedIds.length + ' รายการ?';
			if (unreceivedIds.length < checked.length) {
				msg += '\n(ข้ามรายการที่รับเรื่องแล้ว ' + (checked.length - unreceivedIds.length) + ' รายการ)';
			}
			if (!confirm(msg)) return;
			submitBatch(ACK_BATCH_URL, unreceivedIds, '');
		});
	}

	// Modal state for batch done when unreceived items are selected
	var pendingAllIds = [];
	var pendingRecIds = [];
	var modalEl = document.getElementById('mo-tkk2-done-modal');
	var modalSummaryEl = document.getElementById('mo-tkk2-done-modal-summary');
	var modalNoteEl = document.getElementById('mo-tkk2-done-modal-note');
	var modalBtnAll = document.getElementById('mo-tkk2-modal-btn-all');
	var modalBtnRecOnly = document.getElementById('mo-tkk2-modal-btn-rec-only');

	function showDoneModal() {
		if (!modalEl) return;
		if (window.bootstrap && window.bootstrap.Modal) {
			window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
		} else {
			// Fallback if Bootstrap JS has not loaded
			var msg = 'พบรายการที่ยังไม่ได้รับเรื่อง\n'
				+ 'กด "ตกลง (OK)" เพื่อบันทึกรับเรื่อง พร้อมบันทึกดำเนินการทั้งหมด (' + pendingAllIds.length + ' รายการ)\n'
				+ 'กด "ยกเลิก (Cancel)" เพื่อยกเลิก';
			if (confirm(msg)) {
				submitBatch(DONE_ACTION_URL, pendingAllIds, 'all_with_ack');
			}
		}
	}

	if (modalBtnAll) {
		modalBtnAll.addEventListener('click', function() {
			if (pendingAllIds.length === 0) return;
			submitBatch(DONE_ACTION_URL, pendingAllIds, 'all_with_ack');
		});
	}

	if (modalBtnRecOnly) {
		modalBtnRecOnly.addEventListener('click', function() {
			if (pendingRecIds.length === 0) return;
			submitBatch(DONE_ACTION_URL, pendingRecIds, 'received_only');
		});
	}

	if (btnBatchDone) {
		btnBatchDone.addEventListener('click', function() {
			var checked = getRowCheckboxes().filter(function(cb) { return cb.checked; });
			if (checked.length === 0) {
				alert('กรุณาติ๊กเลือกรายการหนังสืออย่างน้อย 1 รายการ');
				return;
			}
			var recCanDone = [];
			var unrecCanDone = [];
			var cannotDoneCount = 0;

			for (var j = 0; j < checked.length; j++) {
				var cb = checked[j];
				var isRec = (cb.getAttribute('data-received') === '1');
				var canDone = (cb.getAttribute('data-can-done') === '1');
				if (!canDone) {
					cannotDoneCount++;
					continue;
				}
				if (isRec) {
					recCanDone.push(cb.value);
				} else {
					unrecCanDone.push(cb.value);
				}
			}

			if (recCanDone.length === 0 && unrecCanDone.length === 0) {
				alert('รายการที่เลือกอยู่ในสถานะที่ไม่สามารถกดดำเนินการแล้วได้ (เช่น รอนำส่งกลุ่ม หรือคืนแก้ไข)');
				return;
			}

			// หากทุกรายการที่ดำเนินการได้รับเรื่องแล้วทั้งหมด -> ยืนยันและบันทึกทันที
			if (unrecCanDone.length === 0) {
				var cmsg = 'ยืนยันว่าดำเนินการหนังสือที่เลือกจำนวน ' + recCanDone.length + ' รายการเรียบร้อยแล้ว?';
				if (cannotDoneCount > 0) {
					cmsg += '\n(ข้ามรายการที่ไม่สามารถกดดำเนินการได้ ' + cannotDoneCount + ' รายการ)';
				}
				if (!confirm(cmsg)) return;
				submitBatch(DONE_ACTION_URL, recCanDone, 'received_only');
				return;
			}

			// กรณีมีรายการที่ยังไม่รับเรื่องปนอยู่ -> เปิดป็อปอัพให้ผู้ใช้เลือก
			pendingRecIds = recCanDone;
			pendingAllIds = recCanDone.concat(unrecCanDone);

			if (modalSummaryEl) {
				modalSummaryEl.innerHTML =
					'<div>เลือกทั้งหมด: <strong>' + checked.length + '</strong> รายการ</div>' +
					'<div class="mt-1">• รับเรื่องแล้ว (พร้อมดำเนินการ): <strong class="text-success">' + recCanDone.length + '</strong> รายการ</div>' +
					'<div>• ยังไม่ได้รับเรื่อง: <strong class="text-warning-emphasis">' + unrecCanDone.length + '</strong> รายการ</div>';
			}
			if (modalNoteEl) {
				if (cannotDoneCount > 0) {
					modalNoteEl.textContent = 'หมายเหตุ: มี ' + cannotDoneCount + ' รายการที่อยู่ในสถานะไม่สามารถปิดดำเนินการจากหน้านี้ได้ ระบบจะข้ามรายการดังกล่าวให้อัตโนมัติ';
					modalNoteEl.classList.remove('d-none');
				} else {
					modalNoteEl.textContent = '';
					modalNoteEl.classList.add('d-none');
				}
			}
			if (modalBtnAll) {
				modalBtnAll.textContent = '📥 บันทึกรับเรื่อง พร้อมบันทึกดำเนินการทั้งหมด (' + pendingAllIds.length + ' รายการ)';
			}
			if (modalBtnRecOnly) {
				if (pendingRecIds.length > 0) {
					modalBtnRecOnly.disabled = false;
					modalBtnRecOnly.textContent = '✅ บันทึกดำเนินการเฉพาะเรื่องที่รับแล้วเท่านั้น (' + pendingRecIds.length + ' รายการ)';
				} else {
					modalBtnRecOnly.disabled = true;
					modalBtnRecOnly.textContent = '✅ บันทึกดำเนินการเฉพาะเรื่องที่รับแล้วเท่านั้น (ไม่มีเรื่องที่รับแล้ว)';
				}
			}
			showDoneModal();
		});
	}

	syncSelectUI();
})();
</script>
		<?php
	} else {
		echo $PermissionFalse;
	}
} elseif (isset($_GET['op']) && $_GET['op'] == "tkk2_del" && isset($_GET['action']) && $_GET['action'] == "multidel") {
	if (CheckLevelUser($_SESSION['user_user'], $_GET['op'])) {
		$arr['user'] = array('id' => '');
		foreach ((array)($_POST['list'] ?? array()) as $value) {
			$vid = intval($value);
			$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
			$res['tkk2'] = $db->select_query("SELECT * FROM " . TB_TKK2 . " WHERE id='{$vid}'");
			$arr['tkk2'] = $db->fetch($res['tkk2']);
			$db->del(TB_TKK2, " id='{$vid}' ");
			$res['user'] = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='" . mysql_real_escape_string((string)$_SESSION['user_user']) . "' LIMIT 1");
			$arr['user'] = $db->fetch($res['user']);
			if (!empty($arr['tkk2']['full_text'])) @unlink(DATA_DIR . "/tkk2/" . $arr['tkk2']['full_text']);
			if (!empty($arr['tkk2']['full_texts'])) @unlink(DATA_DIR . "/tkk2/" . $arr['tkk2']['full_texts']);
			if (!empty($arr['tkk2']['full_textu'])) @unlink(DATA_DIR . "/tkk2/" . $arr['tkk2']['full_textu']);
			if (!empty($arr['tkk2']['full_texto'])) @unlink(DATA_DIR . "/tkk2/" . $arr['tkk2']['full_texto']);
			$db->closedb();
		}
		echo '<div class="container py-5 text-center"><div class="alert alert-success">ได้ทำการลบเรียบร้อยแล้ว</div><meta http-equiv="refresh" content="1;url=?name=tkk2&file=sarabanarea&op=tkk2_read&category=' . intval($arr['user']['id'] ?? 0) . '"></div>';
	} else {
		echo $PermissionFalse;
	}
} elseif (isset($_GET['op']) && $_GET['op'] == "tkk2_del") {
	if (CheckLevelUser($_SESSION['user_user'], $_GET['op'])) {
		$vid = intval($_GET['id'] ?? 0);
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$res['tkk2'] = $db->select_query("SELECT * FROM " . TB_TKK2 . " WHERE id='{$vid}'");
		$arr['tkk2'] = $db->fetch($res['tkk2']);
		$db->del(TB_TKK2, " id='{$vid}' ");
		$res['user'] = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='" . mysql_real_escape_string((string)$_SESSION['user_user']) . "' LIMIT 1");
		$arr['user'] = $db->fetch($res['user']);
		if (!empty($arr['tkk2']['full_text'])) @unlink(DATA_DIR . "/tkk2/" . $arr['tkk2']['full_text']);
		if (!empty($arr['tkk2']['full_texts'])) @unlink(DATA_DIR . "/tkk2/" . $arr['tkk2']['full_texts']);
		if (!empty($arr['tkk2']['full_textu'])) @unlink(DATA_DIR . "/tkk2/" . $arr['tkk2']['full_textu']);
		if (!empty($arr['tkk2']['full_texto'])) @unlink(DATA_DIR . "/tkk2/" . $arr['tkk2']['full_texto']);
		$db->closedb();
		echo '<div class="container py-5 text-center"><div class="alert alert-success">ได้ทำการลบเรียบร้อยแล้ว</div><meta http-equiv="refresh" content="1;url=?name=tkk2&file=sarabanarea&op=tkk2_read&category=' . intval($arr['user']['id'] ?? 0) . '"></div>';
	} else {
		echo $PermissionFalse;
	}
}
?>
