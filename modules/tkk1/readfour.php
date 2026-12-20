<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<link href="style_web.css" rel="stylesheet" type="text/css" />
<script type="text/javascript">
function myoffice(val, group_num)
{
var g = document.getElementById("group"+group_num+"");
if(val==true)
{
	if (g) {
		g.style.display="";
		var cats = g.querySelectorAll('input[name="CATEGORY"]');
		if (cats.length === 1) cats[0].checked = true;
		var rdo = document.getElementById("rdo"+group_num);
		if (rdo) rdo.checked = true;
	}
}
else
{
	if (g) {
		g.style.display="none";
		var cats = g.querySelectorAll('input[name="CATEGORY"]');
		for (var i = 0; i < cats.length; i++) cats[i].checked = false;
	}
}

}
</script>
<script language="JavaScript">

//******************************************
function checkregis() {
if(document.myform.chk1.checked == false && document.myform.chk2.checked == false )   
{        
alert('กรุณาเช็คเลือกชื่อ ');       
return false;    
}
if(document.myform.rdo1.checked == false && document.myform.rdo2.checked == false )   
{        
alert('กรุณาเช็คลายเซ็น...... ');       
return false;    
}    
//********************************************
}
</script>
<TABLE cellSpacing=0 cellPadding=0 width=1005 height=500 border=0>
      <TBODY>
        <TR>
          <TD  vAlign=top>
		  <BR>
				<TABLE width="800" align=center cellSpacing=0 cellPadding=0 border=0 background="images/128.jpg">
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
			"comment1"=>"$_POST[COMMENT1]",
			"comment2"=>"$_POST[COMMENT2]",	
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
			"comment1"=>"$_POST[COMMENT1]",
			"comment2"=>"$_POST[COMMENT2]",	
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
<FORM NAME="myform" METHOD=POST ACTION="?name=tkk1&file=readtree&op=tkk1_edit&action=edit&id=<?=$_GET['id'];?>" enctype="multipart/form-data" onSubmit="return checkregis()">
<?php 
$_GET['id'] = intval($_GET['id']);
//แสดงข่าวสาร/ประชาสัมพันธ์ 
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk1'] = $db->select_query("SELECT * FROM ".TB_TKK1." WHERE id='$_GET[id]' ");
		$arr['tkk1'] = $db->fetch($res['tkk1']);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk1']['cat']."'  ");
		$arr['user'] = $db->fetch($res['user']);
		$db->closedb ();
{
	$Filetkk1Topic = DATA_DIR."/tkk1text/".$arr['tkk1']['post_date'].".txt";
	$file_open = @fopen($Filetkk1Topic, "r");
	$content = (is_resource($file_open) && ($__sz = (int)@filesize($Filetkk1Topic)) > 0 ? @fread($file_open, $__sz) : "");
	$Detail = stripslashes(FixQuotes($content));
	if (function_exists('mo_sec_sanitize_html')) $Detail = mo_sec_sanitize_html($Detail);
?>
<table width="800" border="0" cellspacing="0" cellpadding="0">
   <tr> 
		<td width="100%"><IMG SRC="images/crut.png"></td>
	</tr>
	<tr> 
		<td width="100%" align="center"><B><FONT COLOR="#000000" size=4>บันทึกข้อความ</FONT></B></td>
  </tr>
  <tr> 
		<td><BR>
		<B>ส่วนราชการ  </B><?=$arr['tkk1']['kom'];?>   <?=WEB_TITLE;?>
		<br>
		<B>ที่</B>..............................................................................<?php echo thainumDigit(ThaiTimeConvert($arr['tkk1']['post_date'],'1',''));?>
		<br>
		<B>เรื่อง </B> <?php echo thainumDigit($arr['tkk1']['topic']);?><hr /></td>
	</tr> 
	<tr>
		<td width="100%" "  colspan="3"><div class="mo-memo-body"><?php echo thainumDigit($Detail);?></div></td>
	</tr>
	<tr>
		<td width="100%"  colspan="3" align="left">
		รายการเอกสาร : 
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
		
<?php if (function_exists('mo_tkk1_refs_render')) echo mo_tkk1_refs_render($arr['tkk1']['id']); ?>
</td>
	</tr>
	<tr>
		<td width="100%"  colspan="3" align="center">
<?php 
	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk1']['posted']."'  ");
	$arr['user'] = $db->fetch($res['user']);
	$__tkk1_author = mo_tkk1_author_info($arr['tkk1'], $arr['user']);
?>
	(<?=$__tkk1_author['name'];?>)
	<BR>
	<?=$__tkk1_author['posit'];?>
<?php 
	if($__tkk1_author['work']=='3'){ 	  
?>
<?=WEB_PROVINCE;?>
<?php  }?>
	</td>
  </tr>
  </table>
<?php 
if($arr['tkk1']['enable_comment']){
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
	//Check Comment
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['comment'] = $db->select_query("SELECT * FROM ".TB_TKK1_COMMENT." WHERE tkk1_id='".$arr['tkk1']['id']."'".mo_tkk1_cmt_visible()." ORDER BY id DESC    ");
		$count=0;
		while($arr['comment'] = $db->fetch($res['comment'])){
			$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['comment']['laysen1']."'  ");
			$arr['user'] = $db->fetch($res['user']);
			$__tkk1_signer = mo_tkk1_signer_info($arr['comment'], $arr['user']);
			$count  ++;
?>
<table width="100%"  align="center" border="0"  cellspacing="0" cellpadding="0">
	<tr>
		<td align="center">
		<?php 
					 if($arr['comment']['comment3']){ 	  
		?>
					<?=($arr['comment']['comment3']);?>
					<br>
		<?php  }?>
		<?php 
					 if($arr['comment']['detail']){ 	  
		?>
				<?php echo thainumDigit($arr['comment']['detail']);?>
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
		<font color=blue><?php echo thainumDigit("".ThaiTimeConvert($arr['comment']['post_date'],'','')." " );?></font>
			</td>
		</tr>
</table>
<?php 
}
?>	

<?php 
	}
	$db->closedb ();
?>

<?php  } ?>
 <table align="center" width="500" border="0" cellpadding="0" cellspacing="0"  background="images/1234.jpg">
    <tr> 
		<td align="center" valign="top"><br><b>รอง ผอ.สพท.เลือกดำเนินการ</b>
		<br>
		<table width="500" align="center" border="0"  cellspacing="0" cellpadding="0">
