<?php
require_once __DIR__ . '/../../includes/media_optimizer.in.php';

// ================= AJAX JSON Mode (เรียกผ่าน index.php?name=admin&file=media_optimizer&mo_ajax=1) =================
if (!empty($GLOBALS['MO_MEDIA_OPT_AJAX'])) {
	@ob_start();
	header('Content-Type: application/json; charset=UTF-8');
	header('X-Content-Type-Options: nosniff');
	header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

	$respond = function ($ok, $data, $http_code = 200) {
		while (ob_get_level() > 0) {
			@ob_end_clean();
		}
		http_response_code(intval($http_code));
		echo json_encode(array('ok' => (bool)$ok, 'data' => $data), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		exit();
	};

	if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
		$respond(false, 'Method Not Allowed', 405);
	}

	$auth = mo_mopt_check_admin_ajax();
	if (empty($auth['ok'])) {
		$respond(false, $auth['error'], intval($auth['code'] ?? 403));
	}
	$actor = (string)$auth['actor'];

	// ตรวจ CSRF ซ้ำอีกชั้น (global guard ใน mainfile.php ตรวจ Same-Origin และ token ให้แล้ว)
	$req_csrf = (string)($_POST['mo_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
	if (!function_exists('mo_csrf_ok') || !mo_csrf_ok($req_csrf)) {
		$respond(false, 'โทเคนความปลอดภัย (CSRF) ไม่ถูกต้องหรือหมดอายุ กรุณารีเฟรชหน้าเว็บ', 403);
	}

	$action = (string)($_POST['api_action'] ?? '');

	// ปลด lock ไฟล์ Session ทันทีเพื่อให้แอดมินเปิดแท็บอื่นได้ระหว่างบีบอัด
	@session_write_close();

	// 1. สแกนโฟลเดอร์และสร้างไฟล์คิว
	if ($action === 'scan') {
		@set_time_limit(120);
		mo_mopt_cleanup_stale_queues();

		$prev_job_id = preg_replace('/[^a-f0-9]/', '', (string)($_POST['prev_job_id'] ?? ''));
		if (is_string($prev_job_id) && $prev_job_id !== '') {
			$prev_queue = mo_mopt_queue_path($prev_job_id);
			if (file_exists($prev_queue)) {
				@unlink($prev_queue);
			}
		}

		$dir_check = mo_mopt_validate_dir(
			(string)($_POST['base_key'] ?? ''),
			(string)($_POST['sub_dir'] ?? '')
		);
		if (empty($dir_check['ok'])) {
			$respond(false, $dir_check['error']);
		}

		$do_img         = !empty($_POST['do_img']);
		$do_pdf         = !empty($_POST['do_pdf']);
		$skip_processed = !empty($_POST['skip_processed']);

		if (!$do_img && !$do_pdf) {
			$respond(false, 'กรุณาเลือกประเภทไฟล์อย่างน้อย 1 อย่าง (รูปภาพ หรือ PDF)');
		}

		$exts = array();
		if ($do_img) {
			$exts = array_merge($exts, array('jpg', 'jpeg', 'png'));
		}
		if ($do_pdf) {
			$exts[] = 'pdf';
		}

		$processed_map = $skip_processed ? mo_mopt_load_processed_map() : array();
		$job_id        = bin2hex(random_bytes(8));
		$queue_file    = mo_mopt_queue_path($job_id);
		$excluded_segs = mo_mopt_excluded_segments();

		$fp = @fopen($queue_file, 'wb');
		if (!$fp) {
			$respond(false, 'ไม่สามารถสร้างไฟล์คิวใน /tmp ได้');
		}

		$count_img  = 0;
		$count_pdf  = 0;
		$count_skip = 0;
		$base_real  = $dir_check['base_path'];

		try {
			$it = new RecursiveIteratorIterator(
				new RecursiveDirectoryIterator($dir_check['path'], FilesystemIterator::SKIP_DOTS),
				RecursiveIteratorIterator::SELF_FIRST,
				RecursiveIteratorIterator::CATCH_GET_CHILD
			);

			foreach ($it as $fileInfo) {
				if ($fileInfo->isLink() || !$fileInfo->isFile()) {
					continue;
				}
				$ext = strtolower($fileInfo->getExtension());
				if (!in_array($ext, $exts, true)) {
					continue;
				}

				$path = $fileInfo->getPathname();
				$real_file = @realpath($path);
				if ($real_file === false || !mo_mopt_is_within_dir($real_file, $base_real)) {
					continue;
				}
				$base_norm = mo_mopt_normalize_path($base_real);
				$rel_norm  = '/' . ltrim(substr(mo_mopt_normalize_path($real_file), strlen($base_norm)), '/');

				$skip_seg = false;
				foreach ($excluded_segs as $seg) {
					if (strpos($rel_norm, $seg) !== false) {
						$skip_seg = true;
						break;
					}
				}
				if ($skip_seg) {
					continue;
				}

				if ($skip_processed && isset($processed_map[mo_mopt_file_hash($real_file)])) {
					$count_skip++;
					continue;
				}

				fwrite($fp, base64_encode($real_file) . "\n");
				if ($ext === 'pdf') {
					$count_pdf++;
				} else {
					$count_img++;
				}
			}
		} catch (\Throwable $e) {
			fclose($fp);
			@unlink($queue_file);
			$respond(false, 'สแกนโฟลเดอร์ไม่สำเร็จ: ' . $e->getMessage());
		}
		fclose($fp);

		$total = $count_img + $count_pdf;
		if ($total === 0) {
			@unlink($queue_file);
		}

		if (function_exists('mo_sec_audit_log')) {
			$sub_txt = trim((string)($_POST['sub_dir'] ?? ''));
			$target_lbl = (string)$dir_check['base_key'] . ($sub_txt !== '' ? '/' . $sub_txt : '');
			mo_sec_audit_log('media_optimizer_scan', $actor, "สแกน {$target_lbl} พบ {$total} ไฟล์ (img={$count_img}, pdf={$count_pdf}, skip={$count_skip})", 'admin');
		}

		$respond(true, array(
			'job_id'       => $job_id,
			'target_dir'   => $dir_check['path'],
			'total'        => $total,
			'images'       => $count_img,
			'pdfs'         => $count_pdf,
			'already_done' => $count_skip,
		));
	}

	// 2. ประมวลผลทีละไฟล์ตามลำดับ index
	if ($action === 'step') {
		@set_time_limit(180);
		@ini_set('memory_limit', '512M');

		$job_id = preg_replace('/[^a-f0-9]/', '', (string)($_POST['job_id'] ?? ''));
		if (!is_string($job_id) || $job_id === '') {
			$respond(false, 'ไม่พบรหัสคิวงาน กรุณากดสแกนใหม่');
		}

		$index      = max(0, intval($_POST['index'] ?? 0));
		$queue_file = mo_mopt_queue_path($job_id);
		if (!file_exists($queue_file)) {
			$respond(false, 'ไม่พบคิวงาน (อาจหมดอายุหรือจบงานแล้ว) กรุณากดสแกนใหม่');
		}

		$fo = new SplFileObject($queue_file, 'r');
		$fo->seek($index);
		if ($fo->eof()) {
			unset($fo);
			@unlink($queue_file);
			$respond(true, array('done' => true));
		}

		$b64 = trim((string)$fo->current());
		unset($fo);
		if ($b64 === '') {
			@unlink($queue_file);
			$respond(true, array('done' => true));
		}

		$file_path = base64_decode($b64, true);
		if ($file_path === false || $file_path === '') {
			$respond(true, array(
				'done'   => false,
				'status' => 'err',
				'saved'  => 0,
				'log'    => '[ERR] พาธไฟล์ในคิวไม่ถูกต้อง',
			));
		}

		$file_check = mo_mopt_validate_file_in_allowed($file_path);
		if (empty($file_check['ok'])) {
			$respond(true, array(
				'done'   => false,
				'status' => 'err',
				'saved'  => 0,
				'log'    => '[ERR] ' . $file_check['error'] . ': ' . basename($file_path),
			));
		}

		$real_file = $file_check['path'];
		$base_path = mo_mopt_normalize_path($file_check['base_path']);
		$rel       = ltrim(str_replace($base_path, '', str_replace('\\', '/', $real_file)), '/');

		$cfg = array(
			'max_dimension'      => intval($_POST['max_dimension'] ?? 1920),
			'quality'            => intval($_POST['quality'] ?? 82),
			'strip_exif'         => !empty($_POST['strip_exif']),
			'create_webp'        => !empty($_POST['create_webp']),
			'skip_existing_webp' => !empty($_POST['skip_existing_webp']),
			'pdf_preset'         => (string)($_POST['pdf_preset'] ?? 'ebook'),
			'pdf_min_kb'         => intval($_POST['pdf_min_kb'] ?? 300),
			'pdf_min_pct'        => intval($_POST['pdf_min_pct'] ?? 5),
			'pdf_skip_signed'    => !empty($_POST['pdf_skip_signed']),
			'pdf_timeout'        => intval($_POST['pdf_timeout'] ?? 60),
		);

		$env = mo_mopt_check_env();
		$ext = strtolower(pathinfo($real_file, PATHINFO_EXTENSION));

		if ($ext === 'pdf') {
			$res = mo_mopt_optimize_pdf($real_file, $cfg, $env);
		} else {
			$res = mo_mopt_optimize_image($real_file, $cfg, $env);
		}

		$tag = strtoupper((string)$res['status']);
		$respond(true, array(
			'done'   => false,
			'status' => $res['status'],
			'saved'  => intval($res['saved']),
			'log'    => sprintf('[%s] %s — %s', $tag, $rel, $res['msg']),
		));
	}

	// 3. ล้างประวัติไฟล์ที่เคยทำแล้วทั้งหมด
	if ($action === 'clear_history') {
		$state_file = mo_mopt_state_file();
		if (file_exists($state_file)) {
			@unlink($state_file);
		}
		if (function_exists('mo_sec_audit_log')) {
			mo_sec_audit_log('media_optimizer_clear_history', $actor, 'ล้างประวัติไฟล์ที่เคยบีบอัด', 'admin');
		}
		$respond(true, 'ล้างประวัติไฟล์ที่เคยบีบอัดเรียบร้อยแล้ว');
	}

	$respond(false, 'ไม่รู้จักคำสั่ง', 400);
}

// ================= HTML Admin View Mode =================
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);
mo_require_admin_pin(2);

$mo_env          = mo_mopt_check_env();
$mo_allowed_dirs = mo_mopt_allowed_dirs();
$mo_csrf         = function_exists('mo_csrf_token') ? mo_csrf_token() : '';
$mo_json_flags   = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
?>
<style>
.mo-mopt-log {
	background: #161b22;
	color: #c9d1d9;
	font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
	font-size: 12px;
	height: 270px;
	overflow-y: auto;
	padding: 12px;
	border-radius: 0.5rem;
	white-space: pre-wrap;
	line-height: 1.5;
}
.mo-mopt-stat {
	border-radius: 0.5rem;
	padding: 10px 12px;
	background: #f8fafc;
	border: 1px solid #e2e8f0;
}
.mo-mopt-stat .label { font-size: 12px; color: #475569; }
.mo-mopt-stat .val { font-size: 20px; font-weight: 700; line-height: 1.2; margin-top: 2px; }
</style>

<div class="container-lg py-3 px-2 px-md-3" style="max-width:1020px;">
<?php
mo_ui_page_header(
	'บีบอัดไฟล์รูปภาพและ PDF',
	'ลดขนาดไฟล์รูปภาพ (JPG / PNG), สร้าง WebP เสริม และบีบอัดไฟล์ PDF ในโฟลเดอร์ข้อมูลรายปีและโฟลเดอร์สื่อของระบบ',
	array(
		array('label' => '← กลับหน้าจัดการระบบ', 'href' => 'index.php?name=admin&file=main', 'class' => 'btn-outline-secondary'),
	)
);
?>

	<div class="alert alert-warning py-2 px-3 small mb-3">
		<strong>คำเตือน:</strong> ระบบจะเขียนทับไฟล์ต้นฉบับทันทีเมื่อบีบอัดแล้วขนาดเล็กลง (ไฟล์ลายเซ็นใน <code>laysen/</code> และไฟล์สำรองใน <code>backups/</code> ถูกยกเว้นไว้แล้ว)
		แนะนำให้สำรองข้อมูลหรือทดสอบกับโฟลเดอร์ย่อยก่อนรันทั้งปี
	</div>

	<div class="card border-0 shadow-sm mb-3">
		<div class="card-body p-3">
			<div class="d-flex flex-wrap gap-2 mb-3">
				<span class="badge rounded-pill <?php echo $mo_env['imagick'] ? 'text-bg-success' : ($mo_env['gd'] ? 'text-bg-warning' : 'text-bg-danger'); ?>">
					รูปภาพ: <?php echo $mo_env['imagick'] ? 'PHP Imagick' : ($mo_env['gd'] ? 'PHP GD' : 'ไม่พร้อมใช้งาน'); ?>
				</span>
				<span class="badge rounded-pill <?php echo $mo_env['webp'] ? 'text-bg-success' : 'text-bg-danger'; ?>">
					WebP: <?php echo $mo_env['webp'] ? 'พร้อมใช้งาน' : 'ไม่รองรับ'; ?>
				</span>
				<span class="badge rounded-pill <?php echo $mo_env['pdf_ok'] ? 'text-bg-success' : 'text-bg-warning'; ?>">
					PDF (Ghostscript): <?php echo $mo_env['pdf_ok'] ? 'พร้อมใช้งาน (v' . mo_e($mo_env['gs_ver']) . ')' : 'ไม่พร้อม (ต้องเปิด exec + ติดตั้ง gs)'; ?>
				</span>
			</div>

			<?php if (empty($mo_allowed_dirs)): ?>
				<div class="alert alert-danger py-2 px-3 small mb-3">
					ไม่พบโฟลเดอร์ข้อมูลหรือรูปภาพที่สามารถสแกนได้ กรุณาตรวจสอบสิทธิ์โฟลเดอร์และการตั้งค่าปี พ.ศ. ในหน้าจัดการปี พ.ศ.
				</div>
			<?php endif; ?>

			<label for="mopt_base_key" class="form-label fw-semibold small mb-1">
				เลือกโฟลเดอร์ที่ต้องการบีบอัด (จำกัดเฉพาะโฟลเดอร์ข้อมูลรายปีและโฟลเดอร์สื่อที่อนุญาต)
			</label>
			<div class="row g-2 mb-3">
				<div class="col-12 col-md-6">
					<select id="mopt_base_key" class="form-select form-select-sm" <?php echo empty($mo_allowed_dirs) ? 'disabled' : ''; ?>>
						<?php foreach ($mo_allowed_dirs as $key => $info): ?>
							<option value="<?=mo_e($key);?>">
								<?=mo_e($info['label'] . ' — ' . $info['path']);?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="col-12 col-md-4">
					<input type="text" id="mopt_sub_dir" class="form-control form-control-sm font-monospace" placeholder="โฟลเดอร์ย่อย (ไม่บังคับ เช่น tkk2)" <?php echo empty($mo_allowed_dirs) ? 'disabled' : ''; ?>>
				</div>
				<div class="col-12 col-md-2 d-grid">
					<button type="button" id="mopt-btn-scan" class="btn btn-primary btn-sm fw-semibold" <?php echo empty($mo_allowed_dirs) ? 'disabled' : ''; ?>>สแกนโฟลเดอร์</button>
				</div>
			</div>

			<div class="d-flex flex-wrap gap-3 mb-3 small">
				<label class="form-check-label d-inline-flex align-items-center gap-1">
					<input type="checkbox" class="form-check-input mt-0" id="mopt_do_img" <?php echo $mo_env['img_ok'] ? 'checked' : 'disabled'; ?>>
					<span>บีบอัดรูปภาพ (JPG / PNG)</span>
				</label>
				<label class="form-check-label d-inline-flex align-items-center gap-1">
					<input type="checkbox" class="form-check-input mt-0" id="mopt_do_pdf" <?php echo $mo_env['pdf_ok'] ? 'checked' : 'disabled'; ?>>
					<span>บีบอัด PDF (Ghostscript)</span>
				</label>
				<label class="form-check-label d-inline-flex align-items-center gap-1">
					<input type="checkbox" class="form-check-input mt-0" id="mopt_skip_processed" checked>
					<span>ข้ามไฟล์ที่เคยบีบอัดไปแล้ว</span>
				</label>
			</div>

			<div class="row row-cols-2 row-cols-sm-3 row-cols-md-5 g-2 mb-3">
				<div class="col">
					<div class="mo-mopt-stat">
						<div class="label">พบในคิวรอบนี้</div>
						<div class="val text-dark" id="mopt-st-total">0</div>
					</div>
				</div>
				<div class="col">
					<div class="mo-mopt-stat" style="background:#edfaef;border-color:#bbf7d0;">
						<div class="label text-success">สำเร็จ</div>
						<div class="val text-success" id="mopt-st-ok">0</div>
					</div>
				</div>
				<div class="col">
					<div class="mo-mopt-stat" style="background:#fefce8;border-color:#fde68a;">
						<div class="label text-warning-emphasis">ข้าม</div>
						<div class="val text-warning-emphasis" id="mopt-st-skip">0</div>
					</div>
				</div>
				<div class="col">
					<div class="mo-mopt-stat" style="background:#fef2f2;border-color:#fecaca;">
						<div class="label text-danger">ผิดพลาด</div>
						<div class="val text-danger" id="mopt-st-err">0</div>
					</div>
				</div>
				<div class="col">
					<div class="mo-mopt-stat" style="background:#eff6ff;border-color:#bfdbfe;">
						<div class="label text-primary">ลดขนาดได้รวม</div>
						<div class="val text-primary" id="mopt-st-saved">0 B</div>
					</div>
				</div>
			</div>

			<div class="progress mb-3" style="height:18px;" role="progressbar" aria-label="ความคืบหน้าการบีบอัด">
				<div class="progress-bar progress-bar-striped" id="mopt-progress-bar" style="width:0%;">0%</div>
			</div>

			<div class="d-flex flex-wrap gap-2 mb-3">
				<button type="button" id="mopt-btn-start" class="btn btn-success btn-sm fw-semibold px-3" disabled>เริ่มบีบอัด</button>
				<button type="button" id="mopt-btn-stop" class="btn btn-outline-secondary btn-sm fw-semibold px-3" disabled>หยุดชั่วคราว</button>
				<button type="button" id="mopt-btn-clear-hist" class="btn btn-outline-danger btn-sm fw-semibold ms-sm-auto">ล้างประวัติไฟล์ที่เคยทำแล้ว</button>
			</div>

			<div class="mo-mopt-log" id="mopt-log-box">เลือกโฟลเดอร์แล้วกด "สแกนโฟลเดอร์" เพื่อเริ่มต้น...</div>
		</div>
	</div>

	<div class="card border-0 shadow-sm">
		<div class="card-header bg-white border-bottom py-2 px-3 fw-bold text-dark">ตั้งค่าการบีบอัด</div>
		<div class="card-body p-3">
			<div class="row g-3">
				<div class="col-12 col-md-6">
					<div class="border rounded p-3 bg-light h-100 small">
						<div class="fw-bold mb-2">ตั้งค่ารูปภาพ (JPG / PNG)</div>
						<div class="d-flex flex-wrap align-items-center gap-2 mb-2">
							<label for="mopt_max_dimension" class="mb-0">ขนาดกว้าง/สูงสูงสุด (px):</label>
							<input type="number" id="mopt_max_dimension" class="form-control form-control-sm" value="1920" min="0" step="10" style="width:92px;">
							<span class="text-muted">(0 = ไม่ย่อ)</span>
						</div>
						<div class="d-flex flex-wrap align-items-center gap-2 mb-2">
							<label for="mopt_quality" class="mb-0">คุณภาพ (Quality 40–100):</label>
							<input type="number" id="mopt_quality" class="form-control form-control-sm" value="82" min="40" max="100" style="width:76px;">
						</div>
						<div class="form-check mb-1">
							<input type="checkbox" class="form-check-input" id="mopt_strip_exif" checked>
							<label class="form-check-label" for="mopt_strip_exif">ลบ EXIF (คง ICC Color Profile ไว้)</label>
						</div>
						<div class="form-check mb-1">
							<input type="checkbox" class="form-check-input" id="mopt_create_webp" <?php echo $mo_env['webp'] ? '' : 'disabled'; ?>>
							<label class="form-check-label" for="mopt_create_webp">สร้างไฟล์ <code>.webp</code> คู่ขนาน (ติ๊กเฉพาะเว็บที่ตั้งกฎเสิร์ฟ WebP ไว้)</label>
						</div>
						<div class="form-check">
							<input type="checkbox" class="form-check-input" id="mopt_skip_existing_webp" checked>
							<label class="form-check-label" for="mopt_skip_existing_webp">ข้ามการสร้าง WebP หากมีไฟล์เดิมอยู่แล้ว</label>
						</div>
					</div>
				</div>

				<div class="col-12 col-md-6">
					<div class="border rounded p-3 bg-light h-100 small">
						<div class="fw-bold mb-2">ตั้งค่า PDF (Ghostscript)</div>
						<div class="d-flex flex-wrap align-items-center gap-2 mb-2">
							<label for="mopt_pdf_preset" class="mb-0">ระดับความละเอียด:</label>
							<select id="mopt_pdf_preset" class="form-select form-select-sm" style="width:auto;">
								<option value="screen">screen (72 dpi — เล็กสุด)</option>
								<option value="ebook" selected>ebook (150 dpi — แนะนำ)</option>
								<option value="printer">printer (300 dpi — ชัดพิมพ์)</option>
								<option value="prepress">prepress (300 dpi — คงสี)</option>
							</select>
						</div>
						<div class="d-flex flex-wrap align-items-center gap-2 mb-2">
							<label for="mopt_pdf_min_kb" class="mb-0">ข้ามไฟล์เล็กกว่า (KB):</label>
							<input type="number" id="mopt_pdf_min_kb" class="form-control form-control-sm" value="300" min="0" step="50" style="width:86px;">
						</div>
						<div class="d-flex flex-wrap align-items-center gap-2 mb-2">
							<label for="mopt_pdf_min_pct" class="mb-0">เขียนทับเมื่อลดได้อย่างน้อย (%):</label>
							<input type="number" id="mopt_pdf_min_pct" class="form-control form-control-sm" value="5" min="1" max="50" style="width:72px;">
						</div>
						<div class="d-flex flex-wrap align-items-center gap-2 mb-2">
							<label for="mopt_pdf_timeout" class="mb-0">Timeout ต่อไฟล์ (วินาที):</label>
							<input type="number" id="mopt_pdf_timeout" class="form-control form-control-sm" value="60" min="15" max="300" style="width:76px;">
						</div>
						<div class="form-check">
							<input type="checkbox" class="form-check-input" id="mopt_pdf_skip_signed" checked>
							<label class="form-check-label" for="mopt_pdf_skip_signed">ข้ามไฟล์ที่มีลายเซ็นอิเล็กทรอนิกส์</label>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>

<script>
(function() {
	const csrf   = <?php echo json_encode($mo_csrf, $mo_json_flags); ?>;
	const apiUrl = 'index.php?name=admin&file=media_optimizer&mo_ajax=1';

	let jobId = '';
	let totalFiles = 0;
	let currentIndex = 0;
	let isRunning = false;
	let countOk = 0, countSkip = 0, countErr = 0, savedBytes = 0;
	let retryCount = 0;

	const $ = id => document.getElementById(id);
	const logBox = $('mopt-log-box');

	window.addEventListener('beforeunload', (e) => {
		if (!isRunning) return;
		e.preventDefault();
		e.returnValue = '';
	});

	function addLog(msg) {
		logBox.textContent += '\n' + msg;
		logBox.scrollTop = logBox.scrollHeight;
	}

	function fmtBytes(b) {
		if (b <= 0) return '0 B';
		const u = ['B', 'KB', 'MB', 'GB', 'TB'];
		const i = Math.min(Math.floor(Math.log(b) / Math.log(1024)), u.length - 1);
		return (b / Math.pow(1024, i)).toFixed(2) + ' ' + u[i];
	}

	function refreshUI() {
		$('mopt-st-total').textContent = totalFiles.toLocaleString();
		$('mopt-st-ok').textContent    = countOk.toLocaleString();
		$('mopt-st-skip').textContent  = countSkip.toLocaleString();
		$('mopt-st-err').textContent   = countErr.toLocaleString();
		$('mopt-st-saved').textContent = fmtBytes(savedBytes);
		const pct = totalFiles > 0 ? Math.min(100, (currentIndex / totalFiles) * 100) : 0;
		const bar = $('mopt-progress-bar');
		bar.style.width = pct.toFixed(1) + '%';
		bar.textContent = pct.toFixed(0) + '%';
	}

	async function apiPost(params) {
		const fd = new FormData();
		fd.append('mo_csrf', csrf);
		Object.entries(params).forEach(([k, v]) => {
			if (typeof v === 'boolean') {
				if (v) fd.append(k, '1');
			} else {
				fd.append(k, String(v));
			}
		});
		const res = await fetch(apiUrl, {
			method: 'POST',
			body: fd,
			credentials: 'same-origin',
			headers: {
				'Accept': 'application/json',
				'X-CSRF-Token': csrf,
				'X-Requested-With': 'XMLHttpRequest'
			}
		});
		const text = await res.text();
		let json;
		try {
			json = JSON.parse(text);
		} catch (e) {
			const plain = text.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 140);
			throw new Error('HTTP ' + res.status + ' — ' + plain);
		}
		if (typeof json.ok === 'boolean' && typeof json.data === 'undefined' && typeof json.error === 'string') {
			return { ok: json.ok, data: json.error };
		}
		return json;
	}

	$('mopt-btn-scan').addEventListener('click', async () => {
		if (isRunning) return;
		$('mopt-btn-scan').disabled = true;
		$('mopt-btn-start').disabled = true;
		logBox.textContent = 'กำลังสแกนโฟลเดอร์...';

		try {
			const res = await apiPost({
				api_action: 'scan',
				prev_job_id: jobId,
				base_key: $('mopt_base_key').value,
				sub_dir: $('mopt_sub_dir').value.trim(),
				do_img: $('mopt_do_img').checked,
				do_pdf: $('mopt_do_pdf').checked,
				skip_processed: $('mopt_skip_processed').checked
			});
			if (!res.ok) {
				addLog('[ERROR] ' + res.data);
				return;
			}
			const d = res.data;
			jobId        = d.job_id;
			totalFiles   = d.total;
			currentIndex = 0;
			countOk = countSkip = countErr = savedBytes = 0;
			refreshUI();

			addLog('โฟลเดอร์: ' + d.target_dir);
			addLog(`พบไฟล์ในคิว: ${d.total.toLocaleString()} ไฟล์ (รูปภาพ ${d.images.toLocaleString()} | PDF ${d.pdfs.toLocaleString()})`);
			if (d.already_done > 0) {
				addLog(`ข้ามไฟล์ที่เคยบีบอัดแล้ว: ${d.already_done.toLocaleString()} ไฟล์`);
			}
			if (totalFiles > 0) {
				$('mopt-btn-start').disabled = false;
				addLog('พร้อมทำงาน — กดปุ่ม "เริ่มบีบอัด" ได้เลย');
			} else {
				addLog('ไม่มีไฟล์ที่ต้องบีบอัดในโฟลเดอร์นี้');
			}
		} catch (err) {
			addLog('[ERROR] ' + err.message);
		} finally {
			$('mopt-btn-scan').disabled = false;
		}
	});

	async function runNext() {
		if (!isRunning) return;
		if (currentIndex >= totalFiles) {
			addLog('=== บีบอัดครบทุกไฟล์ในคิวแล้ว ===');
			stopJob();
			return;
		}

		try {
			const res = await apiPost({
				api_action: 'step',
				job_id: jobId,
				index: currentIndex,
				max_dimension: $('mopt_max_dimension').value,
				quality: $('mopt_quality').value,
				strip_exif: $('mopt_strip_exif').checked,
				create_webp: $('mopt_create_webp').checked,
				skip_existing_webp: $('mopt_skip_existing_webp').checked,
				pdf_preset: $('mopt_pdf_preset').value,
				pdf_min_kb: $('mopt_pdf_min_kb').value,
				pdf_min_pct: $('mopt_pdf_min_pct').value,
				pdf_skip_signed: $('mopt_pdf_skip_signed').checked,
				pdf_timeout: $('mopt_pdf_timeout').value
			});

			retryCount = 0;
			if (!res.ok) {
				addLog('[ERROR] ' + res.data);
				stopJob();
				return;
			}

			const d = res.data;
			if (d.done) {
				currentIndex = totalFiles;
				refreshUI();
				addLog('=== บีบอัดครบทุกไฟล์ในคิวแล้ว ===');
				stopJob();
				return;
			}

			if (d.status === 'ok') countOk++;
			else if (d.status === 'skip') countSkip++;
			else countErr++;

			savedBytes += Number(d.saved || 0);
			currentIndex++;
			refreshUI();
			addLog(`(${currentIndex}/${totalFiles}) ${d.log}`);

			if (isRunning) {
				setTimeout(runNext, 120);
			}
		} catch (err) {
			retryCount++;
			addLog('[SERVER ERROR] ' + err.message);
			if (retryCount <= 2 && isRunning) {
				addLog('--- พัก 3 วินาทีแล้วลองใหม่ (' + retryCount + '/2) ---');
				setTimeout(runNext, 3000);
			} else {
				addLog('--- ข้ามไฟล์ลำดับที่ ' + (currentIndex + 1) + ' แล้วทำไฟล์ถัดไป ---');
				countErr++;
				currentIndex++;
				retryCount = 0;
				refreshUI();
				if (isRunning) setTimeout(runNext, 500);
			}
		}
	}

	function stopJob() {
		isRunning = false;
		$('mopt-btn-start').disabled = (currentIndex >= totalFiles);
		$('mopt-btn-stop').disabled  = true;
		$('mopt-btn-scan').disabled  = false;
	}

	$('mopt-btn-start').addEventListener('click', () => {
		if (!jobId || currentIndex >= totalFiles) return;
		isRunning = true;
		retryCount = 0;
		$('mopt-btn-start').disabled = true;
		$('mopt-btn-stop').disabled  = false;
		$('mopt-btn-scan').disabled  = true;
		addLog('--- เริ่มบีบอัด ---');
		runNext();
	});

	$('mopt-btn-stop').addEventListener('click', () => {
		addLog('--- หยุดชั่วคราวหลังจบไฟล์ปัจจุบัน ---');
		stopJob();
	});

	$('mopt-btn-clear-hist').addEventListener('click', async () => {
		if (!confirm('ยืนยันล้างประวัติไฟล์ที่เคยบีบอัดทั้งหมด?')) return;
		try {
			const res = await apiPost({ api_action: 'clear_history' });
			addLog(res.ok ? '[INFO] ' + res.data : '[ERROR] ' + res.data);
		} catch (err) {
			addLog('[ERROR] ' + err.message);
		}
	});
})();
</script>
