<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<link href="style_web.css" rel="stylesheet" type="text/css" />

<script type="text/javascript">
function myoffice(val, group_num)
{
	var el = document.getElementById("group" + group_num);
	if (el) {
		el.style.display = (val == true) ? "" : "none";
	}
}
function moExecToggle(el)
{
	var edit = document.getElementById('chk_edit');
	if (el && el.id === 'chk_edit' && el.checked) {
		var os = document.querySelectorAll('input[name="COMMENT3[]"]');
		for (var i = 0; i < os.length; i++) { os[i].checked = false; }
	} else if (el && el.checked && edit) {
		edit.checked = false;
	}
	moExecSyncPills();
}
function moExecSyncPills()
{
	var chks = document.querySelectorAll('.mo-exec-pill input[type="checkbox"]');
	var count = 0;
	for (var i = 0; i < chks.length; i++) {
		var pill = chks[i].closest('.mo-exec-pill');
		if (pill) {
			pill.classList.toggle('is-checked', chks[i].checked);
		}
		if (chks[i].checked && chks[i].id !== 'chk_edit') count++;
	}
	var edit = document.getElementById('chk_edit');
	var isReturn = !!(edit && edit.checked);
	var badge = document.getElementById('moExecCountBadge');
	if (badge) {
		badge.classList.remove('has-count');
		badge.classList.remove('is-return');
		if (isReturn) {
			badge.textContent = 'ส่งกลับไปแก้ไข';
			badge.classList.add('is-return');
		} else if (count > 0) {
			badge.textContent = 'เลือกแล้ว ' + count + ' รายการ';
			badge.classList.add('has-count');
		} else {
			badge.textContent = 'ยังไม่ได้เลือก';
		}
	}
	var notice = document.getElementById('moExecReturnNotice');
	if (notice) { notice.style.display = isReturn ? 'flex' : 'none'; }
	var btn = document.getElementById('moExecSubmitBtn');
	if (btn) {
		btn.classList.toggle('is-return', isReturn);
		btn.textContent = isReturn ? '↩️ ส่งกลับไปแก้ไข' : '✅ บันทึกเอกสาร';
	}
}
</script>
<script language="JavaScript">
//******************************************
var __moExecSubmitted = false;
function checkregis() {
	if (__moExecSubmitted) {
		return false;
	}
	if (document.querySelectorAll('.mo-exec-pill input[type="checkbox"]:checked').length === 0) {
		alert('กรุณาเช็คเลือกสั่งการอย่างน้อย 1 รายการ หรือเลือก กลับไปแก้ไข');
		return false;
	}
	__moExecSubmitted = true;
	var btn = document.getElementById('moExecSubmitBtn');
	if (btn) {
		btn.disabled = true;
		btn.textContent = '⏳ กำลังบันทึก...';
	}
	return true;
}
//********************************************
</script>
<BR>
<TABLE cellSpacing="0" cellPadding="0" width="100%" height="500" border="0">
	<TBODY>
		<TR>
		<TD>
			<TABLE width="70%" align="center" cellSpacing="0" cellPadding="0" border="0" background="images/128.jpg">
			<TR>
				<TD>
