<?php
use App\Core\Security;

$cfg       = isset($moRegExport) && is_array($moRegExport) ? $moRegExport : [];
$expType   = (string)($cfg['type'] ?? 'tkk2');
$expScope  = (string)($cfg['scope'] ?? 'office');
$expYear   = (string)($cfg['year'] ?? '');
$expSearch = (string)($cfg['search'] ?? '');
$expTitle  = (string)($cfg['title'] ?? 'เลือกหนังสือส่งออก Excel');
$seqLabel  = (string)($cfg['seqLabel'] ?? 'ลำดับ');
$minSeq    = max(0, (int)($cfg['minSeq'] ?? 0));
$maxSeq    = max(0, (int)($cfg['maxSeq'] ?? 0));
$fullTotal = max(0, (int)($cfg['fullTotal'] ?? 0));
?>
<style>
.mo-exp-radio { cursor: pointer; display: block; }
.mo-exp-radio input[type="radio"] { position: absolute; opacity: 0; pointer-events: none; }
.mo-exp-radio__box {
	border: 2px solid #dee2e6;
	border-radius: 0.75rem;
	padding: 0.85rem 1rem;
	background: #fff;
	transition: border-color .15s, background-color .15s, box-shadow .15s;
}
.mo-exp-radio input[type="radio"]:checked + .mo-exp-radio__box {
	border-color: #198754;
	background: #f2fbf6;
	box-shadow: 0 0 0 3px rgba(25, 135, 84, 0.14);
}
.mo-reg-row-selected {
	background-color: rgba(25, 135, 84, 0.08) !important;
}
</style>

