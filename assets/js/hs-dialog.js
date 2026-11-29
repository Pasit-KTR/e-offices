/*!
 * hs-dialog.js — แทน highslide 3.2.7 (เลิกพัฒนาแล้ว) ด้วย <dialog> ของเบราว์เซอร์
 * รองรับเฉพาะส่วนที่ระบบใช้: hs.htmlExpand(a, {contentId, objectType:'iframe', objectWidth, objectHeight})
 * และ hs.close(). หน้าในโมดูลยังเรียก onclick="return hs.htmlExpand(this, {...})" แบบเดิมได้โดยไม่ต้องแก้
 * part of myoffice2570, no third-party code
 */
(function (window, document) {
	'use strict';

	var dialog = null, frame = null, caption = null;

	function build() {
		dialog = document.createElement('dialog');
		dialog.className = 'mo-dialog';
		dialog.setAttribute('aria-label', 'หน้าต่างย่อย');

		var bar = document.createElement('div');
		bar.className = 'mo-dialog__bar';
		var close = document.createElement('button');
		close.type = 'button';
		close.className = 'mo-dialog__close';
		close.textContent = '[x] ปิดหน้าต่างนี้';
		close.onclick = function () { hs.close(); };
		bar.appendChild(close);

		frame = document.createElement('iframe');
		frame.className = 'mo-dialog__frame';
		frame.setAttribute('title', 'เนื้อหาหน้าต่างย่อย');

		caption = document.createElement('div');
		caption.className = 'mo-dialog__caption';

		dialog.appendChild(bar);
		dialog.appendChild(frame);
		dialog.appendChild(caption);
		// คลิกพื้นหลัง (นอกกล่อง) เพื่อปิด เหมือน highslide
		dialog.addEventListener('click', function (e) { if (e.target === dialog) hs.close(); });
		dialog.addEventListener('close', function () { frame.src = 'about:blank'; });
		document.body.appendChild(dialog);
	}

	function px(v, fallback) {
		var n = parseInt(v, 10);
		return isNaN(n) ? fallback : n;
	}

	var hs = window.hs || {};
	// ค่าตั้งค่าเดิมของ highslide: เก็บไว้ให้หน้าเดิมกำหนดได้ แต่ไม่มีผล
	hs.graphicsDir = hs.graphicsDir || '';
	hs.outlineType = hs.outlineType || '';
	hs.outlineWhileAnimating = false;
	hs.objectLoadTime = 'after';

	hs.htmlExpand = function (anchor, opts) {
		opts = opts || {};
		var href = anchor && anchor.href;
		if (!href || typeof document.createElement('dialog').showModal !== 'function') return true; // ให้ลิงก์เปิดตามปกติ
		if (!dialog) build();

		var w = px(opts.objectWidth, 800), h = px(opts.objectHeight, 500);
		dialog.style.width = 'min(' + (w + 32) + 'px, calc(100vw - 24px))';
		frame.style.height = 'min(' + h + 'px, calc(100vh - 140px))';

		// ข้อความท้ายกล่องเดิมอยู่ใน div สุดท้ายของ #contentId
		var src = opts.contentId && document.getElementById(opts.contentId);
		var foot = src && src.lastElementChild;
		caption.textContent = foot ? foot.textContent.replace(/\s+/g, ' ').trim() : '';
		caption.style.display = caption.textContent ? '' : 'none';

		frame.src = href;
		if (!dialog.open) dialog.showModal();
		return false;
	};

	hs.close = function () {
		if (dialog && dialog.open) dialog.close();
		return false;
	};

	window.hs = hs;
})(window, document);
