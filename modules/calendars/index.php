<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
require_once("includes/google_calendar.in.php");

$__exec_gcals = mo_gcal_get_executives();
$__force_refresh = !empty($_GET['refresh_gcal']);
$__cur_year  = intval(date('Y'));
$__cur_month = intval(date('n'));
$__thai_months = array(1=>'มกราคม',2=>'กุมภาพันธ์',3=>'มีนาคม',4=>'เมษายน',5=>'พฤษภาคม',6=>'มิถุนายน',7=>'กรกฎาคม',8=>'สิงหาคม',9=>'กันยายน',10=>'ตุลาคม',11=>'พฤศจิกายน',12=>'ธันวาคม');
$__month_label = $__thai_months[$__cur_month] . ' ' . ($__cur_year + 543);
?>
<div class="container-fluid px-0">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-2 border-bottom">
		<div>
			<h5 class="fw-bold text-primary mb-0">📅 E-Note — ปฏิทินการปฏิบัติงานผู้บริหาร</h5>
			<div class="text-muted small">ประจำเดือน<?= htmlspecialchars($__month_label, ENT_QUOTES, 'UTF-8') ?></div>
		</div>
		<a href="?name=calendars&amp;refresh_gcal=1" class="btn btn-sm btn-outline-primary">🔄 รีเฟรชกิจกรรมล่าสุด</a>
	</div>

	<?php if (empty($__exec_gcals)): ?>
		<div class="card border-0 shadow-sm">
			<div class="card-body text-center text-muted py-5 small">
				ยังไม่ได้ตั้งค่า Google Calendar ผู้บริหาร (ตั้งค่าได้ที่เมนูผู้ดูแลระบบ → ตั้งค่า Google Calendar)
			</div>
		</div>
	<?php else: ?>
		<div class="d-flex flex-column gap-4">
			<?php foreach ($__exec_gcals as $__eg):
				$__eg_title = (string)($__eg['title'] ?? '');
				$__eg_events = mo_gcal_get_month_events($__eg['embed_url'], $__cur_year, $__cur_month, $__force_refresh);
			?>
				<div class="card border-0 shadow-sm">
					<div class="card-body p-3 p-md-4">
						<h6 class="fw-bold text-primary text-center mb-3">
							<?= htmlspecialchars($__eg_title, ENT_QUOTES, 'UTF-8') ?>
						</h6>
						<iframe
							src="<?= htmlspecialchars($__eg['embed_url'], ENT_QUOTES, 'UTF-8') ?>"
							class="w-100 rounded border mb-3"
							style="height: <?= intval($__eg['height']) ?>px;"
							frameborder="0"
							scrolling="no"
							loading="lazy"
							referrerpolicy="no-referrer-when-downgrade"
							title="<?= htmlspecialchars($__eg_title, ENT_QUOTES, 'UTF-8') ?>">
						</iframe>

						<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2 mt-1">
							<h6 class="fw-bold mb-0" style="color: #990099;">
								🗓️ กิจกรรมประจำเดือน<?= htmlspecialchars($__month_label, ENT_QUOTES, 'UTF-8') ?>
							</h6>
							<span class="badge rounded-pill text-bg-light border text-secondary">
								<?= number_format(count($__eg_events)) ?> รายการ
							</span>
						</div>

						<div class="table-responsive">
							<table class="table table-bordered table-hover table-sm align-middle mb-0 small">
								<thead class="table-info text-center">
									<tr>
										<th style="width: 52px;">ที่</th>
										<th style="width: 150px;">วัน เดือน ปี</th>
										<th style="width: 120px;">เวลา</th>
										<th>กิจกรรม</th>
										<th style="width: 24%;">สถานที่</th>
									</tr>
								</thead>
								<tbody>
									<?php if (empty($__eg_events)): ?>
										<tr>
											<td colspan="5" class="text-center text-muted py-3">ไม่มีกิจกรรมในเดือนนี้</td>
										</tr>
									<?php else: ?>
										<?php foreach ($__eg_events as $__idx => $__ev): ?>
											<tr>
												<td class="text-center text-muted fw-semibold"><?= $__idx + 1 ?></td>
												<td class="text-center text-nowrap"><?= htmlspecialchars($__ev['date_label'], ENT_QUOTES, 'UTF-8') ?></td>
												<td class="text-center text-nowrap"><?= htmlspecialchars($__ev['time_label'], ENT_QUOTES, 'UTF-8') ?></td>
												<td>
													<div class="fw-semibold text-primary">📌 <?= htmlspecialchars($__ev['summary'], ENT_QUOTES, 'UTF-8') ?></div>
													<?php if ($__ev['description'] !== ''): ?>
														<div class="text-muted mt-1" style="font-size: 0.78rem; white-space: pre-line;"><?= htmlspecialchars($__ev['description'], ENT_QUOTES, 'UTF-8') ?></div>
													<?php endif; ?>
												</td>
												<td><?= $__ev['location'] !== '' ? htmlspecialchars($__ev['location'], ENT_QUOTES, 'UTF-8') : '<span class="text-muted">-</span>' ?></td>
											</tr>
										<?php endforeach; ?>
									<?php endif; ?>
								</tbody>
							</table>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>
