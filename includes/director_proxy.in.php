<?php
if (preg_match("/director_proxy\.in\.php/i", $_SERVER['PHP_SELF'] ?? '')) {
	Header("Location: ../index.php");
	die();
}

/**
 * Helper สำหรับเมนูเลขาหน้าห้อง: บันทึกและเสนอเอกสารในนาม ผอ.เขต
 * รองรับ: จองรถยนต์ (car), ไปราชการ (approval), ขออนุญาตลา (tkk6)
 * - ตรวจสอบสิทธิ์เลขา (work='9' หรือ raekha='9' และ status='1') ทุกครั้งทั้งหน้าฟอร์มและตอนบันทึก
 * - ดึงบัญชี ผอ.เขต (work='2' และ status='1') มาเป็นเจ้าของรายการเสมือน ผอ.เขต เขียนเอง
 * - บันทึก Audit Log ว่าเลขาคนใดเป็นผู้บันทึกแทน
 */

function mo_proxy_is_requested() {
	return (!empty($_GET['for_director']) && (string)$_GET['for_director'] === '1')
		|| (!empty($_POST['for_director']) && (string)$_POST['for_director'] === '1');
}

function mo_proxy_resolve_actor($db) {
	$res = array(
		'requested' => mo_proxy_is_requested(),
		'active'    => false,
		'director'  => null,
		'secretary' => null,
		'qs_amp'    => '',
		'qs_raw'    => '',
		'error'     => '',
	);
	if (!$res['requested']) {
		return $res;
	}

	$sess_user = isset($_SESSION['user_user']) ? trim((string)$_SESSION['user_user']) : '';
	if ($sess_user === '') {
		$res['error'] = 'กรุณาเข้าสู่ระบบก่อนดำเนินการ';
		return $res;
	}

	$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
	$safe_u = function_exists('mysql_real_escape_string') ? mysql_real_escape_string($sess_user) : addslashes($sess_user);
	$q_me   = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$safe_u}' LIMIT 1");
	$me     = $q_me ? $db->fetch($q_me) : null;

	$is_sec = is_array($me)
		&& ((string)($me['work'] ?? '') === '9' || (string)($me['raekha'] ?? '') === '9')
		&& (int)($me['status'] ?? 0) === 1;

	if (!$is_sec) {
		$res['error'] = 'เฉพาะเลขาหน้าห้องที่มีสิทธิ์เท่านั้นจึงจะสามารถดำเนินการในนาม ผอ.เขต ได้';
		return $res;
	}

	$q_dir = $db->select_query("SELECT * FROM " . TB_user . " WHERE work='2' AND status='1' ORDER BY (odpr='D1') DESC, id ASC LIMIT 1");
	$dir   = $q_dir ? $db->fetch($q_dir) : null;
	if (!$dir || empty($dir['id'])) {
		$q_dir = $db->select_query("SELECT * FROM " . TB_user . " WHERE odpr='D1' AND status='1' ORDER BY id ASC LIMIT 1");
		$dir   = $q_dir ? $db->fetch($q_dir) : null;
	}

	if (!$dir || empty($dir['id'])) {
		$res['error'] = 'ไม่พบข้อมูลบัญชี ผอ.เขต (work=2) ในฐานข้อมูลปีนี้ กรุณาตรวจสอบข้อมูลบุคลากร';
		return $res;
	}

	$res['active']    = true;
	$res['director']  = $dir;
	$res['secretary'] = $me;
	$res['qs_amp']    = '&amp;for_director=1';
	$res['qs_raw']    = '&for_director=1';
	return $res;
}

function mo_proxy_render_banner($ctx, $module_label = '') {
	if (!is_array($ctx)) return;
	if (!empty($ctx['error'])) {
		echo '<div class="alert alert-danger fw-semibold my-3" role="alert" style="max-width:960px;margin-left:auto;margin-right:auto;">'
			. htmlspecialchars((string)$ctx['error'], ENT_QUOTES, 'UTF-8')
			. '</div>';
		return;
	}
	if (empty($ctx['active']) || empty($ctx['director'])) return;

	$dir_name = trim((string)($ctx['director']['category_name'] ?? 'ผอ.เขต'));
	$dir_pos  = trim((string)($ctx['director']['posit'] ?? ''));
	$sec_name = trim((string)($ctx['secretary']['category_name'] ?? ($_SESSION['user_user'] ?? '')));
	$lbl      = trim((string)$module_label);
	?>
<div class="alert alert-warning border-warning shadow-sm my-3 text-start" role="alert" style="max-width:980px;margin-left:auto;margin-right:auto;background:#fffbeb;border-left:5px solid #d97706 !important;color:#78350f;">
	<div class="fw-bold mb-1">
		&#9998; กำลังดำเนินการในนาม ผอ.เขต<?=$lbl !== '' ? ' — ' . htmlspecialchars($lbl, ENT_QUOTES, 'UTF-8') : '';?>
	</div>
	<div class="small">
		ผู้ยื่นคำขอ: <strong><?=htmlspecialchars($dir_name, ENT_QUOTES, 'UTF-8');?></strong><?=$dir_pos !== '' ? ' (' . htmlspecialchars($dir_pos, ENT_QUOTES, 'UTF-8') . ')' : '';?>
		· บันทึกโดยเลขา: <strong><?=htmlspecialchars($sec_name, ENT_QUOTES, 'UTF-8');?></strong><br>
		เมื่อบันทึกแล้ว ระบบจะเสนอ <strong>ผอ.เขต / ผู้รักษาราชการแทน</strong> พิจารณาอนุมัติตามขั้นตอนปกติ
	</div>
</div>
	<?php
}

function mo_proxy_audit($ctx, $action_key, $detail) {
	if (empty($ctx['active']) || !function_exists('mo_sec_audit_log')) return;
	$actor    = (string)($ctx['secretary']['username'] ?? ($_SESSION['user_user'] ?? 'secretary'));
	$dir_name = (string)($ctx['director']['category_name'] ?? 'ผอ.เขต');
	mo_sec_audit_log((string)$action_key, $actor, (string)$detail . ' (บันทึกในนาม ผอ.เขต: ' . $dir_name . ')', 'user');
}
