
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
if(document.myform.rdo1.checked == false && document.myform.rdo2.checked == false && document.myform.rdo3.checked == false && document.myform.rdo4.checked == false && document.myform.rdo5.checked == false && document.myform.rdo6.checked == false  && document.myform.rdo7.checked == false && document.myform.rdo8.checked == false && document.myform.rdo9.checked == false )   
{        
alert('กรุณาเช็คเลือก 1 หัวข้อ ');       
return false;    
}    
//********************************************
}
</script>
<BR>
	<TABLE cellSpacing=0 cellPadding=0 width=100% height=500 border=0>
      <TBODY>
        <TR><TD>
				<TABLE width="70%" align=center cellSpacing=0 cellPadding=0 border=0 background="images/128.jpg">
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
		
		if (!$_POST['CATEGORY'] ){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();

		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK1,array(
			"category"=>"$_POST[CATEGORY]",
			"comment2"=>"$_POST[COMMENT2]",
			"comment1"=>"$_POST[COMMENT1]",
			"comment_b"=>"$_POST[COMMENT_B]",			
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
			"comment3"=>"".implode(",",$_POST['COMMENT3'])."",
			"comment2"=>"$_POST[COMMENT2]",
			"comment1"=>"$_POST[COMMENT1]",
			"comment_b"=>"$_POST[COMMENT_B]",			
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
	"work"=>"$_POST[WORK]",
	"comment3"=>"".implode(",",$_POST['COMMENT3'])."",
    "laysen1"=>"$_POST[LAYSEN1]",
	"post_date"=>"".TIMESTAMP.""
));
$db->closedb ();
		
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการผ่านหนังสือ เรียบร้อยแล้ว</B></FONT><BR><BR>";
	$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=tkk1&op=tkk1_read&category=".$arr['user']['id']."\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk1_edit"){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if(CheckLevelUser($_SESSION['user_user'], $_GET['op'])){
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk1'] = $db->select_query("SELECT * FROM ".TB_TKK1." WHERE id='".$_GET['id']."' ");
		$arr['tkk1'] = $db->fetch($res['tkk1']);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk1']['cat']."'  ");
		$arr['user'] = $db->fetch($res['user']);
		$db->closedb ();

		//อ่านค่าจากไฟล์ Text เพื่อแก้ไข
		$Filetkk1Topic = DATA_DIR."/tkk1text/".$arr['tkk1']['post_date'].".txt";
		$file_open = @fopen($Filetkk1Topic, "r");
		$TextContent = (is_resource($file_open) && ($__sz = (int)@filesize($Filetkk1Topic)) > 0 ? @fread($file_open, $__sz) : "");
		if (is_resource($file_open)) @fclose($file_open);
		$TextContent = stripslashes($TextContent);
		?>

<FORM NAME="myform" METHOD=POST ACTION="?name=tkk1&file=readod2&op=tkk1_edit&action=edit&id=<?=$_GET['id'];?>" enctype="multipart/form-data" onSubmit="return checkregis()">
<FORM NAME="form2" METHOD=POST ACTION="?name=tkk1&file=comment&id=<?=$_GET['id'];?>">
<TABLE width="80%" align=center cellSpacing=0 cellPadding=0 border=0>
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
	<table width="100%" border="0" cellspacing="0" cellpadding="0">
   <tr> 
    <td width=100%"><IMG SRC="images/crut.png">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<FONT COLOR="#000000" size=5><B>บันทึกข้อความ</B></FONT></td>
  </tr>
 <tr> 
    <td><FONT size=3><B>ส่วนราชการ </B>&nbsp;&nbsp;<?=WEB_TITLE;?>&nbsp;&nbsp;<?=$arr['tkk1']['kom'];?></FONT></td>
  </tr>
