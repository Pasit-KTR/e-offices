<?php 
$is_admin = !empty($_SESSION['admin_user']);
$can_manage_yearla = false;
if ($is_admin) {
	CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);
	$can_manage_yearla = true;
} else {
	CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
	$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
	$__u_esc = mysql_real_escape_string((string)($_SESSION['user_user'] ?? ''));
	$res_me = $db->select_query("SELECT id, la, status FROM " . TB_user . " WHERE username='{$__u_esc}' LIMIT 1");
	$me = $res_me ? $db->fetch($res_me) : null;
	if (!$me || intval($me['status'] ?? 0) !== 1 || (string)($me['la'] ?? '') !== '10') {
		echo $PermissionFalse;
		return;
	}
	$can_manage_yearla = true;
}
?>
	<TABLE cellSpacing=0 cellPadding=0 width=100% height=420 border=0>
      <TBODY>
        <TR>
<TD>
				<div class="d-flex justify-content-end mb-2 px-3">
					<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
				</div>
				<TABLE width="300" align=center cellSpacing=0 cellPadding=0 border=0>
				<TR>
					<TD height="1" class="dotline"></TD>
				</TR>
				<TR>
					<TD>
					<BR><BR>
<?php 
//////////////////////////////////////////// แสดงรายการ
if(($_GET['op'] ?? '') == ""){
?>
 <table width="100%" cellspacing="2" cellpadding="1" >
  <tr bgcolor="#990000" height=25>
   <td align=center><font color="#FFFFFF"><B><CENTER>แก้ไข</CENTER></B></font></td>
   <td align=center><font color="#FFFFFF"><B>ปีงบประมาณ</B></font></td>
  </tr>  
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['yearlacat'] = $db->select_query("SELECT * FROM ".TB_YEARLA_CAT." ORDER BY sort ");
$rows['yearlacat'] = $db->rows($res['yearlacat']);

while ($arr['yearlacat'] = mysql_fetch_array($res['yearlacat'])){
	$row['sumyearlala'] = $db->num_rows(TB_YEARLA,"id"," category=".$arr['yearlacat']['id']." ");

?>
    <tr>
     <td width="50" align=center>
      <a href="?name=admin&file=yearla&op=tkk6_edit&id=<?php  echo $arr['yearlacat']['id'];?>"><img src="images/admin/edit.gif" border="0" alt="แก้ไข" ></a> 
     </td> 
     <td align=center><?php echo $arr['yearlacat']['name'];?></td>
    </tr>
	<TR>
		<TD colspan="5" height="1" class="dotline"></TD>
	</TR>
<?php 
 }
$db->closedb ();
?>
 </table>
<?php 
}

else if($_GET['op'] == "tkk6_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไข Database
	if($can_manage_yearla){
		//แก้ไขข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_YEARLA_CAT,array(
			"name"=>"".htmlspecialchars((string)($_POST['NAME'] ?? ''), ENT_QUOTES, 'UTF-8')."",
			"level"=>"1",
		)," id=".intval($_GET['id'])." ");
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการแก้ไขหมวดหมู่สาระความรู้  เข้าสู่ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=admin&file=yearla\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk6_edit" AND $_GET['action'] == "sort"){
	//////////////////////////////////////////// Set Sort
	if($can_manage_yearla){
			
		//กรณีเลื่อนขึ้น
		if($_GET['move'] == "up"){

			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$q['SETD'] = "UPDATE ".TB_YEARLA_CAT." SET sort = sort+1 WHERE sort = '".intval($_GET['setsort'])."' ";
			$sql['SETD'] = mysql_query ( $q['SETD'] ) or sql_error ( "db-query",mysql_error() );
			$db->closedb ();

			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$q['SETU'] = "UPDATE ".TB_YEARLA_CAT." SET sort = '".intval($_GET['setsort'])."' WHERE id = '".intval($_GET['id'])."' ";
			$sql['SETU'] = mysql_query ( $q['SETU'] ) or sql_error ( "db-query",mysql_error() );
			$db->closedb ();
		}
		if($_GET['move'] == "down"){
		
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$q['SETD'] = "UPDATE ".TB_YEARLA_CAT." SET sort = sort-1 WHERE sort = '".intval($_GET['setsort'])."' ";
			$sql['SETD'] = mysql_query ( $q['SETD'] ) or sql_error ( "db-query",mysql_error() );
			$db->closedb ();

			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$q['SETU'] = "UPDATE ".TB_YEARLA_CAT." SET sort = '".intval($_GET['setsort'])."' WHERE id = '".intval($_GET['id'])."' ";
			$sql['SETU'] = mysql_query ( $q['SETU'] ) or sql_error ( "db-query",mysql_error() );
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการแก้ไขหมวดหมู่กิจกรรม  เข้าสู่ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=admin&file=yearla\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk6_edit"){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if($can_manage_yearla){
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".intval($_GET['id'])."' ");
		$arr['user'] = $db->fetch($res['user']);
		$res['category'] = $db->select_query("SELECT * FROM ".TB_YEARLA_CAT."");
		$arr['category'] = $db->fetch($res['category']);
		$db->closedb ();
?>
<FORM NAME="form1"METHOD=POST ACTION="?name=admin&file=yearla&op=tkk6_edit&action=edit&id=<?=$_GET['id'];?>">
<TR>
<TD>
<B>ปีงบประมาณ :</B>
</TD>
<TD>
<INPUT TYPE="text" NAME="NAME" size="10" value="<?=$arr['category']['name'];?>"> 
</TD>
<TD>
<INPUT TYPE="submit" value=" บันทึกแก้ไข ">
</TD>
</FORM>

<?php 
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
?>
						<BR><BR>
					</TD>
				</TR>
			</TABLE>
			<BR><BR>
			<!-- Admin -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>