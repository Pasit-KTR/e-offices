<?php
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);

$mo_msg = '';
$mo_err = '';
$admin_actor = (string)($_SESSION['admin_user'] ?? 'admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_saraban_mode'])) {
	if (mo_form_token_ok('toggle_saraban_mode', isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
		$new_state = (isset($_POST['saraban_open']) && $_POST['saraban_open'] === '1');
		mo_set_saraban_open($new_state);
		$mo_msg = $new_state ? 'เปิดระบบบันทึกข้อมูลสารบรรณตามปกติแล้ว' : 'ปิดระบบบันทึกข้อมูลสารบรรณ (โหมดดูอย่างเดียว) แล้ว';
	} else {
		$mo_err = 'แบบฟอร์มหมดอายุ กรุณาลองใหม่อีกครั้ง';
	}
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_turnstile_cfg'])) {
	if (mo_form_token_ok('save_turnstile_cfg', isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
		$ts_res = mo_turnstile_save_config($_POST);
		if (!empty($ts_res['ok'])) {
			if (!empty($_POST['ts_enabled'])) {
				mo_set_captcha_open(false); // ปิด CAPTCHA ภาพเดิมอัตโนมัติเมื่อเปิด Turnstile
			}
			$mo_msg = $ts_res['message'];
			mo_sec_audit_log('security_config', $admin_actor, 'อัปเดต Cloudflare Turnstile (enabled=' . (!empty($_POST['ts_enabled']) ? '1' : '0') . ')', 'admin');
		} else {
			$mo_err = $ts_res['error'];
		}
	} else {
		$mo_err = 'แบบฟอร์มหมดอายุ กรุณาลองใหม่อีกครั้ง';
	}
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_captcha_mode'])) {
	if (mo_form_token_ok('toggle_captcha_mode', isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
		$new_state = (isset($_POST['captcha_open']) && $_POST['captcha_open'] === '1');
		if (mo_set_captcha_open($new_state)) {
			$mo_msg = $new_state ? 'เปิดใช้งานระบบ CAPTCHA ภาพสำรองแล้ว' : 'ปิดใช้งานระบบ CAPTCHA ภาพสำรองแล้ว';
		} else {
			$mo_err = 'ไม่สามารถบันทึกสถานะ CAPTCHA ได้ กรุณาตรวจสอบสิทธิ์ไฟล์ includes/captcha_status.txt';
		}
	} else {
		$mo_err = 'แบบฟอร์มหมดอายุ กรุณาลองใหม่อีกครั้ง';
	}
}

$saraban_is_open = mo_is_saraban_open();
$saraban_csrf    = mo_form_token_new('toggle_saraban_mode');
$captcha_is_open = mo_is_captcha_open();
$captcha_csrf    = mo_form_token_new('toggle_captcha_mode');
$ts_cfg          = mo_turnstile_load_config();
$ts_ready        = mo_turnstile_is_ready();
$ts_csrf         = mo_form_token_new('save_turnstile_cfg');
$is_https        = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
$php_ver         = PHP_VERSION;
?>
<div class="container-lg py-3 px-2 px-md-3" style="max-width:960px;">
<?php
mo_ui_page_header(
	'ควบคุมระบบสารบรรณ / Cloudflare Turnstile & ความพร้อม Production',
	'เปิด-ปิดการบันทึกข้อมูลสารบรรณ ตั้งค่า Cloudflare Turnstile แทน CAPTCHA เดิม และตรวจสอบความพร้อมของเซิร์ฟเวอร์',
	array(
		array('label' => '← กลับหน้าจัดการระบบ', 'href' => 'index.php?name=admin&file=main', 'class' => 'btn-outline-secondary'),
	)
);
mo_ui_alert($mo_msg, 'success');
mo_ui_alert($mo_err, 'danger');
?>

	<div class="row g-3">
		<div class="col-12 col-md-5">
			<div class="card shadow-sm border h-100">
				<div class="card-body d-flex flex-column justify-content-between">
					<div>
						<h6 class="fw-bold mb-2">เมนูระบบสารบรรณอิเล็กทรอนิกส์</h6>
						<p class="small text-muted mb-2">เปิด-ปิดกล่องเมนูสำหรับบันทึกข้อมูล (เมื่อปิดจะดูรายงานได้อย่างเดียว)</p>
						<div class="mb-3">
							<?php if ($saraban_is_open) { ?>
								<span class="badge rounded-pill text-bg-success px-3 py-2">เปิดใช้งานปกติ (บันทึกข้อมูลได้)</span>
							<?php } else { ?>
								<span class="badge rounded-pill text-bg-danger px-3 py-2">ปิดการบันทึก (ดูอย่างเดียว)</span>
							<?php } ?>
						</div>
					</div>
					<form method="post" action="index.php?name=admin&amp;file=system_toggles" class="m-0">
						<input type="hidden" name="toggle_saraban_mode" value="1">
						<input type="hidden" name="csrf_token" value="<?=mo_e($saraban_csrf);?>">
						<?php if ($saraban_is_open) { ?>
							<input type="hidden" name="saraban_open" value="0">
							<button type="submit" class="btn btn-danger btn-sm fw-semibold" onclick="return confirm('ยืนยันการปิดระบบบันทึกข้อมูล (ให้ดูรายงานได้อย่างเดียว) ?');">ปิดระบบการบันทึก</button>
						<?php } else { ?>
							<input type="hidden" name="saraban_open" value="1">
							<button type="submit" class="btn btn-success btn-sm fw-semibold" onclick="return confirm('ยืนยันการเปิดระบบบันทึกข้อมูลตามปกติ ?');">เปิดระบบการบันทึกตามปกติ</button>
						<?php } ?>
					</form>
				</div>
			</div>
		</div>

		<div class="col-12 col-md-7">
			<div class="card shadow-sm border h-100">
				<div class="card-body">
					<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
						<h6 class="fw-bold mb-0">☁️ Cloudflare Turnstile (ใช้แทน CAPTCHA เดิม)</h6>
						<?php if ($ts_ready) { ?>
							<span class="badge rounded-pill text-bg-success px-3 py-2">เปิดใช้งาน Turnstile</span>
						<?php } elseif ($captcha_is_open) { ?>
							<span class="badge rounded-pill text-bg-warning text-dark px-3 py-2">ใช้ CAPTCHA ภาพเดิม</span>
						<?php } else { ?>
							<span class="badge rounded-pill text-bg-secondary px-3 py-2">ปิดการยืนยัน</span>
						<?php } ?>
					</div>
					<p class="small text-muted mb-3">ยืนยันตัวตนอัตโนมัติในหน้าเข้าสู่ระบบและแสดงความคิดเห็นโดยไม่ต้องกรอกตัวเลข (สร้างคีย์ฟรีได้ที่ Cloudflare Dashboard &rarr; Turnstile)</p>

					<form method="post" action="index.php?name=admin&amp;file=system_toggles" class="mb-3">
						<input type="hidden" name="save_turnstile_cfg" value="1">
						<input type="hidden" name="csrf_token" value="<?=mo_e($ts_csrf);?>">

						<div class="form-check form-switch mb-2">
							<input class="form-check-input" type="checkbox" role="switch" id="ts_enabled" name="ts_enabled" value="1"<?=$ts_cfg['enabled'] ? ' checked' : '';?>>
							<label class="form-check-label small fw-semibold" for="ts_enabled">เปิดใช้งาน Cloudflare Turnstile แทน CAPTCHA ภาพ</label>
						</div>

						<div class="row g-2 mb-2">
							<div class="col-12 col-sm-7">
								<label class="form-label small fw-semibold mb-1" for="ts_site_key">Site Key</label>
								<input id="ts_site_key" type="text" name="ts_site_key" class="form-control form-control-sm font-monospace" value="<?=mo_e($ts_cfg['site_key']);?>" placeholder="0x4AAAAAAA...">
							</div>
							<div class="col-12 col-sm-5">
								<label class="form-label small fw-semibold mb-1" for="ts_theme">ธีม Widget</label>
								<select id="ts_theme" name="ts_theme" class="form-select form-select-sm">
									<option value="auto"<?=$ts_cfg['theme'] === 'auto' ? ' selected' : '';?>>อัตโนมัติ (Auto)</option>
									<option value="light"<?=$ts_cfg['theme'] === 'light' ? ' selected' : '';?>>สว่าง (Light)</option>
									<option value="dark"<?=$ts_cfg['theme'] === 'dark' ? ' selected' : '';?>>มืด (Dark)</option>
								</select>
							</div>
						</div>

						<div class="mb-3">
							<label class="form-label small fw-semibold mb-1" for="ts_secret_key">Secret Key</label>
							<input id="ts_secret_key" type="password" name="ts_secret_key" class="form-control form-control-sm font-monospace" value="" autocomplete="new-password" placeholder="<?=$ts_cfg['secret_key'] !== '' ? 'บันทึก Secret Key ไว้แล้ว (เว้นว่างหากไม่เปลี่ยน)' : '0x4AAAAAAA...';?>">
						</div>

						<button type="submit" class="btn btn-primary btn-sm fw-semibold px-3">💾 บันทึกการตั้งค่า Turnstile</button>
					</form>

					<?php if (!$ts_ready) { ?>
					<div class="border-top pt-2 d-flex flex-wrap align-items-center justify-content-between gap-2">
						<span class="small text-muted">CAPTCHA ภาพแบบเดิม (สำรอง): <strong><?=$captcha_is_open ? 'เปิดอยู่' : 'ปิดอยู่';?></strong></span>
						<form method="post" action="index.php?name=admin&amp;file=system_toggles" class="m-0">
							<input type="hidden" name="toggle_captcha_mode" value="1">
							<input type="hidden" name="csrf_token" value="<?=mo_e($captcha_csrf);?>">
							<?php if ($captcha_is_open) { ?>
								<input type="hidden" name="captcha_open" value="0">
								<button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2" onclick="return confirm('ยืนยันการปิด CAPTCHA ภาพเดิม ?');">ปิด CAPTCHA เดิม</button>
							<?php } else { ?>
								<input type="hidden" name="captcha_open" value="1">
								<button type="submit" class="btn btn-outline-secondary btn-sm py-0 px-2" onclick="return confirm('ยืนยันการเปิด CAPTCHA ภาพเดิม ?');">เปิด CAPTCHA เดิม</button>
							<?php } ?>
						</form>
					</div>
					<?php } ?>
				</div>
			</div>
		</div>

		<div class="col-12">
			<div class="card shadow-sm border">
				<div class="card-header bg-light fw-bold">เช็กลิสต์ความพร้อมก่อนขึ้นใช้งานจริง (Production)</div>
				<div class="card-body small">
					<ul class="list-group list-group-flush">
						<li class="list-group-item d-flex flex-wrap justify-content-between align-items-center px-0">
							<div>
								<strong>1. การเชื่อมต่อ HTTPS (SSL)</strong>
								<div class="text-muted">จำเป็นสำหรับระบบลงเวลา GPS บนมือถือ (เบราว์เซอร์บล็อก GPS บน HTTP ยกเว้น localhost)</div>
							</div>
							<?php if ($is_https) { ?>
								<span class="badge rounded-pill text-bg-success">HTTPS พร้อมใช้งาน</span>
							<?php } else { ?>
								<span class="badge rounded-pill text-bg-warning text-dark">ยังเป็น HTTP (เปิด SSL เมื่อขึ้นเซิร์ฟเวอร์จริง)</span>
							<?php } ?>
						</li>
						<li class="list-group-item d-flex flex-wrap justify-content-between align-items-center px-0">
							<div>
								<strong>2. ดัชนีฐานข้อมูล (DB Index Optimization)</strong>
								<div class="text-muted">เพิ่ม Index ตารางเอกสารและลงเวลาเพื่อให้ค้นหาและโหลดรายงานได้รวดเร็ว</div>
							</div>
							<a href="?name=admin&amp;file=manage_years" class="btn btn-outline-primary btn-sm fw-semibold">ไปหน้าจัดการปี พ.ศ. / เร่งความเร็ว DB</a>
						</li>
						<li class="list-group-item d-flex flex-wrap justify-content-between align-items-center px-0">
							<div>
								<strong>3. สภาพแวดล้อมเซิร์ฟเวอร์</strong>
								<div class="text-muted">PHP <?=mo_e($php_ver);?> · Timezone: <?=mo_e(date_default_timezone_get());?> · ปีที่ใช้งาน: พ.ศ. <?=mo_e(MO_ACTIVE_YEAR);?> (<code><?=mo_e(DB_NAME);?></code>)</div>
							</div>
							<span class="badge rounded-pill text-bg-primary">ปกติ</span>
						</li>
					</ul>
				</div>
			</div>
		</div>
	</div>
</div>
