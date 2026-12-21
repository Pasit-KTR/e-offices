<?php
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);

$op     = trim((string)($_GET['op'] ?? ''));
$action = trim((string)($_GET['action'] ?? ''));
$gid    = intval($_GET['id'] ?? 0);

$role_defs = array(
	array('col' => 'odgroup', 'post' => 'ODGROUP', 'val' => '4',  'label' => 'ผู้อำนวยการกลุ่ม',              'icon' => '👔'),
	array('col' => 'saraban', 'post' => 'SARABAN', 'val' => '8',  'label' => 'สารบรรณกลาง',                  'icon' => '📬'),
	array('col' => 'turakan', 'post' => 'TURAKAN', 'val' => '7',  'label' => 'เจ้าหน้าที่ธุรการ',              'icon' => '🗂️'),
	array('col' => 'raekha',  'post' => 'RAEKHA',  'val' => '9',  'label' => 'หัวหน้าเลขานุการ (เลขารวม)',       'icon' => '📋'),
	array('col' => 'la',        'post' => 'LA',        'val' => '10', 'label' => 'เจ้าหน้าที่รับเรื่องลา (สำนักงาน)',         'icon' => '🏖️'),
	array('col' => 'la_school', 'post' => 'LA_SCHOOL', 'val' => '22', 'label' => 'เจ้าหน้าที่รับเรื่องลา (ผู้บริหารสถานศึกษา)', 'icon' => '🏖️'),
	array('col' => 'rad',     'post' => 'RAD',     'val' => '11', 'label' => 'เจ้าหน้าที่รับเรื่องขอไปราชการ',  'icon' => '✈️'),
	array('col' => 'car',     'post' => 'CAR',     'val' => '13', 'label' => 'เจ้าหน้าที่รับจองรถยนต์',         'icon' => '🚗'),
	array('col' => 'finance', 'post' => 'FINANCE', 'val' => '14', 'label' => 'เจ้าหน้าที่การเงิน',             'icon' => '💰'),
	array('col' => 'plan',    'post' => 'PLAN',    'val' => '15', 'label' => 'เจ้าหน้าที่แผนงาน',              'icon' => '📊'),
);

if ($op === 'minepass_edit' && $action === 'edit') {
	if (CheckLevel($_SESSION['admin_user'], $op)) {
		$auth_db = function_exists('mo_user_auth_db') ? (string)mo_user_auth_db() : '';
		$target_dbs = array_values(array_unique(array_filter(array(DB_NAME, $auth_db))));
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$res_cur = $db->select_query("SELECT id, username FROM `" . TB_user . "` WHERE id='{$gid}' LIMIT 1");
		$cur_row = $res_cur ? $db->fetch($res_cur) : null;
		$uname_esc = $cur_row && !empty($cur_row['username']) ? mysql_real_escape_string((string)$cur_row['username']) : '';
		$upd_fields = array(
			'odgroup'     => (string)($_POST['ODGROUP'] ?? ''),
			'saraban'     => (string)($_POST['SARABAN'] ?? ''),
			'raekha'      => (string)($_POST['RAEKHA'] ?? ''),
			'turakan'     => (string)($_POST['TURAKAN'] ?? ''),
			'la'          => (string)($_POST['LA'] ?? ''),
			'la_school'   => (string)($_POST['LA_SCHOOL'] ?? ''),
			'rad'         => (string)($_POST['RAD'] ?? ''),
			'car'         => (string)($_POST['CAR'] ?? ''),
			'plan'        => (string)($_POST['PLAN'] ?? ''),
			'finance'     => (string)($_POST['FINANCE'] ?? ''),
			'update_date' => (string)TIMESTAMP,
		);
		foreach ($target_dbs as $tdb) {
			$db->connectdb($tdb, DB_USERNAME, DB_PASSWORD);
			if (function_exists('mo_ensure_la_school_column')) {
				mo_ensure_la_school_column($db);
			}
			$existing_cols = array();
			$cq = $db->select_query("SHOW COLUMNS FROM `" . TB_user . "`");
			while ($cq && ($cr = $db->fetch($cq))) {
				if (!empty($cr['Field'])) $existing_cols[$cr['Field']] = true;
			}
			$row_fields = $upd_fields;
			if (!empty($existing_cols)) {
				foreach (array_keys($row_fields) as $rk) {
					if (!isset($existing_cols[$rk])) unset($row_fields[$rk]);
				}
			}
			$where = " id='{$gid}' ";
			if ($tdb !== DB_NAME && $uname_esc !== '') {
				$chk_id = $db->select_query("SELECT id FROM `" . TB_user . "` WHERE id='{$gid}' AND username='{$uname_esc}' LIMIT 1");
				if (!$chk_id || !$db->fetch($chk_id)) {
					$by_un = $db->select_query("SELECT id FROM `" . TB_user . "` WHERE username='{$uname_esc}' LIMIT 1");
					if ($by_un && ($ru = $db->fetch($by_un))) {
						$where = " id='" . intval($ru['id']) . "' ";
					}
				}
			}
			$db->update_db(TB_user, $row_fields, $where);
		}
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$db->closedb();
		mo_ui_result_card(
			'บันทึกสิทธิ์การทำงานเรียบร้อยแล้ว',
			'?name=admin&file=close',
			'success',
			1,
			'กำลังปิดหน้าต่างโดยอัตโนมัติ...'
		);
	} else {
		mo_ui_alert('คุณไม่มีสิทธิ์ดำเนินการในส่วนนี้', 'danger', false);
	}
	return;
}

