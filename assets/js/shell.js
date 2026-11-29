/*
 * myoffice2570: behaviour of the shared shell (v2027.2)
 * แถบข่าวด่วน: ข้อความเลื่อนเฉพาะเมื่อยาวเกินแถบ หยุดเมื่อชี้/โฟกัส หรือกดปุ่ม "หยุดเลื่อน"
 * ผู้ใช้ที่ตั้งค่าลดการเคลื่อนไหว (prefers-reduced-motion) หรือไม่มี JavaScript จะเห็นข้อความนิ่งตัดบรรทัดตามปกติ
 */
/*
 * ช่องกรอกในหน้าโมดูลส่วนใหญ่ไม่มี <label> (ข้อความอยู่ในช่องตารางด้านซ้าย เช่น "เรื่อง :")
 * ให้ชื่อแก่โปรแกรมอ่านหน้าจอจากข้อความช่องข้างหน้า โดยไม่เปลี่ยนสิ่งที่มองเห็น
 */
(function () {
	var fields = document.querySelectorAll('.mo-content input:not([type=hidden]):not([type=submit]):not([type=button]):not([type=reset]):not([type=image]), .mo-content select, .mo-content textarea');
	for (var i = 0; i < fields.length; i++) {
		var el = fields[i];
		if (el.getAttribute('aria-label') || el.getAttribute('aria-labelledby') || el.title) continue;
		if (el.labels && el.labels.length) continue;
		var text = '';
		if (el.type === 'radio' || el.type === 'checkbox') {
			// ตัวเลือก: ข้อความที่ตามหลังปุ่ม (เช่น <input type=radio> รถไฟ)
			text = adjacentText(el, 'nextSibling');
		} else {
			// ช่องกรอก: ข้อความในช่องตารางด้านซ้าย หรือข้อความก่อนหน้าในช่องเดียวกัน
			var td = el.closest ? el.closest('td') : null;
			var prev = td && td.previousElementSibling;
			text = prev ? prev.textContent : '';
			if (!clean(text)) text = adjacentText(el, 'previousSibling');
		}
		text = clean(text);
		if (text && text.length <= 60) el.setAttribute('aria-label', text);
	}

	function clean(s) { return (s || '').replace(/\s+/g, ' ').replace(/[:：*]+\s*$/, '').trim(); }

	// รวมข้อความข้างเคียงจนกว่าจะเจอช่องกรอกอื่นหรือขึ้นบรรทัดใหม่
	function adjacentText(el, dir) {
		var out = '', node = el[dir], guard = 0;
		while (node && guard++ < 8) {
			if (node.nodeType === 1 && /^(INPUT|SELECT|TEXTAREA|BR|TD|TABLE)$/.test(node.nodeName)) break;
			var t = node.textContent || '';
			out = dir === 'nextSibling' ? out + t : t + out;
			if (clean(out).length > 2) break;
			node = node[dir];
		}
		return out;
	}
})();

/*
 * ทะเบียน (ตารางที่แถวแรกเป็นแถวหัวสีเข้มแบบเดิม):
 * - ใส่ class mo-reg และ data-label ชื่อคอลัมน์ให้ทุกช่อง เพื่อให้มือถือแสดงเป็นการ์ดเรียงลงได้ (app.css)
 * - ทะเบียนที่ไม่มีแถวข้อมูล เพิ่มแถว "ยังไม่มีรายการ"
 */
(function () {
	var HEAD = /^#?(336633|0099cc|6699cc|6dbae0|990000)$/i;
	var tables = document.querySelectorAll('.mo-content table');
	for (var i = 0; i < tables.length; i++) {
		var t = tables[i], rows = t.tBodies[0] ? t.tBodies[0].rows : [];
		if (!rows.length) continue;
		var head = rows[0], cells = head.cells;
		var isHead = HEAD.test(head.getAttribute('bgcolor') || '') || (cells[0] && HEAD.test(cells[0].getAttribute('bgcolor') || ''));
		if (!isHead) continue;
		t.classList.add('mo-reg');
		head.classList.add('mo-reg__head');
		var labels = [], spanned = false;
		for (var c = 0; c < cells.length; c++) { labels.push(cells[c].textContent.replace(/\s+/g, ' ').trim()); if (cells[c].colSpan > 1) spanned = true; }
		var data = 0;
		for (var r = 1; r < rows.length; r++) {
			var row = rows[r];
			if (row.cells.length === 1 && row.cells[0].classList.contains('dotline')) continue;
			if (row.textContent.trim() || row.querySelector('img,input,a')) data++;
			// ช่องรวม (colspan) ทำให้ลำดับคอลัมน์ไม่ตรง: ข้ามการใส่ป้าย
			if (spanned || row.cells.length !== labels.length) continue;
			for (var k = 0; k < row.cells.length; k++) if (labels[k]) row.cells[k].setAttribute('data-label', labels[k]);
		}
		if (!data) {
			var tr = t.tBodies[0].insertRow(-1), td = tr.insertCell(0);
			td.colSpan = cells.length || 1;
			td.className = 'mo-reg-empty';
			td.textContent = 'ยังไม่มีรายการ';
		}
	}
})();

