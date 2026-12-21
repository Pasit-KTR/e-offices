<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);

$f_date = trim((string)($_GET['date'] ?? ''));
if ($f_date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $f_date)) {
	$f_date = '';
}
$f_status = trim((string)($_GET['status'] ?? ''));
if (!in_array($f_status, array('', 'approved', 'pending', 'rejected'), true)) {
	$f_status = '';
}
$f_q = trim((string)($_GET['q'] ?? ''));

$where_parts = array('1=1');
if ($f_date !== '') {
	$d_esc = mysql_real_escape_string($f_date);
	$where_parts[] = "(date1 <= '{$d_esc}' AND date2 >= '{$d_esc}')";
}
if ($f_status === 'approved') {
	$where_parts[] = "comment1='อนุญาต'";
} elseif ($f_status === 'rejected') {
	$where_parts[] = "comment1 IN ('ไม่อนุญาต','ยกเลิก')";
} elseif ($f_status === 'pending') {
	$where_parts[] = "comment1 NOT IN ('อนุญาต','ไม่อนุญาต','ยกเลิก')";
}
if ($f_q !== '') {
	$q_esc = mysql_real_escape_string($f_q);
	$where_parts[] = "(topic LIKE '%{$q_esc}%' OR na LIKE '%{$q_esc}%' OR tabain LIKE '%{$q_esc}%' OR driver LIKE '%{$q_esc}%' OR name LIKE '%{$q_esc}%')";
}
$where_sql = implode(' AND ', $where_parts);

$limit = 20;
$page  = max(1, intval($_GET['page'] ?? 1));
$total_rows = intval($db->num_rows(TB_CAR, 'id', $where_sql));
$total_pages = max(1, (int)ceil($total_rows / $limit));
if ($page > $total_pages) {
	$page = $total_pages;
}
$goto = ($page - 1) * $limit;

$rows = array();
$res_car = $db->select_query(
	"SELECT id, topic, na, date1, time1, date2, time2, tabain, driver, name, comment1, post_date "
	. "FROM `" . TB_CAR . "` "
	. "WHERE {$where_sql} "
	. "ORDER BY date1 DESC, id DESC "
	. "LIMIT {$goto}, {$limit}"
);
while ($res_car && ($r = $db->fetch($res_car))) {
	$rows[] = $r;
}
$db->closedb();

$th_m_short = array(1=>'ม.ค.',2=>'ก.พ.',3=>'มี.ค.',4=>'เม.ย.',5=>'พ.ค.',6=>'มิ.ย.',7=>'ก.ค.',8=>'ส.ค.',9=>'ก.ย.',10=>'ต.ค.',11=>'พ.ย.',12=>'ธ.ค.');
$fmt_th_date = function($d) use ($th_m_short) {
	$d = trim((string)$d);
	$ts = ($d !== '' && $d !== '0000-00-00') ? strtotime($d) : false;
	if (!$ts) return '-';
	return intval(date('j', $ts)) . ' ' . $th_m_short[intval(date('n', $ts))] . ' ' . (intval(date('Y', $ts)) + 543);
};

