<?php  CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']); $_GET['id'] = intval($_GET['id']); //SEC-023: it deleted comments without a login ?>
	<TABLE cellSpacing=0 cellPadding=0 width=770 border=0>
      <TBODY>
        <TR>
          <TD width="10" vAlign=top><IMG src="images/fader.gif" border=0></TD>
          <TD width="710" vAlign=top><IMG src="images/topfader.gif" border=0><BR>
		  <!-- News -->
		  &nbsp;&nbsp;<IMG SRC="images/menu/textmenu_news.gif" BORDER="0"><BR><BR>
				<BR><BR>

<?php 

 if($_GET['op'] == "comment_del" AND $_GET['action'] == "multidel"){
		if($_GET['op']){
	
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
	$value = intval($value); //SEC-023
$_GET['id'] = intval($_GET['id']);
	$_GET['comment'] = intval($_GET['comment']);
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['comment'] = $db->select_query("SELECT * FROM ".TB_TKK4_COMMENT." WHERE id='".$value."' ");
			$arr['comment'] = $db->fetch($res['comment']);
			$db->del(TB_TKK4_COMMENT," tkk4_id='".$_GET['id']."' OR id='".$value."' "); 

			$db->closedb ();
	}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบความคิดเห็นเรียบร้อยแล้ว</B></FONT><BR><BR>";
$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=tkk4&file=editrub&op=tkk4_edit&&id=".$_GET['id']."\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
		}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "comment_del"){
	//////////////////////////////////////////// กรณีลบ Form
		if($_GET['op']){
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$db->del(TB_TKK4_COMMENT," id='".$_GET['id']."' "); 

			$db->closedb ();

		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบความคิดเห็นเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
?>

				<BR><BR>
			<!-- End News -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>