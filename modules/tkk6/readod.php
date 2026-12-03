<link href="style_web.css" rel="stylesheet" type="text/css" />
<script language="JavaScript">
function moGetDetailText() {
	if (window.CKEDITOR && CKEDITOR.instances && CKEDITOR.instances.DETAIL) {
		return String(CKEDITOR.instances.DETAIL.getData() || '').replace(/<[^>]*>/g, '').replace(/&nbsp;/gi, ' ').trim();
	}
	var ta = document.getElementById('DETAIL');
	return ta ? String(ta.value || '').trim() : '';
}

function moSyncOdState() {
	var chk1 = document.getElementById('chk1');
	var chk2 = document.getElementById('chk2');
	var chk3 = document.getElementById('chk3');
	var chk4 = document.getElementById('chk4');
	var autoCat = document.getElementById('mo-auto-cat');
	var g3 = document.getElementById('group3');
	var reqNote = document.getElementById('mo-detail-req-note');
	var btn = document.getElementById('btn_save_od');

	var isDirectOwner = (chk1 && chk1.checked) || (chk2 && chk2.checked) || (chk4 && chk4.checked);
	var isSendDirector = !!(chk3 && chk3.checked);

	if (autoCat) {
		autoCat.disabled = !isDirectOwner;
	}
	if (g3) {
		g3.style.display = isSendDirector ? '' : 'none';
		if (!isSendDirector) {
			var radios = g3.querySelectorAll('input[type="radio"][name="CATEGORY"]');
			for (var i = 0; i < radios.length; i++) radios[i].checked = false;
		}
	}

	var isDeny = !!(chk2 && chk2.checked);
	var detailOk = !isDeny || moGetDetailText() !== '';
	if (reqNote) {
		reqNote.style.display = isDeny ? '' : 'none';
	}
	if (btn) {
		btn.disabled = !detailOk;
	}
}

function moPickCommand(el) {
	var ids = ['chk1', 'chk2', 'chk3', 'chk4'];
	for (var i = 0; i < ids.length; i++) {
		var c = document.getElementById(ids[i]);
		if (c && c !== el) c.checked = false;
	}
	moSyncOdState();
}

function checkregis() {
	var chk1 = document.getElementById('chk1');
	var chk2 = document.getElementById('chk2');
	var chk3 = document.getElementById('chk3');
	var chk4 = document.getElementById('chk4');
	if ((!chk1 || !chk1.checked) && (!chk2 || !chk2.checked) && (!chk3 || !chk3.checked) && (!chk4 || !chk4.checked)) {
		alert('กรุณาเช็คเลือก 1 หัวข้อ ');
		return false;
	}
	if (chk3 && chk3.checked) {
		var g3 = document.getElementById('group3');
		if (g3 && !g3.querySelector('input[type="radio"][name="CATEGORY"]:checked')) {
			alert('กรุณาเลือกผู้รับเพื่อเสนอผู้อำนวยการ');
			return false;
		}
	}
	if (chk2 && chk2.checked && moGetDetailText() === '') {
		alert('กรุณากรอกบันทึกความเห็นกรณีไม่อนุญาต');
		var ta = document.getElementById('DETAIL');
		if (ta) ta.focus();
		return false;
	}
	return true;
}

document.addEventListener('DOMContentLoaded', function () {
	var ta = document.getElementById('DETAIL');
	if (ta) {
		ta.addEventListener('input', moSyncOdState);
		ta.addEventListener('change', moSyncOdState);
	}
	if (window.CKEDITOR && CKEDITOR.instances && CKEDITOR.instances.DETAIL) {
		CKEDITOR.instances.DETAIL.on('change', moSyncOdState);
		CKEDITOR.instances.DETAIL.on('key', function () { setTimeout(moSyncOdState, 0); });
	} else if (window.CKEDITOR) {
		CKEDITOR.on('instanceReady', function (ev) {
			if (ev && ev.editor && ev.editor.name === 'DETAIL') {
				ev.editor.on('change', moSyncOdState);
				ev.editor.on('key', function () { setTimeout(moSyncOdState, 0); });
				moSyncOdState();
			}
		});
	}
	moSyncOdState();
});
</script>
	<TABLE cellSpacing=0 cellPadding=0 width=100% height=500  border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
		  <!-- user -->
				<TABLE width="880" align=center cellSpacing=0 cellPadding=0 bgcolor=FFFFFF border=0>
				<TR>
					<TD>
