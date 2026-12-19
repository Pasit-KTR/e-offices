<?php
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);

$tab = trim((string)($_GET['tab'] ?? 'locks'));
if (!in_array($tab, array('locks', 'scanner', 'logs', 'settings'), true)) $tab = 'locks';

$mo_msg = '';
$mo_err = '';
$admin_actor = (string)($_SESSION['admin_user'] ?? 'admin');

// 1) จัดการปลดล็อกบัญชี
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['sec_unlock_key'])) {
	if (mo_form_token_ok('sec_center_locks', (string)($_POST['mo_token'] ?? ''))) {
		$k = trim((string)$_POST['sec_unlock_key']);
		if ($k === '__ALL__') {
			$cnt = mo_sec_login_unlock_all($admin_actor);
			$mo_msg = 'ปลดล็อกบัญชีที่ถูกล็อกทั้งหมดเรียบร้อยแล้ว (' . $cnt . ' รายการ)';
		} elseif (mo_sec_login_unlock($k, $admin_actor)) {
			$mo_msg = 'ปลดล็อกบัญชีเรียบร้อยแล้ว';
		} else {
			$mo_err = 'ไม่พบรายการที่ต้องการปลดล็อก';
		}
	} else {
		$mo_err = 'แบบฟอร์มหมดอายุ กรุณาลองใหม่อีกครั้ง';
	}
	$tab = 'locks';
}

// 2) บันทึกการตั้งค่าความปลอดภัย
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['sec_save_config'])) {
	if (mo_form_token_ok('sec_center_cfg', (string)($_POST['mo_token'] ?? ''))) {
		$res = mo_sec_save_config($_POST);
		if (!empty($res['ok'])) {
			$mo_msg = $res['message'];
			mo_sec_audit_log('security_config', $admin_actor, 'อัปเดตตั้งค่าความปลอดภัย', 'admin');
		} else {
			$mo_err = $res['error'];
		}
	} else {
		$mo_err = 'แบบฟอร์มหมดอายุ กรุณาลองใหม่อีกครั้ง';
	}
	$tab = 'settings';
}