if ($op === 'minepass_edit') {
	if (!CheckLevel($_SESSION['admin_user'], $op)) {
		mo_ui_alert('คุณไม่มีสิทธิ์ดำเนินการในส่วนนี้', 'danger', false);
		return;
	}
	$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
	$res_u = $db->select_query("SELECT * FROM " . TB_user . " WHERE id='{$gid}' LIMIT 1");
	$u = $res_u ? $db->fetch($res_u) : null;
	$auth_db = function_exists('mo_user_auth_db') ? (string)mo_user_auth_db() : '';
	if ($u && $auth_db !== '' && $auth_db !== DB_NAME) {
		$db->connectdb($auth_db, DB_USERNAME, DB_PASSWORD);
		$un_esc = mysql_real_escape_string((string)($u['username'] ?? ''));
		$q_au = $un_esc !== ''
			? $db->select_query("SELECT * FROM `" . TB_user . "` WHERE username='{$un_esc}' LIMIT 1")
			: $db->select_query("SELECT * FROM `" . TB_user . "` WHERE id='{$gid}' LIMIT 1");
		$au = $q_au ? $db->fetch($q_au) : null;
		if ($au) {
			foreach (array('odgroup', 'saraban', 'raekha', 'turakan', 'la', 'la_school', 'rad', 'car', 'plan', 'finance') as $rk) {
				if (array_key_exists($rk, $au)) $u[$rk] = $au[$rk];
			}
		}
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
	}
	$wg_name = '';
	if ($u && !empty($u['working']) && defined('TB_WORKING_CAT')) {
		$res_wk = $db->select_query("SELECT category_name FROM " . TB_WORKING_CAT . " WHERE id='" . intval($u['working']) . "' LIMIT 1");
		$wk = $res_wk ? $db->fetch($res_wk) : null;
		if (!empty($wk['category_name'])) $wg_name = trim((string)$wk['category_name']);
	}
	$db->closedb();

	if (!$u) {
		mo_ui_alert('ไม่พบข้อมูลบุคลากรที่ต้องการกำหนดสิทธิ์', 'danger', false);
		return;
	}

	$pic_file = 'usericon/' . basename((string)($u['pic'] ?? '')) . '.jpg';
	if (empty($u['pic']) || !is_file($pic_file)) $pic_file = 'images/icon/nopic.png';
?>
<div class="container py-3 px-2 px-sm-3" style="max-width:640px;">
	<div class="card shadow-sm border overflow-hidden">
		<div class="card-header bg-primary text-white py-3">
			<div class="d-flex align-items-center gap-3">
				<img src="<?=mo_e($pic_file);?>" alt="ภาพสมาชิก" class="rounded-circle border border-2 border-white flex-shrink-0" style="width:54px;height:54px;object-fit:cover;">
				<div class="min-w-0">
					<div class="small opacity-75">กำหนดสิทธิ์การปฏิบัติหน้าที่</div>
					<div class="fw-bold fs-6 text-truncate"><?=mo_e($u['category_name'] ?? '-');?></div>
					<?php if (!empty($u['posit']) || $wg_name !== '') { ?>
					<div class="small opacity-75 text-truncate"><?=mo_e(trim(($u['posit'] ?? '') . ($wg_name !== '' ? ' · ' . $wg_name : '')));?></div>
					<?php } ?>
				</div>
			</div>
		</div>

		<div class="card-body p-3 p-sm-4">
			<form name="myform" method="post" action="?name=admin&amp;file=user_cp_odgroup2&amp;op=minepass_edit&amp;action=edit&amp;id=<?=$gid;?>">
				<div class="small text-muted mb-3">เปิดสวิตช์สีเขียวสำหรับหน้าที่ที่ต้องการมอบหมาย (ปิดทั้งหมด = เจ้าหน้าที่ทั่วไป)</div>

				<div class="row g-2 mb-4">
					<?php foreach ($role_defs as $rd) {
						$is_on = ((string)($u[$rd['col']] ?? '') === $rd['val']);
						$fid = 'role_' . $rd['col'];
					?>
					<div class="col-12 col-sm-6">
						<label class="d-flex align-items-center justify-content-between gap-2 p-2 px-3 rounded border bg-white h-100" for="<?=$fid;?>" style="cursor:pointer;">
							<span class="small fw-semibold text-dark">
								<span class="me-1"><?=$rd['icon'];?></span><?=mo_e($rd['label']);?>
							</span>
							<span class="form-check form-switch m-0">
								<input class="form-check-input" type="checkbox" role="switch" id="<?=$fid;?>" name="<?=mo_e($rd['post']);?>" value="<?=mo_e($rd['val']);?>"<?=$is_on ? ' checked' : '';?>>
							</span>
						</label>
					</div>
					<?php } ?>
				</div>

				<div class="d-flex flex-wrap gap-2 justify-content-end">
					<button type="button" onclick="window.close();" class="btn btn-outline-secondary fw-semibold px-3">ปิดหน้าต่าง</button>
					<button type="submit" class="btn btn-primary fw-semibold px-4">
						<?=mo_bi('calendar-check', 18);?>
						<span>บันทึกสิทธิ์การทำงาน</span>
					</button>
				</div>
			</form>
		</div>
	</div>
</div>
<?php
	return;
}

