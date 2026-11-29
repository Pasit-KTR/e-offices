<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT id FROM ".TB_user." WHERE username='".mysql_real_escape_string($_SESSION['user_user'])."' ");
$arr['user'] = $db->fetch($res['user']);
$__uid = ($arr['user'] && !empty($arr['user']['id'])) ? intval($arr['user']['id']) : 0;
if ($__uid <= 0) {
	$db->closedb();
	echo "<script language='javascript'>alert('ไม่พบข้อมูลผู้ใช้');history.go(-1);</script>";
	exit();
}

$_GET['id'] = intval($_GET['id']);
$__ids = !empty($_POST['list']) ? (array)$_POST['list'] : ($_GET['id'] > 0 ? array($_GET['id']) : array());
if (empty($__ids)) {
	$db->closedb();
	echo "<script language='javascript'>alert('!!!! กรุณาเลือกรายการที่ต้องการลงทะเบียนรับ !!!!');history.go(-1);</script>";
	exit();
}

foreach ($__ids as $value){
	$__doc_id = intval($value);
	if ($__doc_id <= 0) continue;
	$db->add_db(TB_TKK3_COMMENT,array(
		"tkk3_id"=>"".$__doc_id."",
		"catno"=>"".$__uid."",
		"ip"=>"".IPADDRESS."",
		"post_date"=>"".TIMESTAMP.""
	));
}
$db->closedb ();
?>
	<TABLE cellSpacing=0 cellPadding=0 width=1000 height=500 border=0>
      <TBODY>
        <TR>
          <TD vAlign=top align=center><FONT SIZE="2" COLOR="#336600" >				<BR><BR><BR><BR><B>ท่านลงทะเบียนรับเรียบร้อยแล้ว</FONT><BR>

</FONT></B>
<meta http-equiv="refresh" content="0 ;url=?name=tkk3&op=tkk3_read&category=<?=$__uid;?>">
		  </TD>
        </TR>
      </TBODY>
    </TABLE>
