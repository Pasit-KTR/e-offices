<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$__u_esc = mysql_real_escape_string((string)($_SESSION['user_user'] ?? ''));
$res_u = $db->select_query("SELECT * FROM `" . TB_user . "` WHERE username='{$__u_esc}' LIMIT 1");
$cur_u = $res_u ? $db->fetch($res_u) : array();
$actor_name = trim((string)($cur_u['category_name'] ?? $_SESSION['user_user'] ?? 'staff'));
$is_car_officer = (intval($cur_u['status'] ?? 0) === 1 && ((string)($cur_u['car'] ?? '') === '13' || (string)($cur_u['work'] ?? '') === '13'));

// ตรวจสอบให้มีคอลัมน์บันทึกเหตุผลการยกเลิกการอนุญาต (additive-only)
foreach (array(
	'cancel_reason' => "VARCHAR(500) NOT NULL DEFAULT ''",
	'cancel_by'     => "VARCHAR(150) NOT NULL DEFAULT ''",
	'cancel_date'   => "DATETIME DEFAULT NULL",
) as $__col => $__def) {
	$__chk = @mysql_query("SHOW COLUMNS FROM `" . TB_CAR . "` LIKE '{$__col}'");
	if (!$__chk || @mysql_num_rows($__chk) === 0) {
		@$db->select_query("ALTER TABLE `" . TB_CAR . "` ADD COLUMN `{$__col}` {$__def}");
	}
}

$today = date('Y-m-d');
$mo_msg = '';
$mo_err = '';

// จัดการยกเลิกการอนุญาต (POST + CSRF + ตรวจวันที่ยังไม่ผ่าน)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && trim((string)($_POST['act'] ?? '')) === 'cancel_approval') {
	if (!mo_form_token_ok('car_tabain_cancel', (string)($_POST['mo_token'] ?? ''))) {
		$mo_err = 'แบบฟอร์มหมดอายุหรือส่งซ้ำ กรุณาลองใหม่อีกครั้ง';
	} else {
		$cid = intval($_POST['car_id'] ?? 0);
		$reason = trim((string)($_POST['cancel_reason'] ?? ''));
		if ($cid <= 0 || $reason === '') {
			$mo_err = 'กรุณาระบุเหตุผลการยกเลิกการอนุญาต';
		} else {
			$q_row = $db->select_query("SELECT id, topic, date1, date2, comment1 FROM `" . TB_CAR . "` WHERE id='{$cid}' LIMIT 1");
			$c_row = $q_row ? $db->fetch($q_row) : null;
			if (!$c_row) {
				$mo_err = 'ไม่พบรายการขอใช้รถยนต์ที่ต้องการยกเลิก';
			} else {
				$d_end = trim((string)($c_row['date2'] ?? ''));
				if ($d_end === '' || $d_end === '0000-00-00') {
					$d_end = trim((string)($c_row['date1'] ?? ''));
				}
				if ($d_end !== '' && $d_end < $today) {
					$mo_err = 'ไม่สามารถยกเลิกการอนุญาตรายการที่วันที่ผ่านมาแล้วได้';
				} elseif (trim((string)($c_row['comment1'] ?? '')) !== 'อนุญาต') {
					$mo_err = 'รายการนี้ไม่ได้อยู่ในสถานะอนุญาตแล้ว';
				} else {
					$ok = $db->update_db(TB_CAR, array(
						'comment1'      => 'ยกเลิกการอนุญาต',
						'cancel_reason' => $reason,
						'cancel_by'     => $actor_name,
						'cancel_date'   => date('Y-m-d H:i:s'),
					), "id='{$cid}'");
					if ($ok) {
						$mo_msg = 'ยกเลิกการอนุญาตใช้รถยนต์เรียบร้อยแล้ว (เหตุผลจะไปแสดงใต้ความเห็นผู้บังคับบัญชาในบันทึก)';
						if (function_exists('mo_sec_audit_log')) {
							mo_sec_audit_log('car_cancel_approval', $actor_name, 'ยกเลิกการอนุญาต car_id=' . $cid . ' reason=' . $reason, 'car_officer');
						}
					} else {
						$mo_err = 'ไม่สามารถบันทึกการยกเลิกการอนุญาตได้';
					}
				}
			}
		}
	}
}

$mo_token = mo_form_token_new('car_tabain_cancel');

$res_years = $db->select_query("SELECT * FROM `" . TB_YEARS_CAT . "` ORDER BY id DESC LIMIT 1");
$arr_years = $res_years ? $db->fetch($res_years) : array();
$cur_year = (string)($arr_years['name'] ?? '');
$cur_year_esc = mysql_real_escape_string($cur_year);

