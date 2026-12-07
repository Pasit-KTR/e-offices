<?php
if (preg_match("/system_images\.in\.php/i", $_SERVER['PHP_SELF'] ?? '')) {
	Header("Location: ../index.php");
	die();
}

function mo_sysimg_root() {
	return dirname(__DIR__);
}

function mo_sysimg_manifest_path() {
	return __DIR__ . '/system_images.json';
}

function mo_sysimg_backup_root() {
	return mo_sysimg_root() . '/backups/system_images_defaults';
}

function mo_sysimg_favicon_targets() {
	return array(
		'favicon-16x16.png'          => 16,
		'favicon-32x32.png'          => 32,
		'apple-touch-icon.png'       => 180,
		'android-chrome-192x192.png' => 192,
		'android-chrome-512x512.png' => 512,
	);
}

function mo_sysimg_catalog() {
	return array(
		'logohead' => array(
			'key'       => 'logohead',
			'path'      => 'images/icon/logohead.png',
			'title'     => 'โลโก้แถบหัวเว็บ (Navbar)',
			'desc'      => 'แสดงด้านบนสุดของทุกหน้า แนะนำ PNG พื้นโปร่งใส ความสูง 76–160 px',
			'max_bytes' => 5 * 1024 * 1024,
			'type'      => 'single_png',
		),
		'my1' => array(
			'key'       => 'my1',
			'path'      => 'images/icon/my1.png',
			'title'     => 'โลโก้หน้าแรก (ก่อนเข้าสู่ระบบ)',
			'desc'      => 'แสดงหน้ากล่อง Paperless Office ในหน้าแรก แนะนำ PNG จัตุรัส 256×256 ถึง 512×512 px',
			'max_bytes' => 5 * 1024 * 1024,
			'type'      => 'single_png',
		),
		'crut' => array(
			'key'       => 'crut',
			'path'      => 'images/crut.png',
			'title'     => 'ตราครุฑหัวเอกสาร',
			'desc'      => 'ใช้ในบันทึกข้อความ หนังสือราชการ แบบฟอร์มขอไปราชการ และเอกสารพิมพ์ทั่วระบบ แนะนำ PNG พื้นโปร่งใส',
			'max_bytes' => 5 * 1024 * 1024,
			'type'      => 'single_png',
		),
		'krut' => array(
			'key'       => 'krut',
			'path'      => 'images/krut.png',
			'title'     => 'ตราครุฑหน้าทะเบียนหนังสือ',
			'desc'      => 'ใช้ในทะเบียนหนังสือเวียน ทะเบียนส่ง และทะเบียนคำสั่ง แนะนำ PNG พื้นโปร่งใส',
			'max_bytes' => 5 * 1024 * 1024,
			'type'      => 'single_png',
		),
		'received_stamp' => array(
			'key'       => 'received_stamp',
			'path'      => 'laysen/Received stamp.png',
			'title'     => 'ตราประทับรับหนังสืออัตโนมัติ (PDF)',
			'desc'      => 'ใช้ประทับลงมุมขวาบนไฟล์ PDF อัตโนมัติ แนะนำ PNG พื้นโปร่งใส อัตราส่วน 619×322 px',
			'max_bytes' => 5 * 1024 * 1024,
			'type'      => 'single_png',
		),
		'favicon' => array(
			'key'       => 'favicon',
			'path'      => 'favicon-32x32.png',
			'title'     => 'ไอคอนแท็บเบราว์เซอร์ & แอปมือถือ (Favicon)',
			'desc'      => 'อัปโหลดรูปจัตุรัส 1 รูป (PNG/JPG/WebP แนะนำ 512×512 px) ระบบจะย่อขนาดสร้างไฟล์ Favicon ทุกขนาดให้อัตโนมัติ',
			'max_bytes' => 5 * 1024 * 1024,
			'type'      => 'favicon_set',
		),
	);
}

