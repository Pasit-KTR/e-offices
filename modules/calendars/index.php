<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<div class="container-fluid px-0">
	<div class="card border-0 shadow-sm mb-4">
		<div class="card-body p-3 p-md-4">
			<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-2 border-bottom">
				<h5 class="fw-bold text-primary mb-0">📅 E-Note — ปฏิทินการปฏิบัติงานผู้บริหาร</h5>
				<a href="popup.php?name=calendars&file=addevent" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 600} )" class="highslide btn btn-sm btn-primary">➕ บันทึกปฏิทิน</a>
			</div>

			<?php
			require_once("includes/google_calendar.in.php");
			$__exec_gcals = mo_gcal_get_executives();
			?>
			<div class="d-flex flex-column gap-4">
				<?php if (empty($__exec_gcals)): ?>
					<div class="text-center text-muted py-4 small">ยังไม่ได้ตั้งค่า Google Calendar ผู้บริหาร (ตั้งค่าได้ที่เมนูผู้ดูแลระบบ → ตั้งค่า Google Calendar)</div>
				<?php else: ?>
					<?php foreach ($__exec_gcals as $__eg): ?>
					<div>
						<h6 class="fw-bold text-primary text-center mb-2"><?= htmlspecialchars($__eg['title'], ENT_QUOTES, 'UTF-8') ?></h6>
						<iframe src="<?= htmlspecialchars($__eg['embed_url'], ENT_QUOTES, 'UTF-8') ?>" class="w-100 rounded border" style="height: <?= intval($__eg['height']) ?>px;" frameborder="0" scrolling="no" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="<?= htmlspecialchars($__eg['title'], ENT_QUOTES, 'UTF-8') ?>"></iframe>
					</div>
					<?php endforeach; ?>
				<?php endif; ?>
			</div>
		</div>
	</div>

	<div class="card border-0 shadow-sm">
		<div class="card-body p-3 p-md-4">
			<?php 
			$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
			$res['user'] = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='" . $_SESSION['user_user'] . "' ");
			$arr['user'] = $db->fetch($res['user']);
			?>
			<h5 class="fw-bold text-center mb-3" style="color: #990099;">🗓️ กิจกรรมประจำเดือนนี้</h5>
			<div class="table-responsive">
				<table class="table table-bordered table-hover table-sm align-middle mb-0">
					<thead class="table-info text-center">
						<tr>
							<th style="width: 5%;">ที่</th>
							<th style="width: 12%;">วัน เดือน ปี</th>
							<th style="width: 10%;">เวลา</th>
							<th style="width: 38%;">กิจกรรม</th>
							<th style="width: 20%;">สถานที่</th>
							<th style="width: 15%;">ผู้ปฏิบัติ</th>
							<?php 
							if ((($arr['user']['work'] == '9' || $arr['user']['raekha'] == '9') and ($arr['user']['status'] == 1)) or (($arr['user']['work'] == '3') and ($arr['user']['status'] == 1)) or (($arr['user']['odgroup'] == '4') and ($arr['user']['status'] == 1))) {  // ศธจ.============================================ 
							?>
								<th style="width: 70px;">ลบ</th>
							<?php 
							}
							?>
						</tr>
					</thead>
					<tbody>
						<?php 
						$mt = date('m');
						$my = date('Y');
						$res['calendars'] = $db->select_query("SELECT * FROM " . TB_CALENDARS . " where  work between 2 and 4 and  date_event between  '$my-$mt-01' and '$my-$mt-31' ORDER BY person, date_event asc ");
						$count = 0;
						$Color == 0;
						$rank = 1;
						$resa['calendars'] = $db->select_query("SELECT * FROM " . TB_CALENDARS . " where  work between 2 and 4 and  date_event between  '$my-$mt-01' and '$my-$mt-31' ORDER BY  person, date_event  asc ");
						$arrs['calendars'] = $db->fetch($resa['calendars']);
						$id = $arrs['calendars']['id'];
						if ($id != '') {

							while ($arr['calendars'] = $db->fetch($res['calendars'])) {

								$res['user'] = $db->select_query("SELECT * FROM " . TB_user . " WHERE id='" . $arr['calendars']['person'] . "'  ");
								$arr['user'] = $db->fetch($res['user']);
								if ($Color == 0) {
									$Color = 1;
									$ColorFill = "#F0F0F0";
									$textfill = "#0066FF";
								} else {
									$Color = 0;
									$ColorFill = "#FDEAFB";
									$textfill = "#0066FF";
								}
								$year = substr($arr['calendars']['date_event'], 0, 4);
								$month = substr($arr['calendars']['date_event'], 6, 2) - 1;
								$day = substr($arr['calendars']['date_event'], 8, 2);
								$link['link'] = "popup.php?name=calendars&file=view&id=" . $arr['calendars']['id'] . "&dates=" . $arr['calendars']['date_event'] . "";
								$arr['calendars']['subject'] = str_replace("'", "&#039;", $arr['calendars']['subject']);
								$arr['calendars']['subject'] = htmlspecialchars($arr['calendars']['subject']);
								$link['title'] = "" . stripslashes($arr['calendars']['subject']) . "";
						?>
								<tr>
									<td class="text-center"><?= $rank; ?></td>
									<td class="text-center text-nowrap"><?php echo "" . thai_date_fullmonth(strtotime($arr['calendars']['date_event']) . ""); ?></td>
									<td class="text-center text-nowrap"><?php echo $arr['calendars']['timeout']; ?></td>
									<td>
										<a href="<?php echo $link['link']; ?>" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 700, objectHeight: 500} )" class="fw-semibold text-decoration-none" style="color: <?= $textfill; ?>;">📌 <?php echo $arr['calendars']['subject']; ?></a>
									</td>
									<td><?php echo $arr['calendars']['detail']; ?></td>
									<td><?php echo $arr['user']['category_name']; ?></td>
									<?php 
									$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
									$res['user'] = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='" . $_SESSION['user_user'] . "' ");
									$arr['user'] = $db->fetch($res['user']);
									if ((($arr['user']['work'] == '9' || $arr['user']['raekha'] == '9') and ($arr['user']['status'] == 1)) or (($arr['user']['work'] == '3') and ($arr['user']['status'] == 1)) or (($arr['user']['odgroup'] == '4') and ($arr['user']['status'] == 1))) {  // ศธจ.============================================ 
									?>
										<td class="text-center">
											<a href="javascript:Confirm('?name=calendars&file=delevent&id=<?php echo $arr['calendars']['id']; ?>','คุณมั่นใจในการลบปฏิทินหัวข้อนี้ ?');" class="btn btn-sm btn-outline-danger text-nowrap">🗑️ ลบ</a>
										</td>
									<?php 
									}
									?>
								</tr>
						<?php 
								$rank++;
							}
						} else {
							echo "<tr><td colspan=\"7\" class=\"text-center text-danger fw-semibold py-3\">ไม่มีกิจกรรมในเดือนนี้</td></tr>";
						}
						?>
					</tbody>
				</table>
			</div>
		</div>
	</div>
</div>
