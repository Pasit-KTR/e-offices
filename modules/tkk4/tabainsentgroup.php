<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<TABLE cellSpacing=0 cellPadding=0 width=100% align=center  border=0>
      <TBODY>
		<TR>
          <TD vAlign=top>
<?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$query = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($query);

$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$query = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE id='".$arr['user']['working']."'  ");
		$arr['category'] = $db->fetch($query);
?> 
<form name="form3" method="post" action="?name=tkk4&file=tabainsentgroup">
  <table width=100%  border="0" align="left" cellpadding="0" cellspacing="0">
    <tr class="unnamed1">
<td align=left width="60%" class="unnamed2"><A HREF="?name=tkk4&file=tabainsentgroup">&nbsp;&nbsp;<img alt=ย้อนกลับ src="images/back.png" align="absmiddle" ></A>&nbsp;&nbsp;<font color=red><B>ทะเบียนหนังสือราชการของ  <?php  echo $arr['category']['category_name'];?></font></B></td>
<td width="20%"align=right><B>ระบุชื่อหนังสือ หรือ เลขทะเบียน&nbsp;&nbsp;</B></td>
<td width="15%"><input name="search" type="text" id="search" value="<?=htmlspecialchars((string)($_REQUEST['search'] ?? ''), ENT_QUOTES, 'UTF-8');?>"></td>
 <td width="5%"><div align="left">&nbsp;&nbsp;<input type="submit" name="Submit2" value="ค้นหา"></div></td>
    </tr>
  </table>
  </form>
  </TD>
  </TR>
  <TR>
  <TD>
<TABLE cellSpacing=0 cellPadding=0 width=100%  height=500 align=center  border=0>
		<TR>
          <TD vAlign=top>
<table width="100%"  border="0" align="center" cellpadding="2" cellspacing="2" bordercolor="#ccdd3d" bordercolordark="#FFFFFF">
	<tr bgcolor="6dbae0">
   <td  align=center width="5%"><font color="#FFFFFF"><B>ที่ </B></font></td>
   <td  align=center width="15%"><font color="#FFFFFF"><B>เลขที่หนังสือ</B></font></td>
   <td  align=center width="45%"><font color="#FFFFFF"><B>เรื่อง</B></font></td>
   <td  align=center width="15%"><font color="#FFFFFF"><B>วัน-เดือน-ปี</B></font></td>
   <td width="20%"  align=center ><font color="#FFFFFF"><B>ผู้ส่ง</B></font></td>
	</tr>
<?php 
//	CheckUser($_SESSION['user_user']);
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$query = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($query);
//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$query = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." ORDER BY id DESC LIMIT 1 ");
		$arr['year'] = $db->fetch($query);

		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$query = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE id='".$arr['user']['working']."'  ");
		$arr['category'] = $db->fetch($query);
//แสดงบทความ
$limit = 10 ;
$SUMPAGE = $db->num_rows(TB_TKK4,"id","$SQLwhere (tabain like '%" . mysql_real_escape_string((string)($search ?? "")) . "%' or topic like '%" . mysql_real_escape_string((string)($search ?? "")) . "%') and kom ='".$arr['category']['id']."'and year='".$arr['year']['name']."' ");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;

$query1 = $db->select_query("SELECT * FROM ".TB_TKK4." WHERE (tabain like '%" . mysql_real_escape_string((string)($search ?? "")) . "%' or topic like '%" . mysql_real_escape_string((string)($search ?? "")) . "%') and kom ='".$arr['category']['id']."'and year='".$arr['year']['name']."'  ORDER BY id DESC LIMIT $goto, $limit ");
$count=0;
while($arr['tkk4'] = $db->fetch($query1)){

$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$query = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk4']['posted']."'  ");
		$arr['user'] = $db->fetch($query);
 ?>
<tr bgcolor="#FFFFFF">
	<td valign="top"><div align="left">&nbsp;<IMG SRC="images/krut.png" width="15"></div></td>
	<td valign="top"><div align="left">&nbsp;<?php echo htmlspecialchars(function_exists('mo_tkk4_format_tabain') ? mo_tkk4_format_tabain($arr['tkk4'], true) : (string)($arr['tkk4']['tabain'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div></td>
    <td valign="top"><IMG SRC="myoffice/<?php  echo $arr['tkk4']['praphet'];?>.png" Width=10 Height=10>&nbsp;&nbsp;<A HREF="popup.php?name=tkk4&file=readtkk4_5&id=<?php  echo $arr['tkk4']['id']; ?>" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 600} )" class="highslide"><?php  echo $arr['tkk4']['topic']; ?></A></td>
	<td valign="top"><div align=center><?php echo ThaiTimeConvert($arr['tkk4']['post_date'],'','');?></div></td>
    <td valign="top"><?php  echo $arr['user']['category_name']; ?></td>
  </tr>

<?php 
}
?>
            <tr>
             <td colspan="5" height="1" class="dotline" color=FFFF00></td>
            </tr>
</table>
&nbsp;&nbsp;
				<?php 
				SplitPage($page,$totalpage,"?name=tkk4&file=tabainsentgroup&op=tkk4_read&search=$search");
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
