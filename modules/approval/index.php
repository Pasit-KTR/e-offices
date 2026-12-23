<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

// Initialize variables to prevent E_NOTICE warnings
$ProcessOutput = "";
$op = isset($_GET['op']) ? $_GET['op'] : "";
?>
<link href="style_web.css" rel="stylesheet" type="text/css">
<TABLE align=center cellSpacing=0 cellPadding=0 width=100% height="500" border=0>
	<TBODY>
		<TR>
			<TD valign="top">
<?php
if ($op == "approval_read") {
	if (CheckLevelUser($_SESSION['user_user'], $op)) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$safe_user = mysql_real_escape_string($_SESSION['user_user']);
		$res['user'] = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='" . $safe_user . "' ");
		$arr['user'] = $db->fetch($res['user']);

		$SQLwhere = "";
		$SQLwhere2 = "";
		if (!empty($_GET['category'])) {
			$safe_category = mysql_real_escape_string($_GET['category']);
			$is_rad_officer = ((string)($arr['user']['rad'] ?? '') === '11') && ((string)$_GET['category'] === (string)($arr['user']['id'] ?? ''));
			if ($is_rad_officer) {
				$SQLwhere = " (category='" . $safe_category . "' OR category='RAD_POOL') ";
				$SQLwhere2 = " WHERE (category='" . $safe_category . "' OR category='RAD_POOL') ";
			} else {
				$SQLwhere = " category='" . $safe_category . "' ";
				$SQLwhere2 = " WHERE category='" . $safe_category . "' ";
			}
		}

		$limit = 10;
		$SUMPAGE1 = $db->num_rows(TB_APPROVAL, "id", $SQLwhere);
		$page1 = isset($_GET['page1']) ? (int)$_GET['page1'] : 0;
		if (empty($page1)) $page1 = isset($_GET['page']) ? (int)$_GET['page'] : 1;
		if (empty($page1)) $page1 = 1;
		$totalpage1 = max(1, (int)ceil($SUMPAGE1 / $limit));
		$goto = ($page1 - 1) * $limit;

		$res['approval'] = $db->select_query("SELECT * FROM " . TB_APPROVAL . " $SQLwhere2 ORDER BY id DESC LIMIT $goto, $limit ");
		$rows = array();
		while ($r = $db->fetch($res['approval'])) {
			$rows[] = $r;
		}
		$db->closedb();
?>
<style>
.mo-app-card {
	border: 1px solid #e2e8f0;
	border-radius: 14px;
	box-shadow: 0 4px 18px rgba(15, 23, 42, 0.05);
	overflow: hidden;
	background: #fff;
}
.mo-app-table thead th {
	background: #f8fafc;
	color: #334155;
	font-weight: 600;
	font-size: 0.86rem;
	border-bottom: 1px solid #e2e8f0;
	white-space: nowrap;
}
.mo-app-table tbody td {
	vertical-align: middle;
	font-size: 0.92rem;
}
</style>

<div class="container-fluid py-3 px-2 px-md-3">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">✈️ ทะเบียนขออนุญาตไปราชการ</h4>
			<div class="text-muted small">รายการเอกสารรอเสนอแฟ้ม รอพิจารณา และดำเนินการต่อ</div>
		</div>
		<div class="d-flex align-items-center gap-2">
			<span class="badge rounded-pill text-bg-primary px-3 py-2">ทั้งหมด <?= number_format((int)$SUMPAGE1) ?> รายการ</span>
			<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
		</div>
	</div>

	<div class="mo-app-card">
		<?php if (empty($rows)): ?>
			<div class="text-center text-muted py-5">
				<div class="mb-2" style="font-size:2rem;">📭</div>
				<div class="fw-semibold">ไม่มีรายการขออนุญาตไปราชการค้างดำเนินการ</div>
			</div>
		<?php else: ?>
			<div class="table-responsive">
				<table class="table table-hover mo-app-table mb-0">
					<thead>
						<tr>
							<th style="min-width:240px;">เรื่อง</th>
							<th class="text-center" style="min-width:160px;">เจ้าของเรื่อง</th>
							<th class="text-center" style="min-width:150px;">ผู้ผ่านแฟ้ม</th>
							<th class="text-center" style="min-width:130px;">สถานะ</th>
							<th class="text-center" style="min-width:180px;">การปฏิบัติ</th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($rows as $row):
						$rid = intval($row['id']);
						$req_info = mo_approval_requester_info($row, null);
						$comm = trim((string)($row['comment'] ?? ''));
						$st_val = (string)($row['status'] ?? '');
						$ed_val = (string)($row['edit'] ?? '');

						// สถานะสำหรับแสดงผล
						$status_text = $comm;
						if ($comm === '') {
							if (($arr['user']['rad'] ?? '') == 10) $status_text = 'เจ้าหน้าที่';
							elseif (($arr['user']['odgroup'] ?? '') == 4) $status_text = 'ผู้อำนวยการกลุ่ม';
							elseif (($arr['user']['work'] ?? '') == 3) $status_text = 'รองผู้อำนวยการ';
							elseif (($arr['user']['work'] ?? '') == 2) $status_text = 'ผ.อ.เขต';
							elseif (($arr['user']['odpr'] ?? '') == 'D2') $status_text = 'รักษาการ';
						}
						$badge_cls = 'text-bg-secondary';
						if ($comm === 'อนุมัติ') $badge_cls = 'text-bg-success';
						elseif ($comm === 'ไม่อนุมัติ' || $comm === 'แก้ไข') $badge_cls = 'text-bg-danger';
						elseif ($comm === 'รอเสนอ' || $comm === 'รอเสนอแฟ้ม') $badge_cls = 'text-bg-warning';
						elseif ($status_text !== '') $badge_cls = 'text-bg-info';
					?>
						<tr>
							<td>
								<a href="javascript:NewWindow('popup2.php?name=approval&file=readapproval&id=<?= $rid ?>','acepopup','1024','720','center','front');" class="fw-semibold text-decoration-none text-dark d-inline-flex align-items-start gap-2">
									<img src="images/crut.png" width="18" alt="" class="mt-1 flex-shrink-0">
									<span><?= htmlspecialchars((string)($row['topic'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
								</a>
							</td>
							<td class="text-center">
								<div class="fw-medium"><?= $req_info['name'] ?></div>
								<div class="text-muted small"><?= ThaiTimeConvert($row['post_date'], '', '2') ?></div>
							</td>
							<td class="text-center">
								<div><?= htmlspecialchars((string)($row['namecom'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></div>
								<?php if (!empty($row['update_date'])): ?>
									<div class="text-muted small"><?= ThaiTimeConvert($row['update_date'], '', '2') ?></div>
								<?php endif; ?>
							</td>
							<td class="text-center">
								<?php if ($status_text !== ''): ?>
									<span class="badge rounded-pill <?= $badge_cls ?> px-2 py-1"><?= htmlspecialchars($status_text, ENT_QUOTES, 'UTF-8') ?></span>
								<?php else: ?>
									<span class="text-muted small">-</span>
								<?php endif; ?>
							</td>
							<td class="text-center">
								<div class="d-flex flex-wrap justify-content-center gap-1">
									<?php if ($st_val === '1' && $ed_val == '15'): ?>
										<a href="?name=approval&file=editarea&op=approval_edit&id=<?= $rid ?>" class="btn btn-outline-warning btn-sm fw-semibold">แก้ไข</a>
									<?php endif; ?>

									<?php if ($comm === 'รอเสนอ'): ?>
										<a href="?name=approval&file=sentkru&op=approval_edit&id=<?= $rid ?>" class="btn btn-primary btn-sm fw-semibold">เสนอแฟ้ม</a>
									<?php endif; ?>

									<?php if ($comm === 'รอเสนอแฟ้ม'): ?>
										<a href="?name=approval&file=sent&op=approval_edit&id=<?= $rid ?>" class="btn btn-primary btn-sm fw-semibold">เสนอแฟ้ม</a>
									<?php endif; ?>

									<?php
									$can_continue = (
										($comm === 'เจ้าหน้าที่' || ($comm === '' && ($arr['user']['rad'] ?? '') == 10))
										|| ($comm === 'ผู้อำนวยการกลุ่ม' || ($comm === '' && ($arr['user']['odgroup'] ?? '') == 4))
										|| ($comm === 'รองผู้อำนวยการ' || ($comm === '' && ($arr['user']['work'] ?? '') == 3))
										|| ($comm === 'ผู้อำนวยการ' || ($comm === '' && ($arr['user']['work'] ?? '') == 2))
										|| ($comm === 'รักษาการ' || ($comm === '' && ($arr['user']['odpr'] ?? '') == 'D2'))
									);
									if ($can_continue):
									?>
										<a href="?name=approval&file=readtwo&op=approval_edit&id=<?= $rid ?>" class="btn btn-outline-primary btn-sm fw-semibold">ดำเนินการต่อ</a>
									<?php endif; ?>

									<?php if ($comm === 'อนุมัติ' || $comm === 'ไม่อนุมัติ'): ?>
										<form name="myform_<?= $rid ?>" method="post" action="?name=approval&file=tabain2&op=approval_edit&action=edit&id=<?= $rid ?>" class="d-inline">
											<input type="hidden" name="CATEGORY" value="o">
											<button type="submit" class="btn btn-success btn-sm fw-semibold">จัดเก็บ</button>
										</form>
									<?php endif; ?>

									<?php if ($st_val === '4' && $comm === 'แก้ไข'): ?>
										<a href="javascript:NewWindow('popup2.php?name=approval&file=readapproval&id=<?= $rid ?>','acepopup','1024','720','center','front');" class="btn btn-outline-secondary btn-sm">ดูรายละเอียด</a>
										<a href="?name=approval&file=mytabain&op=approval_read" class="btn btn-outline-danger btn-sm">ลบเอกสาร</a>
									<?php endif; ?>

									<?php if ($st_val === '1' && $comm === 'แก้ไข'): ?>
										<a href="?name=approval&file=editarea&op=approval_edit&id=<?= $rid ?>" class="btn btn-outline-warning btn-sm fw-semibold">ดำเนินการต่อ</a>
									<?php endif; ?>
								</div>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</div>

	<div class="d-flex justify-content-end mt-3">
		<?php
		$current_file = isset($_GET['file']) ? $_GET['file'] : "";
		$current_category = isset($_GET['category']) ? $_GET['category'] : "";
		SplitPage1($page1, $totalpage1, "?name=approval&file=" . urlencode($current_file) . "&op=approval_read&category=" . urlencode($current_category));
		echo $ShowSumPages1;
		echo $ShowPages1;
		?>
	</div>
</div>
<?php
	} else {
		$ProcessOutput = $PermissionFalse;
	}
	echo $ProcessOutput;
} else if ($op == "tkk1_del" && isset($_GET['action']) && $_GET['action'] == "multidel") {
					//////////////////////////////////////////// กรณีลบ Multi
					if (CheckLevelUser($_SESSION['user_user'], $op)) {
						if (isset($_POST['list']) && is_array($_POST['list'])) {
							// Bug Fix: Swapped deprecated `each()` for `foreach`
							foreach ($_POST['list'] as $key => $value) {
								$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
								// Security Fix: Cast ID to integer to prevent SQL Injection
								$safe_id = (int)$value;
								$res['tkk1'] = $db->select_query("SELECT * FROM " . TB_TKK1 . " WHERE id='" . $safe_id . "' ");
								$arr['tkk1'] = $db->fetch($res['tkk1']);
								$db->del(TB_TKK1, " id='" . $safe_id . "' ");

								@unlink("tkk1data/" . $arr['tkk1']['post_date'] . ".txt");
								@unlink(DATA_DIR . "/tkk1/" . $arr['tkk1']['full_text']);
								$db->closedb();
							}
						}
						$ProcessOutput .= "<BR><BR>";
						$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
						$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
						$ProcessOutput .= "<A HREF=\"?name=tkk1&file=indexsent\"><B>กลับหน้าบันทึกของฉัน</B></A>";
						$ProcessOutput .= "</CENTER>";
						$ProcessOutput .= "<BR><BR>";
					} else {
						//กรณีไม่ผ่าน
						$ProcessOutput = $PermissionFalse;
					}
					echo $ProcessOutput;
				} else if ($op == "tkk1_del") {
					//////////////////////////////////////////// กรณีลบ Form
					if (CheckLevelUser($_SESSION['user_user'], $op)) {
						$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
						// Security Fix: Cast ID to integer to prevent SQL Injection
						$safe_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
						$res['tkk1'] = $db->select_query("SELECT * FROM " . TB_TKK1 . " WHERE id='" . $safe_id . "' ");
						$arr['tkk1'] = $db->fetch($res['tkk1']);
						$db->del(TB_TKK1, " id='" . $safe_id . "' ");

						@unlink("tkk1data/" . $arr['tkk1']['post_date'] . ".txt");
						@unlink(DATA_DIR . "/tkk1/" . $arr['tkk1']['full_text']);
						$db->closedb();
						$ProcessOutput .= "<BR><BR>";
						$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
						$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
						$ProcessOutput .= "<A HREF=\"?name=tkk1&file=indexsent\"><B>กลับหน้าบันทึกของฉัน</B></A>";
						$ProcessOutput .= "</CENTER>";
						$ProcessOutput .= "<BR><BR>";
					} else {
						//กรณีไม่ผ่าน
						$ProcessOutput = $PermissionFalse;
					}
					echo $ProcessOutput;
				}
				?>
			</TD>
		</TR>
	</TBODY>
</TABLE>