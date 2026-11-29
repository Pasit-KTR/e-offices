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
      var els = document.querySelectorAll('input[id="' + checkname + '"]');
      for (var c = 0; c < els.length; c++) {
        els[c].checked = thestate;
      }
    }
 </script>

<div class="container-md py-3" style="max-width: 860px;">
 <?php 
 if($_GET['op'] == "tkk4_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีเพิ่ม Database
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);

//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk4'] = $db->select_query("SELECT * FROM ".TB_TKK4." WHERE id='".$_GET['id']."' ");
		$arr['tkk4'] = $db->fetch($res['tkk4']);
		//$db->closedb ();
			$FILE = $_FILES['files1'];
			$FILE = $_FILES['files2'];
			$FILE = $_FILES['files3'];
			$FILE = $_FILES['files4'];
			$FILE = $_FILES['files5'];
		if (!$_POST['CATEGORY'] OR !$_POST['DATE']  OR !$_POST['KOM']){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}
		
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
			$now=$gen_file_name;
//ตรวจสอบชนิดของไฟล์
	if (( $upload_file!="application/pdf" ) AND ($upload_file!="application/msword") AND ($upload_file!="application/vnd.ms-excel") AND ($upload_file!="application/vnd.openxmlformats-officedocument.wordprocessingml.document") AND ($upload_file!="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet") AND  ($upload_file!="application/x-zip-compressed") AND ($upload_file!="application/octet-stream")){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณาใช้ไฟล์ .pdf .doc .xls .zip ')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}
$path="data/tkk4"; //ที่อยู่ที่จะ upload ไปไว้
 $files1newcon = strstr($files1_name,'.');  //ตัดเอาเฉพาะนามสกุลของไฟล์
$new1_upload = $passw.$now.$files1newcon;
copy($_FILES["files1"]["tmp_name"], "$path/$new1_upload");		
//======================================================== END ======= UPLOAD 4 ============
// เร่อม
 if($_FILES["files2"]["tmp_name"] != "")
{
			$upload = $_FILES["files2"]["tmp_name"];
			$upload_file = $_FILES["files2"]["type"];
			require 'includes/gen_file_name.php';
			$now=$gen_file_name;
//ตรวจสอบชนิดของไฟล์
	if (( $upload_file!="application/pdf" ) AND ($upload_file!="application/msword") AND ($upload_file!="application/vnd.ms-excel") AND ($upload_file!="application/vnd.openxmlformats-officedocument.wordprocessingml.document") AND ($upload_file!="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet") AND  ($upload_file!="application/x-zip-compressed") AND ($upload_file!="application/octet-stream")){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณาใช้ไฟล์ .pdf .doc .xls .zip ')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}
 // echo random_password(8); 
$path="data/tkk4"; //ที่อยู่ที่จะ upload ไปไว้
 $files2newcon = strstr($files2_name,'.');  //ตัดเอาเฉพาะนามสกุลของไฟล์
$new2_upload = $passw.$now.$files2newcon;

copy($_FILES["files2"]["tmp_name"], "$path/$new2_upload");		
//======================================================== END ======= UPLOAD 2 ============
// เร่อม
 if($_FILES["files3"]["tmp_name"] != "")
{
			$upload = $_FILES["files3"]["tmp_name"];
			$upload_file = $_FILES["files3"]["type"];
			require 'includes/gen_file_name.php';
			$now=$gen_file_name;
//ตรวจสอบชนิดของไฟล์
	if (( $upload_file!="application/pdf" ) AND ($upload_file!="application/msword") AND ($upload_file!="application/vnd.ms-excel") AND ($upload_file!="application/vnd.openxmlformats-officedocument.wordprocessingml.document") AND ($upload_file!="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet") AND  ($upload_file!="application/x-zip-compressed") AND ($upload_file!="application/octet-stream")){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณาใช้ไฟล์ .pdf .doc .xls .zip ')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}
 // echo random_password(8); 
$path="data/tkk4"; //ที่อยู่ที่จะ upload ไปไว้
 $files3newcon = strstr($files3_name,'.');  //ตัดเอาเฉพาะนามสกุลของไฟล์
$new3_upload = $passw.$now.$files3newcon;

copy($_FILES["files3"]["tmp_name"], "$path/$new3_upload");		
//======================================================== END ======= UPLOAD 3============
// เร่อม
 if($_FILES["files4"]["tmp_name"] != "")
{
			$upload = $_FILES["files4"]["tmp_name"];
			$upload_file = $_FILES["files4"]["type"];
			require 'includes/gen_file_name.php';
			$now=$gen_file_name;
//ตรวจสอบชนิดของไฟล์
	if (( $upload_file!="application/pdf" ) AND ($upload_file!="application/msword") AND ($upload_file!="application/vnd.ms-excel") AND ($upload_file!="application/vnd.openxmlformats-officedocument.wordprocessingml.document") AND ($upload_file!="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet") AND  ($upload_file!="application/x-zip-compressed")AND ($upload_file!="application/octet-stream")){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณาใช้ไฟล์ .pdf .doc .xls .zip ')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}
 // echo random_password(8); 
$path="data/tkk4"; //ที่อยู่ที่จะ upload ไปไว้
 $files4newcon = strstr($files4_name,'.');  //ตัดเอาเฉพาะนามสกุลของไฟล์
$new4_upload = $passw.$now.$files4newcon;

copy($_FILES["files4"]["tmp_name"], "$path/$new4_upload");		
//======================================================== END ======= UPLOAD 4 ============
// เร่อม
 if($_FILES["files5"]["tmp_name"] != "")
{
			$upload = $_FILES["files5"]["tmp_name"];
			$upload_file = $_FILES["files5"]["type"];
			require 'includes/gen_file_name.php';
			$now=$gen_file_name;
//ตรวจสอบชนิดของไฟล์
	if (( $upload_file!="application/pdf" ) AND ($upload_file!="application/msword") AND ($upload_file!="application/vnd.ms-excel") AND ($upload_file!="application/vnd.openxmlformats-officedocument.wordprocessingml.document") AND ($upload_file!="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet") AND  ($upload_file!="application/x-zip-compressed")AND ($upload_file!="application/octet-stream")){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณาใช้ไฟล์ .pdf .doc .xls .zip ')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}
 // echo random_password(8); 
$path="data/tkk4"; //ที่อยู่ที่จะ upload ไปไว้
 $files5newcon = strstr($files5_name,'.');  //ตัดเอาเฉพาะนามสกุลของไฟล์
$new5_upload = $passw.$now.$files5newcon;

copy($_FILES["files5"]["tmp_name"], "$path/$new5_upload");		
//======================================================== END ======= UPLOAD 4 ============
 }	
}	
}	
}	
//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK4,array(
			"category"=>",".implode(",", $_POST['CATEGORY']).",",
			"praphet"=>"".htmlspecialchars($_POST['PRAPHET'])."",
			"tabain"=>"".htmlspecialchars($_POST['TABAIN'])."",
			"ska2"=>"".htmlspecialchars($_POST['SKA2'])."",
			"kom"=>"".htmlspecialchars($_POST['KOM'])."",
			"topic"=>"".htmlspecialchars($_POST['TOPIC'])."",
			"posted"=>"$_POST[POSTED]",
			"date"=>"".htmlspecialchars($_POST['DATE'])."",
			"post_date"=>"".TIMESTAMP."",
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
	$db->update_db(TB_TKK4,array(
			"category"=>",".implode(",", $_POST['CATEGORY']).",",
			"praphet"=>"".htmlspecialchars($_POST['PRAPHET'])."",
			"tabain"=>"".htmlspecialchars($_POST['TABAIN'])."",
			"ska2"=>"".htmlspecialchars($_POST['SKA2'])."",
			"kom"=>"".htmlspecialchars($_POST['KOM'])."",
			"topic"=>"".htmlspecialchars($_POST['TOPIC'])."",
			"posted"=>"$_POST[POSTED]",
			"date"=>"".htmlspecialchars($_POST['DATE'])."",
			"post_date"=>"".TIMESTAMP."",
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();
}
if ($filesw != '' ){
            
			  	
}
	
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการส่งเรียบร้อยแล้ว คลิกกลับหน้าแรก</B></FONT><BR><BR>";
$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=tkk4&file=checksong&op=tkk4_read&category=".$arr['user']['id']."\">";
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
		$res['tkk4'] = $db->select_query("SELECT * FROM ".TB_TKK4."  WHERE id='".$_GET['id']."' ");
		$arr['tkk4'] = $db->fetch($res['tkk4']);
		$db->closedb ();
		?>
<div class="card border-0 shadow-sm rounded-3">
	<div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between flex-wrap gap-2">
		<h5 class="mb-0 fw-bold text-primary">📮 แก้ไขการส่งหนังสือถึงโรงเรียน</h5>
		<span class="badge bg-primary-subtle text-primary border border-primary-subtle">เลขทะเบียนส่ง ที่ ศธ<?=htmlspecialchars((string)($arr['tkk4']['tabain'] ?? ''), ENT_QUOTES, 'UTF-8');?></span>
	</div>
	<div class="card-body p-3 p-md-4">
		<form name="myform" method="post" action="?name=tkk4&file=editschool&op=tkk4_edit&action=edit&id=<?=htmlspecialchars((string)($_GET['id'] ?? ''), ENT_QUOTES, 'UTF-8');?>" enctype="multipart/form-data" id="myform">
			<input type="hidden" name="TABAIN" value="<?=htmlspecialchars((string)($arr['tkk4']['tabain'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
			<input type="hidden" name="GROUP_SKA" value="<?=htmlspecialchars((string)($arr['tkk4']['group_ska'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
			<input type="hidden" name="PRAPHET" value="<?=htmlspecialchars((string)($arr['tkk4']['praphet'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
			<input type="hidden" name="POSTED" value="<?=htmlspecialchars((string)($arr['tkk4']['posted'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
			<input type="hidden" name="SKA2" value="1">

			<div class="row g-3">
				<div class="col-12">
					<label for="nb_topic" class="form-label fw-semibold">เรื่อง</label>
					<input type="text" class="form-control" name="TOPIC" id="nb_topic" value="<?=htmlspecialchars((string)($arr['tkk4']['topic'] ?? ''), ENT_QUOTES, 'UTF-8');?> (แก้ไข)">
				</div>

				<div class="col-12 col-md-6">
					<label for="nb_date" class="form-label fw-semibold">ลงวันที่ <span class="text-danger">*</span></label>
					<input type="date" class="form-control" name="DATE" id="nb_date" value="<?=htmlspecialchars((string)(($arr['tkk4']['date'] ?? '') !== '' ? $arr['tkk4']['date'] : ($_GET['dates'] ?? '')), ENT_QUOTES, 'UTF-8');?>">
				</div>

				<div class="col-12 col-md-6">
					<label for="nb_kom" class="form-label fw-semibold">จาก <span class="text-danger">*</span></label>
					<select name="KOM" id="nb_kom" class="form-select">
						<option value=""></option>
						<?php 
						$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
						$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE level='4' ORDER BY id ");
						while ($arr['user'] = $db->fetch($res['user'])){
							echo "<option value=\"".htmlspecialchars((string)$arr['user']['category_name'], ENT_QUOTES, 'UTF-8')."\" ";
							if($arr['user']['category_name'] == $arr['tkk4']['kom']){echo " selected";}
							echo ">".htmlspecialchars((string)$arr['user']['category_name'], ENT_QUOTES, 'UTF-8')."</option>";
						}
						$db->closedb ();
						?>
					</select>
				</div>

				<div class="col-12">
					<label class="form-label fw-semibold">ส่งถึง <span class="text-danger">*</span></label>
					<div class="p-3 bg-light rounded border">
						<div class="form-check mb-3">
							<input class="form-check-input" type="checkbox" name="CATEGORY[]" id="nb_cat_ext" value="0">
							<label class="form-check-label fw-bold text-danger" for="nb_cat_ext">🏢 หน่วยงานภายนอก</label>
						</div>

						<div class="border-top pt-3">
							<div class="fw-semibold text-success mb-2">🏫 ส่งถึงโรงเรียนในสังกัด</div>
							<div class="d-flex flex-column gap-2">
								<?php 
								$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
								$res['category'] = $db->select_query("SELECT * FROM ".TB_AMP_CAT." WHERE id>1 ");
								while ($arr['category'] = $db->fetch($res['category'])){
									$catId = htmlspecialchars((string)$arr['category']['id'], ENT_QUOTES, 'UTF-8');
									$catName = htmlspecialchars((string)$arr['category']['category_name'], ENT_QUOTES, 'UTF-8');
								?>
								<div class="bg-white rounded border p-2 px-3">
									<div class="form-check mb-0">
										<input class="form-check-input" type="checkbox" id="amp_toggle_<?=$catId;?>" onclick="myoffice(this.checked, '<?=$catId;?>')">
										<label class="form-check-label fw-semibold text-primary" for="amp_toggle_<?=$catId;?>"><?=$catName;?></label>
									</div>
									<div id="group<?=$catId;?>" style="display:none;" class="mt-2 pt-2 border-top">
										<div class="d-flex flex-wrap gap-2 mb-2">
											<button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" onclick="checkall('myform','v<?=$catId;?>',true)">เลือกทั้งหมด</button>
											<button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" onclick="checkall('myform','v<?=$catId;?>',false)">เอาออกทั้งหมด</button>
										</div>
										<div class="row g-2">
											<?php 
											$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
											$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE address='".$arr['category']['id']."' ORDER BY name  ");
											while ($arr['usersch'] = $db->fetch($res['usersch'])){
											?>
											<div class="col-12 col-sm-6 col-md-4">
												<label class="form-check-label d-flex align-items-start gap-2 small">
													<input class="form-check-input mt-1 flex-shrink-0" type="checkbox" name="CATEGORY[]" id="v<?=$catId;?>" value="<?=htmlspecialchars((string)$arr['usersch']['id'], ENT_QUOTES, 'UTF-8');?>">
													<span><?=htmlspecialchars((string)$arr['usersch']['name'], ENT_QUOTES, 'UTF-8');?></span>
												</label>
											</div>
											<?php 
											}
											$db->closedb ();
											?>
										</div>
									</div>
								</div>
								<?php 
								}
								?>
							</div>
						</div>
					</div>
				</div>

				<div class="col-12">
					<div class="p-3 bg-light rounded border">
						<div class="fw-semibold mb-2">📎 ไฟล์แนบเอกสาร <span class="text-muted fw-normal small">(.pdf, .doc, .docx, .xls, .xlsx, .zip, .rar)</span></div>
						<div class="row g-3">
							<div class="col-12">
								<label for="nb_files1" class="form-label small fw-semibold mb-1">หนังสือนำ</label>
								<input type="file" class="form-control form-control-sm" name="files1" id="nb_files1">
							</div>
							<div class="col-12 col-md-6">
								<label for="nb_files2" class="form-label small fw-semibold mb-1">เอกสารแนบ 1</label>
								<input type="file" class="form-control form-control-sm" name="files2" id="nb_files2">
							</div>
							<div class="col-12 col-md-6">
								<label for="nb_files3" class="form-label small fw-semibold mb-1">เอกสารแนบ 2</label>
								<input type="file" class="form-control form-control-sm" name="files3" id="nb_files3">
							</div>
							<div class="col-12 col-md-6">
								<label for="nb_files4" class="form-label small fw-semibold mb-1">เอกสารแนบ 3</label>
								<input type="file" class="form-control form-control-sm" name="files4" id="nb_files4">
							</div>
							<div class="col-12 col-md-6">
								<label for="nb_files5" class="form-label small fw-semibold mb-1">เอกสารแนบ 4</label>
								<input type="file" class="form-control form-control-sm" name="files5" id="nb_files5">
							</div>
						</div>
					</div>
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
