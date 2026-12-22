<?php
// หากมีการเรียกไฟล์นี้โดยตรง
if (preg_match("/tkk1_format\.in\.php/i", $_SERVER['PHP_SELF'] ?? "")) {
	Header("Location: ../index.php");
	die();
}

function mo_tkk1_format_config_path() {
	return dirname(__FILE__) . '/tkk1_format_config.json';
}

function mo_tkk1_format_load_config() {
	$path = mo_tkk1_format_config_path();
	if (is_file($path)) {
		$raw = @file_get_contents($path);
		$data = $raw !== false ? @json_decode($raw, true) : null;
		if (is_array($data)) {
			$enabled = !empty($data['enabled']);
			$years = array();
			if (!empty($data['years']) && is_array($data['years'])) {
				foreach ($data['years'] as $yr) {
					$yr = trim((string)$yr);
					if (preg_match('/^25[0-9]{2}$/', $yr) && !in_array($yr, $years, true)) {
						$years[] = $yr;
					}
				}
			}
			rsort($years, SORT_NUMERIC);
			return array('enabled' => $enabled, 'years' => $years);
		}
	}
	return array('enabled' => false, 'years' => array());
}

function mo_tkk1_format_save_config($enabled, $years) {
	$clean_years = array();
	if (is_array($years)) {
		foreach ($years as $yr) {
			$yr = trim((string)$yr);
			if (preg_match('/^25[0-9]{2}$/', $yr) && !in_array($yr, $clean_years, true)) {
				$clean_years[] = $yr;
			}
		}
	}
	rsort($clean_years, SORT_NUMERIC);
	$payload = array(
		'enabled' => (bool)$enabled,
		'years'   => $clean_years,
	);
	$json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	if ($json === false) return false;
	return @file_put_contents(mo_tkk1_format_config_path(), $json . "\n", LOCK_EX) !== false;
}

function mo_tkk1_format_is_enabled_for_year($year = null) {
	if ($year === null || $year === '') {
		$year = function_exists('mo_active_year') ? mo_active_year() : '';
	}
	$year = trim((string)$year);
	if ($year === '') return false;
	$cfg = mo_tkk1_format_load_config();
	return !empty($cfg['enabled']) && in_array($year, $cfg['years'], true);
}

/**
 * ลบ CSS declarations ที่เป็นฟอนต์/ขนาดเก่าออก โดยคงสี ตัวหนา ตัวเอียง การจัดแนว ฯลฯ ไว้
 */
function _mo_tkk1_fmt_clean_style($style_str, $keep_props = null) {
	$style_str = trim((string)$style_str);
	if ($style_str === '') return '';
	$drop = array('font-size', 'font-family', 'white-space', 'line-height');
	$parts = explode(';', $style_str);
	$kept = array();
	foreach ($parts as $part) {
		$part = trim($part);
		if ($part === '' || strpos($part, ':') === false) continue;
		list($prop, $val) = explode(':', $part, 2);
		$prop_l = strtolower(trim($prop));
		$val_t = trim($val);
		if ($prop_l === '' || $val_t === '') continue;
		if (in_array($prop_l, $drop, true)) continue;
		if ($keep_props !== null && !in_array($prop_l, $keep_props, true)) continue;
		$kept[$prop_l] = $prop_l . ': ' . $val_t;
	}
	return empty($kept) ? '' : (implode('; ', $kept) . ';');
}

function _mo_tkk1_fmt_get_style_prop($style_str, $prop_name) {
	$prop_name = strtolower(trim((string)$prop_name));
	foreach (explode(';', (string)$style_str) as $part) {
		$part = trim($part);
		if ($part === '' || strpos($part, ':') === false) continue;
		list($p, $v) = explode(':', $part, 2);
		if (strtolower(trim($p)) === $prop_name) {
			return trim($v);
		}
	}
	return '';
}

