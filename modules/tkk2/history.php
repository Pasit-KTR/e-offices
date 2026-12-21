<?php
mo_require_any_login();
require_once __DIR__ . '/_tkk2_helpers.php';

if (!function_exists('tkk2_history_user')) {
	function tkk2_history_user($id) {
		static $cache = array();
		$sid = trim((string)$id);
		if ($sid === 'o') return array('name' => 'ทะเบียนรับ (ดำเนินการแล้ว)', 'found' => false, 'saraban' => false, 'turakan' => false);
		if ($sid === 'B1') return array('name' => 'สารบรรณกลาง', 'found' => false, 'saraban' => true, 'turakan' => false);
		if ($sid === '') return array('name' => '-', 'found' => false, 'saraban' => false, 'turakan' => false);
		if (preg_match('/(?:^|,)G(\d+)(?:,|$)/', $sid, $m) || preg_match('/^WG:(\d+)$/', $sid, $m)) {
			return array('name' => mo_tkk2_workgroup_name(intval($m[1])), 'found' => false, 'saraban' => false, 'turakan' => false);
		}
		if (!isset($cache[$sid])) {
			$res = @mysql_query("SELECT category_name, work, saraban, turakan FROM " . TB_user . " WHERE id='" . intval($sid) . "' LIMIT 1");
			$row = $res ? @mysql_fetch_assoc($res) : false;
			$cache[$sid] = $row
				? array('name' => $row['category_name'], 'found' => true, 'saraban' => ($row['work'] == '8' || $row['saraban'] == '8'), 'turakan' => ($row['turakan'] == '7'))
				: array('name' => mo_tkk2_format_category_label($sid), 'found' => false, 'saraban' => false, 'turakan' => false);
		}
		return $cache[$sid];
	}
}

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
mo_tkk2_ensure_schema();

$tkk2_id = intval($arr['tkk2']['id'] ?? 0);
$hists = array();
if ($tkk2_id > 0) {
	$res_hist = @mysql_query("SELECT * FROM `web_tkk2_history` WHERE tkk2_id='{$tkk2_id}' ORDER BY history_id ASC");
	while ($res_hist && ($hist = @mysql_fetch_assoc($res_hist))) {
		$hists[] = $hist;
	}
}

$timeline = array();
$hasRichFirst = (!empty($hists) && in_array((string)($hists[0]['step_type'] ?? ''), array('register', 'school_send'), true));

