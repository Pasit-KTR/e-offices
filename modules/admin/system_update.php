<?php
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);
mo_require_admin_pin(2); // ต้องผ่าน Admin PIN ระดับ 2

$mo_root      = dirname(dirname(dirname(__FILE__)));
$mo_cfg_file  = $mo_root . '/includes/updater_config.json';
$mo_bkp_dir   = $mo_root . '/backups/update_backups';
$mo_cur_ver   = is_file($mo_root . '/VERSION') ? trim((string)@file_get_contents($mo_root . '/VERSION')) : '1.0';
$mo_msg       = '';
$mo_err       = '';
$mo_check_res = null;
$mo_tags_list = array();

// รายการไฟล์และโฟลเดอร์ของเซิร์ฟเวอร์จริงที่ห้ามทับเด็ดขาด (ตอนอัปเดต / ดาวน์เกรด / Rollback)
function mo_upd_is_protected($rel) {
	$rel = ltrim(str_replace('\\', '/', (string)$rel), '/');
	$exact = array(
		'.user.ini',
		'includes/config.local.php',
		'includes/admin_pin.in.php',
		'includes/years_config.json',
		'includes/installed.lock',
		'includes/updater_config.json',
		'includes/security_audit.jsonl',
		'includes/security_locks.json',
		'includes/security_config.json',
		'includes/social_login_config.json',
		'includes/telegram_format.json',
		'includes/staff_admins.json',
		'includes/google_calendar_config.json',
		'includes/captcha_status.txt',
		'includes/saraban_status.txt',
		'includes/time_config.json',
		'includes/leave_policy_config.json',
		'includes/custom_fonts.json',
		'includes/tkk1_format_config.json',
		'includes/system_images.json',
	);
	if (in_array($rel, $exact, true)) return true;
	// ป้องกันรูปภาพหลักของระบบที่ผู้ดูแลระบบปรับแต่งไว้แล้วไม่ให้ถูกเขียนทับตอนอัปเดต (หากยังไม่มีไฟล์บนดิสก์จะคัดลอกให้ตามปกติ)
	$sys_imgs = array(
		'images/icon/logohead.png',
		'images/icon/my1.png',
		'images/crut.png',
		'images/krut.png',
		'laysen/Received stamp.png',
		'favicon.ico',
		'favicon-16x16.png',
		'favicon-32x32.png',
		'apple-touch-icon.png',
		'android-chrome-192x192.png',
		'android-chrome-512x512.png',
	);
	if (in_array($rel, $sys_imgs, true) && is_file(dirname(dirname(dirname(__FILE__))) . '/' . $rel)) {
		return true;
	}
	if (preg_match('#^laysen/#i', $rel) && !in_array($rel, array('laysen/Received stamp.png', 'laysen/index.php'), true)) {
		return true;
	}
	if (preg_match('#^(\.git|\.agents|\.graphify[^/]*|audit_log|backups|data[^/]*|graphify-out|images/school_logo|adminicon|usericon|userschicon|รายงานทดสอบระบบ)(/|$)#i', $rel)) {
		return true;
	}
	return false;
}

function mo_upd_load_cfg($file) {
	$def = array('repo' => 'Pasit-KTR/e-offices', 'branch' => 'main', 'token' => '');
	if (is_file($file)) {
		$d = @json_decode((string)@file_get_contents($file), true);
		if (is_array($d)) {
			$def['repo']   = trim((string)($d['repo'] ?? $def['repo']));
			$def['branch'] = trim((string)($d['branch'] ?? $def['branch']));
			$def['token']  = trim((string)($d['token'] ?? ''));
		}
	}
	return $def;
}

