<?php
mo_require_any_login();

$doc_id = intval($_GET['id'] ?? 0);
$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$__u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
$res_u = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$__u_esc}' LIMIT 1");
$cur_u = $res_u ? $db->fetch($res_u) : array();
$uid = intval($cur_u['id'] ?? 0);
$cur_name = trim((string)($cur_u['category_name'] ?? ''));

$res_doc = $doc_id > 0 ? $db->select_query("SELECT * FROM " . TB_TKK9 . " WHERE id='{$doc_id}' LIMIT 1") : false;
$doc = $res_doc ? $db->fetch($res_doc) : false;

// ตรวจสอบสิทธิ์เข้าถึงเอกสารส่วนบุคคล (ป้องกัน IDOR)
$has_access = false;
if ($doc && !empty($doc['id'])) {
	$cat_csv = ',' . trim((string)($doc['category'] ?? ''), ',') . ',';
	if (!empty($_SESSION['admin_user']) || ($uid > 0 && strpos($cat_csv, ',' . $uid . ',') !== false)) {
		$has_access = true;
	} elseif ($cur_name !== '' && trim((string)($doc['posted'] ?? '')) === $cur_name) {
		$has_access = true;
	} elseif ($uid > 0) {
		$res_chk = $db->select_query("SELECT id FROM " . TB_TKK9_COMMENT . " WHERE tkk9_id='{$doc_id}' AND catno='{$uid}' LIMIT 1");
		if ($res_chk && $db->fetch($res_chk)) {
			$has_access = true;
		}
	}
}

$data_dir_rel = defined('DATA_DIR') ? rtrim(DATA_DIR, '/') : 'data';
?>
<div class="container-fluid px-0">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<h4 class="mb-0 fw-bold text-dark">📄 รายละเอียดเอกสารส่วนบุคคล</h4>
		<a href="?name=tkk9&amp;file=rad&amp;op=tkk9_read&amp;category=<?= $uid ?>" class="btn btn-outline-secondary btn-sm">&larr; กลับทะเบียนเอกสารส่วนบุคคล</a>
	</div>

<?php if (!$doc || empty($doc['id'])): ?>
	<div class="card border-0 shadow-sm">
		<div class="card-body text-center py-5 text-muted">
			<div class="fs-4 mb-2">ไม่พบเอกสารที่ระบุ</div>
			<a href="?name=tkk9&amp;file=rad&amp;op=tkk9_read&amp;category=<?= $uid ?>" class="btn btn-outline-primary btn-sm mt-2">กลับไปหน้ารายการ</a>
		</div>
	</div>
<?php elseif (!$has_access):
	if (function_exists('mo_sec_audit_log')) {
		mo_sec_audit_log('idor_blocked', (string)$_SESSION['user_user'], 'พยายามเปิดเอกสารส่วนบุคคล tkk9 id=' . $doc_id . ' โดยไม่มีสิทธิ์', 'user');
	}
	$db->closedb();
?>
	<div class="card border-danger-subtle shadow-sm">
		<div class="card-body text-center py-5">
			<div class="fs-5 fw-bold text-danger mb-2">🔒 ไม่มีสิทธิ์เข้าถึงเอกสารส่วนบุคคลนี้</div>
			<p class="text-muted small mb-3">เอกสารนี้ถูกส่งถึงเฉพาะผู้รับที่กำหนดเท่านั้น</p>
			<a href="?name=tkk9&amp;file=rad&amp;op=tkk9_read&amp;category=<?= $uid ?>" class="btn btn-outline-secondary btn-sm">กลับไปหน้ารายการ</a>
		</div>
	</div>
