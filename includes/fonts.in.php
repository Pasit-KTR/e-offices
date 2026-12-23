<?php
if (preg_match("/fonts\.in\.php/i", $_SERVER['PHP_SELF'] ?? '')) {
	Header("Location: ../index.php");
	die();
}

function mo_fonts_config_path() {
	return __DIR__ . '/custom_fonts.json';
}

function mo_fonts_custom_dir() {
	return dirname(__DIR__) . '/assets/fonts/custom';
}

function mo_fonts_builtin_list() {
	return array(
		'Sarabun' => 'Sarabun (ฟอนต์หลักของระบบ)',
	);
}

function mo_print_margins_defaults() {
	return array(
		'top'    => 2.0,
		'bottom' => 2.0,
		'left'   => 3.0,
		'right'  => 2.0,
	);
}

function mo_print_margins_sanitize($raw) {
	$defs = mo_print_margins_defaults();
	if (!is_array($raw)) {
		return $defs;
	}
	$out = array();
	foreach ($defs as $k => $def_val) {
		if (isset($raw[$k]) && is_numeric($raw[$k])) {
			$v = round((float)$raw[$k], 2);
			if ($v < 0.0) $v = 0.0;
			if ($v > 6.0) $v = 6.0;
			$out[$k] = $v;
		} else {
			$out[$k] = $def_val;
		}
	}
	return $out;
}

function mo_print_margins_css_value($cm) {
	$v = max(0.0, min(10.0, (float)$cm));
	$num = rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');
	if ($num === '' || $num === '-0') $num = '0';
	return $num . 'cm';
}

function mo_print_margins() {
	$cfg = mo_fonts_load_config();
	$m = mo_print_margins_sanitize($cfg['print_margins'] ?? array());
	return array(
		'top'               => $m['top'],
		'bottom'            => $m['bottom'],
		'left'              => $m['left'],
		'right'             => $m['right'],
		'top_css'           => mo_print_margins_css_value($m['top']),
		'bottom_css'        => mo_print_margins_css_value($m['bottom']),
		'left_css'          => mo_print_margins_css_value($m['left']),
		'right_css'         => mo_print_margins_css_value($m['right']),
		'footer_bottom_css' => mo_print_margins_css_value(min(0.5, round($m['bottom'] * 0.25, 2))),
		'top_right_pb_css'  => mo_print_margins_css_value(min(0.4, round($m['top'] * 0.25, 2))),
	);
}

function mo_fonts_load_config() {
	$default = array(
		'default_font'  => 'Sarabun',
		'default_size'  => '16pt',
		'fonts'         => array(),
		'print_margins' => mo_print_margins_defaults(),
	);
	$path = mo_fonts_config_path();
	if (!is_file($path)) {
		return $default;
	}
	$raw = @file_get_contents($path);
	$data = @json_decode((string)$raw, true);
	if (!is_array($data)) {
		return $default;
	}
	$df = trim((string)($data['default_font'] ?? 'Sarabun'));
	return array(
		'default_font'  => $df !== '' ? $df : 'Sarabun',
		'default_size'  => trim((string)($data['default_size'] ?? '16pt')),
		'fonts'         => (isset($data['fonts']) && is_array($data['fonts'])) ? array_values($data['fonts']) : array(),
		'print_margins' => mo_print_margins_sanitize($data['print_margins'] ?? array()),
	);
}