<tr> 
    <td><FONT size=3><B>ที่</B>..............................................................................<?php echo thainumDigit(ThaiTimeConvert($arr['tkk1']['post_date'],'2',''));?></td>
  </tr> 
  <tr> 
    <td><FONT size=3><B>เรื่อง&nbsp;</B> <?php echo thainumDigit($arr['tkk1']['topic']);?></td>
  </tr> 
  <tr> 
    <td><FONT size=3><B>เรียน&nbsp;&nbsp;</B> <?php echo thainumDigit($arr['tkk1']['num']);?></td>
  </tr> 
  <tr>
    <td width="850"  colspan="3"><div class="mo-memo-body"><?php echo thainumDigit($Detail);?></div></td>
  </tr>
		<tr>
<td width="850"  colspan="3" align="left">
<BR>
<?php if (function_exists('mo_tkk1_refs_render')) echo mo_tkk1_refs_render($arr['tkk1']['id']); ?>
&nbsp;&nbsp;เอกสารแนบ : 
<?php 
	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['tkk1file'] = $db->select_query("SELECT * FROM ".TB_TKK1FILE." WHERE tkk1_id='".$arr['tkk1']['id']."'  ORDER BY id ASC");
while($arr['tkk1file'] = $db->fetch($res['tkk1file']))
	{
?>	

<?php 
$str = $arr['tkk1file']['name'];
$cutstr = substr($str,0,100);
echo "<A HREF=\"".DATA_DIR."/tkk1/".$arr['tkk1file']['full_text']."\" target=\"_blank\" ><font color=blue>".$cutstr." , </font></A>";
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
    <td width="70%"  colspan="3" align="center">
		<?php 
	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk1']['posted']."'  ");
	$arr['user'] = $db->fetch($res['user']);
	$__tkk1_author = mo_tkk1_author_info($arr['tkk1'], $arr['user']);
?>
	<IMG SRC="laysen/<?=htmlspecialchars($__tkk1_author['laysen'], ENT_QUOTES, 'UTF-8');?>">
	<BR>
	(<?=$__tkk1_author['name'];?>)
	<BR>
	<?=$__tkk1_author['posit'];?>
<?php 
					 if($__tkk1_author['level']=='6'){ 	  
?>
<?=$__tkk1_author['school'];?>
<?php  }?>
	</td>
  </tr>
  </table>	
<TABLE cellSpacing=0 cellPadding=0 width=70% border=0 align="center" >
<?php 
if($arr['tkk1']['enable_comment']){
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['comment'] = $db->select_query("SELECT * FROM ".TB_TKK1_COMMENT." WHERE tkk1_id='".$arr['tkk1']['id']."'".mo_tkk1_cmt_visible()." ORDER BY id ");
	$count=0;
	while($arr['comment'] = $db->fetch($res['comment'])){

		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['comment']['laysen1']."'  ");
		$arr['user'] = $db->fetch($res['user']);
		$__tkk1_signer = mo_tkk1_signer_info($arr['comment'], $arr['user']);
	if ($count==0) { echo "<TR>"; }
?>	
	<TR>
	<TD><div align="center">
			<?php 
					 if($arr['comment']['comment3']){ 	  
			?>
				<?php echo thainumDigit($arr['comment']['comment3']);?>
			<br>
		<?php  }?>
			<?php 
					 if($arr['comment']['detail']){ 	  
			?>
				<?php echo thainumDigit($arr['comment']['detail']);?>
			<br>
<?php  }?>
			<?php 
					 if($arr['comment']['comment']){ 	  
			?>
				<?php echo thainumDigit($arr['comment']['comment']);?>
			<br>
		<?php  }?>
			<IMG SRC="laysen/<?=htmlspecialchars($__tkk1_signer['laysen'], ENT_QUOTES, 'UTF-8');?>">
			<br>
				(<?=($__tkk1_signer['name']);?>)
				<BR>
<?php 
					 if($arr['comment']['work']==''){ 	  
?>
				<?=($__tkk1_signer['posit']);?>
				<BR>
<?php  }?>
<?php 
					 if($arr['comment']['work']=='3'){ 	  
?>
	
				<?=($__tkk1_signer['posit']);?><?=WEB_TITLE;?>
				<BR>
<?php  }?>
				<font color=blue><?php echo thainumDigit("".ThaiTimeConvert($arr['comment']['post_date'],'','')." " );?></font>

			</TD>
			</TR>
						</TABLE>
<?php 
$count++;
if (($count%2) == 0) { echo "</TR><TR><TD colspan=2 height=\"1\" class=\"dotline\"></TD></TR>"; $count=0; }
}
$db->closedb ();
//จบการแสดงข่าวสาร
?>
<?php }?>	<?php }?>	
 <table align="center" width="100%" border="0" cellpadding="0" cellspacing="0" background="images/1234.jpg">
    <tr> 
