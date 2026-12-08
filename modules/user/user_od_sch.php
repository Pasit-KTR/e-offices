<?php
// ข้อมูลการติดต่อโรงเรียนในสังกัด (หน้าสาธารณะในแถบนำทาง — ไม่แสดงเบอร์ส่วนตัวผู้บริหาร)
$search_raw = trim((string)($_REQUEST['search'] ?? ''));
$search_esc = mysql_real_escape_string($search_raw);
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 100;

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);

$where = "u.level = '3' AND u.status = '4'";
if ($search_raw !== '') {
	$where .= " AND (u.category_name LIKE '%{$search_esc}%' OR u.school LIKE '%{$search_esc}%' OR s.name LIKE '%{$search_esc}%' OR s.address2 LIKE '%{$search_esc}%')";
}

$cnt_res = $db->select_query("SELECT COUNT(*) AS cnt FROM " . TB_user . " u LEFT JOIN " . TB_usersch . " s ON s.id = u.sangkad WHERE {$where}");
$cnt_row = $cnt_res ? $db->fetch($cnt_res) : array('cnt' => 0);
$total_rows = intval($cnt_row['cnt'] ?? 0);
$totalpage = max(1, (int)ceil($total_rows / $limit));
if ($page > $totalpage) $page = $totalpage;
$goto = ($page - 1) * $limit;

$res_list = $db->select_query(
	"SELECT u.id, u.category_name, u.posit, u.pic, u.update_date, "
	. "s.name AS school_name, s.address2 AS school_addr, s.email AS school_tel, s.website AS school_web "
	. "FROM " . TB_user . " u "
	. "LEFT JOIN " . TB_usersch . " s ON s.id = u.sangkad "
	. "WHERE {$where} "
	. "ORDER BY u.sangkad ASC, u.id ASC "
	. "LIMIT {$goto}, {$limit}"
);
?>
<div class="container-xl py-3 px-2 px-md-3">
<?php
mo_ui_page_header(
	'ข้อมูลการติดต่อโรงเรียนในสังกัด',
	'ทั้งหมด ' . number_format($total_rows) . ' แห่ง (พ.ศ. ' . MO_ACTIVE_YEAR . ')',
	array(
		array('label' => '← กลับหน้าแรก', 'href' => 'index.php', 'class' => 'btn-outline-secondary'),
	)
);

mo_ui_card_start();
?>
	<form name="form3" method="get" action="index.php" class="row g-2 align-items-center mb-3">
		<input type="hidden" name="name" value="user">
		<input type="hidden" name="file" value="user_od_sch">
		<div class="col-12 col-md-7 col-lg-8">
			<div class="input-group">
				<input name="search" type="search" id="search" class="form-control" placeholder="ค้นหาชื่อโรงเรียน, ชื่อผู้บริหาร หรือที่ตั้ง..." value="<?=mo_e($search_raw);?>">
				<button type="submit" name="Submit2" value="ค้นหา" class="btn btn-primary px-3">ค้นหา</button>
				<?php if ($search_raw !== '') { ?>
				<a href="?name=user&amp;file=user_od_sch" class="btn btn-outline-secondary">ล้างค่า</a>
				<?php } ?>
			</div>
		</div>
		<div class="col-12 col-md-5 col-lg-4 text-md-end text-muted small">
			แสดงหน้า <?=number_format($page);?> / <?=number_format($totalpage);?>
		</div>
	</form>

<?php
if ($total_rows === 0) {
	mo_ui_empty('ไม่พบข้อมูลโรงเรียนที่ตรงกับคำค้นหา');
} else {
	mo_ui_table_start(array(
		array('label' => 'ลำดับ', 'class' => 'text-center'),
		'ข้อมูลโรงเรียน / ผู้บริหาร',
		array('label' => 'รูปภาพ', 'class' => 'text-center'),
	), 'table table-hover table-striped table-bordered align-middle mb-0');

	$row_no = $goto + 1;
	while ($r = $db->fetch($res_list)) {
		$sch_tel = trim((string)($r['school_tel'] ?? ''));
		$sch_tel_href = preg_replace('/[^0-9+]/', '', $sch_tel);
		$web = trim((string)($r['school_web'] ?? ''));
		$r_id = intval($r['id'] ?? 0);
		$r_pic_val = trim((string)($r['pic'] ?? ''));
		$pic_cand_id  = $r_id > 0 ? ('usericon/' . $r_id . '.jpg') : '';
		$pic_cand_pic = $r_pic_val !== '' ? ('usericon/' . basename($r_pic_val) . '.jpg') : '';
		$pic_file = '';
		$pic_mtime = 0;
		foreach (array_unique(array_filter(array($pic_cand_id, $pic_cand_pic))) as $__cand) {
			clearstatcache(true, $__cand);
			if (is_file($__cand)) {
				$__mt = (int)@filemtime($__cand);
				if ($pic_file === '' || $__mt > $pic_mtime) {
					$pic_file = $__cand;
					$pic_mtime = $__mt;
				}
			}
		}
		$pic_src = $pic_file !== '' ? ($pic_file . '?v=' . $pic_mtime) : 'usericon/user.jpg';
?>
	<tr>
		<td class="text-center text-muted small" style="width:64px;"><?=$row_no++;?></td>
		<td>
			<div class="fw-bold text-primary"><?=mo_e($r['school_name'] ?? '');?></div>
			<div class="small mt-1"><?=mo_e(trim(($r['posit'] ?? '') . ' ' . ($r['category_name'] ?? '')));?></div>
			<?php if (!empty($r['school_addr'])) { ?>
				<div class="small text-muted">ที่ตั้ง: <?=mo_e($r['school_addr']);?></div>
			<?php } ?>
			<?php if ($sch_tel !== '') { ?>
				<div class="small">เบอร์โทรโรงเรียน:
					<?php if ($sch_tel_href !== '') { ?>
						<a href="tel:<?=mo_e($sch_tel_href);?>" class="fw-semibold text-decoration-none"><?=mo_e($sch_tel);?></a>
					<?php } else { echo mo_e($sch_tel); } ?>
				</div>
			<?php } ?>
			<?php if ($web !== '' && preg_match('/^https?:\/\//i', $web)) { ?>
				<div class="mt-2"><a href="<?=mo_e($web);?>" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm py-0 px-2">เว็บไซต์โรงเรียน</a></div>
			<?php } ?>
		</td>
		<td class="text-center" style="width:110px;">
			<img src="<?=mo_e($pic_src);?>" alt="ภาพผู้บริหาร" class="rounded border" style="width:84px;height:100px;object-fit:cover;" loading="lazy">
		</td>
	</tr>
<?php
	}
	mo_ui_table_end();

	$base_url = '?name=user&file=user_od_sch' . ($search_raw !== '' ? '&search=' . urlencode($search_raw) : '');
	mo_ui_pagination($page, $totalpage, $base_url);
}
mo_ui_card_end();
?>
</div>
