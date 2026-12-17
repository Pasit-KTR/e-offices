<?php 
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);
?>

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-2 border-bottom">
	<h4 class="mb-0 fw-bold text-dark">🏢 จัดการต้นสังกัด และ 📨 จัดการกลุ่มส่งหนังสือ</h4>
	<a href="?name=admin&amp;file=main" class="btn btn-outline-secondary btn-sm">&larr; หน้าหลักผู้ดูแลระบบ</a>
</div>
				<TABLE width="90%" Valign=top align=center cellSpacing=0 cellPadding=0 border=0 height=420>
				<TR>
					<TD Valign=top>
					<B><IMG SRC="images/icon/plus.gif" BORDER="0" ALIGN="absmiddle"> <A HREF="?name=admin&file=main">หน้าหลักผู้ดูแลระบบ</A> &nbsp;&nbsp;<A HREF="?name=admin&file=radab_cat"><IMG SRC="images/admin/open.gif"  BORDER="0" align="absmiddle"> รายการต้นสังกัด</A> &nbsp;&nbsp;&nbsp;<A HREF="?name=admin&file=radab_cat&op=radabcat_add"><IMG SRC="images/admin/book.gif"  BORDER="0" align="absmiddle"> เพิ่มสังกัด</A> &nbsp;&nbsp;&nbsp;
<?php 
//////////////////////////////////////////// แสดงรายการข่าวสาร / ประชาสัมพันธ์ 
if($_GET['op'] == ""){
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$limit = 7 ;
	$SUMPAGE = $db->num_rows(TB_RADAB_CAT,"id","");
	$page=$_GET['page'];
	if (empty($page)){
		$page=1;
	}
	$rt = $SUMPAGE%$limit ;
	$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
	$goto = ($page-1)*$limit ;
?>
 <form action="?name=admin&file=radab_cat&op=radabcat_del&action=multidel" name="myform" method="post">
 <table width="100%" cellspacing="2" cellpadding="1" >
  <tr bgcolor="#990000" height=25>
   <td width="10%"><CENTER><font color="#FFFFFF"><B>Option</B></font></CENTER></td>
   <td><font color="#FFFFFF"><B>ชื่อสังกัด</B></font></td>   
   <td width="10%"><font color="#FFFFFF"><B>level</B></font></td>
   
  </tr>  
<?php 
$res['category'] = $db->select_query("SELECT * FROM ".TB_RADAB_CAT." ORDER BY sort ASC LIMIT $goto, $limit ");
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
      <a href="?name=admin&file=radab_cat&op=radabcat_edit&id=<?php  echo $arr['category']['id'];?>"><img src="images/admin/edit.gif" border="0" alt="แก้ไข" > <a href="javascript:Confirm('?name=admin&file=radab_cat&op=radabcat_del&id=<?php  echo $arr['category']['id'];?>','คุณมั่นใจในการลบหมวดหมู่นี้ ?');"><img src="images/admin/trash.gif"  border="0" alt="ลบ" ></a>
     </td> 
     <td><A HREF="<?php echo $arr['category']['category_name'];?>" target="_blank"><?php echo $arr['category']['category_name'];?></A><?=$CommentIcon;?></td>
  <td><A HREF="<?php echo $arr['category']['category_name'];?>" target="_blank"><?php echo $arr['category']['level'];?></A></td>

    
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
	if ($totalpage > 1) {
		SplitPage($page,$totalpage,"?name=admin&file=radab_cat");
		echo $ShowPages ;
	}
?>
<HR style="margin:24px 0; border-top:2px solid #cbd5e1;">
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
	<h5 class="mb-0 fw-bold text-dark">📨 จัดการกลุ่มส่งหนังสือ</h5>
	<a href="?name=admin&amp;file=amp_cat&amp;op=workingcat_add" class="btn btn-primary btn-sm fw-semibold">+ เพิ่มกลุ่มของหน่วยงานที่ส่งหนังสือถึง</a>
</div>
<table width="100%" cellspacing="2" cellpadding="1">
	<tr bgcolor="#990000" height="25">
		<td width="100"><CENTER><font color="#FFFFFF"><B>แก้ไข/ลบ</B></font></CENTER></td>
		<td><font color="#FFFFFF"><B>ชื่อหน่วยงาน</B></font></td>
		<td><font color="#FFFFFF"><B>สถานะ</B></font></td>
		<td width="45"><font color="#FFFFFF"><B>level</B></font></td>
	</tr>
<?php
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res_amp = $db->select_query("SELECT * FROM ".TB_AMP_CAT." ORDER BY sort ASC");
while ($arr_amp = mysql_fetch_array($res_amp)) {
?>
	<tr>
		<td align="center">
			<a href="?name=admin&file=amp_cat&op=workingcat_edit&id=<?php echo $arr_amp['id'];?>"><img src="images/admin/edit.gif" border="0" alt="แก้ไข"></a>
			&nbsp;&nbsp;&nbsp;&nbsp;
			<a href="javascript:Confirm('?name=admin&file=amp_cat&op=workingcat_del&id=<?php echo $arr_amp['id'];?>','คุณมั่นใจในการลบหมวดหมู่นี้ ?');"><img src="images/delete.gif" border="0" alt="ลบ"></a>
		</td>
		<td>
			<?php if (($arr_amp['level'] ?? '') !== 'p1') { ?>
				<?php echo htmlspecialchars((string)$arr_amp['category_name'], ENT_QUOTES, 'UTF-8'); ?>
			<?php } else { ?>
				<font color="red"><?php echo htmlspecialchars((string)$arr_amp['category_name'], ENT_QUOTES, 'UTF-8'); ?></font>
			<?php } ?>
		</td>
		<td align="center">
			<?php if (($arr_amp['level'] ?? '') !== 'p1') { ?>
				ใช้งาน
			<?php } else { ?>
				<font color="red">ไม่ใช้งาน</font>
			<?php } ?>
		</td>
		<td align="center"><?php echo htmlspecialchars((string)$arr_amp['level'], ENT_QUOTES, 'UTF-8'); ?></td>
	</tr>
	<TR><TD colspan="4" height="1" class="dotline"></TD></TR>
<?php
}
?>
</table>
<?php
}
else if($_GET['op'] == "radabcat_add" AND $_GET['action'] == "add"){
	//////////////////////////////////////////// กรณีเพิ่ม Database
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
	//	require("includes/class.resizepic.php");

		//ทำการเพิ่มข้อมูลลงดาต้าเบส
$REF = TIMESTAMP ; 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD); 
$res['maxsort'] = $db->select_query("SELECT sort FROM ".TB_RADAB_CAT." ORDER BY sort DESC "); 
$arr['maxsort'] = mysql_fetch_array($res['maxsort']); 
$SORT = $arr['maxsort']['sort']+1 ; 
// ?????????????????
$db->add_db(TB_RADAB_CAT,array(
"category_name"=> $_POST['CATEGORY_NAME'],
"level"=> $_POST['LEVEL'],
"sort"=>$SORT
));
$db->closedb ();

		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการเพิ่มเมนู   เข้าสู่ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=radab_cat\"><B>กลับหน้า จัดการเมนู</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "radabcat_add"){
	//////////////////////////////////////////// กรณีเพิ่ม Form
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['category'] = $db->select_query("SELECT * FROM ".TB_RADAB_CAT." ORDER BY id DESC LIMIT 1 ");
		$arr['category'] = $db->fetch($res['category']);
		$db->closedb ();
	//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
	
		?>
