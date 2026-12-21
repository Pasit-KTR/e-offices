<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<link href="style_web.css" rel="stylesheet" type="text/css">
<style>
.mo-st-card { max-width: 860px; margin: 16px auto; background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; box-shadow: 0 4px 16px rgba(15,23,42,.06); overflow: hidden; }
.mo-st-head { background: linear-gradient(135deg, #f8fafc 0%, #eef2ff 100%); border-bottom: 1px solid #e2e8f0; padding: 14px 20px; }
.mo-st-sec { border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px; background: #fff; }
.mo-st-sec--warn { border-color: #fecaca; background: #fffafa; }
.mo-st-opt { display: flex; align-items: flex-start; gap: 10px; padding: 11px 13px; border: 1.5px solid #e2e8f0; border-radius: 10px; cursor: pointer; background: #fff; transition: all .15s ease; }
.mo-st-opt:hover { border-color: #93c5fd; background: #f8fbff; }
.mo-st-opt.is-active { border-color: #2563eb; background: #eff6ff; box-shadow: 0 0 0 3px rgba(37,99,235,.1); }
.mo-st-opt--warn.is-active { border-color: #dc2626; background: #fef2f2; box-shadow: 0 0 0 3px rgba(220,38,38,.1); }
.mo-st-panel { margin-top: 12px; padding: 12px 14px; border-radius: 10px; background: #f8fafc; border: 1px solid #cbd5e1; }
.mo-st-pick { display: flex; align-items: center; gap: 8px; padding: 8px 12px; border: 1px solid #e2e8f0; border-radius: 8px; cursor: pointer; background: #fff; }
.mo-st-pick:hover { border-color: #93c5fd; }
</style>
<script type="text/javascript">
function moStSelectComment(val) {
	var map = { '5': 'group1', '7': 'group3', '9': 'group4', '11': 'group2' };
	for (var k in map) {
		var g = document.getElementById(map[k]);
		var card = document.getElementById('st_opt_' + k);
		if (k === val) {
			if (card) card.classList.add('is-active');
			if (g) {
				g.style.display = 'block';
				var cats = g.querySelectorAll('input[name="CATEGORY"]');
				if (cats.length === 1) cats[0].checked = true;
			}
		} else {
			if (card) card.classList.remove('is-active');
			if (g) {
				g.style.display = 'none';
				var cats = g.querySelectorAll('input[name="CATEGORY"]');
				for (var i = 0; i < cats.length; i++) cats[i].checked = false;
			}
		}
	}
}
function checkregis() {
	var c1 = document.querySelector('form[name="myform"] input[name="COMMENT1"]:checked');
	if (!c1) {
		alert('กรุณาเลือกรายการเสนอ');
		return false;
	}
	var map = { '5': 'group1', '7': 'group3', '9': 'group4', '11': 'group2' };
	var gid = map[c1.value];
	if (gid) {
		var g = document.getElementById(gid);
		var picked = g ? g.querySelector('input[name="CATEGORY"]:checked') : null;
		if (!picked) {
			alert('กรุณาเลือกผู้รับเสนอ');
			return false;
		}
	}
	return true;
}
</script>
	<TABLE cellSpacing=0 cellPadding=0 width=100% height=500 border=0>
      <TBODY>
        <TR>
           <TD vAlign=top>
		  <!-- user -->
				<TABLE width="950" align=center cellSpacing=0 cellPadding=0 bgcolor=FFFFFF border=0>
				<TR>
					<TD>
 <?php 
 if($_GET['op'] == "car_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไข Database Edit
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['car'] = $db->select_query("SELECT * FROM ".TB_CAR." WHERE id='".$_GET['id']."' ");
		$arr['car'] = $db->fetch($res['car']);
		$db->closedb ();
		//require("includes/class.resizepic.php");
		//$FILE = $_FILES['FILE'];
		$FILES = $_FILES['filesw'];
		$cur_cat_car = trim((string)($arr['car']['category'] ?? ''));
		$cur_uid_str = (string)intval($arr['user']['id'] ?? 0);
		if ($cur_cat_car !== 'CAR_POOL' && $cur_cat_car !== $cur_uid_str) {
			echo "<script language='javascript'>alert('รายการนี้มีเจ้าหน้าที่ท่านอื่นดำเนินการไปแล้ว');window.location='?name=car&op=car_read&category=" . intval($arr['user']['id'] ?? 0) . "';</script>";
			exit();
		}
		if ((!$_POST['CATEGORY'])){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
/*		}
		if ((( $FILE['type']!="image/gif" ) AND ($FILE['type']!="image/jpg") AND ($FILE['type']!="image/jpeg") AND ($FILE['type']!="image/pjpeg")) AND $FILE['size']){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณาใช้ไฟล์นามสกุล jpg เท่านั้น')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}else{
			@copy ($FILE['tmp_name'] , "caricon/".$arr[car][post_date].".jpg" );
			$original_image = "caricon/".$arr[car][post_date].".jpg" ;
			$desired_width = _Icar_W ;
			$desired_height = _Icar_H ;
			$image = new hft_image($original_image);
			$image->resize($desired_width, $desired_height, '0');
			$image->output_resized("caricon/".$arr[car][post_date].".jpg", "JPG");
*/		}

		$post_driver_sel = trim((string)($_POST['DRIVER_SEL'] ?? ''));
		if ($post_driver_sel === '__OTHER__') {
			$post_driver = trim((string)($_POST['DRIVER_OTHER'] ?? ''));
		} elseif (isset($_POST['DRIVER_SEL'])) {
			$post_driver = $post_driver_sel;
		} else {
			$post_driver = trim((string)($_POST['DRIVER'] ?? ''));
		}

		if ($FILES['tmp_name'] != '' )
{
			   unlink($arr['car']['full_text'] ,"car/".$arr['car']['full_text']);
                if ( $upload=copy( $FILES['tmp_name'], "car/".TIMESTAMP."_$FILES[name]")) {
                }else{
                        print "<center><font color='red'>เกิดความผิดพลาด ไม่สามารถ UpLoad ไฟล์ $FILES[name] ได้</font></center><br>";
                }

		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_CAR,array(
			"category"=>"$_POST[CATEGORY]",
			"tabain"=>"$_POST[TABAIN]",
			"driver"=>$post_driver,
			"reson"=>"$_POST[RESON]",
			"comment1"=>"$_POST[COMMENT1]",
			"laysen2"=>"$_POST[LAYSEN2]",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();

} else {
		//ทำการแก้ไขข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_CAR,array(
			"category"=>"$_POST[CATEGORY]",
			"tabain"=>"$_POST[TABAIN]",
			"driver"=>$post_driver,
			"reson"=>"$_POST[RESON]",
			"comment1"=>"$_POST[COMMENT1]",
			"laysen2"=>"$_POST[LAYSEN2]",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();
}

		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการบันทึกเสนอ เรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=car&op=car_read&category=".$arr['user']['id']."\">";
		$ProcessOutput .= "";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "car_edit"){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['car'] = $db->select_query("SELECT * FROM ".TB_CAR." WHERE id='".$_GET['id']."' ");
		$arr['car'] = $db->fetch($res['car']);
		$db->closedb ();

//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['yearla'] = $db->select_query("SELECT * FROM ".TB_YEARLA_CAT." ORDER BY id ");
		$arr['yearla'] = $db->fetch($res['yearla']);	

		?>
<FORM NAME="myform" METHOD=POST ACTION="?name=car&file=sentturagan&op=car_edit&action=edit&id=<?=$_GET['id'];?>" enctype="multipart/form-data" onSubmit="return checkregis()">
<?php 
$_GET['id'] = intval($_GET['id']);
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['car'] = $db->select_query("SELECT * FROM ".TB_CAR." WHERE id='$_GET[id]' ");
$arr['car'] = $db->fetch($res['car']);
$db->closedb ();
if(!$arr['car']['id']){
	echo "<BR><BR><BR><BR><CENTER><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\" ><BR><BR><B>ไม่มีเรื่อง</B></CENTER><BR><BR><BR><BR>";
}else{
	$FilecarTopic = "cardata/".$arr['car']['post_date'].".txt";
	$file_open = @fopen($FilecarTopic, "r");
	$content = (is_resource($file_open) && ($__sz = (int)@filesize($FilecarTopic)) > 0 ? @fread($file_open, $__sz) : "");
	$Detail = stripslashes(FixQuotes($content));
	if (function_exists('mo_sec_sanitize_html')) $Detail = mo_sec_sanitize_html($Detail);
	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$q['Pageview'] = "UPDATE ".TB_CAR." SET pageview = pageview+1 WHERE id = '".$_GET['id']."' ";
	$sql['Pageview'] = mysql_query ( $q['Pageview'] ) or sql_error ( "db-query",mysql_error() );
	$db->closedb ();
?>

<table width="900" border="0" cellspacing="0" cellpadding="0">
    <tr> 
   <td width="850"align="center">&nbsp;แบบขออนุญาตใช้รถยนต์&nbsp;&nbsp;&nbsp;</td>
   </tr>
   <tr> 
   <td width="850"align="right">&nbsp;แบบ 3&nbsp;&nbsp;&nbsp;</td>
   </tr>
<tr>
<td>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<B>วันที่&nbsp;&nbsp;<?php echo ("".thai_date_fullmonth(strtotime($arr['car']['date']))."" );?>
</td>
  </tr>
   <tr>
   <td>
 <B>เรียน&nbsp;&nbsp;ผู้อำนวยการ<?=WEB_TITLE;?></B>
<BR>
 &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<B>ข้าพเจ้า&nbsp;&nbsp;<?=$arr['car']['name'];?>&nbsp;&nbsp;ตำแหน่ง&nbsp;&nbsp;<?=$arr['car']['position'];?> <?=$arr['car']['kom'];?>&nbsp;&nbsp;สังกัด <?=WEB_TITLE;?>&nbsp;&nbsp;
 	  <?php 
		 if($arr['car']['person']){ 	  
	?>
 พร้อมด้วย&nbsp;&nbsp;<?=$arr['car']['person'];?> 
 <?php  } else {echo "";}?>
 ขออนุญาตใช้รถเพื่อ&nbsp;&nbsp;<?=$arr['car']['topic'];?> &nbsp;&nbsp;ณ&nbsp;&nbsp;<?=$arr['car']['na'];?> &nbsp;&nbsp; มีคนนั่ง&nbsp;&nbsp;<?=$arr['car']['num'];?>&nbsp;&nbsp;คน&nbsp;&nbsp;ตั้งแต่วันที่&nbsp;&nbsp;<?php echo ("".thai_date_fullmonth(strtotime($arr['car']['date1']))."" );?>&nbsp;&nbsp;เวลา&nbsp;&nbsp;<?=$arr['car']['time1'];?>&nbsp;&nbsp;น.&nbsp;&nbsp;ถึงวันที่&nbsp;&nbsp;<?php echo ("".thai_date_fullmonth(strtotime($arr['car']['date2']))."" );?>&nbsp;&nbsp;เวลา&nbsp;&nbsp;<?=$arr['car']['time2'];?>&nbsp;&nbsp;น.&nbsp;&nbsp; จำนวน&nbsp;&nbsp;<?=$arr['car']['sumday'];?>&nbsp;&nbsp;วัน&nbsp;&nbsp;โดยใช้น้ำมันเชื้อเพลิงจาก  <?=($arr['car']['pay']);?></B>
  <td>
<tr>
<BR>
<td align="center">
<BR>
		<?php 
	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['car']['cat']."'  ");
	$arr['user'] = $db->fetch($res['user']);
?>
<IMG SRC="laysen/<?=$arr['car']['cat'];?>.jpg">
<BR>
	(<?=$arr['user']['category_name'];?>)
	<BR>
	<?=$arr['user']['posit'];?>
<?php 
					 if($arr['user']['work']=='2'){ 	  
?>
<?=$arr['user']['school'];?>
<?php  }?>
<?php 
					 if($arr['user']['work']=='3'){ 	  
?>
<?=$arr['user']['school'];?>
<?php  }?>
	<BR>ผู้ขออนุญาต
<?php 
					 if($arr['car']['laysen3']){ 	  
?>
<?php 
	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['car']['laysen3']."'  ");
	$arr['user'] = $db->fetch($res['user']);
?>
<BR>
<IMG SRC="laysen/<?=$arr['car']['laysen3'];?>.jpg">
<BR>
	   (<?=$arr['user']['category_name'];?>)
	<BR>
	ผู้อำนวยการ<?=$arr['car']['kom'];?>
<?php  }?>
</td>
  </tr>
<tr>
<td>

<?php 
					 if($arr['car']['full_text']){ 	  
?>
<BR>
<b><FONT COLOR="#990000">เอกสารแนบ</FONT></B> [<a href="data/car/<?=$arr['car']['full_text'];?>" target="_blank"><b>ไฟล์ที่ 1</b></A>]  
		  <?php  } else {
		 echo "";
	 }?>
	 <BR>
</td>
</tr>
<tr>
<td  align="center">
<?php
	$__req_tabain = trim((string)($arr['car']['tabain'] ?? ''));
	$__req_driver = trim((string)($arr['car']['driver'] ?? ''));
	$__cur_tabain = $__req_tabain;
	$__cur_driver = trim((string)($arr['car']['driver'] ?? ''));
	$__drv_list = array();
	$__chk_drv = @mysql_query("SHOW COLUMNS FROM `" . TB_user . "` LIKE 'driver_mgr'");
	if ($__chk_drv && @mysql_num_rows($__chk_drv) > 0) {
		$__chk_dsort = @mysql_query("SHOW COLUMNS FROM `" . TB_user . "` LIKE 'driver_sort'");
		$__drv_ord = ($__chk_dsort && @mysql_num_rows($__chk_dsort) > 0)
			? "(CASE WHEN driver_sort > 0 THEN 0 ELSE 1 END) ASC, driver_sort ASC, id ASC"
			: "id ASC";
		$__q_drv = $db->select_query("SELECT id, category_name FROM `" . TB_user . "` WHERE status='1' AND (driver_mgr='20' OR work='20') ORDER BY {$__drv_ord}");
		while ($__q_drv && ($__dr = $db->fetch($__q_drv))) {
			$__dn = trim((string)($__dr['category_name'] ?? ''));
			if ($__dn !== '') $__drv_list[] = $__dn;
		}
	}
	if ($__cur_driver === '' && !empty($__drv_list)) {
		$__cur_driver = $__drv_list[0];
	}
	$__is_other_drv = ($__cur_driver !== '' && !in_array($__cur_driver, $__drv_list, true));
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$mo_dir_target = mo_active_director_target($db);
	$db->closedb();
?>

<div class="mo-st-card text-start">
	<div class="mo-st-head d-flex flex-wrap align-items-center justify-content-between gap-2">
		<div class="fw-bold text-dark fs-6">🚗 ความเห็นเจ้าหน้าที่ควบคุมยานพาหนะ</div>
		<span class="badge text-bg-light border text-dark">
			ผู้ขอประสงค์ใช้: <strong><?= htmlspecialchars($__req_tabain !== '' ? $__req_tabain : 'ไม่ระบุ', ENT_QUOTES, 'UTF-8'); ?></strong>
			· คนขับ: <strong><?= htmlspecialchars($__req_driver !== '' ? $__req_driver : 'ไม่ระบุ', ENT_QUOTES, 'UTF-8'); ?></strong>
		</span>
	</div>

	<div class="p-3 p-md-4 d-flex flex-column gap-3">
		<!-- 1. กรณีจัดรถได้ -->
		<div class="mo-st-sec">
			<div class="fw-bold text-primary mb-3">1. ควรอนุญาตให้ใช้รถยนต์ส่วนกลาง</div>
			<div class="row g-3 mb-3">
				<div class="col-12 col-md-6">
					<label class="form-label small fw-semibold text-dark mb-1">หมายเลขทะเบียนรถ</label>
					<select name="TABAIN" class="form-select">
						<option value="">-- เลือกทะเบียนรถ --</option>
						<?php
						$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
						$res['category'] = $db->select_query("SELECT * FROM ".TB_TABAINCAR." WHERE status='1' ORDER BY id ");
						while ($arr['category'] = $db->fetch($res['category'])) {
							$__cname = (string)$arr['category']['name'];
							$__sel = ($__cur_tabain !== '' && $__cur_tabain === trim($__cname)) ? ' selected' : '';
							echo '<option value="' . htmlspecialchars($__cname, ENT_QUOTES, 'UTF-8') . '"' . $__sel . '>' . htmlspecialchars($__cname, ENT_QUOTES, 'UTF-8') . '</option>';
						}
						$db->closedb();
						?>
					</select>
				</div>
				<div class="col-12 col-md-6">
					<label class="form-label small fw-semibold text-dark mb-1">โดยให้ทำหน้าที่พนักงานขับรถ</label>
					<select name="DRIVER_SEL" id="st-driver-sel" class="form-select" onchange="moStToggleDriverOther()">
						<?php if (empty($__drv_list)): ?>
							<option value=""<?= $__cur_driver === '' ? ' selected' : ''; ?>>ไม่ระบุชื่อคนขับ</option>
						<?php endif; ?>
						<?php foreach ($__drv_list as $__dn): ?>
							<option value="<?= htmlspecialchars($__dn, ENT_QUOTES, 'UTF-8'); ?>"<?= $__cur_driver === $__dn ? ' selected' : ''; ?>><?= htmlspecialchars($__dn, ENT_QUOTES, 'UTF-8'); ?></option>
						<?php endforeach; ?>
						<option value="__OTHER__"<?= $__is_other_drv ? ' selected' : ''; ?>>อื่น ๆ (ระบุชื่อ)</option>
					</select>
					<div id="st-driver-other-wrap" class="mt-2" style="<?= $__is_other_drv ? '' : 'display:none;'; ?>">
						<input name="DRIVER_OTHER" id="st-driver-other" type="text" class="form-control form-control-sm" placeholder="ระบุชื่อพนักงานขับรถ" value="<?= htmlspecialchars($__is_other_drv ? $__cur_driver : '', ENT_QUOTES, 'UTF-8'); ?>">
					</div>
				</div>
			</div>
			<script>
			function moStToggleDriverOther() {
				var sel = document.getElementById('st-driver-sel');
				var wrap = document.getElementById('st-driver-other-wrap');
				var inp = document.getElementById('st-driver-other');
				if (!sel || !wrap) return;
				var isOther = (sel.value === '__OTHER__');
				wrap.style.display = isOther ? '' : 'none';
				if (isOther && inp) inp.focus();
			}
			</script>

			<div class="small fw-semibold text-dark mb-2">เสนอผู้บังคับบัญชาพิจารณา:</div>
			<div class="row g-2">
				<div class="col-12 col-md-4">
					<label class="mo-st-opt h-100" id="st_opt_5">
						<input class="form-check-input mt-1" type="radio" name="COMMENT1" id="rdo1" value="5" onclick="moStSelectComment('5')">
						<div>
							<div class="fw-bold text-dark">👤 เสนอ ผอ.กลุ่ม</div>
							<div class="small text-muted">ส่งผู้อำนวยการกลุ่ม</div>
						</div>
					</label>
				</div>
				<div class="col-12 col-md-4">
					<label class="mo-st-opt h-100" id="st_opt_7">
						<input class="form-check-input mt-1" type="radio" name="COMMENT1" id="rdo2" value="7" onclick="moStSelectComment('7')">
						<div>
							<div class="fw-bold text-dark">🏛️ เสนอรองผู้บริหาร</div>
							<div class="small text-muted">ส่งรองผู้อำนวยการ</div>
						</div>
					</label>
				</div>
				<div class="col-12 col-md-4">
					<label class="mo-st-opt h-100" id="st_opt_9">
						<input class="form-check-input mt-1" type="radio" name="COMMENT1" id="rdo_dir" value="9" onclick="moStSelectComment('9')">
						<div>
							<div class="fw-bold text-dark">⭐ เสนอผู้อำนวยการ/รักษาการ</div>
							<div class="small text-muted">เสนอผู้มีอำนาจอนุญาต</div>
						</div>
					</label>
				</div>
			</div>

			<div id="group1" class="mo-st-panel" style="display:none;">
				<div class="small fw-semibold text-primary mb-2">เลือกผู้อำนวยการกลุ่ม:</div>
				<div class="row g-2">
					<?php
					$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
					$res_g = $db->select_query("SELECT * FROM ".TB_user." WHERE odgroup='4' and status='1' ORDER BY id DESC");
					while ($row_g = $db->fetch($res_g)) {
					?>
					<div class="col-12 col-md-6">
						<label class="mo-st-pick">
							<input class="form-check-input mt-0" type="radio" name="CATEGORY" value="<?= intval($row_g['id']); ?>">
							<span class="small fw-semibold text-dark"><?= htmlspecialchars((string)$row_g['category_name'], ENT_QUOTES, 'UTF-8'); ?></span>
						</label>
					</div>
					<?php } $db->closedb(); ?>
				</div>
			</div>

			<div id="group3" class="mo-st-panel" style="display:none;">
				<div class="small fw-semibold text-primary mb-2">เลือกรองผู้อำนวยการ:</div>
				<div class="row g-2">
					<?php
					$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
					$res_d = $db->select_query("SELECT * FROM ".TB_user." WHERE work='3' and odpr!='D2' and status='1' ORDER BY id DESC");
					while ($row_d = $db->fetch($res_d)) {
					?>
					<div class="col-12 col-md-6">
						<label class="mo-st-pick">
							<input class="form-check-input mt-0" type="radio" name="CATEGORY" value="<?= intval($row_d['id']); ?>">
							<span class="small fw-semibold text-dark"><?= htmlspecialchars((string)$row_d['category_name'], ENT_QUOTES, 'UTF-8'); ?></span>
						</label>
					</div>
					<?php } $db->closedb(); ?>
				</div>
			</div>

			<div id="group4" class="mo-st-panel" style="display:none;background:#eef6ff;border-color:#bfdbfe;">
				<?php if ($mo_dir_target['id'] > 0): ?>
					<input type="radio" name="CATEGORY" value="<?= intval($mo_dir_target['id']); ?>" style="display:none;">
					<div class="small">
						จะเสนอไปยังผู้ปฏิบัติหน้าที่ปัจจุบันอัตโนมัติ:
						<strong class="text-primary"><?= htmlspecialchars($mo_dir_target['name'], ENT_QUOTES, 'UTF-8'); ?></strong>
						<span class="text-muted">(<?= htmlspecialchars($mo_dir_target['role_text'], ENT_QUOTES, 'UTF-8'); ?>)</span>
					</div>
				<?php else: ?>
					<div class="small text-danger fw-semibold">ไม่พบข้อมูลผู้ปฏิบัติหน้าที่ ผอ./รักษาการ กรุณาตั้งค่าที่เมนูจัดการการปฏิบัติราชการ</div>
				<?php endif; ?>
			</div>
		</div>

		<!-- 2. กรณีไม่สามารถจัดรถได้ -->
		<div class="mo-st-sec mo-st-sec--warn">
			<div class="fw-bold text-danger mb-2">2. อื่นๆ (กรณีไม่สามารถจัดรถให้ได้)</div>
			<div class="mb-2">
				<input name="RESON" type="text" class="form-control" placeholder="ระบุเหตุผลกรณีไม่สามารถจัดรถให้ได้ (เช่น รถไม่ว่าง / ซ่อมบำรุง)...">
			</div>
			<label class="mo-st-opt mo-st-opt--warn" id="st_opt_11">
				<input class="form-check-input mt-1" type="radio" name="COMMENT1" id="rdo3" value="11" onclick="moStSelectComment('11')">
				<div>
					<div class="fw-bold text-danger">↩️ ส่งคืนผู้ขออนุญาต</div>
					<div class="small text-muted">ส่งกลับให้เจ้าของเรื่องรับทราบ / แก้ไข</div>
				</div>
			</label>
			<div id="group2" class="mo-st-panel" style="display:none;">
				<label class="mo-st-pick">
					<input class="form-check-input mt-0" type="radio" name="CATEGORY" value="<?= intval($arr['car']['cat']); ?>">
					<span class="small fw-semibold text-dark">ส่งคืนเจ้าของเรื่อง (<?= htmlspecialchars((string)($arr['car']['name'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?>)</span>
				</label>
			</div>
		</div>

		<?php
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		$db->closedb();
		?>
		<div class="d-flex flex-wrap justify-content-center gap-2 pt-2">
			<input type="hidden" name="LAYSEN2" value="<?= intval($arr['user']['id'] ?? 0); ?>">
			<button type="submit" name="submit" class="btn btn-primary px-4 py-2 fw-semibold">💾 บันทึกเสนอ</button>
			<a href="?name=car&amp;op=car_read&amp;category=<?= intval($arr['user']['id'] ?? 0); ?>" class="btn btn-outline-secondary px-4 py-2">← กลับ</a>
		</div>
	</div>
</div>
<?php 
}
 { 	  
?>
<?php  } ?>
<BR>
</FORM>
<BR><BR>
<?php 
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "car_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevel($_SESSION['user_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['car'] = $db->select_query("SELECT * FROM ".TB_CAR." WHERE id='".$value."' ");
			$arr['car'] = $db->fetch($res['car']);
			$db->del(TB_CAR," id='".$value."' "); 

			@unlink("cardata/".$arr['car']['post_date'].".txt");
			@unlink("caricon/".$arr['car']['post_date'].".jpg");
			@unlink("car/".$arr['car']['full_text']);
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=user&file=car\"><B>กลับหน้า จัดการ</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "car_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLevel($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$db->del(TB_CAR," id='".$_GET[id]."' ");
			$res['car'] = $db->select_query("SELECT * FROM ".TB_CAR." WHERE id='".$_GET['id']."' ");
			$arr['car'] = $db->fetch($res['car']);
			$db->del(TB_CAR," id='".$_GET['id']."' "); 

			@unlink("cardata/".$arr['car']['post_date'].".txt");
			@unlink("caricon/".$arr['car']['post_date'].".jpg");
			@unlink("car/".$arr['car']['full_text']);
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=user&file=car\"><B>กลับหน้า จัดการขุมความรู้</B></A>";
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