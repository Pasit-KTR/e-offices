<?php
/**
 * Folder Media Optimizer Engine (Images + WebP + PDF)
 * PHP 8.0–8.5 compatible — integrated with E-Offices multi-year data directories
 */

// ป้องกันการเรียกไฟล์นี้โดยตรง
if (preg_match("/media_optimizer\.in\.php/i", (string)($_SERVER['PHP_SELF'] ?? ''))) {
	header("Location: ../index.php");
	die();
}

function mo_mopt_app_root() {
	$root = dirname(__DIR__);
	$real = @realpath($root);
	return $real !== false ? $real : $root;
}

function mo_mopt_site_tag() {
	return substr(sha1(mo_mopt_app_root()), 0, 12);
}

function mo_mopt_state_file() {
	return rtrim(sys_get_temp_dir(), '/\\') . '/mo_mopt_processed_' . mo_mopt_site_tag() . '.log';
}

function mo_mopt_queue_path($job_id) {
	return rtrim(sys_get_temp_dir(), '/\\') . '/mo_mopt_queue_' . mo_mopt_site_tag() . '_' . $job_id . '.txt';
}

function mo_mopt_normalize_path($path) {
	return rtrim(str_replace('\\', '/', (string)$path), '/');
}

function mo_mopt_is_within_dir($target_real, $base_real) {
	$base_norm   = mo_mopt_normalize_path($base_real);
	$target_norm = mo_mopt_normalize_path($target_real);
	if ($base_norm === '' || $target_norm === '') {
		return false;
	}
	return $target_norm === $base_norm || strpos($target_norm, $base_norm . '/') === 0;
}

/**
 * ตรวจสิทธิ์ Admin + Admin PIN ระดับ 2 สำหรับคำขอ AJAX (คืน JSON แทน redirect HTML)
 */
function mo_mopt_check_admin_ajax() {
	global $db;

	$user = (string)($_SESSION['admin_user'] ?? '');
	$pwd  = (string)($_SESSION['admin_pwd'] ?? '');
	if (($user === '' || $pwd === '') && !empty($_SESSION['user_user']) && !empty($_SESSION['user_pwd']) && function_exists('mo_sync_staff_admin_session')) {
		mo_sync_staff_admin_session();
		$user = (string)($_SESSION['admin_user'] ?? '');
		$pwd  = (string)($_SESSION['admin_pwd'] ?? '');
	}

	if ($user === '' || $pwd === '') {
		return array('ok' => false, 'code' => 403, 'error' => 'Session ผู้ดูแลระบบหมดอายุ กรุณาเข้าสู่ระบบใหม่');
	}

	$admin_db = function_exists('mo_admin_auth_db') ? mo_admin_auth_db() : (defined('AUTH_DB_NAME') ? AUTH_DB_NAME : DB_NAME);
	$db->connectdb($admin_db, DB_USERNAME, DB_PASSWORD);
	$u_esc = mysql_real_escape_string($user);
	$p_esc = mysql_real_escape_string($pwd);
	$res   = $db->select_query("SELECT id FROM " . TB_ADMIN . " WHERE username='{$u_esc}' AND password='{$p_esc}' AND username<>'' AND password<>'' LIMIT 1");
	$row   = $res ? $db->fetch($res) : false;
	if ($admin_db !== DB_NAME) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
	}

	if ((!$row || empty($row['id'])) && function_exists('mo_find_staff_admin')) {
		$row = mo_find_staff_admin($user, $pwd);
	}
	if (!$row || empty($row['id'])) {
		return array('ok' => false, 'code' => 403, 'error' => 'ท่านไม่มีสิทธิ์ผู้ดูแลระบบ');
	}

	$pin_state = function_exists('mo_admin_pin_state') ? mo_admin_pin_state() : null;
	if (!$pin_state || intval($pin_state['tier'] ?? 0) < 2) {
		return array('ok' => false, 'code' => 403, 'error' => 'กรุณายืนยันรหัส Admin PIN ระดับ 2 ก่อนใช้งาน (รีเฟรชหน้าเพื่อกรอก PIN)');
	}

	$_SESSION['mo_admin_pin']['last'] = time();
	return array('ok' => true, 'actor' => $user);
}

