<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

$doc_id = intval($_GET['id'] ?? 0);
$is_popup = (basename((string)($_SERVER['SCRIPT_NAME'] ?? '')) === 'popup.php');

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$__u_esc = mysql_real_escape_string((string)($_SESSION['user_user'] ?? ''));
$res_u = $db->select_query("SELECT id, category_name FROM " . TB_user . " WHERE username='{$__u_esc}' LIMIT 1");
$cur_u = $res_u ? $db->fetch($res_u) : array();
$cur_uid = intval($cur_u['id'] ?? 0);

$res_doc = $db->select_query("SELECT * FROM " . TB_TKK3 . " WHERE id='{$doc_id}' LIMIT 1");
$doc = $res_doc ? $db->fetch($res_doc) : false;

$detail_html = '';
$received_list = array();
$unreceived_list = array();
$attachments = array();
$tkk3_refs = array();

if (!empty($doc) && !empty($doc['id'])) {
	// เพิ่มจำนวนผู้เข้าชม
	@$db->select_query("UPDATE " . TB_TKK3 . " SET pageview = pageview + 1 WHERE id='{$doc_id}' LIMIT 1");
	$doc['pageview'] = intval($doc['pageview'] ?? 0) + 1;

	// อ่านเนื้อหาหนังสือเวียน (ถ้ามี)
	$post_ts = trim((string)($doc['post_date'] ?? ''));
	if ($post_ts !== '') {
		$txt_path = DATA_DIR . '/tkk3text/' . $post_ts . '.txt';
		if (is_file($txt_path)) {
			$raw = @file_get_contents($txt_path);
			if ($raw !== false && trim($raw) !== '') {
				$detail_html = stripslashes(FixQuotes($raw));
				if (function_exists('mo_sec_sanitize_html')) $detail_html = mo_sec_sanitize_html($detail_html);
			}
		}
	}

	// รวบรวมเอกสารแนบทั้งหมด
	if (!empty($doc['tkk2_id'])) {
		$attachments[] = array(
			'label' => '📄 เอกสารแนบจากหนังสือรับ (#' . intval($doc['tkk2_id']) . ')',
			'href'  => 'popup.php?name=tkk2&file=readtkk3&id=' . intval($doc['tkk2_id']),
			'class' => 'btn-outline-primary',
		);
	}
	if (!empty($doc['departrab_id'])) {
		$attachments[] = array(
			'label' => '📄 เอกสารแนบจากทะเบียนรับกลุ่ม (#' . intval($doc['departrab_id']) . ')',
			'href'  => 'popup.php?name=departrab&file=readsang&id=' . intval($doc['departrab_id']),
			'class' => 'btn-outline-primary',
		);
	}
	$file_fields = array(
		'full_text'  => array('label' => '📄 เอกสารแนบฉบับที่ 1', 'class' => 'btn-outline-danger'),
		'full_texts' => array('label' => '📎 เอกสารแนบฉบับที่ 2', 'class' => 'btn-outline-secondary'),
		'full_textu' => array('label' => '📎 เอกสารแนบฉบับที่ 3', 'class' => 'btn-outline-secondary'),
		'full_texto' => array('label' => '📎 เอกสารแนบฉบับที่ 4', 'class' => 'btn-outline-secondary'),
	);
	$data_prefix = (defined('DATA_DIR') && DATA_DIR !== '') ? DATA_DIR : 'data';
	foreach ($file_fields as $col => $meta) {
		$fname = trim((string)($doc[$col] ?? ''));
		if ($fname !== '') {
			$attachments[] = array(
				'label' => $meta['label'],
				'href'  => $data_prefix . '/tkk3/' . $fname,
				'class' => $meta['class'],
			);
		}
	}

	if (function_exists('mo_tkk3_refs_get')) {
		$tkk3_refs = mo_tkk3_refs_get($doc_id);
	}

	// ดึงรายชื่อบุคลากรที่รับหนังสือแล้ว (ลด N+1 query)
	$cmt_rows = array();
	$cmt_uids = array();
	$received_uid_set = array();
	$res_cmt = $db->select_query("SELECT * FROM " . TB_TKK3_COMMENT . " WHERE tkk3_id='{$doc_id}' AND catno <> '' ORDER BY id ASC");
	while ($res_cmt && ($c = $db->fetch($res_cmt))) {
		$cmt_rows[] = $c;
		$cid = intval($c['catno'] ?? 0);
		if ($cid > 0) {
			$cmt_uids[$cid] = $cid;
			$received_uid_set[$cid] = true;
		}
	}

	$user_map = array();
	if (!empty($cmt_uids)) {
		$in_ids = implode(',', $cmt_uids);
		$res_um = $db->select_query("SELECT * FROM " . TB_user . " WHERE id IN ({$in_ids})");
		while ($res_um && ($ur = $db->fetch($res_um))) {
			$user_map[intval($ur['id'])] = $ur;
		}
	}

	foreach ($cmt_rows as $c) {
		$cid = intval($c['catno'] ?? 0);
		$u_row = isset($user_map[$cid]) ? $user_map[$cid] : array();
		if (function_exists('mo_comment_actor_info')) {
			$actor = mo_comment_actor_info('web_tkk3_comment', $c, $u_row);
			$actor_name = trim((string)($actor['name'] ?? ''));
		} else {
			$actor_name = trim((string)($u_row['category_name'] ?? ''));
		}
		if ($actor_name === '') $actor_name = 'บุคลากร #' . $cid;
		$received_list[] = array(
			'name' => $actor_name,
			'time' => !empty($c['post_date']) ? ThaiTimeConvert($c['post_date'], '', '2') : '',
		);
	}

	// ดึงรายชื่อบุคลากรที่ยังไม่รับหนังสือ (จาก category แบบ ,id1,id2,)
	$target_ids = array();
	$cat_raw = (string)($doc['category'] ?? '');
	foreach (explode(',', $cat_raw) as $part) {
		$tid = intval(trim($part));
		if ($tid > 0 && empty($received_uid_set[$tid])) {
			$target_ids[$tid] = $tid;
		}
	}
	if (!empty($target_ids)) {
		$in_un = implode(',', $target_ids);
		$res_un = $db->select_query("SELECT id, category_name FROM " . TB_user . " WHERE id IN ({$in_un}) ORDER BY category_name ASC");
		while ($res_un && ($ur = $db->fetch($res_un))) {
			$un_name = trim((string)($ur['category_name'] ?? ''));
			if ($un_name !== '') {
				$unreceived_list[] = $un_name;
			}
		}
	}
}
$db->closedb();

