<?php
//SEC-044: uploaded files come through here: everything under data/ except newsicon/, the older attachment folders
//(tkk1, tkk2, tkk6, car, approval, tkknola) and the signatures (laysen). Each folder's .htaccess rewrites the
//request, so the links in the pages do not change. Signed-in admins, staff and schools only; the confidential
//registers (data/lab, data/sent, data/sang) as in GETMODULE (SEC-041).
ini_set('session.cookie_httponly', 1); //SEC-028
ini_set('session.cookie_samesite', 'Lax');
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ini_set('session.cookie_secure', 1);
session_cache_limiter('nocache'); //a refusal or a confidential file must not stay in a shared PC's browser cache
session_name('MO2570'); //own session cookie: /2569 and /2570 share the domain
session_start();
require_once("mainfile.php");

function DataRefuse($code, $text){
	while (ob_get_level()) ob_end_clean();
	header("HTTP/1.0 $code");
	header("Content-Type: text/html; charset=utf-8");
	header("Cache-Control: private, no-store");
	echo "<script language='javascript'>alert('$text')</script>";
	echo "<script language='javascript'>javascript:history.go(-1)</script>";
	exit();
}

//the requested path below the site root, from the original URL (download.php itself is never linked)
$base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\').'/';
$uri = rawurldecode((string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
if (strpos($uri, $base) !== 0) DataRefuse('404 Not Found', 'ไม่พบไฟล์');
$rel = substr($uri, strlen($base));
if ($rel === '' || strpos($rel, '..') !== false || strpos($rel, '\\') !== false || strpos($rel, "\0") !== false || strpos($rel, ':') !== false) DataRefuse('404 Not Found', 'ไม่พบไฟล์');
$root = realpath('.');

// Multi-year data folder mapping: requests to data/... resolve to DATA_DIR/... (e.g. data2565..data2568)
$candidate_rel = $rel;
if (stripos($rel, 'data/') === 0 && defined('DATA_DIR') && DATA_DIR !== '') {
	$year_rel = DATA_DIR . substr($rel, 4);
	if (is_file($year_rel)) {
		$candidate_rel = $year_rel;
	}
}
$path = realpath($candidate_rel);
if (!$root || !$path || strpos($path, $root.DIRECTORY_SEPARATOR) !== 0 || !is_file($path)) DataRefuse('404 Not Found', 'ไม่พบไฟล์');
//the folders as they are on disk, not as typed: Windows also opens LAB, lab. and "lab " as lab
$seg = explode(DIRECTORY_SEPARATOR, strtolower(substr($path, strlen($root) + 1)));
$top = $seg[0];
$is_data_root = ($top == 'data' || preg_match('/^data25[0-9]{2}$/', $top));
$folder = ($is_data_root && count($seg) > 2) ? $seg[1] : '';
if (!(($is_data_root && $folder !== '') || (count($seg) == 2 && in_array($top, array('tkk1','tkk2','tkk6','car','approval','tkknola','laysen'))))) DataRefuse('404 Not Found', 'ไม่พบไฟล์');
//never .htaccess, the PHP stubs or a Windows short name (HTACCE~1), whatever Apache's own rules are
foreach (array(basename($rel), basename($path)) as $name) if ($name[0] == '.' || strpos($name, '~') !== false || preg_match('/\.(php\d?|phtml|pht|phar)(\.|$)/i', $name)) DataRefuse('404 Not Found', 'ไม่พบไฟล์');

if ($is_data_root && $folder === 'newsicon') {
	// public news thumbnail
} elseif ($is_data_root && in_array($folder, array('lab','sent','sang'))) {
	CheckSecretReader(); //exits with its own refusal
} else {
	$auth_db = defined('AUTH_DB_NAME') ? AUTH_DB_NAME : DB_NAME;
	$db->connectdb($auth_db,DB_USERNAME,DB_PASSWORD);
	$res['admin'] = $db->select_query("SELECT id FROM ".TB_ADMIN." WHERE username='".mysql_real_escape_string(isset($_SESSION['admin_user']) ? $_SESSION['admin_user'] : '')."' AND password='".mysql_real_escape_string(isset($_SESSION['admin_pwd']) ? $_SESSION['admin_pwd'] : '')."' AND username<>'' ");
	$arr['admin'] = $db->fetch($res['admin']);
	$res['user'] = $db->select_query("SELECT id FROM ".TB_user." WHERE username='".mysql_real_escape_string(isset($_SESSION['user_user']) ? $_SESSION['user_user'] : '')."' AND password='".mysql_real_escape_string(isset($_SESSION['user_pwd']) ? $_SESSION['user_pwd'] : '')."' AND username<>'' AND status<>'2' ");
	$arr['user'] = $db->fetch($res['user']);
	$res['usersch'] = $db->select_query("SELECT id FROM ".TB_usersch." WHERE username='".mysql_real_escape_string(isset($_SESSION['usersch_user']) ? $_SESSION['usersch_user'] : '')."' AND password='".mysql_real_escape_string(isset($_SESSION['usersch_pwd']) ? $_SESSION['usersch_pwd'] : '')."' AND username<>'' AND status<>'2' ");
	$arr['usersch'] = $db->fetch($res['usersch']);
	if (!($arr['admin'] && $arr['admin']['id']) && !($arr['user'] && $arr['user']['id']) && !($arr['usersch'] && $arr['usersch']['id'])) DataRefuse('403 Forbidden', 'กรุณาเข้าสู่ระบบก่อนเปิดไฟล์แนบ');
}

//the types Apache sent for these files; anything else is a download, never a page
$types = array('pdf'=>'application/pdf', 'doc'=>'application/msword', 'docx'=>'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
	'xls'=>'application/vnd.ms-excel', 'xlsx'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
	'ppt'=>'application/vnd.ms-powerpoint', 'pptx'=>'application/vnd.openxmlformats-officedocument.presentationml.presentation',
	'zip'=>'application/zip', 'rar'=>'application/x-rar-compressed', 'jpg'=>'image/jpeg', 'jpeg'=>'image/jpeg', 'gif'=>'image/gif',
	'png'=>'image/png', 'bmp'=>'image/bmp', 'txt'=>'text/plain');
$ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
while (ob_get_level()) ob_end_clean();
header("Content-Type: ".(isset($types[$ext]) ? $types[$ext] : "application/octet-stream"));
if (!isset($types[$ext])) header("Content-Disposition: attachment; filename=\"".rawurlencode(basename($path))."\"");
header("X-Content-Type-Options: nosniff");
header("Cache-Control: private, no-cache");
header("Content-Length: ".filesize($path));
header("Last-Modified: ".gmdate("D, d M Y H:i:s", filemtime($path))." GMT");
if ($_SERVER['REQUEST_METHOD'] != 'HEAD') readfile($path);
exit();
?>
