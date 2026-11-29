<TABLE width="100%" align=center cellSpacing=1 cellPadding=1 border=0>
<?php 
$_GET['id'] = intval($_GET['id']);
//$_GET['dates'] = intval($_GET['dates']);
$datess=$_GET['dates'];
//แสดงปฏิทิน
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['event'] = $db->select_query("SELECT id, date_event, timeout , subject, detail ,post_date, pageview , UNIX_TIMESTAMP(date_event) AS date_event2  FROM ".TB_CALENDARS." WHERE date_event='".$_GET['dates']."' ");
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
<B><IMG SRC="images/icon/calendar.gif" WIDTH="16" HEIGHT="15" BORDER="0" ALIGN="absmiddle"> <FONT COLOR="#990000"><?= ThaiTimeConvert($arr['event']['date_event2'],"1","");?></FONT><BR>
</TD>
</TR>
<tr bgcolor="#0099CC">
<td width="15%" align="center"><h5><font color="#FFFFFF">เวลา</td>
<td  width="55%" align="center"><h5><font color="#FFFFFF">กิจกรรม</td>
<td  width="30%" align="center"><h5><font color="#FFFFFF">ผู้ปฏิบัติ</td>
</tr>
		<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
$arr['user'] = $db->fetch($res['user']);
$res['events'] = $db->select_query("SELECT id, date_event, timeout , subject, detail , person ,post_date, pageview , UNIX_TIMESTAMP(date_event) AS date_event2  FROM ".TB_CALENDARS." WHERE date_event ='".$_GET['dates']."'  and work between 2 and 4 order by work");
//$arr[event] = $db->fetch($res[event]);
while($arr['events'] = $db->fetch($res['events'])){
$Detail = $arr['events']['detail'];
$id=$arr['events']['id'];
	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['events']['person']."'  ");
	$arr['user'] = $db->fetch($res['user']);
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$q['Pageview'] = "UPDATE ".TB_CALENDARS." SET pageview = pageview+1 WHERE id = '$id' ";
	$sql['Pageview'] = mysql_query ( $q['Pageview'] ) or sql_error ( "db-query",mysql_error() );
?>
		<tr bgcolor="#FFFFDD" >
		<td align="center"valign="top"><?php  if ($arr['events']['timeout']<>'') { echo "<font color=\"#CC0000\">".$arr['events']['timeout']." </font>";}?></td>
		<td  valign="top">&nbsp;&nbsp;<?=$arr['events']['subject'];?> ณ <?=$arr['events']['detail'];?></td>
		<td  valign="top">&nbsp;<?=$arr['user']['category_name'];?></td>
		</tr>
				
<?php 
}
?>
<?php 
}
?>

			</TABLE>