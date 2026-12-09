<?php
// ดาวน์โหลดไฟล์ Audit Log รายเดือน (เฉพาะผู้ดูแลระบบเท่านั้น)
if (session_status() === PHP_SESSION_NONE) {
	ini_set('session.gc_maxlifetime', 1800);
	ini_set('session.cookie_httponly', 1);
	ini_set('session.cookie_samesite', 'Lax');
	if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ini_set('session.cookie_secure', 1);
	session_name('MO2570');
	@session_start();
}
require_once __DIR__ . '/mainfile.php';
CheckAdmin($_SESSION['admin_user'] ?? '', $_SESSION['admin_pwd'] ?? '');

$ym = preg_replace('/[^0-9]/', '', (string)($_GET['ym'] ?? ''));
if ($ym === '' || strlen($ym) !== 4) {
	$ym = mo_sec_audit_month_key();
}
$path = mo_sec_audit_path($ym);
if (!is_file($path)) {
	http_response_code(404);
	header('Content-Type: text/plain; charset=UTF-8');
	echo "ไม่พบไฟล์ Log ประจำเดือน {$ym}";
	exit;
}

mo_sec_audit_log('audit_download', (string)($_SESSION['admin_user'] ?? 'admin'), "ดาวน์โหลดไฟล์ audit_log/{$ym}.log", 'admin', 'ACTION');

clearstatcache(true, $path);
while (ob_get_level() > 0) {
	@ob_end_clean();
}

header('Content-Type: text/plain; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $ym . '.log"');
header('Content-Length: ' . filesize($path));
header('Cache-Control: no-store, no-cache, must-revalidate');
readfile($path);
exit;