/* ความเร่งด่วน (ภาพ myoffice/1-4.png ที่ app.css แสดงเป็นจุดสี): ให้ชื่อระดับแก่โปรแกรมอ่านหน้าจอ
 * ถ้ามีคำว่าระดับนั้นอยู่ติดกันแล้ว (เช่นปุ่มเลือกในฟอร์ม) ปล่อยให้ภาพเงียบ */
(function () {
	var NAMES = { 1: 'ปกติ', 2: 'ด่วน', 3: 'ด่วนมาก', 4: 'ด่วนที่สุด' };
	var imgs = document.querySelectorAll('img[src$="myoffice/1.png"], img[src$="myoffice/2.png"], img[src$="myoffice/3.png"], img[src$="myoffice/4.png"]');
	for (var i = 0; i < imgs.length; i++) {
		var img = imgs[i], n = img.getAttribute('src').slice(-5, -4), name = NAMES[n];
		var next = img.nextSibling ? (img.nextSibling.textContent || '').trim() : '';
		img.alt = next.indexOf(name) === 0 ? '' : name;
		if (img.alt) img.title = name;
	}
})();

(function () {
	var bars = document.querySelectorAll('[data-mo-announce]');
	if (!bars.length || !window.matchMedia) return;
	var still = window.matchMedia('(prefers-reduced-motion: reduce)');

	function setup(bar) {
		var viewport = bar.querySelector('.mo-announce__viewport');
		var track = bar.querySelector('.mo-announce__track');
		var text = bar.querySelector('.mo-announce__text');
		var toggle = bar.querySelector('.mo-announce__toggle');
		var copy = null;

		function stop() {
			bar.classList.remove('is-moving', 'is-paused');
			if (copy) { copy.parentNode.removeChild(copy); copy = null; }
			toggle.hidden = true;
		}

		function measure() {
			stop();
			if (still.matches) return;
			bar.classList.add('is-measuring');
			var width = text.offsetWidth;
			var overflow = text.scrollWidth > viewport.clientWidth + 4;
			bar.classList.remove('is-measuring');
			if (!overflow) return;
			// สำเนาที่สองต่อท้ายให้วนต่อเนื่อง (ซ่อนจากโปรแกรมอ่านหน้าจอ)
			copy = text.cloneNode(true);
			copy.setAttribute('aria-hidden', 'true');
			track.appendChild(copy);
			// ความเร็วคงที่ราว 50px/วินาที ไม่ว่าข้อความยาวเท่าใด
			track.style.animationDuration = Math.max(12, width / 50) + 's';
			bar.classList.add('is-moving');
			if (toggle.getAttribute('aria-pressed') === 'true') bar.classList.add('is-paused');
			toggle.hidden = false;
		}

		toggle.addEventListener('click', function () {
			var paused = toggle.getAttribute('aria-pressed') !== 'true';
			toggle.setAttribute('aria-pressed', paused ? 'true' : 'false');
			toggle.textContent = paused ? 'เลื่อนต่อ' : 'หยุดเลื่อน';
			bar.classList.toggle('is-paused', paused);
		});

		var timer;
		window.addEventListener('resize', function () { clearTimeout(timer); timer = setTimeout(measure, 150); });
		if (still.addEventListener) still.addEventListener('change', measure);
		if (document.fonts && document.fonts.ready) document.fonts.ready.then(measure); else measure();
	}

	for (var i = 0; i < bars.length; i++) setup(bars[i]);
})();
