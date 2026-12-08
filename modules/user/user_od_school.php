<?php
mo_require_any_login();

$search_raw = trim((string)($_REQUEST['search'] ?? ''));
$search_esc = mysql_real_escape_string($search_raw);
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 100;

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);

$where = "u.level = '3' AND u.status = '4'";
if ($search_raw !== '') {
	$where .= " AND (u.category_name LIKE '%{$search_esc}%' OR u.school LIKE '%{$search_esc}%' OR u.tel LIKE '%{$search_esc}%' OR s.name LIKE '%{$search_esc}%' OR s.username LIKE '%{$search_esc}%')";
}

$cnt_res = $db->select_query("SELECT COUNT(*) AS cnt FROM " . TB_user . " u LEFT JOIN " . TB_usersch . " s ON s.id = u.sangkad WHERE {$where}");
$cnt_row = $cnt_res ? $db->fetch($cnt_res) : array('cnt' => 0);
$total_rows = intval($cnt_row['cnt'] ?? 0);
$totalpage = max(1, (int)ceil($total_rows / $limit));
if ($page > $totalpage) $page = $totalpage;
$goto = ($page - 1) * $limit;

$res_list = $db->select_query(
	"SELECT u.id, u.category_name, u.posit, u.tel, u.pic, u.update_date, "
	. "s.username AS school_code, s.name AS school_name, s.address2 AS school_addr, s.email AS school_tel, s.website AS school_web "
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
	'โทรศัพท์ผู้บริหารและข้อมูลติดต่อโรงเรียนในสังกัด',
	'ทั้งหมด ' . number_format($total_rows) . ' แห่ง (พ.ศ. ' . MO_ACTIVE_YEAR . ')',
	array(
		array('label' => '← กลับหน้าแรก', 'href' => 'index.php', 'class' => 'btn-outline-secondary'),
	)
);

mo_ui_card_start();
?>
	<form name="form3" method="get" action="index.php" class="row g-2 align-items-center mb-3">
		<input type="hidden" name="name" value="user">
		<input type="hidden" name="file" value="user_od_school">
		<div class="col-12 col-md-7 col-lg-8">
			<div class="input-group">
				<input name="search" type="search" id="search" class="form-control" placeholder="ค้นหาชื่อผู้บริหาร, ชื่อโรงเรียน, รหัสโรงเรียน หรือเบอร์โทร..." value="<?=mo_e($search_raw);?>">
				<button type="submit" name="Submit2" value="ค้นหา" class="btn btn-primary px-3">ค้นหา</button>
				<?php if ($search_raw !== '') { ?>
				<a href="?name=user&amp;file=user_od_school" class="btn btn-outline-secondary">ล้างค่า</a>
				<?php } ?>
			</div>
		</div>
		<div class="col-12 col-md-5 col-lg-4 text-md-end text-muted small">
			แสดงหน้า <?=number_format($page);?> / <?=number_format($totalpage);?>
		</div>
	</form>

<?php
if ($total_rows === 0) {
	mo_ui_empty('ไม่พบข้อมูลโรงเรียนหรือผู้บริหารที่ตรงกับคำค้นหา');
} else {
	mo_ui_table_start(array(
		array('label' => 'รหัส', 'class' => 'text-center'),
		'ข้อมูลโรงเรียน / ผู้บริหาร',
		array('label' => 'เบอร์ติดต่อ', 'class' => 'text-center'),
		array('label' => 'รูปภาพ', 'class' => 'text-center'),
	), 'table table-hover table-striped table-bordered align-middle mb-0');

	while ($r = $db->fetch($res_list)) {
		$sch_tel = trim((string)($r['school_tel'] ?? ''));
		$sch_tel_href = preg_replace('/[^0-9+]/', '', $sch_tel);
		$od_tel = trim((string)($r['tel'] ?? ''));
		$od_tel_href = preg_replace('/[^0-9+]/', '', $od_tel);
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
		<td class="text-center text-muted small text-nowrap"><?=mo_e($r['school_code'] ?? '-');?></td>
		<td>
			<div class="fw-bold text-primary"><?=mo_e($r['school_name'] ?? '');?></div>
			<div class="small mt-1 fw-semibold"><?=mo_e(trim(($r['posit'] ?? '') . ' ' . ($r['category_name'] ?? '')));?></div>
			<?php if (!empty($r['school_addr'])) { ?>
				<div class="small text-muted">ที่ตั้ง: <?=mo_e($r['school_addr']);?></div>
			<?php } ?>
			<?php if ($web !== '' && preg_match('/^https?:\/\//i', $web)) { ?>
				<div class="mt-2"><a href="<?=mo_e($web);?>" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm py-0 px-2">เว็บไซต์โรงเรียน</a></div>
			<?php } ?>
		</td>
		<td class="text-center small text-nowrap">
			<?php if ($od_tel !== '') { ?>
				<div class="mb-1"><span class="text-muted">ผอ.:</span>
					<?php if ($od_tel_href !== '') { ?>
						<a href="tel:<?=mo_e($od_tel_href);?>" class="fw-bold text-decoration-none"><?=mo_e($od_tel);?></a>
					<?php } else { echo mo_e($od_tel); } ?>
				</div>
			<?php } ?>
			<?php if ($sch_tel !== '') { ?>
				<div><span class="text-muted">ร.ร.:</span>
					<?php if ($sch_tel_href !== '') { ?>
						<a href="tel:<?=mo_e($sch_tel_href);?>" class="fw-semibold text-decoration-none"><?=mo_e($sch_tel);?></a>
					<?php } else { echo mo_e($sch_tel); } ?>
				</div>
			<?php } ?>
			<?php if ($od_tel === '' && $sch_tel === '') { ?><span class="text-muted">-</span><?php } ?>
		</td>
		<td class="text-center" style="width:104px;">
			<img src="<?=mo_e($pic_src);?>" alt="ภาพผู้บริหาร" class="rounded border" style="width:80px;height:96px;object-fit:cover;" loading="lazy">
		</td>
	</tr>
<?php
	}
	mo_ui_table_end();

	$base_url = '?name=user&file=user_od_school' . ($search_raw !== '' ? '&search=' . urlencode($search_raw) : '');
	mo_ui_pagination($page, $totalpage, $base_url);
}
mo_ui_card_end();
?>
</div>
