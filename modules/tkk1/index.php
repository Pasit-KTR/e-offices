<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

if (($_GET['op'] ?? '') == "tkk1_read") {
	if (CheckLevelUser($_SESSION['user_user'], $_GET['op'])) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$__u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
		$res['cur_user'] = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$__u_esc}' LIMIT 1");
		$cur_user = $db->fetch($res['cur_user']);
		$cur_uid = intval($cur_user['id'] ?? 0);
		$cur_status = (string)($cur_user['status'] ?? '');

		$res['tkk1'] = $db->select_query(
			"SELECT * FROM " . TB_TKK1 . " WHERE "
			. "category='{$cur_uid}' AND edit='15' "
			. "OR category='{$cur_uid}' AND edit='5' "
			. "OR category='{$cur_uid}' AND edit='1' "
			. "OR posted='{$cur_uid}' AND comment1='' AND category!='{$cur_uid}' AND edit='15' "
			. "OR posted='{$cur_uid}' AND comment1='' AND category!='{$cur_uid}' AND edit='1' "
			. "ORDER BY id DESC"
		);

		$user_cache = array();
		$get_user = function ($uid_lookup) use ($db, &$user_cache) {
			$k = intval($uid_lookup);
			if ($k <= 0) return null;
			if (!array_key_exists($k, $user_cache)) {
				$ru = $db->select_query("SELECT * FROM " . TB_user . " WHERE id='{$k}' LIMIT 1");
				$user_cache[$k] = $ru ? $db->fetch($ru) : null;
			}
			return $user_cache[$k];
		};

		$items = array();
		while ($row = $db->fetch($res['tkk1'])) {
			$rid = intval($row['id']);
			$author_u = $get_user($row['posted'] ?? 0);
			$author_info = mo_tkk1_author_info($row, $author_u);
			$passer_u = $get_user($row['namecom'] ?? 0);

			$c1 = (string)($row['comment1'] ?? '');
			$c3 = (string)($row['comment3'] ?? '');
			$cb = (string)($row['comment_b'] ?? '');
			$ed = (string)($row['edit'] ?? '');
			$rb = (string)($row['rabob'] ?? '');
			$is_err_file = (
				(intval($row['posted'] ?? 0) === $cur_uid && $c1 === '' && ($ed === '15' || $ed === '1') && $c3 === '' && $cb !== '18')
			);

			// รวบรวมปุ่มการปฏิบัติทั้งหมดไว้ในอาเรย์เดียว ใช้ได้ทั้งตารางเดสก์ท็อปและปุ่มซ้าย-ขวาบนมือถือ/แท็บเล็ต
			$actions = array();
			if ($ed === '5') {
				$actions[] = array('label' => 'จัดการแก้ไข', 'href' => '?name=tkk1&file=bookperson&op=tkk1_edit&id=' . $rid, 'cls' => 'btn-danger');
			}
			if ($c3 === 'ขอพบ' || $c1 === 'แก้ไข') {
				$actions[] = array('label' => 'ดูรายละเอียด', 'href' => "javascript:NewWindow('popup2.php?name=tkk1&file=readtkk1&id={$rid}','acepopup','1024','720','center','front');", 'cls' => 'btn-outline-secondary');
				$actions[] = array('label' => 'จัดการแก้ไข', 'href' => '?name=tkk1&file=readedit&op=tkk1_edit&id=' . $rid, 'cls' => 'btn-danger');
			}
			if ($rb === '30') {
				$actions[] = array('label' => 'ลงทะเบียน', 'href' => '?name=tkk1&file=tabain2&op=tkk1_edit&id=' . $rid, 'cls' => 'btn-outline-info', 'img' => 'myoffice/' . htmlspecialchars($rb, ENT_QUOTES, 'UTF-8') . '.gif');
			}
			if ($rb === '29') {
				$actions[] = array('label' => 'จัดเก็บ', 'href' => '?name=tkk1&file=tabain2&op=tkk1_edit&id=' . $rid, 'cls' => 'btn-outline-success');
			}
			if ($c1 === 'รอเสนอแฟ้ม' && intval($row['posted'] ?? 0) === $cur_uid) {
				$actions[] = array('label' => 'แก้ไขบันทึก', 'href' => '?name=tkk1&file=addedit&op=tkk1_edit&id=' . $rid, 'cls' => 'btn-outline-warning');
			}
			if ($c1 === 'รอเสนอแฟ้ม') {
				$actions[] = array('label' => 'เสนอแฟ้ม', 'href' => '?name=tkk1&file=sent&op=tkk1_edit&id=' . $rid, 'cls' => 'btn-outline-primary');
				$actions[] = array('label' => 'แนบไฟล์', 'href' => '?name=tkk1&file=bookperson&op=tkk1_edit&id=' . $rid, 'cls' => 'btn-outline-danger');
			}
			if ($is_err_file) {
				$actions[] = array('label' => 'ดึงกลับ', 'href' => '?name=tkk1&file=readback&op=tkk1_edit&id=' . $rid, 'cls' => 'btn-outline-danger');
			}
			$popup_url = "popup2.php?name=tkk1&file=readtkk1&id={$rid}";
			$popup_js_for = function ($url) {
				return "javascript:NewWindow('{$url}','acepopup','1024','760','center','front');";
			};

			if ($c1 === 'หัวหน้างาน') {
				$popup_url = "popup2.php?name=tkk1&file=readone&op=tkk1_edit&id={$rid}";
				$actions[] = array('label' => 'ดำเนินการต่อ', 'href' => $popup_js_for($popup_url), 'cls' => 'btn-outline-primary');
			} elseif ($c1 === 'ผู้อำนวยการกลุ่ม') {
				$popup_url = "popup2.php?name=tkk1&file=readtwo&op=tkk1_edit&id={$rid}";
				$actions[] = array('label' => 'ดำเนินการต่อ', 'href' => $popup_js_for($popup_url), 'cls' => 'btn-outline-primary');
			} elseif ($c1 === 'รองผู้อำนวยการ') {
				$popup_url = "popup2.php?name=tkk1&file=readtree&op=tkk1_edit&id={$rid}";
				$actions[] = array('label' => 'ดำเนินการต่อ', 'href' => $popup_js_for($popup_url), 'cls' => 'btn-outline-primary');
			} elseif ($c1 === 'เลขานุการ') {
				$popup_url = "popup2.php?name=tkk1&file=readreakha&op=tkk1_edit&id={$rid}";
				$actions[] = array('label' => 'ดำเนินการต่อ', 'href' => $popup_js_for($popup_url), 'cls' => 'btn-outline-primary');
			} elseif ($c1 === 'รักษาการ' || $c1 === 'ผู้อำนวยการ') {
				$popup_url = "popup2.php?name=tkk1&file=readod&op=tkk1_edit&id={$rid}";
				$actions[] = array('label' => 'ดำเนินการต่อ', 'href' => $popup_js_for($popup_url), 'cls' => 'btn-outline-primary');
			} elseif ($c1 === 'บุคลากรในสำนักงาน') {
				$popup_url = "popup2.php?name=tkk1&file=readone&op=tkk1_edit&id={$rid}";
				$actions[] = array('label' => 'ดำเนินการต่อ', 'href' => $popup_js_for($popup_url), 'cls' => 'btn-outline-primary');
				$actions[] = array('label' => 'เสนอแฟ้มต่อ', 'href' => '?name=tkk1&file=sent&op=tkk1_edit&id=' . $rid, 'cls' => 'btn-outline-info');
			}
			$show_archive = ($cb !== '') || ($c3 !== '' && $c3 !== 'ขอพบ');
			if ($show_archive) {
				$actions[] = array('label' => 'จัดเก็บ', 'href' => '?name=tkk1&file=tabain&op=tkk1_edit&id=' . $rid, 'cls' => 'btn-outline-success');
			}

			$items[] = array(
				'row'         => $row,
				'id'          => $rid,
				'popup_href'  => $popup_js_for($popup_url),
				'author_name' => (string)($author_info['name'] ?? ''),
				'post_date'   => !empty($row['post_date']) ? ThaiTimeConvert($row['post_date'], '', '2') : '-',
				'passer_name' => (string)($passer_u['category_name'] ?? ''),
				'update_date' => !empty($row['update_date']) ? ThaiTimeConvert($row['update_date'], '', '2') : '-',
				'is_err_file' => $is_err_file,
				'actions'     => $actions,
			);
		}
		$db->closedb();