function mo_sysimg_load_manifest() {
	$path = mo_sysimg_manifest_path();
	if (!is_file($path)) {
		return array();
	}
	$raw = @file_get_contents($path);
	$data = is_string($raw) ? @json_decode($raw, true) : null;
	return is_array($data) ? $data : array();
}

function mo_sysimg_save_manifest($data) {
	if (!is_array($data)) {
		$data = array();
	}
	$json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
	return @file_put_contents(mo_sysimg_manifest_path(), $json, LOCK_EX) !== false;
}

function mo_sysimg_backup_default($key) {
	$catalog = mo_sysimg_catalog();
	if (!isset($catalog[$key])) {
		return false;
	}
	$item = $catalog[$key];
	$root = mo_sysimg_root();
	$bkp_root = mo_sysimg_backup_root();

	if ($item['type'] === 'favicon_set') {
		$bkp_dir = $bkp_root . '/favicon';
		if (!is_dir($bkp_dir) && !@mkdir($bkp_dir, 0775, true)) {
			return false;
		}
		$files = array_merge(array_keys(mo_sysimg_favicon_targets()), array('favicon.ico'));
		foreach ($files as $f) {
			$src = $root . '/' . $f;
			$dst = $bkp_dir . '/' . $f;
			// ห้ามเขียนทับสำรองต้นฉบับหากมีอยู่แล้ว
			if (is_file($src) && !is_file($dst)) {
				@copy($src, $dst);
			}
		}
		return true;
	}

	if (!is_dir($bkp_root) && !@mkdir($bkp_root, 0775, true)) {
		return false;
	}
	$src = $root . '/' . $item['path'];
	$dst = $bkp_root . '/' . $key . '.png';
	if (is_file($src) && !is_file($dst)) {
		return @copy($src, $dst);
	}
	return is_file($dst);
}

function mo_sysimg_has_backup($key) {
	$catalog = mo_sysimg_catalog();
	if (!isset($catalog[$key])) {
		return false;
	}
	$bkp_root = mo_sysimg_backup_root();
	if ($catalog[$key]['type'] === 'favicon_set') {
		return is_file($bkp_root . '/favicon/favicon-32x32.png') || is_file($bkp_root . '/favicon/favicon.ico');
	}
	return is_file($bkp_root . '/' . $key . '.png');
}

function mo_sysimg_load_gd_image($tmp_path, $mime) {
	if (!is_file($tmp_path)) {
		return null;
	}
	if ($mime === 'image/png' && function_exists('imagecreatefrompng')) {
		return @imagecreatefrompng($tmp_path);
	}
	if ($mime === 'image/jpeg' && function_exists('imagecreatefromjpeg')) {
		return @imagecreatefromjpeg($tmp_path);
	}
	if ($mime === 'image/webp' && function_exists('imagecreatefromwebp')) {
		return @imagecreatefromwebp($tmp_path);
	}
	return null;
}

function mo_sysimg_build_ico_from_png($png_bytes, $w = 32, $h = 32) {
	$len = strlen($png_bytes);
	if ($len === 0) {
		return '';
	}
	$bw = ($w >= 256) ? 0 : (int)$w;
	$bh = ($h >= 256) ? 0 : (int)$h;
	// ICONDIR (6 bytes): reserved=0, type=1 (ICO), count=1
	$header = pack('vvv', 0, 1, 1);
	// ICONDIRENTRY (16 bytes): width, height, colorCount, reserved, planes, bitCount, bytesInRes, imageOffset
	$entry = pack('CCCCvvVV', $bw, $bh, 0, 0, 1, 32, $len, 22);
	return $header . $entry . $png_bytes;
}

