<?php
namespace App\Core;

use PDO;
use PDOException;

class Database
{
	/** @var array<string, PDO> */
	private static array $pool = [];

	public static function connection(?string $dbName = null, ?string $user = null, ?string $pass = null): PDO
	{
		$host = defined('DB_HOST') ? DB_HOST : 'localhost';
		$db   = $dbName !== null && $dbName !== '' ? $dbName : (defined('DB_NAME') ? DB_NAME : '');
		$usr  = $user !== null && $user !== '' ? $user : (defined('DB_USERNAME') ? DB_USERNAME : 'root');
		$pwd  = $pass !== null ? $pass : (defined('DB_PASSWORD') ? DB_PASSWORD : '');

		// หากฐานข้อมูลรายปีมี db_user / db_pass เฉพาะใน years_config.json (เช่นบน aaPanel) ให้ใช้ค่านั้นอัตโนมัติ
		if (($user === null || $user === '') && $db !== '' && function_exists('mo_year_creds_for_db')) {
			$yc = mo_year_creds_for_db($db);
			if (!empty($yc['db_user'])) {
				$usr = (string)$yc['db_user'];
				$pwd = (string)($yc['db_pass'] ?? '');
			}
		}

		$key = $host . '|' . $db . '|' . $usr;
		if (isset(self::$pool[$key])) {
			return self::$pool[$key];
		}

		$portPart = '';
		if (strpos($host, ':') !== false) {
			[$hostOnly, $portNum] = explode(':', $host, 2);
			$host = $hostOnly;
			if (ctype_digit($portNum)) {
				$portPart = ';port=' . $portNum;
			}
		}
		$dsn = "mysql:host={$host}{$portPart};dbname={$db};charset=utf8";
		try {
			$pdo = new PDO($dsn, $usr, $pwd, [
				PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
				PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
				PDO::ATTR_EMULATE_PREPARES   => false,
			]);
			try {
				$pdo->exec("SET SESSION sql_mode=''");
			} catch (PDOException $e) {
				// ignore if server restricts changing sql_mode
			}
		} catch (PDOException $e) {
			error_log('[Database::connection] PDO connection failed: ' . $e->getMessage());
			throw new \RuntimeException('ไม่สามารถเชื่อมต่อฐานข้อมูลได้ กรุณาติดต่อผู้ดูแลระบบ', 0, $e);
		}

		self::$pool[$key] = $pdo;
		return $pdo;
	}

	public static function fetchAll(string $sql, array $params = [], ?PDO $pdo = null): array
	{
		$stmt = ($pdo ?? self::connection())->prepare($sql);
		$stmt->execute($params);
		return $stmt->fetchAll();
	}

	public static function fetchOne(string $sql, array $params = [], ?PDO $pdo = null): ?array
	{
		$stmt = ($pdo ?? self::connection())->prepare($sql);
		$stmt->execute($params);
		$row = $stmt->fetch();
		return is_array($row) ? $row : null;
	}

	public static function fetchValue(string $sql, array $params = [], ?PDO $pdo = null): mixed
	{
		$stmt = ($pdo ?? self::connection())->prepare($sql);
		$stmt->execute($params);
		return $stmt->fetchColumn();
	}

	public static function execute(string $sql, array $params = [], ?PDO $pdo = null): int
	{
		$stmt = ($pdo ?? self::connection())->prepare($sql);
		$stmt->execute($params);
		return $stmt->rowCount();
	}

	public static function insert(string $table, array $data, ?PDO $pdo = null): int
	{
		$pdo  = $pdo ?? self::connection();
		$cols = array_keys($data);
		$colSql = implode(', ', array_map(static fn($c) => '`' . preg_replace('/[^a-zA-Z0-9_]/', '', (string)$c) . '`', $cols));
		$placeholders = implode(', ', array_fill(0, count($cols), '?'));
		$sql = "INSERT INTO `{$table}` ({$colSql}) VALUES ({$placeholders})";
		$stmt = $pdo->prepare($sql);
		$stmt->execute(array_values($data));
		$insId = (int)$pdo->lastInsertId();
		if ($insId > 0 && function_exists('mo_doc_capture_row_snapshots')) {
			mo_doc_capture_row_snapshots($table, $insId, $data, false);
		}
		if (function_exists('mo_telegram_dispatch_db_event')) {
			mo_telegram_dispatch_db_event('insert', $table, $data, $insId, '');
		}
		return $insId;
	}
}