/**
 * รวมรายการโฟลเดอร์ที่อนุญาตให้สแกนและบีบอัด (Allowlist):
 * - โฟลเดอร์ข้อมูลรายปีทั้งหมดจาก years_config.json (รองรับ Symlink/External Mount)
 * - โฟลเดอร์สื่อและไฟล์แนบมาตรฐานของระบบ (ยกเว้น laysen/, backups/, audit_log/)
 */
function mo_mopt_allowed_dirs() {
	$root      = mo_mopt_app_root();
	$root_norm = mo_mopt_normalize_path($root);
	$result    = array();
	$seen_dirs = array();

	// 1) โฟลเดอร์ข้อมูลรายปีจาก years_config.json
	if (function_exists('mo_years_load_config')) {
		$yfull = mo_years_load_config();
		$years = isset($yfull['years']) && is_array($yfull['years']) ? $yfull['years'] : array();
		krsort($years, SORT_NUMERIC);

		foreach ($years as $yr => $ycfg) {
			$ddir = isset($ycfg['data_dir']) ? trim((string)$ycfg['data_dir'], "/\\") : '';
			if ($ddir === '' || !preg_match('/^[a-zA-Z0-9_-]{2,40}$/', $ddir)) {
				continue;
			}
			$candidate = $root_norm . '/' . $ddir;
			$real      = @realpath($candidate);
			if ($real === false || !@is_dir($real) || !@is_readable($real)) {
				continue;
			}
			$key = 'year_' . $yr;
			$is_ro = !empty($ycfg['readonly']);
			$label = 'ข้อมูลปี พ.ศ. ' . $yr . ' (' . $ddir . ')' . ($is_ro ? ' [อ่านอย่างเดียว]' : '');
			$result[$key] = array(
				'key'      => $key,
				'label'    => $label,
				'path'     => $real,
				'readonly' => $is_ro,
			);
			$seen_dirs[mo_mopt_normalize_path($real)] = true;
		}
	}

	// 2) โฟลเดอร์ข้อมูลและสื่อมาตรฐาน (ไม่รวม laysen/, backups/, audit_log/)
	$fixed = array(
		'data'        => 'ข้อมูลเอกสาร (data)',
		'images'      => 'รูปภาพและโลโก้ระบบ (images)',
		'usericon'    => 'รูปโปรไฟล์บุคลากร (usericon)',
		'userschicon' => 'รูปโปรไฟล์โรงเรียน (userschicon)',
		'adminicon'   => 'รูปผู้ดูแลระบบ (adminicon)',
		'approval'    => 'ไฟล์ขอไปราชการ (approval)',
		'car'         => 'ไฟล์จองรถยนต์ (car)',
		'tkk1'        => 'ไฟล์บันทึกข้อความ (tkk1)',
		'tkk2'        => 'ไฟล์ทะเบียนรับ (tkk2)',
		'tkk6'        => 'ไฟล์การลา (tkk6)',
		'tkknola'     => 'ไฟล์ยกเลิกวันลา (tkknola)',
	);

	foreach ($fixed as $folder => $label) {
		$candidate = $root_norm . '/' . $folder;
		$real      = @realpath($candidate);
		if ($real === false || !@is_dir($real) || !@is_readable($real)) {
			continue;
		}
		if (!mo_mopt_is_within_dir($real, $root)) {
			continue;
		}
		$real_norm = mo_mopt_normalize_path($real);
		if (isset($seen_dirs[$real_norm])) {
			continue;
		}
		$result[$folder] = array(
			'key'      => $folder,
			'label'    => $label,
			'path'     => $real,
			'readonly' => false,
		);
		$seen_dirs[$real_norm] = true;
	}

	return $result;
}

function mo_mopt_excluded_segments() {
	return array(
		'/lio-backups/',
		'/lpo-backups/',
		'/system_images_defaults/',
		'/backups/',
		'/audit_log/',
		'/.git/',
		'/vendor/',
		'/node_modules/',
	);
}