<td  valign="top" align="center"><strong> 
	<center><b>รักษาราชการแทน ผอ.เขตพื้นที่การศึกษาดำเนินการต่อ</b></center><hr>
	<table width="100%" border="0" cellspacing="0" cellpadding="0">
                        <tr>
                          <td align="left"valign="top">
									<INPUT TYPE="checkbox" NAME="COMMENT3[]"   id="rdo1" VALUE="ทราบ" onclick="myoffice(this.checked, '1')" />
   <b> ทราบ </b> 
									<INPUT TYPE="checkbox" NAME="COMMENT3[]"  id="rdo2" VALUE="ชอบ" onclick="myoffice(this.checked, '1')" />
    <b>ชอบ </b> 								
									<INPUT TYPE="checkbox" NAME="COMMENT3[]" id="rdo3" VALUE="แจ้ง" onclick="myoffice(this.checked, '1')" />
   <b>แจ้ง</b> 
									<INPUT TYPE="checkbox" NAME="COMMENT3[]" id="rdo4" VALUE="มอบ" onclick="myoffice(this.checked, '1')" />
   <b>มอบ</b> 
									<INPUT TYPE="checkbox" NAME="COMMENT3[]" id="rdo5" VALUE="ลงนัด" onclick="myoffice(this.checked, '1')" />
   <b> ลงนัด </b>
									<INPUT TYPE="checkbox" NAME="COMMENT3[]"  id="rdo6" VALUE="อนุญาต" onclick="myoffice(this.checked, '1')" />
   <b> อนุญาต </b>
									 <INPUT TYPE="checkbox" NAME="COMMENT3[]"  id="rdo7" VALUE="อนุมัติ" onclick="myoffice(this.checked, '1')" />
 <b>อนุมัติ  </b> 
									<INPUT TYPE="checkbox" NAME="COMMENT3[]"  id="rdo8" VALUE="ไม่อนุมัติ" onclick="myoffice(this.checked, '1')" />
<b>ไม่อนุมัติ  </b>
									<INPUT TYPE="checkbox" NAME="COMMENT3[]" id="rdo9" VALUE="ขอพบ" onclick="myoffice(this.checked, '1')" />
<b>ขอพบ  </b>
<br>
				<A HREF="?name=tkk1&file=readfour&op=tkk1_edit&id=<?php  echo $arr['tkk1']['id'];?>"><IMG SRC="myoffice/100.png"align="absmiddle"> <b><font color=blue>เสนอ ผ.อ.สพท.</font></b></A>
 <hr>
  </td>
  </tr>
	  <tr> 
      <td colspan="4"><div align="center">
<B><font color="#FF0000">ความคิดเห็น</FONT> </B>
<BR>
<textarea cols="60" id="DETAIL" rows="5" class="ckeditor"  name="DETAIL" ></textarea>
</strong></p>
<?php 
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
?>
<INPUT TYPE="hidden" NAME="CATEGORY" VALUE="<?=$arr['tkk1']['posted'];?>" readonly style=\"color: #FF0000">	
	<INPUT TYPE="hidden" NAME="LAYSEN1" VALUE="<?=$arr['user']['id'];?>" readonly style=\"color: #FF0000">	
	<INPUT TYPE="hidden" NAME="WORK" VALUE="2" readonly style=\"color: #FF0000">	
	<INPUT TYPE="hidden" NAME="NAMECOM" VALUE="<?=$arr['user']['id'];?>" readonly style=\"color: #FF0000">
	<INPUT TYPE="submit" value=" บันทึกเอกสาร" name="submit"style="background-color:#FFFF99">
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

?>
					</TD>
				</TR>
			</TABLE>
			<!-- Admin -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>