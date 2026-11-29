<?php
if (preg_match("/login_card\.php/i", $_SERVER['PHP_SELF'] ?? '')) {
	Header("Location: ../../index.php");
	die();
}

/**
 * Reusable Bootstrap 5 Responsive Login Card
 * $mo_login_opts = [
 *   'action'      => '?name=user&file=login',
 *   'form_name'   => 'checkform1',
 *   'onsubmit'    => 'return check_from_login();',
 *   'title'       => 'เข้าสู่ระบบสารบรรณอิเล็กทรอนิกส์',
 *   'subtitle'    => 'กรอกชื่อผู้ใช้และรหัสผ่านเพื่อเข้าใช้งาน',
 *   'error'       => '',
 *   'show_links'  => true,
 *   'telegram'    => 'home', // '' to hide
 *   'standalone'  => false,
 *   'id_prefix'   => 'mo-login',
 * ];
 */
$__opt = isset($mo_login_opts) && is_array($mo_login_opts) ? $mo_login_opts : array();
$__action     = isset($__opt['action']) ? $__opt['action'] : '?name=user&amp;file=login';
$__form_name  = isset($__opt['form_name']) ? $__opt['form_name'] : 'checkform1';
$__onsubmit   = isset($__opt['onsubmit']) ? $__opt['onsubmit'] : '';
$__title      = isset($__opt['title']) ? $__opt['title'] : 'เข้าสู่ระบบสารบรรณอิเล็กทรอนิกส์';
$__subtitle   = isset($__opt['subtitle']) ? $__opt['subtitle'] : 'กรุณากรอกชื่อผู้ใช้และรหัสผ่านเพื่อเข้าใช้งาน';
$__error      = isset($__opt['error']) ? (string)$__opt['error'] : '';
$__show_links = array_key_exists('show_links', $__opt) ? (bool)$__opt['show_links'] : true;
$__telegram   = isset($__opt['telegram']) ? (string)$__opt['telegram'] : '';
$__standalone = !empty($__opt['standalone']);
$__pfx        = isset($__opt['id_prefix']) ? preg_replace('/[^a-zA-Z0-9_-]/', '', $__opt['id_prefix']) : 'mo-login';

