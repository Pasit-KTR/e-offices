<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<TABLE align=center cellSpacing=0 cellPadding=0 width=100% height="500"  border=0>
      <TBODY>
        <TR>
<TD valign="top">
 <?php 
if($_GET['op'] == "tkk1_read"){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if(CheckLevelUser($_SESSION['user_user'], $_GET['op'])){
{
	
?><!-- user -->
<?php  $search = isset($_REQUEST['search']) ? $_REQUEST['search'] : ''; ?>
<form name="formSearch" method="post" action="?name=tkk1&file=tabainban_new1&op=tkk1_read">
<table width="100%" border="0" align="center" cellpadding="0" cellspacing="0">
    <tr class="unnamed1">
	<td align="left" width="50%" class="unnamed2"><A HREF="?name=tkk1&file=tabainban_new1&op=tkk1_read">&nbsp;&nbsp;<img alt=ย้อนกลับ src="images/back.png" align="absmiddle" border="0"></A>&nbsp;&nbsp;<B>ทะเบียนหนังสือ</B></td>
	<td width="25%" class="unnamed2"><div align="right"><B>ระบุชื่อเรื่องที่ต้องการค้นหา&nbsp;&nbsp;</B> </div></td>
	<td align="right" width="20%"><input name="search" type="text" id="search" value="<?=$search;?>" size="40"></td>
	<td width="5%"><div align="right"><input type="submit" name="Submit2" value="ค้นหา">&nbsp;&nbsp;</div></td>
    </tr>
</table>
</form>

<TABLE width="100%" align=center cellSpacing=0 cellPadding=0 border=0>
 <table width="100%" cellspacing="2" cellpadding="1" >
  <tr bgcolor="#336633" height=25>
   <td width="5%"  align=center ><font color="#FFFFFF"><B>ประเภท</B></font></td>
   <td  width="40%" align=center><font color="#FFFFFF"><B>เรื่อง</B></font></td>
   <td width="17%"  align=center ><font color="#FFFFFF"><B>เจ้าของเรื่อง</B></font></td>
   <td width="18%" align=center ><font color="#FFFFFF"><B>ผู้ผ่านแฟ้ม</B></font></td>
   <td width="10%" align=center ><font color="#FFFFFF"><B>สถานะหนังสือ</B></font></td>
  </tr>  
<?php 
//แสดงข่าวสาร/ประชาสัมพันธ์ 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);

		$res['category'] = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." ORDER BY id DESC");
		$arr['category'] = $db->fetch($res['category']);

$whereClauses = array();
if($_GET['category']){
	$whereClauses[] = " a.category='".$_GET['category']."' ";
}
if($search){
	$whereClauses[] = " a.topic like '%" . mysql_real_escape_string((string)($search ?? "")) . "%' ";
}
$whereClauses[] = " a.year='".$arr['category']['name']."' ";
$whereClauses[] = " b.comment3 LIKE '%มอบ%' ";
$sql_condition = implode(" AND ", $whereClauses);

$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 10 ;
$SUMPAGE = $db->num_rows(TB_TKK1." as a INNER JOIN ".TB_TKK1_COMMENT." as b ON a.id = b.tkk1_id","a.id", $sql_condition);
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;

$res['tkk1'] = $db->select_query("SELECT a.* FROM ".TB_TKK1." as a INNER JOIN ".TB_TKK1_COMMENT." as b ON a.id = b.tkk1_id WHERE " . $sql_condition . " GROUP BY a.id ORDER BY a.id DESC LIMIT $goto, $limit ");
$count=0;
while($arr['tkk1'] = $db->fetch($res['tkk1'])){
  if ($i%2==0) 
{
	?><tr bgcolor="#FFFFCC" class="unnamed1"><?php 
} else {
	?><tr bgcolor="#FFFFFF" class="unnamed2"><?php 
} ?>

     <td align="center" >
      <IMG SRC="myoffice/<?php  echo $arr['tkk1']['praphet'];?>.png">
     </td> 
     <td align="left"valign="top"><A HREF="javascript:NewWindow('popup2.php?name=tkk1&file=readtkk1&op=tkk1_read&id=<?php echo $arr['tkk1']['id'];?>','acepopup','1024','720','center','front');"><?php echo $arr['tkk1']['topic'];?></A>
	 <?php 
					 if($arr['tkk1']['postedit']){ 	  
?>
<A HREF="?name=tkk1&file=add&op=tkk1_edit&id=<?php  echo $arr['tkk1']['id'];?>"><IMG SRC="myoffice/<?=$arr['tkk1']['postedit'];?>.jpg"></A>
		  <?php  } else {
		 echo "";
	 }?>
</td>
 	 <td align="center"  >
	<?php 
	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk1']['posted']."'  ");
	$arr['user'] = $db->fetch($res['user']);
	$__tkk1_author = mo_tkk1_author_info($arr['tkk1'], $arr['user']);
?>
	<?php  echo $__tkk1_author['name'];?><br><?php echo ThaiTimeConvert($arr['tkk1']['post_date'],'','2');?>
	 </td>
	 <td align="center"  >
<?php 
	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk1']['namecom']."'  ");
	$arr['user'] = $db->fetch($res['user']);
?>	 
 <?=$arr['user']['category_name'];?>
 <br>
 <?php 
					 if($arr['tkk1']['update_date']){ 	  
?>
  <?php echo ThaiTimeConvert($arr['tkk1']['update_date'],'','2');?>
<?php  } else {echo "-";}?>
	 </td>
<td align="center"  >
<?=$arr['tkk1']['comment1'];?> 
<?=$arr['tkk1']['comment3'];?> 
<?php 
					 if($arr['tkk1']['comment_b']){ 	  
?>
<IMG SRC="myoffice/<?=($arr['tkk1']['comment_b']);?>.png">
		  <?php  } else {
		 echo "";
	 }?>

	 </td>

	 </TR>
<?php 
	$i++;

?>
	<?php 
$count++;
if (($count%1) == 0) { echo ""; $count=0; }
}
$db->closedb ();
//จบการแสดงข่าวสาร
?> 			
			<!-- End tkk3 -->

				</table>
 </form>		
 </TR>
 </TD>
 </TABLE>
				<table border="0" cellpadding="0" cellspacing="1" width="100%" align=center>
					<tr>
						<td>
				<?php 

				SplitPage($page,$totalpage,"?name=tkk1&file=tabainban_new1&op=tkk1_read&search=$search");
				echo $ShowSumPages ;	
				echo $ShowPages ;
				?> 
</td>
<td align=right>
					
			<!-- End tkk3 -->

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
else if($_GET['op'] == "tkk1_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['tkk1'] = $db->select_query("SELECT * FROM ".TB_TKK1." WHERE id='".$value."' ");
			$arr['tkk1'] = $db->fetch($res['tkk1']);
			$db->del(TB_TKK1," id='".$value."' "); 

			@unlink("tkk1data/".$arr['tkk1']['post_date'].".txt");
			@unlink(DATA_DIR . "/tkk1/".$arr['tkk1']['full_text']);
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=tkk1&file=indexsent\"><B>กลับหน้าบันทึกของฉัน</B></A:>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk1_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$db->del(TB_TKK3," id='".$_GET[id]."' ");
			$res['tkk1'] = $db->select_query("SELECT * FROM ".TB_TKK1." WHERE id='".$_GET['id']."' ");
			$arr['tkk1'] = $db->fetch($res['tkk1']);
			$db->del(TB_TKK1," id='".$_GET['id']."' "); 

			@unlink("tkk1data/".$arr['tkk1']['post_date'].".txt");
			@unlink(DATA_DIR . "/tkk1/".$arr['tkk1']['full_text']);
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=tkk1&file=indexsent\"><B>กลับหน้าบันทึกของฉัน</B></A>";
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