function mo_upd_save_cfg($file, $cfg) {
	$json = json_encode($cfg, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
	return @file_put_contents($file, $json, LOCK_EX) !== false;
}

function mo_upd_http_get($url, $token = '', $save_to = null) {
	if (!function_exists('curl_init')) {
		return array('ok' => false, 'error' => 'เซิร์ฟเวอร์ไม่ได้เปิด PHP Extension: cURL');
	}
	$headers = array(
		'User-Agent: E-Offices-Updater/1.1',
		'Accept: application/vnd.github+json',
	);
	if ($token !== '') {
		$headers[] = 'Authorization: Bearer ' . $token;
	}

	// กรณีดาวน์โหลดไฟล์ (เช่น zipball): แยกขั้นตอนรับ 302 Location จาก api.github.com ก่อน
	// แล้วค่อยดาวน์โหลดจาก codeload.github.com โดยไม่ส่ง header Authorization ข้ามโดเมน
	if ($save_to !== null) {
		$ch1 = curl_init($url);
		curl_setopt($ch1, CURLOPT_HTTPHEADER, $headers);
		curl_setopt($ch1, CURLOPT_FOLLOWLOCATION, false);
		curl_setopt($ch1, CURLOPT_HEADER, true);
		curl_setopt($ch1, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch1, CURLOPT_CONNECTTIMEOUT, 15);
		curl_setopt($ch1, CURLOPT_TIMEOUT, 60);
		curl_setopt($ch1, CURLOPT_SSL_VERIFYPEER, true);

		$raw1 = curl_exec($ch1);
		$code1 = (int)curl_getinfo($ch1, CURLINFO_HTTP_CODE);
		$hdr_size = (int)curl_getinfo($ch1, CURLINFO_HEADER_SIZE);
		$cerr1 = curl_error($ch1);
		curl_close($ch1);

		if ($cerr1 !== '') {
			return array('ok' => false, 'code' => $code1, 'error' => 'เชื่อมต่อ GitHub ไม่สำเร็จ: ' . $cerr1);
		}
		$hdr_str = is_string($raw1) ? substr($raw1, 0, $hdr_size) : '';
		$body1   = is_string($raw1) ? substr($raw1, $hdr_size) : '';

		if ($code1 >= 300 && $code1 < 400 && preg_match('/^location:\s*(\S+)/im', $hdr_str, $m)) {
			$dl_url = trim($m[1]);
			$fp = @fopen($save_to, 'wb');
			if (!$fp) {
				return array('ok' => false, 'error' => 'ไม่สามารถสร้างไฟล์ชั่วคราวได้: ' . basename($save_to));
			}
			$ch2 = curl_init($dl_url);
			curl_setopt($ch2, CURLOPT_HTTPHEADER, array('User-Agent: E-Offices-Updater/1.1', 'Accept: */*'));
			curl_setopt($ch2, CURLOPT_FOLLOWLOCATION, true);
			curl_setopt($ch2, CURLOPT_MAXREDIRS, 5);
			curl_setopt($ch2, CURLOPT_CONNECTTIMEOUT, 15);
			curl_setopt($ch2, CURLOPT_TIMEOUT, 120);
			curl_setopt($ch2, CURLOPT_SSL_VERIFYPEER, true);
			curl_setopt($ch2, CURLOPT_FILE, $fp);
			curl_exec($ch2);
			$code2 = (int)curl_getinfo($ch2, CURLINFO_HTTP_CODE);
			$cerr2 = curl_error($ch2);
			curl_close($ch2);
			fclose($fp);

			if ($cerr2 !== '') {
				return array('ok' => false, 'code' => $code2, 'error' => 'ดาวน์โหลดไฟล์อัปเดตไม่สำเร็จ: ' . $cerr2);
			}
			if ($code2 < 200 || $code2 >= 300) {
				return array('ok' => false, 'code' => $code2, 'error' => "ดาวน์โหลด ZIP จาก GitHub ไม่สำเร็จ (HTTP {$code2})");
			}
			return array('ok' => true, 'code' => $code2, 'body' => true);
		}

		if ($code1 >= 200 && $code1 < 300) {
			if (@file_put_contents($save_to, $body1) === false) {
				return array('ok' => false, 'error' => 'ไม่สามารถบันทึกไฟล์ชั่วคราวได้: ' . basename($save_to));
			}
			return array('ok' => true, 'code' => $code1, 'body' => true);
		}

		$gh_msg = '';
		$ej = @json_decode($body1, true);
		if (is_array($ej) && !empty($ej['message'])) {
			$gh_msg = ' — ' . (string)$ej['message'];
		}
		$hint = ($code1 === 401 || $code1 === 403 || $code1 === 404)
			? ' (ตรวจสอบชื่อ Repo และ GitHub Token — หากเป็น Private Repo ต้องใส่ Token ที่มีสิทธิ์ Contents: Read-only)'
			: '';
		return array('ok' => false, 'code' => $code1, 'error' => "GitHub ตอบกลับ HTTP {$code1}{$gh_msg}{$hint}");
	}

	$ch = curl_init($url);
	curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
	curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
	curl_setopt($ch, CURLOPT_MAXREDIRS, 5);
	curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 15);
	curl_setopt($ch, CURLOPT_TIMEOUT, 60);
	curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

	$body = curl_exec($ch);
	$code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
	$cerr = curl_error($ch);
	curl_close($ch);

	if ($cerr !== '') {
		return array('ok' => false, 'code' => $code, 'error' => 'เชื่อมต่อ GitHub ไม่สำเร็จ: ' . $cerr);
	}
	if ($code < 200 || $code >= 300) {
		$gh_msg = '';
		$ej = is_string($body) ? @json_decode($body, true) : null;
		if (is_array($ej) && !empty($ej['message'])) {
			$gh_msg = ' — ' . (string)$ej['message'];
		}
		$hint = ($code === 401 || $code === 403 || $code === 404)
			? ' (ตรวจสอบชื่อ Repo และ GitHub Token — หากเป็น Private Repo ต้องใส่ Token ที่มีสิทธิ์ Contents: Read-only)'
			: '';
		return array('ok' => false, 'code' => $code, 'error' => "GitHub ตอบกลับ HTTP {$code}{$gh_msg}{$hint}");
	}
	return array('ok' => true, 'code' => $code, 'body' => $body);
}

