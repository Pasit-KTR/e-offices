<?php
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);

$mo_msg = '';
$mo_err = '';
$mo_root = dirname(dirname(dirname(__FILE__)));

/**
 * ค้นหาโฟลเดอร์ laysen ของปีที่กำลังเปิดดู (ตรวจทั้งใน DATA_DIR/laysen และโฟลเดอร์ข้างเคียงกรณี DATA_DIR เป็น Symlink ไปเว็บเก่า)
 */
function mo_snap_find_year_laysen_dirs($root) {
	$found = array();
	$data_rel = defined('DATA_DIR') ? trim((string)DATA_DIR, "/\\") : 'data';
	$data_abs = $root . DIRECTORY_SEPARATOR . $data_rel;

	$candidates = array();
	$candidates[] = $data_abs . DIRECTORY_SEPARATOR . 'laysen';
	$real_data = @realpath($data_abs);
	if ($real_data !== false && is_dir($real_data)) {
		$candidates[] = $real_data . DIRECTORY_SEPARATOR . 'laysen';
		$parent_dir = dirname($real_data);
		if ($parent_dir !== '' && @realpath($parent_dir) !== @realpath($root)) {
			$candidates[] = $parent_dir . DIRECTORY_SEPARATOR . 'laysen';
		}
	}

	$dst_real = @realpath($root . DIRECTORY_SEPARATOR . 'laysen');
	$seen = array();
	foreach ($candidates as $cand) {
		$r = @realpath($cand);
		if ($r !== false && is_dir($r) && $r !== $dst_real && !isset($seen[$r])) {
			$seen[$r] = true;
			$found[] = $r;
		}
	}
	return $found;
}

/**
 * คัดลอกไฟล์ลายเซ็นจากโฟลเดอร์ laysen ของปีนั้นเข้าสู่ laysen/ หลัก (เฉพาะไฟล์ที่ยังไม่มี ไม่เขียนทับไฟล์เดิม)
 */
