<?php
/**
 * Shared signature upload & visual layout helper.
 * Stores optional per-signature display metadata in laysen/{id}.json (and snapshot copy
 * laysen/snap_{id}_{hash}.json) with zero DB schema changes so legacy myoffices remains compatible.
 */

if (!defined('MO_SIG_MAX_UPLOAD_BYTES')) {
	define('MO_SIG_MAX_UPLOAD_BYTES', 102400); // 100 KB for processed transparent PNG / JPEG signature
}
if (!defined('MO_SIG_MAX_INPUT_BYTES')) {
	define('MO_SIG_MAX_INPUT_BYTES', 5242880); // 5 MB raw client-side input before resize/trim
}

function mo_sig_laysen_dir($base_dir = null) {
	$root = ($base_dir !== null && $base_dir !== '') ? rtrim($base_dir, '/\\') : dirname(__DIR__);
	return $root . DIRECTORY_SEPARATOR . 'laysen';
}

function mo_sig_normalize_stem($file_or_uid) {
	if (is_int($file_or_uid)) {
		return $file_or_uid > 0 ? (string)$file_or_uid : '';
	}
	$s = trim((string)$file_or_uid);
	if ($s === '') return '';
	$s = basename(str_replace('\\', '/', $s));
	// Remove optional query string
	$qpos = strpos($s, '?');
	if ($qpos !== false) $s = substr($s, 0, $qpos);
	if (preg_match('/^([1-9][0-9]*)(?:\.(?:jpg|jpeg|png|gif|webp|json))?$/i', $s, $m)) {
		return $m[1];
	}
	if (preg_match('/^(snap_[1-9][0-9]*_[0-9a-f]{8,32})(?:\.(?:jpg|jpeg|png|gif|webp|json))?$/i', $s, $m)) {
		return strtolower($m[1]);
	}
	return '';
}

function mo_sig_layout_path($file_or_uid, $base_dir = null) {
	$stem = mo_sig_normalize_stem($file_or_uid);
	if ($stem === '') return '';
	return mo_sig_laysen_dir($base_dir) . DIRECTORY_SEPARATOR . $stem . '.json';
}

function mo_sig_clamp_int($val, $min, $max, $default = 0) {
	if (!is_numeric($val)) return (int)$default;
	$n = (int)round((float)$val);
	if ($n < $min) return (int)$min;
	if ($n > $max) return (int)$max;
	return $n;
}

function mo_sig_clamp_float($val, $min, $max, $default = 0.0) {
	if (!is_numeric($val)) return (float)$default;
	$n = (float)$val;
	if (!is_finite($n)) return (float)$default;
	if ($n < $min) return (float)$min;
	if ($n > $max) return (float)$max;
	return round($n, 3);
}

function mo_sig_layout_defaults() {
	return array(
		'version'        => 1,
		'width_px'       => 0,     // 0 = auto / image default
		'height_px'      => 0,     // estimated rendered height px (used for overlap clamping)
		'scale'          => 1.0,
		'offset_x'       => 0,     // -120..120 px (left/right)
		'margin_top_px'  => 0,     // -40..80 px (gap under closing line)
		'overlap_y'      => 0,     // -40..140 px (positive pulls name UP underneath signature)
		'rotate_deg'     => 0.0,   // baked into image; stored for reference
		'remove_bg'      => true,
		'bg_threshold'   => 225,   // 140..252
		'blend_multiply' => true,
		'show_closing'   => true,
		'updated_at'     => 0,
	);
}

function mo_sig_layout_sanitize($raw) {
	$d = mo_sig_layout_defaults();
	if (!is_array($raw)) return $d;

	$width_px = mo_sig_clamp_int($raw['width_px'] ?? 0, 0, 420, 0);
	if ($width_px > 0 && $width_px < 40) $width_px = 40;

	$height_px = mo_sig_clamp_int($raw['height_px'] ?? 0, 0, 320, 0);
	if ($height_px > 0 && $height_px < 16) $height_px = 16;

	return array(
		'version'        => 1,
		'width_px'       => $width_px,
		'height_px'      => $height_px,
		'scale'          => mo_sig_clamp_float($raw['scale'] ?? 1.0, 0.3, 3.0, 1.0),
		'offset_x'       => mo_sig_clamp_int($raw['offset_x'] ?? 0, -120, 120, 0),
		'margin_top_px'  => mo_sig_clamp_int($raw['margin_top_px'] ?? 0, -40, 80, 0),
		'overlap_y'      => mo_sig_clamp_int($raw['overlap_y'] ?? 0, -40, 140, 0),
		'rotate_deg'     => mo_sig_clamp_float($raw['rotate_deg'] ?? 0.0, -30.0, 30.0, 0.0),
		'remove_bg'      => !empty($raw['remove_bg']),
		'bg_threshold'   => mo_sig_clamp_int($raw['bg_threshold'] ?? 225, 140, 252, 225),
		'blend_multiply' => array_key_exists('blend_multiply', $raw) ? !empty($raw['blend_multiply']) : true,
		'show_closing'   => array_key_exists('show_closing', $raw) ? !empty($raw['show_closing']) : true,
		'updated_at'     => max(0, intval($raw['updated_at'] ?? 0)),
	);
}

