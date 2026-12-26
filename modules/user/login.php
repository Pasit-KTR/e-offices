<div align="center"> 
  <table cellspacing="0" cellpadding="0" width="100%" height="420"border="0">
    <tbody>
      <tr>      
        <td>
          <table cellspacing="0" cellpadding="0" width="98%" border="0">
            <tbody>
              <tr>
                <td><table width="100%">
                  <tr>
                    <td>
<?php 
$__login_user = isset($_POST['username']) ? (string)$_POST['username'] : '';
$__login_pass = isset($_POST['password']) ? (string)$_POST['password'] : '';
$__is_post = ($_SERVER['REQUEST_METHOD'] === 'POST');

if (!$__is_post) {
	echo "<meta http-equiv='refresh' content='0 ;url=?name=user&file=index'>";
} else {
	$__lock_st = mo_sec_login_check_locked('login', $__login_user);
	if (!empty($__lock_st['locked'])) {
		$__lock_msg = !empty($__lock_st['remaining_sec'])
			? 'กรอกรหัสผ่านผิดหลายครั้ง ระบบจะปลดล็อกอัตโนมัติใน ' . max(1, (int)ceil($__lock_st['remaining_sec'] / 60)) . ' นาที หรือติดต่อผู้ดูแลระบบ (Admin) เพื่อปลดล็อกทันที'
			: 'กรอกรหัสผ่านผิดหลายครั้ง กรุณาติดต่อผู้ดูแลระบบ (Admin) เพื่อปลดล็อกบัญชี';
		mo_ui_result_card(
			'บัญชีนี้ถูกล็อกชั่วคราว',
			'?name=user&file=index',
			'danger',
			6,
			$__lock_msg
		);
		echo '</td></tr></table></td></tr></tbody></table></td></tr></tbody></table></div>';
		return;
	}
	$__wait = mo_login_rate_check($__login_user);
	if ($__wait > 0) {
		mo_ui_result_card(
			'เข้าสู่ระบบผิดหลายครั้ง',
			'?name=user&file=index',
			'danger',
			6,
			'กรุณาติดต่อผู้ดูแลระบบ (Admin) เพื่อปลดล็อก หรือรอ ' . ceil($__wait / 60) . ' นาทีแล้วลองใหม่'
		);
		echo '</td></tr></table></td></tr></tbody></table></td></tr></tbody></table></div>';
		return;
	}
	if (USE_CAPCHA) {
		$__code = isset($_SESSION['security_code']) ? $_SESSION['security_code'] : '';
		unset($_SESSION['security_code']); //SEC-027: one attempt per code
		$__input_code = isset($_POST['security_code']) ? (string)$_POST['security_code'] : '';
		if ($__code === '' || $__code != $__input_code || $__input_code === '') {
			echo "<script language='javascript'>alert('!!!! กรุณากรอกโค๊ดให้ถูกต้อง !!!!');</script>";
			echo "<script language='javascript'>javascript:history.go(-1)</script>";
			exit();
		}
	}

	$__safe_user = mysql_real_escape_string($__login_user);
	$__pwd_hash = '';

	$__admin_db = function_exists('mo_admin_auth_db') ? mo_admin_auth_db() : AUTH_DB_NAME;
	$__user_db  = function_exists('mo_user_auth_db') ? mo_user_auth_db() : AUTH_DB_NAME;

	$arr['admin'] = false;
	$arr['user'] = false;
	$arr['usersch'] = false;

	// 1) ตรวจ Admin ในฐานหลัก (Core DB)
	$db->connectdb($__admin_db, DB_USERNAME, DB_PASSWORD);
	if (!empty($_SESSION['user_user'])) {
		$db->del(TB_useronline," useronline='".mysql_real_escape_string($_SESSION['user_user'])."' ");
	}
	$res['admin'] = $db->select_query("SELECT * FROM ".TB_ADMIN." WHERE username='".$__safe_user."' LIMIT 1");
	$__cand_admin = $res['admin'] ? $db->fetch($res['admin']) : false;
	if ($__cand_admin && ($__h = mo_password_verify_and_upgrade(TB_ADMIN, $__cand_admin, $__login_pass)) !== false) {
		$arr['admin'] = $__cand_admin;
		$__pwd_hash = $__h;
	}

	// 2) ตรวจบุคลากร (web_user) และโรงเรียน (web_usersch) ในฐานปีหลัก Login (MO_LATEST_YEAR)
	if (!$arr['admin']) {
		if ($__user_db !== $__admin_db) {
			$db->connectdb($__user_db, DB_USERNAME, DB_PASSWORD);
		}
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$__safe_user."' AND status<>'2' LIMIT 1");
		$__cand_user = $res['user'] ? $db->fetch($res['user']) : false;
		if ($__cand_user && ($__h = mo_password_verify_and_upgrade(TB_user, $__cand_user, $__login_pass)) !== false) {
			$arr['user'] = $__cand_user;
			$__pwd_hash = $__h;
		}
		if (!$arr['user']) {
			$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE username='".$__safe_user."' AND status<>'2' LIMIT 1");
			$__cand_sch = $res['usersch'] ? $db->fetch($res['usersch']) : false;
			if ($__cand_sch && ($__h = mo_password_verify_and_upgrade(TB_usersch, $__cand_sch, $__login_pass)) !== false) {
				$arr['usersch'] = $__cand_sch;
				$__pwd_hash = $__h;
			}
		}
	}
	$db->closedb();

	$timeoutseconds = defined('MO_SESSION_IDLE_TIMEOUT') ? intval(MO_SESSION_IDLE_TIMEOUT) : (30 * 60);
	$now_ts = time();
	$timeout = $now_ts - $timeoutseconds;

	if ($arr['admin'] && !empty($arr['admin']['id'])) {
		mo_login_rate_reset($__login_user);
		mo_sec_login_clear('login', $__login_user);
		mo_sec_audit_log('admin_login', $__login_user, 'เข้าสู่ระบบผู้ดูแลสำเร็จ', 'admin');
		$__scfg = mo_sec_load_config();
		if (!empty($__scfg['alert_admin_login'])) {
			mo_sec_notify_admin_tg('แจ้งเตือน: มีการเข้าสู่ระบบผู้ดูแล (Admin)', array('บัญชี: ' . $__login_user, 'IP: ' . mo_sec_client_ip()));
		}
		ob_start();
		session_regenerate_id(true);
		$_SESSION['admin_user'] = $__login_user;
		$_SESSION['admin_pwd'] = $__pwd_hash;
		$_SESSION['timestamp2'] = $now_ts;
		$__online_u = mysql_real_escape_string($_SESSION['admin_user']);
		session_write_close();
		ob_end_flush();

		$db->connectdb($__admin_db,DB_USERNAME,DB_PASSWORD);
		$res['user2'] = $db->select_query("SELECT * FROM ".TB_useronline." WHERE useronline='".$__online_u."' ");
		$rows['user2'] = $db->rows($res['user2']);
		if ($rows['user2']) {
			$db->update_db(TB_useronline,array("post_date"=>"".$now_ts."")," useronline='".$__online_u."' ");
		} else {
			$db->add_db(TB_useronline,array("post_date"=>"".$now_ts."","useronline"=>"".$__login_user.""));
		}
		$db->del(TB_useronline," post_date<$timeout ");
		$db->closedb();
?>
<BR><BR>
<CENTER><A HREF="?name=admin&file=main"><IMG SRC="images/icon/login-welcome.gif" BORDER="0"></A><BR><BR>
<FONT COLOR="#336600"><B>ได้ทำการเข้าระบบเรียบร้อยแล้ว</B></FONT><BR><BR>
<A HREF="?name=admin&file=log"><B>เข้าหน้าหลักผู้ดูแลระบบ</B></A>
</CENTER>
<meta http-equiv='refresh' content='1 ;url=?name=admin&file=log'><BR>
<BR><BR>
<?php 
	} elseif ($arr['user'] && !empty($arr['user']['id'])) {
		mo_login_rate_reset($__login_user);
		mo_sec_login_clear('login', $__login_user);
		mo_sec_audit_log('login_ok', $__login_user, 'เข้าสู่ระบบบุคลากรสำเร็จ', 'user');
		ob_start();
		session_regenerate_id(true);
		$_SESSION['user_user'] = $__login_user;
		$_SESSION['user_pwd'] = $__pwd_hash;
		if (function_exists('mo_staff_is_admin_id') && mo_staff_is_admin_id($arr['user']['id'])) {
			$_SESSION['admin_user'] = $__login_user;
			$_SESSION['admin_pwd'] = $__pwd_hash;
		}
		$_SESSION['ip'] = $_SERVER['REMOTE_ADDR'];
		$_SESSION['timestamp2'] = $now_ts;
		if (($_POST['mo_is_pwa'] ?? '') === '1') {
			require_once(dirname(dirname(dirname(__FILE__))) . '/includes/pwa_auth.in.php');
			if (function_exists('mo_pwa_issue_token')) {
				mo_pwa_issue_token('user', intval($arr['user']['id']), $__login_user);
			}
		}
		$__online_u = mysql_real_escape_string($_SESSION['user_user']);
		$__safe_ip = mysql_real_escape_string($_SESSION['ip']);
		session_write_close();
		ob_end_flush();

		$db->connectdb($__user_db, DB_USERNAME, DB_PASSWORD);
		$res['user2'] = $db->select_query("SELECT * FROM ".TB_useronline." WHERE useronline='".$__online_u."' ");
		$rows['user2'] = $db->rows($res['user2']);
		if ($rows['user2']) {
			$db->update_db(TB_useronline,array("post_date"=>"".$now_ts."")," useronline='".$__online_u."' ");
		} else {
			$db->add_db(TB_useronline,array("post_date"=>"".$now_ts."","useronline"=>"".$__login_user.""));
		}
		$db->del(TB_useronline," post_date<$timeout ");
		$q['Pageview'] = "UPDATE ".TB_user." SET last_date = update_date,pageview = pageview+1,ip = '".$__safe_ip."' WHERE username='".$__safe_user."' ";
		$sql['Pageview'] = mysql_query ( $q['Pageview'] ) or sql_error ( "db-query",mysql_error() );
		if ($__admin_db !== '' && $__admin_db !== $__user_db) {
			$db->connectdb($__admin_db, DB_USERNAME, DB_PASSWORD);
			if (!empty($db->db)) {
				$res['user2_core'] = $db->select_query("SELECT * FROM ".TB_useronline." WHERE useronline='".$__online_u."' ");
				$rows['user2_core'] = $res['user2_core'] ? $db->rows($res['user2_core']) : 0;
				if ($rows['user2_core']) {
					$db->update_db(TB_useronline,array("post_date"=>"".$now_ts."")," useronline='".$__online_u."' ");
				} else {
					$db->add_db(TB_useronline,array("post_date"=>"".$now_ts."","useronline"=>"".$__login_user.""));
				}
				$db->del(TB_useronline," post_date<$timeout ");
			}
		}
		$db->closedb();
?>
                      <br />
                      <br />
                      <center>
                        <a href="?name=user&amp;file=main"><img src="images/icon/login-welcome.gif" border="0" /></a><br />
                        <br />
                        <font color="#336600"><b>ได้ทำการเข้าระบบเรียบร้อยแล้ว</b></font><br />
                        <br />
                        <a href="index.php"><b>รอสักครู่กำลังนำคุณเข้าสู่หน้าหลัก</b></a>
					  </center>
                      <br />
                      <br />
                     <meta http-equiv='refresh' content='0 ;url=index.php'>
<?php 
	} elseif ($arr['usersch'] && !empty($arr['usersch']['id'])) {
		mo_login_rate_reset($__login_user);
		mo_sec_login_clear('login', $__login_user);
		mo_sec_audit_log('login_ok', $__login_user, 'เข้าสู่ระบบโรงเรียนสำเร็จ', 'usersch');
		ob_start();
		session_regenerate_id(true);
		$_SESSION['usersch_user'] = $__login_user;
		$_SESSION['usersch_pwd'] = $__pwd_hash;
		$_SESSION['ip'] = $_SERVER['REMOTE_ADDR'];
		$_SESSION['timestamp2'] = $now_ts;
		if (($_POST['mo_is_pwa'] ?? '') === '1') {
			require_once(dirname(dirname(dirname(__FILE__))) . '/includes/pwa_auth.in.php');
			if (function_exists('mo_pwa_issue_token')) {
				mo_pwa_issue_token('usersch', intval($arr['usersch']['id']), $__login_user);
			}
		}
		$__online_u = mysql_real_escape_string($_SESSION['usersch_user']);
		$__safe_ip = mysql_real_escape_string($_SESSION['ip']);
		session_write_close();
		ob_end_flush();

		$db->connectdb($__user_db, DB_USERNAME, DB_PASSWORD);
		$res['user2'] = $db->select_query("SELECT * FROM ".TB_useronline." WHERE useronline='".$__online_u."' ");
		$rows['user2'] = $db->rows($res['user2']);
		if ($rows['user2']) {
			$db->update_db(TB_useronline,array("post_date"=>"".$now_ts."")," useronline='".$__online_u."' ");
		} else {
			$db->add_db(TB_useronline,array("post_date"=>"".$now_ts."","useronline"=>"".$__login_user.""));
		}
		$db->del(TB_useronline," post_date<$timeout ");
		$q['Pageview'] = "UPDATE ".TB_usersch." SET last_date = update_date,pageview = pageview+1,ip = '".$__safe_ip."' WHERE username='".$__safe_user."' ";
		$sql['Pageview'] = mysql_query ( $q['Pageview'] ) or sql_error ( "db-query",mysql_error() );
		if ($__admin_db !== '' && $__admin_db !== $__user_db) {
			$db->connectdb($__admin_db, DB_USERNAME, DB_PASSWORD);
			if (!empty($db->db)) {
				$res['user2_core'] = $db->select_query("SELECT * FROM ".TB_useronline." WHERE useronline='".$__online_u."' ");
				$rows['user2_core'] = $res['user2_core'] ? $db->rows($res['user2_core']) : 0;
				if ($rows['user2_core']) {
					$db->update_db(TB_useronline,array("post_date"=>"".$now_ts."")," useronline='".$__online_u."' ");
				} else {
					$db->add_db(TB_useronline,array("post_date"=>"".$now_ts."","useronline"=>"".$__login_user.""));
				}
				$db->del(TB_useronline," post_date<$timeout ");
			}
		}
		$db->closedb();
?>
                      <br />
                      <br />
                      <center>
                        <a href="?name=usersch&amp;file=main"><img src="images/icon/login-welcome.gif" border="0" /></a><br />
                        <br />
                        <font color="#336600"><b>ได้ทำการเข้าระบบเรียบร้อยแล้ว</b></font><br />
                        <br />
                        <a href="index.php"><b>รอสักครู่กำลังนำคุณเข้าสู่หน้าหลัก</b></a>
					  </center>
                      <br />
                      <br />
                     <meta http-equiv='refresh' content='0 ;url=index.php'>
<?php 
	} else {
		mo_login_rate_fail($__login_user);
		$__sec_fail = mo_sec_login_record_fail('login', $__login_user);
		if (!empty($__sec_fail['locked'])) {
			$__just_lock_msg = !empty($__sec_fail['lockout_minutes'])
				? 'กรอกรหัสผ่านผิดครบ ' . intval($__sec_fail['max']) . ' ครั้ง ระบบจะปลดล็อกอัตโนมัติใน ' . intval($__sec_fail['lockout_minutes']) . ' นาที หรือติดต่อผู้ดูแลระบบ (Admin)'
				: 'กรอกรหัสผ่านผิดครบ ' . intval($__sec_fail['max']) . ' ครั้ง กรุณาติดต่อผู้ดูแลระบบ (Admin) เพื่อปลดล็อก';
			mo_ui_result_card(
				'บัญชีนี้ถูกล็อกแล้ว',
				'?name=user&file=index',
				'danger',
				6,
				$__just_lock_msg
			);
		} else {
			mo_ui_result_card(
				'ชื่อผู้ใช้ หรือ รหัสผ่าน ไม่ถูกต้อง',
				'?name=user&file=index&err=1',
				'danger',
				3,
				'กรุณาตรวจสอบอีกครั้ง (เหลือสิทธิ์ลองอีก ' . intval($__sec_fail['remaining']) . ' ครั้ง ก่อนระบบล็อกบัญชี)'
			);
		}
	}
}
?>
					</td>
                  </tr>
                </table></td>
              </tr>
            </tbody>
          </table>
        </td>
      </tr>
    </tbody>
  </table>
</div>
