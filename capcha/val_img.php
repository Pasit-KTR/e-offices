<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING & ~E_DEPRECATED);
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Lax');
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ini_set('session.cookie_secure', 1);
session_name('MO2570'); //own session cookie: /2569 and /2570 share the domain
session_start();

	function generateCode($characters) {
		/* list all possible characters, similar looking characters and vowels have been removed */
		$possible = '23456789bcdfghjkmnpqrstvwxyz';
		$code = '';
		$i = 0;
		while ($i < $characters) { 
			$code .= substr($possible, mt_rand(0, strlen($possible)-1), 1);
			$i++;
		}
		return $code;
	}

$__chars = max(3, min(8, isset($_GET['characters']) ? (int)$_GET['characters'] : 3)); //SEC-027: bounded
$__w = max(40, min(300, isset($_GET['width']) ? (int)$_GET['width'] : 80)); //SEC-027: bounded
$__h = max(15, min(100, isset($_GET['height']) ? (int)$_GET['height'] : 25)); //SEC-027: bounded
$code = generateCode($__chars);
$_SESSION["security_code"] = $code;
header("Cache-Control: no-store, no-cache, must-revalidate");

if (function_exists('imagecreate') && function_exists('imagepng')) {
	header("Content-type: image/png");
	$im = imagecreate($__w, $__h);
	$white = ImageColorAllocate($im, 255, 255, 255);
	$black = ImageColorAllocate($im, 0, 0, 0);
	$new_string = $code;
	imagefill($im, 0, 0, $black);
	imagestring($im, 4, 25, 3, $new_string, $white);
	imagepng($im);
} else {
	header("Content-Type: image/svg+xml; charset=utf-8");
	$__escaped = htmlspecialchars($code, ENT_QUOTES, 'UTF-8');
	$__fontSize = max(12, (int)round($__h * 0.65));
	$__x1 = mt_rand(0, (int)($__w * 0.3));
	$__y1 = mt_rand(2, max(2, $__h - 2));
	$__x2 = mt_rand((int)($__w * 0.7), $__w);
	$__y2 = mt_rand(2, max(2, $__h - 2));
	$__x3 = mt_rand(0, (int)($__w * 0.4));
	$__y3 = mt_rand(2, max(2, $__h - 2));
	$__x4 = mt_rand((int)($__w * 0.6), $__w);
	$__y4 = mt_rand(2, max(2, $__h - 2));
	echo '<svg xmlns="http://www.w3.org/2000/svg" width="' . $__w . '" height="' . $__h . '" viewBox="0 0 ' . $__w . ' ' . $__h . '">'
		. '<rect width="100%" height="100%" fill="#111"/>'
		. '<line x1="' . $__x1 . '" y1="' . $__y1 . '" x2="' . $__x2 . '" y2="' . $__y2 . '" stroke="#444" stroke-width="1"/>'
		. '<line x1="' . $__x3 . '" y1="' . $__y3 . '" x2="' . $__x4 . '" y2="' . $__y4 . '" stroke="#555" stroke-width="1"/>'
		. '<text x="50%" y="54%" dominant-baseline="middle" text-anchor="middle" fill="#fff" font-family="monospace" font-weight="bold" font-size="' . $__fontSize . '" letter-spacing="2">' . $__escaped . '</text>'
		. '</svg>';
}
?>
