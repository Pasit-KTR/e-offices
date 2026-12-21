<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
require_once("includes/time_config.in.php");
require_once("includes/director_proxy.in.php");

if (!function_exists('mo_cw_sanitize_gps')) {
	function mo_cw_sanitize_gps($raw) {
		$s = trim((string)$raw);
		if (preg_match('/^(-?\d{1,2}(?:\.\d{1,8})?)\s*,\s*(-?\d{1,3}(?:\.\d{1,8})?)$/', $s, $m)) {
			$lat = floatval($m[1]);
			$lng = floatval($m[2]);
			if ($lat >= -90 && $lat <= 90 && $lng >= -180 && $lng <= 180) {
				return sprintf('%.6f,%.6f', $lat, $lng);
			}
		}
		return '';
	}
}

if (!function_exists('mo_cw_ensure_columns')) {
	function mo_cw_ensure_columns() {
		static $checked = false;
		if ($checked) return;
		$checked = true;
		$tbl = TB_CALENDARSWORK;
		$cols = array(
			'gps_in'           => "VARCHAR(64) NOT NULL DEFAULT ''",
			'gps_out'          => "VARCHAR(64) NOT NULL DEFAULT ''",
			'work_detail'      => "TEXT NULL",
			'recorded_by'      => "INT(11) NOT NULL DEFAULT 0",
			'recorded_by_name' => "VARCHAR(150) NOT NULL DEFAULT ''",
		);
		foreach ($cols as $col => $def) {
			$c = @mysql_query("SHOW COLUMNS FROM `{$tbl}` LIKE '{$col}'");
			if ($c && @mysql_num_rows($c) === 0) {
				@mysql_query("ALTER TABLE `{$tbl}` ADD COLUMN `{$col}` {$def}");
			}
		}
	}
}

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
mo_cw_ensure_columns();

$__proxy = mo_proxy_resolve_actor($db, 'attendance');
if (!empty($__proxy['requested']) && empty($__proxy['active'])) {
	mo_proxy_render_banner($__proxy, 'ลงเวลาปฏิบัติราชการ');
	return;
}
$is_proxy = !empty($__proxy['active']) && !empty($__proxy['director']);
$proxy_sec_id = $is_proxy ? intval($__proxy['secretary']['id'] ?? 0) : 0;
$proxy_sec_name = $is_proxy ? trim((string)($__proxy['secretary']['category_name'] ?? ($_SESSION['user_user'] ?? 'เลขา'))) : '';
$proxy_qs_amp = $is_proxy ? (string)($__proxy['qs_amp'] ?? '') : '';
$proxy_qs_raw = $is_proxy ? (string)($__proxy['qs_raw'] ?? '') : '';

$tcfg         = mo_time_load_config();
$now_ip       = mo_time_client_ip();
$is_office_ip = mo_time_is_office_ip($now_ip, $tcfg);

if ($is_proxy) {
	$arr['user'] = $__proxy['director'];
} else {
	$__u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
	$res_u = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$__u_esc}' LIMIT 1");
	$arr['user'] = $res_u ? $db->fetch($res_u) : null;
}
if (!$arr['user'] || empty($arr['user']['id'])) {
	mo_ui_alert('ไม่พบข้อมูลผู้ใช้งานในระบบ', 'danger', false);
	return;
}

$uid       = intval($arr['user']['id']);
$today_ymd = date('Y-m-d');
$now_time  = date('H.i') . ' น.';
$op        = (string)($_GET['op'] ?? '');

// ตรวจสอบข้อมูลการลงเวลาของวันนี้
$res_today = $db->select_query("SELECT * FROM " . TB_CALENDARSWORK . " WHERE TRIM(date_event)='{$today_ymd}' AND person='{$uid}' ORDER BY id DESC LIMIT 1");
$today_row = $res_today ? $db->fetch($res_today) : null;

$mo_msg = '';
$mo_err = '';

