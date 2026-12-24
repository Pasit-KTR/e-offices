<?php
$is_admin = !empty($_SESSION['admin_user']);
if ($is_admin) {
	CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd'] ?? '');
} else {
	CheckUser($_SESSION['user_user'] ?? '', $_SESSION['user_pwd'] ?? '');
}

$op = trim((string)($_GET['op'] ?? ''));
$action = trim((string)($_GET['action'] ?? ''));

if ($op === 'tkk6_read') {
	if ($is_admin || CheckLevelUser($_SESSION['user_user'] ?? '', $op)) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);

		$yearla_name = '';
		$res_yl = $db->select_query("SELECT name FROM " . TB_YEARLA_CAT . " ORDER BY id DESC LIMIT 1");
		if ($res_yl && ($yl = $db->fetch($res_yl))) {
			$yearla_name = trim((string)($yl['name'] ?? ''));
		}
		if ($yearla_name === '' && !empty($arr['year']['name'])) {
			$yearla_name = trim((string)$arr['year']['name']);
		}
		$yl_esc = mysql_real_escape_string($yearla_name);

		$cat_id = intval($_GET['cat'] ?? 0);
		$target_user = array();
		if ($cat_id > 0) {
			$res_tu = $db->select_query("SELECT id, category_name, posit, school, status, level FROM " . TB_user . " WHERE id='{$cat_id}' LIMIT 1");
			$target_user = $res_tu ? ($db->fetch($res_tu) ?: array()) : array();
		}
		$target_is_school = function_exists('mo_is_school_director_user')
			? mo_is_school_director_user($target_user)
			: (intval($target_user['status'] ?? 0) === 4 || intval($target_user['level'] ?? 0) === 3);

		$where_parts = array();
		if ($cat_id > 0) {
			$where_parts[] = "cat='{$cat_id}'";
		}
		if ($yearla_name !== '') {
			$where_parts[] = "yearla='{$yl_esc}'";
		}
		$where_sql = !empty($where_parts) ? implode(' AND ', $where_parts) : '1=1';

		$limit = 15;
		$SUMPAGE = intval($db->num_rows(TB_TKK6, 'id', $where_sql));
		$page = max(1, intval($_GET['page'] ?? 1));
		$totalpage = $SUMPAGE > 0 ? (int)ceil($SUMPAGE / $limit) : 1;
		if ($page > $totalpage) $page = $totalpage;
		$goto = ($page - 1) * $limit;

		$rows = array();
		$handler_ids = array();
		$res_t = $db->select_query("SELECT * FROM " . TB_TKK6 . " WHERE {$where_sql} ORDER BY id DESC LIMIT {$goto}, {$limit}");
		while ($res_t && ($r = $db->fetch($res_t))) {
			$rows[] = $r;
			$hid = intval($r['category'] ?? 0);
			if ($hid > 0) $handler_ids[$hid] = $hid;
		}

		$handlers_map = array();
		if (!empty($handler_ids)) {
			$in_ids = implode(',', array_values($handler_ids));
			$res_h = $db->select_query("SELECT id, category_name FROM " . TB_user . " WHERE id IN ({$in_ids})");
			while ($res_h && ($hr = $db->fetch($res_h))) {
				$handlers_map[intval($hr['id'])] = trim((string)($hr['category_name'] ?? ''));
			}
		}
		$db->closedb();

		$person_name = trim((string)($target_user['category_name'] ?? ''));
		$person_sub = array();
		if (!empty($target_user['posit'])) $person_sub[] = trim((string)$target_user['posit']);
		if ($target_is_school && !empty($target_user['school'])) $person_sub[] = '🏫 ' . trim((string)$target_user['school']);
		if ($yearla_name !== '') $person_sub[] = 'ปีงบประมาณ ' . $yearla_name;

		$back_href = $target_is_school ? '?name=tkk6&file=userschool' : '?name=tkk6&file=userkm';
		$back_label = $target_is_school ? '← กลับสถิติการลา (ผอ.สถานศึกษา)' : '← กลับสถิติการลา (สำนักงาน)';
