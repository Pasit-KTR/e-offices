<?php
CheckUsersch($_SESSION['usersch_user'], $_SESSION['usersch_pwd']);
require_once __DIR__ . '/_tkk2_helpers.php';

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$u_esc = mysql_real_escape_string((string)($_SESSION['usersch_user'] ?? ''));
$res['usersch'] = $db->select_query("SELECT * FROM " . TB_usersch . " WHERE username='{$u_esc}' LIMIT 1");
$arr['usersch'] = $res['usersch'] ? $db->fetch($res['usersch']) : array();

$sch_id   = intval($arr['usersch']['id'] ?? 0);
$sch_name = trim((string)($arr['usersch']['name'] ?? ''));
$is_open  = (!function_exists('mo_is_saraban_open') || mo_is_saraban_open());

$view = (($_GET['view'] ?? '') === 'archived') ? 'archived' : 'pending';
$page = max(1, intval($_GET['page'] ?? 1));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array((string)($_POST['back_action'] ?? ''), array('archive', 'delete'), true)) {
	$act       = (string)$_POST['back_action'];
	$doc_id    = intval($_POST['doc_id'] ?? 0);
	$post_view = (($_POST['cur_view'] ?? '') === 'archived') ? 'archived' : 'pending';
	$post_page = max(1, intval($_POST['cur_page'] ?? 1));
	$redir_base = '?name=tkk2&file=backarea&op=tkk2_read&category=' . $sch_id . '&view=' . urlencode($post_view) . '&page=' . $post_page;

	$doRedirect = function ($msg) use ($redir_base) {
		$url      = $redir_base . '&msg=' . urlencode($msg);
		$url_html = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
		$url_js   = json_encode($url, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
		echo '<meta http-equiv="refresh" content="0;url=' . $url_html . '">';
		echo '<script>window.location.replace(' . $url_js . ');</script>';
		exit();
	};

	if (!$is_open) {
		$db->closedb();
		$doRedirect('readonly');
	}
	if (!function_exists('mo_form_token_ok') || !mo_form_token_ok('tkk2_backarea', (string)($_POST['csrf_token'] ?? ''))) {
		$db->closedb();
		$doRedirect('csrf');
	}
	if ($doc_id > 0 && $sch_id > 0) {
		$elig_where = ($act === 'archive')
			? "id='{$doc_id}' AND cateschool='{$sch_id}' AND edit='แก้ไข' AND (category='' OR category IS NULL)"
			: "id='{$doc_id}' AND cateschool='{$sch_id}' AND ((edit='แก้ไข' AND (category='' OR category IS NULL)) OR (edit='จัดเก็บแล้ว' AND category='o'))";
		$chk_q   = $db->select_query("SELECT id FROM " . TB_TKK2 . " WHERE {$elig_where} LIMIT 1");
		$chk_row = $chk_q ? $db->fetch($chk_q) : false;
		if (!empty($chk_row['id'])) {
			mo_tkk2_ensure_schema();
			$GLOBALS['MO_TKK2_SKIP_AUTO_HISTORY'] = true;
			try {
				if ($act === 'archive') {
					$db->update_db(TB_TKK2, array(
						"category"       => "o",
						"edit"           => "จัดเก็บแล้ว",
						"update_date"    => (string)TIMESTAMP,
						"enable_comment" => "1",
					), " id='{$doc_id}' AND cateschool='{$sch_id}' AND edit='แก้ไข' AND (category='' OR category IS NULL) ");
				} else {
					$db->update_db(TB_TKK2, array(
						"category"       => "DEL",
						"edit"           => "ลบแล้ว",
						"update_date"    => (string)TIMESTAMP,
						"enable_comment" => "0",
					), " id='{$doc_id}' AND cateschool='{$sch_id}' AND ((edit='แก้ไข' AND (category='' OR category IS NULL)) OR (edit='จัดเก็บแล้ว' AND category='o')) ");
				}
			} finally {
				$GLOBALS['MO_TKK2_SKIP_AUTO_HISTORY'] = false;
			}
			$sch_lbl = (mb_strpos($sch_name, 'โรงเรียน', 0, 'UTF-8') === 0) ? $sch_name : ('โรงเรียน' . $sch_name);
			if ($act === 'archive') {
				mo_tkk2_log_history($doc_id, 'school_archive', $sch_id, $sch_name, $sch_lbl, 'จัดเก็บโดยโรงเรียน', "{$sch_lbl} จัดเก็บหนังสือส่งคืน", 'SCH:' . $sch_id, 'o');
			} else {
				mo_tkk2_log_history($doc_id, 'school_delete', $sch_id, $sch_name, $sch_lbl, 'ลบ (ซ่อนรายการ)', "{$sch_lbl} ลบรายการหนังสือส่งคืน (เก็บข้อมูลไว้ในฐานข้อมูล)", 'SCH:' . $sch_id, 'DEL');
			}
			$db->closedb();
			$doRedirect($act === 'archive' ? 'archived' : 'deleted');
		}
	}
	$db->closedb();
	$doRedirect('notfound');
}

$where_pending  = "cateschool='{$sch_id}' AND edit='แก้ไข' AND (category='' OR category IS NULL)";
$where_archived = "cateschool='{$sch_id}' AND edit='จัดเก็บแล้ว' AND category='o'";
$pendingCount   = intval($db->num_rows(TB_TKK2, "id", $where_pending));
$archivedCount  = intval($db->num_rows(TB_TKK2, "id", $where_archived));

$where_active = ($view === 'archived') ? $where_archived : $where_pending;
$SUMPAGE      = ($view === 'archived') ? $archivedCount : $pendingCount;
$limit        = 20;
$totalpage    = ($SUMPAGE > 0) ? (int)ceil($SUMPAGE / $limit) : 1;
$page         = min($page, $totalpage);
$goto         = ($page - 1) * $limit;

$docs = array();
$res['tkk2'] = $db->select_query("SELECT * FROM " . TB_TKK2 . " WHERE {$where_active} ORDER BY id DESC LIMIT {$goto}, {$limit}");
while ($res['tkk2'] && ($row = $db->fetch($res['tkk2']))) {
	$docs[] = $row;
}
$db->closedb();

$csrf_token = function_exists('mo_form_token_new') ? mo_form_token_new('tkk2_backarea') : '';
$msg_code   = trim((string)($_GET['msg'] ?? ''));
$msg_map    = array(
	'archived' => array('cls' => 'alert-success', 'text' => '💾 จัดเก็บหนังสือส่งคืนเรียบร้อยแล้ว (ย้ายไปแท็บ "จัดเก็บแล้ว")'),
	'deleted'  => array('cls' => 'alert-success', 'text' => '🗑️ ซ่อนรายการหนังสือออกจากหน้านี้เรียบร้อยแล้ว (ข้อมูลยังคงเก็บไว้ในฐานข้อมูล)'),
	'readonly' => array('cls' => 'alert-warning', 'text' => '🔒 ปีสารบรรณนี้อยู่ในโหมดอ่านอย่างเดียว ไม่สามารถแก้ไขหรือจัดเก็บได้'),
	'csrf'     => array('cls' => 'alert-warning', 'text' => '⚠️ แบบฟอร์มหมดอายุ กรุณาลองใหม่อีกครั้ง'),
	'notfound' => array('cls' => 'alert-warning', 'text' => '⚠️ ไม่พบรายการที่ระบุ หรือรายการถูกดำเนินการไปแล้ว'),
);
?>
<div class="container-fluid py-2 px-1 px-md-3">
	<div class="card border-0 shadow-sm" style="border-radius:14px;overflow:hidden;">
		<div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
			<div class="d-flex align-items-center gap-2">
				<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
				<div>
					<h5 class="mb-0 fw-bold text-dark">↩️ ทะเบียนหนังสือส่งคืน</h5>
					<div class="text-muted small">
						<?= $sch_name !== '' ? htmlspecialchars($sch_name, ENT_QUOTES, 'UTF-8') . ' — ' : '' ?>
						<?= $view === 'archived' ? 'รายการที่จัดเก็บแล้ว' : 'หนังสือที่สำนักงานส่งคืนเพื่อแก้ไข' ?>
						(<?= number_format($SUMPAGE) ?> รายการ)
					</div>
				</div>
			</div>
			<div class="d-flex flex-wrap align-items-center gap-2">
				<a href="?name=tkk2&amp;file=backarea&amp;op=tkk2_read&amp;category=<?= $sch_id ?>&amp;view=pending" class="btn btn-sm <?= $view === 'pending' ? 'btn-primary fw-semibold' : 'btn-outline-secondary' ?>">
					รอตรวจสอบ / แก้ไข <span class="badge <?= $view === 'pending' ? 'bg-white text-primary' : 'bg-secondary bg-opacity-10 text-dark' ?> ms-1"><?= number_format($pendingCount) ?></span>
				</a>
				<a href="?name=tkk2&amp;file=backarea&amp;op=tkk2_read&amp;category=<?= $sch_id ?>&amp;view=archived" class="btn btn-sm <?= $view === 'archived' ? 'btn-success fw-semibold' : 'btn-outline-secondary' ?>">
					💾 จัดเก็บแล้ว <span class="badge <?= $view === 'archived' ? 'bg-white text-success' : 'bg-secondary bg-opacity-10 text-dark' ?> ms-1"><?= number_format($archivedCount) ?></span>
				</a>
			</div>
		</div>

		<?php if ($msg_code !== '' && isset($msg_map[$msg_code])): ?>
			<div class="alert <?= $msg_map[$msg_code]['cls'] ?> border-0 rounded-0 mb-0 py-2 px-3 px-md-4 small fw-semibold">
				<?= $msg_map[$msg_code]['text'] ?>
			</div>
		<?php endif; ?>

		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0" style="font-size:0.9rem;">
				<thead class="table-success">
					<tr>
						<th class="text-center" style="width:65px;">ที่</th>
						<th style="min-width:120px;">ที่ ศธ</th>
						<th style="min-width:240px;">เรื่อง / เอกสารแนบ</th>
						<th class="text-center" style="min-width:135px;">วัน เดือน ปี</th>
						<th style="min-width:170px;">แจ้งแก้ไข</th>
						<th class="text-center" style="min-width:210px;">สถานะหนังสือ</th>
					</tr>
				</thead>
				<tbody>
					<?php if (empty($docs)): ?>
						<tr>
							<td colspan="6" class="text-center text-muted py-4">
								<?= $view === 'archived' ? 'ไม่มีรายการหนังสือส่งคืนที่จัดเก็บแล้ว' : 'ไม่มีหนังสือส่งคืนที่รอแก้ไข' ?>
							</td>
						</tr>
					<?php else: ?>
						<?php foreach ($docs as $doc):
							$did    = intval($doc['id'] ?? 0);
							$pr     = htmlspecialchars((string)($doc['praphet'] ?? '1'), ENT_QUOTES, 'UTF-8');
							$docTs  = !empty($doc['date']) ? @strtotime((string)$doc['date']) : false;
							$reason = trim((string)($doc['group_ska'] ?? ''));
						?>
							<tr>
								<td class="text-center text-muted fw-semibold"><?= $did ?></td>
								<td class="fw-semibold text-nowrap"><?= htmlspecialchars((string)($doc['tabain'] ?? '-'), ENT_QUOTES, 'UTF-8', false) ?></td>
								<td>
									<div class="d-flex align-items-start gap-2">
										<img src="myoffice/<?= $pr ?>.png" width="16" height="16" class="mt-1 flex-shrink-0" alt="">
										<div>
											<a href="popup.php?name=tkk2&amp;file=readtkk2&amp;id=<?= $did ?>" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 800 })" class="highslide fw-semibold text-decoration-none text-dark">
												<?= htmlspecialchars((string)($doc['topic'] ?? '-'), ENT_QUOTES, 'UTF-8', false) ?>
											</a>
											<?php if ($docTs && $docTs > 0): ?>
												<div class="text-muted small">ลว. <?= thai_date_fullmonth($docTs) ?></div>
											<?php endif; ?>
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
								<td class="text-center small text-nowrap"><?= ($docTs && $docTs > 0) ? thai_date_fullmonth($docTs) : '-' ?></td>
								<td class="small">
									<?php if ($reason !== ''): ?>
										<span class="text-danger fw-medium"><?= htmlspecialchars($reason, ENT_QUOTES, 'UTF-8', false) ?></span>
									<?php else: ?>
										<span class="text-muted">-</span>
									<?php endif; ?>
								</td>
								<td class="text-center">
									<?php if ($view === 'pending'): ?>
										<?php if ($is_open): ?>
											<div class="d-flex flex-wrap justify-content-center gap-1">
												<a href="?name=tkk2&amp;file=addarea2&amp;op=tkk2_edit&amp;id=<?= $did ?>" class="btn btn-outline-primary btn-sm py-0 px-2 fw-semibold text-nowrap">✏️ แก้ไข</a>
												<button type="button" class="btn btn-outline-success btn-sm py-0 px-2 fw-semibold text-nowrap" onclick="moBackAreaAct(<?= $did ?>, 'archive')">💾 จัดเก็บ</button>
												<button type="button" class="btn btn-outline-danger btn-sm py-0 px-2 fw-semibold text-nowrap" onclick="moBackAreaAct(<?= $did ?>, 'delete')">🗑️ ลบ</button>
											</div>
										<?php else: ?>
											<span class="badge bg-secondary bg-opacity-10 text-secondary border">อ่านอย่างเดียว</span>
										<?php endif; ?>
									<?php else: ?>
										<div class="d-flex flex-wrap justify-content-center align-items-center gap-1">
											<span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">💾 จัดเก็บแล้ว</span>
											<?php if ($is_open): ?>
												<button type="button" class="btn btn-outline-danger btn-sm py-0 px-2 fw-semibold text-nowrap" onclick="moBackAreaAct(<?= $did ?>, 'delete')">🗑️ ลบ</button>
											<?php endif; ?>
										</div>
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
				SplitPage($page, $totalpage, "?name=tkk2&file=backarea&op=tkk2_read&category=" . $sch_id . "&view=" . urlencode($view));
				echo $ShowSumPages;
				echo $ShowPages;
				?>
			</div>
		</div>
	</div>
