<?php
mo_require_any_login();

$doc_id = intval($_GET['id'] ?? 0);
$is_school_login = !empty($_SESSION['usersch_user']);
$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);

$sch_id = 0;
if ($is_school_login) {
	$u_esc = mysql_real_escape_string((string)$_SESSION['usersch_user']);
	$q_s = $db->select_query("SELECT id, name FROM " . TB_usersch . " WHERE username='{$u_esc}' LIMIT 1");
	$r_s = $q_s ? $db->fetch($q_s) : false;
	$sch_id = intval($r_s['id'] ?? 0);
} elseif (!empty($_SESSION['user_user'])) {
	$u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
	$q_u = $db->select_query("SELECT id, sangkad, level, status FROM " . TB_user . " WHERE username='{$u_esc}' LIMIT 1");
	$r_u = $q_u ? $db->fetch($q_u) : false;
	if ($r_u && intval($r_u['sangkad'] ?? 0) > 0) {
		$sch_id = intval($r_u['sangkad']);
	}
}

$q_doc = $doc_id > 0 ? $db->select_query("SELECT * FROM " . TB_TKK8 . " WHERE id='{$doc_id}' LIMIT 1") : false;
$doc = $q_doc ? $db->fetch($q_doc) : false;

$detail_html = '';
$already_received = false;
$is_target_school = false;
$data_dir = defined('DATA_DIR') ? rtrim((string)DATA_DIR, '/\\') : 'data';

if (!empty($doc)) {
	@$db->select_query("UPDATE " . TB_TKK8 . " SET pageview = pageview + 1 WHERE id='{$doc_id}'");

	$txt_file = $data_dir . '/tkk8text/' . basename((string)($doc['post_date'] ?? '')) . '.txt';
	if (!empty($doc['post_date']) && is_file($txt_file)) {
		$raw_txt = (string)@file_get_contents($txt_file);
		$detail_html = trim(stripslashes(FixQuotes($raw_txt)));
		if (function_exists('mo_sec_sanitize_html')) $detail_html = mo_sec_sanitize_html($detail_html);
	}

	if ($sch_id > 0) {
		$cat_raw = (string)($doc['category'] ?? '');
		if (strpos($cat_raw, ',' . $sch_id . ',') !== false) {
			$is_target_school = true;
		}
		$q_cmt = $db->select_query("SELECT id FROM " . TB_TKK8_COMMENT . " WHERE tkk8_id='{$doc_id}' AND catno='{$sch_id}' LIMIT 1");
		$already_received = ($q_cmt && $db->fetch($q_cmt)) ? true : false;
	}
}
$db->closedb();
$back_url = $is_school_login
	? ('?name=tkk8&category=' . $sch_id)
	: ('?name=tkk8&file=indexod&category=' . $sch_id);
?>
<div class="container py-3 px-2 px-md-3" style="max-width:860px;">
	<?php if (empty($doc)): ?>
		<div class="alert alert-warning text-center shadow-sm border-0">ไม่พบข้อมูลหนังสือเวียนที่ระบุ</div>
	<?php else: ?>
		<div class="card border-0 shadow-sm" style="border-radius:14px;overflow:hidden;">
			<div class="card-header bg-light border-bottom py-3 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
				<div class="d-flex align-items-center gap-2">
					<img src="images/crut.png" height="36" alt="">
					<div>
						<h5 class="mb-0 fw-bold text-dark">📨 รายละเอียดหนังสือเวียน</h5>
						<div class="text-muted small">
							หนังสือเวียนถึงโรงเรียน<?= !empty($doc['year']) ? (' · พ.ศ. ' . htmlspecialchars((string)$doc['year'], ENT_QUOTES, 'UTF-8')) : '' ?>
						</div>
					</div>
				</div>
				<a href="<?= htmlspecialchars($back_url, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-secondary btn-sm">&larr; กลับ</a>
			</div>

			<div class="card-body p-3 p-md-4">
				<div class="d-flex flex-column gap-2 mb-3 text-start">
					<div>
						<span class="small text-muted">เรื่อง</span>
						<span class="fw-bold text-primary fs-6 ms-1"><?= htmlspecialchars((string)($doc['topic'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></span>
					</div>
					<div class="d-flex flex-wrap align-items-baseline gap-3">
						<div>
							<span class="small text-muted">จาก</span>
							<span class="fw-semibold text-dark ms-1"><?= htmlspecialchars((string)($doc['posted'] ?? WEB_AREA), ENT_QUOTES, 'UTF-8') ?></span>
						</div>
						<div>
							<span class="small text-muted">วัน-เวลาที่ส่ง</span>
							<span class="fw-semibold text-dark ms-1"><?= !empty($doc['post_date']) ? (thai_date_fullmonth((int)$doc['post_date']) . ' เวลา ' . date('H:i', (int)$doc['post_date']) . ' น.') : '-' ?></span>
						</div>
					</div>
				</div>

				<?php if ($detail_html !== ''): ?>
					<div class="p-3 bg-white rounded-3 border mb-3 text-start small" style="line-height:1.7;word-break:break-word;">
						<?= $detail_html ?>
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
							echo '<a href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener" class="btn ' . $meta[1] . ' btn-sm">' . $meta[0] . '</a>';
						}
						if (!$has_att) {
							echo '<span class="text-muted small">ไม่มีไฟล์เอกสารแนบ</span>';
						}
						?>
					</div>
				</div>

				<?php if ($sch_id > 0 && $is_target_school): ?>
					<div class="pt-2 border-top d-flex flex-wrap align-items-center justify-content-between gap-2">
						<?php if ($already_received): ?>
							<span class="badge text-bg-success fs-6 fw-semibold py-2 px-3">✓ ลงทะเบียนรับ / จัดเก็บเรียบร้อยแล้ว</span>
						<?php else: ?>
							<span class="small text-muted">เมื่ออ่านเอกสารครบถ้วนแล้ว กดปุ่มเพื่อลงทะเบียนรับหนังสือเวียน</span>
							<form method="post" action="?name=tkk8&amp;file=comment&amp;id=<?= $doc_id ?>" class="m-0">
								<?= function_exists('mo_csrf_field') ? mo_csrf_field() : '' ?>
								<input type="hidden" name="CATNO" value="<?= $sch_id ?>">
								<button type="submit" class="btn btn-success fw-semibold px-4">💾 จัดเก็บ / รับทราบ</button>
							</form>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</div>
		</div>
	<?php endif; ?>
</div>
