<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<link href="style_web.css" rel="stylesheet" type="text/css">
<div align="left">
	  <table cellspacing="0" cellpadding="0" width="1005" height=500 border="0">
        <tbody>
          <tr>
            <td valign="top" width="100%" ><div align="center">
			<table width="100%">
			<tr>
		<td align="center""width="400"><font color=blue><b>สถิติการไปราชการของบุคลากรสำนักงานเขตพื้นที่การศึกษา </b></font></td>
	</tr>
</table>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['mount'] = $db->select_query("SELECT * FROM ".TB_MOUNT_CAT."   ORDER by id ");
		while ($arr['mount'] = $db->fetch($res['mount'])){
?>
<font color=blue><B><u><A HREF="?name=approval&file=sumarea&mount=<?=$arr['mount']['id'];?>"><?=$arr['mount']['category_name'];?></u></B></font></A>
<?php 
 }
 ?>
                <table cellspacing="0" cellpadding="0" width="98%" border="0">
                  <tbody>
                    <tr>
                      <td><table width="100%">
                          <tr>
                            <td align="center">
                              <table width="100%" align="center" cellspacing="0" cellpadding="0" border="0">
                                <tr>
                                  <td align="center">
                                      <!-- แสดงผลรายการสมาชิกเว็บ -->
                                      <?php 
//////////////////////////////////////////// แสดงรายชื่อสมาชิกเว็บ
if($_GET['op'] == ""){
if($_GET['mount']){
	$SQLwhere = "mount  ='".$_GET['mount']."' ";
	$SQLwhere2 = " WHERE mount='".$_GET['mount']."' ";
	$SQLwhere5 = " WHERE mount='".$_GET['mount']."' ";
}
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 200 ;
$SUMPAGE = $db->num_rows(TB_user,"id","SQLwhere");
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
                                            <div align="center"><font color="#000000"><b>ตำแหน่ง</b></font></div></td>
                                                <td rowspan="2"><div align="center"><font color="#000000"><b></b></font></div>
                                            <div align="center"><font color="#000000"><b>กลุ่ม</b></font></div></td>
											 <td colspan="3"><div align="center">
 <?php 
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['mount'] = $db->select_query("SELECT * FROM ".TB_MOUNT_CAT." $SQLwhere5  ORDER BY id DESC LIMIT 1 ");
		while ($arr['mount'] = $db->fetch($res['mount'])){
?>		
											 <font color="#000000"><b></b></font></div>
												<div align="center"><font color="#000000"><b><?=$arr['mount']['category_name'];?></b></font></div>
 <?php 
}
?>												
												</td>
                                          </tr>
                                          <tr bgcolor="#99ccff" height="25">

											 <td><div align="center"><font color="#000000"><b>ครั้ง</b></font></div></td>
											 <td><div align="center"><font color="#000000"><b>วัน</b></font></div></td>
												<td><div align="center"><font color="#000000"><b>ดูเอกสาร</b></font></div></td>
   </tr>
 <?php 
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE level>1 and status='1'  ORDER BY working ASC LIMIT $goto, $limit ");
$count=0;
$i=1;
while($arr['user'] = $db->fetch($res['user'])){
	$res['groups'] = $db->select_query("SELECT * FROM ".TB_ADMIN_GROUP." WHERE id='".$arr['user']['level']."' ");
	$arr['groups'] = $db->fetch($res['groups']);

	$res['working'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE id='".$arr['user']['working']."' ");
	$arr['working'] = $db->fetch($res['working']);
//ดึงค่า
$res['approval'] = $db->select_query("SELECT * FROM ".TB_APPROVAL." $SQLwhere2 ORDER BY id DESC LIMIT 1 ");

while($arr['approval'] = $db->fetch($res['approval'])){

$res['approval'] = $db->select_query("SELECT * FROM ".TB_APPROVAL." WHERE cat='".$arr['user']['id']."' and mount='".$arr['approval']['mount']."' and comment='อนุมัติ' OR person like '%,".$arr['user']['id'].",%' and mount='".$arr['approval']['mount']."' and comment='อนุมัติ' ORDER BY id DESC LIMIT 1");

while($arr['approval'] = $db->fetch($res['approval'])){

if ($i%2==0) 		
?>

<?php
// Make สถิติลาป่วย
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = "SELECT mount SUM(mount) FROM web_approval  WHERE cat='".$arr['user']['id']."'  GROUP BY id"; 
$sql1="select sum(mount='".$arr['approval']['mount']."') as tt1 from web_approval  where  cat='".$arr['user']['id']."' and comment='อนุมัติ' OR person like '%,".$arr['user']['id'].",%' and comment='อนุมัติ'  ORDER BY id";
			$dbquery1 = mysql_query($sql1);
			$result1 = mysql_fetch_array($dbquery1);
			$jan=$result1['tt1'];

$query = "SELECT day3 SUM(day3) FROM web_approval  person like '%,".$arr['user']['id'].",%'  GROUP BY id"; 
$sql2="select sum(day3) as tt2 from web_approval  where cat='".$arr['user']['id']."' and mount='".$arr['approval']['mount']."' and comment='อนุมัติ' OR person like '%,".$arr['user']['id'].",%' and mount='".$arr['approval']['mount']."' and comment='อนุมัติ' ORDER BY id ";
			$dbquery2 = mysql_query($sql2);
			$result2= mysql_fetch_array($dbquery2);
			$jan1=$result2['tt2'];

?>

											<tr>
                                            <td width="20" align="center"><?php  echo"".$i?></td>
                                            <td width="300" >  <A HREF="?name=approval&file=checkperson&op=approval_read&cat=<?=$arr['user']['id'];?> "><?php  echo $arr['user']['category_name'];?></a></td>
											<td width="275" ><?=$arr['user']['posit'];?></td>
											<td width="275" ><?=$arr['working']['category_name'];?></td>


											<td width="40" align="center"><font color=red><?php  echo number_format((float)$jan),''; ?></font></td>
											<td width="40" align="center"><font color=blue><?php $a=$jan1; echo "" .round((float)$a,1);?></font></td>
											<td width="100" align="center"><a href="?name=approval&amp;file=checkperson&amp;op=approval_read&amp;id=<?=$arr['user']['id'];?>&amp;mount=<?=$arr['approval']['mount'];?>"><img alt=ดู src="images/View.png"  width="15" height="15"align="middle" border="0" /></a></font></td>
                                          </tr>

                                          <tr bgcolor=FFFFFF>
                                            <td colspan="15" height="1" class="dotline">
											</td>
                                </tr>


	<?php 
$count++;
$i++;
if (($count%1) == 0) { echo ""; $count=0; }
}} 
 } 
$db->closedb ();
//จบการแสดงข่าวสาร
?> 

                                              </table>

                                      </form>
									  <BR>
<div align="left">
  <?php 
	SplitPage($page,$totalpage,"?name=approval&file=sumarea");
	echo $ShowSumPages ;
	echo $ShowPages ;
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
