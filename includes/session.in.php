<?php
if (preg_match("/session\.in\.php/i", $_SERVER['PHP_SELF'] ?? '')) {
	header("Location: ../index.php");
	die();
}

if (!function_exists('mo_is_https')) {
	function mo_is_https() {
		if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
			return true;
		}
		if (strtolower(trim((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))) === 'https') {
			return true;
		}
		if (intval($_SERVER['SERVER_PORT'] ?? 0) === 443) {
			return true;
		}
		return false;
	}
}

if (!function_exists('mo_session_start')) {
	function mo_session_start($cache_limiter = null) {
		if (PHP_SAPI === 'cli' || session_status() === PHP_SESSION_ACTIVE) {
			return;
		}
		@ini_set('session.gc_maxlifetime', 1800);
		@ini_set('session.use_strict_mode', 1);
		@ini_set('session.use_only_cookies', 1);
		@ini_set('session.cookie_httponly', 1);
		@ini_set('session.cookie_samesite', 'Lax');
		if (mo_is_https()) {
			@ini_set('session.cookie_secure', 1);
		}
		if ($cache_limiter !== null && $cache_limiter !== '') {
			session_cache_limiter((string)$cache_limiter);
		}
		session_name('MO2570');
		@session_start();
	}
}
