<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<link href="style_web.css" rel="stylesheet" type="text/css">
	<TABLE cellSpacing=0 cellPadding=0 width=100% height=400 align="center"border=0>
      <TBODY>
        <TR>
          <TD  align="center" vAlign=top>
<?php 
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
if($_GET['sangkad']){
	$SQLwhere = " sangkad='".$_GET['sangkad']."' ";
	$SQLwhere4 = " WHERE sangkad='".$_GET['sangkad']."' ";
}

		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." $SQLwhere4  ORDER BY id DESC LIMIT 1 ");
		while ($arr['user'] = $db->fetch($res['user'])){

		$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE id='".$arr['user']['sangkad']."'  ");
		$arr['usersch'] = $db->fetch($res['usersch']);
?>	
<TABLE cellSpacing=0 cellPadding=0 width=100%  align="center"border=0>
        <TR>
		<TD width=20% align="left" vAlign=top>
		</TD>	
		<TD width=60% align="center" vAlign=top><FONT COLOR=blue>ทะเบียนไปราชการของโรงเรียน<?=$arr['usersch']['name'];?></FONT></TD>	
		<TD width=20% align="right" vAlign=top>
		</TD>		
		</TR>
		</TABLE>
<?php 
 }
 ?>	
<form action="?name=admin&file=guide&op=guide_del&action=multidel" name="myform" method="post">
  <table width="100%" cellspacing="2" cellpadding="1" >
											<tr bgcolor="#99ccff" height="25">
                                                <td rowspan="2"><div align="center"><font color="#000000"><b></font></div>
												<div align="center"><font color="#000000"><b>ที่</b></font></div></td>
                                                <td rowspan="2"><div align="center"><font color="#000000"></font></div>
                                            <div align="center"><font color="#000000">ชื่อ - นามสกุล</font></div></td>
											 <td colspan="2"><div align="center"><font color="#000000"><b></b></font></div>
												<div align="center"><font color="#000000">ม.ค.</font></div></td>
											 <td colspan="2"><div align="center"><font color="#000000"><b></b></font></div>
												<div align="center"><font color="#000000">ก.พ.</font></div></td>
												<td colspan="2"><div align="center"><font color="#000000"><b></b></font></div>
												<div align="center"><font color="#000000">มี.ค.</font></div></td>
												<td colspan="2"><div align="center"><font color="#000000"><b></b></font></div>
												<div align="center"><font color="#000000">เม.ย.</font></div></td>
												<td colspan="2"><div align="center"><font color="#000000"><b></b></font></div>
												<div align="center"><font color="#000000">พ.ค.</font></div></td>
											 <td colspan="2"><div align="center"><font color="#000000"><b></b></font></div>
												<div align="center"><font color="#000000">มิ.ย.</font></div></td>
												<td colspan="2"><div align="center"><font color="#000000"><b></b></font></div>
												<div align="center"><font color="#000000">ก.ค.</font></div></td>
											 <td colspan="2"><div align="center"><font color="#000000"><b></b></font></div>
												<div align="center"><font color="#000000">ส.ค.</font></div></td>
												<td colspan="2"><div align="center"><font color="#000000"><b></b></font></div>
												<div align="center"><font color="#000000">ก.ย.</font></div></td>
												<td colspan="2"><div align="center"><font color="#000000"><b></b></font></div>
												<div align="center"><font color="#000000">ต.ค.</font></div></td>
												<td colspan="2"><div align="center"><font color="#000000"><b></b></font></div>
												<div align="center"><font color="#000000">พ.ย.</font></div></td>
											 <td colspan="2"><div align="center"><font color="#000000"><b></b></font></div>
												<div align="center"><font color="#000000">ธ.ค.</font></div></td>
                                          </tr>
                                          <tr bgcolor="#99ccff" height="25">

											 <td><div align="center"><font color="#000000">ครั้ง</font></div></td>
											 <td><div align="center"><font color="#000000">วัน</font></div></td>
											 <td><div align="center"><font color="#000000">ครั้ง</font></div></td>
											 <td><div align="center"><font color="#000000">วัน</font></div></td>
											 <td><div align="center"><font color="#000000">ครั้ง</font></div></td>
											 <td><div align="center"><font color="#000000">วัน</font></div></td>
											 <td><div align="center"><font color="#000000">ครั้ง</font></div></td>
											 <td><div align="center"><font color="#000000">วัน</font></div></td>
											<td><div align="center"><font color="#000000">ครั้ง</font></div></td>
											 <td><div align="center"><font color="#000000">วัน</font></div></td>
											 <td><div align="center"><font color="#000000">ครั้ง</font></div></td>
											 <td><div align="center"><font color="#000000">วัน</font></div></td>
											 <td><div align="center"><font color="#000000">ครั้ง</font></div></td>
											 <td><div align="center"><font color="#000000">วัน</font></div></td>
											 <td><div align="center"><font color="#000000">ครั้ง</font></div></td>
											 <td><div align="center"><font color="#000000">วัน</font></div></td>
											 <td><div align="center"><font color="#000000">ครั้ง</font></div></td>
											 <td><div align="center"><font color="#000000">วัน</font></div></td>
											 <td><div align="center"><font color="#000000">ครั้ง</font></div></td>
											 <td><div align="center"><font color="#000000">วัน</font></div></td>
											 <td><div align="center"><font color="#000000">ครั้ง</font></div></td>
											 <td><div align="center"><font color="#000000">วัน</font></div></td>
											 <td><div align="center"><font color="#000000">ครั้ง</font></div></td>
											 <td><div align="center"><font color="#000000">วัน</font></div></td>
  </tr>