$total_received = count($received_list);
$total_unreceived = count($unreceived_list);
$total_targets = $total_received + $total_unreceived;
?>
<div class="container py-3 px-2 px-md-3" style="max-width:860px;">
	<?php if (empty($doc) || empty($doc['id'])): ?>
		<div class="alert alert-warning text-center shadow-sm border-0">ไม่พบข้อมูลหนังสือเวียนภายในที่ระบุ</div>
	<?php else: ?>
		<div class="card border-0 shadow-sm" style="border-radius:14px;overflow:hidden;">
			<div class="card-header bg-light border-bottom py-3 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
				<div class="d-flex align-items-center gap-2">
					<img src="images/crut.png" height="36" alt="">
					<div>
						<h5 class="mb-0 fw-bold text-dark">📢 รายละเอียดหนังสือเวียนภายใน</h5>
						<div class="text-muted small">
							รหัสเอกสาร <strong>#<?= intval($doc['id']) ?></strong>
							<?php if (!empty($doc['year'])): ?>
								/ พ.ศ. <?= htmlspecialchars((string)$doc['year'], ENT_QUOTES, 'UTF-8') ?>
							<?php endif; ?>
							· 👁️ เข้าชม <?= number_format(intval($doc['pageview'] ?? 0)) ?> ครั้ง
						</div>
					</div>
				</div>
				<?php if (!$is_popup): ?>
					<a href="?name=tkk3&amp;file=bookperson&amp;category=<?= $cur_uid ?>" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าทะเบียนส่ง</a>
				<?php endif; ?>
			</div>

			<div class="card-body p-3 p-md-4">
				<div class="row g-3 mb-3">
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
					<div class="p-3 bg-white rounded-3 border mb-3">
						<div class="small fw-bold text-secondary mb-2">📝 รายละเอียดเพิ่มเติม</div>
						<div class="small text-dark" style="line-height:1.7;word-break:break-word;"><?= $detail_html ?></div>
					</div>
				<?php endif; ?>

				<!-- เอกสารแนบ -->
				<div class="p-3 bg-light rounded-3 border mb-3">
					<div class="small fw-bold text-dark mb-2">📎 รายการเอกสารแนบ</div>
					<?php if (empty($attachments)): ?>
						<span class="text-muted small">ไม่มีเอกสารแนบ</span>
					<?php else: ?>
						<div class="d-flex flex-wrap gap-2">
							<?php foreach ($attachments as $att): ?>
								<a href="<?= htmlspecialchars($att['href'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn <?= htmlspecialchars($att['class'], ENT_QUOTES, 'UTF-8') ?> btn-sm fw-medium">
									<?= htmlspecialchars($att['label'], ENT_QUOTES, 'UTF-8') ?>
								</a>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>

				<?php if (!empty($tkk3_refs)):
					$__ref_types = function_exists('mo_tkk1_ref_types') ? mo_tkk1_ref_types() : array();
				?>
				<!-- อ้างถึงเอกสารในระบบ -->
				<div class="p-3 bg-light rounded-3 border mb-3">
					<div class="small fw-bold text-dark mb-2">🔗 อ้างถึงเอกสารในระบบ</div>
					<div class="d-flex flex-column gap-2">
						<?php foreach ($tkk3_refs as $__ridx => $__ref):
							$__rt = (string)($__ref['ref_type'] ?? '');
							$__tlbl = isset($__ref_types[$__rt]['label']) ? $__ref_types[$__rt]['label'] : $__rt;
							$__rno = trim((string)($__ref['ref_no'] ?? ''));
							$__rtitle = function_exists('mo_tkk1_ref_display_title')
								? mo_tkk1_ref_display_title($__rt, $__ref['ref_doc_id'] ?? 0, $__rno)
								: ($__tlbl . ' เลขที่ ' . $__rno);
							$__rtop = trim((string)($__ref['ref_topic'] ?? ''));
							$__pop = function_exists('mo_tkk1_ref_popup_url') ? mo_tkk1_ref_popup_url($__rt, $__ref['ref_doc_id'] ?? 0) : '';
							$__rfiles = isset($__ref['files']) && is_array($__ref['files']) ? $__ref['files'] : array();
						?>
						<div class="p-2 px-3 bg-white rounded border">
							<div class="small fw-bold text-dark">
								<?= ($__ridx + 1) ?>.
								<?php if ($__pop !== ''): ?>
									<a href="<?= htmlspecialchars($__pop, ENT_QUOTES, 'UTF-8') ?>" onclick="window.open(this.href,'moRefPopup','width=1024,height=740,scrollbars=yes,resizable=yes');return false;" class="text-primary text-decoration-underline" title="คลิกเพื่อเปิดดูรายละเอียดหนังสือ">
										<?= htmlspecialchars($__rtitle, ENT_QUOTES, 'UTF-8') ?>
									</a>
								<?php else: ?>
									<?= htmlspecialchars($__rtitle, ENT_QUOTES, 'UTF-8') ?>
								<?php endif; ?>
							</div>
							<?php if ($__rtop !== ''): ?>
								<div class="small text-secondary mt-1" style="word-break:break-word;">เรื่อง <?= htmlspecialchars($__rtop, ENT_QUOTES, 'UTF-8') ?></div>
							<?php endif; ?>
							<?php if (!empty($__rfiles)): ?>
								<div class="d-flex flex-wrap gap-1 mt-2">
									<?php foreach ($__rfiles as $__rf):
										$__rfu = (string)($__rf['url'] ?? '');
										$__rfl = (string)($__rf['label'] ?? 'ไฟล์แนบ');
										if ($__rfu === '') continue;
									?>
										<a href="<?= htmlspecialchars($__rfu, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm py-0 px-2" style="font-size:0.8rem;">
											📄 <?= htmlspecialchars($__rfl, ENT_QUOTES, 'UTF-8') ?>
										</a>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
						</div>
						<?php endforeach; ?>
					</div>
				</div>
				<?php endif; ?>

				<!-- สถานะการรับหนังสือเวียน -->
				<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
					<h6 class="mb-0 fw-bold text-dark">👥 สถานะการรับหนังสือเวียนของบุคลากร</h6>
					<?php if ($total_targets > 0): ?>
						<span class="badge <?= $total_unreceived === 0 ? 'text-bg-success' : 'text-bg-primary' ?> rounded-pill">
							รับแล้ว <?= number_format($total_received) ?> / <?= number_format($total_targets) ?> คน
						</span>
					<?php endif; ?>
				</div>

				<div class="row g-3">
					<div class="col-12 col-md-6">
						<div class="border rounded-3 bg-white h-100 overflow-hidden">
							<div class="px-3 py-2 bg-success bg-opacity-10 border-bottom d-flex align-items-center justify-content-between">
								<span class="small fw-bold text-success">✅ รับหนังสือแล้ว</span>
								<span class="badge text-bg-success rounded-pill"><?= number_format($total_received) ?></span>
							</div>
							<div class="p-2 px-3" style="max-height:340px;overflow-y:auto;">
								<?php if (empty($received_list)): ?>
									<div class="text-muted small text-center py-3">ยังไม่มีบุคลากรกดรับหนังสือ</div>
								<?php else: ?>
									<ol class="list-unstyled mb-0 small">
										<?php foreach ($received_list as $idx => $item): ?>
											<li class="py-1 border-bottom border-light d-flex justify-content-between align-items-start gap-2">
												<span class="text-dark"><?= ($idx + 1) ?>. <?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?></span>
												<?php if ($item['time'] !== ''): ?>
													<span class="text-muted text-nowrap" style="font-size:0.75rem;"><?= htmlspecialchars($item['time'], ENT_QUOTES, 'UTF-8') ?></span>
												<?php endif; ?>
											</li>
										<?php endforeach; ?>
									</ol>
								<?php endif; ?>
							</div>
						</div>
					</div>

					<div class="col-12 col-md-6">
						<div class="border rounded-3 bg-white h-100 overflow-hidden">
							<div class="px-3 py-2 <?= $total_unreceived === 0 ? 'bg-success bg-opacity-10' : 'bg-danger bg-opacity-10' ?> border-bottom d-flex align-items-center justify-content-between">
								<span class="small fw-bold <?= $total_unreceived === 0 ? 'text-success' : 'text-danger' ?>">
									<?= $total_unreceived === 0 ? '🎉 รับครบทุกคนแล้ว' : '⏳ ยังไม่รับหนังสือ' ?>
								</span>
								<span class="badge <?= $total_unreceived === 0 ? 'text-bg-success' : 'text-bg-danger' ?> rounded-pill"><?= number_format($total_unreceived) ?></span>
							</div>
							<div class="p-2 px-3" style="max-height:340px;overflow-y:auto;">
								<?php if ($total_unreceived === 0): ?>
									<div class="text-success small fw-semibold text-center py-4">✓ บุคลากรรับหนังสือครบทุกคนแล้ว</div>
								<?php else: ?>
									<ol class="list-unstyled mb-0 small">
										<?php foreach ($unreceived_list as $idx => $uname): ?>
											<li class="py-1 border-bottom border-light text-danger">
												<?= ($idx + 1) ?>. <?= htmlspecialchars($uname, ENT_QUOTES, 'UTF-8') ?>
											</li>
										<?php endforeach; ?>
									</ol>
								<?php endif; ?>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	<?php endif; ?>
</div>