<?php else:
	// เพิ่มยอดเข้าชม
	@mysql_query("UPDATE " . TB_TKK9 . " SET pageview = pageview + 1 WHERE id = '{$doc_id}'");

	$Filetkk9Topic = $data_dir_rel . "/tkk9text/" . $doc['post_date'] . ".txt";
	$content = is_file($Filetkk9Topic) ? (string)@file_get_contents($Filetkk9Topic) : '';
	$Detail = stripslashes(FixQuotes($content));
	if (function_exists('mo_sec_sanitize_html')) $Detail = mo_sec_sanitize_html($Detail);

	// ดึงรายชื่อผู้รับแล้ว (1 query)
	$read_users = array();
	$read_ids = array();
	$res_cmt = $db->select_query(
		"SELECT c.*, u.id AS u_id, u.category_name AS u_name, u.posit AS u_posit, u.school AS u_school " .
		"FROM " . TB_TKK9_COMMENT . " c " .
		"LEFT JOIN " . TB_user . " u ON u.id = c.catno " .
		"WHERE c.tkk9_id='{$doc_id}' AND c.catno <> '' ORDER BY c.id ASC"
	);
	while ($res_cmt && ($cm = $db->fetch($res_cmt))) {
		$cid = intval($cm['catno']);
		$read_ids[$cid] = true;
		$u_row = array(
			'id'            => $cm['u_id'] ?? $cid,
			'category_name' => $cm['u_name'] ?? '',
			'posit'         => $cm['u_posit'] ?? '',
			'school'        => $cm['u_school'] ?? '',
		);
		$actor = function_exists('mo_comment_actor_info') ? mo_comment_actor_info('web_tkk9_comment', $cm, $u_row) : array('name' => $u_row['category_name']);
		$read_users[] = (string)($actor['name'] ?? $u_row['category_name']);
	}

	// ดึงรายชื่อผู้ยังไม่รับ (1 query แทนลูป N+1×2 เดิม)
	$target_ids = array();
	foreach (explode(',', (string)($doc['category'] ?? '')) as $raw_id) {
		$tid = intval(trim($raw_id));
		if ($tid > 0 && empty($read_ids[$tid])) {
			$target_ids[$tid] = $tid;
		}
	}
	$unread_users = array();
	if (!empty($target_ids)) {
		$in_sql = implode(',', array_values($target_ids));
		$res_un = $db->select_query("SELECT id, category_name FROM " . TB_user . " WHERE id IN ({$in_sql}) ORDER BY category_name ASC");
		while ($res_un && ($ur = $db->fetch($res_un))) {
			$unread_users[] = (string)$ur['category_name'];
		}
	}
	$db->closedb();

	$attachments = array();
	$file_fields = array(
		'full_text'  => 'เอกสารแนบฉบับที่ 1',
		'full_texts' => 'เอกสารแนบฉบับที่ 2',
		'full_textu' => 'เอกสารแนบฉบับที่ 3',
		'full_texto' => 'เอกสารแนบฉบับที่ 4',
	);
	foreach ($file_fields as $fld => $lbl) {
		$fn = trim((string)($doc[$fld] ?? ''));
		if ($fn !== '') {
			$attachments[] = array('label' => $lbl, 'url' => $data_dir_rel . '/tkk9/' . $fn);
		}
	}
?>
	<div class="card border-0 shadow-sm mb-3">
		<div class="card-header bg-white py-3">
			<h5 class="mb-1 fw-bold text-primary"><?= $doc['topic'] ?></h5>
			<div class="d-flex flex-wrap gap-3 small text-muted">
				<span>👤 เจ้าของเรื่อง: <strong class="text-dark"><?= htmlspecialchars((string)($doc['posted'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></strong></span>
				<span>📅 วันที่ส่ง: <?= ThaiTimeConvert($doc['post_date'], '', '') ?></span>
				<span>👁️ เข้าชม: <?= number_format(intval($doc['pageview'] ?? 0) + 1) ?> ครั้ง</span>
			</div>
		</div>
		<?php if (trim(strip_tags($Detail)) !== ''): ?>
		<div class="card-body border-bottom">
			<div class="text-break"><?= $Detail ?></div>
		</div>
		<?php endif; ?>
		<div class="card-body">
			<div class="fw-semibold text-secondary small mb-2">📎 เอกสารแนบ</div>
			<?php if (empty($attachments)): ?>
				<div class="text-muted small">ไม่มีเอกสารแนบ</div>
			<?php else: ?>
				<div class="d-flex flex-wrap gap-2">
					<?php foreach ($attachments as $att): ?>
						<a href="<?= htmlspecialchars($att['url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-outline-primary btn-sm">
							📎 <?= htmlspecialchars($att['label'], ENT_QUOTES, 'UTF-8') ?>
						</a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	</div>

	<div class="row g-3">
		<div class="col-12 col-md-6">
			<div class="card border-0 shadow-sm h-100">
				<div class="card-header bg-white fw-bold text-success small py-2">
					✅ บุคลากรที่รับเอกสารแล้ว (<?= count($read_users) ?> คน)
				</div>
				<div class="card-body small">
					<?php if (empty($read_users)): ?>
						<div class="text-muted">ยังไม่มีผู้รับเอกสาร</div>
					<?php else: ?>
						<ol class="mb-0 ps-3">
							<?php foreach ($read_users as $rn): ?>
								<li class="mb-1"><?= htmlspecialchars($rn, ENT_QUOTES, 'UTF-8') ?></li>
							<?php endforeach; ?>
						</ol>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<div class="col-12 col-md-6">
			<div class="card border-0 shadow-sm h-100">
				<div class="card-header bg-white fw-bold text-danger small py-2">
					⏳ บุคลากรที่ยังไม่รับเอกสาร (<?= count($unread_users) ?> คน)
				</div>
				<div class="card-body small">
					<?php if (empty($unread_users)): ?>
						<div class="text-success fw-semibold">บุคลากรรับเอกสารครบแล้ว</div>
					<?php else: ?>
						<ol class="mb-0 ps-3 text-danger">
							<?php foreach ($unread_users as $un): ?>
								<li class="mb-1"><?= htmlspecialchars($un, ENT_QUOTES, 'UTF-8') ?></li>
							<?php endforeach; ?>
						</ol>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>
<?php endif; ?>
</div>