function mo_sysimg_write_atomic($target, $bytes) {
	$dir = dirname($target);
	if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
		return false;
	}
	$tmp = $dir . '/.sysimg_' . bin2hex(random_bytes(6)) . '.tmp';
	if (@file_put_contents($tmp, $bytes, LOCK_EX) === false) {
		return false;
	}
	if (!@rename($tmp, $target)) {
		// Windows fallback ถ้า rename ทับไฟล์เดิมไม่สำเร็จ
		if (@copy($tmp, $target)) {
			@unlink($tmp);
		} else {
			@unlink($tmp);
			return false;
		}
	}
	@chmod($target, 0644);
	clearstatcache(true, $target);
	return true;
}

function mo_sysimg_render_square_png($src_im, $size) {
	$sw = imagesx($src_im);
	$sh = imagesy($src_im);
	if ($sw <= 0 || $sh <= 0) {
		return '';
	}
	$dst = imagecreatetruecolor($size, $size);
	if (!$dst) {
		return '';
	}
	imagealphablending($dst, false);
	imagesavealpha($dst, true);
	$trans = imagecolorallocatealpha($dst, 0, 0, 0, 127);
	imagefilledrectangle($dst, 0, 0, $size, $size, $trans);

	// Fit-contain โดยไม่ตัดขอบโลโก้
	$scale = min($size / $sw, $size / $sh);
	$nw = max(1, (int)round($sw * $scale));
	$nh = max(1, (int)round($sh * $scale));
	$dx = (int)floor(($size - $nw) / 2);
	$dy = (int)floor(($size - $nh) / 2);

	imagealphablending($dst, true);
	imagecopyresampled($dst, $src_im, $dx, $dy, 0, 0, $nw, $nh, $sw, $sh);
	imagealphablending($dst, false);
	imagesavealpha($dst, true);

	ob_start();
	imagepng($dst, null, 6);
	$bytes = (string)ob_get_clean();
	imagedestroy($dst);
	return $bytes;
}