function mo_mopt_validate_dir($base_key, $sub_dir = '') {
	$allowed = mo_mopt_allowed_dirs();
	if (!isset($allowed[$base_key])) {
		return array('ok' => false, 'error' => 'โฟลเดอร์ที่เลือกไม่อยู่ในรายการที่อนุญาต (Allowlist)');
	}

	$base_real = $allowed[$base_key]['path'];
	$sub_clean = trim(str_replace('\\', '/', (string)$sub_dir));

	if ($sub_clean === '') {
		return array('ok' => true, 'path' => $base_real, 'base_path' => $base_real, 'base_key' => $base_key);
	}

	if (strpos($sub_clean, "\0") !== false) {
		return array('ok' => false, 'error' => 'พาธโฟลเดอร์ย่อยไม่ถูกต้อง');
	}

	$parts = explode('/', trim($sub_clean, '/'));
	$clean_parts = array();
	foreach ($parts as $part) {
		if ($part === '..') {
			return array('ok' => false, 'error' => 'ไม่อนุญาตให้ใช้ .. เพื่อออกนอกโฟลเดอร์ที่กำหนด');
		}
		if ($part !== '' && $part !== '.') {
			$clean_parts[] = $part;
		}
	}

	$candidate   = mo_mopt_normalize_path($base_real) . '/' . implode('/', $clean_parts);
	$real_target = @realpath($candidate);

	if ($real_target === false || !@is_dir($real_target)) {
		return array('ok' => false, 'error' => 'ไม่พบโฟลเดอร์ย่อยนี้ หรือ PHP ไม่มีสิทธิ์เข้าถึง');
	}
	if (!mo_mopt_is_within_dir($real_target, $base_real)) {
		return array('ok' => false, 'error' => 'ไม่อนุญาตให้ออกนอกขอบเขต ' . $allowed[$base_key]['label']);
	}
	if (!@is_readable($real_target)) {
		return array('ok' => false, 'error' => 'ไม่มีสิทธิ์อ่านโฟลเดอร์นี้');
	}

	return array('ok' => true, 'path' => $real_target, 'base_path' => $base_real, 'base_key' => $base_key);
}

function mo_mopt_validate_file_in_allowed($file_path) {
	$file_path = (string)$file_path;
	if ($file_path === '' || strpos($file_path, "\0") !== false) {
		return array('ok' => false, 'error' => 'พาธไฟล์ไม่ถูกต้อง');
	}
	if (@is_link($file_path)) {
		return array('ok' => false, 'error' => 'ไม่อนุญาตให้ประมวลผล symlink');
	}

	$real_file = @realpath($file_path);
	if ($real_file === false || !@is_file($real_file)) {
		return array('ok' => false, 'error' => 'ไม่พบไฟล์');
	}

	$real_norm = mo_mopt_normalize_path($real_file);
	foreach (mo_mopt_allowed_dirs() as $dir) {
		if (mo_mopt_is_within_dir($real_file, $dir['path'])) {
			$base_norm = mo_mopt_normalize_path($dir['path']);
			$rel_norm  = '/' . ltrim(substr($real_norm, strlen($base_norm)), '/');
			foreach (mo_mopt_excluded_segments() as $seg) {
				if (strpos($rel_norm, $seg) !== false) {
					return array('ok' => false, 'error' => 'ไฟล์อยู่ในโฟลเดอร์ระบบที่สงวนไว้');
				}
			}
			return array('ok' => true, 'path' => $real_file, 'base_path' => $dir['path']);
		}
	}

	return array('ok' => false, 'error' => 'พาธไฟล์อยู่นอกขอบเขตโฟลเดอร์ที่อนุญาต');
}

function mo_mopt_check_env() {
	$has_imagick = class_exists('Imagick');
	$has_gd      = extension_loaded('gd');
	$has_webp    = false;

	if ($has_imagick) {
		try {
			$formats  = \Imagick::queryFormats('WEBP');
			$has_webp = is_array($formats) && in_array('WEBP', $formats, true);
		} catch (\Throwable $e) {
			$has_webp = false;
		}
	} elseif ($has_gd) {
		$has_webp = function_exists('imagewebp');
	}

	$disabled = array_map('trim', explode(',', (string)ini_get('disable_functions')));
	$has_exec = function_exists('exec') && !in_array('exec', $disabled, true);
	$gs_path  = '';
	$gs_ver   = '';

	if ($has_exec) {
		$out  = array();
		$code = 1;
		@exec('command -v gs 2>/dev/null', $out, $code);
		if ($code === 0 && !empty($out[0])) {
			$gs_path = trim($out[0]);
			$v_out   = array();
			@exec(escapeshellcmd($gs_path) . ' --version 2>/dev/null', $v_out);
			$gs_ver  = $v_out[0] ?? '';
		}
	}

	return array(
		'imagick' => $has_imagick,
		'gd'      => $has_gd,
		'webp'    => $has_webp,
		'exec'    => $has_exec,
		'gs_path' => $gs_path,
		'gs_ver'  => trim($gs_ver),
		'pdf_ok'  => ($has_exec && $gs_path !== ''),
		'img_ok'  => ($has_imagick || $has_gd),
	);
}