$fmt_status = function($raw) {
	$s = trim((string)$raw);
	if ($s === 'อนุญาต') {
		return array('label' => 'อนุญาต', 'class' => 'text-bg-success');
	}
	if ($s === 'ไม่อนุญาต') {
		return array('label' => 'ไม่อนุญาต', 'class' => 'text-bg-danger');
	}
	if ($s === 'ยกเลิก') {
		return array('label' => 'ยกเลิก', 'class' => 'text-bg-danger');
	}
	if ($s === 'ส่งคืน') {
		return array('label' => 'ส่งคืน', 'class' => 'text-bg-secondary');
	}
	if ($s === 'B') {
		return array('label' => 'เสนอ ผอ.กลุ่ม', 'class' => 'text-bg-warning text-dark');
	}
	if ($s === 'A' || $s === '') {
		return array('label' => 'รออนุมัติ', 'class' => 'text-bg-warning text-dark');
	}
	return array('label' => 'รออนุมัติ', 'class' => 'text-bg-warning text-dark');
};
?>
<div class="container-xl py-3 px-2 px-md-3">
	<div class="card border shadow-sm overflow-hidden" style="border-radius:14px;">
		<div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
			<div>
				<h5 class="mb-0 fw-bold text-dark">🚗 รายการขอใช้รถยนต์ส่วนกลาง</h5>
				<div class="text-muted small">แสดงรายการทั้งหมดทั้งที่ได้รับอนุญาตและรออนุมัติ (<?= number_format($total_rows); ?> รายการ) · คลิกที่ชื่อเรื่องเพื่อดูรายละเอียด</div>
			</div>
			<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
		</div>

		<div class="card-body p-3 border-bottom bg-light-subtle">
			<form method="get" action="index.php" class="row g-2 align-items-end">
				<input type="hidden" name="name" value="car">
				<input type="hidden" name="file" value="office_report">
				<div class="col-12 col-sm-6 col-md-3">
					<label for="f-date" class="form-label small fw-semibold mb-1">กรองตามวันที่ใช้รถ</label>
					<input type="date" id="f-date" name="date" class="form-control form-control-sm" value="<?= htmlspecialchars($f_date, ENT_QUOTES, 'UTF-8'); ?>">
				</div>
				<div class="col-12 col-sm-6 col-md-2">
					<label for="f-status" class="form-label small fw-semibold mb-1">สถานะ</label>
					<select id="f-status" name="status" class="form-select form-select-sm">
						<option value=""<?= $f_status === '' ? ' selected' : ''; ?>>ทั้งหมด</option>
						<option value="approved"<?= $f_status === 'approved' ? ' selected' : ''; ?>>อนุญาต</option>
						<option value="pending"<?= $f_status === 'pending' ? ' selected' : ''; ?>>รออนุมัติ</option>
						<option value="rejected"<?= $f_status === 'rejected' ? ' selected' : ''; ?>>ไม่อนุญาต/ยกเลิก</option>
					</select>
				</div>
				<div class="col-12 col-sm-8 col-md-4">
					<label for="f-q" class="form-label small fw-semibold mb-1">ค้นหา (เรื่อง / สถานที่ / ทะเบียนรถ / คนขับ / ผู้จอง)</label>
					<input type="text" id="f-q" name="q" class="form-control form-control-sm" placeholder="พิมพ์คำค้นหา..." value="<?= htmlspecialchars($f_q, ENT_QUOTES, 'UTF-8'); ?>">
				</div>
				<div class="col-12 col-sm-4 col-md-3 d-flex gap-2">
					<button type="submit" class="btn btn-primary btn-sm px-3 fw-semibold">🔍 ค้นหา</button>
					<?php if ($f_date !== '' || $f_status !== '' || $f_q !== ''): ?>
						<a href="?name=car&amp;file=office_report" class="btn btn-outline-secondary btn-sm">ล้างตัวกรอง</a>
					<?php endif; ?>
				</div>
			</form>
		</div>

		<div class="table-responsive">
			<table class="table table-hover table-striped table-bordered align-middle mb-0 small">
				<thead class="table-primary">
					<tr>
						<th class="text-center" style="width:140px;">วัน เดือน ปี</th>
						<th class="text-center" style="width:115px;">เวลา</th>
						<th class="text-center" style="width:155px;">เลขทะเบียนรถ</th>
						<th style="width:160px;">พนักงานขับรถ</th>
						<th style="min-width:220px;">เรื่อง / สถานที่</th>
						<th style="width:160px;">ผู้จองรถ</th>
						<th class="text-center" style="width:115px;">สถานะ</th>
					</tr>
				</thead>
				<tbody>
					<?php if (empty($rows)): ?>
						<tr>
							<td colspan="7" class="text-center text-muted py-4">ยังไม่มีรายการขอใช้รถยนต์</td>
						</tr>
					<?php else: ?>
						<?php foreach ($rows as $row):
							$cid = intval($row['id'] ?? 0);
							$d1 = trim((string)($row['date1'] ?? ''));
							$d2 = trim((string)($row['date2'] ?? ''));
							$d_lbl = ($d1 !== '' && $d2 !== '' && $d1 !== $d2)
								? ($fmt_th_date($d1) . ' - ' . $fmt_th_date($d2))
								: $fmt_th_date($d1 !== '' ? $d1 : $d2);
							$t1 = trim((string)($row['time1'] ?? ''));
							$t2 = trim((string)($row['time2'] ?? ''));
							$t_lbl = ($t1 !== '' && $t2 !== '') ? ($t1 . ' - ' . $t2) : ($t1 !== '' ? $t1 : ($t2 !== '' ? $t2 : '-'));
							$topic = trim((string)($row['topic'] ?? ''));
							$na = trim((string)($row['na'] ?? ''));
							$tabain = trim((string)($row['tabain'] ?? ''));
							$driver = trim((string)($row['driver'] ?? ''));
							$borrower = trim((string)($row['name'] ?? ''));
							$st_info = $fmt_status($row['comment1'] ?? '');
						?>
						<tr>
							<td class="text-center text-nowrap fw-semibold"><?= htmlspecialchars($d_lbl, ENT_QUOTES, 'UTF-8'); ?></td>
							<td class="text-center text-nowrap">
								<span class="badge rounded-pill text-bg-light border text-dark px-2 py-1">🕒 <?= htmlspecialchars($t_lbl, ENT_QUOTES, 'UTF-8'); ?></span>
							</td>
							<td class="text-center fw-semibold text-primary"><?= htmlspecialchars($tabain !== '' ? $tabain : '-', ENT_QUOTES, 'UTF-8'); ?></td>
							<td><?= htmlspecialchars($driver !== '' ? $driver : '-', ENT_QUOTES, 'UTF-8'); ?></td>
							<td>
								<a href="popup2.php?name=car&amp;file=readcar&amp;id=<?= $cid; ?>" target="_blank" class="text-decoration-none fw-semibold text-dark">
									<?= htmlspecialchars($topic !== '' ? $topic : '(ไม่ระบุเรื่อง)', ENT_QUOTES, 'UTF-8'); ?>
								</a>
								<?php if ($na !== ''): ?>
									<div class="text-muted" style="font-size:0.78rem;">ณ <?= htmlspecialchars($na, ENT_QUOTES, 'UTF-8'); ?></div>
								<?php endif; ?>
							</td>
							<td><?= htmlspecialchars($borrower !== '' ? $borrower : '-', ENT_QUOTES, 'UTF-8'); ?></td>
							<td class="text-center text-nowrap">
								<span class="badge rounded-pill <?= $st_info['class']; ?> px-2 py-1"><?= htmlspecialchars($st_info['label'], ENT_QUOTES, 'UTF-8'); ?></span>
							</td>
						</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>

		<?php if ($total_pages > 1):
			$qs = '?name=car&file=office_report'
				. ($f_date !== '' ? '&date=' . urlencode($f_date) : '')
				. ($f_status !== '' ? '&status=' . urlencode($f_status) : '')
				. ($f_q !== '' ? '&q=' . urlencode($f_q) : '');
		?>
		<div class="card-footer bg-white border-top py-2 px-3">
			<?php mo_ui_pagination($page, $total_pages, $qs); ?>
		</div>
		<?php endif; ?>
	</div>
</div>
