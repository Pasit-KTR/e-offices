<?php
mo_require_any_login();
$doc_id = intval($_GET['id'] ?? 0);

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);

// ดึงข้อมูลใบลา
$arr_tkk6 = false;
if ($doc_id > 0) {
	$res_tkk6 = $db->select_query("SELECT * FROM " . TB_TKK6 . " WHERE id='{$doc_id}' LIMIT 1");
	$arr_tkk6 = $res_tkk6 ? $db->fetch($res_tkk6) : false;
}

if (!$arr_tkk6 || empty($arr_tkk6['id'])) {
	$db->closedb();
	echo '<div class="container py-5" style="max-width:640px;"><div class="alert alert-warning text-center shadow-sm">ไม่พบข้อมูลใบลาที่ระบุ</div></div>';
	return;
}

// ดึงข้อมูลผู้ขอลา
$cat_uid = intval($arr_tkk6['cat'] ?? 0);
$arr_applicant = false;
if ($cat_uid > 0) {
	$res_u = $db->select_query("SELECT * FROM " . TB_user . " WHERE id='{$cat_uid}' LIMIT 1");
	$arr_applicant = $res_u ? $db->fetch($res_u) : false;
}

// ปีงบประมาณการลา (ยึดตามใบลาก่อน ถ้าไม่มีจึงดึงจาก TB_YEARLA_CAT)
$yearla = trim((string)($arr_tkk6['yearla'] ?? ''));
if ($yearla === '') {
	$res_yl = $db->select_query("SELECT name FROM " . TB_YEARLA_CAT . " ORDER BY id ASC LIMIT 1");
	$yl_row = $res_yl ? $db->fetch($res_yl) : false;
	$yearla = trim((string)($yl_row['name'] ?? ''));
}

$uid_sql = intval($arr_applicant['id'] ?? $cat_uid);
$yl_esc  = mysql_real_escape_string($yearla);
$la_type = trim((string)($arr_tkk6['la'] ?? ''));
$la_esc  = mysql_real_escape_string($la_type);

// ประวัติการลาประเภทเดียวกันครั้งสุดท้ายก่อนหน้าใบนี้
$last_leave = false;
if ($uid_sql > 0 && $la_esc !== '') {
	$res_last = $db->select_query(
		"SELECT date1, date2, numpoi FROM " . TB_TKK6 .
		" WHERE cat='{$uid_sql}' AND yearla='{$yl_esc}' AND la='{$la_esc}' AND id<'{$doc_id}' ORDER BY id DESC LIMIT 1"
	);
	$last_leave = $res_last ? $db->fetch($res_last) : false;
}

// สถิติการลาในปีงบประมาณนี้ (ลามาแล้วก่อนหน้าใบนี้ vs ลาครั้งนี้)
$sum_before = function ($leave_name) use ($db, $uid_sql, $yl_esc, $doc_id) {
	if ($uid_sql <= 0) return 0.0;
	$ln = mysql_real_escape_string($leave_name);
	$r = $db->select_query(
		"SELECT COALESCE(SUM(numpoi), 0) AS tt FROM " . TB_TKK6 .
		" WHERE cat='{$uid_sql}' AND yearla='{$yl_esc}' AND la='{$ln}' AND id<'{$doc_id}'"
	);
	$row = $r ? $db->fetch($r) : false;
	return round((float)($row['tt'] ?? 0), 1);
};

$cur_days = round((float)($arr_tkk6['numpoi'] ?? 0), 1);
$poi   = $sum_before('ป่วย');
$lapoi = ($la_type === 'ป่วย') ? $cur_days : 0.0;
$kit   = $sum_before('กิจส่วนตัว');
$lakit = ($la_type === 'กิจส่วนตัว') ? $cur_days : 0.0;
$klod  = $sum_before('คลอดบุตร');
$laklod = ($la_type === 'คลอดบุตร') ? $cur_days : 0.0;

// ข้อมูลผู้ตรวจสอบ (laysen2)
$verifier_id = intval($arr_tkk6['laysen2'] ?? 0);
$arr_verifier = false;
if ($verifier_id > 0) {
	$res_v = $db->select_query("SELECT * FROM " . TB_user . " WHERE id='{$verifier_id}' LIMIT 1");
	$arr_verifier = $res_v ? $db->fetch($res_v) : false;
}

