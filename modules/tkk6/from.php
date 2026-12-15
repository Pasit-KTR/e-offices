<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
require_once('includes/director_proxy.in.php');
$__proxy = mo_proxy_resolve_actor($db);
if ($__proxy['requested'] && !$__proxy['active']) {
	mo_proxy_render_banner($__proxy, 'ขออนุญาตลา');
	return;
}

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
if ($__proxy['active']) {
	$u = $__proxy['director'];
} else {
	$__u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
	$res_u   = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$__u_esc}' LIMIT 1");
	$u       = $res_u ? $db->fetch($res_u) : null;
}
if (!$u || empty($u['id'])) {
	mo_ui_alert('ไม่พบข้อมูลผู้ใช้งานในระบบ', 'danger', false);
	return;
}

$uid = intval($u['id']);
$res_yl = $db->select_query("SELECT name FROM " . TB_YEARLA_CAT . " ORDER BY id ASC LIMIT 1");
$yl_row = $res_yl ? $db->fetch($res_yl) : null;
$yearla = trim((string)($yl_row['name'] ?? ''));
$yl_esc = mysql_real_escape_string($yearla);

// รวมสถิติการลาทั้ง 4 ประเภทใน 1 query เดียว (เฉพาะที่ได้รับอนุญาตแล้ว)
$st = array(
	'poi_c'  => 0, 'poi_d'  => 0.0,
	'kit_c'  => 0, 'kit_d'  => 0.0,
	'klod_c' => 0, 'klod_d' => 0.0,
	'rest_c' => 0, 'rest_d' => 0.0,
);
$sql_stat = "SELECT
	SUM(la='ป่วย') AS poi_c,
	SUM(CASE WHEN la='ป่วย' THEN numpoi ELSE 0 END) AS poi_d,
	SUM(la='กิจส่วนตัว') AS kit_c,
	SUM(CASE WHEN la='กิจส่วนตัว' THEN numpoi ELSE 0 END) AS kit_d,
	SUM(la='คลอดบุตร') AS klod_c,
	SUM(CASE WHEN la='คลอดบุตร' THEN numpoi ELSE 0 END) AS klod_d,
	SUM(la='พักผ่อน' AND numpoi>0) AS rest_c,
	SUM(CASE WHEN la='พักผ่อน' THEN numpoi ELSE 0 END) AS rest_d
FROM " . TB_TKK6 . "
WHERE cat='{$uid}' AND yearla='{$yl_esc}' AND comment1='อนุญาต'";
$res_st = @mysql_query($sql_stat);
if ($res_st && ($sr = @mysql_fetch_assoc($res_st))) {
	foreach ($st as $k => $_) {
		$st[$k] = (strpos($k, '_d') !== false) ? round((float)($sr[$k] ?? 0), 1) : intval($sr[$k] ?? 0);
	}
}
$db->closedb();

$rest_file = ((int)($u['work'] ?? 0) === 3) ? 'addrest2' : 'addrest';
$can_rest  = true;