function mo_fonts_save_config($cfg) {
	$df = trim((string)($cfg['default_font'] ?? 'Sarabun'));
	$clean = array(
		'default_font'  => $df !== '' ? $df : 'Sarabun',
		'default_size'  => trim((string)($cfg['default_size'] ?? '16pt')),
		'fonts'         => (isset($cfg['fonts']) && is_array($cfg['fonts'])) ? array_values($cfg['fonts']) : array(),
		'print_margins' => mo_print_margins_sanitize($cfg['print_margins'] ?? array()),
	);
	$json = json_encode($clean, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	return @file_put_contents(mo_fonts_config_path(), (string)$json, LOCK_EX) !== false;
}

function mo_fonts_ensure_dir() {
	$dir = mo_fonts_custom_dir();
	if (!is_dir($dir)) {
		@mkdir($dir, 0755, true);
	}
	$ht = $dir . '/.htaccess';
	if (!is_file($ht)) {
		$rules = "<FilesMatch \"\\.(php|phtml|php3|php4|php5|phar|cgi|pl|sh)$\">\n"
			. "  Require all denied\n"
			. "</FilesMatch>\n"
			. "Options -Indexes -ExecCGI\n";
		@file_put_contents($ht, $rules);
	}
	return is_dir($dir) && is_writable($dir);
}

function mo_fonts_sanitize_name($name) {
	$n = trim(preg_replace('/[\r\n\t\'";<>\\\\]+/u', '', (string)$name));
	$n = preg_replace('/\s+/u', ' ', $n);
	if (function_exists('mb_substr')) {
		return mb_substr($n, 0, 60, 'UTF-8');
	}
	return substr($n, 0, 60);
}

function mo_fonts_detect_format($tmp_path, $ext) {
	$ext = strtolower($ext);
	$allowed = array(
		'ttf'   => 'truetype',
		'otf'   => 'opentype',
		'woff'  => 'woff',
		'woff2' => 'woff2',
	);
	if (!isset($allowed[$ext])) return '';
	$fh = @fopen($tmp_path, 'rb');
	if (!$fh) return '';
	$hdr = @fread($fh, 4);
	@fclose($fh);
	if (strlen((string)$hdr) < 4) return '';

	// Magic-byte validation for font files
	$valid = false;
	if ($ext === 'ttf' && ($hdr === "\x00\x01\x00\x00" || $hdr === 'true' || $hdr === 'ttcf')) $valid = true;
	elseif ($ext === 'otf' && ($hdr === 'OTTO' || $hdr === "\x00\x01\x00\x00")) $valid = true;
	elseif ($ext === 'woff' && $hdr === 'wOFF') $valid = true;
	elseif ($ext === 'woff2' && $hdr === 'wOF2') $valid = true;

	return $valid ? $allowed[$ext] : '';
}

function mo_fonts_upload($file_arr, $display_name) {
	if (empty($file_arr) || !isset($file_arr['tmp_name']) || !is_uploaded_file($file_arr['tmp_name'])) {
		return array('ok' => false, 'error' => 'กรุณาเลือกไฟล์ฟอนต์ที่ต้องการอัปโหลด');
	}
	$size = intval($file_arr['size'] ?? 0);
	if ($size <= 0 || $size > 10 * 1024 * 1024) {
		return array('ok' => false, 'error' => 'ขนาดไฟล์ต้องไม่เกิน 10 MB');
	}
	$orig = (string)($file_arr['name'] ?? '');
	$ext  = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
	$fmt  = mo_fonts_detect_format($file_arr['tmp_name'], $ext);
	if ($fmt === '') {
		return array('ok' => false, 'error' => 'รองรับเฉพาะไฟล์ฟอนต์ .ttf, .otf, .woff, .woff2 ที่ถูกต้องเท่านั้น');
	}

	$name = mo_fonts_sanitize_name($display_name);
	if ($name === '') {
		$name = mo_fonts_sanitize_name(pathinfo($orig, PATHINFO_FILENAME));
	}
	if ($name === '') {
		return array('ok' => false, 'error' => 'กรุณาระบุชื่อฟอนต์');
	}

	if (!mo_fonts_ensure_dir()) {
		return array('ok' => false, 'error' => 'ไม่สามารถสร้างหรือเขียนโฟลเดอร์ assets/fonts/custom ได้');
	}

	$slug = preg_replace('/[^a-zA-Z0-9_-]+/', '_', pathinfo($orig, PATHINFO_FILENAME));
	$slug = trim($slug, '_');
	if ($slug === '') $slug = 'font';
	$id = 'f_' . date('Ymd_His') . '_' . substr(md5(uniqid('', true)), 0, 6);
	$filename = $slug . '_' . substr(md5(uniqid('', true)), 0, 6) . '.' . $ext;
	$dest = mo_fonts_custom_dir() . '/' . $filename;

	if (!@move_uploaded_file($file_arr['tmp_name'], $dest)) {
		return array('ok' => false, 'error' => 'บันทึกไฟล์ฟอนต์ไม่สำเร็จ');
	}

	$cfg = mo_fonts_load_config();
	$cfg['fonts'][] = array(
		'id'         => $id,
		'name'       => $name,
		'file'       => $filename,
		'format'     => $fmt,
		'size'       => $size,
		'created_at' => time(),
	);
	if ($cfg['default_font'] === '') {
		$cfg['default_font'] = $name;
	}
	if (!mo_fonts_save_config($cfg)) {
		@unlink($dest);
		return array('ok' => false, 'error' => 'บันทึกไฟล์ตั้งค่า includes/custom_fonts.json ไม่สำเร็จ');
	}
	return array('ok' => true, 'name' => $name, 'file' => $filename);
}

function mo_fonts_delete($font_id) {
	$fid = trim((string)$font_id);
	if ($fid === '') return false;
	$cfg = mo_fonts_load_config();
	$kept = array();
	$deleted = null;
	foreach ($cfg['fonts'] as $f) {
		if (($f['id'] ?? '') === $fid) {
			$deleted = $f;
		} else {
			$kept[] = $f;
		}
	}
	if ($deleted === null) return false;
	$cfg['fonts'] = $kept;
	if ($cfg['default_font'] === ($deleted['name'] ?? '')) {
		$cfg['default_font'] = !empty($kept) ? (string)($kept[0]['name'] ?? '') : '';
	}
	mo_fonts_save_config($cfg);
	$fn = basename((string)($deleted['file'] ?? ''));
	if ($fn !== '') {
		$p = mo_fonts_custom_dir() . '/' . $fn;
		if (is_file($p)) @unlink($p);
	}
	return true;
}

function mo_fonts_all_families() {
	$cfg = mo_fonts_load_config();
	$out = array();
	$seen = array();
	foreach (mo_fonts_builtin_list() as $k => $lbl) {
		$seen[strtolower($k)] = true;
		$out[$k] = $lbl;
	}
	foreach ($cfg['fonts'] as $f) {
		$n = mo_fonts_sanitize_name($f['name'] ?? '');
		if ($n === '' || isset($seen[strtolower($n)])) continue;
		$seen[strtolower($n)] = true;
		$out[$n] = $n;
	}
	return $out;
}

function mo_fonts_ckeditor_options() {
	$opts = array('default');
	foreach (array_keys(mo_fonts_all_families()) as $fam) {
		$opts[] = $fam . ', Sarabun, sans-serif';
	}
	return $opts;
}

function mo_fonts_raw_css() {
	$cfg = mo_fonts_load_config();
	$css = '';

	// ฟอนต์หลัก Sarabun ที่มากับระบบ (ให้โหลดครบทั้งในหน้าเว็บและใน iframe ของ TinyMCE)
	$sar_dir = dirname(__DIR__) . '/assets/fonts/sarabun-5.3.0';
	$sar_faces = array(
		array('sarabun-thai-400-normal.woff2',  '400', 'U+0E01-0E5B, U+200C-200D, U+25CC'),
		array('sarabun-latin-400-normal.woff2', '400', 'U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+2000-206F, U+2074, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD'),
		array('sarabun-thai-600-normal.woff2',  '600', 'U+0E01-0E5B, U+200C-200D, U+25CC'),
		array('sarabun-latin-600-normal.woff2', '600', 'U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+2000-206F, U+2074, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD'),
		array('sarabun-thai-700-normal.woff2',  '700', 'U+0E01-0E5B, U+200C-200D, U+25CC'),
		array('sarabun-latin-700-normal.woff2', '700', 'U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+2000-206F, U+2074, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD'),
	);
	foreach ($sar_faces as $sf) {
		if (!is_file($sar_dir . '/' . $sf[0])) continue;
		$css .= "@font-face{font-family:'Sarabun';src:url('assets/fonts/sarabun-5.3.0/{$sf[0]}') format('woff2');font-weight:{$sf[1]};font-style:normal;font-display:swap;unicode-range:{$sf[2]};}\n";
	}

	$dir = mo_fonts_custom_dir();
	foreach ($cfg['fonts'] as $f) {
		$name = mo_fonts_sanitize_name($f['name'] ?? '');
		$file = basename((string)($f['file'] ?? ''));
		$fmt  = preg_replace('/[^a-z0-9]/', '', strtolower((string)($f['format'] ?? 'truetype')));
		if ($name === '' || $file === '' || !is_file($dir . '/' . $file)) continue;
		$v = @filemtime($dir . '/' . $file) ?: 1;
		$url = 'assets/fonts/custom/' . rawurlencode($file) . '?v=' . $v;
		$css .= "@font-face{font-family:'{$name}';src:url('{$url}') format('{$fmt}');font-weight:400;font-style:normal;font-display:swap;}\n";
	}
	return $css;
}

function mo_fonts_thai_justify_css($scope_prefix = '', $editor_mode = false) {
	$dist_rule = 'text-align:justify;text-justify:inter-character;text-align-last:left;';
	$norm_rule = 'text-align:justify;text-justify:inter-word;text-align-last:left;';
	$td_reset  = 'text-align:inherit;text-justify:auto;';
	$just_sel = function ($base) {
		return $base . '[style*="text-align:justify" i]:not([style*="inter-word" i]):not([style*="auto" i]):not(.mo-justify-normal),'
			. $base . '[style*="text-align: justify" i]:not([style*="inter-word" i]):not([style*="auto" i]):not(.mo-justify-normal)';
	};
	$td_just_sel = function ($base) {
		return $base . '[style*="text-align:justify" i]:not([style*="inter-character" i]):not([style*="distribute" i]):not(.mo-thai-dist),'
			. $base . '[style*="text-align: justify" i]:not([style*="inter-character" i]):not([style*="distribute" i]):not(.mo-thai-dist)';
	};

	if ($editor_mode) {
		$dist_targets = array(
			'body > p:not([style*="text-align"]):not(.mo-justify-normal)',
			'body > div:not([style*="text-align"]):not(.mo-justify-normal)',
			'li:not([style*="text-align"]):not(.mo-justify-normal)',
			$just_sel('body > p'),
			$just_sel('body > div'),
			$just_sel('li'),
			'.mo-thai-dist',
		);
		$cell_reset = array(
			'th p:not([style*="text-align"]):not(.mo-thai-dist)',
			'td p:not([style*="text-align"]):not(.mo-thai-dist)',
			'th li:not([style*="text-align"]):not(.mo-thai-dist)',
			'td li:not([style*="text-align"]):not(.mo-thai-dist)',
		);
		$cell_just_reset = array(
			$td_just_sel('th p'),
			$td_just_sel('td p'),
			$td_just_sel('th li'),
			$td_just_sel('td li'),
		);
		$cell_dist = array(
			'th p.mo-thai-dist',
			'td p.mo-thai-dist',
			'th li.mo-thai-dist',
			'td li.mo-thai-dist',
		);
		return implode(',', $dist_targets) . '{' . $dist_rule . "}\n"
			. ".mo-justify-normal{" . $norm_rule . "}\n"
			. ".mo-td-measuring,.mo-td-applied{text-align:left !important;text-justify:auto !important;}\n"
			. implode(',', $cell_reset) . '{' . $td_reset . "}\n"
			. implode(',', $cell_just_reset) . '{text-justify:inter-word;text-align-last:left;}' . "\n"
			. implode(',', $cell_dist) . '{' . $dist_rule . "}\n";
	}

	$sp = trim((string)$scope_prefix);
	$p  = ($sp !== '') ? ($sp . ' .mo-memo-body') : '.mo-memo-body';
	$dist_targets = array(
		$p . ' p:not([style*="text-align"]):not(.mo-justify-normal)',
		$p . ' li:not([style*="text-align"]):not(.mo-justify-normal)',
		$just_sel($p . ' p'),
		$just_sel($p . ' li'),
		($sp !== '' ? ($p . ' .mo-thai-dist') : '.mo-thai-dist'),
	);
	$norm_sel = ($sp !== '') ? ($p . ' .mo-justify-normal') : '.mo-justify-normal';
	$cell_reset = array(
		$p . ' th p:not([style*="text-align"]):not(.mo-thai-dist)',
		$p . ' td p:not([style*="text-align"]):not(.mo-thai-dist)',
		$p . ' th li:not([style*="text-align"]):not(.mo-thai-dist)',
		$p . ' td li:not([style*="text-align"]):not(.mo-thai-dist)',
	);
	$cell_just_reset = array(
		$td_just_sel($p . ' th p'),
		$td_just_sel($p . ' td p'),
		$td_just_sel($p . ' th li'),
		$td_just_sel($p . ' td li'),
	);
	$cell_dist = array(
		$p . ' th p.mo-thai-dist',
		$p . ' td p.mo-thai-dist',
		$p . ' th li.mo-thai-dist',
		$p . ' td li.mo-thai-dist',
	);
	$out = implode(',', $dist_targets) . '{' . $dist_rule . "}\n"
		. $norm_sel . '{' . $norm_rule . "}\n";
	if ($sp === '') {
		$out .= ".mo-td-measuring,.mo-td-applied{text-align:left !important;text-justify:auto !important;}\n";
	}
	$out .= implode(',', $cell_reset) . '{' . $td_reset . "}\n"
		. implode(',', $cell_just_reset) . '{text-justify:inter-word;text-align-last:left;}' . "\n"
		. implode(',', $cell_dist) . '{' . $dist_rule . "}\n";
	return $out;
}

function mo_fonts_render_css() {
	$cfg = mo_fonts_load_config();
	$css = mo_fonts_raw_css();
	$df = mo_fonts_sanitize_name($cfg['default_font'] ?? 'Sarabun');
	if ($df === '') $df = 'Sarabun';
	$ds = trim((string)($cfg['default_size'] ?? '16pt'));
	if (!preg_match('/^\d+(px|pt)$/', $ds)) $ds = '16pt';
	$df_css = str_replace(array("'", '"', ';', '<', '>'), '', $df);

	$css .= ".mo-memo-body,.mo-memo-body font[size=\"3\"]{font-family:'{$df_css}',Sarabun,sans-serif;font-size:{$ds};line-height:1.5;color:#000;word-break:normal;overflow-wrap:break-word;line-break:strict;text-align:left;}\n";
	$css .= ".mo-memo-body p{margin:0 0 4px 0;}\n";
	$css .= ".mo-memo-body table{border-collapse:collapse;max-width:100% !important;margin:6px 0;font-family:inherit;font-size:inherit;line-height:1.25;color:#000;}\n";
	$css .= ".mo-memo-body table[border]:not([border=\"0\"]) th,.mo-memo-body table[border]:not([border=\"0\"]) td{border:1px solid #000;}\n";
	$css .= ".mo-memo-body th,.mo-memo-body td{padding:3px 6px;vertical-align:top;word-break:normal;overflow-wrap:break-word;line-break:strict;}\n";
	$css .= ".mo-memo-body th p,.mo-memo-body td p{margin:0;}\n";
	$css .= mo_fonts_thai_justify_css();
	$css .= ".mo-memo-body thead{display:table-header-group;}\n";
	$css .= ".mo-memo-body tr{break-inside:avoid;page-break-inside:avoid;}\n";
	$css .= "@media screen{div.mo-memo-body{overflow-x:auto;}}\n";
	$pm = mo_print_margins();
	$css .= "@media print{@page{size:A4;margin:{$pm['top_css']} {$pm['right_css']} {$pm['bottom_css']} {$pm['left_css']};}}\n";
	$tj_path = dirname(__DIR__) . '/assets/js/thai-justify.js';
	$tj_v = @filemtime($tj_path) ?: 1;
	return "<style id=\"mo-custom-fonts\">\n" . $css . "</style>\n<script defer src=\"assets/js/thai-justify.js?v={$tj_v}\"></script>\n";
}
