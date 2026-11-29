<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$op = trim((string)($_GET['op'] ?? ''));

$mo_err = '';
if ($op === 'calendar_add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
	if (CheckLevelUser($_SESSION['user_user'], $op)) {
		$ev_date = trim((string)($_POST['EventDate'] ?? ''));
		$p_work  = trim((string)($_POST['P_WORK'] ?? ''));
		$person  = intval($_POST['PERSON'] ?? 0);
		$work    = trim((string)($_POST['WORK'] ?? ''));
		$times   = trim((string)($_POST['times'] ?? ''));
		if ($times !== '' && mb_strpos($times, 'น.') === false) {
			$times .= ' น.';
		}

		if ($ev_date === '' || $p_work === '' || $person <= 0) {
			$mo_err = 'กรุณาเลือกวันที่และสถานะการปฏิบัติราชการให้ครบถ้วน';
		} else {
			$db->add_db(TB_CALENDARSWORK, array(
				'person'     => (string)$person,
				'work'       => $work,
				'p_work'     => $p_work,
				'date_event' => $ev_date,
				'timeout'    => ($p_work === 'มาปฏิบัติราชการ') ? $times : '',
				'post_date'  => (string)TIMESTAMP,
			));
			mo_ui_result_card(
				'บันทึกการปฏิบัติราชการเรียบร้อยแล้ว',
				'?name=calendarswork&file=index',
				'success',
				1,
				'สถานะ: ' . $p_work . ' (' . $ev_date . ')'
			);
			return;
		}
	} else {
		mo_ui_alert('คุณไม่มีสิทธิ์ดำเนินการในส่วนนี้', 'danger', false);
		return;
	}
}

$target_id = intval($_GET['id'] ?? ($_POST['PERSON'] ?? 0));
$res_u = $db->select_query("SELECT * FROM " . TB_user . " WHERE id='{$target_id}' LIMIT 1");
$arr['user'] = $res_u ? $db->fetch($res_u) : null;
if (!$arr['user'] || empty($arr['user']['id'])) {
	mo_ui_alert('ไม่พบข้อมูลบุคลากรที่ต้องการบันทึก', 'danger', false);
	return;
}

$uid = intval($arr['user']['id']);
$working_name = '';
if (!empty($arr['user']['working']) && defined('TB_WORKING_CAT')) {
	$res_wk = $db->select_query("SELECT category_name FROM " . TB_WORKING_CAT . " WHERE id='" . intval($arr['user']['working']) . "' LIMIT 1");
	$wk_row = $res_wk ? $db->fetch($res_wk) : null;
	if (!empty($wk_row['category_name'])) $working_name = trim((string)$wk_row['category_name']);
}

$thaiweek  = array('วันอาทิตย์', 'วันจันทร์', 'วันอังคาร', 'วันพุธ', 'วันพฤหัสบดี', 'วันศุกร์', 'วันเสาร์');
$thaimonth = array('มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม');
$thai_today = $thaiweek[intval(date('w'))] . 'ที่ ' . intval(date('j')) . ' ' . $thaimonth[intval(date('n')) - 1] . ' พ.ศ. ' . (intval(date('Y')) + 543);

$pic_file = 'usericon/' . basename((string)($arr['user']['pic'] ?? '')) . '.jpg';
if (empty($arr['user']['pic']) || !is_file($pic_file)) {
	$pic_file = 'images/icon/nopic.png';
}

$sel_date = trim((string)($_POST['EventDate'] ?? date('Y-m-d')));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $sel_date)) $sel_date = date('Y-m-d');
$sel_pwork = trim((string)($_POST['P_WORK'] ?? 'มาปฏิบัติราชการ'));
$sel_time  = trim((string)($_POST['times'] ?? date('H.i')));

