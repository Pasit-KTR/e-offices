<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

$tkk1_id = intval($_GET['id'] ?? 0);

if (($_GET['op'] ?? '') == "tkk1_edit" && ($_GET['action'] ?? '') == "edit") {
	$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
	$__u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
	$res['user'] = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$__u_esc}' LIMIT 1");
	$arr['user'] = $db->fetch($res['user']);
	$cur_uid = intval($arr['user']['id'] ?? 0);

	if (CheckLevelUser($_SESSION['user_user'], $_GET['op'])) {
		if (empty($_POST['CATEGORY']) || empty($_POST['COMMENT1']) || !is_array($_POST['COMMENT1'])) {
			$db->closedb();
			echo "<script language='javascript'>alert('กรุณาเลือกรายการจัดการเอกสารอย่างน้อย 1 รายการ');history.back();</script>";
			exit();
		}
		$comment1_str = implode(",", $_POST['COMMENT1']) . ",";
		$db->update_db(TB_TKK1, array(
			"category"       => (string)($_POST['CATEGORY'] ?? 'o'),
			"comment1"       => $comment1_str,
			"comment2"       => htmlspecialchars((string)($_POST['COMMENT2'] ?? ''), ENT_QUOTES, 'UTF-8'),
			"comment3"       => htmlspecialchars((string)($_POST['COMMENT3'] ?? ''), ENT_QUOTES, 'UTF-8'),
			"comment_b"      => htmlspecialchars((string)($_POST['COMMENT_B'] ?? ''), ENT_QUOTES, 'UTF-8'),
			"rabob"          => (string)($_POST['RABOB'] ?? '30'),
			"enable_comment" => "1"
		), " id={$tkk1_id} ");
		$db->closedb();
	} else {
		$comment1_arr = (isset($_POST['COMMENT1']) && is_array($_POST['COMMENT1'])) ? $_POST['COMMENT1'] : array();
		$db->update_db(TB_TKK1, array(
			"category"       => (string)($_POST['CATEGORY'] ?? 'o'),
			"comment1"       => !empty($comment1_arr) ? (implode(",", $comment1_arr) . ",") : "",
			"comment2"       => htmlspecialchars((string)($_POST['COMMENT2'] ?? ''), ENT_QUOTES, 'UTF-8'),
			"comment3"       => htmlspecialchars((string)($_POST['COMMENT3'] ?? ''), ENT_QUOTES, 'UTF-8'),
			"comment_b"      => htmlspecialchars((string)($_POST['COMMENT_B'] ?? ''), ENT_QUOTES, 'UTF-8'),
			"rabob"          => (string)($_POST['RABOB'] ?? '30'),
			"enable_comment" => "1"
		), " id={$tkk1_id} ");
		$db->closedb();
	}
	?>
	<div class="container py-5" style="max-width:520px;">
		<div class="card border-0 shadow-sm text-center p-4">
			<div class="mb-2" style="font-size:2.4rem;">✅</div>
			<h5 class="fw-bold text-success mb-2">ได้ทำการจัดเก็บเรียบร้อยแล้ว</h5>
			<div class="text-muted small">กำลังพากลับไปยังกล่องแฟ้มบันทึกข้อความ...</div>
		</div>
	</div>
	<meta http-equiv="refresh" content="1;url=?name=tkk1&op=tkk1_read&category=<?= $cur_uid ?>">
	<?php
} elseif (($_GET['op'] ?? '') == "tkk1_edit") {
	if (CheckLevelUser($_SESSION['user_user'], $_GET['op'])) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$res['tkk1'] = $db->select_query("SELECT * FROM " . TB_TKK1 . " WHERE id='{$tkk1_id}' LIMIT 1");
		$arr['tkk1'] = $db->fetch($res['tkk1']);
		$db->closedb();

		$archive_options = array(
			array('id' => 'chk1', 'val' => 'จัดเก็บ',             'label' => 'จัดเก็บ'),
			array('id' => 'chk2', 'val' => 'ส่งโรงเรียน',         'label' => 'ส่งโรงเรียน'),
			array('id' => 'chk3', 'val' => 'ส่งหนังสือเวียนกลุ่ม', 'label' => 'ส่งหนังสือเวียนกลุ่ม'),
			array('id' => 'chk4', 'val' => 'ส่งหน่วยงานอื่นๆ',    'label' => 'ส่งหน่วยงานอื่นๆ'),
			array('id' => 'chk5', 'val' => 'ส่ง สพฐ.',            'label' => 'ส่ง สพฐ.'),
		);
		?>
<style>
.mo-tabain-card {
	border: 1px solid #e2e8f0;
	border-radius: 14px;
	box-shadow: 0 4px 18px rgba(15, 23, 42, 0.06);
	overflow: hidden;
	background: #fff;
}
.mo-tabain-header {
	background: linear-gradient(135deg, #f8fafc 0%, #ecfdf5 100%);
	border-bottom: 1px solid #e2e8f0;
	padding: 16px 20px;
}
.mo-tabain-opt {
	display: flex;
	align-items: center;
	gap: 10px;
	padding: 12px 14px;
	border: 1.5px solid #e2e8f0;
	border-radius: 10px;
	background: #fff;
	cursor: pointer;
	transition: all .15s ease;
	font-weight: 600;
	font-size: 0.95rem;
	user-select: none;
	margin: 0;
	min-height: 48px;
}
.mo-tabain-opt:hover {
	border-color: #86efac;
	background: #f8fafc;
}
.mo-tabain-opt.is-active {
	border-color: #16a34a;
	background: #f0fdf4;
	color: #15803d;
	box-shadow: 0 0 0 2px rgba(22, 163, 74, 0.14);
}
</style>

<div class="container py-3 px-2 px-md-3" style="max-width:720px;">
	<form name="myform" method="post" action="?name=tkk1&file=tabain&op=tkk1_edit&action=edit&id=<?= $tkk1_id ?>" onsubmit="return moTabainValidate();">
		<div class="mo-tabain-card">
			<div class="mo-tabain-header d-flex flex-wrap align-items-center justify-content-between gap-2">
				<div>
					<h5 class="mb-0 fw-bold text-dark">🗂️ จัดการเอกสาร / ทะเบียนหนังสือ</h5>
					<div class="text-muted small">เลือกวิธีการจัดเก็บหรือส่งต่อเอกสาร (เลือกได้มากกว่า 1 รายการ)</div>
				</div>
				<a href="javascript:NewWindow('popup2.php?name=tkk1&file=readtkk1&id=<?= $tkk1_id ?>','acepopup','1024','720','center','front');" class="btn btn-outline-secondary btn-sm">
					ดูตัวอย่างบันทึก
				</a>
			</div>

			<div class="p-3 p-md-4">
				<?php if (!empty($arr['tkk1']['topic'])): ?>
					<div class="p-3 rounded-3 bg-light border mb-3">
						<div class="small text-muted mb-1">เรื่องที่ต้องการจัดเก็บ</div>
						<div class="fw-semibold text-dark"><?= $arr['tkk1']['topic'] ?></div>
					</div>
				<?php endif; ?>

				<div class="fw-semibold text-secondary small mb-2">เลือกการจัดการเอกสาร</div>
				<div class="row g-2">
					<?php foreach ($archive_options as $opt): ?>
						<div class="col-12 col-sm-6">
							<label class="mo-tabain-opt" for="<?= $opt['id'] ?>">
								<input type="checkbox" class="form-check-input m-0 mo-tabain-chk" name="COMMENT1[]" id="<?= $opt['id'] ?>" value="<?= htmlspecialchars($opt['val'], ENT_QUOTES, 'UTF-8') ?>" onchange="moTabainToggle(this)">
								<span><?= htmlspecialchars($opt['label'], ENT_QUOTES, 'UTF-8') ?></span>
							</label>
						</div>
					<?php endforeach; ?>
				</div>

				<input type="hidden" name="CATEGORY" value="o">
				<input type="hidden" name="RABOB" value="30">
				<input type="hidden" name="COMMENT2" value="">
				<input type="hidden" name="COMMENT3" value="">
				<input type="hidden" name="COMMENT_B" value="">

				<div class="row g-2 mt-4 pt-3 border-top">
					<div class="col-6 col-md-auto ms-md-auto">
						<button type="button" class="btn btn-outline-secondary w-100 px-4 py-2 fw-semibold" style="min-height:44px;" onclick="history.back();">
							&larr; ย้อนกลับ
						</button>
					</div>
					<div class="col-6 col-md-auto">
						<button type="submit" name="submit" class="btn btn-outline-success w-100 px-5 py-2 fw-semibold" style="min-height:44px;">
							บันทึกจัดเก็บ
						</button>
					</div>
				</div>
			</div>
		</div>
	</form>
</div>

<script type="text/javascript">
function moTabainToggle(el) {
	var card = el.closest('.mo-tabain-opt');
	if (card) card.classList.toggle('is-active', el.checked);
}
function moTabainValidate() {
	if (!document.querySelector('.mo-tabain-chk:checked')) {
		alert('คุณไม่ได้เลือกรายการ กรุณาเลือกอย่างน้อย 1 รายการ');
		return false;
	}
	return true;
}
</script>
		<?php
	} else {
		echo $PermissionFalse;
	}
}
?>