function _mo_tkk1_fmt_node_has_visible_content($node) {
	if ($node instanceof DOMText) {
		$txt = str_replace(array("\xC2\xA0", "\t", "\r", "\n", ' '), '', $node->nodeValue);
		return $txt !== '';
	}
	if (!($node instanceof DOMElement)) return false;
	$tag = strtolower($node->nodeName);
	if (in_array($tag, array('img', 'hr', 'table', 'iframe', 'svg'), true)) return true;
	foreach ($node->childNodes as $ch) {
		if (_mo_tkk1_fmt_node_has_visible_content($ch)) return true;
	}
	return false;
}

function _mo_tkk1_fmt_unwrap_node(DOMElement $el) {
	$parent = $el->parentNode;
	if (!$parent) return;
	while ($el->firstChild) {
		$parent->insertBefore($el->firstChild, $el);
	}
	$parent->removeChild($el);
}

function _mo_tkk1_fmt_rename_tag(DOMElement $el, $new_tag) {
	$dom = $el->ownerDocument;
	$new_el = $dom->createElement($new_tag);
	foreach ($el->attributes as $attr) {
		$new_el->setAttribute($attr->nodeName, $attr->nodeValue);
	}
	while ($el->firstChild) {
		$new_el->appendChild($el->firstChild);
	}
	if ($el->parentNode) {
		$el->parentNode->replaceChild($new_el, $el);
	}
	return $new_el;
}

function _mo_tkk1_fmt_clean_inline_tree(DOMElement $el) {
	$children = array();
	foreach ($el->childNodes as $ch) {
		$children[] = $ch;
	}
	foreach ($children as $ch) {
		if (!($ch instanceof DOMElement)) continue;
		$tag = strtolower($ch->nodeName);
		_mo_tkk1_fmt_clean_inline_tree($ch);
		if ($tag === 'b') {
			$ch = _mo_tkk1_fmt_rename_tag($ch, 'strong');
			$tag = 'strong';
		}
		if ($ch->hasAttribute('style')) {
			$cleaned = _mo_tkk1_fmt_clean_style($ch->getAttribute('style'));
			if ($cleaned === '') {
				$ch->removeAttribute('style');
			} else {
				$ch->setAttribute('style', $cleaned);
			}
		}
		if ($tag === 'font') {
			$ch->removeAttribute('size');
			$ch->removeAttribute('face');
		}
		if (in_array($tag, array('span', 'font'), true) && !$ch->hasAttributes()) {
			_mo_tkk1_fmt_unwrap_node($ch);
		} elseif (in_array($tag, array('span', 'strong', 'em', 'u', 'i'), true) && !$ch->hasChildNodes()) {
			if ($ch->parentNode) $ch->parentNode->removeChild($ch);
		}
	}
}

function _mo_tkk1_fmt_strip_trailing_brs(DOMElement $el) {
	while ($el->lastChild) {
		$last = $el->lastChild;
		if ($last instanceof DOMText) {
			$trimmed = preg_replace('/[ \t\r\n\x{00A0}]+$/u', '', $last->nodeValue);
			if ($trimmed === '') {
				$el->removeChild($last);
				continue;
			}
			$last->nodeValue = $trimmed;
			break;
		}
		if ($last instanceof DOMElement) {
			$tag = strtolower($last->nodeName);
			if ($tag === 'br') {
				$el->removeChild($last);
				continue;
			}
			if (in_array($tag, array('strong', 'b', 'span', 'em', 'i', 'u', 'font'), true)) {
				_mo_tkk1_fmt_strip_trailing_brs($last);
				if (!$last->hasChildNodes()) {
					$el->removeChild($last);
					continue;
				}
			}
		}
		break;
	}
}

