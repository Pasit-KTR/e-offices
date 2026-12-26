(function () {
	'use strict';

	// โหมดแอป (PWA Standalone): ให้ค้างการใช้งานแบบแอป LINE โดยไม่ตัดออกจากระบบอัตโนมัติเมื่อไม่ได้ขยับหน้าจอ
	var isPwaStandalone = (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) || window.navigator.standalone === true;
	if (isPwaStandalone) return;

	var script = document.currentScript;
	if (!script) {
		var scripts = document.getElementsByTagName('script');
		for (var i = scripts.length - 1; i >= 0; i--) {
			if (scripts[i].src && scripts[i].src.indexOf('idle-logout.js') !== -1) {
				script = scripts[i];
				break;
			}
		}
	}

	var timeoutSec = parseInt((script && script.getAttribute('data-timeout-sec')) || '1800', 10);
	if (!timeoutSec || timeoutSec < 60) timeoutSec = 1800;
	var warnSec = Math.min(60, Math.floor(timeoutSec / 3));
	var logoutUrl = (script && script.getAttribute('data-logout-url')) || 'index.php?name=user&file=logout&reason=idle';
	var newYearLogoutUrl = (script && script.getAttribute('data-new-year-logout-url')) || 'index.php?name=user&file=logout&reason=new_year';
	var newYearLogoutTs = parseInt((script && script.getAttribute('data-new-year-logout-ts')) || '0', 10);
	var serverNowTs = parseInt((script && script.getAttribute('data-server-now-ts')) || '0', 10);
	var pingUrl = (script && script.getAttribute('data-ping-url')) || 'index.php?mo_ping=1';

	var KEY_LAST = 'mo_idle_last_ts';
	var KEY_LOGOUT = 'mo_idle_force_logout';
	var PING_INTERVAL_MS = 5 * 60 * 1000; // ต่ออายุ session ฝั่งเซิร์ฟเวอร์ทุก 5 นาที เฉพาะตอนที่ยังใช้งานอยู่

	var now = Date.now();
	var serverOffsetMs = (serverNowTs > 0) ? ((serverNowTs * 1000) - now) : 0;
	var lastActivity = now;
	var lastPingAt = now;
	var lastWriteAt = 0;
	var isLoggingOut = false;
	var warnEl = null;

	function writeLastActivity(ts) {
		try {
			localStorage.setItem(KEY_LAST, String(ts));
		} catch (e) {}
	}

	function readLastActivity() {
		try {
			var v = parseInt(localStorage.getItem(KEY_LAST) || '0', 10);
			if (v > lastActivity) lastActivity = v;
		} catch (e) {}
		return lastActivity;
	}

	function hideWarning() {
		if (warnEl && warnEl.parentNode) {
			warnEl.parentNode.removeChild(warnEl);
		}
		warnEl = null;
	}

	function showWarning(remSec) {
		if (!document.body) return;
		if (!warnEl) {
			warnEl = document.createElement('div');
			warnEl.id = 'mo-idle-warning';
			warnEl.setAttribute('role', 'alert');
			warnEl.style.cssText =
				'position:fixed;right:16px;bottom:16px;z-index:99999;max-width:360px;' +
				'background:#fff3cd;color:#664d03;border:1px solid #ffda6a;border-radius:10px;' +
				'padding:12px 16px;box-shadow:0 8px 24px rgba(0,0,0,.18);font-size:13.5px;line-height:1.5;';
			document.body.appendChild(warnEl);
		}
		warnEl.innerHTML =
			'<div style="font-weight:700;margin-bottom:2px;">⏳ กำลังจะออกจากระบบอัตโนมัติ</div>' +
			'<div>ไม่มีการใช้งาน ระบบจะออกจากระบบใน <strong>' + remSec + '</strong> วินาที</div>' +
			'<div style="font-size:12px;opacity:.85;margin-top:4px;">ขยับเมาส์หรือคลิกหน้าจอเพื่อใช้งานต่อ</div>';
	}

	function triggerLogout(targetUrl, reason) {
		if (isLoggingOut) return;
		isLoggingOut = true;
		hideWarning();
		var dest = targetUrl || logoutUrl;
		var rsn = reason || 'idle';
		try {
			localStorage.setItem(KEY_LOGOUT, rsn + ':' + String(Date.now()));
		} catch (e) {}
		try {
			window.top.location.replace(dest);
		} catch (e) {
			window.location.replace(dest);
		}
	}

	function recordActivity() {
		if (isLoggingOut) return;
		var ts = Date.now();
		lastActivity = ts;
		hideWarning();
		if (ts - lastWriteAt >= 3000) {
			lastWriteAt = ts;
			writeLastActivity(ts);
		}
		if (ts - lastPingAt >= PING_INTERVAL_MS) {
			lastPingAt = ts;
			if (typeof fetch === 'function') {
				fetch(pingUrl, { method: 'GET', credentials: 'same-origin', cache: 'no-store' })
					.then(function (res) {
						if (res && res.status === 401) {
							return res.json().catch(function () { return {}; }).then(function (data) {
								if (data && data.reason === 'new_year') {
									triggerLogout(newYearLogoutUrl, 'new_year');
								} else {
									triggerLogout(logoutUrl, 'idle');
								}
							});
						}
					})
					.catch(function () {});
			}
		}
	}

	// เริ่มต้นบันทึกเวลาล่าสุดเมื่อเปิดหน้า
	writeLastActivity(now);

	var events = ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart', 'click'];
	for (var i = 0; i < events.length; i++) {
		window.addEventListener(events[i], recordActivity, { passive: true });
	}

	window.addEventListener('storage', function (e) {
		if (!e) return;
		if (e.key === KEY_LAST && e.newValue) {
			var v = parseInt(e.newValue, 10);
			if (v > lastActivity) {
				lastActivity = v;
				hideWarning();
			}
		} else if (e.key === KEY_LOGOUT && e.newValue) {
			var raw = String(e.newValue);
			var sepIdx = raw.indexOf(':');
			var lvReason = sepIdx !== -1 ? raw.slice(0, sepIdx) : 'idle';
			var lv = parseInt(sepIdx !== -1 ? raw.slice(sepIdx + 1) : raw, 10);
			if (lv >= now && !isLoggingOut) {
				isLoggingOut = true;
				var expDest = (lvReason === 'new_year') ? 'index.php?expired=new_year' : 'index.php?expired=1';
				try {
					window.top.location.replace(expDest);
				} catch (err) {
					window.location.replace(expDest);
				}
			}
		}
	});

	setInterval(function () {
		if (isLoggingOut) return;
		if (newYearLogoutTs > 0) {
			var approxServerNowSec = Math.floor((Date.now() + serverOffsetMs) / 1000);
			if (approxServerNowSec >= newYearLogoutTs) {
				triggerLogout(newYearLogoutUrl, 'new_year');
				return;
			}
		}
		var latest = readLastActivity();
		var elapsedSec = Math.floor((Date.now() - latest) / 1000);
		var remSec = timeoutSec - elapsedSec;
		if (remSec <= 0) {
			triggerLogout(logoutUrl, 'idle');
		} else if (remSec <= warnSec) {
			showWarning(remSec);
		} else {
			hideWarning();
		}
	}, 1000);
})();
