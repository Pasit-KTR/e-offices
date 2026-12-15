<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<script type="text/javascript">
var win = null;
function NewWindow(mypage, myname, w, h, pos, infocus) {
	var myleft = 0, mytop = 20;
	if (pos === "random") {
		myleft = screen.width ? Math.floor(Math.random() * (screen.width - w)) : 100;
		mytop = screen.height ? Math.floor(Math.random() * ((screen.height - h) - 75)) : 100;
	} else if (pos === "center") {
		myleft = screen.width ? (screen.width - w) / 2 : 100;
		mytop = screen.height ? (screen.height - h) / 2 : 100;
	}
	var settings = "width=" + w + ",height=" + h + ",top=" + mytop + ",left=" + myleft + ",scrollbars=yes,location=no,directories=no,status=no,menubar=no,toolbar=no,resizable=no";
	win = window.open(mypage, myname, settings);
	if (win && win.focus) win.focus();
}
</script>
<?php
$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$safe_user = mysql_real_escape_string((string)$_SESSION['user_user']);
$res_u = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$safe_user}' LIMIT 1");
$cur_user = $res_u ? ($db->fetch($res_u) ?: array()) : array();
$cur_uid  = intval($cur_user['id'] ?? 0);

$yearla_name = '';
$res_yl = $db->select_query("SELECT name FROM " . TB_YEARLA_CAT . " ORDER BY id DESC LIMIT 1");
if ($res_yl && ($yl = $db->fetch($res_yl))) {
	$yearla_name = trim((string)($yl['name'] ?? ''));
}

$cat_param = trim((string)($_GET['category'] ?? (string)$cur_uid));
$cat_esc   = mysql_real_escape_string($cat_param);
$where_parts = array();
if ($cat_esc !== '') {
	$where_parts[] = "category='{$cat_esc}'";
}
if ($yearla_name !== '') {
	$where_parts[] = "yearla='" . mysql_real_escape_string($yearla_name) . "'";
}
$SQLwhere  = implode(' AND ', $where_parts);
$SQLwhere2 = $SQLwhere !== '' ? (' WHERE ' . $SQLwhere) : '';

$limit   = 10;
$SUMPAGE = intval($db->num_rows(TB_TKKNOLA, "id", $SQLwhere));
$page    = intval($_GET['page'] ?? 1);
if ($page < 1) $page = 1;
$rt        = $SUMPAGE % $limit;
$totalpage = ($rt != 0) ? (int)floor($SUMPAGE / $limit) + 1 : (int)floor($SUMPAGE / $limit);
if ($totalpage > 0 && $page > $totalpage) $page = $totalpage;
$goto = ($page - 1) * $limit;

