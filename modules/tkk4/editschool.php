<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
 <?php 
 if($_GET['op'] == "tkk4_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีเพิ่ม Database
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$query = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($query);

//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$query = $db->select_query("SELECT * FROM ".TB_TKK4." WHERE id='".$_GET['id']."' ");
		$arr['tkk4'] = $db->fetch($query);
		//$db->closedb ();
			$FILE = $_FILES['files1'];
			$FILE = $_FILES['files2'];
			$FILE = $_FILES['files3'];
			$FILE = $_FILES['files4'];
			$FILE = $_FILES['files5'];
		if (!$_POST['CATEGORY'] OR !$_POST['DATE']  OR !$_POST['KOM']  OR !$_POST['GROUP_SKA']){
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
copy($_FILES["files1"]["tmp_name"], DATA_DIR."/tkk4/$new1_upload");		
@unlink(DATA_DIR."/tkk4/".basename($_POST['temp_file1']));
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
			
copy($_FILES["files2"]["tmp_name"], DATA_DIR."/tkk4/$new2_upload");		
@unlink(DATA_DIR."/tkk4/".basename($_POST['temp_file2']));
}
//======================================================== END ======= UPLOAD 2 =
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
			
copy($_FILES["files3"]["tmp_name"], DATA_DIR."/tkk4/$new3_upload");		
@unlink(DATA_DIR."/tkk4/".basename($_POST['temp_file3']));
}
//======================================================== END ======= UPLOAD 3============
// เร่อม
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
			
copy($_FILES["files4"]["tmp_name"], DATA_DIR."/tkk4/$new4_upload");		
@unlink(DATA_DIR."/tkk4/".basename($_POST['temp_file5']));
//======================================================== END ======= UPLOAD 4 ============
 }	

//======================================================== END ======= UPLOAD 3============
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
							$new5_upload = $upload_time.$filename;
			
copy($_FILES["files5"]["tmp_name"], DATA_DIR."/tkk4/$new5_upload");		
@unlink(DATA_DIR."/tkk4/".basename($_POST['temp_file5']));
//======================================================== END ======= UPLOAD 4 ============
 }	

//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$__tmp_tkk4 = is_array($arr['tkk4'] ?? null) ? $arr['tkk4'] : array();
		$__post_tabain = trim((string)($_POST['TABAIN'] ?? ''));
		if ($__post_tabain !== '') {
			$__tmp_tkk4['tabain'] = $__post_tabain;
		}
		$__save_tabain = function_exists('mo_tkk4_format_tabain')
			? mo_tkk4_format_tabain($__tmp_tkk4, false)
			: $__post_tabain;

		$__save_group_ska = trim((string)($_POST['GROUP_SKA'] ?? ''));
		if ($__save_group_ska === 'หน่วยงานในระบบ' && isset($_POST['CATEGORY']) && is_array($_POST['CATEGORY'])) {
			$__sel_ids = array();
			foreach ($_POST['CATEGORY'] as $__cid) {
				$__cid_int = intval($__cid);
				if ($__cid_int > 0) {
					$__sel_ids[$__cid_int] = $__cid_int;
				}
			}
			if (!empty($__sel_ids)) {
				$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
				$__sch_order = function_exists('mo_school_order_sql') ? mo_school_order_sql() : 'id ASC';
				$__q_all_sch = $db->select_query("SELECT id, name FROM " . TB_usersch . " WHERE status='1' ORDER BY {$__sch_order}");
				$__sch_map = array();
				while ($__q_all_sch && ($__sr = $db->fetch($__q_all_sch))) {
					$__sch_map[intval($__sr['id'])] = trim((string)($__sr['name'] ?? ''));
				}
				$__total_sch = count($__sch_map);
				$__names = array();
				foreach ($__sel_ids as $__sid) {
					if (isset($__sch_map[$__sid]) && $__sch_map[$__sid] !== '') {
						$__names[] = $__sch_map[$__sid];
					}
				}
				$__sel_cnt = count($__names);
				if ($__sel_cnt > 0) {
					if ($__total_sch > 0 && $__sel_cnt >= $__total_sch) {
						$__save_group_ska = 'โรงเรียนในสังกัดทุกแห่ง (' . $__sel_cnt . ' แห่ง)';
					} else {
						$__joined = implode(', ', $__names);
						if (mb_strlen($__joined, 'UTF-8') <= 80) {
							$__save_group_ska = $__joined;
						} else {
							$__suffix = ' และอีก ' . ($__sel_cnt - 1) . ' แห่ง';
							$__max_first = max(10, 80 - mb_strlen($__suffix, 'UTF-8'));
							$__save_group_ska = mb_substr($__names[0], 0, $__max_first, 'UTF-8') . $__suffix;
						}
					}
				}
			}
		}

		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK4,array(
			"category"=>",".implode(",", (array)($_POST['CATEGORY'] ?? array())).",",
			"praphet"=>"$_POST[PRAPHET]",
			"tabain"=>$__save_tabain,
			"topic"=>"$_POST[TOPIC]",
			"ska2"=>"$_POST[SKA2]",
			"kom"=>"$_POST[KOM]",
			"group_ska"=>$__save_group_ska,
			"date"=>"$_POST[DATE]",
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1",
		)," id=$_GET[id] ");
		$db->closedb ();
