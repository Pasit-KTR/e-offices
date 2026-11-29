<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<TABLE width="100%" align=center bgcolor=FFFFFF cellSpacing=1 cellPadding=1 border=0>
<?php 
$_GET['id'] = intval($_GET['id']);
//$_GET['dates'] = intval($_GET['dates']);
$datess=$_GET['dates'];
//แสดงปฏิทิน
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['event'] = $db->select_query("SELECT id, date_event, timeout , timeout2 ,post_date, pageview , UNIX_TIMESTAMP(date_event) AS date_event2  FROM ".TB_CALENDARSWORK." WHERE date_event='".$_GET['dates']."' ");
$arr['event'] = $db->fetch($res['event']);

$db->closedb ();
if(!$arr['event']['date_event']){
	echo "<BR><BR><BR><BR><CENTER><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\" ><BR><BR><B>ไม่มีรายการปฏิทินกิจกรรมในวัน $datess </B></CENTER><BR><BR><BR><BR>";
}else{
//	$FileEventTopic = "calendardata/".$arr[event][date_event].".txt";
//	$file_open = @fopen($FileEventTopic, "r");
//	$content = (is_resource($file_open) && ($__sz = (int)@filesize($FileEventTopic)) > 0 ? @fread($file_open, $__sz) : "");
//	$Detail = stripslashes(FixQuotes($content));
	$Detail = $arr['event']['detail'];
	$ID=$arr['event']['id'];
	//ทำการเพิ่มจำนวนคนเข้าชม
	?>
	<TR>
	<TD colspan=5>
<B><strong>&Oslash;</strong> <a href="?name=calendarswork&file=index">กลับหน้าบัญชีลงเวลา</a>   &nbsp;&nbsp;&nbsp;<a href="?name=calendarswork&amp;file=print&amp;date=<?=urlencode(trim((string)$datess));?>" class="btn btn-primary btn-sm py-0 px-2 fw-semibold">🖨️ พิมพ์เอกสารวันนี้</a> &nbsp;&nbsp;&nbsp;<IMG SRC="images/icon/calendar.gif" WIDTH="16" HEIGHT="15" BORDER="0" ALIGN="absmiddle"> <FONT COLOR="#990000">บัญชีลงเวลาปฏิบัติราชการ <?= ThaiTimeConvert($arr['event']['date_event2'],"1","");?></FONT><BR>
</TD>
</TR>
<tr bgcolor="#0099CC">
<td width="5%" align="center"><font color="#FFFFFF">ที่</td>
<td  width="25%" align="center"><font color="#FFFFFF">ชื่อ - สกุล</td>
<td  width="20%" align="center"><font color="#FFFFFF">สถานะ</td>
<td  width="15%" align="center"><font color="#FFFFFF">เวลามา</td>
<td  width="15%" align="center"><font color="#FFFFFF">เวลากลับ</td>
<td  width="10%" align="center"><font color="#FFFFFF">ip</td>
 <td  width="10%" align="center"><font color="#FFFFFF">แก้ไข/ลบ</td>
</tr>
		<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
$arr['user'] = $db->fetch($res['user']);
$res['events'] = $db->select_query("SELECT id, date_event, timeout , timeout2 , p_work,  person ,ip ,post_date, pageview , UNIX_TIMESTAMP(date_event) AS date_event2  FROM ".TB_CALENDARSWORK." WHERE date_event ='".$_GET['dates']."'  order by p_work ,timeout asc");
$count=0;
$i=1;
while($arr['events'] = $db->fetch($res['events'])){
$Detail = $arr['events']['detail'];
$id=$arr['events']['id'];
	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['events']['person']."'  ");
	$arr['user'] = $db->fetch($res['user']);
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$q['Pageview'] = "UPDATE ".TB_CALENDARSWORK." SET pageview = pageview+1 WHERE id = '$id' ";
	$sql['Pageview'] = mysql_query ( $q['Pageview'] ) or sql_error ( "db-query",mysql_error() );
?>
		<tr >
		<td align="center"valign="top"><?php  echo"".$i?></td>
		<td valign="top">&nbsp;&nbsp;<b>&nbsp;<?=$arr['user']['category_name'];?></b></td>
		<td valign="top">&nbsp;&nbsp;<b>&nbsp;<?=$arr['events']['p_work'];?></b></td>
		<td  align="center"valign="top">&nbsp;&nbsp;<b><?php  if ($arr['events']['timeout']<>'') { echo "<font color=\"#CC0000\">".$arr['events']['timeout']." </font>";}?></b></td>
		<td  align="center" valign="top">&nbsp;&nbsp;<b><?php  if ($arr['events']['timeout2']<>'') { echo "<font color=\"#CC0000\">".$arr['events']['timeout2']." </font>";}?></b></td>
		<td valign="top">&nbsp;&nbsp;<b>&nbsp;<?=$arr['events']['ip'];?></b></td>
		<td  align="center"valign="top">
		<a href="?name=calendarswork&file=edit&id=<?php  echo $arr['events']['id'];?>"><img src="images/icon/edit.gif" border="0" alt="แก้ไข" /></a>
		<a href="?name=calendarswork&file=del&id=<?php  echo $arr['events']['id'];?>"><img src="images/admin/trash.gif"  border="0" alt="ลบ" ></a>
			</td>
		</tr>
				

<?php 
$i++;
 } 
?>
<?php 
}
?>
			</TABLE>
<TABLE width="100%" >
<tr>
<td width="5%" align="center">&nbsp;</td>
<td  width="30%" align="center">&nbsp;</td>
<td  width="20%" align="center">&nbsp;</td>
<td  width="15%" align="center">&nbsp;</td>
<td  width="15%" align="center">&nbsp;</td>
 <td  width="10%" align="center">&nbsp;</td>
</tr>
 <?php 
//ดึงค่า
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE  id!='".$arr['event']['person']."' and  level>1 and  status='1' ORDER BY working ASC ");
$count=0;
$i=1;
while($arr['user'] = $db->fetch($res['user'])){
	$res['groups'] = $db->select_query("SELECT * FROM ".TB_ADMIN_GROUP." WHERE id='".$arr['user']['level']."' ");
	$arr['groups'] = $db->fetch($res['groups']);
	$res['event'] = $db->select_query("SELECT * FROM ".TB_CALENDARSWORK." WHERE person='".$arr['user']['id']."'  and date_event='".$_GET['dates']."'  ");
	$arr['event'] = $db->fetch($res['event']);

?>
<?php 
													if($arr['event']['person']!=$arr['user']['id']){ 	  
?>
 <TR valign="top" bgcolor="#FFFFFF">
<td  align="center">&nbsp;</td>

<td  >  <font color=red><?php  echo $arr['user']['category_name'];?></font></td>	
<td >   
<?php 
													if($arr['event']['person']){ 	  
?>

<?php  echo $arr['event']['p_work'];?>

<?php  } else {echo "<font color=red> ยังไม่ลงเวลา</font>"; }?>
</td>	
<td align="center">&nbsp;</TD>	
<td align="center">&nbsp;&nbsp;</TD>	
<td align="center">
<?php 
													if($arr['event']['person']){ 	  
?>



<?php  } else {echo "<A HREF=\"?name=calendarswork&file=add3&id=".$arr['user']['id']."\"><font color red>บันทึกลงสมุด</font></a> "; }?>

	</TD>	
</TR> 
<?php  } else {echo ""; }?>

<?php 
$i++;
 } 
?>


                                    </table>
                                      </form>
                                  </td>
                                </tr>
                              </table>