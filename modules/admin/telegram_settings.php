<?php
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);

require_once(dirname(dirname(dirname(__FILE__))) . '/includes/social_login.in.php');
require_once(dirname(dirname(dirname(__FILE__))) . '/includes/telegram_notify.in.php');

$mo_msg = '';
$mo_err = '';
$active_tab = isset($_GET['tab']) ? strtolower(trim((string)$_GET['tab'])) : 'telegram';
if (!in_array($active_tab, array('telegram', 'google', 'line'), true)) {
	$active_tab = 'telegram';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	if (isset($_POST['save_telegram_config'])) {
		$active_tab = 'telegram';
		if (mo_form_token_ok('save_telegram_config', isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
			$tg_enabled = (isset($_POST['tg_enabled']) && $_POST['tg_enabled'] === '1');
			$tg_token   = isset($_POST['tg_bot_token']) ? trim((string)$_POST['tg_bot_token']) : '';
			$tg_user    = isset($_POST['tg_bot_username']) ? trim((string)$_POST['tg_bot_username']) : '';
			$res_tg     = mo_telegram_save_config($tg_enabled, $tg_token, $tg_user);
			if (!empty($res_tg['ok'])) {
				$mo_msg = 'บันทึกการตั้งค่า Telegram Login เรียบร้อยแล้ว';
			} else {
				$mo_err = 'บันทึกการตั้งค่า Telegram ไม่สำเร็จ: ' . (!empty($res_tg['error']) ? $res_tg['error'] : 'ไม่สามารถบันทึกข้อมูลได้');
			}
		} else {
			$mo_err = 'แบบฟอร์มหมดอายุ กรุณาลองใหม่อีกครั้ง';
		}
	} elseif (isset($_POST['save_telegram_format'])) {
		$active_tab = 'telegram';
		if (mo_form_token_ok('save_telegram_format', isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
			$res_fmt = mo_tg_format_save($_POST);
			if (!empty($res_fmt['ok'])) {
				if (function_exists('mo_sec_audit_log')) {
					mo_sec_audit_log('telegram_format_save', (string)($_SESSION['admin_user'] ?? 'admin'), 'บันทึกรูปแบบข้อความแจ้งเตือน Telegram', 'admin');
				}
				$mo_msg = 'บันทึกรูปแบบข้อความแจ้งเตือน Telegram เรียบร้อยแล้ว';
			} else {
				$mo_err = 'บันทึกรูปแบบข้อความไม่สำเร็จ: ' . (!empty($res_fmt['error']) ? $res_fmt['error'] : 'ไม่สามารถบันทึกข้อมูลได้');
			}
		} else {
			$mo_err = 'แบบฟอร์มหมดอายุ กรุณาลองใหม่อีกครั้ง';
		}
	} elseif (isset($_POST['reset_telegram_format'])) {
		$active_tab = 'telegram';
		if (mo_form_token_ok('reset_telegram_format', isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
			$res_rst = mo_tg_format_reset();
			if (!empty($res_rst['ok'])) {
				if (function_exists('mo_sec_audit_log')) {
					mo_sec_audit_log('telegram_format_reset', (string)($_SESSION['admin_user'] ?? 'admin'), 'รีเซ็ตรูปแบบข้อความแจ้งเตือน Telegram เป็นค่าเริ่มต้น', 'admin');
				}
				$mo_msg = 'รีเซ็ตรูปแบบข้อความแจ้งเตือน Telegram เป็นค่าเริ่มต้นเรียบร้อยแล้ว';
			} else {
				$mo_err = 'รีเซ็ตรูปแบบข้อความไม่สำเร็จ: ' . (!empty($res_rst['error']) ? $res_rst['error'] : 'ไม่สามารถลบไฟล์ตั้งค่าได้');
			}
		} else {
			$mo_err = 'แบบฟอร์มหมดอายุ กรุณาลองใหม่อีกครั้ง';
		}
	} elseif (isset($_POST['save_google_config'])) {
		$active_tab = 'google';
		if (mo_form_token_ok('save_google_config', isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
			$res_gg = mo_social_save_provider('google', array(
				'enabled'        => (isset($_POST['gg_enabled']) && $_POST['gg_enabled'] === '1'),
				'client_id'      => isset($_POST['gg_client_id']) ? $_POST['gg_client_id'] : '',
				'client_secret'  => isset($_POST['gg_client_secret']) ? $_POST['gg_client_secret'] : '',
				'allowed_domain' => isset($_POST['gg_allowed_domain']) ? $_POST['gg_allowed_domain'] : '',
			));
			if (!empty($res_gg['ok'])) {
				$mo_msg = 'บันทึกการตั้งค่า Google Login เรียบร้อยแล้ว';
			} else {
				$mo_err = 'บันทึกการตั้งค่า Google ไม่สำเร็จ: ' . (!empty($res_gg['error']) ? $res_gg['error'] : 'ไม่สามารถบันทึกข้อมูลได้');
			}
		} else {
			$mo_err = 'แบบฟอร์มหมดอายุ กรุณาลองใหม่อีกครั้ง';
		}
	} elseif (isset($_POST['save_line_config'])) {
		$active_tab = 'line';
		if (mo_form_token_ok('save_line_config', isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
			$res_ln = mo_social_save_provider('line', array(
				'enabled'        => (isset($_POST['ln_enabled']) && $_POST['ln_enabled'] === '1'),
				'channel_id'     => isset($_POST['ln_channel_id']) ? $_POST['ln_channel_id'] : '',
				'channel_secret' => isset($_POST['ln_channel_secret']) ? $_POST['ln_channel_secret'] : '',
			));
			if (!empty($res_ln['ok'])) {
				$mo_msg = 'บันทึกการตั้งค่า LINE Login เรียบร้อยแล้ว';
			} else {
				$mo_err = 'บันทึกการตั้งค่า LINE ไม่สำเร็จ: ' . (!empty($res_ln['error']) ? $res_ln['error'] : 'ไม่สามารถบันทึกข้อมูลได้');
			}
		} else {
			$mo_err = 'แบบฟอร์มหมดอายุ กรุณาลองใหม่อีกครั้ง';
		}
	}
}

$tg_cfg          = mo_telegram_get_config(true);
$tg_stats        = mo_telegram_stats();
$tg_csrf         = mo_form_token_new('save_telegram_config');
$tg_ajax_csrf    = mo_csrf_token();
$tg_masked_token = mo_telegram_mask_token($tg_cfg['bot_token']);
$tg_is_active    = !empty($tg_cfg['schema_ready']) && $tg_cfg['enabled'] === 1 && $tg_cfg['bot_token'] !== '' && $tg_cfg['bot_username'] !== '';
$tg_fmt          = mo_tg_format_load(true);
$tg_fmt_cats     = mo_tg_format_category_list();
$tg_fmt_csrf     = mo_form_token_new('save_telegram_format');
$tg_rst_csrf     = mo_form_token_new('reset_telegram_format');

$social_cfg      = mo_social_load_config();
$social_stats    = mo_social_stats();
$gg_cfg          = $social_cfg['google'];
$ln_cfg          = $social_cfg['line'];
$gg_csrf         = mo_form_token_new('save_google_config');
$ln_csrf         = mo_form_token_new('save_line_config');
$gg_masked_sec   = mo_social_mask_secret($gg_cfg['client_secret']);
$ln_masked_sec   = mo_social_mask_secret($ln_cfg['channel_secret']);
$gg_is_active    = mo_social_is_ready('google');
$ln_is_active    = mo_social_is_ready('line');
$gg_callback_url = mo_social_callback_url('google');
$ln_callback_url = mo_social_callback_url('line');
?>
<div class="container-lg py-3 px-2 px-md-3" style="max-width:1120px;">
<?php
mo_ui_page_header(
	'ตั้งค่า Login ด้วย Social',
	'จัดการช่องทางเข้าสู่ระบบด้วย Telegram / Google / LINE และการเชื่อมต่อ API ทั้งหมดในหน้าเดียว',
	array(
		array('label' => '← กลับหน้าจัดการระบบ', 'href' => 'index.php?name=admin&file=main', 'class' => 'btn-outline-secondary'),
	)
);
mo_ui_alert($mo_msg, 'success');
mo_ui_alert($mo_err, 'danger');
?>

	<!-- แถบแท็บเลือกช่องทาง + สถานะรวม -->
	<div class="d-flex flex-wrap gap-2 mb-3" role="tablist" aria-label="เลือกช่องทางเข้าสู่ระบบ">
		<a href="index.php?name=admin&amp;file=telegram_settings&amp;tab=telegram"
		   class="btn btn-sm fw-semibold d-inline-flex align-items-center gap-2 px-3 py-2 rounded-3 <?=$active_tab === 'telegram' ? 'btn-primary shadow-sm' : 'btn-outline-secondary bg-white';?>"
		   style="<?=$active_tab === 'telegram' ? 'background:#229ed9 !important;border-color:#229ed9 !important;color:#fff !important;' : '';?>">
			<svg width="17" height="17" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M9.04 15.47l-.38 5.36c.54 0 .78-.23 1.06-.51l2.55-2.44 5.29 3.87c.97.53 1.66.25 1.92-.89l3.48-16.32h.01c.31-1.44-.52-2-1.46-1.65L1.11 10.62c-1.39.54-1.37 1.32-.24 1.67l5.22 1.63 12.12-7.58c.57-.38 1.09-.17.66.21"/></svg>
			<span>Telegram</span>
			<span class="badge rounded-pill <?=$tg_is_active ? 'text-bg-success' : 'text-bg-light text-secondary border';?>"><?=$tg_is_active ? 'เปิด' : 'ปิด';?></span>
		</a>

		<a href="index.php?name=admin&amp;file=telegram_settings&amp;tab=google"
		   class="btn btn-sm fw-semibold d-inline-flex align-items-center gap-2 px-3 py-2 rounded-3 <?=$active_tab === 'google' ? 'shadow-sm' : 'btn-outline-secondary bg-white';?>"
		   style="<?=$active_tab === 'google' ? 'background:#ffffff !important;border:2px solid #4285f4 !important;color:#202124 !important;' : '';?>">
			<svg width="17" height="17" viewBox="0 0 24 24" aria-hidden="true">
				<path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.19-2.27H12v4.51h6.47a5.54 5.54 0 0 1-2.4 3.63v3h3.88c2.27-2.09 3.54-5.17 3.54-8.87z"/>
				<path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.09A11.99 11.99 0 0 0 12 24z"/>
				<path fill="#FBBC05" d="M5.28 14.29A7.12 7.12 0 0 1 4.9 12c0-.79.14-1.56.38-2.29V6.62H1.29A11.99 11.99 0 0 0 0 12c0 1.94.46 3.77 1.29 5.38l3.99-3.09z"/>
				<path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0A11.99 11.99 0 0 0 1.29 6.62l3.99 3.09c.95-2.85 3.6-4.96 6.72-4.96z"/>
			</svg>
			<span>Google</span>
			<span class="badge rounded-pill <?=$gg_is_active ? 'text-bg-success' : 'text-bg-light text-secondary border';?>"><?=$gg_is_active ? 'เปิด' : 'ปิด';?></span>
		</a>

		<a href="index.php?name=admin&amp;file=telegram_settings&amp;tab=line"
		   class="btn btn-sm fw-semibold d-inline-flex align-items-center gap-2 px-3 py-2 rounded-3 <?=$active_tab === 'line' ? 'btn-success shadow-sm' : 'btn-outline-secondary bg-white';?>"
		   style="<?=$active_tab === 'line' ? 'background:#06c755 !important;border-color:#06c755 !important;color:#fff !important;' : '';?>">
			<svg width="17" height="17" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M19.365 9.863c.349 0 .63.285.63.631 0 .345-.281.63-.63.63H17.61v1.125h1.755c.349 0 .63.283.63.63 0 .344-.281.629-.63.629h-2.386c-.345 0-.627-.285-.627-.629V8.108c0-.345.282-.63.63-.63h2.386c.346 0 .627.285.627.63 0 .349-.281.63-.63.63H17.61v1.125h1.755zm-3.855 3.016c0 .27-.174.51-.432.596-.064.021-.133.031-.199.031-.211 0-.391-.09-.51-.25l-2.443-3.317v2.94c0 .344-.279.629-.631.629-.346 0-.626-.285-.626-.629V8.108c0-.27.173-.51.43-.595.06-.023.136-.033.194-.033.195 0 .375.104.495.254l2.462 3.33V8.108c0-.345.282-.63.63-.63.345 0 .63.285.63.63v4.771zm-5.741 0c0 .344-.282.629-.631.629-.345 0-.627-.285-.627-.629V8.108c0-.345.282-.63.63-.63.346 0 .628.285.628.63v4.771zm-2.466.629H4.917c-.345 0-.63-.285-.63-.629V8.108c0-.345.285-.63.63-.63.348 0 .63.285.63.63v4.141h1.756c.348 0 .629.283.629.63 0 .344-.282.629-.629.629M24 10.314C24 4.943 18.615.572 12 .572S0 4.943 0 10.314c0 4.811 4.27 8.842 10.035 9.608.391.082.923.258 1.058.59.12.301.079.766.038 1.08l-.164 1.02c-.045.301-.24 1.186 1.049.645 1.291-.539 6.916-4.078 9.436-6.975C23.176 14.393 24 12.458 24 10.314"/></svg>
			<span>LINE</span>
			<span class="badge rounded-pill <?=$ln_is_active ? 'text-bg-success' : 'text-bg-light text-secondary border';?>"><?=$ln_is_active ? 'เปิด' : 'ปิด';?></span>
		</a>
	</div>

<?php if ($active_tab === 'telegram') { ?>
<?php mo_ui_card_start('การเชื่อมต่อ Telegram Bot & การแจ้งเตือน'); ?>
	<div class="d-flex flex-wrap align-items-center gap-2 mb-3 small">
		<span>สถานะ:</span>
		<?php if ($tg_is_active) { ?>
			<span class="badge rounded-pill text-bg-success px-3 py-1">เปิดใช้งานแล้ว (@<?=mo_e($tg_cfg['bot_username']);?>)</span>
		<?php } else { ?>
			<span class="badge rounded-pill text-bg-secondary px-3 py-1">ยังไม่เปิดใช้งาน</span>
		<?php } ?>
		<span class="text-muted ms-md-2">ผู้ใช้ที่เชื่อมต่อแล้ว: <strong><?=intval($tg_stats['linked_total']);?></strong> คน (บุคลากร <?=intval($tg_stats['linked_user']);?>, โรงเรียน <?=intval($tg_stats['linked_usersch']);?>)</span>
	</div>
	<?php if (empty($tg_cfg['schema_ready']) && !empty($tg_cfg['error'])) { ?>
		<div class="alert alert-danger py-2 small"><?=mo_e($tg_cfg['error']);?></div>
	<?php } ?>

	<form method="post" action="index.php?name=admin&amp;file=telegram_settings&amp;tab=telegram" autocomplete="off">
		<input type="hidden" name="save_telegram_config" value="1">
		<input type="hidden" name="csrf_token" value="<?=mo_e($tg_csrf);?>">

		<div class="form-check form-switch mb-3">
			<input class="form-check-input" type="checkbox" role="switch" id="tg_enabled" name="tg_enabled" value="1"<?=($tg_cfg['enabled'] === 1) ? ' checked' : '';?>>
			<label class="form-check-label fw-semibold" for="tg_enabled">เปิดใช้งานระบบเข้าสู่ระบบด้วย Telegram บนหน้าแรกและหน้า Login</label>
		</div>

		<div class="mb-3">
			<label for="mo_tg_bot_token" class="form-label small fw-semibold">Bot Token (จาก @BotFather)</label>
			<input type="password" id="mo_tg_bot_token" name="tg_bot_token" value="" autocomplete="new-password" class="form-control font-monospace" placeholder="<?=mo_e($tg_masked_token !== '' ? 'บันทึกไว้แล้ว (' . $tg_masked_token . ') — เว้นว่างหากไม่ต้องการเปลี่ยน' : 'เช่น 123456789:AAHxxxxxxxxxxxxxxxxxxxxxxxxxxxx');?>">
		</div>

		<div class="mb-3">
			<label for="mo_tg_bot_username" class="form-label small fw-semibold">Bot Username (ไม่ต้องใส่ @)</label>
			<input type="text" id="mo_tg_bot_username" name="tg_bot_username" value="<?=mo_e($tg_cfg['bot_username']);?>" class="form-control" placeholder="เช่น EOfficeKanBot">
		</div>

		<div class="d-flex flex-wrap gap-2">
			<button type="submit" class="btn btn-primary fw-semibold px-4">บันทึกการตั้งค่า Telegram</button>
			<button type="button" id="mo_tg_btn_test_bot" class="btn btn-outline-secondary fw-semibold">ทดสอบการเชื่อมต่อ Bot (getMe)</button>
			<button type="button" id="mo_tg_btn_del_webhook" class="btn btn-danger fw-semibold" style="display:none;">ล้าง Webhook เพื่อใช้แบบ Polling</button>
		</div>
		<div id="mo_tg_admin_msg" class="mt-3 p-2 px-3 rounded small" style="display:none;"></div>
	</form>
<?php mo_ui_card_end(); ?>

<?php mo_ui_card_start('ตั้งค่ารูปแบบข้อความแจ้งเตือน Telegram (ทั้งหมด)'); ?>
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 small">
		<div class="text-muted">ปรับแต่งโครงสร้างข้อความ หัว-ท้ายข้อความ ชื่อปุ่มกด และเทมเพลตแยกตามหมวดหมู่ (ใช้ได้กับทุกโมดูลในระบบ)</div>
		<?php if (!empty($tg_fmt['updated_at'])) { ?>
			<span class="badge text-bg-light border text-secondary">อัปเดตล่าสุด: <?=mo_e($tg_fmt['updated_at']);?></span>
		<?php } ?>
	</div>

	<form id="mo_tg_fmt_form" method="post" action="index.php?name=admin&amp;file=telegram_settings&amp;tab=telegram" autocomplete="off">
		<input type="hidden" name="save_telegram_format" value="1">
		<input type="hidden" name="csrf_token" value="<?=mo_e($tg_fmt_csrf);?>">

		<div class="row g-3">
			<!-- คอลัมน์ซ้าย: ตัวเลือกการตั้งค่า -->
			<div class="col-12 col-lg-7">
				<div class="row g-2 mb-3">
					<div class="col-12 col-md-6">
						<label for="tg_fmt_header" class="form-label small fw-semibold mb-1">ข้อความส่วนหัว (Header)</label>
						<input type="text" id="tg_fmt_header" name="header_text" value="<?=mo_e($tg_fmt['header_text']);?>" class="form-control form-control-sm" placeholder="เช่น 📢 ระบบสารบรรณอิเล็กทรอนิกส์">
					</div>
					<div class="col-12 col-md-6">
						<label for="tg_fmt_footer" class="form-label small fw-semibold mb-1">ข้อความส่วนท้าย (Footer)</label>
						<input type="text" id="tg_fmt_footer" name="footer_text" value="<?=mo_e($tg_fmt['footer_text']);?>" class="form-control form-control-sm" placeholder="เช่น สพม.กาญจนบุรี">
					</div>
				</div>

				<div class="border rounded-3 p-3 bg-light mb-3">
					<div class="row g-2 align-items-center mb-2">
						<div class="col-12 col-sm-6">
							<div class="form-check form-switch m-0">
								<input class="form-check-input" type="checkbox" role="switch" id="tg_fmt_show_actor" name="show_actor" value="1"<?=!empty($tg_fmt['show_actor']) ? ' checked' : '';?>>
								<label class="form-check-label small fw-semibold" for="tg_fmt_show_actor">แสดงชื่อผู้ดำเนินการ</label>
							</div>
						</div>
						<div class="col-12 col-sm-6">
							<input type="text" id="tg_fmt_actor_prefix" name="actor_prefix" value="<?=mo_e($tg_fmt['actor_prefix']);?>" class="form-control form-control-sm" placeholder="คำนำหน้า เช่น โดย: ">
						</div>
					</div>

					<div class="row g-2 align-items-center mb-2">
						<div class="col-12 col-sm-6">
							<div class="form-check form-switch m-0">
								<input class="form-check-input" type="checkbox" role="switch" id="tg_fmt_show_link_text" name="show_link_text" value="1"<?=!empty($tg_fmt['show_link_text']) ? ' checked' : '';?>>
								<label class="form-check-label small fw-semibold" for="tg_fmt_show_link_text">แสดงข้อความลิงก์ในแชท</label>
							</div>
						</div>
						<div class="col-12 col-sm-6">
							<input type="text" id="tg_fmt_link_label" name="link_label" value="<?=mo_e($tg_fmt['link_label']);?>" class="form-control form-control-sm" placeholder="ข้อความลิงก์">
						</div>
					</div>

					<div class="row g-2 align-items-center mb-2">
						<div class="col-12 col-sm-6">
							<div class="form-check form-switch m-0">
								<input class="form-check-input" type="checkbox" role="switch" id="tg_fmt_show_btn" name="show_inline_button" value="1"<?=!empty($tg_fmt['show_inline_button']) ? ' checked' : '';?>>
								<label class="form-check-label small fw-semibold" for="tg_fmt_show_btn">แสดงปุ่มกดเปิดเอกสาร (Inline Button)</label>
							</div>
						</div>
						<div class="col-12 col-sm-6">
							<input type="text" id="tg_fmt_btn_label" name="button_label" value="<?=mo_e($tg_fmt['button_label']);?>" class="form-control form-control-sm" placeholder="ข้อความบนปุ่มกด">
						</div>
					</div>

					<div class="row g-2 align-items-center">
						<div class="col-12 col-sm-6">
							<label for="tg_fmt_maxlen" class="form-label small fw-semibold m-0">จำกัดความยาวรายละเอียด (ตัวอักษร)</label>
						</div>
						<div class="col-12 col-sm-6">
							<input type="number" id="tg_fmt_maxlen" name="max_detail_len" value="<?=intval($tg_fmt['max_detail_len']);?>" min="40" max="600" class="form-control form-control-sm">
						</div>
					</div>
				</div>

				<div class="mb-3">
					<div class="d-flex flex-wrap justify-content-between align-items-center gap-1 mb-1">
						<label for="tg_fmt_default_tpl" class="form-label small fw-semibold mb-0">เทมเพลตข้อความหลัก (ใช้ทุกหมวดหมู่)</label>
						<span class="small text-muted">รองรับ HTML: <code>&lt;b&gt;</code> <code>&lt;i&gt;</code> <code>&lt;u&gt;</code> <code>&lt;code&gt;</code></span>
					</div>
					<textarea id="tg_fmt_default_tpl" name="default_template" rows="6" class="form-control form-control-sm font-monospace"><?=mo_e($tg_fmt['default_template']);?></textarea>
					<div class="d-flex flex-wrap gap-1 mt-2">
						<span class="small text-muted me-1 align-self-center">แทรกตัวแปร:</span>
						<?php
						$tg_vars_help = array('{header}', '{title}', '{details}', '{actor}', '{actor_name}', '{link}', '{url}', '{category}', '{org}', '{datetime}', '{footer}');
						foreach ($tg_vars_help as $vh) {
						?>
							<button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 font-monospace mo-tg-ins-var" data-var="<?=mo_e($vh);?>"><?=mo_e($vh);?></button>
						<?php } ?>
					</div>
				</div>

				<!-- เทมเพลตเฉพาะรายหมวดหมู่ (เรียงชิดซ้ายในคอลัมน์ซ้าย) -->
				<details class="border rounded-3 p-3 bg-light text-start">
					<summary class="fw-semibold small text-primary" style="cursor: pointer;">
						กำหนดเทมเพลตเฉพาะรายหมวดหมู่ (<?=count($tg_fmt_cats);?> หมวดหมู่ — เว้นว่างเพื่อใช้เทมเพลตหลัก)
					</summary>
					<div class="row g-3 mt-2 text-start">
						<?php foreach ($tg_fmt_cats as $ck => $cinfo) {
							$cval = isset($tg_fmt['category_templates'][$ck]) ? $tg_fmt['category_templates'][$ck] : '';
						?>
							<div class="col-12 col-md-6 text-start">
								<label for="tg_cat_tpl_<?=mo_e($ck);?>" class="form-label small fw-semibold mb-1 d-block text-start">
									<?=$cinfo['icon'];?> <?=mo_e($cinfo['label']);?> <code class="text-muted fw-normal"><?=mo_e($ck);?></code>
								</label>
								<textarea id="tg_cat_tpl_<?=mo_e($ck);?>" name="category_templates[<?=mo_e($ck);?>]" rows="3" class="form-control form-control-sm font-monospace mo-tg-cat-tpl" data-cat-key="<?=mo_e($ck);?>" data-cat-label="<?=mo_e($cinfo['icon'] . ' ' . $cinfo['label']);?>" placeholder="เว้นว่างเพื่อใช้เทมเพลตหลัก"><?=mo_e($cval);?></textarea>
							</div>
						<?php } ?>
					</div>
				</details>
			</div>

			<!-- คอลัมน์ขวา: ตัวอย่างข้อความสด (Live Preview) -->
			<div class="col-12 col-lg-5">
				<div class="border rounded-3 p-3 d-flex flex-column" style="position: sticky; top: 1rem; background: linear-gradient(135deg, #d7e8f7 0%, #e7f0dc 100%);">
					<div class="small fw-bold text-dark mb-2 d-flex flex-wrap align-items-center justify-content-between gap-1">
						<span class="d-inline-flex align-items-center gap-1">
							<svg width="15" height="15" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M16 8c0 3.866-3.582 7-8 7a9 9 0 0 1-2.347-.306c-.584.296-1.925.864-4.181 1.234-.2.032-.352-.176-.273-.362.354-.836.674-1.95.77-2.966C.744 11.37 0 9.76 0 8c0-3.866 3.582-7 8-7s8 3.134 8 7"/></svg>
							<span>ตัวอย่างข้อความแจ้งเตือน (Live Preview)</span>
						</span>
						<span id="mo_tg_preview_target" class="badge text-bg-light border text-secondary">เทมเพลตหลัก</span>
					</div>
					<div class="bg-white rounded-3 p-3 shadow-sm small" style="line-height: 1.5; white-space: pre-wrap; word-break: break-word;">
						<div id="mo_tg_preview_body"></div>
					</div>
					<div id="mo_tg_preview_btn_wrap" class="mt-2">
						<div id="mo_tg_preview_btn" class="text-center text-white fw-semibold small py-2 px-3 rounded-3 shadow-sm" style="background: rgba(34, 158, 217, 0.9);"></div>
					</div>
					<div class="small text-muted pt-2" style="font-size: 0.75rem;">
						* คลิกที่ช่องเทมเพลตหมวดหมู่ด้านซ้ายเพื่อดูตัวอย่างและแทรกตัวแปรได้ทันที
					</div>
				</div>
			</div>
		</div>

		<div class="d-flex flex-wrap gap-2 mt-3">
			<button type="submit" class="btn btn-primary fw-semibold px-4">บันทึกรูปแบบข้อความ</button>
			<button type="button" id="mo_tg_btn_test_fmt" class="btn btn-outline-primary fw-semibold">ทดสอบส่งเข้า Telegram ของฉัน</button>
			<button type="submit" form="mo_tg_fmt_reset_form" class="btn btn-outline-danger fw-semibold">รีเซ็ตเป็นค่าเริ่มต้น</button>
		</div>
		<div id="mo_tg_fmt_test_msg" class="mt-3 p-2 px-3 rounded small" style="display:none;"></div>
	</form>
	<form id="mo_tg_fmt_reset_form" method="post" action="index.php?name=admin&amp;file=telegram_settings&amp;tab=telegram" onsubmit="return confirm('ยืนยันรีเซ็ตรูปแบบข้อความแจ้งเตือน Telegram ทั้งหมดเป็นค่าเริ่มต้น?');">
		<input type="hidden" name="reset_telegram_format" value="1">
		<input type="hidden" name="csrf_token" value="<?=mo_e($tg_rst_csrf);?>">
	</form>
<?php mo_ui_card_end(); ?>

<?php } elseif ($active_tab === 'google') { ?>
<?php mo_ui_card_start('การเชื่อมต่อ Google Login (OAuth 2.0)'); ?>
	<div class="d-flex flex-wrap align-items-center gap-2 mb-3 small">
		<span>สถานะ:</span>
		<?php if ($gg_is_active) { ?>
			<span class="badge rounded-pill text-bg-success px-3 py-1">บันทึกและเปิดใช้งานแล้ว</span>
		<?php } else { ?>
			<span class="badge rounded-pill text-bg-secondary px-3 py-1">ยังไม่เปิดใช้งาน</span>
		<?php } ?>
		<span class="text-muted ms-md-2">ผู้ใช้ที่เชื่อมต่อแล้ว: <strong><?=intval($social_stats['google']['total']);?></strong> คน (บุคลากร <?=intval($social_stats['google']['user']);?>, โรงเรียน <?=intval($social_stats['google']['usersch']);?>)</span>
		<?php if ($gg_cfg['updated_at'] !== '') { ?>
			<span class="text-muted ms-md-2">อัปเดตล่าสุด: <strong><?=mo_e($gg_cfg['updated_at']);?></strong></span>
		<?php } ?>
	</div>

	<form method="post" action="index.php?name=admin&amp;file=telegram_settings&amp;tab=google" autocomplete="off">
		<input type="hidden" name="save_google_config" value="1">
		<input type="hidden" name="csrf_token" value="<?=mo_e($gg_csrf);?>">

		<div class="form-check form-switch mb-3">
			<input class="form-check-input" type="checkbox" role="switch" id="gg_enabled" name="gg_enabled" value="1"<?=!empty($gg_cfg['enabled']) ? ' checked' : '';?>>
			<label class="form-check-label fw-semibold" for="gg_enabled">เปิดใช้งานปุ่มเข้าสู่ระบบด้วย Google บนหน้า Login</label>
		</div>

		<div class="mb-3">
			<label for="gg_client_id" class="form-label small fw-semibold">Google Client ID</label>
			<input type="text" id="gg_client_id" name="gg_client_id" value="<?=mo_e($gg_cfg['client_id']);?>" class="form-control font-monospace" placeholder="เช่น 1234567890-xxxxxxxxxxxxxxxx.apps.googleusercontent.com">
		</div>

		<div class="mb-3">
			<label for="gg_client_secret" class="form-label small fw-semibold">Google Client Secret</label>
			<input type="password" id="gg_client_secret" name="gg_client_secret" value="" autocomplete="new-password" class="form-control font-monospace" placeholder="<?=mo_e($gg_masked_sec !== '' ? 'บันทึกไว้แล้ว (' . $gg_masked_sec . ') — เว้นว่างหากไม่ต้องการเปลี่ยน' : 'เช่น GOCSPX-xxxxxxxxxxxxxxxxxxxxxxxx');?>">
		</div>

		<div class="mb-3">
			<label for="gg_allowed_domain" class="form-label small fw-semibold">จำกัดโดเมนอีเมลองค์กร (ไม่บังคับ)</label>
			<input type="text" id="gg_allowed_domain" name="gg_allowed_domain" value="<?=mo_e($gg_cfg['allowed_domain']);?>" class="form-control" placeholder="เช่น sesaok.go.th (เว้นว่างหากอนุญาตทุกบัญชี Gmail)">
			<div class="form-text">หากระบุโดเมน ระบบจะอนุญาตเฉพาะบัญชี Google ที่ลงท้ายด้วยโดเมนนี้เท่านั้น</div>
		</div>

		<div class="mb-3 p-3 rounded-3 bg-light border">
			<label for="gg_callback_url" class="form-label small fw-semibold mb-1">Authorized Redirect URI (นำไปวางใน Google Cloud Console)</label>
			<div class="input-group input-group-sm">
				<input type="text" id="gg_callback_url" class="form-control font-monospace bg-white" value="<?=mo_e($gg_callback_url);?>" readonly onclick="this.select();">
				<button type="button" class="btn btn-outline-secondary fw-semibold" data-mo-copy-target="gg_callback_url">คัดลอก</button>
			</div>
			<div class="small text-muted mt-2">
				ขั้นตอนตั้งค่า: เข้า <strong>Google Cloud Console</strong> → <em>APIs &amp; Services</em> → <em>Credentials</em> → สร้าง <strong>OAuth 2.0 Client ID (Web application)</strong> แล้ววาง Redirect URI ด้านบน
			</div>
		</div>

		<div class="d-flex flex-wrap gap-2">
			<button type="submit" class="btn btn-primary fw-semibold px-4">บันทึกการตั้งค่า Google</button>
		</div>
	</form>
<?php mo_ui_card_end(); ?>

<?php } elseif ($active_tab === 'line') { ?>
<?php mo_ui_card_start('การเชื่อมต่อ LINE Login (OAuth 2.0)'); ?>
	<div class="d-flex flex-wrap align-items-center gap-2 mb-3 small">
		<span>สถานะ:</span>
		<?php if ($ln_is_active) { ?>
			<span class="badge rounded-pill text-bg-success px-3 py-1">บันทึกและเปิดใช้งานแล้ว</span>
		<?php } else { ?>
			<span class="badge rounded-pill text-bg-secondary px-3 py-1">ยังไม่เปิดใช้งาน</span>
		<?php } ?>
		<span class="text-muted ms-md-2">ผู้ใช้ที่เชื่อมต่อแล้ว: <strong><?=intval($social_stats['line']['total']);?></strong> คน (บุคลากร <?=intval($social_stats['line']['user']);?>, โรงเรียน <?=intval($social_stats['line']['usersch']);?>)</span>
		<?php if ($ln_cfg['updated_at'] !== '') { ?>
			<span class="text-muted ms-md-2">อัปเดตล่าสุด: <strong><?=mo_e($ln_cfg['updated_at']);?></strong></span>
		<?php } ?>
	</div>

	<form method="post" action="index.php?name=admin&amp;file=telegram_settings&amp;tab=line" autocomplete="off">
		<input type="hidden" name="save_line_config" value="1">
		<input type="hidden" name="csrf_token" value="<?=mo_e($ln_csrf);?>">

		<div class="form-check form-switch mb-3">
			<input class="form-check-input" type="checkbox" role="switch" id="ln_enabled" name="ln_enabled" value="1"<?=!empty($ln_cfg['enabled']) ? ' checked' : '';?>>
			<label class="form-check-label fw-semibold" for="ln_enabled">เปิดใช้งานปุ่มเข้าสู่ระบบด้วย LINE บนหน้า Login</label>
		</div>

		<div class="mb-3">
			<label for="ln_channel_id" class="form-label small fw-semibold">LINE Channel ID</label>
			<input type="text" id="ln_channel_id" name="ln_channel_id" value="<?=mo_e($ln_cfg['channel_id']);?>" class="form-control font-monospace" placeholder="เช่น 2001234567">
		</div>

		<div class="mb-3">
			<label for="ln_channel_secret" class="form-label small fw-semibold">LINE Channel Secret</label>
			<input type="password" id="ln_channel_secret" name="ln_channel_secret" value="" autocomplete="new-password" class="form-control font-monospace" placeholder="<?=mo_e($ln_masked_sec !== '' ? 'บันทึกไว้แล้ว (' . $ln_masked_sec . ') — เว้นว่างหากไม่ต้องการเปลี่ยน' : 'เช่น a1b2c3d4e5f60718293a4b5c6d7e8f90');?>">
		</div>

		<div class="mb-3 p-3 rounded-3 bg-light border">
			<label for="ln_callback_url" class="form-label small fw-semibold mb-1">Callback URL (นำไปวางใน LINE Developers Console)</label>
			<div class="input-group input-group-sm">
				<input type="text" id="ln_callback_url" class="form-control font-monospace bg-white" value="<?=mo_e($ln_callback_url);?>" readonly onclick="this.select();">
				<button type="button" class="btn btn-outline-secondary fw-semibold" data-mo-copy-target="ln_callback_url">คัดลอก</button>
			</div>
			<div class="small text-muted mt-2">
				ขั้นตอนตั้งค่า: เข้า <strong>LINE Developers Console</strong> → สร้าง <strong>LINE Login Channel</strong> → ไปที่แท็บ <em>LINE Login</em> → วาง Callback URL ด้านบน และเปลี่ยนสถานะ Channel จาก <em>Developing</em> เป็น <strong>Published</strong>
			</div>
		</div>

		<div class="d-flex flex-wrap gap-2">
			<button type="submit" class="btn btn-success fw-semibold px-4" style="background:#06c755 !important;border-color:#06c755 !important;">บันทึกการตั้งค่า LINE</button>
		</div>
	</form>
<?php mo_ui_card_end(); ?>
<?php } ?>
</div>

<script>
(function(){
	// ปุ่มคัดลอก Callback / Redirect URI
	document.querySelectorAll('[data-mo-copy-target]').forEach(function(btn){
		btn.addEventListener('click', function(){
			var id = btn.getAttribute('data-mo-copy-target');
			var inp = document.getElementById(id);
			if (!inp) return;
			inp.select();
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(inp.value).then(function(){
					var orig = btn.textContent;
					btn.textContent = 'คัดลอกแล้ว!';
					setTimeout(function(){ btn.textContent = orig; }, 1600);
				}).catch(function(){ document.execCommand('copy'); });
			} else {
				document.execCommand('copy');
			}
		});
	});

	// ทดสอบเชื่อมต่อ Telegram Bot (getMe) และล้าง Webhook
	var csrf = <?=json_encode($tg_ajax_csrf);?>;
	var tokenInput = document.getElementById('mo_tg_bot_token');
	var userInput = document.getElementById('mo_tg_bot_username');
	var btnTest = document.getElementById('mo_tg_btn_test_bot');
	var btnDelWh = document.getElementById('mo_tg_btn_del_webhook');
	var msgBox = document.getElementById('mo_tg_admin_msg');
	if (!btnTest || !msgBox) return;

	function showMsg(txt, ok) {
		msgBox.style.display = 'block';
		msgBox.style.background = ok ? '#dcfce7' : '#fee2e2';
		msgBox.style.color = ok ? '#166534' : '#991b1b';
		msgBox.textContent = txt;
	}
	function postAdmin(act) {
		var fd = new FormData();
		fd.append('tg_action', act);
		fd.append('csrf_token', csrf);
		fd.append('bot_token', tokenInput ? tokenInput.value.trim() : '');
		return fetch('telegram_auth.php', { method: 'POST', credentials: 'same-origin', body: fd })
			.then(function(r){ return r.json(); });
	}
	btnTest.addEventListener('click', function(){
		msgBox.style.display = 'block';
		msgBox.style.background = '#e0f2fe';
		msgBox.style.color = '#075985';
		msgBox.textContent = 'กำลังทดสอบเชื่อมต่อ Telegram API...';
		postAdmin('admin_test_bot').then(function(res){
			if (res && res.ok) {
				if (res.bot_username && userInput) userInput.value = res.bot_username;
				var info = 'เชื่อมต่อสำเร็จ: ' + (res.bot_name || '') + ' (@' + (res.bot_username || '') + ')';
				if (res.has_webhook) {
					info += ' — คำเตือน: บอทนี้มี Webhook ค้างอยู่ (' + res.webhook_url + ') กรุณากด "ล้าง Webhook"';
					if (btnDelWh) btnDelWh.style.display = '';
					showMsg(info, false);
				} else {
					if (btnDelWh) btnDelWh.style.display = 'none';
					showMsg(info + ' (พร้อมใช้งานแบบ Polling แล้ว)', true);
				}
			} else {
				showMsg((res && res.error) ? res.error : 'ทดสอบการเชื่อมต่อไม่สำเร็จ', false);
			}
		}).catch(function(){ showMsg('ไม่สามารถติดต่อเซิร์ฟเวอร์ได้', false); });
	});
	if (btnDelWh) {
		btnDelWh.addEventListener('click', function(){
			postAdmin('admin_delete_webhook').then(function(res){
				if (res && res.ok) {
					btnDelWh.style.display = 'none';
					showMsg(res.message || 'ล้าง Webhook เรียบร้อยแล้ว', true);
				} else {
					showMsg((res && res.error) ? res.error : 'ล้าง Webhook ไม่สำเร็จ', false);
				}
			}).catch(function(){ showMsg('ไม่สามารถติดต่อเซิร์ฟเวอร์ได้', false); });
		});
	}
})();

(function(){
	var tplInput  = document.getElementById('tg_fmt_default_tpl');
	var pvBody    = document.getElementById('mo_tg_preview_body');
	var pvTarget  = document.getElementById('mo_tg_preview_target');
	var pvBtnWrap = document.getElementById('mo_tg_preview_btn_wrap');
	var pvBtn     = document.getElementById('mo_tg_preview_btn');
	if (!tplInput || !pvBody) return;

	var elHeader  = document.getElementById('tg_fmt_header');
	var elFooter  = document.getElementById('tg_fmt_footer');
	var elShowAct = document.getElementById('tg_fmt_show_actor');
	var elActPre  = document.getElementById('tg_fmt_actor_prefix');
	var elShowLnk = document.getElementById('tg_fmt_show_link_text');
	var elLnkLbl  = document.getElementById('tg_fmt_link_label');
	var elShowBtn = document.getElementById('tg_fmt_show_btn');
	var elBtnLbl  = document.getElementById('tg_fmt_btn_label');
	var elMaxLen  = document.getElementById('tg_fmt_maxlen');
	var activeEditor = tplInput;

	function escHtml(s) {
		return String(s || '')
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;');
	}
	function allowTgTags(raw) {
		var tags = [];
		var out = String(raw || '').replace(/<\/?(b|i|u|s|code)\s*>/gi, function(m, t){
			var idx = tags.length;
			var close = m.indexOf('</') === 0;
			tags.push(close ? ('</' + t.toLowerCase() + '>') : ('<' + t.toLowerCase() + '>'));
			return '__TG_TAG_' + idx + '__';
		});
		out = escHtml(out);
		for (var i = 0; i < tags.length; i++) {
			out = out.split('__TG_TAG_' + i + '__').join(tags[i]);
		}
		return out;
	}
	function renderPreview() {
		var maxLen = Math.max(40, Math.min(600, parseInt(elMaxLen ? elMaxLen.value : 160, 10) || 160));
		var isCat = activeEditor && activeEditor.classList && activeEditor.classList.contains('mo-tg-cat-tpl');
		var catLabel = isCat ? (activeEditor.getAttribute('data-cat-label') || 'เฉพาะหมวดหมู่') : 'หนังสือรับราชการเข้า';
		var catKey = isCat ? (activeEditor.getAttribute('data-cat-key') || 'tkk2') : 'tkk2';

		if (pvTarget) {
			if (isCat) {
				var usingFallback = activeEditor.value.trim() === '';
				pvTarget.textContent = catLabel + (usingFallback ? ' (ใช้เทมเพลตหลัก)' : '');
			} else {
				pvTarget.textContent = 'เทมเพลตหลัก';
			}
		}

		var rawTpl = (isCat && activeEditor.value.trim() !== '') ? activeEditor.value : (tplInput.value || '');
		var sampleTitle = isCat ? (catLabel + ' (ตัวอย่างแจ้งเตือน)') : '📥 มีหนังสือรับราชการใหม่ส่งถึงคุณ';
		var sampleDetail = 'เรื่อง: ขอเชิญประชุมผู้บริหารสถานศึกษา ประจำเดือนธันวาคม ๒๕๖๙ ณ ห้องประชุมสำนักงานเขตพื้นที่การศึกษา';
		if (sampleDetail.length > maxLen) {
			sampleDetail = sampleDetail.slice(0, maxLen) + '…';
		}
		var actorLine = (elShowAct && elShowAct.checked)
			? (escHtml(elActPre ? elActPre.value : 'โดย: ') + 'นายสมชาย ใจดี')
			: '';
		var lnkText = (elLnkLbl && elLnkLbl.value.trim()) ? elLnkLbl.value.trim() : '🔗 เปิดดูเอกสารในระบบ';
		var linkLine = (elShowLnk && elShowLnk.checked)
			? ('<a href="#preview" onclick="return false;">' + escHtml(lnkText) + '</a>')
			: '';
		var orgName = <?=json_encode(defined('WEB_TITLE') ? trim(strip_tags((string)WEB_TITLE)) : 'E-Office', JSON_UNESCAPED_UNICODE);?>;

		var html = allowTgTags(rawTpl);
		var map = {
			'{header}': escHtml(elHeader ? elHeader.value.trim() : ''),
			'{footer}': escHtml(elFooter ? elFooter.value.trim() : ''),
			'{title}': escHtml(sampleTitle),
			'{details}': escHtml(sampleDetail),
			'{actor}': actorLine,
			'{actor_name}': 'นายสมชาย ใจดี',
			'{link}': linkLine,
			'{url}': 'https://e-office.sesaok.go.th/index.php?name=' + escHtml(catKey) + '&amp;id=123',
			'{category}': escHtml(catLabel),
			'{org}': escHtml(orgName),
			'{datetime}': '7 ธ.ค. 2569 19:20'
		};
		Object.keys(map).forEach(function(k){
			html = html.split(k).join(map[k]);
		});
		html = html.replace(/[ \t]+\n/g, '\n').replace(/\n{3,}/g, '\n\n').trim();
		pvBody.innerHTML = html;

		if (pvBtnWrap && pvBtn) {
			if (elShowBtn && elShowBtn.checked) {
				pvBtnWrap.style.display = '';
				pvBtn.textContent = (elBtnLbl && elBtnLbl.value.trim()) ? elBtnLbl.value.trim() : '🔗 เปิดดูเอกสารในระบบ';
			} else {
				pvBtnWrap.style.display = 'none';
			}
		}
	}

	[tplInput, elHeader, elFooter, elShowAct, elActPre, elShowLnk, elLnkLbl, elShowBtn, elBtnLbl, elMaxLen].forEach(function(el){
		if (!el) return;
		el.addEventListener('input', renderPreview);
		el.addEventListener('change', renderPreview);
	});
	tplInput.addEventListener('focus', function(){
		activeEditor = tplInput;
		renderPreview();
	});
	document.querySelectorAll('.mo-tg-cat-tpl').forEach(function(ta){
		ta.addEventListener('focus', function(){
			activeEditor = ta;
			renderPreview();
		});
		ta.addEventListener('input', function(){
			activeEditor = ta;
			renderPreview();
		});
	});
	document.querySelectorAll('.mo-tg-ins-var').forEach(function(btn){
		btn.addEventListener('click', function(){
			var target = activeEditor || tplInput;
			var v = btn.getAttribute('data-var') || '';
			var start = target.selectionStart || 0;
			var end = target.selectionEnd || 0;
			var val = target.value;
			target.value = val.slice(0, start) + v + val.slice(end);
			target.focus();
			target.selectionStart = target.selectionEnd = start + v.length;
			renderPreview();
		});
	});
	renderPreview();

	var btnTestFmt = document.getElementById('mo_tg_btn_test_fmt');
	var fmtMsgBox  = document.getElementById('mo_tg_fmt_test_msg');
	var fmtForm    = document.getElementById('mo_tg_fmt_form');
	if (btnTestFmt && fmtMsgBox && fmtForm) {
		btnTestFmt.addEventListener('click', function(){
			fmtMsgBox.style.display = 'block';
			fmtMsgBox.style.background = '#e0f2fe';
			fmtMsgBox.style.color = '#075985';
			fmtMsgBox.textContent = 'กำลังส่งข้อความทดสอบไปยัง Telegram ของคุณ...';

			var fd = new FormData(fmtForm);
			fd.set('tg_action', 'admin_test_format');
			fd.set('csrf_token', <?=json_encode($tg_ajax_csrf);?>);
			var tokEl = document.getElementById('mo_tg_bot_token');
			if (tokEl && tokEl.value.trim() !== '') {
				fd.set('bot_token', tokEl.value.trim());
			}
			fetch('telegram_auth.php', { method: 'POST', credentials: 'same-origin', body: fd })
				.then(function(r){ return r.json(); })
				.then(function(res){
					if (res && res.ok) {
						fmtMsgBox.style.background = '#dcfce7';
						fmtMsgBox.style.color = '#166534';
						fmtMsgBox.textContent = res.message || 'ส่งข้อความทดสอบเรียบร้อยแล้ว';
					} else {
						fmtMsgBox.style.background = '#fee2e2';
						fmtMsgBox.style.color = '#991b1b';
						fmtMsgBox.textContent = (res && res.error) ? res.error : 'ส่งข้อความทดสอบไม่สำเร็จ';
					}
				})
				.catch(function(){
					fmtMsgBox.style.background = '#fee2e2';
					fmtMsgBox.style.color = '#991b1b';
					fmtMsgBox.textContent = 'ไม่สามารถติดต่อเซิร์ฟเวอร์ได้';
				});
		});
	}
})();
</script>