// 1) บันทึกลงเวลาเข้างาน
if ($op === 'calendar_add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
	if (CheckLevelUser($_SESSION['user_user'], $op) || $is_proxy) {
		if ($today_row && !empty($today_row['id'])) {
			$mo_err = ($is_proxy ? 'ผู้บริหารท่านนี้' : 'คุณ') . 'ได้ลงเวลาเข้างานของวันนี้เรียบร้อยแล้ว (' . trim((string)$today_row['timeout']) . ')';
		} else {
			$p_work = trim((string)($_POST['P_WORK'] ?? 'มาปฏิบัติราชการ'));
			$allowed_modes = array('มาปฏิบัติราชการ');
			if (!empty($tcfg['allow_wfh'])) $allowed_modes[] = 'ปฏิบัติงานนอกสถานที่ (WFH)';
			if (!in_array($p_work, $allowed_modes, true)) {
				$p_work = 'มาปฏิบัติราชการ';
			}

			$gps_in = mo_cw_sanitize_gps($_POST['gps_coords'] ?? '');

			// ตรวจสอบรัศมี GPS / IP สำนักงานฝั่งเซิร์ฟเวอร์ (เช่นเดียวกับระบบ time)
			if (!$is_proxy && $p_work === 'มาปฏิบัติราชการ' && !empty($tcfg['enforce_geofence']) && !$is_office_ip) {
				if ($gps_in === '') {
					$mo_err = 'กรุณาเปิดและอนุญาตตำแหน่ง GPS ก่อนลงเวลาเข้างานในสำนักงาน (หรือเชื่อมต่อ Wi-Fi/LAN สำนักงาน)';
				} else {
					list($u_lat, $u_lng) = explode(',', $gps_in);
					$dist = mo_time_distance_meters($u_lat, $u_lng, $tcfg['office_lat'], $tcfg['office_lng']);
					if ($dist > $tcfg['radius_meters']) {
						$mo_err = 'พิกัดของคุณอยู่ห่างจากสำนักงาน ' . number_format(round($dist)) . ' เมตร (เกินรัศมีที่กำหนด ' . intval($tcfg['radius_meters']) . ' เมตร) ระบบไม่อนุญาตให้ลงเวลาในสำนักงาน';
					}
				}
			}

			if ($mo_err === '') {
				$insert_data = array(
					'person'     => (string)$uid,
					'work'       => (string)($arr['user']['work'] ?? ''),
					'p_work'     => $p_work,
					'date_event' => $today_ymd,
					'timeout'    => $now_time,
					'ip'         => $now_ip,
					'gps_in'     => $gps_in,
					'post_date'  => (string)TIMESTAMP,
				);
				if ($is_proxy) {
					$insert_data['recorded_by']      = $proxy_sec_id;
					$insert_data['recorded_by_name'] = $proxy_sec_name;
				}
				$ok = $db->add_db(TB_CALENDARSWORK, $insert_data);
				if ($ok) {
					if ($is_proxy) {
						mo_proxy_audit($__proxy, 'proxy_attendance_in', 'ลงเวลาเข้างาน (' . $p_work . ' เวลา ' . $now_time . ')');
					}
					if (!empty($tcfg['telegram_receipt']) && function_exists('mo_telegram_is_ready') && mo_telegram_is_ready() && function_exists('mo_telegram_get_notify_prefs')) {
						$np = mo_telegram_get_notify_prefs('user', $uid);
						if (!empty($np['linked']) && !empty($np['enabled']) && !empty($np['chat_id'])) {
							$tg_lines = array(
								'⏰ บันทึกลงเวลาเข้างานสำเร็จ',
								'ผู้ลงเวลา: ' . ($arr['user']['category_name'] ?? ''),
								'สถานะ: ' . $p_work,
								'เวลาเข้างาน: ' . $now_time,
								'วันที่: ' . $today_ymd,
							);
							if ($is_proxy) $tg_lines[] = '📝 บันทึกแทนโดย: ' . $proxy_sec_name;
							if ($is_office_ip) $tg_lines[] = '🌐 เครือข่าย: อินเทอร์เน็ตสำนักงาน';
							if ($gps_in !== '') $tg_lines[] = '📍 พิกัด: https://maps.google.com/?q=' . $gps_in;
							@mo_telegram_send_message($np['chat_id'], implode("\n", $tg_lines));
						}
					}
					mo_ui_result_card(
						'ลงเวลาเข้างานเรียบร้อยแล้ว (' . $now_time . ')',
						'?name=calendarswork&file=person&person=' . $uid . $proxy_qs_raw,
						'success',
						1,
						'สถานะ: ' . $p_work . ($is_proxy ? ' · ลงเวลาแทนโดย ' . $proxy_sec_name : '') . ($gps_in !== '' ? ' · บันทึกพิกัด GPS แล้ว' : '')
					);
					return;
				} else {
					$mo_err = 'ไม่สามารถบันทึกลงเวลาได้ กรุณาลองใหม่อีกครั้ง';
				}
			}
		}
	}
}
// 2) บันทึกลงเวลาเลิกงาน
elseif ($op === 'calendar_out' && $_SERVER['REQUEST_METHOD'] === 'POST') {
	if (!$today_row || empty($today_row['id'])) {
		$mo_err = 'กรุณาลงเวลาเข้างานก่อนลงเวลาเลิกงาน';
	} elseif (!empty($today_row['timeout2'])) {
		$mo_err = ($is_proxy ? 'ผู้บริหารท่านนี้' : 'คุณ') . 'ได้ลงเวลาเลิกงานของวันนี้เรียบร้อยแล้ว (' . trim((string)$today_row['timeout2']) . ')';
	} else {
		$gps_out = mo_cw_sanitize_gps($_POST['gps_coords'] ?? '');
		$is_wfh_today = (strpos((string)($today_row['p_work'] ?? ''), 'WFH') !== false);
		$work_detail = trim(strip_tags((string)($_POST['work_detail'] ?? '')));
		if (!$is_wfh_today && $work_detail === '') {
			$work_detail = 'ปฏิบัติงานในสำนักงาน';
		}

		$upd = array(
			'timeout2'    => $now_time,
			'work_detail' => $work_detail,
		);
		if ($gps_out !== '') $upd['gps_out'] = $gps_out;
		if ($is_proxy) {
			$upd['recorded_by']      = $proxy_sec_id;
			$upd['recorded_by_name'] = $proxy_sec_name;
		}

		$ok = $db->update_db(
			TB_CALENDARSWORK,
			$upd,
			"id='" . intval($today_row['id']) . "' AND person='{$uid}'"
		);
		if ($ok) {
			if ($is_proxy) {
				mo_proxy_audit($__proxy, 'proxy_attendance_out', 'ลงเวลาเลิกงาน (เวลา ' . $now_time . ')');
			}
			if (!empty($tcfg['telegram_receipt']) && function_exists('mo_telegram_is_ready') && mo_telegram_is_ready() && function_exists('mo_telegram_get_notify_prefs')) {
				$np = mo_telegram_get_notify_prefs('user', $uid);
				if (!empty($np['linked']) && !empty($np['enabled']) && !empty($np['chat_id'])) {
					$tg_lines = array(
						'🏁 บันทึกลงเวลาเลิกงานสำเร็จ',
						'ผู้ลงเวลา: ' . ($arr['user']['category_name'] ?? ''),
						'เวลาเข้า: ' . trim((string)$today_row['timeout']),
						'เวลาเลิก: ' . $now_time,
						'วันที่: ' . $today_ymd,
					);
					if ($is_proxy) $tg_lines[] = '📝 บันทึกแทนโดย: ' . $proxy_sec_name;
					if ($is_wfh_today && $work_detail !== '') $tg_lines[] = '📝 ผลงาน: ' . mb_substr($work_detail, 0, 120, 'UTF-8');
					if ($gps_out !== '') $tg_lines[] = '📍 พิกัด: https://maps.google.com/?q=' . $gps_out;
					@mo_telegram_send_message($np['chat_id'], implode("\n", $tg_lines));
				}
			}
			mo_ui_result_card(
				'ลงเวลาเลิกงานเรียบร้อยแล้ว (' . $now_time . ')',
				'?name=calendarswork&file=person&person=' . $uid . $proxy_qs_raw,
				'success',
				1,
				($is_proxy ? 'ลงเวลาแทนโดย ' . $proxy_sec_name : 'ขอบคุณสำหรับการปฏิบัติงานวันนี้') . ($gps_out !== '' ? ' · บันทึกพิกัด GPS แล้ว' : '')
			);
			return;
		} else {
			$mo_err = 'ไม่สามารถบันทึกลงเวลาเลิกงานได้ กรุณาลองใหม่อีกครั้ง';
		}
	}
}

