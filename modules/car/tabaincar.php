<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$__u_esc = mysql_real_escape_string((string)($_SESSION['user_user'] ?? ''));
$res_u = $db->select_query("SELECT * FROM `" . TB_user . "` WHERE username='{$__u_esc}' LIMIT 1");
$cur_u = $res_u ? $db->fetch($res_u) : array();
$actor_name = trim((string)($cur_u['category_name'] ?? $_SESSION['user_user'] ?? 'staff'));
$is_car_officer = (intval($cur_u['status'] ?? 0) === 1 && ((string)($cur_u['car'] ?? '') === '13' || (string)($cur_u['work'] ?? '') === '13'));

require_once dirname(__DIR__, 2) . '/includes/car_swap.in.php';
mo_car_ensure_swap_schema($db);

$today = date('Y-m-d');
$mo_msg = '';
$mo_err = '';

// จัดการสลับรถ/คนขับ และยกเลิกการอนุญาต (POST + CSRF + สิทธิ์เจ้าหน้าที่ยานพาหนะ)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$act = trim((string)($_POST['act'] ?? ''));
	if ($act === 'cancel_approval' || $act === 'swap_car') {
		if (!$is_car_officer) {
			$mo_err = 'เฉพาะเจ้าหน้าที่ยานพาหนะเท่านั้นที่สามารถดำเนินการนี้ได้';
		} elseif (!mo_form_token_ok('car_tabain_cancel', (string)($_POST['mo_token'] ?? ''))) {
			$mo_err = 'แบบฟอร์มหมดอายุหรือส่งซ้ำ กรุณาลองใหม่อีกครั้ง';
		} elseif ($act === 'swap_car') {
			$sw_res = mo_car_handle_swap_post($db, intval($cur_u['id'] ?? 0), $actor_name);
			if ($sw_res['ok']) {
				$mo_msg = $sw_res['msg'];
			} else {
				$mo_err = $sw_res['err'];
			}
		} else {
			$cn_res = mo_car_handle_cancel_post($db, $actor_name);
			if ($cn_res['ok']) {
				$mo_msg = $cn_res['msg'];
			} else {
				$mo_err = $cn_res['err'];
			}
		}
	}
}

