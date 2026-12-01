
<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<link href="style_web.css" rel="stylesheet" type="text/css" />
<script language="JavaScript">
function moGetDetailText() {
	if (window.CKEDITOR && CKEDITOR.instances && CKEDITOR.instances.DETAIL) {
		return String(CKEDITOR.instances.DETAIL.getData() || '').replace(/<[^>]*>/g, '').replace(/&nbsp;/gi, ' ').trim();
	}
	var ta = document.getElementById('DETAIL');
	return ta ? String(ta.value || '').trim() : '';
}

function moSyncOdRestState() {
	var chk1 = document.getElementById('chk1');
	var chk2 = document.getElementById('chk2');
	var chk3 = document.getElementById('chk3');
	var chk4 = document.getElementById('chk4');
	var autoCat = document.getElementById('mo-auto-cat');
	var g3 = document.getElementById('group3');
	var reqNote = document.getElementById('mo-detail-req-note');
	var btn = document.getElementById('btn_save_odrest');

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
	moSyncOdRestState();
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
		ta.addEventListener('input', moSyncOdRestState);
		ta.addEventListener('change', moSyncOdRestState);
	}
	if (window.CKEDITOR && CKEDITOR.instances && CKEDITOR.instances.DETAIL) {
		CKEDITOR.instances.DETAIL.on('change', moSyncOdRestState);
		CKEDITOR.instances.DETAIL.on('key', function () { setTimeout(moSyncOdRestState, 0); });
	} else if (window.CKEDITOR) {
		CKEDITOR.on('instanceReady', function (ev) {
			if (ev && ev.editor && ev.editor.name === 'DETAIL') {
				ev.editor.on('change', moSyncOdRestState);
				ev.editor.on('key', function () { setTimeout(moSyncOdRestState, 0); });
				moSyncOdRestState();
			}
		});
	}
	moSyncOdRestState();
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
		
		$comm1 = trim((string)($_POST['COMMENT1'] ?? ''));
		$post_cat = trim((string)($_POST['CATEGORY'] ?? ''));
		if ($post_cat === '' && ($comm1 === 'อนุญาต' || $comm1 === 'ไม่อนุญาต' || $comm1 === '12')) {
			$post_cat = (string)($arr['tkk6']['cat'] ?? '');
		}
		if ($post_cat === ''){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}
		if ($comm1 === 'ไม่อนุญาต' && trim(strip_tags((string)($_POST['DETAIL'] ?? ''))) === '') {
			echo "<script language='javascript'>alert('กรุณากรอกบันทึกความเห็นกรณีไม่อนุญาต');history.back();</script>";
			exit();
		}

		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK6,array(
			"category"=>$post_cat,
			"comment1"=>"$_POST[COMMENT1]",
			"namecom"=>"$_POST[NAMECOM]",
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();

} else {
		//ทำการแก้ไขข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK6,array(
			"category"=>"$_POST[CATEGORY]",
			"comment1"=>"$_POST[COMMENT1]",
			"namecom"=>"$_POST[NAMECOM]",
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
    "laysen1"=>"$_POST[LAYSEN1]",
	"post_date"=>"".TIMESTAMP.""
));
$db->closedb ();
		
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการผ่านหนังสือ เรียบร้อยแล้ว</B></FONT><BR><BR>";
	$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=tkk6&op=tkk6_read&category=".$arr['user']['id']."\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";

	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk6_edit"){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if(CheckLevelUser($_SESSION['user_user'], $_GET['op'])){
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk6'] = $db->select_query("SELECT * FROM ".TB_TKK6." WHERE id='".$_GET['id']."' ");
		$arr['tkk6'] = $db->fetch($res['tkk6']);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk6']['cat']."'  ");
		$arr['user'] = $db->fetch($res['user']);
		$db->closedb ();

		//อ่านค่าจากไฟล์ Text เพื่อแก้ไข
		$Filetkk6Topic = "tkk6data/".$arr['tkk6']['post_date'].".txt";
		$file_open = @fopen($Filetkk6Topic, "r");
		$TextContent = (is_resource($file_open) && ($__sz = (int)@filesize($Filetkk6Topic)) > 0 ? @fread($file_open, $__sz) : "");
		if (is_resource($file_open)) @fclose($file_open);
		$TextContent = stripslashes($TextContent);
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['yearla'] = $db->select_query("SELECT * FROM ".TB_YEARLA_CAT." ORDER BY id ");
		$arr['yearla'] = $db->fetch($res['yearla']);		
		?>