// โหลดประวัติลงเวลา 7 วันล่าสุด
$recent_rows = array();
$res_hist = $db->select_query("SELECT date_event, p_work, timeout, timeout2, gps_in, gps_out, work_detail, recorded_by, recorded_by_name FROM " . TB_CALENDARSWORK . " WHERE person='{$uid}' ORDER BY date_event DESC, id DESC LIMIT 7");
if ($res_hist) {
	while ($hr = $db->fetch($res_hist)) $recent_rows[] = $hr;
}

$thaiweek  = array('วันอาทิตย์', 'วันจันทร์', 'วันอังคาร', 'วันพุธ', 'วันพฤหัสบดี', 'วันศุกร์', 'วันเสาร์');
$thaimonth = array('มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม');
$thai_today = $thaiweek[intval(date('w'))] . 'ที่ ' . intval(date('j')) . ' ' . $thaimonth[intval(date('n')) - 1] . ' พ.ศ. ' . (intval(date('Y')) + 543);

$pic_file = !empty($arr['user']['pic']) ? ('usericon/' . basename((string)$arr['user']['pic']) . '.jpg') : 'usericon/user.jpg';
$has_in   = ($today_row && trim((string)($today_row['timeout'] ?? '')) !== '');
$has_out  = ($today_row && trim((string)($today_row['timeout2'] ?? '')) !== '');
$is_wfh_today = ($today_row && strpos((string)($today_row['p_work'] ?? ''), 'WFH') !== false);

// การปฏิบัติราชการของคนในกลุ่มงานตัวเอง (รายวัน เฉพาะ ไปราชการ / ลา / ไม่ทราบสาเหตุ / ขาดราชการ)
$my_working = intval($arr['user']['working'] ?? 0);
$my_working_name = 'กลุ่มงานของฉัน';
if ($my_working > 0 && defined('TB_WORKING_CAT')) {
	$res_wk = $db->select_query("SELECT category_name FROM " . TB_WORKING_CAT . " WHERE id='{$my_working}' LIMIT 1");
	$wk_row = $res_wk ? $db->fetch($res_wk) : null;
	if (!empty($wk_row['category_name'])) {
		$my_working_name = trim((string)$wk_row['category_name']);
	}
}

$gdate = trim((string)($_GET['gdate'] ?? ''));
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/', $gdate)) {
	$gdate = $today_ymd;
}
$g_ts   = strtotime($gdate);
$g_prev = date('Y-m-d', strtotime('-1 day', $g_ts));
$g_next = date('Y-m-d', strtotime('+1 day', $g_ts));
$thai_gdate = $thaiweek[intval(date('w', $g_ts))] . 'ที่ ' . intval(date('j', $g_ts)) . ' ' . $thaimonth[intval(date('n', $g_ts)) - 1] . ' พ.ศ. ' . (intval(date('Y', $g_ts)) + 543);