function _mo_tkk1_fmt_consume_leading_ws(DOMNode $node, &$tabs, &$nbsp, &$done) {
	if ($done) return;
	if ($node instanceof DOMText) {
		$val = $node->nodeValue;
		$len = strlen($val);
		$i = 0;
		while ($i < $len) {
			$c = $val[$i];
			if ($c === "\t") {
				$tabs++;
				$i++;
			} elseif ($c === ' ' || $c === "\r" || $c === "\n") {
				$nbsp++;
				$i++;
			} elseif ($c === "\xC2" && $i + 1 < $len && $val[$i + 1] === "\xA0") {
				$nbsp++;
				$i += 2;
			} else {
				$done = true;
				break;
			}
		}
		if ($i > 0) {
			$node->nodeValue = substr($val, $i);
		}
		if ($node->nodeValue !== '' && !$done) {
			$done = true;
		}
		return;
	}
	if ($node instanceof DOMElement) {
		$tag = strtolower($node->nodeName);
		if (in_array($tag, array('img', 'hr', 'table', 'a'), true)) {
			$done = true;
			return;
		}
		if ($tag === 'br') {
			return;
		}
		$children = array();
		foreach ($node->childNodes as $ch) {
			$children[] = $ch;
		}
		foreach ($children as $ch) {
			_mo_tkk1_fmt_consume_leading_ws($ch, $tabs, $nbsp, $done);
			if ($ch instanceof DOMText && $ch->nodeValue === '') {
				$node->removeChild($ch);
			} elseif ($ch instanceof DOMElement && !$ch->hasChildNodes() && !in_array(strtolower($ch->nodeName), array('img', 'br', 'hr'), true)) {
				$node->removeChild($ch);
			}
			if ($done) break;
		}
	}
}

function _mo_tkk1_fmt_split_br_into_paragraphs(DOMDocument $dom, DOMElement $block) {
	$paras = array();
	$cur_p = $dom->createElement('p');
	if ($block->hasAttribute('style')) {
		$cur_p->setAttribute('style', $block->getAttribute('style'));
	}
	if ($block->hasAttribute('align')) {
		$cur_p->setAttribute('align', $block->getAttribute('align'));
	}
	if ($block->hasAttribute('class')) {
		$cur_p->setAttribute('class', $block->getAttribute('class'));
	}

	$walk = function (DOMNode $node, array $wrappers) use (&$walk, $dom, &$paras, &$cur_p, $block) {
		if ($node instanceof DOMElement && strtolower($node->nodeName) === 'br') {
			$paras[] = $cur_p;
			$cur_p = $dom->createElement('p');
			if ($block->hasAttribute('style')) {
				$cur_p->setAttribute('style', $block->getAttribute('style'));
			}
			if ($block->hasAttribute('align')) {
				$cur_p->setAttribute('align', $block->getAttribute('align'));
			}
			if ($block->hasAttribute('class')) {
				$cur_p->setAttribute('class', $block->getAttribute('class'));
			}
			return;
		}
		if ($node instanceof DOMElement && in_array(strtolower($node->nodeName), array('strong', 'b', 'em', 'i', 'u', 'span', 'font'), true)) {
			$has_br = false;
			foreach ($node->getElementsByTagName('br') as $b) {
				$has_br = true;
				break;
			}
			if ($has_br) {
				$wrappers[] = $node;
				$children = array();
				foreach ($node->childNodes as $ch) $children[] = $ch;
				foreach ($children as $ch) {
					$walk($ch, $wrappers);
				}
				return;
			}
		}
		$cloned = $node->cloneNode(true);
		$target = $cur_p;
		for ($i = count($wrappers) - 1; $i >= 0; $i--) {
			$w = $dom->createElement(strtolower($wrappers[$i]->nodeName) === 'b' ? 'strong' : strtolower($wrappers[$i]->nodeName));
			foreach ($wrappers[$i]->attributes as $attr) {
				$w->setAttribute($attr->nodeName, $attr->nodeValue);
			}
			$w->appendChild($cloned);
			$cloned = $w;
		}
		$target->appendChild($cloned);
	};

	$children = array();
	foreach ($block->childNodes as $ch) $children[] = $ch;
	foreach ($children as $ch) {
		$walk($ch, array());
	}
	$paras[] = $cur_p;
	return $paras;
}

