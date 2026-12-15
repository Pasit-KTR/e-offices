<link href="style_web.css" rel="stylesheet" type="text/css" />
<script src="assets/vendor/jquery-4.0.0/jquery.min.js"></script>
<style>
.mo-action-card {
	border: 1px solid #e2e8f0;
	border-radius: 14px;
	box-shadow: 0 4px 18px rgba(15, 23, 42, 0.06);
	overflow: hidden;
	background: #fff;
}
.mo-action-card .mo-action-header {
	background: linear-gradient(135deg, #f8fafc 0%, #eef2ff 100%);
	border-bottom: 1px solid #e2e8f0;
	padding: 14px 20px;
}
.mo-step-pill {
	display: flex;
	align-items: center;
	gap: 8px;
	padding: 10px 12px;
	border: 1.5px solid #e2e8f0;
	border-radius: 10px;
	background: #fff;
	cursor: pointer;
	transition: all .15s ease;
	font-weight: 500;
	font-size: 0.92rem;
	user-select: none;
	margin: 0;
}
.mo-step-pill:hover {
	border-color: #93c5fd;
	background: #f8fafc;
}
.mo-step-pill.is-active {
	border-color: #2563eb;
	background: #eff6ff;
	color: #1d4ed8;
	box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.12);
}
.mo-step-pill.is-danger.is-active {
	border-color: #dc2626;
	background: #fef2f2;
	color: #b91c1c;
	box-shadow: 0 0 0 2px rgba(220, 38, 38, 0.12);
}
.mo-step-pill.is-success.is-active {
	border-color: #16a34a;
	background: #f0fdf4;
	color: #15803d;
	box-shadow: 0 0 0 2px rgba(22, 163, 74, 0.12);
}
.mo-recipient-box {
	background: #f8fafc;
	border: 1px solid #e2e8f0;
	border-radius: 10px;
	padding: 14px 16px;
	margin-top: 12px;
}
.mo-recipient-item {
	display: flex;
	align-items: center;
	gap: 8px;
	padding: 8px 12px;
	background: #fff;
	border: 1px solid #e2e8f0;
	border-radius: 8px;
	cursor: pointer;
	transition: all .12s ease;
	margin: 0;
	font-size: 0.92rem;
}
.mo-recipient-item:hover {
	border-color: #93c5fd;
	background: #f0f9ff;
}
.mo-recipient-item.is-selected {
	border-color: #2563eb;
	background: #eff6ff;
	font-weight: 600;
	color: #1e40af;
}
.mo-opinion-chip {
	display: inline-flex;
	align-items: center;
	gap: 6px;
	padding: 7px 13px;
	border: 1px solid #cbd5e1;
	border-radius: 999px;
	background: #fff;
	cursor: pointer;
	font-size: 0.88rem;
	transition: all .15s ease;
	user-select: none;
	margin: 0;
}
.mo-opinion-chip:hover {
	border-color: #60a5fa;
	background: #f8fafc;
}
.mo-opinion-chip.is-active {
	border-color: #2563eb;
	background: #2563eb;
	color: #fff;
}
</style>
<script type="text/javascript">
function moSelectAction(checkboxEl, groupNum) {
	var allChecks = document.querySelectorAll('.mo-action-chk');
	for (var i = 0; i < allChecks.length; i++) {
		if (allChecks[i] !== checkboxEl) {
			allChecks[i].checked = false;
		}
		var pill = allChecks[i].closest('.mo-step-pill');
		if (pill) {
			pill.classList.toggle('is-active', allChecks[i].checked);
		}
	}

	var allGroups = ['group1', 'group2', 'group3', 'group4', 'group5'];
	for (var g = 0; g < allGroups.length; g++) {
		var box = document.getElementById(allGroups[g]);
		if (!box) continue;
		var isTarget = checkboxEl.checked && (allGroups[g] === 'group' + groupNum);
		box.style.display = isTarget ? '' : 'none';
		if (!isTarget) {
			var radios = box.querySelectorAll('input[type="radio"]');
			for (var r = 0; r < radios.length; r++) {
				radios[r].checked = false;
				var item = radios[r].closest('.mo-recipient-item');
				if (item) item.classList.remove('is-selected');
			}
		} else {
			var targetRadios = box.querySelectorAll('input[type="radio"]');
			if (targetRadios.length === 1) {
				targetRadios[0].checked = true;
				var singleItem = targetRadios[0].closest('.mo-recipient-item');
				if (singleItem) singleItem.classList.add('is-selected');
			}
		}
	}
}

