<?php
$is_admin = !empty($_SESSION['admin_user']);
$is_leave_officer = false;
if ($is_admin) {
	CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);
} else {
	CheckUser($_SESSION['user_user'] ?? '', $_SESSION['user_pwd'] ?? '');
	$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
	if (function_exists('mo_ensure_la_school_column')) {
		mo_ensure_la_school_column($db);
	}
	$__u_esc = mysql_real_escape_string((string)($_SESSION['user_user'] ?? ''));
	$res_me = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$__u_esc}' LIMIT 1");
	$me = $res_me ? ($db->fetch($res_me) ?: array()) : array();
	if (function_exists('mo_tkk6_merge_auth_role_flags')) {
		$me = mo_tkk6_merge_auth_role_flags($me);
	}
	$is_leave_officer = (function_exists('mo_is_office_leave_officer') && mo_is_office_leave_officer($me))
		|| (function_exists('mo_is_school_leave_officer') && mo_is_school_leave_officer($me))
		|| (intval($me['status'] ?? 0) === 1 && ((string)($me['la'] ?? '') === '10' || (string)($me['work'] ?? '') === '10' || (string)($me['la_school'] ?? '') === '22' || (string)($me['work'] ?? '') === '22'));
	if (!$is_leave_officer) {
		echo $PermissionFalse;
		return;
	}
}
$scope_param = (trim((string)($_GET['scope'] ?? $_POST['SCOPE'] ?? '')) === 'school') ? 'school' : '';
$scope_qs = ($scope_param === 'school') ? '&scope=school' : '';
$scope_qs_html = htmlspecialchars($scope_qs, ENT_QUOTES, 'UTF-8');
$ProcessOutput = '';
$req_op = (string)($_GET['op'] ?? '');
$req_action = (string)($_GET['action'] ?? '');
$req_id = intval($_GET['id'] ?? 0);
?>
				<TABLE width="100%" Valign=top align=center cellSpacing=0 cellPadding=0 border=0 height=420>
				<TR>
					<TD Valign=top>
					<BR><B><IMG SRC="images/icon/plus.gif" BORDER="0" ALIGN="absmiddle"> <?php if ($is_admin): ?><A HREF="?name=admin&file=main">หน้าหลักผู้ดูแลระบบ</A> | <?php endif; ?><A HREF="?name=tkk6&file=tkk6cat<?=$scope_qs_html;?>">← กลับหน้าจัดการวันลาสะสม</A></B>
					<BR><BR>
