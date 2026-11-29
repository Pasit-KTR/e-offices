<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<link href="style_web.css" rel="stylesheet" type="text/css">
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

 
if(document.myform.rdo1.checked == false && document.myform.rdo2.checked == false   )   
{        
alert('คุณไม่ได้เลือกช่วงการลา');       
return false;    
}  
//********************************************
}
</script>
	<TABLE cellSpacing=0 cellPadding=0 width=100% height=500 border=0>
      <TBODY>
        <TR>
         <TD  align="center" vAlign=top>
<TABLE cellSpacing=0 cellPadding=0 width=950 height="345"border=0 bgcolor=FFFFFF>
        <TR>
          <TD  align="center" vAlign=top>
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
		$FILES = $_FILES['filesw'];
			if ((!$_POST['CATEGORY'])OR(!$_POST['YEARLA'])){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
}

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
			"yearla"=>"$_POST[YEARLA]",
			"numpoi"=>"$_POST[NUMPOI]",
			"date1"=>"$_POST[DATE1]",
			"date2"=>"$_POST[DATE2]",
			"comment1"=>"$_POST[COMMENT1]",
			"laysen2"=>"$_POST[LAYSEN2]",
		)," id=$_GET[id] ");
		$db->closedb ();

} else {
		//ทำการแก้ไขข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK6,array(
			"category"=>"$_POST[CATEGORY]",
			"yearla"=>"$_POST[YEARLA]",
			"numpoi"=>"$_POST[NUMPOI]",
			"date1"=>"$_POST[DATE1]",
			"date2"=>"$_POST[DATE2]",
			"comment1"=>"$_POST[COMMENT1]",
			"laysen2"=>"$_POST[LAYSEN2]",
		)," id=$_GET[id] ");
		$db->closedb ();
}

		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการบันทึกเสนอ เรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=tkk6&op=tkk6_read&category=".$arr['user']['id']."\">";
		$ProcessOutput .= "";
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
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk6'] = $db->select_query("SELECT * FROM ".TB_TKK6." WHERE id='".$_GET['id']."' ");
		$arr['tkk6'] = $db->fetch($res['tkk6']);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk6']['cat']."'  ");
		$arr['user'] = $db->fetch($res['user']);
		$db->closedb ();
//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['yearla'] = $db->select_query("SELECT * FROM ".TB_YEARLA_CAT." ORDER BY id ");
		$arr['yearla'] = $db->fetch($res['yearla']);		
		?>
<FORM NAME="myform" METHOD=POST ACTION="?name=tkk6&file=sentrest&op=tkk6_edit&action=edit&id=<?=$_GET['id'];?>" enctype="multipart/form-data" onSubmit="return checkregis()">
<?php 
$_GET['id'] = intval($_GET['id']);
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['tkk6'] = $db->select_query("SELECT * FROM ".TB_TKK6." WHERE id='$_GET[id]' ");
$arr['tkk6'] = $db->fetch($res['tkk6']);
$res['category'] = $db->select_query("SELECT * FROM ".TB_TKK6_CAT." WHERE cat='".$arr['tkk6']['cat']."' and yearla='".$arr['yearla']['name']."'  ");
	$arr['category'] = $db->fetch($res['category']);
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
<table width="950" align="center" border="0" cellspacing="0" cellpadding="0" bgcolor=ffffff>
  <tr> 
   <td width="950"align="right">
   <BR>
<B>ที่ &nbsp;&nbsp;<?php echo $arr['tkk6']['address'];?></B>
   </td>
   </tr>
   <tr>
   <td>

&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<B>วันที่&nbsp;&nbsp;<?php echo "".thai_date_fullmonth(strtotime($arr['tkk6']['date']))."" ;?>
	<BR>
 <B>เรื่อง&nbsp;&nbsp;<?=$arr['tkk6']['topic'];?></B>
	<BR>
 <B>เรียน&nbsp;&nbsp;ผู้อำนวยการ<?=WEB_TITLE;?></B>
