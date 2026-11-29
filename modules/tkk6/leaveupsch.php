<?php
mo_require_any_login();
?>
<div align="left">
	  <table cellspacing="0" cellpadding="0" width="1005" height=500 border="0">
        <tbody>
          <tr>
              <td valign="top" width="100%" ><div align="center"><font color=red><b>ทะเบียนการลาของผู้บริหารโรงเรียน </b></font>
			<table width="100%">
                          <tr>
                            <td align="left"width="350">
							<img src="images/admin/user.gif"  border="0" align="absmiddle" /><a href="?name=tkk6&file=leaveup"><b>ทะเบียนการลาของบุคลากรเขตพื้นที่การศึกษา</b></A>
							</td>
						<td align="center""width="400">
							</td>
							<td align="right""width="200"><A HREF="javascript:NewWindow('popup2.php?name=tkk6&amp;file=printsumlasch','acepopup','1024','720','center','front');">พิมพ์หน้านี้</FONT></a> 
							</td>
							</tr>
							</table>
                              <table width="100%" align="center" cellspacing="0" cellpadding="0" border="0">
                                <tr>
                                  <td align="center">
                                      <!-- แสดงผลรายการสมาชิกเว็บ -->
                                      <?php 
//////////////////////////////////////////// แสดงรายชื่อสมาชิกเว็บ
if($_GET['op'] == ""){
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 300 ;
$SUMPAGE = $db->num_rows(TB_user,"id","level>1 and status='4' ");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;
?>
                                      <form action="?name=user&amp;file=user_cp&amp;op=user_del&amp;action=multidel" method="post" name="myform" id="myform">
                                        <table width="100%" cellspacing="2" cellpadding="1" background="images/1234.jpg" >
											<tr bgcolor="#99ccff" height="25">
											 <td><div align="center"><font color="#000000"><b>ที่</b></font></div></td>
											 <td><div align="center"><font color="#000000"><b>ชื่อ - สกุล</b></font></div></td>
											 <td><div align="center"><font color="#000000"><b>ประเภท</b></font></div></td>
											 <td><div align="center"><font color="#000000"><b>ตั้งแต่วันที่</b></font></div></td>
											 <td><div align="center"><font color="#000000"><b>ถึงวันที่</b></font></div></td>
											 <td><div align="center"><font color="#000000"><b>ลาครั้งนี้(วัน)</b></font></div></td>
											 <td><div align="center"><font color="#000000"><b>รวมทั้งหมด(วัน)</b></font></div></td>
											 <td><div align="center"><font color="#000000"><b>ดูทั้งหมด</b></font></div></td>
 
 <?php 
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE level>1 and status='4' ORDER BY working ASC LIMIT $goto, $limit ");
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

                                          <tr >
                                            <td width="20" align="center"background="images/124.jpg"><?php  echo"".$i?></td>
                                            <td width="250" background="images/124.jpg"> <?php  echo $arr['user']['category_name'];?></td>
											
<?php 
$res['tkk6'] = $db->select_query("SELECT * FROM ".TB_TKK6." WHERE cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."'  ORDER BY id DESC LIMIT 1 ");
$count=0;
while($arr['tkk6'] = $db->fetch($res['tkk6'])){
?>
											<td width="100" background="images/124.jpg"><?=$arr['tkk6']['topic'];?></td>
											<td width="130" background="images/124.jpg"><?php echo ("".thai_date_fullmonth(strtotime($arr['tkk6']['date1']))."" );?></td>
											<td width="130" background="images/124.jpg"><?php echo ("".thai_date_fullmonth(strtotime($arr['tkk6']['date2']))."" );?></td>
											<td width="80" align="center"background="images/124.jpg"><?=$arr['tkk6']['numpoi'];?></td>
											<td width="100" align="center"background="images/124.jpg"><?php $a=number_format($result2['tt2'],'1')+number_format($result3['tt3'],'1')+number_format($result4['tt4'],'1')+number_format($result9['tt9'],'1'); echo "" .round((float)$a,1);  ?></td>
											<td width="80" align="center"background="images/124.jpg">
											<A HREF="?name=tkk6&file=checkall&op=tkk6_read&cat=<?=$arr['user']['id'];?> "><IMG alt=ดู SRC="images/View.png"></a>
											</td>
<?php 
 } 
?>

                                          </tr>

                                          <tr bgcolor=FFFFFF>
                                            <td>
											
											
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
	SplitPage($page,$totalpage,"?name=tkk6&file=leaveup");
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
