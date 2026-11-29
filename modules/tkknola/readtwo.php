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
if(document.myform.chk1.checked == false && document.myform.chk2.checked == false && document.myform.chk3.checked == false )   
{        
alert('กรุณาเช็คเลือก 1 หัวข้อ ');       
return false;    
}

//********************************************
}
</script>
	<TABLE cellSpacing=0 cellPadding=0 width="100%"  height=400 border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
		  <!-- user -->
				<TABLE width="880" align=center cellSpacing=0 cellPadding=0 bgcolor=FFFFFF border=0>
				<TR>
					<TD>

<?php 
if($_GET['op'] == "tkknola_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไข Database Edit
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
	//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkknola'] = $db->select_query("SELECT * FROM ".TB_TKKNOLA." WHERE id='".$_GET['id']."' ");
		$arr['tkknola'] = $db->fetch($res['tkknola']);
		$db->closedb ();
		//require("includes/class.resizepic.php");
		//$FILE = $_FILES['FILE'];
		$FILES = $_FILES['filesw'];
		if (!$_POST['CATEGORY'] ){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
}
		if ($FILES['tmp_name'] != '' )
{
			   unlink($arr['tkknola']['full_text'] ,"tkknola/".$arr['tkknola']['full_text']);
                if ( $upload=copy( $FILES['tmp_name'], "tkknola/".TIMESTAMP."_$FILES[name]")) {
                }else{
                        print "<center><font color='red'>เกิดความผิดพลาด ไม่สามารถ UpLoad ไฟล์ $FILES[name] ได้</font></center><br>";
                }

		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKKNOLA,array(
			"category"=>"$_POST[CATEGORY]",
			"comment1"=>"$_POST[COMMENT1]",
			"namecom"=>"$_POST[NAMECOM]",
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();

} else {
		//ทำการแก้ไขข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKKNOLA,array(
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
$db->add_db(TB_TKKNOLA_COMMENT,array(
	"tkknola_id"=>"$_GET[id]",
	"detail"=>"".($_POST['DETAIL'])."",
	"work"=>"$_POST[WORK]",
    "laysen1"=>"$_POST[LAYSEN1]",
	"post_date"=>"".TIMESTAMP.""
));
$db->closedb ();
		
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการผ่านหนังสือ เรียบร้อยแล้ว</B></FONT><BR><BR>";
	$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=tkknola&op=tkknola_read&category=".$arr['user']['id']."\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkknola_edit"){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if(CheckLevelUser($_SESSION['user_user'], $_GET['op'])){
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkknola'] = $db->select_query("SELECT * FROM ".TB_TKKNOLA." WHERE id='".$_GET['id']."' ");
		$arr['tkknola'] = $db->fetch($res['tkknola']);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkknola']['cat']."'  ");
		$arr['user'] = $db->fetch($res['user']);
		$db->closedb ();
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['yearla'] = $db->select_query("SELECT * FROM ".TB_YEARLA_CAT." ORDER BY id ");
		$arr['yearla'] = $db->fetch($res['yearla']);	
		?>

<FORM NAME="myform" METHOD=POST ACTION="?name=tkknola&file=readtwo&op=tkknola_edit&action=edit&id=<?=$_GET['id'];?>" enctype="multipart/form-data" onSubmit="return checkregis()">
<FORM NAME="form2" METHOD=POST ACTION="?name=tkknola&file=comment&id=<?=$_GET['id'];?>">
				<TABLE width="850" align=center cellSpacing=0 cellPadding=0 border=0 bgcolor=ffffff>
<?php 
$_GET['id'] = intval($_GET['id']);
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['tkknola'] = $db->select_query("SELECT * FROM ".TB_TKKNOLA." WHERE id='$_GET[id]' ");
$arr['tkknola'] = $db->fetch($res['tkknola']);
$db->closedb ();
if(!$arr['tkknola']['id']){
	echo "<BR><BR><BR><BR><CENTER><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\" ><BR><BR><B>ไม่มีเรื่อง</B></CENTER><BR><BR><BR><BR>";
}else{
	$FiletkknolaTopic = "tkknoladata/".$arr['tkknola']['post_date'].".txt";
	$file_open = @fopen($FiletkknolaTopic, "r");
	$content = (is_resource($file_open) && ($__sz = (int)@filesize($FiletkknolaTopic)) > 0 ? @fread($file_open, $__sz) : "");
	$Detail = stripslashes(FixQuotes($content));
	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$q['Pageview'] = "UPDATE ".TB_TKKNOLA." SET pageview = pageview+1 WHERE id = '".$_GET['id']."' ";
	$sql['Pageview'] = mysql_query ( $q['Pageview'] ) or sql_error ( "db-query",mysql_error() );

	$db->closedb ();
?>
 		<TR>
					<TD>

<table width="850" border="0" cellspacing="0" cellpadding="0">
  <tr> 
   <td width="850"align="right">
   <BR><B>ที่ &nbsp;&nbsp;<?php echo thainumDigit($arr['tkknola']['address']);?></B>
   </td>
   </tr>
   <tr>
   <td>

&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<B>วันที่&nbsp;&nbsp;<?php echo thainumDigit ("".thai_date_fullmonth(strtotime($arr['tkknola']['date']))."" );?>
	<BR>
 <B>เรื่อง&nbsp;&nbsp;<?=$arr['tkknola']['topic'];?></B>
	<BR>
 <B>เรียน&nbsp;&nbsp;ผู้อำนวยการ<?=WEB_TITLE;?></B>
<BR>
 &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<B>ตามที่ข้าพเจ้า&nbsp;&nbsp;<?=$arr['tkknola']['name'];?></B> <B>ตำแหน่ง&nbsp;&nbsp;<?=$arr['tkknola']['position'];?> <?=$arr['tkknola']['kom'];?></B>  <B>สังกัด <?=WEB_TITLE;?></B><B>ได้รับอนุญาตให้ลา&nbsp;&nbsp;<?=$arr['tkknola']['la'];?> 
<B>ตั้งแต่วันที่&nbsp;&nbsp;<?php echo thainumDigit("".thai_date_fullmonth(strtotime($arr['tkknola']['date1']))."" );?></B>    <B>ถึงวันที่&nbsp;&nbsp;<?php echo thainumDigit("".thai_date_fullmonth(strtotime($arr['tkknola']['date2']))."" );?></B> <B>รวม&nbsp;&nbsp;<?php echo thainumDigit($arr['tkknola']['numpoi']);?>&nbsp;&nbsp; วัน นั้น</B>
<BR>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<B>เนื่องจาก&nbsp;&nbsp;<?=$arr['tkknola']['reason'];?></B> จึงขอยกเลิกวันลา&nbsp;&nbsp;<?=$arr['tkknola']['la'];?> 
<B>ตั้งแต่วันที่&nbsp;&nbsp;<?php echo thainumDigit("".thai_date_fullmonth(strtotime($arr['tkknola']['date3']))."" );?></B>    <B>ถึงวันที่&nbsp;&nbsp;<?php echo thainumDigit("".thai_date_fullmonth(strtotime($arr['tkknola']['date4']))."" );?></B> <B>จำนวน&nbsp;&nbsp;<?php echo thainumDigit($arr['tkknola']['tel']);?>&nbsp;&nbsp; วัน </B>
 
<tr>
<td align="center"><BR><B>ขอแสดงความนับถือ</B>
</td>
  </tr>

<tr>
<td align="center">
<IMG SRC="laysen/<?=$arr['tkknola']['cat'];?>.jpg">
	<BR>
<?php 
	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkknola']['cat']."'  ");
	$arr['user'] = $db->fetch($res['user']);
?>
	(<?=$arr['user']['category_name'];?>)
	<BR>
	<?=$arr['user']['posit'];?>
<?php 
		if  (($arr['user']['work']=='2')OR($arr['user']['work']=='3')OR($arr['user']['level']=='3')){  
?>
<?=$arr['user']['school'];?>
<?php }?>
</td>
  </tr>
<tr>
<td>

<?php 
					 if($arr['tkknola']['full_text']){ 	  
?>
<BR>
<b><FONT COLOR="#990000">เอกสารแนบ</FONT></B> [<a href="data/tkknola/<?=$arr['tkknola']['full_text'];?>" target="_blank"><b>ไฟล์ที่ 1</b></A>]  
		  <?php  } else {
		 echo "";
	 }?>
	 <BR>
</td>
  </tr>
<tr>
    <td align="center"> 
 <table width="600" background="images/1234.jpg"  border="0" cellspacing="0" cellpadding="0">
	<tr> 
<td align="center"><font size=3 color="#996600"><B>ดำเนินการเสนอแฟ้ม</B></font><BR></td></tr>
<tr><td valign="top" align="center">
<table width="600" align="center" border="0" bgcolor="#D9FFD9" cellspacing="0" cellpadding="0">
<TR>
<TD>
<input type="checkbox" NAME="COMMENT1" id="chk1" VALUE="7"  onclick="myoffice(this.checked, '1')" />เสนอรองผู้อำนวยการ
<input type="checkbox" NAME="COMMENT1" id="chk2" VALUE="9"  onclick="myoffice(this.checked, '2')" />เสนอผู้อำนวยการ
<input type="checkbox" NAME="COMMENT1" id="chk3" VALUE="10"  onclick="myoffice(this.checked, '3')" />เสนอรักษาการ		 
<input type="checkbox" NAME="COMMENT1" id="chk4" VALUE="ส่งคืน"  onclick="myoffice(this.checked, '4')" />แก้ไข</font>
</TD>
</TR>
</table>
<div id="group1" style="display:none;">
<table width="600" border="0" bgcolor="" cellspacing="3" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE work='3'  and odpr!='D2' and status='1' ");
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
<div id="group2" style="display:none;">
<table width="600" border="0" bgcolor="" cellspacing="3" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE work='2' and status='1' ");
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
<div id="group3" style="display:none;">
<table width="600" border="0" bgcolor="" cellspacing="3" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE odpr='D2'  ");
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

<div id="group4" style="display:none;">
<table width="400" border="0" bgcolor="" cellspacing="3" cellpadding="0">
<tr>
<td align="left"width="100%"  align="rigth"valign="top">
<input type="radio" name="CATEGORY" value="<?=$arr['tkknola']['cat'];?>"> เจ้าของเรื่อง
</td>
</tr>
  </table>
</div>
<div  align="center"><B>ความเห็นผู้บังคับบัญชา</B></div>
<textarea cols="60" id="DETAIL" rows="3" class="ckeditor"  name="DETAIL" ></textarea>
 <?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
?>
	<INPUT TYPE="hidden" NAME="LAYSEN1" VALUE="<?=$arr['user']['id'];?>" readonly style=\"color: #FF0000">	
	<INPUT TYPE="hidden" NAME="NAMECOM" VALUE="<?=$arr['user']['category_name'];?>" readonly style=\"color: #FF0000">
	<INPUT TYPE="hidden" NAME="WORK" VALUE="" readonly style=\"color: #FF0000">
	<BR>
	<INPUT TYPE="submit" value=" บันทึกความเห็น " name="submit"> 
	</div>
	</td>
    </tr>
  </table>
  </td>
  </tr>
</table>
<?php  } ?>

<BR>

</FORM>
<?php 
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkknola_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevel($_SESSION['user_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['tkknola'] = $db->select_query("SELECT * FROM ".TB_TKKNOLA." WHERE id='".$value."' ");
			$arr['tkknola'] = $db->fetch($res['tkknola']);
			$db->del(TB_TKKNOLA," id='".$value."' "); 

			@unlink("tkknoladata/".$arr['tkknola']['post_date'].".txt");
			@unlink("tkknolaicon/".$arr['tkknola']['post_date'].".jpg");
			@unlink("tkknola/".$arr['tkknola']['full_text']);
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=user&file=tkknola\"><B>กลับหน้า จัดการ</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkknola_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLevel($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$db->del(TB_TKKNOLA," id='".$_GET[id]."' ");
			$res['tkknola'] = $db->select_query("SELECT * FROM ".TB_TKKNOLA." WHERE id='".$_GET['id']."' ");
			$arr['tkknola'] = $db->fetch($res['tkknola']);
			$db->del(TB_TKKNOLA," id='".$_GET['id']."' "); 

			@unlink("tkknoladata/".$arr['tkknola']['post_date'].".txt");
			@unlink("tkknolaicon/".$arr['tkknola']['post_date'].".jpg");
			@unlink("tkknola/".$arr['tkknola']['full_text']);
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=tkknola\"><B>กลับหน้า จัดการขุมความรู้</B></A>";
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
			<!-- Admin -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>