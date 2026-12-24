<?php
$is_admin = !empty($_SESSION['admin_user']);
$is_leave_officer = false;
if ($is_admin) {
	CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);
} else {
	CheckUser($_SESSION['user_user'] ?? '', $_SESSION['user_pwd'] ?? '');
	$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
	if (function_exists('mo_ensure_la_school_column')) {
		mo_ensure_la_school_column($db);
	}
	$__u_esc = mysql_real_escape_string((string)($_SESSION['user_user'] ?? ''));
	$res_me = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$__u_esc}' LIMIT 1");
	$me = $res_me ? ($db->fetch($res_me) ?: array()) : array();
	if (function_exists('mo_tkk6_merge_auth_role_flags')) {
		$me = mo_tkk6_merge_auth_role_flags($me);
	}
	$is_leave_officer = (function_exists('mo_is_office_leave_officer') && mo_is_office_leave_officer($me))
		|| (function_exists('mo_is_school_leave_officer') && mo_is_school_leave_officer($me))
		|| (intval($me['status'] ?? 0) === 1 && ((string)($me['la'] ?? '') === '10' || (string)($me['work'] ?? '') === '10' || (string)($me['la_school'] ?? '') === '22' || (string)($me['work'] ?? '') === '22'));
	if (!$is_leave_officer) {
		echo $PermissionFalse;
		return;
	}
}
$scope_param = (trim((string)($_GET['scope'] ?? $_POST['SCOPE'] ?? '')) === 'school') ? 'school' : '';
require_once dirname(dirname(__DIR__)) . '/includes/leave_policy.in.php';
require_once dirname(__DIR__) . '/tkk6/holiday_helper.php';
$req_yearla = trim((string)($_GET['yearla'] ?? $_POST['YEARLA'] ?? ''));
if ($req_yearla === '' || !preg_match('/^25\d{2}$/', $req_yearla)) {
	$req_yearla = mo_tkk6_fiscal_year_be();
}
$scope_qs = ($scope_param === 'school' ? '&scope=school' : '') . '&yearla=' . urlencode($req_yearla);
$scope_qs_html = htmlspecialchars($scope_qs, ENT_QUOTES, 'UTF-8');
$ProcessOutput = '';
$req_op = (string)($_GET['op'] ?? '');
$req_action = (string)($_GET['action'] ?? '');
$req_id = intval($_GET['id'] ?? 0);
?>
				<TABLE width="100%" Valign=top align=center cellSpacing=0 cellPadding=0 border=0 height=420>
				<TR>
					<TD Valign=top>
					<BR><B><IMG SRC="images/icon/plus.gif" BORDER="0" ALIGN="absmiddle"> <?php if ($is_admin): ?><A HREF="?name=admin&file=main">หน้าหลักผู้ดูแลระบบ</A> | <?php endif; ?><A HREF="?name=tkk6&file=tkk6cat<?=$scope_qs_html;?>">← กลับหน้าจัดการวันลาสะสม</A></B>
					<BR><BR>
