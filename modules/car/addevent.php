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
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		if (!$_POST['EventDate'] OR !$_POST['subject'] OR !$_POST['DETAIL'] ){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}
		
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$db->add_db(TB_CALENDARCAR,array(
					"date_event"=>"".$_POST['EventDate']."",
					"tabain"=>"".$_POST['TABAIN']."",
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
				$db->add_db(TB_CALENDARCAR,array(
					"date_event"=>"".$DateUpdate."",
					"tabain"=>"".$_POST['TABAIN']."",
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
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการเพิ่ม  เข้าสู่ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=car&file=indexcar\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
		
	echo $ProcessOutput ;
	}
}
else if($_GET['op'] == ""){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['car'] = $db->select_query("SELECT * FROM ".TB_CAR." WHERE id='".$_GET['id']."' ");
		$arr['car'] = $db->fetch($res['car']);
		$db->closedb ();
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['years'] = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." ORDER BY id ");
		$arr['years'] = $db->fetch($res['years']);	
		?>
<div class="container-md py-3 px-2 px-sm-3" style="max-width: 820px;">
	<div class="card border-0 shadow-sm overflow-hidden">
		<div class="card-header bg-primary text-white py-3 px-3 px-sm-4 d-flex align-items-center justify-content-between">
			<h5 class="mb-0 fw-bold fs-6">🚗 เพิ่มรายการปฏิทินการใช้รถยนต์ส่วนกลาง</h5>
		</div>
		<div class="card-body p-3 p-sm-4">
			<form name="myform" method="post" action="?name=car&amp;file=addevent&amp;op=calendar_add">
				<input type="hidden" name="YEAR" value="<?=htmlspecialchars((string)($arr['car']['year'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
				<input type="hidden" name="TABAIN" value="<?=htmlspecialchars((string)($arr['car']['tabain'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
				<input type="hidden" name="WORK" value="<?=htmlspecialchars((string)($arr['car']['driver'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
				<input type="hidden" name="EventDate" value="<?=htmlspecialchars((string)($arr['car']['date1'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
				<input type="hidden" name="times" value="<?=htmlspecialchars((string)($arr['car']['time1'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
				<input type="hidden" name="num" value="<?=htmlspecialchars((string)($arr['car']['sumday'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
				<input type="hidden" name="subject" value="<?=htmlspecialchars((string)($arr['car']['topic'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
				<input type="hidden" name="DETAIL" value="<?=htmlspecialchars((string)($arr['car']['na'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
				<input type="hidden" name="PERSON" value="<?=htmlspecialchars((string)($arr['car']['name'] ?? ''), ENT_QUOTES, 'UTF-8');?>">

				<div class="row g-3">
					<div class="col-12 col-md-6">
						<div class="p-3 rounded bg-light border h-100">
							<div class="small text-muted mb-1">ผู้ขอใช้รถ</div>
							<div class="fw-semibold text-dark"><?=htmlspecialchars((string)($arr['car']['name'] ?? '-'), ENT_QUOTES, 'UTF-8');?></div>
						</div>
					</div>
					<div class="col-12 col-md-6">
						<div class="p-3 rounded bg-light border h-100">
							<div class="small text-muted mb-1">พนักงานขับรถ / ทะเบียนรถ</div>
							<div class="fw-semibold text-dark">
								<?=htmlspecialchars((string)($arr['car']['driver'] ?? '-'), ENT_QUOTES, 'UTF-8');?>
								<?php if (!empty($arr['car']['tabain'])) { ?>
									<span class="badge bg-secondary ms-1"><?=htmlspecialchars((string)$arr['car']['tabain'], ENT_QUOTES, 'UTF-8');?></span>
								<?php } ?>
								<?php if (!empty($arr['car']['year'])) { ?>
									<span class="badge bg-light text-dark border ms-1">ปี <?=htmlspecialchars((string)$arr['car']['year'], ENT_QUOTES, 'UTF-8');?></span>
								<?php } ?>
							</div>
						</div>
					</div>
					<div class="col-12 col-md-6">
						<div class="p-3 rounded bg-light border h-100">
							<div class="small text-muted mb-1">วันที่เดินทาง</div>
							<div class="fw-semibold text-dark"><?=htmlspecialchars((string)($arr['car']['date1'] ?? ''), ENT_QUOTES, 'UTF-8');?> ถึงวันที่ <?=htmlspecialchars((string)($arr['car']['date2'] ?? ''), ENT_QUOTES, 'UTF-8');?></div>
						</div>
					</div>
					<div class="col-6 col-md-3">
						<div class="p-3 rounded bg-light border h-100">
							<div class="small text-muted mb-1">เวลา</div>
							<div class="fw-semibold text-dark"><?=htmlspecialchars((string)($arr['car']['time1'] ?? '-'), ENT_QUOTES, 'UTF-8');?> น.</div>
						</div>
					</div>
					<div class="col-6 col-md-3">
						<div class="p-3 rounded bg-light border h-100">
							<div class="small text-muted mb-1">จำนวนวัน</div>
							<div class="fw-semibold text-dark"><?=htmlspecialchars((string)($arr['car']['sumday'] ?? '-'), ENT_QUOTES, 'UTF-8');?> วัน</div>
						</div>
					</div>
					<div class="col-12">
						<div class="p-3 rounded bg-light border">
							<div class="small text-muted mb-1">เรื่อง</div>
							<div class="fw-semibold text-dark"><?=htmlspecialchars((string)($arr['car']['topic'] ?? '-'), ENT_QUOTES, 'UTF-8');?></div>
						</div>
					</div>
					<div class="col-12">
						<div class="p-3 rounded bg-light border">
							<div class="small text-muted mb-1">สถานที่</div>
							<div class="fw-semibold text-dark"><?=htmlspecialchars((string)($arr['car']['na'] ?? '-'), ENT_QUOTES, 'UTF-8');?></div>
						</div>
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
