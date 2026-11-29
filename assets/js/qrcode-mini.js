/*!
 * Lightweight self-hosted QR Code (ISO/IEC 18004 Model 2, Versions 1-10, EC Level M, Byte mode)
 * Renders crisp SVG with zero external dependencies.
 */
(function (global) {
	'use strict';

	// GF(256) exp/log tables with primitive polynomial 0x11d
	var EXP = new Uint8Array(512);
	var LOG = new Uint8Array(256);
	(function () {
		var x = 1;
		for (var i = 0; i < 255; i++) {
			EXP[i] = x;
			LOG[x] = i;
			x <<= 1;
			if (x & 0x100) x ^= 0x11d;
		}
		for (var j = 255; j < 512; j++) EXP[j] = EXP[j - 255];
	})();

	function gfMul(a, b) {
		return (a === 0 || b === 0) ? 0 : EXP[LOG[a] + LOG[b]];
	}

	function rsGenPoly(ecLen) {
		var poly = [1];
		for (var i = 0; i < ecLen; i++) {
			var next = new Array(poly.length + 1);
			for (var k = 0; k < next.length; k++) next[k] = 0;
			var factor = EXP[i];
			for (var j = 0; j < poly.length; j++) {
				next[j] ^= poly[j];
				next[j + 1] ^= gfMul(poly[j], factor);
			}
			poly = next;
		}
		return poly;
	}

	function rsEncode(data, ecLen) {
		var gen = rsGenPoly(ecLen);
		var rem = new Uint8Array(ecLen);
		for (var i = 0; i < data.length; i++) {
			var factor = data[i] ^ rem[0];
			for (var j = 0; j < ecLen - 1; j++) {
				rem[j] = rem[j + 1] ^ gfMul(gen[j + 1], factor);
			}
			rem[ecLen - 1] = gfMul(gen[ecLen], factor);
		}
		return rem;
	}

	// Version 1..10 specs for EC Level M:
	// [totalDataCodewords, ecPerBlock, [[numBlocks, dataPerBlock], ...], alignmentCenters, versionInfoBits]
	var VERSIONS = [
		null,
		[16,  10, [[1, 16]],          [],            0],
		[28,  16, [[1, 28]],          [6, 18],       0],
		[44,  26, [[1, 44]],          [6, 22],       0],
		[64,  18, [[2, 32]],          [6, 26],       0],
		[86,  24, [[2, 43]],          [6, 30],       0],
		[108, 16, [[4, 27]],          [6, 34],       0],
		[124, 18, [[4, 31]],          [6, 22, 38],   0x07C94],
		[154, 22, [[2, 38], [2, 39]], [6, 24, 42],   0x085BC],
		[182, 22, [[3, 36], [2, 37]], [6, 26, 46],   0x09A99],
		[216, 26, [[4, 43], [1, 44]], [6, 28, 50],   0x0A4D3]
	];

	function utf8Bytes(str) {
		if (typeof TextEncoder !== 'undefined') {
			return Array.from(new TextEncoder().encode(str));
		}
		var out = [];
		for (var i = 0; i < str.length; i++) {
			var c = str.charCodeAt(i);
			if (c < 0x80) out.push(c);
			else if (c < 0x800) { out.push(0xc0 | (c >> 6), 0x80 | (c & 0x3f)); }
			else { out.push(0xe0 | (c >> 12), 0x80 | ((c >> 6) & 0x3f), 0x80 | (c & 0x3f)); }
		}
		return out;
	}

	function formatBits(mask) {
		// EC Level M = 0b00, mask = 0..7
		var data = mask & 7;
		var rem = data << 10;
		for (var i = 14; i >= 10; i--) {
			if ((rem >> i) & 1) rem ^= (0x537 << (i - 10));
		}
		return ((data << 10) | rem) ^ 0x5412;
	}

	function buildMatrix(text) {
		var bytes = utf8Bytes(String(text));
		var ver = 0;
		for (var v = 1; v < VERSIONS.length; v++) {
			var countBits = v <= 9 ? 8 : 16;
			var capacityBits = VERSIONS[v][0] * 8;
			if (4 + countBits + bytes.length * 8 <= capacityBits) {
				ver = v;
				break;
			}
		}
		if (!ver) throw new Error('QR payload too long');

		var spec = VERSIONS[ver];
		var totalData = spec[0];
		var ecPerBlock = spec[1];
		var groups = spec[2];
		var align = spec[3];
		var verBits = spec[4];

		// 1. Encode bit stream (Byte mode 0100)
		var bits = [];
		function pushBits(val, len) {
			for (var i = len - 1; i >= 0; i--) bits.push((val >> i) & 1);
		}
		pushBits(4, 4);
		pushBits(bytes.length, ver <= 9 ? 8 : 16);
		for (var i = 0; i < bytes.length; i++) pushBits(bytes[i], 8);
		// Terminator (up to 4 zero bits)
		var maxBits = totalData * 8;
		var term = Math.min(4, maxBits - bits.length);
		for (var t = 0; t < term; t++) bits.push(0);
		while (bits.length % 8 !== 0) bits.push(0);
		var dataBytes = [];
		for (var b = 0; b < bits.length; b += 8) {
			var v8 = 0;
			for (var k = 0; k < 8; k++) v8 = (v8 << 1) | bits[b + k];
			dataBytes.push(v8);
		}
		var padToggle = 0;
		while (dataBytes.length < totalData) {
			dataBytes.push(padToggle ? 0x11 : 0xec);
			padToggle ^= 1;
		}

		// 2. Split into blocks + compute RS EC + interleave
		var dataBlocks = [];
		var ecBlocks = [];
		var offset = 0;
		var maxDataLen = 0;
		for (var g = 0; g < groups.length; g++) {
			var nb = groups[g][0], dl = groups[g][1];
			if (dl > maxDataLen) maxDataLen = dl;
			for (var bi = 0; bi < nb; bi++) {
				var blk = dataBytes.slice(offset, offset + dl);
				offset += dl;
				dataBlocks.push(blk);
				ecBlocks.push(rsEncode(blk, ecPerBlock));
			}
		}
		var codewords = [];
		for (var ci = 0; ci < maxDataLen; ci++) {
			for (var dbi = 0; dbi < dataBlocks.length; dbi++) {
				if (ci < dataBlocks[dbi].length) codewords.push(dataBlocks[dbi][ci]);
			}
		}
		for (var ei = 0; ei < ecPerBlock; ei++) {
			for (var ebi = 0; ebi < ecBlocks.length; ebi++) {
				codewords.push(ecBlocks[ebi][ei]);
			}
		}

		// 3. Allocate matrix & function mask
		var size = ver * 4 + 17;
		var mat = [];
		var isFunc = [];
		for (var r = 0; r < size; r++) {
			mat.push(new Uint8Array(size));
			isFunc.push(new Uint8Array(size));
		}
		function setFunc(row, col, dark) {
			if (row < 0 || col < 0 || row >= size || col >= size) return;
			mat[row][col] = dark ? 1 : 0;
			isFunc[row][col] = 1;
		}

		// Finder patterns + separators
		function drawFinder(top, left) {
			for (var dr = -1; dr <= 7; dr++) {
				for (var dc = -1; dc <= 7; dc++) {
					var rr = top + dr, cc = left + dc;
					if (rr < 0 || cc < 0 || rr >= size || cc >= size) continue;
					var dark = (dr >= 0 && dr <= 6 && dc >= 0 && dc <= 6) &&
						(dr === 0 || dr === 6 || dc === 0 || dc === 6 || (dr >= 2 && dr <= 4 && dc >= 2 && dc <= 4));
					setFunc(rr, cc, dark);
				}
			}
		}
		drawFinder(0, 0);
		drawFinder(0, size - 7);
		drawFinder(size - 7, 0);

		// Alignment patterns
		for (var ai = 0; ai < align.length; ai++) {
			for (var aj = 0; aj < align.length; aj++) {
				var cr = align[ai], cc2 = align[aj];
				if (isFunc[cr][cc2]) continue;
				for (var dr2 = -2; dr2 <= 2; dr2++) {
					for (var dc2 = -2; dc2 <= 2; dc2++) {
						var dist = Math.max(Math.abs(dr2), Math.abs(dc2));
						setFunc(cr + dr2, cc2 + dc2, dist !== 1);
					}
				}
			}
		}

		// Timing patterns
		for (var ti = 8; ti < size - 8; ti++) {
			if (!isFunc[6][ti]) setFunc(6, ti, (ti % 2) === 0);
			if (!isFunc[ti][6]) setFunc(ti, 6, (ti % 2) === 0);
		}

		// Dark module & reserve format info
		setFunc(size - 8, 8, 1);
		for (var fi = 0; fi < 9; fi++) {
			if (fi !== 6) {
				isFunc[8][fi] = 1;
				isFunc[fi][8] = 1;
			}
		}
		for (var fj = 0; fj < 8; fj++) {
			isFunc[8][size - 1 - fj] = 1;
			isFunc[size - 1 - fj][8] = 1;
		}

		// Version info for V7..V10
		if (ver >= 7 && verBits) {
			for (var vi = 0; vi < 18; vi++) {
				var bit = (verBits >> vi) & 1;
				var vr = Math.floor(vi / 3);
				var vc = size - 11 + (vi % 3);
				setFunc(vr, vc, bit);
				setFunc(vc, vr, bit);
			}
		}

		// 4. Place data bits in zigzag
		var bitIdx = 0;
		var totalBits = codewords.length * 8;
		var up = true;
		for (var right = size - 1; right >= 1; right -= 2) {
			if (right === 6) right = 5;
			for (var step = 0; step < size; step++) {
				var row = up ? (size - 1 - step) : step;
				for (var lr = 0; lr < 2; lr++) {
					var col = right - lr;
					if (!isFunc[row][col]) {
						var bval = 0;
						if (bitIdx < totalBits) {
							bval = (codewords[bitIdx >> 3] >> (7 - (bitIdx & 7))) & 1;
							bitIdx++;
						}
						mat[row][col] = bval;
					}
				}
			}
			up = !up;
		}

		// 5. Evaluate masks 0..7 and pick lowest penalty
		var maskFns = [
			function (r, c) { return ((r + c) % 2) === 0; },
			function (r)    { return (r % 2) === 0; },
			function (_, c) { return (c % 3) === 0; },
			function (r, c) { return ((r + c) % 3) === 0; },
			function (r, c) { return ((Math.floor(r / 2) + Math.floor(c / 3)) % 2) === 0; },
			function (r, c) { return (((r * c) % 2) + ((r * c) % 3)) === 0; },
			function (r, c) { return ((((r * c) % 2) + ((r * c) % 3)) % 2) === 0; },
			function (r, c) { return ((((r + c) % 2) + ((r * c) % 3)) % 2) === 0; }
		];

		function applyFormat(m, mask) {
			var fb = formatBits(mask);
			for (var i = 0; i <= 5; i++) m[8][i] = (fb >> (14 - i)) & 1;
			m[8][7] = (fb >> 8) & 1;
			m[8][8] = (fb >> 7) & 1;
			m[7][8] = (fb >> 6) & 1;
			for (var j = 9; j < 15; j++) m[14 - j][8] = (fb >> (14 - j)) & 1;
			for (var k = 0; k < 8; k++) m[8][size - 1 - k] = (fb >> k) & 1;
			for (var l = 0; l < 7; l++) m[size - 1 - l][8] = (fb >> (14 - l)) & 1;
		}

		function penalty(m) {
			var score = 0;
			// Rule 1: adjacent runs >= 5
			for (var r = 0; r < size; r++) {
				var runR = 1, runC = 1;
				for (var c = 1; c < size; c++) {
					if (m[r][c] === m[r][c - 1]) { runR++; if (runR === 5) score += 3; else if (runR > 5) score += 1; }
					else runR = 1;
					if (m[c][r] === m[c - 1][r]) { runC++; if (runC === 5) score += 3; else if (runC > 5) score += 1; }
					else runC = 1;
				}
			}
			// Rule 2: 2x2 blocks
			for (var r2 = 0; r2 < size - 1; r2++) {
				for (var c2 = 0; c2 < size - 1; c2++) {
					var v = m[r2][c2];
					if (v === m[r2][c2 + 1] && v === m[r2 + 1][c2] && v === m[r2 + 1][c2 + 1]) score += 3;
				}
			}
			// Rule 4: dark ratio balance
			var darkCount = 0;
			for (var r3 = 0; r3 < size; r3++) for (var c3 = 0; c3 < size; c3++) if (m[r3][c3]) darkCount++;
			var pct = Math.abs(Math.floor((darkCount * 100) / (size * size)) - 50);
			score += Math.floor(pct / 5) * 10;
			return score;
		}

		var bestMask = 0, bestScore = Infinity, bestMat = null;
		for (var mIdx = 0; mIdx < 8; mIdx++) {
			var cand = [];
			var fn = maskFns[mIdx];
			for (var r4 = 0; r4 < size; r4++) {
				var rowArr = new Uint8Array(size);
				for (var c4 = 0; c4 < size; c4++) {
					rowArr[c4] = isFunc[r4][c4] ? mat[r4][c4] : (mat[r4][c4] ^ (fn(r4, c4) ? 1 : 0));
				}
				cand.push(rowArr);
			}
			applyFormat(cand, mIdx);
			var sc = penalty(cand);
			if (sc < bestScore) {
				bestScore = sc;
				bestMask = mIdx;
				bestMat = cand;
			}
		}
		return { size: size, modules: bestMat, version: ver, mask: bestMask };
	}

	function renderSvg(text, pxSize) {
		var qr = buildMatrix(text);
		var quiet = 4;
		var dim = qr.size + quiet * 2;
		var d = '';
		for (var r = 0; r < qr.size; r++) {
			for (var c = 0; c < qr.size; c++) {
				if (qr.modules[r][c]) {
					d += 'M' + (c + quiet) + ',' + (r + quiet) + 'h1v1h-1z';
				}
			}
		}
		var sz = pxSize || 196;
		return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' + dim + ' ' + dim + '" width="' + sz + '" height="' + sz + '" role="img" aria-label="QR Code สำหรับเข้าสู่ระบบผ่าน Telegram" shape-rendering="crispEdges">'
			+ '<rect width="' + dim + '" height="' + dim + '" fill="#ffffff"/>'
			+ '<path d="' + d + '" fill="#111827"/>'
			+ '</svg>';
	}

	global.MoQRCode = {
		buildMatrix: buildMatrix,
		renderSvg: renderSvg
	};
})(typeof window !== 'undefined' ? window : globalThis);
