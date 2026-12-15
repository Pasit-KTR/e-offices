<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);

$search = trim((string)($_REQUEST['search'] ?? ''));
$search_esc = mysql_real_escape_string($search);

$where_sql = '';
if ($search_esc !== '') {
	$where_sql = "(topic LIKE '%{$search_esc}%' OR school LIKE '%{$search_esc}%')";
}
$where_clause = $where_sql !== '' ? (' WHERE ' . $where_sql) : '';

$limit   = 15;
$SUMPAGE = intval($db->num_rows(TB_SUPPER, "id", $where_sql));
$page    = intval($_GET['page'] ?? 1);
if ($page < 1) $page = 1;
$rt        = $SUMPAGE % $limit;
$totalpage = ($rt != 0) ? (int)floor($SUMPAGE / $limit) + 1 : (int)floor($SUMPAGE / $limit);
if ($totalpage > 0 && $page > $totalpage) $page = $totalpage;
$goto = ($page - 1) * $limit;

$items = array();
$res_sup = $db->select_query("SELECT * FROM " . TB_SUPPER . " {$where_clause} ORDER BY id DESC LIMIT {$goto}, {$limit}");
if ($res_sup) {
	while ($row = $db->fetch($res_sup)) {
		$sup_id      = intval($row['id'] ?? 0);
		$posted_uid  = intval($row['posted'] ?? 0);
		$approval_id = intval($row['approval_id'] ?? 0);

		$author_user = false;
		if ($posted_uid > 0) {
			$q_u = $db->select_query("SELECT * FROM " . TB_user . " WHERE id='{$posted_uid}' LIMIT 1");
			$author_user = $q_u ? $db->fetch($q_u) : false;
		}
		$actor = function_exists('mo_doc_actor_info')
			? mo_doc_actor_info('web_supper', $sup_id, 'author', $author_user)
			: array(
				'name'  => (string)($author_user['category_name'] ?? ''),
				'posit' => (string)($author_user['posit'] ?? ''),
			);

		$approval_row = false;
		if ($approval_id > 0) {
			$q_a = $db->select_query("SELECT id, date, date1 FROM " . TB_APPROVAL . " WHERE id='{$approval_id}' LIMIT 1");
			$approval_row = $q_a ? $db->fetch($q_a) : false;
		}

		$clean_thai = function ($s) {
			$raw = html_entity_decode((string)$s, ENT_QUOTES, 'UTF-8');
			return trim(preg_replace('/\s+/u', ' ', str_replace(array('&nbsp;', "\xC2\xA0"), ' ', $raw)));
		};

		$approval_range = '';
		if ($approval_row && !empty($approval_row['id'])) {
			$d1_ts = !empty($approval_row['date']) ? strtotime((string)$approval_row['date']) : false;
			$d2_ts = !empty($approval_row['date1']) ? strtotime((string)$approval_row['date1']) : false;
			$d1_txt = $d1_ts !== false ? thainumDigit($clean_thai(thai_date_short($d1_ts))) : '-';
			$d2_txt = $d2_ts !== false ? thainumDigit($clean_thai(thai_date_short($d2_ts))) : '-';
			$approval_range = $d1_txt . ' - ' . $d2_txt;
		}

		$post_date_raw = trim((string)($row['post_date'] ?? ''));
		$post_date_txt = ($post_date_raw !== '' && is_numeric($post_date_raw))
			? thainumDigit($clean_thai(ThaiTimeConvert($post_date_raw, '', '2')))
			: '-';

		$items[] = array(
			'id'             => $sup_id,
			'topic'          => trim((string)($row['topic'] ?? '')),
			'school'         => trim((string)($row['school'] ?? '')),
			'approval_id'    => ($approval_row && !empty($approval_row['id'])) ? intval($approval_row['id']) : 0,
			'approval_range' => $approval_range,
			'post_date_txt'  => $post_date_txt,
			'author_name'    => trim((string)($actor['name'] ?? '')),
			'author_posit'   => trim((string)($actor['posit'] ?? '')),
			'popup_url'      => 'popup2.php?name=supper&file=readsupper&id=' . $sup_id,
			'approval_url'   => ($approval_row && !empty($approval_row['id'])) ? ('popup2.php?name=approval&file=readapproval&id=' . intval($approval_row['id'])) : '',
		);
	}
}
$db->closedb();

