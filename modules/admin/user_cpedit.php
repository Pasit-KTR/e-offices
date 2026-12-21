<?php
// SEC-022: อนุญาตเฉพาะผู้ดูแลระบบ (Admin) หรือเลขาหน้าห้อง (work=9 หรือ raekha=9 และ status=1)
// ไม่บังคับ Admin PIN เพื่อให้เข้าจัดการการปฏิบัติราชการรายวันได้ทันที
$MO_ADMIN_PIN_PAGE = true;
$mo_actor_name = '';
function mo_odpr_resolve_actor_name($raw) {
	static $cache = array();
	$val = trim((string)$raw);
	if ($val === '') return '-';
	if ($val === 'ระบบอัตโนมัติ') return $val;
	if (isset($cache[$val])) return $cache[$val];

	global $db;
	$esc = mysql_real_escape_string($val);
	$resolved = '';

	// 1) ค้นหาชื่อ-สกุลจาก TB_user (ใน DB ปัจจุบัน และ DB ปีหลัก Login)
	$user_dbs = array(DB_NAME);
	if (function_exists('mo_user_auth_db')) {
		$udb = (string)mo_user_auth_db();
		if ($udb !== '' && !in_array($udb, $user_dbs, true)) $user_dbs[] = $udb;
	}
	foreach ($user_dbs as $dbn) {
		$db->connectdb($dbn, DB_USERNAME, DB_PASSWORD);
		$rq = $db->select_query("SELECT category_name FROM " . TB_user . " WHERE username='{$esc}' LIMIT 1");
		$rr = $rq ? $db->fetch($rq) : false;
		if ($rr && trim((string)($rr['category_name'] ?? '')) !== '') {
			$resolved = trim((string)$rr['category_name']);
			break;
		}
	}

	// 2) หากไม่พบใน TB_user ให้ค้นหาชื่อจาก TB_ADMIN (ใน Core DB)
	if ($resolved === '') {
		$adm_db = function_exists('mo_admin_auth_db') ? (string)mo_admin_auth_db() : (defined('AUTH_DB_NAME') ? AUTH_DB_NAME : DB_NAME);
		$db->connectdb($adm_db, DB_USERNAME, DB_PASSWORD);
		$rq = $db->select_query("SELECT name FROM " . TB_ADMIN . " WHERE username='{$esc}' LIMIT 1");
		$rr = $rq ? $db->fetch($rq) : false;
		if ($rr && trim((string)($rr['name'] ?? '')) !== '') {
			$resolved = trim((string)$rr['name']);
		}
	}

	$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
	$cache[$val] = ($resolved !== '') ? $resolved : $val;
	return $cache[$val];
}

if (!empty($_SESSION['admin_user'])) {
	CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);
	$mo_actor_name = mo_odpr_resolve_actor_name((string)$_SESSION['admin_user']);
} else {
	CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
	$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
	$res['sec022'] = $db->select_query("SELECT id, work, raekha, status, category_name FROM " . TB_user . " WHERE username='" . mysql_real_escape_string((string)$_SESSION['user_user']) . "' LIMIT 1");
	$arr['sec022'] = $db->fetch($res['sec022']);
	$__is_central_sec = is_array($arr['sec022']) && ((string)($arr['sec022']['work'] ?? '') === '9' || (string)($arr['sec022']['raekha'] ?? '') === '9') && (int)($arr['sec022']['status'] ?? 0) === 1;
	$__is_personal_sec = false;
	if (!$__is_central_sec && is_array($arr['sec022']) && (int)($arr['sec022']['status'] ?? 0) === 1 && !empty($arr['sec022']['id']) && file_exists('includes/director_proxy.in.php')) {
		require_once('includes/director_proxy.in.php');
		if (function_exists('mo_proxy_get_secretary_assignments')) {
			$__psec_assigns = mo_proxy_get_secretary_assignments($db, intval($arr['sec022']['id']), 'all');
			$__is_personal_sec = !empty($__psec_assigns);
		}
	}
	if (!$__is_central_sec && !$__is_personal_sec) {
		echo $PermissionFalse;
		exit();
	}
	$mo_actor_name = !empty($arr['sec022']['category_name']) ? (string)$arr['sec022']['category_name'] : (string)$_SESSION['user_user'];
}

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);