<?php 
if($_GET['op'] == "tkk6_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไข Database Edit
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
	//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk6'] = $db->select_query("SELECT * FROM ".TB_TKK6." WHERE id='".$_GET['id']."' ");
		$arr['tkk6'] = $db->fetch($res['tkk6']);
		$db->closedb ();
		//require("includes/class.resizepic.php");
		//$FILE = $_FILES['FILE'];
		$FILES = $_FILES['filesw'] ?? null;
		if (empty($_POST['CATEGORY']) && in_array((string)($_POST['COMMENT1'] ?? ''), array('อนุญาต', 'ไม่อนุญาต', '11'), true)) {
			$_POST['CATEGORY'] = $arr['tkk6']['cat'] ?? '';
		}
		if (!$_POST['CATEGORY'] ){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
/*		}
		if ((( $FILE['type']!="image/gif" ) AND ($FILE['type']!="image/jpg") AND ($FILE['type']!="image/jpeg") AND ($FILE['type']!="image/pjpeg")) AND $FILE['size']){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณาใช้ไฟล์นามสกุล jpg เท่านั้น')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}else{
			@copy ($FILE['tmp_name'] , "tkk6icon/".$arr[tkk6][post_date].".jpg" );
			$original_image = "tkk6icon/".$arr[tkk6][post_date].".jpg" ;
			$desired_width = _Itkk6_W ;
			$desired_height = _Itkk6_H ;
			$image = new hft_image($original_image);
			$image->resize($desired_width, $desired_height, '0');
			$image->output_resized("tkk6icon/".$arr[tkk6][post_date].".jpg", "JPG");
*/		}

		if ($FILES['tmp_name'] != '' )
{
			   unlink($arr['tkk6']['full_text'] ,"tkk6/".$arr['tkk6']['full_text']);
                if ( $upload=copy( $FILES['tmp_name'], "tkk6/".TIMESTAMP."_$FILES[name]")) {
                }else{
                        print "<center><font color='red'>เกิดความผิดพลาด ไม่สามารถ UpLoad ไฟล์ $FILES[name] ได้</font></center><br>";
                }

		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK6,array(
			"category"=>"$_POST[CATEGORY]",
			"comment1"=>"".htmlspecialchars($_POST['COMMENT1'])."",
			"namecom"=>"".htmlspecialchars($_POST['NAMECOM'])."",
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();

} else {
		//ทำการแก้ไขข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK6,array(
			"category"=>"$_POST[CATEGORY]",
			"comment1"=>"".htmlspecialchars($_POST['COMMENT1'])."",
			"namecom"=>"".htmlspecialchars($_POST['NAMECOM'])."",
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();
}
$_GET['id'] = intval($_GET['id']);
//ทำการเพิ่มข้อมูลลงดาต้าเบส
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$db->add_db(TB_TKK6_COMMENT,array(
	"tkk6_id"=>"$_GET[id]",
	"detail"=>"".($_POST['DETAIL'])."",
	"work"=>"$_POST[WORK]",
	"comment1"=>"$_POST[COMMENT1]",
    "laysen1"=>"".htmlspecialchars($_POST['LAYSEN1'])."",
	"post_date"=>"".TIMESTAMP.""
));
$db->closedb ();
		
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการผ่านหนังสือ เรียบร้อยแล้ว</B></FONT><BR><BR>";
	$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=tkk6&op=tkk6_read&category=".$arr['user']['id']."\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk6_edit"){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if(CheckLevelUser($_SESSION['user_user'], $_GET['op'])){
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk6'] = $db->select_query("SELECT * FROM ".TB_TKK6." WHERE id='".$_GET['id']."' ");
		$arr['tkk6'] = $db->fetch($res['tkk6']);
		$db->closedb ();

		//อ่านค่าจากไฟล์ Text เพื่อแก้ไข
		$Filetkk6Topic = "tkk6data/".$arr['tkk6']['post_date'].".txt";
		$file_open = @fopen($Filetkk6Topic, "r");
		$TextContent = (is_resource($file_open) && ($__sz = (int)@filesize($Filetkk6Topic)) > 0 ? @fread($file_open, $__sz) : "");
		if (is_resource($file_open)) @fclose($file_open);
		$TextContent = stripslashes($TextContent);
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['yearla'] = $db->select_query("SELECT * FROM ".TB_YEARLA_CAT." ORDER BY id ");
		$arr['yearla'] = $db->fetch($res['yearla']);	
		?>

<FORM NAME="myform" METHOD=POST ACTION="?name=tkk6&file=readod&op=tkk6_edit&action=edit&id=<?=$_GET['id'];?>" enctype="multipart/form-data" onSubmit="return checkregis()">
<FORM NAME="form2" METHOD=POST ACTION="?name=tkk6&file=comment&id=<?=$_GET['id'];?>">
<?php 
$_GET['id'] = intval($_GET['id']);
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['tkk6'] = $db->select_query("SELECT * FROM ".TB_TKK6." WHERE id='$_GET[id]' ");
$arr['tkk6'] = $db->fetch($res['tkk6']);
$db->closedb ();
if(!$arr['tkk6']['id']){
	echo "<BR><BR><BR><BR><CENTER><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\" ><BR><BR><B>ไม่มีเรื่อง</B></CENTER><BR><BR><BR><BR>";
}else{
	$Filetkk6Topic = "tkk6data/".$arr['tkk6']['post_date'].".txt";
	$file_open = @fopen($Filetkk6Topic, "r");
	$content = (is_resource($file_open) && ($__sz = (int)@filesize($Filetkk6Topic)) > 0 ? @fread($file_open, $__sz) : "");
	$Detail = stripslashes(FixQuotes($content));
	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$q['Pageview'] = "UPDATE ".TB_TKK6." SET pageview = pageview+1 WHERE id = '".$_GET['id']."' ";
	$sql['Pageview'] = mysql_query ( $q['Pageview'] ) or sql_error ( "db-query",mysql_error() );

	$db->closedb ();
?>

	<table width="850" border="0" cellspacing="0" cellpadding="0">
  <tr> 
   <td width="850"align="right">
   <BR><B>ที่ &nbsp;&nbsp;<?php echo thainumDigit($arr['tkk6']['address']);?></B>
   </td>
   </tr>
   <tr>
   <td>

&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<B>วันที่&nbsp;&nbsp;<?php echo thainumDigit("".thai_date_fullmonth(strtotime($arr['tkk6']['date']))."" );?>
	<BR>
 <B>เรื่อง&nbsp;&nbsp;<?=$arr['tkk6']['topic'];?></B>
	<BR>
 <B>เรียน&nbsp;&nbsp;ผู้อำนวยการ<?=WEB_TITLE;?></B>
<BR>
 &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<B>ข้าพเจ้า&nbsp;&nbsp;<?=$arr['tkk6']['name'];?></B>  <B>ตำแหน่ง&nbsp;&nbsp;<?=$arr['tkk6']['position'];?> <?=$arr['tkk6']['kom'];?></B>  <B>สังกัด <?=WEB_TITLE;?></B>
 <B>ขอลา&nbsp;&nbsp;<?=$arr['tkk6']['la'];?> 
&nbsp;&nbsp;  <B>เนื่องจาก&nbsp;&nbsp;<?=$arr['tkk6']['reason'];?></B> <B>ตั้งแต่วันที่&nbsp;&nbsp;<?php echo thainumDigit ("".thai_date_fullmonth(strtotime($arr['tkk6']['date1']))."" );?></B>    <B>ถึงวันที่&nbsp;&nbsp;<?php echo thainumDigit ("".thai_date_fullmonth(strtotime($arr['tkk6']['date2']))."" );?></B> <B>มีกำหนด&nbsp;&nbsp;<?php echo thainumDigit($arr['tkk6']['numpoi']);?>&nbsp;&nbsp; วัน</B>
<?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk6']['cat']."'  ");
		$arr['user'] = $db->fetch($res['user']);

//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['yearla'] = $db->select_query("SELECT * FROM ".TB_YEARLA_CAT." ORDER BY id ");
		$arr['yearla'] = $db->fetch($res['yearla']);	
?>
<?php
$_GET['id'] = intval($_GET['id']);
// Make a MySQL Connection
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = "SELECT numpoi SUM(numpoi) FROM web_tkk6  WHERE  cat='".$arr['user']['id']."'and yearla='".$arr['yearla']['name']."'  "; 
$sql1="select sum(numpoi) as tt1 from web_tkk6 where   cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' and la='".$arr['tkk6']['la']."'  and id<'$_GET[id]' ";
			$dbquery1 = mysql_query($sql1);
			$result1 = mysql_fetch_array($dbquery1);
			$poi=$result1['tt1'];
$sql2="select numpoi as tt2 , la='ป่วย' from web_tkk6 where   cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' and la='".$arr['tkk6']['la']."'  and id='$_GET[id]'   ";
			$dbquery2 = mysql_query($sql2);
			$num_rows2 = mysql_num_rows($dbquery2);
			$result2 = mysql_fetch_array($dbquery2);
			$poi1=$result2['tt2'];
?>
<?php 
 if($poi==0){ 	  

?>
<B>ข้าพเจ้าลา <?=$arr['tkk6']['la'];?> 
<B>ครั้งสุดท้ายตั้งแต่วันที่  -  เดือน  -  พ.ศ.  -  ถึงวันที่  -  เดือน  -  พ.ศ.  -  จำนวน  -  วัน
<?php  }echo ""?>
<?php 
 if($poi1 > '0'){ 	  

?>
<?php 
$_GET['id'] = intval($_GET['id']);
	//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk6'] = $db->select_query("SELECT * FROM ".TB_TKK6." WHERE id='".$_GET['id']."' ");
		$arr['tkk6'] = $db->fetch($res['tkk6']);
		$db->closedb ();
	//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE level>1 and  id='".$arr['tkk6']['cat']."' ");
		while($arr['user'] = $db->fetch($res['user'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk6'] = $db->select_query("SELECT * FROM ".TB_TKK6." WHERE cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' and la='".$arr['tkk6']['la']."' and id<'$_GET[id]'  ORDER BY id DESC LIMIT 1 ");
	$count=0;
	while($arr['tkk6'] = $db->fetch($res['tkk6'])){
		
?>
<?php 
 if($arr['tkk6']['numpoi']){ 	  
?>
<B>ข้าพเจ้าลา <?=$arr['tkk6']['la'];?> 
<B>ครั้งสุดท้ายตั้งแต่วันที่

&nbsp;<?php echo thainumDigit(("".thai_date_fullmonth(strtotime($arr['tkk6']['date1']))."" ));?> </B>
<?php  } else {echo "-"; }?>
&nbsp;ถึงวันที่
<?php 
 if($arr['tkk6']['numpoi']){ 	  
?>
&nbsp;<?php echo thainumDigit(("".thai_date_fullmonth(strtotime($arr['tkk6']['date2']))."" ));?> 
<?php  } else { echo "-";}?>
<B>&nbsp;มีกำหนด
<?php 
 if($arr['tkk6']['numpoi']){ 	  
?>
&nbsp;<?php echo thainumDigit($arr['tkk6']['numpoi']);?></B> 
<?php  } else { echo "-";}?>
&nbsp;วัน
<?php 
 } } 
?>
<?php  }echo ""?>

<?php 
//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk6'] = $db->select_query("SELECT * FROM ".TB_TKK6." WHERE id='".$_GET['id']."' ");
		$arr['tkk6'] = $db->fetch($res['tkk6']);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk6']['cat']."'  ");
		$arr['user'] = $db->fetch($res['user']);
		$db->closedb ();
?>
<BR>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<B>ในระหว่างลาติดต่อข้าพเจ้าได้ที่&nbsp;&nbsp;<?php echo thainumDigit($arr['tkk6']['satanti']);?></B> &nbsp;&nbsp;โทรศัพท์&nbsp;&nbsp;<?php echo thainumDigit($arr['tkk6']['tel']);?></B>   
<tr><td align="center"><BR><B>ขอแสดงความนับถือ</B>
</td>
  </tr>


<tr>
<td align="center">
<IMG SRC="laysen/<?=$arr['tkk6']['cat'];?>.jpg">
	<BR>
	(<?=$arr['tkk6']['name'];?>)
	<BR>
	<?=$arr['user']['posit'];?>
<?php 
		if  (($arr['user']['level']=='3') OR ($arr['user']['level']=='6')){  
?>
<?=$arr['user']['school'];?>
<?php }?>
</td>
  </tr>
<tr>
<td>

<?php 
					 if($arr['tkk6']['full_text']){ 	  
?>
<br><FONT COLOR="#990000">เอกสารแนบ</FONT></B> [<a href="data/tkk6/<?=$arr['tkk6']['full_text'];?>" target="_blank"><b>ไฟล์ที่ 1</b></A>]  
		<BR>  
		  <?php  } else {echo "";}?>
</td>
  </tr>
<tr>
<td align="center">
<BR>
<?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk6']['cat']."'  ");
		$arr['user'] = $db->fetch($res['user']);
//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['yearla'] = $db->select_query("SELECT * FROM ".TB_YEARLA_CAT." ORDER BY id ");
		$arr['yearla'] = $db->fetch($res['yearla']);	
?>
<?php
$_GET['id'] = intval($_GET['id']);
// Make a MySQL Connection
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = "SELECT numpoi SUM(numpoi) FROM web_tkk6  WHERE  cat='".$arr['user']['id']."'and yearla='".$arr['yearla']['name']."'  "; 
$sql1="select sum(numpoi) as tt1 from web_tkk6 where   cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."'  and la='ป่วย' and id<'$_GET[id]' ";
			$dbquery1 = mysql_query($sql1);
			$result1 = mysql_fetch_array($dbquery1);
			$poi=$result1['tt1'];

$sql2="select numpoi as tt2 , la='ป่วย' from web_tkk6 where   cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' and la='ป่วย' and id='$_GET[id]'   ";
			$dbquery2 = mysql_query($sql2);
			$num_rows2 = mysql_num_rows($dbquery2);
			$result2 = mysql_fetch_array($dbquery2);
			$poi1=$result2['tt2'];


?>

<?php
// Make a MySQL Connection
$_GET['id'] = intval($_GET['id']);
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = "SELECT numpoi SUM(numpoi SUM(numpoi)  FROM web_tkk6  WHERE  cat='".$arr['user']['id']."'and yearla='".$arr['yearla']['name']."'  and la='กิจส่วนตัว'  "; 
$sql3="select sum(numpoi) as tt3 from web_tkk6 where   cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' and la='กิจส่วนตัว' and id<'$_GET[id]'  ";
			$dbquery3 = mysql_query($sql3);
			$result3= mysql_fetch_array($dbquery3);
			$kit=$result3['tt3'];

$sql4="select numpoi as tt4 from web_tkk6 where  cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' and la='กิจส่วนตัว' and id='$_GET[id]' ";
			$dbquery4 = mysql_query($sql4);
			$result4= mysql_fetch_array($dbquery4);
			$kit1=$result4['tt4'];


?>

<?php
$_GET['id'] = intval($_GET['id']);
// Make a MySQL Connection
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = "SELECT numpoi SUM(numpoi SUM(numpoi) FROM web_tkk6  WHERE  cat='".$arr['user']['id']."'and yearla='".$arr['yearla']['name']."' and la='คลอดบุตร' and id<'$_GET[id]' "; 
$sql5="select sum(numpoi) as tt5 from web_tkk6 where   cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."'and la='คลอดบุตร' and id<'$_GET[id]'  ";
			$dbquery5 = mysql_query($sql5);
			$result5= mysql_fetch_array($dbquery5);
			$klod=$result5['tt5'];
$sql6="select numpoi as tt6 from web_tkk6 where  cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' and la='คลอดบุตร'and id='$_GET[id]' ";
			$dbquery6 = mysql_query($sql6);
			$result6= mysql_fetch_array($dbquery6);
			$laklod=$result6['tt6'];
?>

<table cellspacing="1" cellpadding="1" align="center"width="850" border="0">
  <tr>
    <td valign="top">	
	<table cellspacing="1" cellpadding="1" align="center"width="400" border="0">
  <tbody>สถิติการลาในปีงบประมาณนี้
<BR>
     <tr bgcolor="#66FFFF" > 
      <td align="center"><B>ประเภทการลา</B></td>
      <td align="center"><B>ลามาแล้ว<br>(วันทำการ)</B></td>
      <td align="center"><B>ลาครั้งนี้ <br>(วันทำการ)</B></td>
      <td height="25"><B>รวมเป็น<br>(วันทำการ)</B></td>
    </tr>

    <tr bgcolor="#FFFFCC">
      <td align="left"><B>ลาป่วย</B></td>
		<td align="center"><b><?php $a=$poi; echo thainumDigit("" .round((float)$a,1));?></b></td>
      <td align="center"><B><?php $a=$poi1; echo thainumDigit("" .round((float)$a,1));?></B>
	  </td><td align="center"> <B><?php $a=(float)$poi+(float)$poi1;echo thainumDigit("" .round((float)$a,1))?></B></td>
    </tr>
    <tr bgcolor="#CCFFCC"> 
     <td align="left"><B>ลากิจส่วนตัว</B></td>
		<td align="center"><b><?php $a=$kit; echo  thainumDigit("" .round((float)$a,1));?></b></td>
      <td align="center"><B><?php $a=$kit1; echo thainumDigit("" .round((float)$a,1));?></B>
	  </td><td align="center"> <B><?php $a=(float)$kit+(float)$kit1;echo thainumDigit("" .round((float)$a,1))?></B></td>

    </tr>
    <tr bgcolor="#CCFF99"> 
      <td align="left"><B>ลาคลอดบุตร</B></td>
	<td align="center"><b><?php $a=$klod; echo thainumDigit ("" .round((float)$a,1));?></b></td>   
	<td align="center"><B><?php $a=$laklod; echo thainumDigit ("" .round((float)$a,1));?></B></td>
	<td align="center"><B><?php $a=(float)$klod+(float)$laklod; echo thainumDigit ("" .round((float)$a,1));?></B></td>
    </tr>
</table>
<?php 
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk6']['laysen2']."'  ");
		$arr['user'] = $db->fetch($res['user']);
?>
<table width="400" border="0" bordercolor="#000000">
  <tr> 
    <td height="5"></td>
    <td width="271" rowspan="2" align="center">
	<IMG SRC="laysen/<?=($arr['tkk6']['laysen2']);?>.jpg">
		<BR>
	(<?=$arr['user']['category_name'];?>)
	<BR>
	<?=$arr['user']['posit'];?>
	</td>
    <td height="5"></td>
  </tr>
  <tr> 
    <td width="80" align="right" valign="top">ลงชื่อ</td>
    <td width="100" height="25" align="left" valign="top">ผู้ตรวจสอบ</td>
  </tr>
</table>
</td>
    <td valign="top">
	<TABLE cellSpacing=0 cellPadding=0 width=400 border=0 align="center" >
<TR>
	<TD align="left">
				<B><u>ความเห็นผู้บังคับบัญชา</u></B>
				</TD>
			</TR>
<?php 
if($arr['tkk6']['enable_comment']){
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);

	
	//Check Comment
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['comment'] = $db->select_query("SELECT * FROM ".TB_TKK6_COMMENT." WHERE tkk6_id='".$arr['tkk6']['id']."' ORDER BY id ");
	$count=0;
	while($arr['comment'] = $db->fetch($res['comment'])){
	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['comment']['laysen1']."'  ");
	$arr['user'] = $db->fetch($res['user']);
	$__cmt_actor = mo_comment_actor_info('web_tkk6_comment', $arr['comment'], $arr['user']);
		$count  ++;
?>		
			
			<TR>
				<TD align="center">
				<B><?=($arr['comment']['detail']);?></B>
				</TD>
			</TR>
			<TR>
			<TD align="center">
			<B><?=($__cmt_actor['name']);?></B>
				<BR>
			<B><?php echo thainumDigit(ThaiTimeConvert($arr['comment']['post_date'],'1',''));?></B>
			</TD>
			</TR>
			
<?php 
}
?>
			</TABLE>
<?php 
	}
	$db->closedb ();
?>
		<!-- Enable Comment -->
<?php  } ?>
 <table align="center" width="450" border="0" cellpadding="0" cellspacing="0" >
    <tr> 
<td  valign="top" align="left"><strong> 
	<font color="#FF0000" ><b>คำสั่ง</b></font><hr>
	<table width="450" border="0" cellspacing="0" cellpadding="0" bgcolor=6699CC>
                        <tr>
                          <td valign="top">
   <INPUT TYPE="checkbox" NAME="COMMENT1" id="chk1" VALUE="อนุญาต" onclick="moPickCommand(this)" />
   <b> อนุญาต </b> 
<INPUT TYPE="checkbox" NAME="COMMENT1" id="chk2" VALUE="ไม่อนุญาต" onclick="moPickCommand(this)" />
<b>ไม่อนุญาต </b>
<?php 
 if($arr['user']['tel']==3){ 	  
?>
&nbsp;&nbsp;<input type="checkbox" NAME="COMMENT1" id="chk3" VALUE="9"  onclick="moPickCommand(this)" /><b>เสนอผู้อำนวยการ</b>
&nbsp;&nbsp;<input type="checkbox" NAME="COMMENT1" id="chk4" VALUE="11"  onclick="moPickCommand(this)" /><b>ขอพบ</b></font>
 <?php  } else {echo ""; }?>
<?php 
 if($arr['user']['tel']==1){ 	  
?>
&nbsp;&nbsp;<input type="checkbox" NAME="COMMENT1" id="chk4" VALUE="11"  onclick="moPickCommand(this)" /><b>ขอพบ</b></font>
 <?php  } else {echo ""; }?>
<input type="hidden" id="mo-auto-cat" name="CATEGORY" value="<?=intval($arr['tkk6']['cat'] ?? 0);?>" disabled>
<div id="group3" style="display:none;">
<table width="450" border="0" bgcolor=6699CC cellspacing="3" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE tel='1' OR tel='2' ");
while ($arr['user'] = $db->fetch($res['user'])){
?>
<td align="left"width="100%"  align="rigth"valign="top">
<input type="radio" name="CATEGORY" value="<?=$arr['user']['id'];?>"> <?=$arr['user']['category_name'];?>
<?php 
$count++;

if (($count%1) == 0) { echo "<TR><TD colspan=3 height=\"1\" class=\"dotline\"></TD></TR>"; $count=0; 
} else{
	echo "</TD>";
} 
}
$db->closedb ();
?>
</td></tr>
  </table>
</div>						
						</td>
                        </tr>
                      </table>
  </td></tr>
	  <tr> 
      <td colspan="4"><div align="center">ความคิดเห็น <span id="mo-detail-req-note" style="display:none;color:#dc2626;font-weight:bold;">* (บังคับกรอกกรณีไม่อนุญาต)</span><BR>
<textarea cols="60" id="DETAIL" rows="3" class="ckeditor"  name="DETAIL" ></textarea>

<?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
?>

<?php 
					 if($arr['user']['work']==2){ 	  
?>
	<INPUT TYPE="hidden" NAME="LAYSEN1" VALUE="<?=$arr['user']['id'];?>" readonly style=\"color: #FF0000">	
	<INPUT TYPE="hidden" NAME="WORK" VALUE="3" readonly style=\"color: #FF0000">
<?php }?>
<?php 
					 if($arr['user']['odpr']=='D2'){ 	  
?>
	<INPUT TYPE="hidden" NAME="LAYSEN1" VALUE="<?=$arr['user']['id'];?>" readonly style=\"color: #FF0000">	
	<INPUT TYPE="hidden" NAME="WORK" VALUE="2" readonly style=\"color: #FF0000">
<?php }?>
<?php 
					 if(($arr['user']['work']==3)AND($arr['user']['odpr']!='D2')){ 	  
?>
	<INPUT TYPE="hidden" NAME="LAYSEN1" VALUE="<?=$arr['user']['id'];?>" readonly style=\"color: #FF0000">	
	<INPUT TYPE="hidden" NAME="WORK" VALUE="1" readonly style=\"color: #FF0000">
<?php }?>
	<INPUT TYPE="hidden" NAME="NAMECOM" VALUE="<?=$arr['user']['category_name'];?>" readonly style=\"color: #FF0000">
	<INPUT TYPE="submit" id="btn_save_od" value=" บันทึกเอกสาร" name="submit">
	</div></td>
    </tr>
  </table>

</td>
  </tr>
</table>
					</TD>
				</TR>				
			</TABLE>

</FORM>
<?php 
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk6_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevel($_SESSION['user_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['tkk6'] = $db->select_query("SELECT * FROM ".TB_TKK6." WHERE id='".$value."' ");
			$arr['tkk6'] = $db->fetch($res['tkk6']);
			$db->del(TB_TKK6," id='".$value."' "); 

			@unlink("tkk6data/".$arr['tkk6']['post_date'].".txt");
			@unlink("tkk6icon/".$arr['tkk6']['post_date'].".jpg");
			@unlink("tkk6/".$arr['tkk6']['full_text']);
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=user&file=tkk6\"><B>กลับหน้า จัดการ</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk6_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLevel($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$db->del(TB_TKK6," id='".$_GET[id]."' ");
			$res['tkk6'] = $db->select_query("SELECT * FROM ".TB_TKK6." WHERE id='".$_GET['id']."' ");
			$arr['tkk6'] = $db->fetch($res['tkk6']);
			$db->del(TB_TKK6," id='".$_GET['id']."' "); 

			@unlink("tkk6data/".$arr['tkk6']['post_date'].".txt");
			@unlink("tkk6icon/".$arr['tkk6']['post_date'].".jpg");
			@unlink("tkk6/".$arr['tkk6']['full_text']);
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=tkk6\"><B>กลับหน้า จัดการขุมความรู้</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
?>
				
		  </TD>
        </TR>
      </TBODY>
    </TABLE>