$where_sql = "comment1 IN ('อนุญาต','ยกเลิกการอนุญาต')" . ($cur_year !== '' ? " AND year='{$cur_year_esc}'" : '');
$limit = 20;
$page = max(1, intval($_GET['page'] ?? 1));
$total_rows = intval($db->num_rows(TB_CAR, 'id', $where_sql));
$total_pages = max(1, (int)ceil($total_rows / $limit));
if ($page > $total_pages) $page = $total_pages;
$goto = ($page - 1) * $limit;

$rows = array();
$res_car = $db->select_query(
	"SELECT id, topic, na, date1, date2, tabain, driver, name, comment1, cancel_reason, cancel_by, cancel_date "
	. "FROM `" . TB_CAR . "` "
	. "WHERE {$where_sql} "
	. "ORDER BY id DESC LIMIT {$goto}, {$limit}"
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
?>
<div class="container-xl py-3 px-2 px-md-3">
	<div class="card border shadow-sm overflow-hidden mb-3" style="border-radius:14px;">
		<div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
			<div>
				<h5 class="mb-0 fw-bold text-dark">📚 ทะเบียนจองรถยนต์ที่อนุญาตแล้ว</h5>
				<div class="text-muted small">ปี <?= htmlspecialchars($cur_year !== '' ? $cur_year : '-', ENT_QUOTES, 'UTF-8'); ?> (<?= number_format($total_rows); ?> รายการ) · คลิกที่ชื่อเรื่องเพื่อดูรายละเอียดบันทึก</div>
			</div>
			<a href="?name=car&amp;file=officer_home" class="btn btn-outline-secondary btn-sm">&larr; ศูนย์จัดการยานพาหนะ</a>
		</div>

		<div class="p-3 border-bottom bg-light-subtle">
			<?php
			mo_ui_alert($mo_msg, 'success');
			mo_ui_alert($mo_err, 'danger');
			if (class_exists('Mycalendarp')) {
				$cm = !empty($_GET['month']) ? $_GET['month'] : date('m');
				$cy = !empty($_GET['year']) ? $_GET['year'] : date('Y');
				echo '<div class="text-center mb-2"><span class="fw-bold text-danger">ปฏิทินการใช้รถยนต์ส่วนกลาง</span></div>';
				echo '<div class="overflow-auto">';
				$cal = new Mycalendarp;
				echo $cal->getmonthView($cm, $cy);
				echo '</div>';
			}
			?>
		</div>

		<div class="table-responsive">
			<table class="table table-hover table-striped table-bordered align-middle mb-0 small">
				<thead class="table-success">
					<tr>
						<th class="text-center" style="width:60px;">ที่</th>
						<th style="min-width:220px;">เรื่อง / สถานที่</th>
						<th class="text-center" style="width:165px;">ว/ด/ป</th>
						<th class="text-center" style="width:140px;">เลขทะเบียน</th>
						<th style="width:145px;">คนขับ</th>
						<th style="width:145px;">ผู้ขอใช้</th>
						<th class="text-center" style="width:120px;">ยกเลิกการอนุญาต</th>
					</tr>
				</thead>
				<tbody>
					<?php if (empty($rows)): ?>
						<tr>
							<td colspan="7" class="text-center text-muted py-4">ยังไม่มีรายการจองรถยนต์ที่อนุญาตแล้ว</td>
						</tr>
					<?php else: ?>
						<?php foreach ($rows as $row):
							$cid = intval($row['id'] ?? 0);
							$topic = trim((string)($row['topic'] ?? ''));
							$na = trim((string)($row['na'] ?? ''));
							$d1 = trim((string)($row['date1'] ?? ''));
							$d2 = trim((string)($row['date2'] ?? ''));
							$d_end = ($d2 !== '' && $d2 !== '0000-00-00') ? $d2 : $d1;
							$d_lbl = ($d1 !== '' && $d2 !== '' && $d1 !== $d2)
								? ($fmt_th_date($d1) . ' - ' . $fmt_th_date($d2))
								: $fmt_th_date($d1 !== '' ? $d1 : $d2);
							$st = trim((string)($row['comment1'] ?? ''));
							$is_cancelled = ($st === 'ยกเลิกการอนุญาต');
							$can_cancel = (!$is_cancelled && ($d_end === '' || $d_end >= $today));
						?>
						<tr>
							<td class="text-center fw-semibold"><?= $cid; ?></td>
							<td>
								<a href="popup2.php?name=car&amp;file=readcar&amp;id=<?= $cid; ?>" target="_blank" class="text-decoration-none fw-semibold <?= $is_cancelled ? 'text-muted text-decoration-line-through' : 'text-dark'; ?>">
									<?= htmlspecialchars($topic !== '' ? $topic : '(ไม่ระบุเรื่อง)', ENT_QUOTES, 'UTF-8'); ?>
								</a>
								<?php if ($na !== ''): ?>
									<div class="text-muted" style="font-size:0.78rem;">ณ <?= htmlspecialchars($na, ENT_QUOTES, 'UTF-8'); ?></div>
								<?php endif; ?>
								<?php if ($is_cancelled && trim((string)($row['cancel_reason'] ?? '')) !== ''): ?>
									<div class="text-danger mt-1" style="font-size:0.78rem;">เหตุผลที่ยกเลิก: <?= htmlspecialchars(trim((string)$row['cancel_reason']), ENT_QUOTES, 'UTF-8'); ?></div>
								<?php endif; ?>
							</td>
							<td class="text-center text-nowrap"><?= htmlspecialchars($d_lbl, ENT_QUOTES, 'UTF-8'); ?></td>
							<td class="text-center fw-semibold text-primary"><?= htmlspecialchars(trim((string)($row['tabain'] ?? '-')) ?: '-', ENT_QUOTES, 'UTF-8'); ?></td>
							<td><?= htmlspecialchars(trim((string)($row['driver'] ?? '-')) ?: '-', ENT_QUOTES, 'UTF-8'); ?></td>
							<td><?= htmlspecialchars(trim((string)($row['name'] ?? '-')) ?: '-', ENT_QUOTES, 'UTF-8'); ?></td>
							<td class="text-center">
								<?php if ($is_cancelled): ?>
									<span class="badge rounded-pill text-bg-danger">ยกเลิกแล้ว</span>
								<?php elseif ($can_cancel): ?>
									<button type="button"
											class="btn btn-outline-danger btn-sm py-1 px-2"
											title="ยกเลิกการอนุญาต"
											onclick="moOpenCarCancelModal(<?= $cid; ?>, <?= htmlspecialchars(json_encode($topic !== '' ? $topic : 'รายการ #' . $cid, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>)">
										<svg width="15" height="15" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" style="vertical-align:-2px;">
											<path d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14m0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16"/>
											<path d="M4.646 4.646a.5.5 0 0 1 .708 0L8 7.293l2.646-2.647a.5.5 0 0 1 .708.708L8.707 8l2.647 2.646a.5.5 0 0 1-.708.708L8 8.707l-2.646 2.647a.5.5 0 0 1-.708-.708L7.293 8 4.646 5.354a.5.5 0 0 1 0-.708"/>
										</svg>
									</button>
								<?php else: ?>
									<span class="text-muted" title="ไม่สามารถยกเลิกรายการที่ผ่านมาแล้ว">—</span>
								<?php endif; ?>
							</td>
						</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>

		<?php if ($total_pages > 1): ?>
		<div class="card-footer bg-white border-top py-2 px-3">
			<?php mo_ui_pagination($page, $total_pages, '?name=car&file=tabaincar&op=car_read'); ?>
		</div>
		<?php endif; ?>
	</div>
</div>

<!-- Modal ยกเลิกการอนุญาต -->
<div class="modal fade" id="moCarCancelModal" tabindex="-1" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered">
		<div class="modal-content border-0 shadow" style="border-radius:14px;">
			<form method="post" action="?name=car&amp;file=tabaincar&amp;op=car_read">
				<input type="hidden" name="mo_token" value="<?= htmlspecialchars($mo_token, ENT_QUOTES, 'UTF-8'); ?>">
				<input type="hidden" name="act" value="cancel_approval">
				<input type="hidden" name="car_id" id="mo-cancel-car-id" value="">
				<div class="modal-header border-bottom">
					<h6 class="modal-title fw-bold text-danger mb-0">ยกเลิกการอนุญาตใช้รถยนต์</h6>
					<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
				</div>
				<div class="modal-body">
					<div class="small text-muted mb-2">เรื่อง: <strong class="text-dark" id="mo-cancel-car-topic">-</strong></div>
					<label for="mo-cancel-reason" class="form-label small fw-semibold">เหตุผลการยกเลิกการอนุญาต (เจ้าหน้าที่ควบคุมยานพาหนะ)</label>
					<textarea id="mo-cancel-reason" name="cancel_reason" class="form-control" rows="3" required placeholder="ระบุเหตุผลที่ยกเลิกการอนุญาต เช่น ยกเลิกภารกิจ / เปลี่ยนแปลงกำหนดการ..."></textarea>
					<div class="form-text">ข้อความนี้จะนำไปแสดงบนบันทึก ใต้ความเห็นผู้บังคับบัญชา</div>
				</div>
				<div class="modal-footer border-top">
					<button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">ปิด</button>
					<button type="submit" class="btn btn-danger btn-sm fw-semibold">ยืนยันยกเลิกการอนุญาต</button>
				</div>
			</form>
		</div>
	</div>
</div>

<script>
function moOpenCarCancelModal(id, topic) {
	document.getElementById('mo-cancel-car-id').value = id;
	document.getElementById('mo-cancel-car-topic').textContent = topic;
	document.getElementById('mo-cancel-reason').value = '';
	var el = document.getElementById('moCarCancelModal');
	if (window.bootstrap && bootstrap.Modal) {
		bootstrap.Modal.getOrCreateInstance(el).show();
	}
}
</script>