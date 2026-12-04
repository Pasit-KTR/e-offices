<?php
mo_require_any_login();
?>
<script src="assets/vendor/sheetjs-0.20.3/xlsx.full.min.js"></script>
<script src="assets/vendor/file-saver-2.0.5/FileSaver.min.js"></script>

<script>
function ExcelReport()//function สำหรับสร้าง ไฟล์ excel จากตาราง
{
    var sheet_name="excel_sheet";/* กำหหนดชื่อ sheet ให้กับ excel โดยต้องไม่เกิน 31 ตัวอักษร */
    var elt = document.getElementById('myTable');/*กำหนดสร้างไฟล์ excel จาก table element ที่มี id ชื่อว่า myTable*/

    /*------สร้างไฟล์ excel------*/
    var wb = XLSX.utils.table_to_book(elt, {sheet: sheet_name});
    XLSX.writeFile(wb,'สถิติการลาครั้งที่ 2.xlsx');//Download ไฟล์ excel จากตาราง html โดยใช้ชื่อว่า report.xlsx
}
</script>
	  <table cellspacing="0" cellpadding="0" width="100%" height=345 border="0">
        <tbody>
          <tr>
            <td valign="top" width="100%" ><div align="center">
			<table width="100%">
                          <tr>
                            <td align="left"width="30%"><img src="images/back.png" align="absmiddle"width=25>&nbsp;<a href="?name=tkk6&file=userschool2"><font  size=4px>กลับหน้าสถิติผู้บริหารโรงเรียน</A></font></td>
							<td width="40%"align="center"><b><u><font  size=4px>สถิติการลาของบุคลากรเขตพื้นที่การศึกษา </u></b></font></td>
							<td align="right""width="30%"><img src="images/iconfile/excel.png" width="20"/>&nbsp;<a href='#' id='download_link' onClick='javascript:ExcelReport();''><font  size=4px>ดาวน์โหลดเอกสาร Excel</font></a></td>
							</tr>
							</table>
                                      <!-- แสดงผลรายการสมาชิกเว็บ -->
                                      <?php 
