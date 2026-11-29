<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<link href="style_p.css" rel="stylesheet" type="text/css" />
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
if($_GET['op'] == "calendar_add"){
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		if (!$_POST['EventDate'] OR !$_POST['subject'] OR !$_POST['DETAIL'] OR !$_POST['PERSON']){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}
		
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$db->add_db(TB_CALENDARS,array(
					"date_event"=>"".$_POST['EventDate']."",
					"work"=>"".$_POST['WORK']."",
					"timeout"=>"".$_POST['times']."",
					"subject"=>"".$_POST['subject']."",
					"detail"=>"".$_POST['DETAIL']."",
					"person"=>"".$_POST['PERSON']."",
					"post_date"=>"".TIMESTAMP.""
				));
			$nums=$_POST['num'];
			$is=1;
			for($i=1;$i<$nums;$i++){
				$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
						$Date=date($_POST['EventDate']); // วันปัจจุบัน สมมุติว่าวันที่ 2006-01-25
						$DateUpdate =date("Y-m-d", strtotime("+$is day",strtotime($Date))); // บวกไปอีก10วัน 
						$sub=$_POST['subject'];
						$id=$i+1;
						$subs="".$_POST['subject']."  (วันที่ $id)";
				$db->add_db(TB_CALENDARS,array(
					"date_event"=>"".$DateUpdate."",
					"work"=>"".$_POST['WORK']."",
					"timeout"=>"".$_POST['times']."",
					"subject"=>"".$subs."",
					"detail"=>"".$_POST['DETAIL']."",
					"person"=>"".$_POST['PERSON']."",
					"post_date"=>"".TIMESTAMP.""
				));
				$is++;
			} 

	
			$ProcessOutput .= "<BR><BR>";
			$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
			$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการเพิ่ม รายการปฏิทิน เรียบร้อยแล้ว</B></FONT>";
			$ProcessOutput .= "<BR><BR><INPUT TYPE=\"submit\" VALUE=\" เพิ่มกิจกรรมในวันเดียวกัน \" onclick=\"window.location='?name=calendars&file=addevent'\">";
			$ProcessOutput .= "</form></CENTER>";
			$ProcessOutput .= "</CENTER>";
			$ProcessOutput .= "<BR><BR>";
		
	echo $ProcessOutput ;
	}
}
else if($_GET['op'] == ""){
?>

<div class="container-md py-3 px-2 px-sm-3" style="max-width: 820px;">
	<div class="card border-0 shadow-sm overflow-hidden">
		<div class="card-header bg-primary text-white py-3 px-3 px-sm-4 d-flex align-items-center justify-content-between">
			<h5 class="mb-0 fw-bold fs-6">📅 เพิ่มรายการปฏิทินผู้บริหาร</h5>
		</div>
		<div class="card-body p-3 p-sm-4">
			<form name="myform" method="post" action="?name=calendars&amp;file=addevent&amp;op=calendar_add">
				<div class="row g-3">
					<div class="col-12">
						<label class="form-label fw-semibold small mb-2">เลือกผู้ปฏิบัติ <span class="text-danger">*</span></label>
						<div class="d-flex flex-wrap gap-3 p-3 bg-light rounded border">
							<div class="form-check">
								<input class="form-check-input" type="checkbox" id="work-dir" name="WORK" value="2" onclick="myoffice(this.checked, '1')">
								<label class="form-check-label fw-semibold" for="work-dir">ผอ.เขต</label>
							</div>
							<div class="form-check">
								<input class="form-check-input" type="checkbox" id="work-deputy" name="WORK" value="3" onclick="myoffice(this.checked, '2')">
								<label class="form-check-label fw-semibold" for="work-deputy">รองผู้อำนวยการ</label>
							</div>
							<div class="form-check">
								<input class="form-check-input" type="checkbox" id="work-head" name="WORK" value="4" onclick="myoffice(this.checked, '3')">
								<label class="form-check-label fw-semibold" for="work-head">ผู้อำนวยการกลุ่ม</label>
							</div>
						</div>

						<div id="group1" class="mt-2 p-3 border rounded bg-white" style="display:none;">
							<div class="small text-muted fw-semibold mb-2">ผอ.เขต</div>
							<div class="row g-2">
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE work='2' and status='1'ORDER BY id");
while ($arr['user'] = $db->fetch($res['user'])){
?>
								<div class="col-12 col-sm-6">
									<div class="form-check">
										<input class="form-check-input" type="radio" name="PERSON" id="rdo1" value="<?=$arr['user']['id'];?>">
										<label class="form-check-label fw-semibold" for="rdo1"><?=$arr['user']['category_name'];?></label>
									</div>
								</div>
<?php  } ?>
							</div>
						</div>

						<div id="group2" class="mt-2 p-3 border rounded bg-white" style="display:none;">
							<div class="small text-muted fw-semibold mb-2">รองผู้อำนวยการ</div>
							<div class="row g-2">
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE work='3' and status='1'ORDER BY id");
while ($arr['user'] = $db->fetch($res['user'])){
?>
								<div class="col-12 col-sm-6">
									<div class="form-check">
										<input class="form-check-input" type="radio" name="PERSON" id="person_g2_<?=$arr['user']['id'];?>" value="<?=$arr['user']['id'];?>">
										<label class="form-check-label fw-semibold" for="person_g2_<?=$arr['user']['id'];?>"><?=$arr['user']['category_name'];?></label>
									</div>
								</div>
<?php  } ?>
							</div>
						</div>

						<div id="group3" class="mt-2 p-3 border rounded bg-white" style="display:none;">
							<div class="small text-muted fw-semibold mb-2">ผู้อำนวยการกลุ่ม</div>
							<div class="row g-2">
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE work='4' and status='1'ORDER BY id");
while ($arr['user'] = $db->fetch($res['user'])){
?>
								<div class="col-12 col-sm-6">
									<div class="form-check">
										<input class="form-check-input" type="radio" name="PERSON" id="person_g3_<?=$arr['user']['id'];?>" value="<?=$arr['user']['id'];?>">
										<label class="form-check-label fw-semibold" for="person_g3_<?=$arr['user']['id'];?>"><?=$arr['user']['category_name'];?></label>
									</div>
								</div>
<?php  } ?>
							</div>
						</div>
					</div>

					<div class="col-12 col-md-6">
						<label for="EventDate" class="form-label fw-semibold small mb-1">เลือกวันที่ <span class="text-danger">*</span></label>
						<input type="date" id="EventDate" name="EventDate" class="form-control" value="<?=htmlspecialchars((string)($_GET['dates'] ?? ''), ENT_QUOTES, 'UTF-8');?>" required>
					</div>

					<div class="col-12 col-md-6">
						<label for="times" class="form-label fw-semibold small mb-1">เวลา</label>
						<input type="text" id="times" name="times" class="form-control" placeholder="เช่น 09.00 - 12.00">
					</div>

					<div class="col-12 col-md-6">
						<label for="num" class="form-label fw-semibold small mb-1">จำนวนวัน</label>
						<input type="number" id="num" name="num" min="1" class="form-control" placeholder="ระบุจำนวนวัน">
						<div class="form-text">* ในกรณีที่กิจกรรมดำเนินการหลายวัน</div>
					</div>

					<div class="col-12 col-md-6">
						<label for="DETAIL" class="form-label fw-semibold small mb-1">สถานที่ <span class="text-danger">*</span></label>
						<input type="text" id="DETAIL" name="DETAIL" class="form-control" placeholder="ระบุสถานที่" required>
					</div>

					<div class="col-12">
						<label for="subject" class="form-label fw-semibold small mb-1">เรื่อง <span class="text-danger">*</span></label>
						<textarea id="subject" name="subject" rows="4" class="form-control ckeditor" placeholder="ระบุเรื่อง / รายละเอียดกิจกรรม" required></textarea>
					</div>

					<div class="col-12 pt-2 d-flex flex-wrap gap-2 justify-content-end">
						<button type="button" class="btn btn-outline-secondary" onclick="history.back()">ย้อนกลับ</button>
						<button type="submit" name="submit" class="btn btn-primary fw-semibold px-4">📅 เพิ่มรายการในปฏิทิน</button>
					</div>
				</div>
			</form>
<?php 
	echo $ProcessOutput ;
?>
		</div>
	</div>
</div>
<?php 
}
?>
