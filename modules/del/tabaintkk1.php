<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<TABLE width="100%" align=center  cellSpacing=0 cellPadding=0 border=0>
	<TR>
		<TD valign="top">
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
if($_GET['year']){
	$SQLwhere = " year='".$_GET['year']."' ";
	$SQLwhere2 = " WHERE year='".$_GET['year']."' ";
}

$res['tkk1'] = $db->select_query("SELECT * FROM ".TB_TKK2." $SQLwhere2  ");
$arr['tkk1'] = $db->fetch($res['tkk1']);

$res['category'] = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." WHERE name='".$arr['tkk1']['year']."' ");
$arr['category'] = $db->fetch($res['category']);
?>
<form name="form3" method="post" action="?name=del&file=tabainbook1&year=<?php  echo $arr['category']['name']; ?>"> 
  <table width=100%   border="0" align="right" cellpadding="0" cellspacing="0">
    <tr class="unnamed1">
		<td  width="60%"  class="unnamed2"><A HREF="?name=tkk1&file=tabainbook">&nbsp;&nbsp;<img alt=ย้อนกลับ src="images/back.png" align="absmiddle" ></A>&nbsp;&nbsp;<B>ทะเบียนหนังสือเวียนภายใน</B></td>
		<td width="20%" class="unnamed2"><div align="right"><strong>ระบุชื่อหนังสือที่ต้องการคันหา&nbsp;&nbsp;</strong></div></td>
		<td width="15%" align="right" ><input name="search" type="text" id="search" value="<?=htmlspecialchars((string)($_REQUEST['search'] ?? ''), ENT_QUOTES, 'UTF-8');?>"></td>
      <td width="5%"><div align="right"><input type="submit" name="Submit2" value="ค้นหา">&nbsp;&nbsp;</div></td>
    </tr>
  </table>
  </form>
 <form action="?name=del&file=tkk1del&op=tkk1_del&action=multidel" name="myform" method="post">
 <input type="hidden" name="csrf_token" value="<?=htmlspecialchars(mo_csrf_token(), ENT_QUOTES, 'UTF-8');?>">
<table width=100%  height=500 border="0" align="right" cellpadding="0" cellspacing="0"Valign="top">
<tr>
<td Valign="top">
<table width="99%"  border="0" align="center" cellpadding="3" cellspacing="2" bordercolor="#999999" bordercolordark="#FFFFFF">
	<tr bgcolor="6dbae0">
		<td width="50" class="unnamed2"><font color="#FFFFFF"><div align="center" class="style3">ลำดับที่</div></font></td>
		<td width="550" class="unnamed2"><font color="#FFFFFF"><div align="center" class="style3">เรื่อง</div></font></td>
		<td width="150" class="unnamed2"><font color="#FFFFFF"><div align="center" class="style3">วัน เดือน ปี</div></font></td>
		<td width="200" class="unnamed2"><font color="#FFFFFF"><div align="center" class="style3">จาก</div></font></td>
		<td width="50" class="unnamed2"><font color="#FFFFFF"><div align="center" class="style3">อ่าน</div></font></td>
	</tr>
<?php 

$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 10 ;
$SUMPAGE = $db->num_rows(TB_TKK2,"id","$SQLwhere and  topic like '%" . mysql_real_escape_string((string)($search ?? "")) . "%'  ");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;

$res['tkk1'] = $db->select_query("SELECT * FROM ".TB_TKK2." $SQLwhere2 and topic like '%" . mysql_real_escape_string((string)($search ?? "")) . "%' ORDER BY id DESC LIMIT $goto, $limit ");
$count=0;
while($arr['tkk1'] = $db->fetch($res['tkk1'])){
  if ($i%2==0) 
{
				?><tr bgcolor="#F0FFFF"><?php 
			} else {
				?><tr bgcolor="#FFFFFF"><?php 
} ?>
	<td class="unnamed2"><div align="center">&nbsp;&nbsp;<?php echo $arr['tkk1']['id'];?></div></td>
	<td class="unnamed2"><div align="left"><img src="images/krut.png" width=15 align="absmiddle">&nbsp;&nbsp;<?php echo $arr['tkk1']['topic'];?></div></td>
	<td class="unnamed2"><div align="center">&nbsp;<?php echo ThaiTimeConvert($arr['tkk1']['post_date'],'','');?></div></td>
	<td class="unnamed2"><div align="left">&nbsp;<?php  echo $arr['tkk1']['posted'];?></div></td>
	<td  class="unnamed2"><input type="checkbox" name="list[]" value="<?php  echo $arr['tkk1']['id'];?>"></td>
  </tr>
<?php 
	$i++;
}
?>
</table>
<div align=right>
<input type="button" name="CheckAll" value="Check All" onclick="checkAll(document.myform)" >
 <input type="button" name="UnCheckAll" value="Uncheck All" onclick="uncheckAll(document.myform)" >
 <input type="hidden" name="ACTION" value="tkk1_del">
 <input type="submit" value="Delete" onclick="return delConfirm(document.myform)"> 
 </form>
</div>
			</TD>
        </TR>
    </TABLE>	
&nbsp;&nbsp;
				<?php 
				SplitPage($page,$totalpage,"?name=tkk1&file=tabainbook1&year=".$arr['category']['name']."&search=$search");
				echo $ShowSumPages ;
				echo $ShowPages ;
				?>
			</TD>
        </TR>
    </TABLE>	
