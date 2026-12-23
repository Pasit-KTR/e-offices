/**
 * E-Office Thai Distributed Justification & Thai Line-Break Helper
 * - Cleans stray single &nbsp; between words (display-only) and glues common Thai abbreviations with Word Joiner (\u2060)
 * - Provides MS Word-style Thai Distributed alignment on Chrome / Brave / Edge / Safari (and for Shift+Enter <br> lines on all browsers)
 * - Supports BOTH display/print pages AND live editing inside TinyMCE (non-destructive: stripped before save/copy, preserves caret & undo)
 */
(function () {
	'use strict';

	if (window.__moThaiJustifyLoaded) return;
	window.__moThaiJustifyLoaded = true;

	var NATIVE_INTER_CHAR = (function () {
		try {
			return !!(window.CSS && typeof window.CSS.supports === 'function' && window.CSS.supports('text-justify', 'inter-character'));
		} catch (e) {
			return false;
		}
	})();

	var HAS_SEGMENTER = (typeof Intl !== 'undefined' && typeof Intl.Segmenter === 'function');
	var GRAPHEME_SEG = HAS_SEGMENTER ? new Intl.Segmenter('th', { granularity: 'grapheme' }) : null;
	var ORIG_HTML = (typeof WeakMap !== 'undefined') ? new WeakMap() : null;
	var THAI_RE = /[\u0E01-\u0E5B]/;
	var ABBR_RE = /(พ\.\s*ศ\.|ร\.\s*ร\.|ม\.\s*ป\.\s*ป\.|ก\.\s*ค\.\s*ศ\.|อ\.\s*ก\.\s*ค\.\s*ศ\.|พ\.\s*ร\.\s*บ\.|สพม\.|สพฐ\.|ผอ\.|ต\.|อ\.|จ\.)/g;

	function getGraphemeOffsets(str) {
		var offsets = [0];
		if (!str) return offsets;
		if (GRAPHEME_SEG) {
			var it = GRAPHEME_SEG.segment(str);
			for (var item of it) {
				var end = item.index + item.segment.length;
				if (end > offsets[offsets.length - 1]) offsets.push(end);
			}
			return offsets;
		}
		var i = 0;
		var len = str.length;
		while (i < len) {
			i++;
			while (i < len && /[\u0E31\u0E34-\u0E3A\u0E47-\u0E4E\u200B-\u200D\u2060\uFE00-\uFE0F]/.test(str.charAt(i))) {
				i++;
			}
			offsets.push(i);
		}
		return offsets;
	}

	function cleanDisplayTextNodes(doc, root) {
		var walker = doc.createTreeWalker(root, NodeFilter.SHOW_TEXT, null);
		var nodes = [];
		var cur;
		while ((cur = walker.nextNode())) nodes.push(cur);
		for (var i = 0; i < nodes.length; i++) {
			var tn = nodes[i];
			var val = tn.nodeValue || '';
			if (!val) continue;
			var orig = val;
			if (val.indexOf('\u00A0') !== -1) {
				var parent = tn.parentNode;
				var isOnlyNbsp = !!(parent && parent.childNodes.length === 1 && val === '\u00A0');
				if (!isOnlyNbsp) {
					val = val.replace(/\u00A0+/g, function (m) {
						return m.length === 1 ? ' ' : ' ' + m.slice(1);
					});
				}
			}
			if (val.indexOf('.') !== -1 && THAI_RE.test(val)) {
				val = val.replace(ABBR_RE, function (m) {
					return m.replace(/\s+/g, '').replace(/\./g, '\u2060.\u2060').replace(/\u2060+$/, '');
				});
			}
			if (val !== orig) tn.nodeValue = val;
		}
	}

	function unwrapTdRuns(root) {
		var runs = root.querySelectorAll('span.mo-td-run');
		for (var i = runs.length - 1; i >= 0; i--) {
			var sp = runs[i];
			var par = sp.parentNode;
			if (!par) continue;
			while (sp.firstChild) {
				par.insertBefore(sp.firstChild, sp);
			}
			par.removeChild(sp);
		}
		if (root.normalize) root.normalize();
	}

	function hasAncestorAlignOverride(el, rootBoundary) {
		var p = el.parentNode;
		while (p && p.nodeType === 1 && p !== rootBoundary) {
			if (p.classList && (p.classList.contains('mo-justify-normal') || p.classList.contains('tkk1-center') ||
				p.classList.contains('text-center') || p.classList.contains('text-end') || p.classList.contains('text-start'))) {
				return true;
			}
			var pTa = (p.style && p.style.textAlign ? p.style.textAlign : '').trim().toLowerCase();
			var pAttr = (p.getAttribute('align') || '').trim().toLowerCase();
			var eff = pTa || pAttr;
			if (eff === 'left' || eff === 'center' || eff === 'right') return true;
			p = p.parentNode;
		}
		return false;
	}

	function isEligibleDisplayBlock(el) {
		if (!el || el.nodeType !== 1) return false;
		if (el.closest && el.closest('[contenteditable="true"], .tox-tinymce, .noprint, .no-print, .mo-no-print')) return false;
		if (el.classList.contains('mo-justify-normal') || el.classList.contains('tkk1-center') ||
			el.classList.contains('text-center') || el.classList.contains('text-end') || el.classList.contains('text-start')) {
			return false;
		}
		var explicitThaiDist = el.classList.contains('mo-thai-dist') ||
			el.classList.contains('tkk6-indent') ||
			el.classList.contains('app-indent') ||
			el.classList.contains('nola-indent') ||
			el.classList.contains('mo-doc-indent');

		var inlineTa = (el.style && el.style.textAlign ? el.style.textAlign : '').trim().toLowerCase();
		var attrAlign = (el.getAttribute('align') || '').trim().toLowerCase();
		if (inlineTa === 'left' || inlineTa === 'center' || inlineTa === 'right') return false;
		if (!inlineTa && (attrAlign === 'left' || attrAlign === 'center' || attrAlign === 'right')) return false;
		var inlineTj = (el.style && el.style.textJustify ? el.style.textJustify : '').trim().toLowerCase();
		if (inlineTj === 'inter-word' || inlineTj === 'auto') return false;

		var memoCell = el.closest ? el.closest('.mo-memo-body') : null;
		if (memoCell) {
			if (memoCell.classList.contains('tkk1-center')) return false;
			var mAlign = (memoCell.getAttribute('align') || '').trim().toLowerCase();
			if (mAlign === 'center' || mAlign === 'right') return false;
		}
		if (!explicitThaiDist && !inlineTa && !attrAlign && hasAncestorAlignOverride(el, memoCell || document.body)) {
			return false;
		}

		if (!explicitThaiDist && el.closest) {
			var innerTd = el.closest('.mo-memo-body table td, .mo-memo-body table th');
			if (innerTd) return false;
		}

		if (el.querySelector('table, p, div, ul, ol, li, hr, h1, h2, h3, h4, h5, h6, blockquote, img, svg, input, select, textarea, button')) {
			return false;
		}

		var txt = (el.textContent || '').trim();
		if (txt.length < 4 || !THAI_RE.test(txt)) return false;
		if (el.offsetWidth < 120) return false;
		return true;
	}

	function isEligibleEditorBlock(el, edBody) {
		if (!el || el.nodeType !== 1) return false;
		if (el.classList.contains('mo-justify-normal')) return false;
		var inCell = !!(el.closest && el.closest('td, th'));
		var explicitThaiDist = el.classList.contains('mo-thai-dist');

		var inlineTa = (el.style && el.style.textAlign ? el.style.textAlign : '').trim().toLowerCase();
		var attrAlign = (el.getAttribute('align') || '').trim().toLowerCase();
		if (inlineTa === 'left' || inlineTa === 'center' || inlineTa === 'right') return false;
		if (!inlineTa && (attrAlign === 'left' || attrAlign === 'center' || attrAlign === 'right')) return false;
		var inlineTj = (el.style && el.style.textJustify ? el.style.textJustify : '').trim().toLowerCase();
		if (inlineTj === 'inter-word' || inlineTj === 'auto') return false;

		if (!explicitThaiDist && !inlineTa && !attrAlign && hasAncestorAlignOverride(el, edBody || null)) {
			return false;
		}
		if (/^H[1-6]$/.test(el.nodeName) && !explicitThaiDist && !(inlineTa === 'justify' && inlineTj !== 'inter-word' && inlineTj !== 'auto')) {
			return false;
		}
		if (inCell && !explicitThaiDist && inlineTj !== 'inter-character' && inlineTj !== 'distribute') {
			return false;
		}

		if (el.querySelector('table, p, div, ul, ol, li, hr, h1, h2, h3, h4, h5, h6, blockquote, img, svg, input, select, textarea, button')) {
			return false;
		}

		var txt = (el.textContent || '').trim();
		if (txt.length < 4 || !THAI_RE.test(txt)) return false;
		if (el.offsetWidth < 120) return false;
		return true;
	}

	function collectPositions(doc, el) {
		var points = [];
		var hardBreaks = {};
		var walker = doc.createTreeWalker(el, NodeFilter.SHOW_TEXT | NodeFilter.SHOW_ELEMENT, null);
		var n;
		while ((n = walker.nextNode())) {
			if (n.nodeType === 1) {
				if (n.nodeName === 'BR') {
					var isBogus = (n.getAttribute('data-mce-bogus') === '1');
					if (!isBogus && points.length > 0) {
						hardBreaks[points.length - 1] = true;
					}
				}
				continue;
			}
			var val = n.nodeValue || '';
			if (!val) continue;
			var offs = getGraphemeOffsets(val);
			for (var i = 0; i < offs.length - 1; i++) {
				points.push({
					node: n,
					start: offs[i],
					end: offs[i + 1],
					ch: val.slice(offs[i], offs[i + 1])
				});
			}
		}
		return { points: points, hardBreaks: hardBreaks };
	}

	function getPointRect(range, pt) {
		range.setStart(pt.node, pt.start);
		range.setEnd(pt.node, pt.end);
		var rects = range.getClientRects();
		if (!rects || !rects.length) return null;
		for (var i = 0; i < rects.length; i++) {
			if (rects[i].height > 0) return rects[i];
		}
		return rects[0];
	}

	function getLineTop(rect) {
		return rect ? (rect.top + rect.bottom) * 0.5 : 0;
	}

	function detectLines(doc, points, hardBreaks) {
		var lines = [];
		var n = points.length;
		if (n === 0) return lines;

		var range = doc.createRange();
		var idx = 0;

		while (idx < n) {
			while (idx < n && /^\s+$/.test(points[idx].ch)) {
				var wr = getPointRect(range, points[idx]);
				if (wr && wr.width > 0) break;
				idx++;
			}
			if (idx >= n) break;

			var firstRect = null;
			while (idx < n && !firstRect) {
				firstRect = getPointRect(range, points[idx]);
				if (!firstRect) idx++;
			}
			if (idx >= n || !firstRect) break;

			var baseY = getLineTop(firstRect);
			var lineHeightTol = Math.max(4, firstRect.height * 0.45);

			var maxEnd = n - 1;
			for (var hb = idx; hb < n; hb++) {
				if (hardBreaks[hb]) {
					maxEnd = hb;
					break;
				}
			}

			var lo = idx;
			var hi = maxEnd;
			var best = idx;
			while (lo <= hi) {
				var mid = (lo + hi) >> 1;
				var mr = getPointRect(range, points[mid]);
				if (!mr) {
					var found = false;
					for (var d = 1; d <= 3; d++) {
						if (mid - d >= lo) {
							mr = getPointRect(range, points[mid - d]);
							if (mr) { found = true; break; }
						}
						if (mid + d <= hi) {
							mr = getPointRect(range, points[mid + d]);
							if (mr) { found = true; break; }
						}
					}
					if (!found) {
						hi = mid - 1;
						continue;
					}
				}
				var y = getLineTop(mr);
				if (Math.abs(y - baseY) <= lineHeightTol) {
					best = mid;
					lo = mid + 1;
				} else if (y > baseY + lineHeightTol) {
					hi = mid - 1;
				} else {
					lo = mid + 1;
				}
			}

			var endIdx = best;
			while (endIdx > idx && /^\s+$/.test(points[endIdx].ch)) {
				endIdx--;
			}

			var isHardEnd = !!hardBreaks[best];
			lines.push({
				startIdx: idx,
				endIdx: endIdx,
				rawEndIdx: best,
				isHardEnd: isHardEnd
			});

			idx = best + 1;
		}
		return lines;
	}

	function justifyBlockCore(doc, win, el, opts) {
		var isEditor = !!(opts && opts.isEditor);
		var hasRealBr = false;
		var brList = el.querySelectorAll('br');
		for (var bi0 = 0; bi0 < brList.length; bi0++) {
			if (brList[bi0].getAttribute('data-mce-bogus') !== '1') {
				hasRealBr = true;
				break;
			}
		}

		if (NATIVE_INTER_CHAR && !hasRealBr) return false;

		el.classList.add('mo-td-measuring');
		var pRect = el.getBoundingClientRect();
		var cs = win.getComputedStyle(el);
		var padRight = parseFloat(cs.paddingRight) || 0;
		var borderRight = parseFloat(cs.borderRightWidth) || 0;
		var targetRight = pRect.right - padRight - borderRight;
		var origHeight = pRect.height;

		var collected = collectPositions(doc, el);
		var points = collected.points;
		var hardBreaks = collected.hardBreaks;
		var lines = detectLines(doc, points, hardBreaks);

		if (lines.length === 0 || (lines.length === 1 && !lines[0].isHardEnd)) {
			el.classList.remove('mo-td-measuring');
			return false;
		}

		var range = doc.createRange();
		var lineSpecs = [];

		for (var li = 0; li < lines.length; li++) {
			var ln = lines[li];
			var isLastLine = (li === lines.length - 1);
			// Justify all wrapped lines AND any line explicitly broken with Shift+Enter (<br>)
			if (isLastLine && !ln.isHardEnd) continue;
			if (ln.endIdx <= ln.startIdx + 1) continue;

			var firstR = getPointRect(range, points[ln.startIdx]);
			var lastR = getPointRect(range, points[ln.endIdx]);
			if (!firstR || !lastR) continue;

			var lineWidth = lastR.right - firstR.left;
			var extra = targetRight - lastR.right;

			var maxExtraRatio = ln.isHardEnd ? 0.90 : 0.42;
			if (extra <= 0.6 || lineWidth <= 0 || extra > lineWidth * maxExtraRatio) continue;

			var spaces = 0;
			var totalClusters = (ln.endIdx - ln.startIdx + 1);
			for (var pi = ln.startIdx; pi < ln.endIdx; pi++) {
				if (/^\s+$/.test(points[pi].ch)) spaces++;
			}
			var gaps = totalClusters - 1;
			if (gaps < 2) continue;

			var weightSpaces = 1.8;
			var denom = gaps + (spaces * weightSpaces);
			var ls = extra / denom;
			var ws = spaces > 0 ? (ls * weightSpaces) : 0;

			var maxLs = ln.isHardEnd ? 6.0 : 2.2;
			var maxWs = ln.isHardEnd ? 10.0 : 5.0;
			if (ls > maxLs) {
				ls = maxLs;
				if (spaces > 0) {
					ws = Math.min(maxWs, Math.max(0, (extra - gaps * ls) / spaces));
				} else {
					ws = 0;
				}
			}

			var runEndIdx = ln.endIdx - 1;
			if (runEndIdx < ln.startIdx) continue;

			var segs = [];
			var curNode = points[ln.startIdx].node;
			var curStart = points[ln.startIdx].start;
			var curEnd = points[ln.startIdx].end;
			for (var ri = ln.startIdx + 1; ri <= runEndIdx; ri++) {
				var p = points[ri];
				if (p.node === curNode && p.start === curEnd) {
					curEnd = p.end;
				} else {
					segs.push({ node: curNode, start: curStart, end: curEnd });
					curNode = p.node;
					curStart = p.start;
					curEnd = p.end;
				}
			}
			segs.push({ node: curNode, start: curStart, end: curEnd });

			lineSpecs.push({
				segs: segs,
				ls: ls,
				ws: ws
			});
		}

		if (!lineSpecs.length) {
			el.classList.remove('mo-td-measuring');
			return false;
		}

		var appliedSpansByLine = [];
		for (var si = lineSpecs.length - 1; si >= 0; si--) {
			var spec = lineSpecs[si];
			var createdSpans = [];
			for (var gi = spec.segs.length - 1; gi >= 0; gi--) {
				var seg = spec.segs[gi];
				var tn = seg.node;
				if (!tn || !tn.parentNode || seg.end > tn.nodeValue.length || seg.start >= seg.end) continue;
				if (seg.end < tn.nodeValue.length) {
					tn.splitText(seg.end);
				}
				var targetNode = seg.start > 0 ? tn.splitText(seg.start) : tn;
				var sp = doc.createElement('span');
				sp.className = 'mo-td-run';
				if (isEditor) {
					sp.setAttribute('data-mce-bogus', '1');
				}
				sp.style.letterSpacing = spec.ls.toFixed(3) + 'px';
				if (spec.ws > 0.01) {
					sp.style.wordSpacing = spec.ws.toFixed(3) + 'px';
				}
				targetNode.parentNode.insertBefore(sp, targetNode);
				sp.appendChild(targetNode);
				createdSpans.push(sp);
			}
			appliedSpansByLine.push({ spans: createdSpans, ls: spec.ls, ws: spec.ws });
		}

		var heightAfter = el.getBoundingClientRect().height;
		if (heightAfter > origHeight + 3) {
			var factors = [0.92, 0.82, 0.68, 0];
			for (var fi = 0; fi < factors.length; fi++) {
				var f = factors[fi];
				for (var ai = 0; ai < appliedSpansByLine.length; ai++) {
					var entry = appliedSpansByLine[ai];
					for (var bi = 0; bi < entry.spans.length; bi++) {
						var sEl = entry.spans[bi];
						if (f === 0) {
							sEl.style.letterSpacing = '';
							sEl.style.wordSpacing = '';
						} else {
							sEl.style.letterSpacing = (entry.ls * f).toFixed(3) + 'px';
							if (entry.ws > 0.01) sEl.style.wordSpacing = (entry.ws * f).toFixed(3) + 'px';
						}
					}
				}
				if (el.getBoundingClientRect().height <= origHeight + 3) break;
			}
		}

		el.classList.remove('mo-td-measuring');
		el.classList.add('mo-td-applied');
		return true;
	}

	function applyThaiDistributedToDisplayBlock(el) {
		if (!ORIG_HTML) return;
		if (!ORIG_HTML.has(el)) {
			ORIG_HTML.set(el, el.innerHTML);
		} else {
			el.innerHTML = ORIG_HTML.get(el);
		}
		el.classList.remove('mo-td-applied');
		cleanDisplayTextNodes(document, el);
		justifyBlockCore(document, window, el, { isEditor: false });
	}

	function runAll(root) {
		var scope = root || document;
		var selector = '.mo-thai-dist, .mo-memo-body p, .mo-memo-body > div, .mo-memo-body li, .tkk6-indent, .app-indent, .nola-indent, .mo-doc-indent';
		var list = scope.querySelectorAll(selector);
		if (!list || !list.length) return;
		var seen = (typeof Set !== 'undefined') ? new Set() : null;
		for (var i = 0; i < list.length; i++) {
			var el = list[i];
			if (seen) {
				if (seen.has(el)) continue;
				seen.add(el);
			}
			if (!isEligibleDisplayBlock(el)) continue;
			try {
				applyThaiDistributedToDisplayBlock(el);
			} catch (err) {
				el.classList.remove('mo-td-measuring');
			}
		}
	}

	/* =========================================================================
	 * Live Thai Distributed inside TinyMCE Editor (non-destructive, caret-safe)
	 * ========================================================================= */
	function countNodeUnits(node) {
		if (!node) return 0;
		if (node.nodeType === 3) return (node.nodeValue || '').length;
		if (node.nodeType === 1) {
			if (node.nodeName === 'BR') return 1;
			var sum = 0;
			for (var i = 0; i < node.childNodes.length; i++) {
				sum += countNodeUnits(node.childNodes[i]);
			}
			return sum;
		}
		return 0;
	}

	function getCaretLinearPos(root, container, offset) {
		var total = 0;
		var found = false;
		function walk(n) {
			if (found || !n) return;
			if (n === container) {
				if (n.nodeType === 3) {
					total += offset;
				} else if (n.nodeType === 1) {
					var lim = Math.min(offset, n.childNodes.length);
					for (var k = 0; k < lim; k++) {
						total += countNodeUnits(n.childNodes[k]);
					}
				}
				found = true;
				return;
			}
			if (n.nodeType === 3) {
				total += (n.nodeValue || '').length;
			} else if (n.nodeType === 1) {
				if (n.nodeName === 'BR') {
					total += 1;
				} else {
					for (var i = 0; i < n.childNodes.length; i++) {
						walk(n.childNodes[i]);
						if (found) return;
					}
				}
			}
		}
		walk(root);
		return found ? total : -1;
	}

	function locateLinearPos(root, targetPos) {
		if (targetPos < 0) return null;
		var acc = 0;
		var res = null;

		function walk(n) {
			if (res || !n) return;
			if (n.nodeType === 3) {
				var len = (n.nodeValue || '').length;
				if (targetPos <= acc + len) {
					res = { node: n, offset: targetPos - acc };
					return;
				}
				acc += len;
			} else if (n.nodeType === 1) {
				if (n.nodeName === 'BR') {
					var par = n.parentNode;
					var idx = Array.prototype.indexOf.call(par.childNodes, n);
					if (targetPos === acc) {
						res = { node: par, offset: idx };
						return;
					}
					acc += 1;
					if (targetPos === acc) {
						var nxt = n.nextSibling;
						if (nxt && nxt.nodeType === 3) {
							res = { node: nxt, offset: 0 };
						} else {
							res = { node: par, offset: idx + 1 };
						}
						return;
					}
				} else {
					for (var i = 0; i < n.childNodes.length; i++) {
						walk(n.childNodes[i]);
						if (res) return;
					}
				}
			}
		}

		walk(root);
		if (!res) {
			res = { node: root, offset: root.childNodes.length };
		}
		return res;
	}

	function restoreCaretLinearPos(doc, win, root, targetPos) {
		var pt = locateLinearPos(root, targetPos);
		if (!pt) return;
		var rng = doc.createRange();
		rng.setStart(pt.node, pt.offset);
		rng.collapse(true);
		var sel = win.getSelection();
		if (sel) {
			sel.removeAllRanges();
			sel.addRange(rng);
		}
	}

	function saveSelectionLinear(doc, win, body) {
		var sel = win.getSelection();
		var rng = (sel && sel.rangeCount > 0) ? sel.getRangeAt(0) : null;
		if (!rng || !body) return null;
		var findOwnerBlk = function (node) {
			var cur = node && node.nodeType === 3 ? node.parentNode : node;
			while (cur && cur !== body) {
				if (cur.nodeType === 1 && /^(P|DIV|LI|TD|TH|H[1-6]|BLOCKQUOTE)$/i.test(cur.nodeName)) {
					return cur;
				}
				cur = cur.parentNode;
			}
			return null;
		};
		var sBlk = findOwnerBlk(rng.startContainer);
		var eBlk = findOwnerBlk(rng.endContainer);
		if (!sBlk && !eBlk) return null;
		return {
			collapsed: rng.collapsed,
			sBlk: sBlk,
			sPos: sBlk ? getCaretLinearPos(sBlk, rng.startContainer, rng.startOffset) : -1,
			eBlk: eBlk,
			ePos: eBlk ? getCaretLinearPos(eBlk, rng.endContainer, rng.endOffset) : -1
		};
	}

	function restoreSelectionLinear(doc, win, saved) {
		if (!saved || !saved.sBlk || saved.sPos < 0) return;
		var sp = locateLinearPos(saved.sBlk, saved.sPos);
		if (!sp) return;
		var rng = doc.createRange();
		rng.setStart(sp.node, sp.offset);
		if (saved.collapsed || !saved.eBlk || saved.ePos < 0) {
			rng.collapse(true);
		} else {
			var ep = locateLinearPos(saved.eBlk, saved.ePos);
			if (ep) rng.setEnd(ep.node, ep.offset);
		}
		var sel = win.getSelection();
		if (sel) {
			sel.removeAllRanges();
			sel.addRange(rng);
		}
	}

	function attachTinyMCE(ed) {
		if (!ed || ed.__moThaiDistAttached) return;
		ed.__moThaiDistAttached = true;

		var isComposing = false;
		var timer = null;
		var isRunning = false;

		// Ensure no temporary .mo-td-run spans or .mo-td-* classes ever leak into saved HTML
		ed.on('PreProcess', function (e) {
			if (!e || !e.node) return;
			try {
				unwrapTdRuns(e.node);
				var dirty = e.node.querySelectorAll('.mo-td-applied, .mo-td-measuring');
				for (var i = 0; i < dirty.length; i++) {
					dirty[i].classList.remove('mo-td-applied');
					dirty[i].classList.remove('mo-td-measuring');
					if ((dirty[i].getAttribute('class') || '').trim() === '') {
						dirty[i].removeAttribute('class');
					}
				}
			} catch (err) {}
		});

		ed.on('init', function () {
			try {
				if (ed.serializer && typeof ed.serializer.addNodeFilter === 'function') {
					ed.serializer.addNodeFilter('span', function (nodes) {
						for (var i = 0; i < nodes.length; i++) {
							var cls = nodes[i].attr('class') || '';
							if (cls.indexOf('mo-td-run') !== -1) {
								nodes[i].unwrap();
							}
						}
					});
				}
			} catch (err) {}

			var edBody = ed.getBody();
			if (edBody) {
				edBody.addEventListener('compositionstart', function () { isComposing = true; });
				edBody.addEventListener('compositionend', function () {
					isComposing = false;
					scheduleEditorRefresh(120);
				});
			}
			scheduleEditorRefresh(80);
			var doc = ed.getDoc();
			if (doc && doc.fonts && doc.fonts.ready) {
				doc.fonts.ready.then(function () { scheduleEditorRefresh(60); });
			}
		});

		function stripBlockRuns(blk) {
			if (!blk || !blk.parentNode) return false;
			var hadRuns = !!blk.querySelector('span.mo-td-run') ||
				blk.classList.contains('mo-td-applied') ||
				blk.classList.contains('mo-td-measuring');
			if (!hadRuns) return false;
			unwrapTdRuns(blk);
			blk.classList.remove('mo-td-applied');
			blk.classList.remove('mo-td-measuring');
			return true;
		}

		function refreshBlocks(onlyBlock) {
			if (isRunning || isComposing || !ed || ed.destroyed) return;
			var doc = ed.getDoc();
			var win = ed.getWin();
			var body = ed.getBody();
			if (!doc || !win || !body) return;

			var sel = win.getSelection();
			var activeRng = (sel && sel.rangeCount > 0) ? sel.getRangeAt(0) : null;
			var hasRangeSel = !!(activeRng && !activeRng.collapsed);

			isRunning = true;
			try {
				ed.undoManager.ignore(function () {
					var targets = onlyBlock ? [onlyBlock] : body.querySelectorAll('p, div, li, h1, h2, h3, h4, h5, h6');
					if (hasRangeSel) {
						// While user is highlighting text, still clean up any block whose alignment switched away from Thai Distributed
						var needClean = [];
						for (var ci = 0; ci < targets.length; ci++) {
							var cb = targets[ci];
							if (!cb || !cb.parentNode) continue;
							var cbHasRuns = !!cb.querySelector('span.mo-td-run') || cb.classList.contains('mo-td-applied');
							if (cbHasRuns && !isEligibleEditorBlock(cb, body)) {
								needClean.push(cb);
							}
						}
						if (needClean.length) {
							var savedSel = saveSelectionLinear(doc, win, body);
							for (var ui = 0; ui < needClean.length; ui++) {
								stripBlockRuns(needClean[ui]);
							}
							restoreSelectionLinear(doc, win, savedSel);
						}
						return;
					}

					for (var i = 0; i < targets.length; i++) {
						var blk = targets[i];
						if (!blk || !blk.parentNode) continue;

						var hasCaret = !!(activeRng && blk.contains(activeRng.startContainer));
						var savedPos = -1;
						if (hasCaret) {
							savedPos = getCaretLinearPos(blk, activeRng.startContainer, activeRng.startOffset);
						}

						if (!isEligibleEditorBlock(blk, body)) {
							if (stripBlockRuns(blk) && hasCaret && savedPos >= 0) {
								restoreCaretLinearPos(doc, win, blk, savedPos);
								sel = win.getSelection();
								activeRng = (sel && sel.rangeCount > 0) ? sel.getRangeAt(0) : null;
							}
							continue;
						}

						stripBlockRuns(blk);
						justifyBlockCore(doc, win, blk, { isEditor: true });

						if (hasCaret && savedPos >= 0) {
							restoreCaretLinearPos(doc, win, blk, savedPos);
							sel = win.getSelection();
							activeRng = (sel && sel.rangeCount > 0) ? sel.getRangeAt(0) : null;
						}
					}
				});
			} catch (err) {
			} finally {
				isRunning = false;
			}
		}

		function scheduleEditorRefresh(delayMs, onlyBlock) {
			if (timer) clearTimeout(timer);
			timer = setTimeout(function () {
				timer = null;
				refreshBlocks(onlyBlock || null);
			}, typeof delayMs === 'number' ? delayMs : 220);
		}

		ed.on('keydown', function (e) {
			if (isComposing) return;
			// Immediately justify the line above when pressing Shift+Enter or Enter
			if (e.key === 'Enter') {
				scheduleEditorRefresh(25);
			}
		});

		ed.on('keyup', function (e) {
			if (isComposing) return;
			// Skip pure navigation / modifier keys and Enter (already scheduled on keydown)
			if (/^(Enter|Shift|Control|Alt|Meta|ArrowLeft|ArrowRight|ArrowUp|ArrowDown|Home|End|PageUp|PageDown|Escape|CapsLock)$/.test(e.key)) return;
			var node = ed.selection.getNode();
			var blk = node ? ed.dom.getParent(node, 'p,div,li,h1,h2,h3,h4,h5,h6') : null;
			scheduleEditorRefresh(240, blk);
		});

		ed.on('SetContent Paste ExecCommand', function () {
			scheduleEditorRefresh(60);
		});

		ed.on('blur', function () {
			scheduleEditorRefresh(20);
		});

		ed.__moRefreshThaiDist = function (delayMs) {
			scheduleEditorRefresh(typeof delayMs === 'number' ? delayMs : 20);
		};

		ed.__moStripThaiDist = function (blocks) {
			var doc = ed.getDoc();
			var win = ed.getWin();
			var body = ed.getBody();
			if (!doc || !win || !body) return;
			var list = (blocks && blocks.length) ? blocks : body.querySelectorAll('.mo-td-applied, .mo-td-measuring');
			if (!list || !list.length) return;
			var dirty = [];
			for (var i = 0; i < list.length; i++) {
				var el = list[i];
				if (!el) continue;
				if (el.querySelector('span.mo-td-run') || el.classList.contains('mo-td-applied') || el.classList.contains('mo-td-measuring')) {
					dirty.push(el);
				}
			}
			if (!dirty.length) return;
			ed.undoManager.ignore(function () {
				var saved = saveSelectionLinear(doc, win, body);
				for (var j = 0; j < dirty.length; j++) {
					stripBlockRuns(dirty[j]);
				}
				restoreSelectionLinear(doc, win, saved);
			});
		};
	}

	var resizeTimer = null;
	function scheduleRun() {
		if (resizeTimer) clearTimeout(resizeTimer);
		resizeTimer = setTimeout(function () {
			resizeTimer = null;
			runAll(document);
		}, 120);
	}

	function init() {
		runAll(document);
		if (document.fonts && document.fonts.ready) {
			document.fonts.ready.then(function () {
				runAll(document);
			});
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}

	window.addEventListener('resize', scheduleRun);
	window.addEventListener('beforeprint', function () {
		runAll(document);
	});
	window.addEventListener('afterprint', scheduleRun);

	window.moThaiJustifyRun = runAll;
	window.moThaiJustifyAttachTinyMCE = attachTinyMCE;
})();
