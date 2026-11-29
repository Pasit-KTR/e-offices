<?php 
CheckUsersch($_SESSION['usersch_user'], $_SESSION['usersch_pwd']);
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
<script type="text/javascript">
function myoffice1(val, group_num)
{
if(val==true)
{
	document.getElementById("group1"+group_num+"").style.display="";
}
else
{
	document.getElementById("group1"+group_num+"").style.display="none";
}

}
</script>
<script>
    function checkall(formname,checkname,thestate){
      var el_collection=eval("document.forms."+formname+"."+checkname)
      for (c=0;c<el_collection.length;c++)
      el_collection[c].checked=thestate
    }
 </script>
	<TABLE cellSpacing=0 cellPadding=0 width=100% height=400 border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
		<BR>
				<TABLE width="700" align=center background="images/124.jpg" cellSpacing=0 cellPadding=0 border=0>
				<TR>
					<TD>
<?php 
 if($_GET['op'] == "tkk7_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีเพิ่ม Database
if(CheckLevelUsersch($_SESSION['usersch_user'],$_GET['op'])){
		//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE username='".$_SESSION['usersch_user']."' ");
		$arr['usersch'] = $db->fetch($res['usersch']);
		//require("includes/class.resizepic.php");
		//$FILE = $_FILES['FILE'];
			 $FILE = $_FILES['files1'];
			$FILE = $_FILES['files2'];
			$FILE = $_FILES['files3'];
			$FILE = $_FILES['files4'];
		if (!$_POST['CATEGORY'] OR !$_POST['TOPIC'] ){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}
//==========================================================================================
//======================================================== BEGIN ===== UPLOAD 1 ============
//==========================================================================================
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
copy($_FILES["files1"]["tmp_name"], DATA_DIR."/tkk7/$new1_upload");		
@unlink("data/tkk7".basename($_POST['temp_file1']));
}
//======================================================== END ======= UPLOAD 4 ============
// เร่อม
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
			
copy($_FILES["files2"]["tmp_name"], DATA_DIR."/tkk7/$new2_upload");		
@unlink("data/tkk7".basename($_POST['temp_file2']));
}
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
			
copy($_FILES["files3"]["tmp_name"], DATA_DIR."/tkk7/$new3_upload");		
@unlink("data/tkk7".basename($_POST['temp_file3']));
}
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
			
copy($_FILES["files4"]["tmp_name"], DATA_DIR."/tkk7/$new4_upload");		
@unlink("data/tkk7".basename($_POST['temp_file4']));
}
//======================================================== END ======= UPLOAD 4 ============


			  		//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK7,array(
			"category"=>",".implode(",", $_POST['CATEGORY']).",",
			"praphet"=>"$_POST[PRAPHET]",
			"tabain"=>"$_POST[TABAIN]",
			"topic"=>"$_POST[TOPIC]",
			"date"=>"$_POST[DATE]",
			"posted"=>"$_POST[POSTED]",
			"post_date"=>"".TIMESTAMP."",
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();
if($new1_upload !=""){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK7,array(
			"category"=>",".implode(",", $_POST['CATEGORY']).",",
			"full_text"=>"$new1_upload"
			)," id=$_GET[id] ");
		$db->closedb ();
	}
if($new2_upload !=""){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK7,array(
			"category"=>",".implode(",", $_POST['CATEGORY']).",",
			"full_texts"=>"$new2_upload"
			)," id=$_GET[id] ");
		$db->closedb ();
	}

if($new3_upload !=""){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK7,array(
			"category"=>",".implode(",", $_POST['CATEGORY']).",",
			"full_textu"=>"$new3_upload"
			)," id=$_GET[id] ");
		$db->closedb ();
	}

if($new4_upload !=""){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK7,array(
			"category"=>",".implode(",", $_POST['CATEGORY']).",",
			"full_texto"=>"$new4_upload"
			)," id=$_GET[id] ");
		$db->closedb ();
	}
} else {
			//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$db->update_db(TB_TKK7,array(
			"category"=>",".implode(",", $_POST['CATEGORY']).",",
			"praphet"=>"$_POST[PRAPHET]",
			"tabain"=>"$_POST[TABAIN]",
			"topic"=>"$_POST[TOPIC]",
			"date"=>"$_POST[DATE]",
			"posted"=>"$_POST[POSTED]",
			"post_date"=>"".TIMESTAMP."",
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1"
	)," id=$_GET[id] ");
		$db->closedb ();
if($new1_upload !=""){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK7,array(
			"category"=>",".implode(",", $_POST['CATEGORY']).",",
			"full_text"=>"$new1_upload"
			)," id=$_GET[id] ");
		$db->closedb ();
	}
if($new2_upload !=""){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK7,array(
			"category"=>",".implode(",", $_POST['CATEGORY']).",",
			"full_texts"=>"$new2_upload"
			)," id=$_GET[id] ");
		$db->closedb ();
	}

if($new3_upload !=""){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK7,array(
			"category"=>",".implode(",", $_POST['CATEGORY']).",",
			"full_textu"=>"$new3_upload"
			)," id=$_GET[id] ");
		$db->closedb ();
	}

