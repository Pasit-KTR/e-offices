<?php 
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);
mo_require_admin_pin(2, 300); //SEC-050: PIN 2 กรอกภายใน 5 นาที

//SEC-051: ล้างข้อมูลเริ่มปีงบประมาณใหม่
// เดิมการเปิดหน้านี้ด้วยลิงก์ (GET ?op=tkk1_del) ล้างตารางทันทีโดยไม่ถามอะไร
// ตอนนี้: เปิดหน้า = แสดงฟอร์มเท่านั้น  การล้างทำเฉพาะเมื่อส่งฟอร์มนี้ (POST) พร้อมโทเคนของฟอร์ม
// และพิมพ์ข้อความยืนยันตรงทุกตัวอักษร
$mo_wipe_tables = array(
	'web_tkk1', 'web_tkk1file', 'web_tkk2', 'web_tkk3', 'web_tkk4', 'web_tkk5', 'web_approval', 'web_tkk7', 'web_tkk8', 'web_tkk9',
	'web_number', 'web_numbook', 'web_tkk1_comment', 'web_tkk2_comment', 'web_tkk3_comment', 'web_tkk4_comment', 'web_approval_comment',
	'web_tkk7_comment', 'web_tkk8_comment', 'web_tkk9_comment', 'web_publish', 'web_kamsang', 'web_calendar', 'web_calendars',
	'web_supper', 'web_supperfile', 'web_news', 'web_news_comment', 'web_report', 'web_report_comment', 'web_reportfile',
	'web_report_category', 'web_car', 'web_car_comment', 'web_calendarcar', 'web_lab', 'web_sent', 'web_sang', 'web_years_category', 'web_tkk2_history',
	'web_tkk1_snapshot', 'web_tkk1_comment_snapshot', 'web_approval_snapshot', 'web_approval_comment_snapshot', 'web_comment_snapshot', 'web_doc_snapshot'
);
$mo_phrase = 'ล้างข้อมูลทั้งหมด';
$mo_msg = '';

if (!CheckLevel($_SESSION['admin_user'], 'tkk1_del')) {
	echo $PermissionFalse;
	return;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['mo_confirm'])) {
	$mo_token_ok = mo_form_token_ok('tkk1_del', isset($_POST['mo_token']) ? $_POST['mo_token'] : '');
	if (!$mo_token_ok) {
		$mo_msg = 'แบบฟอร์มหมดอายุหรือไม่ได้ส่งจากหน้านี้ กรุณาลองใหม่';
	} elseif (trim($_POST['mo_confirm']) !== $mo_phrase) {
		$mo_msg = 'ข้อความยืนยันไม่ตรง ยังไม่ได้ลบข้อมูลใดๆ';
	} else {
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		foreach ($mo_wipe_tables as $mo_t) mysql_query('TRUNCATE TABLE '.$mo_t.';');
		mysql_query('UPDATE '.TB_user.' SET pageview = 0'); //เริ่มนับ "10 ผู้ใช้สูงสุด" ใหม่ทุกปีงบประมาณ
		$db->closedb ();
		$_SESSION['mo_admin_pin']['at'] = 0; //การล้างครั้งต่อไปต้องกรอก PIN 2 ใหม่
?>
<div class="mo-card mo-pin">
	<h2 class="mo-card__title">ได้ทำการลบเรียบร้อยแล้ว</h2>
	<p>ล้างข้อมูล <?=count($mo_wipe_tables);?> ตารางแล้ว ขั้นต่อไปให้ตั้งปีงบประมาณใหม่</p>
	<a class="mo-btn" href="?name=admin&amp;file=years">กลับหน้า จัดการ</a>
</div>
<?php 
		return;
	}
}
$mo_token = mo_form_token_new('tkk1_del');
?>
<div class="mo-card mo-wipe">
	<h2 class="mo-card__title">ล้างข้อมูลเพื่อเริ่มปีงบประมาณใหม่</h2>
	<?php  if ($mo_msg != '') { ?><p class="mo-pin__msg" role="alert"><?=htmlspecialchars($mo_msg);?></p><?php  } ?>
	<p>การดำเนินการนี้จะ<strong>ลบข้อมูลทั้งหมด</strong>ใน <?=count($mo_wipe_tables);?> ตาราง ได้แก่ หนังสือราชการ แฟ้มเสนอ หนังสือเวียน บันทึกขอไปราชการ การจองรถ ปฏิทิน ข่าว ทะเบียนเลขที่ และปีงบประมาณ รวมทั้งรีเซ็ตจำนวนครั้งเข้าใช้งาน (10 ผู้ใช้สูงสุด) เป็น 0 และ<strong>ย้อนกลับไม่ได้</strong> ควรสำรองฐานข้อมูลก่อน</p>
	<details class="mo-wipe__list">
		<summary>รายชื่อตารางที่จะถูกล้าง</summary>
		<p class="mo-muted"><?=implode(', ', $mo_wipe_tables);?></p>
	</details>
	<form method="post" action="index.php?name=admin&amp;file=tkk1_del" autocomplete="off">
		<input type="hidden" name="mo_token" value="<?=$mo_token;?>">
		<div class="mo-field">
			<label for="mo-wipe-confirm">พิมพ์ <strong><?=$mo_phrase;?></strong> เพื่อยืนยัน</label>
			<input id="mo-wipe-confirm" name="mo_confirm" type="text" required spellcheck="false">
		</div>
		<input type="submit" class="mo-btn mo-btn--danger" value="ล้างข้อมูล">
		<a class="mo-btn mo-btn--secondary" href="?name=admin&amp;file=main3">ยกเลิก</a>
	</form>
</div>
