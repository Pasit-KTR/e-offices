
<?php 
$is_admin = !empty($_SESSION['admin_user']);
$my_working = 0;
$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
if (function_exists('mo_ensure_la_school_column')) {
	mo_ensure_la_school_column($db);
}
$me = null;
if (!empty($_SESSION['user_user'])) {
	$__u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
	$res_me = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$__u_esc}' LIMIT 1");
	$me = $res_me ? $db->fetch($res_me) : null;
	if ($me) {
		if (function_exists('mo_tkk6_merge_auth_role_flags')) {
			$me = mo_tkk6_merge_auth_role_flags($me);
		}
		$my_working = intval($me['working'] ?? 0);
	}
}
$is_office_la = $me && (
	(function_exists('mo_is_office_leave_officer') && mo_is_office_leave_officer($me))
	|| (intval($me['status'] ?? 0) === 1 && ((string)($me['la'] ?? '') === '10' || (string)($me['work'] ?? '') === '10'))
);
$is_school_la = $me && (
	(function_exists('mo_is_school_leave_officer') && mo_is_school_leave_officer($me))
	|| (intval($me['status'] ?? 0) === 1 && ((string)($me['la_school'] ?? '') === '22' || (string)($me['work'] ?? '') === '22'))
);
$req_mode = trim((string)($_GET['mode'] ?? ($_POST['MODE'] ?? '')));
if (($req_mode === 'school' && ($is_admin || $is_school_la)) || (!$is_admin && !$is_office_la && $is_school_la)) {
	$mode = 'school';
} else {
	$mode = 'office';
}
$mode_qs = ($mode === 'school') ? '&mode=school' : '';
$mode_qs_html = htmlspecialchars($mode_qs, ENT_QUOTES, 'UTF-8');

if ($is_admin) {
	CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);
} else {
	CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
	$has_mode_perm = ($mode === 'school') ? $is_school_la : $is_office_la;
	if (!$me || intval($me['status'] ?? 0) !== 1 || !$has_mode_perm || $my_working <= 0) {
		echo $PermissionFalse;
		return;
	}
}
$_GET['id'] = intval($_GET['id'] ?? 0);
$ProcessOutput = '';
?>
<table cellspacing="0" cellpadding="0" width="100%" height=500 border="0">
        <tbody>
           <tr>
            <td align="left" valign="top"><br />
              <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <b><img src="images/icon/plus.gif" border="0" align="absmiddle" /> <a href="?name=user&amp;file=user_la<?=$mode_qs_html;?>"><?= $mode === 'school' ? 'จัดการผู้ปฏิบัติหน้าที่เจ้าหน้าที่รับเรื่องลา (ผู้บริหารสถานศึกษา)' : 'จัดการบุคลากรผู้ปฏิบัติหน้าที่เจ้าหน้าที่วันลา (สำนักงาน)'; ?></a></b>
                <div class="d-flex flex-wrap gap-2">
                  <?php if ($is_admin || ($is_office_la && $is_school_la)): ?>
                    <a href="?name=user&amp;file=user_la" class="btn btn-sm <?= $mode === 'office' ? 'btn-primary' : 'btn-outline-secondary'; ?>">🏢 สำนักงาน</a>
                    <a href="?name=user&amp;file=user_la&amp;mode=school" class="btn btn-sm <?= $mode === 'school' ? 'btn-primary' : 'btn-outline-secondary'; ?>">🏫 ผอ.สถานศึกษา</a>
                  <?php endif; ?>
                  <a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
                </div>
              </div>
<!-- แสดงผลรายการ -->
  <?php 
