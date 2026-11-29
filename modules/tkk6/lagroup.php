<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<div align="left">
	  <table cellspacing="0" cellpadding="0" width="100%" height=500  border="0">
        <tbody>
          <tr>
            <td valign="top" width="100%" ><div align="center">
                <table cellspacing="0" cellpadding="0" width="98%" border="0">
                  <tbody>
                    <tr>
                      <td><table width="100%">
                          <tr>
                            <td align="center">
							<br>
							สถิติการลา
                              <table width="100%" align="center" cellspacing="0" cellpadding="0" border="0">
                                <tr>
                                  <td align="center">
                                      <!-- แสดงผลรายการสมาชิกเว็บ -->
                                      <?php 
//////////////////////////////////////////// แสดงรายชื่อสมาชิกเว็บ
if($_GET['op'] == ""){
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		$res['category'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE id='".$arr['user']['working']."'  ");
		$arr['category'] = $db->fetch($res['category']);
$limit = 10 ;
$SUMPAGE = $db->num_rows(TB_user,"id","$SQLwhere  working='".$arr['category']['id']."'");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;
?>
                                      <form action="?name=user&amp;file=user_cp&amp;op=user_del&amp;action=multidel" method="post" name="myform" id="myform">
                                        <table width="100%" cellspacing="2" cellpadding="1" >
											<tr bgcolor="#99ccff" height="25">
                                                <td rowspan="2"><div align="center"><font color="#000000"><b></b></font></div>
												<div align="center"><font color="#000000"><b>ที่</b></font></div></td>
                                                <td rowspan="2"><div align="center"><font color="#000000"><b></b></font></div>
                                            <div align="center"><font color="#000000"><b>ชื่อ - นามสกุล</b></font></div></td>
                                                <td rowspan="2"><div align="center"><font color="#000000"><b></b></font></div>
                                            <div align="center"><font color="#000000"><b>ตำแหน่ง</b></font></div></td>
											 <td colspan="2"><div align="center"><font color="#000000"><b></b></font></div>
												<div align="center"><font color="#000000"><b>ลาป่วย</b></font></div></td>
											 <td colspan="2"><div align="center"><font color="#000000"><b></b></font></div>
												<div align="center"><font color="#000000"><b>ลากิจ</b></font></div></td>
												<td colspan="2"><div align="center"><font color="#000000"><b></b></font></div>
												<div align="center"><font color="#000000"><b>ลาคลอด</b></font></div></td>
												<td colspan="3"><div align="center"><font color="#000000"><b></b></font></div>
												<div align="center"><font color="#000000"><b>ลาพักผ่อน</b></font></div></td>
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
											 <td><div align="center"><font color="#000000"><b>คงเหลือ</b></font></div></td>

 
 <?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE working='".$arr['user']['working']."' and status='1' ORDER BY id DESC LIMIT $goto, $limit ");
while($arr['user'] = $db->fetch($res['user'])){
	$res['groups'] = $db->select_query("SELECT * FROM ".TB_ADMIN_GROUP." WHERE id='".$arr['user']['working']."'  ");
	$arr['groups'] = $db->fetch($res['groups']);

//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['yearla'] = $db->select_query("SELECT * FROM ".TB_YEARLA_CAT." ORDER BY id ");
		$arr['yearla'] = $db->fetch($res['yearla']);	
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['tkk6'] = $db->select_query("SELECT * FROM ".TB_TKK6."");
$arr['tkk6'] = $db->fetch($res['tkk6']);
?>
<?php
// Make สถิติลาป่วย
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = "SELECT la SUM(la) FROM web_tkk6  WHERE  cat='".$arr['user']['id']."'and yearla='".$arr['yearla']['name']."'  GROUP BY id"; 
$sql1="select sum(la='ป่วย') as tt1 from web_tkk6 where   cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."'  and comment1='อนุญาต' ";
			$dbquery1 = mysql_query($sql1);
			$result1 = mysql_fetch_array($dbquery1);
			$poi=$result1['tt1'];
$query = "SELECT numpoi SUM(numpoi) FROM web_tkk6  WHERE  cat='".$arr['user']['id']."'and yearla='".$arr['yearla']['name']."'  GROUP BY id"; 
$sql2="select sum(numpoi) as tt2 from web_tkk6 where   cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' and la='ป่วย' and comment1='อนุญาต' ";
			$dbquery2 = mysql_query($sql2);
			$result2 = mysql_fetch_array($dbquery2);
			$sumpoi=$result2['tt2'];
?>
<?php
// Make สถิติลากิจ
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = "SELECT la SUM(la) FROM web_tkk6  WHERE  cat='".$arr['user']['id']."'and yearla='".$arr['yearla']['name']."'  GROUP BY id"; 
$sql3="select sum(la='กิจส่วนตัว') as tt3 from web_tkk6 where   cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' and comment1='อนุญาต'  ";
			$dbquery3 = mysql_query($sql3);
			$result3 = mysql_fetch_array($dbquery3);
			$kit=$result3['tt3'];
$query = "SELECT numpoi SUM(numpoi) FROM web_tkk6  WHERE  cat='".$arr['user']['id']."'and yearla='".$arr['yearla']['name']."'  GROUP BY id"; 
$sql4="select sum(numpoi) as tt4 from web_tkk6 where   cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' and la='กิจส่วนตัว' and comment1='อนุญาต'  ";
			$dbquery4 = mysql_query($sql4);
			$result4= mysql_fetch_array($dbquery4);
			$sumkit=$result4['tt4'];
?>

<?php
// Make สถิติลาคลอด
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = "SELECT la SUM(la) FROM web_tkk6  WHERE  cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' GROUP BY id"; 
$sql5="select sum(la='คลอดบุตร') as tt5 from web_tkk6 where  cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' and comment1='อนุญาต'  ";
			$dbquery5 = mysql_query($sql5);
			$result5 = mysql_fetch_array($dbquery5);
			$klod=$result5['tt5'];
$query = "SELECT numpoi SUM(numpoi) FROM web_tkk6  WHERE  cat='".$arr['user']['id']."'and yearla='".$arr['yearla']['name']."'  GROUP BY id"; 
$sql6="select sum(numpoi) as tt6 from web_tkk6 where   cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' and la='คลอดบุตร' and comment1='อนุญาต' ";
			$dbquery6 = mysql_query($sql6);
			$result6= mysql_fetch_array($dbquery6);
			$sumklod=$result6['tt6'];
?>
<?php
// Make สถิติลาคลอด
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = "SELECT la SUM(la) FROM web_tkk6  WHERE  cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' GROUP BY id"; 
$sql7="select sum(la='พักผ่อน') as tt7 from web_tkk6 where  cat='".$arr['user']['id']."' and numpoi>0 and yearla='".$arr['yearla']['name']."' and comment1='อนุญาต' ";
			$dbquery7 = mysql_query($sql7);
			$result7 = mysql_fetch_array($dbquery7);
			$rest=$result7['tt7'];
$query = "SELECT numpoi SUM(numpoi) FROM web_tkk6  WHERE  cat='".$arr['user']['id']."'and yearla='".$arr['yearla']['name']."'  GROUP BY id"; 
$sql8="select sum(numpoi) as tt8 from web_tkk6 where   cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' and la='พักผ่อน' and comment1='อนุญาต' ";
			$dbquery8 = mysql_query($sql8);
			$result8= mysql_fetch_array($dbquery8);
			$sumrest=$result8['tt8'];
?>
                                          <tr>
                                            <td width="20" align="center"><?php  echo $arr['user']['id'];?></td>
                                            <td width="230" >  <A HREF="?name=tkk6&file=checkall&op=tkk6_read&cat=<?=$arr['user']['id'];?> "><?php  echo $arr['user']['category_name'];?></a></td>
											<td width="330" ><?=$arr['user']['posit'];?></td>
<?php 
$res['category'] = $db->select_query("SELECT * FROM ".TB_TKK6_CAT." WHERE cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' ");
$arr['category'] = $db->fetch($res['category']);
?>
											<td width="50" align="center"><font color=red><?php  echo number_format((float)$poi),''; ?></font></td>
											<td width="50" align="center"><font color=blue><?php $a=$sumpoi; echo "" .round((float)$a,1);?></font></td>
											<td width="50" align="center"><font color=red><?php  echo number_format((float)$kit),''; ?></font></td>
											<td width="50" align="center"><font color=blue><?php $a=$sumkit; echo "" .round((float)$a,1);?></font></td>
											<td width="50" align="center"><font color=red><?php  echo number_format((float)$klod),''; ?></font></td>
											<td width="50" align="center"><font color=blue><?php $a=$sumklod; echo "" .round((float)$a,1);?></font></td>
											<td width="50" align="center"><font color=red><?php  echo number_format((float)$rest),''; ?></font></td>
											<td width="50" align="center"><font color=blue><?php $a=$sumrest; echo "" .round((float)$a,1);?></font></td>
											<td width="50" align="center"><font color=red><?php $a=((float)$arr['category']['cumulative']+(float)$arr['category']['claim']-(float)$sumrest);echo "" .round((float)$a,1)?></td>
                                          </tr>

                                          <tr bgcolor=FFFFFF>
                                            <td colspan="9" height="1" class="dotline">
											
											</td>
                                          </tr>

<?php 
 } 
?>
                                        </table>
                                      </form>
							
<div align="left">
  <?php 
	SplitPage($page,$totalpage,"?name=tkk6&file=lagroup");
	echo $ShowSumPages ;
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
                               
                                  </td>
                                </tr>
                              </table>
</td>
                                </tr>
                              </table>
                            </td>
                          </tr>
                      </table></td>
                    </tr>
                  </tbody>
                </table>