<?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
//แสดงบทความ
if($_GET['sangkad']){
	$SQLwhere = " sangkad='".$_GET['sangkad']."' ";
	$SQLwhere2 = " WHERE sangkad='".$_GET['sangkad']."' ";
}
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 50 ;
$SUMPAGE = $db->num_rows(TB_user,"id","$SQLwhere");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." $SQLwhere2  ORDER BY level ASC LIMIT $goto, $limit   ");
$count=0;
$i=1;
while($arr['user'] = $db->fetch($res['user']))
	{
$res['approval'] = $db->select_query("SELECT * FROM ".TB_APPROVAL." WHERE cat='".$arr['user']['sangkad']."' ");
$arr['approval'] = $db->fetch($res['approval']);
	 if ($i%2==0) 
{
	?><tr bgcolor="#C9FBC8" class="unnamed1"><?php 
} else {
	?><tr bgcolor="#E6FE99" class="unnamed2"><?php 
} ?>

<td  width="50"  align="center"><?php  echo"".$i?></td>
   <td width="250"  ><?php echo $arr['user']['category_name'];?></td>
  <?php
// Make สถิติลารวม
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = "SELECT cat SUM(cat) FROM web_approval cat='".$arr['user']['id']."' GROUP BY id"; 
$sql1="select sum(cat='".$arr['user']['id']."') as tt1 from web_approval where   cat='".$arr['user']['id']."' and comment='อนุมัติ' and date LIKE '____-01-__' ORDER BY id ";
			$dbquery1 = mysql_query($sql1);
			$result1 = mysql_fetch_array($dbquery1);
			$jan=$result1['tt1'];
$query = "SELECT date SUM(date) FROM web_approval  WHERE  cat='".$arr['user']['id']."' GROUP BY id"; 
$sql2="select sum(day3) as tt2 from web_approval  where   cat='".$arr['user']['id']."' and comment='อนุมัติ' and date LIKE '____-01-__' ORDER BY id ";
			$dbquery2 = mysql_query($sql2);
			$result2= mysql_fetch_array($dbquery2);
			$jan1=$result2['tt2'];

$query = "SELECT cat SUM(cat) FROM web_approval cat='".$arr['user']['id']."' GROUP BY id"; 
$sql3="select sum(cat='".$arr['user']['id']."') as tt3 from web_approval where   cat='".$arr['user']['id']."' and comment='อนุมัติ' and date LIKE '____-02-__' ORDER BY id ";
			$dbquery3 = mysql_query($sql3);
			$result3 = mysql_fetch_array($dbquery3);
			$feb=$result3['tt3'];

$query = "SELECT day3 SUM(day3) FROM web_approval  WHERE  cat='".$arr['user']['id']."' GROUP BY id"; 
$sql4="select sum(day3) as tt4 from web_approval  where   cat='".$arr['user']['id']."' and comment='อนุมัติ' and date LIKE '____-02-__' ORDER BY id ";
			$dbquery4 = mysql_query($sql4);
			$result4= mysql_fetch_array($dbquery4);
			$feb1=$result4['tt4'];

$query = "SELECT cat SUM(cat) FROM web_approval cat='".$arr['user']['id']."' GROUP BY id"; 
$sql5="select sum(cat='".$arr['user']['id']."') as tt5 from web_approval where   cat='".$arr['user']['id']."' and comment='อนุมัติ' and date LIKE '____-03-__' ORDER BY id ";
			$dbquery5 = mysql_query($sql5);
			$result5 = mysql_fetch_array($dbquery5);
			$mar=$result5['tt5'];

$query = "SELECT day3 SUM(day3) FROM web_approval  WHERE  cat='".$arr['user']['id']."' GROUP BY id"; 
$sql6="select sum(day3) as tt6 from web_approval  where   cat='".$arr['user']['id']."' and comment='อนุมัติ' and date LIKE '____-03-__' ORDER BY id ";
			$dbquery6 = mysql_query($sql6);
			$result6= mysql_fetch_array($dbquery6);
			$mar1=$result6['tt6'];

$query = "SELECT cat SUM(cat) FROM web_approval cat='".$arr['user']['id']."' GROUP BY id"; 
$sql7="select sum(cat='".$arr['user']['id']."') as tt7 from web_approval where   cat='".$arr['user']['id']."' and comment='อนุมัติ' and date LIKE '____-04-__' ORDER BY id ";
			$dbquery7 = mysql_query($sql7);
			$result7 = mysql_fetch_array($dbquery7);
			$apr=$result7['tt7'];

$query = "SELECT day3 SUM(day3) FROM web_approval  WHERE  cat='".$arr['user']['id']."' GROUP BY id"; 
$sql8="select sum(day3) as tt8 from web_approval  where   cat='".$arr['user']['id']."' and comment='อนุมัติ' and date LIKE '____-04-__' ORDER BY id ";
			$dbquery8 = mysql_query($sql8);
			$result8= mysql_fetch_array($dbquery8);
			$apr1=$result8['tt8'];

$query = "SELECT cat SUM(cat) FROM web_approval cat='".$arr['user']['id']."' GROUP BY id"; 
$sql9="select sum(cat='".$arr['user']['id']."') as tt9 from web_approval where   cat='".$arr['user']['id']."' and comment='อนุมัติ' and date LIKE '____-05-__' ORDER BY id ";
			$dbquery9 = mysql_query($sql9);
			$result9 = mysql_fetch_array($dbquery9);
			$may=$result9['tt9'];

$query = "SELECT day3 SUM(day3) FROM web_approval  WHERE  cat='".$arr['user']['id']."' GROUP BY id"; 
$sql10="select sum(day3) as tt10 from web_approval  where   cat='".$arr['user']['id']."' and comment='อนุมัติ' and date LIKE '____-05-__' ORDER BY id ";
			$dbquery10 = mysql_query($sql10);
			$result10= mysql_fetch_array($dbquery10);
			$may1=$result10['tt10'];

$query = "SELECT cat SUM(cat) FROM web_approval cat='".$arr['user']['id']."' GROUP BY id"; 
$sql11="select sum(cat='".$arr['user']['id']."') as tt11 from web_approval where   cat='".$arr['user']['id']."' and comment='อนุมัติ' and date LIKE '____-06-__' ORDER BY id ";
			$dbquery11 = mysql_query($sql11);
			$result11 = mysql_fetch_array($dbquery11);
			$jun=$result11['tt11'];

$query = "SELECT day3 SUM(day3) FROM web_approval  WHERE  cat='".$arr['user']['id']."' GROUP BY id"; 
$sql12="select sum(day3) as tt12 from web_approval  where   cat='".$arr['user']['id']."' and comment='อนุมัติ' and date LIKE '____-06-__' ORDER BY id ";
			$dbquery12 = mysql_query($sql12);
			$result12= mysql_fetch_array($dbquery12);
			$jun1=$result12['tt12'];

$query = "SELECT cat SUM(cat) FROM web_approval cat='".$arr['user']['id']."' GROUP BY id"; 
$sql13="select sum(cat='".$arr['user']['id']."') as tt13 from web_approval where   cat='".$arr['user']['id']."' and comment='อนุมัติ' and date LIKE '____-07-__' ORDER BY id ";
			$dbquery13 = mysql_query($sql13);
			$result13 = mysql_fetch_array($dbquery13);
			$july=$result13['tt13'];

$query = "SELECT day3 SUM(day3) FROM web_approval  WHERE  cat='".$arr['user']['id']."' GROUP BY id"; 
$sql14="select sum(day3) as tt14 from web_approval  where  cat='".$arr['user']['id']."' and comment='อนุมัติ' and date LIKE '____-07-__' ORDER BY id ";
			$dbquery14 = mysql_query($sql14);
			$result14= mysql_fetch_array($dbquery14);
			$july1=$result14['tt14'];

$query = "SELECT cat SUM(cat) FROM web_approval cat='".$arr['user']['id']."' GROUP BY id"; 
$sql15="select sum(cat='".$arr['user']['id']."') as tt15 from web_approval where   cat='".$arr['user']['id']."' and comment='อนุมัติ' and date LIKE '____-08-__' ORDER BY id ";
			$dbquery15 = mysql_query($sql15);
			$result15 = mysql_fetch_array($dbquery15);
			$aug=$result15['tt15'];

$query = "SELECT day3 SUM(day3) FROM web_approval  WHERE  cat='".$arr['user']['id']."' GROUP BY id"; 
$sql16="select sum(day3) as tt16 from web_approval  where  cat='".$arr['user']['id']."' and comment='อนุมัติ' and date LIKE '____-08-__' ORDER BY id ";
			$dbquery16 = mysql_query($sql16);
			$result16= mysql_fetch_array($dbquery16);
			$aug1=$result16['tt16'];

$query = "SELECT cat SUM(cat) FROM web_approval cat='".$arr['user']['id']."' GROUP BY id"; 
$sql17="select sum(cat='".$arr['user']['id']."') as tt17 from web_approval where   cat='".$arr['user']['id']."' and comment='อนุมัติ' and date LIKE '____-09-__' ORDER BY id ";
			$dbquery17 = mysql_query($sql17);
			$result17 = mysql_fetch_array($dbquery17);
			$sep=$result17['tt17'];

$query = "SELECT day3 SUM(day3) FROM web_approval  WHERE  cat='".$arr['user']['id']."' GROUP BY id"; 
$sql18="select sum(day3) as tt18 from web_approval  where  cat='".$arr['user']['id']."' and comment='อนุมัติ' and date LIKE '____-09-__' ORDER BY id ";
			$dbquery18 = mysql_query($sql18);
			$result18= mysql_fetch_array($dbquery18);
			$sep1=$result18['tt18'];

$query = "SELECT cat SUM(cat) FROM web_approval cat='".$arr['user']['id']."' GROUP BY id"; 
$sql19="select sum(cat='".$arr['user']['id']."') as tt19 from web_approval where   cat='".$arr['user']['id']."' and comment='อนุมัติ' and date LIKE '____-10-__' ORDER BY id ";
			$dbquery19 = mysql_query($sql19);
			$result19 = mysql_fetch_array($dbquery19);
			$oct=$result19['tt19'];

$query = "SELECT day3 SUM(day3) FROM web_approval  WHERE  cat='".$arr['user']['id']."' GROUP BY id"; 
$sql20="select sum(day3) as tt20 from web_approval  where  cat='".$arr['user']['id']."' and comment='อนุมัติ' and date LIKE '____-10-__' ORDER BY id ";
			$dbquery20 = mysql_query($sql20);
			$result20= mysql_fetch_array($dbquery20);
			$oct1=$result20['tt20'];

$query = "SELECT cat SUM(cat) FROM web_approval cat='".$arr['user']['id']."' GROUP BY id"; 
$sql21="select sum(cat='".$arr['user']['id']."') as tt21 from web_approval where   cat='".$arr['user']['id']."' and comment='อนุมัติ' and date LIKE '____-11-__' ORDER BY id ";
			$dbquery21 = mysql_query($sql21);
			$result21 = mysql_fetch_array($dbquery21);
			$nov=$result21['tt21'];

$query = "SELECT day3 SUM(day3) FROM web_approval  WHERE  cat='".$arr['user']['id']."' GROUP BY id"; 
$sql22="select sum(day3) as tt22 from web_approval  where  cat='".$arr['user']['id']."' and comment='อนุมัติ' and date LIKE '____-11-__' ORDER BY id ";
			$dbquery22 = mysql_query($sql22);
			$result22= mysql_fetch_array($dbquery22);
			$nov1=$result22['tt22'];

$query = "SELECT cat SUM(cat) FROM web_approval cat='".$arr['user']['id']."' GROUP BY id"; 
$sql23="select sum(cat='".$arr['user']['id']."') as tt23 from web_approval where   cat='".$arr['user']['id']."' and comment='อนุมัติ' and date LIKE '____-12-__' ORDER BY id ";
			$dbquery23 = mysql_query($sql23);
			$result23 = mysql_fetch_array($dbquery23);
			$des=$result23['tt23'];

$query = "SELECT day3 SUM(day3) FROM web_approval  WHERE  cat='".$arr['user']['id']."' GROUP BY id"; 
$sql24="select sum(day3) as tt24 from web_approval  where  cat='".$arr['user']['id']."' and comment='อนุมัติ' and date LIKE '____-12-__' ORDER BY id ";
			$dbquery24 = mysql_query($sql24);
			$result24= mysql_fetch_array($dbquery24);
			$des1=$result24['tt24'];
?>
<?php
$res['approval'] = $db->select_query("SELECT * FROM ".TB_APPROVAL."  LIMIT 1");
while($arr['approval'] = $db->fetch($res['approval']))
	{
?>

											<td width="25" align="center"><font color=red><a href="?name=approval&amp;file=mount1&amp;op=approval_read&amp;date=1&amp;id=<?=$arr['user']['id'];?>"><?php  echo number_format((float)$jan),''; ?></a></font></td>
											<td width="25" align="center"><font color=blue><a href="?name=approval&amp;file=mount1&amp;op=approval_read&amp;date=1&amp;id=<?=$arr['user']['id'];?>"><?php  echo number_format((float)$jan1),''; ?></a></font></td>
											<td width="25" align="center"><font color=red><a href="?name=approval&amp;file=mount2&amp;op=approval_read&amp;date=2&amp;id=<?=$arr['user']['id'];?>"><?php  echo number_format((float)$feb),''; ?></a></font></td>
											<td width="25" align="center"><font color=blue><a href="?name=approval&amp;file=mount2&amp;op=approval_read&amp;date=2&amp;id=<?=$arr['user']['id'];?>"><?php  echo number_format((float)$feb1),''; ?></a></font></td>
											<td width="25" align="center"><font color=red><a href="?name=approval&amp;file=mount3&amp;op=approval_read&amp;date=3&amp;id=<?=$arr['user']['id'];?>"><?php  echo number_format((float)$mar),''; ?></a></font></td>
											<td width="25" align="center"><font color=blue><a href="?name=approval&amp;file=mount3&amp;op=approval_read&amp;date=3&amp;id=<?=$arr['user']['id'];?>"><?php  echo number_format((float)$mar1),''; ?></a></font></td>
											<td width="25" align="center"><font color=red><a href="?name=approval&amp;file=mount4&amp;op=approval_read&amp;date=4&amp;id=<?=$arr['user']['id'];?>"><?php  echo number_format((float)$apr),''; ?></a></font></td>
											<td width="25" align="center"><font color=blue><a href="?name=approval&amp;file=mount4&amp;op=approval_read&amp;date=4&amp;id=<?=$arr['user']['id'];?>"><?php  echo number_format((float)$apr1),''; ?></a></font></td>
											<td width="25" align="center"><font color=red><a href="?name=approval&amp;file=mount5&amp;op=approval_read&amp;date=5&amp;id=<?=$arr['user']['id'];?>"><?php  echo number_format((float)$may),''; ?></a></font></td>
											<td width="25" align="center"><font color=blue><a href="?name=approval&amp;file=mount5&amp;op=approval_read&amp;date=5&amp;id=<?=$arr['user']['id'];?>"><?php  echo number_format((float)$may1),''; ?></a></font></td>
											<td width="25" align="center"><font color=red><a href="?name=approval&amp;file=mount6&amp;op=approval_read&amp;date=6&amp;id=<?=$arr['user']['id'];?>"><?php  echo number_format((float)$jun),''; ?></a></font></td>
											<td width="25" align="center"><font color=blue><a href="?name=approval&amp;file=mount6&amp;op=approval_read&amp;date=6&amp;id=<?=$arr['user']['id'];?>"><?php  echo number_format((float)$jun1),''; ?></a></font></td>
											<td width="25" align="center"><font color=red><a href="?name=approval&amp;file=mount7&amp;op=approval_read&amp;date=7&amp;id=<?=$arr['user']['id'];?>"><?php  echo number_format((float)$july),''; ?></a></font></td>
											<td width="25" align="center"><font color=blue><a href="?name=approval&amp;file=mount7&amp;op=approval_read&amp;date=7&amp;id=<?=$arr['user']['id'];?>"><?php  echo number_format((float)$july1),''; ?></a></font></td>
											<td width="25" align="center"><font color=red><a href="?name=approval&amp;file=mount8&amp;op=approval_read&amp;date=8&amp;id=<?=$arr['user']['id'];?>"><?php  echo number_format((float)$aug),''; ?></a></font></td>
											<td width="25" align="center"><font color=blue><a href="?name=approval&amp;file=mount8&amp;op=approval_read&amp;date=8&amp;id=<?=$arr['user']['id'];?>"><?php  echo number_format((float)$aug1),''; ?></a></font></td>
											<td width="25" align="center"><font color=red><a href="?name=approval&amp;file=mount9&amp;op=approval_read&amp;date=9&amp;id=<?=$arr['user']['id'];?>"><?php  echo number_format((float)$sep),''; ?></a></font></td>
											<td width="25" align="center"><font color=blue><a href="?name=approval&amp;file=mount9&amp;op=approval_read&amp;date=9&amp;id=<?=$arr['user']['id'];?>"><?php  echo number_format((float)$sep1),''; ?></a></font></td>
											<td width="25" align="center"><font color=red><a href="?name=approval&amp;file=mount10&amp;op=approval_read&amp;date=10&amp;id=<?=$arr['user']['id'];?>"><?php  echo number_format((float)$oct),''; ?></a></font></td>
											<td width="25" align="center"><font color=blue><a href="?name=approval&amp;file=mount10&amp;op=approval_read&amp;date=10&amp;id=<?=$arr['user']['id'];?>"><?php  echo number_format((float)$oct1),''; ?></a></font></td>
											<td width="25" align="center"><font color=red><a href="?name=approval&amp;file=mount11&amp;op=approval_read&amp;date=11&amp;id=<?=$arr['user']['id'];?>"><?php  echo number_format((float)$nov),''; ?></a></font></td>
											<td width="25" align="center"><font color=blue><a href="?name=approval&amp;file=mount11&amp;op=approval_read&amp;date=11&amp;id=<?=$arr['user']['id'];?>"><?php  echo number_format((float)$nov1),''; ?></A></font></td>
											<td width="25" align="center"><font color=red><a href="?name=approval&amp;file=mount12&amp;op=approval_read&amp;date=12&amp;id=<?=$arr['user']['id'];?>"><?php  echo number_format((float)$des),''; ?></a></font></td>
											<td width="25" align="center"><font color=blue><a href="?name=approval&amp;file=mount12&amp;op=approval_read&amp;date=12&amp;id=<?=$arr['user']['id'];?>"><?php  echo number_format((float)$des1),''; ?></A></font></td>
<?php 
}
//จบการแสดงข่าวสาร
?> 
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

 </form>		
 </TD>
 </TR>
 </TABLE>

				<BR>
				<table border="0" cellpadding="0" cellspacing="1" width="100%" align=center>
					<tr>
						<td>
<?php 

				SplitPage($page,$totalpage,"?name=approval&op=approval_read&file=reportyear&sangkad=".$_GET['sangkad']."");
				echo $ShowSumPages ;	
				echo $ShowPages ;
				?> 
	
				
					</TD>
				</TR>
			</TABLE>
			<!-- Admin -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>