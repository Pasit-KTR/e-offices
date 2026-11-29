<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>

<div align="left">
	  <table cellspacing="0" cellpadding="0" width="100%" height=450 border="0">
        <tbody>
          <tr>
            <td valign="top" width="100%" >
			<table width="100%">
                      <tr>
                            <td align="left"width="30%">
							<img src="images/admin/user.gif"  border="0" align="absmiddle" /><a href="?name=tkk6&file=userkm"><b><font color=red>กลับหน้าสถิติการลาของบุคลากรสำนักงาน</font></b></A>
							</td>
							<td width="40%"align="center"><b><u>สถิติการลาของผู้บริหารโรงเรียน</u></b>
							</td>
							<td align="right""width="30%"><A HREF="javascript:NewWindow('popup2.php?name=tkk6&amp;file=printsumla','acepopup','1024','720','center','front');">พิมพ์หน้านี้</FONT></a> 
							</td>
							</tr>
							</table>
                <table cellspacing="0" cellpadding="0" width="100%" border="0">
                  <tbody>
                    <tr>
                      <td>
					  <table width="100%">
                          <tr>
                            <td align="center">
                              <table width="100%" align="center" cellspacing="0" cellpadding="0" border="0" bgcolor=FFFFFF>
                                <tr>
                                  <td align="center">
                                      <!-- แสดงผลรายการสมาชิกเว็บ -->
                                      <?php 