</div>

<form id="mo-backarea-form" method="post" action="?name=tkk2&amp;file=backarea&amp;op=tkk2_read&amp;category=<?= $sch_id ?>" class="d-none">
	<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
	<input type="hidden" name="doc_id" id="mo-ba-doc-id" value="">
	<input type="hidden" name="back_action" id="mo-ba-action" value="">
	<input type="hidden" name="cur_view" value="<?= htmlspecialchars($view, ENT_QUOTES, 'UTF-8') ?>">
	<input type="hidden" name="cur_page" value="<?= $page ?>">
</form>

<script type="text/javascript">
function moBackAreaAct(docId, actionType) {
	var msg = (actionType === 'delete')
		? 'ยืนยันลบรายการนี้ออกจากหน้าทะเบียนหนังสือส่งคืน?\n(ข้อมูลและเอกสารในระบบจะยังคงถูกเก็บรักษาไว้ในฐานข้อมูล)'
		: 'ยืนยันจัดเก็บหนังสือส่งคืนฉบับนี้?\n(รายการจะย้ายไปเก็บในแท็บ "จัดเก็บแล้ว" และไม่ค้างแจ้งเตือน)';
	if (!confirm(msg)) return;
	var form = document.getElementById('mo-backarea-form');
	var inpId = document.getElementById('mo-ba-doc-id');
	var inpAct = document.getElementById('mo-ba-action');
	if (!form || !inpId || !inpAct) return;
	inpId.value = String(docId);
	inpAct.value = String(actionType);
	HTMLFormElement.prototype.submit.call(form);
}
</script>
