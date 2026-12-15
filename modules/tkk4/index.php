<?php
CheckUsersch($_SESSION['usersch_user'], $_SESSION['usersch_pwd']);

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$sch_u_esc = mysql_real_escape_string((string)$_SESSION['usersch_user']);
$q_sch = $db->select_query("SELECT * FROM " . TB_usersch . " WHERE username='{$sch_u_esc}' LIMIT 1");
$arr['usersch'] = $db->fetch($q_sch);
$sch_id   = intval($arr['usersch']['id'] ?? 0);
$sch_name = trim((string)($arr['usersch']['name'] ?? ''));

$docs = array();
$sender_ids = array();
if ($sch_id > 0) {
	$q_docs = $db->select_query(
		"SELECT a.* FROM " . TB_TKK4 . " a "
		. "LEFT JOIN " . TB_TKK4_COMMENT . " c ON a.id = c.tkk4_id AND c.catno = '{$sch_id}' "
		. "WHERE a.category LIKE '%,{$sch_id},%' AND c.tkk4_id IS NULL "
		. "ORDER BY a.update_date DESC"
	);
	while ($q_docs && ($r = $db->fetch($q_docs))) {
		$docs[] = $r;
		$cid = intval($r['cat'] ?? 0);
		if ($cid > 0) $sender_ids[$cid] = $cid;
	}
}

