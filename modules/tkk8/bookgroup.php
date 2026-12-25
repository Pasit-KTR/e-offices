<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<div class="container py-5 text-center">
	<p class="text-muted mb-2">กำลังนำไปยังรายงานหนังสือเวียนไปยังโรงเรียนของกลุ่ม...</p>
	<a href="?name=tkk8&amp;file=tabaingroup&amp;op=tkk8_read" class="btn btn-primary btn-sm">คลิกที่นี่หากไม่เปลี่ยนหน้าอัตโนมัติ</a>
	<meta http-equiv="refresh" content="0;url=?name=tkk8&amp;file=tabaingroup&amp;op=tkk8_read">
</div>