function mo_sysimg_upload($key, $file, $actor = '') {
	$catalog = mo_sysimg_catalog();
	if (!isset($catalog[$key])) {
		return array('ok' => false, 'error' => 'ไม่พบรายการรูปภาพที่ระบุ');
	}
	$item = $catalog[$key];

	if (!is_array($file) || !isset($file['error']) || (int)$file['error'] !== UPLOAD_ERR_OK) {
		$code = is_array($file) && isset($file['error']) ? (int)$file['error'] : -1;
		return array('ok' => false, 'error' => 'อัปโหลดไฟล์ไม่สำเร็จ (รหัสข้อผิดพลาด ' . $code . ')');
	}

	$tmp = (string)($file['tmp_name'] ?? '');
	if ($tmp === '' || !is_file($tmp)) {
		return array('ok' => false, 'error' => 'ไม่พบไฟล์ชั่วคราวจากการอัปโหลด');
	}
	if (PHP_SAPI !== 'cli' && !is_uploaded_file($tmp)) {
		return array('ok' => false, 'error' => 'ไฟล์อัปโหลดไม่ถูกต้อง');
	}

	$fsize = @filesize($tmp);
	if ($fsize === false || $fsize <= 0 || $fsize > (int)$item['max_bytes']) {
		return array('ok' => false, 'error' => 'ขนาดไฟล์ต้องอยู่ระหว่าง 1 ไบต์ ถึง ' . round($item['max_bytes'] / (1024 * 1024)) . ' MB');
	}

	$mime = '';
	if (function_exists('finfo_open')) {
		$fi = @finfo_open(FILEINFO_MIME_TYPE);
		if ($fi) {
			$mime = (string)@finfo_file($fi, $tmp);
			@finfo_close($fi);
		}
	}
	$img_info = @getimagesize($tmp);
	if (!is_array($img_info) || empty($img_info[0]) || empty($img_info[1])) {
		return array('ok' => false, 'error' => 'ไฟล์ที่อัปโหลดไม่ใช่รูปภาพที่ถูกต้อง');
	}
	if ($mime === '' && !empty($img_info['mime'])) {
		$mime = (string)$img_info['mime'];
	}
	$allowed_mimes = array('image/png', 'image/jpeg', 'image/webp');
	if (!in_array($mime, $allowed_mimes, true)) {
		return array('ok' => false, 'error' => 'รองรับเฉพาะไฟล์ PNG, JPG หรือ WebP เท่านั้น');
	}

	// สำรองภาพเริ่มต้นก่อนเขียนทับครั้งแรก
	mo_sysimg_backup_default($key);

	$root = mo_sysimg_root();
	$has_gd = function_exists('imagecreatetruecolor') && function_exists('imagepng');

	if ($item['type'] === 'favicon_set') {
		if (!$has_gd) {
			return array('ok' => false, 'error' => 'เซิร์ฟเวอร์ไม่มี PHP GD Extension สำหรับสร้างชุดไอคอน Favicon');
		}
		$src_im = mo_sysimg_load_gd_image($tmp, $mime);
		if (!$src_im) {
			return array('ok' => false, 'error' => 'ไม่สามารถอ่านไฟล์รูปภาพด้วย GD ได้');
		}
		$png32 = '';
		foreach (mo_sysimg_favicon_targets() as $fname => $sz) {
			$bytes = mo_sysimg_render_square_png($src_im, $sz);
			if ($bytes === '' || !mo_sysimg_write_atomic($root . '/' . $fname, $bytes)) {
				imagedestroy($src_im);
				return array('ok' => false, 'error' => 'ไม่สามารถบันทึกไฟล์ ' . $fname . ' ได้ กรุณาตรวจสอบสิทธิ์โฟลเดอร์');
			}
			if ($sz === 32) {
				$png32 = $bytes;
			}
		}
		imagedestroy($src_im);

		$ico_bytes = mo_sysimg_build_ico_from_png($png32, 32, 32);
		if ($ico_bytes === '' || !mo_sysimg_write_atomic($root . '/favicon.ico', $ico_bytes)) {
			return array('ok' => false, 'error' => 'ไม่สามารถสร้างไฟล์ favicon.ico ได้');
		}
	} else {
		$target = $root . '/' . $item['path'];
		if ($has_gd) {
			$src_im = mo_sysimg_load_gd_image($tmp, $mime);
			if (!$src_im) {
				return array('ok' => false, 'error' => 'ไม่สามารถประมวลผลไฟล์รูปภาพด้วย GD ได้');
			}
			$w = imagesx($src_im);
			$h = imagesy($src_im);
			$dst = imagecreatetruecolor($w, $h);
			imagealphablending($dst, false);
			imagesavealpha($dst, true);
			$trans = imagecolorallocatealpha($dst, 0, 0, 0, 127);
			imagefilledrectangle($dst, 0, 0, $w, $h, $trans);
			imagealphablending($dst, true);
			imagecopy($dst, $src_im, 0, 0, 0, 0, $w, $h);
			imagealphablending($dst, false);
			imagesavealpha($dst, true);

			ob_start();
			imagepng($dst, null, 6);
			$png_bytes = (string)ob_get_clean();
			imagedestroy($dst);
			imagedestroy($src_im);

			if ($png_bytes === '' || !mo_sysimg_write_atomic($target, $png_bytes)) {
				return array('ok' => false, 'error' => 'ไม่สามารถบันทึกไฟล์ ' . $item['path'] . ' ได้ กรุณาตรวจสอบสิทธิ์ไฟล์/โฟลเดอร์');
			}
		} else {
			if ($mime !== 'image/png') {
				return array('ok' => false, 'error' => 'เซิร์ฟเวอร์ไม่มี PHP GD จึงรองรับเฉพาะไฟล์ PNG เท่านั้น');
			}
			$raw_bytes = @file_get_contents($tmp);
			if ($raw_bytes === false || !mo_sysimg_write_atomic($target, $raw_bytes)) {
				return array('ok' => false, 'error' => 'ไม่สามารถบันทึกไฟล์ ' . $item['path'] . ' ได้');
			}
		}
	}

	$manifest = mo_sysimg_load_manifest();
	$manifest[$key] = array(
		'customized' => true,
		'updated_at' => date('c'),
		'updated_by' => (string)$actor,
	);
	mo_sysimg_save_manifest($manifest);

	if (function_exists('mo_sec_audit_log')) {
		mo_sec_audit_log('admin_system_image_update', $actor, $key . ' (' . $item['path'] . ')', 'admin', 'ACTION');
	}

	return array('ok' => true, 'message' => 'บันทึกรูปภาพ "' . $item['title'] . '" เรียบร้อยแล้ว');
}

