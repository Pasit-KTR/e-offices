<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$__u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
$res_u   = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$__u_esc}' LIMIT 1");
$cur_u   = $res_u ? $db->fetch($res_u) : array();
$is_car_officer = (intval($cur_u['status'] ?? 0) === 1 && (intval($cur_u['work'] ?? 0) === 13 || intval($cur_u['car'] ?? 0) === 13));

$f_date = trim((string)($_GET['date'] ?? ''));
if ($f_date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $f_date)) $f_date = '';
$f_q = trim((string)($_GET['q'] ?? ''));

$where_parts = array('1=1');
if ($f_date !== '') {
	$d_esc = mysql_real_escape_string($f_date);
	$where_parts[] = "date_event='{$d_esc}'";
}
if ($f_q !== '') {
	$q_esc = mysql_real_escape_string($f_q);
	$where_parts[] = "(tabain LIKE '%{$q_esc}%' OR work LIKE '%{$q_esc}%' OR detail LIKE '%{$q_esc}%' OR subject LIKE '%{$q_esc}%' OR person LIKE '%{$q_esc}%')";
}
$where_sql = implode(' AND ', $where_parts);

$limit = 20;
$page  = max(1, intval($_GET['page'] ?? 1));
$total_rows = intval($db->num_rows(TB_CALENDARCAR, 'id', $where_sql));
$total_pages = max(1, (int)ceil($total_rows / $limit));
if ($page > $total_pages) $page = $total_pages;
$goto = ($page - 1) * $limit;

$rows = array();
$res_ev = $db->select_query(
	"SELECT id, date_event, timeout, tabain, subject, detail, person, work, post_date "
	. "FROM " . TB_CALENDARCAR . " "
	. "WHERE {$where_sql} "
	. "ORDER BY date_event DESC, timeout ASC, id DESC "
	. "LIMIT {$goto}, {$limit}"
);
while ($res_ev && ($r = $db->fetch($res_ev))) {
	$rows[] = $r;
}
$db->closedb();