<FORM NAME="myform" METHOD=POST ACTION="?name=admin&file=radab_cat&op=radabcat_add&action=add" enctype="multipart/form-data">
<B>ชื่อหน่วยงาน:</B><BR>
<INPUT TYPE="text" NAME="CATEGORY_NAME" size="50" >
<INPUT TYPE="hidden" NAME="LEVEL" size="50" VALUE="<?=$arr['category']['level']+1;?>">
<BR>
<input type="submit" value=" เพิ่มรายการ " name="submit"> <input type="reset" value=" เคลีย " name="reset">
</FORM>
<BR><BR>
<?php 
	}else{
		//กรณีไม่ผ่าน
		echo  $PermissionFalse ;
	}
}
else if($_GET['op'] == "radabcat_edit" AND $_GET['action'] == "edit" ){
	//////////////////////////////////////////// กรณีแก้ไข Database Edit
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['category'] = $db->select_query("SELECT * FROM ".TB_RADAB_CAT." ORDER BY id DESC LIMIT 1 ");
		$arr['category'] = $db->fetch($res['category']);
		$db->closedb ();

		//ทำการแก้ไขข้อมูลลงดาต้าเบส
//$REF = TIMESTAMP ; 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$db->update_db(TB_RADAB_CAT,array(
"category_name"=> $_POST['CATEGORY_NAME'],
		)," id=$_GET[id] ");
		$db->closedb ();

		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการแก้ไขเมนูสร้างเอง เข้าสู่ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=radab_cat\"><B>กลับหน้า จัดการเมนูสร้างเอง</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}


else if($_GET['op'] == "radabcat_edit" ){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
			//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['category'] = $db->select_query("SELECT * FROM ".TB_RADAB_CAT." WHERE id='".$_GET['id']."' ");
		$arr['category'] = $db->fetch($res['category']);
		$db->closedb ();
?>
<FORM NAME="myform" METHOD=POST ACTION="?name=admin&file=radab_cat&op=radabcat_edit&action=edit&id=<?=$_GET['id'];?>" enctype="multipart/form-data">
<B>ชื่อหน่วยงาน :</B><BR>
<INPUT TYPE="text" NAME="CATEGORY_NAME" size="50" value="<?=$arr['category']['category_name'];?>">
<BR>

<BR>
<input type="submit" value=" แก้ไข" name="submit"> <input type="reset" value=" เคลีย " name="reset">
</FORM>
<BR><BR>
<?php 
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "radabcat_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$db->del(TB_RADAB_CAT," id='".$value."' "); 
			$db->closedb ();

	//		@unlink("pageicon/".$arr[page][post_date].".jpg");
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเมนูสร้างเองเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "radabcat_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->del(TB_RADAB_CAT," id='".$_GET['id']."' "); 
		$db->closedb ();
//	@unlink("pageicon/".$_GET[prefix].".jpg");
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเมนูสร้างเองเรียบร้อยแล้ว</B></FONT><BR><BR>";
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