<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$__u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
$res['user'] = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$__u_esc}' LIMIT 1");
$cur_u = $db->fetch($res['user']);
$uid = intval($cur_u['id'] ?? 0);
$user_name = trim((string)($cur_u['category_name'] ?? ''));
$user_posit = trim((string)($cur_u['posit'] ?? ''));

$res['yearla'] = $db->select_query("SELECT * FROM " . TB_YEARLA_CAT . " ORDER BY id ASC LIMIT 1");
$yl_row = $db->fetch($res['yearla']);
$yearla = trim((string)($yl_row['name'] ?? ''));
$yl_esc = mysql_real_escape_string($yearla);

// สถิติการลา 4 ประเภท (ลาป่วย, ลากิจส่วนตัว, ลาคลอดบุตร, ลาพักผ่อน) เฉพาะที่อนุญาตแล้ว
$poi = 0; $sumpoi = 0.0;
$kit = 0; $sumkit = 0.0;
$klod = 0; $sumklod = 0.0;
$rest = 0; $sumrest = 0.0;
$rest_remain = 0.0;

if ($uid > 0) {
	$q_stat = mysql_query(
		"SELECT "
		. "SUM(la='ป่วย') AS poi, "
		. "SUM(CASE WHEN la='ป่วย' THEN numpoi ELSE 0 END) AS sumpoi, "
		. "SUM(la='กิจส่วนตัว' AND numpoi>0) AS kit, "
		. "SUM(CASE WHEN la='กิจส่วนตัว' THEN numpoi ELSE 0 END) AS sumkit, "
		. "SUM(la='คลอดบุตร') AS klod, "
		. "SUM(CASE WHEN la='คลอดบุตร' THEN numpoi ELSE 0 END) AS sumklod, "
		. "SUM(la='พักผ่อน' AND numpoi>0) AS rest, "
		. "SUM(CASE WHEN la='พักผ่อน' THEN numpoi ELSE 0 END) AS sumrest "
		. "FROM " . TB_TKK6 . " "
		. "WHERE cat='{$uid}' AND yearla='{$yl_esc}' AND comment1='อนุญาต'"
	);
	if ($q_stat && ($st = mysql_fetch_assoc($q_stat))) {
		$poi     = intval($st['poi'] ?? 0);
		$sumpoi  = (float)($st['sumpoi'] ?? 0);
		$kit     = intval($st['kit'] ?? 0);
		$sumkit  = (float)($st['sumkit'] ?? 0);
		$klod    = intval($st['klod'] ?? 0);
		$sumklod = (float)($st['sumklod'] ?? 0);
		$rest    = intval($st['rest'] ?? 0);
		$sumrest = (float)($st['sumrest'] ?? 0);
	}

	$q_cat = $db->select_query("SELECT cumulative, claim FROM " . TB_TKK6_CAT . " WHERE cat='{$uid}' AND yearla='{$yl_esc}' LIMIT 1");
	$cat_row = $q_cat ? $db->fetch($q_cat) : false;
	$rest_remain = (float)($cat_row['cumulative'] ?? 0) + (float)($cat_row['claim'] ?? 0) - $sumrest;
}

// ทะเบียนบันทึกการลา (ยุบจาก indexsent.php มาแสดงต่อใต้สถิติการลา)
$where_sql = "cat='{$uid}' AND yearla='{$yl_esc}'";
$limit = 10;
$SUMPAGE = $uid > 0 ? intval($db->num_rows(TB_TKK6, "id", $where_sql)) : 0;
$page = max(1, intval($_GET['page'] ?? 1));
$totalpage = $SUMPAGE > 0 ? (int)ceil($SUMPAGE / $limit) : 1;
if ($page > $totalpage) $page = $totalpage;
$goto = ($page - 1) * $limit;

