<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<div class="container-md px-0 my-3" style="max-width: 820px;">
<?php
$__edit_id = intval($_GET['id'] ?? 0);
$__ensure_travel_cols = function () use ($db) {
	$q1 = $db->select_query("SHOW COLUMNS FROM `" . TB_APPROVAL . "` LIKE 'depart_from'");
	if (!$q1 || !$db->fetch($q1)) {
		@mysql_query("ALTER TABLE `" . TB_APPROVAL . "` ADD COLUMN `depart_from` VARCHAR(255) NOT NULL DEFAULT ''");
	}
	$q2 = $db->select_query("SHOW COLUMNS FROM `" . TB_APPROVAL . "` LIKE 'distance_km'");
	if (!$q2 || !$db->fetch($q2)) {
		@mysql_query("ALTER TABLE `" . TB_APPROVAL . "` ADD COLUMN `distance_km` VARCHAR(50) NOT NULL DEFAULT ''");
	}
};

if (($_GET['op'] ?? '') === "approval_edit" && ($_GET['action'] ?? '') === "edit") {
	//////////////////////////////////////////// กรณีแก้ไข Database Edit
	if (CheckLevelUser($_SESSION['user_user'], $_GET['op'])) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$__ensure_travel_cols();
		$res['user'] = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='" . mysql_real_escape_string($_SESSION['user_user']) . "' ");
		$arr['user'] = $db->fetch($res['user']);
		$res['approval'] = $db->select_query("SELECT * FROM " . TB_APPROVAL . " WHERE id='" . $__edit_id . "' ");
		$arr['approval'] = $db->fetch($res['approval']);
		$db->closedb();

		$rachakan = trim((string)($_POST['RACHAKAN'] ?? ''));
		$na       = trim((string)($_POST['NA'] ?? ''));
		$date     = trim((string)($_POST['DATE'] ?? ''));
		$date1    = trim((string)($_POST['DATE1'] ?? ''));
		$day3     = trim((string)($_POST['DAY3'] ?? ''));
		if ($rachakan === '' || $na === '' || $day3 === '') {
			echo "<script language='javascript'>alert('กรุณากรอกข้อมูลต่าง ๆ ให้ครบถ้วน');javascript:history.back();</script>";
			exit();
		}
		mo_require_valid_date_range($date, $date1, $day3);

		$pahanaRaw = trim((string)($_POST['PAHANA'] ?? ''));
		$pahana    = ($pahanaRaw === '__OTHER__') ? '' : $pahanaRaw;
		$ao        = ($pahanaRaw === '__OTHER__') ? trim((string)($_POST['AO'] ?? '')) : '';
		$money  = trim((string)($_POST['MONEY'] ?? 'ไม่ขอเบิก'));
		$isPrivateVehicle = ($pahana === 'รถยนต์ส่วนบุคคล หมายเลขทะเบียน');
		$tabain = ($isPrivateVehicle || $pahana === 'รถยนต์ส่วนกลาง หมายเลขทะเบียน') ? trim((string)($_POST['TABAIN'] ?? '')) : '';
		if ($tabain !== '' && function_exists('thainumDigit')) {
			$tabain = thainumDigit($tabain);
		}

		$pramanRaw  = ($money === 'ขอเบิก') ? trim((string)($_POST['PRAMAN'] ?? '')) : '';
		$praman     = ($pramanRaw === '__OTHER__') ? '' : $pramanRaw;
		$ao2        = ($money === 'ขอเบิก' && $pramanRaw === '__OTHER__') ? trim((string)($_POST['AO2'] ?? '')) : '';
		$departFrom = ($money === 'ขอเบิก') ? trim((string)($_POST['DEPART_FROM'] ?? '')) : '';
		$distanceKm = ($money === 'ขอเบิก') ? trim((string)($_POST['DISTANCE_KM'] ?? '')) : '';

		$topic = ($money === 'ขอเบิก' && $isPrivateVehicle && (float)$distanceKm > 0)
			? 'ขออนุมัติไปราชการและขอเบิกค่าชดเชยพาหนะส่วนตัว'
			: 'ขออนุมัติไปราชการ';

		$personIds = array();
		foreach ((array)($_POST['PERSON'] ?? array()) as $pid) {
			$iv = intval($pid);
			if ($iv > 0) $personIds[$iv] = $iv;
		}
		$personCsv = !empty($personIds) ? (',' . implode(',', array_values($personIds)) . ',') : ',,';

		$new1_upload = (string)($arr['approval']['full_text'] ?? '');
		$new2_upload = (string)($arr['approval']['full_texts'] ?? '');
		$allowedMimes = array(
			'application/pdf' => '.pdf',
			'application/msword' => '.doc',
			'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => '.docx',
			'application/vnd.ms-excel' => '.xls',
			'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => '.xlsx',
			'application/x-zip-compressed' => '.zip',
			'application/octet-stream' => '.rar',
		);

		if (!empty($_FILES['files1']['tmp_name'])) {
			$upload_file = (string)($_FILES['files1']['type'] ?? '');
			if (!isset($allowedMimes[$upload_file])) {
				echo "<script language='javascript'>alert('กรุณาใช้ไฟล์ .pdf .doc .xls .zip ');javascript:history.back();</script>";
				exit();
			}
			require 'includes/gen_file_name.php';
			$new1_upload = $gen_file_name . $upload_name . $allowedMimes[$upload_file];
			copy($_FILES['files1']['tmp_name'], DATA_DIR . "/approval/$new1_upload");
		}
		if (!empty($_FILES['files2']['tmp_name'])) {
			$upload_file = (string)($_FILES['files2']['type'] ?? '');
			if (!isset($allowedMimes[$upload_file])) {
				echo "<script language='javascript'>alert('กรุณาใช้ไฟล์ .pdf .doc .xls .zip ');javascript:history.back();</script>";
				exit();
			}
			require 'includes/gen_file_name.php';
			$new2_upload = $gen_file_name . $upload_name . $allowedMimes[$upload_file];
			copy($_FILES['files2']['tmp_name'], DATA_DIR . "/approval/$new2_upload");
		}

		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$db->update_db(TB_APPROVAL, array(
			"category"       => (string)($_POST['CATEGORY'] ?? $arr['user']['id']),
			"topic"          => $topic,
			"person"         => $personCsv,
			"rachakan"       => $rachakan,
			"na"             => $na,
			"date"           => $date,
			"date1"          => $date1,
			"day3"           => $day3,
			"pahana"         => $pahana,
			"money"          => $money,
			"praman"         => $praman,
			"tabain"         => $tabain,
			"ao"             => $ao,
			"ao2"            => $ao2,
			"depart_from"    => $departFrom,
			"distance_km"    => $distanceKm,
			"comment"        => "รอเสนอแฟ้ม",
			"edit"           => "15",
			"namecom"        => "",
			"enable_comment" => "1",
			"post_date"      => "" . TIMESTAMP . "",
			"full_text"      => $new1_upload,
			"full_texts"     => $new2_upload,
		), " id=" . $__edit_id . " ");
		$db->closedb();

		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการแก้ไข เรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=approval&op=approval_read&category=" . intval($arr['user']['id']) . "\"><B>กลับหน้าหลักเอกสาร</B></A>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=approval&op=approval_read&category=" . intval($arr['user']['id']) . "\">";
		$ProcessOutput .= "</CENTER><BR><BR>";
	} else {
		$ProcessOutput = $PermissionFalse;
	}
	echo $ProcessOutput;
} elseif (($_GET['op'] ?? '') === "approval_edit") {
	//////////////////////////////////////////// กรณีแก้ไข Form
	if (CheckLevelUser($_SESSION['user_user'], $_GET['op'])) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$__ensure_travel_cols();
		$res['approval'] = $db->select_query("SELECT * FROM " . TB_APPROVAL . " WHERE id='" . $__edit_id . "' ");
		$appRow = $db->fetch($res['approval']);
		$res['user'] = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='" . mysql_real_escape_string($_SESSION['user_user']) . "' ");
		$userRow = $db->fetch($res['user']);

		$groups = array();
		$res['category'] = $db->select_query("SELECT id, category_name FROM " . TB_WORKING_CAT . " WHERE status='1' OR status='2' ORDER BY id");
		while ($gRow = $db->fetch($res['category'])) {
			$members = array();
			$res['u'] = $db->select_query("SELECT id, category_name FROM " . TB_user . " WHERE working='" . intval($gRow['id']) . "' AND status='1' ORDER BY id");
			while ($mRow = $db->fetch($res['u'])) {
				$members[] = $mRow;
			}
			$gRow['members'] = $members;
			$groups[] = $gRow;
		}
		$db->closedb();

		$esc = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };
		$selPersons = array();
		foreach (explode(',', (string)($appRow['person'] ?? '')) as $pid) {
			$iv = intval($pid);
			if ($iv > 0) $selPersons[$iv] = true;
		}
		$selCompCount = count($selPersons);
		$selPahana = (string)($appRow['pahana'] ?? '');
		$selMoney  = ((string)($appRow['money'] ?? '') === 'ขอเบิก') ? 'ขอเบิก' : 'ไม่ขอเบิก';
		$selPraman = (string)($appRow['praman'] ?? '');
		$ao2Val    = (string)($appRow['ao2'] ?? '');
		$showAo2   = ($selPraman === '__OTHER__' || ($selPraman === '' && trim($ao2Val) !== ''));
		$showPrivBox = in_array($selPahana, array('รถยนต์ส่วนบุคคล หมายเลขทะเบียน', 'รถยนต์ส่วนกลาง หมายเลขทะเบียน'), true);
		$aoVal       = (string)($appRow['ao'] ?? '');
		$showAoBox   = ($selPahana === '__OTHER__' || ($selPahana === '' && trim($aoVal) !== ''));
		?>

	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">✏️ แก้ไขบันทึกการขออนุญาตไปราชการ</h4>
			<div class="text-muted small">ผู้ขออนุญาต: <?= $esc($userRow['category_name'] ?? ''); ?></div>
		</div>
		<a href="?name=approval&amp;op=approval_read&amp;category=<?= intval($userRow['id'] ?? 0); ?>" class="btn btn-outline-secondary btn-sm">&larr; กลับทะเบียน</a>
	</div>

	<div class="card border-0 shadow-sm">
		<div class="card-body p-3 p-md-4">
			<form id="mo-app-edit-form" name="myform" method="post" action="?name=approval&amp;file=editarea&amp;op=approval_edit&amp;action=edit&amp;id=<?= $__edit_id; ?>" enctype="multipart/form-data" class="row g-3">
				<input type="hidden" name="STATUS" value="<?= $esc($userRow['status'] ?? ''); ?>">
				<input type="hidden" name="CATEGORY" value="<?= intval($userRow['id'] ?? 0); ?>">
				<input type="hidden" name="TOPIC" value="<?= $esc($appRow['topic'] ?? 'ขออนุมัติไปราชการ'); ?>">

				<!-- ผู้ร่วมเดินทาง -->
				<div class="col-12">
					<div class="border rounded p-3 bg-light-subtle">
						<div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
							<label class="form-check-label fw-semibold small text-dark d-inline-flex align-items-center gap-2" style="cursor:pointer;">
								<input type="checkbox" id="mo-app-has-companion" class="form-check-input m-0"<?= $selCompCount > 0 ? ' checked' : ''; ?> onchange="document.getElementById('mo-app-companions').classList.toggle('d-none', !this.checked);">
								<span>👥 ข้าพเจ้าพร้อมด้วย (เลือกบุคลากรที่ไปราชการด้วย)</span>
								<span id="mo-app-comp-count" class="badge rounded-pill text-bg-primary"><?= $selCompCount; ?> คน</span>
							</label>
						</div>

						<div id="mo-app-companions" class="<?= $selCompCount > 0 ? '' : 'd-none '; ?>mt-3">
							<input type="text" class="form-control form-control-sm mb-2" placeholder="🔍 พิมพ์ค้นหาชื่อบุคลากรหรือกลุ่มงาน..." oninput="moAppFilter(this.value)">
							<div class="border rounded p-2 bg-white" style="max-height:280px;overflow-y:auto;">
								<?php foreach ($groups as $g): ?>
									<div class="mo-app-grp mb-2 border rounded">
										<div class="d-flex align-items-center justify-content-between px-2 py-1 bg-light border-bottom">
											<span class="small fw-bold text-primary"><?= $esc($g['category_name']); ?></span>
											<label class="small text-secondary mb-0" style="cursor:pointer;">
												<input type="checkbox" class="form-check-input me-1" onchange="moAppGrp(<?= intval($g['id']); ?>, this.checked)">เลือกทั้งกลุ่ม
											</label>
										</div>
										<div class="p-2 row row-cols-1 row-cols-sm-2 g-1">
											<?php foreach ($g['members'] as $m): ?>
											<div class="col mo-app-item" data-search="<?= $esc(mb_strtolower($m['category_name'] . ' ' . $g['category_name'], 'UTF-8')); ?>">
												<label class="d-flex align-items-center gap-2 small mb-0 p-1" style="cursor:pointer;">
													<input type="checkbox" name="PERSON[]" value="<?= intval($m['id']); ?>" class="form-check-input m-0 mo-app-cb mo-app-g-<?= intval($g['id']); ?>"<?= !empty($selPersons[intval($m['id'])]) ? ' checked' : ''; ?> onchange="moAppCount()">
													<span><?= $esc($m['category_name']); ?></span>
												</label>
											</div>
											<?php endforeach; ?>
										</div>
									</div>
								<?php endforeach; ?>
							</div>
						</div>
					</div>
				</div>

				<!-- รายละเอียดการไปราชการ -->
				<div class="col-12">
					<label for="mo-app-rachakan" class="form-label fw-semibold small mb-1">ขออนุญาตไปราชการเพื่อ <span class="text-danger">*</span></label>
					<input type="text" id="mo-app-rachakan" name="RACHAKAN" class="form-control" value="<?= $esc($appRow['rachakan'] ?? ''); ?>" required>
				</div>

				<div class="col-12">
					<label for="mo-app-na" class="form-label fw-semibold small mb-1">ณ (สถานที่) <span class="text-danger">*</span></label>
					<input type="text" id="mo-app-na" name="NA" class="form-control" value="<?= $esc($appRow['na'] ?? ''); ?>" required>
				</div>

				<div class="col-12 col-sm-4">
					<label for="mo-app-d1" class="form-label fw-semibold small mb-1">ตั้งแต่วันที่ <span class="text-danger">*</span></label>
					<input type="date" id="mo-app-d1" name="DATE" class="form-control" value="<?= $esc($appRow['date'] ?? ''); ?>" onchange="moAppCalcDays()" required>
				</div>

				<div class="col-12 col-sm-4">
					<label for="mo-app-d2" class="form-label fw-semibold small mb-1">ถึงวันที่ <span class="text-danger">*</span></label>
					<input type="date" id="mo-app-d2" name="DATE1" class="form-control" value="<?= $esc($appRow['date1'] ?? ''); ?>" onchange="moAppCalcDays()" required>
				</div>

				<div class="col-12 col-sm-4">
					<label for="mo-app-days" class="form-label fw-semibold small mb-1">มีกำหนด (วัน) <span class="text-danger">*</span></label>
					<div class="input-group">
						<input type="number" step="0.5" id="mo-app-days" name="DAY3" class="form-control" value="<?= $esc($appRow['day3'] ?? '1'); ?>" required>
						<span class="input-group-text">วัน</span>
					</div>
				</div>

				<!-- ยานพาหนะ -->
				<div class="col-12">
					<label class="form-label fw-semibold small mb-2">ยานพาหนะในการเดินทาง <span class="text-danger">*</span></label>
					<div class="row row-cols-1 row-cols-sm-2 g-2 mb-2">
						<?php
						$vehicles = array(
							'รถยนต์ส่วนกลาง หมายเลขทะเบียน'  => 'รถยนต์ส่วนกลาง',
							'รถยนต์ส่วนบุคคล หมายเลขทะเบียน' => 'รถยนต์ส่วนบุคคล',
							'เครื่องบิน'                     => 'เครื่องบิน',
							'เรือ'                           => 'เรือ',
							'รถไฟ'                           => 'รถไฟ',
							'รถยนต์โดยสารประจำทาง'           => 'รถยนต์โดยสารประจำทาง',
							'__OTHER__'                      => 'พาหนะอื่น ๆ (ระบุเพิ่มเติม)',
						);
						foreach ($vehicles as $val => $lbl):
							$isVehChk = ($selPahana === $val) || ($val === '__OTHER__' && $showAoBox);
						?>
						<div class="col">
							<label class="d-flex align-items-center gap-2 border rounded p-2 bg-white small mb-0" style="cursor:pointer;">
								<input type="radio" name="PAHANA" value="<?= $esc($val); ?>" class="form-check-input m-0 mo-app-pahana-radio"<?= $isVehChk ? ' checked' : ''; ?> onchange="moAppToggleVehicle()">
								<span><?= $esc($lbl); ?></span>
							</label>
						</div>
						<?php endforeach; ?>
					</div>

					<div class="row g-2">
						<div class="col-12 col-sm-5<?= $showPrivBox ? '' : ' d-none'; ?>" id="mo-app-private-tabain-wrap">
							<label for="mo-app-tabain" class="form-label small text-muted mb-1">หมายเลขทะเบียนรถ</label>
							<input type="text" id="mo-app-tabain" name="TABAIN" class="form-control form-control-sm" placeholder="เช่น กข ๑๒๓๔ กาญจนบุรี" value="<?= $esc(function_exists('thainumDigit') ? thainumDigit((string)($appRow['tabain'] ?? '')) : (string)($appRow['tabain'] ?? '')); ?>" oninput="moAppUpdateTabainPreview()" onblur="moAppFormatTabainThai(this)">
							<div id="mo-app-tabain-preview" class="form-text text-primary small mt-1 d-none"></div>
						</div>
						<div class="col-12 col-sm-7<?= $showAoBox ? '' : ' d-none'; ?>" id="mo-app-ao-wrap">
							<label for="mo-app-ao" class="form-label small text-muted mb-1">ระบุพาหนะอื่น ๆ <span class="text-danger">*</span></label>
							<input type="text" id="mo-app-ao" name="AO" class="form-control form-control-sm" placeholder="ระบุพาหนะที่ใช้เดินทาง..." value="<?= $esc($aoVal); ?>">
						</div>
					</div>
				</div>

				<!-- ความประสงค์ค่าใช้จ่าย -->
				<div class="col-12">
					<label class="form-label fw-semibold small mb-2">ความประสงค์ในการเบิกค่าใช้จ่าย <span class="text-danger">*</span></label>
					<div class="row g-2 mb-2">
						<div class="col-12 col-sm-6">
							<label class="d-flex align-items-center gap-2 border rounded p-2 bg-white small mb-0" style="cursor:pointer;">
								<input type="radio" name="MONEY" value="ไม่ขอเบิก" class="form-check-input m-0"<?= $selMoney !== 'ขอเบิก' ? ' checked' : ''; ?> onchange="moAppToggleBudget()">
								<span class="fw-semibold">ไม่ขอเบิก ค่าใช้จ่ายในการเดินทาง</span>
							</label>
						</div>
						<div class="col-12 col-sm-6">
							<label class="d-flex align-items-center gap-2 border rounded p-2 bg-white small mb-0" style="cursor:pointer;">
								<input type="radio" name="MONEY" value="ขอเบิก" class="form-check-input m-0"<?= $selMoney === 'ขอเบิก' ? ' checked' : ''; ?> onchange="moAppToggleBudget()">
								<span class="fw-semibold">ขอเบิก ค่าใช้จ่ายในการเดินทาง</span>
							</label>
						</div>
					</div>

					<div id="mo-app-budget-box" class="border rounded p-3 bg-light-subtle<?= $selMoney === 'ขอเบิก' ? '' : ' d-none'; ?>">
						<div class="small fw-semibold text-secondary mb-2">แหล่งงบประมาณที่ขอเบิก:</div>
						<div class="row row-cols-1 row-cols-sm-2 row-cols-md-4 g-2">
							<?php
							$budgets = array(
								'จากงบประมาณสำนักงาน' => 'งบประมาณสำนักงาน',
								'จากงบประมาณโครงการ'  => 'งบประมาณโครงการ',
								'จากหน่วยงานผู้จัด'    => 'หน่วยงานผู้จัด',
								'__OTHER__'            => 'อื่น ๆ',
							);
							foreach ($budgets as $bval => $blbl):
								$isChk = ($selPraman === $bval) || ($bval === '__OTHER__' && $showAo2);
							?>
							<div class="col">
								<label class="d-flex align-items-center gap-2 small mb-0" style="cursor:pointer;">
									<input type="radio" name="PRAMAN" value="<?= $esc($bval); ?>" class="form-check-input m-0"<?= $isChk ? ' checked' : ''; ?> onchange="moAppToggleBudgetOther()">
									<span><?= $esc($blbl); ?></span>
								</label>
							</div>
							<?php endforeach; ?>
						</div>
						<div id="mo-app-ao2-wrap" class="mt-2<?= $showAo2 ? '' : ' d-none'; ?>">
							<input type="text" id="mo-app-ao2" name="AO2" class="form-control form-control-sm" placeholder="ระบุแหล่งงบประมาณอื่น ๆ..." value="<?= $esc($ao2Val); ?>">
						</div>
					</div>

					<div id="mo-app-travel-extra-box" class="border rounded p-3 bg-light-subtle mt-2<?= $selMoney === 'ขอเบิก' ? '' : ' d-none'; ?>">
						<div class="small fw-semibold text-secondary mb-2">กรณี ขอเบิกค่าชดเชยพาหนะส่วนตัว:</div>
						<div class="row g-2">
							<div class="col-12 col-sm-7">
								<label for="mo-app-depart-from" class="form-label fw-semibold small mb-1">โดยออกเดินทางจาก</label>
								<input type="text" id="mo-app-depart-from" name="DEPART_FROM" class="form-control form-control-sm" placeholder="เช่น สำนักงาน / บ้านพัก / โรงเรียน..." value="<?= $esc($appRow['depart_from'] ?? ''); ?>">
							</div>
							<div class="col-12 col-sm-5">
								<label for="mo-app-distance-km" class="form-label fw-semibold small mb-1">เป็นระยะทางไปกลับ รวม</label>
								<div class="input-group input-group-sm">
									<input type="number" step="0.1" min="0" id="mo-app-distance-km" name="DISTANCE_KM" class="form-control" placeholder="0" value="<?= $esc($appRow['distance_km'] ?? ''); ?>">
									<span class="input-group-text">กิโลเมตร</span>
								</div>
							</div>
						</div>
					</div>
				</div>

				<!-- ไฟล์แนบ -->
				<div class="col-12">
					<div class="fw-semibold small text-secondary mb-2">📎 แนบเอกสารประกอบ (ถ้ามี · PDF, Word, Excel, ZIP, รูปภาพ)</div>
					<div class="row g-2">
						<div class="col-12 col-sm-6">
							<label for="mo-app-f1" class="form-label small text-muted mb-1">
								ไฟล์แนบ 1
								<?php if (!empty($appRow['full_text'])): ?>
									(<a href="data/approval/<?= $esc($appRow['full_text']); ?>" target="_blank" rel="noopener">ดูไฟล์เดิม</a>)
								<?php endif; ?>
							</label>
							<input type="file" id="mo-app-f1" name="files1" class="form-control form-control-sm">
						</div>
						<div class="col-12 col-sm-6">
							<label for="mo-app-f2" class="form-label small text-muted mb-1">
								ไฟล์แนบ 2
								<?php if (!empty($appRow['full_texts'])): ?>
									(<a href="data/approval/<?= $esc($appRow['full_texts']); ?>" target="_blank" rel="noopener">ดูไฟล์เดิม</a>)
								<?php endif; ?>
							</label>
							<input type="file" id="mo-app-f2" name="files2" class="form-control form-control-sm">
						</div>
					</div>
				</div>

				<div class="col-12 pt-2 d-grid d-sm-flex justify-content-sm-end gap-2">
					<button type="reset" class="btn btn-outline-secondary">ล้างข้อมูล</button>
					<button type="submit" class="btn btn-primary fw-semibold px-4">💾 บันทึกการแก้ไข</button>
				</div>
			</form>
		</div>
	</div>
