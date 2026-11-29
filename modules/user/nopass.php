<?php
// ขอรหัสผ่านใหม่ (Bootstrap 5 Responsive)
?>
<script>
function checkNopass() {
	if (document.frmlogin.username.value.trim() === "") {
		alert("กรุณากรอกชื่อผู้ใช้");
		document.frmlogin.username.focus();
		return false;
	}
	return true;
}
</script>
<div class="mo-login-wrap mo-login-wrap--standalone">
	<div class="mo-login-card">
		<div class="mo-login-card__head">
			<div class="mo-login-card__badge">
				<span aria-hidden="true">&#9679;</span>
				<span>ปี พ.ศ. <?=mo_e(MO_ACTIVE_YEAR);?></span>
			</div>
			<h2 class="mo-login-card__title">ขอรหัสผ่านใหม่</h2>
			<p class="mo-login-card__sub">กรอกชื่อผู้ใช้ของคุณเพื่อดำเนินการขอรีเซ็ตรหัสผ่าน</p>
		</div>
		<div class="mo-login-card__body">
			<form method="post" name="frmlogin" action="?name=user&amp;file=login2" onsubmit="return checkNopass();">
				<div class="mb-3">
					<label class="form-label fw-semibold small mb-1" for="mo-nopass-user">ชื่อผู้ใช้</label>
					<input id="mo-nopass-user" type="text" name="username" class="form-control" placeholder="กรอกชื่อผู้ใช้" autocomplete="username" required>
				</div>
				<div class="d-grid gap-2">
					<button type="submit" class="btn btn-primary fw-semibold">ยืนยันขอรหัสผ่านใหม่</button>
					<a href="index.php" class="btn btn-outline-secondary btn-sm">กลับหน้าเข้าสู่ระบบ</a>
				</div>
			</form>
		</div>
	</div>
</div>
