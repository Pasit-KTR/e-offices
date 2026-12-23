<?php 
if (!file_exists(__DIR__ . '/includes/installed.lock') || !file_exists(__DIR__ . '/includes/config.local.php')) {
	header('Location: install.php');
	exit();
}
require_once __DIR__ . '/includes/session.in.php';
mo_session_start();

require_once("mainfile.php");
if (!empty($_GET['mo_ping'])) {
	$__logged = !empty($_SESSION['user_user']) || !empty($_SESSION['usersch_user']) || !empty($_SESSION['admin_user']);
	http_response_code($__logged ? 204 : 401);
	exit();
}
$PHP_SELF = "index.php";
GETMODULE($_GET['name'],$_GET['file']);

if (
	($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
	&& ($_GET['mo_ajax'] ?? '') === '1'
	&& ($_GET['name'] ?? '') === 'tkk2'
	&& in_array((string)($_GET['file'] ?? ''), array('addgroup', 'addarea'), true)
	&& ($_GET['op'] ?? '') === 'tkk2_add'
	&& ($_GET['action'] ?? '') === 'add'
	&& !empty($MODPATHFILE)
) {
	$GLOBALS['MO_TKK2_AJAX_MODE'] = true;
	$GLOBALS['MO_NO_DATA_REWRITE'] = true;
	include($MODPATHFILE);
	exit();
}

if (
	($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
	&& ($_GET['mo_ajax'] ?? '') === '1'
	&& ($_GET['name'] ?? '') === 'admin'
	&& ($_GET['file'] ?? '') === 'media_optimizer'
	&& !empty($MODPATHFILE)
) {
	$GLOBALS['MO_MEDIA_OPT_AJAX'] = true;
	$GLOBALS['MO_NO_DATA_REWRITE'] = true;
	include($MODPATHFILE);
	exit();
}

//แถวเอกสารรอดำเนินการ: ชื่อแฟ้ม + จำนวนเรื่อง (ใช้ในเมนูซ้ายของหน้าแรก)
function mo_wait($label, $num, $tone = '') {
	$pill = $tone == 'info' ? 'mo-pill mo-pill--info' : 'mo-pill';
	return '<span class="mo-wait"><span class="mo-wait__label">'.$label.'</span><span class="'.$pill.'">'.intval($num).' เรื่อง</span></span>';
}

require("includes/layout/header.php");
if (empty($_GET['name']) && empty($_SESSION['user_user']) && empty($_SESSION['usersch_user'])) {
	include("includes/layout/guest_home.php");
	require("includes/layout/footer.php");
	exit();
}
?>
<TABLE width="100%" class="mo-page mo-wrap" border="0" align="center" cellpadding="0" cellspacing="0" >
  <TBODY>
 <TR>
		<TD  Valign=top>
<TABLE width="100%" class="mo-wrap" border="0" align="center" cellpadding="0" cellspacing="0" >
 <TR>
		<TD  align=center Valign=top>
<?php  if (!$_GET ['name']) {  ?>
<TABLE width="100%" class="mo-wrap" border=0 align=center cellPadding=0 cellSpacing=0 bgcolor="">
    <TR> 
      <TD align=center vAlign="top" >
<table width="100%" class="mo-duty" align="center" border="0" cellspacing="0" cellpadding="0">
          <tr> 
		  <td align="center" valign=bottom>
<?php 
//////////////////////////////////////////// แสดงรายการปฏิบัติราชการ (รวม D1 + D2 เป็น Query เดียว)
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['duty'] = $db->select_query("SELECT odpr, category_name, posit, school FROM ".TB_user." WHERE odpr IN ('D1','D2') ORDER BY odpr ASC ");
while ($__duty = $db->fetch($res['duty'])){
	if ($__duty['odpr'] === 'D1') {
?>
  <p class="mo-duty__item"><svg class="mo-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M9 3v4M15 3v4"/></svg><span>วันนี้ <?=$__duty['category_name'];?> <?=$__duty['posit'];?><?=$__duty['school'];?> (ปฏิบัติราชการ)</span></p>
<?php 
	} else {
?>
  <p class="mo-duty__item"><svg class="mo-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M9 3v4M15 3v4"/></svg><span>วันนี้ <?=$__duty['category_name'];?> รักษาราชการแทนผู้อำนวยการ<?=WEB_TITLE;?></span></p>
<?php 
	}
}
//////////////////////////////////////////// จบ
?>
		  </td>
        </tr>
</table>
<table width="100%" class="mo-home" border="0" align="center" cellpadding="0" cellspacing="0" >
  <tr> 
    <td width="15%" class="mo-col mo-col-left" valign="top">
<details class="mo-menu" open><summary>เมนู</summary>

<?php 
//แสดงเมนูสมาชิก
?>
<table width="100%" height=100% align=center border="0" cellspacing="0" cellpadding="0">
		<tr>
		<td width="15%" align="left" valign="top" >
<?php 
		 if ( $_SESSION['usersch_user']=="") { 
		 ?>
<?php 
} else {
	//	CheckUser($_SESSION['user_user']);
		$arr['usersch'] = mo_current_school_user($_SESSION['usersch_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		?>
<?php 
// นับจำนวน หนังสือเวียน ที่ไม่ได้เปิดอ่าน
		include("modules/tkk8/tkk8_count_unread.php");
			$tkk8_count_unread_num = tkk8_count_unread($arr['usersch']['id']);

		if($tkk8_count_unread_num>0) {
				$tkk8_count_unread_txt = mo_wait('ทะเบียนหนังสือเวียน', $tkk8_count_unread_num); 
			}else{ 
				$tkk8_count_unread_txt = "";
			}	
			// นับจำนวน หนังสือเวียน ที่ไม่ได้เปิดอ่าน

			// นับจำนวน หนังสือราชการ ที่ไม่ได้เปิดอ่าน
			include("modules/tkk4/tkk4_count_unread.php");
			$tkk4_count_unread_num = tkk4_count_unread($arr['usersch']['id']);

			if($tkk4_count_unread_num>0) {
				$tkk4_count_unread_txt = mo_wait('ทะเบียนหนังสือราชการ', $tkk4_count_unread_num); 
			}else{ 
				$tkk4_count_unread_txt = "";
			}
			// นับจำนวน หนังสือเวียน ที่ไม่ได้เปิดอ่าน

// นับจำนวน หนังสือเวียน ที่ไม่ได้เปิดอ่าน
			include("modules/tkk7/tkk7_count_unread.php");
			$tkk7_count_unread_num = tkk7_count_unread($arr['usersch']['id']);

			if($tkk7_count_unread_num>0) {
				$tkk7_count_unread_txt = mo_wait('ทะเบียนหนังสือจาก ร.ร.', $tkk7_count_unread_num); 
			}else{ 
				$tkk7_count_unread_txt = "";
			}
			// นับจำนวน หนังสือเวียน ที่ไม่ได้เปิดอ่าน
// นับจำนวน รับหนังสือราชการ ส่งคืน
			include("modules/tkk2/tkk2_1_count_unread.php");
			$tkk2_1_count_unread_num = tkk2_1_count_unread($arr['usersch']['id']);

			if($tkk2_1_count_unread_num>0) {
				$tkk2_1_count_unread_txt = mo_wait('ทะเบียนหนังสือส่งคืน', $tkk2_1_count_unread_num); 
			}else{ 
				$tkk2_1_count_unread_txt = "";
			}
			// นับจำนวน รับหนังสือราชการ 
		// นับจำนวน รับแฟ้มเสนอ
			include("modules/tkk2/tkk2sch_count_unread.php");
			$tkk2sch_count_unread_num = tkk2sch_count_unread($arr['usersch']['id']);

			if($tkk2sch_count_unread_num>0) {
				$tkk2sch_count_unread_txt = mo_wait('ทะเบียนรอแนบไฟล์ส่ง', $tkk2sch_count_unread_num); 
			}else{ 
				$tkk2sch_count_unread_txt = "";
			}
			// จบนับจำนวน รับแฟ้มเสนอ 
			?>
<?php 
//แสดงรายการรอดำเนินการโรงเรียน
?>
<table width="100%"   border="0" cellpadding="0" cellspacing="0" valign="top">
		<tr>		
			<td width="15%" valign="top">

<h2 class="mo-card__title text-center">หนังสือรอดำเนินการ</h2>
<div class="mo-waitlist">
<A HREF="?name=tkk4&category=<?=$arr['usersch']['id'];?>"><?=$tkk4_count_unread_txt ?></A>
<A HREF="?name=tkk8&category=<?=$arr['usersch']['id'];?>"><?=$tkk8_count_unread_txt ?></A>
<A HREF="?name=tkk2&file=backarea&op=tkk2_read&category=<?=$arr['usersch']['id'];?> "><?=$tkk2_1_count_unread_txt ?></A>
<A HREF="?name=tkk7&category=<?=$arr['usersch']['id'];?>"><?=$tkk7_count_unread_txt ?></A>
<A HREF="?name=tkk2&file=sarabanschool&posted=<?=$arr['usersch']['id'];?>"><?=$tkk2sch_count_unread_txt ?></A>
<?php
require_once __DIR__ . '/includes/cross_year_pending.in.php';
$__cyp_sch = mo_cross_year_pending_school($arr['usersch']);
foreach ($__cyp_sch as $__cy_yr => $__cy_items):
?>
<div class="mt-2 pt-2 border-top">
	<div class="small fw-bold text-primary mb-1">📅 งานค้างปี พ.ศ. <?=htmlspecialchars($__cy_yr, ENT_QUOTES, 'UTF-8');?></div>
	<?php foreach ($__cy_items as $__cy_it): ?>
		<a href="<?=$__cy_it['href'];?>"><?=mo_wait($__cy_it['label'], $__cy_it['count'], $__cy_it['tone']);?></a>
	<?php endforeach; ?>
</div>
<?php endforeach; ?>
</div>
<HR>
	<table width="100%" border="0" cellspacing="0" cellpadding="0">
				<tr>
					<td align="center">
<div class="text-center">
	<div class="fw-semibold text-secondary mb-2">ยินดีต้อนรับโรงเรียน</div>
	<?php
	$__sch_logo = trim((string)($arr['usersch']['logo'] ?? ''));
	$__sch_logo_path = ($__sch_logo !== '' && is_file('images/school_logo/' . $__sch_logo)) ? ('images/school_logo/' . $__sch_logo) : '';
	?>
	<?php if ($__sch_logo_path !== ''): ?>
		<div class="my-2">
			<img src="<?= htmlspecialchars($__sch_logo_path, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars((string)($arr['usersch']['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" style="width:96px;height:96px;object-fit:contain;border-radius:12px;border:1px solid #e2e8f0;background:#fff;padding:4px;box-shadow:0 2px 6px rgba(15,23,42,0.06);">
		</div>
	<?php else: ?>
		<div class="my-2 d-inline-flex align-items-center justify-content-center rounded-circle bg-light border" style="width:84px;height:84px;font-size:2rem;" title="ยังไม่ได้เพิ่มรูปโรงเรียน">🏫</div>
	<?php endif; ?>
	<div class="mt-2 mb-3 text-primary fw-bold">
		<?= htmlspecialchars((string)($arr['usersch']['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
	</div>
</div>
			<a href="?name=usersch&amp;file=user&amp;op=minepass_edit&id=<?=$arr['usersch']['id'];?>"><FONT COLOR="#CC0000"><b> แก้ไขข้อมูลส่วนตัว </b></a>
<BR><BR>
<div class="d-grid px-2 mt-2">
	<a href="index.php?name=user&amp;file=logout" class="btn btn-outline-danger btn-sm fw-semibold w-100">🚪 ออกจากระบบ</a>
</div>
			</td>
			</tr>
			</table>
			</td>
			</tr>
			</table>
			<?php 
			} //จบเมนูโรงเรียน
			?>
<?php 
//แสดงโลโก้เขตและสถิติ 
?>
<?php 
		 if ($_SESSION['user_user']=="" and $_SESSION['usersch_user']=="") { 
?>
<div align=left >

<?php 
// รวมการนับเอกสารรอดำเนินการจาก 12 query เหลือ 4 query (สแกนแต่ละตารางครั้งเดียว)
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$__r_tkk1 = mysql_fetch_assoc(mysql_query("SELECT SUM(comment1='ผู้อำนวยการกลุ่ม') AS g1, SUM(comment1='รองผู้อำนวยการ') AS g2, SUM(comment1='ผู้อำนวยการ') AS g3 FROM web_tkk1")) ?: array();
$__r_car  = mysql_fetch_assoc(mysql_query("SELECT SUM(comment1='5') AS g1, SUM(comment1='7') AS g2, SUM(comment1='9') AS g3 FROM web_car")) ?: array();
$__r_tkk6 = mysql_fetch_assoc(mysql_query("SELECT SUM(comment1 IN ('5','6')) AS g1, SUM(comment1 IN ('7','8')) AS g2, SUM(comment1 IN ('9','10')) AS g3 FROM web_tkk6")) ?: array();
$__r_app  = mysql_fetch_assoc(mysql_query("SELECT SUM(comment='ผู้อำนวยการกลุ่ม') AS g1, SUM(comment='รองผู้อำนวยการ') AS g2, SUM(comment='ผู้อำนวยการ') AS g3 FROM web_approval")) ?: array();

$sum2 = (int)($__r_tkk1['g1'] ?? 0); $sum3 = (int)($__r_tkk1['g2'] ?? 0); $sum4 = (int)($__r_tkk1['g3'] ?? 0);
$sum5 = (int)($__r_car['g1']  ?? 0); $sum6 = (int)($__r_car['g2']  ?? 0); $sum7 = (int)($__r_car['g3']  ?? 0);
$sum9 = (int)($__r_tkk6['g1'] ?? 0); $sum10 = (int)($__r_tkk6['g2'] ?? 0); $sum11 = (int)($__r_tkk6['g3'] ?? 0);
$sum13 = (int)($__r_app['g1'] ?? 0); $sum14 = (int)($__r_app['g2'] ?? 0); $sum15 = (int)($__r_app['g3'] ?? 0);
?>
<h2 class="mo-card__title text-center">รายการเอกสารรอดำเนินการ</h2>
<div class="mo-waitlist">
<span class="mo-wait"><span class="mo-wait__label">เสนอผู้อำนวยการกลุ่ม</span><span class="mo-pill"><?=$sum2+$sum5+$sum13+$sum9;?> ฉบับ</span></span>
<span class="mo-wait"><span class="mo-wait__label">เสนอรองผู้อำนวยการ</span><span class="mo-pill"><?=$sum3+$sum6+$sum10+$sum14;?> ฉบับ</span></span>
<span class="mo-wait"><span class="mo-wait__label">เสนอผู้อำนวยการ</span><span class="mo-pill"><?=$sum4+$sum7+$sum11+$sum15;?> ฉบับ</span></span>
</div>
</div>
<center>
<BR>
<?php 

include ("modules/useronline/counter.php");
$ct_ip = $_SERVER["REMOTE_ADDR"];
$ct_yyyy = date("Y") ;
$ct_mm = date("m") ;
$ct_dd = date("d") ;
$ct_time = time();
$time_delay = 1220;
$timecheck = time()-$time_delay;
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['online'] = $db->select_query("select COUNT(ct_no) AS ct_count from  ".TB_ACTIVEUSER." where ct_dd = '".$ct_dd."' AND ct_mm = '".$ct_mm."' AND ct_yyyy = '".$ct_yyyy."' AND ct_time >= '".$timecheck."' ");
$arr['online'] = $db->fetch($res['online']);
$stat_now = $arr['online']['ct_count'];

?>
<BR>
<font color="#FF0000"><u>User Online</u></font>
<?php  include('modules/useronline/counter_show.php');?>

&nbsp;&nbsp;&nbsp;<img src="images/app.gif " >  <A HREF="images/admin/teamict.html" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 700, objectHeight: 800} )" class="highslide">ติดต่อผู้พัฒนา</A>	<img src="images/app.gif " >
</center>
<?php  } ?>
<?php 
//จบแสดงโลโก้เขตและสถิติ
?>
<?php 
		 if ($_SESSION['user_user']!="") { 
	//	CheckUser($_SESSION['user_user']);
		//=====================
		
		
		//=====================
		$arr['user'] = mo_current_staff_user($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		//echo "  level = ".$arr[user][level];

		?>
<?php 
			// นับจำนวน หนังสือเวียน ที่ไม่ได้เปิดอ่าน
			include("modules/tkk3/tkk3_count_unread.php");
			$tkk3_count_unread_num = tkk3_count_unread($arr['user']['id'],$arr['user']['category_name']);

			if($tkk3_count_unread_num>0) {
				$tkk3_count_unread_txt = mo_wait('ทะเบียนหนังสือเวียน', $tkk3_count_unread_num); 
			}else{ 
				$tkk3_count_unread_txt = "";
			}
			// นับจำนวน หนังสือเวียน ที่ไม่ได้เปิดอ่าน

			// นับจำนวน รับแฟ้มเอกสาร 
			include("modules/tkk1/tkk16_count_unread.php");
			$tkk16_count_unread_num = tkk16_count_unread($arr['user']['id']);

			if($tkk16_count_unread_num>0) {
				$tkk16_count_unread_txt = mo_wait('ทะเบียนบันทึกเสนอ', $tkk16_count_unread_num); 
			}else{ 
				$tkk16_count_unread_txt = "";
			}
			// นับจำนวน รับแฟ้มเอกสาร 

// นับจำนวน ไปราชการของครู
			include("modules/approval/approval_count_unread.php");
			$approval_count_unread_num = approval_count_unread($arr['user']['id']);

			if($approval_count_unread_num>0) {
				$approval_count_unread_txt = mo_wait('ทะเบียนขอไปราชการ', $approval_count_unread_num); 
			}else{ 
				$approval_count_unread_txt = "";
			}
			// นับจำนวน รับแฟ้มเอกสาร 

			// นับจำนวน รับหนังสือราชการ 
			include("modules/tkk2/tkk2_count_unread.php");
			$tkk2_count_unread_num = tkk2_count_unread($arr['user']['work']);

			if($tkk2_count_unread_num>0) {
				$tkk2_count_unread_txt = mo_wait('หนังสือจากหน่วยงาน', $tkk2_count_unread_num); 
			}else{ 
				$tkk2_count_unread_txt = "";
			}
			// นับจำนวน รับหนังสือราชการ 
	// นับจำนวน รับหนังสือราชการ 
			include("modules/tkk2/tkk2_2_count_unread.php");
			$tkk2_2_count_unread_num = tkk2_2_count_unread($arr['user']['id']);

			if($tkk2_2_count_unread_num>0) {
				$tkk2_2_count_unread_txt = mo_wait('ทะเบียนหนังสือราชการ', $tkk2_2_count_unread_num); 
			}else{ 
				$tkk2_2_count_unread_txt = "";
			}
			// นับจำนวน รับหนังสือราชการ 
// นับจำนวนเลขคำสั่ง
			include("modules/kamsang/kamsang_count_unread.php");
			$kamsang_count_unread_num = kamsang_count_unread($arr['user']['id']);

			if($kamsang_count_unread_num>0) {
				$kamsang_count_unread_txt = mo_wait('ทะเบียนรอแนบไฟล์คำสั่ง', $kamsang_count_unread_num); 
			}else{ 
				$kamsang_count_unread_txt = "";
			}
			// นับจำนวนเลขคำสั่ง
// นับจำนวนรับแฟ้มบันทึกลา
			include("modules/tkk6/tkk6_count_unread.php");
			$tkk6_count_unread_num = tkk6_count_unread($arr['user']['id']);

			if($tkk6_count_unread_num>0) {
				$tkk6_count_unread_txt = mo_wait('ทะเบียนการลา', $tkk6_count_unread_num); 
			}else{ 
				$tkk6_count_unread_txt = "";
			}
// นับจำนวนรับแฟ้มบันทึก
// นับจำนวนรับแฟ้มบันทึกลา
			include("modules/tkknola/tkknola_count_unread.php");
			$tkknola_count_unread_num = tkknola_count_unread($arr['user']['id']);

			if($tkknola_count_unread_num>0) {
				$tkknola_count_unread_txt = mo_wait('ทะเบียนยกเลิกวันลา', $tkknola_count_unread_num); 
			}else{ 
				$tkknola_count_unread_txt = "";
			}
// นับจำนวนรับแฟ้ม
// นับจำนวนรับแฟ้มบันทึกลาที่ดำเนินการต่อไม่ได้
			include("modules/tkk6/tkk6_1_count_unread.php");
			$tkk6_1_count_unread_num = tkk6_1_count_unread($arr['user']['id']);

			if($tkk6_1_count_unread_num>0) {
				$tkk6_1_count_unread_txt = mo_wait('ทะเบียนลาดำเนินการไม่ได้', $tkk6_1_count_unread_num); 
			}else{ 
				$tkk6_1_count_unread_txt = "";
			}
			// นับจำนวนรับแฟ้ม
			// นับจำนวน หนังสือเวียน ที่ไม่ได้เปิดอ่าน
			include("modules/tkk9/tkk9_count_unread.php");
			$tkk9_count_unread_num = tkk9_count_unread($arr['user']['id'],$arr['user']['category_name']);

			if($tkk9_count_unread_num>0) {
				$tkk9_count_unread_txt = mo_wait('ทะเบียนเอกสารส่วนบุคคล', $tkk9_count_unread_num); 
			}else{ 
				$tkk9_count_unread_txt = "";
			}
			// นับจำนวน หนังสือเวียน ที่ไม่ได้เปิดอ่าน
	
// นับรอแนบไฟล์ส่ง
			include("modules/tkk4/tkk14_count_unread.php");
			$tkk14_count_unread_num = tkk14_count_unread($arr['user']['id']);

			if($tkk14_count_unread_num>0) {
				$tkk14_count_unread_txt = mo_wait('ทะเบียนรอแนบไฟล์ส่ง', $tkk14_count_unread_num); 
			}else{ 
				$tkk14_count_unread_txt = "";
			}
			// นับจำนวนเลขคำส

			// นับจำนวน หนังสือส่งโรงเรียน ===========================================================
			include("modules/tkk7/tkk71_count_unread.php");
			$tkk71_count_unread_num = tkk71_count_unread($arr['user']['sangkad']);

			if($tkk71_count_unread_num>0) {
				$tkk71_count_unread_txt = mo_wait('ทะเบียนหนังสือจาก ร.ร.', $tkk71_count_unread_num); 
			}else{ 
				$tkk71_count_unread_txt = "";
			}
			// นับจำนวน หนังสือเวียน ที่ไม่ได้เปิดอ่าน
	
// นับจำนวน หนังสือราชการ ของบุคลากรโรงเรียน
			include("modules/tkk4/tkk41_count_unread.php");
			$tkk41_count_unread_num = tkk41_count_unread($arr['user']['sangkad']);
			if($tkk41_count_unread_num>0) {
				$tkk41_count_unread_txt = mo_wait('ทะเบียนหนังสือราชการ', $tkk41_count_unread_num); 
			}else{ 
				$tkk41_count_unread_txt = "";
			}
			// นับจำนวน ที่ไม่ได้เปิดอ่าน	

// นับจำนวน หนังสือเวียน ที่ไม่ได้เปิดอ่าน
		include("modules/tkk8/tkk81_count_unread.php");
			$tkk81_count_unread_num = tkk81_count_unread($arr['user']['sangkad']);

		if($tkk81_count_unread_num>0) {
				$tkk81_count_unread_txt = mo_wait('ทะเบียนหนังสือเวียน', $tkk81_count_unread_num); 
			}else{ 
				$tkk81_count_unread_txt = "";
			}	
			// นับจำนวน หนังสือเวียน ที่ไม่ได้เปิดอ่าน

// นับจำนวน รับแฟ้มเสนอ
			include("modules/tkk2/tkk2ban_count_unread.php");
			$tkk2ban_count_unread_num = tkk2ban_count_unread($arr['user']['id']);

			if($tkk2ban_count_unread_num>0) {
				$tkk2ban_count_unread_txt = mo_wait('ทะเบียนรับค้าง', $tkk2ban_count_unread_num, 'info'); 
			}else{ 
				$tkk2ban_count_unread_txt = "";
			}
			// จบนับจำนวน รับแฟ้มเสนอ 
// นับจำนวนรับแฟ้มบันทึกจองรถ
			include("modules/car/car_count_unread.php");
			$car_count_unread_num = car_count_unread($arr['user']['id']);

			if($car_count_unread_num>0) {
				$car_count_unread_txt = mo_wait('ทะเบียนขอใช้รถยนต์', $car_count_unread_num); 
			}else{ 
				$car_count_unread_txt = "";
			}
// นับจำนวนคำขอจองห้องประชุมรออนุมัติ (เฉพาะเจ้าหน้าที่จัดการห้องประชุม)
			$room_mgr_unread_txt = "";
			if ((string)($arr['user']['room_mgr'] ?? '') === '19' || (string)($arr['user']['work'] ?? '') === '19') {
				require_once("modules/calendar/_calendar_helpers.php");
				mo_cal_ensure_schema();
				$__q_rm = @mysql_query("SELECT COUNT(*) AS cnt FROM " . TB_CALENDAR . " WHERE approve_status IS NULL OR approve_status='' OR approve_status='pending'");
				$__rm_cnt = ($__q_rm && ($__rm_r = @mysql_fetch_assoc($__q_rm))) ? intval($__rm_r['cnt']) : 0;
				if ($__rm_cnt > 0) {
					$room_mgr_unread_txt = mo_wait('ขอจองห้องประชุมรออนุมัติ', $__rm_cnt);
				}
			}
// นับจำนวนรับแฟ้มบันทึก

			?>

<?php 
//แสดงเอกสารรอดำเนินการ
?>
<center>
<table width="100%" border="0" cellpadding="0" cellspacing="0" valign="top" style="width:100%;max-width:100%;table-layout:fixed;">
<tr>
<td>		 
</B><center>
<?php 
$__adm_db = function_exists('mo_admin_auth_db') ? mo_admin_auth_db() : DB_NAME;
$db->connectdb($__adm_db,DB_USERNAME,DB_PASSWORD);
$res['admin'] = $db->select_query("SELECT * FROM ".TB_ADMIN." WHERE level='1' LIMIT 1");
if ($__adm_db !== DB_NAME) $db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
while ($arr['admin'] = $db->fetch($res['admin'])){
?>
<table width="100%"  align="center" border="0"  cellspacing="0" cellpadding="0" >
<tr>
<td align="left"><h2 class="mo-card__title text-center">เอกสารรอดำเนินการ</h2>
<div class="mo-waitlist">
<?php 
if  (($arr['user']['saraban']=='8')AND($arr['user']['status']==1)) {  // ตรวจสิทธิ์ เจ้าหน้าที่ สารบรรรกลาง (ยึดตาม user_cp)
?>
<A HREF="?name=tkk2&file=sarabanarea&op=tkk2_read&category=<?=$arr['user']['id'];?> "><?=$tkk2_count_unread_txt ?></A>
<A HREF="?name=tkk2&file=sarabanarea2&op=tkk2_read&category=<?=$arr['user']['id'];?> "><?=$tkk2ban_count_unread_txt ?></A>
<?php  }?>
<A HREF="?name=tkk2&op=tkk2_read&category=<?=$arr['user']['id'];?> "><?=$tkk2_2_count_unread_txt ?></A>
<A HREF="?name=tkk1&op=tkk1_read&category=<?=$arr['user']['id'];?> "><?=$tkk16_count_unread_txt ?> </A> 
<A HREF="?name=approval&op=approval_read&category=<?=$arr['user']['id'];?> "><?=$approval_count_unread_txt ?> </A> 
<A HREF="?name=tkk6&op=tkk6_read&category=<?=$arr['user']['id'];?> "><?=$tkk6_count_unread_txt ?> </A>
<A HREF="?name=tkk6&file=indexsent&op=tkk6_read&category=<?=$arr['user']['id'];?> "><?=$tkk6_1_count_unread_txt ?> </A>
<A HREF="?name=tkknola&op=tkknola_read&category=<?=$arr['user']['id'];?> "><?=$tkknola_count_unread_txt ?> </A>
<A HREF="?name=tkk4&file=updatetabain&op=tkk4_read&category=<?=$arr['user']['id'];?>  "><?=$tkk14_count_unread_txt ?></A>
<A HREF="?name=kamsang&op=kamsang_read&category=<?=$arr['user']['id'];?> "><?=$kamsang_count_unread_txt ?></A>
<A HREF="?name=tkk3&op=tkk3_read&category=<?=$arr['user']['id'];?> "><?=$tkk3_count_unread_txt ?></A>
<A HREF="?name=tkk9&op=tkk9_read&category=<?=$arr['user']['id'];?> "><?=$tkk9_count_unread_txt ?></A>
<A HREF="?name=car&op=car_read&category=<?=$arr['user']['id'];?> "><?=$car_count_unread_txt ?> </A>
<?php
$__lab_unread_txt = '';
$__lab_uid = intval($arr['user']['id'] ?? 0);
$__lab_wg  = intval($arr['user']['working'] ?? 0);
$__lab_is_odg = ((string)($arr['user']['work'] ?? '') === '4' || (string)($arr['user']['odgroup'] ?? '') === '4');
$__lab_is_sar = ((string)($arr['user']['work'] ?? '') === '8' || (string)($arr['user']['saraban'] ?? '') === '8');
if ($__lab_uid > 0 && defined('TB_LAB')) {
	$__lab_parts = array("posted='" . $__lab_uid . "'");
	if ($__lab_is_odg && $__lab_wg > 0) $__lab_parts[] = "posted='WG:" . $__lab_wg . "'";
	if ($__lab_is_sar) $__lab_parts[] = "posted='B1'";
	$__q_ly = @mysql_query("SELECT name FROM " . TB_YEARS_CAT . " ORDER BY id DESC LIMIT 1");
	$__r_ly = $__q_ly ? @mysql_fetch_assoc($__q_ly) : false;
	$__ly_esc = mysql_real_escape_string((string)($__r_ly['name'] ?? ''));
	$__q_lc = @mysql_query("SELECT COUNT(*) AS cnt FROM " . TB_LAB . " WHERE category='o' AND praphet!='0'" . ($__ly_esc !== '' ? " AND year='{$__ly_esc}'" : "") . " AND (" . implode(' OR ', $__lab_parts) . ")");
	$__r_lc = $__q_lc ? @mysql_fetch_assoc($__q_lc) : false;
	$__lab_cnt = intval($__r_lc['cnt'] ?? 0);
	if ($__lab_cnt > 0) {
		$__lab_unread_txt = mo_wait('ทะเบียนรับหนังสือลับ', $__lab_cnt);
	}
}
if ($__lab_unread_txt !== ''): ?>
<A HREF="?name=lab&amp;file=tabain&amp;scope=pending"><?=$__lab_unread_txt ?></A>
<?php endif; ?>
<?php if ($room_mgr_unread_txt !== ''): ?>
<A HREF="?name=calendar#room-mgr-queue"><?=$room_mgr_unread_txt ?></A>
<?php endif; ?>
<?php
require_once __DIR__ . '/includes/cross_year_pending.in.php';
$__cyp_staff = mo_cross_year_pending_staff($arr['user']);
foreach ($__cyp_staff as $__cy_yr => $__cy_items):
?>
<div class="mt-2 pt-2 border-top">
	<div class="small fw-bold text-primary mb-1">📅 งานค้างปี พ.ศ. <?=htmlspecialchars($__cy_yr, ENT_QUOTES, 'UTF-8');?></div>
	<?php foreach ($__cy_items as $__cy_it): ?>
		<a href="<?=$__cy_it['href'];?>"><?=mo_wait($__cy_it['label'], $__cy_it['count'], $__cy_it['tone']);?></a>
	<?php endforeach; ?>
</div>
<?php endforeach; ?>
</div>
 <?php 
					 if(($arr['user']['level']!=3)AND($arr['user']['status']==1)){ 	  
?>
<HR>
<?php 
//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['calendarswork'] = $db->select_query("SELECT * FROM ".TB_CALENDARSWORK." WHERE person='".$arr['user']['id']."' and TRIM(date_event)='".date('Y-m-d')."' ORDER BY id DESC LIMIT 1 ");
		$arr['calendarswork'] = $db->fetch($res['calendarswork']);
?>
<?php 
					 if(empty($arr['calendarswork']['timeout'])){ 	  
?>
<div class="d-grid my-2 px-1" style="max-width:100%;">
	<a href="?name=calendarswork&amp;file=person&amp;person=<?=intval($arr['user']['id']);?>" class="btn btn-primary btn-sm fw-semibold w-100 d-flex align-items-center justify-content-center gap-2 py-2" style="max-width:100%;white-space:normal;word-break:break-word;">
		<svg class="mo-icon flex-shrink-0" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
		<span>ลงเวลาเข้างาน</span>
	</a>
</div>
<?php  }?>
<?php 
					 if(!empty($arr['calendarswork']['timeout']) && empty($arr['calendarswork']['timeout2'])){ 	  
?>
<div class="d-grid my-2 px-1" style="max-width:100%;">
	<a href="?name=calendarswork&amp;file=person&amp;person=<?=intval($arr['user']['id']);?>" class="btn btn-primary btn-sm fw-semibold w-100 d-flex align-items-center justify-content-center gap-2 py-2" style="max-width:100%;white-space:normal;word-break:break-word;">
		<svg class="mo-icon flex-shrink-0" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4"/><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/></svg>
		<span>ลงเวลาเลิกงาน</span>
	</a>
</div>
<?php  } elseif(!empty($arr['calendarswork']['timeout']) && !empty($arr['calendarswork']['timeout2'])){ ?>
<div class="d-grid my-2 px-1" style="max-width:100%;">
	<a href="?name=calendarswork&amp;file=person&amp;person=<?=intval($arr['user']['id']);?>" class="btn btn-success btn-sm fw-semibold w-100 d-flex align-items-center justify-content-center gap-2 py-2" style="max-width:100%;white-space:normal;word-break:break-word;">
		<svg class="mo-icon flex-shrink-0" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M9 12l2 2 4-4"/></svg>
		<span>ลงเวลาปฏิบัติงาน (ครบแล้ว)</span>
	</a>
</div>
<?php  }?>
<?php  }?>
 <?php 
					 if(($arr['user']['level']==3)AND($arr['user']['status']==4)){ 	  
?>
<div class="mo-waitlist mo-waitlist--extra">
<A HREF="?name=tkk4&file=indexod&sangkad=<?=$arr['user']['sangkad'];?>"><?=$tkk41_count_unread_txt ?></A>
<A HREF="?name=tkk8&file=indexod&op=tkk8_read&category=<?=$arr['user']['sangkad'];?>"><?=$tkk81_count_unread_txt ?></A>
<A HREF="?name=tkk7&file=indexod&category=<?=$arr['user']['sangkad'];?>"><?=$tkk71_count_unread_txt ?></A>
</div>
<?php  }?>
<?php 
					 if(($arr['user']['work']==3)AND($arr['user']['status']==1)){ 	  
?>
<HR color='blue' >
&nbsp;&nbsp;&nbsp;<img src="images/arrow2.gif"> <A HREF="?name=calendars&file=person&person=<?=$arr['user']['id'];?>"><font color=blue>ปฏิทินปฏิบัติงานของฉัน</font></A><BR>
&nbsp;&nbsp;&nbsp;<img src="images/arrow2.gif"> <A HREF="?name=tkk1&file=from&op=tkk1_read"> ตรวจสอบทะเบียนเสนอ</A>
<?php  }?>
<?php 
					 if(($arr['user']['work']==2)AND($arr['user']['status']==1)){ 	  
?>
<HR color='blue'>
&nbsp;&nbsp;&nbsp;<img src="images/arrow2.gif"> <A HREF="?name=tkk1&file=indexod1&op=tkk1_read"> ตรวจสอบทะเบียนเสนอ</A>
<?php  }}?>
</td>
</tr>
</table>
<HR color='blue' >
<?php 
//จบสารรอดำเนินการ  
?>
<?php 
//แสดงสมาชิก
?>

<div align="center"><font face="'thaisans_neuelight'" size=5px>ยินดีต้อนรับ</font> <br>
<?php
$__sb_uid  = intval($arr['user']['id'] ?? 0);
$__sb_pic  = !empty($arr['user']['pic']) ? ('usericon/' . basename((string)$arr['user']['pic']) . '.jpg') : '';
$__sb_fb   = $__sb_uid > 0 ? ('usericon/' . $__sb_uid . '.jpg') : '';
if ($__sb_pic !== '') clearstatcache(true, __DIR__ . '/' . $__sb_pic);
if ($__sb_fb !== '') clearstatcache(true, __DIR__ . '/' . $__sb_fb);
if ($__sb_pic !== '' && is_file(__DIR__ . '/' . $__sb_pic)) {
	$__sb_src = $__sb_pic . '?v=' . @filemtime(__DIR__ . '/' . $__sb_pic);
} elseif ($__sb_fb !== '' && is_file(__DIR__ . '/' . $__sb_fb)) {
	$__sb_src = $__sb_fb . '?v=' . @filemtime(__DIR__ . '/' . $__sb_fb);
} else {
	$__sb_src = 'usericon/user.jpg';
}
?>
<?php if(($arr['user']['status']==4) OR ($arr['user']['status']==5)){ ?>
<img src="<?=mo_e($__sb_src);?>" alt="ภาพสมาชิก" border="0" WIDTH="100" HEIGHT="120" style="object-fit:cover;border-radius:6px;">
<BR>
<b><FONT COLOR=BLUE><?=mo_e($arr['user']['category_name'] ?? '');?><BR><?=mo_e($arr['user']['school'] ?? '');?></FONT></b></div></font>
<a href="?name=user&amp;file=user&amp;op=minepass_edit&showedit=<?=$__sb_uid;?>"><font face="'thaisans_neuelight'" size=5px><b> แก้ไขข้อมูลส่วนตัว </b><font></a>
<?php } ?>
<?php if($arr['user']['status']==1){ ?>
<img src="<?=mo_e($__sb_src);?>" alt="ภาพสมาชิก" border="0" WIDTH="100" HEIGHT="120" style="object-fit:cover;border-radius:6px;">
<BR>
<b><FONT COLOR=BLUE><?=mo_e($arr['user']['category_name'] ?? '');?><BR><?=mo_e($arr['user']['posit'] ?? '');?></FONT></b></div></font>
<a href="?name=user&amp;file=userarea&amp;op=minepass_edit&id=<?=$__sb_uid;?>"><font face="'thaisans_neuelight'" size=5px><b> แก้ไขข้อมูลส่วนตัว </b><font></a>
<?php } ?>
 <br> <br>
<div class="d-grid px-2 mt-2">
	<a href="index.php?name=user&amp;file=logout" class="btn btn-outline-danger btn-sm fw-semibold w-100">🚪 ออกจากระบบ</a>
</div>			
			
	</td>
			</tr>
			</table>

<?php 
}
?>
			</table>

<?php 
//จบสมาชิก  
?>
</details>
</TD>
<?php 
//เริ่มเมนูกลาง
$__mo_hide_right_col = (!empty($_SESSION['user_user']) && !empty($arr['user']) && intval($arr['user']['status'] ?? 0) === 1 && mo_get_user_tier($arr['user']) === 'general_staff')
	|| (!empty($_SESSION['user_user']) && !empty($arr['user']) && intval($arr['user']['status'] ?? 0) === 4 && in_array((string)($arr['user']['working'] ?? ''), array('12', '15'), true))
	|| (!empty($_SESSION['usersch_user']) && !empty($arr['usersch']) && (string)($arr['usersch']['level'] ?? '') === '3');
?>
<TD width="<?=$__mo_hide_right_col ? '85%' : '70%';?>" class="mo-col mo-col-main"<?=$__mo_hide_right_col ? ' style="padding-right:0;"' : '';?> align=center  vAlign=top>
	<?php 
	//แสดงเมนูเข้าระบบ
	?>
<table align=center width="100%"  align=center valign="top" border="0" cellpadding="0" cellspacing="0">
<tr>
<td width="100%"  background="images/003.png" valign="top" border="0" valign=top>	
<?php 
		 if ($_SESSION['user_user']=="" and $_SESSION['usersch_user']=="") { 
?>
<table width="100%"  align="center" border="0"  cellpadding="0" cellspacing="0">
			<tr >
			<td colspan="3" vAlign="top" >
			<BR>
<?php
$mo_login_opts = array(
	'action'     => '?name=user&amp;file=login',
	'form_name'  => 'checkform1',
	'onsubmit'   => 'return check_from_login();',
	'title'      => 'เข้าสู่ระบบสารบรรณอิเล็กทรอนิกส์',
	'subtitle'   => 'สำหรับบุคลากรสำนักงาน โรงเรียน และผู้ดูแลระบบ',
	'show_links' => true,
	'telegram'   => 'home',
	'standalone' => false,
	'id_prefix'  => 'mo-home-login',
);
include("includes/layout/login_card.php");
?>

		</td>
</tr>
</table>

	
<?php 
//จบหน้ากลางไม่เข้าระบบ=========================================================
?>
<?php  } ?>
<?php 
//แสดงกลางรายการของโรงเรียน======================================= 
?>
<?php 
		 if ($_SESSION['usersch_user']!="") { 
	//	CheckUser($_SESSION['user_user']);
		$arr['usersch'] = mo_current_school_user($_SESSION['usersch_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		//echo "  level = ".$arr[user][level];
?>

<?php
$__sch_id = intval($arr['usersch']['id'] ?? 0);
$__sch_saraban_open = mo_is_saraban_open();
$__sch_tiles = array();
if ($__sch_saraban_open) {
	$__sch_tiles[] = array('href' => '?name=tkk2&amp;file=addarea&amp;op=tkk2_add', 'icon' => 'send', 'label' => 'ส่งหนังสือถึงเขตฯ', 'color' => '#dc2626');
}
$__sch_tiles[] = array('href' => '?name=tkk2&amp;file=tabainsongarea&amp;category=' . $__sch_id, 'icon' => 'journal-text', 'label' => 'ทะเบียนส่งหนังสือถึงเขต', 'color' => '#0284c7');
$__sch_tiles[] = array('href' => '?name=tkk4&amp;file=rub&amp;category=' . $__sch_id, 'icon' => 'journal-text', 'label' => 'ทะเบียนรับหนังสือจากเขต', 'color' => '#16a34a');
if ($__sch_saraban_open) {
	$__sch_tiles[] = array('href' => '?name=tkk7&amp;file=addschoolska&amp;op=tkk7_add', 'icon' => 'send', 'label' => 'ส่งหนังสือถึงโรงเรียน', 'color' => '#dc2626');
}
$__sch_tiles[] = array('href' => '?name=tkk7&amp;file=tabain&amp;category=' . $__sch_id, 'icon' => 'journal-text', 'label' => 'ทะเบียนส่งหนังสือถึงโรงเรียน', 'color' => '#0284c7');
$__sch_tiles[] = array('href' => '?name=tkk7&amp;file=rub7&amp;category=' . $__sch_id, 'icon' => 'journal-text', 'label' => 'ทะเบียนรับหนังสือจากโรงเรียน', 'color' => '#16a34a');
$__sch_tiles[] = array('href' => '?name=supper&amp;file=tabainsupperschool&amp;category=' . $__sch_id, 'icon' => 'mortarboard', 'label' => 'สมุดนิเทศโรงเรียน', 'color' => '#d97706');
$__sch_tiles[] = array('href' => '?name=user&amp;file=user_area', 'icon' => 'people', 'label' => 'เบอร์โทรบุคลากรสำนักงาน', 'color' => '#2563eb');
?>
<div class="px-2 px-md-3 py-2">
	<div class="d-flex align-items-center gap-2 pb-2 mb-3 border-bottom">
		<span class="text-primary d-inline-flex align-items-center"><?=mo_bi('journal-text', 24);?></span>
		<h2 class="h5 fw-bold text-primary mb-0">ระบบสารบรรณอิเล็กทรอนิกส์</h2>
	</div>
	<?php if (!$__sch_saraban_open) { ?>
		<div class="alert alert-warning py-2 px-3 small fw-semibold text-center mb-3">
			ระบบปิดการบันทึกข้อมูลแล้ว (เปิดให้ดูข้อมูลและรายงานอย่างเดียว)
		</div>
	<?php } ?>
	<div class="mo-tiles">
		<?php foreach ($__sch_tiles as $__st) { ?>
			<a href="<?=$__st['href'];?>" class="mo-tile text-decoration-none">
				<span class="mb-1" style="color:<?=$__st['color'];?> !important;"><?=mo_bi($__st['icon'], 28);?></span>
				<span class="mo-tile__label"><?=mo_e($__st['label']);?></span>
			</a>
		<?php } ?>
	</div>
</div>

<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE username='".mysql_real_escape_string($_SESSION['usersch_user'])."' LIMIT 1");
$__sch_info = $db->fetch($res['usersch']);
$__dir_rows = array();
if ($__sch_info && !empty($__sch_info['id'])) {
	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE sangkad='".intval($__sch_info['id'])."' AND status='4'");
	while ($__dr = $db->fetch($res['user'])) {
		$__dir_rows[] = $__dr;
	}
}
if (empty($__dir_rows) && $__sch_info) {
	$__dir_rows[] = array();
}
foreach ($__dir_rows as $__dir) {
	$__sch_name = trim((string)($__sch_info['name'] ?? ''));
	$__sch_addr = trim((string)($__sch_info['address2'] ?? ''));
	$__sch_tel  = trim((string)($__sch_info['email'] ?? ''));
	$__sch_web  = trim((string)($__sch_info['website'] ?? ''));
	$__dir_pos  = trim((string)($__dir['posit'] ?? ''));
	$__dir_name = trim((string)($__dir['category_name'] ?? ''));
	$__dir_tel  = trim((string)($__dir['tel'] ?? ''));
	$__dir_uid  = intval($__dir['id'] ?? 0);
	$__pic_raw  = basename(trim((string)($__dir['pic'] ?? '')));
	$__pic_cand = $__pic_raw !== '' ? ('usericon/' . $__pic_raw . '.jpg') : '';
	$__pic_fb   = $__dir_uid > 0 ? ('usericon/' . $__dir_uid . '.jpg') : '';
	if ($__pic_cand !== '') clearstatcache(true, __DIR__ . '/' . $__pic_cand);
	if ($__pic_fb !== '') clearstatcache(true, __DIR__ . '/' . $__pic_fb);
	if ($__pic_cand !== '' && is_file(__DIR__ . '/' . $__pic_cand)) {
		$__pic_rel = $__pic_cand . '?v=' . @filemtime(__DIR__ . '/' . $__pic_cand);
	} elseif ($__pic_fb !== '' && is_file(__DIR__ . '/' . $__pic_fb)) {
		$__pic_rel = $__pic_fb . '?v=' . @filemtime(__DIR__ . '/' . $__pic_fb);
	} else {
		$__pic_rel = 'usericon/user.jpg';
	}
	$__web_href = '';
	if ($__sch_web !== '' && $__sch_web !== '-') {
		$__web_href = preg_match('#^https?://#i', $__sch_web) ? $__sch_web : ('http://' . $__sch_web);
	}
?>
<div class="card border-0 shadow-sm mt-3" style="border-radius:14px;border-left:4px solid #198754 !important;background:linear-gradient(135deg,#ffffff 0%,#f4fbf7 100%);">
	<div class="card-body p-3 p-md-4">
		<div class="d-flex flex-column flex-sm-row align-items-center align-items-sm-start gap-3 gap-md-4">
			<div class="flex-shrink-0 text-center">
				<img src="<?=mo_e($__pic_rel);?>" onerror="this.onerror=null;this.src='usericon/user.jpg';" alt="ภาพผู้บริหาร" style="width:112px;height:134px;object-fit:cover;border-radius:10px;border:2px solid #d1e7dd;background:#f8fafc;">
			</div>
			<div class="flex-grow-1 text-center text-sm-start w-100">
				<h5 class="fw-bold text-success mb-1">🏫 <?=mo_e($__sch_name);?></h5>
				<?php if ($__dir_pos !== '' || $__dir_name !== '') { ?>
				<div class="fw-semibold text-dark mb-2">
					<span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 me-1"><?=mo_e($__dir_pos !== '' ? $__dir_pos : 'ผู้อำนวยการ');?></span>
					<span><?=mo_e($__dir_name);?></span>
				</div>
				<?php } ?>
				<?php if ($__sch_addr !== '') { ?>
				<div class="small text-secondary mb-2">
					<span class="fw-semibold text-dark">📍 ที่ตั้ง:</span> <?=mo_e($__sch_addr);?>
				</div>
				<?php } ?>
				<div class="d-flex flex-wrap justify-content-center justify-content-sm-start gap-2 small">
					<?php if ($__sch_tel !== '') { ?>
					<a href="tel:<?=mo_e(preg_replace('/[^0-9+]/', '', $__sch_tel));?>" class="badge rounded-pill text-bg-light border text-dark text-decoration-none py-2 px-3 fw-normal">
						📞 เบอร์โทรโรงเรียน: <strong class="text-dark"><?=mo_e($__sch_tel);?></strong>
					</a>
					<?php } ?>
					<?php if ($__dir_tel !== '') { ?>
					<a href="tel:<?=mo_e(preg_replace('/[^0-9+]/', '', $__dir_tel));?>" class="badge rounded-pill text-bg-light border text-dark text-decoration-none py-2 px-3 fw-normal">
						📱 เบอร์โทรผู้บริหาร: <strong class="text-dark"><?=mo_e($__dir_tel);?></strong>
					</a>
					<?php } ?>
					<?php if ($__web_href !== '') { ?>
					<a href="<?=mo_e($__web_href);?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-success btn-sm rounded-pill px-3 py-1">
						🌐 เว็บไซต์โรงเรียน
					</a>
					<?php } ?>
				</div>
			</div>
		</div>
	</div>
</div>
<?php } ?>
<?php 
//จบ=============================================================
?>
<?php  } ?>	
<?php 
//จบกลางรายการของโรงเรียน ============================================
?>
<?php 
//แสดงรายการหน้ากลางเขต  ===============================================
?>
	<?php 
		 if ($_SESSION['user_user']!="") { 
	//	CheckUser($_SESSION['user_user']);
		$arr['user'] = mo_current_staff_user($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		//echo "  level = ".$arr[user][level];
?>


<?php 
if  ($arr['user']['level']=='3'){  // บุคลากรโรงเรียน============================================ 
?>
<?php 
if  (($arr['user']['working']=='12')AND($arr['user']['status']=='4')OR($arr['user']['working']=='15')AND($arr['user']['status']=='4')){  // เมนู ผอ.โรงเรียน=====================
	$__od_uid     = intval($arr['user']['id'] ?? 0);
	$__od_sangkad = intval($arr['user']['sangkad'] ?? 0);
	$__od_open    = mo_is_saraban_open();

	$__od_row1 = array();
	if ($__od_open) {
		$__od_row1[] = array('href' => '?name=tkk2&amp;file=addarea&amp;op=tkk2_add',            'icon' => 'send',         'label' => 'ส่งหนังสือถึงเขตฯ',            'color' => '#dc2626');
	}
	$__od_row1[] = array('href' => '?name=tkk2&amp;file=tabainsongschool&amp;category=' . $__od_sangkad,   'icon' => 'journal-text', 'label' => 'ทะเบียนส่งหนังสือถึงเขต',      'color' => '#0284c7');
	$__od_row1[] = array('href' => '?name=tkk4&amp;file=rubod&amp;category=' . $__od_sangkad,              'icon' => 'journal-text', 'label' => 'ทะเบียนรับหนังสือจากเขต',      'color' => '#16a34a');
	if ($__od_open) {
		$__od_row1[] = array('href' => '?name=tkk7&amp;file=addschoolska&amp;op=tkk7_add',       'icon' => 'send',         'label' => 'ส่งหนังสือถึงโรงเรียน',        'color' => '#dc2626');
	}
	$__od_row1[] = array('href' => '?name=tkk7&amp;file=tabainod&amp;category=' . $__od_sangkad,           'icon' => 'journal-text', 'label' => 'ทะเบียนส่งหนังสือถึงโรงเรียน', 'color' => '#0284c7');
	$__od_row1[] = array('href' => '?name=tkk7&amp;file=rubod&amp;category=' . $__od_sangkad,              'icon' => 'journal-text', 'label' => 'ทะเบียนรับหนังสือจากโรงเรียน', 'color' => '#16a34a');
	$__od_row1[] = array('href' => '?name=supper&amp;file=tabainsupperschool&amp;category=' . $__od_sangkad,'icon' => 'mortarboard', 'label' => 'สมุดนิเทศโรงเรียน',            'color' => '#d97706');
	$__od_row1[] = array('href' => '?name=user&amp;file=user_area',                                        'icon' => 'people',       'label' => 'เบอร์โทรบุคลากรสำนักงาน',     'color' => '#2563eb');

	$__od_row2 = array();
	if ($__od_open) {
		$__od_row2[] = array('href' => '?name=tkk6&amp;file=from&amp;op=tkk6_add',              'icon' => 'calendar-event', 'label' => 'เขียนขออนุญาตลา',         'color' => '#2563eb');
	}
	$__od_row2[] = array('href' => '?name=tkk6&amp;file=myla2&amp;category=' . $__od_uid,       'icon' => 'calendar-check', 'label' => 'ทะเบียนสถิติการลา',       'color' => '#16a34a');
	if ($__od_open) {
		$__od_row2[] = array('href' => '?name=approval&amp;file=addkru&amp;op=approval_add',    'icon' => 'briefcase',      'label' => 'เขียนขออนุมัติไปราชการ', 'color' => '#2563eb');
	}
	$__od_row2[] = array('href' => '?name=approval&amp;file=reportyear&amp;sangkad=' . $__od_sangkad, 'icon' => 'geo-alt',  'label' => 'ทะเบียนสถิติไปราชการ',    'color' => '#0284c7');
?>
<div class="px-2 px-md-3 py-2">
	<div class="d-flex align-items-center gap-2 pb-2 mb-3 border-bottom">
		<img src="images/textedit.gif" alt="" style="height:22px;width:auto;">
		<h2 class="h5 fw-bold text-primary mb-0">ระบบสารบรรณอิเล็กทรอนิกส์</h2>
	</div>
	<?php if (!$__od_open) { ?>
		<div class="alert alert-warning py-2 px-3 small fw-semibold text-center mb-3">
			ระบบปิดการบันทึกข้อมูลแล้ว (เปิดให้ดูข้อมูลและรายงานอย่างเดียว)
		</div>
	<?php } ?>
	<div class="mo-tiles mb-3">
		<?php foreach ($__od_row1 as $__ot) { ?>
			<a href="<?=$__ot['href'];?>" class="mo-tile text-decoration-none">
				<span class="mb-1" style="color:<?=$__ot['color'];?> !important;"><?=mo_bi($__ot['icon'], 28);?></span>
				<span class="mo-tile__label"><?=mo_e($__ot['label']);?></span>
			</a>
		<?php } ?>
	</div>
	<div class="mo-tiles">
		<?php foreach ($__od_row2 as $__ot) { ?>
			<a href="<?=$__ot['href'];?>" class="mo-tile text-decoration-none">
				<span class="mb-1" style="color:<?=$__ot['color'];?> !important;"><?=mo_bi($__ot['icon'], 28);?></span>
				<span class="mo-tile__label"><?=mo_e($__ot['label']);?></span>
			</a>
		<?php } ?>
	</div>
</div>
<?php  } ?>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE id='".intval($arr['user']['sangkad'])."' AND status='1'");
while ($arr['usersch'] = $db->fetch($res['usersch'])) {
	$__sch_id   = intval($arr['usersch']['id'] ?? 0);
	$__sch_name = trim((string)($arr['usersch']['name'] ?? ''));
	$__sch_addr = trim((string)($arr['usersch']['address2'] ?? ''));
	$__sch_tel  = trim((string)($arr['usersch']['email'] ?? ''));
	$__sch_web  = trim((string)($arr['usersch']['website'] ?? ''));
	$__dir_pos  = trim((string)($arr['user']['posit'] ?? ''));
	$__dir_name = trim((string)($arr['user']['category_name'] ?? ''));
	$__dir_tel  = trim((string)($arr['user']['tel'] ?? ''));
	$__sch_logo = basename(trim((string)($arr['usersch']['logo'] ?? '')));
	if ($__sch_logo !== '' && is_file(__DIR__ . '/images/school_logo/' . $__sch_logo)) {
		$__sch_img_rel = 'images/school_logo/' . $__sch_logo;
		$__sch_img_fit = 'contain';
	} elseif ($__sch_id > 0 && is_file(__DIR__ . '/userschicon/' . $__sch_id . '.jpg')) {
		$__sch_img_rel = 'userschicon/' . $__sch_id . '.jpg';
		$__sch_img_fit = 'cover';
	} else {
		$__sch_img_rel = 'usericon/user.jpg';
		$__sch_img_fit = 'cover';
	}
	$__web_href = '';
	if ($__sch_web !== '' && $__sch_web !== '-') {
		$__web_href = preg_match('#^https?://#i', $__sch_web) ? $__sch_web : ('http://' . $__sch_web);
	}
?>
<div class="card border-0 shadow-sm mt-3" style="border-radius:14px;border-left:4px solid #198754 !important;background:linear-gradient(135deg,#ffffff 0%,#f4fbf7 100%);">
	<div class="card-body p-3 p-md-4">
		<div class="d-flex flex-column flex-sm-row align-items-center align-items-sm-start gap-3 gap-md-4">
			<div class="flex-shrink-0 text-center">
				<img src="<?=mo_e($__sch_img_rel);?>" onerror="this.onerror=null;this.src='usericon/user.jpg';" alt="รูปโรงเรียน" style="width:120px;height:120px;object-fit:<?=$__sch_img_fit;?>;padding:<?=$__sch_img_fit === 'contain' ? '6px' : '0';?>;border-radius:12px;border:2px solid #d1e7dd;background:#ffffff;">
			</div>
			<div class="flex-grow-1 text-center text-sm-start w-100">
				<h5 class="fw-bold text-success mb-1">🏫 <?=mo_e($__sch_name);?></h5>
				<?php if ($__dir_pos !== '' || $__dir_name !== '') { ?>
				<div class="fw-semibold text-dark mb-2">
					<span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 me-1"><?=mo_e($__dir_pos !== '' ? $__dir_pos : 'ผู้อำนวยการ');?></span>
					<span><?=mo_e($__dir_name);?></span>
				</div>
				<?php } ?>
				<?php if ($__sch_addr !== '') { ?>
				<div class="small text-secondary mb-2">
					<span class="fw-semibold text-dark">📍 ที่ตั้ง:</span> <?=mo_e($__sch_addr);?>
				</div>
				<?php } ?>
				<div class="d-flex flex-wrap justify-content-center justify-content-sm-start gap-2 small">
					<?php if ($__sch_tel !== '') { ?>
					<a href="tel:<?=mo_e(preg_replace('/[^0-9+]/', '', $__sch_tel));?>" class="badge rounded-pill text-bg-light border text-dark text-decoration-none py-2 px-3 fw-normal">
						📞 เบอร์โทรโรงเรียน: <strong class="text-dark"><?=mo_e($__sch_tel);?></strong>
					</a>
					<?php } ?>
					<?php if ($__dir_tel !== '') { ?>
					<a href="tel:<?=mo_e(preg_replace('/[^0-9+]/', '', $__dir_tel));?>" class="badge rounded-pill text-bg-light border text-dark text-decoration-none py-2 px-3 fw-normal">
						📱 เบอร์โทรผู้บริหาร: <strong class="text-dark"><?=mo_e($__dir_tel);?></strong>
					</a>
					<?php } ?>
					<?php if ($__web_href !== '') { ?>
					<a href="<?=mo_e($__web_href);?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-success btn-sm rounded-pill px-3 py-1">
						🌐 เว็บไซต์โรงเรียน
					</a>
					<?php } ?>
				</div>
			</div>
		</div>
	</div>
</div>
<?php } ?>
<?php  } ?>
<?php 
//จบ====เข้าสู้จัดการผู้ใช้เขต========================================================================
?>

<?php
if (!function_exists('mo_render_saraban_tiles')) {
	function mo_render_saraban_tiles($user, $tier_override = '', $md_cols = 5) {
		$all_tiles = array(
			array('key' => 'tile_tkk1',      'group' => 'tkk1',      'href' => '?name=tkk1&amp;file=add&amp;op=tkk1_add',           'label' => 'เขียนบันทึกเสนอ',              'svg' => '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="M13 7l4 4"/>'),
			array('key' => 'tile_tkk2_in',   'group' => 'tkk2',      'href' => '?name=tkk2&amp;file=addgroup&amp;op=tkk2_add',      'label' => 'ลงทะเบียนรับ<br>หนังสือนอกระบบ', 'svg' => '<path d="M4 13V5a2 2 0 012-2h12a2 2 0 012 2v8"/><path d="M3 13h5l2 3h4l2-3h5v6a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><path d="M12 6v6m0 0l-2.5-2.5M12 12l2.5-2.5"/>'),
			array('key' => 'tile_tkk4',      'group' => 'tkk4',      'href' => '?name=tkk4&amp;file=addtabain&amp;op=tkk4_add',     'label' => 'ออกเลขส่ง<br>หนังสือภายนอก',    'svg' => '<path d="M9 4L7 20M17 4l-2 16M4 9h16M3 15h16"/>'),
			array('key' => 'tile_tkk3',      'group' => 'tkk3',      'href' => '?name=tkk3&amp;file=addbook&amp;op=tkk3_add',       'label' => 'ส่งหนังสือเวียนภายใน',          'svg' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>'),
			array('key' => 'tile_kamsang',   'group' => 'kamsang',   'href' => '?name=kamsang&amp;file=addtabain&amp;op=kamsang_add', 'label' => 'ออกเลขคำสั่ง',                 'svg' => '<path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5M9 12h7M9 16h5"/>'),
			array('key' => 'tile_publish',   'group' => 'publish',   'href' => '?name=publish&amp;file=add&amp;op=publish_add',     'label' => 'แนบไฟล์ประกาศ',                 'svg' => '<path d="M20 11l-8 8a5 5 0 01-7-7l8-8a3.5 3.5 0 015 5l-8 8a2 2 0 01-3-3l7-7"/>'),
			array('key' => 'tile_tkk9',      'group' => 'tkk9',      'href' => '?name=tkk9&amp;file=addbook&amp;op=tkk9_add',       'label' => 'ส่งเอกสารส่วนบุคคล',            'svg' => '<path d="M21 3L3 10.5l7 2.5 2.5 7z"/><path d="M10 13l11-10"/>'),
			array('key' => 'tile_number',    'group' => 'number',    'href' => '?name=number&amp;file=addtabain&amp;op=number_add', 'label' => 'ออกเลขเกียรติบัตร',             'svg' => '<circle cx="12" cy="9" r="5"/><path d="M9 13l-2 8 5-3 5 3-2-8"/>'),
			array('key' => 'tile_numbook',   'group' => 'numbook',   'href' => '?name=numbook&amp;file=addtabain&amp;op=numbook_add', 'label' => 'ออกเลขลำดับเอกสาร',           'svg' => '<path d="M9 4L7 20M17 4l-2 16M4 9h16M3 15h16"/>'),
			array('key' => 'tile_calendar',  'group' => 'calendar',  'href' => '?name=calendar',                                    'label' => 'จองห้องประชุม',                 'svg' => '<circle cx="9" cy="8" r="3"/><circle cx="17" cy="9" r="2.5"/><path d="M3 20c0-3.5 2.7-6 6-6s6 2.5 6 6M15 14.5c3 0 6 2 6 5.5"/>'),
			array('key' => 'tile_supper',    'group' => 'supper',    'href' => '?name=supper&amp;file=add&amp;op=supper_add',       'label' => 'บันทึกการนิเทศ',                'svg' => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V3h6v1M9 11l2 2 4-4M9 17h6"/>'),
			array('key' => 'tile_car',       'group' => 'car',       'href' => '?name=car',                                         'label' => 'บันทึกจองรถยนต์',               'svg' => '<path d="M5 16V11l2-5h10l2 5v5"/><path d="M3 16h18v3H3z"/><circle cx="7.5" cy="13" r=".8"/><circle cx="16.5" cy="13" r=".8"/>'),
			array('key' => 'tile_calendars', 'group' => 'calendars', 'href' => '?name=calendars',                                   'label' => 'บันทึกปฏิทินผู้บริหาร',         'svg' => '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M9 3v4M15 3v4M8 14h3M8 17h6"/>'),
			array('key' => 'tile_approval',  'group' => 'approval',  'href' => '?name=approval&amp;file=add&amp;op=approval_add',   'label' => 'เขียนขอไปราชการ',               'svg' => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5h6v2M3 12h18"/>'),
			array('key' => 'tile_tkk6',      'group' => 'tkk6',      'href' => '?name=tkk6&amp;file=from&amp;op=tkk6_add',          'label' => 'ระบบขออนุญาตลา',                'svg' => '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M9 3v4M15 3v4M9.5 13.5l5 4M14.5 13.5l-5 4"/>'),
		);
		$visible = array();
		$perm_subject = ($tier_override !== '') ? $tier_override : $user;
		foreach ($all_tiles as $t) {
			$can_show = mo_role_can($perm_subject, $t['key']);
			if (!$can_show && $tier_override === '' && $t['key'] === 'tile_tkk2_in' && is_array($user)) {
				$can_show = ((string)($user['saraban'] ?? '') === '8'
					|| (string)($user['turakan'] ?? '') === '7'
					|| (string)($user['work'] ?? '') === '8'
					|| (string)($user['work'] ?? '') === '7');
			}
			if ($can_show) $visible[] = $t;
		}
		if (empty($visible)) return;
		echo '<form method="get" action="index.php" class="my-2">';
		echo '<input type="hidden" name="name" value="search"><input type="hidden" name="file" value="unified">';
		echo '<div class="input-group input-group-sm shadow-sm">';
		echo '<span class="input-group-text bg-white border-end-0 text-primary"><svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001q.044.06.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1 1 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0"/></svg></span>';
		echo '<input type="text" name="q" class="form-control border-start-0" placeholder="ค้นหาเอกสารด่วนทุกหมวดหมู่ (เลขที่ / เรื่อง / ชื่อผู้เสนอ)...">';
		echo '<button type="submit" class="btn btn-primary fw-semibold px-3">ค้นหา</button>';
		echo '</div></form>';
		$cols_md = ($md_cols === 4) ? 'row-cols-md-4' : 'row-cols-md-5';
		echo '<div class="row row-cols-2 row-cols-sm-3 ' . $cols_md . ' g-3 my-2 text-center">';
		foreach ($visible as $t) {
			$__tc = function_exists('mo_module_color') ? mo_module_color($t['group'] ?? '') : '';
			$__ts = $__tc !== '' ? ' style="color:' . $__tc . ' !important;"' : '';
			echo '<div class="col"><a class="mo-tile h-100" href="' . $t['href'] . '">';
			echo '<svg class="mo-icon mo-tile__icon" viewBox="0 0 24 24" aria-hidden="true"' . $__ts . '>' . $t['svg'] . '</svg>';
			echo '<span class="mo-tile__label">' . $t['label'] . '</span>';
			echo '</a></div>';
		}
		echo '</div>';
	}
}
?>
<?php 
$__mo_home_mode = function_exists('mo_user_effective_home_mode') ? mo_user_effective_home_mode($arr['user']) : ((($arr['user']['work']=='2') AND ($arr['user']['status']==1)) ? 'exec' : 'staff');
if ($__mo_home_mode === 'exec') {  // หน้าแสดงผลผู้บริหาร (ผอ.เขต / รอง ผอ.เขต ที่เลือกโหมดผู้บริหาร) ============================================ 
?>
&nbsp;&nbsp;<img src="images/textedit.gif">&nbsp;<font face="'thaisans_neuelight'"color="blue"size=5px>ระบบงานสารบรรณอิเล็กทรอนิกส์</FONT>
<?php if (mo_is_saraban_open()) { mo_render_saraban_tiles($arr['user'], 'director', 5); } else { ?>
<div style="margin:8px 12px 14px; padding:10px 14px; background:#fff8e1; border:1px solid #ffe082; border-radius:6px; color:#b71c1c; font-size:15px; font-weight:bold; text-align:center;">ระบบปิดการบันทึกข้อมูลแล้ว (เปิดให้ดูข้อมูลและรายงานอย่างเดียว)</div>
<?php } ?>
<?php 
$arr['user'] = mo_current_staff_user($_SESSION['user_user']);
if(!$_GET['month']) $_GET['month'] = date("m");
if(!$_GET['year']) $_GET['year'] = date("Y");
?>
<!-- กรอบที่ 1: Google Calendar ผู้อำนวยการ -->
<?php
require_once("includes/google_calendar.in.php");
$__dir_gcals = mo_gcal_get_executives('director');
if (!empty($__dir_gcals)):
	$__dir_yr = intval(date('Y'));
	$__dir_mo = intval(date('n'));
	$__dir_months = array(1=>'มกราคม',2=>'กุมภาพันธ์',3=>'มีนาคม',4=>'เมษายน',5=>'พฤษภาคม',6=>'มิถุนายน',7=>'กรกฎาคม',8=>'สิงหาคม',9=>'กันยายน',10=>'ตุลาคม',11=>'พฤศจิกายน',12=>'ธันวาคม');
	$__dir_mlbl = $__dir_months[$__dir_mo] . ' ' . ($__dir_yr + 543);
	$__dir_refresh = !empty($_GET['refresh_gcal']);
	foreach ($__dir_gcals as $__dg):
		$__dg_events = mo_gcal_get_month_events($__dg['embed_url'], $__dir_yr, $__dir_mo, $__dir_refresh);
?>
<div class="card shadow-sm border mb-3 text-start">
	<div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 px-3">
		<h3 class="h6 fw-bold mb-0 text-primary">📅 <?=mo_e($__dg['title']);?></h3>
		<div class="d-flex flex-wrap gap-1">
			<a class="btn btn-outline-secondary btn-sm" href="index.php?refresh_gcal=1">🔄 รีเฟรช</a>
			<a class="btn btn-outline-primary btn-sm" href="?name=calendars">ปฏิทินผู้บริหารทั้งหมด</a>
		</div>
	</div>
	<div class="card-body p-2 p-md-3">
		<div class="border rounded overflow-hidden bg-white mb-3">
			<iframe src="<?=mo_e($__dg['embed_url']);?>" style="border:0;width:100%;height:<?=intval($__dg['height']);?>px;display:block;" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="<?=mo_e($__dg['title']);?>"></iframe>
		</div>
		<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
			<div class="fw-bold small" style="color:#990099;">🗓️ กิจกรรมประจำเดือน<?=mo_e($__dir_mlbl);?></div>
			<span class="badge rounded-pill text-bg-light border text-secondary"><?=number_format(count($__dg_events));?> รายการ</span>
		</div>
		<div class="table-responsive">
			<table class="table table-bordered table-hover table-sm align-middle mb-0 small">
				<thead class="table-info text-center">
					<tr>
						<th style="width:46px;">ที่</th>
						<th style="width:135px;">วัน เดือน ปี</th>
						<th style="width:115px;">เวลา</th>
						<th>กิจกรรม</th>
						<th style="width:22%;">สถานที่</th>
					</tr>
				</thead>
				<tbody>
					<?php if (empty($__dg_events)): ?>
						<tr>
							<td colspan="5" class="text-center text-muted py-3">ไม่มีกิจกรรมในเดือนนี้</td>
						</tr>
					<?php else: ?>
						<?php foreach ($__dg_events as $__idx => $__ev): ?>
							<tr>
								<td class="text-center text-muted fw-semibold"><?=$__idx + 1;?></td>
								<td class="text-center text-nowrap"><?=mo_e($__ev['date_label']);?></td>
								<td class="text-center text-nowrap"><?=mo_e($__ev['time_label']);?></td>
								<td>
									<div class="fw-semibold text-primary">📌 <?=mo_e($__ev['summary']);?></div>
								</td>
								<td><?=$__ev['location'] !== '' ? mo_e($__ev['location']) : '<span class="text-muted">-</span>';?></td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>
<?php
	endforeach;
endif;
?>

<?php
if (!function_exists('mo_render_office_reports_fold')) {
	function mo_render_office_reports_fold() {
		$row1 = array(
			array('?name=user&amp;file=userapproval',                                 'การมาปฏิบัติราชการวันนี้',      false),
			array('?name=search',                                                     'สืบค้นเอกสารข้ามปี',           false),
			array('?name=car&amp;file=office_report',                                 'รายการขอใช้รถยนต์',            false),
		);
		$items = array(
			array('?name=tkk1&amp;file=tabainban&amp;op=tkk1_read',                   'ทะเบียนบันทึกข้อความ',          false),
			array('?name=tkk2&amp;file=tabainrub',                                    'ทะเบียนรับหนังสือราชการ',       false),
			array('?name=tkk4&amp;file=tabainsent&amp;op=read',                       'ทะเบียนส่งหนังสือราชการ',       false),
			array('?name=tkk3&amp;file=tabainbook&amp;op=tkk3_read',                  'ทะเบียนหนังสือภายใน',           false),
			array('?name=kamsang&amp;file=tabainkamsang&amp;op=kamsang_read',         'ทะเบียนคำสั่ง',                false),
			array('?name=approval&amp;file=tabainratchakan&amp;op=approval_read',     'ทะเบียนไปราชการสำนักงาน',       false),
			array('?name=approval&amp;file=tabainratschool&amp;op=approval_read',     'ทะเบียนไปราชการของโรงเรียน',    false),
			array('?name=numbook',                                                    'ทะเบียนลำดับเอกสาร',           false),
			array('?name=number',                                                     'ทะเบียนเลขเกียรติบัตร',         false),
			array('?name=publish&amp;file=tabainpublish',                             'ทะเบียนประกาศ',               false),
			array('?name=supper&amp;file=tabainsupper',                               'ทะเบียนรายงานการนิเทศ',        false),
			array('?name=calendar',                                                   'ทะเบียนจองห้องประชุม',          false),
			array('?name=user&amp;file=user_area',                                    'โทรศัพท์บุคลากรสำนักงาน',       false),
			array('?name=user&amp;file=user_od_school',                               'โทรศัพท์ผู้บริหารโรงเรียน',     false),
		);
		echo '<details class="mo-report-fold" open>';
		echo '<summary class="mo-report-fold__head">รายงานระดับสำนักงาน</summary>';
		echo '<div class="mo-report-fold__body">';
		echo '<div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 g-2 mb-2">';
		foreach ($row1 as $it) {
			$tgt = $it[2] ? ' target="_blank"' : '';
			$acc = function_exists('mo_report_accent_style') ? mo_report_accent_style($it[0]) : '';
			echo '<div class="col"><a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold"' . $acc . ' href="' . $it[0] . '"' . $tgt . '>&raquo; ' . $it[1] . '</a></div>';
		}
		echo '</div><div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 g-2">';
		foreach ($items as $it) {
			$tgt = $it[2] ? ' target="_blank"' : '';
			$acc = function_exists('mo_report_accent_style') ? mo_report_accent_style($it[0]) : '';
			echo '<div class="col"><a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold"' . $acc . ' href="' . $it[0] . '"' . $tgt . '>&raquo; ' . $it[1] . '</a></div>';
		}
		echo '</div></div></details>';
	}
}
if (!function_exists('mo_render_inspection_reports_fold')) {
	function mo_render_inspection_reports_fold($user_row = null) {
		$items = array(
			array('?name=report&amp;file=report1',     'ผลการปฏิบัติงานของบุคลากร',            true),
			array('?name=tkk6&amp;file=userla',        'สถิติการลาของบุคลากรสำนักงาน',          false),
			array('?name=tkk6&amp;file=userschool',    'สถิติการลาของผู้อำนวยการสถานศึกษา',     false),
			array('?name=approval&amp;file=report',    'สถิติไปราชการของผู้อำนวยการสถานศึกษา',  false),
		);
		$is_exec = is_array($user_row)
			&& (int)($user_row['status'] ?? 0) === 1
			&& ((string)($user_row['work'] ?? '') === '2' || (string)($user_row['work'] ?? '') === '3' || (string)($user_row['odpr'] ?? '') === 'D2');
		echo '<details class="mo-report-fold" open>';
		echo '<summary class="mo-report-fold__head">รายงานการตรวจราชการ</summary>';
		echo '<div class="mo-report-fold__body"><div class="row row-cols-1 row-cols-sm-2 g-2">';
		foreach ($items as $it) {
			$tgt = $it[2] ? ' target="_blank"' : '';
			$acc = function_exists('mo_report_accent_style') ? mo_report_accent_style($it[0]) : '';
			echo '<div class="col"><a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold"' . $acc . ' href="' . $it[0] . '"' . $tgt . '>&raquo; ' . $it[1] . '</a></div>';
		}
		echo '</div>';
		if ($is_exec) {
			echo '<div class="mt-2 pt-2 border-top d-flex flex-wrap align-items-center justify-content-between gap-2">';
			echo '<span class="small text-muted">จัดการผู้ช่วยส่วนตัว (ทำเอกสารแทน / ลงเวลาแทนเฉพาะบัญชีของท่าน)</span>';
			echo '<a href="?name=user&amp;file=my_secretary" class="btn btn-outline-primary btn-sm fw-semibold">&#9998; แต่งตั้งเลขานุการส่วนตัว</a>';
			echo '</div>';
		}
		echo '</div></details>';
	}
}
?>
<!-- กรอบที่ 2: รายงานการตรวจราชการ + รายงานระดับสำนักงาน (อ้างอิงตามตารางระดับสิทธิ์) -->
<?php if (mo_role_can($arr['user'], 'inspection_office')) mo_render_inspection_reports_fold($arr['user']); ?>
<?php if (mo_role_can($arr['user'], 'office_reports')) mo_render_office_reports_fold(); ?>
<?php 
//จบผู้อำนวยการเขต=====================================================================
?>
<?php  } ?>	
<?php 
$arr['user'] = mo_current_staff_user($_SESSION['user_user']);
$__mo_home_mode = function_exists('mo_user_effective_home_mode') ? mo_user_effective_home_mode($arr['user']) : ((($arr['user']['work']=='2') AND ($arr['user']['status']==1)) ? 'exec' : 'staff');
if ($__mo_home_mode === 'staff' && ((($arr['user']['level']=='5') || ($arr['user']['work']=='2') || ($arr['user']['work']=='3') || ($arr['user']['work']=='4')) && ($arr['user']['status']==1))) {  // หน้าแสดงผลเจ้าหน้าที่ / รองฯ / ผอ.กลุ่ม
?>
<?php
if (!function_exists('mo_render_person_reports_fold')) {
	function mo_render_person_reports_fold($user, $as_grid = false) {
		if (!mo_role_can($user, 'person_reports')) return;
		$puid = intval($user['id'] ?? 0);
		$sync_tiles = (mo_get_user_tier($user) === 'general_staff');
		$links = array();
		if (intval($user['level'] ?? 0) !== 3) {
			$links[] = array('?name=calendarswork&amp;file=myreport', 'สมุดลงเวลาของฉัน');
		}
		if (!$sync_tiles || mo_role_can($user, 'tile_tkk1')) {
			$links[] = array('?name=tkk1&amp;file=indexsent&amp;op=tkk1_read&amp;category=' . $puid, 'ทะเบียนบันทึกเสนอ');
		}
		$links[] = array('?name=tkk2&amp;file=indexperson&amp;op=tkk2_read&amp;category=' . $puid, 'ทะเบียนรับหนังสือราชการ');
		if (!$sync_tiles || mo_role_can($user, 'tile_tkk4')) {
			$links[] = array('?name=tkk4&amp;file=sentschool&amp;category=' . $puid, 'ทะเบียนส่งหนังสือราชการ');
		}
		if (!$sync_tiles || mo_role_can($user, 'tile_tkk3')) {
			$links[] = array('?name=tkk3&amp;file=bookperson&amp;category=' . $puid, 'ทะเบียนส่งหนังสือเวียนภายใน');
		}
		$links[] = array('?name=tkk3&amp;file=tabainperson&amp;op=tkk3_read&amp;category=' . $puid, 'ทะเบียนรับหนังสือเวียนภายใน');
		if (!$sync_tiles || mo_role_can($user, 'tile_tkk9')) {
			$links[] = array('?name=tkk9&amp;file=bookperson&amp;category=' . $puid, 'ทะเบียนส่งเอกสารส่วนบุคคล');
		}
		$links[] = array('?name=tkk9&amp;file=rad&amp;op=tkk9_read&amp;category=' . $puid, 'ทะเบียนรับเอกสารส่วนบุคคล');
		if (!$sync_tiles || mo_role_can($user, 'tile_approval')) {
			$links[] = array('?name=approval&amp;file=mytabain&amp;op=approval_read&amp;id=' . $puid, 'ทะเบียนขออนุญาตไปราชการ');
		}
		if (!$sync_tiles || mo_role_can($user, 'tile_supper')) {
			$links[] = array('?name=supper&amp;file=indexsent&amp;category=' . $puid, 'ทะเบียนรายงานการนิเทศ');
		}
		if (!$sync_tiles || mo_role_can($user, 'tile_kamsang')) {
			$links[] = array('?name=kamsang&amp;file=tabainuser&amp;op=kamsang_read&amp;category=' . $puid, 'ทะเบียนคำสั่ง');
		}
		if (!$sync_tiles || mo_role_can($user, 'tile_publish')) {
			$links[] = array('?name=publish&amp;category=' . $puid, 'ทะเบียนประกาศ');
		}
		if (!$sync_tiles || mo_role_can($user, 'tile_car')) {
			$links[] = array('?name=car&amp;file=indexsent&amp;op=car_read&amp;category=' . $puid, 'ทะเบียนจองรถยนต์');
		}
		if (!$sync_tiles || mo_role_can($user, 'tile_numbook')) {
			$links[] = array('?name=numbook&amp;scope=person', 'ทะเบียนลำดับเอกสาร');
		}
		if (!$sync_tiles || mo_role_can($user, 'tile_number')) {
			$links[] = array('?name=number&amp;scope=person', 'ทะเบียนเลขเกียรติบัตร');
		}
		if (!$sync_tiles || mo_role_can($user, 'tile_car')) {
			$links[] = array('?name=car&amp;file=mycar&amp;op=car_read&amp;cat=' . $puid, 'ทะเบียนการจองรถยนต์');
		}
		if ((string)($user['driver_mgr'] ?? '') === '20' || (string)($user['work'] ?? '') === '20') {
			$links[] = array('?name=car&amp;file=indexcar', 'ปฏิทินการใช้รถยนต์ส่วนกลาง');
		}
		if (!$sync_tiles || mo_role_can($user, 'tile_tkk6')) {
			$links[] = array('?name=tkk6&amp;file=indexsent&amp;op=tkk6_read&amp;cat=' . $puid, 'ทะเบียนตรวจสอบวันลา');
			$links[] = array('?name=tkknola&amp;file=indexsent&amp;op=tkknola_read&amp;cat=' . $puid, 'ทะเบียนยกเลิกวันลา');
			$links[] = array('?name=tkk6&amp;file=myla&amp;category=' . $puid, 'สถิติการลา');
		}
		if (mo_role_can($user, 'secret_person_reg') || (string)($user['lab'] ?? '') === '17' || (string)($user['work'] ?? '') === '17') {
			$links[] = array('?name=lab&amp;file=tabain&amp;scope=person', 'ทะเบียนรับหนังสือลับ');
			$links[] = array('?name=sent&amp;scope=person', 'ทะเบียนส่งหนังสือลับ');
			$links[] = array('?name=sang&amp;scope=person', 'ทะเบียนคำสั่งหนังสือลับ');
		}
		echo '<details class="mo-report-fold" open>';
		echo '<summary class="mo-report-fold__head">รายงานระดับบุคคล</summary>';
		echo '<div class="mo-report-fold__body">';
		if ($as_grid) {
			echo '<div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 g-2">';
			foreach ($links as $lk) {
				$acc = function_exists('mo_report_accent_style') ? mo_report_accent_style($lk[0]) : '';
				echo '<div class="col"><a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold"' . $acc . ' href="' . $lk[0] . '">&raquo; ' . $lk[1] . '</a></div>';
			}
			echo '</div>';
		} else {
			echo '<div class="d-flex flex-column gap-2">';
			foreach ($links as $lk) {
				$acc = function_exists('mo_report_accent_style') ? mo_report_accent_style($lk[0]) : '';
				echo '<a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold"' . $acc . ' href="' . $lk[0] . '">&raquo; ' . $lk[1] . '</a>';
			}
			echo '</div>';
		}
		echo '</div></details>';
	}
}
?>
&nbsp;&nbsp;<img src="images/textedit.gif">&nbsp;<font face="'thaisans_neuelight'" COLOR="blue"size=5px>ระบบสารบรรณอิเล็กทรอนิกส์</FONT>
<?php if (mo_is_saraban_open()) { mo_render_saraban_tiles($arr['user'], (function_exists('mo_user_is_exec_home_role') && mo_user_is_exec_home_role($arr['user'])) ? 'deputy' : ''); } else { ?>
<div style="margin:8px 12px 14px; padding:10px 14px; background:#fff8e1; border:1px solid #ffe082; border-radius:6px; color:#b71c1c; font-size:15px; font-weight:bold; text-align:center;">ระบบปิดการบันทึกข้อมูลแล้ว (เปิดให้ดูข้อมูลและรายงานอย่างเดียว)</div>
<?php } ?>
<?php
// Lv 5 (เจ้าหน้าที่ทั่วไป): ย้ายรายงานระดับบุคคลมาไว้ใต้ระบบสารบรรณอิเล็กทรอนิกส์แบบ Grid 3 คอลัมน์เหมือนรายงานระดับกลุ่ม
if (mo_get_user_tier($arr['user']) === 'general_staff') {
	mo_render_person_reports_fold($arr['user'], true);
}
?>
<?php 
$arr['user'] = mo_current_staff_user($_SESSION['user_user']);
if ($_SESSION['user_user']!="") {  // รายงานการตรวจราชการ + รายงานระดับกลุ่ม (ตามตารางระดับสิทธิ์)============================ 
	$__u_status_top = intval($arr['user']['status'] ?? 0);
	if ($__u_status_top === 1 && mo_role_can($arr['user'], 'inspection_office')) {
		if (!function_exists('mo_render_inspection_reports_fold')) {
			function mo_render_inspection_reports_fold() {
				$items = array(
					array('?name=report&amp;file=report1',     'ผลการปฏิบัติงานของบุคลากร',            true),
					array('?name=tkk6&amp;file=userla',        'สถิติการลาของบุคลากรสำนักงาน',          false),
					array('?name=tkk6&amp;file=userschool',    'สถิติการลาของผู้อำนวยการสถานศึกษา',     false),
					array('?name=approval&amp;file=report',    'สถิติไปราชการของผู้อำนวยการสถานศึกษา',  false),
				);
				echo '<details class="mo-report-fold" open>';
				echo '<summary class="mo-report-fold__head">รายงานการตรวจราชการ</summary>';
				echo '<div class="mo-report-fold__body"><div class="row row-cols-1 row-cols-sm-2 g-2">';
				foreach ($items as $it) {
					$tgt = $it[2] ? ' target="_blank"' : '';
					$acc = function_exists('mo_report_accent_style') ? mo_report_accent_style($it[0]) : '';
					echo '<div class="col"><a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold"' . $acc . ' href="' . $it[0] . '"' . $tgt . '>&raquo; ' . $it[1] . '</a></div>';
				}
				echo '</div></div></details>';
			}
		}
		mo_render_inspection_reports_fold();
	} elseif ($__u_status_top === 1 && (mo_role_can($arr['user'], 'inspection_group') || (string)($arr['user']['odgroup'] ?? '') === '4')) {
		$__my_wg_id = intval($arr['user']['working'] ?? 0);
		if ($__my_wg_id > 0) {
			echo '<details class="mo-report-fold" open>';
			echo '<summary class="mo-report-fold__head">รายงานการตรวจราชการ</summary>';
			echo '<div class="mo-report-fold__body"><div class="row row-cols-1 row-cols-sm-2 g-2">';
			echo '<div class="col"><a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold" href="?name=report&amp;file=report&amp;working=' . $__my_wg_id . '">&raquo; ผลการปฏิบัติงานของบุคลากรในกลุ่ม</a></div>';
			if ((string)($arr['user']['work'] ?? '') === '4' || (string)($arr['user']['odgroup'] ?? '') === '4') {
				echo '<div class="col"><a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold text-success" href="?name=user&amp;file=unit_head_assign">&raquo; แต่งตั้งหัวหน้างาน</a></div>';
			}
			echo '</div></div></details>';
		}
	}
	if (mo_role_can($arr['user'], 'group_reports')) {
?>
<details class="mo-report-fold" open>
<summary class="mo-report-fold__head">รายงานระดับกลุ่ม</summary>
<div class="mo-report-fold__body">
<?php
	$__grp_row1 = array();
	if (((($arr['user']['work']=='7') && ($arr['user']['status']==1)) || (($arr['user']['turakan']=='7') && ($arr['user']['status']==1)))) {
		$__grp_row1[] = '<a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold text-danger" href="?name=user&amp;file=user_turakan">&raquo; จัดการผู้ปฏิบัติงานแทนธุรการ</a>';
	}
	if (((($arr['user']['work']=='4') && ($arr['user']['status']==1)) || (($arr['user']['odgroup']=='4') && ($arr['user']['status']==1)))) {
		$__grp_row1[] = '<a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold text-danger" href="?name=admin&amp;file=user_cp_odgroup1">&raquo; จัดการผู้ปฏิบัติงานแทน ผอ.กลุ่ม</a>';
	}
	$__grp_row1[] = '<a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold"' . mo_report_accent_style('tkk6') . ' href="?name=tkk6&amp;file=lagroup&amp;category=' . intval($arr['user']['id']) . '">&raquo; ทะเบียนลาของกลุ่ม</a>';
	if (($arr['user']['turakan']=='7') && ($arr['user']['odgroup']!=4) && ($arr['user']['status']==1)) {
		$__grp_row1[] = '<a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold text-danger highslide" href="popup.php?name=tkk5&amp;file=add&amp;op=tkk5_add" onClick="return hs.htmlExpand(this, { contentId: \'highslide-html\', objectType: \'iframe\', objectWidth: 700, objectHeight: 800} )">&raquo; เขียนข่าวด่วน</a>';
	}

	$__grp_links = array();
	$__grp_links[] = '<a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold"' . mo_report_accent_style('tkk1') . ' href="?name=tkk1&amp;file=tabaingroup&amp;op=tkk1_read&amp;category=' . intval($arr['user']['id']) . '">&raquo; บันทึกข้อความของกลุ่ม</a>';
	$__grp_links[] = '<a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold"' . mo_report_accent_style('tkk2') . ' href="?name=tkk2&amp;file=tabaingroup&amp;op=tkk2_read&amp;category=' . intval($arr['user']['working']) . '">&raquo; ทะเบียนรับของกลุ่ม</a>';
	$__grp_links[] = '<a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold"' . mo_report_accent_style('tkk4') . ' href="?name=tkk4&amp;file=tabainsentgroup&amp;category=' . intval($arr['user']['id']) . '">&raquo; ทะเบียนส่งของกลุ่ม</a>';
	$__grp_links[] = '<a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold"' . mo_report_accent_style('tkk3') . ' href="?name=tkk3&amp;file=tabaingroup&amp;op=tkk3_group">&raquo; หนังสือภายในของกลุ่ม</a>';
	$__grp_links[] = '<a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold"' . mo_report_accent_style('kamsang') . ' href="?name=kamsang&amp;file=kamsanggroup&amp;op=kamsang_read&amp;category=' . intval($arr['user']['id']) . '">&raquo; ทะเบียนคำสั่งของกลุ่ม</a>';
	$__grp_links[] = '<a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold"' . mo_report_accent_style('approval') . ' href="?name=approval&amp;file=tabainratchakangroup&amp;op=approval_read&amp;category=' . intval($arr['user']['id']) . '">&raquo; ทะเบียนไปราชการของกลุ่ม</a>';
	$__grp_links[] = '<a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold"' . mo_report_accent_style('numbook') . ' href="?name=numbook&amp;scope=group">&raquo; ทะเบียนลำดับเอกสาร</a>';
	$__grp_links[] = '<a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold"' . mo_report_accent_style('number') . ' href="?name=number&amp;scope=group">&raquo; ทะเบียนเลขเกียรติบัตร</a>';
	$__grp_secret_links = array();
	if ((mo_role_can($arr['user'], 'secret_group_reg') || (($arr['user']['odgroup'] ?? '')=='4')) && ($arr['user']['status']==1)) {
		$__grp_secret_links[] = '<a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold"' . mo_report_accent_style('secret') . ' href="?name=lab&amp;file=tabain&amp;scope=group">&raquo; ทะเบียนรับหนังสือลับของกลุ่ม</a>';
		$__grp_secret_links[] = '<a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold"' . mo_report_accent_style('secret') . ' href="?name=sent&amp;scope=group">&raquo; ทะเบียนส่งหนังสือลับของกลุ่ม</a>';
		$__grp_secret_links[] = '<a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold"' . mo_report_accent_style('secret') . ' href="?name=sang&amp;scope=group">&raquo; ทะเบียนคำสั่งหนังสือลับของกลุ่ม</a>';
	}
?>
<div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 g-2 mb-2">
<?php foreach ($__grp_row1 as $__glink): ?>
	<div class="col"><?=$__glink;?></div>
<?php endforeach; ?>
</div>
<div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 g-2">
<?php foreach ($__grp_links as $__glink): ?>
	<div class="col"><?=$__glink;?></div>
<?php endforeach; ?>
</div>
<?php if (!empty($__grp_secret_links)): ?>
<div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 g-2 mt-2">
<?php foreach ($__grp_secret_links as $__glink): ?>
	<div class="col"><?=$__glink;?></div>
<?php endforeach; ?>
</div>
<?php endif; ?>
</div>
</details>
<?php  } } ?>
<?php 
$arr['user'] = mo_current_staff_user($_SESSION['user_user']);
$__u_work_lv = intval($arr['user']['work'] ?? 0);
$__u_status_lv = intval($arr['user']['status'] ?? 0);
// แสดงรายงานระดับสำนักงานตามตารางระดับสิทธิ์ (จัดการได้ที่ ?name=admin&file=role_permissions)
if ($_SESSION['user_user'] != "" && $__u_status_lv === 1 && mo_role_can($arr['user'], 'office_reports')) {
	if (!function_exists('mo_render_office_reports_fold')) {
		function mo_render_office_reports_fold() {
			$row1 = array(
				array('?name=user&amp;file=userapproval',                                 'การมาปฏิบัติราชการวันนี้',      false),
				array('?name=search',                                                     'สืบค้นเอกสารข้ามปี',           false),
				array('?name=car&amp;file=office_report',                                 'รายการขอใช้รถยนต์',            false),
			);
			$items = array(
				array('?name=tkk1&amp;file=tabainban&amp;op=tkk1_read',                   'ทะเบียนบันทึกข้อความ',          false),
				array('?name=tkk2&amp;file=tabainrub',                                    'ทะเบียนรับหนังสือราชการ',       false),
				array('?name=tkk4&amp;file=tabainsent&amp;op=read',                       'ทะเบียนส่งหนังสือราชการ',       false),
				array('?name=tkk3&amp;file=tabainbook&amp;op=tkk3_read',                  'ทะเบียนหนังสือภายใน',           false),
				array('?name=kamsang&amp;file=tabainkamsang&amp;op=kamsang_read',         'ทะเบียนคำสั่ง',                false),
				array('?name=approval&amp;file=tabainratchakan&amp;op=approval_read',     'ทะเบียนไปราชการสำนักงาน',       false),
				array('?name=approval&amp;file=tabainratschool&amp;op=approval_read',     'ทะเบียนไปราชการของโรงเรียน',    false),
				array('?name=numbook',                                                    'ทะเบียนลำดับเอกสาร',           false),
				array('?name=number',                                                     'ทะเบียนเลขเกียรติบัตร',         false),
				array('?name=publish&amp;file=tabainpublish',                             'ทะเบียนประกาศ',               false),
				array('?name=supper&amp;file=tabainsupper',                               'ทะเบียนรายงานการนิเทศ',        false),
				array('?name=calendar',                                                   'ทะเบียนจองห้องประชุม',          false),
				array('?name=user&amp;file=user_area',                                    'โทรศัพท์บุคลากรสำนักงาน',       false),
				array('?name=user&amp;file=user_od_school',                               'โทรศัพท์ผู้บริหารโรงเรียน',     false),
			);
			echo '<details class="mo-report-fold" open>';
			echo '<summary class="mo-report-fold__head">รายงานระดับสำนักงาน</summary>';
			echo '<div class="mo-report-fold__body">';
			echo '<div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 g-2 mb-2">';
			foreach ($row1 as $it) {
				$tgt = $it[2] ? ' target="_blank"' : '';
				$acc = function_exists('mo_report_accent_style') ? mo_report_accent_style($it[0]) : '';
				echo '<div class="col"><a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold"' . $acc . ' href="' . $it[0] . '"' . $tgt . '>&raquo; ' . $it[1] . '</a></div>';
			}
			echo '</div><div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 g-2">';
			foreach ($items as $it) {
				$tgt = $it[2] ? ' target="_blank"' : '';
				$acc = function_exists('mo_report_accent_style') ? mo_report_accent_style($it[0]) : '';
				echo '<div class="col"><a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold"' . $acc . ' href="' . $it[0] . '"' . $tgt . '>&raquo; ' . $it[1] . '</a></div>';
			}
			echo '</div></div></details>';
		}
	}
	mo_render_office_reports_fold();
} ?>
<?php 
if (function_exists('mo_ensure_la_school_column')) {
	mo_ensure_la_school_column();
}
$__u_leave = function_exists('mo_tkk6_merge_auth_role_flags') ? mo_tkk6_merge_auth_role_flags($arr['user']) : $arr['user'];
$__is_office_la = function_exists('mo_is_office_leave_officer')
	? mo_is_office_leave_officer($__u_leave)
	: (intval($__u_leave['status'] ?? 0) === 1 && ((string)($__u_leave['work'] ?? '') === '10' || (string)($__u_leave['la'] ?? '') === '10'));
$__is_school_la = function_exists('mo_is_school_leave_officer')
	? mo_is_school_leave_officer($__u_leave)
	: (intval($__u_leave['status'] ?? 0) === 1 && ((string)($__u_leave['la_school'] ?? '') === '22' || (string)($__u_leave['work'] ?? '') === '22'));

if ($__is_office_la) {
?>
<details class="mo-report-fold" open>
<summary class="mo-report-fold__head">สำหรับเจ้าหน้าที่วันลา (เจ้าหน้าที่สำนักงาน)</summary>
<div class="mo-report-fold__body">
	<div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 g-2">
		<div class="col"><a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold text-danger" href="?name=calendarswork&amp;file=index&amp;person=<?=intval($arr['user']['id']);?>">&raquo; บัญชีลงเวลาปฏิบัติงาน</a></div>
		<div class="col"><a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold" href="?name=tkknola&amp;file=tabainnola&amp;op=tkknola_read">&raquo; ทะเบียนยกเลิกวันลา</a></div>
		<div class="col"><a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold" href="?name=tkk6&amp;file=userkm1">&raquo; สถิติการลา ครั้งที่ 1</a></div>
		<div class="col"><a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold" href="?name=tkk6&amp;file=userkm2">&raquo; สถิติการลา ครั้งที่ 2</a></div>
		<div class="col"><a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold" href="?name=tkk6&amp;file=userkm">&raquo; สถิติการลาทั้งปี</a></div>
		<div class="col"><a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold" href="?name=tkk6&amp;file=leaveup">&raquo; ทะเบียนลา</a></div>
		<div class="col"><a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold text-primary" href="?name=admin&amp;file=yearla">&raquo; จัดการปีการลา</a></div>
		<div class="col"><a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold text-primary" href="?name=tkk6&amp;file=tkk6cat">&raquo; บันทึกวันลาสะสม</a></div>
		<div class="col"><a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold text-primary" href="?name=tkk6&amp;file=holidays">&raquo; ลงทะเบียนวันหยุดราชการ</a></div>
	</div>
</div>
</details>
<?php
}
if ($__is_school_la) {
?>
<details class="mo-report-fold" open>
<summary class="mo-report-fold__head">สำหรับเจ้าหน้าที่วันลา (ผู้บริหารสถานศึกษา)</summary>
<div class="mo-report-fold__body">
	<div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 g-2">
		<div class="col"><a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold" href="?name=tkk6&amp;file=leaveupsch">&raquo; ทะเบียนลา (ผู้บริหารสถานศึกษา)</a></div>
		<div class="col"><a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold" href="?name=tkk6&amp;file=userschool1">&raquo; สถิติการลา ครั้งที่ 1 (ผอ.สถานศึกษา)</a></div>
		<div class="col"><a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold" href="?name=tkk6&amp;file=userschool2">&raquo; สถิติการลา ครั้งที่ 2 (ผอ.สถานศึกษา)</a></div>
		<div class="col"><a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold" href="?name=tkk6&amp;file=userschool">&raquo; สถิติการลาทั้งปี (ผอ.สถานศึกษา)</a></div>
		<div class="col"><a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold" href="?name=tkknola&amp;file=tabainnola&amp;op=tkknola_read">&raquo; ทะเบียนยกเลิกวันลา</a></div>
		<div class="col"><a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold text-primary" href="?name=tkk6&amp;file=tkk6cat&amp;scope=school">&raquo; บันทึกวันลาสะสม (ผอ.สถานศึกษา)</a></div>
		<div class="col"><a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold text-primary" href="?name=tkk6&amp;file=holidays">&raquo; ลงทะเบียนวันหยุดราชการ</a></div>
	</div>
</div>
</details>
<?php } ?>	
<?php 
if  ((($arr['user']['work']=='11') || ($arr['user']['rad']=='11')) AND ($arr['user']['status']==1)){  // ตรวจสิทธิ์ เจ้าหน้าที่ไปราชการ (ยึดตาม user_cp) ============================================ 
?>
<details class="mo-report-fold" open>
<summary class="mo-report-fold__head">สำหรับเจ้าหน้าที่ (ไปราชการ)</summary>
<div class="mo-report-fold__body">
	<div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 g-2">
		<div class="col"><a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold" href="?name=approval&amp;file=tabainratschool&amp;op=approval_read">&raquo; ทะเบียนขอไปราชการโรงเรียน</a></div>
		<div class="col"><a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold text-danger" href="?name=approval&amp;file=report">&raquo; สถิติการไปราชการจำแนก</a></div>
		<div class="col"><a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold" href="?name=approval&amp;file=tabainarea&amp;op=approval_read">&raquo; ทะเบียนไปราชการสำนักงาน</a></div>
	</div>
</div>
</details>
<?php  } ?>	
<?php 
if  ((($arr['user']['work']=='17') || (($arr['user']['lab'] ?? '')=='17')) AND ($arr['user']['status']==1)){  // ตรวจสิทธิ์ หนังสือลับ (ยึดตาม user_cp) ============================================ 
?>
<details class="mo-report-fold" open>
<summary class="mo-report-fold__head">สำหรับเจ้าหน้าที่หนังสือลับ</summary>
<div class="mo-report-fold__body">
	<div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 g-2">
		<div class="col"><a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold" href="?name=lab&amp;file=tabain">&raquo; ทะเบียนรับหนังสือลับ</a></div>
		<div class="col"><a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold" href="?name=sent">&raquo; ทะเบียนส่งหนังสือลับ</a></div>
		<div class="col"><a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold" href="?name=sang">&raquo; ทะเบียนคำสั่งหนังสือลับ</a></div>
	</div>
</div>
</details>
<?php  } ?>	
<?php
// เมนูสำหรับเจ้าหน้าที่ยานพาหนะ (จนท.จองรถ: car=13 หรือ work=13)
if (((string)($arr['user']['car'] ?? '') === '13' || (string)($arr['user']['work'] ?? '') === '13') && (int)($arr['user']['status'] ?? 0) === 1) {
	$__car_uid_mid = intval($arr['user']['id'] ?? 0);
?>
<details class="mo-report-fold" open>
<summary class="mo-report-fold__head">สำหรับเจ้าหน้าที่ยานพาหนะ</summary>
<div class="mo-report-fold__body">
	<div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 g-2">
		<div class="col"><a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold text-primary"<?=mo_report_accent_style('car');?> href="?name=car&amp;file=officer_home">&raquo; ศูนย์จัดการยานพาหนะ / การจัดรถวันนี้</a></div>
		<div class="col"><a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold"<?=mo_report_accent_style('car');?> href="?name=car&amp;op=car_read&amp;category=<?= $__car_uid_mid; ?>">&raquo; รายการขอใช้รถยนต์ (รอดำเนินการ)</a></div>
		<div class="col"><a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold"<?=mo_report_accent_style('car');?> href="?name=car&amp;file=tabaincar&amp;op=car_read">&raquo; ทะเบียนจองรถยนต์ทั้งหมด</a></div>
		<div class="col"><a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold"<?=mo_report_accent_style('car');?> href="?name=car&amp;file=manage_cars">&raquo; จัดการทะเบียนรถยนต์</a></div>
		<div class="col"><a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold"<?=mo_report_accent_style('car');?> href="?name=car&amp;file=manage_drivers">&raquo; แต่งตั้งพนักงานขับรถ</a></div>
	</div>
</div>
</details>
<?php } ?>

<?php 
//จบ===================================================================
?>
	
<?php  }} ?>							
</td>
</tr>
</table>
</td>
<?php  
//จบแสดงรายการหน้ากลาง
?>
<?php if (!$__mo_hide_right_col) { ?>
<td width="15%" class="mo-col mo-col-right" valign="top" border="0">
<?php 
//แสดงข่าวล่าสุดเมนูซ้าย =============================================================
?>

<?php 
		 if ($_SESSION['user_user']=="" and $_SESSION['usersch_user']=="") { 
?>

<center>
<?php 
	//แสดงโลโก้
?>
<br>
<img src="images/icon/my1.png" width="230" >
</center>
<?php 
//จบหน้ากลางไม่เข้าระบบ=========================================================
?>
<br><br>
<table width="250" border="0" cellspacing="0" cellpadding="0" bgcolor="">
<tr>
<td width="250" height="20" colspan=0 align=center>
<font face="'thaisans_neuelight'" color=blue size=5px>&nbsp;&nbsp;&nbsp;&nbsp;<u>10 ผู้ใช้สูงสุด</u>
			                                      <?php 
//////////////////////////////////////////// แสดงรายชื่อสมาชิกเว็บ
if($_GET['op'] == ""){
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 10 ;
$SUMPAGE = $db->num_rows(TB_user,"id","");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;
?>
 <?php 
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE level='5' ORDER BY pageview DESC LIMIT $goto, $limit  ");
while($arr['user'] = $db->fetch($res['user'])){
?>
<tr>
<td width="200"><font color="#000000">&nbsp;<?php  echo $arr['user']['category_name'];?> </td>
<td width="50" align="center"><?=$arr['user']['pageview'];?></td>
 <?php 
 }
?>
    <?php  } ?>
  </td></tr>
  </table>
</center>
<?php  } ?>
<table width="250" border="0" cellspacing="0" cellpadding="0" bgcolor="">
<tr>
<td width="250" height="20" colspan=0 >
<?php 
//แสดงรายการเมื่อสมาชิกเข้าระบบเมนูซ้าย 
?>
<?php 
//แสดงรายการเมื่อ บุคลากรโรงเรียนเข้าระบบ
?>
<?php 
$__mo_home_mode_side = function_exists('mo_user_effective_home_mode') ? mo_user_effective_home_mode($arr['user']) : ((($arr['user']['work']=='2') AND ($arr['user']['status']==1)) ? 'exec' : 'staff');
if ($__mo_home_mode_side === 'exec') {  // ตรวจสิทธิ์ หน้าแสดงผลผู้บริหาร ============================================ 
?>
<details class="mo-report-fold" open>
<summary class="mo-report-fold__head">รายงานระดับบุคคล</summary>
<div class="mo-report-fold__body">
	<div class="d-flex flex-column gap-2">
		<a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold"<?=mo_report_accent_style('tkk3');?> href="?name=tkk3&amp;file=bookperson&amp;category=<?=intval($arr['user']['id']);?>">&raquo; ทะเบียนส่งหนังสือเวียน</a>
		<a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold"<?=mo_report_accent_style('tkk3');?> href="?name=tkk3&amp;file=tabainperson&amp;op=tkk3_read&amp;category=<?=intval($arr['user']['id']);?>">&raquo; ทะเบียนรับหนังสือเวียน</a>
		<a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold"<?=mo_report_accent_style('approval');?> href="?name=approval&amp;file=mytabain&amp;op=approval_read&amp;id=<?=intval($arr['user']['id']);?>">&raquo; ทะเบียนไปราชการ</a>
		<a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold"<?=mo_report_accent_style('tkk6');?> href="?name=tkk6&amp;file=indexsent&amp;op=tkk6_read&amp;cat=<?=intval($arr['user']['id']);?>">&raquo; ทะเบียนติดตามการลา</a>
		<a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold"<?=mo_report_accent_style('tkk6');?> href="?name=tkk6&amp;file=myla&amp;category=<?=intval($arr['user']['id']);?>">&raquo; สถิติการลา</a>
	</div>
</div>
</details>
<?php  } ?>	

<?php 
if ($__mo_home_mode_side === 'staff' && ((($arr['user']['level']=='5') || ($arr['user']['work']=='2') || ($arr['user']['work']=='3') || ($arr['user']['work']=='4') || ($arr['user']['odgroup']=='4')) && ($arr['user']['status']==1))) {  // ตรวจสิทธิ์ หน้าแสดงผลเจ้าหน้าที่ / หัวหน้างาน============================ 
?>
<?php 
if (file_exists("includes/director_proxy.in.php")) {
	require_once("includes/director_proxy.in.php");
}
$__mo_sec_caps = function_exists('mo_proxy_user_menu_caps')
	? mo_proxy_user_menu_caps($db, $arr['user'])
	: array(
		'is_central'     => (((string)($arr['user']['work'] ?? '') === '9' || (string)($arr['user']['raekha'] ?? '') === '9') && (int)($arr['user']['status'] ?? 0) === 1),
		'can_doc'        => (((string)($arr['user']['work'] ?? '') === '9' || (string)($arr['user']['raekha'] ?? '') === '9') && (int)($arr['user']['status'] ?? 0) === 1),
		'can_attendance' => (((string)($arr['user']['work'] ?? '') === '9' || (string)($arr['user']['raekha'] ?? '') === '9') && (int)($arr['user']['status'] ?? 0) === 1),
		'can_memo'       => (((string)($arr['user']['work'] ?? '') === '9' || (string)($arr['user']['raekha'] ?? '') === '9') && (int)($arr['user']['status'] ?? 0) === 1),
		'has_any'        => (((string)($arr['user']['work'] ?? '') === '9' || (string)($arr['user']['raekha'] ?? '') === '9') && (int)($arr['user']['status'] ?? 0) === 1),
	);
if (!empty($__mo_sec_caps['has_any'])){  // ตรวจสิทธิ์ เลขาหน้าห้อง (รวม) หรือ เลขานุการส่วนตัว
?>
<details class="mo-report-fold" open>
<summary class="mo-report-fold__head"><?= !empty($__mo_sec_caps['is_central']) ? 'สำหรับหัวหน้าเลขา' : 'สำหรับเลขาส่วนตัว'; ?></summary>
<div class="mo-report-fold__body">
	<div class="d-flex flex-column gap-2">
		<a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold text-danger" href="?name=admin&amp;file=user_cpedit">&raquo; จัดการการปฏิบัติราชการ / รักษาราชการแทน</a>
		<?php if (!empty($__mo_sec_caps['can_attendance'])): ?>
			<a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold text-primary" href="?name=calendarswork&amp;file=person&amp;for_director=1">&raquo; ลงเวลาปฏิบัติราชการแทนผู้บริหาร</a>
		<?php endif; ?>
		<?php if (!empty($__mo_sec_caps['can_doc'])): ?>
			<a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold"<?=mo_report_accent_style('car');?> href="?name=car&amp;file=add&amp;op=car_add&amp;for_director=1">&raquo; จองรถยนต์ในนามผู้บริหาร</a>
			<a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold"<?=mo_report_accent_style('approval');?> href="?name=approval&amp;file=add&amp;op=approval_add&amp;for_director=1">&raquo; ไปราชการในนามผู้บริหาร</a>
			<a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold"<?=mo_report_accent_style('tkk6');?> href="?name=tkk6&amp;file=from&amp;op=tkk6_add&amp;for_director=1">&raquo; ลาในนามผู้บริหาร</a>
		<?php endif; ?>
		<?php if (!empty($__mo_sec_caps['can_memo'])): ?>
			<a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold"<?=mo_report_accent_style('tkk1');?> href="?name=tkk1&amp;file=tabainban_new&amp;op=tkk1_read">&raquo; บันทึกข้อความ ลงนัด</a>
			<a class="d-block p-2 rounded border bg-light-subtle text-decoration-none fw-semibold"<?=mo_report_accent_style('tkk1');?> href="?name=tkk1&amp;file=tabainban_new1&amp;op=tkk1_read">&raquo; บันทึกข้อความ มอบ</a>
		<?php endif; ?>
	</div>
</div>
</details>
<?php  } ?>	
<?php
if (mo_get_user_tier($arr['user']) !== 'general_staff') {
	mo_render_person_reports_fold($arr['user'], false);
}
?>
<?php  } ?>	

			
</td>
								</tr>
								</table>				
								</CENTER>								
	<?php 
	//จบแสดงปฏิทิน
	?>
										</td>
<?php } ?>
										</tr>
								</table>		

</td>
</tr>
</table>
<?php  } else { ?>
<!-- Content -->
<div class="mo-content">
<?php
if (!\App\Core\Router::dispatch($_GET['name'] ?? '', $_GET['file'] ?? '')) {
	include ("".$MODPATHFILE."");
}
?>
</div>
<!-- End Content -->
<?php  } ?>
             </TD>
          </TR>
</TABLE>
               </TD>
          </TR>
</TABLE>
              </TD>
          </TR>
  </TBODY>
</TABLE>
<?php require("includes/layout/footer.php"); ?>
