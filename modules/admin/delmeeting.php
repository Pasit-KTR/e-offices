<?php 
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);

if($_GET['op'] == "calendar_del"){
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->del(TB_MEETING," id='".$_GET['id']."' "); 
		$db->closedb ();
//		@unlink("calendardata/".$_GET[refer].".txt");
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=meeting\"><B>กลับหน้า รายการห้องประชุม</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}
}else{
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['meeting'] = $db->select_query("SELECT * FROM ".TB_MEETING." WHERE id='".$_GET['id']."' ");
	$arr['meeting'] = $db->fetch($res['meeting']);
	$db->closedb ();
	if (!$arr['meeting']['id']){
		echo "<script language='javascript'>" ;
		echo "alert('ไม่มีรายการที่ต้องการลบ')" ;
		echo "</script>" ;
		echo "<script language='javascript'>javascript:history.back()</script>";
		exit();
	}
}
?>

	<TABLE cellSpacing=0 cellPadding=0 width=1005 border=0>
      <TBODY>
        <TR>
          <TD width="10" vAlign=top>
				<TABLE width="800" align=center cellSpacing=0 cellPadding=0 border=0>
				<TR>
					<TD>
					<BR><B>&nbsp;&nbsp;<IMG SRC="images/icon/calendar.gif" BORDER="0" ALIGN="absmiddle">&nbsp;&nbsp; ลบรายการ</B>
					<BR><BR>
<?php 
if(!$ProcessOutput){
?>
<CENTER><IMG SRC="images/icon/dangerous.png" BORDER="0"><BR><BR><B>ท่านต้องการลบห้องประชุมนี้ ใช่หรือไม่ ?</B>
<FORM METHOD=POST ACTION="?name=admin&file=delmeeting&op=calendar_del&id=<?=$_GET['id'];?>&refer=<?=$arr['meeting']['id'];?>">
<BR><BR>
<INPUT TYPE="submit" VALUE="บันทึกลบ">
</FORM>
</CENTER>
<?php 
}else{
	echo $ProcessOutput ;
}
?>
						<BR><BR>
					</TD>
				</TR>
			</TABLE>
			<BR><BR>
