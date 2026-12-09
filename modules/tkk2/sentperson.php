<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
require_once __DIR__ . '/_tkk2_helpers.php';

if (($_GET['op'] ?? '') == "tkk2_edit" && ($_GET['action'] ?? '') == "edit") {
	if (CheckLevelUser($_SESSION['user_user'], $_GET['op'])) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		mo_tkk2_ensure_schema();

		$u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
		$res['user'] = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$u_esc}' LIMIT 1");
		$arr['user'] = $db->fetch($res['user']);
		$actor_id    = intval($arr['user']['id'] ?? 0);
		$actor_name  = trim((string)($arr['user']['category_name'] ?? $_SESSION['user_user']));

		$doc_id  = intval($_GET['id'] ?? 0);
		$raw_cat = trim((string)($_POST['CATEGORY'] ?? ''));
		$edit_val = trim((string)($_POST['EDIT'] ?? 'จัดเก็บ'));

		if ($doc_id <= 0 || $raw_cat === '') {
			$db->closedb();
			echo "<script language='javascript'>alert('กรุณาเลือกปลายทางที่ต้องการส่งต่อให้ครบถ้วน');history.back();</script>";
			exit();
		}

		$prev_cat = '';
		$res_prev = $db->select_query("SELECT category FROM " . TB_TKK2 . " WHERE id='{$doc_id}' LIMIT 1");
		if ($res_prev && ($row_prev = $db->fetch($res_prev))) {
			$prev_cat = trim((string)($row_prev['category'] ?? ''));
		}

		$is_return = ($raw_cat === 'B1' || $edit_val === 'คืน');

		if ($is_return) {
			$GLOBALS['MO_TKK2_SKIP_AUTO_HISTORY'] = true;
			try {
				$db->update_db(TB_TKK2, array(
					"category"       => "B1",
					"edit"           => "คืน",
					"namecom"        => (string)$actor_id,
					"sentback"       => "",
					"update_date"    => (string)TIMESTAMP,
					"enable_comment" => "0",
				), " id={$doc_id} ");
			} finally {
				$GLOBALS['MO_TKK2_SKIP_AUTO_HISTORY'] = false;
			}
			mo_tkk2_log_history(
				$doc_id,
				'return',
				$actor_id,
				$actor_name,
				$actor_name,
				'สารบรรณกลาง',
				"ส่งคืนสารบรรณกลางโดย {$actor_name}",
				(string)$actor_id,
				'B1'
			);
			$done_title = 'ส่งคืนสารบรรณกลางเรียบร้อยแล้ว';
			$done_sub   = 'ระบบส่งหนังสือกลับไปยังสารบรรณกลางแล้ว กำลังนำทางกลับ...';
		} else {
			$target_cat = $raw_cat;
			$hist_rid   = $raw_cat;
			$update_fields = array(
				"namecom"        => (string)$actor_id,
				"edit"           => $edit_val !== '' ? $edit_val : 'จัดเก็บ',
				"update_date"    => (string)TIMESTAMP,
				"enable_comment" => "1",
			);

			if (preg_match('/^WG:(\d+)$/', $raw_cat, $wm)) {
				$wg_id      = intval($wm[1]);
				$wgInfo     = mo_tkk2_workgroup_category_value($wg_id);
				$target_cat = $wgInfo['category'];
				$hist_rid   = 'G' . $wg_id;
				$to_lbl     = $wgInfo['wg_name'];
				$update_fields['group_ska'] = (string)$wg_id;
			} else {
				$to_lbl = mo_tkk2_format_category_label($target_cat);
			}
			$update_fields['category'] = $target_cat;

			$GLOBALS['MO_TKK2_SKIP_AUTO_HISTORY'] = true;
			try {
				$db->update_db(TB_TKK2, $update_fields, " id={$doc_id} ");
			} finally {
				$GLOBALS['MO_TKK2_SKIP_AUTO_HISTORY'] = false;
			}
			$from_saraban = ($prev_cat === 'B1');
			$from_lbl = $from_saraban ? 'สารบรรณกลาง' : $actor_name;
			$hist_note = $from_saraban
				? "สารบรรณกลาง โดย {$actor_name} ไปยัง {$to_lbl}"
				: "ส่งต่อโดย {$actor_name} → {$to_lbl}";
			mo_tkk2_log_history(
				$doc_id,
				'forward',
				$actor_id,
				$actor_name,
				$from_lbl,
				$to_lbl,
				$hist_note,
				(string)$actor_id,
				$hist_rid
			);
			$done_title = 'ส่งต่อหนังสือเรียบร้อยแล้ว';
			$done_sub   = 'ส่งต่อไปยัง ' . htmlspecialchars($to_lbl, ENT_QUOTES, 'UTF-8') . ' เรียบร้อยแล้ว กำลังนำทางกลับ...';
		}
		$db->closedb();
		?>
		<div class="container py-5" style="max-width:520px;">
			<div class="card border-0 shadow-sm text-center p-4" style="border-radius:14px;">
				<div class="mb-2" style="font-size:2.4rem;"><?= $is_return ? '↩️' : '✅' ?></div>
				<h5 class="fw-bold <?= $is_return ? 'text-danger' : 'text-success' ?> mb-2"><?= $done_title ?></h5>
				<div class="text-muted small mb-3"><?= $done_sub ?></div>
				<div>
					<a href="?name=tkk2&op=tkk2_read&category=<?= $actor_id ?>" class="btn btn-outline-primary btn-sm px-4">กลับหน้าหนังสือเข้าใหม่</a>
				</div>
			</div>
		</div>
		<meta http-equiv="refresh" content="1;url=?name=tkk2&op=tkk2_read&category=<?= $actor_id ?>">
		<?php
	} else {
		echo $PermissionFalse;
	}
} elseif (($_GET['op'] ?? '') == "tkk2_edit") {
	if (CheckLevelUser($_SESSION['user_user'], $_GET['op'])) {
		$doc_id = intval($_GET['id'] ?? 0);
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		mo_tkk2_ensure_schema();

		$u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
		$res['user'] = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$u_esc}' LIMIT 1");
		$cur_u   = $db->fetch($res['user']);
		$cur_uid = intval($cur_u['id'] ?? 0);
		$cur_wg  = intval($cur_u['working'] ?? 0);

		$res['tkk2'] = $db->select_query("SELECT * FROM " . TB_TKK2 . " WHERE id='{$doc_id}' LIMIT 1");
		$arr['tkk2'] = $db->fetch($res['tkk2']);

		$wg_name       = '';
		$receiver_name = '';
		$holder_label  = '';
		if (!empty($arr['tkk2'])) {
			$wg_name      = mo_tkk2_workgroup_name(intval($arr['tkk2']['group_ska'] ?? 0));
			$holder_label = mo_tkk2_format_category_label($arr['tkk2']['category'] ?? '');
			$receiver_name = mo_tkk2_format_last_actor($arr['tkk2']);
		}

		// นับจำนวนบุคลากรในแต่ละกลุ่มงาน
		$wg_counts = array();
		$rc = $db->select_query("SELECT working, COUNT(*) AS cnt FROM " . TB_user . " WHERE status='1' GROUP BY working");
		while ($rc && ($cr = $db->fetch($rc))) {
			$wg_counts[intval($cr['working'])] = intval($cr['cnt']);
		}

		// 1) นำส่งเจ้าหน้าที่ในกลุ่ม
		$staff_items = array();
		$rs1 = $db->select_query("SELECT id, category_name FROM " . TB_user . " WHERE working='{$cur_wg}' AND id!='{$cur_uid}' AND status='1' ORDER BY level, id");
		while ($rs1 && ($r1 = $db->fetch($rs1))) {
			$staff_items[] = array(
				'value' => (string)intval($r1['id']),
				'label' => trim((string)$r1['category_name']),
				'sub'   => '',
			);
		}

		// 2) นำส่งกลุ่มอื่น (เห็นทุกคนในกลุ่มแบบลงรับ)
		$workings = mo_tkk2_get_workgroups();
		$other_wg_items = array();
		foreach ($workings as $w) {
			$wid = intval($w['id']);
			if ($wid === $cur_wg && count($workings) > 1) continue;
			$cnt = intval($wg_counts[$wid] ?? 0);
			$other_wg_items[] = array(
				'value' => 'WG:' . $wid,
				'label' => trim((string)$w['category_name']),
				'sub'   => 'บุคลากร ' . $cnt . ' คน (เห็นทุกคนในกลุ่ม)',
			);
		}

		// 3) นำส่งผู้อำนวยการกลุ่ม
		$odgroup_items = array();
		$rs3 = $db->select_query("SELECT id, category_name FROM " . TB_user . " WHERE odgroup='4' AND id!='{$cur_uid}' AND status='1' ORDER BY id");
		while ($rs3 && ($r3 = $db->fetch($rs3))) {
			$odgroup_items[] = array(
				'value' => (string)intval($r3['id']),
				'label' => trim((string)$r3['category_name']),
				'sub'   => '',
			);
		}

		// 4) นำส่งเลขานุการ
		$raekha_items = array();
		$rs4 = $db->select_query("SELECT id, category_name FROM " . TB_user . " WHERE (raekha='9' OR work='9') AND status='1' ORDER BY id");
		while ($rs4 && ($r4 = $db->fetch($rs4))) {
			$raekha_items[] = array(
				'value' => (string)intval($r4['id']),
				'label' => trim((string)$r4['category_name']),
				'sub'   => '',
			);
		}

		$send_groups = array(
			'1' => array('title' => 'นำส่งเจ้าหน้าที่ในกลุ่ม', 'edit' => 'จัดเก็บ',  'is_wg' => false, 'is_return' => false, 'items' => $staff_items),
			'2' => array('title' => 'นำส่งกลุ่มอื่น',          'edit' => 'จัดเก็บ',  'is_wg' => true,  'is_return' => false, 'items' => $other_wg_items),
			'3' => array('title' => 'นำส่งผู้อำนวยการกลุ่ม',   'edit' => 'จัดเก็บ',  'is_wg' => false, 'is_return' => false, 'items' => $odgroup_items),
			'4' => array('title' => 'นำส่งเลขานุการ',          'edit' => 'เสนอแฟ้ม', 'is_wg' => false, 'is_return' => false, 'items' => $raekha_items),
			'5' => array('title' => 'ส่งคืนสารบรรณกลาง',       'edit' => 'คืน',      'is_wg' => false, 'is_return' => true,  'items' => array()),
		);

		$db->closedb();
		?>
<style>
.mo-sp-pill {
	display: flex;
	align-items: center;
	gap: 8px;
	padding: 10px 12px;
	border: 1.5px solid #e2e8f0;
	border-radius: 10px;
	background: #fff;
	cursor: pointer;
	transition: all .15s ease;
	font-size: 0.9rem;
	font-weight: 500;
	min-height: 44px;
}
.mo-sp-pill:hover { border-color: #93c5fd; background: #f8fafc; }
.mo-sp-pill.is-active {
	border-color: var(--mo-primary, #0b5cad);
	background: var(--mo-primary-soft, #eff6ff);
	color: var(--mo-primary-dark, #073f78);
	font-weight: 600;
}
.mo-sp-pill.is-return-active {
	border-color: #dc2626;
	background: #fef2f2;
	color: #b91c1c;
	font-weight: 600;
}
.mo-sp-box {
	background: #f8fafc;
	border: 1px solid #e2e8f0;
	border-radius: 12px;
	padding: 14px;
	margin-top: 10px;
}
.mo-sp-person {
	display: flex;
	align-items: center;
	gap: 8px;
	padding: 8px 10px;
	border-radius: 8px;
	border: 1px solid #e2e8f0;
	background: #fff;
	cursor: pointer;
	font-size: 0.88rem;
	transition: all .12s ease;
}
.mo-sp-person:hover { border-color: #93c5fd; background: #f0f9ff; }
.mo-sp-person.is-selected {
	border-color: var(--mo-primary, #0b5cad);
	background: var(--mo-primary-soft, #eff6ff);
	color: var(--mo-primary-dark, #073f78);
	font-weight: 600;
}
</style>

<div class="container py-3 px-2 px-md-3" style="max-width:860px;">
	<?php if (empty($arr['tkk2'])): ?>
		<div class="alert alert-warning text-center">ไม่พบข้อมูลหนังสือราชการที่ระบุ</div>
	<?php else: ?>
		<!-- การ์ดรายละเอียดหนังสือราชการ -->
		<div class="card border-0 shadow-sm mb-3" style="border-radius:14px;overflow:hidden;">
			<div class="card-header bg-light border-bottom py-3 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
				<div class="d-flex align-items-center gap-2">
					<img src="images/crut.png" height="36" alt="">
					<div>
						<h5 class="mb-0 fw-bold text-dark">📄 รายละเอียดหนังสือราชการ</h5>
						<div class="text-muted small">เลขทะเบียนรับที่ <strong><?= htmlspecialchars((string)($arr['tkk2']['idtabain'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></strong> / พ.ศ. <?= htmlspecialchars((string)($arr['tkk2']['year'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
					</div>
				</div>
				<button type="button" class="btn btn-outline-secondary btn-sm" onclick="history.back();">&larr; ย้อนกลับ</button>
			</div>

			<div class="card-body p-3 p-md-4">
				<div class="row g-3 mb-3">
					<div class="col-12 col-md-6">
						<div class="small text-muted">เลขที่หนังสือ</div>
						<div class="fw-bold text-dark"><?= htmlspecialchars((string)($arr['tkk2']['tabain'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></div>
					</div>
					<div class="col-12 col-md-6">
						<div class="small text-muted">ลงวันที่</div>
						<div class="fw-semibold text-dark">
							<?= !empty($arr['tkk2']['date']) ? thai_date_fullmonth(strtotime($arr['tkk2']['date'])) : '-' ?>
						</div>
					</div>
					<div class="col-12">
						<div class="small text-muted">เรื่อง</div>
						<div class="fw-bold text-primary fs-6"><?= htmlspecialchars((string)($arr['tkk2']['topic'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></div>
					</div>
					<div class="col-12 col-md-6">
						<div class="small text-muted">จาก (หน่วยงานต้นทาง)</div>
						<div class="fw-semibold text-dark"><?= htmlspecialchars((string)($arr['tkk2']['school'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></div>
					</div>
					<div class="col-12 col-md-6">
						<div class="small text-muted">ถึงกลุ่มงาน</div>
						<div class="fw-semibold text-dark"><?= htmlspecialchars($wg_name !== '' ? $wg_name : WEB_AREA, ENT_QUOTES, 'UTF-8') ?></div>
					</div>
					<div class="col-12 col-md-6">
						<div class="small text-muted">วันที่ส่ง / ลงรับ</div>
						<div class="small text-dark">
							ส่ง: <?= !empty($arr['tkk2']['post_date']) ? ThaiTimeConvert($arr['tkk2']['post_date'], '2') : '-' ?>
							<?php if (!empty($arr['tkk2']['last_date'])): ?>
								<br>ลงรับ: <?= ThaiTimeConvert($arr['tkk2']['last_date'], '', '2') ?>
							<?php endif; ?>
						</div>
					</div>
					<div class="col-12 col-md-6">
						<div class="small text-muted">สถานะ / ที่อยู่หนังสือปัจจุบัน</div>
						<div class="d-flex flex-wrap align-items-center gap-2 mt-1">
							<span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25">
								📍 <?= htmlspecialchars($holder_label, ENT_QUOTES, 'UTF-8') ?>
							</span>
							<?php if ($receiver_name !== ''): ?>
								<span class="badge bg-light text-secondary border">ผู้ดำเนินการล่าสุด: <?= htmlspecialchars($receiver_name, ENT_QUOTES, 'UTF-8') ?></span>
							<?php endif; ?>
						</div>
					</div>
				</div>

				<!-- ไฟล์แนบ -->
				<div class="p-3 bg-light rounded-3 border mb-3">
					<div class="small fw-bold text-dark mb-2">📎 รายการเอกสารแนบ</div>
					<div class="d-flex flex-wrap gap-2">
						<?php if (!empty($arr['tkk2']['full_text'])): ?>
							<a href="data/tkk2/<?= htmlspecialchars((string)$arr['tkk2']['full_text'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-outline-danger btn-sm">📄 หนังสือนำ</a>
						<?php else: ?>
							<span class="text-muted small">ไม่มีเอกสารแนบ</span>
						<?php endif; ?>
						<?php if (!empty($arr['tkk2']['full_texts'])): ?>
							<a href="data/tkk2/<?= htmlspecialchars((string)$arr['tkk2']['full_texts'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-outline-secondary btn-sm">📎 สิ่งที่ส่งมาด้วย 1</a>
						<?php endif; ?>
						<?php if (!empty($arr['tkk2']['full_textu'])): ?>
							<a href="data/tkk2/<?= htmlspecialchars((string)$arr['tkk2']['full_textu'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-outline-secondary btn-sm">📎 สิ่งที่ส่งมาด้วย 2</a>
						<?php endif; ?>
						<?php if (!empty($arr['tkk2']['full_texto'])): ?>
							<a href="data/tkk2/<?= htmlspecialchars((string)$arr['tkk2']['full_texto'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-outline-secondary btn-sm">📎 สิ่งที่ส่งมาด้วย 3</a>
						<?php endif; ?>
						<?php if (!empty($arr['tkk2']['full_texty'])): ?>
							<a href="data/tkk2/<?= htmlspecialchars((string)$arr['tkk2']['full_texty'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-outline-secondary btn-sm">📎 สิ่งที่ส่งมาด้วย 4</a>
						<?php endif; ?>
					</div>
				</div>

				<!-- ประวัติเส้นทางเอกสาร -->
				<?php include("modules/tkk2/history.php"); ?>
			</div>
		</div>

		<!-- การ์ดส่งต่อหนังสือ -->
		<form name="myform" id="mo-sentperson-form" method="post" action="?name=tkk2&file=sentperson&op=tkk2_edit&action=edit&id=<?= $doc_id ?>" onsubmit="return moSpValidate();">
			<input type="hidden" name="NAMECOM" value="<?= $cur_uid ?>">

			<div class="card border-0 shadow-sm" style="border-radius:14px;overflow:hidden;">
				<div class="card-header bg-white border-bottom py-3 px-3 px-md-4">
					<h6 class="mb-0 fw-bold text-primary">📨 ส่งต่อไปยัง</h6>
				</div>

				<div class="card-body p-3 p-md-4">
					<div class="row g-2">
						<?php foreach ($send_groups as $gk => $g): ?>
							<div class="col-12 col-sm-6 col-md-4">
								<label class="mo-sp-pill" for="sp_chk_<?= $gk ?>">
									<input type="checkbox" class="form-check-input m-0 mo-sp-chk" name="EDIT" id="sp_chk_<?= $gk ?>" value="<?= htmlspecialchars($g['edit'], ENT_QUOTES, 'UTF-8') ?>" data-return="<?= !empty($g['is_return']) ? '1' : '0' ?>" onclick="moSpSelectGroup(this, '<?= $gk ?>')">
									<span><?= htmlspecialchars($g['title'], ENT_QUOTES, 'UTF-8') ?></span>
								</label>
							</div>
						<?php endforeach; ?>
					</div>

					<?php foreach ($send_groups as $gk => $g): ?>
						<div id="sp_group_<?= $gk ?>" class="mo-sp-box" style="display:none;">
							<?php if (!empty($g['is_return'])): ?>
								<div class="alert alert-danger py-2 px-3 mb-0 small d-flex align-items-center gap-2">
									<input type="radio" class="form-check-input m-0" name="CATEGORY" value="B1" id="sp_cat_return">
									<label for="sp_cat_return" class="mb-0 fw-semibold" style="cursor:pointer;">
										↩️ ยืนยันส่งคืนสารบรรณกลาง (ไม่ใช่หนังสือของกลุ่มนี้)
									</label>
								</div>
							<?php else: ?>
								<div class="small fw-semibold text-primary mb-2">
									<?= !empty($g['is_wg']) ? 'เลือกกลุ่มงานปลายทาง (บุคลากรทุกคนในกลุ่มงานจะเห็นหนังสือนี้)' : ('เลือกรายชื่อผู้รับ (' . htmlspecialchars($g['title'], ENT_QUOTES, 'UTF-8') . ')') ?>
								</div>
								<?php if (empty($g['items'])): ?>
									<div class="text-muted small">ไม่พบรายชื่อในหมวดนี้</div>
								<?php else: ?>
									<div class="row g-2">
										<?php foreach ($g['items'] as $m): ?>
											<div class="col-12 col-md-6">
												<label class="mo-sp-person">
													<input type="radio" class="form-check-input m-0" name="CATEGORY" value="<?= htmlspecialchars($m['value'], ENT_QUOTES, 'UTF-8') ?>" onchange="moSpPersonHighlight(this)">
													<span class="d-flex flex-column">
														<span><?= htmlspecialchars($m['label'], ENT_QUOTES, 'UTF-8') ?></span>
														<?php if (!empty($m['sub'])): ?>
															<span class="text-muted" style="font-size:0.76rem;font-weight:400;"><?= htmlspecialchars($m['sub'], ENT_QUOTES, 'UTF-8') ?></span>
														<?php endif; ?>
													</span>
												</label>
											</div>
										<?php endforeach; ?>
									</div>
								<?php endif; ?>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>

					<div class="row g-2 mt-4 pt-3 border-top">
						<div class="col-6 col-md-auto ms-md-auto">
							<button type="button" class="btn btn-outline-secondary w-100 px-4 py-2 fw-semibold" style="min-height:44px;" onclick="history.back();">
								&larr; ย้อนกลับ
							</button>
						</div>
						<div class="col-6 col-md-auto">
							<button type="submit" id="btn_sp_submit" class="btn btn-primary w-100 px-5 py-2 fw-semibold" style="min-height:44px;">
								💾 บันทึกการส่งต่อ
							</button>
						</div>
					</div>
				</div>
			</div>
		</form>
	<?php endif; ?>
</div>

<script type="text/javascript">
function moSpSelectGroup(chk, num) {
	var all = document.querySelectorAll('.mo-sp-chk');
	for (var i = 0; i < all.length; i++) {
		if (all[i] !== chk) all[i].checked = false;
		var p = all[i].closest('.mo-sp-pill');
		if (!p) continue;
		var isRet = all[i].getAttribute('data-return') === '1';
		p.classList.remove('is-active', 'is-return-active');
		if (all[i].checked) {
			p.classList.add(isRet ? 'is-return-active' : 'is-active');
		}
	}

	var isReturnSelected = chk.checked && chk.getAttribute('data-return') === '1';
	var btn = document.getElementById('btn_sp_submit');
	if (btn) {
		btn.classList.toggle('btn-danger', isReturnSelected);
		btn.classList.toggle('btn-primary', !isReturnSelected);
		btn.textContent = isReturnSelected ? '↩️ ยืนยันส่งคืนสารบรรณกลาง' : '💾 บันทึกการส่งต่อ';
	}

	for (var g = 1; g <= 5; g++) {
		var box = document.getElementById('sp_group_' + g);
		if (!box) continue;
		var show = chk.checked && (String(g) === String(num));
		box.style.display = show ? '' : 'none';
		var radios = box.querySelectorAll('input[type="radio"]');
		if (!show) {
			for (var r = 0; r < radios.length; r++) {
				radios[r].checked = false;
				var it = radios[r].closest('.mo-sp-person');
				if (it) it.classList.remove('is-selected');
			}
		} else if (radios.length === 1) {
			radios[0].checked = true;
			var s = radios[0].closest('.mo-sp-person');
			if (s) s.classList.add('is-selected');
		}
	}
}
function moSpPersonHighlight(r) {
	var all = document.querySelectorAll('.mo-sp-person');
	for (var i = 0; i < all.length; i++) all[i].classList.remove('is-selected');
	var it = r.closest('.mo-sp-person');
	if (it && r.checked) it.classList.add('is-selected');
}
function moSpValidate() {
	if (!document.querySelector('#mo-sentperson-form input[name="CATEGORY"]:checked')) {
		alert('กรุณาเลือกผู้รับหรือปลายทางที่ต้องการส่งต่อ');
		return false;
	}
	return true;
}
</script>
		<?php
	} else {
		echo $PermissionFalse;
	}
} elseif (($_GET['op'] ?? '') == "tkk2_del" && ($_GET['action'] ?? '') == "multidel") {
	if (CheckLevel($_SESSION['admin_user'], $_GET['op'])) {
		foreach ((array)($_POST['list'] ?? array()) as $value) {
			$vid = intval($value);
			$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
			$res['tkk2'] = $db->select_query("SELECT * FROM " . TB_TKK2 . " WHERE id='{$vid}'");
			$arr['tkk2'] = $db->fetch($res['tkk2']);
			$db->del(TB_TKK2, " id='{$vid}' ");
			if (!empty($arr['tkk2']['post_date'])) {
				@unlink("tkk2data/" . $arr['tkk2']['post_date'] . ".txt");
				@unlink("tkk2icon/" . $arr['tkk2']['post_date'] . ".jpg");
			}
			if (!empty($arr['tkk2']['full_text'])) @unlink("tkk2/" . $arr['tkk2']['full_text']);
			$db->closedb();
		}
		echo '<div class="container py-4 text-center"><div class="alert alert-success">ได้ทำการลบเรียบร้อยแล้ว</div><a href="?name=admin&file=tkk2" class="btn btn-outline-primary btn-sm">กลับหน้าจัดการ</a></div>';
	} else {
		echo $PermissionFalse;
	}
} elseif (($_GET['op'] ?? '') == "tkk2_del") {
	if (CheckLevel($_SESSION['admin_user'], $_GET['op'])) {
		$vid = intval($_GET['id'] ?? 0);
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$res['tkk2'] = $db->select_query("SELECT * FROM " . TB_TKK2 . " WHERE id='{$vid}'");
		$arr['tkk2'] = $db->fetch($res['tkk2']);
		$db->del(TB_TKK2, " id='{$vid}' ");
		if (!empty($arr['tkk2']['post_date'])) {
			@unlink("tkk2data/" . $arr['tkk2']['post_date'] . ".txt");
			@unlink("tkk2icon/" . $arr['tkk2']['post_date'] . ".jpg");
		}
		if (!empty($arr['tkk2']['full_text'])) @unlink("tkk2/" . $arr['tkk2']['full_text']);
		$db->closedb();
		echo '<div class="container py-4 text-center"><div class="alert alert-success">ได้ทำการลบเรียบร้อยแล้ว</div><a href="?name=user&file=tkk2" class="btn btn-outline-primary btn-sm">กลับหน้าจัดการ</a></div>';
	} else {
		echo $PermissionFalse;
	}
}
?>
