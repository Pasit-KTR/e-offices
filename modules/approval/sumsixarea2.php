<?php
mo_require_any_login();
?>

<div align="left">
	  <table cellspacing="0" cellpadding="0" width="1005" height=450 border="0">
        <tbody>
          <tr>
            <td valign="top" width="100%" ><div align="center">
			<table width="100%">
                          <tr>
                            <td align="left"width="350">
							<br>
							<a href="?name=approval&file=sumsix1" target="_blank">สถิติของผู้บริหารโรงเรียน</A> 
							</td>
						<td align="center""width="400">
							<br>
							<font color=red><b>สถิติการไปราชการของบุคลากรเขตพื้นที่การศึกษา </b></font>
							</td>
							<td align="right""width="200">
							<br>
							<a href="?name=approval&file=sumsixarea1">สถิติรอบ 6 เดือนแรก</A>
							</td>
							</tr>
							</table>
                <table cellspacing="0" cellpadding="0" width="98%" border="0">
                  <tbody>
                    <tr>
                      <td><table width="100%">
                          <tr>
                            <td align="center">
                              <table width="1000" align="center" cellspacing="0" cellpadding="0" border="0">
                                <tr>
                                  <td align="center">
                                      <!-- แสดงผลรายการสมาชิกเว็บ -->
                                      <?php 