?>
<div class="container-fluid px-0 mo-tkk1-inbox">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">
				📂 แฟ้มบันทึกข้อความรอพิจารณา / ดำเนินการ
				<span class="badge rounded-pill text-bg-primary align-middle ms-1"><?= count($items) ?></span>
			</h4>
			<div class="text-muted small">อัปเดตอัตโนมัติทุก 20 วินาที</div>
		</div>
		<div class="d-flex flex-wrap gap-2">
			<a href="?name=tkk1&file=indexsent&op=tkk1_read&category=<?= $cur_uid ?>" class="btn btn-outline-secondary btn-sm">
				ทะเบียนที่เสนอแล้ว
			</a>
			<a href="?name=tkk1&file=add&op=tkk1_add" class="btn btn-outline-primary btn-sm">
				+ สร้างบันทึกข้อความ
			</a>
		</div>
	</div>

	<?php if (empty($items)): ?>
		<div class="card border-0 shadow-sm">
			<div class="card-body text-center text-muted py-5">
				ไม่มีแฟ้มบันทึกข้อความค้างดำเนินการในขณะนี้
			</div>
		</div>
	<?php else: ?>
		<!-- มุมมองเดสก์ท็อป (≥ 992px): ตารางสะอาด Bootstrap 5 -->
		<div class="card border-0 shadow-sm d-none d-lg-block">
			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0">
					<thead class="table-light border-bottom">
						<tr class="text-secondary small">
							<th class="text-center" style="width:68px;">ประเภท</th>
							<th>เรื่อง</th>
							<th class="text-center" style="width:175px;">เจ้าของเรื่อง</th>
							<th class="text-center" style="width:175px;">ผู้ผ่านแฟ้ม</th>
							<th class="text-center" style="width:140px;">สถานะ</th>
							<th class="text-center" style="width:145px;">การปฏิบัติ</th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($items as $it): $r = $it['row']; ?>
						<tr>
							<td class="text-center">
								<?php if (!empty($r['praphet'])): ?>
									<img src="myoffice/<?= htmlspecialchars((string)$r['praphet'], ENT_QUOTES, 'UTF-8') ?>.png" alt="" style="max-height:26px;">
								<?php endif; ?>
							</td>
							<td>
								<a href="<?= $it['popup_href'] ?>" class="text-decoration-none fw-medium text-dark">
									<?= $r['topic'] ?>
								</a>
								<?php if (!empty($r['postedit'])): ?>
									<a href="?name=tkk1&file=add&op=tkk1_edit&id=<?= $it['id'] ?>" class="ms-1">
										<img src="myoffice/<?= htmlspecialchars((string)$r['postedit'], ENT_QUOTES, 'UTF-8') ?>.jpg" alt="แก้ไข">
									</a>
								<?php endif; ?>
							</td>
							<td class="text-center small">
								<div class="fw-medium text-dark"><?= htmlspecialchars($it['author_name'], ENT_QUOTES, 'UTF-8') ?></div>
								<div class="text-muted"><?= $it['post_date'] ?></div>
							</td>
							<td class="text-center small">
								<div class="fw-medium text-dark"><?= $it['passer_name'] !== '' ? htmlspecialchars($it['passer_name'], ENT_QUOTES, 'UTF-8') : '-' ?></div>
								<div class="text-muted"><?= $it['update_date'] ?></div>
							</td>
							<td class="text-center">
								<div class="d-flex flex-column align-items-center gap-1">
									<?php if (!empty($r['comment1'])): ?>
										<span class="badge rounded-pill text-bg-info bg-opacity-10 text-info border border-info-subtle fw-normal"><?= htmlspecialchars((string)$r['comment1'], ENT_QUOTES, 'UTF-8') ?></span>
									<?php endif; ?>
									<?php if (!empty($r['comment3'])): ?>
										<span class="badge rounded-pill text-bg-success bg-opacity-10 text-success border border-success-subtle fw-normal"><?= htmlspecialchars((string)$r['comment3'], ENT_QUOTES, 'UTF-8') ?></span>
									<?php endif; ?>
									<?php if (!empty($r['comment_b'])): ?>
										<img src="myoffice/<?= htmlspecialchars((string)$r['comment_b'], ENT_QUOTES, 'UTF-8') ?>.png" alt="">
									<?php endif; ?>
									<?php if ($it['is_err_file']): ?>
										<span class="badge rounded-pill text-bg-warning text-dark fw-normal">แฟ้มผิดพลาด</span>
									<?php endif; ?>
								</div>
							</td>
							<td class="text-center">
								<div class="d-flex flex-column gap-1">
									<?php foreach ($it['actions'] as $act): ?>
										<?php if (!empty($act['img'])): ?>
											<a href="<?= $act['href'] ?>" title="<?= htmlspecialchars($act['label'], ENT_QUOTES, 'UTF-8') ?>">
												<img src="<?= $act['img'] ?>" alt="<?= htmlspecialchars($act['label'], ENT_QUOTES, 'UTF-8') ?>">
											</a>
										<?php else: ?>
											<a href="<?= $act['href'] ?>" class="btn <?= $act['cls'] ?> btn-sm py-1 px-2 fw-semibold"><?= htmlspecialchars($act['label'], ENT_QUOTES, 'UTF-8') ?></a>
										<?php endif; ?>
									<?php endforeach; ?>
								</div>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<!-- มุมมองมือถือ & แท็บเล็ต (< 992px): การ์ดอ่านง่าย + ปุ่มการปฏิบัติซ้าย-ขวากดสะดวก -->
		<div class="d-lg-none">
			<?php foreach ($items as $it): $r = $it['row']; $act_cnt = count($it['actions']); ?>
				<div class="card border-0 shadow-sm mb-3 rounded-3 mo-mobile-card">
					<div class="card-body p-3">
						<div class="d-flex align-items-center justify-content-between gap-2 mb-2">
							<div class="d-flex align-items-center gap-2 flex-wrap">
								<?php if (!empty($r['praphet'])): ?>
									<img src="myoffice/<?= htmlspecialchars((string)$r['praphet'], ENT_QUOTES, 'UTF-8') ?>.png" alt="" style="max-height:24px;">
								<?php endif; ?>
								<?php if (!empty($r['comment1'])): ?>
									<span class="badge rounded-pill text-bg-info bg-opacity-10 text-info border border-info-subtle fw-normal"><?= htmlspecialchars((string)$r['comment1'], ENT_QUOTES, 'UTF-8') ?></span>
								<?php endif; ?>
								<?php if (!empty($r['comment3'])): ?>
									<span class="badge rounded-pill text-bg-success bg-opacity-10 text-success border border-success-subtle fw-normal"><?= htmlspecialchars((string)$r['comment3'], ENT_QUOTES, 'UTF-8') ?></span>
								<?php endif; ?>
								<?php if ($it['is_err_file']): ?>
									<span class="badge rounded-pill text-bg-warning text-dark fw-normal">แฟ้มผิดพลาด</span>
								<?php endif; ?>
							</div>
							<?php if (!empty($r['comment_b'])): ?>
								<img src="myoffice/<?= htmlspecialchars((string)$r['comment_b'], ENT_QUOTES, 'UTF-8') ?>.png" alt="" style="max-height:22px;">
							<?php endif; ?>
						</div>

						<div class="mb-2">
							<a href="<?= $it['popup_href'] ?>" class="text-decoration-none fw-bold text-dark d-block" style="font-size:1.02rem;line-height:1.45;">
								<?= $r['topic'] ?>
							</a>
							<?php if (!empty($r['postedit'])): ?>
								<a href="?name=tkk1&file=add&op=tkk1_edit&id=<?= $it['id'] ?>" class="d-inline-block mt-1">
									<img src="myoffice/<?= htmlspecialchars((string)$r['postedit'], ENT_QUOTES, 'UTF-8') ?>.jpg" alt="แก้ไข">
								</a>
							<?php endif; ?>
						</div>

						<div class="row g-2 small text-muted border-top pt-2 mb-3">
							<div class="col-6">
								<div class="text-secondary" style="font-size:0.78rem;">เจ้าของเรื่อง</div>
								<div class="text-dark fw-medium text-truncate"><?= htmlspecialchars($it['author_name'], ENT_QUOTES, 'UTF-8') ?></div>
								<div style="font-size:0.78rem;"><?= $it['post_date'] ?></div>
							</div>
							<div class="col-6">
								<div class="text-secondary" style="font-size:0.78rem;">ผู้ผ่านแฟ้ม</div>
								<div class="text-dark fw-medium text-truncate"><?= $it['passer_name'] !== '' ? htmlspecialchars($it['passer_name'], ENT_QUOTES, 'UTF-8') : '-' ?></div>
								<div style="font-size:0.78rem;"><?= $it['update_date'] ?></div>
							</div>
						</div>

						<?php if ($act_cnt > 0): ?>
							<div class="row g-2 mo-mobile-actions">
								<?php foreach ($it['actions'] as $act): ?>
									<div class="<?= $act_cnt === 1 ? 'col-12' : 'col-6' ?>">
										<a href="<?= $act['href'] ?>" class="btn <?= $act['cls'] ?> w-100 py-2 fw-semibold d-flex align-items-center justify-content-center" style="min-height:44px;font-size:0.95rem;">
											<?= htmlspecialchars($act['label'], ENT_QUOTES, 'UTF-8') ?>
										</a>
									</div>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>
