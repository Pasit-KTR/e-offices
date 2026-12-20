<?php
//SEC-044: uploaded files come through here: everything under data/ except newsicon/, the older attachment folders
//(tkk1, tkk2, tkk6, car, approval, tkknola) and the signatures (laysen). Each folder's .htaccess rewrites the
//request, so the links in the pages do not change. Signed-in admins, staff and schools only; the confidential
//registers (data/lab, data/sent, data/sang) as in GETMODULE (SEC-041).
require_once __DIR__ . '/includes/session.in.php';
mo_session_start('nocache');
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
$norm_rel = ltrim(str_replace('\\', '/', $candidate_rel), '/');
$rel_seg = ($norm_rel !== '') ? explode('/', $norm_rel) : array();
if (empty($rel_seg)) DataRefuse('404 Not Found', 'ไม่พบไฟล์');
foreach ($rel_seg as $s) {
	if ($s === '' || $s === '.' || $s === '..') DataRefuse('404 Not Found', 'ไม่พบไฟล์');
}
$rel_seg_lc = array_map('strtolower', $rel_seg);
$top = $rel_seg_lc[0];
$is_data_root = ($top === 'data' || (bool)preg_match('/^data25[0-9]{2}$/', $top));
$folder = ($is_data_root && count($rel_seg_lc) > 2) ? $rel_seg_lc[1] : '';
if (!(($is_data_root && $folder !== '') || (count($rel_seg_lc) === 2 && in_array($top, array('tkk1','tkk2','tkk6','car','approval','tkknola','laysen'), true)))) DataRefuse('404 Not Found', 'ไม่พบไฟล์');

$allowed_base = $root ? realpath($root . DIRECTORY_SEPARATOR . $rel_seg[0]) : false;
$path = realpath($candidate_rel);
if (!$root || !$allowed_base || !$path || strpos($path, $allowed_base . DIRECTORY_SEPARATOR) !== 0 || !is_file($path)) DataRefuse('404 Not Found', 'ไม่พบไฟล์');
$real_sub_seg = explode(DIRECTORY_SEPARATOR, strtolower(substr($path, strlen($allowed_base) + 1)));
if ($is_data_root) {
	$folder = (count($real_sub_seg) > 1) ? $real_sub_seg[0] : '';
	if ($folder === '') DataRefuse('404 Not Found', 'ไม่พบไฟล์');
} elseif (count($real_sub_seg) !== 1) {
	DataRefuse('404 Not Found', 'ไม่พบไฟล์');
}

//never .htaccess, the PHP stubs or a Windows short name (HTACCE~1), whatever Apache's own rules are
foreach (array(basename($rel), basename($path)) as $name) if ($name[0] == '.' || strpos($name, '~') !== false || preg_match('/\.(php\d?|phtml|pht|phar)(\.|$)/i', $name)) DataRefuse('404 Not Found', 'ไม่พบไฟล์');
if ($top === 'laysen' && strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'json') DataRefuse('404 Not Found', 'ไม่พบไฟล์');

