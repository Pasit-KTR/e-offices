<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
if($_GET['year']){
	$__safe_year = mysql_real_escape_string((string)$_GET['year']);
	$SQLwhere = " year='".$__safe_year."' ";
	$SQLwhere2 = " WHERE year='".$__safe_year."' ";
}

$res['tkk1'] = $db->select_query("SELECT * FROM ".TB_tkk1." $SQLwhere2  ");
$arr['tkk1'] = $db->fetch($res['tkk1']);

$res['category'] = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." WHERE name='".$arr['tkk1']['year']."' ");
$arr['category'] = $db->fetch($res['category']);
?>
	<TABLE cellSpacing=0 cellPadding=0 width=800 border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
<TABLE width="100%" align=center cellSpacing=0 cellPadding=0 border=0>
 <table width="770" cellspacing="2" cellpadding="1" >
  <tr bgcolor="#336633" height=25>
  <?php 
 if($_GET['op'] == "tkk1_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !mo_csrf_ok($_POST['csrf_token'] ?? '')) {
			echo "<script language='javascript'>alert('คำขอไม่ถูกต้องหรือหมดอายุ กรุณาลองใหม่');history.back();</script>";
			exit();
		}
		$skipped_signed = 0;
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$del_id = intval($value);
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['tkk1'] = $db->select_query("SELECT * FROM ".TB_tkk1." WHERE id='".$del_id."' ");
			$arr['tkk1'] = $db->fetch($res['tkk1']);
			if (!$arr['tkk1'] || empty($arr['tkk1']['id'])) {
				continue;
			}
			if (mo_tkk1_is_od_signed($db, $del_id, $arr['tkk1'])) {
				$skipped_signed++;
				continue;
			}
			$db->del(TB_tkk1," id='".$del_id."' "); 
			$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".mysql_real_escape_string($_SESSION['user_user'])."' ");
			$arr['user'] = $db->fetch($res['user']);
			if (!empty($arr['tkk1']['post_date'])) @unlink(DATA_DIR."/tkk1text/".$arr['tkk1']['post_date'].".txt");
			if (!empty($arr['tkk1']['full_text'])) @unlink(DATA_DIR."/tkk1/".$arr['tkk1']['full_text']);
			if (!empty($arr['tkk1']['full_texts'])) @unlink(DATA_DIR."/tkk1/".$arr['tkk1']['full_texts']);
			if (!empty($arr['tkk1']['full_textu'])) @unlink(DATA_DIR."/tkk1/".$arr['tkk1']['full_textu']);
			if (!empty($arr['tkk1']['full_texto'])) @unlink(DATA_DIR."/tkk1/".$arr['tkk1']['full_texto']);

			$db->del(TB_tkk1_COMMENT," tkk1_id='".$del_id."' "); 
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		if ($skipped_signed > 0) {
			$ProcessOutput .= "<FONT COLOR=\"#CC0000\"><B>บางรายการไม่สามารถลบได้ เนื่องจากผู้อำนวยการหรือรักษาการผู้อำนวยการได้ลงนามแล้ว</B></FONT><BR><BR>";
		} else {
			$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		}
	$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=del&file=tabaintkk1&op=tkk1_read&year=".urlencode((string)$arr['category']['name'])."\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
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