<FORM NAME="myform" METHOD=POST ACTION="?name=tkk6&file=readodrest&op=tkk6_edit&action=edit&id=<?=$_GET['id'];?>" enctype="multipart/form-data" onSubmit="return checkregis()">
<FORM NAME="form2" METHOD=POST ACTION="?name=tkk6&file=comment&id=<?=$_GET['id'];?>">
<?php 
$_GET['id'] = intval($_GET['id']);
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['tkk6'] = $db->select_query("SELECT * FROM ".TB_TKK6." WHERE id='$_GET[id]' ");
$arr['tkk6'] = $db->fetch($res['tkk6']);
$res['category'] = $db->select_query("SELECT * FROM ".TB_TKK6_CAT." WHERE cat='".$arr['tkk6']['cat']."' and yearla='".$arr['yearla']['name']."' ");
	$arr['category'] = $db->fetch($res['category']);
$db->closedb ();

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
 &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<B>ข้าพเจ้า&nbsp;&nbsp;<?=$arr['tkk6']['name'];?></B>  <B>ตำแหน่ง&nbsp;&nbsp;<?=$arr['tkk6']['position'];?> <?=$arr['tkk6']['kom'];?> สังกัด <?=WEB_TITLE;?>&nbsp;&nbsp;มีวันลาพักผ่อนสะสม&nbsp;&nbsp;<?php echo thainumDigit($arr['category']['cumulative']);?>&nbsp;&nbsp;วันทำการ&nbsp;&nbsp;มีสิทธิลาพักผ่อนประจำปีนี้&nbsp;&nbsp;<?php echo thainumDigit($arr['category']['claim']);?>&nbsp;&nbsp;วันทำการ&nbsp;&nbsp;รวมเป็น&nbsp;&nbsp;<?php echo thainumDigit(((float)$arr['category']['cumulative']+(float)$arr['category']['claim']));?>&nbsp;&nbsp;วันทำการ&nbsp;&nbsp;ขอลา<?=$arr['tkk6']['la'];?> &nbsp;&nbsp;ตั้งแต่วันที่&nbsp;&nbsp;<?php echo thainumDigit("".thai_date_fullmonth(strtotime($arr['tkk6']['date1']))."" );?>ถึงวันที่&nbsp;&nbsp;<?php echo thainumDigit("".thai_date_fullmonth(strtotime($arr['tkk6']['date2']))."" );?>  มีกำหนด&nbsp;&nbsp;<?php echo thainumDigit($arr['tkk6']['numpoi']);?>&nbsp;&nbsp; วัน
&nbsp;&nbsp;&nbsp;ในระหว่างลาติดต่อข้าพเจ้าได้ที่&nbsp;&nbsp;<?php echo thainumDigit($arr['tkk6']['satanti']);?></B> &nbsp;&nbsp;โทรศัพท์&nbsp;&nbsp;<?php echo thainumDigit($arr['tkk6']['tel']);?></B> 
<tr><td align="center"><BR><B>ขอแสดงความนับถือ</B>
</td>
  </tr>
<tr>
<td align="center">
<IMG SRC="laysen/<?=($arr['tkk6']['cat']);?>.jpg">
	<BR>
	(<?=$arr['tkk6']['name'];?>)
	<BR>
	<?=$arr['user']['posit'];?>
<?php 
		if  (($arr['user']['work']=='2') OR ($arr['user']['work']=='3')){  
?>
<?=$arr['user']['school'];?>
<?php }?>
</td>
  </tr>
<tr>
<td>
<br>
<?php 
					 if($arr['tkk6']['full_text']){ 	  
?>
<FONT COLOR="#990000">เอกสารแนบ</FONT></B> [<a href="tkk6/<?=$arr['tkk6']['post_date'];?><?=$arr['tkk6']['full_text'];?>" target="_blank"><b>ไฟล์ที่ 1</b></A>]  
		  <?php  } else {
		 echo "";
	 }?>
</td>
  </tr>
