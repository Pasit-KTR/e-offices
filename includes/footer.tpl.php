<?php
// ส่วนท้ายที่ใช้ร่วมกันทุกหน้า (index.php, popup.php, popup2.php): ข้อความท้ายเว็บ + เวอร์ชันจากไฟล์ VERSION
$__mo_yr_lbl = defined('MO_ACTIVE_YEAR') ? MO_ACTIVE_YEAR : '2568';
$__mo_footer_text = 'ระบบสำนักงานอิเล็กทรอนิกส์<span class="d-none d-sm-inline"> </span><br class="d-sm-none">สำนักงานเขตพื้นที่การศึกษามัธยมศึกษากาญจนบุรี';
$__mo_prelogin_stats = null;
if (
	empty($MO_FOOTER_COMPACT)
	&& function_exists('mo_prelogin_footer_stats')
	&& (
		!empty($GLOBALS['mo_show_prelogin_footer_meta'])
		|| (empty($_SESSION['user_user']) && empty($_SESSION['usersch_user']) && empty($_SESSION['admin_user']))
	)
) {
	$__mo_prelogin_stats = mo_prelogin_footer_stats();
}
?>
<footer class="mo-footer<?php if (!empty($MO_FOOTER_COMPACT)) echo " mo-footer--compact"; ?><?php if ($__mo_prelogin_stats !== null) echo " mo-footer--prelogin"; ?>">
	<?php if ($__mo_prelogin_stats !== null) {
		$__mo_meta_title = 'ฐานข้อมูลปี พ.ศ. ' . ($__mo_prelogin_stats['year'] !== '' ? $__mo_prelogin_stats['year'] : $__mo_yr_lbl)
			. ' | B(tkk1)=' . (int)$__mo_prelogin_stats['b']
			. ' R(tkk2)=' . (int)$__mo_prelogin_stats['r']
			. ' S(tkk4)=' . (int)$__mo_prelogin_stats['s'];
	?>
	<div class="mo-footer__meta">
		<div class="mo-footer__online"><span class="mo-footer__online-dot" aria-hidden="true"></span>ผู้ใช้งานปัจจุบัน <?=number_format((int)$__mo_prelogin_stats['online']);?> คน</div>
		<div class="mo-footer__dbcode" title="<?=htmlspecialchars($__mo_meta_title, ENT_QUOTES, 'UTF-8');?>"><?=htmlspecialchars((string)$__mo_prelogin_stats['db_code'], ENT_QUOTES, 'UTF-8');?></div>
	</div>
	<?php } ?>
	<div class="mo-footer__center">
		<?php if (empty($MO_FOOTER_COMPACT)) { ?><div class="mo-footer__text"><?=$__mo_footer_text;?></div><?php } ?>
		<div class="mo-footer__version">เวอร์ชัน <span class="mo-version"><?=htmlspecialchars((string)(defined('APP_VERSION') ? APP_VERSION : ''), ENT_QUOTES, 'UTF-8');?></span></div>
	</div>
</footer>
