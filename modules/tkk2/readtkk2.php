<?php
mo_require_any_login();
require_once __DIR__ . '/_tkk2_helpers.php';

$doc_id = intval($_GET['id'] ?? 0);
$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
mo_tkk2_ensure_schema();

$cur_user = false;
if (!empty($_SESSION['user_user'])) {
	$u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
	$res['user'] = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$u_esc}' LIMIT 1");
	$cur_user = $res['user'] ? $db->fetch($res['user']) : false;
}

$res['tkk2'] = $db->select_query("SELECT * FROM " . TB_TKK2 . " WHERE id='{$doc_id}' LIMIT 1");
$arr['tkk2'] = $db->fetch($res['tkk2']);

$wg_name = '';
$receiver_name = '';
$holder_label = '';
$display_post_ts = 0;
$display_last_ts = 0;
if (!empty($arr['tkk2'])) {
	$wg_name = mo_tkk2_workgroup_name(intval($arr['tkk2']['group_ska'] ?? 0));
	$holder_label = mo_tkk2_format_category_label($arr['tkk2']['category'] ?? '');
	$nc = trim((string)($arr['tkk2']['namecom'] ?? ''));
	if ($nc === 'o' || $nc === '') {
		$receiver_name = 'ยังไม่รับ';
	} elseif (preg_match('/^\d+$/', $nc)) {
		$ru = $db->select_query("SELECT category_name FROM " . TB_user . " WHERE id='" . intval($nc) . "' LIMIT 1");
		$ur = $ru ? $db->fetch($ru) : false;
		$receiver_name = $ur ? trim((string)$ur['category_name']) : $nc;
	} else {
		$receiver_name = $nc;
	}

	$display_post_ts = intval($arr['tkk2']['post_date'] ?? 0);
	$display_last_ts = intval($arr['tkk2']['last_date'] ?? 0);
	// กรณีโรงเรียนส่งนอกวัน/เวลาทำการ (และข้อมูลเดิมยังไม่ได้ปรับ last_date) ให้คำนวณเวลาลงรับเป็นวันและเวลาทำการถัดไป
	if (intval($arr['tkk2']['cateschool'] ?? 0) > 0 && $display_post_ts > 0 && $display_last_ts === $display_post_ts) {
		require_once(dirname(dirname(__DIR__)) . '/includes/time_config.in.php');
		require_once(__DIR__ . '/../tkk6/holiday_helper.php');
		$__hmap = mo_tkk6_get_holidays_map($db, date('Y-m-d', $display_last_ts), date('Y-m-d', strtotime('+60 days', $display_last_ts)));
		$display_last_ts = mo_time_effective_receive_timestamp($display_last_ts, $__hmap);
	}
}
$db->closedb();
?>
<div class="container py-3 px-2 px-md-3" style="max-width:860px;">
	<?php if (empty($arr['tkk2'])): ?>
		<div class="alert alert-warning text-center">ไม่พบข้อมูลหนังสือราชการที่ระบุ</div>
	<?php else: ?>
		<div class="card border-0 shadow-sm" style="border-radius:14px;overflow:hidden;">
			<div class="card-header bg-light border-bottom py-3 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
				<div class="d-flex align-items-center gap-2">
					<img src="images/crut.png" height="36" alt="">
					<div>
						<h5 class="mb-0 fw-bold text-dark">📄 รายละเอียดหนังสือราชการ</h5>
						<div class="text-muted small">เลขทะเบียนรับที่ <strong><?= htmlspecialchars((string)($arr['tkk2']['idtabain'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></strong> / พ.ศ. <?= htmlspecialchars((string)($arr['tkk2']['year'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
					</div>
				</div>
				<button type="button" class="btn btn-outline-secondary btn-sm" onclick="history.back();">&larr; ย้อนกลับ</button>
			</div>

			<div class="card-body p-3 p-md-4">
				<div class="row g-3 mb-3">
					<div class="col-12 col-md-6">
						<div class="small text-muted">เลขที่หนังสือ</div>
						<div class="fw-bold text-dark"><?= htmlspecialchars((string)($arr['tkk2']['tabain'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></div>
					</div>
					<div class="col-12 col-md-6">
						<div class="small text-muted">ลงวันที่</div>
						<div class="fw-semibold text-dark">
							<?= !empty($arr['tkk2']['date']) ? thai_date_fullmonth(strtotime($arr['tkk2']['date'])) : '-' ?>
						</div>
					</div>
					<div class="col-12">
						<div class="small text-muted">เรื่อง</div>
						<div class="fw-bold text-primary fs-6"><?= htmlspecialchars((string)($arr['tkk2']['topic'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></div>
					</div>
					<div class="col-12 col-md-6">
						<div class="small text-muted">จาก (หน่วยงานต้นทาง)</div>
						<div class="fw-semibold text-dark"><?= htmlspecialchars((string)($arr['tkk2']['school'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></div>
					</div>
					<div class="col-12 col-md-6">
						<div class="small text-muted">ถึงกลุ่มงาน</div>
						<div class="fw-semibold text-dark"><?= htmlspecialchars($wg_name !== '' ? $wg_name : WEB_AREA, ENT_QUOTES, 'UTF-8') ?></div>
					</div>
					<div class="col-12 col-md-6">
						<div class="small text-muted">วันที่ส่ง / ลงรับ</div>
						<div class="small text-dark">
							ส่ง: <?= $display_post_ts > 0 ? ThaiTimeConvert($display_post_ts, '2') : '-' ?>
							<?php if ($display_last_ts > 0): ?>
								<br>ลงรับ: <?= ThaiTimeConvert($display_last_ts, '', '2') ?>
							<?php endif; ?>
						</div>
					</div>
					<div class="col-12 col-md-6">
						<div class="small text-muted">สถานะ / ที่อยู่หนังสือปัจจุบัน</div>
						<div class="d-flex flex-wrap align-items-center gap-2 mt-1">
							<span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25">
								📍 <?= htmlspecialchars($holder_label, ENT_QUOTES, 'UTF-8') ?>
							</span>
							<?php if ($receiver_name !== ''): ?>
								<span class="badge bg-light text-secondary border">ผู้ดำเนินการล่าสุด: <?= htmlspecialchars($receiver_name, ENT_QUOTES, 'UTF-8') ?></span>
							<?php endif; ?>
						</div>
					</div>
				</div>

				<!-- ไฟล์แนบ -->
				<div class="p-3 bg-light rounded-3 border mb-3">
					<div class="small fw-bold text-dark mb-2">📎 รายการเอกสารแนบ</div>
					<div class="d-flex flex-wrap gap-2">
						<?php if (!empty($arr['tkk2']['full_text'])): ?>
							<a href="data/tkk2/<?= htmlspecialchars((string)$arr['tkk2']['full_text'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-outline-danger btn-sm">📄 หนังสือนำ</a>
						<?php else: ?>
							<span class="text-muted small">ไม่มีเอกสารแนบ</span>
						<?php endif; ?>
						<?php if (!empty($arr['tkk2']['full_texts'])): ?>
							<a href="data/tkk2/<?= htmlspecialchars((string)$arr['tkk2']['full_texts'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-outline-secondary btn-sm">📎 สิ่งที่ส่งมาด้วย 1</a>
						<?php endif; ?>
						<?php if (!empty($arr['tkk2']['full_textu'])): ?>
							<a href="data/tkk2/<?= htmlspecialchars((string)$arr['tkk2']['full_textu'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-outline-secondary btn-sm">📎 สิ่งที่ส่งมาด้วย 2</a>
						<?php endif; ?>
						<?php if (!empty($arr['tkk2']['full_texto'])): ?>
							<a href="data/tkk2/<?= htmlspecialchars((string)$arr['tkk2']['full_texto'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-outline-secondary btn-sm">📎 สิ่งที่ส่งมาด้วย 3</a>
						<?php endif; ?>
					</div>
				</div>

				<!-- Req #8: ประวัติการส่งหนังสือ (เส้นทางเอกสาร) -->
				<?php include("modules/tkk2/history.php"); ?>
			</div>
		</div>
	<?php endif; ?>
</div>
