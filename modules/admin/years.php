<?php 
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);
?>
	<TABLE cellSpacing=0 cellPadding=0 width=100% height=420 border=0>
      <TBODY>
        <TR>
			<TD align=center Valign=top><A HREF="?name=admin&file=main3"><B>กลับหน้าจัดการระบบ</b></A>
				<TABLE width="300" align=center cellSpacing=0 cellPadding=0 border=0>
				<TR>
					<TD height="1" class="dotline"align=center> <a href="?name=admin&file=years&op=tkk6_add"><b>เพิ่มปีสารบรรณ<B></a> </TD>
				</TR>
				<TR>
					<TD>
<?php 
//////////////////////////////////////////// แสดงรายการ
if($_GET['op'] == ""){
?>
 <table width="100%" cellspacing="2" cellpadding="1" >
  <tr bgcolor="#990000" height=25>
   <td align=center><font color="#FFFFFF"><B><CENTER>ลบ</CENTER></B></font></td>
   <td align=center><font color="#FFFFFF"><B>ปีงบสารบรรณ</B></font></td>
  </tr>  
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['yearcat'] = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." ORDER BY id DESC ");
$rows['yearcat'] = $db->rows($res['yearcat']);

while ($arr['yearcat'] = mysql_fetch_array($res['yearcat'])){
$row['sumyearlala'] = $db->num_rows(TB_YEAR,"id"," category=".$arr['yearcat']['id']." ");
?>
    <tr>
     <td width="50" align=center>
    <a href="javascript:Confirm('?name=admin&file=years&op=tkk6_del&id=<?php  echo $arr['yearcat']['id'];?>','คุณมั่นใจในการลบหมวดหมู่นี้ ?');"><img src="images/delete.gif"  border="0" alt="ลบ" ></a>
     </td> 
     <td align=center><?php echo $arr['yearcat']['name'];?></td>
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

else if($_GET['op'] == "tkk6_add" AND $_GET['action'] == "add"){
	//////////////////////////////////////////// กรณีแก้ไข Database
	if($_GET['op']){
		//แก้ไขข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->add_db(TB_YEARS_CAT,array(
			"name"=>$_POST['NAME'],
			"level"=> $_POST['LEVEL']
			));
			$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการแก้ไขหมวดหมู่สาระความรู้  เข้าสู่ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=admin&file=years\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk6_add"){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if($_GET['op']){
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$_GET['id']."' ");
		$arr['user'] = $db->fetch($res['user']);
		$res['category'] = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." ORDER BY id DESC LIMIT 1");
		$arr['category'] = $db->fetch($res['category']);
		$db->closedb ();
?>
<FORM NAME="form1"METHOD=POST ACTION="?name=admin&file=years&op=tkk6_add&action=add" enctype="multipart/form-data">
<TR>
<TD>
<B>ปีสารบรรณ :</B>
</TD>
<TD>
<INPUT TYPE="text" NAME="NAME" size="10" value="<?=$arr['category']['name']+1;?>"> &nbsp;&nbsp;<input type="hidden" name="LEVEL"  id="status" value="1">
</TD>
<TD>
<INPUT TYPE="submit" value=" บันทึก ">
</TD>
</FORM>

<?php 
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk6_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$db->del(TB_YEARS_CAT," id='".intval($value)."' "); 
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
else if($_GET['op'] == "tkk6_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->del(TB_YEARS_CAT," id='".intval($_GET['id'])."' "); 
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