//////////////////////////////////////////// แสดงรายชื่อสมาชิกเว็บ
if($_GET['op'] == ""){
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 1000 ;
$SUMPAGE = $db->num_rows(TB_user,"id","");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;
?>
											<table id='myTable' width="100%" cellspacing="1" cellpadding="1" bgcolor=green>
											<tr>
											<td align="center"colspan="13"><font color=ffffff><u><font  size=4px>สถิติการลาของบุคลากรครั้งที่ 2  วันที่  1  เมษายน -  30  กันยายน ปีงบประมาณ <?=$arr['year']['name'];?></u></font></td>
											</tr>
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
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE level>1 and status='1' ORDER BY working ASC LIMIT $goto, $limit ");
$i=1;
while($arr['user'] = $db->fetch($res['user'])){
	$res['groups'] = $db->select_query("SELECT * FROM ".TB_ADMIN_GROUP." WHERE id='".$arr['user']['level']."' ");
	$arr['groups'] = $db->fetch($res['groups']);

//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['yearla'] = $db->select_query("SELECT * FROM ".TB_YEARLA_CAT." ORDER BY id ");
		$arr['yearla'] = $db->fetch($res['yearla']);	
?>
<?php
// Make สถิติลาป่วย
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = "SELECT la SUM(la) FROM web_tkk6  WHERE  cat='".$arr['user']['id']."'and yearla='".$arr['yearla']['name']."'  GROUP BY id"; 
$sql1="select sum(la='ป่วย') as tt1 from web_tkk6 where   cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."'  and comment1='อนุญาต' and (date1 LIKE '____-04-__'  OR date1 LIKE '____-05-__' OR date1 LIKE '____-06-__' OR date1 LIKE '____-07-__' OR date1 LIKE '____-08-__' OR date1 LIKE '____-09-__' ) ";
			$dbquery1 = mysql_query($sql1);
			$result1 = mysql_fetch_array($dbquery1);
			$poi=$result1['tt1'];
$query = "SELECT numpoi SUM(numpoi) FROM web_tkk6  WHERE  cat='".$arr['user']['id']."'and yearla='".$arr['yearla']['name']."'  GROUP BY id"; 
$sql2="select sum(numpoi) as tt2 from web_tkk6 where   cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' and la='ป่วย' and comment1='อนุญาต' and (date1 LIKE '____-04-__'  OR date1 LIKE '____-05-__' OR date1 LIKE '____-06-__' OR date1 LIKE '____-07-__' OR date1 LIKE '____-08-__' OR date1 LIKE '____-09-__' )  ";
			$dbquery2 = mysql_query($sql2);
			$result2 = mysql_fetch_array($dbquery2);
			$sumpoi=$result2['tt2'];
?>
<?php
// Make สถิติลากิจ
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = "SELECT la SUM(la) FROM web_tkk6  WHERE  cat='".$arr['user']['id']."'and yearla='".$arr['yearla']['name']."'  GROUP BY id"; 
$sql3="select sum(la='กิจส่วนตัว') as tt3 from web_tkk6 where   cat='".$arr['user']['id']."' and numpoi>0 and yearla='".$arr['yearla']['name']."' and comment1='อนุญาต' and (date1 LIKE '____-04-__'  OR date1 LIKE '____-05-__' OR date1 LIKE '____-06-__' OR date1 LIKE '____-07-__' OR date1 LIKE '____-08-__' OR date1 LIKE '____-09-__' ) ";
			$dbquery3 = mysql_query($sql3);
			$result3 = mysql_fetch_array($dbquery3);
			$kit=$result3['tt3'];
$query = "SELECT numpoi SUM(numpoi) FROM web_tkk6  WHERE  cat='".$arr['user']['id']."'and yearla='".$arr['yearla']['name']."'  GROUP BY id"; 
$sql4="select sum(numpoi) as tt4 from web_tkk6 where   cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' and comment1='อนุญาต' and la='กิจส่วนตัว' and (date1 LIKE '____-04-__'  OR date1 LIKE '____-05-__' OR date1 LIKE '____-06-__' OR date1 LIKE '____-07-__' OR date1 LIKE '____-08-__' OR date1 LIKE '____-09-__' ) ";
			$dbquery4 = mysql_query($sql4);
			$result4= mysql_fetch_array($dbquery4);
			$sumkit=$result4['tt4'];
?>

<?php
// Make สถิติลาคลอด
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = "SELECT la SUM(la) FROM web_tkk6  WHERE  cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' GROUP BY id"; 
$sql5="select sum(la='คลอดบุตร') as tt5 from web_tkk6 where  cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' and comment1='อนุญาต' and (date1 LIKE '____-04-__'  OR date1 LIKE '____-05-__' OR date1 LIKE '____-06-__' OR date1 LIKE '____-07-__' OR date1 LIKE '____-08-__' OR date1 LIKE '____-09-__' ) ";
			$dbquery5 = mysql_query($sql5);
			$result5 = mysql_fetch_array($dbquery5);
			$klod=$result5['tt5'];
$query = "SELECT numpoi SUM(numpoi) FROM web_tkk6  WHERE  cat='".$arr['user']['id']."'and yearla='".$arr['yearla']['name']."'  GROUP BY id"; 
$sql6="select sum(numpoi) as tt6 from web_tkk6 where   cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' and la='คลอดบุตร' and comment1='อนุญาต' and (date1 LIKE '____-04-__'  OR date1 LIKE '____-05-__' OR date1 LIKE '____-06-__' OR date1 LIKE '____-07-__' OR date1 LIKE '____-08-__' OR date1 LIKE '____-09-__' ) ";
			$dbquery6 = mysql_query($sql6);
			$result6= mysql_fetch_array($dbquery6);
			$sumklod=$result6['tt6'];
?>
<?php
// Make สถิติลาคลอด
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = "SELECT la SUM(la) FROM web_tkk6  WHERE  cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' GROUP BY id"; 
$sql7="select sum(la='พักผ่อน') as tt7 from web_tkk6 where  cat='".$arr['user']['id']."' and numpoi>0 and yearla='".$arr['yearla']['name']."' and comment1='อนุญาต' and (date1 LIKE '____-04-__'  OR date1 LIKE '____-05-__' OR date1 LIKE '____-06-__' OR date1 LIKE '____-07-__' OR date1 LIKE '____-08-__' OR date1 LIKE '____-09-__' ) ";
			$dbquery7 = mysql_query($sql7);
			$result7 = mysql_fetch_array($dbquery7);
			$rest=$result7['tt7'];
$query = "SELECT numpoi SUM(numpoi) FROM web_tkk6  WHERE  cat='".$arr['user']['id']."'and yearla='".$arr['yearla']['name']."'  GROUP BY id"; 
$sql8="select sum(numpoi) as tt8 from web_tkk6 where   cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' and la='พักผ่อน' and (date1 LIKE '____-10-__'  OR date1 LIKE '____-11-__' OR date1 LIKE '____-12-__' OR date1 LIKE '____-01-__' OR date1 LIKE '____-02-__' OR date1 LIKE '____-03-__' )";
			$dbquery8 = mysql_query($sql8);
			$result8= mysql_fetch_array($dbquery8);
			$sumrest=$result8['tt8'];
$query = "SELECT numpoi SUM(numpoi) FROM web_tkk6  WHERE  cat='".$arr['user']['id']."'and yearla='".$arr['yearla']['name']."'  GROUP BY id"; 
$sql9="select sum(numpoi) as tt9 from web_tkk6 where   cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' and la='พักผ่อน' and comment1='อนุญาต' and (date1 LIKE '____-04-__'  OR date1 LIKE '____-05-__' OR date1 LIKE '____-06-__' OR date1 LIKE '____-07-__' OR date1 LIKE '____-08-__' OR date1 LIKE '____-09-__' ) ";
			$dbquery9 = mysql_query($sql9);
			$result9= mysql_fetch_array($dbquery9);
			$sumrest1=$result9['tt9'];
?>
 										<tr bgcolor="#ffffff" height="25">
                                            <td width="20" align="center"><?php  echo"".$i?></td>
                                            <td width="250" >  <A HREF="?name=tkk6&file=checkperson&op=tkk6_read&cat=<?=$arr['user']['id'];?> "><?php  echo $arr['user']['category_name'];?></a></td>
											<td width="270" ><?=$arr['user']['posit'];?></td>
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
											<td width="50" align="center"><font color=blue><?php $a=$sumrest1; echo "" .round((float)$a,1);?></font></td>
											<td width="50" align="center"><font color=red><?php $a=((((float)$arr['category']['cumulative']+(float)$arr['category']['claim'])-((float)$sumrest+(float)$sumrest1)));echo "" .round((float)$a,1)?></td>
                                          </tr>
<?php 
$i++;
 } 
?>
                                        </table>
									  <BR>
<div align="left">
  <?php 
	SplitPage($page,$totalpage,"?name=tkk6&file=userkm2");
	echo $ShowSumPages ;
	echo $ShowPages ;

}
?>

					</td>
                    </tr>
                  </tbody>
                </table>