function mo_upd_create_local_backup($root, $bkp_dir, $cur_ver) {
	if (!class_exists('ZipArchive')) {
		return array('ok' => false, 'error' => 'เซิร์ฟเวอร์ไม่ได้เปิด PHP Extension: zip (ZipArchive)');
	}
	if (!is_dir($bkp_dir) && !@mkdir($bkp_dir, 0775, true)) {
		return array('ok' => false, 'error' => 'ไม่สามารถสร้างโฟลเดอร์ backups/update_backups ได้');
	}
	$safe_ver = preg_replace('/[^a-zA-Z0-9._-]/', '_', (string)$cur_ver);
	$zip_name = 'backup_v' . $safe_ver . '_' . date('Ymd_His') . '.zip';
	$zip_path = $bkp_dir . '/' . $zip_name;

	$zip = new ZipArchive();
	if ($zip->open($zip_path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
		return array('ok' => false, 'error' => 'ไม่สามารถสร้างไฟล์สำรองก่อนอัปเดตได้');
	}

	$count = 0;
	$batch = 0;
	$root_norm = rtrim(str_replace('\\', '/', $root), '/');
	try {
		$stack = array(array($root_norm, ''));
		while (!empty($stack)) {
			list($cur_dir, $rel_prefix) = array_pop($stack);
			$entries = @scandir($cur_dir);
			if (!is_array($entries)) continue;
			foreach ($entries as $entry) {
				if ($entry === '.' || $entry === '..') continue;
				$rel = ($rel_prefix === '') ? $entry : ($rel_prefix . '/' . $entry);
				// ตรวจชื่อพาธที่สงวนไว้ก่อนเรียก stat/is_file เพื่อหลีกเลี่ยง open_basedir บน symlink (เช่น data25XX)
				if (mo_upd_is_protected($rel)) continue;
				$full = $cur_dir . '/' . $entry;
				try {
					if (@is_link($full)) continue;
					if (@is_dir($full)) {
						$stack[] = array($full, $rel);
						continue;
					}
					if (!@is_file($full) || !@is_readable($full)) continue;
					$sz = @filesize($full);
					if ($sz === false || $sz > 52428800) continue; // ข้ามไฟล์เดี่ยวที่ใหญ่เกิน 50MB (ไม่ใช่ไฟล์โค้ดระบบ)
				} catch (Throwable $inner_e) {
					continue;
				}
				$zip->addFile($full, $rel);
				$count++;
				$batch++;
				// ปิดและเปิด ZIP ใหม่ทุก 200 ไฟล์ เพื่อป้องกันปัญหา Linux/aaPanel ulimit (Too many open files)
				if ($batch >= 200) {
					if (!$zip->close()) {
						$st = method_exists($zip, 'getStatusString') ? $zip->getStatusString() : '';
						@unlink($zip_path);
						return array('ok' => false, 'error' => 'บันทึกไฟล์สำรองไม่สำเร็จระหว่างบีบอัด (' . $st . ')');
					}
					if ($zip->open($zip_path) !== true) {
						@unlink($zip_path);
						return array('ok' => false, 'error' => 'ไม่สามารถเปิดไฟล์สำรองต่อเนื่องได้');
					}
					$batch = 0;
				}
			}
		}
	} catch (Throwable $e) {
		@$zip->close();
		@unlink($zip_path);
		return array('ok' => false, 'error' => 'เกิดข้อผิดพลาดขณะสแกนไฟล์สำรอง: ' . $e->getMessage());
	}

	if (!$zip->close()) {
		$st = method_exists($zip, 'getStatusString') ? $zip->getStatusString() : '';
		@unlink($zip_path);
		return array('ok' => false, 'error' => 'ไม่สามารถปิดและบันทึกไฟล์สำรอง ZIP ได้ (' . $st . ')');
	}

	// เก็บไฟล์สำรองล่าสุดไม่เกิน 5 ชุด
	$all = glob($bkp_dir . '/backup_*.zip');
	if (is_array($all) && count($all) > 5) {
		rsort($all);
		foreach (array_slice($all, 5) as $old_zip) {
			@unlink($old_zip);
		}
	}
	return array('ok' => true, 'file' => $zip_name, 'count' => $count);
}

function mo_upd_extract_zip_to_root($zip_path, $root, $strip_top_dir = true) {
	if (!class_exists('ZipArchive')) {
		return array('ok' => false, 'error' => 'ไม่พบ ZipArchive extension');
	}
	$zip = new ZipArchive();
	if ($zip->open($zip_path) !== true) {
		return array('ok' => false, 'error' => 'ไฟล์ ZIP เสียหายหรือไม่สามารถเปิดได้ (ตรวจสอบว่า Token ยังไม่หมดอายุ)');
	}
	$copied = 0;
	$unchanged = 0;
	$skipped = 0;
	for ($i = 0; $i < $zip->numFiles; $i++) {
		$entry = $zip->getNameIndex($i);
		if ($entry === false || substr($entry, -1) === '/') continue;
		$rel = str_replace('\\', '/', $entry);
		if ($strip_top_dir) {
			$pos = strpos($rel, '/');
			if ($pos === false) continue;
			$rel = substr($rel, $pos + 1);
		}
		$rel = ltrim($rel, '/');
		if ($rel === '' || strpos($rel, '..') !== false) continue;
		if (mo_upd_is_protected($rel)) {
			$skipped++;
			continue;
		}
		$target = $root . '/' . $rel;
		$data = $zip->getFromIndex($i);
		if ($data === false) {
			$zip->close();
			return array('ok' => false, 'error' => 'อ่านข้อมูลจากไฟล์ ZIP ไม่สำเร็จ: ' . $rel);
		}
		// ข้ามไฟล์ที่เนื้อหาเหมือนเดิมทุกประการ (ลดเวลาอัปเดตและลดปัญหาสิทธิ์บนไฟล์ที่ไม่ได้เปลี่ยน)
		if (is_file($target) && @filesize($target) === strlen($data) && @file_get_contents($target) === $data) {
			$unchanged++;
			continue;
		}
		$dir = dirname($target);
		if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
			$err = error_get_last();
			$detail = !empty($err['message']) ? ' (' . $err['message'] . ')' : '';
			$zip->close();
			return array('ok' => false, 'error' => 'สร้างโฟลเดอร์ไม่สำเร็จ: ' . dirname($rel) . $detail);
		}
		if (@file_put_contents($target, $data) === false) {
			$err = error_get_last();
			$detail = !empty($err['message']) ? ' (' . $err['message'] . ')' : '';
			$zip->close();
			return array('ok' => false, 'error' => 'เขียนไฟล์ไม่สำเร็จ: ' . $rel . $detail . ' — กรุณาตรวจสอบสิทธิ์เจ้าของไฟล์ (chown -R www:www)');
		}
		$copied++;
	}
	$zip->close();
	if (function_exists('opcache_reset')) {
		@opcache_reset();
	}
	return array('ok' => true, 'copied' => $copied, 'unchanged' => $unchanged, 'skipped' => $skipped);
}

