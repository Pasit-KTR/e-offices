<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
require_once __DIR__ . '/_tkk2_helpers.php';
?>
<style>
.mo-sg-pill { display:flex; align-items:center; justify-content:center; gap:6px; padding:10px 10px; border:1.5px solid #e2e8f0; border-radius:10px; background:#fff; cursor:pointer; font-weight:600; font-size:0.88rem; user-select:none; transition:all .15s ease; margin:0; min-height:44px; }
.mo-sg-pill:hover { border-color:#93c5fd; background:#f8fafc; }
.mo-sg-pill.is-active { border-color:var(--mo-primary,#0b5cad); background:var(--mo-primary-soft,#eff6ff); color:var(--mo-primary-dark,#073f78); box-shadow:0 0 0 2px rgba(11,92,173,0.14); }
.mo-sg-box { background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:12px; margin-top:10px; }
.mo-sg-person { display:flex; align-items:flex-start; gap:8px; padding:8px 10px; border:1px solid #e2e8f0; border-radius:8px; background:#fff; cursor:pointer; transition:all .12s ease; margin:0; height:100%; }
.mo-sg-person:hover { border-color:#93c5fd; background:#f0f7ff; }
.mo-sg-person.is-selected { border-color:var(--mo-primary,#0b5cad); background:var(--mo-primary-soft,#eff6ff); }
</style>
<script type="text/javascript">
function moSentGroupSelect(chk, group_num) {
	var all = document.querySelectorAll('.mo-sg-chk');
	for (var i = 0; i < all.length; i++) {
		if (all[i] !== chk) all[i].checked = false;
		var p = all[i].closest('.mo-sg-pill');
		if (p) p.classList.toggle('is-active', all[i].checked);
	}
	for (var g = 1; g <= 4; g++) {
		var box = document.getElementById('group' + g);
		if (!box) continue;
		var show = chk.checked && (String(g) === String(group_num));
		box.style.display = show ? '' : 'none';
		var radios = box.querySelectorAll('input[type="radio"][name="CATEGORY"]');
		if (!show) {
			for (var r = 0; r < radios.length; r++) {
				radios[r].checked = false;
				var it = radios[r].closest('.mo-sg-person');
				if (it) it.classList.remove('is-selected');
			}
		} else if (radios.length === 1) {
			radios[0].checked = true;
			var s = radios[0].closest('.mo-sg-person');
			if (s) s.classList.add('is-selected');
		}
	}
}
function moSentGroupPick(r) {
	var all = document.querySelectorAll('.mo-sg-person');
	for (var i = 0; i < all.length; i++) all[i].classList.remove('is-selected');
	var it = r.closest('.mo-sg-person');
	if (it && r.checked) it.classList.add('is-selected');
}
function checkregis() {
	if (!document.querySelector('.mo-sg-chk:checked')) {
		alert('กรุณาเลือกประเภทการนำส่ง 1 หัวข้อ');
		return false;
	}
	if (!document.querySelector('input[type="radio"][name="CATEGORY"]:checked')) {
		alert('กรุณาเลือกผู้รับหรือกลุ่มงานปลายทาง');
		return false;
	}
	return true;
}
</script>
	<TABLE cellSpacing=0 cellPadding=0 width=100% height=500 border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
		<BR>
				<TABLE width="550" align=center   cellSpacing=0 cellPadding=0 border=0 background="images/1234.jpg">
				<TR>
					<TD>
<?php 
 if($_GET['op'] == "tkk2_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไข Database Edit
if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_TKK2." WHERE id='".$_GET['id']."' ");
		$arr['tkk2'] = $db->fetch($res['tkk2']);
		$db->closedb ();
		//require("includes/class.resizepic.php");
	//	$FILE = $_FILES['FILE'];
		//$FILE = $_FILES['FILE'];
		if (!$_POST['CATEGORY']){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}
		$__doc_id = intval($_GET['id'] ?? 0);
		$__target_cat = trim((string)$_POST['CATEGORY']);
		$__hist_rid = $__target_cat;
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		mo_tkk2_ensure_schema();
		// รองรับการส่งถึงกลุ่มงาน (WG:<working_id>) -> ส่งถึงบุคลากรทุกคนในกลุ่มงานนั้น
		if (preg_match('/^WG:(\d+)$/', $__target_cat, $__wm)) {
			$__wg_id = intval($__wm[1]);
			$__wgInfo = mo_tkk2_workgroup_category_value($__wg_id);
			$__target_cat = $__wgInfo['category'];
			$__hist_rid = 'G' . $__wg_id;
			$__to_lbl = $__wgInfo['wg_name'];
		} else {
			$__to_lbl = mo_tkk2_format_category_label($__target_cat);
		}
		//ทำการแก้ไขข้อมูลลงดาต้าเบส
		$__upd_data = array(
			"category"=>$__target_cat,
			"namecom"=>"$_POST[NAMECOM]",
			"edit"=>"$_POST[EDIT]",
			"sentback"=>"$_POST[SENTBACK]",
			"update_date"=>"".TIMESTAMP."",
			"last_date"=>"".TIMESTAMP."",
			"enable_comment"=>"0"
		);
		if (isset($__wg_id) && $__wg_id > 0) {
			$__upd_data["group_ska"] = (string)$__wg_id;
		}
		$GLOBALS['MO_TKK2_SKIP_AUTO_HISTORY'] = true;
		try {
			$db->update_db(TB_TKK2, $__upd_data, " id={$__doc_id} ");
		} finally {
			$GLOBALS['MO_TKK2_SKIP_AUTO_HISTORY'] = false;
		}
		$__actor_id = intval($arr['user']['id'] ?? 0);
		$__actor_name = trim((string)($arr['user']['category_name'] ?? $_SESSION['user_user']));
		$__prev_cat = trim((string)($arr['tkk2']['category'] ?? ''));
		$__is_saraban = (($arr['user']['work'] ?? '') == '8' || ($arr['user']['saraban'] ?? '') == '8');
		$__from_saraban = ($__prev_cat === 'B1' || $__is_saraban);
		$__from_lbl = $__from_saraban ? 'สารบรรณกลาง' : $__actor_name;
		$__hist_note = $__from_saraban
			? "สารบรรณกลาง โดย {$__actor_name} ไปยัง {$__to_lbl}"
			: "นำส่งโดย {$__actor_name} → {$__to_lbl}";
		mo_tkk2_log_history($__doc_id, 'forward', $__actor_id, $__actor_name, $__from_lbl, $__to_lbl, $__hist_note, (string)$__actor_id, $__hist_rid);
		$db->closedb ();

} else {
		$__target_cat = trim((string)$_POST['CATEGORY']);
		if (preg_match('/^WG:(\d+)$/', $__target_cat, $__wm)) {
			$__wg_id = intval($__wm[1]);
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$__res_tu = $db->select_query("SELECT id FROM ".TB_user." WHERE working='{$__wg_id}' AND turakan='7' AND status='1' ORDER BY id ASC");
			$__tu_ids = array();
			if ($__res_tu) {
				while ($__tr = $db->fetch($__res_tu)) {
					if (intval($__tr['id']) > 0) $__tu_ids[] = intval($__tr['id']);
				}
			}
			if (!empty($__tu_ids)) {
				$__target_cat = (count($__tu_ids) === 1) ? (string)$__tu_ids[0] : (',' . implode(',', $__tu_ids) . ',');
			}
		}
		//ทำการแก้ไขข้อมูลลงดาต้าเบส
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK2,array(
			"category"=>$__target_cat,
			"namecom"=>"$_POST[NAMECOM]",
			"edit"=>"$_POST[EDIT]",
			"sentback"=>"$_POST[SENTBACK]",
			"update_date"=>"".TIMESTAMP."",
			"last_date"=>"".TIMESTAMP."",
			"enable_comment"=>"0"
		)," id=$_GET[id] ");
		$db->closedb ();
}
	
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการจัดเก็บ เรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=tkk2&category=".$arr['user']['id']."\"><B>กลับหน้าหลักเอกสาร</B></A>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"2 ;url=?name=tkk2&file=sarabanarea&op=tkk2_read&category=".$arr['user']['id']."\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk2_edit"){
	//////////////////////////////////////////// กรณีแก้ไข Form
if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_TKK2." WHERE id='".$_GET['id']."' ");
		$arr['tkk2'] = $db->fetch($res['tkk2']);
		$db->closedb ();
	//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		?>
<TABLE width="100%" align="center" cellSpacing=0 cellPadding=0 border=0>
<?php 
$_GET['id'] = intval($_GET['id']);
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_TKK2." WHERE id='".$_GET['id']."' ");
$arr['tkk2'] = $db->fetch($res['tkk2']);

$res['working'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE id='".$arr['tkk2']['group_ska']."' ");
$arr['working'] = $db->fetch($res['working']);
$db->closedb ();
{
?>
<table width="500"  border="0" cellspacing="0" cellpadding="0">
	 <tr>
    <td width="550"  colspan="5"> <IMG SRC="images/crut.png"></td>
	 </tr>
 <tr>
    <td width="600"  colspan="5"> เลขทะเบียน :  <?php echo thainumDigit($arr['tkk2']['tabain']);?>  ลงวันที่  <?php echo thainumDigit(thai_date_fullmonth(strtotime($arr['tkk2']['date'])));?>  </td>
				 </tr>
 <tr>
    <td width="600" align="left"  colspan="3">เรื่อง : <?php echo thainumDigit($arr['tkk2']['topic']);?>
	<br>
	จาก : <?=$arr['tkk2']['school'];?> (<?php echo thainumDigit("".ThaiTimeConvert($arr['tkk2']['post_date'],'','')."" );?>)	
	<br>
	ถึง : <?php  echo $arr['working']['category_name'];?> <br>
	เอกสาร : 
	<?php 
					 if($arr['tkk2']['full_text']){ 	  
?>
<a href="data/tkk2/<?=$arr['tkk2']['full_text'];?>" target="_blank"><b>หนังสือนำ</b></A>
		  <?php  } else {
		 echo "ไม่มีเอกสารแนบ";
	 }?>
	 <?php 
					 if($arr['tkk2']['full_texts']){ 	  
?>
<a href="data/tkk2/<?=$arr['tkk2']['full_texts'];?>" target="_blank"><b>เอกสารแนบ ๑</b></A>
		  <?php  } else {
		 echo "";
	 }?>
	 <?php 
					 if($arr['tkk2']['full_textu']){ 	  
?>
<a href="data/tkk2/<?=$arr['tkk2']['full_textu'];?>" target="_blank"><b>เอกสารแนบ ๒</b></A>
		  <?php  } else {
		 echo "";
	 }?>
	 <?php 
					 if($arr['tkk2']['full_texto']){ 	  
?>
<a href="data/tkk2/<?=$arr['tkk2']['full_texto'];?>" target="_blank"><b>เอกสารแนบ ๓</b></A>
		  <?php  } else {
		 echo "";
	 }?>
	 </td>
  </tr>

<?php 
}
?>
</table>	
<FORM NAME="myform" METHOD=POST ACTION="?name=tkk2&file=sentgroup&op=tkk2_edit&action=edit&id=<?=intval($_GET['id'] ?? 0);?>" enctype="multipart/form-data" onsubmit="return checkregis()">
<?php
$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$__u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
$res['user'] = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$__u_esc}' LIMIT 1");
$__cur_u = $res['user'] ? $db->fetch($res['user']) : array();

$__list_g1 = array();
$__r1 = $db->select_query("SELECT id, category_name, posit FROM " . TB_user . " WHERE working='" . intval($__cur_u['working'] ?? 0) . "' AND work!='7' AND status='1' ORDER BY level ASC, id ASC");
while ($__r1 && ($__row = $db->fetch($__r1))) $__list_g1[] = $__row;

$__list_g2 = mo_tkk2_get_workgroups();
$__wg_counts = array();
$__rc = $db->select_query("SELECT working, COUNT(*) AS cnt FROM " . TB_user . " WHERE status='1' GROUP BY working");
while ($__rc && ($__cr = $db->fetch($__rc))) {
	$__wg_counts[intval($__cr['working'])] = intval($__cr['cnt']);
}

$__list_g3 = array();
$__r3 = $db->select_query("SELECT id, category_name, posit FROM " . TB_user . " WHERE odgroup='4' AND status='1' ORDER BY id ASC");
while ($__r3 && ($__row = $db->fetch($__r3))) $__list_g3[] = $__row;

$__list_g4 = array();
$__r4 = $db->select_query("SELECT id, category_name, posit FROM " . TB_user . " WHERE raekha='9' AND status='1' ORDER BY id ASC");
while ($__r4 && ($__row = $db->fetch($__r4))) $__list_g4[] = $__row;
$db->closedb();
?>
<div class="card border shadow-sm my-3 mx-auto" style="max-width:700px;">
	<div class="card-header bg-light py-2 px-3">
		<span class="fw-bold text-dark">📨 นำส่งเอกสารต่อ</span>
	</div>
	<div class="card-body p-3">
		<div class="row g-2">
			<div class="col-6 col-sm-3">
				<label class="mo-sg-pill" for="chk1">
					<input type="checkbox" class="form-check-input m-0 mo-sg-chk" name="EDIT" value="จัดเก็บ" id="chk1" onclick="moSentGroupSelect(this, 1)">
					<span class="text-danger">เจ้าหน้าที่ในกลุ่ม</span>
				</label>
			</div>
			<div class="col-6 col-sm-3">
				<label class="mo-sg-pill" for="chk2">
					<input type="checkbox" class="form-check-input m-0 mo-sg-chk" name="EDIT" value="จัดเก็บ" id="chk2" onclick="moSentGroupSelect(this, 2)">
					<span class="text-primary">กลุ่มงาน</span>
				</label>
			</div>
			<div class="col-6 col-sm-3">
				<label class="mo-sg-pill" for="chk3">
					<input type="checkbox" class="form-check-input m-0 mo-sg-chk" name="EDIT" value="จัดเก็บ" id="chk3" onclick="moSentGroupSelect(this, 3)">
					<span class="text-dark">ผู้อำนวยการกลุ่ม</span>
				</label>
			</div>
			<div class="col-6 col-sm-3">
				<label class="mo-sg-pill" for="chk4">
					<input type="checkbox" class="form-check-input m-0 mo-sg-chk" name="EDIT" value="เสนอแฟ้ม" id="chk4" onclick="moSentGroupSelect(this, 4)">
					<span class="text-success">เลขานุการ</span>
				</label>
			</div>
		</div>

		<div id="group1" class="mo-sg-box" style="display:none;">
			<div class="small fw-semibold text-primary mb-2">เลือกรายชื่อเจ้าหน้าที่ในกลุ่ม</div>
			<?php if (empty($__list_g1)): ?>
				<div class="text-muted small">ไม่พบรายชื่อในหมวดนี้</div>
			<?php else: ?>
				<div class="row g-2">
					<?php foreach ($__list_g1 as $__p): ?>
						<div class="col-12 col-sm-6">
							<label class="mo-sg-person">
								<input type="radio" class="form-check-input m-0 mt-1" name="CATEGORY" value="<?=intval($__p['id']);?>" onchange="moSentGroupPick(this)">
								<span class="small fw-semibold text-dark"><?=htmlspecialchars((string)$__p['category_name'], ENT_QUOTES, 'UTF-8');?></span>
							</label>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>

		<div id="group2" class="mo-sg-box" style="display:none;">
			<div class="small fw-semibold text-primary mb-2">เลือกกลุ่มงานปลายทาง (บุคลากรทุกคนในกลุ่มงานจะเห็นหนังสือนี้)</div>
			<?php if (empty($__list_g2)): ?>
				<div class="text-muted small">ไม่พบรายชื่อกลุ่มงาน</div>
			<?php else: ?>
				<div class="row g-2">
					<?php foreach ($__list_g2 as $__wg):
						$__wid = intval($__wg['id'] ?? 0);
						$__wcnt = intval($__wg_counts[$__wid] ?? 0);
					?>
						<div class="col-12 col-sm-6">
							<label class="mo-sg-person">
								<input type="radio" class="form-check-input m-0 mt-1" name="CATEGORY" value="WG:<?=$__wid;?>" onchange="moSentGroupPick(this)">
								<div>
									<div class="small fw-semibold text-dark"><?=htmlspecialchars((string)($__wg['category_name'] ?? ''), ENT_QUOTES, 'UTF-8');?></div>
									<div class="text-muted" style="font-size:11.5px;">บุคลากรในกลุ่ม <?=$__wcnt;?> คน</div>
								</div>
							</label>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>

		<div id="group3" class="mo-sg-box" style="display:none;">
			<div class="small fw-semibold text-primary mb-2">เลือกรายชื่อผู้อำนวยการกลุ่ม</div>
			<?php if (empty($__list_g3)): ?>
				<div class="text-muted small">ไม่พบรายชื่อในหมวดนี้</div>
			<?php else: ?>
				<div class="row g-2">
					<?php foreach ($__list_g3 as $__p): ?>
						<div class="col-12 col-sm-6">
							<label class="mo-sg-person">
								<input type="radio" class="form-check-input m-0 mt-1" name="CATEGORY" value="<?=intval($__p['id']);?>" onchange="moSentGroupPick(this)">
								<span class="small fw-semibold text-dark"><?=htmlspecialchars((string)$__p['category_name'], ENT_QUOTES, 'UTF-8');?></span>
							</label>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>

		<div id="group4" class="mo-sg-box" style="display:none;">
			<div class="small fw-semibold text-primary mb-2">เลือกรายชื่อเลขานุการ</div>
			<?php if (empty($__list_g4)): ?>
				<div class="text-muted small">ไม่พบรายชื่อในหมวดนี้</div>
			<?php else: ?>
				<div class="row g-2">
					<?php foreach ($__list_g4 as $__p): ?>
						<div class="col-12 col-sm-6">
							<label class="mo-sg-person">
								<input type="radio" class="form-check-input m-0 mt-1" name="CATEGORY" value="<?=intval($__p['id']);?>" onchange="moSentGroupPick(this)">
								<span class="small fw-semibold text-dark"><?=htmlspecialchars((string)$__p['category_name'], ENT_QUOTES, 'UTF-8');?></span>
							</label>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>

		<div class="text-center mt-3 pt-3 border-top">
			<input type="hidden" name="SENTBACK" value="ส่งคืน">
			<input type="hidden" name="NAMECOM" value="<?=intval($__cur_u['id'] ?? 0);?>">
			<button type="submit" name="submit" value="submit" class="btn btn-primary fw-semibold px-4">📤 บันทึกเอกสาร</button>
		</div>
	</div>
</div>
</FORM>
<BR>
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
else if($_GET['op'] == "tkk2_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLeveluser($_SESSION['user_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_TKK2." WHERE id='".$value."' ");
			$arr['tkk2'] = $db->fetch($res['tkk2']);
			$db->del(TB_TKK2," id='".$value."' "); 

			@unlink("tkk2data/".$arr['tkk2']['post_date'].".txt");
			@unlink("tkk2icon/".$arr['tkk2']['post_date'].".jpg");
			@unlink("tkk2/".$arr['tkk2']['full_text']);
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=tkk2\"><B>กลับหน้า จัดการ</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk2_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLeveluser($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$db->del(TB_TKK2," id='".$_GET[id]."' ");
			$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_TKK2." WHERE id='".$_GET['id']."' ");
			$arr['tkk2'] = $db->fetch($res['tkk2']);
			$db->del(TB_TKK2," id='".$_GET['id']."' "); 

			@unlink("tkk2data/".$arr['tkk2']['post_date'].".txt");
			@unlink("tkk2icon/".$arr['tkk2']['post_date'].".jpg");
			@unlink("tkk2/".$arr['tkk2']['full_text']);
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=user&file=tkk2\"><B>กลับหน้า จัดการขุมความรู้</B></A>";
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