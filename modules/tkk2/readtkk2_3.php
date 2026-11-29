<?php
CheckUsersch($_SESSION['usersch_user'], $_SESSION['usersch_pwd']);
require_once __DIR__ . '/_tkk2_helpers.php';

$doc_id = intval($_GET['id'] ?? 0);
$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
mo_tkk2_ensure_schema();

$q_doc = $db->select_query("SELECT * FROM " . TB_TKK2 . " WHERE id='{$doc_id}' LIMIT 1");
$arr['tkk2'] = $q_doc ? $db->fetch($q_doc) : false;

$wg_name       = '';
$holder_label  = '';
$receiver_name = '';
if (!empty($arr['tkk2'])) {
	$wg_name      = mo_tkk2_workgroup_name(intval($arr['tkk2']['group_ska'] ?? 0));
	$holder_label = mo_tkk2_format_category_label($arr['tkk2']['category'] ?? '');
	$nc           = trim((string)($arr['tkk2']['namecom'] ?? ''));
	if ($nc === 'o' || $nc === '') {
		$receiver_name = 'ยังไม่รับ';
	} elseif (preg_match('/^\d+$/', $nc)) {
		$ru = $db->select_query("SELECT category_name FROM " . TB_user . " WHERE id='" . intval($nc) . "' LIMIT 1");
		$ur = $ru ? $db->fetch($ru) : false;
		$receiver_name = $ur ? trim((string)$ur['category_name']) : $nc;
	} else {
		$receiver_name = $nc;
	}
}
$db->closedb();

$doc = $arr['tkk2'];
$priorities = array('1' => 'ปกติ', '2' => 'ด่วน', '3' => 'ด่วนมาก', '4' => 'ด่วนที่สุด');
$pr_val = (string)($doc['praphet'] ?? '1');
$pr_lbl = $priorities[$pr_val] ?? 'ปกติ';
$data_dir = defined('DATA_DIR') ? rtrim((string)DATA_DIR, '/\\') : 'data';
?>
<div class="container py-3 px-2 px-md-3" style="max-width:860px;">
	<?php if (empty($doc)): ?>
		<div class="alert alert-warning text-center">ไม่พบข้อมูลหนังสือส่งถึงเขตที่ระบุ</div>
	<?php else: ?>
		<div class="card border-0 shadow-sm" style="border-radius:14px;overflow:hidden;">
			<div class="card-header bg-light border-bottom py-3 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
				<div class="d-flex align-items-center gap-2">
					<img src="images/crut.png" height="36" alt="">
					<div>
						<h5 class="mb-0 fw-bold text-dark">📤 รายละเอียดหนังสือส่งถึงเขต</h5>
						<div class="text-muted small">เลขทะเบียนรับเขตที่ <strong><?= htmlspecialchars((string)($doc['idtabain'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></strong><?= !empty($doc['year']) ? (' / พ.ศ. ' . htmlspecialchars((string)$doc['year'], ENT_QUOTES, 'UTF-8')) : '' ?></div>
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
							<span class="fw-semibold text-dark ms-1"><?= htmlspecialchars((string)($doc['school'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></span>
						</div>
						<div>
							<span class="small text-muted">วัน-เวลาที่ส่งหนังสือ</span>
							<span class="fw-semibold text-dark ms-1"><?= !empty($doc['post_date']) ? (thai_date_fullmonth((int)$doc['post_date']) . ' เวลา ' . date('H:i', (int)$doc['post_date']) . ' น.') : '-' ?></span>
						</div>
					</div>
					<div class="d-flex flex-wrap align-items-center gap-2 pt-1">
						<span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25">
							📍 <?= htmlspecialchars($holder_label, ENT_QUOTES, 'UTF-8') ?>
						</span>
						<?php if ($wg_name !== ''): ?>
							<span class="badge bg-light text-secondary border">ถึง: <?= htmlspecialchars($wg_name, ENT_QUOTES, 'UTF-8') ?></span>
						<?php endif; ?>
						<?php if ($receiver_name !== ''): ?>
							<span class="badge bg-light text-secondary border">ผู้รับ: <?= htmlspecialchars($receiver_name, ENT_QUOTES, 'UTF-8') ?></span>
						<?php endif; ?>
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
							$href = file_exists($data_dir . '/tkk2/' . $fn) ? ($data_dir . '/tkk2/' . $fn) : ('data/tkk2/' . $fn);
							echo '<a href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '" target="_blank" class="btn ' . $meta[1] . ' btn-sm">' . $meta[0] . '</a>';
						}
						if (!$has_att) {
							echo '<span class="text-muted small">ยังไม่มีไฟล์เอกสารแนบ</span>';
						}
						?>
					</div>
				</div>

				<!-- ประวัติเส้นทางเอกสาร -->
				<?php include("modules/tkk2/history.php"); ?>
			</div>
		</div>
	<?php endif; ?>
</div>