$status_options = array(
	array('val' => 'มาปฏิบัติราชการ', 'label' => 'มาปฏิบัติราชการ', 'icon' => '🏢', 'tone' => 'success'),
	array('val' => 'ไปราชการ',        'label' => 'ไปราชการ',        'icon' => '✈️', 'tone' => 'info'),
	array('val' => 'ลาป่วย',           'label' => 'ลาป่วย',           'icon' => '🤒', 'tone' => 'warning'),
	array('val' => 'ลากิจส่วนตัว',     'label' => 'ลากิจส่วนตัว',     'icon' => '📝', 'tone' => 'warning'),
	array('val' => 'ลาพักผ่อน',        'label' => 'ลาพักผ่อน',        'icon' => '🏖️', 'tone' => 'warning'),
	array('val' => 'ลาดูแลภรรยา',      'label' => 'ลาดูแลภรรยา',      'icon' => '👨‍👩‍👧', 'tone' => 'warning'),
	array('val' => 'ลาอื่นๆ',          'label' => 'ลาอื่นๆ',          'icon' => '📋', 'tone' => 'secondary'),
	array('val' => 'ไม่ทราบสาเหตุ',    'label' => 'ไม่ทราบสาเหตุ',    'icon' => '❓', 'tone' => 'danger'),
	array('val' => 'ขาดราชการ',        'label' => 'ขาดราชการ',        'icon' => '🚫', 'tone' => 'danger'),
);
?>
<style>
.mo-cw-opt { cursor: pointer; display: block; margin: 0; }
.mo-cw-opt input { display: none; }
.mo-cw-opt__box {
	border: 2px solid var(--mo-border, #dbe3ef);
	border-radius: 0.65rem;
	padding: 0.55rem 0.75rem;
	background: #fff;
	font-weight: 600;
	font-size: 0.9rem;
	display: flex;
	align-items: center;
	gap: 0.45rem;
	transition: border-color .15s, background-color .15s, box-shadow .15s;
}
.mo-cw-opt:hover .mo-cw-opt__box { border-color: var(--mo-primary, #0b5cad); }
.mo-cw-opt input:checked + .mo-cw-opt__box {
	border-color: var(--mo-primary, #0b5cad);
	background: var(--mo-primary-soft, #eaf3ff);
	color: var(--mo-primary-dark, #073f78);
	box-shadow: 0 0 0 3px rgba(var(--mo-primary-rgb, 11, 92, 173), 0.14);
}
</style>
<div class="container-md py-3 px-2 px-md-3" style="max-width:860px;">
<?php
mo_ui_page_header(
	'บันทึกการปฏิบัติราชการ',
	$thai_today,
	array(
		array('label' => '← กลับบัญชีลงเวลา', 'href' => '?name=calendarswork&file=index', 'class' => 'btn-outline-secondary'),
	)
);
mo_ui_alert($mo_err, 'danger');
?>

	<div class="card shadow-sm border">
		<div class="card-body p-3 p-md-4">
			<div class="row g-4 align-items-start">
				<div class="col-12 col-sm-4 text-center">
					<img src="<?=mo_e($pic_file);?>" alt="ภาพสมาชิก" class="rounded-3 border shadow-sm" style="width:128px;height:152px;object-fit:cover;">
					<div class="fw-bold text-dark mt-2"><?=mo_e($arr['user']['category_name'] ?? '');?></div>
					<?php if (!empty($arr['user']['posit'])) { ?>
						<div class="small text-muted"><?=mo_e($arr['user']['posit']);?></div>
					<?php } ?>
					<?php if ($working_name !== '') { ?>
						<div class="badge rounded-pill text-bg-light border text-secondary mt-2"><?=mo_e($working_name);?></div>
					<?php } ?>
				</div>

				<div class="col-12 col-sm-8">
					<form name="myform" method="post" action="?name=calendarswork&amp;file=add2&amp;op=calendar_add&amp;id=<?=$uid;?>">
						<input type="hidden" name="PERSON" value="<?=$uid;?>">
						<input type="hidden" name="WORK" value="<?=mo_e($arr['user']['work'] ?? '');?>">

						<div class="mb-3">
							<label for="EventDatedate" class="form-label small fw-semibold mb-1">วันที่ปฏิบัติราชการ</label>
							<input type="date" id="EventDatedate" name="EventDate" value="<?=mo_e($sel_date);?>" class="form-control" style="max-width:220px;" required>
						</div>

						<div class="mb-3">
							<label class="form-label small fw-semibold mb-2">เลือกรูปแบบ / สถานะการปฏิบัติราชการ</label>
							<div class="row g-2">
								<?php foreach ($status_options as $opt) { ?>
								<div class="col-6 col-md-4">
									<label class="mo-cw-opt">
										<input type="radio" name="P_WORK" value="<?=mo_e($opt['val']);?>"<?=$sel_pwork === $opt['val'] ? ' checked' : '';?> required>
										<span class="mo-cw-opt__box">
											<span><?=$opt['icon'];?></span>
											<span><?=mo_e($opt['label']);?></span>
										</span>
									</label>
								</div>
								<?php } ?>
							</div>
						</div>

						<div id="mo-time-wrap" class="mb-4" style="max-width:260px;">
							<label for="mo-times-input" class="form-label small fw-semibold mb-1">เวลาเข้าปฏิบัติงาน</label>
							<div class="input-group">
								<input type="text" id="mo-times-input" name="times" value="<?=mo_e($sel_time);?>" class="form-control" placeholder="เช่น 08.30">
								<span class="input-group-text">น.</span>
							</div>
							<div class="form-text">ระบุเวลาเมื่อเลือก "มาปฏิบัติราชการ"</div>
						</div>

						<div class="d-flex flex-wrap gap-2">
							<button type="submit" name="submit" class="btn btn-primary fw-semibold px-4">
								<?=mo_bi('calendar-check', 18);?>
								<span>บันทึกข้อมูล</span>
							</button>
							<a href="?name=calendarswork&amp;file=index" class="btn btn-outline-secondary fw-semibold">ยกเลิก</a>
						</div>
					</form>
				</div>
			</div>
		</div>
	</div>
</div>
<script>
(function(){
	var wrap = document.getElementById('mo-time-wrap');
	var radios = document.querySelectorAll('input[name="P_WORK"]');
	if (!wrap || !radios.length) return;
	function syncTime(){
		var checked = document.querySelector('input[name="P_WORK"]:checked');
		wrap.style.display = (checked && checked.value === 'มาปฏิบัติราชการ') ? '' : 'none';
	}
	for (var i = 0; i < radios.length; i++) {
		radios[i].addEventListener('change', syncTime);
	}
	syncTime();
})();
</script>
