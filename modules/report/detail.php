<?php
mo_require_any_login();

$type       = trim((string)($_GET['type'] ?? 'tkk1'));
$status     = trim((string)($_GET['status'] ?? 'all'));
$working_id = intval($_GET['working'] ?? 0);
$uid        = intval($_GET['uid'] ?? 0);
$search_q   = trim((string)($_REQUEST['search'] ?? ''));
$page       = max(1, intval($_GET['page'] ?? 1));
$limit      = 25;

if (!in_array($type, array('tkk1', 'tkk2', 'tkk4'), true)) $type = 'tkk1';
if (!in_array($status, array('all', 'done', 'pending'), true)) $status = 'all';

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);

$wg_name = '';
$person_name = '';
$person_working = $working_id;

if ($uid > 0) {
	$res_u = $db->select_query("SELECT id, category_name, working FROM `" . TB_user . "` WHERE id='{$uid}' LIMIT 1");
	$u_row = $res_u ? $db->fetch($res_u) : null;
	if ($u_row) {
		$person_name = trim((string)($u_row['category_name'] ?? ''));
		if ($person_working <= 0) $person_working = intval($u_row['working'] ?? 0);
	}
}
if ($person_working > 0) {
	$res_wg = $db->select_query("SELECT category_name FROM `" . TB_WORKING_CAT . "` WHERE id='{$person_working}' LIMIT 1");
	$wg_row = $res_wg ? $db->fetch($res_wg) : null;
	if ($wg_row) $wg_name = trim((string)($wg_row['category_name'] ?? ''));
}

$search_esc = mysql_real_escape_string($search_q);
$wg_esc     = mysql_real_escape_string($wg_name);
$scope_mode = ($uid > 0) ? 'person' : 'group';

$where_parts = array();
$table = TB_TKK1;
$title_text = '';

if ($type === 'tkk1') {
	$table = TB_TKK1;
	if ($scope_mode === 'person') {
		$where_parts[] = "posted='{$uid}'";
	} elseif ($wg_name !== '') {
		$where_parts[] = "kom='{$wg_esc}'";
	} else {
		$where_parts[] = "1=0";
	}
	if ($status === 'done') {
		$where_parts[] = "rabob='30'";
		$title_text = '📄 ทะเบียนบันทึกข้อความ (ดำเนินการแล้ว)';
	} elseif ($status === 'pending') {
		$where_parts[] = "(rabob!='30' OR rabob IS NULL)";
		$title_text = '⏳ บันทึกข้อความ (รอดำเนินการ)';
	} else {
		$title_text = '📄 ทะเบียนบันทึกข้อความทั้งหมด';
	}
	if ($search_q !== '') {
		$where_parts[] = "topic LIKE '%{$search_esc}%'";
	}
} elseif ($type === 'tkk4') {
	$table = TB_TKK4;
	if ($scope_mode === 'person') {
		$where_parts[] = "cat='{$uid}'";
	} elseif ($person_working > 0) {
		$where_parts[] = ($wg_name !== '')
			? "(kom='{$person_working}' OR kom='{$wg_esc}')"
			: "kom='{$person_working}'";
	} else {
		$where_parts[] = "1=0";
	}
	if ($status === 'pending') {
		if ($scope_mode === 'person') {
			$where_parts[] = "(ska2!='1' OR ska2 IS NULL)";
			$title_text = '⏳ ทะเบียนส่งหนังสือ (ยังไม่จัดเก็บ)';
		} else {
			$where_parts[] = "(ska2='' OR ska2 IS NULL)";
			$title_text = '⏳ ทะเบียนส่งหนังสือ (รอแนบไฟล์)';
		}
	} else {
		$title_text = '📤 ทะเบียนส่งหนังสือราชการ';
	}
	if ($search_q !== '') {
		$where_parts[] = "(topic LIKE '%{$search_esc}%' OR tabain LIKE '%{$search_esc}%')";
	}
} else { // tkk2
	$table = TB_TKK2;
	if ($scope_mode === 'person') {
		if ($status === 'pending') {
			$where_parts[] = "category='{$uid}'";
			$title_text = '⏳ ทะเบียนรับหนังสือ (ยังไม่รับ)';
		} else {
			$where_parts[] = "cat='{$uid}'";
			$title_text = '📥 ทะเบียนรับหนังสือราชการ (รับแล้ว)';
		}
	} else {
		if ($person_working > 0) {
			$where_parts[] = ($wg_name !== '')
				? "(group_ska='{$person_working}' OR group_ska='{$wg_esc}')"
				: "group_ska='{$person_working}'";
		} else {
			$where_parts[] = "1=0";
		}
		if ($status === 'pending') {
			$where_parts[] = "(category!='o' OR category IS NULL)";
			$title_text = '⏳ ทะเบียนรับหนังสือ (รอดำเนินการ)';
		} else {
			$title_text = '📥 ทะเบียนรับหนังสือราชการ';
		}
	}
	if ($search_q !== '') {
		$where_parts[] = "(topic LIKE '%{$search_esc}%' OR tabain LIKE '%{$search_esc}%' OR school LIKE '%{$search_esc}%')";
	}
}

