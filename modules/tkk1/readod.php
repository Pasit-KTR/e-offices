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
	if(document.myform.chk1.checked == false && document.myform.chk2.checked == false && document.myform.chk3.checked == false && document.myform.chk4.checked == false && document.myform.chk5.checked == false && document.myform.chk6.checked == false  && document.myform.chk7.checked == false && document.myform.chk8.checked == false && document.myform.chk9.checked == false && document.myform.chk10.checked == false )   
	{        
		alert('กรุณาเช็คเลือกสั่งการ ');       
		return false;    
	}    
}
//********************************************
</script>
<BR>
<TABLE cellSpacing="0" cellPadding="0" width="100%" height="500" border="0">
	<TBODY>
		<TR>
		<TD>
			<TABLE width="70%" align="center" cellSpacing="0" cellPadding="0" border="0" background="images/128.jpg">
			<TR>
				<TD>
<?php
if(isset($_GET['op']) && $_GET['op'] == "tkk1_edit" && isset($_GET['action']) && $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไข Database Edit
	if(CheckLevelUser($_SESSION['user_user'], $_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk1'] = $db->select_query("SELECT * FROM ".TB_TKK1." WHERE id='".intval($_GET['id'])."' ");
		$arr['tkk1'] = $db->fetch($res['tkk1']);
		$db->closedb();
		
		if (empty($_POST['CATEGORY'])){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		} else {
			//ทำการแก้ไขข้อมูลลงดาต้าเบส
			$comment3_val = isset($_POST['COMMENT3']) ? implode(",", $_POST['COMMENT3']) : "";
			
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$db->update_db(TB_TKK1, array(
				"category"=> $_POST['CATEGORY'],
				"comment3"=> $comment3_val,
				"comment2"=> isset($_POST['COMMENT2']) ? $_POST['COMMENT2'] : '',
				"comment1"=> isset($_POST['COMMENT1']) ? $_POST['COMMENT1'] : '',
				"comment_b"=> isset($_POST['COMMENT_B']) ? $_POST['COMMENT_B'] : '',			
				"namecom"=> isset($_POST['NAMECOM']) ? $_POST['NAMECOM'] : '',
				"update_date"=> TIMESTAMP,
				"enable_comment"=> "1"
			)," id=".intval($_GET['id']));
			$db->closedb();
		}

		$_GET['id'] = intval($_GET['id']);
		$comment3_val = isset($_POST['COMMENT3']) ? implode(",", $_POST['COMMENT3']) : "";

		//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->add_db(TB_TKK1_COMMENT, array(
			"tkk1_id"=> $_GET['id'],
			"detail"=> isset($_POST['DETAIL']) ? $_POST['DETAIL'] : '',
			"work"=> isset($_POST['WORK']) ? $_POST['WORK'] : '',
			"comment3"=> $comment3_val,
			"laysen1"=> isset($_POST['LAYSEN1']) ? $_POST['LAYSEN1'] : '',
			"post_date"=> TIMESTAMP
		));
		$db->closedb();
		
		$ProcessOutput = "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการผ่านหนังสือ เรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=tkk1&op=tkk1_read&category=".$arr['user']['id']."\">";
		$ProcessOutput .= "</CENTER><BR><BR>";
	} else {
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse;
	}
	echo $ProcessOutput;
}
else if(isset($_GET['op']) && $_GET['op'] == "tkk1_edit"){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if(CheckLevelUser($_SESSION['user_user'], $_GET['op'])){
		$_GET['id'] = intval($_GET['id']);
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk1'] = $db->select_query("SELECT * FROM ".TB_TKK1." WHERE id='".$_GET['id']."' ");
		$arr['tkk1'] = $db->fetch($res['tkk1']);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk1']['cat']."'  ");
		$arr['user'] = $db->fetch($res['user']);
		$db->closedb();

		//อ่านค่าจากไฟล์ Text เพื่อแก้ไข
		$Filetkk1Topic = DATA_DIR."/tkk1text/".$arr['tkk1']['post_date'].".txt";
		$TextContent = "";
		if(file_exists($Filetkk1Topic)) {
			$file_open = @fopen($Filetkk1Topic, "r");
			$TextContent = (is_resource($file_open) && ($__sz = (int)@filesize($Filetkk1Topic)) > 0 ? @fread($file_open, $__sz) : "");
			if (is_resource($file_open)) @fclose($file_open);
			$TextContent = stripslashes($TextContent);
		}
		
		$Detail = stripslashes(FixQuotes($TextContent));
?>

<FORM NAME="myform" METHOD="POST" ACTION="?name=tkk1&file=readod&op=tkk1_edit&action=edit&id=<?=$_GET['id'];?>" enctype="multipart/form-data" onSubmit="return checkregis()">
<TABLE width="70%" align="center" cellSpacing="0" cellPadding="0" border="0">
 <TR>
	<TD>
	<table width="100%" border="0" cellspacing="0" cellpadding="0">
   <tr> 
    <td width="70%"><IMG SRC="images/crut.png">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<FONT COLOR="#000000" size="5"><B>บันทึกข้อความ</B></FONT></td>
  </tr>
 <tr> 
    <td><FONT size="3"><B>ส่วนราชการ </B>&nbsp;&nbsp;<?=WEB_TITLE;?>&nbsp;&nbsp;<?=$arr['tkk1']['kom'];?></FONT></td>
  </tr>
<tr> 
    <td><FONT size="3"><B>ที่</B>..............................................................................<?php echo thainumDigit(ThaiTimeConvert($arr['tkk1']['post_date'],'2',''));?></td>
  </tr> 
  <tr> 
    <td><FONT size="3"><B>เรื่อง&nbsp;</B> <?php echo thainumDigit($arr['tkk1']['topic']);?></td>
  </tr> 
  <tr> 
    <td><FONT size="3"><B>เรียน&nbsp;&nbsp;</B> <?php echo thainumDigit($arr['tkk1']['num']);?></td>
  </tr> 
  <tr>
    <td width="850" colspan="3"><div class="mo-memo-body"><?php echo thainumDigit($Detail);?></div></td>
  </tr>
		<tr>
<td width="850" colspan="3" align="left">
<BR>
<?php if (function_exists('mo_tkk1_refs_render')) echo mo_tkk1_refs_render($arr['tkk1']['id']); ?>
<strong>เอกสารแนบ : </strong>
<?php
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['tkk1file'] = $db->select_query("SELECT * FROM ".TB_TKK1FILE." WHERE tkk1_id='".$arr['tkk1']['id']."'  ORDER BY id ASC");
	$count = 0;
	while($arr['tkk1file'] = $db->fetch($res['tkk1file']))
	{
		$str = $arr['tkk1file']['name'];
		$cutstr = substr($str,0,100);
		echo "<A HREF=\"".DATA_DIR."/tkk1/".$arr['tkk1file']['full_text']."\" target=\"_blank\" ><font color='blue'>".$cutstr." , </font></A>";
	}
?> 			
	 
</td>
	 </tr>
<tr>
    <td width="800" colspan="3" align="center">
		<?php
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['user_post'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk1']['posted']."'  ");
	$arr['user_post'] = $db->fetch($res['user_post']);
	$__tkk1_author = mo_tkk1_author_info($arr['tkk1'], $arr['user_post']);
?>
	<IMG SRC="laysen/<?=htmlspecialchars($__tkk1_author['laysen'], ENT_QUOTES, 'UTF-8');?>">
	<BR>
	(<?=$__tkk1_author['name'];?>)
	<BR>
	<?=$__tkk1_author['posit'];?>
<?php if($__tkk1_author['work'] == '3'){ ?>
	<?=$__tkk1_author['school'];?>
<?php } ?>
	</td>
  </tr>
  </table>	

<TABLE cellSpacing="0" cellPadding="0" width="800" border="0" align="center" >
<?php
if($arr['tkk1']['enable_comment']){
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['comment'] = $db->select_query("SELECT * FROM ".TB_TKK1_COMMENT." WHERE tkk1_id='".$arr['tkk1']['id']."' ORDER BY id ");
	$count=0;
	
	while($arr['comment'] = $db->fetch($res['comment'])){
		$res['user_comment'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['comment']['laysen1']."'  ");
		$arr['user_comment'] = $db->fetch($res['user_comment']);
		$__tkk1_signer = mo_tkk1_signer_info($arr['comment'], $arr['user_comment']);
?>	
	<TR>
	<TD><div align="center">
			<?php if($arr['comment']['detail']){ ?>
				<?php echo thainumDigit($arr['comment']['detail']);?><br>
			<?php } ?>
			<?php if($arr['comment']['comment']){ ?>
				<?php echo thainumDigit($arr['comment']['comment']);?><br>
			<?php } ?>
			<?php if($arr['comment']['comment3']){ ?>
				<?php echo thainumDigit($arr['comment']['comment3']);?><br>
			<?php } ?>
			<IMG SRC="laysen/<?=htmlspecialchars($__tkk1_signer['laysen'], ENT_QUOTES, 'UTF-8');?>">
			<br>
			(<?=($__tkk1_signer['name']);?>)<BR>
			
			<?php if($arr['comment']['work'] == ''){ ?>
				<?=($__tkk1_signer['posit']);?><BR>
			<?php } ?>
			
			<?php if($arr['comment']['work'] == '3'){ ?>
				<?=($__tkk1_signer['posit']);?><?=WEB_TITLE;?><BR>
			<?php } ?>
			
			<font color="blue"><?php echo thainumDigit("".ThaiTimeConvert($arr['comment']['post_date'],'','')." " );?></font>
		</div>
	</TD>
	</TR>
<?php
		$count++;
		if (($count%2) == 0) { 
			echo "</TR><TR><TD colspan='2' height='1' class='dotline'></TD></TR>"; 
			$count=0; 
		}
	}
	$db->closedb();
}
?>
</TABLE>
	
<table align="center" width="750" border="0" cellpadding="0" cellspacing="0" background="images/1234.jpg">
	<tr> 
		<td valign="top" align="center"><strong> 
			<center><b>ผู้บริหารดำเนินการต่อ</b></center><hr>
			<table width="770" border="0" cellspacing="0" cellpadding="0">
				<tr>
					<td align="left" valign="top">
						<INPUT TYPE="checkbox" NAME="COMMENT3[]" id="chk1" VALUE="ลงนามแล้ว" onclick="myoffice(this.checked, '1')" />
						<b> ลงนามแล้ว </b> 
						<INPUT TYPE="checkbox" NAME="COMMENT3[]" id="chk2" VALUE="ทราบ" onclick="myoffice(this.checked, '1')" />
						<b> ทราบ </b> 
						<INPUT TYPE="checkbox" NAME="COMMENT3[]" id="chk3" VALUE="ชอบ" onclick="myoffice(this.checked, '1')" />
						<b> ชอบ </b> 								
						<INPUT TYPE="checkbox" NAME="COMMENT3[]" id="chk4" VALUE="แจ้ง" onclick="myoffice(this.checked, '1')" />
						<b> แจ้ง </b> 
						<INPUT TYPE="checkbox" NAME="COMMENT3[]" id="chk5" VALUE="มอบ" onclick="myoffice(this.checked, '1')" />
						<b> มอบ </b> 
						<INPUT TYPE="checkbox" NAME="COMMENT3[]" id="chk6" VALUE="ลงนัด" onclick="myoffice(this.checked, '1')" />
						<b> ลงนัด </b>
						<INPUT TYPE="checkbox" NAME="COMMENT3[]" id="chk7" VALUE="อนุญาต" onclick="myoffice(this.checked, '1')" />
						<b> อนุญาต </b>
						<INPUT TYPE="checkbox" NAME="COMMENT3[]" id="chk8" VALUE="อนุมัติ" onclick="myoffice(this.checked, '1')" />
						<b> อนุมัติ </b> 
						<INPUT TYPE="checkbox" NAME="COMMENT3[]" id="chk9" VALUE="ไม่อนุมัติ" onclick="myoffice(this.checked, '1')" />
						<b> ไม่อนุมัติ </b>
						<INPUT TYPE="checkbox" NAME="COMMENT3[]" id="chk10" VALUE="ขอพบ" onclick="myoffice(this.checked, '1')" />
						<b> ขอพบ </b>
						<hr>
					</td>
				</tr>
				<tr> 
					<td colspan="4"><div align="center">
						<B><font color="#FF0000">ความคิดเห็น</FONT> </B><BR>
						<textarea cols="60" id="DETAIL" rows="5" class="ckeditor" name="DETAIL" ></textarea>
						</strong></p>
<?php
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user_current'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user_current'] = $db->fetch($res['user_current']);
?>
						<INPUT TYPE="hidden" NAME="CATEGORY" VALUE="<?=$arr['tkk1']['posted'];?>" readonly style="color: #FF0000;">	
						<INPUT TYPE="hidden" NAME="LAYSEN1" VALUE="<?=$arr['user_current']['id'];?>" readonly style="color: #FF0000;">	
<?php if($arr['user_current']['work'] == '2'){ ?>
						<INPUT TYPE="hidden" NAME="WORK" VALUE="4" readonly style="color: #FF0000;">	
<?php } ?>	
<?php if($arr['user_current']['odpr'] == 'D2'){ ?>
						<INPUT TYPE="hidden" NAME="WORK" VALUE="2" readonly style="color: #FF0000;">	
<?php } ?>	
						<INPUT TYPE="hidden" NAME="NAMECOM" VALUE="<?=$arr['user_current']['id'];?>" readonly style="color: #FF0000;">
						<INPUT TYPE="submit" value=" บันทึกเอกสาร" name="submit" style="background-color:#FFFF99;">
					</div></td>
				</tr>
			</table>
		</td>
	</tr>
</table>
</FORM>

<?php
	} else {
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse;
		echo $ProcessOutput;
	}
}
?>
					</TD>
				</TR>
			</TABLE>
			</TD>
        </TR>
      </TBODY>
    </TABLE>