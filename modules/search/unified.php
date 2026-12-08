<?php
mo_require_any_login();

$q_raw = trim((string)($_GET['q'] ?? ''));
$cat   = trim((string)($_GET['cat'] ?? 'all'));
$valid_cats = array('all', 'tkk1', 'tkk2', 'tkk6', 'approval', 'car', 'kamsang');
if (!in_array($cat, $valid_cats, true)) {
	$cat = 'all';
}

$cat_meta = array(
	'all'      => array('label' => 'ทั้งหมด',            'badge' => 'text-bg-dark'),
	'tkk1'     => array('label' => 'บันทึกข้อความ',      'badge' => 'text-bg-primary'),
	'tkk2'     => array('label' => 'หนังสือรับ',         'badge' => 'text-bg-success'),
	'tkk6'     => array('label' => 'ใบลา',              'badge' => 'text-bg-warning text-dark'),
	'approval' => array('label' => 'ขอไปราชการ',        'badge' => 'text-bg-info text-dark'),
	'car'      => array('label' => 'ขอใช้รถยนต์ราชการ', 'badge' => 'text-bg-secondary'),
	'kamsang'  => array('label' => 'คำสั่ง',            'badge' => 'text-bg-danger'),
);

$results = array();
$counts  = array('all' => 0, 'tkk1' => 0, 'tkk2' => 0, 'tkk6' => 0, 'approval' => 0, 'car' => 0, 'kamsang' => 0);

