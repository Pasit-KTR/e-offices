<?php
date_default_timezone_set('Asia/Bangkok');
//ไม่ส่ง Notice ไป error log: PHP-FPM ส่ง Notice ทาง stderr ปนกับเนื้อหาหน้าเว็บ ทำให้ mod_deflate ของ Apache error (AH01386 Zlib error -2 / AH01075) แล้วตัด response กลางหน้า
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING & ~E_DEPRECATED);
//หากมีการเรียกไฟล์นี้โดยตรง
//SEC-006: 'dates' is always a Y-m-d date; calendar popups put it straight into SQL
if (isset($_GET['dates']) && (!is_string($_GET['dates']) || !preg_match('/^\d{4}-\d{1,2}-\d{1,2}$/', $_GET['dates']))) $_GET['dates'] = '';
if (isset($_POST['dates']) && (!is_string($_POST['dates']) || !preg_match('/^\d{4}-\d{1,2}-\d{1,2}$/', $_POST['dates']))) $_POST['dates'] = '';
if (isset($_REQUEST['dates']) && (!is_string($_REQUEST['dates']) || !preg_match('/^\d{4}-\d{1,2}-\d{1,2}$/', $_REQUEST['dates']))) $_REQUEST['dates'] = '';
//Sanitize numeric GET query parameters before extract()
foreach (array('id','category','cat','page','page1','year','month','setsort','showedit','sangkad','mount','working','person') as $__num_k) {
	if (isset($_GET[$__num_k])) {
		$_GET[$__num_k] = is_scalar($_GET[$__num_k]) ? preg_replace('/[^0-9]/', '', (string)$_GET[$__num_k]) : '';
		if (isset($_REQUEST[$__num_k]) && !isset($_POST[$__num_k])) {
			$_REQUEST[$__num_k] = $_GET[$__num_k];
		}
	}
}
unset($__num_k);
//SEC-001: request keys must never overwrite $_SESSION, $_SERVER, $_GET, $HTTP_*_VARS ... (no form field starts with "_")
$__req = array();
foreach ($_REQUEST as $__k => $__v) {
	$__k = (string)$__k;
	if ($__k === '' || $__k[0] === '_' || $__k === 'GLOBALS' || preg_match('/^HTTP_\w+_VARS$/', $__k)) continue;
	//SEC-026 / SEC-050: nor internal variables (SQL filters, page buffers, admin PIN bypass flags, module paths)
	if (preg_match('/^(SQLwhere\d*|ShowSumPages\d*|ShowPages\d*|ProcessOutput|timeout|PermissionFalse|MO_ADMIN_PIN_PAGE|MO_FOOTER_COMPACT|MODPATH|MODPATHFILE|PHP_SELF|db)$/i', $__k) || preg_match('/^mo_/i', $__k)) continue;
	$__req[$__k] = $__v;
}
extract($__req, EXTR_OVERWRITE);
unset($__req, $__k, $__v);
// ค่าเริ่มต้นของตัวแปรที่ถูกอ่านโดยไม่ตรวจสอบก่อน (กัน Notice: Undefined)
if (!isset($PHP_SELF)) $PHP_SELF = "";
$_GET += array('name'=>'','file'=>'','op'=>'','page'=>'','category'=>'','month'=>'','year'=>'');
if (isset($_SESSION)) $_SESSION += array('user_user'=>'','user_pwd'=>'','usersch_user'=>'','usersch'=>'','admin_user'=>'','admin_pwd'=>'');
if (preg_match("/mainfile.php/i",$PHP_SELF)) {
    Header("Location: index.php");
    die();
}

