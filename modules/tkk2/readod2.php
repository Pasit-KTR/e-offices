
<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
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
if(document.myform.rdo1.checked == false && document.myform.rdo2.checked == false && document.myform.rdo3.checked == false && document.myform.rdo4.checked == false && document.myform.rdo5.checked == false  )   
{        
alert('กรุณาเช็คเลือก 1 หัวข้อ ');       
return false;    
}    
//********************************************
}
</script>
	<TABLE cellSpacing=0 cellPadding=0 width=100% height=500 border=0>
      <TBODY>
        <TR>
		<TD Valign=top>
				<TABLE width="900" align=center cellSpacing=0 cellPadding=0 border=0 background="images/1234.jpg">
				<TR>
					<TD>
<?php 
if($_GET['op'] == "tkk2_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไข Database Edit
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
	//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_TKK2." WHERE id='".$_GET['id']."' ");
		$arr['tkk2'] = $db->fetch($res['tkk2']);
		$db->closedb ();
		
		if (!$_POST['CATEGORY'] ){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}
		//ทำการแก้ไขข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK2,array(
			"category"=>"$_POST[CATEGORY]",
			"sentback"=>"$_POST[SENTBACK]",
			"edit"=>"$_POST[EDIT]",
			"namecom"=>"$_POST[NAMECOM]",
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();

} else {
		//ทำการแก้ไขข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK2,array(
			"category"=>"$_POST[CATEGORY]",
			"sentback"=>"$_POST[SENTBACK]",
			"edit"=>"$_POST[EDIT]",
			"namecom"=>"$_POST[NAMECOM]",
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();
}
$_GET['id'] = intval($_GET['id']);
//ทำการเพิ่มข้อมูลลงดาต้าเบส
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$db->add_db(TB_TKK2_COMMENT,array(
	"tkk2_id"=>"$_GET[id]",
	"edit"=>"$_POST[EDIT]",
	"detail"=>"$_POST[DETAIL]",
	"work"=>"$_POST[WORK]",
    "laysen1"=>"$_POST[LAYSEN1]",
	"post_date"=>"".TIMESTAMP.""
));
$db->closedb ();

		
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการผ่านหนังสือ เรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=tkk2&op=tkk2_read&category=".$arr['user']['id']."\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk2_edit"){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if(CheckLevelUser($_SESSION['user_user'], $_GET['op'])){
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_TKK2." WHERE id='".$_GET['id']."' ");
		$arr['tkk2'] = $db->fetch($res['tkk2']);
		$db->closedb ();

		//อ่านค่าจากไฟล์ Text เพื่อแก้ไข
		$Filetkk2Topic = DATA_DIR."/tkk2text/".$arr['tkk2']['post_date'].".txt";
		$file_open = @fopen($Filetkk2Topic, "r");
		$TextContent = (is_resource($file_open) && ($__sz = (int)@filesize($Filetkk2Topic)) > 0 ? @fread($file_open, $__sz) : "");
		if (is_resource($file_open)) @fclose($file_open);
		$TextContent = stripslashes($TextContent);
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		?>

<FORM NAME="myform" METHOD=POST ACTION="?name=tkk2&file=readod&op=tkk2_edit&action=edit&id=<?=$_GET['id'];?>" enctype="multipart/form-data" onSubmit="return checkregis()">
<BR>
<TABLE width="850" align=center cellSpacing=0 cellPadding=0 border=0 bgcolor=#FFFFFF>
<?php 
$_GET['id'] = intval($_GET['id']);
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_TKK2." WHERE id='$_GET[id]' ");
$arr['tkk2'] = $db->fetch($res['tkk2']);
$db->closedb ();
{
	$Filetkk2Topic = DATA_DIR."/tkk2text/".$arr['tkk2']['post_date'].".txt";
	$file_open = @fopen($Filetkk2Topic, "r");
	$content = (is_resource($file_open) && ($__sz = (int)@filesize($Filetkk2Topic)) > 0 ? @fread($file_open, $__sz) : "");
	$Detail = stripslashes(FixQuotes($content));
?>
<TR>
<TD>
<table width="850" border="0" cellspacing="0" cellpadding="0">
 <tr> 
    <td width="850"colspan="3"><IMG SRC="images/crut.png">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<FONT COLOR="#000000" size=4><B>บันทึกข้อความ</B></FONT></td>
  </tr>
  <tr>
  <td colspan="3">
	<br>
	<B>ส่วนราชการ  </B><?=WEB_TITLE;?>
	<br>
	<B>ที่</B>..............................................................................<?php echo thainumDigit(ThaiTimeConvert($arr['tkk2']['post_date'],'1',''));?>
	<br>
	<B>เรื่อง </B> <?php echo thainumDigit($arr['tkk2']['topic']);?><hr /></td>
	</tr> 
	<tr>
	<td width="850"  colspan="3"><FONT COLOR="#000000" ><?=$Detail;?></FONT></td>
	</tr>
	<tr>
	<td width="850" colspan="3" align="left">
<?php 
					 if($arr['tkk2']['full_text']){ 	  
?>
<B><FONT COLOR="#000000" >เอกสารแนบ</B>
[<a href="data/tkk2/<?=$arr['tkk2']['full_text'];?>" target="_blank"><b>หนังสือนำ</b></A>]  
<?php  } else {echo "";}?>
<?php 
					 if($arr['tkk2']['full_texts']){ 	  
?>
[<a href="data/tkk2/<?=$arr['tkk2']['full_texts'];?>" target="_blank"><b>สิ่งที่ส่งมาด้วย 1</b></A>]  
<?php  } else {echo "";}?>
<?php 
					 if($arr['tkk2']['full_textu']){ 	  
?>
[<a href="data/tkk2/<?=$arr['tkk2']['full_textu'];?>" target="_blank"><b>สิ่งที่ส่งมาด้วย  2</b></A>]  
<?php  } else {echo "";}?>
<?php 
					 if($arr['tkk2']['full_texto']){ 	  
?>
[<a href="data/tkk2/<?=$arr['tkk2']['full_texto'];?>" target="_blank"><b>สิ่งที่ส่งมาด้วย  3</b></A>]</FONT>
<?php  } else {echo "";}?>
	 </td>
	 </tr>
<tr>
<tr>
    <td width="850"  colspan="3" align="center">
<?php //ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_TKK2." WHERE id='".$_GET['id']."' ");
		$arr['tkk2'] = $db->fetch($res['tkk2']);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk2']['laysen']."' ");
		$arr['user'] = $db->fetch($res['user']);
?>
	<IMG SRC="laysen/<?=$arr['user']['id'];?>.jpg">
	<BR>
	(<?=$arr['user']['category_name'];?>)
	<BR>
   <?=$arr['user']['posit'];?>
	<INPUT TYPE="hidden" NAME="CATEGORY" VALUE="<?=$arr['user']['id'];?>" readonly style=\"color: #FF0000">		
	</td>
  </tr>
<?php 
	}
	$db->closedb ();