?>
<div class="container-xl py-3 px-2 px-md-3">
<?php
		mo_ui_page_header(
			'ใบลารายบุคคล' . ($person_name !== '' ? ' : ' . $person_name : ''),
			implode(' · ', $person_sub),
			array(
				array('label' => $back_label, 'href' => $back_href, 'class' => 'btn-outline-secondary'),
			)
		);

		mo_ui_card_start('รายการใบลาทั้งหมด (' . number_format($SUMPAGE) . ' รายการ)');
		if (empty($rows)) {
			mo_ui_empty('ไม่พบรายการใบลาในปีงบประมาณ ' . $yearla_name);
		} else {
			mo_ui_table_start(array(
				array('label' => 'ที่', 'class' => 'text-center', 'width' => '48'),
				'เจ้าของเรื่อง',
				'ประเภท / เรื่อง',
				array('label' => 'ว/ด/ป ที่ลา', 'class' => 'text-center'),
				array('label' => 'จำนวน (วัน)', 'class' => 'text-center', 'width' => '90'),
				array('label' => 'สถานะ / ผู้ดำเนินการ', 'class' => 'text-center', 'width' => '180'),
				array('label' => 'ยกเลิก', 'class' => 'text-center', 'width' => '82'),
				array('label' => 'แก้ไข', 'class' => 'text-center', 'width' => '82'),
			), 'table table-hover table-striped table-bordered align-middle mb-0 small');

			$no = $goto + 1;
			$has_user_session = !empty($_SESSION['user_user']) || $is_admin;
			foreach ($rows as $r) {
				$rid = intval($r['id'] ?? 0);
				$la = trim((string)($r['la'] ?? ''));
				$topic = trim((string)($r['topic'] ?? ''));
				if ($topic === '' && $la !== '') $topic = 'ลา' . $la;
				$view_file = ($la === 'พักผ่อน') ? 'readtkk6' : 'readtkk6_1';

				$t1 = !empty($r['date1']) ? strtotime($r['date1']) : false;
				$t2 = !empty($r['date2']) ? strtotime($r['date2']) : false;
				$date_range = ($t1 ? thai_date_short($t1) : '-') . ' - ' . ($t2 ? thai_date_short($t2) : '-');

				$c1 = trim((string)($r['comment1'] ?? ''));
				$cat_code = trim((string)($r['category'] ?? ''));
				$handler_name = isset($handlers_map[intval($cat_code)]) ? $handlers_map[intval($cat_code)] : '';
				if ($handler_name === '') {
					if ($cat_code === 'LA_SCH') $handler_name = 'จนท.วันลา (ผอ.สถานศึกษา)';
					elseif ($cat_code === 'LA_POOL') $handler_name = 'จนท.วันลา (สำนักงาน)';
				}

				$st_lbl = $c1 !== '' ? $c1 : 'แฟ้มดำเนินการไม่ได้';
				$st_cls = 'text-bg-secondary';
				if ($c1 === '') {
					$st_cls = 'text-bg-danger';
				} elseif ($c1 === 'อนุญาต') {
					$st_cls = 'text-bg-success';
				} elseif ($c1 === 'ไม่อนุญาต') {
					$st_cls = 'text-bg-danger';
				} elseif ($c1 === 'ส่งคืน') {
					$st_lbl = 'แก้ไข';
					$st_cls = 'text-bg-warning text-dark';
				} elseif ($c1 === '3' || $c1 === '4') {
					$st_lbl = $target_is_school ? 'จนท.วันลา (ผอ.สถานศึกษา)' : 'เจ้าหน้าที่วันลา';
					$st_cls = 'text-bg-info text-dark';
				} elseif ($c1 === '1' || $c1 === '2') {
					$st_lbl = 'เสนอแฟ้มลา';
				} elseif ($c1 === '5' || $c1 === '6') {
					$st_lbl = 'เสนอ ผอ.กลุ่ม';
					$st_cls = 'text-bg-primary';
				} elseif ($c1 === '7' || $c1 === '8') {
					$st_lbl = 'เสนอ รอง ผอ.เขต';
					$st_cls = 'text-bg-primary';
				} elseif ($c1 === '9' || $c1 === '10') {
					$st_lbl = 'เสนอ ผอ.เขต';
					$st_cls = 'text-bg-primary';
				}

				$type_cls = 'text-bg-light border text-dark';
				if ($la === 'ป่วย') $type_cls = 'text-bg-danger-subtle text-danger border border-danger-subtle';
				elseif ($la === 'กิจส่วนตัว') $type_cls = 'text-bg-warning-subtle text-warning-emphasis border border-warning-subtle';
				elseif ($la === 'คลอดบุตร') $type_cls = 'text-bg-info-subtle text-info-emphasis border border-info-subtle';
				elseif ($la === 'พักผ่อน') $type_cls = 'text-bg-success-subtle text-success border border-success-subtle';

				$can_del = $has_user_session && ($c1 === 'อนุญาต' || $c1 === '');
				$edit_href = '';
				if ($c1 === 'อนุญาต' && $la === 'กิจส่วนตัว') {
					$edit_href = '?name=tkk6&file=cancel1&op=tkk6_edit&id=' . $rid;
				} elseif ($c1 === 'อนุญาต' && $la === 'พักผ่อน') {
					$edit_href = '?name=tkk6&file=cancel3&op=tkk6_edit&id=' . $rid;
				}
				$del_href = '?name=tkk6&file=index2&op=tkk6_del&id=' . $rid . '&prefix=' . urlencode((string)($r['post_date'] ?? ''));
?>
		<tr>
			<td class="text-center text-muted fw-semibold"><?=$no++;?></td>
			<td class="fw-semibold text-dark"><?=mo_e($r['name'] ?? '-');?></td>
			<td>
				<?php if ($la !== ''): ?><span class="badge rounded-pill <?=$type_cls;?> me-1">ลา<?=mo_e($la);?></span><?php endif; ?>
				<a href="?name=tkk6&amp;file=<?=$view_file;?>&amp;id=<?=$rid;?>" target="_blank" class="text-decoration-none fw-semibold"><?=mo_e($topic);?></a>
			</td>
			<td class="text-center text-nowrap"><?=mo_e($date_range);?></td>
			<td class="text-center fw-semibold text-primary"><?=mo_e($r['numpoi'] ?? '0');?></td>
			<td class="text-center">
				<div><span class="badge rounded-pill <?=$st_cls;?>"><?=mo_e($st_lbl);?></span></div>
				<?php if ($handler_name !== ''): ?><div class="text-muted mt-1" style="font-size:11px;"><?=mo_e($handler_name);?></div><?php endif; ?>
			</td>
			<td class="text-center text-nowrap">
				<?php if ($can_del): ?>
					<a href="<?=mo_e($del_href);?>" onclick="return confirm('ยกเลิกวันลาครั้งนี้ทั้งหมด?');" class="btn btn-outline-danger btn-sm py-0 px-2 fw-semibold">🗑️ ลบ</a>
				<?php else: ?>
					<span class="text-muted">-</span>
				<?php endif; ?>
			</td>
			<td class="text-center text-nowrap">
				<?php if ($edit_href !== ''): ?>
					<a href="<?=mo_e($edit_href);?>" class="btn btn-outline-primary btn-sm py-0 px-2 fw-semibold">✏️ แก้ไข</a>
				<?php else: ?>
					<span class="text-muted">-</span>
				<?php endif; ?>
			</td>
		</tr>
<?php
			}
			mo_ui_table_end();
			mo_ui_pagination($page, $totalpage, '?name=tkk6&file=checkperson&op=tkk6_read&cat=' . $cat_id);
		}
		mo_ui_card_end();