<?php 
//////////////////////////////////////////// แสดงรายการข่าวสาร / ประชาสัมพันธ์ 
if($req_op == ""){
	if ($is_admin) {
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$limit = 7 ;
	$SUMPAGE = $db->num_rows(TB_TKK6_CAT,"id","");
	$page=intval($_GET['page'] ?? 1);
	if ($page < 1){
		$page=1;
	}
	$rt = $SUMPAGE%$limit ;
	$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
	$goto = ($page-1)*$limit ;
?>
 <form action="?name=admin&file=tkk6_cat&op=tkk6cat_del&action=multidel" name="myform" method="post">
 <table width="100%" cellspacing="2" cellpadding="1" >
  <tr bgcolor="#990000" height=25>
   <td width="44"><CENTER><font color="#FFFFFF"><B>Option</B></font></CENTER></td>
   <td><font color="#FFFFFF"><B>ชื่อสังกัด</B></font></td> 
<td><font color="#FFFFFF"><B>กลุ่ม</B></font></td>   
   <td><font color="#FFFFFF"><B>วันลาพักผ่อนสะสม</B></font></td>
   <td><font color="#FFFFFF"><B>สิทธิลาพักผ่อนปีนี้</B></font></td>   
  </tr>  
<?php 
$res['category'] = $db->select_query("SELECT * FROM ".TB_TKK6_CAT." ORDER BY sort ASC LIMIT $goto, $limit ");
$rows['category'] = $db->rows($res['category']);
$CATCOUNT = 0 ;
while ($arr['category'] = mysql_fetch_array($res['category'])){

    $CATCOUNT ++ ;
   //กำหนดการเปลี่ยนลำดับขึ้น
   $SETSORT_UP = $arr['category']['sort']-1;
   if($CATCOUNT == "1"){
	   $SETSORT_UP = "1" ;
   }
	//กำหนดการเปลี่ยนลำดับลง
   $SETSORT_DOWN = $arr['category']['sort']+1;
   if($CATCOUNT == $rows['category']){
	   $SETSORT_DOWN = $arr['category']['sort'] ;
   }
?>
    <tr>
     <td width="44">
      <a href="?name=admin&file=tkk6_cat&op=tkk6cat_edit&cat=<?php  echo $arr['category']['cat'];?>"><img src="images/admin/edit.gif" border="0" alt="แก้ไข" > <a href="javascript:Confirm('?name=admin&file=tkk6_cat&op=tkk6cat_del&id=<?php  echo $arr['category']['id'];?>','คุณมั่นใจในการลบหมวดหมู่นี้ ?');"><img src="images/admin/trash.gif"  border="0" alt="ลบ" ></a>
     </td> 
     <td><?php echo $arr['category']['category_name'];?></td>
  <td><?php echo $arr['category']['kom'] ?? '';?></td>
  <td><?php echo $arr['category']['cumulative'];?></td>
<td><?php echo $arr['category']['claim'];?></td>   
    </tr>
	<TR>
		<TD colspan="6" height="1" class="dotline"></TD>
	</TR>
<?php 
 } 
?>
 </table>
 
 </form><BR><BR>
<?php 
	SplitPage($page,$totalpage,"?name=admin&file=tkk6_cat");
	echo $ShowSumPages ;
	echo "<BR>";
	echo $ShowPages ;
	} else {
		echo $PermissionFalse;
	}
}
else if($req_op == "tkk6cat_add" AND $req_action == "add"){
	//////////////////////////////////////////// กรณีเพิ่ม Database
	if($is_admin ? CheckLevel($_SESSION['admin_user'], $req_op) : $is_leave_officer){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);

$db->add_db(TB_TKK6_CAT,array(
"yearla"=> (string)($_POST['YEARLA'] ?? ''),
"cat"=> (string)($_POST['CAT'] ?? ''),
"category_name"=> (string)($_POST['CATEGORY_NAME'] ?? ''),
"working"=> (string)($_POST['WORKING'] ?? ''),
"cumulative"=> (string)($_POST['CUMULATIVE'] ?? '0'),
"claim"=> (string)($_POST['CLAIM'] ?? '10'),
"post_date"=>"".TIMESTAMP."",
"update_date"=>"".TIMESTAMP.""
));
$db->closedb ();

		$ProcessOutput .= "<BR><BR>";
		if ($is_admin) {
			$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		} else {
			$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"><BR><BR>";
		}
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการบันทึกสิทธิวันลาพักผ่อนเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=tkk6&file=tkk6cat{$scope_qs_html}\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($req_op == "tkk6cat_add"){
	//////////////////////////////////////////// กรณีเพิ่ม Form
	if($is_admin ? CheckLevel($_SESSION['admin_user'], $req_op) : $is_leave_officer){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='{$req_id}' ");
		$arr['user'] = $res['user'] ? ($db->fetch($res['user']) ?: array()) : array();

		$res['yearla'] = $db->select_query("SELECT * FROM ".TB_YEARLA_CAT." ORDER BY id DESC LIMIT 1");
		$arr['yearla'] = $res['yearla'] ? ($db->fetch($res['yearla']) ?: array()) : array();
		$prev_year = intval($arr['yearla']['name'] ?? (date('Y') + 543)) - 1;
		$prev_year_esc = mysql_real_escape_string((string)$prev_year);
		$uid_cat_esc = mysql_real_escape_string((string)($arr['user']['id'] ?? $req_id));
		$res['category'] = $db->select_query("SELECT * FROM ".TB_TKK6_CAT." WHERE cat='{$uid_cat_esc}' AND yearla='{$prev_year_esc}' ORDER BY id DESC LIMIT 1 ");
		$arr['category'] = $res['category'] ? ($db->fetch($res['category']) ?: array()) : array();
		if (empty($arr['category'])) {
			$res_prev_any = $db->select_query("SELECT * FROM ".TB_TKK6_CAT." WHERE cat='{$uid_cat_esc}' ORDER BY id DESC LIMIT 1 ");
			$arr['category'] = $res_prev_any ? ($db->fetch($res_prev_any) ?: array()) : array();
		}

		$sql8 = "SELECT SUM(numpoi) AS tt8 FROM web_tkk6 WHERE cat='{$uid_cat_esc}' AND yearla='{$prev_year_esc}' AND la='พักผ่อน' AND comment1='อนุญาต'";
		$dbquery8 = mysql_query($sql8);
		$result8 = $dbquery8 ? (mysql_fetch_array($dbquery8) ?: array()) : array();
		$sumrest = (float)($result8['tt8'] ?? 0);
		$prev_cum = (float)($arr['category']['cumulative'] ?? 0);
		$prev_claim = (float)($arr['category']['claim'] ?? 0);
		$carry_calc = $prev_cum + $prev_claim - $sumrest;
		$default_cum = ($carry_calc > 20) ? (($prev_cum > 0) ? 20 : 0) : round($carry_calc, 1);
		$db->closedb();
?>
<FORM NAME="myform" METHOD=POST ACTION="?name=admin&file=tkk6_cat&op=tkk6cat_add&action=add&id=<?=$req_id;?><?=$scope_qs_html;?>" enctype="multipart/form-data">
<INPUT TYPE="hidden" NAME="SCOPE" VALUE="<?=$scope_param;?>">
<B>ชื่อหน่วยงาน:</B><BR>
<INPUT TYPE="hidden" NAME="YEARLA" size="5" value="<?=htmlspecialchars((string)($arr['yearla']['name'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
<INPUT TYPE="hidden" NAME="CAT" size="5" value="<?=intval($arr['user']['id'] ?? $req_id);?>">
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;ชื่อ <INPUT TYPE="hidden" NAME="CATEGORY_NAME" size="25" value="<?=htmlspecialchars((string)($arr['user']['category_name'] ?? ''), ENT_QUOTES, 'UTF-8');?>"><?=htmlspecialchars((string)($arr['user']['category_name'] ?? ''), ENT_QUOTES, 'UTF-8');?>
&nbsp;&nbsp;&nbsp;&nbsp;วันลาสะสม&nbsp;&nbsp;<INPUT TYPE="text" NAME="CUMULATIVE" size="5" value="<?=$default_cum;?>">
สิทธิการลาปีนี้&nbsp;&nbsp;<INPUT TYPE="text" NAME="CLAIM" size="5" value="10">
&nbsp;&nbsp;กลุ่ม<SELECT NAME="WORKING"><option></option>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['category_wg'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." ORDER BY id ");
while ($res['category_wg'] && ($arr_wg = $db->fetch($res['category_wg']))){

echo "<option value=\"".$arr_wg['level']."\" ";
		if($arr_wg['level'] == ($arr['user']['working'] ?? '')){echo " Selected";};
		echo ">".$arr_wg['category_name']."</option>";

}
$db->closedb ();
?>
</SELECT>
&nbsp;&nbsp;<input type="submit" value="เพิ่มรายการ" name="submit">
</FORM>
<BR><BR>
<?php 
	}else{
		//กรณีไม่ผ่าน
		echo  $PermissionFalse ;
	}
}
else if($req_op == "tkk6cat_edit" AND $req_action == "edit" ){
	//////////////////////////////////////////// กรณีแก้ไข Database Edit
	if($is_admin ? CheckLevel($_SESSION['admin_user'], $req_op) : $is_leave_officer){
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);	
$db->update_db(TB_TKK6_CAT,array(
"yearla"=> (string)($_POST['YEARLA'] ?? ''),
"cat"=> (string)($_POST['CAT'] ?? ''),
"category_name"=> (string)($_POST['CATEGORY_NAME'] ?? ''),
"working"=> (string)($_POST['WORKING'] ?? ''),
"cumulative"=> (string)($_POST['CUMULATIVE'] ?? '0'),
"claim"=> (string)($_POST['CLAIM'] ?? '10'),
"post_date"=>"".TIMESTAMP."",
"update_date"=>"".TIMESTAMP.""
		)," id='{$req_id}' ");
		$db->closedb ();

		$ProcessOutput .= "<BR><BR>";
		if ($is_admin) {
			$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		} else {
			$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"><BR><BR>";
		}
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการแก้ไขสิทธิวันลาพักผ่อนเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=tkk6&file=tkk6cat{$scope_qs_html}\">";
		$ProcessOutput .= "<A HREF=\"?name=tkk6&file=tkk6cat{$scope_qs_html}\"><B>กลับหน้า จัดการวันลาสะสม</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}


else if($req_op == "tkk6cat_edit" ){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if($is_admin ? CheckLevel($_SESSION['admin_user'], $req_op) : $is_leave_officer){

		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['yearla'] = $db->select_query("SELECT * FROM ".TB_YEARLA_CAT." ORDER BY id DESC LIMIT 1");
		$arr['yearla'] = $res['yearla'] ? ($db->fetch($res['yearla']) ?: array()) : array();
		$res['category'] = $db->select_query("SELECT * FROM ".TB_TKK6_CAT." WHERE id='{$req_id}' ");
		$arr['category'] = $res['category'] ? ($db->fetch($res['category']) ?: array()) : array();
		$edit_yr = !empty($arr['category']['yearla']) ? (string)$arr['category']['yearla'] : (string)($arr['yearla']['name'] ?? '');
?>

<FORM NAME="myform" METHOD=POST ACTION="?name=admin&file=tkk6_cat&op=tkk6cat_edit&action=edit&id=<?=$req_id;?><?=$scope_qs_html;?>" enctype="multipart/form-data">
<INPUT TYPE="hidden" NAME="SCOPE" VALUE="<?=$scope_param;?>">
<INPUT TYPE="hidden" NAME="YEARLA" size="5" value="<?=htmlspecialchars($edit_yr, ENT_QUOTES, 'UTF-8');?>">
<BR>
<INPUT TYPE="hidden" NAME="CAT" size="5" value="<?=htmlspecialchars((string)($arr['category']['cat'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
<BR>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;ชื่อ <INPUT TYPE="hidden" NAME="CATEGORY_NAME" size="25" value="<?=htmlspecialchars((string)($arr['category']['category_name'] ?? ''), ENT_QUOTES, 'UTF-8');?>"><?=htmlspecialchars((string)($arr['category']['category_name'] ?? ''), ENT_QUOTES, 'UTF-8');?>

&nbsp;&nbsp;&nbsp;&nbsp;วันลาสะสม&nbsp;&nbsp;<INPUT TYPE="text" NAME="CUMULATIVE" size="5" value="<?=htmlspecialchars((string)($arr['category']['cumulative'] ?? '0'), ENT_QUOTES, 'UTF-8');?>">

สิทธิลาพักผ่อนปีนี้&nbsp;&nbsp;<INPUT TYPE="text" NAME="CLAIM" size="5" value="<?=htmlspecialchars((string)($arr['category']['claim'] ?? '10'), ENT_QUOTES, 'UTF-8');?>">&nbsp;&nbsp;
<SELECT NAME="WORKING"><option></option>
<?php 
$res['category1'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." ORDER BY id ");
while ($res['category1'] && ($arr['category1'] = $db->fetch($res['category1']))){

echo "<option value=\"".$arr['category1']['level']."\" ";
		if($arr['category1']['level'] == ($arr['category']['working'] ?? '')){echo " Selected";};
		echo ">".$arr['category1']['category_name']."</option>";

}
$db->closedb ();
?>
</SELECT>

&nbsp;&nbsp;<input type="submit" value=" แก้ไข" name="submit">
</FORM>

<BR><BR>
<?php 
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($req_op == "tkk6cat_del" AND $req_action == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if($is_admin && CheckLevel($_SESSION['admin_user'], $req_op)){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$vid = intval($value);
			if ($vid <= 0) continue;
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$db->del(TB_TKK6_CAT," id='".$vid."' "); 
			$db->closedb ();

	//		@unlink("pageicon/".$arr[page][post_date].".jpg");
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบข้อมูลเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($req_op == "tkk6cat_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if($is_admin && CheckLevel($_SESSION['admin_user'], $req_op)){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->del(TB_TKK6_CAT," id='{$req_id}' "); 
		$db->closedb ();
//	@unlink("pageicon/".$_GET[prefix].".jpg");
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบข้อมูลเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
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