function mo_mopt_format_bytes($bytes) {
	$bytes = intval($bytes);
	if ($bytes <= 0) {
		return '0 B';
	}
	$units = array('B', 'KB', 'MB', 'GB', 'TB');
	$i     = (int)floor(log($bytes, 1024));
	$i     = min($i, count($units) - 1);
	return round($bytes / (1024 ** $i), 2) . ' ' . $units[$i];
}

function mo_mopt_file_hash($file_path) {
	clearstatcache(true, $file_path);
	$sz = @filesize($file_path) ?: 0;
	$mt = @filemtime($file_path) ?: 0;
	return sha1($file_path . '|' . $sz . '|' . $mt);
}

function mo_mopt_load_processed_map() {
	$state_file = mo_mopt_state_file();
	if (!file_exists($state_file)) {
		return array();
	}
	$lines = @file($state_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
	return is_array($lines) ? array_flip($lines) : array();
}

function mo_mopt_mark_processed($file_path) {
	$hash = mo_mopt_file_hash($file_path);
	@file_put_contents(mo_mopt_state_file(), $hash . "\n", FILE_APPEND | LOCK_EX);
}

function mo_mopt_cleanup_stale_queues($max_age_seconds = 86400) {
	$pattern = rtrim(sys_get_temp_dir(), '/\\') . '/mo_mopt_queue_' . mo_mopt_site_tag() . '_*.txt';
	$files   = @glob($pattern);
	if (!is_array($files)) {
		return;
	}
	$now = time();
	foreach ($files as $f) {
		$mt = @filemtime($f);
		if ($mt !== false && ($now - $mt) > $max_age_seconds) {
			@unlink($f);
		}
	}
}

// ================= Engine บีบอัดรูปภาพ =================
function mo_mopt_optimize_image($file_path, array $cfg, array $env) {
	$ext        = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));
	$orig_bytes = (int)@filesize($file_path);

	if ($orig_bytes <= 0) {
		return array('status' => 'err', 'msg' => 'ไฟล์ขนาด 0 ไบต์', 'saved' => 0);
	}
	if (!is_writable($file_path)) {
		return array('status' => 'err', 'msg' => 'ไม่มีสิทธิ์เขียนทับไฟล์', 'saved' => 0);
	}

	$tmp_dir   = rtrim(sys_get_temp_dir(), '/\\');
	$hash_name = 'mopt_' . sha1($file_path . microtime(true) . random_int(1000, 999999));
	$tmp_opt   = $tmp_dir . DIRECTORY_SEPARATOR . $hash_name . '.' . $ext;
	$tmp_webp  = $tmp_dir . DIRECTORY_SEPARATOR . $hash_name . '.webp';

	$max_dim   = max(0, (int)($cfg['max_dimension'] ?? 1920));
	$quality   = max(40, min(100, (int)($cfg['quality'] ?? 82)));
	$strip     = !empty($cfg['strip_exif']);
	$do_webp   = !empty($cfg['create_webp']) && !empty($env['webp']);
	$skip_webp = !empty($cfg['skip_existing_webp']);

	$resized   = false;
	$webp_note = '';

	try {
		if (!empty($env['imagick'])) {
			$img = new \Imagick();
			$img->readImage($file_path);

			if ($img->getNumberImages() > 1) {
				$img->clear();
				$img->destroy();
				mo_mopt_mark_processed($file_path);
				return array('status' => 'skip', 'msg' => 'ภาพเคลื่อนไหว (ข้าม)', 'saved' => 0);
			}

			if (method_exists($img, 'autoOrient')) {
				$img->autoOrient();
			}

			$w = $img->getImageWidth();
			$h = $img->getImageHeight();
			if ($max_dim > 0 && ($w > $max_dim || $h > $max_dim)) {
				$img->resizeImage($max_dim, $max_dim, \Imagick::FILTER_LANCZOS, 1, true);
				$resized = true;
			}

			if ($strip) {
				$icc = $img->getImageProfiles('icc', true);
				$img->stripImage();
				if (!empty($icc['icc'])) {
					$img->profileImage('icc', $icc['icc']);
				}
			}

			if ($ext === 'jpg' || $ext === 'jpeg') {
				$img->setImageCompression(\Imagick::COMPRESSION_JPEG);
				$img->setImageCompressionQuality($quality);
				$img->setInterlaceScheme(\Imagick::INTERLACE_PLANE);
			} elseif ($ext === 'png') {
				$img->setOption('png:compression-level', '6');
				$img->setOption('png:compression-filter', '5');
				$img->setOption('png:compression-strategy', '1');
			}

			$img->writeImage($tmp_opt);

			$final_bytes = $orig_bytes;
			if (file_exists($tmp_opt)) {
				$opt_bytes = (int)filesize($tmp_opt);
				if ($resized || ($opt_bytes > 0 && $opt_bytes < $orig_bytes)) {
					if (@copy($tmp_opt, $file_path)) {
						$final_bytes = $opt_bytes;
					}
				}
				@unlink($tmp_opt);
			}

			if ($do_webp) {
				$webp_dest = $file_path . '.webp';
				$exists    = $skip_webp && file_exists($webp_dest) && (int)@filesize($webp_dest) > 0;
				if ($exists && !$resized) {
					$webp_note = ' (มี WebP แล้ว)';
				} elseif (strlen(basename($webp_dest)) <= 255) {
					$img->setImageFormat('webp');
					$img->setImageCompressionQuality($quality);
					$img->setOption('webp:method', '3');
					$img->writeImage($tmp_webp);
					if (file_exists($tmp_webp)) {
						$wb = (int)filesize($tmp_webp);
						if ($wb > 0 && $wb < $final_bytes && @copy($tmp_webp, $webp_dest)) {
							$webp_note = ' + WebP';
						}
						@unlink($tmp_webp);
					}
				} else {
					$webp_note = ' (ข้าม WebP: ชื่อยาวเกิน 255 ไบต์)';
				}
			}

			$img->clear();
			$img->destroy();
		} elseif (!empty($env['gd'])) {
			$image = ($ext === 'png') ? @imagecreatefrompng($file_path) : @imagecreatefromjpeg($file_path);
			if (!$image) {
				return array('status' => 'err', 'msg' => 'GD อ่านไฟล์ไม่ได้', 'saved' => 0);
			}

			$w = imagesx($image);
			$h = imagesy($image);
			if ($max_dim > 0 && ($w > $max_dim || $h > $max_dim)) {
				$ratio  = min($max_dim / $w, $max_dim / $h);
				$scaled = imagescale($image, max(1, (int)round($w * $ratio)), max(1, (int)round($h * $ratio)), IMG_BICUBIC);
				if ($scaled) {
					$image   = $scaled;
					$resized = true;
				}
			}

			if ($ext === 'png') {
				imagepalettetotruecolor($image);
				imagealphablending($image, true);
				imagesavealpha($image, true);
				imagepng($image, $tmp_opt, 6);
			} else {
				imageinterlace($image, true);
				imagejpeg($image, $tmp_opt, $quality);
			}

			$final_bytes = $orig_bytes;
			if (file_exists($tmp_opt)) {
				$opt_bytes = (int)filesize($tmp_opt);
				if ($resized || ($opt_bytes > 0 && $opt_bytes < $orig_bytes)) {
					if (@copy($tmp_opt, $file_path)) {
						$final_bytes = $opt_bytes;
					}
				}
				@unlink($tmp_opt);
			}

			if ($do_webp && function_exists('imagewebp')) {
				$webp_dest = $file_path . '.webp';
				$exists    = $skip_webp && file_exists($webp_dest) && (int)@filesize($webp_dest) > 0;
				if ($exists && !$resized) {
					$webp_note = ' (มี WebP แล้ว)';
				} elseif (strlen(basename($webp_dest)) <= 255 && @imagewebp($image, $tmp_webp, $quality)) {
					$wb = (int)@filesize($tmp_webp);
					if ($wb > 0 && $wb < $final_bytes && @copy($tmp_webp, $webp_dest)) {
						$webp_note = ' + WebP';
					}
					@unlink($tmp_webp);
				}
			}
			unset($image);
		} else {
			return array('status' => 'err', 'msg' => 'ไม่มีทั้ง Imagick และ GD', 'saved' => 0);
		}

		$saved = max(0, $orig_bytes - $final_bytes);
		mo_mopt_mark_processed($file_path);

		return array(
			'status' => 'ok',
			'msg'    => 'ลดไป ' . mo_mopt_format_bytes($saved) . ($resized ? ' (ย่อขนาด)' : '') . $webp_note,
			'saved'  => $saved,
		);
	} catch (\Throwable $e) {
		if (file_exists($tmp_opt)) {
			@unlink($tmp_opt);
		}
		if (file_exists($tmp_webp)) {
			@unlink($tmp_webp);
		}
		return array('status' => 'err', 'msg' => 'ไฟล์เสีย/อ่านไม่ได้: ' . $e->getMessage(), 'saved' => 0);
	}
}