?>
		<!-- Enable Comment -->
</td>
  </tr>
</table>	
					</TD>
				</TR>				
			</TABLE>
 <table align="center" width="850" border="0" cellpadding="0" cellspacing="0" bordercolor="#003300">
    <tr> 
<td  valign="top" align="center"><strong> 
	<center><b>ผอ.เขตพื้นที่การศึกษาดำเนินการต่อ</b></center>
	<table width="850" border="0" cellspacing="0" cellpadding="0">
                        <tr>
                          <td align="left"valign="top" bgcolor=#F0FFFF>
									<INPUT TYPE="radio" NAME="EDIT"   id="rdo1" VALUE="ทราบ" onclick="myoffice(this.checked, '1')" />
   <b> ทราบ </b> 
									<INPUT TYPE="radio" NAME="EDIT"  id="rdo2" VALUE="ชอบ" onclick="myoffice(this.checked, '1')" />
    <b>ชอบ </b> 								
									<INPUT TYPE="radio" NAME="EDIT" id="rdo3" VALUE="แจ้ง" onclick="myoffice(this.checked, '1')" />
   <b>แจ้ง</b> 
									<INPUT TYPE="radio" NAME="EDIT" id="rdo4" VALUE="มอบ" onclick="myoffice(this.checked, '1')" />
   <b>มอบ</b> 
									<INPUT TYPE="radio" NAME="EDIT" id="rdo5" VALUE="ลงนัด" onclick="myoffice(this.checked, '1')" />
   <b> ลงนัด </b>
 <hr>


						</td>
                        </tr>
						<tr><td>
						</td></tr>
                      </table>
  </td>
  </tr>
<tr> 
<td colspan="4"><div align="center">
<B><font color="#FF0000">ความคิดเห็น</FONT> </B>
<BR>
<textarea cols="50"  rows="3" class="ckeditor"  name="DETAIL" ></textarea>
</strong></p>
 <?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
?>
	<INPUT TYPE="hidden" NAME="NAMECOM" VALUE="<?=$arr['user']['id'];?>" readonly style=\"color: #FF0000">
	<INPUT TYPE="hidden" NAME="WORK" VALUE="2" readonly style=\"color: #FF0000">	
	<INPUT TYPE="hidden" NAME="LAYSEN1" VALUE="<?=$arr['user']['id'];?>" readonly style=\"color: #FF0000">	
	<INPUT TYPE="submit" value=" บันทึกเอกสาร" name="submit">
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
else if($_GET['op'] == "tkk2_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevel($_SESSION['user_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_TKK2." WHERE id='".$value."' ");
			$arr['tkk2'] = $db->fetch($res['tkk2']);
			$db->del(TB_TKK2," id='".$value."' "); 

			@unlink("tkk2data/".$arr['tkk2']['post_date'].".txt");
			@unlink("tkk2icon/".$arr['tkk2']['post_date'].".jpg");
			@unlink("tkk2/".$arr['tkk2']['full_text']);
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=user&file=tkk2\"><B>กลับหน้า จัดการ</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk2_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLevel($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$db->del(TB_TKK2," id='".$_GET[id]."' ");
			$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_TKK2." WHERE id='".$_GET['id']."' ");
			$arr['tkk2'] = $db->fetch($res['tkk2']);
			$db->del(TB_TKK2," id='".$_GET['id']."' "); 

			@unlink("tkk2data/".$arr['tkk2']['post_date'].".txt");
			@unlink("tkk2icon/".$arr['tkk2']['post_date'].".jpg");
			@unlink("tkk2/".$arr['tkk2']['full_text']);
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=tkk2\"><B>กลับหน้า จัดการขุมความรู้</B></A>";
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