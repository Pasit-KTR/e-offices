<?php
// ส่วนท้ายที่ใช้ร่วมกันทุกหน้า (index.php, popup.php, popup2.php): ข้อความท้ายเว็บ + เวอร์ชันจากไฟล์ VERSION
$__mo_yr_lbl = defined('MO_ACTIVE_YEAR') ? MO_ACTIVE_YEAR : '2568';
$__mo_footer_text = 'ระบบสำนักงานอิเล็กทรอนิกส์<span class="d-none d-sm-inline"> </span><br class="d-sm-none">สำนักงานเขตพื้นที่การศึกษามัธยมศึกษากาญจนบุรี';
?>
<footer class="mo-footer<?php if (!empty($MO_FOOTER_COMPACT)) echo " mo-footer--compact"; ?>">
	<?php if (empty($MO_FOOTER_COMPACT)) { ?><div class="mo-footer__text"><?=$__mo_footer_text;?></div><?php } ?>
	<div class="mo-footer__version">เวอร์ชัน <span class="mo-version"><?=htmlspecialchars(APP_VERSION, ENT_QUOTES, 'UTF-8');?></span></div>
</footer>