$mo_token = mo_form_token_new('car_tabain_cancel');
$__swap_opts = $is_car_officer ? mo_car_active_options($db) : array('cars' => array(), 'drivers' => array());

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
	"SELECT id, topic, na, date1, date2, tabain, driver, orig_tabain, orig_driver, swap_count, last_swap_by, last_swap_at, name, comment1, cancel_reason, cancel_by, cancel_date "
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
						<th class="text-center" style="width:165px;">จัดการ (จนท.ยานพาหนะ)</th>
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
							$can_manage = ($is_car_officer && !$is_cancelled && ($d_end === '' || $d_end >= $today));
							$cur_tb = trim((string)($row['tabain'] ?? ''));
							$cur_drv = trim((string)($row['driver'] ?? ''));
							$orig_tb = trim((string)($row['orig_tabain'] ?? ''));
							$orig_drv = trim((string)($row['orig_driver'] ?? ''));
							$swap_cnt = intval($row['swap_count'] ?? 0);
							$swap_payload = json_encode(array(
								'id' => $cid,
								'topic' => $topic !== '' ? $topic : ('รายการ #' . $cid),
								'tabain' => $cur_tb,
								'driver' => $cur_drv,
								'orig_tabain' => $orig_tb,
								'orig_driver' => $orig_drv,
								'swap_count' => $swap_cnt,
							), JSON_UNESCAPED_UNICODE);
						?>
						<tr>
							<td class="text-center fw-semibold"><?= $cid; ?></td>
							<td>
								<a href="popup2.php?name=car&amp;file=readcar&amp;id=<?= $cid; ?>" target="_blank" class="text-decoration-none fw-semibold <?= $is_cancelled ? 'text-muted text-decoration-line-through' : 'text-dark'; ?>">
									<?= htmlspecialchars($topic !== '' ? $topic : '(ไม่ระบุเรื่อง)', ENT_QUOTES, 'UTF-8'); ?>
								</a>
								<?php if ($swap_cnt > 0): ?>
									<span class="badge text-bg-warning text-dark ms-1">⇄ สลับ<?= $swap_cnt > 1 ? ' ×' . $swap_cnt : ''; ?></span>
								<?php endif; ?>
								<?php if ($na !== ''): ?>
									<div class="text-muted" style="font-size:0.78rem;">ณ <?= htmlspecialchars($na, ENT_QUOTES, 'UTF-8'); ?></div>
								<?php endif; ?>
								<?php if ($is_cancelled && trim((string)($row['cancel_reason'] ?? '')) !== ''): ?>
									<div class="text-danger mt-1" style="font-size:0.78rem;">เหตุผลที่ยกเลิก: <?= htmlspecialchars(trim((string)$row['cancel_reason']), ENT_QUOTES, 'UTF-8'); ?></div>
								<?php endif; ?>
							</td>
							<td class="text-center text-nowrap"><?= htmlspecialchars($d_lbl, ENT_QUOTES, 'UTF-8'); ?></td>
							<td class="text-center fw-semibold text-primary">
								<?= htmlspecialchars($cur_tb !== '' ? $cur_tb : '-', ENT_QUOTES, 'UTF-8'); ?>
								<?php if ($swap_cnt > 0 && $orig_tb !== '' && $orig_tb !== $cur_tb): ?>
									<div class="text-muted fw-normal" style="font-size:0.74rem;">เดิม: <?= htmlspecialchars($orig_tb, ENT_QUOTES, 'UTF-8'); ?></div>
								<?php endif; ?>
							</td>
							<td>
								<?= htmlspecialchars($cur_drv !== '' ? $cur_drv : '-', ENT_QUOTES, 'UTF-8'); ?>
								<?php if ($swap_cnt > 0 && $orig_drv !== '' && $orig_drv !== $cur_drv): ?>
									<div class="text-muted" style="font-size:0.74rem;">เดิม: <?= htmlspecialchars($orig_drv, ENT_QUOTES, 'UTF-8'); ?></div>
								<?php endif; ?>
							</td>
							<td><?= htmlspecialchars(trim((string)($row['name'] ?? '-')) ?: '-', ENT_QUOTES, 'UTF-8'); ?></td>
							<td class="text-center">
								<?php if ($is_cancelled): ?>
									<span class="badge rounded-pill text-bg-danger">ยกเลิกแล้ว</span>
								<?php elseif ($can_manage): ?>
									<div class="d-flex flex-wrap justify-content-center gap-1">
										<button type="button"
												class="btn btn-outline-primary btn-sm py-0 px-2 fw-semibold"
												title="สลับรถ/คนขับ"
												onclick='moOpenCarSwapModal(<?= htmlspecialchars($swap_payload, ENT_QUOTES, "UTF-8"); ?>)'>
											⇄ สลับ
										</button>
										<button type="button"
												class="btn btn-outline-danger btn-sm py-0 px-2"
												title="ยกเลิกการอนุญาต"
												onclick="moOpenCarCancelModal(<?= $cid; ?>, <?= htmlspecialchars(json_encode($topic !== '' ? $topic : 'รายการ #' . $cid, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>)">
											ยกเลิก
										</button>
									</div>
								<?php else: ?>
									<span class="text-muted" title="<?= $is_car_officer ? 'ไม่สามารถแก้ไขรายการที่ผ่านมาแล้ว' : 'เฉพาะเจ้าหน้าที่ยานพาหนะ'; ?>">—</span>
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

<?php
if ($is_car_officer) {
	mo_car_render_swap_modal('?name=car&file=tabaincar&op=car_read', $mo_token, $__swap_opts['cars'], $__swap_opts['drivers']);
	mo_car_render_cancel_modal('?name=car&file=tabaincar&op=car_read', $mo_token);
}
?>