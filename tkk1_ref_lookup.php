<?php
require_once __DIR__ . '/includes/session.in.php';
mo_session_start();

require_once("mainfile.php");

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

$__auth = function_exists('mo_verify_any_login_silent') ? mo_verify_any_login_silent() : array('ok' => false);
if (empty($__auth['ok'])) {
	http_response_code(401);
	echo json_encode(array('ok' => false, 'error' => 'กรุณาเข้าสู่ระบบก่อนใช้งาน'), JSON_UNESCAPED_UNICODE);
	exit();
}

$type = trim((string)($_REQUEST['type'] ?? ''));
$no   = trim((string)($_REQUEST['no'] ?? ''));

$res = mo_tkk1_ref_lookup($type, $no);
echo json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
exit();
