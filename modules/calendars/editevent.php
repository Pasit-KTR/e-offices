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
  
if(document.myform.chk1.checked == false && document.myform.chk2.checked == false && document.myform.chk3.checked == false  )   
{        
alert('คุณไม่ได้เลือกการปฏิบัติหน้าที่ ');       
return false;    
} 

//********************************************
}
</script>
<?php 
if($_GET['op'] == "calendar_edit"){
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		if (!$_POST['EventDate'] OR !$_POST['subject'] OR !$_POST['DETAIL']){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_CALENDAR,array(
			"subject"=>"".$_POST['subject']."",
			"timeout"=>"".$_POST['times']."",
			"detail"=>"".$_POST['DETAIL']."",
			"person"=>"".$_POST['PERSON']."",
			"update_date"=>"".TIMESTAMP.""
		)," id='".$_POST['id']."' ");
		//Edit data
//		$Filename = "".$_POST[EventDate].".txt";
//		$txt_name = "calendardata/".$Filename."";
//		$txt_open = @fopen("$txt_name", "w");
//		is_resource($txt_open) && @fwrite($txt_open, "".$_POST[DETAIL]."");
//		if (is_resource($txt_open)) @fclose($txt_open);
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการแก้ไข รายการปฏิทิน ใน $_POST[EventDate] เรียบร้อยแล้ว</B></FONT>";
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<BR><BR><INPUT TYPE=\"submit\" VALUE=\" ต้องการบันทึกกิจกรรมในวันเดียวกัน \" onclick=\"window.location='?name=calendars&file=addevent&dates=".$_POST['EventDate']."'\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		$ProcessOutput = $PermissionFalse ;
	}
}else{
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['event'] = $db->select_query("SELECT * FROM ".TB_CALENDARS." WHERE id='".$_GET['id']."' ");
	$arr['event'] = $db->fetch($res['event']);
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
<div class="container-md py-3 px-2 px-sm-3" style="max-width: 820px;">
	<div class="card border-0 shadow-sm overflow-hidden">
		<div class="card-header bg-primary text-white py-3 px-3 px-sm-4 d-flex align-items-center justify-content-between">
			<h5 class="mb-0 fw-bold fs-6">✏️ แก้ไขรายการปฏิทิน</h5>
		</div>
		<div class="card-body p-3 p-sm-4">
<?php 
if(!$ProcessOutput){
?>
			<form name="myform" method="post" action="?name=calendars&amp;file=editevent&amp;op=calendar_edit&amp;id=<?=$_GET['id'];?>">
				<input type="hidden" value="<?=$arr['event']['id'];?>" name="id">

				<div class="row g-3">
					<div class="col-12">
						<label class="form-label fw-semibold small mb-2">เลือกผู้ปฏิบัติ</label>
						<div class="d-flex flex-wrap gap-3 p-3 bg-light rounded border">
							<div class="form-check">
								<input class="form-check-input" type="checkbox" id="chk-dir" onclick="myoffice(this.checked, '1')">
								<label class="form-check-label fw-semibold" for="chk-dir">ผู้อำนวยการโรงเรียน</label>
							</div>
							<div class="form-check">
								<input class="form-check-input" type="checkbox" id="chk-deputy" onclick="myoffice(this.checked, '2')">
								<label class="form-check-label fw-semibold" for="chk-deputy">รองผู้อำนวยการโรงเรียน</label>
							</div>
						</div>

						<div id="group1" class="mt-2 p-3 border rounded bg-white" style="display:none;">
							<div class="small text-muted fw-semibold mb-2">ผู้อำนวยการโรงเรียน</div>
							<div class="row g-2">
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE level='3' and status='1'ORDER BY id");
while ($arr['user'] = $db->fetch($res['user'])){
?>
								<div class="col-12 col-sm-6">
									<div class="form-check">
										<input class="form-check-input" type="radio" name="PERSON" id="person_l3_<?=$arr['user']['id'];?>" value="<?=$arr['user']['id'];?>"<?=(($arr['event']['person'] ?? '') == $arr['user']['id']) ? ' checked' : '';?>>
										<label class="form-check-label fw-semibold" for="person_l3_<?=$arr['user']['id'];?>"><?=$arr['user']['category_name'];?></label>
									</div>
								</div>
<?php  } ?>
							</div>
						</div>

						<div id="group2" class="mt-2 p-3 border rounded bg-white" style="display:none;">
							<div class="small text-muted fw-semibold mb-2">รองผู้อำนวยการโรงเรียน</div>
							<div class="row g-2">
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE level='4' and status='1'ORDER BY id");
while ($arr['user'] = $db->fetch($res['user'])){
?>
								<div class="col-12 col-sm-6">
									<div class="form-check">
										<input class="form-check-input" type="radio" name="PERSON" id="person_l4_<?=$arr['user']['id'];?>" value="<?=$arr['user']['id'];?>"<?=(($arr['event']['person'] ?? '') == $arr['user']['id']) ? ' checked' : '';?>>
										<label class="form-check-label fw-semibold" for="person_l4_<?=$arr['user']['id'];?>"><?=$arr['user']['category_name'];?></label>
									</div>
								</div>
<?php  } ?>
							</div>
						</div>
					</div>

					<div class="col-12 col-md-6">
						<label for="EventDate" class="form-label fw-semibold small mb-1">วันที่</label>
						<input type="date" id="EventDate" name="EventDate" class="form-control bg-light" value="<?=htmlspecialchars((string)($arr['event']['date_event'] ?? ''), ENT_QUOTES, 'UTF-8');?>" readonly>
					</div>

					<div class="col-12 col-md-6">
						<label for="times" class="form-label fw-semibold small mb-1">เวลา</label>
						<input type="text" id="times" name="times" class="form-control" value="<?=htmlspecialchars((string)($arr['event']['timeout'] ?? ''), ENT_QUOTES, 'UTF-8');?>" placeholder="เช่น 09.00 - 12.00">
					</div>

					<div class="col-12">
						<label for="subject" class="form-label fw-semibold small mb-1">เรื่อง <span class="text-danger">*</span></label>
						<textarea id="subject" name="subject" rows="4" class="form-control ckeditor" required><?=htmlspecialchars((string)($arr['event']['subject'] ?? ''), ENT_QUOTES, 'UTF-8');?></textarea>
					</div>

					<div class="col-12">
						<label for="DETAIL" class="form-label fw-semibold small mb-1">สถานที่ <span class="text-danger">*</span></label>
						<input type="text" id="DETAIL" name="DETAIL" class="form-control" value="<?=htmlspecialchars((string)($arr['event']['detail'] ?? ''), ENT_QUOTES, 'UTF-8');?>" required>
					</div>

					<div class="col-12 pt-2 d-flex flex-wrap gap-2 justify-content-end">
						<button type="button" class="btn btn-outline-secondary" onclick="history.back()">ย้อนกลับ</button>
						<button type="submit" name="submit" class="btn btn-primary fw-semibold px-4">💾 แก้ไขรายการปฏิทิน</button>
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