function mo_sysimg_restore($key, $actor = '') {
	$catalog = mo_sysimg_catalog();
	if (!isset($catalog[$key])) {
		return array('ok' => false, 'error' => 'ไม่พบรายการรูปภาพที่ระบุ');
	}
	if (!mo_sysimg_has_backup($key)) {
		return array('ok' => false, 'error' => 'ไม่พบไฟล์สำรองภาพเริ่มต้นของรายการนี้');
	}

	$item = $catalog[$key];
	$root = mo_sysimg_root();
	$bkp_root = mo_sysimg_backup_root();

	if ($item['type'] === 'favicon_set') {
		$bkp_dir = $bkp_root . '/favicon';
		$files = array_merge(array_keys(mo_sysimg_favicon_targets()), array('favicon.ico'));
		foreach ($files as $f) {
			$src = $bkp_dir . '/' . $f;
			if (is_file($src)) {
				$bytes = @file_get_contents($src);
				if ($bytes === false || !mo_sysimg_write_atomic($root . '/' . $f, $bytes)) {
					return array('ok' => false, 'error' => 'คืนค่าไฟล์ ' . $f . ' ไม่สำเร็จ');
				}
			}
		}
	} else {
		$src = $bkp_root . '/' . $key . '.png';
		$bytes = @file_get_contents($src);
		if ($bytes === false || !mo_sysimg_write_atomic($root . '/' . $item['path'], $bytes)) {
			return array('ok' => false, 'error' => 'คืนค่าไฟล์ ' . $item['path'] . ' ไม่สำเร็จ');
		}
	}

	$manifest = mo_sysimg_load_manifest();
	$manifest[$key] = array(
		'customized' => false,
		'updated_at' => date('c'),
		'updated_by' => (string)$actor,
	);
	mo_sysimg_save_manifest($manifest);

	if (function_exists('mo_sec_audit_log')) {
		mo_sec_audit_log('admin_system_image_restore', $actor, $key . ' (' . $item['path'] . ')', 'admin', 'ACTION');
	}

	return array('ok' => true, 'message' => 'คืนค่าภาพเริ่มต้น "' . $item['title'] . '" เรียบร้อยแล้ว');
}

function mo_sysimg_file_info($rel_path) {
	$rel_path = ltrim(str_replace('\\', '/', (string)$rel_path), '/');
	$full = mo_sysimg_root() . '/' . $rel_path;
	$url_path = str_replace(' ', '%20', $rel_path);
	if (!is_file($full)) {
		return array(
			'exists' => false,
			'size'   => 0,
			'mtime'  => 0,
			'width'  => 0,
			'height' => 0,
			'url'    => $url_path . '?v=1',
		);
	}
	clearstatcache(true, $full);
	$mtime = (int)(@filemtime($full) ?: 1);
	$size  = (int)(@filesize($full) ?: 0);
	$dim   = @getimagesize($full);
	return array(
		'exists' => true,
		'size'   => $size,
		'mtime'  => $mtime,
		'width'  => is_array($dim) ? (int)$dim[0] : 0,
		'height' => is_array($dim) ? (int)$dim[1] : 0,
		'url'    => $url_path . '?v=' . $mtime,
	);
}