$cfg = mo_upd_load_cfg($mo_cfg_file);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mo_upd_action'])) {
	$token_ok = mo_form_token_ok('system_update', isset($_POST['mo_token']) ? $_POST['mo_token'] : '');
	if (!$token_ok) {
		$mo_err = 'แบบฟอร์มหมดอายุหรือส่งซ้ำ กรุณาลองใหม่อีกครั้ง';
	} else {
		$act = (string)$_POST['mo_upd_action'];

		// 1) บันทึกการตั้งค่า GitHub
		if ($act === 'save_cfg') {
			$repo   = trim((string)($_POST['gh_repo'] ?? ''));
			$branch = trim((string)($_POST['gh_branch'] ?? 'main'));
			$token  = trim((string)($_POST['gh_token'] ?? ''));
			if (!preg_match('#^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$#', $repo)) {
				$mo_err = 'รูปแบบชื่อ Repository ไม่ถูกต้อง (ตัวอย่าง: shadowloki/e-offices)';
			} elseif (!preg_match('/^[A-Za-z0-9._\/-]{1,60}$/', $branch)) {
				$mo_err = 'ชื่อ Branch ไม่ถูกต้อง';
			} else {
				if ($token === '' && !empty($cfg['token'])) {
					$token = $cfg['token']; // เว้นว่าง = คง Token เดิม
				}
				if (!empty($_POST['clear_token'])) {
					$token = '';
				}
				$cfg = array('repo' => $repo, 'branch' => $branch, 'token' => $token);
				if (mo_upd_save_cfg($mo_cfg_file, $cfg)) {
					$mo_msg = 'บันทึกการตั้งค่า GitHub เรียบร้อยแล้ว';
				} else {
					$mo_err = 'ไม่สามารถเขียนไฟล์ includes/updater_config.json ได้';
				}
			}
		}

		// 2) ตรวจสอบเวอร์ชันล่าสุด + ดึงรายการ Tags ทั้งหมด (สำหรับอัปเดตและดาวน์เกรด)
		elseif ($act === 'check_update') {
			$repo = $cfg['repo'];
			$br   = $cfg['branch'];
			$tok  = $cfg['token'];

			$r_ver = mo_upd_http_get("https://api.github.com/repos/{$repo}/contents/VERSION?ref=" . rawurlencode($br), $tok);
			if (!$r_ver['ok']) {
				$mo_err = $r_ver['error'];
			} else {
				$vj = @json_decode($r_ver['body'], true);
				$remote_ver = !empty($vj['content']) ? trim((string)base64_decode($vj['content'])) : '?';

				$r_cm = mo_upd_http_get("https://api.github.com/repos/{$repo}/commits/" . rawurlencode($br), $tok);
				$cm_msg = ''; $cm_sha = ''; $cm_date = '';
				if ($r_cm['ok']) {
					$cj = @json_decode($r_cm['body'], true);
					$cm_sha  = substr((string)($cj['sha'] ?? ''), 0, 7);
					$cm_msg  = (string)($cj['commit']['message'] ?? '');
					$cm_date = (string)($cj['commit']['committer']['date'] ?? '');
					if ($cm_date !== '') $cm_date = date('d/m/Y H:i', strtotime($cm_date));
				}

				$r_tags = mo_upd_http_get("https://api.github.com/repos/{$repo}/tags?per_page=50", $tok);
				if ($r_tags['ok']) {
					$tj = @json_decode($r_tags['body'], true);
					if (is_array($tj)) {
						foreach ($tj as $t) {
							if (!empty($t['name'])) {
								$mo_tags_list[] = array(
									'name' => (string)$t['name'],
									'sha'  => substr((string)($t['commit']['sha'] ?? ''), 0, 7),
								);
							}
						}
						usort($mo_tags_list, function ($a, $b) {
							return version_compare(ltrim($b['name'], 'vV'), ltrim($a['name'], 'vV'));
						});
					}
				}

				$mo_check_res = array(
					'remote_ver' => $remote_ver,
					'is_newer'   => version_compare($remote_ver, $mo_cur_ver, '>'),
					'commit_sha' => $cm_sha,
					'commit_msg' => $cm_msg,
					'commit_dt'  => $cm_date,
				);
			}
		}

		// 3) อัปเดต หรือ ดาวน์เกรด จาก GitHub (Branch หรือ Tag)
		elseif ($act === 'apply_ref') {
			@set_time_limit(240);
			$ref_type = trim((string)($_POST['ref_type'] ?? 'branch')); // branch | tag
			$ref_name = trim((string)($_POST['ref_name'] ?? $cfg['branch']));
			if (!preg_match('/^[A-Za-z0-9._\/-]{1,80}$/', $ref_name)) {
				$mo_err = 'ชื่อเวอร์ชัน (Ref/Tag) ไม่ถูกต้อง';
			} else {
				$skip_backup = !empty($_POST['skip_backup']);
				// 3.1 สำรองโค้ดเวอร์ชันปัจจุบันก่อน (เว้นแต่เลือกข้าม)
				$bkp = $skip_backup
					? array('ok' => true, 'file' => '(ข้ามการสำรอง)', 'count' => 0)
					: mo_upd_create_local_backup($mo_root, $mo_bkp_dir, $mo_cur_ver);
				if (!$bkp['ok']) {
					$mo_err = 'ยกเลิกการอัปเดตเพราะสำรองข้อมูลก่อนอัปเดตไม่สำเร็จ: ' . $bkp['error'];
				} else {
					if (!is_dir($mo_bkp_dir)) @mkdir($mo_bkp_dir, 0775, true);
					// 3.2 ดาวน์โหลด ZIP จาก GitHub
					$zip_ref = ($ref_type === 'tag') ? ('refs/tags/' . rawurlencode($ref_name)) : rawurlencode($ref_name);
					$url = "https://api.github.com/repos/{$cfg['repo']}/zipball/{$zip_ref}";
					$tmp_zip = $mo_bkp_dir . '/tmp_download_' . time() . '.zip';
					$dl = mo_upd_http_get($url, $cfg['token'], $tmp_zip);
					if (!$dl['ok']) {
						@unlink($tmp_zip);
						$mo_err = $dl['error'];
					} else {
						// 3.3 แตกไฟล์ทับเฉพาะไฟล์โค้ดที่มีการเปลี่ยนแปลง (ข้ามไฟล์ config/PIN/years/data/laysen ของเซิร์ฟเวอร์)
						$ex = mo_upd_extract_zip_to_root($tmp_zip, $mo_root, true);
						@unlink($tmp_zip);
						if (!$ex['ok']) {
							$mo_err = 'ติดตั้งไฟล์ไม่สำเร็จ: ' . $ex['error'];
						} else {
							$new_ver = is_file($mo_root . '/VERSION') ? trim((string)@file_get_contents($mo_root . '/VERSION')) : $ref_name;
							$verb = ($ref_type === 'tag' && version_compare(ltrim($ref_name, 'vV'), $mo_cur_ver, '<')) ? 'ดาวน์เกรด' : 'อัปเดต';
							if (function_exists('mo_sec_audit_log')) {
								mo_sec_audit_log('system_update', (string)($_SESSION['admin_user'] ?? 'admin'), "{$verb}ระบบจาก v{$mo_cur_ver} -> {$ref_name} (v{$new_ver}) สำเร็จ (อัปเดต {$ex['copied']} ไฟล์, เหมือนเดิม {$ex['unchanged']}, สำรอง: {$bkp['file']})", 'admin');
							}
							$mo_cur_ver = $new_ver;
							$mo_msg = "{$verb}ระบบเป็น {$ref_name} (v{$new_ver}) เรียบร้อยแล้ว! อัปเดต {$ex['copied']} ไฟล์ (เหมือนเดิม {$ex['unchanged']} ไฟล์ · ข้ามไฟล์ตั้งค่า {$ex['skipped']} รายการ · สำรอง: {$bkp['file']})";
						}
					}
				}
			}
		}

		// 4) ย้อนกลับ (Rollback) จากไฟล์สำรองในเครื่อง
		elseif ($act === 'rollback_local') {
			@set_time_limit(240);
			$bfile = basename((string)($_POST['backup_file'] ?? ''));
			$bpath = $mo_bkp_dir . '/' . $bfile;
			if (!preg_match('/^backup_[A-Za-z0-9._-]+\.zip$/', $bfile) || !is_file($bpath)) {
				$mo_err = 'ไม่พบไฟล์สำรองที่เลือก';
			} else {
				$ex = mo_upd_extract_zip_to_root($bpath, $mo_root, false);
				if (!$ex['ok']) {
					$mo_err = 'กู้คืนไฟล์สำรองไม่สำเร็จ: ' . $ex['error'];
				} else {
					$new_ver = is_file($mo_root . '/VERSION') ? trim((string)@file_get_contents($mo_root . '/VERSION')) : '?';
					if (function_exists('mo_sec_audit_log')) {
						mo_sec_audit_log('system_rollback', (string)($_SESSION['admin_user'] ?? 'admin'), "ย้อนกลับระบบจากไฟล์สำรอง {$bfile} -> v{$new_ver} ({$ex['copied']} ไฟล์)", 'admin');
					}
					$mo_cur_ver = $new_ver;
					$mo_msg = "ย้อนกลับ (Rollback) จากไฟล์ {$bfile} เป็นเวอร์ชัน v{$new_ver} เรียบร้อยแล้ว ({$ex['copied']} ไฟล์ · ไม่กระทบไฟล์ตั้งค่าและข้อมูลในฐานข้อมูล)";
				}
			}
		}
	}
}

