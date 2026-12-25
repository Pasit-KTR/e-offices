<?php
use App\Core\Security;
$today = date('Y-m-d');
$curSecret = (string)($_POST['SECRET_LEVEL'] ?? 'ไม่ลับ');
$secretOptions = [
	'ไม่ลับ'    => ['icon' => '🔓', 'label' => 'ไม่ลับ'],
	'ลับ'       => ['icon' => '🔒', 'label' => 'ลับ'],
	'ลับมาก'    => ['icon' => '🔐', 'label' => 'ลับมาก'],
	'ลับที่สุด' => ['icon' => '🚨', 'label' => 'ลับที่สุด'],
];
$isCurSecret = ($curSecret !== 'ไม่ลับ');
$curPraphet = (int)($_POST['PRAPHET'] ?? 1);
$priorities = [1 => 'ปกติ', 2 => 'ด่วน', 3 => 'ด่วนมาก', 4 => 'ด่วนที่สุด'];
$isExtMode = (($destMode ?? 'internal') === 'external');
$curExtSel = (string)($extSelect ?? '');
$isOtherExt = ($curExtSel === '__other__');
$curExtEntries = (!empty($extEntries) && is_array($extEntries)) ? $extEntries : [['select' => $curExtSel, 'text' => (string)($extOtherText ?? '')]];
?>
<style>
.mo-tkk4-card {
	border: 1px solid #e2e8f0;
	border-radius: 14px;
	box-shadow: 0 4px 18px rgba(15, 23, 42, 0.06);
	overflow: hidden;
	background: #fff;
}
.mo-tkk4-header {
	background: linear-gradient(135deg, #f8fafc 0%, #eef2ff 100%);
	border-bottom: 1px solid #e2e8f0;
	padding: 16px 20px;
}
.mo-tkk4-pill {
	display: flex;
	align-items: center;
	gap: 8px;
	padding: 10px 12px;
	border: 1.5px solid #e2e8f0;
	border-radius: 10px;
	background: #fff;
	cursor: pointer;
	transition: all .15s ease;
	font-weight: 600;
	font-size: 0.92rem;
	user-select: none;
	margin: 0;
	min-height: 44px;
}
.mo-tkk4-pill:hover { border-color: #93c5fd; background: #f8fafc; }
.mo-tkk4-pill.is-active {
	border-color: var(--mo-primary, #0b5cad);
	background: var(--mo-primary-soft, #eff6ff);
	color: var(--mo-primary-dark, #073f78);
	box-shadow: 0 0 0 2px rgba(11, 92, 173, 0.14);
}
.mo-tkk4-pill.is-secret-active {
	border-color: #dc2626;
	background: #fef2f2;
	color: #991b1b;
	box-shadow: 0 0 0 2px rgba(220, 38, 38, 0.16);
}
</style>

<div class="container py-3 px-2 px-md-3" style="max-width:860px;">
	<?php if ($error !== ''): ?>
		<div class="alert alert-danger py-2 px-3 small fw-semibold mb-3"><?= Security::e($error) ?></div>
	<?php endif; ?>

	<form method="post" action="?name=tkk4&amp;file=addtabain&amp;op=tkk4_add&amp;action=add" id="mo-tkk4-form">
		<?= Security::csrfField() ?>

		<div class="mo-tkk4-card">
			<div class="mo-tkk4-header d-flex flex-wrap align-items-center justify-content-between gap-2">
				<div>
					<h5 class="mb-0 fw-bold text-dark">📤 ออกเลขส่งหนังสือภายนอก</h5>
					<div class="text-muted small">รองรับทั้งหนังสือปกติและหนังสือลับ — ปีสารบรรณ พ.ศ. <?= Security::e($year) ?></div>
				</div>
				<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; หน้าหลัก</a>
			</div>

			<div class="p-3 p-md-4">
				<!-- 🔒 ชั้นความลับ -->
				<div class="mb-3">
					<label class="form-label fw-semibold small text-secondary mb-2">🔒 ชั้นความลับ</label>
					<div class="row g-2">
						<?php $sIdx = 0; foreach ($secretOptions as $sVal => $scfg):
							$sIdx++;
							$sChecked = ($curSecret === $sVal);
							$pillCls = $sChecked ? ($sVal === 'ไม่ลับ' ? 'is-active' : 'is-secret-active') : '';
						?>
						<div class="col-6 col-sm-3">
							<label class="mo-tkk4-pill <?= $pillCls ?>" for="tkk4_sec_<?= $sIdx ?>">
								<input type="radio" class="form-check-input m-0 mo-tkk4-sec-radio" name="SECRET_LEVEL" id="tkk4_sec_<?= $sIdx ?>" value="<?= Security::e($sVal) ?>"<?= $sChecked ? ' checked' : '' ?> onchange="moTkk4SecHighlight()">
								<span><?= $scfg['icon'] ?></span>
								<span><?= Security::e($scfg['label']) ?></span>
							</label>
						</div>
						<?php endforeach; ?>
					</div>
					<div id="mo-tkk4-secret-notice" class="alert alert-danger py-2 px-3 small mt-2 mb-0" style="<?= $isCurSecret ? '' : 'display:none;' ?>">
						🔒 <strong>โหมดหนังสือลับ :</strong> หนังสือลับจะถูกแยกออกเลขส่งไปเก็บที่ <strong>ทะเบียนส่งหนังสือลับ</strong> โดยอัตโนมัติ และเอกสารจะต้องส่งถึงเจ้าของเรื่องเองเท่านั้น
					</div>
				</div>

				<!-- ⚡ ชั้นความเร็ว -->
				<div class="mb-3">
					<label class="form-label fw-semibold small text-secondary mb-2">⚡ ชั้นความเร็ว</label>
					<div class="row g-2">
						<?php foreach ($priorities as $val => $lbl): ?>
						<div class="col-6 col-sm-3">
							<label class="mo-tkk4-pill <?= $val === $curPraphet ? 'is-active' : '' ?>" for="tkk4_pr_<?= $val ?>">
								<input type="radio" class="form-check-input m-0 mo-tkk4-pr-radio" name="PRAPHET" id="tkk4_pr_<?= $val ?>" value="<?= $val ?>"<?= $val === $curPraphet ? ' checked' : '' ?> onchange="moTkk4PrHighlight()">
								<img src="myoffice/<?= $val ?>.png" width="18" height="18" alt="">
								<span><?= Security::e($lbl) ?></span>
							</label>
						</div>
						<?php endforeach; ?>
					</div>
				</div>

				<!-- เลขทะเบียนส่ง + ลงวันที่ -->
				<div class="row g-3 mb-3">
					<div class="col-12 col-md-7">
						<label class="form-label fw-semibold small text-secondary">เลขทะเบียนส่ง</label>
						<div class="input-group">
							<span class="input-group-text bg-light fw-semibold"><?= Security::e($webAddress) ?></span>
							<label class="input-group-text bg-white gap-2" style="cursor:pointer;">
								<input class="form-check-input mt-0" type="checkbox" name="TAB" value="ว" id="mo-tkk4-tab"<?= !empty($_POST['TAB']) ? ' checked' : '' ?>>
								<span class="small fw-semibold">ว (หนังสือเวียน)</span>
							</label>
						</div>
					</div>
					<div class="col-12 col-md-5">
						<label for="mo-tkk4-date" class="form-label fw-semibold small text-secondary">ลงวันที่ <span class="text-danger">*</span></label>
						<input type="date" id="mo-tkk4-date" name="DATE" class="form-control" value="<?= Security::e($_POST['DATE'] ?? $today) ?>" required>
					</div>
				</div>

				<!-- เรื่อง -->
				<div class="mb-3">
					<label for="mo-tkk4-topic" class="form-label fw-semibold small text-secondary">เรื่อง <span class="text-danger">*</span></label>
					<input type="text" id="mo-tkk4-topic" name="TOPIC" class="form-control" placeholder="ระบุชื่อเรื่องหนังสือราชการ..." value="<?= Security::e($_POST['TOPIC'] ?? '') ?>" required>
				</div>

				<?php if ($isTurakan): ?>
				<div class="mb-3">
					<label for="mo-tkk4-cat" class="form-label fw-semibold small text-secondary">เจ้าของเรื่อง</label>
					<select id="mo-tkk4-cat" name="CAT" class="form-select">
						<option value="<?= (int)$user['id'] ?>">-- ตัวเอง (<?= Security::e($user['category_name'] ?? '') ?>) --</option>
						<?php foreach ($groupUsers as $gu): ?>
							<option value="<?= (int)$gu['id'] ?>"><?= Security::e($gu['category_name']) ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<?php endif; ?>

				<!-- ส่งถึง (หน่วยงานปลายทาง — โหมดหนังสือลับจะบันทึกชื่อปลายทางเก็บเป็นทะเบียนเท่านั้น ไม่ส่งเข้ากล่องโรงเรียน) -->
				<div id="mo-tkk4-dest-section" class="mb-3 pt-2 border-top">
					<label class="form-label fw-semibold small text-secondary mb-2">🏢 ส่งถึง (หน่วยงานปลายทาง) <span class="text-danger">*</span></label>
					<div id="mo-tkk4-dest-secret-note" class="alert alert-warning py-1 px-3 small mb-2" style="<?= $isCurSecret ? '' : 'display:none;' ?>">
						🔒 โหมดหนังสือลับ: บันทึกชื่อหน่วยงาน/โรงเรียนปลายทางไว้ในทะเบียนส่งหนังสือลับเท่านั้น <strong>จะไม่ส่งเอกสารเข้ากล่องรับของโรงเรียน</strong>
					</div>
					<div class="d-flex flex-wrap gap-3 mb-2">
						<div class="form-check">
							<input class="form-check-input" type="radio" name="DEST_MODE" id="mo-dest-int" value="internal"<?= !$isExtMode ? ' checked' : '' ?> onchange="moTkk4ToggleDest('internal')">
							<label class="form-check-label small fw-semibold" for="mo-dest-int">หน่วยงานในระบบ (โรงเรียนในสังกัด)</label>
						</div>
						<div class="form-check">
							<input class="form-check-input" type="radio" name="DEST_MODE" id="mo-dest-ext" value="external"<?= $isExtMode ? ' checked' : '' ?> onchange="moTkk4ToggleDest('external')">
							<label class="form-check-label small fw-semibold" for="mo-dest-ext">หน่วยงานนอกระบบ</label>
						</div>
					</div>

					<div id="mo-dest-school-wrap" style="<?= !$isExtMode ? '' : 'display:none;' ?>">
						<div class="border rounded-3 bg-light p-3">
							<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
								<span class="small fw-semibold text-primary">🏫 เลือกโรงเรียนในสังกัด</span>
								<div class="d-flex flex-wrap align-items-center gap-1">
									<span id="mo-tkk4-sch-count" class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 me-1">เลือกแล้ว <?= count($selectedSchoolIds ?? []) ?> / <?= (int)($totalSchools ?? 0) ?> แห่ง</span>
									<?php foreach (($schoolGroups ?? []) as $gIdxTop => $grpTop): ?>
										<button type="button" class="btn btn-outline-success btn-sm py-0 px-2" onclick="moTkk4SelectGroup(<?= (int)$gIdxTop ?>, true)">เลือก <?= Security::e($grpTop['name']) ?> ทั้งหมด</button>
									<?php endforeach; ?>
									<button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" onclick="moTkk4SelectAllSchools(true)">เลือกทั้งหมด</button>
									<button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" onclick="moTkk4SelectAllSchools(false)">ล้างทั้งหมด</button>
								</div>
							</div>

							<div class="mb-2">
								<input type="search" id="mo-tkk4-sch-search" class="form-control form-control-sm" placeholder="🔍 ค้นหาชื่อโรงเรียน..." oninput="moTkk4FilterSchools(this.value)">
							</div>

							<?php if (empty($schoolGroups)): ?>
								<div class="text-muted small py-2">ไม่พบรายชื่อโรงเรียนในสังกัด</div>
							<?php else: ?>
								<div class="d-flex flex-column gap-2" style="max-height:320px;overflow-y:auto;">
									<?php foreach ($schoolGroups as $gIdx => $grp): ?>
										<div class="rounded-3 border bg-white p-2 px-3 mo-sch-group" data-group-idx="<?= (int)$gIdx ?>">
											<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-2 mb-2 border-bottom">
												<span class="small fw-bold text-dark">
													<?= Security::e($grp['name']) ?>
													<span class="badge bg-secondary bg-opacity-10 text-secondary ms-1"><?= count($grp['schools']) ?> แห่ง</span>
												</span>
												<div class="d-flex gap-1">
													<button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" style="font-size:.75rem;" onclick="moTkk4SelectGroup(<?= (int)$gIdx ?>, true)">เลือกทั้งกลุ่ม</button>
													<button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size:.75rem;" onclick="moTkk4SelectGroup(<?= (int)$gIdx ?>, false)">ล้าง</button>
												</div>
											</div>
											<div class="row g-2">
												<?php foreach ($grp['schools'] as $sch):
													$sid = (int)$sch['id'];
													$isChecked = isset($selectedSchoolIds[$sid]);
												?>
													<div class="col-12 col-sm-6 mo-sch-item" data-name="<?= Security::e(mb_strtolower($sch['name'], 'UTF-8')) ?>">
														<label class="d-flex align-items-center gap-2 p-2 rounded border bg-light small m-0 h-100" style="cursor:pointer;">
															<input type="checkbox" class="form-check-input m-0 mo-sch-cb" name="SCHOOL_IDS[]" value="<?= $sid ?>"<?= $isChecked ? ' checked' : '' ?> onchange="moTkk4UpdateCount()">
															<span class="text-dark"><?= Security::e($sch['name']) ?></span>
														</label>
													</div>
												<?php endforeach; ?>
											</div>
										</div>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
						</div>
					</div>

					<div id="mo-dest-text-wrap" style="<?= $isExtMode ? '' : 'display:none;' ?>">
						<div id="mo-ext-list" class="d-flex flex-column gap-2">
							<?php foreach ($curExtEntries as $eIdx => $entry):
								$eSel = (string)($entry['select'] ?? '');
								$eTxt = (string)($entry['text'] ?? '');
								$eIsOther = ($eSel === '__other__');
							?>
							<div class="mo-ext-row border rounded-3 bg-light p-2">
								<div class="d-flex gap-2 align-items-start">
									<div class="flex-grow-1">
										<select name="GROUP_SKA_SELECT_LIST[]" class="form-select mo-ext-select" onchange="moTkk4ToggleExtRowOther(this)"<?= $isExtMode ? ' required' : '' ?>>
											<option value="">-- เลือกหน่วยงานนอกระบบ --</option>
											<?php foreach (($externalAgencies ?? []) as $ag): ?>
												<option value="<?= Security::e($ag['name']) ?>"<?= $eSel === $ag['name'] ? ' selected' : '' ?>><?= Security::e($ag['name']) ?></option>
											<?php endforeach; ?>
											<option value="__other__"<?= $eIsOther ? ' selected' : '' ?>>อื่น ๆ (ระบุชื่อหน่วยงานเอง)</option>
										</select>
										<div class="mo-ext-other-wrap mt-2" style="<?= ($isExtMode && $eIsOther) ? '' : 'display:none;' ?>">
											<input type="text" name="GROUP_SKA_TEXT_LIST[]" class="form-control mo-ext-input" maxlength="80" placeholder="ระบุชื่อหน่วยงานปลายทาง..." value="<?= Security::e($eTxt) ?>"<?= ($isExtMode && $eIsOther) ? ' required' : '' ?>>
										</div>
									</div>
									<?php if ($eIdx === 0): ?>
										<button type="button" class="btn btn-success flex-shrink-0 fw-bold px-3" title="เพิ่มหน่วยงานนอกระบบ" onclick="moTkk4AddExtRow()" style="min-height:38px;">+</button>
									<?php else: ?>
										<button type="button" class="btn btn-outline-danger flex-shrink-0 fw-bold px-3" title="ลบรายการนี้" onclick="moTkk4RemoveExtRow(this)" style="min-height:38px;">&times;</button>
									<?php endif; ?>
								</div>
							</div>
							<?php endforeach; ?>
						</div>
						<div class="form-text text-muted small mt-1">กดปุ่ม <strong>+</strong> เพื่อเพิ่มหน่วยงานนอกระบบเพิ่มเติม (หากเพิ่มมากกว่า 1 หน่วยงาน ระบบจะติ๊ก <strong>ว (หนังสือเวียน)</strong> ให้อัตโนมัติ)</div>
					</div>
				</div>

				<div class="row g-2 mt-4 pt-3 border-top">
					<div class="col-6 col-md-auto ms-md-auto">
						<a href="index.php" class="btn btn-outline-secondary w-100 px-4 py-2 fw-semibold" style="min-height:44px;">&larr; ยกเลิก</a>
					</div>
					<div class="col-6 col-md-auto">
						<button type="submit" id="mo-tkk4-submit-btn" class="btn <?= $isCurSecret ? 'btn-danger' : 'btn-primary' ?> w-100 px-5 py-2 fw-semibold" style="min-height:44px;">
							<?= $isCurSecret ? '🔒 บันทึกออกเลขส่งหนังสือลับ' : '💾 บันทึกออกเลขส่ง' ?>
						</button>
					</div>
				</div>
			</div>
		</div>
	</form>
</div>
<script>
function moTkk4SecHighlight() {
	var radios = document.querySelectorAll('.mo-tkk4-sec-radio');
	var isSecret = false;
	radios.forEach(function(r) {
		var pill = r.closest('.mo-tkk4-pill');
		var sec = r.value !== 'ไม่ลับ';
		if (r.checked && sec) isSecret = true;
		if (!pill) return;
		pill.classList.remove('is-active', 'is-secret-active');
		if (r.checked) {
			pill.classList.add(sec ? 'is-secret-active' : 'is-active');
		}
	});
	var notice = document.getElementById('mo-tkk4-secret-notice');
	var destNote = document.getElementById('mo-tkk4-dest-secret-note');
	var btn = document.getElementById('mo-tkk4-submit-btn');
	if (notice) notice.style.display = isSecret ? '' : 'none';
	if (destNote) destNote.style.display = isSecret ? '' : 'none';
	if (btn) {
		btn.classList.toggle('btn-danger', isSecret);
		btn.classList.toggle('btn-primary', !isSecret);
		btn.textContent = isSecret ? '🔒 บันทึกออกเลขส่งหนังสือลับ' : '💾 บันทึกออกเลขส่ง';
	}
}
function moTkk4PrHighlight() {
	document.querySelectorAll('.mo-tkk4-pr-radio').forEach(function(r) {
		var pill = r.closest('.mo-tkk4-pill');
		if (pill) pill.classList.toggle('is-active', r.checked);
	});
}
function moTkk4ToggleDest(mode) {
	var schWrap = document.getElementById('mo-dest-school-wrap');
	var txtWrap = document.getElementById('mo-dest-text-wrap');
	var tabCb = document.getElementById('mo-tkk4-tab');
	if (mode === 'internal') {
		if (schWrap) schWrap.style.display = '';
		if (txtWrap) txtWrap.style.display = 'none';
		document.querySelectorAll('.mo-ext-select, .mo-ext-input').forEach(function(el) { el.required = false; });
		moTkk4UpdateCount();
	} else {
		if (schWrap) schWrap.style.display = 'none';
		if (txtWrap) txtWrap.style.display = '';
		document.querySelectorAll('.mo-ext-select').forEach(function(el) {
			el.required = true;
			moTkk4ToggleExtRowOther(el, false);
		});
		moTkk4UpdateExtTab();
	}
}
function moTkk4ToggleExtRowOther(selEl, autoFocus) {
	if (!selEl) return;
	var row = selEl.closest('.mo-ext-row');
	if (!row) return;
	var otherWrap = row.querySelector('.mo-ext-other-wrap');
	var extInput = row.querySelector('.mo-ext-input');
	var isExt = document.getElementById('mo-dest-ext') && document.getElementById('mo-dest-ext').checked;
	var isOther = selEl.value === '__other__';
	if (otherWrap) otherWrap.style.display = (isExt && isOther) ? '' : 'none';
	if (extInput) {
		extInput.required = !!(isExt && isOther);
		if (isExt && isOther && autoFocus !== false) extInput.focus();
	}
}
function moTkk4AddExtRow() {
	var list = document.getElementById('mo-ext-list');
	if (!list) return;
	var firstRow = list.querySelector('.mo-ext-row');
	if (!firstRow) return;
	var newRow = firstRow.cloneNode(true);
	var sel = newRow.querySelector('.mo-ext-select');
	if (sel) {
		sel.value = '';
		sel.required = true;
	}
	var otherWrap = newRow.querySelector('.mo-ext-other-wrap');
	if (otherWrap) otherWrap.style.display = 'none';
	var inp = newRow.querySelector('.mo-ext-input');
	if (inp) {
		inp.value = '';
		inp.required = false;
	}
	var btn = newRow.querySelector('button');
	if (btn) {
		btn.className = 'btn btn-outline-danger flex-shrink-0 fw-bold px-3';
		btn.title = 'ลบรายการนี้';
		btn.innerHTML = '&times;';
		btn.setAttribute('onclick', 'moTkk4RemoveExtRow(this)');
	}
	list.appendChild(newRow);
	moTkk4UpdateExtTab();
	if (sel) sel.focus();
}
function moTkk4RemoveExtRow(btnEl) {
	var row = btnEl && btnEl.closest('.mo-ext-row');
	if (!row) return;
	var list = document.getElementById('mo-ext-list');
	if (list && list.querySelectorAll('.mo-ext-row').length > 1) {
		row.remove();
	}
	moTkk4UpdateExtTab();
}
function moTkk4UpdateExtTab() {
	var isExt = document.getElementById('mo-dest-ext') && document.getElementById('mo-dest-ext').checked;
	var tabCb = document.getElementById('mo-tkk4-tab');
	if (!isExt || !tabCb) return;
	var count = document.querySelectorAll('#mo-ext-list .mo-ext-row').length;
	tabCb.checked = (count > 1);
}
function moTkk4UpdateCount() {
	var cbs = document.querySelectorAll('.mo-sch-cb');
	var checked = 0;
	cbs.forEach(function(cb) { if (cb.checked) checked++; });
	var badge = document.getElementById('mo-tkk4-sch-count');
	if (badge) badge.textContent = 'เลือกแล้ว ' + checked + ' / ' + cbs.length + ' แห่ง';
	var tabCb = document.getElementById('mo-tkk4-tab');
	var isInt = document.getElementById('mo-dest-int') && document.getElementById('mo-dest-int').checked;
	if (tabCb && isInt) {
		tabCb.checked = (checked > 1);
	}
}
function moTkk4SelectAllSchools(state) {
	document.querySelectorAll('.mo-sch-item').forEach(function(item) {
		if (item.style.display === 'none') return;
		var cb = item.querySelector('.mo-sch-cb');
		if (cb) cb.checked = state;
	});
	moTkk4UpdateCount();
}
function moTkk4SelectGroup(gIdx, state) {
	var grp = document.querySelector('.mo-sch-group[data-group-idx="' + gIdx + '"]');
	if (!grp) return;
	grp.querySelectorAll('.mo-sch-item').forEach(function(item) {
		if (item.style.display === 'none') return;
		var cb = item.querySelector('.mo-sch-cb');
		if (cb) cb.checked = state;
	});
	moTkk4UpdateCount();
}
function moTkk4FilterSchools(q) {
	var term = (q || '').trim().toLowerCase();
	document.querySelectorAll('.mo-sch-group').forEach(function(grp) {
		var visible = 0;
		grp.querySelectorAll('.mo-sch-item').forEach(function(item) {
			var name = item.getAttribute('data-name') || '';
			var show = !term || name.indexOf(term) !== -1;
			item.style.display = show ? '' : 'none';
			if (show) visible++;
		});
		grp.style.display = visible > 0 ? '' : 'none';
	});
}
</script>