<?php
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$mo_dir_target = mo_active_director_target($db);
$db->closedb();
?>
			<tr>
				<td>
				<input type="checkbox" name="COMMENT1"  id="chk1" VALUE="<?=htmlspecialchars($mo_dir_target['label_type'], ENT_QUOTES, 'UTF-8');?>"  onclick="myoffice(this.checked, '1')" />เสนอผู้อำนวยการ/รักษาการ
				<input type="checkbox" name="COMMENT1"  id="chk2" VALUE="แก้ไข" onclick="myoffice(this.checked, '2')" />กลับไปแก้ไข
				</td>
			</tr>
	</table>
<!--กำหนดเมนูย่อยของเมนู1-->
<div id="group1" style="display:none;">
<table  width="100%" align="rigth" border="0" cellspacing="0" cellpadding="0">
<tr>
<td width="100%"  align="left" valign="top" style="padding:6px 0;">
<?php if ($mo_dir_target['id'] > 0): ?>
<input type="radio" name="CATEGORY" value="<?=intval($mo_dir_target['id']);?>" style="display:none;">
<span>จะเสนอไปยังผู้ปฏิบัติหน้าที่ปัจจุบันอัตโนมัติ: <b style="color:#0b5cad;"><?=htmlspecialchars($mo_dir_target['name'], ENT_QUOTES, 'UTF-8');?></b> (<?=htmlspecialchars($mo_dir_target['role_text'], ENT_QUOTES, 'UTF-8');?>)</span><br>
<?php else: ?>
<span style="color:#dc2626;">ไม่พบข้อมูลผู้ปฏิบัติหน้าที่ ผอ./รักษาการ กรุณาตั้งค่าที่เมนูจัดการการปฏิบัติราชการ</span><br>
<?php endif; ?>
<INPUT TYPE="radio" NAME="WORK" id="rdo1" VALUE="3" readonly style="color: #FF0000">	<b>	ลายเซ็นรอง</b>
</td>
</tr>
</table>
</div>
<!--กำหนดเมนูย่อยของเมนู2-->
<div id="group2" style="display:none;">
<table width="100%" align="left" border="0" cellspacing="0" cellpadding="0">
<tr><td align="left">
<input type="radio" name="CATEGORY" value="<?=$arr['tkk1']['posted'];?>"><b> เจ้าของเรื่อง </b>
</td></tr>
<tr><td align="left">
 <?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
?>
<INPUT TYPE="radio" NAME="WORK" id="rdo2" VALUE="3" readonly style=\"color: #FF0000">	<b>	ลายเซ็นรอง</b>
</td>
</tr>
</table>
</div>
</td>
</tr>
<tr> 
 <td  colspan="4"><div align="center">
<B><font color="#FF0000">ความคิดเห็น</FONT> </B>
<BR>
<textarea cols="60" id="DETAIL" rows="5" class="ckeditor"  name="DETAIL" ></textarea>
 <?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
$arr['user'] = $db->fetch($res['user']);
?>
<INPUT TYPE="hidden" NAME="LAYSEN1" VALUE="<?=$arr['user']['id'];?>" readonly style=\"color: #FF0000">
<INPUT TYPE="hidden" NAME="NAMECOM" VALUE="<?=$arr['user']['category_name'];?> " readonly style=\"color: #FF0000">
<BR>
<INPUT TYPE="submit" value=" บันทึกเอกสาร" name="submit"> 
	</div>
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
?>
					</TD>
				</TR>
			</TABLE>
		  </TD>
        </TR>
      </TBODY>
    </TABLE>