$items = array();
$has_any_delete = false;
$res_rows = $db->select_query("SELECT * FROM " . TB_TKKNOLA . " {$SQLwhere2} ORDER BY id DESC LIMIT {$goto}, {$limit}");
if ($res_rows) {
	while ($row = $db->fetch($res_rows)) {
		$id        = intval($row['id'] ?? 0);
		$la        = trim((string)($row['la'] ?? ''));
		$topic     = trim((string)($row['topic'] ?? ''));
		$c1        = trim((string)($row['comment1'] ?? ''));
		$row_cat   = trim((string)($row['category'] ?? ''));
		$post_date = trim((string)($row['post_date'] ?? ''));
		$edit_id   = intval($row['edit'] ?? 0);

		$orig_tkk6 = false;
		if ($edit_id > 0) {
			$q_orig = $db->select_query("SELECT id, fix FROM " . TB_TKK6 . " WHERE id='{$edit_id}' LIMIT 1");
			$orig_tkk6 = $q_orig ? $db->fetch($q_orig) : false;
		}

		// ป้ายประเภทการลา
		$type_label = ($la !== '') ? ('ยกเลิก' . (preg_match('/^ลา/u', $la) ? $la : ('ลา' . $la))) : 'ยกเลิกวันลา';
		$type_cls = 'text-bg-secondary-subtle text-secondary border';
		if (strpos($la, 'ป่วย') !== false) {
			$type_cls = 'text-bg-danger-subtle text-danger border border-danger-subtle';
		} elseif (strpos($la, 'กิจ') !== false) {
			$type_cls = 'text-bg-warning-subtle text-warning-emphasis border border-warning-subtle';
		} elseif (strpos($la, 'คลอด') !== false) {
			$type_cls = 'text-bg-info-subtle text-info-emphasis border border-info-subtle';
		} elseif (strpos($la, 'พักผ่อน') !== false) {
			$type_cls = 'text-bg-success-subtle text-success border border-success-subtle';
		}

		// สถานะเอกสาร
		$status_label = ($c1 !== '') ? $c1 : '-';
		$status_cls   = 'text-bg-secondary';
		if ($c1 === '1') {
			$status_label = 'เสนอแฟ้ม';
			$status_cls   = 'text-bg-secondary';
		} elseif ($c1 === '3' || ($c1 === '' && ((string)($cur_user['work'] ?? '') === '8' || (string)($cur_user['la'] ?? '') === '8'))) {
			$status_label = 'เจ้าหน้าที่วันลา';
			$status_cls   = 'text-bg-warning text-dark';
		} elseif ($c1 === '5' || ($c1 === '' && (string)($cur_user['odgroup'] ?? '') === '4')) {
			$status_label = 'เสนอผู้อำนวยการกลุ่ม';
			$status_cls   = 'text-bg-primary';
		} elseif ($c1 === '7' || ($c1 === '' && (string)($cur_user['work'] ?? '') === '3' && (string)($cur_user['odpr'] ?? '') !== 'D2')) {
			$status_label = 'เสนอรองผู้อำนวยการ';
			$status_cls   = 'text-bg-primary';
		} elseif ($c1 === '9' || ($c1 === '' && (string)($cur_user['work'] ?? '') === '2')) {
			$status_label = 'เสนอผู้บริหาร';
			$status_cls   = 'text-bg-primary';
		} elseif ($c1 === '10' || ($c1 === '' && ((string)($cur_user['odpr'] ?? '') === 'D2' || (string)($cur_user['odpr'] ?? '') === '2'))) {
			$status_label = 'เสนอรักษาการ';
			$status_cls   = 'text-bg-primary';
		} elseif ($c1 === 'อนุญาต') {
			$status_label = 'อนุญาต';
			$status_cls   = 'text-bg-success';
		} elseif ($c1 === 'ไม่อนุญาต') {
			$status_label = 'ไม่อนุญาต';
			$status_cls   = 'text-bg-danger';
		} elseif ($c1 === 'ส่งคืน') {
			$status_label = 'แก้ไข';
			$status_cls   = 'text-bg-danger';
		}

		// ปุ่มดำเนินการ
		$actions = array();
		$show_store_form = false;

		if ($c1 === '1') {
			$actions[] = array('type' => 'link', 'label' => 'ดำเนินการต่อ', 'href' => '?name=tkknola&file=sent&op=tkknola_edit&id=' . $id, 'cls' => 'btn-primary');
		} elseif ($c1 === '5' || ($c1 === '' && (string)($cur_user['odgroup'] ?? '') === '4')) {
			$actions[] = array('type' => 'link', 'label' => 'ดำเนินการต่อ', 'href' => '?name=tkknola&file=readtwo&op=tkknola_edit&id=' . $id, 'cls' => 'btn-primary');
		} elseif ($c1 === '7' || ($c1 === '' && (string)($cur_user['work'] ?? '') === '3' && (string)($cur_user['odpr'] ?? '') !== 'D2')) {
			$actions[] = array('type' => 'link', 'label' => 'ดำเนินการต่อ', 'href' => '?name=tkknola&file=readtree&op=tkknola_edit&id=' . $id, 'cls' => 'btn-primary');
		} elseif ($c1 === '9' || ($c1 === '' && (string)($cur_user['work'] ?? '') === '2')) {
			$actions[] = array('type' => 'link', 'label' => 'ดำเนินการต่อ', 'href' => '?name=tkknola&file=readod&op=tkknola_edit&id=' . $id, 'cls' => 'btn-primary');
		} elseif ($c1 === '10' || ($c1 === '' && ((string)($cur_user['odpr'] ?? '') === 'D2' || (string)($cur_user['odpr'] ?? '') === '2'))) {
			$actions[] = array('type' => 'link', 'label' => 'ดำเนินการต่อ', 'href' => '?name=tkknola&file=readod2&op=tkknola_edit&id=' . $id, 'cls' => 'btn-primary');
		} elseif ($c1 === 'อนุญาต') {
			$actions[] = array('type' => 'link', 'label' => 'นำส่งเจ้าหน้าที่วันลา', 'href' => '?name=tkknola&file=tabain&op=tkknola_edit&id=' . $id, 'cls' => 'btn-outline-primary');
			$show_store_form = true;
		} elseif ($c1 === 'ไม่อนุญาต') {
			$actions[] = array('type' => 'confirm', 'label' => 'ลบ', 'href' => '?name=tkknola&file=index2&op=tkknola_del&id=' . $id . '&prefix=' . rawurlencode($post_date), 'confirm' => 'กรณีไม่อนุญาตลบคำขอยกเลิกวันลานี้?', 'cls' => 'btn-outline-danger');
			$show_store_form = true;
		} elseif ($c1 === 'ส่งคืน') {
			$actions[] = array('type' => 'confirm', 'label' => 'ลบ', 'href' => '?name=tkknola&file=index2&op=tkknola_del&id=' . $id . '&prefix=' . rawurlencode($post_date), 'confirm' => 'ยกเลิกคำขอยกเลิกวันลาครั้งนี้ทั้งหมด?', 'cls' => 'btn-outline-danger');
		} elseif ($c1 === '3') {
			if ($orig_tkk6 && intval($orig_tkk6['fix'] ?? 0) === 1 && ($la === 'กิจส่วนตัว' || $la === 'พักผ่อน')) {
				$cancel_file = ((string)($row['tel'] ?? '') === (string)($row['numpoi'] ?? '')) ? 'canceldel' : 'cancel2';
				$actions[] = array('type' => 'link', 'label' => 'จัดการยกเลิก', 'href' => '?name=tkk6&file=' . $cancel_file . '&op=tkk6_edit&id=' . $edit_id, 'cls' => 'btn-warning text-dark');
			} else {
				$show_store_form = true;
			}
		}

		$delete_href = '';
		if ($c1 === '1' && !empty($_SESSION['user_user'])) {
			$delete_href = '?name=tkknola&file=index2&op=tkknola_del&id=' . $id . '&prefix=' . rawurlencode($post_date);
			$has_any_delete = true;
		}

		$items[] = array(
			'id'              => $id,
			'type_label'      => $type_label,
			'type_cls'        => $type_cls,
			'popup_url'       => 'popup2.php?name=tkknola&file=readtkknola_1&id=' . $id,
			'topic_text'      => $topic !== '' ? $topic : $type_label,
			'sender_name'     => trim((string)($row['name'] ?? '')),
			'sender_time'     => ($post_date !== '') ? trim((string)ThaiTimeConvert($post_date, '', '2')) : '',
			'passer_name'     => trim((string)($row['namecom'] ?? '')),
			'passer_time'     => !empty($row['update_date']) ? trim((string)ThaiTimeConvert($row['update_date'], '', '2')) : '',
			'status_label'    => $status_label,
			'status_cls'      => $status_cls,
			'actions'         => $actions,
			'show_store_form' => $show_store_form,
			'is_archived'     => ($row_cat === 'o'),
			'delete_href'     => $delete_href,
		);
	}
}
$db->closedb();

