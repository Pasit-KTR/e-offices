<?php 
mo_require_any_login();
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$__catno = '';
$__redirect = '';
if (!empty($_SESSION['usersch_user'])) {
	$res['usersch'] = $db->select_query("SELECT id FROM ".TB_usersch." WHERE username='".mysql_real_escape_string($_SESSION['usersch_user'])."' ");
	$arr['usersch'] = $db->fetch($res['usersch']);
	if ($arr['usersch'] && !empty($arr['usersch']['id'])) {
		$__catno = (string)intval($arr['usersch']['id']);
		$__redirect = "?name=tkk8&op=tkk8_read&category=".$__catno;
	}
}
if ($__catno === '' && !empty($_SESSION['user_user'])) {
	$res['user'] = $db->select_query("SELECT id, sangkad FROM ".TB_user." WHERE username='".mysql_real_escape_string($_SESSION['user_user'])."' ");
	$arr['user'] = $db->fetch($res['user']);
	if ($arr['user'] && !empty($arr['user']['id'])) {
		$__catno = (string)($arr['user']['sangkad'] !== '' ? intval($arr['user']['sangkad']) : intval($arr['user']['id']));
		$__redirect = "?name=tkk8&op=tkk8_read&category=".intval($arr['user']['id']);
	}
}
if ($__catno === '' || $__catno === '0') {
	$db->closedb();
	echo "<script language='javascript'>alert('กรุณาเข้าสู่ระบบก่อนใช้งาน');history.go(-1);</script>";
	exit();
}

$_GET['id'] = intval($_GET['id']);
if ($_GET['id'] <= 0) {
	$db->closedb();
	echo "<script language='javascript'>alert('!!!! ไม่พบข้อมูลหนังสือ !!!!');history.go(-1);</script>";
	exit();
}
$db->add_db(TB_TKK8_COMMENT,array(
	"tkk8_id"=>"".$_GET['id']."",
	"catno"=>"".$__catno."",
	"ip"=>"".IPADDRESS."",
	"post_date"=>"".TIMESTAMP.""
));
$db->closedb ();
?>
		<TABLE cellSpacing=0 cellPadding=0 width=100% height=420 border=0>
        <TR>
          <TD align=center>	<BR><BR><BR><BR><B>

<CENTER><FONT COLOR="#336600"><B>ท่านลงทะเบียนรับเรียบร้อยแล้ว</FONT><BR><BR>
	<meta http-equiv="refresh" content="1 ;url=<?=$__redirect;?>">
		  </TD>
        </TR>
    </TABLE>