$esc = function ($v) {
	return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
};
$pager_base = '?name=supper&file=tabainsupper' . ($search !== '' ? '&search=' . urlencode($search) : '');
?>
<script type="text/javascript">
if (typeof window.NewWindow !== 'function') {
	window.NewWindow = function(mypage, myname, w, h, pos, infocus) {
		var myleft = 0, mytop = 20;
		if (pos === 'random') {
			myleft = screen.width ? Math.floor(Math.random() * (screen.width - w)) : 100;
			mytop = screen.height ? Math.floor(Math.random() * ((screen.height - h) - 75)) : 100;
		} else if (pos === 'center') {
			myleft = screen.width ? (screen.width - w) / 2 : 100;
			mytop = screen.height ? (screen.height - h) / 2 : 100;
		}
		var settings = 'width=' + w + ',height=' + h + ',top=' + mytop + ',left=' + myleft + ',scrollbars=yes,location=no,directories=no,status=no,menubar=no,toolbar=no,resizable=yes';
		var win = window.open(mypage, myname, settings);
		if (win && win.focus) win.focus();
	};
}
</script>

<div class="container-fluid px-2 px-md-3 py-3 text-start">
	<!-- ส่วนหัว + ค้นหา -->
	<div class="card shadow-sm border mb-3">
		<div class="card-body py-3 px-3 px-md-4">
			<div class="row g-3 align-items-center justify-content-between">
				<div class="col-12 col-lg-7">
					<div class="d-flex flex-wrap align-items-center gap-2">
						<a href="?name=supper&amp;file=tabainsupper" class="text-decoration-none d-inline-flex align-items-center gap-2 text-dark">
							<span class="fs-5 fw-bold">📋 ทะเบียนบันทึกการนิเทศ ออกเยี่ยมโรงเรียนในสังกัด</span>
						</a>
						<span class="badge rounded-pill text-bg-success"><?= thainumDigit((string)$SUMPAGE); ?> รายการ</span>
					</div>
				</div>
				<div class="col-12 col-lg-5">
					<form name="form3" method="get" action="index.php" class="d-flex gap-2">
						<input type="hidden" name="name" value="supper">
						<input type="hidden" name="file" value="tabainsupper">
						<input name="search" type="text" id="search" class="form-control form-control-sm" placeholder="ค้นหาชื่อเรื่อง หรือชื่อโรงเรียน..." value="<?= $esc($search); ?>">
						<button type="submit" class="btn btn-success btn-sm fw-semibold px-3 text-nowrap">ค้นหา</button>
						<?php if ($search !== ''): ?>
							<a href="?name=supper&amp;file=tabainsupper" class="btn btn-outline-secondary btn-sm text-nowrap">ล้าง</a>
						<?php endif; ?>
					</form>
				</div>
			</div>
		</div>
	</div>

	<?php if (empty($items)): ?>
		<div class="card shadow-sm border">
			<div class="card-body text-center py-5 text-muted">
				<div class="fs-2 mb-2">📭</div>
				<div class="fw-semibold">
					<?= $search !== '' ? ('ไม่พบข้อมูลบันทึกการนิเทศที่ตรงกับ "' . $esc($search) . '"') : 'ยังไม่มีรายการบันทึกการนิเทศ ออกเยี่ยมโรงเรียนในสังกัด'; ?>
				</div>
			</div>
		</div>
	<?php else: ?>
		<!-- เดสก์ท็อป -->
		<div class="card shadow-sm border d-none d-lg-block">
			<div class="table-responsive">
				<table class="table table-hover table-striped table-bordered align-middle mb-0 small">
					<thead class="table-light">
						<tr>
							<th class="text-center" style="width:72px;">ที่</th>
							<th>เรื่อง / โรงเรียน</th>
							<th class="text-center" style="width:210px;">วันที่ขอไปราชการ</th>
							<th class="text-center" style="width:165px;">วันที่บันทึก</th>
							<th class="text-center" style="width:210px;">ผู้บันทึก</th>
							<th class="text-center" style="width:95px;">ดูเอกสาร</th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($items as $it): ?>
						<tr>
							<td class="text-center fw-semibold text-secondary"><?= thainumDigit((string)$it['id']); ?></td>
							<td>
								<a href="javascript:NewWindow('<?= $esc($it['popup_url']); ?>','acepopup','1024','760','center','front');" class="fw-semibold text-decoration-none">
									<?= $esc($it['topic'] !== '' ? $it['topic'] : '(ไม่ระบุเรื่อง)'); ?>
								</a>
								<?php if ($it['school'] !== ''): ?>
									<div class="text-muted mt-1" style="font-size:12px;">🏫 <?= $esc($it['school']); ?></div>
								<?php endif; ?>
							</td>
							<td class="text-center">
								<?php if ($it['approval_id'] > 0): ?>
									<a href="javascript:NewWindow('<?= $esc($it['approval_url']); ?>','acepopup','1024','760','center','front');" class="badge rounded-pill text-bg-primary-subtle text-primary border border-primary-subtle text-decoration-none px-2 py-1 fw-semibold">
										<?= $esc($it['approval_range']); ?>
									</a>
								<?php else: ?>
									<span class="text-muted">ไม่มีเอกสารที่ขอไปราชการ</span>
								<?php endif; ?>
							</td>
							<td class="text-center text-nowrap text-muted"><?= $esc($it['post_date_txt']); ?></td>
							<td class="text-center">
								<div class="fw-semibold text-dark"><?= $esc($it['author_name'] !== '' ? $it['author_name'] : '-'); ?></div>
								<?php if ($it['author_posit'] !== ''): ?>
									<div class="text-muted" style="font-size:11.5px;"><?= $esc($it['author_posit']); ?></div>
								<?php endif; ?>
							</td>
							<td class="text-center text-nowrap">
								<a href="javascript:NewWindow('<?= $esc($it['popup_url']); ?>','acepopup','1024','760','center','front');" class="btn btn-outline-primary btn-sm fw-semibold px-2 text-nowrap">เปิดดู</a>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<!-- มือถือ & แท็บเล็ต -->
		<div class="d-lg-none">
			<?php foreach ($items as $it): ?>
				<div class="card border shadow-sm mb-3">
					<div class="card-body p-3">
						<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
							<span class="badge rounded-pill text-bg-secondary">#<?= thainumDigit((string)$it['id']); ?></span>
							<span class="text-muted small"><?= $esc($it['post_date_txt']); ?></span>
						</div>

						<div class="mb-2">
							<a href="javascript:NewWindow('<?= $esc($it['popup_url']); ?>','acepopup','1024','760','center','front');" class="fw-bold text-primary text-decoration-none d-inline-block" style="font-size:1.02rem;line-height:1.4;">
								<?= $esc($it['topic'] !== '' ? $it['topic'] : '(ไม่ระบุเรื่อง)'); ?>
							</a>
							<?php if ($it['school'] !== ''): ?>
								<div class="text-muted small mt-1">🏫 <?= $esc($it['school']); ?></div>
							<?php endif; ?>
						</div>

						<div class="bg-light-subtle border rounded-2 px-3 py-2 small">
							<div class="mb-1">
								<span class="text-muted">ผู้บันทึก:</span>
								<span class="fw-semibold text-dark"><?= $esc($it['author_name'] !== '' ? $it['author_name'] : '-'); ?></span>
							</div>
							<div>
								<span class="text-muted">วันที่ขอไปราชการ:</span>
								<?php if ($it['approval_id'] > 0): ?>
									<a href="javascript:NewWindow('<?= $esc($it['approval_url']); ?>','acepopup','1024','760','center','front');" class="fw-semibold text-decoration-none">
										<?= $esc($it['approval_range']); ?>
									</a>
								<?php else: ?>
									<span class="text-muted">ไม่มีเอกสารที่ขอไปราชการ</span>
								<?php endif; ?>
							</div>
						</div>

						<div class="pt-3 mt-2 border-top text-center">
							<a href="javascript:NewWindow('<?= $esc($it['popup_url']); ?>','acepopup','1024','760','center','front');" class="btn btn-primary btn-sm fw-semibold px-4">เปิดดูบันทึกการนิเทศ</a>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<?php if ($totalpage > 1): ?>
		<div class="text-center mt-3 small">
			<?php
			SplitPage($page, $totalpage, $pager_base);
			echo $ShowSumPages ?? '';
			echo $ShowPages ?? '';
			?>
		</div>
	<?php endif; ?>
</div>
