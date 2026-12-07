<?php
if (preg_match("/header\.php/i", $_SERVER['PHP_SELF'] ?? '')) {
	Header("Location: ../../index.php");
	die();
}

if (!headers_sent()) {
	header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
	header('Pragma: no-cache');
}
$mo_theme = mo_year_theme();
$mo_years_all = mo_years_list();

$mo_nav_on = '';
if ($_GET['name'] == '') $mo_nav_on = 'home';
elseif ($_GET['name'] == 'user' && $_GET['file'] == 'user_od_sch') $mo_nav_on = 'school';
elseif ($_GET['name'] == 'car' || $_GET['name'] == 'calendarcar') $mo_nav_on = 'car';
elseif ($_GET['name'] == 'admin') $mo_nav_on = 'admin';
if (!function_exists('mo_nav_cur')) {
	function mo_nav_cur($key, $on) {
		return $key == $on ? ' aria-current="page"' : '';
	}
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?=defined('WEB_TITLE') ? WEB_TITLE : 'E-Office';?> — พ.ศ. <?=htmlspecialchars(MO_ACTIVE_YEAR, ENT_QUOTES, 'UTF-8');?></title>
<meta name="keywords" content="<?=defined('WEB_TITLE') ? WEB_TITLE : 'E-Office';?>">
<meta name="description" content="<?=defined('WEB_TITLE') ? WEB_TITLE : 'E-Office';?>">
<?php $__fav_v = @filemtime('favicon.ico') ?: 1; ?>
<link rel="apple-touch-icon" sizes="180x180" href="apple-touch-icon.png?v=<?=$__fav_v;?>">
<link rel="icon" type="image/png" sizes="32x32" href="favicon-32x32.png?v=<?=$__fav_v;?>">
<link rel="icon" type="image/png" sizes="16x16" href="favicon-16x16.png?v=<?=$__fav_v;?>">
<link rel="icon" href="favicon.ico?v=<?=$__fav_v;?>" type="image/x-icon">
<link rel="shortcut icon" href="favicon.ico?v=<?=$__fav_v;?>" type="image/x-icon">
<link rel="manifest" href="site.webmanifest?v=<?=$__fav_v;?>">
<meta name="theme-color" content="<?=$mo_theme['primary'];?>">
<link rel="preload" href="assets/fonts/sarabun-5.3.0/sarabun-thai-400-normal.woff2" as="font" type="font/woff2" crossorigin>
<link href="assets/vendor/bootstrap-5.3.9/css/bootstrap.min.css?v=<?=filemtime('assets/vendor/bootstrap-5.3.9/css/bootstrap.min.css');?>" rel="stylesheet">
<link href="assets/css/app.css?v=<?=filemtime('assets/css/app.css');?>" rel="stylesheet">
<link href="assets/css/bootstrap-bridge.css?v=<?=filemtime('assets/css/bootstrap-bridge.css');?>" rel="stylesheet">
<?php if (function_exists('mo_fonts_render_css')) echo mo_fonts_render_css(); ?>
<style id="mo-year-theme">
html:root {
	--mo-primary: <?=$mo_theme['primary'];?>;
	--mo-primary-dark: <?=$mo_theme['dark'];?>;
	--mo-primary-hover: <?=$mo_theme['hover'];?>;
	--mo-primary-soft: <?=$mo_theme['soft'];?>;
	--mo-stripe: <?=$mo_theme['stripe'];?>;
	--mo-primary-rgb: <?=$mo_theme['rgb'];?>;
	--mo-ring: rgba(<?=$mo_theme['rgb'];?>, 0.22);
	--bs-primary: <?=$mo_theme['primary'];?>;
	--bs-primary-rgb: <?=$mo_theme['rgb'];?>;
	--bs-link-color: <?=$mo_theme['primary'];?>;
	--bs-link-hover-color: <?=$mo_theme['dark'];?>;
}
</style>
<script src="assets/js/hs-dialog.js?v=<?=filemtime('assets/js/hs-dialog.js');?>"></script>
<script src="assets/js/shell.js?v=<?=filemtime('assets/js/shell.js');?>" defer></script>
<script src="assets/js/legacy-compat.js?v=<?=filemtime('assets/js/legacy-compat.js');?>"></script>
<script src="java.js"></script>
</head>
<body data-mo-year="<?=htmlspecialchars(MO_ACTIVE_YEAR, ENT_QUOTES, 'UTF-8');?>">
<div class="highslide-html-content" id="highslide-html" style="width: 800px; display: none;">
	<div class="highslide-move" style="border: 0; height: 18px; padding: 2px; cursor: default">
		<a href="#" onclick="return hs.close(this)" class="control">[x] ปิดหน้าต่างนี้ </a>
	</div>
	<div class="highslide-body"></div>
	<div style="text-align: center; border-top: 1px solid silver; padding: 5px 0">
		<?=(defined('_SCRIPT') ? _SCRIPT : '') . ' ' . (defined('WEB_AREA') ? WEB_AREA : '');?>
	</div>
</div>

<a class="mo-skip" href="#mo-main">ข้ามไปยังเนื้อหา</a>

<header class="mo-header">
	<!-- แถบสีประจำปี พ.ศ. ช่วยแยกแยะปีได้ชัดเจนทันที -->
	<div class="mo-year-ribbon">
		<div class="mo-year-ribbon__inner">
			<div class="mo-year-pill">
				<span class="mo-year-pill__dot" aria-hidden="true"></span>
				<span>กำลังใช้งานปี พ.ศ. <?=htmlspecialchars(MO_ACTIVE_YEAR, ENT_QUOTES, 'UTF-8');?></span>
				<?php if (defined('MO_IS_READONLY_YEAR') && MO_IS_READONLY_YEAR) { ?>
					<span class="badge rounded-pill text-bg-warning text-dark ms-1">ดูอย่างเดียว</span>
				<?php } else { ?>
					<span class="badge rounded-pill bg-white text-dark ms-1">ปีปัจจุบัน</span>
				<?php } ?>
			</div>
			<form class="mo-year-switcher" method="get" action="index.php" aria-label="เลือกปี พ.ศ.">
				<label for="mo-year-select">สลับปี พ.ศ.</label>
				<select id="mo-year-select" name="switch_year" onchange="window.location.href='index.php?switch_year='+encodeURIComponent(this.value);">
					<?php foreach ($mo_years_all as $__yr => $__ycfg) { ?>
					<option value="<?=htmlspecialchars((string)$__yr, ENT_QUOTES, 'UTF-8');?>"<?=(string)$__yr === (string)MO_ACTIVE_YEAR ? ' selected' : '';?>>พ.ศ. <?=htmlspecialchars((string)$__yr, ENT_QUOTES, 'UTF-8');?><?=!empty($__ycfg['readonly']) ? ' (ดูอย่างเดียว)' : ' (ปีปัจจุบัน)';?></option>
					<?php } ?>
				</select>
			</form>
		</div>
	</div>

	<!-- แถบนำทางหลัก Bootstrap 5 Responsive -->
	<nav class="navbar navbar-expand-lg mo-navbar" aria-label="เมนูหลัก">
		<div class="container-fluid px-0">
			<a class="navbar-brand" href="index.php">
				<img src="images/icon/logohead.png?v=<?= @filemtime('images/icon/logohead.png') ?: 1; ?>" alt="My office ระบบสำนักงานอิเล็กทรอนิกส์ หน้าแรก">
				<div class="d-none d-sm-block">
					<h1 class="mo-navbar__title">ระบบสำนักงานอิเล็กทรอนิกส์ พ.ศ. <?=htmlspecialchars(MO_ACTIVE_YEAR, ENT_QUOTES, 'UTF-8');?></h1>
					<?php if (defined('WEB_TITLE') && WEB_TITLE !== '') { ?>
					<p class="mo-navbar__subtitle"><?=htmlspecialchars(strip_tags(WEB_TITLE), ENT_QUOTES, 'UTF-8');?></p>
					<?php } ?>
				</div>
			</a>

<?php
if (function_exists('mo_sync_staff_admin_session')) {
	mo_sync_staff_admin_session();
}
$mo_is_logged_in = !empty($_SESSION['user_user']) || !empty($_SESSION['usersch_user']) || !empty($_SESSION['admin_user']);
if ($mo_is_logged_in) {
?>
			<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#moMainNav" aria-controls="moMainNav" aria-expanded="false" aria-label="เปิด/ปิดเมนูหลัก">
				<svg class="mo-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
			</button>

			<div class="collapse navbar-collapse justify-content-end" id="moMainNav">
				<ul class="navbar-nav gap-1 align-items-lg-center">
					<li class="nav-item">
						<a class="nav-link<?=$mo_nav_on === 'home' ? ' active' : '';?>" href="index.php"<?=mo_nav_cur('home', $mo_nav_on);?>>
							<svg class="mo-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 11l9-7 9 7"/><path d="M5 10v10h5v-6h4v6h5V10"/></svg>หน้าแรก
						</a>
					</li>
					<li class="nav-item">
						<a class="nav-link" href="https://smart.obec.go.th" target="_blank" rel="noopener">
							<svg class="mo-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>Smart Obec<span class="mo-sr">(เปิดหน้าต่างใหม่)</span>
						</a>
					</li>
					<?php if (!empty($_SESSION['admin_user'])) { ?>
					<li class="nav-item">
						<a class="nav-link<?=$mo_nav_on === 'admin' ? ' active' : '';?>" href="?name=admin&amp;file=main"<?=mo_nav_cur('admin', $mo_nav_on);?>>
							<svg class="mo-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l7 3v5c0 4.5-3 8-7 10-4-2-7-5.5-7-10V6z"/></svg>Admin
						</a>
					</li>
					<?php } ?>
				</ul>
			</div>
<?php } ?>
		</div>
	</nav>

<?php
// โหลดข้อมูลปีสารบรรณล่าสุด (ใช้ร่วมกัน) และข่าวด่วนใน connection เดียว
$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$res['year'] = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." ORDER BY id DESC LIMIT 1 ");
$arr['year'] = $res['year'] ? $db->fetch($res['year']) : array();

