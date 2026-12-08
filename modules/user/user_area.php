<?php
mo_require_any_login();

$search_raw = trim((string)($_REQUEST['search'] ?? ''));

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);

// ดึงกลุ่มงานทั้งหมด (เรียงตามลำดับกลุ่มงานใน working_cat)
$wgs = array();
$res_wg = $db->select_query("SELECT id, category_name FROM " . TB_WORKING_CAT . " WHERE status IN ('1','2') ORDER BY " . mo_workgroup_order_sql());
while ($res_wg && ($w = $db->fetch($res_wg))) {
	$wgs[intval($w['id'])] = trim((string)$w['category_name']);
}

// เรียงลำดับบุคลากรตาม sort_order ใน user_cp
$__order_u = "u.working ASC, " . mo_user_order_sql('u');

// ดึงบุคลากรทั้งหมด
$res_users = $db->select_query(
	"SELECT u.id, u.category_name, u.posit, u.tel, u.working, u.level, u.pic "
	. "FROM " . TB_user . " u "
	. "WHERE u.level > 3 AND u.status = '1' "
	. "ORDER BY {$__order_u}"
);

$by_group = array();
$total_rows = 0;
while ($res_users && ($u = $db->fetch($res_users))) {
	$wid = intval($u['working'] ?? 0);
	$by_group[$wid][] = $u;
	$total_rows++;
}

$groups = array();
foreach ($wgs as $wid => $wname) {
	if (empty($by_group[$wid])) continue;
	$groups[] = array(
		'id'      => $wid,
		'name'    => $wname,
		'members' => $by_group[$wid],
	);
	unset($by_group[$wid]);
}
// เผื่อมีบุคลากรที่อยู่นอกกลุ่มหลัก
if (!empty($by_group)) {
	$others = array();
	foreach ($by_group as $list) {
		foreach ($list as $m) $others[] = $m;
	}
	if (!empty($others)) {
		$groups[] = array(
			'id'      => 0,
			'name'    => 'อื่น ๆ / ไม่ระบุกลุ่มงาน',
			'members' => $others,
		);
	}
}
$db->closedb();
?>
<div class="container-xl py-3 px-2 px-md-3">
<?php
mo_ui_page_header(
	'รายชื่อและเบอร์โทรศัพท์บุคลากรสำนักงาน',
	'แบ่งตามกลุ่มงาน · ทั้งหมด ' . number_format($total_rows) . ' คน (พ.ศ. ' . MO_ACTIVE_YEAR . ')',
	array(
		array('label' => '← กลับหน้าแรก', 'href' => 'index.php', 'class' => 'btn-outline-secondary'),
	)
);
?>
	<div class="card border-0 shadow-sm mb-3">
		<div class="card-body py-3">
			<div class="row g-2 align-items-center">
				<div class="col-12 col-md-6 col-lg-5">
					<input type="search" id="mo-dir-search" class="form-control form-control-sm"
						placeholder="🔍 พิมพ์ค้นหาชื่อ-นามสกุล, ตำแหน่ง, กลุ่มงาน หรือเบอร์โทร..."
						value="<?= mo_e($search_raw); ?>" oninput="moFilterDir()">
				</div>
				<div class="col-12 col-md-4 col-lg-4">
					<select id="mo-dir-group" class="form-select form-select-sm" onchange="moFilterDir()">
						<option value="">-- แสดงทุกกลุ่มงาน (<?= count($groups) ?> กลุ่ม) --</option>
						<?php foreach ($groups as $g): ?>
							<option value="<?= (int)$g['id'] ?>"><?= mo_e($g['name']) ?> (<?= count($g['members']) ?>)</option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="col-12 col-md-2 col-lg-3 text-md-end small text-muted">
					แสดง <span class="badge rounded-pill text-bg-primary" id="mo-dir-count"><?= number_format($total_rows) ?> คน</span>
				</div>
			</div>
		</div>
	</div>

	<div id="mo-dir-empty" class="card border-0 shadow-sm" style="display:none;">
		<div class="card-body text-center text-muted py-5">ไม่พบรายชื่อบุคลากรที่ตรงกับคำค้นหา</div>
	</div>

	<div id="mo-dir-list">
		<?php foreach ($groups as $g): ?>
			<div class="mo-dir-group mb-3 border rounded-3 bg-white shadow-sm overflow-hidden" data-gid="<?= (int)$g['id'] ?>">
				<div class="d-flex align-items-center justify-content-between px-3 py-2 bg-light border-bottom">
					<span class="fw-bold text-primary">🏢 <?= mo_e($g['name']) ?></span>
					<span class="badge rounded-pill text-bg-light border text-secondary mo-dir-gcount"><?= count($g['members']) ?> คน</span>
				</div>
				<div class="p-2 p-md-3 row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-2">
					<?php foreach ($g['members'] as $m):
						$m_id   = intval($m['id'] ?? 0);
						$m_name = trim((string)($m['category_name'] ?? ''));
						$m_pos  = trim((string)($m['posit'] ?? ''));
						$m_tel  = trim((string)($m['tel'] ?? ''));
						$m_href = preg_replace('/[^0-9+]/', '', $m_tel);
						$m_pic_val = trim((string)($m['pic'] ?? ''));
						$m_cand_id  = $m_id > 0 ? ('usericon/' . $m_id . '.jpg') : '';
						$m_cand_pic = $m_pic_val !== '' ? ('usericon/' . basename($m_pic_val) . '.jpg') : '';
						$m_file = '';
						$m_mtime = 0;
						foreach (array_unique(array_filter(array($m_cand_id, $m_cand_pic))) as $__cand) {
							clearstatcache(true, $__cand);
							if (is_file($__cand)) {
								$__mt = (int)@filemtime($__cand);
								if ($m_file === '' || $__mt > $m_mtime) {
									$m_file = $__cand;
									$m_mtime = $__mt;
								}
							}
						}
						$m_photo = $m_file !== '' ? ($m_file . '?v=' . $m_mtime) : 'usericon/user.jpg';
						$search_blob = mb_strtolower($m_name . ' ' . $m_pos . ' ' . $m_tel . ' ' . $g['name'], 'UTF-8');
					?>
						<div class="col mo-dir-item" data-search="<?= mo_e($search_blob) ?>">
							<div class="d-flex flex-column align-items-center text-center justify-content-between gap-2 p-3 rounded border bg-light-subtle h-100">
								<div class="w-100 d-flex flex-column align-items-center">
									<img src="<?= mo_e($m_photo) ?>" alt="<?= mo_e($m_name) ?>" loading="lazy"
										class="rounded-circle border shadow-sm mb-2 bg-white"
										style="width:76px;height:76px;object-fit:cover;object-position:top;">
									<div class="fw-semibold text-dark" style="font-size:15px;"><?= mo_e($m_name) ?></div>
									<?php if ($m_pos !== ''): ?>
										<div class="text-muted" style="font-size:13px;"><?= mo_e($m_pos) ?></div>
									<?php endif; ?>
								</div>
								<div class="mt-1">
									<?php if ($m_tel !== '' && $m_href !== ''): ?>
										<a href="tel:<?= mo_e($m_href) ?>" class="btn btn-outline-primary btn-sm py-1 px-2 text-nowrap" style="font-size:13.5px;">📞 <?= mo_e($m_tel) ?></a>
									<?php else: ?>
										<span class="text-muted small">-</span>
									<?php endif; ?>
								</div>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endforeach; ?>
	</div>
