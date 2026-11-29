<?php
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);

$mo_msg = '';
$mo_err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_telegram_config'])) {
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
}

$tg_cfg          = mo_telegram_get_config(true);
$tg_stats        = mo_telegram_stats();
$tg_csrf         = mo_form_token_new('save_telegram_config');
$tg_ajax_csrf    = mo_csrf_token();
$tg_masked_token = mo_telegram_mask_token($tg_cfg['bot_token']);
$tg_is_active    = !empty($tg_cfg['schema_ready']) && $tg_cfg['enabled'] === 1 && $tg_cfg['bot_token'] !== '' && $tg_cfg['bot_username'] !== '';
?>
<div class="container-lg py-3 px-2 px-md-3" style="max-width:860px;">
<?php
mo_ui_page_header(
	'ตั้งค่า Telegram Login & การแจ้งเตือน',
	'เชื่อมต่อ Telegram Bot สำหรับเข้าสู่ระบบด้วย QR Code และแจ้งเตือนเอกสาร/ลงเวลาทุกโมดูล',
	array(
		array('label' => '← กลับหน้าจัดการระบบ', 'href' => 'index.php?name=admin&file=main', 'class' => 'btn-outline-secondary'),
	)
);
mo_ui_alert($mo_msg, 'success');
mo_ui_alert($mo_err, 'danger');

mo_ui_card_start('การเชื่อมต่อ Telegram Bot');
?>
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

	<form method="post" action="index.php?name=admin&amp;file=telegram_settings" autocomplete="off">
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
			<input type="text" id="mo_tg_bot_username" name="tg_bot_username" value="<?=mo_e($tg_cfg['bot_username']);?>" class="form-control" placeholder="เช่น MyOfficeKanBot">
		</div>

		<div class="d-flex flex-wrap gap-2">
			<button type="submit" class="btn btn-primary fw-semibold px-4">บันทึกการตั้งค่า Telegram</button>
			<button type="button" id="mo_tg_btn_test_bot" class="btn btn-outline-secondary fw-semibold">ทดสอบการเชื่อมต่อ Bot (getMe)</button>
			<button type="button" id="mo_tg_btn_del_webhook" class="btn btn-danger fw-semibold" style="display:none;">ล้าง Webhook เพื่อใช้แบบ Polling</button>
		</div>
		<div id="mo_tg_admin_msg" class="mt-3 p-2 px-3 rounded small" style="display:none;"></div>
	</form>
<?php mo_ui_card_end(); ?>
</div>
<script>
(function(){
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
</script>
