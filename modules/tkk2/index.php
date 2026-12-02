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
						✅ บันทึกการรับเรื่องเรียบร้อยแล้ว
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

		<form name="myform2" id="myform2" method="post" action="?name=tkk2&file=tabain2&op=tkk2_edit&action=edit" enctype="multipart/form-data">
			<input type="hidden" name="CATEGORY" value="o">
			<input type="hidden" name="EDIT" value="ดำเนินการแล้ว">
			<input type="hidden" name="CAT" value="<?= $__my_uid ?>">
			<input type="hidden" name="NAMECOM" value="<?= $__my_uid ?>">
			<input type="hidden" name="ACTION" value="tkk2_edit">
			<input type="hidden" name="list[]" id="mo-tkk2-done-id" value="">

			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0" style="font-size:0.9rem;">
					<thead class="table-success">
						<tr>
							<th style="min-width:120px;">เลขหนังสือ</th>
							<th style="min-width:260px;">เรื่อง / เอกสารแนบ</th>
							<th class="text-center" style="min-width:140px;">จาก</th>
							<th class="text-center" style="min-width:130px;">ถึง</th>
							<th class="text-center" style="min-width:110px;">การปฏิบัติ</th>
							<?php if (($arr['user']['work'] ?? '') != 2): ?>
								<th class="text-center" style="min-width:135px;">รับเรื่อง / ดำเนินการ</th>
							<?php endif; ?>
						</tr>
					</thead>
					<tbody>
						<?php if (empty($docs)): ?>
							<tr>
								<td colspan="<?= (($arr['user']['work'] ?? '') != 2) ? '6' : '5' ?>" class="text-center text-muted py-4">ไม่มีหนังสือราชการเข้าใหม่</td>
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
									($doc['edit'] == 'เสนอแฟ้ม') ||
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
										<?php if ($doc['edit'] == 'เสนอแฟ้ม'): ?>
											<a href="?name=tkk2&file=addlakha&op=tkk2_edit&id=<?= $did ?>" class="btn btn-outline-info btn-sm py-0 px-2">บันทึกเสนอ</a>
										<?php endif; ?>
										<?php if ($doc['edit'] == 'เสนอผู้อำนวยการ'): ?>
											<a href="?name=tkk2&file=readod&op=tkk2_edit&id=<?= $did ?>" class="btn btn-outline-danger btn-sm py-0 px-2">ดำเนินการต่อ</a>
										<?php endif; ?>
										<?php if ($doc['edit'] == 'เสนอรักษาการ'): ?>
											<a href="?name=tkk2&file=readod2&op=tkk2_edit&id=<?= $did ?>" class="btn btn-outline-danger btn-sm py-0 px-2">ดำเนินการต่อ</a>
										<?php endif; ?>
										<?php if ($doc['edit'] == 'คืน'): ?>
											<a href="?name=tkk2&file=sentgroupedit&op=tkk2_edit&id=<?= $did ?>" class="text-danger fw-semibold">คืนแก้ไข</a>
										<?php endif; ?>
										<?php if (in_array($doc['edit'], array('ทราบ', 'ชอบ', 'เอกสารมอบ', 'ลงนัด', 'แจ้ง', 'มอบ'), true)): ?>
											<div class="fw-semibold"><?= htmlspecialchars((string)$doc['edit'], ENT_QUOTES, 'UTF-8') ?></div>
											<a href="javascript:NewWindow('popup2.php?name=tkk2&file=readsang&op=tkk2_edit&id=<?= $did ?>','acepopup','1024','720','center','front');" class="small">ดูรายละเอียด</a>
										<?php endif; ?>
									</td>

									<?php if (($arr['user']['work'] ?? '') != 2): ?>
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
													<a href="?name=tkk2&op=tkk2_read&action=ack&id=<?= $did ?>&category=<?= urlencode((string)($_GET['category'] ?? $__my_uid)) ?>&page=<?= $page ?>" class="btn btn-outline-success btn-sm py-0 px-2 fw-semibold">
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

			<div class="card-footer bg-light border-top py-3 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
				<div class="small">
					<?php
					SplitPage($page, $totalpage, "?name=tkk2&op=tkk2_read&category=" . urlencode((string)($_GET['category'] ?? '')));
					echo $ShowSumPages;
					echo $ShowPages;
					?>
				</div>
			</div>
		</form>
	</div>
</div>
<script type="text/javascript">
function moTkk2MarkDone(docId) {
	if (!confirm('ยืนยันว่าดำเนินการหนังสือฉบับนี้เรียบร้อยแล้ว?')) return;
	var inp = document.getElementById('mo-tkk2-done-id');
	var form = document.getElementById('myform2');
	if (!inp || !form) return;
	inp.value = String(docId);
	HTMLFormElement.prototype.submit.call(form);
}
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
