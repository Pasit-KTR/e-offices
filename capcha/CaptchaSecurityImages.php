<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING & ~E_DEPRECATED);
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Lax');
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ini_set('session.cookie_secure', 1);
session_name('MO2570'); //own session cookie: /2569 and /2570 share the domain
session_start();

#[AllowDynamicProperties]
class CaptchaSecurityImages {
	var $font = '';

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

	function __construct($width='120',$height='30',$characters='6') {
		$width = (int)$width;
		$height = (int)$height;
		$characters = (int)$characters;
		$this->font = defined('WEB_PATH') ? WEB_PATH."/capcha/monofont.ttf" : dirname(__FILE__)."/monofont.ttf";
		$code = $this->generateCode($characters);
		$_SESSION['security_code'] = $code;
		header('Cache-Control: no-store, no-cache, must-revalidate');
		if (function_exists('imagecreate') && function_exists('imagejpeg') && function_exists('imagettfbbox') && function_exists('imagettftext') && is_file($this->font)) {
			/* font size will be 75% of the image height */
			$font_size = $height * 0.75;
			$image = @imagecreate($width, $height) or die('Cannot initialize new GD image stream');
			/* set the colours */
			$background_color = imagecolorallocate($image, 255, 255, 255);
			$text_color = imagecolorallocate($image, 20, 40, 100);
			$noise_color = imagecolorallocate($image, 0, 255, 255);
			/* generate random dots in background */
			for( $i=0; $i<($width*$height)/3; $i++ ) {
				imagefilledellipse($image, mt_rand(0,$width), mt_rand(0,$height), 1, 1, $noise_color);
			}
			/* generate random lines in background */
			for( $i=0; $i<($width*$height)/150; $i++ ) {
				imageline($image, mt_rand(0,$width), mt_rand(0,$height), mt_rand(0,$width), mt_rand(0,$height), $noise_color);
			}
			/* create textbox and add text */
			$textbox = imagettfbbox($font_size, 0, $this->font, $code) or die('Error in imagettfbbox function');
			$x = (int)(($width - $textbox[4])/2);
			$y = (int)(($height - $textbox[5])/2);
			imagettftext($image, $font_size, 0, $x, $y, $text_color, $this->font , $code) or die('Error in imagettftext function');
			/* output captcha image to browser */
			header('Content-Type: image/jpeg');
			imagejpeg($image);
		} else {
			header('Content-Type: image/svg+xml; charset=utf-8');
			$__escaped = htmlspecialchars($code, ENT_QUOTES, 'UTF-8');
			$__fontSize = max(12, (int)round($height * 0.65));
			$__lines = '';
			$__lineCount = max(2, min(6, (int)(($width * $height) / 600)));
			for ($i = 0; $i < $__lineCount; $i++) {
				$__lines .= '<line x1="' . mt_rand(0, $width) . '" y1="' . mt_rand(0, $height) . '" x2="' . mt_rand(0, $width) . '" y2="' . mt_rand(0, $height) . '" stroke="#0ff" stroke-width="1" opacity="0.6"/>';
			}
			echo '<svg xmlns="http://www.w3.org/2000/svg" width="' . $width . '" height="' . $height . '" viewBox="0 0 ' . $width . ' ' . $height . '">'
				. '<rect width="100%" height="100%" fill="#fff"/>'
				. $__lines
				. '<text x="50%" y="54%" dominant-baseline="middle" text-anchor="middle" fill="#142864" font-family="monospace" font-weight="bold" font-size="' . $__fontSize . '" letter-spacing="2">' . $__escaped . '</text>'
				. '</svg>';
		}
	}

}

$width = isset($_GET['width']) ? max(40, min(300, (int)$_GET['width'])) : '120'; //SEC-027: bounded
$height = isset($_GET['height']) ? max(15, min(100, (int)$_GET['height'])) : '30'; //SEC-027: bounded
$characters = isset($_GET['characters']) && $_GET['characters'] > 1 ? min(8, (int)$_GET['characters']) : '6'; //SEC-027: bounded

$captcha = new CaptchaSecurityImages($width,$height,$characters);
?>