$__pq = $__proxy['qs_raw'];
$leave_items = array(
	array(
		'title' => 'ลาป่วย',
		'btn'   => 'เขียนขออนุญาตลาป่วย',
		'href'  => '?name=tkk6&file=addsick&op=tkk6_add' . $__pq,
		'icon'  => '🤒',
		'tone'  => 'danger',
		'times' => $st['poi_c'],
		'days'  => $st['poi_d'],
		'show'  => true,
	),
	array(
		'title' => 'ลากิจส่วนตัว',
		'btn'   => 'เขียนขออนุญาตลากิจส่วนตัว',
		'href'  => '?name=tkk6&file=adddis&op=tkk6_add' . $__pq,
		'icon'  => '📝',
		'tone'  => 'primary',
		'times' => $st['kit_c'],
		'days'  => $st['kit_d'],
		'show'  => true,
	),
	array(
		'title' => 'ลาพักผ่อน',
		'btn'   => 'เขียนขออนุญาตลาพักผ่อน',
		'href'  => '?name=tkk6&file=' . $rest_file . '&op=tkk6_add' . $__pq,
		'icon'  => '🏖️',
		'tone'  => 'success',
		'times' => $st['rest_c'],
		'days'  => $st['rest_d'],
		'show'  => $can_rest,
	),
	array(
		'title' => 'ลาคลอดบุตร',
		'btn'   => 'เขียนขออนุญาตลาคลอดบุตร',
		'href'  => '?name=tkk6&file=addbirth&op=tkk6_add' . $__pq,
		'icon'  => '👶',
		'tone'  => 'warning',
		'times' => $st['klod_c'],
		'days'  => $st['klod_d'],
		'show'  => true,
	),
);
?>
<div class="container-lg py-3 px-2 px-md-3" style="max-width:920px;">
<?php
if ($__proxy['active']) {
	mo_proxy_render_banner($__proxy, 'ขออนุญาตลา');
}
mo_ui_page_header(
	$__proxy['active'] ? 'ขออนุญาตลาในนามผู้บริหาร และสถิติการลา' : 'ขออนุญาตลาและสถิติการลา',
	($u['category_name'] ?? '') . ($yearla !== '' ? (' · ปีงบประมาณการลา ' . $yearla) : ''),
	array(
		array('label' => 'ขอยกเลิกวันลา', 'href' => '?name=tkk6&file=checkone&op=tkk6_read&category=' . $uid, 'class' => 'btn-outline-danger'),
		array('label' => '← กลับหน้าแรก', 'href' => 'index.php', 'class' => 'btn-outline-secondary'),
	)
);
?>

	<!-- การ์ดสถิติและปุ่มเขียนใบลาทั้ง 4 ประเภท -->
	<div class="row g-3 mb-4">
		<?php foreach ($leave_items as $it) { ?>
		<div class="col-12 col-sm-6">
			<div class="card shadow-sm border h-100">
				<div class="card-body d-flex flex-column justify-content-between p-3">
					<div class="d-flex align-items-start justify-content-between gap-2 mb-3">
						<div>
							<div class="fs-6 fw-bold text-dark">
								<span class="me-1"><?=$it['icon'];?></span><?=mo_e($it['title']);?>
							</div>
							<div class="small text-muted">สถิติที่ได้รับอนุญาตในปีงบประมาณนี้</div>
						</div>
						<div class="text-end text-nowrap">
							<div class="fw-bold fs-5 text-<?=$it['tone'] === 'warning' ? 'warning-emphasis' : $it['tone'];?>">
								<?=number_format($it['days'], ($it['days'] == floor($it['days'])) ? 0 : 1);?> <span class="fs-6 fw-normal text-muted">วัน</span>
							</div>
							<div class="small text-muted"><?=number_format($it['times']);?> ครั้ง</div>
						</div>
					</div>
					<?php if ($it['show']) { ?>
					<a href="<?=mo_e($it['href']);?>" class="btn btn-outline-<?=$it['tone'] === 'warning' ? 'secondary' : $it['tone'];?> btn-sm fw-semibold w-100">
						<?=mo_bi('pen', 15);?> <span><?=mo_e($it['btn']);?></span>
					</a>
					<?php } ?>
				</div>
			</div>
		</div>
		<?php } ?>
	</div>

	<!-- การ์ดขอยกเลิกวันลา -->
	<div class="card shadow-sm border">
		<div class="card-body p-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
			<div>
				<div class="fw-bold text-dark">❌ ขอยกเลิกวันลา</div>
				<div class="small text-muted">ตรวจสอบรายการลาที่ได้รับอนุญาตและยื่นคำขอยกเลิกวันลา</div>
			</div>
			<a href="?name=tkk6&amp;file=checkone&amp;op=tkk6_read&amp;category=<?=$uid;?>" class="btn btn-outline-danger btn-sm fw-semibold px-3">
				เขียนขอยกเลิกวันลา
			</a>
		</div>
	</div>
</div>