$where_sql = implode(' AND ', $where_parts);
$SUMPAGE   = intval($db->num_rows($table, "id", $where_sql));
$totalpage = max(1, (int)ceil($SUMPAGE / $limit));
if ($page > $totalpage) $page = $totalpage;
$goto = ($page - 1) * $limit;

$res_rows = $db->select_query("SELECT * FROM `{$table}` WHERE {$where_sql} ORDER BY id DESC LIMIT {$goto}, {$limit}");
$rows = array();
$ref_uids = array();
while ($res_rows && ($r = $db->fetch($res_rows))) {
	$rows[] = $r;
	if ($type === 'tkk1') {
		if (intval($r['posted'] ?? 0) > 0)  $ref_uids[intval($r['posted'])]  = intval($r['posted']);
		if (intval($r['namecom'] ?? 0) > 0) $ref_uids[intval($r['namecom'])] = intval($r['namecom']);
	} elseif ($type === 'tkk4') {
		if (intval($r['posted'] ?? 0) > 0)  $ref_uids[intval($r['posted'])]  = intval($r['posted']);
		if (intval($r['cat'] ?? 0) > 0)     $ref_uids[intval($r['cat'])]     = intval($r['cat']);
	} else {
		if (intval($r['category'] ?? 0) > 0) $ref_uids[intval($r['category'])] = intval($r['category']);
		if (intval($r['cat'] ?? 0) > 0)      $ref_uids[intval($r['cat'])]      = intval($r['cat']);
	}
}

$u_map = array();
if (!empty($ref_uids)) {
	$in_u = implode(',', array_values($ref_uids));
	$res_um = $db->select_query("SELECT id, category_name FROM `" . TB_user . "` WHERE id IN ({$in_u})");
	while ($res_um && ($um = $db->fetch($res_um))) {
		$u_map[intval($um['id'])] = trim((string)($um['category_name'] ?? ''));
	}
}
$db->closedb();

$scope_qs = ($scope_mode === 'person')
	? ('&uid=' . $uid . ($person_working > 0 ? '&working=' . $person_working : ''))
	: ('&working=' . $person_working);
$action_url = '?name=report&file=detail&type=' . urlencode($type) . '&status=' . urlencode($status) . $scope_qs;
$base_url   = $action_url . ($search_q !== '' ? '&search=' . urlencode($search_q) : '');
$back_url   = ($scope_mode === 'person')
	? ('?name=report&file=report' . ($person_working > 0 ? '&working=' . $person_working : ''))
	: '?name=report&file=report1';
$back_label = ($scope_mode === 'person') ? '← กลับหน้าผลการปฏิบัติงานรายบุคคล' : '← กลับหน้ารายงานผลการดำเนินงานของกลุ่ม';