<div class="modal fade" id="mo-reg-export-modal" tabindex="-1" aria-labelledby="mo-reg-export-title" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered" style="max-width:520px;">
		<div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
			<div class="modal-header border-bottom bg-light px-4 py-3">
				<div class="d-flex align-items-center gap-2">
					<span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width:36px;height:36px;background:#e6f5ed;color:#198754;">
						<svg class="mo-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><path d="M14 2v6h6"/><path d="M8 13l3 4m0-4l-3 4"/><path d="M13 15h3"/></svg>
					</span>
					<div>
						<h5 class="modal-title fw-bold text-dark mb-0 fs-6" id="mo-reg-export-title">ส่งออกทะเบียนหนังสือเป็น Excel (.xlsx)</h5>
						<div class="text-muted" style="font-size:12px;"><?= Security::e($expTitle) ?> (ปี <?= Security::e($expYear) ?>)</div>
					</div>
				</div>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิด"></button>
			</div>

			<div class="modal-body px-4 py-3">
				<div id="mo-exp-err" class="alert alert-danger py-2 px-3 small d-none mb-3" role="alert"></div>

				<!-- ตัวเลือก 1: ช่วงลำดับ -->
				<label class="mo-exp-radio mb-3">
					<input type="radio" name="mo_exp_mode" value="range" id="mo-exp-mode-range" checked>
					<div class="mo-exp-radio__box">
						<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
							<span class="fw-bold text-dark">🔢 เลือกตามช่วง<?= Security::e($seqLabel) ?> (เช่น 20 – 30)</span>
							<?php if ($fullTotal > 0): ?>
								<span class="badge text-bg-light border text-secondary">มีตั้งแต่ <?= number_format($minSeq) ?> – <?= number_format($maxSeq) ?></span>
							<?php endif; ?>
						</div>
						<div class="row g-2 align-items-center mb-2">
							<div class="col-5">
								<label for="mo-exp-from" class="form-label small text-muted mb-1">ตั้งแต่<?= Security::e($seqLabel) ?></label>
								<input type="text" inputmode="numeric" id="mo-exp-from" class="form-control form-control-sm" placeholder="เช่น 20">
							</div>
							<div class="col-2 text-center pt-4 text-muted fw-bold">ถึง</div>
							<div class="col-5">
								<label for="mo-exp-to" class="form-label small text-muted mb-1">ถึง<?= Security::e($seqLabel) ?></label>
								<input type="text" inputmode="numeric" id="mo-exp-to" class="form-control form-control-sm" placeholder="เช่น 30">
							</div>
						</div>
						<?php if ($fullTotal > 0): ?>
						<div class="d-flex flex-wrap gap-1 pt-1">
							<button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 mo-exp-preset" data-count="10" style="font-size:12px;">10 รายการล่าสุด</button>
							<button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 mo-exp-preset" data-count="20" style="font-size:12px;">20 รายการล่าสุด</button>
							<button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 mo-exp-preset" data-count="all" style="font-size:12px;">ทั้งหมด (<?= number_format($minSeq) ?>–<?= number_format($maxSeq) ?>)</button>
						</div>
						<?php endif; ?>
					</div>
				</label>

				<!-- ตัวเลือก 2: ติ๊กเลือกในตาราง -->
				<label class="mo-exp-radio mb-3">
					<input type="radio" name="mo_exp_mode" value="selected" id="mo-exp-mode-selected">
					<div class="mo-exp-radio__box">
						<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
							<span class="fw-bold text-dark">☑️ รายการที่ติ๊กเลือกในตาราง</span>
							<span class="badge rounded-pill text-bg-success" id="mo-exp-sel-badge">0 รายการ</span>
						</div>
						<div class="small text-muted" id="mo-exp-sel-preview">ยังไม่ได้ติ๊กเลือกรายการในตาราง (สามารถติ๊กข้ามหน้าได้)</div>
						<div class="mt-2 d-none" id="mo-exp-clear-wrap">
							<button type="button" id="mo-exp-clear-inline" class="btn btn-outline-danger btn-sm py-0 px-2" style="font-size:12px;">ล้างรายการที่ติ๊กทั้งหมด</button>
						</div>
					</div>
				</label>

				<!-- ช่องลงชื่อผู้รับ -->
				<div class="form-check p-3 rounded-3 bg-light border mb-2">
					<input class="form-check-input ms-0 me-2" type="checkbox" id="mo-exp-sign" checked>
					<label class="form-check-label fw-semibold text-dark small" for="mo-exp-sign">
						เพิ่มคอลัมน์ "ลงชื่อผู้รับ" และ "หมายเหตุ" ท้ายตาราง (สำหรับพิมพ์ไปเซ็นรับจริง)
					</label>
				</div>

				<div class="text-muted d-flex align-items-start gap-2 mt-2" style="font-size:12px;">
					<span>ℹ️</span>
					<span>ลำดับในไฟล์ Excel จะรันตามลำดับจริง ไม่รีเซ็ตเป็น 1 ใหม่ และจัดหน้ากระดาษ A4 แนวนอนพร้อมพิมพ์</span>
				</div>
			</div>

			<div class="modal-footer border-top bg-light px-4 py-3 d-flex gap-2">
				<button type="button" class="btn btn-outline-secondary fw-semibold flex-fill py-2" data-bs-dismiss="modal">ยกเลิก</button>
				<button type="button" id="mo-exp-submit" class="btn btn-success fw-semibold flex-fill py-2 d-inline-flex align-items-center justify-content-center gap-2">
					<span>📊 ดาวน์โหลด Excel (.xlsx)</span>
				</button>
			</div>
		</div>
	</div>
</div>

