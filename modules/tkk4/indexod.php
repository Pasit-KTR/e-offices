<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<TABLE align=center  cellSpacing=0 cellPadding=0 width=100% height="500"border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
<?php 
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$query = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($query);
		$query = $db->select_query("SELECT * FROM ".TB_usersch." WHERE id='".$arr['user']['sangkad']."' ");
		$arr['usersch'] = $db->fetch($query);
?> 
&nbsp;&nbsp;<img src="images/back.png" align="absmiddle" >&nbsp;&nbsp;<B>หนังสือราชการเข้าใหม่ของ<?php  echo $arr['usersch']['name'];?></B>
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
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$query = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($query);

		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$query = $db->select_query("SELECT * FROM ".TB_usersch." WHERE id='".$arr['user']['sangkad']."' ");
		$arr['usersch'] = $db->fetch($query);

//แสดงบทความ
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$query1 = $db->select_query("SELECT * FROM ".TB_TKK4." WHERE category like '%,".$arr['user']['sangkad'].",%' ORDER by update_date DESC  ");
		$count=0;
		$i=1;
		while($arr['tkk4'] = $db->fetch($query1))
	{

$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$query = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk4']['cat']."'  ");
		$arr['user'] = $db->fetch($query);

$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$query = $db->select_query("SELECT * FROM ".TB_TKK4_COMMENT." WHERE tkk4_id='".$arr['tkk4']['id']."' and catno='".$arr['user']['sangkad']."' ORDER BY id ");
	$arr['comment'] = $db->fetch($query);
?>
 <?php 
		if(($arr['tkk4']['id']!=$arr['comment']['tkk4_id'])AND($arr['user']['sangkad']!=$arr['comment']['catno'])){ 	  
?>
			<?php
				$__tabain_od = function_exists('mo_tkk4_format_tabain') ? mo_tkk4_format_tabain($arr['tkk4'], false) : trim((string)($arr['tkk4']['tabain'] ?? ''));
				$__tabain_od_disp = ($__tabain_od !== '' && strpos($__tabain_od, 'ศธ') !== 0) ? ('ศธ ' . $__tabain_od) : $__tabain_od;
			?>
			<tr bgcolor="#FFFFFF">
			<td valign="top"align="center" ><font color="#FF0000">&nbsp;<?php echo htmlspecialchars($__tabain_od_disp, ENT_QUOTES, 'UTF-8');?></font></td> 
			<td valign="top"><img src="images/krut.png" width=15 align="absmidd">&nbsp;&nbsp;<font color="#FF0000"><?php echo $arr['tkk4']['topic'];?></font></td>
			<td valign="top"><CENTER><font color="#FF0000"><?php echo ThaiTimeConvert($arr['tkk4']['post_date'],'','');?></font></CENTER></td>
			<td valign="top"><CENTER><font color="#FF0000"><?php  echo $arr['user']['category_name'];?><br>โทร : <?php  echo $arr['user']['tel'];?></font></CENTER></td>
			<td valign="top"><CENTER>	<A HREF="popup.php?name=tkk4&file=readtkk4_od&id=<?php echo$arr['tkk4']['id'];?> " onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 800} )" class="highslide"><IMG SRC="images/read.png" width="20"></CENTER></td>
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

