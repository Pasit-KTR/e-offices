<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
	<TABLE cellSpacing=0 cellPadding=0 width=800 height=500 border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
		  <?php 
if($_GET['op'] == "tkk3_read"){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if(CheckLevelUser($_SESSION['user_user'], $_GET['op'])){
{
	
?><!-- user -->
	<div align="right">
         
          </div><hr>	
				<TABLE width="100%" align=center cellSpacing=0 cellPadding=0 border=0>
<form action="?name=admin&file=tkk3&op=tkk3_del&action=multidel" name="myform" method="post">
 <table width="770" cellspacing="2" cellpadding="1" >
  <tr bgcolor="#336633" height=25>

<?php 
//แสดงข่าวสาร/ประชาสัมพันธ์ 
if($_GET['category']){
	$SQLwhere = " category='".$_GET['category']."' ";
	$SQLwhere2 = " WHERE category='".$_GET['category']."' ";
}
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 1 ;
$SUMPAGE = $db->num_rows(TB_TKK3,"id","$SQLwhere");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;

$res['tkk3'] = $db->select_query("SELECT * FROM ".TB_TKK3." $SQLwhere2 ORDER BY id DESC LIMIT $goto, $limit ");
$count=0;
while($arr['tkk3'] = $db->fetch($res['tkk3'])){
	if ($count==0) { echo "<TR>"; }
	//ชื่อหมวดหมู่ 
	$res['category'] = $db->select_query("SELECT category_name FROM ".TB_TKK3_CAT." WHERE id='".$arr['tkk3']['category']."' "); 
	$arr['category'] = $db->fetch($res['category']);
?>
     <td align='center' valign="top"><BR><BR><A HREF="?name=tkk3&file=checkbook&id=<?php  echo $arr['tkk3']['id'];?>"><font size='4'><B>ตรวจสอบเอกสาร</B></font></A><BR><BR>
	 </td>
     </tr>

	 <tr>
	 <td align='center' valign="top">	 ==============================================<BR><BR><A HREF="?name=tkk3&file=addbook&op=tkk3_add"><font size='4'><B>ส่งหนังสือเวียนฉบับใหม่</B></font></A>
	 </td>
     </tr>
	<?php 
$count++;
if (($count%1) == 0) { echo ""; $count=0; }
}
$db->closedb ();
//จบการแสดงข่าวสาร
?> 
				</table>

 </form>		
 </TR>
 </TD>
 </TABLE>
				<BR>
				<table border="0" cellpadding="0" cellspacing="1" width="770" align=center>
					<tr>
						<td>

<?php 
	}
?>	
<?php 
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk6_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['tkk6'] = $db->select_query("SELECT * FROM ".TB_TKK6." WHERE id='".$value."' ");
			$arr['tkk6'] = $db->fetch($res['tkk6']);
			$db->del(TB_TKK6," id='".$value."' "); 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);

			@unlink(DATA_DIR."/tkk6/".$arr['tkk3']['full_text']);

			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
	$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=tkk3&file=bookperson&op=tkk3_read&category=".$arr['user']['id']."\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk6_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		$del_id = intval($_GET['id'] ?? 0);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$__u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='{$__u_esc}' LIMIT 1");
		$arr['user'] = $db->fetch($res['user']);
		$cur_uid = intval($arr['user']['id'] ?? 0);
		$is_la_officer = ((string)($arr['user']['la'] ?? '') === '10' || (string)($arr['user']['work'] ?? '') === '10');
		$is_admin = !empty($_SESSION['admin_user']);

		$res['tkk6'] = $db->select_query("SELECT * FROM ".TB_TKK6." WHERE id='{$del_id}' LIMIT 1");
		$arr['tkk6'] = $res['tkk6'] ? $db->fetch($res['tkk6']) : null;

		$ret_to = (($_GET['return'] ?? '') === 'indexsent')
			? ('?name=tkk6&file=indexsent&op=tkk6_read&cat=' . $cur_uid)
			: ('?name=tkk6&file=index&op=tkk6_read&category=' . $cur_uid);

		if (!$arr['tkk6']) {
			$db->closedb();
			$ProcessOutput .= "<BR><BR><CENTER><FONT COLOR=\"#CC0000\"><B>ไม่พบรายการขออนุญาตลาที่ต้องการลบ</B></FONT><BR><BR>";
			$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url={$ret_to}\"></CENTER><BR><BR>";
		} else {
			$c1_val = trim((string)($arr['tkk6']['comment1'] ?? ''));
			$can_del_owner = (intval($arr['tkk6']['cat'] ?? 0) === $cur_uid && $cur_uid > 0);
			$can_del_holder = ((string)($arr['tkk6']['category'] ?? '') === (string)$cur_uid && $cur_uid > 0);
			if ($c1_val === 'อนุญาต') {
				$db->closedb();
				$ProcessOutput .= "<BR><BR><CENTER><FONT COLOR=\"#CC0000\"><B>ไม่สามารถลบได้ เนื่องจากรายการลานี้ผ่านการพิจารณาอนุญาตแล้ว</B></FONT><BR><BR>";
				$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"2 ;url={$ret_to}\"></CENTER><BR><BR>";
			} elseif (!$can_del_owner && !$can_del_holder && !$is_la_officer && !$is_admin) {
				$db->closedb();
				$ProcessOutput = $PermissionFalse;
			} else {
				$db->del(TB_TKK6, " id='{$del_id}' ");
				if (!empty($arr['tkk6']['full_text'])) {
					@unlink(DATA_DIR."/tkk6/".basename((string)$arr['tkk6']['full_text']));
				}
				$db->closedb();
				$ProcessOutput .= "<BR><BR>";
				$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"><BR><BR>";
				$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบรายการขออนุญาตลาเรียบร้อยแล้ว</B></FONT><BR><BR>";
				$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url={$ret_to}\">";
				$ProcessOutput .= "</CENTER>";
				$ProcessOutput .= "<BR><BR>";
			}
		}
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