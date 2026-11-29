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
<?php 
if($_GET['op'] == "calendar_add"){
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		if (!$_POST['EventDate'] ){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}
		
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$db->add_db(TB_CALENDARSWORK,array(
					"person"=>"".$_POST['PERSON']."",
					"work"=>"".$_POST['WORK']."",
					"p_work"=>"".$_POST['P_WORK']."",
					"date_event"=>"".$_POST['EventDate']."",
					"timeout"=>"".$_POST['times']."",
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
				$db->add_db(TB_CALENDARSWORK,array(
					"person"=>"".$_POST['PERSON']."",
					"work"=>"".$_POST['WORK']."",
					"p_work"=>"".$_POST['P_WORK']."",
					"date_event"=>"".$_POST['EventDate']."",
					"timeout"=>"".$_POST['times']."",
					"post_date"=>"".TIMESTAMP.""
				));
				$is++;
			} 

	
			$ProcessOutput .= "<BR><BR>";
			$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
			$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลงเวลามาปฏิบัติราชการ เรียบร้อยแล้ว</B></FONT>";
			$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=calendarswork&file=index\">";
			$ProcessOutput .= "</CENTER>";
			$ProcessOutput .= "<BR><BR>";
		
	echo $ProcessOutput ;
	}
}
else if($_GET['op'] == ""){

//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE  id='".$_GET['id']."' ");
		$arr['user'] = $db->fetch($res['user']);


	$res['approval'] = $db->select_query("SELECT * FROM ".TB_APPROVAL." WHERE cat='".$arr['user']['id']."'");
	$arr['approval'] = $db->fetch($res['approval']);

	$res['tkk6'] = $db->select_query("SELECT * FROM ".TB_TKK6." WHERE cat='".$arr['user']['id']."'");
	$arr['tkk6'] = $db->fetch($res['tkk6']);

		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);


?>

<div class="container-md py-3 px-2 px-sm-3" style="max-width: 840px;">
	<div class="card border-0 shadow-sm overflow-hidden">
		<div class="card-header bg-primary text-white py-3 px-3 px-sm-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
			<h5 class="mb-0 fw-bold fs-6">📋 สมุดลงเวลาปฏิบัติราชการ</h5>
			<span class="small opacity-75"><?=htmlspecialchars((string)($arr['user']['category_name'] ?? ''), ENT_QUOTES, 'UTF-8');?></span>
		</div>
		<div class="card-body p-3 p-sm-4">
			<form name="myform" method="post" action="?name=calendarswork&amp;file=add3&amp;op=calendar_add">
				<input type="hidden" name="PERSON" value="<?=$arr['user']['id'];?>">
				<input type="hidden" name="WORK" value="<?=$arr['user']['work'];?>">

				<div class="row g-3">
					<div class="col-12 col-md-6">
						<label class="form-label fw-semibold small mb-1">ผู้ปฏิบัติราชการ</label>
						<div class="form-control bg-light fw-semibold"><?=htmlspecialchars((string)($arr['user']['category_name'] ?? '-'), ENT_QUOTES, 'UTF-8');?></div>
					</div>

					<div class="col-12 col-md-6">
						<label for="EventDate" class="form-label fw-semibold small mb-1">วันที่ <span class="text-danger">*</span></label>
						<input type="date" id="EventDate" name="EventDate" class="form-control" value="<?=htmlspecialchars((string)($_GET['dates'] ?? ''), ENT_QUOTES, 'UTF-8');?>" required>
					</div>

					<div class="col-12">
						<label class="form-label fw-semibold small mb-2">สถานะการปฏิบัติราชการ</label>
						<div class="p-3 bg-light rounded border">
							<div class="row g-2">
								<div class="col-6 col-sm-4 col-md-3">
									<div class="form-check">
										<input class="form-check-input" type="radio" id="pw-1" name="P_WORK" value="ไปราชการ"<?=(($arr['approval']['cat'] ?? null) == ($arr['user']['id'] ?? '')) ? ' checked' : '';?>>
										<label class="form-check-label" for="pw-1">ไปราชการ</label>
									</div>
								</div>
								<div class="col-6 col-sm-4 col-md-3">
									<div class="form-check">
										<input class="form-check-input" type="radio" id="pw-2" name="P_WORK" value="ลาป่วย"<?=(($arr['tkk6']['cat'] ?? null) == ($arr['user']['id'] ?? '')) ? ' checked' : '';?>>
										<label class="form-check-label" for="pw-2">ลาป่วย</label>
									</div>
								</div>
								<div class="col-6 col-sm-4 col-md-3">
									<div class="form-check">
										<input class="form-check-input" type="radio" id="pw-3" name="P_WORK" value="ลากิจส่วนตัว"<?=(($arr['tkk6']['cat'] ?? null) == ($arr['user']['id'] ?? '')) ? ' checked' : '';?>>
										<label class="form-check-label" for="pw-3">ลากิจ</label>
									</div>
								</div>
								<div class="col-6 col-sm-4 col-md-3">
									<div class="form-check">
										<input class="form-check-input" type="radio" id="pw-4" name="P_WORK" value="ลาพักผ่อน"<?=(($arr['tkk6']['cat'] ?? null) == ($arr['user']['id'] ?? '')) ? ' checked' : '';?>>
										<label class="form-check-label" for="pw-4">ลาพักผ่อน</label>
									</div>
								</div>
								<div class="col-6 col-sm-4 col-md-3">
									<div class="form-check">
										<input class="form-check-input" type="radio" id="pw-5" name="P_WORK" value="ลาดูแลภรรยา">
										<label class="form-check-label" for="pw-5">ลาดูแลภรรยา</label>
									</div>
								</div>
								<div class="col-6 col-sm-4 col-md-3">
									<div class="form-check">
										<input class="form-check-input" type="radio" id="pw-6" name="P_WORK" value="ลาอื่นๆ">
										<label class="form-check-label" for="pw-6">ลาอื่นๆ</label>
									</div>
								</div>
								<div class="col-6 col-sm-4 col-md-3">
									<div class="form-check">
										<input class="form-check-input" type="radio" id="pw-7" name="P_WORK" value="ไม่ทราบสาเหตุ">
										<label class="form-check-label" for="pw-7">ไม่ทราบสาเหตุ</label>
									</div>
								</div>
								<div class="col-6 col-sm-4 col-md-3">
									<div class="form-check">
										<input class="form-check-input" type="radio" id="pw-8" name="P_WORK" value="ขาดราชการ">
										<label class="form-check-label" for="pw-8">ขาดราชการ</label>
									</div>
								</div>
							</div>

							<hr class="my-3">

							<div class="row g-2 align-items-center">
								<div class="col-12 col-sm-auto">
									<div class="form-check mb-0">
										<input class="form-check-input" type="radio" id="pw-9" name="P_WORK" value="มาปฏิบัติราชการ">
										<label class="form-check-label fw-semibold" for="pw-9">มาปฏิบัติงาน</label>
									</div>
								</div>
								<div class="col-12 col-sm-6 col-md-4">
									<div class="input-group input-group-sm">
										<span class="input-group-text">เวลา</span>
										<input type="text" name="times" class="form-control" placeholder="เช่น 08.00">
										<span class="input-group-text">น.</span>
									</div>
								</div>
							</div>
						</div>
					</div>

					<div class="col-12 pt-2 d-flex flex-wrap gap-2 justify-content-end">
						<button type="button" class="btn btn-outline-secondary" onclick="history.back()">ย้อนกลับ</button>
						<button type="submit" name="submit" class="btn btn-primary fw-semibold px-4">💾 บันทึก</button>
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
