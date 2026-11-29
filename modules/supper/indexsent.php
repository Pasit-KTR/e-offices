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
<form name="form3" method="post" action="?name=supper&file=indexsent">

  <table width=100%  bgcolor=FFFFCC border="0" align="left" cellpadding="0" cellspacing="0">
    <tr>
		<td align=left width="60%" class="unnamed2"><A HREF="?name=supper&file=indexsent">&nbsp;&nbsp;<img src="images/top.png"width=32 align="absmiddle" ></A>&nbsp;&nbsp;<B>ทะเบียนบันทึกการนิเทศ ของ  <?php  echo $arr['user']['category_name'];?></font></B></td>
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
   <td width="20%" align=center ><font color="#FFFFFF"><B>วันที่ขอไปราชการ</B></font></td>
   <td width="15%" align=center ><font color="#FFFFFF"><B>วันที่บันทึก</B></font></td>
   <td width="5%"  align=center ><font color="#FFFFFF"><B>ดูเรื่อง</B></font></td>
	<td width="10%" align=center ><font color="#FFFFFF"><B>แนบไฟล์</B></font></td>
  <td width="3%"  align=center ><font color="#FFFFFF"><B>ลบ</B></font></td>
    </tr>  
<tr>
<td>


<?php 
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 10 ;
$SUMPAGE = $db->num_rows(TB_SUPPER,"id","$SQLwhere  posted='".$arr['user']['id']."' and topic like '%" . mysql_real_escape_string((string)($search ?? "")) . "%'  ");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;

$res['supper'] = $db->select_query("SELECT * FROM ".TB_SUPPER." WHERE posted='".$arr['user']['id']."' and topic like '%" . mysql_real_escape_string((string)($search ?? "")) . "%'  ORDER BY id DESC LIMIT $goto, $limit ");
$count=0;
while($arr['supper'] = $db->fetch($res['supper'])){

$res['approval'] = $db->select_query("SELECT * FROM ".TB_APPROVAL." WHERE id='".$arr['supper']['approval_id']."'  ");
$arr['approval'] = $db->fetch($res['approval']);
 ?>

<tr bgcolor="#FFFFFF">
	<td align="center" ><IMG SRC="myoffice/<?php  echo $arr['supper']['praphet']; ?>.png"></td> 
	<td valign="top"align="left">&nbsp;<?php  echo $arr['supper']['topic']; ?></td>
	<td valign="top"align=center>&nbsp; <A HREF="javascript:NewWindow('popup2.php?name=approval&file=readapproval&id=<?php  echo $arr['supper']['approval_id']; ?>','acepopup','1024','760','center','front');"><?php echo thainumDigit("".thai_date_short(strtotime($arr['approval']['date']))."" );?> - <?php echo thainumDigit("".thai_date_short(strtotime($arr['approval']['date1']))."" );?></A></td>
	<td align="center">&nbsp;<?php echo thainumDigit(ThaiTimeConvert($arr['supper']['post_date'],'','2'));?></td>
     <td align="center" >&nbsp;<A HREF="javascript:NewWindow('popup2.php?name=supper&file=readsupper&id=<?php  echo $arr['supper']['id']; ?>','acepopup','1024','760','center','front');"><img alt=อ่าน src="images/read.png" width=20/></A>
	</td>
	<td  align="center">&nbsp;
<?php 
					 if($arr['supper']['comment1']=='แก้ไข'){ 	  
?>
<A HREF="?name=supper&file=bookperson&op=supper_edit&id=<?php  echo $arr['supper']['id']; ?>">จัดการแก้ไข</A>
<?php  } else {echo "";}?>	
 <?php 
					 if($arr['supper']['rabob']){ 	  
?>
<A HREF="?name=supper&file=tabain2&op=supper_edit&id=<?php  echo $arr['supper']['id'];?>"><IMG SRC="myoffice/<?php  echo $arr['supper']['rabob']; ?>.gif"></A>
<?php  } else {echo "";}?>
<?php 
	if  (($arr['supper']['comment1']=='หัวหน้างาน') OR ($arr['supper']['comment1']=='ผู้อำนวยการกลุ่ม') OR($arr['supper']['comment1']=='รองผู้อำนวยการ') OR ($arr['supper']['comment1']=='ผู้อำนวยการ') OR ($arr['supper']['comment1']=='รักษาการ') OR ($arr['supper']['comment1']=='')){
 ?>
<A HREF="?name=supper&file=bookperson&op=supper_edit&id=<?php  echo $arr['supper']['id'];?>"><font color=red>แนบไฟล์</font></A>
<?php  } ?>	
<?php 
					 if($arr['supper']['comment_b']){ 	  
?>
<A HREF="?name=supper&file=tabain&op=supper_edit&id=<?php  echo $arr['supper']['id']; ?>">ดำเนินการต่อ</A>
<?php  } else {echo ""; }?>
<?php 
					 if($arr['supper']['comment3']){ 	  
?>
<A HREF="?name=supper&file=tabain&op=supper_edit&id=<?php  echo $arr['supper']['id']; ?>">จัดเก็บ</A>
<?php  } else {echo "";}?>
</td>
 <td align="center" >
<?php if($_SESSION['user_user']){echo " <A HREF=\"?name=supper&file=index&op=supper_del&id=".$arr['supper']['id']."\"><IMG SRC=\"images/delete.png\"   BORDER=\"0\" ALIGN=\"absmiddle\"></A>";};?>
     </td>
  </tr>
<?php 
}
?>
</table>
				<?php 
				SplitPage($page,$totalpage,"?name=supper&file=indexsent&op=supper_read&category=".$_GET['category']."");
				echo $ShowSumPages ;	
				echo $ShowPages ;
				?> 
		  </TD>
        </TR>
      </TBODY>
    </TABLE>
</html>