$group_rows = array();
$group_checked_count = 0;
if ($my_working > 0) {
	$gdate_esc = mysql_real_escape_string($gdate);
	// ดึงรายชื่อบุคลากรทุกคนในกลุ่มงานที่เปิดใช้งานอยู่
	$res_mems = $db->select_query(
		"SELECT id, category_name, posit FROM " . TB_user
		. " WHERE working='{$my_working}' AND status='1' ORDER BY level ASC, id ASC"
	);
	$mems = array();
	$mem_ids = array();
	if ($res_mems) {
		while ($m = $db->fetch($res_mems)) {
			$mid = intval($m['id'] ?? 0);
			if ($mid <= 0) continue;
			$mems[$mid] = $m;
			$mem_ids[] = $mid;
		}
	}
	// ดึงสถานะการลงเวลาของทุกคนในกลุ่มงานสำหรับวันที่เลือก
	$att_map = array();
	if (!empty($mem_ids)) {
		$res_att = $db->select_query(
			"SELECT id, person, p_work, timeout, timeout2 FROM " . TB_CALENDARSWORK
			. " WHERE person IN (" . implode(',', $mem_ids) . ") AND TRIM(date_event)='{$gdate_esc}' ORDER BY id DESC"
		);
		if ($res_att) {
			while ($ar = $db->fetch($res_att)) {
				$pid = intval($ar['person'] ?? 0);
				if ($pid > 0 && !isset($att_map[$pid])) {
					$att_map[$pid] = $ar;
				}
			}
		}
	}
	foreach ($mems as $mid => $m) {
		$att = isset($att_map[$mid]) ? $att_map[$mid] : null;
		$pw = $att ? trim((string)($att['p_work'] ?? '')) : '';
		$t1 = $att ? trim((string)($att['timeout'] ?? '')) : '';
		if ($att && ($pw !== '' || $t1 !== '')) {
			if (stripos($pw, 'WFH') !== false) {
				$st_label = 'ลงเวลาแล้ว (WFH)';
				$st_cls   = 'text-bg-success';
				$group_checked_count++;
			} elseif ($pw === 'ไปราชการ') {
				$st_label = 'ไปราชการ';
				$st_cls   = 'text-bg-info text-dark';
			} elseif (strpos($pw, 'ลา') === 0) {
				$st_label = $pw;
				$st_cls   = 'text-bg-warning text-dark';
			} elseif ($pw === 'ขาดราชการ' || $pw === 'ไม่ทราบสาเหตุ') {
				$st_label = $pw;
				$st_cls   = 'text-bg-danger';
			} else {
				$st_label = 'ลงเวลาแล้ว';
				$st_cls   = 'text-bg-success';
				$group_checked_count++;
			}
		} else {
			$st_label = 'ยังไม่ลงเวลา';
			$st_cls   = 'text-bg-light text-muted border';
		}
		$group_rows[] = array(
			'id'            => $mid,
			'category_name' => (string)($m['category_name'] ?? '-'),
			'posit'         => (string)($m['posit'] ?? ''),
			'status_label'  => $st_label,
			'status_cls'    => $st_cls,
		);
	}
}
?>
<style>
.mo-cw-radio { cursor: pointer; display: block; }
.mo-cw-radio input { display: none; }
.mo-cw-radio__box {
	border: 2px solid var(--mo-border);
	border-radius: 0.75rem;
	padding: 0.75rem 0.9rem;
	background: #fff;
	transition: border-color .15s, background-color .15s, box-shadow .15s;
}
.mo-cw-radio input:checked + .mo-cw-radio__box {
	border-color: var(--mo-primary);
	background: var(--mo-primary-soft);
	box-shadow: 0 0 0 3px rgba(var(--mo-primary-rgb, 11, 92, 173), 0.14);
}
</style>
<div class="container-md py-3 px-2 px-md-3" style="max-width:860px;">
<?php
$hdr_actions = array(
	array('label' => 'สมุดลงเวลาของฉัน', 'href' => '?name=calendarswork&file=myreport', 'class' => 'btn-outline-primary'),
	array('label' => '← กลับหน้าแรก', 'href' => 'index.php', 'class' => 'btn-outline-secondary'),
);
if (!empty($_SESSION['admin_user'])) {
	array_unshift($hdr_actions, array('label' => 'ตั้งค่า GPS / IP (Admin)', 'href' => '?name=admin&file=time_settings', 'class' => 'btn-outline-secondary'));
}
mo_ui_page_header($is_proxy ? 'ลงเวลาปฏิบัติราชการแทนผู้บริหาร' : 'ลงเวลาปฏิบัติราชการ', $thai_today, $hdr_actions);
if ($is_proxy) {
	mo_proxy_render_banner($__proxy, 'ลงเวลาปฏิบัติราชการ');
}
mo_ui_alert($mo_msg, 'success');
mo_ui_alert($mo_err, 'danger');
?>

	<!-- การ์ดลงเวลาหลัก -->
	<div class="card shadow-sm border mb-4 overflow-hidden">
		<div class="card-body p-3 p-md-4">
			<div class="row g-4 align-items-center">
				<div class="col-12 col-sm-4 text-center">
					<img src="<?=mo_e($pic_file);?>" alt="ภาพสมาชิก" class="rounded-3 border shadow-sm" style="width:128px;height:152px;object-fit:cover;">
					<div class="fw-bold text-dark mt-2"><?=mo_e($arr['user']['category_name'] ?? '');?></div>
					<?php if (!empty($arr['user']['posit'])) { ?>
						<div class="small text-muted"><?=mo_e($arr['user']['posit']);?></div>
					<?php } ?>
				</div>

				<div class="col-12 col-sm-8 text-center text-sm-start">
					<div class="small text-muted fw-semibold mb-1">เวลาปัจจุบัน (ประเทศไทย · อ้างอิงเซิร์ฟเวอร์)</div>
					<div id="mo-live-clock" class="display-5 fw-bold text-primary mb-2" style="font-variant-numeric:tabular-nums;"><?=mo_e(date('H:i:s'));?></div>

					<div class="d-flex flex-wrap justify-content-center justify-content-sm-start gap-2 mb-3">
						<?php if ($is_office_ip) { ?>
							<span class="badge rounded-pill text-bg-success px-3 py-2">🌐 เครือข่ายสำนักงาน</span>
						<?php } ?>
						<?php if ($has_in) { ?>
							<span class="badge rounded-pill text-bg-success px-3 py-2">เข้างานแล้ว: <?=mo_e($today_row['timeout']);?></span>
						<?php } else { ?>
							<span class="badge rounded-pill text-bg-light border text-dark px-3 py-2">ยังไม่ลงเวลาเข้างาน</span>
						<?php } ?>
						<?php if ($has_out) { ?>
							<span class="badge rounded-pill text-bg-primary px-3 py-2">เลิกงานแล้ว: <?=mo_e($today_row['timeout2']);?></span>
						<?php } elseif ($has_in) { ?>
							<span class="badge rounded-pill text-bg-warning text-dark px-3 py-2">รอลงเวลาเลิกงาน</span>
						<?php } ?>
					</div>

					<?php if (!$has_in || !$has_out) { ?>
					<!-- กล่องสถานะพิกัด GPS + ระยะห่างจากสำนักงาน -->
					<div class="p-2 px-3 rounded border bg-light mb-3 text-start small" id="mo-gps-box">
						<div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
							<span id="mo-gps-status" class="fw-semibold text-secondary">📍 กำลังดึงพิกัด GPS...</span>
							<div class="d-flex gap-1">
								<a id="mo-gps-map-link" href="#" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm py-0 px-2 d-none">ดูแผนที่</a>
								<button type="button" id="mo-gps-refresh" class="btn btn-outline-secondary btn-sm py-0 px-2">ดึงพิกัดใหม่</button>
							</div>
						</div>
						<div id="mo-gps-dist" class="small mt-1 text-muted"></div>
					</div>
					<?php } ?>

					<?php if (!$has_in) { ?>
					<form name="myform" method="post" action="?name=calendarswork&amp;file=person&amp;op=calendar_add<?=$proxy_qs_amp;?>" class="mt-2 text-start">
						<?php if ($is_proxy) echo $__proxy['hidden_fields']; ?>
						<input type="hidden" name="gps_coords" id="mo-gps-input" value="">

						<div class="row g-2 mb-3">
							<div class="col-12 <?=!empty($tcfg['allow_wfh']) ? 'col-md-6' : '';?>">
								<label class="mo-cw-radio">
									<input type="radio" name="P_WORK" value="มาปฏิบัติราชการ" checked>
									<div class="mo-cw-radio__box">
										<div class="fw-bold text-dark">🏢 มาปฏิบัติราชการ</div>
										<div class="small text-muted">ภายในสำนักงาน (รัศมี <?=intval($tcfg['radius_meters']);?> ม. หรือ Wi-Fi สำนักงาน)</div>
									</div>
								</label>
							</div>
							<?php if (!empty($tcfg['allow_wfh'])) { ?>
							<div class="col-12 col-md-6">
								<label class="mo-cw-radio">
									<input type="radio" name="P_WORK" value="ปฏิบัติงานนอกสถานที่ (WFH)">
									<div class="mo-cw-radio__box">
										<div class="fw-bold text-dark">🏠 นอกสถานที่ (WFH)</div>
										<div class="small text-muted">ลงเวลาจากภายนอกได้ พร้อมบันทึกผลงานตอนเลิกงาน</div>
									</div>
								</label>
							</div>
							<?php } ?>
						</div>

						<div class="d-grid mt-3">
							<button type="submit" name="submit" id="mo-btn-checkin" class="btn btn-primary btn-lg fw-semibold d-inline-flex align-items-center justify-content-center gap-2">
								<svg class="mo-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
								<span><?=$is_proxy ? 'บันทึกลงเวลาเข้างานแทนผู้บริหาร' : 'บันทึกลงเวลาเข้างาน';?></span>
							</button>
						</div>
					</form>
					<?php } elseif (!$has_out) { ?>
					<form id="mo-checkout-form" method="post" action="?name=calendarswork&amp;file=person&amp;op=calendar_out<?=$proxy_qs_amp;?>" class="mt-2 text-start">
						<?php if ($is_proxy) echo $__proxy['hidden_fields']; ?>
						<input type="hidden" name="gps_coords" id="mo-gps-input" value="">
						<?php if ($is_wfh_today) { ?>
						<div class="mb-3">
							<label class="form-label small fw-semibold mb-1" for="mo-work-detail">รายละเอียดผลการปฏิบัติงานวันนี้ (WFH)</label>
							<textarea id="mo-work-detail" name="work_detail" rows="3" class="form-control" placeholder="สรุปงานที่ได้ดำเนินการวันนี้..." required></textarea>
						</div>
						<?php } ?>
						<div class="d-grid mt-3">
							<button type="submit" id="mo-btn-checkout" class="btn btn-primary btn-lg fw-semibold d-inline-flex align-items-center justify-content-center gap-2">
								<svg class="mo-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4"/><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/></svg>
								<span><?=$is_proxy ? 'บันทึกลงเวลาเลิกงานแทนผู้บริหาร' : 'บันทึกลงเวลาเลิกงาน';?></span>
							</button>
						</div>
					</form>
					<?php } else { ?>
					<div class="alert alert-success py-2 px-3 mb-0 small fw-semibold">
						ลงเวลาเข้างานและเลิกงานของวันนี้ครบถ้วนเรียบร้อยแล้ว
					</div>
					<?php } ?>

					<div class="text-muted mt-3" style="font-size:12px;">IP: <?=mo_e($now_ip);?></div>
				</div>
			</div>
		</div>
	</div>

	<!-- ประวัติการลงเวลา 7 วันล่าสุด -->
	<?php
	mo_ui_card_start('ประวัติการลงเวลาล่าสุด (7 รายการ)');
	if (empty($recent_rows)) {
		mo_ui_empty('ยังไม่มีประวัติการลงเวลา');
	} else {
		mo_ui_table_start(array(
			'วันที่',
			'สถานะ / รายละเอียด',
			array('label' => 'เวลาเข้างาน', 'class' => 'text-center'),
			array('label' => 'เวลาเลิกงาน', 'class' => 'text-center'),
		), 'table table-hover table-striped table-bordered align-middle mb-0 small');
		foreach ($recent_rows as $hr) {
			$ts = strtotime(trim((string)($hr['date_event'] ?? '')));
			$d_lbl = ($ts && function_exists('thai_date_fullmonth')) ? thai_date_fullmonth($ts) : trim((string)($hr['date_event'] ?? '-'));
			$wd   = trim((string)($hr['work_detail'] ?? ''));
			$rby  = trim((string)($hr['recorded_by_name'] ?? ''));
	?>
		<tr>
			<td class="fw-semibold text-nowrap"><?=mo_e($d_lbl);?></td>
			<td>
				<div><?=mo_e($hr['p_work'] ?? '-');?></div>
				<?php if ($wd !== '' && $wd !== 'ปฏิบัติงานในสำนักงาน') { ?>
					<div class="text-muted" style="font-size:11.5px;"><?=mo_e($wd);?></div>
				<?php } ?>
				<?php if ($rby !== '') { ?>
					<div class="text-warning-emphasis" style="font-size:11.5px;">&#9998; ลงเวลาแทนโดย <?=mo_e($rby);?></div>
				<?php } ?>
			</td>
			<td class="text-center text-nowrap text-success fw-semibold"><?=mo_e(trim((string)($hr['timeout'] ?? '')) ?: '-');?></td>
			<td class="text-center text-nowrap text-primary fw-semibold"><?=mo_e(trim((string)($hr['timeout2'] ?? '')) ?: '-');?></td>
		</tr>
	<?php
		}
		mo_ui_table_end();
	}
	mo_ui_card_end();
	?>

	<!-- การปฏิบัติราชการของคนในกลุ่มงานตัวเอง (รายวัน) -->
	<div id="mo-group-attendance" class="mt-4">
	<?php
	mo_ui_card_start('การปฏิบัติราชการในกลุ่มงาน (' . $my_working_name . ')');
	?>
		<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
			<div class="small fw-semibold text-primary">
				📅 <?=mo_e($thai_gdate);?>
				<span class="badge rounded-pill text-bg-light border text-dark ms-1">ทั้งหมด <?=count($group_rows);?> คน</span>
				<span class="badge rounded-pill text-bg-success ms-1">ลงเวลาแล้ว <?=$group_checked_count;?> คน</span>
			</div>
			<form method="get" action="index.php#mo-group-attendance" class="d-flex flex-wrap align-items-center gap-1">
				<input type="hidden" name="name" value="calendarswork">
				<input type="hidden" name="file" value="person">
				<input type="hidden" name="person" value="<?=$uid;?>">
				<a href="?name=calendarswork&amp;file=person&amp;person=<?=$uid;?>&amp;gdate=<?=mo_e($g_prev);?>#mo-group-attendance" class="btn btn-outline-secondary btn-sm fw-semibold" title="วันก่อนหน้า">&lsaquo; วันก่อน</a>
				<input type="date" name="gdate" value="<?=mo_e($gdate);?>" class="form-control form-control-sm" style="width:auto;" onchange="this.form.submit();" aria-label="เลือกวันที่">
				<a href="?name=calendarswork&amp;file=person&amp;person=<?=$uid;?>&amp;gdate=<?=mo_e($g_next);?>#mo-group-attendance" class="btn btn-outline-secondary btn-sm fw-semibold" title="วันถัดไป">วันถัดไป &rsaquo;</a>
				<?php if ($gdate !== $today_ymd) { ?>
					<a href="?name=calendarswork&amp;file=person&amp;person=<?=$uid;?>&amp;gdate=<?=mo_e($today_ymd);?>#mo-group-attendance" class="btn btn-outline-primary btn-sm fw-semibold">วันนี้</a>
				<?php } ?>
			</form>
		</div>
	<?php
	if (empty($group_rows)) {
		mo_ui_empty('ไม่พบรายชื่อบุคลากรในกลุ่มงานนี้');
	} else {
		mo_ui_table_start(array(
			array('label' => 'ที่', 'class' => 'text-center', 'width' => '52'),
			'ชื่อ - สกุล / ตำแหน่ง',
			array('label' => 'สถานะ', 'class' => 'text-center', 'width' => '180'),
		), 'table table-hover table-striped table-bordered align-middle mb-0 small');
		$gi = 1;
		foreach ($group_rows as $gr) {
	?>
		<tr>
			<td class="text-center text-muted fw-semibold"><?=$gi++;?></td>
			<td>
				<div class="fw-semibold text-dark"><?=mo_e($gr['category_name'] ?? '-');?></div>
				<?php if (!empty($gr['posit'])) { ?>
					<div class="text-muted" style="font-size:11.5px;"><?=mo_e($gr['posit']);?></div>
				<?php } ?>
			</td>
			<td class="text-center text-nowrap">
				<span class="badge rounded-pill <?=mo_e($gr['status_cls']);?> px-3 py-2"><?=mo_e($gr['status_label']);?></span>
			</td>
		</tr>
	<?php
		}
		mo_ui_table_end();
	}
	mo_ui_card_end();
	?>
	</div>
