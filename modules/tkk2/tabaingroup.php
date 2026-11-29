<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<TABLE cellSpacing=0 cellPadding=0 width=100%  height=500 align=center  border=0>
      <TBODY>
		<TR>
          <TD vAlign=top>
<?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		$res['category'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE id='".$arr['user']['working']."'  ");
		$arr['category'] = $db->fetch($res['category']);
		$search = isset($_GET['search']) ? $_GET['search'] : (isset($_POST['search']) ? $_POST['search'] : '');
?> 
<form name="form3" method="post" action="?name=tkk2&file=tabaingroup">
 <table width=100%  border="0" align="left" cellpadding="0" cellspacing="0">
    <tr class="unnamed1">
		<td align=left width="60%" class="unnamed2"><A HREF="?name=tkk2&file=tabaingroup">&nbsp;&nbsp;<img alt=ย้อนกลับ src="images/back.png" align="absmiddle"></A>&nbsp;&nbsp;<font color=red><B>ทะเบียนหนังสือราชการของ  <?php  echo $arr['category']['category_name'];?></font></B>
		</td>
		<td width="20%" align=right><B>ระบุชื่อหนังสือ หรือ เลขทะเบียน&nbsp;&nbsp; </B></td>
		<td width="15%"><input name="search" type="text" id="search" value="<?=htmlspecialchars($search);?>"></td>
		<td width="5%"><div align="left">&nbsp;&nbsp;<input type="submit" name="Submit2" value="ค้นหา"></div></td>
    </tr>
  </table>
  </form>
</TD>
</TR>
<TR>
<TD>
<TABLE cellSpacing=0 cellPadding=0 width=100% height=500 align=center  border=0>
      <TBODY>
		<TR>
          <TD vAlign=top>
<table width="100%"  border="0" align="center" cellpadding="0" cellspacing="2" bordercolor="#999999" bordercolordark="#FFFFFF">
	<tr height="25" bgcolor="#336633">
		<td width="5%" align="center"><font color="#FFFFFF"><B>เลขรับ</B></font></td>
		<td width="15%" align="center"><font color="#FFFFFF"><B>เลขหนังสือ</B></font></td>
		<td width="5%" align="center"><font color="#FFFFFF"><B>ประเภท</B></font></td>
		<td width="45%" align="center"><font color="#FFFFFF"><B>เรื่อง</B></font></td>
		<td width="15%" align="center"><font color="#FFFFFF"><B>วัน-เดือน-ปี</B></font></td>
		<td width="15%" align="center"><font color="#FFFFFF"><B>จาก</B></font></td>
	</tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
$arr['user'] = $db->fetch($res['user']);
//ดึงค่า
$res['category'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE id='".$arr['user']['working']."'  ");
$arr['category'] = $db->fetch($res['category']);

$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['year'] = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." ORDER BY id DESC LIMIT 1 ");
$arr['year'] = $db->fetch($res['year']);
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$limit = 20 ;
$SUMPAGE = $db->num_rows(TB_TKK2,"id","$SQLwhere   (tabain like '%" . mysql_real_escape_string((string)($search ?? "")) . "%' or topic like '%" . mysql_real_escape_string((string)($search ?? "")) . "%') and group_ska='".$arr['category']['id']."' and year='".$arr['year']['name']."'  ");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;

$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_TKK2." WHERE  (tabain like '%" . mysql_real_escape_string((string)($search ?? "")) . "%' or topic like '%" . mysql_real_escape_string((string)($search ?? "")) . "%') and group_ska='".$arr['category']['id']."' and year='".$arr['year']['name']."' ORDER BY id DESC LIMIT $goto, $limit ");

while($arr['tkk2'] = $db->fetch($res['tkk2'])){
 ?>
<tr bgcolor="#FFFFFF">
	<td align="left" valign="top">&nbsp;<?php echo htmlspecialchars(thainumDigit($arr['tkk2']['idtabain'])); ?></td>
	<td align="left" valign="top">&nbsp;<?php echo htmlspecialchars(thainumDigit($arr['tkk2']['tabain'])); ?></td>
	<td align="center" valign="top"><IMG SRC="myoffice/<?php echo htmlspecialchars($arr['tkk2']['praphet']); ?>.png"></td>
	<td align="left" valign="top">&nbsp;<A HREF="popup.php?name=tkk2&file=readtkk2_group&id=<?php echo $arr['tkk2']['id']; ?>" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 600} )" class="highslide"><?php echo htmlspecialchars(thainumDigit($arr['tkk2']['topic'])); ?></A></td>
	<td align="center" valign="top"><?php echo @thainumDigit(thai_date_short($arr['tkk2']['post_date'], '', '')); ?></td>
	<td align="left" valign="top">&nbsp;<?php echo htmlspecialchars(thainumDigit($arr['tkk2']['school'])); ?></td>
</tr>
<tr>
	<td colspan="6" height="1" class="dotline"></td>
</tr>
<?php 
}
?>
</table>
				<?php 
				SplitPage($page,$totalpage,"?name=tkk2&file=tabaingroup&op=tkk2_read&search=$search");
				echo $ShowSumPages ;
				echo $ShowPages ;
				?>
		  </TD>
        </TR>
    </TABLE>
		  </TD>
        </TR>
      </TBODY>
    </TABLE>