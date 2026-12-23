<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<link href="style_web.css" rel="stylesheet" type="text/css" />
<script type="text/javascript">
function myoffice(val, group_num)
{
if(val==true)
{
	document.getElementById("group"+group_num+"").style.display="";
}
else
{
	document.getElementById("group"+group_num+"").style.display="none";
}

}
</script>
<script language="JavaScript">

//******************************************
function checkregis() {
  
if(document.myform.chk1.checked == false && document.myform.chk2.checked == false && document.myform.chk3.checked == false && document.myform.chk4.checked == false && document.myform.chk5.checked == false && document.myform.chk6.checked == false && document.myform.chk7.checked == false  )   
{        
alert('คุณไม่ได้เลือกการปฏิบัติหน้าที่ ');       
return false;    
}   

if(document.myform.rdo1.checked == false && document.myform.rdo2.checked == false && document.myform.rdo3.checked == false && document.myform.rdo4.checked == false  )   
{        
alert('คุณไม่ได้เลือกการปฏิบัติหน้าที่ ');       
return false;    
}    

//********************************************
}
</script>
	<TABLE cellSpacing=0 cellPadding=0 width=100% height="500"border=0>
      <TBODY>
        <TR>
          <TD  vAlign=top>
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
		if (!$_POST['CATEGORY'] ){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
}

		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK6,array(
			"category"=>"$_POST[CATEGORY]",
			"comment1"=>"$_POST[COMMENT1]",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();

} else {
		//ทำการแก้ไขข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK6,array(
			"category"=>"$_POST[CATEGORY]",
			"comment1"=>"$_POST[COMMENT1]",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();
}

		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการบันทึกเสนอ เรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=tkk6&file=sentline&op=tkk6_read&category=".$arr['user']['id']."\">";
		$ProcessOutput .= "";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";

	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk6_edit"){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
	
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);

	$res['working'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE id='".$arr['user']['working']."'  ");
	$arr['working'] = $db->fetch($res['working']);
	$res['category'] = $db->select_query("SELECT * FROM ".TB_TKK6_CAT." WHERE cat='".$arr['user']['id']."'  ");
	$arr['category'] = $db->fetch($res['category']);

//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['yearla'] = $db->select_query("SELECT * FROM ".TB_YEARLA_CAT." ORDER BY id ");
		$arr['yearla'] = $db->fetch($res['yearla']);		
		?>

<FORM NAME="myform" METHOD=POST ACTION="?name=tkk6&file=sent1&op=tkk6_edit&action=edit&id=<?=$_GET['id'];?>" enctype="multipart/form-data" onSubmit="return checkregis()">

<?php 
$_GET['id'] = intval($_GET['id']);
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['tkk6'] = $db->select_query("SELECT * FROM ".TB_TKK6." WHERE id='$_GET[id]' ");
$arr['tkk6'] = $db->fetch($res['tkk6']);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk6']['cat']."'  ");
$arr['user'] = $db->fetch($res['user']);
$res['category'] = $db->select_query("SELECT * FROM ".TB_TKK6_CAT." WHERE cat='".$arr['tkk6']['cat']."' and yearla='".$arr['yearla']['name']."'  ");
	$arr['category'] = $db->fetch($res['category']);
$db->closedb ();

	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$q['Pageview'] = "UPDATE ".TB_TKK6." SET pageview = pageview+1 WHERE id = '".$_GET['id']."' ";
	$sql['Pageview'] = mysql_query ( $q['Pageview'] ) or sql_error ( "db-query",mysql_error() );
	
	$db->closedb ();
?>
<table width="850" align="center"border="0" cellspacing="0" cellpadding="0">
   <tr> 
   <td align="right"> 
   <BR>ที่ &nbsp;<?php echo thainumDigit("".$arr['tkk6']['address']."" );?>
   </td>
   </tr>
   <tr>
   <td>

&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbspวันที่&nbsp;&nbsp;<?php echo thainumDigit("".thai_date_fullmonth(strtotime($arr['tkk6']['date']))."" );?>
	<BR>
 เรื่อง&nbsp;&nbsp;<?=$arr['tkk6']['topic'];?>
	<BR>
 เรียน&nbsp;&nbsp;ผู้อำนวยการ<?php echo thainumDigit("".WEB_TITLE."" );?>
<BR>
 &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;ข้าพเจ้า&nbsp;&nbsp;<?=$arr['tkk6']['name'];?>  ตำแหน่ง  <?=$arr['tkk6']['position'];?> <?=$arr['tkk6']['kom'];?>  สังกัด <?=WEB_TITLE;?> มีวันลาพักผ่อนสะสม  <?php echo thainumDigit("".$arr['category']['cumulative']."" );?> วันทำการ มีสิทธิลาพักผ่อนประจำปีนี้อีก  <?php echo thainumDigit("".$arr['category']['claim']."" );?> วันทำการ รวมเป็น   <?php echo thainumDigit(((float)$arr['category']['cumulative']+(float)$arr['category']['claim']));?>   วันทำการ  ขอลา <?=$arr['tkk6']['la'];?>  ตั้งแต่วันที่  <?php echo thainumDigit("".thai_date_fullmonth(strtotime($arr['tkk6']['date1']))."" );?>    ถึงวันที่  <?php echo thainumDigit("".thai_date_fullmonth(strtotime($arr['tkk6']['date2']))."" );?>  มีกำหนด  <?php echo thainumDigit("".$arr['tkk6']['numpoi']."" );?>   วัน
  ในระหว่างลาติดต่อข้าพเจ้าได้ที่  <?php echo thainumDigit("".$arr['tkk6']['satanti']."" );?>&nbsp;&nbsp;โทรศัพท์&nbsp;&nbsp;<?php echo thainumDigit("".$arr['tkk6']['tel']."");?></B>  
<tr>
<td align="center">
<BR> <FONT face="TH SarabunPSK,TH SarabunIT๙,TH Sarabun New,MS sans-serif,Tahoma, Arial, Verdana, sans-serif" COLOR="#000000"  size=5px>
ขอแสดงความนับถือ
</td>
  </tr>
<tr>
<td align="center">
<IMG SRC="laysen/<?=$arr['tkk6']['cat'];?>.jpg">
	<BR>(<?=$arr['tkk6']['name'];?>)<BR><?=$arr['user']['posit'];?>
		<?php 
			if  (($arr['user']['work']=='2')OR($arr['user']['work']=='3')){  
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
<FONT COLOR="#990000">เอกสารแนบ</FONT></B> [<a href="<?=DATA_DIR;?>/tkk6/<?=$arr['tkk6']['post_date'];?><?=$arr['tkk6']['full_text'];?>" target="_blank"><b>ไฟล์ที่ 1</A>]  
<BR>
		  <?php  } else {
		 echo "";
	 }?>
</td>
  </tr>
<tr>
<td align="center">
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
    <tr>
	<td colspan="4"  align="center"Valign="top">ลงชื่อ .................................................ผู้ตรวจสอบ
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
	  <u>หมายเหตุ</u> ในการลาพักผ่อนครั้งนี้ข้าพเจ้าได้มอบหมาย<BR>งานในหน้าที่ให้ <?php  echo $arr['user']['category_name'];?>&nbsp;ปฏิบัติหน้าที่แทน
	  <div align=center>
	  <BR>
	   ลงชื่อ&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<IMG SRC="laysen/<?=($arr['tkk6']['cat']);?>.jpg">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;ผู้มอบ
	  	<BR>(<?=$arr['tkk6']['name'];?>)<BR><?=$arr['tkk6']['position'];?>
		<?php 
			if  (($arr['user']['level']=='5')OR($arr['user']['level']=='6')){  
		?>
		<?=$arr['user']['school'];?>
		<?php }?>
	  <BR>
	  ลงชื่อ&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<IMG SRC="laysen/<?=($arr['tkk6']['reason']);?>.jpg">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;ผู้รับมอบ
	  	<BR>(<?=$arr['user']['category_name'];?>)<BR><?=$arr['user']['posit'];?>
		<?php 
			if  (($arr['user']['work']=='2')OR($arr['user']['work']=='3')){  
		?>
		<?=$arr['user']['school'];?>
		<?php }?>
	<?php }?>
 </td>
    </tr>
