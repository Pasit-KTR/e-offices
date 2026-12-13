<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<div class="container py-5" style="max-width:620px;">
	<div class="card border-0 shadow-sm text-center p-4">
		<div class="mb-2" style="font-size:2.2rem;">ℹ️</div>
		<h5 class="fw-bold text-dark mb-2">ยกเลิกการเสนอแฟ้ม ผอ.เขต ในระบบหนังสือรับ-ส่ง (tkk2)</h5>
		<p class="text-muted mb-3">
			ระบบหนังสือรับ-ส่งราชการ (tkk2) ได้แยกออกจากระบบบันทึกข้อความและเสนอแฟ้มลงนามผู้บริหาร (tkk1) อย่างชัดเจนแล้ว<br>
			หากต้องการเสนอแฟ้มต่อผู้อำนวยการสำนักงานเขตพื้นที่ฯ กรุณาดำเนินการผ่านเมนู <strong>บันทึกข้อความ (tkk1)</strong>
		</p>
		<div class="d-flex justify-content-center gap-2">
			<a href="?name=tkk2&amp;op=tkk2_read" class="btn btn-outline-secondary btn-sm px-3">&larr; กลับกล่องหนังสือราชการ</a>
			<a href="?name=tkk1&amp;op=tkk1_read" class="btn btn-primary btn-sm px-3">ไปที่ระบบบันทึกข้อความ (tkk1)</a>
		</div>
	</div>
</div>
