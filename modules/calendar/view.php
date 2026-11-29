<TABLE width="100%" align=center cellSpacing=1 cellPadding=1 border=0>
<?php 
$_GET['id'] = intval($_GET['id']);
//$_GET['dates'] = intval($_GET['dates']);
$datess=$_GET['dates'];
//แสดงปฏิทิน
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['event'] = $db->select_query("SELECT id, date_event, timeout , subject, detail ,post_date, pageview , UNIX_TIMESTAMP(date_event) AS date_event2  FROM ".TB_CALENDAR." WHERE date_event='".$_GET['dates']."' ");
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
<td width="100" align="center"><h5><font color="#FFFFFF">ห้อง</td>
<td width="100" align="center"><h5><font color="#FFFFFF">เวลา</td>
<td  width="300" align="center"><h5><font color="#FFFFFF">รายการประชุม</td>
<td  width="60" align="center"><h5><font color="#FFFFFF">จำนวน</td>
<td  width="150" align="center"><h5><font color="#FFFFFF">ผู้ขอห้อง</td>
</tr>
				<?php 

$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['events'] = $db->select_query("SELECT id, room , date_event, timein , timeout , subject, detail , person ,post_date, pageview , UNIX_TIMESTAMP(date_event) AS date_event2  FROM ".TB_CALENDAR." WHERE date_event ='".$_GET['dates']."' ");
//$arr[event] = $db->fetch($res[event]);
while($arr['events'] = $db->fetch($res['events'])){
$Detail = $arr['events']['detail'];
$id=$arr['events']['id'];
	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['events']['person']."'  ");
	$arr['user'] = $db->fetch($res['user']);
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$q['Pageview'] = "UPDATE ".TB_CALENDAR." SET pageview = pageview+1 WHERE id = '$id' ";
	$sql['Pageview'] = mysql_query ( $q['Pageview'] ) or sql_error ( "db-query",mysql_error() );
?>
		<tr bgcolor="#FFFFDD" >
		<td width="100" align="center"valign="top"><?=$arr['events']['room'];?></td>
		<td width="100" align="center"valign="top"><?=$arr['events']['timein'];?>-<?php  if ($arr['events']['timeout']<>'') { echo "<font color=\"\">".$arr['events']['timeout']." </font>";}?></td>
		<td  width="300" valign="top">&nbsp;&nbsp;-&nbsp;<?=$arr['events']['subject'];?></td>
		<td  width="60" align="center"valign="top">&nbsp;<?=$arr['events']['detail'];?></td>
		<td width="140" valign="top">&nbsp;<?=$arr['user']['category_name'];?></td>
		</tr>
				
<?php 
}
?>
<?php 
}
?>

			</TABLE>