//////////////////////////////////////////// แสดงรายชื่อสมาชิกเว็บ
if($_GET['op'] == ""){
if($_GET['id']){
	$SQLwhere = " id='".$_GET['id']."' ";
	$SQLwhere = " WHERE id='".$_GET['id']."' ";
}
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
                                          </tr>
                                          <tr bgcolor="#99ccff" height="25">

											 <td><div align="center"><font color="#000000"><b>ครั้ง</b></font></div></td>
											 <td><div align="center"><font color="#000000"><b>วัน</b></font></div></td>
											 <td><div align="center"><font color="#000000"><b>ครั้ง</b></font></div></td>
											 <td><div align="center"><font color="#000000"><b>วัน</b></font></div></td>
											 <td><div align="center"><font color="#000000"><b>ครั้ง</b></font></div></td>
											 <td><div align="center"><font color="#000000"><b>วัน</b></font></div></td>
 <?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE radab='1' and status='1' ORDER BY id ASC ");
$i=1;
while($arr['usersch'] = $db->fetch($res['usersch'])){
	$res['groups'] = $db->select_query("SELECT * FROM ".TB_ADMIN_GROUP." WHERE id='".$arr['user']['level']."' ");
	$arr['groups'] = $db->fetch($res['groups']);
	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE sangkad='".$arr['usersch']['id']."' and status='4' ");
	$arr['user'] = $db->fetch($res['user']);
//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['yearla'] = $db->select_query("SELECT * FROM ".TB_YEARLA_CAT." ORDER BY id ");
		$arr['yearla'] = $db->fetch($res['yearla']);	
?>
<?php
// Make สถิติลาป่วย
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = "SELECT la SUM(la) FROM web_tkk6  WHERE  cat='".$arr['user']['id']."'and yearla='".$arr['yearla']['name']."'  GROUP BY id"; 
$sql1="select sum(la='ป่วย') as tt1 from web_tkk6 where   cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."'  and comment1='อนุญาต' and  (date1 LIKE '____-10-__'  OR date1 LIKE '____-11-__' OR date1 LIKE '____-12-__' OR date1 LIKE '____-01-__' OR date1 LIKE '____-02-__' OR date1 LIKE '____-03-__' OR date1 LIKE '____-04-__'  OR date1 LIKE '____-05-__' OR date1 LIKE '____-06-__' OR date1 LIKE '____-07-__' OR date1 LIKE '____-08-__' OR date1 LIKE '____-09-__' )";
			$dbquery1 = mysql_query($sql1);
			$result1 = mysql_fetch_array($dbquery1);
			$poi=$result1['tt1'];
$query = "SELECT numpoi SUM(numpoi) FROM web_tkk6  WHERE  cat='".$arr['user']['id']."'and yearla='".$arr['yearla']['name']."'  GROUP BY id"; 
$sql2="select sum(numpoi) as tt2 from web_tkk6 where   cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' and la='ป่วย' and comment1='อนุญาต' and  (date1 LIKE '____-10-__'  OR date1 LIKE '____-11-__' OR date1 LIKE '____-12-__' OR date1 LIKE '____-01-__' OR date1 LIKE '____-02-__' OR date1 LIKE '____-03-__' OR date1 LIKE '____-04-__'  OR date1 LIKE '____-05-__' OR date1 LIKE '____-06-__' OR date1 LIKE '____-07-__' OR date1 LIKE '____-08-__' OR date1 LIKE '____-09-__' )";
			$dbquery2 = mysql_query($sql2);
			$result2 = mysql_fetch_array($dbquery2);
			$sumpoi=$result2['tt2'];
?>
<?php
// Make สถิติลากิจ
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = "SELECT la SUM(la) FROM web_tkk6  WHERE  cat='".$arr['user']['id']."'and yearla='".$arr['yearla']['name']."'  GROUP BY id"; 
$sql3="select sum(la='กิจส่วนตัว') as tt3 from web_tkk6 where   cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' and comment1='อนุญาต' and  (date1 LIKE '____-10-__'  OR date1 LIKE '____-11-__' OR date1 LIKE '____-12-__' OR date1 LIKE '____-01-__' OR date1 LIKE '____-02-__' OR date1 LIKE '____-03-__' OR date1 LIKE '____-04-__'  OR date1 LIKE '____-05-__' OR date1 LIKE '____-06-__' OR date1 LIKE '____-07-__' OR date1 LIKE '____-08-__' OR date1 LIKE '____-09-__' ) ";
			$dbquery3 = mysql_query($sql3);
			$result3 = mysql_fetch_array($dbquery3);
			$kit=$result3['tt3'];
$query = "SELECT numpoi SUM(numpoi) FROM web_tkk6  WHERE  cat='".$arr['user']['id']."'and yearla='".$arr['yearla']['name']."'  GROUP BY id"; 
$sql4="select sum(numpoi) as tt4 from web_tkk6 where   cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' and la='กิจส่วนตัว' and comment1='อนุญาต' and  (date1 LIKE '____-10-__'  OR date1 LIKE '____-11-__' OR date1 LIKE '____-12-__' OR date1 LIKE '____-01-__' OR date1 LIKE '____-02-__' OR date1 LIKE '____-03-__' OR date1 LIKE '____-04-__'  OR date1 LIKE '____-05-__' OR date1 LIKE '____-06-__' OR date1 LIKE '____-07-__' OR date1 LIKE '____-08-__' OR date1 LIKE '____-09-__' ) ";
			$dbquery4 = mysql_query($sql4);
			$result4= mysql_fetch_array($dbquery4);
			$sumkit=$result4['tt4'];
?>

<?php
// Make สถิติลาคลอด
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = "SELECT la SUM(la) FROM web_tkk6  WHERE  cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' GROUP BY id"; 
$sql5="select sum(la='คลอดบุตร') as tt5 from web_tkk6 where  cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' and comment1='อนุญาต' and  (date1 LIKE '____-10-__'  OR date1 LIKE '____-11-__' OR date1 LIKE '____-12-__' OR date1 LIKE '____-01-__' OR date1 LIKE '____-02-__' OR date1 LIKE '____-03-__' OR date1 LIKE '____-04-__'  OR date1 LIKE '____-05-__' OR date1 LIKE '____-06-__' OR date1 LIKE '____-07-__' OR date1 LIKE '____-08-__' OR date1 LIKE '____-09-__' ) ";
			$dbquery5 = mysql_query($sql5);
			$result5 = mysql_fetch_array($dbquery5);
			$klod=$result5['tt5'];
$query = "SELECT numpoi SUM(numpoi) FROM web_tkk6  WHERE  cat='".$arr['user']['id']."'and yearla='".$arr['yearla']['name']."'  GROUP BY id"; 
$sql6="select sum(numpoi) as tt6 from web_tkk6 where   cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' and la='คลอดบุตร' and comment1='อนุญาต' and  (date1 LIKE '____-10-__'  OR date1 LIKE '____-11-__' OR date1 LIKE '____-12-__' OR date1 LIKE '____-01-__' OR date1 LIKE '____-02-__' OR date1 LIKE '____-03-__' OR date1 LIKE '____-04-__'  OR date1 LIKE '____-05-__' OR date1 LIKE '____-06-__' OR date1 LIKE '____-07-__' OR date1 LIKE '____-08-__' OR date1 LIKE '____-09-__' )";
			$dbquery6 = mysql_query($sql6);
			$result6= mysql_fetch_array($dbquery6);
			$sumklod=$result6['tt6'];
?>


                                          <tr>
                                            <td width="20" align="center"><?php  echo"".$i?></td>
                                            <td width="280" >  <A HREF="?name=tkk6&file=checkperson&op=tkk6_read&cat=<?=$arr['user']['id'];?> "><?php  echo $arr['user']['category_name'];?></a></td>
											<td width="300" ><?=$arr['usersch']['name'];?></td>
<?php 
$res['tkk6'] = $db->select_query("SELECT * FROM ".TB_TKK6." WHERE cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' and comment1='อนุญาต' ORDER BY id DESC LIMIT 1 ");
$count=0;
while($arr['tkk6'] = $db->fetch($res['tkk6'])){
?>
											<td width="50" align="center"><font color=red><?php  echo number_format((float)$poi),''; ?></font></td>
											<td width="50" align="center"><font color=blue><?php $a=$sumpoi; echo "" .round((float)$a,1);?></font></td>
											<td width="50" align="center"><font color=red><?php  echo number_format((float)$kit),''; ?></font></td>
											<td width="50" align="center"><font color=blue><?php $a=$sumkit; echo "" .round((float)$a,1);?></font></td>
											<td width="50" align="center"><font color=red><?php  echo number_format((float)$klod),''; ?></font></td>
											<td width="50" align="center"><font color=blue><?php $a=$sumklod; echo "" .round((float)$a,1);?></font></td>

<?php 
 } 
?>

                                          </tr>

                                          <tr bgcolor=FFFFFF>
                                            <td colspan="9" height="1" class="dotline">
											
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
