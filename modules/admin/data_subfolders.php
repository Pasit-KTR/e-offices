<?php
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);
mo_require_admin_pin(2); // ต้องผ่าน Admin PIN ระดับ 2 (จัดการโฟลเดอร์/Symlink รายปี)

$mo_msg = '';
$mo_err = '';
$mo_cmd_hint = '';
$mo_root = dirname(dirname(dirname(__FILE__)));

/**
 * ตรวจสอบสถานะโฟลเดอร์เดี่ยว (มีอยู่ / Symlink / ปลายทาง Symlink / อ่านได้ / เขียนได้)
 */
function mo_ds_inspect_dir($path) {
	$is_link = @is_link($path);
	$exists = @is_dir($path);
	$link_target = '';
	if ($is_link) {
		$rl = @readlink($path);
		if ($rl !== false) {
			$link_target = (string)$rl;
		}
	}
	return array(
		'exists'      => $exists,
		'is_link'     => $is_link,
		'link_target' => $link_target,
		'readable'    => $exists && @is_readable($path),
		'writable'    => $exists && @is_writable($path),
	);
}

/**
 * ตรวจสอบโฟลเดอร์หลักและโฟลเดอร์ย่อยทั้ง 32 โฟลเดอร์ของปี พ.ศ. หนึ่งๆ
 */
function mo_ds_inspect_year($root, $year, $ycfg, $subfolders) {
	$data_dir = isset($ycfg['data_dir']) && trim((string)$ycfg['data_dir']) !== ''
		? trim((string)$ycfg['data_dir'], "/\\")
		: 'data';
	$external_path = isset($ycfg['external_path']) ? trim((string)$ycfg['external_path']) : '';
	$base_path = $root . DIRECTORY_SEPARATOR . $data_dir;
	$main = mo_ds_inspect_dir($base_path);
	$has_htaccess = $main['exists'] && @is_file($base_path . DIRECTORY_SEPARATOR . '.htaccess');

	$sub_details = array();
	$exists_count = 0;
	$read_count = 0;
	$write_count = 0;
	$missing = array();
	$unreadable = array();
	$unwritable = array();

	foreach ($subfolders as $sub) {
		$sub_path = $base_path . DIRECTORY_SEPARATOR . $sub;
		$st = mo_ds_inspect_dir($sub_path);
		$sub_details[$sub] = $st;
		if ($st['exists']) {
			$exists_count++;
			if ($st['readable']) {
				$read_count++;
			} else {
				$unreadable[] = $sub;
			}
			if ($st['writable']) {
				$write_count++;
			} else {
				$unwritable[] = $sub;
			}
		} else {
			$missing[] = $sub;
		}
	}

	$total = count($subfolders);
	$main_ok = $main['exists'] && $main['readable'] && $main['writable'];
	$subs_ok = ($exists_count === $total) && empty($unreadable) && empty($unwritable);

	return array(
		'year'          => (string)$year,
		'data_dir'      => $data_dir,
		'external_path' => $external_path,
		'base_path'     => $base_path,
		'readonly'      => !empty($ycfg['readonly']),
		'main'          => $main,
		'has_htaccess'  => $has_htaccess,
		'total_subs'    => $total,
		'exists_count'  => $exists_count,
		'read_count'    => $read_count,
		'write_count'   => $write_count,
		'missing'       => $missing,
		'unreadable'    => $unreadable,
		'unwritable'    => $unwritable,
		'sub_details'   => $sub_details,
		'all_ok'        => $main_ok && $subs_ok,
	);
}

$full_cfg = mo_years_load_config();
$years_cfg = $full_cfg['years'];
$latest_year = $full_cfg['latest_year'];
if (!is_array($years_cfg)) {
	$years_cfg = array();
}
krsort($years_cfg, SORT_STRING);

$subfolders = mo_years_data_subfolders();
$total_expected = count($subfolders);

