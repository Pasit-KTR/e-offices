<?php 
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);
?>
	<TABLE cellSpacing=0 cellPadding=0 width=100% height=500 border=0>
      <TBODY>
        <TR>
          <TD  vAlign=top>
				<TABLE width="1000" align=center cellSpacing=0 cellPadding=0 border=0>
					<TR>
						<TD>
						<B><IMG SRC="images/icon/plus.gif" BORDER="0" ALIGN="absmiddle"> <A HREF="?name=admin&file=main">หน้าหลักผู้ดูแลระบบ</A>
						<BR>
						<A HREF="?name=admin&file=position_category"><IMG SRC="images/admin/folders.gif"  BORDER="0" align="absmiddle"> รายการ</A> &nbsp;&nbsp;&nbsp;<A HREF="?name=admin&file=position_category&op=positioncat_add"><IMG SRC="images/admin/opendir.gif"  BORDER="0" align="absmiddle"> เพิ่มประเภทตำแหน่ง</A>
						<BR>
<?php 
//////////////////////////////////////////// แสดงรายการ
if($_GET['op'] == ""){
?>
<form action="?name=admin&file=posit_category&op=positcat_del&action=multidel" name="myform" method="post">
 <table width="100%" cellspacing="2" cellpadding="1" >
  <tr bgcolor="#990000" height=25>
   <td  width="20"><font color="#FFFFFF"><B><CENTER>แก้ไข</CENTER></B></font></td>
   <td width="500"><font color="#FFFFFF"><B>ประเภทตำแหน่ง</B></font></td>
   <td align="center" width="100"><font color="#FFFFFF"><B>เลขที่</B></font></td>
   <td align="center" width="100"><font color="#FFFFFF"><B>ลำดับ</B></font></td>
  </tr>  
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['positcat'] = $db->select_query("SELECT * FROM ".TB_POSITION_CAT."  ORDER BY   level ,category_name");
$rows['positcat'] = $db->rows($res['positcat']);
$CATCOUNT = 0 ;
	while ($arr['positcat'] = mysql_fetch_array($res['positcat'])){
	$row['sumposit'] = $db->num_rows(TB_POSITION_CAT,"id"," category=".$arr['positcat']['id']." ");

    $CATCOUNT ++ ;
   //กำหนดการเปลี่ยนลำดับขึ้น
   $SETSORT_UP = $arr['positcat']['sort']-1;
   if($CATCOUNT == "1"){
	   $SETSORT_UP = "1" ;
   }
	//กำหนดการเปลี่ยนลำดับลง
   $SETSORT_DOWN = $arr['positcat']['sort']+1;
   if($CATCOUNT == $rows['positcat']){
		$SETSORT_DOWN = $arr['positcat']['sort'] ;
   }

?>
    <tr>
     <td><a href="?name=admin&file=position_category&op=positioncat_edit&id=<?php  echo $arr['positcat']['id'];?>"><img src="images/admin/edit.gif" border="0" alt="แก้ไข" ></a></td> 
     <td width="550"><?php echo $arr['positcat']['category_name'];?></td>
	 <td align="center"><?php echo $arr['positcat']['level'];?></td>
     <td align="center"><A HREF="?name=admin&file=position_category&op=positioncat_edit&action=sort&setsort=<?php echo $SETSORT_UP ;?>&move=up&id=<?php  echo $arr['positcat']['id'];?>"><IMG SRC="images/icon/arrow_up.gif"  BORDER="0" ALT="เลื่อนขึ้น"></A>&nbsp;&nbsp;&nbsp;<A HREF="?name=admin&file=position_category&op=positioncat_edit&action=sort&setsort=<?php echo $SETSORT_DOWN ;?>&move=down&id=<?php  echo $arr['positcat']['id'];?>"><IMG SRC="images/icon/arrow_down.gif"  BORDER="0" ALT="เลื่อนลง"></A></td>
    </tr>
	<tr>
		<td colspan="5" height="1" class="dotline"></td>
	</tr>
<?php 
 }
$db->closedb ();
?>
 </table>
 </form>
<?php 
}
else if($_GET['op'] == "positioncat_add" AND $_GET['action'] == "add"){
	//////////////////////////////////////////// กรณีเพิ่ม Database
	if($_GET['op']){
		//เช็คว่า id ตอนนี้เป็นอะไร
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['positcat'] = $db->select_query("SELECT sort FROM ".TB_POSITION_CAT."  ORDER BY sort DESC ");
		$arr['positcat'] = mysql_fetch_array($res['positcat']);
		$SORTID = $arr['positcat']['sort']+1 ;
		//เพิ่มข้อมูลลงดาต้าเบส
		$db->add_db(TB_POSITION_CAT,array(
		"category_name"=>"".(htmlspecialchars($_POST['CATEGORY_NAME']))."",
		"level"=>"$_POST[LEVEL]",
		"school"=>"$_POST[SCHOOL]",
		"area"=>"$_POST[AREA]",
		"sort"=>"$SORTID"
		));
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการเพิ่มหมวดหมู่สาะระความรู้   เข้าสู่ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=position_category\"><B>กลับหน้า จัดการตำแหน่ง</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "positioncat_add"){
	//////////////////////////////////////////// กรณีเพิ่ม Form
	if($_GET['op']){
?>
<FORM METHOD=POST ACTION="?name=admin&file=position_category&op=positioncat_add&action=add">
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<B>ชื่อตำแหน่ง :</B><INPUT TYPE="text" NAME="CATEGORY_NAME" size="40">
<br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<B>ประเภท :</B>&nbsp;&nbsp;<INPUT TYPE="radio" NAME="LEVEL" size="40" value="1"> บริหาร &nbsp;&nbsp;<INPUT TYPE="radio" NAME="LEVEL" size="40" value="2"> เจ้าหน้าที่&nbsp;&nbsp;<INPUT TYPE="radio" NAME="LEVEL" size="40" value="3"> ลูกจ้าง,พนักงาน
<br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<B>หน่วยงาน:</B>&nbsp;&nbsp;<INPUT TYPE="checkbox" NAME="AREA" size="40" value="2" > เจ้าหน้าที่เขต&nbsp;<INPUT TYPE="checkbox" NAME="SCHOOL" size="40" value="1" > โรงเรียน&nbsp;<br>
<br>
&nbsp;&nbsp;&nbsp;<INPUT TYPE="submit" value="บันทึกรายการ">
</FORM>
<?php 
	}else{
		//กรณีไม่ผ่าน
		echo  $PermissionFalse ;
	}
}
else if($_GET['op'] == "positioncat_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไข Database
	if($_GET['op']){
		//แก้ไขข้อมูลลงดาต้าเบส
		$db->update_db(TB_POSITION_CAT,array(
		"category_name"=>"".htmlspecialchars($_POST['CATEGORY_NAME'])."",
		"level"=>"$_POST[LEVEL]",
		"school"=>"$_POST[SCHOOL]",
		"area"=>"$_POST[AREA]",
		)," id=".$_GET['id']." ");
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการแก้ไขหมวดหมู่สาระความรู้  เข้าสู่ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=position_category\"><B>กลับหน้า จัดการตำแหน่ง</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "positioncat_edit" AND $_GET['action'] == "sort"){
	//////////////////////////////////////////// Set Sort
	if($_GET['op']){
		//กรณีเลื่อนขึ้น
		if($_GET['move'] == "up"){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$q['SETD'] = "UPDATE ".TB_POSITION_CAT." SET sort = sort+1 WHERE sort = '".intval($_GET['setsort'])."' ";
			$sql['SETD'] = mysql_query ( $q['SETD'] ) or sql_error ( "db-query",mysql_error() );
			$db->closedb ();

			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$q['SETU'] = "UPDATE ".TB_POSITION_CAT." SET sort = '".$_GET['setsort']."' WHERE id = '".$_GET['id']."' ";
			$sql['SETU'] = mysql_query ( $q['SETU'] ) or sql_error ( "db-query",mysql_error() );
			$db->closedb ();
		}
		if($_GET['move'] == "down"){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$q['SETD'] = "UPDATE ".TB_POSITION_CAT." SET sort = sort-1 WHERE sort = '".intval($_GET['setsort'])."' ";
			$sql['SETD'] = mysql_query ( $q['SETD'] ) or sql_error ( "db-query",mysql_error() );
			$db->closedb ();

			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$q['SETU'] = "UPDATE ".TB_POSITION_CAT." SET sort = '".$_GET['setsort']."' WHERE id = '".$_GET['id']."' ";
			$sql['SETU'] = mysql_query ( $q['SETU'] ) or sql_error ( "db-query",mysql_error() );
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการแก้ไขหมวดหมู่สาระความรู้  เข้าสู่ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=position_category\"><B>กลับหน้า จัดการหมวดหมู่สาระความรุ็ </B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "positioncat_edit"){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if($_GET['op']){
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['positcat'] = $db->select_query("SELECT * FROM ".TB_POSITION_CAT." WHERE id='".$_GET['id']."' ");
		$arr['positcat'] = $db->fetch($res['positcat']);
		$db->closedb ();
?>
<FORM METHOD=POST ACTION="?name=admin&file=position_category&op=positioncat_edit&action=edit&id=<?=$_GET['id'];?>">
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<B>ชื่อตำแหน่ง :</B>&nbsp;&nbsp;<INPUT TYPE="text" NAME="CATEGORY_NAME" size="40" value="<?=$arr['positcat']['category_name'];?>">
<br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<B>ประเภท :</B>&nbsp;&nbsp;<INPUT TYPE="radio" NAME="LEVEL" size="40" value="1"> บริหาร &nbsp;&nbsp;<INPUT TYPE="radio" NAME="LEVEL" size="40" value="2"> เจ้าหน้าที่&nbsp;&nbsp;<INPUT TYPE="radio" NAME="LEVEL" size="40" value="3"> ลูกจ้าง,พนักงาน
<br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<B>หน่วยงาน:</B>&nbsp;&nbsp;<INPUT TYPE="checkbox" NAME="AREA" size="40" value="2"> เจ้าหน้าที่เขต&nbsp;<INPUT TYPE="checkbox" NAME="SCHOOL" size="40" value="1"> โรงเรียน&nbsp;
<br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<INPUT TYPE="submit" value="บันทึกแก้ไข">
</FORM>
<?php 
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "positioncat_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$db->del(TB_POSITION_CAT," id='".$value."' "); 
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบหมวดหมู่ผลงานทางวิชาการ/ประชาสัมพันธ์เรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=position_category\"><B>กลับหน้า จัดการหมวดหมู่ผลงานทางวิชาการ/ประชาสัมพันธ์</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "positioncat_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->del(TB_POSITION_CAT," id='".$_GET['id']."' "); 
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบหมวดหมู่สาระความรู้เรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=position_category\"><B>กลับหน้า จัดการหมวดหมู่สาระความรู้</B></A>";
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