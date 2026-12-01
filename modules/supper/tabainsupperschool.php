<?php 
mo_require_any_login();
?>
<TABLE cellSpacing=0 cellPadding=0 width=100%  height=500 align=center  border=0>
      <TBODY>
		<TR>
          <TD vAlign=top>
<?php 
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$__cat_id = !empty($_GET['category']) ? intval($_GET['category']) : 0;
		$arr['usersch'] = false;
		if (!empty($_SESSION['usersch_user'])) {
			$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE username='".mysql_real_escape_string($_SESSION['usersch_user'])."' LIMIT 1");
			$arr['usersch'] = $db->fetch($res['usersch']);
		} else {
			if ($__cat_id <= 0 && !empty($_SESSION['user_user'])) {
				$q_cu = $db->select_query("SELECT sangkad FROM ".TB_user." WHERE username='".mysql_real_escape_string($_SESSION['user_user'])."' LIMIT 1");
				$r_cu = $q_cu ? $db->fetch($q_cu) : false;
				$__cat_id = intval($r_cu['sangkad'] ?? 0);
			}
			if ($__cat_id > 0) {
				$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE id='{$__cat_id}' LIMIT 1");
				$arr['usersch'] = $db->fetch($res['usersch']);
			}
		}
		if ($__cat_id <= 0 && !empty($arr['usersch']['id'])) {
			$__cat_id = intval($arr['usersch']['id']);
		}
		$search = trim((string)($_REQUEST['search'] ?? ($search ?? '')));
		$__safe_search = mysql_real_escape_string($search);
		$__safe_school = mysql_real_escape_string((string)($arr['usersch']['name'] ?? ''));
?> 
<form name="form3" method="post" action="?name=supper&amp;file=tabainsupperschool<?= $__cat_id > 0 ? '&amp;category=' . $__cat_id : '' ?>">

  <table width=100%  bgcolor=FFFFCC border="0" align="left" cellpadding="0" cellspacing="0">
    <tr>
		<td align=left width="60%" class="unnamed2"><A HREF="?name=supper&amp;file=tabainsupperschool<?= $__cat_id > 0 ? '&amp;category=' . $__cat_id : '' ?>">&nbsp;&nbsp;<img src="images/top.png"width=32 align="absmiddle" ></A>&nbsp;&nbsp;<B>สมุดนิเทศ<?php  echo htmlspecialchars((string)($arr['usersch']['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></font></B></td>
		<td width="20%"><B>ระบุชื่อหนังสือที่ต้องการค้นหา</B></td>
		<td width="15%"><input name="search" type="text" id="search" value="<?=htmlspecialchars((string)($_REQUEST["search"] ?? ''), ENT_QUOTES, 'UTF-8');?>"></td>
		 <td width="5%"><div align="left">&nbsp;&nbsp;<input type="submit" name="Submit2" value="ค้นหา"></div></td>
    </tr>
  </table>

  </form>
<?php 
$strSQL = "SELECT * FROM ".TB_SUPPER." where school='".$__safe_school."' and topic like '%".$__safe_search."%'  ";
?>
<BR>
<table width="100%"  border="0" align="center" cellpadding="1" cellspacing="1" >
	<tr bgcolor="#009900">
     <td width="3%"  align=center ><font color="#FFFFFF"><B>ที่</B></font></td>
   <td  width="50%"align=center ><font color="#FFFFFF"><B>เรื่อง</B></font></td>
   <td width="18%" align=center ><font color="#FFFFFF"><B>วันที่ขอไปราชการ</B></font></td>
   <td width="14%" align=center ><font color="#FFFFFF"><B>วันที่บันทึก</B></font></td>
	<td width="15%" align=center ><font color="#FFFFFF"><B>ผู้บันทึก</B></font></td>

    </tr>  
<tr>
<td>


<?php 
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 15 ;
$SUMPAGE = $db->num_rows(TB_SUPPER,"id","$SQLwhere topic like '%".$__safe_search."%' and school='".$__safe_school."' ");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;

$res['supper'] = $db->select_query("SELECT * FROM ".TB_SUPPER." WHERE  topic like '%".$__safe_search."%'  and school='".$__safe_school."' ORDER BY id DESC LIMIT $goto, $limit ");
$count=0;
while($arr['supper'] = $db->fetch($res['supper'])){

$res['approval'] = $db->select_query("SELECT * FROM ".TB_APPROVAL." WHERE id='".intval($arr['supper']['approval_id'])."'  ");
$arr['approval'] = $db->fetch($res['approval']);
$res['user'] = $db->select_query("SELECT category_name FROM ".TB_user." WHERE id='".intval($arr['supper']['posted'])."'  ");
$arr['user'] = $db->fetch($res['user']);
 ?>

<tr bgcolor="#FFFFFF">
	<td align="center" ><?php  echo $arr['supper']['id']; ?></td> 
	<td valign="top"align="left">&nbsp;<A HREF="javascript:NewWindow('popup2.php?name=supper&file=readsupper&id=<?php  echo $arr['supper']['id']; ?>','acepopup','1024','760','center','front');"><?php  echo $arr['supper']['topic']; ?></A></td>
	<td valign="top"align=center>
	<?php 
					 if($arr['supper']['approval_id']){ 	  
	?>

	&nbsp; <A HREF="javascript:NewWindow('popup2.php?name=approval&file=readapproval&id=<?php  echo $arr['supper']['approval_id']; ?>','acepopup','1024','760','center','front');"><?php echo thainumDigit("".thai_date_short(strtotime($arr['approval']['date']))."" );?> - <?php echo thainumDigit("".thai_date_short(strtotime($arr['approval']['date1']))."" );?></A>
	<?php  } else {echo "ไม่มีเอกสารที่ขอไปราชการ";}?>	
	</td>
	<td align="center">&nbsp;<?php echo thainumDigit(ThaiTimeConvert($arr['supper']['post_date'],'','2'));?></td>
	<td>&nbsp;<?php  echo $arr['user'] ? $arr['user']['category_name'] : ''; ?></td>
  </tr>
<?php 
}
?>
</table>
				<?php 
				SplitPage($page,$totalpage,"?name=supper&file=tabainsupperschool&op=supper_read&category=".$_GET['category']."&search=".urlencode((string)($search ?? '')));
				echo $ShowSumPages ;	
				echo $ShowPages ;
				?> 
		  </TD>
        </TR>
      </TBODY>
    </TABLE>
</html>