// Fallback initial step for legacy records that did not log step 1 explicitly
if (!$hasRichFirst && $tkk2_id > 0) {
	$namecom = (string)($arr['tkk2']['namecom'] ?? '');
	$postTs  = intval($arr['tkk2']['last_date'] ?: ($arr['tkk2']['post_date'] ?? 0));
	if ($namecom === 'o' || $namecom === '') {
		$timeline[] = array(
			'icon'  => '📤',
			'badge' => 'รอลงรับ',
			'color' => 'warning',
			'title' => 'ส่งหนังสือเข้าสู่ระบบ (รอสารบรรณกลางลงรับ)',
			'meta'  => 'จาก ' . (string)($arr['tkk2']['school'] ?? '-'),
			'time'  => $postTs,
		);
	} else {
		$reg_id = '';
		if (!empty($hists) && empty($hists[0]['step_type'])) {
			$u0 = tkk2_history_user($hists[0]['sender_id']);
			if ($u0['saraban']) $reg_id = (string)$hists[0]['sender_id'];
		}
		$posted = (string)($arr['tkk2']['posted'] ?? '');
		if ($reg_id === '' && preg_match('/^\d+$/', $posted)) {
			$res_sch = @mysql_query("SELECT name FROM " . TB_usersch . " WHERE id='" . intval($posted) . "' LIMIT 1");
			$sch = $res_sch ? @mysql_fetch_assoc($res_sch) : false;
			$from_school = $sch && $sch['name'] == ($arr['tkk2']['school'] ?? '');
			$u = tkk2_history_user($posted);
			if (!$from_school && $u['found']) $reg_id = $posted;
		}
		if ($reg_id === '' && empty($hists) && preg_match('/^\d+$/', $namecom)) {
			$reg_id = $namecom;
		}
		$reg_label = 'สารบรรณกลาง';
		if ($reg_id !== '') {
			$u = tkk2_history_user($reg_id);
			$role = $u['saraban'] ? 'สารบรรณกลาง' : ($u['turakan'] ? 'ธุรการกลุ่ม' : '');
			$reg_label = $role !== '' ? ($role . ' (' . $u['name'] . ')') : $u['name'];
		}

		// ระบุปลายทางที่หนังสือถูกส่งไป (คน หรือ กลุ่มงาน) สำหรับแสดงบรรทัดถัดไปในข้อ 1
		$dest_label = '';
		if (!empty($hists) && empty($hists[0]['step_type'])) {
			$h0_sid = trim((string)($hists[0]['sender_id'] ?? ''));
			$h0_rid = trim((string)($hists[0]['receiver_id'] ?? ''));
			if ($h0_sid !== '' && $h0_sid === $reg_id && $h0_rid !== '' && $h0_rid !== 'o') {
				$dest_label = tkk2_history_user($h0_rid)['name'];
			} elseif ($h0_sid !== '' && $h0_sid !== $reg_id && $h0_sid !== 'o' && $h0_sid !== 'B1') {
				$dest_label = tkk2_history_user($h0_sid)['name'];
			}
		}
		if ($dest_label === '' || $dest_label === '-') {
			$cat_raw = trim((string)($arr['tkk2']['category'] ?? ''));
			$wg_id_raw = intval($arr['tkk2']['group_ska'] ?? 0);
			if ($cat_raw !== '' && $cat_raw !== 'o' && $cat_raw !== '0') {
				$cat_lbl = mo_tkk2_format_category_label($cat_raw);
				if ($cat_lbl !== '' && $cat_lbl !== '-') {
					$dest_label = $cat_lbl;
					// หากส่งถึงรายบุคคลและมีกลุ่มงานกำกับ ให้แสดงชื่อกลุ่มงานต่อท้ายด้วย
					if (preg_match('/^\d+$/', $cat_raw) && $wg_id_raw > 0) {
						$wg_nm = mo_tkk2_workgroup_name($wg_id_raw);
						if ($wg_nm !== '' && strpos($dest_label, $wg_nm) === false) {
							$dest_label .= ' (' . $wg_nm . ')';
						}
					}
				}
			} elseif ($wg_id_raw > 0) {
				$dest_label = mo_tkk2_workgroup_name($wg_id_raw);
			}
		}
		if (($dest_label === '' || $dest_label === '-') && !empty($hists)) {
			$h0_from = trim((string)($hists[0]['from_label'] ?? ''));
			$h0_act  = trim((string)($hists[0]['actor_name'] ?? ''));
			if ($h0_from !== '' && $h0_from !== 'สารบรรณกลาง') {
				$dest_label = $h0_from;
			} elseif ($h0_act !== '') {
				$dest_label = $h0_act;
			}
		}
		if ($dest_label === '-') {
			$dest_label = '';
		}

		$timeline[] = array(
			'icon'       => '📥',
			'badge'      => 'ลงรับหนังสือ',
			'color'      => 'primary',
			'title'      => $reg_label . ' ลงรับหนังสือ',
			'meta'       => 'จาก ' . (string)($arr['tkk2']['school'] ?? '-'),
			'meta_extra' => $dest_label !== '' ? ('ส่งไปยัง: ' . $dest_label) : '',
			'time'       => $postTs,
		);
	}
}

$stepMetaMap = array(
	'school_send' => array('icon' => '🏫', 'badge' => 'ส่งจากโรงเรียน', 'color' => 'info'),
	'register'    => array('icon' => '📥', 'badge' => 'ลงรับหนังสือ',   'color' => 'primary'),
	'receive'     => array('icon' => '✅', 'badge' => 'รับเรื่องแล้ว',   'color' => 'success'),
	'forward'     => array('icon' => '➡️', 'badge' => 'ส่งต่อเอกสาร',   'color' => 'secondary'),
	'return'         => array('icon' => '↩️', 'badge' => 'ส่งคืนเอกสาร',      'color' => 'warning'),
	'done'           => array('icon' => '🏁', 'badge' => 'ดำเนินการแล้ว',      'color' => 'success'),
	'school_archive' => array('icon' => '💾', 'badge' => 'จัดเก็บโดยโรงเรียน', 'color' => 'success'),
	'school_delete'  => array('icon' => '🗑️', 'badge' => 'ลบ (ซ่อนรายการ)',   'color' => 'secondary'),
);

$cleanHistText = function ($s) {
	$s = preg_replace('/\s*\[รหัส\s*ร\.ร\.\s*#\d+\]/u', '', (string)$s);
	$s = preg_replace('/\s*\(\d+\s*คน\)/u', '', $s);
	$s = preg_replace('/กลุ่มงาน(?=กลุ่ม)/u', '', $s);
	$s = preg_replace('/โรงเรียน(?=โรงเรียน)/u', '', $s);
	return trim(preg_replace('/\s{2,}/u', ' ', $s));
};

