<?php 
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);

$__sa_msg = '';
$__sa_err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mo_sa_action'])) {
	if (mo_form_token_ok('admin_staff_admins', (string)($_POST['mo_token'] ?? ''))) {
		$cur_ids = mo_staff_admin_ids();
		$act = trim((string)$_POST['mo_sa_action']);
		$tid = intval($_POST['staff_user_id'] ?? 0);
		if ($act === 'add' && $tid > 0) {
			$cur_ids[] = $tid;
			if (mo_staff_admin_save($cur_ids)) {
				$__sa_msg = 'เพิ่มสิทธิ์ผู้ดูแลระบบ (Admin) ให้บุคลากรเรียบร้อยแล้ว (ใช้ User เดียวล็อกอินได้ทั้งงานปกติและหน้า Admin)';
				mo_sec_audit_log('staff_admin_grant', (string)($_SESSION['admin_user'] ?? 'admin'), 'เพิ่มสิทธิ์ Admin ให้บุคลากร ID ' . $tid, 'admin');
			} else {
				$__sa_err = 'ไม่สามารถบันทึกไฟล์ includes/staff_admins.json ได้';
			}
		} elseif ($act === 'remove' && $tid > 0) {
			$new_ids = array_values(array_diff($cur_ids, array($tid)));
			if (mo_staff_admin_save($new_ids)) {
				$__sa_msg = 'ถอนสิทธิ์ผู้ดูแลระบบ (Admin) ของบุคลากรเรียบร้อยแล้ว';
				mo_sec_audit_log('staff_admin_revoke', (string)($_SESSION['admin_user'] ?? 'admin'), 'ถอนสิทธิ์ Admin บุคลากร ID ' . $tid, 'admin');
			} else {
				$__sa_err = 'ไม่สามารถบันทึกไฟล์ includes/staff_admins.json ได้';
			}
		}
	} else {
		$__sa_err = 'แบบฟอร์มหมดอายุ กรุณาลองใหม่อีกครั้ง';
	}
}
?>
	<TABLE cellSpacing=0 cellPadding=0 width=100% height=420 border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
		  <!-- Admin -->
		  &nbsp;&nbsp;<IMG SRC="images/menu/textmenu_admin.gif" BORDER="0"><BR>
				<TABLE width="90%" align=center cellSpacing=0 cellPadding=0 border=0>
				<TR>
					<TD>
					<B><IMG SRC="images/icon/plus.gif" BORDER="0" ALIGN="absmiddle"> <A HREF="?name=admin&file=main">หน้าหลัก</A> &nbsp;&nbsp;
					<A HREF="?name=admin&file=user"><IMG SRC="images/admin/admins.gif"  BORDER="0" align="absmiddle"> รายการผู้ดูใช้งาน</A> &nbsp;&nbsp;&nbsp;<A HREF="?name=admin&file=user&op=admin_add"><IMG SRC="images/admin/user.gif"  BORDER="0" align="absmiddle"> เพิ่มผู้ดูแลระบบ</A> &nbsp;&nbsp;&nbsp;<A HREF="?name=admin&file=groups"><IMG SRC="images/admin/keys.gif"  BORDER="0" align="absmiddle"> ระดับของผู้ใช้งาน</A> &nbsp;&nbsp;&nbsp;<A HREF="?name=admin&file=groups&op=group_add"><IMG SRC="images/admin/share.gif"  BORDER="0" align="absmiddle"> เพิ่มระดับของผู้ใช้งาน</A>
