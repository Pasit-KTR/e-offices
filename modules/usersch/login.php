<div align="center">
  <table cellspacing="0" cellpadding="0" width="1000" border="0">
    <tbody>
      <tr>
        <td width="20"><img id="b1_r1_c7" height="15" alt="" 
                  src="images/main/b1_r1_c1.gif" width="20" border="0" /></td>
        <td background="images/main/b1_top_bg.gif" width="500"><img id="b1_r1_c8" 
                  height="15" alt="" src="images/main/b1_top_bg.gif" width="500" 
                  border="0" /></td>
        <td width="19"><img id="b1_r1_c9" height="15" alt="" 
                  src="images/main/b1_r1_c4.gif" width="19" 
              border="0" /></td>
      </tr>
    </tbody>
  </table>
  <table align="center"cellspacing="0" cellpadding="0" width="540" border="0">
    <tbody>
      <tr>
        <td width="10" background="images/main/b1_r2_c1.gif" 
                  height="100%"><img id="b1_r2_c4" height="10" alt="" 
                  src="images/main/b1_r2_c1.gif" width="10" border="0" /></td>
        <td valign="top" width="100%" background="images/main/b1_ct_bg.gif" 
                height="100%"><div align="center">
          <table align="center"cellspacing="0" cellpadding="0" width="98%" border="0">
            <tbody>
              <tr>
                <td><table width="100%"align="center" >
                  <tr>
                    <td><?php 
$__is_post = ($_SERVER['REQUEST_METHOD'] === 'POST');
$__login_user = isset($_POST['username']) ? (string)$_POST['username'] : '';
$__login_pass = isset($_POST['password']) ? (string)$_POST['password'] : '';
$arr['usersch'] = false;

