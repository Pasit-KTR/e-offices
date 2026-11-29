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
<SCRIPT LANGUAGE='JAVASCRIPT' TYPE='TEXT/JAVASCRIPT'>
 <!--
var win=null;
function NewWindow(mypage,myname,w,h,pos,infocus){
if(pos=="random"){myleft=(screen.width)?Math.floor(Math.random()*(screen.width-w)):100;mytop=(screen.height)?Math.floor(Math.random()*((screen.height-h)-75)):100;}
if(pos=="center"){myleft=(screen.width)?(screen.width-w)/2:100;mytop=(screen.height)?(screen.height-h)/2:100;}
else if((pos!='center' && pos!="random") || pos==null){myleft=0;mytop=20}
settings="width=" + w + ",height=" + h + ",top=" + mytop + ",left=" + myleft + ",scrollbars=yes,location=no,directories=no,status=no,menubar=no,toolbar=no,resizable=no";win=window.open(mypage,myname,settings);
win.focus();}
// -->
</script>
<script>
    function checkall(formname,checkname,thestate){
      var el_collection=eval("document.forms."+formname+"."+checkname)
      for (c=0;c<el_collection.length;c++)
      el_collection[c].checked=thestate
    }
 </script>
<script language="JavaScript">

//******************************************
function checkregis() {
if(document.myform.TOPIC && document.myform.TOPIC.value=="") {
alert("กรุณาใส่ชื่อเรื่อง") ;
document.myform.TOPIC.select() ;
return false ;
}

if(document.myform.DATE && document.myform.DATE.value=="") {
alert("กรุณากรอกวันเดือนปี") ;
document.myform.DATE.select() ;
return false ;
}


if(document.myform.files1.value=="") {
alert("กรุณาแนบไฟล์") ;
document.myform.files1.focus() ;
return false ;
}

//********************************************
}
</script>
<div class="container-md py-3" style="max-width: 820px;">
 <?php 
 if($_GET['op'] == "tkk4_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีเพิ่ม Database
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);

//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk4'] = $db->select_query("SELECT * FROM ".TB_SENT." WHERE id='".$_GET['id']."' ");
		$arr['tkk4'] = $db->fetch($res['tkk4']);
		//$db->closedb ();
			$FILE = $_FILES['files1'];
			$FILE = $_FILES['files2'];
			$FILE = $_FILES['files3'];
			$FILE = $_FILES['files4'];
			$FILE = $_FILES['files5'];

		//echo $filesw_name;
//==========================================================================================
//======================================================== BEGIN ===== UPLOAD 1 ============
//==========================================================================================
// นำฟังก์ชั่น Ramdom password มาใช้เพื่อกำหนดชื่อไฟล์ป้องกันการซ้ำกัน
 if($_FILES["files1"]["tmp_name"] != "")
{
			$upload = $_FILES["files1"]["tmp_name"];
			$upload_file = $_FILES["files1"]["type"];
			require 'includes/gen_file_name.php';
			$upload_time=$gen_file_name;
//ตรวจสอบชนิดของไฟล์
	if ($upload_file!="application/pdf"){
			echo "<script language='javascript'>" ;
			echo "alert('หนังสือนำกรุณาใช้ไฟล์ .pdf')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}

#แปลงนามสกุล และทำการ upload
if( $upload_file == "application/pdf" )
				{
						$filename = $upload_name.".pdf";
				}
				$new1_upload = $upload_time.$filename;
copy($_FILES["files1"]["tmp_name"], DATA_DIR."/sent/$new1_upload");		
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
			
copy($_FILES["files2"]["tmp_name"], DATA_DIR."/sent/$new2_upload");		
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
			
copy($_FILES["files3"]["tmp_name"], DATA_DIR."/sent/$new3_upload");		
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
			
copy($_FILES["files4"]["tmp_name"], DATA_DIR."/sent/$new4_upload");		
//======================================================== END ======= UPLOAD 4 ============
// เร่อม
 if($_FILES["files5"]["tmp_name"] != "")
{
			$upload = $_FILES["files5"]["tmp_name"];
			$upload_file = $_FILES["files5"]["type"];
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
			
copy($_FILES["files5"]["tmp_name"], DATA_DIR."/sent/$new5_upload");		
//======================================================== END ======= UPLOAD 4 ============
 }	
}	
}	
}	
			  		//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_SENT,array(
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1",
			"full_text"=>"$new1_upload",
			"full_texts"=>"$new2_upload",
			"full_textu"=>"$new3_upload",
			"full_texto"=>"$new4_upload",
			"full_texty"=>"$new5_upload"
		)," id=$_GET[id] ");
		$db->closedb ();
} else {
			//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$db->update_db(TB_SENT,array(
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();
}
		$ProcessOutput .= "<BR><BR>";
