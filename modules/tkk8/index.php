<?php 
CheckUsersch($_SESSION['usersch_user'], $_SESSION['usersch_pwd']);
?>
<TABLE align=center  cellSpacing=0 cellPadding=0 width=100% height="500"border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
<?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE username='".$_SESSION['usersch_user']."' ");
		$arr['usersch'] = $db->fetch($res['usersch']);
?> 
		  <A HREF="?name=tkk3&file=tabainperson">&nbsp;&nbsp;<img alt=ย้อนกลับ src="images/back.png" align="absmiddle" ></A>&nbsp;&nbsp;<B>หนังสือเวียนเข้าใหม่ของ<?php  echo $arr['usersch']['name'];?></B>
<TABLE width="100%" align=center cellSpacing=1 cellPadding=0 border=0>
  <tr bgcolor="#336633" height=25>
		<td  align=center width="60%"><font color="#FFFFFF"><B>เรื่อง</B></font></td>
		<td width="15%" align=center ><font color="#FFFFFF"><B>ว/ด/ป/ที่ส่ง</B></font></td>
		<td width="20%"  align=center ><font color="#FFFFFF"><B>จาก</B></font></td>
		<td width="5%"  align=center ><font color="#FFFFFF"><B>ดู</B></font></td>
  </tr>  
 <?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE username='".$_SESSION['usersch_user']."' ");
		$arr['usersch'] = $db->fetch($res['usersch']);
//แสดงบทความ
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['tkk8'] = $db->select_query("SELECT * FROM ".TB_TKK8." WHERE category like '%,".$arr['usersch']['id'].",%' ORDER by update_date DESC ");
$count=0;
$i=1;
while($arr['tkk8'] = $db->fetch($res['tkk8']))
	{
	//Check Comment
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['comment'] = $db->select_query("SELECT * FROM ".TB_TKK8_COMMENT." WHERE tkk8_id='".$arr['tkk8']['id']."' and catno='".$arr['usersch']['id']."' ORDER BY id ");
	$arr['comment'] = $db->fetch($res['comment']);
?>
 <?php 
		if(($arr['tkk8']['id']!=$arr['comment']['tkk8_id'])){ 	  
?>
			<tr bgcolor="#FFFFFF">	
			<td valign="top"><font color="#FF0000"><img src="images/new.png" width=15 align="absmidd">&nbsp;&nbsp;<?php echo $arr['tkk8']['topic'];?></font></td>
			<td valign="top"align=center><font color="#FF0000"><?php echo ThaiTimeConvert($arr['tkk8']['post_date'],'','');?></font></td>
			<td valign="top"align=center><font color="#FF0000"><?php  echo $arr['tkk8']['posted'];?></font></td>
			<td valign="top"align=center><font color="#FF0000"><a href="?name=tkk8&file=readtkk8&id=<?php echo $arr['tkk8']['id'];?>"><img alt=อ่าน src="images/read.png" width=20/></A></font>
			</td>
		</tr>
        <tr>
             <td colspan="4" height="1" class="dotline" color=FFFF00></td>
        </tr>
<?php  } ?>
<?php 
}
$db->closedb ();
//จบการแสดงข่าวสาร
?> 																																
</table>
		  </TD>
        </TR>
      </TBODY>
    </TABLE>

