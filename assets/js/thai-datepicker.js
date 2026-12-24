/*!
 * MyOffice Global Thai Buddhist-Era Datepicker (DD/MM/YYYY พ.ศ.)
 * อัปเกรด <input type="date"> ทุกช่องในระบบให้แสดงและเลือกเป็น วัน/เดือน/ปี พ.ศ.
 * โดยยังคงส่งค่า YYYY-MM-DD (ค.ศ.) ให้ฝั่ง PHP/MySQL ตามเดิม 100%
 */
(function () {
	'use strict';

	if (window.__moThaiDatepickerInit) return;
	window.__moThaiDatepickerInit = true;

	var MONTHS_TH = [
		'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน',
		'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'
	];
	var DAYS_TH = ['อา', 'จ', 'อ', 'พ', 'พฤ', 'ศ', 'ส'];

	function pad2(n) {
		return n < 10 ? '0' + n : String(n);
	}

	// แปลง YYYY-MM-DD (ค.ศ.) -> DD/MM/YYYY (พ.ศ.)
	function isoToThai(iso) {
		if (!iso) return '';
		var m = String(iso).trim().match(/^(\d{4})-(\d{1,2})-(\d{1,2})/);
		if (!m) return '';
		var y = parseInt(m[1], 10);
		var mo = parseInt(m[2], 10);
		var d = parseInt(m[3], 10);
		if (!y || mo < 1 || mo > 12 || d < 1 || d > 31) return '';
		var be = y < 2400 ? y + 543 : y;
		return pad2(d) + '/' + pad2(mo) + '/' + be;
	}

	// แปลง DD/MM/YYYY (พ.ศ. หรือ ค.ศ.) -> YYYY-MM-DD (ค.ศ.)
	function thaiToIso(str) {
		if (!str) return '';
		var s = String(str).trim().replace(/[-.\s]+/g, '/');
		var m = s.match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/);
		if (!m) {
			// รองรับกรณีวาง YYYY-MM-DD
			var isoM = String(str).trim().match(/^(\d{4})-(\d{1,2})-(\d{1,2})$/);
			if (isoM) {
				var iy = parseInt(isoM[1], 10);
				if (iy >= 2400) iy -= 543;
				var im = parseInt(isoM[2], 10);
				var id = parseInt(isoM[3], 10);
				if (isValidDate(iy, im, id)) return iy + '-' + pad2(im) + '-' + pad2(id);
			}
			return '';
		}
		var d = parseInt(m[1], 10);
		var mo = parseInt(m[2], 10);
		var y = parseInt(m[3], 10);
		if (y >= 2400) y -= 543;
		if (!isValidDate(y, mo, d)) return '';
		return y + '-' + pad2(mo) + '-' + pad2(d);
	}

	function isValidDate(y, mo, d) {
		if (y < 1900 || y > 2200 || mo < 1 || mo > 12 || d < 1 || d > 31) return false;
		var dt = new Date(y, mo - 1, d);
		return dt.getFullYear() === y && (dt.getMonth() + 1) === mo && dt.getDate() === d;
	}

	function parseIsoParts(iso) {
		var m = String(iso || '').match(/^(\d{4})-(\d{2})-(\d{2})$/);
		if (!m) return null;
		return { y: parseInt(m[1], 10), m: parseInt(m[2], 10) - 1, d: parseInt(m[3], 10) };
	}

	function injectStyles() {
		if (document.getElementById('mo-thdp-css')) return;
		var css = document.createElement('style');
		css.id = 'mo-thdp-css';
		css.textContent =
			'.mo-thdp-wrap{display:flex;align-items:stretch;width:100%;}' +
			'.mo-thdp-wrap .mo-thdp-display{flex:1 1 auto;min-width:0;border-top-right-radius:0!important;border-bottom-right-radius:0!important;background:#fff;cursor:pointer;}' +
			'.mo-thdp-wrap .mo-thdp-display:disabled{background:#e9ecef;cursor:not-allowed;}' +
			'.mo-thdp-wrap button.mo-thdp-btn:not(.ck){flex:0 0 auto;border:1px solid #ced4da;border-left:0;border-radius:0 .375rem .375rem 0;background:#f8f9fa;color:#495057;padding:0 .65rem;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;font-size:1rem;line-height:1;}' +
			'.mo-thdp-wrap button.mo-thdp-btn:not(.ck):hover:not(:disabled){background:#e9ecef;border-color:#ced4da;color:var(--mo-primary,#0b5cad);}' +
			'.mo-thdp-wrap button.mo-thdp-btn:not(.ck):disabled{opacity:.6;cursor:not-allowed;}' +
			'.mo-thdp-wrap.mo-thdp-sm button.mo-thdp-btn:not(.ck){padding:0 .5rem;font-size:.875rem;border-radius:0 .25rem .25rem 0;}' +
			'.mo-thdp-pop,.mo-thdp-pop *{box-sizing:border-box;}' +
			'.mo-thdp-pop{position:fixed;z-index:10850;width:348px;max-width:calc(100vw - 16px);background:#fff;border:1px solid rgba(0,0,0,.15);border-radius:12px;box-shadow:0 12px 32px rgba(15,23,42,.22);padding:12px;font-family:inherit;user-select:none;display:none;}' +
			'.mo-thdp-pop.is-open{display:block;}' +
			'.mo-thdp-head{display:flex;align-items:center;gap:6px;margin-bottom:8px;}' +
			'.mo-thdp-pop .mo-thdp-head button.mo-thdp-nav:not(.ck){width:32px;height:34px;border:1px solid #dee2e6;background:#f8f9fa;border-radius:6px;cursor:pointer;font-weight:700;font-size:1rem;line-height:1;color:#334155;display:inline-flex;align-items:center;justify-content:center;flex:0 0 auto;padding:0;}' +
			'.mo-thdp-pop .mo-thdp-head button.mo-thdp-nav:not(.ck):hover{background:#e2e8f0;border-color:#cbd5e1;color:var(--mo-primary,#0b5cad);}' +
			'.mo-thdp-pop .mo-thdp-head select.mo-thdp-sel{flex:1 1 auto;min-width:0;height:34px;border:1px solid #dee2e6;border-radius:6px;padding:0 6px;font-size:.86rem;font-weight:600;line-height:1.2;color:#1e293b;background:#fff;cursor:pointer;}' +
			'.mo-thdp-pop .mo-thdp-head select.mo-thdp-sel-m{flex:1 1 132px;}' +
			'.mo-thdp-pop .mo-thdp-head select.mo-thdp-sel-y{flex:0 0 112px;}' +
			'.mo-thdp-grid{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:3px;text-align:center;}' +
			'.mo-thdp-dow{font-size:.78rem;font-weight:700;color:#64748b;padding:4px 0;}' +
			'.mo-thdp-dow:first-child{color:#dc2626;}' +
			'.mo-thdp-pop .mo-thdp-days button.mo-thdp-day:not(.ck){width:100%;min-width:0;height:36px;border:0;background:transparent;border-radius:7px;font-size:.86rem;font-weight:500;color:#1e293b;cursor:pointer;display:flex;align-items:center;justify-content:center;padding:0;line-height:1;}' +
			'.mo-thdp-pop .mo-thdp-days button.mo-thdp-day:not(.ck):hover:not(:disabled){background:var(--mo-primary-soft,#eaf3ff);border-color:transparent;color:var(--mo-primary,#0b5cad);}' +
			'.mo-thdp-pop .mo-thdp-days button.mo-thdp-day.is-sun:not(.ck){color:#dc2626;}' +
			'.mo-thdp-pop .mo-thdp-days button.mo-thdp-day.is-today:not(.ck){border:1.5px solid var(--mo-primary,#0b5cad);font-weight:700;}' +
			'.mo-thdp-pop .mo-thdp-days button.mo-thdp-day.is-sel:not(.ck){background:var(--mo-primary,#0b5cad)!important;color:#fff!important;font-weight:700;}' +
			'.mo-thdp-pop .mo-thdp-days button.mo-thdp-day:not(.ck):disabled{opacity:.3;cursor:not-allowed;}' +
			'.mo-thdp-foot{display:flex;align-items:center;justify-content:space-between;gap:6px;margin-top:8px;padding-top:8px;border-top:1px solid #e2e8f0;}' +
			'.mo-thdp-pop .mo-thdp-foot button.mo-thdp-act:not(.ck){border:1px solid #cbd5e1;background:#fff;border-radius:6px;padding:4px 12px;font-size:.8rem;font-weight:600;color:#334155;cursor:pointer;line-height:1.3;}' +
			'.mo-thdp-pop .mo-thdp-foot button.mo-thdp-act:not(.ck):hover{background:#f1f5f9;border-color:#94a3b8;color:#1e293b;}' +
			'.mo-thdp-pop .mo-thdp-foot button.mo-thdp-act--pri:not(.ck){border-color:var(--mo-primary,#0b5cad);color:var(--mo-primary,#0b5cad);}' +
			'.mo-thdp-pop .mo-thdp-foot button.mo-thdp-act--pri:not(.ck):hover{background:var(--mo-primary,#0b5cad);border-color:var(--mo-primary,#0b5cad);color:#fff;}' +
			'.mo-thdp-pop .mo-thdp-foot button.mo-thdp-act--confirm:not(.ck){background:var(--mo-primary,#0b5cad);border-color:var(--mo-primary,#0b5cad);color:#fff;}' +
			'.mo-thdp-pop .mo-thdp-foot button.mo-thdp-act--confirm:not(.ck):hover{background:var(--mo-primary-dark,#073f78);border-color:var(--mo-primary-dark,#073f78);color:#fff;}';
		document.head.appendChild(css);
	}

	// Popup ปฏิทินกลาง (ใช้ร่วมกันทุก input ในหน้า)
	var popup = null;
	var activeCtx = null;
	var viewYear = new Date().getFullYear();
	var viewMonth = new Date().getMonth();

	function ensurePopup() {
		if (popup) return popup;
		injectStyles();
		popup = document.createElement('div');
		popup.className = 'mo-thdp-pop';
		popup.setAttribute('role', 'dialog');
		popup.setAttribute('aria-label', 'เลือกวันที่ (พ.ศ.)');
		popup.innerHTML =
			'<div class="mo-thdp-head">' +
				'<button type="button" class="mo-thdp-nav" data-dir="-1" title="เดือนก่อนหน้า">&lsaquo;</button>' +
				'<select class="mo-thdp-sel mo-thdp-sel-m" aria-label="เดือน"></select>' +
				'<select class="mo-thdp-sel mo-thdp-sel-y" aria-label="ปี พ.ศ."></select>' +
				'<button type="button" class="mo-thdp-nav" data-dir="1" title="เดือนถัดไป">&rsaquo;</button>' +
			'</div>' +
			'<div class="mo-thdp-grid mo-thdp-dows"></div>' +
			'<div class="mo-thdp-grid mo-thdp-days"></div>' +
			'<div class="mo-thdp-foot">' +
				'<button type="button" class="mo-thdp-act mo-thdp-act--pri" data-act="today">วันนี้</button>' +
				'<button type="button" class="mo-thdp-act" data-act="clear">ล้างค่า</button>' +
			'</div>';

		var dowWrap = popup.querySelector('.mo-thdp-dows');
		for (var i = 0; i < 7; i++) {
			var el = document.createElement('div');
			el.className = 'mo-thdp-dow';
			el.textContent = DAYS_TH[i];
			dowWrap.appendChild(el);
		}

		var selM = popup.querySelector('.mo-thdp-sel-m');
		for (var m = 0; m < 12; m++) {
			var optM = document.createElement('option');
			optM.value = String(m);
			optM.textContent = MONTHS_TH[m];
			selM.appendChild(optM);
		}
		selM.addEventListener('change', function () {
			viewMonth = parseInt(selM.value, 10) || 0;
			renderCalendar();
		});

		var selY = popup.querySelector('.mo-thdp-sel-y');
		var curY = new Date().getFullYear();
		for (var y = curY - 40; y <= curY + 15; y++) {
			var optY = document.createElement('option');
			optY.value = String(y);
			optY.textContent = 'พ.ศ. ' + (y + 543);
			selY.appendChild(optY);
		}
		selY.addEventListener('change', function () {
			viewYear = parseInt(selY.value, 10) || curY;
			renderCalendar();
		});

		popup.addEventListener('click', function (e) {
			var nav = e.target.closest('.mo-thdp-nav');
			if (nav) {
				var dir = parseInt(nav.getAttribute('data-dir'), 10);
				viewMonth += dir;
				if (viewMonth < 0) { viewMonth = 11; viewYear--; }
				else if (viewMonth > 11) { viewMonth = 0; viewYear++; }
				renderCalendar();
				return;
			}
			var dayBtn = e.target.closest('.mo-thdp-day[data-iso]');
			if (dayBtn && !dayBtn.disabled && activeCtx) {
				setDateValue(activeCtx, dayBtn.getAttribute('data-iso'), true);
				if (activeCtx.orig.getAttribute('data-thdp-confirm') === '1') {
					renderCalendar();
				} else {
					closePopup();
				}
				return;
			}
			var actBtn = e.target.closest('.mo-thdp-act');
			if (actBtn && activeCtx) {
				var act = actBtn.getAttribute('data-act');
				if (act === 'today') {
					var now = new Date();
					var iso = now.getFullYear() + '-' + pad2(now.getMonth() + 1) + '-' + pad2(now.getDate());
					setDateValue(activeCtx, iso, true);
					closePopup();
				} else if (act === 'confirm') {
					var curParts = parseIsoParts(activeCtx.orig.value);
					if (!curParts || curParts.y !== viewYear || curParts.m !== viewMonth) {
						var maxD = new Date(viewYear, viewMonth + 1, 0).getDate();
						var pickD = curParts ? Math.min(curParts.d, maxD) : Math.min((new Date()).getDate(), maxD);
						var cIso = viewYear + '-' + pad2(viewMonth + 1) + '-' + pad2(pickD);
						setDateValue(activeCtx, cIso, true);
					}
					closePopup();
				} else if (act === 'clear') {
					setDateValue(activeCtx, '', true);
					closePopup();
				}
			}
		});

		document.body.appendChild(popup);

		document.addEventListener('mousedown', function (e) {
			if (!popup.classList.contains('is-open')) return;
			if (popup.contains(e.target)) return;
			if (activeCtx && activeCtx.wrap.contains(e.target)) return;
			closePopup();
		});
		document.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && popup.classList.contains('is-open')) closePopup();
		});
		window.addEventListener('scroll', positionPopup, true);
		window.addEventListener('resize', positionPopup);

		return popup;
	}

	function renderCalendar() {
		if (!popup || !activeCtx) return;
		var selM = popup.querySelector('.mo-thdp-sel-m');
		var selY = popup.querySelector('.mo-thdp-sel-y');
		selM.value = String(viewMonth);
		if (!selY.querySelector('option[value="' + viewYear + '"]')) {
			var opt = document.createElement('option');
			opt.value = String(viewYear);
			opt.textContent = 'พ.ศ. ' + (viewYear + 543);
			selY.appendChild(opt);
		}
		selY.value = String(viewYear);

		var minIso = activeCtx.orig.getAttribute('min') || '';
		var maxIso = activeCtx.orig.getAttribute('max') || '';
		var selIso = activeCtx.orig.value || '';
		var now = new Date();
		var todayIso = now.getFullYear() + '-' + pad2(now.getMonth() + 1) + '-' + pad2(now.getDate());

		var daysWrap = popup.querySelector('.mo-thdp-days');
		daysWrap.innerHTML = '';

		var firstDow = new Date(viewYear, viewMonth, 1).getDay();
		var daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();

		for (var blank = 0; blank < firstDow; blank++) {
			var sp = document.createElement('span');
			daysWrap.appendChild(sp);
		}
		for (var d = 1; d <= daysInMonth; d++) {
			var iso = viewYear + '-' + pad2(viewMonth + 1) + '-' + pad2(d);
			var btn = document.createElement('button');
			btn.type = 'button';
			btn.className = 'mo-thdp-day';
			btn.setAttribute('data-iso', iso);
			btn.textContent = String(d);
			var dow = (firstDow + d - 1) % 7;
			if (dow === 0) btn.classList.add('is-sun');
			if (iso === todayIso) btn.classList.add('is-today');
			if (iso === selIso) btn.classList.add('is-sel');
			if ((minIso && iso < minIso) || (maxIso && iso > maxIso)) {
				btn.disabled = true;
			}
			daysWrap.appendChild(btn);
		}
	}

	function positionPopup() {
		if (!popup || !activeCtx || !popup.classList.contains('is-open')) return;
		var rect = activeCtx.wrap.getBoundingClientRect();
		var pw = popup.offsetWidth || 292;
		var ph = popup.offsetHeight || 310;
		var vw = window.innerWidth;
		var vh = window.innerHeight;

		var left = rect.left;
		if (left + pw > vw - 8) left = Math.max(8, vw - pw - 8);
		if (left < 8) left = 8;

		var top = rect.bottom + 4;
		if (top + ph > vh - 8 && rect.top - ph - 4 > 8) {
			top = rect.top - ph - 4;
		}
		popup.style.left = left + 'px';
		popup.style.top = top + 'px';
	}

	function openPopup(ctx) {
		if (ctx.orig.disabled || ctx.orig.readOnly) return;
		ensurePopup();
		activeCtx = ctx;
		var isConfirmMode = ctx.orig.getAttribute('data-thdp-confirm') === '1';
		var rightBtn = popup.querySelector('.mo-thdp-foot button[data-act="clear"], .mo-thdp-foot button[data-act="confirm"]');
		if (rightBtn) {
			if (isConfirmMode) {
				rightBtn.setAttribute('data-act', 'confirm');
				rightBtn.textContent = 'ยืนยัน';
				rightBtn.classList.add('mo-thdp-act--confirm');
			} else {
				rightBtn.setAttribute('data-act', 'clear');
				rightBtn.textContent = 'ล้างค่า';
				rightBtn.classList.remove('mo-thdp-act--confirm');
			}
		}
		var parts = parseIsoParts(ctx.orig.value);
		var now = new Date();
		viewYear = parts ? parts.y : now.getFullYear();
		viewMonth = parts ? parts.m : now.getMonth();
		renderCalendar();
		popup.classList.add('is-open');
		positionPopup();
	}

	function closePopup() {
		if (popup) popup.classList.remove('is-open');
		activeCtx = null;
	}

	function setDateValue(ctx, iso, fireEvents) {
		var changed = ctx.orig.value !== iso;
		ctx.orig.value = iso;
		ctx.display.value = isoToThai(iso);
		if (fireEvents && changed) {
			ctx.orig.dispatchEvent(new Event('input', { bubbles: true }));
			ctx.orig.dispatchEvent(new Event('change', { bubbles: true }));
		}
	}

	function enhanceDateInput(orig) {
		if (!orig || orig.dataset.moThdp === '1' || orig.getAttribute('data-no-thai-date') === '1') return;
		if (orig.type !== 'date') return;
		injectStyles();
		orig.dataset.moThdp = '1';

		var isSmall = orig.classList.contains('form-control-sm');
		var wrap = document.createElement('div');
		wrap.className = 'mo-thdp-wrap' + (isSmall ? ' mo-thdp-sm' : '');

		var display = document.createElement('input');
		display.type = 'text';
		display.className = orig.className ? (orig.className + ' mo-thdp-display') : 'form-control mo-thdp-display';
		display.placeholder = 'วว/ดด/ปปปป (พ.ศ.)';
		display.autocomplete = 'off';
		display.setAttribute('inputmode', 'numeric');
		display.value = isoToThai(orig.value);
		if (orig.disabled) display.disabled = true;
		if (orig.readOnly) display.readOnly = true;
		if (orig.required) {
			display.required = true;
			orig.required = false;
			orig.dataset.moWasRequired = '1';
		}

		var btn = document.createElement('button');
		btn.type = 'button';
		btn.className = 'mo-thdp-btn';
		btn.title = 'เลือกวันที่ (พ.ศ.)';
		btn.setAttribute('aria-label', 'เลือกวันที่');
		btn.innerHTML = '📅';
		if (orig.disabled || orig.readOnly) btn.disabled = true;

		var ctx = { orig: orig, display: display, wrap: wrap, btn: btn };

		// เชื่อม <label for="..."> ให้โฟกัสที่ช่อง พ.ศ.
		if (orig.id) {
			var lbl = document.querySelector('label[for="' + CSS.escape(orig.id) + '"]');
			if (lbl) {
				lbl.addEventListener('click', function (e) {
					e.preventDefault();
					display.focus();
					openPopup(ctx);
				});
			}
		}

		display.addEventListener('click', function () {
			openPopup(ctx);
		});
		btn.addEventListener('click', function () {
			if (popup && popup.classList.contains('is-open') && activeCtx === ctx) {
				closePopup();
			} else {
				openPopup(ctx);
			}
		});

		// พิมพ์ วว/ดด/ปปปป เองได้
		display.addEventListener('blur', function () {
			var raw = display.value.trim();
			if (raw === '') {
				setDateValue(ctx, '', true);
				return;
			}
			var iso = thaiToIso(raw);
			if (iso) {
				setDateValue(ctx, iso, true);
			} else {
				// คืนค่าเดิมถ้าพิมพ์ผิดรูปแบบ
				display.value = isoToThai(orig.value);
			}
		});

		display.addEventListener('keydown', function (e) {
			if (e.key === 'Enter') {
				var raw = display.value.trim();
				var iso = thaiToIso(raw);
				if (iso) {
					setDateValue(ctx, iso, true);
					closePopup();
				}
			}
		});

		// ซิงค์กลับกรณีสคริปต์อื่นเปลี่ยนค่า orig.value
		orig.addEventListener('change', function () {
			var want = isoToThai(orig.value);
			if (display.value !== want) display.value = want;
		});

		if (orig.form) {
			orig.form.addEventListener('reset', function () {
				setTimeout(function () {
					display.value = isoToThai(orig.value);
				}, 0);
			});
		}

		orig.style.display = 'none';
		orig.parentNode.insertBefore(wrap, orig);
		wrap.appendChild(display);
		wrap.appendChild(btn);
		wrap.appendChild(orig);
	}

	function scanAll(root) {
		var list = (root || document).querySelectorAll('input[type="date"]');
		for (var i = 0; i < list.length; i++) {
			enhanceDateInput(list[i]);
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () { scanAll(document); });
	} else {
		scanAll(document);
	}

	// รองรับ input[type="date"] ที่ถูกสร้างเพิ่มภายหลัง
	if (window.MutationObserver && document.body) {
		var obs = new MutationObserver(function (muts) {
			for (var i = 0; i < muts.length; i++) {
				var nodes = muts[i].addedNodes;
				for (var j = 0; j < nodes.length; j++) {
					var n = nodes[j];
					if (n.nodeType !== 1) continue;
					if (n.matches && n.matches('input[type="date"]')) enhanceDateInput(n);
					else if (n.querySelectorAll) scanAll(n);
				}
			}
		});
		obs.observe(document.body, { childList: true, subtree: true });
	}

	// คำนวณจำนวนวันอัตโนมัติสำหรับฟอร์มวันลา (tkk6: DATE1/DATE2 -> NUMPOI) และขออนุญาตไปราชการ (approval: DATE/DATE1 -> DAY3)
	// รองรับผลลัพธ์ติดลบกรณีใส่วันที่สิ้นสุดก่อนวันที่เริ่มต้น เพื่อแจ้งเตือนผู้กรอก
	(function initAutoDurationCalc() {
		function parseUtcYmd(val) {
			if (!val) return null;
			var s = String(val).trim();
			var m = s.match(/^(\d{4})-(\d{1,2})-(\d{1,2})$/);
			if (m) {
				var y = parseInt(m[1], 10);
				if (y >= 2400) y -= 543;
				return Date.UTC(y, parseInt(m[2], 10) - 1, parseInt(m[3], 10));
			}
			var m2 = s.match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/);
			if (m2) {
				var y2 = parseInt(m2[3], 10);
				if (y2 >= 2400) y2 -= 543;
				return Date.UTC(y2, parseInt(m2[2], 10) - 1, parseInt(m2[1], 10));
			}
			return null;
		}

		function countWeekdaysInclusive(t1, t2) {
			var cnt = 0;
			for (var t = t1; t <= t2; t += 86400000) {
				var dow = new Date(t).getUTCDay();
				if (dow !== 0 && dow !== 6) cnt++;
			}
			return cnt;
		}

		function setNegativeStyle(inp, isNeg) {
			if (!inp) return;
			if (isNeg) {
				inp.dataset.moOrigBg = inp.dataset.moOrigBg || inp.style.backgroundColor || '';
				inp.style.color = '#dc2626';
				inp.style.borderColor = '#dc2626';
				inp.style.backgroundColor = '#fef2f2';
				inp.style.fontWeight = '700';
			} else {
				inp.style.color = '';
				inp.style.borderColor = '';
				inp.style.backgroundColor = inp.dataset.moOrigBg || '';
				inp.style.fontWeight = '';
			}
			var anchor = inp.closest('.input-group') || inp;
			var parent = anchor.parentNode;
			if (!parent) return;
			var warn = parent.querySelector('.mo-neg-days-warn');
			if (isNeg) {
				if (!warn) {
					warn = document.createElement('div');
					warn.className = 'mo-neg-days-warn text-danger small fw-semibold mt-1';
					warn.textContent = '⚠️ วันที่สิ้นสุดอยู่ก่อนวันที่เริ่มต้น (จำนวนวันติดลบ) กรุณาตรวจสอบวันที่ใหม่';
					if (anchor.nextSibling) parent.insertBefore(warn, anchor.nextSibling);
					else parent.appendChild(warn);
				}
			} else if (warn) {
				warn.parentNode.removeChild(warn);
			}
		}

		function bindDurationTarget(targetEl) {
			if (!targetEl || targetEl.dataset.moDurBound === '1') return;
			var form = targetEl.form || document.querySelector('form[name="myform"]') || targetEl.closest('form');
			var scope = (form && form.querySelector('input[name="DATE1"]')) ? form : document;
			var startEl = null, endEl = null, mode = '';

			if (targetEl.name === 'DAY3') {
				startEl = scope.querySelector('input[name="DATE"]');
				endEl = scope.querySelector('input[name="DATE1"]');
				mode = 'calendar';
			} else if (targetEl.name === 'NUMPOI') {
				startEl = scope.querySelector('input[name="DATE1"]');
				endEl = scope.querySelector('input[name="DATE2"]');
				var laInput = scope.querySelector('input[name="LA"]');
				mode = (laInput && laInput.value === 'คลอดบุตร') ? 'calendar' : 'workdays';
			}
			if (!startEl || !endEl) return;
			targetEl.dataset.moDurBound = '1';

			var lastKey = null;
			function recalc(force) {
				var key = String(startEl.value || '') + '|' + String(endEl.value || '');
				if (!force && key === lastKey) return;
				lastKey = key;

				var t1 = parseUtcYmd(startEl.value);
				var t2 = parseUtcYmd(endEl.value);
				if (t1 === null || t2 === null) return;

				var rawDiff = Math.round((t2 - t1) / 86400000);
				var days;
				if (rawDiff < 0) {
					days = rawDiff;
				} else if (mode === 'workdays') {
					days = countWeekdaysInclusive(t1, t2);
				} else {
					days = rawDiff + 1;
				}
				targetEl.value = String(days);
				setNegativeStyle(targetEl, days < 0);
			}

			startEl.addEventListener('change', function () { recalc(true); });
			startEl.addEventListener('input', function () { recalc(true); });
			endEl.addEventListener('change', function () { recalc(true); });
			endEl.addEventListener('input', function () { recalc(true); });
			targetEl.addEventListener('input', function () {
				var v = parseFloat(targetEl.value);
				setNegativeStyle(targetEl, !isNaN(v) && v < 0);
			});

			document.addEventListener('submit', function (e) {
				var v = parseFloat(targetEl.value);
				var t1 = parseUtcYmd(startEl.value);
				var t2 = parseUtcYmd(endEl.value);
				if ((!isNaN(v) && v < 0) || (t1 !== null && t2 !== null && t2 < t1)) {
					e.preventDefault();
					e.stopImmediatePropagation();
					alert('กรอกวันที่ไม่ถูกต้อง: วันที่สิ้นสุดอยู่ก่อนวันที่เริ่มต้น (จำนวนวัน ' + targetEl.value + ' วัน) ระบบไม่อนุญาตให้ส่ง');
					targetEl.focus();
				}
			}, true);

			// เผื่อกรณี legacy displayDatePicker อัปเดตค่า input.value โดยไม่ยิง event change
			setInterval(function () { recalc(false); }, 350);
			recalc(true);
		}

		// หุ้ม updateDateField ของ datepicker.js เดิมให้ยิง event change ทันทีหลังเลือกวันที่
		if (typeof window.updateDateField === 'function' && !window.updateDateField.__moWrapped) {
			var origUpdate = window.updateDateField;
			window.updateDateField = function (dateFieldName, dateString) {
				var res = origUpdate.apply(this, arguments);
				try {
					var fld = document.getElementsByName(dateFieldName).item(0);
					if (fld) fld.dispatchEvent(new Event('change', { bubbles: true }));
				} catch (err) {}
				return res;
			};
			window.updateDateField.__moWrapped = true;
		}

		function scanForms() {
			var targets = document.querySelectorAll('input[name="DAY3"], input[name="NUMPOI"]');
			for (var i = 0; i < targets.length; i++) bindDurationTarget(targets[i]);
		}

		if (document.readyState === 'loading') {
			document.addEventListener('DOMContentLoaded', scanForms);
		} else {
			scanForms();
		}
	})();
})();
