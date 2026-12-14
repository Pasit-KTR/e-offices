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

		var recNo = '';
		if (info) {
			if (info.idtabain !== undefined && info.idtabain !== null && info.idtabain !== '') {
				recNo = String(info.idtabain);
			} else if (info.next_id !== undefined && info.next_id !== null && info.next_id !== '') {
				recNo = String(info.next_id);
			}
		}
		var dateTh = String((info && info.date_th) || '');
		var timeTh = String((info && info.time_th) || '');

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
		var recId = '';
		if (info) {
			if (info.idtabain !== undefined && info.idtabain !== null && info.idtabain !== '') {
				recId = info.idtabain;
			} else if (info.next_id !== undefined && info.next_id !== null && info.next_id !== '') {
				recId = info.next_id;
			}
		}
		var mergedInfo = {
			idtabain: recId,
			next_id: recId,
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

	function extractLegacyAlertMessage(rawText) {
		var m = String(rawText || '').match(/alert\(\s*(['"])((?:\\.|(?!\1).)*)\1\s*\)/);
		if (!m) return '';
		return m[2].replace(/\\'/g, "'").replace(/\\"/g, '"').replace(/\\\\/g, '\\');
	}

	/**
	 * ลงทะเบียนหนังสือแบบ Atomic ก่อน แล้วจึงประทับตรา PDF ด้วยเลขรับ/วันเวลาจริงจากฐานข้อมูล
	 */
	async function moRegisterAndStampForm(opts) {
		var form = opts && opts.form;
		if (!form) {
			if (opts && typeof opts.onError === 'function') opts.onError('ไม่พบข้อมูลแบบฟอร์ม');
			return;
		}
		var onStage = (opts && typeof opts.onStage === 'function') ? opts.onStage : function () {};
		var onError = (opts && typeof opts.onError === 'function') ? opts.onError : function () {};
		var onComplete = (opts && typeof opts.onComplete === 'function') ? opts.onComplete : function () {};
		var onStampFailed = (opts && typeof opts.onStampFailed === 'function') ? opts.onStampFailed : function () {};
		var applyUrl = (opts && opts.applyStampUrl) ? opts.applyStampUrl : 'modules/tkk2/apply_stamp.php';

		onStage('registering', null);

		var rawAction = form.getAttribute('action') || global.location.href;
		var ajaxUrl = rawAction + (rawAction.indexOf('?') !== -1 ? '&' : '?') + 'mo_ajax=1';
		var fd = new FormData(form);

		var regResp, regText, regData = null;
		try {
			regResp = await fetch(ajaxUrl, {
				method: 'POST',
				body: fd,
				credentials: 'same-origin',
				cache: 'no-store',
				headers: {
					'Accept': 'application/json',
					'X-Requested-With': 'XMLHttpRequest'
				}
			});
			regText = await regResp.text();
			try { regData = JSON.parse(regText); } catch (e) {}
		} catch (netErr) {
			onError('ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้ กรุณาตรวจสอบเครือข่ายแล้วลองใหม่', { network: true });
			return;
		}

		if (!regData) {
			if (regResp.status === 401 || /location\.replace\(['"]index\.php/i.test(regText)) {
				onError('เซสชันหมดอายุ กรุณาเข้าสู่ระบบใหม่อีกครั้ง', { expired: true });
				return;
			}
			var alertMsg = extractLegacyAlertMessage(regText);
			onError(alertMsg || ('ไม่สามารถบันทึกข้อมูลได้ (HTTP ' + regResp.status + ')'), { status: regResp.status });
			return;
		}

		if (!regResp.ok || !regData.ok) {
			if (regData.expired || regResp.status === 401) {
				onError('เซสชันหมดอายุ กรุณาเข้าสู่ระบบใหม่อีกครั้ง', { expired: true });
				return;
			}
			onError(regData.error || ('ไม่สามารถบันทึกข้อมูลได้ (HTTP ' + regResp.status + ')'), regData);
			return;
		}

		if (!regData.needs_stamp || !regData.stamp_token || !opts.file || typeof global.PDFLib === 'undefined') {
			onComplete(regData, !regData.needs_stamp);
			return;
		}

		var cachedStampedFile = null;

		async function uploadStamped(fileToUpload) {
			var maxAttempts = 3;
			var lastErr = { stage: 'upload', message: 'ไม่สามารถอัปโหลดไฟล์ที่ประทับตราได้', size_exceeded: false, retryable: true };
			for (var attempt = 1; attempt <= maxAttempts; attempt++) {
				onStage(attempt === 1 ? 'uploading_stamp' : 'retrying', regData, attempt);
				try {
					var ufd = new FormData();
					ufd.append('doc_id', String(regData.doc_id || ''));
					ufd.append('stamp_token', String(regData.stamp_token || ''));
					ufd.append('csrf_token', String(regData.csrf_token || ''));
					ufd.append('stamped_pdf', fileToUpload, 'stamped.pdf');

					var ur = await fetch(applyUrl, {
						method: 'POST',
						body: ufd,
						credentials: 'same-origin',
						cache: 'no-store',
						headers: {
							'Accept': 'application/json',
							'X-Requested-With': 'XMLHttpRequest'
						}
					});
					var uText = await ur.text();
					var uJson = null;
					try { uJson = JSON.parse(uText); } catch (e) {}

					if (ur.ok && uJson && uJson.ok) {
						return { ok: true, res: uJson };
					}
					var uMsg = (uJson && uJson.error) ? uJson.error : ('อัปโหลดไฟล์ประทับตราไม่สำเร็จ (HTTP ' + ur.status + ')');
					var sizeEx = !!(uJson && uJson.size_exceeded) || ur.status === 413;
					lastErr = {
						stage: 'upload',
						status: ur.status,
						message: uMsg,
						size_exceeded: sizeEx,
						retryable: !sizeEx && ur.status !== 400 && ur.status !== 403
					};
					if (!lastErr.retryable) {
						return { ok: false, err: lastErr };
					}
				} catch (err) {
					lastErr = {
						stage: 'upload',
						message: 'การเชื่อมต่อขัดข้องระหว่างส่งไฟล์ประทับตรา',
						size_exceeded: false,
						retryable: true
					};
				}
				if (attempt < maxAttempts) {
					await new Promise(function (resolve) { setTimeout(resolve, 600 * attempt); });
				}
			}
			return { ok: false, err: lastErr };
		}

		async function runStampAndUpload() {
			if (!cachedStampedFile) {
				onStage('stamping', regData);
				try {
					cachedStampedFile = await moStampPdfFile(opts.file, opts.stampPngUrl, {
						idtabain: regData.idtabain,
						next_id: regData.idtabain,
						date_th: regData.date_th,
						time_th: regData.time_th
					});
				} catch (stampErr) {
					onStampFailed(regData, {
						stage: 'stamp',
						message: (stampErr && stampErr.message) ? ('ประทับตรา PDF ไม่สำเร็จ: ' + stampErr.message) : 'ประทับตรา PDF ไม่สำเร็จ',
						size_exceeded: false,
						retryable: true
					}, runStampAndUpload);
					return;
				}
			}

			var upRes = await uploadStamped(cachedStampedFile);
			if (upRes.ok) {
				onComplete(regData, true);
			} else {
				onStampFailed(regData, upRes.err, upRes.err.retryable ? runStampAndUpload : null);
			}
		}

		await runStampAndUpload();
	}

	global.moStampPdfFile = moStampPdfFile;
	global.moRegisterAndStampForm = moRegisterAndStampForm;
})(window);
