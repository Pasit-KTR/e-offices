<?php 
//หน้ากรอก PIN ผู้ดูแลระบบ (SEC-050): ตรวจ PIN ฝั่งเซิร์ฟเวอร์ เดิมตรวจด้วย JavaScript และรหัสอยู่ในซอร์สของหน้า
$MO_ADMIN_PIN_PAGE = true;
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);

$mo_tier = (isset($_GET['tier']) && $_GET['tier'] == '2') ? 2 : 1;
$mo_fresh = !empty($_GET['fresh']);
$mo_now = time();
$mo_msg = '';

//หน้าที่จะไปต่อหลังผ่าน PIN: หน้าที่ขอไว้ หรือเมนูผู้ดูแลตามระดับ
function mo_pin_next($tier) {
	$next = isset($_SESSION['mo_admin_pin_next']) ? $_SESSION['mo_admin_pin_next'] : '';
	unset($_SESSION['mo_admin_pin_next']);
	if (!preg_match('/^index\.php\?name=[a-z0-9_]+/', $next)) $next = $tier == 2 ? 'index.php?name=admin&file=main3' : 'index.php?name=admin&file=main';
	return $next;
}
function mo_pin_go($url) {
	$u = htmlspecialchars($url);
	echo "<meta http-equiv=\"refresh\" content=\"0;url=".$u."\"><p><a href=\"".$u."\">ไปต่อ</a></p>";
	echo "<script type=\"text/javascript\">location.replace(".json_encode($url).");</script>";
	exit();
}

$mo_state = mo_admin_pin_state();
if ($_SERVER['REQUEST_METHOD'] != 'POST' && $mo_state && $mo_state['tier'] >= $mo_tier && !$mo_fresh) {
	mo_pin_go(mo_pin_next($mo_state['tier']));
}

$mo_locked = !empty($_SESSION['mo_admin_pin_lock']) && $_SESSION['mo_admin_pin_lock'] > $mo_now;
if (!mo_admin_pin_configured()) {
	$mo_msg = 'ยังไม่ได้ตั้งรหัส PIN ผู้ดูแลระบบบนเซิร์ฟเวอร์นี้ ให้ผู้ดูแลเซิร์ฟเวอร์รันคำสั่ง php dev/admin-pin.php';
} elseif ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['pin'])) {
	if ($mo_locked) {
		$mo_msg = 'กรอก PIN ผิดหลายครั้ง กรุณารอ '.ceil(($_SESSION['mo_admin_pin_lock'] - $mo_now) / 60).' นาทีแล้วลองใหม่';
	} else {
		$mo_got = mo_admin_pin_check($_POST['pin']);
		if ($mo_got >= $mo_tier) {
			mo_admin_pin_grant($mo_got);
			mo_pin_go(mo_pin_next($mo_got));
		}
		if ($mo_got > 0) {
			$mo_msg = 'PIN นี้เข้าเมนูดูแลฐานข้อมูลไม่ได้ ต้องใช้ PIN ระดับดูแลฐานข้อมูล';
		} else {
			$_SESSION['mo_admin_pin_fail'] = (isset($_SESSION['mo_admin_pin_fail']) ? $_SESSION['mo_admin_pin_fail'] : 0) + 1;
			$mo_left = MO_PIN_MAX_FAIL - $_SESSION['mo_admin_pin_fail'];
			if ($mo_left <= 0) {
				$_SESSION['mo_admin_pin_lock'] = $mo_now + MO_PIN_LOCK;
				$_SESSION['mo_admin_pin_fail'] = 0;
				$mo_locked = true;
				$mo_msg = 'กรอก PIN ผิด '.MO_PIN_MAX_FAIL.' ครั้ง ระบบล็อกไว้ '.(MO_PIN_LOCK / 60).' นาที';
			} else {
				$mo_msg = 'PIN ไม่ถูกต้อง (เหลืออีก '.$mo_left.' ครั้ง)';
			}
		}
	}
} elseif ($mo_locked) {
	$mo_msg = 'กรอก PIN ผิดหลายครั้ง กรุณารอ '.ceil(($_SESSION['mo_admin_pin_lock'] - $mo_now) / 60).' นาทีแล้วลองใหม่';
}
$mo_action = 'index.php?name=admin&file=log&tier='.$mo_tier.($mo_fresh ? '&fresh=1' : '');
?>
<div class="mo-card mo-pin">
	<h2 class="mo-card__title"><?=$mo_tier == 2 ? 'ยืนยัน PIN ดูแลฐานข้อมูล' : 'ยืนยัน PIN ผู้ดูแลระบบ';?></h2>
	<?php  if ($mo_fresh) { ?><p class="mo-muted">การล้างข้อมูลต้องกรอก PIN ดูแลฐานข้อมูลอีกครั้งภายใน 5 นาทีก่อนดำเนินการ</p><?php  } ?>
	<?php  if ($mo_msg != '') { ?><p class="mo-pin__msg" role="alert"><?=htmlspecialchars($mo_msg);?></p><?php  } ?>
	<form method="post" action="<?=htmlspecialchars($mo_action);?>" autocomplete="off">
		<label class="mo-sr" for="mo-pin">รหัส PIN</label>
		<input id="mo-pin" class="mo-pin__field" name="pin" type="password" inputmode="numeric" pattern="[0-9]{4,12}" maxlength="12" required autofocus<?=($mo_locked || !mo_admin_pin_configured()) ? ' disabled' : '';?>>
		<div class="mo-pin__pad" aria-hidden="true">
			<?php  foreach (array(1,2,3,4,5,6,7,8,9) as $d) { ?><button type="button" tabindex="-1" data-digit="<?=$d;?>"><?=$d;?></button><?php  } ?>
			<button type="button" tabindex="-1" data-clear class="mo-pin__clear">ล้าง</button>
			<button type="button" tabindex="-1" data-digit="0">0</button>
			<button type="button" tabindex="-1" data-back class="mo-pin__clear">ลบ</button>
		</div>
		<input type="submit" class="mo-btn mo-pin__submit" value="ยืนยัน"<?=($mo_locked || !mo_admin_pin_configured()) ? ' disabled' : '';?>>
	</form>
	<p class="mo-pin__out"><a href="?name=admin&amp;file=logout">ออกจากระบบ</a></p>
</div>
<script type="text/javascript">
(function () {
	var f = document.getElementById('mo-pin');
	var pad = document.querySelector('.mo-pin__pad');
	if (!f || !pad) return;
	pad.addEventListener('click', function (e) {
		var b = e.target.closest('button');
		if (!b || f.disabled) return;
		if (b.hasAttribute('data-clear')) f.value = '';
		else if (b.hasAttribute('data-back')) f.value = f.value.slice(0, -1);
		else if (f.value.length < 12) f.value += b.getAttribute('data-digit');
		f.focus();
	});
})();
</script>
