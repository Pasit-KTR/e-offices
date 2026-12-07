/**
 * Minimal PWA Service Worker สำหรับระบบ E-Office
 * - Network-first เสมอ และไม่แคชหน้า .php / API / POST เพื่อความปลอดภัยของ session และข้อมูลสารบรรณ
 * - แคชเฉพาะ static assets (CSS, JS, Font, Icon)
 */
const MO_CACHE_NAME = 'mo-static-v1';

self.addEventListener('install', function (event) {
	self.skipWaiting();
});

self.addEventListener('activate', function (event) {
	event.waitUntil(
		caches.keys().then(function (keys) {
			return Promise.all(
				keys.filter(function (k) { return k !== MO_CACHE_NAME; })
					.map(function (k) { return caches.delete(k); })
			);
		}).then(function () {
			return self.clients.claim();
		})
	);
});

self.addEventListener('fetch', function (event) {
	var req = event.request;
	if (!req || req.method !== 'GET') return;

	var url;
	try {
		url = new URL(req.url);
	} catch (e) {
		return;
	}
	if (url.origin !== self.location.origin) return;

	// ข้าม PHP, dynamic routes และไฟล์ export/auth ทั้งหมด
	var p = url.pathname.toLowerCase();
	if (p.endsWith('.php') || p === '/' || url.search.indexOf('name=') !== -1) {
		return;
	}

	var isStatic = /\.(css|js|woff2|woff|ttf|png|jpg|jpeg|svg|ico|webp)$/i.test(p);
	if (!isStatic) return;

	event.respondWith(
		fetch(req).then(function (res) {
			if (res && res.status === 200 && res.type === 'basic') {
				var clone = res.clone();
				caches.open(MO_CACHE_NAME).then(function (cache) {
					cache.put(req, clone);
				});
			}
			return res;
		}).catch(function () {
			return caches.match(req);
		})
	);
});