$mo_token = mo_form_token_new('system_update');
$local_backups = array();
if (is_dir($mo_bkp_dir)) {
	$zips = glob($mo_bkp_dir . '/backup_*.zip');
	if (is_array($zips)) {
		rsort($zips);
		foreach ($zips as $zp) {
			$local_backups[] = array(
				'name' => basename($zp),
				'size' => round(filesize($zp) / 1048576, 2),
				'time' => date('d/m/Y H:i:s', filemtime($zp)),
			);
		}
	}
}
?>
<div class="container-xl py-3 px-2 px-md-3" style="max-width:960px;">
<?php
mo_ui_page_header(
	'อัปเดต / ดาวน์เกรดระบบ (GitHub 1-Click)',
	'เวอร์ชันปัจจุบัน: v' . $mo_cur_ver . ' · รองรับทั้งอัปเดตเวอร์ชันใหม่, ดาวน์เกรดตาม Tag และย้อนกลับจากไฟล์สำรองอัตโนมัติ',
	array(
		array('label' => '← กลับหน้าจัดการระบบ', 'href' => 'index.php?name=admin&file=main', 'class' => 'btn-outline-secondary'),
	)
);
mo_ui_alert($mo_msg, 'success');
mo_ui_alert($mo_err, 'danger');
?>