</div>
<script>
function moFilterDir() {
	var qEl = document.getElementById('mo-dir-search');
	var gEl = document.getElementById('mo-dir-group');
	var q   = (qEl ? qEl.value : '').trim().toLowerCase();
	var gid = gEl ? gEl.value : '';
	var total = 0;

	document.querySelectorAll('.mo-dir-group').forEach(function(grp) {
		var matchGroup = (!gid || grp.getAttribute('data-gid') === gid);
		var shown = 0;
		grp.querySelectorAll('.mo-dir-item').forEach(function(item) {
			var ok = matchGroup && (!q || (item.getAttribute('data-search') || '').indexOf(q) !== -1);
			item.style.display = ok ? '' : 'none';
			if (ok) shown++;
		});
		grp.style.display = shown > 0 ? '' : 'none';
		var gc = grp.querySelector('.mo-dir-gcount');
		if (gc) gc.textContent = shown + ' คน';
		total += shown;
	});

	var cnt = document.getElementById('mo-dir-count');
	if (cnt) cnt.textContent = total.toLocaleString() + ' คน';
	var emptyEl = document.getElementById('mo-dir-empty');
	if (emptyEl) emptyEl.style.display = total === 0 ? '' : 'none';
}
<?php if ($search_raw !== ''): ?>
document.addEventListener('DOMContentLoaded', moFilterDir);
<?php endif; ?>
</script>
