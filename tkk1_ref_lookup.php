<?php
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Lax');
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ini_set('session.cookie_secure', 1);
session_name('MO2570');
session_start();

require_once("mainfile.php");

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

if (empty($_SESSION['user_user']) && empty($_SESSION['admin_user']) && empty($_SESSION['usersch_user'])) {
	http_response_code(401);
	echo json_encode(array('ok' => false, 'error' => 'กรุณาเข้าสู่ระบบก่อนใช้งาน'), JSON_UNESCAPED_UNICODE);
	exit();
}

$type = trim((string)($_REQUEST['type'] ?? ''));
$no   = trim((string)($_REQUEST['no'] ?? ''));

$res = mo_tkk1_ref_lookup($type, $no);
echo json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
exit();
