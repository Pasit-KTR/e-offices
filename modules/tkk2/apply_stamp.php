<?php
// บันทึกไฟล์ PDF ที่ประทับตรารับหนังสือแล้ว (ใช้เลขทะเบียนรับและวันเวลาที่ Commit จริงในฐานข้อมูล)
if (session_status() === PHP_SESSION_NONE) {
	ini_set('session.cookie_httponly', 1);
	ini_set('session.cookie_samesite', 'Lax');
	if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ini_set('session.cookie_secure', 1);
	session_name('MO2570');
	@session_start();
}
$GLOBALS['MO_NO_DATA_REWRITE'] = true;
chdir(dirname(__DIR__, 2));
require_once 'mainfile.php';
require_once __DIR__ . '/_tkk2_helpers.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
	mo_tkk2_json_response(array('ok' => false, 'error' => 'Method not allowed'), 405);
}

if (empty($_SESSION['user_user']) && empty($_SESSION['usersch_user']) && empty($_SESSION['admin_user'])) {
	mo_tkk2_json_response(array('ok' => false, 'error' => 'กรุณาเข้าสู่ระบบก่อนใช้งาน'), 403);
}

if (function_exists('mo_is_saraban_open') && !mo_is_saraban_open() && empty($_SESSION['admin_user'])) {
	mo_tkk2_json_response(array('ok' => false, 'error' => 'ระบบปิดการบันทึกข้อมูลแล้ว เปิดให้ดูข้อมูลได้อย่างเดียว'), 403);
}

if (empty($_POST) && empty($_FILES) && intval($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
	$post_max_mb = round(mo_tkk2_ini_bytes(ini_get('post_max_size')) / 1048576, 1);
	mo_tkk2_json_response(array(
		'ok'            => false,
		'size_exceeded' => true,
		'error'         => 'ไฟล์ PDF หลังประทับตรามีขนาดเกินกำหนดของเซิร์ฟเวอร์' . ($post_max_mb > 0 ? (' (สูงสุด ' . $post_max_mb . ' MB)') : ''),
	), 413);
}

$csrf_val = (string)($_POST['csrf_token'] ?? '');
if (!function_exists('mo_csrf_ok') || !mo_csrf_ok($csrf_val)) {
	mo_tkk2_json_response(array('ok' => false, 'error' => 'การยืนยันความปลอดภัย (CSRF) ไม่ถูกต้อง กรุณารีเฟรชหน้าเว็บแล้วลองใหม่'), 403);
}

$token  = trim((string)($_POST['stamp_token'] ?? ''));
$doc_id = intval($_POST['doc_id'] ?? 0);
$tokens = isset($_SESSION['mo_tkk2_stamp_tokens']) && is_array($_SESSION['mo_tkk2_stamp_tokens'])
	? $_SESSION['mo_tkk2_stamp_tokens']
	: array();

if ($token === '' || $doc_id <= 0 || !isset($tokens[$token]) || !is_array($tokens[$token])) {
	mo_tkk2_json_response(array('ok' => false, 'error' => 'ไม่พบโทเคนประทับตราหรือโทเคนถูกใช้งานไปแล้ว'), 403);
}

$tok = $tokens[$token];
if (time() > intval($tok['exp'] ?? 0)) {
	unset($_SESSION['mo_tkk2_stamp_tokens'][$token]);
	mo_tkk2_json_response(array('ok' => false, 'error' => 'โทเคนประทับตราหมดอายุแล้ว'), 403);
}

if (intval($tok['doc_id'] ?? 0) !== $doc_id) {
	mo_tkk2_json_response(array('ok' => false, 'error' => 'รหัสเอกสารไม่ตรงกับโทเคนประทับตรา'), 400);
}

if (!isset($_FILES['stamped_pdf'])) {
	mo_tkk2_json_response(array('ok' => false, 'error' => 'ไม่พบไฟล์ PDF ที่ส่งมาประทับตรา'), 400);
}

$f = $_FILES['stamped_pdf'];
$err = intval($f['error'] ?? UPLOAD_ERR_NO_FILE);
if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
	$max_mb = round(mo_tkk2_ini_bytes(ini_get('upload_max_filesize')) / 1048576, 1);
	mo_tkk2_json_response(array(
		'ok'            => false,
		'size_exceeded' => true,
		'error'         => 'ไฟล์ PDF หลังประทับตรามีขนาดเกินกำหนด' . ($max_mb > 0 ? (' (สูงสุด ' . $max_mb . ' MB)') : ''),
	), 413);
}