$prefill_year = '';
$prefill_path = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mo_ds_action'])) {
	$csrf_ok = mo_form_token_ok('data_subfolders_repair', isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '');
	if (!$csrf_ok) {
		$mo_err = 'แบบฟอร์มหมดอายุหรือส่งซ้ำ กรุณาลองใหม่อีกครั้ง';
	} else {
		$act = (string)$_POST['mo_ds_action'];

		// 1) สร้างโฟลเดอร์ย่อยที่ขาด
		if ($act === 'repair_year' || $act === 'repair_all') {
			$targets = array();
			if ($act === 'repair_year') {
				$target_year = trim((string)($_POST['target_year'] ?? ''));
				if (isset($years_cfg[$target_year])) {
					$targets[$target_year] = $years_cfg[$target_year];
				} else {
					$mo_err = 'ไม่พบปี พ.ศ. ที่ระบุในระบบ';
				}
			} else {
				$targets = $years_cfg;
			}

			if ($mo_err === '' && !empty($targets)) {
				$fixed_years = array();
				$failed_years = array();
				foreach ($targets as $yr => $ycfg) {
					$ddir = isset($ycfg['data_dir']) && trim((string)$ycfg['data_dir']) !== ''
						? trim((string)$ycfg['data_dir'], "/\\")
						: 'data';
					if (!preg_match('/^[a-zA-Z0-9_-]{2,40}$/', $ddir)) {
						$failed_years[] = 'พ.ศ. ' . $yr . ' (ชื่อโฟลเดอร์ไม่ถูกต้อง: ' . $ddir . ')';
						continue;
					}
					if (mo_years_create_data_dir($ddir)) {
						$fixed_years[] = 'พ.ศ. ' . $yr . ' (' . $ddir . '/)';
					} else {
						$failed_years[] = 'พ.ศ. ' . $yr . ' (' . $ddir . '/)';
					}
				}
				if (!empty($fixed_years)) {
					$mo_msg = 'สร้างโฟลเดอร์หลัก/.htaccess และโฟลเดอร์ย่อยที่ขาดเรียบร้อยแล้ว: ' . implode(', ', $fixed_years);
					if (function_exists('mo_sec_audit_log')) {
						mo_sec_audit_log('data_subfolders_repair', (string)($_SESSION['admin_user'] ?? 'admin'), $mo_msg, 'admin');
					}
				}
				if (!empty($failed_years)) {
					$mo_err = 'ไม่สามารถสร้างโฟลเดอร์ได้ในบางปี (กรุณาตรวจสอบสิทธิ์ OS/Permission): ' . implode(', ', $failed_years);
				}
			}
		}

		// 2) Mount / เปลี่ยน Path โฟลเดอร์รายปี (สร้าง Symlink)
		elseif ($act === 'mount_year' || $act === 'remount_year') {
			$target_year = trim((string)($_POST['target_year'] ?? ''));
			$ext_path = trim((string)($_POST['external_path'] ?? ''));
			$backup_existing = !empty($_POST['backup_existing']);
			$create_subs = !empty($_POST['create_subfolders']);

			if (!isset($years_cfg[$target_year])) {
				$mo_err = 'ไม่พบปี พ.ศ. ที่ต้องการ Mount ในระบบ';
			} else {
				if ($act === 'remount_year' && $ext_path === '') {
					$ext_path = trim((string)($years_cfg[$target_year]['external_path'] ?? ''));
				}
				$prefill_year = $target_year;
				$prefill_path = $ext_path;

				$ddir = isset($years_cfg[$target_year]['data_dir']) && trim((string)$years_cfg[$target_year]['data_dir']) !== ''
					? trim((string)$years_cfg[$target_year]['data_dir'], "/\\")
					: ('data' . $target_year);

				$mres = mo_years_mount_symlink($ddir, $ext_path, array(
					'backup_existing'   => $backup_existing,
					'create_subfolders' => $create_subs,
				));

				if (!empty($mres['ok'])) {
					$years_cfg[$target_year]['data_dir'] = $ddir;
					$years_cfg[$target_year]['external_path'] = rtrim($ext_path, "/\\");
					if (mo_years_save_config($years_cfg, $latest_year)) {
						$GLOBALS['MO_YEARS'] = $years_cfg;
						$mo_msg = "ปี พ.ศ. {$target_year}: " . $mres['message'] . ' 🔗';
						if (function_exists('mo_sec_audit_log')) {
							mo_sec_audit_log('mount_year_folder', (string)($_SESSION['admin_user'] ?? 'admin'), "Mount ปี พ.ศ. {$target_year} ({$ddir} -> {$ext_path})", 'admin');
						}
					} else {
						$mo_err = 'สร้าง Symlink สำเร็จ แต่ไม่สามารถบันทึก includes/years_config.json ได้';
					}
				} else {
					$mo_err = "ปี พ.ศ. {$target_year}: " . $mres['message'];
					if (!empty($mres['cmd'])) {
						$mo_cmd_hint = $mres['cmd'];
					}
				}
			}
		}

		// 3) ยกเลิกการ Mount (ลบเฉพาะ Symlink ไม่ลบไฟล์จริงที่ปลายทาง)
		elseif ($act === 'unmount_year') {
			$target_year = trim((string)($_POST['target_year'] ?? ''));
			if (!isset($years_cfg[$target_year])) {
				$mo_err = 'ไม่พบปี พ.ศ. ที่ต้องการยกเลิกการ Mount';
			} else {
				$ddir = isset($years_cfg[$target_year]['data_dir']) && trim((string)$years_cfg[$target_year]['data_dir']) !== ''
					? trim((string)$years_cfg[$target_year]['data_dir'], "/\\")
					: ('data' . $target_year);
				$ures = mo_years_unmount_symlink($ddir);
				if (!empty($ures['ok'])) {
					$years_cfg[$target_year]['external_path'] = '';
					if (mo_years_save_config($years_cfg, $latest_year)) {
						$GLOBALS['MO_YEARS'] = $years_cfg;
						$mo_msg = "ปี พ.ศ. {$target_year}: " . $ures['message'];
						if (function_exists('mo_sec_audit_log')) {
							mo_sec_audit_log('unmount_year_folder', (string)($_SESSION['admin_user'] ?? 'admin'), "ยกเลิก Mount ปี พ.ศ. {$target_year} ({$ddir})", 'admin');
						}
					} else {
						$mo_err = 'ลบ Symlink แล้ว แต่ไม่สามารถบันทึก includes/years_config.json ได้';
					}
				} else {
					$mo_err = "ปี พ.ศ. {$target_year}: " . $ures['message'];
				}
			}
		}
	}

	// โหลดค่าล่าสุดหลัง POST
	$full_cfg = mo_years_load_config();
	$years_cfg = $full_cfg['years'];
	$latest_year = $full_cfg['latest_year'];
	krsort($years_cfg, SORT_STRING);
}

