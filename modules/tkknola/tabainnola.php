<?php
$is_admin = !empty($_SESSION['admin_user']);
if ($is_admin) {
	CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd'] ?? '');
} else {
	CheckUser($_SESSION['user_user'] ?? '', $_SESSION['user_pwd'] ?? '');
}

$op = trim((string)($_GET['op'] ?? 'tkknola_read'));
if ($op === '' || $op === 'tkknola_read') {
	if ($is_admin || CheckLevelUser($_SESSION['user_user'] ?? '', 'tkknola_read')) {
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

		$where_sql = ($yearla_name !== '') ? "yearla='{$yl_esc}'" : '1=1';
		$limit = 15;
		$SUMPAGE = intval($db->num_rows(TB_TKKNOLA, 'id', $where_sql));
		$page = max(1, intval($_GET['page'] ?? 1));
		$totalpage = $SUMPAGE > 0 ? (int)ceil($SUMPAGE / $limit) : 1;
		if ($page > $totalpage) $page = $totalpage;
		$goto = ($page - 1) * $limit;

		$rows = array();
		$owner_ids = array();
		$res_n = $db->select_query("SELECT * FROM " . TB_TKKNOLA . " WHERE {$where_sql} ORDER BY id DESC LIMIT {$goto}, {$limit}");
		while ($res_n && ($r = $db->fetch($res_n))) {
			$rows[] = $r;
			$oid = intval($r['cat'] ?? 0);
			if ($oid > 0) $owner_ids[$oid] = $oid;
		}

		$owners_map = array();
		if (!empty($owner_ids)) {
			$in_ids = implode(',', array_values($owner_ids));
			$res_o = $db->select_query("SELECT id, school, status, level FROM " . TB_user . " WHERE id IN ({$in_ids})");
			while ($res_o && ($orow = $db->fetch($res_o))) {
				$owners_map[intval($orow['id'])] = $orow;
			}
		}
		$db->closedb();
?>
<div class="container-xl py-3 px-2 px-md-3">
<?php
		mo_ui_page_header(
			'ทะเบียนขอยกเลิกวันลา',
			'รายการขอยกเลิกวันลา ปีงบประมาณ ' . $yearla_name
		);

		mo_ui_card_start('รายการขอยกเลิกวันลา (' . number_format($SUMPAGE) . ' รายการ)');
		if (empty($rows)) {
			mo_ui_empty('ไม่พบรายการขอยกเลิกวันลาในปีงบประมาณ ' . $yearla_name);
		} else {
			mo_ui_table_start(array(
				array('label' => 'ที่', 'class' => 'text-center', 'width' => '52'),
				'เรื่อง',
				'ผู้ส่งเรื่อง',
				'ผู้ผ่านเรื่อง',
				array('label' => 'สถานะ', 'class' => 'text-center', 'width' => '130'),
				array('label' => 'จัดการ', 'class' => 'text-center', 'width' => '110'),
			), 'table table-hover table-striped table-bordered align-middle mb-0 small');

			$no = $goto + 1;
			$has_user_session = !empty($_SESSION['user_user']) || $is_admin;
			foreach ($rows as $r) {
				$rid = intval($r['id'] ?? 0);
				$oid = intval($r['cat'] ?? 0);
				$owner_row = ($oid > 0 && isset($owners_map[$oid])) ? $owners_map[$oid] : array();
				$is_sch_dir = function_exists('mo_is_school_director_user')
					? mo_is_school_director_user($owner_row)
					: (intval($owner_row['status'] ?? 0) === 4 || intval($owner_row['level'] ?? 0) === 3);
				$sch_name = $is_sch_dir ? trim((string)($owner_row['school'] ?? '')) : '';

				$popup_url = "popup2.php?name=tkknola&file=readtkknola_1&id={$rid}";
				$post_time = !empty($r['post_date']) ? trim((string)ThaiTimeConvert($r['post_date'], '', '')) : '';
				$upd_time = !empty($r['update_date']) ? trim((string)ThaiTimeConvert($r['update_date'], '', '')) : '-';
				$c1 = trim((string)($r['comment1'] ?? ''));
				$is_archived = ($c1 === 'จัดเก็บ' || (string)($r['category'] ?? '') === '2');

				$st_cls = 'text-bg-secondary';
				if ($c1 === 'จัดเก็บ' || $c1 === 'อนุญาต') $st_cls = 'text-bg-success';
				elseif ($c1 === 'ไม่อนุญาต') $st_cls = 'text-bg-danger';
				elseif ($c1 === 'ส่งคืน') $st_cls = 'text-bg-warning text-dark';
				elseif ($c1 !== '') $st_cls = 'text-bg-info text-dark';

				$del_href = '?name=tkknola&file=index2&op=tkknola_del&id=' . $rid . '&prefix=' . urlencode((string)($r['post_date'] ?? ''));
?>
		<tr>
			<td class="text-center text-muted fw-semibold"><?=$no++;?></td>
			<td>
				<a href="javascript:NewWindow('<?=mo_e($popup_url);?>','acepopup','1024','720','center','front');" class="fw-semibold text-decoration-none"><?=mo_e($r['topic'] ?? 'ขอยกเลิกวันลา');?></a>
			</td>
			<td>
				<div class="fw-semibold text-dark"><?=mo_e($r['name'] ?? '-');?></div>
				<?php if ($sch_name !== ''): ?><div class="text-primary" style="font-size:11.5px;">🏫 <?=mo_e($sch_name);?></div><?php endif; ?>
				<?php if ($post_time !== ''): ?><div class="text-muted" style="font-size:11px;"><?=mo_e($post_time);?></div><?php endif; ?>
			</td>
			<td>
				<div class="text-dark"><?=mo_e(($r['namecom'] ?? '') !== '' ? $r['namecom'] : '-');?></div>
				<div class="text-muted" style="font-size:11px;"><?=mo_e($upd_time);?></div>
			</td>
			<td class="text-center">
				<span class="badge rounded-pill <?=$st_cls;?>"><?=mo_e($c1 !== '' ? $c1 : 'รอดำเนินการ');?></span>
			</td>
			<td class="text-center text-nowrap">
				<?php if ($is_archived): ?>
					<span class="badge rounded-pill text-bg-success">✓ เสร็จสิ้น</span>
				<?php elseif ($has_user_session && $c1 !== 'จัดเก็บ'): ?>
					<a href="<?=mo_e($del_href);?>" onclick="return confirm('คุณมั่นใจในการลบหัวข้อนี้ ?');" class="btn btn-outline-danger btn-sm py-0 px-2 fw-semibold">🗑️ ลบ</a>
				<?php else: ?>
					<span class="text-muted">-</span>
				<?php endif; ?>
			</td>
		</tr>
<?php
			}
			mo_ui_table_end();
			mo_ui_pagination($page, $totalpage, '?name=tkknola&file=tabainnola&op=tkknola_read');
		}
		mo_ui_card_end();
?>
</div>
<?php
	} else {
		echo $PermissionFalse;
	}
}
?>