<tr>
<td align="center">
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
$sql7="select sum(numpoi) as tt7 from web_tkk6 where   cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."'  and la='".$arr['tkk6']['la']."' and id<'$_GET[id]' ";
			$dbquery7= mysql_query($sql7);
			$result7 = mysql_fetch_array($dbquery7);
			$rest=$result7['tt7'];

$sql8="select numpoi as tt8 from web_tkk6 where   cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' and la='".$arr['tkk6']['la']."' and id='$_GET[id]'   ";
			$dbquery8 = mysql_query($sql8);
			$num_rows8 = mysql_num_rows($dbquery8);
			$result8 = mysql_fetch_array($dbquery8);
			$rest1=$result8['tt8'];


?>
<table width="850" align="center"  border="0">
  <tr>
    <td width="400"  align="center" valign="top" > 
	<table cellspacing="0" cellpadding="0" align="left"width="400" align="center"  border="0" >
  <tr>
    <td width="400"  align="center" valign="top" > 
	<table cellspacing="0" cellpadding="0" align="left"width="400" border="1" >
  <tbody>		สถิติการลาในปีงบประมาณนี้
<BR>
    <tr> 
      <td align="center"><B>ประเภทการลา</B></td>
      <td align="center"><B>ลามาแล้ว<BR>วันทำการ</B></td>
      <td align="center"><B>ลาครั้งนี้<BR>วันทำการ</B></td>
      <td align="center"height="25"><B>รวมเป็น<BR>วันทำการ</B></td>
    </tr>
    <tr>
      <td align="left"><B>ลาพักผ่อน</B></td>
   <td align="center"><b><?php $a=$rest; echo thainumDigit("" .round((float)$a,1));?></b></td>
      <td align="center"><B><?php $a=$rest1; echo thainumDigit("" .round((float)$a,1));?></B>
	  </td><td align="center"> <B><?php $a=(float)$rest+(float)$rest1;echo thainumDigit("" .round((float)$a,1))?></B></td>
    </tr>
</table>
  </td>
    </tr>
	<tr>
	<td>
	<table cellspacing="0" cellpadding="0" align="left"width="400" border="0" >
<BR>
<?php 
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk6']['laysen2']."'  ");
		$arr['user'] = $db->fetch($res['user']);
?>
    <tr>
	<td colspan="4"  align="center"Valign="top">ลงชื่อ &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<IMG SRC="laysen/<?=($arr['tkk6']['laysen2']);?>.jpg"align="top">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;ผู้ตรวจสอบ
		<BR>
	(<?=$arr['user']['category_name'];?>)
	<BR>
	<?=$arr['user']['posit'];?>
	  </td>
    </tr>
</table>
 </td>
    </tr>
	<tr>
	<td>
 <?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);


$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk6']['reason']."'  ");
	$arr['user'] = $db->fetch($res['user']);
?>
<?php 
 if($arr['user']['work']>2){ 	  
?>
	  <u>หมายเหตุ</u> ในการลาพักผ่อนครั้งนี้ข้าพเจ้าได้มอบหมาย<BR>งานในหน้าที่ให้&nbsp;<?php  echo $arr['user']['category_name'];?>&nbsp;ปฏิบัติหน้าที่แทน

	  <div align=center>
	  <BR>
	  ลงชื่อ&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<IMG SRC="laysen/<?=($arr['tkk6']['cat']);?>.jpg">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;ผู้มอบ
	  	<BR>
	(<?=$arr['tkk6']['name'];?>)
	<BR>
 <?=$arr['tkk6']['position'];?>
		<?php 
			if  (($arr['user']['level']=='5')OR($arr['user']['level']=='6')){  
		?>
		<?=$arr['user']['school'];?>
		<?php }?>
	  <BR> 
	  ลงชื่อ&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<IMG SRC="laysen/<?=($arr['tkk6']['reason']);?>.jpg">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;ผู้รับมอบ
	  	<BR>
		(<?=$arr['user']['category_name'];?>)
		<BR>
		<?=$arr['user']['posit'];?>
		<?php 
			if  (($arr['user']['level']=='5')OR($arr['user']['level']=='6')){  
		?>
		<?=$arr['user']['school'];?>
		<?php }?>
		<?php }?>
 </td>
    </tr>
</table>
</td>
    <td width="100%" align="center" valign="top" >