// ================= Engine บีบอัด PDF =================
function mo_mopt_inspect_pdf_flags($file_path) {
	$flags = array('encrypted' => false, 'signed' => false);
	$fp    = @fopen($file_path, 'rb');
	if (!$fp) {
		return $flags;
	}

	$overlap       = '';
	$has_sig       = false;
	$has_byterange = false;

	while (!feof($fp)) {
		$chunk = fread($fp, 524288);
		if ($chunk === false) {
			break;
		}
		$data = $overlap . $chunk;

		if (!$flags['encrypted'] && strpos($data, '/Encrypt') !== false) {
			$flags['encrypted'] = true;
		}
		if (!$has_sig && (
			strpos($data, '/Type /Sig') !== false ||
			strpos($data, '/Type/Sig') !== false ||
			strpos($data, '/SubFilter /adbe.pkcs7') !== false ||
			strpos($data, '/SubFilter/adbe.pkcs7') !== false ||
			strpos($data, '/SubFilter /ETSI.CAdES') !== false
		)) {
			$has_sig = true;
		}
		if (!$has_byterange && strpos($data, '/ByteRange') !== false) {
			$has_byterange = true;
		}
		if ($flags['encrypted'] && $has_sig && $has_byterange) {
			break;
		}
		$overlap = substr($data, -64);
	}
	fclose($fp);

	if ($has_sig && $has_byterange) {
		$flags['signed'] = true;
	}
	return $flags;
}