function moHighlightRecipient(radioEl) {
	var allItems = document.querySelectorAll('.mo-recipient-item');
	for (var i = 0; i < allItems.length; i++) {
		allItems[i].classList.remove('is-selected');
	}
	var item = radioEl.closest('.mo-recipient-item');
	if (item && radioEl.checked) {
		item.classList.add('is-selected');
	}
}

function moToggleOpinion(checkboxEl) {
	var allOps = document.querySelectorAll('.mo-opinion-chk');
	for (var i = 0; i < allOps.length; i++) {
		if (allOps[i] !== checkboxEl) {
			allOps[i].checked = false;
		}
		var chip = allOps[i].closest('.mo-opinion-chip');
		if (chip) {
			chip.classList.toggle('is-active', allOps[i].checked);
		}
	}
}

function checkregis() {
	var checkedAction = document.querySelector('.mo-action-chk:checked');
	if (!checkedAction) {
		alert('กรุณาเลือกการดำเนินการ 1 หัวข้อ');
		return false;
	}
	var checkedCat = document.querySelector('input[name="CATEGORY"]:checked');
	if (!checkedCat) {
		alert('กรุณาเลือกรายชื่อผู้รับหนังสือ');
		return false;
	}
	return true;
}
</script>
	<TABLE cellSpacing=0 cellPadding=0 width=100% height=500 border=0>
      <TBODY>
        <TR>
          <TD  vAlign=top>
		 <BR>
				<TABLE width="70%" align=center cellSpacing=0 cellPadding=0 border=0 background="images/128.jpg">
				<TR>
					<TD>
<?php 
if($_GET['op'] == "tkk1_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไข Database Edit
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
	//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk1'] = $db->select_query("SELECT * FROM ".TB_TKK1." WHERE id='".$_GET['id']."' ");
		$arr['tkk1'] = $db->fetch($res['tkk1']);
		$db->closedb ();
		//require("includes/class.resizepic.php");
		//$FILE = $_FILES['FILE'];
		$FILES = $_FILES['filesw'];
		if (!$_POST['CATEGORY'] OR !$_POST['NAMECOM']){
			echo "<script language='javascript'>" ;
			echo "alert('ท่านไม่ได้คลิกเลือกรายชื่อ หรือ ท่านไม่ได้ให้ความเห็น')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
	}
		//ทำการแก้ไขข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK1,array(
			"category"=>"$_POST[CATEGORY]",
			"comment1"=>"$_POST[COMMENT1]",
			"comment_b"=>"$_POST[COMMENT_B]",
			"namecom"=>"$_POST[NAMECOM]",
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();

} else {
		//ทำการแก้ไขข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK1,array(
			"category"=>"$_POST[CATEGORY]",
			"comment1"=>"$_POST[COMMENT1]",
			"comment_b"=>"$_POST[COMMENT_B]",
			"namecom"=>"$_POST[NAMECOM]",
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();
}
$_GET['id'] = intval($_GET['id']);
$__work_sign = (($_POST['COMMENT_B'] ?? '') == '18') ? '5' : '';
//ทำการเพิ่มข้อมูลลงดาต้าเบส
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$db->add_db(TB_TKK1_COMMENT,array(
	"tkk1_id"=>"$_GET[id]",
	"detail"=>"".($_POST['DETAIL'] ?? '')."",
	"comment"=>"".($_POST['COMMENT'] ?? '')."",
	"work"=>$__work_sign,
    "laysen1"=>"$_POST[LAYSEN1]",
	"post_date"=>"".TIMESTAMP.""
));
$db->closedb ();
		
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการผ่านหนังสือ เรียบร้อยแล้ว</B></FONT><BR><BR>";
		if (basename($_SERVER['PHP_SELF'] ?? '') === 'popup2.php') {
			$ProcessOutput .= "<script>setTimeout(function(){try{if(window.opener&&!window.opener.closed){window.opener.location.reload();}}catch(e){}window.close();},600);</script>";
		} else {
			$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=tkk1&op=tkk1_read&category=".$arr['user']['id']."\">";
		}
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";

	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk1_edit"){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if(CheckLevelUser($_SESSION['user_user'], $_GET['op'])){
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk1'] = $db->select_query("SELECT * FROM ".TB_TKK1." WHERE id='".$_GET['id']."' ");
		$arr['tkk1'] = $db->fetch($res['tkk1']);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk1']['cat']."'  ");
		$arr['user'] = $db->fetch($res['user']);
		$db->closedb ();

		//อ่านค่าจากไฟล์ Text เพื่อแก้ไข
		$Filetkk1Topic = DATA_DIR."/tkk1text/".$arr['tkk1']['post_date'].".txt";
		$file_open = @fopen($Filetkk1Topic, "r");
		$TextContent = (is_resource($file_open) && ($__sz = (int)@filesize($Filetkk1Topic)) > 0 ? @fread($file_open, $__sz) : "");
		if (is_resource($file_open)) @fclose($file_open);
		$TextContent = stripslashes($TextContent);
		?>