function mo_snap_sync_year_laysen($root) {
	$dst_dir = $root . DIRECTORY_SEPARATOR . 'laysen';
	if (!is_dir($dst_dir)) {
		@mkdir($dst_dir, 0775, true);
	}
	$src_dirs = mo_snap_find_year_laysen_dirs($root);
	$copied = 0;
	$skipped = 0;
	$scanned = 0;
	$allow_ext = array('png', 'jpg', 'jpeg', 'gif', 'webp');

	foreach ($src_dirs as $sdir) {
		$items = @scandir($sdir);
		if (!is_array($items)) continue;
		foreach ($items as $fn) {
			if ($fn === '.' || $fn === '..') continue;
			$src_file = $sdir . DIRECTORY_SEPARATOR . $fn;
			if (!is_file($src_file)) continue;
			$ext = strtolower(pathinfo($fn, PATHINFO_EXTENSION));
			if (!in_array($ext, $allow_ext, true)) continue;
			$scanned++;
			$dst_file = $dst_dir . DIRECTORY_SEPARATOR . $fn;
			if (is_file($dst_file)) {
				$skipped++;
			} elseif (@copy($src_file, $dst_file)) {
				$copied++;
			}
		}
	}
	return array(
		'src_dirs' => $src_dirs,
		'scanned'  => $scanned,
		'copied'   => $copied,
		'skipped'  => $skipped,
	);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['run_unified_snapshot_backfill'])) {
	if (mo_form_token_ok('unified_snapshot_backfill', isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
		@set_time_limit(240);
		$errs = array();
		$parts = array();

		// 1) คัดลอกไฟล์ลายเซ็นจากโฟลเดอร์ laysen ของปีนั้นเข้าสู่ laysen/ หลัก (ไม่ทับไฟล์เดิม)
		$sync = mo_snap_sync_year_laysen($mo_root);
		if (!empty($sync['src_dirs'])) {
			$parts[] = 'ไฟล์ลายเซ็น: คัดลอกเพิ่ม ' . intval($sync['copied']) . ' ไฟล์ (มีอยู่แล้วข้าม ' . intval($sync['skipped']) . ' ไฟล์)';
		} else {
			$parts[] = 'ไม่พบโฟลเดอร์ laysen ใน ' . (defined('DATA_DIR') ? DATA_DIR : 'data') . ' (ข้ามขั้นตอนคัดลอก)';
		}

		// 2) ล็อก Snapshot บันทึกข้อความ (tkk1)
		$r1 = mo_tkk1_backfill_snapshots();
		if ($r1['ok']) {
			$parts[] = 'บันทึกข้อความ ' . intval($r1['tkk1_updated']) . ' ฉบับ + ลงนาม ' . intval($r1['comment_updated']) . ' รายการ';
		} else {
			$errs[] = 'tkk1: ' . (!empty($r1['error']) ? $r1['error'] : 'ไม่สำเร็จ');
		}

		// 3) ล็อก Snapshot ขออนุญาตไปราชการ (approval)
		$r2 = mo_approval_backfill_snapshots();
		if ($r2['ok']) {
			$parts[] = 'ขอไปราชการ ' . intval($r2['approval_updated']) . ' ฉบับ + ลงนาม ' . intval($r2['comment_updated']) . ' รายการ';
		} else {
			$errs[] = 'approval: ' . (!empty($r2['error']) ? $r2['error'] : 'ไม่สำเร็จ');
		}

		// 4) ล็อก Snapshot ตาราง _comment อื่นทั้งหมด (car, tkk2-tkk9, tkknola)
		$r3 = mo_comment_backfill_all_snapshots();
		if ($r3['ok']) {
			$parts[] = 'ตาราง _comment อื่นทั้งหมด ' . intval($r3['total_updated']) . ' รายการ';
		} else {
			$errs[] = '_comment อื่น: ' . (!empty($r3['error']) ? $r3['error'] : 'ไม่สำเร็จ');
		}

		// 5) ล็อก Snapshot เอกสารหลักอื่นทั้งหมด (tkk6, tkknola, car, supper)
		if (function_exists('mo_doc_backfill_all_snapshots')) {
			$r4 = mo_doc_backfill_all_snapshots();
			if ($r4['ok']) {
				$parts[] = 'เอกสารหลัก (ลา/ยกเลิกลา/จองรถ/นิเทศ) ' . intval($r4['created']) . ' รายการ';
			} else {
				$errs[] = 'เอกสารหลักอื่น: ' . (!empty($r4['error']) ? $r4['error'] : 'ไม่สำเร็จ');
			}
		}

		if (empty($errs)) {
			$mo_msg = 'ดำเนินการล็อก Snapshot ทั้งหมดของปี พ.ศ. ' . MO_ACTIVE_YEAR . ' เรียบร้อยแล้ว! — ' . implode(' · ', $parts);
			if (function_exists('mo_sec_audit_log')) {
				mo_sec_audit_log('snapshot_backfill_all', (string)($_SESSION['admin_user'] ?? 'admin'), $mo_msg, 'admin');
			}
		} else {
			$mo_err = 'พบข้อผิดพลาดบางส่วน: ' . implode(' | ', $errs);
			if (!empty($parts)) $mo_msg = 'ส่วนที่สำเร็จ: ' . implode(' · ', $parts);
		}
	} else {
		$mo_err = 'แบบฟอร์มหมดอายุหรือส่งซ้ำ กรุณาลองใหม่อีกครั้ง';
	}
}

$tkk1_snap_stats     = mo_tkk1_snapshot_stats();
$approval_snap_stats = mo_approval_snapshot_stats();
$all_cmt_snap_stats  = mo_comment_snapshot_stats();
$doc_snap_stats      = function_exists('mo_doc_snapshot_stats') ? mo_doc_snapshot_stats() : array('total' => 0, 'snapped' => 0, 'missing' => 0, 'tables' => array());
$laysen_src_dirs     = mo_snap_find_year_laysen_dirs($mo_root);
$unified_csrf        = mo_form_token_new('unified_snapshot_backfill');

$total_pending = intval($tkk1_snap_stats['tkk1_pending'])
	+ intval($tkk1_snap_stats['comment_pending'])
	+ intval($approval_snap_stats['approval_pending'])
	+ intval($approval_snap_stats['comment_pending'])
	+ intval($all_cmt_snap_stats['pending'])
	+ intval($doc_snap_stats['missing']);

$all_done = $tkk1_snap_stats['schema_ready']
	&& $approval_snap_stats['schema_ready']
	&& $all_cmt_snap_stats['schema_ready']
	&& ($total_pending === 0);

$__doc_parts = array();
if (!empty($doc_snap_stats['tables']) && is_array($doc_snap_stats['tables'])) {
	foreach ($doc_snap_stats['tables'] as $__dtbl => $__dinfo) {
		$__short_d = preg_replace('/^web_/', '', $__dtbl);
		$__doc_parts[] = $__short_d . ': ' . intval($__dinfo['snapped']) . '/' . intval($__dinfo['total']);
	}
}

$__cmt_parts = array();
if (!empty($all_cmt_snap_stats['by_table']) && is_array($all_cmt_snap_stats['by_table'])) {
	foreach ($all_cmt_snap_stats['by_table'] as $__ctbl => $__cinfo) {
		$__short_k = preg_replace('/^web_|_comment$/', '', $__ctbl);
		$__cmt_parts[] = $__short_k . ': ' . intval($__cinfo['locked']) . '/' . intval($__cinfo['total']);
	}
}
?>
<div class="container-lg py-3 px-2 px-md-3" style="max-width:920px;">
<?php
mo_ui_page_header(
	'ล็อก Snapshot ชื่อ ตำแหน่ง และลายเซ็นในเอกสารเก่า (รวมทั้งหมด)',
	'ปีที่กำลังใช้งาน: พ.ศ. ' . MO_ACTIVE_YEAR . ' (' . DB_NAME . ' / ' . DATA_DIR . '/) · ป้องกันชื่อ ตำแหน่ง และลายเซ็นในเอกสารเดิมเปลี่ยนตามเมื่อมีการย้ายหรือเปลี่ยนลายเซ็น',
	array(
		array('label' => '← กลับหน้าจัดการระบบ', 'href' => 'index.php?name=admin&file=main', 'class' => 'btn-outline-secondary'),
	)
);
mo_ui_alert($mo_msg, 'success');
mo_ui_alert($mo_err, 'danger');
?>

	<div class="card shadow-sm border">
		<div class="card-header bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
			<h6 class="fw-bold mb-0">🔒 สรุปสถานะ Snapshot &amp; ไฟล์ลายเซ็นทั้งหมด (พ.ศ. <?=mo_e(MO_ACTIVE_YEAR);?>)</h6>
			<span class="badge rounded-pill <?=$all_done ? 'text-bg-success' : 'text-bg-warning text-dark';?>">
				<?=$all_done ? '✅ ล็อกครบทุกตารางแล้ว' : ('มีรายการรอล็อก ' . number_format($total_pending) . ' รายการ');?>
			</span>
		</div>
		<div class="card-body">
			<div class="table-responsive mb-3">
				<table class="table table-sm table-bordered align-middle mb-0 small">
					<thead class="table-light">
						<tr>
							<th>หมวดเอกสาร / ข้อมูล</th>
							<th class="text-center" style="width:140px;">ล็อกแล้ว / ทั้งหมด</th>
							<th class="text-center" style="width:120px;">รอล็อก</th>
						</tr>
					</thead>
					<tbody>
						<tr>
							<td><strong>บันทึกข้อความ</strong> (<code>web_tkk1</code> + รายการลงนาม)</td>
							<td class="text-center">
								<?=number_format(intval($tkk1_snap_stats['tkk1_locked']));?>/<?=number_format(intval($tkk1_snap_stats['tkk1_total']));?> ฉบับ<br>
								<span class="text-muted">ลงนาม <?=number_format(intval($tkk1_snap_stats['comment_locked']));?>/<?=number_format(intval($tkk1_snap_stats['comment_total']));?></span>
							</td>
							<td class="text-center fw-bold <?=(intval($tkk1_snap_stats['tkk1_pending']) + intval($tkk1_snap_stats['comment_pending'])) === 0 ? 'text-success' : 'text-warning';?>">
								<?=number_format(intval($tkk1_snap_stats['tkk1_pending']) + intval($tkk1_snap_stats['comment_pending']));?>
							</td>
						</tr>
						<tr>
							<td><strong>ขออนุญาตไปราชการ</strong> (<code>web_approval</code> + รายการลงนาม)</td>
							<td class="text-center">
								<?=number_format(intval($approval_snap_stats['approval_locked']));?>/<?=number_format(intval($approval_snap_stats['approval_total']));?> ฉบับ<br>
								<span class="text-muted">ลงนาม <?=number_format(intval($approval_snap_stats['comment_locked']));?>/<?=number_format(intval($approval_snap_stats['comment_total']));?></span>
							</td>
							<td class="text-center fw-bold <?=(intval($approval_snap_stats['approval_pending']) + intval($approval_snap_stats['comment_pending'])) === 0 ? 'text-success' : 'text-warning';?>">
								<?=number_format(intval($approval_snap_stats['approval_pending']) + intval($approval_snap_stats['comment_pending']));?>
							</td>
						</tr>
						<tr>
							<td>
								<strong>ตารางลงนามอื่นทั้งหมด</strong> (<code>car</code>, <code>tkk2–tkk9</code>, <code>tkknola</code>)
								<?php if (!empty($__cmt_parts)) { ?>
									<div class="text-muted mt-1" style="font-size:11.5px;"><?=mo_e(implode(' | ', $__cmt_parts));?></div>
								<?php } ?>
							</td>
							<td class="text-center"><?=number_format(intval($all_cmt_snap_stats['locked']));?>/<?=number_format(intval($all_cmt_snap_stats['total']));?> รายการ</td>
							<td class="text-center fw-bold <?=intval($all_cmt_snap_stats['pending']) === 0 ? 'text-success' : 'text-warning';?>">
								<?=number_format(intval($all_cmt_snap_stats['pending']));?>
							</td>
						</tr>
						<tr>
							<td>
								<strong>เอกสารหลักระบบลา / จองรถ / นิเทศ</strong> (<code>web_doc_snapshot</code>: <code>tkk6</code>, <code>tkknola</code>, <code>car</code>, <code>supper</code>)
								<?php if (!empty($__doc_parts)) { ?>
									<div class="text-muted mt-1" style="font-size:11.5px;"><?=mo_e(implode(' | ', $__doc_parts));?></div>
								<?php } ?>
							</td>
							<td class="text-center"><?=number_format(intval($doc_snap_stats['snapped']));?>/<?=number_format(intval($doc_snap_stats['total']));?> รายการ</td>
							<td class="text-center fw-bold <?=intval($doc_snap_stats['missing']) === 0 ? 'text-success' : 'text-warning';?>">
								<?=number_format(intval($doc_snap_stats['missing']));?>
							</td>
						</tr>
						<tr>
							<td>
								<strong>โฟลเดอร์ไฟล์ลายเซ็น (<code>laysen</code>) ของปีนี้</strong>
								<div class="text-muted mt-1" style="font-size:11.5px;">
									<?php if (!empty($laysen_src_dirs)) { ?>
										พบต้นทาง: <code><?=mo_e(implode(', ', $laysen_src_dirs));?></code> → คัดลอกเข้า <code>laysen/</code> (เฉพาะไฟล์ที่ยังไม่มี ไม่เขียนทับของเดิม)
									<?php } else { ?>
										ยังไม่พบโฟลเดอร์ <code>laysen</code> ใน <code><?=mo_e(DATA_DIR);?>/</code> หรือโฟลเดอร์ข้างเคียง
									<?php } ?>
								</div>
							</td>
							<td class="text-center" colspan="2">
								<?=!empty($laysen_src_dirs) ? '<span class="badge text-bg-info">พร้อมคัดลอกอัตโนมัติ</span>' : '<span class="badge text-bg-light border text-muted">ไม่พบต้นทาง</span>';?>
							</td>
						</tr>
					</tbody>
				</table>
			</div>

			<form method="post" action="index.php?name=admin&amp;file=snapshot_tools" class="m-0">
				<input type="hidden" name="run_unified_snapshot_backfill" value="1">
				<input type="hidden" name="csrf_token" value="<?=mo_e($unified_csrf);?>">
				<button type="submit" class="btn fw-bold px-4 <?=$all_done ? 'btn-outline-success' : 'btn-primary';?>" onclick="return confirm('ยืนยันล็อก Snapshot ทั้งหมดของปี พ.ศ. <?=mo_e(MO_ACTIVE_YEAR);?> พร้อมคัดลอกไฟล์ลายเซ็นที่ยังไม่มีเข้าโฟลเดอร์ laysen/ ?');">
					🔒 ล็อก Snapshot ทั้งหมด + ดึงไฟล์ลายเซ็น (คลิกเดียวจบ)
				</button>
			</form>
		</div>
	</div>
</div>
