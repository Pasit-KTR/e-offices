<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<TABLE width="1005"  align=center  cellSpacing=0 cellPadding=0 border=0>
	<TR>
		<TD  align=center valign="top">
<?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
?> 
<form name="form3" method="post" action="?name=tkk3&file=search"> 
  <table width=1005   border="0" align="right" cellpadding="0" cellspacing="0">
    <tr class="unnamed1">
		<td  width="600"  class="unnamed2"><A HREF="?name=tkk3&file=tabainperson">&nbsp;&nbsp;<img alt=ย้อนกลับ src="images/back.png" align="absmiddle" ></A>&nbsp;&nbsp;<B>กลับหน้าทะเบียนรับหนังสือเวียนภายในของ<?php  echo $arr['user']['category_name'];?></B></td>
		<td width="230" align="right"><div align="right"><strong>ระบุชื่อหนังสือที่ต้องการคันหา&nbsp;&nbsp;</strong></div></td>
		<td width="100" align="right" ><input name="search" type="text" id="search" value="<?=htmlspecialchars((string)($_REQUEST['search'] ?? ''), ENT_QUOTES, 'UTF-8');?>"></td>
      <td width="70"><div align="left">&nbsp;&nbsp;<input type="submit" name="Submit2" value="ค้นหา"></div></td>
    </tr>
  </table>
  </form>
  </TD>
  </TR>
  <TR>
  <TD>
<TABLE width="1005" height=500 align=center  cellSpacing=0 cellPadding=0 border=0>
	<TR>
		<TD valign="top">
		<TABLE width="99%"  align=center  cellspacing="1" cellpadding="0" >
			<tr bgcolor="#6fd1dc" height=25>
				<td width="470" align="center"><font color="#FFFFFF"><B>เรื่อง</B></font></td>
				<td width="130" align="center"><font color="#FFFFFF"><B>วันที่ส่ง</B></font></td>
				<td width="200" align="center"><font color="#FFFFFF"><B>เจ้าของเรื่อง</B></font></td>
   				<td width="80"  align="center"><font color="#FFFFFF"><B>ดูเอกสาร</B></font></td>
				<td width="80" align="center"><font color="#FFFFFF"><B>สถานะ</B></font></td>
			</tr>  
 <?php 
//	CheckUser($_SESSION['user_user']);
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
//แสดงบทความ
$limit = 10 ;
$SUMPAGE = $db->num_rows(TB_TKK3,"id","$SQLwhere topic like '%" . mysql_real_escape_string((string)($search ?? "")) . "%' and category like '%,".$arr['user']['id'].",%' ");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;

$res['tkk3'] = $db->select_query("SELECT * FROM ".TB_TKK3." WHERE  topic like '%" . mysql_real_escape_string((string)($search ?? "")) . "%' and category like '%,".$arr['user']['id'].",%' ORDER BY id DESC LIMIT $goto, $limit ");

while($arr['tkk3'] = $db->fetch($res['tkk3'])){
	//Check Comment
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['comment'] = $db->select_query("SELECT * FROM ".TB_TKK3_COMMENT." WHERE tkk3_id='".$arr['tkk3']['id']."' and catno='".$arr['user']['id']."' ORDER BY id LIMIT 1");
	$arr['comment'] = $db->fetch($res['comment']);		
 ?>

 <?php 
		if(($arr['tkk3']['id']==$arr['comment']['tkk3_id'])){ 	  
?>
 <tr bgcolor="#FFFFFF">
			<td valign="top"><img src="images/krut.png" width=15 align="absmiddle">&nbsp;&nbsp;<?php echo $arr['tkk3']['topic'];?></td>
			<td valign="top" align="center" ><?php echo ThaiTimeConvert($arr['tkk3']['post_date'],'','');?></td>
			<td valign="top"> <?php  echo $arr['tkk3']['posted'];?></td>
			<td valign="top" align="center"  ><A HREF="popup.php?name=tkk3&file=readtkk3_1&id=<?php echo $arr['tkk3']['id'];?> " onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 600} )" class="highslide"><img alt=อ่าน src="images/read.png" width=20></A></td>
			<td valign="top" align="center"  ><font color="#339900"> รับแล้ว</font></td>
		</tr>
                                          <tr>
                                            <td colspan="5" height="1" class="dotline" color=FFFF00></td>
                                          </tr>
<?php  }?>	
<?php 
}
?>
</table>
				&nbsp;<?php 
				SplitPage($page,$totalpage,"?name=tkk3&file=search&search=$search");
				echo $ShowSumPages ;
				echo $ShowPages ;
				?>
		</TD>
	</TR>
</TABLE>
		</TD>
	</TR>
</TABLE>