<!-- Card 1: ตรวจสอบอัปเดต & เวอร์ชันล่าสุด -->
<div class="card shadow-sm mb-4">
	<div class="card-header bg-primary bg-opacity-10 fw-bold d-flex flex-wrap justify-content-between align-items-center gap-2">
		<span>🔄 สถานะเวอร์ชันและตรวจสอบอัปเดตจาก GitHub</span>
		<span class="badge bg-primary fs-6">เวอร์ชันปัจจุบัน: v<?=mo_e($mo_cur_ver);?></span>
	</div>
	<div class="card-body">
		<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
			<div class="small text-muted">
				Repository: <code><?=mo_e($cfg['repo']);?></code> · Branch: <code><?=mo_e($cfg['branch']);?></code>
				· Token: <?=$cfg['token'] !== '' ? '<span class="badge bg-success">ตั้งค่าแล้ว</span>' : '<span class="badge bg-warning text-dark">ยังไม่ได้ใส่ (จำเป็นสำหรับ Private Repo)</span>';?>
			</div>
			<form method="post" action="index.php?name=admin&amp;file=system_update" class="m-0">
				<input type="hidden" name="mo_token" value="<?=mo_e($mo_token);?>">
				<input type="hidden" name="mo_upd_action" value="check_update">
				<button type="submit" class="btn btn-primary fw-semibold">🔍 ตรวจสอบเวอร์ชันล่าสุด &amp; รายการ Tag</button>
			</form>
		</div>

		<?php if ($mo_check_res !== null) { ?>
			<div class="alert <?=$mo_check_res['is_newer'] ? 'alert-info' : 'alert-success';?> mb-3">
				<div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
					<div>
						<strong><?=$mo_check_res['is_newer'] ? '🆕 พบเวอร์ชันใหม่บน GitHub!' : '✅ ระบบเป็นเวอร์ชันล่าสุดแล้ว';?></strong>
						<div>
							เวอร์ชันบน GitHub (<code><?=mo_e($cfg['branch']);?></code>): <strong>v<?=mo_e($mo_check_res['remote_ver']);?></strong>
							<?php if ($mo_check_res['commit_sha'] !== '') { ?>
								· Commit <code><?=mo_e($mo_check_res['commit_sha']);?></code> (<?=mo_e($mo_check_res['commit_dt']);?>)
							<?php } ?>
						</div>
						<?php if ($mo_check_res['commit_msg'] !== '') { ?>
							<div class="small text-muted mt-1">รายละเอียดล่าสุด: <?=mo_e($mo_check_res['commit_msg']);?></div>
						<?php } ?>
					</div>
					<form method="post" action="index.php?name=admin&amp;file=system_update" class="m-0 d-flex flex-column align-items-end gap-1">
						<input type="hidden" name="mo_token" value="<?=mo_e($mo_token);?>">
						<input type="hidden" name="mo_upd_action" value="apply_ref">
						<input type="hidden" name="ref_type" value="branch">
						<input type="hidden" name="ref_name" value="<?=mo_e($cfg['branch']);?>">
						<button type="submit" class="btn btn-success fw-bold" onclick="return confirm('ยืนยันอัปเดตระบบจาก GitHub (<?=mo_e($cfg['branch']);?> → v<?=mo_e($mo_check_res['remote_ver']);?>)?\n\nระบบจะอัปเดตเฉพาะไฟล์โค้ดที่เปลี่ยนแปลง และไม่แตะต้องไฟล์ตั้งค่า/ฐานข้อมูล/data25XX/laysen');">
							🚀 อัปเดตเป็น v<?=mo_e($mo_check_res['remote_ver']);?> ทันที
						</button>
						<label class="small text-muted user-select-none" style="cursor:pointer;">
							<input type="checkbox" name="skip_backup" value="1" class="form-check-input me-1"> ข้ามการสำรอง ZIP ก่อนอัปเดต (เร็วขึ้น / ลด timeout)
						</label>
					</form>
				</div>
			</div>

			<?php if (!empty($mo_tags_list)) { ?>
			<div class="border rounded p-3 bg-light">
				<div class="fw-bold small mb-2">🏷️ เลือกอัปเดต / ดาวน์เกรดตามเวอร์ชัน (GitHub Tags — <?=count($mo_tags_list);?> เวอร์ชัน)</div>
				<div class="table-responsive">
					<table class="table table-sm table-hover align-middle mb-0 bg-white">
						<thead><tr><th>Tag / เวอร์ชัน</th><th>Commit</th><th class="text-end">ดำเนินการ</th></tr></thead>
						<tbody>
						<?php foreach ($mo_tags_list as $tg) {
							$is_same = (ltrim($tg['name'], 'vV') === ltrim($mo_cur_ver, 'vV'));
							$is_down = version_compare(ltrim($tg['name'], 'vV'), ltrim($mo_cur_ver, 'vV'), '<');
						?>
							<tr>
								<td class="fw-bold font-monospace">
									<?=mo_e($tg['name']);?>
									<?php if ($is_same) echo ' <span class="badge bg-success">เวอร์ชันปัจจุบัน</span>'; ?>
								</td>
								<td class="font-monospace small text-muted"><?=mo_e($tg['sha']);?></td>
								<td class="text-end">
									<form method="post" action="index.php?name=admin&amp;file=system_update" class="m-0 d-inline">
										<input type="hidden" name="mo_token" value="<?=mo_e($mo_token);?>">
										<input type="hidden" name="mo_upd_action" value="apply_ref">
										<input type="hidden" name="ref_type" value="tag">
										<input type="hidden" name="ref_name" value="<?=mo_e($tg['name']);?>">
										<button type="submit" class="btn btn-sm <?=$is_down ? 'btn-outline-warning' : 'btn-outline-primary';?>" onclick="return confirm('ยืนยัน<?=$is_down ? 'ดาวน์เกรด' : 'ติดตั้ง';?>ระบบเป็นเวอร์ชัน <?=mo_e($tg['name']);?>?\n\nระบบจะสำรองโค้ดปัจจุบันไว้ให้ก่อนอัตโนมัติ');">
											<?=$is_down ? '⏬ ดาวน์เกรดเป็น ' : '🔄 สลับเป็น ';?><?=mo_e($tg['name']);?>
										</button>
									</form>
								</td>
							</tr>
						<?php } ?>
						</tbody>
					</table>
				</div>
			</div>
			<?php } ?>
		<?php } ?>
	</div>