if($new1_upload !=""){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK4,array(
			"category"=>",".implode(",", $_POST['CATEGORY']).",",
			"full_text"=>"$new1_upload"
			)," id=$_GET[id] ");
		$db->closedb ();
	}
if($new2_upload !=""){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK4,array(
			"category"=>",".implode(",", $_POST['CATEGORY']).",",
			"full_texts"=>"$new2_upload"
			)," id=$_GET[id] ");
		$db->closedb ();
	}

if($new3_upload !=""){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK4,array(
			"category"=>",".implode(",", $_POST['CATEGORY']).",",
			"full_textu"=>"$new3_upload"
			)," id=$_GET[id] ");
		$db->closedb ();
	}

if($new4_upload !=""){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK4,array(
			"category"=>",".implode(",", $_POST['CATEGORY']).",",
			"full_texto"=>"$new4_upload"
			)," id=$_GET[id] ");
		$db->closedb ();
	}
if($new5_upload !=""){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK4,array(
			"category"=>",".implode(",", $_POST['CATEGORY']).",",
			"full_texty"=>"$new5_upload"
			)," id=$_GET[id] ");
		$db->closedb ();
	}
} else {
			//ทำการเพิ่มข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		if (empty($arr['tkk4'])) {
			$__q_tkk4 = $db->select_query("SELECT * FROM " . TB_TKK4 . " WHERE id='" . intval($_GET['id'] ?? 0) . "' LIMIT 1");
			$arr['tkk4'] = $__q_tkk4 ? $db->fetch($__q_tkk4) : array();
		}
		$__tmp_tkk4 = is_array($arr['tkk4'] ?? null) ? $arr['tkk4'] : array();
		$__post_tabain = trim((string)($_POST['TABAIN'] ?? ''));
		if ($__post_tabain !== '') {
			$__tmp_tkk4['tabain'] = $__post_tabain;
		}
		$__save_tabain = function_exists('mo_tkk4_format_tabain')
			? mo_tkk4_format_tabain($__tmp_tkk4, false)
			: $__post_tabain;

		$__save_group_ska = trim((string)($_POST['GROUP_SKA'] ?? ''));
		if ($__save_group_ska === 'หน่วยงานในระบบ' && isset($_POST['CATEGORY']) && is_array($_POST['CATEGORY'])) {
			$__sel_ids = array();
			foreach ($_POST['CATEGORY'] as $__cid) {
				$__cid_int = intval($__cid);
				if ($__cid_int > 0) {
					$__sel_ids[$__cid_int] = $__cid_int;
				}
			}
			if (!empty($__sel_ids)) {
				$__sch_order = function_exists('mo_school_order_sql') ? mo_school_order_sql() : 'id ASC';
				$__q_all_sch = $db->select_query("SELECT id, name FROM " . TB_usersch . " WHERE status='1' ORDER BY {$__sch_order}");
				$__sch_map = array();
				while ($__q_all_sch && ($__sr = $db->fetch($__q_all_sch))) {
					$__sch_map[intval($__sr['id'])] = trim((string)($__sr['name'] ?? ''));
				}
				$__total_sch = count($__sch_map);
				$__names = array();
				foreach ($__sel_ids as $__sid) {
					if (isset($__sch_map[$__sid]) && $__sch_map[$__sid] !== '') {
						$__names[] = $__sch_map[$__sid];
					}
				}
				$__sel_cnt = count($__names);
				if ($__sel_cnt > 0) {
					if ($__total_sch > 0 && $__sel_cnt >= $__total_sch) {
						$__save_group_ska = 'โรงเรียนในสังกัดทุกแห่ง (' . $__sel_cnt . ' แห่ง)';
					} else {
						$__joined = implode(', ', $__names);
						if (mb_strlen($__joined, 'UTF-8') <= 80) {
							$__save_group_ska = $__joined;
						} else {
							$__suffix = ' และอีก ' . ($__sel_cnt - 1) . ' แห่ง';
							$__max_first = max(10, 80 - mb_strlen($__suffix, 'UTF-8'));
							$__save_group_ska = mb_substr($__names[0], 0, $__max_first, 'UTF-8') . $__suffix;
						}
					}
				}
			}
		}

	$db->update_db(TB_TKK4,array(
			"category"=>",".implode(",", (array)($_POST['CATEGORY'] ?? array())).",",
			"praphet"=>"$_POST[PRAPHET]",
			"tabain"=>$__save_tabain,
			"topic"=>"$_POST[TOPIC]",
			"ska2"=>"$_POST[SKA2]",
			"kom"=>"$_POST[KOM]",
			"group_ska"=>$__save_group_ska,
			"date"=>"$_POST[DATE]",
			"post_date"=>"".TIMESTAMP."",
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();
if($new1_upload !=""){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK4,array(
			"category"=>",".implode(",", $_POST['CATEGORY']).",",
			"full_text"=>"$new1_upload"
			)," id=$_GET[id] ");
		$db->closedb ();
	}
if($new2_upload !=""){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK4,array(
			"category"=>",".implode(",", $_POST['CATEGORY']).",",
			"full_texts"=>"$new2_upload"
			)," id=$_GET[id] ");
		$db->closedb ();
	}