$res['tkk5'] = $db->select_query("SELECT * FROM ".TB_TKK5." ORDER BY id DESC LIMIT 1 ");
while ($res['tkk5'] && ($arr['tkk5'] = $db->fetch($res['tkk5']))) {
?>
	<div class="mo-announce" data-mo-announce>
		<div class="mo-announce__inner">
			<span class="mo-announce__label"><svg class="mo-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 10v4h3l6 4V6L7 10z"/><path d="M17 9a4 4 0 010 6"/></svg>ข่าวด่วน</span>
			<div class="mo-announce__viewport"><div class="mo-announce__track"><span class="mo-announce__text"><?=$arr['tkk5']['topic'];?></span></div></div>
			<button type="button" class="mo-announce__toggle" aria-pressed="false" hidden>หยุดเลื่อน</button>
		</div>
	</div>
<?php } ?>

<?php if (defined('MO_IS_READONLY_YEAR') && MO_IS_READONLY_YEAR) { ?>
	<div class="mo-readonly-bar" role="status">
		<div class="mo-readonly-bar__inner">
			<span>กำลังดูข้อมูลย้อนหลัง พ.ศ. <?=htmlspecialchars(MO_ACTIVE_YEAR, ENT_QUOTES, 'UTF-8');?> (โหมดดูอย่างเดียว ไม่สามารถเพิ่มหรือแก้ไขข้อมูลได้)</span>
			<a class="mo-readonly-bar__btn" href="index.php?switch_year=<?=urlencode(MO_LATEST_YEAR);?>">กลับสู่ปีปัจจุบัน พ.ศ. <?=htmlspecialchars(MO_LATEST_YEAR, ENT_QUOTES, 'UTF-8');?></a>
		</div>
	</div>
<?php } ?>
</header>
<main class="mo-main" id="mo-main" tabindex="-1">
