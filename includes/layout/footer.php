<?php
if (preg_match("/footer\.php/i", $_SERVER['PHP_SELF'] ?? '')) {
	Header("Location: ../../index.php");
	die();
}
?>
</main>
<?php include("includes/footer.tpl.php"); ?>
<script src="assets/vendor/bootstrap-5.3.9/js/bootstrap.bundle.min.js?v=<?=filemtime('assets/vendor/bootstrap-5.3.9/js/bootstrap.bundle.min.js');?>" defer></script>
<script src="assets/js/bootstrap-icons-upgrade.js?v=<?=filemtime('assets/js/bootstrap-icons-upgrade.js');?>" defer></script>
<script src="assets/js/thai-datepicker.js?v=<?=filemtime('assets/js/thai-datepicker.js');?>" defer></script>
<?php if (function_exists('mo_render_idle_logout_script')) mo_render_idle_logout_script(); ?>
<script>
// มือถือ: เปิดเมนูซ้าย (เอกสารรอดำเนินการ) ไว้เสมอ แต่พับส่วนรายงาน (ระดับบุคคล/กลุ่ม/สำนักงาน) ไว้ก่อน
(function(){
	if (window.matchMedia && window.matchMedia("(max-width: 767px)").matches) {
		var reports = document.querySelectorAll("details.mo-report-fold");
		for (var i = 0; i < reports.length; i++) {
			reports[i].removeAttribute("open");
		}
	}
})();
// อัปเกรดหน้ายืนยันหลังส่ง/บันทึกแบบเก่า (login-welcome.gif) ให้เป็นการ์ด Bootstrap 5 อัตโนมัติทั้งระบบ
(function(){
	var content = document.querySelector(".mo-content");
	if (!content) return;
	var gif = content.querySelector('img[src*="login-welcome.gif"]');
	if (!gif) return;
	// ตรวจว่าหน้านี้เป็นหน้าผลลัพธ์สั้นๆ ไม่ใช่หน้าฟอร์มที่มี input เยอะ
	if (content.querySelector("form input[type='text'], form textarea")) return;

	var meta = content.querySelector('meta[http-equiv="refresh" i]');
	var nextUrl = "";
	if (meta) {
		var m = String(meta.getAttribute("content") || "").match(/url\s*=\s*(.+)$/i);
		if (m) nextUrl = m[1].trim().replace(/^['"]|['"]$/g, "");
	}
	if (!nextUrl) {
		var linkEl = content.querySelector("a[href]:not([href^='#'])");
		if (linkEl) nextUrl = linkEl.getAttribute("href") || "";
	}

	var texts = [];
	var bolds = content.querySelectorAll("b, strong");
	for (var i = 0; i < bolds.length; i++) {
		var t = (bolds[i].textContent || "").replace(/\s+/g, " ").trim();
		if (t && texts.indexOf(t) === -1) texts.push(t);
	}
	var title = texts[0] || "ดำเนินการเรียบร้อยแล้ว";
	var sub = texts[1] || (nextUrl ? "กำลังนำท่านไปยังหน้าถัดไปโดยอัตโนมัติ..." : "บันทึกข้อมูลเข้าสู่ระบบเรียบร้อยแล้ว");

	var wrap = document.createElement("div");
	wrap.className = "mo-result-wrap";
	wrap.innerHTML =
		'<div class="mo-result-card">' +
			'<div class="mo-result-card__icon" aria-hidden="true">' +
				'<svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">' +
					'<path d="M20 6L9 17l-5-5"/>' +
				'</svg>' +
			'</div>' +
			'<h2 class="mo-result-card__title"></h2>' +
			'<p class="mo-result-card__sub"></p>' +
			(nextUrl ? '<div class="mo-result-card__bar"><span></span></div>' : '') +
			(nextUrl ? '<div class="d-grid"><a class="btn btn-primary fw-semibold" href="">ดำเนินการต่อทันที</a></div>' : '') +
		'</div>';
	wrap.querySelector(".mo-result-card__title").textContent = title;
	wrap.querySelector(".mo-result-card__sub").textContent = sub;
	if (nextUrl) {
		wrap.querySelector("a.btn").setAttribute("href", nextUrl);
	}

	// เก็บ <meta refresh> ไว้เพื่อให้เบราว์เซอร์ยังคง redirect ตามเวลาเดิม
	var keepMeta = meta ? meta.cloneNode(true) : null;
	content.innerHTML = "";
	if (keepMeta) content.appendChild(keepMeta);
	content.appendChild(wrap);
})();
// สลับแสดง/ซ่อนรหัสผ่าน และรีเฟรช CAPTCHA ในหน้า Login
document.addEventListener("click", function(e) {
	var toggleBtn = e.target.closest("[data-mo-toggle-pass]");
	if (toggleBtn) {
		var targetId = toggleBtn.getAttribute("data-mo-toggle-pass");
		var input = document.getElementById(targetId);
		if (input) {
			var isPass = input.type === "password";
			input.type = isPass ? "text" : "password";
			toggleBtn.setAttribute("aria-pressed", isPass ? "true" : "false");
			toggleBtn.textContent = isPass ? "ซ่อน" : "แสดง";
		}
	}
	var capBtn = e.target.closest("[data-mo-refresh-captcha]");
	if (capBtn) {
		var imgId = capBtn.getAttribute("data-mo-refresh-captcha");
		var img = document.getElementById(imgId);
		if (img) {
			var base = img.getAttribute("data-base-src") || img.src.split("&_r=")[0];
			img.setAttribute("data-base-src", base);
			img.src = base + (base.indexOf("?") === -1 ? "?" : "&") + "_r=" + Date.now();
		}
	}
});
// ลงทะเบียน Service Worker สำหรับ PWA
if ("serviceWorker" in navigator && (location.protocol === "https:" || location.hostname === "localhost" || location.hostname === "127.0.0.1")) {
	window.addEventListener("load", function() {
		navigator.serviceWorker.register("sw.js").catch(function(){});
	});
}
<?php
$__mo_pwa_logged = (!empty($_SESSION['user_user']) || !empty($_SESSION['usersch_user']));
$__mo_pwa_need_bind = ($__mo_pwa_logged && empty($_SESSION['mo_pwa_persistent']) && function_exists('mo_csrf_token'));
if ($__mo_pwa_need_bind):
?>
// หากเปิดใช้งานในโหมดแอป (PWA Standalone) และยังไม่ได้ผูกโทเคนค้าง ให้ผูกอัตโนมัติแบบ LINE
(function(){
	var isPwa = (window.matchMedia && window.matchMedia("(display-mode: standalone)").matches) || window.navigator.standalone === true;
	if (!isPwa || typeof fetch !== "function") return;
	fetch("pwa_auth.php", {
		method: "POST",
		credentials: "same-origin",
		headers: { "Content-Type": "application/json", "Accept": "application/json" },
		body: JSON.stringify({ action: "pwa_enable_here", is_pwa: 1, csrf_token: <?=json_encode(mo_csrf_token());?> })
	}).catch(function(){});
})();
<?php endif; ?>
</script>
</body>
</html>