<BR>
 &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<B>ข้าพเจ้า&nbsp;&nbsp;<?=$arr['tkk6']['name'];?></B>  <B>ตำแหน่ง&nbsp;&nbsp;<?=$arr['tkk6']['position'];?> <?=$arr['tkk6']['kom'];?> สังกัด <?=WEB_TITLE;?>
 &nbsp;&nbsp;มีวันลาพักผ่อนสะสม&nbsp;&nbsp;<?php echo ($arr['category']['cumulative']);?>&nbsp;&nbsp;วันทำการ
 &nbsp;&nbsp;มีสิทธิลาพักผ่อนประจำปีนี้&nbsp;&nbsp;<?php echo ($arr['category']['claim']);?>&nbsp;&nbsp;วันทำการ
 &nbsp;&nbsp;รวมเป็น&nbsp;&nbsp;<?php echo (((float)$arr['category']['cumulative']+(float)$arr['category']['claim']));?>&nbsp;&nbsp;วันทำการ
 &nbsp;&nbsp;ขอลา<?=$arr['tkk6']['la'];?> &nbsp;&nbsp;ตั้งแต่วันที่ <input type="date" name="DATE1" value="<?php echo ($arr['tkk6']['date1']);?>" class="form-control form-control-sm d-inline-block" style="width:auto;background-color:#FFFF99">
<B>ถึง</B>  <input type="date" name="DATE2" value="<?php echo ($arr['tkk6']['date2']);?>" class="form-control form-control-sm d-inline-block" style="width:auto;background-color:#FFFF99">  มีกำหนด&nbsp;&nbsp;<input NAME="NUMPOI" type="text" VALUE="<?php echo ($arr['tkk6']['numpoi']);?>"size="2"style="background-color:#FFFF99">&nbsp;&nbsp; วัน
&nbsp;&nbsp;&nbsp;ในระหว่างลาติดต่อข้าพเจ้าได้ที่&nbsp;&nbsp;<?php echo $arr['tkk6']['satanti'];?></B> &nbsp;&nbsp;โทรศัพท์&nbsp;&nbsp;<?php echo "".$arr['tkk6']['tel']."";?></B>   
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

<?php 
					 if($arr['tkk6']['full_text']){ 	  
?>
<FONT COLOR="#990000">เอกสารแนบ</FONT> [<a href="tkk6/<?=$arr['tkk6']['post_date'];?><?=$arr['tkk6']['full_text'];?>" target="_blank"><b>ไฟล์ที่ 1</b></A>]  
		  <?php  } else {
		 echo "";
	 }?>
</td>
  </tr>
<tr>
<td align="center">
<BR>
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
$query = "SELECT numpoi SUM(numpoi) FROM web_tkk6  WHERE  cat='".$arr['user']['id']."' "; 
$sql7="select sum(numpoi) as tt7 from web_tkk6 where   cat='".$arr['user']['id']."'  and yearla='".$arr['yearla']['name']."'  and la='".$arr['tkk6']['la']."' and id<'$_GET[id]' ";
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
   <td align="center"><b><?php $a=$rest; echo "" .round((float)$a,1);?></b></td>
      <td align="center"><B><?php $a=$rest1; echo "" .round((float)$a,1);?></B>
	  </td><td align="center"> <B><?php $a=(float)$rest+(float)$rest1;echo "" .round((float)$a,1)?></B></td>
    </tr>
</table>