// 3) รันสแกนไฟล์แปลกปลอม
$scan_result = null;
if ($tab === 'scanner' && isset($_POST['run_sec_scan']) && mo_form_token_ok('sec_center_scan', (string)($_POST['mo_token'] ?? ''))) {
	$root = realpath(dirname(__FILE__) . '/../..');
	$script_exts = array('php','phtml','php3','php4','php5','php7','php8','phar','shtml','asp','aspx','jsp','cgi','pl','py','sh','exe','bat');
	$img_exts = array('jpg','jpeg','png','gif','webp');
	$safe_scripts = array('laysen/index.php','usericon/index.php','images/index.php','images/admin/index.php','images/customer/index.php','images/customer/config.php','images/icon/index.php','images/iconfile/index.php','images/img_palakorn/index.php','images/menu/index.php');

	$rogue_scripts = array();
	$bad_images = array();
	$webshells = array();
	$htaccess_status = array();

	foreach (array('laysen', 'usericon', 'data', 'images') as $dir) {
		$base = $root . '/' . $dir;
		$htaccess_status[$dir] = is_file($base . '/.htaccess');
		if (!is_dir($base)) continue;
		$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS));
		foreach ($it as $fi) {
			if (!$fi->isFile()) continue;
			$p = str_replace('\\', '/', $fi->getPathname());
			$rel = ltrim(substr($p, strlen(str_replace('\\', '/', $root))), '/');
			$ext = strtolower($fi->getExtension());
			if (in_array($ext, $script_exts, true) && !in_array($rel, $safe_scripts, true)) {
				$rogue_scripts[] = $rel . ' (' . $fi->getSize() . 'B, ' . date('Y-m-d H:i', $fi->getMTime()) . ')';
			}
			if (($dir === 'laysen' || $dir === 'usericon') && in_array($ext, $img_exts, true) && $fi->getSize() > 0) {
				if (@getimagesize($p) === false) {
					$bad_images[] = $rel . ' (' . $fi->getSize() . 'B)';
				}
			}
		}
	}

	$it2 = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
	foreach ($it2 as $fi) {
		if (!$fi->isFile()) continue;
		$ext = strtolower($fi->getExtension());
		if (!in_array($ext, array('php', 'phtml', 'php5', 'phar'), true)) continue;
		$p = str_replace('\\', '/', $fi->getPathname());
		$rel = ltrim(substr($p, strlen(str_replace('\\', '/', $root))), '/');
		if (strpos($rel, 'assets/vendor/') === 0 || $rel === 'modules/admin/security_center.php') continue;
		$c = @file_get_contents($p);
		if ($c !== false && preg_match('/Hacked\s+By|MeXe|Turkish\s+Hacker|FilesMan|WSO\s+2|b374k|c99shell|r57shell|eval\s*\(\s*(base64_decode|gzinflate|str_rot13|\$_(POST|GET|REQUEST))|assert\s*\(\s*\$_(POST|GET|REQUEST)|shell_exec\s*\(\s*\$_(POST|GET|REQUEST)|passthru\s*\(\s*\$_(POST|GET|REQUEST)/i', $c, $m)) {
			$webshells[] = $rel . ' => ' . substr(preg_replace('/\s+/', ' ', $m[0]), 0, 60);
		}
	}

	$scan_result = array(
		'rogue_scripts'   => $rogue_scripts,
		'bad_images'      => $bad_images,
		'webshells'       => $webshells,
		'htaccess_status' => $htaccess_status,
		'time'            => date('d/m/') . (intval(date('Y')) + 543) . ' ' . date('H:i:s'),
	);
	mo_sec_audit_log('security_scan', $admin_actor, 'สแกนระบบ: สคริปต์แปลกปลอม=' . count($rogue_scripts) . ', ภาพเสีย=' . count($bad_images) . ', Webshell=' . count($webshells), 'admin');
}