<?php
if(isset($_GET['op']) && $_GET['op'] == "tkk1_edit" && isset($_GET['action']) && $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไข Database Edit
	if(CheckLevelUser($_SESSION['user_user'], $_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk1'] = $db->select_query("SELECT * FROM ".TB_TKK1." WHERE id='".intval($_GET['id'])."' ");
		$arr['tkk1'] = $db->fetch($res['tkk1']);
		$db->closedb();
		
		$comment1_val = isset($_POST['COMMENT1']) ? trim((string)$_POST['COMMENT1']) : '';
		$is_return_edit = ($comment1_val === 'แก้ไข');
		$comment3_val = (!$is_return_edit && isset($_POST['COMMENT3']) && is_array($_POST['COMMENT3'])) ? implode(",", $_POST['COMMENT3']) : "";

		if (empty($_POST['CATEGORY']) || ($comment3_val === '' && !$is_return_edit)){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		} else {
			//ทำการแก้ไขข้อมูลลงดาต้าเบส
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$db->update_db(TB_TKK1, array(
				"category"=> $_POST['CATEGORY'],
				"comment3"=> $comment3_val,
				"comment2"=> isset($_POST['COMMENT2']) ? $_POST['COMMENT2'] : '',
				"comment1"=> $is_return_edit ? 'แก้ไข' : $comment1_val,
				"comment_b"=> isset($_POST['COMMENT_B']) ? $_POST['COMMENT_B'] : '',			
				"namecom"=> isset($_POST['NAMECOM']) ? $_POST['NAMECOM'] : '',
				"update_date"=> TIMESTAMP,
				"enable_comment"=> "1"
			)," id=".intval($_GET['id']));
			$db->closedb();
		}

		$_GET['id'] = intval($_GET['id']);

		//ทำการเพิ่มข้อมูลลงดาต้าเบส (ป้องกันการบันทึกซ้ำจาก double-submit ภายใน 30 วินาที)
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$__dup_laysen1 = isset($_POST['LAYSEN1']) ? trim((string)$_POST['LAYSEN1']) : '';
		$__dup_detail  = isset($_POST['DETAIL']) ? trim((string)$_POST['DETAIL']) : '';
		$__dup_work    = isset($_POST['WORK']) ? trim((string)$_POST['WORK']) : '';
		$__last_res = $db->select_query("SELECT laysen1, detail, comment3, work, post_date FROM ".TB_TKK1_COMMENT." WHERE tkk1_id='".$_GET['id']."'".mo_tkk1_cmt_visible()." ORDER BY id DESC LIMIT 1");
		$__last_row = $__last_res ? $db->fetch($__last_res) : false;
		$__is_dup_submit = is_array($__last_row)
			&& trim((string)($__last_row['laysen1'] ?? '')) === $__dup_laysen1
			&& trim((string)($__last_row['detail'] ?? '')) === $__dup_detail
			&& trim((string)($__last_row['comment3'] ?? '')) === trim((string)$comment3_val)
			&& trim((string)($__last_row['work'] ?? '')) === $__dup_work
			&& abs(TIMESTAMP - intval($__last_row['post_date'] ?? 0)) <= 300;
		if (!$__is_dup_submit) {
			$db->add_db(TB_TKK1_COMMENT, array(
				"tkk1_id"=> $_GET['id'],
				"detail"=> isset($_POST['DETAIL']) ? $_POST['DETAIL'] : '',
				"work"=> isset($_POST['WORK']) ? $_POST['WORK'] : '',
				"comment3"=> $comment3_val,
				"laysen1"=> isset($_POST['LAYSEN1']) ? $_POST['LAYSEN1'] : '',
				"post_date"=> TIMESTAMP
			));
		}
		$db->closedb();
		
		$ProcessOutput = "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>".($is_return_edit ? "ได้ทำการส่งกลับไปแก้ไข เรียบร้อยแล้ว" : "ได้ทำการผ่านหนังสือ เรียบร้อยแล้ว")."</B></FONT><BR><BR>";
			if (basename($_SERVER['PHP_SELF'] ?? '') === 'popup2.php') {
			$ProcessOutput .= "<script>setTimeout(function(){try{if(window.opener&&!window.opener.closed){window.opener.location.reload();}}catch(e){}window.close();},600);</script>";
		} else {
			$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=tkk1&op=tkk1_read&category=".$arr['user']['id']."\">";
		}
		$ProcessOutput .= "</CENTER><BR><BR>";
	} else {
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse;
	}
	echo $ProcessOutput;
}
else if(isset($_GET['op']) && $_GET['op'] == "tkk1_edit"){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if(CheckLevelUser($_SESSION['user_user'], $_GET['op'])){
		$_GET['id'] = intval($_GET['id']);
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk1'] = $db->select_query("SELECT * FROM ".TB_TKK1." WHERE id='".$_GET['id']."' ");
		$arr['tkk1'] = $db->fetch($res['tkk1']);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk1']['cat']."'  ");
		$arr['user'] = $db->fetch($res['user']);
		$db->closedb();

		//อ่านค่าจากไฟล์ Text เพื่อแก้ไข
		$Filetkk1Topic = DATA_DIR."/tkk1text/".$arr['tkk1']['post_date'].".txt";
		$TextContent = "";
		if(file_exists($Filetkk1Topic)) {
			$file_open = @fopen($Filetkk1Topic, "r");
			$TextContent = (is_resource($file_open) && ($__sz = (int)@filesize($Filetkk1Topic)) > 0 ? @fread($file_open, $__sz) : "");
			if (is_resource($file_open)) @fclose($file_open);
			$TextContent = stripslashes($TextContent);
		}
		
		$Detail = stripslashes(FixQuotes($TextContent));
		if (function_exists('mo_sec_sanitize_html')) $Detail = mo_sec_sanitize_html($Detail);
?>

<FORM NAME="myform" METHOD="POST" ACTION="?name=tkk1&file=readod&op=tkk1_edit&action=edit&id=<?=$_GET['id'];?>" enctype="multipart/form-data" onSubmit="return checkregis()">
<TABLE width="70%" align="center" cellSpacing="0" cellPadding="0" border="0">
 <TR>
	<TD>
	<table width="100%" border="0" cellspacing="0" cellpadding="0">
   <tr> 
    <td width="70%"><IMG SRC="images/crut.png">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<FONT COLOR="#000000" size="5"><B>บันทึกข้อความ</B></FONT></td>
  </tr>
 <tr> 
    <td><FONT size="3"><B>ส่วนราชการ </B>&nbsp;&nbsp;<?=WEB_TITLE;?>&nbsp;&nbsp;<?=$arr['tkk1']['kom'];?></FONT></td>
  </tr>
<tr> 
    <td><FONT size="3"><B>ที่</B>..............................................................................<?php echo thainumDigit(ThaiTimeConvert($arr['tkk1']['post_date'],'2',''));?></td>
  </tr> 
  <tr> 
    <td><FONT size="3"><B>เรื่อง&nbsp;</B> <?php echo thainumDigit($arr['tkk1']['topic']);?></td>
  </tr> 
  <tr> 
    <td><FONT size="3"><B>เรียน&nbsp;&nbsp;</B> <?php echo thainumDigit($arr['tkk1']['num']);?></td>
  </tr> 
<?php $__tkk1_refs_html = function_exists('mo_tkk1_refs_render') ? mo_tkk1_refs_render($arr['tkk1']['id'], true) : ''; if ($__tkk1_refs_html !== '') { ?>
  <tr>
    <td><div class="mo-memo-body"><?php echo $__tkk1_refs_html; ?></div></td>
  </tr>
<?php } ?>
  <tr>
    <td width="850" colspan="3"><div class="mo-memo-body"><?php echo thainumDigit($Detail);?></div></td>
  </tr>
		<tr>
<td width="850" colspan="3" align="left">
<BR>
<strong>เอกสารแนบ : </strong>
<?php
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['tkk1file'] = $db->select_query("SELECT * FROM ".TB_TKK1FILE." WHERE tkk1_id='".$arr['tkk1']['id']."'  ORDER BY id ASC");
	$count = 0;
	while($arr['tkk1file'] = $db->fetch($res['tkk1file']))
	{
		$str = $arr['tkk1file']['name'];
		$cutstr = substr($str,0,100);
		echo "<A HREF=\"".DATA_DIR."/tkk1/".$arr['tkk1file']['full_text']."\" target=\"_blank\" ><font color='blue'>".$cutstr." , </font></A>";
	}
?> 			
	 
</td>
	 </tr>
<tr>
    <td width="800" colspan="3" align="center">
		<?php
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['user_post'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk1']['posted']."'  ");
	$arr['user_post'] = $db->fetch($res['user_post']);
	$__tkk1_author = mo_tkk1_author_info($arr['tkk1'], $arr['user_post']);
?>
	<IMG SRC="laysen/<?=htmlspecialchars($__tkk1_author['laysen'], ENT_QUOTES, 'UTF-8');?>">
	<BR>
	(<?=$__tkk1_author['name'];?>)
	<BR>
	<?=$__tkk1_author['posit'];?>
<?php if($__tkk1_author['work'] == '3'){ ?>
	<?=$__tkk1_author['school'];?>
<?php } ?>
	</td>
  </tr>
  </table>	

<TABLE cellSpacing="0" cellPadding="0" width="800" border="0" align="center" >
<?php
if($arr['tkk1']['enable_comment']){
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['comment'] = $db->select_query("SELECT * FROM ".TB_TKK1_COMMENT." WHERE tkk1_id='".$arr['tkk1']['id']."'".mo_tkk1_cmt_visible()." ORDER BY id ");
	$count=0;
	
	while($arr['comment'] = $db->fetch($res['comment'])){
		$res['user_comment'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['comment']['laysen1']."'  ");
		$arr['user_comment'] = $db->fetch($res['user_comment']);
		$__tkk1_signer = mo_tkk1_signer_info($arr['comment'], $arr['user_comment']);
?>	
	<TR>
	<TD><div align="center">
			<?php if($arr['comment']['detail']){ ?>
				<?php echo thainumDigit($arr['comment']['detail']);?><br>
			<?php } ?>
			<?php if($arr['comment']['comment']){ ?>
				<?php echo thainumDigit($arr['comment']['comment']);?><br>
			<?php } ?>
			<?php if($arr['comment']['comment3']){ ?>
				<?php echo thainumDigit($arr['comment']['comment3']);?><br>
			<?php } ?>
			<IMG SRC="laysen/<?=htmlspecialchars($__tkk1_signer['laysen'], ENT_QUOTES, 'UTF-8');?>">
			<br>
			(<?=($__tkk1_signer['name']);?>)<BR>
			
			<?php if($arr['comment']['work'] == ''){ ?>
				<?=($__tkk1_signer['posit']);?><BR>
			<?php } ?>
			
			<?php if($arr['comment']['work'] == '3'){ ?>
				<?=($__tkk1_signer['posit']);?><?=WEB_TITLE;?><BR>
			<?php } ?>
			
			<font color="blue"><?php echo thainumDigit("".ThaiTimeConvert($arr['comment']['post_date'],'','')." " );?></font>
		</div>
	</TD>
	</TR>
<?php
		$count++;
		if (($count%2) == 0) { 
			echo "</TR><TR><TD colspan='2' height='1' class='dotline'></TD></TR>"; 
			$count=0; 
		}
	}
	$db->closedb();
}
?>
</TABLE>
	
<style>
.mo-exec-card {
	max-width: 820px;
	margin: 22px auto 12px;
	background: #ffffff;
	border: 1px solid #e2e8f0;
	border-radius: 16px;
	box-shadow: 0 8px 24px rgba(15, 23, 42, 0.06);
	overflow: hidden;
	text-align: left;
}
.mo-exec-header {
	display: flex;
	align-items: center;
	justify-content: space-between;
	flex-wrap: wrap;
	gap: 10px;
	padding: 16px 22px;
	background: linear-gradient(135deg, #f8fafc 0%, #eff6ff 100%);
	border-bottom: 1px solid #e2e8f0;
}
.mo-exec-title {
	font-size: 1.08rem;
	font-weight: 700;
	color: #0f172a;
	display: flex;
	align-items: center;
	gap: 8px;
}
.mo-exec-subtitle {
	font-size: 0.84rem;
	color: #64748b;
	margin-top: 2px;
}
.mo-exec-badge {
	font-size: 0.82rem;
	font-weight: 600;
	padding: 5px 12px;
	border-radius: 999px;
	background: #f1f5f9;
	color: #64748b;
	border: 1px solid #e2e8f0;
	transition: all .15s ease;
}
.mo-exec-badge.has-count {
	background: #dbeafe;
	color: #1d4ed8;
	border-color: #93c5fd;
}
.mo-exec-body {
	padding: 20px 22px 22px;
}
.mo-exec-grid {
	display: grid;
	grid-template-columns: repeat(5, minmax(0, 1fr));
	grid-auto-rows: 1fr;
	gap: 10px;
}
@media (max-width: 768px) {
	.mo-exec-grid {
		grid-template-columns: repeat(2, minmax(0, 1fr));
	}
}
.mo-exec-pill {
	position: relative;
	display: flex;
	align-items: center;
	justify-content: flex-start;
	gap: 7px;
	width: 100%;
	height: 48px;
	min-width: 0;
	padding: 0 11px;
	border: 1.5px solid #e2e8f0;
	border-radius: 12px;
	background: #ffffff;
	color: #334155;
	font-size: 0.9rem;
	font-weight: 600;
	white-space: nowrap;
	overflow: hidden;
	text-overflow: ellipsis;
	cursor: pointer;
	user-select: none;
	transition: all .16s ease;
	margin: 0;
	box-sizing: border-box;
}
.mo-exec-pill:hover {
	border-color: #94a3b8;
	background: #f8fafc;
	transform: translateY(-1px);
	box-shadow: 0 3px 10px rgba(15, 23, 42, 0.05);
}
.mo-exec-pill input[type="checkbox"] {
	position: absolute;
	opacity: 0;
	width: 1px;
	height: 1px;
	pointer-events: none;
}
.mo-exec-check {
	width: 18px;
	height: 18px;
	border-radius: 5px;
	border: 1.5px solid #cbd5e1;
	background: #fff;
	display: inline-flex;
	align-items: center;
	justify-content: center;
	flex-shrink: 0;
	font-size: 11px;
	color: transparent;
	transition: all .15s ease;
}
.mo-exec-ico {
	font-size: 1rem;
	line-height: 1;
	flex-shrink: 0;
}
.mo-exec-pill.is-checked {
	border-color: #0b5cad;
	background: #eff6ff;
	color: #073f78;
	box-shadow: 0 0 0 2px rgba(11, 92, 173, 0.14);
}
.mo-exec-pill.is-checked .mo-exec-check {
	background: #0b5cad;
	border-color: #0b5cad;
	color: #ffffff;
}
.mo-exec-pill.tone-success.is-checked {
	border-color: #10b981;
	background: #ecfdf5;
	color: #065f46;
	box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.15);
}
.mo-exec-pill.tone-success.is-checked .mo-exec-check {
	background: #10b981;
	border-color: #10b981;
}
.mo-exec-pill.tone-warn.is-checked {
	border-color: #f59e0b;
	background: #fffbeb;
	color: #92400e;
	box-shadow: 0 0 0 2px rgba(245, 158, 11, 0.16);
}
.mo-exec-pill.tone-warn.is-checked .mo-exec-check {
	background: #f59e0b;
	border-color: #f59e0b;
}
.mo-exec-pill.tone-danger.is-checked {
	border-color: #ef4444;
	background: #fef2f2;
	color: #991b1b;
	box-shadow: 0 0 0 2px rgba(239, 68, 68, 0.15);
}
.mo-exec-pill.tone-danger.is-checked .mo-exec-check {
	background: #ef4444;
	border-color: #ef4444;
}
.mo-exec-divider {
	border: 0;
	border-top: 1px dashed #e2e8f0;
	margin: 18px 0;
}
.mo-exec-comment-label {
	display: flex;
	align-items: center;
	gap: 6px;
	font-weight: 700;
	font-size: 0.95rem;
	color: #1e293b;
	margin-bottom: 8px;
}
.mo-exec-actions {
	margin-top: 18px;
	display: flex;
	justify-content: center;
}
.mo-exec-submit {
	display: inline-flex;
	align-items: center;
	justify-content: center;
	gap: 8px;
	padding: 11px 32px;
	border: none;
	border-radius: 10px;
	background: linear-gradient(135deg, #0b5cad 0%, #1d4ed8 100%);
	color: #ffffff;
	font-size: 1rem;
	font-weight: 700;
	cursor: pointer;
	box-shadow: 0 6px 16px rgba(11, 92, 173, 0.25);
	transition: all .16s ease;
}
.mo-exec-submit:hover {
	transform: translateY(-1px);
	box-shadow: 0 8px 20px rgba(11, 92, 173, 0.34);
	filter: brightness(1.04);
}
.mo-exec-badge.is-return{background:#fee2e2;color:#b91c1c;border-color:#fca5a5}
.mo-exec-return-row{margin-top:10px}
.mo-exec-pill.mo-exec-return-pill{justify-content:center;border-color:#fecaca;background:#fff5f5;color:#dc2626}
.mo-exec-pill.mo-exec-return-pill:hover{border-color:#f87171;background:#fef2f2}
.mo-exec-pill.mo-exec-return-pill.is-checked{border-color:#dc2626;background:#fee2e2;color:#b91c1c}
.mo-exec-return-sub{font-size:.82rem;font-weight:500;color:#b91c1c;opacity:.85;margin-left:6px}
.mo-exec-return-notice{display:none;align-items:center;gap:8px;margin-top:10px;padding:10px 14px;border-radius:10px;background:#fef2f2;border:1px solid #fecaca;color:#991b1b;font-size:.88rem}
.mo-exec-submit.is-return{background:linear-gradient(135deg,#dc2626,#b91c1c)}
@media(max-width:576px){.mo-exec-return-sub{display:none}}
</style>

<div class="mo-exec-card">
	<div class="mo-exec-header">
		<div>
			<div class="mo-exec-title">🏛️ ผู้บริหารดำเนินการต่อ</div>
			<div class="mo-exec-subtitle">เลือกคำสั่งการอย่างน้อย 1 รายการ (สามารถเลือกได้มากกว่า 1 รายการ) หรือเลือก กลับไปแก้ไข</div>
		</div>
		<span id="moExecCountBadge" class="mo-exec-badge">ยังไม่ได้เลือก</span>
	</div>
	<div class="mo-exec-body">
		<?php
		$__exec_actions = array(
			array('id' => 'chk1',  'val' => 'ลงนามแล้ว', 'ico' => '✍️', 'tone' => 'tone-success'),
			array('id' => 'chk2',  'val' => 'ทราบ',      'ico' => '👁️', 'tone' => ''),
			array('id' => 'chk3',  'val' => 'ชอบ',       'ico' => '👍', 'tone' => 'tone-success'),
			array('id' => 'chk4',  'val' => 'แจ้ง',      'ico' => '📣', 'tone' => ''),
			array('id' => 'chk5',  'val' => 'มอบ',       'ico' => '📌', 'tone' => ''),
			array('id' => 'chk6',  'val' => 'ลงนัด',     'ico' => '📅', 'tone' => ''),
			array('id' => 'chk7',  'val' => 'อนุญาต',    'ico' => '✅', 'tone' => 'tone-success'),
			array('id' => 'chk8',  'val' => 'อนุมัติ',    'ico' => '✔️', 'tone' => 'tone-success'),
			array('id' => 'chk9',  'val' => 'ไม่อนุมัติ', 'ico' => '❌', 'tone' => 'tone-danger'),
			array('id' => 'chk10', 'val' => 'ขอพบ',      'ico' => '💬', 'tone' => 'tone-warn'),
		);
		?>
		<div class="mo-exec-grid">
			<?php foreach ($__exec_actions as $__act): ?>
			<label class="mo-exec-pill <?= $__act['tone']; ?>" for="<?= $__act['id']; ?>">
				<input type="checkbox" name="COMMENT3[]" id="<?= $__act['id']; ?>" value="<?= htmlspecialchars($__act['val'], ENT_QUOTES, 'UTF-8'); ?>" onclick="moExecToggle(this);" />
				<span class="mo-exec-check">✓</span>
				<span class="mo-exec-ico"><?= $__act['ico']; ?></span>
				<span><?= htmlspecialchars($__act['val'], ENT_QUOTES, 'UTF-8'); ?></span>
			</label>
			<?php endforeach; ?>
		</div>

		<div class="mo-exec-return-row">
			<label class="mo-exec-pill tone-danger mo-exec-return-pill" for="chk_edit">
				<input type="checkbox" name="COMMENT1" id="chk_edit" value="แก้ไข" onclick="moExecToggle(this);" />
				<span class="mo-exec-check">✓</span>
				<span class="mo-exec-ico">↩️</span>
				<span>กลับไปแก้ไข</span>
				<span class="mo-exec-return-sub">(ส่งกลับเจ้าของเรื่องเพื่อแก้ไขเอกสาร)</span>
			</label>
		</div>
		<div id="moExecReturnNotice" class="mo-exec-return-notice">
			<span>⚠️</span>
			<span>เมื่อกดบันทึก ระบบจะส่งเอกสารกลับไปยังเจ้าของเรื่องในสถานะ <strong>แก้ไข</strong> (ระบุรายละเอียดที่ต้องการให้แก้ไขในช่องความคิดเห็นเพิ่มเติมด้านล่างได้)</span>
		</div>

		<hr class="mo-exec-divider">

		<div class="mo-exec-comment-label">📝 ความคิดเห็นเพิ่มเติม <span style="font-weight:400; color:#64748b; font-size:0.85rem;">(ไม่บังคับ)</span></div>
		<textarea cols="60" id="DETAIL" rows="5" class="ckeditor form-control" name="DETAIL"></textarea>

<?php
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user_current'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user_current'] = $db->fetch($res['user_current']);
?>
		<input type="hidden" name="CATEGORY" value="<?= htmlspecialchars((string)($arr['tkk1']['posted'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
		<input type="hidden" name="LAYSEN1" value="<?= htmlspecialchars((string)($arr['user_current']['id'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
<?php if(($arr['user_current']['work'] ?? '') == '2'){ ?>
		<input type="hidden" name="WORK" value="4">
<?php } else { ?>
		<input type="hidden" name="WORK" value="2">
<?php } ?>
		<input type="hidden" name="NAMECOM" value="<?= htmlspecialchars((string)($arr['user_current']['id'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">

		<div class="mo-exec-actions">
			<button type="submit" id="moExecSubmitBtn" name="submit" value="บันทึกเอกสาร" class="mo-exec-submit">✅ บันทึกเอกสาร</button>
		</div>
	</div>
</div>
</FORM>

<?php
	} else {
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse;
		echo $ProcessOutput;
	}
}
?>
					</TD>
				</TR>
			</TABLE>
			</TD>
        </TR>
      </TBODY>
    </TABLE>