function _mo_tkk1_fmt_finalize_paragraph(DOMElement $p) {
	_mo_tkk1_fmt_strip_trailing_brs($p);

	$orig_style = $p->hasAttribute('style') ? $p->getAttribute('style') : '';
	$orig_align = $p->hasAttribute('align') ? strtolower(trim($p->getAttribute('align'))) : '';
	if ($orig_align === '') {
		$orig_align = strtolower(_mo_tkk1_fmt_get_style_prop($orig_style, 'text-align'));
	}
	$orig_tj     = strtolower(_mo_tkk1_fmt_get_style_prop($orig_style, 'text-justify'));
	$orig_indent = _mo_tkk1_fmt_get_style_prop($orig_style, 'text-indent');
	$orig_cls    = $p->hasAttribute('class') ? preg_split('/\s+/', trim($p->getAttribute('class'))) : array();
	$kept_cls    = array();
	foreach ((array)$orig_cls as $cname) {
		if ($cname === 'mo-justify-normal' || $cname === 'mo-thai-dist') {
			$kept_cls[$cname] = $cname;
		}
	}

	$tabs = 0;
	$nbsp = 0;
	$done = false;
	$children = array();
	foreach ($p->childNodes as $ch) $children[] = $ch;
	foreach ($children as $ch) {
		_mo_tkk1_fmt_consume_leading_ws($ch, $tabs, $nbsp, $done);
		if ($ch instanceof DOMText && $ch->nodeValue === '') {
			$p->removeChild($ch);
		} elseif ($ch instanceof DOMElement && !$ch->hasChildNodes() && !in_array(strtolower($ch->nodeName), array('img', 'br', 'hr'), true)) {
			$p->removeChild($ch);
		}
		if ($done) break;
	}

	_mo_tkk1_fmt_clean_inline_tree($p);
	if (!_mo_tkk1_fmt_node_has_visible_content($p)) {
		return false;
	}

	$p->removeAttribute('align');
	$styles = array();
	if (in_array($orig_align, array('left', 'center', 'right', 'justify'), true)) {
		$styles[] = 'text-align: ' . $orig_align . ';';
		if ($orig_align === 'justify' && in_array($orig_tj, array('inter-word', 'inter-character', 'distribute', 'auto'), true)) {
			$styles[] = 'text-justify: ' . $orig_tj . ';';
		} elseif ($orig_align === 'justify' && isset($kept_cls['mo-justify-normal'])) {
			$styles[] = 'text-justify: inter-word;';
		}
	}
	if ($orig_align !== 'center' && $orig_align !== 'right') {
		if ($tabs >= 4) {
			$styles[] = 'text-indent: 3.75cm;';
		} elseif ($tabs >= 1 || $nbsp >= 4) {
			$styles[] = 'text-indent: 2.5cm;';
		} elseif ($orig_indent !== '' && $orig_indent !== '0' && $orig_indent !== '0cm' && $orig_indent !== '0px') {
			$styles[] = 'text-indent: ' . $orig_indent . ';';
		}
	}
	if (!empty($kept_cls)) {
		$p->setAttribute('class', implode(' ', $kept_cls));
	} elseif ($p->hasAttribute('class')) {
		$p->removeAttribute('class');
	}
	if (!empty($styles)) {
		$p->setAttribute('style', implode(' ', $styles));
	} else {
		$p->removeAttribute('style');
	}
	return true;
}

/**
 * แปลง HTML บันทึกข้อความรูปแบบเก่า (div/white-space:pre/font-size:medium)
 * ให้เป็นย่อหน้า <p style="text-indent: 2.5cm;"> ที่เป็นระเบียบตอนแสดงผลและพิมพ์
 */