<?php 
//////////////////////////////////////////// แสดงรายการข่าวสาร / ประชาสัมพันธ์ 
if($req_op == ""){
	if ($is_admin) {
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$limit = 7 ;
	$SUMPAGE = $db->num_rows(TB_TKK6_CAT,"id","");
	$page=intval($_GET['page'] ?? 1);
	if ($page < 1){
		$page=1;
	}
	$rt = $SUMPAGE%$limit ;
	$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
	$goto = ($page-1)*$limit ;
?>
 <form action="?name=admin&file=tkk6_cat&op=tkk6cat_del&action=multidel" name="myform" method="post">
 <table width="100%" cellspacing="2" cellpadding="1" >
  <tr bgcolor="#990000" height=25>
   <td width="44"><CENTER><font color="#FFFFFF"><B>Option</B></font></CENTER></td>
   <td><font color="#FFFFFF"><B>ชื่อสังกัด</B></font></td> 
<td><font color="#FFFFFF"><B>กลุ่ม</B></font></td>   
   <td><font color="#FFFFFF"><B>วันลาพักผ่อนสะสม</B></font></td>
   <td><font color="#FFFFFF"><B>สิทธิลาพักผ่อนปีนี้</B></font></td>   
  </tr>  
<?php 
$res['category'] = $db->select_query("SELECT * FROM ".TB_TKK6_CAT." ORDER BY sort ASC LIMIT $goto, $limit ");
$rows['category'] = $db->rows($res['category']);
$CATCOUNT = 0 ;
while ($arr['category'] = mysql_fetch_array($res['category'])){

    $CATCOUNT ++ ;
   //กำหนดการเปลี่ยนลำดับขึ้น
   $SETSORT_UP = $arr['category']['sort']-1;
   if($CATCOUNT == "1"){
	   $SETSORT_UP = "1" ;
   }
	//กำหนดการเปลี่ยนลำดับลง
   $SETSORT_DOWN = $arr['category']['sort']+1;
   if($CATCOUNT == $rows['category']){
	   $SETSORT_DOWN = $arr['category']['sort'] ;
   }
?>
    <tr>
     <td width="44">
      <a href="?name=admin&file=tkk6_cat&op=tkk6cat_edit&cat=<?php  echo $arr['category']['cat'];?>"><img src="images/admin/edit.gif" border="0" alt="แก้ไข" > <a href="javascript:Confirm('?name=admin&file=tkk6_cat&op=tkk6cat_del&id=<?php  echo $arr['category']['id'];?>','คุณมั่นใจในการลบหมวดหมู่นี้ ?');"><img src="images/admin/trash.gif"  border="0" alt="ลบ" ></a>
     </td> 
     <td><?php echo $arr['category']['category_name'];?></td>
  <td><?php echo $arr['category']['kom'] ?? '';?></td>
  <td><?php echo $arr['category']['cumulative'];?></td>
<td><?php echo $arr['category']['claim'];?></td>   
    </tr>
	<TR>
		<TD colspan="6" height="1" class="dotline"></TD>
	</TR>
<?php 
 } 
?>
 </table>
 
 </form><BR><BR>
<?php 
	SplitPage($page,$totalpage,"?name=admin&file=tkk6_cat");
	echo $ShowSumPages ;
	echo "<BR>";
	echo $ShowPages ;
	} else {
		echo $PermissionFalse;
	}
}
else if($req_op == "tkk6cat_add" AND $req_action == "add"){
	//////////////////////////////////////////// กรณีเพิ่ม Database
	if($is_admin ? CheckLevel($_SESSION['admin_user'], $req_op) : $is_leave_officer){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		mo_leave_policy_ensure_schema($db);

		$db->add_db(TB_TKK6_CAT,array(
			"yearla"             => (string)($_POST['YEARLA'] ?? $req_yearla),
			"cat"                => (string)($_POST['CAT'] ?? ''),
			"category_name"      => (string)($_POST['CATEGORY_NAME'] ?? ''),
			"working"            => (string)($_POST['WORKING'] ?? ''),
			"cumulative"         => (string)max(0.0, round((float)($_POST['CUMULATIVE'] ?? 0), 1)),
			"claim"              => (string)max(0.0, round((float)($_POST['CLAIM'] ?? 10), 1)),
			"prev_used_rest"     => (string)max(0.0, round((float)($_POST['PREV_USED_REST'] ?? 0), 1)),
			"prev_used_sick"     => (string)max(0.0, round((float)($_POST['PREV_USED_SICK'] ?? 0), 1)),
			"prev_used_personal" => (string)max(0.0, round((float)($_POST['PREV_USED_PERSONAL'] ?? 0), 1)),
			"is_manual_override" => !empty($_POST['IS_MANUAL_OVERRIDE']) ? '1' : '0',
			"post_date"          => "".TIMESTAMP."",
			"update_date"        => "".TIMESTAMP.""
		));
		$db->closedb ();

		$ProcessOutput .= "<BR><BR>";
		if ($is_admin) {
			$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		} else {
			$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"><BR><BR>";
		}
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการบันทึกสิทธิวันลาพักผ่อนเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=tkk6&file=tkk6cat{$scope_qs_html}\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($req_op == "tkk6cat_add"){
	//////////////////////////////////////////// กรณีเพิ่ม Form
	if($is_admin ? CheckLevel($_SESSION['admin_user'], $req_op) : $is_leave_officer){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		mo_leave_policy_ensure_schema($db);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='{$req_id}' ");
		$arr['user'] = $res['user'] ? ($db->fetch($res['user']) ?: array()) : array();

		$prev_sum = mo_leave_policy_compute_prev_year_summary($db, intval($arr['user']['id'] ?? $req_id), $req_yearla);
		$calc = mo_leave_policy_calc_entitlement($arr['user'], $req_yearla, $prev_sum['prev_cum'], $prev_sum['prev_claim'], $prev_sum['prev_used']);

		$wg_rows = array();
		$res_wg = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." ORDER BY id ");
		while ($res_wg && ($rwg = $db->fetch($res_wg))) $wg_rows[] = $rwg;
		$db->closedb();
?>
<div class="container-md px-0" style="max-width:720px;">
	<div class="card border-0 shadow-sm">
		<div class="card-header bg-light py-3">
			<h6 class="fw-bold mb-0">➕ บันทึกสิทธิวันลาพักผ่อน — ปีงบประมาณ <?= htmlspecialchars($req_yearla, ENT_QUOTES, 'UTF-8'); ?></h6>
			<div class="small text-muted mt-1"><?= htmlspecialchars((string)($arr['user']['category_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?> · <?= htmlspecialchars($calc['note'], ENT_QUOTES, 'UTF-8'); ?></div>
		</div>
		<div class="card-body">
			<div class="alert alert-info py-2 px-3 small mb-3">
				<div><strong>คำนวณตามเกณฑ์อัตโนมัติ:</strong> วันลาสะสม <strong><?= htmlspecialchars((string)$calc['cumulative'], ENT_QUOTES, 'UTF-8'); ?></strong> วัน · สิทธิปีนี้ <strong><?= htmlspecialchars((string)$calc['claim'], ENT_QUOTES, 'UTF-8'); ?></strong> วัน (เพดานรวมไม่เกิน <?= htmlspecialchars((string)$calc['max_total'], ENT_QUOTES, 'UTF-8'); ?> วัน)</div>
				<?php if ($prev_sum['has_prev']): ?>
					<div class="text-muted mt-1">อ้างอิงปีงบ <?= htmlspecialchars($prev_sum['prev_year'], ENT_QUOTES, 'UTF-8'); ?>: สะสม <?= $prev_sum['prev_cum']; ?> + สิทธิ <?= $prev_sum['prev_claim']; ?> − ใช้ไป <?= $prev_sum['prev_used']; ?> วัน</div>
				<?php endif; ?>
			</div>
			<form name="myform" method="post" action="?name=admin&amp;file=tkk6_cat&amp;op=tkk6cat_add&amp;action=add&amp;id=<?=$req_id;?><?=$scope_qs_html;?>" enctype="multipart/form-data">
				<input type="hidden" name="SCOPE" value="<?= htmlspecialchars($scope_param, ENT_QUOTES, 'UTF-8'); ?>">
				<input type="hidden" name="YEARLA" value="<?= htmlspecialchars($req_yearla, ENT_QUOTES, 'UTF-8'); ?>">
				<input type="hidden" name="CAT" value="<?= intval($arr['user']['id'] ?? $req_id); ?>">
				<input type="hidden" name="CATEGORY_NAME" value="<?= htmlspecialchars((string)($arr['user']['category_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">

				<div class="row g-3 mb-3">
					<div class="col-12 col-sm-4">
						<label class="form-label fw-semibold small" for="CUMULATIVE">วันลาพักผ่อนสะสม (วัน)</label>
						<input type="number" step="0.5" min="0" name="CUMULATIVE" id="CUMULATIVE" class="form-control fw-semibold" value="<?= htmlspecialchars((string)$calc['cumulative'], ENT_QUOTES, 'UTF-8'); ?>">
					</div>
					<div class="col-12 col-sm-4">
						<label class="form-label fw-semibold small" for="CLAIM">สิทธิลาพักผ่อนปีนี้ (วัน)</label>
						<input type="number" step="0.5" min="0" name="CLAIM" id="CLAIM" class="form-control fw-semibold" value="<?= htmlspecialchars((string)$calc['claim'], ENT_QUOTES, 'UTF-8'); ?>">
					</div>
					<div class="col-12 col-sm-4">
						<label class="form-label fw-semibold small" for="WORKING">กลุ่มงาน</label>
						<select name="WORKING" id="WORKING" class="form-select">
							<option value="">-- เลือกกลุ่มงาน --</option>
							<?php foreach ($wg_rows as $arr_wg): ?>
								<option value="<?= htmlspecialchars((string)$arr_wg['level'], ENT_QUOTES, 'UTF-8'); ?>"<?= ($arr_wg['level'] == ($arr['user']['working'] ?? '')) ? ' selected' : ''; ?>><?= htmlspecialchars((string)$arr_wg['category_name'], ENT_QUOTES, 'UTF-8'); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
				</div>

				<div class="p-3 rounded-3 bg-light border mb-3">
					<div class="fw-bold small text-primary mb-1">🔄 กรณีย้ายมาจากหน่วยงานอื่น (กลางปีงบประมาณ)</div>
					<div class="text-muted small mb-2">หากบุคลากรอยู่เขตนี้เดิมอยู่แล้วให้คงเป็น <code>0</code> ไว้ หากย้ายมากลางปีให้กรอกจำนวนวันลาที่ใช้ไปแล้วจากที่เดิมในปีงบประมาณนี้ เพื่อให้สถิติบนใบลาตรงกับ ก.พ.7</div>
					<div class="row g-2">
						<div class="col-12 col-sm-4">
							<label class="form-label small fw-semibold mb-1" for="PREV_USED_REST">ลาพักผ่อนที่ใช้ไป (วัน)</label>
							<input type="number" step="0.5" min="0" name="PREV_USED_REST" id="PREV_USED_REST" class="form-control form-control-sm" value="0">
						</div>
						<div class="col-12 col-sm-4">
							<label class="form-label small fw-semibold mb-1" for="PREV_USED_SICK">ลาป่วยที่ใช้ไป (วัน)</label>
							<input type="number" step="0.5" min="0" name="PREV_USED_SICK" id="PREV_USED_SICK" class="form-control form-control-sm" value="0">
						</div>
						<div class="col-12 col-sm-4">
							<label class="form-label small fw-semibold mb-1" for="PREV_USED_PERSONAL">ลากิจส่วนตัวที่ใช้ไป (วัน)</label>
							<input type="number" step="0.5" min="0" name="PREV_USED_PERSONAL" id="PREV_USED_PERSONAL" class="form-control form-control-sm" value="0">
						</div>
					</div>
				</div>

				<div class="form-check mb-3">
					<input type="checkbox" class="form-check-input" name="IS_MANUAL_OVERRIDE" id="IS_MANUAL_OVERRIDE" value="1" checked>
					<label class="form-check-label small" for="IS_MANUAL_OVERRIDE">ล็อกเป็นยอดกำหนดเอง (ไม่ให้ปุ่มคำนวณอัตโนมัติของปีงบนี้เขียนทับ)</label>
				</div>

				<div class="d-flex justify-content-end gap-2">
					<a href="?name=tkk6&amp;file=tkk6cat<?=$scope_qs_html;?>" class="btn btn-outline-secondary">ยกเลิก</a>
					<button type="submit" name="submit" class="btn btn-primary fw-semibold px-4">💾 บันทึกสิทธิวันลา</button>
				</div>
			</form>
		</div>
	</div>
</div>
<BR><BR>
<?php 
	}else{
		//กรณีไม่ผ่าน
		echo  $PermissionFalse ;
	}
}
else if($req_op == "tkk6cat_edit" AND $req_action == "edit" ){
	//////////////////////////////////////////// กรณีแก้ไข Database Edit
	if($is_admin ? CheckLevel($_SESSION['admin_user'], $req_op) : $is_leave_officer){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		mo_leave_policy_ensure_schema($db);
		$db->update_db(TB_TKK6_CAT,array(
			"yearla"             => (string)($_POST['YEARLA'] ?? $req_yearla),
			"cat"                => (string)($_POST['CAT'] ?? ''),
			"category_name"      => (string)($_POST['CATEGORY_NAME'] ?? ''),
			"working"            => (string)($_POST['WORKING'] ?? ''),
			"cumulative"         => (string)max(0.0, round((float)($_POST['CUMULATIVE'] ?? 0), 1)),
			"claim"              => (string)max(0.0, round((float)($_POST['CLAIM'] ?? 10), 1)),
			"prev_used_rest"     => (string)max(0.0, round((float)($_POST['PREV_USED_REST'] ?? 0), 1)),
			"prev_used_sick"     => (string)max(0.0, round((float)($_POST['PREV_USED_SICK'] ?? 0), 1)),
			"prev_used_personal" => (string)max(0.0, round((float)($_POST['PREV_USED_PERSONAL'] ?? 0), 1)),
			"is_manual_override" => !empty($_POST['IS_MANUAL_OVERRIDE']) ? '1' : '0',
			"update_date"        => "".TIMESTAMP.""
		)," id='{$req_id}' ");
		$db->closedb ();

		$ProcessOutput .= "<BR><BR>";
		if ($is_admin) {
			$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		} else {
			$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"><BR><BR>";
		}
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการแก้ไขสิทธิวันลาพักผ่อนเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=tkk6&file=tkk6cat{$scope_qs_html}\">";
		$ProcessOutput .= "<A HREF=\"?name=tkk6&file=tkk6cat{$scope_qs_html}\"><B>กลับหน้า จัดการวันลาสะสม</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}


else if($req_op == "tkk6cat_edit" ){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if($is_admin ? CheckLevel($_SESSION['admin_user'], $req_op) : $is_leave_officer){

		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		mo_leave_policy_ensure_schema($db);
		$res['category'] = $db->select_query("SELECT * FROM ".TB_TKK6_CAT." WHERE id='{$req_id}' ");
		$arr['category'] = $res['category'] ? ($db->fetch($res['category']) ?: array()) : array();
		$edit_yr = !empty($arr['category']['yearla']) ? (string)$arr['category']['yearla'] : $req_yearla;
		$edit_uid = intval($arr['category']['cat'] ?? 0);
		$u_row = $edit_uid > 0 ? ($db->fetch($db->select_query("SELECT * FROM ".TB_user." WHERE id='{$edit_uid}' LIMIT 1")) ?: array()) : array();
		$prev_sum = $edit_uid > 0 ? mo_leave_policy_compute_prev_year_summary($db, $edit_uid, $edit_yr) : array('has_prev' => false, 'prev_year' => '', 'prev_cum' => 0, 'prev_claim' => 0, 'prev_used' => 0);
		$calc = mo_leave_policy_calc_entitlement($u_row, $edit_yr, $prev_sum['prev_cum'], $prev_sum['prev_claim'], $prev_sum['prev_used']);

		$wg_rows = array();
		$res['category1'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." ORDER BY id ");
		while ($res['category1'] && ($rwg = $db->fetch($res['category1']))) $wg_rows[] = $rwg;
		$db->closedb ();
?>
<div class="container-md px-0" style="max-width:720px;">
	<div class="card border-0 shadow-sm">
		<div class="card-header bg-light py-3">
			<h6 class="fw-bold mb-0">✏️ แก้ไขสิทธิวันลาพักผ่อน — ปีงบประมาณ <?= htmlspecialchars($edit_yr, ENT_QUOTES, 'UTF-8'); ?></h6>
			<div class="small text-muted mt-1"><?= htmlspecialchars((string)($arr['category']['category_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?> · <?= htmlspecialchars($calc['note'], ENT_QUOTES, 'UTF-8'); ?></div>
		</div>
		<div class="card-body">
			<div class="alert alert-info py-2 px-3 small mb-3">
				<strong>คำนวณแนะนำตามเกณฑ์:</strong> วันลาสะสม <strong><?= htmlspecialchars((string)$calc['cumulative'], ENT_QUOTES, 'UTF-8'); ?></strong> วัน · สิทธิปีนี้ <strong><?= htmlspecialchars((string)$calc['claim'], ENT_QUOTES, 'UTF-8'); ?></strong> วัน (เพดานรวมไม่เกิน <?= htmlspecialchars((string)$calc['max_total'], ENT_QUOTES, 'UTF-8'); ?> วัน)
			</div>
			<form name="myform" method="post" action="?name=admin&amp;file=tkk6_cat&amp;op=tkk6cat_edit&amp;action=edit&amp;id=<?=$req_id;?><?=$scope_qs_html;?>" enctype="multipart/form-data">
				<input type="hidden" name="SCOPE" value="<?= htmlspecialchars($scope_param, ENT_QUOTES, 'UTF-8'); ?>">
				<input type="hidden" name="YEARLA" value="<?= htmlspecialchars($edit_yr, ENT_QUOTES, 'UTF-8'); ?>">
				<input type="hidden" name="CAT" value="<?= htmlspecialchars((string)($arr['category']['cat'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
				<input type="hidden" name="CATEGORY_NAME" value="<?= htmlspecialchars((string)($arr['category']['category_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">

				<div class="row g-3 mb-3">
					<div class="col-12 col-sm-4">
						<label class="form-label fw-semibold small" for="CUMULATIVE">วันลาพักผ่อนสะสม (วัน)</label>
						<input type="number" step="0.5" min="0" name="CUMULATIVE" id="CUMULATIVE" class="form-control fw-semibold" value="<?= htmlspecialchars((string)($arr['category']['cumulative'] ?? '0'), ENT_QUOTES, 'UTF-8'); ?>">
					</div>
					<div class="col-12 col-sm-4">
						<label class="form-label fw-semibold small" for="CLAIM">สิทธิลาพักผ่อนปีนี้ (วัน)</label>
						<input type="number" step="0.5" min="0" name="CLAIM" id="CLAIM" class="form-control fw-semibold" value="<?= htmlspecialchars((string)($arr['category']['claim'] ?? '10'), ENT_QUOTES, 'UTF-8'); ?>">
					</div>
					<div class="col-12 col-sm-4">
						<label class="form-label fw-semibold small" for="WORKING">กลุ่มงาน</label>
						<select name="WORKING" id="WORKING" class="form-select">
							<option value="">-- เลือกกลุ่มงาน --</option>
							<?php foreach ($wg_rows as $arr_wg): ?>
								<option value="<?= htmlspecialchars((string)$arr_wg['level'], ENT_QUOTES, 'UTF-8'); ?>"<?= ($arr_wg['level'] == ($arr['category']['working'] ?? '')) ? ' selected' : ''; ?>><?= htmlspecialchars((string)$arr_wg['category_name'], ENT_QUOTES, 'UTF-8'); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
				</div>

				<div class="p-3 rounded-3 bg-light border mb-3">
					<div class="fw-bold small text-primary mb-1">🔄 กรณีย้ายมาจากหน่วยงานอื่น (กลางปีงบประมาณ)</div>
					<div class="text-muted small mb-2">จำนวนวันลาที่ใช้ไปแล้วจากหน่วยงานเดิมในปีงบประมาณ <?= htmlspecialchars($edit_yr, ENT_QUOTES, 'UTF-8'); ?> (ระบบจะนำไปบวกในช่อง "ลามาแล้ว" บนใบลาอัตโนมัติ)</div>
					<div class="row g-2">
						<div class="col-12 col-sm-4">
							<label class="form-label small fw-semibold mb-1" for="PREV_USED_REST">ลาพักผ่อนที่ใช้ไป (วัน)</label>
							<input type="number" step="0.5" min="0" name="PREV_USED_REST" id="PREV_USED_REST" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($arr['category']['prev_used_rest'] ?? '0'), ENT_QUOTES, 'UTF-8'); ?>">
						</div>
						<div class="col-12 col-sm-4">
							<label class="form-label small fw-semibold mb-1" for="PREV_USED_SICK">ลาป่วยที่ใช้ไป (วัน)</label>
							<input type="number" step="0.5" min="0" name="PREV_USED_SICK" id="PREV_USED_SICK" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($arr['category']['prev_used_sick'] ?? '0'), ENT_QUOTES, 'UTF-8'); ?>">
						</div>
						<div class="col-12 col-sm-4">
							<label class="form-label small fw-semibold mb-1" for="PREV_USED_PERSONAL">ลากิจส่วนตัวที่ใช้ไป (วัน)</label>
							<input type="number" step="0.5" min="0" name="PREV_USED_PERSONAL" id="PREV_USED_PERSONAL" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($arr['category']['prev_used_personal'] ?? '0'), ENT_QUOTES, 'UTF-8'); ?>">
						</div>
					</div>
				</div>

				<div class="form-check mb-3">
					<input type="checkbox" class="form-check-input" name="IS_MANUAL_OVERRIDE" id="IS_MANUAL_OVERRIDE" value="1"<?= !empty($arr['category']['is_manual_override']) ? ' checked' : ''; ?>>
					<label class="form-check-label small" for="IS_MANUAL_OVERRIDE">ล็อกเป็นยอดกำหนดเอง (ไม่ให้ปุ่มคำนวณอัตโนมัติของปีงบนี้เขียนทับ)</label>
				</div>

				<div class="d-flex justify-content-end gap-2">
					<a href="?name=tkk6&amp;file=tkk6cat<?=$scope_qs_html;?>" class="btn btn-outline-secondary">ยกเลิก</a>
					<button type="submit" name="submit" class="btn btn-primary fw-semibold px-4">💾 บันทึกการแก้ไข</button>
				</div>
			</form>
		</div>
	</div>
</div>
<BR><BR>
<?php 
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($req_op == "tkk6cat_del" AND $req_action == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if($is_admin && CheckLevel($_SESSION['admin_user'], $req_op)){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$vid = intval($value);
			if ($vid <= 0) continue;
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$db->del(TB_TKK6_CAT," id='".$vid."' "); 
			$db->closedb ();

	//		@unlink("pageicon/".$arr[page][post_date].".jpg");
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบข้อมูลเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($req_op == "tkk6cat_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if($is_admin && CheckLevel($_SESSION['admin_user'], $req_op)){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->del(TB_TKK6_CAT," id='{$req_id}' "); 
		$db->closedb ();
//	@unlink("pageicon/".$_GET[prefix].".jpg");
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบข้อมูลเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
?>
						<BR><BR>
					</TD>
				</TR>
			</TABLE>
			<BR><BR>
			<!-- Admin -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>