function mo_mopt_optimize_pdf($file_path, array $cfg, array $env) {
	if (empty($env['pdf_ok'])) {
		return array('status' => 'err', 'msg' => 'ระบบไม่พร้อม (ต้องเปิด exec และติดตั้ง Ghostscript)', 'saved' => 0);
	}
	if (!is_readable($file_path) || !is_writable($file_path)) {
		return array('status' => 'err', 'msg' => 'ไม่มีสิทธิ์อ่าน/เขียนไฟล์', 'saved' => 0);
	}

	$orig_bytes = (int)@filesize($file_path);
	$min_bytes  = max(0, (int)($cfg['pdf_min_kb'] ?? 300)) * 1024;
	if ($orig_bytes <= 0) {
		return array('status' => 'err', 'msg' => 'ไฟล์ขนาด 0 ไบต์', 'saved' => 0);
	}
	if ($min_bytes > 0 && $orig_bytes < $min_bytes) {
		mo_mopt_mark_processed($file_path);
		return array('status' => 'skip', 'msg' => 'ข้าม (เล็กกว่าเกณฑ์)', 'saved' => 0);
	}

	$flags = mo_mopt_inspect_pdf_flags($file_path);
	if ($flags['encrypted']) {
		return array('status' => 'skip', 'msg' => 'ข้าม (ติดรหัสผ่าน)', 'saved' => 0);
	}
	if (!empty($cfg['pdf_skip_signed']) && $flags['signed']) {
		mo_mopt_mark_processed($file_path);
		return array('status' => 'skip', 'msg' => 'ข้าม (มีลายเซ็นดิจิทัล)', 'saved' => 0);
	}

	$allowed_presets = array('screen', 'ebook', 'printer', 'prepress');
	$preset  = in_array($cfg['pdf_preset'] ?? 'ebook', $allowed_presets, true) ? (string)$cfg['pdf_preset'] : 'ebook';
	$min_pct = max(1, min(50, (int)($cfg['pdf_min_pct'] ?? 5)));
	$timeout = max(15, min(300, (int)($cfg['pdf_timeout'] ?? 60)));

	$tmp_dir = rtrim(sys_get_temp_dir(), '/\\');
	$hash    = sha1($file_path . microtime(true) . random_int(1000, 999999));
	$tmp_in  = $tmp_dir . DIRECTORY_SEPARATOR . 'mopt_in_' . $hash . '.pdf';
	$tmp_out = $tmp_dir . DIRECTORY_SEPARATOR . 'mopt_out_' . $hash . '.pdf';

	// คัดลอกต้นฉบับเข้า /tmp ด้วยชื่อสั้นก่อน (เลี่ยงปัญหา AppArmor และชื่อไฟล์ภาษาไทยยาวเกิน 255 ไบต์)
	if (!@copy($file_path, $tmp_in)) {
		return array('status' => 'err', 'msg' => 'คัดลอกไฟล์ไป /tmp ไม่สำเร็จ', 'saved' => 0);
	}

	try {
		$t_out  = array();
		$t_code = 1;
		@exec('command -v timeout 2>/dev/null', $t_out, $t_code);
		$prefix = ($t_code === 0 && !empty($t_out[0])) ? sprintf('timeout %d ', $timeout) : '';

		$cmd = sprintf(
			'%s%s -sDEVICE=pdfwrite -dCompatibilityLevel=1.4 -dPDFSETTINGS=%s -dNOPAUSE -dQUIET -dBATCH -dSAFER -dDetectDuplicateImages=true -dCompressFonts=true -dSubsetFonts=true -sOutputFile=%s %s 2>&1',
			$prefix,
			escapeshellcmd($env['gs_path']),
			escapeshellarg('/' . $preset),
			escapeshellarg($tmp_out),
			escapeshellarg($tmp_in)
		);

		$output = array();
		$code   = 0;
		@exec($cmd, $output, $code);

		if ($code === 124) {
			return array('status' => 'err', 'msg' => "เกินเวลาประมวลผล ({$timeout}s)", 'saved' => 0);
		}
		if ($code !== 0 || !file_exists($tmp_out)) {
			$detail = !empty($output) ? substr(implode(' ', $output), 0, 140) : "Exit code {$code}";
			return array('status' => 'err', 'msg' => 'Ghostscript ผิดพลาด: ' . $detail, 'saved' => 0);
		}

		$head      = @file_get_contents($tmp_out, false, null, 0, 5);
		$new_bytes = (int)@filesize($tmp_out);
		if ($head !== '%PDF-' || $new_bytes <= 0) {
			return array('status' => 'err', 'msg' => 'ไฟล์ผลลัพธ์ไม่สมบูรณ์', 'saved' => 0);
		}

		$saved = $orig_bytes - $new_bytes;
		$pct   = ($orig_bytes > 0) ? (($saved / $orig_bytes) * 100) : 0;

		if ($saved > 0 && $pct >= $min_pct) {
			if (@copy($tmp_out, $file_path)) {
				mo_mopt_mark_processed($file_path);
				return array(
					'status' => 'ok',
					'msg'    => sprintf('ลดไป %s (%.1f%%)', mo_mopt_format_bytes($saved), $pct),
					'saved'  => $saved,
				);
			}
			return array('status' => 'err', 'msg' => 'เขียนทับไฟล์เดิมไม่สำเร็จ', 'saved' => 0);
		}

		mo_mopt_mark_processed($file_path);
		return array('status' => 'skip', 'msg' => "คงไฟล์เดิม (ลดได้น้อยกว่า {$min_pct}%)", 'saved' => 0);
	} finally {
		if (file_exists($tmp_in)) {
			@unlink($tmp_in);
		}
		if (file_exists($tmp_out)) {
			@unlink($tmp_out);
		}
	}
}
