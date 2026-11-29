<?php
mo_require_any_login();
?>
<div class="container-fluid px-0">
  <div class="card border-0 shadow-sm">
    <div class="card-body p-3 p-md-4">
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-2 border-bottom">
        <h5 class="fw-bold text-danger mb-0">📋 ทะเบียนการลาของบุคลากรเขตพื้นที่การศึกษา</h5>
        <div class="d-flex flex-wrap gap-2">
          <a href="?name=tkk6&file=leaveupsch" class="btn btn-sm btn-outline-secondary">👤 ทะเบียนการลาของผู้บริหารโรงเรียน</a>
          <a href="javascript:NewWindow('popup2.php?name=tkk6&amp;file=printsumla','acepopup','1024','720','center','front');" class="btn btn-sm btn-outline-primary">🖨️ พิมพ์หน้านี้</a>
        </div>
      </div>

      <!-- แสดงผลรายการสมาชิกเว็บ -->
      <?php 
//////////////////////////////////////////// แสดงรายชื่อสมาชิกเว็บ
if($_GET['op'] == ""){
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 300 ;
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
        <div class="table-responsive">
          <table class="table table-bordered table-hover table-sm align-middle mb-0">
            <thead class="table-primary text-center">
              <tr>
                <th>ที่</th>
                <th>ชื่อ - สกุล</th>
                <th>ประเภท</th>
                <th>ตั้งแต่วันที่</th>
                <th>ถึงวันที่</th>
                <th>ลาครั้งนี้(วัน)</th>
                <th>รวมทั้งหมด(วัน)</th>
                <th>ดูทั้งหมด</th>
              </tr>
            </thead>
            <tbody>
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
// Make a MySQL Connection
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = "SELECT numpoi SUM(numpoi) FROM web_tkk6  WHERE  cat='".$arr['user']['id']."'and yearla='".$arr['yearla']['name']."'  GROUP BY id"; 
$sql2="select sum(numpoi) as tt2 from web_tkk6 where   cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' and la='ป่วย' ";
			$dbquery2 = mysql_query($sql2);
			$result2 = mysql_fetch_array($dbquery2);
			$po=$result2['tt2'];
?>
<?php
// Make a MySQL Connection
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = "SELECT numpoi SUM(numpoi) FROM web_tkk6  WHERE  cat='".$arr['user']['id']."'and yearla='".$arr['yearla']['name']."'  GROUP BY id"; 
$sql3="select sum(numpoi) as tt3 from web_tkk6 where   cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' and la='กิจส่วนตัว' ";
			$dbquery3 = mysql_query($sql3);
			$result3 = mysql_fetch_array($dbquery3);
			$po=$result3['tt3'];
?>
<?php
// Make a MySQL Connection
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = "SELECT numpoi SUM(numpoi) FROM web_tkk6  WHERE  cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' GROUP BY id"; 
$sql4="select sum(numpoi) as tt4 from web_tkk6 where  cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' and la='คลอดบุตร' ";
			$dbquery4 = mysql_query($sql4);
			$result4 = mysql_fetch_array($dbquery4);
			$po=$result4['tt4'];
?>
<?php
// Make a MySQL Connection
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = "SELECT numpoi SUM(numpoi) FROM web_tkk6  WHERE  cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' GROUP BY id"; 
$sql9="select sum(numpoi) as tt9 from web_tkk6 where  cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' and la='พักผ่อน'";
			$dbquery9 = mysql_query($sql9);
			$result9 = mysql_fetch_array($dbquery9);
			$po=$result9['tt9'];
?>
              <tr>
                <td class="text-center"><?php echo "".$i; ?></td>
                <td><?php echo $arr['user']['category_name']; ?></td>
<?php 
$res['tkk6'] = $db->select_query("SELECT * FROM ".TB_TKK6." WHERE cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."'  ORDER BY id DESC LIMIT 1 ");

// If the user has a leave record, display it
if($arr['tkk6'] = $db->fetch($res['tkk6'])){
?>
                <td><?=$arr['tkk6']['topic'];?></td>
                <td class="text-nowrap"><?php echo ("".thai_date_fullmonth(strtotime($arr['tkk6']['date1']))."" );?></td>
                <td class="text-nowrap"><?php echo ("".thai_date_fullmonth(strtotime($arr['tkk6']['date2']))."" );?></td>
                <td class="text-center"><?=$arr['tkk6']['numpoi'];?></td>
                <td class="text-center"><?php $a=number_format($result2['tt2'],'1')+number_format($result3['tt3'],'1')+number_format($result4['tt4'],'1')+number_format($result9['tt9'],'1'); echo "" .round((float)$a,1);  ?></td>
                <td class="text-center">
                  <a href="?name=tkk6&file=checkall&op=tkk6_read&cat=<?=$arr['user']['id'];?>" class="btn btn-sm btn-outline-primary text-nowrap">👁️ ดู</a>
                </td>
<?php 
} else { 
// If NO leave record exists, print empty columns to maintain the 8-column table structure
?>
                <td>&nbsp;</td>
                <td>&nbsp;</td>
                <td>&nbsp;</td>
                <td class="text-center">&nbsp;</td>
                <td class="text-center"><?php $a=number_format($result2['tt2'],'1')+number_format($result3['tt3'],'1')+number_format($result4['tt4'],'1')+number_format($result9['tt9'],'1'); echo "" .round((float)$a,1);  ?></td>
                <td class="text-center">&nbsp;</td>
<?php 
}
?>
              </tr>
<?php 
$i++;
 } 
?>
            </tbody>
          </table>
        </div>
      </form>
      <div class="mt-3">
<?php 
	SplitPage($page,$totalpage,"?name=tkk6&file=leaveup");
	echo $ShowSumPages ;
	echo $ShowPages ;
}
?>
      </div>
    </div>
  </div>
</div>
