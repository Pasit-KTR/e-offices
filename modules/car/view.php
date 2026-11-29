<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<TABLE width="100%" align=center cellSpacing=1 cellPadding=1 border=0>
	 <?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
$arr['user'] = $db->fetch($res['user']);
?>
<?php 
$_GET['id'] = intval($_GET['id']);
//$_GET['dates'] = intval($_GET['dates']);
$datess=$_GET['dates'];
//แสดงปฏิทิน
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['event'] = $db->select_query("SELECT id, date_event, timeout , subject, work, detail, person ,post_date, pageview , UNIX_TIMESTAMP(date_event) AS date_event2  FROM ".TB_CALENDARCAR." WHERE date_event='".$_GET['dates']."' order by timeout");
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
<td width="100" align="center"><h5><font color="#FFFFFF">เวลา</td>
<td  width="150" align="center"><h5><font color="#FFFFFF">เลขทะเบียนรถ</td>
<td  width="200" align="center"><h5><font color="#FFFFFF">พนักงานขับรถ</td>
<td  width="250" align="center"><h5><font color="#FFFFFF">สถานที่</td>
<td  width="200" align="center"><h5><font color="#FFFFFF">ผู้จองรถ</td>


<?php 
if  (($arr['user']['work']=='13')AND($arr['user']['status']==1)OR($arr['user']['car']=='13')AND($arr['user']['status']==1)){  // ศธจ.============================================ 
?>
		<td bgcolor="#0099CC" width="60" align="center"><font color="#FFFFFF">ลบ</td>
<?php 
}
?>	
</tr>
				<?php 

$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['events'] = $db->select_query("SELECT id, date_event, timeout , tabain,subject, detail , person ,work ,post_date, pageview , UNIX_TIMESTAMP(date_event) AS date_event2  FROM ".TB_CALENDARCAR." WHERE  date_event ='".$_GET['dates']."' ");
//$arr[event] = $db->fetch($res[event]);
while($arr['events'] = $db->fetch($res['events'])){
$Detail = $arr['events']['detail'];
$id=$arr['events']['id'];
	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['events']['person']."'  ");
	$arr['user'] = $db->fetch($res['user']);
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$q['Pageview'] = "UPDATE ".TB_CALENDARCAR." SET pageview = pageview+1 WHERE id = '$id' ";
	$sql['Pageview'] = mysql_query ( $q['Pageview'] ) or sql_error ( "db-query",mysql_error() );
?>
		<tr bgcolor="#FFFFDD" >
		<td  width="50" valign="top">&nbsp;<?php  echo $arr['events']['timeout']; ?></td>
		<td  width="150" valign="top">&nbsp;&nbsp;<?=$arr['events']['tabain'];?></td>
		<td  width="200" valign="top">&nbsp;&nbsp;<?=$arr['events']['work'];?></td>
		<td width="300" valign="top">&nbsp;<?php  echo $arr['events']['detail']; ?></td>
		<td  width="200" valign="top">&nbsp;&nbsp;<?=$arr['events']['person'];?></td>
	 <?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
$arr['user'] = $db->fetch($res['user']);
?>
<?php 
if  (($arr['user']['work']=='13')AND($arr['user']['status']==1)OR($arr['user']['car']=='13')AND($arr['user']['status']==1)){  // ศธจ.============================================ 
?>
<td width="60" align="center"valign="top">
				  <a href="javascript:Confirm('?name=car&file=delevent&id=<?php  echo $arr['events']['id'];?>','คุณมั่นใจในการลบปฏิทินหัวข้อนี้ ?');"><img src="images/admin/trash.gif"  border="0" alt="ลบ" ></a>
</td>
<?php 
}
?>	
		</tr>
				
<?php 
}
?>
<?php 
}
?>

			</TABLE>