$locks = mo_sec_locks_load();
$locked_count = 0;
foreach ($locks as $lr) {
	if (!empty($lr['locked'])) $locked_count++;
}
$scfg = mo_sec_load_config();
$tok_locks = mo_form_token_new('sec_center_locks');
$tok_scan  = mo_form_token_new('sec_center_scan');
$tok_cfg   = mo_form_token_new('sec_center_cfg');
$csrf_dl   = mo_csrf_token();
$is_https  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
?>
<div class="container-xl py-3 px-2 px-md-3" style="max-width:1040px;">
<?php
mo_ui_page_header(
	'ศูนย์ความปลอดภัย (Security Center)',
	'ปลดล็อกบัญชีที่ถูกล็อก · สแกนไฟล์แปลกปลอม · ประวัติความปลอดภัย (Audit Log) · แจ้งเตือน Telegram & สำรองฐานข้อมูล',
	array(
		array('label' => '← กลับหน้าจัดการระบบ', 'href' => 'index.php?name=admin&file=main', 'class' => 'btn-outline-secondary'),
	)
);
mo_ui_alert($mo_msg, 'success');
mo_ui_alert($mo_err, 'danger');
?>

	<!-- แท็บเมนู -->
	<ul class="nav nav-tabs mb-3 fw-semibold">
		<li class="nav-item">
			<a class="nav-link<?=$tab === 'locks' ? ' active' : '';?>" href="?name=admin&amp;file=security_center&amp;tab=locks">
				🔓 ปลดล็อกบัญชี <?php if ($locked_count > 0) { ?><span class="badge rounded-pill text-bg-danger ms-1"><?=$locked_count;?></span><?php } ?>
			</a>
		</li>
		<li class="nav-item">
			<a class="nav-link<?=$tab === 'scanner' ? ' active' : '';?>" href="?name=admin&amp;file=security_center&amp;tab=scanner">🛡️ สแกนไฟล์แปลกปลอม</a>
		</li>
		<li class="nav-item">
			<a class="nav-link<?=$tab === 'logs' ? ' active' : '';?>" href="?name=admin&amp;file=security_center&amp;tab=logs">📋 ประวัติความปลอดภัย (Audit Log)</a>
		</li>
		<li class="nav-item">
			<a class="nav-link<?=$tab === 'settings' ? ' active' : '';?>" href="?name=admin&amp;file=security_center&amp;tab=settings">⚙️ ตั้งค่าแจ้งเตือน &amp; สำรองข้อมูล</a>
		</li>
	</ul>

	<?php if ($tab === 'locks') { ?>
	<!-- TAB 1: ปลดล็อกบัญชี -->
	<?php
	mo_ui_card_start('รายการบัญชีที่กรอกรหัสผ่านผิด / ถูกล็อก (' . count($locks) . ' รายการ)');
	if (empty($locks)) {
		mo_ui_empty('ขณะนี้ไม่มีบัญชีที่ถูกล็อกหรือกรอกรหัสผ่านผิด');
	} else {
	?>
		<div class="d-flex justify-content-end mb-2">
			<form method="post" action="index.php?name=admin&amp;file=security_center&amp;tab=locks" class="m-0">
				<input type="hidden" name="mo_token" value="<?=mo_e($tok_locks);?>">
				<input type="hidden" name="sec_unlock_key" value="__ALL__">
				<button type="submit" class="btn btn-outline-danger btn-sm fw-semibold" onclick="return confirm('ยืนยันปลดล็อกทั้งหมดทุกบัญชี?');">ปลดล็อกทั้งหมด</button>
			</form>
		</div>
	<?php
		mo_ui_table_start(array(
			'บัญชีผู้ใช้ (Username)',
			array('label' => 'สถานะ', 'class' => 'text-center'),
			array('label' => 'ผิด (ครั้ง)', 'class' => 'text-center'),
			'IP ล่าสุด',
			'เวลาล่าสุด',
			array('label' => 'ดำเนินการ', 'class' => 'text-center'),
		), 'table table-hover table-striped table-bordered align-middle mb-0 small');
		foreach ($locks as $k => $lr) {
			$is_lk = !empty($lr['locked']);
			$ts = intval($lr['locked_at'] ?: ($lr['last_try'] ?? 0));
			$t_lbl = $ts > 0 ? (date('d/m/', $ts) . (intval(date('Y', $ts)) + 543) . ' ' . date('H:i:s', $ts)) : '-';
	?>
		<tr>
			<td class="fw-semibold"><?=mo_e($lr['username'] ?? $k);?></td>
			<td class="text-center">
				<?php if ($is_lk) { ?>
					<span class="badge rounded-pill text-bg-danger">ถูกล็อก (รอปลดล็อก)</span>
				<?php } else { ?>
					<span class="badge rounded-pill text-bg-warning text-dark">พยายามผิด</span>
				<?php } ?>
			</td>
			<td class="text-center fw-bold"><?=intval($lr['attempts'] ?? 0);?> / <?=intval($scfg['max_login_attempts']);?></td>
			<td class="font-monospace"><?=mo_e($lr['last_ip'] ?? '-');?></td>
			<td class="text-nowrap"><?=mo_e($t_lbl);?></td>
			<td class="text-center">
				<form method="post" action="index.php?name=admin&amp;file=security_center&amp;tab=locks" class="m-0 d-inline">
					<input type="hidden" name="mo_token" value="<?=mo_e($tok_locks);?>">
					<input type="hidden" name="sec_unlock_key" value="<?=mo_e($k);?>">
					<button type="submit" class="btn btn-success btn-sm py-0 px-3 fw-semibold">🔓 ปลดล็อก</button>
				</form>
			</td>
		</tr>
	<?php
		}
		mo_ui_table_end();
	}
	mo_ui_card_end();
	?>

	<?php } elseif ($tab === 'scanner') { ?>
	<!-- TAB 2: สแกนไฟล์แปลกปลอม -->
	<?php mo_ui_card_start('สแกนตรวจหา Webshell / ไฟล์แปลกปลอม / โฟลเดอร์อัปโหลด'); ?>
		<p class="small text-muted mb-3">ตรวจสอบไฟล์ `.php` แปลกปลอมในโฟลเดอร์อัปโหลด (`laysen/`, `usericon/`, `data/`, `images/`), ไฟล์ภาพปลอม, การป้องกัน `.htaccess`, และลายเซ็น Webshell ในไฟล์ PHP ทั้งระบบ</p>
		<form method="post" action="index.php?name=admin&amp;file=security_center&amp;tab=scanner" class="mb-3">
			<input type="hidden" name="mo_token" value="<?=mo_e($tok_scan);?>">
			<input type="hidden" name="run_sec_scan" value="1">
			<button type="submit" class="btn btn-primary fw-semibold px-4">🛡️ เริ่มสแกนความปลอดภัยตอนนี้</button>
		</form>

		<?php if ($scan_result !== null) {
			$all_clean = empty($scan_result['rogue_scripts']) && empty($scan_result['bad_images']) && empty($scan_result['webshells']);
		?>
		<div class="alert <?=$all_clean ? 'alert-success' : 'alert-danger';?> py-2 small fw-semibold">
			<?=$all_clean ? '✅ สแกนเสร็จสิ้น (' . mo_e($scan_result['time']) . ') — ไม่พบไฟล์แปลกปลอมหรือ Webshell ในระบบ' : '⚠️ สแกนเสร็จสิ้น (' . mo_e($scan_result['time']) . ') — พบรายการที่ควรตรวจสอบด้านล่าง';?>
		</div>
		<div class="row g-3 small">
			<div class="col-12 col-md-6">
				<div class="p-3 rounded border bg-light h-100">
					<div class="fw-bold mb-2">การป้องกัน .htaccess ในโฟลเดอร์อัปโหลด</div>
					<?php foreach ($scan_result['htaccess_status'] as $d => $ok) { ?>
						<div class="d-flex justify-content-between py-1 border-bottom">
							<code><?=mo_e($d);?>/.htaccess</code>
							<span class="badge <?=$ok ? 'text-bg-success' : 'text-bg-danger';?>"><?=$ok ? 'ป้องกันแล้ว' : 'ยังไม่มี';?></span>
						</div>
					<?php } ?>
				</div>
			</div>
			<div class="col-12 col-md-6">
				<div class="p-3 rounded border bg-light h-100">
					<div class="fw-bold mb-2">สรุปผลการตรวจ</div>
					<div>สคริปต์แปลกปลอมในโฟลเดอร์อัปโหลด: <strong><?=count($scan_result['rogue_scripts']);?></strong> รายการ</div>
					<div>ไฟล์ภาพปลอม/เสียหายใน laysen &amp; usericon: <strong><?=count($scan_result['bad_images']);?></strong> รายการ</div>
					<div>ลายเซ็น Webshell ในไฟล์ PHP ทั้งหมด: <strong><?=count($scan_result['webshells']);?></strong> รายการ</div>
				</div>
			</div>
			<?php if (!empty($scan_result['rogue_scripts']) || !empty($scan_result['bad_images']) || !empty($scan_result['webshells'])) { ?>
			<div class="col-12">
				<div class="p-3 rounded border border-danger bg-white font-monospace">
					<?php foreach ($scan_result['rogue_scripts'] as $x) echo '<div class="text-danger">[SCRIPT] ' . mo_e($x) . '</div>'; ?>
					<?php foreach ($scan_result['bad_images'] as $x) echo '<div class="text-warning-emphasis">[BAD_IMG] ' . mo_e($x) . '</div>'; ?>
					<?php foreach ($scan_result['webshells'] as $x) echo '<div class="text-danger">[WEBSHELL] ' . mo_e($x) . '</div>'; ?>
				</div>
			</div>
			<?php } ?>
		</div>
		<?php } ?>
	<?php mo_ui_card_end(); ?>

	<?php } elseif ($tab === 'logs') {
		$avail_months = mo_sec_audit_list_months();
		$cur_ym = mo_sec_audit_month_key();
		$sel_ym = preg_replace('/[^0-9]/', '', (string)($_GET['ym'] ?? ''));
		if ($sel_ym === '' || strlen($sel_ym) !== 4) {
			$sel_ym = !empty($avail_months) ? $avail_months[0]['key'] : $cur_ym;
		}
		$flt = trim((string)($_GET['ev'] ?? ''));
		$q_log = trim((string)($_GET['q'] ?? ''));
		$logs = mo_sec_audit_read(200, $flt, $sel_ym, $q_log);
		$ev_labels = array(
			''                 => '-- เหตุการณ์ทั้งหมด --',
			'page_view'        => 'เปิดดูหน้า (GET)',
			'form_submit'      => 'บันทึก/ส่งฟอร์ม (POST)',
			'login_ok'         => 'เข้าสู่ระบบสำเร็จ',
			'login_fail'       => 'กรอกรหัสผ่านผิด',
			'account_locked'   => 'บัญชีถูกล็อก',
			'account_unlocked' => 'ปลดล็อกบัญชี',
			'admin_login'      => 'เข้าสู่ระบบ Admin',
			'upload_blocked'   => 'บล็อกไฟล์อัปโหลด',
			'upload_laysen'    => 'อัปโหลดลายเซ็น',
			'security_scan'    => 'สแกนความปลอดภัย',
			'backup_db'        => 'สำรองฐานข้อมูล',
			'audit_download'   => 'ดาวน์โหลดไฟล์ Log',
		);
	?>
	<!-- TAB 3: Audit Log รายเดือน (audit_log/YYMM.log) -->
	<?php mo_ui_card_start('Audit Log ประจำเดือน ' . $sel_ym . ' (แสดงล่าสุด ' . count($logs) . ' รายการ · audit_log/' . $sel_ym . '.log)'); ?>
		<form method="get" action="index.php" class="mb-3 d-flex flex-wrap align-items-center gap-2">
			<input type="hidden" name="name" value="admin">
			<input type="hidden" name="file" value="security_center">
			<input type="hidden" name="tab" value="logs">
			<select name="ym" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit();" title="เลือกไฟล์ Log รายเดือน">
				<?php
				$has_sel = false;
				foreach ($avail_months as $am) {
					if ($am['key'] === $sel_ym) $has_sel = true;
					$kb = $am['size'] >= 1048576 ? (round($am['size'] / 1048576, 2) . ' MB') : (round($am['size'] / 1024, 1) . ' KB');
				?>
					<option value="<?=mo_e($am['key']);?>"<?=$sel_ym === $am['key'] ? ' selected' : '';?>><?=mo_e($am['file']);?> (<?=mo_e($kb);?>)</option>
				<?php }
				if (!$has_sel) { ?>
					<option value="<?=mo_e($sel_ym);?>" selected><?=mo_e($sel_ym);?>.log</option>
				<?php } ?>
			</select>
			<select name="ev" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit();">
				<?php foreach ($ev_labels as $ek => $el) { ?>
					<option value="<?=mo_e($ek);?>"<?=$flt === $ek ? ' selected' : '';?>><?=mo_e($el);?></option>
				<?php } ?>
			</select>
			<input type="search" name="q" class="form-control form-control-sm" style="width:210px;" placeholder="ค้นหา ผู้ใช้ / IP / รายละเอียด..." value="<?=mo_e($q_log);?>">
			<button type="submit" class="btn btn-outline-primary btn-sm">🔍 ค้นหา</button>
			<?php if (is_file(mo_sec_audit_path($sel_ym))): ?>
				<a href="download_audit_log.php?ym=<?=urlencode($sel_ym);?>" class="btn btn-success btn-sm ms-auto fw-semibold">⬇️ ดาวน์โหลด <?=mo_e($sel_ym);?>.log</a>
			<?php endif; ?>
		</form>
		<?php
		if (empty($logs)) {
			mo_ui_empty('ไม่พบรายการ Audit Log ในเดือนที่เลือก');
		} else {
			mo_ui_table_start(array('วัน - เวลา', 'ระดับ', 'เหตุการณ์', 'ผู้ใช้', 'IP', 'รายละเอียด'), 'table table-hover table-striped table-bordered align-middle mb-0 small');
			foreach ($logs as $lg) {
				$ts_raw = $lg['ts_unix'] ?? ($lg['ts'] ?? 0);
				$ts = is_numeric($ts_raw) ? intval($ts_raw) : (strtotime((string)$ts_raw) ?: 0);
				$t_lbl = $ts > 0 ? (date('d/m/', $ts) . (intval(date('Y', $ts)) + 543) . ' ' . date('H:i:s', $ts)) : '-';
				$lv = strtoupper((string)($lg['level'] ?? 'INFO'));
				$lcls = 'text-bg-light text-secondary border';
				if ($lv === 'SECURITY') $lcls = 'text-bg-danger';
				elseif ($lv === 'WARN') $lcls = 'text-bg-warning text-dark';
				elseif ($lv === 'ACTION') $lcls = 'text-bg-primary';
				$ev = (string)($lg['event'] ?? '');
				$bcls = 'text-bg-secondary';
				if ($ev === 'login_ok' || $ev === 'account_unlocked') $bcls = 'text-bg-success';
				elseif ($ev === 'admin_login' || $ev === 'backup_db' || $ev === 'form_submit') $bcls = 'text-bg-primary';
				elseif ($ev === 'login_fail') $bcls = 'text-bg-warning text-dark';
				elseif ($ev === 'account_locked' || $ev === 'upload_blocked') $bcls = 'text-bg-danger';
				elseif ($ev === 'page_view') $bcls = 'text-bg-light text-dark border';
		?>
			<tr>
				<td class="text-nowrap"><?=mo_e($t_lbl);?></td>
				<td class="text-center text-nowrap"><span class="badge <?=$lcls;?>"><?=mo_e($lv);?></span></td>
				<td class="text-nowrap"><span class="badge rounded-pill <?=$bcls;?>"><?=mo_e($ev_labels[$ev] ?? $ev);?></span></td>
				<td class="fw-semibold text-nowrap"><?=mo_e($lg['actor'] ?? '-');?><?php if (!empty($lg['role'])): ?> <span class="text-muted fw-normal">(<?=mo_e($lg['role']);?>)</span><?php endif; ?></td>
				<td class="font-monospace text-nowrap"><?=mo_e($lg['ip'] ?? '-');?></td>
				<td style="word-break:break-word;"><?=mo_e($lg['detail'] ?? '');?></td>
			</tr>
		<?php
			}
			mo_ui_table_end();
		}
		?>
	<?php mo_ui_card_end(); ?>

	<?php } else { ?>
	<!-- TAB 4: ตั้งค่าแจ้งเตือน & สำรองฐานข้อมูล -->
	<div class="row g-3">
		<div class="col-12 col-lg-7">
			<?php mo_ui_card_start('ตั้งค่าการล็อกบัญชี & แจ้งเตือน Telegram Admin'); ?>
				<form method="post" action="index.php?name=admin&amp;file=security_center&amp;tab=settings">
					<input type="hidden" name="mo_token" value="<?=mo_e($tok_cfg);?>">
					<input type="hidden" name="sec_save_config" value="1">

					<div class="mb-3" style="max-width:260px;">
						<label class="form-label small fw-semibold" for="max_login_attempts">จำนวนครั้งที่กรอกรหัสผิดก่อนล็อกบัญชี</label>
						<input id="max_login_attempts" type="number" name="max_login_attempts" class="form-control form-control-sm" min="3" max="20" value="<?=intval($scfg['max_login_attempts']);?>" required>
					</div>

					<div class="mb-3">
						<label class="form-label small fw-semibold" for="admin_tg_chat_ids_text">Telegram Chat ID ของแอดมินสำหรับรับแจ้งเตือนความปลอดภัย (1 ID ต่อบรรทัด)</label>
						<textarea id="admin_tg_chat_ids_text" name="admin_tg_chat_ids_text" rows="3" class="form-control form-control-sm font-monospace" placeholder="เช่น 123456789"><?=mo_e(implode("\n", $scfg['admin_tg_chat_ids']));?></textarea>
						<div class="form-text">ใช้ Telegram Bot เดียวกับที่ตั้งค่าไว้ในเมนู ตั้งค่า Telegram Login</div>
					</div>

					<div class="form-check form-switch mb-2">
						<input class="form-check-input" type="checkbox" role="switch" id="alert_admin_login" name="alert_admin_login" value="1"<?=$scfg['alert_admin_login'] ? ' checked' : '';?>>
						<label class="form-check-label small fw-semibold" for="alert_admin_login">แจ้งเตือนเมื่อมีการเข้าสู่ระบบ Admin</label>
					</div>
					<div class="form-check form-switch mb-2">
						<input class="form-check-input" type="checkbox" role="switch" id="alert_lockout" name="alert_lockout" value="1"<?=$scfg['alert_lockout'] ? ' checked' : '';?>>
						<label class="form-check-label small fw-semibold" for="alert_lockout">แจ้งเตือนเมื่อมีบัญชีถูกล็อกจากการกรอกรหัสผิด</label>
					</div>
					<div class="form-check form-switch mb-3">
						<input class="form-check-input" type="checkbox" role="switch" id="alert_upload_block" name="alert_upload_block" value="1"<?=$scfg['alert_upload_block'] ? ' checked' : '';?>>
						<label class="form-check-label small fw-semibold" for="alert_upload_block">แจ้งเตือนเมื่อระบบบล็อกไฟล์อัปโหลดอันตราย</label>
					</div>

					<button type="submit" class="btn btn-primary btn-sm fw-semibold px-4">บันทึกการตั้งค่าความปลอดภัย</button>
				</form>
			<?php mo_ui_card_end(); ?>
		</div>

		<div class="col-12 col-lg-5">
			<?php mo_ui_card_start('สำรองฐานข้อมูล (Backup) & SSL'); ?>
				<div class="mb-3 small">
					<div class="fw-semibold mb-1">1. สำรองฐานข้อมูลปี พ.ศ. <?=mo_e(MO_ACTIVE_YEAR);?> (<code><?=mo_e(DB_NAME);?></code>)</div>
					<p class="text-muted mb-2">ดาวน์โหลดไฟล์ `.sql` ครบทุกตารางเก็บไว้บนเครื่องหรือ External Drive เพื่อป้องกันข้อมูลสูญหาย</p>
					<form method="post" action="backup_db.php" class="m-0">
						<input type="hidden" name="mo_csrf" value="<?=mo_e($csrf_dl);?>">
						<button type="submit" class="btn btn-success btn-sm fw-semibold">💾 ดาวน์โหลดไฟล์สำรองฐานข้อมูล (.sql)</button>
					</form>
					<div class="form-text mt-1">ต้องยืนยัน Admin PIN ระดับ 2 ก่อนดาวน์โหลด</div>
				</div>
				<hr>
				<div class="small">
					<div class="fw-semibold mb-1">2. สถานะ HTTPS &amp; Security Headers</div>
					<div class="mb-1">
						HTTPS (SSL):
						<?php if ($is_https) { ?>
							<span class="badge text-bg-success">เปิดใช้งานแล้ว (HSTS Active)</span>
						<?php } else { ?>
							<span class="badge text-bg-warning text-dark">HTTP (แนะนำเปิด SSL บนเซิร์ฟเวอร์จริง)</span>
						<?php } ?>
					</div>
					<div>Security Headers: <span class="badge text-bg-success">เปิดใช้งานอัตโนมัติ (X-Frame / NoSniff / Referrer)</span></div>
				</div>
			<?php mo_ui_card_end(); ?>
		</div>
	</div>
	<?php } ?>
</div>
