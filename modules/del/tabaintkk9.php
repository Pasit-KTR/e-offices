<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
 <TABLE width=100%  border="0" align="left" cellpadding="0" cellspacing="0">
    <TR>
		<TD Valign="top" >
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);

if($_GET['year']){
	$SQLwhere = " year='".$_GET['year']."' ";
	$SQLwhere2 = " WHERE year='".$_GET['year']."' ";
}

$res['tkk9'] = $db->select_query("SELECT * FROM ".TB_TKK9." $SQLwhere2  ");
$arr['tkk9'] = $db->fetch($res['tkk9']);

$res['category'] = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." WHERE name='".$arr['tkk9']['year']."' ");
$arr['category'] = $db->fetch($res['category']);
?>

<form name="form3" method="post" action="?name=del&file=tabaintkk9&year=<?php  echo $arr['category']['name']; ?>">
<table width=100%  border="0" align="left" cellpadding="0" cellspacing="0">
    <tr class="unnamed1">
	<td align="left" width="60%" class="unnamed2"><A HREF="?name=del&file=from">&nbsp;&nbsp;<img alt=ย้อนกลับ src="images/back.png" align="absmiddle" ></A>&nbsp;&nbsp;<B>ทะเบียนรับหนังสือราชการ <?=WEB_AREA;?> ปี <?php  echo $arr['category']['name']; ?></B></td>
	<td width="20%" class="unnamed2"><div align="right"><B>ระบุชื่อหนังสือที่ต้องการคันหา&nbsp;&nbsp;</B> </div></td>
	<td align="right" width="15%"><input name="search" type="text" id="search" value="<?=htmlspecialchars((string)($_REQUEST['search'] ?? ''), ENT_QUOTES, 'UTF-8');?>"></td>
	<td width="5%"><div align="right"><input type="submit" name="Submit2" value="ค้นหา">&nbsp;&nbsp;</div></td>
    </tr>
  </table>
  </form>
</td>
</tr>
<tr>
<td Valign="top" >
 <form action="?name=del&file=tkk9del&op=tkk9_del&action=multidel" name="myform" method="post">
<table width=100%  height=500   border="0" align="left" cellpadding="0" cellspacing="0">
    <tr >
		<td Valign="top" >
<table width="100%"   border="0" align="center" cellpadding="0" cellspacing="1" bordercolor="#999999" bordercolordark="#FFFFFF">
	<tr height=25 bgcolor="#336633">
		<td width="60"align="center"><font color="#FFFFFF"><B>ลำดับ</B></font></td>
		<td width="320"align="center"><font color="#FFFFFF"><B>เรื่อง</B></font></td>
		<td width="30"align="center"><font color="#FFFFFF"><B>ลบ</B></font></td>
		<td width="120"align="center"><font color="#FFFFFF"><B>ลบคอมเม้น</B></font></td>
	</tr>
<?php 
if($_GET['year']){
	$SQLwhere = " year='".$_GET['year']."' ";
	$SQLwhere2 = " WHERE year='".$_GET['year']."' ";
}
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 10 ;
$SUMPAGE = $db->num_rows(TB_TKK9,"id","$SQLwhere and  topic like '%" . mysql_real_escape_string((string)($search ?? "")) . "%'  ");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;

$res['tkk9'] = $db->select_query("SELECT * FROM ".TB_TKK9." $SQLwhere2 and topic like '%" . mysql_real_escape_string((string)($search ?? "")) . "%' ORDER BY id DESC LIMIT $goto, $limit ");
$count=0;
while($arr['tkk9'] = $db->fetch($res['tkk9'])){

$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk9']['category']."'  ");
$arr['user'] = $db->fetch($res['user']);
 ?> 
 <tr bgcolor="#FFFFFF">
	<td  align="left"valign="top">&nbsp;<?php echo thainumDigit($arr['tkk9']['id']); ?></td>
	
	<td  align="left"valign="top">
	<?php 
					 if($arr['tkk9']['topic']){ 	  
?>
	&nbsp;<?php echo thainumDigit($arr['tkk9']['topic']); ?>
<?php  } else {echo "&nbsp;<font color=red>หนังสือค้างส่ง</font>";}?>		
	</td>
	<td align="center"valign="top"><input type="checkbox" name="list[]" value="<?php  echo $arr['tkk9']['id'];?>"></td>
	<td align="left"valign="top">&nbsp;

<?php 


//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);

		$res['comment'] = $db->select_query("SELECT * FROM ".TB_TKK9_COMMENT." WHERE tkk9_id='".$arr['tkk9']['id']."' ORDER BY id ");
		$count=0;
		while($arr['comment'] = $db->fetch($res['comment'])){

?>	
<input type="checkbox" name="list[]" value="<?php  echo $arr['comment']['id'];?>">
<?php 
$count++;

}

//จบการแสดงข่าวสาร
?>

											</td>
  </tr>
                                          <tr>
                                            <td colspan="7" height="1" class="dotline"></td>
                                          </tr>

<?php 
}
?>
  
</table>	
<div align=right>
				<?php 
				SplitPage($page,$totalpage,"?name=tkk9&file=tabaintkk9&op=tkk9_read&year=".$arr['category']['name']."&search=$search");
				echo $ShowSumPages ;
				echo $ShowPages ;
				?>
 <input type="button" name="CheckAll" value="Check All" onclick="checkAll(document.myform)" >
 <input type="button" name="UnCheckAll" value="Uncheck All" onclick="uncheckAll(document.myform)" >
 <input type="hidden" name="ACTION" value="tkk9_del">
 <input type="submit" value="Delete" onclick="return delConfirm(document.myform)">
 </form>
 </div>

		  </TD>
        </TR>
      </TBODY>
    </TABLE>
		  </TD>
        </TR>
      </TBODY>
    </TABLE>