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
?> 
<form name="form3" method="post" action="?name=supper&file=tabainsupper">

  <table width=100%  bgcolor=FFFFCC border="0" align="left" cellpadding="0" cellspacing="0">
    <tr>
		<td align=left width="60%" class="unnamed2"><A HREF="?name=supper&file=tabainsupper">&nbsp;&nbsp;<img src="images/top.png"width=32 align="absmiddle" ></A>&nbsp;&nbsp;<B>ทะเบียนบันทึกการนิเทศ  ออกเยี่ยม โรงเรียนในสังกัด</font></B></td>
		<td width="20%"><B>ระบุชื่อหนังสือที่ต้องการค้นหา</B></td>
		<td width="15%"><input name="search" type="text" id="search" value="<?=htmlspecialchars((string)($_REQUEST['search'] ?? ''), ENT_QUOTES, 'UTF-8');?>"></td>
		 <td width="5%"><div align="left">&nbsp;&nbsp;<input type="submit" name="Submit2" value="ค้นหา"></div></td>
    </tr>
  </table>

  </form>
<?php 
$strSQL = "SELECT * FROM ".TB_SUPPER." where posted='".$arr['user']['id']."' and topic like '%" . mysql_real_escape_string((string)($search ?? "")) . "%'  ";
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
<?php 
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 15 ;
$SUMPAGE = $db->num_rows(TB_SUPPER,"id","$SQLwhere  topic like '%" . mysql_real_escape_string((string)($search ?? "")) . "%'  ");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;

$res['supper'] = $db->select_query("SELECT * FROM ".TB_SUPPER." WHERE  topic like '%" . mysql_real_escape_string((string)($search ?? "")) . "%'  ORDER BY id DESC LIMIT $goto, $limit ");
$count=0;
while($arr['supper'] = $db->fetch($res['supper'])){
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['supper']['posted']."'  ");
$arr['user'] = $db->fetch($res['user']);
$res['approval'] = $db->select_query("SELECT * FROM ".TB_APPROVAL." WHERE id='".$arr['supper']['approval_id']."'  ");
$arr['approval'] = $db->fetch($res['approval']);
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
	<td>&nbsp;<?php  echo $arr['user']['category_name']; ?></td>
  </tr>
<?php 
}
?>
</table>
				<?php 
				SplitPage($page,$totalpage,"?name=supper&file=tabainsupper&op=supper_read&category=".$_GET['category']."");
				echo $ShowSumPages ;	
				echo $ShowPages ;
				?> 
		  </TD>
        </TR>
      </TBODY>
    </TABLE>
</html>