$rows = array();
if ($uid > 0) {
	$res['tkk6'] = $db->select_query("SELECT * FROM " . TB_TKK6 . " WHERE {$where_sql} ORDER BY id DESC LIMIT {$goto}, {$limit}");
	while ($res['tkk6'] && ($r = $db->fetch($res['tkk6']))) {
		$c1 = (string)($r['comment1'] ?? '');
		if ($c1 === '') {
			$st_txt = 'ดำเนินการต่อไม่ได้'; $st_cls = 'text-bg-danger';
		} elseif ($c1 === '1' || $c1 === '2') {
			$st_txt = 'เสนอแฟ้มลา'; $st_cls = 'text-bg-info text-dark';
		} elseif ($c1 === '3' || $c1 === '4') {
			$is_sd_me = function_exists('mo_is_school_director_user')
				? mo_is_school_director_user($cur_u)
				: (intval($cur_u['status'] ?? 0) === 4 || (string)($cur_u['level'] ?? '') === '3');
			$st_txt = $is_sd_me ? 'จนท.วันลา (ผอ.สถานศึกษา)' : 'เจ้าหน้าที่วันลา';
			$st_cls = 'text-bg-info text-dark';
		} elseif ($c1 === '5' || $c1 === '6') {
			$st_txt = 'เสนอผู้อำนวยการกลุ่ม'; $st_cls = 'text-bg-primary';
		} elseif ($c1 === '7' || $c1 === '8') {
			$st_txt = 'เสนอรองผู้อำนวยการ'; $st_cls = 'text-bg-primary';
		} elseif ($c1 === '9' || $c1 === '10') {
			$st_txt = 'เสนอผู้บริหาร'; $st_cls = 'text-bg-primary';
		} elseif ($c1 === 'อนุญาต') {
			$st_txt = 'อนุญาต'; $st_cls = 'text-bg-success';
		} elseif ($c1 === 'ไม่อนุญาต') {
			$st_txt = 'ไม่อนุญาต'; $st_cls = 'text-bg-danger';
		} elseif ($c1 === 'ส่งคืน') {
			$st_txt = 'แก้ไข'; $st_cls = 'text-bg-warning text-dark';
		} else {
			$st_txt = $c1; $st_cls = 'text-bg-secondary';
		}

		$can_cancel = in_array($c1, array('', '1', '2', '3', '4', '5', '6', '7', '8', '9', '10'), true);
		$la_type = (string)($r['la'] ?? '');
		$rid = intval($r['id']);
		$view_file = ($la_type === 'พักผ่อน') ? 'readtkk6' : 'readtkk6_1';
		$view_js = "javascript:NewWindow('popup2.php?name=tkk6&file={$view_file}&id={$rid}','acepopup','1024','720','center','front');";

		$rows[] = array(
			'id'         => $rid,
			'name'       => (string)($r['name'] ?? ''),
			'la'         => $la_type,
			'date1'      => !empty($r['date1']) ? thai_date_fullmonth(strtotime($r['date1'])) : '-',
			'date2'      => !empty($r['date2']) ? thai_date_fullmonth(strtotime($r['date2'])) : '-',
			'post_date'  => (string)($r['post_date'] ?? ''),
			'edit'       => !empty($r['edit']),
			'st_txt'     => $st_txt,
			'st_cls'     => $st_cls,
			'can_cancel' => $can_cancel,
			'view_js'    => $view_js,
		);
	}
}
$db->closedb();
$base_url = '?name=tkk6&amp;file=myla2&amp;category=' . $uid;
?>
<div class="container-fluid px-0">
	<!-- ส่วนที่ 1: สถิติการลา 4 ประเภท -->
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">📊 ทะเบียนสถิติการลา</h4>
			<div class="text-muted small">
				<?= htmlspecialchars($user_name, ENT_QUOTES, 'UTF-8') ?><?= $yearla !== '' ? ' · ปีงบประมาณ ' . htmlspecialchars($yearla, ENT_QUOTES, 'UTF-8') : '' ?>
			</div>
		</div>
		<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
	</div>

	<div class="card border-0 shadow-sm mb-4" style="border-radius:14px;overflow:hidden;">
		<div class="table-responsive">
			<table class="table table-bordered align-middle mb-0 small text-center">
				<thead class="table-primary">
					<tr>
						<th rowspan="2" class="align-middle" style="width:46px;">ที่</th>
						<th rowspan="2" class="align-middle text-start">ชื่อ - นามสกุล</th>
						<th rowspan="2" class="align-middle text-start">ตำแหน่ง</th>
						<th colspan="2">ลาป่วย</th>
						<th colspan="2">ลากิจ</th>
						<th colspan="2">ลาคลอด</th>
						<th colspan="3">ลาพักผ่อน</th>
					</tr>
					<tr>
						<th style="width:52px;">ครั้ง</th>
						<th style="width:52px;">วัน</th>
						<th style="width:52px;">ครั้ง</th>
						<th style="width:52px;">วัน</th>
						<th style="width:52px;">ครั้ง</th>
						<th style="width:52px;">วัน</th>
						<th style="width:52px;">ครั้ง</th>
						<th style="width:52px;">วัน</th>
						<th style="width:66px;">คงเหลือ</th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<td>1</td>
						<td class="text-start fw-semibold">
							<a href="?name=tkk6&amp;file=checkone&amp;op=tkk6_read&amp;category=<?= $uid ?>" class="text-decoration-none">
								<?= htmlspecialchars($user_name, ENT_QUOTES, 'UTF-8') ?>
							</a>
						</td>
						<td class="text-start"><?= htmlspecialchars($user_posit, ENT_QUOTES, 'UTF-8') ?></td>
						<td class="text-danger fw-semibold"><?= number_format($poi) ?></td>
						<td class="text-primary fw-semibold"><?= round($sumpoi, 1) ?></td>
						<td class="text-danger fw-semibold"><?= number_format($kit) ?></td>
						<td class="text-primary fw-semibold"><?= round($sumkit, 1) ?></td>
						<td class="text-danger fw-semibold"><?= number_format($klod) ?></td>
						<td class="text-primary fw-semibold"><?= round($sumklod, 1) ?></td>
						<td class="text-danger fw-semibold"><?= number_format($rest) ?></td>
						<td class="text-primary fw-semibold"><?= round($sumrest, 1) ?></td>
						<td class="text-success fw-bold"><?= round($rest_remain, 1) ?></td>
					</tr>
				</tbody>
			</table>
		</div>
	</div>

	<!-- ส่วนที่ 2: ทะเบียนบันทึกการลา -->
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h5 class="mb-0 fw-bold text-dark">
				📝 ทะเบียนบันทึกการลา
				<span class="badge rounded-pill text-bg-primary align-middle ms-1"><?= number_format($SUMPAGE) ?></span>
			</h5>
			<div class="text-muted small">คลิกที่ประเภทการลาเพื่อเปิดดูใบลา<?= $yearla !== '' ? ' · ปีงบประมาณ ' . htmlspecialchars($yearla, ENT_QUOTES, 'UTF-8') : '' ?></div>
		</div>
		<?php if (!function_exists('mo_is_saraban_open') || mo_is_saraban_open()): ?>
			<a href="?name=tkk6&amp;file=from&amp;op=tkk6_add" class="btn btn-outline-primary btn-sm fw-semibold">
				+ เขียนขออนุญาตลา
			</a>
		<?php endif; ?>
	</div>

	<?php if (empty($rows)): ?>
		<div class="card border-0 shadow-sm">
			<div class="card-body text-center text-muted py-4">ยังไม่มีรายการขออนุญาตลาในปีงบประมาณนี้</div>
		</div>
	<?php else: ?>
		<!-- มุมมองเดสก์ท็อป (≥ 992px) -->
		<div class="card border-0 shadow-sm d-none d-lg-block" style="border-radius:14px;overflow:hidden;">
			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0">
					<thead class="table-light border-bottom">
						<tr class="text-secondary small">
							<th class="text-center" style="width:54px;">ที่</th>
							<th>เจ้าของเรื่อง</th>
							<th style="width:150px;">ประเภทการลา</th>
							<th style="width:185px;">ตั้งแต่วันที่</th>
							<th style="width:185px;">ถึงวันที่</th>
							<th class="text-center" style="width:170px;">สถานะ</th>
							<th class="text-center" style="width:95px;">ยกเลิก</th>
						</tr>
					</thead>
					<tbody>
					<?php $no = $goto + 1; foreach ($rows as $r): ?>
						<tr>
							<td class="text-center text-muted small"><?= $no++ ?></td>
							<td class="fw-medium text-dark"><?= htmlspecialchars($r['name'], ENT_QUOTES, 'UTF-8') ?></td>
							<td>
								<a href="<?= $r['view_js'] ?>" class="fw-semibold text-primary text-decoration-underline">
									ลา<?= htmlspecialchars($r['la'], ENT_QUOTES, 'UTF-8') ?>
								</a>
							</td>
							<td class="small"><?= $r['date1'] ?></td>
							<td class="small"><?= $r['date2'] ?></td>
							<td class="text-center">
								<span class="badge rounded-pill <?= $r['st_cls'] ?> px-2 py-1 fw-normal"><?= htmlspecialchars($r['st_txt'], ENT_QUOTES, 'UTF-8') ?></span>
								<?php if ($r['edit']): ?>
									<div class="mt-1">
										<a href="?name=tkk6&amp;file=sent&amp;op=tkk6_edit&amp;id=<?= $r['id'] ?>" class="btn btn-outline-primary btn-sm py-0 px-2">เสนอแฟ้ม</a>
									</div>
								<?php endif; ?>
							</td>
							<td class="text-center">
								<?php if ($r['can_cancel'] && !empty($_SESSION['user_user'])): ?>
									<a href="javascript:Confirm('?name=tkk6&file=index2&op=tkk6_del&id=<?= $r['id'] ?>&prefix=<?= urlencode($r['post_date']) ?>','ยกเลิกวันลาครั้งนี้ทั้งหมด?');" class="btn btn-outline-danger btn-sm py-0 px-2 d-inline-flex align-items-center gap-1" title="ยกเลิกวันลา">
										<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
										<span>ยกเลิก</span>
									</a>
								<?php else: ?>
									<span class="text-muted small">-</span>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<!-- มุมมองมือถือ & แท็บเล็ต (< 992px) -->
		<div class="d-lg-none">
			<?php foreach ($rows as $r): ?>
				<div class="card border-0 shadow-sm mb-3 rounded-3 mo-mobile-card">
					<div class="card-body p-3">
						<div class="d-flex align-items-center justify-content-between gap-2 mb-2">
							<a href="<?= $r['view_js'] ?>" class="fw-bold text-primary text-decoration-underline fs-6">
								ลา<?= htmlspecialchars($r['la'], ENT_QUOTES, 'UTF-8') ?>
							</a>
							<span class="badge rounded-pill <?= $r['st_cls'] ?> px-2 py-1 fw-normal"><?= htmlspecialchars($r['st_txt'], ENT_QUOTES, 'UTF-8') ?></span>
						</div>
						<div class="small text-dark mb-1"><?= htmlspecialchars($r['name'], ENT_QUOTES, 'UTF-8') ?></div>
						<div class="small text-muted mb-2">
							📅 <?= $r['date1'] ?> &ndash; <?= $r['date2'] ?>
						</div>
						<?php if ($r['edit'] || ($r['can_cancel'] && !empty($_SESSION['user_user']))): ?>
							<div class="row g-2 pt-2 border-top mo-mobile-actions">
								<?php if ($r['edit']): ?>
									<div class="<?= $r['can_cancel'] ? 'col-6' : 'col-12' ?>">
										<a href="?name=tkk6&amp;file=sent&amp;op=tkk6_edit&amp;id=<?= $r['id'] ?>" class="btn btn-outline-primary w-100 py-2 fw-semibold">เสนอแฟ้ม</a>
									</div>
								<?php endif; ?>
								<?php if ($r['can_cancel'] && !empty($_SESSION['user_user'])): ?>
									<div class="<?= $r['edit'] ? 'col-6' : 'col-12' ?>">
										<a href="javascript:Confirm('?name=tkk6&file=index2&op=tkk6_del&id=<?= $r['id'] ?>&prefix=<?= urlencode($r['post_date']) ?>','ยกเลิกวันลาครั้งนี้ทั้งหมด?');" class="btn btn-outline-danger w-100 py-2 fw-semibold">ยกเลิกวันลา</a>
									</div>
								<?php endif; ?>
							</div>
						<?php endif; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>

		<?php if ($totalpage > 1): ?>
			<nav class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3">
				<div class="text-muted small">หน้า <?= $page ?> / <?= $totalpage ?> (ทั้งหมด <?= number_format($SUMPAGE) ?> รายการ)</div>
				<ul class="pagination pagination-sm mb-0">
					<li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="<?= $base_url ?>&amp;page=<?= max(1, $page - 1) ?>">ก่อนหน้า</a></li>
					<?php for ($p = max(1, $page - 2); $p <= min($totalpage, $page + 2); $p++): ?>
						<li class="page-item <?= $p === $page ? 'active' : '' ?>"><a class="page-link" href="<?= $base_url ?>&amp;page=<?= $p ?>"><?= $p ?></a></li>
					<?php endfor; ?>
					<li class="page-item <?= $page >= $totalpage ? 'disabled' : '' ?>"><a class="page-link" href="<?= $base_url ?>&amp;page=<?= min($totalpage, $page + 1) ?>">ถัดไป</a></li>
				</ul>
			</nav>
		<?php endif; ?>
	<?php endif; ?>
</div>