</td>
</tr>
<tr> 
<td colspan="4"  align="center"Valign="top">ลงชื่อ .................................................ผู้ตรวจสอบ
<BR>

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
	  ลงชื่อ&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<IMG SRC="laysen/<?=($arr['tkk6']['cat']);?>.jpg">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;ผู้มอบ
  	<BR>
	(<?=$arr['tkk6']['name'];?>)
	<BR>
 <?=$arr['tkk6']['position'];?>
		<?php 
			if  (($arr['user']['work']=='2')OR($arr['user']['work']=='3')){  
		?>
		<?=$arr['user']['school'];?>
		<?php }?>
	  <BR> 
	  ลงชื่อ&nbsp;&nbsp;<IMG SRC="laysen/<?=($arr['tkk6']['reason']);?>.jpg">&nbsp;&nbsp;ผู้รับมอบ
	  	<BR>
		(<?=$arr['user']['category_name'];?>)
		<BR>
		<?=$arr['user']['posit'];?>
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
	if(!$arr['comment']['id']){
	echo "<BR><BR><BR><BR><CENTER><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\" ><BR><BR><B>ไม่มีเรื่อง</B></CENTER><BR><BR><BR><BR>";
	$Filetkk6Topic = "commentdata/".$arr['comment']['post_date'].".txt";
	$file_open = @fopen($Filetkk6Topic, "r");
	$content = (is_resource($file_open) && ($__sz = (int)@filesize($Filetkk6Topic)) > 0 ? @fread($file_open, $__sz) : "");
	$Detail = stripslashes(FixQuotes($content));
?>
<?php 
}
 { 	  
?>
<?php  } ?>			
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
				<?php echo ThaiTimeConvert($arr['comment']['post_date'],'1','');?>
				</B>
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
					
<table width="450"   border="0" cellspacing="0" cellpadding="0"background="images/1234.jpg">
<tr> 
<td align="left">
<HR>
<font color=red>&nbsp;&nbsp;สำหรับเจ้าหน้าที่วันลา</font><BR>
<B>&nbsp;&nbsp;ยื่นใบลา  ปีงบประมาณ</B>

  <?php
$options = 2; ?>

<select name="YEARLA" id="YEARLA"style="background-color:#FFFF99">
<option value=""></option>
<?php 
for($i=0;$i<$options;$i++){
echo '<option value="' . (intval(date("Y")) + 543 + $i) . '">' . (intval(date("Y")) + 543 + $i) . '</option>';
} ?>
</select>
<BR></td></tr>
<tr>
<td valign="top" align="left" >
<!--เมนู2-->
<?php 
 if($arr['tkk6']['comment1']=='4'){ 	  
?>
 &nbsp;&nbsp;<input type="checkbox" NAME="COMMENT1" id="chk1" VALUE="10"  onclick="myoffice(this.checked, '1')" /><B>คลิกเสนอผู้อนุญาตลา</B>
 <?php  } else {echo ""; }?>
<!--กำหนดเมนูย่อยขอเมนู2-->
<?php 
//รอง ผอ.
?>
<div id="group1" style="display:none;">
<table width="450" border="0" bgcolor="FFFFFF" cellspacing="3" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE work='2' and status='1' or work='3' and status!='2'    or odpr='D2' ORDER by id DESC");
while ($arr['user'] = $db->fetch($res['user'])){
?>
<td align="left"width="100%"  align="rigth"valign="top">
<?php 
					 if($arr['user']['work']=='2'){ 	  
?>
<input type="radio" name="CATEGORY" value="<?=$arr['user']['id'];?>"> <?=$arr['user']['category_name'];?>
<?php  } ?>
<?php 
					 if($arr['user']['odpr']=='D2'){ 	  
?>
<input type="radio" name="CATEGORY" value="<?=$arr['user']['id'];?>"> <?=$arr['user']['category_name'];?> (ร)
<?php  } ?>
<?php 
					 if(($arr['user']['odpr']!='D2')AND($arr['user']['work']=='3')){ 	  
?>
<input type="radio" name="CATEGORY" value="<?=$arr['user']['id'];?>"> <?=$arr['user']['category_name'];?> (ป)
<?php  } ?>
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
<!--กำหนดเมนูย่อยของเมนู2-->
</font>
</font></td></tr>
<?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
?>
	  <tr> 
      <td colspan="4"><div align="center"><br>
		<INPUT TYPE="hidden" NAME="LAYSEN2" VALUE="<?=$arr['user']['id'];?>" readonly style=\"color: #FF0000">	
	<INPUT TYPE="submit" value=" บันทึกเสนอ" name="submit"> 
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
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=user&file=tkk6\"><B>กลับหน้า จัดการขุมความรู้</B></A>";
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
			</TABLE>

			<!-- user -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>