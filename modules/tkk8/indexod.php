<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<TABLE align=center  cellSpacing=0 cellPadding=0 width=100% height="500"border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
&nbsp;&nbsp;<img src="images/back.png" align="absmiddle" >&nbsp;&nbsp;<B>หนังสือทั่วไปเข้าใหม่</B>
<TABLE width="100%" align=center cellSpacing=0 cellPadding=0 border=0>
 <table width="100%" cellspacing="2" cellpadding="2" >
  <tr bgcolor="#336633" height=25>
		<td  align=center width="10%"><font color="#FFFFFF"><B>เลขหนังสือ</B></font></td>
		<td  align=center width="50%"><font color="#FFFFFF"><B>เรื่อง</B></font></td>
		<td width="10%" align=center ><font color="#FFFFFF"><B>ว/ด/ป/ที่ส่ง</B></font></td>
		<td width="20%"  align=center ><font color="#FFFFFF"><B>จาก</B></font></td>
		<td width="5%"  align=center ><font color="#FFFFFF"><B>ดู</B></font></td>
		<td width="5%"  align=center ><font color="#FFFFFF"><B>สถานะ</B></font></td>
  </tr>  
<?php 
//แสดงบทความ
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$query = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($query);

		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$query1 = $db->select_query("SELECT * FROM ".TB_TKK8." WHERE category like '%,".$arr['user']['sangkad'].",%' ORDER by update_date DESC  ");
		while($arr['tkk8'] = $db->fetch($query1))
	{
	//Check Comment
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$query = $db->select_query("SELECT * FROM ".TB_TKK8_COMMENT." WHERE tkk8_id='".$arr['tkk8']['id']."' and catno='".$arr['user']['sangkad']."' ORDER BY id ");
		$arr['comment'] = $db->fetch($query);
?>
 <?php 
		if(($arr['tkk8']['id']!=$arr['comment']['tkk8_id'])){ 	  
?>
			<tr bgcolor="#FFFFFF">
			<td valign="top"align="center" ><font color="#FF0000">&nbsp;ศธ <?php echo$arr['tkk8']['tabain'];?></font></td> 
			<td valign="top"><img src="images/krut.png" width=15 align="absmidd">&nbsp;&nbsp;<font color="#FF0000"><?php echo $arr['tkk8']['topic'];?></font></td>
			<td valign="top"><CENTER><font color="#FF0000"><?php echo ThaiTimeConvert($arr['tkk8']['post_date'],'','');?></font></CENTER></td>
			<td valign="top"><CENTER><font color="#FF0000"><?php  echo $arr['user']['category_name'];?><br>โทร : <?php  echo $arr['user']['tel'];?></font></CENTER></td>
			<td valign="top"><CENTER>	<A HREF="popup.php?name=tkk8&file=readtkk8_od&id=<?php echo$arr['tkk8']['id'];?> " onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 800} )" class="highslide"><IMG SRC="images/read.png" width="20"></CENTER></td>
			<td valign="top"><CENTER><font color="#FF0000">ยังไม่รับ</font></CENTER></td>
		</tr>
        <tr>
             <td colspan="5" height="1" class="dotline" color=FFFF00></td>
        </tr>
<?php }?>
<?php 
}
$db->closedb ();
//จบการแสดงข่าวสาร
?> 																																	
</table>
 </form>		
 </TR>
 </TD>
 </TABLE>
		  </TD>
        </TR>
      </TBODY>
    </TABLE>