$th_m_short = array(1=>'ม.ค.',2=>'ก.พ.',3=>'มี.ค.',4=>'เม.ย.',5=>'พ.ค.',6=>'มิ.ย.',7=>'ก.ค.',8=>'ส.ค.',9=>'ก.ย.',10=>'ต.ค.',11=>'พ.ย.',12=>'ธ.ค.');
?>
<div class="container-xl py-3 px-2 px-md-3">
	<div class="card border shadow-sm overflow-hidden" style="border-radius:14px;">
		<div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
			<div>
				<h5 class="mb-0 fw-bold text-dark">🚗 ตารางการใช้รถยนต์ส่วนกลาง</h5>
				<div class="text-muted small">แสดงรายการเรียงตามวันและเวลา (<?= number_format($total_rows); ?> รายการ)</div>
			</div>
			<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
		</div>

		<div class="card-body p-3 border-bottom bg-light-subtle">
			<form method="get" action="index.php" class="row g-2 align-items-end">
				<input type="hidden" name="name" value="car">
				<input type="hidden" name="file" value="indexcar">
				<div class="col-12 col-sm-4 col-md-3">
					<label for="f-date" class="form-label small fw-semibold mb-1">กรองตามวันที่</label>
					<input type="date" id="f-date" name="date" class="form-control form-control-sm" value="<?= htmlspecialchars($f_date, ENT_QUOTES, 'UTF-8'); ?>">
				</div>
				<div class="col-12 col-sm-5 col-md-5">
					<label for="f-q" class="form-label small fw-semibold mb-1">ค้นหา (ทะเบียนรถ / คนขับ / สถานที่ / ผู้จอง)</label>
					<input type="text" id="f-q" name="q" class="form-control form-control-sm" placeholder="พิมพ์คำค้นหา..." value="<?= htmlspecialchars($f_q, ENT_QUOTES, 'UTF-8'); ?>">
				</div>
				<div class="col-12 col-sm-3 col-md-4 d-flex gap-2">
					<button type="submit" class="btn btn-primary btn-sm px-3 fw-semibold">🔍 ค้นหา</button>
					<?php if ($f_date !== '' || $f_q !== ''): ?>
						<a href="?name=car&amp;file=indexcar" class="btn btn-outline-secondary btn-sm">ล้างตัวกรอง</a>
					<?php endif; ?>
				</div>
			</form>
		</div>

		<div class="table-responsive">
			<table class="table table-hover table-striped table-bordered align-middle mb-0 small">
				<thead class="table-primary">
					<tr>
						<th class="text-center" style="width:125px;">วัน เดือน ปี</th>
						<th class="text-center" style="width:110px;">เวลา</th>
						<th class="text-center" style="width:160px;">เลขทะเบียนรถ</th>
						<th style="width:170px;">พนักงานขับรถ</th>
						<th style="min-width:220px;">สถานที่ / รายละเอียด</th>
						<th style="width:170px;">ผู้จองรถ</th>
						<?php if ($is_car_officer): ?>
							<th class="text-center" style="width:64px;">ลบ</th>
						<?php endif; ?>
					</tr>
				</thead>
				<tbody>
					<?php if (empty($rows)): ?>
						<tr>
							<td colspan="<?= $is_car_officer ? '7' : '6'; ?>" class="text-center text-muted py-4">ยังไม่มีรายการการใช้รถยนต์ส่วนกลาง</td>
						</tr>
					<?php else: ?>
						<?php foreach ($rows as $ev):
							$ev_id = intval($ev['id']);
							$ts = strtotime(trim((string)($ev['date_event'] ?? '')));
							$d_lbl = $ts ? (intval(date('j', $ts)) . ' ' . $th_m_short[intval(date('n', $ts))] . ' ' . (intval(date('Y', $ts)) + 543)) : trim((string)($ev['date_event'] ?? '-'));
							$det = trim(strip_tags((string)($ev['detail'] ?? '')));
							$sub = trim(strip_tags((string)($ev['subject'] ?? '')));
						?>
						<tr>
							<td class="text-center text-nowrap fw-semibold"><?= htmlspecialchars($d_lbl, ENT_QUOTES, 'UTF-8'); ?></td>
							<td class="text-center text-nowrap">
								<span class="badge rounded-pill text-bg-light border text-dark px-2 py-1">🕒 <?= htmlspecialchars(trim((string)($ev['timeout'] ?? '-')), ENT_QUOTES, 'UTF-8'); ?></span>
							</td>
							<td class="text-center fw-semibold text-primary"><?= htmlspecialchars(trim((string)($ev['tabain'] ?? '-')), ENT_QUOTES, 'UTF-8'); ?></td>
							<td><?= htmlspecialchars(trim((string)($ev['work'] ?? '-')), ENT_QUOTES, 'UTF-8'); ?></td>
							<td>
								<div><?= htmlspecialchars($det !== '' ? $det : ($sub !== '' ? $sub : '-'), ENT_QUOTES, 'UTF-8'); ?></div>
								<?php if ($sub !== '' && $det !== '' && $sub !== $det): ?>
									<div class="text-muted" style="font-size:0.78rem;"><?= htmlspecialchars($sub, ENT_QUOTES, 'UTF-8'); ?></div>
								<?php endif; ?>
							</td>
							<td><?= htmlspecialchars(trim((string)($ev['person'] ?? '-')), ENT_QUOTES, 'UTF-8'); ?></td>
							<?php if ($is_car_officer): ?>
								<td class="text-center">
									<a href="?name=car&amp;file=delevent&amp;id=<?= $ev_id; ?>"
									   class="btn btn-outline-danger btn-sm py-0 px-2"
									   onclick="return confirm('คุณมั่นใจในการลบรายการใช้รถยนต์นี้?');">ลบ</a>
								</td>
							<?php endif; ?>
						</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>

		<?php if ($total_pages > 1):
			$qs = '?name=car&file=indexcar' . ($f_date !== '' ? '&date=' . urlencode($f_date) : '') . ($f_q !== '' ? '&q=' . urlencode($f_q) : '');
		?>
		<div class="card-footer bg-white border-top py-2 px-3">
			<?php mo_ui_pagination($page, $total_pages, $qs); ?>
		</div>
		<?php endif; ?>
	</div>
</div>