function mo_sig_layout_load($file_or_uid, $base_dir = null, $force_reload = false) {
	static $cache = array();
	$stem = mo_sig_normalize_stem($file_or_uid);
	if ($stem === '') return null;
	$dir = mo_sig_laysen_dir($base_dir);
	$ckey = $dir . '|' . $stem;
	if (!$force_reload && array_key_exists($ckey, $cache)) {
		return $cache[$ckey];
	}
	$path = $dir . DIRECTORY_SEPARATOR . $stem . '.json';
	if (!is_file($path)) {
		$cache[$ckey] = null;
		return null;
	}
	$raw = @file_get_contents($path);
	$decoded = ($raw !== false) ? @json_decode($raw, true) : null;
	if (!is_array($decoded)) {
		$cache[$ckey] = null;
		return null;
	}
	$clean = mo_sig_layout_sanitize($decoded);
	$cache[$ckey] = $clean;
	return $clean;
}

function mo_sig_layout_save($uid, $raw_layout, $base_dir = null) {
	$id = intval($uid);
	if ($id <= 0) return false;
	$dir = mo_sig_laysen_dir($base_dir);
	if (!is_dir($dir)) {
		@mkdir($dir, 0775, true);
	}
	$clean = mo_sig_layout_sanitize($raw_layout);
	$clean['updated_at'] = time();
	$path = $dir . DIRECTORY_SEPARATOR . $id . '.json';
	$json = json_encode($clean, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
	if ($json === false) return false;
	$ok = (@file_put_contents($path, $json . "\n", LOCK_EX) !== false);
	if ($ok) {
		mo_sig_layout_load($id, $base_dir, true);
	}
	return $ok;
}

function mo_sig_layout_parse_post($json_str) {
	$s = trim((string)$json_str);
	if ($s === '' || strlen($s) > 4096) return null;
	$decoded = @json_decode($s, true);
	if (!is_array($decoded)) return null;
	return mo_sig_layout_sanitize($decoded);
}

function mo_sig_layout_has_visual_adjustment($layout) {
	if (!is_array($layout)) return false;
	return (
		intval($layout['width_px'] ?? 0) > 0
		|| intval($layout['offset_x'] ?? 0) !== 0
		|| intval($layout['margin_top_px'] ?? 0) !== 0
		|| intval($layout['overlap_y'] ?? 0) !== 0
		|| !empty($layout['blend_multiply'])
	);
}

function mo_sig_layout_build_style($layout) {
	if (!is_array($layout)) return '';
	$l = mo_sig_layout_sanitize($layout);
	$rules = array();

	if ($l['width_px'] > 0) {
		$rules[] = 'width:' . $l['width_px'] . 'px !important';
		$rules[] = 'height:auto !important';
		$rules[] = 'max-width:none !important';
		$rules[] = 'max-height:none !important';
	}

	$ov = $l['overlap_y'];
	if ($ov > 0 && $l['height_px'] > 0) {
		$max_ov = max(0, $l['height_px'] - 4);
		if ($ov > $max_ov) $ov = $max_ov;
	}
	$mt = $l['margin_top_px'];

	if ($mt !== 0) {
		$rules[] = 'margin-top:' . $mt . 'px !important';
	}
	if ($ov !== 0) {
		$mb = -$ov; // positive overlap_y -> negative margin-bottom (pulls name upward under signature)
		$rules[] = 'margin-bottom:' . $mb . 'px !important';
	}
	if ($l['offset_x'] !== 0) {
		$rules[] = 'transform:translateX(' . $l['offset_x'] . 'px) !important';
	}

	if ($mt !== 0 || $ov !== 0 || $l['offset_x'] !== 0 || $l['width_px'] > 0 || $l['blend_multiply']) {
		$rules[] = 'display:inline-block !important';
		$rules[] = 'vertical-align:bottom !important';
		$rules[] = 'position:relative !important';
		$rules[] = 'z-index:2 !important';
		$rules[] = 'pointer-events:none !important';
	}
	if ($l['blend_multiply']) {
		$rules[] = 'mix-blend-mode:multiply !important';
	}

	return empty($rules) ? '' : implode(';', $rules) . ';';
}

function mo_sig_layout_copy_to_snapshot($uid, $snap_filename, $base_dir = null) {
	$id = intval($uid);
	if ($id <= 0 || trim((string)$snap_filename) === '') return false;
	$src = mo_sig_layout_path($id, $base_dir);
	$dst = mo_sig_layout_path($snap_filename, $base_dir);
	if ($src === '' || $dst === '' || !is_file($src) || is_file($dst)) {
		return false;
	}
	return @copy($src, $dst);
}

function mo_sig_layout_is_excluded_page() {
	$script = strtolower(basename((string)($_SERVER['SCRIPT_NAME'] ?? '')));
	$gfile  = strtolower(trim((string)($_GET['file'] ?? '')));
	$gname  = strtolower(trim((string)($_GET['name'] ?? '')));
	if ($gfile === 'signature2' || $gfile === 'signaturesch' || $gfile === 'signature3') return true;
	if ($gfile === 'userarea' || $gfile === 'editschool' || $gfile === 'user_laysen' || $gfile === 'user_laysenschool' || $gfile === 'adeet' || $gfile === 'snapshot_tools') return true;
	if ($gname === 'user' && ($gfile === 'user' || $gfile === 'login')) return true;
	if (($gname === 'tkk1' || $gname === 'supper') && ($gfile === 'add' || $gfile === 'addedit')) return true;
	if ($script === 'download.php') return true;
	return false;
}

function mo_sig_layout_rewrite_html($buf) {
	if (!is_string($buf) || $buf === '' || stripos($buf, 'laysen/') === false) {
		return $buf;
	}
	if (mo_sig_layout_is_excluded_page()) {
		return $buf;
	}

	$root = dirname(__DIR__);
	$pattern = '#<img\b[^>]*\bsrc\s*=\s*["\'](?:\./|/)?laysen/((?:[1-9][0-9]*|snap_[1-9][0-9]*_[0-9a-f]{8,32})\.(?:jpg|jpeg|png|gif|webp))(?:\?[^"\']*)?["\'][^>]*>#i';
	$matches = null;
	$cnt = @preg_match_all($pattern, $buf, $matches, PREG_OFFSET_CAPTURE);
	if (!$cnt) {
		return $buf;
	}

	$out = '';
	$cursor = 0;
	for ($i = 0; $i < $cnt; $i++) {
		$tag    = $matches[0][$i][0];
		$offset = $matches[0][$i][1];
		$fname  = $matches[1][$i][0];

		$out .= substr($buf, $cursor, $offset - $cursor);
		$cursor = $offset + strlen($tag);

		// Skip explicit raw previews, thumbnail grids, or inline vertical-align signatures
		if (stripos($tag, 'data-sig-raw') !== false || stripos($tag, 'data-sig-layout') !== false || stripos($tag, 'img-fluid') !== false || stripos($tag, 'vertical-align') !== false) {
			$out .= $tag;
			continue;
		}
		// Skip inline "ลงชื่อ <img ...> ผู้มอบ" lines
		$prefix = substr($buf, max(0, $offset - 80), min(80, $offset));
		if (strpos($prefix, 'ลงชื่อ') !== false) {
			$last_nl = max(
				strrpos($prefix, '<br') !== false ? strrpos($prefix, '<br') : -1,
				strrpos($prefix, '<BR') !== false ? strrpos($prefix, '<BR') : -1,
				strrpos($prefix, '<div') !== false ? strrpos($prefix, '<div') : -1,
				strrpos($prefix, '<td') !== false ? strrpos($prefix, '<td') : -1
			);
			$pos_sign = strrpos($prefix, 'ลงชื่อ');
			if ($pos_sign !== false && $pos_sign > $last_nl) {
				$out .= $tag;
				continue;
			}
		}

		$layout = mo_sig_layout_load($fname, $root);
		if (!$layout || !mo_sig_layout_has_visual_adjustment($layout)) {
			$out .= $tag;
			continue;
		}
		$css = mo_sig_layout_build_style($layout);
		if ($css === '') {
			$out .= $tag;
			continue;
		}

		$new_tag = $tag;
		// Bust browser cache for numeric signature files that have been edited
		if (preg_match('/^[1-9][0-9]*\.(jpg|jpeg|png|gif|webp)$/i', $fname)) {
			$fpath = $root . DIRECTORY_SEPARATOR . 'laysen' . DIRECTORY_SEPARATOR . $fname;
			$mt = @filemtime($fpath);
			if ($mt) {
				$new_tag = preg_replace(
					'#(\bsrc\s*=\s*["\'](?:\./|/)?laysen/' . preg_quote($fname, '#') . ')(?:\?[^"\']*)?(["\'])#i',
					'$1?v=' . intval($mt) . '$2',
					$new_tag,
					1
				);
			}
		}

		if (preg_match('/\bstyle\s*=\s*(["\'])(.*?)\1/is', $new_tag)) {
			$new_tag = preg_replace_callback(
				'/\bstyle\s*=\s*(["\'])(.*?)\1/is',
				function ($m) use ($css) {
					$existing = rtrim(trim($m[2]), ';');
					$merged = ($existing !== '' ? $existing . ';' : '') . $css;
					return 'style=' . $m[1] . $merged . $m[1];
				},
				$new_tag,
				1
			);
		} else {
			$new_tag = preg_replace('#\s*/?>$#', ' style="' . $css . '">', $new_tag, 1);
		}
		$new_tag = preg_replace('#^<img\b#i', '<img data-sig-layout="1"', $new_tag, 1);
		$out .= $new_tag;
	}
	$out .= substr($buf, $cursor);
	return $out;
}
