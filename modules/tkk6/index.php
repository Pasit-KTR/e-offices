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
$op = trim((string)($_GET['op'] ?? ''));
$ProcessOutput = '';

if ($op === 'tkk6_read') {
	if (CheckLevelUser($_SESSION['user_user'], $op)) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);

		$safe_user = mysql_real_escape_string((string)$_SESSION['user_user']);
		$res_u = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='" . $safe_user . "' LIMIT 1");
		$arr['user'] = $res_u ? ($db->fetch($res_u) ?: array()) : array();
		$cur_uid = intval($arr['user']['id'] ?? 0);
		$cur_ustatus = intval($arr['user']['status'] ?? 0);

		$yearla_name = '';
		$res_yl = $db->select_query("SELECT name FROM " . TB_YEARLA_CAT . " ORDER BY id DESC LIMIT 1");
		if ($res_yl && ($yl = $db->fetch($res_yl))) {
			$yearla_name = trim((string)($yl['name'] ?? ''));
		}

		if (function_exists('mo_ensure_la_school_column')) {
			mo_ensure_la_school_column($db);
		}
		if (function_exists('mo_tkk6_merge_auth_role_flags')) {
			$arr['user'] = mo_tkk6_merge_auth_role_flags($arr['user']);
		}
		$cat_param = trim((string)($_GET['category'] ?? ''));
		$is_office_la = function_exists('mo_is_office_leave_officer')
			? mo_is_office_leave_officer($arr['user'])
			: ((string)($arr['user']['la'] ?? '') === '10' || (string)($arr['user']['work'] ?? '') === '10');
		$is_school_la = function_exists('mo_is_school_leave_officer')
			? mo_is_school_leave_officer($arr['user'])
			: ((string)($arr['user']['la_school'] ?? '') === '22' || (string)($arr['user']['work'] ?? '') === '22');
		$is_la_officer = ($is_office_la || $is_school_la);
		$SQLwhere = '';
		$SQLwhere2 = '';
		if ($cat_param !== '') {
			if (function_exists('mo_tkk6_inbox_where_sql')) {
				$SQLwhere = " (" . mo_tkk6_inbox_where_sql($cat_param, $arr['user'], TB_user) . ") ";
			} else {
				$cat_esc = mysql_real_escape_string($cat_param);
				$user_tbl_sql = TB_user;
				if ($is_la_officer) {
					$SQLwhere = " (category='{$cat_esc}' OR category='LA_POOL' OR (comment1 IN ('3','4') AND (category IN ('LA_POOL','0','') OR category NOT IN (SELECT id FROM {$user_tbl_sql} WHERE (la='10' OR work='10') AND status='1')))) ";
				} else {
					$SQLwhere = " (category='{$cat_esc}' AND comment1 NOT IN ('3','4')) ";
				}
			}
			$SQLwhere2 = " WHERE " . $SQLwhere;
		}

		$limit = 10;
		$SUMPAGE = intval($db->num_rows(TB_TKK6, "id", $SQLwhere));
		$page = intval($_GET['page'] ?? 1);
		if ($page < 1) $page = 1;
		$rt = $SUMPAGE % $limit;
		$totalpage = ($rt != 0) ? (int)floor($SUMPAGE / $limit) + 1 : (int)floor($SUMPAGE / $limit);
		if ($totalpage > 0 && $page > $totalpage) $page = $totalpage;
		$goto = ($page - 1) * $limit;

		$items = array();
		$has_any_cancel = false;
		$res_rows = $db->select_query("SELECT * FROM " . TB_TKK6 . " {$SQLwhere2} ORDER BY id DESC LIMIT {$goto}, {$limit}");
		$raw_rows = array();
		$owner_ids_map = array();
		if ($res_rows) {
			while ($row = $db->fetch($res_rows)) {
				$raw_rows[] = $row;
				$oid = intval($row['cat'] ?? 0);
				if ($oid > 0) {
					$owner_ids_map[$oid] = $oid;
				}
			}
		}
		$owners_map = array();
		if (!empty($owner_ids_map)) {
			$oid_in = implode(',', array_values($owner_ids_map));
			$q_owners = $db->select_query("SELECT id, status, level, school FROM " . TB_user . " WHERE id IN ({$oid_in})");
			while ($q_owners && ($orow = $db->fetch($q_owners))) {
				$owners_map[intval($orow['id'] ?? 0)] = $orow;
			}
		}
		foreach ($raw_rows as $row) {
			$id = intval($row['id'] ?? 0);
			$la = trim((string)($row['la'] ?? ''));
			$topic = trim((string)($row['topic'] ?? ''));
			$c1 = trim((string)($row['comment1'] ?? ''));
			$row_cat = trim((string)($row['category'] ?? ''));
			$post_date = trim((string)($row['post_date'] ?? ''));
			$owner_id_row = intval($row['cat'] ?? 0);
			$owner_row = ($owner_id_row > 0 && isset($owners_map[$owner_id_row])) ? $owners_map[$owner_id_row] : array();
			$row_is_school_dir = ($row_cat === 'LA_SCH') || (function_exists('mo_is_school_director_user') ? mo_is_school_director_user($owner_row) : (intval($owner_row['status'] ?? 0) === 4 || (string)($owner_row['level'] ?? '') === '3'));
			$sender_school = $row_is_school_dir ? trim((string)($owner_row['school'] ?? '')) : '';

				// ประเภทการลา (Zero-image badge)
				$type_label = ($la !== '') ? ('ลา' . $la) : 'การลา';
				$type_cls = 'text-bg-secondary-subtle text-secondary border';
				if ($la === 'ป่วย') {
					$type_cls = 'text-bg-danger-subtle text-danger border border-danger-subtle';
				} elseif ($la === 'กิจส่วนตัว') {
					$type_cls = 'text-bg-warning-subtle text-warning-emphasis border border-warning-subtle';
				} elseif ($la === 'คลอดบุตร') {
					$type_cls = 'text-bg-info-subtle text-info-emphasis border border-info-subtle';
				} elseif ($la === 'พักผ่อน') {
					$type_cls = 'text-bg-success-subtle text-success border border-success-subtle';
				}

				// ลิงก์ popup รายละเอียดใบลา
				if ($la === 'พักผ่อน') {
					$popup_url = "popup2.php?name=tkk6&file=readtkk6&id=" . $id;
					$topic_text = 'ลา' . $la;
				} else {
					$popup_url = "popup2.php?name=tkk6&file=readtkk6_1&id=" . $id;
					$topic_text = ($topic !== '') ? $topic : $type_label;
				}

				// ผู้ส่งเรื่อง & ผู้ผ่านเรื่อง
				$sender_name = trim((string)($row['name'] ?? ''));
				$sender_time = ($post_date !== '') ? trim((string)ThaiTimeConvert($post_date, '', '2')) : '';
				$passer_name = trim((string)($row['namecom'] ?? ''));
				$passer_time = !empty($row['update_date']) ? trim((string)ThaiTimeConvert($row['update_date'], '', '2')) : '';

				// สถานะเอกสาร
				$status_label = ($c1 !== '') ? $c1 : '-';
				$status_cls = 'text-bg-secondary';
				if ($c1 === 'B') {
					$status_label = 'ผู้รับงานแทน';
					$status_cls = 'text-bg-info text-dark';
				} elseif ($c1 === 'A') {
					$status_label = 'นำส่งผู้รับงานแทน';
					$status_cls = 'text-bg-info text-dark';
				} elseif ($c1 === '2') {
					$status_label = 'รับมอบงาน';
					$status_cls = 'text-bg-secondary';
				} elseif ($c1 === '1') {
					$status_label = 'เสนอแฟ้มลา';
					$status_cls = 'text-bg-secondary';
				} elseif ($c1 === '3' || $c1 === '4') {
					if ($row_is_school_dir) {
						$status_label = 'จนท.วันลา (ผอ.สถานศึกษา)';
						$status_cls = 'text-bg-info text-dark';
					} else {
						$status_label = 'จนท.วันลา (สำนักงาน)';
						$status_cls = 'text-bg-warning text-dark';
					}
				} elseif ($c1 === '5' || $c1 === '6') {
					$status_label = 'เสนอผู้อำนวยการกลุ่ม';
					$status_cls = 'text-bg-primary';
				} elseif ($c1 === '7' || $c1 === '8') {
					$status_label = 'เสนอรองผู้อำนวยการ';
					$status_cls = 'text-bg-primary';
				} elseif ($c1 === '9' || $c1 === '10') {
					$status_label = 'เสนอผู้บริหาร';
					$status_cls = 'text-bg-primary';
				} elseif ($c1 === 'อนุญาต') {
					$status_label = 'อนุญาต';
					$status_cls = 'text-bg-success';
				} elseif ($c1 === 'ไม่อนุญาต') {
					$status_label = 'ไม่อนุญาต';
					$status_cls = 'text-bg-danger';
				} elseif ($c1 === '11' || $c1 === '12' || $c1 === '13') {
					$status_label = 'ขอพบ';
					$status_cls = 'text-bg-danger';
				}

				// ปุ่มดำเนินการ / แฟ้มเสนอ
				$action_type = 'none'; // link | store_form | delete_btn
				$action_label = '';
				$action_href = '';
				$action_confirm = '';

				if ($c1 === 'A') {
					$action_type = 'link';
					$action_label = 'ดำเนินการต่อ';
					$action_href = '?name=tkk6&file=sentmom&op=tkk6_edit&id=' . $id;
				} elseif ($c1 === 'B') {
					$action_type = 'link';
					$action_label = 'ดำเนินการต่อ';
					$action_href = '?name=tkk6&file=sentmomla&op=tkk6_edit&id=' . $id;
				} elseif ($c1 === '2') {
					$action_type = 'link';
					$action_label = 'เสนอแฟ้ม';
					$action_href = '?name=tkk6&file=sent1&op=tkk6_edit&id=' . $id;
				} elseif ($c1 === '1' && $cur_ustatus === 1) {
					$action_type = 'link';
					$action_label = 'เสนอแฟ้ม';
					$action_href = '?name=tkk6&file=sent&op=tkk6_edit&id=' . $id;
				} elseif ($c1 === '1' && $cur_ustatus === 4) {
					$action_type = 'link';
					$action_label = 'ดำเนินการต่อ';
					$action_href = '?name=tkk6&file=sentkru&op=tkk6_edit&id=' . $id;
				} elseif ($c1 === '3') {
					$action_type = 'link';
					$action_label = 'ดำเนินการต่อ';
					$action_href = '?name=tkk6&file=sentturagan&op=tkk6_edit&id=' . $id;
				} elseif ($c1 === '4') {
					$action_type = 'link';
					$action_label = 'ดำเนินการต่อ';
					$action_href = '?name=tkk6&file=sentrest&op=tkk6_edit&id=' . $id;
				} elseif ($c1 === '5') {
					$action_type = 'link';
					$action_label = 'ดำเนินการต่อ';
					$action_href = '?name=tkk6&file=readtwo&op=tkk6_edit&id=' . $id;
				} elseif ($c1 === '6') {
					$action_type = 'link';
					$action_label = 'ดำเนินการต่อ';
					$action_href = '?name=tkk6&file=readtworest&op=tkk6_edit&id=' . $id;
				} elseif ($c1 === '7') {
					$action_type = 'link';
					$action_label = 'ดำเนินการต่อ';
					$action_href = '?name=tkk6&file=readtwo&op=tkk6_edit&id=' . $id;
				} elseif ($c1 === '8') {
					$action_type = 'link';
					$action_label = 'ดำเนินการต่อ';
					$action_href = '?name=tkk6&file=readtworest&op=tkk6_edit&id=' . $id;
				} elseif ($c1 === '9') {
					$action_type = 'link';
					$action_label = 'ดำเนินการต่อ';
					$action_href = '?name=tkk6&file=readod&op=tkk6_edit&id=' . $id;
				} elseif ($c1 === '10') {
					$action_type = 'link';
					$action_label = 'ดำเนินการต่อ';
					$action_href = '?name=tkk6&file=readodrest&op=tkk6_edit&id=' . $id;
				} elseif ($c1 === '11') {
					$action_type = 'link';
					$action_label = 'เสนอแฟ้ม';
					$action_href = '?name=tkk6&file=sent&op=tkk6_edit&id=' . $id;
				} elseif ($c1 === '12') {
					$action_type = 'link';
					$action_label = 'เสนอแฟ้ม';
					$action_href = '?name=tkk6&file=sent1&op=tkk6_edit&id=' . $id;
				} elseif ($c1 === 'อนุญาต') {
					$action_type = 'store_form';
				} elseif ($c1 === 'ไม่อนุญาต' && !empty($_SESSION['user_user'])) {
					$action_type = 'delete_and_store';
					$action_label = 'ลบ';
					$action_href = '?name=tkk6&file=index2&op=tkk6_del&id=' . $id . '&prefix=' . rawurlencode($post_date);
					$action_confirm = 'กรณีไม่อนุญาตลบวันลาออกไป';
				} elseif ($c1 === '13') {
					$action_type = 'delete_btn';
					$action_label = 'ลบ';
					$action_href = '?name=tkk6&file=index2&op=tkk6_del&id=' . $id . '&prefix=' . rawurlencode($post_date);
					$action_confirm = 'คุณมั่นใจในการลบหัวข้อนี้ ?';
				}

				$is_archived = ($row_cat === 'o');

				// สิทธิ์ลบ/ยกเลิก (รายการที่ยังไม่ผ่านการพิจารณาอนุญาต/ไม่อนุญาต)
				$cancel_href = '';
				$cancel_confirm = '';
				$is_owner = (intval($row['cat'] ?? 0) === $cur_uid && $cur_uid > 0);
				if (!empty($_SESSION['user_user']) && !in_array($c1, array('อนุญาต', 'ไม่อนุญาต'), true)) {
					if ($is_owner || in_array($c1, array('11', '12', '13', '1', '2', 'A'), true)) {
						$cancel_href = '?name=tkk6&file=index2&op=tkk6_del&id=' . $id . '&prefix=' . rawurlencode($post_date);
						$cancel_confirm = 'ยืนยันการลบรายการขออนุญาตลานี้หรือไม่?';
					}
				}
				if ($cancel_href !== '') {
					$has_any_cancel = true;
				}

				$items[] = array(
					'id'             => $id,
					'type_label'     => $type_label,
					'type_cls'       => $type_cls,
					'popup_url'      => $popup_url,
					'topic_text'     => $topic_text,
					'sender_name'    => $sender_name,
					'sender_school'  => $sender_school,
					'sender_time'    => $sender_time,
					'passer_name'    => $passer_name,
					'passer_time'    => $passer_time,
					'status_label'   => $status_label,
					'status_cls'     => $status_cls,
					'action_type'    => $action_type,
					'action_label'   => $action_label,
					'action_href'    => $action_href,
					'action_confirm' => $action_confirm,
					'is_archived'    => $is_archived,
					'cancel_href'    => $cancel_href,
					'cancel_confirm' => $cancel_confirm,
				);
		}
		$db->closedb();

		$subtitle_parts = array();
		if ($yearla_name !== '') $subtitle_parts[] = 'ปีงบประมาณ ' . $yearla_name;
		$subtitle_parts[] = 'ทั้งหมด ' . number_format($SUMPAGE) . ' รายการ';