if ($is_data_root && $folder === 'newsicon') {
	// public news thumbnail
} elseif ($is_data_root && in_array($folder, array('lab','sent','sang'))) {
	CheckSecretReader(); //exits with its own refusal
} else {
	$admin_db = function_exists('mo_admin_auth_db') ? mo_admin_auth_db() : (defined('AUTH_DB_NAME') ? AUTH_DB_NAME : DB_NAME);
	$user_db  = function_exists('mo_user_auth_db') ? mo_user_auth_db() : $admin_db;

	$arr['admin'] = false;
	$arr['user'] = false;
	$arr['usersch'] = false;

	$au = mysql_real_escape_string(isset($_SESSION['admin_user']) ? $_SESSION['admin_user'] : '');
	$ap = mysql_real_escape_string(isset($_SESSION['admin_pwd']) ? $_SESSION['admin_pwd'] : '');
	if ($au !== '' && $ap !== '') {
		$db->connectdb($admin_db, DB_USERNAME, DB_PASSWORD);
		$res['admin'] = $db->select_query("SELECT id FROM ".TB_ADMIN." WHERE username='$au' AND password='$ap' AND username<>'' ");
		$arr['admin'] = $res['admin'] ? $db->fetch($res['admin']) : false;
	}

	$db->connectdb($user_db, DB_USERNAME, DB_PASSWORD);
	if ((!$arr['admin'] || empty($arr['admin']['id'])) && $au !== '' && $ap !== '' && function_exists('mo_staff_is_admin_id')) {
		$res_sa = $db->select_query("SELECT id FROM ".TB_user." WHERE username='$au' AND password='$ap' AND username<>'' AND status<>'2' LIMIT 1");
		$row_sa = $res_sa ? $db->fetch($res_sa) : null;
		if ($row_sa && !empty($row_sa['id']) && mo_staff_is_admin_id($row_sa['id'])) {
			$arr['admin'] = $row_sa;
		}
	}
	$uu = mysql_real_escape_string(isset($_SESSION['user_user']) ? $_SESSION['user_user'] : '');
	$up = mysql_real_escape_string(isset($_SESSION['user_pwd']) ? $_SESSION['user_pwd'] : '');
	if ($uu !== '' && $up !== '') {
		$res['user'] = $db->select_query("SELECT id FROM ".TB_user." WHERE username='$uu' AND password='$up' AND username<>'' AND status<>'2' ");
		$arr['user'] = $res['user'] ? $db->fetch($res['user']) : false;
	}
	$su = mysql_real_escape_string(isset($_SESSION['usersch_user']) ? $_SESSION['usersch_user'] : '');
	$sp = mysql_real_escape_string(isset($_SESSION['usersch_pwd']) ? $_SESSION['usersch_pwd'] : '');
	if ($su !== '' && $sp !== '') {
		$res['usersch'] = $db->select_query("SELECT id FROM ".TB_usersch." WHERE username='$su' AND password='$sp' AND username<>'' AND status<>'2' ");
		$arr['usersch'] = $res['usersch'] ? $db->fetch($res['usersch']) : false;
	}
	if ($user_db !== DB_NAME) $db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
	if (!($arr['admin'] && $arr['admin']['id']) && !($arr['user'] && $arr['user']['id']) && !($arr['usersch'] && $arr['usersch']['id'])) DataRefuse('403 Forbidden', 'กรุณาเข้าสู่ระบบก่อนเปิดไฟล์แนบ');
	if ($top === 'laysen' && !($arr['admin'] && !empty($arr['admin']['id'])) && !($arr['user'] && !empty($arr['user']['id']))) {
		// บัญชีโรงเรียน (usersch) เปิดได้เฉพาะตรารับหนังสือ (Received stamp.png) และลายเซ็นของโรงเรียนหรือบุคลากร/ผอ.ในสังกัดตนเองเท่านั้น (สอดคล้อง SEC-021)
		$__fname_lc = strtolower(basename($path));
		$__sch_id = intval($arr['usersch']['id'] ?? 0);
		$__own_ok = false;
		if ($__sch_id > 0 && preg_match('/^([1-9][0-9]*)\.(jpg|jpeg|png|gif|webp)$/', $__fname_lc, $__fm)) {
			$__req_uid = intval($__fm[1]);
			if ($__req_uid === $__sch_id) {
				$__own_ok = true;
			} else {
				$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
				$__q_own = $db->select_query("SELECT id FROM " . TB_user . " WHERE id='" . $__req_uid . "' AND sangkad='" . $__sch_id . "' LIMIT 1");
				if ($__q_own && $db->fetch($__q_own)) {
					$__own_ok = true;
				}
			}
		}
		$__stamp_ok = ($__fname_lc === 'received stamp.png');
		if (!$__own_ok && !$__stamp_ok) {
			DataRefuse('403 Forbidden', 'ไม่มีสิทธิ์เข้าถึงไฟล์ลายเซ็นนี้');
		}
	}
}

//the types Apache sent for these files; anything else is a download, never a page
$types = array('pdf'=>'application/pdf', 'doc'=>'application/msword', 'docx'=>'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
	'xls'=>'application/vnd.ms-excel', 'xlsx'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
	'ppt'=>'application/vnd.ms-powerpoint', 'pptx'=>'application/vnd.openxmlformats-officedocument.presentationml.presentation',
	'zip'=>'application/zip', 'rar'=>'application/x-rar-compressed', 'jpg'=>'image/jpeg', 'jpeg'=>'image/jpeg', 'gif'=>'image/gif',
	'png'=>'image/png', 'webp'=>'image/webp', 'bmp'=>'image/bmp', 'txt'=>'text/plain');
$ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
$content_type = isset($types[$ext]) ? $types[$ext] : '';
if ($top === 'laysen' && in_array($ext, array('jpg', 'jpeg', 'png', 'gif', 'webp'), true)) {
	$__img_info = @getimagesize($path);
	if ($__img_info && !empty($__img_info['mime']) && in_array($__img_info['mime'], array('image/jpeg', 'image/png', 'image/gif', 'image/webp'), true)) {
		$content_type = $__img_info['mime'];
	}
}
while (ob_get_level()) ob_end_clean();
header("Content-Type: ".($content_type !== '' ? $content_type : "application/octet-stream"));
if ($content_type === '') header("Content-Disposition: attachment; filename=\"".rawurlencode(basename($path))."\"");
header("X-Content-Type-Options: nosniff");
header("Cache-Control: private, no-cache");
header("Content-Length: ".filesize($path));
header("Last-Modified: ".gmdate("D, d M Y H:i:s", filemtime($path))." GMT");
if ($_SERVER['REQUEST_METHOD'] != 'HEAD') readfile($path);
exit();
?>