<FORM NAME="myform" METHOD=POST ACTION="?name=tkk1&file=readtwo&op=tkk1_edit&action=edit&id=<?=$_GET['id'];?>" enctype="multipart/form-data" onSubmit="return checkregis()">
<TABLE width="70%" align=center cellSpacing=0 cellPadding=0 border=0>
<?php 
$_GET['id'] = intval($_GET['id']);
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['tkk1'] = $db->select_query("SELECT * FROM ".TB_TKK1." WHERE id='$_GET[id]' ");
$arr['tkk1'] = $db->fetch($res['tkk1']);
$db->closedb ();
{
	$Filetkk1Topic = DATA_DIR."/tkk1text/".$arr['tkk1']['post_date'].".txt";
	$file_open = @fopen($Filetkk1Topic, "r");
	$content = (is_resource($file_open) && ($__sz = (int)@filesize($Filetkk1Topic)) > 0 ? @fread($file_open, $__sz) : "");
	$Detail = stripslashes(FixQuotes($content));
?>
<TR>
<TD>
<table width="750" border="0" cellspacing="0" cellpadding="0">
   <tr> 
    <td width="750"><IMG SRC="images/crut.png">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<B><FONT COLOR="#000000" size=5>บันทึกข้อความ</FONT></B></td>
  </tr>
  <tr> 
    <td><FONT size=3><B>ส่วนราชการ  </B>&nbsp;&nbsp;<?=WEB_TITLE;?>&nbsp;&nbsp;<?=$arr['tkk1']['kom'];?></FONT></td>
  </tr>
<tr> 
    <td><FONT size=3><B>ที่</B>..............................................................................<?php echo thainumDigit(ThaiTimeConvert($arr['tkk1']['post_date'],'2',''));?></td>
  </tr> 
  <tr> 
    <td><FONT size=3><B>เรื่อง&nbsp;&nbsp;</B> <?php echo thainumDigit($arr['tkk1']['topic']);?></td>
  </tr> 
  <tr> 
    <td><FONT size=3><B>เรียน&nbsp;&nbsp;</B> <?php echo thainumDigit($arr['tkk1']['num']);?></td>
  </tr> 
  <tr>
    <td width="850"  colspan="3" class="mo-memo-body"><?php echo thainumDigit($Detail);?></td>
  </tr>
<tr>
<td width="850"  colspan="3" align="left">
<BR>
<?php if (function_exists('mo_tkk1_refs_render')) echo mo_tkk1_refs_render($arr['tkk1']['id']); ?>
&nbsp;&nbsp;เอกสารแนบ : 
<?php 
//แสดงไฟล์เอกสาร
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['tkk1file'] = $db->select_query("SELECT * FROM ".TB_TKK1FILE." WHERE tkk1_id='".$arr['tkk1']['id']."'  ORDER BY id ASC");
while($arr['tkk1file'] = $db->fetch($res['tkk1file']))
	{
?>	
<?php 
$str = $arr['tkk1file']['name'];
$cutstr = substr($str,0,100);
echo "<A HREF=\"".DATA_DIR."/tkk1/".$arr['tkk1file']['full_text']."\" target=\"_blank\" ><font color=blue>".$cutstr."</font></A>,";
// 
?>
	
<?php 
}
?> 			
</td>
	 </tr>
<tr>
    <td width="750"  colspan="3" align="center">
	<?php 
	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk1']['posted']."'  ");
	$arr['user'] = $db->fetch($res['user']);
	$__tkk1_author = mo_tkk1_author_info($arr['tkk1'], $arr['user']);
?>
	<IMG SRC="laysen/<?=htmlspecialchars($__tkk1_author['laysen'], ENT_QUOTES, 'UTF-8');?>">
	<BR>
	(<?=$__tkk1_author['name'];?>)
	<BR>
	<?=$__tkk1_author['posit'];?>
<?php 
					 if($__tkk1_author['work']=='3'){ 	  
?>
<?=$__tkk1_author['school'];?>
<?php  }?>
	</td>
  </tr>
<TABLE cellSpacing=0 cellPadding=0 width=750 border=0 align="center" >
<?php 
if($arr['tkk1']['enable_comment']){
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);

	
	//Check Comment
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['comment'] = $db->select_query("SELECT * FROM ".TB_TKK1_COMMENT." WHERE tkk1_id='".$arr['tkk1']['id']."'".mo_tkk1_cmt_visible()." ORDER BY id ");
	$count=0;
	while($arr['comment'] = $db->fetch($res['comment'])){
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['comment']['laysen1']."'  ");
		$arr['user'] = $db->fetch($res['user']);
		$__tkk1_signer = mo_tkk1_signer_info($arr['comment'], $arr['user']);
		$count  ++;
?>	
			<TR>
				<TD align="center">
			<?php 
					 if($arr['comment']['detail']){ 	  
			?>
				<?php echo thainumDigit($arr['comment']['detail']);?>
			<br>
			<?php  }?>
			<?php 
					 if($arr['comment']['comment']){ 	  
			?>
				<?php echo thainumDigit($arr['comment']['comment']);?>
			<br>
		<?php  }?>
			<IMG SRC="laysen/<?=htmlspecialchars($__tkk1_signer['laysen'], ENT_QUOTES, 'UTF-8');?>">
			<br>
				(<?=($__tkk1_signer['name']);?>)
				<BR>
<?php 
					 if($arr['comment']['work']==''){ 	  
?>
				<?=($__tkk1_signer['posit']);?>
				<BR>
<?php  }?>
<?php 
					 if($arr['comment']['work']=='3'){ 	  
?>
	
				<?=($__tkk1_signer['posit']);?><?=WEB_TITLE;?>
				<BR>
<?php  }?>
<?php 
					 if($arr['comment']['work']=='5'){ 	  
?>
				<?=($__tkk1_signer['posit']);?><BR><?=WEB_P_DIRECTOR;?><?=WEB_TITLE;?>
				<BR>
<?php  }?>
				<font color=blue><?php echo thainumDigit("".ThaiTimeConvert($arr['comment']['post_date'],'','')." " );?></font>

			</TD>
			</TR>
						</TABLE>
<?php 
}
?>
<?php 
	}
	$db->closedb ();
