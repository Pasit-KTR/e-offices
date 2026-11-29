<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
 <?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$query = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($query);
?>
<TABLE cellSpacing=0 cellPadding=0 width=100% height=500 border=0>
      <TBODY>
        <TR>
          <TD width="100%" vAlign=top><img src="images/back.png" align="absmiddle" >&nbsp;&nbsp;<B><font color=red><b>หนังสือรอแนบไฟล์ของ<?php  echo $arr['user']['category_name'];?></b></font></CENTER>
<form action="?name=admin&file=tkk4&op=tkk4_del&action=multidel" name="myform" method="post">
 <table width="100%" cellspacing="1" cellpadding="0" >
  <tr bgcolor="#336633" height=25>
		<td  align=center width="10%"><font color="#FFFFFF"><B>เลขทะเบียน</B></font></td>
		<td  align=center width="50%"><font color="#FFFFFF"><B>เรื่อง</B></font></td>
		<td width="15%" align=center ><font color="#FFFFFF"><B>ลงวันที่</B></font></td>
		<td align=center width="20%"  ><font color="#FFFFFF"><B>ถึง</B></font></td>
		<td width="5%" align=center ><font color="#FFFFFF"><B>แนบไฟล์</B></font></td>
  </tr>  
 <?php 
//	CheckUser($_SESSION['user_user']);
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$query = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($query);
//แสดงบทความ
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 10 ;
$SUMPAGE = $db->num_rows(TB_TKK4,"id","$SQLwhere category='".$arr['user']['id']."' ");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;
$query1 = $db->select_query("SELECT * FROM ".TB_TKK4." WHERE category='".$arr['user']['id']."' ORDER BY id DESC LIMIT $goto, $limit   ");

while($arr['tkk4'] = $db->fetch($query1))
	{
 ?>
<tr bgcolor="#FFFFFF">
	<td valign="top" align="left" >&nbsp;<?php echo $arr['tkk4']['tabain'];?><?php echo $arr['tkk4']['idtabain'];?></td> 
    <td valign="top"><?php echo $arr['tkk4']['topic'];?></td>
	<td  align="center"><?php echo ThaiTimeConvert($arr['tkk4']['post_date'],'','');?></td>
	<td valign="top"><?php  echo nl2br($arr['tkk4']['group_ska']);?> </td>
	<td valign="top" align="center">
 <?php 
					 if($arr['tkk4']['namecom']){ 	  
?>
<a href="?name=tkk4&amp;file=addschool&amp;op=tkk4_edit&amp;id=<?php echo intval($arr['tkk4']['id']);?>" class="btn btn-primary btn-sm text-nowrap fw-semibold">📎 แนบไฟล์</a>
<?php  } else { echo '<a href="?name=tkk4&amp;file=addschool&amp;op=tkk4_edit&amp;id=' . intval($arr['tkk4']['id']) . '" class="btn btn-primary btn-sm text-nowrap fw-semibold">📎 แนบไฟล์</a>';}?>
		</td>
		</tr>
        <tr>
                <td colspan="6" height="1" class="dotline" color=FFFF00></td>
        </tr>
<?php 
}
$db->closedb ();
//จบการแสดงข่าวสาร
?> 
</table>
 </form>						
			</TD>
        </TR>
    </TABLE>	
				<?php 
				SplitPage($page,$totalpage,"?name=tkk4&file=updatetabain&op=tkk4_read&category=".$_GET['category']."");
				echo $ShowSumPages ;
				echo $ShowPages ;
				?>
		  </TD>
        </TR>
      </TBODY>
    </TABLE>