<?php 
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);
?>
	<TABLE cellSpacing=0 cellPadding=0 width=100% height=500 border=0>
      <TBODY>
        <TR>
          <TD  vAlign=top>
						<B><IMG SRC="images/icon/plus.gif" BORDER="0" ALIGN="absmiddle"> <A HREF="?name=admin&file=main">หน้าหลักผู้ดูแลระบบ</A>&nbsp;&nbsp;&nbsp;
						<A HREF="?name=admin&file=tabaincar"><IMG SRC="images/admin/folders.gif"  BORDER="0" align="absmiddle"> รายการ</A> &nbsp;&nbsp;&nbsp;<A HREF="?name=admin&file=tabaincar&op=workcat_add"><IMG SRC="images/admin/opendir.gif"  BORDER="0" align="absmiddle"> เพิ่มทะเบียนรถ</A>
				<TABLE width="98%" align=center cellSpacing=0 cellPadding=0 border=0>
					<TR>
						<TD>
<?php 
//////////////////////////////////////////// แสดงรายการ
if($_GET['op'] == ""){
?>
<form action="?name=admin&file=tabaincar&op=workcat_del&action=multidel" name="myform1" method="post">
 <table width="100%" cellspacing="2" cellpadding="1" >
  <tr bgcolor="#990000" height=25>
   <td  width="20"><font color="#FFFFFF"><B><CENTER>แก้ไข</CENTER></B></font></td>
   <td width="500"><font color="#FFFFFF"><B>หมายเลขทะเบียนรถยนต์</B></font></td>
   <td align="center" width="100"><font color="#FFFFFF"><B>คันที่</B></font></td>
   <td align="center" width="100"><font color="#FFFFFF"><B>ลำดับ</B></font></td>
  </tr>  
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['tabaincar'] = $db->select_query("SELECT * FROM ".TB_TABAINCAR." WHERE status='1' ORDER BY sort ");
$rows['tabaincar'] = $db->rows($res['tabaincar']);
$CATCOUNT = 0 ;
while ($arr['tabaincar'] = mysql_fetch_array($res['tabaincar'])){
	$row['sumtabaincar'] = $db->num_rows(TB_TABAINCAR,"id"," category=".$arr['tabaincar']['id']." ");

    $CATCOUNT ++ ;
   //กำหนดการเปลี่ยนลำดับขึ้น
   $SETSORT_UP = $arr['tabaincar']['sort']-1;
   if($CATCOUNT == "1"){
	   $SETSORT_UP = "1" ;
   }
	//กำหนดการเปลี่ยนลำดับลง
   $SETSORT_DOWN = $arr['tabaincar']['sort']+1;
   if($CATCOUNT == $rows['tabaincar']){
	   $SETSORT_DOWN = $arr['tabaincar']['sort'] ;
   }

?>
    <tr>
     <td>
      <a href="?name=admin&file=tabaincar&op=workcat_edit&id=<?php  echo $arr['tabaincar']['id'];?>"><img src="images/admin/edit.gif" border="0" alt="แก้ไข" ></a>
     </td> 
     <td width="550"><?php echo $arr['tabaincar']['name'];?></td>
	 <td align="center"><?php echo $arr['tabaincar']['id'];?></td>
     <td align="center">
	 				  <a href="?name=admin&file=tabaincar&op=tkk2_del&id=<?php  echo intval($arr['tabaincar']['id']);?>" onclick="return confirm('คุณมั่นใจในการลบทะเบียนรถ <?=htmlspecialchars((string)$arr['tabaincar']['name'], ENT_QUOTES, 'UTF-8');?> ?');"><img src="images/delete.gif"  border="0" alt="ลบ" ></a>
	 
	 <A HREF="?name=admin&file=tabaincar&op=workcat_edit&action=sort&setsort=<?php echo $SETSORT_UP ;?>&move=up&id=<?php  echo $arr['tabaincar']['id'];?>"><IMG SRC="images/icon/arrow_up.gif"  BORDER="0" ALT="เลื่อนขึ้น"></A>&nbsp;&nbsp;&nbsp;<A HREF="?name=admin&file=tabaincar&op=workcat_edit&action=sort&setsort=<?php echo $SETSORT_DOWN ;?>&move=down&id=<?php  echo $arr['tabaincar']['id'];?>"><IMG SRC="images/icon/arrow_down.gif"  BORDER="0" ALT="เลื่อนลง"></A></td>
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
else if($_GET['op'] == "workcat_add" AND $_GET['action'] == "add"){
	//////////////////////////////////////////// กรณีเพิ่ม Database
	if($_GET['op']){
		//เช็คว่า id ตอนนี้เป็นอะไร
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tabaincar'] = $db->select_query("SELECT sort FROM ".TB_TABAINCAR."  ORDER BY sort DESC ");
		$arr['tabaincar'] = mysql_fetch_array($res['tabaincar']);
		$SORTID = $arr['tabaincar']['sort']+1 ;
		//เพิ่มข้อมูลลงดาต้าเบส
		$db->add_db(TB_TABAINCAR,array(
			"name"=>"".(htmlspecialchars($_POST['NAME']))."",
			"status"=>"1",
			"sort"=>"$SORTID"
		));
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการเพิ่ม เข้าสู่ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=tabaincar\"><B>กลับหน้าจัดการ </B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "workcat_add"){
	//////////////////////////////////////////// กรณีเพิ่ม Form
	if($_GET['op']){
?>
<BR><BR>
<FORM METHOD=POST ACTION="?name=admin&file=tabaincar&op=workcat_add&action=add">
<div align=center><B>เลขทะเบียนรถยนต์ :</B><INPUT TYPE="text" NAME="NAME" size="40">
&nbsp;&nbsp;&nbsp;<INPUT TYPE="submit" value="บันทึกรายการ"></div>
</FORM>
<?php 
	}else{
		//กรณีไม่ผ่าน
		echo  $PermissionFalse ;
	}
}
else if($_GET['op'] == "workcat_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไข Database
	if($_GET['op']){
		//แก้ไขข้อมูลลงดาต้าเบส
		$db->update_db(TB_TABAINCAR,array(
			"name"=>"".htmlspecialchars($_POST['NAME']).""
		)," id=".$_GET['id']." ");
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการแก้ไข เข้าสู่ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=tabaincar\"><B>กลับหน้าจัดการ</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "workcat_edit" AND $_GET['action'] == "sort"){
	//////////////////////////////////////////// Set Sort
	if($_GET['op']){
		//กรณีเลื่อนขึ้น
		if($_GET['move'] == "up"){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$q['SETD'] = "UPDATE ".TB_TABAINCAR." SET sort = sort+1 WHERE sort = '".intval($_GET['setsort'])."' ";
			$sql['SETD'] = mysql_query ( $q['SETD'] ) or sql_error ( "db-query",mysql_error() );
			$db->closedb ();

			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$q['SETU'] = "UPDATE ".TB_TABAINCAR." SET sort = '".$_GET['setsort']."' WHERE id = '".$_GET['id']."' ";
			$sql['SETU'] = mysql_query ( $q['SETU'] ) or sql_error ( "db-query",mysql_error() );
			$db->closedb ();
		}
		if($_GET['move'] == "down"){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$q['SETD'] = "UPDATE ".TB_TABAINCAR." SET sort = sort-1 WHERE sort = '".intval($_GET['setsort'])."' ";
			$sql['SETD'] = mysql_query ( $q['SETD'] ) or sql_error ( "db-query",mysql_error() );
			$db->closedb ();

			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$q['SETU'] = "UPDATE ".TB_TABAINCAR." SET sort = '".$_GET['setsort']."' WHERE id = '".$_GET['id']."' ";
			$sql['SETU'] = mysql_query ( $q['SETU'] ) or sql_error ( "db-query",mysql_error() );
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการแก้ไข เข้าสู่ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=tabaincar\"><B>กลับหน้าจัดการ</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "workcat_edit"){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if($_GET['op']){
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tabaincar'] = $db->select_query("SELECT * FROM ".TB_TABAINCAR." WHERE id='".$_GET['id']."' ");
		$arr['tabaincar'] = $db->fetch($res['tabaincar']);
		$db->closedb ();
?>
<br><br>
<FORM METHOD=POST ACTION="?name=admin&file=tabaincar&op=workcat_edit&action=edit&id=<?=$_GET['id'];?>">
<div align=center><B>ชื่อห้องประชุม :</B>&nbsp;&nbsp;<INPUT TYPE="text" NAME="NAME" size="40" value="<?=$arr['tabaincar']['name'];?>">
&nbsp;&nbsp;<INPUT TYPE="submit" value="บันทึกแก้ไข"></div>
</FORM>
<?php 
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk2_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$db->del(TB_TABAINCAR," id='".$value."' "); 
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=tabaincar\"><B>กลับหน้า รายการห้องประชุม</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk2_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->del(TB_TABAINCAR," id='".$_GET['id']."' "); 
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=tabaincar\"><B>กลับหน้า รายการห้องประชุม</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
?>
			</FORM>			<BR><BR>
					</TD>
				</TR>
			</TABLE>
			<BR><BR>
			<!-- Admin -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>