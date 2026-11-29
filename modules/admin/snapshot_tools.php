<?php
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);

$mo_msg = '';
$mo_err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['run_tkk1_snapshot_backfill'])) {
	if (mo_form_token_ok('tkk1_snapshot_backfill', isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
		$res_snap = mo_tkk1_backfill_snapshots();
		if ($res_snap['ok']) {
			$mo_msg = 'ล็อกข้อมูลเดิมเรียบร้อยแล้ว: บันทึกข้อความ ' . intval($res_snap['tkk1_updated']) . ' ฉบับ, รายการลงนาม ' . intval($res_snap['comment_updated']) . ' รายการ';
		} else {
			$mo_err = 'ไม่สามารถอัปเดต Snapshot ได้' . (!empty($res_snap['error']) ? ' (' . $res_snap['error'] . ')' : '');
		}
	}
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['run_approval_snapshot_backfill'])) {
	if (mo_form_token_ok('approval_snapshot_backfill', isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
		$res_app_snap = mo_approval_backfill_snapshots();
		if ($res_app_snap['ok']) {
			$mo_msg = 'ล็อกข้อมูลขอไปราชการเดิมเรียบร้อยแล้ว: ขออนุญาตไปราชการ ' . intval($res_app_snap['approval_updated']) . ' ฉบับ, รายการลงนาม ' . intval($res_app_snap['comment_updated']) . ' รายการ';
		} else {
			$mo_err = 'ไม่สามารถอัปเดต Snapshot ขอไปราชการได้' . (!empty($res_app_snap['error']) ? ' (' . $res_app_snap['error'] . ')' : '');
		}
	}
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['run_all_comments_snapshot_backfill'])) {
	if (mo_form_token_ok('all_comments_snapshot_backfill', isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
		$res_cmt_snap = mo_comment_backfill_all_snapshots();
		if ($res_cmt_snap['ok']) {
			$mo_msg = 'ล็อกข้อมูลตาราง _comment อื่นทั้งหมดเรียบร้อยแล้ว: อัปเดตเพิ่ม ' . intval($res_cmt_snap['total_updated']) . ' รายการ';
		} else {
			$mo_err = 'ไม่สามารถอัปเดต Snapshot ตาราง _comment อื่นทั้งหมดได้' . (!empty($res_cmt_snap['error']) ? ' (' . $res_cmt_snap['error'] . ')' : '');
		}
	}
}

$tkk1_snap_stats     = mo_tkk1_snapshot_stats();
$tkk1_snap_csrf      = mo_form_token_new('tkk1_snapshot_backfill');
$approval_snap_stats = mo_approval_snapshot_stats();
$approval_snap_csrf  = mo_form_token_new('approval_snapshot_backfill');
$all_cmt_snap_stats  = mo_comment_snapshot_stats();
$all_cmt_snap_csrf   = mo_form_token_new('all_comments_snapshot_backfill');

$__snap_all_done     = $tkk1_snap_stats['schema_ready'] && ($tkk1_snap_stats['tkk1_pending'] === 0) && ($tkk1_snap_stats['comment_pending'] === 0);
$__app_snap_all_done = $approval_snap_stats['schema_ready'] && ($approval_snap_stats['approval_pending'] === 0) && ($approval_snap_stats['comment_pending'] === 0);
$__cmt_all_done      = $all_cmt_snap_stats['schema_ready'] && ($all_cmt_snap_stats['pending'] === 0);

$__cmt_parts = array();
if (!empty($all_cmt_snap_stats['by_table']) && is_array($all_cmt_snap_stats['by_table'])) {
	foreach ($all_cmt_snap_stats['by_table'] as $__ctbl => $__cinfo) {
		$__short_k = preg_replace('/^web_|_comment$/', '', $__ctbl);
		$__cmt_parts[] = $__short_k . ': ' . intval($__cinfo['locked']) . '/' . intval($__cinfo['total']);
	}
}
?>
<div class="container-lg py-3 px-2 px-md-3" style="max-width:900px;">
<?php
mo_ui_page_header(
	'ล็อก Snapshot ชื่อ ตำแหน่ง และลายเซ็นในเอกสารเก่า',
	'ป้องกันข้อมูลผู้ลงนามในเอกสารเดิมเปลี่ยนตามเมื่อมีการย้ายตำแหน่งหรือเปลี่ยนลายเซ็นในอนาคต',
	array(
		array('label' => '← กลับหน้าจัดการระบบ', 'href' => 'index.php?name=admin&file=main', 'class' => 'btn-outline-secondary'),
	)
);
mo_ui_alert($mo_msg, 'success');
mo_ui_alert($mo_err, 'danger');
?>

	<div class="d-flex flex-column gap-3">
		<div class="card shadow-sm border">
			<div class="card-body">
				<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
					<h6 class="fw-bold mb-0">1. บันทึกข้อความ (tkk1 Snapshot)</h6>
					<span class="badge rounded-pill <?=$__snap_all_done ? 'text-bg-success' : 'text-bg-warning text-dark';?>"><?=$__snap_all_done ? 'ล็อกครบแล้ว' : 'มีรายการรอล็อก';?></span>
				</div>
				<div class="small text-muted mb-3">
					บันทึกข้อความ: <strong><?=intval($tkk1_snap_stats['tkk1_locked']);?> / <?=intval($tkk1_snap_stats['tkk1_total']);?></strong> ฉบับ (ยังไม่ล็อก <?=intval($tkk1_snap_stats['tkk1_pending']);?>) ·
					รายการลงนาม: <strong><?=intval($tkk1_snap_stats['comment_locked']);?> / <?=intval($tkk1_snap_stats['comment_total']);?></strong> รายการ (ยังไม่ล็อก <?=intval($tkk1_snap_stats['comment_pending']);?>)
				</div>
				<form method="post" action="index.php?name=admin&amp;file=snapshot_tools" class="m-0">
					<input type="hidden" name="run_tkk1_snapshot_backfill" value="1">
					<input type="hidden" name="csrf_token" value="<?=mo_e($tkk1_snap_csrf);?>">
					<button type="submit" class="btn btn-sm fw-semibold <?=$__snap_all_done ? 'btn-outline-success' : 'btn-warning';?>" onclick="return confirm('ยืนยันการล็อกชื่อ ตำแหน่ง และไฟล์ลายเซ็นปัจจุบันลงในบันทึกข้อความเก่าทั้งหมด ?');">ล็อกข้อมูล tkk1 Snapshot</button>
				</form>
			</div>
		</div>

		<div class="card shadow-sm border">
			<div class="card-body">
				<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
					<h6 class="fw-bold mb-0">2. ขออนุญาตไปราชการ (approval Snapshot)</h6>
					<span class="badge rounded-pill <?=$__app_snap_all_done ? 'text-bg-success' : 'text-bg-warning text-dark';?>"><?=$__app_snap_all_done ? 'ล็อกครบแล้ว' : 'มีรายการรอล็อก';?></span>
				</div>
				<div class="small text-muted mb-3">
					ขอไปราชการ: <strong><?=intval($approval_snap_stats['approval_locked']);?> / <?=intval($approval_snap_stats['approval_total']);?></strong> ฉบับ (ยังไม่ล็อก <?=intval($approval_snap_stats['approval_pending']);?>) ·
					รายการลงนาม: <strong><?=intval($approval_snap_stats['comment_locked']);?> / <?=intval($approval_snap_stats['comment_total']);?></strong> รายการ (ยังไม่ล็อก <?=intval($approval_snap_stats['comment_pending']);?>)
				</div>
				<form method="post" action="index.php?name=admin&amp;file=snapshot_tools" class="m-0">
					<input type="hidden" name="run_approval_snapshot_backfill" value="1">
					<input type="hidden" name="csrf_token" value="<?=mo_e($approval_snap_csrf);?>">
					<button type="submit" class="btn btn-sm fw-semibold <?=$__app_snap_all_done ? 'btn-outline-success' : 'btn-warning';?>" onclick="return confirm('ยืนยันการล็อกข้อมูลขอไปราชการเก่าทั้งหมด ?');">ล็อกข้อมูล approval Snapshot</button>
				</form>
			</div>
		</div>

		<div class="card shadow-sm border">
			<div class="card-body">
				<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
					<h6 class="fw-bold mb-0">3. ตาราง _comment อื่นทั้งหมด (car, tkk2–tkk9, tkknola)</h6>
					<span class="badge rounded-pill <?=$__cmt_all_done ? 'text-bg-success' : 'text-bg-warning text-dark';?>"><?=$__cmt_all_done ? 'ล็อกครบแล้ว' : 'มีรายการรอล็อก';?></span>
				</div>
				<div class="small text-muted mb-2">
					รวมทุกระบบ: <strong><?=intval($all_cmt_snap_stats['locked']);?> / <?=intval($all_cmt_snap_stats['total']);?></strong> รายการ (ยังไม่ล็อก <?=intval($all_cmt_snap_stats['pending']);?>)
				</div>
				<?php if (!empty($__cmt_parts)) { ?>
					<div class="small text-secondary mb-3"><?=mo_e(implode(' | ', $__cmt_parts));?></div>
				<?php } ?>
				<form method="post" action="index.php?name=admin&amp;file=snapshot_tools" class="m-0">
					<input type="hidden" name="run_all_comments_snapshot_backfill" value="1">
					<input type="hidden" name="csrf_token" value="<?=mo_e($all_cmt_snap_csrf);?>">
					<button type="submit" class="btn btn-sm fw-semibold <?=$__cmt_all_done ? 'btn-outline-success' : 'btn-warning';?>" onclick="return confirm('ยืนยันการล็อกตาราง _comment อื่นทั้งหมด (9 ตาราง) ?');">ล็อกข้อมูล _comment ทั้งหมด</button>
				</form>
			</div>
		</div>
	</div>
</div>