<script>
function moAppToThaiDigits(s) {
	var map = {'0':'๐','1':'๑','2':'๒','3':'๓','4':'๔','5':'๕','6':'๖','7':'๗','8':'๘','9':'๙'};
	return String(s == null ? '' : s).replace(/[0-9]/g, function(d) { return map[d] || d; });
}
function moAppUpdateTabainPreview() {
	var inp = document.getElementById('mo-app-tabain');
	var note = document.getElementById('mo-app-tabain-preview');
	if (!inp || !note) return;
	var raw = String(inp.value || '');
	var thai = moAppToThaiDigits(raw).trim();
	if (/[0-9]/.test(raw) && thai !== '') {
		note.textContent = 'แสดงเป็นเลขไทย: ' + thai;
		note.classList.remove('d-none');
	} else {
		note.textContent = '';
		note.classList.add('d-none');
	}
}
function moAppFormatTabainThai(inp) {
	if (!inp) return;
	var conv = moAppToThaiDigits(inp.value || '');
	if (conv !== inp.value) {
		inp.value = conv;
	}
	moAppUpdateTabainPreview();
}
function moAppToggleVehicle() {
	var r = document.querySelector('input[name="PAHANA"]:checked');
	var val = r ? r.value : '';
	var showTabain = (val === 'รถยนต์ส่วนกลาง หมายเลขทะเบียน' || val === 'รถยนต์ส่วนบุคคล หมายเลขทะเบียน');
	var isOther = (val === '__OTHER__');
	var privWrap = document.getElementById('mo-app-private-tabain-wrap');
	var aoWrap = document.getElementById('mo-app-ao-wrap');
	var aoInp = document.getElementById('mo-app-ao');
	if (privWrap) privWrap.classList.toggle('d-none', !showTabain);
	if (aoWrap) aoWrap.classList.toggle('d-none', !isOther);
	if (isOther && aoInp) aoInp.focus();
}
function moAppToggleBudget() {
	var checked = document.querySelector('input[name="MONEY"]:checked');
	var isClaim = !!(checked && checked.value === 'ขอเบิก');
	var box = document.getElementById('mo-app-budget-box');
	var travelBox = document.getElementById('mo-app-travel-extra-box');
	if (box) box.classList.toggle('d-none', !isClaim);
	if (travelBox) travelBox.classList.toggle('d-none', !isClaim);
	moAppToggleBudgetOther();
}
function moAppToggleBudgetOther() {
	var checked = document.querySelector('input[name="PRAMAN"]:checked');
	var isOther = !!(checked && checked.value === '__OTHER__');
	var wrap = document.getElementById('mo-app-ao2-wrap');
	var inp = document.getElementById('mo-app-ao2');
	if (wrap) wrap.classList.toggle('d-none', !isOther);
	if (isOther && inp) inp.focus();
}
function moAppCalcDays() {
	var el1 = document.getElementById('mo-app-d1');
	var el2 = document.getElementById('mo-app-d2');
	var daysEl = document.getElementById('mo-app-days');
	if (!el1 || !el2 || !daysEl || !el1.value || !el2.value) return;
	var t1 = new Date(el1.value + 'T00:00:00');
	var t2 = new Date(el2.value + 'T00:00:00');
	if (isNaN(t1.getTime()) || isNaN(t2.getTime())) return;
	if (t2 < t1) { el2.value = el1.value; t2 = t1; }
	var diff = Math.round((t2 - t1) / 86400000) + 1;
	daysEl.value = diff > 0 ? diff : 1;
}
function moAppCount() {
	var n = document.querySelectorAll('.mo-app-cb:checked').length;
	var el = document.getElementById('mo-app-comp-count');
	if (el) el.textContent = n + ' คน';
}
function moAppGrp(gid, checked) {
	document.querySelectorAll('.mo-app-g-' + gid).forEach(function(cb) { cb.checked = checked; });
	moAppCount();
}
function moAppFilter(q) {
	q = (q || '').trim().toLowerCase();
	document.querySelectorAll('.mo-app-grp').forEach(function(grp) {
		var shown = 0;
		grp.querySelectorAll('.mo-app-item').forEach(function(item) {
			var ok = !q || (item.getAttribute('data-search') || '').indexOf(q) !== -1;
			item.style.display = ok ? '' : 'none';
			if (ok) shown++;
		});
		grp.style.display = shown > 0 ? '' : 'none';
	});
}
(function() {
	var form = document.getElementById('mo-app-edit-form');
	if (form) {
		form.addEventListener('submit', function() {
			var inp = document.getElementById('mo-app-tabain');
			if (inp) moAppFormatTabainThai(inp);
		});
	}
	moAppUpdateTabainPreview();
})();
</script>
<?php
	} else {
		$ProcessOutput = $PermissionFalse;
	}
	echo $ProcessOutput;
}

