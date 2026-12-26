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
$__show_links   = array_key_exists('show_links', $__opt) ? (bool)$__opt['show_links'] : true;
$__telegram     = isset($__opt['telegram']) ? (string)$__opt['telegram'] : '';
$__social_login = array_key_exists('social_login', $__opt) ? (bool)$__opt['social_login'] : ($__telegram !== '');
$__standalone   = !empty($__opt['standalone']);
$__pfx          = isset($__opt['id_prefix']) ? preg_replace('/[^a-zA-Z0-9_-]/', '', $__opt['id_prefix']) : 'mo-login';
$__has_tg       = ($__telegram !== '' && function_exists('mo_telegram_render_login_widget') && (!function_exists('mo_telegram_is_ready') || mo_telegram_is_ready()));

$__gg_ready = false;
$__ln_ready = false;
$__social_ret = 'index.php';
if ($__social_login) {
	require_once(dirname(dirname(__FILE__)) . '/social_login.in.php');
	$__gg_ready   = mo_social_is_ready('google');
	$__ln_ready   = mo_social_is_ready('line');
	$__social_ret = mo_social_current_relative_url('index.php');
	if ($__error === '' && !empty($_SESSION['mo_social_login_err'])) {
		$__error = (string)$_SESSION['mo_social_login_err'];
		unset($_SESSION['mo_social_login_err']);
	}
}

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

				<input type="hidden" name="mo_is_pwa" value="0" class="mo-is-pwa-field">
				<div class="d-grid gap-2 mt-3">
					<button type="submit" name="submit" value="เข้าระบบ" class="btn btn-primary btn-lg fw-semibold">
						<svg class="mo-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4"/><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/></svg>
						<span>เข้าสู่ระบบ</span>
					</button>
					<button type="button" id="<?=$__pfx;?>-bio-btn" class="btn btn-outline-success fw-semibold d-none align-items-center justify-content-center gap-2 py-2" aria-label="เข้าสู่ระบบด้วยลายนิ้วมือหรือใบหน้า">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
							<path d="M12 10a2 2 0 0 0-2 2c0 1.02-.1 2.51-.26 4"/>
							<path d="M14 13.12c0 2.38 0 6.38-1 8.88"/>
							<path d="M17.29 21.02c.12-.6.43-2.3.5-3.02"/>
							<path d="M2 12a10 10 0 0 1 18-6"/>
							<path d="M2 16h.01"/>
							<path d="M21.8 16c.2-2 .131-5.354 0-6"/>
							<path d="M5 19.5C5.5 18 6 15 6 12a6 6 0 0 1 .34-2"/>
							<path d="M8.65 22c.21-.66.45-1.32.57-2"/>
							<path d="M9 6.8a6 6 0 0 1 9 5.2v2"/>
						</svg>
						<span>เข้าสู่ระบบด้วยลายนิ้วมือ / ใบหน้า</span>
					</button>
				</div>
				<div id="<?=$__pfx;?>-bio-msg" class="alert d-none py-2 px-3 mt-2 mb-0 small fw-semibold" role="status" aria-live="polite"></div>
			</form>
			<script>
			(function(){
				var isPwa = (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) || window.navigator.standalone === true;
				var pwaInput = document.querySelector('form[name=<?=json_encode($__form_name);?>] .mo-is-pwa-field');
				if (pwaInput && isPwa) pwaInput.value = '1';

				// กู้คืนเซสชันอัตโนมัติเฉพาะโหมดแอป (PWA Standalone) แบบ LINE
				if (isPwa && !window.__moPwaRestoreTried && location.search.indexOf('logged_out=1') === -1) {
					window.__moPwaRestoreTried = true;
					fetch('pwa_auth.php', {
						method: 'POST',
						credentials: 'same-origin',
						headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
						body: JSON.stringify({ action: 'pwa_restore', is_pwa: 1 })
					})
					.then(function(r){ return r.json(); })
					.then(function(res){
						if (res && res.ok) {
							var ov = document.createElement('div');
							ov.style.cssText = 'position:fixed;inset:0;z-index:99999;background:rgba(255,255,255,.94);display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;font-weight:700;color:#0f766e;';
							ov.innerHTML = '<div class="spinner-border text-success" role="status"></div><div>กำลังเข้าสู่ระบบอัตโนมัติ...</div>';
							if (document.body) document.body.appendChild(ov);
							window.location.replace('index.php');
						}
					})
					.catch(function(){});
				}

				// ปุ่มเข้าสู่ระบบด้วยลายนิ้วมือ / ใบหน้า (WebAuthn / Passkey)
				var bioBtn = document.getElementById(<?=json_encode($__pfx . '-bio-btn');?>);
				var bioMsg = document.getElementById(<?=json_encode($__pfx . '-bio-msg');?>);
				var userInput = document.getElementById(<?=json_encode($__pfx . '-user');?>);
				var isSecure = (location.protocol === 'https:' || location.hostname === 'localhost' || location.hostname === '127.0.0.1');
				if (!bioBtn || !window.PublicKeyCredential || !isSecure) return;

				bioBtn.classList.remove('d-none');
				bioBtn.classList.add('d-flex');

				function setBioMsg(type, txt) {
					if (!bioMsg) return;
					if (!txt) { bioMsg.className = 'alert d-none'; bioMsg.textContent = ''; return; }
					bioMsg.className = 'alert alert-' + type + ' py-2 px-3 mt-2 mb-0 small fw-semibold';
					bioMsg.textContent = txt;
				}
				function b64uToBuf(b64u) {
					var pad = '='.repeat((4 - (b64u.length % 4)) % 4);
					var b64 = (b64u + pad).replace(/-/g, '+').replace(/_/g, '/');
					var bin = atob(b64);
					var arr = new Uint8Array(bin.length);
					for (var i = 0; i < bin.length; i++) arr[i] = bin.charCodeAt(i);
					return arr.buffer;
				}
				function bufToB64u(buf) {
					var arr = new Uint8Array(buf);
					var bin = '';
					for (var i = 0; i < arr.length; i++) bin += String.fromCharCode(arr[i]);
					return btoa(bin).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
				}

				bioBtn.addEventListener('click', function(){
					bioBtn.disabled = true;
					setBioMsg('info', 'กรุณาสแกนลายนิ้วมือ / ใบหน้าเพื่อเข้าสู่ระบบ...');
					var unameHint = userInput ? userInput.value.trim() : '';

					fetch('pwa_auth.php', {
						method: 'POST',
						credentials: 'same-origin',
						headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
						body: JSON.stringify({ action: 'webauthn_login_begin', username: unameHint })
					})
					.then(function(r){ return r.json(); })
					.then(function(res){
						if (!res || !res.ok || !res.publicKey) {
							throw new Error((res && res.error) || 'ไม่สามารถเริ่มยืนยันตัวตนได้');
						}
						var pk = res.publicKey;
						pk.challenge = b64uToBuf(pk.challenge);
						if (Array.isArray(pk.allowCredentials)) {
							pk.allowCredentials = pk.allowCredentials.map(function(c){
								return { type: c.type, id: b64uToBuf(c.id) };
							});
						}
						return navigator.credentials.get({ publicKey: pk });
					})
					.then(function(cred){
						if (!cred || !cred.response) throw new Error('ไม่ได้รับข้อมูลจากอุปกรณ์');
						return fetch('pwa_auth.php', {
							method: 'POST',
							credentials: 'same-origin',
							headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
							body: JSON.stringify({
								action: 'webauthn_login_finish',
								id: cred.id,
								clientDataJSON: bufToB64u(cred.response.clientDataJSON),
								authenticatorData: bufToB64u(cred.response.authenticatorData),
								signature: bufToB64u(cred.response.signature),
								is_pwa: isPwa ? 1 : 0
							})
						}).then(function(r){ return r.json(); });
					})
					.then(function(fin){
						if (!fin || !fin.ok) {
							throw new Error((fin && fin.error) || 'ยืนยันตัวตนไม่สำเร็จ');
						}
						setBioMsg('success', '✅ เข้าสู่ระบบสำเร็จ กำลังนำท่านเข้าสู่หน้าหลัก...');
						window.location.replace(fin.redirect || 'index.php');
					})
					.catch(function(err){
						var msg = (err && err.message) ? err.message : 'ไม่สามารถเข้าสู่ระบบด้วยลายนิ้วมือได้';
						if (err && err.name === 'NotAllowedError') {
							msg = 'ยกเลิกการสแกนลายนิ้วมือ หรือยังไม่ได้ลงทะเบียนลายนิ้วมือบนเครื่องนี้ (เข้าสู่ระบบด้วยรหัสผ่านแล้วไปตั้งค่าใน "แก้ไขข้อมูลส่วนตัว")';
						}
						setBioMsg('danger', msg);
						bioBtn.disabled = false;
					});
				});
			})();
			</script>

			<?php
			$__show_tg_btn = ($__telegram !== '');
			$__social_cols = ($__show_tg_btn ? 1 : 0) + ($__social_login ? 2 : 0);
			?>
			<?php if ($__social_cols > 0) { ?>
			<div class="mo-login-divider"><span>หรือเข้าสู่ระบบด้วยช่องทางอื่น</span></div>
			<div class="mo-social-login-grid<?=$__social_cols === 3 ? ' mo-social-login-grid--3' : ($__social_cols === 1 ? ' mo-social-login-grid--1' : '');?>" id="<?=$__pfx;?>-social-grid">
				<?php if ($__show_tg_btn) { ?>
				<button type="button" class="mo-social-btn mo-social-btn--telegram" data-mo-social-provider="Telegram" aria-label="เข้าสู่ระบบด้วย Telegram" aria-expanded="false"<?=$__has_tg ? ' aria-controls="' . $__pfx . '-tg-panel"' : '';?>>
					<svg class="mo-social-btn__icon" viewBox="0 0 24 24" aria-hidden="true">
						<path fill="currentColor" d="M9.04 15.47l-.38 5.36c.54 0 .78-.23 1.06-.51l2.55-2.44 5.29 3.87c.97.53 1.66.25 1.92-.89l3.48-16.32h.01c.31-1.44-.52-2-1.46-1.65L1.11 10.62c-1.39.54-1.37 1.32-.24 1.67l5.22 1.63 12.12-7.58c.57-.38 1.09-.17.66.21"/>
					</svg>
					<span>Telegram</span>
				</button>
				<?php } ?>
				<?php if ($__social_login) { ?>
				<?php if ($__gg_ready) { ?>
				<a href="social_auth.php?provider=google&amp;action=login&amp;return=<?=rawurlencode($__social_ret);?>" class="mo-social-btn mo-social-btn--google" aria-label="เข้าสู่ระบบด้วย Google">
					<svg class="mo-social-btn__icon" viewBox="0 0 24 24" aria-hidden="true">
						<path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.19-2.27H12v4.51h6.47a5.54 5.54 0 0 1-2.4 3.63v3h3.88c2.27-2.09 3.54-5.17 3.54-8.87z"/>
						<path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.09A11.99 11.99 0 0 0 12 24z"/>
						<path fill="#FBBC05" d="M5.28 14.29A7.12 7.12 0 0 1 4.9 12c0-.79.14-1.56.38-2.29V6.62H1.29A11.99 11.99 0 0 0 0 12c0 1.94.46 3.77 1.29 5.38l3.99-3.09z"/>
						<path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0A11.99 11.99 0 0 0 1.29 6.62l3.99 3.09c.95-2.85 3.6-4.96 6.72-4.96z"/>
					</svg>
					<span>Google</span>
				</a>
				<?php } else { ?>
				<button type="button" class="mo-social-btn mo-social-btn--google" data-mo-social-provider="Google" aria-label="เข้าสู่ระบบด้วย Google">
					<svg class="mo-social-btn__icon" viewBox="0 0 24 24" aria-hidden="true">
						<path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.19-2.27H12v4.51h6.47a5.54 5.54 0 0 1-2.4 3.63v3h3.88c2.27-2.09 3.54-5.17 3.54-8.87z"/>
						<path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.09A11.99 11.99 0 0 0 12 24z"/>
						<path fill="#FBBC05" d="M5.28 14.29A7.12 7.12 0 0 1 4.9 12c0-.79.14-1.56.38-2.29V6.62H1.29A11.99 11.99 0 0 0 0 12c0 1.94.46 3.77 1.29 5.38l3.99-3.09z"/>
						<path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0A11.99 11.99 0 0 0 1.29 6.62l3.99 3.09c.95-2.85 3.6-4.96 6.72-4.96z"/>
					</svg>
					<span>Google</span>
				</button>
				<?php } ?>

				<?php if ($__ln_ready) { ?>
				<a href="social_auth.php?provider=line&amp;action=login&amp;return=<?=rawurlencode($__social_ret);?>" class="mo-social-btn mo-social-btn--line" aria-label="เข้าสู่ระบบด้วย LINE">
					<svg class="mo-social-btn__icon" viewBox="0 0 24 24" aria-hidden="true">
						<path fill="currentColor" d="M19.365 9.863c.349 0 .63.285.63.631 0 .345-.281.63-.63.63H17.61v1.125h1.755c.349 0 .63.283.63.63 0 .344-.281.629-.63.629h-2.386c-.345 0-.627-.285-.627-.629V8.108c0-.345.282-.63.63-.63h2.386c.346 0 .627.285.627.63 0 .349-.281.63-.63.63H17.61v1.125h1.755zm-3.855 3.016c0 .27-.174.51-.432.596-.064.021-.133.031-.199.031-.211 0-.391-.09-.51-.25l-2.443-3.317v2.94c0 .344-.279.629-.631.629-.346 0-.626-.285-.626-.629V8.108c0-.27.173-.51.43-.595.06-.023.136-.033.194-.033.195 0 .375.104.495.254l2.462 3.33V8.108c0-.345.282-.63.63-.63.345 0 .63.285.63.63v4.771zm-5.741 0c0 .344-.282.629-.631.629-.345 0-.627-.285-.627-.629V8.108c0-.345.282-.63.63-.63.346 0 .628.285.628.63v4.771zm-2.466.629H4.917c-.345 0-.63-.285-.63-.629V8.108c0-.345.285-.63.63-.63.348 0 .63.285.63.63v4.141h1.756c.348 0 .629.283.629.63 0 .344-.282.629-.629.629M24 10.314C24 4.943 18.615.572 12 .572S0 4.943 0 10.314c0 4.811 4.27 8.842 10.035 9.608.391.082.923.258 1.058.59.12.301.079.766.038 1.08l-.164 1.02c-.045.301-.24 1.186 1.049.645 1.291-.539 6.916-4.078 9.436-6.975C23.176 14.393 24 12.458 24 10.314"/>
					</svg>
					<span>LINE</span>
				</a>
				<?php } else { ?>
				<button type="button" class="mo-social-btn mo-social-btn--line" data-mo-social-provider="LINE" aria-label="เข้าสู่ระบบด้วย LINE">
					<svg class="mo-social-btn__icon" viewBox="0 0 24 24" aria-hidden="true">
						<path fill="currentColor" d="M19.365 9.863c.349 0 .63.285.63.631 0 .345-.281.63-.63.63H17.61v1.125h1.755c.349 0 .63.283.63.63 0 .344-.281.629-.63.629h-2.386c-.345 0-.627-.285-.627-.629V8.108c0-.345.282-.63.63-.63h2.386c.346 0 .627.285.627.63 0 .349-.281.63-.63.63H17.61v1.125h1.755zm-3.855 3.016c0 .27-.174.51-.432.596-.064.021-.133.031-.199.031-.211 0-.391-.09-.51-.25l-2.443-3.317v2.94c0 .344-.279.629-.631.629-.346 0-.626-.285-.626-.629V8.108c0-.27.173-.51.43-.595.06-.023.136-.033.194-.033.195 0 .375.104.495.254l2.462 3.33V8.108c0-.345.282-.63.63-.63.345 0 .63.285.63.63v4.771zm-5.741 0c0 .344-.282.629-.631.629-.345 0-.627-.285-.627-.629V8.108c0-.345.282-.63.63-.63.346 0 .628.285.628.63v4.771zm-2.466.629H4.917c-.345 0-.63-.285-.63-.629V8.108c0-.345.285-.63.63-.63.348 0 .63.285.63.63v4.141h1.756c.348 0 .629.283.629.63 0 .344-.282.629-.629.629M24 10.314C24 4.943 18.615.572 12 .572S0 4.943 0 10.314c0 4.811 4.27 8.842 10.035 9.608.391.082.923.258 1.058.59.12.301.079.766.038 1.08l-.164 1.02c-.045.301-.24 1.186 1.049.645 1.291-.539 6.916-4.078 9.436-6.975C23.176 14.393 24 12.458 24 10.314"/>
					</svg>
					<span>LINE</span>
				</button>
				<?php } ?>
				<?php } ?>
			</div>

			<?php if ($__has_tg) { ?>
			<div class="mo-tg-collapse-panel text-center" id="<?=$__pfx;?>-tg-panel" hidden>
				<?php mo_telegram_render_login_widget($__telegram); ?>
			</div>
			<?php } ?>

			<div class="mo-social-notice" id="<?=$__pfx;?>-social-notice" role="status" aria-live="polite" hidden></div>
			<script>
			(function(){
				var grid = document.getElementById(<?=json_encode($__pfx . '-social-grid');?>);
				var notice = document.getElementById(<?=json_encode($__pfx . '-social-notice');?>);
				var tgPanel = document.getElementById(<?=json_encode($__pfx . '-tg-panel');?>);
				if (!grid || !notice) return;
				var tgBtn = grid.querySelector('[data-mo-social-provider="Telegram"]');
				grid.addEventListener('click', function(ev) {
					var btn = ev.target.closest('[data-mo-social-provider]');
					if (!btn) return;
					var provider = btn.getAttribute('data-mo-social-provider');
					if (provider === 'Telegram') {
						if (tgPanel) {
							var willOpen = tgPanel.hidden;
							tgPanel.hidden = !willOpen;
							btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
							btn.classList.toggle('is-active', willOpen);
							notice.hidden = true;
						} else {
							notice.textContent = 'ยังไม่ได้ตั้งค่า Telegram Bot ในระบบ (ติดต่อผู้ดูแลระบบ)';
							notice.hidden = false;
						}
						return;
					}
					if (tgPanel && !tgPanel.hidden) {
						tgPanel.hidden = true;
						if (tgBtn) {
							tgBtn.setAttribute('aria-expanded', 'false');
							tgBtn.classList.remove('is-active');
						}
					}
					notice.textContent = 'ผู้ดูแลระบบยังไม่ได้ตั้งค่าเปิดใช้งานเข้าสู่ระบบด้วย ' + provider;
					notice.hidden = false;
				});
			})();
			</script>
			<?php } ?>

			<?php if ($__show_links) { ?>
			<div class="mo-login-links">
				<a href="?name=user&amp;file=nopass">ลืมรหัสผ่าน?</a>
			</div>
			<?php } ?>
		</div>
	</div>
</div>
<?php unset($mo_login_opts, $__opt, $__action, $__form_name, $__onsubmit, $__title, $__subtitle, $__error, $__show_links, $__telegram, $__social_login, $__has_tg, $__gg_ready, $__ln_ready, $__social_ret, $__show_tg_btn, $__social_cols, $__standalone, $__pfx, $__cap_src, $__wrap_cls); ?>
