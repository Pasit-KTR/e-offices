<?php
/**
 * Secret document forwarding / return page (modules/lab/sentperson.php)
 * Styled and structured to match modules/tkk2/sentperson.php.
 */
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
require_once __DIR__ . '/_lab_helpers.php';

$doc_id = intval($_GET['id'] ?? 0);
$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
mo_lab_ensure_history_schema();

$u_esc = mysql_real_escape_string((string)($_SESSION['user_user'] ?? ''));
$res['user'] = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$u_esc}' LIMIT 1");
$cur_u   = $db->fetch($res['user']) ?: array();
$cur_uid = intval($cur_u['id'] ?? 0);
$cur_wg  = intval($cur_u['working'] ?? 0);
$cur_name = trim((string)($cur_u['category_name'] ?? ($_SESSION['user_user'] ?? '')));
$u_work   = (string)($cur_u['work'] ?? '');
$is_admin = !empty($_SESSION['admin_user']);
$is_full  = $is_admin || in_array($u_work, array('2', '3', '17'), true) || ((string)($cur_u['lab'] ?? '') === '17');
$is_odg   = ($u_work === '4' || (string)($cur_u['odgroup'] ?? '') === '4');
$is_sar   = ($u_work === '8' || (string)($cur_u['saraban'] ?? '') === '8');

$res['lab'] = $db->select_query("SELECT * FROM " . TB_LAB . " WHERE id='{$doc_id}' LIMIT 1");
$arr['lab'] = $res['lab'] ? $db->fetch($res['lab']) : false;

$posted_chk = trim((string)($arr['lab']['posted'] ?? ''));
$is_holder = !empty($arr['lab']) && (
	$is_full
	|| ($posted_chk !== '' && $posted_chk === (string)$cur_uid)
	|| ($is_odg && $cur_wg > 0 && $posted_chk === ('WG:' . $cur_wg))
	|| ($is_sar && $posted_chk === 'B1')
);

if (!$is_holder) {
	$db->closedb();
	echo '<div class="container py-5 text-center"><div class="alert alert-danger fw-semibold">⛔ ไม่มีสิทธิ์ดำเนินการหนังสือลับฉบับนี้</div><a href="?name=lab&amp;file=tabain&amp;scope=pending" class="btn btn-outline-secondary btn-sm mt-2">&larr; กลับหน้ารายการ</a></div>';
	return;
}

