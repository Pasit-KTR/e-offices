
<script language="JavaScript" type="text/JavaScript">
<!--
function MM_jumpMenu(targ,selObj,restore){ //v3.0
  eval(targ+".location='"+selObj.options[selObj.selectedIndex].value+"'");
  if (restore) selObj.selectedIndex=0;
}
//-->
</script>
<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<link href="style_web.css" rel="stylesheet" type="text/css">

<?php 
 if($_GET['op'] == "approval_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$__u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='{$__u_esc}' LIMIT 1");
		$arr['user'] = $db->fetch($res['user']);
		$cur_uid = intval($arr['user']['id'] ?? 0);
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		$deleted_cnt = 0;
		$blocked_cnt = 0;
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$del_id = intval($value);
			if ($del_id <= 0) continue;
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['approval'] = $db->select_query("SELECT * FROM ".TB_APPROVAL." WHERE id='{$del_id}' LIMIT 1");
			$arr['approval'] = $db->fetch($res['approval']);
			if (!$arr['approval']) { $db->closedb(); continue; }
			$st_comment = trim((string)($arr['approval']['comment'] ?? ''));
			if (intval($arr['approval']['cat'] ?? 0) !== $cur_uid || in_array($st_comment, array('อนุมัติ', 'ไม่อนุมัติ'), true)) {
				$blocked_cnt++;
				$db->closedb();
				continue;
			}
			$db->del(TB_APPROVAL," id='{$del_id}' "); 

			@unlink(DATA_DIR."/approval/".$arr['approval']['full_text']);
			@unlink(DATA_DIR."/approval/".$arr['approval']['full_texts']);
			@unlink(DATA_DIR."/approval/".$arr['approval']['full_textu']);
			@unlink(DATA_DIR."/approval/".$arr['approval']['full_texto']);
			$deleted_cnt++;
			$db->closedb ();
		}
		$back_url = "?name=approval&file=mytabain&op=approval_read&id=" . $cur_uid;
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"{$back_url}\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		if ($deleted_cnt > 0) {
			$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว ({$deleted_cnt} รายการ)</B></FONT><BR><BR>";
		}
		if ($blocked_cnt > 0) {
			$ProcessOutput .= "<FONT COLOR=\"#CC0000\"><B>ไม่สามารถลบรายการที่อนุมัติหรือไม่อนุมัติแล้ว ({$blocked_cnt} รายการ)</B></FONT><BR><BR>";
		}
		$ProcessOutput .= "<A HREF=\"{$back_url}\"><B>กลับหน้า จัดการ</B></A>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1;url={$back_url}\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "approval_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$__u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='{$__u_esc}' LIMIT 1");
		$arr['user'] = $db->fetch($res['user']);
		$cur_uid = intval($arr['user']['id'] ?? 0);
		$del_id = intval($_GET['id'] ?? 0);
		$res['approval'] = $db->select_query("SELECT * FROM ".TB_APPROVAL." WHERE id='{$del_id}' LIMIT 1");
		$arr['approval'] = $db->fetch($res['approval']);
		$st_comment = trim((string)($arr['approval']['comment'] ?? ''));
		if (!$arr['approval'] || intval($arr['approval']['cat'] ?? 0) !== $cur_uid || in_array($st_comment, array('อนุมัติ', 'ไม่อนุมัติ'), true)) {
			$db->closedb();
			$ProcessOutput .= "<BR><BR><CENTER><FONT COLOR=\"#CC0000\"><B>ไม่สามารถลบเอกสารที่อนุมัติหรือไม่อนุมัติแล้วได้</B></FONT><BR><BR>";
			$ProcessOutput .= "<A HREF=\"?name=approval&file=mytabain&op=approval_read&id=".$cur_uid."\"><B>กลับหน้า จัดการ</B></A></CENTER><BR><BR>";
		} else {
			$db->del(TB_APPROVAL," id='{$del_id}' "); 

			@unlink(DATA_DIR."/approval/".$arr['approval']['full_text']);
			@unlink(DATA_DIR."/approval/".$arr['approval']['full_texts']);
			@unlink(DATA_DIR."/approval/".$arr['approval']['full_textu']);
			@unlink(DATA_DIR."/approval/".$arr['approval']['full_texto']);
			$db->closedb ();
			$back_url = "?name=approval&file=mytabain&op=approval_read&id=" . $cur_uid;
			$ProcessOutput .= "<BR><BR>";
			$ProcessOutput .= "<CENTER><A HREF=\"{$back_url}\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
			$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
			$ProcessOutput .= "<A HREF=\"{$back_url}\"><B>กลับหน้า จัดการ</B></A>";
			$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1;url={$back_url}\">";
			$ProcessOutput .= "</CENTER>";
			$ProcessOutput .= "<BR><BR>";
		}
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
?>

					</TD>
				</TR>
			</TABLE>
			<!-- Admin -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>