if ($__is_post) {
	$__lock_st = mo_sec_login_check_locked('login', $__login_user);
	if (!empty($__lock_st['locked'])) {
		$__lock_msg = !empty($__lock_st['remaining_sec'])
			? 'กรอกรหัสผ่านผิดหลายครั้ง ระบบจะปลดล็อกอัตโนมัติใน ' . max(1, (int)ceil($__lock_st['remaining_sec'] / 60)) . ' นาที หรือติดต่อผู้ดูแลระบบ (Admin) เพื่อปลดล็อกทันที'
			: 'กรอกรหัสผ่านผิดหลายครั้ง กรุณาติดต่อผู้ดูแลระบบ (Admin) เพื่อปลดล็อกบัญชี';
		mo_ui_result_card(
			'บัญชีนี้ถูกล็อกชั่วคราว',
			'?name=usersch&file=index',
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
			'?name=usersch&file=index',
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
	$db->connectdb(function_exists('mo_user_auth_db') ? mo_user_auth_db() : AUTH_DB_NAME,DB_USERNAME,DB_PASSWORD);
	$__sch_pwd_hash = '';
	$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE username='".mysql_real_escape_string($__login_user)."' AND status<>'2' LIMIT 1");
	$__cand_sch = $res['usersch'] ? $db->fetch($res['usersch']) : false;
	if ($__cand_sch && ($__h = mo_password_verify_and_upgrade(TB_usersch, $__cand_sch, $__login_pass)) !== false) {
		$arr['usersch'] = $__cand_sch;
		$__sch_pwd_hash = $__h;
	}
	$db->closedb ();
}

//Can Login
if($arr['usersch'] && !empty($arr['usersch']['id'])){
	//Login ผ่าน
	mo_login_rate_reset($__login_user);
	mo_sec_login_clear('login', $__login_user);
	mo_sec_audit_log('login_ok', $__login_user, 'เข้าสู่ระบบโรงเรียนสำเร็จ', 'usersch');
	$timeoutseconds=10*60;
	$now_ts=time();
	$timeout=$now_ts - $timeoutseconds;
	ob_start();
	session_regenerate_id(true);
	$_SESSION['usersch_user'] = $__login_user ;
	$_SESSION['usersch_pwd'] = $__sch_pwd_hash ;
	$_SESSION['ip'] = $_SERVER['REMOTE_ADDR'];
	$_SESSION['timestamp2'] = $now_ts;
	$__online_u = mysql_real_escape_string($_SESSION['usersch_user']);
	$__safe_ip = mysql_real_escape_string($_SESSION['ip']);
	session_write_close();
	ob_end_flush();
//////////////////////		 เพิ่ม  สมาชิกออนไลน์   ////////////////////////////
			$db->connectdb(function_exists('mo_user_auth_db') ? mo_user_auth_db() : AUTH_DB_NAME,DB_USERNAME,DB_PASSWORD);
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

	$q['Pageview'] = "UPDATE ".TB_usersch." SET last_date = update_date,pageview = pageview+1,ip = '".$__safe_ip."' WHERE username='".mysql_real_escape_string($__login_user)."' ";
	$sql['Pageview'] = mysql_query ( $q['Pageview'] ) or sql_error ( "db-query",mysql_error() );
	$db->closedb ();
	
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
                     <meta http-equiv='refresh' content='2 ;url=index.php'> <?php 
}else{
	$__sec_fail = null;
	if ($__is_post) {
		mo_login_rate_fail($__login_user);
		$__sec_fail = mo_sec_login_record_fail('login', $__login_user);
	}
	//Login ไม่ผ่าน
?>
                      <br />
                      <br />
                      <?php if ($__is_post) { ?>
                      <center>
                        <?php if (!empty($__sec_fail['locked'])) { ?>
                        <b><font color="#FF0000">บัญชีนี้ถูกล็อกแล้ว (ผิดครบ <?=intval($__sec_fail['max']);?> ครั้ง) <?=!empty($__sec_fail['lockout_minutes']) ? 'ระบบจะปลดล็อกอัตโนมัติใน ' . intval($__sec_fail['lockout_minutes']) . ' นาที หรือติดต่อผู้ดูแลระบบ (Admin)' : 'กรุณาติดต่อผู้ดูแลระบบ (Admin) เพื่อปลดล็อก';?></font></b>
                        <?php } else { ?>
                        <b><font color="#FF0000">ชื่อผู้ใช้ หรือ รหัสผ่าน ไม่ถูกต้อง กรุณาตรวจสอบ (เหลือสิทธิ์ลองอีก <?=intval($__sec_fail['remaining'] ?? 0);?> ครั้ง)</font></b>
                        <?php } ?>
                      </center>
                      <?php } ?>
                      <form method="post" action="?name=usersch&amp;file=login">
                        <table width="300" align="center">
                          <tr>
                            <td width="100" align="right"><b>ชื่อผู้ใช้ : </b></td>
                            <td><input type="text" name="username" /></td>
                          </tr>
                          <tr>
                            <td width="100" align="right"><b>รหัสผ่าน : </b></td>
                            <td><input type="password" name="password" /></td>
                          </tr>
                          <?php 
if(USE_CAPCHA){
?>
                          <tr>
                            <td width="100" align="right"><?php if(CAPCHA_TYPE == 1){ 
							echo "<img src=\"capcha/CaptchaSecurityImages.php?width=".CAPCHA_WIDTH."&height=".CAPCHA_HEIGHT."&characters=".CAPCHA_NUM."\" width=\"".CAPCHA_WIDTH."\" height=\"".CAPCHA_HEIGHT."\" align=\"absmiddle\" />";
						}else if(CAPCHA_TYPE == 2){ 
							echo "<img src=\"capcha/val_img.php?width=".CAPCHA_WIDTH."&height=".CAPCHA_HEIGHT."&characters=".CAPCHA_NUM."\" width=\"".CAPCHA_WIDTH."\" height=\"".CAPCHA_HEIGHT."\" align=\"absmiddle\" />";
						};?>
                            </td>
                            <td><input name="security_code" type="text" id="security_code" maxlength="6" /></td>
                          </tr>
                          <?php 
}
?>
                          <tr>
                            <td width="100" align="right"></td>
                            <td><input type="submit" value=" เข้าระบบ " /></td>
                          </tr>
                        </table>
                      </form>
                      <?php 
}
?></td>
                  </tr>
                </table></td>
              </tr>
            </tbody>
          </table>
        </div></td>
        <td width="10" background="images/main/b1_r2_c5.gif" 
                  height="100%"><img id="b1_r2_c6" height="10" alt="" 
                  src="images/main/b1_r2_c5.gif" width="10" 
              border="0" /></td>
      </tr>
    </tbody>
  </table>
  <table cellspacing="0" cellpadding="0" width="100%" border="0">
    <tbody>
      <tr>
        <td width="20"><img id="b1_r4_c7" height="15" alt="" 
                  src="images/main/b1_r4_c1.gif" width="20" border="0" /></td>
        <td background="images/main/b1_foot_bg.gif" width="500"><img id="b1_r4_c8" 
                  height="15" alt="" src="images/main/b1_foot_bg.gif" width="500" 
                  border="0" /></td>
        <td width="19"><img id="b1_r4_c9" height="15" alt="" 
                  src="images/main/b1_r4_c4.gif" width="19" 
              border="0" /></td>
      </tr>
    </tbody>
  </table>
</div>
 