?>
</div>
<?php
	} else {
		echo $PermissionFalse;
	}
} elseif ($op === 'tkk6_del' && $action === 'multidel') {
	if ($is_admin || CheckLevel($_SESSION['user_user'] ?? '', $op)) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		foreach ((array)($_POST['list'] ?? array()) as $value) {
			$vid = intval($value);
			if ($vid <= 0) continue;
			$res_d = $db->select_query("SELECT id, post_date, full_text FROM " . TB_TKK6 . " WHERE id='{$vid}' LIMIT 1");
			$row_d = $res_d ? $db->fetch($res_d) : false;
			$db->del(TB_TKK6, " id='{$vid}' ");
			if ($row_d) {
				if (!empty($row_d['post_date'])) @unlink("tkk6data/" . basename((string)$row_d['post_date']) . ".txt");
				if (!empty($row_d['full_text'])) @unlink(DATA_DIR . "/tkk6/" . basename((string)$row_d['full_text']));
			}
		}
		$db->closedb();
		mo_ui_result_card('ลบข้อมูลใบลาเรียบร้อยแล้ว', '?name=user&file=main', 'success', 1);
	} else {
		echo $PermissionFalse;
	}
} elseif ($op === 'tkk6_del') {
	if ($is_admin || CheckLevel($_SESSION['user_user'] ?? '', $op)) {
		$del_id = intval($_GET['id'] ?? 0);
		if ($del_id > 0) {
			$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
			$res_d = $db->select_query("SELECT id, post_date, full_text FROM " . TB_TKK6 . " WHERE id='{$del_id}' LIMIT 1");
			$row_d = $res_d ? $db->fetch($res_d) : false;
			$db->del(TB_TKK6, " id='{$del_id}' ");
			if ($row_d) {
				if (!empty($row_d['post_date'])) @unlink("tkk6data/" . basename((string)$row_d['post_date']) . ".txt");
				if (!empty($row_d['full_text'])) @unlink(DATA_DIR . "/tkk6/" . basename((string)$row_d['full_text']));
			}
			$db->closedb();
		}
		mo_ui_result_card('ลบข้อมูลใบลาเรียบร้อยแล้ว', '?name=tkk6&file=index', 'success', 1);
	} else {
		echo $PermissionFalse;
	}
}
?>