else if($_GET['op'] == "approval_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevel($_SESSION['user_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['approval'] = $db->select_query("SELECT * FROM ".TB_APPROVAL." WHERE id='".$value."' ");
			$arr['approval'] = $db->fetch($res['approval']);
			$db->del(TB_APPROVAL," id='".$value."' "); 

			@unlink("approvaldata/".$arr['approval']['post_date'].".txt");
			@unlink("approvalicon/".$arr['approval']['post_date'].".jpg");
			@unlink("approval/".$arr['approval']['full_text']);
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=approval&file=mytabain&op=approval_read\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=approval&file=mytabain&op=approval_read\"><B>กลับหน้า จัดการ</B></A>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1;url=?name=approval&file=mytabain&op=approval_read\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "approval_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLevel($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$db->del(TB_APPROVAL," id='".$_GET[id]."' ");
			$res['approval'] = $db->select_query("SELECT * FROM ".TB_APPROVAL." WHERE id='".$_GET['id']."' ");
			$arr['approval'] = $db->fetch($res['approval']);
			$db->del(TB_APPROVAL," id='".$_GET['id']."' "); 

			@unlink("approvaldata/".$arr['approval']['post_date'].".txt");
			@unlink("approvalicon/".$arr['approval']['post_date'].".jpg");
			@unlink("approval/".$arr['approval']['full_text']);
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=approval&file=mytabain&op=approval_read\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=approval&file=mytabain&op=approval_read\"><B>กลับหน้า จัดการ</B></A>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1;url=?name=approval&file=mytabain&op=approval_read\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
?>
</div>