<script>
(function () {
	var CFG = {
		type: <?= json_encode($expType) ?>,
		scope: <?= json_encode($expScope) ?>,
		year: <?= json_encode($expYear) ?>,
		search: <?= json_encode($expSearch) ?>,
		minSeq: <?= (int)$minSeq ?>,
		maxSeq: <?= (int)$maxSeq ?>,
		fullTotal: <?= (int)$fullTotal ?>,
		csrf: <?= json_encode(Security::csrfToken()) ?>,
		activeYear: <?= json_encode(defined('MO_ACTIVE_YEAR') ? (string)MO_ACTIVE_YEAR : '') ?>
	};

	var STORAGE_KEY = 'mo_reg_sel_' + CFG.type + '_' + CFG.scope + '_' + CFG.year;
	var modalEl     = document.getElementById('mo-reg-export-modal');
	var selBar      = document.getElementById('mo-reg-sel-bar');
	var fromInput   = document.getElementById('mo-exp-from');
	var toInput     = document.getElementById('mo-exp-to');
	var modeRange   = document.getElementById('mo-exp-mode-range');
	var modeSel     = document.getElementById('mo-exp-mode-selected');
	var signCheck   = document.getElementById('mo-exp-sign');
	var errBox      = document.getElementById('mo-exp-err');
	var selBadge    = document.getElementById('mo-exp-sel-badge');
	var selPreview  = document.getElementById('mo-exp-sel-preview');
	var clearWrap   = document.getElementById('mo-exp-clear-wrap');
	var clearInline = document.getElementById('mo-exp-clear-inline');
	var submitBtn   = document.getElementById('mo-exp-submit');

	if (!modalEl) return;
	if (modalEl.parentNode !== document.body) {
		document.body.appendChild(modalEl);
	}

	function toArabicDigits(str) {
		var map = {'๐':'0','๑':'1','๒':'2','๓':'3','๔':'4','๕':'5','๖':'6','๗':'7','๘':'8','๙':'9'};
		return String(str || '').replace(/[๐-๙]/g, function (ch) { return map[ch] || ch; });
	}

	function parseSeqInput(val) {
		var s = toArabicDigits(val).replace(/[^\d]/g, '');
		if (!s) return 0;
		var n = parseInt(s, 10);
		return isNaN(n) || n <= 0 ? 0 : n;
	}

	function loadSelected() {
		try {
			var raw = sessionStorage.getItem(STORAGE_KEY);
			if (!raw) return {};
			var obj = JSON.parse(raw);
			return (obj && typeof obj === 'object' && !Array.isArray(obj)) ? obj : {};
		} catch (e) {
			return {};
		}
	}

	function saveSelected(map) {
		try {
			var keys = Object.keys(map);
			if (keys.length === 0) {
				sessionStorage.removeItem(STORAGE_KEY);
			} else {
				sessionStorage.setItem(STORAGE_KEY, JSON.stringify(map));
			}
		} catch (e) {}
	}

	var selectedMap = loadSelected();

	function selectedKeys() {
		return Object.keys(selectedMap).filter(function (k) { return parseInt(k, 10) > 0; });
	}

	function getSortedSeqList() {
		var keys = selectedKeys();
		var seqs = [];
		for (var i = 0; i < keys.length; i++) {
			var s = parseInt(selectedMap[keys[i]], 10);
			if (s > 0) seqs.push(s);
		}
		seqs.sort(function (a, b) { return a - b; });
		return seqs;
	}

	function showErr(msg) {
		if (!errBox) return;
		if (msg) {
			errBox.textContent = msg;
			errBox.classList.remove('d-none');
		} else {
			errBox.textContent = '';
			errBox.classList.add('d-none');
		}
	}

	function syncUI() {
		var keys = selectedKeys();
		var count = keys.length;

		// 1) Sync checkboxes on page
		var rowChecks = document.querySelectorAll('.mo-reg-check');
		for (var i = 0; i < rowChecks.length; i++) {
			var cb = rowChecks[i];
			var idStr = String(cb.value || '');
			var isChecked = !!selectedMap[idStr];
			cb.checked = isChecked;
			var tr = cb.closest('tr');
			if (tr) tr.classList.toggle('mo-reg-row-selected', isChecked);
			var card = cb.closest('.card');
			if (card && !tr) card.classList.toggle('border-success', isChecked);
		}

		// 2) Sync select-all checkboxes (per visible table/list container or overall)
		var allChecks = document.querySelectorAll('.mo-reg-check-all');
		for (var j = 0; j < allChecks.length; j++) {
			var master = allChecks[j];
			var scopeSel = master.getAttribute('data-target') || '';
			var group = scopeSel ? document.querySelectorAll(scopeSel + ' .mo-reg-check') : rowChecks;
			var checkedInGroup = 0;
			for (var k = 0; k < group.length; k++) {
				if (group[k].checked) checkedInGroup++;
			}
			master.checked = (group.length > 0 && checkedInGroup === group.length);
			master.indeterminate = (checkedInGroup > 0 && checkedInGroup < group.length);
		}

		// 3) Update header open buttons badge
		var openBtns = document.querySelectorAll('.mo-reg-open-export');
		for (var b = 0; b < openBtns.length; b++) {
			var badge = openBtns[b].querySelector('.mo-reg-open-badge');
			if (badge) {
				badge.textContent = count > 0 ? String(count) : '';
				badge.classList.toggle('d-none', count === 0);
			}
		}

		// 4) Update selection bar above table
		if (selBar) {
			if (count > 0) {
				selBar.classList.remove('d-none');
				var seqs = getSortedSeqList();
				var previewTxt = '';
				if (seqs.length > 0) {
					previewTxt = seqs.length <= 8
						? ('ลำดับที่เลือก: ' + seqs.join(', '))
						: ('ลำดับที่เลือก: ' + seqs.slice(0, 6).join(', ') + ' ... (+' + (seqs.length - 6) + ')');
				}
				selBar.innerHTML =
					'<div class="alert alert-success d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 px-3 mb-0 shadow-sm">' +
						'<div class="small">' +
							'<strong class="me-2">☑️ เลือกไว้แล้ว ' + count + ' รายการ</strong>' +
							'<span class="text-muted mo-sel-bar-preview"></span>' +
						'</div>' +
						'<div class="d-flex flex-wrap gap-2">' +
							'<button type="button" class="btn btn-success btn-sm fw-semibold" data-mo-bar="export-selected">📊 ส่งออก Excel ที่เลือก (' + count + ')</button>' +
							'<button type="button" class="btn btn-outline-success btn-sm" data-mo-bar="open-modal">ตั้งค่า / เลือกช่วง</button>' +
							'<button type="button" class="btn btn-outline-secondary btn-sm" data-mo-bar="clear">ล้างที่เลือก</button>' +
						'</div>' +
					'</div>';
				var pvEl = selBar.querySelector('.mo-sel-bar-preview');
				if (pvEl) pvEl.textContent = previewTxt;
			} else {
				selBar.classList.add('d-none');
				selBar.innerHTML = '';
			}
		}

		// 5) Update modal selection preview
		if (selBadge) selBadge.textContent = count + ' รายการ';
		if (clearWrap) clearWrap.classList.toggle('d-none', count === 0);
		if (selPreview) {
			if (count === 0) {
				selPreview.textContent = 'ยังไม่ได้ติ๊กเลือกรายการในตาราง (สามารถติ๊กข้ามหน้าได้)';
			} else {
				var seqList = getSortedSeqList();
				selPreview.textContent = seqList.length > 0
					? ('ลำดับที่เลือก: ' + (seqList.length <= 15 ? seqList.join(', ') : seqList.slice(0, 12).join(', ') + ' ... และอีก ' + (seqList.length - 12) + ' รายการ'))
					: ('เลือกไว้แล้ว ' + count + ' รายการ');
			}
		}
	}

	// Modal open/close with Bootstrap 5 + fallback
	var fallbackBackdrop = null;
	var fallbackOpen = false;

	function hasBsModal() {
		return !!(window.bootstrap && window.bootstrap.Modal);
	}

	function showFallbackModal() {
		if (fallbackOpen) return;
		fallbackOpen = true;
		if (!fallbackBackdrop) {
			fallbackBackdrop = document.createElement('div');
			fallbackBackdrop.className = 'modal-backdrop fade show';
			document.body.appendChild(fallbackBackdrop);
		}
		modalEl.style.display = 'block';
		modalEl.classList.add('show');
		modalEl.removeAttribute('aria-hidden');
		modalEl.setAttribute('aria-modal', 'true');
		document.body.classList.add('modal-open');
	}

	function hideFallbackModal() {
		fallbackOpen = false;
		modalEl.classList.remove('show');
		modalEl.style.display = 'none';
		modalEl.setAttribute('aria-hidden', 'true');
		modalEl.removeAttribute('aria-modal');
		document.body.classList.remove('modal-open');
		if (fallbackBackdrop && fallbackBackdrop.parentNode) {
			fallbackBackdrop.parentNode.removeChild(fallbackBackdrop);
		}
		fallbackBackdrop = null;
	}

	function openModal(preferredMode) {
		showErr('');
		syncUI();
		var count = selectedKeys().length;
		if (preferredMode === 'selected' && count > 0) {
			if (modeSel) modeSel.checked = true;
		} else if (preferredMode === 'range') {
			if (modeRange) modeRange.checked = true;
		} else if (count > 0) {
			if (modeSel) modeSel.checked = true;
		} else {
			if (modeRange) modeRange.checked = true;
		}
		if (hasBsModal()) {
			window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
		} else {
			showFallbackModal();
		}
	}

	function closeModal() {
		if (hasBsModal()) {
			var inst = window.bootstrap.Modal.getInstance(modalEl);
			if (inst) inst.hide();
		}
		hideFallbackModal();
	}

	var dismissBtns = modalEl.querySelectorAll('[data-bs-dismiss="modal"]');
	for (var d = 0; d < dismissBtns.length; d++) {
		dismissBtns[d].addEventListener('click', function () {
			if (fallbackOpen) hideFallbackModal();
		});
	}
	modalEl.addEventListener('click', function (e) {
		if (fallbackOpen && e.target === modalEl) hideFallbackModal();
	});
	document.addEventListener('keydown', function (e) {
		if (fallbackOpen && e.key === 'Escape') hideFallbackModal();
	});

	function submitExcelExport(params) {
		var f = document.createElement('form');
		f.method = 'POST';
		f.action = 'export_register_excel.php';
		f.style.display = 'none';
		for (var k in params) {
			if (!Object.prototype.hasOwnProperty.call(params, k)) continue;
			var inp = document.createElement('input');
			inp.type = 'hidden';
			inp.name = k;
			inp.value = String(params[k]);
			f.appendChild(inp);
		}
		if (!Object.prototype.hasOwnProperty.call(params, 'mo_csrf') && CFG.csrf) {
			var csrfInp = document.createElement('input');
			csrfInp.type = 'hidden';
			csrfInp.name = 'mo_csrf';
			csrfInp.value = String(CFG.csrf);
			f.appendChild(csrfInp);
		}
		if (!Object.prototype.hasOwnProperty.call(params, 'yr') && CFG.activeYear) {
			var yrInp = document.createElement('input');
			yrInp.type = 'hidden';
			yrInp.name = 'yr';
			yrInp.value = String(CFG.activeYear);
			f.appendChild(yrInp);
		}
		document.body.appendChild(f);
		f.submit();
		setTimeout(function () {
			if (f.parentNode) f.parentNode.removeChild(f);
		}, 1500);
	}

	// Event delegation for checkboxes, open buttons, presets, and selection bar
	document.addEventListener('change', function (e) {
		var cb = e.target.closest('.mo-reg-check');
		if (cb) {
			var idStr = String(cb.value || '');
			var seqVal = parseInt(cb.getAttribute('data-seq') || '0', 10) || 0;
			if (cb.checked && parseInt(idStr, 10) > 0) {
				selectedMap[idStr] = seqVal;
			} else {
				delete selectedMap[idStr];
			}
			saveSelected(selectedMap);
			syncUI();
			return;
		}

		var master = e.target.closest('.mo-reg-check-all');
		if (master) {
			var scopeSel = master.getAttribute('data-target') || '';
			var group = scopeSel ? document.querySelectorAll(scopeSel + ' .mo-reg-check') : document.querySelectorAll('.mo-reg-check');
			for (var i = 0; i < group.length; i++) {
				var gcb = group[i];
				var gid = String(gcb.value || '');
				var gseq = parseInt(gcb.getAttribute('data-seq') || '0', 10) || 0;
				if (master.checked && parseInt(gid, 10) > 0) {
					selectedMap[gid] = gseq;
				} else {
					delete selectedMap[gid];
				}
			}
			saveSelected(selectedMap);
			syncUI();
		}
	});

	document.addEventListener('click', function (e) {
		var openBtn = e.target.closest('.mo-reg-open-export');
		if (openBtn) {
			e.preventDefault();
			openModal();
			return;
		}

		var barBtn = e.target.closest('[data-mo-bar]');
		if (barBtn) {
			var act = barBtn.getAttribute('data-mo-bar');
			if (act === 'clear') {
				selectedMap = {};
				saveSelected(selectedMap);
				syncUI();
			} else if (act === 'open-modal') {
				openModal();
			} else if (act === 'export-selected') {
				var keys = selectedKeys();
				if (keys.length === 0) return;
				submitExcelExport({
					type: CFG.type,
					scope: CFG.scope,
					search: CFG.search,
					mode: 'selected',
					ids: keys.join(','),
					sign: (signCheck && !signCheck.checked) ? '0' : '1'
				});
			}
			return;
		}

		var presetBtn = e.target.closest('.mo-exp-preset');
		if (presetBtn) {
			e.preventDefault();
			e.stopPropagation();
			if (modeRange) modeRange.checked = true;
			showErr('');
			var cntAttr = presetBtn.getAttribute('data-count');
			if (cntAttr === 'all') {
				if (fromInput) fromInput.value = CFG.minSeq > 0 ? String(CFG.minSeq) : '';
				if (toInput) toInput.value = CFG.maxSeq > 0 ? String(CFG.maxSeq) : '';
			} else {
				var n = parseInt(cntAttr || '10', 10) || 10;
				var endNo = CFG.maxSeq > 0 ? CFG.maxSeq : CFG.fullTotal;
				var startNo = Math.max(CFG.minSeq || 1, endNo - n + 1);
				if (fromInput) fromInput.value = startNo > 0 ? String(startNo) : '';
				if (toInput) toInput.value = endNo > 0 ? String(endNo) : '';
			}
			return;
		}
	});

	if (fromInput) {
		fromInput.addEventListener('focus', function () { if (modeRange) modeRange.checked = true; showErr(''); });
		fromInput.addEventListener('input', function () { if (modeRange) modeRange.checked = true; showErr(''); });
	}
	if (toInput) {
		toInput.addEventListener('focus', function () { if (modeRange) modeRange.checked = true; showErr(''); });
		toInput.addEventListener('input', function () { if (modeRange) modeRange.checked = true; showErr(''); });
	}

	if (clearInline) {
		clearInline.addEventListener('click', function (e) {
			e.preventDefault();
			e.stopPropagation();
			selectedMap = {};
			saveSelected(selectedMap);
			syncUI();
			showErr('');
		});
	}

	if (submitBtn) {
		submitBtn.addEventListener('click', function () {
			showErr('');
			if (CFG.fullTotal === 0) {
				showErr('ไม่พบรายการในทะเบียนสำหรับส่งออก');
				return;
			}
			var isSelectedMode = !!(modeSel && modeSel.checked);
			var signVal = (signCheck && !signCheck.checked) ? '0' : '1';

			if (isSelectedMode) {
				var keys = selectedKeys();
				if (keys.length === 0) {
					showErr('กรุณาติ๊กเลือกหนังสือในตารางอย่างน้อย 1 รายการ');
					return;
				}
				closeModal();
				submitExcelExport({
					type: CFG.type,
					scope: CFG.scope,
					search: CFG.search,
					mode: 'selected',
					ids: keys.join(','),
					sign: signVal
				});
				return;
			}

			var fromNo = parseSeqInput(fromInput ? fromInput.value : '');
			var toNo   = parseSeqInput(toInput ? toInput.value : '');
			if (fromNo === 0 && toNo === 0) {
				showErr('กรุณาระบุช่วงลำดับที่ต้องการส่งออก (เช่น 20 ถึง 30) หรือกดปุ่ม "ทั้งหมด"');
				if (fromInput) fromInput.focus();
				return;
			}
			if (fromNo > 0 && toNo > 0 && fromNo > toNo) {
				var tmp = fromNo;
				fromNo = toNo;
				toNo = tmp;
				if (fromInput) fromInput.value = String(fromNo);
				if (toInput) toInput.value = String(toNo);
			}
			closeModal();
			submitExcelExport({
				type: CFG.type,
				scope: CFG.scope,
				search: CFG.search,
				mode: 'range',
				from: fromNo > 0 ? String(fromNo) : '',
				to: toNo > 0 ? String(toNo) : '',
				sign: signVal
			});
		});
	}

	syncUI();
})();
</script>
