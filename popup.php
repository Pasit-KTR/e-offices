<?php 
ini_set('session.gc_maxlifetime', 1800);
ini_set('session.cookie_httponly', 1); //SEC-028
ini_set('session.cookie_samesite', 'Lax');
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ini_set('session.cookie_secure', 1);
session_name('MO2570'); //own session cookie: /2569 and /2570 share the domain
session_start();
require_once("mainfile.php");
$PHP_SELF = "popup.php";
GETMODULE($_GET['name'],$_GET['file']);
$mo_theme = function_exists('mo_year_theme') ? mo_year_theme() : array('primary'=>'#0b5cad','dark'=>'#073f78','hover'=>'#094d92','soft'=>'#eaf3ff','stripe'=>'#f5f9ff','rgb'=>'11, 92, 173');
$mo_pm = function_exists('mo_print_margins') ? mo_print_margins() : array('top_css'=>'2cm','right_css'=>'2cm','bottom_css'=>'2cm','left_css'=>'3cm','footer_bottom_css'=>'0.5cm','top_right_pb_css'=>'0.4cm');
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="utf-8">
<title><?=defined('WEB_TITLE') ? htmlspecialchars(strip_tags(WEB_TITLE), ENT_QUOTES, 'UTF-8') : 'E-Office';?></title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php $__fav_v = @filemtime('favicon.ico') ?: 1; ?>
<link rel="apple-touch-icon" sizes="180x180" href="apple-touch-icon.png?v=<?=$__fav_v;?>">
<link rel="icon" type="image/png" sizes="32x32" href="favicon-32x32.png?v=<?=$__fav_v;?>">
<link rel="icon" type="image/png" sizes="16x16" href="favicon-16x16.png?v=<?=$__fav_v;?>">
<link rel="icon" href="favicon.ico?v=<?=$__fav_v;?>" type="image/x-icon">
<link rel="manifest" href="site.webmanifest?v=<?=$__fav_v;?>">
<link href="assets/vendor/bootstrap-5.3.9/css/bootstrap.min.css?v=<?=filemtime('assets/vendor/bootstrap-5.3.9/css/bootstrap.min.css');?>" rel="stylesheet">
<link href="assets/css/app.css?v=<?=filemtime('assets/css/app.css');?>" rel="stylesheet" type="text/css">
<link href="assets/css/bootstrap-bridge.css?v=<?=filemtime('assets/css/bootstrap-bridge.css');?>" rel="stylesheet" type="text/css">
<?php if (function_exists('mo_fonts_render_css')) echo mo_fonts_render_css(); ?>
<style id="mo-year-theme">
html:root {
	--mo-primary: <?=$mo_theme['primary'];?>;
	--mo-primary-dark: <?=$mo_theme['dark'];?>;
	--mo-primary-hover: <?=$mo_theme['hover'];?>;
	--mo-primary-soft: <?=$mo_theme['soft'];?>;
	--mo-stripe: <?=$mo_theme['stripe'];?>;
	--mo-primary-rgb: <?=$mo_theme['rgb'];?>;
	--bs-primary: <?=$mo_theme['primary'];?>;
	--bs-primary-rgb: <?=$mo_theme['rgb'];?>;
}
.mo-doc-print-footer { display: none; }
@media print {
	@page {
		size: A4;
		margin: <?=$mo_pm['top_css'];?> 0 0 0;
		@top-right {
			content: counter(page, thai) "/" counter(pages, thai);
			font-family: 'Sarabun', Tahoma, sans-serif;
			font-size: 10pt;
			color: #000000;
			vertical-align: bottom;
			padding-right: <?=$mo_pm['right_css'];?>;
			padding-bottom: <?=$mo_pm['top_right_pb_css'];?>;
		}
	}
	html { background: #fff !important; margin: 0 !important; padding: 0 !important; }
	body { background: #fff !important; margin: 0 !important; padding: 0 <?=$mo_pm['right_css'];?> <?=$mo_pm['bottom_css'];?> <?=$mo_pm['left_css'];?> !important; box-sizing: border-box !important; width: 100% !important; }
	.noprint, .mo-no-print, .no-print, .mo-footer, input[type="button"][onclick*="printPage"], input[type="button"][onclick*="window.print"] { display: none !important; }
	body > table, table[width="1005"], table[width="900"], table[width="880"], table[width="850"], table[width="840"] {
		width: 100% !important;
		max-width: 100% !important;
		height: auto !important;
		margin: 0 !important;
	}
	body > table table { max-width: 100% !important; }
	.mo-doc-print-footer {
		display: block !important;
		position: fixed;
		bottom: <?=$mo_pm['footer_bottom_css'];?>;
		left: <?=$mo_pm['left_css'];?>;
		right: <?=$mo_pm['right_css'];?>;
		font-family: Tahoma, sans-serif;
		font-size: 9pt;
		line-height: 1.35;
		color: #000000;
		text-align: left;
		background: #ffffff;
		overflow: hidden;
	}
	.mo-doc-print-footer__line {
		white-space: nowrap;
		overflow: hidden;
		text-overflow: ellipsis;
	}
}
</style>
<script type="text/javascript" src="java.js"></script>
</head>

<body  >

<!-- Content -->
<?php include ("".$MODPATHFILE."");?>
<!-- End Content -->
<?php  $MO_FOOTER_COMPACT = true; include("includes/footer.tpl.php"); ?>
<div id="mo-doc-print-footer" class="mo-doc-print-footer">
	<div class="mo-doc-print-footer__line">พิมพ์เมื่อ <span id="mo-doc-print-time"></span></div>
	<div class="mo-doc-print-footer__line"><span id="mo-doc-print-url"></span></div>
</div>
<script>
(function () {
	function updateGlobalPrintFooter() {
		var gf = document.getElementById('mo-doc-print-footer');
		if (!gf) return;
		if (document.querySelector('.tkk1-print-footer')) {
			gf.remove();
			return;
		}
		var now = new Date();
		var d = String(now.getDate()).padStart(2, '0');
		var m = String(now.getMonth() + 1).padStart(2, '0');
		var y = now.getFullYear() + 543;
		var hh = String(now.getHours()).padStart(2, '0');
		var mm = String(now.getMinutes()).padStart(2, '0');
		var tEl = document.getElementById('mo-doc-print-time');
		var uEl = document.getElementById('mo-doc-print-url');
		if (tEl) tEl.textContent = d + '/' + m + '/' + y + ' ' + hh + ':' + mm;
		if (uEl) uEl.textContent = window.location.href;
	}
	window.addEventListener('beforeprint', updateGlobalPrintFooter);
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', updateGlobalPrintFooter);
	} else {
		updateGlobalPrintFooter();
	}
})();
</script>
<script src="assets/js/thai-datepicker.js?v=<?=filemtime('assets/js/thai-datepicker.js');?>" defer></script>
<?php if (function_exists('mo_render_idle_logout_script')) mo_render_idle_logout_script(); ?>
</body>
</html>
