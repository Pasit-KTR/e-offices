<?php
/**
 * เรียกใช้งาน $_GET โดยสามารถกำหนดค่า default และ filter เองได้
 */
function input_get($name, $default = false, $filter = FILTER_DEFAULT){
	$val = filter_input(INPUT_GET, $name, $filter);
	return ( is_null($val) || $val === false ) ? $default : strip_tags((string)$val) ;
}

/**
 * เรียกใช้งาน $_POST โดยสามารถกำหนดค่า default และ filter เองได้
 */
function input_post($name, $default = false, $filter = FILTER_DEFAULT){
	$val = filter_input(INPUT_POST, $name, $filter);
	return ( is_null($val) || $val === false ) ? $default : strip_tags((string)$val) ;
}
//News Icon
function NewsIcon($Ntime="", $Otime="", $Icon=""){
	if(TIMESTAMP <= ((int)$Otime + 286400)){
		echo "<IMG SRC=\"".$Icon."\" BORDER=\"0\" ALIGN=\"absmiddle\"> ";
	}
}

//ฟังก์ชั่นในการลบตัว \ ออกเพื่อให้แสดงผลได้ถุกต้อง
function FixQuotes ($what = "") {
        $what = str_replace("'","''",$what);
        while (strpos($what, "\\'") !== false) {
                $what = str_replace("\\'","'",$what);
        }
        return $what;
}

//ฟังก์ชั่นเปลี่ยนข้อความเว็บและเมล์ให้เป็นลิงก์ 
function CHANGE_LINK($Message = ""){
	$Message = preg_replace("~([[:alnum:]]+)://([^[:space:]]*)([[:alnum:]#?/&=])~i","<a href=\"\\1://\\2\\3\" target=\"_blank\">\\1://\\2\\3</a>",$Message);
	$Message = preg_replace("~([[:alnum:]]+)@([^[:space:]]*)([[:alnum:]])~i","<a href=mailto:\\1@\\2\\3>\\1@\\2\\3</a>",$Message); 
return ($Message);
}

//ทำการแบ่งหน้า
function SplitPage($page="",$totalpage="",$option=""){
	global  $ShowSumPages , $ShowPages ;
	// v2027.2: แถบเลขหน้าแสดงทีละ 10 หน้า (1–10, 11–20, …) พร้อมลิงก์หน้าแรก/หน้าสุดท้าย
	// รูปแบบลิงก์เหมือนเดิม: $option&page=N (สไตล์ใน assets/css/app.css: .mo-pages)
	$mo_prev = '<svg class="mo-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>';
	$mo_next = '<svg class="mo-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>';
	$safe_opt = htmlspecialchars((string)$option, ENT_QUOTES, 'UTF-8');
	$ShowSumPages .= "<span class=\"mo-pages__sum\">จำนวน <b>$totalpage</b> หน้า</span>";

	$page = intval($page); //SEC-045: ?page= is request input
	if ($page < 1) $page = 1;
	$totalpage = intval($totalpage);
	$start = floor(($page - 1) / 10) * 10 + 1;  // หน้าแรกของช่วง
	$end = min($start + 9, $totalpage);         // หน้าสุดท้ายของช่วง

	$ShowPages .= "<span class=\"mo-pages\" role=\"navigation\" aria-label=\"เลขหน้า\">\n";
	if ($start > 1) {
		$ShowPages .= "<a class=\"mo-pages__step\" href='".$safe_opt."&page=".($start - 1)."' title='10 หน้าก่อนนี้' aria-label='10 หน้าก่อนนี้'>$mo_prev</a>\n";
		$ShowPages .= "<a href='".$safe_opt."&page=1'>1</a>\n";
		if ($start > 2) $ShowPages .= "<span class=\"mo-pages__gap\" aria-hidden=\"true\">…</span>\n";
	} else {
		$ShowPages .= "<span class=\"mo-pages__step\" aria-hidden=\"true\">$mo_prev</span>\n";
	}
	for ($i = $start; $i <= max($end, $page); $i++) {
		if ($i == $page) $ShowPages .= "<span class=\"mo-pages__cur\" aria-current=\"page\">$i</span>\n";
		else $ShowPages .= "<a href='".$safe_opt."&page=$i'>$i</a>\n";
	}
	if ($end < $totalpage) {
		if ($end < $totalpage - 1) $ShowPages .= "<span class=\"mo-pages__gap\" aria-hidden=\"true\">…</span>\n";
		$ShowPages .= "<a href='".$safe_opt."&page=$totalpage'>$totalpage</a>\n";
		$ShowPages .= "<a class=\"mo-pages__step\" href='".$safe_opt."&page=".($end + 1)."' title='10 หน้าถัดไป' aria-label='10 หน้าถัดไป'>$mo_next</a>\n";
	} else {
		$ShowPages .= "<span class=\"mo-pages__step\" aria-hidden=\"true\">$mo_next</span>\n";
	}
	$ShowPages .= "</span>\n";
}

function SplitPage1($page1="",$totalpage1="",$option=""){
	global  $ShowSumPages1 , $ShowPages1 ;
	
	// ล้างค่าตัวแปรเพื่อป้องกันข้อความซ้ำ
	$ShowSumPages1 = "";
	$ShowPages1 = ""; 

	$page1 = intval($page1);
	if ($page1 < 1) $page1 = 1;
	$totalpage1 = intval($totalpage1);
	// ตรวจสอบเพื่อป้องกัน error กรณีไม่มีข้อมูล
	if ($totalpage1 < 1) {
		$totalpage1 = 1;
	}
	$safe_opt = htmlspecialchars((string)$option, ENT_QUOTES, 'UTF-8');

	// ---------------------------------------------------
	// 1. สร้างปุ่ม ย้อนกลับ / ถัดไป (ShowSumPages1)
	// ---------------------------------------------------
	$ShowSumPages1 .= "<B>จำนวน</B>";
	$ShowSumPages1 .= " <b>$totalpage1</b> ";
	$ShowSumPages1 .= "<B>หน้า</B>&nbsp;&nbsp;";
	
	if($page1 > 1) {
		$prevpage1 = $page1 - 1;
		$ShowSumPages1 .= "<a href='".$safe_opt."&page1=$prevpage1' title='Back'><B><img src=\"images/next1.gif\" width=\"10\" height=15 align=\"absmiddle\" border=\"0\"></B></a>\n";
	}
	
	$ShowSumPages1 .= " <b>".htmlspecialchars((string)$page1)."</b> "; //SEC-045: ?page1= is request input
	
	if($page1 < $totalpage1) {
		$nextpage1 = $page1 + 1;
		$ShowSumPages1 .= "<a href='".$safe_opt."&page1=$nextpage1' title='Next'><B><img src=\"images/next.gif\" width=\"10\" height=15 align=\"absmiddle\" border=\"0\"></B></a>\n";
	}

	// ---------------------------------------------------
	// 2. สร้างหมายเลขหน้า 1, 2, 3, 4... (ShowPages1)
	// ---------------------------------------------------
	if ($totalpage1 > 1) {
		$ShowPages1 .= "&nbsp;&nbsp;&nbsp;&nbsp;<b>หน้า : </b>";
		for($i = 1; $i <= $totalpage1; $i++) {
			if($i == $page1) {
				// หน้าปัจจุบัน (ไม่ต้องทำลิงก์ และเน้นสีแดง)
				$ShowPages1 .= " <b>[<font color='red'>$i</font>]</b> ";
			} else {
				// หน้าอื่นๆ (ทำลิงก์ปกติ)
				$ShowPages1 .= " <a href='".$safe_opt."&page1=$i'>$i</a> ";
			}
		}
	}
}
	



//Function Sendmail
function SendMail($charset="",$to="",$tocc="",$from="",$subject="",$topic=""){
	/* message */
	$message = "
	<html>
	<head>
	<title>".$subject."</title>
	</head>
	<body>
	".$topic."
	</body>
	</html>
	";

	/* To send HTML mail, you can set the Content-type header. */
	$headers  = "MIME-Version: 1.0\r\n";
	$headers .= "Content-type: text/html; charset=".$charset."\r\n";

	/* additional headers */
	$headers .= "To: ".$to."\r\n";
	$headers .= "From: ".$from."\r\n";
	$headers .= "Cc: ".$tocc."\r\n";

	/* and now mail it */
	if(@mail($to, $subject, $message, $headers)){
		return true ;
	}else{
		return false ;
	}
}

//แปลงเวลาเป็นภาษาไทย
function ThaiTimeConvert($timestamp="",$full="",$showtime=""){
	global $SHORT_MONTH, $FULL_MONTH, $DAY_SHORT_TEXT, $DAY_FULL_TEXT;
	//PHP 7+/8: date() กับค่าที่ไม่ใช่ตัวเลข (ว่าง/ข้อความ) = Fatal error หน้าเว็บหยุดกลางตาราง
	if(!is_numeric($timestamp)) return "";
	$timestamp = (int)$timestamp;
	$day = date("l",$timestamp);
	$month = date("n",$timestamp);
	$year = date("Y",$timestamp);
	$time = date("H:i:s",$timestamp);
	$times = date("H:i",$timestamp);
	if($full){
		$ThaiText = " วันที่&nbsp;&nbsp; ".date("j",$timestamp)."&nbsp;&nbsp; ".$FULL_MONTH[$month]." &nbsp;&nbsp;".($year+543) ;
	}else{
		$ThaiText = date("j",$timestamp)."  ".$SHORT_MONTH[$month]."  ".($year+543);
	}

	if($showtime == "1"){
		return $ThaiText." เวลา ".$time;
	}else if($showtime == "2"){
		$ThaiText = date("j",$timestamp)." ".$SHORT_MONTH[$month]." ".($year+543);
		return $ThaiText." : ".$times;
	}else{
		return $ThaiText;
	}
}

//ค้นหาบุคลากรที่มีสิทธิ์ Admin แบบ User เดียว (ยึดฐานข้อมูลปีหลัก Login และ includes/staff_admins.json)
function mo_find_staff_admin($user = "", $pwd = null) {
	global $db;
	if (!function_exists('mo_staff_is_admin_id')) return null;
	$u_raw = trim((string)$user);
	if ($u_raw === '') return null;
	$user_db = function_exists('mo_user_auth_db') ? mo_user_auth_db() : (defined('AUTH_DB_NAME') ? AUTH_DB_NAME : DB_NAME);
	$db->connectdb($user_db, DB_USERNAME, DB_PASSWORD);
	$u = mysql_real_escape_string($u_raw);
	$pwd_sql = '';
	if ($pwd !== null) {
		$p_raw = (string)$pwd;
		if ($p_raw === '') {
			if ($user_db !== DB_NAME) $db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
			return null;
		}
		$pwd_sql = " AND password='" . mysql_real_escape_string($p_raw) . "'";
	}
	$res_sa = $db->select_query("SELECT id FROM " . TB_user . " WHERE username='{$u}'{$pwd_sql} AND username<>'' AND status<>'2' LIMIT 1");
	$row_sa = $res_sa ? $db->fetch($res_sa) : null;
	if ($user_db !== DB_NAME) $db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
	if ($row_sa && !empty($row_sa['id']) && mo_staff_is_admin_id($row_sa['id'])) {
		return $row_sa;
	}
	return null;
}

//ซิงค์สถานะสิทธิ์ Admin แบบ User เดียวกับ session ปัจจุบัน (รองรับทั้งเพิ่มสิทธิ์และถอนสิทธิ์แบบทันที)
function mo_sync_staff_admin_session() {
	if (session_status() !== PHP_SESSION_ACTIVE) return;
	if (empty($_SESSION['user_user']) || empty($_SESSION['user_pwd'])) return;
	if (!function_exists('mo_staff_is_admin_id')) return;
	$uu = (string)$_SESSION['user_user'];
	$up = (string)$_SESSION['user_pwd'];
	$cur_admin = isset($_SESSION['admin_user']) ? (string)$_SESSION['admin_user'] : '';
	if ($cur_admin === '' && function_exists('mo_staff_admin_ids') && empty(mo_staff_admin_ids())) {
		return;
	}
	$sa = mo_find_staff_admin($uu, $up);
	if ($sa) {
		if ($cur_admin === '' || $cur_admin === $uu) {
			$_SESSION['admin_user'] = $uu;
			$_SESSION['admin_pwd']  = $up;
		}
	} elseif ($cur_admin !== '' && $cur_admin === $uu) {
		global $db;
		$admin_db = function_exists('mo_admin_auth_db') ? mo_admin_auth_db() : (defined('AUTH_DB_NAME') ? AUTH_DB_NAME : DB_NAME);
		$db->connectdb($admin_db, DB_USERNAME, DB_PASSWORD);
		$res_adm = $db->select_query("SELECT id FROM " . TB_ADMIN . " WHERE username='" . mysql_real_escape_string($cur_admin) . "' AND password='" . mysql_real_escape_string((string)($_SESSION['admin_pwd'] ?? '')) . "' LIMIT 1");
		$row_adm = $res_adm ? $db->fetch($res_adm) : null;
		if ($admin_db !== DB_NAME) $db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		if (!$row_adm || empty($row_adm['id'])) {
			unset($_SESSION['admin_user'], $_SESSION['admin_pwd'], $_SESSION['mo_admin_pin']);
		}
	}
}

//ตรวจสอบว่าเป็น Admin จริงหรือไม่จริง (ยึดฐานข้อมูลกลาง AUTH_DB_NAME และ Staff Admin ใน mo_user_auth_db)
function CheckAdmin($user = "", $pwd =""){
	global $db ;
	if (($user === '' || $pwd === '') && !empty($_SESSION['user_user']) && !empty($_SESSION['user_pwd'])) {
		mo_sync_staff_admin_session();
		if (!empty($_SESSION['admin_user']) && !empty($_SESSION['admin_pwd'])) {
			$user = $_SESSION['admin_user'];
			$pwd  = $_SESSION['admin_pwd'];
		}
	}
	$admin_db = function_exists('mo_admin_auth_db') ? mo_admin_auth_db() : (defined('AUTH_DB_NAME') ? AUTH_DB_NAME : DB_NAME);
	$db->connectdb($admin_db,DB_USERNAME,DB_PASSWORD);
	//SEC-007: escape the session values before they reach SQL
	$u_esc = mysql_real_escape_string((string)$user);
	$p_esc = mysql_real_escape_string((string)$pwd);
	$arr['user'] = false;
	if ($u_esc !== '' && $p_esc !== '') {
		$res['user'] = $db->select_query("SELECT id FROM ".TB_ADMIN." WHERE username='$u_esc' AND password='$p_esc' AND username<>'' AND password<>'' ");
		$arr['user'] = $res['user'] ? $db->fetch($res['user']) : false;
	}
	if ($admin_db !== DB_NAME) $db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	if (!$arr['user'] || empty($arr['user']['id'])) {
		$row_sa = mo_find_staff_admin($user, $pwd);
		if ($row_sa) {
			$arr['user'] = $row_sa;
		}
	}
	if(!$arr['user'] || empty($arr['user']['id'])){
		echo "<script language='javascript'>";
		echo "alert('ท่านไม่ใช่ผู้ดูแลระบบ');";
		echo "window.location.href='index.php';";
		echo "</script>";
		exit();
	}
	//SEC-050: ทุกหน้าที่ใช้สิทธิ์ผู้ดูแลต้องผ่าน PIN ที่ตรวจฝั่งเซิร์ฟเวอร์ (ยกเว้นหน้ากรอก PIN เอง)
	if (empty($GLOBALS['MO_ADMIN_PIN_PAGE'])) mo_require_admin_pin(1);
}

//---------------------------------------------------------------------------
//SEC-050: PIN ผู้ดูแลระบบ (เดิมตรวจด้วย JavaScript และรหัสอยู่ในซอร์สของหน้า จึงไม่ป้องกันอะไร)
// - ระดับ 1: เข้าหน้าผู้ดูแลทั้งหมด  ระดับ 2: เมนูดูแลฐานข้อมูล (main3, logmysql, tkk1_del, tkk1_repair)
// - เก็บเฉพาะค่า hash (bcrypt) ใน includes/admin_pin.in.php ซึ่งไม่อยู่ใน git
//   สร้าง/เปลี่ยน PIN ด้วย: php dev/admin-pin.php
// - ยังไม่ได้ตั้ง PIN = เข้าหน้าผู้ดูแลไม่ได้ (fail closed)
//---------------------------------------------------------------------------
define('MO_PIN_IDLE', 2 * 60 * 60);     // ไม่ได้ใช้งานหน้าผู้ดูแลเกิน 2 ชั่วโมง ต้องกรอก PIN ใหม่
define('MO_PIN_MAX_FAIL', 5);           // กรอกผิดติดกัน 5 ครั้ง
define('MO_PIN_LOCK', 10 * 60);         // ล็อก 10 นาที

function mo_admin_pin_hash($tier) {
	if (!defined('ADMIN_PIN_HASH')) @include_once(dirname(__FILE__).'/admin_pin.in.php');
	$name = $tier == 2 ? 'ADMIN_PIN_HASH_DB' : 'ADMIN_PIN_HASH';
	return defined($name) ? constant($name) : '';
}

function mo_admin_pin_configured() { return mo_admin_pin_hash(1) != ''; }

//เทียบสตริงแบบใช้เวลาคงที่ (PHP 5.3 ไม่มี hash_equals)
function mo_equals($a, $b) {
	if (strlen($a) != strlen($b)) return false;
	$r = 0;
	for ($i = 0; $i < strlen($a); $i++) $r |= ord($a[$i]) ^ ord($b[$i]);
	return $r === 0;
}

//คืนระดับที่ PIN นี้ปลดล็อกได้: 2, 1 หรือ 0 (ผิด)
function mo_admin_pin_check($pin) {
	$pin = (string)$pin;
	if (!preg_match('/^[0-9]{4,12}$/', $pin)) return 0;
	foreach (array(2, 1) as $tier) {
		$hash = mo_admin_pin_hash($tier);
		if ($hash != '' && mo_equals(crypt($pin, $hash), $hash)) return $tier;
	}
	return 0;
}

//สถานะ PIN ของผู้ดูแลที่เข้าระบบอยู่ (null ถ้ายังไม่ผ่านหรือหมดอายุ)
function mo_admin_pin_state() {
	$s = isset($_SESSION['mo_admin_pin']) ? $_SESSION['mo_admin_pin'] : null;
	if (!$s || empty($_SESSION['admin_user']) || $s['user'] !== $_SESSION['admin_user']) return null;
	if (time() - $s['last'] > MO_PIN_IDLE) { unset($_SESSION['mo_admin_pin']); return null; }
	return $s;
}

function mo_admin_pin_grant($tier) {
	$now = time();
	$_SESSION['mo_admin_pin'] = array('user' => $_SESSION['admin_user'], 'tier' => $tier, 'at' => $now, 'last' => $now);
	unset($_SESSION['mo_admin_pin_fail'], $_SESSION['mo_admin_pin_lock']);
}

//SEC-051: โทเคนใช้ครั้งเดียวสำหรับฟอร์มที่ทำสิ่งย้อนกลับไม่ได้ (เช่นล้างฐานข้อมูล)
// ออกโทเคนตอนแสดงฟอร์ม แล้วตรวจตอนส่งฟอร์ม โทเคนถูกลบทันทีที่ตรวจ ไม่ว่าผลจะเป็นอย่างไร
function mo_form_token_new($key) {
	$raw = function_exists('openssl_random_pseudo_bytes') ? openssl_random_pseudo_bytes(16) : '';
	$token = strlen($raw) == 16 ? bin2hex($raw) : sha1(uniqid(mt_rand(), true).microtime());
	$_SESSION['mo_form_token'][$key] = $token;
	return $token;
}
function mo_form_token_ok($key, $value) {
	$expected = isset($_SESSION['mo_form_token'][$key]) ? $_SESSION['mo_form_token'][$key] : '';
	unset($_SESSION['mo_form_token'][$key]);
	return $expected !== '' && is_string($value) && mo_equals($expected, $value);
}

//ต้องผ่าน PIN ระดับ $tier (และถ้ากำหนด $fresh ต้องกรอกภายใน $fresh วินาที) มิฉะนั้นพาไปหน้ากรอก PIN
function mo_require_admin_pin($tier = 1, $fresh = 0) {
	$s = mo_admin_pin_state();
	if ($s && $s['tier'] >= $tier && (!$fresh || time() - $s['at'] <= $fresh)) {
		$_SESSION['mo_admin_pin']['last'] = time();
		return;
	}
	//จำหน้าที่ขอไว้ (เฉพาะ GET และเฉพาะ query ของระบบนี้) เพื่อกลับมาหลังกรอก PIN
	//(หน้าต่างย่อย popup.php ไม่ต้องจำ: หลังกรอก PIN จะเปิดหน้าต่างย่อยนั้นใหม่เอง)
	if ($_SERVER['REQUEST_METHOD'] == 'GET' && basename($_SERVER['SCRIPT_NAME']) == 'index.php'
		&& preg_match('/^name=[a-z0-9_]+(&[a-zA-Z0-9_]+=[^&<>"\']*)*$/', $_SERVER['QUERY_STRING'])) {
		$_SESSION['mo_admin_pin_next'] = 'index.php?'.$_SERVER['QUERY_STRING'];
	}
	$url = 'index.php?name=admin&file=log&tier='.intval($tier).($fresh ? '&fresh=1' : '');
	echo "<p class=\"mo-muted\">ต้องยืนยันรหัส PIN ผู้ดูแลระบบก่อน <a href=\"".$url."\">ไปหน้ากรอก PIN</a></p>";
	echo "<script type=\"text/javascript\">window.top.location.replace('".$url."');</script>";
	exit();
}

/**
 * ตรวจสอบรหัสผ่านรองรับทั้ง password_hash() และ md5() เดิม
 * หากล็อกอินด้วย md5() เดิมผ่าน จะอัปเกรดเป็น password_hash() อัตโนมัติในฐานข้อมูล AUTH_DB_NAME
 * คืนค่า hash ที่ใช้เก็บลง session (หรือ false หากไม่ถูกต้อง)
 */
/**
 * ตรวจสอบ/สร้างคอลัมน์ password_hash แบบ additive-only สำหรับตารางที่แชร์กับ myoffices เดิม
 * ไม่แก้ไขหรือลบคอลัมน์ password (MD5) เดิม เพื่อไม่กระทบระบบเก่า
 */
function mo_password_has_hash_col($table, $create = false) {
	static $cache = array();
	$tbl = preg_replace('/[^A-Za-z0-9_]/', '', (string)$table);
	if ($tbl === '') return false;
	if (!isset($cache[$tbl]) || ($create && !$cache[$tbl])) {
		$cache[$tbl] = false;
		$q = @mysql_query("SHOW COLUMNS FROM `{$tbl}` LIKE 'password_hash'");
		if ($q && @mysql_num_rows($q) > 0) {
			$cache[$tbl] = true;
		} elseif ($create) {
			$cache[$tbl] = (bool)@mysql_query("ALTER TABLE `{$tbl}` ADD COLUMN `password_hash` VARCHAR(255) NOT NULL DEFAULT ''");
		}
	}
	return $cache[$tbl];
}

function mo_password_verify_and_upgrade($table, $row, $plain_password) {
	if (!is_array($row) || empty($row['id']) || !isset($row['password'])) return false;
	$stored = (string)$row['password'];
	$plain  = (string)$plain_password;
	if ($stored === '' || $plain === '') return false;

	// กรณีเป็น modern hash ($2y$, $2b$, $argon2...)
	if (preg_match('/^\$(2[ayb]|argon2)/', $stored)) {
		return password_verify($plain, $stored) ? $stored : false;
	}

	// กรณีเป็น MD5 เดิม -> ตรวจด้วย hash_equals
	if (!hash_equals(strtolower($stored), md5($plain))) {
		return false;
	}

	$tbl = preg_replace('/[^A-Za-z0-9_]/', '', (string)$table);
	$uid = intval($row['id']);
	$adm_tbl = defined('TB_ADMIN') ? TB_ADMIN : 'web_admin';

	// สำหรับ web_user / web_usersch ที่แชร์ฐานข้อมูลรายปีร่วมกับระบบ myoffices เดิม:
	// ไม่เขียนทับคอลัมน์ password (MD5) แต่บันทึก bcrypt ลงคอลัมน์เสริม password_hash แบบ additive-only
	if ($tbl !== $adm_tbl) {
		if ($tbl !== '' && $uid > 0 && function_exists('password_hash')) {
			$cur_ph = (string)($row['password_hash'] ?? '');
			if ($cur_ph === '' || !password_verify($plain, $cur_ph)) {
				if (mo_password_has_hash_col($tbl, true)) {
					$new_ph = password_hash($plain, PASSWORD_DEFAULT);
					if ($new_ph && strlen($new_ph) >= 50) {
						$esc_ph = mysql_real_escape_string($new_ph);
						@mysql_query("UPDATE `{$tbl}` SET `password_hash`='{$esc_ph}' WHERE `id`={$uid} LIMIT 1");
					}
				}
			}
		}
		return $stored;
	}

	// อัปเกรด MD5 -> bcrypt โดยตรงเฉพาะตาราง Admin (ใน Core DB)
	if ($tbl !== '' && $uid > 0 && function_exists('password_hash')) {
		static $widened = array();
		if (empty($widened[$tbl])) {
			$c = @mysql_query("SHOW COLUMNS FROM `{$tbl}` LIKE 'password'");
			if ($c && ($cr = @mysql_fetch_assoc($c))) {
				$ctype = strtolower((string)($cr['Type'] ?? ''));
				if (preg_match('/varchar\((\d+)\)/', $ctype, $m) && intval($m[1]) < 100) {
					@mysql_query("ALTER TABLE `{$tbl}` MODIFY COLUMN `password` VARCHAR(255) NOT NULL DEFAULT ''");
				}
			}
			$widened[$tbl] = true;
		}
		$new_hash = password_hash($plain, PASSWORD_DEFAULT);
		if ($new_hash && strlen($new_hash) >= 50) {
			$esc_h = mysql_real_escape_string($new_hash);
			if (@mysql_query("UPDATE `{$tbl}` SET `password`='{$esc_h}' WHERE `id`={$uid} LIMIT 1")) {
				return $new_hash;
			}
		}
	}
	return $stored;
}

if (!defined('MO_SESSION_IDLE_TIMEOUT')) {
	define('MO_SESSION_IDLE_TIMEOUT', 30 * 60); // 30 นาที ไม่มีการใช้งานให้ออกจากระบบอัตโนมัติ
}

function mo_online_auth_db() {
	if (function_exists('mo_admin_auth_db')) {
		$d = (string)mo_admin_auth_db();
		if ($d !== '') return $d;
	}
	if (defined('AUTH_DB_NAME') && AUTH_DB_NAME !== '') return (string)AUTH_DB_NAME;
	return defined('DB_NAME') ? (string)DB_NAME : '';
}