if(($_GET['op'] ?? '') == "minepass_edit" AND ($_GET['action'] ?? '') == "edit"){
	//////////////////////////////////////////// กรณีแก้ไขสิทธิ์เจ้าหน้าที่วันลา
	$can_edit = $is_admin || ($mode === 'school' ? $is_school_la : $is_office_la);
	if($can_edit){
		$target_id = intval($_GET['id']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		if (function_exists('mo_ensure_la_school_column')) {
			mo_ensure_la_school_column($db);
		}
		$res_t = $db->select_query("SELECT id, username, working FROM ".TB_user." WHERE id='".$target_id."' LIMIT 1");
		$arr_t = $res_t ? $db->fetch($res_t) : null;
		if (!$arr_t || (!$is_admin && intval($arr_t['working'] ?? 0) !== $my_working)) {
			$ProcessOutput = $PermissionFalse;
		} else {
			if ($mode === 'school') {
				$col_name = 'la_school';
				$new_val  = ((string)($_POST['LA_SCHOOL'] ?? '') === '22') ? '22' : '';
			} else {
				$col_name = 'la';
				$new_val  = ((string)($_POST['LA'] ?? '') === '10') ? '10' : '0';
			}
			$upd_arr = array(
				$col_name     => $new_val,
				"update_date" => "" . TIMESTAMP . "",
			);
			$db->update_db(TB_user, $upd_arr, " id='" . $target_id . "' ");
			$db->closedb();

			$target_uname = trim((string)($arr_t['username'] ?? ''));
			if ($target_uname !== '' && function_exists('mo_user_auth_db')) {
				$auth_db = (string)mo_user_auth_db();
				if ($auth_db !== '' && $auth_db !== DB_NAME) {
					$creds = function_exists('mo_year_creds_for_db') ? mo_year_creds_for_db($auth_db) : array('user' => DB_USERNAME, 'pass' => DB_PASSWORD);
					$db->connectdb($auth_db, $creds['user'], $creds['pass']);
					if (function_exists('mo_ensure_la_school_column')) {
						mo_ensure_la_school_column($db);
					}
					$u_auth_esc = mysql_real_escape_string($target_uname);
					$db->update_db(TB_user, $upd_arr, " username='{$u_auth_esc}' ");
					$db->closedb();
					$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
				}
			}

			$ProcessOutput .= "<BR><BR>";
			$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=user_la{$mode_qs_html}\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
			$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการแก้ไขข้อมูลเรียบร้อยแล้ว</B></FONT><BR><BR>";
			$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=user&file=user_la{$mode_qs_html}\">";
			$ProcessOutput .= "</CENTER>";
			$ProcessOutput .= "<BR><BR>";
		}
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}else if(($_GET['op'] ?? '') == ""){
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 30 ;
$where_la = ($my_working > 0) ? "working='".$my_working."' and status='1'" : "status='1'";
$SUMPAGE = $db->num_rows(TB_user,"id",$where_la);
$page=intval($_GET['page'] ?? 1);
if ($page < 1){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;
?>

                                        <table width="100%" align="center" cellspacing="2" cellpadding="1" >
                                          <tr bgcolor="#990000" height="25">
                                           <td><div align="center"><font color="#FFFFFF"><b>ที่</b></font></div></td>
                                            <td><div align="center"><font color="#FFFFFF"><b>ชื่อ - นามสกุล</b></font></div></td>
											<td><div align="center"><font color="#FFFFFF"><b>ปฏิบัติหน้าที่</b></font></div></td>
                                            <td><div align="center"><font color="#FFFFFF"><b>สถานะ</b></font></div></td>     
											<td><div align="center"><font color="#FFFFFF"><b>จัดการ</b></font></div></td> 
                                          </tr>
 <?php 
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE ".$where_la." ORDER BY level ASC LIMIT $goto, $limit ");
		$count=0;
		$i=1;
		while($arr['user'] = $db->fetch($res['user'])){
			$u_row = function_exists('mo_tkk6_merge_auth_role_flags') ? mo_tkk6_merge_auth_role_flags($arr['user']) : $arr['user'];
			$has_role = ($mode === 'school')
				? ((string)($u_row['la_school'] ?? '') === '22')
				: ((string)($u_row['la'] ?? '') === '10');
			$role_title = ($mode === 'school')
				? 'เจ้าหน้าที่รับเรื่องลา (ผู้บริหารสถานศึกษา)'
				: 'เจ้าหน้าที่การลา (สำนักงาน)';
?>
                                          <tr>
											<td width="60" align="center"><?php  echo"".$i?></td>  
                                            <td width="200" ><?php  echo htmlspecialchars((string)($u_row['category_name'] ?? ''), ENT_QUOTES, 'UTF-8');?></td>                                       
<?php if ($has_role) { ?>
											 <td align="center" width="220" ><font color=red><?=$role_title;?></font></td>
<?php } else { ?>
											 <td align="center" width="220" >-</td>
<?php } ?>

<form method="post" action="?name=user&amp;file=user_la&amp;op=minepass_edit&amp;action=edit&amp;id=<?php echo intval($u_row['id']);?><?=$mode_qs_html;?>" enctype="multipart/form-data">
                                            <td align="center" width="400" >
<?php if ($mode === 'school') { ?>
											<INPUT TYPE="hidden" NAME="MODE" VALUE="school">
											<INPUT TYPE="checkbox" NAME="LA_SCHOOL" VALUE="22" <?= $has_role ? 'checked' : ''; ?>> <?=$role_title;?>
<?php } else { ?>
											<INPUT TYPE="hidden" NAME="MODE" VALUE="office">
											<INPUT TYPE="checkbox" NAME="LA" VALUE="10" <?= $has_role ? 'checked' : ''; ?>> <?=$role_title;?>
<?php } ?>
											</td>
                                            <td align="center" width="100">
											<input type="submit" value=" บันทึก " />
											</form>
											</td>

											

                                          </tr>
<?php 
$i++;
 } 
?>
                                        </table>
                                                                
<?php 
	SplitPage($page,$totalpage,"?name=user&file=user_la" . ($mode === 'school' ? '&mode=school' : ''));
	echo $ShowSumPages ;
	echo $ShowPages ;
}

?>
                                  </td>
                                </tr>
                              </table>
			</td>
          </tr>
        </tbody>
      </table>
	 
</div>