// ความเห็นผู้บังคับบัญชาและคำสั่งอนุญาต
$comments = array();
if (!empty($arr_tkk6['enable_comment'])) {
	$res_c = $db->select_query("SELECT * FROM " . TB_TKK6_COMMENT . " WHERE tkk6_id='{$doc_id}' ORDER BY id ASC");
	while ($res_c && ($c_row = $db->fetch($res_c))) {
		$c_uid = intval($c_row['laysen1'] ?? 0);
		$c_user = false;
		if ($c_uid > 0) {
			$res_cu = $db->select_query("SELECT * FROM " . TB_user . " WHERE id='{$c_uid}' LIMIT 1");
			$c_user = $res_cu ? $db->fetch($res_cu) : false;
		}
		$c_row['_actor'] = mo_comment_actor_info('web_tkk6_comment', $c_row, $c_user);
		$comments[] = $c_row;
	}
}
$db->closedb();

$fmt_thai_date = function ($val) {
	$s = trim((string)$val);
	if ($s === '' || $s === '0000-00-00') return '-';
	$ts = strtotime($s);
	if ($ts === false) return '-';
	return thainumDigit((string)thai_date_fullmonth($ts));
};
$fmt_num = function ($n) {
	$v = round((float)$n, 1);
	$str = ($v == floor($v)) ? (string)intval($v) : (string)$v;
	return thainumDigit($str);
};
$fmt_pos = function ($text) {
	return preg_replace('/&lt;br\s*\/?&gt;/i', '<br>', mo_e((string)$text));
};