</div>

<!-- Card 2: ย้อนกลับด่วนจากไฟล์สำรองในเครื่อง (Local Rollback) -->
<div class="card shadow-sm mb-4">
	<div class="card-header bg-warning bg-opacity-10 fw-bold">
		⏪ ย้อนกลับด่วน (Local Rollback — สำรองอัตโนมัติก่อนอัปเดตทุกครั้ง เก็บ 5 ชุดล่าสุด)
	</div>
	<div class="card-body">
		<?php if (empty($local_backups)) { ?>
			<div class="small text-muted">ยังไม่มีไฟล์สำรองจากการอัปเดต (ระบบจะสร้างให้อัตโนมัติทุกครั้งก่อนอัปเดตหรือดาวน์เกรด)</div>
		<?php } else { ?>
			<div class="table-responsive">
				<table class="table table-sm table-hover align-middle mb-0">
					<thead><tr><th>ไฟล์สำรอง</th><th>วันที่สำรอง</th><th>ขนาด</th><th class="text-end">กู้คืน</th></tr></thead>
					<tbody>
					<?php foreach ($local_backups as $bk) { ?>
						<tr>
							<td class="font-monospace small fw-semibold"><?=mo_e($bk['name']);?></td>
							<td class="small"><?=mo_e($bk['time']);?></td>
							<td class="small"><?=mo_e($bk['size']);?> MB</td>
							<td class="text-end">
								<form method="post" action="index.php?name=admin&amp;file=system_update" class="m-0 d-inline">
									<input type="hidden" name="mo_token" value="<?=mo_e($mo_token);?>">
									<input type="hidden" name="mo_upd_action" value="rollback_local">
									<input type="hidden" name="backup_file" value="<?=mo_e($bk['name']);?>">
									<button type="submit" class="btn btn-warning btn-sm fw-semibold" onclick="return confirm('ยืนยันย้อนกลับ (Rollback) ไปใช้โค้ดจากไฟล์ <?=mo_e($bk['name']);?>?');">
										⏪ กู้คืนเวอร์ชันนี้
									</button>
								</form>
							</td>
						</tr>
					<?php } ?>
					</tbody>
				</table>
			</div>
		<?php } ?>
	</div>