function mo_touch_useronline($username = '', $force = false) {
	global $db;
	$u = trim((string)$username);
	if ($u === '') {
		if (!empty($_SESSION['user_user'])) $u = trim((string)$_SESSION['user_user']);
		elseif (!empty($_SESSION['usersch_user'])) $u = trim((string)$_SESSION['usersch_user']);
		elseif (!empty($_SESSION['admin_user'])) $u = trim((string)$_SESSION['admin_user']);
	}
	if ($u === '') return;

	$now = time();
	if (!$force && session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['mo_online_touch_ts']) && ($now - intval($_SESSION['mo_online_touch_ts'])) < 60) {
		return;
	}
	if (session_status() === PHP_SESSION_ACTIVE) {
		$_SESSION['mo_online_touch_ts'] = $now;
	}
	if (!isset($db) || !is_object($db)) return;

	$online_db = mo_online_auth_db();
	if ($online_db === '') return;

	$tbl = defined('TB_useronline') ? TB_useronline : 'web_useronline';
	$timeout_sec = defined('MO_SESSION_IDLE_TIMEOUT') ? intval(MO_SESSION_IDLE_TIMEOUT) : 1800;
	$cutoff = $now - $timeout_sec;
	$db_u = defined('DB_USERNAME') ? DB_USERNAME : 'root';
	$db_p = defined('DB_PASSWORD') ? DB_PASSWORD : '';

	$db->connectdb($online_db, $db_u, $db_p);
	if (!empty($db->db)) {
		$safe_u = mysql_real_escape_string($u);
		$q = @mysql_query("SELECT useronline FROM `" . $tbl . "` WHERE useronline='" . $safe_u . "' LIMIT 1");
		if ($q && mysql_num_rows($q) > 0) {
			@mysql_query("UPDATE `" . $tbl . "` SET post_date='" . $now . "' WHERE useronline='" . $safe_u . "'");
		} else {
			@mysql_query("INSERT INTO `" . $tbl . "` (`post_date`, `useronline`) VALUES ('" . $now . "', '" . $safe_u . "')");
		}
		@mysql_query("DELETE FROM `" . $tbl . "` WHERE CAST(post_date AS UNSIGNED) < " . intval($cutoff));
	}
	if (defined('DB_NAME') && DB_NAME !== '' && $online_db !== DB_NAME) {
		$db->connectdb(DB_NAME, $db_u, $db_p);
	}
}

function mo_check_session_year_expired($sess, $now, $cur_be_year, $cur_latest_year = '') {
	$now = intval($now);
	$cur_be = trim((string)$cur_be_year);
	$cur_lat = trim((string)$cur_latest_year);
	$last = isset($sess['mo_last_activity']) ? intval($sess['mo_last_activity']) : 0;
	$sess_be = isset($sess['mo_session_be_year']) ? trim((string)$sess['mo_session_be_year']) : '';
	$sess_lat = isset($sess['mo_session_latest_year']) ? trim((string)$sess['mo_session_latest_year']) : '';

	$jan1_0001_ts = strtotime(date('Y', $now) . '-01-01 00:01:00');
	if ($jan1_0001_ts === false) $jan1_0001_ts = $now + 1;

	if ($sess_be !== '' && $cur_be !== '' && $sess_be !== $cur_be && $now >= $jan1_0001_ts) {
		return true;
	}
	if ($sess_be === '' && $last > 0 && intval(date('Y', $last)) < intval(date('Y', $now)) && $now >= $jan1_0001_ts) {
		return true;
	}
	if ($sess_lat !== '' && $cur_lat !== '' && $sess_lat !== $cur_lat) {
		return true;
	}
	return false;
}

function mo_enforce_session_idle_timeout() {
	if (session_status() !== PHP_SESSION_ACTIVE) return;
	$logged_in = !empty($_SESSION['user_user']) || !empty($_SESSION['usersch_user']) || !empty($_SESSION['admin_user']);
	if (!$logged_in) return;
	$req_file = strtolower((string)($_GET['file'] ?? ''));
	if ($req_file === 'logout') return;

	$now = time();
	$last = isset($_SESSION['mo_last_activity']) ? intval($_SESSION['mo_last_activity']) : 0;
	$cur_be_year = function_exists('mo_current_be_year') ? (string)mo_current_be_year() : (string)(intval(date('Y', $now)) + 543);
	$cur_latest_year = defined('MO_LATEST_YEAR') ? (string)MO_LATEST_YEAR : '';

	// ยอมให้ฟอร์ม Login ใหม่ทำงานต่อได้และรีเซ็ตปีของ Session แทนการดีดวนลูป
	if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST' && $req_file === 'login') {
		$_SESSION['mo_session_be_year'] = $cur_be_year;
		$_SESSION['mo_session_latest_year'] = $cur_latest_year;
		$_SESSION['mo_last_activity'] = $now;
		return;
	}

	$is_pwa_persist = !empty($_SESSION['mo_pwa_persistent']) && (!empty($_SESSION['user_user']) || !empty($_SESSION['usersch_user']));
	$is_new_year_expired = mo_check_session_year_expired($_SESSION, $now, $cur_be_year, $cur_latest_year);
	$is_idle_expired = (!$is_pwa_persist && $last > 0 && ($now - $last) > MO_SESSION_IDLE_TIMEOUT);

	if ($is_new_year_expired || $is_idle_expired) {
		$exp_val = $is_new_year_expired ? 'new_year' : '1';
		mo_clear_auth_session();
		$is_ajax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower((string)$_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
			|| !empty($_GET['mo_ping'])
			|| (strpos((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') !== false);
		if ($is_ajax) {
			if (!headers_sent()) {
				http_response_code(401);
				header('Content-Type: application/json; charset=UTF-8');
			}
			echo '{"ok":false,"expired":true,"reason":"' . ($is_new_year_expired ? 'new_year' : 'idle') . '"}';
			exit();
		}
		if (!headers_sent()) {
			header('Location: index.php?expired=' . $exp_val);
		} else {
			echo "<script language='javascript'>window.top.location.replace('index.php?expired=" . $exp_val . "');</script>";
		}
		exit();
	}
	if (empty($_SESSION['mo_session_be_year'])) {
		$_SESSION['mo_session_be_year'] = $cur_be_year;
	}
	if (empty($_SESSION['mo_session_latest_year']) && $cur_latest_year !== '') {
		$_SESSION['mo_session_latest_year'] = $cur_latest_year;
	}
	$_SESSION['mo_last_activity'] = $now;
	mo_touch_useronline();
}

function mo_render_idle_logout_script() {
	if (session_status() !== PHP_SESSION_ACTIVE) return;
	$logged_in = !empty($_SESSION['user_user']) || !empty($_SESSION['usersch_user']) || !empty($_SESSION['admin_user']);
	if (!$logged_in) return;
	$js_path = dirname(__DIR__) . '/assets/js/idle-logout.js';
	$v = is_file($js_path) ? @filemtime($js_path) : 1;
	$timeout = defined('MO_SESSION_IDLE_TIMEOUT') ? intval(MO_SESSION_IDLE_TIMEOUT) : 1800;
	$now = time();
	$cur_year_ce = intval(date('Y', $now));
	$cur_be = function_exists('mo_current_be_year') ? (string)mo_current_be_year() : (string)($cur_year_ce + 543);
	$sess_be = isset($_SESSION['mo_session_be_year']) ? trim((string)$_SESSION['mo_session_be_year']) : $cur_be;
	$this_jan1_0001 = strtotime($cur_year_ce . '-01-01 00:01:00');
	$ny_logout_ts = ($sess_be !== '' && $sess_be !== $cur_be && $this_jan1_0001 !== false && $now < $this_jan1_0001)
		? $this_jan1_0001
		: strtotime(($cur_year_ce + 1) . '-01-01 00:01:00');
	echo '<script src="assets/js/idle-logout.js?v=' . intval($v) . '" data-timeout-sec="' . $timeout . '" data-logout-url="index.php?name=user&amp;file=logout&amp;reason=idle" data-new-year-logout-url="index.php?name=user&amp;file=logout&amp;reason=new_year" data-new-year-logout-ts="' . intval($ny_logout_ts) . '" data-server-now-ts="' . intval($now) . '" data-ping-url="index.php?mo_ping=1" defer></script>' . "\n";
}

function mo_clear_auth_session($username = '') {
	global $db;
	$u = trim((string)$username);
	if ($u === '') {
		if (!empty($_SESSION['user_user'])) $u = (string)$_SESSION['user_user'];
		elseif (!empty($_SESSION['usersch_user'])) $u = (string)$_SESSION['usersch_user'];
		elseif (!empty($_SESSION['admin_user'])) $u = (string)$_SESSION['admin_user'];
	}
	if ($u !== '' && isset($db) && is_object($db)) {
		$tbl = defined('TB_useronline') ? TB_useronline : 'web_useronline';
		$db_u = defined('DB_USERNAME') ? DB_USERNAME : 'root';
		$db_p = defined('DB_PASSWORD') ? DB_PASSWORD : '';
		$clean_dbs = array();
		$odb1 = mo_online_auth_db();
		if ($odb1 !== '') $clean_dbs[$odb1] = true;
		$odb2 = function_exists('mo_user_auth_db') ? (string)mo_user_auth_db() : '';
		if ($odb2 !== '') $clean_dbs[$odb2] = true;
		$last_db = '';
		foreach (array_keys($clean_dbs) as $cdb) {
			$db->connectdb($cdb, $db_u, $db_p);
			$last_db = $cdb;
			if (!empty($db->db)) {
				@mysql_query("DELETE FROM `" . $tbl . "` WHERE useronline='" . mysql_real_escape_string($u) . "'");
			}
		}
		if (defined('DB_NAME') && DB_NAME !== '' && $last_db !== DB_NAME) {
			$db->connectdb(DB_NAME, $db_u, $db_p);
		}
	}
	if (session_status() === PHP_SESSION_ACTIVE) {
		session_unset();
		session_destroy();
	}
}

function mo_footer_stats() {
	global $db;
	$stats = array('online' => 0, 'b' => 0, 'r' => 0, 's' => 0, 'db_code' => 'B0R0S0', 'year' => '');
	if (!isset($db) || !is_object($db)) return $stats;

	$now = time();
	$window = defined('MO_SESSION_IDLE_TIMEOUT') ? intval(MO_SESSION_IDLE_TIMEOUT) : 1800;
	$cutoff = $now - $window;
	$tbl_online = defined('TB_useronline') ? TB_useronline : 'web_useronline';
	$db_u = defined('DB_USERNAME') ? DB_USERNAME : 'root';
	$db_p = defined('DB_PASSWORD') ? DB_PASSWORD : '';

	// 1) นับผู้ใช้งานที่ Login อยู่ในระบบปัจจุบัน (รวมทั้ง Core DB และฐานปีหลักเผื่อใช้งานควบคู่ระบบเดิม)
	$online_dbs = array();
	$odb1 = mo_online_auth_db();
	if ($odb1 !== '') $online_dbs[$odb1] = true;
	$odb2 = function_exists('mo_user_auth_db') ? (string)mo_user_auth_db() : '';
	if ($odb2 !== '') $online_dbs[$odb2] = true;

	$active_users = array();
	$last_db = '';
	$should_prune = (mt_rand(1, 20) === 1);
	foreach (array_keys($online_dbs) as $odb) {
		$db->connectdb($odb, $db_u, $db_p);
		$last_db = $odb;
		if (empty($db->db)) continue;
		if ($should_prune) {
			@mysql_query("DELETE FROM `" . $tbl_online . "` WHERE CAST(post_date AS UNSIGNED) < " . intval($cutoff));
		}
		$qo = @mysql_query("SELECT DISTINCT useronline FROM `" . $tbl_online . "` WHERE useronline <> '' AND CAST(post_date AS UNSIGNED) >= " . intval($cutoff));
		if ($qo) {
			while ($ro = mysql_fetch_assoc($qo)) {
				$uk = strtolower(trim((string)($ro['useronline'] ?? '')));
				if ($uk !== '') $active_users[$uk] = true;
			}
		}
	}
	$stats['online'] = count($active_users);

	// 2) นับจำนวนเอกสารจากฐานข้อมูลปีปัจจุบัน (MO_LATEST_YEAR): B=tkk1, R=tkk2, S=tkk4
	$cur_year = defined('MO_LATEST_YEAR') ? (string)MO_LATEST_YEAR : (defined('MO_ACTIVE_YEAR') ? (string)MO_ACTIVE_YEAR : '');
	$cur_db = '';
	if (!empty($GLOBALS['MO_YEARS']) && $cur_year !== '' && !empty($GLOBALS['MO_YEARS'][$cur_year]['db'])) {
		$cur_db = (string)$GLOBALS['MO_YEARS'][$cur_year]['db'];
	} elseif (function_exists('mo_user_auth_db')) {
		$cur_db = (string)mo_user_auth_db();
	}
	if ($cur_db === '' && defined('DB_NAME')) {
		$cur_db = (string)DB_NAME;
	}
	$stats['year'] = $cur_year;

	if ($cur_db !== '') {
		$db->connectdb($cur_db, $db_u, $db_p);
		$last_db = $cur_db;
		if (!empty($db->db)) {
			$t1 = defined('TB_TKK1') ? TB_TKK1 : 'web_tkk1';
			$t2 = defined('TB_TKK2') ? TB_TKK2 : 'web_tkk2';
			$t4 = defined('TB_TKK4') ? TB_TKK4 : 'web_tkk4';
			$qc = @mysql_query("SELECT (SELECT COUNT(*) FROM `" . $t1 . "`) AS b, (SELECT COUNT(*) FROM `" . $t2 . "`) AS r, (SELECT COUNT(*) FROM `" . $t4 . "`) AS s");
			if ($qc && ($rc = mysql_fetch_assoc($qc))) {
				$stats['b'] = intval($rc['b'] ?? 0);
				$stats['r'] = intval($rc['r'] ?? 0);
				$stats['s'] = intval($rc['s'] ?? 0);
			} else {
				foreach (array('b' => $t1, 'r' => $t2, 's' => $t4) as $k => $tbl) {
					$qt = @mysql_query("SELECT COUNT(*) AS c FROM `" . $tbl . "`");
					if ($qt && ($rt = mysql_fetch_assoc($qt))) {
						$stats[$k] = intval($rt['c'] ?? 0);
					}
				}
			}
		}
	}

	if (defined('DB_NAME') && DB_NAME !== '' && $last_db !== DB_NAME) {
		$db->connectdb(DB_NAME, $db_u, $db_p);
	}

	$stats['db_code'] = 'B' . $stats['b'] . 'R' . $stats['r'] . 'S' . $stats['s'];
	return $stats;
}

function mo_prelogin_footer_stats() {
	return mo_footer_stats();
}

//ตรวจสอบว่าเป็น User จริงหรือไม่จริง ใช้สำหรับระบบสมาชิก สำหรับ MAXSITE @V.3 (ยึดฐานข้อมูลปีหลัก Login)
function CheckUser($user = "", $pwd =""){
	global $db ;
	$auth_db = function_exists('mo_user_auth_db') ? mo_user_auth_db() : (defined('AUTH_DB_NAME') ? AUTH_DB_NAME : DB_NAME);
	$db->connectdb($auth_db,DB_USERNAME,DB_PASSWORD);
	//SEC-007: escape the session values before they reach SQL
	$user = mysql_real_escape_string($user);
	$pwd = mysql_real_escape_string($pwd);
	$res['user'] = $db->select_query("SELECT id FROM ".TB_user." WHERE username='$user' AND password='$pwd' AND username<>'' AND status<>'2' ");
	$arr['user'] = $db->fetch($res['user']);
	if ($auth_db !== DB_NAME) $db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	if(!$arr['user'] || empty($arr['user']['id'])){
		$had_session = ($user !== '' || !empty($_SESSION['user_user']));
		mo_clear_auth_session($user !== '' ? $user : (string)($_SESSION['user_user'] ?? ''));
		$msg = $had_session ? 'รหัสผ่านถูกเปลี่ยนแปลงหรือเซสชันหมดอายุ กรุณาเข้าสู่ระบบใหม่' : 'กรุณาเข้าสู่ระบบก่อนใช้งาน';
		echo "<script language='javascript'>" ;
		echo "alert('{$msg}');" ;
		echo "window.top.location.replace('index.php');" ;
		echo "</script>" ;
		exit();
	}
}

//ตรวจสอบว่าเป็น User จริงหรือไม่จริง ใช้สำหรับระบบสมาชิก สำหรับ MAXSITE @V.3 (ยึดฐานข้อมูลกลาง AUTH_DB_NAME)
function CheckUsersch($usersch = "", $pwd =""){
	global $db ;
	$auth_db = function_exists('mo_user_auth_db') ? mo_user_auth_db() : (defined('AUTH_DB_NAME') ? AUTH_DB_NAME : DB_NAME);
	$db->connectdb($auth_db,DB_USERNAME,DB_PASSWORD);
	//SEC-007: escape the session values before they reach SQL
	$usersch = mysql_real_escape_string($usersch);
	$pwd = mysql_real_escape_string($pwd);
	$res['usersch'] = $db->select_query("SELECT id FROM ".TB_usersch." WHERE username='$usersch' AND password='$pwd' AND username<>'' AND status<>'2' ");
	$arr['usersch'] = $db->fetch($res['usersch']);
	if ($auth_db !== DB_NAME) $db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	if(!$arr['usersch'] || empty($arr['usersch']['id'])){
		$had_session = ($usersch !== '' || !empty($_SESSION['usersch_user']));
		mo_clear_auth_session($usersch !== '' ? $usersch : (string)($_SESSION['usersch_user'] ?? ''));
		$msg = $had_session ? 'รหัสผ่านถูกเปลี่ยนแปลงหรือเซสชันหมดอายุ กรุณาเข้าสู่ระบบใหม่' : 'กรุณาเข้าสู่ระบบก่อนใช้งาน';
		echo "<script language='javascript'>" ;
		echo "alert('{$msg}');" ;
		echo "window.top.location.replace('index.php');" ;
		echo "</script>" ;
		exit();
	}
}

/**
 * ดึงข้อมูลบุคลากรที่ล็อกอินจากฐานข้อมูลปีหลัก Login (mo_user_auth_db)
 * เพื่อให้สิทธิ์และรายงานทุกระดับแสดงครบถ้วนแม้กำลังย้อนดูปี พ.ศ. อื่น
 */
function mo_current_staff_user($username = '') {
	static $cache = array();
	$u = trim((string)$username);
	if ($u === '') return false;
	if (array_key_exists($u, $cache)) return $cache[$u];
	global $db;
	if (!isset($db) || !is_object($db)) return false;
	$auth_db = function_exists('mo_user_auth_db') ? mo_user_auth_db() : (defined('AUTH_DB_NAME') ? AUTH_DB_NAME : DB_NAME);
	$db->connectdb($auth_db, DB_USERNAME, DB_PASSWORD);
	$u_esc = mysql_real_escape_string($u);
	$res = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$u_esc}' LIMIT 1");
	$row = $res ? $db->fetch($res) : false;
	if (!$row && $auth_db !== DB_NAME) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$res2 = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$u_esc}' LIMIT 1");
		$row = $res2 ? $db->fetch($res2) : false;
	} elseif ($auth_db !== DB_NAME) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
	}
	$cache[$u] = $row ?: false;
	return $cache[$u];
}

/**
 * ดึงข้อมูลบัญชีโรงเรียนที่ล็อกอินจากฐานข้อมูลปีหลัก Login (mo_user_auth_db)
 */
function mo_current_school_user($username = '') {
	static $cache = array();
	$u = trim((string)$username);
	if ($u === '') return false;
	if (array_key_exists($u, $cache)) return $cache[$u];
	global $db;
	if (!isset($db) || !is_object($db)) return false;
	$auth_db = function_exists('mo_user_auth_db') ? mo_user_auth_db() : (defined('AUTH_DB_NAME') ? AUTH_DB_NAME : DB_NAME);
	$db->connectdb($auth_db, DB_USERNAME, DB_PASSWORD);
	$u_esc = mysql_real_escape_string($u);
	$res = $db->select_query("SELECT * FROM " . TB_usersch . " WHERE username='{$u_esc}' LIMIT 1");
	$row = $res ? $db->fetch($res) : false;
	if (!$row && $auth_db !== DB_NAME) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$res2 = $db->select_query("SELECT * FROM " . TB_usersch . " WHERE username='{$u_esc}' LIMIT 1");
		$row = $res2 ? $db->fetch($res2) : false;
	} elseif ($auth_db !== DB_NAME) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
	}
	$cache[$u] = $row ?: false;
	return $cache[$u];
}

//ตรวจสอบระดับของผู้ดูแลระบบ (ยึดฐานข้อมูลกลาง AUTH_DB_NAME และ Staff Admin ใน mo_user_auth_db)
function CheckLevel($Username = "", $Action = ""){
	global $db ;
	$mo_raw_user = $Username;
	//Check Level
	$admin_db = function_exists('mo_admin_auth_db') ? mo_admin_auth_db() : (defined('AUTH_DB_NAME') ? AUTH_DB_NAME : DB_NAME);
	$db->connectdb($admin_db,DB_USERNAME,DB_PASSWORD);
	//SEC-007: escape the session values before they reach SQL
	$Username = mysql_real_escape_string((string)$Username);
	$arr['user'] = false;
	if ($Username !== '') {
		$res['user'] = $db->select_query("SELECT * FROM ".TB_ADMIN." WHERE username='$Username' ");
		$arr['user'] = $res['user'] ? $db->fetch($res['user']) : false;
	}
	$adm_level = (!empty($arr['user']['level'])) ? $arr['user']['level'] : '';
	if ($adm_level === '' && mo_find_staff_admin($mo_raw_user, null)) {
		$adm_level = 1;
		$db->connectdb($admin_db,DB_USERNAME,DB_PASSWORD);
	}
	//Check Action
	$res['action'] = $db->select_query("SELECT * FROM ".TB_ADMIN_GROUP." WHERE id='".intval($adm_level)."' ");
	$arr['action'] = $res['action'] ? $db->fetch($res['action']) : false;
	if ($admin_db !== DB_NAME) $db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	if(!empty($arr['action'][$Action])){
		//SEC-050: สิทธิ์ที่ได้จาก session ผู้ดูแล ต้องผ่าน PIN ด้วย (การตรวจด้วยชื่อผู้ใช้ทั่วไปไม่เกี่ยว)
		if ($mo_raw_user != '' && !empty($_SESSION['admin_user']) && $mo_raw_user === $_SESSION['admin_user'] && empty($GLOBALS['MO_ADMIN_PIN_PAGE'])) mo_require_admin_pin(1);
		return True;
	}else{
		return False;
	}
}


//ตรวจสอบระดับของผู้ดูแลระบบ ใช้สำหรับระบบสมาชิก สำหรับ MAXSITE @V.3 (ยึดฐานข้อมูลกลาง AUTH_DB_NAME)
function CheckLevelUser($Username = "", $Action = ""){
	global $db ;
	
	// อนุญาตให้ทุกคนที่ล็อกอิน สามารถดูรายงานระดับกลุ่ม และรายงานระดับสำนักงานได้
	$allowed_reports = array("tkk1_read", "tkk2_read", "tkk3_group", "tkk4_read", "kamsang_read", "approval_read", "tkk6_read", "read", "tkk3_read");
	if(in_array($Action, $allowed_reports) && $Username != ""){
		return True;
	}

	//Check Level
	$auth_db = function_exists('mo_user_auth_db') ? mo_user_auth_db() : (defined('AUTH_DB_NAME') ? AUTH_DB_NAME : DB_NAME);
	$db->connectdb($auth_db,DB_USERNAME,DB_PASSWORD);
	//SEC-007: escape the session values before they reach SQL
	$Username = mysql_real_escape_string($Username);
	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='$Username' ");
	$arr['user'] = $db->fetch($res['user']);
	//Check Action
	$res['action'] = $db->select_query("SELECT * FROM ".TB_ADMIN_GROUP." WHERE id='".$arr['user']['level']."' ");
	$arr['action'] = $db->fetch($res['action']);
	if ($auth_db !== DB_NAME) $db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	if($arr['action'][$Action]){
		return True;
	}else{
		return False;
	}
}

//ตรวจสอบระดับของผู้ดูแลระบบ ใช้สำหรับระบบสมาชิก สำหรับ MAXSITE @V.3 (ยึดฐานข้อมูลกลาง AUTH_DB_NAME)
function CheckLevelUsersch($Username = "", $Action = ""){
	global $db ;
	//Check Level
	$auth_db = function_exists('mo_user_auth_db') ? mo_user_auth_db() : (defined('AUTH_DB_NAME') ? AUTH_DB_NAME : DB_NAME);
	$db->connectdb($auth_db,DB_USERNAME,DB_PASSWORD);
	//SEC-007: escape the session values before they reach SQL
	$Username = mysql_real_escape_string($Username);
	$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE username='$Username' ");
	$arr['usersch'] = $db->fetch($res['usersch']);
	//Check Action
	$res['action'] = $db->select_query("SELECT * FROM ".TB_ADMIN_GROUP." WHERE id='".$arr['usersch']['level']."' ");
	$arr['action'] = $db->fetch($res['action']);
	if ($auth_db !== DB_NAME) $db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	if($arr['action'][$Action]){
		return True;
	}else{
		return False;
	}
}

//ตัว Alert ว่าไม่สามารถเข้าใช้งานได้ 
function NotTrueAlert($permission="", $option="", $text=""){
	if($option == 1){
		$option = "<script language='javascript'>javascript:history.go(-1)</script>";
	}elseif($option == 2){
		$option = "<script language='javascript'>refresh_close();</script>";
	}elseif($option == 3){
		$option = "<script language='javascript'>self.close();</script>";
	}

	if(!$permission){
		echo "<script language='javascript'>" ;
		echo "alert('".$text."')" ;
		echo "</script>" ;
		echo $option ;
		exit();
	}
}

//เช็คขนาด Folder
function dirsize($dirName = '.') {
   $dir  = dir($dirName);
   $size = 0;

   while($file = $dir->read()) {
       if ($file != '.' && $file != '..') {
           if (is_dir($dirName . '/' . $file)) {
               $size += dirsize($dirName . '/' . $file);
           } else {
               $size += filesize($dirName . '/' . $file);
           }
       }
   }
   $dir->close();
   return $size;
}

//แปลงหน่วยขนาดไฟล์ 
function getfilesize($bytes) {
   if ($bytes >= 1099511627776) {
       $return = round($bytes / 1024 / 1024 / 1024 / 1024, 2);
       $suffix = "TB";
   } elseif ($bytes >= 1073741824) {
       $return = round($bytes / 1024 / 1024 / 1024, 2);
       $suffix = "GB";
   } elseif ($bytes >= 1048576) {
       $return = round($bytes / 1024 / 1024, 2);
       $suffix = "MB";
   } elseif ($bytes >= 1024) {
       $return = round($bytes / 1024, 2);
       $suffix = "KB";
   } else {
       $return = $bytes;
       $suffix = "Byte";
   }
   if ($return == 1) {
       $return .= " " . $suffix;
   } else {
       $return .= " " . $suffix . "s";
   }
   return $return;
}