if ($q_raw !== '') {
	$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
	$q_esc  = mysql_real_escape_string($q_raw);
	$like   = "'%{$q_esc}%'";
	$is_id  = preg_match('/^\d+$/', $q_raw) ? intval($q_raw) : 0;

	$wg_map = array();
	$matched_wg_ids = array();
	$tb_wg = defined('TB_WORKING_CAT') ? TB_WORKING_CAT : 'web_working_category';
	$res_wg = @mysql_query("SELECT id, category_name FROM `{$tb_wg}`");
	while ($res_wg && ($wgr = @mysql_fetch_assoc($res_wg))) {
		$wid = intval($wgr['id'] ?? 0);
		$wnm = trim((string)($wgr['category_name'] ?? ''));
		if ($wid > 0 && $wnm !== '') {
			$wg_map[$wid] = $wnm;
			if (mb_stripos($wnm, $q_raw, 0, 'UTF-8') !== false) {
				$matched_wg_ids[] = $wid;
			}
		}
	}
	$tkk2_wg_cond = !empty($matched_wg_ids) ? (" OR group_ska IN (" . implode(',', $matched_wg_ids) . ")") : '';

	$search_specs = array(
		'tkk1' => array(
			'tbl'  => TB_TKK1,
			'cond' => "(topic LIKE {$like} OR num LIKE {$like} OR kom LIKE {$like} OR namecom LIKE {$like}" . ($is_id > 0 ? " OR id={$is_id}" : '') . ")",
		),
		'tkk2' => array(
			'tbl'  => TB_TKK2,
			'cond' => "(topic LIKE {$like} OR tabain LIKE {$like} OR idtabain LIKE {$like} OR group_ska LIKE {$like} OR school LIKE {$like}{$tkk2_wg_cond}" . ($is_id > 0 ? " OR id={$is_id}" : '') . ")",
		),
		'tkk6' => array(
			'tbl'  => TB_TKK6,
			'cond' => "(topic LIKE {$like} OR name LIKE {$like} OR la LIKE {$like} OR address LIKE {$like} OR kom LIKE {$like}" . ($is_id > 0 ? " OR id={$is_id}" : '') . ")",
		),
		'approval' => array(
			'tbl'  => TB_APPROVAL,
			'cond' => "(topic LIKE {$like} OR name LIKE {$like} OR tabain LIKE {$like} OR rachakan LIKE {$like} OR na LIKE {$like}" . ($is_id > 0 ? " OR id={$is_id}" : '') . ")",
		),
		'car' => array(
			'tbl'  => TB_CAR,
			'cond' => "(topic LIKE {$like} OR name LIKE {$like} OR na LIKE {$like} OR tabain LIKE {$like} OR driver LIKE {$like} OR kom LIKE {$like}" . ($is_id > 0 ? " OR id={$is_id}" : '') . ")",
		),
		'kamsang' => array(
			'tbl'  => TB_KAMSANG,
			'cond' => "(topic LIKE {$like} OR tabain LIKE {$like} OR idtabain LIKE {$like} OR kom LIKE {$like}" . ($is_id > 0 ? " OR id={$is_id}" : '') . ")",
		),
	);

	foreach ($search_specs as $ck => $sp) {
		$sql = "SELECT * FROM `" . $sp['tbl'] . "` WHERE " . $sp['cond'] . " ORDER BY id DESC LIMIT 25";
		$res = @mysql_query($sql);
		if (!$res) continue;
		while ($row = @mysql_fetch_assoc($res)) {
			$counts[$ck]++;
			$counts['all']++;
			if ($cat !== 'all' && $cat !== $ck) continue;

			$rid = intval($row['id']);
			$title = '';
			$ref   = '';
			$owner = '';
			$date_ts = intval($row['post_date'] ?? 0);
			$url   = '';
			$is_file_link = false;

			if ($ck === 'tkk1') {
				$title = (string)($row['topic'] ?? '-');
				$ref   = trim((string)($row['num'] ?? ''));
				$owner = trim((string)($row['kom'] ?? ($row['namecom'] ?? '')));
				$url   = "popup2.php?name=tkk1&file=readtkk1&op=tkk1_read&id=" . $rid;
			} elseif ($ck === 'tkk2') {
				$title = (string)($row['topic'] ?? '-');
				$ref   = trim((string)($row['idtabain'] ?? ($row['tabain'] ?? '')));
				$wg_raw = trim((string)($row['group_ska'] ?? ''));
				$wg_id  = preg_match('/^\d+$/', $wg_raw) ? intval($wg_raw) : 0;
				$wg_nm  = ($wg_id > 0 && isset($wg_map[$wg_id])) ? $wg_map[$wg_id] : ($wg_id > 0 ? '' : $wg_raw);
				$sch_nm = trim((string)($row['school'] ?? ''));
				if ($sch_nm !== '' && $wg_nm !== '' && $sch_nm !== $wg_nm) {
					$owner = $sch_nm . ' · ' . $wg_nm;
				} else {
					$owner = $sch_nm !== '' ? $sch_nm : $wg_nm;
				}
				$url   = "popup2.php?name=tkk2&file=readtkk2&op=tkk2_read&id=" . $rid;
			} elseif ($ck === 'tkk6') {
				$la_val = trim((string)($row['la'] ?? ''));
				$is_rest = in_array($la_val, array('พักผ่อน', 'ลาพักผ่อน'), true);
				$title = (string)($row['topic'] ?? ('ขอลา' . $la_val));
				$ref   = trim((string)($row['address'] ?? ''));
				$owner = trim((string)($row['name'] ?? '') . ($row['kom'] ? (' · ' . $row['kom']) : ''));
				$url   = "popup2.php?name=tkk6&file=" . ($is_rest ? 'readtkk6' : 'readtkk6_1') . "&id=" . $rid;
			} elseif ($ck === 'approval') {
				$title = (string)($row['topic'] ?? '-');
				$ref   = trim((string)($row['tabain'] ?? ''));
				$owner = trim((string)($row['name'] ?? ''));
				$url   = "popup2.php?name=approval&file=readapproval&id=" . $rid;
			} elseif ($ck === 'car') {
				$title = (string)($row['topic'] ?? '-');
				$ref   = trim((string)($row['tabain'] ?? ($row['na'] ?? '')));
				$owner = trim((string)($row['name'] ?? '') . ($row['kom'] ? (' · ' . $row['kom']) : ''));
				$url   = "popup2.php?name=car&file=readcar&id=" . $rid;
			} elseif ($ck === 'kamsang') {
				$title = (string)($row['topic'] ?? '-');
				$ref   = trim((string)($row['idtabain'] ?? ($row['tabain'] ?? '')));
				$owner = trim((string)($row['kom'] ?? ''));
				$ft    = trim((string)($row['full_text'] ?? ''));
				if ($ft !== '') {
					$url = DATA_DIR . '/kamsang/' . $ft;
					$is_file_link = true;
				}
			}

			$results[] = array(
				'cat'          => $ck,
				'id'           => $rid,
				'title'        => $title,
				'ref'          => $ref,
				'owner'        => $owner,
				'ts'           => $date_ts,
				'url'          => $url,
				'is_file_link' => $is_file_link,
			);
		}
	}
	$db->closedb();

	usort($results, function ($a, $b) {
		return ($b['ts'] <=> $a['ts']) ?: ($b['id'] <=> $a['id']);
	});
}