$sub_label = ($scope_mode === 'person')
	? ('👤 ' . ($person_name !== '' ? $person_name : 'บุคลากร #' . $uid) . ($wg_name !== '' ? ' · 🏢 ' . $wg_name : ''))
	: ('🏢 ' . ($wg_name !== '' ? $wg_name : 'กลุ่มงาน #' . $person_working));

$tab_all_status = ($type === 'tkk1') ? 'done' : 'all';
$tab_all_label  = ($type === 'tkk1') ? 'ดำเนินการแล้ว' : (($type === 'tkk2' && $scope_mode === 'person') ? 'รับแล้ว' : 'ทั้งหมด');
$tab_pend_label = ($type === 'tkk4') ? ($scope_mode === 'person' ? 'ยังไม่จัดเก็บ' : 'รอแนบไฟล์') : (($type === 'tkk2' && $scope_mode === 'person') ? 'ยังไม่รับ' : 'รอดำเนินการ');
?>
<div class="container-xl py-3 px-2 px-md-3">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">
				<?= htmlspecialchars($title_text, ENT_QUOTES, 'UTF-8') ?>
				<span class="badge rounded-pill <?= $status === 'pending' ? 'text-bg-danger' : 'text-bg-primary' ?> align-middle ms-1"><?= number_format($SUMPAGE) ?> รายการ</span>
			</h4>
			<div class="text-muted small"><?= htmlspecialchars($sub_label, ENT_QUOTES, 'UTF-8') ?> · พ.ศ. <?= htmlspecialchars((string)MO_ACTIVE_YEAR, ENT_QUOTES, 'UTF-8') ?></div>
		</div>
		<div class="d-flex flex-wrap gap-2">
			<a href="<?= htmlspecialchars($back_url, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-primary btn-sm"><?= htmlspecialchars($back_label, ENT_QUOTES, 'UTF-8') ?></a>
			<a href="index.php" class="btn btn-outline-secondary btn-sm">หน้าหลัก</a>
		</div>
	</div>

	<div class="card border-0 shadow-sm mb-3">
		<div class="card-body py-3">
			<div class="row g-2 align-items-center">
				<div class="col-12 col-md-auto d-flex flex-wrap gap-1">
					<a href="?name=report&amp;file=detail&amp;type=<?= urlencode($type) ?>&amp;status=<?= urlencode($tab_all_status) ?><?= htmlspecialchars($scope_qs, ENT_QUOTES, 'UTF-8') ?>"
					   class="btn btn-sm <?= $status !== 'pending' ? 'btn-primary fw-semibold' : 'btn-outline-secondary' ?>"><?= htmlspecialchars($tab_all_label, ENT_QUOTES, 'UTF-8') ?></a>
					<a href="?name=report&amp;file=detail&amp;type=<?= urlencode($type) ?>&amp;status=pending<?= htmlspecialchars($scope_qs, ENT_QUOTES, 'UTF-8') ?>"
					   class="btn btn-sm <?= $status === 'pending' ? 'btn-danger fw-semibold' : 'btn-outline-danger' ?>"><?= htmlspecialchars($tab_pend_label, ENT_QUOTES, 'UTF-8') ?></a>
				</div>
				<div class="col-12 col-md">
					<form method="post" action="<?= htmlspecialchars($action_url, ENT_QUOTES, 'UTF-8') ?>" class="input-group input-group-sm">
						<input name="search" type="search" class="form-control" placeholder="🔍 ค้นหาเรื่อง / เลขที่หนังสือ..." value="<?= htmlspecialchars($search_q, ENT_QUOTES, 'UTF-8') ?>">
						<button type="submit" class="btn btn-outline-primary px-3 fw-semibold">ค้นหา</button>
						<?php if ($search_q !== ''): ?>
							<a href="<?= htmlspecialchars($action_url, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-secondary">ล้างค่า</a>
						<?php endif; ?>
					</form>
				</div>
			</div>
		</div>
	</div>

	<?php if (empty($rows)): ?>
		<div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">ไม่พบรายการเอกสารในเงื่อนไขนี้</div></div>
	<?php else: ?>
		<!-- เดสก์ท็อป -->
		<div class="card border-0 shadow-sm d-none d-lg-block">
			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0 small">
					<thead class="table-light border-bottom">
						<tr class="text-secondary">
							<th class="text-center" style="width:56px;">ที่</th>
							<?php if ($type !== 'tkk1'): ?>
								<th style="width:150px;">เลขที่หนังสือ</th>
							<?php endif; ?>
							<th>เรื่อง</th>
							<th class="text-center" style="width:140px;">วัน-เดือน-ปี</th>
							<th style="width:185px;"><?= $type === 'tkk2' ? 'จาก / ผู้รับผิดชอบ' : ($type === 'tkk4' ? 'ผู้ส่ง' : 'เจ้าของเรื่อง') ?></th>
							<th class="text-center" style="width:140px;">สถานะ</th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($rows as $idx => $r):
						$rid = intval($r['id']);
						$seq = $goto + $idx + 1;
						if ($type === 'tkk1') {
							$open_a = '<a href="javascript:NewWindow(\'popup2.php?name=tkk1&amp;file=readtkk1&amp;id=' . $rid . '\',\'acepopup\',\'1024\',\'720\',\'center\',\'front\');" class="text-decoration-none fw-medium text-dark">' . $r['topic'] . '</a>';
							$owner  = $u_map[intval($r['posted'] ?? 0)] ?? '-';
							$st_txt = trim((string)($r['comment1'] ?? '') . ' ' . (string)($r['comment3'] ?? ''));
							if ($st_txt === '') $st_txt = ((string)($r['rabob'] ?? '') === '30') ? 'ดำเนินการแล้ว' : 'รอดำเนินการ';
							$is_done = ((string)($r['rabob'] ?? '') === '30');
						} elseif ($type === 'tkk4') {
							$open_a = '<a href="popup.php?name=tkk4&amp;file=readtkk4_5&amp;id=' . $rid . '" onclick="return hs.htmlExpand(this, { contentId: \'highslide-html\', objectType: \'iframe\', objectWidth: 800, objectHeight: 600 })" class="highslide text-decoration-none fw-medium text-dark">' . $r['topic'] . '</a>';
							$owner  = $u_map[intval($r['posted'] ?? 0)] ?? ($u_map[intval($r['cat'] ?? 0)] ?? '-');
							$is_done = ((string)($r['ska2'] ?? '') !== '');
							$st_txt = $is_done ? 'แนบไฟล์/จัดเก็บแล้ว' : 'รอแนบไฟล์';
						} else {
							$open_a = '<a href="popup.php?name=tkk2&amp;file=readtkk2&amp;id=' . $rid . '" onclick="return hs.htmlExpand(this, { contentId: \'highslide-html\', objectType: \'iframe\', objectWidth: 650, objectHeight: 600 })" class="highslide text-decoration-none fw-medium text-dark">' . $r['topic'] . '</a>';
							$from_s = trim((string)($r['school'] ?? ''));
							$resp_u = $u_map[intval($r['category'] ?? 0)] ?? ($u_map[intval($r['cat'] ?? 0)] ?? '');
							$owner  = trim($from_s . ($resp_u !== '' ? ' · ' . $resp_u : '')) ?: '-';
							$is_done = ((string)($r['category'] ?? '') === 'o');
							$st_txt = $is_done ? 'รับเรื่องแล้ว' : 'รอดำเนินการ';
						}
					?>
						<tr>
							<td class="text-center text-muted fw-semibold"><?= $seq ?></td>
							<?php if ($type !== 'tkk1'): ?>
								<td class="fw-medium text-nowrap"><?= htmlspecialchars((string)($r['tabain'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
							<?php endif; ?>
							<td><?= $open_a ?></td>
							<td class="text-center text-muted text-nowrap"><?= !empty($r['post_date']) ? ThaiTimeConvert($r['post_date'], '', '') : '-' ?></td>
							<td class="text-secondary"><?= htmlspecialchars($owner, ENT_QUOTES, 'UTF-8') ?></td>
							<td class="text-center">
								<span class="badge rounded-pill <?= $is_done ? 'text-bg-light border text-success' : 'text-bg-danger' ?>"><?= htmlspecialchars($st_txt, ENT_QUOTES, 'UTF-8') ?></span>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<!-- มือถือ & แท็บเล็ต -->
		<div class="d-lg-none">
			<?php foreach ($rows as $idx => $r):
				$rid = intval($r['id']);
				$seq = $goto + $idx + 1;
				if ($type === 'tkk1') {
					$href   = "javascript:NewWindow('popup2.php?name=tkk1&file=readtkk1&id={$rid}','acepopup','1024','720','center','front');";
					$owner  = $u_map[intval($r['posted'] ?? 0)] ?? '-';
					$is_done = ((string)($r['rabob'] ?? '') === '30');
					$st_txt = trim((string)($r['comment1'] ?? '') . ' ' . (string)($r['comment3'] ?? '')) ?: ($is_done ? 'ดำเนินการแล้ว' : 'รอดำเนินการ');
				} elseif ($type === 'tkk4') {
					$href   = "popup.php?name=tkk4&file=readtkk4_5&id={$rid}";
					$owner  = $u_map[intval($r['posted'] ?? 0)] ?? ($u_map[intval($r['cat'] ?? 0)] ?? '-');
					$is_done = ((string)($r['ska2'] ?? '') !== '');
					$st_txt = $is_done ? 'แนบไฟล์/จัดเก็บแล้ว' : 'รอแนบไฟล์';
				} else {
					$href   = "popup.php?name=tkk2&file=readtkk2&id={$rid}";
					$owner  = trim((string)($r['school'] ?? '')) ?: '-';
					$is_done = ((string)($r['category'] ?? '') === 'o');
					$st_txt = $is_done ? 'รับเรื่องแล้ว' : 'รอดำเนินการ';
				}
			?>
				<div class="card border-0 shadow-sm mb-2">
					<div class="card-body p-3">
						<div class="d-flex justify-content-between align-items-center gap-2 mb-1">
							<span class="small text-muted fw-semibold">#<?= $seq ?><?= ($type !== 'tkk1' && !empty($r['tabain'])) ? ' · ' . htmlspecialchars((string)$r['tabain'], ENT_QUOTES, 'UTF-8') : '' ?></span>
							<span class="badge rounded-pill <?= $is_done ? 'text-bg-light border text-success' : 'text-bg-danger' ?>"><?= htmlspecialchars($st_txt, ENT_QUOTES, 'UTF-8') ?></span>
						</div>
						<div class="fw-semibold mb-1">
							<a href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>"<?= $type !== 'tkk1' ? ' target="_blank"' : '' ?> class="text-decoration-none text-dark"><?= $r['topic'] ?></a>
						</div>
						<div class="small text-muted d-flex flex-wrap justify-content-between gap-1">
							<span><?= htmlspecialchars($owner, ENT_QUOTES, 'UTF-8') ?></span>
							<span><?= !empty($r['post_date']) ? ThaiTimeConvert($r['post_date'], '', '') : '-' ?></span>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<?php if ($totalpage > 1): ?>
		<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3 px-1">
			<?php
			SplitPage($page, $totalpage, $base_url);
			echo '<div class="small text-muted">' . $ShowSumPages . '</div>';
			echo '<div class="mo-pagination">' . $ShowPages . '</div>';
			?>
		</div>
	<?php endif; ?>
</div>