//ฟังก์ชั่นเปลี่ยนไอคอน
function CHANGE_EMOTICON($Message = ""){
	$Message = str_ireplace(":emo1:","<IMG SRC=\"images/emotion/angel_smile.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message);
	$Message = str_ireplace(":emo2:","<IMG SRC=\"images/emotion/angry_smile.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message);
	$Message = str_ireplace(":emo3:","<IMG SRC=\"images/emotion/broken_heart.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message);
	$Message = str_ireplace(":emo4:","<IMG SRC=\"images/emotion/cake.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message);
	$Message = str_ireplace(":emo5:","<IMG SRC=\"images/emotion/confused_smile.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message);
	$Message = str_ireplace(":emo6:","<IMG SRC=\"images/emotion/cry_smile.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message);
	$Message = str_ireplace(":emo7:","<IMG SRC=\"images/emotion/devil_smile.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message);
	$Message = str_ireplace(":emo8:","<IMG SRC=\"images/emotion/embaressed_smile.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message);
	$Message = str_ireplace(":emo9:","<IMG SRC=\"images/emotion/envelope.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message);
	$Message = str_ireplace(":emo10:","<IMG SRC=\"images/emotion/heart.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message);
	$Message = str_ireplace(":emo11:","<IMG SRC=\"images/emotion/kiss.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message);
	$Message = str_ireplace(":emo12:","<IMG SRC=\"images/emotion/lightbulb.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message);
	$Message = str_ireplace(":emo13:","<IMG SRC=\"images/emotion/omg_smile.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message);
	$Message = str_ireplace(":emo14:","<IMG SRC=\"images/emotion/regular_smile.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message);
	$Message = str_ireplace(":emo15:","<IMG SRC=\"images/emotion/sad_smile.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message);
	$Message = str_ireplace(":emo16:","<IMG SRC=\"images/emotion/shades_smile.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message);
	$Message = str_ireplace(":emo17:","<IMG SRC=\"images/emotion/teeth_smile.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message);
	$Message = str_ireplace(":emo18:","<IMG SRC=\"images/emotion/thumbs_down.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message);
	$Message = str_ireplace(":emo19:","<IMG SRC=\"images/emotion/thumbs_up.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message);
	$Message = str_ireplace(":emo20:","<IMG SRC=\"images/emotion/tounge_smile.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message);
	$Message = str_ireplace(":emo21:","<IMG SRC=\"images/emotion/whatchutalkingabout_smile.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message);
	$Message = str_ireplace(":emo22:","<IMG SRC=\"images/emotion/wink_smile.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message);
	$Message = str_ireplace(":emo23:","<img src=\"images/emotion2/001.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message); 
	$Message = str_ireplace(":emo24:","<img src=\"images/emotion2/002.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message); 
	$Message = str_ireplace(":emo25:","<img src=\"images/emotion2/003.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message); 
	$Message = str_ireplace(":emo26:","<img src=\"images/emotion2/004.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message); 
	$Message = str_ireplace(":emo27:","<img src=\"images/emotion2/005.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message); 
	$Message = str_ireplace(":emo28:","<img src=\"images/emotion2/006.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message); 
	$Message = str_ireplace(":emo29:","<img src=\"images/emotion2/007.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message); 
	$Message = str_ireplace(":emo30:","<img src=\"images/emotion2/008.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message); 
	$Message = str_ireplace("::emo31:","<img src=\"images/emotion2/009.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message); 
	$Message = str_ireplace(":emo32:","<img src=\"images/emotion2/010.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message); 
	$Message = str_ireplace(":emo33:","<img src=\"images/emotion2/011.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message); 
	$Message = str_ireplace(":emo34:","<img src=\"images/emotion2/012.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message); 
	$Message = str_ireplace(":emo35:","<img src=\"images/emotion2/013.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message); 
	$Message = str_ireplace(":emo36:","<img src=\"images/emotion2/014.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message); 
	$Message = str_ireplace(":emo37:","<img src=\"images/emotion2/015.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message); 
	$Message = str_ireplace(":emo38:","<img src=\"images/emotion2/016.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message); 
	$Message = str_ireplace(":emo39:","<img src=\"images/emotion2/017.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message); 
	$Message = str_ireplace(":emo40:","<img src=\"images/emotion2/018.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message); 
	$Message = str_ireplace(":emo41:","<img src=\"images/emotion2/019.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message); 
	$Message = str_ireplace(":emo42:","<img src=\"images/emotion2/020.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message); 
	$Message = str_ireplace(":emo43:","<img src=\"images/emotion2/021.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message); 
	$Message = str_ireplace(":emo44:","<img src=\"images/emotion2/022.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message); 
	$Message = str_ireplace(":emo45:","<img src=\"images/emotion2/023.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message); 
	$Message = str_ireplace(":emo46:","<img src=\"images/emotion2/024.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message); 
	$Message = str_ireplace(":emo47:","<img src=\"images/emotion2/025.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message); 
	$Message = str_ireplace(":emo48:","<img src=\"images/emotion2/026.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message); 
	$Message = str_ireplace(":emo49:","<img src=\"images/emotion2/027.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message); 
	$Message = str_ireplace(":emo50:","<img src=\"images/emotion2/028.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message); 
	$Message = str_ireplace(":emo51:","<img src=\"images/emotion2/029.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message); 
	$Message = str_ireplace(":emo52:","<img src=\"images/emotion2/030.gif\" BORDER=\"0\" ALIGN=\"absmiddle\">",$Message); 

	return stripslashes($Message);
}

//BB Code
$_BBCONFIG['QuotedBgColor'] = '#F7F7F7';
$_BBCONFIG['QuotedBorderColor'] = '#CCCCCC';
$_BBCONFIG['CodeBgColor'] = '#EFF7FF';
$_BBCONFIG['CodeBorderColor'] = '#BDBEBD';

function BBCODE($string){
	global $_BBCONFIG;
	$string = nl2br($string);
	$patterns = array(
		'`\[b\](.+?)\[/b\]`is',
		'`\[i\](.+?)\[/i\]`is',
		'`\[u\](.+?)\[/u\]`is',
		'`\[strike\](.+?)\[/strike\]`is',
		'`\[color=#([0-9A-F]{6})\](.+?)\[/color\]`is',
		'`\[email\](.+?)\[/email\]`is',
		'`\[img\](.+?)\[/img\]`is',
		'`\[url=([a-z0-9]+://)([\w\-]+\.([\w\-]+\.)*[\w]+(:[0-9]+)?(/[^ \"\n\r\t<]*?)?)\](.*?)\[/url\]`si',
		'`\[url\]([a-z0-9]+?://){1}([\w\-]+\.([\w\-]+\.)*[\w]+(:[0-9]+)?(/[^ \"\n\r\t<]*)?)\[/url\]`si',
		'`\[url\]((www|ftp)\.([\w\-]+\.)*[\w]+(:[0-9]+)?(/[^ \"\n\r\t<]*?)?)\[/url\]`si',
		'`\[flash=([0-9]+),([0-9]+)\](.+?)\[/flash\]`is',
		'`\[quote\](.+?)\[/quote\]`is',
		'`\[indent](.+?)\[/indent\]`is',
		'`\[size=([1-6]+)\](.+?)\[/size\]`is',
		'`\[sup\](.+?)\[/sup\]`is',
		'`\[sub\](.+?)\[/sub\]`is',
		'`\[code\](.+?)\[/code\]`is',
		'`\r\n|\r|\n`',
		'`\t`',
		'`\[img=(.+?)\]`is',
		'`\[align=(left|center|right)\](.+?)\[/align\]`is',
		'`\[glow\](.+?)\[/glow\]`is',
		'`\[shadow\](.+?)\[/shadow\]`is',
		'`\[media\](.+?)\[/media\]`is',
		'`\[movie\](.+?)\[/movie\]`is',

		'`\[center\](.+?)\[/center\]`is',
		'`\[left\](.+?)\[/left\]`is',
		'`\[right\](.+?)\[/right\]`is',
		'`\[\-\-\-\]`is',
			);

	$replaces =  array(
			'<strong>\\1</strong>',
			'<em>\\1</em>',
			'<span style="border-bottom: 1px dotted">\\1</span>',
			'<strike>\\1</strike>',
			'<span style="color:#\1;">\2</span>',
			'<a href="mailto:\1">\1</a>',
			'<img src="\1" alt="" style="border:0px;" />',
			'<a href="\1\2">\6</a>',
			'<a href="\1\2">\1\2</a>',
			'<a href="http://\1">\1</a>',
			'<object width="\1" height="\2"><param name="movie" value="\3" /><embed src="\3" width="\1" height="\2"></embed></object>',
			'<strong>อ้างอิง :</strong><div style="margin:0px 10px;padding:5px;background-color:'.$_BBCONFIG["QuotedBgColor"].';border:1px dotted '.$_BBCONFIG["QuotedBorderColor"].';width:100%;"><em>\1</em></div>',
			'<pre>\\1</pre>',
			'<h\1 style="display:inline">\2</h\1>',
			'<sup>\\1</sup>',
			'<sub>\\1</sub>',
			'<strong style="color:green;font-family:courier new,monospace;font-size:8pt;">Code:</strong><pre style="margin:0px 10px;padding:5px;background-color:'.$_BBCONFIG["CodeBgColor"].';border:1px solid '.$_BBCONFIG["CodeBorderColor"].';width:100%;font-size:10pt;font-family:courier new,monospace;">\1</pre>',
			'',
			'&nbsp;&nbsp;',
			'<img src="\1" alt="" style="border:0px;" />',
			'<div align="\1">\2</div>',
				'<table style=filter:glow(color=#00FF00, strength=3)>\\1</table>',
			'<table style=\"filter:shadow(color=pink, direction=left)\">\\1</table>',
			'<embed src=\\1  TYPE=\"application/x-mplayer2\" align=\"middle\" width=\"200\" height=\"42\" autostart=\"1\" autoplay=\"true\" dhtype=\"wma\">',
			'<object classid=\"CLSID:6BF52A52-394A-11d3-B153-00C04F79FAA6\" type=\"application/x-oleobject\" width=\"262\" height=\"260\" id=\"MediaPlayer1\">\n<param name=\"URL\" value=\\1  >\n<PARAM NAME=ShowControls VALUE=true>\n<PARAM NAME=ShowStatusBar VALUE=false>\n<PARAM NAME=Autostart VALUE=true>\n<PARAM NAME=ShowPositionControls value=true>\n<PARAM NAME=ShowTracker value=true>\n</object>',
			'<div align=center>\\1</div>',
			'<div align=left>\\1</div>',
			'<div align=right>\\1</div>',
			'&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;',
			);
	$string = preg_replace($patterns, $replaces , $string);
	return stripslashes($string);
}

#   [b]bold[/b]                                                                                         : BOLD TEXT
#   [i]Italic[/i]                                                                                  : ITALIC TEXT
#   [u]Underline[/u]                                                                                : UNDERLINED TEXT
#   [strike]Text[/strike]                                                                        : STRIKE THROUGH TEXT
#   [color=#ffffff]Colored Text[/color]                                          : COLORED TEXT
#   [email]me@email.com[/email]                                                            : EMAIL LINK
#   [img]http://www.blah.com/img.gif[/img]                                    : IMAGE
#   [url=http://www.domain.com]Text[/url]                                        : HYPERLINKED TEXT OR IMAGE
#   [url]http://www.url.com[/url]                                                        : HYPERLINK
#   [url]www.yourdomain.com[/url]                                              : HYPERLINK WWW
#   [flash=width,height]http://blah.com/flash.swf[/flash]        : FLASH MOVIE
#   [quote]Text![/quote]                                                                        : QUOTE    
#   [indent]Text[/indent]                                                                        : PREFORMATTED TEXT
#   [size=1-6]Text[/size]                                                                        : TEXT HEADINGS
#   [sup]superscription[/sup]
#   [sub]subscription[/sub]
#   [code]program code[/code]
#   [img=http://www.blah.com/img.gif]
#   [align=left,center,right]Alignment[/align]

function checkPostTimePast($timeStamp)

    {
        if (!is_numeric($timeStamp)) return "";
        $timeStamp = (int)$timeStamp;
        $dayArray    =    array(
                                    0    =>    "วันนี้",
                                    1    =>    "เมื่อวาน"
                                    );
        
        $datePost     =     time() - $timeStamp;
        
        $datePast    =    $datePost / 86400;
        
        list ( $number1, $number2)    =    explode(".", (string)$datePast) + array(0, 0);
        
        if ( $number1 < 30)
        {
        
            foreach ( $dayArray as $f => $d)
            {
                if ( $f == $number1 )
                
                return $d;
            }
            
            return "เมื่อ " . $number1 . " วันที่แล้ว";    
        
        }
        
        return "เมื่อ " . round($number1 / 30) . " เดือนที่แล้ว";
        
    }

?>
<?php

function arabic_to_thai($str_return)
{
     $numthai = array("๑","๒","๓","๔","๕","๖","๗","๘","๙","๐");
     $numarabic = array("1","2","3","4","5","6","7","8","9","0");
     $str_return = str_replace($numarabic,$numthai,$str_return);
     return $str_return;
}

function thai_to_arabic($str_return)
{
     $numthai = array("๑","๒","๓","๔","๕","๖","๗","๘","๙","๐");
     $numarabic = array("1","2","3","4","5","6","7","8","9","0");
     $str_return = str_replace($numthai,$numarabic,$str_return);
     return $str_return;
}

?>
<?php
$thai_day_arr=array("อาทิตย์","จันทร์","อังคาร","พุธ","พฤหัสบดี","ศุกร์","เสาร์");   
$thai_month_arr=array(   
    "0"=>"",   
    "1"=>"มกราคม",   
    "2"=>"กุมภาพันธ์",   
    "3"=>"มีนาคม",   
    "4"=>"เมษายน",   
    "5"=>"พฤษภาคม",   
    "6"=>"มิถุนายน",    
    "7"=>"กรกฎาคม",   
    "8"=>"สิงหาคม",   
    "9"=>"กันยายน",   
    "10"=>"ตุลาคม",   
    "11"=>"พฤศจิกายน",   
    "12"=>"ธันวาคม"                     
);   
$thai_month_arr_short=array(   
    "0"=>"",   
    "1"=>"ม.ค.",   
    "2"=>"ก.พ.",   
    "3"=>"มี.ค.",   
    "4"=>"เม.ย.",   
    "5"=>"พ.ค.",   
    "6"=>"มิ.ย.",    
    "7"=>"ก.ค.",   
    "8"=>"ส.ค.",   
    "9"=>"ก.ย.",   
    "10"=>"ต.ค.",   
    "11"=>"พ.ย.",   
    "12"=>"ธ.ค."                     
);   
function thai_date_and_time($time){   // 19 ธันวาคม 2556 เวลา 10:10:43
    global $thai_day_arr,$thai_month_arr;   
    if(!is_numeric($time)) return "";
    $time = (int)$time;
    $thai_date_return=date("j",$time);   
    $thai_date_return.=" ".$thai_month_arr[date("n",$time)];   
    $thai_date_return.= " ".(date("Y",$time)+543);   
	$thai_date_return.= " เวลา ".date("H:i:s",$time);
    return $thai_date_return;   
} 
function thai_date_and_time_short($time){   // 19  ธ.ค. 2556 10:10:4
    global $thai_day_arr,$thai_month_arr_short;   
    if(!is_numeric($time)) return "";
    $time = (int)$time;
    $thai_date_return=date("j",$time);   
    $thai_date_return.="&nbsp;&nbsp;".$thai_month_arr_short[date("n",$time)];   
    $thai_date_return.= " ".(date("Y",$time)+543);   
	$thai_date_return.= " ".date("H:i:s",$time);
    return $thai_date_return;   
} 
function thai_date_short($time){   // 19  ธ.ค. 2556
    global $thai_day_arr,$thai_month_arr_short;   
    if(!is_numeric($time)) return "";
    $time = (int)$time;
    $thai_date_return=date("j",$time);   
    $thai_date_return.="&nbsp;&nbsp;".$thai_month_arr_short[date("n",$time)];   
    $thai_date_return.= " ".(date("Y",$time)+543);   
    return $thai_date_return;   
} 
function thai_date_fullmonth($time){   // 19 ธันวาคม 2556
    global $thai_day_arr,$thai_month_arr;   
    if(!is_numeric($time)) return "";
    $time = (int)$time;
    $thai_date_return=date("j",$time);   
    $thai_date_return.=" ".$thai_month_arr[date("n",$time)];   
    $thai_date_return.= " ".(date("Y",$time)+543);   
    return $thai_date_return;   
} 
function thai_date_short_number($time){   // 19-12-56
    global $thai_day_arr,$thai_month_arr;   
    if(!is_numeric($time)) return "";
    $time = (int)$time;
    $thai_date_return=date("d",$time);   
    $thai_date_return.="-".date("m",$time);   
    $thai_date_return.= "-".substr((date("Y",$time)+543),-2);   
    return $thai_date_return;   
} 
?>
<?php
function thainumDigit($num){
	$str = (string)$num;
	$map = array('0'=>'๐','1'=>'๑','2'=>'๒','3'=>'๓','4'=>'๔','5'=>'๕','6'=>'๖','7'=>'๗','8'=>'๘','9'=>'๙');
	if (strpos($str, '<') === false && strpos($str, '&') === false) {
		return strtr($str, $map);
	}
	$pos = 0;
	$len = strlen($str);
	$out = '';
	while ($pos < $len) {
		$span = strcspn($str, '<&', $pos);
		if ($span > 0) {
			$out .= strtr(substr($str, $pos, $span), $map);
			$pos += $span;
		}
		if ($pos >= $len) {
			break;
		}
		if ($str[$pos] === '<') {
			$end = strpos($str, '>', $pos + 1);
			if ($end !== false) {
				$out .= substr($str, $pos, $end - $pos + 1);
				$pos = $end + 1;
			} else {
				$out .= '<';
				$pos++;
			}
		} else {
			$semi = strpos($str, ';', $pos + 1);
			if ($semi !== false && $semi - $pos <= 33) {
				$cand = substr($str, $pos + 1, $semi - $pos - 1);
				$isEntity = false;
				if ($cand !== '') {
					if ($cand[0] === '#') {
						$rest = substr($cand, 1);
						if ($rest !== '' && ($rest[0] === 'x' || $rest[0] === 'X')) {
							$hex = substr($rest, 1);
							$isEntity = ($hex !== '' && strlen($hex) <= 6 && ctype_xdigit($hex));
						} else {
							$isEntity = (strlen($rest) <= 7 && ctype_digit($rest));
						}
					} elseif (ctype_alpha($cand[0]) && ctype_alnum($cand)) {
						$isEntity = true;
					}
				}
				if ($isEntity) {
					$out .= substr($str, $pos, $semi - $pos + 1);
					$pos = $semi + 1;
					continue;
				}
			}
			$out .= '&';
			$pos++;
		}
	}
	return $out;
}

// สถานะเปิด-ปิดระบบสารบรรณอิเล็กทรอนิกส์ (กล่องสี่เหลี่ยมสำหรับบันทึกข้อมูลหน้าหลัก)
function mo_saraban_status_file() {
	return dirname(__FILE__) . '/saraban_status.txt';
}
function mo_is_saraban_open() {
	if (defined('MO_IS_READONLY_YEAR') && MO_IS_READONLY_YEAR) return false;
	$f = mo_saraban_status_file();
	if (!file_exists($f)) return true;
	$v = trim((string)@file_get_contents($f));
	return $v !== '0';
}
function mo_set_saraban_open($open) {
	$f = mo_saraban_status_file();
	return @file_put_contents($f, $open ? '1' : '0') !== false;
}

// สถานะเปิด-ปิดระบบ CAPTCHA
function mo_captcha_status_file() {
	return dirname(__FILE__) . '/captcha_status.txt';
}
function mo_is_captcha_open() {
	$f = mo_captcha_status_file();
	if (!file_exists($f)) return true;
	$v = trim((string)@file_get_contents($f));
	return $v !== '0';
}
function mo_set_captcha_open($open) {
	$f = mo_captcha_status_file();
	return @file_put_contents($f, $open ? '1' : '0', LOCK_EX) !== false;
}

//SEC-041: the confidential registers (modules lab, sent, sang) are for the confidential officer (work 17), the
//director (work 2), the deputies (work 3) and admins. Anyone else gets the same refusal as CheckUser.
function CheckSecretReader(){
	global $db ;
	$admin_db = function_exists('mo_admin_auth_db') ? mo_admin_auth_db() : (defined('AUTH_DB_NAME') ? AUTH_DB_NAME : DB_NAME);
	$user_db  = function_exists('mo_user_auth_db') ? mo_user_auth_db() : $admin_db;

	// 1. ตรวจสิทธิ์บุคลากรก่อน เพื่อไม่ให้ผู้ใช้ที่มี session admin ค้างอยู่ถูกเด้งไปหน้า Admin PIN
	$db->connectdb($user_db,DB_USERNAME,DB_PASSWORD);
	$uu = mysql_real_escape_string(isset($_SESSION['user_user']) ? $_SESSION['user_user'] : '');
	$up = mysql_real_escape_string(isset($_SESSION['user_pwd']) ? $_SESSION['user_pwd'] : '');
	$arr['user'] = false;
	if ($uu !== '' && $up !== '') {
		$__lab_col = $db->select_query("SHOW COLUMNS FROM ".TB_user." LIKE 'lab'");
		$__has_lab = ($__lab_col && $db->fetch($__lab_col));
		$__cols = $__has_lab ? "id, work, level, odgroup, lab" : "id, work, level, odgroup";
		$res['user'] = $db->select_query("SELECT {$__cols} FROM ".TB_user." WHERE username='$uu' AND password='$up' AND username<>'' AND status='1' LIMIT 1");
		$arr['user'] = $res['user'] ? $db->fetch($res['user']) : false;
	}
	if ($user_db !== DB_NAME) $db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);

	if ($arr['user'] && !empty($arr['user']['id'])) {
		$__req_scope = strtolower(trim((string)($_REQUEST['scope'] ?? '')));
		$__allow_secret = (function_exists('mo_role_can') && mo_role_can($arr['user'], 'secret_docs'))
			|| (string)($arr['user']['lab'] ?? '') === '17'
			|| (string)($arr['user']['work'] ?? '') === '17';
		if (!$__allow_secret && $__req_scope === 'group') {
			$__allow_secret = (function_exists('mo_role_can') && mo_role_can($arr['user'], 'secret_group_reg'))
				|| (string)($arr['user']['odgroup'] ?? '') === '4';
		}
		if (!$__allow_secret && $__req_scope === 'person') {
			$__allow_secret = (function_exists('mo_role_can') && mo_role_can($arr['user'], 'secret_person_reg'));
		}
		if ($__allow_secret) {
			return;
		}
	}

	// 2. ตรวจสิทธิ์ผู้ดูแลระบบ (ไม่ต้องถาม Admin PIN ซ้ำในหน้าทะเบียนลับ)
	$db->connectdb($admin_db,DB_USERNAME,DB_PASSWORD);
	$au = mysql_real_escape_string(isset($_SESSION['admin_user']) ? $_SESSION['admin_user'] : '');
	$ap = mysql_real_escape_string(isset($_SESSION['admin_pwd']) ? $_SESSION['admin_pwd'] : '');
	$arr['admin'] = false;
	if ($au !== '' && $ap !== '') {
		$res['admin'] = $db->select_query("SELECT id FROM ".TB_ADMIN." WHERE username='$au' AND password='$ap' AND username<>'' ");
		$arr['admin'] = $res['admin'] ? $db->fetch($res['admin']) : false;
	}
	if ($arr['admin'] && !empty($arr['admin']['id'])) {
		if ($admin_db !== DB_NAME) $db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		return;
	}
	if ($au !== '' && $ap !== '' && mo_find_staff_admin($_SESSION['admin_user'] ?? '', $_SESSION['admin_pwd'] ?? '')) {
		if ($admin_db !== DB_NAME) $db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		return;
	}
	if ($admin_db !== DB_NAME) $db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);

	echo "<script language='javascript'>" ;
	echo "alert('เฉพาะเจ้าหน้าที่หนังสือลับและผู้บริหารเท่านั้น')" ;
	echo "</script>" ;
	echo "<script language='javascript'>javascript:history.go(-1)</script>";
	exit();
}

function mo_require_any_login() {
	global $db;
	$admin_db = function_exists('mo_admin_auth_db') ? mo_admin_auth_db() : (defined('AUTH_DB_NAME') ? AUTH_DB_NAME : DB_NAME);
	$user_db  = function_exists('mo_user_auth_db') ? mo_user_auth_db() : $admin_db;

	// ตรวจสิทธิ์บุคลากรและโรงเรียนก่อน เพื่อไม่ให้ผู้ใช้ทั่วไปที่มีสิทธิ์ผู้ดูแล (หรือมี session admin ค้างอยู่) ถูกบังคับถาม Admin PIN ในหน้าใช้งานปกติ
	$db->connectdb($user_db, DB_USERNAME, DB_PASSWORD);
	$uu = mysql_real_escape_string(isset($_SESSION['user_user']) ? $_SESSION['user_user'] : '');
	$up = mysql_real_escape_string(isset($_SESSION['user_pwd']) ? $_SESSION['user_pwd'] : '');
	if ($uu !== '' && $up !== '') {
		$res = $db->select_query("SELECT id FROM ".TB_user." WHERE username='$uu' AND password='$up' AND username<>'' AND status<>'2' ");
		$arr = $res ? $db->fetch($res) : false;
		if ($arr && !empty($arr['id'])) {
			if ($user_db !== DB_NAME) $db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
			return;
		}
	}
	$su = mysql_real_escape_string(isset($_SESSION['usersch_user']) ? $_SESSION['usersch_user'] : '');
	$sp = mysql_real_escape_string(isset($_SESSION['usersch_pwd']) ? $_SESSION['usersch_pwd'] : '');
	if ($su !== '' && $sp !== '') {
		$res = $db->select_query("SELECT id FROM ".TB_usersch." WHERE username='$su' AND password='$sp' AND username<>'' AND status<>'2' ");
		$arr = $res ? $db->fetch($res) : false;
		if ($arr && !empty($arr['id'])) {
			if ($user_db !== DB_NAME) $db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
			return;
		}
	}

	$db->connectdb($admin_db, DB_USERNAME, DB_PASSWORD);
	$au = mysql_real_escape_string(isset($_SESSION['admin_user']) ? $_SESSION['admin_user'] : '');
	$ap = mysql_real_escape_string(isset($_SESSION['admin_pwd']) ? $_SESSION['admin_pwd'] : '');
	if ($au !== '' && $ap !== '') {
		$res = $db->select_query("SELECT id FROM ".TB_ADMIN." WHERE username='$au' AND password='$ap' AND username<>'' ");
		$arr = $res ? $db->fetch($res) : false;
		if ($arr && !empty($arr['id'])) {
			if ($admin_db !== DB_NAME) $db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
			if (empty($GLOBALS['MO_ADMIN_PIN_PAGE'])) mo_require_admin_pin(1);
			return;
		}
	}

	if ($au !== '' && $ap !== '' && mo_find_staff_admin($_SESSION['admin_user'] ?? '', $_SESSION['admin_pwd'] ?? '')) {
		if ($admin_db !== DB_NAME) $db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		if (empty($GLOBALS['MO_ADMIN_PIN_PAGE'])) mo_require_admin_pin(1);
		return;
	}

	if ($admin_db !== DB_NAME) $db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
	echo "<script language='javascript'>alert('กรุณาเข้าสู่ระบบก่อนใช้งาน');</script>";
	echo "<script language='javascript'>javascript:history.go(-1)</script>";
	exit();
}

/**
 * ตรวจสอบสิทธิ์การเข้าสู่ระบบกับฐานข้อมูลจริงโดยไม่ redirect/echo HTML (เหมาะสำหรับ JSON/API endpoints)
 * คืนค่า array('ok' => bool, 'role' => 'user'|'school'|'admin'|'', 'id' => int)
 */
function mo_verify_any_login_silent() {
	global $db;
	$res_empty = array('ok' => false, 'role' => '', 'id' => 0);
	if (!isset($db) || !is_object($db)) return $res_empty;

	$admin_db = function_exists('mo_admin_auth_db') ? mo_admin_auth_db() : (defined('AUTH_DB_NAME') ? AUTH_DB_NAME : DB_NAME);
	$user_db  = function_exists('mo_user_auth_db') ? mo_user_auth_db() : $admin_db;

	$db->connectdb($user_db, DB_USERNAME, DB_PASSWORD);
	$uu = mysql_real_escape_string((string)($_SESSION['user_user'] ?? ''));
	$up = mysql_real_escape_string((string)($_SESSION['user_pwd'] ?? ''));
	if ($uu !== '' && $up !== '') {
		$res = $db->select_query("SELECT id FROM " . TB_user . " WHERE username='$uu' AND password='$up' AND username<>'' AND status<>'2' LIMIT 1");
		$arr = $res ? $db->fetch($res) : false;
		if ($arr && !empty($arr['id'])) {
			if ($user_db !== DB_NAME) $db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
			return array('ok' => true, 'role' => 'user', 'id' => intval($arr['id']));
		}
	}

	$su = mysql_real_escape_string((string)($_SESSION['usersch_user'] ?? ''));
	$sp = mysql_real_escape_string((string)($_SESSION['usersch_pwd'] ?? ''));
	if ($su !== '' && $sp !== '') {
		$res = $db->select_query("SELECT id FROM " . TB_usersch . " WHERE username='$su' AND password='$sp' AND username<>'' AND status<>'2' LIMIT 1");
		$arr = $res ? $db->fetch($res) : false;
		if ($arr && !empty($arr['id'])) {
			if ($user_db !== DB_NAME) $db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
			return array('ok' => true, 'role' => 'school', 'id' => intval($arr['id']));
		}
	}

	$db->connectdb($admin_db, DB_USERNAME, DB_PASSWORD);
	$au = mysql_real_escape_string((string)($_SESSION['admin_user'] ?? ''));
	$ap = mysql_real_escape_string((string)($_SESSION['admin_pwd'] ?? ''));
	if ($au !== '' && $ap !== '') {
		$res = $db->select_query("SELECT id FROM " . TB_ADMIN . " WHERE username='$au' AND password='$ap' AND username<>'' LIMIT 1");
		$arr = $res ? $db->fetch($res) : false;
		if ($arr && !empty($arr['id'])) {
			if ($admin_db !== DB_NAME) $db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
			return array('ok' => true, 'role' => 'admin', 'id' => intval($arr['id']));
		}
	}

	if ($au !== '' && $ap !== '' && function_exists('mo_find_staff_admin')) {
		$row_sa = mo_find_staff_admin($_SESSION['admin_user'] ?? '', $_SESSION['admin_pwd'] ?? '');
		if ($row_sa && !empty($row_sa['id'])) {
			if ($admin_db !== DB_NAME) $db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
			return array('ok' => true, 'role' => 'admin', 'id' => intval($row_sa['id']));
		}
	}

	if ($admin_db !== DB_NAME) $db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
	return $res_empty;
}

function mo_csrf_token() {
	if (empty($_SESSION['mo_csrf_token']) || !is_string($_SESSION['mo_csrf_token'])) {
		if (function_exists('random_bytes')) {
			$raw = random_bytes(16);
		} elseif (function_exists('openssl_random_pseudo_bytes')) {
			$raw = openssl_random_pseudo_bytes(16);
		} else {
			$raw = '';
		}
		$_SESSION['mo_csrf_token'] = strlen($raw) === 16 ? bin2hex($raw) : sha1(uniqid(mt_rand(), true).microtime());
	}
	return $_SESSION['mo_csrf_token'];
}
function mo_csrf_ok($value) {
	$expected = isset($_SESSION['mo_csrf_token']) ? $_SESSION['mo_csrf_token'] : '';
	return $expected !== '' && is_string($value) && mo_equals($expected, $value);
}

define('MO_LOGIN_MAX_FAIL', 5);
define('MO_LOGIN_LOCK', 10 * 60);

function mo_login_rate_file($username) {
	$ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'cli';
	$key = sha1($ip . '|' . strtolower(trim((string)$username)));
	return rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'mo2570_rl_' . $key . '.json';
}
function mo_login_rate_check($username) {
	$file = mo_login_rate_file($username);
	if (!is_file($file)) return 0;
	$data = @json_decode((string)@file_get_contents($file), true);
	if (!is_array($data)) return 0;
	$lock = isset($data['lock']) ? (int)$data['lock'] : 0;
	$now = time();
	if ($lock > $now) return $lock - $now;
	return 0;
}
function mo_login_rate_fail($username) {
	$file = mo_login_rate_file($username);
	$now = time();
	$data = is_file($file) ? @json_decode((string)@file_get_contents($file), true) : array();
	if (!is_array($data)) $data = array();
	if (isset($data['lock']) && (int)$data['lock'] > 0 && (int)$data['lock'] <= $now) {
		$data = array('fail' => 0, 'lock' => 0);
	}
	$fail = (isset($data['fail']) ? (int)$data['fail'] : 0) + 1;
	$lock = 0;
	if ($fail >= MO_LOGIN_MAX_FAIL) {
		$lock = $now + MO_LOGIN_LOCK;
		$fail = 0;
	}
	@file_put_contents($file, json_encode(array('fail' => $fail, 'lock' => $lock, 'at' => $now)));
	return array('fail' => $fail, 'lock' => $lock, 'left' => max(0, MO_LOGIN_MAX_FAIL - $fail));
}
function mo_login_rate_reset($username) {
	$file = mo_login_rate_file($username);
	if (is_file($file)) {
		if (!@unlink($file)) {
			@file_put_contents($file, '{}');
		}
	}
}

// ===== ดึงกลับบันทึก: ซ่อนรายการผ่านบันทึก (ไม่ลบจากฐานข้อมูล) ด้วยคอลัมน์ is_hidden =====
function mo_tkk1_cmt_has_hidden_col($create = false) {
	static $has = null;
	if ($has === null || ($create && !$has)) {
		$has = false;
		$q = @mysql_query("SHOW COLUMNS FROM `" . TB_TKK1_COMMENT . "` LIKE 'is_hidden'");
		if ($q && @mysql_num_rows($q) > 0) {
			$has = true;
		} elseif ($create) {
			$has = (bool)@mysql_query("ALTER TABLE `" . TB_TKK1_COMMENT . "` ADD COLUMN `is_hidden` TINYINT(1) NOT NULL DEFAULT 0");
		}
	}
	return $has;
}
function mo_tkk1_cmt_visible() {
	return mo_tkk1_cmt_has_hidden_col() ? " AND IFNULL(is_hidden,0)=0 " : "";
}

function mo_tkk1_is_od_signed($db, $tkk1_id, $arr_tkk1 = null) {
	$tkk1_id = intval($tkk1_id);
	if (is_array($arr_tkk1) && trim((string)(isset($arr_tkk1['comment3']) ? $arr_tkk1['comment3'] : '')) !== '') {
		return true;
	}
	if ($tkk1_id <= 0 || !$db) return false;
	$res = $db->select_query("SELECT id FROM ".TB_TKK1_COMMENT." WHERE tkk1_id='".$tkk1_id."'".mo_tkk1_cmt_visible()." AND TRIM(IFNULL(comment3,'')) <> '' LIMIT 1");
	if ($res && $db->fetch($res)) {
		return true;
	}
	return false;
}

// ===== tkk1 Snapshot (ชื่อ ตำแหน่ง สังกัด และลายเซ็น ณ เวลาลงนาม) =====
function mo_tkk1_snapshot_signature($user_id, $base_dir = null) {
	$uid = intval(preg_replace('/[^0-9]/', '', (string)$user_id));
	if ($uid <= 0) return '';
	$root = ($base_dir !== null && $base_dir !== '') ? rtrim($base_dir, '/\\') : dirname(dirname(__FILE__));
	$src = $root . '/laysen/' . $uid . '.jpg';
	if (!is_file($src)) return '';
	$hash = @md5_file($src);
	if (!is_string($hash) || $hash === '') return '';
	$short = substr($hash, 0, 12);
	$snap = 'snap_' . $uid . '_' . $short . '.jpg';
	$dst = $root . '/laysen/' . $snap;
	if (!is_file($dst)) {
		@copy($src, $dst);
	}
	if (is_file($dst)) {
		if (!function_exists('mo_sig_layout_copy_to_snapshot')) {
			$sl_helper = dirname(__FILE__) . '/signature_layout.in.php';
			if (is_file($sl_helper)) require_once $sl_helper;
		}
		if (function_exists('mo_sig_layout_copy_to_snapshot')) {
			mo_sig_layout_copy_to_snapshot($uid, $snap, $root);
		}
		return $snap;
	}
	return '';
}

$GLOBALS['__MO_TKK1_SNAP_ERR'] = '';
$GLOBALS['__MO_TKK1_AUTHOR_SNAP_CACHE'] = array();
$GLOBALS['__MO_TKK1_SIGNER_SNAP_CACHE'] = array();

function mo_tkk1_snap_db_connect() {
	$link = function_exists('__mysql_ensure_link') ? __mysql_ensure_link() : ($GLOBALS['__MYSQL_LAST_LINK'] ?? null);
	if (!$link && isset($GLOBALS['db']) && is_object($GLOBALS['db']) && defined('DB_NAME')) {
		@$GLOBALS['db']->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$link = function_exists('__mysql_ensure_link') ? __mysql_ensure_link() : ($GLOBALS['__MYSQL_LAST_LINK'] ?? null);
	}
	if (!$link) {
		$err = function_exists('mysql_error') ? trim((string)mysql_error()) : '';
		$GLOBALS['__MO_TKK1_SNAP_ERR'] = $err !== '' ? $err : 'Cannot connect to MySQL';
		return null;
	}
	return $link;
}

function mo_tkk1_ensure_snapshot_schema($table_kind = 'all') {
	static $ready = array();
	$kinds = ($table_kind === 'all') ? array('tkk1', 'comment') : array((string)$table_kind);
	$need = array();
	foreach ($kinds as $k) {
		if (empty($ready[$k])) $need[] = $k;
	}
	if (empty($need)) return true;

	$link = mo_tkk1_snap_db_connect();
	if (!$link) return false;

	$ddl = array(
		'tkk1' => "CREATE TABLE IF NOT EXISTS `web_tkk1_snapshot` (
			`tkk1_id` INT(11) NOT NULL PRIMARY KEY,
			`posted_id` INT(11) NOT NULL DEFAULT 0,
			`posted_name` VARCHAR(255) NOT NULL DEFAULT '',
			`posted_posit` VARCHAR(255) NOT NULL DEFAULT '',
			`posted_school` VARCHAR(255) NOT NULL DEFAULT '',
			`posted_work` VARCHAR(20) NOT NULL DEFAULT '',
			`posted_level` VARCHAR(20) NOT NULL DEFAULT '',
			`posted_laysen` VARCHAR(120) NOT NULL DEFAULT '',
			`created_at` INT(11) NOT NULL DEFAULT 0,
			KEY `idx_posted_id` (`posted_id`)
		) ENGINE=MyISAM DEFAULT CHARSET=utf8",
		'comment' => "CREATE TABLE IF NOT EXISTS `web_tkk1_comment_snapshot` (
			`comment_id` INT(11) NOT NULL PRIMARY KEY,
			`tkk1_id` INT(11) NOT NULL DEFAULT 0,
			`signer_id` INT(11) NOT NULL DEFAULT 0,
			`signer_name` VARCHAR(255) NOT NULL DEFAULT '',
			`signer_posit` VARCHAR(255) NOT NULL DEFAULT '',
			`signer_school` VARCHAR(255) NOT NULL DEFAULT '',
			`signer_working` VARCHAR(50) NOT NULL DEFAULT '',
			`laysen_file` VARCHAR(120) NOT NULL DEFAULT '',
			`created_at` INT(11) NOT NULL DEFAULT 0,
			KEY `idx_tkk1_id` (`tkk1_id`),
			KEY `idx_signer_id` (`signer_id`)
		) ENGINE=MyISAM DEFAULT CHARSET=utf8",
	);

	foreach ($need as $k) {
		if (!isset($ddl[$k])) continue;
		if (!@mysql_query($ddl[$k])) {
			$GLOBALS['__MO_TKK1_SNAP_ERR'] = mysql_errno() . ': ' . mysql_error();
			return false;
		}
		$ready[$k] = true;
	}
	$GLOBALS['__MO_TKK1_SNAP_ERR'] = '';
	return true;
}

function mo_user_ensure_group_head_mode_col() {
	static $checked = array();
	$db_key = defined('DB_NAME') ? (string)DB_NAME : 'default';
	if (!empty($checked[$db_key])) return true;
	$user_tbl = defined('TB_user') ? TB_user : 'web_user';
	$chk = @mysql_query("SHOW COLUMNS FROM `{$user_tbl}` LIKE 'group_head_mode'");
	if ($chk && @mysql_num_rows($chk) > 0) {
		$checked[$db_key] = true;
		return true;
	}
	@mysql_query("ALTER TABLE `{$user_tbl}` ADD COLUMN `group_head_mode` VARCHAR(20) NOT NULL DEFAULT ''");
	$checked[$db_key] = true;
	return true;
}

function mo_user_is_group_head_role($user_row) {
	if (!is_array($user_row)) return false;
	$tier = function_exists('mo_get_user_tier') ? mo_get_user_tier($user_row) : '';
	return ($tier === 'group_head' || intval($user_row['odgroup'] ?? 0) === 4);
}

function mo_user_ensure_home_view_mode_col($db_key_override = '') {
	static $checked = array();
	$db_key = $db_key_override !== '' ? (string)$db_key_override : (defined('DB_NAME') ? (string)DB_NAME : 'default');
	if (!empty($checked[$db_key])) return true;
	$user_tbl = defined('TB_user') ? TB_user : 'web_user';
	$chk = @mysql_query("SHOW COLUMNS FROM `{$user_tbl}` LIKE 'home_view_mode'");
	if ($chk && @mysql_num_rows($chk) > 0) {
		$checked[$db_key] = true;
		return true;
	}
	@mysql_query("ALTER TABLE `{$user_tbl}` ADD COLUMN `home_view_mode` VARCHAR(16) NOT NULL DEFAULT ''");
	$checked[$db_key] = true;
	return true;
}

function mo_user_is_exec_home_role($user_row) {
	if (!is_array($user_row)) return false;
	$w = (string)($user_row['work'] ?? '');
	$st = (string)($user_row['status'] ?? '');
	return ($st === '1' && ($w === '2' || $w === '3'));
}

function mo_user_effective_home_mode($user_row) {
	if (!mo_user_is_exec_home_role($user_row)) return 'staff';
	$m = trim((string)($user_row['home_view_mode'] ?? ''));
	return ($m === 'staff') ? 'staff' : 'exec';
}

function mo_user_workgroup_name($working_id) {
	static $cache = array();
	$wid = intval($working_id);
	if ($wid <= 0) return '';
	if (array_key_exists($wid, $cache)) return $cache[$wid];
	$wg_tbl = defined('TB_WORKING_CAT') ? TB_WORKING_CAT : 'web_working_category';
	$q = @mysql_query("SELECT category_name FROM `{$wg_tbl}` WHERE id='{$wid}' OR level='{$wid}' LIMIT 1");
	$name = '';
	if ($q && ($r = @mysql_fetch_assoc($q))) {
		$name = trim((string)($r['category_name'] ?? ''));
	}
	$cache[$wid] = $name;
	return $name;
}

function mo_format_user_posit($user_row, $wg_name = null) {
	if (!is_array($user_row)) return '';
	$posit = trim((string)($user_row['posit'] ?? ''));
	$mode = trim((string)($user_row['group_head_mode'] ?? ''));
	if ($mode !== 'show' && $mode !== 'acting') {
		return $posit;
	}
	if (!mo_user_is_group_head_role($user_row)) {
		return $posit;
	}
	if ($wg_name === null) {
		$wg_name = mo_user_workgroup_name($user_row['working'] ?? 0);
	} else {
		$wg_name = trim((string)$wg_name);
	}
	if ($wg_name === '') {
		$group_line = 'ผู้อำนวยการกลุ่ม';
	} elseif (strpos($wg_name, 'ผู้อำนวยการ') === 0) {
		$group_line = $wg_name;
	} elseif (strpos($wg_name, 'กลุ่ม') === 0 || strpos($wg_name, 'หน่วย') === 0) {
		$group_line = 'ผู้อำนวยการ' . $wg_name;
	} else {
		$group_line = 'ผู้อำนวยการกลุ่ม' . $wg_name;
	}
	if ($mode === 'acting') {
		return ($posit !== '' ? ($posit . ' ปฏิบัติหน้าที่<br>') : 'ปฏิบัติหน้าที่<br>') . $group_line;
	}
	return ($posit !== '' ? ($posit . '<br>') : '') . $group_line;
}

function mo_tkk1_save_author_snapshot($tkk1_id, $posted_id, $overwrite = true) {
	$tid = intval($tkk1_id);
	$uid = intval(preg_replace('/[^0-9]/', '', (string)$posted_id));
	if ($tid <= 0 || $uid <= 0) return false;
	if (!mo_tkk1_ensure_snapshot_schema('tkk1')) return false;
	mo_user_ensure_group_head_mode_col();

	$user_tbl = defined('TB_user') ? TB_user : 'web_user';
	$res = @mysql_query("SELECT * FROM `" . $user_tbl . "` WHERE id='" . $uid . "' LIMIT 1");
	$u = $res ? mysql_fetch_assoc($res) : false;
	if (!$u) return false;

	$posit_fmt = mo_format_user_posit($u);
	$snap = mo_tkk1_snapshot_signature($uid);
	$verb = $overwrite ? 'REPLACE' : 'INSERT IGNORE';
	$sql = $verb . " INTO `web_tkk1_snapshot` (`tkk1_id`, `posted_id`, `posted_name`, `posted_posit`, `posted_school`, `posted_work`, `posted_level`, `posted_laysen`, `created_at`) VALUES ('" . $tid . "', '" . $uid . "', '" . mysql_real_escape_string((string)($u['category_name'] ?? '')) . "', '" . mysql_real_escape_string($posit_fmt) . "', '" . mysql_real_escape_string((string)($u['school'] ?? '')) . "', '" . mysql_real_escape_string((string)($u['work'] ?? '')) . "', '" . mysql_real_escape_string((string)($u['level'] ?? '')) . "', '" . mysql_real_escape_string($snap) . "', '" . time() . "')";
	if (!@mysql_query($sql)) {
		$GLOBALS['__MO_TKK1_SNAP_ERR'] = mysql_errno() . ': ' . mysql_error();
		return false;
	}
	unset($GLOBALS['__MO_TKK1_AUTHOR_SNAP_CACHE'][$tid]);
	return true;
}

function mo_tkk1_save_signer_snapshot($comment_id, $tkk1_id, $signer_id, $overwrite = false) {
	$cid = intval($comment_id);
	$tid = intval($tkk1_id);
	$uid = intval(preg_replace('/[^0-9]/', '', (string)$signer_id));
	if ($cid <= 0 || $uid <= 0) return false;
	if (!mo_tkk1_ensure_snapshot_schema('comment')) return false;

	$user_tbl = defined('TB_user') ? TB_user : 'web_user';
	$cmt_tbl  = defined('TB_TKK1_COMMENT') ? TB_TKK1_COMMENT : 'web_tkk1_comment';
	if ($tid <= 0) {
		$rc = @mysql_query("SELECT tkk1_id FROM `" . $cmt_tbl . "` WHERE id='" . $cid . "' LIMIT 1");
		if ($rc && ($cr = mysql_fetch_assoc($rc))) {
			$tid = intval($cr['tkk1_id']);
		}
	}

	mo_user_ensure_group_head_mode_col();
	$res = @mysql_query("SELECT * FROM `" . $user_tbl . "` WHERE id='" . $uid . "' LIMIT 1");
	$u = $res ? mysql_fetch_assoc($res) : false;
	if (!$u) return false;

	$posit_fmt = mo_format_user_posit($u);
	$snap = mo_tkk1_snapshot_signature($uid);
	$verb = $overwrite ? 'REPLACE' : 'INSERT IGNORE';
	$sql = $verb . " INTO `web_tkk1_comment_snapshot` (`comment_id`, `tkk1_id`, `signer_id`, `signer_name`, `signer_posit`, `signer_school`, `signer_working`, `laysen_file`, `created_at`) VALUES ('" . $cid . "', '" . $tid . "', '" . $uid . "', '" . mysql_real_escape_string((string)($u['category_name'] ?? '')) . "', '" . mysql_real_escape_string($posit_fmt) . "', '" . mysql_real_escape_string((string)($u['school'] ?? '')) . "', '" . mysql_real_escape_string((string)($u['working'] ?? '')) . "', '" . mysql_real_escape_string($snap) . "', '" . time() . "')";
	if (!@mysql_query($sql)) {
		$GLOBALS['__MO_TKK1_SNAP_ERR'] = mysql_errno() . ': ' . mysql_error();
		return false;
	}
	unset($GLOBALS['__MO_TKK1_SIGNER_SNAP_CACHE'][$cid]);
	return true;
}

function mo_tkk1_backfill_user_snapshots($user_id) {
	$uid = intval($user_id);
	if ($uid <= 0) return false;
	if (!mo_tkk1_ensure_snapshot_schema('all')) return false;

	$user_tbl = defined('TB_user') ? TB_user : 'web_user';
	$tkk1_tbl = defined('TB_TKK1') ? TB_TKK1 : 'web_tkk1';
	$cmt_tbl  = defined('TB_TKK1_COMMENT') ? TB_TKK1_COMMENT : 'web_tkk1_comment';

	$res = @mysql_query("SELECT id, category_name, posit, school, work, level, working FROM `" . $user_tbl . "` WHERE id='" . $uid . "' LIMIT 1");
	$u = $res ? mysql_fetch_assoc($res) : false;
	if (!$u) return false;

	$snap = mo_tkk1_snapshot_signature($uid);
	$e_name    = mysql_real_escape_string((string)($u['category_name'] ?? ''));
	$e_posit   = mysql_real_escape_string((string)($u['posit'] ?? ''));
	$e_school  = mysql_real_escape_string((string)($u['school'] ?? ''));
	$e_work    = mysql_real_escape_string((string)($u['work'] ?? ''));
	$e_level   = mysql_real_escape_string((string)($u['level'] ?? ''));
	$e_working = mysql_real_escape_string((string)($u['working'] ?? ''));
	$e_snap    = mysql_real_escape_string($snap);
	$now       = time();

	@mysql_query("INSERT IGNORE INTO `web_tkk1_snapshot` (`tkk1_id`, `posted_id`, `posted_name`, `posted_posit`, `posted_school`, `posted_work`, `posted_level`, `posted_laysen`, `created_at`) SELECT id, '" . $uid . "', '" . $e_name . "', '" . $e_posit . "', '" . $e_school . "', '" . $e_work . "', '" . $e_level . "', '" . $e_snap . "', '" . $now . "' FROM `" . $tkk1_tbl . "` WHERE posted='" . $uid . "'");
	if ($snap !== '') {
		@mysql_query("UPDATE `web_tkk1_snapshot` SET `posted_laysen`='" . $e_snap . "' WHERE `posted_id`='" . $uid . "' AND `posted_laysen`=''");
	}

	@mysql_query("INSERT IGNORE INTO `web_tkk1_comment_snapshot` (`comment_id`, `tkk1_id`, `signer_id`, `signer_name`, `signer_posit`, `signer_school`, `signer_working`, `laysen_file`, `created_at`) SELECT id, tkk1_id, '" . $uid . "', '" . $e_name . "', '" . $e_posit . "', '" . $e_school . "', '" . $e_working . "', '" . $e_snap . "', '" . $now . "' FROM `" . $cmt_tbl . "` WHERE (laysen1='" . $uid . "' OR laysen1='" . $uid . ".jpg')");
	if ($snap !== '') {
		@mysql_query("UPDATE `web_tkk1_comment_snapshot` SET `laysen_file`='" . $e_snap . "' WHERE `signer_id`='" . $uid . "' AND `laysen_file`=''");
	}
	$GLOBALS['__MO_TKK1_AUTHOR_SNAP_CACHE'] = array();
	$GLOBALS['__MO_TKK1_SIGNER_SNAP_CACHE'] = array();
	return true;
}

function mo_tkk1_backfill_snapshots() {
	if (!mo_tkk1_ensure_snapshot_schema('all')) {
		return array(
			'ok' => false,
			'tkk1_updated' => 0,
			'comment_updated' => 0,
			'error' => (string)($GLOBALS['__MO_TKK1_SNAP_ERR'] ?? ''),
		);
	}

	$user_tbl = defined('TB_user') ? TB_user : 'web_user';
	$tkk1_tbl = defined('TB_TKK1') ? TB_TKK1 : 'web_tkk1';
	$cmt_tbl  = defined('TB_TKK1_COMMENT') ? TB_TKK1_COMMENT : 'web_tkk1_comment';

	$users = array();
	$snaps = array();
	$ru = @mysql_query("SELECT id, category_name, posit, school, work, level, working FROM `" . $user_tbl . "`");
	if (!$ru) {
		return array(
			'ok' => false,
			'tkk1_updated' => 0,
			'comment_updated' => 0,
			'error' => mysql_errno() . ': ' . mysql_error(),
		);
	}
	while ($u = mysql_fetch_assoc($ru)) {
		$uid = (string)intval($u['id']);
		$users[$uid] = $u;
		$snaps[$uid] = mo_tkk1_snapshot_signature($uid);
	}

	$now = time();
	$tkk1_updated = 0;
	$rt = @mysql_query("SELECT t.id, t.posted, s.tkk1_id AS has_snap, IFNULL(s.posted_laysen, '') AS snap_laysen FROM `" . $tkk1_tbl . "` t LEFT JOIN `web_tkk1_snapshot` s ON s.tkk1_id = t.id WHERE s.tkk1_id IS NULL OR s.posted_laysen = ''");
	if (!$rt) {
		return array(
			'ok' => false,
			'tkk1_updated' => 0,
			'comment_updated' => 0,
			'error' => mysql_errno() . ': ' . mysql_error(),
		);
	}
	while ($row = mysql_fetch_assoc($rt)) {
		$tid = intval($row['id']);
		$uid = (string)intval(preg_replace('/[^0-9]/', '', (string)$row['posted']));
		if ($tid <= 0 || $uid === '0') continue;
		$u = isset($users[$uid]) ? $users[$uid] : null;
		$snap = isset($snaps[$uid]) ? $snaps[$uid] : mo_tkk1_snapshot_signature($uid);
		if ($row['has_snap'] === null) {
			if ($u === null && $snap === '') continue;
			$sql = "INSERT IGNORE INTO `web_tkk1_snapshot` (`tkk1_id`, `posted_id`, `posted_name`, `posted_posit`, `posted_school`, `posted_work`, `posted_level`, `posted_laysen`, `created_at`) VALUES ('" . $tid . "', '" . intval($uid) . "', '" . mysql_real_escape_string((string)($u['category_name'] ?? '')) . "', '" . mysql_real_escape_string((string)($u['posit'] ?? '')) . "', '" . mysql_real_escape_string((string)($u['school'] ?? '')) . "', '" . mysql_real_escape_string((string)($u['work'] ?? '')) . "', '" . mysql_real_escape_string((string)($u['level'] ?? '')) . "', '" . mysql_real_escape_string($snap) . "', '" . $now . "')";
			if (@mysql_query($sql)) $tkk1_updated++;
		} elseif ((string)$row['snap_laysen'] === '' && $snap !== '') {
			if (@mysql_query("UPDATE `web_tkk1_snapshot` SET `posted_laysen`='" . mysql_real_escape_string($snap) . "' WHERE `tkk1_id`='" . $tid . "' AND `posted_laysen`=''")) {
				$tkk1_updated++;
			}
		}
	}

	$comment_updated = 0;
	$rc = @mysql_query("SELECT c.id, c.tkk1_id, c.laysen1, s.comment_id AS has_snap, IFNULL(s.laysen_file, '') AS snap_laysen FROM `" . $cmt_tbl . "` c LEFT JOIN `web_tkk1_comment_snapshot` s ON s.comment_id = c.id WHERE s.comment_id IS NULL OR s.laysen_file = ''");
	if (!$rc) {
		return array(
			'ok' => false,
			'tkk1_updated' => $tkk1_updated,
			'comment_updated' => 0,
			'error' => mysql_errno() . ': ' . mysql_error(),
		);
	}
	while ($row = mysql_fetch_assoc($rc)) {
		$cid = intval($row['id']);
		$tid = intval($row['tkk1_id']);
		$uid = (string)intval(preg_replace('/[^0-9]/', '', (string)$row['laysen1']));
		if ($cid <= 0 || $uid === '0') continue;
		$u = isset($users[$uid]) ? $users[$uid] : null;
		$snap = isset($snaps[$uid]) ? $snaps[$uid] : mo_tkk1_snapshot_signature($uid);
		if ($row['has_snap'] === null) {
			if ($u === null && $snap === '') continue;
			$sql = "INSERT IGNORE INTO `web_tkk1_comment_snapshot` (`comment_id`, `tkk1_id`, `signer_id`, `signer_name`, `signer_posit`, `signer_school`, `signer_working`, `laysen_file`, `created_at`) VALUES ('" . $cid . "', '" . $tid . "', '" . intval($uid) . "', '" . mysql_real_escape_string((string)($u['category_name'] ?? '')) . "', '" . mysql_real_escape_string((string)($u['posit'] ?? '')) . "', '" . mysql_real_escape_string((string)($u['school'] ?? '')) . "', '" . mysql_real_escape_string((string)($u['working'] ?? '')) . "', '" . mysql_real_escape_string($snap) . "', '" . $now . "')";
			if (@mysql_query($sql)) $comment_updated++;
		} elseif ((string)$row['snap_laysen'] === '' && $snap !== '') {
			if (@mysql_query("UPDATE `web_tkk1_comment_snapshot` SET `laysen_file`='" . mysql_real_escape_string($snap) . "' WHERE `comment_id`='" . $cid . "' AND `laysen_file`=''")) {
				$comment_updated++;
			}
		}
	}

	$GLOBALS['__MO_TKK1_AUTHOR_SNAP_CACHE'] = array();
	$GLOBALS['__MO_TKK1_SIGNER_SNAP_CACHE'] = array();
	return array('ok' => true, 'tkk1_updated' => $tkk1_updated, 'comment_updated' => $comment_updated, 'error' => '');
}

function mo_tkk1_snapshot_stats() {
	$res = array(
		'schema_ready' => false,
		'tkk1_total' => 0, 'tkk1_locked' => 0, 'tkk1_pending' => 0,
		'comment_total' => 0, 'comment_locked' => 0, 'comment_pending' => 0,
		'error' => '',
	);
	if (!mo_tkk1_ensure_snapshot_schema('all')) {
		$res['error'] = (string)($GLOBALS['__MO_TKK1_SNAP_ERR'] ?? '');
		return $res;
	}
	$res['schema_ready'] = true;

	$tkk1_tbl = defined('TB_TKK1') ? TB_TKK1 : 'web_tkk1';
	$cmt_tbl  = defined('TB_TKK1_COMMENT') ? TB_TKK1_COMMENT : 'web_tkk1_comment';

	$q1 = @mysql_query("SELECT COUNT(*) AS total FROM `" . $tkk1_tbl . "`");
	if ($q1 && ($r1 = mysql_fetch_assoc($q1))) {
		$res['tkk1_total'] = intval($r1['total']);
	}
	$q1l = @mysql_query("SELECT COUNT(*) AS locked FROM `" . $tkk1_tbl . "` t INNER JOIN `web_tkk1_snapshot` s ON s.tkk1_id = t.id WHERE s.posted_name <> ''");
	if ($q1l && ($r1l = mysql_fetch_assoc($q1l))) {
		$res['tkk1_locked'] = intval($r1l['locked']);
	}
	$res['tkk1_pending'] = max(0, $res['tkk1_total'] - $res['tkk1_locked']);

	$q2 = @mysql_query("SELECT COUNT(*) AS total FROM `" . $cmt_tbl . "`");
	if ($q2 && ($r2 = mysql_fetch_assoc($q2))) {
		$res['comment_total'] = intval($r2['total']);
	}
	$q2l = @mysql_query("SELECT COUNT(*) AS locked FROM `" . $cmt_tbl . "` c INNER JOIN `web_tkk1_comment_snapshot` s ON s.comment_id = c.id WHERE s.signer_name <> ''");
	if ($q2l && ($r2l = mysql_fetch_assoc($q2l))) {
		$res['comment_locked'] = intval($r2l['locked']);
	}
	$res['comment_pending'] = max(0, $res['comment_total'] - $res['comment_locked']);

	return $res;
}

function mo_tkk1_author_info($tkk1_row, $user_row = null) {
	$tkk1_row = is_array($tkk1_row) ? $tkk1_row : array();
	$user_row = is_array($user_row) ? $user_row : array();

	$snapRow = null;
	if (isset($tkk1_row['posted_name']) && $tkk1_row['posted_name'] !== '') {
		$snapRow = $tkk1_row;
	} elseif (!empty($tkk1_row['id'])) {
		$tid = intval($tkk1_row['id']);
		if ($tid > 0) {
			if (!isset($GLOBALS['__MO_TKK1_AUTHOR_SNAP_CACHE']) || !is_array($GLOBALS['__MO_TKK1_AUTHOR_SNAP_CACHE'])) {
				$GLOBALS['__MO_TKK1_AUTHOR_SNAP_CACHE'] = array();
			}
			if (!array_key_exists($tid, $GLOBALS['__MO_TKK1_AUTHOR_SNAP_CACHE'])) {
				$cached = false;
				$link = isset($GLOBALS['__MYSQL_LAST_LINK']) && $GLOBALS['__MYSQL_LAST_LINK'] instanceof mysqli
					? $GLOBALS['__MYSQL_LAST_LINK']
					: (function_exists('__mysql_ensure_link') ? __mysql_ensure_link() : null);
				if ($link) {
					$qr = @mysql_query("SELECT posted_name, posted_posit, posted_school, posted_work, posted_level, posted_laysen FROM `web_tkk1_snapshot` WHERE tkk1_id='" . $tid . "' LIMIT 1");
					if ($qr) {
						$cached = mysql_fetch_assoc($qr);
					}
				}
				$GLOBALS['__MO_TKK1_AUTHOR_SNAP_CACHE'][$tid] = is_array($cached) ? $cached : false;
			}
			if (is_array($GLOBALS['__MO_TKK1_AUTHOR_SNAP_CACHE'][$tid])) {
				$snapRow = $GLOBALS['__MO_TKK1_AUTHOR_SNAP_CACHE'][$tid];
			}
		}
	}

	$hasSnap = (is_array($snapRow) && isset($snapRow['posted_name']) && $snapRow['posted_name'] !== '');
	if ($hasSnap) {
		$name   = (string)$snapRow['posted_name'];
		$posit  = isset($snapRow['posted_posit']) ? (string)$snapRow['posted_posit'] : '';
		$school = isset($snapRow['posted_school']) ? (string)$snapRow['posted_school'] : '';
		$work   = isset($snapRow['posted_work']) ? (string)$snapRow['posted_work'] : '';
		$level  = isset($snapRow['posted_level']) ? (string)$snapRow['posted_level'] : '';
	} else {
		$name   = isset($user_row['category_name']) ? (string)$user_row['category_name'] : '';
		$posit  = mo_format_user_posit($user_row);
		$school = isset($user_row['school']) ? (string)$user_row['school'] : '';
		$work   = isset($user_row['work']) ? (string)$user_row['work'] : '';
		$level  = isset($user_row['level']) ? (string)$user_row['level'] : '';
	}

	if (is_array($snapRow) && isset($snapRow['posted_laysen']) && $snapRow['posted_laysen'] !== '') {
		$laysen = (string)$snapRow['posted_laysen'];
	} elseif (isset($tkk1_row['posted_laysen']) && $tkk1_row['posted_laysen'] !== '') {
		$laysen = (string)$tkk1_row['posted_laysen'];
	} else {
		$laysen = isset($tkk1_row['laysen']) ? (string)$tkk1_row['laysen'] : '';
	}
	return array(
		'name' => $name, 'posit' => $posit, 'school' => $school,
		'work' => $work, 'level' => $level, 'laysen' => $laysen,
	);
}

function mo_tkk1_signer_info($comment_row, $user_row = null) {
	$comment_row = is_array($comment_row) ? $comment_row : array();
	$user_row    = is_array($user_row) ? $user_row : array();

	$snapRow = null;
	if (isset($comment_row['signer_name']) && $comment_row['signer_name'] !== '') {
		$snapRow = $comment_row;
	} elseif (!empty($comment_row['id'])) {
		$cid = intval($comment_row['id']);
		if ($cid > 0) {
			if (!isset($GLOBALS['__MO_TKK1_SIGNER_SNAP_CACHE']) || !is_array($GLOBALS['__MO_TKK1_SIGNER_SNAP_CACHE'])) {
				$GLOBALS['__MO_TKK1_SIGNER_SNAP_CACHE'] = array();
			}
			if (!array_key_exists($cid, $GLOBALS['__MO_TKK1_SIGNER_SNAP_CACHE'])) {
				$cached = false;
				$link = isset($GLOBALS['__MYSQL_LAST_LINK']) && $GLOBALS['__MYSQL_LAST_LINK'] instanceof mysqli
					? $GLOBALS['__MYSQL_LAST_LINK']
					: (function_exists('__mysql_ensure_link') ? __mysql_ensure_link() : null);
				if ($link) {
					$qr = @mysql_query("SELECT signer_name, signer_posit, signer_school, signer_working, laysen_file FROM `web_tkk1_comment_snapshot` WHERE comment_id='" . $cid . "' LIMIT 1");
					if ($qr) {
						$cached = mysql_fetch_assoc($qr);
					}
				}
				$GLOBALS['__MO_TKK1_SIGNER_SNAP_CACHE'][$cid] = is_array($cached) ? $cached : false;
			}
			if (is_array($GLOBALS['__MO_TKK1_SIGNER_SNAP_CACHE'][$cid])) {
				$snapRow = $GLOBALS['__MO_TKK1_SIGNER_SNAP_CACHE'][$cid];
			}
		}
	}

	$hasSnap = (is_array($snapRow) && isset($snapRow['signer_name']) && $snapRow['signer_name'] !== '');
	if ($hasSnap) {
		$name    = (string)$snapRow['signer_name'];
		$posit   = isset($snapRow['signer_posit']) ? (string)$snapRow['signer_posit'] : '';
		$school  = isset($snapRow['signer_school']) ? (string)$snapRow['signer_school'] : '';
		$working = isset($snapRow['signer_working']) ? (string)$snapRow['signer_working'] : '';
	} else {
		$name    = isset($user_row['category_name']) ? (string)$user_row['category_name'] : '';
		$posit   = mo_format_user_posit($user_row);
		$school  = isset($user_row['school']) ? (string)$user_row['school'] : '';
		$working = isset($user_row['working']) ? (string)$user_row['working'] : '';
	}

	if (is_array($snapRow) && isset($snapRow['laysen_file']) && $snapRow['laysen_file'] !== '') {
		$laysen = (string)$snapRow['laysen_file'];
	} elseif (isset($comment_row['laysen_file']) && $comment_row['laysen_file'] !== '') {
		$laysen = (string)$comment_row['laysen_file'];
	} else {
		$raw = trim((string)(isset($comment_row['laysen1']) ? $comment_row['laysen1'] : ''));
		if ($raw !== '' && !preg_match('/\.(jpg|jpeg|png|gif)$/i', $raw)) {
			$laysen = $raw . '.jpg';
		} else {
			$laysen = $raw;
		}
	}
	return array(
		'name' => $name, 'posit' => $posit, 'school' => $school,
		'working' => $working, 'laysen' => $laysen,
	);
}

// ===== approval Snapshot (ชื่อ ตำแหน่ง สังกัด ผู้ร่วมเดินทาง และลายเซ็น ณ เวลาบันทึก/ลงนาม) =====
$GLOBALS['__MO_APPROVAL_SNAP_ERR'] = '';
$GLOBALS['__MO_APPROVAL_REQ_SNAP_CACHE'] = array();
$GLOBALS['__MO_APPROVAL_SIGNER_SNAP_CACHE'] = array();

function mo_approval_ensure_snapshot_schema($table_kind = 'all') {
	static $ready = array();
	$kinds = ($table_kind === 'all') ? array('approval', 'comment') : array((string)$table_kind);
	$need = array();
	foreach ($kinds as $k) {
		if (empty($ready[$k])) $need[] = $k;
	}
	if (empty($need)) return true;

	$link = mo_tkk1_snap_db_connect();
	if (!$link) {
		$GLOBALS['__MO_APPROVAL_SNAP_ERR'] = (string)($GLOBALS['__MO_TKK1_SNAP_ERR'] ?? 'Cannot connect to MySQL');
		return false;
	}

	$ddl = array(
		'approval' => "CREATE TABLE IF NOT EXISTS `web_approval_snapshot` (
			`approval_id` INT(11) NOT NULL PRIMARY KEY,
			`cat_id` INT(11) NOT NULL DEFAULT 0,
			`requester_name` VARCHAR(255) NOT NULL DEFAULT '',
			`requester_posit` VARCHAR(255) NOT NULL DEFAULT '',
			`requester_school` VARCHAR(255) NOT NULL DEFAULT '',
			`requester_work` VARCHAR(20) NOT NULL DEFAULT '',
			`requester_level` VARCHAR(20) NOT NULL DEFAULT '',
			`requester_working` VARCHAR(50) NOT NULL DEFAULT '',
			`requester_laysen` VARCHAR(120) NOT NULL DEFAULT '',
			`person_names` TEXT NOT NULL,
			`created_at` INT(11) NOT NULL DEFAULT 0,
			KEY `idx_cat_id` (`cat_id`)
		) ENGINE=MyISAM DEFAULT CHARSET=utf8",
		'comment' => "CREATE TABLE IF NOT EXISTS `web_approval_comment_snapshot` (
			`comment_id` INT(11) NOT NULL PRIMARY KEY,
			`approval_id` INT(11) NOT NULL DEFAULT 0,
			`signer_id` INT(11) NOT NULL DEFAULT 0,
			`signer_name` VARCHAR(255) NOT NULL DEFAULT '',
			`signer_posit` VARCHAR(255) NOT NULL DEFAULT '',
			`signer_school` VARCHAR(255) NOT NULL DEFAULT '',
			`signer_work` VARCHAR(20) NOT NULL DEFAULT '',
			`signer_level` VARCHAR(20) NOT NULL DEFAULT '',
			`signer_working` VARCHAR(50) NOT NULL DEFAULT '',
			`laysen_file` VARCHAR(120) NOT NULL DEFAULT '',
			`created_at` INT(11) NOT NULL DEFAULT 0,
			KEY `idx_approval_id` (`approval_id`),
			KEY `idx_signer_id` (`signer_id`)
		) ENGINE=MyISAM DEFAULT CHARSET=utf8",
	);

	foreach ($need as $k) {
		if (!isset($ddl[$k])) continue;
		if (!@mysql_query($ddl[$k])) {
			$GLOBALS['__MO_APPROVAL_SNAP_ERR'] = mysql_errno() . ': ' . mysql_error();
			return false;
		}
		$ready[$k] = true;
	}
	$GLOBALS['__MO_APPROVAL_SNAP_ERR'] = '';
	return true;
}

function mo_approval_resolve_person_names($person_csv, $users_map = null) {
	$parts = explode(',', (string)$person_csv);
	$ids = array();
	foreach ($parts as $p) {
		$pid = intval(preg_replace('/[^0-9]/', '', trim($p)));
		if ($pid > 0) {
			$ids[$pid] = $pid;
		}
	}
	if (empty($ids)) return '';
	$ids = array_values($ids);
	sort($ids, SORT_NUMERIC);

	$names = array();
	if (is_array($users_map)) {
		foreach ($ids as $pid) {
			$key = (string)$pid;
			if (isset($users_map[$key]['category_name'])) {
				$n = trim((string)$users_map[$key]['category_name']);
				if ($n !== '') $names[] = $n;
			}
		}
		return implode(' ', $names);
	}

	$user_tbl = defined('TB_user') ? TB_user : 'web_user';
	$ru = @mysql_query("SELECT id, category_name FROM `" . $user_tbl . "` WHERE id IN (" . implode(',', $ids) . ") ORDER BY id");
	if ($ru) {
		while ($r = mysql_fetch_assoc($ru)) {
			$n = trim((string)($r['category_name'] ?? ''));
			if ($n !== '') $names[] = $n;
		}
	}
	return implode(' ', $names);
}

function mo_approval_save_requester_snapshot($approval_id, $cat_id = 0, $person_csv = null, $fallback_name = '', $overwrite = true) {
	$aid = intval($approval_id);
	if ($aid <= 0) return false;
	if (!mo_approval_ensure_snapshot_schema('approval')) return false;

	$app_tbl  = defined('TB_APPROVAL') ? TB_APPROVAL : 'web_approval';
	$user_tbl = defined('TB_user') ? TB_user : 'web_user';
	$uid = intval(preg_replace('/[^0-9]/', '', (string)$cat_id));

	if ($uid <= 0 || $person_csv === null || trim((string)$fallback_name) === '') {
		$ra = @mysql_query("SELECT cat, name, person FROM `" . $app_tbl . "` WHERE id='" . $aid . "' LIMIT 1");
		if ($ra && ($ar = mysql_fetch_assoc($ra))) {
			if ($uid <= 0) {
				$uid = intval(preg_replace('/[^0-9]/', '', (string)($ar['cat'] ?? '')));
			}
			if ($person_csv === null) {
				$person_csv = (string)($ar['person'] ?? '');
			}
			if (trim((string)$fallback_name) === '') {
				$fallback_name = (string)($ar['name'] ?? '');
			}
		}
	}

	$u = false;
	if ($uid > 0) {
		$res = @mysql_query("SELECT id, category_name, posit, school, work, level, working FROM `" . $user_tbl . "` WHERE id='" . $uid . "' LIMIT 1");
		$u = $res ? mysql_fetch_assoc($res) : false;
	}

	$snap = ($uid > 0) ? mo_tkk1_snapshot_signature($uid) : '';
	$person_names = mo_approval_resolve_person_names((string)($person_csv ?? ''));
	$req_name = ($u && trim((string)($u['category_name'] ?? '')) !== '')
		? (string)$u['category_name']
		: trim((string)$fallback_name);

	if ($req_name === '' && $snap === '' && $person_names === '') return false;

	$verb = $overwrite ? 'REPLACE' : 'INSERT IGNORE';
	$sql = $verb . " INTO `web_approval_snapshot` (`approval_id`, `cat_id`, `requester_name`, `requester_posit`, `requester_school`, `requester_work`, `requester_level`, `requester_working`, `requester_laysen`, `person_names`, `created_at`) VALUES ('" . $aid . "', '" . $uid . "', '" . mysql_real_escape_string($req_name) . "', '" . mysql_real_escape_string((string)($u['posit'] ?? '')) . "', '" . mysql_real_escape_string((string)($u['school'] ?? '')) . "', '" . mysql_real_escape_string((string)($u['work'] ?? '')) . "', '" . mysql_real_escape_string((string)($u['level'] ?? '')) . "', '" . mysql_real_escape_string((string)($u['working'] ?? '')) . "', '" . mysql_real_escape_string($snap) . "', '" . mysql_real_escape_string($person_names) . "', '" . time() . "')";
	if (!@mysql_query($sql)) {
		$GLOBALS['__MO_APPROVAL_SNAP_ERR'] = mysql_errno() . ': ' . mysql_error();
		return false;
	}
	unset($GLOBALS['__MO_APPROVAL_REQ_SNAP_CACHE'][$aid]);
	return true;
}

function mo_approval_save_signer_snapshot($comment_id, $approval_id = 0, $signer_id = 0, $overwrite = false) {
	$cid = intval($comment_id);
	$aid = intval($approval_id);
	$uid = intval(preg_replace('/[^0-9]/', '', (string)$signer_id));
	if ($cid <= 0 || $uid <= 0) return false;
	if (!mo_approval_ensure_snapshot_schema('comment')) return false;

	$user_tbl = defined('TB_user') ? TB_user : 'web_user';
	$cmt_tbl  = defined('TB_APPROVAL_COMMENT') ? TB_APPROVAL_COMMENT : 'web_approval_comment';
	if ($aid <= 0) {
		$rc = @mysql_query("SELECT approval_id FROM `" . $cmt_tbl . "` WHERE id='" . $cid . "' LIMIT 1");
		if ($rc && ($cr = mysql_fetch_assoc($rc))) {
			$aid = intval($cr['approval_id']);
		}
	}

	$res = @mysql_query("SELECT id, category_name, posit, school, work, level, working FROM `" . $user_tbl . "` WHERE id='" . $uid . "' LIMIT 1");
	$u = $res ? mysql_fetch_assoc($res) : false;
	if (!$u) return false;

	$snap = mo_tkk1_snapshot_signature($uid);
	$verb = $overwrite ? 'REPLACE' : 'INSERT IGNORE';
	$sql = $verb . " INTO `web_approval_comment_snapshot` (`comment_id`, `approval_id`, `signer_id`, `signer_name`, `signer_posit`, `signer_school`, `signer_work`, `signer_level`, `signer_working`, `laysen_file`, `created_at`) VALUES ('" . $cid . "', '" . $aid . "', '" . $uid . "', '" . mysql_real_escape_string((string)($u['category_name'] ?? '')) . "', '" . mysql_real_escape_string((string)($u['posit'] ?? '')) . "', '" . mysql_real_escape_string((string)($u['school'] ?? '')) . "', '" . mysql_real_escape_string((string)($u['work'] ?? '')) . "', '" . mysql_real_escape_string((string)($u['level'] ?? '')) . "', '" . mysql_real_escape_string((string)($u['working'] ?? '')) . "', '" . mysql_real_escape_string($snap) . "', '" . time() . "')";
	if (!@mysql_query($sql)) {
		$GLOBALS['__MO_APPROVAL_SNAP_ERR'] = mysql_errno() . ': ' . mysql_error();
		return false;
	}
	unset($GLOBALS['__MO_APPROVAL_SIGNER_SNAP_CACHE'][$cid]);
	return true;
}

function mo_approval_backfill_user_snapshots($user_id) {
	$uid = intval($user_id);
	if ($uid <= 0) return false;
	if (!mo_approval_ensure_snapshot_schema('all')) return false;

	$user_tbl = defined('TB_user') ? TB_user : 'web_user';
	$app_tbl  = defined('TB_APPROVAL') ? TB_APPROVAL : 'web_approval';
	$cmt_tbl  = defined('TB_APPROVAL_COMMENT') ? TB_APPROVAL_COMMENT : 'web_approval_comment';

	$res = @mysql_query("SELECT id, category_name, posit, school, work, level, working FROM `" . $user_tbl . "` WHERE id='" . $uid . "' LIMIT 1");
	$u = $res ? mysql_fetch_assoc($res) : false;
	if (!$u) return false;

	$snap = mo_tkk1_snapshot_signature($uid);

	$ra = @mysql_query("SELECT a.id, a.cat, a.name, a.person FROM `" . $app_tbl . "` a LEFT JOIN `web_approval_snapshot` s ON s.approval_id = a.id WHERE s.approval_id IS NULL AND (a.cat='" . $uid . "' OR a.person LIKE '%," . $uid . ",%')");
	if ($ra) {
		while ($ar = mysql_fetch_assoc($ra)) {
			mo_approval_save_requester_snapshot($ar['id'], $ar['cat'], $ar['person'], $ar['name'], false);
		}
	}
	if ($snap !== '') {
		@mysql_query("UPDATE `web_approval_snapshot` SET `requester_laysen`='" . mysql_real_escape_string($snap) . "' WHERE `cat_id`='" . $uid . "' AND `requester_laysen`=''");
	}

	$e_name    = mysql_real_escape_string((string)($u['category_name'] ?? ''));
	$e_posit   = mysql_real_escape_string((string)($u['posit'] ?? ''));
	$e_school  = mysql_real_escape_string((string)($u['school'] ?? ''));
	$e_work    = mysql_real_escape_string((string)($u['work'] ?? ''));
	$e_level   = mysql_real_escape_string((string)($u['level'] ?? ''));
	$e_working = mysql_real_escape_string((string)($u['working'] ?? ''));
	$e_snap    = mysql_real_escape_string($snap);
	$now       = time();

	@mysql_query("INSERT IGNORE INTO `web_approval_comment_snapshot` (`comment_id`, `approval_id`, `signer_id`, `signer_name`, `signer_posit`, `signer_school`, `signer_work`, `signer_level`, `signer_working`, `laysen_file`, `created_at`) SELECT id, approval_id, '" . $uid . "', '" . $e_name . "', '" . $e_posit . "', '" . $e_school . "', '" . $e_work . "', '" . $e_level . "', '" . $e_working . "', '" . $e_snap . "', '" . $now . "' FROM `" . $cmt_tbl . "` WHERE (laysen1='" . $uid . "' OR laysen1='" . $uid . ".jpg')");
	if ($snap !== '') {
		@mysql_query("UPDATE `web_approval_comment_snapshot` SET `laysen_file`='" . $e_snap . "' WHERE `signer_id`='" . $uid . "' AND `laysen_file`=''");
	}
	$GLOBALS['__MO_APPROVAL_REQ_SNAP_CACHE'] = array();
	$GLOBALS['__MO_APPROVAL_SIGNER_SNAP_CACHE'] = array();
	return true;
}

function mo_approval_backfill_snapshots() {
	if (!mo_approval_ensure_snapshot_schema('all')) {
		return array(
			'ok' => false,
			'approval_updated' => 0,
			'comment_updated' => 0,
			'error' => (string)($GLOBALS['__MO_APPROVAL_SNAP_ERR'] ?? ''),
		);
	}

	$user_tbl = defined('TB_user') ? TB_user : 'web_user';
	$app_tbl  = defined('TB_APPROVAL') ? TB_APPROVAL : 'web_approval';
	$cmt_tbl  = defined('TB_APPROVAL_COMMENT') ? TB_APPROVAL_COMMENT : 'web_approval_comment';

	$users = array();
	$snaps = array();
	$ru = @mysql_query("SELECT id, category_name, posit, school, work, level, working FROM `" . $user_tbl . "`");
	if (!$ru) {
		return array(
			'ok' => false,
			'approval_updated' => 0,
			'comment_updated' => 0,
			'error' => mysql_errno() . ': ' . mysql_error(),
		);
	}
	while ($u = mysql_fetch_assoc($ru)) {
		$uid = (string)intval($u['id']);
		$users[$uid] = $u;
		$snaps[$uid] = mo_tkk1_snapshot_signature($uid);
	}

	$now = time();
	$approval_updated = 0;
	$ra = @mysql_query("SELECT a.id, a.cat, a.name, a.person, s.approval_id AS has_snap, IFNULL(s.requester_laysen, '') AS snap_laysen FROM `" . $app_tbl . "` a LEFT JOIN `web_approval_snapshot` s ON s.approval_id = a.id WHERE s.approval_id IS NULL OR s.requester_laysen = ''");
	if (!$ra) {
		return array(
			'ok' => false,
			'approval_updated' => 0,
			'comment_updated' => 0,
			'error' => mysql_errno() . ': ' . mysql_error(),
		);
	}
	while ($row = mysql_fetch_assoc($ra)) {
		$aid = intval($row['id']);
		if ($aid <= 0) continue;
		$uid = (string)intval(preg_replace('/[^0-9]/', '', (string)$row['cat']));
		$u = ($uid !== '0' && isset($users[$uid])) ? $users[$uid] : null;
		$snap = ($uid !== '0') ? (isset($snaps[$uid]) ? $snaps[$uid] : mo_tkk1_snapshot_signature($uid)) : '';
		if ($row['has_snap'] === null) {
			$req_name = ($u && trim((string)($u['category_name'] ?? '')) !== '')
				? (string)$u['category_name']
				: trim((string)($row['name'] ?? ''));
			$person_names = mo_approval_resolve_person_names((string)($row['person'] ?? ''), $users);
			if ($req_name === '' && $snap === '' && $person_names === '') continue;
			$sql = "INSERT IGNORE INTO `web_approval_snapshot` (`approval_id`, `cat_id`, `requester_name`, `requester_posit`, `requester_school`, `requester_work`, `requester_level`, `requester_working`, `requester_laysen`, `person_names`, `created_at`) VALUES ('" . $aid . "', '" . intval($uid) . "', '" . mysql_real_escape_string($req_name) . "', '" . mysql_real_escape_string((string)($u['posit'] ?? '')) . "', '" . mysql_real_escape_string((string)($u['school'] ?? '')) . "', '" . mysql_real_escape_string((string)($u['work'] ?? '')) . "', '" . mysql_real_escape_string((string)($u['level'] ?? '')) . "', '" . mysql_real_escape_string((string)($u['working'] ?? '')) . "', '" . mysql_real_escape_string($snap) . "', '" . mysql_real_escape_string($person_names) . "', '" . $now . "')";
			if (@mysql_query($sql)) $approval_updated++;
		} elseif ((string)$row['snap_laysen'] === '' && $snap !== '') {
			if (@mysql_query("UPDATE `web_approval_snapshot` SET `requester_laysen`='" . mysql_real_escape_string($snap) . "' WHERE `approval_id`='" . $aid . "' AND `requester_laysen`=''")) {
				$approval_updated++;
			}
		}
	}

	$comment_updated = 0;
	$rc = @mysql_query("SELECT c.id, c.approval_id, c.laysen1, s.comment_id AS has_snap, IFNULL(s.laysen_file, '') AS snap_laysen FROM `" . $cmt_tbl . "` c LEFT JOIN `web_approval_comment_snapshot` s ON s.comment_id = c.id WHERE s.comment_id IS NULL OR s.laysen_file = ''");
	if (!$rc) {
		return array(
			'ok' => false,
			'approval_updated' => $approval_updated,
			'comment_updated' => 0,
			'error' => mysql_errno() . ': ' . mysql_error(),
		);
	}
	while ($row = mysql_fetch_assoc($rc)) {
		$cid = intval($row['id']);
		$aid = intval($row['approval_id']);
		$uid = (string)intval(preg_replace('/[^0-9]/', '', (string)$row['laysen1']));
		if ($cid <= 0 || $uid === '0') continue;
		$u = isset($users[$uid]) ? $users[$uid] : null;
		$snap = isset($snaps[$uid]) ? $snaps[$uid] : mo_tkk1_snapshot_signature($uid);
		if ($row['has_snap'] === null) {
			if ($u === null && $snap === '') continue;
			$sql = "INSERT IGNORE INTO `web_approval_comment_snapshot` (`comment_id`, `approval_id`, `signer_id`, `signer_name`, `signer_posit`, `signer_school`, `signer_work`, `signer_level`, `signer_working`, `laysen_file`, `created_at`) VALUES ('" . $cid . "', '" . $aid . "', '" . intval($uid) . "', '" . mysql_real_escape_string((string)($u['category_name'] ?? '')) . "', '" . mysql_real_escape_string((string)($u['posit'] ?? '')) . "', '" . mysql_real_escape_string((string)($u['school'] ?? '')) . "', '" . mysql_real_escape_string((string)($u['work'] ?? '')) . "', '" . mysql_real_escape_string((string)($u['level'] ?? '')) . "', '" . mysql_real_escape_string((string)($u['working'] ?? '')) . "', '" . mysql_real_escape_string($snap) . "', '" . $now . "')";
			if (@mysql_query($sql)) $comment_updated++;
		} elseif ((string)$row['snap_laysen'] === '' && $snap !== '') {
			if (@mysql_query("UPDATE `web_approval_comment_snapshot` SET `laysen_file`='" . mysql_real_escape_string($snap) . "' WHERE `comment_id`='" . $cid . "' AND `laysen_file`=''")) {
				$comment_updated++;
			}
		}
	}

	$GLOBALS['__MO_APPROVAL_REQ_SNAP_CACHE'] = array();
	$GLOBALS['__MO_APPROVAL_SIGNER_SNAP_CACHE'] = array();
	return array('ok' => true, 'approval_updated' => $approval_updated, 'comment_updated' => $comment_updated, 'error' => '');
}

function mo_approval_snapshot_stats() {
	$res = array(
		'schema_ready' => false,
		'approval_total' => 0, 'approval_locked' => 0, 'approval_pending' => 0,
		'comment_total' => 0, 'comment_locked' => 0, 'comment_pending' => 0,
		'error' => '',
	);
	if (!mo_approval_ensure_snapshot_schema('all')) {
		$res['error'] = (string)($GLOBALS['__MO_APPROVAL_SNAP_ERR'] ?? '');
		return $res;
	}
	$res['schema_ready'] = true;

	$app_tbl = defined('TB_APPROVAL') ? TB_APPROVAL : 'web_approval';
	$cmt_tbl = defined('TB_APPROVAL_COMMENT') ? TB_APPROVAL_COMMENT : 'web_approval_comment';

	$q1 = @mysql_query("SELECT COUNT(*) AS total FROM `" . $app_tbl . "`");
	if ($q1 && ($r1 = mysql_fetch_assoc($q1))) {
		$res['approval_total'] = intval($r1['total']);
	}
	$q1l = @mysql_query("SELECT COUNT(*) AS locked FROM `" . $app_tbl . "` a INNER JOIN `web_approval_snapshot` s ON s.approval_id = a.id WHERE s.requester_name <> ''");
	if ($q1l && ($r1l = mysql_fetch_assoc($q1l))) {
		$res['approval_locked'] = intval($r1l['locked']);
	}
	$res['approval_pending'] = max(0, $res['approval_total'] - $res['approval_locked']);

	$q2 = @mysql_query("SELECT COUNT(*) AS total FROM `" . $cmt_tbl . "`");
	if ($q2 && ($r2 = mysql_fetch_assoc($q2))) {
		$res['comment_total'] = intval($r2['total']);
	}
	$q2l = @mysql_query("SELECT COUNT(*) AS locked FROM `" . $cmt_tbl . "` c INNER JOIN `web_approval_comment_snapshot` s ON s.comment_id = c.id WHERE s.signer_name <> ''");
	if ($q2l && ($r2l = mysql_fetch_assoc($q2l))) {
		$res['comment_locked'] = intval($r2l['locked']);
	}
	$res['comment_pending'] = max(0, $res['comment_total'] - $res['comment_locked']);

	return $res;
}

function mo_approval_requester_info($approval_row, $user_row = null) {
	$approval_row = is_array($approval_row) ? $approval_row : array();
	$user_row     = is_array($user_row) ? $user_row : array();

	$snapRow = null;
	if (isset($approval_row['requester_name']) && $approval_row['requester_name'] !== '') {
		$snapRow = $approval_row;
	} elseif (!empty($approval_row['id'])) {
		$aid = intval($approval_row['id']);
		if ($aid > 0) {
			if (!isset($GLOBALS['__MO_APPROVAL_REQ_SNAP_CACHE']) || !is_array($GLOBALS['__MO_APPROVAL_REQ_SNAP_CACHE'])) {
				$GLOBALS['__MO_APPROVAL_REQ_SNAP_CACHE'] = array();
			}
			if (!array_key_exists($aid, $GLOBALS['__MO_APPROVAL_REQ_SNAP_CACHE'])) {
				$cached = false;
				$link = isset($GLOBALS['__MYSQL_LAST_LINK']) && $GLOBALS['__MYSQL_LAST_LINK'] instanceof mysqli
					? $GLOBALS['__MYSQL_LAST_LINK']
					: (function_exists('__mysql_ensure_link') ? __mysql_ensure_link() : null);
				if ($link) {
					$qr = @mysql_query("SELECT requester_name, requester_posit, requester_school, requester_work, requester_level, requester_working, requester_laysen, person_names FROM `web_approval_snapshot` WHERE approval_id='" . $aid . "' LIMIT 1");
					if ($qr) {
						$cached = mysql_fetch_assoc($qr);
					}
				}
				$GLOBALS['__MO_APPROVAL_REQ_SNAP_CACHE'][$aid] = is_array($cached) ? $cached : false;
			}
			if (is_array($GLOBALS['__MO_APPROVAL_REQ_SNAP_CACHE'][$aid])) {
				$snapRow = $GLOBALS['__MO_APPROVAL_REQ_SNAP_CACHE'][$aid];
			}
		}
	}

	$hasSnap = (is_array($snapRow) && isset($snapRow['requester_name']) && $snapRow['requester_name'] !== '');
	if ($hasSnap) {
		$name         = (string)$snapRow['requester_name'];
		$posit        = isset($snapRow['requester_posit']) ? (string)$snapRow['requester_posit'] : '';
		$school       = isset($snapRow['requester_school']) ? (string)$snapRow['requester_school'] : '';
		$work         = isset($snapRow['requester_work']) ? (string)$snapRow['requester_work'] : '';
		$level        = isset($snapRow['requester_level']) ? (string)$snapRow['requester_level'] : '';
		$working      = isset($snapRow['requester_working']) ? (string)$snapRow['requester_working'] : '';
		$person_names = isset($snapRow['person_names']) ? (string)$snapRow['person_names'] : '';
	} else {
		$raw_app_name = isset($approval_row['name']) ? (string)$approval_row['name'] : '';
		$name         = trim($raw_app_name) !== ''
			? $raw_app_name
			: (isset($user_row['category_name']) ? (string)$user_row['category_name'] : '');
		$posit        = isset($user_row['posit']) ? (string)$user_row['posit'] : '';
		$school       = isset($user_row['school']) ? (string)$user_row['school'] : '';
		$work         = isset($user_row['work']) ? (string)$user_row['work'] : '';
		$level        = isset($user_row['level']) ? (string)$user_row['level'] : '';
		$working      = isset($user_row['working']) ? (string)$user_row['working'] : '';
		$person_names = null;
	}

	if (is_array($snapRow) && isset($snapRow['requester_laysen']) && $snapRow['requester_laysen'] !== '') {
		$laysen = (string)$snapRow['requester_laysen'];
	} elseif (isset($approval_row['requester_laysen']) && $approval_row['requester_laysen'] !== '') {
		$laysen = (string)$approval_row['requester_laysen'];
	} else {
		$raw_cat = trim((string)(isset($approval_row['cat']) ? $approval_row['cat'] : ''));
		if ($raw_cat !== '' && !preg_match('/\.(jpg|jpeg|png|gif)$/i', $raw_cat)) {
			$laysen = $raw_cat . '.jpg';
		} else {
			$laysen = $raw_cat;
		}
	}

	return array(
		'name' => $name,
		'posit' => $posit,
		'school' => $school,
		'work' => $work,
		'level' => $level,
		'working' => $working,
		'laysen' => $laysen,
		'person_names' => $person_names,
		'has_snap' => $hasSnap,
	);
}

function mo_approval_signer_info($comment_row, $user_row = null) {
	$comment_row = is_array($comment_row) ? $comment_row : array();
	$user_row    = is_array($user_row) ? $user_row : array();

	$snapRow = null;
	if (isset($comment_row['signer_name']) && $comment_row['signer_name'] !== '') {
		$snapRow = $comment_row;
	} elseif (!empty($comment_row['id'])) {
		$cid = intval($comment_row['id']);
		if ($cid > 0) {
			if (!isset($GLOBALS['__MO_APPROVAL_SIGNER_SNAP_CACHE']) || !is_array($GLOBALS['__MO_APPROVAL_SIGNER_SNAP_CACHE'])) {
				$GLOBALS['__MO_APPROVAL_SIGNER_SNAP_CACHE'] = array();
			}
			if (!array_key_exists($cid, $GLOBALS['__MO_APPROVAL_SIGNER_SNAP_CACHE'])) {
				$cached = false;
				$link = isset($GLOBALS['__MYSQL_LAST_LINK']) && $GLOBALS['__MYSQL_LAST_LINK'] instanceof mysqli
					? $GLOBALS['__MYSQL_LAST_LINK']
					: (function_exists('__mysql_ensure_link') ? __mysql_ensure_link() : null);
				if ($link) {
					$qr = @mysql_query("SELECT signer_name, signer_posit, signer_school, signer_work, signer_level, signer_working, laysen_file FROM `web_approval_comment_snapshot` WHERE comment_id='" . $cid . "' LIMIT 1");
					if ($qr) {
						$cached = mysql_fetch_assoc($qr);
					}
				}
				$GLOBALS['__MO_APPROVAL_SIGNER_SNAP_CACHE'][$cid] = is_array($cached) ? $cached : false;
			}
			if (is_array($GLOBALS['__MO_APPROVAL_SIGNER_SNAP_CACHE'][$cid])) {
				$snapRow = $GLOBALS['__MO_APPROVAL_SIGNER_SNAP_CACHE'][$cid];
			}
		}
	}

	$hasSnap = (is_array($snapRow) && isset($snapRow['signer_name']) && $snapRow['signer_name'] !== '');
	if ($hasSnap) {
		$name    = (string)$snapRow['signer_name'];
		$posit   = isset($snapRow['signer_posit']) ? (string)$snapRow['signer_posit'] : '';
		$school  = isset($snapRow['signer_school']) ? (string)$snapRow['signer_school'] : '';
		$work    = isset($snapRow['signer_work']) ? (string)$snapRow['signer_work'] : '';
		$level   = isset($snapRow['signer_level']) ? (string)$snapRow['signer_level'] : '';
		$working = isset($snapRow['signer_working']) ? (string)$snapRow['signer_working'] : '';
	} else {
		$name    = isset($user_row['category_name']) ? (string)$user_row['category_name'] : '';
		$posit   = isset($user_row['posit']) ? (string)$user_row['posit'] : '';
		$school  = isset($user_row['school']) ? (string)$user_row['school'] : '';
		$work    = isset($user_row['work']) ? (string)$user_row['work'] : '';
		$level   = isset($user_row['level']) ? (string)$user_row['level'] : '';
		$working = isset($user_row['working']) ? (string)$user_row['working'] : '';
	}

	if (is_array($snapRow) && isset($snapRow['laysen_file']) && $snapRow['laysen_file'] !== '') {
		$laysen = (string)$snapRow['laysen_file'];
	} elseif (isset($comment_row['laysen_file']) && $comment_row['laysen_file'] !== '') {
		$laysen = (string)$comment_row['laysen_file'];
	} else {
		$raw = trim((string)(isset($comment_row['laysen1']) ? $comment_row['laysen1'] : ''));
		if ($raw !== '' && !preg_match('/\.(jpg|jpeg|png|gif)$/i', $raw)) {
			$laysen = $raw . '.jpg';
		} else {
			$laysen = $raw;
		}
	}

	return array(
		'name' => $name,
		'posit' => $posit,
		'school' => $school,
		'work' => $work,
		'level' => $level,
		'working' => $working,
		'laysen' => $laysen,
	);
}

// ===== Unified _comment Snapshot (สำหรับตาราง web_*_comment ทั้งระบบ) =====
$GLOBALS['__MO_CMT_SNAP_ERR'] = '';
$GLOBALS['__MO_CMT_SNAP_CACHE'] = array();
$GLOBALS['__MO_CMT_SNAP_PRELOADED'] = array();

function mo_comment_snapshot_registry() {
	return array(
		'web_car_comment' => array(
			'label' => 'จองรถ (car)',
			'parent_tbl' => defined('TB_CAR') ? strtolower(TB_CAR) : 'web_car',
			'parent_col' => 'car_id',
			'actor_col' => 'laysen1',
			'actor_type' => 'user',
			'has_laysen' => true,
		),
		'web_tkk2_comment' => array(
			'label' => 'หนังสือส่งเขต (tkk2)',
			'parent_tbl' => defined('TB_TKK2') ? strtolower(TB_TKK2) : 'web_tkk2',
			'parent_col' => 'tkk2_id',
			'actor_col' => 'laysen1',
			'actor_type' => 'user',
			'has_laysen' => true,
		),
		'web_tkk3_comment' => array(
			'label' => 'รับหนังสือภายใน (tkk3)',
			'parent_tbl' => defined('TB_TKK3') ? strtolower(TB_TKK3) : 'web_tkk3',
			'parent_col' => 'tkk3_id',
			'actor_col' => 'catno',
			'actor_type' => 'user',
			'has_laysen' => false,
		),
		'web_tkk4_comment' => array(
			'label' => 'รับหนังสือโรงเรียน (tkk4)',
			'parent_tbl' => defined('TB_TKK4') ? strtolower(TB_TKK4) : 'web_tkk4',
			'parent_col' => 'tkk4_id',
			'actor_col' => 'catno',
			'actor_type' => 'school',
			'has_laysen' => false,
		),
		'web_tkk6_comment' => array(
			'label' => 'ขออนุญาตลา (tkk6)',
			'parent_tbl' => defined('TB_TKK6') ? strtolower(TB_TKK6) : 'web_tkk6',
			'parent_col' => 'tkk6_id',
			'actor_col' => 'laysen1',
			'actor_type' => 'user',
			'has_laysen' => true,
		),
		'web_tkk7_comment' => array(
			'label' => 'รับหนังสือระหว่าง ร.ร. (tkk7)',
			'parent_tbl' => defined('TB_TKK7') ? strtolower(TB_TKK7) : 'web_tkk7',
			'parent_col' => 'tkk7_id',
			'actor_col' => 'catno',
			'actor_type' => 'school',
			'has_laysen' => false,
		),
		'web_tkk8_comment' => array(
			'label' => 'รับหนังสือเวียน ร.ร. (tkk8)',
			'parent_tbl' => defined('TB_TKK8') ? strtolower(TB_TKK8) : 'web_tkk8',
			'parent_col' => 'tkk8_id',
			'actor_col' => 'catno',
			'actor_type' => 'school',
			'has_laysen' => false,
		),
		'web_tkk9_comment' => array(
			'label' => 'รับหนังสือเวียนทั่วไป (tkk9)',
			'parent_tbl' => defined('TB_TKK9') ? strtolower(TB_TKK9) : 'web_tkk9',
			'parent_col' => 'tkk9_id',
			'actor_col' => 'catno',
			'actor_type' => 'user',
			'has_laysen' => false,
		),
		'web_tkknola_comment' => array(
			'label' => 'ขอยกเลิกลา (tkknola)',
			'parent_tbl' => defined('TB_TKKNOLA') ? strtolower(TB_TKKNOLA) : 'web_tkknola',
			'parent_col' => 'tkknola_id',
			'actor_col' => 'laysen1',
			'actor_type' => 'user',
			'has_laysen' => true,
		),
	);
}

function mo_comment_ensure_snapshot_schema() {
	static $ready = false;
	if ($ready) return true;

	$link = mo_tkk1_snap_db_connect();
	if (!$link) {
		$GLOBALS['__MO_CMT_SNAP_ERR'] = (string)($GLOBALS['__MO_TKK1_SNAP_ERR'] ?? 'Cannot connect to MySQL');
		return false;
	}

	$ddl = "CREATE TABLE IF NOT EXISTS `web_comment_snapshot` (
		`comment_table` VARCHAR(40) NOT NULL,
		`comment_id` INT(11) NOT NULL,
		`parent_id` INT(11) NOT NULL DEFAULT 0,
		`actor_type` VARCHAR(10) NOT NULL DEFAULT 'user',
		`actor_id` INT(11) NOT NULL DEFAULT 0,
		`actor_name` VARCHAR(255) NOT NULL DEFAULT '',
		`actor_posit` VARCHAR(255) NOT NULL DEFAULT '',
		`actor_school` VARCHAR(255) NOT NULL DEFAULT '',
		`actor_work` VARCHAR(20) NOT NULL DEFAULT '',
		`actor_level` VARCHAR(20) NOT NULL DEFAULT '',
		`actor_working` VARCHAR(50) NOT NULL DEFAULT '',
		`laysen_file` VARCHAR(120) NOT NULL DEFAULT '',
		`created_at` INT(11) NOT NULL DEFAULT 0,
		PRIMARY KEY (`comment_table`, `comment_id`),
		KEY `idx_tbl_parent` (`comment_table`, `parent_id`),
		KEY `idx_actor` (`actor_type`, `actor_id`)
	) ENGINE=MyISAM DEFAULT CHARSET=utf8";

	if (!@mysql_query($ddl)) {
		$GLOBALS['__MO_CMT_SNAP_ERR'] = mysql_errno() . ': ' . mysql_error();
		return false;
	}
	$ready = true;
	$GLOBALS['__MO_CMT_SNAP_ERR'] = '';
	return true;
}

function mo_comment_save_snapshot($comment_table, $comment_id, $parent_id = 0, $actor_id = 0, $overwrite = false) {
	$tbl = strtolower(trim((string)$comment_table));
	$cid = intval($comment_id);
	$reg = mo_comment_snapshot_registry();
	if (!isset($reg[$tbl]) || $cid <= 0) return false;
	if (!mo_comment_ensure_snapshot_schema()) return false;

	$cfg = $reg[$tbl];
	$pid = intval($parent_id);
	$aid = intval(preg_replace('/[^0-9]/', '', (string)$actor_id));

	if ($pid <= 0 || $aid <= 0) {
		$rq = @mysql_query("SELECT `" . $cfg['parent_col'] . "`, `" . $cfg['actor_col'] . "` FROM `" . $tbl . "` WHERE id='" . $cid . "' LIMIT 1");
		if ($rq && ($cr = mysql_fetch_assoc($rq))) {
			if ($pid <= 0) {
				$pid = intval($cr[$cfg['parent_col']] ?? 0);
			}
			if ($aid <= 0) {
				$aid = intval(preg_replace('/[^0-9]/', '', (string)($cr[$cfg['actor_col']] ?? '')));
			}
		}
	}
	if ($aid <= 0) return false;

	$actor_type = $cfg['actor_type'];
	$name = '';
	$posit = '';
	$school = '';
	$work = '';
	$level = '';
	$working = '';
	$snap = '';

	if ($actor_type === 'school') {
		$sch_tbl = defined('TB_usersch') ? TB_usersch : 'web_usersch';
		$rs = @mysql_query("SELECT id, name FROM `" . $sch_tbl . "` WHERE id='" . $aid . "' LIMIT 1");
		$s = $rs ? mysql_fetch_assoc($rs) : false;
		if (!$s || trim((string)($s['name'] ?? '')) === '') return false;
		$name = (string)$s['name'];
	} else {
		mo_user_ensure_group_head_mode_col();
		$user_tbl = defined('TB_user') ? TB_user : 'web_user';
		$ru = @mysql_query("SELECT * FROM `" . $user_tbl . "` WHERE id='" . $aid . "' LIMIT 1");
		$u = $ru ? mysql_fetch_assoc($ru) : false;
		if (!$u) return false;
		$name    = (string)($u['category_name'] ?? '');
		$posit   = mo_format_user_posit($u);
		$school  = (string)($u['school'] ?? '');
		$work    = (string)($u['work'] ?? '');
		$level   = (string)($u['level'] ?? '');
		$working = (string)($u['working'] ?? '');
		$snap    = !empty($cfg['has_laysen']) ? mo_tkk1_snapshot_signature($aid) : '';
	}

	$verb = $overwrite ? 'REPLACE' : 'INSERT IGNORE';
	$sql = $verb . " INTO `web_comment_snapshot` (`comment_table`, `comment_id`, `parent_id`, `actor_type`, `actor_id`, `actor_name`, `actor_posit`, `actor_school`, `actor_work`, `actor_level`, `actor_working`, `laysen_file`, `created_at`) VALUES ('" . mysql_real_escape_string($tbl) . "', '" . $cid . "', '" . $pid . "', '" . mysql_real_escape_string($actor_type) . "', '" . $aid . "', '" . mysql_real_escape_string($name) . "', '" . mysql_real_escape_string($posit) . "', '" . mysql_real_escape_string($school) . "', '" . mysql_real_escape_string($work) . "', '" . mysql_real_escape_string($level) . "', '" . mysql_real_escape_string($working) . "', '" . mysql_real_escape_string($snap) . "', '" . time() . "')";
	if (!@mysql_query($sql)) {
		$GLOBALS['__MO_CMT_SNAP_ERR'] = mysql_errno() . ': ' . mysql_error();
		return false;
	}
	unset($GLOBALS['__MO_CMT_SNAP_CACHE'][$tbl][$cid]);
	if ($pid > 0) {
		unset($GLOBALS['__MO_CMT_SNAP_PRELOADED'][$tbl][$pid]);
	}
	return true;
}

function mo_comment_backfill_user_snapshots($user_id) {
	$uid = intval($user_id);
	if ($uid <= 0) return false;
	if (!mo_comment_ensure_snapshot_schema()) return false;

	$user_tbl = defined('TB_user') ? TB_user : 'web_user';
	$ru = @mysql_query("SELECT id, category_name, posit, school, work, level, working FROM `" . $user_tbl . "` WHERE id='" . $uid . "' LIMIT 1");
	$u = $ru ? mysql_fetch_assoc($ru) : false;
	if (!$u) return false;

	$snap      = mo_tkk1_snapshot_signature($uid);
	$e_name    = mysql_real_escape_string((string)($u['category_name'] ?? ''));
	$e_posit   = mysql_real_escape_string((string)($u['posit'] ?? ''));
	$e_school  = mysql_real_escape_string((string)($u['school'] ?? ''));
	$e_work    = mysql_real_escape_string((string)($u['work'] ?? ''));
	$e_level   = mysql_real_escape_string((string)($u['level'] ?? ''));
	$e_working = mysql_real_escape_string((string)($u['working'] ?? ''));
	$e_snap    = mysql_real_escape_string($snap);
	$now       = time();

	foreach (mo_comment_snapshot_registry() as $tbl => $cfg) {
		if ($cfg['actor_type'] !== 'user') continue;
		$e_tbl    = mysql_real_escape_string($tbl);
		$e_laysen = !empty($cfg['has_laysen']) ? $e_snap : '';
		$pcol     = $cfg['parent_col'];
		$acol     = $cfg['actor_col'];

		@mysql_query("INSERT IGNORE INTO `web_comment_snapshot` (`comment_table`, `comment_id`, `parent_id`, `actor_type`, `actor_id`, `actor_name`, `actor_posit`, `actor_school`, `actor_work`, `actor_level`, `actor_working`, `laysen_file`, `created_at`) SELECT '" . $e_tbl . "', c.id, CAST(c.`" . $pcol . "` AS UNSIGNED), 'user', '" . $uid . "', '" . $e_name . "', '" . $e_posit . "', '" . $e_school . "', '" . $e_work . "', '" . $e_level . "', '" . $e_working . "', '" . $e_laysen . "', '" . $now . "' FROM `" . $tbl . "` c LEFT JOIN `web_comment_snapshot` s ON s.comment_table='" . $e_tbl . "' AND s.comment_id = c.id WHERE s.comment_id IS NULL AND CAST(c.`" . $acol . "` AS UNSIGNED) = " . $uid);
		if (!empty($cfg['has_laysen']) && $snap !== '') {
			@mysql_query("UPDATE `web_comment_snapshot` SET `laysen_file`='" . $e_snap . "' WHERE `comment_table`='" . $e_tbl . "' AND `actor_type`='user' AND `actor_id`='" . $uid . "' AND `laysen_file`=''");
		}
	}

	$GLOBALS['__MO_CMT_SNAP_CACHE'] = array();
	$GLOBALS['__MO_CMT_SNAP_PRELOADED'] = array();
	return true;
}

function mo_comment_backfill_school_snapshots($school_id) {
	$sid = intval($school_id);
	if ($sid <= 0) return false;
	if (!mo_comment_ensure_snapshot_schema()) return false;

	$sch_tbl = defined('TB_usersch') ? TB_usersch : 'web_usersch';
	$rs = @mysql_query("SELECT id, name FROM `" . $sch_tbl . "` WHERE id='" . $sid . "' LIMIT 1");
	$s = $rs ? mysql_fetch_assoc($rs) : false;
	if (!$s || trim((string)($s['name'] ?? '')) === '') return false;

	$e_name = mysql_real_escape_string((string)$s['name']);
	$now    = time();

	foreach (mo_comment_snapshot_registry() as $tbl => $cfg) {
		if ($cfg['actor_type'] !== 'school') continue;
		$e_tbl = mysql_real_escape_string($tbl);
		$pcol  = $cfg['parent_col'];
		$acol  = $cfg['actor_col'];

		@mysql_query("INSERT IGNORE INTO `web_comment_snapshot` (`comment_table`, `comment_id`, `parent_id`, `actor_type`, `actor_id`, `actor_name`, `actor_posit`, `actor_school`, `actor_work`, `actor_level`, `actor_working`, `laysen_file`, `created_at`) SELECT '" . $e_tbl . "', c.id, CAST(c.`" . $pcol . "` AS UNSIGNED), 'school', '" . $sid . "', '" . $e_name . "', '', '', '', '', '', '', '" . $now . "' FROM `" . $tbl . "` c LEFT JOIN `web_comment_snapshot` s ON s.comment_table='" . $e_tbl . "' AND s.comment_id = c.id WHERE s.comment_id IS NULL AND CAST(c.`" . $acol . "` AS UNSIGNED) = " . $sid);
	}

	$GLOBALS['__MO_CMT_SNAP_CACHE'] = array();
	$GLOBALS['__MO_CMT_SNAP_PRELOADED'] = array();
	return true;
}

function mo_comment_backfill_all_snapshots() {
	if (!mo_comment_ensure_snapshot_schema()) {
		return array(
			'ok' => false,
			'total_updated' => 0,
			'by_table' => array(),
			'error' => (string)($GLOBALS['__MO_CMT_SNAP_ERR'] ?? ''),
		);
	}

	$user_tbl = defined('TB_user') ? TB_user : 'web_user';
	$sch_tbl  = defined('TB_usersch') ? TB_usersch : 'web_usersch';
	$now      = time();
	$total_updated = 0;
	$by_table      = array();
	$sig_cache     = array();

	foreach (mo_comment_snapshot_registry() as $tbl => $cfg) {
		$chk = @mysql_query("SHOW TABLES LIKE '" . mysql_real_escape_string($tbl) . "'");
		if (!$chk || mysql_num_rows($chk) === 0) {
			$by_table[$tbl] = 0;
			continue;
		}

		$e_tbl       = mysql_real_escape_string($tbl);
		$pcol        = $cfg['parent_col'];
		$acol        = $cfg['actor_col'];
		$tbl_updated = 0;

		if ($cfg['actor_type'] === 'school') {
			$sql = "INSERT IGNORE INTO `web_comment_snapshot` (`comment_table`, `comment_id`, `parent_id`, `actor_type`, `actor_id`, `actor_name`, `actor_posit`, `actor_school`, `actor_work`, `actor_level`, `actor_working`, `laysen_file`, `created_at`) SELECT '" . $e_tbl . "', c.id, CAST(c.`" . $pcol . "` AS UNSIGNED), 'school', u.id, IFNULL(u.name, ''), '', '', '', '', '', '', '" . $now . "' FROM `" . $tbl . "` c INNER JOIN `" . $sch_tbl . "` u ON u.id = CAST(c.`" . $acol . "` AS UNSIGNED) LEFT JOIN `web_comment_snapshot` s ON s.comment_table='" . $e_tbl . "' AND s.comment_id = c.id WHERE s.comment_id IS NULL AND CAST(c.`" . $acol . "` AS UNSIGNED) > 0 AND IFNULL(u.name, '') <> ''";
			if (!@mysql_query($sql)) {
				return array(
					'ok' => false,
					'total_updated' => $total_updated,
					'by_table' => $by_table,
					'error' => mysql_errno() . ': ' . mysql_error(),
				);
			}
			$tbl_updated += max(0, intval(mysql_affected_rows()));
		} else {
			if (!empty($cfg['has_laysen'])) {
				$rd0 = @mysql_query("SELECT DISTINCT actor_id FROM `web_comment_snapshot` WHERE `comment_table`='" . $e_tbl . "' AND `actor_type`='user' AND `laysen_file`='' AND `actor_id` > 0");
				if ($rd0) {
					while ($dr = mysql_fetch_assoc($rd0)) {
						$duid = intval($dr['actor_id']);
						if ($duid <= 0) continue;
						if (!array_key_exists($duid, $sig_cache)) {
							$sig_cache[$duid] = mo_tkk1_snapshot_signature($duid);
						}
						if ($sig_cache[$duid] !== '') {
							if (@mysql_query("UPDATE `web_comment_snapshot` SET `laysen_file`='" . mysql_real_escape_string($sig_cache[$duid]) . "' WHERE `comment_table`='" . $e_tbl . "' AND `actor_type`='user' AND `actor_id`='" . $duid . "' AND `laysen_file`=''")) {
								$tbl_updated += max(0, intval(mysql_affected_rows()));
							}
						}
					}
				}
			}

			$sql = "INSERT IGNORE INTO `web_comment_snapshot` (`comment_table`, `comment_id`, `parent_id`, `actor_type`, `actor_id`, `actor_name`, `actor_posit`, `actor_school`, `actor_work`, `actor_level`, `actor_working`, `laysen_file`, `created_at`) SELECT '" . $e_tbl . "', c.id, CAST(c.`" . $pcol . "` AS UNSIGNED), 'user', u.id, IFNULL(u.category_name, ''), IFNULL(u.posit, ''), IFNULL(u.school, ''), IFNULL(u.work, ''), IFNULL(u.level, ''), IFNULL(u.working, ''), '', '" . $now . "' FROM `" . $tbl . "` c INNER JOIN `" . $user_tbl . "` u ON u.id = CAST(c.`" . $acol . "` AS UNSIGNED) LEFT JOIN `web_comment_snapshot` s ON s.comment_table='" . $e_tbl . "' AND s.comment_id = c.id WHERE s.comment_id IS NULL AND CAST(c.`" . $acol . "` AS UNSIGNED) > 0 AND IFNULL(u.category_name, '') <> ''";
			if (!@mysql_query($sql)) {
				return array(
					'ok' => false,
					'total_updated' => $total_updated,
					'by_table' => $by_table,
					'error' => mysql_errno() . ': ' . mysql_error(),
				);
			}
			$tbl_updated += max(0, intval(mysql_affected_rows()));

			if (!empty($cfg['has_laysen'])) {
				$rd1 = @mysql_query("SELECT DISTINCT actor_id FROM `web_comment_snapshot` WHERE `comment_table`='" . $e_tbl . "' AND `actor_type`='user' AND `laysen_file`='' AND `actor_id` > 0");
				if ($rd1) {
					while ($dr = mysql_fetch_assoc($rd1)) {
						$duid = intval($dr['actor_id']);
						if ($duid <= 0) continue;
						if (!array_key_exists($duid, $sig_cache)) {
							$sig_cache[$duid] = mo_tkk1_snapshot_signature($duid);
						}
						if ($sig_cache[$duid] !== '') {
							@mysql_query("UPDATE `web_comment_snapshot` SET `laysen_file`='" . mysql_real_escape_string($sig_cache[$duid]) . "' WHERE `comment_table`='" . $e_tbl . "' AND `actor_type`='user' AND `actor_id`='" . $duid . "' AND `laysen_file`=''");
						}
					}
				}
			}
		}

		$by_table[$tbl] = $tbl_updated;
		$total_updated += $tbl_updated;
	}

	$GLOBALS['__MO_CMT_SNAP_CACHE'] = array();
	$GLOBALS['__MO_CMT_SNAP_PRELOADED'] = array();
	return array('ok' => true, 'total_updated' => $total_updated, 'by_table' => $by_table, 'error' => '');
}

function mo_comment_snapshot_stats() {
	$res = array(
		'schema_ready' => false,
		'total' => 0,
		'locked' => 0,
		'pending' => 0,
		'by_table' => array(),
		'error' => '',
	);
	if (!mo_comment_ensure_snapshot_schema()) {
		$res['error'] = (string)($GLOBALS['__MO_CMT_SNAP_ERR'] ?? '');
		return $res;
	}
	$res['schema_ready'] = true;

	foreach (mo_comment_snapshot_registry() as $tbl => $cfg) {
		$t_tot = 0;
		$t_lck = 0;
		$e_tbl = mysql_real_escape_string($tbl);
		$q1 = @mysql_query("SELECT COUNT(*) AS total FROM `" . $tbl . "`");
		if ($q1 && ($r1 = mysql_fetch_assoc($q1))) {
			$t_tot = intval($r1['total']);
		}
		if ($t_tot > 0) {
			$q2 = @mysql_query("SELECT COUNT(*) AS locked FROM `" . $tbl . "` c INNER JOIN `web_comment_snapshot` s ON s.comment_table='" . $e_tbl . "' AND s.comment_id = c.id WHERE s.actor_name <> ''");
			if ($q2 && ($r2 = mysql_fetch_assoc($q2))) {
				$t_lck = intval($r2['locked']);
			}
		}
		$t_pen = max(0, $t_tot - $t_lck);
		$res['by_table'][$tbl] = array(
			'label' => $cfg['label'],
			'total' => $t_tot,
			'locked' => $t_lck,
			'pending' => $t_pen,
		);
		$res['total']   += $t_tot;
		$res['locked']  += $t_lck;
		$res['pending'] += $t_pen;
	}

	return $res;
}

function mo_comment_actor_info($comment_table, $comment_row, $actor_row = null) {
	$tbl         = strtolower(trim((string)$comment_table));
	$comment_row = is_array($comment_row) ? $comment_row : array();
	$actor_row   = is_array($actor_row) ? $actor_row : array();
	$reg         = mo_comment_snapshot_registry();
	$cfg         = isset($reg[$tbl]) ? $reg[$tbl] : null;

	$snapRow = null;
	if (isset($comment_row['actor_name']) && $comment_row['actor_name'] !== '') {
		$snapRow = $comment_row;
	} elseif (!empty($comment_row['id']) && $tbl !== '') {
		$cid = intval($comment_row['id']);
		if ($cid > 0) {
			if (!isset($GLOBALS['__MO_CMT_SNAP_CACHE'][$tbl]) || !is_array($GLOBALS['__MO_CMT_SNAP_CACHE'][$tbl])) {
				$GLOBALS['__MO_CMT_SNAP_CACHE'][$tbl] = array();
			}
			if (!isset($GLOBALS['__MO_CMT_SNAP_PRELOADED'][$tbl]) || !is_array($GLOBALS['__MO_CMT_SNAP_PRELOADED'][$tbl])) {
				$GLOBALS['__MO_CMT_SNAP_PRELOADED'][$tbl] = array();
			}

			$pid = ($cfg && !empty($cfg['parent_col']) && !empty($comment_row[$cfg['parent_col']]))
				? intval($comment_row[$cfg['parent_col']])
				: 0;

			$link = isset($GLOBALS['__MYSQL_LAST_LINK']) && $GLOBALS['__MYSQL_LAST_LINK'] instanceof mysqli
				? $GLOBALS['__MYSQL_LAST_LINK']
				: (function_exists('__mysql_ensure_link') ? __mysql_ensure_link() : null);

			if ($pid > 0 && empty($GLOBALS['__MO_CMT_SNAP_PRELOADED'][$tbl][$pid])) {
				if ($link) {
					$qp = @mysql_query("SELECT comment_id, actor_name, actor_posit, actor_school, actor_work, actor_level, actor_working, laysen_file FROM `web_comment_snapshot` WHERE comment_table='" . mysql_real_escape_string($tbl) . "' AND parent_id='" . $pid . "'");
					if ($qp) {
						while ($pr = mysql_fetch_assoc($qp)) {
							$GLOBALS['__MO_CMT_SNAP_CACHE'][$tbl][intval($pr['comment_id'])] = $pr;
						}
					}
				}
				$GLOBALS['__MO_CMT_SNAP_PRELOADED'][$tbl][$pid] = true;
			}

			if (array_key_exists($cid, $GLOBALS['__MO_CMT_SNAP_CACHE'][$tbl])) {
				if (is_array($GLOBALS['__MO_CMT_SNAP_CACHE'][$tbl][$cid])) {
					$snapRow = $GLOBALS['__MO_CMT_SNAP_CACHE'][$tbl][$cid];
				}
			} elseif ($pid > 0 && !empty($GLOBALS['__MO_CMT_SNAP_PRELOADED'][$tbl][$pid])) {
				$GLOBALS['__MO_CMT_SNAP_CACHE'][$tbl][$cid] = false;
			} else {
				$cached = false;
				if ($link) {
					$qr = @mysql_query("SELECT actor_name, actor_posit, actor_school, actor_work, actor_level, actor_working, laysen_file FROM `web_comment_snapshot` WHERE comment_table='" . mysql_real_escape_string($tbl) . "' AND comment_id='" . $cid . "' LIMIT 1");
					if ($qr) {
						$cached = mysql_fetch_assoc($qr);
					}
				}
				$GLOBALS['__MO_CMT_SNAP_CACHE'][$tbl][$cid] = is_array($cached) ? $cached : false;
				if (is_array($cached)) {
					$snapRow = $cached;
				}
			}
		}
	}

	$hasSnap = (is_array($snapRow) && isset($snapRow['actor_name']) && $snapRow['actor_name'] !== '');
	if ($hasSnap) {
		$name    = (string)$snapRow['actor_name'];
		$posit   = isset($snapRow['actor_posit']) ? (string)$snapRow['actor_posit'] : '';
		$school  = isset($snapRow['actor_school']) ? (string)$snapRow['actor_school'] : '';
		$work    = isset($snapRow['actor_work']) ? (string)$snapRow['actor_work'] : '';
		$level   = isset($snapRow['actor_level']) ? (string)$snapRow['actor_level'] : '';
		$working = isset($snapRow['actor_working']) ? (string)$snapRow['actor_working'] : '';
	} elseif ($cfg && $cfg['actor_type'] === 'school') {
		$name    = isset($actor_row['name']) ? (string)$actor_row['name'] : '';
		$posit   = '';
		$school  = '';
		$work    = '';
		$level   = '';
		$working = '';
	} else {
		$name    = isset($actor_row['category_name']) ? (string)$actor_row['category_name'] : '';
		$posit   = mo_format_user_posit($actor_row);
		$school  = isset($actor_row['school']) ? (string)$actor_row['school'] : '';
		$work    = isset($actor_row['work']) ? (string)$actor_row['work'] : '';
		$level   = isset($actor_row['level']) ? (string)$actor_row['level'] : '';
		$working = isset($actor_row['working']) ? (string)$actor_row['working'] : '';
	}

	if (is_array($snapRow) && isset($snapRow['laysen_file']) && $snapRow['laysen_file'] !== '') {
		$laysen = (string)$snapRow['laysen_file'];
	} elseif (isset($comment_row['laysen_file']) && $comment_row['laysen_file'] !== '') {
		$laysen = (string)$comment_row['laysen_file'];
	} elseif (!$cfg || !empty($cfg['has_laysen'])) {
		$raw = trim((string)(isset($comment_row['laysen1']) ? $comment_row['laysen1'] : ''));
		if ($raw !== '' && !preg_match('/\.(jpg|jpeg|png|gif)$/i', $raw)) {
			$laysen = $raw . '.jpg';
		} else {
			$laysen = $raw;
		}
	} else {
		$laysen = '';
	}

	return array(
		'name' => $name,
		'posit' => $posit,
		'school' => $school,
		'work' => $work,
		'level' => $level,
		'working' => $working,
		'laysen' => $laysen,
		'has_snap' => $hasSnap,
	);
}

/**
 * ระบบระดับสิทธิ์การใช้ระบบ 6 ระดับ (จัดการได้ที่ ?name=admin&file=role_permissions)
 */
function mo_role_tiers_meta() {
	return array(
		'director'      => array('short' => '1. ผู้อำนวยการ',       'level' => '4', 'work' => '2',  'badge' => 'text-bg-danger'),
		'deputy'        => array('short' => '2. รองผู้อำนวยการ',    'level' => '4', 'work' => '3',  'badge' => 'text-bg-warning text-dark'),
		'group_head'    => array('short' => '3. ผอ.กลุ่ม',           'level' => '4', 'work' => '4',  'badge' => 'text-bg-primary'),
		'unit_head'     => array('short' => '4. หัวหน้างาน',         'level' => '5', 'work' => '21', 'badge' => 'text-bg-success'),
		'office_staff'  => array('short' => '5. เจ้าหน้าที่สำนักงาน', 'level' => '5', 'work' => '5',  'badge' => 'text-bg-info text-dark'),
		'general_staff' => array('short' => '6. เจ้าหน้าที่ทั่วไป',  'level' => '5', 'work' => '6',  'badge' => 'text-bg-secondary'),
	);
}

function mo_role_permissions_meta() {
	return array(
		// หมวด 1: รายงาน หนังสือลับ และสิทธิ์เสริม
		'inspection_office' => array('group' => 'general', 'label' => 'รายงานการตรวจราชการ (ทั้งสำนักงาน)',           'desc' => 'ดูผลการปฏิบัติงานและสถิติการลา/ไปราชการทั้งสำนักงานและผู้บริหารโรงเรียน'),
		'inspection_group'  => array('group' => 'general', 'label' => 'รายงานการตรวจราชการ (เฉพาะกลุ่มของตน)',         'desc' => 'ดูผลการปฏิบัติงานของบุคลากรในกลุ่มงานของตนเอง'),
		'office_reports'    => array('group' => 'general', 'label' => 'รายงานระดับสำนักงาน (ทะเบียนทั้งหมด)',           'desc' => 'เข้าถึงทะเบียนรับ-ส่ง บันทึกข้อความ คำสั่ง ไปราชการ สืบค้นข้ามปี ฯลฯ'),
		'group_reports'     => array('group' => 'general', 'label' => 'รายงานระดับกลุ่ม',                              'desc' => 'เข้าถึงทะเบียนเอกสารของกลุ่มงานตนเอง'),
		'person_reports'    => array('group' => 'general', 'label' => 'รายงานระดับบุคคล',                              'desc' => 'เข้าถึงทะเบียนเอกสารส่วนตัว สมุดลงเวลา และสถิติการลาของตนเอง'),
		'secret_docs'       => array('group' => 'general', 'label' => 'เมนูหนังสือลับ (ลงทะเบียนรับ/ส่ง/คำสั่งลับ)',      'desc' => 'แสดงเมนูซ้ายลงทะเบียนรับ/ออกเลขส่ง/ออกเลขคำสั่งหนังสือลับ และเข้าโมดูลหนังสือลับ'),
		'secret_group_reg'  => array('group' => 'general', 'label' => 'ทะเบียนหนังสือลับระดับกลุ่ม',                    'desc' => 'แสดงทะเบียนรับ/ส่ง/คำสั่งหนังสือลับของกลุ่มในกล่องรายงานระดับกลุ่ม'),
		'secret_person_reg' => array('group' => 'general', 'label' => 'ทะเบียนหนังสือลับระดับบุคคล (เจ้าของเรื่อง)',      'desc' => 'แสดงทะเบียนรับ/ส่ง/คำสั่งหนังสือลับเฉพาะของตนเองในรายงานระดับบุคคล'),
		'extra_roles'       => array('group' => 'general', 'label' => 'กำหนดสิทธิ์ปฏิบัติหน้าที่เพิ่มเติม (สวิตช์เสริม)',  'desc' => 'อนุญาตให้เปิดสวิตช์หน้าที่เสริม 11 รายการ (สารบรรณ ธุรการ วันลา ไปราชการ หนังสือลับ ฯลฯ)'),
		// หมวด 2: เมนูในระบบสารบรรณอิเลกทรอนิกส์ (รายเมนู)
		'tile_tkk1'         => array('group' => 'saraban', 'label' => 'เขียนบันทึกเสนอทะเบียน',                         'desc' => 'ปุ่มสร้างบันทึกข้อความเสนอแฟ้ม (?name=tkk1&file=add)'),
		'tile_tkk2_in'      => array('group' => 'saraban', 'label' => 'ลงทะเบียนรับหนังสือนอกระบบ',                      'desc' => 'ปุ่มลงทะเบียนรับหนังสือนอกระบบ / ไม่มีเลข (?name=tkk2&file=addgroup&op=tkk2_add)'),
		'tile_tkk4'         => array('group' => 'saraban', 'label' => 'ออกเลขส่งหนังสือภายนอก',                        'desc' => 'ปุ่มออกเลขส่งหนังสือภายนอก (?name=tkk4&file=addtabain)'),
		'tile_tkk3'         => array('group' => 'saraban', 'label' => 'ส่งหนังสือเวียนภายใน',                          'desc' => 'ปุ่มส่งหนังสือเวียนภายใน (?name=tkk3&file=addbook)'),
		'tile_kamsang'      => array('group' => 'saraban', 'label' => 'ออกเลขคำสั่ง',                                   'desc' => 'ปุ่มออกเลขคำสั่ง (?name=kamsang&file=addtabain)'),
		'tile_publish'      => array('group' => 'saraban', 'label' => 'แนบไฟล์ประกาศ',                                  'desc' => 'ปุ่มแนบไฟล์ประกาศ (?name=publish&file=add)'),
		'tile_tkk9'         => array('group' => 'saraban', 'label' => 'ส่งเอกสารส่วนบุคคล',                            'desc' => 'ปุ่มส่งเอกสารส่วนบุคคล (?name=tkk9&file=addbook)'),
		'tile_number'       => array('group' => 'saraban', 'label' => 'ออกเลขเกียรติบัตร',                             'desc' => 'ปุ่มออกเลขเกียรติบัตร (?name=number&file=addtabain)'),
		'tile_numbook'      => array('group' => 'saraban', 'label' => 'ออกเลขลำดับเอกสาร',                             'desc' => 'ปุ่มออกเลขลำดับเอกสาร (?name=numbook&file=addtabain)'),
		'tile_calendar'     => array('group' => 'saraban', 'label' => 'จองห้องประชุม',                                 'desc' => 'ปุ่มจองห้องประชุม (?name=calendar)'),
		'tile_supper'       => array('group' => 'saraban', 'label' => 'บันทึกการนิเทศ',                                'desc' => 'ปุ่มบันทึกการนิเทศ (?name=supper&file=add)'),
		'tile_car'          => array('group' => 'saraban', 'label' => 'บันทึกจองรถยนต์',                               'desc' => 'ปุ่มบันทึกจองรถยนต์ (?name=car&file=add)'),
		'tile_calendars'    => array('group' => 'saraban', 'label' => 'บันทึกปฏิทินผู้บริหาร',                         'desc' => 'ปุ่มบันทึกปฏิทินผู้บริหาร (?name=calendars)'),
		'tile_approval'     => array('group' => 'saraban', 'label' => 'เขียนขอไปราชการ',                               'desc' => 'ปุ่มสร้างคำขออนุมัติไปราชการ (?name=approval&file=add)'),
		'tile_tkk6'         => array('group' => 'saraban', 'label' => 'ระบบขออนุญาตลา',                                'desc' => 'ปุ่มเขียนใบลา (?name=tkk6&file=from)'),
	);
}

function mo_role_permissions_defaults() {
	return array(
		'director' => array(
			'inspection_office' => 1, 'inspection_group' => 0, 'office_reports' => 1,
			'group_reports' => 0, 'person_reports' => 1, 'secret_docs' => 1,
			'secret_group_reg' => 0, 'secret_person_reg' => 1, 'extra_roles' => 1,
			'tile_tkk1' => 0, 'tile_tkk2_in' => 0, 'tile_tkk4' => 0, 'tile_tkk3' => 1,
			'tile_kamsang' => 0, 'tile_publish' => 0, 'tile_tkk9' => 0, 'tile_number' => 0,
			'tile_numbook' => 0, 'tile_calendar' => 0, 'tile_supper' => 0, 'tile_car' => 1,
			'tile_calendars' => 0, 'tile_approval' => 1, 'tile_tkk6' => 1,
		),
		'deputy' => array(
			'inspection_office' => 1, 'inspection_group' => 0, 'office_reports' => 1,
			'group_reports' => 1, 'person_reports' => 1, 'secret_docs' => 1,
			'secret_group_reg' => 0, 'secret_person_reg' => 1, 'extra_roles' => 1,
			'tile_tkk1' => 1, 'tile_tkk2_in' => 1, 'tile_tkk4' => 1, 'tile_tkk3' => 1,
			'tile_kamsang' => 1, 'tile_publish' => 1, 'tile_tkk9' => 1, 'tile_number' => 1,
			'tile_numbook' => 1, 'tile_calendar' => 1, 'tile_supper' => 1, 'tile_car' => 1,
			'tile_calendars' => 1, 'tile_approval' => 1, 'tile_tkk6' => 1,
		),
		'group_head' => array(
			'inspection_office' => 0, 'inspection_group' => 1, 'office_reports' => 1,
			'group_reports' => 1, 'person_reports' => 1, 'secret_docs' => 1,
			'secret_group_reg' => 1, 'secret_person_reg' => 1, 'extra_roles' => 1,
			'tile_tkk1' => 1, 'tile_tkk2_in' => 1, 'tile_tkk4' => 1, 'tile_tkk3' => 1,
			'tile_kamsang' => 1, 'tile_publish' => 1, 'tile_tkk9' => 1, 'tile_number' => 1,
			'tile_numbook' => 1, 'tile_calendar' => 1, 'tile_supper' => 1, 'tile_car' => 1,
			'tile_calendars' => 1, 'tile_approval' => 1, 'tile_tkk6' => 1,
		),
		'unit_head' => array(
			'inspection_office' => 0, 'inspection_group' => 1, 'office_reports' => 1,
			'group_reports' => 1, 'person_reports' => 1, 'secret_docs' => 1,
			'secret_group_reg' => 0, 'secret_person_reg' => 1, 'extra_roles' => 1,
			'tile_tkk1' => 1, 'tile_tkk2_in' => 1, 'tile_tkk4' => 1, 'tile_tkk3' => 1,
			'tile_kamsang' => 1, 'tile_publish' => 1, 'tile_tkk9' => 1, 'tile_number' => 1,
			'tile_numbook' => 1, 'tile_calendar' => 1, 'tile_supper' => 1, 'tile_car' => 1,
			'tile_calendars' => 1, 'tile_approval' => 1, 'tile_tkk6' => 1,
		),
		'office_staff' => array(
			'inspection_office' => 0, 'inspection_group' => 0, 'office_reports' => 1,
			'group_reports' => 1, 'person_reports' => 1, 'secret_docs' => 1,
			'secret_group_reg' => 0, 'secret_person_reg' => 1, 'extra_roles' => 1,
			'tile_tkk1' => 1, 'tile_tkk2_in' => 1, 'tile_tkk4' => 1, 'tile_tkk3' => 1,
			'tile_kamsang' => 1, 'tile_publish' => 1, 'tile_tkk9' => 1, 'tile_number' => 1,
			'tile_numbook' => 1, 'tile_calendar' => 1, 'tile_supper' => 1, 'tile_car' => 1,
			'tile_calendars' => 1, 'tile_approval' => 1, 'tile_tkk6' => 1,
		),
		'general_staff' => array(
			'inspection_office' => 0, 'inspection_group' => 0, 'office_reports' => 0,
			'group_reports' => 1, 'person_reports' => 1, 'secret_docs' => 0,
			'secret_group_reg' => 0, 'secret_person_reg' => 0, 'extra_roles' => 1,
			'tile_tkk1' => 1, 'tile_tkk2_in' => 0, 'tile_tkk4' => 1, 'tile_tkk3' => 1,
			'tile_kamsang' => 1, 'tile_publish' => 1, 'tile_tkk9' => 1, 'tile_number' => 1,
			'tile_numbook' => 1, 'tile_calendar' => 1, 'tile_supper' => 1, 'tile_car' => 1,
			'tile_calendars' => 1, 'tile_approval' => 1, 'tile_tkk6' => 1,
		),
	);
}

function mo_get_user_tier($user) {
	$w = intval(is_array($user) ? ($user['work'] ?? 0) : 0);
	if ($w === 2) return 'director';
	if ($w === 3) return 'deputy';
	if ($w === 4) return 'group_head';
	if ($w === 21) return 'unit_head';
	if ($w === 5 || in_array($w, array(7,8,9,10,11,13,14,15,17,18), true)) return 'office_staff';
	return 'general_staff';
}

function mo_role_permissions_load($force = false) {
	static $cache = null;
	if ($cache !== null && !$force) return $cache;
	$matrix = mo_role_permissions_defaults();
	global $db;
	if (isset($db) && is_object($db)) {
		$auth_db = defined('AUTH_DB_NAME') ? AUTH_DB_NAME : DB_NAME;
		$db->connectdb($auth_db, DB_USERNAME, DB_PASSWORD);
		$chk = @$db->select_query("SHOW TABLES LIKE 'web_role_permissions'");
		if ($chk && $db->fetch($chk)) {
			$q = @$db->select_query("SELECT tier_key, perm_key, allowed FROM `web_role_permissions`");
			while ($q && ($r = $db->fetch($q))) {
				$tk = (string)($r['tier_key'] ?? '');
				$pk = (string)($r['perm_key'] ?? '');
				if (isset($matrix[$tk][$pk])) {
					$matrix[$tk][$pk] = intval($r['allowed'] ?? 0) ? 1 : 0;
				}
			}
		}
		if ($auth_db !== DB_NAME) $db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
	}
	$cache = $matrix;
	return $cache;
}

function mo_role_can($user, $perm_key) {
	$tier = is_string($user) ? $user : mo_get_user_tier($user);
	$matrix = mo_role_permissions_load();
	return !empty($matrix[$tier][$perm_key]);
}

/**
 * ตรวจสอบและเพิ่มคอลัมน์ la_school ในตาราง web_user อัตโนมัติ (แบบ cache ต่อฐานข้อมูล)
 */
function mo_ensure_la_school_column($db_obj = null) {
	static $checked = array();
	$tbl = defined('TB_user') ? TB_user : 'web_user';
	$cur_db = '';
	if (is_object($db_obj) && !empty($db_obj->database)) {
		$cur_db = (string)$db_obj->database;
	} elseif (!empty($GLOBALS['__MYSQL_LAST_LINK']) && ($GLOBALS['__MYSQL_LAST_LINK'] instanceof mysqli)) {
		$lid = spl_object_id($GLOBALS['__MYSQL_LAST_LINK']);
		if (!empty($GLOBALS['__MYSQL_SELECTED_DB'][$lid])) {
			$cur_db = (string)$GLOBALS['__MYSQL_SELECTED_DB'][$lid];
		}
	}
	if ($cur_db === '' && function_exists('mysql_query')) {
		$qdb = @mysql_query("SELECT DATABASE() AS dbn");
		if ($qdb && ($rdb = @mysql_fetch_assoc($qdb))) {
			$cur_db = (string)($rdb['dbn'] ?? '');
		}
	}
	$cache_key = ($cur_db !== '' ? $cur_db : '__default__') . ':' . $tbl;
	if (array_key_exists($cache_key, $checked)) {
		return $checked[$cache_key];
	}
	$exists = false;
	if (is_object($db_obj) && method_exists($db_obj, 'select_query') && method_exists($db_obj, 'fetch')) {
		$q = @$db_obj->select_query("SHOW COLUMNS FROM `{$tbl}` LIKE 'la_school'");
		$exists = (bool)($q && $db_obj->fetch($q));
		if (!$exists) {
			@$db_obj->select_query("ALTER TABLE `{$tbl}` ADD COLUMN `la_school` VARCHAR(5) NOT NULL DEFAULT '' AFTER `la`");
			$q2 = @$db_obj->select_query("SHOW COLUMNS FROM `{$tbl}` LIKE 'la_school'");
			$exists = (bool)($q2 && $db_obj->fetch($q2));
		}
	} elseif (function_exists('mysql_query') && function_exists('mysql_fetch_assoc')) {
		$q = @mysql_query("SHOW COLUMNS FROM `{$tbl}` LIKE 'la_school'");
		$exists = (bool)($q && @mysql_fetch_assoc($q));
		if (!$exists) {
			@mysql_query("ALTER TABLE `{$tbl}` ADD COLUMN `la_school` VARCHAR(5) NOT NULL DEFAULT '' AFTER `la`");
			$q2 = @mysql_query("SHOW COLUMNS FROM `{$tbl}` LIKE 'la_school'");
			$exists = (bool)($q2 && @mysql_fetch_assoc($q2));
		}
	}
	$checked[$cache_key] = $exists;
	return $exists;
}

function mo_is_school_director_user($user) {
	return is_array($user) && (intval($user['status'] ?? 0) === 4 || intval($user['level'] ?? 0) === 3);
}

function mo_is_office_leave_officer($user) {
	return is_array($user) && intval($user['status'] ?? 0) === 1 && ((string)($user['la'] ?? '') === '10' || (string)($user['work'] ?? '') === '10');
}

function mo_is_school_leave_officer($user) {
	return is_array($user) && intval($user['status'] ?? 0) === 1 && ((string)($user['la_school'] ?? '') === '22' || (string)($user['work'] ?? '') === '22');
}

function mo_tkk6_pool_for_user($user) {
	return mo_is_school_director_user($user) ? 'LA_SCH' : 'LA_POOL';
}

function mo_tkk6_merge_auth_role_flags($user_row) {
	if (!is_array($user_row)) return array();
	$uname = trim((string)($user_row['username'] ?? ''));
	if ($uname !== '' && function_exists('mo_current_staff_user')) {
		$auth_u = mo_current_staff_user($uname);
		if (is_array($auth_u) && !empty($auth_u)) {
			foreach (array('la', 'la_school', 'work', 'status', 'worktime') as $k) {
				if (array_key_exists($k, $auth_u)) {
					$user_row[$k] = $auth_u[$k];
				}
			}
		}
	}
	return $user_row;
}

function mo_tkk6_inbox_where_sql($u_id, $user_row, $user_tbl = null) {
	$tbl = ($user_tbl !== null && $user_tbl !== '') ? $user_tbl : (defined('TB_user') ? TB_user : 'web_user');
	$has_col = mo_ensure_la_school_column();
	$u = mo_tkk6_merge_auth_role_flags($user_row);
	$u_esc = function_exists('mysql_real_escape_string') ? mysql_real_escape_string((string)$u_id) : addslashes((string)$u_id);

	$is_office = mo_is_office_leave_officer($u);
	$is_school = mo_is_school_leave_officer($u);

	$parts = array();
	$parts[] = "(category='{$u_esc}' AND comment1 NOT IN ('3','4'))";

	if ($is_office) {
		$parts[] = "(comment1 IN ('3','4') AND category != 'LA_SCH' AND cat NOT IN (SELECT id FROM {$tbl} WHERE status='4' OR level='3') AND (category IN ('LA_POOL','0','') OR category='{$u_esc}' OR category NOT IN (SELECT id FROM {$tbl} WHERE (la='10' OR work='10') AND status='1')))";
	}

	if ($is_school) {
		$sch_role_cond = $has_col ? "(la_school='22' OR work='22')" : "work='22'";
		$parts[] = "(comment1 IN ('3','4') AND (category='LA_SCH' OR cat IN (SELECT id FROM {$tbl} WHERE status='4' OR level='3')) AND (category IN ('LA_SCH','LA_POOL','0','') OR category='{$u_esc}' OR category NOT IN (SELECT id FROM {$tbl} WHERE {$sch_role_cond} AND status='1')))";
	}

	return '(' . implode(' OR ', $parts) . ')';
}

/**
 * คืนค่า SQL ORDER BY มาตรฐานสำหรับการเรียงลำดับกลุ่มงาน (ยึดตาม sort_order ใน TB_WORKING_CAT)
 */
function mo_workgroup_order_sql($alias = '', $refresh = false) {
	static $has_sort = null;
	if ($has_sort === null || $refresh) {
		$tbl = defined('TB_WORKING_CAT') ? TB_WORKING_CAT : 'web_working_cat';
		$has_sort = false;
		if (function_exists('mysql_query') && !empty($GLOBALS['__MYSQL_LAST_LINK'])) {
			$q = @mysql_query("SHOW COLUMNS FROM `{$tbl}` LIKE 'sort_order'");
			$has_sort = (bool)($q && @mysql_fetch_assoc($q));
		} elseif (class_exists('\App\Core\Database')) {
			$has_sort = (bool)\App\Core\Database::fetchOne("SHOW COLUMNS FROM `{$tbl}` LIKE 'sort_order'");
		} else {
			global $db;
			if (isset($db) && is_object($db)) {
				$q = @$db->select_query("SHOW COLUMNS FROM `{$tbl}` LIKE 'sort_order'");
				$has_sort = (bool)($q && $db->fetch($q));
			}
		}
	}
	$a = trim((string)$alias);
	$p = ($a !== '') ? ($a . '.') : '';
	if ($has_sort) {
		return "(CASE WHEN {$p}sort_order > 0 THEN 0 ELSE 1 END) ASC, {$p}sort_order ASC, {$p}id ASC";
	}
	return "{$p}id ASC";
}

/**
 * ตรวจสอบและเพิ่มคอลัมน์ sort_order ให้ตารางโรงเรียน (TB_usersch) อัตโนมัติ
 */
function mo_school_ensure_sort_column() {
	static $checked = false;
	if ($checked) return;
	$checked = true;
	$tbl = defined('TB_usersch') ? TB_usersch : 'web_usersch';
	$has_col = false;
	if (function_exists('mysql_query') && !empty($GLOBALS['__MYSQL_LAST_LINK'])) {
		$q = @mysql_query("SHOW COLUMNS FROM `{$tbl}` LIKE 'sort_order'");
		$has_col = (bool)($q && @mysql_fetch_assoc($q));
		if (!$has_col) {
			@mysql_query("ALTER TABLE `{$tbl}` ADD COLUMN `sort_order` INT NOT NULL DEFAULT 0");
		}
		$q0 = @mysql_query("SELECT COUNT(*) AS cnt FROM `{$tbl}` WHERE sort_order > 0");
		$r0 = $q0 ? @mysql_fetch_assoc($q0) : null;
		if (intval($r0['cnt'] ?? 0) === 0) {
			$qa = @mysql_query("SELECT id FROM `{$tbl}` ORDER BY name ASC, id ASC");
			$ord = 1;
			while ($qa && ($ra = @mysql_fetch_assoc($qa))) {
				@mysql_query("UPDATE `{$tbl}` SET sort_order=" . $ord . " WHERE id=" . intval($ra['id']));
				$ord++;
			}
		}
	} elseif (class_exists('\App\Core\Database')) {
		$has_col = (bool)\App\Core\Database::fetchOne("SHOW COLUMNS FROM `{$tbl}` LIKE 'sort_order'");
		if (!$has_col) {
			try {
				\App\Core\Database::connection()->exec("ALTER TABLE `{$tbl}` ADD COLUMN `sort_order` INT NOT NULL DEFAULT 0");
			} catch (\Throwable $e) {}
		}
	}
}

/**
 * คืนค่า SQL ORDER BY มาตรฐานสำหรับการเรียงลำดับโรงเรียน (ยึดตาม sort_order ในหน้า tabainuserschool)
 */
function mo_school_order_sql($alias = '', $refresh = false) {
	static $has_sort = null;
	if ($has_sort === null || $refresh) {
		mo_school_ensure_sort_column();
		$tbl = defined('TB_usersch') ? TB_usersch : 'web_usersch';
		$has_sort = false;
		if (function_exists('mysql_query') && !empty($GLOBALS['__MYSQL_LAST_LINK'])) {
			$q = @mysql_query("SHOW COLUMNS FROM `{$tbl}` LIKE 'sort_order'");
			$has_sort = (bool)($q && @mysql_fetch_assoc($q));
		} elseif (class_exists('\App\Core\Database')) {
			$has_sort = (bool)\App\Core\Database::fetchOne("SHOW COLUMNS FROM `{$tbl}` LIKE 'sort_order'");
		} else {
			global $db;
			if (isset($db) && is_object($db)) {
				$q = @$db->select_query("SHOW COLUMNS FROM `{$tbl}` LIKE 'sort_order'");
				$has_sort = (bool)($q && $db->fetch($q));
			}
		}
	}
	$a = trim((string)$alias);
	$p = ($a !== '') ? ($a . '.') : '';
	if ($has_sort) {
		return "(CASE WHEN {$p}sort_order > 0 THEN 0 ELSE 1 END) ASC, {$p}sort_order ASC, {$p}name ASC, {$p}id ASC";
	}
	return "{$p}name ASC, {$p}id ASC";
}

/**
 * คืนค่า SQL ORDER BY มาตรฐานสำหรับการเรียงลำดับบุคลากร (ยึดตาม sort_order ใน TB_user)
 */
function mo_user_order_sql($alias = '', $refresh = false) {
	static $has_sort = null;
	if ($has_sort === null || $refresh) {
		$tbl = defined('TB_user') ? TB_user : 'web_user';
		$has_sort = false;
		if (function_exists('mysql_query') && !empty($GLOBALS['__MYSQL_LAST_LINK'])) {
			$q = @mysql_query("SHOW COLUMNS FROM `{$tbl}` LIKE 'sort_order'");
			$has_sort = (bool)($q && @mysql_fetch_assoc($q));
		} elseif (class_exists('\App\Core\Database')) {
			$has_sort = (bool)\App\Core\Database::fetchOne("SHOW COLUMNS FROM `{$tbl}` LIKE 'sort_order'");
		} else {
			global $db;
			if (isset($db) && is_object($db)) {
				$q = @$db->select_query("SHOW COLUMNS FROM `{$tbl}` LIKE 'sort_order'");
				$has_sort = (bool)($q && $db->fetch($q));
			}
		}
	}
	$a = trim((string)$alias);
	$p = ($a !== '') ? ($a . '.') : '';
	if ($has_sort) {
		return "(CASE WHEN {$p}sort_order > 0 THEN 0 ELSE 1 END) ASC, {$p}sort_order ASC, {$p}level ASC, {$p}id ASC";
	}
	return "{$p}level ASC, {$p}id ASC";
}

function mo_require_valid_date_range($start_date, $end_date, $days = null) {
	$s = trim((string)$start_date);
	$e = trim((string)$end_date);
	$t1 = ($s !== '') ? @strtotime($s) : false;
	$t2 = ($e !== '') ? @strtotime($e) : false;
	$d = ($days !== null && $days !== '') ? (float)$days : null;
	if (($t1 !== false && $t2 !== false && $t2 < $t1) || ($d !== null && $d < 0)) {
		echo "<script language='javascript'>alert('กรอกวันที่ไม่ถูกต้อง: วันที่สิ้นสุดต้องไม่น้อยกว่าวันที่เริ่มต้น');history.back();</script>";
		exit();
	}
}

/**
 * เรียงลำดับแถวข้อมูลตามตัวอักษรภาษาไทย (ก-ฮ) โดยรองรับทั้ง intl Collator และ fallback
 */
function mo_sort_thai_rows(array $rows, $field = 'category_name') {
	if (count($rows) <= 1) {
		return $rows;
	}
	if (class_exists('Collator')) {
		$coll = new Collator('th_TH');
		usort($rows, function ($a, $b) use ($coll, $field) {
			$va = trim((string)(is_array($a) ? ($a[$field] ?? '') : $a));
			$vb = trim((string)(is_array($b) ? ($b[$field] ?? '') : $b));
			$cmp = $coll->compare($va, $vb);
			return $cmp === false ? strcmp($va, $vb) : $cmp;
		});
		return $rows;
	}
	$norm = function ($s) {
		return preg_replace('/([\x{0E40}-\x{0E44}])([\x{0E01}-\x{0E2E}])/u', '$2$1', trim((string)$s));
	};
	usort($rows, function ($a, $b) use ($norm, $field) {
		$va = $norm(is_array($a) ? ($a[$field] ?? '') : $a);
		$vb = $norm(is_array($b) ? ($b[$field] ?? '') : $b);
		return strcmp($va, $vb);
	});
	return $rows;
}

if (!function_exists('mo_tkk4_is_attached')) {
	/**
	 * ตรวจว่าหนังสือส่ง tkk4 แนบไฟล์หรือส่งออกแล้วหรือไม่
	 */
	function mo_tkk4_is_attached($row) {
		if (!is_array($row)) return false;
		foreach (array('full_text', 'full_texts', 'full_textu', 'full_texto', 'full_texty') as $col) {
			if (trim((string)($row[$col] ?? '')) !== '') {
				return true;
			}
		}
		if ((string)($row['ska2'] ?? '') === '1') {
			return true;
		}
		return false;
	}
}

if (!function_exists('mo_tkk4_format_tabain')) {
	/**
	 * จัดรูปแบบเลขหนังสือส่ง tkk4 ให้ครบ (prefix + tab + idtabain)
	 * @param array $row แถวข้อมูลจาก web_tkk4
	 * @param bool  $onlyWhenSent ถ้า true จะเติมเลขเฉพาะรายการที่แนบไฟล์/ส่งแล้ว (คงค่า prefix เดิมไว้สำหรับรายการรอแนบไฟล์)
	 */
	function mo_tkk4_format_tabain($row, $onlyWhenSent = true) {
		if (!is_array($row)) return '-';
		$tabain   = trim((string)($row['tabain'] ?? ''));
		$idtabain = trim((string)($row['idtabain'] ?? ''));
		$tab      = trim((string)($row['tab'] ?? ''));
		$prefix   = defined('WEB_ADDRESS') ? trim((string)WEB_ADDRESS) : '';

		if ($onlyWhenSent && !mo_tkk4_is_attached($row)) {
			return $tabain !== '' ? $tabain : ($prefix !== '' ? $prefix : '-');
		}

		if ($tabain === '' && $prefix !== '') {
			$tabain = $prefix;
		}

		if ($idtabain !== '') {
			$thaiToArabic = array('๐'=>'0','๑'=>'1','๒'=>'2','๓'=>'3','๔'=>'4','๕'=>'5','๖'=>'6','๗'=>'7','๘'=>'8','๙'=>'9');
			$normTabain   = strtr($tabain, $thaiToArabic);
			$normId       = strtr($idtabain, $thaiToArabic);
			$idLen        = strlen($normId);

			if (strpos($normTabain, '/') !== false) {
				$alreadyHas = (bool)preg_match('/\/\D*\d+/', $normTabain);
			} else {
				$alreadyHas = ($idLen > 0 && substr($normTabain, -$idLen) === $normId);
			}

			if (!$alreadyHas) {
				if ($tab !== '' && mb_substr($tabain, -mb_strlen($tab, 'UTF-8'), null, 'UTF-8') === $tab) {
					$tabain .= $idtabain;
				} else {
					$tabain .= $tab . $idtabain;
				}
			}
		}

		return $tabain !== '' ? $tabain : '-';
	}
}

if (!function_exists('mo_active_director_target')) {
	/**
	 * ดึงข้อมูลผู้ปฏิบัติหน้าที่ ผอ.สำนักงาน / รักษาราชการแทน ปัจจุบันจาก web_user (ตามที่ตั้งใน user_cpedit)
	 * ลำดับความสำคัญ: odpr='D2' (รักษาราชการแทน) หรือ odpr='D1' (ปฏิบัติราชการ) -> fallback work='2' AND status='1'
	 */
	function mo_active_director_target($conn = null) {
		global $db;
		$dbc = ($conn && is_object($conn)) ? $conn : $db;
		$user_tbl = defined('TB_user') ? TB_user : 'web_user';
		$row = null;
		if ($dbc && method_exists($dbc, 'select_query')) {
			$q1 = $dbc->select_query(
				"SELECT id, category_name, posit, work, odpr FROM `{$user_tbl}` "
				. "WHERE odpr IN ('D1','D2') AND status!='2' "
				. "ORDER BY (CASE WHEN odpr='D2' THEN 0 ELSE 1 END) ASC, id ASC LIMIT 1"
			);
			if ($q1) $row = $dbc->fetch($q1);
			if (!$row || intval($row['id'] ?? 0) <= 0) {
				$q2 = $dbc->select_query(
					"SELECT id, category_name, posit, work, odpr FROM `{$user_tbl}` "
					. "WHERE work='2' AND status='1' ORDER BY id ASC LIMIT 1"
				);
				if ($q2) $row = $dbc->fetch($q2);
			}
		}
		if (!$row || intval($row['id'] ?? 0) <= 0) {
			return array(
				'id'         => 0,
				'name'       => '',
				'posit'      => '',
				'work'       => '',
				'odpr'       => '',
				'is_acting'  => false,
				'label_type' => 'ผู้อำนวยการ',
				'role_text'  => 'ปฏิบัติราชการ',
			);
		}
		$odpr = trim((string)($row['odpr'] ?? ''));
		$work = trim((string)($row['work'] ?? ''));
		$is_acting = ($odpr === 'D2' || ($odpr !== 'D1' && $work !== '2'));
		return array(
			'id'         => intval($row['id']),
			'name'       => trim((string)($row['category_name'] ?? '')),
			'posit'      => trim((string)($row['posit'] ?? '')),
			'work'       => $work,
			'odpr'       => $odpr,
			'is_acting'  => $is_acting,
			'label_type' => $is_acting ? 'รักษาการ' : 'ผู้อำนวยการ',
			'role_text'  => $is_acting ? 'รักษาราชการแทน' : 'ปฏิบัติราชการ',
		);
	}
}

if (!function_exists('mo_thai_baht_text')) {
	function mo_thai_baht_text($amount) {
		$num = number_format((float)$amount, 2, '.', '');
		list($intPart, $decPart) = explode('.', $num);
		$digits = array('', 'หนึ่ง', 'สอง', 'สาม', 'สี่', 'ห้า', 'หก', 'เจ็ด', 'แปด', 'เก้า');
		$places = array('', 'สิบ', 'ร้อย', 'พัน', 'หมื่น', 'แสน', 'ล้าน');
		$readInt = function ($str) use ($digits, $places, &$readInt) {
			$str = ltrim($str, '0');
			if ($str === '') return '';
			$len = strlen($str);
			if ($len > 6) {
				$head = substr($str, 0, $len - 6);
				$tail = substr($str, $len - 6);
				return $readInt($head) . 'ล้าน' . $readInt($tail);
			}
			$out = '';
			for ($i = 0; $i < $len; $i++) {
				$d = (int)$str[$i];
				if ($d === 0) continue;
				$pos = $len - $i - 1;
				if ($pos === 0 && $d === 1 && $len > 1) {
					$out .= 'เอ็ด';
				} elseif ($pos === 1 && $d === 2) {
					$out .= 'ยี่สิบ';
				} elseif ($pos === 1 && $d === 1) {
					$out .= 'สิบ';
				} else {
					$out .= $digits[$d] . $places[$pos];
				}
			}
			return $out;
		};
		$bahtText = $readInt($intPart);
		$bahtText = ($bahtText === '' ? 'ศูนย์' : $bahtText) . 'บาท';
		$satangText = $readInt($decPart);
		return $bahtText . ($satangText === '' ? 'ถ้วน' : $satangText . 'สตางค์');
	}
}

if (!function_exists('mo_approval_vehicle_compensation')) {
	function mo_approval_vehicle_compensation($pahana, $distanceKm) {
		$p = trim((string)$pahana);
		$km = (float)str_replace(',', '', trim((string)$distanceKm));
		if ($km <= 0) return null;
		$rate = 0;
		if (mb_strpos($p, 'จักรยานยนต์ส่วนบุคคล', 0, 'UTF-8') !== false) {
			$rate = 2;
		} elseif (mb_strpos($p, 'รถยนต์ส่วนบุคคล', 0, 'UTF-8') !== false) {
			$rate = 4;
		}
		if ($rate <= 0) return null;
		$amount = round($km * $rate, 2);
		$fmt = (abs($amount - round($amount)) < 0.001)
			? number_format($amount, 0)
			: number_format($amount, 2);
		return array(
			'rate'        => $rate,
			'amount'      => $amount,
			'amount_thai' => thainumDigit($fmt),
			'text'        => mo_thai_baht_text($amount),
		);
	}
}

require_once(dirname(__FILE__) . '/doc_snapshot.in.php');
require_once(dirname(__FILE__) . '/telegram.in.php');
?>