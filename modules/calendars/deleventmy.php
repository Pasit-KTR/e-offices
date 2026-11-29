<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
 <?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
$arr['user'] = $db->fetch($res['user']);

if($_GET['op'] == "calendar_del"){
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->del(TB_CALENDARS," id='".$_GET['id']."' "); 
		$db->closedb ();
//		@unlink("calendardata/".$_GET[refer].".txt");
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=calendars&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบ รายการปฏิทิน เรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=calendars&file=person&person=".$arr['user']['id']."\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}
}else{
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['event'] = $db->select_query("SELECT * FROM ".TB_CALENDARS." WHERE id='".$_GET['id']."' ");
	$arr['event'] = $db->fetch($res['event']);
	$db->closedb ();
	if (!$arr['event']['id']){
		echo "<script language='javascript'>" ;
		echo "alert('ไม่มีรายการที่ต้องการลบ')" ;
		echo "</script>" ;
		echo "<script language='javascript'>javascript:history.back()</script>";
		exit();
	}
}
?>

	<TABLE cellSpacing=0 cellPadding=0 width=1005 height=500 border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
<?php 
if(!$ProcessOutput){
?>
<CENTER><IMG SRC="images/icon/dangerous.png" BORDER="0"><BR><BR><B>ท่านต้องการลบปฏิทินกิจกรรมนี้ ใช่หรือไม่ ?</B>
<FORM METHOD=POST ACTION="?name=calendars&file=deleventmy&op=calendar_del&id=<?=$_GET['id'];?>&refer=<?=$arr['event']['date_event'];?>">
<BR><BR>
<INPUT TYPE="submit" VALUE=" ต้องการลบปฏิทินกิจกรรม ">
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