// หน้ารายชื่อทั้งหมด (กรณีเปิดโดยไม่ส่ง op)
$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$res_all = $db->select_query(
	"SELECT u.*, w.category_name AS wg_name FROM " . TB_user . " u "
	. "LEFT JOIN " . TB_WORKING_CAT . " w ON w.id = u.working "
	. "WHERE u.level > 3 AND u.status = '1' ORDER BY u.working ASC, u.id ASC LIMIT 200"
);
$rows = array();
if ($res_all) {
	while ($r = $db->fetch($res_all)) $rows[] = $r;
}
$db->closedb();
?>
<div class="container-xl py-3 px-2 px-md-3">
<?php
mo_ui_page_header('กำหนดสิทธิ์การปฏิบัติหน้าที่บุคลากร', 'ทั้งหมด ' . count($rows) . ' คน', array(
	array('label' => '← กลับหน้าผู้ดูแลระบบ', 'href' => '?name=admin&file=main', 'class' => 'btn-outline-secondary'),
));
mo_ui_card_start();
mo_ui_table_start(array('ชื่อผู้ใช้', 'ชื่อ - นามสกุล', 'กลุ่มงาน', 'สิทธิ์ที่ได้รับ', array('label' => 'จัดการ', 'class' => 'text-center', 'width' => '110')), 'table table-hover table-striped table-bordered align-middle mb-0 small');
foreach ($rows as $r) {
	$badges = array();
	foreach ($role_defs as $rd) {
		if ((string)($r[$rd['col']] ?? '') === $rd['val']) {
			$badges[] = '<span class="badge rounded-pill text-bg-primary me-1 mb-1">' . mo_e($rd['label']) . '</span>';
		}
	}
	if (empty($badges)) $badges[] = '<span class="badge rounded-pill text-bg-light border text-muted">เจ้าหน้าที่ทั่วไป</span>';
?>
	<tr>
		<td class="font-monospace"><?=mo_e($r['username'] ?? '-');?></td>
		<td class="fw-semibold"><?=mo_e($r['category_name'] ?? '-');?></td>
		<td class="text-secondary"><?=mo_e($r['wg_name'] ?? '-');?></td>
		<td><?=implode('', $badges);?></td>
		<td class="text-center">
			<a href="?name=admin&amp;file=user_cp_odgroup2&amp;op=minepass_edit&amp;id=<?=intval($r['id']);?>" class="btn btn-outline-primary btn-sm py-0 px-2 fw-semibold">กำหนดสิทธิ์</a>
		</td>
	</tr>
<?php
}
mo_ui_table_end();
mo_ui_card_end();
?>
</div>