$reports = array();
$ok_years_count = 0;
$missing_years_count = 0;
$perm_issue_years_count = 0;
$mounted_years_count = 0;

foreach ($years_cfg as $yr => $ycfg) {
	$rep = mo_ds_inspect_year($mo_root, $yr, $ycfg, $subfolders);
	$reports[] = $rep;
	if ($rep['main']['is_link']) {
		$mounted_years_count++;
	}
	if ($rep['all_ok']) {
		$ok_years_count++;
	} else {
		if (!$rep['main']['exists'] || !empty($rep['missing'])) {
			$missing_years_count++;
		}
		if (($rep['main']['exists'] && (!$rep['main']['readable'] || !$rep['main']['writable'])) || !empty($rep['unreadable']) || !empty($rep['unwritable'])) {
			$perm_issue_years_count++;
		}
	}
}

$repair_csrf = mo_form_token_new('data_subfolders_repair');
$total_years = count($reports);
$is_win = (DIRECTORY_SEPARATOR === '\\');
?>
<div class="container-lg py-3 px-2 px-md-3" style="max-width:1080px;">
<?php
mo_ui_page_header(
	'จัดการ / Mount โฟลเดอร์ไฟล์แนบรายปี (Data Folders & Symlink)',
	'Mount เชื่อมโฟลเดอร์ไฟล์แนบจาก Path ภายนอก (Symlink) และตรวจสอบโฟลเดอร์ย่อยทั้ง ' . $total_expected . ' โฟลเดอร์ในแต่ละปี พ.ศ.',
	array(
		array('label' => '← กลับหน้าจัดการระบบ', 'href' => 'index.php?name=admin&file=main', 'class' => 'btn-outline-secondary'),
		array('label' => 'จัดการปี พ.ศ.', 'href' => 'index.php?name=admin&file=manage_years', 'class' => 'btn-outline-primary'),
	)
);
mo_ui_alert($mo_msg, 'success');
mo_ui_alert($mo_err, 'danger');
if ($mo_cmd_hint !== '') {
?>
	<div class="alert alert-warning py-2 px-3 small d-flex flex-wrap align-items-center justify-content-between gap-2">
		<div>
			<strong>คำสั่ง Terminal สำรอง:</strong>
			<code id="mo-err-cmd" class="user-select-all ms-1"><?=mo_e($mo_cmd_hint);?></code>
		</div>
		<button type="button" class="btn btn-sm btn-outline-dark" onclick="moCopyText('mo-err-cmd', this)">คัดลอกคำสั่ง</button>
	</div>
<?php } ?>

	<div class="row g-3 mb-3">
		<div class="col-6 col-md-3">
			<div class="card border shadow-sm h-100">
				<div class="card-body py-2 px-3">
					<div class="small text-muted">ปี พ.ศ. ในระบบ</div>
					<div class="fs-4 fw-bold text-dark"><?=number_format($total_years);?> ปี</div>
					<div class="small text-muted">Mount (Symlink): <strong class="text-primary"><?=number_format($mounted_years_count);?></strong> ปี</div>
				</div>
			</div>
		</div>
		<div class="col-6 col-md-3">
			<div class="card border shadow-sm h-100">
				<div class="card-body py-2 px-3">
					<div class="small text-muted">ครบ &amp; อ่าน/เขียนได้</div>
					<div class="fs-4 fw-bold text-success"><?=number_format($ok_years_count);?> ปี</div>
				</div>
			</div>
		</div>
		<div class="col-6 col-md-3">
			<div class="card border shadow-sm h-100">
				<div class="card-body py-2 px-3">
					<div class="small text-muted">โฟลเดอร์ไม่ครบ</div>
					<div class="fs-4 fw-bold <?=$missing_years_count > 0 ? 'text-warning' : 'text-secondary';?>"><?=number_format($missing_years_count);?> ปี</div>
				</div>
			</div>
		</div>
		<div class="col-6 col-md-3">
			<div class="card border shadow-sm h-100">
				<div class="card-body py-2 px-3">
					<div class="small text-muted">ติดสิทธิ์อ่าน/เขียน</div>
					<div class="fs-4 fw-bold <?=$perm_issue_years_count > 0 ? 'text-danger' : 'text-secondary';?>"><?=number_format($perm_issue_years_count);?> ปี</div>
				</div>
			</div>
		</div>
	</div>

	<!-- ฟอร์ม Mount / เปลี่ยน Path โฟลเดอร์รายปี -->
	<div id="mo-mount-card" class="card border-primary shadow-sm mb-3">
		<div class="card-header bg-primary bg-opacity-10 d-flex flex-wrap justify-content-between align-items-center gap-2">
			<div class="fw-bold text-primary">🔗 Mount / เปลี่ยน Path โฟลเดอร์ไฟล์แนบรายปี (Symlink)</div>
			<span class="small text-muted">Web Root: <code><?=mo_e($mo_root);?></code></span>
		</div>
		<div class="card-body">
			<form method="post" action="index.php?name=admin&amp;file=data_subfolders" autocomplete="off">
				<input type="hidden" name="mo_ds_action" value="mount_year">
				<input type="hidden" name="csrf_token" value="<?=mo_e($repair_csrf);?>">

				<div class="row g-3 align-items-end">
					<div class="col-12 col-md-3">
						<label class="form-label fw-semibold small" for="mo-mount-year">เลือกปี พ.ศ.</label>
						<select id="mo-mount-year" name="target_year" class="form-select form-select-sm" required onchange="moUpdateMountPreview()">
							<option value="">-- เลือกปี พ.ศ. --</option>
							<?php foreach ($reports as $rep) {
								$cur_target = $rep['main']['link_target'] !== '' ? $rep['main']['link_target'] : $rep['external_path'];
							?>
								<option value="<?=mo_e($rep['year']);?>"
									data-datadir="<?=mo_e($rep['data_dir']);?>"
									data-path="<?=mo_e($cur_target);?>"
									<?=$prefill_year === $rep['year'] ? 'selected' : '';?>>
									พ.ศ. <?=mo_e($rep['year']);?> (<?=mo_e($rep['data_dir']);?>/)
								</option>
							<?php } ?>
						</select>
					</div>
					<div class="col-12 col-md-6">
						<label class="form-label fw-semibold small" for="mo-mount-path">Path โฟลเดอร์ปลายทาง (Full Path บนเซิร์ฟเวอร์)</label>
						<input id="mo-mount-path" type="text" name="external_path" value="<?=mo_e($prefill_path);?>"
							class="form-control form-control-sm font-monospace"
							placeholder="<?=$is_win ? 'เช่น D:\data_archive\data2568' : 'เช่น /www/wwwroot/myoffice68.sesaok.go.th/data หรือ /mnt/nas/data2569';?>"
							required oninput="moUpdateMountPreview()">
					</div>
					<div class="col-12 col-md-3">
						<button type="submit" class="btn btn-primary btn-sm fw-bold w-100 py-2" onclick="return confirm('ยืนยัน Mount (สร้าง Symlink) โฟลเดอร์ไฟล์แนบของปีที่เลือกไปยัง Path ปลายทางนี้?');">
							🔗 Mount โฟลเดอร์ทันที
						</button>
					</div>

					<div class="col-12">
						<div class="d-flex flex-wrap gap-3 small">
							<div class="form-check m-0">
								<input class="form-check-input" type="checkbox" id="mo-mount-backup" name="backup_existing" value="1">
								<label class="form-check-label" for="mo-mount-backup">
									สำรองโฟลเดอร์เดิมอัตโนมัติ (เปลี่ยนชื่อเป็น <code>data25XX_bak_...</code>) หากโฟลเดอร์เดิมมีไฟล์อยู่แล้ว
								</label>
							</div>
							<div class="form-check m-0">
								<input class="form-check-input" type="checkbox" id="mo-mount-createsubs" name="create_subfolders" value="1">
								<label class="form-check-label" for="mo-mount-createsubs">
									สร้างโฟลเดอร์ย่อยที่ขาดทั้ง <?=$total_expected;?> โฟลเดอร์ในปลายทางอัตโนมัติ
								</label>
							</div>
						</div>
					</div>

					<div class="col-12">
						<div class="bg-light border rounded px-3 py-2 small d-flex flex-wrap align-items-center justify-content-between gap-2">
							<div class="text-muted">
								<strong>คำสั่ง Terminal (สำรองกรณีติด <code>open_basedir</code>):</strong>
								<code id="mo-mount-cmd-preview" class="text-dark user-select-all ms-1">เลือกปี พ.ศ. และกรอก Path ปลายทางเพื่อดูคำสั่ง</code>
							</div>
							<button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" onclick="moCopyText('mo-mount-cmd-preview', this)">คัดลอก</button>
						</div>
					</div>
				</div>
			</form>
		</div>
	</div>

	<div class="card shadow-sm border">
		<div class="card-header bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
			<div>
				<h6 class="fw-bold mb-0">📁 ผลการตรวจสอบโฟลเดอร์ไฟล์แนบรายปี (<?=number_format($total_expected);?> โฟลเดอร์ย่อย/ปี)</h6>
				<div class="small text-muted">รายการมาตรฐาน: <code><?=mo_e(implode(', ', $subfolders));?></code></div>
			</div>
			<div class="d-flex flex-wrap gap-2 align-items-center">
				<a href="index.php?name=admin&amp;file=data_subfolders" class="btn btn-sm btn-outline-secondary">🔄 ตรวจซ้ำอีกครั้ง</a>
				<?php if ($missing_years_count > 0) { ?>
				<form method="post" action="index.php?name=admin&amp;file=data_subfolders" class="m-0">
					<input type="hidden" name="mo_ds_action" value="repair_all">
					<input type="hidden" name="csrf_token" value="<?=mo_e($repair_csrf);?>">
					<button type="submit" class="btn btn-sm btn-warning fw-semibold" onclick="return confirm('ยืนยันสร้างโฟลเดอร์หลักและโฟลเดอร์ย่อยที่ขาดทั้งหมดในทุกปี พ.ศ. ?');">
						🛠️ สร้างโฟลเดอร์ที่ขาดทั้งหมด
					</button>
				</form>
				<?php } ?>
			</div>
		</div>
		<div class="card-body p-0">
			<?php if (empty($reports)) { ?>
				<div class="p-4 text-center text-muted">ยังไม่มีข้อมูลปี พ.ศ. ในระบบ</div>
			<?php } else { ?>
			<div class="table-responsive">
				<table class="table table-hover table-bordered align-middle mb-0 small">
					<thead class="table-light">
						<tr>
							<th style="width:125px;">ปี พ.ศ.</th>
							<th style="width:255px;">โฟลเดอร์หลัก / Mount Path</th>
							<th class="text-center" style="width:155px;">โฟลเดอร์ย่อย (<?=$total_expected;?>)</th>
							<th>สถานะและรายละเอียด</th>
							<th class="text-center" style="width:175px;">จัดการ</th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($reports as $rep) {
						$is_active_yr = defined('MO_ACTIVE_YEAR') && (string)MO_ACTIVE_YEAR === $rep['year'];
						$is_latest_yr = defined('MO_LATEST_YEAR') && (string)MO_LATEST_YEAR === $rep['year'];
						$m = $rep['main'];
						$cur_target = $m['link_target'] !== '' ? $m['link_target'] : $rep['external_path'];
						$needs_remount = ($rep['external_path'] !== '' && (!$m['is_link'] || !$m['exists']));
					?>
						<tr>
							<td>
								<div class="fw-bold fs-6">พ.ศ. <?=mo_e($rep['year']);?></div>
								<div class="d-flex flex-wrap gap-1 mt-1">
									<?php if ($is_latest_yr) { ?><span class="badge text-bg-primary">ปีหลัก Login</span><?php } ?>
									<?php if ($is_active_yr) { ?><span class="badge text-bg-info">กำลังใช้งาน</span><?php } ?>
									<?php if ($rep['readonly']) { ?><span class="badge text-bg-secondary">Read-only</span><?php } ?>
								</div>
							</td>
							<td>
								<div>
									<code><?=mo_e($rep['data_dir']);?>/</code>
									<?php if ($m['is_link']) { ?>
										<span class="badge text-bg-primary">🔗 Symlink</span>
									<?php } elseif ($m['exists']) { ?>
										<span class="badge text-bg-light border text-dark">📁 ในเว็บ</span>
									<?php } ?>
								</div>
								<?php if ($m['is_link'] && $m['link_target'] !== '') { ?>
									<div class="text-primary font-monospace mt-1 text-break" style="font-size:11px;">→ <?=mo_e($m['link_target']);?></div>
								<?php } elseif ($rep['external_path'] !== '') { ?>
									<div class="text-warning-emphasis font-monospace mt-1 text-break" style="font-size:11px;">⚠️ ตั้งค่าไว้: <?=mo_e($rep['external_path']);?></div>
								<?php } ?>
								<div class="mt-1 d-flex flex-wrap gap-1">
									<?php if ($m['exists']) { ?>
										<span class="badge <?=$m['readable'] ? 'text-bg-success' : 'text-bg-danger';?>">อ่าน: <?=$m['readable'] ? 'ได้' : 'ไม่ได้';?></span>
										<span class="badge <?=$m['writable'] ? 'text-bg-success' : 'text-bg-danger';?>">เขียน: <?=$m['writable'] ? 'ได้' : 'ไม่ได้';?></span>
										<span class="badge <?=$rep['has_htaccess'] ? 'text-bg-light border text-success' : 'text-bg-light border text-muted';?>">.htaccess: <?=$rep['has_htaccess'] ? 'มี' : 'ไม่มี';?></span>
									<?php } else { ?>
										<span class="badge text-bg-danger"><?=$m['is_link'] ? 'Symlink ชี้ไม่เจอปลายทาง' : 'ไม่พบโฟลเดอร์หลัก';?></span>
									<?php } ?>
								</div>
							</td>
							<td class="text-center">
								<div class="fw-bold <?=$rep['exists_count'] === $rep['total_subs'] ? 'text-success' : 'text-warning';?>">
									มี <?=intval($rep['exists_count']);?> / <?=intval($rep['total_subs']);?>
								</div>
								<div class="text-muted mt-1" style="font-size:11.5px;">
									อ่านได้: <strong class="<?=$rep['read_count'] === $rep['total_subs'] ? 'text-success' : 'text-danger';?>"><?=intval($rep['read_count']);?></strong>
									· เขียนได้: <strong class="<?=$rep['write_count'] === $rep['total_subs'] ? 'text-success' : 'text-danger';?>"><?=intval($rep['write_count']);?></strong>
								</div>
							</td>
							<td>
								<?php if ($rep['all_ok']) { ?>
									<span class="badge text-bg-success">✅ ครบทั้ง <?=intval($rep['total_subs']);?> โฟลเดอร์ และอ่าน/เขียนได้ปกติ</span>
								<?php } else { ?>
									<?php if (!$m['exists']) { ?>
										<div class="text-danger fw-semibold">❌ ไม่พบโฟลเดอร์หลัก <code><?=mo_e($rep['data_dir']);?>/</code></div>
									<?php } else { ?>
										<?php if (!$m['readable'] || !$m['writable']) { ?>
											<div class="text-danger fw-semibold">
												❌ โฟลเดอร์หลักติดสิทธิ์: <?=!$m['readable'] ? 'อ่านไม่ได้ ' : '';?><?=!$m['writable'] ? 'เขียนไม่ได้' : '';?>
											</div>
										<?php } ?>
										<?php if (!empty($rep['missing'])) { ?>
											<div class="text-warning-emphasis mb-1">
												<strong>⚠️ ขาด <?=count($rep['missing']);?> โฟลเดอร์:</strong>
												<code><?=mo_e(implode(', ', $rep['missing']));?></code>
											</div>
										<?php } ?>
										<?php if (!empty($rep['unreadable'])) { ?>
											<div class="text-danger mb-1">
												<strong>🚫 อ่านไม่ได้ (<?=count($rep['unreadable']);?>):</strong>
												<code><?=mo_e(implode(', ', $rep['unreadable']));?></code>
											</div>
										<?php } ?>
										<?php if (!empty($rep['unwritable'])) { ?>
											<div class="text-danger mb-1">
												<strong>🔒 เขียนไม่ได้ (<?=count($rep['unwritable']);?>):</strong>
												<code><?=mo_e(implode(', ', $rep['unwritable']));?></code>
											</div>
										<?php } ?>
									<?php } ?>
								<?php } ?>

								<details class="mt-2">
									<summary class="text-primary" style="cursor:pointer; user-select:none;">ดูรายละเอียดทั้ง <?=intval($rep['total_subs']);?> โฟลเดอร์</summary>
									<div class="row row-cols-2 row-cols-sm-3 row-cols-md-4 g-1 mt-1">
										<?php foreach ($rep['sub_details'] as $sub_name => $st) {
											if (!$st['exists']) {
												$cls = 'border-danger-subtle bg-danger-subtle text-danger-emphasis';
												$status_txt = 'ขาด';
											} elseif (!$st['readable'] || !$st['writable']) {
												$cls = 'border-warning-subtle bg-warning-subtle text-warning-emphasis';
												$status_txt = ($st['readable'] ? 'R' : '-') . '/' . ($st['writable'] ? 'W' : '-');
											} else {
												$cls = 'border-success-subtle bg-success-subtle text-success-emphasis';
												$status_txt = 'R/W';
											}
										?>
										<div class="col">
											<div class="border rounded px-2 py-1 d-flex justify-content-between align-items-center <?=$cls;?>" style="font-size:11px;">
												<code class="text-reset"><?=mo_e($sub_name);?></code>
												<span class="fw-bold"><?=mo_e($status_txt);?></span>
											</div>
										</div>
										<?php } ?>
									</div>
								</details>
							</td>
							<td class="text-center">
								<div class="d-flex flex-column gap-1">
									<button type="button" class="btn btn-sm btn-outline-primary"
										onclick="moPickMountYear('<?=mo_e($rep['year']);?>', '<?=mo_e($cur_target);?>')">
										🔗 <?=$m['is_link'] ? 'เปลี่ยน Path' : 'Mount โฟลเดอร์';?>
									</button>

									<?php if ($needs_remount) { ?>
									<form method="post" action="index.php?name=admin&amp;file=data_subfolders" class="m-0">
										<input type="hidden" name="mo_ds_action" value="remount_year">
										<input type="hidden" name="target_year" value="<?=mo_e($rep['year']);?>">
										<input type="hidden" name="csrf_token" value="<?=mo_e($repair_csrf);?>">
										<button type="submit" class="btn btn-sm btn-warning w-100" onclick="return confirm('Re-Mount ปี พ.ศ. <?=mo_e($rep['year']);?> ไปยัง <?=mo_e($rep['external_path']);?> ?');">
											🔁 Re-Mount
										</button>
									</form>
									<?php } ?>

									<?php if ($m['is_link'] || $rep['external_path'] !== '') { ?>
									<form method="post" action="index.php?name=admin&amp;file=data_subfolders" class="m-0">
										<input type="hidden" name="mo_ds_action" value="unmount_year">
										<input type="hidden" name="target_year" value="<?=mo_e($rep['year']);?>">
										<input type="hidden" name="csrf_token" value="<?=mo_e($repair_csrf);?>">
										<button type="submit" class="btn btn-sm btn-outline-danger w-100" onclick="return confirm('ยกเลิกการ Mount (ลบเฉพาะ Symlink) ของปี พ.ศ. <?=mo_e($rep['year']);?>?\n\n(ไฟล์จริงในโฟลเดอร์ปลายทางจะไม่ถูกลบ)');">
											🔓 ยกเลิก Mount
										</button>
									</form>
									<?php } ?>

									<?php if (!$m['exists'] || !empty($rep['missing'])) { ?>
									<form method="post" action="index.php?name=admin&amp;file=data_subfolders" class="m-0">
										<input type="hidden" name="mo_ds_action" value="repair_year">
										<input type="hidden" name="target_year" value="<?=mo_e($rep['year']);?>">
										<input type="hidden" name="csrf_token" value="<?=mo_e($repair_csrf);?>">
										<button type="submit" class="btn btn-sm btn-outline-secondary w-100" onclick="return confirm('สร้างโฟลเดอร์หลักและโฟลเดอร์ย่อยที่ขาดสำหรับปี พ.ศ. <?=mo_e($rep['year']);?> (<?=mo_e($rep['data_dir']);?>/) ?');">
											🛠️ สร้างที่ขาด
										</button>
									</form>
									<?php } ?>
								</div>
							</td>
						</tr>
					<?php } ?>
					</tbody>
				</table>
			</div>
			<?php } ?>
		</div>
	</div>