</div>

<!-- Card 3: ตั้งค่า GitHub Repository & Token -->
<div class="card shadow-sm">
	<div class="card-header fw-bold">⚙️ ตั้งค่าการเชื่อมต่อ GitHub</div>
	<div class="card-body">
		<form method="post" action="index.php?name=admin&amp;file=system_update" autocomplete="off">
			<input type="hidden" name="mo_token" value="<?=mo_e($mo_token);?>">
			<input type="hidden" name="mo_upd_action" value="save_cfg">
			<div class="row g-3">
				<div class="col-12 col-md-5">
					<label class="form-label fw-semibold small">GitHub Repository (owner/repo)</label>
					<input type="text" name="gh_repo" value="<?=mo_e($cfg['repo']);?>" class="form-control font-monospace" required>
				</div>
				<div class="col-12 col-md-3">
					<label class="form-label fw-semibold small">Branch หลัก</label>
					<input type="text" name="gh_branch" value="<?=mo_e($cfg['branch']);?>" class="form-control font-monospace" required>
				</div>
				<div class="col-12 col-md-4">
					<label class="form-label fw-semibold small">GitHub Personal Access Token (Fine-grained)</label>
					<input type="password" name="gh_token" value="" class="form-control font-monospace" autocomplete="new-password" placeholder="<?=$cfg['token'] !== '' ? 'บันทึกไว้แล้ว (เว้นว่าง = ใช้ค่าเดิม)' : 'ghp_... หรือ github_pat_...';?>">
				</div>
				<div class="col-12">
					<div class="small text-muted mb-2">
						วิธีสร้าง Token สำหรับ Private Repo: เข้า GitHub → <strong>Settings → Developer settings → Personal access tokens → Fine-grained tokens</strong> → เลือกเฉพาะ Repo <code><?=mo_e($cfg['repo']);?></code> → ให้สิทธิ์ <strong>Contents: Read-only</strong> เท่านั้น
					</div>
					<button type="submit" class="btn btn-outline-primary fw-semibold">💾 บันทึกการตั้งค่า</button>
				</div>
			</div>
		</form>
	</div>
</div>
</div>
