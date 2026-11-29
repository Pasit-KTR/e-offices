<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
if($_GET['year']){
	$SQLwhere = " year='".$_GET['year']."' ";
	$SQLwhere2 = " WHERE year='".$_GET['year']."' ";
}

$res['approval'] = $db->select_query("SELECT * FROM ".TB_APPROVAL." $SQLwhere2  ");
$arr['approval'] = $db->fetch($res['approval']);

$res['category'] = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." WHERE name='".$arr['approval']['year']."' ");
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
 if($_GET['op'] == "approval_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['approval'] = $db->select_query("SELECT * FROM ".TB_APPROVAL." WHERE id='".$value."' ");
			$arr['approval'] = $db->fetch($res['approval']);
			$db->del(TB_APPROVAL," id='".$value."' "); 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		@unlink(DATA_DIR."/approvaltext/".$arr['approval']['post_date'].".txt");
			@unlink(DATA_DIR."/approval/".$arr['approval']['full_text']);
			@unlink(DATA_DIR."/approval/".$arr['approval']['full_texts']);
			@unlink(DATA_DIR."/approval/".$arr['approval']['full_textu']);
			@unlink(DATA_DIR."/approval/".$arr['approval']['full_texto']);

			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['comment'] = $db->select_query("SELECT * FROM ".TB_APPROVAL_COMMENT." WHERE id='".$value."' ");
			$arr['comment'] = $db->fetch($res['comment']);
			$db->del(TB_APPROVAL_COMMENT," id='".$value."' "); 
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
	$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=del&file=tabainapproval&op=approval_read&year=".$arr['category']['name']."\">";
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