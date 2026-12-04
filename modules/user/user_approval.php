<?php 
$is_admin = !empty($_SESSION['admin_user']);
$my_working = 0;
$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$me = null;
if (!empty($_SESSION['user_user'])) {
	$__u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
	$res_me = $db->select_query("SELECT id, category_name, rad, working, status FROM " . TB_user . " WHERE username='{$__u_esc}' LIMIT 1");
	$me = $res_me ? $db->fetch($res_me) : null;
	if ($me) {
		$my_working = intval($me['working'] ?? 0);
	}
}
if ($is_admin) {
	CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);
} else {
	CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
	if (!$me || intval($me['status'] ?? 0) !== 1 || (string)($me['rad'] ?? '') !== '11' || $my_working <= 0) {
		echo $PermissionFalse;
		return;
	}
}
$_GET['id'] = intval($_GET['id'] ?? 0);
?>
<table cellspacing="0" cellpadding="0" width="100%" height=420 border="0">
        <tbody>
        <tr>
        <td align="left" valign="top"><br />
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
          <b><img src="images/icon/plus.gif" border="0" align="absmiddle" /> <a href="?name=user&file=user_approval">จัดการบุคลากรที่ปฏิบัติหน้าที่เจ้าหน้าที่รับเรื่องไปราชการ</a></b>
          <a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
        </div>
 <!-- แสดงผลรายการ -->
  <?php 
if(($_GET['op'] ?? '') == "minepass_edit" AND ($_GET['action'] ?? '') == "edit"){
	//////////////////////////////////////////// กรณีแก้ไขสิทธิ์เจ้าหน้าที่รับเรื่องไปราชการ
	$can_edit = $is_admin || ($me && (string)($me['rad'] ?? '') === '11');
	if($can_edit){
		$target_id = intval($_GET['id']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res_t = $db->select_query("SELECT id, working FROM ".TB_user." WHERE id='".$target_id."' LIMIT 1");
		$arr_t = $res_t ? $db->fetch($res_t) : null;
		if (!$arr_t || (!$is_admin && intval($arr_t['working'] ?? 0) !== $my_working)) {
			$ProcessOutput = $PermissionFalse;
		} else {
			$new_rad = ((string)($_POST['RAD'] ?? '') === '11') ? '11' : '0';
			$db->update_db(TB_user,array(
				"rad"=>$new_rad,
				"update_date"=>"".TIMESTAMP.""						
				)," id='".$target_id."' ");				
			$db->closedb ();
			$ProcessOutput .= "<BR><BR>";
			$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=user_approval\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
			$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการแก้ไขข้อมูลเรียบร้อยแล้ว</B></FONT><BR><BR>";
			$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=user&file=user_approval\">";
			$ProcessOutput .= "</CENTER>";
			$ProcessOutput .= "<BR><BR>";
		}
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}else if(($_GET['op'] ?? '') == ""){
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 30 ;
$where_rad = ($my_working > 0) ? "working='".$my_working."' and status='1'" : "status='1'";
$SUMPAGE = $db->num_rows(TB_user,"id",$where_rad);
$page=intval($_GET['page'] ?? 1);
if ($page < 1){
$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;
?>
<table width="100%" align="center" cellspacing="2" cellpadding="1" >
        <tr bgcolor="#990000" height="25">
        <td><div align="center"><font color="#FFFFFF"><b>ที่</b></font></div></td>
        <td><div align="center"><font color="#FFFFFF"><b>ชื่อ - นามสกุล</b></font></div></td>
		<td><div align="center"><font color="#FFFFFF"><b>ปฏิบัติหน้าที่</b></font></div></td>
        <td><div align="center"><font color="#FFFFFF"><b>สถานะ</b></font></div></td>     
		<td><div align="center"><font color="#FFFFFF"><b>จัดการ</b></font></div></td> 
        </tr>
 <?php 
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE ".$where_rad." ORDER BY level ASC LIMIT $goto, $limit ");
		$count=0;
		$i=1;
		while($arr['user'] = $db->fetch($res['user'])){
?>
                  <tr>
					<td width="60" align="center"><?php  echo"".$i?></td>  
                    <td width="200" ><?php  echo $arr['user']['category_name'];?></td> 
					<td align="center" width="200" >
<?php 
					 if($arr['user']['rad']==11){ 	  
?>
					<font color=blue>จนท.รับเรื่องไปราชการ</font>
<?php } else { echo '-'; } ?>
					</td>
                    <td align="center" width="300" >
					<form method="post" action="?name=user&file=user_approval&op=minepass_edit&action=edit&id=<?php  echo $arr['user']['id'];?>" enctype="multipart/form-data">
<?php 
					 if($arr['user']['rad']==11){ 	  
?>
					<INPUT TYPE="checkbox" NAME="RAD" VALUE="11" checked>จนท.รับเรื่องไปราชการ
<?php }else{ ?>
					<INPUT TYPE="checkbox" NAME="RAD" VALUE="11">จนท.รับเรื่องไปราชการ
<?php }?>
					</td>
                    <td align="center" width="100"><input type="submit" value=" บันทึก " /></form></td>
                    </tr>
<?php 
$i++;
 } 
?>
                     </table>
                                                                
 <?php 
	SplitPage($page,$totalpage,"?name=user&file=user_approval");
	echo $ShowSumPages ;
	echo "<BR>";
	echo $ShowPages ;
	echo "<BR><BR>";
}

?>
			</td>
          </tr>
        </tbody>
      </table>
	 
</div>
