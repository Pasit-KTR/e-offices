<?php
namespace App\Core;

class Security
{
	public static function e(mixed $value): string
	{
		return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
	}

	public static function safeInt(mixed $value, int $default = 0): int
	{
		if (is_int($value)) return $value;
		if (is_scalar($value) && is_numeric($value)) return (int)$value;
		return $default;
	}

	public static function safeStr(mixed $value, int $maxLen = 0): string
	{
		$s = trim((string)($value ?? ''));
		if ($maxLen > 0 && mb_strlen($s, 'UTF-8') > $maxLen) {
			$s = mb_substr($s, 0, $maxLen, 'UTF-8');
		}
		return $s;
	}

	public static function safeDate(mixed $value, string $default = ''): string
	{
		$s = trim((string)($value ?? ''));
		if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $s)) {
			return $s;
		}
		return $default !== '' ? $default : date('Y-m-d');
	}

	public static function csrfToken(): string
	{
		if (function_exists('mo_csrf_token')) {
			return (string)mo_csrf_token();
		}
		if (empty($_SESSION['mo_mvc_csrf'])) {
			$_SESSION['mo_mvc_csrf'] = bin2hex(random_bytes(24));
		}
		return (string)$_SESSION['mo_mvc_csrf'];
	}

	public static function csrfField(): string
	{
		return '<input type="hidden" name="mo_csrf" value="' . self::e(self::csrfToken()) . '">';
	}

	public static function verifyCsrf(?string $token = null): bool
	{
		$submitted = $token ?? (string)($_POST['mo_csrf'] ?? '');
		if ($submitted === '') return false;
		return hash_equals(self::csrfToken(), $submitted);
	}

	public static function requireUser(): array
	{
		if (function_exists('CheckUser')) {
			CheckUser($_SESSION['user_user'] ?? '', $_SESSION['user_pwd'] ?? '');
		} elseif (empty($_SESSION['user_user'])) {
			header('Location: index.php');
			exit;
		}

		$userPdo = Database::connection(function_exists('mo_user_auth_db') && mo_user_auth_db() !== '' ? mo_user_auth_db() : null);
		$user = Database::fetchOne(
			'SELECT * FROM `' . TB_user . '` WHERE username = ? LIMIT 1',
			[(string)($_SESSION['user_user'] ?? '')],
			$userPdo
		);
		if (!$user) {
			echo '<div class="alert alert-danger m-3">ไม่พบข้อมูลผู้ใช้งานในระบบ</div>';
			exit;
		}
		return $user;
	}

	public static function isReadonlyYear(): bool
	{
		return function_exists('mo_is_readonly_year') ? (bool)mo_is_readonly_year() : false;
	}

	public static function activeYearName(): string
	{
		$yr = Database::fetchValue('SELECT name FROM `' . TB_YEARS_CAT . '` ORDER BY id DESC LIMIT 1');
		return trim((string)($yr ?: (defined('MO_ACTIVE_YEAR') ? MO_ACTIVE_YEAR : (date('Y') + 543))));
	}

	public static function dataDir(): string
	{
		return defined('DATA_DIR') ? rtrim((string)DATA_DIR, '/\\') : 'data';
	}

	/**
	 * Safe document upload into DATA_DIR/<subDir>/
	 * @return array{ok:bool, filename:string, error:string}
	 */
	public static function handleUpload(string $field, string $subDir, array $allowedExts = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'zip', 'rar', 'jpg', 'jpeg', 'png']): array
	{
		if (empty($_FILES[$field]) || !is_array($_FILES[$field]) || empty($_FILES[$field]['tmp_name'])) {
			return ['ok' => true, 'filename' => '', 'error' => ''];
		}
		$file = $_FILES[$field];
		if (!empty($file['error']) && (int)$file['error'] !== UPLOAD_ERR_OK) {
			return ['ok' => false, 'filename' => '', 'error' => 'อัปโหลดไฟล์ไม่สำเร็จ (รหัสข้อผิดพลาด ' . (int)$file['error'] . ')'];
		}
		if (!is_uploaded_file($file['tmp_name'])) {
			return ['ok' => false, 'filename' => '', 'error' => 'ไฟล์ที่ส่งมาไม่ถูกต้อง'];
		}
		$ext = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
		if ($ext === '' || !in_array($ext, $allowedExts, true)) {
			return ['ok' => false, 'filename' => '', 'error' => 'นามสกุลไฟล์ .' . $ext . ' ไม่ได้รับอนุญาต (รองรับ: ' . implode(', ', $allowedExts) . ')'];
		}

		$cleanSub = preg_replace('/[^a-zA-Z0-9_-]/', '', $subDir);
		$rootDir  = dirname(__DIR__, 2);
		$destDir  = $rootDir . DIRECTORY_SEPARATOR . self::dataDir() . DIRECTORY_SEPARATOR . $cleanSub;
		if (!is_dir($destDir)) {
			@mkdir($destDir, 0775, true);
		}
		$newName  = date('YmdHis') . '_' . bin2hex(random_bytes(5)) . '.' . $ext;
		$destPath = $destDir . DIRECTORY_SEPARATOR . $newName;
		if (!@move_uploaded_file($file['tmp_name'], $destPath) && !@copy($file['tmp_name'], $destPath)) {
			return ['ok' => false, 'filename' => '', 'error' => 'ไม่สามารถบันทึกไฟล์ลงเซิร์ฟเวอร์ได้'];
		}
		return ['ok' => true, 'filename' => $newName, 'error' => ''];
	}
}