?>
<div class="container-xl py-3 px-2 px-md-3">
<?php
		mo_ui_page_header(
			'ทะเบียนการลารอดำเนินการ',
			implode(' · ', $subtitle_parts),
			array(
				array('label' => '← กลับหน้าหลัก', 'href' => 'index.php', 'class' => 'btn-outline-secondary'),
			)
		);
?>

	<?php if (empty($items)): ?>
		<div class="card border-0 shadow-sm">
			<div class="card-body text-center text-muted py-5">ไม่มีรายการเอกสารการลารอดำเนินการ</div>
		</div>
	<?php else: ?>
		<!-- เดสก์ท็อป (PC) -->
		<div class="card shadow-sm border d-none d-lg-block">
			<div class="table-responsive">
				<table class="table table-hover table-striped table-bordered align-middle mb-0 small">
					<thead class="table-light">
						<tr>
							<th class="text-center" style="width:120px;">ประเภท</th>
							<th>เรื่อง</th>
							<th class="text-center" style="width:190px;">ผู้ส่งเรื่อง</th>
							<th class="text-center" style="width:190px;">ผู้ผ่านเรื่อง</th>
							<th class="text-center" style="width:160px;">สถานะ</th>
							<th class="text-center" style="width:165px;">แฟ้มเสนอ</th>
							<?php if ($has_any_cancel): ?>
								<th class="text-center" style="width:95px;">ยกเลิก</th>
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
								<?php if (!empty($it['sender_school'])): ?>
									<div class="text-primary" style="font-size:11.5px;">🏫 <?= mo_e($it['sender_school']) ?></div>
								<?php endif; ?>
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
								<?php if ($it['action_type'] === 'link'): ?>
									<a href="<?= mo_e($it['action_href']) ?>" class="btn btn-primary btn-sm fw-semibold px-3 text-nowrap"><?= mo_e($it['action_label']) ?></a>
								<?php elseif ($it['action_type'] === 'store_form'): ?>
									<form name="myform" method="post" action="?name=tkk6&amp;file=tabain2&amp;op=tkk6_edit&amp;action=edit&amp;id=<?= $it['id'] ?>" enctype="multipart/form-data" class="m-0 d-inline-block">
										<input type="hidden" name="CATEGORY" value="o">
										<button type="submit" name="submit" value="จัดเก็บ" class="btn btn-success btn-sm fw-semibold px-3 text-nowrap">จัดเก็บ</button>
									</form>
								<?php elseif ($it['action_type'] === 'delete_and_store'): ?>
									<a href="javascript:Confirm('<?= mo_e($it['action_href']) ?>','<?= mo_e($it['action_confirm']) ?>');" class="btn btn-outline-danger btn-sm fw-semibold px-3 text-nowrap"><?= mo_e($it['action_label']) ?></a>
									<form name="myform" method="post" action="?name=tkk6&amp;file=tabain2&amp;op=tkk6_edit&amp;action=edit&amp;id=<?= $it['id'] ?>" enctype="multipart/form-data" class="m-0 d-inline-block">
										<input type="hidden" name="CATEGORY" value="o">
										<button type="submit" name="submit" value="จัดเก็บ" class="btn btn-success btn-sm fw-semibold px-3 text-nowrap">จัดเก็บ</button>
									</form>
								<?php elseif ($it['action_type'] === 'delete_btn'): ?>
									<a href="javascript:Confirm('<?= mo_e($it['action_href']) ?>','<?= mo_e($it['action_confirm']) ?>');" class="btn btn-outline-danger btn-sm fw-semibold px-3 text-nowrap"><?= mo_e($it['action_label']) ?></a>
								<?php endif; ?>
								<?php if ($it['is_archived']): ?>
									<span class="badge rounded-pill text-bg-success">✓ จัดเก็บแล้ว</span>
								<?php elseif ($it['action_type'] === 'none'): ?>
									<span class="text-muted">-</span>
								<?php endif; ?>
								</div>
							</td>
							<?php if ($has_any_cancel): ?>
							<td class="text-center text-nowrap">
								<?php if ($it['cancel_href'] !== ''): ?>
									<a href="javascript:Confirm('<?= mo_e($it['cancel_href']) ?>','<?= mo_e($it['cancel_confirm']) ?>');" class="btn btn-outline-danger btn-sm fw-semibold px-2 text-nowrap">ยกเลิก</a>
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
								<?php if (!empty($it['sender_school'])): ?>
									<span class="text-primary ms-1">(🏫 <?= mo_e($it['sender_school']) ?>)</span>
								<?php endif; ?>
								<?php if ($it['sender_time'] !== ''): ?>
									<span class="text-muted ms-1">(<?= mo_e($it['sender_time']) ?>)</span>
								<?php endif; ?>
							</div>
							<div>
								<span class="text-muted">ผู้ผ่านเรื่อง:</span>
								<?php if ($it['passer_name'] !== '' || $it['passer_time'] !== ''): ?>
									<?php if ($it['passer_name'] !== ''): ?>
										<span class="fw-semibold text-dark"><?= mo_e($it['passer_name']) ?></span>
									<?php endif; ?>
									<?php if ($it['passer_time'] !== ''): ?>
										<span class="text-muted ms-1">(<?= mo_e($it['passer_time']) ?>)</span>
									<?php endif; ?>
								<?php else: ?>
									<span class="text-muted">-</span>
								<?php endif; ?>
							</div>
						</div>

						<?php if ($it['action_type'] !== 'none' || $it['is_archived'] || $it['cancel_href'] !== ''): ?>
							<div class="pt-3 mt-2 border-top d-flex flex-wrap justify-content-center align-items-center gap-2">
								<?php if ($it['action_type'] === 'link'): ?>
									<a href="<?= mo_e($it['action_href']) ?>" class="btn btn-primary btn-sm fw-semibold px-4"><?= mo_e($it['action_label']) ?></a>
								<?php elseif ($it['action_type'] === 'store_form'): ?>
									<form name="myform" method="post" action="?name=tkk6&amp;file=tabain2&amp;op=tkk6_edit&amp;action=edit&amp;id=<?= $it['id'] ?>" enctype="multipart/form-data" class="m-0 d-inline-block">
										<input type="hidden" name="CATEGORY" value="o">
										<button type="submit" name="submit" value="จัดเก็บ" class="btn btn-success btn-sm fw-semibold px-4">จัดเก็บ</button>
									</form>
								<?php elseif ($it['action_type'] === 'delete_and_store'): ?>
									<a href="javascript:Confirm('<?= mo_e($it['action_href']) ?>','<?= mo_e($it['action_confirm']) ?>');" class="btn btn-outline-danger btn-sm fw-semibold px-4"><?= mo_e($it['action_label']) ?></a>
									<form name="myform" method="post" action="?name=tkk6&amp;file=tabain2&amp;op=tkk6_edit&amp;action=edit&amp;id=<?= $it['id'] ?>" enctype="multipart/form-data" class="m-0 d-inline-block">
										<input type="hidden" name="CATEGORY" value="o">
										<button type="submit" name="submit" value="จัดเก็บ" class="btn btn-success btn-sm fw-semibold px-4">จัดเก็บ</button>
									</form>
								<?php elseif ($it['action_type'] === 'delete_btn'): ?>
									<a href="javascript:Confirm('<?= mo_e($it['action_href']) ?>','<?= mo_e($it['action_confirm']) ?>');" class="btn btn-outline-danger btn-sm fw-semibold px-4"><?= mo_e($it['action_label']) ?></a>
								<?php endif; ?>
								<?php if ($it['is_archived']): ?>
									<span class="badge rounded-pill text-bg-success px-3 py-2">✓ จัดเก็บแล้ว</span>
								<?php endif; ?>
								<?php if ($it['cancel_href'] !== ''): ?>
									<a href="javascript:Confirm('<?= mo_e($it['cancel_href']) ?>','<?= mo_e($it['cancel_confirm']) ?>');" class="btn btn-outline-danger btn-sm fw-semibold px-3">ยกเลิก</a>
								<?php endif; ?>
							</div>
						<?php endif; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<?php if ($totalpage > 1): ?>
		<div class="text-center mt-3 small">
			<?php
			SplitPage($page, $totalpage, "?name=tkk6&op=tkk6_read&category=" . urlencode($cat_param));
			echo $ShowSumPages ?? '';
			echo $ShowPages ?? '';
			?>
		</div>
	<?php endif; ?>
</div>
<meta http-equiv="refresh" content="60;url=?name=tkk6&amp;op=tkk6_read&amp;category=<?= $cur_uid ?>">
<?php
	} else {
		$ProcessOutput = $PermissionFalse ?? '';
		echo $ProcessOutput;
	}
}
?>