<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
	<TABLE cellSpacing=0 cellPadding=0 width=800 border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
		  <?php 
if($_GET['op'] == "tkk8_read"){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if(CheckLevelUser($_SESSION['user_user'], $_GET['op'])){
{
	
?><!-- user -->
	<div align="right">
         
          </div><hr>	
				<TABLE width="100%" align=center cellSpacing=0 cellPadding=0 border=0>
<form action="?name=admin&file=tkk8&op=tkk8_del&action=multidel" name="myform" method="post">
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
$SUMPAGE = $db->num_rows(TB_tkk8,"id","$SQLwhere");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;

$res['tkk8'] = $db->select_query("SELECT * FROM ".TB_tkk8." $SQLwhere2 ORDER BY id DESC LIMIT $goto, $limit ");
$count=0;
while($arr['tkk8'] = $db->fetch($res['tkk8'])){
	if ($count==0) { echo "<TR>"; }
	//ชื่อหมวดหมู่ 
	$res['category'] = $db->select_query("SELECT category_name FROM ".TB_tkk8_CAT." WHERE id='".$arr['tkk8']['category']."' "); 
	$arr['category'] = $db->fetch($res['category']);
?>
     <td align='center' valign="top"><BR><BR><A HREF="?name=tkk8&file=checkbook&id=<?php  echo $arr['tkk8']['id'];?>"><font size='4'><B>ตรวจสอบเอกสาร</B></font></A><BR><BR>
	 </td>
     </tr>

	 <tr>
	 <td align='center' valign="top">	 ==============================================<BR><BR><A HREF="?name=tkk8&file=addbook&op=tkk8_add"><font size='4'><B>ส่งหนังสือเวียนฉบับใหม่</B></font></A>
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
else if($_GET['op'] == "tkk8_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['tkk8'] = $db->select_query("SELECT * FROM ".TB_TKK8." WHERE id='".$value."' ");
			$arr['tkk8'] = $db->fetch($res['tkk8']);
			$db->del(TB_TKK8," id='".$value."' "); 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		@unlink(DATA_DIR."/tkk8text/".$arr['tkk8']['post_date'].".txt");
			@unlink(DATA_DIR."/tkk8/".$arr['tkk8']['full_text']);
			@unlink(DATA_DIR."/tkk8/".$arr['tkk8']['full_texts']);
			@unlink(DATA_DIR."/tkk8/".$arr['tkk8']['full_textu']);
			@unlink(DATA_DIR."/tkk8/".$arr['tkk8']['full_texto']);
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
	$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=tkk8&file=bookgroup&op=tkk8_read&category=".$arr['user']['id']."\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk8_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$db->del(TB_TKK8," id='".$_GET[id]."' ");
			$res['tkk8'] = $db->select_query("SELECT * FROM ".TB_TKK8." WHERE id='".$_GET['id']."' ");
			$arr['tkk8'] = $db->fetch($res['tkk8']);
			$db->del(TB_TKK8," id='".$_GET['id']."' "); 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		@unlink(DATA_DIR."/tkk8text/".$arr['tkk1']['post_date'].".txt");
			@unlink(DATA_DIR."/tkk8/".$arr['tkk8']['full_text']);
			@unlink(DATA_DIR."/tkk8/".$arr['tkk8']['full_texts']);
			@unlink(DATA_DIR."/tkk8/".$arr['tkk8']['full_textu']);
			@unlink(DATA_DIR."/tkk8/".$arr['tkk8']['full_texto']);
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
	$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=tkk8&file=bookperson&op=tkk8_read&category=".$arr['user']['id']."\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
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