//ตรวจไฟล์อัปโหลดทุกไฟล์ก่อนถึงโมดูล (เคยถูกวาง web shell .php ผ่านช่องอัปโหลดรูป adminicon/)
//- รับเฉพาะนามสกุลใน whitelist, ไฟล์รูปต้องผ่าน getimagesize()
//- เปลี่ยนชื่อไฟล์เป็นชื่อที่ระบบสร้าง ไม่ใช้ชื่อไฟล์จากผู้ใช้
//- ล้างตัวแปร $filesw/$files1/... ที่ extract($_REQUEST) ปลอมมาจาก POST ได้ ให้มาจาก $_FILES จริงเท่านั้น
function UPLOAD_GUARD(){
	$allow = array('jpg','jpeg','gif','png','bmp','pdf','doc','docx','xls','xlsx','ppt','pptx','zip','rar','txt','csv');
	$image = array('jpg','jpeg','gif','png','bmp');
	$is_admin_font_page = (($_GET['name'] ?? '') === 'admin' && ($_GET['file'] ?? '') === 'font_settings');
	$is_admin_years_page = (($_GET['name'] ?? '') === 'admin' && ($_GET['file'] ?? '') === 'manage_years');
	foreach (array('FILE','FILES','files1','filess','filesu','fileso','filesw','namepic','upload_name') as $k) {
		$GLOBALS[$k] = '';
		$GLOBALS[$k.'_name'] = '';
	}
	foreach ($_FILES as $k => $f) {
		if (is_array($f['name'])) { unset($_FILES[$k]); continue; } //ไม่มีฟอร์มไหนใช้ name[]
		if ($f['tmp_name'] == '') continue; //ไม่ได้เลือกไฟล์ หรืออัปโหลดไม่สำเร็จ
		$orig_name = (string)$f['name'];
		$ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
		$cur_allow = ($is_admin_font_page && $k === 'font_file')
			? array('ttf','otf','woff','woff2')
			: (($is_admin_years_page && $k === 'sql_file') ? array('sql','gz') : $allow);
		$bad_double_ext = (bool)preg_match('/\.(php\d?|phtml|pht|phar|htaccess|htpasswd|cgi|pl|py|sh|exe|bat|jsp|asp|aspx)\./i', $orig_name);
		$is_img = in_array($ext, $image, true);
		$bad_img_content = false;
		if ($is_img && is_uploaded_file($f['tmp_name'])) {
			$head = (string)@file_get_contents($f['tmp_name'], false, null, 0, 65536);
			if ($head !== '' && preg_match('/<\?(?:php|=)|\<\s*script\s+language\s*=\s*["\']?php/i', $head)) {
				$bad_img_content = true;
			}
		}
		if (!is_uploaded_file($f['tmp_name']) || !in_array($ext, $cur_allow, true) || $bad_double_ext
			|| ($is_img && (!@getimagesize($f['tmp_name']) || $bad_img_content))) {
			@unlink($f['tmp_name']);
			if (function_exists('mo_sec_audit_log')) {
				$reason = $bad_double_ext ? 'นามสกุลซ้อนอันตราย' : ($bad_img_content ? 'พบโค้ด PHP แฝงในไฟล์ภาพ' : 'นามสกุลหรือชนิดไฟล์ไม่อนุญาต');
				$actor = (string)($_SESSION['admin_user'] ?? ($_SESSION['user_user'] ?? ($_SESSION['usersch_user'] ?? 'guest')));
				$role  = !empty($_SESSION['admin_user']) ? 'admin' : (!empty($_SESSION['user_user']) ? 'user' : (!empty($_SESSION['usersch_user']) ? 'school' : 'guest'));
				mo_sec_audit_log('upload_blocked', $actor, $reason . ': ' . basename($orig_name), $role);
			}
			$err_txt = $bad_double_ext
				? 'ไม่อนุญาตให้อัปโหลดไฟล์ที่มีนามสกุลซ้อนอันตราย'
				: ($bad_img_content
					? 'ตรวจพบโค้ดต้องสงสัยแฝงในไฟล์ภาพ ระบบบล็อกการอัปโหลดแล้ว'
					: 'ไม่อนุญาตให้อัปโหลดไฟล์นี้ (รับเฉพาะ ' . implode(' ', $cur_allow) . ')');
			$is_json_req = (($_GET['mo_ajax'] ?? '') === '1')
				|| (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower((string)$_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
				|| (strpos((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') !== false);
			if ($is_json_req) {
				while (ob_get_level() > 0) {
					@ob_end_clean();
				}
				if (!headers_sent()) {
					http_response_code(400);
					header('Content-Type: application/json; charset=UTF-8');
					header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
				}
				echo json_encode(array('ok' => false, 'error' => $err_txt), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
				exit();
			}
			echo "<script language='javascript'>alert('{$err_txt}');history.back();</script>";
			exit();
		}
		$_FILES[$k]['name'] = substr(md5(uniqid(mt_rand(), true)), 0, 12).".".$ext;
		$GLOBALS[$k] = $f['tmp_name'];
		$GLOBALS[$k.'_name'] = $_FILES[$k]['name'];
	}
}
UPLOAD_GUARD();

//ตรวจสอบว่ามีโมดูลหรือไม่ (โมดูล User)
function GETMODULE($name,$file){
	global $MODPATH, $MODPATHFILE ;
	if(!$name){$name = "index";}
	if(!$file){$file = "index";}
	//กัน ../ และ null byte: ไม่เช่นนั้น ?name=../adminicon จะ include ไฟล์ .php ในโฟลเดอร์อัปโหลดได้แม้มี .htaccess
	if (strpos($name.$file, '..') !== false || strpos($name.$file, "\0") !== false || strpos($name.$file, '\\') !== false) {
		die ("ระบบนี้ยังไม่เปิดให้ใช้งานค่ะ ...");
	}
	if (!preg_match('/^[A-Za-z0-9_]+\z/', (string)$name) || !preg_match('/^[A-Za-z0-9_-]+\z/', (string)$file)) {
		die ("ระบบนี้ยังไม่เปิดให้ใช้งานค่ะ ...");
	}
	$modpathfile="modules/".$name."/".$file.".php";
	if (in_array(strtolower($name), array('lab','sent','sang'))) CheckSecretReader(); //SEC-041: confidential registers
	if (file_exists($modpathfile)) {
		$MODPATHFILE = $modpathfile;
		$MODPATH = "modules/".$name."/";
	} elseif (class_exists('\\App\\Core\\Router') && \App\Core\Router::hasRoute($name, $file)) {
		$MODPATHFILE = '';
		$MODPATH = "modules/".$name."/";
	} else {
		die ("ระบบนี้ยังไม่เปิดให้ใช้งานค่ะ ...");
	}
}

require_once("includes/config.in.php");
require_once("includes/class.mysql.php");
require_once("includes/array.in.php");
require_once("includes/class.ban.php");
// Lazy-load คลาสปฏิทิน 4 ไฟล์เฉพาะหน้าที่เรียกใช้งานจริง (ลดการโหลดโค้ด ~67 KB ทุก request)
spl_autoload_register(function ($class) {
	static $map = array(
		'calendar'         => 'includes/class.calendar.php',
		'mycalendar'       => 'includes/class.calendar.php',
		'mycalendarc'      => 'includes/class.calendar.php',
		'calendarcar'      => 'includes/class.calendarcar.php',
		'mycalendarp'      => 'includes/class.calendarcar.php',
		'calendars'        => 'includes/class.calendars.php',
		'mycalendars'      => 'includes/class.calendars.php',
		'mycalendard'      => 'includes/class.calendars.php',
		'mycalendare'      => 'includes/class.calendars.php',
		'calendarswork'    => 'includes/class.calendarswork.php',
		'mycalendarswork'  => 'includes/class.calendarswork.php',
		'mycalendarswork2' => 'includes/class.calendarswork.php',
	);
	$key = strtolower((string)$class);
	if (isset($map[$key])) {
		require_once(dirname(__FILE__) . '/' . $map[$key]);
	}
});
require_once("includes/function.in.php");
require_once("includes/telegram_notify.in.php");
require_once("includes/ui.php");
require_once("includes/security.in.php");
require_once("includes/tkk1_refs.in.php");
require_once("includes/tkk1_format.in.php");
require_once("includes/fonts.in.php");
require_once("app/bootstrap.php");
require_once("images/customer/config.php");

// ป้องกันการเข้าหน้าบันทึก/แก้ไข/ลบข้อมูลโดยตรงเมื่อแอดมินปิดระบบสารบรรณอิเล็กทรอนิกส์ (ให้ดูได้อย่างเดียว)
if (!mo_is_saraban_open() && strtolower((string)$_GET['name']) !== 'admin') {
	$__mo_op = strtolower((string)$_GET['op']);
	$__mo_action = isset($_GET['action']) ? strtolower((string)$_GET['action']) : '';
	$__mo_file = strtolower((string)$_GET['file']);
	$__mo_name = strtolower((string)$_GET['name']);
	$__mo_is_auth = in_array($__mo_name, array('user', 'usersch'), true)
		&& (in_array($__mo_file, array('login', 'logout', 'index', 'index2', 'nopass', 'newpass'), true) || $__mo_op === 'minepass_edit');
	$__mo_write_files = array('add','addbook','addtabain','addarea','addarea2','addschool','addschoolska','addkru','addedit','addedit2','addfile','addfile2','addgroup','addgroupno','addlakha','addnotabain','addbirth','adddis','addrest','addrest2','addsick','addevent','addevent_od','add1','add2','add3','addream','comment','delete_comment','del','delevent','deleventmy','delream','sent','sent1','sentline','sentkru','sentturagan','sentrest','readone','readtwo','readtree','readfour','readod','readod2','readreakha','readedit','readback','edit','editarea','editschool','editevent','editrub','editrubnew','editrubnew2','editsent','editbackschool','cancel','cancel1','cancel2','cancel3','canceldel','mydel','updatetabain');
	$__mo_is_readonly_list = in_array($__mo_file, array('indexsent', 'sentok'), true) && $__mo_action === '';
	if (!$__mo_is_auth && !$__mo_is_readonly_list && (
		$__mo_name === 'del'
		|| preg_match('/(^|_)(add|edit|del|delete|sent|cancel|multidel)$/', $__mo_op)
		|| in_array($__mo_action, array('add','edit','del','delete','multidel'), true)
		|| in_array($__mo_file, $__mo_write_files, true)
		|| ($__mo_name === 'tkk6' && $__mo_file === 'from')
	)) {
		$is_json_req = (($_GET['mo_ajax'] ?? '') === '1')
			|| (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower((string)$_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
			|| (strpos((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') !== false);
		if ($is_json_req) {
			while (ob_get_level() > 0) {
				@ob_end_clean();
			}
			if (!headers_sent()) {
				http_response_code(403);
				header('Content-Type: application/json; charset=UTF-8');
				header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
			}
			echo json_encode(array('ok' => false, 'error' => 'ระบบปิดการบันทึกข้อมูลแล้ว เปิดให้ดูข้อมูลได้อย่างเดียว'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
			exit();
		}
		echo "<script language='javascript'>alert('ระบบปิดการบันทึกข้อมูลแล้ว เปิดให้ดูข้อมูลได้อย่างเดียว');history.back();</script>";
		exit();
	}
}

//เลขเวอร์ชันของระบบ อ่านจากไฟล์ VERSION ที่เดียว (รูปแบบ vYYYY.N) แสดงในส่วนท้ายทุกหน้า
if (!defined('APP_VERSION')) define('APP_VERSION', trim(@file_get_contents(dirname(__FILE__) . '/VERSION')));

$db = New DB();

// เริ่มต้น CSRF token ไว้ใน session ก่อนที่จะมีการปิด session หรือ flush output buffer
if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE && function_exists('mo_csrf_token')) {
	mo_csrf_token();
}

// ตรวจสอบ Idle Session Timeout ฝั่งเซิร์ฟเวอร์ (30 นาที)
if (function_exists('mo_enforce_session_idle_timeout')) {
	mo_enforce_session_idle_timeout();
}

// บันทึก Audit Log รายเดือนอัตโนมัติ (audit_log/YYMM.log รูปแบบ JSON Lines มาตรฐานสากล)
if (function_exists('mo_sec_audit_log_request')) {
	mo_sec_audit_log_request();
}

// ป้องกัน CSRF ทุกคำขอ POST อัตโนมัติ (ตรวจ Same-Origin และโทเคนความปลอดภัย)
if (function_exists('mo_sec_enforce_csrf')) {
	mo_sec_enforce_csrf();
}

// กรอง HTML ในฟิลด์ DETAIL / detail เพื่อป้องกัน Stored XSS
if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST' && function_exists('mo_sec_sanitize_html')) {
	foreach (array('DETAIL', 'detail') as $__det_k) {
		if (isset($_POST[$__det_k]) && is_string($_POST[$__det_k])) {
			$_POST[$__det_k] = mo_sec_sanitize_html($_POST[$__det_k]);
			if (isset($GLOBALS[$__det_k]) && is_string($GLOBALS[$__det_k])) {
				$GLOBALS[$__det_k] = $_POST[$__det_k];
			}
		}
	}
	unset($__det_k);
}

?>