if (($_GET['action'] ?? '') === 'edit' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
	$raw_cat = trim((string)($_POST['CATEGORY'] ?? ''));
	if ($raw_cat === '') {
		$db->closedb();
		echo "<script language='javascript'>alert('กรุณาเลือกปลายทางที่ต้องการส่งต่อให้ครบถ้วน');history.back();</script>";
		return;
	}

	$now = time();
	$from_lbl = $cur_name;
	if ($is_odg && $cur_wg > 0 && defined('TB_WORKING_CAT')) {
		$q_fw = $db->select_query("SELECT category_name FROM " . TB_WORKING_CAT . " WHERE id='{$cur_wg}' LIMIT 1");
		$r_fw = $q_fw ? $db->fetch($q_fw) : false;
		if (!empty($r_fw['category_name'])) $from_lbl = trim((string)$r_fw['category_name']) . ' (' . $cur_name . ')';
	} elseif ($is_sar && $posted_chk === 'B1') {
		$from_lbl = 'สารบรรณกลาง (' . $cur_name . ')';
	}

	$is_return = ($raw_cat === 'B1');
	if ($is_return) {
		$db->update_db(TB_LAB, array(
			'posted'      => 'B1',
			'category'    => 'o',
			'update_date' => (string)$now,
		), " id='{$doc_id}' ");
		mo_lab_log_history(
			$doc_id,
			'RETURN',
			$cur_uid,
			$cur_name,
			$from_lbl,
			'สารบรรณกลาง',
			"ส่งคืนสารบรรณกลางโดย {$cur_name}",
			(string)$cur_uid,
			'B1'
		);
		$done_title = 'ส่งคืนสารบรรณกลางเรียบร้อยแล้ว';
		$done_sub   = 'ระบบส่งหนังสือลับกลับไปยังสารบรรณกลางแล้ว กำลังนำทางกลับ...';
	} else {
		$target_posted = $raw_cat;
		if (ctype_digit($raw_cat)) {
			$t_uid = intval($raw_cat);
			$q_tu = $db->select_query("SELECT id, working, work, odgroup FROM " . TB_user . " WHERE id='{$t_uid}' LIMIT 1");
			$r_tu = $q_tu ? $db->fetch($q_tu) : false;
			if ($r_tu && intval($r_tu['working'] ?? 0) > 0 && ((string)($r_tu['odgroup'] ?? '') === '4' || (string)($r_tu['work'] ?? '') === '4')) {
				$target_posted = 'WG:' . intval($r_tu['working']);
			} else {
				$target_posted = (string)$t_uid;
			}
		}
		$to_lbl = mo_lab_format_posted_label($target_posted);
		$db->update_db(TB_LAB, array(
			'posted'      => $target_posted,
			'category'    => 'o',
			'update_date' => (string)$now,
		), " id='{$doc_id}' ");
		$hist_note = ($posted_chk === 'B1')
			? "สารบรรณกลาง โดย {$cur_name} ไปยัง {$to_lbl}"
			: "ส่งต่อโดย {$cur_name} → {$to_lbl}";
		mo_lab_log_history(
			$doc_id,
			'FORWARD',
			$cur_uid,
			$cur_name,
			$from_lbl,
			$to_lbl,
			$hist_note,
			(string)$cur_uid,
			$target_posted
		);
		$done_title = 'ส่งต่อหนังสือลับเรียบร้อยแล้ว';
		$done_sub   = 'ส่งต่อไปยัง ' . htmlspecialchars($to_lbl, ENT_QUOTES, 'UTF-8') . ' เรียบร้อยแล้ว กำลังนำทางกลับ...';
	}
	$db->closedb();
	?>
	<div class="container py-5" style="max-width:520px;">
		<div class="card border-0 shadow-sm text-center p-4" style="border-radius:14px;">
			<div class="mb-2" style="font-size:2.4rem;"><?= $is_return ? '↩️' : '✅' ?></div>
			<h5 class="fw-bold <?= $is_return ? 'text-danger' : 'text-success' ?> mb-2"><?= $done_title ?></h5>
			<div class="text-muted small mb-3"><?= $done_sub ?></div>
			<div>
				<a href="?name=lab&amp;file=tabain&amp;scope=pending" class="btn btn-outline-primary btn-sm px-4">กลับหน้าหนังสือลับเข้าใหม่</a>
			</div>
		</div>
	</div>
	<meta http-equiv="refresh" content="1;url=?name=lab&amp;file=tabain&amp;scope=pending">
	<?php
	return;
}

$holder_label = mo_lab_format_posted_label($posted_chk);

// นับจำนวนบุคลากรในแต่ละกลุ่มงาน
$wg_counts = array();
$rc = $db->select_query("SELECT working, COUNT(*) AS cnt FROM " . TB_user . " WHERE status='1' GROUP BY working");
while ($rc && ($cr = $db->fetch($rc))) {
	$wg_counts[intval($cr['working'])] = intval($cr['cnt']);
}

// 1) นำส่งเจ้าหน้าที่ในกลุ่ม
$staff_items = array();
$rs1 = $db->select_query("SELECT id, category_name FROM " . TB_user . " WHERE working='{$cur_wg}' AND id!='{$cur_uid}' AND status='1' ORDER BY level, id");
while ($rs1 && ($r1 = $db->fetch($rs1))) {
	$staff_items[] = array(
		'value' => (string)intval($r1['id']),
		'label' => trim((string)$r1['category_name']),
		'sub'   => '',
	);
}

// 2) นำส่งกลุ่มอื่น
$other_wg_items = array();
if (defined('TB_WORKING_CAT')) {
	$rw = $db->select_query("SELECT id, category_name FROM " . TB_WORKING_CAT . " ORDER BY id ASC");
	$workings = array();
	while ($rw && ($w = $db->fetch($rw))) {
		$workings[] = $w;
	}
	foreach ($workings as $w) {
		$wid = intval($w['id']);
		if ($wid === $cur_wg && count($workings) > 1) continue;
		$cnt = intval($wg_counts[$wid] ?? 0);
		$other_wg_items[] = array(
			'value' => 'WG:' . $wid,
			'label' => trim((string)$w['category_name']),
			'sub'   => 'บุคลากร ' . $cnt . ' คน (ผอ.กลุ่มรับผิดชอบ)',
		);
	}
}