?>
		<!-- Enable Comment -->
</td>
  </tr>
<?php  } ?>
</table>	
<div style="max-width: 780px; margin: 24px auto 32px;">
	<div class="mo-action-card">
		<div class="mo-action-header d-flex align-items-center justify-content-between flex-wrap gap-2">
			<div>
				<h5 class="mb-0 fw-bold text-dark">
					📋 ผู้อำนวยการกลุ่มดำเนินการ
				</h5>
				<div class="text-muted small">เลือกขั้นตอนการส่งต่อ เลือกรายชื่อผู้รับ และระบุความคิดเห็น</div>
			</div>
			<span class="badge rounded-pill text-bg-primary bg-opacity-10 text-primary border border-primary-subtle">
				ขั้นตอนการผ่านหนังสือ
			</span>
		</div>

		<div class="p-4">
			<div class="mb-3">
				<div class="fw-semibold text-secondary small mb-2">
					1. เลือกการดำเนินการ / ส่งต่อถึง
				</div>
				<div class="row g-2">
					<div class="col-6 col-md-4">
						<label class="mo-step-pill" for="chk1">
							<input type="checkbox" class="form-check-input m-0 mo-action-chk" name="COMMENT1" id="chk1" value="ผู้อำนวยการกลุ่ม" onclick="moSelectAction(this, '4')">
							<span>ผอ.กลุ่ม</span>
						</label>
					</div>
					<div class="col-6 col-md-4">
						<label class="mo-step-pill" for="chk2">
							<input type="checkbox" class="form-check-input m-0 mo-action-chk" name="COMMENT1" id="chk2" value="รองผู้อำนวยการ" onclick="moSelectAction(this, '1')">
							<span>รองผู้อำนวยการ</span>
						</label>
					</div>
					<div class="col-6 col-md-4">
						<label class="mo-step-pill" for="chk3">
							<input type="checkbox" class="form-check-input m-0 mo-action-chk" name="COMMENT1" id="chk3" value="ผู้อำนวยการ" onclick="moSelectAction(this, '5')">
							<span>ผู้อำนวยการ</span>
						</label>
					</div>
					<div class="col-6 col-md-4">
						<label class="mo-step-pill" for="chk4">
							<input type="checkbox" class="form-check-input m-0 mo-action-chk" name="COMMENT1" id="chk4" value="รักษาการ" onclick="moSelectAction(this, '2')">
							<span>รักษาการ</span>
						</label>
					</div>
					<div class="col-6 col-md-4">
						<label class="mo-step-pill is-success" for="chk5">
							<input type="checkbox" class="form-check-input m-0 mo-action-chk" name="COMMENT_B" id="chk5" value="18" onclick="moSelectAction(this, '3')">
							<span>ลงนาม (ป)</span>
						</label>
					</div>
					<div class="col-6 col-md-4">
						<label class="mo-step-pill is-danger" for="chk6">
							<input type="checkbox" class="form-check-input m-0 mo-action-chk" name="COMMENT1" id="chk6" value="แก้ไข" onclick="moSelectAction(this, '3')">
							<span class="text-danger">กลับไปแก้ไข</span>
						</label>
					</div>
				</div>

				<!-- กลุ่ม 5: ผู้อำนวยการ -->
				<div id="group5" class="mo-recipient-box" style="display:none;">
					<div class="small fw-semibold text-primary mb-2">
						เลือกรายชื่อผู้อำนวยการ
					</div>
					<div class="row g-2">
					<?php
					$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
					$res['user'] = $db->select_query("SELECT * FROM " . TB_user . " WHERE work='2' AND status='1'");
					while ($arr['user'] = $db->fetch($res['user'])) {
						$u_id = intval($arr['user']['id']);
						$u_nm = htmlspecialchars((string)$arr['user']['category_name'], ENT_QUOTES, 'UTF-8');
					?>
						<div class="col-12 col-md-6">
							<label class="mo-recipient-item">
								<input type="radio" class="form-check-input m-0" name="CATEGORY" value="<?= $u_id ?>" onchange="moHighlightRecipient(this)">
								<span><?= $u_nm ?></span>
							</label>
						</div>
					<?php
					}
					$db->closedb();
					?>
					</div>
				</div>

				<!-- กลุ่ม 4: ผอ.กลุ่ม -->
				<div id="group4" class="mo-recipient-box" style="display:none;">
					<div class="small fw-semibold text-primary mb-2">
						เลือกรายชื่อผู้อำนวยการกลุ่ม
					</div>
					<div class="row g-2">
					<?php
					$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
					$res['user'] = $db->select_query("SELECT * FROM " . TB_user . " WHERE odgroup='4' AND odpr!='D2' AND status='1'");
					while ($arr['user'] = $db->fetch($res['user'])) {
						$u_id = intval($arr['user']['id']);
						$u_nm = htmlspecialchars((string)$arr['user']['category_name'], ENT_QUOTES, 'UTF-8');
					?>
						<div class="col-12 col-md-6">
							<label class="mo-recipient-item">
								<input type="radio" class="form-check-input m-0" name="CATEGORY" value="<?= $u_id ?>" onchange="moHighlightRecipient(this)">
								<span><?= $u_nm ?></span>
							</label>
						</div>
					<?php
					}
					$db->closedb();
					?>
					</div>
				</div>

				<!-- กลุ่ม 1: รองผู้อำนวยการ -->
				<div id="group1" class="mo-recipient-box" style="display:none;">
					<div class="small fw-semibold text-primary mb-2">
						เลือกรายชื่อรองผู้อำนวยการ
					</div>
					<div class="row g-2">
					<?php
					$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
					$res['user'] = $db->select_query("SELECT * FROM " . TB_user . " WHERE work='3' AND odpr!='D2' AND status='1'");
					while ($arr['user'] = $db->fetch($res['user'])) {
						$u_id = intval($arr['user']['id']);
						$u_nm = htmlspecialchars((string)$arr['user']['category_name'], ENT_QUOTES, 'UTF-8');
					?>
						<div class="col-12 col-md-6">
							<label class="mo-recipient-item">
								<input type="radio" class="form-check-input m-0" name="CATEGORY" value="<?= $u_id ?>" onchange="moHighlightRecipient(this)">
								<span><?= $u_nm ?></span>
							</label>
						</div>
					<?php
					}
					$db->closedb();
					?>
					</div>
				</div>

				<!-- กลุ่ม 2: รักษาการ -->
				<div id="group2" class="mo-recipient-box" style="display:none;">
					<div class="small fw-semibold text-success mb-2">
						เลือกรายชื่อผู้รักษาการ
					</div>
					<div class="row g-2">
					<?php
					$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
					$res['user'] = $db->select_query("SELECT * FROM " . TB_user . " WHERE odpr='D2' AND status!='2'");
					while ($arr['user'] = $db->fetch($res['user'])) {
						$u_id = intval($arr['user']['id']);
						$u_nm = htmlspecialchars((string)$arr['user']['category_name'], ENT_QUOTES, 'UTF-8');
					?>
						<div class="col-12">
							<label class="mo-recipient-item">
								<input type="radio" class="form-check-input m-0" name="CATEGORY" value="<?= $u_id ?>" onchange="moHighlightRecipient(this)">
								<span class="text-success"><?= $u_nm ?></span>
							</label>
						</div>
					<?php
					}
					$db->closedb();
					?>
					</div>
				</div>

				<!-- กลุ่ม 3: เจ้าของเรื่อง -->
				<div id="group3" class="mo-recipient-box" style="display:none;">
					<div class="small fw-semibold text-secondary mb-2">
						ส่งกลับไปยังเจ้าของเรื่อง
					</div>
					<div class="row g-2">
						<div class="col-12 col-md-6">
							<label class="mo-recipient-item">
								<input type="radio" class="form-check-input m-0" name="CATEGORY" value="<?= intval($arr['tkk1']['posted']) ?>" onchange="moHighlightRecipient(this)">
								<span>เจ้าของเรื่อง</span>
							</label>
						</div>
					</div>
				</div>
			</div>

			<hr class="my-4 opacity-25">

			<div class="mb-4">
				<div class="fw-semibold text-secondary small mb-2">
					2. ความคิดเห็น
				</div>
				<div class="d-flex flex-wrap gap-2 mb-3">
					<label class="mo-opinion-chip">
						<input type="checkbox" class="d-none mo-opinion-chk" name="DETAIL" value="เห็นควร ดำเนินการตามเสนอ" onchange="moToggleOpinion(this)">
						<span>✓ เห็นควร ดำเนินการตามเสนอ</span>
					</label>
					<label class="mo-opinion-chip">
						<input type="checkbox" class="d-none mo-opinion-chk" name="DETAIL" value="เพื่อโปรดพิจารณา" onchange="moToggleOpinion(this)">
						<span>✓ เพื่อโปรดพิจารณา</span>
					</label>
					<label class="mo-opinion-chip">
						<input type="checkbox" class="d-none mo-opinion-chk" name="DETAIL" value="เห็นควรอนุมัติ" onchange="moToggleOpinion(this)">
						<span>✓ เห็นควรอนุมัติ</span>
					</label>
					<label class="mo-opinion-chip">
						<input type="checkbox" class="d-none mo-opinion-chk" name="DETAIL" value="เห็นควรอนุญาต" onchange="moToggleOpinion(this)">
						<span>✓ เห็นควรอนุญาต</span>
					</label>
				</div>
				<label for="COMMENT" class="form-label small text-muted mb-1">ความเห็นเพิ่มเติม (ถ้ามี)</label>
				<textarea cols="70" id="COMMENT" rows="3" class="ckeditor form-control" name="COMMENT"></textarea>
			</div>

			<?php
			$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
			$__cur_u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
			$res['user'] = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$__cur_u_esc}' LIMIT 1");
			$arr['user'] = $db->fetch($res['user']);
			$cur_uid = intval($arr['user']['id'] ?? 0);
			?>
			<input type="hidden" name="LAYSEN1" value="<?= $cur_uid ?>">
			<input type="hidden" name="NAMECOM" value="<?= $cur_uid ?>">

			<div class="d-flex align-items-center justify-content-center gap-2 pt-2">
				<button type="button" class="btn btn-outline-secondary px-4" onclick="history.back();">
					&larr; ย้อนกลับ
				</button>
				<button type="submit" name="submit" class="btn btn-primary px-5 fw-semibold shadow-sm">
					✓ บันทึก
				</button>
			</div>
		</div>
	</div>
</div>
</FORM>
</TD>
</TR>				
</TABLE>
<?php 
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
		  </TD>
        </TR>
      </TBODY>
    </TABLE>