</div>
<?php if ($has_in && !$has_out) { ?>
<div class="modal fade" id="mo-checkout-confirm-modal" tabindex="-1" aria-labelledby="mo-checkout-modal-title" aria-describedby="mo-checkout-modal-desc" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered" style="max-width:420px;">
		<div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
			<div class="modal-header border-0 pb-0 pt-3 px-4 justify-content-end">
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิด"></button>
			</div>
			<div class="modal-body text-center px-4 pt-1 pb-3">
				<div class="mx-auto mb-3 d-inline-flex align-items-center justify-content-center rounded-circle" style="width:64px;height:64px;background:var(--mo-primary-soft);color:var(--mo-primary);">
					<svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
						<path d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4"/>
						<path d="M10 17l5-5-5-5"/>
						<path d="M15 12H3"/>
					</svg>
				</div>
				<h5 class="modal-title fw-bold text-dark mb-2" id="mo-checkout-modal-title">ยืนยันการลงเวลาเลิกงาน</h5>
				<p class="text-secondary mb-3" id="mo-checkout-modal-desc">ยืนยันว่าต้องการบันทึกลงเวลาเลิกงานหรือไม่?</p>
				<div class="rounded-3 bg-light border p-3 small text-start mb-2">
					<div class="d-flex justify-content-between align-items-center mb-1">
						<span class="text-muted">เวลาเข้างานวันนี้</span>
						<span class="fw-semibold text-success"><?=mo_e(trim((string)($today_row['timeout'] ?? '')) ?: '-');?></span>
					</div>
					<div class="d-flex justify-content-between align-items-center">
						<span class="text-muted">เวลาปัจจุบัน</span>
						<span id="mo-checkout-modal-time" class="fw-bold text-primary" style="font-variant-numeric:tabular-nums;"><?=mo_e(date('H:i:s'));?> น.</span>
					</div>
				</div>
				<div class="text-muted" style="font-size:12px;">เมื่อบันทึกแล้วจะไม่สามารถแก้ไขเวลาเลิกงานด้วยตนเองได้</div>
			</div>
			<div class="modal-footer border-0 px-4 pb-4 pt-1 d-flex gap-2">
				<button type="button" id="mo-checkout-cancel" class="btn btn-outline-secondary fw-semibold flex-fill py-2" data-bs-dismiss="modal">ยกเลิก</button>
				<button type="button" id="mo-checkout-confirm" class="btn btn-primary fw-semibold flex-fill py-2 d-inline-flex align-items-center justify-content-center gap-2">
					<svg class="mo-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4"/><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/></svg>
					<span id="mo-checkout-confirm-label">เลิกงาน</span>
				</button>
			</div>
		</div>
	</div>
</div>
<?php } ?>
<script>
(function(){
	// 1) นาฬิกาเรียลไทม์เวลาไทย (Asia/Bangkok)
	var el = document.getElementById('mo-live-clock');
	var modalTimeEl = document.getElementById('mo-checkout-modal-time');
	if (el || modalTimeEl) {
		var serverMs = <?=intval(time()) * 1000;?>;
		var offset = serverMs - Date.now();
		var fmt = (typeof Intl !== 'undefined' && Intl.DateTimeFormat)
			? new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Bangkok', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false })
			: null;
		function pad(n){ return n < 10 ? '0' + n : '' + n; }
		function tick(){
			var d = new Date(Date.now() + offset);
			var nowStr = fmt ? fmt.format(d) : (pad(d.getHours()) + ':' + pad(d.getMinutes()) + ':' + pad(d.getSeconds()));
			if (el) el.textContent = nowStr;
			if (modalTimeEl) modalTimeEl.textContent = nowStr + ' น.';
		}
		tick();
		setInterval(tick, 1000);
	}

	// 2) ระบบดึงพิกัด GPS + คำนวณระยะห่างจากสำนักงาน (Haversine)
	var OFFICE_LAT = <?=json_encode((float)$tcfg['office_lat']);?>;
	var OFFICE_LNG = <?=json_encode((float)$tcfg['office_lng']);?>;
	var RADIUS_M   = <?=intval($tcfg['radius_meters']);?>;
	var ENFORCE    = <?=!empty($tcfg['enforce_geofence']) ? 'true' : 'false';?>;
	var OFFICE_IP  = <?=$is_office_ip ? 'true' : 'false';?>;

	var gpsInput  = document.getElementById('mo-gps-input');
	var gpsStatus = document.getElementById('mo-gps-status');
	var gpsDist   = document.getElementById('mo-gps-dist');
	var gpsMap    = document.getElementById('mo-gps-map-link');
	var gpsBtn    = document.getElementById('mo-gps-refresh');
	var btnCheckin = document.getElementById('mo-btn-checkin');
	var lastDist  = null;

	function haversine(lat1, lon1, lat2, lon2) {
		var R = 6371000;
		var toRad = function(v){ return v * Math.PI / 180; };
		var dLat = toRad(lat2 - lat1), dLon = toRad(lon2 - lon1);
		var a = Math.sin(dLat / 2) * Math.sin(dLat / 2)
			+ Math.cos(toRad(lat1)) * Math.cos(toRad(lat2))
			* Math.sin(dLon / 2) * Math.sin(dLon / 2);
		return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(Math.max(0, 1 - a)));
	}

	function selectedMode() {
		var r = document.querySelector('input[name="P_WORK"]:checked');
		return r ? r.value : 'มาปฏิบัติราชการ';
	}

	function updateCheckinState() {
		if (!btnCheckin) return;
		var mode = selectedMode();
		if (mode !== 'มาปฏิบัติราชการ' || !ENFORCE || OFFICE_IP) {
			btnCheckin.disabled = false;
			return;
		}
		if (lastDist !== null && lastDist <= RADIUS_M) {
			btnCheckin.disabled = false;
		} else {
			btnCheckin.disabled = true;
		}
	}

	var radios = document.querySelectorAll('input[name="P_WORK"]');
	for (var i = 0; i < radios.length; i++) {
		radios[i].addEventListener('change', updateCheckinState);
	}

	function fetchGps() {
		if (!gpsStatus || !gpsInput) return;
		if (!navigator.geolocation) {
			gpsStatus.className = 'fw-semibold text-warning';
			gpsStatus.textContent = OFFICE_IP ? '🌐 ผ่านเครือข่ายสำนักงาน (ไม่ต้องใช้ GPS)' : '📍 เบราว์เซอร์นี้ไม่รองรับ GPS';
			updateCheckinState();
			return;
		}
		gpsStatus.className = 'fw-semibold text-secondary';
		gpsStatus.textContent = '📍 กำลังค้นหาพิกัด GPS...';
		navigator.geolocation.getCurrentPosition(
			function(pos) {
				var lat = pos.coords.latitude;
				var lng = pos.coords.longitude;
				var acc = Math.round(pos.coords.accuracy || 0);
				var val = lat.toFixed(6) + ',' + lng.toFixed(6);
				gpsInput.value = val;
				lastDist = Math.round(haversine(lat, lng, OFFICE_LAT, OFFICE_LNG));

				gpsStatus.className = 'fw-semibold text-success';
				gpsStatus.textContent = '📍 พิกัด: ' + val + (acc > 0 ? ' (±' + acc + ' ม.)' : '');
				if (gpsDist) {
					if (OFFICE_IP) {
						gpsDist.className = 'small mt-1 text-success fw-semibold';
						gpsDist.textContent = '🌐 เชื่อมต่อผ่านเครือข่ายสำนักงาน · ห่างจากจุดพิกัดสำนักงาน ' + lastDist.toLocaleString() + ' เมตร';
					} else if (lastDist <= RADIUS_M) {
						gpsDist.className = 'small mt-1 text-success fw-semibold';
						gpsDist.textContent = '✅ อยู่ในรัศมีสำนักงาน (ห่าง ' + lastDist.toLocaleString() + ' ม. / กำหนดไม่เกิน ' + RADIUS_M + ' ม.)';
					} else {
						gpsDist.className = 'small mt-1 text-danger fw-semibold';
						gpsDist.textContent = '⚠️ อยู่นอกรัศมีสำนักงาน (ห่าง ' + lastDist.toLocaleString() + ' ม. / กำหนดไม่เกิน ' + RADIUS_M + ' ม.) — หากปฏิบัติงานนอกสถานที่ให้เลือกโหมด WFH';
					}
				}
				if (gpsMap) {
					gpsMap.href = 'https://maps.google.com/?q=' + encodeURIComponent(val);
					gpsMap.classList.remove('d-none');
				}
				updateCheckinState();
			},
			function(err) {
				gpsInput.value = '';
				lastDist = null;
				if (OFFICE_IP) {
					gpsStatus.className = 'fw-semibold text-success';
					gpsStatus.textContent = '🌐 ผ่านเครือข่ายสำนักงาน (สามารถลงเวลาได้ทันที)';
				} else {
					gpsStatus.className = 'fw-semibold text-warning';
					gpsStatus.textContent = (err && err.code === 1)
						? '📍 ยังไม่อนุญาตเข้าถึงตำแหน่ง (กรุณากดอนุญาตตำแหน่งที่เบราว์เซอร์แล้วกดดึงพิกัดใหม่)'
						: '📍 ไม่สามารถดึงพิกัดได้ในขณะนี้';
				}
				updateCheckinState();
			},
			{ enableHighAccuracy: true, timeout: 8000, maximumAge: 30000 }
		);
	}

	if (gpsBtn) gpsBtn.addEventListener('click', fetchGps);
	if (gpsInput) fetchGps();
	updateCheckinState();

	// 3) ป็อปอัพยืนยันการลงเวลาเลิกงาน
	var checkoutForm = document.getElementById('mo-checkout-form');
	var modalEl      = document.getElementById('mo-checkout-confirm-modal');
	var btnConfirm   = document.getElementById('mo-checkout-confirm');
	var btnCancel    = document.getElementById('mo-checkout-cancel');
	var confirmLabel = document.getElementById('mo-checkout-confirm-label');
	if (checkoutForm && modalEl && btnConfirm) {
		if (modalEl.parentNode !== document.body) {
			document.body.appendChild(modalEl);
		}
		var checkoutConfirmed = false;
		var fallbackBackdrop = null;
		var fallbackOpen = false;

		function hasBootstrapModal() {
			return !!(window.bootstrap && window.bootstrap.Modal);
		}

		function showFallbackModal() {
			if (fallbackOpen) return;
			fallbackOpen = true;
			if (!fallbackBackdrop) {
				fallbackBackdrop = document.createElement('div');
				fallbackBackdrop.className = 'modal-backdrop fade show';
				document.body.appendChild(fallbackBackdrop);
			}
			modalEl.style.display = 'block';
			modalEl.classList.add('show');
			modalEl.removeAttribute('aria-hidden');
			modalEl.setAttribute('aria-modal', 'true');
			document.body.classList.add('modal-open');
			try { modalEl.focus(); } catch (err) {}
		}

		function hideFallbackModal() {
			fallbackOpen = false;
			modalEl.classList.remove('show');
			modalEl.style.display = 'none';
			modalEl.setAttribute('aria-hidden', 'true');
			modalEl.removeAttribute('aria-modal');
			document.body.classList.remove('modal-open');
			if (fallbackBackdrop && fallbackBackdrop.parentNode) {
				fallbackBackdrop.parentNode.removeChild(fallbackBackdrop);
			}
			fallbackBackdrop = null;
		}

		function openCheckoutModal() {
			if (hasBootstrapModal()) {
				window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
			} else {
				showFallbackModal();
			}
		}

		function closeCheckoutModal() {
			if (hasBootstrapModal()) {
				var inst = window.bootstrap.Modal.getInstance(modalEl);
				if (inst) inst.hide();
			}
			hideFallbackModal();
		}

		function resetCheckoutState() {
			checkoutConfirmed = false;
			btnConfirm.disabled = false;
			if (btnCancel) btnCancel.disabled = false;
			if (confirmLabel) confirmLabel.textContent = 'เลิกงาน';
		}

		var dismissBtns = modalEl.querySelectorAll('[data-bs-dismiss="modal"]');
		for (var j = 0; j < dismissBtns.length; j++) {
			dismissBtns[j].addEventListener('click', function () {
				if (fallbackOpen) hideFallbackModal();
			});
		}
		modalEl.addEventListener('click', function (e) {
			if (fallbackOpen && e.target === modalEl) {
				hideFallbackModal();
			}
		});
		document.addEventListener('keydown', function (e) {
			if (fallbackOpen && e.key === 'Escape') {
				hideFallbackModal();
			}
		});

		checkoutForm.addEventListener('submit', function (e) {
			if (checkoutConfirmed) return;
			e.preventDefault();
			openCheckoutModal();
		});

		btnConfirm.addEventListener('click', function () {
			if (checkoutConfirmed) return;
			checkoutConfirmed = true;
			btnConfirm.disabled = true;
			if (btnCancel) btnCancel.disabled = true;
			if (confirmLabel) confirmLabel.textContent = 'กำลังบันทึก...';
			checkoutForm.submit();
		});

		window.addEventListener('pageshow', function () {
			resetCheckoutState();
			closeCheckoutModal();
		});
	}
})();
</script>
