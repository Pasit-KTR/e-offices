<?php
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);

$mo_msg = '';
$mo_err = '';
$mo_root = dirname(dirname(dirname(__FILE__)));

/**
 * ตรวจสอบสถานะโฟลเดอร์เดี่ยว (มีอยู่ / Symlink / อ่านได้ / เขียนได้)
 */
function mo_ds_inspect_dir($path) {
	$is_link = @is_link($path);
	$exists = @is_dir($path);
	return array(
		'exists'   => $exists,
		'is_link'  => $is_link,
		'readable' => $exists && @is_readable($path),
		'writable' => $exists && @is_writable($path),
	);
}

/**
 * ตรวจสอบโฟลเดอร์หลักและโฟลเดอร์ย่อยทั้ง 32 โฟลเดอร์ของปี พ.ศ. หนึ่งๆ
 */
function mo_ds_inspect_year($root, $year, $ycfg, $subfolders) {
	$data_dir = isset($ycfg['data_dir']) && trim((string)$ycfg['data_dir']) !== ''
		? trim((string)$ycfg['data_dir'], "/\\")
		: 'data';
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
		'year'         => (string)$year,
		'data_dir'     => $data_dir,
		'base_path'    => $base_path,
		'readonly'     => !empty($ycfg['readonly']),
		'main'         => $main,
		'has_htaccess' => $has_htaccess,
		'total_subs'   => $total,
		'exists_count' => $exists_count,
		'read_count'   => $read_count,
		'write_count'  => $write_count,
		'missing'      => $missing,
		'unreadable'   => $unreadable,
		'unwritable'   => $unwritable,
		'sub_details'  => $sub_details,
		'all_ok'       => $main_ok && $subs_ok,
	);
}

$years_cfg = mo_years_list();
if (!is_array($years_cfg)) {
	$years_cfg = array();
}
krsort($years_cfg, SORT_STRING);

$subfolders = mo_years_data_subfolders();
$total_expected = count($subfolders);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mo_ds_action'])) {
	$csrf_ok = mo_form_token_ok('data_subfolders_repair', isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '');
	if (!$csrf_ok) {
		$mo_err = 'แบบฟอร์มหมดอายุหรือส่งซ้ำ กรุณาลองใหม่อีกครั้ง';
	} else {
		$act = (string)$_POST['mo_ds_action'];
		$targets = array();

		if ($act === 'repair_year') {
			$target_year = trim((string)($_POST['target_year'] ?? ''));
			if (isset($years_cfg[$target_year])) {
				$targets[$target_year] = $years_cfg[$target_year];
			} else {
				$mo_err = 'ไม่พบปี พ.ศ. ที่ระบุในระบบ';
			}
		} elseif ($act === 'repair_all') {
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
}

$reports = array();
$ok_years_count = 0;
$missing_years_count = 0;
$perm_issue_years_count = 0;

foreach ($years_cfg as $yr => $ycfg) {
	$rep = mo_ds_inspect_year($mo_root, $yr, $ycfg, $subfolders);
	$reports[] = $rep;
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
?>
<div class="container-lg py-3 px-2 px-md-3" style="max-width:1040px;">
<?php
mo_ui_page_header(
	'ตรวจโฟลเดอร์ไฟล์แนบรายปี (Data Subfolders)',
	'ตรวจสอบโฟลเดอร์หลักและโฟลเดอร์ย่อยทั้ง ' . $total_expected . ' โฟลเดอร์ในแต่ละปี พ.ศ. ว่ามีครบถ้วน และสามารถอ่าน/เขียนไฟล์ได้หรือไม่',
	array(
		array('label' => '← กลับหน้าจัดการระบบ', 'href' => 'index.php?name=admin&file=main', 'class' => 'btn-outline-secondary'),
		array('label' => 'จัดการปี พ.ศ.', 'href' => 'index.php?name=admin&file=manage_years', 'class' => 'btn-outline-primary'),
	)
);
mo_ui_alert($mo_msg, 'success');
mo_ui_alert($mo_err, 'danger');
?>

	<div class="row g-3 mb-3">
		<div class="col-6 col-md-3">
			<div class="card border shadow-sm h-100">
				<div class="card-body py-2 px-3">
					<div class="small text-muted">ปี พ.ศ. ในระบบ</div>
					<div class="fs-4 fw-bold text-dark"><?=number_format($total_years);?> ปี</div>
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
							<th style="width:130px;">ปี พ.ศ.</th>
							<th style="width:220px;">โฟลเดอร์หลัก</th>
							<th class="text-center" style="width:170px;">โฟลเดอร์ย่อย (<?=$total_expected;?>)</th>
							<th>สถานะและรายละเอียด</th>
							<th class="text-center" style="width:150px;">จัดการ</th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($reports as $rep) {
						$is_active_yr = defined('MO_ACTIVE_YEAR') && (string)MO_ACTIVE_YEAR === $rep['year'];
						$is_latest_yr = defined('MO_LATEST_YEAR') && (string)MO_LATEST_YEAR === $rep['year'];
						$m = $rep['main'];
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
								<div><code><?=mo_e($rep['data_dir']);?>/</code><?php if ($m['is_link']) { ?> <span class="badge text-bg-light border text-dark">Symlink</span><?php } ?></div>
								<div class="mt-1 d-flex flex-wrap gap-1">
									<?php if ($m['exists']) { ?>
										<span class="badge <?=$m['readable'] ? 'text-bg-success' : 'text-bg-danger';?>">อ่าน: <?=$m['readable'] ? 'ได้' : 'ไม่ได้';?></span>
										<span class="badge <?=$m['writable'] ? 'text-bg-success' : 'text-bg-danger';?>">เขียน: <?=$m['writable'] ? 'ได้' : 'ไม่ได้';?></span>
										<span class="badge <?=$rep['has_htaccess'] ? 'text-bg-light border text-success' : 'text-bg-light border text-muted';?>">.htaccess: <?=$rep['has_htaccess'] ? 'มี' : 'ไม่มี';?></span>
									<?php } else { ?>
										<span class="badge text-bg-danger">ไม่พบโฟลเดอร์หลัก</span>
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
								<?php if (!$m['exists'] || !empty($rep['missing'])) { ?>
									<form method="post" action="index.php?name=admin&amp;file=data_subfolders" class="m-0">
										<input type="hidden" name="mo_ds_action" value="repair_year">
										<input type="hidden" name="target_year" value="<?=mo_e($rep['year']);?>">
										<input type="hidden" name="csrf_token" value="<?=mo_e($repair_csrf);?>">
										<button type="submit" class="btn btn-sm btn-outline-primary" onclick="return confirm('สร้างโฟลเดอร์หลักและโฟลเดอร์ย่อยที่ขาดสำหรับปี พ.ศ. <?=mo_e($rep['year']);?> (<?=mo_e($rep['data_dir']);?>/) ?');">
											🛠️ สร้างที่ขาด
										</button>
									</form>
								<?php } else { ?>
									<span class="text-muted">—</span>
								<?php } ?>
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
