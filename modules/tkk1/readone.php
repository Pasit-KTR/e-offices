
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
if(document.myform.chk1.checked == false && document.myform.chk2.checked == false && document.myform.chk3.checked == false  )   
{        
alert('กรุณาเช็คเลือก 1 หัวข้อ ');       
return false;    
}

//********************************************
}
</script>
	<TABLE cellSpacing=0 cellPadding=0 width=100% height="500"border=0>
      <TBODY>
        <TR>			
		<TD><BR>
				<TABLE width="850" align=center bgcolor=#FFFFFF cellSpacing=0 cellPadding=0 border=0>
				<TR>
					<TD>

<?php 
if($_GET['op'] == "tkk1_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไข Database Edit
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
	//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk1'] = $db->select_query("SELECT * FROM ".TB_TKK1." WHERE id='".$_GET['id']."' ");
		$arr['tkk1'] = $db->fetch($res['tkk1']);
		$db->closedb ();
		//require("includes/class.resizepic.php");
		//$FILE = $_FILES['FILE'];
		$FILES = $_FILES['filesw'];
		if (!$_POST['CATEGORY'] OR !$_POST['COMMENT1'] OR !$_POST['DETAIL'] ){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
}

		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK1,array(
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
		$db->update_db(TB_TKK1,array(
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
$db->add_db(TB_TKK1_COMMENT,array(
	"tkk1_id"=>"$_GET[id]",
	"detail"=>"".($_POST['DETAIL'])."",
    "laysen1"=>"$_POST[LAYSEN1]",
	"post_date"=>"".TIMESTAMP.""
));
$db->closedb ();
		
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการผ่านหนังสือ เรียบร้อยแล้ว</B></FONT><BR><BR>";
		if (basename($_SERVER['PHP_SELF'] ?? '') === 'popup2.php') {
			$ProcessOutput .= "<script>setTimeout(function(){try{if(window.opener&&!window.opener.closed){window.opener.location.reload();}}catch(e){}window.close();},600);</script>";
		} else {
			$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=tkk1&op=tkk1_read&category=".$arr['user']['id']."\">";
		}
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk1_edit"){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if(CheckLevelUser($_SESSION['user_user'], $_GET['op'])){
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk1'] = $db->select_query("SELECT * FROM ".TB_TKK1." WHERE id='".$_GET['id']."' ");
		$arr['tkk1'] = $db->fetch($res['tkk1']);
		$db->closedb ();

		//อ่านค่าจากไฟล์ Text เพื่อแก้ไข
		$Filetkk1Topic = DATA_DIR."/tkk1text/".$arr['tkk1']['post_date'].".txt";
		$file_open = @fopen($Filetkk1Topic, "r");
		$TextContent = (is_resource($file_open) && ($__sz = (int)@filesize($Filetkk1Topic)) > 0 ? @fread($file_open, $__sz) : "");
		if (is_resource($file_open)) @fclose($file_open);
		$TextContent = stripslashes($TextContent);
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		?>

<FORM NAME="myform" METHOD=POST ACTION="?name=tkk1&file=readone&op=tkk1_edit&action=edit&id=<?=$_GET['id'];?>" enctype="multipart/form-data" onSubmit="return checkregis()">

<TABLE width="850" align=center cellSpacing=0 cellPadding=0 border=0>
<?php 
$_GET['id'] = intval($_GET['id']);
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['tkk1'] = $db->select_query("SELECT * FROM ".TB_TKK1." WHERE id='$_GET[id]' ");
$arr['tkk1'] = $db->fetch($res['tkk1']);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk1']['posted']."'  ");
$arr['user'] = $db->fetch($res['user']);
$db->closedb ();
if(!$arr['tkk1']['id']){
	echo "<BR><BR><BR><BR><CENTER><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\" ><BR><BR><B>ไม่มีเรื่อง</B></CENTER><BR><BR><BR><BR>";
}else{
	$Filetkk1Topic = DATA_DIR."/tkk1text/".$arr['tkk1']['post_date'].".txt";
	$file_open = @fopen($Filetkk1Topic, "r");
	$content = (is_resource($file_open) && ($__sz = (int)@filesize($Filetkk1Topic)) > 0 ? @fread($file_open, $__sz) : "");
	$Detail = stripslashes(FixQuotes($content));
	if (function_exists('mo_sec_sanitize_html')) $Detail = mo_sec_sanitize_html($Detail);
	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$q['Pageview'] = "UPDATE ".TB_TKK1." SET pageview = pageview+1 WHERE id = '".$_GET['id']."' ";
	$sql['Pageview'] = mysql_query ( $q['Pageview'] ) or sql_error ( "db-query",mysql_error() );
	
	$db->closedb ();
?>
<TR>
<TD>
<table width="800" border="0" cellspacing="0" cellpadding="0">
   <tr> 
    <td width="800"><B><?=$arr['category']['category_name'];?></B><IMG SRC="images/crut.png">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<B><FONT COLOR="#000000" size=4>บันทึกข้อความ</FONT></B>
	</td>
  </tr>
  <tr> 
    <td><FONT size=3><B>ส่วนราชการ  </B><?=$arr['tkk1']['kom'];?>   <?=WEB_TITLE;?></FONT></td>
  </tr>
<tr> 
    <td><FONT size=3><B>ที่</B>..............................................................................<?php echo thainumDigit(ThaiTimeConvert($arr['tkk1']['post_date'],'2',''));?></td>
  </tr> 
  <tr> 
    <td><FONT size=3><B>เรื่อง </B> <?php echo thainumDigit($arr['tkk1']['topic']);?></td>
  </tr> 
  <tr> 
    <td><FONT size=3><B>เรียน </B> <?php echo thainumDigit($arr['tkk1']['num']);?></td>
  </tr> 
  <tr>
    <td width="800" bgcolor="#ffffff" colspan="3"><div class="mo-memo-body">
	<?php echo thainumDigit($Detail);?></div>
	</td>
  </tr>

<tr>
<td width="800" bgcolor="#ffffff" colspan="3" align="left">
<?php 
	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['tkk1file'] = $db->select_query("SELECT * FROM ".TB_TKK1FILE." WHERE tkk1_id='".$arr['tkk1']['id']."'  ORDER BY id ASC");
while($arr['tkk1file'] = $db->fetch($res['tkk1file']))
	{
?>	
<BR>
<?php if (function_exists('mo_tkk1_refs_render')) echo mo_tkk1_refs_render($arr['tkk1']['id']); ?>
&nbsp;&nbsp;เอกสารแนบ : 
<?php 
$str = $arr['tkk1file']['name'];
$cutstr = substr($str,0,100);
echo "<font color=blue><A HREF=\"".DATA_DIR."/tkk1/".$arr['tkk1file']['full_text']."\" target=\"_blank\" >".$cutstr." , </A></font>";
// 
?>
	
	<?php 
$count++;
$i++;
if (($count%1) == 0) { echo ""; $count=0; }
}
?> 			
	 
</td>
	 </tr>
<tr>
    <td width="800" bgcolor="#ffffff" colspan="3" align="center">
<?php $__tkk1_author = mo_tkk1_author_info($arr['tkk1'], $arr['user']); ?>
	<IMG SRC="laysen/<?=htmlspecialchars($__tkk1_author['laysen'], ENT_QUOTES, 'UTF-8');?>">
<BR>
	(<?=$__tkk1_author['name'];?>)
	<BR>
	<?=$__tkk1_author['posit'];?>
	</td>
  </tr>
<tr>
    <td>
	

		<!-- Enable Comment -->
<?php  } ?>
<style type="text/css">
.no_scroll{
	overflow:hidden;
}
 </style>
 <table align="center" width="600" border="0" bgcolor="#E2FEC7" cellpadding="3" cellspacing="0" >
    <tr> 
      <td  align="center" valign="top" ><strong> 
<center><b>หัวหน้างานดำเนินการ</b></center></font>
<table width="600" align="center" border="0" bgcolor="#E0EEC8" cellspacing="0" cellpadding="0">
<TR>
<TD>
<input type="checkbox" name="COMMENT1"  id="chk1" VALUE="ผู้อำนวยการกลุ่ม" onclick="myoffice(this.checked, '1')" />ผู้อำนวยการกลุ่ม
<input type="checkbox" NAME="COMMENT1" id="chk2" VALUE="เลขานุการ"  onclick="myoffice(this.checked, '2')" />นำส่งเลขา
<input type="checkbox" name="COMMENT1"  id="chk3" VALUE="แก้ไข" onclick="myoffice(this.checked, '5')" />แก้ไข
</TD>
</TR>
</table>
<!--กำหนดเมนูย่อยของเมนู2-->
<div id="group1" style="display:none;">
<table width="100%"  border="0" bgcolor="#FFFFD5" cellspacing="0" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE odgroup='4' and status='1' ORDER BY level");
while ($arr['user'] = $db->fetch($res['user'])){
?>
<td align="left" width="50%"  valign="top">
<input type="radio" name="CATEGORY" value="<?=$arr['user']['id'];?>"><b> <?=$arr['user']['category_name'];?></b>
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


<!--กำหนดเมนูย่อยของเมนู2-->
<div id="group2" style="display:none;">
<table width="100%" border="0" bgcolor="#FFFFD5" cellspacing="0" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE raekha='9'  and status='1'");
while ($arr['user'] = $db->fetch($res['user'])){
?>
<td align="left"width="50%"  valign="top">
<input type="radio" name="CATEGORY" value="<?=$arr['user']['id'];?>"><b> <?=$arr['user']['category_name'];?></b>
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
<!--กำหนดเมนูย่อยของเมนู2-->
<div id="group3" style="display:none;">
<table width="100%"  border="0" bgcolor="#FFFFD5" cellspacing="3" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE raekha='9'  and status='1'");
while ($arr['user'] = $db->fetch($res['user'])){
?>
<td align="left"width="100%"  valign="top">
<input type="radio" name="CATEGORY" value="<?=$arr['user']['id'];?>"><b> <?=$arr['user']['category_name'];?></b>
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
<div id="group4" style="display:none;">
<table width="100%"  border="0" bgcolor="#FFFFD5" cellspacing="3" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE odpr='D2'  and status='1'");
while ($arr['user'] = $db->fetch($res['user'])){
?>
<td align="left"width="100%"  valign="top">
<input type="radio" name="CATEGORY" value="<?=$arr['user']['id'];?>"><b> <?=$arr['user']['category_name'];?></b>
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
<div id="group5" style="display:none;">
<table align="left"width="100%"  border="0" bgcolor="#FFFFD5" cellspacing="3" cellpadding="0">
<tr>
<td align="left"width="100%"  valign="top">
<input type="radio" name="CATEGORY" value="<?=$arr['tkk1']['posted'];?>"><b> เจ้าของเรื่อง</b>
</td></tr>
  </table>
  </div>

</tr>
	  <tr> 
      <td colspan="4"><div align="center">
<B><font color="#FF0000" size="2" face="MS Sans Serif">ความคิดเห็น</FONT> </B>
<BR>
<textarea cols="60" id="DETAIL" class="no_scroll" rows="5" class="ckeditor"  name="DETAIL" ></textarea>
</strong></p>
 <?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
?>
	<INPUT TYPE="hidden" NAME="LAYSEN1" VALUE="<?=$arr['user']['id'];?>" readonly style=\"color: #FF0000">	
	<INPUT TYPE="hidden" NAME="NAMECOM" VALUE="<?=$arr['user']['id'];?>" readonly style=\"color: #FF0000">
	<INPUT TYPE="submit" value=" บันทึก" name="submit">
	</div></td>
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
else if($_GET['op'] == "tkk1_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevel($_SESSION['user_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['tkk1'] = $db->select_query("SELECT * FROM ".TB_TKK1." WHERE id='".$value."' ");
			$arr['tkk1'] = $db->fetch($res['tkk1']);
			$db->del(TB_TKK1," id='".$value."' "); 

			@unlink("tkk1data/".$arr['tkk1']['post_date'].".txt");
			@unlink("tkk1icon/".$arr['tkk1']['post_date'].".jpg");
			@unlink("tkk1/".$arr['tkk1']['full_text']);
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=user&file=tkk1\"><B>กลับหน้า จัดการ</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk1_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLevel($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$db->del(TB_TKK1," id='".$_GET[id]."' ");
			$res['tkk1'] = $db->select_query("SELECT * FROM ".TB_TKK1." WHERE id='".$_GET['id']."' ");
			$arr['tkk1'] = $db->fetch($res['tkk1']);
			$db->del(TB_TKK1," id='".$_GET['id']."' "); 

			@unlink("tkk1data/".$arr['tkk1']['post_date'].".txt");
			@unlink("tkk1icon/".$arr['tkk1']['post_date'].".jpg");
			@unlink("tkk1/".$arr['tkk1']['full_text']);
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=tkk1\"><B>กลับหน้า จัดการขุมความรู้</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
?>
						<BR><BR>
					</TD>
				</TR>
			</TABLE>
			<BR><BR>
			<!-- Admin -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>