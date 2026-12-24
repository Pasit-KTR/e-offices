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
		$cur_uid   = intval($arr['user']['id'] ?? 0);
		$cur_wg    = intval($arr['user']['working'] ?? 0);
		$cur_uname = trim((string)($arr['user']['category_name'] ?? $_SESSION['user_user']));
		$cat_cond  = mo_tkk2_user_inbox_condition($cur_uid, $cur_wg);

		$cat_val = trim((string)($_POST['CATEGORY'] ?? ''));
		if ($cat_val === '') {
			$db->closedb();
			echo "<script language='javascript'>alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน');history.back();</script>";
			exit();
		}

		$list = (array)($_POST['list'] ?? array());
		if (empty($list) && !empty($_GET['id'])) {
			$list = array(intval($_GET['id']));
		}

		$cleanIds = array();
		foreach ($list as $value) {
			$vid = intval($value);
			if ($vid > 0) $cleanIds[$vid] = $vid;
		}
		$cleanIds = array_values($cleanIds);

		$done_mode = trim((string)($_POST['DONE_MODE'] ?? ''));
		$recMap = (!empty($cleanIds) && $done_mode !== '') ? mo_tkk2_get_received_map($cleanIds) : array();

		$doneCount = 0;
		$autoAckCount = 0;
		$skippedUnreceived = 0;
		$skippedTaken = array();

		foreach ($cleanIds as $vid) {
			if ($done_mode === 'all_with_ack' || $done_mode === 'received_only') {
				$chk = $db->select_query("SELECT id, category, edit, group_ska FROM " . TB_TKK2 . " WHERE id='{$vid}' AND {$cat_cond} LIMIT 1");
				$docRow = $chk ? $db->fetch($chk) : false;
				if (!$docRow) {
					$recNow = mo_tkk2_get_received_map(array($vid));
					if (!empty($recNow[$vid]['actor_name'])) {
						$skippedTaken[] = (string)$recNow[$vid]['actor_name'];
					}
					continue;
				}

				$origCat = (string)($docRow['category'] ?? '');
				$docEdit = (string)($docRow['edit'] ?? '');
				$isGroupDoc = (strpos($origCat, 'G') !== false);
				$canCheck = (
					($docEdit == 'นำส่งเจ้าหน้าที่') ||
					($docEdit == 'นำส่งเอกสาร') ||
					($docEdit == 'จัดเก็บ') ||
					(($docEdit == '') && (($arr['user']['turakan'] ?? '') == 7 || ($arr['user']['odgroup'] ?? '') == 4 || ($arr['user']['turakan'] ?? '') == 1)) ||
					in_array($docEdit, array('ทราบ', 'ชอบ', 'เอกสารมอบ', 'ลงนัด', 'แจ้ง', 'มอบ'), true) ||
					$isGroupDoc
				);
				if (!$canCheck) {
					continue;
				}

				$isReceived = isset($recMap[$vid]);
				if (!$isReceived) {
					if ($done_mode === 'received_only') {
						$skippedUnreceived++;
						continue;
					}
					// โหมด all_with_ack: บันทึกรับเรื่องให้อัตโนมัติ (รองรับ atomic claim สำหรับหนังสือกลุ่ม)
					$isMultiCat = (strpos($origCat, ',') !== false || strpos($origCat, 'G') !== false);
					if ($isMultiCat) {
						$origCatEsc = mysql_real_escape_string($origCat);
						@mysql_query("UPDATE `" . TB_TKK2 . "` SET `category`='" . $cur_uid . "' WHERE `id`='{$vid}' AND `category`='{$origCatEsc}' LIMIT 1");
						if (@mysql_affected_rows() <= 0) {
							$recNow = mo_tkk2_get_received_map(array($vid));
							$who = !empty($recNow[$vid]['actor_name']) ? (string)$recNow[$vid]['actor_name'] : 'ผู้ใช้งานท่านอื่น';
							$skippedTaken[] = $who;
							continue;
						}
					}
					$holderLabel = mo_tkk2_format_category_label($origCat);
					$note = "รับเรื่องแล้วโดย {$cur_uname}";
					mo_tkk2_log_history($vid, 'receive', $cur_uid, $cur_uname, $holderLabel, $cur_uname, $note, (string)$cur_uid, (string)$cur_uid);
					$autoAckCount++;
				}
			}

			$db->update_db(TB_TKK2, array(
				"category"       => $cat_val,
				"cat"            => (string)($_POST['CAT'] ?? $cur_uid),
				"edit"           => (string)($_POST['EDIT'] ?? 'ดำเนินการแล้ว'),
				"namecom"        => (string)($_POST['NAMECOM'] ?? $cur_uid),
				"update_date"    => (string)TIMESTAMP,
				"enable_comment" => "1",
			), " id='{$vid}' ");
			$doneCount++;
		}
		$db->closedb();

		$retCat = trim((string)($_POST['RETURN_CAT'] ?? ''));
		if ($retCat === '') $retCat = (string)$cur_uid;
		$retPage = max(1, intval($_POST['RETURN_PAGE'] ?? 1));
		$retUrl = '?name=tkk2&op=tkk2_read&category=' . urlencode($retCat) . '&page=' . $retPage;
		$skippedTakenUnique = array_unique($skippedTaken);
		?>
		<div class="container py-5" style="max-width:540px;">
			<div class="card border-0 shadow-sm text-center p-4">
				<div class="mb-2" style="font-size:2.4rem;">✅</div>
				<h5 class="fw-bold text-success mb-2">บันทึกดำเนินการแล้วเรียบร้อย<?= $doneCount > 0 ? (' (' . $doneCount . ' รายการ)') : '' ?></h5>
				<?php if ($autoAckCount > 0): ?>
					<div class="text-primary small fw-semibold mb-1">📥 บันทึกรับเรื่องให้อัตโนมัติ <?= $autoAckCount ?> รายการ</div>
				<?php endif; ?>
				<?php if ($skippedUnreceived > 0): ?>
					<div class="text-muted small mb-1">ข้ามรายการที่ยังไม่รับเรื่อง <?= $skippedUnreceived ?> รายการ</div>
				<?php endif; ?>
				<?php if (!empty($skippedTakenUnique)): ?>
					<div class="alert alert-warning py-2 px-3 small my-2">
						⚠️ บางรายการมีผู้รับเรื่องไปแล้วก่อนหน้านี้โดย: <strong><?= htmlspecialchars(implode(', ', $skippedTakenUnique), ENT_QUOTES, 'UTF-8') ?></strong>
					</div>
				<?php endif; ?>
				<div class="text-muted small mb-3">กำลังกลับไปยังหน้าหนังสือเข้าใหม่...</div>
				<a href="<?= htmlspecialchars($retUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-primary btn-sm">กลับหน้าหนังสือเข้าใหม่</a>
			</div>
		</div>
		<meta http-equiv="refresh" content="<?= !empty($skippedTakenUnique) ? '3' : '1' ?>;url=<?= htmlspecialchars($retUrl, ENT_QUOTES, 'UTF-8') ?>">
		<?php
	} else {
		echo $PermissionFalse;
	}
} elseif (($_GET['op'] ?? '') == "tkk2_edit") {
	if (CheckLevelUser($_SESSION['user_user'], $_GET['op'])) {
		$vid = intval($_GET['id'] ?? 0);
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$res['tkk2'] = $db->select_query("SELECT * FROM " . TB_TKK2 . " WHERE id='{$vid}' LIMIT 1");
		$arr['tkk2'] = $db->fetch($res['tkk2']);
		if (!empty($arr['tkk2']['id'])) {
			@mysql_query("UPDATE " . TB_TKK2 . " SET pageview = pageview+1 WHERE id='{$vid}'");
		}
		$db->closedb();
		if (empty($arr['tkk2']['id'])) {
			echo '<div class="container py-4 text-center"><div class="alert alert-warning">ไม่มีเรื่อง</div></div>';
		} else {
			?>
			<div class="container py-3" style="max-width:720px;">
				<div class="card border-0 shadow-sm p-4 text-center">
					<h6 class="fw-bold text-primary mb-3">เรื่อง : <?= htmlspecialchars((string)$arr['tkk2']['topic'], ENT_QUOTES, 'UTF-8') ?></h6>
					<div class="d-flex flex-wrap justify-content-center gap-2">
						<?php if (!empty($arr['tkk2']['full_text'])): ?>
							<a href="data/tkk2/<?= htmlspecialchars((string)$arr['tkk2']['full_text'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-outline-danger btn-sm">ไฟล์ที่ 1</a>
						<?php endif; ?>
						<?php if (!empty($arr['tkk2']['full_texts'])): ?>
							<a href="data/tkk2/<?= htmlspecialchars((string)$arr['tkk2']['full_texts'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-outline-secondary btn-sm">ไฟล์ที่ 2</a>
						<?php endif; ?>
						<?php if (!empty($arr['tkk2']['full_textu'])): ?>
							<a href="data/tkk2/<?= htmlspecialchars((string)$arr['tkk2']['full_textu'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-outline-secondary btn-sm">ไฟล์ที่ 3</a>
						<?php endif; ?>
						<?php if (!empty($arr['tkk2']['full_texto'])): ?>
							<a href="data/tkk2/<?= htmlspecialchars((string)$arr['tkk2']['full_texto'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-outline-secondary btn-sm">ไฟล์ที่ 4</a>
						<?php endif; ?>
					</div>
				</div>
			</div>
			<?php
		}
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
			}
			if (!empty($arr['tkk2']['full_text'])) @unlink(DATA_DIR . "/tkk2/" . $arr['tkk2']['full_text']);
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
		}
		if (!empty($arr['tkk2']['full_text'])) @unlink(DATA_DIR . "/tkk2/" . $arr['tkk2']['full_text']);
		$db->closedb();
		echo '<div class="container py-4 text-center"><div class="alert alert-success">ได้ทำการลบเรียบร้อยแล้ว</div><a href="?name=user&file=tkk2" class="btn btn-outline-primary btn-sm">กลับหน้าจัดการ</a></div>';
	} else {
		echo $PermissionFalse;
	}
}
?>