$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
	$ProcessOutput .= "<CENTER><FONT COLOR=\"#336600\"><B>ได้ทำการเพิ่ม  เข้าสู่ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
	$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=sent\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk4_edit"){
	//////////////////////////////////////////// กรณีเพิ่ม Form
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){

	//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
         	//ดึงค่า
		
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk4'] = $db->select_query("SELECT * FROM ".TB_SENT."  WHERE id='".$_GET['id']."' ");
		$arr['tkk4'] = $db->fetch($res['tkk4']);
		$db->closedb ();
		?>
<div class="card border-0 shadow-sm rounded-3">
	<div class="card-header bg-white border-bottom py-3 px-4">
		<h5 class="mb-0 fw-bold text-primary">📎 แนบไฟล์หนังสือส่ง</h5>
	</div>
	<div class="card-body p-3 p-md-4">
		<div class="p-3 bg-light rounded border mb-4">
			<div class="row g-2 small">
				<div class="col-12 col-md-4">
					<span class="text-muted">เลขทะเบียน:</span>
					<span class="fw-bold text-dark ms-1"><?=htmlspecialchars((string)($arr['tkk4']['tabain'] ?? ''), ENT_QUOTES, 'UTF-8');?><?=htmlspecialchars((string)($arr['tkk4']['idtabain'] ?? ''), ENT_QUOTES, 'UTF-8');?></span>
				</div>
				<div class="col-12 col-md-8">
					<span class="text-muted">ส่งถึง:</span>
					<span class="fw-semibold text-dark ms-1"><?=htmlspecialchars((string)($arr['tkk4']['kom'] ?? ''), ENT_QUOTES, 'UTF-8');?></span>
				</div>
				<div class="col-12">
					<span class="text-muted">เรื่อง:</span>
					<span class="fw-semibold text-dark ms-1"><?=htmlspecialchars((string)($arr['tkk4']['topic'] ?? ''), ENT_QUOTES, 'UTF-8');?></span>
				</div>
			</div>
		</div>

		<form name="myform" method="post" action="?name=sent&file=addfile&op=tkk4_edit&action=edit&id=<?=htmlspecialchars((string)($_GET['id'] ?? ''), ENT_QUOTES, 'UTF-8');?>" enctype="multipart/form-data" id="myform" onsubmit="return checkregis()">
			<input type="hidden" name="SKA2" value="1">
			<div class="row g-3">
				<div class="col-12">
					<label for="sent_files1" class="form-label fw-semibold">หนังสือนำ <span class="text-danger">*</span> <span class="text-muted fw-normal small">(ไฟล์ .pdf เท่านั้น)</span></label>
					<input type="file" class="form-control" name="files1" id="sent_files1" accept=".pdf,application/pdf">
				</div>
				<div class="col-12 col-md-6">
					<label for="sent_files2" class="form-label fw-semibold">สิ่งที่ส่งมาด้วย 1</label>
					<input type="file" class="form-control" name="files2" id="sent_files2">
				</div>
				<div class="col-12 col-md-6">
					<label for="sent_files3" class="form-label fw-semibold">สิ่งที่ส่งมาด้วย 2</label>
					<input type="file" class="form-control" name="files3" id="sent_files3">
				</div>
				<div class="col-12 col-md-6">
					<label for="sent_files4" class="form-label fw-semibold">สิ่งที่ส่งมาด้วย 3</label>
					<input type="file" class="form-control" name="files4" id="sent_files4">
				</div>
				<div class="col-12 col-md-6">
					<label for="sent_files5" class="form-label fw-semibold">สิ่งที่ส่งมาด้วย 4</label>
					<input type="file" class="form-control" name="files5" id="sent_files5">
				</div>
				<div class="col-12 d-flex flex-wrap justify-content-end gap-2 pt-2 border-top">
					<button type="button" class="btn btn-outline-secondary" onclick="history.back()">ย้อนกลับ</button>
					<button type="submit" name="submit" value="บันทึกการส่ง" class="btn btn-primary px-4">📤 บันทึกการส่ง</button>
				</div>
			</div>
		</form>
	</div>
</div>
<?php 
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk4_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['tkk4'] = $db->select_query("SELECT * FROM ".TB_TKK4." WHERE id='".$value."' ");
			$arr['tkk4'] = $db->fetch($res['tkk4']);
			$db->del(TB_TKK4," id='".$value."' "); 

			@unlink("tkk4data/".$arr['tkk4']['post_date'].".txt");
			@unlink("tkk4icon/".$arr['tkk4']['post_date'].".jpg");
			@unlink("tkk4/".$arr['tkk4']['full_text']);
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=tkk4&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=tkk4&file=addschool&op=tkk4_add\"><B>ส่งหนังสือถึงโรงเรียนใหม่</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk4_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$db->del(TB_TKK4," id='".$_GET[id]."' ");
			$res['tkk4'] = $db->select_query("SELECT * FROM ".TB_TKK4." WHERE id='".$_GET['id']."' ");
			$arr['tkk4'] = $db->fetch($res['tkk4']);
			$db->del(TB_TKK4," id='".$_GET['id']."' "); 

			@unlink("tkk4data/".$arr['tkk4']['post_date'].".txt");
			@unlink("tkk4icon/".$arr['tkk4']['post_date'].".jpg");
			@unlink("tkk4/".$arr['tkk4']['full_text']);
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=tkk4&file=addschool&op=tkk4_add\"><B>ส่งหนังสือถึงโรงเรียนใหม่</B></A>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
?> 

</div>

