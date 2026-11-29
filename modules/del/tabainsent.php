<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<TABLE width=100%   border="0" align="left" cellpadding="0" cellspacing="0">
    <TR>
		<TD Valign="top" >
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
if($_GET['year']){
	$SQLwhere = " year='".$_GET['year']."' ";
	$SQLwhere2 = " WHERE year='".$_GET['year']."' ";
}

$res['tkk4'] = $db->select_query("SELECT * FROM ".TB_TKK4." $SQLwhere2  ");
$arr['tkk4'] = $db->fetch($res['tkk4']);

$res['category'] = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." WHERE name='".$arr['tkk4']['year']."' ");
$arr['category'] = $db->fetch($res['category']);
?>
<form name="form3" method="post" action="?name=del&&file=tabainsentsema&op=read&year=<?php  echo $arr['category']['name']; ?> ">
  <table width=100%  border="0" align="left" cellpadding="0" cellspacing="0">
    <tr class="unnamed1">
		<td  width="60%" class="unnamed2"><A HREF="?name=del&file=from">&nbsp;&nbsp;<img alt=ย้อนกลับ src="images/back.png" align="absmiddle" ></A>&nbsp;&nbsp;<B>&nbsp;&nbsp;<B>ทะเบียนส่งหนังสือราชการ ปี <?php  echo $arr['category']['name']; ?></B></td>
		<td width="20%" class="unnamed2"><div align="right"><strong>ระบุชื่อหนังสือที่ต้องการค้นหา&nbsp;&nbsp;</strong></div></td>
		<td align="right" width="15%"><input name="search" type="text" id="search" value="<?=htmlspecialchars((string)($_REQUEST['search'] ?? ''), ENT_QUOTES, 'UTF-8');?>"></td>
      <td width="5%"><div align="right"><input type="submit" name="Submit2" value="ค้นหา">&nbsp;&nbsp;</div></td>
    </tr>
  </table>
  </form>
  </TD>
  </TR>
  <TR>
  <TD>
 <form action="?name=del&file=tkk4del&op=tkk4_del&action=multidel" name="myform" method="post">
<table width=100%  height=500 border="0" align="left" cellpadding="0" cellspacing="0">
    <tr>
		<td Valign="top" >
<table width="100%"  border="0" align="center" cellpadding="1" cellspacing="1" bordercolor="#000000" >
	<tr bgcolor="#6dbae0">
		<td width="10%" align="center"><font color="#FFFFFF">เลขหนังสือ</font></td>
		<td width="50%" align="center"><font color="#FFFFFF">เรื่อง</font></td>
		<td width="10%" align="center"><font color="#FFFFFF">วัน เดือน ปี</font></td>
		<td width="15%" align="center"><font color="#FFFFFF">จาก</font></td>
		<td width="5%"align="center"><font color="#FFFFFF">ลบ</font></td>
	</tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);

		$res['category'] = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." ORDER BY id ");
		$arr['category'] = $db->fetch($res['category']);
?>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
if($_GET['year']){
	$SQLwhere = " year='".$_GET['year']."' ";
	$SQLwhere2 = " WHERE year='".$_GET['year']."' ";
}
//แสดงบทความ
$limit = 10 ;
$SUMPAGE = $db->num_rows(TB_TKK4,"id","$SQLwhere2 and  topic like '%" . mysql_real_escape_string((string)($search ?? "")) . "%'  ");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$search=$_POST['search'];
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;

$res['tkk4'] = $db->select_query("SELECT * FROM ".TB_TKK4." $SQLwhere2 and  topic like '%" . mysql_real_escape_string((string)($search ?? "")) . "%'  ORDER BY id DESC LIMIT $goto, $limit ");
$count=0;
while($arr['tkk4'] = $db->fetch($res['tkk4'])){
?>
<tr bgcolor="#FFFFFF">
	<td valign="top"><div align="left">&nbsp;<?php  echo $arr['tkk4']['tabain']; ?></div></td>
	<td valign="top"><div align="left">&nbsp;&nbsp;<A HREF="?name=tkk4&file=readtkk4_3&id=<?php  echo $arr['tkk4']['id']; ?>">&nbsp;<?php echo $arr['tkk4']['topic']; ?></A></div></td>
	<td align="center" valign="top"><?php echo thai_date_fullmonth(strtotime($arr['tkk4']['date']),'','');?></td>
	<td valign="top"><div align="left">&nbsp;<?=WEB_AREA;?></div></td>
	<td valign="top"><div align="left">&nbsp;<input type="checkbox" name="list[]" value="<?php  echo $arr['tkk4']['id'];?>"></div></td>
  </tr>
            <tr>
             <td colspan="5" height="1" class="dotline" color=FFFF00></td>
            </tr>
<?php 
}
?>
</table>
<div align=right>
				<?php 
				SplitPage($page,$totalpage,"?name=tkk4&file=tabainsent&op=tkk4_read&year=".$arr['category']['name']."&search=$search");
				echo $ShowSumPages ;
				echo $ShowPages ;
				?>
 <input type="button" name="CheckAll" value="Check All" onclick="checkAll(document.myform)" >
 <input type="button" name="UnCheckAll" value="Uncheck All" onclick="uncheckAll(document.myform)" >
 <input type="hidden" name="ACTION" value="tkk4_del">
 <input type="submit" value="Delete" onclick="return delConfirm(document.myform)">
 </form>
 </div>
 &nbsp;&nbsp;

		  </TD>
        </TR>
    </TABLE>
		  </TD>
        </TR>
      </TBODY>
    </TABLE>