<meta http-equiv="refresh" content="20;url=?name=tkk1&op=tkk1_read&category=<?= $cur_uid ?>">
<?php
	} else {
		$ProcessOutput = $PermissionFalse;
		echo $ProcessOutput;
	}
}
else if(($_GET['op'] ?? '') == "tkk1_retract"){
	//////////////////////////////////////////// ดึงบันทึกกลับมาแก้ไข (ก่อน ผอ./รักษาการ ลงนาม)
	if(CheckLevelUser($_SESSION['user_user'],'tkk1_read')){
		if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !mo_csrf_ok($_POST['csrf_token'] ?? '')) {
			echo "<script language='javascript'>alert('คำขอไม่ถูกต้องหรือหมดอายุ กรุณาลองใหม่');history.back();</script>";
			exit();
		}
		$rt_id = intval($_GET['id'] ?? 0);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['cur_u'] = $db->select_query("SELECT id FROM ".TB_user." WHERE username='".mysql_real_escape_string($_SESSION['user_user'])."' LIMIT 1");
		$arr['cur_u'] = $db->fetch($res['cur_u']);
		$__cur_uid = ($arr['cur_u'] && !empty($arr['cur_u']['id'])) ? (string)$arr['cur_u']['id'] : '';
		$res['tkk1'] = $db->select_query("SELECT * FROM ".TB_TKK1." WHERE id='".$rt_id."' LIMIT 1");
		$arr['tkk1'] = $db->fetch($res['tkk1']);
		if (!$arr['tkk1'] || $__cur_uid === '' || (string)$arr['tkk1']['posted'] !== $__cur_uid) {
			$db->closedb();
			echo "<script language='javascript'>alert('ไม่สามารถดึงกลับรายการของผู้อื่นได้');history.back();</script>";
			exit();
		}
		if (mo_tkk1_is_od_signed($db, $rt_id, $arr['tkk1'])) {
			$db->closedb();
			echo "<script language='javascript'>alert('ไม่สามารถดึงกลับได้ เนื่องจากผู้อำนวยการสำนักงานเขตพื้นที่ หรือรักษาการผู้อำนวยการสำนักงานเขตพื้นที่ ได้สั่งการ/ลงนามแล้ว');history.back();</script>";
			exit();
		}
		$__retract_ok = $db->update_db(TB_TKK1,array(
			"category"=>$__cur_uid,
			"comment1"=>"รอเสนอแฟ้ม",
			"comment2"=>"",
			"comment3"=>"",
			"comment_b"=>"",
			"namecom"=>"",
			"update_date"=>"",
			"rabob"=>"",
			"edit"=>"15",
			"enable_comment"=>"1"
		)," id='".$rt_id."' ");
		if (!$__retract_ok) {
			$db->closedb();
			echo "<script language='javascript'>alert('ไม่สามารถดึงบันทึกกลับได้ กรุณาลองใหม่อีกครั้ง');history.back();</script>";
			exit();
		}
		// ซ่อนรายการผ่านบันทึก/ลงนามทั้งหมด (คงข้อมูลไว้ในฐานข้อมูล ไม่ลบ)
		if (mo_tkk1_cmt_has_hidden_col(true)) {
			@mysql_query("UPDATE `".TB_TKK1_COMMENT."` SET is_hidden=1 WHERE tkk1_id='".$rt_id."'");
		}
		$db->closedb();
		echo "<meta http-equiv=\"refresh\" content=\"0;url=?name=tkk1&op=tkk1_read&category=".$__cur_uid."\">";
		echo "<script language='javascript'>location.replace('?name=tkk1&op=tkk1_read&category=".$__cur_uid."');</script>";
	}else{
		echo $PermissionFalse;
	}
}
else if($_GET['op'] == "tkk1_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !mo_csrf_ok($_POST['csrf_token'] ?? '')) {
			echo "<script language='javascript'>alert('คำขอไม่ถูกต้องหรือหมดอายุ กรุณาลองใหม่');history.back();</script>";
			exit();
		}
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['cur_u'] = $db->select_query("SELECT id FROM ".TB_user." WHERE username='".mysql_real_escape_string($_SESSION['user_user'])."' ");
		$arr['cur_u'] = $db->fetch($res['cur_u']);
		$__cur_uid = ($arr['cur_u'] && !empty($arr['cur_u']['id'])) ? (string)$arr['cur_u']['id'] : '';
		$skipped_signed = 0;
		$skipped_owner = 0;
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$del_id = intval($value);
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['tkk1'] = $db->select_query("SELECT * FROM ".TB_TKK1." WHERE id='".$del_id."' ");
			$arr['tkk1'] = $db->fetch($res['tkk1']);
			if (!$arr['tkk1'] || empty($arr['tkk1']['id'])) {
				continue;
			}
			if ($__cur_uid === '' || (string)$arr['tkk1']['posted'] !== $__cur_uid) {
				$skipped_owner++;
				continue;
			}
			if (mo_tkk1_is_od_signed($db, $del_id, $arr['tkk1'])) {
				$skipped_signed++;
				continue;
			}
			$db->del(TB_TKK1," id='".$del_id."' "); 

			if (!empty($arr['tkk1']['post_date'])) @unlink(DATA_DIR."/tkk1text/".$arr['tkk1']['post_date'].".txt");
			if (!empty($arr['tkk1']['full_text'])) @unlink(DATA_DIR."/tkk1/".$arr['tkk1']['full_text']);
			if (!empty($arr['tkk1']['full_texts'])) @unlink(DATA_DIR."/tkk1/".$arr['tkk1']['full_texts']);
			if (!empty($arr['tkk1']['full_textu'])) @unlink(DATA_DIR."/tkk1/".$arr['tkk1']['full_textu']);
			if (!empty($arr['tkk1']['full_texto'])) @unlink(DATA_DIR."/tkk1/".$arr['tkk1']['full_texto']);
		}
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		if ($skipped_signed > 0) {
			$ProcessOutput .= "<FONT COLOR=\"#CC0000\"><B>บางรายการไม่สามารถลบได้ เนื่องจากผู้อำนวยการหรือรักษาการผู้อำนวยการได้ลงนามแล้ว</B></FONT><BR><BR>";
		} elseif ($skipped_owner > 0) {
			$ProcessOutput .= "<FONT COLOR=\"#CC0000\"><B>ไม่สามารถลบรายการของผู้อื่นได้</B></FONT><BR><BR>";
		} else {
			$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		}
		$ProcessOutput .= "<A HREF=\"index.php\"><B>กลับหน้าหลัก</B></A>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1;url=index.php\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk1_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !mo_csrf_ok($_POST['csrf_token'] ?? '')) {
			echo "<script language='javascript'>alert('คำขอไม่ถูกต้องหรือหมดอายุ กรุณาลองใหม่');history.back();</script>";
			exit();
		}
		$del_id = intval($_GET['id']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['cur_u'] = $db->select_query("SELECT id FROM ".TB_user." WHERE username='".mysql_real_escape_string($_SESSION['user_user'])."' ");
		$arr['cur_u'] = $db->fetch($res['cur_u']);
		$__cur_uid = ($arr['cur_u'] && !empty($arr['cur_u']['id'])) ? (string)$arr['cur_u']['id'] : '';
		$res['tkk1'] = $db->select_query("SELECT * FROM ".TB_TKK1." WHERE id='".$del_id."' ");
		$arr['tkk1'] = $db->fetch($res['tkk1']);
		if (!$arr['tkk1'] || empty($arr['tkk1']['id']) || $__cur_uid === '' || (string)$arr['tkk1']['posted'] !== $__cur_uid) {
			$db->closedb ();
			echo "<script language='javascript'>alert('ไม่สามารถลบรายการของผู้อื่นได้');history.back();</script>";
			exit();
		}
		if (mo_tkk1_is_od_signed($db, $del_id, $arr['tkk1'])) {
			$db->closedb ();
			echo "<script language='javascript'>alert('ไม่สามารถลบได้ เนื่องจากผู้อำนวยการสำนักงานเขตพื้นที่ หรือรักษาการผู้อำนวยการสำนักงานเขตพื้นที่ ได้สั่งการ/ลงนามแล้ว');history.back();</script>";
			exit();
		}
		$db->del(TB_TKK1," id='".$del_id."' "); 

		if (!empty($arr['tkk1']['post_date'])) @unlink(DATA_DIR."/tkk1text/".$arr['tkk1']['post_date'].".txt");
		if (!empty($arr['tkk1']['full_text'])) @unlink(DATA_DIR."/tkk1/".$arr['tkk1']['full_text']);
		if (!empty($arr['tkk1']['full_texts'])) @unlink(DATA_DIR."/tkk1/".$arr['tkk1']['full_texts']);
		if (!empty($arr['tkk1']['full_textu'])) @unlink(DATA_DIR."/tkk1/".$arr['tkk1']['full_textu']);
		if (!empty($arr['tkk1']['full_texto'])) @unlink(DATA_DIR."/tkk1/".$arr['tkk1']['full_texto']);
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"index.php\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"index.php\"><B>กลับหน้าหลัก</B></A>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1;url=index.php\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
?>