// สร้างตารางเก็บประวัติการปฏิบัติราชการ / รักษาราชการแทนอัตโนมัติ
@mysql_query("CREATE TABLE IF NOT EXISTS `web_odpr_history` (
	`id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
	`user_id` INT(11) NOT NULL DEFAULT 0,
	`full_name` VARCHAR(255) NOT NULL DEFAULT '',
	`posit` VARCHAR(255) NOT NULL DEFAULT '',
	`school` VARCHAR(255) NOT NULL DEFAULT '',
	`duty_type` VARCHAR(10) NOT NULL DEFAULT '',
	`started_at` INT(11) NOT NULL DEFAULT 0,
	`ended_at` INT(11) NOT NULL DEFAULT 0,
	`changed_by` VARCHAR(120) NOT NULL DEFAULT '',
	`note` VARCHAR(255) NOT NULL DEFAULT '',
	KEY `idx_user_id` (`user_id`),
	KEY `idx_duty_started` (`duty_type`, `started_at`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8");

function mo_odpr_thai_dt($ts) {
	$ts = intval($ts);
	if ($ts <= 0) return '-';
	$th_m = array(1=>'ม.ค.',2=>'ก.พ.',3=>'มี.ค.',4=>'เม.ย.',5=>'พ.ค.',6=>'มิ.ย.',7=>'ก.ค.',8=>'ส.ค.',9=>'ก.ย.',10=>'ต.ค.',11=>'พ.ย.',12=>'ธ.ค.');
	return intval(date('j', $ts)) . ' ' . $th_m[intval(date('n', $ts))] . ' ' . (intval(date('Y', $ts)) + 543) . ' ' . date('H:i', $ts) . ' น.';
}

function mo_odpr_duration_text($start_ts, $end_ts) {
	$s = intval($start_ts);
	$e = intval($end_ts) > 0 ? intval($end_ts) : time();
	if ($s <= 0 || $e < $s) return '-';
	$diff = $e - $s;
	$days = (int)floor($diff / 86400);
	$hrs  = (int)floor(($diff % 86400) / 3600);
	$mins = (int)floor(($diff % 3600) / 60);
	$parts = array();
	if ($days > 0) $parts[] = $days . ' วัน';
	if ($hrs > 0)  $parts[] = $hrs . ' ชม.';
	if ($days === 0 && $mins > 0) $parts[] = $mins . ' นาที';
	return !empty($parts) ? implode(' ', $parts) : 'น้อยกว่า 1 นาที';
}

// Seed สถานะที่เปิดค้างอยู่แล้วให้มีประวัติเริ่มต้น
$res_seed = $db->select_query("SELECT id, category_name, posit, school, odpr, update_date FROM " . TB_user . " WHERE odpr IN ('D1','D2')");
if ($res_seed) {
	while ($su = $db->fetch($res_seed)) {
		$suid = intval($su['id']);
		$s_od = trim((string)$su['odpr']);
		$chk = @mysql_query("SELECT id FROM `web_odpr_history` WHERE user_id='{$suid}' AND duty_type='" . mysql_real_escape_string($s_od) . "' AND ended_at=0 LIMIT 1");
		if ($chk && @mysql_num_rows($chk) === 0) {
			$st_ts = intval($su['update_date'] ?? 0);
			if ($st_ts < 1000000000) $st_ts = time();
			@mysql_query(
				"INSERT INTO `web_odpr_history` (`user_id`,`full_name`,`posit`,`school`,`duty_type`,`started_at`,`ended_at`,`changed_by`,`note`) VALUES ("
				. "{$suid},'" . mysql_real_escape_string((string)($su['category_name'] ?? '')) . "','"
				. mysql_real_escape_string((string)($su['posit'] ?? '')) . "','"
				. mysql_real_escape_string((string)($su['school'] ?? '')) . "','"
				. mysql_real_escape_string($s_od) . "',{$st_ts},0,'ระบบอัตโนมัติ','สถานะตั้งต้น')"
			);
		}
	}
}

$mo_msg = '';
$mo_err = '';
$op     = trim((string)($_GET['op'] ?? ''));
$action = trim((string)($_GET['action'] ?? ''));
$gid    = intval($_POST['user_id'] ?? ($_GET['id'] ?? 0));

// บันทึกการเปลี่ยนสถานะ ปฏิบัติราชการ / รักษาราชการแทน พร้อมลงประวัติเริ่ม-สิ้นสุด
if ($op === 'minepass_edit' && $action === 'edit' && $_SERVER['REQUEST_METHOD'] === 'POST') {
	if ($gid <= 0) {
		$mo_err = 'กรุณาเลือกบุคลากรที่ต้องการตั้งค่า';
	} else {
		$res_u = $db->select_query("SELECT * FROM " . TB_user . " WHERE id='{$gid}' LIMIT 1");
		$urow  = $res_u ? $db->fetch($res_u) : null;
		if (!$urow) {
			$mo_err = 'ไม่พบข้อมูลบุคลากรที่ต้องการแก้ไข';
		} else {
			$old_odpr = trim((string)($urow['odpr'] ?? ''));
			$raw_new  = trim((string)($_POST['ODPR'] ?? ''));
			if ($raw_new === 'AUTO') {
				$new_odpr = ((string)($urow['work'] ?? '') === '2') ? 'D1' : 'D2';
			} else {
				$new_odpr = in_array($raw_new, array('D1', 'D2'), true) ? $raw_new : '';
			}
			$note     = trim((string)($_POST['duty_note'] ?? ''));
			$now_ts   = time();

			if (in_array($new_odpr, array('D1', 'D2'), true)) {
				// ปิดสถานะคนอื่นทั้งหมดที่เปิดค้างอยู่ทันที เพื่อให้มีผู้ปฏิบัติหน้าที่เพียงคนเดียว
				@mysql_query("UPDATE " . TB_user . " SET odpr='', update_date='{$now_ts}' WHERE id!='{$gid}' AND odpr IN ('D1','D2')");
				@mysql_query("UPDATE `web_odpr_history` SET ended_at='{$now_ts}' WHERE user_id!='{$gid}' AND ended_at=0");
			}

			$db->update_db(TB_user, array(
				'odpr'        => $new_odpr,
				'update_date' => (string)$now_ts,
			), " id='{$gid}' ");

			if ($old_odpr !== $new_odpr) {
				if (in_array($old_odpr, array('D1', 'D2'), true)) {
					@mysql_query("UPDATE `web_odpr_history` SET ended_at='{$now_ts}' WHERE user_id='{$gid}' AND ended_at=0");
				}
				if (in_array($new_odpr, array('D1', 'D2'), true)) {
					@mysql_query(
						"INSERT INTO `web_odpr_history` (`user_id`,`full_name`,`posit`,`school`,`duty_type`,`started_at`,`ended_at`,`changed_by`,`note`) VALUES ("
						. "{$gid},'" . mysql_real_escape_string((string)($urow['category_name'] ?? '')) . "','"
						. mysql_real_escape_string((string)($urow['posit'] ?? '')) . "','"
						. mysql_real_escape_string((string)($urow['school'] ?? '')) . "','"
						. mysql_real_escape_string($new_odpr) . "',{$now_ts},0,'"
						. mysql_real_escape_string($mo_actor_name) . "','"
						. mysql_real_escape_string($note) . "')"
					);
				}
				$lbl_new = ($new_odpr === 'D1') ? 'ปฏิบัติราชการ' : (($new_odpr === 'D2') ? 'รักษาราชการแทน' : 'ยกเลิกการแสดงสถานะ');
				$mo_msg = 'เปลี่ยนผู้ปฏิบัติหน้าที่เป็น "' . ($urow['category_name'] ?? '') . '" (' . $lbl_new . ') และปิดสถานะเดิมเรียบร้อยแล้ว';
				if (function_exists('mo_sec_audit_log')) {
					mo_sec_audit_log('acting_director_change', $mo_actor_name, 'เปลี่ยนเป็น ' . ($urow['category_name'] ?? '') . ' (' . $lbl_new . ')' . ($note !== '' ? ' หมายเหตุ: ' . $note : ''), !empty($_SESSION['admin_user']) ? 'admin' : 'user');
				}
			} else {
				if ($note !== '' && in_array($new_odpr, array('D1', 'D2'), true)) {
					@mysql_query("UPDATE `web_odpr_history` SET note='" . mysql_real_escape_string($note) . "' WHERE user_id='{$gid}' AND ended_at=0");
					$mo_msg = 'อัปเดตหมายเหตุของ ' . ($urow['category_name'] ?? '') . ' เรียบร้อยแล้ว';
				} else {
					$mo_msg = 'บันทึกข้อมูลเรียบร้อยแล้ว (สถานะคงเดิม)';
				}
			}
		}
	}
}

// โหลดผู้ที่กำลังปฏิบัติหน้าที่อยู่ปัจจุบัน
$active_duties = array();
$res_act = @mysql_query("SELECT * FROM `web_odpr_history` WHERE ended_at=0 ORDER BY duty_type ASC, started_at DESC");
if ($res_act) {
	while ($ar = mysql_fetch_assoc($res_act)) $active_duties[] = $ar;
}

// โหลดรายชื่อผู้มีสิทธิ์สำหรับ Dropdown
$sql_u = "SELECT id, category_name, posit, school, work, level, status, odpr FROM " . TB_user . " WHERE (work BETWEEN 2 AND 4 AND status='1') OR (level='3' AND status='4') ORDER BY status ASC, work ASC, school ASC, id ASC LIMIT 300";
$res_list = $db->select_query($sql_u);
$dir_users = array();
$office_users = array();
$school_users = array();
if ($res_list) {
	while ($r = $db->fetch($res_list)) {
		if ((string)$r['work'] === '2') $dir_users[] = $r;
		elseif ((string)$r['status'] === '1') $office_users[] = $r;
		else $school_users[] = $r;
	}
}

// โหลดประวัติย้อนหลังแบบแบ่งหน้า (10 รายการต่อหน้า เรียงจากปัจจุบันถอยหลัง)
$h_type = trim((string)($_GET['h_type'] ?? ''));
$h_from = trim((string)($_GET['h_from'] ?? ''));
$h_to   = trim((string)($_GET['h_to'] ?? ''));
$h_q    = trim((string)($_GET['h_q'] ?? ''));
$h_page = max(1, intval($_GET['h_page'] ?? 1));
$h_limit = 10;

$w = array('1=1');
if (in_array($h_type, array('D1', 'D2'), true)) {
	$w[] = "duty_type='" . mysql_real_escape_string($h_type) . "'";
}
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $h_from)) {
	$ts_f = strtotime($h_from . ' 00:00:00');
	$w[] = "(ended_at=0 OR ended_at>={$ts_f})";
}
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $h_to)) {
	$ts_t = strtotime($h_to . ' 23:59:59');
	$w[] = "started_at<={$ts_t}";
}
if ($h_q !== '') {
	$qe = mysql_real_escape_string($h_q);
	$w[] = "(full_name LIKE '%{$qe}%' OR posit LIKE '%{$qe}%' OR note LIKE '%{$qe}%')";
}
$where_hist = implode(' AND ', $w);

$h_total = 0;
$res_cnt = @mysql_query("SELECT COUNT(*) AS cnt FROM `web_odpr_history` WHERE {$where_hist}");
if ($res_cnt && ($cr = mysql_fetch_assoc($res_cnt))) {
	$h_total = intval($cr['cnt'] ?? 0);
}
$h_total_pages = $h_total > 0 ? (int)ceil($h_total / $h_limit) : 1;
if ($h_page > $h_total_pages) $h_page = $h_total_pages;
$h_offset = ($h_page - 1) * $h_limit;

$hist_rows = array();
$res_h = @mysql_query("SELECT * FROM `web_odpr_history` WHERE {$where_hist} ORDER BY started_at DESC, id DESC LIMIT {$h_offset}, {$h_limit}");
if ($res_h) {
	while ($hr = mysql_fetch_assoc($res_h)) $hist_rows[] = $hr;
}

$h_qs = '?name=admin&file=user_cpedit'
	. ($h_type !== '' ? '&h_type=' . urlencode($h_type) : '')
	. ($h_from !== '' ? '&h_from=' . urlencode($h_from) : '')
	. ($h_to   !== '' ? '&h_to='   . urlencode($h_to)   : '')
	. ($h_q    !== '' ? '&h_q='    . urlencode($h_q)    : '');
?>
<style>
@media print {
	.mo-no-print, header.mo-header, footer, .mo-footer { display: none !important; }
}
</style>
<div class="container-xl py-3 px-2 px-md-3">
<?php
$hdr_btns = array();
if (!empty($_SESSION['admin_user'])) {
	$hdr_btns[] = array('label' => '← กลับหน้าผู้ดูแลระบบ', 'href' => '?name=admin&file=main', 'class' => 'btn-outline-secondary mo-no-print');
} else {
	$hdr_btns[] = array('label' => '← กลับหน้าแรก', 'href' => 'index.php', 'class' => 'btn-outline-secondary mo-no-print');
}
mo_ui_page_header(
	'จัดการการปฏิบัติราชการ / รักษาราชการแทน',
	'เลือกผู้ปฏิบัติราชการหรือรักษาราชการแทนผ่านเมนูดรอปดาวน์ พร้อมประวัติย้อนหลังในหน้าเดียว',
	$hdr_btns
);
mo_ui_alert($mo_msg, 'success');
mo_ui_alert($mo_err, 'danger');
?>

	<!-- 1) การ์ดตั้งค่าแบบเมนูดรอปดาวน์ -->
	<div class="card shadow-sm border-0 mb-4 mo-no-print">
		<div class="card-header bg-white border-bottom py-3 fw-bold text-dark">
			⚙️ ตั้งค่าการปฏิบัติราชการ / รักษาราชการแทน
		</div>
		<div class="card-body p-3 p-md-4">
			<form method="post" action="?name=admin&amp;file=user_cpedit&amp;op=minepass_edit&amp;action=edit" class="row g-3 align-items-end">
				<input type="hidden" name="ODPR" value="AUTO">
				<div class="col-12 col-md-6">
					<label for="mo_odpr_user" class="form-label small fw-semibold text-secondary">เลือกบุคลากร <span class="text-danger">*</span></label>
					<select name="user_id" id="mo_odpr_user" class="form-select" required onchange="moOdprAutoSuggest(this)">
						<option value="">-- เลือกรายชื่อบุคลากร --</option>
						<?php if (!empty($dir_users)) { ?>
							<optgroup label="ผู้อำนวยการ<?=defined('WEB_TITLE') ? mo_e(strip_tags(WEB_TITLE)) : '';?> (ปฏิบัติราชการ)">
								<?php foreach ($dir_users as $u) {
									$od_tag = ($u['odpr'] === 'D1') ? ' [ปฏิบัติราชการอยู่]' : '';
								?>
									<option value="<?=intval($u['id']);?>" data-role="dir" data-od="<?=mo_e($u['odpr'] ?? '');?>">
										<?=mo_e($u['category_name']);?><?=!empty($u['posit']) ? ' — ' . mo_e($u['posit']) : '';?><?=$od_tag;?>
									</option>
								<?php } ?>
							</optgroup>
						<?php } ?>
						<?php if (!empty($office_users)) { ?>
							<optgroup label="รองผู้อำนวยการ / ผู้อำนวยการกลุ่ม (รักษาราชการแทน)">
								<?php foreach ($office_users as $u) {
									$od_tag = ($u['odpr'] === 'D2') ? ' [รักษาราชการแทนอยู่]' : '';
								?>
									<option value="<?=intval($u['id']);?>" data-role="act" data-od="<?=mo_e($u['odpr'] ?? '');?>">
										<?=mo_e($u['category_name']);?><?=!empty($u['posit']) ? ' — ' . mo_e($u['posit']) : '';?><?=$od_tag;?>
									</option>
								<?php } ?>
							</optgroup>
						<?php } ?>
						<?php if (!empty($school_users)) { ?>
							<optgroup label="ผู้บริหารสถานศึกษา (รักษาราชการแทน)">
								<?php foreach ($school_users as $u) {
									$od_tag = ($u['odpr'] === 'D2') ? ' [รักษาราชการแทนอยู่]' : '';
								?>
									<option value="<?=intval($u['id']);?>" data-role="act" data-od="<?=mo_e($u['odpr'] ?? '');?>">
										<?=mo_e($u['category_name']);?><?=!empty($u['school']) ? ' (' . mo_e($u['school']) . ')' : '';?><?=$od_tag;?>
									</option>
								<?php } ?>
							</optgroup>
						<?php } ?>
					</select>
				</div>

				<div class="col-12 col-sm-8 col-md-4">
					<label for="mo_odpr_note" class="form-label small fw-semibold text-secondary">หมายเหตุ / เลขคำสั่ง (ถ้ามี)</label>
					<input type="text" name="duty_note" id="mo_odpr_note" class="form-control" placeholder="เช่น คำสั่งที่ ...">
				</div>

				<div class="col-12 col-sm-4 col-md-2">
					<button type="submit" class="btn btn-outline-primary w-100 fw-semibold" style="min-height:38px;">
						บันทึก
					</button>
				</div>

				<div class="col-12 mt-1">
					<div id="mo_odpr_auto_preview" class="small text-muted">
						* หากเลือกตำแหน่งผู้อำนวยการ ระบบจะกำหนดเป็น <strong>ผู้อำนวยการ<?=defined('WEB_TITLE') ? mo_e(strip_tags(WEB_TITLE)) : '';?> (ปฏิบัติราชการ)</strong> อัตโนมัติ หากเป็นตำแหน่งอื่นจะกำหนดเป็น <strong>รักษาราชการแทน ผู้อำนวยการ<?=defined('WEB_TITLE') ? mo_e(strip_tags(WEB_TITLE)) : '';?></strong>
					</div>
				</div>
			</form>
		</div>
	</div>

	<!-- 3) ประวัติย้อนหลัง (ยุบรวมมาต่อด้านล่าง เรียงจากปัจจุบันถอยหลัง 10 รายการต่อหน้า) -->
	<?php mo_ui_card_start('📅 ประวัติย้อนหลัง (เมื่อไรถึงเมื่อไร) — ทั้งหมด ' . number_format($h_total) . ' รายการ'); ?>
		<form method="get" action="index.php" class="row g-2 align-items-end mb-3 mo-no-print">
			<input type="hidden" name="name" value="admin">
			<input type="hidden" name="file" value="user_cpedit">
			<div class="col-6 col-md-2">
				<label class="form-label small fw-semibold mb-1">ประเภท</label>
				<select name="h_type" class="form-select form-select-sm">
					<option value="">-- ทั้งหมด --</option>
					<option value="D1"<?=$h_type === 'D1' ? ' selected' : '';?>>ปฏิบัติราชการ (ผอ.)</option>
					<option value="D2"<?=$h_type === 'D2' ? ' selected' : '';?>>รักษาราชการแทน</option>
				</select>
			</div>
			<div class="col-6 col-md-2">
				<label class="form-label small fw-semibold mb-1">ตั้งแต่วันที่</label>
				<input type="date" name="h_from" value="<?=mo_e($h_from);?>" class="form-control form-control-sm">
			</div>
			<div class="col-6 col-md-2">
				<label class="form-label small fw-semibold mb-1">ถึงวันที่</label>
				<input type="date" name="h_to" value="<?=mo_e($h_to);?>" class="form-control form-control-sm">
			</div>
			<div class="col-6 col-md-3">
				<label class="form-label small fw-semibold mb-1">ค้นหาชื่อ / หมายเหตุ</label>
				<input type="text" name="h_q" value="<?=mo_e($h_q);?>" class="form-control form-control-sm" placeholder="ชื่อ-สกุล หรือเลขคำสั่ง...">
			</div>
			<div class="col-12 col-md-3 d-flex flex-wrap gap-1">
				<button type="submit" class="btn btn-outline-primary btn-sm fw-semibold px-3">กรองข้อมูล</button>
				<a href="?name=admin&amp;file=user_cpedit" class="btn btn-outline-secondary btn-sm">ล้าง</a>
				<button type="button" onclick="window.print();" class="btn btn-outline-secondary btn-sm">🖨️ พิมพ์</button>
			</div>
		</form>

		<?php
		if (empty($hist_rows)) {
			mo_ui_empty('ไม่พบประวัติการปฏิบัติราชการหรือรักษาราชการแทนในช่วงเวลาที่เลือก');
		} else {
			mo_ui_table_start(array(
				array('label' => 'ที่', 'class' => 'text-center', 'width' => '48'),
				'ชื่อ - นามสกุล / ตำแหน่ง',
				array('label' => 'ประเภท', 'class' => 'text-center', 'width' => '135'),
				'เริ่มตั้งแต่',
				'สิ้นสุดเมื่อ',
				array('label' => 'ระยะเวลา', 'class' => 'text-center', 'width' => '115'),
				'ผู้บันทึก / หมายเหตุ',
			), 'table table-hover table-striped table-bordered align-middle mb-0 small');
			$hi = $h_offset + 1;
			foreach ($hist_rows as $hr) {
				$is_d1 = ($hr['duty_type'] === 'D1');
				$ended = intval($hr['ended_at'] ?? 0);
		?>
			<tr>
				<td class="text-center text-muted fw-semibold"><?=$hi++;?></td>
				<td>
					<div class="fw-semibold text-dark"><?=mo_e($hr['full_name'] ?? '-');?></div>
					<?php if (!empty($hr['posit'])) { ?><div class="text-muted" style="font-size:11.5px;"><?=mo_e($hr['posit']);?></div><?php } ?>
				</td>
				<td class="text-center text-nowrap">
					<span class="badge rounded-pill <?=$is_d1 ? 'text-bg-success' : 'text-bg-primary';?> px-2 py-1">
						<?=$is_d1 ? 'ปฏิบัติราชการ' : 'รักษาราชการแทน';?>
					</span>
				</td>
				<td class="text-nowrap"><?=mo_e(mo_odpr_thai_dt($hr['started_at'] ?? 0));?></td>
				<td class="text-nowrap">
					<?php if ($ended > 0) { ?>
						<?=mo_e(mo_odpr_thai_dt($ended));?>
					<?php } else { ?>
						<span class="badge rounded-pill text-bg-success">กำลังปฏิบัติหน้าที่อยู่</span>
					<?php } ?>
				</td>
				<td class="text-center text-nowrap text-secondary"><?=mo_e(mo_odpr_duration_text($hr['started_at'] ?? 0, $ended));?></td>
				<td style="font-size:12px;">
					<?php if (!empty($hr['note'])) { ?><div class="fw-semibold text-dark"><?=mo_e($hr['note']);?></div><?php } ?>
					<div class="text-muted">โดย: <?=mo_e(mo_odpr_resolve_actor_name($hr['changed_by'] ?? ''));?></div>
				</td>
			</tr>
		<?php
			}
			mo_ui_table_end();
		}
		?>

		<?php if ($h_total_pages > 1) { ?>
			<nav aria-label="Pagination" class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3 mo-no-print">
				<div class="text-muted small">
					แสดงรายการที่ <?=number_format($h_offset + 1);?>–<?=number_format(min($h_total, $h_offset + $h_limit));?> จากทั้งหมด <?=number_format($h_total);?> รายการ (หน้า <?=$h_page;?> / <?=$h_total_pages;?>)
				</div>
				<ul class="pagination pagination-sm mb-0">
					<li class="page-item <?=$h_page <= 1 ? 'disabled' : '';?>">
						<a class="page-link" href="<?=htmlspecialchars($h_qs . '&h_page=' . max(1, $h_page - 1), ENT_QUOTES, 'UTF-8');?>">&laquo; ก่อนหน้า</a>
					</li>
					<?php
					$sp = max(1, $h_page - 2);
					$ep = min($h_total_pages, $h_page + 2);
					if ($sp > 1) {
						echo '<li class="page-item"><a class="page-link" href="' . htmlspecialchars($h_qs . '&h_page=1', ENT_QUOTES, 'UTF-8') . '">1</a></li>';
						if ($sp > 2) echo '<li class="page-item disabled"><span class="page-link">&hellip;</span></li>';
					}
					for ($p = $sp; $p <= $ep; $p++) {
						echo '<li class="page-item' . ($p === $h_page ? ' active' : '') . '"><a class="page-link" href="' . htmlspecialchars($h_qs . '&h_page=' . $p, ENT_QUOTES, 'UTF-8') . '">' . $p . '</a></li>';
					}
					if ($ep < $h_total_pages) {
						if ($ep < $h_total_pages - 1) echo '<li class="page-item disabled"><span class="page-link">&hellip;</span></li>';
						echo '<li class="page-item"><a class="page-link" href="' . htmlspecialchars($h_qs . '&h_page=' . $h_total_pages, ENT_QUOTES, 'UTF-8') . '">' . $h_total_pages . '</a></li>';
					}
					?>
					<li class="page-item <?=$h_page >= $h_total_pages ? 'disabled' : '';?>">
						<a class="page-link" href="<?=htmlspecialchars($h_qs . '&h_page=' . min($h_total_pages, $h_page + 1), ENT_QUOTES, 'UTF-8');?>">หน้าถัดไป &raquo;</a>
					</li>
				</ul>
			</nav>
		<?php } ?>
	<?php mo_ui_card_end(); ?>
</div>

<script type="text/javascript">
function moOdprAutoSuggest(sel) {
	var opt = sel.options[sel.selectedIndex];
	var box = document.getElementById('mo_odpr_auto_preview');
	if (!opt || !box) return;
	var role = opt.getAttribute('data-role') || '';
	var webTitle = <?= json_encode(defined('WEB_TITLE') ? strip_tags(WEB_TITLE) : '', JSON_UNESCAPED_UNICODE); ?>;
	if (role === 'dir') {
		box.innerHTML = '<span class="badge text-bg-success me-1">สถานะที่จะตั้ง</span> <strong>ผู้อำนวยการ' + webTitle + ' (ปฏิบัติราชการ)</strong>';
	} else if (role === 'act') {
		box.innerHTML = '<span class="badge text-bg-primary me-1">สถานะที่จะตั้ง</span> <strong>รักษาราชการแทน ผู้อำนวยการ' + webTitle + '</strong>';
	}
}
</script>