<TABLE cellSpacing=0 cellPadding=0 width=450 border=0 align="center" >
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
				<B>
		<?php 
			if  ($arr['comment']['detail']){  
		?>
				<?=($arr['comment']['detail']);?>
		<BR>
		<?php }?>
		<?php 
			if  ($arr['comment']['comment1']){  
		?>
				<?=($arr['comment']['comment1']);?>
		<BR>
		<?php }?>
		<?=($__cmt_actor['name']);?>
		<BR>
				<?php echo thainumDigit(ThaiTimeConvert($arr['comment']['post_date'],'1',''));?>
				</B>
				</TD>
			</TR>
			<TR>
				<TD height="1" class="dotline">
<?php 
	}
	$db->closedb ();
?>
		<!-- Enable Comment -->
<?php  } ?>
 <table align="center" width="450" border="0" cellpadding="0" cellspacing="0"bgcolor=99cc99 >
    <tr> 
<td  valign="top" align="left"><strong> 
	<font color="#FF0000" size="3" face="MS Sans Serif">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<b>คำสั่ง</b></font><hr>
	<table width="450" border="0" cellspacing="0" cellpadding="0">
                        <tr>
                          <td valign="top">
  &nbsp;&nbsp;&nbsp;<INPUT TYPE="checkbox" NAME="COMMENT1" id="chk1" VALUE="อนุญาต" onclick="moPickCommand(this)" />
   <b> อนุญาต </b> 
&nbsp;&nbsp;&nbsp;<INPUT TYPE="checkbox" NAME="COMMENT1" id="chk2" VALUE="ไม่อนุญาต" onclick="moPickCommand(this)" />
<b>ไม่อนุญาต </b>
<?php 
 if($arr['user']['tel']==3){ 	  
?>
&nbsp;<input type="checkbox" NAME="COMMENT1" id="chk3" VALUE="10"  onclick="moPickCommand(this)" /><b>เสนอผู้อำนวยการ</b>
&nbsp;<input type="checkbox" NAME="COMMENT1" id="chk4" VALUE="12"  onclick="moPickCommand(this)" /><b>ขอพบ</b></font>
 <?php  } else {echo ""; }?>
<?php 
 if($arr['user']['tel']==1){ 	  
?>
&nbsp;&nbsp;<input type="checkbox" NAME="COMMENT1" id="chk4" VALUE="12"  onclick="moPickCommand(this)" /><b>ขอพบ</b></font>
 <?php  } else {echo ""; }?>
<input type="hidden" id="mo-auto-cat" name="CATEGORY" value="<?=intval($arr['tkk6']['cat'] ?? 0);?>" disabled>
<div id="group3" style="display:none;">
<table width="450" border="0" bgcolor="FFFFFF" cellspacing="3" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE tel='1' and status='1' OR tel='2' and status='1' ");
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
  </td>
  </tr>
	  <tr> 
      <td colspan="4"><div align="center">บันทึกความเห็น <span id="mo-detail-req-note" style="display:none;color:#dc2626;font-weight:bold;">* (บังคับกรอกกรณีไม่อนุญาต)</span>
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
	<INPUT TYPE="hidden" NAME="WORK" VALUE="3" readonly style=\"color: #FF0000">	
<?php }?>
<?php 
					 if($arr['user']['odpr']=='D2'){ 	  
?>
	<INPUT TYPE="hidden" NAME="WORK" VALUE="2" readonly style=\"color: #FF0000">	
<?php }?>
<?php 
					 if(($arr['user']['work']==3)AND($arr['user']['odpr']!='D2')){ 	  
?>
	<INPUT TYPE="hidden" NAME="WORK" VALUE="1" readonly style=\"color: #FF0000">	
<?php }?>
	<INPUT TYPE="hidden" NAME="NAMECOM" VALUE="<?=$arr['user']['category_name'];?>" readonly style=\"color: #FF0000">
	<INPUT TYPE="hidden" NAME="LAYSEN1" VALUE="<?=$arr['user']['id'];?>" readonly style=\"color: #FF0000">	
	<INPUT TYPE="submit" id="btn_save_odrest" value=" บันทึกเอกสาร" name="submit">
	</div>
	</td>
    </tr>
  </table>

</td>
  </tr>
</table>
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
?></TD>
			</TR>
			</TABLE>
					</TD>
				</TR>
			</TABLE>
			<!-- Admin -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>