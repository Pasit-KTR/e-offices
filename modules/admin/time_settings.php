<?php
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);
require_once("includes/time_config.in.php");

$mo_msg = '';
$mo_err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['mo_time_save']) || isset($_POST['mo_ddns_refresh']))) {
	if (!mo_form_token_ok('admin_time_settings', isset($_POST['mo_token']) ? $_POST['mo_token'] : '')) {
		$mo_err = 'แบบฟอร์มหมดอายุหรือส่งซ้ำ กรุณาลองใหม่อีกครั้ง';
	} elseif (isset($_POST['mo_ddns_refresh'])) {
		$cur_cfg = mo_time_load_config();
		if (empty($cur_cfg['office_ddns_hosts'])) {
			$mo_err = 'ยังไม่ได้ระบุ DDNS Hostname กรุณากรอกและบันทึกการตั้งค่าก่อนรีเฟรช';
		} else {
			$ref = mo_time_get_ddns_resolved($cur_cfg['office_ddns_hosts'], $cur_cfg['ddns_cache_ttl'], true);
			if (!empty($ref['ips'])) {
				$mo_msg = 'รีเฟรช DDNS สำเร็จแล้ว — IP ล่าสุด: ' . implode(', ', $ref['ips']);
			} else {
				$mo_err = 'ไม่สามารถ resolve IP จาก DDNS ที่กำหนดได้ กรุณาตรวจสอบชื่อโดเมนอีกครั้ง';
			}
		}
	} else {
		$res = mo_time_save_config($_POST);
		if (!empty($res['ok'])) $mo_msg = $res['message'];
		else $mo_err = $res['error'];
	}
}

$tcfg = mo_time_load_config();
$cur_ip = mo_time_client_ip();
$ddns_status = mo_time_get_ddns_resolved($tcfg['office_ddns_hosts'], $tcfg['ddns_cache_ttl'], false);
$cur_ip_matched = mo_time_is_office_ip($cur_ip, $tcfg);
$mo_token = mo_form_token_new('admin_time_settings');
?>
<div class="container-lg py-3 px-2 px-md-3" style="max-width:920px;">
<?php
mo_ui_page_header(
	'ตั้งค่าระบบลงเวลาปฏิบัติราชการ (GPS & IP สำนักงาน)',
	'กำหนดพิกัดสำนักงาน รัศมีที่อนุญาต รายการ IP/CIDR, DDNS สำนักงาน และตัวเลือก WFH',
	array(
		array('label' => 'ตั้งค่าผู้ลงนามบัญชีลงเวลา', 'href' => 'index.php?name=admin&file=time_signers', 'class' => 'btn-outline-primary'),
		array('label' => '← กลับหน้าจัดการระบบ', 'href' => 'index.php?name=admin&file=main', 'class' => 'btn-outline-secondary'),
	)
);
mo_ui_alert($mo_msg, 'success');
mo_ui_alert($mo_err, 'danger');

