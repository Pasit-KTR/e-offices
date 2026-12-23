<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

$op     = trim((string)($_GET['op'] ?? ''));
$action = trim((string)($_GET['action'] ?? ''));
$doc_id = intval($_GET['id'] ?? 0);
$ProcessOutput = '';

if ($op === 'approval_edit' && $action === 'edit') {
	//////////////////////////////////////////// กรณีแก้ไข Database Edit
	if (CheckLevelUser($_SESSION['user_user'], $op)) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
		$res_u = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$u_esc}' LIMIT 1");
		$arr_u = $res_u ? ($db->fetch($res_u) ?: array()) : array();

		$res_a = $db->select_query("SELECT * FROM " . TB_APPROVAL . " WHERE id='{$doc_id}' LIMIT 1");
		$arr_a = $res_a ? ($db->fetch($res_a) ?: array()) : array();
		$db->closedb();

		$post_comm   = trim((string)($_POST['COMMENT'] ?? ''));
		$post_cat    = trim((string)($_POST['CATEGORY'] ?? ''));
		$post_work   = trim((string)($_POST['WORK'] ?? ''));
		$post_laysen = trim((string)($_POST['LAYSEN1'] ?? ($arr_u['id'] ?? '')));
		$post_namec  = trim((string)($_POST['NAMECOM'] ?? ($arr_u['category_name'] ?? '')));
		$post_detail = trim((string)($_POST['DETAIL'] ?? ''));
		$plain_detail = trim(strip_tags(str_replace('&nbsp;', ' ', $post_detail)));

		// กรณี อนุมัติ / ไม่อนุมัติ / แก้ไข ส่งกลับเจ้าของเรื่องอัตโนมัติ
		if ($post_cat === '' && in_array($post_comm, array('อนุมัติ', 'ไม่อนุมัติ', 'แก้ไข'), true)) {
			$post_cat = (string)intval($arr_a['cat'] ?? 0);
		}
		// กรณี รอง ผอ. กำหนด WORK อัตโนมัติหากไม่ได้ส่งมา
		if (($arr_u['work'] ?? '') == '3' && ($arr_u['odpr'] ?? '') !== 'D2') {
			$post_work = in_array($post_comm, array('อนุมัติ', 'ไม่อนุมัติ'), true) ? '1' : '3';
		} elseif (($arr_u['work'] ?? '') == '2') {
			$post_work = '3';
		} elseif (($arr_u['odpr'] ?? '') === 'D2') {
			$post_work = '2';
		}

		if ($doc_id <= 0 || $post_comm === '' || $post_cat === '' || $post_laysen === '') {
			echo "<script language='javascript'>alert('กรุณาเลือกรายการสั่งการและผู้รับให้ครบถ้วน');history.back();</script>";
			exit();
		}
		if (($post_comm === 'ไม่อนุมัติ' || $post_comm === 'แก้ไข' || $post_comm === 'แก้ไช') && $plain_detail === '') {
			echo "<script language='javascript'>alert('กรุณากรอกความคิดเห็นกรณีไม่อนุมัติหรือส่งแก้ไข');history.back();</script>";
			exit();
		}

		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$db->update_db(TB_APPROVAL, array(
			"category"       => $post_cat,
			"comment"        => htmlspecialchars($post_comm, ENT_QUOTES, 'UTF-8'),
			"namecom"        => htmlspecialchars($post_namec, ENT_QUOTES, 'UTF-8'),
			"edit"           => "",
			"update_date"    => "" . TIMESTAMP . "",
			"enable_comment" => "1"
		), " id='{$doc_id}' ");

		$db->add_db(TB_APPROVAL_COMMENT, array(
			"approval_id" => "{$doc_id}",
			"detail"      => $post_detail,
			"comment"     => htmlspecialchars($post_comm, ENT_QUOTES, 'UTF-8'),
			"work"        => $post_work,
			"laysen1"     => $post_laysen,
			"post_date"   => "" . TIMESTAMP . ""
		));
		$db->closedb();

		$next_url = '?name=approval&op=approval_read&category=' . intval($arr_u['id'] ?? 0);
		if (function_exists('mo_ui_result_card')) {
			mo_ui_result_card('บันทึกการพิจารณาขออนุญาตไปราชการเรียบร้อยแล้ว', $next_url, 'success', 1);
		} else {
			$ProcessOutput .= "<BR><BR><CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"><BR><BR>";
			$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการผ่านหนังสือ เรียบร้อยแล้ว</B></FONT><BR><BR>";
			$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=" . htmlspecialchars($next_url, ENT_QUOTES, 'UTF-8') . "\">";
			$ProcessOutput .= "</CENTER><BR><BR>";
			echo $ProcessOutput;
		}
	} else {
		echo $PermissionFalse;
	}
} elseif ($op === 'approval_edit') {
	//////////////////////////////////////////// กรณีแสดงฟอร์มพิจารณาไปราชการ
	if (CheckLevelUser($_SESSION['user_user'], $op)) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
		$res_cu = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$u_esc}' LIMIT 1");
		$current_user = $res_cu ? ($db->fetch($res_cu) ?: array()) : array();

		$res_a = $db->select_query("SELECT * FROM " . TB_APPROVAL . " WHERE id='{$doc_id}' LIMIT 1");
		$arr_a = $res_a ? ($db->fetch($res_a) ?: array()) : array();

		if (empty($arr_a) || empty($arr_a['id'])) {
			$db->closedb();
			echo "<BR><BR><BR><BR><CENTER><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\"><BR><BR><B>ไม่มีเรื่อง</B></CENTER><BR><BR><BR><BR>";
		} else {
			@mysql_query("UPDATE " . TB_APPROVAL . " SET pageview = pageview+1 WHERE id = '{$doc_id}'");

			$req_uid = intval($arr_a['cat'] ?? 0);
			$res_req = $req_uid > 0 ? $db->select_query("SELECT * FROM " . TB_user . " WHERE id='{$req_uid}' LIMIT 1") : false;
			$req_user = $res_req ? ($db->fetch($res_req) ?: array()) : array();
			$__app_req = mo_approval_requester_info($arr_a, $req_user);

			// รายชื่อผู้ร่วมเดินทาง (fallback กรณีไม่มี snapshot)
			$companion_names = array();
			if (!empty($__app_req['has_snap'])) {
				if (trim((string)($__app_req['person_names'] ?? '')) !== '') {
					$companion_names[] = trim((string)$__app_req['person_names']);
				}
			} elseif (!empty($arr_a['person']) && $arr_a['person'] !== ',0,') {
				$pids = array_filter(array_map('intval', explode(',', (string)$arr_a['person'])), function ($v) { return $v > 0; });
				if (!empty($pids)) {
					$in_sql = implode(',', $pids);
					$user_ord_c = function_exists('mo_user_order_sql') ? mo_user_order_sql('', true) : 'work ASC, id ASC';
					$q_comp = $db->select_query("SELECT category_name FROM " . TB_user . " WHERE id IN ({$in_sql}) ORDER BY " . $user_ord_c);
					while ($q_comp && ($cr = $db->fetch($q_comp))) {
						$companion_names[] = trim((string)$cr['category_name']);
					}
				}
			}
			if (!empty($arr_a['personal'])) {
				$companion_names[] = trim((string)$arr_a['personal']);
			}

			// ประวัติความเห็นผู้บังคับบัญชา
			$comments = array();
			if (!empty($arr_a['enable_comment'])) {
				$res_c = $db->select_query("SELECT * FROM " . TB_APPROVAL_COMMENT . " WHERE approval_id='{$doc_id}' ORDER BY id ASC");
				while ($res_c && ($cmt_row = $db->fetch($res_c))) {
					$c_uid = intval($cmt_row['laysen1'] ?? 0);
					$c_user = false;
					if ($c_uid > 0) {
						$res_cu2 = $db->select_query("SELECT * FROM " . TB_user . " WHERE id='{$c_uid}' LIMIT 1");
						$c_user = $res_cu2 ? $db->fetch($res_cu2) : false;
					}
					$cmt_row['_signer'] = mo_approval_signer_info($cmt_row, $c_user);
					$comments[] = $cmt_row;
				}
			}

			// รายชื่อผู้รับตามตำแหน่ง (เรียงตาม mo_user_order_sql)
			$user_ord_sql = function_exists('mo_user_order_sql') ? mo_user_order_sql('', true) : 'id ASC';

			$group_dir_list = array();
			$q_gd = $db->select_query("SELECT id, category_name FROM " . TB_user . " WHERE odgroup='4' AND odpr!='D2' AND status='1' ORDER BY working ASC, " . $user_ord_sql);
			while ($q_gd && ($r = $db->fetch($q_gd))) $group_dir_list[] = $r;

			$director_list = array();
			$q_dir = $db->select_query("SELECT id, category_name FROM " . TB_user . " WHERE work='2' AND status='1' ORDER BY " . $user_ord_sql);
			while ($q_dir && ($r = $db->fetch($q_dir))) $director_list[] = $r;

			$deputy_list = array();
			$q_dep = $db->select_query("SELECT id, category_name FROM " . TB_user . " WHERE work='3' AND odpr!='D2' AND status='1' ORDER BY " . $user_ord_sql);
			while ($q_dep && ($r = $db->fetch($q_dep))) $deputy_list[] = $r;

			$acting_list = array();
			$q_act = $db->select_query("SELECT id, category_name FROM " . TB_user . " WHERE odpr='D2' AND status='1' ORDER BY " . $user_ord_sql);
			while ($q_act && ($r = $db->fetch($q_act))) $acting_list[] = $r;

			$db->closedb();

			// กำหนดบทบาทของผู้ลงนามปัจจุบัน
			$role_mode = '';
			$role_title = 'การพิจารณา / สั่งการ';
			if ((string)($current_user['work'] ?? '') === '2') {
				$role_mode  = 'director';
				$role_title = 'ผู้อำนวยการสำนักงานพิจารณา';
			} elseif ((string)($current_user['odpr'] ?? '') === 'D2') {
				$role_mode  = 'acting_director';
				$role_title = 'รักษาราชการแทนผู้อำนวยการพิจารณา';
			} elseif ((string)($current_user['work'] ?? '') === '3') {
				$role_mode  = 'deputy';
				$role_title = 'รองผู้อำนวยการสำนักงานพิจารณา';
			} elseif ((string)($current_user['odgroup'] ?? '') === '4') {
				$role_mode  = 'group_dir';
				$role_title = 'ผู้อำนวยการกลุ่มดำเนินการเสนอแฟ้ม';
			} elseif ((string)($current_user['rad'] ?? '') === '11') {
				$role_mode  = 'saraban';
				$role_title = 'เจ้าหน้าที่ดำเนินการเสนอแฟ้ม';
			}

			$__font_cfg  = function_exists('mo_fonts_load_config') ? mo_fonts_load_config() : array();
			$__memo_font = trim((string)($__font_cfg['default_font'] ?? ''));
			$__memo_font = str_replace(array("'", '"', ';', '<', '>'), '', $__memo_font);
			$__font_stack = ($__memo_font !== '' ? "'{$__memo_font}', " : "") . "'TH Sarabun New', 'TH SarabunPSK', 'Sarabun', sans-serif";
			$__pm = function_exists('mo_print_margins') ? mo_print_margins() : array('top_css'=>'2cm','right_css'=>'2cm','bottom_css'=>'2cm','left_css'=>'3cm');

			$esc = function ($v) {
				return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
			};
			$clean_thai = function ($s) {
				$raw = html_entity_decode((string)$s, ENT_QUOTES, 'UTF-8');
				$raw = str_replace(array('&nbsp;', "\xC2\xA0"), ' ', $raw);
				return trim(preg_replace('/\s+/u', ' ', $raw));
			};
			$fmt_thai_date = function ($val) use ($clean_thai) {
				$s = trim((string)$val);
				if ($s === '' || $s === '0000-00-00') return '-';
				$ts = strtotime($s);
				if ($ts === false) return '-';
				return thainumDigit($clean_thai(thai_date_fullmonth($ts)));
			};

			$post_dt_raw = !empty($arr_a['post_date']) ? $clean_thai(ThaiTimeConvert($arr_a['post_date'], '1', '')) : '-';
			$post_dt_raw = trim(preg_replace('/^\s*วันที่\s*/u', '', $post_dt_raw));
			$post_dt_str = thainumDigit($post_dt_raw !== '' ? $post_dt_raw : '-');
			$web_addr_thai = thainumDigit(defined('WEB_ADDRESS') && trim((string)WEB_ADDRESS) !== '' ? (string)WEB_ADDRESS : 'ศธ 04292/');
			$data_dir = defined('DATA_DIR') ? rtrim((string)DATA_DIR, '/\\') : 'data';
			$att1 = trim((string)($arr_a['full_text'] ?? ''));
			$att2 = trim((string)($arr_a['full_texts'] ?? ''));
			$att1_href = ($att1 !== '') ? (is_file($data_dir . '/approval/' . $att1) ? ($data_dir . '/approval/' . $att1) : ('data/approval/' . $att1)) : '';
			$att2_href = ($att2 !== '') ? (is_file($data_dir . '/approval/' . $att2) ? ($data_dir . '/approval/' . $att2) : ('data/approval/' . $att2)) : '';
?>
<link href="style_web.css" rel="stylesheet" type="text/css">
<style type="text/css">
.app-review-wrap {
	width: 100%;
	max-width: 960px;
	margin: 0 auto 24px;
	text-align: left !important;
}
.app-toolbar {
	margin: 12px 0 10px;
	display: flex;
	flex-wrap: wrap;
	justify-content: space-between;
	align-items: center;
	gap: 8px;
}
.app-print-shell {
	width: 100%;
	background: #ffffff;
	border: 1px solid #e2e8f0;
	border-radius: 6px;
	box-shadow: 0 2px 12px rgba(0, 0, 0, 0.06);
	padding: 1.2cm 1.4cm;
	box-sizing: border-box;
	font-family: <?= $__font_stack; ?> !important;
	color: #000000;
	text-align: left !important;
}
.app-print-shell td,
.app-print-shell th,
.app-print-shell div,
.app-print-shell p,
.app-print-shell span {
	font-family: <?= $__font_stack; ?> !important;
	word-break: normal;
	overflow-wrap: break-word;
	line-break: strict;
}
.app-head-wrap {
	position: relative;
	min-height: 1.5cm;
	display: flex;
	align-items: flex-end;
	justify-content: center;
	text-align: center;
	margin-bottom: 3mm;
}
.app-head-wrap .app-head-left {
	position: absolute;
	left: 0;
	bottom: 0;
	display: flex;
	align-items: flex-end;
}
.app-head-wrap .app-crut-img {
	max-width: none !important;
	width: auto !important;
	height: 1.5cm !important;
	display: block !important;
}
.app-head-wrap .app-head-title {
	font-size: 29pt !important;
	font-weight: 700 !important;
	font-synthesis: weight;
	color: #000000;
	line-height: 1.05;
}
.app-label-lg {
	font-size: 20pt !important;
	font-weight: 700 !important;
	font-synthesis: weight;
	color: #000000;
}
.app-body-text {
	font-size: 16pt !important;
	font-weight: 400;
	line-height: 1.3 !important;
	color: #000000;
	text-align: left;
}
.app-label {
	font-size: 16pt !important;
	font-weight: 700 !important;
	color: #000000;
}
.app-indent {
	text-indent: 2.5cm;
	text-align: justify;
	text-justify: inter-character;
	margin: 2mm 0;
}
.app-sign-img {
	max-height: 60px;
	max-width: 160px;
	width: auto;
	object-fit: contain;
	display: inline-block;
}
.app-comment-item {
	padding: 3mm 0;
	border-bottom: 1px dotted #999999;
	font-size: 16pt !important;
	line-height: 1.3 !important;
	text-align: center;
}
.app-comment-item:last-child {
	border-bottom: none;
}
.app-action-card {
	background: #f8fafc;
	border: 1px solid #cbd5e1;
	border-radius: 10px;
	padding: 16px 18px;
	margin-top: 16px;
	font-size: 16pt !important;
	line-height: 1.35 !important;
	color: #1e293b;
	text-align: left;
}
.app-action-card .app-action-title {
	font-weight: 700;
	font-size: 16pt !important;
	padding-bottom: 8px;
	margin-bottom: 12px;
	border-bottom: 1px solid #e2e8f0;
}
.app-action-card .app-pick-group {
	display: flex;
	flex-wrap: wrap;
	gap: 10px 18px;
	margin-bottom: 12px;
}
.app-action-card .app-pick-item {
	display: inline-flex;
	align-items: center;
	gap: 8px;
	font-size: 16pt !important;
	font-weight: 600;
	cursor: pointer;
	margin: 0;
}
.app-action-card .app-pick-item input[type="radio"] {
	width: 18px;
	height: 18px;
}
.app-action-card label,
.app-action-card select,
.app-action-card textarea,
.app-action-card button,
.app-action-card .btn {
	font-size: 16pt !important;
	line-height: 1.35 !important;
}
.app-recipient-box {
	background: #ffffff;
	border: 1px solid #cbd5e1;
	border-radius: 8px;
	padding: 10px 14px;
	margin-bottom: 12px;
}
@media (max-width: 767.98px) {
	.app-print-shell { padding: 16px 14px; }
}
@media print {
	@page {
		size: A4;
		margin: <?= $__pm['top_css']; ?> 0 0 0;
		@top-left { content: none; }
		@top-center { content: none; }
		@top-right {
			content: counter(page, thai) "/" counter(pages, thai);
			font-family: 'Sarabun', Tahoma, sans-serif;
			font-size: 10pt;
			color: #000000;
			vertical-align: bottom;
			padding-right: <?= $__pm['right_css']; ?>;
			padding-bottom: <?= $__pm['top_right_pb_css'] ?? '0.4cm'; ?>;
		}
		@bottom-left { content: none; }
		@bottom-center { content: none; }
		@bottom-right { content: none; }
	}
	html, body { background: #ffffff !important; margin: 0 !important; padding: 0 !important; }
	.noprint, .mo-footer, .mo-header, .mo-topbar, .mo-sidebar, .navbar, .sidebar, aside, nav, header, footer, .app-action-card { display: none !important; }
	.app-review-wrap { max-width: none !important; width: 100% !important; margin: 0 !important; padding: 0 !important; }
	.app-print-shell { border: none !important; box-shadow: none !important; border-radius: 0 !important; margin: 0 !important; padding: 0 <?= $__pm['right_css']; ?> <?= $__pm['bottom_css']; ?> <?= $__pm['left_css']; ?> !important; }
}
</style>

<div class="app-review-wrap">
	<div class="app-toolbar noprint">
		<div class="small text-muted">บันทึกขออนุญาตไปราชการ #<?= $doc_id; ?></div>
		<div class="d-flex gap-2">
			<button type="button" class="btn btn-outline-secondary btn-sm px-3" onclick="history.back();">&larr; ย้อนกลับ</button>
			<button type="button" class="btn btn-primary btn-sm px-3" onclick="window.print();">พิมพ์เอกสาร</button>
		</div>
	</div>

	<div class="app-print-shell">
		<div class="app-head-wrap">
			<div class="app-head-left">
				<img src="images/crut.png" alt="ตราครุฑ" class="app-crut-img">
			</div>
			<span class="app-head-title">บันทึกการขออนุญาตไปราชการ</span>
		</div>

		<div class="app-body-text" style="margin-bottom: 2mm;">
			<div><span class="app-label-lg">ส่วนราชการ</span>&nbsp;&nbsp;<?= $esc(WEB_TITLE); ?></div>
			<div style="display: flex; width: 100%; align-items: baseline;">
				<div style="width: 50%;"><span class="app-label-lg">ที่</span>&nbsp;&nbsp;<?= $esc($web_addr_thai); ?></div>
				<div style="width: 50%;"><span class="app-label-lg">วันที่</span>&nbsp;&nbsp;<?= $esc($post_dt_str); ?></div>
			</div>
			<?php
			$__veh_comp_two = ((string)($arr_a['money'] ?? '') === 'ขอเบิก' && function_exists('mo_approval_vehicle_compensation'))
				? mo_approval_vehicle_compensation($arr_a['pahana'] ?? '', $arr_a['distance_km'] ?? '')
				: null;
			$__topic_two = (string)($arr_a['topic'] ?? '-');
			if ($__veh_comp_two !== null && trim($__topic_two) === 'ขออนุมัติไปราชการ') {
				$__topic_two = 'ขออนุมัติไปราชการและขอเบิกค่าชดเชยพาหนะส่วนตัว';
			}
			?>
			<div><span class="app-label-lg">เรื่อง</span>&nbsp;&nbsp;<?= $esc(thainumDigit($__topic_two)); ?></div>
			<div style="margin-top: 1mm;"><span class="app-label">เรียน</span>&nbsp;&nbsp;ผู้อำนวยการ<?= $esc(WEB_TITLE); ?></div>
		</div>

		<div class="app-body-text">
			<p class="app-indent">
				ข้าพเจ้า&nbsp;<?= $esc($__app_req['name'] ?? '-'); ?>
				&nbsp;ตำแหน่ง&nbsp;<?= $esc($__app_req['posit'] ?? ''); ?>
				<?php if (in_array((string)($__app_req['work'] ?? ''), array('2', '3'), true) || (string)($__app_req['working'] ?? '') === '12'): ?>
					&nbsp;<?= $esc($__app_req['school'] ?? ''); ?>
				<?php endif; ?>
				<?php if (!empty($companion_names)): ?>
					&nbsp;พร้อมด้วย&nbsp;<?= $esc(implode(' ', $companion_names)); ?>
				<?php endif; ?>
				&nbsp;ขออนุญาตไปราชการเพื่อ&nbsp;<?= $esc($arr_a['rachakan'] ?? '-'); ?>
				&nbsp;ณ&nbsp;<?= $esc($arr_a['na'] ?? '-'); ?>
				&nbsp;ตั้งแต่วันที่&nbsp;<?= $esc($fmt_thai_date($arr_a['date'] ?? '')); ?>
				&nbsp;ถึงวันที่&nbsp;<?= $esc($fmt_thai_date($arr_a['date1'] ?? '')); ?>
				&nbsp;มีกำหนด&nbsp;<?= $esc(thainumDigit((string)($arr_a['day3'] ?? '-'))); ?>&nbsp;วัน
				ในการเดินทางไปราชการครั้งนี้ ข้าพเจ้าขออนุญาตเดินทางไปราชการโดยยานพาหนะ&nbsp;<?= $esc(thainumDigit(trim((string)($arr_a['pahana'] ?? '') . ' ' . (string)($arr_a['tabain'] ?? '') . ' ' . (string)($arr_a['ao'] ?? '')))); ?>
				&nbsp;และมีความประสงค์&nbsp;<?= $esc($arr_a['money'] ?? ''); ?>&nbsp;ค่าใช้จ่ายในการเดินทางไปราชการจาก&nbsp;<?= $esc($arr_a['praman'] ?? ''); ?>
				<?php if (trim((string)($arr_a['ao2'] ?? '')) !== ''): ?>
					<?= trim((string)($arr_a['praman'] ?? '')) !== '' ? ' และ' : ' '; ?><?= $esc($arr_a['ao2']); ?>
				<?php endif; ?>
				<?php if (trim((string)($arr_a['depart_from'] ?? '')) !== ''): ?>&nbsp;โดยออกเดินทางจาก&nbsp;<?= $esc(thainumDigit((string)$arr_a['depart_from'])); ?><?php endif; ?>
				<?php if (trim((string)($arr_a['distance_km'] ?? '')) !== ''): ?>&nbsp;เป็นระยะทางไปกลับ รวม&nbsp;<?= $esc(thainumDigit((string)$arr_a['distance_km'])); ?>&nbsp;กิโลเมตร<?php endif; ?>
				<?php if ($__veh_comp_two !== null): ?>&nbsp;เป็นจำนวนเงิน&nbsp;<?= $esc($__veh_comp_two['amount_thai']); ?>&nbsp;บาท (<?= $esc($__veh_comp_two['text']); ?>)<?php endif; ?>
			</p>
			<p class="app-indent">ทั้งนี้ ข้าพเจ้าจะถือปฏิบัติตามพระราชกฤษฎีกาค่าใช้จ่ายในการเดินทางไปราชการ พ.ศ. ๒๕๒๖ และที่แก้ไขเพิ่มเติม ระเบียบกระทรวงการคลังว่าด้วยการเบิกค่าใช้จ่ายในการเดินทางไปราชการ พ.ศ. ๒๕๕๐ และที่แก้ไขเพิ่มเติม และอื่น ๆ ที่เกี่ยวข้องทุกประการ</p>
			<p class="app-indent">จึงเรียนมาเพื่อโปรดพิจารณาอนุมัติ</p>
		</div>

		<?php if ($att1_href !== '' || $att2_href !== ''): ?>
		<div class="app-body-text noprint" style="margin: 3mm 0;">
			<span class="app-label" style="color: #990000;">เอกสารแนบ</span>
			<?php if ($att1_href !== ''): ?>
				[<a href="<?= $esc($att1_href); ?>" target="_blank" rel="noopener"><b>ไฟล์ที่ 1</b></a>]
			<?php endif; ?>
			<?php if ($att2_href !== ''): ?>
				[<a href="<?= $esc($att2_href); ?>" target="_blank" rel="noopener"><b>ไฟล์ที่ 2</b></a>]
			<?php endif; ?>
		</div>
		<?php endif; ?>

		<!-- ลงชื่อผู้ขออนุญาตไปราชการ -->
		<div class="app-body-text" style="padding: 3mm 0 4mm;">
			<div style="display: flex; width: 100%;">
				<div style="width: 45%;"></div>
				<div style="width: 55%; text-align: center;">
					<?php if (!empty($__app_req['laysen']) && is_file('laysen/' . $__app_req['laysen'])): ?>
						<div><img src="laysen/<?= $esc($__app_req['laysen']); ?>" alt="" class="app-sign-img"></div>
					<?php endif; ?>
					<div>(<?= $esc($__app_req['name'] ?? '-'); ?>)</div>
					<div>
						<?= $esc($__app_req['posit'] ?? ''); ?>
						<?php if (in_array((string)($__app_req['work'] ?? ''), array('2', '3'), true)): ?>
							&nbsp;<?= $esc($__app_req['school'] ?? ''); ?>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</div>

		<!-- ประวัติความเห็นผู้บังคับบัญชา -->
		<div class="app-body-text" style="border-top: 1px solid #e2e8f0; padding-top: 4mm;">
			<div class="app-label" style="margin-bottom: 2mm;"><u>ความเห็นผู้บังคับบัญชา</u></div>
			<?php if (!empty($comments)): ?>
				<?php foreach ($comments as $cmt):
					$signer = is_array($cmt['_signer'] ?? null) ? $cmt['_signer'] : array();
					$s_laysen = trim((string)($signer['laysen'] ?? ''));
					if ($s_laysen === '' && !empty($cmt['laysen1'])) {
						$s_laysen = intval($cmt['laysen1']) . '.jpg';
					}
					$c_dt = !empty($cmt['post_date']) ? $clean_thai(ThaiTimeConvert($cmt['post_date'], '1', '')) : '';
				?>
					<div class="app-comment-item">
						<?php if (!empty($cmt['comment'])): ?>
							<div class="app-label"><?= $esc($cmt['comment']); ?></div>
						<?php endif; ?>
						<?php if (!empty($cmt['detail'])): ?>
							<div class="app-label"><?= $esc(thainumDigit($clean_thai(strip_tags((string)$cmt['detail'])))); ?></div>
						<?php endif; ?>
						<?php if ($s_laysen !== '' && is_file('laysen/' . $s_laysen)): ?>
							<div style="margin: 2px 0;"><img src="laysen/<?= $esc($s_laysen); ?>" alt="" class="app-sign-img"></div>
						<?php endif; ?>
						<?php if (!empty($signer['name'])): ?>
							<div class="app-label">(<?= $esc($signer['name']); ?>)</div>
						<?php endif; ?>
						<?php if (!empty($signer['posit'])): ?>
							<div>
								<?= $esc($signer['posit']); ?>
								<?php if ((string)($signer['work'] ?? '') === '3' && !empty($signer['school'])): ?>
									&nbsp;<?= $esc($signer['school']); ?>
								<?php endif; ?>
							</div>
						<?php endif; ?>
						<?php if ($c_dt !== ''): ?>
							<div style="color: #1d4ed8;"><?= $esc(thainumDigit($c_dt)); ?></div>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			<?php else: ?>
				<div style="color: #64748b; margin-bottom: 3mm;">ยังไม่มีความเห็นผู้บังคับบัญชา</div>
			<?php endif; ?>
		</div>

		<!-- กล่องดำเนินการตามบทบาท -->
		<?php if ($role_mode !== ''): ?>
		<form name="myform" id="mo-app-form" method="post" action="?name=approval&amp;file=readtwo&amp;op=approval_edit&amp;action=edit&amp;id=<?= $doc_id; ?>" enctype="multipart/form-data" onsubmit="return moAppValidate()" class="noprint">
			<input type="hidden" name="LAYSEN1" value="<?= intval($current_user['id'] ?? 0); ?>">
			<input type="hidden" name="NAMECOM" value="<?= $esc($current_user['category_name'] ?? ''); ?>">
			<input type="hidden" name="WORK" id="mo-app-work" value="<?= ($role_mode === 'director') ? '3' : (($role_mode === 'acting_director') ? '2' : ''); ?>">
			<input type="hidden" name="CATEGORY" id="mo-app-auto-cat" value="<?= $req_uid; ?>" disabled>

			<div class="app-action-card">
				<div class="app-action-title text-primary"><?= $esc($role_title); ?></div>

				<div class="app-pick-group">
					<?php if ($role_mode === 'director' || $role_mode === 'acting_director'): ?>
						<label class="app-pick-item">
							<input type="radio" name="COMMENT" value="อนุมัติ" data-target="owner" data-work="<?= $role_mode === 'director' ? '3' : '2'; ?>" onchange="moAppSync()">
							<span class="text-success">อนุมัติ</span>
						</label>
						<label class="app-pick-item">
							<input type="radio" name="COMMENT" value="ไม่อนุมัติ" data-target="owner" data-work="<?= $role_mode === 'director' ? '3' : '2'; ?>" onchange="moAppSync()">
							<span class="text-danger">ไม่อนุมัติ</span>
						</label>
						<label class="app-pick-item">
							<input type="radio" name="COMMENT" value="แก้ไข" data-target="owner" data-work="<?= $role_mode === 'director' ? '3' : '2'; ?>" onchange="moAppSync()">
							<span class="text-warning-emphasis">แก้ไข</span>
						</label>
					<?php elseif ($role_mode === 'deputy'): ?>
						<?php $mo_dir_target = mo_active_director_target($db); ?>
						<label class="app-pick-item">
							<input type="radio" name="COMMENT" value="<?= $esc($mo_dir_target['label_type']); ?>" data-target="director" data-work="3" onchange="moAppSync()">
							<span class="text-success">เสนอ ผอ.สำนักงาน / รักษาการ</span>
						</label>
						<label class="app-pick-item">
							<input type="radio" name="COMMENT" value="อนุมัติ" data-target="owner" data-work="1" onchange="moAppSync()">
							<span class="text-success">อนุมัติ (ป)</span>
						</label>
						<label class="app-pick-item">
							<input type="radio" name="COMMENT" value="ไม่อนุมัติ" data-target="owner" data-work="1" onchange="moAppSync()">
							<span class="text-danger">ไม่อนุมัติ (ป)</span>
						</label>
						<label class="app-pick-item">
							<input type="radio" name="COMMENT" value="แก้ไข" data-target="owner" data-work="3" onchange="moAppSync()">
							<span class="text-warning-emphasis">แก้ไข</span>
						</label>
					<?php elseif ($role_mode === 'group_dir' || $role_mode === 'saraban'): ?>
						<?php $mo_dir_target = mo_active_director_target($db); ?>
						<?php if ($role_mode === 'saraban'): ?>
						<label class="app-pick-item">
							<input type="radio" name="COMMENT" value="ผู้อำนวยการกลุ่ม" data-target="group_dir" data-work="" onchange="moAppSync()">
							<span class="text-primary">เสนอ ผอ.กลุ่ม</span>
						</label>
						<?php endif; ?>
						<label class="app-pick-item">
							<input type="radio" name="COMMENT" value="<?= $esc($mo_dir_target['label_type']); ?>" data-target="director" data-work="" onchange="moAppSync()">
							<span class="text-success">เสนอ ผอ.สำนักงาน / รักษาการ</span>
						</label>
						<label class="app-pick-item">
							<input type="radio" name="COMMENT" value="รองผู้อำนวยการ" data-target="deputy" data-work="" onchange="moAppSync()">
							<span class="text-primary">เสนอ รอง ผอ.</span>
						</label>
						<label class="app-pick-item">
							<input type="radio" name="COMMENT" value="แก้ไข" data-target="owner" data-work="" onchange="moAppSync()">
							<span class="text-warning-emphasis">แก้ไข</span>
						</label>
					<?php endif; ?>
				</div>

				<!-- กล่องเลือกผู้รับตามหัวข้อที่เลือก -->
				<div id="mo-box-director" class="app-recipient-box" style="display:none;">
					<?php if (!empty($mo_dir_target['id'])): ?>
						<input type="hidden" name="CATEGORY" id="mo-sel-director" value="<?= intval($mo_dir_target['id']); ?>" disabled>
						<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 small">
							<div>
								<span class="text-muted">จะเสนอไปยังผู้ปฏิบัติหน้าที่ปัจจุบันอัตโนมัติ:</span>
								<strong class="text-primary ms-1"><?= $esc($mo_dir_target['name']); ?></strong>
							</div>
							<span class="badge rounded-pill <?= $mo_dir_target['is_acting'] ? 'text-bg-warning' : 'text-bg-primary' ?>">
								<?= $esc($mo_dir_target['role_text']); ?>
							</span>
						</div>
					<?php else: ?>
						<input type="hidden" name="CATEGORY" id="mo-sel-director" value="" disabled>
						<div class="text-danger small">ไม่พบข้อมูลผู้ปฏิบัติหน้าที่ ผอ./รักษาการ กรุณาตั้งค่าที่เมนูจัดการการปฏิบัติราชการ</div>
					<?php endif; ?>
				</div>

				<div id="mo-box-deputy" class="app-recipient-box" style="display:none;">
					<label for="mo-sel-deputy" class="form-label fw-semibold text-secondary mb-1">เลือกรองผู้อำนวยการสำนักงาน <span class="text-danger">*</span></label>
					<select name="CATEGORY" id="mo-sel-deputy" class="form-select" disabled>
						<option value="">-- เลือกรองผู้อำนวยการสำนักงาน --</option>
						<?php foreach ($deputy_list as $dp): ?>
							<option value="<?= intval($dp['id']); ?>"><?= $esc($dp['category_name']); ?></option>
						<?php endforeach; ?>
					</select>
				</div>

				<div id="mo-box-group_dir" class="app-recipient-box" style="display:none;">
					<label for="mo-sel-group_dir" class="form-label fw-semibold text-secondary mb-1">เลือกผู้อำนวยการกลุ่ม <span class="text-danger">*</span></label>
					<select name="CATEGORY" id="mo-sel-group_dir" class="form-select" disabled>
						<option value="">-- เลือกผู้อำนวยการกลุ่ม --</option>
						<?php foreach ($group_dir_list as $gd): ?>
							<option value="<?= intval($gd['id']); ?>"><?= $esc($gd['category_name']); ?></option>
						<?php endforeach; ?>
					</select>
				</div>

				<div id="mo-box-acting" class="app-recipient-box" style="display:none;">
					<label for="mo-sel-acting" class="form-label fw-semibold text-secondary mb-1">เลือกรักษาการ ผอ. <span class="text-danger">*</span></label>
					<select name="CATEGORY" id="mo-sel-acting" class="form-select" disabled>
						<?php if (count($acting_list) !== 1): ?><option value="">-- เลือกรักษาการ ผอ. --</option><?php endif; ?>
						<?php foreach ($acting_list as $idx => $ac): ?>
							<option value="<?= intval($ac['id']); ?>" <?= (count($acting_list) === 1 && $idx === 0) ? 'selected' : ''; ?>><?= $esc($ac['category_name']); ?></option>
						<?php endforeach; ?>
					</select>
				</div>

				<div id="mo-box-owner" class="app-recipient-box text-success fw-semibold" style="display:none;">
					↩️ ระบบจะส่งผลการพิจารณากลับไปยังเจ้าของเรื่องโดยอัตโนมัติ
				</div>

				<div class="mb-3">
					<label for="DETAIL" class="form-label fw-semibold mb-1">
						ความคิดเห็น
						<span id="mo-app-detail-req" style="display:none;color:#dc2626;font-weight:bold;">* (บังคับกรอกกรณีไม่อนุมัติหรือส่งแก้ไข)</span>
					</label>
					<textarea cols="60" id="DETAIL" rows="3" class="ckeditor form-control" name="DETAIL"></textarea>
				</div>

				<div class="text-center pt-2">
					<button type="submit" id="mo-app-save-btn" name="submit" class="btn btn-primary px-4 fw-semibold">บันทึกเอกสาร</button>
				</div>
			</div>
		</form>

		<script type="text/javascript">
		function moAppGetDetail() {
			if (window.CKEDITOR && CKEDITOR.instances && CKEDITOR.instances.DETAIL) {
				return String(CKEDITOR.instances.DETAIL.getData() || '').replace(/<[^>]*>/g, '').replace(/&nbsp;/gi, ' ').trim();
			}
			var ta = document.getElementById('DETAIL');
			return ta ? String(ta.value || '').trim() : '';
		}

		function moAppSync() {
			var checked = document.querySelector('#mo-app-form input[name="COMMENT"]:checked');
			var target = checked ? String(checked.getAttribute('data-target') || '') : '';
			var workVal = checked ? String(checked.getAttribute('data-work') || '') : '';
			var commVal = checked ? String(checked.value || '') : '';

			var workEl = document.getElementById('mo-app-work');
			if (workEl) workEl.value = workVal;

			var autoCat = document.getElementById('mo-app-auto-cat');
			if (autoCat) autoCat.disabled = (target !== 'owner');

			var boxes = ['director', 'deputy', 'group_dir', 'acting', 'owner'];
			for (var i = 0; i < boxes.length; i++) {
				var b = document.getElementById('mo-box-' + boxes[i]);
				var s = document.getElementById('mo-sel-' + boxes[i]);
				var show = (target === boxes[i]);
				if (b) b.style.display = show ? '' : 'none';
				if (s) s.disabled = !show;
			}

			var needsDetail = (commVal === 'ไม่อนุมัติ' || commVal === 'แก้ไข');
			var reqNote = document.getElementById('mo-app-detail-req');
			var btn = document.getElementById('mo-app-save-btn');
			if (reqNote) reqNote.style.display = needsDetail ? '' : 'none';
			if (btn) btn.disabled = needsDetail && moAppGetDetail() === '';
		}

		function moAppValidate() {
			var checked = document.querySelector('#mo-app-form input[name="COMMENT"]:checked');
			if (!checked) {
				alert('กรุณาเลือกรายการดำเนินการ / สั่งการ');
				return false;
			}
			var target = String(checked.getAttribute('data-target') || '');
			if (target !== 'owner') {
				var sel = document.getElementById('mo-sel-' + target);
				if (sel && !sel.value) {
					alert('กรุณาเลือกผู้รับเพื่อเสนอพิจารณา');
					sel.focus();
					return false;
				}
			}
			var commVal = String(checked.value || '');
			if ((commVal === 'ไม่อนุมัติ' || commVal === 'แก้ไข') && moAppGetDetail() === '') {
				alert('กรุณากรอกความคิดเห็นกรณีไม่อนุมัติหรือส่งแก้ไข');
				var ta = document.getElementById('DETAIL');
				if (ta) ta.focus();
				return false;
			}
			return true;
		}

		document.addEventListener('DOMContentLoaded', function () {
			var ta = document.getElementById('DETAIL');
			if (ta) {
				ta.addEventListener('input', moAppSync);
				ta.addEventListener('change', moAppSync);
			}
			if (window.CKEDITOR && CKEDITOR.instances && CKEDITOR.instances.DETAIL) {
				CKEDITOR.instances.DETAIL.on('change', moAppSync);
				CKEDITOR.instances.DETAIL.on('key', function () { setTimeout(moAppSync, 0); });
			} else if (window.CKEDITOR) {
				CKEDITOR.on('instanceReady', function (ev) {
					if (ev && ev.editor && ev.editor.name === 'DETAIL') {
						ev.editor.on('change', moAppSync);
						ev.editor.on('key', function () { setTimeout(moAppSync, 0); });
						moAppSync();
					}
				});
			}
			moAppSync();
		});
		</script>
		<?php endif; ?>
	</div>
</div>
<?php
		}
	} else {
		echo $PermissionFalse;
	}
} elseif ($op === 'approval_del' && $action === 'multidel') {
	//////////////////////////////////////////// กรณีลบ Multi
	if (CheckLevel($_SESSION['user_user'], $op)) {
		foreach ((array)($_POST['list'] ?? array()) as $value) {
			$vid = intval($value);
			$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
			$res_d = $db->select_query("SELECT * FROM " . TB_APPROVAL . " WHERE id='{$vid}'");
			$arr_d = $res_d ? $db->fetch($res_d) : array();
			$db->del(TB_APPROVAL, " id='{$vid}' ");
			if (!empty($arr_d['post_date'])) {
				@unlink("approvaldata/" . $arr_d['post_date'] . ".txt");
				@unlink("approvalicon/" . $arr_d['post_date'] . ".jpg");
			}
			if (!empty($arr_d['full_text'])) {
				@unlink("approval/" . $arr_d['full_text']);
			}
			$db->closedb();
		}
		$ProcessOutput .= "<BR><BR><CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=user&file=approval\"><B>กลับหน้า จัดการ</B></A></CENTER><BR><BR>";
		echo $ProcessOutput;
	} else {
		echo $PermissionFalse;
	}
} elseif ($op === 'approval_del') {
	//////////////////////////////////////////// กรณีลบ Form
	if (CheckLevel($_SESSION['user_user'], $op)) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$res_d = $db->select_query("SELECT * FROM " . TB_APPROVAL . " WHERE id='{$doc_id}'");
		$arr_d = $res_d ? $db->fetch($res_d) : array();
		$db->del(TB_APPROVAL, " id='{$doc_id}' ");
		if (!empty($arr_d['post_date'])) {
			@unlink("approvaldata/" . $arr_d['post_date'] . ".txt");
			@unlink("approvalicon/" . $arr_d['post_date'] . ".jpg");
		}
		if (!empty($arr_d['full_text'])) {
			@unlink("approval/" . $arr_d['full_text']);
		}
		$db->closedb();
		$ProcessOutput .= "<BR><BR><CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=approval\"><B>กลับหน้า จัดการขุมความรู้</B></A></CENTER><BR><BR>";
		echo $ProcessOutput;
	} else {
		echo $PermissionFalse;
	}
}
?>