</table>
</td>
    <td width="450" align="center" valign="top" >
<?php 	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
?>
 <table width="450" background="images/1234.jpg"  border="0" cellspacing="0" cellpadding="0">
	<tr> 
<td align="center"><B>ดำเนินการเสนอแฟ้ม</B></font><BR><BR></td></tr>
<tr><td valign="top" align="center">
<table width="450" align="center" border="0" bgcolor="#D9FFD9" cellspacing="0" cellpadding="0">
<TR>
<TD>
<?php 
 if(($arr['user']['work']>4)AND($arr['tkk6']['comment1']!=12)){ 	  
?>
<input type="checkbox" name="COMMENT1"  id="chk1" VALUE="6" onclick="myoffice(this.checked, '1')" />เสนอ ผอ.กลุ่ม
<input type="checkbox" NAME="COMMENT1" id="chk2" VALUE="8"  onclick="myoffice(this.checked, '2')" />เสนอรองผู้อำนวยการ
		  <?php  } else {
		 echo "";
	 }?>
<?php 
 if(($arr['user']['work']>4)AND($arr['tkk6']['comment1']==12)){ 	  
?>
<input type="checkbox" NAME="COMMENT1" id="chk3" VALUE="4"  onclick="myoffice(this.checked, '3')" />นำส่งเจ้าหน้าที่วันลา
		  <?php  } else {
		 echo "";
	 }?>
