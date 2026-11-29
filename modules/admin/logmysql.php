<?php 
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);
mo_require_admin_pin(2); //SEC-050: เมนูดูแลฐานข้อมูล PIN 2 (เดิมเป็นแป้นกดรหัสฝั่ง JavaScript อีกชั้น)
?>
<div class="mo-card mo-pin">
	<h2 class="mo-card__title">จัดการล้างฐานข้อมูล</h2>
	<p>ล้างข้อมูลหนังสือ แฟ้ม และทะเบียนทั้งหมด เพื่อเริ่มต้นการใช้งานครั้งแรก หรือสร้างระบบงานสารบรรณรายปี</p>
	<p class="mo-muted">ขั้นต่อไปจะขอให้กรอก PIN ดูแลฐานข้อมูลอีกครั้ง ถ้ากรอกไว้เกิน 5 นาทีแล้ว</p>
	<a class="mo-btn mo-btn--danger" href="?name=admin&amp;file=tkk1_del&amp;op=tkk1_del" onclick="return confirm('คุณมั่นใจในการลบข้อมูลทั้งหมด เพื่อจัดการเริ่มต้นการใช้งานครั้งแรก  หรือทำการสร้างระบบงานสารบรรณรายปี');">ไปหน้าล้างข้อมูล</a>
	<p class="mo-pin__out"><a href="?name=admin&amp;file=main3">กลับเมนูผู้ดูแลระบบ</a> · <a href="?name=admin&amp;file=logout">ออกจากระบบ</a></p>
</div>