mo_ui_card_start('การตั้งค่าพิกัดสำนักงานและเงื่อนไขการลงเวลา');
?>
	<form method="post" action="index.php?name=admin&amp;file=time_settings">
		<input type="hidden" name="mo_token" value="<?=mo_e($mo_token);?>">

		<div class="row g-3">
			<div class="col-12 col-md-4">
				<label class="form-label fw-semibold small" for="office_lat">ละติจูดสำนักงาน (Latitude)</label>
				<input id="office_lat" type="text" name="office_lat" class="form-control font-monospace" value="<?=mo_e($tcfg['office_lat']);?>" required>
			</div>
			<div class="col-12 col-md-4">
				<label class="form-label fw-semibold small" for="office_lng">ลองจิจูดสำนักงาน (Longitude)</label>
				<input id="office_lng" type="text" name="office_lng" class="form-control font-monospace" value="<?=mo_e($tcfg['office_lng']);?>" required>
			</div>
			<div class="col-12 col-md-4">
				<label class="form-label fw-semibold small" for="radius_meters">รัศมีที่อนุญาต (เมตร)</label>
				<input id="radius_meters" type="number" name="radius_meters" class="form-control" min="10" max="50000" step="5" value="<?=intval($tcfg['radius_meters']);?>" required>
			</div>

			<div class="col-12 d-flex flex-wrap gap-2">
				<button type="button" id="btn-grab-gps" class="btn btn-outline-primary btn-sm">📍 ใช้พิกัดปัจจุบันของเครื่องนี้</button>
				<a id="btn-open-map" href="https://maps.google.com/?q=<?=urlencode($tcfg['office_lat'] . ',' . $tcfg['office_lng']);?>" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm">เปิดดูพิกัดบน Google Maps</a>
			</div>

			<div class="col-12">
				<label class="form-label fw-semibold small" for="office_ips_text">IP / CIDR อินเทอร์เน็ตสำนักงานแบบคงที่ (1 รายการต่อบรรทัด — รองรับ CIDR เช่น 203.172.233.0/24)</label>
				<textarea id="office_ips_text" name="office_ips_text" rows="4" class="form-control font-monospace small"><?=mo_e(implode("\n", $tcfg['office_ips']));?></textarea>
				<div class="form-text d-flex flex-wrap align-items-center gap-2 mt-1">
					<span>IP ปัจจุบันของคุณ: <code><?=mo_e($cur_ip);?></code></span>
					<?php if ($cur_ip !== '' && filter_var($cur_ip, FILTER_VALIDATE_IP)) { ?>
						<?php if ($cur_ip_matched) { ?>
						<span class="badge bg-success-subtle text-success border border-success-subtle">✓ ตรงกับ IP สำนักงาน</span>
						<?php } else { ?>
						<span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">ยังไม่ตรงกับ IP สำนักงาน</span>
						<?php } ?>
					<button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" onclick="var ta=document.getElementById('office_ips_text');if(ta.value.indexOf('<?=mo_e($cur_ip);?>')===-1){ta.value=(ta.value.trim()?ta.value.trim()+'\n':'')+'<?=mo_e($cur_ip);?>';}">+ เพิ่ม IP นี้</button>
					<?php } ?>
				</div>
			</div>

			<div class="col-12 col-md-8">
				<label class="form-label fw-semibold small" for="office_ddns_hosts_text">DDNS สำนักงาน (1 Hostname ต่อบรรทัด — ระบบอัปเดต IP อัตโนมัติเมื่อ Dynamic IP เปลี่ยน)</label>
				<textarea id="office_ddns_hosts_text" name="office_ddns_hosts_text" rows="3" class="form-control font-monospace small" placeholder="sesaok.duckdns.org"><?=mo_e(implode("\n", $tcfg['office_ddns_hosts']));?></textarea>
				<div class="form-text">เช่น <code>sesaok.duckdns.org</code> (ไม่ต้องใส่ <code>https://</code>) รองรับหลายเส้นอินเทอร์เน็ต</div>
			</div>
			<div class="col-12 col-md-4">
				<label class="form-label fw-semibold small" for="ddns_cache_ttl">อายุ Cache DDNS (วินาที)</label>
				<input id="ddns_cache_ttl" type="number" name="ddns_cache_ttl" class="form-control" min="30" max="3600" step="30" value="<?=intval($tcfg['ddns_cache_ttl']);?>">
				<div class="form-text">แนะนำ <code>300</code> วินาที (5 นาที) ช่วง 30–3600</div>
			</div>

			<?php if (!empty($tcfg['office_ddns_hosts'])) { ?>
			<div class="col-12">
				<div class="border rounded p-2 px-3 bg-light small">
					<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
						<strong>สถานะ DDNS ที่ระบบตรวจพบล่าสุด</strong>
						<span class="text-muted">
							<?php if (!empty($ddns_status['updated_at'])) { ?>
								อัปเดตเมื่อ <?=mo_e(date('d/m/Y H:i:s', intval($ddns_status['updated_at'])));?>
								<?=(!empty($ddns_status['from_cache']) ? ' (Cache)' : ' (Live)');?>
							<?php } ?>
						</span>
					</div>
					<ul class="mb-0 ps-3">
						<?php foreach ($tcfg['office_ddns_hosts'] as $dh) {
							$info = $ddns_status['hosts'][$dh] ?? array('ips' => array(), 'error' => 'ยังไม่ได้ resolve');
						?>
						<li>
							<code><?=mo_e($dh);?></code> →
							<?php if (!empty($info['ips'])) { ?>
								<span class="badge bg-success-subtle text-success border border-success-subtle font-monospace"><?=mo_e(implode(', ', $info['ips']));?></span>
							<?php } else { ?>
								<span class="badge bg-danger-subtle text-danger border border-danger-subtle"><?=mo_e($info['error'] ?: 'ไม่พบ IP');?></span>
							<?php } ?>
						</li>
						<?php } ?>
					</ul>
				</div>
			</div>
			<?php } ?>

			<div class="col-12">
				<div class="form-check form-switch mb-2">
					<input class="form-check-input" type="checkbox" role="switch" id="enforce_geofence" name="enforce_geofence" value="1"<?=$tcfg['enforce_geofence'] ? ' checked' : '';?>>
					<label class="form-check-label fw-semibold" for="enforce_geofence">บังคับตรวจสอบพิกัด GPS / IP สำนักงาน (สำหรับการลงเวลา "มาปฏิบัติราชการ")</label>
				</div>
				<div class="form-check form-switch mb-2">
					<input class="form-check-input" type="checkbox" role="switch" id="allow_wfh" name="allow_wfh" value="1"<?=$tcfg['allow_wfh'] ? ' checked' : '';?>>
					<label class="form-check-label fw-semibold" for="allow_wfh">อนุญาตให้เลือก "ปฏิบัติงานนอกสถานที่ (WFH)" ได้ (พร้อมกรอกรายละเอียดงานตอนเลิกงาน)</label>
				</div>
				<div class="form-check form-switch">
					<input class="form-check-input" type="checkbox" role="switch" id="telegram_receipt" name="telegram_receipt" value="1"<?=$tcfg['telegram_receipt'] ? ' checked' : '';?>>
					<label class="form-check-label fw-semibold" for="telegram_receipt">ส่งใบเสร็จยืนยันการลงเวลาเข้า/เลิกงานทาง Telegram ให้ผู้ลงเวลา</label>
				</div>
			</div>

			<div class="col-12 pt-1 d-flex flex-wrap gap-2">
				<button type="submit" name="mo_time_save" value="1" class="btn btn-primary fw-semibold px-4">บันทึกการตั้งค่าระบบลงเวลา</button>
				<?php if (!empty($tcfg['office_ddns_hosts'])) { ?>
				<button type="submit" name="mo_ddns_refresh" value="1" class="btn btn-outline-secondary fw-semibold">รีเฟรช DDNS ทันที</button>
				<?php } ?>
			</div>
		</div>
	</form>
<?php mo_ui_card_end(); ?>
</div>
<script>
(function(){
	var btn = document.getElementById('btn-grab-gps');
	if (!btn) return;
	btn.addEventListener('click', function(){
		if (!navigator.geolocation) { alert('เบราว์เซอร์นี้ไม่รองรับ GPS'); return; }
		btn.disabled = true;
		btn.textContent = 'กำลังดึงพิกัด...';
		navigator.geolocation.getCurrentPosition(function(pos){
			var lat = pos.coords.latitude.toFixed(6);
			var lng = pos.coords.longitude.toFixed(6);
			document.getElementById('office_lat').value = lat;
			document.getElementById('office_lng').value = lng;
			var mapBtn = document.getElementById('btn-open-map');
			if (mapBtn) mapBtn.href = 'https://maps.google.com/?q=' + encodeURIComponent(lat + ',' + lng);
			btn.disabled = false;
			btn.textContent = '📍 ดึงพิกัดสำเร็จแล้ว';
		}, function(){
			alert('ไม่สามารถดึงพิกัดได้ กรุณาอนุญาตตำแหน่งในเบราว์เซอร์');
			btn.disabled = false;
			btn.textContent = '📍 ใช้พิกัดปัจจุบันของเครื่องนี้';
		}, { enableHighAccuracy: true, timeout: 8000 });
	});
})();
</script>