if ($la_type === '') {
	$leave_title = 'แบบใบลาป่วย ลาคลอดบุตร ลากิจส่วนตัว';
} elseif (preg_match('/^ลา/u', $la_type)) {
	$leave_title = 'แบบใบ' . $la_type;
} else {
	$leave_title = 'แบบใบลา' . $la_type;
}
?>
<style>
@media print {
	body { background: #fff !important; }
	.mo-no-print { display: none !important; }
	.mo-leave-paper { box-shadow: none !important; border: none !important; padding: 0 !important; }
	.mo-leave-cols { display: flex !important; flex-wrap: nowrap !important; }
	.mo-leave-col { width: 50% !important; max-width: 50% !important; flex: 0 0 50% !important; }
}
.mo-leave-paper {
	background: #fff;
	font-size: 15px;
	line-height: 1.75;
	color: #111827;
}
.mo-leave-sig {
	max-height: 64px;
	width: auto;
	object-fit: contain;
}
</style>

<div class="container py-3 px-2 px-md-3" style="max-width:920px;">
	<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 mo-no-print">
		<div class="small text-muted">
			เลขที่ใบลา #<?= intval($arr_tkk6['id']); ?>
			<?= $yearla !== '' ? (' · ปีงบประมาณ ' . mo_e($yearla)) : ''; ?>
		</div>
		<div class="d-flex gap-2">
			<button type="button" class="btn btn-primary btn-sm px-3 fw-semibold" onclick="window.print();">🖨️ พิมพ์ใบลา</button>
			<button type="button" class="btn btn-outline-secondary btn-sm px-3" onclick="window.close();">ปิดหน้าต่าง</button>
		</div>
	</div>

	<div class="card shadow-sm border mo-leave-paper p-3 p-md-5">
		<div class="text-center fw-bold fs-5 mb-2"><?= mo_e($leave_title); ?></div>

		<div class="text-end fw-semibold mb-3">
			ที่ <?= mo_e(thainumDigit((string)($arr_tkk6['address'] ?? '-'))); ?>
		</div>

		<div class="row mb-2">
			<div class="col-6 offset-6">
				<strong>วันที่</strong> <?= $fmt_thai_date($arr_tkk6['date'] ?? ''); ?>
			</div>
		</div>

		<div class="mb-1"><strong>เรื่อง</strong> <?= mo_e((string)($arr_tkk6['topic'] ?? '-')); ?></div>
		<div class="mb-3"><strong>เรียน</strong> ผู้อำนวยการ<?= mo_e(WEB_TITLE); ?></div>

		<p class="mb-2" style="text-indent: 3rem;">
			<strong>ข้าพเจ้า</strong> <?= mo_e((string)($arr_tkk6['name'] ?? '-')); ?>
			<strong>ตำแหน่ง</strong> <?= mo_e(trim((string)($arr_tkk6['position'] ?? '') . ' ' . (string)($arr_tkk6['kom'] ?? ''))); ?>
			<strong>สังกัด</strong> <?= mo_e(WEB_TITLE); ?>
			<strong>ขอลา</strong> <?= mo_e($la_type !== '' ? $la_type : '-'); ?>
			<strong>เนื่องจาก</strong> <?= mo_e((string)($arr_tkk6['reason'] ?? '-')); ?>
			<strong>ตั้งแต่วันที่</strong> <?= $fmt_thai_date($arr_tkk6['date1'] ?? ''); ?>
			<strong>ถึงวันที่</strong> <?= $fmt_thai_date($arr_tkk6['date2'] ?? ''); ?>
			<strong>มีกำหนด</strong> <?= $fmt_num($cur_days); ?> <strong>วัน</strong>
		</p>

		<p class="mb-2" style="text-indent: 3rem;">
			<strong>ข้าพเจ้าลา</strong> <?= mo_e($la_type !== '' ? $la_type : '-'); ?>
			<?php if (!empty($last_leave) && !empty($last_leave['numpoi'])): ?>
				<strong>ครั้งสุดท้ายตั้งแต่วันที่</strong> <?= $fmt_thai_date($last_leave['date1'] ?? ''); ?>
				<strong>ถึงวันที่</strong> <?= $fmt_thai_date($last_leave['date2'] ?? ''); ?>
				<strong>มีกำหนด</strong> <?= $fmt_num($last_leave['numpoi']); ?> <strong>วัน</strong>
			<?php else: ?>
				<strong>ครั้งสุดท้ายตั้งแต่วันที่</strong> - <strong>เดือน</strong> - <strong>พ.ศ.</strong> -
				<strong>ถึงวันที่</strong> - <strong>เดือน</strong> - <strong>พ.ศ.</strong> -
				<strong>จำนวน</strong> - <strong>วัน</strong>
			<?php endif; ?>
		</p>

		<p class="mb-4" style="text-indent: 3rem;">
			<strong>ในระหว่างลาติดต่อข้าพเจ้าได้ที่</strong> <?= mo_e(thainumDigit((string)($arr_tkk6['satanti'] ?? '-'))); ?>
			<strong>โทรศัพท์</strong> <?= mo_e(thainumDigit((string)($arr_tkk6['tel'] ?? '-'))); ?>
		</p>

		<div class="row mb-4">
			<div class="col-6 offset-6 text-center">
				<div class="fw-semibold mb-2">ขอแสดงความนับถือ</div>
				<?php if ($cat_uid > 0 && is_file('laysen/' . $cat_uid . '.jpg')): ?>
					<div class="mb-1"><img src="laysen/<?= $cat_uid; ?>.jpg" alt="" class="mo-leave-sig"></div>
				<?php endif; ?>
				<div>(<?= mo_e((string)($arr_tkk6['name'] ?? '-')); ?>)</div>
				<?php if (!empty($arr_applicant['posit'])): ?>
					<div><?= mo_e((string)$arr_applicant['posit']); ?><?php
						if ($arr_applicant && ((string)($arr_applicant['level'] ?? '') === '3' || (string)($arr_applicant['work'] ?? '') === '3') && !empty($arr_applicant['school'])) {
							echo ' ' . mo_e((string)$arr_applicant['school']);
						}
					?></div>
				<?php endif; ?>
			</div>
		</div>

		<?php if (!empty($arr_tkk6['full_text'])): ?>
			<div class="mb-4 mo-no-print">
				<span class="fw-bold text-danger">เอกสารแนบ:</span>
				<a href="data/tkk6/<?= mo_e((string)$arr_tkk6['full_text']); ?>" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm ms-1">📎 ไฟล์ที่ 1</a>
			</div>
		<?php endif; ?>

		<div class="row g-3 pt-3 border-top mo-leave-cols">
			<!-- คอลัมน์ซ้าย: สถิติการลา + ผู้ตรวจสอบ -->
			<div class="col-6 mo-leave-col">
				<div class="fw-bold text-start mb-2">สถิติการลาในปีงบประมาณนี้</div>
				<div class="table-responsive mb-3">
					<table class="table table-bordered table-sm align-middle text-center mb-0 w-100" style="border-color:#333; font-size:13px;">
						<thead class="table-light">
							<tr>
								<th class="text-start">ประเภทการลา</th>
								<th>ลามาแล้ว<br><small class="fw-normal">(วันทำการ)</small></th>
								<th>ลาครั้งนี้<br><small class="fw-normal">(วันทำการ)</small></th>
								<th>รวมเป็น<br><small class="fw-normal">(วันทำการ)</small></th>
							</tr>
						</thead>
						<tbody>
							<tr style="background:#ffffcc;">
								<td class="text-start fw-semibold">ลาป่วย</td>
								<td class="fw-semibold"><?= $fmt_num($poi); ?></td>
								<td class="fw-semibold"><?= $fmt_num($lapoi); ?></td>
								<td class="fw-semibold"><?= $fmt_num($poi + $lapoi); ?></td>
							</tr>
							<tr style="background:#ccffcc;">
								<td class="text-start fw-semibold">ลากิจส่วนตัว</td>
								<td class="fw-semibold"><?= $fmt_num($kit); ?></td>
								<td class="fw-semibold"><?= $fmt_num($lakit); ?></td>
								<td class="fw-semibold"><?= $fmt_num($kit + $lakit); ?></td>
							</tr>
							<tr style="background:#ccff99;">
								<td class="text-start fw-semibold">ลาคลอดบุตร</td>
								<td class="fw-semibold"><?= $fmt_num($klod); ?></td>
								<td class="fw-semibold"><?= $fmt_num($laklod); ?></td>
								<td class="fw-semibold"><?= $fmt_num($klod + $laklod); ?></td>
							</tr>
						</tbody>
					</table>
				</div>

				<div class="mt-3 text-center">
					<div class="d-inline-block text-center">
						<?php if ($verifier_id > 0 && is_file('laysen/' . $verifier_id . '.jpg')): ?>
							<div class="mb-1"><img src="laysen/<?= $verifier_id; ?>.jpg" alt="" class="mo-leave-sig"></div>
						<?php endif; ?>
						<div class="text-nowrap">ลงชื่อ .......................... ผู้ตรวจสอบ</div>
						<?php if ($arr_verifier): ?>
							<div>(<?= mo_e((string)($arr_verifier['category_name'] ?? '')); ?>)</div>
							<?php if (!empty($arr_verifier['posit'])): ?>
								<div><?= mo_e((string)$arr_verifier['posit']); ?></div>
							<?php endif; ?>
						<?php endif; ?>
					</div>
				</div>
			</div>

			<!-- คอลัมน์ขวา: ความเห็นผู้บังคับบัญชา -->
			<div class="col-6 mo-leave-col">
				<div class="fw-bold mb-2">ความเห็นผู้บังคับบัญชา</div>
				<?php if (empty($comments)): ?>
					<div class="text-muted small fst-italic">ยังไม่มีความเห็นผู้บังคับบัญชา</div>
				<?php else: ?>
					<div class="d-flex flex-column gap-3">
					<?php foreach ($comments as $cmt):
						$c_status = trim((string)($cmt['comment1'] ?? ''));
						$actor    = $cmt['_actor'];
						$c_work   = trim((string)($cmt['work'] ?? ''));
						$a_wg     = trim((string)($actor['working'] ?? ''));
					?>
						<div class="border-bottom pb-3 text-center">
							<?php if ($c_status === 'อนุญาต'): ?>
								<div class="text-start fw-bold mb-1">คำสั่ง</div>
							<?php endif; ?>

							<?php if (!empty($cmt['detail'])): ?>
								<div class="fw-semibold mb-1"><?= mo_e((string)$cmt['detail']); ?></div>
							<?php endif; ?>

							<?php if ($c_status === 'อนุญาต'): ?>
								<div class="text-start fw-bold mb-2">
									<img src="images/tick.png" alt="" style="vertical-align:middle;"> <?= mo_e($c_status); ?>
								</div>
							<?php elseif ($c_status === 'ส่งคืน'): ?>
								<div class="fw-bold text-danger mb-1"><?= mo_e($c_status); ?></div>
							<?php endif; ?>

							<?php if (!empty($actor['laysen']) && is_file('laysen/' . $actor['laysen'])): ?>
								<div class="mb-1"><img src="laysen/<?= mo_e($actor['laysen']); ?>" alt="" class="mo-leave-sig"></div>
							<?php endif; ?>

							<?php if ($c_status !== 'ส่งคืน'): ?>
								<?php if (!empty($actor['name'])): ?>
									<div>(<?= mo_e($actor['name']); ?>)</div>
								<?php endif; ?>
								<?php
								if ($c_status === 'อนุญาต') {
									if ($c_work === '1') {
										echo '<div>' . $fmt_pos(WEB_D_DIRECTOR . ' ' . WEB_P_DIRECTOR . WEB_TITLE) . '</div>';
									} elseif ($c_work === '2' && $a_wg === '2') {
										echo '<div>' . $fmt_pos(WEB_D_DIRECTOR . ' ' . WEB_R_DIRECTOR . WEB_TITLE) . '</div>';
									} elseif ($c_work === '2' && $a_wg === '4') {
										echo '<div>' . $fmt_pos(($actor['posit'] ?? '') . ' ' . WEB_R_DIRECTOR . WEB_TITLE) . '</div>';
									} elseif ($c_work === '2' && $a_wg === '12') {
										echo '<div>' . $fmt_pos(($actor['posit'] ?? '') . ($actor['school'] ?? '') . ' ' . WEB_R_DIRECTOR . WEB_TITLE) . '</div>';
									} elseif ($c_work === '3') {
										echo '<div>' . $fmt_pos(($actor['posit'] ?? '') . WEB_TITLE) . '</div>';
									}
								} else {
									if ($c_work === '3') {
										echo '<div>' . mo_e(($actor['posit'] ?? '') . ($actor['school'] ?? '')) . '</div>';
									} elseif (!empty($actor['posit'])) {
										echo '<div>' . mo_e($actor['posit']) . '</div>';
									}
								}
								?>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</div>
</div>