$hl = function ($text) use ($q_raw) {
	$safe = htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
	if ($q_raw === '') return $safe;
	$pat = '/' . preg_quote(htmlspecialchars($q_raw, ENT_QUOTES, 'UTF-8'), '/') . '/iu';
	return @preg_replace($pat, '<mark class="px-1 rounded bg-warning-subtle">$0</mark>', $safe) ?: $safe;
};
?>
<div class="container-xl py-3 px-2 px-md-3">
<?php
mo_ui_page_header(
	'ค้นหาเอกสารรวมทุกหมวดหมู่',
	'ค้นหาจากเลขหนังสือ เรื่อง ชื่อผู้เสนอ หรือกลุ่มงาน พร้อมกันทุกทะเบียนในระบบ',
	array(
		array('label' => '← กลับหน้าแรก', 'href' => 'index.php', 'class' => 'btn-outline-secondary'),
	)
);
?>

	<div class="card border-0 shadow-sm mb-3">
		<div class="card-body p-3">
			<form method="get" action="index.php" class="row g-2 align-items-center">
				<input type="hidden" name="name" value="search">
				<input type="hidden" name="file" value="unified">
				<input type="hidden" name="cat" value="<?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8'); ?>">
				<div class="col-12 col-md-9">
					<div class="input-group">
						<span class="input-group-text bg-white">
							<svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001q.044.06.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1 1 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0"/></svg>
						</span>
						<input type="text" name="q" value="<?= htmlspecialchars($q_raw, ENT_QUOTES, 'UTF-8'); ?>" class="form-control" placeholder="พิมพ์คำค้น เช่น เลขที่หนังสือ ชื่อเรื่อง ชื่อผู้ขอ หรือกลุ่มงาน..." autofocus>
					</div>
				</div>
				<div class="col-12 col-md-3 d-grid">
					<button type="submit" class="btn btn-primary fw-semibold">ค้นหาเอกสาร</button>
				</div>
			</form>

			<?php if ($q_raw !== ''): ?>
				<div class="d-flex flex-wrap gap-2 mt-3">
					<?php foreach ($cat_meta as $ck => $cm):
						$active = ($cat === $ck);
						$href = 'index.php?name=search&file=unified&q=' . rawurlencode($q_raw) . '&cat=' . $ck;
					?>
						<a href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8'); ?>"
						   class="btn btn-sm <?= $active ? 'btn-primary fw-semibold' : 'btn-outline-secondary bg-white'; ?>">
							<?= htmlspecialchars($cm['label'], ENT_QUOTES, 'UTF-8'); ?>
							<span class="badge rounded-pill <?= $active ? 'text-bg-light text-primary' : 'text-bg-secondary'; ?> ms-1"><?= intval($counts[$ck]); ?></span>
						</a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	</div>

	<?php if ($q_raw === ''): ?>
		<div class="card border-0 shadow-sm">
			<div class="card-body text-center py-5 text-muted">
				พิมพ์คำค้นหาด้านบนเพื่อค้นหาเอกสารข้ามทุกหมวดหมู่ (บันทึกข้อความ, หนังสือรับ, ใบลา, ไปราชการ, จองรถ, คำสั่ง)
			</div>
		</div>
	<?php elseif (empty($results)): ?>
		<div class="card border-0 shadow-sm">
			<div class="card-body text-center py-5 text-muted">
				ไม่พบเอกสารที่ตรงกับคำค้น "<strong><?= htmlspecialchars($q_raw, ENT_QUOTES, 'UTF-8'); ?></strong>"
			</div>
		</div>
	<?php else: ?>
		<div class="card border-0 shadow-sm">
			<div class="card-header bg-white py-2 px-3 d-flex justify-content-between align-items-center">
				<span class="fw-bold small text-dark">ผลการค้นหา (<?= count($results); ?> รายการ<?= count($results) >= 25 ? ' · แสดงสูงสุด 25 รายการต่อหมวด' : ''; ?>)</span>
			</div>
			<div class="table-responsive">
				<table class="table table-hover table-bordered align-middle mb-0 small">
					<thead class="table-light">
						<tr>
							<th style="width: 145px;">หมวดหมู่</th>
							<th style="width: 140px;">เลขที่ / อ้างอิง</th>
							<th>เรื่อง</th>
							<th style="width: 210px;">ผู้เสนอ / หน่วยงาน</th>
							<th class="text-center" style="width: 135px;">วันที่บันทึก</th>
							<th class="text-center" style="width: 95px;">เปิดดู</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ($results as $r):
							$cm = $cat_meta[$r['cat']] ?? array('label' => $r['cat'], 'badge' => 'text-bg-secondary');
							$dt = '-';
							if ($r['ts'] > 0) {
								$dt_clean = trim(preg_replace('/\s+/u', ' ', str_replace('&nbsp;', ' ', (string)ThaiTimeConvert($r['ts'], '1', ''))));
								$dt = thainumDigit($dt_clean);
							}
						?>
							<tr>
								<td><span class="badge <?= $cm['badge']; ?>"><?= htmlspecialchars($cm['label'], ENT_QUOTES, 'UTF-8'); ?></span></td>
								<td class="text-nowrap"><?= $r['ref'] !== '' ? $hl($r['ref']) : '<span class="text-muted">#' . intval($r['id']) . '</span>'; ?></td>
								<td class="fw-semibold text-dark"><?= $hl($r['title']); ?></td>
								<td class="text-muted"><?= $r['owner'] !== '' ? $hl($r['owner']) : '-'; ?></td>
								<td class="text-center text-nowrap"><?= htmlspecialchars($dt, ENT_QUOTES, 'UTF-8'); ?></td>
								<td class="text-center text-nowrap">
									<?php if ($r['url'] !== ''): ?>
										<a href="<?= htmlspecialchars($r['url'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm py-0 px-2 fw-semibold">
											<?= $r['is_file_link'] ? 'เปิดไฟล์' : 'เปิดดู'; ?>
										</a>
									<?php else: ?>
										<span class="text-muted">-</span>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
	<?php endif; ?>
</div>