$tmp = (string)($f['tmp_name'] ?? '');
$up_size = intval($f['size'] ?? 0);
if ($err !== UPLOAD_ERR_OK || $tmp === '' || !is_uploaded_file($tmp) || $up_size <= 100) {
	mo_tkk2_json_response(array('ok' => false, 'error' => 'ไฟล์ PDF ที่อัปโหลดไม่ถูกต้องหรือเสียหาย'), 400);
}

$fh = @fopen($tmp, 'rb');
$head = $fh ? @fread($fh, 1024) : '';
if ($fh) @fclose($fh);
if (!is_string($head) || strpos($head, '%PDF-') === false) {
	mo_tkk2_json_response(array('ok' => false, 'error' => 'ไฟล์ที่ส่งมาไม่ใช่ไฟล์ PDF ที่ถูกต้อง'), 400);
}

$fname = basename((string)($tok['file'] ?? ''));
if (!preg_match('/^[A-Za-z0-9._-]+\.pdf$/i', $fname)) {
	mo_tkk2_json_response(array('ok' => false, 'error' => 'ชื่อไฟล์ปลายทางไม่ถูกต้อง'), 400);
}

$tok_data_dir = trim(str_replace('\\', '/', (string)($tok['data_dir'] ?? 'data')), '/');
$cur_data_dir = trim(str_replace('\\', '/', (string)(defined('DATA_DIR') ? DATA_DIR : 'data')), '/');
if (
	$tok_data_dir === ''
	|| strpos($tok_data_dir, '..') !== false
	|| ($tok_data_dir !== $cur_data_dir && !preg_match('/^data[0-9]*$/i', $tok_data_dir))
) {
	mo_tkk2_json_response(array('ok' => false, 'error' => 'โฟลเดอร์ปลายทางไม่ถูกต้อง'), 400);
}

$dest_path = $tok_data_dir . '/tkk2/' . $fname;
if (!is_file($dest_path)) {
	mo_tkk2_json_response(array('ok' => false, 'error' => 'ไม่พบไฟล์ต้นฉบับบนเซิร์ฟเวอร์'), 404);
}

$rand_suffix = function_exists('random_bytes')
	? bin2hex(random_bytes(6))
	: substr(sha1(uniqid('', true) . mt_rand()), 0, 12);
$tmp_dest = $dest_path . '.stmp_' . $rand_suffix . '.tmp';

if (!@copy($tmp, $tmp_dest)) {
	@unlink($tmp_dest);
	mo_tkk2_json_response(array('ok' => false, 'error' => 'ไม่สามารถเขียนไฟล์ชั่วคราวบนเซิร์ฟเวอร์ได้'), 500);
}

clearstatcache(true, $tmp_dest);
if (@filesize($tmp_dest) !== $up_size) {
	@unlink($tmp_dest);
	mo_tkk2_json_response(array('ok' => false, 'error' => 'ขนาดไฟล์หลังเขียนไม่ตรงกับต้นฉบับ'), 500);
}

@chmod($tmp_dest, 0644);
if (!@rename($tmp_dest, $dest_path)) {
	@unlink($tmp_dest);
	mo_tkk2_json_response(array('ok' => false, 'error' => 'ไม่สามารถแทนที่ไฟล์ปลายทางบนเซิร์ฟเวอร์ได้'), 500);
}

unset($_SESSION['mo_tkk2_stamp_tokens'][$token]);
mo_tkk2_json_response(array(
	'ok'       => true,
	'doc_id'   => intval($tok['doc_id']),
	'idtabain' => intval($tok['idtabain']),
), 200);
