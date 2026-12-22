<?php
if (preg_match("/guest_home\.php/i", $_SERVER['PHP_SELF'] ?? '')) {
	Header("Location: ../../index.php");
	die();
}

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);

// รายการปฏิบัติราชการ / รักษาราชการแทนวันนี้
$__duties = array();
$res_duty = $db->select_query("SELECT odpr, category_name, posit, school FROM " . TB_user . " WHERE odpr IN ('D1','D2') ORDER BY odpr ASC");
if ($res_duty) {
	while ($d = $db->fetch($res_duty)) $__duties[] = $d;
}
?>
<section class="mo-guest-hero">
	<div class="container-xl py-4 py-lg-5">
		<?php if (($_GET['expired'] ?? '') === 'new_year'): ?>
			<div class="alert alert-info border-info-subtle shadow-sm d-flex align-items-center gap-2 mb-4" role="alert">
				<span style="font-size:1.15rem;">🎆</span>
				<div>
					<strong>ขึ้นปี พ.ศ. ใหม่แล้ว — ออกจากระบบอัตโนมัติ</strong>
					ระบบเข้าสู่ปี พ.ศ. <?=htmlspecialchars(function_exists('mo_current_be_year') ? mo_current_be_year() : (defined('MO_LATEST_YEAR') ? MO_LATEST_YEAR : ''), ENT_QUOTES, 'UTF-8');?> เรียบร้อยแล้ว กรุณาเข้าสู่ระบบใหม่อีกครั้ง
				</div>
			</div>
		<?php elseif (($_GET['expired'] ?? '') === '1'): ?>
			<div class="alert alert-warning border-warning-subtle shadow-sm d-flex align-items-center gap-2 mb-4" role="alert">
				<span style="font-size:1.15rem;">⏰</span>
				<div>
					<strong>ออกจากระบบอัตโนมัติ</strong> — ไม่มีการใช้งานเกิน 30 นาที เพื่อความปลอดภัยของข้อมูล กรุณาเข้าสู่ระบบใหม่อีกครั้ง
				</div>
			</div>
		<?php endif; ?>
		<div class="row g-4 align-items-stretch justify-content-center">

			<!-- คอลัมน์ขวา (บนมือถือแสดงก่อน): การ์ดเข้าสู่ระบบ -->
			<div class="col-12 col-lg-6 order-1 order-lg-2 d-flex">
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
			</div>

			<!-- คอลัมน์ซ้าย (บนมือถือแสดงถัดลงมา): ข้อมูลระบบ + ปฏิบัติราชการวันนี้ + ปฏิทิน -->
			<div class="col-12 col-lg-6 order-2 order-lg-1 d-flex">
				<div class="mo-guest-panel w-100 h-100 d-flex flex-column">
					<div class="d-flex align-items-center gap-3<?php echo !empty($__duties) ? ' mb-3' : ''; ?>">
						<img src="images/icon/my1.png?v=<?= @filemtime('images/icon/my1.png') ?: 1; ?>" alt="E-Office" class="mo-guest-emblem d-none d-sm-block">
						<div>
							<span class="mo-guest-pill">Paperless Office · พ.ศ. <?=mo_e(MO_ACTIVE_YEAR);?></span>
							<h2 class="mo-guest-title mt-2 mb-1">ระบบสำนักงานอิเล็กทรอนิกส์</h2>
							<p class="mo-guest-desc mb-0"><?=defined('WEB_TITLE') ? mo_e(strip_tags(WEB_TITLE)) : '';?></p>
						</div>
					</div>

					<?php if (!empty($__duties)) { ?>
					<div class="mo-guest-duties">
						<?php foreach ($__duties as $__d) { ?>
						<div class="mo-guest-duty-item">
							<svg class="mo-icon flex-shrink-0" viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M9 3v4M15 3v4"/></svg>
							<?php if ($__d['odpr'] === 'D1') { ?>
								<span>วันนี้ <strong><?=mo_e($__d['category_name']);?></strong> <?=mo_e($__d['posit'] . $__d['school']);?> (ปฏิบัติราชการ)</span>
							<?php } else { ?>
								<span>วันนี้ <strong><?=mo_e($__d['category_name']);?></strong> รักษาราชการแทนผู้อำนวยการ<?=defined('WEB_TITLE') ? mo_e(strip_tags(WEB_TITLE)) : '';?></span>
							<?php } ?>
						</div>
						<?php } ?>
					</div>
					<?php } ?>

					<?php
					require_once(dirname(dirname(__FILE__)) . '/google_calendar.in.php');
					$__gcal = mo_gcal_load_config();
					if (!empty($__gcal['enabled']) && $__gcal['embed_url'] !== '') {
					?>
					<div class="mt-3 pt-3 border-top">
						<div class="d-flex align-items-center justify-content-between mb-2">
							<h3 class="h6 fw-bold text-primary mb-0"><?=mo_e($__gcal['title']);?></h3>
						</div>
						<div class="border rounded-3 overflow-hidden bg-white">
							<iframe src="<?=mo_e($__gcal['embed_url']);?>" style="border:0;width:100%;height:<?=intval($__gcal['height']);?>px;display:block;" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="<?=mo_e($__gcal['title']);?>"></iframe>
						</div>
					</div>
					<?php } ?>
				</div>
			</div>

		</div>
	</div>
</section>
