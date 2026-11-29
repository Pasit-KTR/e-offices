<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
 <?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
?>
<TABLE cellSpacing=0 cellPadding=0 width=100% border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
<form name="form3" method="post" action="?name=tkk3&file=search">
  <table width=100% border="0" align="left" cellpadding="0" cellspacing="0">
    <tr class="unnamed1">
		<td width="60%" ><img src="images/back.png" align="absmiddle">&nbsp;&nbsp;<B>ทะเบียนรับหนังสือเวียนภายในของ <?php echo $arr['user']['category_name'];?></B>
		</td>
		<td width="20%" align="right"><b>ระบุชื่อเอกสาร</b>&nbsp;&nbsp;</td>
		<td width="15%"><input name="search" type="text" id="search" value="<?=htmlspecialchars((string)($_REQUEST['search'] ?? ''), ENT_QUOTES, 'UTF-8');?>"></td>
      <td width="5%"><div align="left">&nbsp;&nbsp;<input type="submit" name="Submit2" value="ค้นหา"></div></td>
    </tr>
  </table>
  </form>
</TD>
</TR>
<TR>
<TD>
<TABLE cellSpacing=0 cellPadding=0 width=100% height=500 border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
<TABLE width="100%" align=center cellSpacing=1 cellPadding=0 border=0>
  <tr bgcolor="#336633" height=25>
	<td width="5%"  align="center"><B>ที่</B></td>
   <td width="55%" align="center"><B>เรื่อง</B></td>
   <td width="15%" align="center"><B>ผู้ส่ง</B></td>
   <td width="15%" align="center"><B>วันที่ส่ง</B></td>
  </tr>  
 <?php 
//	CheckUser($_SESSION['user_user']);
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
//แสดง
$limit = 10 ;
$SUMPAGE = $db->num_rows(TB_TKK3_COMMENT,"id","$SQLwhere  catno='".$arr['user']['id']."' ");
$page=$_GET['page'];
if (empty($page)){ 
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;

$res['comment'] = $db->select_query("SELECT * FROM ".TB_TKK3_COMMENT." WHERE   catno='".$arr['user']['id']."' ORDER BY tkk3_id DESC LIMIT $goto, $limit   ");

while($arr['comment'] = $db->fetch($res['comment']))
	{
	//Check Comment
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['tkk3'] = $db->select_query("SELECT * FROM ".TB_TKK3." WHERE id='".$arr['comment']['tkk3_id']."'  ORDER BY id ");
	$arr['tkk3'] = $db->fetch($res['tkk3']);
?>

			<tr bgcolor=#FFFFFF>			
				<td valign="top"align="center" ><?php echo $arr['tkk3']['id'];?></td>
				<td valign="top">&nbsp;&nbsp;<A HREF="popup.php?name=tkk3&file=readtkk3_1&id=<?php echo $arr['tkk3']['id'];?>" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 600} )" class="highslide"><?php echo $arr['tkk3']['topic'];?></A></td>
				<td valign="top"><CENTER><?php  echo $arr['tkk3']['posted'];?> </CENTER></td>
				<td valign="top" align="center" ><?php echo ThaiTimeConvert($arr['tkk3']['post_date'],'','2');?></td>
		</tr>
        <tr>
                <td colspan="4" height="1" class="dotline" color=FFFF00></td>
        </tr>

<?php 
}
$db->closedb ();
//จบการแสดงข่าวสาร
?> 
		</table>
				<?php 
				SplitPage($page,$totalpage,"?name=tkk3&file=tabainperson&op=tkk3_read&category=".$_GET['category']."");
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
