<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<TABLE cellSpacing=0 cellPadding=0 width=100%   align=center  border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
<?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
?> 
  <table width=100%   border="0" align="right" cellpadding="0" cellspacing="0">
    <tr class="unnamed1">
		<td  width="100%"  class="unnamed2">&nbsp;&nbsp;<img src="images/back.png" align="absmiddle" ></A>&nbsp;&nbsp;<B>เอกสารเข้าใหม่&nbsp;ของ&nbsp;<?php  echo $arr['user']['category_name'];?></B></td>
    </tr>
  </table>
  </TD>
  </TR>
  <TR>
  <TD>
<TABLE cellSpacing=0 cellPadding=0 width=100%  height=500 align=center  border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
			<TABLE width="100%"  align=center  cellSpacing=1 cellPadding=1 border=0>
				<tr bgcolor="#336633" height=25>
				<td width="50%" align="center"><font color="#FFFFFF"><B>เรื่อง</B></font></td>
				<td width="15%" align="center"><font color="#FFFFFF"><B>วันที่ส่ง</B></font></td>
				<td width="20%" align="center"><font color="#FFFFFF"><B>เจ้าของเรื่อง</B></font></td>
				<td width="5%" align="center"><font color="#FFFFFF"><B>ดูเอกสาร</B></font></td>
				<td width="5%" align="center"><font color="#FFFFFF"><B>ลงทะเบียน</B></font></td>
		</tr>  
 <?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//แสดงบทความ
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['tkk9'] = $db->select_query("SELECT * FROM ".TB_TKK9." WHERE category like '%,".$arr['user']['id'].",%' ORDER by id DESC    ");
$count=0;
$i=1;
while($arr['tkk9'] = $db->fetch($res['tkk9']))
	{
	//Check Comment
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['comment'] = $db->select_query("SELECT * FROM ".TB_TKK9_COMMENT." WHERE tkk9_id='".$arr['tkk9']['id']."' and catno='".$arr['user']['id']."' ORDER BY id ");
	$arr['comment'] = $db->fetch($res['comment']);

	?>
 <?php 
		if(($arr['tkk9']['id']!=$arr['comment']['tkk9_id'])){ 	  
?>
			<tr bgcolor=#FFFFFF>
			<td>&nbsp;<img src="images/krut.png" width=15 align="absmiddle">&nbsp;&nbsp;<?php echo $arr['tkk9']['topic'];?></font></td>
			<td align="center" ><font color="#FF0000"><?php echo ThaiTimeConvert($arr['tkk9']['post_date'],'','2');?></font></td>
			<td > <?php  echo $arr['tkk9']['posted'];?> </td>
			<td align="center" ><a href="?name=tkk9&file=readtkk9_1&id=<?php echo $arr['tkk9']['id'];?>"><img src="images/read.png" width=20></td>
			<FORM NAME="Form2" METHOD=POST ACTION="?name=tkk9&file=comment&id=<?php echo $arr['tkk9']['id'];?>">
			<td  align="center"  >	
			<INPUT TYPE="hidden" NAME="CATNO" VALUE="<?=$arr['user']['id'];?> "  readonly style=\"color: #FF0000" >
			<button type="submit" name="submit" value="submit" class="btn btn-success btn-sm py-0 px-2" title="จัดเก็บ">💾 จัดเก็บ</button>
			</FORM>
			</td>
			</tr>
            <tr>
             <td colspan="5" height="1" class="dotline" color=FFFF00></td>
            </tr>
 <?php  }?>	
<?php 
	$i++;
?>
	<?php 
$count++;
if (($count%1) == 0) { echo ""; $count=0; }
}
$db->closedb ();
//จบการแสดงข่าวสาร
?> 
</table>	
			<!-- End tkk9 -->
		  </TD>
        </TR>
    </TABLE>
		  </TD>
        </TR>
      </TBODY>
    </TABLE>