//////////////////////////////////////////// แสดงรายชื่อสมาชิกเว็บ
if($_GET['op'] == ""){
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 200 ;
$SUMPAGE = $db->num_rows(TB_user,"id","");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;
?>
                                      <form action="?name=user&amp;file=user_cp&amp;op=user_del&amp;action=multidel" method="post" name="myform" id="myform">
                                        <table width="1000" cellspacing="2" cellpadding="1" >
											<tr bgcolor="#99ccff" height="25">
                                                <td rowspan="2"><div align="center"><font color="#000000"><b></b></font></div>
												<div align="center"><font color="#000000"><b>ที่</b></font></div></td>
                                                <td rowspan="2"><div align="center"><font color="#000000"><b></b></font></div>
                                            <div align="center"><font color="#000000"><b>ชื่อ - นามสกุล</b></font></div></td>
                                                <td rowspan="2"><div align="center"><font color="#000000"><b></b></font></div>
                                            <div align="center"><font color="#000000"><b>โรงเรียน</b></font></div></td>
											 <td colspan="2"><div align="center"><font color="#000000"><b></b></font></div>
												<div align="center"><font color="#000000"><b>ก.ค.</b></font></div></td>
											 <td colspan="2"><div align="center"><font color="#000000"><b></b></font></div>
												<div align="center"><font color="#000000"><b>ส.ค.</b></font></div></td>
												<td colspan="2"><div align="center"><font color="#000000"><b></b></font></div>
												<div align="center"><font color="#000000"><b>ก.ย.</b></font></div></td>
												<td colspan="2"><div align="center"><font color="#000000"><b></b></font></div>
												<div align="center"><font color="#000000"><b>ต.ค.</b></font></div></td>
												<td colspan="2"><div align="center"><font color="#000000"><b></b></font></div>
												<div align="center"><font color="#000000"><b>พ.ย.</b></font></div></td>
											 <td colspan="2"><div align="center"><font color="#000000"><b></b></font></div>
												<div align="center"><font color="#000000"><b>ธ.ค.</b></font></div></td>
                                          </tr>
                                          <tr bgcolor="#99ccff" height="25">

											 <td><div align="center"><font color="#000000"><b>ครั้ง</b></font></div></td>
											 <td><div align="center"><font color="#000000"><b>วัน</b></font></div></td>
											 <td><div align="center"><font color="#000000"><b>ครั้ง</b></font></div></td>
											 <td><div align="center"><font color="#000000"><b>วัน</b></font></div></td>
											 <td><div align="center"><font color="#000000"><b>ครั้ง</b></font></div></td>
											 <td><div align="center"><font color="#000000"><b>วัน</b></font></div></td>
											 <td><div align="center"><font color="#000000"><b>ครั้ง</b></font></div></td>
											 <td><div align="center"><font color="#000000"><b>วัน</b></font></div></td>
											<td><div align="center"><font color="#000000"><b>ครั้ง</b></font></div></td>
											 <td><div align="center"><font color="#000000"><b>วัน</b></font></div></td>
											 <td><div align="center"><font color="#000000"><b>ครั้ง</b></font></div></td>
											 <td><div align="center"><font color="#000000"><b>วัน</b></font></div></td>

 <?php 
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE level>1 and status='1' ORDER BY working ASC LIMIT $goto, $limit ");
$i=1;
while($arr['user'] = $db->fetch($res['user'])){
	$res['groups'] = $db->select_query("SELECT * FROM ".TB_ADMIN_GROUP." WHERE id='".$arr['user']['level']."' ");
	$arr['groups'] = $db->fetch($res['groups']);
//ดึงค่า
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['approval'] = $db->select_query("SELECT * FROM ".TB_APPROVAL." ORDER BY id ");
$arr['approval'] = $db->fetch($res['approval']);
?>
<?php
// Make สถิติลาป่วย
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = "SELECT mount SUM(mount) FROM web_approval  WHERE  cat='".$arr['user']['id']."' GROUP BY id"; 
$sql1="select sum(mount='7') as tt1 from web_approval  where  cat='".$arr['user']['id']."' and comment='อนุญาต' or person like '%,".$arr['user']['id'].",%'  and comment='อนุญาต' ORDER BY id";
			$dbquery1 = mysql_query($sql1);
			$result1 = mysql_fetch_array($dbquery1);
			$july=$result1['tt1'];

$query = "SELECT day3 SUM(day3) FROM web_approval  WHERE  cat='".$arr['user']['id']."' GROUP BY id"; 
$sql2="select sum(day3) as tt2 from web_approval  where cat='".$arr['user']['id']."' and mount='7' and comment='อนุญาต' or person like '%,".$arr['user']['id'].",%' and mount='7' and comment='อนุญาต' ORDER BY id ";
			$dbquery2 = mysql_query($sql2);
			$result2= mysql_fetch_array($dbquery2);
			$july1=$result2['tt2'];

$query = "SELECT mount SUM(mount) FROM web_approval  WHERE  cat='".$arr['user']['id']."' GROUP BY id"; 
$sql3="select sum(mount='8') as tt3 from web_approval  where cat='".$arr['user']['id']."' and comment='อนุญาต' or person like '%,".$arr['user']['id'].",%'  and comment='อนุญาต' ORDER BY id";
			$dbquery3 = mysql_query($sql3);
			$result3 = mysql_fetch_array($dbquery3);
			$aug=$result3['tt3'];

$query = "SELECT day3 SUM(day3) FROM web_approval  WHERE  cat='".$arr['user']['id']."' GROUP BY id"; 
$sql4="select sum(day3) as tt4 from web_approval  where cat='".$arr['user']['id']."' and mount='8' and comment='อนุญาต' or person like '%,".$arr['user']['id'].",%' and mount='8' and comment='อนุญาต' ORDER BY id ";
			$dbquery4 = mysql_query($sql4);
			$result4= mysql_fetch_array($dbquery4);
			$aug1=$result4['tt4'];

$query = "SELECT mount SUM(mount) FROM web_approval  WHERE  cat='".$arr['user']['id']."' GROUP BY id"; 
$sql5="select sum(mount='9') as tt5 from web_approval  where cat='".$arr['user']['id']."' and comment='อนุญาต' or person like '%,".$arr['user']['id'].",%'  and comment='อนุญาต' ORDER BY id";
			$dbquery5 = mysql_query($sql5);
			$result5 = mysql_fetch_array($dbquery5);
			$sep=$result5['tt5'];

$query = "SELECT day3 SUM(day3) FROM web_approval  WHERE  cat='".$arr['user']['id']."' GROUP BY id"; 
$sql6="select sum(day3) as tt6 from web_approval  where cat='".$arr['user']['id']."' and mount='9' and comment='อนุญาต' or person like '%,".$arr['user']['id'].",%' and mount='9' and comment='อนุญาต' ORDER BY id ";
			$dbquery6 = mysql_query($sql6);
			$result6= mysql_fetch_array($dbquery6);
			$sep1=$result6['tt6'];

$query = "SELECT mount SUM(mount) FROM web_approval  WHERE  cat='".$arr['user']['id']."' GROUP BY id"; 
$sql7="select sum(mount='10') as tt7 from web_approval  where cat='".$arr['user']['id']."' and comment='อนุญาต' or person like '%,".$arr['user']['id'].",%'  and comment='อนุญาต' ORDER BY id";
			$dbquery7 = mysql_query($sql7);
			$result7 = mysql_fetch_array($dbquery7);
			$oct=$result7['tt7'];

$query = "SELECT day3 SUM(day3) FROM web_approval  WHERE  cat='".$arr['user']['id']."' GROUP BY id"; 
$sql8="select sum(day3) as tt8 from web_approval  where cat='".$arr['user']['id']."' and mount='10' and comment='อนุญาต' or person like '%,".$arr['user']['id'].",%' and mount='10' and comment='อนุญาต' ORDER BY id ";
			$dbquery8 = mysql_query($sql8);
			$result8= mysql_fetch_array($dbquery8);
			$oct1=$result8['tt8'];

$query = "SELECT mount SUM(mount) FROM web_approval  WHERE  cat='".$arr['user']['id']."' GROUP BY id"; 
$sql9="select sum(mount='11') as tt9 from web_approval  where cat='".$arr['user']['id']."' and comment='อนุญาต' or person like '%,".$arr['user']['id'].",%'  and comment='อนุญาต' ORDER BY id";
			$dbquery9 = mysql_query($sql9);
			$result9 = mysql_fetch_array($dbquery9);
			$nov=$result9['tt9'];

$query = "SELECT day3 SUM(day3) FROM web_approval  WHERE  cat='".$arr['user']['id']."' GROUP BY id"; 
$sql10="select sum(day3) as tt10 from web_approval  where  cat='".$arr['user']['id']."' and mount='11' and comment='อนุญาต' or person like '%,".$arr['user']['id'].",%' and mount='11' and comment='อนุญาต' ORDER BY id ";
			$dbquery10 = mysql_query($sql10);
			$result10= mysql_fetch_array($dbquery10);
			$nov1=$result4['tt10'];

$query = "SELECT mount SUM(mount) FROM web_approval  WHERE  cat='".$arr['user']['id']."' GROUP BY id"; 
$sql11="select sum(mount='12') as tt11 from web_approval  where cat='".$arr['user']['id']."' and comment='อนุญาต' or person like '%,".$arr['user']['id'].",%'  and comment='อนุญาต' ORDER BY id";
			$dbquery11 = mysql_query($sql11);
			$result11 = mysql_fetch_array($dbquery11);
			$des=$result11['tt11'];

$query = "SELECT day3 SUM(day3) FROM web_approval  WHERE  cat='".$arr['user']['id']."' GROUP BY id"; 
$sql12="select sum(day3) as tt12 from web_approval  where cat='".$arr['user']['id']."' and mount='12' and comment='อนุญาต' or person like '%,".$arr['user']['id'].",%' and mount='12' and comment='อนุญาต' ORDER BY id ";
			$dbquery12 = mysql_query($sql12);
			$result12= mysql_fetch_array($dbquery12);
			$des1=$result12['tt12'];
?>

                                          <tr>
                                            <td width="20" align="center"><?php  echo"".$i?></td>
                                            <td width="230" >  <A HREF="?name=approval&file=checkperson&op=approval_read&cat=<?=$arr['user']['id'];?> "><?php  echo $arr['user']['category_name'];?></a></td>
											<td width="250" ><?=$arr['user']['posit'];?></td>
											<td width="40" align="center"><font color=red><?php  echo number_format((float)$july),''; ?></font></td>
											<td width="40" align="center"><font color=blue><?php $a=$july1; echo "" .round((float)$a,1);?></font></td>
											<td width="40" align="center"><font color=red><?php  echo number_format((float)$aug),''; ?></font></td>
											<td width="40" align="center"><font color=blue><?php $a=$aug1; echo "" .round((float)$a,1);?></font></td>
											<td width="40" align="center"><font color=red><?php  echo number_format((float)$sep),''; ?></font></td>
											<td width="40" align="center"><font color=blue><?php $a=$sep1; echo "" .round((float)$a,1);?></font></td>
											<td width="40" align="center"><font color=red><?php  echo number_format((float)$oct),''; ?></font></td>
											<td width="40" align="center"><font color=blue><?php $a=$oct1; echo "" .round((float)$a,1);?></font></td>
											<td width="40" align="center"><font color=red><?php  echo number_format((float)$nov),''; ?></font></td>
											<td width="40" align="center"><font color=blue><?php $a=$nov1; echo "" .round((float)$a,1);?></font></td>
											<td width="40" align="center"><font color=red><?php  echo number_format((float)$des),''; ?></font></td>
											<td width="40" align="center"><font color=blue><?php $a=$des1; echo "" .round((float)$a,1);?></font></td>
											


                                          </tr>

                                          <tr bgcolor=FFFFFF>
                                            <td colspan="15" height="1" class="dotline">
											
											</td>
                                          </tr>

<?php 
$i++;
 } 
?>
                                        </table>
                                      </form>
									  <BR>
<div align="left">
  <?php 
	SplitPage($page,$totalpage,"?name=tkk6&file=userkm");
	echo $ShowSumPages ;
	echo "<BR>";
	echo $ShowPages ;
	echo "<BR><BR>";
	

//$res[groupstext] = $db->select_query("SELECT * FROM ".TB_ADMIN_GROUP." ORDER BY id ");
//while ($arr[groupstext] = $db->fetch($res[groupstext]))
 //  {
		//echo "<LI><B>".$arr[groupstext][name]." : </B>".$arr[groupstext][description]."</LI>";
 //  }
//$db->closedb ();

}
?>
</div>
                                    <br />
                                  </td>
                                </tr>
                              </table>
</td>
                                </tr>
                              </table>
                            <br /></td>
                          </tr>
                      </table></td>
                    </tr>
                  </tbody>
                </table>
