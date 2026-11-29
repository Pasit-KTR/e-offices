<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>

<link href="style_p.css" rel="stylesheet" type="text/css" />

	<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
$arr['user'] = $db->fetch($res['user']);
?>
	<TABLE cellSpacing=0 cellPadding=0 width=100% border=0 background="images/1234.jpg">
      <TBODY>
        <TR>
          <TD align="center" vAlign=top><B>ลงเวลาปฏิบัติราชการ<BR><img src="usericon/<?=$arr['user']['pic'];?>.jpg" alt="ภาพสมาชิก" border="0" WIDTH="120"  HEIGHT="140"> <BR><?=$arr['user']['category_name'];?>
			<BR>		
<table cellSpacing=1 cellPadding=1 width=70%  border=0>
		<tr>
		<td bgcolor="#0099CC" width="20%" align="center"><font color="#FFFFFF">วัน - เดือน - ปี</td>
		<td bgcolor="#0099CC" width="20%" align="center"><font color="#FFFFFF">สถานะ</td>
		<td bgcolor="#0099CC" width="20%" align="center"><font color="#FFFFFF">เริ่มปฏิบัติงาน</td>
		<td bgcolor="#0099CC" width="20%" align="center"><font color="#FFFFFF">เลิกปฏิบัติงาน</td>
		</tr>
	<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
$arr['user'] = $db->fetch($res['user']);

$limit = 1 ;
$SUMPAGE = $db->num_rows(TB_CALENDARSWORK,"id","person='".$arr['user']['id']."' ");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;

$res['calendars'] = $db->select_query("SELECT * FROM ".TB_CALENDARSWORK." WHERE person='".$arr['user']['id']."'  ORDER BY date_event DESC LIMIT $goto, $limit");
$count=0;
$rank=1;
while($arr['calendars'] = $db->fetch($res['calendars'])){

	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['calendars']['person']."'  ");
	$arr['user'] = $db->fetch($res['user']);
	if ($count==0) { echo "<TR >"; }
?>
			<td bgcolor="ffffff"  valign=top align="center"><?php echo  "".thai_date_fullmonth(strtotime($arr['calendars']['date_event'])."" );?></td>
			<td bgcolor="ffffff" valign=top align="center">&nbsp;&nbsp;&nbsp;<font color="<?=$textfill; ?>"><b><?php  echo $arr['calendars']['p_work']; ?></font></td>
			<td bgcolor="ffffff" valign=top align="center">&nbsp;&nbsp;&nbsp;<font color="<?=$textfill; ?>"><b><?php  echo $arr['calendars']['timeout']; ?></font></td>
			<td bgcolor="ffffff" valign=top align="center">&nbsp;&nbsp;&nbsp;<font color="<?=$textfill; ?>"><b><?php  echo $arr['calendars']['timeout2']; ?></font></td>
</tr>

<?php 
				$rank++;
}
$count++;
?>

		</table>

              </TD>
          </TR>
  </TBODY>
</TABLE>

