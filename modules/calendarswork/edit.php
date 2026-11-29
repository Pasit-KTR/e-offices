<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>

<?php 
if($_GET['op'] == "calendar_edit"){
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		if (!$_POST['EventDate'] ){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_CALENDARSWORK,array(
			"p_work"=>"".$_POST['P_WORK']."",
			"timeout"=>"".$_POST['times']."",
			"timeout2"=>"".$_POST['time']."",
		)," id='".$_POST['id']."' ");
		//Edit data
//		$Filename = "".$_POST[EventDate].".txt";
//		$txt_name = "calendardata/".$Filename."";
//		$txt_open = @fopen("$txt_name", "w");
//		is_resource($txt_open) && @fwrite($txt_open, "".$_POST[DETAIL]."");
//		if (is_resource($txt_open)) @fclose($txt_open);
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ ลงเวลากลับ เรียบร้อยแล้ว</B></FONT>";
	$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=calendarswork&file=index\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		$ProcessOutput = $PermissionFalse ;
	}
}else{
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['event'] = $db->select_query("SELECT * FROM ".TB_CALENDARSWORK." WHERE id='".$_GET['id']."' ");
	$arr['event'] = $db->fetch($res['event']);
	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['event']['person']."'  ");
	$arr['user'] = $db->fetch($res['user']);

	$db->closedb ();
	if (!$arr['event']['id']){
		echo "<script language='javascript'>" ;
		echo "alert('ไม่มีรายการที่ต้องการแก้ไข')" ;
		echo "</script>" ;
		echo "<script language='javascript'>javascript:history.back()</script>";
		exit();
	}
	//อ่านค่าจากไฟล์ Text เพื่อแก้ไข
//	$FileEventTopic = "calendardata/".$arr[event][date_event].".txt";
//	$file_open = @fopen($FileEventTopic, "r");
//	$TextContent = (is_resource($file_open) && ($__sz = (int)@filesize($FileEventTopic)) > 0 ? @fread($file_open, $__sz) : "");
//	if (is_resource($file_open)) @fclose($file_open);
	$TextContent = stripslashes($arr['event']['detail']);
//$TextContent = $arr[event][detail];
}
?>
<div class="container-md py-3 px-2 px-sm-3" style="max-width: 780px;">
	<div class="card border-0 shadow-sm overflow-hidden">
		<div class="card-header bg-primary text-white py-3 px-3 px-sm-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
			<h5 class="mb-0 fw-bold fs-6">🕒 แก้ไขข้อมูลการลงเวลาปฏิบัติราชการ</h5>
			<?php if (!empty($arr['user']['category_name'])) { ?>
				<span class="small opacity-75"><?=htmlspecialchars((string)$arr['user']['category_name'], ENT_QUOTES, 'UTF-8');?></span>
			<?php } ?>
		</div>
		<div class="card-body p-3 p-sm-4">
<?php 
if(!$ProcessOutput){
?>
			<form name="myform" method="post" action="?name=calendarswork&amp;file=edit&amp;op=calendar_edit&amp;id=<?=$_GET['id'];?>">
				<input type="hidden" value="<?=$arr['event']['id'];?>" name="id">
				<input type="hidden" name="P_WORK" value="มาปฏิบัติราชการ">

				<div class="row g-3">
					<div class="col-12">
						<div class="p-2 px-3 rounded bg-light border small">
							<span class="text-muted">ผู้ปฏิบัติราชการ:</span>
							<strong class="ms-1 text-dark"><?=htmlspecialchars((string)($arr['user']['category_name'] ?? '-'), ENT_QUOTES, 'UTF-8');?></strong>
						</div>
					</div>

					<div class="col-12 col-md-4">
						<label for="EventDate" class="form-label fw-semibold small mb-1">วันที่</label>
						<input type="date" id="EventDate" name="EventDate" class="form-control bg-light" value="<?=htmlspecialchars((string)($arr['event']['date_event'] ?? ''), ENT_QUOTES, 'UTF-8');?>" readonly>
					</div>

					<div class="col-6 col-md-4">
						<label for="times" class="form-label fw-semibold small mb-1">เวลามา</label>
						<input type="text" id="times" name="times" class="form-control" value="<?=htmlspecialchars((string)($arr['event']['timeout'] ?? ''), ENT_QUOTES, 'UTF-8');?>" placeholder="เช่น 08.00">
					</div>

					<div class="col-6 col-md-4">
						<label for="time" class="form-label fw-semibold small mb-1">เวลากลับ</label>
						<input type="text" id="time" name="time" class="form-control" value="<?=htmlspecialchars((string)($arr['event']['timeout2'] ?? ''), ENT_QUOTES, 'UTF-8');?>" placeholder="เช่น 16.30">
					</div>

					<div class="col-12 pt-2 d-flex flex-wrap gap-2 justify-content-end">
						<button type="button" class="btn btn-outline-secondary" onclick="history.back()">ย้อนกลับ</button>
						<button type="submit" name="submit" class="btn btn-primary fw-semibold px-4">💾 บันทึก</button>
					</div>
				</div>
			</form>
<?php 
}else{
	echo $ProcessOutput ;
}
?>
		</div>
	</div>
</div>
