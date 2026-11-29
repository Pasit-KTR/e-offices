<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<TABLE cellSpacing=0 cellPadding=0 width=100% border=0>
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
		<td  width="100%"  class="unnamed2">&nbsp;&nbsp;<img src="images/back.png" align="absmiddle" ></A>&nbsp;&nbsp;<B>แฟ้มส่งเอกสารทั่วไปถึงหน่วยงาน ของ <?php  echo $arr['user']['category_name'];?></B></td>
    </tr>
  </table>
  </TD>
  </TR>
  <TR>
  <TD>
<TABLE cellSpacing=0 cellPadding=0 width=100% height="500"border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
<TABLE width="100%" align=center cellSpacing=0 cellPadding=0 border=0>
<form action="?name=tkk8&file=index2&op=tkk8_del&action=multidel" name="myform" method="post">
 <table width="100%" cellspacing="2" cellpadding="1" >
  <tr bgcolor="#336633" height=25>
	<td width="5%"  align="center"><font color="#FFFFFF"><B>ที่</B></font></td>
   <td width="50%" align="center"><font color="#FFFFFF"><B>เรื่อง</B></font></td>
   <td width="20%" align="center"><font color="#FFFFFF"><B>ผู้ส่ง</B></font></td>
   <td width="15%" align="center"><font color="#FFFFFF"><B>วันที่ส่ง</B></font></td>
   <td width="5%" align="center"><font color="#FFFFFF"><B>ดูเอกสาร</B></font></td>
 <td width="5%" align="center"><font color="#FFFFFF"><B>ลบ</B></font></td>
  </tr>  
 <?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
//แสดงบทความ
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 10 ;
$SUMPAGE = $db->num_rows(TB_TKK8,"id","$SQLwhere cat ='".$arr['user']['id']."' ");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;
$res['tkk8'] = $db->select_query("SELECT * FROM ".TB_TKK8." WHERE cat ='".$arr['user']['id']."'  ORDER BY id DESC LIMIT $goto, $limit   ");
$count=0;
$i=1;
while($arr['tkk8'] = $db->fetch($res['tkk8']))
	{
	if ($i%2==0) 
			{
				?><tr bgcolor="#FFFFCC"><?php 
			} else {
				?><tr bgcolor="#FFFFFF" ><?php 
			} ?>
		<td valign="top"align="center"><?php  echo"".$i?></td> 
		<td valign="top">&nbsp;<img src="images/arrow_b.gif" width=15 align="absmiddle">&nbsp;&nbsp;<?php echo $arr['tkk8']['topic'];?></td>	
		<td valign="top"align="center"><?php  echo $arr['tkk8']['posted'];?></td>
		<td valign="top" align="center" ><?php echo ThaiTimeConvert($arr['tkk8']['post_date'],'','2');?></td>
		<td valign="top" align="center"  ><a href="?name=tkk8&file=readtkk8_1&id=<?php echo $arr['tkk8']['id'];?>"><img alt=อ่าน src="images/read.png" width=20/></a></td>
		<td valign="top"align="center" ><input type="checkbox" name="list[]" value="<?php  echo $arr['tkk8']['id'];?>"></td> 
	</tr>
<?php 
$count++;
$i++;
if (($count%1) == 0) { echo ""; $count=0; }
}
$db->closedb ();
//จบการแสดงข่าวสาร
?> 																													
</table>
<table width="100%"  align=center cellspacing="1" cellpadding="1" >
	<tr bgcolor=#FFFFFF>
	<td width=900>&nbsp;&nbsp;
<?php 
SplitPage($page,$totalpage,"?name=tkk8&file=bookperson&op=tkk8_read&category=".$_GET['category']."");
echo $ShowSumPages ;
echo $ShowPages ;
?>
</td>
<td width=100 align="right">
 <input type="hidden" name="ACTION" value="tkk8_del">
<button type="submit" name="submit" value="submit" class="btn btn-danger btn-sm" title="ลบเอกสาร" onclick="return delConfirm(document.myform)">🗑 ลบเอกสาร</button>
&nbsp;
 </div> 
	</td>
	</tr>
</table>
<div align="right">
 </form>	
		  </TD>
        </TR>
    </TABLE>
		  </TD>
        </TR>
      </TBODY>
    </TABLE>