function mo_tkk1_format_legacy_html($html) {
	if (!is_string($html) || trim($html) === '') {
		return (string)$html;
	}
	$needs_format = (
		stripos($html, 'white-space') !== false
		|| strpos($html, "\t") !== false
		|| stripos($html, '<div') !== false
		|| preg_match('/font-size\s*:\s*(?:xx-small|x-small|small|medium|large|x-large|xx-large|\d+(?:\.\d+)?px)/i', $html)
		|| stripos($html, 'THSarabunNew') !== false
	);
	if (!$needs_format || !class_exists('DOMDocument')) {
		return $html;
	}

	$prev_err = libxml_use_internal_errors(true);
	$dom = new DOMDocument('1.0', 'UTF-8');
	$wrapped = '<?xml encoding="utf-8" ?><div id="__mo_root__">' . $html . '</div>';
	$loaded = @$dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
	libxml_clear_errors();
	libxml_use_internal_errors($prev_err);
	if (!$loaded) {
		return $html;
	}

	$root = $dom->getElementById('__mo_root__');
	if (!$root) {
		return $html;
	}

	// Flatten nested wrapper <div>s outside <table>/<ul>/<ol>
	$block_tags = array('p', 'div', 'table', 'ul', 'ol', 'blockquote', 'hr', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6');
	$flatten_divs = function (DOMElement $container) use (&$flatten_divs, $block_tags) {
		$changed = true;
		while ($changed) {
			$changed = false;
			$children = array();
			foreach ($container->childNodes as $ch) $children[] = $ch;
			foreach ($children as $ch) {
				if (!($ch instanceof DOMElement)) continue;
				$tag = strtolower($ch->nodeName);
				if ($tag === 'div') {
					$has_block_child = false;
					foreach ($ch->childNodes as $gch) {
						if ($gch instanceof DOMElement && in_array(strtolower($gch->nodeName), $block_tags, true)) {
							$has_block_child = true;
							break;
						}
					}
					if ($has_block_child) {
						_mo_tkk1_fmt_unwrap_node($ch);
						$changed = true;
						break;
					}
				}
			}
		}
	};
	$flatten_divs($root);

	$out_nodes = array();
	$children = array();
	foreach ($root->childNodes as $ch) $children[] = $ch;

	foreach ($children as $ch) {
		if ($ch instanceof DOMText) {
			$txt = str_replace(array("\xC2\xA0", "\t", "\r", "\n", ' '), '', $ch->nodeValue);
			if ($txt !== '') {
				$p = $dom->createElement('p');
				$p->appendChild($ch->cloneNode(true));
				if (_mo_tkk1_fmt_finalize_paragraph($p)) {
					$out_nodes[] = $p;
				}
			}
			continue;
		}
		if (!($ch instanceof DOMElement)) continue;
		$tag = strtolower($ch->nodeName);

		if (in_array($tag, array('table', 'ul', 'ol', 'blockquote', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6'), true)) {
			_mo_tkk1_fmt_clean_inline_tree($ch);
			$out_nodes[] = $ch;
			continue;
		}
		if ($tag === 'hr') {
			$out_nodes[] = $ch;
			continue;
		}

		if ($tag === 'div' || $tag === 'p') {
			$inner_html = $dom->saveHTML($ch);
			$has_pre_or_tab = (stripos($inner_html, 'white-space') !== false || strpos($inner_html, "\t") !== false);
			$has_br = ($ch->getElementsByTagName('br')->length > 0);
			if ($has_br && $has_pre_or_tab) {
				$split_ps = _mo_tkk1_fmt_split_br_into_paragraphs($dom, $ch);
				foreach ($split_ps as $sp) {
					if (_mo_tkk1_fmt_finalize_paragraph($sp)) {
						$out_nodes[] = $sp;
					}
				}
			} else {
				$p = ($tag === 'div') ? _mo_tkk1_fmt_rename_tag($ch, 'p') : $ch;
				if (_mo_tkk1_fmt_finalize_paragraph($p)) {
					$out_nodes[] = $p;
				}
			}
			continue;
		}

		$p = $dom->createElement('p');
		$p->appendChild($ch->cloneNode(true));
		if (_mo_tkk1_fmt_finalize_paragraph($p)) {
			$out_nodes[] = $p;
		}
	}

	$result = '';
	foreach ($out_nodes as $node) {
		$result .= $dom->saveHTML($node) . "\n";
	}
	$result = trim($result);

	$orig_has_content = (trim(strip_tags(str_replace('&nbsp;', '', $html))) !== '' || stripos($html, '<img') !== false);
	if ($orig_has_content && $result === '') {
		return $html;
	}
	return $result !== '' ? $result : $html;
}