<!-- แสดงผลรายการผู้ดูแลระบบ -->
<?php 
//////////////////////////////////////////// แสดงรายชื่อผู้ดูแลระบบ
if($_GET['op'] == ""){
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$__sa_ids = mo_staff_admin_ids();
$__sa_tok = mo_form_token_new('admin_staff_admins');
$__all_staff = array();
$__res_st = $db->select_query("SELECT id, username, category_name, posit FROM " . TB_user . " WHERE level > 1 AND status = '1' ORDER BY working ASC, id ASC");
if ($__res_st) {
	while ($__sr = $db->fetch($__res_st)) $__all_staff[intval($__sr['id'])] = $__sr;
}
?>
<div class="my-3">
<?php
mo_ui_alert($__sa_msg, 'success');
mo_ui_alert($__sa_err, 'danger');
mo_ui_card_start('ผู้ดูแลระบบแบบ User เดียว (กำหนดสิทธิ์ Admin ให้บุคลากร ไม่ต้องแยก 2 บัญชี)');
?>
	<p class="small text-muted mb-3">บุคลากรที่ได้รับสิทธิ์ด้านล่างสามารถล็อกอินด้วยชื่อผู้ใช้ปกติเพียงบัญชีเดียว (ทั้งรหัสผ่านและ Telegram) เพื่อใช้งานเอกสารปกติ และกดปุ่ม <strong>Admin</strong> บนแถบเมนูด้านบนเพื่อเข้าจัดการระบบได้ทันที (ยังคงต้องยืนยัน Admin PIN เพื่อความปลอดภัย)</p>

	<form method="post" action="?name=admin&amp;file=user" class="row g-2 align-items-center mb-3">
		<input type="hidden" name="mo_token" value="<?=mo_e($__sa_tok);?>">
		<input type="hidden" name="mo_sa_action" value="add">
		<div class="col-12 col-md-8">
			<select name="staff_user_id" class="form-select form-select-sm" required>
				<option value="">-- เลือกบุคลากรที่ต้องการให้สิทธิ์ผู้ดูแลระบบ (Admin) --</option>
				<?php foreach ($__all_staff as $__sid => $__sr) {
					if (in_array($__sid, $__sa_ids, true)) continue;
				?>
					<option value="<?=$__sid;?>"><?=mo_e(($__sr['category_name'] ?? '') . ' (' . ($__sr['username'] ?? '') . ')' . (!empty($__sr['posit']) ? ' — ' . $__sr['posit'] : ''));?></option>
				<?php } ?>
			</select>
		</div>
		<div class="col-12 col-md-4">
			<button type="submit" class="btn btn-primary btn-sm fw-semibold w-100">+ เพิ่มสิทธิ์ Admin (User เดียว)</button>
		</div>
	</form>

	<?php if (empty($__sa_ids)) { ?>
		<div class="small text-muted text-center py-2 bg-light rounded border">ยังไม่ได้กำหนดบุคลากรเป็น Admin แบบ User เดียว</div>
	<?php } else {
		mo_ui_table_start(array('ชื่อผู้ใช้', 'ชื่อ - นามสกุล / ตำแหน่ง', array('label' => 'จัดการ', 'class' => 'text-center', 'width' => '110')), 'table table-sm table-bordered table-hover align-middle mb-0 small');
		foreach ($__sa_ids as $__sid) {
			$__sr = isset($__all_staff[$__sid]) ? $__all_staff[$__sid] : null;
	?>
		<tr>
			<td class="fw-semibold font-monospace"><?=mo_e($__sr ? ($__sr['username'] ?? '-') : ('ID #' . $__sid));?></td>
			<td>
				<div class="fw-semibold"><?=mo_e($__sr ? ($__sr['category_name'] ?? '-') : 'ไม่พบข้อมูลบุคลากร');?></div>
				<?php if ($__sr && !empty($__sr['posit'])) { ?><div class="text-muted" style="font-size:11.5px;"><?=mo_e($__sr['posit']);?></div><?php } ?>
			</td>
			<td class="text-center">
				<form method="post" action="?name=admin&amp;file=user" class="m-0 d-inline">
					<input type="hidden" name="mo_token" value="<?=mo_e($__sa_tok);?>">
					<input type="hidden" name="mo_sa_action" value="remove">
					<input type="hidden" name="staff_user_id" value="<?=$__sid;?>">
					<button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2" onclick="return confirm('ยืนยันถอนสิทธิ์ Admin ของบุคลากรนี้?');">ถอนสิทธิ์</button>
				</form>
			</td>
		</tr>
	<?php
		}
		mo_ui_table_end();
	}
	mo_ui_card_end();
	?>
</div>
<div class="small fw-bold text-secondary mb-1">บัญชีผู้ดูแลระบบเดิมในตาราง TB_ADMIN (บัญชีสำรอง / Root)</div>
<?php
$limit = 10 ;
$SUMPAGE = $db->num_rows(TB_ADMIN,"id","");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;
?>
 <form action="?name=admin&file=user&op=admin_del&action=multidel" name="myform" method="post">
 <table width="100%" cellspacing="2" cellpadding="1" >
  <tr bgcolor="#990000" height=25>
   <td><font color="#FFFFFF"><B><CENTER>Option</CENTER></B></font></td>
   <td><font color="#FFFFFF"><B>ชื่อผู้ใช้</B></font></td>
   <td><font color="#FFFFFF"><B>ชื่อ - นามสกุล</B></font></td>
   <td><font color="#FFFFFF"><B>Email</B></font></td>
   <td><font color="#FFFFFF"><B>Level</B></font></td>
   <td><font color="#FFFFFF"><B><CENTER>Check</CENTER></B></font></td>
  </tr>  
<?php 
$res['user'] = $db->select_query("SELECT * FROM ".TB_ADMIN." WHERE status='1' ORDER BY id DESC LIMIT $goto, $limit ");
while($arr['user'] = $db->fetch($res['user'])){
	$res['groups'] = $db->select_query("SELECT * FROM ".TB_ADMIN_GROUP." WHERE id='".$arr['user']['level']."' ");
	$arr['groups'] = $db->fetch($res['groups']);
?>
    <tr>
     <td width="44">
      <a href="?name=admin&file=user&op=admin_edit&id=<?php  echo $arr['user']['id'];?>"><img src="images/icon/edit.gif" border="0" alt="แก้ไข" ></a> 
      <a href="javascript:Confirm('?name=admin&file=user&op=admin_del&id=<?php  echo $arr['user']['id'];?>','คุณมั่นใจในการลบชื่อผู้ใช้ : <?php echo $arr['user']['username'];?>');"><img src="images/icon/trash.gif"  border="0" alt="ลบ" ></a>
     </td> 
     <td><?php echo $arr['user']['username'];?></td>
     <td ><?php  echo $arr['user']['name'];?></td>
     <td ><?php  echo $arr['user']['email'];?></td>
     <td ><?php  echo $arr['groups']['name'];?></td>
     <td  align="center" width="40"><input type="checkbox" name="list[]" value="<?php  echo $arr['user']['id'];?>"></td>
    </tr>
	<TR>
		<TD colspan="6" height="1" class="dotline"></TD>
	</TR>
<?php 
 } 
?>
 </table>
 <div align="right">
 <input type="button" name="CheckAll" value="Check All" onclick="checkAll(document.myform)" >
 <input type="button" name="UnCheckAll" value="Uncheck All" onclick="uncheckAll(document.myform)" >
 <input type="submit" value="Delete" onclick="return delConfirm(document.myform)">
 </div>
 </form><BR><BR>
<?php 
	SplitPage($page,$totalpage,"?name=admin&file=user");
	echo $ShowSumPages ;
	echo "<BR>";
	echo $ShowPages ;
	echo "<BR><BR>";



}
else if($_GET['op'] == "admin_add" AND $_GET['action'] == "add"){
	//////////////////////////////////////////// กรณีเพิ่ม User Admin Database
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	//ตรวจสอบมี user นี้หรือยัง
	$res['admin'] = $db->select_query("SELECT id FROM ".TB_ADMIN." WHERE username='".mysql_real_escape_string((string)($_POST['USERNAME'] ?? ''))."' ");
	$rows['admin'] = $db->rows($res['admin']); 
	$db->closedb ();
		if($rows['admin']){
			$ProcessOutput .= "<BR><BR>";
			$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\"><BR><BR>";
			$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ชื่อผู้ดูแลระบบ : ".$_POST['USERNAME']." มีในระบบแล้วไม่สามารถเพิ่มได้</B></FONT><BR><BR>";
			$ProcessOutput .= "<A HREF=\"javascript:history.go(-1);\"><B>กลับไปแก้ไข</B></A>";
			$ProcessOutput .= "</CENTER>";
			$ProcessOutput .= "<BR><BR>";
		}else{
		require("includes/class.resizepic.php");
		$FILE = $_FILES['FILE'];
		$namepic=$_FILES['FILE']['tmp_name'];
		$namepic_name=$_FILES['FILE']['name'];
		$namepic_size=$_FILES['FILE']['size'];
		$namepic_type=$_FILES['FILE']['type'];

		if (( $FILE['type']!="image/gif" ) AND ($FILE['type']!="image/jpg") AND ($FILE['type']!="image/jpeg") AND ($FILE['type']!="image/pjpeg")){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณาใช้ไฟล์นามสกุล jpg เท่านั้น')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.go(-1)</script>";
		//	echo "$namepic_name<br>";
			exit();
		}else{
			$filepic=$FILE['tmp_name'];
			@copy ($FILE['tmp_name'] , "adminicon/".TIMESTAMP."_$namepic_name");
	//		$original_image = "images/personnel/".$filepic.".jpg" ;
//			$desired_width = _Iuser_W ;
//			$desired_height = _Iuser_H ;
	//		$image = new hft_image($original_image);
	//		$image->resize($desired_width, $desired_height, '0');
	//		$image->output_resized("images/personnel/".$filepic.".jpg", "JPG");
		}
			//ทำการเพิ่มข้อมูลลงดาต้าเบส
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$db->add_db(TB_ADMIN,array(
				"username"=>"$_POST[USERNAME]",
				"password"=>"".md5($_POST['PASSWORD'])."",
				"name"=>"$_POST[NAME]",
				"email"=>"$_POST[EMAIL]",
				"level"=>"$_POST[LEVEL]",
				"status"=>"$_POST[STATUS]",
				"picture"=>"".TIMESTAMP."_$namepic_name"
			));
			$db->closedb ();
			$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"><BR><BR>";
			$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการเพิ่ม : ".$_POST['USERNAME']." เข้าสู่ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
			$ProcessOutput .= "<A HREF=\"?name=admin&file=tkk1_category&op=tkk1cat_add\"><B>เพิ่มข้อมูลเพื่อกำหนดการเข้าใช้งาน</B></A>";
			$ProcessOutput .= "</CENTER>";
			$ProcessOutput .= "<BR><BR>";
		}
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "admin_add"){
	//////////////////////////////////////////// กรณีเพิ่ม User Admin Form
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
?>
<FORM METHOD=POST ACTION="?name=admin&file=user&op=admin_add&action=add&id=<?=$_GET['id'];?>" enctype="multipart/form-data" name="add">
<B>ชื่อผู้ใช้ :</B><BR>
<INPUT TYPE="text" NAME="USERNAME" size="40"><BR>
<B>รหัสผ่าน :</B><BR>
<INPUT TYPE="password" NAME="PASSWORD" size="40"><BR>
<B>ชื่อ-สกุล:</B><BR>
<INPUT TYPE="text" NAME="NAME" size="40"><BR>
<B>Email :</B><BR>
<INPUT TYPE="text" NAME="EMAIL" size="40"><BR>
<INPUT TYPE="hidden" NAME="STATUS" VALUE="1"size="40"><BR>
<INPUT TYPE="hidden" NAME="LEVEL" VALUE="1"size="40"><BR>
<B>รูปภาพ :</B><BR>
<INPUT TYPE="file" name="FILE" onpropertychange="view01.src=FILE.value;" size="40"><BR>
<INPUT TYPE="submit" value=" เพิ่มผู้ดูแลระบบ ">
</FORM>
<?php 
	}else{
		//กรณีไม่ผ่าน
		echo  $PermissionFalse ;
	}
}
else if($_GET['op'] == "admin_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไข User Admin Database Edit
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	//ตรวจสอบมี user นี้หรือยัง
	$res['admin'] = $db->select_query("SELECT id FROM ".TB_ADMIN." WHERE username='".mysql_real_escape_string((string)($_POST['USERNAME'] ?? ''))."' ");
	$rows['admin'] = $db->rows($res['admin']); 
	$db->closedb ();
		if($rows['admin'] AND ($_POST['USERNAME'] != $_POST['USERNAME_OLD'])){
			$ProcessOutput .= "<BR><BR>";
			$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\"><BR><BR>";
			$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ชื่อผู้ดูแลระบบ : ".$_POST['USERNAME']." มีในระบบแล้วไม่สามารถเพิ่มได้</B></FONT><BR><BR>";
			$ProcessOutput .= "<A HREF=\"javascript:history.go(-1);\"><B>กลับไปแก้ไข</B></A>";
			$ProcessOutput .= "</CENTER>";
			$ProcessOutput .= "<BR><BR>";
		}else{
			if($_POST['PASSWORD']){
				$NewPass = md5($_POST['PASSWORD']);
			}else{
				$NewPass = $_POST['oldpass'];
			}

		if ($_FILES['FILE']['tmp_name'] !="") {
		require("includes/class.resizepic.php");
		$FILE = $_FILES['FILE'];
		$namepic=$_FILES['FILE']['tmp_name'];
		$namepic_name=$_FILES['FILE']['name'];
		$namepic_size=$_FILES['FILE']['size'];
		$namepic_type=$_FILES['FILE']['type'];

		if (( $FILE['type']!="image/gif" ) AND ($FILE['type']!="image/jpg") AND ($FILE['type']!="image/jpeg") AND ($FILE['type']!="image/pjpeg")){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณาใช้ไฟล์นามสกุล jpg เท่านั้น')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.go(-1)</script>";
		//	echo "$namepic_name<br>";
			exit();
		}else{
			$filepic=$FILE['tmp_name'];
			@copy ($FILE['tmp_name'] , "adminicon/".TIMESTAMP."_$namepic_name");
	//		$original_image = "images/personnel/".$filepic.".jpg" ;
//			$desired_width = _Iuser_W ;
//			$desired_height = _Iuser_H ;
	//		$image = new hft_image($original_image);
	//		$image->resize($desired_width, $desired_height, '0');
	//		$image->output_resized("images/personnel/".$filepic.".jpg", "JPG");
		}	
			//ทำการเพิ่มข้อมูลลงดาต้าเบส
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$db->update_db(TB_ADMIN,array(
				"username"=>"$_POST[USERNAME]",
				"password"=>"$NewPass",
				"name"=>"$_POST[NAME]",
				"email"=>"$_POST[EMAIL]",
				"level"=>"$_POST[LEVEL]",
				"picture"=>"".TIMESTAMP."_$namepic_name"
			)," id='$_GET[id]' ");

		} else {
			//ทำการเพิ่มข้อมูลลงดาต้าเบส
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$db->update_db(TB_ADMIN,array(
				"username"=>"$_POST[USERNAME]",
				"password"=>"$NewPass",
				"name"=>"$_POST[NAME]",
				"email"=>"$_POST[EMAIL]",
				"level"=>"$_POST[LEVEL]"
			)," id='$_GET[id]' ");
		}
			$db->closedb ();
			$ProcessOutput .= "<BR><BR>";
			$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
			$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการแก้ไขผู้ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
			$ProcessOutput .= "<A HREF=\"?name=admin&file=user\"><B>กลับหน้า จัดการผู้ดูแลระบบ</B></A>";
			$ProcessOutput .= "</CENTER>";
			$ProcessOutput .= "<BR><BR>";

		}


	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "admin_edit"){
	//////////////////////////////////////////// กรณีแก้ไข User Admin Edit Form
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
		//ดึงค่าของผู้ดูแลระบบออกมา
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['admin'] = $db->select_query("SELECT * FROM ".TB_ADMIN." WHERE id='".$_GET['id']."' ");
		$arr['admin'] = $db->fetch($res['admin']);
		$db->closedb ();
		//ไม่ให้อัพเดทตัวเอง
		if($_SESSION['admin_user'] == $arr['admin']['username']){
			$Readonly = " readonly ";
		}
?>
<FORM METHOD=POST ACTION="?name=admin&file=user&op=admin_edit&action=edit&id=<?=$_GET['id'];?>" enctype="multipart/form-data" name="edit">
<B>ชื่อผู้ใช้ :</B><BR>
<INPUT TYPE="text" NAME="USERNAME" size="40" VALUE="<?=$arr['admin']['username'];?>"><BR><INPUT TYPE="hidden" NAME="USERNAME_OLD" VALUE="<?=$arr['admin']['username'];?>">
<B>รหัสผ่าน :</B><BR>
<INPUT TYPE="password" NAME="PASSWORD" size="40" VALUE="" ><BR>
<B>ชื่อ - นามสกุล :</B><BR>
<INPUT TYPE="text" NAME="NAME" size="40" VALUE="<?=$arr['admin']['name'];?>"><BR>
<B>Email :</B><BR>
<INPUT TYPE="text" NAME="EMAIL" size="40" VALUE="<?=$arr['admin']['email'];?>">
<INPUT TYPE="hidden" NAME="LEVEL" size="40" VALUE="1"><BR><BR>
<BR><BR>
<B>รูปภาพ :</B><BR>
<INPUT TYPE="file" name="FILE" onpropertychange="view01.src=FILE.value;" size="40"><BR>
<INPUT TYPE="submit" value=" แก้ไขผู้ดูแลระบบ "><INPUT TYPE="hidden" NAME="oldpass" value="<?=$arr['admin']['password'];?>">
</FORM>
<?php 
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "admin_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ User Admin Multi
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$vid = intval($value);
			if ($vid <= 0) continue;
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$db->del(TB_ADMIN," id='".$vid."' "); 
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบรายการผู้ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=user\"><B>กลับหน้า จัดการผู้ดูแลระบบ</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "admin_del"){
	//////////////////////////////////////////// กรณีลบ User Admin Form
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['admin'] = $db->select_query("SELECT * FROM ".TB_ADMIN." WHERE id='".$_GET['id']."' ");
		$arr['admin'] = $db->fetch($res['admin']);
		$picture=$arr['admin']['picture'];
		if (empty($picture)){
		//unlink("images/stupic/".$picture."");
		} else {
		unlink("adminicon/".$picture."");
		}

		$db->del(TB_ADMIN," id='".$_GET['id']."' "); 

		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบผู้ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=user\"><B>กลับหน้า จัดการผู้ดูแลระบบ</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "minepass_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไขข้อมูลส่วนตัว
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
			if(!$_POST['USERNAME'] OR !$_POST['NAME'] OR !$_POST['EMAIL']){
				$ProcessOutput .= "<BR><BR>";
				$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\"><BR><BR>";
				$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>กรุณากรอกข้อมูลต่างๆให้ครบถ้วน</B></FONT><BR><BR>";
				$ProcessOutput .= "<A HREF=\"javascript:history.go(-1);\"><B>กลับไปแก้ไข</B></A>";
				$ProcessOutput .= "</CENTER>";
				$ProcessOutput .= "<BR><BR>";
			}else{
				$Admin_User = $_SESSION['admin_user'];
				$__pw_changed = ((string)($_POST['PASSWORD'] ?? '') !== '');
				if($__pw_changed){
					$NewPass = md5($_POST['PASSWORD']);
					$URLre = "index.php";
				}else{
					$NewPass = $_POST['oldpass'];
					$URLre = "?name=admin&file=main";
				}
				//ทำการแก้ไขข้อมูลลงดาต้าเบส
				$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
				$db->update_db(TB_ADMIN,array(
					"username"=>"$_POST[USERNAME]",
					"password"=>"$NewPass",
					"name"=>"$_POST[NAME]",
					"email"=>"$_POST[EMAIL]"
				)," username='$Admin_User' ");
				$db->closedb ();
				if ($__pw_changed) {
					mo_clear_auth_session($Admin_User);
				}
				$ProcessOutput .= "<BR><BR>";
				$ProcessOutput .= "<CENTER><A HREF=\"".$URLre."\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
				if ($__pw_changed) {
					$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>เปลี่ยนรหัสผ่านเรียบร้อยแล้ว ระบบกำลังออกจากระบบอัตโนมัติ กรุณาเข้าสู่ระบบใหม่</B></FONT><BR><BR>";
					$ProcessOutput .= "<A HREF=\"index.php\"><B>เข้าสู่ระบบใหม่ทันที</B></A>";
					$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"2;url=index.php\">";
				} else {
					$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการแก้ไขข้อมูลเรียบร้อยแล้ว</B></FONT><BR><BR>";
					$ProcessOutput .= "<A HREF=\"".$URLre."\"><B>กลับไปหน้าดูแลระบบ</B></A>";
				}
				$ProcessOutput .= "</CENTER>";
				$ProcessOutput .= "<BR><BR>";
		}
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "minepass_edit"){
	//////////////////////////////////////////// กรณีแก้ไขข้อมูลส่วนตัว
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
		//ดึงค่าของผู้ดูแลระบบออกมา
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['admin'] = $db->select_query("SELECT * FROM ".TB_ADMIN." WHERE username='".$_SESSION['admin_user']."' ");
		$arr['admin'] = $db->fetch($res['admin']);
		$db->closedb ();
?>
<FORM METHOD=POST ACTION="?name=admin&file=user&op=minepass_edit&action=edit" enctype="multipart/form-data" name="edit">
<B>ชื่อผู้ใช้ :</B><BR>
<INPUT TYPE="text" NAME="USERNAME" size="40" VALUE="<?=$arr['admin']['username'];?>" readonly style="color=#FF0000;"><BR>
<B>รหัสผ่าน :</B><BR>
<INPUT TYPE="password" NAME="PASSWORD" size="40" VALUE=""><BR>
<B>ชื่อ - นามสกุล :</B><BR>
<INPUT TYPE="text" NAME="NAME" size="40" VALUE="<?=$arr['admin']['name'];?>"><BR>
<B>Email :</B><BR>
<INPUT TYPE="text" NAME="EMAIL" size="40" VALUE="<?=$arr['admin']['email'];?>"><BR>
<INPUT TYPE="submit" value=" แก้ไขข้อมูลส่วนตัว "><INPUT TYPE="hidden" NAME="oldpass" value="<?=$arr['admin']['password'];?>">
</FORM>
<?php 
	}else{
		//กรณีไม่ผ่าน
		echo $PermissionFalse ;
	}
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