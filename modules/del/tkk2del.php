
<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
if($_GET['op'] == "tkk2_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$vid = intval($value);
			if ($vid <= 0) continue;
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_TKK2." WHERE id='".$vid."' ");
			$arr['tkk2'] = $db->fetch($res['tkk2']);
			$db->del(TB_TKK2," id='".$vid."' "); 
			@unlink(DATA_DIR."/tkk2text/".$arr['tkk2']['post_date'].".txt");
			@unlink(DATA_DIR."/tkk2/".$arr['tkk2']['full_text']);
			@unlink(DATA_DIR."/tkk2/".$arr['tkk2']['full_texts']);
			@unlink(DATA_DIR."/tkk2/".$arr['tkk2']['full_textu']);
			@unlink(DATA_DIR."/tkk2/".$arr['tkk2']['full_texto']);

			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['comment'] = $db->select_query("SELECT * FROM ".TB_TKK2_COMMENT." WHERE id='".$vid."' ");
			$arr['comment'] = $db->fetch($res['comment']);
			$db->del(TB_TKK2_COMMENT," id='".$vid."' "); 

			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=tkk2&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=tkk4&category=1\"><B>กลับหน้า จัดการ</B></A>";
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
			<!-- user -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>