$subtitle_parts = array();
if ($yearla_name !== '') $subtitle_parts[] = 'ปีงบประมาณ ' . $yearla_name;
$subtitle_parts[] = 'ทั้งหมด ' . number_format($SUMPAGE) . ' รายการ';
?>
<div class="container-xl py-3 px-2 px-md-3">
<?php
if (function_exists('mo_ui_page_header')) {
	mo_ui_page_header(
		'ทะเบียนยกเลิกวันลารอดำเนินการ',
		implode(' · ', $subtitle_parts),
		array(
			array('label' => '← กลับหน้าหลัก', 'href' => 'index.php', 'class' => 'btn-outline-secondary'),
		)
	);
} else {
	echo '<h4 class="fw-bold mb-3">ทะเบียนยกเลิกวันลารอดำเนินการ</h4>';
}
?>

	<?php if (empty($items)): ?>
		<div class="card border-0 shadow-sm">
			<div class="card-body text-center text-muted py-5">ไม่มีรายการเอกสารยกเลิกวันลารอดำเนินการ</div>
		</div>
	<?php else: ?>
		<!-- เดสก์ท็อป -->
		<div class="card shadow-sm border d-none d-lg-block">
			<div class="table-responsive">
				<table class="table table-hover table-striped table-bordered align-middle mb-0 small">
					<thead class="table-light">
						<tr>
							<th class="text-center" style="width:140px;">ประเภท</th>
							<th>เรื่อง</th>
							<th class="text-center" style="width:190px;">ผู้ส่งเรื่อง</th>
							<th class="text-center" style="width:190px;">ผู้ผ่านเรื่อง</th>
							<th class="text-center" style="width:160px;">สถานะ</th>
							<th class="text-center" style="width:195px;">แฟ้มเสนอ</th>
							<?php if ($has_any_delete): ?>
								<th class="text-center" style="width:85px;">ลบ</th>
							<?php endif; ?>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($items as $it): ?>
						<tr>
							<td class="text-center text-nowrap">
								<span class="badge rounded-pill <?= mo_e($it['type_cls']) ?>"><?= mo_e($it['type_label']) ?></span>
							</td>
							<td>
								<a href="javascript:NewWindow('<?= mo_e($it['popup_url']) ?>','acepopup','1024','720','center','front');" class="fw-semibold text-decoration-none">
									<?= mo_e($it['topic_text']) ?>
								</a>
							</td>
							<td class="text-center">
								<div class="fw-semibold text-dark"><?= mo_e($it['sender_name'] !== '' ? $it['sender_name'] : '-') ?></div>
								<?php if ($it['sender_time'] !== ''): ?>
									<div class="text-muted" style="font-size:11.5px;"><?= mo_e($it['sender_time']) ?></div>
								<?php endif; ?>
							</td>
							<td class="text-center">
								<?php if ($it['passer_name'] !== '' || $it['passer_time'] !== ''): ?>
									<?php if ($it['passer_name'] !== ''): ?>
										<div class="fw-semibold text-dark"><?= mo_e($it['passer_name']) ?></div>
									<?php endif; ?>
									<?php if ($it['passer_time'] !== ''): ?>
										<div class="text-muted" style="font-size:11.5px;"><?= mo_e($it['passer_time']) ?></div>
									<?php endif; ?>
								<?php else: ?>
									<span class="text-muted">-</span>
								<?php endif; ?>
							</td>
							<td class="text-center text-nowrap">
								<span class="badge rounded-pill <?= mo_e($it['status_cls']) ?>"><?= mo_e($it['status_label']) ?></span>
							</td>
							<td class="text-center text-nowrap">
								<div class="d-inline-flex flex-wrap align-items-center justify-content-center gap-1">
								<?php foreach ($it['actions'] as $act): ?>
									<?php if ($act['type'] === 'link'): ?>
										<a href="<?= mo_e($act['href']) ?>" class="btn <?= mo_e($act['cls']) ?> btn-sm fw-semibold px-3 text-nowrap"><?= mo_e($act['label']) ?></a>
									<?php elseif ($act['type'] === 'confirm'): ?>
										<a href="javascript:Confirm('<?= mo_e($act['href']) ?>','<?= mo_e($act['confirm']) ?>');" class="btn <?= mo_e($act['cls']) ?> btn-sm fw-semibold px-3 text-nowrap"><?= mo_e($act['label']) ?></a>
									<?php endif; ?>
								<?php endforeach; ?>
								<?php if ($it['show_store_form'] && !$it['is_archived']): ?>
									<form name="myform" method="post" action="?name=tkknola&amp;file=tabain2&amp;op=tkknola_edit&amp;action=edit&amp;id=<?= $it['id'] ?>" enctype="multipart/form-data" class="m-0 d-inline-block">
										<input type="hidden" name="CATEGORY" value="o">
										<input type="hidden" name="COMMENT1" value="จัดเก็บ">
										<button type="submit" name="submit" value="จัดเก็บ" class="btn btn-success btn-sm fw-semibold px-3 text-nowrap">จัดเก็บ</button>
									</form>
								<?php endif; ?>
								<?php if ($it['is_archived']): ?>
									<span class="badge rounded-pill text-bg-success">✓ จัดเก็บแล้ว</span>
								<?php elseif (empty($it['actions']) && !$it['show_store_form']): ?>
									<span class="text-muted">-</span>
								<?php endif; ?>
								</div>
							</td>
							<?php if ($has_any_delete): ?>
							<td class="text-center text-nowrap">
								<?php if ($it['delete_href'] !== ''): ?>
									<a href="javascript:Confirm('<?= mo_e($it['delete_href']) ?>','คุณมั่นใจในการลบหัวข้อนี้ ?');" class="btn btn-outline-danger btn-sm fw-semibold px-2 text-nowrap">ลบ</a>
								<?php else: ?>
									<span class="text-muted">-</span>
								<?php endif; ?>
							</td>
							<?php endif; ?>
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
							<span class="badge rounded-pill <?= mo_e($it['type_cls']) ?>"><?= mo_e($it['type_label']) ?></span>
							<span class="badge rounded-pill <?= mo_e($it['status_cls']) ?>"><?= mo_e($it['status_label']) ?></span>
						</div>

						<div class="mb-2">
							<a href="javascript:NewWindow('<?= mo_e($it['popup_url']) ?>','acepopup','1024','720','center','front');" class="fw-bold text-primary text-decoration-none d-inline-block" style="font-size:1.02rem;line-height:1.4;">
								<?= mo_e($it['topic_text']) ?>
							</a>
						</div>

						<div class="bg-light-subtle border rounded-2 px-3 py-2 small">
							<div class="mb-1">
								<span class="text-muted">ผู้ส่งเรื่อง:</span>
								<span class="fw-semibold text-dark"><?= mo_e($it['sender_name'] !== '' ? $it['sender_name'] : '-') ?></span>
								<?php if ($it['sender_time'] !== ''): ?>
									<span class="text-muted ms-1">(<?= mo_e($it['sender_time']) ?>)</span>
								<?php endif; ?>
							</div>
							<div>
								<span class="text-muted">ผู้ผ่านเรื่อง:</span>
								<?php if ($it['passer_name'] !== '' || $it['passer_time'] !== ''): ?>
									<span class="fw-semibold text-dark"><?= mo_e($it['passer_name'] !== '' ? $it['passer_name'] : '-') ?></span>
									<?php if ($it['passer_time'] !== ''): ?>
										<span class="text-muted ms-1">(<?= mo_e($it['passer_time']) ?>)</span>
									<?php endif; ?>
								<?php else: ?>
									<span class="text-muted">-</span>
								<?php endif; ?>
							</div>
						</div>

						<div class="pt-3 mt-2 border-top d-flex flex-wrap justify-content-center align-items-center gap-2">
							<?php foreach ($it['actions'] as $act): ?>
								<?php if ($act['type'] === 'link'): ?>
									<a href="<?= mo_e($act['href']) ?>" class="btn <?= mo_e($act['cls']) ?> btn-sm fw-semibold px-4"><?= mo_e($act['label']) ?></a>
								<?php elseif ($act['type'] === 'confirm'): ?>
									<a href="javascript:Confirm('<?= mo_e($act['href']) ?>','<?= mo_e($act['confirm']) ?>');" class="btn <?= mo_e($act['cls']) ?> btn-sm fw-semibold px-4"><?= mo_e($act['label']) ?></a>
								<?php endif; ?>
							<?php endforeach; ?>
							<?php if ($it['show_store_form'] && !$it['is_archived']): ?>
								<form name="myform" method="post" action="?name=tkknola&amp;file=tabain2&amp;op=tkknola_edit&amp;action=edit&amp;id=<?= $it['id'] ?>" enctype="multipart/form-data" class="m-0 d-inline-block">
									<input type="hidden" name="CATEGORY" value="o">
									<input type="hidden" name="COMMENT1" value="จัดเก็บ">
									<button type="submit" name="submit" value="จัดเก็บ" class="btn btn-success btn-sm fw-semibold px-4">จัดเก็บ</button>
								</form>
							<?php endif; ?>
							<?php if ($it['is_archived']): ?>
								<span class="badge rounded-pill text-bg-success px-3 py-2">✓ จัดเก็บแล้ว</span>
							<?php endif; ?>
							<?php if ($it['delete_href'] !== ''): ?>
								<a href="javascript:Confirm('<?= mo_e($it['delete_href']) ?>','คุณมั่นใจในการลบหัวข้อนี้ ?');" class="btn btn-outline-danger btn-sm fw-semibold px-3">ลบ</a>
							<?php endif; ?>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<?php if ($totalpage > 1): ?>
		<div class="text-center mt-3 small">
			<?php
			SplitPage($page, $totalpage, "?name=tkknola&op=tkknola_read&category=" . urlencode($cat_param));
			echo $ShowSumPages ?? '';
			echo $ShowPages ?? '';
			?>
		</div>
	<?php endif; ?>
</div>
<meta http-equiv="refresh" content="60;url=?name=tkknola&amp;op=tkknola_read&amp;category=<?= $cur_uid ?>">
