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
if(document.myform.chk1.checked == false && document.myform.chk2.checked == false  )   
{        
alert('กรุณาเช็คเลือก 1 หัวข้อ ');       
return false;    
}

//********************************************
}
</script>
	<TABLE cellSpacing=0 cellPadding=0 width=100% height=450 border=0>
      <TBODY>
        <TR>
          <TD vAlign=top align=center><B>แก้ไขลงทะเบียนรับหนังสือนอกระบบ</B>
		  <!-- user -->
				<TABLE width="800" align=center background="images/1234.jpg"cellSpacing=0 cellPadding=0 border=0>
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
       		$FILE = $_FILES['files1'];
			$FILE = $_FILES['files2'];
			$FILE = $_FILES['files3'];
			$FILE = $_FILES['files4'];
		if (!$_POST['CATEGORY']){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}

//======================================================== BEGIN ===== UPLOAD 1 ============
 if($_FILES["files1"]["tmp_name"] != "")
{
			$upload = $_FILES["files1"]["tmp_name"];
			$upload_file = $_FILES["files1"]["type"];
			require 'includes/gen_file_name.php';
			$upload_time=$gen_file_name;
//ตรวจสอบชนิดของไฟล์
	if (( $upload_file!="application/pdf" ) AND ($upload_file!="application/msword") AND ($upload_file!="application/vnd.ms-excel") AND ($upload_file!="application/vnd.openxmlformats-officedocument.wordprocessingml.document") AND ($upload_file!="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet") AND  ($upload_file!="application/x-zip-compressed")AND ($upload_file!="application/octet-stream")){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณาใช้ไฟล์ .pdf .doc .xls .zip ')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}

#แปลงนามสกุล และทำการ upload
if( $upload_file == "application/pdf" )
				{
						$filename = $upload_name.".pdf";
				}
if( $upload_file == "application/msword" )
				{
						$filename = $upload_name.".doc";
				}
		if( $upload_file == "application/vnd.openxmlformats-officedocument.wordprocessingml.document" )
				{
						$filename = $upload_name.".docx";
				}
				if( $upload_file == "application/vnd.ms-excel" )
				{
						$filename = $upload_name.".xls";
				}
				if( $upload_file == "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" )
				{
						$filename = $upload_name.".xlsx";
				}
				if( $upload_file == "application/x-zip-compressed" )
				{
						$filename = $upload_name.".zip";
				}

							if( $upload_file == "application/octet-stream" )
				{
						$filename = $upload_name.".rar";
				}
				$new1_upload = $upload_time.$filename;
copy($_FILES["files1"]["tmp_name"], DATA_DIR."/tkk2/$new1_upload");		
//======================================================== END ======= UPLOAD 4 ============
  if($_FILES["files2"]["tmp_name"] != "")
{
			$upload = $_FILES["files2"]["tmp_name"];
			$upload_file = $_FILES["files2"]["type"];
			require 'includes/gen_file_name.php';
			$upload_time=$gen_file_name;
//ตรวจสอบชนิดของไฟล์
		if (( $upload_file!="application/pdf" ) AND ($upload_file!="application/msword") AND ($upload_file!="application/vnd.ms-excel") AND ($upload_file!="application/vnd.openxmlformats-officedocument.wordprocessingml.document") AND ($upload_file!="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet") AND  ($upload_file!="application/x-zip-compressed")AND ($upload_file!="application/octet-stream")){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณาใช้ไฟล์ .pdf .doc .xls .zip ')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}
#แปลงนามสกุล และทำการ upload
if( $upload_file == "application/pdf" )
				{
						$filename = $upload_name.".pdf";
				}
if( $upload_file == "application/msword" )
				{
						$filename = $upload_name.".doc";
				}
		if( $upload_file == "application/vnd.openxmlformats-officedocument.wordprocessingml.document" )
				{
						$filename = $upload_name.".docx";
				}
				if( $upload_file == "application/vnd.ms-excel" )
				{
						$filename = $upload_name.".xls";
				}
				if( $upload_file == "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" )
				{
						$filename = $upload_name.".xlsx";
				}
				if( $upload_file == "application/x-zip-compressed" )
				{
						$filename = $upload_name.".zip";
				}
					if( $upload_file == "application/octet-stream" )
				{
						$filename = $upload_name.".rar";
				}
					$new2_upload = $upload_time.$filename;
			
copy($_FILES["files2"]["tmp_name"], DATA_DIR."/tkk2/$new2_upload");		
//======================================================== BEGIN ===== UPLOAD 3 ============
 if($_FILES["files3"]["tmp_name"] != "")
{
			$upload = $_FILES["files3"]["tmp_name"];
			$upload_file = $_FILES["files3"]["type"];
			require 'includes/gen_file_name.php';
			$upload_time=$gen_file_name;
//ตรวจสอบชนิดของไฟล์
		if (( $upload_file!="application/pdf" ) AND ($upload_file!="application/msword") AND ($upload_file!="application/vnd.ms-excel") AND ($upload_file!="application/vnd.openxmlformats-officedocument.wordprocessingml.document") AND ($upload_file!="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet") AND  ($upload_file!="application/x-zip-compressed")AND ($upload_file!="application/octet-stream")){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณาใช้ไฟล์ .pdf .doc .xls .zip ')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}
#แปลงนามสกุล และทำการ upload
if( $upload_file == "application/pdf" )
				{
						$filename = $upload_name.".pdf";
				}
if( $upload_file == "application/msword" )
				{
						$filename = $upload_name.".doc";
				}
		if( $upload_file == "application/vnd.openxmlformats-officedocument.wordprocessingml.document" )
				{
						$filename = $upload_name.".docx";
				}
				if( $upload_file == "application/vnd.ms-excel" )
				{
						$filename = $upload_name.".xls";
				}
				if( $upload_file == "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" )
				{
						$filename = $upload_name.".xlsx";
				}
				if( $upload_file == "application/x-zip-compressed" )
				{
						$filename = $upload_name.".zip";
				}
					if( $upload_file == "application/octet-stream" )
				{
						$filename = $upload_name.".rar";
				}
						$new3_upload = $upload_time.$filename;
			
copy($_FILES["files3"]["tmp_name"], DATA_DIR."/tkk2/$new3_upload");		
//======================================================== BEGIN ===== UPLOAD 4 ============
 if($_FILES["files4"]["tmp_name"] != "")
{
			$upload = $_FILES["files4"]["tmp_name"];
			$upload_file = $_FILES["files4"]["type"];
			require 'includes/gen_file_name.php';
			$upload_time=$gen_file_name;
//ตรวจสอบชนิดของไฟล์
	if (( $upload_file!="application/pdf" ) AND ($upload_file!="application/msword") AND ($upload_file!="application/vnd.ms-excel") AND ($upload_file!="application/vnd.openxmlformats-officedocument.wordprocessingml.document") AND ($upload_file!="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet") AND  ($upload_file!="application/x-zip-compressed")AND ($upload_file!="application/octet-stream")){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณาใช้ไฟล์ .pdf .doc .xls .zip ')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}
#แปลงนามสกุล และทำการ upload
if( $upload_file == "application/pdf" )
				{
						$filename = $upload_name.".pdf";
				}
if( $upload_file == "application/msword" )
				{
						$filename = $upload_name.".doc";
				}
		if( $upload_file == "application/vnd.openxmlformats-officedocument.wordprocessingml.document" )
				{
						$filename = $upload_name.".docx";
				}
				if( $upload_file == "application/vnd.ms-excel" )
				{
						$filename = $upload_name.".xls";
				}
				if( $upload_file == "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" )
				{
						$filename = $upload_name.".xlsx";
				}
				if( $upload_file == "application/x-zip-compressed" )
				{
						$filename = $upload_name.".zip";
				}
					if( $upload_file == "application/octet-stream" )
				{
						$filename = $upload_name.".rar";
				}
							$new4_upload = $upload_time.$filename;
			
copy($_FILES["files4"]["tmp_name"], DATA_DIR."/tkk2/$new4_upload");		
//======================================================== END ======= UPLOAD 4 ============
}
}
}

		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK2,array(
			"category"=>"$_POST[CATEGORY]",
			"tabain"=>"$_POST[TABAIN]",
			"topic"=>"$_POST[TOPIC]",
			"date"=>"$_POST[DATE]",
			"group_ska"=>"$_POST[GROUP_SKA]",
			"namecom"=>"$_POST[NAMECOM]",
			"edit"=>"$_POST[EDIT]",
			"sentback"=>"$_POST[SENTBACK]",
			"update_date"=>"".TIMESTAMP."",
			"full_text"=>"$new1_upload",
			"full_texts"=>"$new2_upload",
			"full_textu"=>"$new3_upload",
			"full_texto"=>"$new4_upload",
			"enable_comment"=>"0"
		)," id=$_GET[id] ");
		$db->closedb ();

} else {
		//ทำการแก้ไขข้อมูลลงดาต้าเบส
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK2,array(
			"category"=>"$_POST[CATEGORY]",
			"tabain"=>"$_POST[TABAIN]",
			"topic"=>"$_POST[TOPIC]",
			"date"=>"$_POST[DATE]",
			"group_ska"=>"$_POST[GROUP_SKA]",
			"namecom"=>"$_POST[NAMECOM]",
			"edit"=>"$_POST[EDIT]",
			"sentback"=>"$_POST[SENTBACK]",
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"0"
		)," id=$_GET[id] ");
		$db->closedb ();
}
	
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการจัดเก็บ เรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=tkk2&category=".$arr['user']['id']."\"><B>กลับหน้าหลักเอกสาร</B></A>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"2 ;url=?name=tkk2&file=sarabanarea&op=tkk2_read&category=".$arr['user']['id']."\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk2_edit"){
	//////////////////////////////////////////// กรณีแก้ไข Form
if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_TKK2." WHERE id='".$_GET['id']."' ");
		$arr['tkk2'] = $db->fetch($res['tkk2']);
		$db->closedb ();
	//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		?>
<TABLE width="100%" align="center" cellSpacing=0 cellPadding=0 border=0>
<?php 
$_GET['id'] = intval($_GET['id']);
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_TKK2." WHERE id='".$_GET['id']."' ");
$arr['tkk2'] = $db->fetch($res['tkk2']);
$db->closedb ();
{	
?>
<FORM NAME="myform" METHOD=POST ACTION="?name=tkk2&file=sentgroupedit&op=tkk2_edit&action=edit&id=<?=$_GET['id'];?>" enctype="multipart/form-data">
<table width="700"  align="center"border="0" cellspacing="0" cellpadding="0">
	 <tr>
    <td width="200" > <IMG SRC="images/crut.png"></td>
	<td width="500"></td>
	</tr>
	 <tr>
    <td width="200" align="right"> เลขทะเบียน : </td>
	<td width="500">
	<INPUT TYPE="text" NAME="TABAIN" VALUE="<?php echo $arr['tkk2']['tabain'];?>"style="background-color:#FFFF99">
	</td>
	</tr>
	 <tr>
    <td width="200" align="right"> เรื่อง : </td>
	<td width="500">
	<INPUT TYPE="text" NAME="TOPIC" size="70"VALUE="<?=$arr['tkk2']['topic'];?>"style="background-color:#FFFF99">
	</td>
	</tr>
 <tr>
    <td width="200" align="right"> ลงวันที่ : </td>
	<td width="500">
<input type="date" name="DATE" value="<?=$arr['tkk2']['date'];?>" class="form-control form-control-sm d-inline-block" style="width:auto;background-color:#FFFF99">
	</td>
	</tr>
<tr> 
    <td height="22" align="right" valign="top"><strong>ถึงกลุ่ม :</strong></td>
    <td align="left" valign="top">
<select NAME="GROUP_SKA"style="background-color:#FFFF99">
<option value=""></option>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['category'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE status='1' ORDER BY id ");
while ($arr['category'] = $db->fetch($res['category'])){
	   echo "<option value=\"".$arr['category']['id']."\"";
	   echo ">".$arr['category']['category_name']."</option>";
}
$db->closedb ();
?>
</select>
	</td>
  </tr>
 <tr>
    <td width="200" align="right"> เอกสารแนบ : </td>
	<td width="500">
<?php 
					 if($arr['tkk2']['full_text']){ 	  
?>
<a href="data/tkk2/<?=$arr['tkk2']['full_text'];?>"><b>หนังสือนำ</b></A>
		  <?php  } else {
		 echo "ไม่มีเอกสารแนบ";
	 }?>
	 <?php 
					 if($arr['tkk2']['full_texts']){ 	  
?>
<a href="data/tkk2/<?=$arr['tkk2']['full_texts'];?>"><b>เอกสารแนบ 1</b></A>
		  <?php  } else {
		 echo "";
	 }?>
	 <?php 
					 if($arr['tkk2']['full_textu']){ 	  
?>
<a href="data/tkk2/<?=$arr['tkk2']['full_textu'];?>"><b>เอกสารแนบ 2</b></A>
		  <?php  } else {
		 echo "";
	 }?>
	 <?php 
					 if($arr['tkk2']['full_texto']){ 	  
?>
<a href="data/tkk2/<?=$arr['tkk2']['full_texto'];?>"><b>เอกสารแนบ 3</b></A>
		  <?php  } else {
		 echo "";
	 }?>
	 </td>
  </tr>
	 <tr>
    <td width="200" align="right"valign="top"> นำส่ง : </td>
	<td width="500" align="left">
<table width="500"   border="0"cellspacing="0" cellpadding="0">
<TR>
<TD width="500">
<input type="checkbox"  NAME="EDIT" VALUE="จัดเก็บ"  id="chk1"   onclick="myoffice(this.checked, '1')" />ธุรการกลุ่ม
<input type="checkbox" NAME="EDIT" VALUE="จัดเก็บ" id="chk2"   onclick="myoffice(this.checked, '2')" /><font color=red>ผู้อำนวยการกลุ่ม</font>
<input type="checkbox"  NAME="EDIT" VALUE="เสนอแฟ้ม" id="chk3" onclick="myoffice(this.checked, '3')" />เลขานุการ
<input type="checkbox"  NAME="EDIT" VALUE="จัดเก็บ" id="chk4" onclick="myoffice(this.checked, '4')" />เจ้าหน้าที่ในกลุ่ม
</TD>
</TR>
</table>
<div id="group1" style="display:none;">
<table width="500"   border="0" bgcolor="#FFFFD5" cellspacing="0" cellpadding="0">
<tr>

<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE turakan='7' and status='1' or work='8' and status='1'ORDER by id");
while ($arr['user'] = $db->fetch($res['user'])){

$res['category'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE id='".$arr['user']['working']."' ");
$arr['category'] = $db->fetch($res['category']);
?>
<td width="50%"  valign="top">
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
<!--กำหนดเมนูย่อยของมนู2-->
<div id="group2" style="display:none;">
<table width="500"  border="0"  bgcolor="#FFFFD5" cellspacing="0" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE odgroup='4'  and status='1' ORDER by id");
while ($arr['user'] = $db->fetch($res['user'])){

$res['category'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE id='".$arr['user']['working']."' ");
$arr['category'] = $db->fetch($res['category']);
?>
<td width="50%"  valign="top">
<input type="radio" name="CATEGORY" id="v8" value="<?=$arr['user']['id'];?>"><b> <?=$arr['user']['category_name'];?></b>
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
<!--กำหนดเมนูย่อยของมนู2-->
<div id="group3" style="display:none;">
<table width="500"  align="center" border="0"  bgcolor="#FFFFD5" cellspacing="0" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE raekha='9' and status='1' ");
while ($arr['user'] = $db->fetch($res['user'])){
?>
<td width="35%"  valign="top">
<input type="radio" name="CATEGORY" id="v8" value="<?=$arr['user']['id'];?>"><b> <?=$arr['user']['category_name'];?></b>
<?php 
$count++;

if (($count%2) == 0) { echo "<TR><TD colspan=3 height=\"1\" class=\"dotline\"></TD></TR>"; $count=0; 
} else{
	echo "</TD>";
} 
}
$db->closedb ();
?>
</td>
</tr>
  </table>
 </div>
<!--กำหนดเมนูย่อยของมนู2-->
<div id="group4" style="display:none;">
<table width="500"  border="0"  bgcolor="#FFFFD5" cellspacing="0" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['category'] = $db->select_query("SELECT * FROM ".TB_user." WHERE working='".$arr['user']['working']."'  and work!='7' and status='1' ORDER BY level ");
while ($arr['category'] = $db->fetch($res['category'])){


?>
<td width="50%"  valign="top">
<input type="radio" name="CATEGORY" id="v8" value="<?=$arr['category']['id'];?>"><b> <?=$arr['category']['category_name'];?></b>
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
	</td>
	</tr>
	 <tr>
    <td width="200" align="right">หนังสือนำ : </td>
	<td width="500">
<input type="file" name="files1" size="50"style="background-color:#FFFF99">
	</td>
	</tr>
	 <tr>
    <td width="200" align="right">เอกสารแนบ 1 : </td>
	<td width="500">
<input type="file" name="files2" size="50"style="background-color:#FFFF99">
	</td>
	</tr>
	 <tr>
    <td width="200" align="right">เอกสารแนบ 2 : </td>
	<td width="500">
<input type="file" name="files3" size="50"style="background-color:#FFFF99">
	</td>
	</tr>
	 <tr>
    <td width="200" align="right">เอกสารแนบ 3 : </td>
	<td width="500">
<input type="file" name="files4" size="50"style="background-color:#FFFF99">
	</td>
	</tr>
<?php 
}
?>
	 <tr>
    <td width="200" align="right"> :</td>
	<td width="500">
 <?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
?>
	<INPUT TYPE="hidden" NAME="SENTBACK" VALUE="ส่งคืนสารบรรณ" readonly style=\"color: #FF0000">
	<INPUT TYPE="hidden" NAME="NAMECOM" VALUE="<?=$arr['user']['id'];?>" readonly style=\"color: #FF0000">
	<BR>
	<INPUT TYPE="submit" value=" บันทึกแก้ไข" name="submit">
	</td>
	</tr>
	
  </table><BR>

</FORM>
</TD>
				</TR>
			</TABLE>
<BR><BR>
<?php 
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk2_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLeveluser($_SESSION['user_user'],$_GET['op'])){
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
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=tkk2\"><B>กลับหน้า จัดการ</B></A>";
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
	if(CheckLeveluser($_SESSION['user_user'],$_GET['op'])){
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
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=user&file=tkk2\"><B>กลับหน้า จัดการขุมความรู้</B></A>";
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