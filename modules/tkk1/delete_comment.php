
	<TABLE cellSpacing=0 cellPadding=0 width=1005 height=420 border=0>
      <TBODY>
        <TR>
          <TD  vAlign=top>
		  <!-- News -->
				<BR><BR>
<?php 
	$_GET['id'] = intval($_GET['id']);
	$_GET['comment'] = intval($_GET['comment']);
	if(CheckLevelUser($_SESSION['user_user'],"tkk1_del")){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->del(TB_TKK1_COMMENT," tkk1_id='".$_GET['id']."' AND id='".$_GET['comment']."' "); 
		$db->closedb ();
		$ProcessOutput .= "<CENTER><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบความคิดเห็นเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=tkk1&file=readback&op=tkk1_edit&id=".$_GET['id']."\"><B>กลับหน้าแสดงผล</B></A>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"2 ;url=?name=tkk1&file=readback&op=tkk1_edit&id=".$_GET['id']."\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
?>

				<BR><BR>
			<!-- End News -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>