$__cap_src = '';
if (defined('USE_CAPCHA') && USE_CAPCHA) {
	$__cap_file = (defined('CAPCHA_TYPE') && CAPCHA_TYPE == 2) ? 'capcha/val_img.php' : 'capcha/CaptchaSecurityImages.php';
	$__cap_src = $__cap_file . '?width=' . CAPCHA_WIDTH . '&amp;height=' . CAPCHA_HEIGHT . '&amp;characters=' . CAPCHA_NUM;
}
$__wrap_cls = $__standalone ? 'mo-login-wrap mo-login-wrap--standalone' : 'mo-login-wrap';
?>
<div class="<?=$__wrap_cls;?>">
	<div class="mo-login-card">
		<div class="mo-login-card__head">
			<div class="mo-login-card__badge">
				<span aria-hidden="true">&#9679;</span>
				<span>ปี พ.ศ. <?=htmlspecialchars(MO_ACTIVE_YEAR, ENT_QUOTES, 'UTF-8');?><?=(defined('MO_IS_READONLY_YEAR') && MO_IS_READONLY_YEAR) ? ' · ดูอย่างเดียว' : '';?></span>
			</div>
			<h2 class="mo-login-card__title"><?=htmlspecialchars($__title, ENT_QUOTES, 'UTF-8');?></h2>
			<p class="mo-login-card__sub"><?=htmlspecialchars($__subtitle, ENT_QUOTES, 'UTF-8');?></p>
		</div>

		<div class="mo-login-card__body">
			<?php if ($__error !== '') { ?>
			<div class="alert alert-danger d-flex align-items-center gap-2 py-2 px-3 mb-3 small fw-semibold" role="alert">
				<svg class="mo-icon flex-shrink-0" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/></svg>
				<span><?=htmlspecialchars($__error, ENT_QUOTES, 'UTF-8');?></span>
			</div>
			<?php } ?>

			<form action="<?=$__action;?>" method="post" name="<?=htmlspecialchars($__form_name, ENT_QUOTES, 'UTF-8');?>"<?=$__onsubmit !== '' ? ' onsubmit="' . htmlspecialchars($__onsubmit, ENT_QUOTES, 'UTF-8') . '"' : '';?> novalidate>
				<div class="mb-3">
					<label class="form-label fw-semibold small mb-1" for="<?=$__pfx;?>-user">ชื่อผู้ใช้</label>
					<div class="input-group">
						<span class="input-group-text" aria-hidden="true">
							<svg class="mo-icon" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 20c1.5-4 5-6 8-6s6.5 2 8 6"/></svg>
						</span>
						<input id="<?=$__pfx;?>-user" name="username" type="text" class="form-control" placeholder="กรอกชื่อผู้ใช้" autocomplete="username" required>
					</div>
				</div>

				<div class="mb-3">
					<label class="form-label fw-semibold small mb-1" for="<?=$__pfx;?>-pass">รหัสผ่าน</label>
					<div class="input-group">
						<span class="input-group-text" aria-hidden="true">
							<svg class="mo-icon" viewBox="0 0 24 24"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 018 0v4"/></svg>
						</span>
						<input id="<?=$__pfx;?>-pass" name="password" type="password" class="form-control" placeholder="กรอกรหัสผ่าน" autocomplete="current-password" required>
						<button type="button" class="btn mo-pass-toggle small" data-mo-toggle-pass="<?=$__pfx;?>-pass" aria-pressed="false" aria-label="แสดงหรือซ่อนรหัสผ่าน">แสดง</button>
					</div>
				</div>

				<?php if (defined('USE_CAPCHA') && USE_CAPCHA) { ?>
				<div class="mb-3">
					<label class="form-label fw-semibold small mb-1" for="<?=$__pfx;?>-code">รหัสยืนยัน (CAPTCHA)</label>
					<div class="mo-captcha-box">
						<img id="<?=$__pfx;?>-cap-img" src="<?=$__cap_src;?>" width="<?=CAPCHA_WIDTH;?>" height="<?=CAPCHA_HEIGHT;?>" alt="รหัสยืนยัน CAPTCHA">
						<button type="button" class="btn btn-outline-secondary btn-sm" data-mo-refresh-captcha="<?=$__pfx;?>-cap-img" title="เปลี่ยนรหัสยืนยันใหม่" aria-label="เปลี่ยนรหัสยืนยันใหม่">&#x21bb;</button>
						<input id="<?=$__pfx;?>-code" name="security_code" type="text" class="form-control" maxlength="6" placeholder="กรอกรหัส" autocomplete="off" required>
					</div>
				</div>
				<?php } ?>

				<div class="d-grid mt-3">
					<button type="submit" name="submit" value="เข้าระบบ" class="btn btn-primary btn-lg fw-semibold">
						<svg class="mo-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4"/><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/></svg>
						<span>เข้าสู่ระบบ</span>
					</button>
				</div>
			</form>

			<?php if ($__telegram !== '' && function_exists('mo_telegram_render_login_widget')) { ?>
			<div class="mo-login-divider"><span>หรือเข้าสู่ระบบด้วย Telegram</span></div>
			<div class="text-center">
				<?php mo_telegram_render_login_widget($__telegram); ?>
			</div>
			<?php } ?>

			<?php if ($__show_links) { ?>
			<div class="mo-login-links">
				<a href="?name=user&amp;file=nopass">ลืมรหัสผ่าน?</a>
				<a href="images/admin/teamict.html" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 700, objectHeight: 800} )" class="highslide">ติดต่อผู้พัฒนา</a>
			</div>
			<?php } ?>
		</div>
	</div>
</div>
<?php unset($mo_login_opts, $__opt, $__action, $__form_name, $__onsubmit, $__title, $__subtitle, $__error, $__show_links, $__telegram, $__standalone, $__pfx, $__cap_src, $__wrap_cls); ?>
