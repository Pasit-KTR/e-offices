<?php
if (defined('MO_MVC_BOOTSTRAPPED')) {
	return;
}
define('MO_MVC_BOOTSTRAPPED', true);

spl_autoload_register(static function (string $class): void {
	$prefix = 'App\\';
	if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
		return;
	}
	$relative = substr($class, strlen($prefix));
	$file = __DIR__ . DIRECTORY_SEPARATOR . str_replace('\\', DIRECTORY_SEPARATOR, $relative) . '.php';
	if (is_file($file)) {
		require_once $file;
	}
});