</div>
<script>
var MO_WEB_ROOT = <?=json_encode($mo_root);?>;
var MO_IS_WIN = <?=$is_win ? 'true' : 'false';?>;

function moPickMountYear(yr, currentPath) {
	var sel = document.getElementById('mo-mount-year');
	var inp = document.getElementById('mo-mount-path');
	var card = document.getElementById('mo-mount-card');
	if (sel) sel.value = yr;
	if (inp) {
		inp.value = currentPath || '';
		inp.focus();
	}
	moUpdateMountPreview();
	if (card && card.scrollIntoView) {
		card.scrollIntoView({ behavior: 'smooth', block: 'start' });
	}
}

function moUpdateMountPreview() {
	var sel = document.getElementById('mo-mount-year');
	var inp = document.getElementById('mo-mount-path');
	var out = document.getElementById('mo-mount-cmd-preview');
	if (!sel || !inp || !out) return;
	var opt = sel.options[sel.selectedIndex];
	var ddir = opt ? (opt.getAttribute('data-datadir') || '') : '';
	var path = (inp.value || '').trim();
	if (!ddir || !path) {
		out.textContent = 'เลือกปี พ.ศ. และกรอก Path ปลายทางเพื่อดูคำสั่ง';
		return;
	}
	var sep = MO_IS_WIN ? '\\' : '/';
	var linkPath = MO_WEB_ROOT.replace(/[\\\/]+$/, '') + sep + ddir;
	if (MO_IS_WIN) {
		out.textContent = 'mklink /D "' + linkPath + '" "' + path + '"';
	} else {
		out.textContent = "ln -sfn '" + path.replace(/'/g, "'\\''") + "' '" + linkPath.replace(/'/g, "'\\''") + "'";
	}
}

function moCopyText(elId, btn) {
	var el = document.getElementById(elId);
	if (!el) return;
	var txt = el.textContent || '';
	if (!txt) return;
	if (navigator.clipboard && navigator.clipboard.writeText) {
		navigator.clipboard.writeText(txt).then(function() {
			if (btn) {
				var old = btn.textContent;
				btn.textContent = 'คัดลอกแล้ว ✓';
				setTimeout(function() { btn.textContent = old; }, 1500);
			}
		});
	}
}

moUpdateMountPreview();
</script>
