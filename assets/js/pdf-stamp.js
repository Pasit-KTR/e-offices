/**
 * ระบบประทับตรารับหนังสือ (PNG + เลขที่รับ/วันที่/เวลา) ลงมุมขวาบนหน้าแรกของไฟล์ PDF อัตโนมัติ
 * ใช้ร่วมกับ pdf-lib (assets/vendor/pdf-lib/pdf-lib.min.js)
 */
(function (global) {
	'use strict';

	var _cachedImgUrl = '';
	var _cachedImgPromise = null;

	function loadStampImage(url) {
		if (_cachedImgPromise && _cachedImgUrl === url) {
			return _cachedImgPromise;
		}
		_cachedImgUrl = url;
		_cachedImgPromise = new Promise(function (resolve, reject) {
			var img = new Image();
			img.crossOrigin = 'anonymous';
			img.onload = function () { resolve(img); };
			img.onerror = function (err) {
				_cachedImgPromise = null;
				reject(err || new Error('Failed to load stamp image'));
			};
			img.src = url;
		});
		return _cachedImgPromise;
	}

	function formatClientThaiDateTime() {
		var months = ['ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
		var now = new Date();
		var dd = now.getDate();
		var mm = months[now.getMonth()] || '';
		var yy = now.getFullYear() + 543;
		var hh = String(now.getHours()).padStart(2, '0');
		var mi = String(now.getMinutes()).padStart(2, '0');
		return {
			date_th: dd + ' ' + mm + ' ' + yy,
			time_th: hh + '.' + mi + ' น.'
		};
	}

	/**
	 * วาดภาพตราประทับ PNG + ข้อความ เลขที่รับ / วันที่ / เวลา ลง Canvas ความละเอียด 2x
	 * พิกัดอ้างอิงจาก laysen/Received stamp.png (619x322 px)
	 */
	function renderStampPngBytes(img, info) {
		var scale = 2;
		var w = img.naturalWidth || 619;
		var h = img.naturalHeight || 322;
		var canvas = document.createElement('canvas');
		canvas.width = w * scale;
		canvas.height = h * scale;

		var ctx = canvas.getContext('2d');
		ctx.scale(scale, scale);
		ctx.drawImage(img, 0, 0, w, h);

		var rx = w / 619;
		var ry = h / 322;
		var inkColor = '#031FC6';
		var fontStack = '"Sarabun", "TH Sarabun New", "Noto Sans Thai", "Tahoma", sans-serif';

		ctx.fillStyle = inkColor;
		ctx.textAlign = 'center';
		ctx.textBaseline = 'alphabetic';
		ctx.font = '700 ' + Math.round(30 * ry) + 'px ' + fontStack;

		var recNo = String(info.next_id || '');
		var dateTh = String(info.date_th || '');
		var timeTh = String(info.time_th || '');

		// เส้นจุดจริงในภาพอยู่ที่ y=127, 201, 271 -> วางข้อความเหนือเส้นจุดเล็กน้อย
		ctx.fillText(recNo, 355 * rx, 121 * ry);
		ctx.fillText(dateTh, 340 * rx, 195 * ry);
		ctx.fillText(timeTh, 340 * rx, 265 * ry);

		return new Promise(function (resolve, reject) {
			canvas.toBlob(function (blob) {
				if (!blob) {
					reject(new Error('Canvas toBlob failed'));
					return;
				}
				blob.arrayBuffer().then(function (buf) {
					resolve({ bytes: new Uint8Array(buf), width: w, height: h });
				}, reject);
			}, 'image/png');
		});
	}

	/**
	 * ประทับตรารับหนังสือลงมุมขวาบนของหน้าแรกในไฟล์ PDF
	 */
	async function moStampPdfFile(file, stampPngUrl, info) {
		if (!global.PDFLib || !file) {
			return file;
		}
		var fallbackDt = formatClientThaiDateTime();
		var mergedInfo = {
			next_id: (info && info.next_id) ? info.next_id : '',
			date_th: (info && info.date_th) ? info.date_th : fallbackDt.date_th,
			time_th: (info && info.time_th) ? info.time_th : fallbackDt.time_th
		};

		var results = await Promise.all([
			file.arrayBuffer(),
			loadStampImage(stampPngUrl).then(function (img) {
				return renderStampPngBytes(img, mergedInfo);
			})
		]);

		var pdfBytes = results[0];
		var stampData = results[1];

		var pdfDoc = await global.PDFLib.PDFDocument.load(pdfBytes, { ignoreEncryption: true });
		var pages = pdfDoc.getPages();
		if (!pages || !pages.length) {
			return file;
		}

		var page = pages[0];
		var pngImage = await pdfDoc.embedPng(stampData.bytes);

		var size = page.getSize();
		var pw = size.width;
		var ph = size.height;
		var rot = page.getRotation ? (page.getRotation().angle || 0) : 0;
		rot = ((rot % 360) + 360) % 360;

		// ขนาดตราประทับมาตรฐานราชการ (~5.2 x 2.7 ซม. บน A4)
		var visualW = (rot === 90 || rot === 270) ? ph : pw;
		var stampW = Math.min(150, visualW * 0.26);
		var stampH = stampW * (stampData.height / stampData.width);
		var margin = 16;

		var drawOpts = {
			width: stampW,
			height: stampH,
			opacity: 0.94
		};

		if (rot === 0) {
			drawOpts.x = pw - stampW - margin;
			drawOpts.y = ph - stampH - margin;
		} else if (rot === 90) {
			drawOpts.x = margin + stampH;
			drawOpts.y = ph - stampW - margin;
			drawOpts.rotate = global.PDFLib.degrees(90);
		} else if (rot === 180) {
			drawOpts.x = margin + stampW;
			drawOpts.y = margin + stampH;
			drawOpts.rotate = global.PDFLib.degrees(180);
		} else if (rot === 270) {
			drawOpts.x = pw - margin - stampH;
			drawOpts.y = margin + stampW;
			drawOpts.rotate = global.PDFLib.degrees(270);
		} else {
			drawOpts.x = pw - stampW - margin;
			drawOpts.y = ph - stampH - margin;
		}

		page.drawImage(pngImage, drawOpts);

		var outBytes = await pdfDoc.save();
		return new File([outBytes], file.name, {
			type: 'application/pdf',
			lastModified: Date.now()
		});
	}

	global.moStampPdfFile = moStampPdfFile;
})(window);
