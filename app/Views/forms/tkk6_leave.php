<?php
use App\Core\Security;
$today   = date('Y-m-d');
$defDate = Security::safeDate($_POST['DATE'] ?? ($_GET['dates'] ?? $today), $today);
$defD1   = Security::safeDate($_POST['DATE1'] ?? ($_GET['dates'] ?? $today), $today);
$defD2   = Security::safeDate($_POST['DATE2'] ?? ($_GET['dates'] ?? $today), $today);
$defaultPlace = (!empty($isSchoolDir) && !empty($user['school']))
	? (string)$user['school']
	: (defined('WEB_TITLE') ? strip_tags((string)WEB_TITLE) : '');
$defAddr = Security::safeStr($_POST['ADDRESS'] ?? $defaultPlace);
$defTel  = Security::safeStr($_POST['TEL'] ?? ($user['tel'] ?? ''));
?>
<div class="container-md px-0" style="max-width:740px;">
	<?php if (!empty($proxy['active']) && function_exists('mo_proxy_render_banner')) mo_proxy_render_banner($proxy, (string)($cfg['topic'] ?? 'ขออนุญาตลา')); ?>
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark"><?= Security::e($cfg['title']) ?><?= !empty($proxy['active']) ? ' (ในนามผู้บริหาร)' : '' ?></h4>
			<div class="text-muted small">ผู้ลา: <?= Security::e($user['category_name'] ?? '') ?> · ปีงบประมาณ <?= Security::e($yearla) ?></div>
		</div>
		<a href="?name=tkk6&amp;file=from<?= !empty($proxy['qs_amp']) ? $proxy['qs_amp'] : '' ?>" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าเลือกประเภทการลา</a>
	</div>

	<?php if (!empty($cfg['is_rest']) && is_array($restInfo)): ?>
		<?php if (!$restInfo['has_record']): ?>
			<div class="alert alert-warning py-2 px-3 small fw-semibold">⚠️ ยังไม่มีการบันทึกวันลาสะสม โปรดติดต่อเจ้าหน้าที่วันลา</div>
		<?php elseif ($restInfo['remain'] < 0): ?>
			<div class="alert alert-danger py-2 px-3 small fw-semibold">⚠️ คุณใช้สิทธิ์วันลาพักผ่อนเกินแล้ว (คงเหลือ <?= Security::e($restInfo['remain']) ?> วัน)</div>
		<?php elseif ($restInfo['remain'] == 0.0): ?>
			<div class="alert alert-warning py-2 px-3 small fw-semibold">⚠️ วันลาพักผ่อนของคุณครบสิทธิ์แล้ว (ใช้ไป <?= Security::e($restInfo['used']) ?> / <?= Security::e($restInfo['total']) ?> วัน)</div>
		<?php else: ?>
			<div class="alert alert-success py-2 px-3 small fw-semibold">
				🏖️ สิทธิ์ลาพักผ่อนคงเหลือ <strong><?= Security::e($restInfo['remain']) ?> วัน</strong>
				<span class="text-muted fw-normal">(ใช้ไปแล้ว <?= Security::e($restInfo['used']) ?> / รวมสิทธิ์ <?= Security::e($restInfo['total']) ?> วัน)</span>
			</div>
		<?php endif; ?>
	<?php endif; ?>

	<?php if ($error !== ''): ?>
		<div class="alert alert-danger py-2 px-3 small fw-semibold"><?= Security::e($error) ?></div>
	<?php endif; ?>

	<div class="card border-0 shadow-sm">
		<div class="card-body p-3 p-md-4">
			<form method="post" action="?name=tkk6&amp;file=<?= Security::e($cfg['file']) ?>&amp;op=tkk6_add&amp;action=add<?= !empty($proxy['qs_amp']) ? $proxy['qs_amp'] : '' ?>" enctype="multipart/form-data" class="row g-3">
				<?= Security::csrfField() ?>
				<?php if (!empty($proxy['active'])): ?><?= $proxy['hidden_fields'] ?? '<input type="hidden" name="for_director" value="1">' ?><?php endif; ?>

				<div class="col-12 col-sm-7">
					<label for="mo-lv-addr" class="form-label fw-semibold small mb-1">เขียนที่ <span class="text-danger">*</span></label>
					<input type="text" id="mo-lv-addr" name="ADDRESS" class="form-control" value="<?= Security::e($defAddr) ?>" required>
				</div>

				<div class="col-12 col-sm-5">
					<label for="mo-lv-date" class="form-label fw-semibold small mb-1">วันที่เขียน <span class="text-danger">*</span></label>
					<input type="date" id="mo-lv-date" name="DATE" class="form-control" value="<?= Security::e($defDate) ?>" required>
				</div>

				<?php if (empty($needDelegate)): ?>
				<div class="col-12">
					<label for="mo-lv-reason" class="form-label fw-semibold small mb-1">
						<?= Security::e($cfg['reason_label']) ?>
						<?php if (!empty($cfg['reason_req'])): ?><span class="text-danger">*</span><?php endif; ?>
					</label>
					<input type="text" id="mo-lv-reason" name="REASON" class="form-control" placeholder="ระบุเหตุผลในการลา..." value="<?= Security::e($_POST['REASON'] ?? '') ?>"<?= !empty($cfg['reason_req']) ? ' required' : '' ?>>
				</div>
				<?php endif; ?>

				<div class="col-12 col-sm-4">
					<label for="mo-lv-d1" class="form-label fw-semibold small mb-1">ตั้งแต่วันที่ <span class="text-danger">*</span></label>
					<input type="date" id="mo-lv-d1" name="DATE1" class="form-control" value="<?= Security::e($defD1) ?>" onchange="moLeaveCalcDays()" required>
				</div>

				<div class="col-12 col-sm-4">
					<label for="mo-lv-d2" class="form-label fw-semibold small mb-1">ถึงวันที่ <span class="text-danger">*</span></label>
					<input type="date" id="mo-lv-d2" name="DATE2" class="form-control" value="<?= Security::e($defD2) ?>" onchange="moLeaveCalcDays()" required>
				</div>

				<div class="col-12 col-sm-4">
					<label for="mo-lv-days" class="form-label fw-semibold small mb-1">มีกำหนด (วัน) <span class="text-danger">*</span></label>
					<div class="input-group">
						<input type="number" step="0.5" id="mo-lv-days" name="NUMPOI" class="form-control" value="<?= Security::e($_POST['NUMPOI'] ?? '1') ?>" required>
						<span class="input-group-text">วัน</span>
					</div>
				</div>

				<div class="col-12 col-sm-7">
					<label for="mo-lv-place" class="form-label fw-semibold small mb-1">ในระหว่างลาติดต่อข้าพเจ้าได้ที่ <span class="text-danger">*</span></label>
					<input type="text" id="mo-lv-place" name="SATANTI" class="form-control" placeholder="ระบุที่อยู่ที่ติดต่อได้..." value="<?= Security::e($_POST['SATANTI'] ?? '') ?>" required>
				</div>

				<div class="col-12 col-sm-5">
					<label for="mo-lv-tel" class="form-label fw-semibold small mb-1">โทรศัพท์ <span class="text-danger">*</span></label>
					<input type="tel" id="mo-lv-tel" name="TEL" class="form-control" placeholder="เช่น 0812345678" value="<?= Security::e($defTel) ?>" required>
				</div>

				<?php if (!empty($cfg['show_file'])): ?>
				<div class="col-12">
					<label for="mo-lv-file" class="form-label fw-semibold small mb-1"><?= Security::e($cfg['file_label']) ?></label>
					<input type="file" id="mo-lv-file" name="files1" class="form-control">
				</div>
				<?php endif; ?>

				<?php if (!empty($needDelegate)):
					$selDel = (int)($_POST['DELEGATE_ID'] ?? 0);
				?>
				<div class="col-12 pt-2 border-top">
					<div class="row g-2 align-items-end">
						<div class="col-12 col-md-7 text-start">
							<label for="mo-handover-user" class="form-label fw-semibold small mb-1">
								เลือกผู้รับมอบหมายงาน <span class="text-danger">*</span>
							</label>
							<select name="DELEGATE_ID" id="mo-handover-user" class="form-select" required>
								<option value="">-- กรุณาเลือกผู้รับมอบหมายงาน --</option>
								<?php foreach (($handoverGroups ?? []) as $grp): ?>
									<optgroup label="<?= Security::e($grp['label'] ?? '') ?>">
										<?php foreach (($grp['members'] ?? []) as $u_opt):
											$oid   = (int)($u_opt['id'] ?? 0);
											$olbl  = trim((string)($u_opt['category_name'] ?? ''));
											$opos  = trim((string)($u_opt['posit'] ?? ''));
											if ($opos !== '') $olbl .= ' (' . $opos . ')';
										?>
											<option value="<?= $oid ?>"<?= ($selDel === $oid) ? ' selected' : '' ?>><?= Security::e($olbl) ?></option>
										<?php endforeach; ?>
									</optgroup>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="col-12 col-md-5 d-grid d-sm-flex justify-content-sm-end gap-2">
							<a href="?name=tkk6&amp;file=from" class="btn btn-outline-secondary">ยกเลิก</a>
							<button type="submit" class="btn btn-primary fw-semibold px-3">📤 ส่งผู้รับมอบงาน</button>
						</div>
					</div>
				</div>
				<?php else: ?>
				<div class="col-12 pt-2 d-grid d-sm-flex justify-content-sm-end gap-2">
					<a href="?name=tkk6&amp;file=from" class="btn btn-outline-secondary">ยกเลิก</a>
					<?php if (!empty($isSchoolDir)): ?>
						<button type="submit" class="btn btn-primary fw-semibold px-4">📤 นำส่งเจ้าหน้าที่รับเรื่องลา (ผู้บริหารสถานศึกษา)</button>
					<?php elseif (!empty($cfg['is_rest']) && empty($proxy['active'])): ?>
						<button type="submit" class="btn btn-primary fw-semibold px-4">💾 บันทึกการลา</button>
					<?php else: ?>
						<button type="submit" class="btn btn-primary fw-semibold px-4">📤 นำส่งเจ้าหน้าที่วันลา</button>
					<?php endif; ?>
				</div>
				<?php endif; ?>
			</form>
		</div>
	</div>
</div>
<script>
function moLeaveCalcDays() {
	var el1 = document.getElementById('mo-lv-d1');
	var el2 = document.getElementById('mo-lv-d2');
	var daysEl = document.getElementById('mo-lv-days');
	if (!el1 || !el2 || !daysEl || !el1.value || !el2.value) return;
	var t1 = new Date(el1.value + 'T00:00:00');
	var t2 = new Date(el2.value + 'T00:00:00');
	if (isNaN(t1.getTime()) || isNaN(t2.getTime())) return;
	if (t2 < t1) {
		el2.value = el1.value;
		t2 = t1;
	}
	var diff = Math.round((t2 - t1) / 86400000) + 1;
	daysEl.value = diff > 0 ? diff : 1;
}
(function(){
	var el1 = document.getElementById('mo-lv-d1');
	var el2 = document.getElementById('mo-lv-d2');
	if (el1) el1.addEventListener('input', moLeaveCalcDays);
	if (el2) el2.addEventListener('input', moLeaveCalcDays);
})();
</script>