<?php 
 if($arr['user']['work']==4){ 	  
?>
<input type="checkbox" NAME="COMMENT1" id="chk4" VALUE="8"  onclick="myoffice(this.checked, '2')" />เสนอรองผู้อำนวยการ
<input type="checkbox" NAME="COMMENT1" id="chk5" VALUE="4"  onclick="myoffice(this.checked, '3')" />นำส่งเจ้าหน้าที่วันลา

 <?php  } else {echo ""; }?>
<?php 
 if($arr['user']['work']==2){ 	  
?>
<input type="checkbox" NAME="COMMENT1" id="chk6" VALUE="4"  onclick="myoffice(this.checked, '3')" />นำส่งเจ้าหน้าที่วันลา
 <?php  } else {echo ""; }?>
<?php 
 if($arr['user']['work']==3){ 	  
?>
<input type="checkbox" NAME="COMMENT1" id="chk7" VALUE="4"  onclick="myoffice(this.checked, '3')" />นำส่งเจ้าหน้าที่วันลา
 <?php  } else {echo ""; }?>
</TD>
</TR>
</table>
<BR>
<?php 
//หัวหน้ากลุ่มสาระ
?>
<div id="group1" style="display:none;">
<table width="450"  bgcolor="" border="0"  cellspacing="0" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE odgroup='4' and status='1' ORDER BY level");
while ($arr['user'] = $db->fetch($res['user'])){
?>
<td  align="left" width="50%"  valign="top" bgcolor="">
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

<?php 
//รอง ผอ.
?>
<div id="group2" style="display:none;">
<table width="450" border="0" bgcolor="" cellspacing="3" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE work='3' and status='1' ");
while ($arr['user'] = $db->fetch($res['user'])){
?>
<td align="left"width="50%"  align="rigth"valign="top">
<input type="radio" name="CATEGORY" value="<?=$arr['user']['id'];?>"> <?=$arr['user']['category_name'];?>
<?php 
$count++;

if (($count%2) == 0) { echo "<TR><TD colspan=3 height=\"1\" class=\"dotline\"></TD></TR>"; $count=0; 
} else{
	echo "</TD>";
} 
}
$db->closedb ();
?>
</td></tr>
  </table>
</div>
<?php 
//รอง ผอ.
?>
<div id="group3" style="display:none;">
<table width="450" border="0" bgcolor="" cellspacing="3" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE la='10' and status='1' ");
while ($arr['user'] = $db->fetch($res['user'])){
?>
<td align="left"width="50%"  align="rigth"valign="top">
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


</td></tr>
	  <tr> 
      <td colspan="4"><div align="center"><br>
	<INPUT TYPE="hidden" NAME="LAYSEN1" VALUE="<?=$arr['user']['id'];?>" readonly style=\"color: #FF0000">	
	<INPUT TYPE="submit" value=" บันทึก" name="submit"> 
	</div></td>
    </tr>
  </table>
</td>
    </tr>
  </table>
</FORM>
<BR><BR>
<?php 
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}

?>


			<!-- user -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>