// 3) นำส่งผู้อำนวยการกลุ่ม
$odgroup_items = array();
$rs3 = $db->select_query("SELECT id, category_name FROM " . TB_user . " WHERE odgroup='4' AND id!='{$cur_uid}' AND status='1' ORDER BY id");
while ($rs3 && ($r3 = $db->fetch($rs3))) {
	$odgroup_items[] = array(
		'value' => (string)intval($r3['id']),
		'label' => trim((string)$r3['category_name']),
		'sub'   => '',
	);
}

$send_groups = array(
	'1' => array('title' => 'นำส่งเจ้าหน้าที่ในกลุ่ม', 'is_wg' => false, 'is_return' => false, 'items' => $staff_items),
	'2' => array('title' => 'นำส่งกลุ่มอื่น',          'is_wg' => true,  'is_return' => false, 'items' => $other_wg_items),
	'3' => array('title' => 'นำส่งผู้อำนวยการกลุ่ม',   'is_wg' => false, 'is_return' => false, 'items' => $odgroup_items),
	'5' => array('title' => 'ส่งคืนสารบรรณกลาง',       'is_wg' => false, 'is_return' => true,  'items' => array()),
);

$lab_timeline = array();
$res_lh = @mysql_query("SELECT * FROM `web_lab_history` WHERE lab_id='{$doc_id}' ORDER BY created_at ASC, history_id ASC");
while ($res_lh && ($hr = @mysql_fetch_assoc($res_lh))) {
	$st = strtoupper(trim((string)($hr['step_type'] ?? '')));
	$badge = 'ส่งต่อหนังสือลับ';
	$color = 'primary';
	$icon  = '📨';
	if ($st === 'REGISTER') {
		$badge = 'ลงรับหนังสือลับ'; $color = 'danger'; $icon = '🔒';
	} elseif ($st === 'ACK') {
		$badge = 'รับเรื่องแล้ว'; $color = 'info'; $icon = '📥';
	} elseif ($st === 'RETURN') {
		$badge = 'ส่งกลับสารบรรณกลาง'; $color = 'warning'; $icon = '↩️';
	} elseif ($st === 'RECEIVE') {
		$badge = 'รับทราบ / จัดเก็บ'; $color = 'success'; $icon = '✅';
	}
	$from = trim((string)($hr['from_label'] ?? ''));
	$to   = trim((string)($hr['to_label'] ?? ''));
	$lab_timeline[] = array(
		'badge' => $badge,
		'color' => $color,
		'icon'  => $icon,
		'time'  => intval($hr['created_at'] ?: $hr['send_date']),
		'title' => ($from !== '' && $to !== '') ? "{$from} → {$to}" : ($to !== '' ? "นำส่งถึง {$to}" : 'บันทึกเส้นทางหนังสือลับ'),
		'actor' => trim((string)($hr['actor_name'] ?? '')),
		'note'  => trim((string)($hr['note'] ?? '')),
	);
}
$db->closedb();
?>
<style>
.mo-sp-pill {
	display: flex;
	align-items: center;
	gap: 8px;
	padding: 10px 12px;
	border: 1.5px solid #e2e8f0;
	border-radius: 10px;
	background: #fff;
	cursor: pointer;
	transition: all .15s ease;
	font-size: 0.9rem;
	font-weight: 500;
	min-height: 44px;
}
.mo-sp-pill:hover { border-color: #93c5fd; background: #f8fafc; }
.mo-sp-pill.is-active {
	border-color: var(--mo-primary, #0b5cad);
	background: var(--mo-primary-soft, #eff6ff);
	color: var(--mo-primary-dark, #073f78);
	font-weight: 600;
}
.mo-sp-pill.is-return-active {
	border-color: #dc2626;
	background: #fef2f2;
	color: #b91c1c;
	font-weight: 600;
}
.mo-sp-box {
	background: #f8fafc;
	border: 1px solid #e2e8f0;
	border-radius: 12px;
	padding: 14px;
	margin-top: 10px;
}
.mo-sp-person {
	display: flex;
	align-items: center;
	gap: 8px;
	padding: 8px 10px;
	border-radius: 8px;
	border: 1px solid #e2e8f0;
	background: #fff;
	cursor: pointer;
	font-size: 0.88rem;
	transition: all .12s ease;
}
.mo-sp-person:hover { border-color: #93c5fd; background: #f0f9ff; }
.mo-sp-person.is-selected {
	border-color: var(--mo-primary, #0b5cad);
	background: var(--mo-primary-soft, #eff6ff);
	color: var(--mo-primary-dark, #073f78);
	font-weight: 600;
}
</style>

<div class="container py-3 px-2 px-md-3" style="max-width:860px;">
	<!-- การ์ดรายละเอียดหนังสือลับ -->
	<div class="card border-0 shadow-sm mb-3" style="border-radius:14px;overflow:hidden;">
		<div class="card-header bg-light border-bottom py-3 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
			<div class="d-flex align-items-center gap-2">
				<img src="images/crut.png" height="36" alt="">
				<div>
					<h5 class="mb-0 fw-bold text-dark">🔒 รายละเอียดหนังสือลับ</h5>
					<div class="text-muted small">เลขทะเบียนรับที่ <strong><?= htmlspecialchars((string)($arr['lab']['idtabain'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></strong> / พ.ศ. <?= htmlspecialchars((string)($arr['lab']['year'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
				</div>
			</div>
			<button type="button" class="btn btn-outline-secondary btn-sm" onclick="history.back();">&larr; ย้อนกลับ</button>
		</div>

		<div class="card-body p-3 p-md-4">
			<div class="row g-3 mb-3">
				<div class="col-12 col-md-6">
					<div class="small text-muted">เลขที่หนังสือ</div>
					<div class="fw-bold text-dark"><?= htmlspecialchars((string)($arr['lab']['tabain'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></div>
				</div>
				<div class="col-12 col-md-6">
					<div class="small text-muted">ลงวันที่</div>
					<div class="fw-semibold text-dark">
						<?= !empty($arr['lab']['date']) ? thai_date_fullmonth(strtotime($arr['lab']['date'])) : '-' ?>
					</div>
				</div>
				<div class="col-12">
					<div class="small text-muted">เรื่อง</div>
					<div class="fw-bold text-primary fs-6"><?= htmlspecialchars((string)($arr['lab']['topic'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></div>
				</div>
				<div class="col-12 col-md-6">
					<div class="small text-muted">จาก (หน่วยงานต้นทาง)</div>
					<div class="fw-semibold text-dark"><?= htmlspecialchars((string)($arr['lab']['school'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></div>
				</div>
				<div class="col-12 col-md-6">
					<div class="small text-muted">สถานะ / ที่อยู่หนังสือปัจจุบัน</div>
					<div class="mt-1">
						<span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25">
							📍 <?= htmlspecialchars($holder_label, ENT_QUOTES, 'UTF-8') ?>
						</span>
					</div>
				</div>
			</div>

			<?php if (!empty($arr['lab']['full_text']) || !empty($arr['lab']['full_texts']) || !empty($arr['lab']['full_textu']) || !empty($arr['lab']['full_texto'])): ?>
				<div class="p-3 bg-light rounded-3 border mb-3">
					<div class="small fw-bold text-dark mb-2">📎 รายการเอกสารแนบ</div>
					<div class="d-flex flex-wrap gap-2">
						<?php if (!empty($arr['lab']['full_text'])): ?>
							<a href="data/lab/<?= htmlspecialchars((string)$arr['lab']['full_text'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-outline-danger btn-sm">📄 หนังสือนำ</a>
						<?php endif; ?>
						<?php if (!empty($arr['lab']['full_texts'])): ?>
							<a href="data/lab/<?= htmlspecialchars((string)$arr['lab']['full_texts'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-outline-secondary btn-sm">📎 สิ่งที่ส่งมาด้วย 1</a>
						<?php endif; ?>
						<?php if (!empty($arr['lab']['full_textu'])): ?>
							<a href="data/lab/<?= htmlspecialchars((string)$arr['lab']['full_textu'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-outline-secondary btn-sm">📎 สิ่งที่ส่งมาด้วย 2</a>
						<?php endif; ?>
						<?php if (!empty($arr['lab']['full_texto'])): ?>
							<a href="data/lab/<?= htmlspecialchars((string)$arr['lab']['full_texto'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-outline-secondary btn-sm">📎 สิ่งที่ส่งมาด้วย 3</a>
						<?php endif; ?>
					</div>
				</div>
			<?php endif; ?>

			<?php if (!empty($lab_timeline)): ?>
				<div class="border rounded-3 bg-light p-3">
					<div class="d-flex align-items-center justify-content-between mb-2">
						<span class="small fw-bold text-dark">🕒 ประวัติการส่งหนังสือ (เส้นทางเอกสาร)</span>
						<span class="badge bg-white text-secondary border"><?= count($lab_timeline) ?> ขั้นตอน</span>
					</div>
					<div class="d-flex flex-column gap-2">
						<?php foreach ($lab_timeline as $idx => $item):
							$tStr = ($item['time'] > 0 && function_exists('ThaiTimeConvert'))
								? ThaiTimeConvert($item['time'], '', '2')
								: ($item['time'] > 0 ? date('d/m/Y H:i', $item['time']) : '-');
						?>
							<div class="bg-white border rounded-3 p-2 px-3 small">
								<div class="d-flex flex-wrap justify-content-between gap-1 mb-1">
									<span class="badge bg-<?= htmlspecialchars($item['color'], ENT_QUOTES, 'UTF-8') ?> bg-opacity-10 text-<?= htmlspecialchars($item['color'], ENT_QUOTES, 'UTF-8') ?> border border-<?= htmlspecialchars($item['color'], ENT_QUOTES, 'UTF-8') ?> border-opacity-25">
										<?= $item['icon'] ?> <?= htmlspecialchars($item['badge'], ENT_QUOTES, 'UTF-8') ?>
									</span>
									<span class="text-muted">🗓️ <?= htmlspecialchars((string)$tStr, ENT_QUOTES, 'UTF-8') ?></span>
								</div>
								<div class="fw-semibold text-dark"><?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?></div>
								<?php if ($item['actor'] !== ''): ?>
									<div class="text-muted" style="font-size:0.78rem;">ผู้ดำเนินการ: <?= htmlspecialchars($item['actor'], ENT_QUOTES, 'UTF-8') ?></div>
								<?php endif; ?>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endif; ?>
		</div>
	</div>

	<!-- การ์ดส่งต่อหนังสือลับ -->
	<form name="myform" id="mo-lab-sentperson-form" method="post" action="?name=lab&amp;file=sentperson&amp;action=edit&amp;id=<?= $doc_id ?>" onsubmit="return moLabSpValidate();">
		<div class="card border-0 shadow-sm" style="border-radius:14px;overflow:hidden;">
			<div class="card-header bg-white border-bottom py-3 px-3 px-md-4">
				<h6 class="mb-0 fw-bold text-primary">📨 ส่งต่อไปยัง</h6>
			</div>

			<div class="card-body p-3 p-md-4">
				<div class="row g-2">
					<?php foreach ($send_groups as $gk => $g): ?>
						<div class="col-12 col-sm-6 col-md-4">
							<label class="mo-sp-pill" for="sp_chk_<?= $gk ?>">
								<input type="checkbox" class="form-check-input m-0 mo-sp-chk" id="sp_chk_<?= $gk ?>" data-return="<?= !empty($g['is_return']) ? '1' : '0' ?>" onclick="moLabSpSelectGroup(this, '<?= $gk ?>')">
								<span><?= htmlspecialchars($g['title'], ENT_QUOTES, 'UTF-8') ?></span>
							</label>
						</div>
					<?php endforeach; ?>
				</div>

				<?php foreach ($send_groups as $gk => $g): ?>
					<div id="sp_group_<?= $gk ?>" class="mo-sp-box" style="display:none;">
						<?php if (!empty($g['is_return'])): ?>
							<div class="alert alert-danger py-2 px-3 mb-0 small d-flex align-items-center gap-2">
								<input type="radio" class="form-check-input m-0" name="CATEGORY" value="B1" id="sp_cat_return">
								<label for="sp_cat_return" class="mb-0 fw-semibold" style="cursor:pointer;">
									↩️ ยืนยันส่งคืนสารบรรณกลาง (ไม่ใช่หนังสือของกลุ่มนี้)
								</label>
							</div>
						<?php else: ?>
							<div class="small fw-semibold text-primary mb-2">
								<?= !empty($g['is_wg']) ? 'เลือกกลุ่มงานปลายทาง' : ('เลือกรายชื่อผู้รับ (' . htmlspecialchars($g['title'], ENT_QUOTES, 'UTF-8') . ')') ?>
							</div>
							<?php if (empty($g['items'])): ?>
								<div class="text-muted small">ไม่พบรายชื่อในหมวดนี้</div>
							<?php else: ?>
								<div class="row g-2">
									<?php foreach ($g['items'] as $m): ?>
										<div class="col-12 col-md-6">
											<label class="mo-sp-person">
												<input type="radio" class="form-check-input m-0" name="CATEGORY" value="<?= htmlspecialchars($m['value'], ENT_QUOTES, 'UTF-8') ?>" onchange="moLabSpPersonHighlight(this)">
												<span class="d-flex flex-column">
													<span><?= htmlspecialchars($m['label'], ENT_QUOTES, 'UTF-8') ?></span>
													<?php if (!empty($m['sub'])): ?>
														<span class="text-muted" style="font-size:0.76rem;font-weight:400;"><?= htmlspecialchars($m['sub'], ENT_QUOTES, 'UTF-8') ?></span>
													<?php endif; ?>
												</span>
											</label>
										</div>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>

				<div class="row g-2 mt-4 pt-3 border-top">
					<div class="col-6 col-md-auto ms-md-auto">
						<button type="button" class="btn btn-outline-secondary w-100 px-4 py-2 fw-semibold" style="min-height:44px;" onclick="history.back();">
							&larr; ย้อนกลับ
						</button>
					</div>
					<div class="col-6 col-md-auto">
						<button type="submit" id="btn_sp_submit" class="btn btn-primary w-100 px-5 py-2 fw-semibold" style="min-height:44px;">
							💾 บันทึกการส่งต่อ
						</button>
					</div>
				</div>
			</div>
		</div>
	</form>
</div>

<script type="text/javascript">
function moLabSpSelectGroup(chk, num) {
	var all = document.querySelectorAll('.mo-sp-chk');
	for (var i = 0; i < all.length; i++) {
		if (all[i] !== chk) all[i].checked = false;
		var p = all[i].closest('.mo-sp-pill');
		if (!p) continue;
		var isRet = all[i].getAttribute('data-return') === '1';
		p.classList.remove('is-active', 'is-return-active');
		if (all[i].checked) {
			p.classList.add(isRet ? 'is-return-active' : 'is-active');
		}
	}

	var isReturnSelected = chk.checked && chk.getAttribute('data-return') === '1';
	var btn = document.getElementById('btn_sp_submit');
	if (btn) {
		btn.classList.toggle('btn-danger', isReturnSelected);
		btn.classList.toggle('btn-primary', !isReturnSelected);
		btn.textContent = isReturnSelected ? '↩️ ยืนยันส่งคืนสารบรรณกลาง' : '💾 บันทึกการส่งต่อ';
	}

	for (var g = 1; g <= 5; g++) {
		var box = document.getElementById('sp_group_' + g);
		if (!box) continue;
		var show = chk.checked && (String(g) === String(num));
		box.style.display = show ? '' : 'none';
		var radios = box.querySelectorAll('input[type="radio"]');
		if (!show) {
			for (var r = 0; r < radios.length; r++) {
				radios[r].checked = false;
				var it = radios[r].closest('.mo-sp-person');
				if (it) it.classList.remove('is-selected');
			}
		} else if (radios.length === 1) {
			radios[0].checked = true;
			var s = radios[0].closest('.mo-sp-person');
			if (s) s.classList.add('is-selected');
		}
	}
}
function moLabSpPersonHighlight(r) {
	var all = document.querySelectorAll('.mo-sp-person');
	for (var i = 0; i < all.length; i++) all[i].classList.remove('is-selected');
	var it = r.closest('.mo-sp-person');
	if (it && r.checked) it.classList.add('is-selected');
}
function moLabSpValidate() {
	if (!document.querySelector('#mo-lab-sentperson-form input[name="CATEGORY"]:checked')) {
		alert('กรุณาเลือกผู้รับหรือปลายทางที่ต้องการส่งต่อ');
		return false;
	}
	return true;
}
</script>
