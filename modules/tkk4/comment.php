<?php 
CheckUsersch($_SESSION['usersch_user'], $_SESSION['usersch_pwd']);
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = $db->select_query("SELECT id FROM ".TB_usersch." WHERE username='".mysql_real_escape_string($_SESSION['usersch_user'])."' ");
$arr['usersch'] = $db->fetch($query);
$__sch_id = ($arr['usersch'] && !empty($arr['usersch']['id'])) ? intval($arr['usersch']['id']) : 0;
if ($__sch_id <= 0) {
	$db->closedb();
	echo "<script language='javascript'>alert('ไม่พบข้อมูลโรงเรียน');history.go(-1);</script>";
	exit();
}

$_GET['id'] = intval($_GET['id']);
if ($_GET['id'] <= 0) {
	$db->closedb();
	echo "<script language='javascript'>alert('!!!! ไม่พบข้อมูลหนังสือ !!!!');history.go(-1);</script>";
	exit();
}
$db->add_db(TB_TKK4_COMMENT,array(
	"tkk4_id"=>"".$_GET['id']."",
	"catno"=>"".$__sch_id."",
	"ip"=>"".IPADDRESS."",
	"post_date"=>"".TIMESTAMP.""
));
$db->closedb ();
?>

	<TABLE cellSpacing=0 cellPadding=0 width=100% height=500 border=0>
        <TR>
          <TD align=center><BR><BR><BR><BR>	
  <CENTER><FONT SIZE="2" COLOR="#336600"><B>ท่านลงทะเบียนรับเรียบร้อยแล้ว</FONT><BR><BR>
	<meta http-equiv="refresh" content="1 ;url=?name=tkk4&op=tkk4_read&category=<?=$__sch_id;?>">
			<!-- End News -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>
