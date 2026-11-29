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

$res['tkk7'] = $db->select_query("SELECT * FROM ".TB_TKK7." $SQLwhere2  ");
$arr['tkk7'] = $db->fetch($res['tkk7']);

$res['category'] = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." WHERE name='".$arr['tkk7']['year']."' ");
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
 if($_GET['op'] == "tkk7_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['tkk7'] = $db->select_query("SELECT * FROM ".TB_TKK7." WHERE id='".$value."' ");
			$arr['tkk7'] = $db->fetch($res['tkk7']);
			$db->del(TB_TKK7," id='".$value."' "); 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		@unlink(DATA_DIR."/tkk7text/".$arr['tkk7']['post_date'].".txt");
			@unlink(DATA_DIR."/tkk7/".$arr['tkk7']['full_text']);
			@unlink(DATA_DIR."/tkk7/".$arr['tkk7']['full_texts']);
			@unlink(DATA_DIR."/tkk7/".$arr['tkk7']['full_textu']);
			@unlink(DATA_DIR."/tkk7/".$arr['tkk7']['full_texto']);

			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['comment'] = $db->select_query("SELECT * FROM ".TB_TKK7_COMMENT." WHERE id='".$value."' ");
			$arr['comment'] = $db->fetch($res['comment']);
			$db->del(TB_TKK7_COMMENT," id='".$value."' "); 
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
	$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=del&file=tabaintkk7&op=tkk7_read&year=".$arr['category']['name']."\">";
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