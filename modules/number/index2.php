<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<TABLE cellSpacing=0 cellPadding=0 width=100% height="500"border=0>
      <TBODY>
        <TR>
          <TD>
		<TABLE width="770" align=center cellSpacing=0 cellPadding=0 border=0>
		<form action="?name=admin&file=sent&op=tkk4_del&action=multidel" name="myform" method="post">
		<table width="300" align=center cellspacing="2" cellpadding="1" >
			<tr bgcolor="#336633" height=25>
				<td  align=center width="200"><font size=4 color="#FFFFFF"><B>เลขเกียรติบัตรลำดับที่</B></font></td>
			</tr>  
<?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
//แสดงบทความ
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 1 ;
$SUMPAGE = $db->num_rows(TB_NUMBER,"id","$SQLwhere");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;
$res['number'] = $db->select_query("SELECT * FROM ".TB_NUMBER." WHERE category='".$arr['user']['id'] ."'ORDER BY id DESC LIMIT $goto, $limit   ");
$count=0;
while($arr['number'] = $db->fetch($res['number']))
	{
	if ($count==0) { echo "<TR>"; }
?>

			<tr bgcolor="#E6FEDE">
				<td align="center" ><font size=4 color="#FF0000">
				<B><?php echo $arr['number']['number1'];?> - <?php echo $arr['number']['number2'];?></B>
				<BR>
				<?php echo ThaiTimeConvert($arr['number']['post_date'],'','');?>
				<BR>
				<BR>
<?php 
$count++;
if (($count%1) == 0) { echo ""; $count=0; }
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