$senders = array();
if (!empty($sender_ids)) {
	$id_list = implode(',', array_map('intval', $sender_ids));
	$q_u = $db->select_query("SELECT id, category_name, tel FROM " . TB_user . " WHERE id IN ({$id_list})");
	while ($q_u && ($u = $db->fetch($q_u))) {
		$senders[intval($u['id'])] = array(
			'name' => trim((string)($u['category_name'] ?? '')),
			'tel'  => trim((string)($u['tel'] ?? '')),
		);
	}
}
$db->closedb();
?>
<div class="container-fluid px-0">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">
				📥 หนังสือราชการเข้าใหม่
				<span class="badge rounded-pill text-bg-primary align-middle ms-1"><?= count($docs) ?></span>
			</h4>
			<?php if ($sch_name !== ''): ?>
				<div class="text-muted small"><?= htmlspecialchars($sch_name, ENT_QUOTES, 'UTF-8') ?> — เปิดอ่านเอกสารแล้วกดปุ่ม <strong>จัดเก็บ</strong> เพื่อลงทะเบียนรับ</div>
			<?php endif; ?>
		</div>
		<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
	</div>

	<?php if (empty($docs)): ?>
		<div class="card border-0 shadow-sm">
			<div class="card-body text-center text-muted py-5">ไม่มีหนังสือราชการเข้าใหม่ในขณะนี้</div>
		</div>
	<?php else: ?>
		<!-- เดสก์ท็อป -->
		<div class="card border-0 shadow-sm d-none d-lg-block" style="border-radius:14px;overflow:hidden;">
			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0 small">
					<thead class="table-success">
						<tr>
							<th style="width:155px;">เลขหนังสือ</th>
							<th>เรื่อง / รายการเอกสาร</th>
							<th class="text-center" style="width:210px;">ผู้ส่ง</th>
							<th class="text-center" style="width:120px;">สถานะ</th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($docs as $d):
						$did    = intval($d['id']);
						$cid    = intval($d['cat'] ?? 0);
						$s_name = $senders[$cid]['name'] ?? '-';
						$s_tel  = $senders[$cid]['tel'] ?? '';
						$tabain = function_exists('mo_tkk4_format_tabain') ? mo_tkk4_format_tabain($d, false) : trim((string)($d['tabain'] ?? ''));
						$tabain_disp = (strpos($tabain, 'ศธ') === 0) ? $tabain : ('ศธ ' . $tabain);
						$date_disp = !empty($d['date']) ? thai_date_fullmonth(strtotime((string)$d['date'])) : '-';
					?>
						<tr>
							<td class="fw-semibold text-nowrap"><?= htmlspecialchars($tabain_disp, ENT_QUOTES, 'UTF-8') ?></td>
							<td>
								<div class="d-flex align-items-start gap-2">
									<img src="images/krut.png" width="16" alt="" class="mt-1 flex-shrink-0">
									<div>
										<div class="fw-semibold text-dark"><?= $d['topic'] ?></div>
										<div class="text-muted small">ลว. <?= $date_disp ?></div>
										<div class="d-flex flex-wrap gap-1 mt-1">
											<?php if (!empty($d['full_text'])): ?>
												<a href="data/tkk4/<?= htmlspecialchars((string)$d['full_text'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="badge bg-danger bg-opacity-10 text-danger text-decoration-none border border-danger border-opacity-25">📄 หนังสือนำ</a>
											<?php else: ?>
												<span class="text-muted small">ไม่มีเอกสาร</span>
											<?php endif; ?>
											<?php if (!empty($d['full_texts'])): ?>
												<a href="data/tkk4/<?= htmlspecialchars((string)$d['full_texts'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="badge bg-light text-primary text-decoration-none border">📎 แนบฉบับ 1</a>
											<?php endif; ?>
											<?php if (!empty($d['full_textu'])): ?>
												<a href="data/tkk4/<?= htmlspecialchars((string)$d['full_textu'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="badge bg-light text-primary text-decoration-none border">📎 แนบฉบับ 2</a>
											<?php endif; ?>
											<?php if (!empty($d['full_texto'])): ?>
												<a href="data/tkk4/<?= htmlspecialchars((string)$d['full_texto'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="badge bg-light text-primary text-decoration-none border">📎 แนบฉบับ 3</a>
											<?php endif; ?>
											<?php if (!empty($d['full_texty'])): ?>
												<a href="data/tkk4/<?= htmlspecialchars((string)$d['full_texty'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="badge bg-light text-primary text-decoration-none border">📎 แนบฉบับ 4</a>
											<?php endif; ?>
										</div>
									</div>
								</div>
							</td>
							<td class="text-center">
								<div class="fw-medium text-dark"><?= htmlspecialchars($s_name, ENT_QUOTES, 'UTF-8') ?></div>
								<?php if ($s_tel !== ''): ?>
									<div class="text-muted small">โทร : <?= htmlspecialchars($s_tel, ENT_QUOTES, 'UTF-8') ?></div>
								<?php endif; ?>
							</td>
							<td class="text-center">
								<form method="post" action="?name=tkk4&amp;file=comment&amp;id=<?= $did ?>" class="m-0">
									<input type="hidden" name="CATNO" value="<?= $sch_id ?>">
									<button type="submit" class="btn btn-success btn-sm fw-semibold text-nowrap px-3">
										💾 จัดเก็บ
									</button>
								</form>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<!-- มือถือ & แท็บเล็ต -->
		<div class="d-lg-none">
			<?php foreach ($docs as $d):
				$did    = intval($d['id']);
				$cid    = intval($d['cat'] ?? 0);
				$s_name = $senders[$cid]['name'] ?? '-';
				$s_tel  = $senders[$cid]['tel'] ?? '';
				$tabain = function_exists('mo_tkk4_format_tabain') ? mo_tkk4_format_tabain($d, false) : trim((string)($d['tabain'] ?? ''));
				$tabain_disp = (strpos($tabain, 'ศธ') === 0) ? $tabain : ('ศธ ' . $tabain);
				$date_disp = !empty($d['date']) ? thai_date_fullmonth(strtotime((string)$d['date'])) : '-';
			?>
				<div class="card border-0 shadow-sm mb-2">
					<div class="card-body p-3">
						<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1 small">
							<span class="badge text-bg-light border text-primary fw-semibold"><?= htmlspecialchars($tabain_disp, ENT_QUOTES, 'UTF-8') ?></span>
							<span class="text-muted">ลว. <?= $date_disp ?></span>
						</div>
						<div class="fw-semibold text-dark d-flex align-items-start gap-2 mb-2">
							<img src="images/krut.png" width="15" alt="" class="mt-1 flex-shrink-0">
							<span><?= $d['topic'] ?></span>
						</div>
						<div class="d-flex flex-wrap gap-1 mb-2">
							<?php if (!empty($d['full_text'])): ?>
								<a href="data/tkk4/<?= htmlspecialchars((string)$d['full_text'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-outline-danger btn-sm py-0 px-2">📄 หนังสือนำ</a>
							<?php else: ?>
								<span class="small text-muted">ไม่มีเอกสาร</span>
							<?php endif; ?>
							<?php if (!empty($d['full_texts'])): ?>
								<a href="data/tkk4/<?= htmlspecialchars((string)$d['full_texts'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-outline-primary btn-sm py-0 px-2">📎 แนบ 1</a>
							<?php endif; ?>
							<?php if (!empty($d['full_textu'])): ?>
								<a href="data/tkk4/<?= htmlspecialchars((string)$d['full_textu'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-outline-primary btn-sm py-0 px-2">📎 แนบ 2</a>
							<?php endif; ?>
							<?php if (!empty($d['full_texto'])): ?>
								<a href="data/tkk4/<?= htmlspecialchars((string)$d['full_texto'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-outline-primary btn-sm py-0 px-2">📎 แนบ 3</a>
							<?php endif; ?>
							<?php if (!empty($d['full_texty'])): ?>
								<a href="data/tkk4/<?= htmlspecialchars((string)$d['full_texty'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-outline-primary btn-sm py-0 px-2">📎 แนบ 4</a>
							<?php endif; ?>
						</div>
						<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-2 border-top small">
							<div class="text-secondary">
								👤 <?= htmlspecialchars($s_name, ENT_QUOTES, 'UTF-8') ?><?= $s_tel !== '' ? (' · โทร ' . htmlspecialchars($s_tel, ENT_QUOTES, 'UTF-8')) : '' ?>
							</div>
							<form method="post" action="?name=tkk4&amp;file=comment&amp;id=<?= $did ?>" class="m-0">
								<input type="hidden" name="CATNO" value="<?= $sch_id ?>">
								<button type="submit" class="btn btn-success btn-sm fw-semibold px-3">
									💾 จัดเก็บ
								</button>
							</form>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>
