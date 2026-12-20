    <TABLE cellSpacing=0 cellPadding=0 width=1000 height=500 border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
				<TABLE width="700" align=center cellSpacing=0 cellPadding=0 border=0>
				<TR>
					<TD height="1" class="dotline"></TD>
				</TR>
				<TR>
					<TD>
<?php 
$__is_post = ($_SERVER['REQUEST_METHOD'] === 'POST');
$__login_user = isset($_POST['username']) ? (string)$_POST['username'] : '';
$__login_pass = isset($_POST['password']) ? (string)$_POST['password'] : '';
$arr['admin'] = false;

if ($__is_post) {
	$__lock_st = mo_sec_login_check_locked('login', $__login_user);
	if (!empty($__lock_st['locked'])) {
		$__lock_msg = !empty($__lock_st['remaining_sec'])
			? 'กรอกรหัสผ่านผิดหลายครั้ง ระบบจะปลดล็อกอัตโนมัติใน ' . max(1, (int)ceil($__lock_st['remaining_sec'] / 60)) . ' นาที หรือติดต่อผู้ดูแลระบบ (Admin) เพื่อปลดล็อกทันที'
			: 'กรอกรหัสผ่านผิดหลายครั้ง กรุณาติดต่อผู้ดูแลระบบ (Admin) เพื่อปลดล็อกบัญชี';
		mo_ui_result_card(
			'บัญชีนี้ถูกล็อกชั่วคราว',
			'?name=admin&file=login',
			'danger',
			6,
			$__lock_msg
		);
		return;
	}
	$__wait = mo_login_rate_check($__login_user);
	if ($__wait > 0) {
		mo_ui_result_card(
			'เข้าสู่ระบบผิดหลายครั้ง',
			'?name=admin&file=login',
			'danger',
			6,
			'กรุณาติดต่อผู้ดูแลระบบ (Admin) เพื่อปลดล็อก หรือรอ ' . ceil($__wait / 60) . ' นาทีแล้วลองใหม่'
		);
		return;
	}
	if(USE_CAPCHA){
		$__code = isset($_SESSION['security_code']) ? $_SESSION['security_code'] : '';
		unset($_SESSION['security_code']); //SEC-027: one attempt per code
		$__input_code = isset($_POST['security_code']) ? (string)$_POST['security_code'] : '';
		if($__code === '' || $__code != $__input_code || $__input_code === '') {
			echo "<script language='javascript'>" ;
			echo "alert('!!!! กรุณากรอกโค๊ดให้ถูกต้อง !!!!')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.go(-1)</script>";
			exit();
		}
	}

	$db->connectdb(AUTH_DB_NAME,DB_USERNAME,DB_PASSWORD);
	if (!empty($_SESSION['user_user'])) {
		$db->del(TB_useronline," useronline='".mysql_real_escape_string($_SESSION['user_user'])."' ");
	}
	//Check Admin
	$__adm_pwd_hash = '';
	$res['admin'] = $db->select_query("SELECT * FROM ".TB_ADMIN." WHERE username='".mysql_real_escape_string($__login_user)."' LIMIT 1");
	$__cand_adm = $res['admin'] ? $db->fetch($res['admin']) : false;
	if ($__cand_adm && ($__h = mo_password_verify_and_upgrade(TB_ADMIN, $__cand_adm, $__login_pass)) !== false) {
		$arr['admin'] = $__cand_adm;
		$__adm_pwd_hash = $__h;
	}
	$db->closedb ();
}

//Can Login
if($arr['admin'] && !empty($arr['admin']['id'])){
	//Login ผ่าน
	mo_login_rate_reset($__login_user);
	mo_sec_login_clear('login', $__login_user);
	mo_sec_audit_log('admin_login', $__login_user, 'เข้าสู่ระบบผู้ดูแลสำเร็จ', 'admin');
	$__scfg = mo_sec_load_config();
	if (!empty($__scfg['alert_admin_login'])) {
		mo_sec_notify_admin_tg('แจ้งเตือน: มีการเข้าสู่ระบบผู้ดูแล (Admin)', array('บัญชี: ' . $__login_user, 'IP: ' . mo_sec_client_ip()));
	}
	$timeoutseconds=10*60;
	$now_ts=time();
	$timeout=$now_ts - $timeoutseconds;
	ob_start();
	session_regenerate_id(true);
	$_SESSION['admin_user'] = $__login_user ;
	$_SESSION['admin_pwd'] = $__adm_pwd_hash ;
	$_SESSION['timestamp2'] = $now_ts;
	$__online_u = mysql_real_escape_string($_SESSION['admin_user']);
	session_write_close();
	ob_end_flush();

	//////////////////////		 เพิ่ม  สมาชิกออนไลน์   ////////////////////////////

			$db->connectdb(AUTH_DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['user2'] = $db->select_query("SELECT * FROM ".TB_useronline." WHERE useronline='".$__online_u."' ");
			$rows['user2'] = $db->rows($res['user2']); 
			
			if($rows['user2']){
				$db->update_db(TB_useronline,array(
					"post_date"=>"".$now_ts.""
				)," useronline='".$__online_u."' ");
			}else{
				$db->add_db(TB_useronline,array(
					"post_date"=>"".$now_ts."",
					"useronline"=>"".$__login_user.""
				));
			}
			
			$db->del(TB_useronline," post_date<$timeout "); 
			$db->closedb ();

?>
<BR><BR>
<CENTER><A HREF="?name=admin&file=main"><IMG SRC="images/icon/login-welcome.gif" BORDER="0"></A><BR><BR>
<FONT COLOR="#336600"><B>ได้ทำการเข้าระบบเรียบร้อยแล้ว</B></FONT><BR><BR>
<A HREF="?name=admin&file=main"><B>เข้าหน้าหลักผู้ดูแลระบบ</B></A>
</CENTER>
<meta http-equiv='refresh' content='1 ;url=?name=admin&file=main'><BR>
<BR><BR>
<?php 
}else{
	$__sec_fail = null;
	if ($__is_post) {
		mo_login_rate_fail($__login_user);
		$__sec_fail = mo_sec_login_record_fail('login', $__login_user);
	}
	//Login ไม่ผ่าน
	$mo_login_opts = array(
		'action'     => '?name=admin&amp;file=login',
		'form_name'  => 'adminlogin',
		'onsubmit'   => '',
		'title'      => 'เข้าสู่ระบบผู้ดูแลระบบ (Admin)',
		'subtitle'   => 'สำหรับเจ้าหน้าที่ผู้ดูแลระบบเท่านั้น',
		'error'      => $__is_post ? 'ชื่อผู้ใช้ หรือ รหัสผ่าน ไม่ถูกต้อง กรุณาตรวจสอบอีกครั้ง' : '',
		'show_links' => false,
		'telegram'   => '',
		'standalone' => true,
		'id_prefix'  => 'mo-admin-login',
	);
	include("includes/layout/login_card.php");
}
?>
					</TD>
				</TR>
			</TABLE>
			<BR><BR>
			<!-- Admin -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>