$normalizeHistRid = function ($rid) {
	$r = trim((string)$rid);
	if (preg_match('/(?:^|,)G(\d+)(?:,|$)/', $r, $m) || preg_match('/^WG:(\d+)$/', $r, $m)) {
		return 'G:' . intval($m[1]);
	}
	return $r;
};

$legacyDoneTimes = array();
$richForwardReturns = array();
foreach ($hists as $h) {
	$hst = trim((string)($h['step_type'] ?? ''));
	$hts = intval(($h['created_at'] ?? 0) ?: ($h['send_date'] ?? 0));
	if ($hst === '' && (string)($h['receiver_id'] ?? '') === 'o') {
		$legacyDoneTimes[] = $hts;
	} elseif ($hst === 'forward' || $hst === 'return') {
		$richForwardReturns[] = array(
			'ts'  => $hts,
			'rid' => $normalizeHistRid($h['receiver_id'] ?? ''),
		);
	}
}

$prevAtSaraban = false;
foreach ($hists as $h) {
	$st = trim((string)($h['step_type'] ?? ''));
	$ts = intval(($h['created_at'] ?? 0) ?: ($h['send_date'] ?? 0));
	if ($st === 'done' && !empty($legacyDoneTimes)) {
		// ข้ามแถว 'done' ที่บันทึกซ้ำกับแถวแบบที่ 3 (receiver_id='o') ในเวลาใกล้เคียงกัน
		$isDupDone = false;
		foreach ($legacyDoneTimes as $lt) {
			if (abs($ts - $lt) <= 5) {
				$isDupDone = true;
				break;
			}
		}
		if ($isDupDone) continue;
	}
	if ($st !== '') {
		$cfg = $stepMetaMap[$st] ?? array('icon' => '📌', 'badge' => $st, 'color' => 'secondary');
		$fromLbl = $cleanHistText($h['from_label'] ?? '');
		$toLbl   = $cleanHistText($h['to_label'] ?? '');
		$actor   = trim((string)($h['actor_name'] ?? ''));
		$note    = $cleanHistText($h['note'] ?? '');

		if ($st === 'forward' && $prevAtSaraban) {
			if ($fromLbl === '' || $fromLbl === $actor) {
				$fromLbl = 'สารบรรณกลาง';
			}
			if ($actor !== '' && $toLbl !== '' && ($note === '' || strpos($note, 'นำส่งโดย ') === 0 || strpos($note, 'ส่งต่อโดย ') === 0)) {
				$note = 'สารบรรณกลาง โดย ' . $actor . ' ไปยัง ' . $toLbl;
			}
		}

		if ($note !== '') {
			$title = $note;
		} elseif ($fromLbl !== '' && $toLbl !== '') {
			$title = $fromLbl . ' → ' . $toLbl;
		} else {
			$title = $cfg['badge'] . ($actor !== '' ? (' โดย ' . $actor) : '');
		}
		$metaParts = array();
		if ($actor !== '') $metaParts[] = 'ผู้ดำเนินการ: ' . $actor;
		if ($fromLbl !== '' && $st === 'register') {
			$metaParts[] = 'จาก ' . $fromLbl;
		} elseif ($fromLbl !== '' && $toLbl !== '') {
			$metaParts[] = $fromLbl . ' → ' . $toLbl;
		}

		$timeline[] = array(
			'icon'       => $cfg['icon'],
			'badge'      => $cfg['badge'],
			'color'      => $cfg['color'],
			'title'      => $title,
			'meta'       => implode(' · ', $metaParts),
			'meta_extra' => ($st === 'register' && $toLbl !== '') ? ('ส่งไปยัง: ' . $toLbl) : '',
			'time'       => $ts,
		);

		$hRidRaw = trim((string)($h['receiver_id'] ?? ''));
		if ($hRidRaw === 'B1' || $toLbl === 'สารบรรณกลาง') {
			$prevAtSaraban = true;
		} elseif ($st !== 'receive') {
			$prevAtSaraban = false;
		}
	} else {
		// Legacy row (sender_id -> receiver_id)
		$rid = (string)($h['receiver_id'] ?? '');
		if ($rid !== 'o' && !empty($richForwardReturns)) {
			$normRid = $normalizeHistRid($rid);
			$isDupLegacy = false;
			foreach ($richForwardReturns as $rf) {
				if ($rf['rid'] === $normRid && abs($ts - $rf['ts']) <= 5) {
					$isDupLegacy = true;
					break;
				}
			}
			if ($isDupLegacy) continue;
		}
		$rawSid = trim((string)($h['sender_id'] ?? ''));
		$s = tkk2_history_user($rawSid);
		if ($rid === 'o') {
			$timeline[] = array(
				'icon'  => '🏁',
				'badge' => 'ดำเนินการแล้ว',
				'color' => 'success',
				'title' => $s['name'] . ' ลงทะเบียนรับ/จัดเก็บหนังสือแล้ว',
				'meta'  => '',
				'time'  => $ts,
			);
			$prevAtSaraban = false;
		} else {
			$r = tkk2_history_user($rid);
			if ($rawSid === 'o') {
				$schName = trim((string)($arr['tkk2']['school'] ?? ''));
				$fromName = ($schName !== '') ? $schName : 'โรงเรียนผู้ส่ง';
				$tInline = ($ts > 0 && function_exists('ThaiTimeConvert'))
					? ThaiTimeConvert($ts, '', '2')
					: ($ts > 0 ? date('d/m/Y H:i', $ts) : '');
				$timeline[] = array(
					'icon'  => '↩️',
					'badge' => 'ดึงกลับ/แก้ไขโดยโรงเรียน',
					'color' => 'info',
					'title' => $fromName . ' ดึงกลับเพื่อแก้ไข และส่งไปยัง ' . $r['name'],
					'meta'  => 'ผู้ดำเนินการ: ' . $fromName . ($tInline !== '' ? (' · เวลา: ' . $tInline) : ''),
					'time'  => $ts,
				);
			} else {
				$legacyTitle = $prevAtSaraban
					? ('สารบรรณกลาง โดย ' . $s['name'] . ' ไปยัง ' . $r['name'])
					: ('ส่งจาก ' . $s['name'] . ' ไปยัง ' . $r['name']);
				$timeline[] = array(
					'icon'  => '➡️',
					'badge' => 'ส่งต่อเอกสาร',
					'color' => 'secondary',
					'title' => $legacyTitle,
					'meta'  => '',
					'time'  => $ts,
				);
			}
			$prevAtSaraban = (trim($rid) === 'B1');
		}
	}
}
$db->closedb();
?>
<div class="mt-3 text-start">
	<div class="d-flex align-items-center justify-content-between mb-2">
		<h6 class="mb-0 fw-bold text-dark">🕒 ประวัติการส่งหนังสือ (เส้นทางเอกสาร)</h6>
		<span class="badge bg-light text-secondary border"><?= count($timeline) ?> ขั้นตอน</span>
	</div>
	<div class="border rounded-3 bg-light p-3">
		<?php if (empty($timeline)): ?>
			<div class="text-muted small text-center py-2">ยังไม่มีประวัติการส่งหนังสือ</div>
		<?php else: ?>
			<div class="d-flex flex-column gap-2">
				<?php foreach ($timeline as $idx => $item):
					$tStr = ($item['time'] > 0 && function_exists('ThaiTimeConvert'))
						? ThaiTimeConvert($item['time'], '', '2')
						: ($item['time'] > 0 ? date('d/m/Y H:i', $item['time']) : '-');
				?>
					<div class="d-flex align-items-start gap-2 bg-white border rounded-3 p-2 px-3 shadow-sm">
						<div class="flex-shrink-0 d-flex flex-column align-items-center" style="min-width:28px;">
							<span class="badge rounded-pill bg-<?= htmlspecialchars($item['color'], ENT_QUOTES, 'UTF-8') ?>"><?= $idx + 1 ?></span>
							<span class="mt-1" style="font-size:1rem;line-height:1;"><?= $item['icon'] ?></span>
						</div>
						<div class="flex-grow-1 min-w-0">
							<div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-1">
								<span class="badge bg-<?= htmlspecialchars($item['color'], ENT_QUOTES, 'UTF-8') ?> bg-opacity-10 text-<?= htmlspecialchars($item['color'], ENT_QUOTES, 'UTF-8') ?> border border-<?= htmlspecialchars($item['color'], ENT_QUOTES, 'UTF-8') ?> border-opacity-25">
									<?= htmlspecialchars($item['badge'], ENT_QUOTES, 'UTF-8') ?>
								</span>
								<span class="text-muted" style="font-size:0.78rem;">🗓️ <?= htmlspecialchars((string)$tStr, ENT_QUOTES, 'UTF-8') ?></span>
							</div>
							<div class="fw-semibold text-dark small"><?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?></div>
							<?php if (!empty($item['meta'])): ?>
								<div class="text-muted mt-1" style="font-size:0.78rem;"><?= htmlspecialchars($item['meta'], ENT_QUOTES, 'UTF-8') ?></div>
							<?php endif; ?>
							<?php if (!empty($item['meta_extra'])): ?>
								<div class="text-primary fw-semibold mt-1" style="font-size:0.78rem;">➡️ <?= htmlspecialchars($item['meta_extra'], ENT_QUOTES, 'UTF-8') ?></div>
							<?php endif; ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
</div>
