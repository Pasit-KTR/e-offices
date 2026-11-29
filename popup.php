<?php 
ini_set('session.cookie_httponly', 1); //SEC-028
ini_set('session.cookie_samesite', 'Lax');
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ini_set('session.cookie_secure', 1);
session_name('MO2570'); //own session cookie: /2569 and /2570 share the domain
session_start();
require_once("mainfile.php");
$PHP_SELF = "popup.php";
GETMODULE($_GET['name'],$_GET['file']);
$mo_theme = function_exists('mo_year_theme') ? mo_year_theme() : array('primary'=>'#0b5cad','dark'=>'#073f78','hover'=>'#094d92','soft'=>'#eaf3ff','stripe'=>'#f5f9ff','rgb'=>'11, 92, 173');
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="utf-8">
<title><?=defined('WEB_TITLE') ? htmlspecialchars(strip_tags(WEB_TITLE), ENT_QUOTES, 'UTF-8') : 'MyOffice';?></title>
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
</style>
<script type="text/javascript" src="java.js"></script>
</head>

<body  >

<!-- Content -->
<?php include ("".$MODPATHFILE."");?>
<!-- End Content -->
<?php  $MO_FOOTER_COMPACT = true; include("includes/footer.tpl.php"); ?>
<script src="assets/js/thai-datepicker.js?v=<?=filemtime('assets/js/thai-datepicker.js');?>" defer></script>
</body>
</html>