if($new3_upload !=""){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK4,array(
			"category"=>",".implode(",", $_POST['CATEGORY']).",",
			"full_textu"=>"$new3_upload"
			)," id=$_GET[id] ");
		$db->closedb ();
	}

if($new4_upload !=""){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK4,array(
			"category"=>",".implode(",", $_POST['CATEGORY']).",",
			"full_texto"=>"$new4_upload"
			)," id=$_GET[id] ");
		$db->closedb ();
	}
if($new5_upload !=""){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK4,array(
			"category"=>",".implode(",", $_POST['CATEGORY']).",",
			"full_texty"=>"$new5_upload"
			)," id=$_GET[id] ");
		$db->closedb ();
	}
}

	
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการส่งเรียบร้อยแล้ว คลิกกลับหน้าแรก</B></FONT><BR><BR>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=tkk4&file=checksong&op=tkk4_read&category=".$arr['user']['id']."\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";

	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk4_edit"){
if($_GET['op']){
	//	CheckUser($_SESSION['user_user']);
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$query = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($query);
         	//ดึงค่า
		
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$query = $db->select_query("SELECT * FROM ".TB_TKK4."  WHERE id='".$_GET['id']."' ");
		$arr['tkk4'] = $db->fetch($query);

$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE id='".$arr['tkk4']['kom']."'  ");
$arr['category'] = $db->fetch($query);
		$db->closedb ();
		$__cur_date = !empty($arr['tkk4']['date']) ? trim((string)$arr['tkk4']['date']) : (!empty($_GET['dates']) ? trim((string)$_GET['dates']) : date('Y-m-d'));
		$__full_tabain = function_exists('mo_tkk4_format_tabain')
			? mo_tkk4_format_tabain($arr['tkk4'] ?? array(), false)
			: trim((string)($arr['tkk4']['tabain'] ?? ''));
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$__amps = array();
		$query1 = $db->select_query("SELECT * FROM ".TB_AMP_CAT." ");
		while ($query1 && ($__amp = $db->fetch($query1))) {
			$__schools = array();
			$__qsch = $db->select_query("SELECT * FROM ".TB_usersch." WHERE address='".$__amp['level']."' and status='1' ORDER BY id ");
			while ($__qsch && ($__sch = $db->fetch($__qsch))) {
				$__schools[] = $__sch;
			}
			$__amp['schools'] = $__schools;
			$__amps[] = $__amp;
		}
		$db->closedb();
		?>
<div class="container-md py-3 px-2 px-md-3" style="max-width:860px;">
	<form name="myform" method="post" action="?name=tkk4&file=editschool&op=tkk4_edit&action=edit&id=<?=htmlspecialchars((string)($_GET['id'] ?? ''), ENT_QUOTES, 'UTF-8');?>" enctype="multipart/form-data" id="myform">
		<input type="hidden" name="TABAIN" value="<?=htmlspecialchars($__full_tabain, ENT_QUOTES, 'UTF-8');?>">
		<input type="hidden" name="PRAPHET" value="<?=htmlspecialchars((string)($arr['tkk4']['praphet'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
		<input type="hidden" name="NAMECOME" value="1">
		<input type="hidden" name="KOM" value="<?=htmlspecialchars((string)($arr['tkk4']['kom'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
		<input type="hidden" name="SKA2" value="1">

		<div class="card border-0 shadow-sm" style="border-radius:14px;overflow:hidden;">
			<div class="card-header bg-light border-bottom py-3 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
				<div>
					<h5 class="mb-0 fw-bold text-dark">✏️ แก้ไขหนังสือส่ง</h5>
					<div class="text-muted small">แก้ไขรายละเอียดผู้รับและไฟล์แนบ</div>
				</div>
				<span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-3 py-2 fs-6">
					ที่ <?=htmlspecialchars($__full_tabain, ENT_QUOTES, 'UTF-8');?>
				</span>
			</div>
			<div class="card-body p-3 p-md-4">
				<div class="row g-3 mb-3">
					<div class="col-12 col-md-8">
						<label for="inp_topic" class="form-label fw-semibold small text-secondary">เรื่อง <span class="text-danger">*</span></label>
						<input type="text" name="TOPIC" id="inp_topic" class="form-control" value="<?=htmlspecialchars((string)($arr['tkk4']['topic'] ?? ''), ENT_QUOTES, 'UTF-8');?>" required>
					</div>
					<div class="col-12 col-md-4">
						<label for="inp_date" class="form-label fw-semibold small text-secondary">ลงวันที่ <span class="text-danger">*</span></label>
						<input type="date" name="DATE" id="inp_date" class="form-control" value="<?=htmlspecialchars($__cur_date, ENT_QUOTES, 'UTF-8');?>" required>
					</div>
				</div>

				<!-- ส่งถึง -->
				<div class="mb-3 pt-2 border-top">
					<label class="form-label fw-semibold small text-secondary mb-2">ส่งถึง <span class="text-danger">*</span></label>

					<div class="p-3 rounded-3 bg-light border mb-2">
						<div class="row g-2 align-items-center">
							<div class="col-12 col-md-auto">
								<label class="form-check-label d-flex align-items-center gap-2 fw-semibold" style="cursor:pointer;">
									<input type="checkbox" class="form-check-input m-0" name="CATEGORY[]" value="0">
									<span>หน่วยงานนอกระบบ</span>
								</label>
							</div>
							<div class="col-12 col-md">
								<input type="text" name="GROUP_SKA" class="form-control form-control-sm" placeholder="ระบุชื่อหน่วยงานนอกระบบ (ถ้ามี)">
							</div>
						</div>
					</div>

					<div class="p-3 rounded-3 bg-light border">
						<label class="form-check-label d-flex align-items-center gap-2 fw-semibold text-primary" style="cursor:pointer;">
							<input type="checkbox" class="form-check-input m-0" name="GROUP_SKA" value="หน่วยงานในระบบ" onclick="myoffice(this.checked, 'z1')">
							<span>🏫 โรงเรียนในสังกัด (คลิกเพื่อเลือกอำเภอ/โรงเรียน)</span>
						</label>

						<div id="groupz1" style="display:none;" class="mt-3 pt-2 border-top">
							<div class="d-flex flex-column gap-2">
								<?php foreach ($__amps as $__amp):
									$__aid = htmlspecialchars((string)$__amp['id'], ENT_QUOTES, 'UTF-8');
								?>
									<div class="rounded-3 border bg-white p-2 px-3">
										<label class="form-check-label d-flex align-items-center gap-2 fw-semibold text-dark" style="cursor:pointer;">
											<input type="checkbox" class="form-check-input m-0" onclick="myoffice(this.checked, '<?=$__aid;?>')">
											<span><?=htmlspecialchars((string)$__amp['category_name'], ENT_QUOTES, 'UTF-8');?></span>
											<span class="badge bg-secondary bg-opacity-10 text-secondary ms-auto"><?=count($__amp['schools']);?> แห่ง</span>
										</label>

										<div id="group<?=$__aid;?>" style="display:none;" class="mt-2 pt-2 border-top">
											<div class="d-flex gap-2 mb-2">
												<button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" onclick="moTkk4CheckAll('group<?=$__aid;?>', true)">เลือกทั้งหมด</button>
												<button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" onclick="moTkk4CheckAll('group<?=$__aid;?>', false)">เอาออกทั้งหมด</button>
											</div>
											<div class="row g-2">
												<?php foreach ($__amp['schools'] as $__sch): ?>
													<div class="col-12 col-sm-6">
														<label class="d-flex align-items-center gap-2 p-2 rounded border bg-light small m-0" style="cursor:pointer;">
															<input type="checkbox" class="form-check-input m-0" name="CATEGORY[]" value="<?=htmlspecialchars((string)$__sch['id'], ENT_QUOTES, 'UTF-8');?>">
															<span><strong class="text-danger"><?=htmlspecialchars((string)$__sch['id'], ENT_QUOTES, 'UTF-8');?></strong> <?=htmlspecialchars((string)$__sch['name'], ENT_QUOTES, 'UTF-8');?></span>
														</label>
													</div>
												<?php endforeach; ?>
											</div>
										</div>
									</div>
								<?php endforeach; ?>
							</div>
						</div>
					</div>
				</div>

				<!-- ไฟล์แนบ -->
				<div class="mb-3 pt-2 border-top">
					<label class="form-label fw-semibold small text-secondary mb-2">แนบไฟล์เอกสาร (เลือกใหม่เฉพาะไฟล์ที่ต้องการเปลี่ยน)</label>
					<div class="row g-3">
						<?php
						$__file_slots = array(
							array('name'=>'files1', 'temp'=>'temp_file1', 'col'=>'full_text',  'label'=>'หนังสือนำ',   'link_lbl'=>'หนังสือนำ'),
							array('name'=>'files2', 'temp'=>'temp_file2', 'col'=>'full_texts', 'label'=>'เอกสารแนบ 1', 'link_lbl'=>'ไฟล์ 1'),
							array('name'=>'files3', 'temp'=>'temp_file3', 'col'=>'full_textu', 'label'=>'เอกสารแนบ 2', 'link_lbl'=>'ไฟล์ 2'),
							array('name'=>'files4', 'temp'=>'temp_file4', 'col'=>'full_texto', 'label'=>'เอกสารแนบ 3', 'link_lbl'=>'ไฟล์ 3'),
							array('name'=>'files5', 'temp'=>'temp_file5', 'col'=>'full_texty', 'label'=>'เอกสารแนบ 4', 'link_lbl'=>'ไฟล์ 4'),
						);
						foreach ($__file_slots as $__fs):
							$__cur_f = (string)($arr['tkk4'][$__fs['col']] ?? '');
						?>
							<div class="col-12 col-md-6">
								<label class="form-label small text-muted mb-1"><?=$__fs['label'];?></label>
								<input type="file" name="<?=$__fs['name'];?>" class="form-control form-control-sm">
								<?php if ($__cur_f !== ''): ?>
									<div class="small mt-1">
										📎 <a href="data/tkk4/<?=htmlspecialchars($__cur_f, ENT_QUOTES, 'UTF-8');?>" target="_blank" class="text-primary text-decoration-underline"><?=$__fs['link_lbl'];?></a>
										<input type="hidden" name="<?=$__fs['temp'];?>" value="<?=htmlspecialchars($__cur_f, ENT_QUOTES, 'UTF-8');?>">
									</div>
								<?php endif; ?>
							</div>
						<?php endforeach; ?>
					</div>
				</div>

				<div class="row g-2 mt-4 pt-3 border-top">
					<div class="col-6 col-md-auto ms-md-auto">
						<button type="button" class="btn btn-outline-secondary w-100 px-4 py-2 fw-semibold" style="min-height:44px;" onclick="history.back();">
							&larr; ย้อนกลับ
						</button>
					</div>
					<div class="col-6 col-md-auto">
						<button type="submit" name="submit" class="btn btn-primary w-100 px-5 py-2 fw-semibold" style="min-height:44px;">
							บันทึกการส่ง
						</button>
					</div>
				</div>
			</div>
		</div>
	</form>
</div>
<script type="text/javascript">
function myoffice(val, group_num) {
	var el = document.getElementById("group" + group_num);
	if (el) el.style.display = val ? "" : "none";
}
function moTkk4CheckAll(boxId, state) {
	var box = document.getElementById(boxId);
	if (!box) return;
	var chks = box.querySelectorAll('input[type="checkbox"][name="CATEGORY[]"]');
	for (var i = 0; i < chks.length; i++) chks[i].checked = state;
}
</script>
<?php 
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}

?>