if($new4_upload !=""){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK7,array(
			"category"=>",".implode(",", $_POST['CATEGORY']).",",
			"full_texto"=>"$new4_upload"
			)," id=$_GET[id] ");
		$db->closedb ();
	}
}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการเพิ่ม  เข้าสู่ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
	    $ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"0 ;url=?name=tkk7&file=index2&category=1\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk7_edit"){
	//////////////////////////////////////////// กรณีเพิ่ม Form
	if(CheckLevelUsersch($_SESSION['usersch_user'],$_GET['op'])){
		//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE username='".$_SESSION['usersch_user']."' ");
		$arr['usersch'] = $db->fetch($res['usersch']);
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk7'] = $db->select_query("SELECT * FROM ".TB_TKK7." WHERE id='".$_GET['id']."' ");
		$arr['tkk7'] = $db->fetch($res['tkk7']);
		$db->closedb ();
		
		?>
<FORM NAME="myform" METHOD=POST ACTION="?name=tkk7&file=addarea2&op=tkk7_edit&action=edit&id=<?=$_GET['id'];?>" enctype="multipart/form-data" id="myform">
<BR>
<INPUT TYPE="hidden" NAME="tkk7_ID" VALUE="<?=$arr['tkk7']['id'];?>"  readonly style=\"color: #FF0000">
<B>ที่ ศธ : </B>
<INPUT TYPE="text" NAME="TABAIN" size="20" VALUE="<?=$arr['tkk7']['tabain'];?>"style="background-color:#FFFF99">
<br><br>
<B>ลงวันที่ : </B>
<input type="date" name="DATE" value="<?=$arr['tkk7']['date'];?>" class="form-control form-control-sm d-inline-block" style="width:auto;background-color:#FFFF99">
<BR><BR>
<B>เรื่อง : </B>
<INPUT TYPE="text" NAME="TOPIC" size="80" VALUE="<?=$arr['tkk7']['topic'];?>"style="background-color:#FFFF99">				
<BR><BR><b>เอกสาร : </b>
<?php 
					 if($arr['tkk7']['full_text']){ 	  
?>
<a href="data/tkk7/<?=$arr['tkk7']['full_text'];?>" target="_blank"><b>หนังสือนำ</b></A>
<?php  } else {echo "";}?>
 <?php 
					 if($arr['tkk7']['full_texts']){ 	  
?>
<a href="data/tkk7/<?=$arr['tkk7']['full_texts'];?>" target="_blank"><b>สิ่งที่ส่งมาด้วย  1</b></A>
<?php  } else {echo "";}?>
<?php 
					 if($arr['tkk7']['full_textu']){ 	  
?>
<a href="data/tkk7/<?=$arr['tkk7']['full_textu'];?>" target="_blank"><b>สิ่งที่ส่งมาด้วย  2</b></A>
<?php  } else {echo "";}?>
<?php 
					 if($arr['tkk7']['full_texto']){ 	  
?>
<a href="data/tkk7/<?=$arr['tkk7']['full_texto'];?>" target="_blank"><b>สิ่งที่ส่งมาด้วย  3</b></A>
<?php  } else {echo "";}?>
<br><div align="left">
<BR>
<B>ส่งถึงโรงเรียนในสังกัด

<table width="700" align="center" bgcolor="#E0EEC8" border="0" cellspacing="0" cellpadding="0">
<tr>
<td>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['category'] = $db->select_query("SELECT * FROM ".TB_AMP_CAT."  ");
		while ($arr['category'] = $db->fetch($res['category'])){
?>
&nbsp;&nbsp;<font color=blue><B><u><input type="checkbox"   onclick="myoffice(this.checked, '<?=$arr['category']['id'];?>')" /><?=$arr['category']['category_name'];?></u></B></font>&nbsp;

<div id="group<?=$arr['category']['id'];?>" style="display:none;">
<a href="javascript:checkall('myform','v<?=$arr['category']['id'];?>',true)">เลือกทั้งหมด</a>  &nbsp;&nbsp;
<a href="javascript:checkall('myform','v<?=$arr['category']['id'];?>',false)">เอาออกทั้งหมด</a> <BR>

<TABLE WIDTH="700" align="center" bgcolor="#FFFFcd" border="0" cellspacing="0" cellpadding="0">
<tr>
<?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE username='".$_SESSION['usersch_user']."' ");
		$arr['usersch'] = $db->fetch($res['usersch']);
$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE address='".$arr['category']['level']."' and name!='".$arr['usersch']['name']."' and id!='".$arr['usersch']['id']."' and status='1' ORDER BY name  ");
while ($arr['usersch'] = $db->fetch($res['usersch'])){
?>
<td width="25%"  valign="top">


<input type="checkbox" name="CATEGORY[]" id="v<?=$arr['category']['id'];?>" value="<?=$arr['usersch']['id'];?>"><b> <?=$arr['usersch']['name'];?></b>
<?php 
$count++;

if (($count%2) == 0) { echo "<TR><TD></TD></TR>"; $count=0; 
} else{
	echo "</TD>";
} 
?>
<?php 
}
$db->closedb ();
?>
</td>
    </tr>
  </table>
</div>
<?php 
}
?>
</td></tr>
  </table>
 <?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE username='".$_SESSION['usersch_user']."' ");
		$arr['usersch'] = $db->fetch($res['usersch']);
?>
	<INPUT TYPE="hidden" NAME="POSTED" VALUE="<?=$arr['usersch']['id'];?>" readonly style=\"color: #FF0000"><br>
<table width="700" align="center" border="0" cellspacing="0" cellpadding="0">
	  <tr> 
<br>
      <td align="right">
<font face="MS Sans serif" ><b>ไฟล์ 1 : <input type="file" name="files1"  size="30"style="background-color:#F5F3F3">
</td>
 <td>
&nbsp;&nbsp;<?php  if($arr['tkk7']['full_text']<>'') {?> <A HREF="data/tkk7/<?php echo $arr['tkk7']['full_text'];?>" target="_blank"><img src="images/attach.gif" width="10">ไฟล์ 1</A><INPUT TYPE="hidden" NAME="temp_file1" value="<?php  echo $arr['tkk7']['full_text'] ?>"><?php  } ?>
</td>
</tr>
<tr>
 <td align="right">
<font face="MS Sans serif" ><b>ไฟล์ 2 : <input type="file" name="files2" size="30"style="background-color:#F5F3F3">
</td>
<td width="150">
&nbsp;&nbsp;<?php  if($arr['tkk7']['full_texts']<>'') {?> <A HREF="data/tkk7/<?php echo $arr['tkk7']['full_texts'];?>" target="_blank">&nbsp;&nbsp;<img src="images/attach.gif" width="10"> ไฟล์ 2</A><INPUT TYPE="hidden" NAME="temp_file2" value="<?php  echo $arr['tkk7']['full_texts'] ?>"><?php  } ?>
</td>
</tr>
<tr>
 <td align="right">
 <font face="MS Sans serif" ><b>ไฟล์ 3  : <input type="file" name="files3" size="30"style="background-color:#F5F3F3">
</td>
<td width="150">
&nbsp;&nbsp;<?php  if($arr['tkk7']['full_textu']<>'') {?> <A HREF="data/tkk7/<?php echo $arr['tkk7']['full_textu'];?>" target="_blank"> <img src="images/attach.gif" width="10">ไฟล์ 3</A><INPUT TYPE="hidden" NAME="temp_file3" value="<?php  echo $arr['tkk7']['full_textu'] ?>"><?php  } ?>
</td>
</tr>
<tr>
 <td align="right">
<font face="MS Sans serif" ><b>ไฟล์ 4 : <input type="file" name="files4" size="30"style="background-color:#F5F3F3">
</td>
<td width="150">
&nbsp;&nbsp;<?php  if($arr['tkk7']['full_texto']<>'') {?> <A HREF="data/tkk7/<?php echo $arr['tkk7']['full_texto'];?>" target="_blank"> <img src="images/attach.gif" width="10">ไฟล์ 4</A><INPUT TYPE="hidden" NAME="temp_file4" value="<?php  echo $arr['tkk7']['full_texto'] ?>"><?php  } ?>
</td>
</tr>
<tr>
 <td colspan="2" align="center">
	<INPUT TYPE="submit" value=" บันทึกแก้ไข " name="submit"> 
</td>
    </tr>
  </table>
</FORM>
<?php 
	}else{
		//กรณีไม่ผ่าน
		echo  $PermissionFalse ;
	}
}
else if($_GET['op'] == "tkk7_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevelUsersch($_SESSION['usersch_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['tkk7'] = $db->select_query("SELECT * FROM ".TB_TKK7." WHERE id='".$value."' ");
			$arr['tkk7'] = $db->fetch($res['tkk7']);
			$db->del(TB_TKK7," id='".$value."' "); 

			@unlink("tkk7data/".$arr['tkk7']['post_date'].".txt");
			@unlink("tkk7icon/".$arr['tkk7']['post_date'].".jpg");
			@unlink("tkk7/".$arr['tkk7']['full_text']);
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=tkk7&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=tkk4&category=1\"><B>กลับหน้า จัดการ</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk7_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLevelUsersch($_SESSION['usersch_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$db->del(TB_TKK7," id='".$_GET[id]."' ");
			$res['tkk7'] = $db->select_query("SELECT * FROM ".TB_TKK7." WHERE id='".$_GET['id']."' ");
			$arr['tkk7'] = $db->fetch($res['tkk7']);
			$db->del(TB_TKK7," id='".$_GET['id']."' "); 

			@unlink("tkk7data/".$arr['tkk7']['post_date'].".txt");
			@unlink("tkk7icon/".$arr['tkk7']['post_date'].".jpg");
			@unlink("tkk7/".$arr['tkk7']['full_text']);
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=tkk4&category=1\"><B>กลับหน้ารับหนังสือ/B></A>";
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