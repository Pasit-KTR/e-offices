<?php
if (empty($_SESSION['user_user']) && empty($_SESSION['admin_user']) && empty($_SESSION['usersch_user'])) {
	CheckUser($_SESSION['user_user'] ?? '', $_SESSION['user_pwd'] ?? '');
}

$doc_id = intval($_GET['id'] ?? 0);
$is_popup = (basename((string)($_SERVER['SCRIPT_NAME'] ?? '')) === 'popup.php');

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$res_doc = $db->select_query("SELECT * FROM " . TB_KAMSANG . " WHERE id='{$doc_id}' LIMIT 1");
$doc = $res_doc ? $db->fetch($res_doc) : false;

$data_prefix = (defined('DATA_DIR') && DATA_DIR !== '') ? DATA_DIR : 'data';
$sys_yr = function_exists('mo_active_year')
	? (string)mo_active_year()
	: (defined('MO_ACTIVE_YEAR') ? (string)MO_ACTIVE_YEAR : (string)(intval(date('Y')) + 543));
?>
<div class="container-md py-3" style="max-width:820px;">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<h4 class="mb-0 fw-bold text-dark">📜 รายละเอียดคำสั่ง</h4>
		<?php if ($is_popup): ?>
			<button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.close()">ปิดหน้าต่าง</button>
		<?php else: ?>
			<a href="?name=kamsang&amp;file=tabainkamsang&amp;op=kamsang_read" class="btn btn-outline-secondary btn-sm">&larr; กลับทะเบียนคำสั่ง</a>
		<?php endif; ?>
	</div>

	<?php if (empty($doc) || empty($doc['id'])): ?>
		<div class="card border-0 shadow-sm">
			<div class="card-body text-center py-5 text-muted">
				ไม่พบรายการคำสั่งที่ระบุ
			</div>
		</div>
	<?php else:
		$k_no = trim((string)($doc['tabain'] ?? ''));
		if ($k_no === '') $k_no = trim((string)($doc['idtabain'] ?? $doc['id']));
		$k_yr = trim((string)($doc['year'] ?? ''));
		if ($k_yr === '') $k_yr = $sys_yr;
		if ($k_no !== '' && strpos($k_no, '/') === false && $k_yr !== '') {
			$k_no .= '/' . $k_yr;
		}
		$area = (defined('WEB_AREA') && trim((string)WEB_AREA) !== '') ? trim((string)WEB_AREA) : 'สพม.กาญจนบุรี';
		$file_cols = array(
			'full_text'  => 'ไฟล์คำสั่ง (หนังสือนำ)',
			'full_texts' => 'สิ่งที่ส่งมาด้วย 1',
			'full_textu' => 'สิ่งที่ส่งมาด้วย 2',
			'full_texto' => 'สิ่งที่ส่งมาด้วย 3',
		);
		$files = array();
		foreach ($file_cols as $fc => $flbl) {
			$fn = trim((string)($doc[$fc] ?? ''));
			if ($fn !== '') {
				$files[] = array('label' => $flbl, 'url' => $data_prefix . '/kamsang/' . $fn);
			}
		}
	?>
		<div class="card border-0 shadow-sm">
			<div class="card-header bg-white py-3">
				<div class="mb-1">
					<span class="badge rounded-pill text-bg-light border text-primary">คำสั่ง <?= htmlspecialchars($area, ENT_QUOTES, 'UTF-8') ?> ที่ <?= htmlspecialchars($k_no, ENT_QUOTES, 'UTF-8') ?></span>
				</div>
				<h5 class="mb-2 fw-bold text-dark"><?= htmlspecialchars(trim(strip_tags((string)($doc['topic'] ?? ''))), ENT_QUOTES, 'UTF-8') ?></h5>
				<div class="d-flex flex-wrap gap-3 small text-muted">
					<?php if (!empty($doc['date'])): ?>
						<span>📅 ทั้งนี้ตั้งแต่วันที่: <strong class="text-dark"><?= thai_date_fullmonth(strtotime((string)$doc['date'])) ?></strong></span>
					<?php endif; ?>
					<?php if (!empty($doc['date1'])): ?>
						<span>📅 สั่ง ณ วันที่: <strong class="text-dark"><?= thai_date_fullmonth(strtotime((string)$doc['date1'])) ?></strong></span>
					<?php endif; ?>
					<?php if (!empty($doc['kom'])): ?>
						<span>🏢 กลุ่มงาน: <strong class="text-dark"><?= htmlspecialchars((string)$doc['kom'], ENT_QUOTES, 'UTF-8') ?></strong></span>
					<?php endif; ?>
					<?php if (!empty($doc['posted'])): ?>
						<span>👤 ผู้ออกคำสั่ง: <strong class="text-dark"><?= htmlspecialchars((string)$doc['posted'], ENT_QUOTES, 'UTF-8') ?></strong></span>
					<?php endif; ?>
				</div>
			</div>
			<div class="card-body p-3 p-md-4">
				<div class="fw-semibold text-secondary small mb-2">📎 เอกสารแนบ</div>
				<?php if (empty($files)): ?>
					<div class="text-muted small">ไม่มีเอกสารแนบ</div>
				<?php else: ?>
					<div class="d-flex flex-wrap gap-2">
						<?php foreach ($files as $f): ?>
							<a href="<?= htmlspecialchars($f['url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm">
								📎 <?= htmlspecialchars($f['label'], ENT_QUOTES, 'UTF-8') ?>
							</a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
		</div>
	<?php endif; ?>
</div>
